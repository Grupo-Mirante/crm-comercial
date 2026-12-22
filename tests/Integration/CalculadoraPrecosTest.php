<?php

declare(strict_types=1);

namespace Tests\Integration;

use App\Core\Database;
use App\Services\Calculo\CalculadoraPi;
use App\Services\Calculo\Catalogo;
use App\Services\Calculo\ContextoCalculo;
use App\Services\Calculo\DivisaoMensalTv;
use App\Services\ParcelamentoService;
use Tests\TestCase;

/**
 * Cálculos de preço com os dados REAIS migrados do Gerador (tabelas 2026) e os exemplos numéricos do documento.
 * RN-12, RN-13, RN-17, RN-20, RN-24 a RN-31, RN-40, RN-42, RN-43.
 */
final class CalculadoraPrecosTest extends TestCase
{
    private function calc(array $S, ?ContextoCalculo $ctx = null): array
    {
        return (new CalculadoraPi($ctx ?? new ContextoCalculo(new Catalogo())))->calcular($S);
    }

    private function preco(string $prefixo, string $sigla, string $tab, string $tipo, ?int $dur = null): float
    {
        return (float) Database::value(
            'SELECT pm.valor FROM precos_midia pm JOIN programas p ON p.id = pm.programa_id JOIN tabelas_precos t ON t.id = pm.tabela_preco_id JOIN veiculos v ON v.id = p.veiculo_id
              WHERE v.prefixo = ? AND p.sigla = ? AND t.codigo = ? AND pm.tipo = ? AND (pm.duracao_seg <=> ?)',
            [$prefixo, $sigla, $tab, $tipo, $dur]
        );
    }

    public function testRn12TvPrecoDo30VezesIndice(): void
    {
        self::assertSame(292.0, $this->preco('TV', 'HORA', 'MA1', 'base_30s'), 'HORA São Luís 30" = R$ 292 (lista de dezembro/2026)');
        $S = $this->estadoBase('TV');
        $S['ins'] = [
            ['s' => 'HORA — Hora Um', 'dur' => 30, 'gm' => ['2026-12' => ['1' => 1]]],
            ['s' => 'HORA', 'dur' => 45, 'gm' => ['2026-12' => ['2' => 1]]],
            ['s' => 'HORA', 'dur' => 5, 'gm' => ['2026-12' => ['3' => 1]]],
            ['s' => 'HORA', 'dur' => 15, 'gm' => ['2026-12' => ['4' => 2]]],
        ];
        $R = $this->calc($S);
        $u = array_map(fn ($x) => round($x['unit'], 4), $R['ins']);
        self::assertSame([292.0, 438.0, 109.5, 146.0], $u, '30"×1 · 45"×1,5 · 5"×0,375 · 15"×0,5 (índice do programa)');
        self::assertEqualsWithDelta(292 + 438 + 109.5 + 292, $R['T']['insBruto'], 0.001);
        self::assertSame(5, $R['T']['nIns']);
    }

    public function testTv15SegundosUsaIndiceProprioDoPrograma(): void
    {
        $base = $this->preco('TV', 'GESP', 'MA1', 'base_30s');
        self::assertGreaterThan(0, $base);
        $S = $this->estadoBase('TV');
        $S['ins'] = [['s' => 'GESP', 'dur' => 15, 'gm' => ['2026-12' => ['1' => 1]]]];
        $R = $this->calc($S);
        self::assertEqualsWithDelta($base * 0.75, $R['ins'][0]['unit'], 0.0001, 'GESP tem índice 0,75 no 15" (campo c do Gerador)');
    }

    public function testRn25TvGrpImpactosCpm(): void
    {
        $S = $this->estadoBase('TV');
        $S['ins'] = [['s' => 'HORA', 'dur' => 30, 'gm' => ['2026-12' => ['1' => 1, '2' => 1]]]];
        $R = $this->calc($S);
        self::assertSame(16753 * 2, $R['T']['imp']);
        self::assertEqualsWithDelta(1.61 * 2, $R['T']['grp'], 0.00001);
        self::assertEqualsWithDelta(584 / 33506 * 1000, $R['T']['cpm'], 0.0001);
    }

