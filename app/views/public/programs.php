<section class="py-5">
  <div class="container">
    <div class="mb-4">
      <span class="af-pill mb-2"><i class="bi bi-collection-fill"></i> Daftar Program</span>
      <h1 class="h2 fw-bold mb-1">Program Donasi Masjid</h1>
      <p class="text-secondary mb-0">Pilih program kebaikan yang ingin Anda dukung. Hanya donasi terverifikasi yang dihitung dalam progres.</p>
    </div>

    <?php if (empty($programs)): ?>
      <div class="af-card af-empty-state">
        <i class="bi bi-inbox"></i>
        <h5>Belum ada program donasi tersedia</h5>
      </div>
    <?php else: ?>
      <div class="row g-4">
        <?php foreach ($programs as $prog): ?>
          <?php
            $target = max(1, (float) $prog['target_amount']);
            $pct = min(100, round(((float) $prog['collected_amount'] / $target) * 100, 1));
          ?>
          <div class="col-md-6 col-lg-4">
            <div class="af-card af-card-hover h-100 d-flex flex-column">
              <img src="<?= e(asset($prog['image_path'] ?: 'assets/images/program-renovasi.svg')) ?>" alt="<?= e($prog['title']) ?>" class="af-program-img">
              <div class="p-4 d-flex flex-column flex-grow-1">
                <div class="d-flex justify-content-between align-items-center mb-2">
                  <span class="badge bg-soft-green"><?= e($prog['category']) ?></span>
                  <?= statusBadgeHtml($prog['status']) ?>
                </div>
                <h5 class="fw-semibold mb-2"><?= e($prog['title']) ?></h5>
                <p class="text-secondary small flex-grow-1"><?= e(mb_strimwidth($prog['description'], 0, 130, '...')) ?></p>

                <div class="mt-2 mb-3">
                  <div class="d-flex justify-content-between small mb-1">
                    <span class="fw-semibold text-emerald"><?= e(formatRupiah($prog['collected_amount'])) ?></span>
                    <span class="text-secondary">Target <?= e(formatRupiah($prog['target_amount'])) ?></span>
                  </div>
                  <div class="progress af-progress">
                    <div class="progress-bar" style="width: <?= e((string) $pct) ?>%"></div>
                  </div>
                  <div class="d-flex justify-content-between small text-secondary mt-1">
                    <span><?= e((string) $pct) ?>%</span>
                    <span><?= (int) $prog['verified_donor_count'] ?> donasi</span>
                  </div>
                </div>

                <div class="d-flex gap-2">
                  <a href="<?= e(url('/programs/' . $prog['id'])) ?>" class="btn btn-af-outline btn-sm flex-grow-1">Detail Program</a>
                  <?php if ($prog['status'] === 'active'): ?>
                    <a href="<?= e(url('/donatur/donasi?program_id=' . $prog['id'])) ?>" class="btn btn-af-primary btn-sm flex-grow-1">Donasi Sekarang</a>
                  <?php else: ?>
                    <button class="btn btn-secondary btn-sm flex-grow-1" disabled>Selesai</button>
                  <?php endif; ?>
                </div>
              </div>
            </div>
          </div>
        <?php endforeach; ?>
      </div>
    <?php endif; ?>
  </div>
</section>
