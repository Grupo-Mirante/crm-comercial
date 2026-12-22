<?php
$situacao = fn (string $s) => match ($s) {
    'aplicada' => '<span class="st st-aprovada">Aplicada</span>',
    'descartada' => '<span class="st st-cancelada">Descartada</span>',
    default => '<span class="st st-rascunho">Aguardando conferência</span>',
};
?>
<nav class="breadcrumb"><a href="<?= e(url('/cadastros')) ?>">Tabelas e veículos</a>&nbsp;›&nbsp;<a href="<?= e(url('/cadastros/tabelas')) ?>">Tabelas de preços</a>&nbsp;›&nbsp;Atualizar por planilha</nav>
<div class="page-head"><div><h1>Atualizar preços por planilha</h1>
    <p>Cada veículo é atualizado separadamente, quando a tabela dele mudar (a Globo a cada 3 meses; Imirante, G1 e rádios quando houver reajuste).
       <b>O preço vale pela data da venda:</b> a PI emitida antes da data de vigência usa a tabela antiga, mesmo que a veiculação seja no mês seguinte; a partir dela, a nova.</p></div></div>

<div class="card mb-3"><div class="card-body">
    <h2 class="h6 mb-3"><i class="bi bi-file-earmark-arrow-up"></i> Enviar nova tabela</h2>
    <form method="post" action="<?= e(url('/cadastros/precos/atualizacoes')) ?>" enctype="multipart/form-data" class="row g-2 align-items-end" novalidate>
        <?= csrf_field() ?>
        <div class="col-md-3"><label class="form-label" for="veiculo_id">Veículo <span class="req">*</span></label>
            <select class="form-select<?= tem_erro('veiculo_id') ?>" id="veiculo_id" name="veiculo_id" required><option value="">—</option>
            <?php foreach ($veiculos as $v): ?><option value="<?= (int) $v['id'] ?>"<?= (int) old('veiculo_id', $filtro) === (int) $v['id'] ? ' selected' : '' ?>><?= e($v['nome']) ?></option><?php endforeach; ?></select><?= erro('veiculo_id') ?></div>
        <div class="col-md-2"><label class="form-label" for="vigente_desde">Vale a partir de <span class="req">*</span></label>
            <input class="form-control<?= tem_erro('vigente_desde') ?>" type="date" id="vigente_desde" name="vigente_desde" value="<?= e(old('vigente_desde', date('Y-m-d'))) ?>" required><?= erro('vigente_desde') ?></div>
        <div class="col-md-3"><label class="form-label" for="planilha">Planilha (.xlsx, .xls ou .csv) <span class="req">*</span></label>
            <input class="form-control" type="file" id="planilha" name="planilha" accept=".xlsx,.xls,.csv" required></div>
        <div class="col-md-2"><label class="form-label" for="observacao">Observação</label>
            <input class="form-control" id="observacao" name="observacao" maxlength="500" placeholder="ex.: Lista Globo jan–mar" value="<?= e(old('observacao')) ?>"></div>
        <div class="col-md-2"><button class="btn btn-primary w-100" type="submit"><i class="bi bi-upload"></i> Ler planilha</button></div>
        <div class="col-12 small-muted">Nada muda ao enviar: o CRM mostra o que vai mudar (preço anterior → novo) e você confirma em seguida. O arquivo original fica guardado no histórico.</div>
    </form>
</div></div>

