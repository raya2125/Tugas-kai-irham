<?php
require_once dirname(__DIR__) . '/includes/layout.php';

$user = require_role(['pegawai', 'admin']);
$pdo = db();

$stations = $pdo->query('SELECT * FROM stations WHERE is_active = 1 ORDER BY id ASC')->fetchAll();
$categories = $pdo->query('SELECT * FROM categories ORDER BY sort_order ASC')->fetchAll();
$devices = $pdo->query('SELECT d.id, d.asset_code, d.name, d.station_id, d.category_id, s.name AS station_name FROM devices d JOIN stations s ON s.id = d.station_id ORDER BY d.asset_code ASC')->fetchAll();

$selectedCatSlug = trim((string)($_GET['kategori'] ?? ''));
$selectedCatId = '';
$selectedStationId = '';
$selectedDeviceId = (int)($_GET['device_id'] ?? 0);

if ($selectedDeviceId > 0) {
    foreach ($devices as $dev) {
        if ((int)$dev['id'] === $selectedDeviceId) {
            $selectedStationId = (string)$dev['station_id'];
            $selectedCatId = (string)$dev['category_id'];
            break;
        }
    }
}

foreach ($categories as $c) {
    if ($c['slug'] === $selectedCatSlug && $selectedCatId === '') {
        $selectedCatId = (string)$c['id'];
        break;
    }
}

