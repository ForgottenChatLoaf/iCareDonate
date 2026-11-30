-- =============================================================================
-- Module: 02_account_management / 01_users.sql
-- Table: users (Authentication, Profiles, Admin Hierarchy & Preferences)
-- =============================================================================

CREATE TABLE IF NOT EXISTS `users` (
    `id`                   INT AUTO_INCREMENT PRIMARY KEY,
    `name`                 VARCHAR(255) NOT NULL,
    `first_name`           VARCHAR(100) NULL,
    `last_name`            VARCHAR(100) NULL,
    `email`                VARCHAR(255) NOT NULL UNIQUE,
    `password_hash`        VARCHAR(255) NOT NULL,
    `must_change_password` TINYINT(1)   NOT NULL DEFAULT 0,
    `phone`                VARCHAR(50)  NULL,
    `role`                 ENUM(
        'donor',
        'requester',
        'admin',
        'head_admin',
        'moderator',
        'superadmin',
        'donation_admin',
        'campaign_admin',
        'support_admin'
    ) NOT NULL DEFAULT 'donor',
    `status`               ENUM('active', 'pending_verification', 'suspended', 'banned') NOT NULL DEFAULT 'active',
    `status_reason`        TEXT         NULL,
    `city`                 VARCHAR(100) NULL,
    `barangay`             VARCHAR(100) NULL,
    `department`           VARCHAR(120) NULL,
    `province`             VARCHAR(100) NULL DEFAULT 'Metro Manila',
    `recognition_opt_in`   TINYINT(1)   NOT NULL DEFAULT 1,
    `created_at`           TIMESTAMP    DEFAULT CURRENT_TIMESTAMP,
    `updated_at`           TIMESTAMP    DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    `last_login_at`        DATETIME     NULL,
    INDEX `idx_users_email` (`email`),
    INDEX `idx_users_role` (`role`),
    INDEX `idx_users_status` (`status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
