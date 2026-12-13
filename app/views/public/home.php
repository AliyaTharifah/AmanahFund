<section class="af-hero">
  <div class="container">
    <div class="row align-items-center g-4">
      <div class="col-lg-7">
        <span class="af-pill mb-3">
          <i class="bi bi-shield-lock-fill"></i> Privacy by Design &amp; Digital Amanah
        </span>
        <h1 class="display-5 fw-bold mb-3" style="line-height: 1.2;">
          Kelola Donasi Masjid Secara <span class="text-emerald">Amanah</span>, Transparan, &amp; Menjaga Privasi
        </h1>
        <p class="lead text-secondary mb-4">
          AmanahFund membantu jamaah menyalurkan infaq dan sedekah masjid dengan kontrol penuh atas data pribadi, opsi anonim (<em>Hamba Allah</em>), catatan doa terenkripsi, serta laporan kas publik yang akuntabel.
        </p>
        <div class="d-flex flex-wrap gap-3">
          <a href="<?= e(url(!empty($currentUser) && !Security::isAdminRole($currentUser['role']) ? '/donatur/donasi' : '/programs')) ?>" class="btn btn-af-primary btn-lg px-4">
            <i class="bi bi-heart-fill me-2"></i> Mulai Berdonasi
          </a>
          <a href="<?= e(url('/transparansi')) ?>" class="btn btn-af-outline btn-lg px-4">
            <i class="bi bi-graph-up-arrow me-2"></i> Lihat Transparansi
          </a>
        </div>
      </div>

      <div class="col-lg-5">
        <div class="af-card p-4">
          <div class="d-flex align-items-center justify-content-between mb-3">
            <span class="fw-semibold text-dark">Ringkasan Kas Masjid Real-Time</span>
            <span class="badge bg-soft-green"><i class="bi bi-check-circle me-1"></i> Terverifikasi</span>
          </div>
          <div class="p-3 rounded-3 mb-3" style="background-color: #F8FAFC; border: 1px solid #E2E8F0;">
            <div class="small text-secondary mb-1">Total Dana Terkumpul (Terverifikasi)</div>
            <div class="h3 fw-bold text-emerald mb-0"><?= e(formatRupiah($stats['total_verified'])) ?></div>
          </div>
          <div class="row g-3">
            <div class="col-6">
              <div class="p-3 rounded-3" style="background-color: #F8FAFC; border: 1px solid #E2E8F0;">
                <div class="small text-secondary mb-1">Dana Tersalurkan</div>
                <div class="fw-bold text-dark"><?= e(formatRupiah($stats['total_distributed'])) ?></div>
              </div>
            </div>
            <div class="col-6">
              <div class="p-3 rounded-3" style="background-color: #DDF3E8;">
                <div class="small text-emerald fw-medium mb-1">Saldo Kas Tersedia</div>
                <div class="fw-bold text-emerald"><?= e(formatRupiah($stats['saldo'])) ?></div>
              </div>
            </div>
          </div>
          <div class="mt-3 pt-3 border-top d-flex align-items-center justify-content-between small text-secondary">
            <span><i class="bi bi-incognito me-1 text-emerald"></i> Identitas donatur dirahasiakan dari publik</span>
            <a href="<?= e(url('/transparansi')) ?>" class="text-emerald fw-semibold text-decoration-none">Detail &rarr;</a>
          </div>
        </div>
      </div>
    </div>
  </div>
</section>

