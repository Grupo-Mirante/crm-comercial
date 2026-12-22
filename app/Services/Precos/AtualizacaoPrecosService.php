<?php

declare(strict_types=1);

namespace App\Services\Precos;

use App\Core\App;
use App\Core\BusinessException;
use App\Core\Config;
use App\Core\Database;
use App\Core\HttpException;
use App\Core\ValidationException;
use App\Services\Auditoria;
use App\Services\Auth;
use App\Services\Calculo\Catalogo;
use App\Services\Calculo\DiasExibicao;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

/**
 * Atualização da tabela de preços de UM veículo por planilha (Globo a cada 3 meses, Imirante quando mudar).
 *
 * 1. enviar(): confere e lê a planilha, guarda o arquivo original (storage/uploads/precos, fora da pasta pública,
 *    com SHA-256) e registra um rascunho com o que muda (anterior → novo) e as linhas não reconhecidas.
 * 2. aplicar(): grava os novos preços como vigências a partir da data informada. PIs emitidas antes dessa data
 *    continuam com os preços antigos; a partir dela, com os novos — mesmo que a veiculação seja no mês seguinte.
 * 3. descartar(): encerra o rascunho sem mudar preço. O arquivo continua guardado para auditoria.
 *
 * Formatos de planilha aceitos (xlsx, xls ou csv; a linha de títulos é encontrada sozinha, em qualquer aba):
 *   - "larga": Sigla | Programa | MA1 | IMP | CDO … (uma coluna por praça/tabela, com o preço do 30" na TV);
 *   - "longa": Sigla | Programa | Praça (ou Tabela) | [Tipo] | [Duração] | Valor.
 * A planilha modelo de cada veículo (modelo()) sai já preenchida com os preços de hoje, no formato que ele usa.
 */
final class AtualizacaoPrecosService
{
    private const EXT = [
        'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet' => 'xlsx',
        'application/zip' => 'xlsx',
        'application/vnd.ms-excel' => 'xls',
        'application/CDFV2' => 'xls',
        'application/x-ole-storage' => 'xls',
        'text/csv' => 'csv',
        'text/plain' => 'csv',
        'application/csv' => 'csv',
    ];
    private const LEITOR = ['xlsx' => 'Xlsx', 'xls' => 'Xls', 'csv' => 'Csv'];
    private const MAX_LINHAS = 100000;

    // ------------------------------------------------------------------ envio

    /**
     * @param array<string,mixed> $arquivo item de $_FILES
     * @return int id da atualização (rascunho)
     */
    public static function enviar(int $veiculoId, string $vigenteDesde, string $observacao, array $arquivo): int
    {
        $v = Database::first('SELECT * FROM veiculos WHERE id = ?', [$veiculoId]);
        $desde = data_iso($vigenteDesde);
        $e = [];
        if (!$v) {
            $e['veiculo_id'] = 'Escolha o veículo.';
        }
        if ($desde === '' || !checkdate((int) substr($desde, 5, 2), (int) substr($desde, 8, 2), (int) substr($desde, 0, 4)) || $desde < '2000-01-01' || $desde > '2100-12-31') {
            $e['vigente_desde'] = 'Informe a data a partir da qual a nova tabela vale.';
        }
        if ($e) {
            throw new ValidationException($e);
        }
        $ano = (int) substr($desde, 0, 4);
        [$tmp, $nome, $mime, $ext, $tamanho] = self::conferirArquivo($arquivo);
        // tudo numa transação: se a planilha não servir, as tabelas do ano novo criadas aqui são desfeitas
        return Database::transaction(fn () => self::registrar($v, $ano, $desde, $observacao, $tmp, $nome, $mime, $ext, $tamanho));
    }

    /** @param array<string,mixed> $v veículo */
    private static function registrar(array $v, int $ano, string $desde, string $observacao, string $tmp, string $nome, string $mime, string $ext, int $tamanho): int
    {
        $veiculoId = (int) $v['id'];
        $tabelas = self::tabelasDoVeiculo($veiculoId, $ano);
        $copiadoDe = null;
        if (!$tabelas) {
            // ex.: tabela da Globo de janeiro/2027 enviada em dezembro/2026: cria as praças de 2027 SÓ deste veículo,
            // copiando as do último ano (preços e audiência), e a planilha atualiza por cima a partir da vigência
            $copiadoDe = self::criarTabelasDoAno($veiculoId, $ano);
            $tabelas = self::tabelasDoVeiculo($veiculoId, $ano);
            if (!$tabelas) {
                throw new BusinessException("{$v['nome']} não tem tabelas de {$ano} nem de anos anteriores. Cadastre as praças em Tabelas de preços.");
            }
        }
        $lido = self::ler($tmp, $ext, $v, $tabelas, $desde);
        if ($copiadoDe !== null) {
            array_unshift($lido['avisos'], "As tabelas de {$ano} de {$v['nome']} foram criadas a partir das de {$copiadoDe} (praças, preços e audiência). Os outros veículos não mudam.");
        }
        if (!$lido['itens'] && !$lido['novos']) {
            $exemplos = array_slice(array_map(fn ($n) => "linha {$n['linha']}: {$n['texto']} ({$n['motivo']})", $lido['nao_encontrados']), 0, 5);
            throw new BusinessException('Nenhum preço da planilha foi reconhecido para ' . $v['nome'] . '. '
                . ($lido['erro'] ?? '') . ($exemplos ? ' Exemplos: ' . implode('; ', $exemplos) . '.' : ''));
        }

        // valor anterior = o que vale na véspera da nova vigência
        $vespera = date('Y-m-d', strtotime($desde . ' -1 day'));
        $anteriores = self::valoresNaData(array_column($tabelas, 'id'), $vespera);
        // igual = já é o preço que vale na data da vigência (ex.: a mesma planilha enviada de novo depois de aplicada)
        $naVigencia = self::valoresNaData(array_column($tabelas, 'id'), $desde);
        $itens = [];
        $iguais = 0;
        $novos = 0;
        foreach ($lido['itens'] as $i) {
            $ant = $anteriores[PrecosVigencia::chaveDe($i)] ?? null;
            $vig = $naVigencia[PrecosVigencia::chaveDe($i)] ?? null;
            if ($vig !== null && abs($vig - $i['valor']) < 0.005) {
                $iguais++;
                continue;
            }
            if ($ant === null) {
                $novos++;
            }
            $itens[] = $i + ['valor_anterior' => $ant];
        }

        // guarda o arquivo original (auditoria): nome aleatório, fora da pasta pública, com hash
        $rel = 'precos/' . date('Y/m') . '/' . bin2hex(random_bytes(16)) . '.' . $ext;
        $dest = App::root() . '/storage/uploads/' . $rel;
        if (!is_dir(dirname($dest))) {
            mkdir(dirname($dest), 0750, true);
        }
        $ok = PHP_SAPI === 'cli' ? copy($tmp, $dest) : move_uploaded_file($tmp, $dest);
        if (!$ok) {
            throw new BusinessException('Não foi possível gravar o arquivo no servidor.');
        }
        @chmod($dest, 0640);

        // programas novos ficam junto das linhas não reconhecidas, marcados com "criar": são cadastrados ao aplicar
        $precosNovos = 0;
        $naoEncJson = $lido['nao_encontrados'];
        foreach ($lido['novos'] as $pn) {
            $precosNovos += count($pn['precos']);
            $naoEncJson[] = ['linha' => $pn['linha'], 'aba' => '', 'texto' => $pn['sigla'] . ' — ' . $pn['nome'], 'motivo' => 'programa novo: será cadastrado ao aplicar', 'criar' => $pn];
        }
        $id = Database::transaction(function () use ($veiculoId, $ano, $desde, $observacao, $nome, $rel, $mime, $tamanho, $dest, $itens, $iguais, $novos, $lido, $precosNovos, $naoEncJson) {
            $id = Database::insert('precos_atualizacoes', [
                'veiculo_id' => $veiculoId, 'ano_tabela' => $ano, 'vigente_desde' => $desde, 'situacao' => 'rascunho',
                'arquivo_nome' => $nome, 'arquivo_caminho' => $rel, 'arquivo_mime' => $mime, 'arquivo_tamanho' => $tamanho, 'arquivo_sha256' => hash_file('sha256', $dest),
                'observacao' => mb_substr(trim($observacao), 0, 500) ?: null,
                'qtd_alterados' => count($itens) - $novos, 'qtd_novos' => $novos + $precosNovos, 'qtd_iguais' => $iguais, 'qtd_nao_encontrados' => count($lido['nao_encontrados']),
                'nao_encontrados' => $naoEncJson ? json_encode($naoEncJson, JSON_UNESCAPED_UNICODE) : null,
                'avisos' => $lido['avisos'] ? json_encode($lido['avisos'], JSON_UNESCAPED_UNICODE) : null,
                'enviado_por' => (int) Auth::id(),
            ]);
            foreach ($itens as $i) {
                Database::insert('precos_atualizacao_itens', ['atualizacao_id' => $id, 'linha' => $i['linha'], 'tabela_preco_id' => $i['tabela_preco_id'],
                    'programa_id' => $i['programa_id'], 'formato_id' => $i['formato_id'], 'tipo' => $i['tipo'], 'duracao_seg' => $i['duracao_seg'],
                    'valor_anterior' => $i['valor_anterior'], 'valor_novo' => $i['valor']]);
            }
            return $id;
        });
        Auditoria::registrar('precos_planilha_enviada', 'precos_atualizacao', $id,
            "Planilha de preços {$nome} enviada para {$v['nome']} (vigente desde " . data_br($desde) . '): ' . count($itens) . ' preços a mudar, ' . $iguais . ' iguais, ' . count($lido['nao_encontrados']) . ' linhas não reconhecidas');
        return $id;
    }

