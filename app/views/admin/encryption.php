<div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center mb-4 gap-2">
  <div>
    <h4 class="fw-bold mb-1"><i class="bi bi-key text-emerald me-2"></i>Modul Enkripsi End-to-End (Web Crypto API)</h4>
    <p class="text-secondary small mb-0">Enkripsi Hibrid <strong>AES-256-GCM + RSA-OAEP-256</strong> untuk Catatan Privat / Doa Donatur.</p>
  </div>
  <span class="badge bg-soft-green py-2 px-3">Private Key Tidak Pernah Disimpan di Database</span>
</div>

<div class="row g-4 mb-4">
  <!-- Manajemen Kunci RSA-OAEP -->
  <div class="col-lg-6">
    <div class="af-card p-4 h-100">
      <h6 class="fw-bold mb-3">1. Manajemen Kunci Publik &amp; Privat Admin</h6>
      <?php if ($activeKey): ?>
        <div class="p-3 rounded-3 bg-light border small mb-3">
          <div class="fw-semibold text-dark"><?= e($activeKey['key_label']) ?></div>
          <div class="text-secondary">Fingerprint: <code><?= e($activeKey['fingerprint']) ?></code></div>
          <div class="text-secondary">Dipublikasikan oleh: <?= e($activeKey['admin_name']) ?></div>
        </div>
      <?php endif; ?>

      <div class="mb-3">
        <label class="form-label small fw-medium">Muat Private Key JWK Lokal untuk Dekripsi di Browser</label>
        <input type="file" id="privateKeyFileInput" class="form-control form-control-sm mb-2" accept=".json">
        <div class="form-text small">
          Untuk data demo awal, muat berkas <code>documentation/DEMO_E2EE_PRIVATE_KEY.json</code>. Private key hanya dibaca di memori browser dan <strong>tidak pernah diunggah ke server</strong>.
        </div>
      </div>

      <div id="privKeyStatusBadge" class="alert alert-secondary small py-2 mb-3">
        <i class="bi bi-lock me-1"></i> Status Private Key di Browser: <strong>Belum dimuat</strong>
      </div>

      <hr>
      <div class="small fw-semibold mb-2">Atau Buat Pasangan Kunci RSA-OAEP Baru (2048-bit):</div>
      <button type="button" id="generateKeyPairBtn" class="btn btn-af-outline btn-sm mb-3">
        <i class="bi bi-arrow-repeat me-1"></i> Generate Keypair Baru &amp; Unduh Private Key
      </button>

      <form method="POST" action="<?= e(url('/admin/encryption/public-key')) ?>" id="publishPubKeyForm" class="d-none">
        <?= Security::csrfField() ?>
        <input type="hidden" name="key_label" value="Kunci Publik Admin DKM (RSA-OAEP-256)">
        <input type="hidden" name="public_key_jwk" id="newPubKeyJwkInput">
        <input type="hidden" name="fingerprint" id="newPubFingerprintInput">
        <button type="submit" class="btn btn-af-primary btn-sm w-100">
          <i class="bi bi-cloud-upload me-1"></i> Publikasikan Public Key Baru ke Server
        </button>
      </form>
    </div>
  </div>

  <!-- Dokumentasi Keamanan & Batasan -->
  <div class="col-lg-6">
    <div class="af-card p-4 h-100">
      <h6 class="fw-bold mb-3">2. Arsitektur Kunci &amp; Batasan Sistem</h6>
      <ul class="small text-secondary d-grid gap-2 ps-3 mb-0">
        <li><strong>Pemisahan Kunci:</strong> Browser donatur mengenkripsi catatan doa menggunakan <em>AES-256-GCM</em> dengan kunci sesi acak 256-bit, lalu membungkus kunci AES tersebut dengan <em>Public Key RSA-OAEP-256</em> milik Admin.</li>
        <li><strong>Zero Plaintext di Server:</strong> Database MySQL pada tabel <code>donations.encrypted_note</code> hanya menyimpan JSON berisi <code>iv</code>, <code>wrappedKey</code>, dan <code>ciphertext</code>.</li>
        <li><strong>Bukan Password Hashing / HTTPS:</strong> Password hashing (bcrypt) melindungi kredensial autentikasi, sedangkan HTTPS melindungi jalur transport; modul ini melindungi isi catatan privat dari pengintipan basis data (<em>tajassus</em>).</li>
        <li><strong>Batasan Nyata:</strong> Jika Admin kehilangan Private Key lokal tanpa cadangan, catatan terenkripsi sebelumnya tidak dapat dipulihkan oleh server karena server tidak memiliki salinan Private Key.</li>
      </ul>
    </div>
  </div>
</div>

