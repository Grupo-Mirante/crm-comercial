<?php

declare(strict_types=1);

namespace App\Services;

use App\Core\Database;
use App\Helpers\Calendario;
use Closure;

/**
 * Estoque das cotas dos formatos digitais mensais (G1 e Imirante), como nas cotas dos projetos especiais (RN-34/RN-36/RN-66).
 *
 * O formato mensal com cotas (migration 005) tem esse número de cotas ao mesmo tempo em cada dia.
 * Uma linha da PI ocupa a quantidade de cotas em todos os dias do seu período: vendida de 1 a 10,
 * a cota fica livre de 11 até o fim do mês. Formatos por unidade/diária/pacote (migration 007) têm limite
 * por dia (ex.: 5 publieditoriais por dia) ou por mês. Ocupam o estoque as PIs que não foram canceladas nem substituídas
 * (como nos projetos) e as reservas de 24 h ainda válidas. A própria PI (gerada de novo) e a própria reserva não contam.
 */
final class EstoqueCotasService
{
    /**
     * Cotas ocupadas por terceiros, dia a dia, para o formato no período.
     * @param list<int> $excluirPis
     * @return Closure(int,string,string):array<string,float> data ISO => cotas ocupadas
     */
    public static function ocupadasFn(array $excluirPis = [], ?int $excluirReserva = null): Closure
    {
        $cache = [];
        return function (int $formatoId, string $ini, string $fim) use ($excluirPis, $excluirReserva, &$cache): array {
            $k = "{$formatoId}|{$ini}|{$fim}";
            return $cache[$k] ??= self::ocupadas($formatoId, $ini, $fim, $excluirPis, $excluirReserva);
        };
    }

    /**
     * Formato mensal: cada linha ocupa a quantidade em todos os dias do período.
     * Unidade, diária ou pacote: a quantidade se espalha pelos dias do período (10 publieditoriais de 01 a 02 = 5 por dia).
     * @param list<int> $excluirPis
     * @return array<string,float>
     */
    public static function ocupadas(int $formatoId, string $ini, string $fim, array $excluirPis = [], ?int $excluirReserva = null): array
    {
        [$in, $par] = Database::in($excluirPis ?: [0], 'ex');
        [$inS, $parS] = Database::in(ProjetoService::SITUACOES_QUE_DEVOLVEM, 'st');
        $periodos = Database::all(
            "SELECT COALESCE(i.data_inicio, p.data_inicio) AS ini, COALESCE(i.data_fim, p.data_fim, i.data_inicio, p.data_inicio) AS fim, i.quantidade AS q
               FROM pi_itens i JOIN pis p ON p.id = i.pi_id
              WHERE i.bloco = 'digital' AND i.formato_id = :f AND p.situacao NOT IN {$inS} AND p.id NOT IN {$in}
                AND COALESCE(i.data_inicio, p.data_inicio) <= :fim AND COALESCE(i.data_fim, p.data_fim, i.data_inicio, p.data_inicio) >= :ini",
            $par + $parS + ['f' => $formatoId, 'ini' => $ini, 'fim' => $fim]
        );
        $reservas = Database::all(
            "SELECT COALESCE(ri.data_inicio, r.data_inicio) AS ini, COALESCE(ri.data_fim, r.data_fim, ri.data_inicio, r.data_inicio) AS fim, ri.quantidade AS q
               FROM reservas_itens ri JOIN reservas r ON r.id = ri.reserva_id
              WHERE ri.tipo = 'digital' AND ri.formato_id = :f AND r.situacao = 'ativa' AND r.expira_em > NOW() AND r.id <> :r
                AND COALESCE(ri.data_inicio, r.data_inicio) <= :fim AND COALESCE(ri.data_fim, r.data_fim, ri.data_inicio, r.data_inicio) >= :ini",
            ['f' => $formatoId, 'r' => $excluirReserva ?? 0, 'ini' => $ini, 'fim' => $fim]
        );
        $mensal = Database::value('SELECT modelo FROM formatos_midia WHERE id = ?', [$formatoId]) === 'Mensal';
        $out = [];
        foreach ([...$periodos, ...$reservas] as $x) {
            if ((float) $x['q'] <= 0 || !$x['ini']) {
                continue;
            }
            $porDia = $mensal ? (float) ceil((float) $x['q']) : (float) $x['q'] / max(1, count(self::dias((string) $x['ini'], (string) $x['fim'])));
            foreach (self::dias(max($ini, (string) $x['ini']), min($fim, (string) $x['fim'])) as $d) {
                $out[$d] = ($out[$d] ?? 0) + $porDia;
            }
        }
        return $out;
    }

    /** @return list<string> datas ISO de $ini a $fim */
    public static function dias(string $ini, string $fim): array
    {
        $a = Calendario::data($ini);
        $b = Calendario::data($fim);
        $out = [];
        for ($d = $a; $a && $b && $d <= $b; $d = $d->modify('+1 day')) {
            $out[] = Calendario::iso($d);
        }
        return $out;
    }

    /**
     * Junta datas em faixas legíveis: ["2026-12-01".."2026-12-10", "2026-12-20"] → "01/12 a 10/12, 20/12".
     * @param list<string> $datas
     */
    public static function faixas(array $datas): string
    {
        sort($datas);
        $faixas = [];
        $ini = $ant = null;
        foreach ($datas as $d) {
            if ($ant !== null && $d === date('Y-m-d', strtotime($ant . ' +1 day'))) {
                $ant = $d;
                continue;
            }
            if ($ini !== null) {
                $faixas[] = [$ini, $ant];
            }
            $ini = $ant = $d;
        }
        if ($ini !== null) {
            $faixas[] = [$ini, $ant];
        }
        $fmt = fn (string $d) => date('d/m', strtotime($d));
        return implode(', ', array_map(fn ($f) => $f[0] === $f[1] ? $fmt($f[0]) : $fmt($f[0]) . ' a ' . $fmt($f[1]), $faixas));
    }

    /**
     * Trava os formatos no banco antes de conferir o estoque (ordem fixa por id, evitando deadlock). Usar dentro de transação.
     * @param list<array<string,mixed>> $linhasDigitais linhas 'dig' do formulário
     */
    public static function travar(int $veiculoId, array $linhasDigitais): void
    {
        $siglas = array_values(array_unique(array_filter(array_map(fn ($l) => \App\Services\Calculo\Catalogo::sigla($l['s'] ?? ''), $linhasDigitais))));
        if (!$siglas) {
            return;
        }
        [$in, $par] = Database::in($siglas);
        $par['v'] = $veiculoId;
        Database::all("SELECT id FROM formatos_midia WHERE veiculo_id = :v AND sigla IN {$in} AND cotas_mes IS NOT NULL ORDER BY id FOR UPDATE", $par);
    }
}