    /** Grava os preços do rascunho como vigências a partir da data informada no envio. */
    public static function aplicar(int $id): int
    {
        $a = self::obter($id);
        if ($a['situacao'] !== 'rascunho') {
            throw new BusinessException('Esta atualização já foi ' . ($a['situacao'] === 'aplicada' ? 'aplicada' : 'descartada') . '.');
        }
        $n = Database::transaction(function () use ($a) {
            $itens = Database::all('SELECT * FROM precos_atualizacao_itens WHERE atualizacao_id = ? ORDER BY id', [(int) $a['id']]);
            // recalcula o valor anterior: outra atualização pode ter sido aplicada depois do envio
            $vespera = date('Y-m-d', strtotime($a['vigente_desde'] . ' -1 day'));
            $anteriores = self::valoresNaData(array_values(array_unique(array_map(fn ($i) => (int) $i['tabela_preco_id'], $itens))), $vespera);
            $n = 0;
            foreach ($itens as $i) {
                $ant = $anteriores[PrecosVigencia::chaveDe($i)] ?? null;
                if ($ant !== ($i['valor_anterior'] !== null ? (float) $i['valor_anterior'] : null)) {
                    Database::query('UPDATE precos_atualizacao_itens SET valor_anterior = ? WHERE id = ?', [$ant, (int) $i['id']]);
                }
                PrecosVigencia::gravar((int) $i['tabela_preco_id'], $i['programa_id'] !== null ? (int) $i['programa_id'] : null, $i['formato_id'] !== null ? (int) $i['formato_id'] : null,
                    (string) $i['tipo'], $i['duracao_seg'] !== null ? (int) $i['duracao_seg'] : null, (string) $a['vigente_desde'], (float) $i['valor_novo'], $ant, (int) $a['id'], Auth::id());
                $n++;
            }
            $n += self::criarProgramasNovos($a);
            Database::query("UPDATE precos_atualizacoes SET situacao = 'aplicada', aplicado_por = ?, aplicado_em = NOW() WHERE id = ? AND situacao = 'rascunho'", [Auth::id(), (int) $a['id']]);
            PrecosVigencia::sincronizar((int) $a['veiculo_id']);
            return $n;
        });
        Auditoria::registrar('precos_planilha_aplicada', 'precos_atualizacao', $id,
            "Tabela de preços de {$a['veiculo']} atualizada pela planilha {$a['arquivo_nome']}: {$n} preços, vigentes desde " . data_br($a['vigente_desde']));
        return $n;
    }

    /** @param array<string,mixed> $a atualização @return list<array<string,mixed>> programas que a planilha trouxe e o CRM não tem */
    public static function programasNovos(array $a): array
    {
        return array_values(array_map(fn ($e) => $e['criar'], array_filter(json_decode((string) ($a['nao_encontrados'] ?? ''), true) ?: [], fn ($e) => !empty($e['criar']))));
    }

