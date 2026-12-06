<?php
require_once dirname(__DIR__) . '/includes/layout.php';

$user = require_role(['teknisi']);
$pdo = db();

$statusFilter = $_GET['status'] ?? 'semua';
$q = trim((string)($_GET['q'] ?? ''));

$baseCond = '(t.technician_id = ? OR EXISTS (SELECT 1 FROM ticket_technicians tt WHERE tt.ticket_id = t.id AND tt.technician_id = ?))';
$cntStmt = $pdo->prepare("
    SELECT
        COUNT(*) AS total,
        SUM(t.status = 'menunggu') AS menunggu,
        SUM(t.status = 'diproses') AS diproses,
        SUM(t.status = 'selesai') AS selesai
    FROM tickets t
    WHERE {$baseCond}
");
$cntStmt->execute([$user['id'], $user['id']]);
$counts = $cntStmt->fetch() ?: ['total' => 0, 'menunggu' => 0, 'diproses' => 0, 'selesai' => 0];

$where = [$baseCond];
$params = [$user['id'], $user['id']];

if (in_array($statusFilter, ['menunggu', 'diproses', 'selesai'], true)) {
    $where[] = 't.status = ?';
    $params[] = $statusFilter;
}
if ($q !== '') {
    $where[] = '(t.ticket_number LIKE ? OR t.title LIKE ? OR t.description LIKE ? OR c.name LIKE ? OR u.name LIKE ?)';
    $like = '%' . $q . '%';
    array_push($params, $like, $like, $like, $like, $like);
}

$sql = "
    SELECT t.*, c.name AS category_name, c.icon_key AS category_icon, u.name AS reporter_name,
           CASE WHEN t.technician_id = ? THEN 'Teknisi utama' ELSE 'Teknisi pendamping' END AS tech_role_label
    FROM tickets t
    JOIN categories c ON c.id = t.category_id
    JOIN users u ON u.id = t.user_id
    WHERE " . implode(' AND ', $where) . "
    ORDER BY t.created_at DESC
";
$stmt = $pdo->prepare($sql);
$stmt->execute(array_merge([$user['id']], $params));
$tickets = $stmt->fetchAll();

render_layout_start('Daftar Tiket', 'tickets', $q);
render_hero_banner(
    'Daftar Tiket Pemeliharaan',
    'Pantau tugas pemeliharaan perangkat sistem informasi PT KAI Divre III Palembang yang menjadi tanggung jawab Anda.'
);
?>

<section class="card">
  <div class="card-head">
    <div class="card-head-left">
      <span class="head-icon-box gray-soft"><?= ui_icon('doc', 'icon-md') ?></span>
      <div>
        <h2 class="card-title">Tiket Penanganan</h2>
        <p class="card-sub"><?= (int)$counts['total'] ?> tiket menjadi tanggung jawab Anda.</p>
      </div>
    </div>
    <a href="<?= e(url('pages/import_tiket.php')) ?>" class="btn-navy">
      <?= ui_icon('import', 'icon-sm') ?>
      <span>Import Tiket</span>
    </a>
  </div>

  <div class="filter-tabs">
    <a href="<?= e(url('pages/daftar_tiket.php?status=semua' . ($q !== '' ? '&q=' . urlencode($q) : ''))) ?>" class="filter-tab <?= $statusFilter === 'semua' ? 'active' : '' ?>">
      Semua <span class="tab-count blue"><?= (int)$counts['total'] ?></span>
    </a>
    <a href="<?= e(url('pages/daftar_tiket.php?status=menunggu' . ($q !== '' ? '&q=' . urlencode($q) : ''))) ?>" class="filter-tab <?= $statusFilter === 'menunggu' ? 'active' : '' ?>">
      Menunggu <span class="tab-count blue"><?= (int)$counts['menunggu'] ?></span>
    </a>
    <a href="<?= e(url('pages/daftar_tiket.php?status=diproses' . ($q !== '' ? '&q=' . urlencode($q) : ''))) ?>" class="filter-tab <?= $statusFilter === 'diproses' ? 'active' : '' ?>">
      Diproses <span class="tab-count orange"><?= (int)$counts['diproses'] ?></span>
    </a>
    <a href="<?= e(url('pages/daftar_tiket.php?status=selesai' . ($q !== '' ? '&q=' . urlencode($q) : ''))) ?>" class="filter-tab <?= $statusFilter === 'selesai' ? 'active' : '' ?>">
      Selesai <span class="tab-count green"><?= (int)$counts['selesai'] ?></span>
    </a>
  </div>

  <div class="table-wrap">
    <table class="sigap-table">
      <thead>
        <tr>
          <th>NO. TIKET</th>
          <th>JUDUL TIKET</th>
          <th>KATEGORI</th>
          <th>STATUS</th>
          <th>TANGGAL</th>
          <th style="width:36px;"></th>
        </tr>
      </thead>
      <tbody>
        <?php if (empty($tickets)): ?>
          <tr><td colspan="6" style="text-align:center;color:#64748B;padding:28px;">Belum ada tiket penanganan yang sesuai filter.</td></tr>
        <?php else: ?>
          <?php foreach ($tickets as $tk): ?>
            <tr onclick="window.location='<?= e(url('pages/tiket_detail.php?id=' . (int)$tk['id'])) ?>'">
              <td>
                <div style="display:flex;align-items:center;gap:10px;">
                  <span style="color:#475569;"><?= ui_icon('doc', 'icon-sm') ?></span>
                  <div>
                    <span class="ticket-num-bold"><?= e($tk['ticket_number']) ?></span>
                    <?php if ($tk['tech_role_label'] !== 'Teknisi utama'): ?>
                      <div class="ticket-sub-role"><?= e($tk['tech_role_label']) ?></div>
                    <?php endif; ?>
                  </div>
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
                  <span><?= e(status_display_label($tk['status'], 'teknisi', true)) ?></span>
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
