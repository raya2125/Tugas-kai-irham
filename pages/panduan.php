<?php
require_once dirname(__DIR__) . '/includes/layout.php';

$user = require_login();
$pdo = db();
$isAdmin = ($user['role'] === 'admin');

// Handle Admin Edit / Tambah Panduan
if ($_SERVER['REQUEST_METHOD'] === 'POST' && $isAdmin) {
    if (!verify_csrf()) {
        set_flash('error', 'Token keamanan tidak valid.');
        redirect('pages/panduan.php');
    }

    $action = $_POST['action'] ?? 'update';
    $badge = strtoupper(trim((string)($_POST['badge_label'] ?? 'UMUM')));
    $catSlug = trim((string)($_POST['category_slug'] ?? 'lainnya'));
    $title = trim((string)($_POST['title'] ?? ''));
    $summary = trim((string)($_POST['summary'] ?? ''));
    $stepsRaw = trim((string)($_POST['steps_text'] ?? ''));

    $steps = array_values(array_filter(array_map('trim', preg_split('/\r\n|\r|\n/', $stepsRaw))));
    if ($title === '' || $summary === '' || empty($steps)) {
        set_flash('error', 'Judul, ringkasan, dan minimal 1 langkah penanganan wajib diisi.');
        redirect('pages/panduan.php');
    }

    if ($action === 'create') {
        $sortNext = (int)$pdo->query('SELECT COALESCE(MAX(sort_order), 0) + 1 FROM guides')->fetchColumn();
        $ins = $pdo->prepare('INSERT INTO guides (badge_label, category_slug, title, summary, steps_json, sort_order) VALUES (?, ?, ?, ?, ?, ?)');
        $ins->execute([$badge, $catSlug, $title, $summary, json_encode($steps, JSON_UNESCAPED_UNICODE), $sortNext]);
        set_flash('success', 'Panduan baru berhasil ditambahkan.');
    } else {
        $guideId = (int)($_POST['guide_id'] ?? 0);
        $upd = $pdo->prepare('UPDATE guides SET badge_label = ?, category_slug = ?, title = ?, summary = ?, steps_json = ? WHERE id = ?');
        $upd->execute([$badge, $catSlug, $title, $summary, json_encode($steps, JSON_UNESCAPED_UNICODE), $guideId]);
        set_flash('success', 'Panduan "' . $title . '" berhasil diperbarui.');
    }
    redirect('pages/panduan.php');
}

$catFilter = trim((string)($_GET['kategori'] ?? ''));
$guides = $pdo->query('SELECT * FROM guides ORDER BY sort_order ASC, id ASC')->fetchAll();
$categories = $pdo->query('SELECT slug, name FROM categories ORDER BY sort_order ASC')->fetchAll();

function guide_icon_for_slug(string $slug): string
{
    switch ($slug) {
        case 'server-storage': return 'shield-check';
        case 'perangkat-komputer': return 'monitor';
        case 'jaringan-lan': return 'network';
        case 'printer-scanner': return 'printer';
        case 'cctv-display': return 'app';
        case 'ups-kelistrikan': return 'clock';
        case 'perangkat-lunak': return 'plus-circle';
        default: return 'guide';
    }
}

render_layout_start('Panduan & SOP Pemeliharaan', 'panduan');
render_hero_banner(
    'Panduan & Solusi Pemeliharaan',
    'Langkah pemeriksaan awal dan SOP pemeliharaan perangkat sistem informasi PT KAI Divre III Palembang.'
);
?>

<section class="info-callout-card">
  <div class="info-callout-left">
    <span class="info-circle-icon"><?= ui_icon('info', 'icon-md') ?></span>
    <div>
      <h2 class="card-title">Coba solusi mandiri terlebih dahulu</h2>
      <p class="card-sub" style="margin-top:4px;">
        Ikuti langkah penanganan secara berurutan. Jika solusi tidak sesuai dengan kondisi Anda atau masalah tetap terjadi, hentikan pemeriksaan dan buat tiket agar dapat ditangani oleh teknisi.
      </p>
    </div>
  </div>
  <?php if ($isAdmin): ?>
    <button type="button" class="btn-navy" style="white-space:nowrap;" onclick="openModal('addGuideModal')">+ Tambah Panduan</button>
  <?php endif; ?>
</section>

<div class="section-header-bar">
  <div>
    <h2>Kendala yang sering terjadi</h2>
    <p>Pilih panduan sesuai dengan kendala yang Anda alami.</p>
  </div>
  <div style="display:flex;align-items:center;gap:10px;flex-wrap:wrap;">
    <?php if ($catFilter !== ''): ?>
      <a href="<?= e(url('pages/panduan.php')) ?>" class="btn-outline" style="padding:6px 12px;font-size:12px;">Tampilkan Semua</a>
    <?php endif; ?>
    <span class="badge-pill-dot"><span class="dot"></span> <?= count($guides) ?> panduan tersedia</span>
  </div>
</div>