<div class="table-card mb-3"><div class="table-responsive"><table class="table table-sm">
    <thead><tr><th>Veículo</th><th>Última atualização aplicada</th><th>Vale desde</th><th>Por</th><th>Arquivo</th><th></th></tr></thead>
    <tbody>
    <?php foreach ($veiculos as $v): $u = $v['ultima']; ?>
        <tr>
            <td class="fw-semibold"><?= e($v['nome']) ?><?= $v['pendentes'] ? ' <span class="st st-rascunho">' . (int) $v['pendentes'] . ' aguardando</span>' : '' ?></td>
            <?php if ($u): ?>
                <td class="small"><?= e(data_hora_br($u['aplicado_em'])) ?></td><td class="small"><?= e(data_br($u['vigente_desde'])) ?></td>
                <td class="small"><?= e($u['aplicado_por_nome'] ?? '—') ?></td>
                <td class="small"><a href="<?= e(url('/cadastros/precos/atualizacoes/' . $u['id'] . '/arquivo')) ?>"><i class="bi bi-paperclip"></i> <?= e($u['arquivo_nome']) ?></a></td>
            <?php else: ?>
                <td colspan="4" class="small-muted">Ainda não atualizado por planilha (vale a tabela cadastrada).</td>
            <?php endif; ?>
            <td class="text-end"><a class="btn btn-light btn-sm" href="<?= e(url('/cadastros/precos/modelo', ['veiculo' => $v['id']])) ?>"><i class="bi bi-download"></i> Planilha modelo</a></td>
        </tr>
    <?php endforeach; ?>
    </tbody>
</table></div></div>

<div class="d-flex align-items-end justify-content-between mb-2">
    <h2 class="h6 mb-0">Histórico de atualizações</h2>
    <form method="get" class="d-flex gap-2"><select class="form-select form-select-sm" name="veiculo" data-autosubmit aria-label="Veículo"><option value="">Todos os veículos</option>
        <?php foreach ($veiculos as $v): ?><option value="<?= (int) $v['id'] ?>"<?= $filtro === (int) $v['id'] ? ' selected' : '' ?>><?= e($v['nome']) ?></option><?php endforeach; ?></select></form>
</div>
<div class="table-card"><div class="table-responsive"><table class="table table-hover table-sm">
    <thead><tr><th>Enviada em</th><th>Por</th><th>Veículo</th><th>Vale desde</th><th>Arquivo</th><th class="num">Mudanças</th><th>Situação</th><th></th></tr></thead>
    <tbody>
    <?php if (!$hist['itens']): ?><tr><td colspan="8"><div class="empty-state">Nenhuma planilha enviada ainda.</div></td></tr><?php endif; ?>
    <?php foreach ($hist['itens'] as $a): ?>
        <tr>
            <td class="small text-nowrap"><?= e(data_hora_br($a['enviado_em'])) ?></td><td class="small"><?= e($a['enviado_por_nome']) ?></td>
            <td class="small fw-semibold"><?= e($a['veiculo']) ?></td><td class="small"><?= e(data_br($a['vigente_desde'])) ?></td>
            <td class="small"><a href="<?= e(url('/cadastros/precos/atualizacoes/' . $a['id'] . '/arquivo')) ?>" title="SHA-256 <?= e($a['arquivo_sha256']) ?>"><i class="bi bi-paperclip"></i> <?= e($a['arquivo_nome']) ?></a></td>
            <td class="num small"><?= numero((int) $a['qtd_alterados'] + (int) $a['qtd_novos']) ?><?= (int) $a['qtd_nao_encontrados'] ? ' <span class="text-warning" title="linhas não reconhecidas">· ' . (int) $a['qtd_nao_encontrados'] . ' ?</span>' : '' ?></td>
            <td class="small"><?= $situacao((string) $a['situacao']) ?><?= $a['aplicado_em'] ? '<div class="small-muted">' . e(data_hora_br($a['aplicado_em'])) . ' · ' . e($a['aplicado_por_nome'] ?? '') . '</div>' : '' ?></td>
            <td><a class="btn btn-light btn-sm" href="<?= e(url('/cadastros/precos/atualizacoes/' . $a['id'])) ?>" aria-label="Detalhes"><i class="bi bi-search"></i></a></td>
        </tr>
    <?php endforeach; ?>
    </tbody>
</table></div></div>
<?php $p = $hist; $query = array_filter(['veiculo' => $filtro]); include __DIR__ . '/../partials/paginacao.php'; ?>
