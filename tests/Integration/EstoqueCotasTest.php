<?php

declare(strict_types=1);

namespace Tests\Integration;

use App\Core\BusinessException;
use App\Core\Database;
use App\Services\EstoqueCotasService;
use App\Services\PiService;
use App\Services\ReservaService;
use Tests\TestCase;

/**
 * Estoque das cotas dos formatos digitais mensais (Imirante e G1), como nas cotas dos projetos especiais:
 * acabou a cota, não vende; vendida de 1 a 10, só os dias seguintes ficam livres.
 */
final class EstoqueCotasTest extends TestCase
{
    /** @param list<array<string,mixed>> $dig @param array<string,mixed> $f @return array<string,mixed> */
    private function estado(array $dig, array $f = [], string $prefixo = 'IMI'): array
    {
        $S = $this->estadoBase($prefixo, $f);
        $S['dig'] = $dig;
        return $S;
    }

    /** @param list<array<string,mixed>> $dig @param array<string,mixed> $f @return array<string,mixed> PI gerada */
    private function vender(array $dig, array $f = [], string $login = 'teste.exec', string $prefixo = 'IMI'): array
    {
        $this->como($login);
        $S = $this->estado($dig, $f, $prefixo);
        $R = PiService::previa($S, null);
        $S = $this->fecharParcela($S, round($R['T']['liq'], 2));
        return PiService::gerar($S)['pis'][0];
    }

    private function bloqueia(callable $fn, string $trecho): void
    {
        try {
            $fn();
            self::fail('a venda deveria ser bloqueada');
        } catch (BusinessException $e) {
            self::assertStringContainsString($trecho, $e->getMessage());
        }
    }

    public function testCotasEsgotadasBloqueiamAVenda(): void
    {
        $this->vender([['s' => 'IMXB', 'qtd' => 3]]);
        $this->vender([['s' => 'IMXB', 'qtd' => 2]], [], 'teste.exec2');
        $this->bloqueia(fn () => $this->vender([['s' => 'IMXB', 'qtd' => 1]]), 'IMXB em 01/12 a 31/12 (5 cota(s) no total)');
        self::assertSame(2, (int) Database::value("SELECT COUNT(*) FROM pis WHERE veiculo_id = ?", [$this->veiculo('IMI')]), 'a terceira PI não foi gravada');

        $this->como('teste.exec');
        $R = PiService::previa($this->estado([['s' => 'IMXB', 'qtd' => 1]]), null);
        self::assertTrue($R['projBlock']);
        self::assertSame(0, $R['dig'][0]['estoque']['livres']);
        self::assertSame('ERRO', array_values(array_filter($R['C'], fn ($c) => $c['code'] === 'P05'))[0]['st']);

        // outro formato e formato sem cotas cadastradas seguem livres
        $this->vender([['s' => 'IBB1', 'qtd' => 3], ['s' => 'IPUB', 'qtd' => 40]]);
    }

    public function testVendidaDe1a10LiberaOsDiasSeguintes(): void
    {
        $this->vender([['s' => 'IMXB', 'qtd' => 5, 'ini' => '2026-12-01', 'fim' => '2026-12-10']]);
        $this->bloqueia(fn () => $this->vender([['s' => 'IMXB', 'qtd' => 1, 'ini' => '2026-12-05', 'fim' => '2026-12-20']]), 'IMXB em 05/12 a 10/12');
        $pi = $this->vender([['s' => 'IMXB', 'qtd' => 5, 'ini' => '2026-12-11', 'fim' => '2026-12-31']]);
        self::assertNotEmpty($pi['numero']);
        $this->bloqueia(fn () => $this->vender([['s' => 'IMXB', 'qtd' => 1, 'ini' => '2026-12-31', 'fim' => '2027-01-05']]), 'IMXB em 31/12');
        $this->vender([['s' => 'IMXB', 'qtd' => 5]], ['ini' => '2027-01-01', 'fim' => '2027-01-31']);
    }

    public function testDuasLinhasDaMesmaPiSomam(): void
    {
        $this->bloqueia(fn () => $this->vender([['s' => 'IMXB', 'qtd' => 3], ['s' => 'IMXB', 'qtd' => 3, 'ini' => '2026-12-20', 'fim' => '2026-12-31']]), 'IMXB em 20/12 a 31/12');
    }

    public function testCanceladaDevolveAsCotasEAPropriaPiNaoConta(): void
    {
        $pi = $this->vender([['s' => 'IMXB', 'qtd' => 5]]);
        $vid = $this->veiculo('IMI');
        $fid = (int) Database::value("SELECT id FROM formatos_midia WHERE veiculo_id = ? AND sigla = 'IMXB'", [$vid]);
        self::assertEquals(5.0, EstoqueCotasService::ocupadas($fid, '2026-12-01', '2026-12-31')['2026-12-15']);
        self::assertSame([], EstoqueCotasService::ocupadas($fid, '2026-12-01', '2026-12-31', [(int) $pi['id']]), 'gerar a mesma PI de novo não briga com ela mesma');

        Database::update('pis', ['situacao' => 'Cancelada'], ['id' => $pi['id']]);
        $this->vender([['s' => 'IMXB', 'qtd' => 5]]);
    }

