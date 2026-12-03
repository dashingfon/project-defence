<?php
require __DIR__ . '/includes/bootstrap.php';
$user = require_login();

if (!is_post()) redirect('contents.php');
csrf_verify();

$back = safe_back($_POST['back'] ?? '');
$n = q_run('DELETE FROM contents WHERE content_id = ? AND user_id = ?', [(int) ($_POST['id'] ?? 0), (int) $user['user_id']]);

$n ? flash('success', 'Content deleted.') : flash('error', 'Content record not found.');
redirect($back);
