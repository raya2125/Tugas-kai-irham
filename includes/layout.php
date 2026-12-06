<?php
/**
 * Komponen Layout Utama KAI SIGAP (Sidebar, Header, Hero Banner, Footer)
 */

require_once __DIR__ . '/auth.php';
require_once __DIR__ . '/icons.php';

function nav_items_for_role(string $role): array
{
    if ($role === 'teknisi') {
        return [
            ['key' => 'dashboard', 'label' => 'Dashboard', 'href' => 'pages/dashboard.php', 'icon' => 'home'],
            ['key' => 'perangkat', 'label' => 'Monitoring Perangkat', 'href' => 'pages/perangkat.php', 'icon' => 'monitor'],
            ['key' => 'jadwal', 'label' => 'Jadwal Pemeliharaan', 'href' => 'pages/jadwal_pemeliharaan.php', 'icon' => 'calendar'],
            ['key' => 'tickets', 'label' => 'Daftar Tiket', 'href' => 'pages/daftar_tiket.php', 'icon' => 'doc'],
            ['key' => 'import', 'label' => 'Import Tiket', 'href' => 'pages/import_tiket.php', 'icon' => 'import'],
            ['key' => 'layanan', 'label' => 'Layanan IT', 'href' => 'pages/layanan_it.php', 'icon' => 'shield-check'],
            ['key' => 'panduan', 'label' => 'Panduan & Solusi', 'href' => 'pages/panduan.php', 'icon' => 'guide'],
            ['key' => 'pengumuman', 'label' => 'Pengumuman', 'href' => 'pages/pengumuman.php', 'icon' => 'megaphone'],
        ];
    }

    if ($role === 'admin') {
        return [
            ['key' => 'dashboard', 'label' => 'Dashboard', 'href' => 'pages/dashboard.php', 'icon' => 'home'],
            ['key' => 'perangkat', 'label' => 'Monitoring Perangkat', 'href' => 'pages/perangkat.php', 'icon' => 'monitor'],
            ['key' => 'jadwal', 'label' => 'Jadwal Pemeliharaan', 'href' => 'pages/jadwal_pemeliharaan.php', 'icon' => 'calendar'],
            ['key' => 'tickets', 'label' => 'Semua Tiket', 'href' => 'pages/semua_tiket.php', 'icon' => 'doc'],
            ['key' => 'riwayat', 'label' => 'Riwayat Tiket', 'href' => 'pages/riwayat_tiket.php', 'icon' => 'history'],
            ['key' => 'layanan', 'label' => 'Layanan IT', 'href' => 'pages/layanan_it.php', 'icon' => 'shield-check'],
            ['key' => 'panduan', 'label' => 'Panduan & Solusi', 'href' => 'pages/panduan.php', 'icon' => 'guide'],
            ['key' => 'pengumuman', 'label' => 'Pengumuman', 'href' => 'pages/pengumuman.php', 'icon' => 'megaphone'],
        ];
    }

    // Default: pegawai
    return [
        ['key' => 'dashboard', 'label' => 'Dashboard', 'href' => 'pages/dashboard.php', 'icon' => 'home'],
        ['key' => 'perangkat', 'label' => 'Monitoring Perangkat', 'href' => 'pages/perangkat.php', 'icon' => 'monitor'],
        ['key' => 'jadwal', 'label' => 'Jadwal Pemeliharaan', 'href' => 'pages/jadwal_pemeliharaan.php', 'icon' => 'calendar'],
        ['key' => 'buat_tiket', 'label' => 'Buat Tiket', 'href' => 'pages/buat_tiket.php', 'icon' => 'plus'],
        ['key' => 'tickets', 'label' => 'Tiket Saya', 'href' => 'pages/tiket_saya.php', 'icon' => 'doc'],
        ['key' => 'layanan', 'label' => 'Layanan IT', 'href' => 'pages/layanan_it.php', 'icon' => 'shield-check'],
        ['key' => 'panduan', 'label' => 'Panduan & Solusi', 'href' => 'pages/panduan.php', 'icon' => 'guide'],
        ['key' => 'pengumuman', 'label' => 'Pengumuman', 'href' => 'pages/pengumuman.php', 'icon' => 'megaphone'],
    ];
}

function search_target_for_role(string $role): string
{
    if ($role === 'teknisi') {
        return url('pages/daftar_tiket.php');
    }
    if ($role === 'admin') {
        return url('pages/semua_tiket.php');
    }
    return url('pages/tiket_saya.php');
}

