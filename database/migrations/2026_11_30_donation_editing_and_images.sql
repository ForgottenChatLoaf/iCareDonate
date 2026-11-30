-- Idempotent Migration: Donation Expiry / Shelf Life & Multi-Image Gallery
-- Database: icaredonate

ALTER TABLE `donations`
  ADD COLUMN IF NOT EXISTS `expiry_type` ENUM('non_perishable', 'has_expiry', 'limited_shelf_life') NOT NULL DEFAULT 'non_perishable' AFTER `handover_method`,
  ADD COLUMN IF NOT EXISTS `expiry_date` DATE NULL AFTER `expiry_type`,
  ADD COLUMN IF NOT EXISTS `shelf_life_note` VARCHAR(160) NULL AFTER `expiry_date`;

CREATE TABLE IF NOT EXISTS `donation_images` (
  `id`          INT AUTO_INCREMENT PRIMARY KEY,
  `donation_id` INT          NOT NULL,
  `file_path`   VARCHAR(255) NOT NULL,
  `is_primary`  TINYINT(1)   NOT NULL DEFAULT 0,
  `sort_order`  INT          NOT NULL DEFAULT 0,
  `created_at`  TIMESTAMP    DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT `fk_donation_images_donation`
    FOREIGN KEY (`donation_id`) REFERENCES `donations` (`id`) ON DELETE CASCADE,
  INDEX `idx_donation_images_did` (`donation_id`, `sort_order`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Non-destructive backfill of existing single image_url records
INSERT INTO `donation_images` (`donation_id`, `file_path`, `is_primary`, `sort_order`)
SELECT d.id, d.image_url, 1, 0
FROM `donations` d
WHERE d.image_url IS NOT NULL
  AND TRIM(d.image_url) <> ''
  AND NOT EXISTS (
    SELECT 1 FROM `donation_images` di WHERE di.donation_id = d.id
  );
