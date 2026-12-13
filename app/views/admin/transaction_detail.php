<div class="mb-3">
  <a href="<?= e(url('/admin/transactions')) ?>" class="btn btn-sm btn-outline-secondary">
    <i class="bi bi-arrow-left me-1"></i> Kembali ke Daftar Transaksi
  </a>
</div>

<div class="row g-4">
  <div class="col-lg-7">
    <div class="af-card p-4">
      <div class="d-flex justify-content-between align-items-start mb-3">
        <div>
          <span class="small text-secondary">Kode Referensi Transaksi</span>
          <h5 class="fw-bold font-monospace mb-0"><?= e($donation['reference_code']) ?></h5>
        </div>
        <?= statusBadgeHtml($donation['status']) ?>
      </div>
      <hr>

      <dl class="row small g-2 mb-4">
        <dt class="col-sm-4 text-secondary">Identitas Donatur</dt>
        <dd class="col-sm-8">
          <?php if ((int) $donation['is_anonymous'] === 1): ?>
            <span class="badge bg-soft-green"><i class="bi bi-incognito me-1"></i> Hamba Allah (Anonim)</span>
            <?php if (Security::isSuperAdmin()): ?>
              <span class="text-muted ms-2">Akun: <?= e($donation['donor_name']) ?> (<?= e($donation['donor_email']) ?>)</span>
            <?php endif; ?>
          <?php else: ?>
            <strong><?= e($donation['donor_name']) ?></strong>
            <?php if (Security::isSuperAdmin()): ?>
              <span class="text-secondary">(<?= e($donation['donor_email']) ?>)</span>
            <?php endif; ?>
          <?php endif; ?>
        </dd>

        <dt class="col-sm-4 text-secondary">Program Donasi</dt>
        <dd class="col-sm-8 fw-semibold"><?= e($donation['program_title']) ?></dd>

        <dt class="col-sm-4 text-secondary">Nominal</dt>
        <dd class="col-sm-8 fw-bold text-emerald fs-5"><?= e(formatRupiah($donation['amount'])) ?></dd>

        <dt class="col-sm-4 text-secondary">Metode Simulasi</dt>
        <dd class="col-sm-8"><?= e($donation['payment_method']) ?></dd>

        <dt class="col-sm-4 text-secondary">Tanggal Pengajuan</dt>
        <dd class="col-sm-8"><?= e(formatDateIndo($donation['created_at'], true)) ?></dd>

        <dt class="col-sm-4 text-secondary">Diverifikasi Oleh</dt>
        <dd class="col-sm-8"><?= e($donation['verifier_name'] ?? '-') ?> (<?= e(formatDateIndo($donation['verified_at'], true)) ?>)</dd>
      </dl>

      <?php if ($donation['status'] === 'rejected' && !empty($donation['rejection_reason'])): ?>
        <div class="alert alert-danger small mb-4">
          <strong>Alasan Penolakan:</strong> <?= e($donation['rejection_reason']) ?>
        </div>
      <?php endif; ?>

      <?php if (!empty($donation['encrypted_note'])): ?>
        <div class="mb-4">
          <div class="d-flex justify-content-between align-items-center mb-1">
            <span class="small fw-semibold"><i class="bi bi-lock-fill text-emerald me-1"></i> Catatan Privat Donatur (Ciphertext di Database)</span>
            <?php if (Security::isSuperAdmin()): ?>
              <a href="<?= e(url('/admin/encryption')) ?>" class="small text-emerald fw-semibold text-decoration-none">Dekripsi di Modul E2EE &rarr;</a>
            <?php endif; ?>
          </div>
          <div class="af-cipher-box"><?= e($donation['encrypted_note']) ?></div>
        </div>
      <?php endif; ?>

      <!-- Aksi Verifikasi hanya untuk Super Admin -->
      <?php if (Security::isSuperAdmin()): ?>
        <div class="border-top pt-3 d-flex flex-wrap gap-2">
          <?php if ($donation['status'] !== 'verified'): ?>
            <button type="button" class="btn btn-af-primary" data-bs-toggle="modal" data-bs-target="#verifyModal">
              <i class="bi bi-check-circle me-1"></i> Setujui &amp; Verifikasi Donasi
            </button>
          <?php endif; ?>
          <?php if ($donation['status'] !== 'rejected'): ?>
            <button type="button" class="btn btn-outline-danger" data-bs-toggle="modal" data-bs-target="#rejectModal">
              <i class="bi bi-x-circle me-1"></i> Tolak Donasi
            </button>
          <?php endif; ?>
        </div>
      <?php else: ?>
        <div class="alert alert-info small mb-0">
          <i class="bi bi-info-circle me-1"></i> Sesuai pemisahan hak akses RBAC, hanya <strong>Super Admin / Bendahara DKM</strong> yang berwenang memverifikasi atau menolak bukti transfer.
        </div>
      <?php endif; ?>
    </div>
  </div>

  <div class="col-lg-5">
    <div class="af-card p-4">
      <h6 class="fw-bold mb-3">Pratinjau Bukti Pembayaran</h6>
      <?php if (!empty($donation['proof_file'])): ?>
        <?php if (($donation['original_mime'] ?? '') === 'application/pdf'): ?>
          <div class="p-4 bg-light rounded-3 text-center border">
            <i class="bi bi-file-earmark-pdf display-4 text-danger"></i>
            <p class="small text-secondary mt-2 mb-3">Dokumen PDF bukti transfer.</p>
            <a href="<?= e(url('/files/proof/' . $donation['id'])) ?>" target="_blank" class="btn btn-af-primary btn-sm">Buka PDF</a>
          </div>
        <?php else: ?>
          <img src="<?= e(url('/files/proof/' . $donation['id'])) ?>" alt="Bukti Transfer" class="img-fluid rounded-3 border w-100">
        <?php endif; ?>
      <?php else: ?>
        <p class="text-secondary small mb-0">Bukti tidak tersedia.</p>
      <?php endif; ?>
    </div>
  </div>
