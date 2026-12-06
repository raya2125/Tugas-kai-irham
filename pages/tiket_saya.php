<?php
require_once dirname(__DIR__) . '/includes/layout.php';

$user = require_role(['pegawai']);
$pdo = db();

$statusFilter = $_GET['status'] ?? 'semua';
$q = trim((string)($_GET['q'] ?? ''));

$cntStmt = $pdo->prepare("
    SELECT
        COUNT(*) AS total,
        SUM(status = 'menunggu') AS menunggu,
        SUM(status = 'diproses') AS diproses,
        SUM(status = 'selesai') AS selesai
    FROM tickets WHERE user_id = ?
");
$cntStmt->execute([$user['id']]);
$counts = $cntStmt->fetch() ?: ['total' => 0, 'menunggu' => 0, 'diproses' => 0, 'selesai' => 0];

$where = ['t.user_id = ?'];
$params = [$user['id']];

if (in_array($statusFilter, ['menunggu', 'diproses', 'selesai'], true)) {
    $where[] = 't.status = ?';
    $params[] = $statusFilter;
}
if ($q !== '') {
    $where[] = '(t.ticket_number LIKE ? OR t.title LIKE ? OR t.description LIKE ? OR c.name LIKE ?)';
    $like = '%' . $q . '%';
    array_push($params, $like, $like, $like, $like);
}

$sql = '
    SELECT t.*, c.name AS category_name, c.icon_key AS category_icon
    FROM tickets t
    JOIN categories c ON c.id = t.category_id
    WHERE ' . implode(' AND ', $where) . '
    ORDER BY t.created_at DESC
';
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$tickets = $stmt->fetchAll();

render_layout_start('Tiket Saya', 'tickets', $q);
render_hero_banner(
    'Tiket Pemeliharaan Saya',
    'Pantau pengajuan pemeliharaan perangkat sistem informasi Anda di lingkungan PT KAI Divre III Palembang.'
);
?>

<section class="card">
  <div class="card-head">
    <div class="card-head-left">
      <span class="head-icon-box gray-soft"><?= ui_icon('doc', 'icon-md') ?></span>
      <div>
        <h2 class="card-title">Daftar Laporan</h2>
        <p class="card-sub"><?= (int)$counts['total'] ?> tiket tercatat pada akun Anda.</p>
      </div>
    </div>
    <a href="<?= e(url('pages/buat_tiket.php')) ?>" class="btn-navy">+ Buat Tiket</a>
  </div>

  <div class="filter-tabs">
    <a href="<?= e(url('pages/tiket_saya.php?status=semua' . ($q !== '' ? '&q=' . urlencode($q) : ''))) ?>" class="filter-tab <?= $statusFilter === 'semua' ? 'active' : '' ?>">
      Semua <span class="tab-count blue"><?= (int)$counts['total'] ?></span>
    </a>
    <a href="<?= e(url('pages/tiket_saya.php?status=menunggu' . ($q !== '' ? '&q=' . urlencode($q) : ''))) ?>" class="filter-tab <?= $statusFilter === 'menunggu' ? 'active' : '' ?>">
      Terbuka <span class="tab-count blue"><?= (int)$counts['menunggu'] ?></span>
    </a>
    <a href="<?= e(url('pages/tiket_saya.php?status=diproses' . ($q !== '' ? '&q=' . urlencode($q) : ''))) ?>" class="filter-tab <?= $statusFilter === 'diproses' ? 'active' : '' ?>">
      Diproses <span class="tab-count orange"><?= (int)$counts['diproses'] ?></span>
    </a>
    <a href="<?= e(url('pages/tiket_saya.php?status=selesai' . ($q !== '' ? '&q=' . urlencode($q) : ''))) ?>" class="filter-tab <?= $statusFilter === 'selesai' ? 'active' : '' ?>">
      Selesai <span class="tab-count green"><?= (int)$counts['selesai'] ?></span>
    </a>
  </div>

  <div class="table-wrap">
    <table class="sigap-table">
      <thead>
        <tr>
          <th>NO. TIKET</th>
          <th>JUDUL LAPORAN</th>
          <th>KATEGORI</th>
          <th>STATUS</th>
          <th>TANGGAL</th>
          <th style="width:36px;"></th>
        </tr>
      </thead>
      <tbody>
        <?php if (empty($tickets)): ?>
          <tr><td colspan="6" style="text-align:center;color:#64748B;padding:28px;">Tidak ada tiket yang sesuai dengan filter atau pencarian.</td></tr>
        <?php else: ?>
          <?php foreach ($tickets as $tk): ?>
            <tr onclick="window.location='<?= e(url('pages/tiket_detail.php?id=' . (int)$tk['id'])) ?>'">
              <td>
                <div style="display:flex;align-items:center;gap:10px;">
                  <span style="color:#475569;"><?= ui_icon('doc', 'icon-sm') ?></span>
                  <span class="ticket-num-bold"><?= e($tk['ticket_number']) ?></span>
                </div>
              </td>
              <td><span class="ticket-title-bold"><?= e($tk['title']) ?></span></td>
              <td>
                <span class="cat-inline">
                  <?= ui_icon($tk['category_icon'], 'icon-xs') ?>
                  <span><?= e($tk['category_name']) ?></span>
                </span>
              </td>
              <td>
                <span class="status-dot-label <?= e(status_css_class($tk['status'])) ?>">
                  <span class="dot"></span>
                  <span><?= e(status_display_label($tk['status'], 'pegawai', true)) ?></span>
                </span>
              </td>
              <td>
                <span class="date-inline">
                  <?= ui_icon('calendar', 'icon-xs') ?>
                  <span><?= e(format_indo_date($tk['created_at'], 'short_time')) ?></span>
                </span>
              </td>
              <td style="text-align:right;color:#94A3B8;"><?= ui_icon('chevron-right', 'icon-xs') ?></td>
            </tr>
          <?php endforeach; ?>
        <?php endif; ?>
      </tbody>
    </table>
  </div>
</section>

<?php render_layout_end();
