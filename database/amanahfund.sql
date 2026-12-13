-- =============================================================================
-- AmanahFund Database Schema & Seed Data
-- Aplikasi Pengelolaan Donasi Masjid Berbasis Privacy by Design & Digital Amanah
-- Target RDBMS: MySQL 8.0+ / MariaDB 10.4+ (XAMPP)
-- =============================================================================

CREATE DATABASE IF NOT EXISTS `amanahfund`
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

USE `amanahfund`;

SET FOREIGN_KEY_CHECKS = 0;

DROP TABLE IF EXISTS `audit_logs`;
DROP TABLE IF EXISTS `privacy_requests`;
DROP TABLE IF EXISTS `fund_distributions`;
DROP TABLE IF EXISTS `payment_proofs`;
DROP TABLE IF EXISTS `donations`;
DROP TABLE IF EXISTS `donation_programs`;
DROP TABLE IF EXISTS `encryption_public_keys`;
DROP TABLE IF EXISTS `users`;

SET FOREIGN_KEY_CHECKS = 1;

-- -----------------------------------------------------------------------------
-- 1. Tabel users
-- Menyimpan akun Donatur, Staff Publikasi, dan Super Admin.
-- Kolom deleted_at mendukung soft-delete/anonimisasi (Right to Erasure).
-- -----------------------------------------------------------------------------
CREATE TABLE `users` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `name` VARCHAR(120) NOT NULL,
  `email` VARCHAR(150) NOT NULL,
  `password` VARCHAR(255) NOT NULL,
  `phone` VARCHAR(30) NULL DEFAULT NULL,
  `role` ENUM('donor', 'staff_publikasi', 'super_admin') NOT NULL DEFAULT 'donor',
  `is_anon_default` TINYINT(1) NOT NULL DEFAULT 0,
  `is_anonymized` TINYINT(1) NOT NULL DEFAULT 0,
  `deleted_at` TIMESTAMP NULL DEFAULT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_users_email` (`email`),
  KEY `idx_users_role` (`role`),
  KEY `idx_users_deleted_at` (`deleted_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- -----------------------------------------------------------------------------
-- 2. Tabel encryption_public_keys
-- Menyimpan HANYA Public Key RSA-OAEP milik Admin untuk enkripsi catatan privat
-- di sisi browser (Web Crypto API). Private Key TIDAK PERNAH disimpan di server/DB.
-- -----------------------------------------------------------------------------
CREATE TABLE `encryption_public_keys` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `admin_user_id` INT UNSIGNED NOT NULL,
  `key_label` VARCHAR(100) NOT NULL DEFAULT 'Kunci Publik Admin Utama',
  `public_key_jwk` TEXT NOT NULL,
  `fingerprint` VARCHAR(64) NOT NULL,
  `is_active` TINYINT(1) NOT NULL DEFAULT 1,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_epk_admin` (`admin_user_id`),
  KEY `idx_epk_active` (`is_active`),
  CONSTRAINT `fk_epk_admin` FOREIGN KEY (`admin_user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- -----------------------------------------------------------------------------
