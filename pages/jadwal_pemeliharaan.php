<?php
require_once dirname(__DIR__) . '/includes/layout.php';

$user = require_login();
$pdo = db();
$canManage = in_array($user['role'], ['admin', 'teknisi'], true);

function sched_status_label(string $s): string
{
    switch ($s) {
        case 'terjadwal': return 'Terjadwal';
        case 'berjalan': return 'Berjalan';
        case 'selesai': return 'Selesai';
        case 'terlambat': return 'Terlambat';
        default: return ucfirst($s);
    }
}

function sched_status_pill(string $s): string
{
    switch ($s) {
        case 'terjadwal': return 'pill-blue';
        case 'berjalan': return 'pill-orange';
        case 'selesai': return 'pill-green';
        case 'terlambat': return 'pill-red';
        default: return 'pill-gray';
    }
}

// Handle POST: create | start | complete
if ($_SERVER['REQUEST_METHOD'] === 'POST' && $canManage) {
    if (!verify_csrf()) {
        set_flash('error', 'Token keamanan tidak valid.');
        redirect('pages/jadwal_pemeliharaan.php');
    }

    $action = $_POST['action'] ?? '';

    if ($action === 'create') {
        $deviceId = (int)($_POST['device_id'] ?? 0);
        $techId = !empty($_POST['technician_id']) ? (int)$_POST['technician_id'] : (int)$user['id'];
        $mType = in_array($_POST['maintenance_type'] ?? '', ['preventif', 'korektif', 'inspeksi'], true) ? $_POST['maintenance_type'] : 'preventif';
        $schedDate = trim((string)($_POST['scheduled_date'] ?? date('Y-m-d')));
        $notes = trim((string)($_POST['checklist_notes'] ?? ''));

        if ($deviceId <= 0) {
            set_flash('error', 'Silakan pilih perangkat yang akan dijadwalkan.');
            redirect('pages/jadwal_pemeliharaan.php');
        }

        $nextId = (int)$pdo->query('SELECT COALESCE(MAX(id), 0) + 1 FROM maintenance_schedules')->fetchColumn();
        $code = sprintf('JDW-%s-%03d', date('Y'), $nextId);
        $initStatus = (strtotime($schedDate) < strtotime(date('Y-m-d'))) ? 'terlambat' : 'terjadwal';

        $ins = $pdo->prepare('
            INSERT INTO maintenance_schedules (schedule_code, device_id, technician_id, maintenance_type, scheduled_date, status, checklist_notes, created_by)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?)
        ');
        $ins->execute([$code, $deviceId, $techId, $mType, $schedDate, $initStatus, $notes !== '' ? $notes : null, $user['id']]);

        // Sinkronkan tanggal jadwal berikutnya pada perangkat
        $pdo->prepare('UPDATE devices SET next_maintenance_at = ? WHERE id = ?')->execute([$schedDate, $deviceId]);

        set_flash('success', "Jadwal pemeliharaan {$code} berhasil ditambahkan.");
        redirect('pages/jadwal_pemeliharaan.php');
    }

    if ($action === 'start') {
        $schedId = (int)($_POST['schedule_id'] ?? 0);
        $st = $pdo->prepare('SELECT * FROM maintenance_schedules WHERE id = ? LIMIT 1');
        $st->execute([$schedId]);
        $row = $st->fetch();
        if ($row) {
            $pdo->prepare("UPDATE maintenance_schedules SET status = 'berjalan' WHERE id = ?")->execute([$schedId]);
            $pdo->prepare("UPDATE devices SET condition_status = 'dalam_perbaikan' WHERE id = ?")->execute([$row['device_id']]);
            set_flash('success', "Pemeliharaan {$row['schedule_code']} kini berstatus Berjalan.");
        }
        redirect('pages/jadwal_pemeliharaan.php');
    }

    if ($action === 'complete') {
        $schedId = (int)($_POST['schedule_id'] ?? 0);
        $resCond = in_array($_POST['result_condition'] ?? '', ['normal', 'perlu_pemeliharaan', 'rusak'], true) ? $_POST['result_condition'] : 'normal';
        $notes = trim((string)($_POST['checklist_notes'] ?? ''));

        $st = $pdo->prepare('SELECT ms.*, d.maintenance_interval_days FROM maintenance_schedules ms JOIN devices d ON d.id = ms.device_id WHERE ms.id = ? LIMIT 1');
        $st->execute([$schedId]);
        $row = $st->fetch();
        if ($row) {
            $now = date('Y-m-d H:i:s');
            $today = date('Y-m-d');
            $intv = max(7, (int)$row['maintenance_interval_days']);
            $nextDate = date('Y-m-d', strtotime("+{$intv} days"));

            $pdo->prepare("UPDATE maintenance_schedules SET status = 'selesai', completed_date = ?, result_condition = ?, checklist_notes = ? WHERE id = ?")
                ->execute([$now, $resCond, $notes !== '' ? $notes : $row['checklist_notes'], $schedId]);
            $pdo->prepare('UPDATE devices SET condition_status = ?, last_maintained_at = ?, next_maintenance_at = ? WHERE id = ?')
                ->execute([$resCond, $today, $nextDate, $row['device_id']]);

            set_flash('success', "Pemeliharaan {$row['schedule_code']} selesai! Kondisi perangkat dan jadwal berikutnya otomatis diperbarui.");
        }
        redirect('pages/jadwal_pemeliharaan.php');
    }
}

