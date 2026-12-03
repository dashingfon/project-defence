<?php
require __DIR__ . '/includes/bootstrap.php';
require __DIR__ . '/includes/layout.php';
$user = require_login();
$uid = (int) $user['user_id'];

// ---- Filters (all scoped to the logged-in user) ----
$q        = trim($_GET['q'] ?? '');
$pillar   = $_GET['pillar'] ?? '';
$platform = $_GET['platform'] ?? '';
$status   = $_GET['status'] ?? '';
$from     = $_GET['from'] ?? '';
$to       = $_GET['to'] ?? '';
$overdue  = !empty($_GET['overdue']);
$sort     = ($_GET['sort'] ?? 'date') === 'recent' ? 'recent' : 'date';
$page     = max(1, (int) ($_GET['page'] ?? 1));

$where = ['c.user_id = ?'];
$params = [$uid];

if ($q !== '') {
    // '!' as the LIKE escape character works identically on MySQL and SQLite
    $like = '%' . str_replace(['!', '%', '_'], ['!!', '!%', '!_'], $q) . '%';
    $where[] = "(c.title LIKE ? ESCAPE '!' OR c.caption LIKE ? ESCAPE '!' OR c.description LIKE ? ESCAPE '!')";
    array_push($params, $like, $like, $like);
}
if ($pillar === 'none') {
    $where[] = 'c.pillar_id IS NULL';
} elseif ($pillar !== '' && ctype_digit($pillar)) {
    $where[] = 'c.pillar_id = ?';
    $params[] = (int) $pillar;
}
if (in_array($platform, cfg('platforms'), true)) {
    $where[] = 'c.platform = ?';
    $params[] = $platform;
}
if (in_array($status, cfg('statuses'), true)) {
    $where[] = 'c.status = ?';
    $params[] = $status;
}
if (valid_date($from)) {
    $where[] = 'c.planned_date >= ?';
    $params[] = $from;
}
if (valid_date($to)) {
    $where[] = 'c.planned_date <= ?';
    $params[] = $to;
}
if ($overdue) {
    $where[] = "c.status <> 'Published' AND c.planned_date < ?";
    $params[] = date('Y-m-d');
}
$W = implode(' AND ', $where);

$per = (int) cfg('per_page');
$total = (int) q_val("SELECT COUNT(*) FROM contents c WHERE $W", $params);
$pages = max(1, (int) ceil($total / $per));
$page = min($page, $pages);
$offset = ($page - 1) * $per;
$order = $sort === 'recent'
    ? 'c.updated_at DESC, c.content_id DESC'
    : '(c.planned_date IS NULL), c.planned_date ASC, c.content_id DESC';

$rows = q_all("SELECT c.*, p.pillar_name FROM contents c
               LEFT JOIN content_pillars p ON p.pillar_id = c.pillar_id
               WHERE $W ORDER BY $order LIMIT $per OFFSET $offset", $params);

$pillarList = q_all('SELECT pillar_id, pillar_name FROM content_pillars WHERE user_id = ? ORDER BY pillar_name', [$uid]);

$filters = array_filter([
    'q' => $q, 'pillar' => $pillar, 'platform' => $platform, 'status' => $status,
    'from' => $from, 'to' => $to, 'overdue' => $overdue ? 1 : '', 'sort' => $sort === 'recent' ? 'recent' : '',
], fn($v) => $v !== '');
$qs = http_build_query($filters);
$back = 'contents.php' . ($qs || $page > 1 ? '?' . http_build_query($filters + ($page > 1 ? ['page' => $page] : [])) : '');
$isFiltered = (bool) array_diff_key($filters, ['sort' => 1]);

page_start('All content', 'contents');
?>
<div class="page-head">
    <div><p class="eyebrow">Content library</p><h1>All content</h1></div>
    <a class="btn" href="content_form.php">+ New content</a>
</div>

<form method="get" class="filters card" role="search">
    <label class="f-search">Search
        <input type="search" name="q" value="<?= e($q) ?>" placeholder="Title, caption or description">
    </label>
    <label>Pillar
        <select name="pillar">
            <option value="">All pillars</option>
            <option value="none" <?= $pillar === 'none' ? 'selected' : '' ?>>No pillar</option>
            <?php foreach ($pillarList as $p): ?>
                <option value="<?= (int) $p['pillar_id'] ?>" <?= $pillar == $p['pillar_id'] ? 'selected' : '' ?>><?= e($p['pillar_name']) ?></option>
            <?php endforeach; ?>
        </select>
    </label>
    <label>Platform
        <select name="platform">
            <option value="">All platforms</option>
            <?php foreach (cfg('platforms') as $p): ?><option <?= $platform === $p ? 'selected' : '' ?>><?= e($p) ?></option><?php endforeach; ?>
        </select>
    </label>
    <label>Status
        <select name="status">
            <option value="">All statuses</option>
            <?php foreach (cfg('statuses') as $s): ?><option <?= $status === $s ? 'selected' : '' ?>><?= e($s) ?></option><?php endforeach; ?>
        </select>
    </label>
    <label>From<input type="date" name="from" value="<?= e(valid_date($from) ? $from : '') ?>"></label>
    <label>To<input type="date" name="to" value="<?= e(valid_date($to) ? $to : '') ?>"></label>
    <label>Sort
        <select name="sort">
            <option value="date" <?= $sort === 'date' ? 'selected' : '' ?>>Planned date</option>
            <option value="recent" <?= $sort === 'recent' ? 'selected' : '' ?>>Recently updated</option>
        </select>
    </label>
    <?php if ($overdue): ?><input type="hidden" name="overdue" value="1"><?php endif; ?>
    <div class="f-actions">
        <button class="btn">Apply</button>
        <?php if ($isFiltered): ?><a class="btn btn-ghost" href="contents.php">Clear</a><?php endif; ?>
    </div>
</form>

<p class="result-count">
    <?= $total ?> result<?= $total === 1 ? '' : 's' ?>
    <?= $overdue ? '· past planned date and not yet published' : '' ?>
</p>

<section class="card list">
<?php if (!$rows): ?>
    <p class="empty">
        <?= $isFiltered ? 'No content matches these filters.' : 'No content yet.' ?>
        <a href="<?= $isFiltered ? 'contents.php' : 'content_form.php' ?>"><?= $isFiltered ? 'Clear filters' : 'Add your first idea' ?></a>
    </p>
<?php else: foreach ($rows as $r) content_row($r, $back); endif; ?>
</section>

<?php if ($pages > 1): ?>
<nav class="pager" aria-label="Pagination">
    <?php for ($i = 1; $i <= $pages; $i++): ?>
        <a class="<?= $i === $page ? 'active' : '' ?>" href="contents.php?<?= e(http_build_query($filters + ['page' => $i])) ?>"><?= $i ?></a>
    <?php endfor; ?>
</nav>
<?php endif; ?>
<?php page_end();
