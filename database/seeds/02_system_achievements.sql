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
