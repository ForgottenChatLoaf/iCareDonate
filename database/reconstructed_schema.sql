-- =============================================================================
-- iCareDonate — Authoritative Reconstructed Relational Database Schema
-- File: database/reconstructed_schema.sql
-- Generated deterministically from database/modules/ and database/seeds/
-- Compatibility: MySQL 8.0+, MariaDB 10.4+ (InnoDB engine, utf8mb4)
--
-- phpMyAdmin Import Instructions:
--   1. Create or select your target database (e.g. `icaredonate` or `icaredonate_test`)
--      with utf8mb4_unicode_ci collation.
--   2. Import this file directly. It does NOT hardcode `USE icaredonate;` so it
--      can be safely imported into both main and QA databases.
--
-- Note: Administrator accounts are NOT hardcoded with weak passwords here.
--       Provision local/QA administrators using setup_admin.php or the Admin Portal.
-- =============================================================================

SET NAMES utf8mb4;
SET FOREIGN_KEY_CHECKS = 0;

-- =============================================================================
-- Module: 02_account_management / 01_users.sql
-- Table: users (Authentication, Profiles, Admin Hierarchy & Preferences)
-- =============================================================================

CREATE TABLE IF NOT EXISTS `users` (
    `id`                   INT AUTO_INCREMENT PRIMARY KEY,
    `name`                 VARCHAR(255) NOT NULL,
    `first_name`           VARCHAR(100) NULL,
    `last_name`            VARCHAR(100) NULL,
    `email`                VARCHAR(255) NOT NULL UNIQUE,
    `password_hash`        VARCHAR(255) NOT NULL,
    `must_change_password` TINYINT(1)   NOT NULL DEFAULT 0,
    `phone`                VARCHAR(50)  NULL,
    `role`                 ENUM(
        'donor',
        'requester',
        'admin',
        'head_admin',
        'moderator',
        'superadmin',
        'donation_admin',
        'campaign_admin',
        'support_admin'
    ) NOT NULL DEFAULT 'donor',
    `status`               ENUM('active', 'pending_verification', 'suspended', 'banned') NOT NULL DEFAULT 'active',
    `status_reason`        TEXT         NULL,
    `city`                 VARCHAR(100) NULL,
    `barangay`             VARCHAR(100) NULL,
    `department`           VARCHAR(120) NULL,
    `province`             VARCHAR(100) NULL DEFAULT 'Metro Manila',
    `recognition_opt_in`   TINYINT(1)   NOT NULL DEFAULT 1,
    `created_at`           TIMESTAMP    DEFAULT CURRENT_TIMESTAMP,
    `updated_at`           TIMESTAMP    DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    `last_login_at`        DATETIME     NULL,
    INDEX `idx_users_email` (`email`),
    INDEX `idx_users_role` (`role`),
    INDEX `idx_users_status` (`status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =============================================================================
-- Module: 01_authentication / 01_user_sessions.sql
-- Table: user_sessions (Persistent Bearer Token Hashes)
-- =============================================================================

CREATE TABLE IF NOT EXISTS `user_sessions` (
    `id`         INT AUTO_INCREMENT PRIMARY KEY,
    `user_id`    INT         NOT NULL,
    `token`      VARCHAR(64) NOT NULL UNIQUE,
    `expires_at` DATETIME    NOT NULL,
    `created_at` TIMESTAMP   DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT `fk_user_sessions_user`
        FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
    INDEX `idx_sessions_token` (`token`),
    INDEX `idx_sessions_user_expires` (`user_id`, `expires_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =============================================================================
-- Module: 01_authentication / 02_password_resets.sql
-- Table: password_resets (Secure Single-Use Password Reset Token Hashes)
-- =============================================================================

CREATE TABLE IF NOT EXISTS `password_resets` (
    `id`         INT         NOT NULL AUTO_INCREMENT,
    `user_id`    INT         NOT NULL,
    `token_hash` VARCHAR(64) NOT NULL,
    `expires_at` DATETIME    NOT NULL,
    `used_at`    DATETIME    NULL DEFAULT NULL,
    `created_by` INT         NULL DEFAULT NULL,
    `created_at` TIMESTAMP   NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_password_resets_token_hash` (`token_hash`),
    KEY `idx_password_resets_user` (`user_id`),
    CONSTRAINT `fk_password_resets_user`
        FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =============================================================================
-- Module: 07_categories_and_resources / 01_categories.sql
-- Table: categories (Master Category Taxonomy)
-- =============================================================================

CREATE TABLE IF NOT EXISTS `categories` (
    `id`          INT AUTO_INCREMENT PRIMARY KEY,
    `name`        VARCHAR(100) NOT NULL UNIQUE,
    `slug`        VARCHAR(100) NOT NULL UNIQUE,
    `description` TEXT         NULL,
    `icon`        VARCHAR(50)  NULL DEFAULT 'package',
    `is_active`   TINYINT(1)   NOT NULL DEFAULT 1,
    `sort_order`  INT          NOT NULL DEFAULT 0,
    `created_at`  TIMESTAMP    DEFAULT CURRENT_TIMESTAMP,
    INDEX `idx_categories_slug` (`slug`),
    INDEX `idx_categories_active` (`is_active`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =============================================================================
-- Module: 07_categories_and_resources / 02_campaigns.sql
-- Table: campaigns (Community Donation Campaigns)
-- =============================================================================

CREATE TABLE IF NOT EXISTS `campaigns` (
    `id`              INT AUTO_INCREMENT PRIMARY KEY,
    `title`           VARCHAR(255) NOT NULL,
    `slug`            VARCHAR(255) NOT NULL UNIQUE,
    `description`     TEXT         NULL,
    `category_id`     INT          NULL,
    `category`        VARCHAR(100) NULL,
    `target_quantity` INT          NOT NULL DEFAULT 100,
    `target_unit`     VARCHAR(50)  NOT NULL DEFAULT 'items',
    `start_date`      DATE         NULL,
    `end_date`        DATE         NULL,
    `status`          ENUM('draft', 'active', 'completed', 'cancelled', 'archived') NOT NULL DEFAULT 'active',
    `created_by`      INT          NULL,
    `created_at`      TIMESTAMP    DEFAULT CURRENT_TIMESTAMP,
    `updated_at`      TIMESTAMP    DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT `fk_campaigns_category`
        FOREIGN KEY (`category_id`) REFERENCES `categories` (`id`) ON DELETE SET NULL,
    CONSTRAINT `fk_campaigns_creator`
        FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
    INDEX `idx_campaigns_status` (`status`),
    INDEX `idx_campaigns_dates` (`start_date`, `end_date`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =============================================================================
-- Module: 03_donations / 01_donations.sql
-- Table: donations (Item Listings Offered by Donors)
-- =============================================================================

CREATE TABLE IF NOT EXISTS `donations` (
    `id`                 INT AUTO_INCREMENT PRIMARY KEY,
    `donor_id`           INT          NOT NULL,
    `title`              VARCHAR(255) NOT NULL,
    `description`        TEXT         NULL,
    `category_id`        INT          NULL,
    `campaign_id`        INT          NULL,
    `category`           VARCHAR(100) NOT NULL DEFAULT 'other-essentials',
    `quantity`           INT          NOT NULL DEFAULT 1,
    `allocated_quantity` INT          NOT NULL DEFAULT 0,
    `unit`               VARCHAR(50)  NOT NULL DEFAULT 'items',
    `condition`          ENUM('new', 'like_new', 'good', 'fair', 'poor') NOT NULL DEFAULT 'good',
    `location`           VARCHAR(255) NULL,
    `barangay`           VARCHAR(100) NULL,
    `city`               VARCHAR(100) NULL,
    `handover_method`    ENUM('pickup', 'meetup', 'delivery') NOT NULL DEFAULT 'pickup',
    `status`             ENUM('pending', 'approved', 'claimed', 'completed', 'cancelled', 'rejected', 'archived') NOT NULL DEFAULT 'pending',
    `image_url`          VARCHAR(255) NULL,
    `rejection_reason`   TEXT         NULL,
    `archived_reason`    TEXT         NULL,
    `created_at`         TIMESTAMP    DEFAULT CURRENT_TIMESTAMP,
    `updated_at`         TIMESTAMP    DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT `fk_donations_donor`
        FOREIGN KEY (`donor_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
    CONSTRAINT `fk_donations_category`
        FOREIGN KEY (`category_id`) REFERENCES `categories` (`id`) ON DELETE SET NULL,
    CONSTRAINT `fk_donations_campaign`
        FOREIGN KEY (`campaign_id`) REFERENCES `campaigns` (`id`) ON DELETE SET NULL,
    INDEX `idx_donations_donor` (`donor_id`),
    INDEX `idx_donations_campaign` (`campaign_id`),
    INDEX `idx_donations_status` (`status`),
    INDEX `idx_donations_category` (`category`),
    INDEX `idx_donations_created` (`created_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =============================================================================
-- Module: 04_requests / 01_requests.sql
-- Table: requests (Beneficiary Assistance Requests)
-- =============================================================================

CREATE TABLE IF NOT EXISTS `requests` (
    `id`                 INT AUTO_INCREMENT PRIMARY KEY,
    `requester_id`       INT          NOT NULL,
    `donation_id`        INT          NULL,
    `item_title`         VARCHAR(255) NULL,
    `category`           VARCHAR(100) NULL,
    `message`            TEXT         NULL,
    `quantity`           INT          NOT NULL DEFAULT 1,
    `fulfilled_quantity` INT          NOT NULL DEFAULT 0,
    `unit`               VARCHAR(50)  NOT NULL DEFAULT 'items',
    `urgency`            ENUM('Low', 'Medium', 'High', 'Critical') NOT NULL DEFAULT 'Medium',
    `proof_type`         VARCHAR(100) NULL,
    `proof_file_path`    VARCHAR(255) NULL,
    `contact_number`     VARCHAR(50)  NULL,
    `barangay`           VARCHAR(100) NULL,
    `city`               VARCHAR(100) NULL,
    `complete_address`   TEXT         NULL,
    `status`             ENUM('pending', 'under_review', 'approved', 'completed', 'rejected', 'cancelled') NOT NULL DEFAULT 'pending',
    `rejection_reason`   TEXT         NULL,
    `created_at`         TIMESTAMP    DEFAULT CURRENT_TIMESTAMP,
    `updated_at`         TIMESTAMP    DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT `fk_requests_requester`
        FOREIGN KEY (`requester_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
    CONSTRAINT `fk_requests_donation`
        FOREIGN KEY (`donation_id`) REFERENCES `donations` (`id`) ON DELETE SET NULL,
    INDEX `idx_requests_requester` (`requester_id`),
    INDEX `idx_requests_donation` (`donation_id`),
    INDEX `idx_requests_status` (`status`),
    INDEX `idx_requests_created` (`created_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =============================================================================
-- Module: 05_matching / 01_donation_allocations.sql
-- Table: donation_allocations (Resource Matching & Allocation Lifecycle)
-- =============================================================================

CREATE TABLE IF NOT EXISTS `donation_allocations` (
    `id`                   INT AUTO_INCREMENT PRIMARY KEY,
    `donation_id`          INT           NOT NULL,
    `request_id`           INT           NOT NULL,
    `allocated_quantity`   INT           NOT NULL,
    `match_score`          DECIMAL(5,2)  NOT NULL DEFAULT 0.00,
    `match_classification` ENUM('Strong Match', 'Potential Match', 'Weak Match', 'Manual') NOT NULL DEFAULT 'Manual',
    `match_explanation`    TEXT          NULL,
    `status`               ENUM(
        'suggested',
        'pending_review',
        'approved',
        'preparing',
        'ready_for_handover',
        'completed',
        'cancelled',
        'rejected'
    ) NOT NULL DEFAULT 'pending_review',
    `approved_by`          INT           NULL,
    `rejection_reason`     TEXT          NULL,
    `notes`                TEXT          NULL,
    `completed_at`         DATETIME      NULL,
    `created_at`           TIMESTAMP     DEFAULT CURRENT_TIMESTAMP,
    `updated_at`           TIMESTAMP     DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT `fk_alloc_donation`
        FOREIGN KEY (`donation_id`) REFERENCES `donations` (`id`) ON DELETE RESTRICT,
    CONSTRAINT `fk_alloc_request`
        FOREIGN KEY (`request_id`) REFERENCES `requests` (`id`) ON DELETE RESTRICT,
    CONSTRAINT `fk_alloc_approver`
        FOREIGN KEY (`approved_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
    INDEX `idx_alloc_donation` (`donation_id`),
    INDEX `idx_alloc_request` (`request_id`),
    INDEX `idx_alloc_status` (`status`),
    INDEX `idx_alloc_created` (`created_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =============================================================================
-- Module: 05_matching / 02_resource_match_logs.sql
-- Table: resource_match_logs (Immutable Allocation Transition History)
-- =============================================================================

CREATE TABLE IF NOT EXISTS `resource_match_logs` (
    `id`              INT AUTO_INCREMENT PRIMARY KEY,
    `allocation_id`   INT         NULL,
    `donation_id`     INT         NOT NULL,
    `request_id`      INT         NOT NULL,
    `action`          VARCHAR(80) NOT NULL,
    `actor_id`        INT         NULL,
    `previous_status` VARCHAR(50) NULL,
    `new_status`      VARCHAR(50) NULL,
    `details`         TEXT        NULL,
    `created_at`      TIMESTAMP   DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT `fk_match_log_alloc`
        FOREIGN KEY (`allocation_id`) REFERENCES `donation_allocations` (`id`) ON DELETE SET NULL,
    CONSTRAINT `fk_match_log_donation`
        FOREIGN KEY (`donation_id`) REFERENCES `donations` (`id`) ON DELETE RESTRICT,
    CONSTRAINT `fk_match_log_request`
        FOREIGN KEY (`request_id`) REFERENCES `requests` (`id`) ON DELETE RESTRICT,
    CONSTRAINT `fk_match_log_actor`
        FOREIGN KEY (`actor_id`) REFERENCES `users` (`id`) ON DELETE SET NULL,
    INDEX `idx_match_log_alloc` (`allocation_id`),
    INDEX `idx_match_log_donation` (`donation_id`),
    INDEX `idx_match_log_request` (`request_id`),
    INDEX `idx_match_log_created` (`created_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =============================================================================
-- Module: 06_claims_and_transactions / 01_handovers_and_transactions.sql
-- Table: handovers & View: transactions
-- =============================================================================

CREATE TABLE IF NOT EXISTS `handovers` (
    `id`           INT AUTO_INCREMENT PRIMARY KEY,
    `request_id`   INT       NOT NULL,
    `donation_id`  INT       NOT NULL,
    `donor_id`     INT       NOT NULL,
    `requester_id` INT       NOT NULL,
    `status`       ENUM('scheduled', 'in_progress', 'completed', 'no_show', 'cancelled') NOT NULL DEFAULT 'scheduled',
    `scheduled_at` DATETIME  NULL,
    `completed_at` DATETIME  NULL,
    `notes`        TEXT      NULL,
    `confirmed_by` INT       NULL,
    `created_at`   TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    `updated_at`   TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT `fk_handovers_request`
        FOREIGN KEY (`request_id`) REFERENCES `requests` (`id`) ON DELETE CASCADE,
    CONSTRAINT `fk_handovers_donation`
        FOREIGN KEY (`donation_id`) REFERENCES `donations` (`id`) ON DELETE CASCADE,
    CONSTRAINT `fk_handovers_donor`
        FOREIGN KEY (`donor_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
    CONSTRAINT `fk_handovers_requester`
        FOREIGN KEY (`requester_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
    CONSTRAINT `fk_handovers_confirmed_by`
        FOREIGN KEY (`confirmed_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
    INDEX `idx_handovers_status` (`status`),
    INDEX `idx_handovers_request` (`request_id`),
    INDEX `idx_handovers_donation` (`donation_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Compatibility View: alias 'transactions' to 'handovers'
CREATE OR REPLACE VIEW `transactions` AS SELECT * FROM `handovers`;

-- =============================================================================
-- Module: 08_notifications / 01_notifications.sql
-- Table: notifications (User and System Alert Messages)
-- =============================================================================

CREATE TABLE IF NOT EXISTS `notifications` (
    `id`           INT AUTO_INCREMENT PRIMARY KEY,
    `user_id`      INT          NOT NULL,
    `type`         VARCHAR(50)  NOT NULL DEFAULT 'system',
    `title`        VARCHAR(255) NOT NULL,
    `message`      TEXT         NOT NULL,
    `is_read`      TINYINT(1)   NOT NULL DEFAULT 0,
    `related_type` VARCHAR(50)  NULL,
    `related_id`   INT          NULL,
    `created_at`   TIMESTAMP    DEFAULT CURRENT_TIMESTAMP,
    `updated_at`   TIMESTAMP    DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT `fk_notifications_user`
        FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
    INDEX `idx_notifications_user_read` (`user_id`, `is_read`),
    INDEX `idx_notifications_created` (`created_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =============================================================================
-- Module: 09_contact_and_support / 01_support_tickets.sql
-- Table: support_tickets (Public & User Support Inquiries)
-- =============================================================================

CREATE TABLE IF NOT EXISTS `support_tickets` (
    `id`          INT AUTO_INCREMENT PRIMARY KEY,
    `user_id`     INT          NULL,
    `name`        VARCHAR(255) NOT NULL,
    `email`       VARCHAR(255) NOT NULL,
    `subject`     VARCHAR(255) NOT NULL,
    `category`    VARCHAR(100) NOT NULL DEFAULT 'general',
    `message`     TEXT         NOT NULL,
    `status`      ENUM('open', 'in_progress', 'resolved', 'closed') NOT NULL DEFAULT 'open',
    `priority`    ENUM('low', 'medium', 'high', 'urgent') NOT NULL DEFAULT 'medium',
    `admin_reply` TEXT         NULL,
    `created_at`  TIMESTAMP    DEFAULT CURRENT_TIMESTAMP,
    `updated_at`  TIMESTAMP    DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT `fk_support_tickets_user`
        FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL,
    INDEX `idx_tickets_user` (`user_id`),
    INDEX `idx_tickets_status` (`status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =============================================================================
-- Module: 09_contact_and_support / 02_support_conversations.sql
-- Tables: support_conversations & support_messages (Internal Support Inbox)
-- =============================================================================

CREATE TABLE IF NOT EXISTS `support_conversations` (
    `id`                INT          NOT NULL AUTO_INCREMENT,
    `user_id`           INT          NOT NULL,
    `assigned_admin_id` INT          NULL DEFAULT NULL,
    `subject`           VARCHAR(255) NOT NULL,
    `category`          VARCHAR(100) NOT NULL DEFAULT 'general',
    `donation_id`       INT          NULL DEFAULT NULL,
    `request_id`        INT          NULL DEFAULT NULL,
    `status`            ENUM('open', 'waiting_support', 'waiting_user', 'resolved', 'closed') NOT NULL DEFAULT 'open',
    `priority`          ENUM('low', 'medium', 'high', 'urgent') NOT NULL DEFAULT 'medium',
    `escalated_to_role` VARCHAR(50)  NULL DEFAULT NULL,
    `created_at`        TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at`        TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    `resolved_at`       DATETIME     NULL DEFAULT NULL,
    `closed_at`         DATETIME     NULL DEFAULT NULL,
    PRIMARY KEY (`id`),
    KEY `idx_sc_user_status` (`user_id`, `status`),
    KEY `idx_sc_assigned` (`assigned_admin_id`),
    KEY `idx_sc_donation` (`donation_id`),
    KEY `idx_sc_request` (`request_id`),
    CONSTRAINT `fk_sc_user`
        FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
    CONSTRAINT `fk_sc_assigned`
        FOREIGN KEY (`assigned_admin_id`) REFERENCES `users` (`id`) ON DELETE SET NULL,
    CONSTRAINT `fk_sc_donation`
        FOREIGN KEY (`donation_id`) REFERENCES `donations` (`id`) ON DELETE SET NULL,
    CONSTRAINT `fk_sc_request`
        FOREIGN KEY (`request_id`) REFERENCES `requests` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `support_messages` (
    `id`               INT       NOT NULL AUTO_INCREMENT,
    `conversation_id`  INT       NOT NULL,
    `sender_id`        INT       NOT NULL,
    `sender_type`      ENUM('user', 'support_admin', 'admin', 'system') NOT NULL DEFAULT 'user',
    `message`          TEXT      NOT NULL,
    `is_internal_note` TINYINT(1) NOT NULL DEFAULT 0,
    `is_read`          TINYINT(1) NOT NULL DEFAULT 0,
    `read_at`          DATETIME  NULL DEFAULT NULL,
    `created_at`       TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    KEY `idx_sm_conv_created` (`conversation_id`, `created_at`),
    KEY `idx_sm_sender` (`sender_id`),
    CONSTRAINT `fk_sm_conversation`
        FOREIGN KEY (`conversation_id`) REFERENCES `support_conversations` (`id`) ON DELETE CASCADE,
    CONSTRAINT `fk_sm_sender`
        FOREIGN KEY (`sender_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =============================================================================
-- Module: 02_account_management / 02_achievements.sql
-- Tables: achievements & user_achievements (Verified Participation Milestones)
-- =============================================================================

CREATE TABLE IF NOT EXISTS `achievements` (
    `id`                 INT AUTO_INCREMENT PRIMARY KEY,
    `slug`               VARCHAR(80)  NOT NULL UNIQUE,
    `title`              VARCHAR(120) NOT NULL,
    `description`        VARCHAR(255) NOT NULL,
    `icon`               VARCHAR(50)  NOT NULL DEFAULT 'award',
    `badge_color`        VARCHAR(30)  NOT NULL DEFAULT '#1F4FA3',
    `criteria_type`      VARCHAR(60)  NOT NULL,
    `criteria_threshold` INT          NOT NULL DEFAULT 1,
    `is_active`          TINYINT(1)   NOT NULL DEFAULT 1,
    `created_at`         TIMESTAMP    DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `user_achievements` (
    `id`             INT AUTO_INCREMENT PRIMARY KEY,
    `user_id`        INT          NOT NULL,
    `achievement_id` INT          NOT NULL,
    `earned_reason`  VARCHAR(255) NOT NULL,
    `earned_at`      TIMESTAMP    DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY `uq_user_achievement` (`user_id`, `achievement_id`),
    CONSTRAINT `fk_ua_user`
        FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
    CONSTRAINT `fk_ua_achievement`
        FOREIGN KEY (`achievement_id`) REFERENCES `achievements` (`id`) ON DELETE CASCADE,
    INDEX `idx_ua_user` (`user_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =============================================================================
-- Module: 12_admin_and_permissions / 01_faqs_and_interviews.sql
-- Tables: faqs (Platform Content) & interviews (Beneficiary Verification)
-- =============================================================================

CREATE TABLE IF NOT EXISTS `faqs` (
    `id`         INT AUTO_INCREMENT PRIMARY KEY,
    `category`   VARCHAR(100) NOT NULL DEFAULT 'general',
    `question`   VARCHAR(255) NOT NULL,
    `answer`     TEXT         NOT NULL,
    `sort_order` INT          NOT NULL DEFAULT 0,
    `is_active`  TINYINT(1)   NOT NULL DEFAULT 1,
    `created_at` TIMESTAMP    DEFAULT CURRENT_TIMESTAMP,
    INDEX `idx_faqs_active` (`is_active`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `interviews` (
    `id`           INT AUTO_INCREMENT PRIMARY KEY,
    `requester_id` INT       NOT NULL,
    `admin_id`     INT       NULL,
    `scheduled_at` DATETIME  NULL,
    `status`       ENUM('pending', 'scheduled', 'completed', 'cancelled') NOT NULL DEFAULT 'pending',
    `notes`        TEXT      NULL,
    `created_at`   TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT `fk_interviews_requester`
        FOREIGN KEY (`requester_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
    CONSTRAINT `fk_interviews_admin`
        FOREIGN KEY (`admin_id`) REFERENCES `users` (`id`) ON DELETE SET NULL,
    INDEX `idx_interviews_status` (`status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =============================================================================
-- Module: 13_audit_and_activity_logs / 01_audit_logs.sql
-- Table: audit_logs (Persistent Compliance Trail for Administrative Actions)
-- =============================================================================

CREATE TABLE IF NOT EXISTS `audit_logs` (
    `id`          INT AUTO_INCREMENT PRIMARY KEY,
    `action`      VARCHAR(100) NOT NULL,
    `actor_id`    INT          NULL,
    `actor_name`  VARCHAR(255) NOT NULL DEFAULT 'Administrator',
    `actor_role`  VARCHAR(50)  NOT NULL DEFAULT 'admin',
    `target_type` VARCHAR(50)  NOT NULL,
    `target_id`   INT          NULL,
    `details`     TEXT         NULL,
    `reason`      TEXT         NULL,
    `ip_address`  VARCHAR(45)  NULL DEFAULT '127.0.0.1',
    `created_at`  TIMESTAMP    DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT `fk_audit_logs_actor`
        FOREIGN KEY (`actor_id`) REFERENCES `users` (`id`) ON DELETE SET NULL,
    INDEX `idx_audit_logs_action` (`action`),
    INDEX `idx_audit_logs_actor` (`actor_id`),
    INDEX `idx_audit_logs_target` (`target_type`, `target_id`),
    INDEX `idx_audit_logs_created` (`created_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =============================================================================
-- Seed: 01_system_categories.sql
-- Master Category Taxonomy (Legitimate System Configuration)
-- =============================================================================

INSERT INTO `categories` (`name`, `slug`, `description`, `icon`, `is_active`, `sort_order`)
VALUES
    ('Food & Groceries',          'food-groceries',      'Non-perishable food, canned goods, rice packs, and basic groceries.',            'utensils',     1, 1),
    ('School Supplies',           'school-supplies',     'Backpacks, notebooks, pens, pencils, and educational kits for students.',        'book-open',    1, 2),
    ('Clothing & Shoes',          'clothing-shoes',      'Clean clothing, jackets, work boots, school uniforms, and wearable items.',      'shirt',        1, 3),
    ('Medical & First Aid',       'medical-first-aid',   'First aid kits, antiseptic supplies, basic healthcare goods, and OTC items.',     'heart-pulse',  1, 4),
    ('Household Essentials',      'household-goods',     'Kitchen utensils, beddings, clean blankets, emergency flashlights, and tools.', 'home',         1, 5),
    ('Books & Educational',       'books-educational',   'Curriculum textbooks, dictionaries, storybooks, and literacy materials.',       'book',         1, 6),
    ('Toys & Children',           'toys-games',          'Developmental toys, games, and infant supplies for displaced families.',        'smile',        1, 7),
    ('Electronics & Devices',     'electronics-gadgets', 'Study lamps, radios, power banks, and functional student devices.',             'cpu',          1, 8),
    ('Emergency Disaster Relief', 'other-essentials',    'Hygiene care packs, water containers, tarps, and urgent relief items.',         'shield-alert', 1, 9)
ON DUPLICATE KEY UPDATE
    `description` = VALUES(`description`),
    `is_active`   = VALUES(`is_active`),
    `sort_order`  = VALUES(`sort_order`);

-- =============================================================================
-- Seed: 02_system_achievements.sql
-- Verified Participation Milestone Definitions (No Fake User Awards)
-- =============================================================================

INSERT INTO `achievements` (`slug`, `title`, `description`, `icon`, `badge_color`, `criteria_type`, `criteria_threshold`, `is_active`)
VALUES
    ('first-contribution',     'First Contribution',     'Completed your first verified donation.',                         'heart',       '#1F4FA3', 'verified_donations',    1,  1),
    ('community-helper',       'Community Helper',       'Completed 3 or more verified donations for community families.',  'users',       '#0F766E', 'verified_donations',    3,  1),
    ('first-successful-match', 'First Successful Match', 'Had a donation successfully allocated and delivered to a need.',  'check-circle','#15803D', 'completed_allocations', 1,  1),
    ('consistent-contributor', 'Consistent Contributor', 'Maintained verified contributions across multiple months.',       'calendar',    '#7E22CE', 'active_months',         2,  1),
    ('campaign-supporter',     'Campaign Supporter',     'Contributed verified resources to an active community campaign.', 'flag',        '#D97706', 'campaign_donations',    1,  1),
    ('community-champion',     'Community Champion',     'Reached 10 verified completed donations on iCareDonate.',         'award',       '#B45309', 'verified_donations',    10, 1)
ON DUPLICATE KEY UPDATE
    `title`              = VALUES(`title`),
    `description`        = VALUES(`description`),
    `criteria_threshold` = VALUES(`criteria_threshold`),
    `is_active`          = VALUES(`is_active`);

-- =============================================================================
-- Seed: 03_system_init_audit.sql
-- System Initialization Audit Entry
-- =============================================================================

INSERT INTO `audit_logs` (`action`, `actor_id`, `actor_name`, `actor_role`, `target_type`, `target_id`, `details`, `reason`, `ip_address`, `created_at`)
SELECT 'SYSTEM_INITIALIZATION', NULL, 'System', 'system', 'system', 1,
       'Clean-slate relational schema initialized with category taxonomy and achievement definitions.', 'Schema reconstruction', '127.0.0.1', NOW()
WHERE NOT EXISTS (SELECT 1 FROM `audit_logs` WHERE `action` = 'SYSTEM_INITIALIZATION');


SET FOREIGN_KEY_CHECKS = 1;
