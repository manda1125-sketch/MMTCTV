-- CoPlan MMTCTV Database Schema & Seed Data
-- Target: MySQL / MariaDB (XAMPP phpMyAdmin)

CREATE DATABASE IF NOT EXISTS `coplan_mmtctv`
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

USE `coplan_mmtctv`;

SET FOREIGN_KEY_CHECKS = 0;
DROP TABLE IF EXISTS `usage_events`;
DROP TABLE IF EXISTS `sop_chunks`;
DROP TABLE IF EXISTS `sop_documents`;
DROP TABLE IF EXISTS `dashboard_accounts`;
DROP TABLE IF EXISTS `users`;
SET FOREIGN_KEY_CHECKS = 1;

-- 1. Users (Whitelist Anggota UKM MMTC TV)
CREATE TABLE `users` (
  `telegram_user_id` BIGINT NOT NULL,
  `display_name` VARCHAR(120) NOT NULL,
  `role` ENUM('Admin', 'Manager', 'Staf PR', 'Crew') NOT NULL DEFAULT 'Crew',
  `is_active` TINYINT(1) NOT NULL DEFAULT 1,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `deactivated_at` DATETIME NULL DEFAULT NULL,
  PRIMARY KEY (`telegram_user_id`),
  INDEX `idx_users_role_active` (`role`, `is_active`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 2. Dashboard Accounts (Login Web Admin F10)
CREATE TABLE `dashboard_accounts` (
  `account_id` INT NOT NULL AUTO_INCREMENT,
  `telegram_user_id` BIGINT NOT NULL,
  `password_hash` VARCHAR(255) NOT NULL,
  `auth_method` ENUM('telegram_id_password') NOT NULL DEFAULT 'telegram_id_password',
  `last_login_at` DATETIME NULL DEFAULT NULL,
  `is_active` TINYINT(1) NOT NULL DEFAULT 1,
  PRIMARY KEY (`account_id`),
  UNIQUE KEY `uq_dashboard_telegram_id` (`telegram_user_id`),
  CONSTRAINT `fk_dashboard_user`
    FOREIGN KEY (`telegram_user_id`) REFERENCES `users` (`telegram_user_id`)
    ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 3. SOP Documents (PDF SOP PR & Panduan Editing)
CREATE TABLE `sop_documents` (
  `doc_id` INT NOT NULL AUTO_INCREMENT,
  `title` VARCHAR(255) NOT NULL,
  `version_label` VARCHAR(32) NOT NULL,
  `page_count` INT NOT NULL DEFAULT 0,
  `chunk_count` INT NOT NULL DEFAULT 0,
  `is_text_based` TINYINT(1) NOT NULL DEFAULT 1,
  `uploaded_by` BIGINT NOT NULL,
  `uploaded_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `is_active` TINYINT(1) NOT NULL DEFAULT 0,
  `file_ref` VARCHAR(255) NOT NULL,
  PRIMARY KEY (`doc_id`),
  INDEX `idx_sop_active` (`is_active`),
  CONSTRAINT `fk_sop_uploaded_by`
    FOREIGN KEY (`uploaded_by`) REFERENCES `users` (`telegram_user_id`)
    ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 4. SOP Chunks (Hasil Indeks Dokumen untuk F5)
CREATE TABLE `sop_chunks` (
  `chunk_id` INT NOT NULL AUTO_INCREMENT,
  `doc_id` INT NOT NULL,
  `page_no` INT NOT NULL,
  `section_title` VARCHAR(255) NOT NULL,
  `text_content` TEXT NOT NULL,
  PRIMARY KEY (`chunk_id`),
  INDEX `idx_chunks_doc` (`doc_id`),
  CONSTRAINT `fk_chunks_doc`
    FOREIGN KEY (`doc_id`) REFERENCES `sop_documents` (`doc_id`)
    ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 5. Usage Events (Metrik Agregat tanpa isi percakapan - FR10.4)
CREATE TABLE `usage_events` (
  `event_id` INT NOT NULL AUTO_INCREMENT,
  `telegram_user_id` BIGINT NOT NULL,
  `feature` ENUM('idea', 'script', 'modify', 'sop', 'plan') NOT NULL,
  `status` ENUM('ok', 'refused', 'ambiguous', 'error') NOT NULL DEFAULT 'ok',
  `latency_ms` INT NOT NULL DEFAULT 0,
  `rating` ENUM('up', 'down') NULL DEFAULT NULL,
  `sop_answer_found` TINYINT(1) NULL DEFAULT NULL,
  `gap_topic` VARCHAR(150) NULL DEFAULT NULL,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`event_id`),
  INDEX `idx_events_feature_status` (`feature`, `status`),
  INDEX `idx_events_created_at` (`created_at`),
  CONSTRAINT `fk_events_user`
    FOREIGN KEY (`telegram_user_id`) REFERENCES `users` (`telegram_user_id`)
    ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================================
-- SEED DATA
-- ============================================================================

INSERT INTO `users` (`telegram_user_id`, `display_name`, `role`, `is_active`, `created_at`, `deactivated_at`) VALUES
(510928374, 'Manda Putri', 'Admin', 1, DATE_SUB(NOW(), INTERVAL 30 DAY), NULL),
(849201923, 'Raka Pratama', 'Staf PR', 1, DATE_SUB(NOW(), INTERVAL 28 DAY), NULL),
(638192045, 'Dimas Wijaya', 'Manager', 1, DATE_SUB(NOW(), INTERVAL 27 DAY), NULL),
(712049811, 'Sinta Maharani', 'Crew', 1, DATE_SUB(NOW(), INTERVAL 25 DAY), NULL),
(409182736, 'Bagas Saputra', 'Crew', 0, DATE_SUB(NOW(), INTERVAL 24 DAY), DATE_SUB(NOW(), INTERVAL 3 DAY)),
(918273645, 'Nadia Kusuma', 'Staf PR', 1, DATE_SUB(NOW(), INTERVAL 20 DAY), NULL),
(334455667, 'Fajar Nugroho', 'Manager', 1, DATE_SUB(NOW(), INTERVAL 18 DAY), NULL),
(223344556, 'Aulia Rahman', 'Crew', 1, DATE_SUB(NOW(), INTERVAL 15 DAY), NULL),
(667788990, 'citra Lestari', 'Staf PR', 1, DATE_SUB(NOW(), INTERVAL 12 DAY), NULL),
(112233445, 'Kevin Sanjaya', 'Crew', 1, DATE_SUB(NOW(), INTERVAL 10 DAY), NULL);

-- Password default:
-- Manda Putri (Admin): admin123
-- Dimas Wijaya (Manager): manager123
INSERT INTO `dashboard_accounts` (`telegram_user_id`, `password_hash`, `auth_method`, `last_login_at`, `is_active`) VALUES
(510928374, '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'telegram_id_password', NOW(), 1),
(638192045, '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'telegram_id_password', DATE_SUB(NOW(), INTERVAL 2 DAY), 1);

-- Active SOP Document
INSERT INTO `sop_documents` (`doc_id`, `title`, `version_label`, `page_count`, `chunk_count`, `is_text_based`, `uploaded_by`, `uploaded_at`, `is_active`, `file_ref`) VALUES
(1, 'SOP_PR_Editing_MMTCTV_v2.4.pdf', 'v2.4', 20, 48, 1, 510928374, DATE_SUB(NOW(), INTERVAL 1 DAY), 1, 'uploads/sop/SOP_PR_Editing_MMTCTV_v2.4.pdf');

INSERT INTO `sop_chunks` (`doc_id`, `page_no`, `section_title`, `text_content`) VALUES
(1, 3, 'Bab 1 · Standar Penamaan File Produksi', 'Format penamaan file video final wajib menggunakan pola YYYYMMDD_DIVISI_JUDUL_V1.mp4.'),
(1, 8, 'Bab 2 · Alur Approval Konten TikTok & Reels', 'Setiap draft script dan video wajib disetujui Manager Divisi PR maksimal H-1 sebelum jadwal tayang.'),
(1, 12, 'Bab 3 · Panduan Editing & Color Grading', 'Gunakan LUT resmi MMTC TV dan pastikan rasio aspek 9:16 (1080x1920) untuk seluruh konten vertikal.');

-- Usage Events (Aggregate operational metrics)
INSERT INTO `usage_events` (`telegram_user_id`, `feature`, `status`, `latency_ms`, `rating`, `sop_answer_found`, `gap_topic`, `created_at`) VALUES
(712049811, 'sop', 'ok', 4200, 'up', 1, NULL, DATE_SUB(NOW(), INTERVAL 6 DAY)),
(712049811, 'sop', 'ok', 5100, 'up', 1, NULL, DATE_SUB(NOW(), INTERVAL 5 DAY)),
(223344556, 'sop', 'ok', 6100, 'up', 1, NULL, DATE_SUB(NOW(), INTERVAL 5 DAY)),
(112233445, 'sop', 'ok', 5800, 'up', 1, NULL, DATE_SUB(NOW(), INTERVAL 4 DAY)),
(849201923, 'idea', 'ok', 8400, 'up', NULL, NULL, DATE_SUB(NOW(), INTERVAL 4 DAY)),
(918273645, 'idea', 'ok', 9100, 'up', NULL, NULL, DATE_SUB(NOW(), INTERVAL 3 DAY)),
(667788990, 'script', 'ok', 10200, 'up', NULL, NULL, DATE_SUB(NOW(), INTERVAL 3 DAY)),
(849201923, 'modify', 'ok', 7900, 'down', NULL, NULL, DATE_SUB(NOW(), INTERVAL 2 DAY)),
(918273645, 'plan', 'ok', 3100, 'up', NULL, NULL, DATE_SUB(NOW(), INTERVAL 2 DAY)),
(712049811, 'sop', 'refused', 3200, 'down', 0, 'Peminjaman Alat Luar Kampus', DATE_SUB(NOW(), INTERVAL 2 DAY)),
(223344556, 'sop', 'refused', 3400, NULL, 0, 'Peminjaman Alat Luar Kampus', DATE_SUB(NOW(), INTERVAL 1 DAY)),
(112233445, 'sop', 'refused', 2900, NULL, 0, 'Musik Bebas Royalti Reels', DATE_SUB(NOW(), INTERVAL 1 DAY)),
(712049811, 'sop', 'refused', 3100, NULL, 0, 'Musik Bebas Royalti Reels', DATE_SUB(NOW(), INTERVAL 1 DAY)),
(223344556, 'sop', 'ambiguous', 4800, NULL, 1, 'Format Subtitle Vertikal', NOW()),
(638192045, 'idea', 'ok', 7600, 'up', NULL, NULL, NOW()),
(334455667, 'script', 'ok', 8900, 'up', NULL, NULL, NOW());
