<?php
require_once dirname(__DIR__) . '/includes/layout.php';

$user = require_login();
$pdo = db();

$categories = $pdo->query('SELECT * FROM categories ORDER BY sort_order ASC')->fetchAll();

render_layout_start('Layanan Pemeliharaan TI', 'layanan');
render_hero_banner(
    'Layanan Pemeliharaan Perangkat SI',
    'Cakupan pemeliharaan perangkat sistem informasi di lingkungan PT KAI Divre III Palembang.'
);
?>

<section class="info-callout-card">
  <div class="info-callout-left">
    <span class="info-circle-icon"><?= ui_icon('info', 'icon-md') ?></span>
    <div>
      <h2 class="card-title">Cakupan Pemeliharaan Perangkat Sistem Informasi</h2>
      <p class="card-sub" style="margin-top:4px;">
        Halaman ini menampilkan kategori perangkat sistem informasi yang dipantau dan dipelihara oleh Unit Sistem Informasi PT KAI Divre III Palembang. Pilih kategori untuk melihat ruang lingkup dan target SLA.
      </p>
    </div>
  </div>
  <a href="<?= e(url('pages/panduan.php')) ?>" class="btn-outline" style="white-space:nowrap;">
    <?= ui_icon('guide', 'icon-sm') ?>
    <span>Panduan &amp; Solusi</span>
  </a>
</section>

<div class="section-header-bar">
  <div>
    <h2>Kategori Perangkat yang Dipelihara</h2>
    <p>Pilih kategori perangkat untuk melihat ruang lingkup pemeliharaan dan contoh tindakan teknis.</p>
  </div>
</div>

<div class="services-grid-4">
  <?php foreach ($categories as $idx => $cat):
      $examples = json_decode((string)$cat['examples_json'], true) ?: [];
  ?>
    <div class="service-card" onclick="openServiceModal(<?= (int)$idx ?>)">
      <div class="service-card-icon">
        <?= ui_icon($cat['icon_key'], 'icon-lg') ?>
      </div>
      <h3><?= e($cat['name']) ?></h3>
      <p><?= e($cat['full_desc']) ?></p>
    </div>
  <?php endforeach; ?>
</div>

<!-- Modal Detail Layanan IT -->
<div class="modal-backdrop" id="serviceDetailModal">
  <div class="modal-card">
    <div class="modal-head">
      <div style="display:flex;align-items:center;gap:10px;">
        <span id="srvModalBadge" class="cat-icon-pill cat-theme-monitor"></span>
        <h3 id="srvModalTitle" style="margin:0;font-size:17px;"></h3>
      </div>
      <button type="button" class="modal-close" onclick="closeModal('serviceDetailModal')">&times;</button>
    </div>
    <p id="srvModalDesc" style="font-size:13.5px;color:#475569;line-height:1.6;margin:0 0 14px;"></p>

    <div style="background:#F8FAFC;border:1px solid #E2E8F0;border-radius:10px;padding:12px 14px;margin-bottom:14px;">
      <div style="font-size:11.5px;font-weight:700;color:#64748B;text-transform:uppercase;margin-bottom:4px;">Target SLA Penanganan</div>
      <div id="srvModalSla" style="font-size:13.5px;font-weight:700;color:#0D2456;"></div>
    </div>

    <div style="font-size:13px;font-weight:700;margin-bottom:8px;">Cakupan &amp; Contoh Kendala:</div>
    <ul id="srvModalExamples" style="margin:0;padding-left:18px;font-size:13px;color:#334155;line-height:1.7;"></ul>

    <div class="form-actions-end">
      <button type="button" class="btn-outline" onclick="closeModal('serviceDetailModal')">Tutup</button>
      <?php if ($user['role'] === 'pegawai'): ?>
        <a id="srvModalCreateBtn" href="<?= e(url('pages/buat_tiket.php')) ?>" class="btn-orange">+ Buat Tiket Layanan Ini</a>
      <?php endif; ?>
    </div>
  </div>
</div>

<script>
  const SERVICES_DATA = <?= json_encode(array_map(function ($c) {
      return [
          'slug' => $c['slug'],
          'name' => $c['name'],
          'full_desc' => $c['full_desc'],
          'sla_text' => $c['sla_text'],
          'examples' => json_decode((string)$c['examples_json'], true) ?: [],
          'create_url' => url('pages/buat_tiket.php?kategori=' . urlencode($c['slug'])),
          'icon_html' => ui_icon($c['icon_key'], 'icon-sm'),
          'theme' => 'cat-icon-pill cat-theme-' . $c['icon_key'],
      ];
  }, $categories), JSON_UNESCAPED_UNICODE) ?>;

  function openServiceModal(idx) {
    const s = SERVICES_DATA[idx];
    if (!s) return;
    document.getElementById('srvModalTitle').textContent = s.name;
    document.getElementById('srvModalDesc').textContent = s.full_desc;
    document.getElementById('srvModalSla').textContent = s.sla_text;
    const badge = document.getElementById('srvModalBadge');
    badge.className = s.theme;
    badge.innerHTML = s.icon_html;
    const ul = document.getElementById('srvModalExamples');
    ul.innerHTML = '';
    s.examples.forEach((ex) => {
      const li = document.createElement('li');
      li.textContent = ex;
      ul.appendChild(li);
    });
    const createBtn = document.getElementById('srvModalCreateBtn');
    if (createBtn) createBtn.href = s.create_url;
    openModal('serviceDetailModal');
  }
</script>

<?php render_layout_end();
