-- Additive, idempotent migration for TiDB Cloud v8.5.3 persistent file storage
-- Preserves all existing tables, columns, and records.
-- Does NOT alter existing id columns on users, donations, donation_images, or requests.

-- 1. Create missing user_avatars table expected by actions/user_avatar.php
CREATE TABLE IF NOT EXISTS `user_avatars` (
  `id` INT NOT NULL AUTO_INCREMENT,
  `user_id` INT NOT NULL,
  `mime_type` VARCHAR(64) COLLATE utf8mb4_unicode_ci NOT NULL,
  `data_uri` MEDIUMTEXT COLLATE utf8mb4_unicode_ci NOT NULL,
  `is_public` TINYINT(1) NOT NULL DEFAULT 0,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uniq_user_avatars_user_id` (`user_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 2. Dedicated binary file storage (1 row per file, raw MEDIUMBLOB <= 5 MB)
CREATE TABLE IF NOT EXISTS `uploaded_files` (
  `id` BIGINT NOT NULL AUTO_INCREMENT,
  `file_uuid` CHAR(36) COLLATE utf8mb4_unicode_ci NOT NULL,
  `owner_user_id` INT NOT NULL,
  `purpose` ENUM('donation_image', 'request_proof') COLLATE utf8mb4_unicode_ci NOT NULL,
  `entity_type` ENUM('donation', 'request') COLLATE utf8mb4_unicode_ci NOT NULL,
  `entity_id` INT NOT NULL,
  `mime_type` VARCHAR(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `file_size_bytes` INT UNSIGNED NOT NULL,
  `sha256_hex` CHAR(64) COLLATE utf8mb4_unicode_ci NOT NULL,
  `original_name` VARCHAR(255) COLLATE utf8mb4_unicode_ci NULL,
  `file_data` MEDIUMBLOB NOT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uniq_uploaded_files_uuid` (`file_uuid`),
  KEY `idx_uploaded_files_entity` (`entity_type`, `entity_id`, `purpose`),
  KEY `idx_uploaded_files_owner` (`owner_user_id`),
  KEY `idx_uploaded_files_sha256` (`sha256_hex`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 3. Additive reference columns on existing tables (preserving file_path, image_url, proof_file_path)
ALTER TABLE `donation_images`
  ADD COLUMN IF NOT EXISTS `uploaded_file_id` BIGINT NULL AFTER `file_path`,
  ADD INDEX IF NOT EXISTS `idx_donation_images_file_id` (`uploaded_file_id`);

ALTER TABLE `requests`
  ADD COLUMN IF NOT EXISTS `proof_file_id` BIGINT NULL AFTER `proof_file_path`,
  ADD INDEX IF NOT EXISTS `idx_requests_proof_file_id` (`proof_file_id`);
