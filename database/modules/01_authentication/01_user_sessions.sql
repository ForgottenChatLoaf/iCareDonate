-- =============================================================================
-- Module: 01_authentication / 01_user_sessions.sql
-- Table: user_sessions (Persistent Bearer Token Hashes)
-- =============================================================================

CREATE TABLE IF NOT EXISTS `user_sessions` (
    `id`         INT AUTO_INCREMENT PRIMARY KEY,
    `user_id`    INT         NOT NULL,
    `token`      VARCHAR(64) NOT NULL UNIQUE,
    `expires_at` DATETIME    NOT NULL,
    `created_at` TIMESTAMP   DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT `fk_user_sessions_user`
        FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
    INDEX `idx_sessions_token` (`token`),
    INDEX `idx_sessions_user_expires` (`user_id`, `expires_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
