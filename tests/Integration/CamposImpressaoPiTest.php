<?php

declare(strict_types=1);

namespace Tests\Integration;

use App\Core\Database;
use App\Core\View;
use App\Services\Calculo\CalculadoraPi;
use App\Services\Calculo\Catalogo;
use App\Services\Calculo\ContextoCalculo;
use App\Services\Calculo\DivisaoMensalTv;
use App\Services\ExcelPiService;
use App\Services\PdfPiService;
use App\Services\PiService;
use PhpOffice\PhpSpreadsheet\IOFactory;
use Tests\TestCase;

/**
 * Ajustes pedidos pelo comercial em dezembro/2026: mídia X separada do patrocínio, posição no intervalo, formato programado,
 * segmentação do Globo DAI com várias opções, entrega determinada do G1 e impressão (mês/ano, total por dia, carimbo).
 */
final class CamposImpressaoPiTest extends TestCase
{
    private function calc(array $S): array
    {
        return (new CalculadoraPi(new ContextoCalculo(new Catalogo())))->calcular($S);
    }

    private function tvMista(): array
    {
        $S = $this->estadoBase('TV', ['rp' => 'RP-X', 'rp_pat' => 'RP-PAT']);
        $S['ins'] = [['s' => 'HORA', 'dur' => 30, 'fmt' => 'Vinheta', 'gm' => ['2026-12' => ['1' => 1, '2' => 2]]], ['s' => 'BPRA', 'dur' => 30, 'gm' => ['2026-12' => ['2' => 1]]]];
        $S['pat'] = [['s' => 'PAT.BPRA', 'vin' => 5, 'fmt' => "Abertura\nEncerramento"]];
        return $S;
    }

    public function testMidiaXEPatrocinioSaemEmPisSeparadas(): void
    {
        $this->como('teste.exec');
        $S = $this->tvMista();
        $R = $this->calc($S);
        self::assertSame(['2026-12', '2026-12|P'], array_column($R['partes'], 'key'));
        $liq = $R['T']['liq'];
        $S['parc'] = [['venc' => '2027-01-29', 'val' => round($liq / 2, 2)], ['venc' => '2027-02-26', 'val' => round($liq - round($liq / 2, 2), 2)]];
        $pis = PiService::gerar($S)['pis'];
        self::assertCount(2, $pis);
        self::assertSame(['Enviada', 'Enviada'], array_column($pis, 'situacao'));
        self::assertNotSame($pis[0]['numero'], $pis[1]['numero']);
        $soma = 0.0;
        foreach ([['insercao', 'RP-X'], ['patrocinio', 'RP-PAT']] as $k => [$bloco, $rp]) {
            $id = (int) $pis[$k]['id'];
            self::assertSame([$bloco], array_column(Database::all('SELECT DISTINCT bloco FROM pi_itens WHERE pi_id = ?', [$id]), 'bloco'));
            $snap = $this->snap($id);
            self::assertSame($rp, $snap['f']['rp']);
            self::assertCount(2, $snap['R']['parcs'], 'as duas parcelas valem para as duas PIs');
            $liquido = (float) Database::value('SELECT valor_liquido FROM pis WHERE id = ?', [$id]);
            self::assertEqualsWithDelta($liquido, array_sum(array_column($snap['R']['parcs'], 'val')), 0.001);
            $soma += $liquido;
        }
        self::assertEqualsWithDelta($liq, $soma, 0.01);
    }

    public function testParcelasQueNaoFechamContinuamPendentesNasPisSeparadas(): void
    {
        $this->como('teste.exec');
        $S = $this->tvMista();
        $S['parc'] = [['venc' => '2027-01-29', 'val' => 100]];
        self::assertSame(['Rascunho', 'Rascunho'], array_column(PiService::gerar($S)['pis'], 'situacao'));
    }

    public function testCampanhaQueGanhaMidiaAvulsaMantemONumeroDoPatrocinio(): void
    {
        $this->como('teste.exec');
        $S = $this->tvMista();
        $ins = $S['ins'];
        $S['ins'] = [];
        $S['f']['cli_contato'] = ''; // sai como Rascunho e pode ser corrigida
        $n = PiService::gerar($S)['pis'][0]['numero'];
        $S['ins'] = $ins;
        $S['f']['num'] = $n;
        $pis = PiService::gerar($S)['pis'];
        self::assertCount(2, $pis);
        self::assertSame($n, $pis[1]['numero'], 'o número já dado continua na PI de patrocínio');
        self::assertNotSame($n, $pis[0]['numero']);
    }

    public function testRadioNaoSepara(): void
    {
        $S = $this->estadoBase('FM');
        $S['ins'] = [['s' => 'ACOREC', 'dur' => 30, 'gm' => ['2026-12' => ['1' => 1]]]];
        $S['pat'] = [['s' => 'ACOREC']];
        self::assertFalse($this->calc($S)['splitTV']);
    }

    public function testMultiMesSoComInsercoesContinuaUmaPiPorMes(): void
    {
        $S = $this->estadoBase('TV', ['ini' => '2026-12-20', 'fim' => '2027-01-10']);
        $S['ins'] = [['s' => 'BPRA', 'dur' => 30, 'gm' => ['2026-12' => ['21' => 1], '2027-01' => ['4' => 1]]]];
        self::assertSame(['2026-12', '2027-01'], array_column($this->calc($S)['partes'], 'key'));
        self::assertCount(2, (new DivisaoMensalTv(new CalculadoraPi(new ContextoCalculo(new Catalogo()))))->dividir($S));
    }

