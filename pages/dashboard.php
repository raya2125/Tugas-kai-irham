<?php
require_once dirname(__DIR__) . '/includes/layout.php';

$user = require_login();
$pdo = db();
$canManage = in_array($user['role'], ['admin', 'teknisi'], true);

// 1. KPI Monitoring Perangkat SI
$kpi = $pdo->query("
    SELECT
        COUNT(*) AS total,
        SUM(condition_status = 'normal') AS normal,
        SUM(condition_status = 'perlu_pemeliharaan') AS perlu_cek,
        SUM(condition_status IN ('dalam_perbaikan', 'rusak')) AS perbaikan_rusak
    FROM devices
")->fetch() ?: ['total' => 0, 'normal' => 0, 'perlu_cek' => 0, 'perbaikan_rusak' => 0];

$totalDev = (int)$kpi['total'];
$normalDev = (int)$kpi['normal'];
$perluCek = (int)$kpi['perlu_cek'];
$perbaikanRusak = (int)$kpi['perbaikan_rusak'];
$readinessPct = $totalDev > 0 ? round(($normalDev / $totalDev) * 100) : 0;

// 2. Distribusi & Kesiapan per Stasiun Koridor Divre III (PLG, KPT, PBM, ME, LT, LLG)
$corridorStats = $pdo->query("
    SELECT s.id, s.code, s.name,
           COUNT(d.id) AS total_dev,
           SUM(CASE WHEN d.condition_status = 'normal' THEN 1 ELSE 0 END) AS normal_dev,
           SUM(CASE WHEN d.condition_status = 'perlu_pemeliharaan' THEN 1 ELSE 0 END) AS perlu_dev,
           SUM(CASE WHEN d.condition_status IN ('dalam_perbaikan', 'rusak') THEN 1 ELSE 0 END) AS rusak_dev
    FROM stations s
    LEFT JOIN devices d ON d.station_id = s.id
    WHERE s.code IN ('PLG','KPT','PBM','ME','LT','LLG')
    GROUP BY s.id, s.code, s.name
    ORDER BY FIELD(s.code, 'PLG','KPT','PBM','ME','LT','LLG')
")->fetchAll();

// Maksimum nilai Y untuk grafik batang per stasiun
$maxBarVal = 4;
foreach ($corridorStats as $cs) {
    $m = max((int)$cs['normal_dev'], (int)$cs['perlu_dev'], (int)$cs['rusak_dev']);
    if ($m > $maxBarVal) $maxBarVal = $m;
}

// 3. Tren 6 Bulan Pemeliharaan (dari maintenance_schedules + data historis)
$trendRows = $pdo->query("
    SELECT DATE_FORMAT(scheduled_date, '%Y-%m') AS ym,
           COUNT(*) AS total_sched,
           SUM(status = 'selesai') AS done_sched
    FROM maintenance_schedules
    GROUP BY DATE_FORMAT(scheduled_date, '%Y-%m')
    ORDER BY ym ASC
    LIMIT 6
")->fetchAll();

// 4. Prioritas Pemeliharaan (perangkat bermasalah / lewat jadwal)
$priorityDevices = $pdo->query("
    SELECT d.*, s.name AS station_name, s.code AS station_code, c.name AS category_name
    FROM devices d
    JOIN stations s ON s.id = d.station_id
    JOIN categories c ON c.id = d.category_id
    WHERE d.condition_status <> 'normal' OR (d.next_maintenance_at IS NOT NULL AND d.next_maintenance_at < CURDATE())
    ORDER BY FIELD(d.condition_status, 'rusak', 'dalam_perbaikan', 'perlu_pemeliharaan', 'normal'), d.next_maintenance_at ASC
    LIMIT 5
")->fetchAll();

// 5. Aktivitas Pemeliharaan Terbaru
$recentSchedules = $pdo->query("
    SELECT ms.*, d.asset_code, d.name AS device_name, s.name AS station_name,
           COALESCE(u.name, 'Tim TI') AS tech_name
    FROM maintenance_schedules ms
    JOIN devices d ON d.id = ms.device_id
    JOIN stations s ON s.id = d.station_id
    LEFT JOIN users u ON u.id = ms.technician_id
    ORDER BY ms.created_at DESC, ms.id DESC
    LIMIT 5
")->fetchAll();

// Data dropdown untuk modal cepat + Input Pemeliharaan
$allDevices = $pdo->query('SELECT d.id, d.asset_code, d.name, s.name AS station_name FROM devices d JOIN stations s ON s.id = d.station_id ORDER BY d.asset_code ASC')->fetchAll();
$allTechs = $pdo->query("SELECT id, name FROM users WHERE role = 'teknisi' AND is_active = 1 ORDER BY name ASC")->fetchAll();

render_layout_start('Dashboard', 'dashboard');
render_hero_banner(
    'Monitoring Pemeliharaan Perangkat',
    'Pantau kondisi kesiapan operasional, distribusi stasiun, dan jadwal pemeliharaan perangkat sistem informasi PT KAI Divre III Palembang.',
    true
);
?>

<div class="section-header-bar">
  <div>
    <h2>Ringkasan Kondisi Perangkat Sistem Informasi</h2>
    <p>Data monitoring real-time aset TI di lintas stasiun PT KAI Divre III Palembang.</p>
  </div>
  <div style="display:flex;gap:10px;flex-wrap:wrap;">
    <a href="<?= e(url('pages/laporan.php')) ?>" class="btn-outline">
      <?= ui_icon('pdf', 'icon-sm') ?>
      <span>Rekap Laporan</span>
    </a>
    <?php if ($canManage): ?>
      <button type="button" class="btn-orange" onclick="openModal('quickMaintModal')">
        <?= ui_icon('plus', 'icon-sm') ?>
        <span>Input Pemeliharaan</span>
      </button>
    <?php else: ?>
      <a href="<?= e(url('pages/jadwal_pemeliharaan.php')) ?>" class="btn-orange">Lihat Jadwal</a>
    <?php endif; ?>
  </div>
</div>

<!-- 4 KPI Cards (Sesuai Layout Screenshot Referensi) -->
<div class="kpi-grid-4">
  <div class="kpi-card">
    <div>
      <div class="kpi-label">Total Perangkat</div>
      <div class="kpi-value"><?= $totalDev ?></div>
      <div class="kpi-foot">Tersebar di <?= count($corridorStats) ?> lokasi Divre III</div>
    </div>
    <span class="kpi-icon-right"><?= ui_icon('monitor', 'icon-md') ?></span>
  </div>
  <div class="kpi-card">
    <div>
      <div class="kpi-label">Kondisi Normal</div>
      <div class="kpi-value"><?= $normalDev ?><span class="kpi-pct-badge"><?= $readinessPct ?>%</span></div>
      <div class="kpi-foot">Tingkat kesiapan operasional</div>
    </div>
    <span class="kpi-icon-right green"><?= ui_icon('check-circle', 'icon-md') ?></span>
  </div>
  <div class="kpi-card highlight-orange">
    <div>
      <div class="kpi-label orange">Perlu Pemeliharaan</div>
      <div class="kpi-value" style="color:#EA580C;"><?= $perluCek ?></div>
      <div class="kpi-foot">Mendekati atau lewat jadwal</div>
    </div>
    <span class="kpi-icon-right orange"><?= ui_icon('clock', 'icon-md') ?></span>
  </div>
  <div class="kpi-card">
    <div>
      <div class="kpi-label" style="color:#DC2626;">Perbaikan atau Rusak</div>
      <div class="kpi-value" style="color:#DC2626;"><?= $perbaikanRusak ?></div>
      <div class="kpi-foot">Memerlukan penanganan teknisi</div>
    </div>
    <span class="kpi-icon-right" style="color:#DC2626;"><?= ui_icon('wrench', 'icon-md') ?></span>
  </div>
</div>

<!-- Middle 2-Column Row: Distribusi per Stasiun & Kesiapan Lintas Koridor -->
<div class="mon-grid-main">
  <!-- Distribusi Perangkat per Stasiun -->
  <section class="card">
    <div class="card-head">
      <div>
        <h2 class="card-title">Distribusi Perangkat per Stasiun</h2>
        <p class="card-sub">Kondisi operasional aset sistem informasi lintas Divre III</p>
      </div>
      <div class="seg-toggle">
        <button type="button" class="seg-btn active" id="btnViewStation" onclick="switchChartView('station')">Per stasiun</button>
        <button type="button" class="seg-btn" id="btnViewTrend" onclick="switchChartView('trend')">Tren 6 bulan</button>
      </div>
    </div>

    <!-- View 1: Grouped Bar Chart Per Stasiun (PLG, KPT, PBM, ME, LT, LLG) -->
    <div id="chartStationView">
      <svg viewBox="0 0 600 220" width="100%" height="220" role="img" aria-label="Grafik Distribusi Perangkat per Stasiun">
        <?php
        $plotLeft = 36;
        $plotRight = 584;
        $plotTop = 16;
        $plotBottom = 186;
        $plotH = $plotBottom - $plotTop;
        for ($tick = 0; $tick <= $maxBarVal; $tick++):
            $y = $plotBottom - ($tick / $maxBarVal) * $plotH;
        ?>
          <line x1="<?= $plotLeft ?>" y1="<?= $y ?>" x2="<?= $plotRight ?>" y2="<?= $y ?>" stroke="#EEF2F7" stroke-width="1"/>
          <text x="16" y="<?= $y + 4 ?>" font-size="11" fill="#94A3B8" font-family="Plus Jakarta Sans, sans-serif"><?= $tick ?></text>
        <?php endfor; ?>

        <?php
        $groupCount = max(1, count($corridorStats));
        $groupW = ($plotRight - $plotLeft) / $groupCount;
        foreach ($corridorStats as $i => $cs):
            $cx = $plotLeft + $i * $groupW + $groupW / 2;
            $bars = [
                ['val' => (int)$cs['normal_dev'], 'color' => '#0D2456'],
                ['val' => (int)$cs['perlu_dev'], 'color' => '#EA580C'],
                ['val' => (int)$cs['rusak_dev'], 'color' => '#EF4444'],
            ];
            $bw = 14;
            $gap = 4;
            $startX = $cx - (($bw * 3 + $gap * 2) / 2);
            foreach ($bars as $bi => $b):
                $bh = ($b['val'] / $maxBarVal) * $plotH;
                $bx = $startX + $bi * ($bw + $gap);
                $by = $plotBottom - $bh;
        ?>
          <rect x="<?= $bx ?>" y="<?= $by ?>" width="<?= $bw ?>" height="<?= max(0, $bh) ?>" rx="4" fill="<?= $b['color'] ?>">
            <title><?= e($cs['name']) ?>: <?= $b['val'] ?></title>
          </rect>
        <?php endforeach; ?>
          <text x="<?= $cx ?>" y="206" text-anchor="middle" font-size="11.5" font-weight="700" fill="#64748B" font-family="Plus Jakarta Sans, sans-serif"><?= e($cs['code']) ?></text>
        <?php endforeach; ?>
      </svg>

      <div class="chart-legend-row">
        <span class="chart-legend-item"><span class="summary-dot" style="background:#0D2456;"></span> Normal</span>
        <span class="chart-legend-item"><span class="summary-dot" style="background:#EA580C;"></span> Perlu cek</span>
        <span class="chart-legend-item"><span class="summary-dot" style="background:#EF4444;"></span> Perbaikan / rusak</span>
      </div>
    </div>

    <!-- View 2: Tren Pemeliharaan -->
    <div id="chartTrendView" style="display:none;">
      <?php if (empty($trendRows)): ?>
        <div class="mon-empty-box"><strong>Belum ada data tren bulanan</strong></div>
      <?php else: ?>
        <div style="display:flex;flex-direction:column;gap:14px;padding:12px 0;">
          <?php foreach ($trendRows as $tr):
              $tot = max(1, (int)$tr['total_sched']);
              $done = (int)$tr['done_sched'];
              $pctDone = round(($done / $tot) * 100);
          ?>
            <div>
              <div class="status-bar-top">
                <span class="status-bar-name"><?= e($tr['ym']) ?></span>
                <span class="status-bar-metrics">
                  <span class="status-bar-pct"><?= $done ?>/<?= (int)$tr['total_sched'] ?> selesai</span>
                  <span class="status-bar-cnt"><?= $pctDone ?>%</span>
                </span>
              </div>
              <div class="progress-track"><div class="progress-fill blue" style="width:<?= $pctDone ?>%;"></div></div>
            </div>
          <?php endforeach; ?>
        </div>
      <?php endif; ?>
    </div>
  </section>

  <!-- Kesiapan Lintas Koridor -->
  <section class="card">
    <div class="card-head" style="margin-bottom:14px;">
      <div>
        <h2 class="card-title">Kesiapan Lintas Koridor</h2>
        <p class="card-sub">Rasio unit normal per stasiun</p>
      </div>
    </div>

    <div class="corridor-readiness-list">
      <?php foreach ($corridorStats as $cs):
          $tot = (int)$cs['total_dev'];
          $norm = (int)$cs['normal_dev'];
          $pct = $tot > 0 ? round(($norm / $tot) * 100) : 0;
          $barColor = $pct >= 75 ? 'green' : ($pct >= 40 ? 'blue' : 'orange');
      ?>
        <a href="<?= e(url('pages/perangkat.php?stasiun=' . (int)$cs['id'])) ?>" class="corridor-readiness-row">
          <div class="corridor-readiness-top">
            <span class="corridor-pill-left">
              <span class="station-code-badge"><?= e($cs['code']) ?></span>
              <span><?= e($cs['name']) ?></span>
            </span>
            <span style="font-size:12.5px;font-weight:700;color:#475569;"><?= $norm ?>/<?= $tot ?></span>
          </div>
          <div class="progress-track" style="height:7px;">
            <div class="progress-fill <?= $barColor ?>" style="width:<?= $pct ?>%;"></div>
          </div>
        </a>
      <?php endforeach; ?>
    </div>
  </section>
</div>

<!-- Bottom 2-Column Row: Prioritas Pemeliharaan & Aktivitas Pemeliharaan Terbaru -->
<div class="mon-grid-bottom">
  <!-- Prioritas Pemeliharaan -->
  <section class="card">
    <div class="card-head">
      <div>
        <h2 class="card-title">Prioritas Pemeliharaan</h2>
        <p class="card-sub">Perangkat bermasalah atau melewati jadwal</p>
      </div>
      <a href="<?= e(url('pages/perangkat.php')) ?>" class="link-more">Lihat inventaris <?= ui_icon('chevron-right', 'icon-xs') ?></a>
    </div>

    <?php if (empty($priorityDevices)): ?>
      <div class="mon-empty-box">
        <strong>Tidak ada perangkat bermasalah</strong>
        <span>Seluruh perangkat sistem informasi dalam kondisi normal dan sesuai jadwal.</span>
      </div>
    <?php else: ?>
      <div>
        <?php foreach ($priorityDevices as $pd):
            $pillCls = $pd['condition_status'] === 'rusak' ? 'pill-red'
                : ($pd['condition_status'] === 'dalam_perbaikan' ? 'pill-blue' : 'pill-orange');
            $condTxt = str_replace('_', ' ', ucfirst($pd['condition_status']));
        ?>
          <div class="mon-list-item">
            <div>
              <div class="ticket-title-bold"><?= e($pd['name']) ?></div>
              <div class="ticket-sub-meta"><?= e($pd['asset_code']) ?> &bull; <?= e($pd['station_name']) ?> &bull; Jadwal: <?= e(format_indo_date($pd['next_maintenance_at'], 'short')) ?></div>
            </div>
            <div style="display:flex;align-items:center;gap:8px;flex-shrink:0;">
              <span class="pill-badge <?= $pillCls ?>"><?= e($condTxt) ?></span>
              <a href="<?= e(url('pages/perangkat.php?q=' . urlencode($pd['asset_code']))) ?>" class="btn-outline" style="padding:4px 9px;font-size:11.5px;">Cek</a>
            </div>
          </div>
        <?php endforeach; ?>
      </div>
    <?php endif; ?>
  </section>

  <!-- Aktivitas Pemeliharaan Terbaru -->
  <section class="card">
    <div class="card-head">
      <div>
        <h2 class="card-title">Aktivitas Pemeliharaan Terbaru</h2>
        <p class="card-sub">Jadwal dan realisasi pemeliharaan terkini</p>
      </div>
      <a href="<?= e(url('pages/jadwal_pemeliharaan.php')) ?>" class="link-more">Kelola jadwal <?= ui_icon('chevron-right', 'icon-xs') ?></a>
    </div>

    <?php if (empty($recentSchedules)): ?>
      <div class="mon-empty-box">
        <strong>Belum ada aktivitas tercatat</strong>
        <span>Riwayat pemeliharaan perangkat terbaru akan tampil di sini.</span>
      </div>
    <?php else: ?>
      <div>
        <?php foreach ($recentSchedules as $rs):
            $sPill = $rs['status'] === 'selesai' ? 'pill-green'
                : ($rs['status'] === 'berjalan' ? 'pill-orange'
                : ($rs['status'] === 'terlambat' ? 'pill-red' : 'pill-blue'));
        ?>
          <div class="mon-list-item">
            <div>
              <div class="ticket-title-bold"><?= e($rs['device_name']) ?></div>
              <div class="ticket-sub-meta">
                <?= e($rs['schedule_code']) ?> &bull; <?= e(ucfirst($rs['maintenance_type'])) ?> &bull; <?= e($rs['station_name']) ?> &bull; <?= e(format_indo_date($rs['scheduled_date'], 'short')) ?>
              </div>
            </div>
            <span class="pill-badge <?= $sPill ?>"><?= e(ucfirst($rs['status'])) ?></span>
          </div>
        <?php endforeach; ?>
      </div>
    <?php endif; ?>
  </section>
</div>

<?php if ($canManage): ?>
<!-- Modal Input Pemeliharaan Cepat (dari tombol + Input Pemeliharaan) -->
<div class="modal-backdrop" id="quickMaintModal">
  <div class="modal-card">
    <div class="modal-head">
      <h3 style="margin:0;font-size:17px;">Input Jadwal Pemeliharaan Perangkat</h3>
      <button type="button" class="modal-close" onclick="closeModal('quickMaintModal')">&times;</button>
    </div>
    <form method="post" action="<?= e(url('pages/jadwal_pemeliharaan.php')) ?>">
      <?= csrf_field() ?>
      <input type="hidden" name="action" value="create">
      <div class="form-group">
        <label class="form-label">Perangkat Sistem Informasi</label>
        <select name="device_id" class="form-control" required>
          <option value="">-- Pilih Perangkat --</option>
          <?php foreach ($allDevices as $ad): ?>
            <option value="<?= (int)$ad['id'] ?>"><?= e($ad['asset_code']) ?> &mdash; <?= e($ad['name']) ?> (<?= e($ad['station_name']) ?>)</option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="form-grid-2">
        <div class="form-group">
          <label class="form-label">Jenis Pemeliharaan</label>
          <select name="maintenance_type" class="form-control">
            <option value="preventif">Preventif (Berkala)</option>
            <option value="korektif">Korektif (Perbaikan)</option>
            <option value="inspeksi">Inspeksi Rutin</option>
          </select>
        </div>
        <div class="form-group">
          <label class="form-label">Tanggal Pelaksanaan</label>
          <input type="date" name="scheduled_date" class="form-control" value="<?= e(date('Y-m-d')) ?>" required>
        </div>
      </div>
      <div class="form-group">
        <label class="form-label">Teknisi Pelaksana</label>
        <select name="technician_id" class="form-control">
          <?php foreach ($allTechs as $t): ?>
            <option value="<?= (int)$t['id'] ?>"><?= e($t['name']) ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="form-group">
        <label class="form-label">Catatan / Checklist Pekerjaan</label>
        <textarea name="checklist_notes" rows="3" class="form-control" placeholder="Tuliskan detail tindakan pemeliharaan yang dilakukan..." required></textarea>
      </div>
      <div class="form-actions-end">
        <button type="button" class="btn-outline" onclick="closeModal('quickMaintModal')">Batal</button>
        <button type="submit" class="btn-orange">Simpan Pemeliharaan</button>
      </div>
    </form>
  </div>
</div>
<?php endif; ?>

<script>
  function switchChartView(view) {
    const stView = document.getElementById('chartStationView');
    const trView = document.getElementById('chartTrendView');
    const bSt = document.getElementById('btnViewStation');
    const bTr = document.getElementById('btnViewTrend');
    if (view === 'trend') {
      stView.style.display = 'none';
      trView.style.display = 'block';
      bSt.classList.remove('active');
      bTr.classList.add('active');
    } else {
      stView.style.display = 'block';
      trView.style.display = 'none';
      bTr.classList.remove('active');
      bSt.classList.add('active');
    }
  }
</script>

<?php render_layout_end();