$errors = [];
$old = [
    'station_id' => $_POST['station_id'] ?? $selectedStationId,
    'category_id' => $_POST['category_id'] ?? $selectedCatId,
    'device_id' => $_POST['device_id'] ?? ($selectedDeviceId > 0 ? (string)$selectedDeviceId : ''),
    'priority' => $_POST['priority'] ?? 'sedang',
    'title' => $_POST['title'] ?? '',
    'description' => $_POST['description'] ?? '',
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf()) {
        $errors[] = 'Token keamanan tidak valid. Silakan muat ulang halaman.';
    } else {
        $stationId = (int)($_POST['station_id'] ?? 0);
        $categoryId = (int)($_POST['category_id'] ?? 0);
        $deviceId = !empty($_POST['device_id']) ? (int)$_POST['device_id'] : null;
        $priority = in_array($_POST['priority'] ?? '', ['rendah', 'sedang', 'tinggi'], true) ? $_POST['priority'] : 'sedang';
        $title = trim((string)($_POST['title'] ?? ''));
        $description = trim((string)($_POST['description'] ?? ''));

        if ($stationId <= 0) {
            $errors[] = 'Silakan pilih stasiun lokasi kendala terjadi.';
        }
        if ($categoryId <= 0) {
            $errors[] = 'Silakan pilih kategori kendala TI.';
        }
        if ($title === '') {
            $errors[] = 'Judul kendala wajib diisi.';
        }
        if ($description === '') {
            $errors[] = 'Deskripsi kendala wajib diisi secara lengkap.';
        }

        if (empty($errors)) {
            try {
                $uploaded = handle_uploaded_files($_FILES['attachments'] ?? [], UPLOAD_TICKET_DIR, TICKET_MAX_FILES, TICKET_MAX_FILE_SIZE);

                $pdo->beginTransaction();
                $ticketNo = generate_ticket_number($pdo);

                // Tentukan teknisi utama default (Teknisi SIGAP id=2 atau teknisi aktif pertama)
                $techStmt = $pdo->query("SELECT id FROM users WHERE role = 'teknisi' AND is_active = 1 ORDER BY id ASC LIMIT 1");
                $defaultTechId = $techStmt->fetchColumn() ?: null;

                $ins = $pdo->prepare('
                    INSERT INTO tickets (ticket_number, user_id, technician_id, station_id, category_id, device_id, title, description, priority, status)
                    VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
                ');
                $ins->execute([
                    $ticketNo,
                    $user['id'],
                    $defaultTechId,
                    $stationId,
                    $categoryId,
                    $deviceId,
                    $title,
                    $description,
                    $priority,
                    'menunggu',
                ]);
                $ticketId = (int)$pdo->lastInsertId();

                if (!empty($uploaded)) {
                    $attIns = $pdo->prepare('
                        INSERT INTO ticket_attachments (ticket_id, original_name, stored_name, mime_type, file_size, uploaded_by)
                        VALUES (?, ?, ?, ?, ?, ?)
                    ');
                    foreach ($uploaded as $f) {
                        $attIns->execute([
                            $ticketId,
                            $f['original_name'],
                            $f['stored_name'],
                            $f['mime_type'],
                            $f['file_size'],
                            $user['id'],
                        ]);
                    }
                }

                $logIns = $pdo->prepare('INSERT INTO ticket_logs (ticket_id, actor_id, action_type, description) VALUES (?, ?, ?, ?)');
                $logIns->execute([$ticketId, $user['id'], 'created', 'Tiket laporan #' . $ticketNo . ' dibuat oleh ' . $user['name'] . '.']);

                if ($defaultTechId) {
                    add_notification(
                        $pdo,
                        (int)$defaultTechId,
                        'Tiket Baru #' . $ticketNo,
                        $user['name'] . ' melaporkan kendala: ' . $title,
                        'pages/tiket_detail.php?id=' . $ticketId
                    );
                }

                // Notifikasi ke Admin
                $admins = $pdo->query("SELECT id FROM users WHERE role = 'admin' AND is_active = 1")->fetchAll(PDO::FETCH_COLUMN);
                foreach ($admins as $admId) {
                    add_notification(
                        $pdo,
                        (int)$admId,
                        'Laporan Baru #' . $ticketNo,
                        $user['name'] . ' membuat tiket baru: ' . $title,
                        'pages/tiket_detail.php?id=' . $ticketId
                    );
                }

                $pdo->commit();
                set_flash('success', "Tiket #{$ticketNo} berhasil dikirim dan masuk ke antrean penanganan Tim IT.");
                redirect('pages/tiket_detail.php?id=' . $ticketId);
            } catch (Throwable $ex) {
                if ($pdo->inTransaction()) {
                    $pdo->rollBack();
                }
                $errors[] = $ex->getMessage();
            }
        }
    }
}

render_layout_start('Buat Tiket Pemeliharaan', 'buat_tiket');
render_hero_banner(
    'Buat Tiket Pemeliharaan',
    'Ajukan pemeliharaan atau perbaikan perangkat sistem informasi pada PT KAI Divre III Palembang.'
);
?>

<section class="card">
  <!-- 3-Step Indicator (Sesuai Page 2 PDF) -->
  <div class="stepper-row">
    <div class="step-node active" id="stepNode1">
      <span class="step-circle">01</span>
      <div>
        <div class="step-title">Lokasi</div>
        <div class="step-sub">Tentukan stasiun</div>
      </div>
    </div>
    <div class="step-line"></div>
    <div class="step-node" id="stepNode2">
      <span class="step-circle">02</span>
      <div>
        <div class="step-title">Kendala</div>
        <div class="step-sub">Jelaskan masalah</div>
      </div>
    </div>
    <div class="step-line"></div>
    <div class="step-node" id="stepNode3">
      <span class="step-circle">03</span>
      <div>
        <div class="step-title">Lampiran</div>
        <div class="step-sub">Bukti pendukung</div>
      </div>
    </div>
  </div>

  <?php if (!empty($errors)): ?>
    <div class="alert-banner alert-error" style="margin-bottom:20px;">
      <div>
        <?php foreach ($errors as $err): ?>
          <div>&bull; <?= e($err) ?></div>
        <?php endforeach; ?>
      </div>
    </div>
  <?php endif; ?>

  <form method="post" action="<?= e(url('pages/buat_tiket.php')) ?>" enctype="multipart/form-data">
    <?= csrf_field() ?>

    <!-- Lokasi Kendala -->
    <div class="form-section-heading">
      <span class="red-bar-accent"></span>
      <span>Lokasi Kendala</span>
    </div>

    <div class="form-group">
      <label class="form-label" for="stationSelect">Stasiun</label>
      <select name="station_id" id="stationSelect" class="form-control" required>
        <option value="">-- Pilih Stasiun --</option>
        <?php foreach ($stations as $st): ?>
          <option value="<?= (int)$st['id'] ?>" <?= (string)$old['station_id'] === (string)$st['id'] ? 'selected' : '' ?>>
            <?= e($st['name']) ?> (<?= e($st['code']) ?>) &mdash; <?= e($st['daop_divre']) ?>
          </option>
        <?php endforeach; ?>
      </select>
      <div class="form-help">Pilih stasiun tempat kendala terjadi.</div>
    </div>

    <div class="form-group">
      <label class="form-label" for="deviceSelect">Perangkat Sistem Informasi Terkait (Opsional)</label>
      <select name="device_id" id="deviceSelect" class="form-control">
        <option value="">-- Tidak memilih perangkat spesifik / Umum --</option>
        <?php foreach ($devices as $dv): ?>
          <option value="<?= (int)$dv['id'] ?>" <?= (string)$old['device_id'] === (string)$dv['id'] ? 'selected' : '' ?>>
            <?= e($dv['asset_code']) ?> &mdash; <?= e($dv['name']) ?> (<?= e($dv['station_name']) ?>)
          </option>
        <?php endforeach; ?>
      </select>
      <div class="form-help">Pilih perangkat dari inventaris PT KAI Divre III Palembang jika laporan terkait unit tertentu.</div>
    </div>

    <!-- Informasi Kendala -->
    <div class="form-section-heading">
      <span class="red-bar-accent"></span>
      <span>Informasi Kendala</span>
    </div>

    <div class="form-group">
      <label class="form-label" for="ticketTitleInput">Judul Kendala</label>
      <input type="text" id="ticketTitleInput" name="title" class="form-control" value="<?= e($old['title']) ?>" placeholder="Contoh: Printer loket tidak dapat mencetak tiket" required>
    </div>

    <div class="form-grid-2">
      <div class="form-group">
        <label class="form-label" for="categorySelect">Kategori</label>
        <select name="category_id" id="categorySelect" class="form-control" required>
          <option value="">-- Pilih Kategori --</option>
          <?php foreach ($categories as $cat): ?>
            <option value="<?= (int)$cat['id'] ?>" <?= (string)$old['category_id'] === (string)$cat['id'] ? 'selected' : '' ?>>
              <?= e($cat['name']) ?>
            </option>
          <?php endforeach; ?>
        </select>
      </div>

      <div class="form-group">
        <label class="form-label" for="prioritySelect">Prioritas</label>
        <select name="priority" id="prioritySelect" class="form-control" required>
          <option value="rendah" <?= $old['priority'] === 'rendah' ? 'selected' : '' ?>>Rendah (Tidak menghambat operasional utama)</option>
          <option value="sedang" <?= $old['priority'] === 'sedang' ? 'selected' : '' ?>>Sedang (Mengganggu sebagian pekerjaan)</option>
          <option value="tinggi" <?= $old['priority'] === 'tinggi' ? 'selected' : '' ?>>Tinggi (Menghentikan layanan / darurat)</option>
        </select>
      </div>
    </div>

    <div class="form-group">
      <label class="form-label" for="ticketDescInput">Deskripsi Kendala</label>
      <textarea id="ticketDescInput" name="description" rows="5" class="form-control" placeholder="Jelaskan masalah secara lengkap..." required><?= e($old['description']) ?></textarea>
      <div class="form-help">Jelaskan kondisi kendala agar teknisi dapat memahami masalah sebelum melakukan penanganan.</div>
    </div>

    <!-- Lampiran Pendukung (Sesuai Page 21 PDF) -->
    <div class="form-section-heading">
      <span class="red-bar-accent"></span>
      <span>Lampiran Pendukung</span>
    </div>

    <div class="dropzone-box" id="ticketDropzone">
      <div class="dropzone-icon-box"><?= ui_icon('upload', 'icon-md') ?></div>
      <p class="dropzone-title">Seret &amp; lepaskan file di sini</p>
      <p class="dropzone-sub">atau pilih file dari perangkat Anda</p>

      <input type="file" id="ticketFileInput" name="attachments[]" multiple accept=".jpg,.jpeg,.png,.pdf,.doc,.docx,.xls,.xlsx,.txt,.zip" style="display:none;">
      <button type="button" class="btn-orange" id="pickFileBtn">+ Pilih File</button>

      <div class="dropzone-limit">Maksimal 5 file &bull; 50 MB/file</div>
      <div class="file-preview-list" id="ticketFilePreview"></div>
    </div>

    <div class="form-actions-end">
      <a href="<?= e(url('pages/dashboard.php')) ?>" class="btn-outline">Batal</a>
      <button type="submit" class="btn-orange">Kirim Laporan</button>
    </div>
  </form>
</section>

<?php render_layout_end();
