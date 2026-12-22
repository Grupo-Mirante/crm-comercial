<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Database;
use App\Core\Request;
use App\Core\Response;
use App\Services\Precos\AtualizacaoPrecosService;

/**
 * Atualização da tabela de preços por planilha, separada por veículo, com histórico (quando, quem, qual veículo,
 * vigente desde) e o arquivo original guardado para auditoria.
 */
final class PrecosAtualizacaoController extends Controller
{
    public function index(Request $r): Response
    {
        $veiculos = Database::all(
            "SELECT v.id, v.nome, v.tipo,
                    (SELECT a.id FROM precos_atualizacoes a WHERE a.veiculo_id = v.id AND a.situacao = 'aplicada' ORDER BY a.vigente_desde DESC, a.id DESC LIMIT 1) AS ultima_id
               FROM veiculos v WHERE v.ativo = 1 ORDER BY v.ordem, v.id"
        );
        foreach ($veiculos as &$v) {
            $v['ultima'] = $v['ultima_id'] ? AtualizacaoPrecosService::obter((int) $v['ultima_id']) : null;
            $v['pendentes'] = (int) Database::value("SELECT COUNT(*) FROM precos_atualizacoes WHERE veiculo_id = ? AND situacao = 'rascunho'", [(int) $v['id']]);
        }
        unset($v);
        $filtro = $r->int('veiculo');
        $hist = $this->paginar(
            'SELECT a.*, v.nome AS veiculo, ue.nome AS enviado_por_nome, ua.nome AS aplicado_por_nome
               FROM precos_atualizacoes a JOIN veiculos v ON v.id = a.veiculo_id JOIN usuarios ue ON ue.id = a.enviado_por LEFT JOIN usuarios ua ON ua.id = a.aplicado_por'
            . ($filtro ? ' WHERE a.veiculo_id = :veiculo' : ''),
            $filtro ? ['veiculo' => $filtro] : [],
            'a.enviado_em DESC, a.id DESC',
            $r
        );
        return $this->view('cadastros/precos_atualizacoes', ['titulo' => 'Atualizar preços por planilha', 'veiculos' => $veiculos, 'hist' => $hist, 'filtro' => $filtro]);
    }

    public function enviar(Request $r): Response
    {
        $id = AtualizacaoPrecosService::enviar($r->int('veiculo_id'), $r->str('vigente_desde'), $r->str('observacao'), (array) ($r->files['planilha'] ?? []));
        return $this->voltar('/cadastros/precos/atualizacoes/' . $id, 'Planilha lida. Confira o que muda e clique em "Aplicar" para valer.', 'info');
    }

    public function ver(Request $r): Response
    {
        $id = $this->id($r);
        $a = AtualizacaoPrecosService::obter($id);
        return $this->view('cadastros/precos_atualizacao', [
            'titulo' => 'Atualização de preços · ' . $a['veiculo'],
            'a' => $a,
            'itens' => AtualizacaoPrecosService::itens($id),
            'naoEncontrados' => array_values(array_filter(json_decode((string) ($a['nao_encontrados'] ?? ''), true) ?: [], fn ($n) => empty($n['criar']))),
            'programasNovos' => AtualizacaoPrecosService::programasNovos($a),
            'avisos' => json_decode((string) ($a['avisos'] ?? ''), true) ?: [],
        ]);
    }

    public function aplicar(Request $r): Response
    {
        $id = $this->id($r);
        $n = AtualizacaoPrecosService::aplicar($id);
        $a = AtualizacaoPrecosService::obter($id);
        return $this->voltar('/cadastros/precos/atualizacoes/' . $id, "{$n} preços de {$a['veiculo']} atualizados. PIs emitidas a partir de " . data_br($a['vigente_desde']) . ' usam a nova tabela.');
    }

    public function descartar(Request $r): Response
    {
        $id = $this->id($r);
        AtualizacaoPrecosService::descartar($id);
        return $this->voltar('/cadastros/precos/atualizacoes/' . $id, 'Atualização descartada. Nenhum preço mudou; o arquivo continua guardado no histórico.', 'info');
    }

    public function arquivo(Request $r): Response
    {
        [$path, $a] = AtualizacaoPrecosService::arquivo($this->id($r));
        return Response::download($path, (string) $a['arquivo_nome'], (string) $a['arquivo_mime']);
    }

    public function modelo(Request $r): Response
    {
        [$path, $nome] = AtualizacaoPrecosService::modelo($r->int('veiculo'), $r->int('ano') ?: null);
        return Response::download($path, $nome, 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet', true);
    }
}