    public function testRn13RadioPorDuracaoEVerba(): void
    {
        $S = $this->estadoBase('FM');
        $S['ins'] = [['s' => 'ACOREC', 'dur' => 30, 'gm' => ['2026-12' => ['1' => 2, '2' => 1]]]];
        $R = $this->calc($S);
        self::assertSame(76.65, $R['ins'][0]['unit']);
        self::assertEqualsWithDelta(229.95, $R['T']['insBruto'], 0.0001);
        $S['f']['tab'] = 'NAC';
        self::assertSame(153.3, $this->calc($S)['ins'][0]['unit'], 'verba nacional');
        $S['ins'][0]['dur'] = 5;
        $R = $this->calc($S);
        self::assertNull($R['ins'][0]['unit'], 'duração sem preço na tabela');
        self::assertArrayHasKey('D05 Preço encontrado para todas as linhas', $this->pendencias($R['C']));
    }

    public function testRn18RadioUmaPiComLinhasPorMes(): void
    {
        $S = $this->estadoBase('FM', ['ini' => '2026-11-23', 'fim' => '2026-12-22']);
        $S['ins'] = [['s' => 'ACOREC', 'dur' => 30, 'gm' => ['2026-11' => ['23' => 1, '24' => 1], '2026-12' => ['1' => 1]]]];
        $R = $this->calc($S);
        self::assertFalse($R['splitTV']);
        self::assertCount(2, $R['ins'], 'uma linha por mês');
        self::assertSame(['2026-11', '2026-12'], array_map(fn ($x) => $x['M']['key'], $R['ins']));
        $partes = (new DivisaoMensalTv(new CalculadoraPi(new ContextoCalculo(new Catalogo()))))->dividir($S);
        self::assertCount(1, $partes, 'rádio sai em uma PI só');
    }

    public function testRn22eRn23DiasInvalidos(): void
    {
        $S = $this->estadoBase('TV', ['ini' => '2026-12-05', 'fim' => '2026-12-31']);
        // 01/12 fora do período; 06/12 é domingo e HORA vai ao ar SEG/SEX
        $S['ins'] = [['s' => 'HORA', 'dur' => 30, 'gm' => ['2026-12' => ['1' => 1, '6' => 1, '7' => 1]]]];
        $R = $this->calc($S);
        $p = $this->pendencias($R['C']);
        self::assertSame('ERRO', $p['D02 Inserções só em dias dentro do período da campanha']);
        self::assertSame('ERRO', $p['D03 Inserções só nos dias em que o programa vai ao ar']);
        self::assertSame(['dez/26 1'], $R['lines'][0]['out']);
        self::assertSame(['dez/26 6'], $R['lines'][0]['noAir']);
    }

    public function testRn24BonificadoEReaplicacaoValemZero(): void
    {
        $S = $this->estadoBase('FM');
        $S['ins'] = [
            ['s' => 'ACOREC', 'dur' => 30, 'cob' => 'Bonificado', 'gm' => ['2026-12' => ['1' => 2]]],
            ['s' => 'ACOREC', 'dur' => 30, 'cob' => 'Reaplicação', 'gm' => ['2026-12' => ['2' => 1]]],
            ['s' => 'ACOREC', 'dur' => 30, 'cob' => 'Permuta', 'desc' => 10, 'gm' => ['2026-12' => ['3' => 1]]],
        ];
        $R = $this->calc($S);
        self::assertEqualsWithDelta(76.65 * 3, $R['T']['bonif'], 0.0001);
        self::assertEqualsWithDelta(76.65 * 0.9, $R['T']['insTotal'], 0.0001);
        self::assertEqualsWithDelta(76.65 * 4, $R['T']['tab'], 0.0001, 'bonificado conta no valor de tabela');
        self::assertArrayHasKey('D06 Desconto, bonificação ou preço manual aprovados pelo gestor', $this->pendencias($R['C']));
    }

