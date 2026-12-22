<?php

declare(strict_types=1);

namespace Tests\Integration;

use App\Core\BusinessException;
use App\Core\Database;
use App\Services\Calculo\CalculadoraPi;
use App\Services\Calculo\Catalogo;
use App\Services\Calculo\ContextoCalculo;
use App\Services\Precos\AtualizacaoPrecosService;
use App\Services\Precos\PrecosVigencia;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Tests\TestCase;

/**
 * Atualização da tabela de preços por planilha, por veículo (migration 008):
 * vigência pela data da venda (emissão), histórico de envios e arquivo original guardado.
 */
final class AtualizacaoPrecosTest extends TestCase
{
    /** @var list<string> */
    private array $arquivos = [];

    protected function tearDown(): void
    {
        foreach ($this->arquivos as $f) {
            @unlink($f);
        }
        parent::tearDown();
    }

    /** @param list<list<mixed>> $linhas */
    private function planilha(array $linhas): array
    {
        $ss = new Spreadsheet();
        if ($linhas) {
            $ss->getActiveSheet()->fromArray($linhas, null, 'A1', true);
        }
        $path = tempnam(sys_get_temp_dir(), 'pl') . '.xlsx';
        (new Xlsx($ss))->save($path);
        $this->arquivos[] = $path;
        return ['name' => 'Lista Globo.xlsx', 'tmp_name' => $path, 'error' => UPLOAD_ERR_OK, 'size' => filesize($path)];
    }

    private function unitHora(string $emissao): float
    {
        $S = $this->estadoBase('TV', ['emissao' => $emissao, 'ini' => '2027-01-04', 'fim' => '2027-01-31']);
        $S['ins'] = [['s' => 'HORA', 'dur' => 30, 'gm' => ['2027-01' => ['5' => 1]]]];
        return (new CalculadoraPi(new ContextoCalculo(new Catalogo())))->calcular($S)['ins'][0]['unit'];
    }