    public function testPosicaoNoIntervaloSomaOAcrescimoDaLista(): void
    {
        $S = $this->estadoBase('TV');
        $S['ins'] = [['s' => 'HORA', 'dur' => 30, 'gm' => ['2026-12' => ['1' => 1]]]];
        $base = $this->calc($S)['lines'][0]['unit'];
        foreach (Database::all("SELECT valor FROM listas_valores WHERE lista = 'Posição no intervalo (TV)' ORDER BY ordem") as $o) {
            $S['ins'][0]['pos'] = $o['valor'];
            $x = $this->calc($S)['lines'][0];
            $fator = ['Primeiríssima (+10%)' => 1.1, 'Primeiríssima com intervalo determinado (+20%)' => 1.2][$o['valor']] ?? 1.0;
            self::assertEqualsWithDelta($base * $fator, $x['unit'], 0.005, $o['valor']);
            self::assertStringNotContainsString('%', $x['extra'][0]);
        }
        $S['ins'][0]['pos'] = 'Primeiríssima (+10%)';
        $S['ins'][0]['man'] = 500;
        self::assertSame(500.0, (float) $this->calc($S)['lines'][0]['unit'], 'preço manual já é o final');
    }

    public function testGloboDaiComVariosInteressesEClasses(): void
    {
        $S = $this->estadoBase('DAI');
        $S['dig'] = [['s' => 'DAI30', 'ent' => 1000, 'seg_cls' => "A\nB\nC", 'seg_int' => "Esportes\nSaúde e Bem-estar"]];
        self::assertSame(['Classe social: A, B, C', 'Interesse: Esportes, Saúde e Bem-estar'], $this->calc($S)['dig'][0]['segs']);
    }

    public function testEntregaDeterminadaDasCotasDoG1(): void
    {
        $S = $this->estadoBase('G1');
        $S['dig'] = [['s' => 'G1PART'], ['s' => 'G1PART', 'entd' => 50000, 'qtd' => 2], ['s' => 'G1BB', 'ent' => 1000]];
        $d = $this->calc($S)['dig'];
        self::assertSame('Entrega determinada (Retângulo médio): 96.000 impressões por mês', $d[0]['entdet']['txt']);
        self::assertSame('Entrega determinada (Retângulo médio): 50.000 impressões por mês, por cota', $d[1]['entdet']['txt']);
        self::assertNull($d[2]['entdet']);
        $S['dig'] = [$S['dig'][0]]; // são só 2 cotas no total
        $this->como('teste.exec');
        $id = (int) PiService::gerar($S)['pis'][0]['id'];
        foreach (['pis/imprimir', 'pis/pdf'] as $tela) {
            self::assertStringContainsString('Entrega determinada (Retângulo médio): 96.000 impressões por mês', $this->html($tela, $id));
        }
        self::assertStringContainsString('Entrega determinada (Retângulo médio): 96.000', implode("\n", $this->excel($id)));
    }

    public function testImpressaoMesAnoTotalPorDiaFormatoECarimbo(): void
    {
        $this->como('teste.exec');
        [$ins, $pat] = PiService::gerar($this->tvMista())['pis'];
        foreach (['pis/imprimir', 'pis/pdf'] as $tela) {
            $h = $this->html($tela, (int) $ins['id']);
            foreach (['DEZEMBRO / 2026', 'TOTAL DE INSERÇÕES POR DIA</td><td class="d">1</td><td class="d">3</td><td class="d"></td>', 'AUTORIZAÇÃO DO FINANCEIRO', 'Vinheta'] as $t) {
                self::assertStringContainsString($t, $h, $tela);
            }
            self::assertStringContainsString('Abertura · Encerramento', $this->html($tela, (int) $pat['id']));
        }
        $c = $this->excel((int) $ins['id']);
        $l = (int) substr((string) array_search('TOTAL DE INSERÇÕES POR DIA', $c, true), 1);
        self::assertSame(['1', '3', '0'], [$c["G{$l}"], $c["H{$l}"], $c["I{$l}"]]);
        self::assertContains('CÓD. EXECUTIVO', $c);
        self::assertContains('DEZEMBRO / 2026', $c);
        self::assertStringContainsString('AUTORIZAÇÃO DO FINANCEIRO', implode("\n", $c));
        self::assertStringContainsString("\nVinheta", implode("\n", $c));
        foreach ([$ins, $pat] as $p) {
            [$arq] = PdfPiService::gerarArquivo((int) $p['id']);
            self::assertSame(1, preg_match_all('#/Type\s*/Page[^s]#', (string) file_get_contents($arq)));
            unlink($arq);
        }
    }

    /** @return array{pi:array<string,mixed>,R:array<string,mixed>,f:array<string,mixed>,snap:array<string,mixed>} a PI como foi gravada */
    private function snap(int $id): array
    {
        $pi = Database::first('SELECT * FROM pis WHERE id = ?', [$id]);
        $snap = json_decode((string) $pi['snapshot'], true);
        $R = json_decode((string) Database::value('SELECT resultado FROM pi_versoes WHERE pi_id = ? ORDER BY versao DESC LIMIT 1', [$id]), true);
        return ['pi' => $pi, 'R' => $R, 'f' => $snap['f'], 'snap' => $snap];
    }

    private function html(string $tela, int $id): string
    {
        return View::render($tela, $this->snap($id) + ['z' => 1.0, 'cidade' => 'São Luís - MA'], null);
    }

    /** @return array<string,string> */
    private function excel(int $id): array
    {
        [$arq] = ExcelPiService::gerarArquivo($id);
        $ws = IOFactory::load($arq)->getActiveSheet();
        unlink($arq);
        $out = [];
        foreach ($ws->getCoordinates() as $c) {
            $out[$c] = (string) $ws->getCell($c)->getCalculatedValue();
        }
        return $out;
    }
}
