<?php
require_once dirname(__DIR__) . '/includes/layout.php';

$user = require_login();
$pdo = db();
$isAdmin = ($user['role'] === 'admin');

// Handle Admin Buat / Hapus Pengumuman (Page 23)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && $isAdmin) {
    if (!verify_csrf()) {
        set_flash('error', 'Token keamanan tidak valid.');
        redirect('pages/pengumuman.php');
    }

    $action = $_POST['action'] ?? 'create';
    if ($action === 'delete') {
        $annId = (int)($_POST['ann_id'] ?? 0);
        $del = $pdo->prepare('DELETE FROM announcements WHERE id = ?');
        $del->execute([$annId]);
        set_flash('success', 'Pengumuman telah dihapus.');
        redirect('pages/pengumuman.php');
    }

    $type = in_array($_POST['type'] ?? '', ['Pemeliharaan', 'Informasi', 'Layanan'], true) ? $_POST['type'] : 'Informasi';
    $date = trim((string)($_POST['announcement_date'] ?? date('Y-m-d')));
    $title = trim((string)($_POST['title'] ?? ''));
    $content = trim((string)($_POST['content'] ?? ''));
    $markLatest = !empty($_POST['is_latest']) ? 1 : 0;

    if ($title === '' || $content === '') {
        set_flash('error', 'Judul dan isi pengumuman wajib diisi.');
        redirect('pages/pengumuman.php');
    }

    if ($markLatest === 1) {
        $pdo->exec('UPDATE announcements SET is_latest = 0');
    }

    $ins = $pdo->prepare('INSERT INTO announcements (type, title, content, announcement_date, is_latest, created_by) VALUES (?, ?, ?, ?, ?, ?)');
    $ins->execute([$type, $title, $content, $date, $markLatest, $user['id']]);

    // Kirim notifikasi ke seluruh pengguna aktif selain admin pembuat
    $allUsers = $pdo->prepare('SELECT id FROM users WHERE is_active = 1 AND id <> ?');
    $allUsers->execute([$user['id']]);
    foreach ($allUsers->fetchAll(PDO::FETCH_COLUMN) as $uid) {
        add_notification($pdo, (int)$uid, 'Pengumuman: ' . $title, truncate_text($content, 90), 'pages/pengumuman.php');
    }

    set_flash('success', 'Pengumuman baru berhasil dipublikasikan ke seluruh pengguna SIGAP.');
    redirect('pages/pengumuman.php');
}

$announcements = $pdo->query('SELECT * FROM announcements ORDER BY is_latest DESC, announcement_date DESC, id DESC')->fetchAll();

render_layout_start('Pengumuman & Jadwal Pemeliharaan', 'pengumuman');
render_hero_banner(
    'Pengumuman & Jadwal Pemeliharaan',
    'Informasi pemeliharaan berkala, pembaruan sistem, dan kondisi operasional perangkat TI PT KAI Divre III Palembang.'
);
?>

<section class="info-callout-card">
  <div class="info-callout-left">
    <span class="info-circle-icon orange"><?= ui_icon('chat', 'icon-md') ?></span>
    <div>
      <h2 class="card-title">Pantau informasi terbaru</h2>
      <p class="card-sub" style="margin-top:4px;">
        Periksa pengumuman sebelum membuat laporan untuk mengetahui apakah terdapat pemeliharaan, perubahan layanan, atau informasi lain yang sedang berlangsung.
      </p>
    </div>
  </div>
  <span class="badge-pill-dot" style="white-space:nowrap;"><span class="dot"></span> Informasi terbaru</span>
</section>

<?php if ($isAdmin): ?>
<!-- Form Buat Pengumuman Administrator (Sesuai Page 23 PDF) -->
<section class="card">
  <div class="card-head">
    <div>
      <div class="eyebrow-orange">ADMINISTRATOR</div>
      <h2 class="card-title">Buat Pengumuman</h2>
      <p class="card-sub">Publikasikan informasi baru yang dapat dilihat oleh seluruh pengguna SIGAP.</p>
    </div>
    <span class="badge-pill-dot"><span class="dot"></span> Akses Admin</span>
  </div>

  <form method="post" action="<?= e(url('pages/pengumuman.php')) ?>">
    <?= csrf_field() ?>
    <input type="hidden" name="action" value="create">

    <div class="form-grid-2">
      <div class="form-group">
        <label class="form-label" style="font-size:11.5px;letter-spacing:.05em;text-transform:uppercase;">JENIS PENGUMUMAN</label>
        <select name="type" class="form-control" required>
          <option value="">Pilih jenis pengumuman</option>
          <option value="Pemeliharaan">Pemeliharaan</option>
          <option value="Informasi">Informasi</option>
          <option value="Layanan">Layanan</option>
        </select>
      </div>
      <div class="form-group">
        <label class="form-label" style="font-size:11.5px;letter-spacing:.05em;text-transform:uppercase;">TANGGAL PENGUMUMAN</label>
        <input type="date" name="announcement_date" class="form-control" value="<?= e(date('Y-m-d')) ?>" required>
      </div>
    </div>

    <div class="form-group">
      <label class="form-label" style="font-size:11.5px;letter-spacing:.05em;text-transform:uppercase;">JUDUL PENGUMUMAN</label>
      <input type="text" name="title" class="form-control" placeholder="Contoh: Pemeliharaan Jaringan Stasiun Divre III" required>
    </div>

    <div class="form-group">
      <label class="form-label" style="font-size:11.5px;letter-spacing:.05em;text-transform:uppercase;">ISI PENGUMUMAN</label>
      <textarea name="content" rows="3" class="form-control" placeholder="Tuliskan detail informasi pengumuman untuk seluruh pegawai dan teknisi..." required></textarea>
    </div>

    <div style="display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:12px;">
      <label style="display:inline-flex;align-items:center;gap:8px;font-size:13px;font-weight:600;color:#334155;cursor:pointer;">
        <input type="checkbox" name="is_latest" value="1" checked style="accent-color:#F15A22;width:16px;height:16px;">
        <span>Tandai sebagai Pengumuman Terbaru</span>
      </label>
      <button type="submit" class="btn-orange">Publikasikan Pengumuman</button>
    </div>
  </form>
