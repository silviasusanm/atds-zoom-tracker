-- Database: db_zoom_itds (Laragon MySQL / MariaDB)
CREATE DATABASE IF NOT EXISTS `db_zoom_itds` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE `db_zoom_itds`;

CREATE TABLE IF NOT EXISTS `users` (
  `id` BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `nomor_induk` VARCHAR(25) NOT NULL UNIQUE COMMENT 'NIM untuk Mahasiswa / NIDN untuk Dosen',
  `name` VARCHAR(100) NOT NULL,
  `role` ENUM('mahasiswa', 'dosen') NOT NULL DEFAULT 'mahasiswa',
  `password` VARCHAR(255) NOT NULL,
  `face_descriptor` TEXT NULL COMMENT 'Vektor 128-dimensi AI Face Recognition (JSON)',
  `face_registered_at` DATETIME NULL,
  `remember_token` VARCHAR(100) NULL,
  `created_at` TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);

CREATE TABLE IF NOT EXISTS `zoom_sessions` (
  `id` BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `title` VARCHAR(150) NOT NULL,
  `meeting_id` VARCHAR(30) NOT NULL,
  `dosen_id` BIGINT UNSIGNED NOT NULL,
  `start_time` DATETIME NOT NULL,
  `end_time` DATETIME NOT NULL,
  `created_at` TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  CONSTRAINT `fk_zoom_sessions_dosen` FOREIGN KEY (`dosen_id`) REFERENCES `users`(`id`) ON DELETE CASCADE
);

CREATE TABLE IF NOT EXISTS `attendances` (
  `id` BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `user_id` BIGINT UNSIGNED NOT NULL,
  `zoom_session_id` BIGINT UNSIGNED NOT NULL,
  `join_time` DATETIME NULL,
  `leave_time` DATETIME NULL,
  `duration_minutes` INT NOT NULL DEFAULT 0,
  `status` ENUM('Hadir', 'Belum Hadir') NOT NULL DEFAULT 'Belum Hadir',
  `created_at` TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  CONSTRAINT `fk_attendances_user` FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_attendances_session` FOREIGN KEY (`zoom_session_id`) REFERENCES `zoom_sessions`(`id`) ON DELETE CASCADE
);