    public function testRn26PatrocinioEsquemaVezesCotas(): void
    {
        $S = $this->estadoBase('FM');
        $S['pat'] = [['s' => 'ACOREC', 'cot' => 2, 'out' => 3]];
        $R = $this->calc($S);
        $x = $R['pat'][0];
        self::assertSame([176, 0, 132, 0, 44, 0], $x['esq'], 'esquema [88,0,66,0,22,0] × 2 cotas');
        self::assertSame(176 + 132 + 44 + 3, $x['n']);
        self::assertEqualsWithDelta(6237 * 2, $x['valor'], 0.001);
        $S['f']['tab'] = 'NAC';
        self::assertEqualsWithDelta(12474 * 2, $this->calc($S)['pat'][0]['valor'], 0.001);
    }

    public function testPatrocinioTvCotaPorVinhetaEPraca(): void
    {
        self::assertSame(14537.0, $this->preco('TV', 'PAT.BPRA', 'MA1', 'cota_patrocinio', 5), 'Bom Dia Mirante São Luís, vinheta de 5" (lista de dezembro/2026)');
        $S = $this->estadoBase('TV');
        $S['pat'] = [
            ['s' => 'PAT.BPRA — Patrocínio Bom Dia Mirante', 'vin' => 5, 'cot' => 2],
            ['s' => 'PAT.BPRA'],
            ['s' => 'PAT.N20H', 'vin' => 3, 'desc' => 10],
        ];
        $R = $this->calc($S);
        [$a, $b, $c] = $R['pat'];
        self::assertSame(5, $a['vin']);
        self::assertSame([3, 5, 7], $a['vins']);
        self::assertEqualsWithDelta(14537 * 2, $a['valor'], 0.001, 'cota da vinheta × nº de cotas');
        self::assertSame(3, $b['vin'], 'sem vinheta escolhida: a menor da lista');
        self::assertEqualsWithDelta(9691, $b['valor'], 0.001);
        self::assertSame(10, $c['vin'], 'vinheta que não existe na praça: usa a da lista (VEA de 10")');
        self::assertEqualsWithDelta(120069 * 0.9, $c['total'], 0.001);
        self::assertSame(0, $a['n'], 'patrocínio de TV não tem esquema de inserções');
        self::assertEqualsWithDelta(14537 * 2 + 9691 + 120069, $R['T']['patTab'], 0.001);

        $S['f']['tab'] = 'IMP';
        self::assertEqualsWithDelta(3086 * 2, $this->calc($S)['pat'][0]['valor'], 0.001, 'mesma vinheta, preço de Imperatriz');
        $S['f']['tab'] = 'MAE';
        $R = $this->calc($S);
        self::assertNull($R['pat'][0]['valor']);
        self::assertTrue($R['pat'][0]['semPreco'], 'estado não tem lista de patrocínio: pede preço manual');
        self::assertSame('FALTA', $this->pendencias($R['C'])['D05 Preço encontrado para todas as linhas']);
    }

    public function testPatrocinioTvNaoMisturaComAGradeDeInsercoes(): void
    {
        $cat = new Catalogo();
        $tv = $this->veiculo('TV');
        self::assertSame('HORA', $cat->resolverSigla($tv, 2026, 'ins', 'Hora Um'));
        self::assertSame('PAT.BPRA', $cat->resolverSigla($tv, 2026, 'pat', 'Patrocínio Bom Dia Mirante · ABE + ENC'));
        self::assertSame('PAT.GRUD8', $cat->resolverSigla($tv, 2026, 'pat', 'globo rural (8 semanas)'));
        $S = $this->estadoBase('TV');
        $S['ins'] = [['s' => 'PAT.BPRA', 'dur' => 30, 'gm' => ['2026-12' => ['1' => 1]]]];
        self::assertSame('FALTA', $this->pendencias($this->calc($S)['C'])['D05 Preço encontrado para todas as linhas'], 'plano de patrocínio não tem preço de inserção');
    }

