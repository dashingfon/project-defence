<?php
/**
 * One-time installer: creates the database, tables and the first administrator.
 * Delete this file after installation.
 */
require __DIR__ . '/includes/bootstrap.php';
require __DIR__ . '/includes/layout.php';

$errors = [];
$done = false;
$alreadyInstalled = false;

if (is_installed()) {
    $alreadyInstalled = (int) q_val("SELECT COUNT(*) FROM users WHERE role = 'admin'") > 0;
}

if (!$alreadyInstalled && is_post()) {
    csrf_verify();
    $name = trim($_POST['full_name'] ?? '');
    $email = strtolower(trim($_POST['email'] ?? ''));
    $pass = $_POST['password'] ?? '';

    if ($name === '' || mb_strlen($name) > 100) $errors[] = 'Enter the administrator name (max 100 characters).';
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) $errors[] = 'Enter a valid administrator email address.';
    if (strlen($pass) < 8) $errors[] = 'Password must be at least 8 characters.';

    if (!$errors) {
        try {
            if (cfg('driver') === 'mysql') {
                db(false)->exec('CREATE DATABASE IF NOT EXISTS `' . str_replace('`', '', cfg('name')) . '` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci');
                $file = 'schema.mysql.sql';
            } else {
                $file = 'schema.sqlite.sql';
            }
            $sql = preg_replace('/^\s*--.*$/m', '', file_get_contents(__DIR__ . '/sql/' . $file));
            foreach (array_filter(array_map('trim', explode(';', $sql))) as $stmt) {
                db()->exec($stmt);
            }
            q_run("INSERT INTO users (full_name, email, password_hash, role) VALUES (?, ?, ?, 'admin')",
                [$name, $email, password_hash($pass, PASSWORD_DEFAULT)]);
            $done = true;
        } catch (Throwable $ex) {
            $errors[] = 'Installation failed: ' . $ex->getMessage() . ' — check that MySQL is running in XAMPP and the settings in config.php are correct.';
        }
    }
}

page_start('Install', '', true);
?>
<section class="auth-card">
    <div class="auth-brand"><span class="brand-mark">C</span><?= e(cfg('app_name')) ?></div>
    <h1>System setup</h1>
<?php if ($alreadyInstalled): ?>
    <p class="muted">The system is already installed. For security, delete <code>install.php</code> from the project folder.</p>
    <a class="btn" href="login.php">Go to login</a>
<?php elseif ($done): ?>
    <div class="flash flash-success">Installation complete. The database and tables were created.</div>
    <p class="muted">Delete <code>install.php</code> from the project folder, then log in with the administrator account you just created.</p>
    <a class="btn" href="login.php">Go to login</a>
<?php else: ?>
    <p class="muted">Creates the <strong><?= e(cfg('driver') === 'mysql' ? cfg('name') : 'SQLite') ?></strong> database, the three tables (users, content_pillars, contents) and your administrator account.</p>
    <?php foreach ($errors as $er): ?><div class="flash flash-error"><?= e($er) ?></div><?php endforeach; ?>
    <form method="post" class="form" novalidate>
        <?= csrf_field() ?>
        <label>Administrator name<input name="full_name" required value="<?= e($_POST['full_name'] ?? '') ?>"></label>
        <label>Administrator email<input type="email" name="email" required value="<?= e($_POST['email'] ?? '') ?>"></label>
        <label>Password <small>(min. 8 characters)</small><input type="password" name="password" required minlength="8"></label>
        <button class="btn btn-block">Install system</button>
    </form>
<?php endif; ?>
</section>
<?php page_end();
