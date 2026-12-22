<?php

declare(strict_types=1);

namespace App\Services\Calculo;

use App\Helpers\Calendario;
use App\Validators\DocumentoValidator;

/**
 * Motor de cálculo e conferência automática da PI — porta fiel de calc() do Gerador de PI original.
 * É a única fonte de verdade dos valores: a tela (via API), o banco e o Excel usam este resultado.
 *
 * Regras implementadas aqui:
 *  RN-09 blocos por veículo · RN-11 sigla cadastrada · RN-12 TV = 30" × índice (15" com índice do programa)
 *  RN-13 rádio por duração e verba · RN-14 digital pelo modelo · RN-15 preço manual · RN-16 período
 *  RN-18/RN-19 meses e período corrido · RN-21 a RN-24 grade, dias válidos e cobrança · RN-25 GRP/impactos/CPM
 *  RN-26 patrocínio · RN-27 a RN-31 digital e publicidade legal · RN-33 a RN-37 projetos · RN-40 a RN-45 valores,
 *  aprovação, agência, parcelas, entregas e aceite · RN-61 e RN-80 documentos e carta · conferência D01–D15 e P01–P04.
 */
final class CalculadoraPi
{
    public const BLOQUEIAM = ['P02', 'P03', 'P04', 'P05'];

    /** Desconto (%) por linha que qualquer empresa concede sem aprovação do gestor. Acima disso, vale a RN-41. */
    public const DESCONTO_LIVRE_PCT = 20.0;

    public function __construct(private readonly ContextoCalculo $ctx)
    {
    }

    private static function num(mixed $v): float
    {
        if (is_int($v) || is_float($v)) {
            return (float) $v;
        }
        if (is_string($v)) {
            $t = trim($v);
            return is_numeric($t) ? (float) $t : 0.0;
        }
        return 0.0;
    }

    /**
     * Segmentação da linha digital (Globo DAI), um item por linha: Sexo, Idade, Classe social, Interesse, Região e outras.
     * Em cada campo, Enter ou ";" separa valores (saem juntos, por vírgula). "seg" = outras segmentações (e o campo único antigo).
     * @param array<string,mixed> $l
     * @return list<string>
     */
    public static function segmentacao(array $l): array
    {
        $out = [];
        foreach (['seg_sexo' => 'Sexo', 'seg_idade' => 'Idade', 'seg_cls' => 'Classe social', 'seg_int' => 'Interesse', 'seg_reg' => 'Região'] as $k => $rot) {
            if ($v = self::valores($l[$k] ?? '')) {
                $out[] = $rot . ': ' . implode(', ', $v);
            }
        }
        foreach (self::valores($l['seg'] ?? '') as $v) {
            $out[] = $v;
        }
        return $out;
    }

    /** Campo com mais de um valor (caixinhas ou digitado): Enter ou ";" separa. @return list<string> */
    private static function valores(mixed $v): array
    {
        return array_values(array_filter(array_map('trim', preg_split('/[\r\n;]+/', self::txt($v)) ?: []), fn ($x) => $x !== ''));
    }

    /**
     * Acréscimo (%) da posição no intervalo, lido da própria opção da lista, ex.: "Primeiríssima (+10%)" = 10.
     * Opção sem "(+N%)" não muda o preço. O administrador ajusta em Cadastros > Listas.
     */
    public static function acrescimoPosicao(string $posicao): float
    {
        return preg_match('/\(\+\s*(\d{1,2}(?:[.,]\d+)?)\s*%\)/u', $posicao, $m) ? (float) str_replace(',', '.', $m[1]) : 0.0;
    }

    /** Posição sem o acréscimo, como sai na PI: "Primeiríssima (+10%)" → "Primeiríssima". */
    private static function nomePosicao(string $posicao): string
    {
        return trim((string) preg_replace('/\s*\(\+[^)]*\)/u', '', $posicao));
    }

    /**
     * Entrega determinada do formato digital (ex.: cotas do G1 Maranhão): o número informado na linha ou, sem ele,
     * o da observação do formato no cadastro ("2 cotas; Ret. médio entrega determinada 96.000 (10%)").
     * @param array<string,mixed> $l @param array<string,mixed>|null $d
     * @return array{n:int,peca:string,txt:string}|null
     */
    public static function entregaDeterminada(array $l, ?array $d, string $modelo): ?array
    {
        $peca = '';
        $n = 0;
        foreach (explode(';', (string) ($d['observacao'] ?? '')) as $parte) {
            if (preg_match('/^(.*?)entrega determinada\D{0,5}([\d.]+)/iu', $parte, $m)) {
                $peca = trim(str_ireplace('Ret. ', 'Retângulo ', trim($m[1])));
                $n = (int) str_replace('.', '', $m[2]);
            }
        }
        $n = (int) self::num($l['entd'] ?? 0) ?: $n;
        if ($n <= 0) {
            return null;
        }
        return ['n' => $n, 'peca' => $peca, 'txt' => 'Entrega determinada' . ($peca !== '' ? " ({$peca})" : '') . ': ' . number_format($n, 0, ',', '.') . ' impressões' . ($modelo === 'Mensal' ? ' por mês' : '') . (self::num($l['qtd'] ?? 1) > 1 ? ', por cota' : '')];
    }

    private static function txt(mixed $v): string
    {
        return is_scalar($v) ? trim((string) $v) : '';
    }

    private static function bon(?string $cob): bool
    {
        return $cob === 'Bonificado' || $cob === 'Reaplicação';
    }

    public static function r2(float $v): float
    {
        return round($v + 0.0, 2);
    }

