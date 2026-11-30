<?php
/**
 * iCareDonate QA — Curated Donation Catalog Seeder
 * qa/seeds/seed_donations.php
 *
 * Idempotently seeds realistic synthetic donations from `qa/data/donation_catalog.json`
 * into `icaredonate_test`, leaving `image_url` NULL until real photos are collected.
 */

declare(strict_types=1);

require_once __DIR__ . '/_qa_db_guard.php';

$pdo = qa_get_test_pdo();

$catalogPath  = dirname(__DIR__) . '/data/donation_catalog.json';
$manifestPath = __DIR__ . '/seed_manifest.json';

if (!file_exists($catalogPath)) {
    fwrite(STDERR, "ABORTED: Missing catalog file at {$catalogPath}\n");
    exit(1);
}

$catalog = json_decode((string)file_get_contents($catalogPath), true);
if (!is_array($catalog) || empty($catalog['items'])) {
    fwrite(STDERR, "ABORTED: Invalid or empty donation_catalog.json\n");
    exit(1);
}

$ownerEmail = (string)($catalog['owner_email'] ?? '');
$stmtUser   = $pdo->prepare('SELECT id, role, status FROM users WHERE email = :email LIMIT 1');
$stmtUser->execute([':email' => $ownerEmail]);
$owner = $stmtUser->fetch();

if (!$owner) {
    fwrite(STDERR, "ABORTED: QA test user '{$ownerEmail}' not found. Run seed_test_user.php first.\n");
    exit(1);
}

$donorId = (int)$owner['id'];

// Load category slug -> id map
$catMap = [];
foreach ($pdo->query('SELECT id, slug FROM categories') as $row) {
    $catMap[$row['slug']] = (int)$row['id'];
}

$stmtExists = $pdo->prepare('SELECT id FROM donations WHERE donor_id = :donor_id AND title = :title LIMIT 1');
$stmtInsert = $pdo->prepare("
    INSERT INTO donations (
        donor_id, title, description, category_id, category,
        quantity, allocated_quantity, unit, `condition`,
        location, barangay, city, handover_method, status,
        image_url, rejection_reason, archived_reason,
        created_at, updated_at
    ) VALUES (
        :donor_id, :title, :description, :category_id, :category,
        :quantity, 0, :unit, :condition,
        :location, :barangay, :city, :handover_method, :status,
        NULL, :rejection_reason, :archived_reason,
        DATE_SUB(NOW(), INTERVAL :days_ago DAY),
        DATE_SUB(NOW(), INTERVAL :days_ago2 DAY)
    )
");

$inserted   = 0;
$reused     = 0;
$skipped    = 0;
$seededKeys = [];

$pdo->beginTransaction();
try {
    foreach ($catalog['items'] as $item) {
        $title = trim((string)($item['title'] ?? ''));
        $slug  = trim((string)($item['category_slug'] ?? ''));
        if ($title === '' || !isset($catMap[$slug])) {
            $skipped++;
            continue;
        }

        $stmtExists->execute([':donor_id' => $donorId, ':title' => $title]);
        $existingId = $stmtExists->fetchColumn();

        if ($existingId !== false) {
            $reused++;
            $seededKeys[] = [
                'seed_key'    => $item['seed_key'],
                'donation_id' => (int)$existingId,
                'title'       => $title,
            ];
            continue;
        }

        $daysAgo = max(0, (int)($item['days_ago'] ?? 1));
        $stmtInsert->execute([
            ':donor_id'         => $donorId,
            ':title'            => $title,
            ':description'      => (string)$item['description'],
            ':category_id'      => $catMap[$slug],
            ':category'         => $slug,
            ':quantity'         => max(1, (int)$item['quantity']),
            ':unit'             => (string)($item['unit'] ?? 'items'),
            ':condition'        => (string)($item['condition'] ?? 'good'),
            ':location'         => (string)($item['location'] ?? ''),
            ':barangay'         => (string)($item['barangay'] ?? ''),
            ':city'             => (string)($item['city'] ?? ''),
            ':handover_method'  => (string)($item['handover_method'] ?? 'pickup'),
            ':status'           => (string)($item['status'] ?? 'approved'),
            ':rejection_reason' => $item['rejection_reason'] ?? null,
            ':archived_reason'  => $item['archived_reason'] ?? null,
            ':days_ago'         => $daysAgo,
            ':days_ago2'        => $daysAgo,
        ]);

        $newId = (int)$pdo->lastInsertId();
        $inserted++;
        $seededKeys[] = [
            'seed_key'    => $item['seed_key'],
            'donation_id' => $newId,
            'title'       => $title,
        ];
    }

    $pdo->commit();
} catch (Throwable $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    fwrite(STDERR, "ERROR seeding donations: " . $e->getMessage() . "\n");
    exit(1);
}

$manifest = [
    'dataset_version' => $catalog['dataset_version'] ?? '1.0.0',
    'target_database' => 'icaredonate_test',
    'owner_email'     => $ownerEmail,
    'owner_user_id'   => $donorId,
    'last_seeded_at'  => date('c'),
    'seeded_records'  => $seededKeys,
];
file_put_contents($manifestPath, json_encode($manifest, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES) . PHP_EOL);

echo "Donation seed complete (icaredonate_test): inserted={$inserted}, reused={$reused}, skipped={$skipped}.\n";
