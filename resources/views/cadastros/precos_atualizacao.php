<?php
$tipoTxt = fn (array $i) => match ($i['tipo']) {
    'base_30s' => '30"',
    'duracao' => 'Inserção ' . (int) $i['duracao_seg'] . '"',
    'cota_patrocinio' => 'Cota' . ($i['duracao_seg'] ? ' vinheta ' . (int) $i['duracao_seg'] . '"' : ''),
    default => 'Unitário',
};
$rascunho = $a['situacao'] === 'rascunho';
$qtdAplicar = count($itens) + ($rascunho ? array_sum(array_map(fn ($pn) => count($pn['precos']), $programasNovos)) : 0);
$passado = $a['vigente_desde'] < date('Y-m-d');
?>
<nav class="breadcrumb"><a href="<?= e(url('/cadastros')) ?>">Tabelas e veículos</a>&nbsp;›&nbsp;<a href="<?= e(url('/cadastros/precos/atualizacoes')) ?>">Atualizar por planilha</a>&nbsp;›&nbsp;<?= e($a['veiculo']) ?></nav>
<div class="page-head">
    <div><h1><?= e($a['veiculo']) ?> · tabela vigente desde <?= e(data_br($a['vigente_desde'])) ?></h1>
        <p><?= match ($a['situacao']) {
            'aplicada' => '<span class="st st-aprovada">Aplicada</span> em ' . e(data_hora_br($a['aplicado_em'])) . ' por ' . e($a['aplicado_por_nome'] ?? '—') . '.',
            'descartada' => '<span class="st st-cancelada">Descartada</span> em ' . e(data_hora_br($a['descartado_em'])) . ' por ' . e($a['descartado_por_nome'] ?? '—') . '. Nenhum preço foi alterado.',
            default => '<span class="st st-rascunho">Aguardando conferência</span> Nenhum preço mudou ainda. Confira a lista e clique em Aplicar.',
        } ?></p></div>
    <div class="actions">
        <a class="btn btn-light" href="<?= e(url('/cadastros/precos/atualizacoes/' . $a['id'] . '/arquivo')) ?>"><i class="bi bi-download"></i> Arquivo enviado</a>
        <?php if ($rascunho): ?>
            <form method="post" action="<?= e(url('/cadastros/precos/atualizacoes/' . $a['id'] . '/descartar')) ?>" data-confirm="Descartar esta planilha sem alterar preços?" data-confirm-button="Descartar"><?= csrf_field() ?><button class="btn btn-outline-danger" type="submit"><i class="bi bi-x-lg"></i> Descartar</button></form>
            <?php if ($qtdAplicar): ?>
            <form method="post" action="<?= e(url('/cadastros/precos/atualizacoes/' . $a['id'] . '/aplicar')) ?>" data-confirm="Aplicar <?= (int) $qtdAplicar ?> preços de <?= e($a['veiculo']) ?><?= $programasNovos ? ' e cadastrar ' . count($programasNovos) . ' programa(s) novo(s)' : '' ?>? PIs emitidas a partir de <?= e(data_br($a['vigente_desde'])) ?> passam a usar a nova tabela." data-confirm-danger="0"><?= csrf_field() ?><button class="btn btn-primary" type="submit"><i class="bi bi-check2"></i> Aplicar <?= (int) $qtdAplicar ?> preços</button></form>
            <?php endif; ?>
        <?php endif; ?>
    </div>
</div>

<div class="card mb-3"><div class="card-body small">
    <div class="row g-2">
        <div class="col-md-3"><span class="small-muted d-block">Enviada</span><?= e(data_hora_br($a['enviado_em'])) ?> por <?= e($a['enviado_por_nome']) ?></div>
        <div class="col-md-4"><span class="small-muted d-block">Arquivo</span><?= e($a['arquivo_nome']) ?> · <?= numero($a['arquivo_tamanho'] / 1024, 1) ?> KB<div class="small-muted text-break">SHA-256 <?= e($a['arquivo_sha256']) ?></div></div>
        <div class="col-md-3"><span class="small-muted d-block">Resultado da leitura</span><?= (int) $a['qtd_alterados'] ?> alterados · <?= (int) $a['qtd_novos'] ?> novos · <?= (int) $a['qtd_iguais'] ?> iguais · <?= (int) $a['qtd_nao_encontrados'] ?> não reconhecidos</div>
        <div class="col-md-2"><span class="small-muted d-block">Observação</span><?= e($a['observacao'] ?: '—') ?></div>
    </div>
</div></div>

