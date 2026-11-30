<?php
/**
 * Deterministic builder for database/reconstructed_schema.sql
 * Assembles the single authoritative phpMyAdmin-importable schema
 * from database/modules/ and database/seeds/ in foreign-key dependency order.
 *
 * Usage: php database/build_schema.php
 */

declare(strict_types=1);

$baseDir = __DIR__;

$orderedFiles = [
    'modules/02_account_management/01_users.sql',
    'modules/01_authentication/01_user_sessions.sql',
    'modules/01_authentication/02_password_resets.sql',
    'modules/07_categories_and_resources/01_categories.sql',
    'modules/07_categories_and_resources/02_campaigns.sql',
    'modules/03_donations/01_donations.sql',
    'modules/04_requests/01_requests.sql',
    'modules/05_matching/01_donation_allocations.sql',
    'modules/05_matching/02_resource_match_logs.sql',
    'modules/06_claims_and_transactions/01_handovers_and_transactions.sql',
    'modules/08_notifications/01_notifications.sql',
    'modules/09_contact_and_support/01_support_tickets.sql',
    'modules/09_contact_and_support/02_support_conversations.sql',
    'modules/02_account_management/02_achievements.sql',
    'modules/12_admin_and_permissions/01_faqs_and_interviews.sql',
    'modules/13_audit_and_activity_logs/01_audit_logs.sql',
    'seeds/01_system_categories.sql',
    'seeds/02_system_achievements.sql',
    'seeds/03_system_init_audit.sql',
];

$header = <<<'SQL'
-- =============================================================================
-- iCareDonate — Authoritative Reconstructed Relational Database Schema
-- File: database/reconstructed_schema.sql
-- Generated deterministically from database/modules/ and database/seeds/
-- Compatibility: MySQL 8.0+, MariaDB 10.4+ (InnoDB engine, utf8mb4)
--
-- phpMyAdmin Import Instructions:
--   1. Create or select your target database (e.g. `icaredonate` or `icaredonate_test`)
--      with utf8mb4_unicode_ci collation.
--   2. Import this file directly. It does NOT hardcode `USE icaredonate;` so it
--      can be safely imported into both main and QA databases.
--
-- Note: Administrator accounts are NOT hardcoded with weak passwords here.
--       Provision local/QA administrators using setup_admin.php or the Admin Portal.
-- =============================================================================

SET NAMES utf8mb4;
SET FOREIGN_KEY_CHECKS = 0;

SQL;

$footer = "\nSET FOREIGN_KEY_CHECKS = 1;\n";

$parts = [$header];
foreach ($orderedFiles as $relPath) {
    $fullPath = $baseDir . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $relPath);
    if (!is_file($fullPath)) {
        fwrite(STDERR, "Missing module file: {$relPath}\n");
        exit(1);
    }
    $parts[] = trim((string)file_get_contents($fullPath)) . "\n";
}
$parts[] = $footer;

$outputPath = $baseDir . DIRECTORY_SEPARATOR . 'reconstructed_schema.sql';
file_put_contents($outputPath, implode("\n", $parts));
echo "Successfully built database/reconstructed_schema.sql (" . count($orderedFiles) . " modules/seeds)\n";
