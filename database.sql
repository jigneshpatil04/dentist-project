-- Lumina Dental Studio - MySQL Database Schema for XAMPP
-- Import this file in phpMyAdmin (http://localhost/phpmyadmin) if you want MySQL storage.
-- Note: The website also automatically falls back to local JSON storage (data/appointments.json)
-- if MySQL is not running or the database has not been imported yet.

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
