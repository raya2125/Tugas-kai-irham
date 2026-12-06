<?php
/**
 * Ekspor Laporan Tiket ke Format PDF (Cetak Resmi Siap Simpan PDF) atau Excel (.xls)
 */
require_once dirname(__DIR__) . '/includes/auth.php';
require_once dirname(__DIR__) . '/includes/icons.php';

$user = require_login();
$pdo = db();

$format = $_GET['format'] ?? 'pdf';
$ticketId = (int)($_GET['id'] ?? 0);

// Ekspor banyak tiket ke Excel (Admin)
if ($format === 'excel_all' || $format === 'excel_history') {
    if ($user['role'] !== 'admin') {
        http_response_code(403);
        exit('Akses ditolak.');
    }

    $where = $format === 'excel_history' ? "WHERE t.status = 'selesai'" : '';
    $stmt = $pdo->query("
        SELECT t.*, c.name AS category_name, s.name AS station_name, u.name AS reporter_name,
               COALESCE(tech.name, '-') AS technician_name
        FROM tickets t
        JOIN categories c ON c.id = t.category_id
        JOIN stations s ON s.id = t.station_id
        JOIN users u ON u.id = t.user_id
        LEFT JOIN users tech ON tech.id = t.technician_id
        {$where}
        ORDER BY t.created_at DESC
    ");
    $rows = $stmt->fetchAll();

    $fname = ($format === 'excel_history' ? 'riwayat_tiket_sigap_' : 'semua_tiket_sigap_') . date('Ymd_His') . '.xls';
    header('Content-Type: application/vnd.ms-excel; charset=utf-8');
    header('Content-Disposition: attachment; filename="' . $fname . '"');
    echo "\xEF\xBB\xBF";
    echo '<table border="1">';
    echo '<thead><tr style="background:#0D2456;color:#FFFFFF;font-weight:bold;">
            <th>No. Tiket</th><th>Judul Laporan</th><th>Kategori</th><th>Stasiun</th>
            <th>Pelapor</th><th>Teknisi Utama</th><th>Prioritas</th><th>Status</th>
            <th>Tanggal Dibuat</th><th>Tanggal Selesai</th><th>Catatan Penyelesaian</th>
          </tr></thead><tbody>';
    foreach ($rows as $r) {
        echo '<tr>
                <td>' . e($r['ticket_number']) . '</td>
                <td>' . e($r['title']) . '</td>
                <td>' . e($r['category_name']) . '</td>
                <td>' . e($r['station_name']) . '</td>
                <td>' . e($r['reporter_name']) . '</td>
                <td>' . e($r['technician_name']) . '</td>
                <td>' . e(priority_label($r['priority'])) . '</td>
                <td>' . e(status_display_label($r['status'], 'admin', false)) . '</td>
                <td>' . e($r['created_at']) . '</td>
                <td>' . e($r['resolved_at'] ?: '-') . '</td>
                <td>' . e($r['resolution_note'] ?: '-') . '</td>
              </tr>';
    }
    echo '</tbody></table>';
    exit;
}

// Ekspor single tiket (PDF print view atau Excel)
$stmt = $pdo->prepare('
    SELECT t.*, c.name AS category_name, s.name AS station_name, s.code AS station_code, s.daop_divre,
           u.name AS reporter_name, u.nip AS reporter_nip, u.unit_kerja AS reporter_unit,
           COALESCE(tech.name, "Belum Ditugaskan") AS technician_name
    FROM tickets t
    JOIN categories c ON c.id = t.category_id
    JOIN stations s ON s.id = t.station_id
    JOIN users u ON u.id = t.user_id
    LEFT JOIN users tech ON tech.id = t.technician_id
    WHERE t.id = ? LIMIT 1
');
$stmt->execute([$ticketId]);
$ticket = $stmt->fetch();

if (!$ticket) {
    http_response_code(404);
    exit('Tiket tidak ditemukan.');
}

// Hak akses: admin, pelapor, teknisi utama, atau teknisi pendamping
$allowed = ($user['role'] === 'admin')
    || ((int)$ticket['user_id'] === (int)$user['id'])
    || ((int)$ticket['technician_id'] === (int)$user['id']);
if (!$allowed && $user['role'] === 'teknisi') {
    $chk = $pdo->prepare('SELECT id FROM ticket_technicians WHERE ticket_id = ? AND technician_id = ? LIMIT 1');
    $chk->execute([$ticket['id'], $user['id']]);
    $allowed = (bool)$chk->fetch();
}
if (!$allowed) {
    http_response_code(403);
    exit('Anda tidak memiliki izin mengunduh tiket ini.');
}

if ($format === 'excel') {
    $fname = 'tiket_' . preg_replace('/[^a-zA-Z0-9_-]/', '_', $ticket['ticket_number']) . '.xls';
    header('Content-Type: application/vnd.ms-excel; charset=utf-8');
    header('Content-Disposition: attachment; filename="' . $fname . '"');
    echo "\xEF\xBB\xBF";
    ?>
    <table border="1" cellpadding="6" cellspacing="0">
      <tr><th colspan="2" style="background:#0D2456;color:#FFFFFF;font-size:14pt;">LAPORAN PEMELIHARAAN PERANGKAT SI - PT KAI DIVRE III PALEMBANG</th></tr>
      <tr><td><strong>Nomor Tiket</strong></td><td><?= e($ticket['ticket_number']) ?></td></tr>
      <tr><td><strong>Judul Laporan</strong></td><td><?= e($ticket['title']) ?></td></tr>
      <tr><td><strong>Kategori</strong></td><td><?= e($ticket['category_name']) ?></td></tr>
      <tr><td><strong>Stasiun / Lokasi</strong></td><td><?= e($ticket['station_name']) ?> (<?= e($ticket['station_code']) ?>)</td></tr>
      <tr><td><strong>Pelapor</strong></td><td><?= e($ticket['reporter_name']) ?> (<?= e($ticket['reporter_unit']) ?>)</td></tr>
      <tr><td><strong>Teknisi Utama</strong></td><td><?= e($ticket['technician_name']) ?></td></tr>
      <tr><td><strong>Prioritas</strong></td><td><?= e(priority_label($ticket['priority'])) ?></td></tr>
      <tr><td><strong>Status</strong></td><td><?= e(status_display_label($ticket['status'], 'admin', false)) ?></td></tr>
      <tr><td><strong>Deskripsi Kendala</strong></td><td><?= e($ticket['description']) ?></td></tr>
      <tr><td><strong>Catatan Penyelesaian</strong></td><td><?= e($ticket['resolution_note'] ?: '-') ?></td></tr>
      <tr><td><strong>Tanggal Dibuat</strong></td><td><?= e($ticket['created_at']) ?></td></tr>
      <tr><td><strong>Tanggal Diperbarui</strong></td><td><?= e($ticket['resolved_at'] ?: $ticket['updated_at']) ?></td></tr>
    </table>
    <?php
    exit;
}

// Default: PDF Print View
$logStmt = $pdo->prepare('
    SELECT l.*, u.name AS actor_name
    FROM ticket_logs l
    JOIN users u ON u.id = l.actor_id
    WHERE l.ticket_id = ?
    ORDER BY l.created_at ASC
');
$logStmt->execute([$ticket['id']]);
$logs = $logStmt->fetchAll();
$kaiSvg = kai_logo_svg(28);
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <title>Berita Acara Pemeliharaan #<?= e($ticket['ticket_number']) ?> - PT KAI Divre III Palembang</title>
  <style>
    body{font-family:'Segoe UI',Arial,sans-serif;color:#0F172A;margin:0;padding:32px;background:#F8FAFC;}
    .sheet{max-width:820px;margin:0 auto;background:#FFFFFF;border:1px solid #E2E8F0;border-radius:12px;padding:36px 40px;box-shadow:0 8px 24px rgba(15,23,42,.06);}
    .head{display:flex;justify-content:space-between;align-items:center;border-bottom:3px solid #0D2456;padding-bottom:16px;margin-bottom:24px;}
    .brand{display:flex;align-items:center;gap:12px;}
    .brand-title{font-size:20px;font-weight:800;color:#0D2456;}
    .brand-sub{font-size:12px;color:#64748B;}
    .doc-meta{text-align:right;font-size:12px;color:#475569;}
    h1{font-size:18px;margin:0 0 18px;color:#0D2456;}
    table.info{width:100%;border-collapse:collapse;margin-bottom:22px;font-size:13.5px;}
    table.info th, table.info td{border:1px solid #E2E8F0;padding:10px 12px;text-align:left;vertical-align:top;}
    table.info th{width:200px;background:#F8FAFC;color:#334155;}
    .section-title{font-size:14px;font-weight:700;color:#0D2456;margin:20px 0 10px;}
    .print-bar{max-width:820px;margin:0 auto 14px;display:flex;justify-content:flex-end;gap:10px;}
    .btn{padding:9px 18px;border-radius:8px;border:none;font-weight:700;font-size:13px;cursor:pointer;}
    .btn-primary{background:#0D2456;color:#fff;}
    .btn-secondary{background:#fff;border:1px solid #CBD5E1;color:#0F172A;}
    @media print {
      body{background:#fff;padding:0;}
      .sheet{border:none;box-shadow:none;padding:0;}
      .print-bar{display:none;}
    }
  </style>
</head>
<body>
  <div class="print-bar">
    <button class="btn btn-secondary" onclick="window.close()">Tutup</button>
    <button class="btn btn-primary" onclick="window.print()">Cetak / Simpan sebagai PDF</button>
  </div>

  <div class="sheet">
    <div class="head">
      <div class="brand">
        <?= $kaiSvg ?>
        <div>
          <div class="brand-title">PT Kereta Api Indonesia (Persero) Divre III Palembang</div>
          <div class="brand-sub">Web Monitoring Pemeliharaan Perangkat Sistem Informasi</div>
        </div>
      </div>
      <div class="doc-meta">
        <div><strong>Berita Acara Pemeliharaan Perangkat SI</strong></div>
        <div>Dicetak: <?= e(format_indo_date(date('Y-m-d H:i:s'), 'short_time')) ?> WIB</div>
      </div>
    </div>

    <h1>Berita Acara Pemeliharaan Perangkat #<?= e($ticket['ticket_number']) ?></h1>

    <table class="info">
      <tr><th>Nomor Tiket</th><td><strong><?= e($ticket['ticket_number']) ?></strong></td></tr>
      <tr><th>Judul Kendala</th><td><?= e($ticket['title']) ?></td></tr>
      <tr><th>Kategori Layanan</th><td><?= e($ticket['category_name']) ?></td></tr>
      <tr><th>Lokasi Stasiun</th><td><?= e($ticket['station_name']) ?> (<?= e($ticket['station_code']) ?>) &mdash; <?= e($ticket['daop_divre']) ?></td></tr>
      <tr><th>Pelapor</th><td><?= e($ticket['reporter_name']) ?> (NIP: <?= e($ticket['reporter_nip'] ?: '-') ?> &bull; <?= e($ticket['reporter_unit']) ?>)</td></tr>
      <tr><th>Teknisi Utama</th><td><?= e($ticket['technician_name']) ?></td></tr>
      <tr><th>Prioritas / Status</th><td><?= e(priority_label($ticket['priority'])) ?> &bull; <strong><?= e(status_display_label($ticket['status'], 'admin', false)) ?></strong></td></tr>
      <tr><th>Waktu Pelaporan</th><td><?= e(format_indo_date($ticket['created_at'], 'short_time')) ?> WIB</td></tr>
      <tr><th>Waktu Selesai</th><td><?= $ticket['resolved_at'] ? e(format_indo_date($ticket['resolved_at'], 'short_time')) . ' WIB' : '-' ?></td></tr>
      <tr><th>Deskripsi Kendala</th><td><?= nl2br(e($ticket['description'])) ?></td></tr>
      <tr><th>Catatan Penyelesaian</th><td><?= nl2br(e($ticket['resolution_note'] ?: 'Penanganan selesai diverifikasi.')) ?></td></tr>
    </table>

    <div class="section-title">Riwayat Penanganan</div>
    <table class="info">
      <thead><tr><th>Waktu</th><th>Petugas</th><th>Aktivitas</th></tr></thead>
      <tbody>
        <?php foreach ($logs as $lg): ?>
          <tr>
            <td style="width:160px;"><?= e(format_indo_date($lg['created_at'], 'short_time')) ?></td>
            <td style="width:160px;"><?= e($lg['actor_name']) ?></td>
            <td><?= e($lg['description']) ?></td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</body>
</html>
