<?php
require_once __DIR__ . '/../../core/core.php';
require_once __DIR__ . '/../../classes/AnalyticsClass.php';

require_admin();

$ranges = [
    '30d' => ['Last 30 days', '-30 days', 'day'],
    '90d' => ['Last 90 days', '-90 days', 'day'],
    '12m' => ['Last 12 months', '-11 months', 'month'],
    'all' => ['All time', '2020-01-01', 'month'],
];
$range = isset($ranges[$_GET['range'] ?? '']) ? $_GET['range'] : '12m';
[$rangeLabel, $from, $unit] = $ranges[$range];
$since = date('Y-m-d 00:00:00', strtotime($from));
if ($unit === 'month') {
    $since = date('Y-m-01 00:00:00', strtotime($from));
}

$a = new AnalyticsClass();
$s = $a->summary($since);
$series = $a->revenueSeries($since, $unit);
if ($range === 'all') {
    $series = array_filter($series, function ($v) { return $v['prints'] || $v['services']; }) ?: array_slice($series, -12, 12, true);
}
$max = max(1, max(array_map(function ($v) { return $v['prints'] + $v['services']; }, $series)));
$top = $a->topPrints($since);
$mediums = $a->breakdown($since, 'medium');
$sizes = $a->breakdown($since, 'size');
$frames = $a->breakdown($since, 'frame');
$areas = $a->byArea($since);
$services = $a->byService($since);
$editions = $a->editionsProgress();

/** Horizontal bar list for a breakdown. */
$bars = function (array $rows, $valueKey = 'revenue', $labelMap = []) {
    if (!$rows) {
        return '<p class="muted">No sales in this period.</p>';
    }
    $top = max(1, max(array_column($rows, $valueKey)));
    $html = '<div class="hbars">';
    foreach ($rows as $r) {
        $label = $labelMap[$r['label']] ?? $r['label'];
        $html .= '<div class="hbar"><span>' . e($label ?: '-') . '</span><div class="hbar-track"><i style="width:'
            . round(100 * $r[$valueKey] / $top) . '%"></i></div><strong>'
            . ($valueKey === 'revenue' ? money($r[$valueKey]) : (int) $r[$valueKey]) . '</strong></div>';
    }
    return $html . '</div>';
};

$pageTitle = 'Analytics';
$adminActive = 'analytics';
require __DIR__ . '/../layout/admin_header.php';
?>
<div class="page-title-row">
    <h1>Analytics</h1>
    <nav class="seg">
        <?php foreach ($ranges as $key => [$label]): ?>
            <a href="?range=<?= $key ?>" class="<?= $range === $key ? 'active' : '' ?>"><?= e($label) ?></a>
        <?php endforeach; ?>
    </nav>
</div>

<div class="stat-grid">
    <div class="stat"><span class="label">Total revenue</span><strong><?= money($s['print_revenue'] + $s['service_revenue']) ?></strong></div>
    <div class="stat"><span class="label">Print sales</span><strong><?= money($s['print_revenue']) ?></strong><span class="muted"><?= $s['orders'] ?> orders · <?= $s['units'] ?> prints</span></div>
    <div class="stat"><span class="label">Average order</span><strong><?= money($s['avg_order']) ?></strong></div>
    <div class="stat"><span class="label">Services</span><strong><?= money($s['service_revenue']) ?></strong><span class="muted"><?= $s['paid_bookings'] ?> paid bookings</span></div>
    <div class="stat"><span class="label">Enquiries</span><strong><?= $s['enquiries'] ?></strong><span class="muted"><?= $s['conversion'] ?>% became paid</span></div>
    <div class="stat"><span class="label">Unfinished checkouts</span><strong><?= $s['abandoned'] ?></strong><span class="muted">started but not paid</span></div>
    <?php if ($s['refunds']): ?>
        <div class="stat stat-alert"><span class="label">Refunds</span><strong><?= money($s['refund_amount']) ?></strong><span class="muted"><?= $s['refunds'] ?> orders</span></div>
    <?php endif; ?>
