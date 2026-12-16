<?php

declare(strict_types=1);

namespace App\Services;

use App\Core\BusinessException;
use App\Core\Database;
use App\Helpers\Calendario;
use App\Services\Calculo\Catalogo;

/**
 * Faturamento possível por veículo e mês (migration 005).
 *
 *  possível        = cotas à venda no mês × valor da cota (preço de tabela do ano, ou valor de referência);
 *                    limite por dia (migration 007) = limite × dias do mês
 *  faturado        = valor negociado das PIs aprovadas (Aprovada … Faturada/Encerrada) que ocupam o mês
 *  em conferência  = valor negociado das PIs enviadas e ainda não aprovadas (Enviada, Devolvida, Corrigida)
 *  falta faturar   = cotas livres × valor da cota (livres = cotas − aprovadas − em conferência)
 *  diferença       = possível − faturado − em conferência − falta: descontos e bonificações sobre as cotas vendidas
 *
 * Uma PI que ocupa mais de um mês entra no mês na proporção dos dias (formato mensal: fração do mês,
 * como na Calculadora). Itens com mês de referência (inserções e patrocínios por mês) entram só no próprio mês.
 * Vendas fora das cotas (CPM, publieditorial sem cota cadastrada, publicidade legal, inserções de TV e rádio,
 * projetos especiais) aparecem à parte, em "outras vendas do mês".
 */
final class FaturamentoPossivelService
{
    public const EM_CONFERENCIA = "('Enviada','Devolvida','Corrigida')";

    /** @return list<array<string,mixed>> */
    public static function veiculos(): array
    {
        return Database::all('SELECT id, nome, tipo, prefixo, bloco_patrocinio, bloco_digital FROM veiculos WHERE ativo = 1 ORDER BY ordem, nome');
    }

    /** Veículo padrão da tela: o Imirante, se existir. */
    public static function veiculoPadrao(): int
    {
        return (int) (Database::value("SELECT id FROM veiculos WHERE prefixo = 'IMI' AND ativo = 1")
            ?: Database::value('SELECT id FROM veiculos WHERE ativo = 1 ORDER BY ordem, nome LIMIT 1'));
    }

    /**
     * Parte de um período que cai no mês (0 a 1). Sem período, conta inteiro no mês do início.
     * $mensal = cobrança mensal: cada mês vale a fração dos dias daquele mês (igual à Calculadora).
     */
    public static function fracao(?string $ini, ?string $fim, string $mes, bool $mensal = false): float
    {
        $a = Calendario::data($ini);
        $b = Calendario::data($fim) ?? $a;
        if (!$a) {
            return 0.0;
        }
        if ($b < $a) {
            $b = $a;
        }
        $M = Calendario::mes($mes);
        $s = max($a, Calendario::data($M['start']));
        $e = min($b, Calendario::data($M['end']));
        if ($e < $s) {
            return 0.0;
        }
        $dias = Calendario::diferenca($s, $e) + 1;
        if (!$mensal) {
            return $dias / (Calendario::diferenca($a, $b) + 1);
        }
        $meses = 0.0;
        foreach (Calendario::mesesDoPeriodo(Calendario::iso($a), Calendario::iso($b)) as $X) {
            $xs = max($a, Calendario::data($X['start']));
            $xe = min($b, Calendario::data($X['end']));
            $meses += (Calendario::diferenca($xs, $xe) + 1) / $X['days'];
        }
        return $meses > 0 ? ($dias / $M['days']) / $meses : 0.0;
    }