function render_layout_start(string $pageTitle, string $activeNav = 'dashboard', string $searchValue = ''): void
{
    $user = require_login();
    $pdo = db();
    $role = $user['role'];
    $navItems = nav_items_for_role($role);
    $searchAction = search_target_for_role($role);

    $notifStmt = $pdo->prepare('SELECT * FROM notifications WHERE user_id = ? ORDER BY created_at DESC LIMIT 8');
    $notifStmt->execute([$user['id']]);
    $notifications = $notifStmt->fetchAll();

    $unreadCount = 0;
    foreach ($notifications as $n) {
        if ((int)$n['is_read'] === 0) {
            $unreadCount++;
        }
    }

    $flash = get_flash();
    $fullTitle = e($pageTitle) . ' - ' . APP_NAME;
    $sidebarTrainUrl = e(url('assets/img/sidebar-train.jpg'));
    $styleUrl = e(url('assets/css/style.css?v=1'));
    $dashboardUrl = e(url('pages/dashboard.php'));
    $kaiSvg = kai_logo_svg(22);
    $searchIcon = ui_icon('search', 'icon-sm');
    $bellIcon = ui_icon('bell', 'icon-md');
    $chevronDown = ui_icon('chevron-down', 'icon-xs');
    $logoutIcon = ui_icon('logout', 'icon-sm');
    $userIcon = ui_icon('user', 'icon-sm');
    $currentSearch = e($searchValue !== '' ? $searchValue : ($_GET['q'] ?? ''));

    echo <<<HTML
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>{$fullTitle}</title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="{$styleUrl}">
</head>
<body class="app-body">
  <div class="app-shell">
    <!-- Sidebar Backdrop (Mobile) -->
    <div class="sidebar-backdrop" id="sidebarBackdrop"></div>

    <!-- Sidebar -->
    <aside class="sidebar" id="appSidebar" style="--sidebar-bg-img: url('{$sidebarTrainUrl}');">
      <div class="sidebar-train-overlay"></div>
      <div class="sidebar-inner">
        <a href="{$dashboardUrl}" class="sidebar-brand">
          <div class="brand-top-row">
            <span class="kai-white-pill">{$kaiSvg}</span>
            <span class="brand-sigap-text">SIM-TI</span>
          </div>
          <div class="brand-subtitle">Monitoring Pemeliharaan Perangkat<br>Sistem Informasi &bull; Divre III Palembang</div>
        </a>

        <div class="sidebar-divider"></div>

        <nav class="sidebar-nav" aria-label="Navigasi Utama">
HTML;

    foreach ($navItems as $item) {
        $isActive = ($item['key'] === $activeNav);
        $cls = $isActive ? 'nav-item active' : 'nav-item';
        $href = e(url($item['href']));
        $icon = ui_icon($item['icon'], 'nav-icon');
        $label = e($item['label']);
        echo "<a href=\"{$href}\" class=\"{$cls}\">{$icon}<span>{$label}</span></a>\n";
    }

    $userName = e($user['name']);
    $userJabatan = e($user['jabatan']);
    $userInitial = e($user['avatar_initial']);
    $userUnit = e($user['unit_kerja']);
    $userEmail = e($user['email']);
    $logoutUrl = e(url('actions/logout.php'));
    $markReadUrl = e(url('actions/mark_notifications_read.php'));
    $csrfInput = csrf_field();

    echo <<<HTML
        </nav>
      </div>
    </aside>

    <!-- Main Area -->
    <div class="main-wrapper">
      <!-- Top Header -->
      <header class="topbar">
        <div class="topbar-left">
          <button type="button" class="mobile-menu-btn" id="mobileMenuBtn" aria-label="Buka Menu">
            <span></span><span></span><span></span>
          </button>
          <form action="{$searchAction}" method="get" class="topbar-search">
            <span class="search-icon-wrap">{$searchIcon}</span>
            <input type="text" name="q" value="{$currentSearch}" placeholder="Cari nomor tiket, judul, atau kata kunci..." autocomplete="off">
          </form>
        </div>

        <div class="topbar-right">
          <!-- Notifikasi -->
          <div class="dropdown-wrap" id="notifDropdownWrap">
            <button type="button" class="icon-circle-btn" id="notifBtn" aria-label="Notifikasi">
              {$bellIcon}
HTML;
    if ($unreadCount > 0) {
        echo '<span class="notif-dot" title="' . $unreadCount . ' belum dibaca"></span>';
    }
    echo <<<HTML
            </button>
            <div class="dropdown-menu notif-menu" id="notifMenu">
              <div class="dropdown-header">
                <div>
                  <strong>Notifikasi</strong>
                  <span class="notif-count-sub">{$unreadCount} belum dibaca</span>
                </div>
                <form action="{$markReadUrl}" method="post" style="margin:0;">
                  {$csrfInput}
                  <button type="submit" class="link-mini-btn">Tandai dibaca</button>
                </form>
              </div>
              <div class="notif-list">
HTML;

    if (empty($notifications)) {
        echo '<div class="notif-empty">Belum ada notifikasi terbaru.</div>';
    } else {
        foreach ($notifications as $n) {
            $nUnread = ((int)$n['is_read'] === 0) ? ' unread' : '';
            $nLink = e(url($n['link_url']));
            $nTitle = e($n['title']);
            $nMsg = e($n['message']);
            $nTime = e(format_indo_date($n['created_at'], 'short_time'));
            echo "<a href=\"{$nLink}\" class=\"notif-item{$nUnread}\">
                    <div class=\"notif-item-title\">{$nTitle}</div>
                    <div class=\"notif-item-msg\">{$nMsg}</div>
                    <div class=\"notif-item-time\">{$nTime}</div>
                  </a>";
        }
    }

    echo <<<HTML
              </div>
            </div>
          </div>

          <!-- Profil Pengguna -->
          <div class="dropdown-wrap" id="profileDropdownWrap">
            <button type="button" class="profile-trigger" id="profileBtn">
              <span class="avatar-circle">{$userInitial}</span>
              <span class="profile-meta">
                <span class="profile-name">{$userName}</span>
                <span class="profile-role">{$userJabatan}</span>
              </span>
              <span class="profile-caret">{$chevronDown}</span>
            </button>
            <div class="dropdown-menu profile-menu" id="profileMenu">
              <div class="profile-menu-head">
                <div class="avatar-circle lg">{$userInitial}</div>
                <div>
                  <div class="pm-name">{$userName}</div>
                  <div class="pm-email">{$userEmail}</div>
                  <div class="pm-unit">{$userUnit}</div>
                </div>
              </div>
              <div class="dropdown-divider"></div>
              <a href="{$logoutUrl}" class="dropdown-item danger">
                {$logoutIcon}
                <span>Keluar dari Sistem</span>
              </a>
            </div>
          </div>
        </div>
      </header>

      <!-- Page Content -->
      <main class="page-content">
HTML;

    if ($flash) {
        $fType = e($flash['type']);
        $fMsg = e($flash['message']);
        echo "<div class=\"alert-banner alert-{$fType}\" role=\"alert\">
                <span>{$fMsg}</span>
                <button type=\"button\" class=\"alert-close\" onclick=\"this.parentElement.remove()\">&times;</button>
              </div>";
    }
}

