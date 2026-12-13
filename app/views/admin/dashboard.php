<div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center mb-4 gap-2">
  <div>
    <h4 class="fw-bold mb-1">Dashboard Administrasi DKM</h4>
    <p class="text-secondary small mb-0">Seluruh metrik keuangan dihitung langsung dari transaksi terverifikasi di basis data.</p>
  </div>
  <div class="d-flex gap-2">
    <a href="<?= e(url('/admin/transactions?status=pending')) ?>" class="btn btn-af-primary btn-sm">
      <i class="bi bi-check2-square me-1"></i> Antrean Verifikasi (<?= (int) $stats['pending_count'] ?>)
    </a>
    <a href="<?= e(url('/admin/distributions')) ?>" class="btn btn-af-outline btn-sm">
      <i class="bi bi-box2-heart me-1"></i> Catat Penyaluran
    </a>
  </div>
</div>

<!-- 6 Stat Cards -->
<div class="row g-3 mb-4">
  <div class="col-md-6 col-xl-4">
    <div class="af-stat-card">
      <div class="d-flex justify-content-between align-items-center mb-2">
        <span class="small text-secondary fw-medium">Total Dana Terverifikasi</span>
        <span class="af-stat-icon bg-soft-green text-emerald"><i class="bi bi-arrow-down-left-circle"></i></span>
      </div>
      <div class="h4 fw-bold text-emerald mb-0"><?= e(formatRupiah($stats['total_verified'])) ?></div>
    </div>
  </div>
  <div class="col-md-6 col-xl-4">
    <div class="af-stat-card">
      <div class="d-flex justify-content-between align-items-center mb-2">
        <span class="small text-secondary fw-medium">Total Dana Tersalurkan</span>
        <span class="af-stat-icon bg-warning-subtle text-warning"><i class="bi bi-arrow-up-right-circle"></i></span>
      </div>
      <div class="h4 fw-bold mb-0"><?= e(formatRupiah($stats['total_distributed'])) ?></div>
    </div>
  </div>
  <div class="col-md-6 col-xl-4">
    <div class="af-stat-card border-success-subtle" style="background: linear-gradient(135deg, #FFFFFF 0%, #F0FDF4 100%);">
      <div class="d-flex justify-content-between align-items-center mb-2">
        <span class="small text-secondary fw-medium">Saldo Kas Masjid</span>
        <span class="af-stat-icon bg-emerald text-white"><i class="bi bi-wallet2"></i></span>
      </div>
      <div class="h4 fw-bold text-emerald mb-0"><?= e(formatRupiah($stats['saldo'])) ?></div>
    </div>
  </div>

  <div class="col-md-4">
    <div class="af-stat-card">
      <div class="d-flex justify-content-between align-items-center">
        <div>
          <div class="small text-secondary fw-medium">Donatur Aktif</div>
          <div class="h4 fw-bold mb-0"><?= (int) $donorCount ?></div>
        </div>
        <span class="af-stat-icon bg-primary-subtle text-primary"><i class="bi bi-people"></i></span>
      </div>
    </div>
  </div>
  <div class="col-md-4">
    <div class="af-stat-card">
      <div class="d-flex justify-content-between align-items-center">
        <div>
          <div class="small text-secondary fw-medium">Transaksi Menunggu Verifikasi</div>
          <div class="h4 fw-bold text-warning mb-0"><?= (int) $stats['pending_count'] ?></div>
        </div>
        <span class="af-stat-icon bg-warning-subtle text-warning"><i class="bi bi-hourglass-split"></i></span>
      </div>
    </div>
  </div>
  <div class="col-md-4">
    <div class="af-stat-card">
      <div class="d-flex justify-content-between align-items-center">
        <div>
          <div class="small text-secondary fw-medium">Program Donasi Aktif</div>
          <div class="h4 fw-bold mb-0"><?= (int) $activeProgramCount ?></div>
        </div>
        <span class="af-stat-icon bg-soft-green text-emerald"><i class="bi bi-collection"></i></span>
      </div>
    </div>
  </div>
</div>