    /**
     * Cadastra os programas que a planilha trouxe e o CRM não tinha (com dias, horário e índice do 15" quando a planilha
     * traz) e grava os preços deles a partir da vigência. Se o programa já tiver sido cadastrado depois do envio, só grava os preços.
     * @param array<string,mixed> $a atualização
     * @return int preços gravados
     */
    private static function criarProgramasNovos(array $a): int
    {
        $n = 0;
        foreach (self::programasNovos($a) as $pn) {
            $pid = (int) Database::value('SELECT id FROM programas WHERE veiculo_id = ? AND sigla = ?', [(int) $a['veiculo_id'], $pn['sigla']]);
            if (!$pid) {
                $mascara = DiasExibicao::mascara($pn['dias']);
                $d = ['veiculo_id' => (int) $a['veiculo_id'], 'sigla' => $pn['sigla'], 'nome' => $pn['nome'],
                    'dias_exibicao' => $pn['dias'] !== null ? mb_substr(self::diasTexto($pn['dias']) ?? $pn['dias'], 0, 40) : null, 'dias_mascara' => $mascara,
                    'faixa_horaria' => $pn['faixa'], 'indice_15s' => $a['veiculo_tipo'] === 'TV' ? $pn['indice_15s'] : null, 'ativo' => 1];
                $pid = Database::insert('programas', $d);
                Auditoria::registrar('programa_criado', 'programa', $pid, "Programa {$pn['sigla']} — {$pn['nome']} cadastrado pela planilha {$a['arquivo_nome']}", null, $d);
            }
            foreach ($pn['precos'] as $p) {
                $dur = $p['duracao_seg'] !== null ? (int) $p['duracao_seg'] : null;
                $ant = PrecosVigencia::valorEm((int) $p['tabela_preco_id'], $pid, null, (string) $p['tipo'], $dur, date('Y-m-d', strtotime($a['vigente_desde'] . ' -1 day')));
                Database::insert('precos_atualizacao_itens', ['atualizacao_id' => (int) $a['id'], 'linha' => (int) $p['linha'], 'tabela_preco_id' => (int) $p['tabela_preco_id'],
                    'programa_id' => $pid, 'formato_id' => null, 'tipo' => $p['tipo'], 'duracao_seg' => $dur, 'valor_anterior' => $ant, 'valor_novo' => $p['valor']]);
                PrecosVigencia::gravar((int) $p['tabela_preco_id'], $pid, null, (string) $p['tipo'], $dur, (string) $a['vigente_desde'], (float) $p['valor'], $ant, (int) $a['id'], Auth::id());
                $n++;
            }
        }
        return $n;
    }

    /** "Seg/Ter/Qua/Qui/Sex" (Globo) → "SEG/SEX", como no cadastro; null se não der para entender. */
    public static function diasTexto(?string $dias): ?string
    {
        if ($dias === null || trim($dias) === '') {
            return null;
        }
        $mascara = DiasExibicao::mascara($dias);
        if ($mascara === null) {
            return null;
        }
        $nomes = ['DOM', 'SEG', 'TER', 'QUA', 'QUI', 'SEX', 'SÁB'];
        $txt = match ($mascara) {
            62 => 'SEG/SEX', 126 => 'SEG/SÁB', 127 => 'DIÁRIO', 65 => 'SÁB/DOM',
            default => implode('/', array_values(array_filter($nomes, fn ($k) => ($mascara >> $k) & 1, ARRAY_FILTER_USE_KEY))),
        };
        return DiasExibicao::mascara($txt) === $mascara ? $txt : null;
    }

    public static function descartar(int $id): void
    {
        $a = self::obter($id);
        if ($a['situacao'] !== 'rascunho') {
            throw new BusinessException('Só dá para descartar uma atualização ainda não aplicada.');
        }
        Database::query("UPDATE precos_atualizacoes SET situacao = 'descartada', descartado_por = ?, descartado_em = NOW() WHERE id = ?", [Auth::id(), $id]);
        Auditoria::registrar('precos_planilha_descartada', 'precos_atualizacao', $id, "Planilha {$a['arquivo_nome']} de {$a['veiculo']} descartada sem alterar preços");
    }

    /** @return array<string,mixed> */
    public static function obter(int $id): array
    {
        return Database::first(
            'SELECT a.*, v.nome AS veiculo, v.tipo AS veiculo_tipo, ue.nome AS enviado_por_nome, ua.nome AS aplicado_por_nome, ud.nome AS descartado_por_nome
               FROM precos_atualizacoes a JOIN veiculos v ON v.id = a.veiculo_id
               JOIN usuarios ue ON ue.id = a.enviado_por LEFT JOIN usuarios ua ON ua.id = a.aplicado_por LEFT JOIN usuarios ud ON ud.id = a.descartado_por
              WHERE a.id = ?',
            [$id]
        ) ?? throw new HttpException(404, 'Atualização de preços não encontrada.');
    }

    /** @return list<array<string,mixed>> itens com tabela, sigla e nome do programa/formato */
    public static function itens(int $id): array
    {
        return Database::all(
            'SELECT i.*, t.codigo, t.descricao AS tabela_descricao, COALESCE(p.sigla, f.sigla) AS sigla, COALESCE(p.nome, f.nome) AS nome
               FROM precos_atualizacao_itens i JOIN tabelas_precos t ON t.id = i.tabela_preco_id
               LEFT JOIN programas p ON p.id = i.programa_id LEFT JOIN formatos_midia f ON f.id = i.formato_id
              WHERE i.atualizacao_id = ? ORDER BY t.ordem, nome, i.tipo, i.duracao_seg',
            [$id]
        );
    }

    /** @return array{0:string,1:array<string,mixed>} caminho do arquivo original e registro */
    public static function arquivo(int $id): array
    {
        $a = self::obter($id);
        $path = App::root() . '/storage/uploads/' . $a['arquivo_caminho'];
        if (str_contains((string) $a['arquivo_caminho'], '..') || !is_file($path)) {
            throw new HttpException(404, 'Arquivo não encontrado no servidor.');
        }
        return [$path, $a];
    }

    // ------------------------------------------------------------------ leitura da planilha

