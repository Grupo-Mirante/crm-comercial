<?php

declare(strict_types=1);

namespace App\Services;

use App\Core\Database;
use App\Helpers\Calendario;

/**
 * Painel resumido (/dashboard) — sugestão de tela, ao lado do painel atual (/), com o essencial do comercial no mês:
 *  - Vendido no mês: PIs Nova e Renovação aprovadas (ou adiante no fluxo) emitidas no mês, valor negociado (mesma regra do painel)
 *  - Faturado com NF: PIs faturadas no mês (data da NF), valor da nota (ou líquido, se a nota não tiver valor)
 *  - Meta do mês: o faturamento possível dos veículos com cotas cadastradas (só para quem vê o Faturamento possível)
 *  - Funil: situação atual das PIs em andamento, quantidade e valor
 *  - Top clientes e agências no ano, próximas veiculações e evolução de 6 meses
 * Tudo que é PI respeita o escopo do usuário (RN-73); canceladas e substituídas ficam de fora (RN-55, RN-60).
 */
final class PainelResumoService
{
    /** Etapas do funil, na ordem do fluxo. rótulo => situações */
    public const FUNIL = [
        'Rascunho' => ['Rascunho'],
        'Em conferência' => ['Enviada', 'Corrigida'],
        'Devolvida' => ['Devolvida'],
        'Aprovada' => ['Aprovada'],
        'Em programação' => ['Em programação'],
        'Em veiculação' => ['Em veiculação'],
        'Pronta p/ faturar' => ['Pronta para faturamento'],
    ];

    public static function mes(string $in): string
    {
        return preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', $in) ? $in : date('Y-m');
    }

    /** @return array<string,mixed> */
    public static function resumo(string $mes): array
    {
        $M = Calendario::mes($mes);
        $anterior = Calendario::mes(date('Y-m', strtotime($mes . '-01 -1 month')));
        [$esc, $pe] = Auth::filtroPis('p');
        $inA = Database::lista(DashboardService::APROVADAS);
        $inM = Database::lista(DashboardService::MORTAS);

        $vendas = function (array $m) use ($esc, $pe, $inA): array {
            $r = Database::first(
                "SELECT COUNT(*) AS qtd, COALESCE(SUM(p.valor_negociado), 0) AS valor, COALESCE(SUM(p.valor_liquido), 0) AS liquido
                   FROM pis p WHERE {$esc} AND p.situacao IN {$inA} AND p.tipo IN ('Nova','Renovação') AND p.data_emissao BETWEEN :ini AND :fim",
                $pe + ['ini' => $m['start'], 'fim' => $m['end']]
            ) ?? [];
            return ['qtd' => (int) ($r['qtd'] ?? 0), 'valor' => (float) ($r['valor'] ?? 0), 'liquido' => (float) ($r['liquido'] ?? 0)];
        };
        $atual = $vendas($M);
        $ant = $vendas($anterior);

        $nf = Database::first(
            "SELECT COUNT(*) AS qtd, COALESCE(SUM(COALESCE(p.nf_valor, p.valor_liquido)), 0) AS valor
               FROM pis p WHERE {$esc} AND p.situacao IN ('Faturada','Encerrada') AND p.faturada_em BETWEEN :ini AND :fim",
            $pe + ['ini' => $M['start'] . ' 00:00:00', 'fim' => $M['end'] . ' 23:59:59']
        ) ?? [];

        // Funil: situação atual (não depende do mês)
        $porSit = [];
        foreach (Database::all("SELECT p.situacao, COUNT(*) AS qtd, COALESCE(SUM(p.valor_negociado), 0) AS valor FROM pis p WHERE {$esc} GROUP BY p.situacao", $pe) as $l) {
            $porSit[$l['situacao']] = ['qtd' => (int) $l['qtd'], 'valor' => (float) $l['valor']];
        }
        $funil = [];
        foreach (self::FUNIL as $rot => $sits) {
            $funil[] = [
                'rotulo' => $rot, 'situacao' => $sits[0],
                'qtd' => array_sum(array_map(fn ($s) => $porSit[$s]['qtd'] ?? 0, $sits)),
                'valor' => array_sum(array_map(fn ($s) => $porSit[$s]['valor'] ?? 0.0, $sits)),
            ];
        }
        $emConf = $funil[1];

        // Ano até o fim do mês escolhido
        $iniAno = substr($mes, 0, 4) . '-01-01';
        $top = function (string $chave, string $nome, string $extra) use ($esc, $pe, $inA, $iniAno, $M): array {
            return array_map(fn ($r) => ['id' => (int) $r['id'], 'nome' => (string) $r['nome'], 'qtd' => (int) $r['qtd'], 'valor' => (float) $r['valor']], Database::all(
                "SELECT COALESCE(p.{$chave}, 0) AS id, MAX(p.{$nome}) AS nome, COUNT(*) AS qtd, SUM(p.valor_negociado) AS valor
                   FROM pis p WHERE {$esc} AND p.situacao IN {$inA} {$extra} AND p.data_emissao BETWEEN :ini AND :fim AND p.{$nome} IS NOT NULL
                  GROUP BY COALESCE(p.{$chave}, 0) ORDER BY valor DESC LIMIT 5",
                $pe + ['ini' => $iniAno, 'fim' => $M['end']]
            ));
        };

        // Próximas veiculações: aprovadas com início nos próximos 15 dias
        $proximas = Database::all(
            "SELECT p.id, p.numero, p.cliente_razao, p.titulo, p.data_inicio, p.data_fim, p.situacao, p.valor_negociado, v.nome AS veiculo
               FROM pis p JOIN veiculos v ON v.id = p.veiculo_id
              WHERE {$esc} AND p.situacao IN ('Aprovada','Em programação') AND p.data_inicio BETWEEN CURDATE() AND CURDATE() + INTERVAL 15 DAY
              ORDER BY p.data_inicio, p.numero LIMIT 8",
            $pe
        );
        $semAprovacao = (int) Database::value(
            "SELECT COUNT(*) FROM pis p WHERE {$esc} AND p.situacao IN ('Rascunho','Enviada','Devolvida','Corrigida')
                AND p.data_inicio BETWEEN CURDATE() AND CURDATE() + INTERVAL :d DAY",
            $pe + ['d' => Configuracao::inteiro('sla_alerta_inicio_dias', 5)]
        );

        // Evolução: vendido nos 6 meses até o mês escolhido
        $ini6 = date('Y-m-01', strtotime($mes . '-01 -5 months'));
        $evol = [];
        for ($i = 0; $i < 6; $i++) {
            $k = date('Y-m', strtotime($ini6 . " +{$i} months"));
            $evol[$k] = ['mes' => $k, 'rotulo' => Calendario::mes($k)['short'], 'valor' => 0.0];
        }
        foreach (Database::all(
            "SELECT DATE_FORMAT(p.data_emissao, '%Y-%m') AS mes, SUM(p.valor_negociado) AS valor FROM pis p
              WHERE {$esc} AND p.situacao IN {$inA} AND p.tipo IN ('Nova','Renovação') AND p.data_emissao BETWEEN :ini AND :fim GROUP BY mes",
            $pe + ['ini' => $ini6, 'fim' => $M['end']]
        ) as $e) {
            if (isset($evol[$e['mes']])) {
                $evol[$e['mes']]['valor'] = (float) $e['valor'];
            }
        }

        return [
            'mes' => $M,
            'vendas' => $atual,
            'vendas_anterior' => $ant,
            'variacao' => $ant['valor'] > 0 ? ($atual['valor'] - $ant['valor']) / $ant['valor'] : null,
            'nf' => ['qtd' => (int) ($nf['qtd'] ?? 0), 'valor' => (float) ($nf['valor'] ?? 0)],
            'em_conferencia' => $emConf,
            'funil' => $funil,
            'clientes' => $top('cliente_id', 'cliente_razao', ''),
            'agencias' => $top('agencia_id', 'agencia_razao', "AND p.venda = 'Agência'"),
            'proximas' => $proximas,
            'sem_aprovacao' => $semAprovacao,
            'evolucao' => array_values($evol),
            'meta' => Auth::can('faturamento_possivel.ver') ? self::meta($mes) : null,
            'escopo' => Auth::escopoPis(),
        ];
    }

