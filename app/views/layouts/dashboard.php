<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title><?= e($pageTitle ?? 'Dashboard — AmanahFund') ?></title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Poppins:wght@600;700&display=swap" rel="stylesheet">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
  <link href="<?= e(asset('assets/css/style.css')) ?>" rel="stylesheet">
</head>
<body>

<div class="af-sidebar-backdrop" id="afSidebarBackdrop"></div>

<div class="af-dashboard-wrapper">
  <!-- Sidebar -->
  <aside class="af-sidebar" id="afSidebar">
    <a class="af-brand px-2 mb-4" href="<?= e(url('/')) ?>">
      <span class="af-brand-icon"><i class="bi bi-shield-check"></i></span>
      <span>Amanah<span class="text-emerald">Fund</span></span>
    </a>

    <?php $isAdmin = Security::isAdminRole($currentUser['role'] ?? ''); ?>

    <?php if ($isAdmin): ?>
      <div class="af-sidebar-section">Panel Pengurus DKM</div>
      <a class="af-sidebar-link <?= ($activeMenu ?? '') === 'admin_dashboard' ? 'active' : '' ?>" href="<?= e(url('/admin/dashboard')) ?>">
        <i class="bi bi-grid-1x2"></i> Dashboard Admin
      </a>
      <a class="af-sidebar-link <?= ($activeMenu ?? '') === 'admin_programs' ? 'active' : '' ?>" href="<?= e(url('/admin/programs')) ?>">
        <i class="bi bi-collection"></i> Program Donasi
      </a>
      <a class="af-sidebar-link <?= ($activeMenu ?? '') === 'admin_transactions' ? 'active' : '' ?>" href="<?= e(url('/admin/transactions')) ?>">
        <i class="bi bi-receipt-cutoff"></i> Transaksi &amp; Verifikasi
      </a>
      <a class="af-sidebar-link <?= ($activeMenu ?? '') === 'admin_distributions' ? 'active' : '' ?>" href="<?= e(url('/admin/distributions')) ?>">
        <i class="bi bi-box2-heart"></i> Penyaluran Dana
      </a>

      <div class="af-sidebar-section">Tata Kelola &amp; Privasi</div>
      <?php if (Security::isSuperAdmin()): ?>
        <a class="af-sidebar-link <?= ($activeMenu ?? '') === 'admin_privacy' ? 'active' : '' ?>" href="<?= e(url('/admin/privacy-requests')) ?>">
          <i class="bi bi-user-check bi-person-lock"></i> Permintaan Privasi
        </a>
        <a class="af-sidebar-link <?= ($activeMenu ?? '') === 'admin_encryption' ? 'active' : '' ?>" href="<?= e(url('/admin/encryption')) ?>">
          <i class="bi bi-key"></i> Modul Enkripsi E2EE
        </a>
      <?php endif; ?>
      <a class="af-sidebar-link <?= ($activeMenu ?? '') === 'admin_audit' ? 'active' : '' ?>" href="<?= e(url('/admin/audit-logs')) ?>">
        <i class="bi bi-journal-text"></i> Audit Log
      </a>
      <a class="af-sidebar-link <?= ($activeMenu ?? '') === 'privacy' ? 'active' : '' ?>" href="<?= e(url('/privacy-center')) ?>">
        <i class="bi bi-shield-lock"></i> Privacy Center
      </a>
      <a class="af-sidebar-link <?= ($activeMenu ?? '') === 'admin_profile' ? 'active' : '' ?>" href="<?= e(url('/admin/profil')) ?>">
        <i class="bi bi-person-circle"></i> Profil Pengurus
      </a>
    <?php else: ?>
      <div class="af-sidebar-section">Area Donatur</div>
      <a class="af-sidebar-link <?= ($activeMenu ?? '') === 'dashboard' ? 'active' : '' ?>" href="<?= e(url('/donatur/dashboard')) ?>">
        <i class="bi bi-grid-1x2"></i> Dashboard Saya
      </a>
      <a class="af-sidebar-link <?= ($activeMenu ?? '') === 'donate' ? 'active' : '' ?>" href="<?= e(url('/donatur/donasi')) ?>">
        <i class="bi bi-heart-fill"></i> Mulai Berdonasi
      </a>
      <a class="af-sidebar-link <?= ($activeMenu ?? '') === 'history' ? 'active' : '' ?>" href="<?= e(url('/donatur/riwayat')) ?>">
        <i class="bi bi-clock-history"></i> Riwayat Donasi
      </a>

      <div class="af-sidebar-section">Privasi &amp; Akun</div>
      <a class="af-sidebar-link <?= ($activeMenu ?? '') === 'privacy' ? 'active' : '' ?>" href="<?= e(url('/privacy-center')) ?>">
        <i class="bi bi-shield-lock"></i> Privacy Center
      </a>
      <a class="af-sidebar-link <?= ($activeMenu ?? '') === 'profile' ? 'active' : '' ?>" href="<?= e(url('/donatur/profil')) ?>">
        <i class="bi bi-person-circle"></i> Profil Saya
      </a>
    <?php endif; ?>

    <div class="af-sidebar-section">Halaman Publik</div>
    <a class="af-sidebar-link" href="<?= e(url('/programs')) ?>">
      <i class="bi bi-compass"></i> Jelajahi Program
    </a>
    <a class="af-sidebar-link" href="<?= e(url('/transparansi')) ?>">
      <i class="bi bi-bar-chart-line"></i> Transparansi Kas
    </a>

    <div class="mt-auto pt-3 border-top">
      <form method="POST" action="<?= e(url('/logout')) ?>">
        <?= Security::csrfField() ?>
        <button type="submit" class="btn btn-outline-danger w-100 rounded-3 btn-sm py-2">
          <i class="bi bi-box-arrow-right me-1"></i> Keluar
        </button>
      </form>
    </div>
  </aside>

  <!-- Main Area -->
  <div class="af-main-content">
    <header class="af-topbar">
      <div class="d-flex align-items-center gap-3">
        <button class="btn btn-light border d-lg-none" type="button" id="sidebarToggleBtn" aria-label="Buka menu">
          <i class="bi bi-list fs-5"></i>
        </button>
        <div>
          <span class="fw-semibold text-dark d-block" style="font-size: 0.98rem;"><?= e(explode(' — ', $pageTitle ?? 'Dashboard')[0]) ?></span>
          <span class="text-secondary small d-none d-sm-inline"><?= e(roleLabel($currentUser['role'] ?? 'donor')) ?></span>
        </div>
      </div>

      <div class="d-flex align-items-center gap-2">
        <span class="badge bg-soft-green d-none d-md-inline-flex align-items-center gap-1 py-2 px-3 rounded-pill">
          <i class="bi bi-shield-check"></i> <?= e($currentUser['name'] ?? '') ?>
        </span>
      </div>
    </header>

    <!-- Toast Notification -->
    <div id="afToastContainer" class="toast-container position-fixed top-0 end-0 p-3" style="z-index: 1090;">
      <?php if (!empty($flash)): ?>
        <?php
          $toastColors = [
            'success' => 'text-bg-success',
            'danger'  => 'text-bg-danger',
            'warning' => 'text-bg-warning',
            'info'    => 'text-bg-primary',
          ];
          $tClass = $toastColors[$flash['type']] ?? 'text-bg-dark';
        ?>
        <div class="toast af-auto-toast align-items-center <?= e($tClass) ?> border-0 shadow" role="alert" aria-live="assertive" aria-atomic="true">
          <div class="d-flex">
            <div class="toast-body"><?= e($flash['message']) ?></div>
            <button type="button" class="btn-close btn-close-white me-2 m-auto" data-bs-dismiss="toast" aria-label="Tutup"></button>
          </div>
        </div>
      <?php endif; ?>
    </div>

    <div class="af-page-body">
      <?php if (!empty($flash)): ?>
        <div class="alert alert-<?= e($flash['type'] === 'danger' ? 'danger' : ($flash['type'] === 'warning' ? 'warning' : ($flash['type'] === 'info' ? 'info' : 'success'))) ?> alert-dismissible fade show rounded-3 border-0 shadow-sm mb-4" role="alert">
          <?= e($flash['message']) ?>
          <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Tutup"></button>
        </div>
      <?php endif; ?>

      <?= $content ?>
    </div>
  </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="<?= e(asset('assets/js/app.js')) ?>"></script>
<?php if (!empty($extraScripts)) echo $extraScripts; ?>
</body>
</html>