    /**
     * @param array<string,mixed> $S estado do formulário
     * @return array<string,mixed>
     */
    public function calcular(array $S): array
    {
        $S = self::normalizar($S);
        $f = $S['f'];
        // Poupança de mídia: a PI de contratação não tem mídia (as linhas que sobrarem no formulário são ignoradas)
        $poupModo = self::txt($f['poup'] ?? '');
        $poupContr = $poupModo === \App\Services\PoupancaService::CONTRATACAO;
        if ($poupContr) {
            $S['ins'] = $S['pat'] = $S['dig'] = $S['avi'] = $S['prj'] = [];
        }
        $cat = $this->ctx->catalogo;
        $vid = (int) self::num($f['veic'] ?? 0);
        $V = $vid ? $cat->veiculo($vid) : null;
        $isTV = $V && $V['tipo'] === 'TV';
        $tab = self::txt($f['tab'] ?? '');
        $ano = $V ? $cat->anoTabela($vid, self::txt($f['emissao'] ?? '') ?: null) : (int) date('Y');
        // o preço vale pela data da venda (emissão), mesmo que a veiculação seja em mês posterior (migration 008)
        $cat->usarPrecosDe(self::txt($f['emissao'] ?? '') ?: null);
        $ini = self::txt($f['ini'] ?? '') ?: null;
        $fim = self::txt($f['fim'] ?? '') ?: null;
        $months = Calendario::mesesDoPeriodo($ini, $fim);
        $multi = count($months) > 1;

        // ------------------------------------------------------------ inserções (RN-12, RN-13, RN-21 a RN-25)
        $ins = [];
        $lines = [];
        foreach (($V && $V['bloco_insercoes'] ? $S['ins'] : []) as $li => $l) {
            $p = $V ? $cat->programa($vid, $ano, $l['s'] ?? '') : null;
            $air = $p ? $p['dias'] : null;
            $dur = (int) self::num($l['dur'] ?? 0);
            $idx = null;
            $unit = null;
            if ($dur) {
                $idx = ($isTV && $dur === 15 && $p) ? ($p['indice_15s'] !== null ? (float) $p['indice_15s'] : $cat->indiceDuracao(15)) : $cat->indiceDuracao($dur);
            }
            $man = self::num($l['man'] ?? 0);
            $posTxt = $isTV ? self::txt($l['pos'] ?? '') : '';
            $extra = array_values(array_filter([...self::valores($l['fmt'] ?? ''), self::nomePosicao($posTxt)], fn ($x) => $x !== ''));
            if ($man > 0) {
                $unit = $man;
            } elseif ($p && $dur) {
                if ($isTV) {
                    $b = $p['t'][$tab] ?? null;
                    // posição determinada no intervalo: acréscimo da lista sobre o preço de tabela (o preço manual já é o final)
                    $unit = ($b && $idx) ? $b * $idx * (1 + self::acrescimoPosicao($posTxt) / 100) : null;
                } else {
                    $r = $p['r'][$dur . $tab] ?? null;
                    $unit = $r ?: null;
                }
            }
            $temSigla = self::txt($l['s'] ?? '') !== '';
            $nome = $temSigla ? ($p ? (string) $p['nome'] : 'Sigla não cadastrada') : '';
            $diasTxt = $p ? trim(($p['dias_exibicao'] ?? '') . ' ' . ($p['faixa_horaria'] ?? '')) : '';
            $semPreco = $temSigla && $p && $dur && $unit === null;
            $cob = self::txt($l['cob'] ?? '') ?: 'Avulsa';
            $desc = self::num($l['desc'] ?? 0);
            $agg = ['li' => $li, 'l' => $l, 'p' => $p ? self::resumoPrograma($p) : null, 'n' => 0, 'total' => 0.0, 'per' => [], 'out' => [], 'noAir' => [],
                'unit' => $unit, 'idx' => $idx, 'semPreco' => $semPreco, 'nome' => $nome, 'dias' => $diasTxt, 'grp' => 0.0, 'extra' => $extra, 'acr' => $man > 0 ? 0.0 : self::acrescimoPosicao($posTxt)];
            $rows = [];
            foreach ($months as $M) {
                $g = $l['gm'][$M['key']] ?? [];
                $n = 0;
                $out = [];
                $noAir = [];
                foreach ($g as $d => $x) {
                    $q = (int) self::num($x);
                    $n += $q;
                    if (!$q) {
                        continue;
                    }
                    $di = Calendario::diaInfo($M, $ini, $fim, (int) $d);
                    if (!$di['ok']) {
                        $out[] = (int) $d;
                    } elseif ($air !== null && !in_array($di['wd'], $air, true)) {
                        $noAir[] = (int) $d;
                    }
                }
                $bruto = $unit !== null ? $n * $unit : 0.0;
                $total = self::bon($cob) ? 0.0 : $bruto * (1 - $desc / 100);
                $imp = ($isTV && $p && !empty($p['i'][$tab])) ? $p['i'][$tab] * $n : 0;
                $grp = ($isTV && $p && !empty($p['g'][$tab])) ? $p['g'][$tab] * $n : 0.0;
                $r = ['li' => $li, 'l' => $l, 'M' => $M, 'nome' => $nome, 'extra' => $extra, 'dias' => $diasTxt, 'air' => $air, 'idx' => $idx, 'unit' => $unit, 'n' => $n, 'g' => $g,
                    'bruto' => $bruto, 'total' => $total, 'imp' => $imp, 'grp' => $grp, 'bonif' => self::bon($cob) ? $bruto : 0.0, 'out' => $out, 'noAir' => $noAir,
                    'semPreco' => $semPreco, 'cob' => $cob, 'desc' => $desc, 'programa_id' => $p ? (int) $p['id'] : null, 'sigla' => Catalogo::sigla($l['s'] ?? '')];
                if ($n > 0) {
                    $rows[] = $r;
                }
                $agg['n'] += $n;
                $agg['total'] += $total;
                $agg['per'][$M['key']] = $n;
                foreach ($out as $d) {
                    $agg['out'][] = $M['short'] . ' ' . $d;
                }
                foreach ($noAir as $d) {
                    $agg['noAir'][] = $M['short'] . ' ' . $d;
                }
                $agg['grp'] += $grp;
            }
            if (!$rows && ($temSigla || $dur)) {
                $rows[] = ['li' => $li, 'l' => $l, 'M' => $months[0] ?? null, 'nome' => $nome, 'extra' => $extra, 'dias' => $diasTxt, 'air' => $air, 'idx' => $idx, 'unit' => $unit, 'n' => 0, 'g' => [],
                    'bruto' => 0.0, 'total' => 0.0, 'imp' => 0, 'grp' => 0.0, 'bonif' => 0.0, 'out' => [], 'noAir' => [], 'semPreco' => $semPreco, 'cob' => $cob, 'desc' => $desc,
                    'programa_id' => $p ? (int) $p['id'] : null, 'sigla' => Catalogo::sigla($l['s'] ?? '')];
            }
            if ($temSigla || $agg['n']) {
                array_push($ins, ...$rows);
                $lines[] = $agg;
            }
        }

        // ------------------------------------------------------------ patrocínio: rádio por esquema × cota (RN-26) · TV por cota da vinheta
        $pat = [];
        foreach (($V && $V['bloco_patrocinio'] ? $S['pat'] : []) as $li => $l) {
            if (self::txt($l['s'] ?? '') === '') {
                continue;
            }
            $p = $cat->programa($vid, $ano, $l['s']);
            $cot = (int) self::num($l['cot'] ?? 0) ?: 1;
            $esq = array_map(fn ($x) => ($x ?: 0) * $cot, $p && $p['e'] ? $p['e'] : [0, 0, 0, 0, 0, 0]);
            $outras = (int) self::num($l['out'] ?? 0);
            $n = array_sum($esq) + $outras;
            $man = self::num($l['man'] ?? 0);
            // TV: cota da praça pela vinheta escolhida (3", 5", 7" ou 10"); sem escolha, a única ou a menor da lista
            $vins = $isTV && $p ? ($p['v'][$tab] ?? []) : [];
            $vin = (int) self::num($l['vin'] ?? 0);
            if ($isTV && !isset($vins[$vin])) {
                $vin = $vins ? (int) array_key_first($vins) : ($vin ?: 0);
            }
            $base = $man > 0 ? $man : ($p ? ($isTV ? ($vins[$vin] ?? null) : ($p['p'][$tab === 'NAC' ? 'NAC' : 'LOC'] ?? null)) : null);
            $valor = $base ? $base * $cot : null;
            $cob = self::txt($l['cob'] ?? '') ?: 'Avulsa';
            $desc = self::num($l['desc'] ?? 0);
            $total = $valor === null ? 0.0 : (self::bon($cob) ? 0.0 : $valor * (1 - $desc / 100));
            $mk = self::txt($l['mk'] ?? '');
            $pat[] = ['li' => $li, 'l' => $l, 'nome' => $p ? (string) $p['nome'] : 'Sigla não cadastrada', 'mes' => ($multi && $mk) ? Calendario::mes($mk)['short'] : '',
                'mk' => $mk, 'dias' => $p ? trim(($p['dias_exibicao'] ?? '') . ' ' . ($p['faixa_horaria'] ?? '')) : '', 'esq' => $esq, 'outras' => $outras, 'n' => $n, 'cot' => $cot,
                'valor' => $valor, 'total' => $total, 'bonif' => (self::bon($cob) && $valor) ? $valor : 0.0, 'semPreco' => $p && $valor === null,
                'cob' => $cob, 'desc' => $desc, 'programa_id' => $p ? (int) $p['id'] : null, 'sigla' => Catalogo::sigla($l['s']),
                'extra' => self::valores($l['fmt'] ?? ''), 'vin' => $isTV && $vin ? $vin : null, 'vins' => array_map(fn ($k) => (int) $k, array_keys($vins))];
        }

        // ------------------------------------------------------------ digital (RN-14, RN-19, RN-27 a RN-30)
        $dig = [];
        $minhas = []; // cotas que as linhas anteriores desta mesma PI já ocupam, por formato e dia
        foreach (($V && $V['bloco_digital'] ? $S['dig'] : []) as $li => $l) {
            if (self::txt($l['s'] ?? '') === '') {
                continue;
            }
            $d = $cat->formato($vid, $ano, $l['s'], 'digital');
            $man = self::num($l['man'] ?? 0);
            $unit = $man > 0 ? $man : ($d ? $d['preco'] : null);
            $entL = self::num($l['ent'] ?? 0);
            $mod = $d ? (string) $d['modelo'] : ($entL ? 'CPM' : 'Unidade');
            $qtd = self::num($l['qtd'] ?? 0) ?: 1.0;
            $ent = $entL ?: (($d && $d['modelo'] !== 'CPM') ? (float) ($d['entrega_estimada'] ?? 0) : 0.0);
            $a = Calendario::data(self::txt($l['ini'] ?? '') ?: $ini);
            $b = Calendario::data(self::txt($l['fim'] ?? '') ?: $fim);
            $dias = ($a && $b && $b >= $a) ? Calendario::diferenca($a, $b) + 1 : 0;
            $meses = 0.0;
            $mdet = [];
            if ($dias) {
                foreach (Calendario::mesesDoPeriodo(Calendario::iso($a), Calendario::iso($b)) as $M) {
                    $s = max($a, Calendario::data($M['start']));
                    $e = min($b, Calendario::data($M['end']));
                    $nd = Calendario::diferenca($s, $e) + 1;
                    $meses += $nd / $M['days'];
                    $mdet[] = "{$nd}/{$M['days']} {$M['short']}";
                }
            }
            $tabv = null;
            if ($unit !== null) {
                $tabv = match ($mod) {
                    'CPM' => $entL / 1000 * $unit,
                    'Mensal' => $unit * $qtd * $meses,
                    default => $unit * $qtd,
                };
            }
            $cob = self::txt($l['cob'] ?? '') ?: 'Pago';
            if ($cob === 'Incluso no pacote') {
                $tabv = 0.0;
            }
            $desc = self::num($l['desc'] ?? 0);
            $total = $tabv === null ? 0.0 : (($cob === 'Bonificado' || $cob === 'Incluso no pacote') ? 0.0 : $tabv * (1 - $desc / 100));
            // Estoque das cotas do formato (migrations 005 e 007): mensal = cotas ao mesmo tempo em cada dia;
            // unidade/diária/pacote = limite por dia ou por mês, com a quantidade espalhada pelos dias do período
            $est = null;
            if ($d && $mod !== 'CPM' && ($d['cotas_mes'] ?? null) !== null && $a && $b && $b >= $a) {
                $fid = (int) $d['id'];
                $cap = (int) $d['cotas_mes'];
                $iniIso = Calendario::iso($a);
                $fimIso = Calendario::iso($b);
                $diasLinha = \App\Services\EstoqueCotasService::dias($iniIso, $fimIso);
                $por = $mod === 'Mensal' ? 'simultaneas' : (($d['cotas_por'] ?? 'mes') === 'dia' ? 'dia' : 'mes');
                $pedeDia = $mod === 'Mensal' ? (float) ceil($qtd) : $qtd / count($diasLinha);
                $livreMin = (float) $cap;
                $cheios = [];
                if ($por !== 'mes') {
                    $occ = $this->ctx->estoque($fid, $iniIso, $fimIso);
                    foreach ($diasLinha as $dia) {
                        $usadas = ($occ[$dia] ?? 0) + ($minhas[$fid][$dia] ?? 0);
                        $livreMin = min($livreMin, max(0.0, $cap - $usadas));
                        if ($usadas + $pedeDia > $cap + 1e-6) {
                            $cheios[] = $dia;
                        }
                    }
                } else {
                    foreach (Calendario::mesesDoPeriodo($iniIso, $fimIso) as $M) {
                        $occ = $this->ctx->estoque($fid, $M['start'], $M['end']);
                        $usadas = array_sum($occ);
                        $pedeMes = 0.0;
                        foreach (\App\Services\EstoqueCotasService::dias($M['start'], $M['end']) as $dia) {
                            $usadas += $minhas[$fid][$dia] ?? 0;
                            $pedeMes += in_array($dia, $diasLinha, true) ? $pedeDia : 0;
                        }
                        $livreMin = min($livreMin, max(0.0, $cap - $usadas));
                        if ($usadas + $pedeMes > $cap + 1e-6) {
                            $cheios[] = $M['short'];
                        }
                    }
                }
                foreach ($diasLinha as $dia) {
                    $minhas[$fid][$dia] = ($minhas[$fid][$dia] ?? 0) + $pedeDia;
                }
                $est = ['cap' => $cap, 'por' => $por, 'livres' => (int) floor($livreMin + 1e-6), 'excede' => (bool) $cheios,
                    'cheios' => !$cheios ? '' : ($por === 'mes' ? implode(', ', $cheios) : \App\Services\EstoqueCotasService::faixas($cheios))];
            }
            $dig[] = ['li' => $li, 'l' => $l, 'nome' => $d ? (string) $d['nome'] : 'Sigla não cadastrada', 'mes' => '', 'mod' => $mod, 'estoque' => $est, 'unit' => $unit, 'qtd' => $qtd, 'ent' => $ent,
                'dias' => $dias, 'meses' => $meses, 'mdet' => $mdet, 'ini' => $a ? Calendario::iso($a) : '', 'fim' => $b ? Calendario::iso($b) : '',
                'tab' => $tabv ?: 0.0, 'total' => $total, 'bonif' => $cob === 'Bonificado' ? ($tabv ?: 0.0) : 0.0, 'semPreco' => $d && $unit === null,
                'cpmSemEnt' => $mod === 'CPM' && !($entL > 0), 'cob' => $cob, 'desc' => $desc, 'formato_id' => $d ? (int) $d['id'] : null, 'sigla' => Catalogo::sigla($l['s']),
                'formato' => $d ? ['dispositivo' => $d['dispositivo'], 'local' => $d['local_pagina'], 'visibilidade' => $d['visibilidade_pct'], 'entrega' => $d['entrega_estimada'], 'modelo' => $d['modelo']] : null,
                'segs' => self::segmentacao($l), 'entdet' => self::entregaDeterminada($l, $d, $mod)];
        }

        // ------------------------------------------------------------ publicidade legal (RN-31, somente Imirante)
        $avi = [];
        foreach (($V && $V['bloco_publicidade_legal'] ? $S['avi'] : []) as $li => $l) {
            if (self::txt($l['s'] ?? '') === '' && self::txt($l['mat'] ?? '') === '') {
                continue;
            }
            $d = $cat->formato($vid, $ano, $l['s'] ?? '', 'publicidade_legal');
            $man = self::num($l['man'] ?? 0);
            $unit = $man > 0 ? $man : ($d ? $d['preco'] : null);
            $cmcol = self::num($l['col'] ?? 0) * self::num($l['cm'] ?? 0);
            $pub = (int) self::num($l['pub'] ?? 0) ?: 1;
            $tabv = $unit !== null ? $cmcol * $pub * $unit : 0.0;
            $desc = self::num($l['desc'] ?? 0);
            $temSigla = self::txt($l['s'] ?? '') !== '';
            $avi[] = ['li' => $li, 'l' => $l, 'nome' => $d ? str_replace('Publicidade legal: ', '', (string) $d['nome']) : ($temSigla ? 'Sigla não cadastrada' : ''),
                'semSigla' => !$temSigla, 'mes' => '', 'unit' => $unit, 'cmcol' => $cmcol, 'pub' => $pub, 'tab' => $tabv, 'total' => $tabv * (1 - $desc / 100),
                'semPreco' => $d && $unit === null, 'desc' => $desc, 'formato_id' => $d ? (int) $d['id'] : null, 'sigla' => Catalogo::sigla($l['s'] ?? '')];
        }

        // ------------------------------------------------------------ projetos especiais (RN-32 a RN-37)
        $pq = [];
        foreach ($S['prj'] as $l) {
            $pidp = (int) self::num($l['id'] ?? 0);
            $cid = (int) self::num($l['cota'] ?? 0);
            if ($pidp && $cid) {
                $pq[$cid] = ($pq[$cid] ?? 0) + max(1, (int) self::num($l['q'] ?? 0));
            }
        }
        $prj = [];
        foreach ($S['prj'] as $li => $l) {
            $pidp = (int) self::num($l['id'] ?? 0);
            if (!$pidp) {
                continue;
            }
            $P = $this->ctx->projetos[$pidp] ?? null;
            $c = null;
            foreach (($P['cotas'] ?? []) as $cc) {
                if ((int) $cc['id'] === (int) self::num($l['cota'] ?? 0)) {
                    $c = $cc;
                }
            }
            $q = max(1, (int) self::num($l['q'] ?? 0));
            $unit = $c ? (float) $c['valor'] : null;
            $tabv = $unit !== null ? $unit * $q : 0.0;
            $cob = self::txt($l['cob'] ?? '') ?: 'Pago';
            $bonus = $cob === 'Bonificado';
            $desc = self::num($l['desc'] ?? 0);
            $vend = ($P && $c) ? $this->ctx->ocupadas((int) $c['id']) : 0;
            $disp = $c ? max(0, (int) $c['quantidade_total'] - $vend) : 0;
            $veics = $P ? array_map('intval', $P['veiculos'] ?? []) : [];
            $prj[] = ['li' => $li, 'l' => $l, 'projeto_id' => $pidp, 'cota_id' => $c ? (int) $c['id'] : null, 'codigo' => $P['codigo'] ?? '', 'nome' => $P ? (string) $P['nome'] : 'Projeto não cadastrado',
                'cota' => $c ? (string) $c['nome'] : '', 'q' => $q, 'unit' => $unit, 'tab' => $tabv, 'total' => $bonus ? 0.0 : $tabv * (1 - $desc / 100), 'bonif' => $bonus ? $tabv : 0.0,
                'vend' => $vend, 'disp' => $disp, 'ate' => $P['data_limite_venda'] ?? null, 'veiculos' => $veics, 'cob' => $cob, 'desc' => $desc,
                'venc' => $P && $P['data_limite_venda'] && $this->ctx->hoje() > $P['data_limite_venda'],
                'excede' => $c && ($pq[(int) $c['id']] ?? 0) > $disp,
                'outroVeic' => $P && $vid && !in_array($vid, $veics, true),
                'semCota' => !$c];
        }

        // ------------------------------------------------------------ totais (RN-40, RN-42)
        $sum = fn (array $a, string $k) => array_reduce($a, fn ($x, $y) => $x + (float) ($y[$k] ?? 0), 0.0);
        $prod = self::num($f['producao'] ?? 0);
        $T = [];
        $T['insBruto'] = $sum($ins, 'bruto');
        $T['insTotal'] = $sum($ins, 'total');
        $T['nIns'] = (int) ($sum($ins, 'n') + $sum($pat, 'n'));
        $T['patTab'] = $sum($pat, 'valor');
        $T['patTotal'] = $sum($pat, 'total');
        $T['digTab'] = $sum($dig, 'tab');
        $T['digTotal'] = $sum($dig, 'total');
        $T['aviTab'] = $sum($avi, 'tab');
        $T['aviTotal'] = $sum($avi, 'total');
        $T['prjTab'] = $sum($prj, 'tab');
        $T['prjTotal'] = $sum($prj, 'total');
        $T['producao'] = $prod;
        $T['tab'] = $T['insBruto'] + $T['patTab'] + $T['digTab'] + $T['aviTab'] + $T['prjTab'] + $prod;
        $midiaNeg = $T['insTotal'] + $T['patTotal'] + $T['digTotal'] + $T['aviTotal'] + $T['prjTotal'];
        $T['neg'] = $midiaNeg + $prod;
        $T['bonif'] = $sum($ins, 'bonif') + $sum($pat, 'bonif') + $sum($dig, 'bonif') + $sum($prj, 'bonif');
        $T['desc'] = $T['tab'] - $T['neg'];
        $T['descPct'] = $T['tab'] > 0 ? $T['desc'] / $T['tab'] : 0.0;
        // Multiplicidade: cada linha soma quantidade × percentual sobre a mídia negociada (já com desconto, sem produção).
        // Fica fora do desconto (não muda valor de tabela nem desconto %) e entra no negociado, na comissão e no líquido.
        $mult = [];
        foreach ($S['mult'] as $li => $l) {
            $q = self::num($l['q'] ?? 0);
            $pctM = self::num($l['pct'] ?? 0);
            if ($q <= 0 && $pctM <= 0) {
                continue;
            }
            $mult[] = ['li' => $li, 'q' => $q, 'pct' => $pctM, 'pctTotal' => $q * $pctM, 'valor' => $midiaNeg * $q * $pctM / 100];
        }
        $T['multBase'] = $midiaNeg;
        $T['multPct'] = $sum($mult, 'pctTotal');
        $T['mult'] = $sum($mult, 'valor');
        $T['neg'] += $T['mult'];
        $T['comPct'] = ($f['venda'] ?? '') === 'Agência' ? self::num($f['ag_com'] ?? 0) / 100 : 0.0;
        $T['com'] = $T['neg'] * $T['comPct'];
        $T['liq'] = $T['neg'] - $T['com'];
        $T['imp'] = (int) $sum($ins, 'imp');
        $T['grp'] = $sum($ins, 'grp');
        $T['cpm'] = $T['imp'] > 0 ? $T['insTotal'] / $T['imp'] * 1000 : 0.0;
        $parcs = array_values(array_filter($S['parc'], fn ($p) => self::txt($p['venc'] ?? '') !== '' || self::num($p['val'] ?? 0)));
        $T['parcSum'] = array_reduce($parcs, fn ($a, $p) => $a + self::num($p['val'] ?? 0), 0.0);
        // TV: uma PI por mês (RN-17) e, quando a campanha tem mídia avulsa e patrocínio, uma PI para cada um (RPs separadas no Siscom)
        $partes = $isTV && !$poupContr ? self::partesTv($months, $lines, $pat) : [];
        $splitTV = count($partes) > 1;

        // ------------------------------------------------------------ poupança de mídia (migration 006)
        $poupMensal = self::r2(self::num($f['poup_mensal'] ?? 0));
        $poupMeses = count($months);
        if ($poupContr) {
            // contratação: valor mensal × meses do período, sem tabela, desconto nem produção
            $T['producao'] = 0.0;
            $T['tab'] = $T['neg'] = $poupMensal * $poupMeses;
            $T['bonif'] = $T['desc'] = $T['descPct'] = 0.0;
            $T['com'] = $T['neg'] * $T['comPct'];
            $T['liq'] = $T['neg'] - $T['com'];
        }
        $poupDoc = DocumentoValidator::verificar(self::txt($f['cli_cnpj'] ?? ''));
        $poupDoc = !$poupDoc['vazio'] && !empty($poupDoc['ok']) ? (string) $poupDoc['chave'] : '';
        $poupAno = \App\Services\PoupancaService::anoDaPi($f);
        $poupSaldo = ($poupDoc !== '' && $this->ctx->poupanca) ? ($this->ctx->poupanca)($poupDoc, $poupAno) : null;
        $poupConsumo = !$poupContr && $poupModo !== \App\Services\PoupancaService::FORA && $poupSaldo && $poupSaldo['tem'];
        $poupBlock = $poupConsumo && $T['neg'] > $poupSaldo['saldo'] + 0.005;
        $T['qtdLinhas'] = count($ins) + count($pat) + count($dig) + count($avi) + count($prj);

        // ------------------------------------------------------------ conferência automática (RN-45, seção 8 das regras)
        $C = [];
        // $posterior: item que pode ser completado depois (briefing, aceite). Aparece para o executivo e para a Conferência,
        // mas não segura a PI como Rascunho; é exigido mais adiante (PiWorkflow::exigirPosteriores).
        $ck = function (string $code, string $txt, string $st, string $fix, string $go, bool $posterior = false) use (&$C) {
            $C[] = ['code' => $code, 'txt' => $txt, 'st' => $st, 'fix' => $fix, 'go' => $go, 'posterior' => $posterior];
        };
        $blank = fn (string $k) => self::txt($f[$k] ?? '') === '';
        $tabCodes = $V ? array_map(fn ($t) => $t['codigo'], $cat->tabelas($vid, $ano)) : [];
        $ck('D14', $poupContr ? 'Veículo (empresa que emite a PI de poupança)' : 'Veículo e tabela/praça escolhidos', !$V ? 'FALTA' : ($poupContr ? 'OK' : ($tab === '' ? 'FALTA' : (in_array($tab, $tabCodes, true) ? 'OK' : 'ERRO'))), 'Escolha o veículo e a tabela.', 's1');
        $tipo = self::txt($f['tipo'] ?? '');
        $ck('D14', 'Tipo de PI, emissão e PI de origem (renovação, alteração, cancelamento ou cancela/substitui)',
            ($blank('tipo') || $blank('emissao')) ? 'FALTA' : ((preg_match('/Renova|Altera|substitui|Cancelamento/u', $tipo) && $blank('origem')) ? 'FALTA' : 'OK'),
            'Renovação, alteração e cancela/substitui são PIs novas, com o nº da PI de origem.', 's1');
        $ck('D15', 'Executivo, código do executivo e gestor', ($blank('exec') || $blank('mat') || $blank('gestor')) ? 'FALTA' : 'OK', 'Complete o cadastro do executivo (código do executivo e gestor) com o administrador.', 's2');
        $ck('D01', 'Cliente completo (razão social, CNPJ/CPF, endereço, cidade, UF, contato, telefone, e-mail)',
            array_filter(['cli_razao', 'cli_cnpj', 'cli_end', 'cli_cid', 'cli_uf', 'cli_contato', 'cli_tel', 'cli_email'], $blank) ? 'FALTA' : 'OK', 'Preencha os campos com * do cliente.', 's3');
        $dc = DocumentoValidator::verificar(self::txt($f['cli_cnpj'] ?? ''));
        if (!$dc['vazio']) {
            $ck('D01', ($dc['tipo'] ?? 'CNPJ/CPF') . ' do cliente válido', $dc['ok'] ? 'OK' : 'ERRO', 'Dígitos verificadores não conferem: confira o número (CNPJ com 14 caracteres ou CPF com 11 dígitos).', 's3');
        }
        $agencia = ($f['venda'] ?? '') === 'Agência';
        if ($agencia && !$blank('ag_cnpj')) {
            $ck('D08', 'CNPJ da agência válido', DocumentoValidator::cnpjValido(self::txt($f['ag_cnpj'])) ? 'OK' : 'ERRO', 'Dígitos verificadores do CNPJ da agência não conferem.', 's3');
        }
        if ($agencia && !$blank('ag_val') && !$blank('emissao') && self::txt($f['ag_val']) < self::txt($f['emissao'])) {
            $ck('D08', 'Carta de credenciamento da agência no prazo', 'ERRO', 'A carta de credenciamento da agência venceu antes da emissão: peça a carta atualizada.', 's3'); // RN-80
        }
        $ck('D08', 'Agência e comissão (venda por agência)', $blank('venda') ? 'FALTA' : (($agencia && ($blank('ag_nome') || $blank('ag_cnpj') || $blank('ag_carta') || !(self::num($f['ag_com'] ?? 0) > 0))) ? 'FALTA' : 'OK'),
            'Informe nome, CNPJ, comissão e carta de credenciamento da agência.', 's3');
        $di = Calendario::data($ini);
        $dfim = Calendario::data($fim);
        $ck('D02', 'Período da campanha (início ≤ fim)', (!$di || !$dfim) ? 'FALTA' : ($dfim < $di ? 'ERRO' : 'OK'), 'Informe início e fim; o fim não pode ser antes do início.', 's4');
        if ($poupContr) {
            // Poupança de mídia: sem mídia e sem produto; o valor sai do valor mensal × meses
            $ck('—', 'Praça de cobrança', $blank('pcob') ? 'FALTA' : 'OK', 'Complete o bloco Campanha.', 's4');
            $ck('PM', 'Poupança de mídia: valor mensal informado', $poupMensal > 0 ? 'OK' : 'FALTA', 'Informe quanto o cliente deposita por mês.', 's1');
            $ck('PM', 'Poupança de mídia dentro de um ano (a poupança fecha no ano)', (!$di || !$dfim) ? 'FALTA' : ($di->format('Y') === $dfim->format('Y') ? 'OK' : 'ERRO'),
                'O período da poupança começa e termina no mesmo ano. Para o ano seguinte, faça outra PI de poupança.', 's4');
        } else {
            $ck('—', 'Título, produto e praça de cobrança', ($blank('titulo') || $blank('produto') || $blank('pcob')) ? 'FALTA' : 'OK', 'Complete o bloco Campanha.', 's4');
            $ck('—', 'Mídia preenchida', (count($ins) + count($pat) + count($dig) + count($avi) + count($prj)) ? 'OK' : 'FALTA', 'Inclua ao menos uma linha de mídia.', 's5');
        }
        if ($poupConsumo) {
            $ck('PM', 'Saldo da poupança de mídia ' . $poupAno . ' cobre esta PI', $poupBlock ? 'ERRO' : 'OK',
                'Saldo disponível R$ ' . number_format(max(0, $poupSaldo['saldo']), 2, ',', '.') . ($poupSaldo['a_aprovar'] > 0 ? ' (mais R$ ' . number_format($poupSaldo['a_aprovar'], 2, ',', '.') . ' de contratação ainda na Conferência)' : '')
                . '. Reduza a PI ou marque "Venda fora da poupança" (cobrança à parte).', 's1');
        }
        $semSigla = array_filter([...$ins, ...$pat, ...$dig, ...$avi], fn ($x) => $x['nome'] === 'Sigla não cadastrada' || !empty($x['semSigla']));
        $ck('D11', 'Siglas cadastradas', $semSigla ? 'ERRO' : 'OK', 'Escolha a sigla na lista (programa, formato ou tipo de publicação).', 's5');
        $ck('D12', 'Duração em todas as linhas de inserção', array_filter($lines, fn ($x) => self::txt($x['l']['s'] ?? '') !== '' && !self::num($x['l']['dur'] ?? 0)) ? 'FALTA' : 'OK', 'Escolha a duração.', 's5');
        $ck('D03', 'Grade preenchida em todas as linhas de inserção', array_filter($lines, fn ($x) => self::txt($x['l']['s'] ?? '') !== '' && !$x['n']) ? 'FALTA' : 'OK', 'Informe a quantidade por dia na grade.', 's5');
        $ck('D02', 'Inserções só em dias dentro do período da campanha', array_filter($lines, fn ($x) => $x['out']) ? 'ERRO' : 'OK', 'Há inserções fora do período (início a fim): ajuste as datas ou a grade.', 's5');
        $ck('D03', 'Inserções só nos dias em que o programa vai ao ar', array_filter($lines, fn ($x) => $x['noAir']) ? 'ERRO' : 'OK', 'Há inserções em dias sem exibição do programa.', 's5');
        $ck('D05', 'Preço encontrado para todas as linhas', array_filter([...$lines, ...$pat, ...$dig, ...$avi], fn ($x) => !empty($x['semPreco'])) ? 'FALTA' : 'OK',
            'Sem preço na tabela (ou "sob consulta"): informe o preço manual aprovado pelo gestor.', 's5');
        $ck('D05', 'Impressões informadas nos formatos vendidos por CPM', array_filter($dig, fn ($x) => $x['cpmSemEnt']) ? 'FALTA' : 'OK', 'Formato CPM: informe a entrega em impressões.', 's5');
        $ck('—', 'Multiplicidade com quantidade e percentual', array_filter($mult, fn ($x) => !($x['q'] > 0) || !($x['pct'] > 0)) ? 'FALTA' : 'OK',
            'Cada multiplicidade precisa de quantidade e percentual (ex.: 2 × 40%).', 's7');
        $ck('D05', 'Publicidade legal com colunas e altura (cm)', array_filter($avi, fn ($x) => self::txt($x['l']['s'] ?? '') !== '' && !$x['cmcol']) ? 'FALTA' : 'OK', 'Informe colunas × cm do material.', 's5');
        if ($multi && $pat) {
            $ck('—', 'Patrocínio com o mês de cada linha', array_filter($pat, fn ($x) => $x['mk'] === '') ? 'FALTA' : 'OK', 'Período em mais de um mês: escolha o mês de cada linha de patrocínio.', 's5');
        }
        $ck('D02', 'Período válido nos formatos digitais mensais', array_filter($dig, fn ($x) => $x['mod'] === 'Mensal' && !$x['dias']) ? 'FALTA' : 'OK', 'Informe início e fim (da campanha ou da linha).', 's5');
        if ($prj) {
            $ck('P01', 'Projeto especial: cota escolhida', array_filter($prj, fn ($x) => $x['semCota']) ? 'FALTA' : 'OK', 'Escolha o projeto e a cota na lista.', 's5');
            $ck('P02', 'Projeto especial dentro do prazo de venda', array_filter($prj, fn ($x) => $x['venc']) ? 'ERRO' : 'OK', 'Prazo de venda do projeto encerrado: a cota não pode mais ser vendida.', 's5');
            $ck('P03', 'Cotas disponíveis no projeto', array_filter($prj, fn ($x) => $x['excede']) ? 'ERRO' : 'OK', 'Quantidade maior que as cotas ainda disponíveis.', 's5');
            $ck('P04', 'Projeto válido para a empresa desta PI', array_filter($prj, fn ($x) => $x['outroVeic']) ? 'ERRO' : 'OK', 'Esse projeto não vale para esta empresa: veja em Projetos onde ele pode ser vendido.', 's5');
        }
        $semEstoque = array_values(array_filter($dig, fn ($x) => !empty($x['estoque']['excede'])));
        if (array_filter($dig, fn ($x) => $x['estoque'] !== null)) {
            $ck('P05', 'Cotas livres nos formatos digitais no período', $semEstoque ? 'ERRO' : 'OK',
                $semEstoque ? 'Sem cota livre: ' . implode('; ', array_map(fn ($x) => "{$x['sigla']} em {$x['estoque']['cheios']} (" . match ($x['estoque']['por']) {
                    'dia' => "limite de {$x['estoque']['cap']} por dia", 'mes' => "limite de {$x['estoque']['cap']} por mês", default => "{$x['estoque']['cap']} cota(s) no total" } . ')', $semEstoque))
                    . '. Escolha dias livres ou diminua a quantidade.' : 'Cotas do formato disponíveis no período.', 's5');
        }
        $projBlock = (bool) array_filter($prj, fn ($x) => $x['venc'] || $x['excede'] || $x['outroVeic']) || (bool) $semEstoque;

        // RN-41: bonificação, preço manual ou desconto acima do livre (DESCONTO_LIVRE_PCT, por linha) exigem aprovação do gestor
        $manuais = [];
        foreach (['ins' => $S['ins'], 'pat' => $S['pat'], 'dig' => $S['dig'], 'avi' => $S['avi']] as $b => $ls) {
            foreach ($ls as $i => $l) {
                if (self::num($l['man'] ?? 0) > 0) {
                    $manuais[] = ['bloco' => $b, 'linha' => $i, 'sigla' => Catalogo::sigla($l['s'] ?? ''), 'preco' => self::r2(self::num($l['man']))];
                }
            }
        }
        $descLinhas = array_map(fn ($x) => (float) $x['desc'], [...$ins, ...$pat, ...$dig, ...$avi, ...$prj]);
        $T['descMaxPct'] = $descLinhas ? max($descLinhas) : 0.0;
        $needGs = $T['descMaxPct'] > self::DESCONTO_LIVRE_PCT + 1e-9 || $T['bonif'] > 0.005 || (bool) $manuais;
        $aprov = null;
        if ($needGs && $this->ctx->aprovacao) {
            $aprov = ($this->ctx->aprovacao)($T, $manuais);
            $st = $aprov['ok'] ? 'OK' : 'FALTA';
            $fix = $aprov['situacao'] === 'pendente' ? 'Aprovação solicitada: aguarde o gestor aprovar.' : ($aprov['situacao'] === 'recusada' ? 'O gestor recusou a aprovação: revise os valores ou peça de novo.' : 'Peça a aprovação do gestor (botão "Solicitar aprovação").');
        } else {
            $st = !$needGs ? 'OK' : (($blank('gs_nome') || $blank('gs_data')) ? 'FALTA' : 'OK');
            $fix = 'Registre a aprovação do gestor.';
        }
        $ck('D06', 'Desconto, bonificação ou preço manual aprovados pelo gestor', $st, $fix, 's6');
        $ck('D07', $poupConsumo ? 'Pagamento: abatido da poupança de mídia' : ($splitTV && $multi ? 'Forma de pagamento (uma parcela por PI mensal)' : 'Pagamento: forma e parcelas fechando com o líquido'),
            $poupConsumo ? 'OK' : ($blank('forma') ? 'FALTA' : ($splitTV && $multi ? 'OK' : (!$parcs ? 'FALTA' : ((abs($T['parcSum'] - self::r2($T['liq'])) < 0.01 && !array_filter($parcs, fn ($p) => self::txt($p['venc'] ?? '') === '')) ? 'OK' : 'ERRO')))),
            'A soma das parcelas precisa ser igual ao valor líquido a faturar, e toda parcela precisa de vencimento.', 's6');
        $ent = array_values(array_filter($S['ent'], fn ($e) => self::txt($e['tipo'] ?? '') !== ''));
        $ck('D09', 'Entregas especiais com área e nº do briefing', array_filter($ent, fn ($e) => self::txt($e['area'] ?? '') === '' || self::txt($e['brief'] ?? '') === '') ? 'FALTA' : 'OK', 'Abra o briefing no Marketing e informe a área responsável (pode ser completado depois: anexe o briefing na ficha da PI).', 's6', true);
        $ck('D13', 'Promoção/sorteio com aval do jurídico', array_filter($ent, fn ($e) => preg_match('/sorteio/i', (string) $e['tipo']) && ($e['jur'] ?? '') !== 'Aprovado') ? 'FALTA' : 'OK', 'Sorteio só com aval do jurídico (Lei 5.768/1971).', 's6');
        $ck('D10', 'Aceite do cliente (nome e data)', ($blank('ac_nome') || $blank('ac_data')) ? 'FALTA' : 'OK', 'Informe quem aceitou e quando, ou anexe o aceite na ficha da PI (pode ser completado depois).', 's6', true);

        // Só as obrigatórias seguram a PI como Rascunho; as posteriores ficam visíveis, mas não contam.
        $pend = count(array_filter($C, fn ($c) => $c['st'] !== 'OK' && !$c['posterior']));
        // Peças digitais a pedir ao cliente (G1/Imirante): enviadas depois, na ficha da PI, com o tamanho conferido (D12).
        $pecas = array_map(fn ($p) => ['sigla' => $p['sigla'], 'nome' => $p['nome'], 'qtd' => (int) $p['quantidade'], 'obs' => (string) ($p['observacao'] ?? ''),
            'esp' => \App\Services\PecaService::especificacao($p)], $cat->pecas(array_column([...$dig, ...$avi], 'formato_id')));
        return [
            'pecas' => $pecas,
            'V' => $V ? self::resumoVeiculo($V) : null, 'isTV' => $isTV, 'tab' => $tab, 'ano' => $ano, 'months' => $months, 'multi' => $multi, 'splitTV' => $splitTV, 'partes' => $partes,
            'ins' => $ins, 'lines' => $lines, 'pat' => $pat, 'dig' => $dig, 'avi' => $avi, 'prj' => $prj, 'mult' => $mult, 'projBlock' => $projBlock,
            'poup' => ['modo' => $poupContr ? 'contratacao' : ($poupConsumo ? 'consumo' : null), 'escolha' => $poupModo, 'ano' => $poupAno, 'mensal' => $poupMensal, 'meses' => $poupMeses,
                'saldo' => $poupSaldo], 'poupBlock' => $poupBlock,
            'T' => $T, 'C' => $C, 'pend' => $pend, 'parcs' => $parcs, 'ent' => $ent, 'needGs' => $needGs, 'manuais' => $manuais, 'aprovacao' => $aprov,
        ];
    }

