<?php
require __DIR__ . '/includes/bootstrap.php';
require __DIR__ . '/includes/layout.php';

if (current_user()) redirect('dashboard.php');

$errors = [];
$name = $email = '';

if (is_post()) {
    csrf_verify();
    $name = trim($_POST['full_name'] ?? '');
    $email = strtolower(trim($_POST['email'] ?? ''));
    $pass = $_POST['password'] ?? '';
    $confirm = $_POST['confirm'] ?? '';

    if ($name === '') $errors[] = 'Full name is required.';
    elseif (mb_strlen($name) > 100) $errors[] = 'Full name must be 100 characters or fewer.';
    if (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 150) $errors[] = 'Enter a valid email address.';
    if (strlen($pass) < 8) $errors[] = 'Password must be at least 8 characters.';
    if ($pass !== $confirm) $errors[] = 'Passwords do not match.';

    if (!$errors && q_val('SELECT COUNT(*) FROM users WHERE email = ?', [$email])) {
        $errors[] = 'That email address is already registered. Try logging in instead.';
    }

    if (!$errors) {
        try {
            q_run("INSERT INTO users (full_name, email, password_hash, role) VALUES (?, ?, ?, 'user')",
                [$name, $email, password_hash($pass, PASSWORD_DEFAULT)]);
            flash('success', 'Account created successfully. You can now log in.');
            redirect('login.php');
        } catch (PDOException $ex) {
            $errors[] = 'That email address is already registered.';
        }
    }
}

page_start('Create account', '', true);
?>
<section class="auth-card">
    <div class="auth-brand"><span class="brand-mark">C</span><?= e(cfg('app_name')) ?></div>
    <h1>Create your account</h1>
    <p class="muted">Plan, organise and track your social media content in one place.</p>
    <?php foreach ($errors as $er): ?><div class="flash flash-error"><?= e($er) ?></div><?php endforeach; ?>
    <form method="post" class="form" novalidate>
        <?= csrf_field() ?>
        <label>Full name<input name="full_name" required maxlength="100" value="<?= e($name) ?>" autocomplete="name"></label>
        <label>Email address<input type="email" name="email" required maxlength="150" value="<?= e($email) ?>" autocomplete="email"></label>
        <label>Password <small>(min. 8 characters)</small><input type="password" name="password" required minlength="8" autocomplete="new-password"></label>
        <label>Confirm password<input type="password" name="confirm" required minlength="8" autocomplete="new-password"></label>
        <button class="btn btn-block">Create account</button>
    </form>
    <p class="auth-alt">Already registered? <a href="login.php">Log in</a></p>
</section>
<?php page_end();
