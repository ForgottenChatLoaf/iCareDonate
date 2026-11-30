-- =============================================================================
-- Module: 07_categories_and_resources / 02_campaigns.sql
-- Table: campaigns (Community Donation Campaigns)
-- =============================================================================

CREATE TABLE IF NOT EXISTS `campaigns` (
    `id`              INT AUTO_INCREMENT PRIMARY KEY,
    `title`           VARCHAR(255) NOT NULL,
    `slug`            VARCHAR(255) NOT NULL UNIQUE,
    `description`     TEXT         NULL,
    `category_id`     INT          NULL,
    `category`        VARCHAR(100) NULL,
    `target_quantity` INT          NOT NULL DEFAULT 100,
    `target_unit`     VARCHAR(50)  NOT NULL DEFAULT 'items',
    `start_date`      DATE         NULL,
    `end_date`        DATE         NULL,
    `status`          ENUM('draft', 'active', 'completed', 'cancelled', 'archived') NOT NULL DEFAULT 'active',
    `created_by`      INT          NULL,
    `created_at`      TIMESTAMP    DEFAULT CURRENT_TIMESTAMP,
    `updated_at`      TIMESTAMP    DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT `fk_campaigns_category`
        FOREIGN KEY (`category_id`) REFERENCES `categories` (`id`) ON DELETE SET NULL,
    CONSTRAINT `fk_campaigns_creator`
        FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
    INDEX `idx_campaigns_status` (`status`),
    INDEX `idx_campaigns_dates` (`start_date`, `end_date`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
