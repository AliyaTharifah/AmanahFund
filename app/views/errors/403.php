<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>403 — Akses Ditolak | AmanahFund</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
  <link href="<?= e(asset('assets/css/style.css')) ?>" rel="stylesheet">
</head>
<body class="d-flex align-items-center justify-content-center min-vh-100 p-3">
  <div class="af-card p-4 p-md-5 text-center" style="max-width: 500px;">
    <div class="af-stat-icon bg-danger-subtle text-danger mx-auto mb-3" style="width:64px;height:64px;font-size:1.8rem;">
      <i class="bi bi-shield-exclamation"></i>
    </div>
    <h2 class="fw-bold mb-2">Akses Ditolak (403)</h2>
    <p class="text-secondary mb-4">
      Sesuai prinsip <strong>Role-Based Access Control (RBAC)</strong> dan larangan <em>Tajassus</em>, Anda tidak memiliki hak akses untuk membuka halaman atau data tersebut. Aktivitas ini telah dicatat ke sistem audit.
    </p>
    <a href="<?= e(url('/')) ?>" class="btn btn-af-primary px-4">Kembali ke Beranda</a>
  </div>
</body>
</html>
