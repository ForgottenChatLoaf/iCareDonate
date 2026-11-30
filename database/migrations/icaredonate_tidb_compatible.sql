-- iCareDonate TiDB Cloud Compatible Export
-- Generated from original phpMyAdmin export without modifying original data or constraints.

-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: Nov 30, 2026 at 04:58 PM
-- Server version: 10.4.32-MariaDB
-- PHP Version: 8.4.27

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET NAMES utf8mb4 */;

--
-- Database: `icaredonate`
--

-- --------------------------------------------------------

--
-- Table structure for table `achievements`
--

CREATE TABLE `achievements` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `slug` varchar(80) NOT NULL,
  `title` varchar(120) NOT NULL,
  `description` varchar(255) NOT NULL,
  `icon` varchar(50) NOT NULL DEFAULT 'award',
  `badge_color` varchar(30) NOT NULL DEFAULT '#1F4FA3',
  `criteria_type` varchar(60) NOT NULL,
  `criteria_threshold` int(11) NOT NULL DEFAULT 1,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `slug` (`slug`)
) ENGINE=InnoDB AUTO_INCREMENT=7 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `achievements`
--

INSERT INTO `achievements` (`id`, `slug`, `title`, `description`, `icon`, `badge_color`, `criteria_type`, `criteria_threshold`, `is_active`, `created_at`) VALUES
(1, 'first-contribution', 'First Contribution', 'Completed your first verified donation.', 'heart', '#1F4FA3', 'verified_donations', 1, 1, '2026-11-30 07:01:59'),
(2, 'community-helper', 'Community Helper', 'Completed 3 or more verified donations for community families.', 'users', '#0F766E', 'verified_donations', 3, 1, '2026-11-30 07:01:59'),
(3, 'first-successful-match', 'First Successful Match', 'Had a donation successfully allocated and delivered to a need.', 'check-circle', '#15803D', 'completed_allocations', 1, 1, '2026-11-30 07:01:59'),
(4, 'consistent-contributor', 'Consistent Contributor', 'Maintained verified contributions across multiple months.', 'calendar', '#7E22CE', 'active_months', 2, 1, '2026-11-30 07:01:59'),
(5, 'campaign-supporter', 'Campaign Supporter', 'Contributed verified resources to an active community campaign.', 'flag', '#D97706', 'campaign_donations', 1, 1, '2026-11-30 07:01:59'),
(6, 'community-champion', 'Community Champion', 'Reached 10 verified completed donations on iCareDonate.', 'award', '#B45309', 'verified_donations', 10, 1, '2026-11-30 07:01:59');

-- --------------------------------------------------------

--
-- Table structure for table `audit_logs`
--