    /**
     * PIs que a campanha de TV gera, na ordem: uma por mês e, se houver inserções avulsas E patrocínio, uma de cada por mês.
     * A chave identifica o número da PI em f.nums: "2026-12" (única ou mídia avulsa) e "2026-12|P" (patrocínio separado).
     * @param list<array<string,mixed>> $months @param list<array<string,mixed>> $lines @param list<array<string,mixed>> $pat
     * @return list<array{key:string,mes:string,short:string,y:int,tipo:?string}>
     */
    private static function partesTv(array $months, array $lines, array $pat): array
    {
        $misto = $lines && $pat;
        $semGrade = array_sum(array_column($lines, 'n')) === 0;
        $out = [];
        foreach ($months as $k => $M) {
            $tipos = [null];
            if ($misto) {
                $temPat = (bool) array_filter($pat, fn ($x) => $x['mk'] === $M['key'] || ($k === 0 && $x['mk'] === ''));
                $temIns = (bool) array_filter($lines, fn ($x) => ($x['per'][$M['key']] ?? 0) > 0) || ($k === 0 && $semGrade);
                $tipos = array_merge($temIns || !$temPat ? ['ins'] : [], $temPat ? ['pat'] : []);
            }
            foreach ($tipos as $t) {
                $out[] = ['key' => $M['key'] . ($t === 'pat' ? '|P' : ''), 'mes' => $M['key'], 'short' => $M['short'], 'y' => (int) $M['y'], 'tipo' => $t];
            }
        }
        return $out;
    }