</div>

<?php if (Security::isSuperAdmin()): ?>
  <!-- Modal Verifikasi -->
  <div class="modal fade" id="verifyModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog">
      <form class="modal-content" method="POST" action="<?= e(url('/admin/transactions/' . $donation['id'] . '/verify')) ?>" data-loading>
        <?= Security::csrfField() ?>
        <div class="modal-header">
          <h5 class="modal-title fw-bold">Konfirmasi Verifikasi Donasi</h5>
          <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
        </div>
        <div class="modal-body small">
          Anda akan memverifikasi donasi <strong><?= e($donation['reference_code']) ?></strong> sebesar <strong><?= e(formatRupiah($donation['amount'])) ?></strong>. Dana akan langsung ditambahkan ke saldo program dan laporan transparansi publik.
        </div>
        <div class="modal-footer">
          <button type="button" class="btn btn-light" data-bs-dismiss="modal">Batal</button>
          <button type="submit" class="btn btn-af-primary">Ya, Verifikasi Sekarang</button>
        </div>
      </form>
    </div>
  </div>

  <!-- Modal Tolak -->
  <div class="modal fade" id="rejectModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog">
      <form class="modal-content" method="POST" action="<?= e(url('/admin/transactions/' . $donation['id'] . '/reject')) ?>" data-loading>
        <?= Security::csrfField() ?>
        <div class="modal-header">
          <h5 class="modal-title fw-bold">Tolak Transaksi Donasi</h5>
          <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
        </div>
        <div class="modal-body">
          <label class="form-label small fw-medium">Alasan Penolakan <span class="text-danger">*</span></label>
          <textarea name="rejection_reason" class="form-control" rows="3" placeholder="Contoh: Nominal transfer tidak sesuai atau gambar bukti buram." required minlength="5"></textarea>
        </div>
        <div class="modal-footer">
          <button type="button" class="btn btn-light" data-bs-dismiss="modal">Batal</button>
          <button type="submit" class="btn btn-danger">Tolak Transaksi</button>
        </div>
      </form>
    </div>
  </div>
<?php endif; ?>
