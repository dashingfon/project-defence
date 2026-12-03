<?php
require __DIR__ . '/includes/bootstrap.php';
require __DIR__ . '/includes/layout.php';
$user = require_login();
$uid = (int) $user['user_id'];

$m = $_GET['m'] ?? date('Y-m');
if (!preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', $m)) $m = date('Y-m');

$first = strtotime($m . '-01');
$daysIn = (int) date('t', $first);
$startOffset = (int) date('N', $first) - 1;           // Monday = 0
$from = date('Y-m-01', $first);
$to = date('Y-m-t', $first);
$prev = date('Y-m', strtotime('-1 month', $first));
$next = date('Y-m', strtotime('+1 month', $first));
$today = date('Y-m-d');

$byDay = [];
foreach (q_all('SELECT content_id, title, platform, status, planned_date FROM contents
                WHERE user_id = ? AND planned_date BETWEEN ? AND ? ORDER BY planned_date, content_id', [$uid, $from, $to]) as $r) {
    $byDay[$r['planned_date']][] = $r;
}
$monthTotal = array_sum(array_map('count', $byDay));
$undated = (int) q_val('SELECT COUNT(*) FROM contents WHERE user_id = ? AND planned_date IS NULL', [$uid]);

$cells = $startOffset + $daysIn;
$rows = (int) ceil($cells / 7);

page_start('Content calendar', 'calendar');
?>
<div class="page-head">
    <div><p class="eyebrow">Planning view</p><h1><?= e(date('F Y', $first)) ?></h1></div>
    <div class="cal-nav">
        <a class="btn btn-ghost" href="calendar.php?m=<?= e($prev) ?>" aria-label="Previous month">←</a>
        <a class="btn btn-ghost" href="calendar.php">Today</a>
        <a class="btn btn-ghost" href="calendar.php?m=<?= e($next) ?>" aria-label="Next month">→</a>
    </div>
</div>
<p class="result-count"><?= $monthTotal ?> item<?= $monthTotal === 1 ? '' : 's' ?> planned this month
    <?php if ($undated): ?> · <a href="contents.php?sort=date"><?= $undated ?> unscheduled</a><?php endif; ?>
    · The calendar is a planning view; it does not publish posts.</p>

<div class="cal" role="grid" aria-label="Content calendar for <?= e(date('F Y', $first)) ?>">
    <?php foreach (['Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat', 'Sun'] as $d): ?><div class="cal-h" role="columnheader"><?= $d ?></div><?php endforeach; ?>
    <?php for ($i = 0; $i < $rows * 7; $i++):
        $day = $i - $startOffset + 1;
        if ($day < 1 || $day > $daysIn): ?>
            <div class="cal-c cal-empty" aria-hidden="true"></div>
        <?php continue; endif;
        $date = sprintf('%s-%02d', $m, $day);
        $items = $byDay[$date] ?? []; ?>
        <div class="cal-c <?= $date === $today ? 'is-today' : '' ?> <?= $items ? 'has-items' : '' ?>" role="gridcell">
            <div class="cal-top">
                <a class="cal-d" href="contents.php?from=<?= e($date) ?>&to=<?= e($date) ?>" title="View all content for this date"><?= $day ?></a>
                <a class="cal-add" href="content_form.php?date=<?= e($date) ?>" title="Add content on <?= e($date) ?>" aria-label="Add content on <?= e(fmt_date($date)) ?>">+</a>
            </div>
            <?php foreach (array_slice($items, 0, 3) as $it): ?>
                <a class="chip s-<?= e(strtolower($it['status'])) ?>" href="content_form.php?id=<?= (int) $it['content_id'] ?>" title="<?= e($it['title'] . ' — ' . $it['platform'] . ' · ' . $it['status']) ?>">
                    <b><?= e($it['platform']) ?></b> <?= e($it['title']) ?>
                </a>
            <?php endforeach; ?>
            <?php if (count($items) > 3): ?>
                <a class="more" href="contents.php?from=<?= e($date) ?>&to=<?= e($date) ?>">+<?= count($items) - 3 ?> more</a>
            <?php endif; ?>
        </div>
    <?php endfor; ?>
</div>

<div class="legend">
    <?php foreach (cfg('statuses') as $s): ?><span><?= badge($s) ?></span><?php endforeach; ?>
</div>
<?php page_end();
