<?php
/**
 * iCareDonate — Public Active Categories Endpoint
 * actions/public_categories.php
 *
 * Read-only public endpoint returning active donation categories from MySQL
 * along with approved, available donation counts per category.
 */

declare(strict_types=1);

require_once __DIR__ . '/../includes/cors.php';
require_once __DIR__ . '/../includes/database.php';
require_once __DIR__ . '/../includes/categories.php';

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store, no-cache, must-revalidate');

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Method not allowed.']);
    exit;
}

$pdo = getDB();
if ($pdo === null) {
    http_response_code(503);
    echo json_encode([
        'success' => false,
        'message' => 'Database service is currently unavailable.',
    ]);
    exit;
}

try {
    $hasTable = false;
    try {
        $chk = $pdo->query("SHOW TABLES LIKE 'categories'");
        $hasTable = ($chk && $chk->rowCount() > 0);
    } catch (PDOException $e) {
        $hasTable = false;
    }

    if ($hasTable) {
        $stmt = $pdo->query("
            SELECT id, name, slug, description, sort_order, is_active
            FROM categories
            WHERE is_active = 1
            ORDER BY sort_order ASC, name ASC
        ");
        $categories = $stmt->fetchAll(PDO::FETCH_ASSOC);

        $countsById = [];
        $countsBySlug = [];
        $dStmt = $pdo->query("
            SELECT category_id, category
            FROM donations
            WHERE status = 'approved'
              AND (quantity - allocated_quantity) > 0
        ");
        if ($dStmt) {
            foreach ($dStmt->fetchAll(PDO::FETCH_ASSOC) as $dRow) {
                $resolved = icd_resolve_category($pdo, $dRow['category'] ?? '', $dRow['category_id'] ?? null);
                if (!empty($resolved['id'])) {
                    $cid = (int)$resolved['id'];
                    $countsById[$cid] = ($countsById[$cid] ?? 0) + 1;
                } else {
                    $cslug = strtolower((string)$resolved['slug']);
                    $countsBySlug[$cslug] = ($countsBySlug[$cslug] ?? 0) + 1;
                }
            }
        }

        foreach ($categories as &$cat) {
            $cid = (int)$cat['id'];
            $cslug = strtolower((string)$cat['slug']);
            $cat['donation_count'] = ($countsById[$cid] ?? 0) + ($countsBySlug[$cslug] ?? 0);
        }
        unset($cat);
    } else {
        $stmt = $pdo->query("
            SELECT ROW_NUMBER() OVER (ORDER BY category ASC) AS id,
                   category AS name,
                   category AS slug,
                   '' AS description,
                   1 AS sort_order,
                   1 AS is_active,
                   COUNT(*) AS donation_count
            FROM donations
            WHERE status = 'approved'
              AND (quantity - allocated_quantity) > 0
            GROUP BY category
            ORDER BY category ASC
        ");
        $categories = $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    echo json_encode([
        'success' => true,
        'data'    => $categories,
    ]);
} catch (Throwable $e) {
    error_log('Public categories error: ' . $e->getMessage());
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => 'Failed to retrieve public categories.',
    ]);
}
