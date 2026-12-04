<?php
/**
 * iCareDonate — Public Approved Community Donations Catalog Endpoint
 * actions/public_donations.php
 *
 * Read-only public endpoint returning approved, available donation listings.
 * Returns HTTP 200 with an empty `data` array when no donations match (never an error).
 * Returns HTTP 503/500 on actual database or server failures.
 * Never exposes private donor email, phone, or internal user fields.
 */

declare(strict_types=1);

require_once __DIR__ . '/../includes/cors.php';
require_once __DIR__ . '/../includes/database.php';
require_once __DIR__ . '/../includes/categories.php';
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

$singleId  = (int)($_GET['id'] ?? 0);
$q         = trim((string)($_GET['q'] ?? ''));
$category  = trim((string)($_GET['category'] ?? ''));
$condition = trim((string)($_GET['condition'] ?? ''));
$page      = max(1, (int)($_GET['page'] ?? 1));
$perPage   = min(48, max(1, (int)($_GET['per_page'] ?? 12)));
$offset    = ($page - 1) * $perPage;

// Map numeric category option values from public filter dropdown to stored category slugs/names
$categoryIdMap = [
    '1' => ['food-groceries', 'Food & Groceries'],
    '2' => ['school-supplies', 'School Supplies'],
    '3' => ['clothing-shoes', 'Clothing & Shoes'],
    '4' => ['medical-first-aid', 'Medical & First Aid'],
    '5' => ['household-goods', 'Household Goods'],
    '6' => ['books-educational', 'Books & Educational'],
    '7' => ['toys-games', 'Toys & Games'],
    '8' => ['electronics-gadgets', 'Electronics & Gadgets'],
    '9' => ['other-essentials', 'Other Essentials'],
];

