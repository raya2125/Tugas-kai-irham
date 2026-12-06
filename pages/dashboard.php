<?php
require_once dirname(__DIR__) . '/includes/layout.php';

$user = require_login();
$pdo = db();
$role = $user['role'];

// Ringkasan Monitoring Perangkat SI (untuk widget ringkas di Dashboard)
$devSummary = $pdo->query("
    SELECT
        COUNT(*) AS total,
        SUM(condition_status = 'normal') AS normal,
        SUM(condition_status IN ('perlu_pemeliharaan', 'dalam_perbaikan')) AS perhatian,
        SUM(condition_status = 'rusak') AS rusak
    FROM devices
")->fetch() ?: ['total' => 0, 'normal' => 0, 'perhatian' => 0, 'rusak' => 0];

render_layout_start('Dashboard', 'dashboard');

if ($role === 'pegawai'):
    // Ambil 7 kategori
    $cats = $pdo->query('SELECT * FROM categories ORDER BY sort_order ASC')->fetchAll();

    // Hitung statistik tiket milik pegawai ini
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

    $statusFilter = $_GET['status'] ?? 'semua';
    $whereSql = 't.user_id = ?';
    $params = [$user['id']];
    if (in_array($statusFilter, ['menunggu', 'diproses', 'selesai'], true)) {
        $whereSql .= ' AND t.status = ?';
        $params[] = $statusFilter;
    }

    $ticketStmt = $pdo->prepare("
        SELECT t.*, c.name AS category_name, c.icon_key AS category_icon
        FROM tickets t
        JOIN categories c ON c.id = t.category_id
        WHERE {$whereSql}
        ORDER BY t.created_at DESC
        LIMIT 5
    ");
    $ticketStmt->execute($params);
    $myTickets = $ticketStmt->fetchAll();

    // Pengumuman terbaru (2 item)
    $anns = $pdo->query('SELECT * FROM announcements ORDER BY is_latest DESC, announcement_date DESC LIMIT 2')->fetchAll();

    render_hero_banner(
        'Halo, ' . $user['name'] . '!',
        'Pantau dan ajukan pemeliharaan perangkat sistem informasi di lingkungan PT KAI Divre III Palembang.',
        true
    );
?>
    <!-- Laporkan Pemeliharaan atau Kendala Perangkat -->
    <section class="card">
      <div class="card-head">
        <div class="card-head-left">
          <span class="head-icon-box blue-soft"><?= ui_icon('shield-check', 'icon-md') ?></span>
          <div>
            <h2 class="card-title">Ajukan Pemeliharaan atau Perbaikan Perangkat</h2>
            <p class="card-sub">Pilih kategori perangkat sistem informasi untuk membuat tiket pemeliharaan baru</p>
          </div>
        </div>
      </div>

      <div class="cat-quick-grid">
        <?php foreach ($cats as $cat): ?>
          <a href="<?= e(url('pages/buat_tiket.php?kategori=' . urlencode($cat['slug']))) ?>" class="cat-quick-card">
            <div class="cat-quick-top">
              <span class="cat-icon-pill cat-theme-<?= e($cat['icon_key']) ?>">
                <?= ui_icon($cat['icon_key'], 'icon-sm') ?>
              </span>
              <span class="cat-chevron"><?= ui_icon('chevron-right', 'icon-xs') ?></span>
            </div>
            <div class="cat-quick-name"><?= e($cat['name']) ?></div>
            <div class="cat-quick-desc"><?= e($cat['short_desc']) ?></div>
          </a>
        <?php endforeach; ?>
      </div>
    </section>

    <!-- 2-Column Lower Grid -->
    <div class="dash-two-col">
      <!-- Left Column -->
      <div>
        <section class="card">
          <div class="card-head">
            <div class="card-head-left">
              <span class="head-icon-box blue-soft"><?= ui_icon('doc', 'icon-md') ?></span>
              <div>
                <h2 class="card-title">Tiket Saya</h2>
                <p class="card-sub">Pantau perkembangan laporan Anda</p>
              </div>
            </div>
            <a href="<?= e(url('pages/tiket_saya.php')) ?>" class="link-more">Lihat Semua <?= ui_icon('chevron-right', 'icon-xs') ?></a>
          </div>

          <div class="filter-tabs">
            <a href="<?= e(url('pages/dashboard.php?status=semua')) ?>" class="filter-tab <?= $statusFilter === 'semua' ? 'active' : '' ?>">
              Semua <span class="tab-count blue"><?= (int)$counts['total'] ?></span>
            </a>
            <a href="<?= e(url('pages/dashboard.php?status=menunggu')) ?>" class="filter-tab <?= $statusFilter === 'menunggu' ? 'active' : '' ?>">
              Terbuka <span class="tab-count blue"><?= (int)$counts['menunggu'] ?></span>
            </a>
            <a href="<?= e(url('pages/dashboard.php?status=diproses')) ?>" class="filter-tab <?= $statusFilter === 'diproses' ? 'active' : '' ?>">
              Diproses <span class="tab-count orange"><?= (int)$counts['diproses'] ?></span>
            </a>
            <a href="<?= e(url('pages/dashboard.php?status=selesai')) ?>" class="filter-tab <?= $statusFilter === 'selesai' ? 'active' : '' ?>">
              Selesai <span class="tab-count green"><?= (int)$counts['selesai'] ?></span>
            </a>
          </div>

          <div class="table-wrap">
            <table class="sigap-table">
              <thead>
                <tr>
                  <th>No. Tiket</th>
                  <th>Judul</th>
                  <th>Kategori</th>
                  <th>Status</th>
                  <th>Tanggal</th>
                </tr>
              </thead>
              <tbody>
                <?php if (empty($myTickets)): ?>
                  <tr><td colspan="5" style="text-align:center;color:#64748B;padding:24px;">Belum ada tiket pada kategori status ini.</td></tr>
                <?php else: ?>
                  <?php foreach ($myTickets as $tk): ?>
                    <tr onclick="window.location='<?= e(url('pages/tiket_detail.php?id=' . (int)$tk['id'])) ?>'">
                      <td><span class="ticket-num-bold"><?= e(truncate_text($tk['ticket_number'], 18)) ?></span></td>
                      <td><span class="ticket-title-bold"><?= e(truncate_text($tk['title'], 28)) ?></span></td>
                      <td>
                        <span class="cat-inline">
                          <?= ui_icon($tk['category_icon'], 'icon-xs') ?>
                          <span><?= e(truncate_text($tk['category_name'], 16)) ?></span>
                        </span>
                      </td>
                      <td>
                        <span class="status-dot-label <?= e(status_css_class($tk['status'])) ?>">
                          <span class="dot"></span>
                          <span><?= e(status_display_label($tk['status'], 'pegawai', true)) ?></span>
                        </span>
                      </td>
                      <td><span class="date-inline"><?= e(format_indo_date($tk['created_at'], 'short_time')) ?></span></td>
                    </tr>
                  <?php endforeach; ?>
                <?php endif; ?>
              </tbody>
            </table>
          </div>
        </section>

        <!-- Pengumuman Terbaru -->
        <section class="card">
          <div class="card-head">
            <div class="card-head-left">
              <span class="head-icon-box navy"><?= ui_icon('megaphone', 'icon-md') ?></span>
              <div>
                <h2 class="card-title">Pengumuman Terbaru</h2>
              </div>
            </div>
            <a href="<?= e(url('pages/pengumuman.php')) ?>" class="link-more">Lihat Semua <?= ui_icon('chevron-right', 'icon-xs') ?></a>
          </div>

          <div class="mini-ann-list">
            <?php foreach ($anns as $ann):
                $dotColor = $ann['type'] === 'Pemeliharaan' ? 'red' : ($ann['type'] === 'Layanan' ? 'green' : 'blue');
                $tagText = ((int)$ann['is_latest'] === 1) ? 'Hari ini' : $ann['type'];
            ?>
              <a href="<?= e(url('pages/pengumuman.php')) ?>" class="mini-ann-item">
                <span class="mini-ann-dot <?= $dotColor ?>"></span>
                <div>
                  <div class="mini-ann-title-row">
                    <span class="mini-ann-title"><?= e($ann['title']) ?></span>
                    <span class="mini-ann-tag"><?= e($tagText) ?></span>
                  </div>
                  <p class="mini-ann-desc"><?= e(truncate_text($ann['content'], 115)) ?></p>
                </div>
              </a>
            <?php endforeach; ?>
          </div>
        </section>
      </div>

      <!-- Right Column -->
      <div>
        <section class="card">
          <div class="card-head">
            <div class="card-head-left">
              <span class="head-icon-box blue-soft"><?= ui_icon('lightbulb', 'icon-md') ?></span>
              <div>
                <h2 class="card-title">Butuh Bantuan Cepat?</h2>
                <p class="card-sub">Solusi untuk kendala TI yang sering terjadi.</p>
              </div>
            </div>
          </div>

          <div class="quick-help-list">
            <a href="<?= e(url('pages/panduan.php?kategori=perangkat-komputer')) ?>" class="quick-help-item">
              <span class="quick-help-left"><span class="qh-icon"><?= ui_icon('monitor', 'icon-sm') ?></span> Pemeliharaan PC &amp; Monitor</span>
              <span class="cat-chevron"><?= ui_icon('chevron-right', 'icon-xs') ?></span>
            </a>
            <a href="<?= e(url('pages/panduan.php?kategori=jaringan-lan')) ?>" class="quick-help-item">
              <span class="quick-help-left"><span class="qh-icon"><?= ui_icon('network', 'icon-sm') ?></span> Inspeksi Jaringan &amp; Switch</span>
              <span class="cat-chevron"><?= ui_icon('chevron-right', 'icon-xs') ?></span>
            </a>
            <a href="<?= e(url('pages/panduan.php?kategori=printer-scanner')) ?>" class="quick-help-item">
              <span class="quick-help-left"><span class="qh-icon"><?= ui_icon('printer', 'icon-sm') ?></span> Printer &amp; Boarding Gate</span>
              <span class="cat-chevron"><?= ui_icon('chevron-right', 'icon-xs') ?></span>
            </a>
            <a href="<?= e(url('pages/panduan.php?kategori=ups-kelistrikan')) ?>" class="quick-help-item">
              <span class="quick-help-left"><span class="qh-icon"><?= ui_icon('clock', 'icon-sm') ?></span> UPS &amp; Daya Perangkat TI</span>
              <span class="cat-chevron"><?= ui_icon('chevron-right', 'icon-xs') ?></span>
            </a>
          </div>
        </section>

        <section class="card">
          <div class="card-head" style="margin-bottom: 14px;">
            <div class="card-head-left">
              <span class="head-icon-box gray-soft"><?= ui_icon('headset', 'icon-md') ?></span>
              <div>
                <h2 class="card-title">Butuh Dukungan Teknis?</h2>
                <p class="card-sub">Unit Sistem Informasi PT KAI Divre III Palembang siap membantu.</p>
              </div>
            </div>
          </div>
          <button type="button" class="btn-navy btn-block" onclick="openModal('contactItModal')">
            <?= ui_icon('chat', 'icon-sm') ?>
            <span>Hubungi Tim TI Divre III</span>
          </button>
          <p class="service-hours-note">Jam Layanan: Senin - Jumat, 08.00 - 17.00 WIB</p>
        </section>
      </div>
    </div>

    <!-- Modal Hubungi Tim TI Divre III -->
    <div class="modal-backdrop" id="contactItModal">
      <div class="modal-card">
        <div class="modal-head">
          <h3 style="margin:0;font-size:17px;">Hubungi Unit Sistem Informasi Divre III</h3>
          <button type="button" class="modal-close" onclick="closeModal('contactItModal')">&times;</button>
        </div>
        <p style="font-size:13.5px;color:#475569;line-height:1.6;margin:0 0 14px;">
          Untuk pencatatan riwayat pemeliharaan perangkat sistem informasi yang terukur, disarankan membuat tiket pemeliharaan atau menghubungi saluran resmi berikut:
        </p>
        <div style="background:#F8FAFC;border:1px solid #E2E8F0;border-radius:12px;padding:14px 16px;font-size:13.5px;line-height:1.8;">
          <div><strong>Unit Sistem Informasi:</strong> PT KAI (Persero) Divre III Palembang</div>
          <div><strong>Telepon / Ext.:</strong> Ext. 4110 / (0711) 512000</div>
          <div><strong>Email Resmi:</strong> it-divre3@kai.id</div>
          <div><strong>Jam Operasional:</strong> Senin - Jumat, 08.00 - 17.00 WIB</div>
        </div>
        <div class="form-actions-end">
          <button type="button" class="btn-outline" onclick="closeModal('contactItModal')">Tutup</button>
          <a href="<?= e(url('pages/buat_tiket.php')) ?>" class="btn-orange">+ Buat Tiket Sekarang</a>
        </div>
      </div>
    </div>

<?php elseif ($role === 'teknisi'):
    // Tiket yang menjadi tanggung jawab teknisi (utama atau pendamping via Import Tiket)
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

    $statusFilter = $_GET['status'] ?? 'semua';
    $whereSql = $baseCond;
    $params = [$user['id'], $user['id']];
    if (in_array($statusFilter, ['menunggu', 'diproses', 'selesai'], true)) {
        $whereSql .= ' AND t.status = ?';
        $params[] = $statusFilter;
    }

    $queueStmt = $pdo->prepare("
        SELECT t.*, c.name AS category_name, u.name AS reporter_name,
               CASE WHEN t.technician_id = ? THEN 'Teknisi utama' ELSE 'Teknisi pendamping' END AS tech_role_label
        FROM tickets t
        JOIN categories c ON c.id = t.category_id
        JOIN users u ON u.id = t.user_id
        WHERE {$whereSql}
        ORDER BY FIELD(t.status, 'menunggu', 'diproses', 'selesai'), t.created_at DESC
        LIMIT 8
    ");
    $queueStmt->execute(array_merge([$user['id']], $params));
    $queueTickets = $queueStmt->fetchAll();

    render_hero_banner(
        'Halo, ' . $user['name'] . '!',
        'Pantau, tangani, dan selesaikan pemeliharaan perangkat sistem informasi PT KAI Divre III Palembang.',
        true
    );
?>
    <div class="section-header-bar">
      <div>
        <h2>Penanganan Tiket</h2>
        <p>Kelola tiket yang menjadi tanggung jawab Anda.</p>
      </div>
      <div style="display:flex;gap:10px;flex-wrap:wrap;">
        <a href="<?= e(url('pages/daftar_tiket.php')) ?>" class="btn-outline">
          <?= ui_icon('list', 'icon-sm') ?>
          <span>Lihat Semua</span>
        </a>
        <a href="<?= e(url('pages/import_tiket.php')) ?>" class="btn-navy">
          <?= ui_icon('import', 'icon-sm') ?>
          <span>Import Tiket</span>
        </a>
      </div>
    </div>

    <div class="kpi-grid-4">
      <div class="kpi-card">
        <div>
          <div class="kpi-label">Total Penanganan</div>
          <div class="kpi-value"><?= (int)$counts['total'] ?></div>
          <div class="kpi-foot">Tiket yang menjadi tanggung jawab Anda.</div>
        </div>
        <span class="kpi-icon-right"><?= ui_icon('doc', 'icon-md') ?></span>
      </div>
      <div class="kpi-card highlight-orange">
        <div>
          <div class="kpi-label orange">Menunggu</div>
          <div class="kpi-value blue"><?= (int)$counts['menunggu'] ?></div>
          <div class="kpi-foot">Tiket yang belum ditangani.</div>
        </div>
        <span class="kpi-icon-right blue"><?= ui_icon('clock', 'icon-md') ?></span>
      </div>
      <div class="kpi-card">
        <div>
          <div class="kpi-label orange">Diproses</div>
          <div class="kpi-value blue"><?= (int)$counts['diproses'] ?></div>
          <div class="kpi-foot">Tiket yang sedang Anda tangani.</div>
        </div>
        <span class="kpi-icon-right orange"><?= ui_icon('wrench', 'icon-md') ?></span>
      </div>
      <div class="kpi-card">
        <div>
          <div class="kpi-label" style="color:#16A34A;">Selesai</div>
          <div class="kpi-value green"><?= (int)$counts['selesai'] ?></div>
          <div class="kpi-foot">Tiket yang telah selesai ditangani.</div>
        </div>
        <span class="kpi-icon-right green"><?= ui_icon('check-circle', 'icon-md') ?></span>
      </div>
    </div>

    <div class="dash-two-col">
      <!-- Antrian Penanganan -->
      <section class="card">
        <div class="card-head">
          <div>
            <h2 class="card-title">Antrian Penanganan</h2>
            <p class="card-sub">Tiket yang perlu ditangani oleh Anda.</p>
          </div>
          <a href="<?= e(url('pages/daftar_tiket.php')) ?>" class="link-more">Lihat Semua <?= ui_icon('chevron-right', 'icon-xs') ?></a>
        </div>

        <div class="filter-tabs">
          <a href="<?= e(url('pages/dashboard.php?status=semua')) ?>" class="filter-tab <?= $statusFilter === 'semua' ? 'active' : '' ?>">
            Semua <span class="tab-count blue"><?= (int)$counts['total'] ?></span>
          </a>
          <a href="<?= e(url('pages/dashboard.php?status=menunggu')) ?>" class="filter-tab <?= $statusFilter === 'menunggu' ? 'active' : '' ?>">
            Menunggu <span class="tab-count blue"><?= (int)$counts['menunggu'] ?></span>
          </a>
          <a href="<?= e(url('pages/dashboard.php?status=diproses')) ?>" class="filter-tab <?= $statusFilter === 'diproses' ? 'active' : '' ?>">
            Diproses <span class="tab-count orange"><?= (int)$counts['diproses'] ?></span>
          </a>
          <a href="<?= e(url('pages/dashboard.php?status=selesai')) ?>" class="filter-tab <?= $statusFilter === 'selesai' ? 'active' : '' ?>">
            Selesai <span class="tab-count green"><?= (int)$counts['selesai'] ?></span>
          </a>
        </div>

        <div class="table-wrap">
          <table class="sigap-table">
            <thead>
              <tr>
                <th>NO. TIKET</th>
                <th>PERMASALAHAN</th>
                <th>PELAPOR</th>
                <th>STATUS</th>
                <th>TANGGAL</th>
              </tr>
            </thead>
            <tbody>
              <?php if (empty($queueTickets)): ?>
                <tr><td colspan="5" style="text-align:center;color:#64748B;padding:24px;">Tidak ada tiket pada status ini.</td></tr>
              <?php else: ?>
                <?php foreach ($queueTickets as $tk): ?>
                  <tr onclick="window.location='<?= e(url('pages/tiket_detail.php?id=' . (int)$tk['id'])) ?>'">
                    <td>
                      <div class="ticket-num-bold"><?= e(truncate_text($tk['ticket_number'], 18)) ?></div>
                      <div class="ticket-sub-role"><?= e($tk['tech_role_label']) ?></div>
                    </td>
                    <td>
                      <div class="ticket-title-bold"><?= e(truncate_text($tk['title'], 28)) ?></div>
                      <div class="ticket-sub-meta"><?= e($tk['category_name']) ?> &bull; <?= e(format_indo_date($tk['created_at'], 'short_time')) ?></div>
                    </td>
                    <td><?= e($tk['reporter_name']) ?></td>
                    <td>
                      <span class="status-dot-label <?= e(status_css_class($tk['status'])) ?>">
                        <span class="dot"></span>
                        <span><?= e(status_display_label($tk['status'], 'teknisi', true)) ?></span>
                      </span>
                    </td>
                    <td><?= e(format_indo_date($tk['created_at'], 'short')) ?></td>
                  </tr>
                <?php endforeach; ?>
              <?php endif; ?>
            </tbody>
          </table>
        </div>
      </section>

      <!-- Right Column -->
      <div>
        <section class="card">
          <div class="card-head" style="margin-bottom: 14px;">
            <div>
              <h2 class="card-title">Ringkasan Pekerjaan</h2>
              <p class="card-sub">Kondisi tiket Anda.</p>
            </div>
          </div>

          <div class="summary-list">
            <div class="summary-row">
              <div class="summary-left">
                <span class="summary-dot" style="background:#2563EB;"></span>
                <div>
                  <div class="summary-name">Menunggu</div>
                  <div class="summary-sub">Belum ditangani</div>
                </div>
              </div>
              <span class="summary-count" style="color:#2563EB;"><?= (int)$counts['menunggu'] ?></span>
            </div>
            <div class="summary-row">
              <div class="summary-left">
                <span class="summary-dot" style="background:#EA580C;"></span>
                <div>
                  <div class="summary-name">Diproses</div>
                  <div class="summary-sub">Sedang ditangani</div>
                </div>
              </div>
              <span class="summary-count" style="color:#EA580C;"><?= (int)$counts['diproses'] ?></span>
            </div>
            <div class="summary-row">
              <div class="summary-left">
                <span class="summary-dot" style="background:#16A34A;"></span>
                <div>
                  <div class="summary-name">Selesai</div>
                  <div class="summary-sub">Penanganan selesai</div>
                </div>
              </div>
              <span class="summary-count" style="color:#16A34A;"><?= (int)$counts['selesai'] ?></span>
            </div>
          </div>
        </section>

        <section class="card">
          <div class="card-head" style="margin-bottom: 10px;">
            <h2 class="card-title">Aksi Teknisi</h2>
          </div>
          <div class="quick-help-list">
            <a href="<?= e(url('pages/daftar_tiket.php')) ?>" class="quick-help-item">
              <span class="quick-help-left"><span class="qh-icon"><?= ui_icon('doc', 'icon-sm') ?></span> Semua Tiket</span>
              <span class="cat-chevron"><?= ui_icon('chevron-right', 'icon-xs') ?></span>
            </a>
            <a href="<?= e(url('pages/import_tiket.php')) ?>" class="quick-help-item">
              <span class="quick-help-left"><span class="qh-icon" style="color:#EA580C;"><?= ui_icon('import', 'icon-sm') ?></span> Import Tiket</span>
              <span class="cat-chevron"><?= ui_icon('chevron-right', 'icon-xs') ?></span>
            </a>
            <a href="<?= e(url('pages/layanan_it.php')) ?>" class="quick-help-item">
              <span class="quick-help-left"><span class="qh-icon"><?= ui_icon('monitor', 'icon-sm') ?></span> Layanan IT</span>
              <span class="cat-chevron"><?= ui_icon('chevron-right', 'icon-xs') ?></span>
            </a>
            <a href="<?= e(url('pages/panduan.php')) ?>" class="quick-help-item">
              <span class="quick-help-left"><span class="qh-icon"><?= ui_icon('guide', 'icon-sm') ?></span> Panduan &amp; Solusi</span>
              <span class="cat-chevron"><?= ui_icon('chevron-right', 'icon-xs') ?></span>
            </a>
          </div>
        </section>
      </div>
    </div>

<?php else: // ADMIN DASHBOARD (Page 16)
    $stats = $pdo->query("
        SELECT
            COUNT(*) AS total,
            SUM(status = 'menunggu') AS menunggu,
            SUM(status = 'diproses') AS diproses,
            SUM(status = 'selesai') AS selesai,
            SUM(priority = 'tinggi') AS p_tinggi,
            SUM(priority = 'sedang') AS p_sedang,
            SUM(priority = 'rendah') AS p_rendah
        FROM tickets
    ")->fetch();

    $total = max(0, (int)($stats['total'] ?? 0));
    $menunggu = (int)($stats['menunggu'] ?? 0);
    $diproses = (int)($stats['diproses'] ?? 0);
    $selesai = (int)($stats['selesai'] ?? 0);

    $pTinggi = (int)($stats['p_tinggi'] ?? 0);
    $pSedang = (int)($stats['p_sedang'] ?? 0);
    $pRendah = (int)($stats['p_rendah'] ?? 0);

    $devStats = $pdo->query("
        SELECT
            COUNT(*) AS total,
            SUM(condition_status = 'normal') AS normal,
            SUM(condition_status = 'perlu_pemeliharaan') AS perlu,
            SUM(condition_status = 'dalam_perbaikan') AS perbaikan,
            SUM(condition_status = 'rusak') AS rusak
        FROM devices
    ")->fetch() ?: ['total' => 0, 'normal' => 0, 'perlu' => 0, 'perbaikan' => 0, 'rusak' => 0];

    $pct = fn(int $v) => $total > 0 ? round(($v / $total) * 100) : 0;
    $pctMenunggu = $pct($menunggu);
    $pctDiproses = $pct($diproses);
    $pctSelesai = $pct($selesai);

    $pctTinggi = $pct($pTinggi);
    $pctSedang = $pct($pSedang);
    $pctRendah = $pct($pRendah);

    // SVG Donut Ring calculation (radius 54 => circumference ~ 339.292)
    $r = 54;
    $circ = 2 * M_PI * $r;
    $segTinggi = $total > 0 ? ($pTinggi / $total) * $circ : 0;
    $segSedang = $total > 0 ? ($pSedang / $total) * $circ : 0;
    $segRendah = $total > 0 ? ($pRendah / $total) * $circ : 0;

    render_hero_banner(
        'Halo, ' . $user['name'] . '!',
        'Kelola, pantau, dan kendalikan monitoring pemeliharaan perangkat sistem informasi PT KAI Divre III Palembang.',
        true
    );
?>
    <!-- Ringkasan Monitoring Perangkat SI (Divre III Palembang) -->
    <section class="info-callout-card">
      <div class="info-callout-left">
        <span class="info-circle-icon"><?= ui_icon('monitor', 'icon-md') ?></span>
        <div>
          <h2 class="card-title">Status Monitoring Perangkat Sistem Informasi (<?= (int)$devSummary['total'] ?> Unit)</h2>
          <p class="card-sub" style="margin-top:4px;">
            <strong style="color:#16A34A;"><?= (int)$devSummary['normal'] ?> Normal</strong> &bull;
            <strong style="color:#EA580C;"><?= (int)$devSummary['perhatian'] ?> Perlu Pemeliharaan / Perbaikan</strong> &bull;
            <strong style="color:#DC2626;"><?= (int)$devSummary['rusak'] ?> Rusak</strong>
          </p>
        </div>
      </div>
      <div style="display:flex;gap:8px;flex-wrap:wrap;">
        <a href="<?= e(url('pages/perangkat.php')) ?>" class="btn-outline" style="white-space:nowrap;">Monitoring Perangkat</a>
        <a href="<?= e(url('pages/jadwal_pemeliharaan.php')) ?>" class="btn-navy" style="white-space:nowrap;">Jadwal Pemeliharaan</a>
      </div>
    </section>
    <div class="kpi-grid-4">
      <div class="kpi-card">
        <div>
          <div class="kpi-label">Total Tiket</div>
          <div class="kpi-value"><?= $total ?></div>
          <div class="kpi-foot">Seluruh tiket dalam sistem</div>
        </div>
        <span class="kpi-icon-right"><?= ui_icon('doc', 'icon-md') ?></span>
      </div>
      <div class="kpi-card highlight-orange">
        <div>
          <div class="kpi-label orange">Menunggu</div>
          <div class="kpi-value" style="color:#EA580C;"><?= $menunggu ?></div>
          <div class="kpi-foot">Menunggu penanganan</div>
        </div>
        <span class="kpi-icon-right orange"><?= ui_icon('clock', 'icon-md') ?></span>
      </div>
      <div class="kpi-card">
        <div>
          <div class="kpi-label" style="color:#2563EB;">Diproses</div>
          <div class="kpi-value blue"><?= $diproses ?></div>
          <div class="kpi-foot">Sedang ditangani</div>
        </div>
        <span class="kpi-icon-right blue"><?= ui_icon('history', 'icon-md') ?></span>
      </div>
      <div class="kpi-card">
        <div>
          <div class="kpi-label" style="color:#16A34A;">Selesai</div>
          <div class="kpi-value green"><?= $selesai ?></div>
          <div class="kpi-foot">Tiket yang telah selesai</div>
        </div>
        <span class="kpi-icon-right green"><?= ui_icon('check-circle', 'icon-md') ?></span>
      </div>
    </div>

    <div class="analytics-grid">
      <!-- Statistik Status Tiket -->
      <section class="card">
        <div class="card-head">
          <div class="card-head-left">
            <span class="head-icon-box gray-soft"><?= ui_icon('chart-bar', 'icon-md') ?></span>
            <div>
              <h2 class="card-title">Statistik Status Tiket</h2>
              <p class="card-sub">Perbandingan jumlah tiket berdasarkan status</p>
            </div>
          </div>
        </div>

        <div class="status-bar-list">
          <div>
            <div class="status-bar-top">
              <span class="status-bar-name"><span class="summary-dot" style="background:#EF4444;"></span> Menunggu</span>
              <span class="status-bar-metrics"><span class="status-bar-pct"><?= $pctMenunggu ?>%</span> <span class="status-bar-cnt"><?= $menunggu ?></span></span>
            </div>
            <div class="progress-track"><div class="progress-fill orange" style="width: <?= $pctMenunggu ?>%;"></div></div>
          </div>

          <div>
            <div class="status-bar-top">
              <span class="status-bar-name"><span class="summary-dot" style="background:#2563EB;"></span> Diproses</span>
              <span class="status-bar-metrics"><span class="status-bar-pct"><?= $pctDiproses ?>%</span> <span class="status-bar-cnt"><?= $diproses ?></span></span>
            </div>
            <div class="progress-track"><div class="progress-fill blue" style="width: <?= $pctDiproses ?>%;"></div></div>
          </div>

          <div>
            <div class="status-bar-top">
              <span class="status-bar-name"><span class="summary-dot" style="background:#22C55E;"></span> Selesai</span>
              <span class="status-bar-metrics"><span class="status-bar-pct"><?= $pctSelesai ?>%</span> <span class="status-bar-cnt"><?= $selesai ?></span></span>
            </div>
            <div class="progress-track"><div class="progress-fill green" style="width: <?= $pctSelesai ?>%;"></div></div>
          </div>
        </div>
      </section>

      <!-- Tiket Berdasarkan Prioritas -->
      <section class="card">
        <div class="card-head">
          <div class="card-head-left">
            <span class="head-icon-box gray-soft"><?= ui_icon('pie-chart', 'icon-md') ?></span>
            <div>
              <h2 class="card-title">Tiket Berdasarkan Prioritas</h2>
              <p class="card-sub">Distribusi tingkat prioritas tiket</p>
            </div>
          </div>
          <a href="<?= e(url('pages/semua_tiket.php')) ?>" class="link-more">Lihat Semua &rarr;</a>
        </div>

        <div class="donut-wrap">
          <div class="donut-chart-box">
            <svg width="165" height="165" viewBox="0 0 150 150" style="transform: rotate(-90deg);">
              <circle cx="75" cy="75" r="<?= $r ?>" fill="none" stroke="#F1F5F9" stroke-width="24"></circle>
              <?php if ($total > 0): ?>
                <circle cx="75" cy="75" r="<?= $r ?>" fill="none" stroke="#EF4444" stroke-width="24"
                        stroke-dasharray="<?= number_format($segTinggi, 2, '.', '') ?> <?= number_format($circ, 2, '.', '') ?>"
                        stroke-dashoffset="0"></circle>
                <circle cx="75" cy="75" r="<?= $r ?>" fill="none" stroke="#F97316" stroke-width="24"
                        stroke-dasharray="<?= number_format($segSedang, 2, '.', '') ?> <?= number_format($circ, 2, '.', '') ?>"
                        stroke-dashoffset="-<?= number_format($segTinggi, 2, '.', '') ?>"></circle>
                <circle cx="75" cy="75" r="<?= $r ?>" fill="none" stroke="#22C55E" stroke-width="24"
                        stroke-dasharray="<?= number_format($segRendah, 2, '.', '') ?> <?= number_format($circ, 2, '.', '') ?>"
                        stroke-dashoffset="-<?= number_format($segTinggi + $segSedang, 2, '.', '') ?>"></circle>
              <?php endif; ?>
            </svg>
            <div class="donut-center-label">
              <div class="donut-center-num"><?= $total ?></div>
              <div class="donut-center-text">Tiket</div>
            </div>
          </div>

          <div class="donut-legend">
            <div class="donut-legend-row">
              <span class="donut-legend-left"><span class="summary-dot" style="background:#EF4444;"></span> Tinggi</span>
              <div class="donut-legend-right">
                <strong><?= $pTinggi ?></strong>
                <span><?= $pctTinggi ?>%</span>
              </div>
            </div>
            <div class="donut-legend-row">
              <span class="donut-legend-left"><span class="summary-dot" style="background:#F97316;"></span> Sedang</span>
              <div class="donut-legend-right">
                <strong><?= $pSedang ?></strong>
                <span><?= $pctSedang ?>%</span>
              </div>
            </div>
            <div class="donut-legend-row">
              <span class="donut-legend-left"><span class="summary-dot" style="background:#22C55E;"></span> Rendah</span>
              <div class="donut-legend-right">
                <strong><?= $pRendah ?></strong>
                <span><?= $pctRendah ?>%</span>
              </div>
            </div>
          </div>
        </div>
      </section>
    </div>

    <!-- Ringkasan Monitoring Kesehatan Perangkat SI Divre III -->
    <section class="card" style="margin-top:20px;">
      <div class="card-head">
        <div class="card-head-left">
          <span class="head-icon-box blue-soft"><?= ui_icon('monitor', 'icon-md') ?></span>
          <div>
            <h2 class="card-title">Ringkasan Monitoring Perangkat Sistem Informasi (<?= (int)$devStats['total'] ?> Unit)</h2>
            <p class="card-sub">Status kesehatan perangkat TI lintas stasiun PT KAI Divre III Palembang</p>
          </div>
        </div>
        <div style="display:flex;gap:8px;flex-wrap:wrap;">
          <a href="<?= e(url('pages/jadwal_pemeliharaan.php')) ?>" class="btn-outline" style="padding:7px 13px;font-size:12.5px;">Jadwal Pemeliharaan</a>
          <a href="<?= e(url('pages/perangkat.php')) ?>" class="btn-navy" style="padding:7px 14px;font-size:12.5px;">Kelola Perangkat &rarr;</a>
        </div>
      </div>
      <div class="kpi-grid-4" style="margin-bottom:0;">
        <div class="kpi-card" style="box-shadow:none;">
          <div>
            <div class="kpi-label" style="color:#16A34A;">Normal</div>
            <div class="kpi-value green"><?= (int)$devStats['normal'] ?></div>
            <div class="kpi-foot">Perangkat beroperasi normal</div>
          </div>
        </div>
        <div class="kpi-card highlight-orange" style="box-shadow:none;">
          <div>
            <div class="kpi-label orange">Perlu Pemeliharaan</div>
            <div class="kpi-value" style="color:#EA580C;"><?= (int)$devStats['perlu'] ?></div>
            <div class="kpi-foot">Jadwal rawat / perhatian</div>
          </div>
        </div>
        <div class="kpi-card" style="box-shadow:none;">
          <div>
            <div class="kpi-label" style="color:#2563EB;">Dalam Perbaikan</div>
            <div class="kpi-value blue"><?= (int)$devStats['perbaikan'] ?></div>
            <div class="kpi-foot">Sedang ditangani teknisi</div>
          </div>
        </div>
        <div class="kpi-card" style="box-shadow:none;">
          <div>
            <div class="kpi-label" style="color:#DC2626;">Rusak</div>
            <div class="kpi-value" style="color:#DC2626;"><?= (int)$devStats['rusak'] ?></div>
            <div class="kpi-foot">Butuh penggantian / perbaikan</div>
          </div>
        </div>
      </div>
    </section>

<?php endif;

render_layout_end();
