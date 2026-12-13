<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title><?= e($pageTitle ?? 'AmanahFund') ?></title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Poppins:wght@600;700&display=swap" rel="stylesheet">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
  <link href="<?= e(asset('assets/css/style.css')) ?>" rel="stylesheet">
</head>
<body class="d-flex flex-column min-vh-100">

<nav class="navbar navbar-expand-lg af-navbar sticky-top">
  <div class="container">
    <a class="af-brand" href="<?= e(url('/')) ?>">
      <span class="af-brand-icon"><i class="bi bi-shield-check"></i></span>
      <span>Amanah<span class="text-emerald">Fund</span></span>
    </a>

    <button class="navbar-toggler border-0" type="button" data-bs-toggle="collapse" data-bs-target="#publicNavbar" aria-controls="publicNavbar" aria-expanded="false" aria-label="Toggle navigation">
      <span class="navbar-toggler-icon"></span>
    </button>

    <div class="collapse navbar-collapse" id="publicNavbar">
      <ul class="navbar-nav mx-auto mb-2 mb-lg-0 gap-lg-1">
        <li class="nav-item">
          <a class="nav-link <?= ($activeNav ?? '') === 'home' ? 'active' : '' ?>" href="<?= e(url('/')) ?>">Beranda</a>
        </li>
        <li class="nav-item">
          <a class="nav-link <?= ($activeNav ?? '') === 'programs' ? 'active' : '' ?>" href="<?= e(url('/programs')) ?>">Program Donasi</a>
        </li>
        <li class="nav-item">
          <a class="nav-link <?= ($activeNav ?? '') === 'transparency' ? 'active' : '' ?>" href="<?= e(url('/transparansi')) ?>">Transparansi</a>
        </li>
        <li class="nav-item">
          <a class="nav-link <?= ($activeNav ?? '') === 'ethics' ? 'active' : '' ?>" href="<?= e(url('/etika-privasi')) ?>">Etika &amp; Privasi</a>
        </li>
      </ul>

      <div class="d-flex align-items-center gap-2">
        <?php if (!empty($currentUser)): ?>
          <?php $dashUrl = Security::isAdminRole($currentUser['role']) ? '/admin/dashboard' : '/donatur/dashboard'; ?>
          <a href="<?= e(url($dashUrl)) ?>" class="btn btn-af-primary btn-sm px-3">
            <i class="bi bi-speedometer2 me-1"></i> Dashboard
          </a>
        <?php else: ?>
          <a href="<?= e(url('/login')) ?>" class="btn btn-af-outline btn-sm px-3">Masuk</a>
          <a href="<?= e(url('/register')) ?>" class="btn btn-af-primary btn-sm px-3">Daftar Donatur</a>
        <?php endif; ?>
      </div>
    </div>
  </div>
</nav>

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

<main class="flex-grow-1">
  <?= $content ?>
</main>

<footer class="af-footer">
  <div class="container">
    <div class="row g-4 align-items-start">
      <div class="col-lg-5">
        <div class="af-brand mb-2">
          <span class="af-brand-icon"><i class="bi bi-shield-check"></i></span>
          <span>Amanah<span class="text-emerald">Fund</span></span>
        </div>
        <p class="text-secondary small mb-2">
          Aplikasi pengelolaan donasi masjid berbasis <strong>Privacy by Design</strong> dan prinsip <strong>Digital Amanah</strong> untuk menjaga kehormatan donatur serta akuntabilitas kas masjid.
        </p>
        <span class="badge bg-soft-green"><i class="bi bi-lock-fill me-1"></i> Privacy-First Mosque Finance</span>
      </div>
      <div class="col-6 col-lg-3">
        <h6 class="fw-semibold mb-3">Navigasi</h6>
        <ul class="list-unstyled small d-grid gap-2">
          <li><a href="<?= e(url('/')) ?>" class="text-decoration-none text-secondary">Beranda</a></li>
          <li><a href="<?= e(url('/programs')) ?>" class="text-decoration-none text-secondary">Program Donasi</a></li>
          <li><a href="<?= e(url('/transparansi')) ?>" class="text-decoration-none text-secondary">Laporan Transparansi</a></li>
          <li><a href="<?= e(url('/etika-privasi')) ?>" class="text-decoration-none text-secondary">Etika Islam &amp; Privasi</a></li>
        </ul>
      </div>
      <div class="col-6 col-lg-4">
        <h6 class="fw-semibold mb-3">Prinsip Perlindungan Data</h6>
        <p class="small text-secondary mb-2">
          <i class="bi bi-check-circle text-emerald me-1"></i> Identitas donatur tidak dipublikasikan di halaman transparansi publik.
        </p>
        <p class="small text-secondary mb-0">
          <i class="bi bi-check-circle text-emerald me-1"></i> Dukungan enkripsi catatan privat.
        </p>
      </div>
    </div>
    <hr class="my-4 border-light-subtle">
    <div class="d-flex flex-column flex-sm-row justify-content-between align-items-center small text-secondary gap-2">
      <span>&copy; <?= date('Y') ?> AmanahFund </span>
    </div>
  </div>
</footer>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="<?= e(asset('assets/js/app.js')) ?>"></script>
<?php if (!empty($extraScripts)) echo $extraScripts; ?>
</body>
</html>