    private function precoCadastro(string $tab): float
    {
        return (float) Database::value("SELECT pm.valor FROM precos_midia pm JOIN programas p ON p.id = pm.programa_id JOIN tabelas_precos t ON t.id = pm.tabela_preco_id
            WHERE p.veiculo_id = 1 AND p.sigla = 'HORA' AND t.codigo = ? AND t.ano_vigencia = 2026 AND pm.tipo = 'base_30s'", [$tab]);
    }

    public function testPlanilhaDaGloboValePelaDataDaVendaMesmoComVeiculacaoNoMesSeguinte(): void
    {
        $this->como('teste.admin');
        $arq = $this->planilha([
            ['Lista de programas pontuais — dezembro'],
            [],
            ['Sigla', 'Programa', 'MA1 - São Luís', 'IMP', 'Cocais'],
            ['HORA', 'Hora Um', 300, 130, '155'],
            ['', 'Programa sem sigla', 10, 10, 10],
        ]);
        $id = AtualizacaoPrecosService::enviar($this->veiculo('TV'), '20/12/2026', 'Lista Globo', $arq);
        $a = AtualizacaoPrecosService::obter($id);
        self::assertSame('rascunho', $a['situacao']);
        self::assertSame(3, (int) $a['qtd_alterados'], 'MA1 292→300, IMP 123→130 e Cocais (pela descrição) 149→155');
        self::assertSame(1, (int) $a['qtd_nao_encontrados']);
        self::assertSame(hash_file('sha256', $arq['tmp_name']), $a['arquivo_sha256'], 'arquivo original guardado com hash');
        self::assertFileEquals($arq['tmp_name'], AtualizacaoPrecosService::arquivo($id)[0]);
        $itens = array_column(AtualizacaoPrecosService::itens($id), null, 'codigo');
        self::assertEquals(292.0, (float) $itens['MA1']['valor_anterior']);
        self::assertEquals(300.0, (float) $itens['MA1']['valor_novo']);

        self::assertSame(292.0, $this->unitHora('2026-12-22'), 'rascunho não muda preço');
        self::assertSame(3, AtualizacaoPrecosService::aplicar($id));
        self::assertSame(292.0, $this->unitHora('2026-12-19'), 'venda antes da vigência: tabela antiga, mesmo veiculando em janeiro');
        self::assertSame(300.0, $this->unitHora('2026-12-20'), 'venda a partir da vigência: tabela nova');
        self::assertNotNull(AtualizacaoPrecosService::obter($id)['aplicado_em']);

        // cadastro (precos_midia) mostra o preço de hoje; a rotina acompanha a data
        PrecosVigencia::sincronizar(null, '2026-12-19');
        self::assertSame(292.0, $this->precoCadastro('MA1'));
        PrecosVigencia::sincronizar(null, '2026-12-21');
        self::assertSame(300.0, $this->precoCadastro('MA1'));
        self::assertSame(130.0, $this->precoCadastro('IMP'));

        // segunda atualização (próximo trimestre) só no MA1: a anterior continua valendo no meio
        $id2 = AtualizacaoPrecosService::enviar($this->veiculo('TV'), '2026-12-28', '', $this->planilha([['Sigla', 'Praça', 'Valor'], ['HORA', 'MA1', 'R$ 310,00']]));
        self::assertEquals(300.0, (float) AtualizacaoPrecosService::itens($id2)[0]['valor_anterior']);
        AtualizacaoPrecosService::aplicar($id2);
        self::assertSame(292.0, $this->unitHora('2026-12-01'));
        self::assertSame(300.0, $this->unitHora('2026-12-27'));
        self::assertSame(310.0, $this->unitHora('2026-12-28'));
        self::assertSame(2, (int) Database::value("SELECT COUNT(*) FROM precos_atualizacoes WHERE veiculo_id = ? AND situacao = 'aplicada'", [$this->veiculo('TV')]));
        self::assertSame(1, (int) Database::value("SELECT COUNT(*) FROM logs_auditoria WHERE acao = 'precos_planilha_aplicada' AND entidade_id = ?", [$id2]));
    }

    public function testImiranteAtualizaSeparadoEDescartarNaoMudaPreco(): void
    {
        $this->como('teste.admin');
        $vid = $this->veiculo('IMI');
        $antes = (new Catalogo())->formatos($vid, 2026)['IBB1']['preco'];
        self::assertSame(3210.0, $antes);
        $id = AtualizacaoPrecosService::enviar($vid, '2026-12-01', '', $this->planilha([['Sigla', 'Formato', 'Valor'], ['IBB1', 'Billboard', 'R$ 3.500,00'], ['IBAL', '', 169]]));
        $a = AtualizacaoPrecosService::obter($id);
        self::assertSame(1, (int) $a['qtd_alterados']);
        self::assertSame(1, (int) $a['qtd_iguais']);
        AtualizacaoPrecosService::descartar($id);
        self::assertSame('descartada', AtualizacaoPrecosService::obter($id)['situacao']);
        self::assertSame(3210.0, (new Catalogo())->formatos($vid, 2026)['IBB1']['preco']);
        self::assertFileExists(AtualizacaoPrecosService::arquivo($id)[0], 'arquivo descartado continua guardado');

        $id = AtualizacaoPrecosService::enviar($vid, '2026-12-01', '', $this->planilha([['Sigla', 'Formato', 'Valor'], ['IBB1', 'Billboard', 'R$ 3.500,00']]));
        AtualizacaoPrecosService::aplicar($id);
        self::assertSame(3500.0, (new Catalogo())->usarPrecosDe('2026-12-02')->formatos($vid, 2026)['IBB1']['preco']);
        self::assertSame(3210.0, (new Catalogo())->usarPrecosDe('2026-11-30')->formatos($vid, 2026)['IBB1']['preco']);
        self::assertSame(0, (int) Database::value("SELECT COUNT(*) FROM precos_atualizacoes WHERE veiculo_id = ? AND situacao = 'aplicada'", [$this->veiculo('TV')]), 'TV não foi tocada');
    }

    public function testListaNacionalDaGloboComMesDeExibicaoEAnoNovo(): void
    {
        $this->como('teste.admin');
        $cab = ['canal', 'mnemonico', 'nome_programa', 'horario_inicial', 'horario_final', 'dias_exibicao', 'data_compra', 'data_exibicao', 'abrangencia', 'preco_6s', 'preco_15s', 'preco_30s', 'preco_60s'];
        $linhas = [$cab];
        foreach (['2027-01-01' => 282, '2027-02-01' => 290] as $exib => $p) {
            $linhas[] = [1, 'HORA', 'Hora Um', 0.2083333, null, 'Seg/Ter/Qua/Qui/Sex', '2027-01-01', $exib, 'MA1', 0, $p / 2, $p, $p * 2];
            $linhas[] = [1, 'HORA', 'Hora Um', 0.2083333, null, 'Seg/Ter/Qua/Qui/Sex', '2027-01-01', $exib, 'POR', 0, 500, 981, 1962];
            $linhas[] = [1, 'BIGB', 'Big Brother Brasil', 0.9340278, null, 'Seg/Ter/Qua/Qui/Sex/Sáb/Dom', '2027-01-01', $exib, 'MA1', 0, 3755.25, $exib === '2027-01-01' ? 5007 : 5107, 10014];
            $linhas[] = [1, 'BIGB', 'Big Brother Brasil', 0.9340278, null, 'Seg/Ter/Qua/Qui/Sex/Sáb/Dom', '2027-01-01', $exib, 'IMP', 0, 900, 1200, 2400];
            $linhas[] = [1, 'XYZ', '', null, null, null, '2027-01-01', $exib, 'MA1', 0, 1, 2, 4];
        }
        $id = AtualizacaoPrecosService::enviar($this->veiculo('TV'), '01/01/2027', 'Globo jan/2027', $this->planilha($linhas));
        $a = AtualizacaoPrecosService::obter($id);
        $itens = AtualizacaoPrecosService::itens($id);
        self::assertCount(1, $itens, 'só HORA MA1: POR é praça de outra afiliada e BIGB entra como programa novo');
        self::assertEquals(282.0, (float) $itens[0]['valor_novo'], 'preço do 30" do mês da vigência (janeiro), não o de fevereiro');
        self::assertEquals(292.0, (float) $itens[0]['valor_anterior'], 'antes valia a tabela de dezembro/2026, copiada para 2027');
        $novos = AtualizacaoPrecosService::programasNovos($a);
        self::assertCount(1, $novos);
        self::assertSame(['BIGB', 'Big Brother Brasil', 'Seg/Ter/Qua/Qui/Sex/Sáb/Dom', '22:25', 0.75], [$novos[0]['sigla'], $novos[0]['nome'], $novos[0]['dias'], $novos[0]['faixa'], $novos[0]['indice_15s']]);
        self::assertEqualsCanonicalizing(['MA1' => 5007, 'IMP' => 1200], array_column($novos[0]['precos'], 'valor', 'codigo'), 'preço de janeiro, mês da vigência');
        self::assertSame(1, (int) $a['qtd_nao_encontrados'], 'XYZ sem nome não vira programa');
        self::assertFalse((bool) Database::value("SELECT id FROM programas WHERE sigla = 'BIGB'"), 'só cadastra ao aplicar');
        $avisos = implode(' ', json_decode((string) $a['avisos'], true));
        self::assertStringContainsString('criadas a partir das de 2026', $avisos);
        self::assertStringContainsString('mês de exibição', $avisos);
        self::assertStringContainsString('POR', $avisos);
        self::assertSame(0, (int) Database::value('SELECT COUNT(*) FROM tabelas_precos WHERE ano_vigencia = 2027 AND veiculo_id <> ?', [$this->veiculo('TV')]), 'só a TV ganha tabela de 2027');

        AtualizacaoPrecosService::aplicar($id);
        $unit = function (string $emissao): float {
            $S = $this->estadoBase('TV', ['emissao' => $emissao, 'ini' => '2027-01-04', 'fim' => '2027-01-31']);
            $S['ins'] = [['s' => 'HORA', 'dur' => 30, 'gm' => ['2027-01' => ['5' => 1]]]];
            return (new CalculadoraPi(new ContextoCalculo(new Catalogo())))->calcular($S)['ins'][0]['unit'];
        };
        self::assertSame(292.0, $unit('2026-12-31'), 'comprado até 31/12: preço atual, mesmo veiculando em janeiro');
        self::assertSame(282.0, $unit('2027-01-01'), 'comprado a partir de 01/01/2027: tabela nova');
        $bbb = Database::first("SELECT * FROM programas WHERE veiculo_id = ? AND sigla = 'BIGB'", [$this->veiculo('TV')]);
        self::assertSame(['Big Brother Brasil', 'DIÁRIO', 127, '22:25', '0.7500'], [$bbb['nome'], $bbb['dias_exibicao'], (int) $bbb['dias_mascara'], $bbb['faixa_horaria'], (string) $bbb['indice_15s']]);
        $S = $this->estadoBase('TV', ['emissao' => '2027-01-02', 'ini' => '2027-01-04', 'fim' => '2027-01-31']);
        $S['ins'] = [['s' => 'BIGB', 'dur' => 30, 'gm' => ['2027-01' => ['5' => 1]]], ['s' => 'BIGB', 'dur' => 15, 'gm' => ['2027-01' => ['6' => 1]]]];
        $R = (new CalculadoraPi(new ContextoCalculo(new Catalogo())))->calcular($S);
        self::assertSame([5007.0, 3755.25], [$R['ins'][0]['unit'], $R['ins'][1]['unit']], 'programa novo já vende, com o índice do 15" da planilha');
        self::assertSame(3, (int) Database::value('SELECT COUNT(*) FROM precos_atualizacao_itens WHERE atualizacao_id = ?', [$id]), 'histórico guarda também os preços do programa novo');

        // reenviar a mesma planilha depois de aplicada: nada muda e o programa não é duplicado
        $id2 = AtualizacaoPrecosService::enviar($this->veiculo('TV'), '01/01/2027', '', $this->planilha($linhas));
        $a2 = AtualizacaoPrecosService::obter($id2);
        self::assertSame([0, 0], [(int) $a2['qtd_alterados'], (int) $a2['qtd_novos']]);
        self::assertSame([], AtualizacaoPrecosService::programasNovos($a2));
    }

    public function testPlanilhaVaziaDoPowerBiExplicaOQueFazer(): void
    {
        $this->como('teste.admin');
        try {
            AtualizacaoPrecosService::enviar($this->veiculo('TV'), '2026-12-20', '', $this->planilha([]));
            self::fail('deveria recusar');
        } catch (BusinessException $e) {
            self::assertStringContainsString('Power BI', $e->getMessage());
        }
        self::assertSame(0, (int) Database::value('SELECT COUNT(*) FROM precos_atualizacoes'));
    }

    public function testPlanilhaModeloVoltaSemMudancas(): void
    {
        $this->como('teste.admin');
        foreach (['TV', 'FM', 'IMI'] as $pref) {
            [$path] = AtualizacaoPrecosService::modelo($this->veiculo($pref), 2026);
            $this->arquivos[] = $path;
            $copia = tempnam(sys_get_temp_dir(), 'md') . '.xlsx';
            copy($path, $copia);
            $this->arquivos[] = $copia;
            $id = AtualizacaoPrecosService::enviar($this->veiculo($pref), '2026-12-20', '', ['name' => 'modelo.xlsx', 'tmp_name' => $copia, 'error' => UPLOAD_ERR_OK]);
            $a = AtualizacaoPrecosService::obter($id);
            self::assertGreaterThan(0, (int) $a['qtd_iguais'], $pref);
            self::assertSame(0, (int) $a['qtd_alterados'] + (int) $a['qtd_novos'], "{$pref}: modelo devolvido sem edição não muda nada");
            self::assertSame(0, (int) $a['qtd_nao_encontrados'], $pref . ' ' . (string) $a['nao_encontrados']);
        }
    }

    public function testEdicaoManualDepoisDaPlanilhaValeDeHojeEmDiante(): void
    {
        $this->como('teste.admin');
        $tab = (int) Database::value("SELECT id FROM tabelas_precos WHERE veiculo_id = 1 AND codigo = 'MA1' AND ano_vigencia = 2026");
        $pid = (int) Database::value("SELECT id FROM programas WHERE veiculo_id = 1 AND sigla = 'HORA'");
        PrecosVigencia::gravar($tab, $pid, null, 'base_30s', null, '2026-12-01', 300.0, 292.0, null, null);
        self::assertSame(292.0, PrecosVigencia::valorEm($tab, $pid, null, 'base_30s', null, '2026-11-30'));
        self::assertSame(300.0, PrecosVigencia::valorEm($tab, $pid, null, 'base_30s', null, '2026-12-01'));
        self::assertTrue(PrecosVigencia::temVigencia($tab, $pid, null, 'base_30s', null));
    }
}
