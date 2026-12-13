# Dokumentasi Arsitektur & Perancangan Sistem AmanahFund

Dokumen ini memuat perancangan teknis aplikasi **AmanahFund** untuk mendukung laporan tugas besar mata kuliah ICT dan Islam.

---

## 1. Entity Relationship Diagram (ERD)

```mermaid
erDiagram
    USERS ||--o{ DONATIONS : membuat
    USERS ||--o{ PRIVACY_REQUESTS : mengajukan
    USERS ||--o{ AUDIT_LOGS : melakukan
    USERS ||--o{ DONATION_PROGRAMS : membuat
    USERS ||--o{ FUND_DISTRIBUTIONS : mencatat
    USERS ||--o{ ENCRYPTION_PUBLIC_KEYS : menerbitkan
    DONATION_PROGRAMS ||--o{ DONATIONS : menerima
    DONATION_PROGRAMS ||--o{ FUND_DISTRIBUTIONS : menyalurkan
    DONATIONS ||--|| PAYMENT_PROOFS : memiliki

    USERS {
        int id PK
        varchar name
        varchar email UK
        varchar password
        varchar phone
        enum role
        tinyint is_anon_default
        tinyint is_anonymized
        timestamp deleted_at
        timestamp created_at
    }

    ENCRYPTION_PUBLIC_KEYS {
        int id PK
        int admin_user_id FK
        varchar key_label
        text public_key_jwk
        varchar fingerprint
        tinyint is_active
    }

    DONATION_PROGRAMS {
        int id PK
        varchar title
        varchar slug UK
        varchar category
        text description
        varchar image_path
        decimal target_amount
        decimal collected_amount
        enum status
        int created_by FK
    }

    DONATIONS {
        int id PK
        varchar reference_code UK
        int user_id FK
        int program_id FK
        decimal amount
        varchar payment_method
        tinyint is_anonymous
        longtext encrypted_note
        enum status
        text rejection_reason
    }

    PAYMENT_PROOFS {
        int id PK
        int donation_id FK
        varchar file_path
        varchar original_mime
        int file_size
        timestamp uploaded_at
        int verified_by FK
        timestamp verified_at
    }

    FUND_DISTRIBUTIONS {
        int id PK
        int program_id FK
        varchar activity_name
        decimal amount
        text description
        varchar recipient_info
        varchar proof_file
        date distributed_at
        int created_by FK
    }

    PRIVACY_REQUESTS {
        int id PK
        int user_id FK
        enum request_type
        text reason
        enum status
        text admin_note
        int processed_by FK
        timestamp processed_at
    }

    AUDIT_LOGS {
        int id PK
        int user_id FK
        varchar action
        varchar target_table
        int target_id
        text description
        varchar ip_address
        timestamp created_at
    }
```

---

## 2. Use Case Diagram

```mermaid
flowchart LR
    Guest([Pengunjung Umum])
    Donor([Donatur])
    Staff([Staff Publikasi DKM])
    Admin([Super Admin / Bendahara])

    subgraph AmanahFund System
        UC1["Lihat Beranda & Program Donasi"]
        UC2["Lihat Transparansi Keuangan Publik"]
        UC3["Lihat Halaman Etika & Privasi"]
        UC4["Registrasi & Login"]
        UC5["Kirim Donasi, Enkripsi Catatan & Upload Bukti"]
        UC6["Lihat Riwayat & Status Donasi Pribadi"]
        UC7["Privacy Center: Lihat, Ekspor JSON/CSV, Ajukan Hapus Akun"]
        UC8["Kelola Program Donasi (CRUD)"]
        UC9["Catat Penyaluran Dana Masjid"]
        UC10["Verifikasi / Tolak Bukti Donasi"]
        UC11["Proses Permintaan Anonimisasi Akun"]
        UC12["Kelola Kunci & Dekripsi Catatan E2EE"]
        UC13["Pantau Audit Log Sistem"]
    end

    Guest --> UC1
    Guest --> UC2
    Guest --> UC3
    Guest --> UC4

    Donor --> UC1
    Donor --> UC2
    Donor --> UC5
    Donor --> UC6
    Donor --> UC7

    Staff --> UC8
    Staff --> UC9
    Staff --> UC13

    Admin --> UC8
    Admin --> UC9
    Admin --> UC10
    Admin --> UC11
    Admin --> UC12
    Admin --> UC13
```

---

## 3. Flowchart Alur Sistem Utama

### 3.1 Alur Donasi Terenkripsi & Verifikasi
```mermaid
flowchart TD
    A([Donatur Membuka Form Donasi]) --> B[Pilih Program, Nominal & Metode Simulasi]
    B --> C{Isi Catatan Doa Privat?}
    C -- Ya --> D[Browser Enkripsi AES-256-GCM + Wrap Key RSA-OAEP Public Key Admin]
    C -- Tidak --> E[Lampirkan Bukti Transfer JPG/PNG/WEBP/PDF]
    D --> E
    E --> F[Server Validasi CSRF, Nominal > 0, Program Aktif, MIME File]
    F --> G[Simpan Nama Acak & Status = pending]
    G --> H[Super Admin Periksa Bukti Transfer]
    H --> I{Bukti Valid?}
    I -- Ya --> J[Update Status = verified, Tambah Saldo Program, Catat Audit Log]
    I -- Tidak --> K[Update Status = rejected + Alasan, Catat Audit Log]
    J --> L([Tampil di Transparansi Publik Tanpa Identitas Donatur])
```

