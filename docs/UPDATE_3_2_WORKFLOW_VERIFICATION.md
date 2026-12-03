# iCareDonate — Update 3.2 Workflow Verification & Defense Guide

**Milestone:** Update 3.2 — Donation Browsing, Beneficiary Proof Verification & End-to-End Workflow Validation  
**Branch:** `update-3.2-donation-beneficiary-workflows`  
**Scope:** Code-verified and API-tested workflows for donor submissions, donation image lifecycle, beneficiary proof verification, and the administrator Request & Proof Review Queue.

---

## 1. Distinction Between Verification & Fulfillment Concepts

iCareDonate separates five distinct processes so account identity, listing moderation, request proof, and handover fulfillment are never conflated:

| Concept | Database Representation | Who Acts | Purpose |
|---|---|---|---|
| **1. Account Verification** | `users.verification_status` (`unverified`, `pending_review`, `verified`, `rejected`), `verified_by`, `verified_at` | Member uploads ID/certificate (`actions/user_profile.php` `action=upload_verification`); Admin reviews (`actions/admin_users.php` `action=update_verification`) | Confirms member identity/residency and grants the **Verified Donor / Member** badge. |
| **2. Donation Listing Approval** | `donations.status` (`pending`, `approved`, `rejected`, `archived`, `completed`) | Donor submits (`actions/submit_donation.php`); Admin reviews (`actions/admin_donations.php`) | Inspects item details & photos before publishing to Browse Donations and the public catalog. |
| **3. Beneficiary Proof Verification** | `requests.status` (`pending`), `requests.proof_type`, `requests.proof_file_path` | Eligible requester submits (`actions/submit_request.php`); Admin reviews (`actions/admin_requests.php` `approve_proof` / `reject_proof`) | Validates supporting evidence (e.g., Certificate of Indigency) attached to a specific assistance request. |
| **4. Request Matching** | `requests.status = 'approved'` + `requests.donation_id IS NOT NULL` / `donation_allocations` | Admin matches/approves linked request (`actions/admin_requests.php` / `actions/admin_matching.php`) | Connects an approved request to available donated inventory and reserves quantity. |
| **5. Request Completion** | `requests.status = 'completed'` / `donation_allocations.status = 'completed'` | Admin / handover confirmation (`actions/user_transactions.php` / `actions/admin_transactions.php`) | Confirms physical handover and moves the record into **History**. |

---

## 2. Verified Donation Workflow

```mermaid
flowchart LR
  A["Donor submits listing + photo\n(actions/submit_donation.php)"] --> B["Stored as status = 'pending'\nPhoto saved to uploads/donations/"]
  B --> C["Admin Donation Review\n(actions/admin_donations.php)"]
  C -->|Validates required fields + Approve| D["status = 'approved'\nAudit log + Donor notification"]
  C -->|Reject / Archive| E["status = 'rejected' / 'archived'\nHidden from public catalog"]
  D --> F["Visible in Browse Donations\n& Public Catalog"]
```

### Key Verified Details
- **Submission & Pending Rule:** Authenticated donors submit via `actions/submit_donation.php`. A 1-pending-submission rule (`donations.status = 'pending'` or `requests.status = 'pending'`) is enforced atomically (`FOR UPDATE`).
- **Image Security & Lifecycle:** `submit_donation.php` validates max 5 MB, rejects double extensions, verifies `finfo` MIME (`image/jpeg`, `image/png`, `image/webp`) and `getimagesize()` dimensions, and writes a random filename `uploads/donations/don_<uid>_<hex>.<ext>`. `admin_donations.php` retrieves this via `primary_image` and maps numeric category IDs (`1`–`9`) to readable names.
- **Pre-Approval Validation:** `admin_donations.php` (`case 'approve'`) rejects incomplete listings (`422 INCOMPLETE_LISTING`) if title, description, category, quantity, or location/city are missing.
- **Infrastructure Limitation (Render):** Because the Render web service container (`Dockerfile`) has an ephemeral filesystem with no mounted persistent disk or external object bucket, files in `uploads/donations/` and `uploads/proofs/` persist on local XAMPP but are lost on Render container restarts/redeploys. *(Profile avatars in `user_avatars.data_uri` are stored durably in TiDB Cloud.)*

---

## 3. Verified Beneficiary Request & Proof Workflow

```mermaid
flowchart LR
  A["Member without phone/city/barangay\n(can_request = false)"] -->|POST submit_request.php| B["Blocked: 403 REQUESTER_DISABLED"]
  A -->|Enable Assistance Requests\n(user_profile.php: enable_requester)| C["can_request = true\n(phone, city, barangay saved)"]
  C --> D["Submit request + proof PDF/image\n(actions/submit_request.php)"]
  D --> E["Stored as requests.status = 'pending'\nproof_file_path in uploads/proofs/"]
  E --> F["Admin Request & Proof Queue\n(admin/requests.html -> admin_requests.php)"]
  F -->|approve_proof| G["status = 'approved'\n(Deducts donation qty if linked)\nAudit: REQUEST_PROOF_APPROVED"]
  F -->|reject_proof| H["status = 'rejected' + reason\nAudit: REQUEST_PROOF_REJECTED"]
  G --> I["Matched / Handover / Completed"]
```

