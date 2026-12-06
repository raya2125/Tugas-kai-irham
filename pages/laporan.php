<?php
require_once dirname(__DIR__) . '/includes/layout.php';

$user = require_login();
$pdo = db();

// Rekap per Stasiun Divre III
$stationRecap = $pdo->query("
    SELECT s.code, s.name, s.daop_divre,
           COUNT(d.id) AS total,
           SUM(CASE WHEN d.condition_status = 'normal' THEN 1 ELSE 0 END) AS normal,
           SUM(CASE WHEN d.condition_status = 'perlu_pemeliharaan' THEN 1 ELSE 0 END) AS perlu,
           SUM(CASE WHEN d.condition_status = 'dalam_perbaikan' THEN 1 ELSE 0 END) AS perbaikan,
           SUM(CASE WHEN d.condition_status = 'rusak' THEN 1 ELSE 0 END) AS rusak
    FROM stations s
    LEFT JOIN devices d ON d.station_id = s.id
    WHERE s.code IN ('PLG','KPT','PBM','ME','LT','LLG')
    GROUP BY s.id, s.code, s.name, s.daop_divre
    ORDER BY FIELD(s.code, 'PLG','KPT','PBM','ME','LT','LLG')
")->fetchAll();

// Rekap per Kategori Perangkat
$catRecap = $pdo->query("
    SELECT c.name, COUNT(d.id) AS total,
           SUM(CASE WHEN d.condition_status = 'normal' THEN 1 ELSE 0 END) AS normal,
           SUM(CASE WHEN d.condition_status <> 'normal' THEN 1 ELSE 0 END) AS butuh_tindakan
    FROM categories c
    LEFT JOIN devices d ON d.category_id = c.id
    GROUP BY c.id, c.name
    ORDER BY c.sort_order ASC
")->fetchAll();

render_layout_start('Laporan & Rekapitulasi', 'laporan');
render_hero_banner(
    'Laporan & Rekapitulasi Pemeliharaan',
    'Rekapitulasi kesiapan perangkat sistem informasi per stasiun dan kategori serta unduh berita acara PDF / Excel PT KAI Divre III Palembang.'
);
?>

<div class="analytics-grid" style="margin-bottom:20px;">
  <section class="card">
    <div class="card-head">
      <div class="card-head-left">
        <span class="head-icon-box blue-soft"><?= ui_icon('monitor', 'icon-md') ?></span>
        <div>
          <h2 class="card-title">Laporan Inventaris &amp; Kondisi Perangkat</h2>
          <p class="card-sub">Daftar lengkap aset sistem informasi lintas stasiun Divre III</p>
        </div>
      </div>
    </div>
    <div style="display:flex;gap:10px;flex-wrap:wrap;">
      <a href="<?= e(url('actions/export_monitoring.php?type=devices&format=pdf')) ?>" target="_blank" class="btn-navy">
        <?= ui_icon('pdf', 'icon-sm') ?> <span>Cetak / Simpan PDF</span>
      </a>
      <a href="<?= e(url('actions/export_monitoring.php?type=devices&format=excel')) ?>" class="btn-outline">
        <?= ui_icon('excel', 'icon-sm') ?> <span>Unduh Excel (.xls)</span>
      </a>
    </div>
  </section>

  <section class="card">
    <div class="card-head">
      <div class="card-head-left">
        <span class="head-icon-box orange-soft"><?= ui_icon('calendar', 'icon-md') ?></span>
        <div>
          <h2 class="card-title">Laporan Jadwal &amp; Realisasi Pemeliharaan</h2>
          <p class="card-sub">Rekap kegiatan pemeliharaan preventif, korektif, dan inspeksi</p>
        </div>
      </div>
    </div>
    <div style="display:flex;gap:10px;flex-wrap:wrap;">
      <a href="<?= e(url('actions/export_monitoring.php?type=schedules&format=pdf')) ?>" target="_blank" class="btn-navy">
        <?= ui_icon('pdf', 'icon-sm') ?> <span>Cetak / Simpan PDF</span>
      </a>
      <a href="<?= e(url('actions/export_monitoring.php?type=schedules&format=excel')) ?>" class="btn-outline">
        <?= ui_icon('excel', 'icon-sm') ?> <span>Unduh Excel (.xls)</span>
      </a>
    </div>
  </section>
</div>

<section class="card">
  <div class="card-head">
    <div>
      <h2 class="card-title">Rekapitulasi Perangkat per Lokasi Koridor Divre III</h2>
      <p class="card-sub">Ringkasan jumlah perangkat normal, perlu pemeliharaan, dalam perbaikan, dan rusak.</p>
    </div>
  </div>

  <div class="table-wrap">
    <table class="sigap-table">
      <thead>
        <tr>
          <th>KODE</th>
          <th>LOKASI STASIUN / UNIT</th>
          <th>TOTAL UNIT</th>
          <th>NORMAL</th>
          <th>PERLU CEK</th>
          <th>PERBAIKAN</th>
          <th>RUSAK</th>
          <th>KESIAPAN</th>
        </tr>
      </thead>
      <tbody>
        <?php foreach ($stationRecap as $sr):
            $tot = (int)$sr['total'];
            $norm = (int)$sr['normal'];
            $pct = $tot > 0 ? round(($norm / $tot) * 100) : 0;
        ?>
          <tr style="cursor:default;">
            <td><span class="station-code-badge"><?= e($sr['code']) ?></span></td>
            <td><strong><?= e($sr['name']) ?></strong></td>
            <td><strong><?= $tot ?></strong></td>
            <td style="color:#16A34A;font-weight:700;"><?= $norm ?></td>
            <td style="color:#EA580C;font-weight:700;"><?= (int)$sr['perlu'] ?></td>
            <td style="color:#2563EB;font-weight:700;"><?= (int)$sr['perbaikan'] ?></td>
            <td style="color:#DC2626;font-weight:700;"><?= (int)$sr['rusak'] ?></td>
            <td><span class="pill-badge <?= $pct >= 70 ? 'pill-green' : 'pill-orange' ?>"><?= $pct ?>%</span></td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</section>

<section class="card">
  <div class="card-head">
    <div>
      <h2 class="card-title">Rekapitulasi per Kategori Perangkat Sistem Informasi</h2>
      <p class="card-sub">Distribusi aset berdasarkan jenis perangkat TI Divre III Palembang.</p>
    </div>
  </div>

  <div class="table-wrap">
    <table class="sigap-table">
      <thead>
        <tr>
          <th>KATEGORI PERANGKAT</th>
          <th>TOTAL ASET</th>
          <th>KONDISI NORMAL</th>
          <th>BUTUH PEMELIHARAAN / PERBAIKAN</th>
        </tr>
      </thead>
      <tbody>
        <?php foreach ($catRecap as $cr): ?>
          <tr style="cursor:default;">
            <td><strong><?= e($cr['name']) ?></strong></td>
            <td><?= (int)$cr['total'] ?></td>
            <td style="color:#16A34A;font-weight:700;"><?= (int)$cr['normal'] ?></td>
            <td style="color:#EA580C;font-weight:700;"><?= (int)$cr['butuh_tindakan'] ?></td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</section>

<?php render_layout_end();
