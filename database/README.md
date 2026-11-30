# iCareDonate Database Schema & Module Organization

## Authoritative Baseline Schema
- **File:** `database/reconstructed_schema.sql`
- **Objects:** 19 base tables + 1 compatibility view (`transactions` -> `handovers`)
- **Charset / Collation:** `utf8mb4` / `utf8mb4_unicode_ci`
- **Compatibility:** MariaDB 10.4+ (XAMPP) / MySQL 8.0+

`reconstructed_schema.sql` is deterministically assembled from `database/modules/` and `database/seeds/` via `php database/build_schema.php`. It already incorporates all historical migrations (`migration_matching_crud_engagement.sql`, `migration_admin_hierarchy_security.sql`, `migration_crud_support_security.sql`) plus foreign-key constraints for `donations.campaign_id` and `resource_match_logs.donation_id`/`request_id`.

## Fresh Installation (phpMyAdmin or CLI)
1. Create your target database (`icaredonate` for local dev, `icaredonate_test` for QA) with `utf8mb4_unicode_ci`.
2. Import `database/reconstructed_schema.sql` directly. Do **not** run the legacy files in `migrations/` on a fresh install.
3. Provision local administrator accounts using `setup_admin.php` or the Admin Portal (no default passwords are baked into the schema).

## Existing Older Installation Upgrade
Only if upgrading a legacy pre-reconciliation database that lacks the newer tables/columns, apply `migrations/` in exact order:
1. `migrations/migration_matching_crud_engagement.sql`
2. `migrations/migration_admin_hierarchy_security.sql`
3. `migrations/migration_crud_support_security.sql`

## Module Folder Structure (`modules/`)
- `01_authentication/` — `user_sessions`, `password_resets`
- `02_account_management/` — `users`, `achievements`, `user_achievements`
- `03_donations/` — `donations`
- `04_requests/` — `requests`
- `05_matching/` — `donation_allocations`, `resource_match_logs`
- `06_claims_and_transactions/` — `handovers`, `transactions` (view)
- `07_categories_and_resources/` — `categories`, `campaigns`
- `08_notifications/` — `notifications`
- `09_contact_and_support/` — `support_tickets`, `support_conversations`, `support_messages`
- `10_forms_and_submissions/` — Form-to-table mapping documentation
- `11_analytics_and_reporting/` — Live SQL aggregation documentation
- `12_admin_and_permissions/` — `faqs`, `interviews`
- `13_audit_and_activity_logs/` — `audit_logs`

## Archived Files (`archive/`)
- `reconstructed_schema_TEST_merged_archive.sql` — Archived developer TEST schema after merge verification.
- Legacy October 2026 SQL files and obsolete demo seeders preserved for historical reference.
