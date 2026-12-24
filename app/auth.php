<?php
declare(strict_types=1);
/** Logins for customers and staff: hashed passwords, lockout after repeated failures, email resets. */

const MAX_FAILS = 5;
const LOCK_MINUTES = 15;

/** Returns the user row, or an error message string. $table is 'customers' or 'staff'. */
function attempt_login(string $table, string $email, string $password): array|string
{
    $u = q("SELECT * FROM $table WHERE email = ?", [trim($email)])->fetch();
    // Same work whether or not the account exists, so timing does not reveal which emails are registered.
    $hash = $u['password_hash'] ?? password_hash('no such account', PASSWORD_DEFAULT);
    $ok = password_verify($password, $hash);

    if ($u && $u['locked_until'] && $u['locked_until'] > date('Y-m-d H:i:s')) {
        return 'Too many attempts. Please try again in ' . LOCK_MINUTES . ' minutes or reset your password.';
    }
    if (!$u || !$u['password_hash'] || !$ok) {
        if ($u) {
            $fails = $u['failed_logins'] + 1;
            q("UPDATE $table SET failed_logins = ?, locked_until = ? WHERE id = ?",
                [$fails >= MAX_FAILS ? 0 : $fails, $fails >= MAX_FAILS ? date('Y-m-d H:i:s', time() + LOCK_MINUTES * 60) : null, $u['id']]);
        }
        return 'That email and password do not match.';
    }
    if (password_needs_rehash($u['password_hash'], PASSWORD_DEFAULT)) {
        q("UPDATE $table SET password_hash = ? WHERE id = ?", [password_hash($password, PASSWORD_DEFAULT), $u['id']]);
    }
    q("UPDATE $table SET failed_logins = 0, locked_until = NULL WHERE id = ?", [$u['id']]);
    session_regenerate_id(true);
    return $u;
}

function password_problem(string $pw): ?string
{
    return mb_strlen($pw) < 10 ? 'Use at least 10 characters for your password.' : null;
}

/** Email a one-hour reset link. Always behaves the same whether or not the email exists. */
function send_reset(string $who, string $email): void
{
    $table = $who === 'staff' ? 'staff' : 'customers';
    $u = q("SELECT id, name, email FROM $table WHERE email = ?", [trim($email)])->fetch();
    if (!$u) {
        return;
    }
    // Without a saved website address the link would be built from the request's Host header, which a
    // visitor controls: someone could get a real reset link pointing at their own site. Never send one then.
    if (!setting('site_url') && !is_dev()) {
        error_log('Alora: password reset not sent, set the website address in admin Settings first');
        return;
    }
    $token = bin2hex(random_bytes(32));
    q('DELETE FROM password_resets WHERE who = ? AND user_id = ?', [$who, $u['id']]);
    q('INSERT INTO password_resets VALUES (?, ?, ?, ?)', [hash('sha256', $token), $who, $u['id'], date('Y-m-d H:i:s', time() + 3600)]);
    $url = site_url(($who === 'staff' ? '/admin/reset/' : '/account/reset/') . '?t=' . $token);
    $html = email_html('reset', ['name' => $u['name'], 'url' => $url]);
    send_mail($u['email'], 'Reset your ' . setting('shop_name', 'Alora') . ' password', $html);
}

/** Use a reset token: returns the user id or null. The token works once. */
function use_reset(string $who, string $token, ?string $newPassword = null): ?int
{
    $row = q('SELECT * FROM password_resets WHERE token_hash = ? AND who = ? AND expires_at > ?',
        [hash('sha256', $token), $who, date('Y-m-d H:i:s')])->fetch();
    if (!$row) {
        return null;
    }
    if ($newPassword !== null) {
        $table = $who === 'staff' ? 'staff' : 'customers';
        q("UPDATE $table SET password_hash = ?, failed_logins = 0, locked_until = NULL WHERE id = ?",
            [password_hash($newPassword, PASSWORD_DEFAULT), $row['user_id']]);
        q('DELETE FROM password_resets WHERE token_hash = ?', [$row['token_hash']]);
        if ($who === 'staff') {
            q('DELETE FROM app_devices WHERE staff_id = ?', [$row['user_id']]);   // new password: every phone signs in again
        }
        session_regenerate_id(true);
    }
    return (int) $row['user_id'];
}

function customer(): ?array
{
    static $c = false;
    if ($c === false) {
        $c = isset($_SESSION['customer_id']) ? (q('SELECT * FROM customers WHERE id = ?', [$_SESSION['customer_id']])->fetch() ?: null) : null;
    }
    return $c;
}

function staff(): ?array
{
    static $s = false;
    if ($s === false) {
        if (!isset($_SESSION['staff_id']) && ($d = app_device())) {
            session_regenerate_id(true);
            $_SESSION['staff_id'] = $d['staff_id'];
        }
        $s = isset($_SESSION['staff_id']) ? (q('SELECT * FROM staff WHERE id = ?', [$_SESSION['staff_id']])->fetch() ?: null) : null;
    }
    return $s;
}

// ---- The Alora phone app: a phone stays signed in with its own long random key (only the hash is stored) ----

const APP_COOKIE = 'alora_app';
const APP_DAYS = 90;                                       // not opened for this long: sign in again

function app_cookie(string $value, int $expires): void
{
    $https = ($_SERVER['HTTPS'] ?? '') === 'on' || ($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https';
    setcookie(APP_COOKIE, $value, ['expires' => $expires, 'path' => '/admin/', 'secure' => $https, 'httponly' => true, 'samesite' => 'Lax']);
}

/** This phone's row, or null when it is not a remembered phone. */
function app_device(): ?array
{
    $t = $_COOKIE[APP_COOKIE] ?? '';
    return is_string($t) && strlen($t) === 64
        ? (q("SELECT * FROM app_devices WHERE token_hash = ? AND seen_at > datetime('now', ?)", [hash('sha256', $t), '-' . APP_DAYS . ' days'])->fetch() ?: null)
        : null;
}

/** Remember this phone for the signed-in staff member (or refresh it), and return its row. */
function app_remember(array $staff): array
{
    $d = app_device();
    if ($d && (int) $d['staff_id'] === (int) $staff['id']) {
        q("UPDATE app_devices SET seen_at = datetime('now') WHERE id = ?", [$d['id']]);
        app_cookie($_COOKIE[APP_COOKIE], time() + APP_DAYS * 86400);
        return $d;
    }
    $ua = (string) ($_SERVER['HTTP_USER_AGENT'] ?? '');
    $label = match (true) { str_contains($ua, 'Android') => 'Android phone', (bool) preg_match('/iPhone|iPad/', $ua) => 'iPhone or iPad', default => 'Computer' };
    $token = bin2hex(random_bytes(32));
    q('INSERT INTO app_devices (staff_id, token_hash, label) VALUES (?, ?, ?)', [$staff['id'], hash('sha256', $token), $label]);
    $id = (int) db()->lastInsertId();
    app_cookie($token, time() + APP_DAYS * 86400);
    return q('SELECT * FROM app_devices WHERE id = ?', [$id])->fetch();
}

function app_forget(): void
{
    if ($d = app_device()) {
        q('DELETE FROM app_devices WHERE id = ?', [$d['id']]);
    }
    app_cookie('', time() - 86400);
}
