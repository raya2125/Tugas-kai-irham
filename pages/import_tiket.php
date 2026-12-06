<?php
require_once dirname(__DIR__) . '/includes/layout.php';

$user = require_role(['teknisi']);
$pdo = db();

$ticketNumber = trim((string)($_POST['ticket_number'] ?? ''));

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf()) {
        set_flash('error', 'Token keamanan tidak valid.');
        redirect('pages/import_tiket.php');
    }

    $cleanNo = ltrim($ticketNumber, '#');
    if ($cleanNo === '') {
        set_flash('error', 'Silakan masukkan nomor tiket yang ingin di-import.');
        redirect('pages/import_tiket.php');
    }

    $stmt = $pdo->prepare('SELECT * FROM tickets WHERE ticket_number = ? LIMIT 1');
    $stmt->execute([$cleanNo]);
    $ticket = $stmt->fetch();

    if (!$ticket) {
        set_flash('error', "Nomor tiket '{$cleanNo}' tidak ditemukan di dalam sistem.");
        redirect('pages/import_tiket.php');
    }

    if ((int)$ticket['technician_id'] === (int)$user['id']) {
        set_flash('info', "Tiket #{$ticket['ticket_number']} sudah menjadi tanggung jawab Anda sebagai teknisi utama.");
        redirect('pages/tiket_detail.php?id=' . (int)$ticket['id']);
    }

    $chk = $pdo->prepare('SELECT id FROM ticket_technicians WHERE ticket_id = ? AND technician_id = ? LIMIT 1');
    $chk->execute([$ticket['id'], $user['id']]);
    if ($chk->fetch()) {
        set_flash('info', "Anda sudah terdaftar sebagai teknisi pendamping pada tiket #{$ticket['ticket_number']}.");
        redirect('pages/tiket_detail.php?id=' . (int)$ticket['id']);
    }

    $ins = $pdo->prepare('INSERT INTO ticket_technicians (ticket_id, technician_id, assignment_role) VALUES (?, ?, ?)');
    $ins->execute([$ticket['id'], $user['id'], 'pendamping']);

    $log = $pdo->prepare('INSERT INTO ticket_logs (ticket_id, actor_id, action_type, description) VALUES (?, ?, ?, ?)');
    $log->execute([
        $ticket['id'],
        $user['id'],
        'imported',
        $user['name'] . ' menambahkan diri sebagai teknisi pendamping melalui Import Tiket.',
    ]);

    if (!empty($ticket['technician_id'])) {
        add_notification(
            $pdo,
            (int)$ticket['technician_id'],
            'Teknisi Pendamping Bergabung',
            $user['name'] . ' ikut menangani tiket #' . $ticket['ticket_number'] . '.',
            'pages/tiket_detail.php?id=' . (int)$ticket['id']
        );
    }

    set_flash('success', "Tiket #{$ticket['ticket_number']} berhasil ditambahkan ke daftar penanganan Anda tanpa mengubah teknisi utama.");
    redirect('pages/daftar_tiket.php');
}

render_layout_start('Import Tiket', 'import');
render_hero_banner(
    'Import Tiket',
    'Tambahkan tiket yang sudah ada ke dalam daftar penanganan Anda menggunakan nomor tiket.'
);
?>

<section class="card">
  <div class="card-head" style="margin-bottom: 8px;">
    <div class="card-head-left">
      <span class="head-icon-box gray-soft"><?= ui_icon('import', 'icon-md') ?></span>
      <div>
        <h2 class="card-title">Masukkan Nomor Tiket</h2>
        <p class="card-sub">Masukkan nomor tiket yang sudah ada untuk menambahkannya ke daftar penanganan Anda.</p>
      </div>
    </div>
  </div>

  <form method="post" action="<?= e(url('pages/import_tiket.php')) ?>">
    <?= csrf_field() ?>
    <div class="import-input-row">
      <div class="import-input-wrap">
        <span class="icon-left"><?= ui_icon('list', 'icon-sm') ?></span>
        <input type="text" name="ticket_number" value="<?= e($ticketNumber) ?>" placeholder="Contoh: 583104729" required>
      </div>
      <button type="submit" class="btn-navy" style="padding: 12px 24px;">
        <?= ui_icon('import', 'icon-sm') ?>
        <span>Import Tiket</span>
      </button>
    </div>
  </form>

  <div class="import-note">
    <span style="color:#475569;display:inline-flex;"><?= ui_icon('info', 'icon-sm') ?></span>
    <span>Import tiket <strong>tidak mengubah teknisi utama</strong> yang sudah ditetapkan pada tiket. Anda hanya ditambahkan sebagai teknisi yang ikut menangani tiket tersebut.</span>
  </div>
</section>

<?php render_layout_end();
