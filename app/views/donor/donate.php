<div class="row g-4">
  <div class="col-lg-7">
    <div class="af-card p-4">
      <h5 class="fw-bold mb-1">Formulir Donasi Masjid</h5>
      <p class="text-secondary small mb-4">Lengkapi nominal, pilih metode transfer simulasi, dan unggah bukti pembayaran Anda.</p>

      <?php if (empty($activePrograms)): ?>
        <div class="af-empty-state">
          <i class="bi bi-collection"></i>
          <h6>Belum ada program donasi aktif</h6>
        </div>
      <?php else: ?>
        <form method="POST" action="<?= e(url('/donatur/donasi')) ?>" enctype="multipart/form-data" id="donationForm">
          <?= Security::csrfField() ?>

          <div class="mb-3">
            <label for="program_id" class="form-label fw-medium small">Program Donasi <span class="text-danger">*</span></label>
            <select name="program_id" id="program_id" class="form-select" required>
              <option value="">-- Pilih Program Masjid --</option>
              <?php
                $oldProg = Session::old('program_id', (string) $selectedProgramId);
                foreach ($activePrograms as $prog):
              ?>
                <option value="<?= (int) $prog['id'] ?>" <?= (string) $prog['id'] === $oldProg ? 'selected' : '' ?>>
                  <?= e($prog['title']) ?> (Terkumpul: <?= e(formatRupiah($prog['collected_amount'])) ?>)
                </option>
              <?php endforeach; ?>
            </select>
          </div>

          <div class="mb-3">
            <label for="amountInput" class="form-label fw-medium small">Nominal Donasi (Rp) <span class="text-danger">*</span></label>
            <input type="number" class="form-control" id="amountInput" name="amount" min="1000" step="1000" value="<?= e(Session::old('amount', '100000')) ?>" required>
            <div class="d-flex flex-wrap gap-2 mt-2">
              <?php foreach ([50000, 100000, 250000, 500000, 1000000] as $preset): ?>
                <button type="button" class="btn btn-sm btn-outline-secondary rounded-pill" data-nominal-preset="<?= $preset ?>" data-target="amountInput">
                  <?= e(formatRupiah($preset)) ?>
                </button>
              <?php endforeach; ?>
            </div>
          </div>

          <div class="mb-3">
            <label for="paymentMethodSelect" class="form-label fw-medium small">Metode Pembayaran Simulasi <span class="text-danger">*</span></label>
            <select name="payment_method" id="paymentMethodSelect" class="form-select" required>
              <?php $oldMethod = Session::old('payment_method', 'Transfer Bank BSI'); ?>
              <option value="Transfer Bank BSI" <?= $oldMethod === 'Transfer Bank BSI' ? 'selected' : '' ?>>Transfer Bank BSI (Simulasi)</option>
              <option value="Transfer Bank Muamalat" <?= $oldMethod === 'Transfer Bank Muamalat' ? 'selected' : '' ?>>Transfer Bank Muamalat (Simulasi)</option>
              <option value="QRIS Masjid" <?= $oldMethod === 'QRIS Masjid' ? 'selected' : '' ?>>QRIS Masjid Al-Amanah (Simulasi)</option>
            </select>
          </div>

          <div class="mb-3">
            <div class="form-check form-switch">
              <input class="form-check-input" type="checkbox" id="is_anonymous" name="is_anonymous" value="1" <?= !empty($user['is_anon_default']) ? 'checked' : '' ?>>
              <label class="form-check-label small fw-medium" for="is_anonymous">
                Samarkan identitas saya sebagai <strong>Hamba Allah (Anonim)</strong> pada daftar internal publikasi
              </label>
            </div>
          </div>

          <!-- Modul E2EE Pesan Doa / Catatan Privat -->
          <div class="mb-4 p-3 rounded-3 border bg-light-subtle">
            <div class="d-flex justify-content-between align-items-center mb-2">
              <label for="plainPrivateNote" class="form-label fw-semibold small mb-0">
                <i class="bi bi-lock-fill text-emerald me-1"></i> Pesan Doa / Catatan Privat (Terenkripsi E2EE)
              </label>
              <span class="badge bg-soft-green">AES-256-GCM + RSA-OAEP</span>
            </div>
            <textarea class="form-control mb-2" id="plainPrivateNote" rows="2" placeholder="Tulis doa khusus atau catatan pribadi untuk pengurus DKM (opsional)..."></textarea>
            <input type="hidden" name="encrypted_note" id="encryptedNoteInput" value="">
            <div class="small text-secondary" id="e2eeStatusText">
              <?php if ($activePublicKey): ?>
                <i class="bi bi-shield-check text-emerald me-1"></i> Pesan akan dienkripsi langsung di browser Anda menggunakan Public Key DKM sebelum dikirim ke server. Server hanya menyimpan ciphertext.
              <?php else: ?>
                <i class="bi bi-exclamation-triangle text-warning me-1"></i> Public Key Admin belum tersedia; catatan privat dinonaktifkan sementara.
              <?php endif; ?>
            </div>
          </div>

          <div class="mb-4">
            <label for="payment_proof" class="form-label fw-medium small">Unggah Bukti Transfer Simulasi <span class="text-danger">*</span></label>
            <input type="file" class="form-control" id="payment_proof" name="payment_proof" accept=".jpg,.jpeg,.png,.webp,.pdf" required>
            <div class="form-text small">Format diperbolehkan: JPG, PNG, WEBP, atau PDF (maksimal 2 MB). File disimpan dengan nama acak dan tidak dapat dieksekusi.</div>
          </div>

          <button type="submit" class="btn btn-af-primary w-100 py-2" id="submitDonationBtn">
            <i class="bi bi-send-check me-2"></i> Kirim Donasi &amp; Bukti Transfer
          </button>
        </form>
      <?php endif; ?>
    </div>
  </div>

  <!-- Instruksi Pembayaran Simulasi -->
  <div class="col-lg-5">
    <div class="af-card p-4 mb-4">
      <h6 class="fw-bold mb-3"><i class="bi bi-bank me-2 text-emerald"></i>Instruksi Pembayaran Simulasi</h6>
      <div id="paymentInstructionBox" class="p-3 rounded-3 bg-light border mb-3 small">
        <div class="fw-bold text-dark mb-1">Bank Syariah Indonesia (BSI)</div>
        <div>No. Rekening: <code class="fs-6 fw-bold text-emerald">7001-2026-8899</code></div>
        <div>Atas Nama: <strong>DKM Masjid Al-Amanah</strong></div>
        <div class="text-secondary mt-2">Ini adalah rekening simulasi untuk pengujian tugas besar. Unggah tangkapan layar/gambar struk simulasi setelah mengisi formulir.</div>
      </div>

      <h6 class="fw-semibold small mb-2">Alur Verifikasi AmanahFund:</h6>
      <ol class="small text-secondary ps-3 mb-0 d-grid gap-1">
        <li>Donatur mengisi formulir dan mengunggah bukti transfer.</li>
        <li>Transaksi masuk dengan status <strong>Menunggu Verifikasi</strong> (belum dihitung ke saldo).</li>
        <li>Bendahara/Super Admin DKM memverifikasi bukti transfer.</li>
        <li>Setelah <strong>Terverifikasi</strong>, saldo program &amp; transparansi kas bertambah otomatis.</li>
      </ol>
    </div>
  </div>
