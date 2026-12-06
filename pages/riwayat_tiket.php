<?php
require_once dirname(__DIR__) . '/includes/layout.php';

$user = require_role(['admin']);
$pdo = db();

$q = trim((string)($_GET['q'] ?? ''));
$where = ["t.status = 'selesai'"];
$params = [];

if ($q !== '') {
    $where[] = '(t.ticket_number LIKE ? OR t.title LIKE ? OR u.name LIKE ? OR s.name LIKE ?)';
    $like = '%' . $q . '%';
    array_push($params, $like, $like, $like, $like);
}

$sql = '
    SELECT t.*, c.name AS category_name, s.name AS station_name,
           u.name AS reporter_name, COALESCE(tech.name, "Belum Ditugaskan") AS technician_name
    FROM tickets t
    JOIN categories c ON c.id = t.category_id
    JOIN stations s ON s.id = t.station_id
    JOIN users u ON u.id = t.user_id
    LEFT JOIN users tech ON tech.id = t.technician_id
    WHERE ' . implode(' AND ', $where) . '
    ORDER BY COALESCE(t.resolved_at, t.updated_at) DESC
';
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$rows = $stmt->fetchAll();

render_layout_start('Riwayat Tiket', 'riwayat', $q);
render_hero_banner(
    'Riwayat Pemeliharaan Perangkat',
    'Melihat riwayat pemeliharaan perangkat sistem informasi yang telah selesai serta mengunduh laporan PDF & Excel.'
);
?>

<section class="card">
  <div class="card-head">
    <div>
      <h2 class="card-title">Riwayat Tiket</h2>
      <p class="card-sub">Daftar tiket yang telah selesai ditangani.</p>
    </div>
    <div style="display:flex;align-items:center;gap:12px;">
      <span style="font-size:13px;font-weight:700;color:#475569;"><?= count($rows) ?> tiket</span>
      <?php if (!empty($rows)): ?>
        <a href="<?= e(url('actions/export_ticket.php?format=excel_history')) ?>" class="btn-outline" style="padding:7px 13px;font-size:12.5px;">
          <?= ui_icon('excel', 'icon-xs') ?>
          <span>Unduh Semua Excel</span>
        </a>
      <?php endif; ?>
    </div>
  </div>

  <?php if (empty($rows)): ?>
    <div style="padding:36px;text-align:center;color:#64748B;">Belum ada tiket yang selesai ditangani.</div>
  <?php else: ?>
    <?php foreach ($rows as $row): ?>
      <div class="history-item-card">
        <div>
          <div class="history-tags">
            <span class="history-num">#<?= e($row['ticket_number']) ?></span>
            <span class="pill-badge pill-green">Selesai</span>
            <span class="pill-badge pill-gray"><?= e(priority_label($row['priority'], true)) ?></span>
          </div>
          <h3 class="history-title"><?= e($row['title']) ?></h3>
          <div class="history-meta-row">
            <span class="history-meta-item"><?= ui_icon('user', 'icon-xs') ?> <?= e($row['reporter_name']) ?></span>
            <span class="history-meta-item"><?= ui_icon('tag', 'icon-xs') ?> <?= e($row['category_name']) ?></span>
            <span class="history-meta-item"><?= ui_icon('shield-check', 'icon-xs') ?> <?= e($row['station_name']) ?></span>
          </div>
        </div>

        <div class="history-right-wrap">
          <div class="history-col-info">
            <div class="history-col-label">TEKNISI</div>
            <div class="history-col-val"><?= e($row['technician_name']) ?></div>
          </div>
          <div class="history-col-info">
            <div class="history-col-label">DIPERBARUI</div>
            <div class="history-col-val"><?= e(format_indo_date($row['resolved_at'] ?: $row['updated_at'], 'short_time')) ?></div>
          </div>
          <div class="history-actions">
            <a href="<?= e(url('pages/tiket_detail.php?id=' . (int)$row['id'])) ?>" class="btn-outline" style="padding:7px 12px;font-size:12.5px;">
              <span>Lihat Tiket</span>
              <?= ui_icon('chevron-right', 'icon-xs') ?>
            </a>
            <a href="<?= e(url('actions/export_ticket.php?id=' . (int)$row['id'] . '&format=pdf')) ?>" target="_blank" class="btn-outline" style="padding:7px 12px;font-size:12.5px;">
              <?= ui_icon('pdf', 'icon-xs') ?>
              <span>PDF</span>
            </a>
            <a href="<?= e(url('actions/export_ticket.php?id=' . (int)$row['id'] . '&format=excel')) ?>" class="btn-outline" style="padding:7px 12px;font-size:12.5px;">
              <?= ui_icon('excel', 'icon-xs') ?>
              <span>Excel</span>
            </a>
          </div>
        </div>
      </div>
    <?php endforeach; ?>
  <?php endif; ?>
</section>

<?php render_layout_end();
