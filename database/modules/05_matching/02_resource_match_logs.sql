-- =============================================================================
-- Module: 05_matching / 02_resource_match_logs.sql
-- Table: resource_match_logs (Immutable Allocation Transition History)
-- =============================================================================

CREATE TABLE IF NOT EXISTS `resource_match_logs` (
    `id`              INT AUTO_INCREMENT PRIMARY KEY,
    `allocation_id`   INT         NULL,
    `donation_id`     INT         NOT NULL,
    `request_id`      INT         NOT NULL,
    `action`          VARCHAR(80) NOT NULL,
    `actor_id`        INT         NULL,
    `previous_status` VARCHAR(50) NULL,
    `new_status`      VARCHAR(50) NULL,
    `details`         TEXT        NULL,
    `created_at`      TIMESTAMP   DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT `fk_match_log_alloc`
        FOREIGN KEY (`allocation_id`) REFERENCES `donation_allocations` (`id`) ON DELETE SET NULL,
    CONSTRAINT `fk_match_log_donation`
        FOREIGN KEY (`donation_id`) REFERENCES `donations` (`id`) ON DELETE RESTRICT,
    CONSTRAINT `fk_match_log_request`
        FOREIGN KEY (`request_id`) REFERENCES `requests` (`id`) ON DELETE RESTRICT,
    CONSTRAINT `fk_match_log_actor`
        FOREIGN KEY (`actor_id`) REFERENCES `users` (`id`) ON DELETE SET NULL,
    INDEX `idx_match_log_alloc` (`allocation_id`),
    INDEX `idx_match_log_donation` (`donation_id`),
    INDEX `idx_match_log_request` (`request_id`),
    INDEX `idx_match_log_created` (`created_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
