<?php

declare(strict_types=1);

namespace App\Services\Precos;

use App\Core\Database;

/**
 * Preços datados (migration 008). Regra: o preço vale pela DATA DA VENDA (emissão da PI).
 *
 * Para uma chave (tabela + programa/formato + tipo + duração) e uma data D:
 *   - se há vigência com vigente_desde <= D, vale a mais recente delas;
 *   - se todas as vigências são posteriores a D, vale o valor_anterior da primeira (o preço de antes da 1ª atualização);
 *   - se a chave nunca teve vigência, vale precos_midia (tabela cadastrada / seeds).
 * precos_midia é mantido com o valor vigente hoje por sincronizar(), para as telas de cadastro e relatórios.
 */
final class PrecosVigencia
{
    /** Chave lógica de um preço (igual para precos_midia, itens e vigências). */
    public static function chave(int $tabelaId, ?int $programaId, ?int $formatoId, string $tipo, ?int $duracao): string
    {
        return $tabelaId . ':' . (int) $programaId . ':' . (int) $formatoId . ':' . $tipo . ':' . (int) $duracao;
    }

    /** @param array<string,mixed> $r linha com tabela_preco_id, programa_id, formato_id, tipo, duracao_seg */
    public static function chaveDe(array $r): string
    {
        return self::chave((int) $r['tabela_preco_id'], $r['programa_id'] !== null ? (int) $r['programa_id'] : null,
            $r['formato_id'] !== null ? (int) $r['formato_id'] : null, (string) $r['tipo'], $r['duracao_seg'] !== null ? (int) $r['duracao_seg'] : null);
    }

    /**
     * Valores datados das chaves que têm vigência, na data. Chaves sem vigência ficam de fora (valem os de precos_midia).
     * @param list<int> $tabelaIds
     * @return array<string,array{0:array<string,mixed>,1:?float}> chave → [linha da vigência, valor na data (null = sem preço)]
     */
    public static function naData(array $tabelaIds, string $data): array
    {
        $tabelaIds = array_values(array_unique(array_filter(array_map('intval', $tabelaIds))));
        if (!$tabelaIds) {
            return [];
        }
        [$in, $params] = Database::in($tabelaIds);
        $out = [];
        foreach (Database::all(
            "SELECT tabela_preco_id, programa_id, formato_id, tipo, duracao_seg, vigente_desde, valor, valor_anterior
               FROM precos_vigencias WHERE tabela_preco_id IN {$in} ORDER BY vigente_desde, id",
            $params
        ) as $v) {
            $k = self::chaveDe($v);
            if ((string) $v['vigente_desde'] <= $data) {
                $out[$k] = [$v, $v['valor'] !== null ? (float) $v['valor'] : null];
            } elseif (!isset($out[$k])) {
                $out[$k] = [$v, $v['valor_anterior'] !== null ? (float) $v['valor_anterior'] : null];
            }
        }
        return $out;
    }

    /**
     * Aplica as vigências sobre linhas lidas de precos_midia (mesmas colunas + o que mais vier).
     * Linhas sem preço na data saem; preços que só existem como vigência entram (com $extra preenchendo colunas como o código da tabela).
     * @param list<array<string,mixed>> $linhas
     * @param list<int> $tabelaIds tabelas consideradas
     * @param callable(array<string,mixed>):bool $filtro quais vigências interessam (ex.: só programas do veículo)
     * @param callable(array<string,mixed>):array<string,mixed> $extra colunas adicionais de uma linha que só existe como vigência
     * @return list<array<string,mixed>>
     */
    public static function aplicar(array $linhas, array $tabelaIds, string $data, callable $filtro, callable $extra): array
    {
        $vig = self::naData($tabelaIds, $data);
        if (!$vig) {
            return $linhas;
        }
        $out = [];
        $vistos = [];
        foreach ($linhas as $l) {
            $k = self::chaveDe($l);
            $vistos[$k] = true;
            if (isset($vig[$k])) {
                if ($vig[$k][1] === null) {
                    continue;
                }
                $l['valor'] = $vig[$k][1];
            }
            $out[] = $l;
        }
        foreach ($vig as $k => [$v, $valor]) {
            if (isset($vistos[$k]) || $valor === null || !$filtro($v)) {
                continue;
            }
            $l = ['tabela_preco_id' => (int) $v['tabela_preco_id'], 'programa_id' => $v['programa_id'], 'formato_id' => $v['formato_id'],
                'tipo' => $v['tipo'], 'duracao_seg' => $v['duracao_seg'], 'valor' => $valor];
            $out[] = $l + $extra($l);
        }
        return $out;
    }

