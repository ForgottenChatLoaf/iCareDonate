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
