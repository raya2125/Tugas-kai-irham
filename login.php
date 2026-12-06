<?php
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/icons.php';

if (current_user()) {
    redirect('pages/dashboard.php');
}

$error = '';
$emailVal = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf()) {
        $error = 'Sesi formulir tidak valid. Silakan muat ulang halaman.';
    } else {
        $emailVal = trim((string)($_POST['email'] ?? ''));
        $password = (string)($_POST['password'] ?? '');
        $remember = !empty($_POST['remember']);

        if ($emailVal === '' || $password === '') {
            $error = 'Harap masukkan email dan kata sandi Anda.';
        } else {
            $res = attempt_login($emailVal, $password, $remember);
            if ($res['ok']) {
                redirect('pages/dashboard.php');
            }
            $error = $res['message'];
        }
    }
}

$bgImg = e(url('assets/img/login-bg.jpg'));
$styleUrl = e(url('assets/css/style.css?v=1'));
$kaiSvg = kai_logo_svg(32);
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Masuk - Monitoring Pemeliharaan Perangkat SI PT KAI Divre III Palembang</title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="<?= $styleUrl ?>">
</head>
<body class="login-body" style="background-image: url('<?= $bgImg ?>');">
  <div class="login-bg-overlay"></div>

  <div class="login-container">
    <!-- Left Brand Column -->
    <div class="login-brand-panel">
      <div class="login-logo-row">
        <span class="login-kai-badge"><?= $kaiSvg ?></span>
        <span class="login-sigap-title">SIM-TI</span>
      </div>
      <p class="login-subtitle-orange">Monitoring Pemeliharaan Perangkat Sistem Informasi</p>
      <div class="login-ornament" aria-hidden="true">
        <svg width="46" height="22" viewBox="0 0 46 22" fill="none" xmlns="http://www.w3.org/2000/svg">
          <rect x="6" y="4" width="14" height="14" rx="2" transform="rotate(45 13 11)" stroke="#F59E0B" stroke-width="2.2"/>
          <rect x="20" y="4" width="14" height="14" rx="2" transform="rotate(45 27 11)" stroke="#F59E0B" stroke-width="2.2"/>
        </svg>
      </div>
      <p class="login-desc">
        Platform berbasis web pada <strong>PT Kereta Api Indonesia (Persero) Divre III Palembang</strong> untuk memantau kondisi, penjadwalan, pelaporan, dan pemeliharaan perangkat sistem informasi secara terstruktur.
      </p>
    </div>

    <!-- Right Glassmorphism Card -->
    <div class="login-glass-card">
      <h1 class="login-card-title">Selamat Datang</h1>
      <p class="login-card-sub">Silakan masuk untuk mengakses Web Monitoring Pemeliharaan Perangkat Sistem Informasi PT KAI Divre III Palembang.</p>

      <?php if ($error !== ''): ?>
        <div class="login-error-box"><?= e($error) ?></div>
      <?php endif; ?>

      <form method="post" action="<?= e(url('login.php')) ?>">
        <?= csrf_field() ?>

        <div class="login-field">
          <label for="loginEmail">Email</label>
          <div class="login-input-wrap">
            <span class="login-input-icon"><?= ui_icon('mail', 'icon-sm') ?></span>
            <input type="email" id="loginEmail" name="email" value="<?= e($emailVal) ?>" placeholder="Masukkan email Anda" required>
          </div>
        </div>

        <div class="login-field">
          <label for="loginPassword">Kata Sandi</label>
          <div class="login-input-wrap">
            <span class="login-input-icon"><?= ui_icon('lock', 'icon-sm') ?></span>
            <input type="password" id="loginPassword" name="password" placeholder="Masukkan kata sandi Anda" required>
            <button type="button" class="login-eye-btn" id="togglePwBtn" aria-label="Tampilkan Kata Sandi">
              <?= ui_icon('eye', 'icon-sm') ?>
            </button>
          </div>
        </div>

        <div class="login-options">
          <label class="login-remember">
            <input type="checkbox" name="remember" value="1">
            <span>Ingat Saya</span>
          </label>
          <button type="button" class="login-forgot-link" onclick="document.getElementById('forgotModal').classList.add('open')">
            Lupa Kata Sandi?
          </button>
        </div>

        <button type="submit" class="login-submit-btn">
          <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="M15 3h4a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2h-4"/><polyline points="10 17 15 12 10 7"/><line x1="15" y1="12" x2="3" y2="12"/></svg>
          <span>MASUK</span>
        </button>
      </form>

      <!-- Akun Uji Cepat Peran Pegawai / Teknisi / Admin -->
      <div class="demo-accounts-bar">
        <div>Akun siap pakai (klik untuk isi otomatis):</div>
        <div class="demo-accounts-pills">
          <button type="button" class="demo-pill-btn" onclick="fillDemo('pegawai@kai.id','pegawai123')">Pegawai</button>
          <button type="button" class="demo-pill-btn" onclick="fillDemo('teknisi@kai.id','teknisi123')">Teknisi</button>
          <button type="button" class="demo-pill-btn" onclick="fillDemo('admin@kai.id','admin123')">Admin</button>
        </div>
      </div>

      <div class="login-card-footer">
        Monitoring Pemeliharaan Perangkat Sistem Informasi<br>
        &copy; 2026 PT KAI Divre III Palembang
      </div>
    </div>
  </div>

  <!-- Modal Lupa Kata Sandi -->
  <div class="modal-backdrop" id="forgotModal">
    <div class="modal-card">
      <div class="modal-head">
        <h3 style="margin:0;font-size:17px;">Lupa Kata Sandi?</h3>
        <button type="button" class="modal-close" onclick="document.getElementById('forgotModal').classList.remove('open')">&times;</button>
      </div>
      <p style="font-size:13.5px;color:#475569;line-height:1.6;margin:0 0 14px;">
        Untuk keamanan sistem internal PT KAI, reset kata sandi dilakukan melalui Admin TI atau Service Desk SIGAP dengan menyebutkan NIP dan email dinas Anda.
      </p>
      <div style="background:#F8FAFC;border:1px solid #E2E8F0;border-radius:10px;padding:12px 14px;font-size:13px;color:#0F172A;">
        <strong>Unit Sistem Informasi &mdash; PT KAI Divre III Palembang</strong><br>
        Ext. 4110 &bull; it-divre3@kai.id<br>
        Jam Layanan: Senin - Jumat, 08.00 - 17.00 WIB
      </div>
      <div style="margin-top:16px;text-align:right;">
        <button type="button" class="btn-navy" onclick="document.getElementById('forgotModal').classList.remove('open')">Mengerti</button>
      </div>
    </div>
  </div>

  <script>
    const pwInput = document.getElementById('loginPassword');
    const toggleBtn = document.getElementById('togglePwBtn');
    if (pwInput && toggleBtn) {
      toggleBtn.addEventListener('click', () => {
        pwInput.type = pwInput.type === 'password' ? 'text' : 'password';
      });
    }
    function fillDemo(email, pw) {
      document.getElementById('loginEmail').value = email;
      document.getElementById('loginPassword').value = pw;
    }
  </script>
</body>
</html>
