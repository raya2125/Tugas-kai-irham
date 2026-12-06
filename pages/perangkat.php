<?php
require_once dirname(__DIR__) . '/includes/layout.php';

$user = require_login();
$pdo = db();
$canManage = in_array($user['role'], ['admin', 'teknisi'], true);
$isAdmin = ($user['role'] === 'admin');

function device_condition_label(string $cond): string
{
    switch ($cond) {
        case 'normal': return 'Normal';
        case 'perlu_pemeliharaan': return 'Perlu Pemeliharaan';
        case 'dalam_perbaikan': return 'Dalam Perbaikan';
        case 'rusak': return 'Rusak';
        default: return ucfirst($cond);
    }
}

function device_condition_pill(string $cond): string
{
    switch ($cond) {
        case 'normal': return 'pill-green';
        case 'perlu_pemeliharaan': return 'pill-orange';
        case 'dalam_perbaikan': return 'pill-blue';
        case 'rusak': return 'pill-red';
        default: return 'pill-gray';
    }
}

// Handle POST: create | update_condition | delete
if ($_SERVER['REQUEST_METHOD'] === 'POST' && $canManage) {
    if (!verify_csrf()) {
        set_flash('error', 'Token keamanan tidak valid.');
        redirect('pages/perangkat.php');
    }

    $action = $_POST['action'] ?? '';

    if ($action === 'create' && $isAdmin) {
        $assetCode = strtoupper(trim((string)($_POST['asset_code'] ?? '')));
        $name = trim((string)($_POST['name'] ?? ''));
        $catId = (int)($_POST['category_id'] ?? 0);
        $stationId = (int)($_POST['station_id'] ?? 0);
        $brandModel = trim((string)($_POST['brand_model'] ?? ''));
        $serial = trim((string)($_POST['serial_number'] ?? ''));
        $ip = trim((string)($_POST['ip_address'] ?? ''));
        $cond = in_array($_POST['condition_status'] ?? '', ['normal', 'perlu_pemeliharaan', 'dalam_perbaikan', 'rusak'], true)
            ? $_POST['condition_status'] : 'normal';
        $interval = max(7, (int)($_POST['maintenance_interval_days'] ?? 30));
        $lastMaint = trim((string)($_POST['last_maintained_at'] ?? '')) ?: date('Y-m-d');
        $nextMaint = date('Y-m-d', strtotime($lastMaint . " +{$interval} days"));
        $notes = trim((string)($_POST['notes'] ?? ''));

        if ($assetCode === '' || $name === '' || $catId <= 0 || $stationId <= 0) {
            set_flash('error', 'Kode aset, nama perangkat, kategori, dan stasiun wajib diisi.');
            redirect('pages/perangkat.php');
        }

        try {
            $ins = $pdo->prepare('
                INSERT INTO devices (asset_code, name, category_id, station_id, brand_model, serial_number, ip_address, condition_status, maintenance_interval_days, last_maintained_at, next_maintenance_at, notes)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
            ');
            $ins->execute([
                $assetCode, $name, $catId, $stationId, $brandModel ?: '-',
                $serial !== '' ? $serial : null,
                $ip !== '' ? $ip : null,
                $cond, $interval, $lastMaint, $nextMaint,
                $notes !== '' ? $notes : null,
            ]);
            set_flash('success', "Perangkat {$assetCode} ({$name}) berhasil ditambahkan ke monitoring.");
        } catch (PDOException $e) {
            set_flash('error', 'Gagal menambahkan perangkat (pastikan kode aset belum terdaftar).');
        }
        redirect('pages/perangkat.php');
    }

    if ($action === 'update_condition') {
        $devId = (int)($_POST['device_id'] ?? 0);
        $cond = in_array($_POST['condition_status'] ?? '', ['normal', 'perlu_pemeliharaan', 'dalam_perbaikan', 'rusak'], true)
            ? $_POST['condition_status'] : 'normal';
        $notes = trim((string)($_POST['notes'] ?? ''));
        $markMaintained = !empty($_POST['mark_maintained']);

        $devStmt = $pdo->prepare('SELECT * FROM devices WHERE id = ? LIMIT 1');
        $devStmt->execute([$devId]);
        $dev = $devStmt->fetch();

        if ($dev) {
            $lastMaint = $dev['last_maintained_at'];
            $nextMaint = $dev['next_maintenance_at'];
            if ($markMaintained) {
                $lastMaint = date('Y-m-d');
                $intv = max(7, (int)$dev['maintenance_interval_days']);
                $nextMaint = date('Y-m-d', strtotime("+{$intv} days"));
            }
            $upd = $pdo->prepare('UPDATE devices SET condition_status = ?, last_maintained_at = ?, next_maintenance_at = ?, notes = ? WHERE id = ?');
            $upd->execute([$cond, $lastMaint, $nextMaint, $notes !== '' ? $notes : $dev['notes'], $devId]);
            set_flash('success', "Status perangkat {$dev['asset_code']} berhasil diperbarui menjadi " . device_condition_label($cond) . '.');
        }
        redirect('pages/perangkat.php');
    }

    if ($action === 'delete' && $isAdmin) {
        $devId = (int)($_POST['device_id'] ?? 0);
        $del = $pdo->prepare('DELETE FROM devices WHERE id = ?');
        $del->execute([$devId]);
        set_flash('success', 'Data perangkat telah dihapus dari inventaris.');
        redirect('pages/perangkat.php');
    }
}

$q = trim((string)($_GET['q'] ?? ''));
$condFilter = trim((string)($_GET['kondisi'] ?? 'semua'));
$stationFilter = (int)($_GET['stasiun'] ?? 0);
$catFilter = (int)($_GET['kategori'] ?? 0);

$kpi = $pdo->query("
    SELECT
        COUNT(*) AS total,
        SUM(condition_status = 'normal') AS normal,
        SUM(condition_status IN ('perlu_pemeliharaan', 'dalam_perbaikan')) AS perhatian,
        SUM(condition_status = 'rusak') AS rusak
    FROM devices
")->fetch() ?: ['total' => 0, 'normal' => 0, 'perhatian' => 0, 'rusak' => 0];

$where = ['1=1'];
$params = [];
if (in_array($condFilter, ['normal', 'perlu_pemeliharaan', 'dalam_perbaikan', 'rusak'], true)) {
    $where[] = 'd.condition_status = ?';
    $params[] = $condFilter;
}
if ($stationFilter > 0) {
    $where[] = 'd.station_id = ?';
    $params[] = $stationFilter;
}
if ($catFilter > 0) {
    $where[] = 'd.category_id = ?';
    $params[] = $catFilter;
}
if ($q !== '') {
    $where[] = '(d.asset_code LIKE ? OR d.name LIKE ? OR d.brand_model LIKE ? OR s.name LIKE ? OR c.name LIKE ?)';
    $like = '%' . $q . '%';
    array_push($params, $like, $like, $like, $like, $like);
}

$stmt = $pdo->prepare('
    SELECT d.*, c.name AS category_name, c.icon_key AS category_icon, s.name AS station_name, s.code AS station_code
    FROM devices d
    JOIN categories c ON c.id = d.category_id
    JOIN stations s ON s.id = d.station_id
    WHERE ' . implode(' AND ', $where) . '
    ORDER BY FIELD(d.condition_status, "rusak", "perlu_pemeliharaan", "dalam_perbaikan", "normal"), d.next_maintenance_at ASC
');
$stmt->execute($params);
$devices = $stmt->fetchAll();

$categories = $pdo->query('SELECT * FROM categories ORDER BY sort_order ASC')->fetchAll();
$stations = $pdo->query('SELECT * FROM stations WHERE is_active = 1 ORDER BY id ASC')->fetchAll();

render_layout_start('Monitoring Perangkat SI', 'perangkat', $q);
render_hero_banner(
    'Monitoring Perangkat Sistem Informasi',
    'Pantau kondisi kesehatan, lokasi stasiun, dan jadwal pemeliharaan berkala perangkat TI PT KAI Divre III Palembang.'
);
?>

<div class="kpi-grid-4">
  <div class="kpi-card">
    <div>
      <div class="kpi-label">Total Perangkat SI</div>
      <div class="kpi-value"><?= (int)$kpi['total'] ?></div>
      <div class="kpi-foot">Terdaftar di Divre III Palembang</div>
    </div>
    <span class="kpi-icon-right"><?= ui_icon('monitor', 'icon-md') ?></span>
  </div>
  <div class="kpi-card">
    <div>
      <div class="kpi-label" style="color:#16A34A;">Kondisi Normal</div>
      <div class="kpi-value green"><?= (int)$kpi['normal'] ?></div>
      <div class="kpi-foot">Beroperasi optimal &amp; sehat</div>
    </div>
    <span class="kpi-icon-right green"><?= ui_icon('check-circle', 'icon-md') ?></span>
  </div>
  <div class="kpi-card highlight-orange">
    <div>
      <div class="kpi-label orange">Perlu Pemeliharaan</div>
      <div class="kpi-value" style="color:#EA580C;"><?= (int)$kpi['perhatian'] ?></div>
      <div class="kpi-foot">Perlu perawatan / dalam perbaikan</div>
    </div>
    <span class="kpi-icon-right orange"><?= ui_icon('wrench', 'icon-md') ?></span>
  </div>
  <div class="kpi-card">
    <div>
      <div class="kpi-label" style="color:#DC2626;">Rusak / Kritis</div>
      <div class="kpi-value" style="color:#DC2626;"><?= (int)$kpi['rusak'] ?></div>
      <div class="kpi-foot">Memerlukan tindakan segera</div>
    </div>
    <span class="kpi-icon-right" style="color:#DC2626;"><?= ui_icon('shield-check', 'icon-md') ?></span>
  </div>
</div>

<section class="card">
  <div class="card-head">
    <div class="card-head-left">
      <span class="head-icon-box blue-soft"><?= ui_icon('monitor', 'icon-md') ?></span>
      <div>
        <h2 class="card-title">Daftar Monitoring Perangkat Sistem Informasi</h2>
        <p class="card-sub">Menampilkan <?= count($devices) ?> perangkat berdasarkan filter aktif.</p>
      </div>
    </div>
    <div style="display:flex;gap:8px;flex-wrap:wrap;">
      <a href="<?= e(url('actions/export_monitoring.php?type=devices&format=excel')) ?>" class="btn-outline" style="padding:8px 13px;font-size:12.5px;">
        <?= ui_icon('excel', 'icon-xs') ?> <span>Export Excel</span>
      </a>
      <a href="<?= e(url('actions/export_monitoring.php?type=devices&format=pdf')) ?>" target="_blank" class="btn-outline" style="padding:8px 13px;font-size:12.5px;">
        <?= ui_icon('pdf', 'icon-xs') ?> <span>Cetak Laporan</span>
      </a>
      <?php if ($isAdmin): ?>
        <button type="button" class="btn-navy" onclick="openModal('addDeviceModal')">+ Tambah Perangkat</button>
      <?php endif; ?>
    </div>
  </div>

  <!-- Filter Bar -->
  <form method="get" action="<?= e(url('pages/perangkat.php')) ?>" style="display:grid;grid-template-columns:repeat(auto-fit,minmax(170px,1fr));gap:10px;margin-bottom:18px;">
    <input type="text" name="q" value="<?= e($q) ?>" class="form-control" placeholder="Cari kode aset / nama perangkat...">
    <select name="stasiun" class="form-control">
      <option value="0">Semua Stasiun Divre III</option>
      <?php foreach ($stations as $st): ?>
        <option value="<?= (int)$st['id'] ?>" <?= $stationFilter === (int)$st['id'] ? 'selected' : '' ?>><?= e($st['name']) ?></option>
      <?php endforeach; ?>
    </select>
    <select name="kategori" class="form-control">
      <option value="0">Semua Kategori</option>
      <?php foreach ($categories as $c): ?>
        <option value="<?= (int)$c['id'] ?>" <?= $catFilter === (int)$c['id'] ? 'selected' : '' ?>><?= e($c['name']) ?></option>
      <?php endforeach; ?>
    </select>
    <select name="kondisi" class="form-control">
      <option value="semua">Semua Kondisi</option>
      <option value="normal" <?= $condFilter === 'normal' ? 'selected' : '' ?>>Normal</option>
      <option value="perlu_pemeliharaan" <?= $condFilter === 'perlu_pemeliharaan' ? 'selected' : '' ?>>Perlu Pemeliharaan</option>
      <option value="dalam_perbaikan" <?= $condFilter === 'dalam_perbaikan' ? 'selected' : '' ?>>Dalam Perbaikan</option>
      <option value="rusak" <?= $condFilter === 'rusak' ? 'selected' : '' ?>>Rusak</option>
    </select>
    <div style="display:flex;gap:8px;">
      <button type="submit" class="btn-navy" style="flex:1;">Filter</button>
      <a href="<?= e(url('pages/perangkat.php')) ?>" class="btn-outline">Reset</a>
    </div>
  </form>

  <div class="table-wrap">
    <table class="sigap-table">
      <thead>
        <tr>
          <th>KODE ASET</th>
          <th>PERANGKAT &amp; MODEL</th>
          <th>STASIUN</th>
          <th>KONDISI</th>
          <th>PEMELIHARAAN BERIKUTNYA</th>
          <th style="text-align:right;">AKSI</th>
        </tr>
      </thead>
      <tbody>
        <?php if (empty($devices)): ?>
          <tr><td colspan="6" style="text-align:center;color:#64748B;padding:28px;">Tidak ada perangkat yang cocok dengan filter.</td></tr>
        <?php else: ?>
          <?php foreach ($devices as $idx => $d):
              $isOverdue = !empty($d['next_maintenance_at']) && strtotime($d['next_maintenance_at']) < strtotime(date('Y-m-d'));
          ?>
            <tr style="cursor:default;">
              <td>
                <div class="ticket-num-bold"><?= e($d['asset_code']) ?></div>
                <div class="ticket-sub-role"><?= e($d['category_name']) ?></div>
              </td>
              <td>
                <div class="ticket-title-bold"><?= e($d['name']) ?></div>
                <div class="ticket-sub-meta"><?= e($d['brand_model']) ?><?= $d['ip_address'] ? ' &bull; IP: ' . e($d['ip_address']) : '' ?></div>
              </td>
              <td><?= e($d['station_name']) ?></td>
              <td>
                <span class="pill-badge <?= e(device_condition_pill($d['condition_status'])) ?>">
                  <?= e(device_condition_label($d['condition_status'])) ?>
                </span>
              </td>
              <td>
                <div class="date-inline" style="<?= $isOverdue ? 'color:#DC2626;font-weight:700;' : '' ?>">
                  <?= ui_icon('calendar', 'icon-xs') ?>
                  <span><?= e(format_indo_date($d['next_maintenance_at'], 'short')) ?></span>
                </div>
                <?php if ($isOverdue): ?>
                  <div style="font-size:11px;color:#DC2626;font-weight:700;margin-top:2px;">Melewati jadwal</div>
                <?php else: ?>
                  <div class="ticket-sub-role">Terakhir: <?= e(format_indo_date($d['last_maintained_at'], 'short')) ?></div>
                <?php endif; ?>
              </td>
              <td style="text-align:right;white-space:nowrap;">
                <button type="button" class="btn-outline" style="padding:5px 10px;font-size:12px;" onclick="openDeviceDetail(<?= (int)$idx ?>)">Detail</button>
                <?php if ($canManage): ?>
                  <button type="button" class="btn-navy" style="padding:5px 10px;font-size:12px;" onclick="openUpdateCond(<?= (int)$idx ?>)">Update</button>
                <?php else: ?>
                  <a href="<?= e(url('pages/buat_tiket.php?device_id=' . (int)$d['id'])) ?>" class="btn-orange" style="padding:5px 10px;font-size:12px;">Laporkan</a>
                <?php endif; ?>
              </td>
            </tr>
          <?php endforeach; ?>
        <?php endif; ?>
      </tbody>
    </table>
  </div>
</section>

<!-- Modal Detail Perangkat -->
<div class="modal-backdrop" id="deviceDetailModal">
  <div class="modal-card">
    <div class="modal-head">
      <div>
        <div id="ddCode" class="eyebrow-orange"></div>
        <h3 id="ddName" style="margin:0;font-size:18px;"></h3>
      </div>
      <button type="button" class="modal-close" onclick="closeModal('deviceDetailModal')">&times;</button>
    </div>
    <div id="ddBody" style="font-size:13.5px;line-height:1.7;color:#334155;"></div>
    <div class="form-actions-end">
      <button type="button" class="btn-outline" onclick="closeModal('deviceDetailModal')">Tutup</button>
      <?php if ($user['role'] === 'pegawai'): ?>
        <a id="ddReportLink" href="#" class="btn-orange">Ajukan Tiket Pemeliharaan</a>
      <?php endif; ?>
    </div>
  </div>
</div>

<?php if ($canManage): ?>
<!-- Modal Update Kondisi Perangkat -->
<div class="modal-backdrop" id="updateCondModal">
  <div class="modal-card">
    <div class="modal-head">
      <h3 id="ucTitle" style="margin:0;font-size:17px;">Perbarui Kondisi Perangkat</h3>
      <button type="button" class="modal-close" onclick="closeModal('updateCondModal')">&times;</button>
    </div>
    <form method="post" action="<?= e(url('pages/perangkat.php')) ?>">
      <?= csrf_field() ?>
      <input type="hidden" name="action" value="update_condition">
      <input type="hidden" name="device_id" id="ucDeviceId">

      <div class="form-group">
        <label class="form-label">Status Kondisi Terkini</label>
        <select name="condition_status" id="ucStatus" class="form-control">
          <option value="normal">Normal</option>
          <option value="perlu_pemeliharaan">Perlu Pemeliharaan</option>
          <option value="dalam_perbaikan">Dalam Perbaikan</option>
          <option value="rusak">Rusak</option>
        </select>
      </div>

      <div class="form-group">
        <label style="display:inline-flex;align-items:center;gap:8px;font-size:13px;font-weight:600;cursor:pointer;">
          <input type="checkbox" name="mark_maintained" value="1" style="accent-color:#16A34A;width:16px;height:16px;">
          <span>Catat pemeliharaan selesai hari ini (otomatis hitung ulang jadwal berikutnya)</span>
        </label>
      </div>

      <div class="form-group">
        <label class="form-label">Catatan Monitoring / Inspeksi</label>
        <textarea name="notes" id="ucNotes" rows="3" class="form-control"></textarea>
      </div>

      <div class="form-actions-end">
        <button type="button" class="btn-outline" onclick="closeModal('updateCondModal')">Batal</button>
        <button type="submit" class="btn-navy">Simpan Status</button>
      </div>
    </form>
  </div>
</div>
<?php endif; ?>

<?php if ($isAdmin): ?>
<!-- Modal Tambah Perangkat (Admin) -->
<div class="modal-backdrop" id="addDeviceModal">
  <div class="modal-card">
    <div class="modal-head">
      <h3 style="margin:0;font-size:17px;">Tambah Perangkat Sistem Informasi</h3>
      <button type="button" class="modal-close" onclick="closeModal('addDeviceModal')">&times;</button>
    </div>
    <form method="post" action="<?= e(url('pages/perangkat.php')) ?>">
      <?= csrf_field() ?>
      <input type="hidden" name="action" value="create">
      <div class="form-grid-2">
        <div class="form-group">
          <label class="form-label">Kode Aset</label>
          <input type="text" name="asset_code" class="form-control" placeholder="INV-D3-PC-010" required>
        </div>
        <div class="form-group">
          <label class="form-label">Nama Perangkat</label>
          <input type="text" name="name" class="form-control" placeholder="PC Loket 3 Kertapati" required>
        </div>
      </div>
      <div class="form-grid-2">
        <div class="form-group">
          <label class="form-label">Kategori</label>
          <select name="category_id" class="form-control" required>
            <?php foreach ($categories as $c): ?>
              <option value="<?= (int)$c['id'] ?>"><?= e($c['name']) ?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="form-group">
          <label class="form-label">Lokasi Stasiun</label>
          <select name="station_id" class="form-control" required>
            <?php foreach ($stations as $st): ?>
              <option value="<?= (int)$st['id'] ?>"><?= e($st['name']) ?></option>
            <?php endforeach; ?>
          </select>
        </div>
      </div>
      <div class="form-grid-2">
        <div class="form-group">
          <label class="form-label">Merek / Model</label>
          <input type="text" name="brand_model" class="form-control" placeholder="HP ProDesk 400 G7" required>
        </div>
        <div class="form-group">
          <label class="form-label">Serial Number</label>
          <input type="text" name="serial_number" class="form-control" placeholder="SN-XXXX">
        </div>
      </div>
      <div class="form-grid-2">
        <div class="form-group">
          <label class="form-label">IP Address (Opsional)</label>
          <input type="text" name="ip_address" class="form-control" placeholder="10.30.10.25">
        </div>
        <div class="form-group">
          <label class="form-label">Interval Pemeliharaan (Hari)</label>
          <input type="number" name="maintenance_interval_days" class="form-control" value="30" min="7" required>
        </div>
      </div>
      <div class="form-grid-2">
        <div class="form-group">
          <label class="form-label">Kondisi Awal</label>
          <select name="condition_status" class="form-control">
            <option value="normal">Normal</option>
            <option value="perlu_pemeliharaan">Perlu Pemeliharaan</option>
            <option value="dalam_perbaikan">Dalam Perbaikan</option>
            <option value="rusak">Rusak</option>
          </select>
        </div>
        <div class="form-group">
          <label class="form-label">Pemeliharaan Terakhir</label>
          <input type="date" name="last_maintained_at" class="form-control" value="<?= e(date('Y-m-d')) ?>">
        </div>
      </div>
      <div class="form-group">
        <label class="form-label">Catatan</label>
        <textarea name="notes" rows="2" class="form-control" placeholder="Keterangan lokasi detail atau spesifikasi perangkat..."></textarea>
      </div>
      <div class="form-actions-end">
        <button type="button" class="btn-outline" onclick="closeModal('addDeviceModal')">Batal</button>
        <button type="submit" class="btn-orange">Simpan Perangkat</button>
      </div>
    </form>
  </div>
</div>
<?php endif; ?>

<script>
  const DEVICES_DATA = <?= json_encode(array_map(function ($d) {
      return [
          'id' => (int)$d['id'],
          'asset_code' => $d['asset_code'],
          'name' => $d['name'],
          'category' => $d['category_name'],
          'station' => $d['station_name'] . ' (' . $d['station_code'] . ')',
          'brand_model' => $d['brand_model'],
          'serial_number' => $d['serial_number'] ?: '-',
          'ip_address' => $d['ip_address'] ?: '-',
          'condition_status' => $d['condition_status'],
          'condition_label' => device_condition_label($d['condition_status']),
          'interval' => (int)$d['maintenance_interval_days'] . ' hari',
          'last_maint' => format_indo_date($d['last_maintained_at'], 'full'),
          'next_maint' => format_indo_date($d['next_maintenance_at'], 'full'),
          'notes' => $d['notes'] ?: '-',
          'report_url' => url('pages/buat_tiket.php?device_id=' . (int)$d['id']),
      ];
  }, $devices), JSON_UNESCAPED_UNICODE) ?>;

  function openDeviceDetail(idx) {
    const d = DEVICES_DATA[idx];
    if (!d) return;
    document.getElementById('ddCode').textContent = d.asset_code + ' • ' + d.category;
    document.getElementById('ddName').textContent = d.name;
    document.getElementById('ddBody').innerHTML = `
      <div style="display:grid;grid-template-columns:1fr 1fr;gap:10px;background:#F8FAFC;border:1px solid #E2E8F0;border-radius:10px;padding:12px 14px;margin-bottom:12px;">
        <div><strong>Lokasi:</strong><br>${escapeHtml(d.station)}</div>
        <div><strong>Kondisi:</strong><br>${escapeHtml(d.condition_label)}</div>
        <div><strong>Model:</strong><br>${escapeHtml(d.brand_model)}</div>
        <div><strong>Serial Number:</strong><br>${escapeHtml(d.serial_number)}</div>
        <div><strong>IP Address:</strong><br>${escapeHtml(d.ip_address)}</div>
        <div><strong>Interval Rawat:</strong><br>${escapeHtml(d.interval)}</div>
        <div><strong>Terakhir Dirawat:</strong><br>${escapeHtml(d.last_maint)}</div>
        <div><strong>Jadwal Berikutnya:</strong><br>${escapeHtml(d.next_maint)}</div>
      </div>
      <div><strong>Catatan Monitoring:</strong><br>${escapeHtml(d.notes)}</div>
    `;
    const rLink = document.getElementById('ddReportLink');
    if (rLink) rLink.href = d.report_url;
    openModal('deviceDetailModal');
  }

  function openUpdateCond(idx) {
    const d = DEVICES_DATA[idx];
    if (!d) return;
    document.getElementById('ucTitle').textContent = 'Update: ' + d.asset_code + ' — ' + d.name;
    document.getElementById('ucDeviceId').value = d.id;
    document.getElementById('ucStatus').value = d.condition_status;
    document.getElementById('ucNotes').value = d.notes === '-' ? '' : d.notes;
    openModal('updateCondModal');
  }
</script>

<?php render_layout_end();
