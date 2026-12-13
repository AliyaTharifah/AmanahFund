<div class="row g-4">
  <div class="col-lg-6">
    <div class="af-card p-4">
      <h5 class="fw-bold mb-1">Informasi Profil Donatur</h5>
      <p class="text-secondary small mb-4">Kelola data identitas dan preferensi privasi bawaan Anda.</p>

      <form method="POST" action="<?= e(url('/donatur/profil')) ?>" data-loading>
        <?= Security::csrfField() ?>
        <div class="mb-3">
          <label class="form-label small fw-medium">Alamat Email</label>
          <input type="email" class="form-control bg-light" value="<?= e($user['email']) ?>" disabled>
          <div class="form-text small">Email digunakan sebagai identitas login utama.</div>
        </div>
        <div class="mb-3">
          <label for="name" class="form-label small fw-medium">Nama Lengkap</label>
          <input type="text" class="form-control" id="name" name="name" value="<?= e($user['name']) ?>" required minlength="3" maxlength="120">
        </div>
        <div class="mb-3">
          <label for="phone" class="form-label small fw-medium">Nomor Telepon (Opsional)</label>
          <input type="text" class="form-control" id="phone" name="phone" value="<?= e($user['phone'] ?? '') ?>" placeholder="0812xxxxxxxx">
        </div>
        <div class="mb-4">
          <div class="form-check form-switch">
            <input class="form-check-input" type="checkbox" id="is_anon_default" name="is_anon_default" value="1" <?= !empty($user['is_anon_default']) ? 'checked' : '' ?>>
            <label class="form-check-label small" for="is_anon_default">
              Aktifkan opsi anonim (<em>Hamba Allah</em>) secara otomatis saat berdonasi
            </label>
          </div>
        </div>
        <button type="submit" class="btn btn-af-primary">Simpan Perubahan Profil</button>
      </form>
    </div>
  </div>

  <div class="col-lg-6">
    <div class="af-card p-4">
      <h5 class="fw-bold mb-1">Keamanan Kata Sandi</h5>
      <p class="text-secondary small mb-4">Perbarui kata sandi Anda secara berkala. Kata sandi selalu disimpan dalam bentuk hash bcrypt.</p>

      <form method="POST" action="<?= e(url('/donatur/password')) ?>" data-loading>
        <?= Security::csrfField() ?>
        <div class="mb-3">
          <label for="current_password" class="form-label small fw-medium">Kata Sandi Saat Ini</label>
          <input type="password" class="form-control" id="current_password" name="current_password" required>
        </div>
        <div class="mb-3">
          <label for="new_password" class="form-label small fw-medium">Kata Sandi Baru</label>
          <input type="password" class="form-control" id="new_password" name="new_password" minlength="8" required>
        </div>
        <div class="mb-4">
          <label for="confirm_password" class="form-label small fw-medium">Konfirmasi Kata Sandi Baru</label>
          <input type="password" class="form-control" id="confirm_password" name="confirm_password" minlength="8" required>
        </div>
        <button type="submit" class="btn btn-af-outline">Perbarui Kata Sandi</button>
      </form>
    </div>
  </div>
</div>
