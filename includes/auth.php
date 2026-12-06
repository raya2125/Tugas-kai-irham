<?php
/**
 * Sistem Autentikasi & Otorisasi Berbasis Peran (Pegawai, Teknisi, Admin)
 */

require_once dirname(__DIR__) . '/config/app.php';
require_once dirname(__DIR__) . '/config/database.php';
require_once __DIR__ . '/helpers.php';

/**
 * Verifikasi kata sandi (mendukung hash PHP bcrypt/argon2 maupun format seed sha256:salt:hex)
 */
function verify_user_password(string $plain, string $storedHash): bool
{
    if (strpos($storedHash, 'sha256:') === 0) {
        $parts = explode(':', $storedHash, 3);
        if (count($parts) === 3) {
            $expected = hash('sha256', $parts[1] . $plain);
            return hash_equals($parts[2], $expected);
        }
        return false;
    }
    return password_verify($plain, $storedHash);
}

function attempt_login(string $email, string $password, bool $remember = false): array
{
    $pdo = db();
    $stmt = $pdo->prepare('SELECT * FROM users WHERE email = ? AND is_active = 1 LIMIT 1');
    $stmt->execute([trim($email)]);
    $user = $stmt->fetch();

    if (!$user || !verify_user_password($password, (string)$user['password_hash'])) {
        return ['ok' => false, 'message' => 'Email atau kata sandi tidak sesuai.'];
    }

    // Upgrade seed sha256 hash ke password_hash() native PHP secara otomatis saat login pertama
    if (strpos((string)$user['password_hash'], 'sha256:') === 0) {
        $newHash = password_hash($password, PASSWORD_DEFAULT);
        $upd = $pdo->prepare('UPDATE users SET password_hash = ? WHERE id = ?');
        $upd->execute([$newHash, $user['id']]);
    }

    session_regenerate_id(true);
    $_SESSION['user_id'] = (int)$user['id'];
    $_SESSION['user_role'] = $user['role'];

    if ($remember) {
        $token = bin2hex(random_bytes(24));
        $updTok = $pdo->prepare('UPDATE users SET remember_token = ? WHERE id = ?');
        $updTok->execute([hash('sha256', $token), $user['id']]);
        setcookie('sigap_remember', $user['id'] . ':' . $token, time() + 86400 * 14, '/', '', false, true);
    }

    return ['ok' => true, 'user' => $user];
}

function current_user(): ?array
{
    static $cached = false;
    if ($cached !== false) {
        return $cached;
    }

    $pdo = db();
    if (!empty($_SESSION['user_id'])) {
        $stmt = $pdo->prepare('SELECT id, nip, name, email, role, jabatan, unit_kerja, avatar_initial, phone FROM users WHERE id = ? AND is_active = 1 LIMIT 1');
        $stmt->execute([(int)$_SESSION['user_id']]);
        $user = $stmt->fetch() ?: null;
        if ($user) {
            $cached = $user;
            return $cached;
        }
        unset($_SESSION['user_id'], $_SESSION['user_role']);
    }

    // Cek remember cookie
    if (!empty($_COOKIE['sigap_remember']) && strpos($_COOKIE['sigap_remember'], ':') !== false) {
        [$uid, $token] = explode(':', $_COOKIE['sigap_remember'], 2);
        $stmt = $pdo->prepare('SELECT id, nip, name, email, role, jabatan, unit_kerja, avatar_initial, phone, remember_token FROM users WHERE id = ? AND is_active = 1 LIMIT 1');
        $stmt->execute([(int)$uid]);
        $user = $stmt->fetch();
        if ($user && !empty($user['remember_token']) && hash_equals($user['remember_token'], hash('sha256', $token))) {
            unset($user['remember_token']);
            $_SESSION['user_id'] = (int)$user['id'];
            $_SESSION['user_role'] = $user['role'];
            $cached = $user;
            return $cached;
        }
    }

    $cached = null;
    return null;
}

function require_login(): array
{
    $user = current_user();
    if (!$user) {
        redirect('login.php');
    }
    return $user;
}

function require_role(array $allowedRoles): array
{
    $user = require_login();
    if (!in_array($user['role'], $allowedRoles, true)) {
        set_flash('error', 'Anda tidak memiliki akses ke halaman tersebut.');
        redirect('pages/dashboard.php');
    }
    return $user;
}

function logout_user(): void
{
    $user = current_user();
    if ($user) {
        $pdo = db();
        $stmt = $pdo->prepare('UPDATE users SET remember_token = NULL WHERE id = ?');
        $stmt->execute([$user['id']]);
    }
    setcookie('sigap_remember', '', time() - 3600, '/');
    $_SESSION = [];
    if (ini_get('session.use_cookies')) {
        $params = session_get_cookie_params();
        setcookie(session_name(), '', time() - 42000, $params['path'], $params['domain'], $params['secure'], $params['httponly']);
    }
    session_destroy();
}
