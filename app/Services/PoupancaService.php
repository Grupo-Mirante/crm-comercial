<?php

declare(strict_types=1);

namespace App\Services;

use App\Core\BusinessException;
use App\Core\Database;
use App\Core\HttpException;
use App\Helpers\Calendario;
use App\Validators\DocumentoValidator;
use Closure;

/**
 * Poupança de mídia (migration 006).
 *
 * O cliente contrata um valor (ex.: R$ 50.000 por mês) e usa como quiser durante o ano. A conta é por cliente
 * (CNPJ/CPF) e ano:
 *   crédito  = PIs de contratação aprovadas no ano + resíduo do ano anterior aprovado
 *   consumo  = PIs abatidas no ano (de Enviada em diante; rascunho, cancelada e substituída não contam)
 *              + resíduo deste ano já passado para o ano seguinte
 *   saldo    = crédito − consumo
 * Uma PI de consumo maior que o saldo não é gerada. A poupança fecha no ano: o resíduo só passa para o ano
 * seguinte depois de revalidado (pedido) e aprovado por quem tem poupanca.aprovar_residuo.
 */
final class PoupancaService
{
    public const CONTRATACAO = 'contratacao';
    public const CONSUMO = 'consumo';
    /** Valor escolhido no gerador para uma venda que o cliente paga à parte, sem abater da poupança. */
    public const FORA = 'fora';

    /** Contratação vale como crédito a partir da aprovação na Conferência. */
    public const SITUACOES_CREDITO = ['Aprovada', 'Em programação', 'Em veiculação', 'Pronta para faturamento', 'Faturada', 'Encerrada'];
    /** Consumo reserva o saldo assim que a PI sai do rascunho. */
    public const SITUACOES_FORA_DO_CONSUMO = ['Rascunho', 'Cancelada', 'Substituída'];

    public static function documento(string $doc): ?string
    {
        $v = DocumentoValidator::verificar($doc);
        return $v['vazio'] ? null : ($v['chave'] ?: null);
    }

    /** Ano da poupança a que a PI pertence: ano do início da campanha (ou da emissão, sem início). */
    public static function anoDaPi(array $f): int
    {
        $ini = (string) ($f['ini'] ?? '');
        if (Calendario::data($ini)) {
            return (int) substr($ini, 0, 4);
        }
        $em = (string) ($f['emissao'] ?? '');
        return Calendario::data($em) ? (int) substr($em, 0, 4) : (int) date('Y');
    }

    /**
     * Saldo do cliente no ano.
     * @param list<int> $excluirPiIds PIs que estão sendo geradas de novo (o valor antigo não conta)
     * @return array{documento:string,ano:int,contratado:float,a_aprovar:float,residuo_anterior:float,credito:float,consumido:float,residuo_transferido:float,saldo:float,tem:bool}
     */
    public static function saldo(string $documento, int $ano, array $excluirPiIds = []): array
    {
        $excluir = array_values(array_filter(array_map('intval', $excluirPiIds)));
        $sqlEx = '';
        $parEx = [];
        if ($excluir) {
            [$in, $parEx] = Database::in($excluir, 'ex');
            $sqlEx = " AND id NOT IN {$in}";
        }
        [$inCred, $parCred] = Database::in(self::SITUACOES_CREDITO, 'cr');
        [$inCred2, $parCred2] = Database::in(self::SITUACOES_CREDITO, 'cs');
        [$inFora, $parFora] = Database::in(self::SITUACOES_FORA_DO_CONSUMO, 'fo');
        [$inFora2, $parFora2] = Database::in(self::SITUACOES_FORA_DO_CONSUMO, 'fp');
        $contr = Database::first(
            "SELECT COALESCE(SUM(CASE WHEN situacao IN {$inCred} THEN valor_negociado END), 0) AS aprovado,
                    COALESCE(SUM(CASE WHEN situacao NOT IN {$inFora} AND situacao NOT IN {$inCred2} THEN valor_negociado END), 0) AS a_aprovar,
                    COUNT(CASE WHEN situacao NOT IN ('Cancelada','Substituída') THEN 1 END) AS n
               FROM pis WHERE cliente_documento = :doc AND poupanca_ano = :ano AND poupanca = 'contratacao'",
            $parCred + $parFora + $parCred2 + ['doc' => $documento, 'ano' => $ano]
        );
        $consumido = (float) Database::value(
            "SELECT COALESCE(SUM(valor_negociado), 0) FROM pis WHERE cliente_documento = :doc AND poupanca_ano = :ano AND poupanca = 'consumo' AND situacao NOT IN {$inFora2}{$sqlEx}",
            ['doc' => $documento, 'ano' => $ano] + $parFora2 + $parEx
        );
        $resAnt = (float) Database::value("SELECT COALESCE(SUM(valor), 0) FROM poupanca_residuos WHERE cliente_documento = ? AND ano_origem = ? AND situacao = 'aprovado'", [$documento, $ano - 1]);
        $resTransf = (float) Database::value("SELECT COALESCE(SUM(valor), 0) FROM poupanca_residuos WHERE cliente_documento = ? AND ano_origem = ? AND situacao = 'aprovado'", [$documento, $ano]);
        $credito = (float) $contr['aprovado'] + $resAnt;
        return [
            'documento' => $documento, 'ano' => $ano,
            'contratado' => round((float) $contr['aprovado'], 2), 'a_aprovar' => round((float) $contr['a_aprovar'], 2),
            'residuo_anterior' => round($resAnt, 2), 'credito' => round($credito, 2),
            'consumido' => round($consumido, 2), 'residuo_transferido' => round($resTransf, 2),
            'saldo' => round($credito - $consumido - $resTransf, 2),
            'tem' => (int) $contr['n'] > 0 || $resAnt > 0,
        ];
    }

