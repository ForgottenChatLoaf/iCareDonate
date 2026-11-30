# iCareDonate Database Table Map

| Table / View | Module | Purpose | Primary Key | Key Relationships | Key Indexes |
|---|---|---|---|---|---|
| `users` | `02_account_management` | User accounts, roles, admin hierarchy, preferences | `id` | — | `email` (UNI), `idx_users_role`, `idx_users_status` |
| `user_sessions` | `01_authentication` | Persistent bearer session tokens | `id` | `user_id` -> `users.id` | `token` (UNI), `idx_sessions_user_expires` |
| `password_resets` | `01_authentication` | Single-use hashed password reset tokens | `id` | `user_id` -> `users.id` | `uq_password_resets_token_hash`, `idx_password_resets_user` |
| `categories` | `07_categories_and_resources` | Master donation/request category taxonomy | `id` | — | `name` (UNI), `slug` (UNI), `idx_categories_active` |
| `campaigns` | `07_categories_and_resources` | Targeted community donation campaigns | `id` | `category_id` -> `categories.id`, `created_by` -> `users.id` | `slug` (UNI), `idx_campaigns_status`, `idx_campaigns_dates` |
| `donations` | `03_donations` | Item listings offered by donors | `id` | `donor_id` -> `users.id`, `category_id` -> `categories.id`, `campaign_id` -> `campaigns.id` | `idx_donations_donor`, `idx_donations_campaign`, `idx_donations_status`, `idx_donations_category` |
| `requests` | `04_requests` | Beneficiary assistance requests | `id` | `requester_id` -> `users.id`, `donation_id` -> `donations.id` | `idx_requests_requester`, `idx_requests_donation`, `idx_requests_status` |
| `donation_allocations` | `05_matching` | Matched donation-to-request quantity allocations | `id` | `donation_id` -> `donations.id`, `request_id` -> `requests.id`, `approved_by` -> `users.id` | `idx_alloc_donation`, `idx_alloc_request`, `idx_alloc_status` |
| `resource_match_logs` | `05_matching` | Immutable allocation transition audit trail | `id` | `allocation_id` -> `donation_allocations.id`, `donation_id` -> `donations.id`, `request_id` -> `requests.id`, `actor_id` -> `users.id` | `idx_match_log_alloc`, `idx_match_log_donation`, `idx_match_log_request` |
| `handovers` | `06_claims_and_transactions` | Scheduled and completed physical item handovers | `id` | `request_id` -> `requests.id`, `donation_id` -> `donations.id`, `donor_id`/`requester_id`/`confirmed_by` -> `users.id` | `idx_handovers_status`, `idx_handovers_request`, `idx_handovers_donation` |
| `transactions` (VIEW) | `06_claims_and_transactions` | Compatibility view aliasing `handovers` | — | Mirrors `handovers` | — |
| `notifications` | `08_notifications` | In-app user and admin alerts | `id` | `user_id` -> `users.id` | `idx_notifications_user_read`, `idx_notifications_created` |
| `support_tickets` | `09_contact_and_support` | Public Contact Us and general support tickets | `id` | `user_id` -> `users.id` | `idx_tickets_user`, `idx_tickets_status` |
| `support_conversations` | `09_contact_and_support` | Authenticated user-to-support threads | `id` | `user_id`/`assigned_admin_id` -> `users.id`, `donation_id` -> `donations.id`, `request_id` -> `requests.id` | `idx_sc_user_status`, `idx_sc_assigned` |
| `support_messages` | `09_contact_and_support` | Messages and internal notes within conversations | `id` | `conversation_id` -> `support_conversations.id`, `sender_id` -> `users.id` | `idx_sm_conv_created`, `idx_sm_sender` |
| `achievements` | `02_account_management` | System milestone definitions | `id` | — | `slug` (UNI) |
| `user_achievements` | `02_account_management` | Earned milestones per user | `id` | `user_id` -> `users.id`, `achievement_id` -> `achievements.id` | `uq_user_achievement`, `idx_ua_user` |
| `faqs` | `12_admin_and_permissions` | Platform FAQ entries | `id` | — | `idx_faqs_active` |
| `interviews` | `12_admin_and_permissions` | Beneficiary verification interview schedules | `id` | `requester_id` -> `users.id`, `admin_id` -> `users.id` | `idx_interviews_status` |
| `audit_logs` | `13_audit_and_activity_logs` | Administrative compliance and security audit log | `id` | `actor_id` -> `users.id` | `idx_audit_logs_action`, `idx_audit_logs_actor`, `idx_audit_logs_target` |
