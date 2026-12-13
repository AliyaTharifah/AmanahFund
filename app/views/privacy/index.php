<div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center mb-4 gap-2">
  <div>
    <h4 class="fw-bold mb-1"><i class="bi bi-shield-lock text-emerald me-2"></i>Privacy Center</h4>
    <p class="text-secondary small mb-0">Kendali penuh atas data pribadi Anda sesuai prinsip <em>Privacy by Design</em> dan <em>Digital Amanah</em>.</p>
  </div>
  <span class="badge bg-soft-green py-2 px-3">Hak Akses &bull; Portabilitas &bull; Anonimisasi</span>
</div>

<div class="row g-4 mb-4">
  <!-- Data Pribadi Saya -->
  <div class="col-lg-6">
    <div class="af-card p-4 h-100">
      <h6 class="fw-bold mb-3"><i class="bi bi-person-vcard text-emerald me-2"></i>Data Pribadi Saya yang Tersimpan</h6>
      <dl class="row small g-2 mb-3">
        <dt class="col-sm-4 text-secondary">Nama Lengkap</dt>
        <dd class="col-sm-8 fw-semibold"><?= e($user['name']) ?></dd>

        <dt class="col-sm-4 text-secondary">Alamat Email</dt>
        <dd class="col-sm-8"><?= e($user['email']) ?></dd>

        <dt class="col-sm-4 text-secondary">Nomor Telepon</dt>
        <dd class="col-sm-8"><?= e($user['phone'] ?: 'Tidak diisi (Data Minimization)') ?></dd>

        <dt class="col-sm-4 text-secondary">Peran Akun</dt>
        <dd class="col-sm-8"><?= e(roleLabel($user['role'])) ?></dd>

        <dt class="col-sm-4 text-secondary">Preferensi Anonim</dt>
        <dd class="col-sm-8"><?= !empty($user['is_anon_default']) ? 'Aktif secara bawaan (Hamba Allah)' : 'Tidak aktif secara bawaan' ?></dd>

        <dt class="col-sm-4 text-secondary">Terdaftar Sejak</dt>
        <dd class="col-sm-8"><?= e(formatDateIndo($user['created_at'], true)) ?></dd>

        <dt class="col-sm-4 text-secondary">Catatan Transaksi</dt>
        <dd class="col-sm-8"><?= (int) $donorSummary['total_transactions'] ?> transaksi tersimpan di akun Anda</dd>
      </dl>

      <div class="border-top pt-3">
        <h6 class="fw-semibold small mb-2">Ekspor Salinan Data Pribadi</h6>
        <p class="small text-secondary mb-3">
          Anda berhak mengunduh seluruh salinan data profil dan riwayat donasi milik Anda sendiri kapan saja.
        </p>
        <div class="d-flex flex-wrap gap-2">
          <a href="<?= e(url('/privacy-center/export?format=json')) ?>" class="btn btn-af-primary btn-sm">
            <i class="bi bi-filetype-json me-1"></i> Unduh Data Saya (JSON)
          </a>
          <a href="<?= e(url('/privacy-center/export?format=csv')) ?>" class="btn btn-af-outline btn-sm">
            <i class="bi bi-filetype-csv me-1"></i> Unduh Data Saya (CSV)
          </a>
        </div>
      </div>
    </div>
  </div>

  <!-- Pengajuan Penghapusan / Anonimisasi -->
  <div class="col-lg-6">
    <div class="af-card p-4 h-100">
      <h6 class="fw-bold mb-3"><i class="bi bi-person-x text-danger me-2"></i>Pengajuan Penghapusan / Anonimisasi Akun</h6>
      <div class="alert alert-light border small mb-3">
        <strong>Kebijakan Retensi Data Keuangan (Hifz al-Mal):</strong><br>
        Apabila pengajuan penghapusan akun Anda disetujui, sistem akan <strong>menghapus dan menganonimkan identitas pribadi</strong> (nama menjadi <em>"Donatur Teranonimisasi"</em>, email dan nomor telepon dihapus, serta akses login ditutup). Namun, <strong>baris nominal transaksi keuangan masjid tetap dipertahankan</strong> secara terputus dari identitas personal agar laporan saldo kas masjid tetap akurat dan dapat diaudit.
      </div>

      <?php if (($user['role'] ?? '') === 'super_admin'): ?>
        <div class="alert alert-warning small mb-0">
          Akun Super Admin utama tidak dapat mengajukan penghapusan mandiri demi menjaga tata kelola masjid.
        </div>
      <?php else: ?>
        <form method="POST" action="<?= e(url('/privacy-center/delete-request')) ?>" id="deleteReqForm" data-loading>
          <?= Security::csrfField() ?>
          <div class="mb-3">
            <label for="deleteReason" class="form-label small fw-medium">Alasan Pengajuan Penghapusan Akun <span class="text-danger">*</span></label>
            <textarea name="reason" id="deleteReason" class="form-control" rows="3" placeholder="Jelaskan alasan Anda mengajukan penghapusan atau anonimisasi akun (minimal 10 karakter)..." required minlength="10"></textarea>
          </div>
          <button type="button" class="btn btn-outline-danger btn-sm" data-bs-toggle="modal" data-bs-target="#confirmDeleteAccountModal">
            <i class="bi bi-trash me-1"></i> Ajukan Penghapusan &amp; Anonimisasi Akun
          </button>
        </form>
      <?php endif; ?>
    </div>
  </div>
