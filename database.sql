-- Lumina Dental Studio / Dr. Ketan's Advanced Dental Clinic - MySQL Schema
-- Import this file in phpMyAdmin (http://localhost/phpmyadmin) or via mysql CLI.
-- Note: The website uses MySQL automatically when reachable, and falls back to data/*.json if MySQL is offline.

CREATE DATABASE IF NOT EXISTS `lumina_dental`
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

USE `lumina_dental`;

CREATE TABLE IF NOT EXISTS `appointments` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `reference_code` VARCHAR(20) NOT NULL,
  `patient_name` VARCHAR(120) NOT NULL,
  `phone` VARCHAR(40) NOT NULL,
  `email` VARCHAR(160) NOT NULL,
  `service` VARCHAR(120) NOT NULL,
  `doctor` VARCHAR(120) DEFAULT 'Any Available Dentist',
  `preferred_date` DATE NOT NULL,
  `preferred_time` VARCHAR(30) NOT NULL,
  `visit_type` ENUM('New Patient', 'Returning Patient', 'Emergency') NOT NULL DEFAULT 'New Patient',
  `gender` VARCHAR(20) NULL,
  `preferred_lang` VARCHAR(10) NOT NULL DEFAULT 'en',
  `token_number` INT UNSIGNED NULL,
  `token_date` DATE NULL,
  `queue_status` VARCHAR(20) NOT NULL DEFAULT 'waiting',
  `called_at` DATETIME NULL,
  `notes` TEXT NULL,
  `status` ENUM('Pending', 'Confirmed', 'Completed', 'Cancelled') NOT NULL DEFAULT 'Pending',
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uniq_reference_code` (`reference_code`),
  KEY `idx_preferred_date` (`preferred_date`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `contact_messages` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `full_name` VARCHAR(120) NOT NULL,
  `email` VARCHAR(160) NOT NULL,
  `phone` VARCHAR(40) NULL,
  `subject` VARCHAR(160) NOT NULL,
  `message` TEXT NOT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `patient_feedback` (
  `id` VARCHAR(40) NOT NULL,
  `reference_code` VARCHAR(20) NOT NULL DEFAULT '',
  `patient_name` VARCHAR(120) NOT NULL DEFAULT 'Patient',
  `phone` VARCHAR(40) NOT NULL DEFAULT '',
  `doctor` VARCHAR(120) NOT NULL DEFAULT '',
  `category_name` VARCHAR(120) NOT NULL DEFAULT '',
  `rating` TINYINT UNSIGNED NOT NULL DEFAULT 5,
  `comment` TEXT NULL,
  `source` VARCHAR(40) NOT NULL DEFAULT 'whatsapp',
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_feedback_created` (`created_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `prescriptions` (
  `rx_id` VARCHAR(32) NOT NULL,
  `reference_code` VARCHAR(20) NOT NULL,
  `visit_date` VARCHAR(30) NOT NULL DEFAULT '',
  `patient_name` VARCHAR(120) NOT NULL,
  `phone` VARCHAR(40) NOT NULL DEFAULT '',
  `phone_display` VARCHAR(40) NOT NULL DEFAULT '',
  `doctor` VARCHAR(120) NOT NULL DEFAULT '',
  `category_id` VARCHAR(64) NOT NULL DEFAULT '',
  `category_name` VARCHAR(120) NOT NULL DEFAULT '',
  `status` VARCHAR(40) NOT NULL DEFAULT 'Completed',
  `tooth_notes` TEXT NULL,
  `follow_up_date` VARCHAR(30) NOT NULL DEFAULT '',
  `medicines_json` LONGTEXT NOT NULL,
  `instructions` TEXT NULL,
  `pdf_filename` VARCHAR(255) NOT NULL DEFAULT '',
  `pdf_path` VARCHAR(255) NOT NULL DEFAULT '',
  `whatsapp_sent` TINYINT(1) NOT NULL DEFAULT 0,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`rx_id`),
  UNIQUE KEY `uniq_rx_ref` (`reference_code`),
  KEY `idx_rx_created` (`created_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `prescription_categories` (
  `category_id` VARCHAR(64) NOT NULL,
  `name` VARCHAR(120) NOT NULL,
  `care_advice` TEXT NULL,
  `medicines_json` LONGTEXT NOT NULL,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`category_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `whatsapp_settings` (
  `id` TINYINT UNSIGNED NOT NULL DEFAULT 1,
  `settings_json` LONGTEXT NOT NULL,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `google_reviews_store` (
  `id` TINYINT UNSIGNED NOT NULL,
  `payload_json` LONGTEXT NOT NULL,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