    /**
     * Faturamento possível do mês somado nos veículos com cotas à venda (a "meta" que o sistema já conhece).
     * @return array<string,mixed>|null null quando nenhum veículo tem cotas cadastradas
     */
    public static function meta(string $mes): ?array
    {
        $T = ['possivel' => 0.0, 'faturado' => 0.0, 'em_conferencia' => 0.0, 'falta' => 0.0, 'cotas' => 0.0, 'ocupadas' => 0.0];
        $veiculos = [];
        foreach (FaturamentoPossivelService::veiculos() as $v) {
            $r = FaturamentoPossivelService::calcular((int) $v['id'], $mes);
            if ($r['sem_cotas']) {
                continue;
            }
            $t = $r['totais'];
            $veiculos[] = ['id' => (int) $v['id'], 'nome' => $v['nome'], 'possivel' => $t['possivel'], 'faturado' => $t['faturado'],
                'em_conferencia' => $t['em_conferencia'], 'falta' => $t['falta'], 'ocupacao' => $t['ocupacao']];
            $T['possivel'] += $t['possivel'];
            $T['faturado'] += $t['faturado'];
            $T['em_conferencia'] += $t['em_conferencia'];
            $T['falta'] += $t['falta'];
            $T['cotas'] += $t['cotas'];
            $T['ocupadas'] += $t['vendidas'] + $t['em_conf_qtd'];
        }
        if (!$veiculos) {
            return null;
        }
        $T['ocupacao'] = $T['cotas'] > 0 ? min(1.0, $T['ocupadas'] / $T['cotas']) : 0.0;
        $T['atingido'] = $T['possivel'] > 0 ? $T['faturado'] / $T['possivel'] : 0.0;
        return ['totais' => $T, 'veiculos' => $veiculos];
    }
}