try {
    if ($singleId > 0) {
        $oneStmt = $pdo->prepare("
            SELECT d.id,
                   d.title,
                   d.description,
                   d.category_id,
                   d.category,
                   d.quantity,
                   COALESCE(d.allocated_quantity, 0) AS allocated_quantity,
                   COALESCE(NULLIF(d.unit, ''), 'items') AS unit,
                   COALESCE(d.condition, 'good') AS condition_type,
                   COALESCE(d.city, d.location, 'Metro Manila') AS pickup_city,
                   COALESCE(d.barangay, '') AS pickup_barangay,
                   COALESCE(d.location, '') AS designated_location,
                   COALESCE(d.handover_method, 'pickup') AS pickup_method,
                   COALESCE(d.expiry_type, 'non_perishable') AS expiry_type,
                   d.expiry_date,
                   d.shelf_life_note,
                   d.image_url,
                   d.created_at,
                   COALESCE(u.name, 'Community Donor') AS donor_name,
                   COALESCE(u.verification_status, 'unverified') AS donor_verification_status
            FROM donations d
            LEFT JOIN users u ON d.donor_id = u.id
            WHERE d.id = :id AND d.status = 'approved' AND COALESCE(d.quantity, 0) > 0
            LIMIT 1
        ");
        $oneStmt->execute([':id' => $singleId]);
        $row = $oneStmt->fetch(PDO::FETCH_ASSOC);
        if (!$row) {
            http_response_code(404);
            echo json_encode(['success' => false, 'message' => 'Donation listing not found or not publicly available.']);
            exit;
        }
        $imgStmt = $pdo->prepare("
            SELECT id, file_path, is_primary, sort_order
            FROM donation_images
            WHERE donation_id = :did
            ORDER BY is_primary DESC, sort_order ASC, id ASC
        ");
        $imgStmt->execute([':did' => $singleId]);
        $imgs = $imgStmt->fetchAll(PDO::FETCH_ASSOC);
        $avail = max(0, (int)$row['quantity'] - (int)$row['allocated_quantity']);
        $resolvedCat = icd_resolve_category($pdo, $row['category'], $row['category_id'] ?? null);
        $item = [
            'id'                  => (int)$row['id'],
            'title'               => (string)$row['title'],
            'description'         => (string)($row['description'] ?? ''),
            'category_id'         => $resolvedCat['id'],
            'category_slug'       => $resolvedCat['slug'],
            'category_name'       => $resolvedCat['name'],
            'quantity_total'      => (int)$row['quantity'],
            'quantity_reserved'   => (int)$row['allocated_quantity'],
            'quantity_claimed'    => 0,
            'available_quantity'  => $avail,
            'unit'                => (string)$row['unit'],
            'condition_type'      => (string)$row['condition_type'],
            'pickup_city'         => (string)$row['pickup_city'],
            'pickup_barangay'     => (string)$row['pickup_barangay'],
            'designated_location' => (string)$row['designated_location'],
            'pickup_method'       => (string)$row['pickup_method'],
            'expiry_type'         => (string)$row['expiry_type'],
            'expiry_date'         => $row['expiry_date'],
            'shelf_life_note'     => $row['shelf_life_note'],
            'donor_name'          => (string)$row['donor_name'],
            'donor_verified'      => (($row['donor_verification_status'] ?? 'unverified') === 'verified'),
            'image_url'           => !empty($imgs) ? (string)$imgs[0]['file_path'] : ($row['image_url'] ?: 'assets/images/placeholder.svg'),
            'images'              => $imgs,
            'created_at'          => $row['created_at'],
        ];
        echo json_encode(['success' => true, 'data' => $item]);
        exit;
    }

    $where = ["d.status = 'approved'", "COALESCE(d.quantity, 0) > 0"];
    $params = [];

    if ($q !== '') {
        $where[] = "(d.title LIKE :q1 OR d.description LIKE :q2 OR d.category LIKE :q3 OR COALESCE(d.city, d.location, '') LIKE :q4)";
        $likeQ = '%' . $q . '%';
        $params[':q1'] = $likeQ;
        $params[':q2'] = $likeQ;
        $params[':q3'] = $likeQ;
        $params[':q4'] = $likeQ;
    }

    if ($category !== '' && strtolower($category) !== 'all') {
        $catResolved = icd_resolve_category($pdo, $category, ctype_digit($category) ? $category : null);
        if ($catResolved['id'] !== null) {
            $where[] = "(d.category_id = :cat_id OR d.category = :cat_id_str OR LOWER(d.category) = LOWER(:cat_slug) OR LOWER(d.category) = LOWER(:cat_name) OR d.category LIKE :cat_like)";
            $params[':cat_id'] = $catResolved['id'];
            $params[':cat_id_str'] = (string)$catResolved['id'];
            $params[':cat_slug'] = $catResolved['slug'];
            $params[':cat_name'] = $catResolved['name'];
            $params[':cat_like'] = '%' . $catResolved['name'] . '%';
        } else {
            $where[] = "(LOWER(d.category) = LOWER(:cat) OR d.category LIKE :cat_like)";
            $params[':cat'] = $category;
            $params[':cat_like'] = '%' . $category . '%';
        }
    }

    if ($condition !== '' && strtolower($condition) !== 'all') {
        $where[] = "LOWER(COALESCE(d.condition, 'good')) = LOWER(:cond)";
        $params[':cond'] = $condition;
    }

    $whereSql = implode(' AND ', $where);

    $countStmt = $pdo->prepare("SELECT COUNT(*) FROM donations d WHERE {$whereSql}");
    $countStmt->execute($params);
    $total = (int)$countStmt->fetchColumn();

    $sql = "
        SELECT d.id,
               d.title,
               d.description,
               d.category_id,
               d.category,
               d.quantity,
               COALESCE(d.condition, 'good') AS condition_type,
               COALESCE(d.city, d.location, 'Metro Manila') AS pickup_city,
               COALESCE(d.barangay, '') AS pickup_barangay,
               COALESCE(d.handover_method, 'pickup') AS pickup_method,
               d.image_url,
               d.created_at,
               COALESCE(u.verification_status, 'unverified') AS donor_verification_status
        FROM donations d
        LEFT JOIN users u ON d.donor_id = u.id
        WHERE {$whereSql}
        ORDER BY d.created_at DESC
        LIMIT :limit OFFSET :offset
    ";

    $stmt = $pdo->prepare($sql);
    foreach ($params as $k => $v) {
        $stmt->bindValue($k, $v, PDO::PARAM_STR);
    }
    $stmt->bindValue(':limit', $perPage, PDO::PARAM_INT);
    $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
    $stmt->execute();

    $items = [];
    while ($row = $stmt->fetch()) {
        $catResolved = icd_resolve_category($pdo, $row['category'] ?? '', $row['category_id'] ?? null);
        $items[] = [
            'id'                => (int)$row['id'],
            'title'             => (string)$row['title'],
            'description'       => (string)($row['description'] ?? ''),
            'category_id'       => $catResolved['id'],
            'category_slug'     => $catResolved['slug'],
            'category_name'     => $catResolved['name'],
            'quantity_total'    => (int)($row['quantity'] ?? 1),
            'quantity_reserved' => 0,
            'quantity_claimed'  => 0,
            'available_quantity'=> (int)($row['quantity'] ?? 1),
            'condition_type'    => (string)($row['condition_type'] ?? 'good'),
            'pickup_city'       => (string)($row['pickup_city'] ?? 'Metro Manila'),
            'pickup_barangay'   => (string)($row['pickup_barangay'] ?? ''),
            'pickup_method'     => (string)($row['pickup_method'] ?? 'pickup'),
            'image_url'         => $row['image_url'] ?: 'assets/images/placeholder.svg',
            'donor_verified'    => (($row['donor_verification_status'] ?? 'unverified') === 'verified'),
            'created_at'        => $row['created_at'],
        ];
    }

    echo json_encode([
        'success'  => true,
        'data'     => $items,
        'total'    => $total,
        'page'     => $page,
        'per_page' => $perPage,
    ]);
} catch (Throwable $e) {
    error_log('public_donations GET error: ' . $e->getMessage());
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => 'Failed to retrieve available donations.',
    ]);
}
