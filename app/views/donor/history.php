<div class="af-card p-4">
  <div class="d-flex flex-column flex-sm-row justify-content-between align-items-sm-center mb-4 gap-2">
    <div>
      <h5 class="fw-bold mb-1">Riwayat Transaksi Donasi Saya</h5>
      <p class="text-secondary small mb-0">Hanya Anda yang dapat mengakses rincian transaksi pribadi ini (Anti-Tajassus).</p>
    </div>
    <a href="<?= e(url('/donatur/donasi')) ?>" class="btn btn-af-primary btn-sm">
      <i class="bi bi-plus-lg me-1"></i> Donasi Baru
    </a>
  </div>

  <?php if (empty($donations)): ?>
    <div class="af-empty-state">
      <i class="bi bi-receipt"></i>
      <h6>Belum ada transaksi donasi</h6>
      <p class="small mb-3">Anda belum melakukan pencatatan donasi di AmanahFund.</p>
      <a href="<?= e(url('/donatur/donasi')) ?>" class="btn btn-af-primary btn-sm">Mulai Berdonasi</a>
    </div>
  <?php else: ?>
    <div class="table-responsive">
      <table class="table af-table mb-0">
        <thead>
          <tr>
            <th>Kode Referensi</th>
            <th>Program Donasi</th>
            <th>Tanggal</th>
            <th>Metode</th>
            <th>Privasi</th>
            <th class="text-end">Nominal</th>
            <th>Status</th>
            <th>Aksi</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($donations as $don): ?>
            <tr>
              <td class="font-monospace small fw-semibold"><?= e($don['reference_code']) ?></td>
              <td><?= e($don['program_title']) ?></td>
              <td class="small text-secondary text-nowrap"><?= e(formatDateIndo($don['created_at'], true)) ?></td>
              <td class="small"><?= e($don['payment_method']) ?></td>
              <td>
                <?php if ((int) $don['is_anonymous'] === 1): ?>
                  <span class="badge bg-soft-green"><i class="bi bi-incognito me-1"></i> Hamba Allah</span>
                <?php else: ?>
                  <span class="badge bg-light text-dark border">Teridentifikasi</span>
                <?php endif; ?>
              </td>
              <td class="text-end fw-semibold text-nowrap"><?= e(formatRupiah($don['amount'])) ?></td>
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