CREATE TABLE `audit_logs` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `action` varchar(100) NOT NULL,
  `actor_id` int(11) DEFAULT NULL,
  `actor_name` varchar(255) NOT NULL DEFAULT 'Administrator',
  `actor_role` varchar(50) NOT NULL DEFAULT 'admin',
  `target_type` varchar(50) NOT NULL,
  `target_id` int(11) DEFAULT NULL,
  `details` text DEFAULT NULL,
  `reason` text DEFAULT NULL,
  `ip_address` varchar(45) DEFAULT '127.0.0.1',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_audit_logs_action` (`action`),
  KEY `idx_audit_logs_actor` (`actor_id`),
  KEY `idx_audit_logs_target` (`target_type`,`target_id`),
  KEY `idx_audit_logs_created` (`created_at`)
) ENGINE=InnoDB AUTO_INCREMENT=9 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `audit_logs`
--

INSERT INTO `audit_logs` (`id`, `action`, `actor_id`, `actor_name`, `actor_role`, `target_type`, `target_id`, `details`, `reason`, `ip_address`, `created_at`) VALUES
(1, 'SYSTEM_INITIALIZATION', NULL, 'System', 'system', 'system', 1, 'Clean-slate relational schema initialized with category taxonomy and achievement definitions.', 'Schema reconstruction', '127.0.0.1', '2026-11-30 07:01:59'),
(2, 'DONATION_ARCHIVED', 2, 'Donation Administrator', 'admin', 'donation', 1, 'Archived listing Elementary Notebooks and Pencil Sets', 'Initial local catalog listing — kept unpublished until product images are uploaded.', '::1', '2026-11-30 12:20:33'),
(3, 'DONATION_ARCHIVED', 2, 'Donation Administrator', 'admin', 'donation', 2, 'Archived listing Clean Everyday T-Shirts and Shorts Bundle', 'Initial local catalog listing — kept unpublished until product images are uploaded.', '::1', '2026-11-30 12:20:48'),
(4, 'DONATION_ARCHIVED', 2, 'Donation Administrator', 'admin', 'donation', 3, 'Archived listing Rice and Canned Goods Family Pack', 'Initial local catalog listing — kept unpublished until product images are uploaded.', '::1', '2026-11-30 12:20:48'),
(5, 'DONATION_ARCHIVED', 2, 'Donation Administrator', 'admin', 'donation', 4, 'Archived listing High School Science and Math Reference Books', 'Initial local catalog listing — kept unpublished until product images are uploaded.', '::1', '2026-11-30 12:20:48'),
(6, 'DONATION_ARCHIVED', 2, 'Donation Administrator', 'admin', 'donation', 5, 'Archived listing Household Cleaning and Sanitation Supplies', 'Initial local catalog listing — kept unpublished until product images are uploaded.', '::1', '2026-11-30 12:20:48'),
(7, 'USER_VERIFICATION_UPDATED', 4, 'Platform Moderator', 'admin', 'user', 7, 'Updated account verification for Marco Reyes from unverified to verified', 'Acceptance test', '::1', '2026-11-30 14:19:50'),
(8, 'USER_VERIFICATION_UPDATED', 4, 'Platform Moderator', 'admin', 'user', 7, 'Updated account verification for Marco Reyes from verified to unverified', 'Restored after acceptance test', '::1', '2026-11-30 14:19:51');

-- --------------------------------------------------------

--
-- Table structure for table `campaigns`
--

CREATE TABLE `campaigns` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `title` varchar(255) NOT NULL,
  `slug` varchar(255) NOT NULL,
  `description` text DEFAULT NULL,
  `category_id` int(11) DEFAULT NULL,
  `category` varchar(100) DEFAULT NULL,
  `target_quantity` int(11) NOT NULL DEFAULT 100,
  `target_unit` varchar(50) NOT NULL DEFAULT 'items',
  `start_date` date DEFAULT NULL,
  `end_date` date DEFAULT NULL,
  `status` enum('draft','active','completed','cancelled','archived') NOT NULL DEFAULT 'active',
  `created_by` int(11) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `slug` (`slug`),
  KEY `fk_campaigns_category` (`category_id`),
  KEY `fk_campaigns_creator` (`created_by`),
  KEY `idx_campaigns_status` (`status`),
  KEY `idx_campaigns_dates` (`start_date`,`end_date`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `categories`
--

CREATE TABLE `categories` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `name` varchar(100) NOT NULL,
  `slug` varchar(100) NOT NULL,
  `description` text DEFAULT NULL,
  `icon` varchar(50) DEFAULT 'package',
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `sort_order` int(11) NOT NULL DEFAULT 0,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `name` (`name`),
  UNIQUE KEY `slug` (`slug`),
  KEY `idx_categories_slug` (`slug`),
  KEY `idx_categories_active` (`is_active`)
) ENGINE=InnoDB AUTO_INCREMENT=10 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `categories`
--

INSERT INTO `categories` (`id`, `name`, `slug`, `description`, `icon`, `is_active`, `sort_order`, `created_at`) VALUES
(1, 'Food & Groceries', 'food-groceries', 'Non-perishable food, canned goods, rice packs, and basic groceries.', 'utensils', 1, 1, '2026-11-30 07:01:59'),
(2, 'School Supplies', 'school-supplies', 'Backpacks, notebooks, pens, pencils, and educational kits for students.', 'book-open', 1, 2, '2026-11-30 07:01:59'),
(3, 'Clothing & Shoes', 'clothing-shoes', 'Clean clothing, jackets, work boots, school uniforms, and wearable items.', 'shirt', 1, 3, '2026-11-30 07:01:59'),
(4, 'Medical & First Aid', 'medical-first-aid', 'First aid kits, antiseptic supplies, basic healthcare goods, and OTC items.', 'heart-pulse', 1, 4, '2026-11-30 07:01:59'),
(5, 'Household Essentials', 'household-goods', 'Kitchen utensils, beddings, clean blankets, emergency flashlights, and tools.', 'home', 1, 5, '2026-11-30 07:01:59'),
(6, 'Books & Educational', 'books-educational', 'Curriculum textbooks, dictionaries, storybooks, and literacy materials.', 'book', 1, 6, '2026-11-30 07:01:59'),
(7, 'Toys & Children', 'toys-games', 'Developmental toys, games, and infant supplies for displaced families.', 'smile', 1, 7, '2026-11-30 07:01:59'),
(8, 'Electronics & Devices', 'electronics-gadgets', 'Study lamps, radios, power banks, and functional student devices.', 'cpu', 1, 8, '2026-11-30 07:01:59'),
(9, 'Emergency Disaster Relief', 'other-essentials', 'Hygiene care packs, water containers, tarps, and urgent relief items.', 'shield-alert', 1, 9, '2026-11-30 07:01:59');

-- --------------------------------------------------------

--
-- Table structure for table `donations`
--

CREATE TABLE `donations` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `donor_id` int(11) NOT NULL,
  `title` varchar(255) NOT NULL,
  `description` text DEFAULT NULL,
  `category_id` int(11) DEFAULT NULL,
  `campaign_id` int(11) DEFAULT NULL,
  `category` varchar(100) NOT NULL DEFAULT 'other-essentials',
  `quantity` int(11) NOT NULL DEFAULT 1,
  `allocated_quantity` int(11) NOT NULL DEFAULT 0,
  `unit` varchar(50) NOT NULL DEFAULT 'items',
  `condition` enum('new','like_new','good','fair','poor') NOT NULL DEFAULT 'good',
  `location` varchar(255) DEFAULT NULL,
  `barangay` varchar(100) DEFAULT NULL,
  `city` varchar(100) DEFAULT NULL,
  `handover_method` enum('pickup','meetup','delivery') NOT NULL DEFAULT 'pickup',
  `expiry_type` enum('non_perishable','has_expiry','limited_shelf_life') NOT NULL DEFAULT 'non_perishable',
  `expiry_date` date DEFAULT NULL,
  `shelf_life_note` varchar(160) DEFAULT NULL,
  `status` enum('pending','approved','claimed','completed','cancelled','rejected','archived') NOT NULL DEFAULT 'pending',
  `image_url` varchar(255) DEFAULT NULL,
  `rejection_reason` text DEFAULT NULL,
  `archived_reason` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `fk_donations_category` (`category_id`),
  KEY `idx_donations_donor` (`donor_id`),
  KEY `idx_donations_campaign` (`campaign_id`),
  KEY `idx_donations_status` (`status`),
  KEY `idx_donations_category` (`category`),
  KEY `idx_donations_created` (`created_at`)
) ENGINE=InnoDB AUTO_INCREMENT=7 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `donations`
--

INSERT INTO `donations` (`id`, `donor_id`, `title`, `description`, `category_id`, `campaign_id`, `category`, `quantity`, `allocated_quantity`, `unit`, `condition`, `location`, `barangay`, `city`, `handover_method`, `expiry_type`, `expiry_date`, `shelf_life_note`, `status`, `image_url`, `rejection_reason`, `archived_reason`, `created_at`, `updated_at`) VALUES
(1, 7, 'Elementary Backpacks and Notebook Sets', 'Clean school backpacks with ruled notebooks and pencils for elementary learners.', NULL, NULL, 'school-supplies', 10, 0, 'sets', 'new', 'Loyola Heights, Quezon City', 'Loyola Heights', 'Quezon City', 'pickup', 'non_perishable', NULL, NULL, 'archived', 'assets/images/items/backpacks-notebooks.jpg', NULL, 'Initial local catalog listing — kept unpublished until product images are uploaded.', '2026-11-30 12:20:33', '2026-11-30 14:43:07'),
(2, 7, 'Rain Jackets and Everyday Shoes Bundle', 'Gently used waterproof rain jackets and clean everyday shoes for youth and adults.', NULL, NULL, 'clothing-shoes', 6, 0, 'packs', 'like_new', 'San Roque, Marikina City', 'San Roque', 'Marikina City', 'meetup', 'non_perishable', NULL, NULL, 'approved', 'assets/images/items/rain-jackets-shoes.jpg', NULL, 'Initial local catalog listing — kept unpublished until product images are uploaded.', '2026-11-30 12:20:48', '2026-11-30 13:58:12'),
(3, 7, 'Rice and Canned Goods Family Pack', 'Five sealed family grocery packs containing 5 kg of milled rice and assorted canned sardines and corned beef.', NULL, NULL, 'food-groceries', 5, 0, 'packs', 'new', 'Pinyahan, Quezon City', 'Pinyahan', 'Quezon City', 'pickup', 'has_expiry', '2027-06-30', NULL, 'approved', 'assets/images/items/rice-canned-goods.jpg', NULL, 'Initial local catalog listing — kept unpublished until product images are uploaded.', '2026-11-30 12:20:48', '2026-11-30 13:58:12'),
(4, 7, 'High School Science and Math Reference Books', 'Eight intact high school textbooks covering general science, algebra, geometry, and English grammar.', NULL, NULL, 'books-educational', 8, 0, 'pcs', 'good', 'Kapitolyo, Pasig City', 'Kapitolyo', 'Pasig City', 'pickup', 'non_perishable', NULL, NULL, 'approved', 'assets/images/items/science-math-books.jpg', NULL, 'Initial local catalog listing — kept unpublished until product images are uploaded.', '2026-11-30 12:20:48', '2026-11-30 13:58:12'),
(5, 7, 'Stainless Cookware and Kettle Set', 'Clean stainless steel cooking pots and electric kettle for household kitchen use.', NULL, NULL, 'household-goods', 4, 0, 'sets', 'new', 'Plainview, Mandaluyong City', 'Plainview', 'Mandaluyong City', 'delivery', 'non_perishable', NULL, NULL, 'approved', 'assets/images/items/cookware-kettle.jpg', NULL, 'Initial local catalog listing — kept unpublished until product images are uploaded.', '2026-11-30 12:20:48', '2026-11-30 13:58:12'),
(6, 7, 'Family Hygiene and First Aid Kits', 'Five sealed personal hygiene and basic first aid kits containing bath soap, toothbrushes, alcohol, and adhesive bandages.', NULL, NULL, 'medical-first-aid', 5, 0, 'sets', 'new', 'Loyola Heights, Quezon City', 'Loyola Heights', 'Quezon City', 'pickup', 'limited_shelf_life', NULL, 'Antiseptics valid through 2027', 'pending', 'assets/images/items/first-aid-kits.jpg', NULL, NULL, '2026-11-30 12:20:48', '2026-11-30 13:59:20');

-- --------------------------------------------------------

--
-- Table structure for table `donation_allocations`
--

CREATE TABLE `donation_allocations` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `donation_id` int(11) NOT NULL,
  `request_id` int(11) NOT NULL,
  `allocated_quantity` int(11) NOT NULL,
  `match_score` decimal(5,2) NOT NULL DEFAULT 0.00,
  `match_classification` enum('Strong Match','Potential Match','Weak Match','Manual') NOT NULL DEFAULT 'Manual',
  `match_explanation` text DEFAULT NULL,
  `status` enum('suggested','pending_review','approved','preparing','ready_for_handover','completed','cancelled','rejected') NOT NULL DEFAULT 'pending_review',
  `approved_by` int(11) DEFAULT NULL,
  `rejection_reason` text DEFAULT NULL,
  `notes` text DEFAULT NULL,
  `completed_at` datetime DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `fk_alloc_approver` (`approved_by`),
  KEY `idx_alloc_donation` (`donation_id`),
  KEY `idx_alloc_request` (`request_id`),
  KEY `idx_alloc_status` (`status`),
  KEY `idx_alloc_created` (`created_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `donation_images`