    public function testPatrocinioTvVaiNaPiDoMesDaLinha(): void
    {
        $S = $this->estadoBase('TV', ['ini' => '2026-11-23', 'fim' => '2026-12-22']);
        $S['ins'] = [['s' => 'HORA', 'dur' => 30, 'gm' => ['2026-11' => ['23' => 1], '2026-12' => ['1' => 1]]]];
        $S['pat'] = [['s' => 'PAT.PTV1', 'vin' => 7, 'mk' => '2026-12'], ['s' => 'PAT.RMIR', 'vin' => 3]];
        $calc = new CalculadoraPi(new ContextoCalculo(new Catalogo()));
        self::assertSame('FALTA', $this->pendencias($calc->calcular($S)['C'])['— Patrocínio com o mês de cada linha']);
        $partes = (new DivisaoMensalTv($calc))->dividir($S);
        self::assertCount(4, $partes, 'uma PI por mês para as inserções avulsas e outra para o patrocínio');
        self::assertSame(['PAT.RMIR'], array_column($partes[1]['pat'], 's'), 'linha sem mês vai na PI do primeiro mês');
        self::assertSame(['PAT.PTV1'], array_column($partes[3]['pat'], 's'));
        self::assertSame([[], []], [$partes[0]['pat'], $partes[1]['ins']], 'mídia avulsa e patrocínio nunca na mesma PI');
        self::assertSame([292.0, 1826.0, 292.0, 52884.0], array_map(fn ($p) => $p['parc'][0]['val'], $partes));
    }

    public function testRn27DigitalMensalProporcional(): void
    {
        $casos = [['2026-12-01', '2026-12-31', 4850.00], ['2026-12-01', '2026-12-15', 2346.77], ['2026-11-16', '2026-11-30', 2425.00], ['2026-11-23', '2026-12-22', 4735.27]];
        foreach ($casos as [$a, $b, $esperado]) {
            $S = $this->estadoBase('G1', ['ini' => $a, 'fim' => $b]);
            $S['dig'] = [['s' => 'G1PAT']];
            $R = $this->calc($S);
            self::assertSame($esperado, round($R['dig'][0]['tab'], 2), "G1PAT {$a} a {$b} (exemplo do documento)");
        }
    }

    public function testRn28Rn29Rn30DigitalDiariaCpmECobranca(): void
    {
        $S = $this->estadoBase('G1');
        $S['dig'] = [['s' => 'G1DUT', 'qtd' => 3], ['s' => 'G1BB', 'ent' => 100000], ['s' => 'G1RM'], ['s' => 'G1PAT', 'cob' => 'Incluso no pacote'], ['s' => 'G1DFS', 'cob' => 'Bonificado']];
        $R = $this->calc($S);
        self::assertSame(2070.0, $R['dig'][0]['tab'], '3 diárias × R$ 690');
        self::assertSame(2000.0, $R['dig'][1]['tab'], '100.000 impressões a R$ 20');
        self::assertTrue($R['dig'][2]['cpmSemEnt'], 'CPM sem impressões');
        self::assertSame('FALTA', $this->pendencias($R['C'])['D05 Impressões informadas nos formatos vendidos por CPM']);
        self::assertSame(0.0, $R['dig'][3]['tab'], 'Incluso no pacote: tabela zero');
        self::assertSame(636.0, $R['dig'][4]['bonif']);
        self::assertSame(0.0, $R['dig'][4]['total']);
    }

    public function testRn31PublicidadeLegalSomenteImirante(): void
    {
        $S = $this->estadoBase('IMI');
        $S['avi'] = [['s' => 'IBAL', 'mat' => 'Balanço 2026', 'col' => 2, 'cm' => 10, 'pub' => 1]];
        $R = $this->calc($S);
        self::assertSame(3380.0, $R['avi'][0]['tab'], 'Balanço, 2 col × 10 cm × 1 × R$ 169');
        $S2 = $this->estadoBase('G1');
        $S2['avi'] = [['s' => 'IBAL', 'col' => 2, 'cm' => 10]];
        self::assertSame([], $this->calc($S2)['avi'], 'G1 não tem bloco de publicidade legal');
        $S['dig'] = [['s' => 'IBAL']];
        self::assertSame('Sigla não cadastrada', $this->calc($S)['dig'][0]['nome'], 'publicidade legal não entra como formato digital');
    }