<div class="guides-grid-2">
  <?php foreach ($guides as $g):
      if ($catFilter !== '' && $g['category_slug'] !== $catFilter) {
          continue;
      }
      $steps = json_decode((string)$g['steps_json'], true) ?: [];
      $iconName = guide_icon_for_slug($g['category_slug']);
      $isOpen = ($catFilter !== '');
  ?>
    <article class="guide-card <?= $isOpen ? 'open' : '' ?>">
      <button type="button" class="guide-toggle-btn">
        <div class="guide-left">
          <span class="cat-icon-pill cat-theme-<?= e($iconName) ?>" style="background:#F8FAFC;color:#334155;border:1px solid #E2E8F0;">
            <?= ui_icon($iconName, 'icon-sm') ?>
          </span>
          <div>
            <div class="guide-eyebrow"><?= e($g['badge_label']) ?></div>
            <h3 class="guide-title"><?= e($g['title']) ?></h3>
            <p class="guide-summary"><?= e($g['summary']) ?></p>
          </div>
        </div>
        <span style="color:#64748B;flex-shrink:0;"><?= ui_icon('chevron-down', 'icon-sm') ?></span>
      </button>

      <div class="guide-body">
        <ol class="guide-steps">
          <?php foreach ($steps as $st): ?>
            <li><?= e($st) ?></li>
          <?php endforeach; ?>
        </ol>
        <?php if ($user['role'] === 'pegawai'): ?>
          <div style="margin-top:12px;">
            <a href="<?= e(url('pages/buat_tiket.php?kategori=' . urlencode($g['category_slug']))) ?>" class="link-mini-btn">Masalah masih terjadi? Buat Tiket &rarr;</a>
          </div>
        <?php endif; ?>
      </div>

      <?php if ($isAdmin): ?>
        <div class="guide-admin-bar">
          <button type="button" class="guide-edit-toggle">
            <span style="display:inline-flex;align-items:center;gap:7px;">
              <?= ui_icon('edit', 'icon-xs') ?>
              <span>Edit Panduan</span>
            </span>
            <?= ui_icon('chevron-down', 'icon-xs') ?>
          </button>

          <div class="guide-edit-panel">
            <form method="post" action="<?= e(url('pages/panduan.php')) ?>">
              <?= csrf_field() ?>
              <input type="hidden" name="action" value="update">
              <input type="hidden" name="guide_id" value="<?= (int)$g['id'] ?>">

              <div class="form-grid-2" style="margin-bottom:10px;">
                <div>
                  <label class="form-label" style="font-size:12px;">Label Kategori</label>
                  <input type="text" name="badge_label" class="form-control" value="<?= e($g['badge_label']) ?>" required>
                </div>
                <div>
                  <label class="form-label" style="font-size:12px;">Kategori Layanan</label>
                  <select name="category_slug" class="form-control">
                    <?php foreach ($categories as $c): ?>
                      <option value="<?= e($c['slug']) ?>" <?= $g['category_slug'] === $c['slug'] ? 'selected' : '' ?>><?= e($c['name']) ?></option>
                    <?php endforeach; ?>
                  </select>
                </div>
              </div>

              <div class="form-group" style="margin-bottom:10px;">
                <label class="form-label" style="font-size:12px;">Judul Panduan</label>
                <input type="text" name="title" class="form-control" value="<?= e($g['title']) ?>" required>
              </div>

              <div class="form-group" style="margin-bottom:10px;">
                <label class="form-label" style="font-size:12px;">Ringkasan</label>
                <input type="text" name="summary" class="form-control" value="<?= e($g['summary']) ?>" required>
              </div>

              <div class="form-group" style="margin-bottom:12px;">
                <label class="form-label" style="font-size:12px;">Langkah Penanganan (1 baris per langkah)</label>
                <textarea name="steps_text" rows="4" class="form-control" required><?= e(implode("\n", $steps)) ?></textarea>
              </div>

              <button type="submit" class="btn-navy" style="padding:8px 16px;font-size:12.5px;">Simpan Perubahan</button>
            </form>
          </div>
        </div>
      <?php endif; ?>
    </article>
  <?php endforeach; ?>
</div>

<?php if ($isAdmin): ?>
<div class="modal-backdrop" id="addGuideModal">
  <div class="modal-card">
    <div class="modal-head">
      <h3 style="margin:0;font-size:17px;">Tambah Panduan &amp; Solusi</h3>
      <button type="button" class="modal-close" onclick="closeModal('addGuideModal')">&times;</button>
    </div>
    <form method="post" action="<?= e(url('pages/panduan.php')) ?>">
      <?= csrf_field() ?>
      <input type="hidden" name="action" value="create">
      <div class="form-grid-2">
        <div class="form-group">
          <label class="form-label">Label Singkat</label>
          <input type="text" name="badge_label" class="form-control" placeholder="PERANGKAT / JARINGAN" required>
        </div>
        <div class="form-group">
          <label class="form-label">Kategori Layanan</label>
          <select name="category_slug" class="form-control">
            <?php foreach ($categories as $c): ?>
              <option value="<?= e($c['slug']) ?>"><?= e($c['name']) ?></option>
            <?php endforeach; ?>
          </select>
        </div>
      </div>
      <div class="form-group">
        <label class="form-label">Judul Panduan</label>
        <input type="text" name="title" class="form-control" required>
      </div>
      <div class="form-group">
        <label class="form-label">Ringkasan Singkat</label>
        <input type="text" name="summary" class="form-control" required>
      </div>
      <div class="form-group">
        <label class="form-label">Langkah Penanganan (1 baris per langkah)</label>
        <textarea name="steps_text" rows="4" class="form-control" placeholder="Langkah 1&#10;Langkah 2&#10;Langkah 3" required></textarea>
      </div>
      <div class="form-actions-end">
        <button type="button" class="btn-outline" onclick="closeModal('addGuideModal')">Batal</button>
        <button type="submit" class="btn-orange">Simpan Panduan</button>
      </div>
    </form>
  </div>
</div>
<?php endif; ?>

<?php render_layout_end();
