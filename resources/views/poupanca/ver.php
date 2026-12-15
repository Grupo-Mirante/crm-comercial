<?php
/** @var array<string,mixed> $saldo */
$s = $saldo;
$link = fn (int $a) => url(\App\Services\PoupancaService::link($doc, $a));
$contr = array_values(array_filter($pis, fn ($p) => $p['poupanca'] === 'contratacao'));
$cons = array_values(array_filter($pis, fn ($p) => $p['poupanca'] === 'consumo'));
$naoConta = ['Rascunho', 'Cancelada', 'Substituída'];
?>
<div class="page-head">
    <div><h1><?= e($cliente) ?></h1><p><?= e($docFmt) ?> · poupança de mídia <?= (int) $ano ?></p></div>
    <div class="actions">
        <a class="btn btn-light btn-sm" href="<?= e($link($ano - 1)) ?>"><i class="bi bi-chevron-left"></i> <?= $ano - 1 ?></a>
        <a class="btn btn-light btn-sm" href="<?= e($link($ano + 1)) ?>"><?= $ano + 1 ?> <i class="bi bi-chevron-right"></i></a>
        <a class="btn btn-light btn-sm" href="<?= e(url('/poupancas', ['ano' => $ano])) ?>">Todas</a>
    </div>
</div>

<div class="row row-cols-2 row-cols-lg-4 g-3 mb-3">
    <div class="col"><div class="kpi"><span class="kpi-icon"><i class="bi bi-piggy-bank"></i></span><div class="kpi-label">Crédito</div><div class="kpi-value"><?= e(moeda($s['credito'])) ?></div><div class="kpi-sub">contratado <?= e(moeda($s['contratado'])) ?><?= $s['residuo_anterior'] > 0 ? ' + resíduo de ' . ($ano - 1) . ' ' . e(moeda($s['residuo_anterior'])) : '' ?></div></div></div>
    <div class="col"><div class="kpi"><span class="kpi-icon"><i class="bi bi-cart-check"></i></span><div class="kpi-label">Usado</div><div class="kpi-value"><?= e(moeda($s['consumido'])) ?></div><div class="kpi-sub"><?= count(array_filter($cons, fn ($p) => !in_array($p['situacao'], $naoConta, true))) ?> PI(s) abatida(s)</div></div></div>
    <div class="col"><div class="kpi kpi-ok"><span class="kpi-icon"><i class="bi bi-wallet2"></i></span><div class="kpi-label">Saldo</div><div class="kpi-value"><?= e(moeda($s['saldo'])) ?></div><div class="kpi-sub"><?= $s['residuo_transferido'] > 0 ? e(moeda($s['residuo_transferido'])) . ' passado para ' . ($ano + 1) : 'disponível para novas PIs' ?></div></div></div>
    <div class="col"><div class="kpi<?= $s['a_aprovar'] > 0 ? ' kpi-alert' : '' ?>"><span class="kpi-icon"><i class="bi bi-clipboard-check"></i></span><div class="kpi-label">Contratação na Conferência</div><div class="kpi-value"><?= e(moeda($s['a_aprovar'])) ?></div><div class="kpi-sub">vira crédito quando for aprovada</div></div></div>
</div>

<?php if ($residuoAnterior && $residuoAnterior['situacao'] === 'aprovado'): ?>
    <div class="alert alert-info"><i class="bi bi-arrow-right-circle"></i><div>Resíduo de <?= $ano - 1 ?> (<?= e(moeda($residuoAnterior['valor'])) ?>) revalidado por <?= e($residuoAnterior['decisor']) ?> em <?= e(data_hora_br($residuoAnterior['decidido_em'])) ?>: já está no crédito deste ano.</div></div>
<?php endif; ?>

<h2 class="mb-2">Resíduo para <?= $ano + 1 ?></h2>
<div class="card mb-3"><div class="card-body">
<?php $r = $residuo; ?>
<?php if ($r && $r['situacao'] === 'aprovado'): ?>
    <div class="text-success"><i class="bi bi-check-circle"></i> <?= e(moeda($r['valor'])) ?> aprovado por <?= e($r['decisor']) ?> em <?= e(data_hora_br($r['decidido_em'])) ?> para usar em <?= $ano + 1 ?>.<?= $r['observacao_decisao'] ? ' ' . e($r['observacao_decisao']) : '' ?></div>
