<?php
/** @var array<string,mixed> $d @var array<string,mixed> $g @var string $mes @var string $mesAnterior @var string $mesSeguinte */
$pct = fn (?float $v, int $c = 0) => $v === null ? '—' : number_format($v * 100, $c, ',', '.') . '%';
$compacto = function (float $v): string {
    if (abs($v) >= 1_000_000) {
        return 'R$ ' . number_format($v / 1_000_000, 1, ',', '.') . ' mi';
    }
    return abs($v) >= 1_000 ? 'R$ ' . number_format($v / 1_000, 0, ',', '.') . ' mil' : moeda($v);
};
$q = fn (string $m) => url('/dashboard', ['mes' => $m]);
$M = $d['mes'];
$escopo = match ($d['escopo']) { 'proprias' => 'suas PIs', 'equipe' => 'você e sua equipe', default => 'todo o grupo' };
$var = $d['variacao'];
$meta = $d['meta'];
$maxFunil = max(1, ...array_map(fn ($f) => $f['qtd'], $d['funil']));
$maxEvol = max(1.0, ...array_map(fn ($e) => $e['valor'], $d['evolucao']));
$verClientes = can('clientes.ver');
?>
<style>
    .pr-bar { height: .5rem; border-radius: 1rem; background: var(--gm-gray-100); overflow: hidden; display: flex; }
    .pr-bar > span { display: block; height: 100%; }
    .pr-bar.lg { height: .9rem; }
    .pr-ok { background: var(--gm-green); } .pr-conf { background: #E2A33B; } .pr-navy { background: var(--gm-navy); }
    .pr-legend i { display: inline-block; width: .65rem; height: .65rem; border-radius: .2rem; margin-right: .3rem; vertical-align: -1px; }
    .pr-funil a { display: grid; grid-template-columns: 9rem 1fr 3rem 7.5rem; gap: .75rem; align-items: center; padding: .45rem 1rem; text-decoration: none; color: inherit; border-top: 1px solid var(--gm-gray-100); }
    .pr-funil a:first-child { border-top: 0; }
    .pr-funil a:hover { background: var(--gm-gray-50); }
    .pr-evol { display: flex; align-items: flex-end; gap: .75rem; height: 150px; }
    .pr-evol > div { flex: 1; display: flex; flex-direction: column; align-items: center; justify-content: flex-end; height: 100%; gap: .25rem; }
    .pr-evol .col-bar { width: 100%; max-width: 3.25rem; background: var(--gm-navy-50); border-radius: .35rem .35rem 0 0; min-height: 2px; }
    .pr-evol .atual .col-bar { background: var(--gm-navy); }
    .pr-rank { counter-reset: r; }
    .pr-rank li { counter-increment: r; }
    .pr-rank li::before { content: counter(r); width: 1.4rem; height: 1.4rem; border-radius: 50%; background: var(--gm-navy-50); color: var(--gm-navy); font-size: .72rem; font-weight: 700; display: grid; place-items: center; flex: none; }
    .pr-data { width: 2.8rem; text-align: center; line-height: 1.05; flex: none; border: 1px solid var(--gm-gray-200); border-radius: .4rem; padding: .2rem 0; }
    .pr-data b { display: block; font-size: 1rem; color: var(--gm-navy); } .pr-data small { font-size: .65rem; text-transform: uppercase; color: var(--gm-gray-500); }
    @media (max-width: 575px) { .pr-funil a { grid-template-columns: 7rem 1fr 2.5rem; } .pr-funil a .pr-val { display: none; } }
</style>

<div class="page-head">
    <div>
        <h1>Painel resumido <span class="badge text-bg-light border align-middle fs-6 fw-normal">sugestão</span></h1>
        <p><?= e($M['label']) ?> · <?= e($escopo) ?> · <a href="<?= e(url('/')) ?>">ver o painel atual</a></p>
    </div>
    <div class="actions">
        <form method="get" action="<?= e(url('/dashboard')) ?>" class="input-group input-group-sm">
            <a class="btn btn-outline-secondary" href="<?= e($q($mesAnterior)) ?>" title="Mês anterior" aria-label="Mês anterior"><i class="bi bi-chevron-left"></i></a>
            <input class="form-control form-control-sm" type="month" name="mes" value="<?= e($mes) ?>" aria-label="Mês" data-autosubmit>
            <a class="btn btn-outline-secondary" href="<?= e($q($mesSeguinte)) ?>" title="Mês seguinte" aria-label="Mês seguinte"><i class="bi bi-chevron-right"></i></a>
            <?php if ($mes !== date('Y-m')): ?><a class="btn btn-light" href="<?= e(url('/dashboard')) ?>">Mês atual</a><?php endif; ?>
        </form>
    </div>
</div>

<div class="row row-cols-2 row-cols-xl-4 g-3 mb-3">
    <div class="col"><a class="kpi" href="<?= e(url('/pis', ['de' => $M['start'], 'ate' => $M['end']])) ?>"><span class="kpi-icon"><i class="bi bi-trophy"></i></span>
        <div class="kpi-label">Vendido no mês</div><div class="kpi-value"><?= e(moeda($d['vendas']['valor'])) ?></div>
        <div class="kpi-sub"><?= numero($d['vendas']['qtd']) ?> PI(s) nova(s) e renovação(ões) aprovada(s)
            <?php if ($var !== null): ?> · <span class="<?= $var >= 0 ? 'text-success' : 'text-red' ?>"><i class="bi bi-arrow-<?= $var >= 0 ? 'up' : 'down' ?>-short"></i><?= e($pct(abs($var))) ?></span> vs. mês anterior<?php endif; ?></div></a></div>
    <div class="col"><div class="kpi<?= $meta ? ($meta['totais']['atingido'] >= 1 ? ' kpi-ok' : '') : '' ?>"><span class="kpi-icon"><i class="bi bi-bullseye"></i></span>
        <div class="kpi-label">Meta do mês (faturamento possível)</div>
        <?php if ($meta): ?>
            <div class="kpi-value"><?= e($pct($meta['totais']['atingido'])) ?></div>
            <div class="kpi-sub"><?= e($compacto($meta['totais']['faturado'])) ?> de <?= e($compacto($meta['totais']['possivel'])) ?> em cotas</div>
        <?php else: ?>
            <div class="kpi-value">—</div><div class="kpi-sub"><?= can('faturamento_possivel.ver') ? 'nenhum veículo com cotas cadastradas' : 'disponível para a gestão' ?></div>
        <?php endif; ?></div></div>
    <div class="col"><a class="kpi<?= $d['em_conferencia']['qtd'] ? ' kpi-alert' : '' ?>" href="<?= e(url('/pis', ['situacao' => 'Enviada'])) ?>"><span class="kpi-icon"><i class="bi bi-hourglass"></i></span>
        <div class="kpi-label">Em conferência agora</div><div class="kpi-value"><?= numero($d['em_conferencia']['qtd']) ?></div>
        <div class="kpi-sub"><?= e(moeda($d['em_conferencia']['valor'])) ?> negociado aguardando</div></a></div>
    <div class="col"><div class="kpi kpi-ok"><span class="kpi-icon"><i class="bi bi-receipt"></i></span>
        <div class="kpi-label">Faturado com NF no mês</div><div class="kpi-value"><?= e(moeda($d['nf']['valor'])) ?></div>
        <div class="kpi-sub"><?= numero($d['nf']['qtd']) ?> PI(s) faturada(s)</div></div></div>
</div>

<div class="row g-3">
    <!-- Coluna principal -->
    <div class="col-xl-8 d-flex flex-column gap-3">
        <?php if ($meta): $T = $meta['totais']; $base = max(1.0, $T['possivel']); ?>
        <div class="card">
            <div class="card-header"><i class="bi bi-graph-up-arrow"></i> Faturamento possível e ocupação das cotas
                <?php if (can('faturamento_possivel.ver')): ?><a class="ms-auto small" href="<?= e(url('/faturamento-possivel', ['mes' => $mes])) ?>">detalhar</a><?php endif; ?></div>
            <div class="card-body">
                <div class="d-flex justify-content-between small mb-1"><span><b><?= e(moeda($T['faturado'])) ?></b> aprovado · <?= e(moeda($T['em_conferencia'])) ?> em conferência</span><span class="small-muted">possível <?= e(moeda($T['possivel'])) ?></span></div>
                <div class="pr-bar lg mb-2" role="img" aria-label="Faturado <?= e($pct($T['faturado'] / $base)) ?> do possível">
                    <span class="pr-ok" style="width: <?= min(100, $T['faturado'] / $base * 100) ?>%"></span>
                    <span class="pr-conf" style="width: <?= max(0, min(100 - $T['faturado'] / $base * 100, $T['em_conferencia'] / $base * 100)) ?>%"></span>
                </div>
                <div class="small-muted pr-legend mb-3"><i class="pr-ok"></i>aprovado <i class="pr-conf ms-2"></i>em conferência · falta faturar <?= e(moeda($T['falta'])) ?> · ocupação das cotas <?= e($pct($T['ocupacao'])) ?></div>
                <table class="table table-sm mb-0 align-middle">
                    <thead><tr><th>Veículo</th><th style="width:40%">Ocupação das cotas</th><th class="num">Aprovado</th><th class="num">Falta</th></tr></thead>
                    <tbody>
                    <?php foreach ($meta['veiculos'] as $v): ?>
                        <tr>
                            <td><a href="<?= e(url('/faturamento-possivel', ['veiculo' => $v['id'], 'mes' => $mes])) ?>"><?= e($v['nome']) ?></a></td>
                            <td><div class="d-flex align-items-center gap-2"><div class="pr-bar flex-grow-1"><span class="<?= $v['ocupacao'] >= 0.85 ? 'pr-ok' : 'pr-navy' ?>" style="width: <?= round($v['ocupacao'] * 100, 1) ?>%"></span></div><span class="small tabular" style="width:2.6rem"><?= e($pct($v['ocupacao'])) ?></span></div></td>
                            <td class="num"><?= e(moeda($v['faturado'])) ?></td>
                            <td class="num"><?= e(moeda($v['falta'])) ?></td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
        <?php endif; ?>

        <div class="card">
            <div class="card-header"><i class="bi bi-funnel"></i> PIs em andamento, por etapa <span class="ms-auto small-muted">situação agora</span></div>
            <div class="pr-funil">
                <?php foreach ($d['funil'] as $f): ?>
                    <a href="<?= e(url('/pis', ['situacao' => $f['situacao']])) ?>">
                        <span class="small fw-semibold text-navy"><?= e($f['rotulo']) ?></span>
                        <div class="pr-bar"><span class="<?= $f['rotulo'] === 'Devolvida' ? 'bg-danger' : 'pr-navy' ?>" style="width: <?= round($f['qtd'] / $maxFunil * 100, 1) ?>%"></span></div>
                        <span class="text-end fw-semibold tabular"><?= numero($f['qtd']) ?></span>
                        <span class="pr-val text-end small-muted tabular"><?= e(moeda($f['valor'])) ?></span>
                    </a>
                <?php endforeach; ?>
            </div>
        </div>

        <div class="card">
            <div class="card-header"><i class="bi bi-bar-chart"></i> Vendido nos últimos 6 meses <span class="ms-auto small-muted">valor negociado · novas e renovações</span></div>
            <div class="card-body">
                <div class="pr-evol">
                    <?php foreach ($d['evolucao'] as $e): ?>
                        <div class="<?= $e['mes'] === $mes ? 'atual' : '' ?>" title="<?= e($e['rotulo'] . ': ' . moeda($e['valor'])) ?>">
                            <span class="small tabular text-nowrap"><?= e($compacto($e['valor'])) ?></span>
                            <span class="col-bar" style="height: <?= round($e['valor'] / $maxEvol * 100, 1) ?>%"></span>
                            <a class="small-muted text-decoration-none" href="<?= e($q($e['mes'])) ?>"><?= e($e['rotulo']) ?></a>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>
    </div>

    <!-- Coluna lateral -->
    <div class="col-xl-4 d-flex flex-column gap-3">
        <div class="card">
            <div class="card-header"><i class="bi bi-calendar2-week"></i> Próximas veiculações <span class="ms-auto small-muted">15 dias</span></div>
            <?php if ($d['sem_aprovacao']): ?>
                <a class="list-group-item list-group-item-action small text-red px-3 py-2 border-bottom" href="<?= e(url('/pis', ['sem_aprovacao' => 1])) ?>"><i class="bi bi-alarm"></i> <?= numero($d['sem_aprovacao']) ?> PI(s) começam em breve e ainda não foram aprovadas</a>
            <?php endif; ?>
            <div class="list-group list-group-flush">
                <?php foreach ($d['proximas'] as $p): $ts = strtotime((string) $p['data_inicio']); ?>
                    <a class="list-group-item list-group-item-action d-flex gap-2 align-items-center py-2" href="<?= e(url('/pis/' . (int) $p['id'])) ?>">
                        <span class="pr-data"><b><?= date('d', $ts) ?></b><small><?= e(\App\Helpers\Calendario::mes(date('Y-m', $ts))['short']) ?></small></span>
                        <span class="flex-grow-1 small lh-sm text-truncate"><b class="text-navy"><?= e($p['cliente_razao'] ?: '—') ?></b><br><span class="small-muted"><?= e($p['numero']) ?> · <?= e($p['veiculo']) ?> · <?= e($p['situacao']) ?></span></span>
                    </a>
                <?php endforeach; ?>
                <?php if (!$d['proximas']): ?><div class="list-group-item small-muted py-3">Nenhuma PI aprovada começa nos próximos 15 dias.</div><?php endif; ?>
            </div>
        </div>

        <?php foreach (['clientes' => ['Top clientes', 'building'], 'agencias' => ['Top agências', 'briefcase']] as $k => [$tit, $ic]): ?>
        <div class="card">
            <div class="card-header"><i class="bi bi-<?= $ic ?>"></i> <?= e($tit) ?> <span class="ms-auto small-muted">no ano de <?= (int) $M['y'] ?></span></div>
            <?php if ($d[$k]): $maxV = max(1.0, $d[$k][0]['valor']); ?>
            <ol class="list-group list-group-flush pr-rank">
                <?php foreach ($d[$k] as $c): ?>
                    <li class="list-group-item d-flex gap-2 align-items-center py-2">
                        <div class="flex-grow-1 min-w-0">
                            <div class="d-flex justify-content-between gap-2 small">
                                <?php if ($k === 'clientes' && $verClientes && $c['id']): ?><a class="text-truncate fw-semibold" href="<?= e(url('/clientes/' . $c['id'])) ?>"><?= e($c['nome']) ?></a>
                                <?php else: ?><span class="text-truncate fw-semibold text-navy"><?= e($c['nome']) ?></span><?php endif; ?>
                                <span class="tabular text-nowrap"><?= e($compacto($c['valor'])) ?></span>
                            </div>
                            <div class="pr-bar mt-1"><span class="pr-navy" style="width: <?= round($c['valor'] / $maxV * 100, 1) ?>%"></span></div>
                        </div>
                    </li>
                <?php endforeach; ?>
            </ol>
            <?php else: ?><div class="card-body small-muted">Sem vendas aprovadas no ano.</div><?php endif; ?>
        </div>
        <?php endforeach; ?>
    </div>
</div>

<!-- Gráficos do painel atual, no mês escolhido -->
<h2 class="h3 mt-4 mb-3">Gráficos do mês</h2>
<script type="application/json" id="dados-graficos"><?= json_encode($g, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE) ?></script>
<div class="row g-3">
    <div class="col-lg-7"><div class="card h-100"><div class="card-header"><i class="bi bi-bar-chart"></i> Valor negociado por veículo</div><div class="card-body"><div class="chart-box"><canvas id="gVeiculos" aria-label="Gráfico de valor negociado por veículo" role="img"></canvas></div></div></div></div>
    <div class="col-lg-5"><div class="card h-100"><div class="card-header"><i class="bi bi-pie-chart"></i> PIs por situação</div><div class="card-body"><div class="chart-box"><canvas id="gSituacoes" aria-label="Gráfico de PIs por situação" role="img"></canvas></div></div></div></div>
    <div class="col-lg-7"><div class="card h-100"><div class="card-header"><i class="bi bi-graph-up"></i> Evolução dos últimos 6 meses</div><div class="card-body"><div class="chart-box"><canvas id="gEvolucao" aria-label="Gráfico de evolução mensal" role="img"></canvas></div></div></div></div>
    <div class="col-lg-5"><div class="card h-100"><div class="card-header"><i class="bi bi-exclamation-diamond"></i> Motivos de devolução</div><div class="card-body"><div class="chart-box"><canvas id="gMotivos" aria-label="Gráfico de motivos de devolução" role="img"></canvas></div></div></div></div>
    <?php if ($g['mostrarNomes']): ?>
    <div class="col-12"><div class="card"><div class="card-header"><i class="bi bi-people"></i> Vendas por executivo <span class="ms-auto small-muted">visível só para gestores, diretoria e Conferência</span></div><div class="card-body"><div class="chart-box"><canvas id="gExecutivos" aria-label="Gráfico de vendas por executivo" role="img"></canvas></div></div></div></div>
    <?php endif; ?>
</div>
