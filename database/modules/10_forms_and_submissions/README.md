# Module 10: Forms and Submissions

iCareDonate does not create duplicate tables per frontend form. All form submissions map to shared domain tables:

| Form | Target Table(s) |
|---|---|
| Sign-Up / Registration | `users` |
| Login | `users`, `user_sessions` |
| Forgot / Reset Password | `password_resets`, `users` |
| Profile / Settings Update | `users` |
| Offer Donation / Edit Donation | `donations` |
| Request Resource | `requests` |
| Contact Us / Public Support | `support_tickets` |
| User Support Conversation | `support_conversations`, `support_messages` |
| Admin Verification / Moderation | `donations`, `requests`, `interviews`, `audit_logs` |
| Campaign Form | `campaigns` |
