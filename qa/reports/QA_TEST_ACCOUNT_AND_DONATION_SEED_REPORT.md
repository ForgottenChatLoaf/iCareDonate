# QA Test Account & Curated Donation Seed Report

**Generated:** 2026-11-30  
**Target Database:** `icaredonate_test` (`127.0.0.1:3306`)  
**Main Database:** `icaredonate` (untouched; 0 donations, 5 admin users)  
**Remote Production:** Untouched  

---

## 1. Environment & Safety Verification

| Check | Result | Details |
| :--- | :--- | :--- |
| Main `.env` (`iCareDonate/.env`) | Verified | `DB_DATABASE=icaredonate` |
| QA `.env` (`iCareDonate-QA/.env`) | Verified | `DB_DATABASE=icaredonate_test` |
| Programmatic DB Guard (`qa/seeds/_qa_db_guard.php`) | Verified | Enforces CLI-only, localhost/127.0.0.1, non-production, `SELECT DATABASE() === 'icaredonate_test'` |
| Web Access Restriction (`qa/.htaccess`) | **PASS** | `HTTP GET /iCareDonate-QA/qa/README.md` returned `HTTP 403 Forbidden` |
| Credentials Isolation | **PASS** | Stored outside `htdocs` at `C:\xampp\local_secrets\TEST_USER_CREDENTIALS.txt`; Git working tree has 0 credential files |

---

## 2. QA Regular Test User Account

- **Provisioning Script:** `qa/seeds/seed_test_user.php`
- **Account Name:** Elena Santos
- **Login Email:** `elena.santos.qa@icaredonate.local`
- **Role / Status:** `donor` / `active` (non-admin)
- **Database User ID (`icaredonate_test.users`):** `8`
- **Password:** Securely generated 16-character random password stored **only** in `C:\xampp\local_secrets\TEST_USER_CREDENTIALS.txt` (omitted from this report and never printed to logs).
- **Existing QA Account:** `qa.donor@icaredonate.local` (ID `6`, owns 2 pre-existing `pending` donations) was preserved untouched. Keeping ID `8` free of `pending` donations allows immediate testing of new donation submission (`offer-donation.html`) without triggering `PENDING_RESTRICTION`.

---

## 3. Curated Synthetic Donation Catalog (15 Records)

All 15 records are synthetic QA data stored in `qa/data/donation_catalog.json` and seeded by `qa/seeds/seed_donations.php` into `icaredonate_test.donations` under donor ID `8`.

- **Records Inserted:** `15`
- **Pre-existing QA Donations Preserved:** `2` (IDs `#1` and `#2`, owned by donor ID `6`, status `pending`)
- **Total Donations in `icaredonate_test`:** `17`
- **Missing Image Count:** `15` of `15` seeded records have `image_url = NULL` (tracked in `qa/checklists/donation_image_checklist.md`).

### Status Distribution (15 Seeded + 2 Existing = 17 Total)

| Status | Count | Ownership | Notes |
| :--- | :---: | :--- | :--- |
| `approved` | 13 | Donor ID `8` | Publicly browsable / available |
| `pending` | 2 | Donor ID `6` | Pre-existing pending verification records |
| `rejected` | 1 | Donor ID `8` | Includes realistic `rejection_reason` |
| `archived` | 1 | Donor ID `8` | Includes realistic `archived_reason` |
| `claimed` / `completed` | 0 | — | Not faked; `requests` table has 0 rows in `icaredonate_test` |

### Catalog Summary

