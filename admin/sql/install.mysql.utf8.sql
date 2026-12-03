CREATE TABLE IF NOT EXISTS `#__flexext_booking_services` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `title` VARCHAR(190) NOT NULL,
    `slug` VARCHAR(190) NOT NULL,
    `description` TEXT NULL,
    `duration_min` SMALLINT UNSIGNED NOT NULL DEFAULT 30,
    `buffer_min` SMALLINT UNSIGNED NOT NULL DEFAULT 10,
    `price` DECIMAL(10,2) NOT NULL DEFAULT 0.00,
    `currency` VARCHAR(8) NOT NULL DEFAULT 'USD',
    `work_days` VARCHAR(32) NOT NULL DEFAULT '1,2,3,4,5',
    `work_start` CHAR(5) NOT NULL DEFAULT '09:00',
    `work_end` CHAR(5) NOT NULL DEFAULT '17:00',
    `slot_step_min` SMALLINT UNSIGNED NOT NULL DEFAULT 30,
    `max_advance_days` SMALLINT UNSIGNED NOT NULL DEFAULT 60,
    `state` TINYINT(1) NOT NULL DEFAULT 1,
    `ordering` INT NOT NULL DEFAULT 0,
    `created` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `idx_slug` (`slug`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `#__flexext_booking_appointments` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `service_id` INT UNSIGNED NOT NULL,
    `booking_ref` VARCHAR(32) NOT NULL,
    `customer_name` VARCHAR(150) NOT NULL,
    `customer_email` VARCHAR(190) NOT NULL,
    `customer_phone` VARCHAR(60) NOT NULL DEFAULT '',
    `booking_date` DATE NOT NULL,
    `start_time` CHAR(5) NOT NULL,
    `end_time` CHAR(5) NOT NULL,
    `notes` TEXT NULL,
    `status` VARCHAR(20) NOT NULL DEFAULT 'confirmed',
    `cancel_token` VARCHAR(64) NOT NULL,
    `ip_hash` VARCHAR(64) NOT NULL DEFAULT '',
    `created` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `idx_booking_ref` (`booking_ref`),
    KEY `idx_slot_lookup` (`service_id`, `booking_date`, `start_time`, `status`),
    KEY `idx_ip_created` (`ip_hash`, `created`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT IGNORE INTO `#__flexext_booking_services`
    (`id`, `title`, `slug`, `description`, `duration_min`, `buffer_min`, `price`, `currency`, `work_days`, `work_start`, `work_end`, `slot_step_min`, `max_advance_days`, `state`, `ordering`)
VALUES
    (1, 'Initial Consultation', 'initial-consultation', 'Book a one-on-one 30-minute consultation session online or in person.', 30, 10, 0.00, 'USD', '1,2,3,4,5', '09:00', '17:00', 30, 60, 1, 1);