--

CREATE TABLE `donation_images` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `donation_id` int(11) NOT NULL,
  `file_path` varchar(255) NOT NULL,
  `is_primary` tinyint(1) NOT NULL DEFAULT 0,
  `sort_order` int(11) NOT NULL DEFAULT 0,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_donation_images_did` (`donation_id`,`sort_order`)
) ENGINE=InnoDB AUTO_INCREMENT=11 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `donation_images`
--

INSERT INTO `donation_images` (`id`, `donation_id`, `file_path`, `is_primary`, `sort_order`, `created_at`) VALUES
(2, 1, 'assets/images/items/backpacks-notebooks.jpg', 1, 0, '2026-11-30 13:58:12'),
(3, 2, 'assets/images/items/rain-jackets-shoes.jpg', 1, 0, '2026-11-30 13:58:12'),
(4, 3, 'assets/images/items/rice-canned-goods.jpg', 1, 0, '2026-11-30 13:58:12'),
(5, 4, 'assets/images/items/science-math-books.jpg', 1, 0, '2026-11-30 13:58:12'),
(6, 5, 'assets/images/items/cookware-kettle.jpg', 1, 0, '2026-11-30 13:58:12'),
(7, 6, 'assets/images/items/first-aid-kits.jpg', 1, 1, '2026-11-30 13:58:12');

-- --------------------------------------------------------

--
-- Table structure for table `faqs`
--

CREATE TABLE `faqs` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `category` varchar(100) NOT NULL DEFAULT 'general',
  `question` varchar(255) NOT NULL,
  `answer` text NOT NULL,
  `sort_order` int(11) NOT NULL DEFAULT 0,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_faqs_active` (`is_active`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `handovers`
--

CREATE TABLE `handovers` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `request_id` int(11) NOT NULL,
  `donation_id` int(11) NOT NULL,
  `donor_id` int(11) NOT NULL,
  `requester_id` int(11) NOT NULL,
  `status` enum('scheduled','in_progress','completed','no_show','cancelled') NOT NULL DEFAULT 'scheduled',
  `scheduled_at` datetime DEFAULT NULL,
  `completed_at` datetime DEFAULT NULL,
  `notes` text DEFAULT NULL,
  `confirmed_by` int(11) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `fk_handovers_donor` (`donor_id`),
  KEY `fk_handovers_requester` (`requester_id`),
  KEY `fk_handovers_confirmed_by` (`confirmed_by`),
  KEY `idx_handovers_status` (`status`),
  KEY `idx_handovers_request` (`request_id`),
  KEY `idx_handovers_donation` (`donation_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `interviews`
--

CREATE TABLE `interviews` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `requester_id` int(11) NOT NULL,
  `admin_id` int(11) DEFAULT NULL,
  `scheduled_at` datetime DEFAULT NULL,
  `status` enum('pending','scheduled','completed','cancelled') NOT NULL DEFAULT 'pending',
  `notes` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `fk_interviews_requester` (`requester_id`),
  KEY `fk_interviews_admin` (`admin_id`),
  KEY `idx_interviews_status` (`status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `notifications`
--

CREATE TABLE `notifications` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `user_id` int(11) NOT NULL,
  `type` varchar(50) NOT NULL DEFAULT 'system',
  `title` varchar(255) NOT NULL,
  `message` text NOT NULL,
  `is_read` tinyint(1) NOT NULL DEFAULT 0,
  `related_type` varchar(50) DEFAULT NULL,
  `related_id` int(11) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_notifications_user_read` (`user_id`,`is_read`),
  KEY `idx_notifications_created` (`created_at`)
) ENGINE=InnoDB AUTO_INCREMENT=9 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `notifications`
--

INSERT INTO `notifications` (`id`, `user_id`, `type`, `title`, `message`, `is_read`, `related_type`, `related_id`, `created_at`, `updated_at`) VALUES
(1, 7, 'donation', 'Donation Listing Submitted', 'Your donation listing for \"Elementary Notebooks and Pencil Sets\" (#1) was submitted and is pending verification by community coordinators.', 1, NULL, NULL, '2026-11-30 12:20:33', '2026-11-30 13:29:20'),
(2, 7, 'donation', 'Donation Listing Submitted', 'Your donation listing for \"Clean Everyday T-Shirts and Shorts Bundle\" (#2) was submitted and is pending verification by community coordinators.', 1, NULL, NULL, '2026-11-30 12:20:48', '2026-11-30 13:29:20'),
(3, 7, 'donation', 'Donation Listing Submitted', 'Your donation listing for \"Rice and Canned Goods Family Pack\" (#3) was submitted and is pending verification by community coordinators.', 1, NULL, NULL, '2026-11-30 12:20:48', '2026-11-30 13:29:20'),
(4, 7, 'donation', 'Donation Listing Submitted', 'Your donation listing for \"High School Science and Math Reference Books\" (#4) was submitted and is pending verification by community coordinators.', 1, NULL, NULL, '2026-11-30 12:20:48', '2026-11-30 13:29:20'),
(5, 7, 'donation', 'Donation Listing Submitted', 'Your donation listing for \"Household Cleaning and Sanitation Supplies\" (#5) was submitted and is pending verification by community coordinators.', 1, NULL, NULL, '2026-11-30 12:20:48', '2026-11-30 13:29:20'),
(6, 7, 'donation', 'Donation Listing Submitted', 'Your donation listing for \"Family Hygiene and First Aid Kits\" (#6) was submitted and is pending verification by community coordinators.', 1, NULL, NULL, '2026-11-30 12:20:48', '2026-11-30 13:29:20'),
(7, 7, 'verification', 'Account Verification Status Updated', 'Your iCareDonate account has been reviewed and verified by an administrator.', 0, NULL, NULL, '2026-11-30 14:19:50', '2026-11-30 14:19:50'),
(8, 7, 'verification', 'Account Verification Status Updated', 'Your account verification status has been reset to Unverified.', 0, NULL, NULL, '2026-11-30 14:19:51', '2026-11-30 14:19:51');

-- --------------------------------------------------------

--
-- Table structure for table `password_resets`
--

CREATE TABLE `password_resets` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `user_id` int(11) NOT NULL,
  `token_hash` varchar(64) NOT NULL,
  `expires_at` datetime NOT NULL,
  `used_at` datetime DEFAULT NULL,
  `created_by` int(11) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_password_resets_token_hash` (`token_hash`),
  KEY `idx_password_resets_user` (`user_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `requests`
--

CREATE TABLE `requests` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `requester_id` int(11) NOT NULL,
  `donation_id` int(11) DEFAULT NULL,
  `item_title` varchar(255) DEFAULT NULL,
  `category` varchar(100) DEFAULT NULL,
  `message` text DEFAULT NULL,
  `quantity` int(11) NOT NULL DEFAULT 1,
  `fulfilled_quantity` int(11) NOT NULL DEFAULT 0,
  `unit` varchar(50) NOT NULL DEFAULT 'items',
  `urgency` enum('Low','Medium','High','Critical') NOT NULL DEFAULT 'Medium',
  `proof_type` varchar(100) DEFAULT NULL,
  `proof_file_path` varchar(255) DEFAULT NULL,
  `contact_number` varchar(50) DEFAULT NULL,
  `barangay` varchar(100) DEFAULT NULL,
  `city` varchar(100) DEFAULT NULL,
  `complete_address` text DEFAULT NULL,
  `status` enum('pending','under_review','approved','completed','rejected','cancelled') NOT NULL DEFAULT 'pending',
  `rejection_reason` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_requests_requester` (`requester_id`),
  KEY `idx_requests_donation` (`donation_id`),
  KEY `idx_requests_status` (`status`),
  KEY `idx_requests_created` (`created_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `resource_match_logs`
--

CREATE TABLE `resource_match_logs` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `allocation_id` int(11) DEFAULT NULL,
  `donation_id` int(11) NOT NULL,
  `request_id` int(11) NOT NULL,
  `action` varchar(80) NOT NULL,
  `actor_id` int(11) DEFAULT NULL,
  `previous_status` varchar(50) DEFAULT NULL,
  `new_status` varchar(50) DEFAULT NULL,
  `details` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `fk_match_log_actor` (`actor_id`),
  KEY `idx_match_log_alloc` (`allocation_id`),
  KEY `idx_match_log_donation` (`donation_id`),
  KEY `idx_match_log_request` (`request_id`),
  KEY `idx_match_log_created` (`created_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `support_conversations`
--

CREATE TABLE `support_conversations` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `user_id` int(11) NOT NULL,
  `assigned_admin_id` int(11) DEFAULT NULL,
  `subject` varchar(255) NOT NULL,
  `category` varchar(100) NOT NULL DEFAULT 'general',
  `donation_id` int(11) DEFAULT NULL,
  `request_id` int(11) DEFAULT NULL,
  `status` enum('open','waiting_support','waiting_user','resolved','closed') NOT NULL DEFAULT 'open',
  `priority` enum('low','medium','high','urgent') NOT NULL DEFAULT 'medium',
  `escalated_to_role` varchar(50) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `resolved_at` datetime DEFAULT NULL,
  `closed_at` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_sc_user_status` (`user_id`,`status`),
  KEY `idx_sc_assigned` (`assigned_admin_id`),
  KEY `idx_sc_donation` (`donation_id`),
  KEY `idx_sc_request` (`request_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `support_messages`
--

CREATE TABLE `support_messages` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `conversation_id` int(11) NOT NULL,
  `sender_id` int(11) NOT NULL,
  `sender_type` enum('user','support_admin','admin','system') NOT NULL DEFAULT 'user',
  `message` text NOT NULL,
  `is_internal_note` tinyint(1) NOT NULL DEFAULT 0,
  `is_read` tinyint(1) NOT NULL DEFAULT 0,
  `read_at` datetime DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_sm_conv_created` (`conversation_id`,`created_at`),
  KEY `idx_sm_sender` (`sender_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `support_tickets`
--

CREATE TABLE `support_tickets` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `user_id` int(11) DEFAULT NULL,
  `name` varchar(255) NOT NULL,
  `email` varchar(255) NOT NULL,
  `subject` varchar(255) NOT NULL,
  `category` varchar(100) NOT NULL DEFAULT 'general',
  `message` text NOT NULL,
  `status` enum('open','in_progress','resolved','closed') NOT NULL DEFAULT 'open',
  `priority` enum('low','medium','high','urgent') NOT NULL DEFAULT 'medium',
  `admin_reply` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_tickets_user` (`user_id`),
  KEY `idx_tickets_status` (`status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Stand-in structure for view `transactions`
-- (See below for the actual view)
--
CREATE TABLE `transactions` (
`id` int(11)
,`request_id` int(11)
,`donation_id` int(11)
,`donor_id` int(11)
,`requester_id` int(11)
,`status` enum('scheduled','in_progress','completed','no_show','cancelled')
,`scheduled_at` datetime
,`completed_at` datetime
,`notes` text
,`confirmed_by` int(11)
,`created_at` timestamp
,`updated_at` timestamp
);

-- --------------------------------------------------------

--
-- Table structure for table `users`
--

CREATE TABLE `users` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `name` varchar(255) NOT NULL,
  `first_name` varchar(100) DEFAULT NULL,
  `last_name` varchar(100) DEFAULT NULL,
  `email` varchar(255) NOT NULL,
  `password_hash` varchar(255) NOT NULL,
  `must_change_password` tinyint(1) NOT NULL DEFAULT 0,
  `phone` varchar(50) DEFAULT NULL,
  `role` enum('donor','requester','admin','head_admin','moderator','superadmin','donation_admin','campaign_admin','support_admin') NOT NULL DEFAULT 'donor',
  `status` enum('active','pending_verification','suspended','banned') NOT NULL DEFAULT 'active',
  `status_reason` text DEFAULT NULL,
  `verification_status` enum('unverified','pending_review','verified','rejected') NOT NULL DEFAULT 'unverified',
  `verified_by` int(11) DEFAULT NULL,
  `verified_at` datetime DEFAULT NULL,
  `verification_reason` varchar(255) DEFAULT NULL,
  `city` varchar(100) DEFAULT NULL,
  `barangay` varchar(100) DEFAULT NULL,
  `department` varchar(120) DEFAULT NULL,
  `province` varchar(100) DEFAULT 'Metro Manila',
  `recognition_opt_in` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `last_login_at` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `email` (`email`),
  KEY `idx_users_email` (`email`),
  KEY `idx_users_role` (`role`),
  KEY `idx_users_status` (`status`)
) ENGINE=InnoDB AUTO_INCREMENT=8 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `users`
--

INSERT INTO `users` (`id`, `name`, `first_name`, `last_name`, `email`, `password_hash`, `must_change_password`, `phone`, `role`, `status`, `status_reason`, `verification_status`, `verified_by`, `verified_at`, `verification_reason`, `city`, `barangay`, `department`, `province`, `recognition_opt_in`, `created_at`, `updated_at`, `last_login_at`) VALUES
(1, 'Ethan Gacud', 'Ethan', 'Gacud', 'head.admin@icaredonate.local', '$2y$10$rxxxJNtsMenpVa4h24MLZuJmgt2YwQ9UTjjDR5rb0MUOi6tlcy4zq', 0, NULL, 'head_admin', 'active', NULL, 'unverified', NULL, NULL, NULL, 'Quezon City', 'Central', 'Community Verification & Ops', 'Metro Manila', 1, '2026-11-30 07:02:38', '2026-11-30 14:43:07', '2026-11-30 22:43:07'),
(2, 'Donation Administrator', 'Donation', 'Administrator', 'donation.admin@icaredonate.local', '$2y$10$aHzG3kNa2SK1tik.aVpHHea7LzP2AdcQUWwspcHsD/ffuB5L/ytBW', 0, NULL, 'donation_admin', 'active', NULL, 'unverified', NULL, NULL, NULL, 'Quezon City', 'Central', 'Donations Review', 'Metro Manila', 1, '2026-11-30 07:02:38', '2026-11-30 14:19:46', '2026-11-30 22:19:46'),
(3, 'Campaign Administrator', 'Campaign', 'Administrator', 'campaign.admin@icaredonate.local', '$2y$10$.NbER34rVjHvNidhNeK.vOrGCm3V/MM4s1A7OFSAkZe88l4owhiui', 0, NULL, 'campaign_admin', 'active', NULL, 'unverified', NULL, NULL, NULL, 'Quezon City', 'Central', 'Campaigns', 'Metro Manila', 1, '2026-11-30 07:02:39', '2026-11-30 13:10:59', '2026-11-30 21:10:59'),
(4, 'Platform Moderator', 'Platform', 'Moderator', 'moderator@icaredonate.local', '$2y$10$5/8OrD3e/S0am2.g8is3QuPqZ1xDLh2/XWsELp4/cCN027N6KYzjC', 0, NULL, 'moderator', 'active', NULL, 'unverified', NULL, NULL, NULL, 'Quezon City', 'Central', 'Moderation', 'Metro Manila', 1, '2026-11-30 07:02:39', '2026-11-30 14:43:06', '2026-11-30 22:43:06'),
(5, 'Support Administrator', 'Support', 'Administrator', 'support.admin@icaredonate.local', '$2y$10$OnUND1nPbQ3L4UuRBVJPZeaifcoPAR04rbrIIzZttri0uhdbbFUZS', 0, NULL, 'support_admin', 'active', NULL, 'unverified', NULL, NULL, NULL, 'Quezon City', 'Central', 'Support Inbox', 'Metro Manila', 1, '2026-11-30 07:02:39', '2026-11-30 12:06:14', '2026-11-30 20:06:14'),
(6, 'Earl John Gacud', 'Earl John', 'Gacud', 'gacudearljohn92811@gmail.com', '$2y$12$oaY92KfW/nJMCDstqkqZ8uiHCpEbFFstaOmuMkRcCBXp.wsiVzA96', 0, NULL, 'donor', 'active', NULL, 'unverified', NULL, NULL, NULL, NULL, NULL, NULL, 'Metro Manila', 1, '2026-11-30 12:09:07', '2026-11-30 12:09:07', NULL),
(7, 'Marco Reyes', 'Marco', 'Reyes', 'marco.reyes@icaredonate.local', '$2y$12$/Dc9U2NcPQA/UhDaeF2smOC6f5BsDRo.d5MARnYcR9QpiJDsFJOQG', 0, NULL, 'donor', 'active', NULL, 'unverified', NULL, NULL, 'Restored after acceptance test', NULL, NULL, NULL, 'Metro Manila', 1, '2026-11-30 12:20:02', '2026-11-30 14:43:06', '2026-11-30 22:43:06');

-- --------------------------------------------------------

--
-- Table structure for table `user_achievements`
--

CREATE TABLE `user_achievements` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `user_id` int(11) NOT NULL,
  `achievement_id` int(11) NOT NULL,
  `earned_reason` varchar(255) NOT NULL,
  `earned_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_user_achievement` (`user_id`,`achievement_id`),
  KEY `fk_ua_achievement` (`achievement_id`),
  KEY `idx_ua_user` (`user_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `user_sessions`
--

CREATE TABLE `user_sessions` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `user_id` int(11) NOT NULL,
  `token` varchar(64) NOT NULL,
  `expires_at` datetime NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `token` (`token`),
  KEY `idx_sessions_token` (`token`),
  KEY `idx_sessions_user_expires` (`user_id`,`expires_at`)
) ENGINE=InnoDB AUTO_INCREMENT=65 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `user_sessions`
--

INSERT INTO `user_sessions` (`id`, `user_id`, `token`, `expires_at`, `created_at`) VALUES
(1, 1, 'e274a94a1f8b8b19f2859eba42e881bdcce06872e255c122c44798b5693492c6', '2026-12-30 18:03:04', '2026-11-30 10:03:04'),
(2, 1, '289f852f7292863b32ffc57af2545d17ccb94e05d512041b597df6374d74cb5d', '2026-12-30 18:47:46', '2026-11-30 10:47:46'),
(8, 6, '3e5f793cbfbae2e04e9e09b1310c8f55c1ee065186b6703f4a38aed8174c7f5f', '2026-12-30 20:09:07', '2026-11-30 12:09:07'),
(23, 2, 'a4048c6fe1bca130abedccd67f3fb98d6df1802ebdf9fd6bb43225ee5d0b0eb0', '2026-12-30 21:10:59', '2026-11-30 13:10:59'),
(24, 3, 'fdf192b1766bf66b0db737acf51aa5a2fd9ca967aad8299f72efa9f6c9d00843', '2026-12-30 21:10:59', '2026-11-30 13:10:59'),
(25, 1, '8b2e1b9d75391936feab5f453d035fb635e2b9739ea088cc99fa0476e365a82f', '2026-12-30 21:10:59', '2026-11-30 13:10:59'),
(29, 2, 'db21a1da5ec7867cf2f51100e8eaa22b4bb65f1b99939e9505555a1aa24bd6cd', '2026-12-30 21:33:24', '2026-11-30 13:33:24'),
(30, 7, '025d57f08bcf4196a1d71671e1dd646191cb55ee42e2664d6292c9d9961ccb1b', '2026-12-30 21:46:06', '2026-11-30 13:46:06'),
(31, 2, '25bf83bfba49b46754edc823a404e73376deedc02216943115dedaa3c3005e17', '2026-12-30 21:46:06', '2026-11-30 13:46:06'),
(32, 7, '370af32f77cb8397528fe60ab0f5facf945c9fa194f23283a5bb508b145efbda', '2026-12-30 21:46:35', '2026-11-30 13:46:35'),
(33, 7, '0c4ae0e79df9d5fe27cff1e3d00efc61bf738d8a99a7ccb95dd4f349af0d234e', '2026-12-30 21:46:54', '2026-11-30 13:46:54'),
(34, 7, '4d70cdb321ec7fa02ca5fe127efc168bef81907a6bcf2bb7b717cc4f83fdb1f1', '2026-12-30 21:59:19', '2026-11-30 13:59:19'),
(35, 2, 'bad15cedf9da2abf6ae0677e049299c27d5be91bec6d7fd07872992be0e0ae51', '2026-12-30 21:59:19', '2026-11-30 13:59:19'),
(36, 2, '66af241ad897ea94a1d80dd4d877cc37d59b488a80a1815c698779e0b5c386c5', '2026-12-30 22:03:20', '2026-11-30 14:03:20'),
(37, 7, '38bbb0dec2f230f41c9e05f25897ab883638c5a6121c5ec517796a8d999270f2', '2026-12-30 22:06:00', '2026-11-30 14:06:00'),
(41, 7, 'baedd960fe861cb68b6bc43482e437b54d76dc3ea5404afee9294041911b17ac', '2026-12-30 22:19:44', '2026-11-30 14:19:44'),
(42, 7, '20a06b77e3cfaece72f8c87dbe2d1ca861c5820cb9d7e9e38357d191d75b0385', '2026-12-30 22:19:45', '2026-11-30 14:19:45'),
(43, 7, 'faa099d88d675be97b8065766b748bf49ae2d3a156a853c55d2c7c69ca55e73e', '2026-12-30 22:19:45', '2026-11-30 14:19:45'),
(44, 7, 'af4e38c9b61a5951f18cf38fc1e662e4fa2f6b691e736453d5cfb00779791ab1', '2026-12-30 22:19:46', '2026-11-30 14:19:46'),
(45, 7, '706e38561e48d702d33b715bc196d4a6aa1d4eb393371dfdae29337aa7c5e889', '2026-12-30 22:19:46', '2026-11-30 14:19:46'),
(46, 2, '04440f6634dc323e2a529a4d69d9664def9c61c53b14e96b16dc17cfe691ae6c', '2026-12-30 22:19:46', '2026-11-30 14:19:46'),
(47, 2, 'a564e97bb05f6fead4d87bd55ba846d090f5349b058ce45aa2d1cf779ea98bf7', '2026-12-30 22:19:46', '2026-11-30 14:19:46'),
(48, 1, '2a1b3899459ca4c053564f33b108642f69894d7d8c70798f1c04d7c4af3d2e2e', '2026-12-30 22:19:46', '2026-11-30 14:19:46'),
(49, 1, '5f6198b0e734350376cd82217d72234ab1a708c8ca66eb5486d50d9665ed8c4b', '2026-12-30 22:19:47', '2026-11-30 14:19:47'),
(50, 7, 'eeda29c8b021172895ceee0cbea520bd4b665658e72e047c7940349fc978075e', '2026-12-30 22:19:50', '2026-11-30 14:19:50'),
(51, 4, 'c5d2a0eb2240a4ff0fd118a9145f6c7cc85bb4b43d70fa3520dd4ef847dfe394', '2026-12-30 22:19:50', '2026-11-30 14:19:50'),
(53, 7, '7e1b38eb3cafb6a30b097aa72119c1829cdbb86f952b930089573c0244c5abf3', '2026-12-30 22:35:24', '2026-11-30 14:35:24'),
(54, 4, '0598c2ce04eb6185ebe68e22c4db682aa8bf21cc9635cf6c79d39c0ad209c6bb', '2026-12-30 22:35:24', '2026-11-30 14:35:24'),
(55, 1, '525345668b87926b86233df8ed3ff7bf7f2264a93aa9b6e844acbaa5ad3bd8db', '2026-12-30 22:35:24', '2026-11-30 14:35:24'),
(56, 7, '2c0b19278c8ea4346348b0ed5c3858d79a9a149f669d4ea6f8366a199add1309', '2026-12-30 22:35:36', '2026-11-30 14:35:36'),
(57, 4, '904bf8040bcd9623bfc145f720464e52a5dceb05f3333ede8a353975ac307b4f', '2026-12-30 22:35:36', '2026-11-30 14:35:36'),
(58, 1, 'db065cec6b2da5843c09cc77c46669f982b590f8d72221fb5035a7394177c26f', '2026-12-30 22:35:36', '2026-11-30 14:35:36'),
(59, 7, '737ee033abebea015cd93bdba698f9beaf8cc0eac14bb5cf2e2c2cef8f81d0b3', '2026-12-30 22:38:06', '2026-11-30 14:38:06'),
(60, 4, 'e37499bb8ef2deebfdd13fa33efab1ec4e508a63ad1b224ab549093a59f800c5', '2026-12-30 22:38:06', '2026-11-30 14:38:06'),
(61, 1, 'eab8e3075ccf9b5848a6dade3be9fb3b571753eb8ab04ea51ac10049d8a4b1fb', '2026-12-30 22:38:06', '2026-11-30 14:38:06'),
(62, 7, '967aa4b7dd7031e9c0208fbc2166101bd85fb17e9364d5e16040fa322473dab3', '2026-12-30 22:43:06', '2026-11-30 14:43:06'),
(63, 4, 'b0b4737ac87b01b422745dac58ea1a961be42d425649f4752808a68921016a14', '2026-12-30 22:43:06', '2026-11-30 14:43:06'),
(64, 1, 'f9ecea4af64e0c13934bf07862a4e110e0b7ba4be4520f5c2aacc28d899cb599', '2026-12-30 22:43:07', '2026-11-30 14:43:07');

-- --------------------------------------------------------

--
-- Structure for view `transactions`
--
DROP TABLE IF EXISTS `transactions`;

CREATE OR REPLACE SQL SECURITY INVOKER VIEW `transactions`  AS SELECT `handovers`.`id` AS `id`, `handovers`.`request_id` AS `request_id`, `handovers`.`donation_id` AS `donation_id`, `handovers`.`donor_id` AS `donor_id`, `handovers`.`requester_id` AS `requester_id`, `handovers`.`status` AS `status`, `handovers`.`scheduled_at` AS `scheduled_at`, `handovers`.`completed_at` AS `completed_at`, `handovers`.`notes` AS `notes`, `handovers`.`confirmed_by` AS `confirmed_by`, `handovers`.`created_at` AS `created_at`, `handovers`.`updated_at` AS `updated_at` FROM `handovers` ;

--

-- Constraints for dumped tables
--

--
-- Constraints for table `audit_logs`
--
ALTER TABLE `audit_logs`
  ADD CONSTRAINT `fk_audit_logs_actor` FOREIGN KEY (`actor_id`) REFERENCES `users` (`id`) ON DELETE SET NULL;

--
-- Constraints for table `campaigns`
--
ALTER TABLE `campaigns`
  ADD CONSTRAINT `fk_campaigns_category` FOREIGN KEY (`category_id`) REFERENCES `categories` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `fk_campaigns_creator` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE SET NULL;

--
-- Constraints for table `donations`
--
ALTER TABLE `donations`
  ADD CONSTRAINT `fk_donations_campaign` FOREIGN KEY (`campaign_id`) REFERENCES `campaigns` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `fk_donations_category` FOREIGN KEY (`category_id`) REFERENCES `categories` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `fk_donations_donor` FOREIGN KEY (`donor_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `donation_allocations`
--
ALTER TABLE `donation_allocations`
  ADD CONSTRAINT `fk_alloc_approver` FOREIGN KEY (`approved_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `fk_alloc_donation` FOREIGN KEY (`donation_id`) REFERENCES `donations` (`id`),
  ADD CONSTRAINT `fk_alloc_request` FOREIGN KEY (`request_id`) REFERENCES `requests` (`id`);

--
-- Constraints for table `donation_images`
--
ALTER TABLE `donation_images`
  ADD CONSTRAINT `fk_donation_images_donation` FOREIGN KEY (`donation_id`) REFERENCES `donations` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `handovers`
--
ALTER TABLE `handovers`
  ADD CONSTRAINT `fk_handovers_confirmed_by` FOREIGN KEY (`confirmed_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `fk_handovers_donation` FOREIGN KEY (`donation_id`) REFERENCES `donations` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `fk_handovers_donor` FOREIGN KEY (`donor_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `fk_handovers_request` FOREIGN KEY (`request_id`) REFERENCES `requests` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `fk_handovers_requester` FOREIGN KEY (`requester_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `interviews`
--
ALTER TABLE `interviews`
  ADD CONSTRAINT `fk_interviews_admin` FOREIGN KEY (`admin_id`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `fk_interviews_requester` FOREIGN KEY (`requester_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `notifications`
--
ALTER TABLE `notifications`
  ADD CONSTRAINT `fk_notifications_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `password_resets`
--
ALTER TABLE `password_resets`
  ADD CONSTRAINT `fk_password_resets_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `requests`
--
ALTER TABLE `requests`
  ADD CONSTRAINT `fk_requests_donation` FOREIGN KEY (`donation_id`) REFERENCES `donations` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `fk_requests_requester` FOREIGN KEY (`requester_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `resource_match_logs`
--
ALTER TABLE `resource_match_logs`
  ADD CONSTRAINT `fk_match_log_actor` FOREIGN KEY (`actor_id`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `fk_match_log_alloc` FOREIGN KEY (`allocation_id`) REFERENCES `donation_allocations` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `fk_match_log_donation` FOREIGN KEY (`donation_id`) REFERENCES `donations` (`id`),
  ADD CONSTRAINT `fk_match_log_request` FOREIGN KEY (`request_id`) REFERENCES `requests` (`id`);

--
-- Constraints for table `support_conversations`
--
ALTER TABLE `support_conversations`
  ADD CONSTRAINT `fk_sc_assigned` FOREIGN KEY (`assigned_admin_id`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `fk_sc_donation` FOREIGN KEY (`donation_id`) REFERENCES `donations` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `fk_sc_request` FOREIGN KEY (`request_id`) REFERENCES `requests` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `fk_sc_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `support_messages`
--
ALTER TABLE `support_messages`
  ADD CONSTRAINT `fk_sm_conversation` FOREIGN KEY (`conversation_id`) REFERENCES `support_conversations` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `fk_sm_sender` FOREIGN KEY (`sender_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `support_tickets`
--
ALTER TABLE `support_tickets`
  ADD CONSTRAINT `fk_support_tickets_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL;

--
-- Constraints for table `user_achievements`
--
ALTER TABLE `user_achievements`
  ADD CONSTRAINT `fk_ua_achievement` FOREIGN KEY (`achievement_id`) REFERENCES `achievements` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `fk_ua_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `user_sessions`
--
ALTER TABLE `user_sessions`
  ADD CONSTRAINT `fk_user_sessions_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;
COMMIT;

