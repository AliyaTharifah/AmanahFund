# AmanahFund

Aplikasi web pengelolaan donasi masjid berbasis PHP dan MySQL. Sistem ini membantu pengurus DKM mencatat donasi masuk, memverifikasi bukti transfer, dan melaporkan penyaluran dana secara terbuka tanpa menampilkan data pribadi donatur ke publik.

## Fitur Utama

- **Halaman publik**: ringkasan kas masjid, daftar program donasi aktif, serta laporan pemasukan, penyaluran, dan saldo.
- **Donasi**: pengisian form donasi (transfer bank/QRIS simulasi), unggah bukti transfer, opsi tampil anonim, dan catatan doa privat terenkripsi.
- **Admin DKM**: pengelolaan program, verifikasi bukti transfer, pencatatan penyaluran dana, dan log aktivitas admin.
- **Privasi pengguna**: pembatasan akses sesuai peran (`donor`, `staff_publikasi`, `super_admin`), unduh data pribadi (JSON/CSV), dan pengajuan penghapusan/anonimisasi akun.

## Teknologi

- PHP 8.2 dan MySQL / MariaDB
- HTML, CSS, Bootstrap 5, JavaScript, dan Chart.js
- Web API untuk enkripsi catatan doa di sisi browser
- XAMPP

## Cara Menjalankan

1. Jalankan **Apache** dan **MySQL** di XAMPP.
2. Letakkan folder `AmanahFund` di dalam `htdocs`.
3. Salin `.env.example` menjadi `.env`, lalu sesuaikan konfigurasi database lokal (`DB_DATABASE=amanahfund`).
4. Impor `database/amanahfund.sql` ke MySQL lewat phpMyAdmin untuk membuat tabel dan data contoh.
5. Buka `http://localhost/AmanahFund/public/` di browser, atau jalankan server bawaan PHP dari folder proyek:

```bash
php -S 127.0.0.1:8000 -t public

```

## Akun Demo

| Peran | Email | Password |
| --- | --- | --- |
| Super Admin | `admin@amanahfund.test` | `AdminAmanah2026!` |
| Staff Publikasi | `staff@amanahfund.test` | `StaffAmanah2026!` |
| Donatur | `donatur@amanahfund.test` | `DonaturAmanah2026!` |

Untuk mencoba dekripsi catatan doa, masuk sebagai Super Admin, buka `/admin/encryption`, lalu unggah file `documentation/DEMO_E2EE_PRIVATE_KEY.json`.

## Catatan

* Pembayaran masih berupa simulasi dengan verifikasi manual, belum terhubung ke payment gateway.
* Aplikasi ditujukan untuk pengelolaan satu masjid.
* Dokumentasi diagram sistem tersedia di `documentation/SISTEM_ARSITEKTUR_DAN_DIAGRAM.md`.

```

```