    /**
     * Lê a planilha em fluxo (a lista da Globo tem ~54 mil linhas, todas as afiliadas do país).
     * Linhas de praças que o veículo não tem (ex.: MS1, POR na lista nacional da Globo) são ignoradas e só contadas.
     * Se a planilha traz o mês de exibição (data_exibicao) e o preço muda de mês para mês, vale o do mês da vigência.
     * @param array<string,mixed> $veiculo
     * @param list<array<string,mixed>> $tabelas tabelas do veículo no ano (id, codigo, descricao)
     * @return array{itens:list<array<string,mixed>>,nao_encontrados:list<array<string,mixed>>,avisos:list<string>,erro?:string}
     */
    public static function ler(string $path, string $ext, array $veiculo, array $tabelas, ?string $vigenteDesde = null): array
    {
        $tipo = (string) $veiculo['tipo'];
        $mesVigencia = $vigenteDesde ? substr($vigenteDesde, 0, 7) : null;
        $itensDoVeiculo = self::itensDoVeiculo((int) $veiculo['id'], $tipo);
        $out = ['itens' => [], 'nao_encontrados' => [], 'avisos' => [], 'novos' => []];
        $naoEnc = [];
        $porChave = [];     // chave → item (sem mês de exibição: vale a última linha)
        $porMes = [];       // chave → [mês → item] (com mês de exibição)
        $outrasPracas = [];
        $celulas = 0;
        $comCabecalho = 0;
        $cacheItem = [];
        $novos = [];        // sigla → programa a cadastrar
        foreach (self::abas($path, $ext) as $titulo => $linhas) {
            $cab = null;
            foreach ($linhas as $n => $l) {
                $celulas += count(array_filter($l, fn ($c) => $c !== null && $c !== ''));
                if ($cab === null) {
                    if ($n < 40) {
                        $cab = self::cabecalho([$n => $l], $tabelas, $tipo);
                        if ($cab !== null) {
                            $comCabecalho++;
                        }
                    }
                    continue;
                }
                $num = $n + 1;
                $sigla = $cab['sigla'] !== null ? trim((string) ($l[$cab['sigla']] ?? '')) : '';
                $nome = $cab['nome'] !== null ? trim((string) ($l[$cab['nome']] ?? '')) : '';
                if ($sigla === '' && $nome === '') {
                    continue;
                }
                $valores = [];
                if ($cab['wide']) {
                    foreach ($cab['wide'] as $col => $tid) {
                        $valores[] = [$tid, $l[$col] ?? null];
                    }
                } else {
                    $tid = $cab['tabela_fixa'];
                    if ($cab['tabela'] !== null) {
                        $txt = trim((string) ($l[$cab['tabela']] ?? ''));
                        $tid = self::resolverTabela($txt, $tabelas);
                        if ($tid === null) {
                            $outrasPracas[$txt === '' ? '(em branco)' : $txt] = ($outrasPracas[$txt === '' ? '(em branco)' : $txt] ?? 0) + 1;
                            continue;
                        }
                    }
                    $valores[] = [$tid, $l[$cab['valor']] ?? null];
                }
                $valores = array_values(array_filter(array_map(fn ($x) => [$x[0], self::valorCelula($x[1])], $valores), fn ($x) => $x[1] !== null));
                if (!$valores) {
                    continue; // título de bloco ou sem preço
                }
                $ck = $sigla . "\x1f" . $nome;
                $item = array_key_exists($ck, $cacheItem) ? $cacheItem[$ck] : ($cacheItem[$ck] = self::resolverItem($sigla, $nome, $itensDoVeiculo));
                if ($item === null) {
                    $siglaNova = mb_strtoupper(Catalogo::sigla(str_replace(' - ', ' — ', $sigla !== '' ? $sigla : '')));
                    if ($tipo !== 'Digital' && $nome !== '' && preg_match('/^[A-Z0-9]{2,12}$/', $siglaNova)) {
                        // programa que o CRM ainda não tem: entra na conferência e é cadastrado ao aplicar, com os preços da planilha
                        $novos[$siglaNova] ??= ['sigla' => $siglaNova, 'nome' => mb_substr($nome, 0, 120), 'linha' => $num,
                            'dias' => null, 'faixa' => null, 'indice_15s' => null];
                        $nv = &$novos[$siglaNova];
                        if ($nv['dias'] === null && $cab['dias'] !== null && trim((string) ($l[$cab['dias']] ?? '')) !== '') {
                            $nv['dias'] = trim((string) $l[$cab['dias']]);
                        }
                        if ($nv['faixa'] === null && $cab['hora_ini'] !== null) {
                            $ini = self::hora($l[$cab['hora_ini']] ?? null);
                            $fim = $cab['hora_fim'] !== null ? self::hora($l[$cab['hora_fim']] ?? null) : null;
                            $nv['faixa'] = $ini !== null ? ($fim !== null ? "{$ini} às {$fim}" : $ini) : null;
                        }
                        if ($nv['indice_15s'] === null && $cab['valor15'] !== null && $tipo === 'TV') {
                            $v15 = self::valorCelula($l[$cab['valor15']] ?? null);
                            $v30 = $valores[0][1];
                            if ($v15 > 0 && $v30 > 0 && $v15 / $v30 > 0 && $v15 / $v30 <= 4) {
                                $nv['indice_15s'] = round($v15 / $v30, 4);
                            }
                        }
                        unset($nv);
                        $item = ['id' => null, 'sigla' => $siglaNova, 'nome' => $nome, 'novo' => true];
                    } else {
                        $texto = trim($sigla . ($sigla !== '' && $nome !== '' ? ' — ' : '') . $nome);
                        $naoEnc[$texto] ??= ['linha' => $num, 'aba' => $titulo, 'texto' => $texto, 'motivo' => $tipo === 'Digital' ? 'formato não cadastrado' : 'programa não cadastrado (sem sigla válida para cadastrar)'];
                        continue;
                    }
                }
                $tipoTxt = $cab['tipo'] !== null ? normaliza((string) ($l[$cab['tipo']] ?? '')) : '';
                $dur = $cab['duracao'] !== null ? (int) preg_replace('/\D/', '', (string) ($l[$cab['duracao']] ?? '')) : 0;
                $ehCota = $tipoTxt !== '' && (str_contains($tipoTxt, 'cota') || str_contains($tipoTxt, 'patroc') || str_contains($tipoTxt, 'vinheta'));
                [$tipoPreco, $duracao, $motivo] = match ($tipo) {
                    'Digital' => ['unitario', null, null],
                    'TV' => $ehCota
                        ? ['cota_patrocinio', $dur ?: null, $dur ? null : 'informe a duração da vinheta da cota']
                        : ($dur && $dur !== 30 ? [null, null, "só o preço do 30\" é importado (os demais saem pelo índice de duração); linha com {$dur}\""] : ['base_30s', null, null]),
                    default => $ehCota ? ['cota_patrocinio', null, null] : ['duracao', $dur ?: null, $dur ? null : 'informe a duração (segundos)'],
                };
                if ($motivo !== null) {
                    $naoEnc[$item['sigla'] . '|' . $motivo] ??= ['linha' => $num, 'aba' => $titulo, 'texto' => $item['sigla'] . ' — ' . $item['nome'], 'motivo' => $motivo];
                    continue;
                }
                $mes = $cab['exibicao'] !== null ? self::mesDe($l[$cab['exibicao']] ?? null) : null;
                foreach ($valores as [$tid, $valor]) {
                    if ($valor <= 0) {
                        if (count($out['avisos']) < 50) {
                            $out['avisos'][] = "{$titulo} · linha {$num}: {$item['sigla']} com preço zero ou negativo foi ignorado.";
                        }
                        continue;
                    }
                    $i = ['linha' => $num, 'tabela_preco_id' => $tid, 'programa_id' => $tipo === 'Digital' ? null : $item['id'], 'formato_id' => $tipo === 'Digital' ? $item['id'] : null,
                        'tipo' => $tipoPreco, 'duracao_seg' => $duracao, 'valor' => round($valor, 2), 'sigla' => $item['sigla']];
                    $k = (!empty($item['novo']) ? 'novo:' . $item['sigla'] . ':' : '') . PrecosVigencia::chaveDe($i);
                    if ($mes !== null) {
                        $porMes[$k][$mes] = $i;
                        continue;
                    }
                    if (isset($porChave[$k]) && abs($porChave[$k]['valor'] - $i['valor']) >= 0.005 && count($out['avisos']) < 50) {
                        $out['avisos'][] = "{$titulo} · linha {$num}: {$item['sigla']} aparece de novo com outro preço (vale o da linha {$num}, não o da linha {$porChave[$k]['linha']}).";
                    }
                    $porChave[$k] = $i;
                }
            }
        }

        // preço por mês de exibição: vale o do mês da vigência (ou o primeiro mês da lista, se o programa não passa nele)
        $codigos = array_column($tabelas, 'codigo', 'id');
        $variam = [];
        foreach ($porMes as $k => $meses) {
            ksort($meses);
            $escolhido = $mesVigencia !== null && isset($meses[$mesVigencia]) ? $meses[$mesVigencia] : reset($meses);
            $porChave[$k] = $escolhido;
            $vals = array_unique(array_map(fn ($i) => (string) $i['valor'], $meses));
            if (count($vals) > 1) {
                $variam[] = $escolhido['sigla'] . ' ' . $codigos[(int) $escolhido['tabela_preco_id']] . ' ('
                    . implode(', ', array_map(fn ($m, $i) => substr($m, 5, 2) . '/' . substr($m, 0, 4) . ' ' . moeda($i['valor']), array_keys($meses), $meses)) . ')';
            }
        }
        if ($variam) {
            $out['avisos'][] = count($variam) . ' preço(s) mudam conforme o mês de exibição; o CRM usa o do mês da vigência ('
                . ($mesVigencia ? substr($mesVigencia, 5, 2) . '/' . substr($mesVigencia, 0, 4) : 'primeiro mês') . '): ' . implode('; ', array_slice($variam, 0, 15)) . (count($variam) > 15 ? '; …' : '') . '.';
        }
        if ($outrasPracas) {
            arsort($outrasPracas);
            $lista = array_keys($outrasPracas);
            $out['avisos'][] = numero(array_sum($outrasPracas)) . ' linha(s) de ' . count($lista) . ' praça(s) que ' . $veiculo['nome'] . ' não tem foram ignoradas ('
                . implode(', ', array_slice($lista, 0, 12)) . (count($lista) > 12 ? ' e outras' : '') . '). Praças lidas: ' . implode(', ', $codigos) . '.';
        }
        $out['itens'] = [];
        foreach ($porChave as $k => $i) {
            if (str_starts_with((string) $k, 'novo:')) {
                $novos[$i['sigla']]['precos'][] = ['linha' => $i['linha'], 'tabela_preco_id' => $i['tabela_preco_id'], 'codigo' => $codigos[(int) $i['tabela_preco_id']],
                    'tipo' => $i['tipo'], 'duracao_seg' => $i['duracao_seg'], 'valor' => $i['valor']];
                continue;
            }
            unset($i['sigla']);
            $out['itens'][] = $i;
        }
        $out['novos'] = array_values(array_filter($novos, fn ($n) => !empty($n['precos'])));
        $out['nao_encontrados'] = array_values($naoEnc);
        if ($celulas === 0) {
            $out['erro'] = 'A planilha está vazia. Se ela veio do Power BI (como a lista de programas da Globo), abra no Excel, clique em Dados › Atualizar tudo, salve e envie de novo; ou use a planilha modelo do CRM.';
        } elseif ($comCabecalho === 0) {
            $out['erro'] = 'Não achei a linha de títulos. A planilha precisa de uma coluna com a sigla (ou mnemônico) ou o nome do '
                . ($tipo === 'Digital' ? 'formato' : 'programa') . ' e de uma coluna por praça (' . implode(', ', $codigos) . ') ou das colunas Praça (ou abrangência) e Valor (ou preco_30s). Baixe a planilha modelo do veículo para ver o formato.';
        } elseif (!$out['itens'] && !$out['novos'] && $outrasPracas && !$naoEnc) {
            $out['erro'] = 'Nenhuma linha é das praças de ' . $veiculo['nome'] . ' (' . implode(', ', $codigos) . ').';
        }
        return $out;
    }

