<div class="af-card p-4">
  <div class="mb-4">
    <h5 class="fw-bold mb-1">Manajemen Permintaan Privasi Pengguna</h5>
    <p class="text-secondary small mb-0">Tinjau pengajuan penghapusan/anonimisasi akun serta pantau riwayat ekspor data pengguna.</p>
  </div>

  <?php if (empty($requests)): ?>
    <div class="af-empty-state">
      <i class="bi bi-person-lock"></i>
      <h6>Belum ada permintaan privasi</h6>
    </div>
  <?php else: ?>
    <div class="table-responsive">
      <table class="table af-table mb-0">
        <thead>
          <tr>
            <th>Tanggal</th>
            <th>Pengguna</th>
            <th>Jenis</th>
            <th>Alasan</th>
            <th>Status</th>
            <th>Aksi</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($requests as $req): ?>
            <tr>
              <td class="small text-nowrap"><?= e(formatDateIndo($req['created_at'], true)) ?></td>
              <td>
                <div class="fw-semibold"><?= e($req['user_name']) ?></div>
                <div class="small text-secondary"><?= e($req['user_email']) ?></div>
              </td>
              <td>
                <span class="badge bg-light text-dark border">
                  <?= $req['request_type'] === 'export' ? 'Ekspor Data' : 'Hapus / Anonimisasi' ?>
                </span>
              </td>
              <td class="small"><?= e($req['reason'] ?: '-') ?></td>
              <td>
                <?= statusBadgeHtml($req['status']) ?>
                <?php if (!empty($req['admin_note'])): ?>
                  <div class="small text-secondary mt-1"><?= e($req['admin_note']) ?></div>
                <?php endif; ?>
              </td>
              <td>
                <?php if ($req['request_type'] === 'delete' && $req['status'] === 'pending'): ?>
                  <button type="button" class="btn btn-sm btn-af-primary"
                    data-bs-toggle="modal"
                    data-bs-target="#processPrivacyModal"
                    data-id="<?= (int) $req['id'] ?>"
                    data-user="<?= e($req['user_name']) ?>">
                    Proses
                  </button>
                <?php else: ?>
                  <span class="small text-muted">Selesai</span>
                <?php endif; ?>
              </td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  <?php endif; ?>
</div>

<!-- Modal Proses Permintaan Privasi -->
<div class="modal fade" id="processPrivacyModal" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog">
    <form class="modal-content" id="processPrivacyForm" method="POST" action="" data-loading>
      <?= Security::csrfField() ?>
      <div class="modal-header">
        <h5 class="modal-title fw-bold">Proses Permintaan Anonimisasi</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
      </div>
      <div class="modal-body">
        <p class="small text-secondary">
          Pemohon: <strong id="privacyUserLabel"></strong>. Jika disetujui, identitas akun akan dianonimkan menjadi <em>Donatur Teranonimisasi</em> tanpa menghapus catatan nominal kas masjid.
        </p>
        <div class="mb-3">
          <label class="form-label small fw-medium">Keputusan</label>
          <select name="decision" class="form-select" required>
            <option value="approve">Setujui &amp; Anonimkan Akun</option>
            <option value="reject">Tolak Permintaan</option>
          </select>
        </div>
        <div class="mb-2">
          <label class="form-label small fw-medium">Catatan Admin (Opsional)</label>
          <textarea name="admin_note" class="form-control" rows="2" placeholder="Catatan keputusan untuk dokumentasi audit..."></textarea>
        </div>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-light" data-bs-dismiss="modal">Batal</button>
        <button type="submit" class="btn btn-af-primary">Simpan Keputusan</button>
      </div>
    </form>
  </div>
</div>

<?php
$basePrUrl = e(url('/admin/privacy-requests'));
$extraScripts = <<<HTML
<script>
document.addEventListener('DOMContentLoaded', () => {
  const modal = document.getElementById('processPrivacyModal');
  if (modal) {
    modal.addEventListener('show.bs.modal', (ev) => {
      const btn = ev.relatedTarget;
      const id = btn.getAttribute('data-id');
      document.getElementById('processPrivacyForm').action = '{$basePrUrl}/' + id + '/process';
      document.getElementById('privacyUserLabel').textContent = btn.getAttribute('data-user');
    });
  }
});
</script>
HTML;
?>