| ID | Title | Category | Qty | Status | Image |
| :---: | :--- | :--- | :--- | :--- | :--- |
| 4 | Notebooks and Writing Materials Bundle | School Supplies (`school-supplies`) | 10 sets | `approved` | `NULL` |
| 5 | Student Backpack | School Supplies (`school-supplies`) | 3 pieces | `approved` | `NULL` |
| 6 | Basic School Supply Kits | School Supplies (`school-supplies`) | 8 sets | `approved` | `NULL` |
| 7 | Children's Everyday Clothing Bundle | Clothing & Shoes (`clothing-shoes`) | 5 bundles | `approved` | `NULL` |
| 8 | Adult Clothing Essentials | Clothing & Shoes (`clothing-shoes`) | 4 bundles | `approved` | `NULL` |
| 9 | Blankets and Bedding Bundle | Clothing & Shoes (`clothing-shoes`) | 3 bundles | `approved` | `NULL` |
| 10 | Rice and Canned Goods Package | Food & Groceries (`food-groceries`) | 5 packs | `approved` | `NULL` |
| 11 | Basic Pantry Essentials Bundle | Food & Groceries (`food-groceries`) | 4 packs | `approved` | `NULL` |
| 12 | Kitchen Utensil Set | Household Essentials (`household-goods`) | 3 sets | `approved` | `NULL` |
| 13 | Basic Scientific Calculator | Electronics & Devices (`electronics-gadgets`) | 3 pieces | `approved` | `NULL` |
| 14 | Desktop Keyboard and Mouse Set | Electronics & Devices (`electronics-gadgets`) | 2 sets | `approved` | `NULL` |
| 15 | Educational Reference Books | Books & Educational (`books-educational`) | 8 books | `approved` | `NULL` |
| 16 | Basic Cleaning Supplies Bundle | Household Essentials (`household-goods`) | 5 bundles | `approved` | `NULL` |
| 17 | Reusable Water Containers | Household Essentials (`household-goods`) | 6 pieces | `rejected` | `NULL` |
| 18 | Small Storage Organizer | Household Essentials (`household-goods`) | 4 pieces | `archived` | `NULL` |

---

## 4. Idempotency & Functional Verification

| Test | Result | Observed Output |
| :--- | :--- | :--- |
| `seed_test_user.php` (Run 1 & Run 2) | **PASS** | Run 1: Created ID `8`; Run 2: `Reused existing QA test user ID=8; credentials file preserved.` |
| `seed_donations.php` (Run 1 & Run 2) | **PASS** | Run 1: `inserted=15, reused=0, skipped=0`; Run 2: `inserted=0, reused=15, skipped=0` |
| Login (`actions/login_process.php`) | **PASS** | `HTTP 200`, `success=true`, `role=donor` |
| User Dashboard (`actions/user_dashboard.php`) | **PASS** | `HTTP 200`, `success=true` |
| My Donations (`actions/user_donations.php?scope=mine`) | **PASS** | `HTTP 200`, `count=15`, fallback `../assets/images/placeholder.svg` returned |
| Browse Approved (`actions/user_donations.php?scope=browse`) | **PASS** | `HTTP 200`, `count=13` |
| Donation Detail (`actions/user_donations.php?id=4`) | **PASS** | `HTTP 200`, `Notebooks and Writing Materials Bundle` |
| Admin Access Block (`actions/admin_users.php`) | **PASS** | `HTTP 403` |
| Cross-Account Isolation (delete donation `#1` owned by ID `6`) | **PASS** | `HTTP 404`, `success=false`, `"Donation listing not found or unauthorized."` |
| Main Database Isolation (`icaredonate`) | **PASS** | `users=5`, `donations=0`, `requests=0`, `donation_allocations=0` |

---

## 5. Remaining Limitations & Next Steps

1. **Matching / Claimed / Completed Workflows:** `icaredonate_test.requests` currently has `0` rows. Per workflow integrity rules, no `claimed` or `completed` donations were fabricated. A separate `qa/seeds/seed_requests.php` dataset should be added if testers need pre-seeded matching/handover scenarios.
2. **Product Photographs:** All 15 seeded donations use the placeholder image until photos are collected per `qa/checklists/donation_image_checklist.md`.
3. **Live Browser Visual QA:** Responsive rendering and Chart.js canvas appearance remain pending manual browser inspection.