    /** 0,5417 (hora do Excel), "13:00:00", "13h00" → "13:00". */
    private static function hora(mixed $v): ?string
    {
        if (is_int($v) || is_float($v) || (is_string($v) && is_numeric($v))) {
            $f = (float) $v - floor((float) $v);
            $min = (int) round($f * 1440) % 1440;
            return sprintf('%02d:%02d', intdiv($min, 60), $min % 60);
        }
        if ($v instanceof \DateTimeInterface) {
            return $v->format('H:i');
        }
        return preg_match('/^(\d{1,2})[:h](\d{2})/i', trim((string) $v), $m) ? sprintf('%02d:%s', (int) $m[1], $m[2]) : null;
    }

    /** "2027-01-01", 46388 (data do Excel), "01/01/2027" → "2027-01". */
    private static function mesDe(mixed $v): ?string
    {
        if ($v instanceof \DateTimeInterface) {
            return $v->format('Y-m');
        }
        if (is_int($v) || is_float($v) || (is_string($v) && is_numeric($v))) {
            return (float) $v > 20000 ? \PhpOffice\PhpSpreadsheet\Shared\Date::excelToDateTimeObject((float) $v)->format('Y-m') : null;
        }
        $s = trim((string) $v);
        if (preg_match('/^(\d{4})-(\d{2})/', $s, $m)) {
            return "{$m[1]}-{$m[2]}";
        }
        if (preg_match('/^\d{1,2}\/(\d{1,2})\/(\d{4})/', $s, $m)) {
            return $m[2] . '-' . str_pad($m[1], 2, '0', STR_PAD_LEFT);
        }
        return null;
    }

    /**
     * Abas da planilha, cada uma como gerador de linhas (índice 0 = linha 1).
     * .xlsx é lido em fluxo direto do XML (pouca memória mesmo com dezenas de milhares de linhas); .xls/.csv pelo PhpSpreadsheet.
     * @return iterable<string,iterable<int,list<mixed>>>
     */
    private static function abas(string $path, string $ext): iterable
    {
        if ($ext === 'xlsx') {
            $abas = XlsxFluxo::abas($path);
            if ($abas !== null) {
                foreach ($abas as $titulo => $arquivo) {
                    yield $titulo => XlsxFluxo::linhas($path, $arquivo);
                }
                return;
            }
        }
        try {
            $reader = IOFactory::createReader(self::LEITOR[$ext] ?? 'Xlsx');
            $reader->setReadDataOnly(true);
            $ss = $reader->load($path);
        } catch (\Throwable) {
            throw new BusinessException('Não foi possível abrir a planilha. Salve como Excel (.xlsx) e envie de novo.');
        }
        foreach ($ss->getAllSheets() as $ws) {
            yield $ws->getTitle() => self::linhasDaAba($ws);
        }
    }

