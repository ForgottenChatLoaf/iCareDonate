-- =============================================================================
-- Module: 04_requests / 01_requests.sql
-- Table: requests (Beneficiary Assistance Requests)
-- =============================================================================

CREATE TABLE IF NOT EXISTS `requests` (
    `id`                 INT AUTO_INCREMENT PRIMARY KEY,
    `requester_id`       INT          NOT NULL,
    `donation_id`        INT          NULL,
    `item_title`         VARCHAR(255) NULL,
    `category`           VARCHAR(100) NULL,
    `message`            TEXT         NULL,
    `quantity`           INT          NOT NULL DEFAULT 1,
    `fulfilled_quantity` INT          NOT NULL DEFAULT 0,
    `unit`               VARCHAR(50)  NOT NULL DEFAULT 'items',
    `urgency`            ENUM('Low', 'Medium', 'High', 'Critical') NOT NULL DEFAULT 'Medium',
    `proof_type`         VARCHAR(100) NULL,
    `proof_file_path`    VARCHAR(255) NULL,
    `contact_number`     VARCHAR(50)  NULL,
    `barangay`           VARCHAR(100) NULL,
    `city`               VARCHAR(100) NULL,
    `complete_address`   TEXT         NULL,
    `status`             ENUM('pending', 'under_review', 'approved', 'completed', 'rejected', 'cancelled') NOT NULL DEFAULT 'pending',
    `rejection_reason`   TEXT         NULL,
    `created_at`         TIMESTAMP    DEFAULT CURRENT_TIMESTAMP,
    `updated_at`         TIMESTAMP    DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT `fk_requests_requester`
        FOREIGN KEY (`requester_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
    CONSTRAINT `fk_requests_donation`
        FOREIGN KEY (`donation_id`) REFERENCES `donations` (`id`) ON DELETE SET NULL,
    INDEX `idx_requests_requester` (`requester_id`),
    INDEX `idx_requests_donation` (`donation_id`),
    INDEX `idx_requests_status` (`status`),
    INDEX `idx_requests_created` (`created_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
