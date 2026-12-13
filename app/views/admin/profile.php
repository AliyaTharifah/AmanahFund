<div class="row g-4">
  <div class="col-lg-6">
    <div class="af-card p-4">
      <h5 class="fw-bold mb-1">Profil Pengurus DKM</h5>
      <p class="text-secondary small mb-4">Peran Anda: <strong><?= e(roleLabel($user['role'])) ?></strong></p>

      <form method="POST" action="<?= e(url('/admin/profil')) ?>" data-loading>
        <?= Security::csrfField() ?>
        <div class="mb-3">
          <label class="form-label small fw-medium">Alamat Email</label>
          <input type="email" class="form-control bg-light" value="<?= e($user['email']) ?>" disabled>
        </div>
        <div class="mb-3">
          <label class="form-label small fw-medium">Nama Pengurus</label>
          <input type="text" class="form-control" name="name" value="<?= e($user['name']) ?>" required minlength="3">
        </div>
        <div class="mb-4">
          <label class="form-label small fw-medium">Nomor Telepon</label>
          <input type="text" class="form-control" name="phone" value="<?= e($user['phone'] ?? '') ?>">
        </div>
        <button type="submit" class="btn btn-af-primary">Simpan Profil</button>
      </form>
    </div>
  </div>

  <div class="col-lg-6">
    <div class="af-card p-4">
      <h5 class="fw-bold mb-1">Ubah Kata Sandi</h5>
      <p class="text-secondary small mb-4">Gunakan kata sandi yang kuat untuk melindungi akses administrasi DKM.</p>

      <form method="POST" action="<?= e(url('/admin/password')) ?>" data-loading>
        <?= Security::csrfField() ?>
        <div class="mb-3">
          <label class="form-label small fw-medium">Kata Sandi Saat Ini</label>
          <input type="password" class="form-control" name="current_password" required>
        </div>
        <div class="mb-3">
          <label class="form-label small fw-medium">Kata Sandi Baru</label>
          <input type="password" class="form-control" name="new_password" minlength="8" required>
        </div>
        <div class="mb-4">
          <label class="form-label small fw-medium">Konfirmasi Kata Sandi Baru</label>
          <input type="password" class="form-control" name="confirm_password" minlength="8" required>
        </div>
        <button type="submit" class="btn btn-af-outline">Perbarui Kata Sandi</button>
      </form>
    </div>
  </div>
</div>
