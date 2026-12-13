-- =============================================================================
-- FST Digital Repository - MySQL / MariaDB Schema & Seed Data
-- Proyek Akhir Mata Kuliah Pemrograman Berbasis Platform
-- =============================================================================

CREATE DATABASE IF NOT EXISTS `fst_repository`
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

USE `fst_repository`;

-- 1. Users table (Pengguna & Admin)
CREATE TABLE IF NOT EXISTS `users` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `full_name` VARCHAR(120) NOT NULL,
  `email` VARCHAR(150) NOT NULL,
  `nim_nidn` VARCHAR(40) DEFAULT NULL,
  `password_hash` VARCHAR(255) NOT NULL,
  `role` ENUM('admin', 'user') NOT NULL DEFAULT 'user',
  `is_active` TINYINT(1) NOT NULL DEFAULT 1,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_users_email` (`email`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 2. Study Programs table (Program Studi FST)
CREATE TABLE IF NOT EXISTS `study_programs` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `code` VARCHAR(20) NOT NULL,
  `name_id` VARCHAR(120) NOT NULL,
  `name_en` VARCHAR(120) NOT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_study_programs_code` (`code`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 3. Documents table (Dokumen Akademik)
CREATE TABLE IF NOT EXISTS `documents` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `user_id` INT UNSIGNED NOT NULL,
  `study_program_id` INT UNSIGNED NOT NULL,
  `title` VARCHAR(255) NOT NULL,
  `author` VARCHAR(200) NOT NULL,
  `publication_year` SMALLINT UNSIGNED NOT NULL,
  `category` ENUM('Jurnal', 'Skripsi', 'Penelitian', 'Artikel', 'Laporan') NOT NULL,
  `keywords` VARCHAR(255) NOT NULL,
  `abstract` TEXT NOT NULL,
  `file_name` VARCHAR(255) NOT NULL,
  `original_file_name` VARCHAR(255) NOT NULL,
  `file_size` INT UNSIGNED NOT NULL DEFAULT 0,
  `view_count` INT UNSIGNED NOT NULL DEFAULT 0,
  `download_count` INT UNSIGNED NOT NULL DEFAULT 0,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_documents_category` (`category`),
  KEY `idx_documents_year` (`publication_year`),
  KEY `idx_documents_prodi` (`study_program_id`),
  KEY `idx_documents_user` (`user_id`),
  CONSTRAINT `fk_documents_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_documents_prodi` FOREIGN KEY (`study_program_id`) REFERENCES `study_programs` (`id`) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 4. Bookmarks table (Dokumen Favorit)
CREATE TABLE IF NOT EXISTS `bookmarks` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `user_id` INT UNSIGNED NOT NULL,
  `document_id` INT UNSIGNED NOT NULL,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_bookmarks_user_doc` (`user_id`, `document_id`),
  CONSTRAINT `fk_bookmarks_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_bookmarks_doc` FOREIGN KEY (`document_id`) REFERENCES `documents` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 5. Ratings & Comments table (Rating & Komentar)
CREATE TABLE IF NOT EXISTS `ratings_comments` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `user_id` INT UNSIGNED NOT NULL,
  `document_id` INT UNSIGNED NOT NULL,
  `rating` TINYINT UNSIGNED NOT NULL,
  `comment` TEXT NOT NULL,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_ratings_user_doc` (`user_id`, `document_id`),
  CONSTRAINT `fk_ratings_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_ratings_doc` FOREIGN KEY (`document_id`) REFERENCES `documents` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 6. Reading History table (Riwayat Akses Dokumen)
CREATE TABLE IF NOT EXISTS `reading_history` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `user_id` INT UNSIGNED NOT NULL,
  `document_id` INT UNSIGNED NOT NULL,
  `action_type` ENUM('view', 'preview', 'download') NOT NULL DEFAULT 'view',
  `access_count` INT UNSIGNED NOT NULL DEFAULT 1,
  `last_accessed_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_history_user_doc` (`user_id`, `document_id`),
  CONSTRAINT `fk_history_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_history_doc` FOREIGN KEY (`document_id`) REFERENCES `documents` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =============================================================================
-- Seed Data
-- Default Admin:     admin@fst.ac.id     / admin123
-- Default Mahasiswa: mahasiswa@fst.ac.id / user123
-- Default Dosen:     dosen@fst.ac.id     / user123
-- =============================================================================

INSERT IGNORE INTO `users` (`id`, `full_name`, `email`, `nim_nidn`, `password_hash`, `role`, `is_active`, `created_at`) VALUES
(1, 'Administrator FST', 'admin@fst.ac.id', 'ADM-001', '$2y$10$97sIKCpqcSMbtRvoJKlLXuc4lykZuDQjiQ8qEpPb7PN1n.9Q1NVRm', 'admin', 1, '2026-10-01 08:00:00'),
(2, 'Raka Pratama', 'mahasiswa@fst.ac.id', '2023101001', '$2y$10$JrbiRDScHQrWGJejx6zrFuanVfkvvjqdC9TK1kt7B16gGinKlSH.a', 'user', 1, '2026-10-02 09:30:00'),
(3, 'Dr. Nadia Kusuma, M.Kom.', 'dosen@fst.ac.id', '198805122015042001', '$2y$10$JrbiRDScHQrWGJejx6zrFuanVfkvvjqdC9TK1kt7B16gGinKlSH.a', 'user', 1, '2026-10-03 10:15:00');

INSERT IGNORE INTO `study_programs` (`id`, `code`, `name_id`, `name_en`) VALUES
(1, 'TI', 'Teknik Informatika', 'Informatics Engineering'),
(2, 'SI', 'Sistem Informasi', 'Information Systems'),
(3, 'MAT', 'Matematika', 'Mathematics'),
(4, 'BIO', 'Biologi', 'Biology'),
(5, 'FIS', 'Fisika', 'Physics'),
(6, 'KIM', 'Kimia', 'Chemistry'),
(7, 'STAT', 'Statistika', 'Statistics'),
(8, 'SD', 'Sains Data', 'Data Science');