    public function testRn40Rn42TotaisComissaoELiquido(): void
    {
        $S = $this->estadoBase('FM', ['venda' => 'Agência', 'ag_nome' => 'Agência Teste', 'ag_cnpj' => '11.444.777/0001-61', 'ag_com' => '20', 'ag_carta' => 'CC-1', 'producao' => '100']);
        $S['ins'] = [['s' => 'ACOREC', 'dur' => 30, 'desc' => 10, 'gm' => ['2026-12' => ['1' => 10]]]];
        $R = $this->calc($S);
        $T = $R['T'];
        self::assertEqualsWithDelta(766.5 + 100, $T['tab'], 0.0001, 'tabela = linhas + produção');
        self::assertEqualsWithDelta(689.85 + 100, $T['neg'], 0.0001, 'negociado = linhas com desconto + produção');
        self::assertEqualsWithDelta(76.65, $T['desc'], 0.0001);
        self::assertEqualsWithDelta(789.85 * 0.2, $T['com'], 0.0001, 'comissão = negociado × %');
        self::assertEqualsWithDelta(789.85 * 0.8, $T['liq'], 0.0001, 'líquido = negociado − comissão');
    }

    public function testDescontoAte20PorCentoNaoPrecisaDeAprovacao(): void
    {
        $S = $this->estadoBase('FM');
        $S['ins'] = [['s' => 'ACOREC', 'dur' => 30, 'desc' => 20, 'gm' => ['2026-12' => ['1' => 10]]]];
        $S = $this->fecharParcela($S, 766.5 * 0.8);
        $R = $this->calc($S);
        self::assertFalse($R['needGs'], 'desconto de até 20% é livre em qualquer empresa');
        self::assertSame('OK', array_column($R['C'], 'st', 'code')['D06']);
        self::assertSame(0, $R['pend']);
        $S['ins'][0]['desc'] = 20.5;
        self::assertTrue($this->calc($S)['needGs'], 'acima de 20% continua exigindo aprovação');
        // a regra vale por linha: uma linha acima de 20% exige aprovação mesmo com a média abaixo
        $S['ins'] = [['s' => 'ACOREC', 'dur' => 30, 'desc' => 5, 'gm' => ['2026-12' => ['1' => 10]]], ['s' => 'ACOREC', 'dur' => 30, 'desc' => 30, 'gm' => ['2026-12' => ['2' => 1]]]];
        $R = $this->calc($S);
        self::assertLessThan(0.2, $R['T']['descPct']);
        self::assertTrue($R['needGs']);
        // bonificação continua exigindo aprovação, mesmo sem desconto
        $S['ins'] = [['s' => 'ACOREC', 'dur' => 30, 'cob' => 'Bonificado', 'gm' => ['2026-12' => ['1' => 1]]]];
        self::assertTrue($this->calc($S)['needGs']);
    }

    public function testMultiplicidadeSomaQuantidadeVezesPercentual(): void
    {
        $S = $this->estadoBase('FM', ['venda' => 'Agência', 'ag_nome' => 'Agência Teste', 'ag_cnpj' => '11.444.777/0001-61', 'ag_com' => '20', 'ag_carta' => 'CC-1', 'producao' => '100']);
        $S['ins'] = [['s' => 'ACOREC', 'dur' => 30, 'desc' => 10, 'gm' => ['2026-12' => ['1' => 10]]]];
        // sem multiplicidade: nada muda
        $R0 = $this->calc($S);
        self::assertSame([], $R0['mult']);
        self::assertEqualsWithDelta(0.0, $R0['T']['mult'], 0.0001);
        // 2 × 40% = 80% sobre a mídia já com desconto (689,85), sem a produção
        $S['mult'] = [['q' => '2', 'pct' => '40']];
        $T = $this->calc($S)['T'];
        self::assertEqualsWithDelta(689.85, $T['multBase'], 0.0001);
        self::assertEqualsWithDelta(80.0, $T['multPct'], 0.0001);
        self::assertEqualsWithDelta(689.85 * 0.8, $T['mult'], 0.0001);
        self::assertEqualsWithDelta(689.85 * 1.8 + 100, $T['neg'], 0.0001, 'negociado = mídia + multiplicidade + produção');
        self::assertEqualsWithDelta(76.65, $T['desc'], 0.0001, 'a multiplicidade não mexe no desconto');
        self::assertEqualsWithDelta($T['neg'] * 0.8, $T['liq'], 0.0001, 'comissão e líquido incluem a multiplicidade');
        // várias linhas, sem limite: 2 × 40% + 3 × 10% + 1 × 5% = 115%
        $S['mult'] = [['q' => 2, 'pct' => 40], ['q' => 3, 'pct' => 10], ['q' => 1, 'pct' => 5]];
        $R = $this->calc($S);
        self::assertCount(3, $R['mult']);
        self::assertEqualsWithDelta(115.0, $R['T']['multPct'], 0.0001);
        self::assertEqualsWithDelta(689.85 * 1.15, $R['T']['mult'], 0.0001);
        self::assertArrayNotHasKey('— Multiplicidade com quantidade e percentual', $this->pendencias($R['C']));
        // linha incompleta vira pendência
        $S['mult'] = [['q' => 2, 'pct' => '']];
        self::assertSame('FALTA', $this->pendencias($this->calc($S)['C'])['— Multiplicidade com quantidade e percentual']);
    }

