# Module 11: Analytics and Reporting

Administrative analytics and reports aggregate directly from live relational tables (no separate static/fake summary tables):

- **User Metrics:** `users` (role, status, `created_at`)
- **Donation Metrics:** `donations` (status, category, `quantity`, `allocated_quantity`, `created_at`)
- **Request Metrics:** `requests` (status, category, urgency, `quantity`, `fulfilled_quantity`, `created_at`)
- **Matching & Allocation Metrics:** `donation_allocations`, `resource_match_logs`
- **Handover & Completion Metrics:** `handovers` / `transactions` view
- **Campaign Progress:** `campaigns` joined with `donations`
