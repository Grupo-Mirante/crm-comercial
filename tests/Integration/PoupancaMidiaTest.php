<?php

declare(strict_types=1);

namespace Tests\Integration;

use App\Core\App;
use App\Core\BusinessException;
use App\Core\Database;
use App\Core\HttpException;
use App\Core\Request;
use App\Core\Response;
use App\Services\Auth;
use App\Services\Calculo\CalculadoraPi;
use App\Services\Calculo\Catalogo;
use App\Services\Calculo\ContextoCalculo;
use App\Services\ExcelPiService;
use App\Services\PdfPiService;
use App\Services\PiService;
use App\Services\PoupancaService;
use Tests\TestCase;

/**
 * Poupança de mídia: PI de contratação sem mídia, PIs do cliente abatidas do saldo, bloqueio sem saldo
 * e resíduo que só passa para o ano seguinte com aprovação.
 */
final class PoupancaMidiaTest extends TestCase
{
    private const DOC = '11222333000181';

    /** PI de contratação (sem mídia, sem produto). @param array<string,mixed> $f */
    private function contratar(float $mensal, array $f = [], string $prefixo = 'IMI'): array
    {
        $S = $this->estadoBase($prefixo, $f + ['poup' => 'contratacao', 'poup_mensal' => $mensal, 'produto' => '', 'titulo' => '', 'tab' => '',
            'ini' => '2026-01-01', 'fim' => '2026-12-31']);
        $R = (new CalculadoraPi(new ContextoCalculo(new Catalogo())))->calcular($S);
        $S = $this->fecharParcela($S, round($R['T']['liq'], 2));
        $this->como('teste.exec');
        return PiService::gerar($S)['pis'][0];
    }

    /** PI do Imirante com Maxiboards (R$ 4.815 cada). @param array<string,mixed> $f */
    private function venderImirante(int $qtd, array $f = [], bool $parcela = false): array
    {
        $S = $this->estadoBase('IMI', $f);
        $S['dig'] = [['s' => 'IMXB', 'qtd' => $qtd]];
        if ($parcela) {
            $S = $this->fecharParcela($S, round($qtd * 4815.0, 2));
        }
        $this->como('teste.exec');
        return PiService::gerar($S)['pis'][0];
    }

