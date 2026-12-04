<?php
/**
 * iCareDonate — Administrative Donation Management & Moderation Endpoint
 * actions/admin_donations.php
 *
 * GET: Retrieves real donation records from MySQL with category & status filters.
 * POST: Handles authentic moderation actions: approve, reject, archive, restore.
 */

declare(strict_types=1);

require_once __DIR__ . '/../includes/admin_auth.php';
require_once __DIR__ . '/../includes/achievements.php';
require_once __DIR__ . '/../includes/categories.php';

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store, no-cache, must-revalidate');

$pdo = getDB();
if ($pdo === null) {
    http_response_code(503);
    echo json_encode([
        'success' => false,
        'error'   => 'Database connection is currently unavailable.',
        'code'    => 'DB_UNAVAILABLE'
    ]);
    exit;
}

$admin = requireAdminRoleApi($pdo, ['donation_admin']);

function icd_admin_category_label(?string $raw): string {
    $val = trim((string)$raw);
    if ($val === '') return 'General';
    $map = [
        '1' => 'Food & Groceries',
        '2' => 'School Supplies',
        '3' => 'Clothing & Shoes',
        '4' => 'Medical & First Aid',
        '5' => 'Household Essentials',
        '6' => 'Books & Educational',
        '7' => 'Toys & Games',
        '8' => 'Electronics & Devices',
        '9' => 'Other Essentials',
        'food-groceries' => 'Food & Groceries',
        'school-supplies' => 'School Supplies',
        'clothing-shoes' => 'Clothing & Shoes',
        'medical-first-aid' => 'Medical & First Aid',
        'medical-hygiene' => 'Medical & First Aid',
        'household-goods' => 'Household Essentials',
        'household-essentials' => 'Household Essentials',
        'books-educational' => 'Books & Educational',
        'toys-games' => 'Toys & Games',
        'electronics-gadgets' => 'Electronics & Devices',
        'electronics-devices' => 'Electronics & Devices',
        'other-essentials' => 'Other Essentials',
    ];
    $key = strtolower($val);
    return $map[$key] ?? $val;
}

