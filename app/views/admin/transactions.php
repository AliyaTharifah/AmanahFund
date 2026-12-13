<div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center mb-4 gap-3">
  <div>
    <h5 class="fw-bold mb-1">Transaksi &amp; Verifikasi Bukti Transfer</h5>
    <p class="text-secondary small mb-0">Periksa bukti pembayaran donatur sebelum dana masuk ke perhitungan kas sah masjid.</p>
  </div>
  <div class="btn-group btn-group-sm" role="group">
    <a href="<?= e(url('/admin/transactions')) ?>" class="btn <?= empty($statusFilter) ? 'btn-af-primary' : 'btn-outline-secondary' ?>">Semua</a>
    <a href="<?= e(url('/admin/transactions?status=pending')) ?>" class="btn <?= $statusFilter === 'pending' ? 'btn-af-primary' : 'btn-outline-secondary' ?>">Menunggu</a>
    <a href="<?= e(url('/admin/transactions?status=verified')) ?>" class="btn <?= $statusFilter === 'verified' ? 'btn-af-primary' : 'btn-outline-secondary' ?>">Terverifikasi</a>
    <a href="<?= e(url('/admin/transactions?status=rejected')) ?>" class="btn <?= $statusFilter === 'rejected' ? 'btn-af-primary' : 'btn-outline-secondary' ?>">Ditolak</a>
  </div>
</div>

<div class="af-card p-4">
  <?php if (empty($transactions)): ?>
    <div class="af-empty-state">
      <i class="bi bi-receipt-cutoff"></i>
      <h6>Tidak ada transaksi pada kategori ini</h6>
    </div>
  <?php else: ?>
    <div class="table-responsive">
      <table class="table af-table mb-0">
        <thead>
          <tr>
            <th>Referensi</th>
            <th>Donatur</th>
            <th>Program</th>
            <th>Metode</th>
            <th>Catatan E2EE</th>
            <th class="text-end">Nominal</th>
            <th>Status</th>
            <th>Aksi</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($transactions as $tx): ?>
            <tr>
              <td class="font-monospace small fw-semibold">
                <?= e($tx['reference_code']) ?>
                <div class="text-muted" style="font-size:0.74rem;"><?= e(formatDateIndo($tx['created_at'])) ?></div>
              </td>
              <td>
                <?php if ((int) $tx['is_anonymous'] === 1): ?>
                  <span class="badge bg-soft-green"><i class="bi bi-incognito me-1"></i> Hamba Allah</span>
                  <?php if (Security::isSuperAdmin()): ?>
                    <div class="small text-muted"><?= e($tx['donor_name']) ?></div>
                  <?php endif; ?>
                <?php else: ?>
                  <div class="fw-medium"><?= e($tx['donor_name']) ?></div>
                  <?php if (Security::isSuperAdmin()): ?>
                    <div class="small text-secondary"><?= e($tx['donor_email']) ?></div>
                  <?php endif; ?>
                <?php endif; ?>
              </td>
              <td class="small"><?= e(mb_strimwidth($tx['program_title'], 0, 34, '...')) ?></td>
              <td class="small"><?= e($tx['payment_method']) ?></td>
              <td>
                <?php if (!empty($tx['encrypted_note'])): ?>
                  <span class="badge bg-dark text-success"><i class="bi bi-lock-fill me-1"></i> Ciphertext</span>
                <?php else: ?>
                  <span class="text-muted small">-</span>
                <?php endif; ?>
              </td>
              <td class="text-end fw-semibold text-nowrap"><?= e(formatRupiah($tx['amount'])) ?></td>
              <td><?= statusBadgeHtml($tx['status']) ?></td>
              <td>
                <a href="<?= e(url('/admin/transactions/' . $tx['id'])) ?>" class="btn btn-sm btn-af-outline">Periksa</a>
              </td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  <?php endif; ?>
</div>
