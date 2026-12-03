<?php
require __DIR__ . '/includes/bootstrap.php';
require __DIR__ . '/includes/layout.php';

if (current_user()) redirect('dashboard.php');

$error = '';
$email = '';

if (is_post()) {
    csrf_verify();
    $email = strtolower(trim($_POST['email'] ?? ''));
    $pass = $_POST['password'] ?? '';

    $u = $email !== '' ? q_one('SELECT user_id, password_hash FROM users WHERE email = ?', [$email]) : null;
    // Same message for unknown email and wrong password: reveals nothing about accounts.
    if ($u && password_verify($pass, $u['password_hash'])) {
        session_regenerate_id(true);
        $_SESSION['uid'] = (int) $u['user_id'];
        redirect('dashboard.php');
    }
    $error = 'Invalid email or password. Please try again.';
}

page_start('Log in', '', true);
?>
<section class="auth-card">
    <div class="auth-brand"><span class="brand-mark">C</span><?= e(cfg('app_name')) ?></div>
    <h1>Welcome back</h1>
    <p class="muted">Log in to manage your content calendar.</p>
    <?php if ($error): ?><div class="flash flash-error"><?= e($error) ?></div><?php endif; ?>
    <form method="post" class="form" novalidate>
        <?= csrf_field() ?>
        <label>Email address<input type="email" name="email" required value="<?= e($email) ?>" autocomplete="email" autofocus></label>
        <label>Password<input type="password" name="password" required autocomplete="current-password"></label>
        <button class="btn btn-block">Log in</button>
    </form>
    <p class="auth-alt">New here? <a href="register.php">Create an account</a></p>
</section>
<?php page_end();
