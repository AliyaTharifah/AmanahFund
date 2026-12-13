<section class="py-5">
  <div class="container">
    <div class="row justify-content-center">
      <div class="col-md-7 col-lg-5">
        <div class="af-card p-4 p-md-5">
          <div class="text-center mb-4">
            <div class="af-brand-icon mx-auto mb-3" style="width:48px;height:48px;font-size:1.4rem;">
              <i class="bi bi-shield-check"></i>
            </div>
            <h1 class="h4 fw-bold mb-1">Masuk ke AmanahFund</h1>
            <p class="text-secondary small mb-0">Kelola donasi masjid atau administrasi DKM Anda dengan aman.</p>
          </div>

          <?php if (!empty($flash)): ?>
            <div class="alert alert-<?= e($flash['type'] === 'danger' ? 'danger' : ($flash['type'] === 'warning' ? 'warning' : ($flash['type'] === 'info' ? 'info' : 'success'))) ?> small rounded-3 py-2 mb-3">
              <?= e($flash['message']) ?>
            </div>
          <?php endif; ?>

          <form method="POST" action="<?= e(url('/login')) ?>" data-loading>
            <?= Security::csrfField() ?>
            <div class="mb-3">
              <label for="email" class="form-label fw-medium small">Alamat Email</label>
              <input type="email" class="form-control" id="email" name="email" value="<?= e(Session::old('email')) ?>" placeholder="nama@email.com" required autofocus>
            </div>
            <div class="mb-4">
              <label for="password" class="form-label fw-medium small">Kata Sandi</label>
              <input type="password" class="form-control" id="password" name="password" placeholder="Masukkan kata sandi" required>
            </div>
            <button type="submit" class="btn btn-af-primary w-100 py-2 mb-3">
              <i class="bi bi-box-arrow-in-right me-1"></i> Masuk
            </button>
          </form>

          <div class="text-center small text-secondary mb-4">
            Belum memiliki akun donatur?
            <a href="<?= e(url('/register')) ?>" class="text-emerald fw-semibold text-decoration-none">Daftar Sekarang</a>
          </div>
          </div>
        </div>
      </div>
    </div>
  </div>
</section>
