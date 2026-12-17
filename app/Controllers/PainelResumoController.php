<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Request;
use App\Core\Response;
use App\Services\PainelResumoService;

/** /dashboard — sugestão de painel resumido, em paralelo ao painel atual (/), para comparação. */
final class PainelResumoController extends Controller
{
    public function index(Request $r): Response
    {
        $mes = PainelResumoService::mes($r->str('mes'));
        return $this->view('dashboard/resumo', [
            'titulo' => 'Painel resumido',
            'mes' => $mes,
            'd' => PainelResumoService::resumo($mes),
            'mesAnterior' => date('Y-m', strtotime($mes . '-01 -1 month')),
            'mesSeguinte' => date('Y-m', strtotime($mes . '-01 +1 month')),
        ]);
    }
}
