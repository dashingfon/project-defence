<?php
require __DIR__ . '/includes/bootstrap.php';
require __DIR__ . '/includes/layout.php';
$user = require_login();
$uid = (int) $user['user_id'];

$starter = ['Education', 'Promotion', 'Entertainment', 'Product information', 'Announcements'];

function add_pillar(int $uid, string $name): bool
{
    if (q_val('SELECT COUNT(*) FROM content_pillars WHERE user_id = ? AND LOWER(pillar_name) = LOWER(?)', [$uid, $name])) {
        return false;
    }
    q_run('INSERT INTO content_pillars (user_id, pillar_name) VALUES (?, ?)', [$uid, $name]);
    return true;
}

if (is_post()) {
    csrf_verify();
    $action = $_POST['action'] ?? '';
    $name = trim($_POST['pillar_name'] ?? '');
    $pid = (int) ($_POST['pillar_id'] ?? 0);

    if ($action === 'add') {
        if ($name === '' || mb_strlen($name) > 80) flash('error', 'Enter a pillar name (max 80 characters).');
        elseif (add_pillar($uid, $name)) flash('success', "Pillar “{$name}” created.");
        else flash('error', 'You already have a pillar with that name.');
    } elseif ($action === 'starter') {
        $n = 0;
        foreach ($starter as $s) $n += add_pillar($uid, $s) ? 1 : 0;
        flash('success', $n ? "$n suggested pillars added. Rename or delete them any time." : 'Those pillars already exist.');
    } elseif ($action === 'rename') {
        $dup = q_val('SELECT COUNT(*) FROM content_pillars WHERE user_id = ? AND LOWER(pillar_name) = LOWER(?) AND pillar_id <> ?', [$uid, $name, $pid]);
        if ($name === '' || mb_strlen($name) > 80) flash('error', 'Enter a pillar name (max 80 characters).');
        elseif ($dup) flash('error', 'You already have a pillar with that name.');
        else {
            q_run('UPDATE content_pillars SET pillar_name = ? WHERE pillar_id = ? AND user_id = ?', [$name, $pid, $uid]);
            flash('success', 'Pillar renamed.');
        }
    } elseif ($action === 'delete') {
        // Content stays; its pillar becomes empty (ON DELETE SET NULL).
        // We null it explicitly too, so the behaviour never depends on DB settings.
        if (q_val('SELECT COUNT(*) FROM content_pillars WHERE pillar_id = ? AND user_id = ?', [$pid, $uid])) {
            q_run('UPDATE contents SET pillar_id = NULL WHERE pillar_id = ? AND user_id = ?', [$pid, $uid]);
            q_run('DELETE FROM content_pillars WHERE pillar_id = ? AND user_id = ?', [$pid, $uid]);
            flash('success', 'Pillar deleted. Its content was kept and is now unassigned.');
        } else {
            flash('error', 'Pillar not found.');
        }
    }
    redirect('pillars.php');
}

$pillars = q_all('SELECT p.pillar_id, p.pillar_name, COUNT(c.content_id) AS n
                  FROM content_pillars p LEFT JOIN contents c ON c.pillar_id = p.pillar_id
                  WHERE p.user_id = ? GROUP BY p.pillar_id, p.pillar_name ORDER BY p.pillar_name', [$uid]);

page_start('Content pillars', 'pillars');
?>
<div class="page-head">
    <div><p class="eyebrow">Organise by theme</p><h1>Content pillars</h1></div>
</div>
<p class="lead">Pillars are the broad themes your content falls under — for example education, promotion or announcements. Create the ones that suit your own strategy.</p>

<form method="post" class="card inline-form">
    <?= csrf_field() ?><input type="hidden" name="action" value="add">
    <label class="grow">New pillar<input name="pillar_name" maxlength="80" required placeholder="e.g. Behind the scenes"></label>
    <button class="btn">Add pillar</button>
</form>

<section class="card">
<?php if (!$pillars): ?>
    <p class="empty">You have no pillars yet.</p>
    <form method="post" class="center">
        <?= csrf_field() ?><input type="hidden" name="action" value="starter">
        <button class="btn btn-ghost">Add suggested pillars (<?= e(implode(', ', $starter)) ?>)</button>
    </form>
<?php else: foreach ($pillars as $p): ?>
    <div class="pillar-row">
        <form method="post" class="pillar-edit">
            <?= csrf_field() ?><input type="hidden" name="action" value="rename"><input type="hidden" name="pillar_id" value="<?= (int) $p['pillar_id'] ?>">
            <label class="sr-only" for="pn<?= (int) $p['pillar_id'] ?>">Pillar name</label>
            <input id="pn<?= (int) $p['pillar_id'] ?>" name="pillar_name" value="<?= e($p['pillar_name']) ?>" maxlength="80" required>
            <button class="btn btn-ghost btn-sm">Rename</button>
        </form>
        <a class="count" href="contents.php?pillar=<?= (int) $p['pillar_id'] ?>"><?= (int) $p['n'] ?> item<?= (int) $p['n'] === 1 ? '' : 's' ?></a>
        <form method="post" data-confirm="Delete the pillar “<?= e($p['pillar_name']) ?>”? Its <?= (int) $p['n'] ?> content item(s) will be kept but unassigned.">
            <?= csrf_field() ?><input type="hidden" name="action" value="delete"><input type="hidden" name="pillar_id" value="<?= (int) $p['pillar_id'] ?>">
            <button class="btn btn-danger btn-sm">Delete</button>
        </form>
    </div>
<?php endforeach; endif; ?>
</section>
<?php page_end();
