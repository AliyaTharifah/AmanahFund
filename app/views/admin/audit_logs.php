<div class="af-card p-4">
  <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center mb-4 gap-3">
    <div>
      <h5 class="fw-bold mb-1">Audit Log Aktivitas Sistem</h5>
      <p class="text-secondary small mb-0">Mencatat aktivitas penting secara akuntabel tanpa menyimpan kata sandi, token CSRF, atau data sensitif.</p>
    </div>

    <form method="GET" action="<?= e(url('/admin/audit-logs')) ?>" class="d-flex gap-2">
      <select name="action" class="form-select form-select-sm" onchange="this.form.submit()">
        <option value="">-- Semua Aktivitas --</option>
        <?php foreach ($actions as $act): ?>
          <option value="<?= e($act) ?>" <?= ($actionFilter ?? '') === $act ? 'selected' : '' ?>><?= e($act) ?></option>
        <?php endforeach; ?>
      </select>
    </form>
  </div>

  <?php if (empty($logs)): ?>
    <div class="af-empty-state">
      <i class="bi bi-journal-text"></i>
      <h6>Belum ada catatan audit</h6>
    </div>
  <?php else: ?>
    <div class="table-responsive">
      <table class="table af-table mb-0">
        <thead>
          <tr>
            <th>Waktu</th>
            <th>Pengguna / Aktor</th>
            <th>Aktivitas</th>
            <th>Target</th>
            <th>Keterangan</th>
            <th>IP</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($logs as $log): ?>
            <tr>
              <td class="small text-nowrap"><?= e(formatDateIndo($log['created_at'], true)) ?></td>
              <td class="small">
                <div class="fw-semibold"><?= e($log['actor_name'] ?? 'Sistem / Tamu') ?></div>
                <div class="text-secondary"><?= e($log['actor_role'] ?? '-') ?></div>
              </td>
              <td><span class="badge bg-soft-green font-monospace"><?= e($log['action']) ?></span></td>
              <td class="small font-monospace"><?= e(($log['target_table'] ?? '-') . ($log['target_id'] ? ' #' . $log['target_id'] : '')) ?></td>
              <td class="small"><?= e($log['description']) ?></td>
              <td class="small font-monospace text-secondary"><?= e($log['ip_address']) ?></td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  <?php endif; ?>
</div>
