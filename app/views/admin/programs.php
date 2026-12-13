<div class="d-flex flex-column flex-sm-row justify-content-between align-items-sm-center mb-4 gap-2">
  <div>
    <h5 class="fw-bold mb-1">Manajemen Program Donasi</h5>
    <p class="text-secondary small mb-0">Tambah, perbarui, atau nonaktifkan program penggalangan dana masjid.</p>
  </div>
  <button type="button" class="btn btn-af-primary btn-sm" data-bs-toggle="modal" data-bs-target="#createProgramModal">
    <i class="bi bi-plus-lg me-1"></i> Tambah Program Baru
  </button>
</div>

<div class="af-card p-4">
  <?php if (empty($programs)): ?>
    <div class="af-empty-state">
      <i class="bi bi-collection"></i>
      <h6>Belum ada program donasi</h6>
    </div>
  <?php else: ?>
    <div class="table-responsive">
      <table class="table af-table mb-0">
        <thead>
          <tr>
            <th>Program</th>
            <th>Kategori</th>
            <th class="text-end">Terkumpul</th>
            <th class="text-end">Target</th>
            <th>Status</th>
            <th>Aksi</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($programs as $prog): ?>
            <tr>
              <td>
                <div class="d-flex align-items-center gap-3">
                  <img src="<?= e(asset($prog['image_path'] ?: 'assets/images/program-renovasi.svg')) ?>" alt="" class="rounded-2 border" style="width:54px;height:40px;object-fit:cover;">
                  <div>
                    <div class="fw-semibold"><?= e($prog['title']) ?></div>
                    <div class="small text-secondary"><?= (int) $prog['verified_donor_count'] ?> donasi terverifikasi</div>
                  </div>
                </div>
              </td>
              <td class="small"><?= e($prog['category']) ?></td>
              <td class="text-end text-emerald fw-semibold text-nowrap"><?= e(formatRupiah($prog['collected_amount'])) ?></td>
              <td class="text-end text-nowrap"><?= e(formatRupiah($prog['target_amount'])) ?></td>
              <td><?= statusBadgeHtml($prog['status']) ?></td>
              <td>
                <div class="d-flex gap-2">
                  <button type="button" class="btn btn-sm btn-af-outline"
                    data-bs-toggle="modal"
                    data-bs-target="#editProgramModal"
                    data-id="<?= (int) $prog['id'] ?>"
                    data-title="<?= e($prog['title']) ?>"
                    data-category="<?= e($prog['category']) ?>"
                    data-description="<?= e($prog['description']) ?>"
                    data-target="<?= e((string) (int) $prog['target_amount']) ?>"
                    data-status="<?= e($prog['status']) ?>">
                    <i class="bi bi-pencil"></i>
                  </button>
                  <button type="button" class="btn btn-sm btn-outline-danger"
                    data-bs-toggle="modal"
                    data-bs-target="#deleteProgramModal"
                    data-id="<?= (int) $prog['id'] ?>"
                    data-title="<?= e($prog['title']) ?>">
                    <i class="bi bi-trash"></i>
                  </button>
                </div>
              </td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  <?php endif; ?>
</div>

<!-- Modal Tambah Program -->
<div class="modal fade" id="createProgramModal" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog modal-lg">
    <form class="modal-content" method="POST" action="<?= e(url('/admin/programs')) ?>" enctype="multipart/form-data" data-loading>
      <?= Security::csrfField() ?>
      <div class="modal-header">
        <h5 class="modal-title fw-bold">Tambah Program Donasi</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
      </div>
      <div class="modal-body">
        <div class="mb-3">
          <label class="form-label small fw-medium">Nama Program</label>
          <input type="text" class="form-control" name="title" required minlength="5">
        </div>
        <div class="row g-3 mb-3">
          <div class="col-md-6">
            <label class="form-label small fw-medium">Kategori</label>
            <select name="category" class="form-select">
              <option value="Infrastruktur Masjid">Infrastruktur Masjid</option>
              <option value="Sosial &amp; Kemanusiaan">Sosial &amp; Kemanusiaan</option>
              <option value="Pendidikan Islam">Pendidikan Islam</option>
              <option value="Operasional Masjid">Operasional Masjid</option>
            </select>
          </div>
          <div class="col-md-6">
            <label class="form-label small fw-medium">Target Dana (Rp)</label>
            <input type="number" class="form-control" name="target_amount" min="100000" step="10000" required>
          </div>
        </div>
        <div class="mb-3">
          <label class="form-label small fw-medium">Deskripsi Program</label>
          <textarea name="description" class="form-control" rows="3" required minlength="15"></textarea>
        </div>
        <div class="row g-3">
          <div class="col-md-6">
            <label class="form-label small fw-medium">Status</label>
            <select name="status" class="form-select">
              <option value="active">Aktif</option>
              <option value="inactive">Nonaktif</option>
            </select>
          </div>
          <div class="col-md-6">
            <label class="form-label small fw-medium">Gambar Program (Opsional)</label>
            <input type="file" name="image" class="form-control" accept=".jpg,.jpeg,.png,.webp">
          </div>
        </div>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-light" data-bs-dismiss="modal">Batal</button>
        <button type="submit" class="btn btn-af-primary">Simpan Program</button>
      </div>
    </form>
  </div>
