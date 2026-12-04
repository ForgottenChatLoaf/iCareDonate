-- Additive, idempotent migration for admin-controlled Requester Participation Approval
-- Keeps requester participation separate from account identity verification (`verification_status`).
-- Preserves all existing records and grandfathers already-onboarded requesters.

ALTER TABLE `users`
  ADD COLUMN IF NOT EXISTS `requester_status` ENUM('not_requested', 'pending_review', 'approved', 'rejected') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'not_requested' AFTER `verification_status`,
  ADD COLUMN IF NOT EXISTS `requester_reviewed_by` INT NULL AFTER `requester_status`,
  ADD COLUMN IF NOT EXISTS `requester_reviewed_at` DATETIME NULL AFTER `requester_reviewed_by`,
  ADD COLUMN IF NOT EXISTS `requester_reason` VARCHAR(255) COLLATE utf8mb4_unicode_ci NULL AFTER `requester_reviewed_at`;

-- Preserve existing active requester capability for already-onboarded accounts
UPDATE `users`
SET `requester_status` = 'approved'
WHERE `requester_status` = 'not_requested'
  AND (
    `role` = 'requester'
    OR (
      `phone` IS NOT NULL AND TRIM(`phone`) <> ''
      AND `city` IS NOT NULL AND TRIM(`city`) <> ''
      AND `barangay` IS NOT NULL AND TRIM(`barangay`) <> ''
    )
  );