<!-- Daftar Catatan Privat Terenkripsi -->
<div class="af-card p-4">
  <div class="d-flex flex-column flex-sm-row justify-content-between align-items-sm-center mb-3 gap-2">
    <h6 class="fw-bold mb-0">3. Daftar Catatan Privat Donatur (Ciphertext di Database)</h6>
    <button type="button" class="btn btn-af-primary btn-sm" id="decryptAllBtn">
      <i class="bi bi-unlock me-1"></i> Dekripsi Semua di Browser
    </button>
  </div>

  <?php if (empty($encryptedDonations)): ?>
    <div class="af-empty-state">
      <i class="bi bi-lock"></i>
      <h6>Belum ada donasi dengan catatan terenkripsi</h6>
    </div>
  <?php else: ?>
    <div class="d-grid gap-3">
      <?php foreach ($encryptedDonations as $row): ?>
        <div class="p-3 rounded-3 border">
          <div class="d-flex flex-wrap justify-content-between align-items-center mb-2 gap-2">
            <div>
              <span class="font-monospace fw-bold small"><?= e($row['reference_code']) ?></span>
              <span class="text-secondary small ms-2">&bull; <?= e($row['display_donor']) ?></span>
              <span class="text-secondary small ms-2">&bull; <?= e($row['program_title']) ?></span>
            </div>
            <?= statusBadgeHtml($row['status']) ?>
          </div>

          <div class="small fw-medium text-secondary mb-1">Ciphertext di MySQL:</div>
          <div class="af-cipher-box mb-2"><?= e($row['encrypted_note']) ?></div>

          <div class="p-2 rounded bg-light border small d-flex justify-content-between align-items-center">
            <div>
              <strong class="text-dark">Hasil Dekripsi Lokal:</strong>
              <span class="e2ee-plaintext-output text-secondary fst-italic ms-1" data-cipher="<?= e($row['encrypted_note']) ?>">
                (Muat Private Key lalu klik Dekripsi)
              </span>
            </div>
            <button type="button" class="btn btn-sm btn-af-outline decrypt-single-btn">Dekripsi</button>
          </div>
        </div>
      <?php endforeach; ?>
    </div>
  <?php endif; ?>
</div>

<?php
$extraScripts = '<script src="' . e(asset('assets/js/e2ee.js')) . '"></script>' . "\n" . <<<'HTML'
<script>
document.addEventListener('DOMContentLoaded', () => {
  let loadedPrivateKeyJwk = null;
  const fileInput = document.getElementById('privateKeyFileInput');
  const statusBadge = document.getElementById('privKeyStatusBadge');
  const genBtn = document.getElementById('generateKeyPairBtn');
  const publishForm = document.getElementById('publishPubKeyForm');

  function setPrivateKey(jwkObj, sourceLabel) {
    if (!jwkObj || jwkObj.kty !== 'RSA' || !jwkObj.d) {
      showToastMessage('danger', 'File bukan Private Key RSA-OAEP JWK yang valid.');
      return;
    }
    loadedPrivateKeyJwk = jwkObj;
    statusBadge.className = 'alert alert-success small py-2 mb-3';
    statusBadge.innerHTML = '<i class="bi bi-unlock-fill me-1"></i> Private Key aktif di memori browser (' + escapeHtml(sourceLabel) + ').';
  }

  if (fileInput) {
    fileInput.addEventListener('change', async (ev) => {
      const file = ev.target.files[0];
      if (!file) return;
      try {
        const text = await file.text();
        const parsed = JSON.parse(text);
        setPrivateKey(parsed, file.name);
      } catch (err) {
        showToastMessage('danger', 'Gagal membaca file Private Key: ' + err.message);
      }
    });
  }

  async function decryptElement(outputEl) {
    if (!loadedPrivateKeyJwk) {
      showToastMessage('warning', 'Muat berkas Private Key JWK lokal Anda terlebih dahulu.');
      return;
    }
    const cipherJson = outputEl.getAttribute('data-cipher');
    try {
      const plain = await AmanahE2EE.decryptPrivateNote(cipherJson, loadedPrivateKeyJwk);
      outputEl.className = 'e2ee-plaintext-output text-emerald fw-semibold ms-1';
      outputEl.textContent = plain;
    } catch (err) {
      outputEl.className = 'e2ee-plaintext-output text-danger ms-1';
      outputEl.textContent = 'Gagal dekripsi (kunci tidak cocok dengan ciphertext ini).';
    }
  }

  document.querySelectorAll('.decrypt-single-btn').forEach((btn) => {
    btn.addEventListener('click', () => {
      const out = btn.closest('.p-2').querySelector('.e2ee-plaintext-output');
      decryptElement(out);
    });
  });

  const decryptAllBtn = document.getElementById('decryptAllBtn');
  if (decryptAllBtn) {
    decryptAllBtn.addEventListener('click', () => {
      document.querySelectorAll('.e2ee-plaintext-output').forEach((out) => decryptElement(out));
    });
  }

  if (genBtn) {
    genBtn.addEventListener('click', async () => {
      try {
        const kp = await AmanahE2EE.generateAdminKeyPair();
        setPrivateKey(kp.privateKeyJwk, 'Keypair Baru');

        // Unduh otomatis Private Key ke perangkat Admin
        const blob = new Blob([JSON.stringify(kp.privateKeyJwk, null, 2)], { type: 'application/json' });
        const a = document.createElement('a');
        a.href = URL.createObjectURL(blob);
        a.download = 'amanahfund-admin-private-key.json';
        a.click();

        document.getElementById('newPubKeyJwkInput').value = JSON.stringify(kp.publicKeyJwk);
        document.getElementById('newPubFingerprintInput').value = kp.fingerprint;
        publishForm.classList.remove('d-none');
        showToastMessage('info', 'Keypair baru dibuat & Private Key diunduh. Klik "Publikasikan Public Key Baru" untuk mengaktifkannya.');
      } catch (err) {
        showToastMessage('danger', err.message);
      }
    });
  }
});
</script>
HTML;
?>
