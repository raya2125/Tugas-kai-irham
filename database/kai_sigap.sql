-- ============================================================================
-- Web Monitoring Pemeliharaan Perangkat Sistem Informasi
-- PT Kereta Api Indonesia (Persero) Divre III Palembang
-- Database Schema & Seed Data (MySQL / MariaDB for XAMPP & Railway)
-- ============================================================================

CREATE DATABASE IF NOT EXISTS `kai_sigap`
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

USE `kai_sigap`;

SET FOREIGN_KEY_CHECKS = 0;

DROP TABLE IF EXISTS `notifications`;
DROP TABLE IF EXISTS `maintenance_schedules`;
DROP TABLE IF EXISTS `ticket_message_attachments`;
DROP TABLE IF EXISTS `ticket_messages`;
DROP TABLE IF EXISTS `ticket_logs`;
DROP TABLE IF EXISTS `ticket_attachments`;
DROP TABLE IF EXISTS `ticket_technicians`;
DROP TABLE IF EXISTS `tickets`;
DROP TABLE IF EXISTS `devices`;
DROP TABLE IF EXISTS `guides`;
DROP TABLE IF EXISTS `announcements`;
DROP TABLE IF EXISTS `stations`;
DROP TABLE IF EXISTS `categories`;
DROP TABLE IF EXISTS `users`;

SET FOREIGN_KEY_CHECKS = 1;

