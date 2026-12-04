<?php
/**
 * iCareDonate — User Donation Listings & Self-Management Endpoint
 * actions/user_donations.php
 *
 * GET:  Retrieves authenticated user's donation listings (or single item ?id=).
 * POST: Allows authenticated donors to update listings, manage donation images
 *       (upload, delete, set primary, reorder), or archive/cancel listings.
 *       Enforces strict ownership, CSRF, active-claim & allocation protection.
 */

declare(strict_types=1);

require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/locations_psgc.php';
require_once __DIR__ . '/../includes/database.php';
require_once __DIR__ . '/../includes/file_storage.php';
require_once __DIR__ . '/../includes/categories.php';

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store, no-cache, must-revalidate');

$userId = getAuthenticatedUserId();
if ($userId === null) {
    http_response_code(401);
    echo json_encode([
        'success' => false,
        'message' => 'Unauthorized. Please log in to manage your donations.',
    ]);
    exit;
}

// Release PHP session file lock early on read-only GET requests so parallel portal fetches do not serialize
if ($_SERVER['REQUEST_METHOD'] === 'GET' && session_status() === PHP_SESSION_ACTIVE) {
    session_write_close();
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

/**
 * Fetch ordered gallery images for a donation (falls back to donations.image_url).
 */
function icd_get_donation_images(PDO $pdo, int $donationId, ?string $fallbackUrl = null): array
{
    $stmt = $pdo->prepare("
        SELECT id, file_path, uploaded_file_id, is_primary, sort_order
        FROM donation_images
        WHERE donation_id = :did
        ORDER BY is_primary DESC, sort_order ASC, id ASC
    ");
    $stmt->execute([':did' => $donationId]);
    $imgs = $stmt->fetchAll(PDO::FETCH_ASSOC);
    foreach ($imgs as &$r) {
        if (!empty($r['uploaded_file_id'])) {
            $r['file_path'] = 'actions/donation_image.php?id=' . (int)$r['id'];
        }
    }
    unset($r);

    if (empty($imgs) && $fallbackUrl !== null && trim($fallbackUrl) !== '') {
        $imgs = [[
            'id'         => 0,
            'file_path'  => trim($fallbackUrl),
            'is_primary' => 1,
            'sort_order' => 0,
        ]];
    }
    return array_map(static function (array $im): array {
        return [
            'id'         => (int)$im['id'],
            'file_path'  => (string)$im['file_path'],
            'is_primary' => ((int)$im['is_primary'] === 1),
            'sort_order' => (int)$im['sort_order'],
        ];
    }, $imgs);
}

/**
 * Compute committed quantity and active claim count for a donation.
 */
function icd_get_donation_allocation_stats(PDO $pdo, int $donationId, int $storedAllocated): array
{
    try {
        $stmt = $pdo->prepare("
            SELECT
                COALESCE(SUM(CASE WHEN status IN ('approved','preparing','ready_for_handover','completed') THEN allocated_quantity ELSE 0 END), 0) AS committed_qty,
                COALESCE(SUM(CASE WHEN status IN ('approved','preparing','ready_for_handover') THEN 1 ELSE 0 END), 0) AS active_claims
            FROM donation_allocations
            WHERE donation_id = :did
        ");
        $stmt->execute([':did' => $donationId]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC) ?: [];
        $committed = max($storedAllocated, (int)($row['committed_qty'] ?? 0));
        $activeClaims = (int)($row['active_claims'] ?? 0);
        return ['committed_quantity' => $committed, 'active_claim_count' => $activeClaims];
    } catch (PDOException $e) {
        return ['committed_quantity' => $storedAllocated, 'active_claim_count' => 0];
    }
}

/**
 * Sync donations.image_url to the primary image in donation_images.
 */
function icd_sync_primary_donation_image(PDO $pdo, int $donationId): ?string
{
    $stmt = $pdo->prepare("
        SELECT file_path FROM donation_images
        WHERE donation_id = :did
        ORDER BY is_primary DESC, sort_order ASC, id ASC
        LIMIT 1
    ");
    $stmt->execute([':did' => $donationId]);
    $path = $stmt->fetchColumn();
    $newUrl = ($path !== false && trim((string)$path) !== '') ? (string)$path : null;
    $pdo->prepare("UPDATE donations SET image_url = :img, updated_at = NOW() WHERE id = :did")
        ->execute([':img' => $newUrl, ':did' => $donationId]);
    return $newUrl;
}

// ─────────────────────────────────────────────────────────────
// POST: Donor Actions (Update, Image Management, Archive, Cancel)
// ─────────────────────────────────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $rawInput = file_get_contents('php://input');
    $jsonPayload = json_decode($rawInput, true);
    $payload  = is_array($jsonPayload) ? $jsonPayload : $_POST;

    if (!icd_verify_csrf_request(is_array($payload) ? $payload : null)) {
        http_response_code(403);
        echo json_encode(['success' => false, 'message' => 'Invalid security token. Please refresh and try again.']);
        exit;
    }

    $action     = trim((string)($payload['action'] ?? ''));
    $donationId = (int)($payload['id'] ?? ($payload['donation_id'] ?? 0));

    if ($donationId <= 0) {
        http_response_code(422);
        echo json_encode(['success' => false, 'message' => 'Valid donation ID is required.']);
        exit;
    }

    try {
        // Strict ownership check (prevents IDOR)
        $stmtCheck = $pdo->prepare('SELECT * FROM donations WHERE id = :id AND donor_id = :uid LIMIT 1');
        $stmtCheck->execute([':id' => $donationId, ':uid' => $userId]);
        $donation = $stmtCheck->fetch(PDO::FETCH_ASSOC);

        if (!$donation) {
            // Check if record exists at all to return accurate 403 vs 404
            $existsStmt = $pdo->prepare('SELECT id FROM donations WHERE id = :id LIMIT 1');
            $existsStmt->execute([':id' => $donationId]);
            if ($existsStmt->fetchColumn()) {
                http_response_code(403);
                echo json_encode(['success' => false, 'message' => 'You are not authorized to modify this donation listing.']);
            } else {
                http_response_code(404);
                echo json_encode(['success' => false, 'message' => 'Donation listing not found.']);
            }
            exit;
        }

        $allocStats = icd_get_donation_allocation_stats($pdo, $donationId, (int)($donation['allocated_quantity'] ?? 0));
        $committedQty = $allocStats['committed_quantity'];
        $activeClaims = $allocStats['active_claim_count'];

        if ($action === 'update') {
            if (!in_array($donation['status'], ['pending', 'approved'], true)) {
                http_response_code(409);
                echo json_encode(['success' => false, 'message' => 'Only pending or approved donations can be edited.']);
                exit;
            }

            $title       = trim((string)($payload['title'] ?? $donation['title']));
            $desc        = trim((string)($payload['description'] ?? ($donation['description'] ?? '')));
            $category    = trim((string)($payload['category'] ?? ($donation['category'] ?? 'other-essentials')));
            $qtyRaw      = $payload['quantity'] ?? $donation['quantity'];
            $unit        = trim((string)($payload['unit'] ?? ($donation['unit'] ?? 'items')));
            $city        = trim((string)($payload['city'] ?? ($donation['city'] ?? '')));
            $barangay    = trim((string)($payload['barangay'] ?? ($donation['barangay'] ?? '')));
            $location    = trim((string)($payload['location'] ?? ($payload['designated_location'] ?? ($donation['location'] ?? ''))));
            $handoverRaw = strtolower(trim((string)($payload['handover_method'] ?? ($donation['handover_method'] ?? 'pickup'))));
            $expiryType  = strtolower(trim((string)($payload['expiry_type'] ?? ($donation['expiry_type'] ?? 'non_perishable'))));
            $expiryDate  = trim((string)($payload['expiry_date'] ?? ($donation['expiry_date'] ?? '')));
            $shelfNote   = trim((string)($payload['shelf_life_note'] ?? ($donation['shelf_life_note'] ?? '')));

            $rawCond  = strtolower(trim((string)($payload['condition'] ?? ($donation['condition'] ?? 'good'))));
            $condMap  = [
                'brand new' => 'new', 'new' => 'new',
                'like new' => 'like_new', 'like_new' => 'like_new',
                'good' => 'good', 'fair' => 'fair', 'poor' => 'poor',
            ];
            $cond = $condMap[$rawCond] ?? '';
            if ($cond === '') {
                http_response_code(422);
                echo json_encode(['success' => false, 'message' => 'Please select a valid item condition.']);
                exit;
            }

            if (mb_strlen($title) < 3 || mb_strlen($title) > 150) {
                http_response_code(422);
                echo json_encode(['success' => false, 'message' => 'Donation title must be between 3 and 150 characters.']);
                exit;
            }
            if ($desc === '' || mb_strlen($desc) > 3000) {
                http_response_code(422);
                echo json_encode(['success' => false, 'message' => 'Description is required and must be 3,000 characters or fewer.']);
                exit;
            }
            if (!preg_match('/^\d+$/', trim((string)$qtyRaw))) {
                http_response_code(422);
                echo json_encode(['success' => false, 'message' => 'Quantity must be a whole number.']);
                exit;
            }
            $qty = (int)$qtyRaw;
            $minQty = max(1, $committedQty);
            if ($qty < $minQty || $qty > 10000) {
                $msg = $committedQty > 0
                    ? "Quantity cannot be reduced below {$committedQty} because {$committedQty} unit(s) are already committed to active or completed claims."
                    : 'Quantity must be between 1 and 10,000.';
                http_response_code(422);
                echo json_encode(['success' => false, 'message' => $msg]);
                exit;
            }
            $allowedUnits = ['pcs', 'packs', 'sets', 'kg'];
            $unitLower = strtolower($unit);
            if (!in_array($unitLower, $allowedUnits, true)) {
                http_response_code(422);
                echo json_encode(['success' => false, 'message' => 'Unit must be one of the following: pcs, packs, sets, or kg.']);
                exit;
            }
            $unit = $unitLower;
            $locCheck = icd_psgc_validate_location($city, $barangay, '', true);
            if (!$locCheck['valid']) {
                http_response_code(422);
                echo json_encode(['success' => false, 'field' => $locCheck['field'] ?? 'city', 'message' => $locCheck['error']]);
                exit;
            }
            $city     = $locCheck['city'];
            $barangay = $locCheck['barangay'];
            if (mb_strlen($location) > 255) {
                http_response_code(422);
                echo json_encode(['success' => false, 'message' => 'Designated location must not exceed 255 characters.']);
                exit;
            }

            $validHandover = ['pickup', 'meetup', 'delivery'];
            if (!in_array($handoverRaw, $validHandover, true)) {
                http_response_code(422);
                echo json_encode(['success' => false, 'message' => 'Please select a valid handover preference.']);
                exit;
            }

            $validExpiryTypes = ['non_perishable', 'has_expiry', 'limited_shelf_life'];
            if (!in_array($expiryType, $validExpiryTypes, true)) {
                http_response_code(422);
                echo json_encode(['success' => false, 'message' => 'Please select a valid expiry / shelf-life option.']);
                exit;
            }
            $dbExpiryDate = null;
            $dbShelfNote  = null;
            if ($expiryType === 'has_expiry') {
                if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $expiryDate) || !strtotime($expiryDate)) {
                    http_response_code(422);
                    echo json_encode(['success' => false, 'message' => 'Please enter a valid expiry date (YYYY-MM-DD).']);
                    exit;
                }
                $dbExpiryDate = $expiryDate;
            } elseif ($expiryType === 'limited_shelf_life') {
                if ($shelfNote === '' || mb_strlen($shelfNote) > 160) {
                    http_response_code(422);
                    echo json_encode(['success' => false, 'message' => 'Please provide a brief shelf-life note (1 to 160 characters).']);
                    exit;
                }
                $dbShelfNote = $shelfNote;
            }

            $finalLocation = $location !== '' ? $location : trim($barangay . ', ' . $city);

            // Active Claim & Handover Consistency Protection
            if ($activeClaims > 0) {
                $handoverChanged = ($handoverRaw !== (string)$donation['handover_method']);
                $locationChanged = (
                    $city !== (string)($donation['city'] ?? '') ||
                    $barangay !== (string)($donation['barangay'] ?? '') ||
                    $finalLocation !== (string)($donation['location'] ?? '')
                );
                if ($handoverChanged || $locationChanged) {
                    $confirmedImpact = filter_var($payload['confirm_active_claim_update'] ?? false, FILTER_VALIDATE_BOOLEAN);
                    if (!$confirmedImpact) {
                        http_response_code(409);
                        echo json_encode([
                            'success' => false,
                            'requires_claim_confirmation' => true,
                            'message' => 'This donation has active claims or ongoing handovers. Changing handover preference or location affects active claimants. Please confirm to notify them.',
                        ]);
                        exit;
                    }
                }
            }

            // Preserve verification workflow: approved listings changing core item attributes return to pending review
            $newStatus = $donation['status'];
            if ($donation['status'] === 'approved' && (
                $title !== $donation['title'] ||
                $category !== $donation['category'] ||
                $qty !== (int)$donation['quantity'] ||
                $cond !== $donation['condition']
            )) {
                $newStatus = 'pending';
            }

            $pdo->prepare("
                UPDATE donations
                SET title = :t,
                    description = :d,
                    category = :cat,
                    quantity = :q,
                    unit = :u,
                    `condition` = :cond,
                    city = :city,
                    barangay = :brgy,
                    location = :loc,
                    handover_method = :hm,
                    expiry_type = :et,
                    expiry_date = :ed,
                    shelf_life_note = :sn,
                    status = :st,
                    updated_at = NOW()
                WHERE id = :id AND donor_id = :uid
            ")->execute([
                ':t'    => $title,
                ':d'    => $desc,
                ':cat'  => $category !== '' ? $category : $donation['category'],
                ':q'    => $qty,
                ':u'    => $unit,
                ':cond' => $cond,
                ':city' => $city,
                ':brgy' => $barangay,
                ':loc'  => $finalLocation,
                ':hm'   => $handoverRaw,
                ':et'   => $expiryType,
                ':ed'   => $dbExpiryDate,
                ':sn'   => $dbShelfNote,
                ':st'   => $newStatus,
                ':id'   => $donationId,
                ':uid'  => $userId,
            ]);

            // Notify active claimants if handover/location changed on an active-claim donation
            if ($activeClaims > 0 && (
                $handoverRaw !== (string)$donation['handover_method'] ||
                $finalLocation !== (string)($donation['location'] ?? '')
            )) {
                try {
                    $cStmt = $pdo->prepare("
                        SELECT DISTINCT r.requester_id
                        FROM donation_allocations da
                        INNER JOIN requests r ON r.id = da.request_id
                        WHERE da.donation_id = :did
                          AND da.status IN ('approved','preparing','ready_for_handover')
                    ");
                    $cStmt->execute([':did' => $donationId]);
                    $insNotif = $pdo->prepare("
                        INSERT INTO notifications (user_id, title, message, type, is_read, created_at)
                        VALUES (:uid, :title, :msg, 'match', 0, NOW())
                    ");
                    foreach ($cStmt->fetchAll(PDO::FETCH_COLUMN) as $reqUid) {
                        $insNotif->execute([
                            ':uid'   => (int)$reqUid,
                            ':title' => 'Donation Handover Details Updated',
                            ':msg'   => 'The donor updated handover or location details for "' . $title . '". Please check Claims & Handovers.',
                        ]);
                    }
                } catch (Throwable $ne) {}
            }

            $msg = ($newStatus === 'pending' && $donation['status'] === 'approved')
                ? 'Donation updated and returned to coordinator review because core item details changed.'
                : 'Donation listing updated successfully.';

            echo json_encode([
                'success' => true,
                'message' => $msg,
                'status'  => $newStatus,
            ]);
            exit;
        }

        if ($action === 'upload_images') {
            if (!in_array($donation['status'], ['pending', 'approved'], true)) {
                http_response_code(409);
                echo json_encode(['success' => false, 'message' => 'Images can only be modified on pending or approved donations.']);
                exit;
            }

            if (empty($_FILES['images'])) {
                http_response_code(422);
                echo json_encode(['success' => false, 'message' => 'Please select at least one image to upload.']);
                exit;
            }

            $existingCountStmt = $pdo->prepare('SELECT COUNT(*) FROM donation_images WHERE donation_id = :did');
            $existingCountStmt->execute([':did' => $donationId]);
            $existingCount = (int)$existingCountStmt->fetchColumn();

            $files = $_FILES['images'];
            $names = is_array($files['name']) ? $files['name'] : [$files['name']];
            $tmps  = is_array($files['tmp_name']) ? $files['tmp_name'] : [$files['tmp_name']];
            $errs  = is_array($files['error']) ? $files['error'] : [$files['error']];
            $sizes = is_array($files['size']) ? $files['size'] : [$files['size']];

            if ($existingCount + count($names) > 6) {
                http_response_code(422);
                echo json_encode(['success' => false, 'message' => 'Maximum of 6 images allowed per donation listing.']);
                exit;
            }

            $maxBytes = 5 * 1024 * 1024;
            $validated = [];
            for ($i = 0; $i < count($names); $i++) {
                $oneFile = [
                    'name'     => $names[$i],
                    'tmp_name' => $tmps[$i] ?? '',
                    'error'    => $errs[$i] ?? UPLOAD_ERR_NO_FILE,
                    'size'     => $sizes[$i] ?? 0,
                ];
                $v = icd_validate_uploaded_image($oneFile, $maxBytes);
                if (empty($v['ok'])) {
                    http_response_code(422);
                    echo json_encode(['success' => false, 'message' => ($v['error'] ?? 'Invalid image.') . ' Existing images were preserved.']);
                    exit;
                }
                $validated[] = $v;
            }

            $maxSortStmt = $pdo->prepare('SELECT COALESCE(MAX(sort_order), -1) FROM donation_images WHERE donation_id = :did');
            $maxSortStmt->execute([':did' => $donationId]);
            $nextSort = ((int)$maxSortStmt->fetchColumn()) + 1;

            $pdo->beginTransaction();
            $insImg = $pdo->prepare("
                INSERT INTO donation_images (donation_id, file_path, uploaded_file_id, is_primary, sort_order)
                VALUES (:did, '', :ufid, :prim, :so)
            ");
            $updImgPath = $pdo->prepare("UPDATE donation_images SET file_path = :fp WHERE id = :id");
            foreach ($validated as $idx => $vItem) {
                $fileId = icd_store_uploaded_file($pdo, $userId, 'donation_image', 'donation', $donationId, $vItem);
                $isPrimary = ($existingCount === 0 && $idx === 0) ? 1 : 0;
                $insImg->execute([
                    ':did'  => $donationId,
                    ':ufid' => $fileId,
                    ':prim' => $isPrimary,
                    ':so'   => $nextSort++,
                ]);
                $newImgId = (int)$pdo->lastInsertId();
                $updImgPath->execute([
                    ':fp' => 'actions/donation_image.php?id=' . $newImgId,
                    ':id' => $newImgId,
                ]);
            }
            $pdo->commit();

            icd_sync_primary_donation_image($pdo, $donationId);
            $images = icd_get_donation_images($pdo, $donationId);

            echo json_encode([
                'success' => true,
                'message' => 'Image(s) uploaded successfully.',
                'images'  => $images,
            ]);
            exit;
        }

        if ($action === 'delete_image') {
            if (!in_array($donation['status'], ['pending', 'approved'], true)) {
                http_response_code(409);
                echo json_encode(['success' => false, 'message' => 'Images can only be removed on pending or approved donations.']);
                exit;
            }
            $imageId = (int)($payload['image_id'] ?? 0);
            if ($imageId <= 0) {
                http_response_code(422);
                echo json_encode(['success' => false, 'message' => 'Valid image ID is required.']);
                exit;
            }

            $imgStmt = $pdo->prepare('SELECT id, file_path, uploaded_file_id, is_primary FROM donation_images WHERE id = :iid AND donation_id = :did LIMIT 1');
            $imgStmt->execute([':iid' => $imageId, ':did' => $donationId]);
            $imgRow = $imgStmt->fetch(PDO::FETCH_ASSOC);
            if (!$imgRow) {
                http_response_code(404);
                echo json_encode(['success' => false, 'message' => 'Image not found for this donation.']);
                exit;
            }

            if ($activeClaims > 0 && (int)$imgRow['is_primary'] === 1) {
                $cntStmt = $pdo->prepare('SELECT COUNT(*) FROM donation_images WHERE donation_id = :did');
                $cntStmt->execute([':did' => $donationId]);
                if ((int)$cntStmt->fetchColumn() <= 1) {
                    http_response_code(409);
                    echo json_encode(['success' => false, 'message' => 'Cannot remove the only primary image while active claims exist. Upload another image first.']);
                    exit;
                }
            }

            $pdo->prepare('DELETE FROM donation_images WHERE id = :iid AND donation_id = :did')
                ->execute([':iid' => $imageId, ':did' => $donationId]);

            if (!empty($imgRow['uploaded_file_id'])) {
                $pdo->prepare("DELETE FROM uploaded_files WHERE id = :ufid AND entity_type = 'donation' AND entity_id = :did")
                    ->execute([':ufid' => (int)$imgRow['uploaded_file_id'], ':did' => $donationId]);
            }

            // Promote next image if primary was deleted
            if ((int)$imgRow['is_primary'] === 1) {
                $nextId = $pdo->prepare('SELECT id FROM donation_images WHERE donation_id = :did ORDER BY sort_order ASC, id ASC LIMIT 1');
                $nextId->execute([':did' => $donationId]);
                $promoteId = $nextId->fetchColumn();
                if ($promoteId) {
                    $pdo->prepare('UPDATE donation_images SET is_primary = 1 WHERE id = :id')->execute([':id' => (int)$promoteId]);
                }
            }

            // Safely unlink file only if inside uploads/donations/
            $baseUploadDir = realpath(__DIR__ . '/../uploads/donations');
            $candidate = realpath(__DIR__ . '/../' . ltrim((string)$imgRow['file_path'], '/\\'));
            if ($baseUploadDir && $candidate && str_starts_with($candidate, $baseUploadDir . DIRECTORY_SEPARATOR) && is_file($candidate)) {
                @unlink($candidate);
            }

            icd_sync_primary_donation_image($pdo, $donationId);
            echo json_encode([
                'success' => true,
                'message' => 'Image removed successfully.',
                'images'  => icd_get_donation_images($pdo, $donationId),
            ]);
            exit;
        }

        if ($action === 'set_primary_image') {
            if (!in_array($donation['status'], ['pending', 'approved'], true)) {
                http_response_code(409);
                echo json_encode(['success' => false, 'message' => 'Images can only be updated on pending or approved donations.']);
                exit;
            }
            $imageId = (int)($payload['image_id'] ?? 0);
            $chk = $pdo->prepare('SELECT id FROM donation_images WHERE id = :iid AND donation_id = :did LIMIT 1');
            $chk->execute([':iid' => $imageId, ':did' => $donationId]);
            if (!$chk->fetchColumn()) {
                http_response_code(404);
                echo json_encode(['success' => false, 'message' => 'Image not found for this donation.']);
                exit;
            }
            $pdo->prepare('UPDATE donation_images SET is_primary = 0 WHERE donation_id = :did')->execute([':did' => $donationId]);
            $pdo->prepare('UPDATE donation_images SET is_primary = 1 WHERE id = :iid AND donation_id = :did')
                ->execute([':iid' => $imageId, ':did' => $donationId]);

            icd_sync_primary_donation_image($pdo, $donationId);
            echo json_encode([
                'success' => true,
                'message' => 'Primary image updated.',
                'images'  => icd_get_donation_images($pdo, $donationId),
            ]);
            exit;
        }

        if ($action === 'reorder_images') {
            if (!in_array($donation['status'], ['pending', 'approved'], true)) {
                http_response_code(409);
                echo json_encode(['success' => false, 'message' => 'Images can only be reordered on pending or approved donations.']);
                exit;
            }
            $order = $payload['order'] ?? [];
            if (!is_array($order) || empty($order)) {
                http_response_code(422);
                echo json_encode(['success' => false, 'message' => 'Valid image order array is required.']);
                exit;
            }
            $upd = $pdo->prepare('UPDATE donation_images SET sort_order = :so WHERE id = :iid AND donation_id = :did');
            foreach (array_values($order) as $idx => $imgId) {
                $upd->execute([':so' => (int)$idx, ':iid' => (int)$imgId, ':did' => $donationId]);
            }
            echo json_encode([
                'success' => true,
                'message' => 'Image order updated.',
                'images'  => icd_get_donation_images($pdo, $donationId),
            ]);
            exit;
        }

        if ($action === 'archive' || $action === 'cancel') {
            if ($activeClaims > 0) {
                http_response_code(409);
                echo json_encode(['success' => false, 'message' => 'Cannot withdraw or archive a donation with active allocations.']);
                exit;
            }

            $newStatus = ($action === 'archive') ? 'archived' : 'cancelled';
            $stmtUpdate = $pdo->prepare("UPDATE donations SET status = :status, updated_at = NOW() WHERE id = :id AND donor_id = :uid");
            $stmtUpdate->execute([':status' => $newStatus, ':id' => $donationId, ':uid' => $userId]);

            echo json_encode([
                'success' => true,
                'message' => 'Donation listing updated successfully.',
                'new_status' => $newStatus
            ]);
            exit;
        }

        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'Invalid action requested.']);
        exit;

    } catch (PDOException $e) {
        error_log('Error in user_donations.php POST: ' . $e->getMessage());
        http_response_code(500);
        echo json_encode(['success' => false, 'message' => 'Database error executing request.']);
        exit;
    }
}

// ─────────────────────────────────────────────────────────────
// GET: Retrieve User's Donation Listings
// ─────────────────────────────────────────────────────────────
try {
    // Single Item Lookup: GET ?id={donationId}
    $singleId = (int)($_GET['id'] ?? 0);
    if ($singleId > 0) {
        $stmtSingle = $pdo->prepare("
            SELECT d.*,
                   d.donor_id AS user_id,
                   COALESCE(d.condition, 'good') AS condition_type,
                   COALESCE(d.condition, 'good') AS item_condition,
                   COALESCE(d.city, d.location, 'Metro Manila') AS pickup_city,
                   COALESCE(d.barangay, '') AS pickup_barangay,
                   COALESCE(d.location, '') AS designated_location,
                   COALESCE(d.handover_method, 'pickup') AS pickup_method,
                   COALESCE(NULLIF(d.unit, ''), 'items') AS unit,
                   u.name AS donor_name,
                   u.email AS donor_email,
                   COALESCE(u.verification_status, 'unverified') AS donor_verification_status
            FROM donations d
            LEFT JOIN users u ON d.donor_id = u.id
            WHERE d.id = :id
            LIMIT 1
        ");
        $stmtSingle->execute([':id' => $singleId]);
        $row = $stmtSingle->fetch(PDO::FETCH_ASSOC);

        if (!$row) {
            http_response_code(404);
            echo json_encode(['success' => false, 'message' => 'Donation record not found.']);
            exit;
        }

        $isOwner = ((int)$row['donor_id'] === (int)$userId);
        $isApproved = in_array(strtolower((string)$row['status']), ['approved', 'active', 'matched', 'completed'], true);
        $adminRoles = ['admin', 'head_admin', 'superadmin', 'moderator', 'donation_admin', 'campaign_admin', 'support_admin'];
        $isAdmin = in_array(strtolower((string)($_SESSION['icd_role'] ?? '')), $adminRoles, true);

        if (!$isOwner && !$isApproved && !$isAdmin) {
            http_response_code(403);
            echo json_encode(['success' => false, 'message' => 'You do not have permission to view this private donation listing.']);
            exit;
        }

        if (!$isOwner && !$isAdmin) {
            unset($row['donor_email']);
        }

        $allocStats = icd_get_donation_allocation_stats($pdo, $singleId, (int)($row['allocated_quantity'] ?? 0));
        $images = icd_get_donation_images($pdo, $singleId, $row['image_url'] ?? null);

        $row['committed_quantity'] = $allocStats['committed_quantity'];
        $row['active_claim_count'] = $allocStats['active_claim_count'];
        $row['available_quantity'] = max(0, (int)($row['quantity'] ?? 1) - $allocStats['committed_quantity']);
        $row['quantity_total']     = (int)($row['quantity'] ?? 1);
        $row['formatted_date']     = date('M j, Y', strtotime((string)$row['created_at']));
        $row['ref_code']           = 'REF-' . str_pad((string)$row['id'], 5, '0', STR_PAD_LEFT);
        $resolvedCat = icd_resolve_category($pdo, $row['category'] ?? '', $row['category_id'] ?? null);
        $row['category_id']        = $resolvedCat['id'];
        $row['category']           = $resolvedCat['slug'];
        $row['category_slug']      = $resolvedCat['slug'];
        $row['category_name']      = $resolvedCat['name'];
        $row['donor_verified']     = (($row['donor_verification_status'] ?? 'unverified') === 'verified');
        unset($row['donor_verification_status']);
        $row['images']             = $images;
        $row['image_url']          = !empty($images) ? $images[0]['file_path'] : ($row['image_url'] ?: '../assets/images/placeholder.svg');

        echo json_encode(['success' => true, 'donation' => $row, 'data' => $row]);
        exit;
    }

    // List Query: User Listings or Public Browse
    $statusFilter = trim((string)($_GET['status'] ?? 'all'));
    $search       = trim((string)($_GET['q'] ?? ''));
    $category     = trim((string)($_GET['category'] ?? ''));
    $sort         = trim((string)($_GET['sort'] ?? 'newest'));
    $isBrowse     = isset($_GET['browse']) || (isset($_GET['scope']) && $_GET['scope'] === 'browse');

    if ($isBrowse) {
        $sql = "SELECT d.*,
                       COALESCE(d.condition, 'good') AS item_condition,
                       COALESCE(d.condition, 'good') AS condition_type,
                       COALESCE(d.city, d.location, 'Metro Manila') AS pickup_city,
                       COALESCE(d.barangay, '') AS pickup_barangay,
                       COALESCE(d.location, '') AS designated_location,
                       COALESCE(d.handover_method, 'pickup') AS pickup_method,
                       COALESCE(NULLIF(d.unit, ''), 'items') AS unit,
                       u.name AS donor_name,
                       COALESCE(u.verification_status, 'unverified') AS donor_verification_status
                FROM donations d
                LEFT JOIN users u ON d.donor_id = u.id
                WHERE d.status = 'approved' AND COALESCE(d.quantity, 0) > 0";
        $params = [];
    } else {
        $sql = "SELECT d.*,
                       COALESCE(d.condition, 'good') AS item_condition,
                       COALESCE(d.condition, 'good') AS condition_type,
                       COALESCE(d.city, d.location, 'Metro Manila') AS pickup_city,
                       COALESCE(d.barangay, '') AS pickup_barangay,
                       COALESCE(d.location, '') AS designated_location,
                       COALESCE(d.handover_method, 'pickup') AS pickup_method,
                       COALESCE(NULLIF(d.unit, ''), 'items') AS unit
                FROM donations d
                WHERE d.donor_id = :uid";
        $params = [':uid' => $userId];
    }

    if ($statusFilter !== '' && $statusFilter !== 'all') {
        if ($statusFilter === 'active' || $statusFilter === 'approved') {
            $sql .= " AND d.status = 'approved'";
        } elseif ($statusFilter === 'pending') {
            $sql .= " AND d.status = 'pending'";
        } elseif ($statusFilter === 'archived') {
            $sql .= " AND d.status = 'archived'";
        } elseif ($statusFilter === 'rejected' || $statusFilter === 'cancelled') {
            $sql .= " AND d.status = 'rejected'";
        }
    }

    if ($category !== '' && $category !== 'all' && $category !== '0') {
        $categoryIdMap = [
            '1' => ['food-groceries', 'Food & Groceries'],
            '2' => ['school-supplies', 'School Supplies'],
            '3' => ['clothing-shoes', 'Clothing & Shoes'],
            '4' => ['medical-first-aid', 'Medical & First Aid', 'medical-hygiene'],
            '5' => ['household-goods', 'Household Goods', 'household-essentials'],
            '6' => ['books-educational', 'Books & Educational'],
            '7' => ['toys-games', 'Toys & Games'],
            '8' => ['electronics-gadgets', 'Electronics & Gadgets', 'electronics-devices'],
            '9' => ['other-essentials', 'Other Essentials'],
        ];
        if (isset($categoryIdMap[$category])) {
            $mapped = $categoryIdMap[$category];
            $catConds = [];
            foreach ($mapped as $idx => $val) {
                $k1 = ':cat_m_' . $idx;
                $k2 = ':cat_ml_' . $idx;
                $catConds[] = "d.category = {$k1} OR d.category LIKE {$k2}";
                $params[$k1] = $val;
                $params[$k2] = '%' . $val . '%';
            }
            $sql .= " AND (" . implode(' OR ', $catConds) . ")";
        } else {
            $sql .= " AND (d.category = :category OR d.category LIKE :category_like)";
            $params[':category'] = $category;
            $params[':category_like'] = '%' . $category . '%';
        }
    }

    if ($search !== '') {
        $sql .= " AND (d.title LIKE :s1 OR d.category LIKE :s2 OR d.description LIKE :s3)";
        $like = '%' . $search . '%';
        $params[':s1'] = $like;
        $params[':s2'] = $like;
        $params[':s3'] = $like;
    }

    if ($sort === 'oldest') {
        $sql .= " ORDER BY d.created_at ASC";
    } elseif ($sort === 'quantity') {
        $sql .= " ORDER BY d.quantity DESC";
    } else {
        $sql .= " ORDER BY d.created_at DESC";
    }
    if ($isBrowse) {
        $sql .= " LIMIT 48";
    }

    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $items = [];

    while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
        $resolvedCat = icd_resolve_category($pdo, $row['category'] ?? '', $row['category_id'] ?? null);
        $items[] = [
            'id'                  => (int)$row['id'],
            'ref_code'            => 'REF-' . str_pad((string)$row['id'], 5, '0', STR_PAD_LEFT),
            'title'               => $row['title'],
            'description'         => $row['description'] ?? '',
            'category_id'         => $resolvedCat['id'],
            'category'            => $resolvedCat['slug'],
            'category_slug'       => $resolvedCat['slug'],
            'category_name'       => $resolvedCat['name'],
            'quantity'            => (int)($row['quantity'] ?? 1),
            'quantity_total'      => (int)($row['quantity'] ?? 1),
            'quantity_reserved'   => (int)($row['allocated_quantity'] ?? 0),
            'unit'                => $row['unit'] ?: 'items',
            'item_condition'      => $row['item_condition'] ?: 'Good',
            'condition_type'      => $row['item_condition'] ?: 'good',
            'status'              => $row['status'],
            'image_url'           => $row['image_url'] ?: '../assets/images/placeholder.svg',
            'primary_image'       => $row['image_url'] ?: '../assets/images/placeholder.svg',
            'donor_name'          => $row['donor_name'] ?? 'Community Donor',
            'donor_verified'      => (($row['donor_verification_status'] ?? 'unverified') === 'verified'),
            'pickup_city'         => $row['pickup_city'] ?? 'Metro Manila',
            'pickup_barangay'     => $row['pickup_barangay'] ?? '',
            'designated_location' => $row['designated_location'] ?? '',
            'pickup_method'       => $row['pickup_method'] ?? 'pickup',
            'expiry_type'         => $row['expiry_type'] ?? 'non_perishable',
            'expiry_date'         => $row['expiry_date'] ?? null,
            'shelf_life_note'     => $row['shelf_life_note'] ?? null,
            'created_at'          => $row['created_at'],
            'formatted_date'      => date('M j, Y', strtotime((string)$row['created_at'])),
        ];
    }

    $counts = [];
    if (!$isBrowse) {
        $countsStmt = $pdo->prepare("
            SELECT
                COUNT(*) AS total,
                SUM(CASE WHEN status = 'pending' THEN 1 ELSE 0 END) AS pending,
                SUM(CASE WHEN status = 'approved' THEN 1 ELSE 0 END) AS approved,
                SUM(CASE WHEN status = 'claimed' THEN 1 ELSE 0 END) AS matched,
                SUM(CASE WHEN status = 'completed' THEN 1 ELSE 0 END) AS completed,
                SUM(CASE WHEN status = 'archived' THEN 1 ELSE 0 END) AS archived,
                SUM(CASE WHEN status = 'rejected' THEN 1 ELSE 0 END) AS rejected
            FROM donations
            WHERE donor_id = :uid
        ");
        $countsStmt->execute([':uid' => $userId]);
        $counts = $countsStmt->fetch(PDO::FETCH_ASSOC) ?: [];
    }

    echo json_encode([
        'success'   => true,
        'donations' => $items,
        'counts'    => [
            'all'       => (int)($counts['total'] ?? 0),
            'pending'   => (int)($counts['pending'] ?? 0),
            'approved'  => (int)($counts['approved'] ?? 0),
            'matched'   => (int)($counts['matched'] ?? 0),
            'completed' => (int)($counts['completed'] ?? 0),
            'archived'  => (int)($counts['archived'] ?? 0),
            'cancelled' => (int)($counts['rejected'] ?? 0),
        ]
    ]);

} catch (PDOException $e) {
    error_log('Error in user_donations.php GET: ' . $e->getMessage());
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => 'Failed to load donation listings.'
    ]);
}