    /** @return \Generator<int,list<mixed>> valores (fórmulas calculadas; se não der, o último valor salvo no Excel) */
    private static function linhasDaAba(\PhpOffice\PhpSpreadsheet\Worksheet\Worksheet $ws): \Generator
    {
        $maxCol = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::columnIndexFromString($ws->getHighestDataColumn());
        $maxRow = min($ws->getHighestDataRow(), self::MAX_LINHAS);
        for ($r = 1; $r <= $maxRow; $r++) {
            $linha = [];
            for ($c = 1; $c <= $maxCol; $c++) {
                $cell = $ws->getCell([$c, $r]);
                $v = $cell->getValue();
                if ($cell->isFormula()) {
                    try {
                        $v = $cell->getCalculatedValue();
                    } catch (\Throwable) {
                        $v = $cell->getOldCalculatedValue();
                    }
                }
                if ($v instanceof \PhpOffice\PhpSpreadsheet\RichText\RichText) {
                    $v = $v->getPlainText();
                }
                $linha[] = $v;
            }
            yield $r - 1 => $linha;
        }
    }

    /**
     * Reconhece a linha de títulos.
     * @param array<int,list<mixed>> $linhas uma linha (índice = número da linha - 1)
     * @param list<array<string,mixed>> $tabelas
     * @return array{linha:int,sigla:?int,nome:?int,tabela:?int,tipo:?int,duracao:?int,valor:?int,exibicao:?int,wide:array<int,int>,tabela_fixa:?int}|null
     */
    private static function cabecalho(array $linhas, array $tabelas, string $tipoVeiculo): ?array
    {
        foreach ($linhas as $n => $l) {
            $c = ['linha' => $n, 'sigla' => null, 'nome' => null, 'tabela' => null, 'tipo' => null, 'duracao' => null, 'valor' => null, 'exibicao' => null, 'wide' => [], 'tabela_fixa' => null,
                'dias' => null, 'hora_ini' => null, 'hora_fim' => null, 'valor15' => null];
            $valor30 = null;
            foreach ($l as $col => $h) {
                $t = normaliza(str_replace(['_', '”', '“', "''", '.', ':'], [' ', '"', '"', '"', '', ''], (string) ($h ?? '')));
                if ($t === '') {
                    continue;
                }
                $ehPreco = str_contains($t, 'valor') || str_contains($t, 'preco') || str_contains($t, 'custo');
                $tid = self::resolverTabela((string) $h, $tabelas);
                if ($tid !== null && !in_array($t, ['tabela', 'praca', 'valor'], true)) {
                    $c['wide'][$col] = $tid;
                } elseif ($c['sigla'] === null && (str_starts_with($t, 'sigla') || str_starts_with($t, 'mnemonico') || in_array($t, ['codigo', 'cod', 'codigo do programa', 'cod programa', 'codigo programa', 'codigo do formato', 'cod formato'], true))) {
                    $c['sigla'] = $col;
                } elseif ($c['tabela'] === null && (in_array($t, ['tabela', 'mercado', 'verba', 'emissora'], true) || str_starts_with($t, 'praca') || str_starts_with($t, 'abrangencia'))) {
                    $c['tabela'] = $col;
                } elseif ($c['tipo'] === null && in_array($t, ['tipo', 'tipo de preco', 'modalidade'], true)) {
                    $c['tipo'] = $col;
                } elseif ($c['duracao'] === null && (str_starts_with($t, 'duracao') || str_contains($t, 'segundos') || in_array($t, ['tempo', 'dur', 'seg'], true))) {
                    $c['duracao'] = $col;
                } elseif ($c['dias'] === null && str_starts_with($t, 'dias')) {
                    $c['dias'] = $col; // dias de exibição (para cadastrar programa novo)
                } elseif (str_starts_with($t, 'horario') || str_starts_with($t, 'hora inicial') || str_starts_with($t, 'hora final') || $t === 'inicio' || $t === 'fim') {
                    if (str_contains($t, 'final') || $t === 'fim') {
                        $c['hora_fim'] ??= $col;
                    } else {
                        $c['hora_ini'] ??= $col;
                    }
                } elseif ($c['exibicao'] === null && (str_contains($t, 'exibicao') || str_contains($t, 'veiculacao')) && (str_contains($t, 'data') || str_contains($t, 'mes'))) {
                    $c['exibicao'] = $col;
                } elseif ($ehPreco && preg_match('/(^|\D)30\s*("|s\b|seg|$)/', $t)) {
                    $valor30 ??= $col; // preço do 30" (a Globo manda preco_6s … preco_60s)
                } elseif ($ehPreco && preg_match('/(^|\D)\d{1,3}\s*("|s\b|seg)/', $t)) {
                    if (preg_match('/(^|\D)15\s*("|s\b|seg)/', $t)) {
                        $c['valor15'] ??= $col; // só para o índice do 15" de programa novo
                    }
                    continue; // preço de outra duração: sai pelo índice de duração do CRM
                } elseif ($c['valor'] === null && ($ehPreco || preg_match('/^30\s*("|s\b|seg)/', $t))) {
                    $c['valor'] = $col;
                } elseif ($c['nome'] === null && (str_contains($t, 'programa') || str_contains($t, 'formato') || in_array($t, ['nome', 'produto', 'descricao', 'atracao'], true))) {
                    $c['nome'] = $col;
                }
            }
            if ($valor30 !== null) {
                $c['valor'] = $valor30;
            }
            if ($c['sigla'] === null && $c['nome'] === null) {
                continue;
            }
            if ($c['tabela'] !== null && $c['valor'] !== null) {
                $c['wide'] = [];
                return $c;
            }
            if ($c['wide']) {
                return $c;
            }
            if ($c['valor'] !== null && (count($tabelas) === 1 || $tipoVeiculo === 'Digital')) {
                $c['tabela_fixa'] = (int) $tabelas[0]['id'];
                return $c;
            }
        }
        return null;
    }

    /** "MA1", "ma1 - São Luís", "São Luís (MA1)" ou a descrição da tabela → id. @param list<array<string,mixed>> $tabelas */
    private static function resolverTabela(string $texto, array $tabelas): ?int
    {
        $t = mb_strtoupper(trim($texto));
        if ($t === '') {
            return null;
        }
        foreach ($tabelas as $tb) {
            $cod = mb_strtoupper((string) $tb['codigo']);
            if ($t === $cod || preg_match('/^' . preg_quote($cod, '/') . '[^A-Z0-9]/u', $t) || str_contains($t, '(' . $cod . ')')) {
                return (int) $tb['id'];
            }
        }
        $n = normaliza($texto);
        foreach ($tabelas as $tb) {
            if ($n === normaliza((string) $tb['descricao'])) {
                return (int) $tb['id'];
            }
        }
        return null;
    }

