<div class="mb-3">
  <a href="<?= e(url('/donatur/riwayat')) ?>" class="btn btn-sm btn-outline-secondary">
    <i class="bi bi-arrow-left me-1"></i> Kembali ke Riwayat
  </a>
</div>

<div class="row g-4">
  <div class="col-lg-7">
    <div class="af-card p-4">
      <div class="d-flex justify-content-between align-items-start mb-3">
        <div>
          <span class="small text-secondary">Kode Referensi</span>
          <h5 class="fw-bold font-monospace mb-0"><?= e($donation['reference_code']) ?></h5>
        </div>
        <?= statusBadgeHtml($donation['status']) ?>
      </div>

      <hr>

      <dl class="row small mb-0 g-2">
        <dt class="col-sm-4 text-secondary">Program Donasi</dt>
        <dd class="col-sm-8 fw-semibold"><?= e($donation['program_title']) ?></dd>

        <dt class="col-sm-4 text-secondary">Nominal Donasi</dt>
        <dd class="col-sm-8 fw-bold text-emerald fs-6"><?= e(formatRupiah($donation['amount'])) ?></dd>

        <dt class="col-sm-4 text-secondary">Metode Pembayaran</dt>
        <dd class="col-sm-8"><?= e($donation['payment_method']) ?></dd>

        <dt class="col-sm-4 text-secondary">Mode Identitas</dt>
        <dd class="col-sm-8">
          <?= (int) $donation['is_anonymous'] === 1 ? 'Hamba Allah (Disamarkan)' : 'Identitas Standar (Hanya internal DKM)' ?>
        </dd>

        <dt class="col-sm-4 text-secondary">Waktu Pengajuan</dt>
        <dd class="col-sm-8"><?= e(formatDateIndo($donation['created_at'], true)) ?></dd>

        <dt class="col-sm-4 text-secondary">Waktu Verifikasi</dt>
        <dd class="col-sm-8"><?= e(formatDateIndo($donation['verified_at'], true)) ?></dd>
      </dl>

      <?php if ($donation['status'] === 'rejected' && !empty($donation['rejection_reason'])): ?>
        <div class="alert alert-danger mt-4 mb-0 small">
          <strong>Alasan Penolakan:</strong> <?= e($donation['rejection_reason']) ?>
        </div>
      <?php endif; ?>

      <?php if (!empty($donation['encrypted_note'])): ?>
        <div class="mt-4">
          <div class="small fw-semibold mb-1">
            <i class="bi bi-lock-fill text-emerald me-1"></i> Catatan Privat / Doa (Tersimpan sebagai Ciphertext E2EE)
          </div>
          <div class="af-cipher-box"><?= e($donation['encrypted_note']) ?></div>
          <div class="form-text small">Catatan Anda dienkripsi menggunakan AES-256-GCM + RSA-OAEP-256 sebelum dikirim ke server, sehingga hanya dapat dibaca oleh pemegang Private Key Admin.</div>
        </div>
      <?php endif; ?>
    </div>
  </div>

  <div class="col-lg-5">
    <div class="af-card p-4">
      <h6 class="fw-bold mb-3">Bukti Transfer Terunggah</h6>
      <?php if (!empty($donation['proof_file'])): ?>
        <?php if (($donation['original_mime'] ?? '') === 'application/pdf'): ?>
          <div class="p-4 bg-light rounded-3 text-center border">
            <i class="bi bi-file-earmark-pdf display-4 text-danger"></i>
            <p class="small text-secondary mt-2 mb-3">Dokumen PDF bukti pembayaran terlampir.</p>
            <a href="<?= e(url('/files/proof/' . $donation['id'])) ?>" target="_blank" class="btn btn-af-primary btn-sm">Buka PDF Bukti Transfer</a>
          </div>
        <?php else: ?>
          <img src="<?= e(url('/files/proof/' . $donation['id'])) ?>" alt="Bukti Transfer" class="img-fluid rounded-3 border w-100">
        <?php endif; ?>
      <?php else: ?>
        <p class="text-secondary small mb-0">Tidak ada berkas terlampir.</p>
      <?php endif; ?>
    </div>
  </div>
</div>