$statusFilter = $_GET['status'] ?? 'semua';
$counts = $pdo->query("
    SELECT
        COUNT(*) AS total,
        SUM(status = 'terjadwal') AS terjadwal,
        SUM(status = 'berjalan') AS berjalan,
        SUM(status = 'selesai') AS selesai,
        SUM(status = 'terlambat') AS terlambat
    FROM maintenance_schedules
")->fetch() ?: ['total' => 0, 'terjadwal' => 0, 'berjalan' => 0, 'selesai' => 0, 'terlambat' => 0];

$where = ['1=1'];
$params = [];
if (in_array($statusFilter, ['terjadwal', 'berjalan', 'selesai', 'terlambat'], true)) {
    $where[] = 'ms.status = ?';
    $params[] = $statusFilter;
}

$stmt = $pdo->prepare('
    SELECT ms.*, d.asset_code, d.name AS device_name, s.name AS station_name,
           COALESCE(u.name, "Belum Ditugaskan") AS tech_name
    FROM maintenance_schedules ms
    JOIN devices d ON d.id = ms.device_id
    JOIN stations s ON s.id = d.station_id
    LEFT JOIN users u ON u.id = ms.technician_id
    WHERE ' . implode(' AND ', $where) . '
    ORDER BY FIELD(ms.status, "terlambat", "berjalan", "terjadwal", "selesai"), ms.scheduled_date ASC
');
$stmt->execute($params);
$schedules = $stmt->fetchAll();

$allDevices = $pdo->query('SELECT d.id, d.asset_code, d.name, s.name AS station_name FROM devices d JOIN stations s ON s.id = d.station_id ORDER BY d.asset_code ASC')->fetchAll();
$allTechs = $pdo->query("SELECT id, name FROM users WHERE role = 'teknisi' AND is_active = 1 ORDER BY name ASC")->fetchAll();

render_layout_start('Jadwal Pemeliharaan Perangkat', 'jadwal');
render_hero_banner(
    'Jadwal Pemeliharaan Perangkat',
    'Kelola jadwal pemeliharaan preventif, korektif, dan inspeksi berkala perangkat sistem informasi PT KAI Divre III Palembang.'
);
?>

<div class="kpi-grid-4">
  <div class="kpi-card">
    <div>
      <div class="kpi-label">Total Jadwal</div>
      <div class="kpi-value"><?= (int)$counts['total'] ?></div>
      <div class="kpi-foot">Seluruh rencana &amp; realisasi</div>
    </div>
    <span class="kpi-icon-right"><?= ui_icon('calendar', 'icon-md') ?></span>
  </div>
  <div class="kpi-card highlight-orange">
    <div>
      <div class="kpi-label orange">Terjadwal / Terlambat</div>
      <div class="kpi-value" style="color:#EA580C;"><?= (int)$counts['terjadwal'] + (int)$counts['terlambat'] ?></div>
      <div class="kpi-foot"><?= (int)$counts['terlambat'] ?> jadwal melewati tenggat</div>
    </div>
    <span class="kpi-icon-right orange"><?= ui_icon('clock', 'icon-md') ?></span>
  </div>
  <div class="kpi-card">
    <div>
      <div class="kpi-label" style="color:#2563EB;">Sedang Berjalan</div>
      <div class="kpi-value blue"><?= (int)$counts['berjalan'] ?></div>
      <div class="kpi-foot">Dikerjakan teknisi lapangan</div>
    </div>
    <span class="kpi-icon-right blue"><?= ui_icon('wrench', 'icon-md') ?></span>
  </div>
  <div class="kpi-card">
    <div>
      <div class="kpi-label" style="color:#16A34A;">Selesai</div>
      <div class="kpi-value green"><?= (int)$counts['selesai'] ?></div>
      <div class="kpi-foot">Terverifikasi selesai</div>
    </div>
    <span class="kpi-icon-right green"><?= ui_icon('check-circle', 'icon-md') ?></span>
  </div>
</div>

<section class="card">
  <div class="card-head">
    <div class="card-head-left">
      <span class="head-icon-box blue-soft"><?= ui_icon('calendar', 'icon-md') ?></span>
      <div>
        <h2 class="card-title">Daftar Jadwal &amp; Realisasi Pemeliharaan</h2>
        <p class="card-sub">Pelacakan jadwal pemeliharaan preventif, korektif, dan inspeksi perangkat TI.</p>
      </div>
    </div>
    <div style="display:flex;gap:8px;flex-wrap:wrap;">
      <a href="<?= e(url('actions/export_monitoring.php?type=schedules&format=excel')) ?>" class="btn-outline" style="padding:8px 13px;font-size:12.5px;">
        <?= ui_icon('excel', 'icon-xs') ?> <span>Export Excel</span>
      </a>
      <a href="<?= e(url('actions/export_monitoring.php?type=schedules&format=pdf')) ?>" target="_blank" class="btn-outline" style="padding:8px 13px;font-size:12.5px;">
        <?= ui_icon('pdf', 'icon-xs') ?> <span>Cetak Laporan</span>
      </a>
      <?php if ($canManage): ?>
        <button type="button" class="btn-navy" onclick="openModal('addSchedModal')">+ Buat Jadwal</button>
      <?php endif; ?>
    </div>
  </div>

  <div class="filter-tabs">
    <a href="<?= e(url('pages/jadwal_pemeliharaan.php?status=semua')) ?>" class="filter-tab <?= $statusFilter === 'semua' ? 'active' : '' ?>">
      Semua <span class="tab-count blue"><?= (int)$counts['total'] ?></span>
    </a>
    <a href="<?= e(url('pages/jadwal_pemeliharaan.php?status=terjadwal')) ?>" class="filter-tab <?= $statusFilter === 'terjadwal' ? 'active' : '' ?>">
      Terjadwal <span class="tab-count blue"><?= (int)$counts['terjadwal'] ?></span>
    </a>
    <a href="<?= e(url('pages/jadwal_pemeliharaan.php?status=terlambat')) ?>" class="filter-tab <?= $statusFilter === 'terlambat' ? 'active' : '' ?>">
      Terlambat <span class="tab-count orange"><?= (int)$counts['terlambat'] ?></span>
    </a>
    <a href="<?= e(url('pages/jadwal_pemeliharaan.php?status=berjalan')) ?>" class="filter-tab <?= $statusFilter === 'berjalan' ? 'active' : '' ?>">
      Berjalan <span class="tab-count orange"><?= (int)$counts['berjalan'] ?></span>
    </a>
    <a href="<?= e(url('pages/jadwal_pemeliharaan.php?status=selesai')) ?>" class="filter-tab <?= $statusFilter === 'selesai' ? 'active' : '' ?>">
      Selesai <span class="tab-count green"><?= (int)$counts['selesai'] ?></span>
    </a>
  </div>

  <div class="table-wrap">
    <table class="sigap-table">
      <thead>
        <tr>
          <th>KODE</th>
          <th>PERANGKAT &amp; LOKASI</th>
          <th>JENIS</th>
          <th>TEKNISI</th>
          <th>TANGGAL</th>
          <th>STATUS</th>
          <?php if ($canManage): ?><th style="text-align:right;">AKSI</th><?php endif; ?>
        </tr>
      </thead>
      <tbody>
        <?php if (empty($schedules)): ?>
          <tr><td colspan="<?= $canManage ? 7 : 6 ?>" style="text-align:center;color:#64748B;padding:28px;">Belum ada jadwal pada status ini.</td></tr>
        <?php else: ?>
          <?php foreach ($schedules as $sc): ?>
            <tr style="cursor:default;">
              <td><span class="ticket-num-bold"><?= e($sc['schedule_code']) ?></span></td>
              <td>
                <div class="ticket-title-bold"><?= e($sc['device_name']) ?></div>
                <div class="ticket-sub-meta"><?= e($sc['asset_code']) ?> &bull; <?= e($sc['station_name']) ?></div>
                <?php if (!empty($sc['checklist_notes'])): ?>
                  <div class="ticket-sub-role"><?= e(truncate_text($sc['checklist_notes'], 70)) ?></div>
                <?php endif; ?>
              </td>
              <td><span class="pill-badge pill-gray"><?= e(ucfirst($sc['maintenance_type'])) ?></span></td>
              <td><?= e($sc['tech_name']) ?></td>
              <td><span class="date-inline"><?= e(format_indo_date($sc['scheduled_date'], 'short')) ?></span></td>
              <td><span class="pill-badge <?= e(sched_status_pill($sc['status'])) ?>"><?= e(sched_status_label($sc['status'])) ?></span></td>
              <?php if ($canManage): ?>
                <td style="text-align:right;white-space:nowrap;">
                  <?php if (in_array($sc['status'], ['terjadwal', 'terlambat'], true)): ?>
                    <form method="post" action="<?= e(url('pages/jadwal_pemeliharaan.php')) ?>" style="display:inline;">
                      <?= csrf_field() ?>
                      <input type="hidden" name="action" value="start">
                      <input type="hidden" name="schedule_id" value="<?= (int)$sc['id'] ?>">
                      <button type="submit" class="btn-outline" style="padding:5px 10px;font-size:12px;">Mulai</button>
                    </form>
                  <?php endif; ?>
                  <?php if ($sc['status'] !== 'selesai'): ?>
                    <button type="button" class="btn-orange" style="padding:5px 10px;font-size:12px;"
                      onclick="openCompleteSched(<?= (int)$sc['id'] ?>, '<?= e($sc['schedule_code']) ?>', '<?= e($sc['device_name']) ?>')">
                      Selesaikan
                    </button>
                  <?php else: ?>
                    <span style="font-size:11.5px;color:#16A34A;font-weight:700;">Terverifikasi</span>
                  <?php endif; ?>
                </td>
              <?php endif; ?>
            </tr>
          <?php endforeach; ?>
        <?php endif; ?>
      </tbody>
    </table>
  </div>
</section>

<?php if ($canManage): ?>
<!-- Modal Buat Jadwal Pemeliharaan -->
<div class="modal-backdrop" id="addSchedModal">
  <div class="modal-card">
    <div class="modal-head">
      <h3 style="margin:0;font-size:17px;">Buat Jadwal Pemeliharaan Perangkat</h3>
      <button type="button" class="modal-close" onclick="closeModal('addSchedModal')">&times;</button>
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
          <label class="form-label">Tanggal Jadwal</label>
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
        <label class="form-label">Checklist / Rencana Pekerjaan</label>
        <textarea name="checklist_notes" rows="3" class="form-control" placeholder="Contoh: Pembersihan debu, cek suhu CPU, verifikasi backup dan kabel jaringan..."></textarea>
      </div>
      <div class="form-actions-end">
        <button type="button" class="btn-outline" onclick="closeModal('addSchedModal')">Batal</button>
        <button type="submit" class="btn-orange">Simpan Jadwal</button>
      </div>
    </form>
  </div>
</div>

<!-- Modal Selesaikan Pemeliharaan -->
<div class="modal-backdrop" id="completeSchedModal">
  <div class="modal-card">
    <div class="modal-head">
      <h3 id="csTitle" style="margin:0;font-size:17px;">Selesaikan Pemeliharaan</h3>
      <button type="button" class="modal-close" onclick="closeModal('completeSchedModal')">&times;</button>
    </div>
    <form method="post" action="<?= e(url('pages/jadwal_pemeliharaan.php')) ?>">
      <?= csrf_field() ?>
      <input type="hidden" name="action" value="complete">
      <input type="hidden" name="schedule_id" id="csId">
      <div class="form-group">
        <label class="form-label">Kondisi Akhir Perangkat Setelah Pemeliharaan</label>
        <select name="result_condition" class="form-control">
          <option value="normal">Normal (Siap Operasional)</option>
          <option value="perlu_pemeliharaan">Masih Perlu Pemeliharaan Lanjutan</option>
          <option value="rusak">Rusak / Perlu Penggantian Unit</option>
        </select>
      </div>
      <div class="form-group">
        <label class="form-label">Hasil &amp; Catatan Pemeliharaan</label>
        <textarea name="checklist_notes" rows="3" class="form-control" placeholder="Tuliskan hasil pengecekan, komponen yang dibersihkan/diganti, dan hasil uji fungsi..." required></textarea>
      </div>
      <div class="form-actions-end">
        <button type="button" class="btn-outline" onclick="closeModal('completeSchedModal')">Batal</button>
        <button type="submit" class="btn-orange">Simpan &amp; Selesaikan</button>
      </div>
    </form>
  </div>
</div>

<script>
  function openCompleteSched(id, code, devName) {
    document.getElementById('csId').value = id;
    document.getElementById('csTitle').textContent = 'Selesaikan ' + code + ' — ' + devName;
    openModal('completeSchedModal');
  }
</script>
<?php endif; ?>

<?php render_layout_end();
