<?php
/** @var array<string,mixed> $res */
$T = $res['totais'];
$q = fn (array $x = []) => url('/faturamento-possivel', $x + ['veiculo' => $vid, 'mes' => $mes]);
$qtd = fn (float|int $v) => abs($v - round($v)) < 0.05 ? numero($v) : numero($v, 1);
$pct = fn (float $v) => number_format($v * 100, 0, ',', '.') . '%';
?>
<div class="page-head">
    <div><h1>Faturamento possível</h1>
        <p>Quanto o veículo pode faturar no mês com as cotas à venda, quanto já faturou e quanto falta.</p></div>
    <div class="actions">
        <?php if (can('cadastros.gerenciar') && !$editar): ?><a class="btn btn-outline-primary" href="<?= e($q(['editar' => 1])) ?>"><i class="bi bi-pencil"></i> Cotas à venda</a><?php endif; ?>
        <button class="btn btn-light" type="button" data-print><i class="bi bi-printer"></i> Imprimir</button>
    </div>
</div>

<form class="filters" method="get" action="<?= e(url('/faturamento-possivel')) ?>">
    <div class="row g-2 align-items-end">
        <div class="col-12 col-md-auto"><label class="form-label d-block">Veículo</label><div class="btn-group btn-group-sm flex-wrap" role="group" aria-label="Veículo">
            <?php foreach ($veiculos as $v): ?><a class="btn <?= (int) $v['id'] === $vid ? 'btn-primary' : 'btn-outline-primary' ?>" href="<?= e(url('/faturamento-possivel', ['veiculo' => $v['id'], 'mes' => $mes])) ?>"><?= e($v['nome']) ?></a><?php endforeach; ?>
        </div><input type="hidden" name="veiculo" value="<?= (int) $vid ?>"></div>
        <div class="col-auto"><label class="form-label" for="mes">Mês</label>
            <div class="input-group input-group-sm">
                <a class="btn btn-outline-secondary" href="<?= e($q(['mes' => $mesAnterior])) ?>" title="Mês anterior" aria-label="Mês anterior"><i class="bi bi-chevron-left"></i></a>
                <input class="form-control form-control-sm" type="month" id="mes" name="mes" value="<?= e($mes) ?>" data-autosubmit>
                <a class="btn btn-outline-secondary" href="<?= e($q(['mes' => $mesSeguinte])) ?>" title="Mês seguinte" aria-label="Mês seguinte"><i class="bi bi-chevron-right"></i></a>
            </div></div>
        <div class="col-auto"><button class="btn btn-primary btn-sm" type="submit"><i class="bi bi-funnel"></i> Atualizar</button></div>
    </div>
</form>

<h2 class="mb-2"><?= e($res['veiculo']['nome']) ?> · <?= e($res['mes']['label']) ?></h2>

<?php if ($res['sem_cotas']): ?>
    <div class="alert alert-info"><i class="bi bi-info-circle"></i><div>Nenhuma cota à venda cadastrada para este veículo.
        <?= can('cadastros.gerenciar') ? 'Use o botão <b>Cotas à venda</b> para informar quantas cotas de cada formato ou patrocínio existem por mês.' : 'Peça ao administrador para cadastrar as cotas à venda.' ?>
        As vendas do mês aparecem abaixo em “outras vendas”.</div></div>
<?php endif; ?>
<?php if ($res['sem_preco']): ?>
    <div class="alert alert-warning"><i class="bi bi-exclamation-triangle"></i><div>Sem valor de cota (fora do possível e do que falta): <?= e(implode('; ', $res['sem_preco'])) ?>. Informe o valor de referência em <b>Cotas à venda</b>.</div></div>
<?php endif; ?>

<div class="row row-cols-2 row-cols-lg-4 g-3 mb-3">
    <div class="col"><div class="kpi"><span class="kpi-icon"><i class="bi bi-bullseye"></i></span><div class="kpi-label">Pode faturar no mês</div><div class="kpi-value"><?= e(moeda($T['possivel'])) ?></div><div class="kpi-sub"><?= numero($T['cotas']) ?> cota(s) à venda × valor da cota</div></div></div>
    <div class="col"><div class="kpi kpi-ok"><span class="kpi-icon"><i class="bi bi-check2-circle"></i></span><div class="kpi-label">Já faturou (cotas)</div><div class="kpi-value"><?= e(moeda($T['faturado'])) ?></div><div class="kpi-sub"><?= e($qtd($T['vendidas'])) ?> cota(s) em PIs aprovadas</div></div></div>
    <div class="col"><div class="kpi<?= $T['falta'] > 0 ? ' kpi-alert' : '' ?>"><span class="kpi-icon"><i class="bi bi-hourglass-split"></i></span><div class="kpi-label">Falta faturar</div><div class="kpi-value"><?= e(moeda($T['falta'])) ?></div><div class="kpi-sub"><?= e($qtd($T['livres'])) ?> cota(s) livre(s) · ocupação <?= e($pct($T['ocupacao'])) ?></div></div></div>
    <div class="col"><div class="kpi"><span class="kpi-icon"><i class="bi bi-clipboard-check"></i></span><div class="kpi-label">Em conferência</div><div class="kpi-value"><?= e(moeda($T['em_conferencia'])) ?></div><div class="kpi-sub"><?= e($qtd($T['em_conf_qtd'])) ?> cota(s) em PIs ainda não aprovadas</div></div></div>