</div>

<!-- Modal Edit Program -->
<div class="modal fade" id="editProgramModal" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog modal-lg">
    <form class="modal-content" id="editProgramForm" method="POST" action="" enctype="multipart/form-data" data-loading>
      <?= Security::csrfField() ?>
      <div class="modal-header">
        <h5 class="modal-title fw-bold">Edit Program Donasi</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
      </div>
      <div class="modal-body">
        <div class="mb-3">
          <label class="form-label small fw-medium">Nama Program</label>
          <input type="text" class="form-control" name="title" id="editTitle" required minlength="5">
        </div>
        <div class="row g-3 mb-3">
          <div class="col-md-6">
            <label class="form-label small fw-medium">Kategori</label>
            <input type="text" class="form-control" name="category" id="editCategory" required>
          </div>
          <div class="col-md-6">
            <label class="form-label small fw-medium">Target Dana (Rp)</label>
            <input type="number" class="form-control" name="target_amount" id="editTarget" min="100000" required>
          </div>
        </div>
        <div class="mb-3">
          <label class="form-label small fw-medium">Deskripsi Program</label>
          <textarea name="description" class="form-control" id="editDescription" rows="3" required minlength="15"></textarea>
        </div>
        <div class="row g-3">
          <div class="col-md-6">
            <label class="form-label small fw-medium">Status</label>
            <select name="status" class="form-select" id="editStatus">
              <option value="active">Aktif</option>
              <option value="completed">Selesai</option>
              <option value="inactive">Nonaktif</option>
            </select>
          </div>
          <div class="col-md-6">
            <label class="form-label small fw-medium">Ganti Gambar (Opsional)</label>
            <input type="file" name="image" class="form-control" accept=".jpg,.jpeg,.png,.webp">
          </div>
        </div>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-light" data-bs-dismiss="modal">Batal</button>
        <button type="submit" class="btn btn-af-primary">Simpan Perubahan</button>
      </div>
    </form>
  </div>
</div>

<!-- Modal Hapus/Nonaktifkan Program -->
<div class="modal fade" id="deleteProgramModal" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog">
    <form class="modal-content" id="deleteProgramForm" method="POST" action="" data-loading>
      <?= Security::csrfField() ?>
      <div class="modal-header">
        <h5 class="modal-title fw-bold">Konfirmasi Hapus / Nonaktifkan</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
      </div>
      <div class="modal-body small">
        Apakah Anda yakin ingin menghapus atau menonaktifkan program <strong id="deleteProgramTitle"></strong>?
        Jika program sudah memiliki transaksi, statusnya akan otomatis diubah menjadi <em>Nonaktif</em> agar laporan keuangan tetap konsisten.
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-light" data-bs-dismiss="modal">Batal</button>
        <button type="submit" class="btn btn-danger">Lanjutkan</button>
      </div>
    </form>
  </div>
</div>

<?php
$baseProgUrl = e(url('/admin/programs'));
$extraScripts = <<<HTML
<script>
document.addEventListener('DOMContentLoaded', () => {
  const editModal = document.getElementById('editProgramModal');
  if (editModal) {
    editModal.addEventListener('show.bs.modal', (ev) => {
      const btn = ev.relatedTarget;
      const id = btn.getAttribute('data-id');
      document.getElementById('editProgramForm').action = '{$baseProgUrl}/' + id + '/update';
      document.getElementById('editTitle').value = btn.getAttribute('data-title');
      document.getElementById('editCategory').value = btn.getAttribute('data-category');
      document.getElementById('editDescription').value = btn.getAttribute('data-description');
      document.getElementById('editTarget').value = btn.getAttribute('data-target');
      document.getElementById('editStatus').value = btn.getAttribute('data-status');
    });
  }

  const delModal = document.getElementById('deleteProgramModal');
  if (delModal) {
    delModal.addEventListener('show.bs.modal', (ev) => {
      const btn = ev.relatedTarget;
      const id = btn.getAttribute('data-id');
      document.getElementById('deleteProgramForm').action = '{$baseProgUrl}/' + id + '/delete';
      document.getElementById('deleteProgramTitle').textContent = btn.getAttribute('data-title');
    });
  }
});
</script>
HTML;
?>
