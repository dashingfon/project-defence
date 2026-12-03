<?php
require __DIR__ . '/includes/bootstrap.php';
$user = require_login();

if (!is_post()) redirect('contents.php');
csrf_verify();

$id = (int) ($_POST['id'] ?? 0);
$status = $_POST['status'] ?? '';
$back = safe_back($_POST['back'] ?? '');

if (!in_array($status, cfg('statuses'), true)) {
    flash('error', 'Invalid status.');
    redirect($back);
}

// user_id in the WHERE clause = ownership enforcement
$n = q_run('UPDATE contents SET status = ?, updated_at = CURRENT_TIMESTAMP WHERE content_id = ? AND user_id = ?',
    [$status, $id, (int) $user['user_id']]);

$n ? flash('success', "Status updated to $status.") : flash('error', 'Content record not found.');
redirect($back);