<!-- Program Donasi Aktif -->
<section class="py-5">
  <div class="container">
    <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-end mb-4 gap-2">
      <div>
        <span class="text-emerald fw-semibold small text-uppercase">Program Pilihan</span>
        <h2 class="fw-bold mb-1">Program Donasi Masjid Aktif</h2>
        <p class="text-secondary mb-0">Salurkan infaq terbaik Anda sesuai kebutuhan masjid dan umat.</p>
      </div>
      <a href="<?= e(url('/programs')) ?>" class="btn btn-af-outline btn-sm">Lihat Semua Program</a>
    </div>

    <?php if (empty($activePrograms)): ?>
      <div class="af-card af-empty-state">
        <i class="bi bi-collection"></i>
        <h5>Belum ada program donasi aktif</h5>
        <p class="mb-0">Pengurus DKM belum membuka program baru saat ini.</p>
      </div>
    <?php else: ?>
      <div class="row g-4">
        <?php foreach ($activePrograms as $prog): ?>
          <?php
            $target = max(1, (float) $prog['target_amount']);
            $pct = min(100, round(((float) $prog['collected_amount'] / $target) * 100, 1));
          ?>
          <div class="col-md-6 col-lg-4">
            <div class="af-card af-card-hover h-100 d-flex flex-column">
              <img src="<?= e(asset($prog['image_path'] ?: 'assets/images/program-renovasi.svg')) ?>" alt="<?= e($prog['title']) ?>" class="af-program-img">
              <div class="p-4 d-flex flex-column flex-grow-1">
                <div class="d-flex justify-content-between align-items-center mb-2">
                  <span class="badge bg-soft-green"><?= e($prog['category']) ?></span>
                  <?= statusBadgeHtml($prog['status']) ?>
                </div>
                <h5 class="fw-semibold mb-2"><?= e($prog['title']) ?></h5>
                <p class="text-secondary small flex-grow-1"><?= e(mb_strimwidth($prog['description'], 0, 120, '...')) ?></p>

                <div class="mt-2 mb-3">
                  <div class="d-flex justify-content-between small mb-1">
                    <span class="fw-semibold text-emerald"><?= e(formatRupiah($prog['collected_amount'])) ?></span>
                    <span class="text-secondary">dari <?= e(formatRupiah($prog['target_amount'])) ?></span>
                  </div>
                  <div class="progress af-progress">
                    <div class="progress-bar" role="progressbar" style="width: <?= e((string) $pct) ?>%" aria-valuenow="<?= e((string) $pct) ?>" aria-valuemin="0" aria-valuemax="100"></div>
                  </div>
                  <div class="d-flex justify-content-between small text-secondary mt-1">
                    <span><?= e((string) $pct) ?>% tercapai</span>
                    <span><?= (int) $prog['verified_donor_count'] ?> donasi terverifikasi</span>
                  </div>
                </div>

                <div class="d-flex gap-2">
                  <a href="<?= e(url('/programs/' . $prog['id'])) ?>" class="btn btn-af-outline btn-sm flex-grow-1">Detail</a>
                  <a href="<?= e(url('/donatur/donasi?program_id=' . $prog['id'])) ?>" class="btn btn-af-primary btn-sm flex-grow-1">Donasi</a>
                </div>
              </div>
            </div>
          </div>
        <?php endforeach; ?>
      </div>
    <?php endif; ?>
  </div>
</section>

<!-- Pilar Amanah & Privacy by Design -->
<section class="py-5 bg-white border-top">
  <div class="container">
    <div class="text-center mx-auto mb-5" style="max-width: 680px;">
      <span class="text-emerald fw-semibold small text-uppercase">Nilai &amp; Arsitektur</span>
      <h2 class="fw-bold mb-2">Prinsip Digital Amanah &amp; Privacy by Design</h2>
      <p class="text-secondary mb-0">
        Menggabungkan etika pengelolaan amanah dalam Islam dengan kontrol keamanan perangkat lunak modern.
      </p>
    </div>

    <div class="row g-4">
      <div class="col-md-6 col-lg-3">
        <div class="af-stat-card">
          <div class="af-stat-icon bg-soft-green text-emerald mb-3"><i class="bi bi-shield-check"></i></div>
          <h6 class="fw-bold">Digital Amanah (QS. An-Nisa: 58)</h6>
          <p class="small text-secondary mb-0">Setiap bukti donasi diverifikasi oleh bendahara berwenang dan setiap aksi admin dicatat ke Audit Log.</p>
        </div>
      </div>
      <div class="col-md-6 col-lg-3">
        <div class="af-stat-card">
          <div class="af-stat-icon bg-soft-green text-emerald mb-3"><i class="bi bi-eye-slash"></i></div>
          <h6 class="fw-bold">Anti-Tajassus (QS. Al-Hujurat: 12)</h6>
          <p class="small text-secondary mb-0">Pembatasan RBAC &amp; kueri berbasis kepemilikan mencegah pihak tidak berwenang mengintip transaksi donatur lain.</p>
        </div>
      </div>
      <div class="col-md-6 col-lg-3">
        <div class="af-stat-card">
          <div class="af-stat-icon bg-soft-green text-emerald mb-3"><i class="bi bi-lock"></i></div>
          <h6 class="fw-bold">Hifz al-Irdh &amp; Enkripsi E2EE</h6>
          <p class="small text-secondary mb-0">Opsi donasi anonim dan enkripsi catatan doa via Web Crypto API (AES-GCM + RSA-OAEP) sebelum tersimpan di DB.</p>
        </div>
      </div>
      <div class="col-md-6 col-lg-3">
        <div class="af-stat-card">
          <div class="af-stat-icon bg-soft-green text-emerald mb-3"><i class="bi bi-cash-coin"></i></div>
          <h6 class="fw-bold">Hifz al-Mal &amp; Transparansi</h6>
          <p class="small text-secondary mb-0">Laporan arus kas masuk, penyaluran, dan saldo akhir terbuka bagi jamaah tanpa membuka identitas donatur.</p>
        </div>
      </div>
    </div>

    <div class="text-center mt-4">
      <a href="<?= e(url('/etika-privasi')) ?>" class="btn btn-af-outline">Pelajari Landasan Etika &amp; Arsitektur Privasi</a>
    </div>
  </div>
</section>
