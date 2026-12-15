<?php
/** @var list<array<string,mixed>> $linhas */
$tot = ['credito' => 0.0, 'consumido' => 0.0, 'saldo' => 0.0];
foreach ($linhas as $l) {
    foreach ($tot as $k => $_) {
        $tot[$k] += (float) $l[$k];
    }
}
$resTxt = ['pendente' => 'resíduo aguardando aprovação', 'aprovado' => 'resíduo aprovado para o ano seguinte', 'recusado' => 'resíduo recusado'];
?>
<div class="page-head">
    <div><h1>Poupança de mídia</h1>
        <p>O cliente deposita um valor (ex.: por mês) e cada PI dele é abatida do saldo. A poupança fecha no ano; o que sobrar só passa para o ano seguinte com revalidação aprovada.</p></div>
    <div class="actions">
        <?php if (can('pis.criar')): ?><a class="btn btn-primary" href="<?= e(url('/pis/nova')) ?>"><i class="bi bi-piggy-bank"></i> Nova PI de poupança</a><?php endif; ?>
    </div>
</div>

<?php if ($pendentes): ?>
<div class="alert alert-warning"><i class="bi bi-hourglass-split"></i><div><b><?= count($pendentes) ?> resíduo(s) aguardando sua aprovação:</b>
    <?php foreach ($pendentes as $p): ?><a href="<?= e(url(\App\Services\PoupancaService::link((string) $p['cliente_documento'], (int) $p['ano_origem']))) ?>"><?= e($p['cliente_razao'] ?? $p['cliente_documento']) ?> (<?= (int) $p['ano_origem'] ?>: <?= e(moeda($p['valor'])) ?>)</a><?php if ($p !== end($pendentes)): ?> · <?php endif; ?><?php endforeach; ?>
</div></div>
<?php endif; ?>

<form class="filters" method="get" action="<?= e(url('/poupancas')) ?>">
    <div class="row g-2 align-items-end">
        <div class="col-auto"><label class="form-label" for="ano">Ano</label><input class="form-control form-control-sm" type="number" id="ano" name="ano" min="2020" max="2100" value="<?= (int) $ano ?>" style="width:7rem"></div>
        <div class="col-12 col-md-4"><label class="form-label" for="cliente">Cliente</label><input class="form-control form-control-sm" id="cliente" name="cliente" value="<?= e($cliente) ?>" placeholder="Razão social ou CNPJ/CPF"></div>
        <div class="col-auto"><button class="btn btn-primary btn-sm" type="submit"><i class="bi bi-funnel"></i> Filtrar</button></div>
    </div>
</form>

<div class="row row-cols-1 row-cols-md-3 g-3 mb-3">
    <div class="col"><div class="kpi"><span class="kpi-icon"><i class="bi bi-piggy-bank"></i></span><div class="kpi-label">Crédito em <?= (int) $ano ?></div><div class="kpi-value"><?= e(moeda($tot['credito'])) ?></div><div class="kpi-sub">contratações aprovadas + resíduos aprovados</div></div></div>
    <div class="col"><div class="kpi"><span class="kpi-icon"><i class="bi bi-cart-check"></i></span><div class="kpi-label">Usado</div><div class="kpi-value"><?= e(moeda($tot['consumido'])) ?></div><div class="kpi-sub">PIs abatidas (de Enviada em diante)</div></div></div>
    <div class="col"><div class="kpi kpi-ok"><span class="kpi-icon"><i class="bi bi-wallet2"></i></span><div class="kpi-label">Saldo</div><div class="kpi-value"><?= e(moeda($tot['saldo'])) ?></div><div class="kpi-sub"><?= count($linhas) ?> cliente(s)</div></div></div>
</div>

<div class="table-card"><div class="table-responsive"><table class="table table-sm mb-0">
    <thead><tr><th>Cliente</th><th class="num">Por mês</th><th class="num">Crédito</th><th class="num">Usado</th><th class="num">Saldo</th><th>Resíduo</th><th></th></tr></thead>
    <tbody>
    <?php if (!$linhas): ?><tr><td colspan="7" class="small-muted p-3">Nenhuma poupança de mídia em <?= (int) $ano ?>. Para criar, gere uma PI com a opção “PI de poupança de mídia” na etapa 1.</td></tr><?php endif; ?>
    <?php foreach ($linhas as $l): ?>
        <tr>
            <td><b><?= e($l['cliente']) ?></b><div class="small-muted"><?= e($l['documento_formatado']) ?></div></td>
            <td class="num"><?= $l['mensal'] !== null ? e(moeda($l['mensal'])) : '—' ?></td>
            <td class="num"><?= e(moeda($l['credito'])) ?><?php if ($l['a_aprovar'] > 0): ?><div class="small-muted">+ <?= e(moeda($l['a_aprovar'])) ?> na Conferência</div><?php endif; ?><?php if ($l['residuo_anterior'] > 0): ?><div class="small-muted">inclui <?= e(moeda($l['residuo_anterior'])) ?> de <?= $l['ano'] - 1 ?></div><?php endif; ?></td>
            <td class="num"><?= e(moeda($l['consumido'])) ?></td>
            <td class="num fw-semibold<?= $l['saldo'] < 0 ? ' text-red' : '' ?>"><?= e(moeda($l['saldo'])) ?></td>
            <td class="small"><?= $l['residuo'] ? e($resTxt[$l['residuo']['situacao']] . ' (' . moeda($l['residuo']['valor']) . ')') : '<span class="small-muted">—</span>' ?></td>
            <td class="text-end"><a class="btn btn-light btn-sm" href="<?= e(url(\App\Services\PoupancaService::link($l['documento'], $l['ano']))) ?>">Abrir</a></td>
        </tr>
    <?php endforeach; ?>
    </tbody>
</table></div></div>
