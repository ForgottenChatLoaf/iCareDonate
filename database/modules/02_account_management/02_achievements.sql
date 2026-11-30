-- =============================================================================
-- Module: 02_account_management / 02_achievements.sql
-- Tables: achievements & user_achievements (Verified Participation Milestones)
-- =============================================================================

CREATE TABLE IF NOT EXISTS `achievements` (
    `id`                 INT AUTO_INCREMENT PRIMARY KEY,
    `slug`               VARCHAR(80)  NOT NULL UNIQUE,
    `title`              VARCHAR(120) NOT NULL,
    `description`        VARCHAR(255) NOT NULL,
    `icon`               VARCHAR(50)  NOT NULL DEFAULT 'award',
    `badge_color`        VARCHAR(30)  NOT NULL DEFAULT '#1F4FA3',
    `criteria_type`      VARCHAR(60)  NOT NULL,
    `criteria_threshold` INT          NOT NULL DEFAULT 1,
    `is_active`          TINYINT(1)   NOT NULL DEFAULT 1,
    `created_at`         TIMESTAMP    DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `user_achievements` (
    `id`             INT AUTO_INCREMENT PRIMARY KEY,
    `user_id`        INT          NOT NULL,
    `achievement_id` INT          NOT NULL,
    `earned_reason`  VARCHAR(255) NOT NULL,
    `earned_at`      TIMESTAMP    DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY `uq_user_achievement` (`user_id`, `achievement_id`),
    CONSTRAINT `fk_ua_user`
        FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
    CONSTRAINT `fk_ua_achievement`
        FOREIGN KEY (`achievement_id`) REFERENCES `achievements` (`id`) ON DELETE CASCADE,
    INDEX `idx_ua_user` (`user_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
