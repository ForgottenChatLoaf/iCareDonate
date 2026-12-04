-- Additive, idempotent migration for TiDB Cloud v8.5.3 persistent evidence & PDF storage
-- Preserves all existing ENUM values ('donation_image', 'request_proof' and 'donation', 'request')
-- and all existing records in `uploaded_files`.

ALTER TABLE `uploaded_files`
  MODIFY COLUMN `purpose` ENUM('donation_image', 'request_proof', 'verification_evidence', 'request_supporting_pdf') COLLATE utf8mb4_unicode_ci NOT NULL,
  MODIFY COLUMN `entity_type` ENUM('donation', 'request', 'user_verification') COLLATE utf8mb4_unicode_ci NOT NULL;
