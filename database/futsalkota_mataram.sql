-- ============================================================
-- FutsalKota Mataram - Database Schema
-- Sistem Booking Lapangan Futsal Area Mataram
-- ============================================================

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
SET AUTOCOMMIT = 0;
START TRANSACTION;
SET time_zone = "+08:00";

-- Buat database
CREATE DATABASE IF NOT EXISTS `futsalkota_mataram` DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE `futsalkota_mataram`;

-- ============================================================
-- 1. TABEL USERS
-- ============================================================
CREATE TABLE `users` (
    `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `name` VARCHAR(100) NOT NULL,
    `email` VARCHAR(150) NOT NULL UNIQUE,
    `password` VARCHAR(255) NOT NULL,
    `phone` VARCHAR(20) DEFAULT NULL,
    `role` ENUM('admin','owner','user') NOT NULL DEFAULT 'user',
    `status` ENUM('active','inactive') NOT NULL DEFAULT 'active',
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX `idx_users_role` (`role`),
    INDEX `idx_users_email` (`email`),
    INDEX `idx_users_status` (`status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================
-- 2. TABEL VENUES
-- ============================================================
CREATE TABLE `venues` (
    `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `owner_id` INT UNSIGNED NOT NULL,
    `venue_name` VARCHAR(150) NOT NULL,
    `address` VARCHAR(255) NOT NULL,
    `city` VARCHAR(100) NOT NULL DEFAULT 'Mataram',
    `description` TEXT DEFAULT NULL,
    `phone` VARCHAR(20) DEFAULT NULL,
    `opening_time` TIME NOT NULL DEFAULT '08:00:00',
    `closing_time` TIME NOT NULL DEFAULT '23:00:00',
    `image` VARCHAR(255) DEFAULT NULL,
    `status` ENUM('active','inactive') NOT NULL DEFAULT 'active',
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX `idx_venues_owner` (`owner_id`),
    INDEX `idx_venues_city` (`city`),
    INDEX `idx_venues_status` (`status`),
    CONSTRAINT `fk_venues_owner` FOREIGN KEY (`owner_id`) REFERENCES `users`(`id`) ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================
-- 3. TABEL COURTS
-- ============================================================
CREATE TABLE `courts` (
    `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `venue_id` INT UNSIGNED NOT NULL,
    `court_name` VARCHAR(100) NOT NULL,
    `court_type` VARCHAR(50) NOT NULL DEFAULT 'Vinyl',
    `price_per_hour` DECIMAL(12,2) NOT NULL DEFAULT 0.00,
    `status` ENUM('active','inactive') NOT NULL DEFAULT 'active',
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX `idx_courts_venue` (`venue_id`),
    INDEX `idx_courts_status` (`status`),
    CONSTRAINT `fk_courts_venue` FOREIGN KEY (`venue_id`) REFERENCES `venues`(`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================
-- 4. TABEL BOOKINGS
-- ============================================================
CREATE TABLE `bookings` (
    `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `booking_code` VARCHAR(20) NOT NULL UNIQUE,
    `user_id` INT UNSIGNED NOT NULL,
    `venue_id` INT UNSIGNED NOT NULL,
    `court_id` INT UNSIGNED NOT NULL,
    `booking_date` DATE NOT NULL,
    `start_time` TIME NOT NULL,
    `end_time` TIME NOT NULL,
    `duration` INT UNSIGNED NOT NULL DEFAULT 1 COMMENT 'dalam jam',
    `total_price` DECIMAL(12,2) NOT NULL DEFAULT 0.00,
    `payment_status` ENUM('unpaid','waiting_confirmation','paid','rejected','refunded') NOT NULL DEFAULT 'unpaid',
    `booking_status` ENUM('pending','confirmed','cancelled','completed') NOT NULL DEFAULT 'pending',
    `notes` TEXT DEFAULT NULL,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX `idx_bookings_code` (`booking_code`),
    INDEX `idx_bookings_user` (`user_id`),
    INDEX `idx_bookings_venue` (`venue_id`),
    INDEX `idx_bookings_court` (`court_id`),
    INDEX `idx_bookings_date` (`booking_date`),
    INDEX `idx_bookings_status` (`booking_status`, `payment_status`),
    CONSTRAINT `fk_bookings_user` FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE RESTRICT ON UPDATE CASCADE,
    CONSTRAINT `fk_bookings_venue` FOREIGN KEY (`venue_id`) REFERENCES `venues`(`id`) ON DELETE RESTRICT ON UPDATE CASCADE,
    CONSTRAINT `fk_bookings_court` FOREIGN KEY (`court_id`) REFERENCES `courts`(`id`) ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================
-- 5. TABEL PAYMENTS
-- ============================================================
CREATE TABLE `payments` (
    `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `booking_id` INT UNSIGNED NOT NULL,
    `payment_method` VARCHAR(50) DEFAULT NULL,
    `amount` DECIMAL(12,2) NOT NULL DEFAULT 0.00,
    `proof_image` VARCHAR(255) DEFAULT NULL,
    `payment_date` DATETIME DEFAULT NULL,
    `status` ENUM('pending','confirmed','rejected') NOT NULL DEFAULT 'pending',
    `admin_note` TEXT DEFAULT NULL,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX `idx_payments_booking` (`booking_id`),
    INDEX `idx_payments_status` (`status`),
    CONSTRAINT `fk_payments_booking` FOREIGN KEY (`booking_id`) REFERENCES `bookings`(`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================
-- 6. TABEL BLOCKED_SCHEDULES
-- ============================================================
CREATE TABLE `blocked_schedules` (
    `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `court_id` INT UNSIGNED NOT NULL,
    `block_date` DATE NOT NULL,
    `start_time` TIME NOT NULL,
    `end_time` TIME NOT NULL,
    `reason` VARCHAR(255) DEFAULT NULL,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX `idx_blocked_court` (`court_id`),
    INDEX `idx_blocked_date` (`block_date`),
    CONSTRAINT `fk_blocked_court` FOREIGN KEY (`court_id`) REFERENCES `courts`(`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================
-- 7. TABEL REVIEWS
-- ============================================================
CREATE TABLE `reviews` (
    `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `user_id` INT UNSIGNED NOT NULL,
    `venue_id` INT UNSIGNED NOT NULL,
    `booking_id` INT UNSIGNED DEFAULT NULL,
    `rating` TINYINT UNSIGNED NOT NULL DEFAULT 5 CHECK (`rating` >= 1 AND `rating` <= 5),
    `comment` TEXT DEFAULT NULL,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX `idx_reviews_venue` (`venue_id`),
    INDEX `idx_reviews_user` (`user_id`),
    CONSTRAINT `fk_reviews_user` FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT `fk_reviews_venue` FOREIGN KEY (`venue_id`) REFERENCES `venues`(`id`) ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT `fk_reviews_booking` FOREIGN KEY (`booking_id`) REFERENCES `bookings`(`id`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================
-- 8. TABEL NOTIFICATIONS
-- ============================================================
CREATE TABLE `notifications` (
    `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `user_id` INT UNSIGNED NOT NULL,
    `title` VARCHAR(200) NOT NULL,
    `message` TEXT NOT NULL,
    `is_read` TINYINT(1) NOT NULL DEFAULT 0,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX `idx_notif_user` (`user_id`),
    INDEX `idx_notif_read` (`is_read`),
    CONSTRAINT `fk_notif_user` FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================
-- SEED DATA
-- ============================================================

-- Password default: "password123" di-hash dengan password_hash()
-- $2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi

-- 1. USERS
INSERT INTO `users` (`name`, `email`, `password`, `phone`, `role`, `status`) VALUES
('Admin FutsalKota', 'admin@futsalkota.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', '081234567890', 'admin', 'active'),
('Pak Ahmad - Pemilik Arena Futsal', 'owner1@futsalkota.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', '081234567891', 'owner', 'active'),
('Bu Siti - Pemilik Galaxy Futsal', 'owner2@futsalkota.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', '081234567892', 'owner', 'active'),
('Rizky Pratama', 'user1@futsalkota.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', '081234567893', 'user', 'active'),
('Andi Saputra', 'user2@futsalkota.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', '081234567894', 'user', 'active');

-- 2. VENUES
INSERT INTO `venues` (`owner_id`, `venue_name`, `address`, `city`, `description`, `phone`, `opening_time`, `closing_time`, `status`) VALUES
(2, 'Arena Futsal Cakranegara', 'Jl. Pejanggik No. 45, Cakranegara', 'Mataram', 'Lapangan futsal premium dengan rumput sintetis kualitas FIFA. Dilengkapi tribun penonton, ruang ganti, musholla, dan kantin. Cocok untuk latihan rutin maupun turnamen.', '081234567891', '08:00:00', '23:00:00', 'active'),
(2, 'Mataram Futsal Center', 'Jl. Sriwijaya No. 12, Mataram', 'Mataram', 'Pusat futsal terbesar di Mataram dengan 2 lapangan indoor ber-AC. Fasilitas lengkap termasuk parkir luas, loker, dan WiFi gratis.', '081234567895', '07:00:00', '22:00:00', 'active'),
(3, 'Galaxy Futsal Ampenan', 'Jl. Yos Sudarso No. 78, Ampenan', 'Mataram', 'Lapangan futsal modern di kawasan Ampenan. Lantai vinyl berkualitas tinggi dengan pencahayaan LED. Lokasi strategis dekat pantai Ampenan.', '081234567892', '08:00:00', '22:00:00', 'active');

-- 3. COURTS
INSERT INTO `courts` (`venue_id`, `court_name`, `court_type`, `price_per_hour`, `status`) VALUES
(1, 'Lapangan A - Sintetis', 'Rumput Sintetis', 100000.00, 'active'),
(1, 'Lapangan B - Sintetis', 'Rumput Sintetis', 100000.00, 'active'),
(2, 'Lapangan 1 - Indoor AC', 'Vinyl', 120000.00, 'active'),
(2, 'Lapangan 2 - Indoor AC', 'Vinyl', 120000.00, 'active'),
(3, 'Lapangan Utama', 'Vinyl', 90000.00, 'active'),
(3, 'Lapangan VIP', 'Interlock', 130000.00, 'active');

-- 4. BOOKINGS (contoh)
INSERT INTO `bookings` (`booking_code`, `user_id`, `venue_id`, `court_id`, `booking_date`, `start_time`, `end_time`, `duration`, `total_price`, `payment_status`, `booking_status`, `notes`) VALUES
('FKM-20260619-1001', 4, 1, 1, '2026-06-20', '19:00:00', '21:00:00', 2, 200000.00, 'paid', 'confirmed', 'Main futsal rutin Jumat'),
('FKM-20260619-1002', 5, 1, 2, '2026-06-20', '20:00:00', '22:00:00', 2, 200000.00, 'waiting_confirmation', 'pending', NULL),
('FKM-20260619-1003', 4, 2, 3, '2026-06-21', '10:00:00', '12:00:00', 2, 240000.00, 'unpaid', 'pending', 'Latihan tim kantor'),
('FKM-20260619-1004', 5, 3, 5, '2026-06-21', '15:00:00', '17:00:00', 2, 180000.00, 'paid', 'confirmed', NULL),
('FKM-20260619-1005', 4, 3, 6, '2026-06-22', '08:00:00', '10:00:00', 2, 260000.00, 'paid', 'completed', 'Turnamen antar RT');

-- 5. PAYMENTS (contoh)
INSERT INTO `payments` (`booking_id`, `payment_method`, `amount`, `proof_image`, `payment_date`, `status`, `admin_note`) VALUES
(1, 'Transfer BRI', 200000.00, NULL, '2026-06-19 15:30:00', 'confirmed', 'Pembayaran sesuai'),
(2, 'Transfer BNI', 200000.00, NULL, '2026-06-19 18:00:00', 'pending', NULL),
(4, 'DANA', 180000.00, NULL, '2026-06-20 10:00:00', 'confirmed', 'OK'),
(5, 'OVO', 260000.00, NULL, '2026-06-20 07:00:00', 'confirmed', 'Sudah sesuai');

-- 6. BLOCKED SCHEDULES (contoh)
INSERT INTO `blocked_schedules` (`court_id`, `block_date`, `start_time`, `end_time`, `reason`) VALUES
(1, '2026-06-22', '08:00:00', '12:00:00', 'Maintenance lapangan'),
(3, '2026-06-23', '13:00:00', '17:00:00', 'Event turnamen internal'),
(5, '2026-06-25', '08:00:00', '23:00:00', 'Libur Hari Raya');

-- 7. NOTIFICATIONS (contoh)
INSERT INTO `notifications` (`user_id`, `title`, `message`, `is_read`) VALUES
(4, 'Booking Berhasil', 'Booking Anda dengan kode FKM-20260619-1001 berhasil dibuat. Silakan lakukan pembayaran.', 1),
(4, 'Pembayaran Dikonfirmasi', 'Pembayaran untuk booking FKM-20260619-1001 telah dikonfirmasi. Selamat bermain!', 0),
(5, 'Booking Berhasil', 'Booking Anda dengan kode FKM-20260619-1002 berhasil dibuat. Silakan upload bukti pembayaran.', 0),
(1, 'Pembayaran Baru', 'Ada pembayaran baru untuk booking FKM-20260619-1002 yang menunggu konfirmasi.', 0),
(2, 'Booking Baru', 'Ada booking baru di venue Arena Futsal Cakranegara untuk tanggal 20 Juni 2026.', 0);

COMMIT;
