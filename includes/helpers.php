<?php
/**
 * Fungsi bantu umum (sanitasi, format tanggal Indonesia, badge status, flash messages, CSRF)
 */

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

function e(?string $value): string
{
    return htmlspecialchars((string)($value ?? ''), ENT_QUOTES, 'UTF-8');
}

function redirect(string $path): void
{
    $target = preg_match('#^https?://#i', $path) ? $path : url($path);
    header('Location: ' . $target);
    exit;
}

function set_flash(string $type, string $message): void
{
    $_SESSION['flash'] = [
        'type' => $type, // success | error | info | warning
        'message' => $message,
    ];
}

function get_flash(): ?array
{
    if (!empty($_SESSION['flash'])) {
        $flash = $_SESSION['flash'];
        unset($_SESSION['flash']);
        return $flash;
    }
    return null;
}

function csrf_token(): string
{
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function csrf_field(): string
{
    return '<input type="hidden" name="csrf_token" value="' . e(csrf_token()) . '">';
}

function verify_csrf(): bool
{
    $token = $_POST['csrf_token'] ?? '';
    return is_string($token) && isset($_SESSION['csrf_token']) && hash_equals($_SESSION['csrf_token'], $token);
}

/**
 * Format tanggal bahasa Indonesia:
 * style 'short_time' => 21 Sep 2026, 16:20
 * style 'short'      => 21 Sep 2026
 * style 'full'       => 14 September 2026
 * style 'aug_en'     => 13 Aug 2026, 15:42 (khusus gaya Riwayat Tiket jika diinginkan)
 */
function format_indo_date(?string $datetime, string $style = 'short_time'): string
{
    if (empty($datetime)) {
        return '-';
    }
    $ts = strtotime($datetime);
    if ($ts === false) {
        return $datetime;
    }

    $bulanShort = [
        1 => 'Jan', 2 => 'Feb', 3 => 'Mar', 4 => 'Apr',
        5 => 'Mei', 6 => 'Jun', 7 => 'Jul', 8 => 'Agu',
        9 => 'Sep', 10 => 'Okt', 11 => 'Nov', 12 => 'Des',
    ];
    $bulanFull = [
        1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April',
        5 => 'Mei', 6 => 'Juni', 7 => 'Juli', 8 => 'Agustus',
        9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember',
    ];

    $d = (int)date('j', $ts);
    $m = (int)date('n', $ts);
    $y = date('Y', $ts);
    $hm = date('H:i', $ts);

    switch ($style) {
        case 'short':
            return $d . ' ' . $bulanShort[$m] . ' ' . $y;
        case 'full':
            return $d . ' ' . $bulanFull[$m] . ' ' . $y;
        case 'time':
            return $hm;
        case 'short_time':
        default:
            return $d . ' ' . $bulanShort[$m] . ' ' . $y . ', ' . $hm;
    }
}

/**
 * Format hari & tanggal uppercase untuk pill Hero Banner, mis. "MINGGU, 27 SEP 2026"
 */
function format_banner_date(?int $ts = null): string
{
    $ts = $ts ?? time();
    $hari = [
        0 => 'MINGGU', 1 => 'SENIN', 2 => 'SELASA', 3 => 'RABU',
        4 => 'KAMIS', 5 => 'JUMAT', 6 => 'SABTU',
    ];
    $bulan = [
        1 => 'JAN', 2 => 'FEB', 3 => 'MAR', 4 => 'APR',
        5 => 'MEI', 6 => 'JUN', 7 => 'JUL', 8 => 'AGU',
        9 => 'SEP', 10 => 'OKT', 11 => 'NOV', 12 => 'DES',
    ];
    return $hari[(int)date('w', $ts)] . ', ' . date('d', $ts) . ' ' . $bulan[(int)date('n', $ts)] . ' ' . date('Y', $ts);
}

/**
 * Label status sesuai peran pengguna di PDF referensi:
 * - Di Pegawai & Admin tabel: menunggu => "Terbuka" (dot biru)
 * - Di Teknisi & Admin statistik: menunggu => "Menunggu" (dot biru)
 */
function status_display_label(string $status, string $role = 'pegawai', bool $tableContext = true): string
{
    if ($status === 'menunggu') {
        if ($role === 'teknisi' || !$tableContext) {
            return 'Menunggu';
        }
        return 'Terbuka';
    }
    if ($status === 'diproses') {
        return 'Diproses';
    }
    if ($status === 'selesai') {
        return 'Selesai';
    }
    return ucfirst($status);
}

function status_css_class(string $status): string
{
    switch ($status) {
        case 'menunggu':
            return 'status-open';
        case 'diproses':
            return 'status-process';
        case 'selesai':
            return 'status-done';
        default:
            return 'status-open';
    }
}

function priority_label(string $priority, bool $englishMedium = false): string
{
    switch ($priority) {
        case 'tinggi':
            return 'Tinggi';
        case 'sedang':
            return $englishMedium ? 'Prioritas Medium' : 'Sedang';
        case 'rendah':
            return 'Rendah';
        default:
            return ucfirst($priority);
    }
}

function priority_badge_class(string $priority): string
{
    switch ($priority) {
        case 'tinggi':
            return 'prio-high';
        case 'sedang':
            return 'prio-medium';
        case 'rendah':
            return 'prio-low';
        default:
            return 'prio-medium';
    }
}

function generate_ticket_number(PDO $pdo): string
{
    $year = date('Y');
    $stmt = $pdo->query("SELECT ticket_number FROM tickets WHERE ticket_number LIKE 'SIGAP-" . $year . "-%' ORDER BY id DESC LIMIT 1");
    $last = $stmt->fetchColumn();
    $nextNum = 18;
    if ($last && preg_match('/SIGAP-\d{4}-(\d+)/', (string)$last, $m)) {
        $nextNum = ((int)$m[1]) + 1;
    } else {
        $countStmt = $pdo->query("SELECT COALESCE(MAX(id), 0) + 1 FROM tickets");
        $nextNum = max(18, (int)$countStmt->fetchColumn() + 10);
    }

    do {
        $candidate = sprintf('SIGAP-%s-%06d', $year, $nextNum);
        $chk = $pdo->prepare('SELECT id FROM tickets WHERE ticket_number = ? LIMIT 1');
        $chk->execute([$candidate]);
        $exists = (bool)$chk->fetchColumn();
        $nextNum++;
    } while ($exists);

    return $candidate;
}

function format_bytes(int $bytes): string
{
    if ($bytes >= 1048576) {
        return number_format($bytes / 1048576, 2) . ' MB';
    }
    if ($bytes >= 1024) {
        return number_format($bytes / 1024, 1) . ' KB';
    }
    return $bytes . ' B';
}

function truncate_text(string $text, int $maxLen = 20): string
{
    if (function_exists('mb_strlen') && function_exists('mb_substr')) {
        if (mb_strlen($text, 'UTF-8') <= $maxLen) {
            return $text;
        }
        return mb_substr($text, 0, $maxLen - 3, 'UTF-8') . '...';
    }
    if (strlen($text) <= $maxLen) {
        return $text;
    }
    return substr($text, 0, $maxLen - 3) . '...';
}

/**
 * Helper upload aman untuk lampiran tiket & lampiran chat
 */
function handle_uploaded_files(
    array $fileField,
    string $destDir,
    int $maxFiles,
    int $maxBytes,
    array $allowedExtensions = ['jpg', 'jpeg', 'png', 'pdf', 'doc', 'docx', 'xls', 'xlsx', 'txt', 'zip']
): array {
    $saved = [];
    if (empty($fileField['name'])) {
        return $saved;
    }

    if (!is_dir($destDir)) {
        mkdir($destDir, 0775, true);
    }

    $names = is_array($fileField['name']) ? $fileField['name'] : [$fileField['name']];
    $tmpNames = is_array($fileField['tmp_name']) ? $fileField['tmp_name'] : [$fileField['tmp_name']];
    $errors = is_array($fileField['error']) ? $fileField['error'] : [$fileField['error']];
    $sizes = is_array($fileField['size']) ? $fileField['size'] : [$fileField['size']];

    $count = 0;
    foreach ($names as $i => $origName) {
        if ($errors[$i] === UPLOAD_ERR_NO_FILE || trim((string)$origName) === '') {
            continue;
        }
        if ($count >= $maxFiles) {
            throw new RuntimeException("Maksimal {$maxFiles} file yang dapat diunggah.");
        }
        if ($errors[$i] !== UPLOAD_ERR_OK) {
            throw new RuntimeException("Gagal mengunggah file " . $origName);
        }
        $size = (int)$sizes[$i];
        if ($size > $maxBytes) {
            $mb = (int)($maxBytes / 1048576);
            throw new RuntimeException("Ukuran file '{$origName}' melebihi batas maksimal {$mb} MB.");
        }
        $ext = strtolower(pathinfo((string)$origName, PATHINFO_EXTENSION));
        if (!in_array($ext, $allowedExtensions, true)) {
            throw new RuntimeException("Format file '{$origName}' tidak diizinkan.");
        }

        $safeBase = preg_replace('/[^a-zA-Z0-9._-]/', '_', basename((string)$origName));
        $storedName = date('YmdHis') . '_' . bin2hex(random_bytes(5)) . '.' . $ext;
        $target = $destDir . DIRECTORY_SEPARATOR . $storedName;

        if (!move_uploaded_file($tmpNames[$i], $target)) {
            throw new RuntimeException("Tidak dapat menyimpan file '{$origName}'.");
        }

        $mime = function_exists('mime_content_type') ? (mime_content_type($target) ?: 'application/octet-stream') : 'application/octet-stream';
        $saved[] = [
            'original_name' => $safeBase,
            'stored_name' => $storedName,
            'mime_type' => $mime,
            'file_size' => $size,
        ];
        $count++;
    }

    return $saved;
}

/**
 * Buat notifikasi untuk pengguna tertentu
 */
function add_notification(PDO $pdo, int $userId, string $title, string $message, string $linkUrl): void
{
    $stmt = $pdo->prepare('INSERT INTO notifications (user_id, title, message, link_url) VALUES (?, ?, ?, ?)');
    $stmt->execute([$userId, $title, $message, $linkUrl]);
}