function render_hero_banner(string $title, string $subtitle, bool $showClock = false): void
{
    $heroImg = e(url('assets/img/hero-train.jpg'));
    $t = e($title);
    $s = e($subtitle);
    $dateStr = e(format_banner_date());
    $timeStr = e(date('H:i') . ' WIB');

    echo <<<HTML
<section class="hero-banner" style="background-image: url('{$heroImg}');">
  <div class="hero-gradient"></div>
  <div class="hero-text">
    <h1>{$t}</h1>
    <p>{$s}</p>
  </div>
HTML;
    if ($showClock) {
        echo <<<HTML
  <div class="hero-clock-box" id="heroClockBox">
    <div class="hero-clock-date" id="heroClockDate">{$dateStr}</div>
    <div class="hero-clock-time" id="heroClockTime">{$timeStr}</div>
  </div>
HTML;
    }
    echo "</section>\n";
}

function render_layout_end(): void
{
    $appJs = e(url('assets/js/app.js?v=1'));
    echo <<<HTML
      </main>
    </div>

    <!-- KAI Corner Diagonal Stripes Decoration (Bottom-Right) -->
    <div class="kai-corner-stripes" aria-hidden="true">
      <svg width="260" height="120" viewBox="0 0 260 120" fill="none" xmlns="http://www.w3.org/2000/svg">
        <polygon points="80,120 260,34 260,64 140,120" fill="#EE4B23"/>
        <polygon points="150,120 260,68 260,120" fill="#0B225B"/>
      </svg>
    </div>
  </div>

  <script src="{$appJs}"></script>
</body>
</html>
HTML;
}