</section>
<?php endif; ?>

<div class="section-header-bar">
  <div>
    <div class="eyebrow-orange">INFORMASI TERBARU</div>
    <h2>Pengumuman dari Unit Sistem Informasi Divre III</h2>
    <p>Informasi jadwal pemeliharaan dan operasional perangkat TI di PT KAI Divre III Palembang.</p>
  </div>
  <span class="badge-pill-dot"><span class="dot"></span> <?= count($announcements) ?> pengumuman</span>
</div>

<div class="ann-grid-3">
  <?php foreach ($announcements as $idx => $ann):
      $typeLower = strtolower($ann['type']);
  ?>
    <article class="ann-card type-<?= e($typeLower) ?>" onclick="openAnnModal(<?= (int)$idx ?>)">
      <div>
        <div class="ann-top-row">
          <span class="ann-type-label"><?= e(strtoupper($ann['type'])) ?></span>
          <?php if ((int)$ann['is_latest'] === 1): ?>
            <span class="ann-latest-badge"><span class="dot"></span> TERBARU</span>
          <?php endif; ?>
        </div>
        <h3 class="ann-title"><?= e($ann['title']) ?></h3>
        <p style="font-size:12.5px;color:#64748B;line-height:1.5;margin:0 0 14px;"><?= e(truncate_text($ann['content'], 110)) ?></p>
      </div>
      <div style="display:flex;align-items:center;justify-content:space-between;gap:10px;">
        <span class="ann-date">
          <?= ui_icon('calendar', 'icon-xs') ?>
          <span><?= e(format_indo_date($ann['announcement_date'], 'full')) ?></span>
        </span>
        <?php if ($isAdmin): ?>
          <form method="post" action="<?= e(url('pages/pengumuman.php')) ?>" onclick="event.stopPropagation();" onsubmit="return confirm('Hapus pengumuman ini?');" style="margin:0;">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="delete">
            <input type="hidden" name="ann_id" value="<?= (int)$ann['id'] ?>">
            <button type="submit" class="link-mini-btn" style="color:#DC2626;font-size:11.5px;">Hapus</button>
          </form>
        <?php endif; ?>
      </div>
    </article>
  <?php endforeach; ?>
</div>

<div class="modal-backdrop" id="annDetailModal">
  <div class="modal-card">
    <div class="modal-head">
      <div>
        <div id="annModalType" class="eyebrow-orange"></div>
        <h3 id="annModalTitle" style="margin:0;font-size:18px;"></h3>
      </div>
      <button type="button" class="modal-close" onclick="closeModal('annDetailModal')">&times;</button>
    </div>
    <div id="annModalDate" style="font-size:12.5px;color:#64748B;margin-bottom:14px;"></div>
    <p id="annModalContent" style="font-size:14px;color:#1E293B;line-height:1.7;margin:0;"></p>
    <div class="form-actions-end">
      <button type="button" class="btn-navy" onclick="closeModal('annDetailModal')">Tutup</button>
    </div>
  </div>
</div>

<script>
  const ANN_DATA = <?= json_encode(array_map(function ($a) {
      return [
          'type' => strtoupper($a['type']),
          'title' => $a['title'],
          'date' => format_indo_date($a['announcement_date'], 'full'),
          'content' => $a['content'],
      ];
  }, $announcements), JSON_UNESCAPED_UNICODE) ?>;

  function openAnnModal(idx) {
    const a = ANN_DATA[idx];
    if (!a) return;
    document.getElementById('annModalType').textContent = a.type;
    document.getElementById('annModalTitle').textContent = a.title;
    document.getElementById('annModalDate').textContent = 'Tanggal Publikasi: ' + a.date;
    document.getElementById('annModalContent').textContent = a.content;
    openModal('annDetailModal');
  }
</script>

<?php render_layout_end();