    public function testReservaDeOutroVendedorOcupaACota(): void
    {
        $this->como('teste.exec2');
        ReservaService::reservar($this->estado([['s' => 'IMXB', 'qtd' => 4]]), null);
        $this->bloqueia(fn () => $this->vender([['s' => 'IMXB', 'qtd' => 2]]), 'IMXB em 01/12 a 31/12');
        $this->vender([['s' => 'IMXB', 'qtd' => 1]]);

        $this->como('teste.exec3');
        $this->bloqueia(fn () => ReservaService::reservar($this->estado([['s' => 'IMXB', 'qtd' => 1]]), null), 'Reserva bloqueada');
    }

    public function testCotaDePatrocinioDoG1(): void
    {
        $this->vender([['s' => 'G1PAT', 'qtd' => 2]], [], 'teste.exec', 'G1');
        $this->bloqueia(fn () => $this->vender([['s' => 'G1PAT', 'qtd' => 1]], [], 'teste.exec', 'G1'), 'G1PAT em 01/12 a 31/12 (2 cota(s) no total)');
    }

    public function testPublieditorialComLimitePorDia(): void
    {
        $this->vender([['s' => 'IPUB', 'qtd' => 5, 'ini' => '2026-12-10', 'fim' => '2026-12-10']]);
        $this->bloqueia(fn () => $this->vender([['s' => 'IPUB', 'qtd' => 1, 'ini' => '2026-12-10', 'fim' => '2026-12-10']]), 'IPUB em 10/12 (limite de 5 por dia)');
        $this->vender([['s' => 'IPUB', 'qtd' => 4, 'ini' => '2026-12-11', 'fim' => '2026-12-11']], [], 'teste.exec2');
        $this->bloqueia(fn () => $this->vender([['s' => 'IPUB', 'qtd' => 31]]), 'IPUB em 10/12 (limite de 5 por dia)'); // 1 por dia no mês todo
        $this->vender([['s' => 'IPUB', 'qtd' => 10, 'ini' => '2026-12-12', 'fim' => '2026-12-13']]); // 5 por dia

        $this->como('teste.exec');
        $R = PiService::previa($this->estado([['s' => 'IPUB', 'qtd' => 1, 'ini' => '2026-12-11', 'fim' => '2026-12-11']]), null);
        self::assertSame(['cap' => 5, 'por' => 'dia', 'livres' => 1, 'excede' => false, 'cheios' => ''], $R['dig'][0]['estoque']);

        $res = \App\Services\FaturamentoPossivelService::calcular($this->veiculo('IMI'), '2026-12');
        $pub = array_values(array_filter($res['itens'], fn ($i) => $i['sigla'] === 'IPUB'))[0];
        self::assertSame(5 * 31, $pub['cotas'], '5 por dia × 31 dias');
        self::assertSame(5 * 31 * 860.0, $pub['possivel']);
        self::assertEqualsWithDelta(19, $pub['vendidas'] + $pub['em_conf_qtd'], 1e-9, '5 + 4 + 10 publieditoriais');
    }

    public function testLimitePorMesNumFormatoAvulso(): void
    {
        $vid = $this->veiculo('IMI');
        $fid = (int) Database::value("SELECT id FROM formatos_midia WHERE veiculo_id = ? AND sigla = 'IPVID'", [$vid]);
        $this->como('teste.admin');
        \App\Services\FaturamentoPossivelService::salvarCotas($vid, ['formato' => [$fid => '3']], [], ['formato' => [$fid => 'mes']]);
        self::assertSame('mes', Database::value('SELECT cotas_por FROM formatos_midia WHERE id = ?', [$fid]));
        $this->vender([['s' => 'IPVID', 'qtd' => 2, 'ini' => '2026-12-01', 'fim' => '2026-12-02']]);
        $this->vender([['s' => 'IPVID', 'qtd' => 1, 'ini' => '2026-12-20', 'fim' => '2026-12-20']]);
        $this->bloqueia(fn () => $this->vender([['s' => 'IPVID', 'qtd' => 1, 'ini' => '2026-12-28', 'fim' => '2026-12-28']]), 'limite de 3 por mês');
        $this->vender([['s' => 'IPVID', 'qtd' => 3, 'ini' => '2027-01-05', 'fim' => '2027-01-05']], ['ini' => '2027-01-01', 'fim' => '2027-01-31']);

        // mensal ignora "por dia": continua sendo cotas ao mesmo tempo
        $mx = (int) Database::value("SELECT id FROM formatos_midia WHERE veiculo_id = ? AND sigla = 'IMXB'", [$vid]);
        \App\Services\FaturamentoPossivelService::salvarCotas($vid, ['formato' => [$mx => '5']], [], ['formato' => [$mx => 'dia']]);
        self::assertSame('mes', Database::value('SELECT cotas_por FROM formatos_midia WHERE id = ?', [$mx]));
    }

    public function testFaixasDeDias(): void
    {
        self::assertSame('01/12 a 03/12, 05/12, 30/12 a 02/01', EstoqueCotasService::faixas(['2026-12-02', '2026-12-01', '2026-12-03', '2026-12-05', '2026-12-30', '2026-12-31', '2027-01-01', '2027-01-02']));
    }
}
