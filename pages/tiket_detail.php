<?php
require_once dirname(__DIR__) . '/includes/layout.php';

$user = require_login();
$pdo = db();

$ticketId = (int)($_GET['id'] ?? 0);

$stmt = $pdo->prepare('
    SELECT t.*, c.name AS category_name, c.icon_key AS category_icon,
           s.name AS station_name, s.code AS station_code, s.daop_divre,
           u.name AS reporter_name, u.nip AS reporter_nip, u.unit_kerja AS reporter_unit, u.avatar_initial AS reporter_initial,
           tech.name AS tech_name, tech.jabatan AS tech_jabatan, tech.avatar_initial AS tech_initial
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
    set_flash('error', 'Tiket tidak ditemukan.');
    redirect('pages/dashboard.php');
}

// Cek otorisasi
$isAllowed = ($user['role'] === 'admin')
    || ((int)$ticket['user_id'] === (int)$user['id'])
    || ((int)$ticket['technician_id'] === (int)$user['id']);

if (!$isAllowed && $user['role'] === 'teknisi') {
    $chk = $pdo->prepare('SELECT id FROM ticket_technicians WHERE ticket_id = ? AND technician_id = ? LIMIT 1');
    $chk->execute([$ticketId, $user['id']]);
    $isAllowed = (bool)$chk->fetch();
}

if (!$isAllowed) {
    set_flash('error', 'Anda tidak memiliki akses untuk melihat tiket ini.');
    redirect('pages/dashboard.php');
}

// Handle POST Actions: send_message | update_status
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf()) {
        set_flash('error', 'Token keamanan tidak valid.');
        redirect('pages/tiket_detail.php?id=' . $ticketId);
    }

    $action = $_POST['action'] ?? '';

    if ($action === 'send_message') {
        $msgText = trim((string)($_POST['message'] ?? ''));
        $hasFiles = !empty($_FILES['msg_files']['name'][0]);
        if ($msgText === '' && !$hasFiles) {
            set_flash('error', 'Tulis pesan atau lampirkan file terlebih dahulu.');
            redirect('pages/tiket_detail.php?id=' . $ticketId);
        }

        try {
            $uploaded = handle_uploaded_files(
                $_FILES['msg_files'] ?? [],
                UPLOAD_MESSAGE_DIR,
                MSG_MAX_FILES,
                MSG_MAX_FILE_SIZE,
                ['jpg', 'jpeg', 'png', 'pdf']
            );

            $insMsg = $pdo->prepare('INSERT INTO ticket_messages (ticket_id, sender_id, message) VALUES (?, ?, ?)');
            $insMsg->execute([$ticketId, $user['id'], $msgText !== '' ? $msgText : '(Lampiran berkas)']);
            $msgId = (int)$pdo->lastInsertId();

            if (!empty($uploaded)) {
                $insAtt = $pdo->prepare('INSERT INTO ticket_message_attachments (message_id, original_name, stored_name, mime_type, file_size) VALUES (?, ?, ?, ?, ?)');
                foreach ($uploaded as $f) {
                    $insAtt->execute([$msgId, $f['original_name'], $f['stored_name'], $f['mime_type'], $f['file_size']]);
                }
            }

            // Notifikasi ke pihak terkait
            $targetUid = ((int)$user['id'] === (int)$ticket['user_id'])
                ? (int)($ticket['technician_id'] ?? 0)
                : (int)$ticket['user_id'];
            if ($targetUid > 0 && $targetUid !== (int)$user['id']) {
                add_notification(
                    $pdo,
                    $targetUid,
                    'Pesan Baru di Tiket #' . $ticket['ticket_number'],
                    $user['name'] . ': ' . truncate_text($msgText ?: 'Mengirim lampiran', 80),
                    'pages/tiket_detail.php?id=' . $ticketId
                );
            }

            set_flash('success', 'Pesan berhasil dikirim.');
        } catch (Throwable $ex) {
            set_flash('error', $ex->getMessage());
        }
        redirect('pages/tiket_detail.php?id=' . $ticketId);
    }

    if ($action === 'update_status' && in_array($user['role'], ['teknisi', 'admin'], true)) {
        $newStatus = in_array($_POST['status'] ?? '', ['menunggu', 'diproses', 'selesai'], true) ? $_POST['status'] : $ticket['status'];
        $newPriority = ($user['role'] === 'admin' && in_array($_POST['priority'] ?? '', ['rendah', 'sedang', 'tinggi'], true))
            ? $_POST['priority']
            : $ticket['priority'];
        $newTechId = ($user['role'] === 'admin' && !empty($_POST['technician_id']))
            ? (int)$_POST['technician_id']
            : $ticket['technician_id'];
        $resNote = trim((string)($_POST['resolution_note'] ?? $ticket['resolution_note']));

        $resolvedAt = $newStatus === 'selesai' ? ($ticket['resolved_at'] ?: date('Y-m-d H:i:s')) : null;

        $upd = $pdo->prepare('
            UPDATE tickets
            SET status = ?, priority = ?, technician_id = ?, resolution_note = ?, resolved_at = ?
            WHERE id = ?
        ');
        $upd->execute([$newStatus, $newPriority, $newTechId, $resNote !== '' ? $resNote : null, $resolvedAt, $ticketId]);

        $desc = 'Status tiket diperbarui menjadi ' . status_display_label($newStatus, 'admin', false) . ' oleh ' . $user['name'] . '.';
        if ($newStatus === 'selesai' && $resNote !== '') {
            $desc .= ' Catatan: ' . truncate_text($resNote, 100);
        }
        $log = $pdo->prepare('INSERT INTO ticket_logs (ticket_id, actor_id, action_type, description) VALUES (?, ?, ?, ?)');
        $log->execute([$ticketId, $user['id'], 'status_changed', $desc]);

        if ((int)$ticket['user_id'] !== (int)$user['id']) {
            add_notification(
                $pdo,
                (int)$ticket['user_id'],
                'Pembaruan Tiket #' . $ticket['ticket_number'],
                'Status tiket Anda kini: ' . status_display_label($newStatus, 'pegawai', true),
                'pages/tiket_detail.php?id=' . $ticketId
            );
        }

        set_flash('success', 'Status penanganan tiket berhasil diperbarui.');
        redirect('pages/tiket_detail.php?id=' . $ticketId);
    }
}