    public function testRn43ParcelasCentavosNaUltima(): void
    {
        $p = ParcelamentoService::gerar(1000.00, 3, '2026-12-31');
        self::assertSame(['2026-12-31', '2027-01-31', '2027-02-28'], array_column($p, 'venc'), 'dia ajustado ao fim do mês');
        self::assertSame([333.33, 333.33, 333.34], array_column($p, 'val'));
        self::assertEqualsWithDelta(1000.0, array_sum(array_column($p, 'val')), 0.0001);
        self::assertCount(12, ParcelamentoService::gerar(100, 40, '2026-12-01'), 'no máximo 12 parcelas');
        $S = $this->estadoBase('FM');
        $S['ins'] = [['s' => 'ACOREC', 'dur' => 30, 'gm' => ['2026-12' => ['1' => 3]]]];
        $S['parc'] = [['venc' => '2027-01-10', 'val' => 100], ['venc' => '', 'val' => 129.95]];
        self::assertSame('ERRO', $this->pendencias($this->calc($S)['C'])['D07 Pagamento: forma e parcelas fechando com o líquido'], 'parcela sem vencimento');
        $S['parc'][1]['venc'] = '2027-02-10';
        self::assertArrayNotHasKey('D07 Pagamento: forma e parcelas fechando com o líquido', $this->pendencias($this->calc($S)['C']));
    }

    public function testRn17Rn20Rn38TvDivididaPorMes(): void
    {
        $S = $this->estadoBase('TV', ['ini' => '2026-11-23', 'fim' => '2026-12-22', 'producao' => '500']);
        $S['ins'] = [['s' => 'HORA', 'dur' => 30, 'gm' => ['2026-11' => ['23' => 1, '24' => 1], '2026-12' => ['1' => 2]]]];
        $calc = new CalculadoraPi(new ContextoCalculo(new Catalogo()));
        $R = $calc->calcular($S);
        self::assertTrue($R['splitTV']);
        $partes = (new DivisaoMensalTv($calc))->dividir($S);
        self::assertCount(2, $partes);
        self::assertSame(['2026-11-23', '2026-11-30'], [$partes[0]['f']['ini'], $partes[0]['f']['fim']], 'PI de 23 a 30/11');
        self::assertSame(['2026-12-01', '2026-12-22'], [$partes[1]['f']['ini'], $partes[1]['f']['fim']], 'PI de 01 a 22/12');
        self::assertSame('2026-12-31', $partes[0]['parc'][0]['venc'], 'PI de novembro vence em 31/12 (RN-20)');
        self::assertSame('2027-01-29', $partes[1]['parc'][0]['venc']);
        self::assertSame(584.0 + 500, $partes[0]['parc'][0]['val'], 'produção só na PI do 1º mês (ajuste A-01)');
        self::assertSame(584.0, $partes[1]['parc'][0]['val']);
        self::assertSame('1 de 2', $partes[0]['f']['parte']);
    }

