<?php

declare(strict_types=1);

namespace Tests\Integration;

use App\Core\App;
use App\Core\Database;
use App\Core\Request;
use App\Core\Response;
use App\Services\Auth;
use App\Services\Calculo\CalculadoraPi;
use App\Services\Calculo\Catalogo;
use App\Services\Calculo\ContextoCalculo;
use App\Services\FaturamentoPossivelService;
use App\Services\PiService;
use Tests\TestCase;

/**
 * Gestão › Faturamento possível: cotas à venda × valor da cota, faturado (PIs aprovadas), em conferência
 * e quanto falta, por veículo e mês.
 */
final class FaturamentoPossivelTest extends TestCase
{
    private function formato(string $sigla): int
    {
        return (int) Database::value("SELECT f.id FROM formatos_midia f JOIN veiculos v ON v.id = f.veiculo_id WHERE v.prefixo = 'IMI' AND f.sigla = ?", [$sigla]);
    }

    /** @param list<array<string,mixed>> $dig @param array<string,mixed> $f */
    private function piImirante(array $dig, array $f = [], string $situacao = 'Aprovada'): int
    {
        $S = $this->estadoBase('IMI', $f);
        $S['dig'] = $dig;
        $R = (new CalculadoraPi(new ContextoCalculo(new Catalogo())))->calcular($S);
        $S = $this->fecharParcela($S, round($R['T']['liq'], 2));
        $this->como('teste.exec');
        $id = (int) PiService::gerar($S)['pis'][0]['id'];
        Database::update('pis', ['situacao' => $situacao], ['id' => $id]);
        return $id;
    }

    /** @param array<string,mixed> $res @return array<string,mixed> */
    private function item(array $res, string $sigla): array
    {
        foreach ($res['itens'] as $i) {
            if ($i['sigla'] === $sigla) {
                return $i;
            }
        }
        self::fail("Cota {$sigla} não está no cálculo");
    }

    private function req(string $login, string $method, string $path, array $query = [], array $post = []): Response
    {
        $_SESSION = ['_csrf' => 'tok'];
        Auth::reset();
        Auth::entrar(Database::first('SELECT * FROM usuarios WHERE login = ?', [$login]));
        Auth::reset();
        return App::handle(new Request($method, $path, $query, $post + ($method === 'POST' ? ['_token' => 'tok'] : []), [],
            ['REQUEST_METHOD' => $method, 'REQUEST_URI' => $path, 'REMOTE_ADDR' => '127.0.0.1', 'HTTP_ACCEPT' => 'text/html', 'HTTP_USER_AGENT' => 'phpunit']));
    }

    public function testCotasDoMidiaKitEntramPeloSeed(): void
    {
        $cotas = fn (string $s) => Database::value('SELECT cotas_mes FROM formatos_midia WHERE id = ?', [$this->formato($s)]);
        self::assertSame(5, (int) $cotas('IMXB'));
        self::assertSame(3, (int) $cotas('IBB1'));
        self::assertSame(2, (int) $cotas('ILST1'));
        self::assertSame(1, (int) $cotas('ISPL'));
        self::assertSame(5, (int) $cotas('IPUB'), 'publieditorial Imirante: 5 por dia');
        self::assertSame('dia', Database::value('SELECT cotas_por FROM formatos_midia WHERE id = ?', [$this->formato('IPUB')]));
        self::assertNull($cotas('IPUBNM'), 'publieditorial Na Mira fica fora até alguém informar');
        self::assertNull($cotas('IWPP'), '"Mínimo mensal" não é quantidade de cotas');
        self::assertSame(2, (int) Database::value("SELECT f.cotas_mes FROM formatos_midia f JOIN veiculos v ON v.id = f.veiculo_id WHERE v.prefixo = 'G1' AND f.sigla = 'G1PAT'"));
    }

    public function testFracaoDoMes(): void
    {
        self::assertSame(1.0, FaturamentoPossivelService::fracao('2026-12-01', '2026-12-31', '2026-12', true));
        self::assertEqualsWithDelta(16 / 31, FaturamentoPossivelService::fracao('2026-12-16', '2027-01-15', '2026-12', true), 1e-9);
        self::assertEqualsWithDelta(15 / 31, FaturamentoPossivelService::fracao('2026-12-16', '2027-01-15', '2027-01', true), 1e-9);
        self::assertEqualsWithDelta(10 / 20, FaturamentoPossivelService::fracao('2026-12-22', '2027-01-10', '2026-12'), 1e-9);
        self::assertSame(0.0, FaturamentoPossivelService::fracao('2026-11-01', '2026-11-30', '2026-12'));
    }