    /** @return array{sigla:array<string,array<string,mixed>>,nome:array<string,array<string,mixed>>} */
    private static function itensDoVeiculo(int $veiculoId, string $tipo): array
    {
        $rows = $tipo === 'Digital'
            ? Database::all('SELECT id, sigla, nome FROM formatos_midia WHERE veiculo_id = ? AND ativo = 1', [$veiculoId])
            : Database::all('SELECT id, sigla, nome FROM programas WHERE veiculo_id = ? AND ativo = 1', [$veiculoId]);
        $out = ['sigla' => [], 'nome' => []];
        foreach ($rows as $r) {
            $r['id'] = (int) $r['id'];
            $out['sigla'][mb_strtoupper((string) $r['sigla'])] = $r;
            $out['nome'][normaliza((string) $r['nome'])] ??= $r;
        }
        return $out;
    }

    /** Sigla exata (também "HORA — Hora Um"), depois nome exato (sem acento e sem diferença de maiúsculas). @param array<string,array<string,array<string,mixed>>> $itens */
    private static function resolverItem(string $sigla, string $nome, array $itens): ?array
    {
        foreach ([$sigla, $nome] as $txt) {
            if ($txt === '') {
                continue;
            }
            $s = Catalogo::sigla(str_replace(' - ', ' — ', $txt));
            if (isset($itens['sigla'][$s])) {
                return $itens['sigla'][$s];
            }
            if (isset($itens['sigla'][mb_strtoupper($txt)])) {
                return $itens['sigla'][mb_strtoupper($txt)];
            }
            if (isset($itens['nome'][normaliza($txt)])) {
                return $itens['nome'][normaliza($txt)];
            }
        }
        return null;
    }

    private static function valorCelula(mixed $v): ?float
    {
        if (is_int($v) || is_float($v)) {
            return (float) $v;
        }
        $s = trim((string) ($v ?? ''));
        if ($s === '' || !preg_match('/\d/', $s) || preg_match('/[a-z]{3,}/i', preg_replace('/^R\$\s*/i', '', $s) ?? '')) {
            return null;
        }
        $s = (string) preg_replace('/^R\$\s*/i', '', $s);
        if (preg_match('/^\d{1,3}(\.\d{3})+$/', $s)) {
            $s = str_replace('.', '', $s); // "1.179" = mil cento e setenta e nove
        }
        return valor_decimal($s);
    }

    // ------------------------------------------------------------------ apoio

    /** Cria as tabelas do ano para UM veículo, copiando as do último ano anterior. @return int|null ano de origem */
    public static function criarTabelasDoAno(int $veiculoId, int $ano): ?int
    {
        $de = Database::value('SELECT MAX(ano_vigencia) FROM tabelas_precos WHERE veiculo_id = ? AND ano_vigencia < ?', [$veiculoId, $ano]);
        if (!$de) {
            return null;
        }
        foreach (Database::all('SELECT * FROM tabelas_precos WHERE veiculo_id = ? AND ano_vigencia = ?', [$veiculoId, (int) $de]) as $t) {
            if (Database::value('SELECT id FROM tabelas_precos WHERE veiculo_id = ? AND codigo = ? AND ano_vigencia = ?', [$veiculoId, $t['codigo'], $ano])) {
                continue;
            }
            $novo = Database::insert('tabelas_precos', ['veiculo_id' => $veiculoId, 'codigo' => $t['codigo'], 'descricao' => $t['descricao'], 'cidade' => $t['cidade'],
                'ano_vigencia' => $ano, 'sem_tabela' => $t['sem_tabela'], 'ordem' => $t['ordem'], 'ativo' => $t['ativo']]);
            Database::query('INSERT INTO precos_midia (tabela_preco_id, programa_id, formato_id, tipo, duracao_seg, valor) SELECT ?, programa_id, formato_id, tipo, duracao_seg, valor FROM precos_midia WHERE tabela_preco_id = ?', [$novo, (int) $t['id']]);
            Database::query('INSERT INTO programa_audiencia (programa_id, tabela_preco_id, grp, impactos) SELECT programa_id, ?, grp, impactos FROM programa_audiencia WHERE tabela_preco_id = ?', [$novo, (int) $t['id']]);
        }
        Auditoria::registrar('tabelas_copiadas', 'tabela_preco', null, "Tabelas de {$de} copiadas para {$ano} (veículo {$veiculoId}) no envio de planilha de preços");
        return (int) $de;
    }

    /** @return list<array<string,mixed>> */
    public static function tabelasDoVeiculo(int $veiculoId, int $ano): array
    {
        return Database::all('SELECT id, codigo, descricao, ano_vigencia, ordem FROM tabelas_precos WHERE veiculo_id = ? AND ano_vigencia = ? AND ativo = 1 AND sem_tabela = 0 ORDER BY ordem, id', [$veiculoId, $ano]);
    }

    /**
     * Valores vigentes numa data para todas as chaves das tabelas (precos_midia + vigências).
     * @param list<int|string> $tabelaIds
     * @return array<string,float>
     */
    public static function valoresNaData(array $tabelaIds, string $data): array
    {
        $tabelaIds = array_values(array_unique(array_map('intval', $tabelaIds)));
        if (!$tabelaIds) {
            return [];
        }
        [$in, $params] = Database::in($tabelaIds);
        $linhas = PrecosVigencia::aplicar(
            Database::all("SELECT tabela_preco_id, programa_id, formato_id, tipo, duracao_seg, valor FROM precos_midia WHERE tabela_preco_id IN {$in}", $params),
            $tabelaIds, $data, fn () => true, fn () => []
        );
        $out = [];
        foreach ($linhas as $l) {
            $out[PrecosVigencia::chaveDe($l)] = (float) $l['valor'];
        }
        return $out;
    }