    /**
     * Itens que podem ter cotas no veículo: formatos digitais (exceto publicidade legal) e, em veículos com
     * patrocínio, os programas. Traz o valor da cota pela tabela do ano do mês.
     * @return list<array<string,mixed>>
     */
    public static function inventario(int $veiculoId, string $mes): array
    {
        $cat = new Catalogo();
        $v = $cat->veiculo($veiculoId);
        if (!$v) {
            return [];
        }
        $ano = $cat->anoTabela($veiculoId, $mes . '-01');
        $out = [];
        if ((int) $v['bloco_digital'] === 1) {
            $precos = [];
            foreach ($cat->formatos($veiculoId, $ano) as $f) {
                $precos[(int) $f['id']] = $f['preco'];
            }
            foreach (Database::all('SELECT id, sigla, nome, modelo, categoria, observacao, cotas_mes, cotas_por, valor_cota_ref FROM formatos_midia
                                     WHERE veiculo_id = ? AND ativo = 1 AND publicidade_legal = 0 ORDER BY categoria, nome', [$veiculoId]) as $f) {
                $out[] = self::linhaInventario('formato', $f, $precos[(int) $f['id']] ?? null);
            }
        }
        if ((int) $v['bloco_patrocinio'] === 1) {
            $tab = $cat->tabelas($veiculoId, $ano)[0]['codigo'] ?? null;
            $precos = [];
            foreach ($cat->programas($veiculoId, $ano) as $p) {
                $precos[(int) $p['id']] = $tab !== null ? ($p['p'][$tab] ?? null) : null;
            }
            foreach (Database::all("SELECT id, sigla, nome, 'Patrocínio' AS modelo, 'Patrocínio' AS categoria, faixa_horaria AS observacao, cotas_mes, 'mes' AS cotas_por, valor_cota_ref
                                      FROM programas WHERE veiculo_id = ? AND ativo = 1 ORDER BY nome", [$veiculoId]) as $p) {
                if (isset($precos[(int) $p['id']]) || $p['cotas_mes'] !== null) {
                    $out[] = self::linhaInventario('programa', $p, $precos[(int) $p['id']] ?? null);
                }
            }
        }
        return $out;
    }

    /** @param array<string,mixed> $r @return array<string,mixed> */
    private static function linhaInventario(string $tipo, array $r, ?float $precoTabela): array
    {
        $ref = $r['valor_cota_ref'] !== null ? (float) $r['valor_cota_ref'] : null;
        return [
            'tipo' => $tipo, 'id' => (int) $r['id'], 'sigla' => (string) $r['sigla'], 'nome' => (string) $r['nome'], 'modelo' => (string) $r['modelo'],
            'categoria' => (string) ($r['categoria'] ?? ''), 'observacao' => (string) ($r['observacao'] ?? ''),
            'cotas' => $r['cotas_mes'] !== null ? (int) $r['cotas_mes'] : null,
            // por dia só vale para formatos não mensais (unidade, diária, pacote), ex.: 5 publieditoriais por dia
            'por' => $r['modelo'] !== 'Mensal' && $tipo === 'formato' && ($r['cotas_por'] ?? 'mes') === 'dia' ? 'dia' : 'mes',
            'valor_tabela' => $precoTabela, 'valor_ref' => $ref, 'valor' => $ref ?? $precoTabela,
        ];
    }

    /**
     * Cálculo do mês para o veículo.
     * @return array<string,mixed>
     */
    public static function calcular(int $veiculoId, string $mes): array
    {
        if (!preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', $mes)) {
            throw new BusinessException('Mês inválido.');
        }
        $M = Calendario::mes($mes);
        $veiculo = Database::first('SELECT id, nome, tipo, prefixo FROM veiculos WHERE id = ?', [$veiculoId]);
        if (!$veiculo) {
            throw new BusinessException('Veículo não encontrado.');
        }

        $itens = [];
        foreach (self::inventario($veiculoId, $mes) as $i) {
            if ($i['cotas'] !== null && $i['cotas'] > 0) {
                $i['limite'] = $i['cotas'];
                if ($i['por'] === 'dia') {
                    $i['cotas'] *= $M['days']; // 5 por dia em dezembro = 155 no mês
                }
                $itens[$i['tipo'] . ':' . $i['id']] = $i + ['vendidas' => 0.0, 'em_conf_qtd' => 0.0, 'faturado' => 0.0, 'em_conferencia' => 0.0];
            }
        }

        $situacoes = substr(RelatorioService::APROVADAS, 0, -1) . ',' . substr(self::EM_CONFERENCIA, 1);
        $linhas = Database::all(
            "SELECT i.id, i.bloco, i.formato_id, i.programa_id, i.mes_ref, i.quantidade, i.valor_total, i.data_inicio, i.data_fim, i.detalhes,
                    p.id AS pi_id, p.numero, p.situacao, p.cliente_razao, p.data_inicio AS pi_ini, p.data_fim AS pi_fim, p.mes_referencia
               FROM pi_itens i JOIN pis p ON p.id = i.pi_id
              WHERE p.veiculo_id = :v AND p.situacao IN {$situacoes}
                AND (i.mes_ref = :m
                     OR (i.mes_ref IS NULL AND COALESCE(i.data_inicio, p.data_inicio) <= :fim
                         AND COALESCE(i.data_fim, p.data_fim, i.data_inicio, p.data_inicio) >= :ini))
              ORDER BY p.numero, i.ordem",
            ['v' => $veiculoId, 'm' => $mes, 'ini' => $M['start'], 'fim' => $M['end']]
        );

        $outras = ['faturado' => 0.0, 'em_conferencia' => 0.0];
        $pis = [];
        foreach ($linhas as $l) {
            $det = json_decode((string) ($l['detalhes'] ?? ''), true) ?: [];
            if ($l['mes_ref'] !== null) {
                $frac = $l['mes_ref'] === $mes ? 1.0 : 0.0;
            } else {
                $ini = $l['data_inicio'] ?? $l['pi_ini'];
                $fim = $l['data_fim'] ?? $l['pi_fim'] ?? $ini;
                $frac = self::fracao($ini, $fim, $mes, ($det['modelo'] ?? '') === 'Mensal');
            }
            if ($frac <= 0) {
                continue;
            }
            $aprovada = !in_array($l['situacao'], ['Enviada', 'Devolvida', 'Corrigida'], true);
            $valor = (float) $l['valor_total'] * $frac;
            $qtd = (float) $l['quantidade'] * $frac;
            $chave = match (true) {
                $l['bloco'] === 'digital' && $l['formato_id'] !== null => 'formato:' . $l['formato_id'],
                $l['bloco'] === 'patrocinio' && $l['programa_id'] !== null => 'programa:' . $l['programa_id'],
                default => null,
            };
            $naCota = $chave !== null && isset($itens[$chave]);
            if ($naCota) {
                $itens[$chave][$aprovada ? 'vendidas' : 'em_conf_qtd'] += $qtd;
                $itens[$chave][$aprovada ? 'faturado' : 'em_conferencia'] += $valor;
            } else {
                $outras[$aprovada ? 'faturado' : 'em_conferencia'] += $valor;
            }
            $pid = (int) $l['pi_id'];
            $pis[$pid] ??= ['id' => $pid, 'numero' => $l['numero'], 'cliente' => $l['cliente_razao'], 'situacao' => $l['situacao'], 'aprovada' => $aprovada,
                'cotas' => 0.0, 'valor_cotas' => 0.0, 'valor_outras' => 0.0];
            if ($naCota) {
                $pis[$pid]['cotas'] += $qtd;
                $pis[$pid]['valor_cotas'] += $valor;
            } else {
                $pis[$pid]['valor_outras'] += $valor;
            }
        }

        $T = ['cotas' => 0, 'vendidas' => 0.0, 'em_conf_qtd' => 0.0, 'livres' => 0.0, 'possivel' => 0.0, 'faturado' => 0.0, 'em_conferencia' => 0.0, 'falta' => 0.0];
        $semPreco = [];
        foreach ($itens as &$i) {
            $i['livres'] = max(0.0, $i['cotas'] - $i['vendidas'] - $i['em_conf_qtd']);
            $i['possivel'] = $i['valor'] !== null ? $i['cotas'] * $i['valor'] : 0.0;
            $i['falta'] = $i['valor'] !== null ? $i['livres'] * $i['valor'] : 0.0;
            $i['ocupacao'] = $i['cotas'] > 0 ? min(1.0, ($i['vendidas'] + $i['em_conf_qtd']) / $i['cotas']) : 0.0;
            if ($i['valor'] === null) {
                $semPreco[] = $i['sigla'] . ' — ' . $i['nome'];
            }
            foreach (['cotas', 'vendidas', 'em_conf_qtd', 'livres', 'possivel', 'faturado', 'em_conferencia', 'falta'] as $k) {
                $T[$k] += $i[$k];
            }
        }
        unset($i);
        foreach (['possivel', 'faturado', 'em_conferencia', 'falta'] as $k) {
            $T[$k] = round($T[$k], 2);
        }
        $T['diferenca'] = round($T['possivel'] - $T['faturado'] - $T['em_conferencia'] - $T['falta'], 2);
        $T['ocupacao'] = $T['cotas'] > 0 ? min(1.0, ($T['vendidas'] + $T['em_conf_qtd']) / $T['cotas']) : 0.0;
        $T['outras_faturado'] = round($outras['faturado'], 2);
        $T['outras_em_conferencia'] = round($outras['em_conferencia'], 2);
        $T['faturado_total'] = round($T['faturado'] + $outras['faturado'], 2);

        usort($pis, fn ($a, $b) => strcmp((string) $a['numero'], (string) $b['numero']));
        return ['veiculo' => $veiculo, 'mes' => $M, 'itens' => array_values($itens), 'totais' => $T, 'pis' => $pis, 'sem_preco' => $semPreco,
            'sem_cotas' => !$itens];
    }

    /**
     * Grava as cotas, se o limite vale por dia ou por mês e o valor de referência dos itens do veículo.
     * @param array<string,mixed> $cotas  ['formato' => [id => n], 'programa' => [id => n]] (vazio = fora do cálculo)
     * @param array<string,mixed> $valores mesmo formato, com o valor de referência (vazio = preço da tabela)
     * @param array<string,mixed> $por     ['formato' => [id => 'dia'|'mes']] (formatos não mensais)
     * @return int itens alterados
     */
    public static function salvarCotas(int $veiculoId, array $cotas, array $valores, array $por = []): int
    {
        $alterados = 0;
        Database::transaction(function () use ($veiculoId, $cotas, $valores, $por, &$alterados) {
            foreach (['formato' => 'formatos_midia', 'programa' => 'programas'] as $tipo => $tabela) {
                $ids = array_unique(array_merge(array_keys((array) ($cotas[$tipo] ?? [])), array_keys((array) ($valores[$tipo] ?? []))));
                foreach ($ids as $id) {
                    $id = (int) $id;
                    $colPor = $tipo === 'formato' ? ', modelo, cotas_por' : '';
                    $antes = Database::first("SELECT id, sigla, nome, cotas_mes, valor_cota_ref{$colPor} FROM {$tabela} WHERE id = ? AND veiculo_id = ?", [$id, $veiculoId]);
                    if (!$antes) {
                        continue;
                    }
                    $c = trim((string) ($cotas[$tipo][$id] ?? ''));
                    $vr = trim((string) ($valores[$tipo][$id] ?? ''));
                    if ($c !== '' && (!ctype_digit($c) || (int) $c > 9999)) {
                        throw new BusinessException("Cotas de {$antes['sigla']}: informe um número inteiro de 0 a 9999 (ou deixe vazio).");
                    }
                    $valor = $vr !== '' ? valor_decimal($vr) : null;
                    if ($valor !== null && $valor < 0) {
                        throw new BusinessException("Valor de referência de {$antes['sigla']} não pode ser negativo.");
                    }
                    $d = ['cotas_mes' => $c !== '' ? (int) $c : null, 'valor_cota_ref' => $valor !== null ? round($valor, 2) : null];
                    if ($tipo === 'formato') {
                        $d['cotas_por'] = $antes['modelo'] !== 'Mensal' && ($por[$tipo][$id] ?? $antes['cotas_por']) === 'dia' ? 'dia' : 'mes';
                    }
                    $mudou = ($antes['cotas_mes'] === null ? null : (int) $antes['cotas_mes']) !== $d['cotas_mes']
                        || ($antes['valor_cota_ref'] === null ? null : round((float) $antes['valor_cota_ref'], 2)) !== $d['valor_cota_ref']
                        || ($tipo === 'formato' && $antes['cotas_por'] !== $d['cotas_por']);
                    if (!$mudou) {
                        continue;
                    }
                    Database::update($tabela, $d, ['id' => $id]);
                    Auditoria::registrar('cotas_mes_alteradas', $tipo, $id, "Cotas à venda por mês: {$antes['sigla']} — {$antes['nome']}",
                        array_intersect_key($antes, $d), $d);
                    $alterados++;
                }
            }
        });
        return $alterados;
    }
}
