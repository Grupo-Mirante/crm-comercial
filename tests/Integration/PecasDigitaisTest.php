<?php

declare(strict_types=1);

namespace Tests\Integration;

use App\Core\BusinessException;
use App\Core\Database;
use App\Services\Calculo\CalculadoraPi;
use App\Services\Calculo\Catalogo;
use App\Services\Calculo\ContextoCalculo;
use App\Services\PecaService;
use App\Services\PiService;
use App\Services\PiWorkflow;
use Tests\TestCase;

/**
 * Peças digitais (G1/Imirante) nos tamanhos da tabela: pedidas no gerador, conferidas no envio e exigidas
 * como pendência posterior D12 (podem ser enviadas depois da aprovação).
 */
final class PecasDigitaisTest extends TestCase
{
    /** @var list<string> */
    private array $tmp = [];

    protected function tearDown(): void
    {
        foreach ($this->tmp as $f) {
            @unlink($f);
        }
        parent::tearDown();
    }

    private function imagem(int $l, int $a): string
    {
        $f = tempnam(sys_get_temp_dir(), 'peca');
        $im = imagecreatetruecolor($l, $a);
        imagepng($im, $f);
        $this->tmp[] = $f;
        return $f;
    }

    /** @return array{0:int,1:array<string,mixed>} id da PI gerada com um Billboard do G1 e o cálculo */
    private function piG1(): array
    {
        $S = $this->estadoBase('G1');
        $S['dig'] = [['s' => 'G1BB', 'ent' => 100000]];
        $R = (new CalculadoraPi(new ContextoCalculo(new Catalogo())))->calcular($S);
        $S = $this->fecharParcela($S, round($R['T']['liq'], 2));
        $this->como('teste.exec');
        return [PiService::gerar($S)['pis'][0]['id'], $R];
    }

    public function testCadastroDosMidiaKits(): void
    {
        $dims = fn (string $p, string $s) => Database::all('SELECT fp.dimensoes FROM formato_pecas fp JOIN formatos_midia f ON f.id = fp.formato_id JOIN veiculos v ON v.id = f.veiculo_id
                                                             WHERE v.prefixo = ? AND f.sigla = ? ORDER BY fp.ordem', [$p, $s]);
        self::assertSame(['970x250', '300x250', '300x250'], array_column($dims('G1', 'G1PAT'), 'dimensoes'));
        self::assertSame(['970x150', '300x150'], array_column($dims('IMI', 'IMXB'), 'dimensoes'));
        self::assertSame(['736x120', '300x120'], array_column($dims('IMI', 'ILST1'), 'dimensoes'));
        self::assertSame(['350x*'], array_column($dims('IMI', 'IBAL'), 'dimensoes'));
        self::assertSame([], $dims('IMI', 'IPUB'), 'publieditorial não pede peça');
    }

    public function testGeradorMostraAsPecasEEnvioConfereOTamanho(): void
    {
        [$id, $R] = $this->piG1();
        self::assertSame('Billboard (desktop)', $R['pecas'][0]['nome']);
        self::assertStringContainsString('970x250 px · até 200 KB', $R['pecas'][0]['esp']);

        $pi = Database::first('SELECT * FROM pis WHERE id = ?', [$id]);
        self::assertSame('Enviada', $pi['situacao'], 'peça a enviar não segura a PI como Rascunho');
        self::assertContains('D12', array_column(PiWorkflow::pendenciasPosteriores($pi), 'code'));
        $peca = PecaService::daPi($id)[0];

        try {
            PecaService::enviar($id, (int) $peca['id'], 1, ['name' => 'errada.png', 'tmp_name' => $this->imagem(300, 250), 'error' => UPLOAD_ERR_OK]);
            self::fail('tamanho errado deve ser recusado');
        } catch (BusinessException $e) {
            self::assertStringContainsString('300x250 px', $e->getMessage());
            self::assertStringContainsString('970x250', $e->getMessage());
        }
        $r = PecaService::enviar($id, (int) $peca['id'], 1, ['name' => 'billboard.png', 'tmp_name' => $this->imagem(970, 250), 'error' => UPLOAD_ERR_OK]);
        self::assertSame(['medida' => true, 'largura' => 970, 'altura' => 250], $r);
        self::assertSame([], PecaService::faltando($id));
        self::assertNotContains('D12', array_column(PiWorkflow::pendenciasPosteriores($pi), 'code'));
    }

    public function testTiposDeArquivoEDimensoes(): void
    {
        self::assertTrue(PecaService::confere('350x*', 350, 1200));
        self::assertFalse(PecaService::confere('350x*', 351, 1200));
        self::assertTrue(PecaService::confere('970x90', 970, 90));
        $p = PecaService::lerTexto("Billboard | 970x250, 970x150 | 200 | imagem,html5 | 1\nStory | 1080x1920 | | imagem,video | 4 | Logo na última");
        self::assertSame('970x250,970x150', $p[0]['dimensoes']);
        self::assertSame(4, $p[1]['quantidade']);
        self::assertNull($p[1]['peso_max_kb']);
        $this->expectException(BusinessException::class);
        PecaService::lerTexto('Banner | 970 por 250');
    }
}
