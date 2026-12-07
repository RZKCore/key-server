CREATE DATABASE IF NOT EXISTS `dooplay_keys` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE `dooplay_keys`;

CREATE TABLE IF NOT EXISTS `licenses` (
    `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `license_key` VARCHAR(128) NOT NULL UNIQUE,
    `status` ENUM('valid', 'inactive', 'disabled', 'expired') NOT NULL DEFAULT 'valid',
    `license_limit` INT UNSIGNED NOT NULL DEFAULT 1 COMMENT '0 = ilimitado',
    `expires_at` DATETIME NULL DEFAULT NULL COMMENT 'NULL = vitalicio',
    `customer_name` VARCHAR(128) NOT NULL DEFAULT '',
    `customer_email` VARCHAR(160) NOT NULL DEFAULT '',
    `payment_id` VARCHAR(64) NOT NULL DEFAULT '',
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `license_sites` (
    `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `license_id` INT UNSIGNED NOT NULL,
    `site_url` VARCHAR(255) NOT NULL,
    `activated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY `uniq_license_site` (`license_id`, `site_url`),
    CONSTRAINT `fk_license_sites_license`
        FOREIGN KEY (`license_id`) REFERENCES `licenses`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `license_logs` (
    `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `license_key` VARCHAR(128) NOT NULL,
    `action` VARCHAR(32) NOT NULL,
    `site_url` VARCHAR(255) NOT NULL DEFAULT '',
    `ip_address` VARCHAR(45) NOT NULL DEFAULT '',
    `status` VARCHAR(32) NOT NULL DEFAULT '',
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX `idx_logs_created` (`created_at`),
    INDEX `idx_logs_key` (`license_key`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Exemplo de key inicial (vitalicia, ate 5 sites)
INSERT INTO `licenses` (`license_key`, `status`, `license_limit`, `expires_at`)
VALUES ('DOOPLAY-TEST-0001-0001', 'valid', 5, NULL);