    /** @param array<string,mixed> $arquivo @return array{0:string,1:string,2:string,3:string,4:int} tmp, nome, mime, extensão, tamanho */
    private static function conferirArquivo(array $arquivo): array
    {
        if (($arquivo['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK || (!is_uploaded_file((string) ($arquivo['tmp_name'] ?? '')) && PHP_SAPI !== 'cli')) {
            throw new BusinessException(match ((int) ($arquivo['error'] ?? 4)) {
                UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE => 'Arquivo maior que o limite do servidor.',
                UPLOAD_ERR_NO_FILE => 'Escolha a planilha.',
                default => 'Não foi possível receber o arquivo. Tente de novo.',
            });
        }
        $tmp = (string) $arquivo['tmp_name'];
        $tamanho = (int) filesize($tmp);
        $max = (int) Config::get('app.uploads.max_mb', 10) * 1024 * 1024;
        if ($tamanho <= 0 || $tamanho > $max) {
            throw new BusinessException('A planilha deve ter até ' . Config::get('app.uploads.max_mb', 10) . ' MB.');
        }
        $mime = (string) (new \finfo(FILEINFO_MIME_TYPE))->file($tmp);
        $nome = mb_substr(preg_replace('/[^\pL\pN ._()-]+/u', '_', basename((string) ($arquivo['name'] ?? 'planilha'))) ?: 'planilha', 0, 200);
        $extNome = strtolower(pathinfo($nome, PATHINFO_EXTENSION));
        $ext = self::EXT[$mime] ?? null;
        if ($ext === null || ($ext === 'csv' && $extNome !== 'csv') || ($mime === 'application/zip' && $extNome !== 'xlsx')) {
            throw new BusinessException('Envie a planilha em Excel (.xlsx ou .xls) ou CSV.');
        }
        return [$tmp, $nome, $mime, $ext, $tamanho];
    }

    // ------------------------------------------------------------------ planilha modelo

    /** Planilha modelo do veículo, já com os preços vigentes hoje. @return array{0:string,1:string} caminho temporário e nome */
    public static function modelo(int $veiculoId, ?int $ano = null): array
    {
        $v = Database::first('SELECT * FROM veiculos WHERE id = ?', [$veiculoId]) ?? throw new HttpException(404, 'Veículo não encontrado.');
        $ano ??= (int) date('Y');
        $tabelas = self::tabelasDoVeiculo($veiculoId, $ano);
        if (!$tabelas) {
            throw new BusinessException("{$v['nome']} não tem tabelas de {$ano}.");
        }
        $valores = self::valoresNaData(array_column($tabelas, 'id'), date('Y-m-d'));
        $ss = new Spreadsheet();
        $ss->getProperties()->setCreator('CRM Comercial Mirante')->setTitle('Tabela de preços ' . $v['nome']);
        $ws = $ss->getActiveSheet();
        $ws->setTitle('Precos');
        if ($v['tipo'] === 'TV') {
            $progs = Database::all('SELECT id, sigla, nome FROM programas WHERE veiculo_id = ? AND ativo = 1 ORDER BY nome', [$veiculoId]);
            $cab = ['Sigla', 'Programa'];
            foreach ($tabelas as $t) {
                $cab[] = $t['codigo'] . ' - ' . $t['descricao'];
            }
            $linhas = [];
            $cotas = [];
            foreach ($progs as $p) {
                $l = [$p['sigla'], $p['nome']];
                $tem = false;
                foreach ($tabelas as $t) {
                    $val = $valores[PrecosVigencia::chave((int) $t['id'], (int) $p['id'], null, 'base_30s', null)] ?? null;
                    $tem = $tem || $val !== null;
                    $l[] = $val;
                }
                if ($tem || !str_starts_with(mb_strtoupper((string) $p['sigla']), 'PAT.')) {
                    $linhas[] = $l;
                }
            }
            foreach ($valores as $k => $val) {
                [$tid, $pid, , $tipo, $dur] = explode(':', $k);
                if ($tipo !== 'cota_patrocinio' || !(int) $pid) {
                    continue;
                }
                $p = array_values(array_filter($progs, fn ($x) => (int) $x['id'] === (int) $pid))[0] ?? null;
                $t = array_values(array_filter($tabelas, fn ($x) => (int) $x['id'] === (int) $tid))[0] ?? null;
                if ($p && $t) {
                    $cotas[] = [$p['sigla'], $p['nome'], $t['codigo'], 'Cota', (int) $dur ?: null, $val];
                }
            }
            self::preencher($ws, $cab, $linhas, 'Preço do 30" por praça. Pode apagar as linhas que não mudaram; célula em branco mantém o preço atual.', 3);
            if ($cotas) {
                $ws2 = $ss->createSheet();
                $ws2->setTitle('Cotas de patrocinio');
                self::preencher($ws2, ['Sigla', 'Programa', 'Praça', 'Tipo', 'Duração', 'Valor'], $cotas, 'Cotas de patrocínio por vinheta (duração em segundos).', 6);
            }
        } elseif ($v['tipo'] === 'Rádio') {
            $linhas = [];
            foreach (Database::all('SELECT id, sigla, nome FROM programas WHERE veiculo_id = ? AND ativo = 1 ORDER BY nome', [$veiculoId]) as $p) {
                foreach ($tabelas as $t) {
                    foreach ($valores as $k => $val) {
                        [$tid, $pid, , $tipo, $dur] = explode(':', $k);
                        if ((int) $tid === (int) $t['id'] && (int) $pid === (int) $p['id']) {
                            $linhas[] = [$p['sigla'], $p['nome'], $t['codigo'], $tipo === 'cota_patrocinio' ? 'Cota' : 'Inserção', (int) $dur ?: null, $val];
                        }
                    }
                }
            }
            self::preencher($ws, ['Sigla', 'Programa', 'Praça', 'Tipo', 'Duração', 'Valor'], $linhas, 'Praça = ' . implode(', ', array_map(fn ($t) => $t['codigo'] . ' (' . $t['descricao'] . ')', $tabelas)) . '. Tipo: Inserção (com a duração) ou Cota.', 6);
        } else {
            $linhas = [];
            foreach (Database::all('SELECT id, sigla, nome FROM formatos_midia WHERE veiculo_id = ? AND ativo = 1 ORDER BY publicidade_legal, nome', [$veiculoId]) as $f) {
                foreach ($tabelas as $t) {
                    $linhas[] = [$f['sigla'], $f['nome'], $t['codigo'], $valores[PrecosVigencia::chave((int) $t['id'], null, (int) $f['id'], 'unitario', null)] ?? null];
                }
            }
            self::preencher($ws, ['Sigla', 'Formato', 'Praça', 'Valor'], $linhas, 'Preço unitário de cada formato. Célula em branco mantém o preço atual.', 4);
        }
        $ss->setActiveSheetIndex(0);
        $dir = App::root() . '/storage/exports';
        if (!is_dir($dir)) {
            mkdir($dir, 0750, true);
        }
        $path = $dir . '/' . bin2hex(random_bytes(8)) . '.xlsx';
        (new Xlsx($ss))->save($path);
        return [$path, 'Tabela_precos_' . slug_arquivo((string) $v['nome']) . '_' . date('Y-m-d') . '.xlsx'];
    }

    /** @param list<string> $cab @param list<list<mixed>> $linhas */
    private static function preencher(\PhpOffice\PhpSpreadsheet\Worksheet\Worksheet $ws, array $cab, array $linhas, string $nota, int $colValor): void
    {
        $ws->setCellValue([1, 1], $nota);
        $ws->getStyle([1, 1])->getFont()->setItalic(true)->getColor()->setRGB('555555');
        $ws->fromArray($cab, null, 'A3');
        $ultima = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex(count($cab));
        $ws->getStyle("A3:{$ultima}3")->getFont()->setBold(true)->getColor()->setRGB('FFFFFF');
        $ws->getStyle("A3:{$ultima}3")->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB('1F3A5F');
        if ($linhas) {
            $ws->fromArray($linhas, null, 'A4', true);
            $ws->getStyle(\PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex($colValor) . '4:' . $ultima . (3 + count($linhas)))->getNumberFormat()->setFormatCode('#,##0.00');
        }
        foreach (range(1, count($cab)) as $c) {
            $ws->getColumnDimensionByColumn($c)->setAutoSize(true);
        }
        $ws->freezePane('C4');
    }
}
