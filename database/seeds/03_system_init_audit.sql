-- =============================================================================
-- Seed: 03_system_init_audit.sql
-- System Initialization Audit Entry
-- =============================================================================

INSERT INTO `audit_logs` (`action`, `actor_id`, `actor_name`, `actor_role`, `target_type`, `target_id`, `details`, `reason`, `ip_address`, `created_at`)
SELECT 'SYSTEM_INITIALIZATION', NULL, 'System', 'system', 'system', 1,
       'Clean-slate relational schema initialized with category taxonomy and achievement definitions.', 'Schema reconstruction', '127.0.0.1', NOW()
WHERE NOT EXISTS (SELECT 1 FROM `audit_logs` WHERE `action` = 'SYSTEM_INITIALIZATION');
