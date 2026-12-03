<?php
/**
 * Shared page layout. page_start() / page_end() wrap every screen.
 */
function page_start(string $title, string $active = '', bool $auth = false): void
{
    $app = cfg('app_name');
    $user = current_user();
    $flashes = flash();
    ?>
<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= e($title) ?> · <?= e($app) ?></title>
<link rel="stylesheet" href="assets/css/style.css">
</head>
<body class="<?= $auth ? 'auth-body' : 'app-body' ?>">
<?php if (!$auth && $user): ?>
<header class="topbar">
    <button class="menu-btn" id="menuBtn" aria-label="Toggle menu" aria-expanded="false">☰</button>
    <a class="brand" href="dashboard.php"><span class="brand-mark">C</span><?= e($app) ?></a>
</header>
<aside class="sidebar" id="sidebar">
    <a class="brand" href="dashboard.php"><span class="brand-mark">C</span><?= e($app) ?></a>
    <nav>
        <?php
        $items = [
            'dashboard' => ['dashboard.php', 'Dashboard'],
            'contents'  => ['contents.php', 'All content'],
            'add'       => ['content_form.php', 'New content'],
            'calendar'  => ['calendar.php', 'Content calendar'],
            'pillars'   => ['pillars.php', 'Content pillars'],
        ];
        if ($user['role'] === 'admin') {
            $items['admin'] = ['admin.php', 'Administration'];
        }
        foreach ($items as $key => [$href, $label]) {
            echo '<a href="' . $href . '" class="' . ($active === $key ? 'active' : '') . '">' . e($label) . '</a>';
        }
        ?>
    </nav>
    <div class="side-user">
        <div class="who"><strong><?= e($user['full_name']) ?></strong><span><?= e($user['email']) ?></span></div>
        <a class="btn btn-ghost btn-sm" href="logout.php">Log out</a>
    </div>
</aside>
<?php endif; ?>
<main class="<?= $auth ? 'auth-main' : 'main' ?>">
<?php foreach ($flashes as $f): ?>
    <div class="flash flash-<?= e($f['type']) ?>" role="status"><?= e($f['msg']) ?><button class="flash-x" aria-label="Dismiss">×</button></div>
<?php endforeach; ?>
<?php
}

function page_end(): void
{
    ?>
</main>
<script src="assets/js/app.js"></script>
</body>
</html>
<?php
}

/** One row in a content list (used on dashboard + all content). */
function content_row(array $r, string $back): void
{
    $statuses = cfg('statuses');
    ?>
<article class="item">
    <div class="item-main">
        <div class="item-top">
            <span class="plat"><?= e($r['platform']) ?></span>
            <?php if (!empty($r['pillar_name'])): ?><span class="pill"><?= e($r['pillar_name']) ?></span><?php endif; ?>
        </div>
        <h3><a href="content_form.php?id=<?= (int) $r['content_id'] ?>"><?= e($r['title']) ?></a></h3>
        <?php if (!empty($r['caption'])): ?><p class="cap"><?= e(mb_strimwidth($r['caption'], 0, 140, '…')) ?></p><?php endif; ?>
        <div class="item-meta">
            <span class="date <?= (!empty($r['planned_date']) && $r['planned_date'] < date('Y-m-d') && $r['status'] !== 'Published') ? 'overdue' : '' ?>">
                <?= e(fmt_date($r['planned_date'])) ?>
            </span>
        </div>
    </div>
    <div class="item-side">
        <form method="post" action="content_status.php" class="status-form">
            <?= csrf_field() ?>
            <input type="hidden" name="id" value="<?= (int) $r['content_id'] ?>">
            <input type="hidden" name="back" value="<?= e($back) ?>">
            <label class="sr-only" for="st<?= (int) $r['content_id'] ?>">Status</label>
            <select name="status" id="st<?= (int) $r['content_id'] ?>" class="status-select s-<?= e(strtolower($r['status'])) ?>" data-autosubmit>
                <?php foreach ($statuses as $s): ?>
                    <option <?= $s === $r['status'] ? 'selected' : '' ?>><?= e($s) ?></option>
                <?php endforeach; ?>
            </select>
            <noscript><button class="btn btn-sm">Save</button></noscript>
        </form>
        <div class="item-actions">
            <a class="btn btn-ghost btn-sm" href="content_form.php?id=<?= (int) $r['content_id'] ?>">Edit</a>
            <form method="post" action="content_delete.php" data-confirm="Delete “<?= e($r['title']) ?>”? This cannot be undone.">
                <?= csrf_field() ?>
                <input type="hidden" name="id" value="<?= (int) $r['content_id'] ?>">
                <input type="hidden" name="back" value="<?= e($back) ?>">
                <button class="btn btn-danger btn-sm">Delete</button>
            </form>
        </div>
    </div>
</article>
<?php
}