<?php if ($rascunho && $passado): ?>
<div class="alert alert-warning"><i class="bi bi-exclamation-triangle"></i><div><b>A vigência começa numa data passada (<?= e(data_br($a['vigente_desde'])) ?>).</b> PIs já gravadas não mudam, mas rascunhos emitidos desde essa data passam a calcular com os novos preços quando forem abertos de novo.</div></div>
<?php endif; ?>
<?php if ($programasNovos && $rascunho): ?>
<div class="card mb-3"><div class="card-body">
    <h2 class="h6"><i class="bi bi-plus-circle"></i> <?= count($programasNovos) ?> programa(s) novo(s) serão cadastrados ao aplicar</h2>
    <p class="small-muted mb-2">Vêm da planilha com sigla, nome, dias, horário e índice do 15" (quando a planilha traz) e os preços abaixo, válidos a partir de <?= e(data_br($a['vigente_desde'])) ?>. Depois, se quiser, complete a audiência (GRP e impactos) em Programas.</p>
    <div class="table-responsive"><table class="table table-sm mb-0">
        <thead><tr><th>Sigla</th><th>Programa</th><th>Dias</th><th>Horário</th><th class="num">Índice 15"</th><th>Preços do 30"</th></tr></thead>
        <tbody>
        <?php foreach ($programasNovos as $pn): ?>
            <tr><td class="small"><code><?= e($pn['sigla']) ?></code></td><td class="small"><?= e($pn['nome']) ?></td>
                <td class="small"><?= e(\App\Services\Precos\AtualizacaoPrecosService::diasTexto($pn['dias']) ?? ($pn['dias'] ?: '—')) ?></td><td class="small"><?= e($pn['faixa'] ?: '—') ?></td>
                <td class="num small"><?= $pn['indice_15s'] !== null ? e(numero($pn['indice_15s'], 2)) : '—' ?></td>
                <td class="small"><?= e(implode(' · ', array_map(fn ($p) => $p['codigo'] . ($p['tipo'] === 'cota_patrocinio' ? ' cota' : '') . ' ' . moeda($p['valor']), $pn['precos']))) ?></td></tr>
        <?php endforeach; ?>
        </tbody>
    </table></div>
</div></div>
<?php endif; ?>
<?php if ($naoEncontrados): ?>
<div class="alert alert-warning"><i class="bi bi-question-circle"></i><div><b><?= count($naoEncontrados) ?> linha(s) da planilha não foram reconhecidas</b> e ficam de fora. Se for um formato novo ou uma linha sem sigla, cadastre-o (com a mesma sigla) e envie a planilha de novo.
    <ul class="mb-0 mt-1"><?php foreach (array_slice($naoEncontrados, 0, 60) as $n): ?><li>Linha <?= (int) $n['linha'] ?><?= !empty($n['aba']) ? ' (' . e($n['aba']) . ')' : '' ?>: <?= e($n['texto']) ?> — <?= e($n['motivo']) ?></li><?php endforeach; ?>
    <?php if (count($naoEncontrados) > 60): ?><li>… e mais <?= count($naoEncontrados) - 60 ?>.</li><?php endif; ?></ul></div></div>
<?php endif; ?>
<?php if ($avisos): ?>
<div class="alert alert-info"><i class="bi bi-info-circle"></i><div><ul class="mb-0"><?php foreach (array_slice($avisos, 0, 30) as $av): ?><li><?= e($av) ?></li><?php endforeach; ?></ul></div></div>
<?php endif; ?>

<div class="table-card"><div class="table-responsive"><table class="table table-hover table-sm">
    <thead><tr><th>Praça</th><th>Sigla</th><th><?= $a['veiculo_tipo'] === 'Digital' ? 'Formato' : 'Programa' ?></th><th>Preço</th><th class="num">Antes</th><th class="num">Novo</th><th class="num">Variação</th><th class="num">Linha</th></tr></thead>
    <tbody>
    <?php if (!$itens): ?><tr><td colspan="8"><div class="empty-state">Nenhum preço muda com esta planilha.</div></td></tr><?php endif; ?>
    <?php foreach ($itens as $i): $ant = $i['valor_anterior'] !== null ? (float) $i['valor_anterior'] : null; $novo = (float) $i['valor_novo']; ?>
        <tr>
            <td class="small"><code><?= e($i['codigo']) ?></code></td><td class="small"><code><?= e($i['sigla']) ?></code></td><td class="small"><?= e($i['nome']) ?></td><td class="small"><?= e($tipoTxt($i)) ?></td>
            <td class="num small"><?= $ant === null ? '<span class="small-muted">novo</span>' : e(moeda($ant)) ?></td><td class="num small fw-semibold"><?= e(moeda($novo)) ?></td>
            <td class="num small<?= $ant !== null && $novo < $ant ? ' text-success' : '' ?>"><?= $ant ? e(($novo >= $ant ? '+' : '') . numero(($novo / $ant - 1) * 100, 1) . '%') : '—' ?></td>
            <td class="num small-muted"><?= (int) $i['linha'] ?></td>
        </tr>
    <?php endforeach; ?>
    </tbody>
</table></div></div>
