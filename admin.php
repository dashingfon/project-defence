<?php
require __DIR__ . '/includes/bootstrap.php';
require __DIR__ . '/includes/layout.php';
$admin = require_admin();
$aid = (int) $admin['user_id'];

if (is_post()) {
    csrf_verify();
    $action = $_POST['action'] ?? '';
    $uid = (int) ($_POST['user_id'] ?? 0);
    $target = q_one('SELECT user_id, full_name, role FROM users WHERE user_id = ?', [$uid]);

    if (!$target) {
        flash('error', 'User not found.');
    } elseif ($uid === $aid) {
        flash('error', 'You cannot change or delete your own account from here.');
    } elseif ($action === 'role') {
        $new = $target['role'] === 'admin' ? 'user' : 'admin';
        q_run('UPDATE users SET role = ? WHERE user_id = ?', [$new, $uid]);
        flash('success', "{$target['full_name']} is now " . ($new === 'admin' ? 'an administrator.' : 'a standard user.'));
    } elseif ($action === 'delete') {
        // Foreign keys cascade: the user's pillars and content are removed with the account.
        q_run('DELETE FROM contents WHERE user_id = ?', [$uid]);
        q_run('DELETE FROM content_pillars WHERE user_id = ?', [$uid]);
        q_run('DELETE FROM users WHERE user_id = ?', [$uid]);
        flash('success', "Account for {$target['full_name']} deleted, including their content.");
    }
    redirect('admin.php');
}

$totals = [
    'users'    => (int) q_val('SELECT COUNT(*) FROM users'),
    'contents' => (int) q_val('SELECT COUNT(*) FROM contents'),
    'pillars'  => (int) q_val('SELECT COUNT(*) FROM content_pillars'),
    'published' => (int) q_val("SELECT COUNT(*) FROM contents WHERE status = 'Published'"),
];
$users = q_all('SELECT u.user_id, u.full_name, u.email, u.role, u.created_at,
                (SELECT COUNT(*) FROM contents c WHERE c.user_id = u.user_id) AS n_content,
                (SELECT COUNT(*) FROM content_pillars p WHERE p.user_id = u.user_id) AS n_pillars
                FROM users u ORDER BY u.created_at DESC, u.user_id DESC');

page_start('Administration', 'admin');
?>
<div class="page-head"><div><p class="eyebrow">Basic administration</p><h1>Users &amp; system</h1></div></div>

<section class="stats">
    <div class="stat"><span class="stat-n"><?= $totals['users'] ?></span><span class="stat-l">Registered users</span></div>
    <div class="stat"><span class="stat-n"><?= $totals['contents'] ?></span><span class="stat-l">Content records</span></div>
    <div class="stat"><span class="stat-n"><?= $totals['published'] ?></span><span class="stat-l">Published</span></div>
    <div class="stat"><span class="stat-n"><?= $totals['pillars'] ?></span><span class="stat-l">Pillars</span></div>
</section>

<section class="card table-wrap">
    <table class="table">
        <thead><tr><th>Name</th><th>Email</th><th>Role</th><th class="num">Content</th><th class="num">Pillars</th><th>Joined</th><th></th></tr></thead>
        <tbody>
        <?php foreach ($users as $u): $self = (int) $u['user_id'] === $aid; ?>
            <tr>
                <td data-l="Name"><?= e($u['full_name']) ?><?= $self ? ' <span class="pill">you</span>' : '' ?></td>
                <td data-l="Email"><?= e($u['email']) ?></td>
                <td data-l="Role"><?= $u['role'] === 'admin' ? '<span class="badge s-published">Admin</span>' : 'User' ?></td>
                <td class="num" data-l="Content"><?= (int) $u['n_content'] ?></td>
                <td class="num" data-l="Pillars"><?= (int) $u['n_pillars'] ?></td>
                <td data-l="Joined"><?= e(date('j M Y', strtotime($u['created_at']))) ?></td>
                <td class="t-actions">
                    <?php if (!$self): ?>
                        <form method="post" data-confirm="Change the role of <?= e($u['full_name']) ?>?">
                            <?= csrf_field() ?><input type="hidden" name="action" value="role"><input type="hidden" name="user_id" value="<?= (int) $u['user_id'] ?>">
                            <button class="btn btn-ghost btn-sm"><?= $u['role'] === 'admin' ? 'Make user' : 'Make admin' ?></button>
                        </form>
                        <form method="post" data-confirm="Permanently delete <?= e($u['full_name']) ?> and all of their content?">
                            <?= csrf_field() ?><input type="hidden" name="action" value="delete"><input type="hidden" name="user_id" value="<?= (int) $u['user_id'] ?>">
                            <button class="btn btn-danger btn-sm">Delete</button>
                        </form>
                    <?php endif; ?>
                </td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
</section>
<p class="note">For privacy, administrators see account details and counts only, not the content users have planned.</p>
<?php page_end();
