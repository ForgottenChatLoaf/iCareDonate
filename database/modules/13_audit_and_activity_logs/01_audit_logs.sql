-- =============================================================================
-- Module: 13_audit_and_activity_logs / 01_audit_logs.sql
-- Table: audit_logs (Persistent Compliance Trail for Administrative Actions)
-- =============================================================================

CREATE TABLE IF NOT EXISTS `audit_logs` (
    `id`          INT AUTO_INCREMENT PRIMARY KEY,
    `action`      VARCHAR(100) NOT NULL,
    `actor_id`    INT          NULL,
    `actor_name`  VARCHAR(255) NOT NULL DEFAULT 'Administrator',
    `actor_role`  VARCHAR(50)  NOT NULL DEFAULT 'admin',
    `target_type` VARCHAR(50)  NOT NULL,
    `target_id`   INT          NULL,
    `details`     TEXT         NULL,
    `reason`      TEXT         NULL,
    `ip_address`  VARCHAR(45)  NULL DEFAULT '127.0.0.1',
    `created_at`  TIMESTAMP    DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT `fk_audit_logs_actor`
        FOREIGN KEY (`actor_id`) REFERENCES `users` (`id`) ON DELETE SET NULL,
    INDEX `idx_audit_logs_action` (`action`),
    INDEX `idx_audit_logs_actor` (`actor_id`),
    INDEX `idx_audit_logs_target` (`target_type`, `target_id`),
    INDEX `idx_audit_logs_created` (`created_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