    /**
     * Garante a estrutura do estado (listas presentes, grade por mês).
     * @param array<string,mixed> $S
     * @return array<string,mixed>
     */
    public static function normalizar(array $S): array
    {
        $S['f'] = is_array($S['f'] ?? null) ? $S['f'] : [];
        foreach (['ins', 'pat', 'dig', 'avi', 'prj', 'ent', 'parc', 'mult'] as $k) {
            $S[$k] = is_array($S[$k] ?? null) ? array_values(array_filter($S[$k], 'is_array')) : [];
        }
        foreach ($S['ins'] as &$l) {
            $l['gm'] = is_array($l['gm'] ?? null) ? $l['gm'] : [];
            foreach ($l['gm'] as $mk => $g) {
                if (!is_array($g) || !preg_match('/^\d{4}-\d{2}$/', (string) $mk)) {
                    unset($l['gm'][$mk]);
                }
            }
        }
        unset($l);
        return $S;
    }

    /** @param array<string,mixed> $p @return array<string,mixed> */
    private static function resumoPrograma(array $p): array
    {
        return ['id' => (int) $p['id'], 'sigla' => $p['sigla'], 'nome' => $p['nome'], 'dias_exibicao' => $p['dias_exibicao'], 'faixa' => $p['faixa_horaria'], 'dias' => $p['dias']];
    }