    private function aprovar(int $id): void
    {
        Database::update('pis', ['situacao' => 'Aprovada'], ['id' => $id]);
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

    public function testPiDePoupancaNaoExigeMidiaNemProduto(): void
    {
        $S = $this->estadoBase('TV', ['poup' => 'contratacao', 'poup_mensal' => 50000, 'produto' => '', 'titulo' => '', 'tab' => '', 'ini' => '2026-01-01', 'fim' => '2026-12-31']);
        $S['ins'] = [['s' => 'XYZ', 'dur' => 30, 'gm' => []]]; // linha esquecida no formulário: ignorada
        $R = (new CalculadoraPi(new ContextoCalculo(new Catalogo())))->calcular($S);
        self::assertSame(600000.0, $R['T']['neg'], '50 mil × 12 meses');
        self::assertSame(600000.0, $R['T']['liq']);
        self::assertFalse($R['splitTV'], 'na TV, a poupança é uma PI só (não divide por mês)');
        self::assertSame(['D07 Pagamento: forma e parcelas fechando com o líquido' => 'FALTA'], $this->pendencias($R['C']), 'só falta o pagamento');
        self::assertSame('contratacao', $R['poup']['modo']);

        $S['f']['poup_mensal'] = '';
        $S['f']['fim'] = '2027-01-31';
        $p = $this->pendencias((new CalculadoraPi(new ContextoCalculo(new Catalogo())))->calcular($S)['C']);
        self::assertSame('FALTA', $p['PM Poupança de mídia: valor mensal informado']);
        self::assertSame('ERRO', $p['PM Poupança de mídia dentro de um ano (a poupança fecha no ano)']);
    }

    public function testContratacaoGeraPiSemItensEVaiParaConferencia(): void
    {
        $g = $this->contratar(50000);
        self::assertSame('Enviada', $g['situacao']);
        $pi = Database::first('SELECT * FROM pis WHERE id = ?', [$g['id']]);
        self::assertSame('contratacao', $pi['poupanca']);
        self::assertSame(2026, (int) $pi['poupanca_ano']);
        self::assertSame('50000.00', $pi['poupanca_mensal']);
        self::assertSame(12, (int) $pi['poupanca_meses']);
        self::assertSame('600000.00', $pi['valor_negociado']);
        self::assertSame(0, (int) Database::value('SELECT COUNT(*) FROM pi_itens WHERE pi_id = ?', [$g['id']]));

        $s = PoupancaService::saldo(self::DOC, 2026);
        self::assertSame(0.0, $s['credito'], 'só vira crédito depois de aprovada');
        self::assertSame(600000.0, $s['a_aprovar']);

        // Excel e PDF da PI sem mídia
        [$xls] = ExcelPiService::gerarArquivo((int) $g['id']);
        [$pdf] = PdfPiService::gerarArquivo((int) $g['id']);
        self::assertFileExists($xls);
        self::assertFileExists($pdf);
        @unlink($xls);
        @unlink($pdf);
    }

    public function testPisDoClienteSaoAbatidasEBloqueadasSemSaldo(): void
    {
        $c = $this->contratar(5000, ['ini' => '2026-11-01', 'fim' => '2026-12-31']); // 10 mil
        // contratação ainda na Conferência: não há saldo
        try {
            $this->venderImirante(1);
            self::fail('Sem crédito aprovado a PI não pode ser abatida');
        } catch (BusinessException $e) {
            self::assertSame('poupanca_sem_saldo', $e->codigo);
            self::assertStringContainsString('na Conferência', implode(' ', array_column(array_filter(
                (new CalculadoraPi(PiService::contexto([], null, null)))->calcular($this->estadoBase('IMI', []) + ['dig' => [['s' => 'IMXB', 'qtd' => 1]]])['C'],
                fn ($x) => $x['code'] === 'PM'), 'fix')));
        }
        $this->aprovar((int) $c['id']);

        // 2 Maxiboards = 9.630: cabe no saldo de 10 mil, sem parcelas
        $g = $this->venderImirante(2);
        self::assertSame('Enviada', $g['situacao'], 'abatida da poupança: pagamento não pede parcelas');
        $pi = Database::first('SELECT * FROM pis WHERE id = ?', [$g['id']]);
        self::assertSame('consumo', $pi['poupanca']);
        self::assertSame('Poupança de mídia', $pi['forma_pagamento']);
        $s = PoupancaService::saldo(self::DOC, 2026);
        self::assertSame(10000.0, $s['credito']);
        self::assertSame(9630.0, $s['consumido']);
        self::assertSame(370.0, $s['saldo']);

        // mais 1 Maxiboard (4.815) passa do saldo: bloqueia
        try {
            $this->venderImirante(1);
            self::fail('Passou do saldo da poupança');
        } catch (BusinessException $e) {
            self::assertSame('poupanca_sem_saldo', $e->codigo);
            self::assertStringContainsString('R$ 370,00', $e->getMessage());
        }

        // "fora da poupança": venda normal, com parcela, sem abater
        $f = $this->venderImirante(1, ['poup' => 'fora'], true);
        self::assertSame('Enviada', $f['situacao']);
        self::assertNull(Database::value('SELECT poupanca FROM pis WHERE id = ?', [$f['id']]));
        self::assertSame(370.0, PoupancaService::saldo(self::DOC, 2026)['saldo']);

        // cancelar devolve o saldo
        Database::update('pis', ['situacao' => 'Cancelada'], ['id' => (int) $g['id']]);
        self::assertSame(10000.0, PoupancaService::saldo(self::DOC, 2026)['saldo']);

        // gerar de novo a mesma PI não conta o valor antigo dela
        Database::update('pis', ['situacao' => 'Enviada'], ['id' => (int) $g['id']]);
        $S = json_decode((string) Database::value('SELECT estado_formulario FROM pis WHERE id = ?', [$g['id']]), true);
        $S['dig'][0]['qtd'] = 1;
        $this->como('teste.exec');
        PiService::gerar($S);
        self::assertSame(10000.0 - 4815.0, PoupancaService::saldo(self::DOC, 2026)['saldo']);
    }

    public function testOutroClienteEOutroAnoNaoSaoAbatidos(): void
    {
        $this->aprovar((int) $this->contratar(5000)['id']);
        $outro = $this->venderImirante(1, ['cli_cnpj' => '11.444.777/0001-61', 'cli_razao' => 'Outro Cliente Ltda.'], true);
        self::assertNull(Database::value('SELECT poupanca FROM pis WHERE id = ?', [$outro['id']]));
        $ano2027 = $this->venderImirante(1, ['ini' => '2027-01-01', 'fim' => '2027-01-31'], true);
        self::assertNull(Database::value('SELECT poupanca FROM pis WHERE id = ?', [$ano2027['id']]), 'a poupança de 2026 não vale para 2027');
    }

    public function testResiduoSoPassaParaOAnoSeguinteComAprovacao(): void
    {
        $this->aprovar((int) $this->contratar(5000, ['ini' => '2026-11-01', 'fim' => '2026-12-31'])['id']);
        $this->venderImirante(1); // 4.815 → sobram 5.185
        self::assertFalse(PoupancaService::podePedirResiduo(2026, '2026-11-30'));
        self::assertTrue(PoupancaService::podePedirResiduo(2026, '2026-12-01'));

        $this->como('teste.exec');
        try {
            PoupancaService::pedirResiduo(self::DOC, 2026, '');
            self::fail('Executivo não vê poupanças');
        } catch (HttpException $e) {
            self::assertSame(403, $e->status);
        }

        $this->como('teste.gerente');
        $id = PoupancaService::pedirResiduo(self::DOC, 2026, 'Campanha de verão em janeiro');
        self::assertSame(0.0, PoupancaService::saldo(self::DOC, 2027)['credito'], 'pendente não vira crédito');

        try {
            PoupancaService::decidirResiduo($id, true);
            self::fail('Gerente não aprova resíduo');
        } catch (HttpException) {
        }

        $this->como('teste.diretor');
        try {
            PoupancaService::decidirResiduo($id, false, '');
            self::fail('Recusa exige motivo');
        } catch (BusinessException) {
        }
        PoupancaService::decidirResiduo($id, true, 'ok');
        $s26 = PoupancaService::saldo(self::DOC, 2026);
        $s27 = PoupancaService::saldo(self::DOC, 2027);
        self::assertSame(5185.0, $s26['residuo_transferido']);
        self::assertSame(0.0, $s26['saldo'], 'a poupança de 2026 fecha');
        self::assertSame(5185.0, $s27['credito']);
        self::assertSame(5185.0, $s27['saldo']);

        // em 2027 o cliente usa o resíduo
        $g = $this->venderImirante(1, ['ini' => '2027-01-01', 'fim' => '2027-01-31']);
        self::assertSame('consumo', Database::value('SELECT poupanca FROM pis WHERE id = ?', [$g['id']]));
        self::assertSame(370.0, PoupancaService::saldo(self::DOC, 2027)['saldo']);

        $this->como('teste.gerente');
        $this->expectException(BusinessException::class);
        PoupancaService::pedirResiduo(self::DOC, 2026, 'de novo');
    }

    public function testResiduoRecusadoNaoViraCredito(): void
    {
        $this->aprovar((int) $this->contratar(1000, ['ini' => '2026-12-01', 'fim' => '2026-12-31'])['id']);
        $this->como('teste.gerente');
        $id = PoupancaService::pedirResiduo(self::DOC, 2026, '');
        $this->como('teste.diretor');
        PoupancaService::decidirResiduo($id, false, 'Contrato não prevê');
        self::assertSame(0.0, PoupancaService::saldo(self::DOC, 2027)['credito']);
        self::assertSame(1000.0, PoupancaService::saldo(self::DOC, 2026)['saldo']);
        self::assertSame('recusado', Database::value('SELECT situacao FROM poupanca_residuos WHERE id = ?', [$id]));
    }

    public function testTelas(): void
    {
        $this->aprovar((int) $this->contratar(5000)['id']);
        $this->venderImirante(1);
        $this->como('teste.gerente');
        PoupancaService::pedirResiduo(self::DOC, 2026, 'Sobrou');

        $r = $this->req('teste.diretor', 'GET', '/poupancas', ['ano' => '2026']);
        self::assertSame(200, $r->status());
        self::assertStringContainsString('Cliente Teste Comércio Ltda.', $r->body());
        self::assertStringContainsString('aguardando sua aprovação', $r->body());

        $r = $this->req('teste.diretor', 'GET', '/poupancas/ver', ['doc' => self::DOC, 'ano' => '2026']);
        self::assertSame(200, $r->status());
        self::assertStringContainsString('Aprovar para 2027', $r->body());
        self::assertStringContainsString('R$ 5.000,00 × 12 mês(es)', $r->body());

        $r = $this->req('teste.gerente', 'GET', '/poupancas/ver', ['doc' => self::DOC, 'ano' => '2026']);
        self::assertStringNotContainsString('Aprovar para 2027', $r->body());

        self::assertSame(403, $this->req('teste.exec', 'GET', '/poupancas')->status());

        $id = (int) Database::value('SELECT id FROM poupanca_residuos');
        $r = $this->req('teste.diretor', 'POST', '/poupancas/residuo/' . $id . '/decidir', [], ['decisao' => 'aprovar', 'observacao' => '']);
        self::assertSame(302, $r->status());
        self::assertSame('aprovado', Database::value('SELECT situacao FROM poupanca_residuos WHERE id = ?', [$id]));
    }
}