    public function testConferenciaAutomaticaPiCompletaSemPendencias(): void
    {
        $S = $this->estadoBase('FM');
        $S['ins'] = [['s' => 'ACOREC', 'dur' => 30, 'gm' => ['2026-12' => ['1' => 1, '2' => 1]]]];
        $S = $this->fecharParcela($S, 153.30);
        $R = $this->calc($S);
        self::assertSame([], $this->pendencias($R['C']));
        self::assertSame(0, $R['pend']);
    }

    public function testConferenciaAutomaticaApontaPendenciasComCodigos(): void
    {
        $S = ['f' => ['veic' => $this->veiculo('FM'), 'tipo' => 'Renovação', 'emissao' => date('Y-m-d'), 'venda' => 'Agência', 'cli_cnpj' => '11.222.333/0001-80',
            'ag_nome' => 'Ag', 'ag_cnpj' => '11.444.777/0001-61', 'ag_com' => 10, 'ag_carta' => 'X', 'ag_val' => '2026-01-01', 'ini' => '2026-12-10', 'fim' => '2026-12-01'],
            'ins' => [['s' => 'NAOEXISTE', 'dur' => 30, 'gm' => []], ['s' => 'ACOREC', 'gm' => []]],
            'ent' => [['tipo' => 'Promoção / sorteio', 'jur' => 'Pendente']]];
        $p = $this->pendencias($this->calc($S)['C']);
        foreach (['D14 Veículo e tabela/praça escolhidos', 'D14 Tipo de PI, emissão e PI de origem (renovação, alteração, cancelamento ou cancela/substitui)', 'D15 Executivo, código do executivo e gestor',
                     'D01 CNPJ do cliente válido', 'D08 Carta de credenciamento da agência no prazo', 'D02 Período da campanha (início ≤ fim)', 'D11 Siglas cadastradas',
                     'D12 Duração em todas as linhas de inserção', 'D09 Entregas especiais com área e nº do briefing', 'D13 Promoção/sorteio com aval do jurídico',
                     'D10 Aceite do cliente (nome e data)', 'D07 Pagamento: forma e parcelas fechando com o líquido'] as $k) {
            self::assertArrayHasKey($k, $p, $k);
        }
        self::assertSame('ERRO', $p['D01 CNPJ do cliente válido'], 'RN-61');
        self::assertSame('ERRO', $p['D08 Carta de credenciamento da agência no prazo'], 'RN-80');
    }

    public function testRn15SatSemTabelaExigePrecoManualComAprovacao(): void
    {
        $S = $this->estadoBase('TV', ['tab' => 'SAT']);
        $S['ins'] = [['s' => 'HORA', 'dur' => 30, 'gm' => ['2026-12' => ['1' => 1]]]];
        $R = $this->calc($S);
        self::assertSame('FALTA', $this->pendencias($R['C'])['D05 Preço encontrado para todas as linhas']);
        $S['ins'][0]['man'] = 250;
        $R = $this->calc($S);
        self::assertSame(250.0, $R['ins'][0]['unit']);
        self::assertTrue($R['needGs'], 'preço manual exige aprovação (RN-15/RN-41)');
        self::assertSame([['bloco' => 'ins', 'linha' => 0, 'sigla' => 'HORA', 'preco' => 250.0]], $R['manuais']);
    }

    public function testRn11SiglaPorCodigoOuNome(): void
    {
        $cat = new Catalogo();
        $tv = $this->veiculo('TV');
        self::assertSame('HORA', $cat->resolverSigla($tv, 2026, 'ins', 'Hora Um'));
        self::assertSame('HORA', $cat->resolverSigla($tv, 2026, 'ins', 'hora — qualquer'));
        self::assertSame('BPRA', $cat->resolverSigla($tv, 2026, 'ins', 'bom dia mirante'), 'nome exato, sem acento e sem maiúsculas');
        self::assertSame('IBAL', $cat->resolverSigla($this->veiculo('IMI'), 2026, 'avi', 'Publicidade legal: Balanço'));
        self::assertSame('XYZ', $cat->resolverSigla($tv, 2026, 'ins', 'xyz'));
    }
}