<!-- Chart & Recent Activity -->
<div class="row g-4 mb-4">
  <div class="col-lg-7">
    <div class="af-card p-4 h-100">
      <h6 class="fw-bold mb-3">Grafik Donasi Terverifikasi Bulanan</h6>
      <div style="height: 260px;">
        <canvas id="adminDonationChart"></canvas>
      </div>
    </div>
  </div>

  <div class="col-lg-5">
    <div class="af-card p-4 h-100">
      <div class="d-flex justify-content-between align-items-center mb-3">
        <h6 class="fw-bold mb-0">Aktivitas Administrasi Terbaru</h6>
        <a href="<?= e(url('/admin/audit-logs')) ?>" class="small text-emerald fw-semibold text-decoration-none">Semua Log</a>
      </div>
      <?php if (empty($recentAudits)): ?>
        <p class="text-secondary small mb-0">Belum ada catatan aktivitas.</p>
      <?php else: ?>
        <div class="d-grid gap-3">
          <?php foreach (array_slice($recentAudits, 0, 5) as $log): ?>
            <div class="d-flex gap-2 align-items-start pb-2 border-bottom">
              <span class="badge bg-soft-green text-emerald mt-1"><i class="bi bi-activity"></i></span>
              <div class="small">
                <div class="fw-semibold text-dark"><?= e($log['action']) ?></div>
                <div class="text-secondary"><?= e($log['description']) ?></div>
                <div class="text-muted" style="font-size:0.75rem;"><?= e($log['actor_name'] ?? 'Sistem') ?> &bull; <?= e(formatDateIndo($log['created_at'], true)) ?></div>
              </div>
            </div>
          <?php endforeach; ?>
        </div>
      <?php endif; ?>
    </div>
  </div>
</div>

<!-- Transaksi Terbaru -->
<div class="af-card p-4">
  <div class="d-flex justify-content-between align-items-center mb-3">
    <h6 class="fw-bold mb-0">Transaksi Donasi Terbaru</h6>
    <a href="<?= e(url('/admin/transactions')) ?>" class="small text-emerald fw-semibold text-decoration-none">Kelola Semua &rarr;</a>
  </div>

  <?php if (empty($recentTransactions)): ?>
    <div class="af-empty-state py-4">
      <i class="bi bi-receipt"></i>
      <h6>Belum ada transaksi masuk</h6>
    </div>
  <?php else: ?>
    <div class="table-responsive">
      <table class="table af-table mb-0">
        <thead>
          <tr>
            <th>Referensi</th>
            <th>Donatur</th>
            <th>Program</th>
            <th class="text-end">Nominal</th>
            <th>Status</th>
            <th>Aksi</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($recentTransactions as $tx): ?>
            <tr>
              <td class="font-monospace small fw-semibold"><?= e($tx['reference_code']) ?></td>
              <td>
                <?php if ((int) $tx['is_anonymous'] === 1): ?>
                  <span class="text-secondary"><i class="bi bi-incognito me-1"></i> Hamba Allah</span>
                  <?php if (Security::isSuperAdmin()): ?>
                    <span class="small text-muted d-block">(<?= e($tx['donor_name']) ?>)</span>
                  <?php endif; ?>
                <?php else: ?>
                  <?= e($tx['donor_name']) ?>
                <?php endif; ?>
              </td>
              <td class="small"><?= e(mb_strimwidth($tx['program_title'], 0, 36, '...')) ?></td>
              <td class="text-end fw-semibold text-nowrap"><?= e(formatRupiah($tx['amount'])) ?></td>
              <td><?= statusBadgeHtml($tx['status']) ?></td>
              <td>
                <a href="<?= e(url('/admin/transactions/' . $tx['id'])) ?>" class="btn btn-sm btn-af-outline">Periksa</a>
              </td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  <?php endif; ?>
</div>

<?php
$chartLabels = json_encode(array_column($monthlyTrend, 'month_key'));
$chartValues = json_encode(array_map('floatval', array_column($monthlyTrend, 'total_in')));
$extraScripts = '<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.3/dist/chart.umd.min.js"></script>' . "\n" . <<<HTML
<script>
document.addEventListener('DOMContentLoaded', () => {
  const ctx = document.getElementById('adminDonationChart');
  if (!ctx || typeof Chart === 'undefined') return;
  const labels = {$chartLabels};
  const values = {$chartValues};

  new Chart(ctx, {
    type: 'bar',
    data: {
      labels: labels.length ? labels : ['Belum ada data'],
      datasets: [{
        label: 'Donasi Terverifikasi (Rp)',
        data: values.length ? values : [0],
        backgroundColor: 'rgba(8, 127, 91, 0.85)',
        borderRadius: 8,
        maxBarThickness: 48
      }]
    },
    options: {
      responsive: true,
      maintainAspectRatio: false,
      plugins: { legend: { display: false } },
      scales: {
        y: {
          beginAtZero: true,
          ticks: {
            callback: (v) => 'Rp ' + Number(v).toLocaleString('id-ID')
          }
        }
      }
    }
  });
});
</script>
HTML;
?>
