-- ============================================================
-- GRANBY COLLEGES — SCHOOL ID MANAGEMENT SYSTEM v3.0
-- Database Schema
-- Run this in phpMyAdmin or: mysql -u root -p < database.sql
-- ============================================================

CREATE DATABASE IF NOT EXISTS `school_id_system`
  DEFAULT CHARACTER SET utf8mb4
  DEFAULT COLLATE utf8mb4_unicode_ci;

USE `school_id_system`;

-- ── System Settings ──────────────────────────────────────────
CREATE TABLE IF NOT EXISTS `system_settings` (
  `id`            INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `setting_key`   VARCHAR(100) NOT NULL UNIQUE,
  `setting_value` TEXT NOT NULL,
  `updated_at`    TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB;

INSERT INTO `system_settings` (`setting_key`, `setting_value`) VALUES
  ('school_name',    'Granby Colleges'),
  ('school_address', 'Legazpi City, Albay, Philippines'),
  ('id_prefix',      'GC'),
  ('ref_prefix',     'RID'),
  ('rush_fee',       '250.00'),
  ('lost_fee',       '300.00'),
  ('smtp_host',      ''),
  ('smtp_port',      '587'),
  ('smtp_user',      ''),
  ('smtp_pass',      ''),
  ('sms_api_key',    ''),
  ('sms_sender',     'GCID'),
  ('batch_max_size', '40')
ON DUPLICATE KEY UPDATE `setting_key`=`setting_key`;

-- ── Sequential ID Counters ───────────────────────────────────
CREATE TABLE IF NOT EXISTS `id_counters` (
  `counter_year`  INT UNSIGNED NOT NULL,
  `last_sequence` INT UNSIGNED NOT NULL DEFAULT 0,
  PRIMARY KEY (`counter_year`)
) ENGINE=InnoDB;

-- ── Users (Staff Accounts Only) ──────────────────────────────
CREATE TABLE IF NOT EXISTS `users` (
  `id`             INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `full_name`      VARCHAR(150) NOT NULL,
  `role`           ENUM('Super Admin','Admin','Cashier') NOT NULL DEFAULT 'Admin',
  `username`       VARCHAR(80)  NOT NULL UNIQUE,
  `password`       VARCHAR(255) NOT NULL,
  `email`          VARCHAR(150) NOT NULL UNIQUE,
  `contact_number` VARCHAR(20)  DEFAULT NULL,
  `is_active`      TINYINT(1)   NOT NULL DEFAULT 1,
  `last_login`     DATETIME     DEFAULT NULL,
  `created_at`     TIMESTAMP    DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- Default Super Admin (password: admin123)
INSERT INTO `users` (`full_name`,`role`,`username`,`password`,`email`)
VALUES (
  'Super Administrator','Super Admin','superadmin',
  '$2y$10$20057yz.6ZmN1Aqmi3Gg5eSxpiysAjJPz1C.8vfeGsiCnKmlYnHUS',
  'superadmin@granby.edu.ph'
) ON DUPLICATE KEY UPDATE `username`=`username`;

-- Default Admin (password: admin123)
INSERT INTO `users` (`full_name`,`role`,`username`,`password`,`email`)
VALUES (
  'System Admin','Admin','admin',
  '$2y$10$20057yz.6ZmN1Aqmi3Gg5eSxpiysAjJPz1C.8vfeGsiCnKmlYnHUS',
  'admin@granby.edu.ph'
) ON DUPLICATE KEY UPDATE `username`=`username`;

-- Default Cashier (password: cashier123)
INSERT INTO `users` (`full_name`,`role`,`username`,`password`,`email`)
VALUES (
  'Cashier Staff','Cashier','cashier',
  '$2y$10$ca8ChTGj9rD8rZCO4iadKuBiyHuJSDerxo6vFqpjcVh3VVijyKRnG',
  'cashier@granby.edu.ph'
) ON DUPLICATE KEY UPDATE `username`=`username`;

-- ── ID Requests ───────────────────────────────────────────────
CREATE TABLE IF NOT EXISTS `requests` (
  `id`                         INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `reference_number`           VARCHAR(30)  NOT NULL UNIQUE,
  `student_id`                 VARCHAR(30)  NOT NULL UNIQUE,
  `request_type`               ENUM('Normal','Scholar','Rush','Lost') NOT NULL DEFAULT 'Normal',

  -- Personal Info
  `first_name`                 VARCHAR(80)  NOT NULL,
  `middle_name`                VARCHAR(80)  DEFAULT NULL,
  `last_name`                  VARCHAR(80)  NOT NULL,
  `course`                     VARCHAR(200) NOT NULL,
  `year_level`                 VARCHAR(20)  NOT NULL,
  `section`                    VARCHAR(20)  NOT NULL,
  `address`                    TEXT         NOT NULL,
  `email`                      VARCHAR(150) NOT NULL,
  `mobile_number`              VARCHAR(20)  NOT NULL,
  `emergency_contact_person`   VARCHAR(150) NOT NULL,
  `emergency_contact_number`   VARCHAR(20)  NOT NULL,

  -- Uploads
  `profile_picture`            VARCHAR(255) DEFAULT NULL,
  `signature`                  VARCHAR(255) DEFAULT NULL,
  `affidavit_file`             VARCHAR(255) DEFAULT NULL,

  -- Status Workflow
  `status` ENUM(
    'Submitted',
    'Waiting for Payment',
    'Payment Confirmed',
    'Waiting for Admin Approval',
    'Approved',
    'Printing Queue',
    'Ready for Release',
    'Claimed',
    'Rejected'
  ) NOT NULL DEFAULT 'Submitted',
  `payment_status`   ENUM('Not Required','Pending','Paid')    NOT NULL DEFAULT 'Not Required',
  `rejection_reason` TEXT                                     DEFAULT NULL,

  -- Processing metadata
  `processed_by`    INT UNSIGNED     DEFAULT NULL,
  `batch_id`        INT UNSIGNED     DEFAULT NULL,
  `queue_number`    VARCHAR(20)      DEFAULT NULL,

  -- Timestamps
  `submitted_at`    TIMESTAMP        DEFAULT CURRENT_TIMESTAMP,
  `approved_at`     DATETIME         DEFAULT NULL,
  `claimed_at`      DATETIME         DEFAULT NULL,
  `updated_at`      TIMESTAMP        DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,

  INDEX `idx_ref`    (`reference_number`),
  INDEX `idx_sid`    (`student_id`),
  INDEX `idx_status` (`status`),
  INDEX `idx_type`   (`request_type`),
  INDEX `idx_email`  (`email`),
  INDEX `idx_date`   (`submitted_at`),
  UNIQUE KEY `uq_requests_queue_number` (`queue_number`)
) ENGINE=InnoDB;

-- ── Payments ──────────────────────────────────────────────────
CREATE TABLE IF NOT EXISTS `payments` (
  `id`             INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `request_id`     INT UNSIGNED NOT NULL,
  `receipt_number` VARCHAR(40)  NOT NULL UNIQUE,
  `amount`         DECIMAL(10,2) NOT NULL DEFAULT 0.00,
  `cashier_id`     INT UNSIGNED NOT NULL,
  `payment_date`   TIMESTAMP    DEFAULT CURRENT_TIMESTAMP,

  FOREIGN KEY (`request_id`) REFERENCES `requests`(`id`) ON DELETE CASCADE,
  FOREIGN KEY (`cashier_id`) REFERENCES `users`(`id`)    ON DELETE RESTRICT,
  INDEX `idx_request` (`request_id`),
  INDEX `idx_date`    (`payment_date`)
) ENGINE=InnoDB;

-- ── Batches ───────────────────────────────────────────────────
CREATE TABLE IF NOT EXISTS `batches` (
  `id`          INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `batch_name`  VARCHAR(100) NOT NULL,
  `batch_type`  ENUM('Mixed','Rush','Scholar','Normal','Lost') NOT NULL DEFAULT 'Mixed',
  `created_by`  INT UNSIGNED NOT NULL,
  `total_ids`   INT UNSIGNED NOT NULL DEFAULT 0,
  `status`      ENUM('Pending','Printing','Completed') NOT NULL DEFAULT 'Pending',
  `notes`       TEXT         DEFAULT NULL,
  `created_at`  TIMESTAMP    DEFAULT CURRENT_TIMESTAMP,
  `updated_at`  TIMESTAMP    DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,

  FOREIGN KEY (`created_by`) REFERENCES `users`(`id`) ON DELETE RESTRICT
) ENGINE=InnoDB;

-- ── Notifications Queue ───────────────────────────────────────
CREATE TABLE IF NOT EXISTS `notifications` (
  `id`               INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `request_id`       INT UNSIGNED  DEFAULT NULL,
  `type`             ENUM('Email','SMS','System')   NOT NULL DEFAULT 'System',
  `subject`          VARCHAR(255)  NOT NULL,
  `message`          TEXT          NOT NULL,
  `recipient_email`  VARCHAR(150)  DEFAULT NULL,
  `recipient_phone`  VARCHAR(20)   DEFAULT NULL,
  `status`           ENUM('Pending','Sent','Failed') NOT NULL DEFAULT 'Pending',
  `triggered_by`     INT UNSIGNED  DEFAULT NULL,
  `sent_at`          DATETIME      DEFAULT NULL,
  `error_message`    TEXT          DEFAULT NULL,
  `created_at`       TIMESTAMP     DEFAULT CURRENT_TIMESTAMP,

  INDEX `idx_status`  (`status`),
  INDEX `idx_request` (`request_id`)
) ENGINE=InnoDB;

-- ── Activity / Audit Logs ─────────────────────────────────────
CREATE TABLE IF NOT EXISTS `activity_logs` (
  `id`         INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `user_id`    INT UNSIGNED  DEFAULT NULL,
  `user_name`  VARCHAR(150)  NOT NULL,
  `user_role`  VARCHAR(50)   NOT NULL,
  `action`     VARCHAR(255)  NOT NULL,
  `module`     VARCHAR(80)   DEFAULT NULL,
  `target_id`  INT UNSIGNED  DEFAULT NULL,
  `target_ref` VARCHAR(50)   DEFAULT NULL,
  `details`    TEXT          DEFAULT NULL,
  `ip_address` VARCHAR(45)   DEFAULT NULL,
  `created_at` TIMESTAMP     DEFAULT CURRENT_TIMESTAMP,

  INDEX `idx_user`    (`user_id`),
  INDEX `idx_action`  (`action`(50)),
  INDEX `idx_date`    (`created_at`)
) ENGINE=InnoDB;

-- ── Sections Table (for AJAX course-year lookup) ──────────────
CREATE TABLE IF NOT EXISTS `sections` (
  `id`         INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `course`     VARCHAR(200) NOT NULL,
  `year_level` VARCHAR(20)  NOT NULL,
  `section`    VARCHAR(20)  NOT NULL,
  UNIQUE KEY `uq_section` (`course`, `year_level`, `section`),
  INDEX `idx_course_year` (`course`(80), `year_level`)
) ENGINE=InnoDB;

-- Seed sections for all courses & years
INSERT IGNORE INTO `sections` (`course`, `year_level`, `section`)
SELECT c.course, y.year_level, s.section
FROM (
  SELECT 'Bachelor in Elementary Education'                      AS course UNION ALL
  SELECT 'Bachelor of Science in Accountancy'                    UNION ALL
  SELECT 'Bachelor of Science in Business Administration'        UNION ALL
  SELECT 'Bachelor of Science in Criminology'                    UNION ALL
  SELECT 'Bachelor of Science in Computer Science'               UNION ALL
  SELECT 'Bachelor in Secondary Education'                       UNION ALL
  SELECT 'Bachelor of Science in Information Technology'         UNION ALL
  SELECT 'Bachelor of Science in Tourism Management'
) c
CROSS JOIN (
  SELECT '1st Year' AS year_level UNION ALL
  SELECT '2nd Year' UNION ALL
  SELECT '3rd Year' UNION ALL
  SELECT '4th Year'
) y
CROSS JOIN (
  SELECT 'A' AS section UNION ALL SELECT 'B' UNION ALL SELECT 'C' UNION ALL SELECT 'D'
) s;

-- Extra sections for large courses
INSERT IGNORE INTO `sections` (`course`, `year_level`, `section`)
SELECT c.course, y.year_level, s.section
FROM (
  SELECT 'Bachelor of Science in Criminology'               AS course UNION ALL
  SELECT 'Bachelor of Science in Business Administration'   UNION ALL
  SELECT 'Bachelor of Science in Information Technology'
) c
CROSS JOIN (SELECT '1st Year' AS year_level UNION ALL SELECT '2nd Year' UNION ALL SELECT '3rd Year' UNION ALL SELECT '4th Year') y
CROSS JOIN (SELECT 'E' AS section UNION ALL SELECT 'F') s;
