-- =============================================================================
-- Module: 12_admin_and_permissions / 01_faqs_and_interviews.sql
-- Tables: faqs (Platform Content) & interviews (Beneficiary Verification)
-- =============================================================================

CREATE TABLE IF NOT EXISTS `faqs` (
    `id`         INT AUTO_INCREMENT PRIMARY KEY,
    `category`   VARCHAR(100) NOT NULL DEFAULT 'general',
    `question`   VARCHAR(255) NOT NULL,
    `answer`     TEXT         NOT NULL,
    `sort_order` INT          NOT NULL DEFAULT 0,
    `is_active`  TINYINT(1)   NOT NULL DEFAULT 1,
    `created_at` TIMESTAMP    DEFAULT CURRENT_TIMESTAMP,
    INDEX `idx_faqs_active` (`is_active`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `interviews` (
    `id`           INT AUTO_INCREMENT PRIMARY KEY,
    `requester_id` INT       NOT NULL,
    `admin_id`     INT       NULL,
    `scheduled_at` DATETIME  NULL,
    `status`       ENUM('pending', 'scheduled', 'completed', 'cancelled') NOT NULL DEFAULT 'pending',
    `notes`        TEXT      NULL,
    `created_at`   TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT `fk_interviews_requester`
        FOREIGN KEY (`requester_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
    CONSTRAINT `fk_interviews_admin`
        FOREIGN KEY (`admin_id`) REFERENCES `users` (`id`) ON DELETE SET NULL,
    INDEX `idx_interviews_status` (`status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
