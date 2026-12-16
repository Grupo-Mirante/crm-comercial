<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Database;
use App\Core\HttpException;
use App\Core\Request;
use App\Core\Response;
use App\Services\FaturamentoPossivelService;

/** Gestão › Faturamento possível: cotas à venda × valor, faturado e quanto falta, por veículo e mês. */
final class FaturamentoPossivelController extends Controller
{
    public function index(Request $r): Response
    {
        $veiculos = FaturamentoPossivelService::veiculos();
        $vid = $r->int('veiculo') ?: FaturamentoPossivelService::veiculoPadrao();
        if (!in_array($vid, array_map(fn ($v) => (int) $v['id'], $veiculos), true)) {
            throw new HttpException(404);
        }
        $mes = $r->str('mes');
        if (!preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', $mes)) {
            $mes = date('Y-m');
        }
        $res = FaturamentoPossivelService::calcular($vid, $mes);
        $editar = $r->str('editar') === '1' && can('cadastros.gerenciar');
        return $this->view('faturamento_possivel/index', [
            'titulo' => 'Faturamento possível', 'veiculos' => $veiculos, 'vid' => $vid, 'mes' => $mes, 'res' => $res, 'editar' => $editar,
            'inventario' => $editar ? FaturamentoPossivelService::inventario($vid, $mes) : [],
            'mesAnterior' => date('Y-m', strtotime($mes . '-01 -1 month')), 'mesSeguinte' => date('Y-m', strtotime($mes . '-01 +1 month')),
        ]);
    }

    public function salvarCotas(Request $r): Response
    {
        $vid = $r->int('veiculo');
        if (!Database::value('SELECT id FROM veiculos WHERE id = ?', [$vid])) {
            throw new HttpException(404);
        }
        $mes = preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', $r->str('mes')) ? $r->str('mes') : date('Y-m');
        $n = FaturamentoPossivelService::salvarCotas($vid, (array) $r->input('cotas', []), (array) $r->input('valor', []), (array) $r->input('por', []));
        return $this->voltar('/faturamento-possivel?' . http_build_query(['veiculo' => $vid, 'mes' => $mes]), $n ? "Cotas atualizadas ({$n} item(ns))." : 'Nenhuma alteração.');
    }
}