// ─────────────────────────────────────────────────────────────
// POST: Moderation Actions (Approve, Reject, Archive, Restore)
// ─────────────────────────────────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $rawInput = file_get_contents('php://input');
    $payload  = json_decode($rawInput, true) ?? $_POST;
    if (!icd_verify_csrf_request(is_array($payload) ? $payload : null)) {
        http_response_code(403);
        echo json_encode(['success' => false, 'message' => 'Invalid security token. Please refresh and try again.']);
        exit;
    }

    $action     = trim((string)($payload['action'] ?? ''));
    $donationId = (int)($payload['id'] ?? 0);
    $reason     = trim((string)($payload['reason'] ?? ''));

    if ($donationId <= 0) {
        http_response_code(422);
        echo json_encode(['success' => false, 'message' => 'Valid donation ID is required.']);
        exit;
    }

    try {
        // Find existing donation
        $stmtFind = $pdo->prepare('SELECT id, donor_id, title, description, category, quantity, city, location, image_url, status FROM donations WHERE id = :id LIMIT 1');
        $stmtFind->execute([':id' => $donationId]);
        $donation = $stmtFind->fetch();

        if (!$donation) {
            http_response_code(404);
            echo json_encode(['success' => false, 'message' => 'Donation record not found.']);
            exit;
        }

        $donorId = (int)$donation['donor_id'];
        $title   = $donation['title'];

        switch ($action) {
            case 'approve':
                $missingFields = [];
                if (mb_strlen(trim((string)($donation['title'] ?? ''))) < 3) {
                    $missingFields[] = 'title';
                }
                if (mb_strlen(trim((string)($donation['description'] ?? ''))) < 10) {
                    $missingFields[] = 'description (min 10 characters)';
                }
                if (trim((string)($donation['category'] ?? '')) === '') {
                    $missingFields[] = 'category';
                }
                if ((int)($donation['quantity'] ?? 0) < 1) {
                    $missingFields[] = 'quantity';
                }
                $hasLoc = trim((string)($donation['city'] ?? '')) !== '' || trim((string)($donation['location'] ?? '')) !== '';
                if (!$hasLoc) {
                    $missingFields[] = 'pickup location/city';
                }
                $hasPhoto = trim((string)($donation['image_url'] ?? '')) !== '';
                if (!$hasPhoto) {
                    try {
                        $imgCntStmt = $pdo->prepare('SELECT COUNT(*) FROM donation_images WHERE donation_id = :did');
                        $imgCntStmt->execute([':did' => $donationId]);
                        $hasPhoto = ((int)$imgCntStmt->fetchColumn() > 0);
                    } catch (PDOException $e) {}
                }
                if (!$hasPhoto) {
                    $missingFields[] = 'at least 1 item photo';
                }
                if (!empty($missingFields)) {
                    http_response_code(422);
                    echo json_encode([
                        'success' => false,
                        'code'    => 'INCOMPLETE_LISTING',
                        'message' => 'Cannot approve listing: missing or incomplete required fields (' . implode(', ', $missingFields) . '). Request clarification from the donor instead.',
                    ]);
                    exit;
                }

                $stmtUpdate = $pdo->prepare("UPDATE donations SET status = 'approved', updated_at = NOW() WHERE id = :id");
                $stmtUpdate->execute([':id' => $donationId]);

                // Create notification for donor
                try {
                    $stmtNotif = $pdo->prepare("
                        INSERT INTO notifications (user_id, title, message, type, is_read, created_at)
                        VALUES (:uid, 'Donation Listing Approved', :msg, 'donation', 0, NOW())
                    ");
                    $stmtNotif->execute([
                        ':uid' => $donorId,
                        ':msg' => 'Your donation listing "' . $title . '" has been verified and published to the public directory.'
                    ]);
                } catch (PDOException $e) {}

                logAdminAction($pdo, 'DONATION_APPROVED', $admin['id'], $admin['name'], 'donation', $donationId, "Approved listing {$title}", $reason ?: 'Listing verified');
                icd_evaluate_user_achievements($pdo, $donorId);

                echo json_encode([
                    'success' => true,
                    'message' => "Donation #{$donationId} (\"{$title}\") has been approved and published.",
                    'status'  => 'approved'
                ]);
                exit;

            case 'reject':
                if ($reason === '') {
                    $reason = 'Listing did not meet donation verification guidelines.';
                }

                $stmtUpdate = $pdo->prepare("UPDATE donations SET status = 'rejected', rejection_reason = :reason, updated_at = NOW() WHERE id = :id");
                $stmtUpdate->execute([':reason' => $reason, ':id' => $donationId]);

                // Notify donor
                try {
                    $stmtNotif = $pdo->prepare("
                        INSERT INTO notifications (user_id, title, message, type, is_read, created_at)
                        VALUES (:uid, 'Donation Review Update', :msg, 'donation', 0, NOW())
                    ");
                    $stmtNotif->execute([
                        ':uid' => $donorId,
                        ':msg' => 'Your donation listing "' . $title . '" could not be approved at this time: ' . $reason
                    ]);
                } catch (PDOException $e) {}

                logAdminAction($pdo, 'DONATION_REJECTED', $admin['id'], $admin['name'], 'donation', $donationId, "Rejected listing {$title}", $reason);

                echo json_encode([
                    'success' => true,
                    'message' => "Donation #{$donationId} has been rejected.",
                    'status'  => 'rejected'
                ]);
                exit;

            case 'archive':
                if ($reason === '') {
                    $reason = 'Archived by administrator.';
                }
                $prevStatus = strtolower((string)($donation['status'] ?? 'pending'));

                $stmtUpdate = $pdo->prepare("UPDATE donations SET status = 'archived', archived_reason = :reason, updated_at = NOW() WHERE id = :id");
                $stmtUpdate->execute([':reason' => $reason, ':id' => $donationId]);

                logAdminAction($pdo, 'DONATION_ARCHIVED', $admin['id'], $admin['name'], 'donation', $donationId, "Archived listing {$title} [prev_status={$prevStatus}]", $reason);

                echo json_encode([
                    'success' => true,
                    'message' => "Donation #{$donationId} has been archived and hidden from public view.",
                    'status'  => 'archived'
                ]);
                exit;

            case 'restore':
                $currentStatus = strtolower((string)($donation['status'] ?? ''));
                if (!in_array($currentStatus, ['rejected', 'archived', 'cancelled'], true)) {
                    http_response_code(409);
                    echo json_encode(['success' => false, 'message' => "Donation #{$donationId} is already active ({$currentStatus})."]);
                    exit;
                }

                // Rejected donations must return to pending review; archived donations return to their
                // previously recorded valid status if safely established, otherwise pending review.
                $targetStatus = 'pending';
                if ($currentStatus === 'archived') {
                    try {
                        $prevStmt = $pdo->prepare("
                            SELECT details
                            FROM audit_logs
                            WHERE action = 'DONATION_ARCHIVED' AND target_type = 'donation' AND target_id = :id
                            ORDER BY id DESC
                            LIMIT 1
                        ");
                        $prevStmt->execute([':id' => $donationId]);
                        $prevDetails = (string)$prevStmt->fetchColumn();
                        if (preg_match('/\[prev_status=(pending|approved)\]/', $prevDetails, $m)) {
                            $targetStatus = $m[1];
                        }
                    } catch (PDOException $e) {}
                }

                $stmtUpdate = $pdo->prepare("UPDATE donations SET status = :st, updated_at = NOW() WHERE id = :id");
                $stmtUpdate->execute([':st' => $targetStatus, ':id' => $donationId]);

                $targetLabel = $targetStatus === 'approved' ? 'Approved / Active' : 'Pending Review';
                logAdminAction(
                    $pdo,
                    'DONATION_RESTORED',
                    $admin['id'],
                    $admin['name'],
                    'donation',
                    $donationId,
                    "Restored listing {$title} from {$currentStatus} to {$targetStatus}",
                    $reason !== '' ? $reason : "Restored to {$targetLabel}"
                );

                echo json_encode([
                    'success' => true,
                    'message' => "Donation #{$donationId} restored to {$targetLabel}.",
                    'status'  => $targetStatus
                ]);
                exit;

            default:
                http_response_code(400);
                echo json_encode(['success' => false, 'message' => 'Unsupported moderation action specified.']);
                exit;
        }

    } catch (Throwable $e) {
        http_response_code(500);
        echo json_encode(['success' => false, 'message' => 'Failed to process moderation action.']);
        exit;
    }
}

// ─────────────────────────────────────────────────────────────
// GET: Query Donation Records
// ─────────────────────────────────────────────────────────────
$singleId = isset($_GET['id']) ? (int)$_GET['id'] : 0;
$status   = trim((string)($_GET['status'] ?? 'all'));
$category = trim((string)($_GET['category'] ?? ''));
$search   = trim((string)($_GET['search'] ?? $_GET['q'] ?? ''));

try {
    // Single donation inspection
    if ($singleId > 0) {
        $stmtSingle = $pdo->prepare("
            SELECT d.*, d.donor_id AS user_id, COALESCE(d.unit, 'items') AS unit,
                   d.condition AS condition_type, COALESCE(d.city, d.location, 'Metro Manila') AS pickup_city,
                   COALESCE((SELECT di.file_path FROM donation_images di WHERE di.donation_id = d.id ORDER BY di.is_primary DESC, di.sort_order ASC, di.id ASC LIMIT 1), d.image_url) AS primary_image,
                   u.name AS donor_name, u.email AS donor_email
            FROM donations d
            LEFT JOIN users u ON d.donor_id = u.id
            WHERE d.id = :id
            LIMIT 1
        ");
        $stmtSingle->execute([':id' => $singleId]);
        $row = $stmtSingle->fetch();

        if (!$row) {
            http_response_code(404);
            echo json_encode(['success' => false, 'message' => 'Donation record not found.']);
            exit;
        }

        try {
            $imgStmt = $pdo->prepare("SELECT id, file_path, is_primary, sort_order FROM donation_images WHERE donation_id = :did ORDER BY is_primary DESC, sort_order ASC, id ASC");
            $imgStmt->execute([':did' => $singleId]);
            $row['images'] = $imgStmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            $row['images'] = [];
        }

        $resolvedCat = icd_resolve_category($pdo, $row['category'] ?? '', $row['category_id'] ?? null);
        $row['category_name'] = $resolvedCat['name'];
        $row['category_slug'] = $resolvedCat['slug'];
        if (empty($row['category_id']) && !empty($resolvedCat['id'])) {
            $row['category_id'] = $resolvedCat['id'];
        }

        echo json_encode(['success' => true, 'donation' => $row, 'data' => $row]);
        exit;
    }

    // Shared filter conditions for both listing and counts (BUG 3.5-020 / 3.5-021)
    $baseWhere = ' WHERE 1=1';
    $baseParams = [];

    if ($category !== '') {
        $baseWhere .= ' AND d.category = :category';
        $baseParams[':category'] = $category;
    }

    if ($search !== '') {
        $baseWhere .= ' AND (d.title LIKE :s OR d.description LIKE :s OR u.name LIKE :s OR d.city LIKE :s OR d.location LIKE :s)';
        $baseParams[':s'] = '%' . $search . '%';
    }

    $statusWhere = '';
    if ($status === 'pending') {
        $statusWhere = " AND d.status = 'pending'";
    } elseif ($status === 'approved') {
        $statusWhere = " AND d.status = 'approved'";
    } elseif ($status === 'archived') {
        // Rejected donations appear in the Archived admin view while retaining their 'rejected' status
        $statusWhere = " AND d.status IN ('archived', 'rejected')";
    } elseif ($status === 'rejected') {
        $statusWhere = " AND d.status = 'rejected'";
    } elseif ($status === 'all_active') {
        $statusWhere = " AND d.status IN ('pending', 'approved')";
    }

    // List donations with filters
    $sql = "
        SELECT d.*, d.donor_id AS user_id, COALESCE(d.unit, 'items') AS unit,
               d.condition AS condition_type, COALESCE(d.city, d.location, 'Metro Manila') AS pickup_city,
               COALESCE((SELECT di.file_path FROM donation_images di WHERE di.donation_id = d.id ORDER BY di.is_primary DESC, di.sort_order ASC, di.id ASC LIMIT 1), d.image_url) AS primary_image,
               u.name AS donor_name, u.email AS donor_email
        FROM donations d
        LEFT JOIN users u ON d.donor_id = u.id
        {$baseWhere}{$statusWhere}
        ORDER BY d.created_at DESC LIMIT 100
    ";

    $stmt = $pdo->prepare($sql);
    $stmt->execute($baseParams);
    $items = $stmt->fetchAll();
    foreach ($items as &$itemRow) {
        $resolvedCat = icd_resolve_category($pdo, $itemRow['category'] ?? '', $itemRow['category_id'] ?? null);
        $itemRow['category_name'] = $resolvedCat['name'];
        $itemRow['category_slug'] = $resolvedCat['slug'];
        if (empty($itemRow['category_id']) && !empty($resolvedCat['id'])) {
            $itemRow['category_id'] = $resolvedCat['id'];
        }
    }
    unset($itemRow);

    // Calculate queue totals using the same base filters
    $counts = [
        'pending'    => 0,
        'approved'   => 0,
        'archived'   => 0,
        'rejected'   => 0,
        'all_active' => 0,
        'all'        => 0,
    ];
    try {
        $cStmt = $pdo->prepare("
            SELECT
                SUM(CASE WHEN d.status = 'pending' THEN 1 ELSE 0 END) AS pending,
                SUM(CASE WHEN d.status = 'approved' THEN 1 ELSE 0 END) AS approved,
                SUM(CASE WHEN d.status IN ('archived', 'rejected') THEN 1 ELSE 0 END) AS archived,
                SUM(CASE WHEN d.status = 'rejected' THEN 1 ELSE 0 END) AS rejected,
                SUM(CASE WHEN d.status IN ('pending', 'approved') THEN 1 ELSE 0 END) AS all_active,
                COUNT(*) AS total
            FROM donations d
            LEFT JOIN users u ON d.donor_id = u.id
            {$baseWhere}
        ");
        $cStmt->execute($baseParams);
        $cRow = $cStmt->fetch();
        if ($cRow) {
            $counts = [
                'pending'    => (int)($cRow['pending'] ?? 0),
                'approved'   => (int)($cRow['approved'] ?? 0),
                'archived'   => (int)($cRow['archived'] ?? 0),
                'rejected'   => (int)($cRow['rejected'] ?? 0),
                'all_active' => (int)($cRow['all_active'] ?? 0),
                'all'        => (int)($cRow['total'] ?? 0),
            ];
        }
    } catch (PDOException $e) {}

    echo json_encode([
        'success'   => true,
        'counts'    => $counts,
        'donations' => $items,
        'data'      => $items,
    ]);

} catch (Throwable $e) {
    error_log('admin_donations query error: ' . $e->getMessage());
    http_response_code(500);
    $debug = (getenv('APP_DEBUG') === 'true');
    $payload = ['success' => false, 'message' => 'Failed to query donation records.'];
    if ($debug) {
        $payload['debug_error'] = $e->getMessage();
    }
    echo json_encode($payload);
}