</div>

<div class="table-card mb-3"><table class="table table-sm mb-0">
    <tbody>
        <tr><td>Pode faturar com as cotas</td><td class="num"><?= e(moeda($T['possivel'])) ?></td></tr>
        <tr><td class="ps-4">− Já faturado (PIs aprovadas)</td><td class="num"><?= e(moeda($T['faturado'])) ?></td></tr>
        <tr><td class="ps-4">− Em conferência</td><td class="num"><?= e(moeda($T['em_conferencia'])) ?></td></tr>
        <tr><td class="ps-4">− Descontos e bonificações nas cotas vendidas<?= $T['diferenca'] < 0 ? ' (negativo: vendido acima da tabela ou além das cotas)' : '' ?></td><td class="num"><?= e(moeda($T['diferenca'])) ?></td></tr>
        <tr class="fw-semibold bg-soft"><td>= Falta faturar (cotas livres × valor)</td><td class="num"><?= e(moeda($T['falta'])) ?></td></tr>
        <tr><td>Outras vendas do mês, fora das cotas (aprovadas)<?= $T['outras_em_conferencia'] > 0 ? ' · mais ' . e(moeda($T['outras_em_conferencia'])) . ' em conferência' : '' ?></td><td class="num"><?= e(moeda($T['outras_faturado'])) ?></td></tr>
        <tr class="fw-semibold"><td>Total já faturado no mês pelo veículo</td><td class="num"><?= e(moeda($T['faturado_total'])) ?></td></tr>
    </tbody>
</table></div>

<?php if ($editar): ?>
<form method="post" action="<?= e(url('/faturamento-possivel/cotas')) ?>"><?= csrf_field() ?>
    <input type="hidden" name="veiculo" value="<?= (int) $vid ?>"><input type="hidden" name="mes" value="<?= e($mes) ?>">
    <h2 class="mb-2">Cotas à venda</h2>
    <p class="small-muted">Quantas cotas de cada item o veículo põe à venda. Nos formatos mensais é quantas existem ao mesmo tempo (ex.: 5 Maxiboards). Nos demais (unidade, diária, pacote) escolha se o limite vale <b>por dia</b> (ex.: 5 publieditoriais por dia) ou <b>por mês</b>.
        Vazio = sem limite e fora do cálculo (ex.: CPM). O limite trava a venda nas PIs.
        O valor da cota é o preço da tabela de <?= (int) substr($mes, 0, 4) ?>; preencha o valor de referência só quando ele for outro (ex.: “valor sob consulta”).</p>
    <div class="table-card mb-3"><div class="table-responsive"><table class="table table-sm">
        <thead><tr><th>Sigla</th><th>Item</th><th>Cobrança</th><th>Observação</th><th class="num">Preço de tabela</th><th class="num" style="width:7rem">Cotas</th><th style="width:8rem">Limite vale</th><th class="num" style="width:10rem">Valor de referência</th></tr></thead>
        <tbody>
         <?php if (!$inventario): ?><tr><td colspan="8" class="small-muted p-3">Este veículo não tem formatos digitais nem cotas de patrocínio cadastrados.</td></tr><?php endif; ?>
        <?php foreach ($inventario as $i): ?><tr>
            <td><b><?= e($i['sigla']) ?></b></td><td class="small"><?= e($i['nome']) ?></td><td class="small"><?= e($i['modelo']) ?></td><td class="small small-muted"><?= e($i['observacao']) ?></td>
            <td class="num"><?= $i['valor_tabela'] !== null ? e(moeda($i['valor_tabela'])) : '<span class="small-muted">sem preço</span>' ?></td>
            <td><input class="form-control form-control-sm text-end" type="number" min="0" max="9999" step="1" name="cotas[<?= e($i['tipo']) ?>][<?= (int) $i['id'] ?>]" value="<?= $i['cotas'] !== null ? (int) $i['cotas'] : '' ?>" aria-label="Cotas de <?= e($i['sigla']) ?>"></td>
            <td><?php if ($i['tipo'] === 'formato' && $i['modelo'] !== 'Mensal'): ?><select class="form-select form-select-sm" name="por[formato][<?= (int) $i['id'] ?>]" aria-label="Limite de <?= e($i['sigla']) ?> vale por">
                <option value="mes"<?= $i['por'] === 'mes' ? ' selected' : '' ?>>por mês</option><option value="dia"<?= $i['por'] === 'dia' ? ' selected' : '' ?>>por dia</option></select>
                <?php else: ?><span class="small small-muted">ao mesmo tempo</span><?php endif; ?></td>
            <td><input class="form-control form-control-sm text-end" type="text" inputmode="decimal" name="valor[<?= e($i['tipo']) ?>][<?= (int) $i['id'] ?>]" value="<?= $i['valor_ref'] !== null ? e(moeda($i['valor_ref'], false)) : '' ?>" placeholder="tabela" aria-label="Valor de referência de <?= e($i['sigla']) ?>"></td>
        </tr><?php endforeach; ?>
        </tbody></table></div></div>
    <div class="d-flex gap-2 mb-4"><button class="btn btn-primary" type="submit"><i class="bi bi-check2"></i> Salvar cotas</button><a class="btn btn-light" href="<?= e($q()) ?>">Cancelar</a></div>
