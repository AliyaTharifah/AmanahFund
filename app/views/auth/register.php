<section class="py-5">
  <div class="container">
    <div class="row justify-content-center">
      <div class="col-md-8 col-lg-6">
        <div class="af-card p-4 p-md-5">
          <div class="text-center mb-4">
            <div class="af-brand-icon mx-auto mb-3" style="width:48px;height:48px;font-size:1.4rem;">
              <i class="bi bi-person-plus"></i>
            </div>
            <h1 class="h4 fw-bold mb-1">Pendaftaran Akun Donatur</h1>
            <p class="text-secondary small mb-0">Kami hanya meminta data minimal yang diperlukan untuk pencatatan amanah donasi.</p>
          </div>

          <?php if (!empty($flash)): ?>
            <div class="alert alert-<?= e($flash['type'] === 'danger' ? 'danger' : ($flash['type'] === 'warning' ? 'warning' : ($flash['type'] === 'info' ? 'info' : 'success'))) ?> small rounded-3 py-2 mb-3">
              <?= e($flash['message']) ?>
            </div>
          <?php endif; ?>

          <form method="POST" action="<?= e(url('/register')) ?>" data-loading>
            <?= Security::csrfField() ?>
            <div class="mb-3">
              <label for="name" class="form-label fw-medium small">Nama Lengkap <span class="text-danger">*</span></label>
              <input type="text" class="form-control" id="name" name="name" value="<?= e(Session::old('name')) ?>" placeholder="Contoh: Ahmad Fauzi" minlength="3" maxlength="120" required>
            </div>
            <div class="mb-3">
              <label for="email" class="form-label fw-medium small">Alamat Email <span class="text-danger">*</span></label>
              <input type="email" class="form-control" id="email" name="email" value="<?= e(Session::old('email')) ?>" placeholder="nama@email.com" required>
            </div>
            <div class="mb-3">
              <label for="phone" class="form-label fw-medium small">Nomor Telepon / WhatsApp <span class="text-secondary">(Opsional)</span></label>
              <input type="text" class="form-control" id="phone" name="phone" value="<?= e(Session::old('phone')) ?>" placeholder="0812xxxxxxxx">
              <div class="form-text small">Prinsip <em>Data Minimization</em>: nomor telepon bersifat opsional.</div>
            </div>
            <div class="row g-3 mb-4">
              <div class="col-md-6">
                <label for="password" class="form-label fw-medium small">Kata Sandi <span class="text-danger">*</span></label>
                <input type="password" class="form-control" id="password" name="password" minlength="8" placeholder="Minimal 8 karakter" required>
              </div>
              <div class="col-md-6">
                <label for="password_confirmation" class="form-label fw-medium small">Konfirmasi Kata Sandi <span class="text-danger">*</span></label>
                <input type="password" class="form-control" id="password_confirmation" name="password_confirmation" minlength="8" placeholder="Ulangi kata sandi" required>
              </div>
            </div>

            <button type="submit" class="btn btn-af-primary w-100 py-2 mb-3">
              <i class="bi bi-check2-circle me-1"></i> Buat Akun Donatur
            </button>
          </form>

          <div class="text-center small text-secondary">
            Sudah memiliki akun?
            <a href="<?= e(url('/login')) ?>" class="text-emerald fw-semibold text-decoration-none">Masuk di sini</a>
          </div>
        </div>
      </div>
    </div>
  </div>
</section>
