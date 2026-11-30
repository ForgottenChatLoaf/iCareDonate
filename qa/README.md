# iCareDonate QA Directory

This directory holds isolated QA seeding scripts, curated synthetic datasets, collection checklists, and QA seed reports for local testing against `icaredonate_test`.

## Folder & File Responsibilities

| Path | Purpose |
| :--- | :--- |
| `qa/.htaccess` | Denies all direct HTTP access to `qa/` from Apache/XAMPP. |
| `qa/seeds/_qa_db_guard.php` | CLI-only guard ensuring scripts connect **only** to `127.0.0.1`/`localhost` and `icaredonate_test`. |
| `qa/seeds/seed_test_user.php` | Idempotently provisions or reuses the regular QA test donor account in `icaredonate_test`. |
| `qa/seeds/seed_donations.php` | Idempotently inserts the curated synthetic donations from `qa/data/donation_catalog.json` into `icaredonate_test`. |
| `qa/seeds/seed_manifest.json` | Tracks dataset version and deterministic seed keys to prevent duplicates. |
| `qa/data/donation_catalog.json` | Curated synthetic donation catalog (titles, categories, descriptions, quantities, conditions, locations, statuses). |
| `qa/checklists/donation_image_checklist.md` | Tracking checklist for collecting real product photographs later (`Pending` status). |
| `qa/reports/QA_TEST_ACCOUNT_AND_DONATION_SEED_REPORT.md` | Verification report covering environment, seeding, idempotency, and functional tests. |

## Credentials Location

Test user credentials are **never** stored inside `qa/` or `htdocs/`.  
They are stored outside the web root at:

```text
C:\xampp\local_secrets\TEST_USER_CREDENTIALS.txt
```

## Database Safety Checks

Every seed script includes `qa/seeds/_qa_db_guard.php`, which:
1. Refuses non-CLI execution (`PHP_SAPI !== 'cli'`).
2. Refuses `APP_ENV=production` or `RENDER` environments.
3. Refuses any host other than `127.0.0.1` or `localhost`.
4. Refuses any database other than `icaredonate_test` (including `icaredonate`).
5. Verifies `SELECT DATABASE()` on the active PDO connection equals `icaredonate_test`.

## How to Run the Seed Scripts

Run from PowerShell using XAMPP PHP CLI:

```powershell
c:\xampp\php\php.exe c:\xampp\htdocs\iCareDonate\qa\seeds\seed_test_user.php
c:\xampp\php\php.exe c:\xampp\htdocs\iCareDonate\qa\seeds\seed_donations.php
```

Both scripts are **idempotent** — running them multiple times reuses existing seeded records and never creates duplicates or deletes unrelated QA records.

## Adding Future Datasets & Donation Images

- **Future datasets** (e.g., requests, matching scenarios, support tickets): add a JSON catalog under `qa/data/` and a dedicated idempotent script under `qa/seeds/` that requires `_qa_db_guard.php`.
- **Donation images**: once photographs are collected per `qa/checklists/donation_image_checklist.md`, place them in `frontend/assets/images/items/` (and sync to `iCareDonate-QA`), then update `image_url` in `qa/data/donation_catalog.json` or via an admin/update script.

## Safely Resetting QA Seed Records

To remove only the seeded catalog donations without touching unrelated QA records, delete rows matching the titles tracked in `qa/seeds/seed_manifest.json` inside `icaredonate_test` (never `icaredonate`).
