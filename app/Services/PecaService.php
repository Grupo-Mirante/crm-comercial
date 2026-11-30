<?php

declare(strict_types=1);

namespace App\Services;

use App\Core\BusinessException;
use App\Core\Database;
use App\Core\HttpException;

/**
 * Peças digitais (G1 e Imirante) nos tamanhos da tabela — migration 004 e seed 050.
 *
 * Cada formato digital vendido na PI pede as peças cadastradas em formato_pecas. No envio, o CRM mede a
 * imagem (largura x altura em pixels) e o peso e recusa o arquivo fora do padrão; vídeo, HTML5 (zip) e
 * tags de terceiros entram sem medição. As peças podem ser enviadas depois da aprovação: enquanto faltar
 * alguma, a PI fica com a pendência posterior D12 (PiWorkflow::pendenciasPosteriores).
 */
final class PecaService
{
    /** Tipos de arquivo por categoria de peça (mime real => rótulo). */
    public const ARQUIVOS = [
        'imagem' => ['image/jpeg' => 'JPG', 'image/png' => 'PNG', 'image/gif' => 'GIF'],
        'html5' => ['application/zip' => 'ZIP (HTML5)'],
        'video' => ['video/mp4' => 'MP4', 'video/quicktime' => 'MOV', 'video/x-msvideo' => 'AVI'],
        'tag' => ['application/vnd.ms-excel' => 'XLS', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet' => 'XLSX', 'text/html' => 'HTML', 'text/plain' => 'TXT'],
    ];

    /**
     * Peças exigidas pelos formatos digitais da PI, com a situação de cada uma (a mais recente enviada vale).
     * @return list<array<string,mixed>>
     */
    public static function daPi(int $piId): array
    {
        $pecas = Database::all(
            "SELECT fp.*, f.sigla, f.nome AS formato
               FROM formato_pecas fp JOIN formatos_midia f ON f.id = fp.formato_id
              WHERE fp.formato_id IN (SELECT DISTINCT i.formato_id FROM pi_itens i WHERE i.pi_id = ? AND i.bloco IN ('digital', 'publicidade_legal') AND i.formato_id IS NOT NULL)
              ORDER BY f.sigla, fp.ordem",
            [$piId]
        );
        $enviadas = [];
        foreach (Database::all(
            "SELECT pp.*, a.nome_original FROM pi_pecas pp JOIN anexos a ON a.id = pp.anexo_id AND a.excluido_em IS NULL
              WHERE pp.pi_id = ? ORDER BY pp.id",
            [$piId]
        ) as $e) {
            $enviadas[$e['formato_peca_id'] . '-' . $e['numero']] = $e; // a mais recente sobrescreve
        }
        $out = [];
        foreach ($pecas as $p) {
            for ($n = 1; $n <= max(1, (int) $p['quantidade']); $n++) {
                $out[] = $p + ['numero' => $n, 'enviada' => $enviadas[$p['id'] . '-' . $n] ?? null, 'especificacao' => self::especificacao($p)];
            }
        }
        return $out;
    }

    /** @return list<array<string,mixed>> peças que ainda faltam */
    public static function faltando(int $piId): array
    {
        return array_values(array_filter(self::daPi($piId), fn ($p) => !$p['enviada']));
    }

    /** Texto para a tela e para o executivo pedir ao cliente: "970x250 · até 200 KB · JPG, PNG, GIF, ZIP (HTML5)". */
    public static function especificacao(array $p): string
    {
        $partes = [];
        if (trim((string) $p['dimensoes']) !== '') {
            $partes[] = implode(' ou ', array_map(fn ($d) => str_replace('x*', ' de largura (altura livre)', $d), self::dimensoes($p))) . ' px';
        }
        if ($p['peso_max_kb']) {
            $partes[] = 'até ' . (int) $p['peso_max_kb'] . ' KB';
        }
        $partes[] = implode(', ', array_merge(...array_map(fn ($c) => array_values(self::ARQUIVOS[$c] ?? []), self::categorias($p))));
        return implode(' · ', $partes);
    }

    /**
     * Recebe a peça, confere tamanho e peso e grava como anexo da PI.
     * @param array<string,mixed> $arquivo item de $_FILES
     * @return array{medida:bool,largura:?int,altura:?int}
     */
    public static function enviar(int $piId, int $formatoPecaId, int $numero, array $arquivo): array
    {
        $pi = PiService::obter($piId);
        if (!AnexoService::podeAnexar($pi)) {
            throw new HttpException(403, 'Você não pode enviar peças para esta PI.');
        }
        $peca = null;
        foreach (self::daPi($piId) as $p) {
            if ((int) $p['id'] === $formatoPecaId && (int) $p['numero'] === $numero) {
                $peca = $p;
            }
        }
        if (!$peca) {
            throw new BusinessException('Esta peça não é pedida pelos formatos desta PI.');
        }
        $tmp = (string) ($arquivo['tmp_name'] ?? '');
        if (($arquivo['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK || !is_file($tmp)) {
            throw new BusinessException(match ((int) ($arquivo['error'] ?? 4)) {
                UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE => 'Arquivo maior que o limite do servidor.',
                UPLOAD_ERR_NO_FILE => 'Escolha o arquivo da peça.',
                default => 'Não foi possível receber o arquivo. Tente de novo.',
            });
        }
        $mime = (string) (new \finfo(FILEINFO_MIME_TYPE))->file($tmp);
        $aceitos = array_merge(...array_map(fn ($c) => self::ARQUIVOS[$c] ?? [], self::categorias($peca)));
        if (!isset($aceitos[$mime])) {
            throw new BusinessException("{$peca['nome']}: tipo de arquivo não aceito. Envie " . implode(', ', array_unique(array_values($aceitos))) . '.');
        }
        $pesoKb = (int) ceil(filesize($tmp) / 1024);
        $larg = $alt = null;
        $medida = false;
        if (isset(self::ARQUIVOS['imagem'][$mime])) {
            $info = @getimagesize($tmp);
            if (!$info) {
                throw new BusinessException('Não foi possível ler a imagem. Confira o arquivo e envie de novo.');
            }
            [$larg, $alt] = [(int) $info[0], (int) $info[1]];
            $dims = self::dimensoes($peca);
            if ($dims) {
                $ok = (bool) array_filter($dims, fn ($d) => self::confere($d, $larg, $alt));
                if (!$ok) {
                    throw new BusinessException("{$peca['nome']}: a imagem tem {$larg}x{$alt} px, mas a tabela pede " . implode(' ou ', $dims) . ' px. Peça a peça no tamanho exato ao cliente.');
                }
                $medida = true;
            }
            if ($peca['peso_max_kb'] && $pesoKb > (int) $peca['peso_max_kb']) {
                throw new BusinessException("{$peca['nome']}: a imagem tem {$pesoKb} KB, acima do limite de {$peca['peso_max_kb']} KB da tabela.");
            }
        }
        return Database::transaction(function () use ($piId, $peca, $numero, $arquivo, $mime, $larg, $alt, $pesoKb, $medida) {
            $anexoId = AnexoService::enviar($piId, 'peca', $arquivo, [$mime]);
            Database::insert('pi_pecas', ['pi_id' => $piId, 'formato_peca_id' => (int) $peca['id'], 'numero' => $numero, 'anexo_id' => $anexoId,
                'largura' => $larg, 'altura' => $alt, 'peso_kb' => $pesoKb, 'medida' => $medida ? 1 : 0, 'enviado_por' => (int) Auth::id()]);
            $qual = $peca['sigla'] . ' · ' . $peca['nome'] . ((int) $peca['quantidade'] > 1 ? " {$numero}/{$peca['quantidade']}" : '');
            PiService::historico($piId, null, null, 'Peça digital enviada: ' . $qual . ($medida ? " ({$larg}x{$alt} px conferido)" : ' (sem medição)'));
            return ['medida' => $medida, 'largura' => $larg, 'altura' => $alt];
        });
    }

    /** @return list<string> */
    public static function dimensoes(array $p): array
    {
        return array_values(array_filter(array_map(fn ($d) => strtolower(str_replace(' ', '', $d)), explode(',', (string) $p['dimensoes']))));
    }

    /** @return list<string> */
    private static function categorias(array $p): array
    {
        return array_values(array_filter(array_map('trim', explode(',', (string) $p['arquivos'])), fn ($c) => isset(self::ARQUIVOS[$c])));
    }

    /** "970x250" exige exatamente; "350x*" exige só a largura. */
    public static function confere(string $dim, int $larg, int $alt): bool
    {
        if (!preg_match('/^(\d+)x(\d+|\*)$/', $dim, $m)) {
            return false;
        }
        return (int) $m[1] === $larg && ($m[2] === '*' || (int) $m[2] === $alt);
    }

    /**
     * Linhas do cadastro de peças a partir do texto da tela de Formatos (uma peça por linha):
     *   Nome | 970x250,970x150 | 200 | imagem,html5 | 1 | observação
     * @return list<array<string,mixed>>
     */
    public static function lerTexto(string $texto): array
    {
        $out = [];
        foreach (preg_split('/\R/', $texto) ?: [] as $i => $linha) {
            if (trim($linha) === '') {
                continue;
            }
            $c = array_map('trim', explode('|', $linha)) + ['', '', '', '', '', ''];
            $n = $i + 1;
            if ($c[0] === '') {
                throw new BusinessException("Peças, linha {$n}: informe o nome da peça.");
            }
            $dims = implode(',', array_filter(array_map(fn ($d) => strtolower(str_replace(' ', '', $d)), explode(',', $c[1]))));
            foreach (array_filter(explode(',', $dims)) as $d) {
                if (!preg_match('/^\d{2,4}x(\d{2,4}|\*)$/', $d)) {
                    throw new BusinessException("Peças, linha {$n}: tamanho \"{$d}\" inválido. Use largura x altura, como 970x250 (ou 350x* para altura livre).");
                }
            }
            $arq = implode(',', array_filter(array_map('trim', explode(',', strtolower($c[3] ?: 'imagem,html5')))));
            foreach (explode(',', $arq) as $a) {
                if (!isset(self::ARQUIVOS[$a])) {
                    throw new BusinessException("Peças, linha {$n}: tipo de arquivo \"{$a}\" inválido. Use imagem, html5, video ou tag.");
                }
            }
            $out[] = ['ordem' => count($out) + 1, 'nome' => mb_substr($c[0], 0, 80), 'dimensoes' => $dims ?: null, 'peso_max_kb' => ctype_digit($c[2]) ? (int) $c[2] : null,
                'arquivos' => $arq, 'quantidade' => max(1, min(20, (int) ($c[4] ?: 1))), 'observacao' => $c[5] !== '' ? mb_substr($c[5], 0, 160) : null];
        }
        return $out;
    }

    /** Texto para editar as peças na tela de Formatos (inverso de lerTexto). */
    public static function paraTexto(int $formatoId): string
    {
        return implode("\n", array_map(
            fn ($p) => implode(' | ', [$p['nome'], (string) $p['dimensoes'], (string) ($p['peso_max_kb'] ?? ''), $p['arquivos'], (string) $p['quantidade'], (string) ($p['observacao'] ?? '')]),
            Database::all('SELECT * FROM formato_pecas WHERE formato_id = ? ORDER BY ordem', [$formatoId])
        ));
    }

    /**
     * Grava as peças do formato. Peças já usadas em PIs não são apagadas (o histórico das PIs depende delas):
     * as linhas são atualizadas na ordem e as que sobram, sem uso, são removidas.
     * @param list<array<string,mixed>> $pecas
     */
    public static function salvarDoFormato(int $formatoId, array $pecas): void
    {
        $atuais = Database::all('SELECT id FROM formato_pecas WHERE formato_id = ? ORDER BY ordem, id', [$formatoId]);
        foreach ($pecas as $k => $p) {
            if (isset($atuais[$k])) {
                Database::update('formato_pecas', $p, ['id' => (int) $atuais[$k]['id']]);
            } else {
                Database::insert('formato_pecas', $p + ['formato_id' => $formatoId]);
            }
        }
        foreach (array_slice($atuais, count($pecas)) as $sobra) {
            if (Database::value('SELECT COUNT(*) FROM pi_pecas WHERE formato_peca_id = ?', [(int) $sobra['id']])) {
                throw new BusinessException('Há PIs com peças enviadas para uma peça removida deste formato. Mantenha a linha (ajuste o nome ou o tamanho) em vez de apagá-la.');
            }
            Database::query('DELETE FROM formato_pecas WHERE id = ?', [(int) $sobra['id']]);
        }
    }
}
