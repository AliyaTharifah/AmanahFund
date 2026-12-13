<section class="py-5">
  <div class="container">
    <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-end mb-4 gap-3">
      <div>
        <span class="af-pill mb-2"><i class="bi bi-bar-chart-line-fill"></i> Hifz al-Mal &amp; Akuntabilitas Publik</span>
        <h1 class="h2 fw-bold mb-1">Laporan Transparansi Keuangan Masjid</h1>
        <p class="text-secondary mb-0">
          Rekapitulasi pemasukan terverifikasi dan penyaluran dana ditampilkan secara terbuka tanpa mengekspos data pribadi donatur.
        </p>
      </div>
      <span class="badge bg-soft-green py-2 px-3"><i class="bi bi-shield-check me-1"></i> Data Agregat Tanpa Identitas Donatur</span>
    </div>

    <!-- Summary Cards -->
    <div class="row g-4 mb-5">
      <div class="col-md-4">
        <div class="af-stat-card">
          <div class="d-flex align-items-center justify-content-between mb-2">
            <span class="text-secondary small fw-medium">Total Pemasukan Terverifikasi</span>
            <span class="af-stat-icon bg-soft-green text-emerald"><i class="bi bi-arrow-down-left-circle"></i></span>
          </div>
          <div class="h3 fw-bold text-emerald mb-1"><?= e(formatRupiah($stats['total_verified'])) ?></div>
          <div class="small text-secondary"><?= (int) $stats['verified_count'] ?> transaksi telah diverifikasi DKM</div>
        </div>
      </div>
      <div class="col-md-4">
        <div class="af-stat-card">
          <div class="d-flex align-items-center justify-content-between mb-2">
            <span class="text-secondary small fw-medium">Total Penyaluran Dana</span>
            <span class="af-stat-icon bg-warning-subtle text-warning"><i class="bi bi-arrow-up-right-circle"></i></span>
          </div>
          <div class="h3 fw-bold text-dark mb-1"><?= e(formatRupiah($stats['total_distributed'])) ?></div>
          <div class="small text-secondary"><?= count($distributions) ?> kegiatan penyaluran tercatat</div>
        </div>
      </div>
      <div class="col-md-4">
        <div class="af-stat-card border-success-subtle" style="background: linear-gradient(135deg, #FFFFFF 0%, #F0FDF4 100%);">
          <div class="d-flex align-items-center justify-content-between mb-2">
            <span class="text-secondary small fw-medium">Saldo Kas Masjid Saat Ini</span>
            <span class="af-stat-icon bg-emerald text-white"><i class="bi bi-wallet2"></i></span>
          </div>
          <div class="h3 fw-bold text-emerald mb-1"><?= e(formatRupiah($stats['saldo'])) ?></div>
          <div class="small text-secondary">Saldo = Pemasukan Terverifikasi &minus; Penyaluran</div>
        </div>
      </div>
    </div>

    <!-- Breakdown per Program -->
    <div class="af-card p-4 mb-5">
      <h5 class="fw-bold mb-3">Rekapitulasi Dana per Program</h5>
      <div class="table-responsive">
        <table class="table af-table mb-0">
          <thead>
            <tr>
              <th>Program Donasi</th>
              <th>Kategori</th>
              <th class="text-end">Dana Masuk</th>
              <th class="text-end">Dana Disalurkan</th>
              <th class="text-end">Sisa Program</th>
              <th>Status</th>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($programBreakdown as $row): ?>
              <?php $sisa = (float) $row['total_in'] - (float) $row['total_out']; ?>
              <tr>
                <td class="fw-semibold"><?= e($row['title']) ?></td>
                <td><span class="badge bg-light text-dark border"><?= e($row['category']) ?></span></td>
                <td class="text-end text-emerald fw-semibold"><?= e(formatRupiah($row['total_in'])) ?></td>
                <td class="text-end"><?= e(formatRupiah($row['total_out'])) ?></td>
                <td class="text-end fw-semibold"><?= e(formatRupiah($sisa)) ?></td>
                <td><?= statusBadgeHtml($row['status']) ?></td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    </div>

    <!-- Riwayat Penyaluran Dana -->
    <div class="af-card p-4">
      <h5 class="fw-bold mb-3">Riwayat Penyaluran &amp; Penggunaan Dana</h5>
      <?php if (empty($distributions)): ?>
        <div class="af-empty-state">
          <i class="bi bi-box2-heart"></i>
          <h6>Belum ada penyaluran dana tercatat</h6>
        </div>
      <?php else: ?>
        <div class="table-responsive">
          <table class="table af-table mb-0">
            <thead>
              <tr>
                <th>Tanggal</th>
                <th>Kegiatan Penyaluran</th>
                <th>Program</th>
                <th>Penerima / Keterangan</th>
                <th class="text-end">Nominal</th>
                <th>Dokumentasi</th>
              </tr>
            </thead>
            <tbody>
              <?php foreach ($distributions as $dist): ?>
                <tr>
                  <td class="text-nowrap"><?= e(formatDateIndo($dist['distributed_at'])) ?></td>
                  <td class="fw-semibold"><?= e($dist['activity_name']) ?></td>
                  <td class="small text-secondary"><?= e($dist['program_title']) ?></td>
                  <td>
                    <div class="fw-medium small"><?= e($dist['recipient_info']) ?></div>
                    <div class="text-secondary small"><?= e($dist['description']) ?></div>
                  </td>
                  <td class="text-end fw-bold text-dark text-nowrap"><?= e(formatRupiah($dist['amount'])) ?></td>
                  <td>
                    <?php if (!empty($dist['proof_file'])): ?>
                      <a href="<?= e(asset($dist['proof_file'])) ?>" target="_blank" class="btn btn-sm btn-af-outline">
                        <i class="bi bi-file-earmark-check"></i> Lihat
                      </a>
                    <?php else: ?>
                      <span class="text-secondary small">Arsip DKM</span>
                    <?php endif; ?>
                  </td>
                </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
      <?php endif; ?>
    </div>
  </div>
</section>
