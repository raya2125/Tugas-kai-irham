<?php
/**
 * Konfigurasi Koneksi Database MySQL (PDO) untuk XAMPP & Cloud Hosting (Railway / Env)
 */

define('DB_HOST', getenv('MYSQLHOST') ?: (getenv('DB_HOST') ?: '127.0.0.1'));
define('DB_PORT', getenv('MYSQLPORT') ?: (getenv('DB_PORT') ?: '3306'));
define('DB_NAME', getenv('MYSQLDATABASE') ?: (getenv('DB_NAME') ?: 'kai_sigap'));
define('DB_USER', getenv('MYSQLUSER') ?: (getenv('DB_USER') ?: 'root'));
define('DB_PASS', getenv('MYSQLPASSWORD') !== false ? getenv('MYSQLPASSWORD') : (getenv('DB_PASS') !== false ? getenv('DB_PASS') : ''));
define('DB_CHARSET', 'utf8mb4');

/**
 * Mengembalikan instance PDO singleton.
 */
function db(): PDO
{
    static $pdo = null;
    if ($pdo instanceof PDO) {
        return $pdo;
    }

    $dsn = sprintf(
        'mysql:host=%s;port=%s;dbname=%s;charset=%s',
        DB_HOST,
        DB_PORT,
        DB_NAME,
        DB_CHARSET
    );

    $options = [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false,
    ];

    try {
        $pdo = new PDO($dsn, DB_USER, DB_PASS, $options);
        ensure_schema_initialized($pdo);
    } catch (PDOException $e) {
        http_response_code(500);
        $msg = htmlspecialchars($e->getMessage(), ENT_QUOTES, 'UTF-8');
        echo <<<HTML
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<title>Koneksi Database Gagal - KAI SIGAP</title>
<style>
  body{font-family:'Segoe UI',system-ui,sans-serif;background:#f4f6fa;color:#0f172a;display:flex;align-items:center;justify-content:center;min-height:100vh;margin:0;padding:24px;}
  .box{max-width:560px;background:#fff;border:1px solid #e2e8f0;border-radius:16px;padding:28px;box-shadow:0 10px 30px rgba(15,23,42,.08);}
  h2{margin:0 0 8px;color:#0d2456;font-size:20px;}
  p{margin:8px 0;color:#475569;font-size:14px;line-height:1.6;}
  code{background:#f1f5f9;padding:2px 6px;border-radius:6px;font-size:13px;color:#0f172a;}
  .err{margin-top:14px;padding:12px;border-radius:10px;background:#fef2f2;border:1px solid #fecaca;color:#991b1b;font-size:12.5px;word-break:break-word;}
</style>
</head>
<body>
  <div class="box">
    <h2>Database KAI SIGAP Belum Terhubung</h2>
    <p>Pastikan layanan <strong>Apache</strong> dan <strong>MySQL</strong> pada XAMPP sudah dijalankan, lalu impor file <code>database/kai_sigap.sql</code> melalui <strong>phpMyAdmin</strong>.</p>
    <p>Pengaturan koneksi saat ini ada di <code>config/database.php</code> (host: <code>127.0.0.1</code>, database: <code>kai_sigap</code>, user: <code>root</code>).</p>
    <div class="err">{$msg}</div>
  </div>
</body>
</html>
HTML;
        exit;
    }

    return $pdo;
}

/**
 * Auto-inisialisasi tabel & data seed dari database/kai_sigap.sql
 * jika database masih kosong (sangat memudahkan deploy di Railway / hosting baru).
 */
function ensure_schema_initialized(PDO $pdo): void
{
    static $checked = false;
    if ($checked) {
        return;
    }
    $checked = true;

    $check = $pdo->query("SHOW TABLES LIKE 'users'")->fetchColumn();
    if ($check) {
        // Migrasi otomatis satu kali jika tabel devices / maintenance_schedules belum ada
        $hasDevices = $pdo->query("SHOW TABLES LIKE 'devices'")->fetchColumn();
        $hasSched = $pdo->query("SHOW TABLES LIKE 'maintenance_schedules'")->fetchColumn();
        $hasV2 = $pdo->query("SELECT id FROM categories WHERE slug = 'server-storage' LIMIT 1")->fetchColumn();
        if ($hasDevices && $hasSched && $hasV2) {
            return;
        }
    }

    $sqlPath = dirname(__DIR__) . DIRECTORY_SEPARATOR . 'database' . DIRECTORY_SEPARATOR . 'kai_sigap.sql';
    if (!is_file($sqlPath)) {
        return;
    }

    $sql = file_get_contents($sqlPath);
    if ($sql === false) {
        return;
    }

    // Hapus baris CREATE DATABASE / USE agar berjalan di nama DB yang disediakan hosting (mis. railway / kai_sigap)
    $sql = preg_replace('/^\s*CREATE\s+DATABASE\b[^;]*;/mi', '', $sql);
    $sql = preg_replace('/^\s*USE\s+`?[^`;]+`?\s*;/mi', '', $sql);

    // Eksekusi statement SQL satu per satu
    $pdo->setAttribute(PDO::ATTR_EMULATE_PREPARES, true);
    $pdo->exec($sql);
    $pdo->setAttribute(PDO::ATTR_EMULATE_PREPARES, false);
}