    /** @param array<string,mixed> $V @return array<string,mixed> */
    private static function resumoVeiculo(array $V): array
    {
        unset($V['tabelas']);
        return $V;
    }

    /** RN-45/RN-51: há pendência? (conta também as não bloqueantes) */
    public static function temBloqueio(array $R): bool
    {
        return (bool) $R['projBlock'];
    }

    /**
     * RN-23: inserções em dias em que o programa não vai ao ar. A tela desabilita esses dias; o servidor
     * recusa gerar ou reservar se ainda vierem preenchidos (estado antigo, edição manual da requisição).
     * @param array<string,mixed> $R resultado de calcular()
     * @return string|null mensagem para o usuário, ou null quando está tudo certo
     */
    public static function erroDiasSemExibicao(array $R): ?string
    {
        $msgs = [];
        foreach ($R['lines'] ?? [] as $x) {
            if (!empty($x['noAir'])) {
                $p = $x['p'] ?? null;
                $nome = $p ? $p['sigla'] . ' (' . $p['nome'] . ($p['dias_exibicao'] ? ', ' . $p['dias_exibicao'] : '') . ')' : (string) ($x['nome'] ?? 'programa');
                $msgs[] = $nome . ': ' . implode(', ', $x['noAir']);
            }
        }
        return $msgs ? 'Há inserções em dias em que o programa não vai ao ar. Limpe esses dias na grade: ' . implode('; ', $msgs) . '.' : null;
    }
}