    /** Valor de uma chave numa data (vigência, ou precos_midia quando a chave nunca teve vigência). */
    public static function valorEm(int $tabelaId, ?int $programaId, ?int $formatoId, string $tipo, ?int $duracao, string $data): ?float
    {
        $k = self::chave($tabelaId, $programaId, $formatoId, $tipo, $duracao);
        $vig = self::naData([$tabelaId], $data);
        if (isset($vig[$k])) {
            return $vig[$k][1];
        }
        $v = Database::value(
            'SELECT valor FROM precos_midia WHERE tabela_preco_id = ? AND programa_id <=> ? AND formato_id <=> ? AND tipo = ? AND duracao_seg <=> ?',
            [$tabelaId, $programaId, $formatoId, $tipo, $duracao]
        );
        return $v !== null && $v !== false ? (float) $v : null;
    }

    public static function temVigencia(int $tabelaId, ?int $programaId, ?int $formatoId, string $tipo, ?int $duracao): bool
    {
        return (bool) Database::value(
            'SELECT 1 FROM precos_vigencias WHERE tabela_preco_id = ? AND programa_id <=> ? AND formato_id <=> ? AND tipo = ? AND duracao_seg <=> ? LIMIT 1',
            [$tabelaId, $programaId, $formatoId, $tipo, $duracao]
        );
    }

    /** Grava (ou substitui, na mesma data) uma vigência. O valor_anterior da primeira gravação daquela data é mantido. */
    public static function gravar(int $tabelaId, ?int $programaId, ?int $formatoId, string $tipo, ?int $duracao, string $desde, ?float $valor, ?float $anterior, ?int $atualizacaoId, ?int $usuarioId): void
    {
        Database::query(
            'INSERT INTO precos_vigencias (atualizacao_id, tabela_preco_id, programa_id, formato_id, tipo, duracao_seg, vigente_desde, valor, valor_anterior, criado_por)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
             ON DUPLICATE KEY UPDATE valor = VALUES(valor), atualizacao_id = VALUES(atualizacao_id), criado_por = VALUES(criado_por), criado_em = NOW()',
            [$atualizacaoId, $tabelaId, $programaId, $formatoId, $tipo, $duracao, $desde, $valor, $anterior, $usuarioId]
        );
    }

    /**
     * Deixa precos_midia com o valor vigente na data (hoje, por padrão) em toda chave que tem vigência.
     * Roda ao aplicar uma atualização e na rotina diária (para vigências que começam num dia futuro).
     * @return int preços alterados
     */
    public static function sincronizar(?int $veiculoId = null, ?string $data = null): int
    {
        $data ??= date('Y-m-d');
        $sql = 'SELECT DISTINCT pv.tabela_preco_id FROM precos_vigencias pv JOIN tabelas_precos t ON t.id = pv.tabela_preco_id';
        $tabelas = array_map('intval', array_column($veiculoId ? Database::all($sql . ' WHERE t.veiculo_id = ?', [$veiculoId]) : Database::all($sql), 'tabela_preco_id'));
        $n = 0;
        foreach (self::naData($tabelas, $data) as [$v, $valor]) {
            $atual = Database::first(
                'SELECT id, valor FROM precos_midia WHERE tabela_preco_id = ? AND programa_id <=> ? AND formato_id <=> ? AND tipo = ? AND duracao_seg <=> ?',
                [(int) $v['tabela_preco_id'], $v['programa_id'], $v['formato_id'], $v['tipo'], $v['duracao_seg']]
            );
            if ($valor === null) {
                if ($atual) {
                    Database::query('DELETE FROM precos_midia WHERE id = ?', [(int) $atual['id']]);
                    $n++;
                }
            } elseif (!$atual) {
                Database::insert('precos_midia', ['tabela_preco_id' => (int) $v['tabela_preco_id'], 'programa_id' => $v['programa_id'], 'formato_id' => $v['formato_id'],
                    'tipo' => $v['tipo'], 'duracao_seg' => $v['duracao_seg'], 'valor' => $valor]);
                $n++;
            } elseif (abs((float) $atual['valor'] - $valor) >= 0.005) {
                Database::query('UPDATE precos_midia SET valor = ? WHERE id = ?', [$valor, (int) $atual['id']]);
                $n++;
            }
        }
        return $n;
    }
}
