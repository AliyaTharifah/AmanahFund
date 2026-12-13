<div class="row g-4">
  <div class="col-lg-5">
    <div class="af-card p-4">
      <h5 class="fw-bold mb-1">Catat Penyaluran Dana</h5>
      <p class="text-secondary small mb-3">
        Saldo tersedia saat ini: <strong class="text-emerald"><?= e(formatRupiah($stats['saldo'])) ?></strong>
      </p>

      <form method="POST" action="<?= e(url('/admin/distributions')) ?>" enctype="multipart/form-data" data-loading>
        <?= Security::csrfField() ?>
        <div class="mb-3">
          <label class="form-label small fw-medium">Program Sumber Dana</label>
          <select name="program_id" class="form-select" required>
            <option value="">-- Pilih Program --</option>
            <?php foreach ($programs as $prog): ?>
              <option value="<?= (int) $prog['id'] ?>"><?= e($prog['title']) ?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="mb-3">
          <label class="form-label small fw-medium">Nama Kegiatan Penyaluran</label>
          <input type="text" class="form-control" name="activity_name" placeholder="Contoh: Pembelian Material Keramik Wudhu" required minlength="5">
        </div>
        <div class="row g-3 mb-3">
          <div class="col-md-6">
            <label class="form-label small fw-medium">Nominal (Rp)</label>
            <input type="number" class="form-control" name="amount" min="1000" max="<?= (int) max(1000, $stats['saldo']) ?>" required>
          </div>
          <div class="col-md-6">
            <label class="form-label small fw-medium">Tanggal Penyaluran</label>
            <input type="date" class="form-control" name="distributed_at" value="<?= date('Y-m-d') ?>" required>
          </div>
        </div>
        <div class="mb-3">
          <label class="form-label small fw-medium">Penerima / Vendor</label>
          <input type="text" class="form-control" name="recipient_info" placeholder="Contoh: 20 Anak Yatim RW 04 / Toko Bangunan" required minlength="3">
        </div>
        <div class="mb-3">
          <label class="form-label small fw-medium">Keterangan Penggunaan Dana</label>
          <textarea name="description" class="form-control" rows="3" required minlength="10"></textarea>
        </div>
        <div class="mb-4">
          <label class="form-label small fw-medium">Dokumentasi / Nota Penyaluran (Opsional)</label>
          <input type="file" name="proof_file" class="form-control" accept=".jpg,.jpeg,.png,.webp,.pdf">
        </div>
        <button type="submit" class="btn btn-af-primary w-100">Simpan Penyaluran Dana</button>
      </form>
    </div>
  </div>

  <div class="col-lg-7">
    <div class="af-card p-4">
      <h5 class="fw-bold mb-3">Riwayat Penyaluran Dana Masjid</h5>
      <?php if (empty($distributions)): ?>
        <div class="af-empty-state">
          <i class="bi bi-box2-heart"></i>
          <h6>Belum ada catatan penyaluran dana</h6>
        </div>
      <?php else: ?>
        <div class="table-responsive">
          <table class="table af-table mb-0">
            <thead>
              <tr>
                <th>Tanggal</th>
                <th>Kegiatan &amp; Penerima</th>
                <th class="text-end">Nominal</th>
                <th>Bukti</th>
              </tr>
            </thead>
            <tbody>
              <?php foreach ($distributions as $dist): ?>
                <tr>
                  <td class="small text-nowrap"><?= e(formatDateIndo($dist['distributed_at'])) ?></td>
                  <td>
                    <div class="fw-semibold"><?= e($dist['activity_name']) ?></div>
                    <div class="small text-secondary"><?= e($dist['program_title']) ?> &bull; <?= e($dist['recipient_info']) ?></div>
                  </td>
                  <td class="text-end fw-bold text-nowrap"><?= e(formatRupiah($dist['amount'])) ?></td>
                  <td>
                    <?php if (!empty($dist['proof_file'])): ?>
                      <a href="<?= e(asset($dist['proof_file'])) ?>" target="_blank" class="btn btn-sm btn-af-outline">Lihat</a>
                    <?php else: ?>
                      <span class="small text-muted">-</span>
                    <?php endif; ?>
                  </td>
                </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
      <?php endif; ?>
    </div>
  </div>
</div>
