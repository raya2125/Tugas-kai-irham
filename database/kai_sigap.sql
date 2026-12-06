-- ============================================================================
-- KAI SIGAP - Sistem Informasi Gangguan dan Penanganan TI
-- Database Schema & Seed Data (MySQL / MariaDB for XAMPP)
-- ============================================================================

CREATE DATABASE IF NOT EXISTS `kai_sigap`
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

USE `kai_sigap`;

SET FOREIGN_KEY_CHECKS = 0;

DROP TABLE IF EXISTS `notifications`;
DROP TABLE IF EXISTS `ticket_message_attachments`;
DROP TABLE IF EXISTS `ticket_messages`;
DROP TABLE IF EXISTS `ticket_logs`;
DROP TABLE IF EXISTS `ticket_attachments`;
DROP TABLE IF EXISTS `ticket_technicians`;
DROP TABLE IF EXISTS `tickets`;
DROP TABLE IF EXISTS `guides`;
DROP TABLE IF EXISTS `announcements`;
DROP TABLE IF EXISTS `stations`;
DROP TABLE IF EXISTS `categories`;
DROP TABLE IF EXISTS `users`;

SET FOREIGN_KEY_CHECKS = 1;

-- ----------------------------------------------------------------------------
-- 1. Users (Pegawai, Teknisi, Admin)
-- ----------------------------------------------------------------------------
CREATE TABLE `users` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `nip` VARCHAR(30) DEFAULT NULL,
  `name` VARCHAR(100) NOT NULL,
  `email` VARCHAR(120) NOT NULL,
  `password_hash` VARCHAR(255) NOT NULL,
  `role` ENUM('pegawai', 'teknisi', 'admin') NOT NULL DEFAULT 'pegawai',
  `jabatan` VARCHAR(80) NOT NULL,
  `unit_kerja` VARCHAR(100) NOT NULL,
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
-- 2. IT Service Categories (Layanan IT)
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
-- 3. Stations (Stasiun / Lokasi Operasional)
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
-- 4. Tickets
-- ----------------------------------------------------------------------------
CREATE TABLE `tickets` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `ticket_number` VARCHAR(32) NOT NULL,
  `user_id` INT UNSIGNED NOT NULL,
  `technician_id` INT UNSIGNED DEFAULT NULL,
  `station_id` INT UNSIGNED NOT NULL,
  `category_id` INT UNSIGNED NOT NULL,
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
  KEY `idx_tickets_status` (`status`),
  KEY `idx_tickets_priority` (`priority`),
  KEY `idx_tickets_created` (`created_at`),
  CONSTRAINT `fk_tickets_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_tickets_tech` FOREIGN KEY (`technician_id`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `fk_tickets_station` FOREIGN KEY (`station_id`) REFERENCES `stations` (`id`),
  CONSTRAINT `fk_tickets_category` FOREIGN KEY (`category_id`) REFERENCES `categories` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 5. Ticket Collaborator Technicians (Import Tiket)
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
-- 6. Ticket Attachments (Lampiran Pendukung)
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
-- 7. Ticket Messages (Percakapan Tiket)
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
-- 8. Ticket Message Attachments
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
-- 9. Ticket Status / Handling Logs (Riwayat Penanganan)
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
-- 10. Troubleshooting Guides (Panduan & Solusi)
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
-- 11. Announcements (Pengumuman)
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
-- 12. Notifications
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
-- SEED DATA
-- Default passwords:
--   pegawai@kai.id  -> pegawai123
--   teknisi@kai.id  -> teknisi123
--   admin@kai.id    -> admin123
--   pegawai2@kai.id -> pegawai123
--   teknisi2@kai.id -> teknisi123
-- ============================================================================

INSERT INTO `users` (`id`, `nip`, `name`, `email`, `password_hash`, `role`, `jabatan`, `unit_kerja`, `avatar_initial`, `phone`) VALUES
(1, '199403122020011001', 'Pegawai SIGAP', 'pegawai@kai.id', 'sha256:kai_sigap_pegawai:dcb5b81bc69b014831615bb81aa209f5f7676c3ced29c698ddc594a5f87245fc', 'pegawai', 'Pegawai', 'Divre III Palembang - Stasiun Kertapati', 'P', '0812-7100-1001'),
(2, '199108212018021002', 'Teknisi SIGAP', 'teknisi@kai.id', 'sha256:kai_sigap_teknisi:38f0c8425e69e1379ae5a9753cebcbbe2a3a316062aa966f054c6a095a2ca301', 'teknisi', 'Teknisi', 'Tim IT SIGAP Divre III', 'T', '0812-7100-2001'),
(3, '198805102015011003', 'Admin SIGAP', 'admin@kai.id', 'sha256:kai_sigap_admin:7d8d6c4ac87dfa5a89b1779d9fa9dc02f8228482c71c868ad1e2fba06f701e61', 'admin', 'Admin', 'Unit Sistem Informasi & TI', 'A', '0812-7100-3001'),
(4, '199611042022011004', 'Rizky Pratama', 'pegawai2@kai.id', 'sha256:kai_sigap_pegawai2:722dc2d72a069b1eb417645dd275e652608dab40583768bc93d8d9af79ed2687', 'pegawai', 'Pegawai', 'Divre III Palembang - Stasiun Lahat', 'R', '0812-7100-1002'),
(5, '199207192019031005', 'Andi Wijaya', 'teknisi2@kai.id', 'sha256:kai_sigap_teknisi2:15689befb2167efbbbbe98dd098b9661b686cfb9f784bff8c9313c3563451242', 'teknisi', 'Teknisi', 'Tim IT Lapangan Wilayah Barat', 'A', '0812-7100-2002');

INSERT INTO `categories` (`id`, `slug`, `name`, `short_desc`, `full_desc`, `sla_text`, `examples_json`, `icon_key`, `accent_color`, `sort_order`) VALUES
(1, 'perangkat-keras', 'Perangkat Keras', 'Komputer, monitor, dan aksesoris.', 'Penanganan komputer, laptop, monitor, keyboard, mouse, scanner, dan perangkat TI kantor lainnya.', 'Respons <= 2 Jam | Selesai <= 1x24 Jam', '["PC atau laptop tidak menyala / mati mendadak","Monitor berkedip, blank, atau kabel tampilan rusak","Keyboard, mouse, barcode scanner boarding bermasalah","Perangkat CCTV stasiun atau UPS mengalami gangguan"]', 'monitor', '#2563EB', 1),
(2, 'perangkat-lunak', 'Perangkat Lunak', 'Aplikasi, sistem operasi, dan error.', 'Bantuan terkait aplikasi kerja, sistem operasi, instalasi, pembaruan, dan kendala perangkat lunak.', 'Respons <= 2 Jam | Selesai <= 1x24 Jam', '["Aplikasi operasional KAI error atau force close","Pembaruan sistem operasi & patch keamanan kantor","Instalasi perangkat lunak kerja resmi perusahaan","Kendala unggah lampiran atau ekspor dokumen"]', 'app', '#9333EA', 2),
(3, 'jaringan', 'Jaringan', 'Internet, LAN, Wi-Fi, dan VPN.', 'Penanganan koneksi LAN, Wi-Fi, internet, VPN, dan gangguan akses jaringan.', 'Respons <= 1 Jam | Selesai <= 4 Jam', '["Koneksi LAN ruang loket atau operasional terputus","Wi-Fi kantor tidak muncul atau gagal autentikasi","Akses VPN dinas gagal tersambung dari luar kantor","Kecepatan jaringan intranet stasiun sangat lambat"]', 'network', '#16A34A', 3),
(4, 'printer', 'Printer', 'Printer, scanner, dan hasil cetak.', 'Bantuan untuk printer, scanner, koneksi perangkat, dan masalah hasil cetak.', 'Respons <= 2 Jam | Selesai <= 8 Jam', '["Printer loket tidak merespons perintah cetak","Kertas macet (paper jam) atau hasil cetak bergaris","Printer jaringan tidak ditemukan di komputer pegawai","Scanner dokumen operasional gagal membaca berkas"]', 'printer', '#EA580C', 4),
(5, 'email', 'Email', 'Akses, kirim, dan terima email.', 'Bantuan akun email dinas, pengiriman dan penerimaan email, konfigurasi klien email, serta sinkronisasi mailbox.', 'Respons <= 2 Jam | Selesai <= 8 Jam', '["Tidak bisa mengirim atau menerima email dinas","Konfigurasi akun email di Microsoft Outlook / webmail","Kuota kotak masuk penuh atau kendala lampiran besar","Sinkronisasi email terhenti di perangkat kerja"]', 'mail', '#DC2626', 5),
(6, 'akun-pengguna', 'Akun Pengguna', 'Login, password, dan akses akun.', 'Login, password, reset kata sandi, aktivasi akun pegawai baru, dan penyesuaian hak akses sistem internal.', 'Respons <= 1 Jam | Selesai <= 4 Jam', '["Lupa kata sandi akun kerja atau akun terkunci","Permintaan aktivasi akun untuk pegawai mutasi/baru","Penyesuaian hak akses modul aplikasi operasional","Kendala otentikasi dua faktor / token login"]', 'user', '#0D9488', 6),
(7, 'lainnya', 'Lainnya', 'Kendala TI lainnya.', 'Bantuan perangkat pendukung rapat, display jadwal keberangkatan, perangkat multimedia, dan kendala TI umum lainnya.', 'Respons <= 4 Jam | Selesai <= 2x24 Jam', '["Proyektor atau perangkat audio ruang rapat bermasalah","Display informasi penumpang di ruang tunggu gangguan","Permintaan pendampingan teknis acara/rapat dinas","Kendala TI lain di luar kategori standar"]', 'plus-circle', '#475569', 7);

INSERT INTO `stations` (`id`, `code`, `name`, `daop_divre`) VALUES
(1, 'KPT', 'Kertapati', 'Divre III Palembang'),
(2, 'PLB', 'Palembang (Kantor Divre III)', 'Divre III Palembang'),
(3, 'PBM', 'Prabumulih', 'Divre III Palembang'),
(4, 'LT', 'Lahat', 'Divre III Palembang'),
(5, 'ME', 'Muara Enim', 'Divre III Palembang'),
(6, 'LLG', 'Lubuklinggau', 'Divre III Palembang'),
(7, 'TI', 'Tebing Tinggi', 'Divre III Palembang'),
(8, 'BTA', 'Baturaja', 'Divre IV Tanjungkarang'),
(9, 'TNK', 'Tanjungkarang', 'Divre IV Tanjungkarang'),
(10, 'GMR', 'Gambir', 'Daop 1 Jakarta'),
(11, 'BD', 'Bandung (Kantor Pusat)', 'Daop 2 Bandung'),
(12, 'YK', 'Yogyakarta', 'Daop 6 Yogyakarta');

INSERT INTO `tickets` (`id`, `ticket_number`, `user_id`, `technician_id`, `station_id`, `category_id`, `title`, `description`, `priority`, `status`, `resolution_note`, `created_at`, `updated_at`, `resolved_at`) VALUES
(1, '252135165', 1, 2, 1, 4, 'printer', 'Printer loket Stasiun Kertapati tidak merespons saat mencetak struk tiket dan lampu indikator error berkedip.', 'sedang', 'menunggu', NULL, '2026-09-21 16:20:00', '2026-09-21 16:20:00', NULL),
(2, '595792547', 1, 2, 1, 3, '.', 'Koneksi jaringan intranet di ruang pelayanan penumpang sering terputus secara tiba-tiba.', 'tinggi', 'menunggu', NULL, '2026-09-14 21:45:00', '2026-09-14 21:45:00', NULL),
(3, 'SIGAP-2026-000016', 1, 2, 1, 1, 'cctv rusak', 'Kamera CCTV area peron jalur 2 tidak tampil di layar pemantauan ruang keamanan stasiun.', 'tinggi', 'menunggu', NULL, '2026-08-28 16:54:00', '2026-08-28 16:54:00', NULL),
(4, 'SIGAP-2026-000015', 1, 2, 1, 3, 'wifi mati', 'Jaringan Wi-Fi operasional ruang administrasi mati total sehingga perangkat tidak dapat terhubung ke sistem.', 'tinggi', 'menunggu', NULL, '2026-08-26 16:02:00', '2026-08-26 16:02:00', NULL),
(5, 'SIGAP-2026-000014', 1, 2, 1, 4, 'Tes end to end sigap', 'Pengujian alur pelaporan gangguan printer jaringan dan pengecekan respons antrean teknisi.', 'sedang', 'diproses', NULL, '2026-08-13 22:45:00', '2026-08-14 09:15:00', NULL),
(6, 'SIGAP-2026-000013', 1, 2, 1, 2, 'test foto', 'Pengujian unggah bukti lampiran foto pada laporan kendala perangkat lunak sistem operasional.', 'sedang', 'selesai', 'Telah dilakukan penyesuaian modul upload gambar dan verifikasi hak akses folder penyimpanan. Fitur berjalan normal.', '2026-08-13 10:15:00', '2026-08-13 15:42:00', '2026-08-13 15:42:00'),
(7, 'SIGAP-2026-000012', 1, 2, 2, 5, 'Email dinas gagal mengirim lampiran PDF', 'Saat mengirim laporan harian berlampiran PDF ke email pusat, pesan tertahan di kotak keluar.', 'sedang', 'menunggu', NULL, '2026-08-11 11:20:00', '2026-08-11 11:20:00', NULL),
(8, 'SIGAP-2026-000011', 1, 2, 3, 6, 'Permintaan reset password akun pegawai', 'Akun portal internal terkunci setelah pergantian perangkat komputer di ruang administrasi Prabumulih.', 'rendah', 'diproses', NULL, '2026-08-09 14:05:00', '2026-08-10 08:30:00', NULL),
(9, '583104729', 4, 5, 4, 1, 'Monitor pos PPKA berkedip dan mati', 'Monitor utama komputer PPKA Stasiun Lahat berkedip lalu kehilangan sinyal tampilan.', 'tinggi', 'menunggu', NULL, '2026-09-20 09:30:00', '2026-09-20 09:30:00', NULL),
(10, 'SIGAP-2026-000017', 4, 5, 2, 7, 'Proyektor ruang rapat tidak terdeteksi', 'Proyektor ruang rapat lantai 2 Kantor Divre III tidak mendeteksi sinyal HDMI dari laptop presentasi.', 'sedang', 'menunggu', NULL, '2026-09-19 13:15:00', '2026-09-19 13:15:00', NULL);

INSERT INTO `ticket_messages` (`id`, `ticket_id`, `sender_id`, `message`, `created_at`) VALUES
(1, 1, 1, 'halo', '2026-09-21 09:20:00'),
(2, 5, 1, 'Mohon bantuannya untuk pengecekan driver printer pada PC loket 2.', '2026-08-13 22:50:00'),
(3, 5, 2, 'Baik, laporan sedang kami proses dan teknisi menuju lokasi untuk pengecekan spooler serta koneksi USB.', '2026-08-14 09:15:00'),
(4, 6, 1, 'Lampiran foto kendala sudah dikirimkan melalui form laporan.', '2026-08-13 10:20:00'),
(5, 6, 2, 'Terima kasih, kendala sudah diperbaiki dan terkonfirmasi normal kembali.', '2026-08-13 15:42:00');

INSERT INTO `ticket_logs` (`id`, `ticket_id`, `actor_id`, `action_type`, `description`, `created_at`) VALUES
(1, 1, 1, 'created', 'Tiket laporan dibuat oleh Pegawai SIGAP dan diteruskan ke Teknisi SIGAP.', '2026-09-21 16:20:00'),
(2, 2, 1, 'created', 'Tiket laporan dibuat oleh Pegawai SIGAP.', '2026-09-14 21:45:00'),
(3, 3, 1, 'created', 'Tiket laporan dibuat oleh Pegawai SIGAP.', '2026-08-28 16:54:00'),
(4, 4, 1, 'created', 'Tiket laporan dibuat oleh Pegawai SIGAP.', '2026-08-26 16:02:00'),
(5, 5, 1, 'created', 'Tiket laporan dibuat oleh Pegawai SIGAP.', '2026-08-13 22:45:00'),
(6, 5, 2, 'status_changed', 'Status tiket diubah dari Menunggu menjadi Diproses oleh Teknisi SIGAP.', '2026-08-14 09:15:00'),
(7, 6, 1, 'created', 'Tiket laporan dibuat oleh Pegawai SIGAP.', '2026-08-13 10:15:00'),
(8, 6, 2, 'status_changed', 'Status tiket diubah menjadi Diproses oleh Teknisi SIGAP.', '2026-08-13 11:00:00'),
(9, 6, 2, 'completed', 'Tiket diselesaikan oleh Teknisi SIGAP.', '2026-08-13 15:42:00'),
(10, 7, 1, 'created', 'Tiket laporan dibuat oleh Pegawai SIGAP.', '2026-08-11 11:20:00'),
(11, 8, 1, 'created', 'Tiket laporan dibuat oleh Pegawai SIGAP.', '2026-08-09 14:05:00'),
(12, 8, 2, 'status_changed', 'Status tiket diubah menjadi Diproses oleh Teknisi SIGAP.', '2026-08-10 08:30:00'),
(13, 9, 4, 'created', 'Tiket laporan dibuat oleh Rizky Pratama dan ditugaskan ke Andi Wijaya.', '2026-09-20 09:30:00'),
(14, 10, 4, 'created', 'Tiket laporan dibuat oleh Rizky Pratama dan ditugaskan ke Andi Wijaya.', '2026-09-19 13:15:00');

INSERT INTO `guides` (`id`, `badge_label`, `category_slug`, `title`, `summary`, `steps_json`, `sort_order`) VALUES
(1, 'PERANGKAT', 'perangkat-keras', 'Komputer tidak menyala', 'Langkah sederhana yang dapat dilakukan ketika komputer atau laptop tidak menyala.', '["Pastikan kabel daya PC atau adaptor laptop terpasang kuat ke stopkontak dan port perangkat.","Periksa apakah saklar daya pada terminal listrik (stopkontak/UPS) dalam posisi ON dan lampu indikator menyala.","Tekan tombol power selama 5 detik untuk mereset daya sisa, lalu tekan kembali sekali secara normal.","Jika lampu indikator tidak menyala sama sekali atau tercium bau hangus, segera cabut kabel listrik dan buat tiket ke Tim IT SIGAP."]', 1),
(2, 'JARINGAN', 'jaringan', 'Tidak bisa terhubung Wi-Fi', 'Periksa koneksi Wi-Fi sebelum melaporkan gangguan jaringan.', '["Pastikan fitur Wi-Fi pada komputer atau laptop dalam keadaan aktif dan mode pesawat (Airplane Mode) nonaktif.","Putuskan sambungan (Forget/Disconnect) lalu sambungkan ulang ke SSID resmi kantor KAI.","Periksa apakah perangkat lain di ruangan yang sama juga mengalami gangguan serupa.","Jika koneksi LAN maupun Wi-Fi tetap gagal memperoleh IP, laporkan melalui menu Buat Tiket kategori Jaringan."]', 2),
(3, 'PRINTER', 'printer', 'Printer tidak mencetak atau offline', 'Pastikan kabel daya, status antrean cetak, dan koneksi kabel printer terhubung baik.', '["Cek apakah lampu indikator daya printer menyala dan tidak ada lampu merah peringatan kertas habis/macet.","Buka Control Panel > Devices and Printers, pastikan printer tidak berstatus Offline atau Pause Printing.","Cabut dan pasang kembali kabel USB printer atau restart printer selama 15 detik.","Bersihkan dokumen tertahan di Print Queue lalu coba cetak halaman uji (Test Page)."]', 3),
(4, 'EMAIL', 'email', 'Email dinas tidak bisa kirim atau terima', 'Periksa koneksi jaringan, kapasitas kotak masuk, dan ukuran lampiran sebelum melapor.', '["Pastikan koneksi internet/intranet kantor aktif dengan membuka halaman web internal.","Periksa kapasitas penyimpanan mailbox Anda; hapus pesan besar di folder Trash/Sent jika hampir penuh.","Pastikan ukuran total lampiran file tidak melebihi batas maksimal 20 MB per email.","Muat ulang sesi webmail atau restart aplikasi Microsoft Outlook Anda."]', 4),
(5, 'AKUN', 'akun-pengguna', 'Lupa password atau akun terkunci', 'Langkah pemeriksaan awal sebelum mengajukan reset kata sandi akun kerja.', '["Pastikan tombol Caps Lock tidak aktif dan tata letak keyboard sudah sesuai saat mengetik kata sandi.","Tunggu 15 menit jika akun terkunci sementara akibat kesalahan kata sandi berulang.","Siapkan NIP dan unit kerja Anda untuk verifikasi identitas oleh Tim IT.","Buat tiket pada kategori Akun Pengguna jika tetap tidak dapat masuk."]', 5),
(6, 'APLIKASI', 'perangkat-lunak', 'Aplikasi internal error atau lambat', 'Lakukan penyegaran sesi aplikasi dan cek pengumuman pemeliharaan sistem.', '["Periksa halaman Pengumuman di SIGAP untuk memastikan tidak sedang berlangsung pemeliharaan sistem.","Tutup seluruh jendela browser/aplikasi yang bermasalah, bersihkan cache, lalu buka ulang.","Catat kode error atau ambil tangkapan layar (screenshot) pesan kesalahan yang muncul.","Jika kendala berlanjut pada lebih dari satu perangkat, segera kirim tiket disertai lampiran screenshot."]', 6),
(7, 'JARINGAN', 'jaringan', 'Koneksi LAN terputus atau lambat', 'Periksa kondisi kabel LAN, lampu indikator port RJ45, dan switch meja kerja.', '["Periksa apakah kabel LAN (RJ45) terpasang klik dengan sempurna pada CPU maupun stopkontak dinding.","Amati lampu indikator di port LAN komputer; pastikan lampu hijau/kuning berkedip.","Coba pindahkan ke port cadangan terdekat atau restart komputer sekali.","Laporkan nomor port dan lokasi stasiun melalui tiket Jaringan jika lampu indikator tetap mati."]', 7),
(8, 'PERANGKAT', 'perangkat-keras', 'Monitor blank atau tidak tampil', 'Cek sumber input monitor, kabel HDMI/VGA, dan kelistrikan layar.', '["Pastikan lampu indikator daya pada monitor menyala dan tombol power monitor aktif.","Periksa kekencangan kabel HDMI, DisplayPort, atau VGA di belakang monitor dan CPU.","Tekan tombol Input/Source pada monitor untuk memastikan sumber sinyal sesuai.","Jika CPU menyala tetapi layar tetap gelap (No Signal), segera buat tiket kategori Perangkat Keras."]', 8);

INSERT INTO `announcements` (`id`, `type`, `title`, `content`, `announcement_date`, `is_latest`, `created_by`) VALUES
(1, 'Pemeliharaan', 'Pemeliharaan Jaringan Kantor', 'Informasi pemeliharaan jaringan akan diumumkan oleh Tim IT SIGAP melalui SIGAP. Pekerjaan peremajaan switch inti dijadwalkan pukul 22.00 - 23.30 WIB guna menjaga keandalan koneksi intranet antar stasiun.', '2026-09-14', 1, 3),
(2, 'Informasi', 'Pembaruan Aplikasi', 'Pastikan aplikasi kerja menggunakan versi terbaru untuk mendapatkan perbaikan dan keamanan terkini. Pembaruan otomatis berjalan saat perangkat dinyalakan ulang pada jaringan kantor.', '2026-09-12', 0, 3),
(3, 'Layanan', 'Peningkatan Layanan IT SIGAP', 'Tim IT SIGAP memperluas dukungan penanganan insiden terpadu untuk seluruh stasiun operasional Divre dan Daop dengan pelacakan status waktu nyata serta fitur komunikasi langsung pada setiap tiket.', '2026-09-10', 0, 3);

INSERT INTO `notifications` (`user_id`, `title`, `message`, `link_url`, `is_read`, `created_at`) VALUES
(1, 'Pemeliharaan Jaringan Kantor', 'Terdapat pengumuman pemeliharaan jaringan terbaru dari Tim IT SIGAP.', 'pages/pengumuman.php', 0, '2026-09-21 16:25:00'),
(1, 'Tiket #SIGAP-2026-000014 Diproses', 'Teknisi SIGAP sedang menangani tiket Tes end to end sigap.', 'pages/tiket_detail.php?id=5', 1, '2026-08-14 09:15:00'),
(2, 'Tiket Baru #252135165', 'Pegawai SIGAP melaporkan kendala printer di Stasiun Kertapati.', 'pages/tiket_detail.php?id=1', 0, '2026-09-21 16:20:00'),
(3, 'Laporan Baru Masuk', 'Terdapat 7 tiket dengan status Menunggu penanganan di sistem.', 'pages/semua_tiket.php?status=menunggu', 0, '2026-09-21 16:20:00');
