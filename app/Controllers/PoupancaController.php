<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\HttpException;
use App\Core\Request;
use App\Core\Response;
use App\Services\Auth;
use App\Services\PoupancaService;

/** Gestão › Poupança de mídia: saldo por cliente e ano, PIs abatidas e revalidação do resíduo para o ano seguinte. */
final class PoupancaController extends Controller
{
    public function index(Request $r): Response
    {
        $ano = $r->int('ano') ?: (int) date('Y');
        $cliente = $r->str('cliente');
        return $this->view('poupanca/index', [
            'titulo' => 'Poupança de mídia', 'ano' => $ano, 'cliente' => $cliente,
            'linhas' => PoupancaService::listar($ano, $cliente),
            'pendentes' => Auth::can('poupanca.aprovar_residuo') ? \App\Core\Database::all("SELECT * FROM poupanca_residuos WHERE situacao = 'pendente' ORDER BY solicitado_em") : [],
        ]);
    }

    public function ver(Request $r): Response
    {
        $doc = PoupancaService::documento($r->str('doc')) ?? throw new HttpException(404);
        $ano = $r->int('ano') ?: (int) date('Y');
        $pis = PoupancaService::pis($doc, $ano);
        $saldo = PoupancaService::saldo($doc, $ano);
        if (!$pis && !$saldo['tem'] && !PoupancaService::residuo($doc, $ano - 1)) {
            throw new HttpException(404, 'Este cliente não tem poupança de mídia nesse ano.');
        }
        $cliente = $pis ? '' : (string) (PoupancaService::residuo($doc, $ano - 1)['cliente_razao'] ?? '');
        $cliente = $cliente ?: (string) \App\Core\Database::value('SELECT cliente_razao FROM pis WHERE cliente_documento = ? ORDER BY id DESC LIMIT 1', [$doc]);
        return $this->view('poupanca/ver', [
            'titulo' => 'Poupança de mídia · ' . $cliente, 'doc' => $doc, 'ano' => $ano, 'cliente' => $cliente,
            'docFmt' => PoupancaService::formatarDocumento($doc), 'saldo' => $saldo, 'pis' => $pis,
            'residuo' => PoupancaService::residuo($doc, $ano), 'residuoAnterior' => PoupancaService::residuo($doc, $ano - 1),
            'podePedir' => PoupancaService::podePedirResiduo($ano),
        ]);
    }

    public function pedirResiduo(Request $r): Response
    {
        $doc = PoupancaService::documento($r->str('doc')) ?? throw new HttpException(404);
        $ano = $r->int('ano');
        PoupancaService::pedirResiduo($doc, $ano, $r->str('justificativa'));
        return $this->voltar(PoupancaService::link($doc, $ano), 'Revalidação do resíduo pedida. A diretoria foi avisada.');
    }

    public function decidirResiduo(Request $r): Response
    {
        $id = $this->id($r);
        $aprovar = $r->str('decisao') === 'aprovar';
        PoupancaService::decidirResiduo($id, $aprovar, $r->str('observacao'));
        $res = \App\Core\Database::first('SELECT cliente_documento, ano_origem FROM poupanca_residuos WHERE id = ?', [$id]);
        return $this->voltar(PoupancaService::link((string) $res['cliente_documento'], (int) $res['ano_origem']), $aprovar ? 'Resíduo aprovado: vira crédito no ano seguinte.' : 'Resíduo recusado.');
    }
}
