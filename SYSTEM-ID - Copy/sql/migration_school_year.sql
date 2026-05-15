-- SCHOOL YEAR MANAGEMENT SYSTEM MIGRATION
-- Author: Louis (Nuclear AI Print Engine)

CREATE TABLE IF NOT EXISTS `school_years` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `year_range` VARCHAR(20) NOT NULL,
    `is_active` TINYINT(1) DEFAULT 0,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Seed initial data
INSERT INTO `school_years` (`year_range`, `is_active`) VALUES ('2024-2025', 1);