    public function testPossivelFaturadoEmConferenciaEFalta(): void
    {
        $vid = $this->veiculo('IMI');
        $antes = FaturamentoPossivelService::calcular($vid, '2026-12');
        $mx = $this->item($antes, 'IMXB');
        self::assertSame(4815.0, $mx['valor']);
        self::assertSame(5 * 4815.0, $mx['possivel']);
        self::assertSame($antes['totais']['possivel'], $antes['totais']['falta'], 'sem vendas, falta tudo');
        self::assertContains('ISPL — Splash app (abertura do App Imirante)', $antes['sem_preco'], 'Splash é "valor sob consulta"');

        // 2 Maxiboards em dezembro com 10% de desconto (aprovada)
        $this->piImirante([['s' => 'IMXB', 'qtd' => 2, 'desc' => 10]]);
        // 1 Billboard 1 de 16/12 a 15/01 ainda na Conferência
        $this->piImirante([['s' => 'IBB1', 'qtd' => 1]], ['ini' => '2026-12-16', 'fim' => '2027-01-15'], 'Enviada');
        // Publieditorial Na Mira (sem cota) e uma PI cancelada não entram nas cotas
        $this->piImirante([['s' => 'IPUBNM', 'qtd' => 1]]);
        $this->piImirante([['s' => 'IMXB', 'qtd' => 3]], [], 'Cancelada');

        $res = FaturamentoPossivelService::calcular($vid, '2026-12');
        $T = $res['totais'];
        $mx = $this->item($res, 'IMXB');
        self::assertEqualsWithDelta(2.0, $mx['vendidas'], 1e-9);
        self::assertEqualsWithDelta(3.0, $mx['livres'], 1e-9);
        self::assertEqualsWithDelta(2 * 4815 * 0.9, $mx['faturado'], 0.01);
        self::assertEqualsWithDelta(3 * 4815.0, $mx['falta'], 0.01);

        $bb = $this->item($res, 'IBB1');
        self::assertEqualsWithDelta(16 / 31, $bb['em_conf_qtd'], 1e-9, 'metade de dezembro ocupada');
        self::assertEqualsWithDelta(3210 * 16 / 31, $bb['em_conferencia'], 0.01);
        self::assertEqualsWithDelta((3 - 16 / 31) * 3210, $bb['falta'], 0.01);
        self::assertSame(0.0, $bb['faturado']);

        self::assertEqualsWithDelta($antes['totais']['possivel'], $T['possivel'], 0.001, 'o possível não muda com as vendas');
        self::assertEqualsWithDelta(2 * 4815 * 0.1, $T['diferenca'], 0.02, 'o desconto fecha a conta');
        self::assertEqualsWithDelta($T['possivel'], $T['faturado'] + $T['em_conferencia'] + $T['falta'] + $T['diferenca'], 0.001);
        self::assertSame(430.0, $T['outras_faturado'], 'publieditorial sem cota entra como outra venda');
        self::assertEqualsWithDelta($T['faturado'] + 430, $T['faturado_total'], 0.01);
        self::assertCount(3, $res['pis'], 'a cancelada não aparece');

        // Janeiro: só a segunda metade do Billboard
        $jan = FaturamentoPossivelService::calcular($vid, '2027-01');
        self::assertEqualsWithDelta(15 / 31, $this->item($jan, 'IBB1')['em_conf_qtd'], 1e-9);
        self::assertSame(0.0, $this->item($jan, 'IMXB')['vendidas']);
    }

    public function testTelaMenuEPermissoes(): void
    {
        $vid = $this->veiculo('IMI');
        $r = $this->req('teste.admin', 'GET', '/faturamento-possivel', ['mes' => '2026-12']);
        self::assertSame(200, $r->status(), strip_tags(substr($r->body(), 0, 400)));
        self::assertStringContainsString('Pode faturar no mês', $r->body());
        self::assertStringContainsString('Imirante · Dezembro / 2026', $r->body());
        self::assertStringContainsString('href="http://localhost/faturamento-possivel"', $r->body(), 'item no menu');

        foreach (['teste.diretor', 'teste.gerente', 'teste.conf', 'teste.fin'] as $login) {
            self::assertSame(200, $this->req($login, 'GET', '/faturamento-possivel', ['veiculo' => (string) $this->veiculo('FM')])->status(), $login);
        }
        self::assertSame(200, $this->req('teste.admin', 'GET', '/faturamento-possivel', ['veiculo' => (string) $this->veiculo('TV')])->status(), 'TV sem cotas abre');
        self::assertSame(403, $this->req('teste.exec', 'GET', '/faturamento-possivel')->status());

        $edit = $this->req('teste.admin', 'GET', '/faturamento-possivel', ['veiculo' => (string) $vid, 'editar' => '1']);
        self::assertStringContainsString('name="cotas[formato][' . $this->formato('IPUBNM') . ']"', $edit->body());

        self::assertSame(403, $this->req('teste.conf', 'POST', '/faturamento-possivel/cotas', [], ['veiculo' => $vid, 'cotas' => ['formato' => [$this->formato('IPUBNM') => '30']]])->status());
        $r = $this->req('teste.admin', 'POST', '/faturamento-possivel/cotas', [], ['veiculo' => $vid, 'mes' => '2026-12',
            'cotas' => ['formato' => [$this->formato('IPUBNM') => '30', $this->formato('ISPL') => '1']], 'valor' => ['formato' => [$this->formato('ISPL') => '2.500,00']]]);
        self::assertSame(302, $r->status());
        self::assertSame(30, (int) Database::value('SELECT cotas_mes FROM formatos_midia WHERE id = ?', [$this->formato('IPUBNM')]));
        self::assertSame('2500.00', Database::value('SELECT valor_cota_ref FROM formatos_midia WHERE id = ?', [$this->formato('ISPL')]));
        self::assertSame(1, (int) Database::value("SELECT COUNT(*) FROM logs_auditoria WHERE acao = 'cotas_mes_alteradas' AND entidade_id = ?", [(string) $this->formato('IPUBNM')]));

        $res = FaturamentoPossivelService::calcular($vid, '2026-12');
        self::assertSame(2500.0, $this->item($res, 'ISPL')['possivel']);
        self::assertSame(30 * 430.0, $this->item($res, 'IPUBNM')['possivel']);
        self::assertSame([], $res['sem_preco']);

        $r = $this->req('teste.admin', 'POST', '/faturamento-possivel/cotas', [], ['veiculo' => $vid, 'cotas' => ['formato' => [$this->formato('IPUBNM') => '-1']]]);
        self::assertSame(302, $r->status());
        self::assertSame(30, (int) Database::value('SELECT cotas_mes FROM formatos_midia WHERE id = ?', [$this->formato('IPUBNM')]), 'valor inválido não grava');
    }
}
