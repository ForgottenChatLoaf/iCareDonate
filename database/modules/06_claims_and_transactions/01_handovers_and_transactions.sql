-- =============================================================================
-- Module: 06_claims_and_transactions / 01_handovers_and_transactions.sql
-- Table: handovers & View: transactions
-- =============================================================================

CREATE TABLE IF NOT EXISTS `handovers` (
    `id`           INT AUTO_INCREMENT PRIMARY KEY,
    `request_id`   INT       NOT NULL,
    `donation_id`  INT       NOT NULL,
    `donor_id`     INT       NOT NULL,
    `requester_id` INT       NOT NULL,
    `status`       ENUM('scheduled', 'in_progress', 'completed', 'no_show', 'cancelled') NOT NULL DEFAULT 'scheduled',
    `scheduled_at` DATETIME  NULL,
    `completed_at` DATETIME  NULL,
    `notes`        TEXT      NULL,
    `confirmed_by` INT       NULL,
    `created_at`   TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    `updated_at`   TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT `fk_handovers_request`
        FOREIGN KEY (`request_id`) REFERENCES `requests` (`id`) ON DELETE CASCADE,
    CONSTRAINT `fk_handovers_donation`
        FOREIGN KEY (`donation_id`) REFERENCES `donations` (`id`) ON DELETE CASCADE,
    CONSTRAINT `fk_handovers_donor`
        FOREIGN KEY (`donor_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
    CONSTRAINT `fk_handovers_requester`
        FOREIGN KEY (`requester_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
    CONSTRAINT `fk_handovers_confirmed_by`
        FOREIGN KEY (`confirmed_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
    INDEX `idx_handovers_status` (`status`),
    INDEX `idx_handovers_request` (`request_id`),
    INDEX `idx_handovers_donation` (`donation_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Compatibility View: alias 'transactions' to 'handovers'
CREATE OR REPLACE VIEW `transactions` AS SELECT * FROM `handovers`;
