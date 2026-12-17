<?php

declare(strict_types=1);

namespace Tests\Integration;

use App\Core\Database;
use App\Services\Calculo\CalculadoraPi;
use App\Services\Calculo\Catalogo;
use App\Services\Calculo\ContextoCalculo;
use Tests\TestCase;

/**
 * Globo DAI como empresa e veículo próprios (seed 080), conforme "Globo DAI · Publicidade inteligente para a nova era da TV"
 * e a PI de modelo "PI DAI - OFTALMO CENTRO - NOV26 A ABR27".
 */
final class GloboDaiTest extends TestCase
{
    private function calc(array $S): array
    {
        return (new CalculadoraPi(new ContextoCalculo(new Catalogo())))->calcular($S);
    }

    public function testEmpresaVeiculoETabela(): void
    {
        $v = Database::first("SELECT v.*, e.nome_curto AS empresa FROM veiculos v JOIN empresas e ON e.id = v.empresa_id WHERE v.prefixo = 'DAI'");
        self::assertNotNull($v, 'veículo DAI cadastrado');
        self::assertSame('Globo DAI', $v['empresa'], 'empresa própria, não a do G1');
        self::assertSame('Digital', $v['tipo']);
        self::assertSame(1, (int) $v['bloco_digital']);
        self::assertSame(0, (int) $v['bloco_insercoes'] + (int) $v['bloco_patrocinio'] + (int) $v['bloco_publicidade_legal']);
        $precos = Database::all("SELECT f.sigla, f.modelo, pm.valor FROM formatos_midia f JOIN precos_midia pm ON pm.formato_id = f.id
                                  JOIN tabelas_precos t ON t.id = pm.tabela_preco_id WHERE f.veiculo_id = ? AND t.codigo = 'MA' ORDER BY pm.valor DESC", [$v['id']]);
        self::assertSame(['DAI30', 'DAI15', 'DAI06'], array_column($precos, 'sigla'));
        self::assertSame(['CPM', 'CPM', 'CPM'], array_column($precos, 'modelo'));
        self::assertSame([160.0, 120.0, 64.0], array_map('floatval', array_column($precos, 'valor')), 'CPM 30" × fatores 1 / 0,75 / 0,40');
        self::assertGreaterThan(40, (int) Database::value("SELECT COUNT(*) FROM listas_valores WHERE lista = 'Segmentação (Globo DAI)'"));
    }

    public function testSegmentacaoEmCamposSeparadosComEnter(): void
    {
        $S = $this->estadoBase('DAI');
        $S['dig'] = [['s' => 'DAI30', 'ent' => 12200, 'seg_sexo' => 'Ambos os gêneros', 'seg_idade' => "35–44 anos\r\n55–60 anos", 'seg_int' => "Saúde e Bem-estar\n\nVida Saudável ",
            'seg_reg' => 'São Luís e região', 'seg' => "Classes CDE\nPossui plano de saúde"]];
        self::assertSame([
            'Sexo: Ambos os gêneros', 'Idade: 35–44 anos, 55–60 anos', 'Interesse: Saúde e Bem-estar, Vida Saudável', 'Região: São Luís e região',
            'Classes CDE', 'Possui plano de saúde',
        ], $this->calc($S)['dig'][0]['segs']);
        $S['dig'][0] = ['s' => 'DAI30', 'ent' => 1000];
        self::assertSame([], $this->calc($S)['dig'][0]['segs']);
    }

    public function testPiDeModeloOftalmoCentro(): void
    {
        // 12.200 impressões a CPM negociado de R$ 164,00 = R$ 2.000,80 (nov/26 a abr/27)
        $S = $this->estadoBase('DAI', ['ini' => '2026-11-23', 'fim' => '2027-04-30']);
        $S['dig'] = [['s' => 'DAI30 — Globo DAI 30" ou 20"', 'ent' => 12200, 'man' => 164, 'seg' => 'Classes CDE · Ambos os sexos · 30+']];
        $R = $this->calc($S);
        self::assertSame('CPM', $R['dig'][0]['mod']);
        self::assertSame(2000.8, round($R['dig'][0]['tab'], 2));
        self::assertSame('GLOBOPLAY', $R['dig'][0]['formato']['local']);
        self::assertSame(['Classes CDE · Ambos os sexos · 30+'], $R['dig'][0]['segs'], 'campo único antigo continua valendo');

        // Pelo CPM de tabela: 12.200 × 160 / 1000 · 15" e 6" pelos fatores de conversão
        $S['dig'] = [['s' => 'DAI30', 'ent' => 12200], ['s' => 'DAI15', 'ent' => 10000], ['s' => 'DAI06', 'ent' => 10000]];
        $R = $this->calc($S);
        self::assertSame([1952.0, 1200.0, 640.0], array_map(fn ($x) => round($x['tab'], 2), $R['dig']));
    }
}
