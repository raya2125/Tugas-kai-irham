<?php
/**
 * Konfigurasi Aplikasi KAI SIGAP
 */

date_default_timezone_set('Asia/Jakarta');

define('APP_NAME', 'SIM-TI KAI Divre III Palembang');
define('APP_SHORT_NAME', 'SIM-TI');
define('APP_SUBTITLE', 'Monitoring Pemeliharaan Perangkat Sistem Informasi');
define('APP_UNIT', 'PT KAI Divre III Palembang');
define('APP_VERSION', '2.0.0');

// Path fisik root proyek
define('BASE_PATH', dirname(__DIR__));
define('UPLOAD_TICKET_DIR', BASE_PATH . DIRECTORY_SEPARATOR . 'uploads' . DIRECTORY_SEPARATOR . 'tickets');
define('UPLOAD_MESSAGE_DIR', BASE_PATH . DIRECTORY_SEPARATOR . 'uploads' . DIRECTORY_SEPARATOR . 'messages');

// Batas upload sesuai UI di PDF referensi
define('TICKET_MAX_FILES', 5);
define('TICKET_MAX_FILE_SIZE', 50 * 1024 * 1024); // 50 MB
define('MSG_MAX_FILES', 5);
define('MSG_MAX_FILE_SIZE', 5 * 1024 * 1024); // 5 MB

/**
 * Menghitung base URL secara dinamis agar aplikasi dapat berjalan di:
 * - http://localhost/kai-sigap/ (XAMPP htdocs)
 * - atau virtual host root http://kai-sigap.local/
 */
function app_base_url(): string
{
    static $baseUrl = null;
    if ($baseUrl !== null) {
        return $baseUrl;
    }

    $docRoot = isset($_SERVER['DOCUMENT_ROOT']) ? str_replace('\\', '/', realpath($_SERVER['DOCUMENT_ROOT']) ?: $_SERVER['DOCUMENT_ROOT']) : '';
    $appRoot = str_replace('\\', '/', realpath(BASE_PATH) ?: BASE_PATH);

    if ($docRoot !== '' && strpos($appRoot, $docRoot) === 0) {
        $rel = substr($appRoot, strlen($docRoot));
        $rel = '/' . trim($rel, '/');
        $baseUrl = ($rel === '/') ? '' : $rel;
    } else {
        $scriptName = str_replace('\\', '/', $_SERVER['SCRIPT_NAME'] ?? '');
        foreach (['/pages/', '/actions/'] as $marker) {
            $pos = strpos($scriptName, $marker);
            if ($pos !== false) {
                $baseUrl = rtrim(substr($scriptName, 0, $pos), '/');
                return $baseUrl;
            }
        }
        $dir = rtrim(dirname($scriptName), '/');
        $baseUrl = ($dir === '.' || $dir === '/') ? '' : $dir;
    }

    return $baseUrl;
}

function url(string $path = ''): string
{
    $base = app_base_url();
    $clean = ltrim($path, '/');
    if ($clean === '') {
        return $base === '' ? '/' : $base . '/';
    }
    return $base . '/' . $clean;
}
