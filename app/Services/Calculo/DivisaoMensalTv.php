<?php

declare(strict_types=1);

namespace App\Services\Calculo;

use App\Helpers\Calendario;
use App\Services\Configuracao;

/**
 * RN-17 — na TV, período que passa de um mês gera uma PI por mês, cada uma com número próprio,
 * os dias daquele mês, sua grade e uma parcela. Porta de splitByMonth() do Gerador original.
 * RN-20 — a parcela de cada PI mensal vence na data informada para aquele mês; sem data,
 *         no último dia útil do mês seguinte ao de veiculação.
 * RN-38 — a cota de projeto especial vai só na PI do primeiro mês.
 * Patrocínio de TV: cada linha vai na PI do mês escolhido na linha. Campanha com inserções avulsas (mídia X / mídia de
 * apoio) E patrocínio gera uma PI para cada um: são programações separadas na OPEC e RPs separadas no Siscom.
 * Ajuste registrado (pendência A-01): produção/taxas e entregas especiais também ficam só na PI do
 * primeiro mês, para não serem cobradas/executadas uma vez por mês (no Gerador original eram repetidas).
 */
final class DivisaoMensalTv
{
    public function __construct(private readonly CalculadoraPi $calc)
    {
    }

    /**
     * @param array<string,mixed> $S
     * @return list<array<string,mixed>> estados das PIs (uma por mês e tipo de compra) — ou o próprio estado se não divide
     */
    public function dividir(array $S): array
    {
        $S = CalculadoraPi::normalizar($S);
        $R = $this->calc->calcular($S);
        if (!$R['splitTV']) {
            return [$S];
        }
        $ini = Calendario::data((string) $S['f']['ini']);
        $fim = Calendario::data((string) $S['f']['fim']);
        $meses = array_column($R['months'], null, 'key');
        $ordemMes = array_flip(array_keys($meses));
        $total = count($R['partes']);
        $parcInformadas = array_values(array_filter($S['parc'], fn ($x) => trim((string) ($x['venc'] ?? '')) !== '' || (float) ($x['val'] ?? 0)));
        $feriados = Configuracao::booleano('rn20_considerar_feriados', false);
        $partes = [];
        foreach ($R['partes'] as $k => $P) {
            $s = $S;
            $M = $meses[$P['mes']];
            $primeiroMes = $ordemMes[$P['mes']] === 0;
            $a = max($ini, Calendario::data($M['start']));
            $b = min($fim, Calendario::data($M['end']));
            $s['f']['ini'] = Calendario::iso($a);
            $s['f']['fim'] = Calendario::iso($b);
            $s['f']['num'] = (string) ($S['f']['nums'][$P['key']] ?? '');
            // cada PI tem a sua RP no Siscom: a do patrocínio separado é informada à parte
            if ($P['tipo'] === 'pat') {
                $s['f']['rp'] = (string) ($S['f']['rp_pat'] ?? '');
            }
            unset($s['f']['rp_pat']);
            $ins = [];
            foreach ($P['tipo'] === 'pat' ? [] : $s['ins'] as $l) {
                $l['gm'] = [$M['key'] => $l['gm'][$M['key']] ?? []];
                $temQtd = count($meses) === 1; // num mês só, a linha sem grade fica na PI (com a pendência)
                foreach ($l['gm'][$M['key']] as $q) {
                    if ((int) $q > 0) {
                        $temQtd = true;
                    }
                }
                if ($temQtd) {
                    $ins[] = $l;
                }
            }
            $s['ins'] = $ins;
            // patrocínio de TV: cada linha vai na PI do mês escolhido (sem mês, na do primeiro mês)
            $s['pat'] = $P['tipo'] === 'ins' ? [] : array_values(array_filter($s['pat'], fn ($l) => count($meses) === 1
                || trim((string) ($l['mk'] ?? '')) === $M['key'] || (trim((string) ($l['mk'] ?? '')) === '' && $primeiroMes)));
            if ($k > 0) {
                $s['prj'] = [];
                $s['ent'] = [];
                $s['f']['producao'] = '';
            }
            $s['f']['mesKey'] = $M['key'];
            $s['f']['parte'] = ($k + 1) . ' de ' . $total;
            $liq = CalculadoraPi::r2($this->calc->calcular($s)['T']['liq']);
            if (count($meses) === 1 && $parcInformadas) {
                $s['parc'] = self::ratear($parcInformadas, $liq, (float) $R['T']['liq']);
            } else {
                $i = $ordemMes[$P['mes']];
                $venc = (count($parcInformadas) === count($meses) && trim((string) ($parcInformadas[$i]['venc'] ?? '')) !== '')
                    ? (string) $parcInformadas[$i]['venc']
                    : Calendario::ultimoDiaUtilMesSeguinte($M, $feriados);
                $s['parc'] = [['venc' => $venc, 'val' => $liq]];
            }
            $partes[] = $s;
        }
        return $partes;
    }

    /**
     * Campanha de um mês dividida em mídia avulsa e patrocínio: as parcelas informadas valem para as duas PIs,
     * com o valor de cada uma na proporção do líquido dela (os centavos ficam na última).
     * Se a soma informada não fecha com o líquido da campanha, a diferença continua aparecendo nas PIs (pendência D07).
     * @param list<array<string,mixed>> $parcelas
     * @return list<array{venc:string,val:float}>
     */
    private static function ratear(array $parcelas, float $liquido, float $liquidoCampanha): array
    {
        $soma = array_sum(array_map(fn ($p) => (float) ($p['val'] ?? 0), $parcelas));
        $fecha = abs($soma - $liquidoCampanha) < 0.01;
        $out = [];
        $resto = $liquido;
        foreach ($parcelas as $i => $p) {
            $val = $fecha && $i === count($parcelas) - 1 ? $resto : CalculadoraPi::r2($liquidoCampanha > 0 ? $liquido * (float) ($p['val'] ?? 0) / $liquidoCampanha : 0);
            $resto = CalculadoraPi::r2($resto - $val);
            $out[] = ['venc' => (string) ($p['venc'] ?? ''), 'val' => CalculadoraPi::r2($val)];
        }
        return $out;
    }
}