### Key Verified Details
- **Server-Side Capability Gating:** `actions/user_profile.php` computes `capabilities.can_request` from persisted `phone`, `city`, and `barangay`. `actions/submit_request.php` enforces this server-side (`403 REQUESTER_DISABLED`) so bypassing the UI is impossible.
- **Proof Storage & Protection:** `submit_request.php` accepts `PDF, JPG, PNG, WEBP` up to 5 MB, validates `finfo` + `%PDF-` magic header / `getimagesize()`, rejects double extensions, stores with random filenames in `uploads/proofs/` (with `.htaccess` blocking script execution), and `admin_requests.php` requires `donation_admin` role + CSRF for all review actions.

---

## 4. Resolution of the Admin Queue Count Discrepancy

Earlier inspection of `admin/requests.html?status=pending` showed `Queue (0)` alongside buttons reading `Pending Proofs (2)`, `Matched (1)`, `Completed (1)`, and `All Requests (4)` while the table displayed `Loading requests from database...`.

### Root Cause (Code-Verified)
1. **Hardcoded HTML Shell Placeholders:** Lines 176–179 of `frontend/admin/requests.html` originally contained hardcoded static button labels:
   - `Pending Proofs (2)`
   - `Matched (1)`
   - `Completed (1)`
   - `All Requests (4)`
2. **Authoritative Source:** Once `loadRequests('pending')` completes, `requests.html` overwrites those labels using `res.counts` from `actions/admin_requests.php`:
   - `pending`: `SUM(CASE WHEN status = 'pending' THEN 1 ELSE 0 END)`
   - `matched`: `SUM(CASE WHEN status = 'approved' AND donation_id IS NOT NULL THEN 1 ELSE 0 END)`
   - `completed`: `SUM(CASE WHEN status = 'completed' THEN 1 ELSE 0 END)`
   - `all`: `COUNT(*)`
3. **Why the Discrepancy Appeared:** While the table was still loading (or if the API call failed), the browser displayed the stale hardcoded `(2) / (1) / (1) / (4)` placeholders, whereas `Queue (0)` reflected `counts.pending === 0` (genuinely zero `status = 'pending'` requests in the database).
4. **Fix Applied:** Replaced the hardcoded numbers in `requests.html` with `(&mdash;)` until live database counts arrive, and added an explicit error state with a Retry button so failed API calls never look like an empty queue.

---

## 5. Academic Defense Demonstration Script (Isolated Test Environment)

> **Safety Note:** Perform demonstrations only in an isolated test environment with test accounts—never on live production beneficiary or donor records.

1. **Show Public Claim & Trust Model:** On `frontend/index.html`, highlight *"Every donation and request is verified by an admin"* and explain that `community_impact.php` queries live database counts rather than hardcoded numbers.
2. **Demonstrate Donor Submission & Review:**
   - Sign in as an isolated test donor → submit a donation with an image (`offer-donation.html`).
   - Show that the new listing starts as `Pending Verification` and does **not** appear in `browse-donations.html` yet.
   - Sign in as `donation_admin` → open `admin/donation-review.html?id=<id>`, show the uploaded photo, readable category name, and approve it (`DONATION_APPROVED` logged in `admin/logs.html`).
   - Reload `user/browse-donations.html` and show the approved card rendering with its uploaded image.
3. **Demonstrate Requester Gating & Beneficiary Proof Review:**
   - Sign in as an isolated test beneficiary without contact/location → show that `Enable Assistance Requests` is required and direct `submit_request.php` calls are blocked (`403 REQUESTER_DISABLED`).
   - Enable Assistance Requests (`phone`, `city`, `barangay`) → submit a request with a supporting PDF (`request-donation.html`).
   - Switch to `donation_admin` → open `admin/requests.html?status=pending`, show `Pending Proofs (1)` matching the single row, inspect the proof, and click **Verify Proof & Approve Request**.
   - Show `Pending Proofs (0)`, `REQUEST_PROOF_APPROVED` in `admin/logs.html`, and the updated status in `user/requests.html`.
4. **Explain Known Limitations Transparently:**
   - Ephemeral Render container filesystem for `uploads/` (recommendation: Render Persistent Disk or object storage such as S3/R2).
   - No server-side antivirus/ClamAV daemon installed (mitigated by strict `finfo`, magic-byte, and `getimagesize()` validation).