-- 3. Tabel donation_programs
-- Menyimpan program penggalangan dana masjid.
-- -----------------------------------------------------------------------------
CREATE TABLE `donation_programs` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `title` VARCHAR(180) NOT NULL,
  `slug` VARCHAR(200) NOT NULL,
  `category` VARCHAR(80) NOT NULL DEFAULT 'Operasional Masjid',
  `description` TEXT NOT NULL,
  `image_path` VARCHAR(255) NULL DEFAULT NULL,
  `target_amount` DECIMAL(15,2) NOT NULL DEFAULT 0.00,
  `collected_amount` DECIMAL(15,2) NOT NULL DEFAULT 0.00,
  `status` ENUM('active', 'inactive', 'completed') NOT NULL DEFAULT 'active',
  `created_by` INT UNSIGNED NULL DEFAULT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_programs_slug` (`slug`),
  KEY `idx_programs_status` (`status`),
  KEY `idx_programs_created_by` (`created_by`),
  CONSTRAINT `fk_programs_creator` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- -----------------------------------------------------------------------------
-- 4. Tabel donations
-- Menyimpan transaksi donasi. Catatan privat/doa disimpan sebagai ciphertext
-- (AES-256-GCM + RSA-OAEP-256) pada kolom encrypted_note.
-- -----------------------------------------------------------------------------
CREATE TABLE `donations` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `reference_code` VARCHAR(32) NOT NULL,
  `user_id` INT UNSIGNED NOT NULL,
  `program_id` INT UNSIGNED NOT NULL,
  `amount` DECIMAL(15,2) NOT NULL,
  `payment_method` VARCHAR(60) NOT NULL DEFAULT 'Transfer Bank BSI',
  `is_anonymous` TINYINT(1) NOT NULL DEFAULT 0,
  `encrypted_note` LONGTEXT NULL DEFAULT NULL,
  `status` ENUM('pending', 'verified', 'rejected') NOT NULL DEFAULT 'pending',
  `rejection_reason` TEXT NULL DEFAULT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_donations_ref` (`reference_code`),
  KEY `idx_donations_user` (`user_id`),
  KEY `idx_donations_program` (`program_id`),
  KEY `idx_donations_status` (`status`),
  KEY `idx_donations_created_at` (`created_at`),
  CONSTRAINT `fk_donations_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE RESTRICT,
  CONSTRAINT `fk_donations_program` FOREIGN KEY (`program_id`) REFERENCES `donation_programs` (`id`) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- -----------------------------------------------------------------------------
-- 5. Tabel payment_proofs
-- Menyimpan metadata bukti transfer simulasi dan admin pemverifikasi.
-- -----------------------------------------------------------------------------
CREATE TABLE `payment_proofs` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `donation_id` INT UNSIGNED NOT NULL,
  `file_path` VARCHAR(255) NOT NULL,
  `original_mime` VARCHAR(100) NOT NULL,
  `file_size` INT UNSIGNED NOT NULL DEFAULT 0,
  `uploaded_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `verified_by` INT UNSIGNED NULL DEFAULT NULL,
  `verified_at` TIMESTAMP NULL DEFAULT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_proof_donation` (`donation_id`),
  KEY `idx_proof_verifier` (`verified_by`),
  CONSTRAINT `fk_proofs_donation` FOREIGN KEY (`donation_id`) REFERENCES `donations` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_proofs_verifier` FOREIGN KEY (`verified_by`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- -----------------------------------------------------------------------------
-- 6. Tabel fund_distributions
-- Menyimpan catatan penyaluran dana masjid untuk transparansi publik.
-- -----------------------------------------------------------------------------
CREATE TABLE `fund_distributions` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `program_id` INT UNSIGNED NOT NULL,
  `activity_name` VARCHAR(180) NOT NULL,
  `amount` DECIMAL(15,2) NOT NULL,
  `description` TEXT NOT NULL,
  `recipient_info` VARCHAR(200) NOT NULL,
  `proof_file` VARCHAR(255) NULL DEFAULT NULL,
  `distributed_at` DATE NOT NULL,
  `created_by` INT UNSIGNED NULL DEFAULT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_dist_program` (`program_id`),
  KEY `idx_dist_date` (`distributed_at`),
  KEY `idx_dist_creator` (`created_by`),
  CONSTRAINT `fk_dist_program` FOREIGN KEY (`program_id`) REFERENCES `donation_programs` (`id`) ON DELETE RESTRICT,
  CONSTRAINT `fk_dist_creator` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- -----------------------------------------------------------------------------
-- 7. Tabel privacy_requests
-- Menyimpan riwayat permintaan ekspor data dan pengajuan penghapusan/anonimisasi akun.
-- -----------------------------------------------------------------------------
CREATE TABLE `privacy_requests` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `user_id` INT UNSIGNED NOT NULL,
  `request_type` ENUM('export', 'delete') NOT NULL,
  `reason` TEXT NULL DEFAULT NULL,
  `status` ENUM('pending', 'approved', 'rejected', 'completed') NOT NULL DEFAULT 'pending',
  `admin_note` TEXT NULL DEFAULT NULL,
  `processed_by` INT UNSIGNED NULL DEFAULT NULL,
  `processed_at` TIMESTAMP NULL DEFAULT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_pr_user` (`user_id`),
  KEY `idx_pr_status` (`status`),
  KEY `idx_pr_type` (`request_type`),
  CONSTRAINT `fk_pr_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_pr_processor` FOREIGN KEY (`processed_by`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- -----------------------------------------------------------------------------
-- 8. Tabel audit_logs
-- Mencatat aktivitas administratif penting tanpa menyimpan password/token/data sensitif.
-- -----------------------------------------------------------------------------
CREATE TABLE `audit_logs` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `user_id` INT UNSIGNED NULL DEFAULT NULL,
  `action` VARCHAR(100) NOT NULL,
  `target_table` VARCHAR(64) NULL DEFAULT NULL,
  `target_id` INT UNSIGNED NULL DEFAULT NULL,
  `description` TEXT NOT NULL,
  `ip_address` VARCHAR(45) NOT NULL DEFAULT '127.0.0.1',
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_audit_user` (`user_id`),
  KEY `idx_audit_action` (`action`),
  KEY `idx_audit_created_at` (`created_at`),
  CONSTRAINT `fk_audit_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =============================================================================
-- SEED DATA DUMMY KONSISTEN
-- Password demo (didokumentasikan pada README.md):
--   admin@amanahfund.test       : AdminAmanah2026!
--   staff@amanahfund.test       : StaffAmanah2026!
--   donatur@amanahfund.test     : DonaturAmanah2026!
--   siti.aisyah@amanahfund.test : DonaturAmanah2026!
--   budi.santoso@amanahfund.test: DonaturAmanah2026!
-- =============================================================================

INSERT INTO `users` (`id`, `name`, `email`, `password`, `phone`, `role`, `is_anon_default`, `is_anonymized`, `deleted_at`, `created_at`) VALUES
(1, 'H. Ridwan Hakim (Ketua DKM)', 'admin@amanahfund.test', '$2y$10$BPp8ilapF9eskXD67/QlNODrKJVQvO76qxxMOyqF6fx2XtGcpdN/q', '081200001001', 'super_admin', 0, 0, NULL, '2026-11-01 08:00:00'),
(2, 'Ust. Farhan Maulana', 'staff@amanahfund.test', '$2y$10$k9pXVJsyuTE6hRgUZM2IteGD/qLpH5PUwoeCIgQcHttHxu1jCdmjO', '081200001002', 'staff_publikasi', 0, 0, NULL, '2026-11-01 08:30:00'),
(3, 'Ahmad Fauzi', 'donatur@amanahfund.test', '$2y$10$F7SmCG0eiFjXCMFImNZPzOSBeL3TpVFLoNUAbp09DYz9aCPpmyJ8e', '081311112222', 'donor', 0, 0, NULL, '2026-11-05 09:15:00'),
(4, 'Siti Aisyah', 'siti.aisyah@amanahfund.test', '$2y$10$F7SmCG0eiFjXCMFImNZPzOSBeL3TpVFLoNUAbp09DYz9aCPpmyJ8e', '081333334444', 'donor', 1, 0, NULL, '2026-11-07 14:20:00'),
(5, 'Budi Santoso', 'budi.santoso@amanahfund.test', '$2y$10$F7SmCG0eiFjXCMFImNZPzOSBeL3TpVFLoNUAbp09DYz9aCPpmyJ8e', '081355556666', 'donor', 0, 0, NULL, '2026-11-10 10:00:00');

INSERT INTO `encryption_public_keys` (`id`, `admin_user_id`, `key_label`, `public_key_jwk`, `fingerprint`, `is_active`) VALUES
(1, 1, 'Kunci Publik DKM Masjid Al-Amanah (RSA-OAEP-256)', '{"kty":"RSA","n":"xQnstWe0ezaD_PkOiZgBqoCpGLuenu25MWlXAoZiOlYt6hG2p249ZdnH5tmxU1UGcGgWCvstaPBsHbOqeiOxAcB7I_t0yq_0AoPJCvFpGofMopTMnj8KsPfAX-wXv75eYwcevjqGrfcJY_vzkSUUXiyE_YDtginn-9KuKJtwBHhn88GOwZKGeDaUnpP02PdpzvMDaGmYHmUYUlssi6w3jp_11G3ZgyoyoV1X9JV5dib_foLXVSz7KitZrRgmgsG37CIMQSbIdpfwFNZGJzKlDGRlF-Ff6oGKh4712qQKQHZ7wwNvJ1oC2EKZCoPdo6gSjOxCqEZjNniG5zGjpnDhHQ","e":"AQAB","alg":"RSA-OAEP-256","ext":true,"key_ops":["wrapKey","encrypt"]}', 'SHA256:AMANAH-DEMO-RSA-OAEP-2026', 1);

INSERT INTO `donation_programs` (`id`, `title`, `slug`, `category`, `description`, `image_path`, `target_amount`, `collected_amount`, `status`, `created_by`, `created_at`) VALUES
(1, 'Renovasi Atap & Tempat Wudhu Masjid Al-Amanah', 'renovasi-atap-tempat-wudhu-masjid', 'Infrastruktur Masjid', 'Perbaikan kebocoran atap serambi utama serta perluasan area wudhu yang ramah lansia dan penyandang disabilitas demi kenyamanan jamaah beribadah.', 'assets/images/program-renovasi.svg', 50000000.00, 4000000.00, 'active', 1, '2026-11-02 09:00:00'),
(2, 'Santunan Yatim & Dhuafa Bulanan', 'santunan-yatim-dhuafa-bulanan', 'Sosial & Kemanusiaan', 'Program penyaluran bantuan biaya pendidikan dan paket kebutuhan pokok bulanan bagi 25 anak yatim serta keluarga prasejahtera di lingkungan sekitar masjid.', 'assets/images/program-santunan.svg', 25000000.00, 1000000.00, 'active', 1, '2026-11-03 10:00:00'),
(3, 'Pengadaan Al-Quran & Perlengkapan TPA', 'pengadaan-alquran-perlengkapan-tpa', 'Pendidikan Islam', 'Pengadaan mushaf Al-Quran terjemahan, buku Iqro, meja belajar lipat, dan papan tulis untuk menunjang kegiatan belajar santri Taman Pendidikan Al-Quran.', 'assets/images/program-pendidikan.svg', 15000000.00, 1200000.00, 'active', 2, '2026-11-04 11:00:00'),
(4, 'Pengadaan Karpet Sholat Ruang Utama', 'pengadaan-karpet-sholat-ruang-utama', 'Infrastruktur Masjid', 'Pengadaan karpet sholat tebal dan higienis untuk ruang sholat utama lantai 1 Masjid Al-Amanah. Target telah terpenuhi dan disalurkan.', 'assets/images/program-karpet.svg', 10000000.00, 10000000.00, 'completed', 1, '2026-10-15 08:00:00');

INSERT INTO `donations` (`id`, `reference_code`, `user_id`, `program_id`, `amount`, `payment_method`, `is_anonymous`, `encrypted_note`, `status`, `rejection_reason`, `created_at`) VALUES
(1, 'AF-20261115-0001', 3, 4, 10000000.00, 'Transfer Bank BSI', 0, '{"v":1,"alg":"AES-256-GCM + RSA-OAEP-256","iv":"mDvv63Scz7TSooZa","wrappedKey":"k1hTWPR8eeNNdti3+LGNd/rpV6dHLMs7/HcnoEEg7RLztBNeRUDyeffpbTso0Bf5codNjjPnhtC3zeTAGHQE81PYU1G0fsO0qrk5oTCBEdmavM5IaHvxRRKoYdtIxq06jj6hYFYOSwXGi/UPVGjrNeS/hay9opHVdSr9ZG3QDey7ISWF+5PMLhXdBjMIvhONjXiP3/JzijUGB9V8HCpBDLxPmV1FhQ+JJbGddbm4Wcao4pWgsLYv1Bwi4st59MCIn6BnquEl9KutJ88LlDWxo+S33fLHBVKodAEc+8Xixj7qJgGibWbK9V9Feplgfes8G7LjUPmM3Y83PQ6UA392hQ==","ciphertext":"IlSfFMGzcP2EciacdxsihHDkHV/ncVB7iCowFNcZi+L/PPEV02zvN8Qkj5GL3XBJnich29ZHPUjIIu6Q77PnIHev7TLUSE8YDKdp+OAgJjK09M0="}', 'verified', NULL, '2026-10-20 10:15:00'),
(2, 'AF-20261118-0002', 3, 1, 1500000.00, 'Transfer Bank BSI', 0, '{"v":1,"alg":"AES-256-GCM + RSA-OAEP-256","iv":"l88YVHTf12IMSyiz","wrappedKey":"EvCiwDWDL9n5CMJ1azH6Dq2/FdMX/Eg0MvrO0pD52vScZrhntYhDeqIFGr+DZIBojTwETMSlK6qM1NE+OHz1JPlz6N9FvXl4MZMP/GqkukU+IkQqjkweMiVOdQRbtGdO9W2u1u07KqCGA5jJKCZaF35x6YDsvZ/BxOQYDtHi/PSn1nALkuEmtE2ANYUrfh0lflANHfBPaaAovjItmehSjwq/GLVh3avF8bwHryIei6aPQjOHgcETtdMekLsah5hG0Hgzla+yqf+L8ctVy5olnvbGuLixhD6hTZKXfAfjVkbntxJtwMajJaYzEaN7u7MscAlx4n2b2ApevO8lQTBaQg==","ciphertext":"VL42U5lpoZE2xgvGV+GRftRaHdduKDksIVSkLdksrk/38lLSqyjd5QJ6f3EABOFkSHqyadt8dFXv7hFC8NJxUjPy/NyMokSk4LhZD6oZh6dpGw=="}', 'verified', NULL, '2026-11-18 11:30:00'),
(3, 'AF-20261120-0003', 4, 1, 2500000.00, 'QRIS Masjid', 1, '{"v":1,"alg":"AES-256-GCM + RSA-OAEP-256","iv":"IBJXv1J+v4+8Id1F","wrappedKey":"gWnKGn/jUQnR8vajxGRB1cNlhHu32WpNzeo/OPt0PDA4pqFmhOBWNODSWSI28QYCXX6n2SzAU1Ir0qqXP6AG837pDUhG+VYaBQdYyPlCTaM8oXHnaMOzSiJ8dR4PC+baJKE4iD5Ls5WIAqD/Vn7tzkXRVyULiRpzUhdjiorc9VZ5/z63hgjsrtKMC2bhGaMw+NU3MXq5kubsZKO360eG9DL6BUZ9dYoN+U9sYZseqrW4gnk81/l52ubmo0HT3kEGCgoSFdt5fGbddeYc1pRUNDUyRCu0UdPlPbFwz+V4klhlp8leim068K9iYNAcPSQ6jKP/dXS+BhEBpLjO92x06g==","ciphertext":"WdZnKZzGhmtUGOJvHhJxumZzrspDlRhH9top/EvohCy1BX7sPI9FNRqqr5PwUQJ1ugJxHq2lBBVIzLn5oNmuCzs3cQ=="}', 'verified', NULL, '2026-11-20 15:45:00'),
(4, 'AF-20261122-0004', 3, 2, 1000000.00, 'Transfer Bank Muamalat', 0, NULL, 'verified', NULL, '2026-11-22 09:10:00'),
(5, 'AF-20261125-0005', 4, 2, 500000.00, 'Transfer Bank BSI', 1, NULL, 'rejected', 'Nominal pada bukti transfer tidak terbaca dan tidak sesuai dengan jumlah yang diajukan.', '2026-11-25 16:00:00'),
(6, 'AF-20261201-0006', 5, 3, 1200000.00, 'QRIS Masjid', 1, NULL, 'verified', NULL, '2026-12-01 13:20:00'),
(7, 'AF-20261208-0007', 3, 1, 750000.00, 'Transfer Bank BSI', 0, NULL, 'pending', NULL, '2026-12-08 19:05:00');

INSERT INTO `payment_proofs` (`id`, `donation_id`, `file_path`, `original_mime`, `file_size`, `uploaded_at`, `verified_by`, `verified_at`) VALUES
(1, 1, 'demo_proof_01.svg', 'image/svg+xml', 1420, '2026-10-20 10:15:00', 1, '2026-10-20 11:00:00'),
(2, 2, 'demo_proof_02.svg', 'image/svg+xml', 1420, '2026-11-18 11:30:00', 1, '2026-11-18 13:00:00'),
(3, 3, 'demo_proof_03.svg', 'image/svg+xml', 1420, '2026-11-20 15:45:00', 1, '2026-11-20 16:30:00'),
(4, 4, 'demo_proof_04.svg', 'image/svg+xml', 1420, '2026-11-22 09:10:00', 1, '2026-11-22 10:00:00'),
(5, 5, 'demo_proof_05.svg', 'image/svg+xml', 1420, '2026-11-25 16:00:00', 1, '2026-11-25 17:15:00'),
(6, 6, 'demo_proof_06.svg', 'image/svg+xml', 1420, '2026-12-01 13:20:00', 1, '2026-12-01 14:10:00'),
(7, 7, 'demo_proof_07.svg', 'image/svg+xml', 1420, '2026-12-08 19:05:00', NULL, NULL);

INSERT INTO `fund_distributions` (`id`, `program_id`, `activity_name`, `amount`, `description`, `recipient_info`, `proof_file`, `distributed_at`, `created_by`, `created_at`) VALUES
(1, 4, 'Pembelian 20 Roll Karpet Sholat Ruang Utama', 9800000.00, 'Pengadaan dan pemasangan 20 roll karpet sholat tebal grade A untuk shaf utama lantai 1 Masjid Al-Amanah.', 'Vendor Karpet Berkah Sentosa & Pengurus DKM', NULL, '2026-10-25', 1, '2026-10-25 14:00:00'),
(2, 2, 'Penyaluran Santunan Yatim & Paket Sembako Bulan November', 750000.00, 'Penyaluran uang saku pendidikan dan paket sembako kepada 15 anak yatim binaan lingkungan masjid.', '15 Anak Yatim Binaan RW 04 Kelurahan Sukamaju', NULL, '2026-11-26', 1, '2026-11-26 10:30:00'),
(3, 1, 'Pembelian Material Keramik & Kran Tempat Wudhu Tahap I', 1250000.00, 'Pembelian keramik anti-slip dan 12 kran air kuningan untuk rehabilitasi tempat wudhu jamaah pria dan wanita.', 'Toko Bangunan Amanah Jaya (Nota #TB-8821)', NULL, '2026-12-03', 1, '2026-12-03 15:40:00');

INSERT INTO `privacy_requests` (`id`, `user_id`, `request_type`, `reason`, `status`, `admin_note`, `processed_by`, `processed_at`, `created_at`) VALUES
(1, 3, 'export', 'Mengunduh salinan riwayat data pribadi untuk arsip pribadi.', 'completed', 'Ekspor JSON otomatis diunduh oleh pemilik akun.', NULL, '2026-12-02 09:00:00', '2026-12-02 09:00:00'),
(2, 5, 'delete', 'Ingin menutup akun lama dan menganonimkan identitas pribadi namun tetap menjaga catatan infaq masjid.', 'pending', NULL, NULL, NULL, '2026-12-09 11:15:00');

INSERT INTO `audit_logs` (`id`, `user_id`, `action`, `target_table`, `target_id`, `description`, `ip_address`, `created_at`) VALUES
(1, 1, 'ADMIN_LOGIN', 'users', 1, 'Admin H. Ridwan Hakim berhasil masuk ke sistem.', '127.0.0.1', '2026-12-01 08:05:00'),
(2, 1, 'VERIFY_DONATION', 'donations', 6, 'Memverifikasi donasi referensi AF-20261201-0006 sebesar Rp 1.200.000.', '127.0.0.1', '2026-12-01 14:10:00'),
(3, 1, 'CREATE_DISTRIBUTION', 'fund_distributions', 3, 'Mencatat penyaluran dana: Pembelian Material Keramik & Kran Tempat Wudhu Tahap I sebesar Rp 1.250.000.', '127.0.0.1', '2026-12-03 15:40:00'),
(4, 1, 'REJECT_DONATION', 'donations', 5, 'Menolak donasi referensi AF-20261125-0005 karena bukti transfer tidak terbaca.', '127.0.0.1', '2026-11-25 17:15:00');
