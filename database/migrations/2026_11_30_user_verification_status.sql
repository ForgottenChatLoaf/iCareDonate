-- Idempotent Migration: Admin-Reviewed Account Verification Status
-- Database: icaredonate
-- Keeps existing accounts as 'unverified' (never auto-verifies by age or activity).

ALTER TABLE `users`
  ADD COLUMN IF NOT EXISTS `verification_status` ENUM('unverified', 'pending_review', 'verified', 'rejected') NOT NULL DEFAULT 'unverified' AFTER `status_reason`,
  ADD COLUMN IF NOT EXISTS `verified_by` INT NULL AFTER `verification_status`,
  ADD COLUMN IF NOT EXISTS `verified_at` DATETIME NULL AFTER `verified_by`,
  ADD COLUMN IF NOT EXISTS `verification_reason` VARCHAR(255) NULL AFTER `verified_at`;