</div>

<?php
$pubKeyJson = $activePublicKey ? $activePublicKey['public_key_jwk'] : 'null';
$extraScripts = '<script src="' . e(asset('assets/js/e2ee.js')) . '"></script>' . "\n" . <<<HTML
<script>
document.addEventListener('DOMContentLoaded', () => {
  const activePubKey = {$pubKeyJson};
  const methodSelect = document.getElementById('paymentMethodSelect');
  const instructionBox = document.getElementById('paymentInstructionBox');
  const form = document.getElementById('donationForm');
  const plainNote = document.getElementById('plainPrivateNote');
  const encInput = document.getElementById('encryptedNoteInput');
  const submitBtn = document.getElementById('submitDonationBtn');

  const instructions = {
    'Transfer Bank BSI': `
      <div class="fw-bold text-dark mb-1">Bank Syariah Indonesia (BSI)</div>
      <div>No. Rekening: <code class="fs-6 fw-bold text-emerald">7001-2026-8899</code></div>
      <div>Atas Nama: <strong>DKM Masjid Al-Amanah</strong></div>
      <div class="text-secondary mt-2">Simulasi transfer antar bank/virtual account.</div>`,
    'Transfer Bank Muamalat': `
      <div class="fw-bold text-dark mb-1">Bank Muamalat Indonesia</div>
      <div>No. Rekening: <code class="fs-6 fw-bold text-emerald">3010-5544-2026</code></div>
      <div>Atas Nama: <strong>DKM Masjid Al-Amanah</strong></div>
      <div class="text-secondary mt-2">Simulasi transfer rekening wakaf &amp; infaq masjid.</div>`,
    'QRIS Masjid': `
      <div class="fw-bold text-dark mb-1">QRIS Masjid Al-Amanah (NMID: ID102026000991)</div>
      <div class="p-3 my-2 bg-white border rounded text-center">
        <i class="bi bi-qr-code-scan display-5 text-emerald"></i>
        <div class="small text-secondary mt-1">Kode QRIS Simulasi Pembayaran</div>
      </div>
      <div class="text-secondary">Gunakan gambar bukti pembayaran simulasi untuk uji verifikasi.</div>`
  };

  if (methodSelect && instructionBox) {
    const updateInstr = () => {
      instructionBox.innerHTML = instructions[methodSelect.value] || instructions['Transfer Bank BSI'];
    };
    methodSelect.addEventListener('change', updateInstr);
    updateInstr();
  }

  if (form) {
    form.addEventListener('submit', async (ev) => {
      const noteText = plainNote ? plainNote.value.trim() : '';
      if (noteText !== '') {
        if (!activePubKey) {
          ev.preventDefault();
          showToastMessage('danger', 'Public Key Admin tidak tersedia untuk mengenkripsi catatan.');
          return;
        }
        ev.preventDefault();
        submitBtn.disabled = true;
        submitBtn.innerHTML = '<span class="spinner-border spinner-border-sm me-2"></span>Mengenkripsi &amp; Mengirim...';
        try {
          const cipherPayload = await AmanahE2EE.encryptPrivateNote(noteText, activePubKey);
          encInput.value = cipherPayload;
          // Kosongkan plaintext field agar tidak ikut dikirim (field memang tidak punya atribut name)
          form.submit();
        } catch (err) {
          submitBtn.disabled = false;
          submitBtn.innerHTML = '<i class="bi bi-send-check me-2"></i> Kirim Donasi &amp; Bukti Transfer';
          showToastMessage('danger', 'Gagal mengenkripsi catatan privat: ' + err.message);
        }
      }
    });
  }
});
</script>
HTML;
?>