-- ----------------------------------------------------------------------------
-- 1. Users (Pegawai, Teknisi TI, Admin TI Divre III Palembang)
-- ----------------------------------------------------------------------------
CREATE TABLE `users` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `nip` VARCHAR(30) DEFAULT NULL,
  `name` VARCHAR(100) NOT NULL,
  `email` VARCHAR(120) NOT NULL,
  `password_hash` VARCHAR(255) NOT NULL,
  `role` ENUM('pegawai', 'teknisi', 'admin') NOT NULL DEFAULT 'pegawai',
  `jabatan` VARCHAR(80) NOT NULL,
  `unit_kerja` VARCHAR(120) NOT NULL,
  `avatar_initial` CHAR(1) NOT NULL,
  `phone` VARCHAR(30) DEFAULT NULL,
  `is_active` TINYINT(1) NOT NULL DEFAULT 1,
  `remember_token` VARCHAR(100) DEFAULT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_users_email` (`email`),
  UNIQUE KEY `uq_users_nip` (`nip`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 2. Kategori Perangkat Sistem Informasi (Pemeliharaan TI)
-- ----------------------------------------------------------------------------
CREATE TABLE `categories` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `slug` VARCHAR(50) NOT NULL,
  `name` VARCHAR(80) NOT NULL,
  `short_desc` VARCHAR(160) NOT NULL,
  `full_desc` TEXT NOT NULL,
  `sla_text` VARCHAR(80) NOT NULL DEFAULT 'Maks. 1x24 Jam Kerja',
  `examples_json` TEXT NOT NULL,
  `icon_key` VARCHAR(40) NOT NULL,
  `accent_color` VARCHAR(20) NOT NULL DEFAULT '#1D63DC',
  `sort_order` INT NOT NULL DEFAULT 0,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_categories_slug` (`slug`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 3. Lokasi Stasiun & Unit Operasional PT KAI Divre III Palembang
-- ----------------------------------------------------------------------------
CREATE TABLE `stations` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `code` VARCHAR(15) NOT NULL,
  `name` VARCHAR(100) NOT NULL,
  `daop_divre` VARCHAR(80) NOT NULL,
  `is_active` TINYINT(1) NOT NULL DEFAULT 1,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_stations_code` (`code`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 3B. Inventaris & Monitoring Perangkat Sistem Informasi
-- ----------------------------------------------------------------------------
CREATE TABLE `devices` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `asset_code` VARCHAR(40) NOT NULL,
  `name` VARCHAR(140) NOT NULL,
  `category_id` INT UNSIGNED NOT NULL,
  `station_id` INT UNSIGNED NOT NULL,
  `brand_model` VARCHAR(120) NOT NULL,
  `serial_number` VARCHAR(80) DEFAULT NULL,
  `ip_address` VARCHAR(45) DEFAULT NULL,
  `condition_status` ENUM('normal', 'perlu_pemeliharaan', 'dalam_perbaikan', 'rusak') NOT NULL DEFAULT 'normal',
  `maintenance_interval_days` INT UNSIGNED NOT NULL DEFAULT 30,
  `last_maintained_at` DATE DEFAULT NULL,
  `next_maintenance_at` DATE DEFAULT NULL,
  `notes` TEXT DEFAULT NULL,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_devices_asset` (`asset_code`),
  KEY `idx_devices_station` (`station_id`),
  KEY `idx_devices_cat` (`category_id`),
  KEY `idx_devices_cond` (`condition_status`),
  CONSTRAINT `fk_devices_cat` FOREIGN KEY (`category_id`) REFERENCES `categories` (`id`),
  CONSTRAINT `fk_devices_station` FOREIGN KEY (`station_id`) REFERENCES `stations` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 4. Tiket Pemeliharaan & Monitoring Perangkat Sistem Informasi
-- ----------------------------------------------------------------------------
CREATE TABLE `tickets` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `ticket_number` VARCHAR(32) NOT NULL,
  `user_id` INT UNSIGNED NOT NULL,
  `technician_id` INT UNSIGNED DEFAULT NULL,
  `station_id` INT UNSIGNED NOT NULL,
  `category_id` INT UNSIGNED NOT NULL,
  `device_id` INT UNSIGNED DEFAULT NULL,
  `title` VARCHAR(200) NOT NULL,
  `description` TEXT NOT NULL,
  `priority` ENUM('rendah', 'sedang', 'tinggi') NOT NULL DEFAULT 'sedang',
  `status` ENUM('menunggu', 'diproses', 'selesai') NOT NULL DEFAULT 'menunggu',
  `resolution_note` TEXT DEFAULT NULL,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  `resolved_at` DATETIME DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_tickets_number` (`ticket_number`),
  KEY `idx_tickets_user` (`user_id`),
  KEY `idx_tickets_tech` (`technician_id`),
  KEY `idx_tickets_device` (`device_id`),
  KEY `idx_tickets_status` (`status`),
  KEY `idx_tickets_priority` (`priority`),
  KEY `idx_tickets_created` (`created_at`),
  CONSTRAINT `fk_tickets_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_tickets_tech` FOREIGN KEY (`technician_id`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `fk_tickets_station` FOREIGN KEY (`station_id`) REFERENCES `stations` (`id`),
  CONSTRAINT `fk_tickets_category` FOREIGN KEY (`category_id`) REFERENCES `categories` (`id`),
  CONSTRAINT `fk_tickets_device` FOREIGN KEY (`device_id`) REFERENCES `devices` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 4B. Jadwal & Log Pemeliharaan Berkala (Preventif / Korektif / Inspeksi)
-- ----------------------------------------------------------------------------
CREATE TABLE `maintenance_schedules` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `schedule_code` VARCHAR(32) NOT NULL,
  `device_id` INT UNSIGNED NOT NULL,
  `technician_id` INT UNSIGNED DEFAULT NULL,
  `maintenance_type` ENUM('preventif', 'korektif', 'inspeksi') NOT NULL DEFAULT 'preventif',
  `scheduled_date` DATE NOT NULL,
  `completed_date` DATETIME DEFAULT NULL,
  `status` ENUM('terjadwal', 'berjalan', 'selesai', 'terlambat') NOT NULL DEFAULT 'terjadwal',
  `checklist_notes` TEXT DEFAULT NULL,
  `result_condition` ENUM('normal', 'perlu_pemeliharaan', 'rusak') DEFAULT NULL,
  `created_by` INT UNSIGNED NOT NULL,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_sched_code` (`schedule_code`),
  KEY `idx_sched_device` (`device_id`),
  KEY `idx_sched_status` (`status`),
  KEY `idx_sched_date` (`scheduled_date`),
  CONSTRAINT `fk_sched_device` FOREIGN KEY (`device_id`) REFERENCES `devices` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_sched_tech` FOREIGN KEY (`technician_id`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `fk_sched_creator` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 5. Teknisi Pendamping (Import Tiket Pemeliharaan)
-- ----------------------------------------------------------------------------
CREATE TABLE `ticket_technicians` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `ticket_id` INT UNSIGNED NOT NULL,
  `technician_id` INT UNSIGNED NOT NULL,
  `assignment_role` ENUM('utama', 'pendamping') NOT NULL DEFAULT 'pendamping',
  `added_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_ticket_tech` (`ticket_id`, `technician_id`),
  CONSTRAINT `fk_tt_ticket` FOREIGN KEY (`ticket_id`) REFERENCES `tickets` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_tt_tech` FOREIGN KEY (`technician_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 6. Lampiran Bukti Pemeliharaan / Kondisi Perangkat
-- ----------------------------------------------------------------------------
CREATE TABLE `ticket_attachments` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `ticket_id` INT UNSIGNED NOT NULL,
  `original_name` VARCHAR(255) NOT NULL,
  `stored_name` VARCHAR(255) NOT NULL,
  `mime_type` VARCHAR(100) NOT NULL,
  `file_size` INT UNSIGNED NOT NULL DEFAULT 0,
  `uploaded_by` INT UNSIGNED NOT NULL,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_ta_ticket` (`ticket_id`),
  CONSTRAINT `fk_ta_ticket` FOREIGN KEY (`ticket_id`) REFERENCES `tickets` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_ta_user` FOREIGN KEY (`uploaded_by`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 7. Percakapan Koordinasi Pemeliharaan
-- ----------------------------------------------------------------------------
CREATE TABLE `ticket_messages` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `ticket_id` INT UNSIGNED NOT NULL,
  `sender_id` INT UNSIGNED NOT NULL,
  `message` TEXT NOT NULL,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_tm_ticket` (`ticket_id`),
  CONSTRAINT `fk_tm_ticket` FOREIGN KEY (`ticket_id`) REFERENCES `tickets` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_tm_sender` FOREIGN KEY (`sender_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 8. Lampiran Pesan Percakapan
-- ----------------------------------------------------------------------------
CREATE TABLE `ticket_message_attachments` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `message_id` INT UNSIGNED NOT NULL,
  `original_name` VARCHAR(255) NOT NULL,
  `stored_name` VARCHAR(255) NOT NULL,
  `mime_type` VARCHAR(100) NOT NULL,
  `file_size` INT UNSIGNED NOT NULL DEFAULT 0,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_tma_msg` (`message_id`),
  CONSTRAINT `fk_tma_message` FOREIGN KEY (`message_id`) REFERENCES `ticket_messages` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 9. Log Riwayat Pemeliharaan Perangkat
-- ----------------------------------------------------------------------------
CREATE TABLE `ticket_logs` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `ticket_id` INT UNSIGNED NOT NULL,
  `actor_id` INT UNSIGNED NOT NULL,
  `action_type` VARCHAR(50) NOT NULL,
  `description` VARCHAR(255) NOT NULL,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_tl_ticket` (`ticket_id`),
  CONSTRAINT `fk_tl_ticket` FOREIGN KEY (`ticket_id`) REFERENCES `tickets` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_tl_actor` FOREIGN KEY (`actor_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 10. SOP & Panduan Pemeliharaan Perangkat Sistem Informasi
-- ----------------------------------------------------------------------------
CREATE TABLE `guides` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `badge_label` VARCHAR(40) NOT NULL,
  `category_slug` VARCHAR(50) NOT NULL,
  `title` VARCHAR(160) NOT NULL,
  `summary` VARCHAR(255) NOT NULL,
  `steps_json` TEXT NOT NULL,
  `sort_order` INT NOT NULL DEFAULT 0,
  `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 11. Pengumuman & Jadwal Pemeliharaan TI Divre III Palembang
-- ----------------------------------------------------------------------------
CREATE TABLE `announcements` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `type` ENUM('Pemeliharaan', 'Informasi', 'Layanan') NOT NULL DEFAULT 'Informasi',
  `title` VARCHAR(180) NOT NULL,
  `content` TEXT NOT NULL,
  `announcement_date` DATE NOT NULL,
  `is_latest` TINYINT(1) NOT NULL DEFAULT 0,
  `created_by` INT UNSIGNED NOT NULL,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_ann_date` (`announcement_date`),
  CONSTRAINT `fk_ann_user` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 12. Notifikasi Monitoring
-- ----------------------------------------------------------------------------
CREATE TABLE `notifications` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `user_id` INT UNSIGNED NOT NULL,
  `title` VARCHAR(150) NOT NULL,
  `message` VARCHAR(255) NOT NULL,
  `link_url` VARCHAR(255) NOT NULL,
  `is_read` TINYINT(1) NOT NULL DEFAULT 0,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_notif_user` (`user_id`, `is_read`),
  CONSTRAINT `fk_notif_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================================
-- SEED DATA - PT KAI DIVRE III PALEMBANG
-- Akun Login:
--   pegawai@kai.id  -> pegawai123
--   teknisi@kai.id  -> teknisi123
--   admin@kai.id    -> admin123
-- ============================================================================

INSERT INTO `users` (`id`, `nip`, `name`, `email`, `password_hash`, `role`, `jabatan`, `unit_kerja`, `avatar_initial`, `phone`) VALUES
(1, '199403122020011001', 'Pegawai Divre III', 'pegawai@kai.id', 'sha256:kai_sigap_pegawai:dcb5b81bc69b014831615bb81aa209f5f7676c3ced29c698ddc594a5f87245fc', 'pegawai', 'Pegawai', 'Stasiun Kertapati - PT KAI Divre III Palembang', 'P', '0812-7100-1001'),
(2, '199108212018021002', 'Teknisi TI Divre III', 'teknisi@kai.id', 'sha256:kai_sigap_teknisi:38f0c8425e69e1379ae5a9753cebcbbe2a3a316062aa966f054c6a095a2ca301', 'teknisi', 'Teknisi TI', 'Unit Sistem Informasi PT KAI Divre III Palembang', 'T', '0812-7100-2001'),
(3, '198805102015011003', 'Admin TI Divre III', 'admin@kai.id', 'sha256:kai_sigap_admin:7d8d6c4ac87dfa5a89b1779d9fa9dc02f8228482c71c868ad1e2fba06f701e61', 'admin', 'Admin TI', 'Subunit Pemeliharaan Perangkat SI - Divre III Palembang', 'A', '0812-7100-3001'),
(4, '199611042022011004', 'Rizky Pratama', 'pegawai2@kai.id', 'sha256:kai_sigap_pegawai2:722dc2d72a069b1eb417645dd275e652608dab40583768bc93d8d9af79ed2687', 'pegawai', 'Pegawai', 'Stasiun Lahat - PT KAI Divre III Palembang', 'R', '0812-7100-1002'),
(5, '199207192019031005', 'Andi Wijaya', 'teknisi2@kai.id', 'sha256:kai_sigap_teknisi2:15689befb2167efbbbbe98dd098b9661b686cfb9f784bff8c9313c3563451242', 'teknisi', 'Teknisi TI', 'Tim Pemeliharaan TI Lintas Barat Divre III', 'A', '0812-7100-2002');

INSERT INTO `categories` (`id`, `slug`, `name`, `short_desc`, `full_desc`, `sla_text`, `examples_json`, `icon_key`, `accent_color`, `sort_order`) VALUES
(1, 'server-storage', 'Server & Storage', 'Server aplikasi, rak data, dan penyimpanan.', 'Monitoring dan pemeliharaan preventif maupun korektif pada server lokal, media penyimpanan, pendingin ruang server, dan perangkat rak data Divre III Palembang.', 'Respons <= 1 Jam | Selesai <= 6 Jam', '["Pengecekan suhu dan kipas pendingin rak server","Pemeliharaan berkala kapasitas penyimpanan (RAID/NAS)","Inspeksi indikator kesehatan hardware server aplikasi","Pemulihan layanan server lokal stasiun operasional"]', 'shield-check', '#1D63DC', 1),
(2, 'perangkat-komputer', 'PC & Workstation', 'Komputer loket, PC operasional, dan monitor.', 'Pemeliharaan perangkat komputer kerja, PC loket pelayanan penumpang, komputer PPKA, monitor, serta pembersihan komponen perangkat keras secara berkala.', 'Respons <= 2 Jam | Selesai <= 1x24 Jam', '["Pemeliharaan berkala PC loket dan pembersihan debu CPU","Penggantian monitor berkedip atau adaptor daya PC","Pengecekan performa RAM/SSD workstation operasional","Perbaikan keyboard, mouse, dan periferal meja kerja"]', 'monitor', '#2563EB', 2),
(3, 'jaringan-lan', 'Jaringan & Switch', 'Router, switch, LAN, Wi-Fi, dan fiber optik.', 'Monitoring konektivitas jaringan intranet KAI, pemeliharaan switch distribusi, router stasiun, access point Wi-Fi, serta jalur kabel LAN/fiber optik.', 'Respons <= 1 Jam | Selesai <= 4 Jam', '["Inspeksi port switch dan kabel patch cord ruang PPKA","Pemeliharaan perangkat access point Wi-Fi kantor Divre III","Penanganan putus koneksi intranet antar stasiun lintas","Perapihan kabel jaringan dan labelisasi panel distribusi"]', 'network', '#16A34A', 3),
(4, 'printer-scanner', 'Printer & Boarding', 'Printer tiket, thermal, dan barcode scanner.', 'Pemeliharaan perangkat pencetak boarding pass, printer thermal loket, mesin cetak administrasi, serta kalibrasi barcode scanner gerbang boarding stasiun.', 'Respons <= 2 Jam | Selesai <= 8 Jam', '["Pembersihan printhead printer thermal loket Kertapati","Kalibrasi barcode scanner e-boarding peron penumpang","Penanganan paper jam dan penggantian komponen roller","Pengecekan driver dan koneksi printer jaringan kantor"]', 'printer', '#EA580C', 4),
(5, 'cctv-display', 'CCTV & PIDS', 'Kamera pengawas peron dan layar jadwal KA.', 'Pemeliharaan kamera CCTV area stasiun, NVR/DVR perekam keamanan, serta layar Passenger Information Display System (PIDS) jadwal keberangkatan kereta.', 'Respons <= 2 Jam | Selesai <= 12 Jam', '["Perbaikan kamera CCTV peron yang kehilangan sinyal","Pembersihan lensa dan pengecekan konektor daya CCTV","Pemeliharaan layar PIDS jadwal kereta di ruang tunggu","Pengecekan kapasitas harddisk perekaman NVR stasiun"]', 'app', '#9333EA', 5),
(6, 'ups-kelistrikan', 'UPS & Daya TI', 'Backup daya UPS, baterai rak, dan panel TI.', 'Monitoring kondisi baterai UPS ruang server dan perangkat loket agar sistem informasi tetap beroperasi stabil saat terjadi fluktuasi listrik.', 'Respons <= 1 Jam | Selesai <= 8 Jam', '["Pengujian beban dan tegangan baterai UPS ruang server","Penggantian aki/baterai UPS loket yang melemah","Inspeksi alarm indikator overload pada unit UPS","Pengecekan kestabilan suplai daya perangkat TI kritis"]', 'clock', '#DC2626', 6),
(7, 'perangkat-lunak', 'Sistem & Aplikasi', 'Pembaruan OS, antivirus, dan aplikasi kerja.', 'Pemeliharaan perangkat lunak sistem informasi operasional, pembaruan patch keamanan sistem operasi, update antivirus korporat, dan optimasi aplikasi.', 'Respons <= 2 Jam | Selesai <= 1x24 Jam', '["Pembaruan patch keamanan OS pada PC loket & kantor","Pemeliharaan dan update definisi antivirus perusahaan","Pengecekan integrasi aplikasi sistem informasi operasional","Backup konfigurasi sistem dan pembersihan berkas log"]', 'plus-circle', '#0D9488', 7);

INSERT INTO `stations` (`id`, `code`, `name`, `daop_divre`) VALUES
(1, 'KPT', 'Stasiun Kertapati', 'PT KAI Divre III Palembang'),
(2, 'PLB', 'Kantor Divre III Palembang', 'PT KAI Divre III Palembang'),
(3, 'PBM', 'Stasiun Prabumulih', 'PT KAI Divre III Palembang'),
(4, 'LT', 'Stasiun Lahat', 'PT KAI Divre III Palembang'),
(5, 'ME', 'Stasiun Muara Enim', 'PT KAI Divre III Palembang'),
(6, 'LLG', 'Stasiun Lubuklinggau', 'PT KAI Divre III Palembang'),
(7, 'TI', 'Stasiun Tebing Tinggi', 'PT KAI Divre III Palembang'),
(8, 'KRM', 'Stasiun Kramasan', 'PT KAI Divre III Palembang'),
(9, 'PAY', 'Stasiun Payakabung', 'PT KAI Divre III Palembang'),
(10, 'GNM', 'Stasiun Gunung Megang', 'PT KAI Divre III Palembang'),
(11, 'PGK', 'Stasiun Pengandonan', 'PT KAI Divre III Palembang'),
(12, 'MSL', 'Stasiun Muara Saling', 'PT KAI Divre III Palembang');

INSERT INTO `tickets` (`id`, `ticket_number`, `user_id`, `technician_id`, `station_id`, `category_id`, `title`, `description`, `priority`, `status`, `resolution_note`, `created_at`, `updated_at`, `resolved_at`) VALUES
(1, 'MNT-2026-000018', 1, 2, 1, 4, 'Pemeliharaan printer thermal loket 2 Kertapati', 'Hasil cetak boarding pass pada printer thermal loket 2 Stasiun Kertapati mulai pudar dan perlu pembersihan printhead serta pengecekan roller.', 'sedang', 'menunggu', NULL, '2026-09-21 16:20:00', '2026-09-21 16:20:00', NULL),
(2, 'MNT-2026-000017', 1, 2, 3, 3, 'Pengecekan switch jaringan ruang PPKA Prabumulih', 'Indikator port uplink pada switch distribusi ruang PPKA berkedip tidak stabil sehingga akses sistem informasi operasional sempat melambat.', 'tinggi', 'menunggu', NULL, '2026-09-14 21:45:00', '2026-09-14 21:45:00', NULL),
(3, 'MNT-2026-000016', 1, 2, 1, 5, 'Perbaikan kamera CCTV peron jalur 2 Kertapati', 'Kamera CCTV pengawas area peron jalur 2 tidak mengirimkan tayangan ke monitor ruang keamanan dan NVR menunjukkan status offline.', 'tinggi', 'menunggu', NULL, '2026-08-28 16:54:00', '2026-08-28 16:54:00', NULL),
(4, 'MNT-2026-000015', 1, 2, 2, 6, 'Penggantian baterai UPS rak server Divre III', 'Unit UPS 3000VA di ruang server Kantor Divre III Palembang memunculkan indikator Replace Battery saat pengujian backup daya rutin.', 'tinggi', 'menunggu', NULL, '2026-08-26 16:02:00', '2026-08-26 16:02:00', NULL),
(5, 'MNT-2026-000014', 1, 2, 1, 4, 'Kalibrasi barcode scanner boarding gate Kertapati', 'Pemeliharaan dan kalibrasi ulang 2 unit barcode scanner pada gerbang boarding Stasiun Kertapati agar pembacaan QR tiket lebih responsif.', 'sedang', 'diproses', NULL, '2026-08-13 22:45:00', '2026-08-14 09:15:00', NULL),
(6, 'MNT-2026-000013', 1, 2, 1, 7, 'Pembaruan patch keamanan & antivirus PC loket', 'Pemeliharaan perangkat lunak berkala berupa pembaruan patch keamanan sistem operasi dan update antivirus pada 4 unit PC loket Stasiun Kertapati.', 'sedang', 'selesai', 'Seluruh 4 unit PC loket Stasiun Kertapati telah diperbarui patch keamanan OS, definisi antivirus aktif, dan hasil uji aplikasi operasional normal.', '2026-08-13 10:15:00', '2026-08-13 15:42:00', '2026-08-13 15:42:00'),
(7, 'MNT-2026-000012', 1, 2, 2, 1, 'Inspeksi suhu dan pembersihan server ruang data', 'Jadwal pemeliharaan preventif bulanan untuk pengecekan suhu ruang server, kipas pendingin rak, dan kapasitas penyimpanan NAS Divre III.', 'sedang', 'menunggu', NULL, '2026-08-11 11:20:00', '2026-08-11 11:20:00', NULL),
(8, 'MNT-2026-000011', 1, 2, 1, 5, 'Kalibrasi layar PIDS jadwal keberangkatan KA', 'Penyesuaian tampilan dan pemeliharaan konektor HDMI layar Passenger Information Display System (PIDS) ruang tunggu penumpang Kertapati.', 'rendah', 'diproses', NULL, '2026-08-09 14:05:00', '2026-08-10 08:30:00', NULL),
(9, '583104729', 4, 5, 4, 2, 'Monitor komputer PPKA Stasiun Lahat berkedip', 'Layar monitor workstation utama di ruang PPKA Stasiun Lahat sering berkedip dan membutuhkan pengecekan kabel display serta catu daya.', 'tinggi', 'menunggu', NULL, '2026-09-20 09:30:00', '2026-09-20 09:30:00', NULL),
(10, 'MNT-2026-000019', 4, 5, 5, 3, 'Perapihan kabel LAN & patch panel Muara Enim', 'Permintaan pemeliharaan kabel jaringan dan penggantian konektor RJ45 ruang administrasi Stasiun Muara Enim.', 'sedang', 'menunggu', NULL, '2026-09-19 13:15:00', '2026-09-19 13:15:00', NULL);

INSERT INTO `ticket_messages` (`id`, `ticket_id`, `sender_id`, `message`, `created_at`) VALUES
(1, 1, 1, 'Halo Tim TI, mohon penjadwalan pembersihan printhead printer thermal loket 2 Kertapati sebelum keberangkatan KA malam.', '2026-09-21 09:20:00'),
(2, 5, 1, 'Scanner boarding gate 2 agak lambat membaca tiket dari layar ponsel penumpang.', '2026-08-13 22:50:00'),
(3, 5, 2, 'Baik, teknisi sedang melakukan pembersihan lensa optik dan kalibrasi sensitivitas sensor scanner di lokasi.', '2026-08-14 09:15:00'),
(4, 6, 1, 'Keempat PC loket sudah siap dilakukan maintenance patch keamanan setelah pergantian shift.', '2026-08-13 10:20:00'),
(5, 6, 2, 'Pemeliharaan selesai dilaksanakan. Semua perangkat sudah diverifikasi aman dan siap operasional.', '2026-08-13 15:42:00');

INSERT INTO `ticket_logs` (`id`, `ticket_id`, `actor_id`, `action_type`, `description`, `created_at`) VALUES
(1, 1, 1, 'created', 'Tiket pemeliharaan dibuat oleh Pegawai Divre III dan diteruskan ke Teknisi TI Divre III.', '2026-09-21 16:20:00'),
(2, 2, 1, 'created', 'Tiket pemeliharaan jaringan dibuat oleh Pegawai Divre III.', '2026-09-14 21:45:00'),
(3, 3, 1, 'created', 'Tiket perbaikan CCTV dibuat oleh Pegawai Divre III.', '2026-08-28 16:54:00'),
(4, 4, 1, 'created', 'Tiket penggantian baterai UPS dibuat oleh Pegawai Divre III.', '2026-08-26 16:02:00'),
(5, 5, 1, 'created', 'Tiket kalibrasi barcode scanner dibuat oleh Pegawai Divre III.', '2026-08-13 22:45:00'),
(6, 5, 2, 'status_changed', 'Status tiket diubah dari Menunggu menjadi Diproses oleh Teknisi TI Divre III.', '2026-08-14 09:15:00'),
(7, 6, 1, 'created', 'Tiket pemeliharaan perangkat lunak dibuat oleh Pegawai Divre III.', '2026-08-13 10:15:00'),
(8, 6, 2, 'status_changed', 'Status tiket diubah menjadi Diproses oleh Teknisi TI Divre III.', '2026-08-13 11:00:00'),
(9, 6, 2, 'completed', 'Pemeliharaan perangkat selesai diverifikasi oleh Teknisi TI Divre III.', '2026-08-13 15:42:00'),
(10, 7, 1, 'created', 'Jadwal inspeksi ruang server dibuat oleh Pegawai Divre III.', '2026-08-11 11:20:00'),
(11, 8, 1, 'created', 'Tiket kalibrasi PIDS dibuat oleh Pegawai Divre III.', '2026-08-09 14:05:00'),
(12, 8, 2, 'status_changed', 'Status tiket diubah menjadi Diproses oleh Teknisi TI Divre III.', '2026-08-10 08:30:00'),
(13, 9, 4, 'created', 'Tiket pemeliharaan monitor dibuat oleh Rizky Pratama dan ditugaskan ke Andi Wijaya.', '2026-09-20 09:30:00'),
(14, 10, 4, 'created', 'Tiket perapihan jaringan dibuat oleh Rizky Pratama dan ditugaskan ke Andi Wijaya.', '2026-09-19 13:15:00');

INSERT INTO `guides` (`id`, `badge_label`, `category_slug`, `title`, `summary`, `steps_json`, `sort_order`) VALUES
(1, 'PC & WORKSTATION', 'perangkat-komputer', 'Pengecekan awal PC operasional tidak menyala', 'Langkah pemeriksaan mandiri sebelum melaporkan kendala komputer loket atau kantor.', '["Pastikan kabel daya CPU dan monitor terpasang kencang pada unit UPS atau stopkontak dinding.","Periksa indikator daya pada unit UPS untuk memastikan listrik mengalir normal.","Tekan tombol power selama 5 detik untuk membuang sisa muatan daya, lalu nyalakan ulang.","Jika indikator tetap mati atau terdengar bunyi alarm UPS, segera buat tiket pemeliharaan."]', 1),
(2, 'JARINGAN', 'jaringan-lan', 'Inspeksi konektivitas LAN & Wi-Fi stasiun', 'Verifikasi indikator lampu port jaringan sebelum mengajukan tiket pemeliharaan.', '["Periksa kekencangan kabel patch cord RJ45 pada port komputer dan panel dinding.","Amati lampu indikator hijau/kuning pada port LAN dan perangkat switch terdekat.","Untuk Wi-Fi kantor, lakukan disconnect lalu sambungkan kembali ke SSID resmi PT KAI.","Jika jaringan intranet tetap terputus pada beberapa perangkat, buat tiket kategori Jaringan & Switch."]', 2),
(3, 'PRINTER & BOARDING', 'printer-scanner', 'Pemeliharaan ringan printer thermal loket', 'Penanganan awal jika hasil cetak boarding pass pudar atau kertas tersangkut.', '["Matikan daya printer sebelum membuka penutup kompartemen kertas thermal.","Pastikan posisi gulungan kertas thermal tidak terbalik dan tidak ada serpihan kertas di roller.","Bersihkan area sensor kertas secara lembut dengan kain kering bebas serat.","Nyalakan kembali printer dan lakukan uji cetak satu halaman (Self-Test)."]', 3),
(4, 'UPS & DAYA', 'ups-kelistrikan', 'Pemeriksaan alarm dan indikator baterai UPS', 'Langkah pengamanan perangkat sistem informasi saat UPS berbunyi terus-menerus.', '["Catat warna lampu indikator pada panel depan UPS (hijau normal, kuning baterai, merah overload/fault).","Pastikan tidak ada perangkat berdaya tinggi (seperti pemanas/printer laser besar) yang dicolok ke UPS PC.","Segera simpan pekerjaan pada sistem informasi operasional bila alarm baterai melemah aktif.","Laporkan kode model UPS dan lokasi stasiun melalui tiket kategori UPS & Daya TI."]', 4),
(5, 'CCTV & PIDS', 'cctv-display', 'Cek awal kamera CCTV atau layar PIDS blank', 'Pemeriksaan dasar suplai daya dan konektor tampilan ruang tunggu/peron.', '["Pastikan adaptor daya perangkat NVR, kamera, atau display PIDS menyala normal.","Periksa kabel HDMI/VGA pada layar PIDS apakah terpasang kencang dan sumber input sesuai.","Catat nomor kanal (channel) kamera CCTV yang tidak tampil pada monitor pos keamanan.","Buat tiket pemeliharaan CCTV & PIDS agar teknisi dapat melakukan pengecekan fisik."]', 5),
(6, 'SERVER', 'server-storage', 'Monitoring suhu & indikator ruang server', 'Prosedur inspeksi harian kondisi fisik perangkat server dan pendingin ruangan.', '["Pastikan suhu ruang server berada pada rentang aman (18°C - 24°C) dan AC beroperasi normal.","Amati lampu LED status pada panel depan server dan storage (pastikan tidak ada LED amber/merah).","Hindari meletakkan barang yang menghalangi sirkulasi udara di depan atau belakang rak server.","Laporkan segera apabila terdengar bunyi kipas tidak normal atau suhu ruangan meningkat."]', 6),
(7, 'APLIKASI', 'perangkat-lunak', 'Pemeliharaan rutin performa sistem & aplikasi', 'Langkah menjaga kelancaran aplikasi sistem informasi pada komputer operasional.', '["Tutup tab browser atau aplikasi yang tidak digunakan agar penggunaan memori tetap ringan.","Pastikan pembaruan antivirus korporat berjalan rutin sesuai jadwal di Pengumuman TI.","Lakukan restart komputer secara berkala setelah pergantian shift operasional.","Jika muncul pesan galat berulang, simpan tangkapan layar dan kirim melalui tiket Sistem & Aplikasi."]', 7),
(8, 'PRINTER & BOARDING', 'printer-scanner', 'Penanganan barcode scanner tidak membaca tiket', 'Pengecekan kabel USB dan kebersihan kaca pemindai pada gerbang boarding.', '["Bersihkan permukaan kaca sensor scanner menggunakan kain mikrofiber kering.","Cabut dan pasang kembali konektor USB scanner pada port komputer boarding.","Uji pemindaian menggunakan sampel kode QR/barcode dengan jarak 10-15 cm.","Jika sinar pemindai tidak muncul, segera buat tiket pemeliharaan Printer & Boarding."]', 8);

INSERT INTO `announcements` (`id`, `type`, `title`, `content`, `announcement_date`, `is_latest`, `created_by`) VALUES
(1, 'Pemeliharaan', 'Pemeliharaan Berkala Server & Jaringan Divre III', 'Unit Sistem Informasi PT KAI Divre III Palembang akan melaksanakan pemeliharaan preventif server inti dan switch distribusi pada pukul 22.00 - 23.30 WIB guna menjaga keandalan perangkat sistem informasi lintas Kertapati - Lubuklinggau.', '2026-09-14', 1, 3),
(2, 'Informasi', 'Pembaruan Patch Keamanan Perangkat Operasional', 'Seluruh unit stasiun di lingkungan PT KAI Divre III Palembang diimbau memastikan komputer loket dan administrasi tetap aktif saat jadwal sinkronisasi patch keamanan dan antivirus korporat.', '2026-09-12', 0, 3),
(3, 'Layanan', 'Optimalisasi Monitoring Pemeliharaan Perangkat TI', 'Sistem Monitoring Pemeliharaan Perangkat Sistem Informasi Divre III Palembang kini mendukung pelacakan progres pemeliharaan real-time, kolaborasi teknisi lapangan, serta ekspor berita acara PDF dan Excel.', '2026-09-10', 0, 3);

INSERT INTO `notifications` (`user_id`, `title`, `message`, `link_url`, `is_read`, `created_at`) VALUES
(1, 'Jadwal Pemeliharaan Berkala', 'Terdapat jadwal pemeliharaan server & jaringan PT KAI Divre III Palembang.', 'pages/pengumuman.php', 0, '2026-09-21 16:25:00'),
(1, 'Tiket #MNT-2026-000014 Diproses', 'Teknisi TI Divre III sedang memproses kalibrasi barcode scanner Kertapati.', 'pages/tiket_detail.php?id=5', 1, '2026-08-14 09:15:00'),
(2, 'Tiket Baru #MNT-2026-000018', 'Pegawai Divre III melaporkan kebutuhan pemeliharaan printer thermal loket 2 Kertapati.', 'pages/tiket_detail.php?id=1', 0, '2026-09-21 16:20:00'),
(3, 'Monitoring Pemeliharaan TI', 'Terdapat 7 tiket pemeliharaan berstatus Menunggu di wilayah PT KAI Divre III Palembang.', 'pages/semua_tiket.php?status=menunggu', 0, '2026-09-21 16:20:00');

-- ----------------------------------------------------------------------------
-- Seed Inventaris Perangkat Sistem Informasi PT KAI Divre III Palembang (12 unit)
-- ----------------------------------------------------------------------------
INSERT INTO `devices` (`id`, `asset_code`, `name`, `category_id`, `station_id`, `brand_model`, `serial_number`, `ip_address`, `condition_status`, `maintenance_interval_days`, `last_maintained_at`, `next_maintenance_at`, `notes`) VALUES
(1, 'INV-D3-SRV-001', 'Server Aplikasi Operasional Divre III', 1, 2, 'Dell PowerEdge R740', 'DPE740-KAI-001', '10.30.1.10', 'normal', 30, '2026-11-15', '2026-12-15', 'Server utama sistem informasi operasional ruang data Kantor Divre III Palembang.'),
(2, 'INV-D3-SRV-002', 'NAS Backup & Arsip Data TI', 1, 2, 'Synology RackStation RS2423+', 'SYN2423-KAI-002', '10.30.1.15', 'perlu_pemeliharaan', 30, '2026-11-01', '2026-12-01', 'Perlu pengecekan suhu ruang rak dan verifikasi kesehatan disk RAID.'),
(3, 'INV-D3-PC-001', 'PC Loket Pelayanan 1 Kertapati', 2, 1, 'HP ProDesk 400 G7', 'HPPD400-KPT-01', '10.30.10.21', 'normal', 60, '2026-10-25', '2026-12-24', 'Beroperasi normal untuk layanan penjualan tiket penumpang.'),
(4, 'INV-D3-PC-002', 'Workstation PPKA Stasiun Lahat', 2, 4, 'Lenovo ThinkCentre M70s', 'LNV70S-LT-02', '10.30.40.12', 'perlu_pemeliharaan', 60, '2026-09-20', '2026-11-19', 'Monitor berkedip berkala; dijadwalkan inspeksi kabel display dan PSU.'),
(5, 'INV-D3-SW-001', 'Switch Distribusi Core Kertapati', 3, 1, 'Cisco Catalyst 2960X-48TS', 'CSC2960-KPT-01', '10.30.10.1', 'normal', 30, '2026-11-20', '2026-12-20', 'Koneksi uplink fiber optik ke Kantor Divre III stabil.'),
(6, 'INV-D3-SW-002', 'Switch Jaringan Ruang PPKA Prabumulih', 3, 3, 'MikroTik CRS328-24P-4S+', 'MKT328-PBM-02', '10.30.30.1', 'dalam_perbaikan', 30, '2026-10-18', '2026-11-17', 'Port uplink sedang dicek oleh Teknisi TI Divre III.'),
(7, 'INV-D3-PRT-001', 'Printer Thermal Loket 2 Kertapati', 4, 1, 'Epson TM-T82X', 'EPS82X-KPT-02', NULL, 'perlu_pemeliharaan', 30, '2026-11-02', '2026-12-02', 'Hasil cetak mulai pudar, perlu pembersihan printhead.'),
(8, 'INV-D3-PRT-002', 'Barcode Scanner Boarding Gate 2', 4, 1, 'Honeywell Solaris 7980g', 'HNW7980-KPT-02', NULL, 'dalam_perbaikan', 45, '2026-10-10', '2026-11-24', 'Sedang dalam kalibrasi optik sensor pembacaan QR boarding.'),
(9, 'INV-D3-CCTV-001', 'Kamera CCTV Peron Jalur 2 Kertapati', 5, 1, 'Hikvision DS-2CD2143G2-I', 'HKV2143-KPT-09', '10.30.10.109', 'rusak', 60, '2026-09-10', '2026-11-09', 'Sinyal kamera hilang di NVR; modul PoE sedang dievaluasi penggantian.'),
(10, 'INV-D3-PIDS-001', 'Layar PIDS Jadwal KA Ruang Tunggu', 5, 1, 'Samsung Signage QM55R', 'SMG55R-KPT-01', '10.30.10.150', 'normal', 60, '2026-11-12', '2026-01-11', 'Tampilan jadwal keberangkatan KA Divre III berjalan normal.'),
(11, 'INV-D3-UPS-001', 'UPS Rak Server Utama Divre III', 6, 2, 'APC Smart-UPS 3000VA RM', 'APC3000-PLB-01', '10.30.1.50', 'perlu_pemeliharaan', 90, '2026-08-26', '2026-11-24', 'Indikator Replace Battery menyala; menunggu penggantian modul baterai.'),
(12, 'INV-D3-PC-003', 'PC Administrasi Stasiun Lubuklinggau', 7, 6, 'HP ProDesk 400 G7', 'HPPD400-LLG-03', '10.30.60.23', 'normal', 60, '2026-11-28', '2027-01-27', 'OS & patch antivirus korporat sudah terbarui versi terbaru.');

-- ----------------------------------------------------------------------------
-- Seed Jadwal Pemeliharaan Berkala (8 jadwal)
-- ----------------------------------------------------------------------------
INSERT INTO `maintenance_schedules` (`id`, `schedule_code`, `device_id`, `technician_id`, `maintenance_type`, `scheduled_date`, `completed_date`, `status`, `checklist_notes`, `result_condition`, `created_by`) VALUES
(1, 'JDW-2026-001', 1, 2, 'preventif', '2026-12-15', NULL, 'terjadwal', 'Pembersihan filter debu rak, cek suhu CPU/RAM, verifikasi backup harian server.', NULL, 3),
(2, 'JDW-2026-002', 2, 2, 'inspeksi', '2026-12-01', NULL, 'terlambat', 'Pemeriksaan kapasitas storage NAS dan verifikasi status SMART seluruh harddisk.', NULL, 3),
(3, 'JDW-2026-003', 6, 2, 'korektif', '2026-12-06', NULL, 'berjalan', 'Pengecekan modul SFP fiber optik dan penggantian kabel patch cord port uplink.', NULL, 3),
(4, 'JDW-2026-004', 8, 2, 'korektif', '2026-12-06', NULL, 'berjalan', 'Pembersihan kaca optik dan kalibrasi sensitivitas sensor barcode scanner boarding.', NULL, 3),
(5, 'JDW-2026-005', 7, 2, 'preventif', '2026-12-08', NULL, 'terjadwal', 'Pembersihan thermal printhead, cek roller pengumpan kertas, dan uji cetak boarding pass.', NULL, 3),
(6, 'JDW-2026-006', 11, 2, 'korektif', '2026-12-09', NULL, 'terjadwal', 'Penggantian baterai UPS 3000VA ruang server dan uji coba backup daya selama 15 menit.', NULL, 3),
(7, 'JDW-2026-007', 5, 2, 'preventif', '2026-11-20', '2026-11-20 14:30:00', 'selesai', 'Pembersihan debu switch, cek log interface, dan backup konfigurasi Cisco Catalyst.', 'normal', 3),
(8, 'JDW-2026-008', 12, 5, 'preventif', '2026-11-28', '2026-11-28 11:15:00', 'selesai', 'Pembaruan patch keamanan OS Windows, update definisi antivirus, dan pembersihan storage.', 'normal', 3);
