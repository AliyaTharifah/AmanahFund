<div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center mb-4 gap-3">
  <div>
    <h4 class="fw-bold mb-1">Assalamu'alaikum, <?= e($currentUser['name']) ?></h4>
    <p class="text-secondary small mb-0">Terima kasih atas kepercayaan Anda menyalurkan amanah melalui Masjid Al-Amanah.</p>
  </div>
  <a href="<?= e(url('/donatur/donasi')) ?>" class="btn btn-af-primary">
    <i class="bi bi-heart-fill me-2"></i> Kirim Donasi Baru
  </a>
</div>

<!-- Stat Cards -->
<div class="row g-4 mb-4">
  <div class="col-md-4">
    <div class="af-stat-card">
      <div class="d-flex justify-content-between align-items-center mb-2">
        <span class="small text-secondary fw-medium">Total Donasi Terverifikasi</span>
        <span class="af-stat-icon bg-soft-green text-emerald"><i class="bi bi-cash-stack"></i></span>
      </div>
      <div class="h4 fw-bold text-emerald mb-0"><?= e(formatRupiah($summary['total_verified_amount'])) ?></div>
    </div>
  </div>
  <div class="col-md-4">
    <div class="af-stat-card">
      <div class="d-flex justify-content-between align-items-center mb-2">
        <span class="small text-secondary fw-medium">Total Transaksi Saya</span>
        <span class="af-stat-icon bg-primary-subtle text-primary"><i class="bi bi-receipt"></i></span>
      </div>
      <div class="h4 fw-bold mb-0"><?= (int) $summary['total_transactions'] ?> Transaksi</div>
    </div>
  </div>
  <div class="col-md-4">
    <div class="af-stat-card">
      <div class="d-flex justify-content-between align-items-center mb-2">
        <span class="small text-secondary fw-medium">Status Verifikasi</span>
        <span class="af-stat-icon bg-warning-subtle text-warning"><i class="bi bi-patch-check"></i></span>
      </div>
      <div class="h5 fw-bold mb-1"><?= (int) $summary['verified_count'] ?> Terverifikasi</div>
      <div class="small text-secondary"><?= (int) $summary['pending_count'] ?> menunggu &bull; <?= (int) $summary['rejected_count'] ?> ditolak</div>
    </div>
  </div>
</div>

<div class="row g-4">
  <!-- Riwayat Terbaru -->
  <div class="col-lg-7">
    <div class="af-card p-4 h-100">
      <div class="d-flex justify-content-between align-items-center mb-3">
        <h6 class="fw-bold mb-0">Riwayat Donasi Terbaru</h6>
        <a href="<?= e(url('/donatur/riwayat')) ?>" class="small text-emerald fw-semibold text-decoration-none">Lihat Semua &rarr;</a>
      </div>

      <?php if (empty($recentDonations)): ?>
        <div class="af-empty-state py-4">
          <i class="bi bi-wallet2"></i>
          <h6>Belum ada riwayat donasi</h6>
          <p class="small mb-3">Mulai donasi pertama Anda untuk program masjid.</p>
          <a href="<?= e(url('/donatur/donasi')) ?>" class="btn btn-af-primary btn-sm">Mulai Berdonasi</a>
        </div>
      <?php else: ?>
        <div class="table-responsive">
          <table class="table af-table mb-0">
            <thead>
              <tr>
                <th>Program</th>
                <th>Nominal</th>
                <th>Status</th>
                <th>Aksi</th>
              </tr>
            </thead>
            <tbody>
              <?php foreach ($recentDonations as $don): ?>
                <tr>
                  <td>
                    <div class="fw-semibold"><?= e(mb_strimwidth($don['program_title'], 0, 38, '...')) ?></div>
                    <div class="small text-secondary"><?= e($don['reference_code']) ?> &bull; <?= e(formatDateIndo($don['created_at'])) ?></div>
                  </td>
                  <td class="fw-semibold text-nowrap"><?= e(formatRupiah($don['amount'])) ?></td>
                  <td><?= statusBadgeHtml($don['status']) ?></td>
                  <td>
                    <a href="<?= e(url('/donatur/riwayat/' . $don['id'])) ?>" class="btn btn-sm btn-af-outline">Detail</a>
                  </td>
                </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
      <?php endif; ?>
    </div>
  </div>

  <!-- Program Aktif -->
  <div class="col-lg-5">
    <div class="af-card p-4 h-100">
      <div class="d-flex justify-content-between align-items-center mb-3">
        <h6 class="fw-bold mb-0">Program Donasi Aktif</h6>
        <a href="<?= e(url('/programs')) ?>" class="small text-emerald fw-semibold text-decoration-none">Semua</a>
      </div>

      <div class="d-grid gap-3">
        <?php foreach ($activePrograms as $prog): ?>
          <?php
            $target = max(1, (float) $prog['target_amount']);
            $pct = min(100, round(((float) $prog['collected_amount'] / $target) * 100, 1));
          ?>
          <div class="p-3 rounded-3 border bg-light-subtle">
            <div class="fw-semibold small mb-1"><?= e($prog['title']) ?></div>
            <div class="d-flex justify-content-between small text-secondary mb-1">
              <span class="text-emerald fw-semibold"><?= e(formatRupiah($prog['collected_amount'])) ?></span>
              <span><?= e((string) $pct) ?>%</span>
            </div>
            <div class="progress af-progress mb-2" style="height: 7px;">
              <div class="progress-bar" style="width: <?= e((string) $pct) ?>%"></div>
            </div>
            <a href="<?= e(url('/donatur/donasi?program_id=' . $prog['id'])) ?>" class="btn btn-af-primary btn-sm w-100">Donasi ke Program Ini</a>
          </div>
        <?php endforeach; ?>
      </div>
    </div>
  </div>
</div>
