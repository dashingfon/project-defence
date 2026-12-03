<?php
require __DIR__ . '/includes/bootstrap.php';
require __DIR__ . '/includes/layout.php';
$user = require_login();
$uid = (int) $user['user_id'];
$today = date('Y-m-d');
$week = date('Y-m-d', strtotime('+7 days'));

// All figures are calculated from the database (Chapter 4.3.2)
$total = (int) q_val('SELECT COUNT(*) FROM contents WHERE user_id = ?', [$uid]);
$byStatus = array_fill_keys(cfg('statuses'), 0);
foreach (q_all('SELECT status, COUNT(*) AS n FROM contents WHERE user_id = ? GROUP BY status', [$uid]) as $r) {
    $byStatus[$r['status']] = (int) $r['n'];
}
$overdue = (int) q_val("SELECT COUNT(*) FROM contents WHERE user_id = ? AND status <> 'Published' AND planned_date < ?", [$uid, $today]);
$undated = (int) q_val('SELECT COUNT(*) FROM contents WHERE user_id = ? AND planned_date IS NULL', [$uid]);

$base = 'SELECT c.*, p.pillar_name FROM contents c LEFT JOIN content_pillars p ON p.pillar_id = c.pillar_id WHERE c.user_id = ?';
$upcoming = q_all($base . " AND c.planned_date BETWEEN ? AND ? AND c.status <> 'Published' ORDER BY c.planned_date ASC, c.content_id ASC LIMIT 6", [$uid, $today, $week]);
$recent = q_all($base . ' ORDER BY c.updated_at DESC, c.content_id DESC LIMIT 5', [$uid]);

$pillars = q_all('SELECT p.pillar_name, COUNT(c.content_id) AS n FROM content_pillars p
                  LEFT JOIN contents c ON c.pillar_id = p.pillar_id
                  WHERE p.user_id = ? GROUP BY p.pillar_id, p.pillar_name ORDER BY n DESC, p.pillar_name', [$uid]);
$unassigned = (int) q_val('SELECT COUNT(*) FROM contents WHERE user_id = ? AND pillar_id IS NULL', [$uid]);
$maxP = max(1, $unassigned, ...array_map(fn($p) => (int) $p['n'], $pillars ?: [['n' => 0]]));

$hour = (int) date('G');
$greet = $hour < 12 ? 'Good morning' : ($hour < 17 ? 'Good afternoon' : 'Good evening');

page_start('Dashboard', 'dashboard');
?>
<div class="page-head">
    <div>
        <p class="eyebrow"><?= e(date('l, j F Y')) ?></p>
        <h1><?= e($greet) ?>, <?= e(explode(' ', $user['full_name'])[0]) ?></h1>
    </div>
    <a class="btn" href="content_form.php">+ New content</a>
</div>

<section class="stats">
    <div class="stat"><span class="stat-n"><?= $total ?></span><span class="stat-l">Total content</span></div>
    <?php foreach ($byStatus as $s => $n): ?>
        <a class="stat" href="contents.php?status=<?= e($s) ?>"><span class="stat-n"><?= $n ?></span><span class="stat-l"><?= badge($s) ?></span></a>
    <?php endforeach; ?>
    <a class="stat <?= $overdue ? 'stat-alert' : '' ?>" href="contents.php?overdue=1"><span class="stat-n"><?= $overdue ?></span><span class="stat-l">Past planned date</span></a>
</section>

<div class="grid-2">
    <section class="card">
        <div class="card-head"><h2>Coming up · next 7 days</h2><a href="calendar.php">Open calendar →</a></div>
        <?php if (!$upcoming): ?>
            <p class="empty">Nothing scheduled for the next week. <a href="content_form.php">Plan a post</a>.</p>
        <?php else: foreach ($upcoming as $r) content_row($r, 'dashboard.php'); endif; ?>
    </section>

    <section class="card">
        <div class="card-head"><h2>Content by pillar</h2><a href="pillars.php">Manage →</a></div>
        <?php if (!$pillars && !$unassigned): ?>
            <p class="empty">No content yet. Create pillars to group your posts by theme.</p>
        <?php else: ?>
            <ul class="bars">
                <?php foreach ($pillars as $p): ?>
                    <li><span class="bar-l"><?= e($p['pillar_name']) ?></span>
                        <span class="bar"><i style="width:<?= round($p['n'] / $maxP * 100) ?>%"></i></span>
                        <span class="bar-n"><?= (int) $p['n'] ?></span></li>
                <?php endforeach; ?>
                <?php if ($unassigned): ?>
                    <li class="muted"><span class="bar-l">No pillar</span>
                        <span class="bar"><i style="width:<?= round($unassigned / $maxP * 100) ?>%"></i></span>
                        <span class="bar-n"><?= $unassigned ?></span></li>
                <?php endif; ?>
            </ul>
        <?php endif; ?>
        <?php if ($undated): ?><p class="note"><?= $undated ?> item<?= $undated > 1 ? 's have' : ' has' ?> no planned date yet.</p><?php endif; ?>
    </section>
</div>

<section class="card">
    <div class="card-head"><h2>Recently updated</h2><a href="contents.php">View all →</a></div>
    <?php if (!$recent): ?>
        <p class="empty">Your content library is empty. <a href="content_form.php">Add your first idea</a>.</p>
    <?php else: foreach ($recent as $r) content_row($r, 'dashboard.php'); endif; ?>
</section>
<?php page_end();