    /**
     * Função de saldo para o cálculo da PI (ContextoCalculo::$poupanca).
     * @param list<int> $excluirPiIds
     * @return Closure(string,int):array<string,mixed>
     */
    public static function saldoFn(array $excluirPiIds): Closure
    {
        $cache = [];
        return function (string $doc, int $ano) use ($excluirPiIds, &$cache): array {
            return $cache[$doc . '|' . $ano] ??= self::saldo($doc, $ano, $excluirPiIds);
        };
    }

    /** Trava as PIs de contratação do cliente (duas vendas ao mesmo tempo não usam o mesmo saldo). Chamar dentro da transação. */
    public static function travar(string $documento): void
    {
        Database::all("SELECT id FROM pis WHERE cliente_documento = ? AND poupanca = 'contratacao' FOR UPDATE", [$documento]);
        Database::all('SELECT id FROM poupanca_residuos WHERE cliente_documento = ? FOR UPDATE', [$documento]);
    }

    // ================================================================ tela
    /**
     * Poupanças por cliente e ano (uma linha por cliente/ano com contratação ou resíduo).
     * @return list<array<string,mixed>>
     */
    public static function listar(?int $ano = null, string $cliente = ''): array
    {
        $w = ["p.poupanca = 'contratacao'", "p.situacao NOT IN ('Cancelada','Substituída')"];
        $par = [];
        if ($ano) {
            $w[] = 'p.poupanca_ano = ?';
            $par[] = $ano;
        }
        if ($cliente !== '') {
            $w[] = '(p.cliente_razao LIKE ? OR p.cliente_documento LIKE ?)';
            $par[] = '%' . $cliente . '%';
            $par[] = '%' . preg_replace('/\W/', '', $cliente) . '%';
        }
        $linhas = Database::all('SELECT p.cliente_documento AS documento, p.poupanca_ano AS ano, MAX(p.cliente_razao) AS cliente,
                                        SUM(p.poupanca_mensal) AS mensal, COUNT(*) AS pis
                                   FROM pis p WHERE ' . implode(' AND ', $w) . ' GROUP BY p.cliente_documento, p.poupanca_ano', $par);
        // anos que só têm resíduo aprovado vindo do ano anterior
        $wr = ["situacao = 'aprovado'"];
        $pr = [];
        if ($ano) {
            $wr[] = 'ano_origem = ?';
            $pr[] = $ano - 1;
        }
        if ($cliente !== '') {
            $wr[] = '(cliente_razao LIKE ? OR cliente_documento LIKE ?)';
            $pr[] = '%' . $cliente . '%';
            $pr[] = '%' . preg_replace('/\W/', '', $cliente) . '%';
        }
        $chaves = array_flip(array_map(fn ($l) => $l['documento'] . '|' . $l['ano'], $linhas));
        foreach (Database::all('SELECT cliente_documento AS documento, ano_origem + 1 AS ano, cliente_razao AS cliente FROM poupanca_residuos WHERE ' . implode(' AND ', $wr), $pr) as $r) {
            if (!isset($chaves[$r['documento'] . '|' . $r['ano']])) {
                $linhas[] = $r + ['mensal' => null, 'pis' => 0];
            }
        }
        $out = [];
        foreach ($linhas as $l) {
            $doc = (string) $l['documento'];
            $a = (int) $l['ano'];
            $out[] = ['documento' => $doc, 'documento_formatado' => self::formatarDocumento($doc), 'cliente' => (string) $l['cliente'], 'ano' => $a,
                'mensal' => $l['mensal'] !== null ? (float) $l['mensal'] : null] + self::saldo($doc, $a) + ['residuo' => self::residuo($doc, $a)];
        }
        usort($out, fn ($x, $y) => [$y['ano'], $x['cliente']] <=> [$x['ano'], $y['cliente']]);
        return $out;
    }

    /** @return array<string,mixed>|null pedido de revalidação do resíduo do ano */
    public static function residuo(string $documento, int $ano): ?array
    {
        return Database::first('SELECT r.*, s.nome AS solicitante, d.nome AS decisor FROM poupanca_residuos r JOIN usuarios s ON s.id = r.solicitado_por
                                  LEFT JOIN usuarios d ON d.id = r.decidido_por WHERE r.cliente_documento = ? AND r.ano_origem = ?', [$documento, $ano]);
    }

    /** @return list<array<string,mixed>> PIs da poupança (contratações e consumos) do cliente no ano */
    public static function pis(string $documento, int $ano): array
    {
        return Database::all("SELECT p.id, p.numero, p.poupanca, p.situacao, p.data_inicio, p.data_fim, p.titulo, p.valor_negociado, p.poupanca_mensal, p.poupanca_meses,
                                     v.nome AS veiculo, u.nome AS executivo, p.executivo_id, p.gestor_id
                                FROM pis p JOIN veiculos v ON v.id = p.veiculo_id JOIN usuarios u ON u.id = p.executivo_id
                               WHERE p.cliente_documento = ? AND p.poupanca_ano = ? AND p.poupanca IS NOT NULL
                               ORDER BY p.poupanca = 'consumo', p.data_inicio, p.numero", [$documento, $ano]);
    }

    /**
     * O resíduo pode ser revalidado a partir de dezembro do próprio ano (a poupança fecha no ano).
     */
    public static function podePedirResiduo(int $ano, ?string $hoje = null): bool
    {
        $hoje ??= date('Y-m-d');
        return $hoje >= sprintf('%04d-12-01', $ano);
    }

    /** Pede a revalidação do saldo que sobrou no ano para usar no ano seguinte. */
    public static function pedirResiduo(string $documento, int $ano, string $justificativa): int
    {
        if (!Auth::can('poupanca.ver')) {
            throw new HttpException(403);
        }
        if (!self::podePedirResiduo($ano)) {
            throw new BusinessException("A poupança de {$ano} ainda está em uso: o resíduo pode ser revalidado a partir de dezembro de {$ano}.");
        }
        return Database::transaction(function () use ($documento, $ano, $justificativa) {
            self::travar($documento);
            $s = self::saldo($documento, $ano);
            if (!$s['tem']) {
                throw new BusinessException('Este cliente não tem poupança de mídia nesse ano.');
            }
            if ($s['saldo'] < 0.01) {
                throw new BusinessException('Não há resíduo: a poupança de ' . $ano . ' foi toda usada.');
            }
            $atual = self::residuo($documento, $ano);
            if ($atual && $atual['situacao'] !== 'recusado') {
                throw new BusinessException('O resíduo de ' . $ano . ' já foi ' . ($atual['situacao'] === 'pendente' ? 'pedido e aguarda aprovação.' : 'aprovado.'));
            }
            $cliente = (string) Database::value('SELECT cliente_razao FROM pis WHERE cliente_documento = ? ORDER BY id DESC LIMIT 1', [$documento]);
            $dados = ['cliente_documento' => $documento, 'cliente_razao' => mb_substr($cliente, 0, 160) ?: null, 'ano_origem' => $ano, 'valor' => $s['saldo'],
                'situacao' => 'pendente', 'justificativa' => mb_substr(trim($justificativa), 0, 500) ?: null, 'solicitado_por' => (int) Auth::id(),
                'solicitado_em' => date('Y-m-d H:i:s'), 'decidido_por' => null, 'decidido_em' => null, 'observacao_decisao' => null];
            if ($atual) {
                Database::update('poupanca_residuos', $dados, ['id' => (int) $atual['id']]);
                $id = (int) $atual['id'];
            } else {
                $id = Database::insert('poupanca_residuos', $dados);
            }
            Auditoria::registrar('poupanca_residuo_pedido', 'poupanca_residuo', $id, "Resíduo da poupança de mídia {$ano} de {$cliente}: " . moeda($s['saldo']) . ' para ' . ($ano + 1), null, $dados);
            Notificacoes::enviarVarios(Notificacoes::usuariosComPermissao('poupanca.aprovar_residuo'), 'poupanca', 'Resíduo de poupança de mídia a aprovar',
                "{$cliente}: " . moeda($s['saldo']) . " de {$ano} para usar em " . ($ano + 1) . '.', self::link($documento, $ano), 'poup-res-' . $id . '-' . time());
            return $id;
        });
    }

    /** Aprova (o saldo do momento passa para o ano seguinte) ou recusa o resíduo. */
    public static function decidirResiduo(int $id, bool $aprovar, string $observacao = ''): void
    {
        if (!Auth::can('poupanca.aprovar_residuo')) {
            throw new HttpException(403, 'Só a diretoria aprova o resíduo da poupança de mídia.');
        }
        $r = Database::first('SELECT * FROM poupanca_residuos WHERE id = ?', [$id]) ?? throw new HttpException(404);
        if (!$aprovar && trim($observacao) === '') {
            throw new BusinessException('Informe o motivo da recusa.');
        }
        Database::transaction(function () use ($r, $aprovar, $observacao) {
            self::travar((string) $r['cliente_documento']);
            $r = Database::first('SELECT * FROM poupanca_residuos WHERE id = ? FOR UPDATE', [(int) $r['id']]);
            if ($r['situacao'] !== 'pendente') {
                throw new BusinessException('Este resíduo já foi ' . $r['situacao'] . '.');
            }
            $valor = (float) $r['valor'];
            if ($aprovar) {
                $valor = self::saldo((string) $r['cliente_documento'], (int) $r['ano_origem'])['saldo'];
                if ($valor < 0.01) {
                    throw new BusinessException('O saldo foi usado depois do pedido: não há mais resíduo para aprovar.');
                }
            }
            $dados = ['situacao' => $aprovar ? 'aprovado' : 'recusado', 'valor' => $valor, 'decidido_por' => (int) Auth::id(), 'decidido_em' => date('Y-m-d H:i:s'),
                'observacao_decisao' => mb_substr(trim($observacao), 0, 500) ?: null];
            Database::update('poupanca_residuos', $dados, ['id' => (int) $r['id']]);
            $ano = (int) $r['ano_origem'];
            Auditoria::registrar($aprovar ? 'poupanca_residuo_aprovado' : 'poupanca_residuo_recusado', 'poupanca_residuo', (int) $r['id'],
                "Resíduo da poupança de mídia {$ano} de {$r['cliente_razao']}: " . moeda($valor) . ($aprovar ? ' aprovado para ' . ($ano + 1) : ' recusado'), ['situacao' => 'pendente', 'valor' => $r['valor']], $dados);
            Notificacoes::enviar((int) $r['solicitado_por'], 'poupanca', 'Resíduo de poupança ' . ($aprovar ? 'aprovado' : 'recusado'),
                "{$r['cliente_razao']}: " . moeda($valor) . ($aprovar ? ' liberado para ' . ($ano + 1) . '.' : ' não passa para ' . ($ano + 1) . '. ' . trim($observacao)),
                self::link((string) $r['cliente_documento'], $ano), 'poup-dec-' . $r['id']);
        });
    }

    public static function link(string $documento, int $ano): string
    {
        return '/poupancas/ver?' . http_build_query(['doc' => $documento, 'ano' => $ano]);
    }

    public static function formatarDocumento(string $doc): string
    {
        if (strlen($doc) === 14) {
            return substr($doc, 0, 2) . '.' . substr($doc, 2, 3) . '.' . substr($doc, 5, 3) . '/' . substr($doc, 8, 4) . '-' . substr($doc, 12, 2);
        }
        if (strlen($doc) === 11 && ctype_digit($doc)) {
            return substr($doc, 0, 3) . '.' . substr($doc, 3, 3) . '.' . substr($doc, 6, 3) . '-' . substr($doc, 9, 2);
        }
        return $doc;
    }
}