<?php elseif ($r && $r['situacao'] === 'pendente'): ?>
    <p class="mb-2"><i class="bi bi-hourglass-split"></i> Revalidação de <b><?= e(moeda($r['valor'])) ?></b> pedida por <?= e($r['solicitante']) ?> em <?= e(data_hora_br($r['solicitado_em'])) ?><?= $r['justificativa'] ? ': “' . e($r['justificativa']) . '”' : '' ?>. Aguarda a diretoria.</p>
    <?php if (can('poupanca.aprovar_residuo')): ?>
    <form method="post" action="<?= e(url('/poupancas/residuo/' . $r['id'] . '/decidir')) ?>" class="row g-2 align-items-end"><?= csrf_field() ?>
        <div class="col-md-6"><label class="form-label" for="obsDec">Observação (obrigatória para recusar)</label><input class="form-control" id="obsDec" name="observacao" maxlength="500"></div>
        <div class="col-auto"><button class="btn btn-success" name="decisao" value="aprovar" type="submit"><i class="bi bi-check2"></i> Aprovar para <?= $ano + 1 ?></button></div>
        <div class="col-auto"><button class="btn btn-outline-danger" name="decisao" value="recusar" type="submit"><i class="bi bi-x"></i> Recusar</button></div>
        <div class="col-12 small-muted">Ao aprovar, passa para <?= $ano + 1 ?> o saldo do momento (se alguma PI usou parte depois do pedido, vale o que sobrou).</div>
    </form>
    <?php endif; ?>
<?php else: ?>
    <?php if ($r && $r['situacao'] === 'recusado'): ?><p class="text-red mb-2"><i class="bi bi-x-circle"></i> Recusado por <?= e($r['decisor']) ?> em <?= e(data_hora_br($r['decidido_em'])) ?>: <?= e($r['observacao_decisao']) ?></p><?php endif; ?>
    <?php if ($s['saldo'] < 0.01): ?>
        <p class="small-muted mb-0">Sem resíduo: o saldo de <?= (int) $ano ?> está zerado.</p>
    <?php elseif (!$podePedir): ?>
        <p class="small-muted mb-0">A poupança de <?= (int) $ano ?> ainda está em uso. O saldo que sobrar (hoje <?= e(moeda($s['saldo'])) ?>) pode ser revalidado para <?= $ano + 1 ?> a partir de dezembro; sem aprovação, ele não passa para o ano seguinte.</p>
    <?php else: ?>
        <form method="post" action="<?= e(url('/poupancas/residuo')) ?>" class="row g-2 align-items-end"><?= csrf_field() ?>
            <input type="hidden" name="doc" value="<?= e($doc) ?>"><input type="hidden" name="ano" value="<?= (int) $ano ?>">
            <div class="col-md-8"><label class="form-label" for="just">Sobraram <b><?= e(moeda($s['saldo'])) ?></b>. Justificativa para usar em <?= $ano + 1 ?></label><input class="form-control" id="just" name="justificativa" maxlength="500" placeholder="Ex.: campanha de verão adiada para janeiro"></div>
            <div class="col-auto"><button class="btn btn-primary" type="submit"><i class="bi bi-send"></i> Pedir revalidação</button></div>
        </form>
    <?php endif; ?>
<?php endif; ?>
</div></div>

<?php foreach ([['Contratação (depósitos)', $contr], ['PIs abatidas da poupança', $cons]] as [$tit, $lista]): ?>
<h2 class="mb-2"><?= e($tit) ?></h2>
<div class="table-card mb-3"><div class="table-responsive"><table class="table table-sm mb-0">
    <thead><tr><th>PI</th><th>Veículo</th><th>Período</th><th>Título</th><th>Executivo</th><th>Situação</th><th class="num">Valor</th></tr></thead>
    <tbody>
    <?php if (!$lista): ?><tr><td colspan="7" class="small-muted p-3">Nenhuma.</td></tr><?php endif; ?>
    <?php foreach ($lista as $p): $ver = \App\Services\Auth::podeVerPi($p); ?>
        <tr class="<?= in_array($p['situacao'], $naoConta, true) || ($p['poupanca'] === 'contratacao' && !in_array($p['situacao'], \App\Services\PoupancaService::SITUACOES_CREDITO, true)) ? 'text-muted' : '' ?>">
            <td><?= $ver ? '<a href="' . e(url('/pis/' . $p['id'])) . '"><b>' . e($p['numero']) . '</b></a>' : '<b>' . e($p['numero']) . '</b>' ?></td>
            <td><?= e($p['veiculo']) ?></td>
            <td class="small"><?= e(data_br($p['data_inicio'])) ?> a <?= e(data_br($p['data_fim'])) ?></td>
            <td class="small"><?= e($p['poupanca'] === 'contratacao' && $p['poupanca_mensal'] !== null ? moeda($p['poupanca_mensal']) . ' × ' . (int) $p['poupanca_meses'] . ' mês(es)' : (string) $p['titulo']) ?></td>
            <td class="small"><?= e($p['executivo']) ?></td>
            <td><?= selo($p['situacao']) ?></td>
            <td class="num"><?= e(moeda($p['valor_negociado'])) ?></td>
        </tr>
    <?php endforeach; ?>
    </tbody>
</table></div></div>
<?php endforeach; ?>
<p class="small-muted">Contratação vale como crédito depois de aprovada na Conferência. PI abatida conta a partir de Enviada; rascunho, cancelada e substituída não contam.</p>