</form>
<?php endif; ?>

<?php if ($res['itens']): ?>
<h2 class="mb-2">Por cota</h2>
<div class="table-card mb-3"><div class="table-responsive"><table class="table table-hover table-sm">
    <thead><tr><th>Sigla</th><th>Item</th><th class="num">Valor da cota</th><th class="num">Cotas</th><th class="num">Vendidas</th><th class="num">Em conf.</th><th class="num">Livres</th><th class="num">Pode faturar</th><th class="num">Faturado</th><th class="num">Falta faturar</th></tr></thead>
    <tbody>
    <?php foreach ($res['itens'] as $i): ?><tr>
        <td><b><?= e($i['sigla']) ?></b></td><td class="small"><?= e($i['nome']) ?><?= $i['valor_ref'] !== null ? ' <span class="small-muted">(valor de referência)</span>' : '' ?></td>
        <td class="num"><?= $i['valor'] !== null ? e(moeda($i['valor'])) : '—' ?></td><td class="num"><?= numero($i['cotas']) ?><?= $i['por'] === 'dia' ? '<div class="small small-muted">' . (int) $i['limite'] . ' por dia</div>' : '' ?></td>
        <td class="num"><?= e($qtd($i['vendidas'])) ?></td><td class="num"><?= $i['em_conf_qtd'] > 0 ? e($qtd($i['em_conf_qtd'])) : '—' ?></td>
        <td class="num<?= $i['livres'] > 0 ? ' fw-semibold' : '' ?>"><?= e($qtd($i['livres'])) ?></td>
        <td class="num"><?= e(moeda($i['possivel'])) ?></td><td class="num"><?= e(moeda($i['faturado'])) ?></td><td class="num"><?= e(moeda($i['falta'])) ?></td>
    </tr><?php endforeach; ?>
    </tbody>
    <tfoot><tr class="fw-semibold bg-soft"><td colspan="3">Total</td><td class="num"><?= numero($T['cotas']) ?></td><td class="num"><?= e($qtd($T['vendidas'])) ?></td><td class="num"><?= e($qtd($T['em_conf_qtd'])) ?></td><td class="num"><?= e($qtd($T['livres'])) ?></td>
        <td class="num"><?= e(moeda($T['possivel'])) ?></td><td class="num"><?= e(moeda($T['faturado'])) ?></td><td class="num"><?= e(moeda($T['falta'])) ?></td></tr></tfoot>
</table></div></div>
<?php endif; ?>

<h2 class="mb-2">PIs que ocupam o mês</h2>
<div class="table-card"><div class="table-responsive"><table class="table table-hover table-sm">
    <thead><tr><th>PI</th><th>Cliente</th><th>Situação</th><th class="num">Cotas no mês</th><th class="num">Valor nas cotas</th><th class="num">Outras vendas</th></tr></thead>
    <tbody>
    <?php if (!$res['pis']): ?><tr><td colspan="6"><div class="empty-state"><i class="bi bi-inbox"></i>Nenhuma PI aprovada ou em conferência ocupa este mês.</div></td></tr><?php endif; ?>
    <?php foreach ($res['pis'] as $p): ?><tr<?= $p['aprovada'] ? '' : ' class="small-muted"' ?>>
        <td><a href="<?= e(url('/pis/' . $p['id'])) ?>"><?= e($p['numero']) ?></a></td><td class="small"><?= e($p['cliente']) ?></td><td><?= selo($p['situacao']) ?></td>
        <td class="num"><?= $p['cotas'] > 0 ? e($qtd($p['cotas'])) : '—' ?></td><td class="num"><?= e(moeda($p['valor_cotas'])) ?></td><td class="num"><?= e(moeda($p['valor_outras'])) ?></td>
    </tr><?php endforeach; ?>
    </tbody>
</table></div></div>
<p class="small-muted mt-2">PIs que ocupam mais de um mês entram na proporção dos dias de cada mês (formatos mensais pela fração do mês, como na PI). Valores negociados, sem a comissão de agência. Canceladas e substituídas não entram.</p>
