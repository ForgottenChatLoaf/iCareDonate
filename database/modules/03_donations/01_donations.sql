-- =============================================================================
-- Module: 03_donations / 01_donations.sql
-- Table: donations (Item Listings Offered by Donors)
-- =============================================================================

CREATE TABLE IF NOT EXISTS `donations` (
    `id`                 INT AUTO_INCREMENT PRIMARY KEY,
    `donor_id`           INT          NOT NULL,
    `title`              VARCHAR(255) NOT NULL,
    `description`        TEXT         NULL,
    `category_id`        INT          NULL,
    `campaign_id`        INT          NULL,
    `category`           VARCHAR(100) NOT NULL DEFAULT 'other-essentials',
    `quantity`           INT          NOT NULL DEFAULT 1,
    `allocated_quantity` INT          NOT NULL DEFAULT 0,
    `unit`               VARCHAR(50)  NOT NULL DEFAULT 'items',
    `condition`          ENUM('new', 'like_new', 'good', 'fair', 'poor') NOT NULL DEFAULT 'good',
    `location`           VARCHAR(255) NULL,
    `barangay`           VARCHAR(100) NULL,
    `city`               VARCHAR(100) NULL,
    `handover_method`    ENUM('pickup', 'meetup', 'delivery') NOT NULL DEFAULT 'pickup',
    `status`             ENUM('pending', 'approved', 'claimed', 'completed', 'cancelled', 'rejected', 'archived') NOT NULL DEFAULT 'pending',
    `image_url`          VARCHAR(255) NULL,
    `rejection_reason`   TEXT         NULL,
    `archived_reason`    TEXT         NULL,
    `created_at`         TIMESTAMP    DEFAULT CURRENT_TIMESTAMP,
    `updated_at`         TIMESTAMP    DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT `fk_donations_donor`
        FOREIGN KEY (`donor_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
    CONSTRAINT `fk_donations_category`
        FOREIGN KEY (`category_id`) REFERENCES `categories` (`id`) ON DELETE SET NULL,
    CONSTRAINT `fk_donations_campaign`
        FOREIGN KEY (`campaign_id`) REFERENCES `campaigns` (`id`) ON DELETE SET NULL,
    INDEX `idx_donations_donor` (`donor_id`),
    INDEX `idx_donations_campaign` (`campaign_id`),
    INDEX `idx_donations_status` (`status`),
    INDEX `idx_donations_category` (`category`),
    INDEX `idx_donations_created` (`created_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
