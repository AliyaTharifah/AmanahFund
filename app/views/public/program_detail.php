<?php
$target = max(1, (float) $program['target_amount']);
$pct = min(100, round(((float) $program['collected_amount'] / $target) * 100, 1));
?>
<section class="py-5">
  <div class="container">
    <nav aria-label="breadcrumb" class="mb-4">
      <ol class="breadcrumb small">
        <li class="breadcrumb-item"><a href="<?= e(url('/')) ?>" class="text-decoration-none text-emerald">Beranda</a></li>
        <li class="breadcrumb-item"><a href="<?= e(url('/programs')) ?>" class="text-decoration-none text-emerald">Program Donasi</a></li>
        <li class="breadcrumb-item active" aria-current="page"><?= e($program['title']) ?></li>
      </ol>
    </nav>

    <div class="row g-4">
      <div class="col-lg-7">
        <div class="af-card overflow-hidden">
          <img src="<?= e(asset($program['image_path'] ?: 'assets/images/program-renovasi.svg')) ?>" alt="<?= e($program['title']) ?>" class="w-100" style="max-height: 340px; object-fit: cover;">
          <div class="p-4">
            <div class="d-flex gap-2 align-items-center mb-3">
              <span class="badge bg-soft-green"><?= e($program['category']) ?></span>
              <?= statusBadgeHtml($program['status']) ?>
            </div>
            <h1 class="h3 fw-bold mb-3"><?= e($program['title']) ?></h1>
            <p class="text-secondary" style="white-space: pre-line;"><?= e($program['description']) ?></p>

            <div class="alert alert-light border mt-4 mb-0 small">
              <i class="bi bi-shield-lock text-emerald me-1"></i>
              <strong>Jaminan Privasi Donatur:</strong> Nama dan informasi kontak Anda tidak pernah ditampilkan secara publik pada halaman program maupun laporan transparansi.
            </div>
          </div>
        </div>
      </div>

      <div class="col-lg-5">
        <div class="af-card p-4 sticky-top" style="top: 90px;">
          <h5 class="fw-bold mb-3">Progres Penghimpunan Dana</h5>
          <div class="mb-3">
            <div class="h3 fw-bold text-emerald mb-1"><?= e(formatRupiah($program['collected_amount'])) ?></div>
            <div class="small text-secondary">terkumpul dari target <strong><?= e(formatRupiah($program['target_amount'])) ?></strong></div>
          </div>

          <div class="progress af-progress mb-2" style="height: 12px;">
            <div class="progress-bar" style="width: <?= e((string) $pct) ?>%"></div>
          </div>
          <div class="d-flex justify-content-between small text-secondary mb-4">
            <span><?= e((string) $pct) ?>% tercapai</span>
            <span><?= (int) $program['verified_donor_count'] ?> donasi terverifikasi</span>
          </div>

          <?php if ($program['status'] === 'active'): ?>
            <a href="<?= e(url('/donatur/donasi?program_id=' . $program['id'])) ?>" class="btn btn-af-primary w-100 py-2 mb-2">
              <i class="bi bi-heart-fill me-2"></i> Salurkan Donasi Sekarang
            </a>
          <?php else: ?>
            <button class="btn btn-secondary w-100 py-2 mb-2" disabled>Program Sudah Selesai</button>
          <?php endif; ?>

          <a href="<?= e(url('/transparansi')) ?>" class="btn btn-af-outline w-100 py-2">
            <i class="bi bi-bar-chart-line me-2"></i> Lihat Laporan Transparansi
          </a>
        </div>
      </div>
    </div>
  </div>
</section>
