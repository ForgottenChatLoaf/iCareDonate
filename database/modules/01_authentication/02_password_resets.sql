-- =============================================================================
-- Module: 01_authentication / 02_password_resets.sql
-- Table: password_resets (Secure Single-Use Password Reset Token Hashes)
-- =============================================================================

CREATE TABLE IF NOT EXISTS `password_resets` (
    `id`         INT         NOT NULL AUTO_INCREMENT,
    `user_id`    INT         NOT NULL,
    `token_hash` VARCHAR(64) NOT NULL,
    `expires_at` DATETIME    NOT NULL,
    `used_at`    DATETIME    NULL DEFAULT NULL,
    `created_by` INT         NULL DEFAULT NULL,
    `created_at` TIMESTAMP   NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_password_resets_token_hash` (`token_hash`),
    KEY `idx_password_resets_user` (`user_id`),
    CONSTRAINT `fk_password_resets_user`
        FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