// Ambil lampiran tiket
$attStmt = $pdo->prepare('SELECT * FROM ticket_attachments WHERE ticket_id = ? ORDER BY id ASC');
$attStmt->execute([$ticketId]);
$attachments = $attStmt->fetchAll();

// Ambil teknisi pendamping
$collabStmt = $pdo->prepare('
    SELECT u.name, tt.added_at
    FROM ticket_technicians tt
    JOIN users u ON u.id = tt.technician_id
    WHERE tt.ticket_id = ?
    ORDER BY tt.added_at ASC
');
$collabStmt->execute([$ticketId]);
$collaborators = $collabStmt->fetchAll();

// Ambil daftar pesan percakapan
$msgStmt = $pdo->prepare('
    SELECT m.*, u.name AS sender_name, u.role AS sender_role
    FROM ticket_messages m
    JOIN users u ON u.id = m.sender_id
    WHERE m.ticket_id = ?
    ORDER BY m.created_at ASC, m.id ASC
');
$msgStmt->execute([$ticketId]);
$messages = $msgStmt->fetchAll();

$msgAttMap = [];
if (!empty($messages)) {
    $msgIds = array_column($messages, 'id');
    $inPlaceholders = implode(',', array_fill(0, count($msgIds), '?'));
    $maStmt = $pdo->prepare("SELECT * FROM ticket_message_attachments WHERE message_id IN ({$inPlaceholders})");
    $maStmt->execute($msgIds);
    foreach ($maStmt->fetchAll() as $ma) {
        $msgAttMap[(int)$ma['message_id']][] = $ma;
    }
}

// Ambil timeline riwayat penanganan
$logStmt = $pdo->prepare('
    SELECT l.*, u.name AS actor_name
    FROM ticket_logs l
    JOIN users u ON u.id = l.actor_id
    WHERE l.ticket_id = ?
    ORDER BY l.created_at DESC, l.id DESC
');
$logStmt->execute([$ticketId]);
$logs = $logStmt->fetchAll();

// Daftar teknisi untuk Admin assign
$allTechs = $user['role'] === 'admin'
    ? $pdo->query("SELECT id, name, unit_kerja FROM users WHERE role = 'teknisi' AND is_active = 1 ORDER BY name ASC")->fetchAll()
    : [];

// Counterpart untuk header Percakapan Tiket (Page 22)
if ($user['role'] === 'pegawai') {
    $cpInitial = $ticket['tech_initial'] ?: 'T';
    $cpName = $ticket['tech_name'] ?: 'Teknisi SIGAP';
    $cpRole = $ticket['tech_jabatan'] ?: 'Teknisi';
} else {
    $cpInitial = $ticket['reporter_initial'] ?: 'P';
    $cpName = $ticket['reporter_name'];
    $cpRole = 'Pegawai &bull; ' . $ticket['station_name'];
}

$activeNav = $user['role'] === 'admin' ? 'tickets' : 'tickets';
render_layout_start('Detail Tiket #' . $ticket['ticket_number'], $activeNav);
render_hero_banner(
    'Tiket #' . $ticket['ticket_number'],
    $ticket['title'] . ' — ' . $ticket['category_name'] . ' (' . $ticket['station_name'] . ')'
);
?>

<div style="margin-bottom:16px;display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:10px;">
  <a href="<?= e(url($user['role'] === 'admin' ? 'pages/semua_tiket.php' : ($user['role'] === 'teknisi' ? 'pages/daftar_tiket.php' : 'pages/tiket_saya.php'))) ?>" class="btn-outline" style="padding:7px 14px;font-size:12.5px;">
    &larr; Kembali ke Daftar Tiket
  </a>
  <div style="display:flex;gap:8px;">
    <a href="<?= e(url('actions/export_ticket.php?id=' . $ticketId . '&format=pdf')) ?>" target="_blank" class="btn-outline" style="padding:7px 13px;font-size:12.5px;">
      <?= ui_icon('pdf', 'icon-xs') ?> <span>Cetak PDF</span>
    </a>
    <a href="<?= e(url('actions/export_ticket.php?id=' . $ticketId . '&format=excel')) ?>" class="btn-outline" style="padding:7px 13px;font-size:12.5px;">
      <?= ui_icon('excel', 'icon-xs') ?> <span>Export Excel</span>
    </a>
  </div>
</div>

<div class="ticket-detail-grid">
  <!-- Kolom Kiri: Info Tiket & Percakapan Tiket (Page 22) -->
  <div>
    <!-- Informasi Tiket -->
    <section class="card">
      <div class="card-head">
        <div>
          <div style="display:flex;align-items:center;gap:10px;flex-wrap:wrap;margin-bottom:6px;">
            <span class="ticket-num-bold" style="font-size:14px;">#<?= e($ticket['ticket_number']) ?></span>
            <span class="status-dot-label <?= e(status_css_class($ticket['status'])) ?>">
              <span class="dot"></span>
              <span><?= e(status_display_label($ticket['status'], $user['role'], true)) ?></span>
            </span>
            <span class="pill-badge <?= $ticket['priority'] === 'tinggi' ? 'pill-red' : ($ticket['priority'] === 'sedang' ? 'pill-orange' : 'pill-green') ?>">
              Prioritas <?= e(priority_label($ticket['priority'])) ?>
            </span>
          </div>
          <h2 class="card-title" style="font-size:18px;"><?= e($ticket['title']) ?></h2>
        </div>
      </div>

      <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(170px,1fr));gap:14px;background:#F8FAFC;border:1px solid #EEF2F7;border-radius:12px;padding:14px 16px;margin-bottom:18px;font-size:13px;">
        <div>
          <div class="history-col-label">PELAPOR</div>
          <div class="history-col-val"><?= e($ticket['reporter_name']) ?></div>
        </div>
        <div>
          <div class="history-col-label">STASIUN</div>
          <div class="history-col-val"><?= e($ticket['station_name']) ?> (<?= e($ticket['station_code']) ?>)</div>
        </div>
        <div>
          <div class="history-col-label">KATEGORI</div>
          <div class="history-col-val"><?= e($ticket['category_name']) ?></div>
        </div>
        <div>
          <div class="history-col-label">TEKNISI UTAMA</div>
          <div class="history-col-val"><?= e($ticket['tech_name'] ?: 'Belum Ditugaskan') ?></div>
        </div>
        <div>
          <div class="history-col-label">DIBUAT PADA</div>
          <div class="history-col-val"><?= e(format_indo_date($ticket['created_at'], 'short_time')) ?> WIB</div>
        </div>
      </div>

      <div style="margin-bottom:16px;">
        <div class="form-label">Deskripsi Kendala</div>
        <div style="font-size:13.8px;line-height:1.65;color:#1E293B;background:#FFFFFF;">
          <?= nl2br(e($ticket['description'])) ?>
        </div>
      </div>

      <?php if (!empty($ticket['resolution_note'])): ?>
        <div style="background:#ECFDF5;border:1px solid #A7F3D0;border-radius:10px;padding:12px 14px;margin-bottom:16px;">
          <div style="font-size:12px;font-weight:800;color:#065F46;margin-bottom:4px;">CATATAN PENYELESAIAN</div>
          <div style="font-size:13px;color:#065F46;line-height:1.55;"><?= nl2br(e($ticket['resolution_note'])) ?></div>
        </div>
      <?php endif; ?>

      <?php if (!empty($attachments)): ?>
        <div>
          <div class="form-label">Lampiran Pendukung (<?= count($attachments) ?>)</div>
          <div style="display:flex;flex-wrap:wrap;gap:8px;">
            <?php foreach ($attachments as $att): ?>
              <a href="<?= e(url('uploads/tickets/' . rawurlencode($att['stored_name']))) ?>" target="_blank" class="chat-att-link">
                <?= ui_icon('paperclip', 'icon-xs') ?>
                <span><?= e($att['original_name']) ?> (<?= e(format_bytes((int)$att['file_size'])) ?>)</span>
              </a>
            <?php endforeach; ?>
          </div>
        </div>
      <?php endif; ?>
    </section>

    <!-- PERCAKAPAN TIKET (Sesuai Page 22 PDF) -->
    <section class="chat-card">
      <div class="chat-header">
        <div class="chat-counterpart">
          <span class="avatar-circle"><?= e($cpInitial) ?></span>
          <div>
            <div class="chat-eyebrow">PERCAKAPAN TIKET</div>
            <div class="chat-person-name"><?= e($cpName) ?></div>
            <div class="chat-person-role"><?= $cpRole ?></div>
          </div>
        </div>
        <div class="chat-header-right">
          <div class="chat-eyebrow">KOMUNIKASI</div>
          <div style="font-size:13px;font-weight:700;color:#0F172A;">Riwayat penanganan</div>
        </div>
      </div>

      <div class="chat-messages-box" id="chatMessagesBox">
        <?php if (empty($messages)): ?>
          <div style="margin:auto;text-align:center;color:#94A3B8;font-size:13px;">
            Belum ada pesan percakapan pada tiket ini. Mulai komunikasi di bawah.
          </div>
        <?php else: ?>
          <?php foreach ($messages as $m):
              $isMine = ((int)$m['sender_id'] === (int)$user['id']);
              $atts = $msgAttMap[(int)$m['id']] ?? [];
          ?>
            <div class="chat-msg-row <?= $isMine ? 'mine' : 'theirs' ?>">
              <div class="chat-sender-label"><?= e($m['sender_name']) ?></div>
              <div class="chat-bubble">
                <span><?= nl2br(e($m['message'])) ?></span>
                <span class="chat-time"><?= e(format_indo_date($m['created_at'], 'time')) ?></span>
              </div>
              <?php if (!empty($atts)): ?>
                <div class="chat-attachments">
                  <?php foreach ($atts as $ma): ?>
                    <a href="<?= e(url('uploads/messages/' . rawurlencode($ma['stored_name']))) ?>" target="_blank" class="chat-att-link">
                      <?= ui_icon('paperclip', 'icon-xs') ?>
                      <span><?= e($ma['original_name']) ?></span>
                    </a>
                  <?php endforeach; ?>
                </div>
              <?php endif; ?>
            </div>
          <?php endforeach; ?>
        <?php endif; ?>
      </div>

      <form method="post" action="<?= e(url('pages/tiket_detail.php?id=' . $ticketId)) ?>" enctype="multipart/form-data">
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="send_message">
        <input type="file" id="chatFileInput" name="msg_files[]" multiple accept=".jpg,.jpeg,.png,.pdf" style="display:none;">

        <div class="chat-compose-row">
          <button type="button" class="chat-attach-btn" title="Lampirkan file" onclick="document.getElementById('chatFileInput').click()">
            <?= ui_icon('paperclip', 'icon-md') ?>
          </button>
          <input type="text" name="message" class="chat-input-pill" placeholder="Tulis pesan mengenai tiket ini..." autocomplete="off">
          <button type="submit" class="chat-send-circle" aria-label="Kirim Pesan">
            <?= ui_icon('send', 'icon-sm') ?>
          </button>
        </div>
        <div id="chatFileInfo" style="font-size:12px;color:#1D63DC;font-weight:600;margin-top:6px;"></div>
        <div class="chat-help-note">JPG, JPEG, PNG, PDF &bull; Maksimal 5 MB per file &bull; Maksimal 5 file</div>
      </form>
    </section>
  </div>

  <!-- Kolom Kanan: Penanganan & Riwayat Penanganan -->
  <div>
    <?php if (in_array($user['role'], ['teknisi', 'admin'], true)): ?>
      <section class="card">
        <h3 class="card-title" style="margin-bottom:14px;">Pembaruan Penanganan</h3>
        <form method="post" action="<?= e(url('pages/tiket_detail.php?id=' . $ticketId)) ?>">
          <?= csrf_field() ?>
          <input type="hidden" name="action" value="update_status">

          <div class="form-group">
            <label class="form-label">Status Tiket</label>
            <select name="status" class="form-control">
              <option value="menunggu" <?= $ticket['status'] === 'menunggu' ? 'selected' : '' ?>>Menunggu / Terbuka</option>
              <option value="diproses" <?= $ticket['status'] === 'diproses' ? 'selected' : '' ?>>Diproses</option>
              <option value="selesai" <?= $ticket['status'] === 'selesai' ? 'selected' : '' ?>>Selesai</option>
            </select>
          </div>

          <?php if ($user['role'] === 'admin'): ?>
            <div class="form-group">
              <label class="form-label">Prioritas</label>
              <select name="priority" class="form-control">
                <option value="rendah" <?= $ticket['priority'] === 'rendah' ? 'selected' : '' ?>>Rendah</option>
                <option value="sedang" <?= $ticket['priority'] === 'sedang' ? 'selected' : '' ?>>Sedang</option>
                <option value="tinggi" <?= $ticket['priority'] === 'tinggi' ? 'selected' : '' ?>>Tinggi</option>
              </select>
            </div>

            <div class="form-group">
              <label class="form-label">Teknisi Utama</label>
              <select name="technician_id" class="form-control">
                <?php foreach ($allTechs as $tItem): ?>
                  <option value="<?= (int)$tItem['id'] ?>" <?= (int)$ticket['technician_id'] === (int)$tItem['id'] ? 'selected' : '' ?>>
                    <?= e($tItem['name']) ?> (<?= e($tItem['unit_kerja']) ?>)
                  </option>
                <?php endforeach; ?>
              </select>
            </div>
          <?php endif; ?>

          <div class="form-group">
            <label class="form-label">Catatan Penyelesaian</label>
            <textarea name="resolution_note" rows="3" class="form-control" placeholder="Tuliskan tindakan perbaikan atau hasil verifikasi..."><?= e($ticket['resolution_note'] ?? '') ?></textarea>
          </div>

          <button type="submit" class="btn-navy btn-block">Simpan Status Penanganan</button>
        </form>
      </section>
    <?php endif; ?>

    <?php if (!empty($collaborators)): ?>
      <section class="card">
        <h3 class="card-title" style="margin-bottom:10px;">Teknisi Pendamping (Import)</h3>
        <div class="timeline-list">
          <?php foreach ($collaborators as $col): ?>
            <div class="timeline-item">
              <span class="timeline-dot" style="background:#F15A22;"></span>
              <div>
                <div style="font-weight:700;"><?= e($col['name']) ?></div>
                <div class="timeline-time">Bergabung <?= e(format_indo_date($col['added_at'], 'short_time')) ?></div>
              </div>
            </div>
          <?php endforeach; ?>
        </div>
      </section>
    <?php endif; ?>

    <section class="card">
      <h3 class="card-title" style="margin-bottom:14px;">Riwayat Penanganan</h3>
      <div class="timeline-list">
        <?php foreach ($logs as $lg): ?>
          <div class="timeline-item">
            <span class="timeline-dot"></span>
            <div>
              <div style="font-weight:600;color:#0F172A;"><?= e($lg['description']) ?></div>
              <div class="timeline-time"><?= e($lg['actor_name']) ?> &bull; <?= e(format_indo_date($lg['created_at'], 'short_time')) ?> WIB</div>
            </div>
          </div>
        <?php endforeach; ?>
      </div>
    </section>
  </div>
</div>

<?php render_layout_end();