</div>

<section class="card">
    <div class="card-head">
        <h2>Sales over time</h2>
        <p class="legend"><i class="lg-prints"></i> Prints <i class="lg-services"></i> Services</p>
    </div>
    <?php $labelEvery = max(1, (int) ceil(count($series) / 8)); $i = 0; ?>
    <div class="vchart <?= count($series) > 16 ? 'dense' : '' ?>">
        <?php foreach ($series as $period => $v): ?>
            <?php
            $showLabel = $i++ % $labelEvery === 0;
            $total = $v['prints'] + $v['services'];
            $label = $unit === 'day' ? date('j M', strtotime($period)) : date('M y', strtotime($period . '-01'));
            ?>
            <div class="vcol" title="<?= e($label) ?>: <?= e(money($total)) ?> (<?= (int) $v['orders'] ?> orders)">
                <div class="vstack" style="height:<?= round(100 * $total / $max, 1) ?>%">
                    <i class="v-services" style="flex:<?= $v['services'] ?>"></i>
                    <i class="v-prints" style="flex:<?= $v['prints'] ?>"></i>
                </div>
                <?php if ($showLabel): ?><span><?= e($label) ?></span><?php endif; ?>
            </div>
        <?php endforeach; ?>
    </div>
</section>

<div class="admin-cols even">
    <section class="card">
        <h2>Best-selling prints</h2>
        <?php if (!$top): ?><p class="muted">No sales in this period.</p><?php else: ?>
        <table class="table">
            <thead><tr><th>Print</th><th>Sold</th><th>Revenue</th></tr></thead>
            <?php foreach ($top as $t): ?>
                <tr><td><?= e($t['print_title']) ?><br><span class="label"><?= e($t['print_code']) ?></span></td><td><?= (int) $t['units'] ?></td><td><?= money($t['revenue']) ?></td></tr>
            <?php endforeach; ?>
        </table>
        <?php endif; ?>
    </section>
    <section class="card">
        <h2>Services</h2>
        <?php if (!$services): ?><p class="muted">No enquiries or bookings in this period.</p><?php else: ?>
        <table class="table">
            <thead><tr><th>Service</th><th>Requests</th><th>Paid</th><th>Revenue</th></tr></thead>
            <?php foreach ($services as $r): ?>
                <tr><td><?= e($r['label']) ?></td><td><?= (int) $r['enquiries'] ?></td><td><?= (int) $r['paid'] ?></td><td><?= money($r['revenue']) ?></td></tr>
            <?php endforeach; ?>
        </table>
        <?php endif; ?>
    </section>
</div>

<div class="admin-cols three">
    <section class="card"><h2>By medium</h2><?= $bars($mediums) ?></section>
    <section class="card"><h2>By size</h2><?= $bars($sizes) ?></section>
    <section class="card"><h2>Frames</h2><?= $bars($frames, 'units', PRINT_FRAMES) ?></section>
</div>

<div class="admin-cols even">
    <section class="card"><h2>Orders by city</h2><?= $bars($areas, 'units') ?></section>
    <section class="card">
        <h2>Limited editions</h2>
        <?php if (!$editions): ?><p class="muted">No limited editions.</p><?php endif; ?>
        <div class="hbars">
            <?php foreach ($editions as $ed): ?>
                <div class="hbar"><span><?= e($ed['title']) ?></span>
                    <div class="hbar-track"><i style="width:<?= round(100 * $ed['editions_sold'] / max(1, $ed['edition_size'])) ?>%"></i></div>
                    <strong><?= (int) $ed['editions_sold'] ?>/<?= (int) $ed['edition_size'] ?></strong></div>
            <?php endforeach; ?>
        </div>
    </section>
</div>
<?php require __DIR__ . '/../layout/admin_footer.php'; ?>
