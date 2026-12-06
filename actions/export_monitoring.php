<?php
/**
 * Ekspor Laporan Monitoring Perangkat SI & Jadwal Pemeliharaan (Excel .xls / Cetak PDF)
 * PT Kereta Api Indonesia (Persero) Divre III Palembang
 */
require_once dirname(__DIR__) . '/includes/auth.php';
require_once dirname(__DIR__) . '/includes/icons.php';

$user = require_login();
$pdo = db();

$type = $_GET['type'] ?? 'devices';
$format = $_GET['format'] ?? 'pdf';

if ($type === 'schedules') {
    $rows = $pdo->query('
        SELECT ms.*, d.asset_code, d.name AS device_name, s.name AS station_name,
               COALESCE(u.name, "-") AS tech_name
        FROM maintenance_schedules ms
        JOIN devices d ON d.id = ms.device_id
        JOIN stations s ON s.id = d.station_id
        LEFT JOIN users u ON u.id = ms.technician_id
        ORDER BY ms.scheduled_date DESC
    ')->fetchAll();

    if ($format === 'excel') {
        header('Content-Type: application/vnd.ms-excel; charset=utf-8');
        header('Content-Disposition: attachment; filename="laporan_jadwal_pemeliharaan_divre3_' . date('Ymd') . '.xls"');
        echo "\xEF\xBB\xBF<table border='1'>";
        echo "<thead><tr style='background:#0D2456;color:#fff;'>
                <th>Kode Jadwal</th><th>Kode Aset</th><th>Nama Perangkat</th><th>Stasiun</th>
                <th>Jenis</th><th>Teknisi</th><th>Tgl Jadwal</th><th>Status</th><th>Catatan</th>
              </tr></thead><tbody>";
        foreach ($rows as $r) {
            echo "<tr>
                    <td>" . e($r['schedule_code']) . "</td><td>" . e($r['asset_code']) . "</td>
                    <td>" . e($r['device_name']) . "</td><td>" . e($r['station_name']) . "</td>
                    <td>" . e(ucfirst($r['maintenance_type'])) . "</td><td>" . e($r['tech_name']) . "</td>
                    <td>" . e($r['scheduled_date']) . "</td><td>" . e(ucfirst($r['status'])) . "</td>
                    <td>" . e($r['checklist_notes'] ?: '-') . "</td>
                  </tr>";
        }
        echo "</tbody></table>";
        exit;
    }

    $docTitle = 'Laporan Jadwal & Realisasi Pemeliharaan Perangkat Sistem Informasi';
} else {
    $rows = $pdo->query('
        SELECT d.*, c.name AS category_name, s.name AS station_name
        FROM devices d
        JOIN categories c ON c.id = d.category_id
        JOIN stations s ON s.id = d.station_id
        ORDER BY d.asset_code ASC
    ')->fetchAll();

    if ($format === 'excel') {
        header('Content-Type: application/vnd.ms-excel; charset=utf-8');
        header('Content-Disposition: attachment; filename="laporan_monitoring_perangkat_divre3_' . date('Ymd') . '.xls"');
        echo "\xEF\xBB\xBF<table border='1'>";
        echo "<thead><tr style='background:#0D2456;color:#fff;'>
                <th>Kode Aset</th><th>Nama Perangkat</th><th>Kategori</th><th>Stasiun</th>
                <th>Merek/Model</th><th>IP Address</th><th>Kondisi</th><th>Terakhir Dirawat</th><th>Jadwal Berikutnya</th>
              </tr></thead><tbody>";
        foreach ($rows as $r) {
            echo "<tr>
                    <td>" . e($r['asset_code']) . "</td><td>" . e($r['name']) . "</td>
                    <td>" . e($r['category_name']) . "</td><td>" . e($r['station_name']) . "</td>
                    <td>" . e($r['brand_model']) . "</td><td>" . e($r['ip_address'] ?: '-') . "</td>
                    <td>" . e(str_replace('_', ' ', ucfirst($r['condition_status']))) . "</td>
                    <td>" . e($r['last_maintained_at'] ?: '-') . "</td><td>" . e($r['next_maintenance_at'] ?: '-') . "</td>
                  </tr>";
        }
        echo "</tbody></table>";
        exit;
    }

    $docTitle = 'Laporan Monitoring Kondisi Perangkat Sistem Informasi';
}

$kaiSvg = kai_logo_svg(28);
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <title><?= e($docTitle) ?> - PT KAI Divre III Palembang</title>
  <style>
    body{font-family:'Segoe UI',Arial,sans-serif;color:#0F172A;margin:0;padding:28px;background:#F8FAFC;}
    .sheet{max-width:980px;margin:0 auto;background:#fff;border:1px solid #E2E8F0;border-radius:12px;padding:32px 36px;}
    .head{display:flex;justify-content:space-between;align-items:center;border-bottom:3px solid #0D2456;padding-bottom:14px;margin-bottom:20px;}
    .brand{display:flex;align-items:center;gap:12px;}
    .brand-title{font-size:18px;font-weight:800;color:#0D2456;}
    .brand-sub{font-size:12px;color:#64748B;}
    h1{font-size:17px;margin:0 0 16px;color:#0D2456;}
    table{width:100%;border-collapse:collapse;font-size:12.5px;}
    th,td{border:1px solid #CBD5E1;padding:8px 10px;text-align:left;}
    th{background:#F1F5F9;color:#0F172A;}
    .bar{max-width:980px;margin:0 auto 12px;display:flex;justify-content:flex-end;gap:10px;}
    .btn{padding:8px 16px;border-radius:8px;border:none;font-weight:700;cursor:pointer;font-size:13px;}
    .btn-p{background:#0D2456;color:#fff;}
    .btn-s{background:#fff;border:1px solid #CBD5E1;}
    @media print{.bar{display:none;}body{padding:0;background:#fff;}.sheet{border:none;padding:0;}}
  </style>
</head>
<body>
  <div class="bar">
    <button class="btn btn-s" onclick="window.close()">Tutup</button>
    <button class="btn btn-p" onclick="window.print()">Cetak / Simpan PDF</button>
  </div>
  <div class="sheet">
    <div class="head">
      <div class="brand">
        <?= $kaiSvg ?>
        <div>
          <div class="brand-title">PT Kereta Api Indonesia (Persero) Divre III Palembang</div>
          <div class="brand-sub">Web Monitoring Pemeliharaan Perangkat Sistem Informasi (SIM-TI)</div>
        </div>
      </div>
      <div style="text-align:right;font-size:12px;color:#475569;">
        <div>Dicetak: <?= e(format_indo_date(date('Y-m-d H:i:s'), 'short_time')) ?> WIB</div>
        <div>Oleh: <?= e($user['name']) ?></div>
      </div>
    </div>
    <h1><?= e($docTitle) ?></h1>
    <?php if ($type === 'schedules'): ?>
      <table>
        <thead><tr><th>Kode</th><th>Perangkat</th><th>Stasiun</th><th>Jenis</th><th>Teknisi</th><th>Tgl Jadwal</th><th>Status</th></tr></thead>
        <tbody>
          <?php foreach ($rows as $r): ?>
            <tr>
              <td><?= e($r['schedule_code']) ?></td>
              <td><?= e($r['device_name']) ?> (<?= e($r['asset_code']) ?>)</td>
              <td><?= e($r['station_name']) ?></td>
              <td><?= e(ucfirst($r['maintenance_type'])) ?></td>
              <td><?= e($r['tech_name']) ?></td>
              <td><?= e(format_indo_date($r['scheduled_date'], 'short')) ?></td>
              <td><?= e(ucfirst($r['status'])) ?></td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    <?php else: ?>
      <table>
        <thead><tr><th>Kode Aset</th><th>Nama Perangkat</th><th>Kategori</th><th>Stasiun</th><th>Kondisi</th><th>Terakhir Dirawat</th><th>Jadwal Berikutnya</th></tr></thead>
        <tbody>
          <?php foreach ($rows as $r): ?>
            <tr>
              <td><?= e($r['asset_code']) ?></td>
              <td><?= e($r['name']) ?> (<?= e($r['brand_model']) ?>)</td>
              <td><?= e($r['category_name']) ?></td>
              <td><?= e($r['station_name']) ?></td>
              <td><?= e(str_replace('_', ' ', ucfirst($r['condition_status']))) ?></td>
              <td><?= e(format_indo_date($r['last_maintained_at'], 'short')) ?></td>
              <td><?= e(format_indo_date($r['next_maintenance_at'], 'short')) ?></td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    <?php endif; ?>
  </div>
</body>
</html>