### 3.2 Alur Privacy Center (Ekspor & Anonimisasi Akun)
```mermaid
flowchart TD
    P1([Donatur Masuk Privacy Center]) --> P2{Pilih Layanan}
    P2 -- Ekspor Data --> P3[Ambil Data Khusus Session user_id]
    P3 --> P4[Unduh JSON / CSV & Catat Audit Log]
    P2 -- Hapus Akun --> P5[Isi Alasan & Ajukan Request status = pending]
    P5 --> P6[Super Admin Tinjau di Panel Privasi]
    P6 --> P7{Disetujui?}
    P7 -- Ya --> P8[Anonimkan Tabel users: Nama, Email, Telepon, Kunci Login]
    P8 --> P9[Pertahankan Baris Nominal di Tabel donations untuk Akurasi Kas]
    P7 -- Tidak --> P10[Status Request = rejected + Catatan Admin]
```

---

## 4. Arsitektur Sistem Berlapis

```mermaid
flowchart TB
    L1["1. Presentation Layer<br/>HTML5, CSS3, Bootstrap 5, Chart.js, Web Crypto API (AES-GCM + RSA-OAEP)"]
    L2["2. Routing & Security Middleware<br/>Router.php, Session.php, Security.php (CSRF, RBAC, IDOR Guard, Upload Validator, Escaping)"]
    L3["3. Application Logic Layer (Controllers)<br/>PublicController, AuthController, DonorController, AdminController, PrivacyController, FileController"]
    L4["4. Data Access Layer (Models + PDO)<br/>Prepared Statements & Transaksi Atomik (User, Program, Donation, FundDistribution, PrivacyRequest, AuditLog, EncryptionKey)"]
    L5[("5. Data Storage Layer<br/>MySQL / MariaDB (amanahfund) + Penyimpanan Upload Terisolasi (.htaccess)")]

    L1 --> L2 --> L3 --> L4 --> L5
```

---

## 5. Daftar Kebutuhan Fungsional

| Kode | Kebutuhan Fungsional | Aktor |
| :--- | :--- | :--- |
| **FR-01** | Sistem menyediakan halaman beranda, daftar program, detail program, transparansi keuangan, dan informasi etika tanpa memerlukan login. | Pengunjung |
| **FR-02** | Sistem menyediakan registrasi akun donatur dan login menggunakan verifikasi bcrypt serta manajemen sesi. | Pengunjung, Donatur, Admin |
| **FR-03** | Sistem menerapkan pembatasan hak akses berbasis peran (`donor`, `staff_publikasi`, `super_admin`) pada sisi backend. | Sistem |
| **FR-04** | Donatur dapat memilih program aktif, mengisi nominal positif, memilih mode anonim (*Hamba Allah*), dan mengunggah bukti transfer simulasi. | Donatur |
| **FR-05** | Browser donatur mengenkripsi catatan doa privat menggunakan Web Crypto API (AES-256-GCM + RSA-OAEP-256) sebelum dikirim ke server. | Donatur |
| **FR-06** | Donatur dapat melihat ringkasan dan riwayat transaksi miliknya sendiri tanpa bisa mengakses transaksi donatur lain. | Donatur |
| **FR-07** | Super Admin dapat memverifikasi atau menolak donasi berstatus `pending`, dan sistem memperbarui saldo program secara atomik. | Super Admin |
| **FR-08** | Admin dapat menambah, mengubah, dan menghapus/menonaktifkan program donasi masjid. | Staff & Super Admin |
| **FR-09** | Admin dapat mencatat penyaluran dana masjid dengan validasi saldo tersedia dan memperbarui laporan transparansi publik. | Staff & Super Admin |
| **FR-10** | Pengguna dapat mengakses Privacy Center untuk melihat data tersimpan, mengunduh salinan data (JSON/CSV), dan mengajukan penghapusan akun. | Donatur, Staff |
| **FR-11** | Super Admin dapat memproses pengajuan penghapusan akun dengan menganonimkan identitas tanpa menghapus nominal transaksi kas. | Super Admin |
| **FR-12** | Super Admin dapat mengelola pasangan kunci RSA-OAEP dan mendekripsi catatan privat donatur secara lokal di browser. | Super Admin |
| **FR-13** | Sistem mencatat seluruh aktivitas penting ke dalam tabel `audit_logs` secara otomatis. | Sistem |

---

## 6. Daftar Kebutuhan Nonfungsional

| Kode | Kategori | Spesifikasi |
| :--- | :--- | :--- |
| **NFR-01** | Keamanan Kredensial | Kata sandi wajib di-hash dengan bcrypt (`password_hash`) dan tidak pernah ditampilkan kembali kepada admin. |
| **NFR-02** | Proteksi Injeksi & XSS | Seluruh kueri database menggunakan PDO *prepared statements* dan keluaran HTML di-*escape* dengan `htmlspecialchars`. |
| **NFR-03** | Proteksi CSRF & Sesi | Seluruh request pengubah data memeriksa token CSRF; cookie sesi menggunakan `HttpOnly` dan `SameSite=Lax`. |
| **NFR-04** | Keamanan Unggahan | Validasi MIME berbasis `finfo`, ukuran maksimal 2 MB, nama file acak, blokir eksekusi PHP di `uploads/`, serta kontrol akses `/files/proof/{id}`. |
| **NFR-05** | Privasi Publik | Halaman publik tidak boleh menampilkan nama, email, telepon, atau bukti transfer milik donatur. |
| **NFR-06** | Responsivitas UI | Antarmuka responsif untuk desktop, tablet, dan mobile menggunakan Bootstrap 5 dengan bahasa Indonesia. |
| **NFR-07** | Portabilitas XAMPP | Aplikasi berjalan di lingkungan PHP 8+ dan MySQL/MariaDB melalui XAMPP tanpa dependensi Node/framework eksternal pada runtime server. |
