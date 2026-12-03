<?php
/**
 * Bootstrap: config, session, database (PDO + prepared statements), security helpers.
 */
$GLOBALS['CFG'] = require __DIR__ . '/../config.php';

function cfg(string $key)
{
    return $GLOBALS['CFG'][$key];
}

session_name('smcms_sid');
session_set_cookie_params(['httponly' => true, 'samesite' => 'Lax', 'path' => '/']);
session_start();

/* ---------- Database ---------- */

function db(bool $withDb = true): PDO
{
    static $pool = [];
    $k = (int) $withDb;
    if (isset($pool[$k])) {
        return $pool[$k];
    }
    $c = $GLOBALS['CFG'];
    $opts = [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    ];
    if ($c['driver'] === 'sqlite') {
        $dir = dirname($c['sqlite_path']);
        if (!is_dir($dir)) {
            mkdir($dir, 0775, true);
        }
        $pdo = new PDO('sqlite:' . $c['sqlite_path'], null, null, $opts);
        $pdo->exec('PRAGMA foreign_keys = ON');
    } else {
        $dsn = "mysql:host={$c['host']};port={$c['port']};" . ($withDb ? "dbname={$c['name']};" : '') . 'charset=utf8mb4';
        $opts[PDO::ATTR_EMULATE_PREPARES] = false;
        $pdo = new PDO($dsn, $c['user'], $c['pass'], $opts);
    }
    return $pool[$k] = $pdo;
}

function is_installed(): bool
{
    try {
        db()->query('SELECT 1 FROM users LIMIT 1');
        return true;
    } catch (Throwable $e) {
        return false;
    }
}

function q_all(string $sql, array $p = []): array
{
    $s = db()->prepare($sql);
    $s->execute($p);
    return $s->fetchAll();
}

function q_one(string $sql, array $p = []): ?array
{
    $s = db()->prepare($sql);
    $s->execute($p);
    $r = $s->fetch();
    return $r === false ? null : $r;
}

function q_val(string $sql, array $p = [])
{
    $s = db()->prepare($sql);
    $s->execute($p);
    return $s->fetchColumn();
}

function q_run(string $sql, array $p = []): int
{
    $s = db()->prepare($sql);
    $s->execute($p);
    return $s->rowCount();
}

/* ---------- Output / request helpers ---------- */

function e($v): string
{
    return htmlspecialchars((string) $v, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function redirect(string $url): void
{
    header('Location: ' . $url);
    exit;
}

function is_post(): bool
{
    return ($_SERVER['REQUEST_METHOD'] ?? '') === 'POST';
}

function flash(?string $type = null, ?string $msg = null): ?array
{
    if ($type !== null) {
        $_SESSION['flash'][] = ['type' => $type, 'msg' => $msg];
        return null;
    }
    $f = $_SESSION['flash'] ?? [];
    unset($_SESSION['flash']);
    return $f;
}

function csrf_token(): string
{
    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf'];
}

function csrf_field(): string
{
    return '<input type="hidden" name="csrf" value="' . e(csrf_token()) . '">';
}

function csrf_verify(): void
{
    if (!hash_equals($_SESSION['csrf'] ?? '', (string) ($_POST['csrf'] ?? ''))) {
        http_response_code(419);
        exit('Your session token has expired. Please go back, refresh the page and try again.');
    }
}

/** Allow redirects only to our own list/dashboard/calendar pages. */
function safe_back(?string $b, string $fallback = 'contents.php'): string
{
    if ($b && preg_match('/^(contents|dashboard|calendar)\.php(\?[A-Za-z0-9_=&%.+\-]*)?$/', $b)) {
        return $b;
    }
    return $fallback;
}

function valid_date(?string $d): bool
{
    if ($d === null || $d === '') {
        return false;
    }
    $dt = DateTime::createFromFormat('Y-m-d', $d);
    return $dt && $dt->format('Y-m-d') === $d;
}

function fmt_date(?string $d, string $f = 'D, j M Y'): string
{
    return $d ? date($f, strtotime($d)) : 'No date set';
}

function badge(string $status): string
{
    return '<span class="badge s-' . e(strtolower($status)) . '">' . e($status) . '</span>';
}

/* ---------- Authentication ---------- */

function current_user(): ?array
{
    static $u = false;
    if ($u !== false) {
        return $u;
    }
    if (empty($_SESSION['uid'])) {
        return $u = null;
    }
    return $u = q_one('SELECT user_id, full_name, email, role FROM users WHERE user_id = ?', [$_SESSION['uid']]);
}

function require_login(): array
{
    $u = current_user();
    if (!$u) {
        flash('error', 'Please log in to continue.');
        redirect('login.php');
    }
    return $u;
}

function require_admin(): array
{
    $u = require_login();
    if ($u['role'] !== 'admin') {
        http_response_code(403);
        exit('Access denied. Administrator privileges are required.');
    }
    return $u;
}

/* ---------- First-run check ---------- */

if (basename($_SERVER['SCRIPT_NAME'] ?? '') !== 'install.php' && !is_installed()) {
    redirect('install.php');
}