</div>

<!-- Informasi Privasi Transparan -->
<div class="af-card p-4 mb-4">
  <h6 class="fw-bold mb-3"><i class="bi bi-info-circle text-emerald me-2"></i>Pemberitahuan Privasi (Privacy Notice)</h6>
  <div class="row g-4 small">
    <div class="col-md-6 col-lg-3">
      <div class="fw-semibold text-dark mb-1">1. Data yang Dikumpulkan</div>
      <p class="text-secondary mb-0">Nama, email, nomor telepon (opsional), hash kata sandi (bcrypt), riwayat donasi, bukti transfer, serta catatan doa terenkripsi (opsional).</p>
    </div>
    <div class="col-md-6 col-lg-3">
      <div class="fw-semibold text-dark mb-1">2. Tujuan Penggunaan</div>
      <p class="text-secondary mb-0">Verifikasi amanah transfer masuk, pelaporan kas masjid secara agregat, dan pemenuhan hak kontrol privasi donatur.</p>
    </div>
    <div class="col-md-6 col-lg-3">
      <div class="fw-semibold text-dark mb-1">3. Pembatasan Akses</div>
      <p class="text-secondary mb-0">Publik hanya melihat angka agregat. Donatur lain tidak dapat melihat transaksi Anda. Hanya Bendahara berwenang yang memverifikasi bukti.</p>
    </div>
    <div class="col-md-6 col-lg-3">
      <div class="fw-semibold text-dark mb-1">4. Hak Pemilik Data</div>
      <p class="text-secondary mb-0">Hak akses melihat data tersimpan, hak memperbarui profil, hak mengunduh salinan data (JSON/CSV), dan hak mengajukan anonimisasi akun.</p>
    </div>
  </div>
</div>

<!-- Riwayat Permintaan Privasi -->
<div class="af-card p-4">
  <h6 class="fw-bold mb-3">Riwayat Permintaan Privasi Anda</h6>
  <?php if (empty($requests)): ?>
    <div class="af-empty-state py-4">
      <i class="bi bi-shield-check"></i>
      <h6>Belum ada permintaan privasi tercatat</h6>
    </div>
  <?php else: ?>
    <div class="table-responsive">
      <table class="table af-table mb-0">
        <thead>
          <tr>
            <th>Tanggal</th>
            <th>Jenis Permintaan</th>
            <th>Alasan / Keterangan</th>
            <th>Status</th>
            <th>Catatan Admin</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($requests as $req): ?>
            <tr>
              <td class="small text-nowrap"><?= e(formatDateIndo($req['created_at'], true)) ?></td>
              <td>
                <span class="badge bg-light text-dark border">
                  <?= $req['request_type'] === 'export' ? 'Ekspor Data' : 'Hapus / Anonimisasi Akun' ?>
                </span>
              </td>
              <td class="small"><?= e($req['reason'] ?: '-') ?></td>
              <td><?= statusBadgeHtml($req['status']) ?></td>
              <td class="small text-secondary"><?= e($req['admin_note'] ?: '-') ?></td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  <?php endif; ?>
</div>

<!-- Modal Konfirmasi Penghapusan -->
<div class="modal fade" id="confirmDeleteAccountModal" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog">
    <div class="modal-content">
      <div class="modal-header">
        <h5 class="modal-title fw-bold">Konfirmasi Pengajuan Anonimisasi</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
      </div>
      <div class="modal-body small">
        Setelah Admin DKM menyetujui pengajuan ini, akun Anda akan dianonimkan secara permanen dan Anda tidak dapat lagi masuk menggunakan email saat ini. Lanjutkan pengiriman permintaan?
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-light" data-bs-dismiss="modal">Batal</button>
        <button type="button" class="btn btn-danger" onclick="document.getElementById('deleteReqForm').requestSubmit();">Ya, Kirim Pengajuan</button>
      </div>
    </div>
  </div>
</div>
