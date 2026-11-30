-- =============================================================================
-- Module: 05_matching / 01_donation_allocations.sql
-- Table: donation_allocations (Resource Matching & Allocation Lifecycle)
-- =============================================================================

CREATE TABLE IF NOT EXISTS `donation_allocations` (
    `id`                   INT AUTO_INCREMENT PRIMARY KEY,
    `donation_id`          INT           NOT NULL,
    `request_id`           INT           NOT NULL,
    `allocated_quantity`   INT           NOT NULL,
    `match_score`          DECIMAL(5,2)  NOT NULL DEFAULT 0.00,
    `match_classification` ENUM('Strong Match', 'Potential Match', 'Weak Match', 'Manual') NOT NULL DEFAULT 'Manual',
    `match_explanation`    TEXT          NULL,
    `status`               ENUM(
        'suggested',
        'pending_review',
        'approved',
        'preparing',
        'ready_for_handover',
        'completed',
        'cancelled',
        'rejected'
    ) NOT NULL DEFAULT 'pending_review',
    `approved_by`          INT           NULL,
    `rejection_reason`     TEXT          NULL,
    `notes`                TEXT          NULL,
    `completed_at`         DATETIME      NULL,
    `created_at`           TIMESTAMP     DEFAULT CURRENT_TIMESTAMP,
    `updated_at`           TIMESTAMP     DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT `fk_alloc_donation`
        FOREIGN KEY (`donation_id`) REFERENCES `donations` (`id`) ON DELETE RESTRICT,
    CONSTRAINT `fk_alloc_request`
        FOREIGN KEY (`request_id`) REFERENCES `requests` (`id`) ON DELETE RESTRICT,
    CONSTRAINT `fk_alloc_approver`
        FOREIGN KEY (`approved_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
    INDEX `idx_alloc_donation` (`donation_id`),
    INDEX `idx_alloc_request` (`request_id`),
    INDEX `idx_alloc_status` (`status`),
    INDEX `idx_alloc_created` (`created_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
