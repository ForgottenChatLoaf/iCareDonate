<?php
/**
 * iCareDonate — User Logistics & Handover Tracking Endpoint
 * actions/user_transactions.php
 *
 * GET:  Returns approved/active/completed matched allocations for the authenticated
 *       donor or requester, enforcing participant ownership and contact privacy.
 * POST: Allows verified participants to transition an active allocation to
 *       'ready_for_handover' or 'completed' with CSRF and transaction locking.
 */

declare(strict_types=1);

require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/database.php';

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store, no-cache, must-revalidate');

$userId = getAuthenticatedUserId();
if ($userId === null) {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Authentication required. Please log in.']);
    exit;
}

$pdo = getDB();
if ($pdo === null) {
    http_response_code(503);
    echo json_encode(['success' => false, 'message' => 'Database service is currently unavailable.']);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    try {
        $stmt = $pdo->prepare("
            SELECT
                da.id AS allocation_id,
                da.donation_id,
                da.request_id,
                da.allocated_quantity,
                da.status AS allocation_status,
                da.notes,
                da.completed_at,
                da.created_at,
                d.donor_id,
                d.title AS donation_title,
                d.unit AS donation_unit,
                d.handover_method,
                d.barangay AS donation_barangay,
                d.city AS donation_city,
                r.requester_id,
                r.item_title AS request_title,
                r.contact_number AS request_contact,
                r.barangay AS request_barangay,
                r.city AS request_city,
                donor.name AS donor_name,
                donor.phone AS donor_phone,
                donor.email AS donor_email,
                donor.barangay AS donor_barangay,
                donor.city AS donor_city,
                req_user.name AS requester_name,
                req_user.phone AS requester_phone,
                req_user.email AS requester_email,
                h.scheduled_at,
                h.status AS handover_status
            FROM donation_allocations da
            INNER JOIN donations d ON d.id = da.donation_id
            INNER JOIN requests r ON r.id = da.request_id
            INNER JOIN users donor ON donor.id = d.donor_id
            INNER JOIN users req_user ON req_user.id = r.requester_id
            LEFT JOIN handovers h ON h.donation_id = da.donation_id AND h.request_id = da.request_id
            WHERE (d.donor_id = :uid1 OR r.requester_id = :uid2)
              AND da.status IN ('approved', 'preparing', 'ready_for_handover', 'completed', 'cancelled')
            ORDER BY da.created_at DESC
        ");
        $stmt->execute([':uid1' => $userId, ':uid2' => $userId]);
        $rows = $stmt->fetchAll();

        // Also include approved/completed requests linked directly to a donation without a donation_allocations row
        $stmtLinked = $pdo->prepare("
            SELECT
                0 AS allocation_id,
                d.id AS donation_id,
                r.id AS request_id,
                r.quantity AS allocated_quantity,
                CASE WHEN r.status = 'completed' THEN 'completed' ELSE 'approved' END AS allocation_status,
                '' AS notes,
                CASE WHEN r.status = 'completed' THEN r.updated_at ELSE NULL END AS completed_at,
                r.created_at,
                d.donor_id,
                d.title AS donation_title,
                d.unit AS donation_unit,
                d.handover_method,
                d.barangay AS donation_barangay,
                d.city AS donation_city,
                r.requester_id,
                r.item_title AS request_title,
                r.contact_number AS request_contact,
                r.barangay AS request_barangay,
                r.city AS request_city,
                donor.name AS donor_name,
                donor.phone AS donor_phone,
                donor.email AS donor_email,
                donor.barangay AS donor_barangay,
                donor.city AS donor_city,
                req_user.name AS requester_name,
                req_user.phone AS requester_phone,
                req_user.email AS requester_email,
                h.scheduled_at,
                h.status AS handover_status
            FROM requests r
            INNER JOIN donations d ON d.id = r.donation_id
            INNER JOIN users donor ON donor.id = d.donor_id
            INNER JOIN users req_user ON req_user.id = r.requester_id
            LEFT JOIN handovers h ON h.donation_id = d.id AND h.request_id = r.id
            WHERE (d.donor_id = :uid1 OR r.requester_id = :uid2)
              AND r.status IN ('approved', 'completed')
              AND NOT EXISTS (
                  SELECT 1 FROM donation_allocations da2
                  WHERE da2.request_id = r.id AND da2.donation_id = d.id
              )
            ORDER BY r.created_at DESC
        ");
        $stmtLinked->execute([':uid1' => $userId, ':uid2' => $userId]);
        $linkedRows = $stmtLinked->fetchAll();
        if (!empty($linkedRows)) {
            $rows = array_merge($rows, $linkedRows);
            usort($rows, static function (array $a, array $b): int {
                return strcmp((string)($b['created_at'] ?? ''), (string)($a['created_at'] ?? ''));
            });
        }

        $transactions = [];
        foreach ($rows as $row) {
            $isDonor = ((int)$row['donor_id'] === $userId);
            $activePrivacyStatuses = ['approved', 'preparing', 'ready_for_handover', 'completed'];
            $canRevealContact = in_array($row['allocation_status'], $activePrivacyStatuses, true);

            $counterpartyName = $isDonor ? ($row['requester_name'] ?? 'Matched Requester') : ($row['donor_name'] ?? 'Matched Donor');
            $counterpartyPhone = '';
            $counterpartyEmail = '';
            $counterpartyLocation = '';

            if ($canRevealContact) {
                if ($isDonor) {
                    $rawPhone = trim((string)($row['request_contact'] ?: $row['requester_phone'] ?: ''));
                    $rawEmail = trim((string)($row['requester_email'] ?: ''));
                    $parts = array_filter([$row['request_barangay'] ?? '', $row['request_city'] ?? '']);
                } else {
                    $rawPhone = trim((string)($row['donor_phone'] ?: ''));
                    $rawEmail = trim((string)($row['donor_email'] ?: ''));
                    $parts = array_filter([$row['donation_barangay'] ?: ($row['donor_barangay'] ?? ''), $row['donation_city'] ?: ($row['donor_city'] ?? '')]);
                }
                // Validate and sanitize contact details before returning to client
                $cleanPhone = preg_replace('/[^\d+\-\s()]/', '', $rawPhone);
                $counterpartyPhone = (strlen(preg_replace('/\D/', '', $cleanPhone)) >= 7) ? trim($cleanPhone) : '';
                $validEmail = filter_var($rawEmail, FILTER_VALIDATE_EMAIL);
                $counterpartyEmail = $validEmail ? $validEmail : '';
                $counterpartyLocation = trim((string)preg_replace('/[\r\n\t]+/', ' ', implode(', ', $parts)));
            }

            $transactions[] = [
                'allocation_id'         => (int)$row['allocation_id'],
                'donation_id'           => (int)$row['donation_id'],
                'request_id'            => (int)$row['request_id'],
                'role'                  => $isDonor ? 'donor' : 'requester',
                'item_title'            => $row['donation_title'] ?: ($row['request_title'] ?: 'Matched Resource'),
                'allocated_quantity'    => (int)$row['allocated_quantity'],
                'unit'                  => $row['donation_unit'] ?: 'items',
                'status'                => $row['allocation_status'],
                'handover_method'       => $row['handover_method'] ?: 'pickup',
                'scheduled_at'          => $row['scheduled_at'],
                'completed_at'          => $row['completed_at'],
                'created_at'            => $row['created_at'],
                'notes'                 => $row['notes'] ?? '',
                'can_contact'           => $canRevealContact,
                'counterparty_name'     => $counterpartyName,
                'counterparty_phone'    => $counterpartyPhone,
                'counterparty_email'    => $counterpartyEmail,
                'counterparty_location' => $counterpartyLocation,
            ];
        }

        echo json_encode([
            'success'      => true,
            'transactions' => $transactions,
            'count'        => count($transactions),
        ]);
        exit;
    } catch (Throwable $e) {
        error_log('user_transactions GET error: ' . $e->getMessage());
        http_response_code(500);
        echo json_encode(['success' => false, 'message' => 'Failed to load handover records.']);
        exit;
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $rawInput = file_get_contents('php://input');
    $payload  = json_decode($rawInput, true) ?? $_POST;

    if (!icd_verify_csrf_request(is_array($payload) ? $payload : null)) {
        http_response_code(403);
        echo json_encode(['success' => false, 'message' => 'Invalid security token. Please refresh and try again.']);
        exit;
    }

    $action       = trim((string)($payload['action'] ?? ''));
    $allocationId = (int)($payload['allocation_id'] ?? 0);
    $requestId    = (int)($payload['request_id'] ?? 0);

    if (($allocationId <= 0 && $requestId <= 0) || !in_array($action, ['mark_ready', 'confirm_completed'], true)) {
        http_response_code(422);
        echo json_encode(['success' => false, 'message' => 'Invalid handover action or transaction reference.']);
        exit;
    }

    try {
        $pdo->beginTransaction();

        if ($allocationId <= 0 && $requestId > 0) {
            $stReq = $pdo->prepare("
                SELECT r.id AS request_id, r.donation_id, r.quantity, r.status AS req_status,
                       r.requester_id, d.donor_id, d.title AS donation_title
                FROM requests r
                INNER JOIN donations d ON d.id = r.donation_id
                WHERE r.id = :rid AND r.status IN ('approved', 'completed')
                LIMIT 1
                FOR UPDATE
            ");
            $stReq->execute([':rid' => $requestId]);
            $reqRow = $stReq->fetch();
            if (!$reqRow) {
                $pdo->rollBack();
                http_response_code(404);
                echo json_encode(['success' => false, 'message' => 'Transaction record not found.']);
                exit;
            }
            if ((int)$reqRow['donor_id'] !== $userId && (int)$reqRow['requester_id'] !== $userId) {
                $pdo->rollBack();
                http_response_code(403);
                echo json_encode(['success' => false, 'message' => 'You are not authorized to update this transaction.']);
                exit;
            }
            $chkEx = $pdo->prepare('SELECT id FROM donation_allocations WHERE donation_id = :did AND request_id = :rid LIMIT 1');
            $chkEx->execute([':did' => (int)$reqRow['donation_id'], ':rid' => $requestId]);
            $existingAid = (int)($chkEx->fetchColumn() ?: 0);
            if ($existingAid > 0) {
                $allocationId = $existingAid;
            } else {
                $initStatus = ($reqRow['req_status'] === 'completed') ? 'completed' : 'approved';
                $pdo->prepare("
                    INSERT INTO donation_allocations (donation_id, request_id, allocated_quantity, status, notes, created_at, updated_at)
                    VALUES (:did, :rid, :qty, :st, 'Synced from approved linked request', NOW(), NOW())
                ")->execute([
                    ':did' => (int)$reqRow['donation_id'],
                    ':rid' => $requestId,
                    ':qty' => max(1, (int)$reqRow['quantity']),
                    ':st'  => $initStatus,
                ]);
                $allocationId = (int)$pdo->lastInsertId();
            }
        }

        $stmt = $pdo->prepare("
            SELECT da.*, d.donor_id, d.title AS donation_title, r.requester_id
            FROM donation_allocations da
            INNER JOIN donations d ON d.id = da.donation_id
            INNER JOIN requests r ON r.id = da.request_id
            WHERE da.id = :aid
            FOR UPDATE
        ");
        $stmt->execute([':aid' => $allocationId]);
        $alloc = $stmt->fetch();

        if (!$alloc) {
            $pdo->rollBack();
            http_response_code(404);
            echo json_encode(['success' => false, 'message' => 'Transaction record not found.']);
            exit;
        }

        $isDonor     = ((int)$alloc['donor_id'] === $userId);
        $isRequester = ((int)$alloc['requester_id'] === $userId);
        if (!$isDonor && !$isRequester) {
            $pdo->rollBack();
            http_response_code(403);
            echo json_encode(['success' => false, 'message' => 'You are not authorized to update this transaction.']);
            exit;
        }

        $prevStatus = (string)$alloc['status'];

        if ($action === 'mark_ready') {
            if (!in_array($prevStatus, ['approved', 'preparing'], true)) {
                $pdo->rollBack();
                http_response_code(422);
                echo json_encode(['success' => false, 'message' => 'Transaction cannot be marked ready from its current status.']);
                exit;
            }
            $newStatus = 'ready_for_handover';
            $pdo->prepare("UPDATE donation_allocations SET status = :st, updated_at = NOW() WHERE id = :id")
                ->execute([':st' => $newStatus, ':id' => $allocationId]);
        } else {
            if (!in_array($prevStatus, ['approved', 'preparing', 'ready_for_handover'], true)) {
                $pdo->rollBack();
                http_response_code(422);
                echo json_encode(['success' => false, 'message' => 'Transaction cannot be marked completed from its current status.']);
                exit;
            }
            $newStatus = 'completed';
            $pdo->prepare("UPDATE donation_allocations SET status = 'completed', completed_at = NOW(), updated_at = NOW() WHERE id = :id")
                ->execute([':id' => $allocationId]);

            $pdo->prepare("UPDATE requests SET status = 'completed', updated_at = NOW() WHERE id = :rid AND status = 'approved'")
                ->execute([':rid' => (int)$alloc['request_id']]);

            $pdo->prepare("
                INSERT INTO handovers (request_id, donation_id, donor_id, requester_id, status, completed_at, confirmed_by, created_at, updated_at)
                VALUES (:rid, :did, :donor, :req, 'completed', NOW(), :uid, NOW(), NOW())
            ")->execute([
                ':rid'   => (int)$alloc['request_id'],
                ':did'   => (int)$alloc['donation_id'],
                ':donor' => (int)$alloc['donor_id'],
                ':req'   => (int)$alloc['requester_id'],
                ':uid'   => $userId,
            ]);
        }

        $pdo->prepare("
            INSERT INTO resource_match_logs (allocation_id, donation_id, request_id, action, actor_id, previous_status, new_status, details, created_at)
            VALUES (:aid, :did, :rid, :act, :uid, :prev, :next, :det, NOW())
        ")->execute([
            ':aid'  => $allocationId,
            ':did'  => (int)$alloc['donation_id'],
            ':rid'  => (int)$alloc['request_id'],
            ':act'  => $action,
            ':uid'  => $userId,
            ':prev' => $prevStatus,
            ':next' => $newStatus,
            ':det'  => 'Participant updated handover status via Logistics & Handover Tracking.',
        ]);

        $otherUid = $isDonor ? (int)$alloc['requester_id'] : (int)$alloc['donor_id'];
        $pdo->prepare("
            INSERT INTO notifications (user_id, type, title, message, related_type, related_id, is_read, created_at)
            VALUES (:uid, 'handover_update', :title, :msg, 'allocation', :aid, 0, NOW())
        ")->execute([
            ':uid'   => $otherUid,
            ':title' => 'Handover Status Updated',
            ':msg'   => 'Transaction #' . $allocationId . ' (' . ($alloc['donation_title'] ?? 'Matched Item') . ') is now "' . str_replace('_', ' ', $newStatus) . '".',
            ':aid'   => $allocationId,
        ]);

        $pdo->commit();
        echo json_encode([
            'success' => true,
            'message' => $newStatus === 'completed'
                ? 'Handover confirmed and marked as completed.'
                : 'Transaction marked as ready for handover.',
            'status'  => $newStatus,
        ]);
        exit;
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) $pdo->rollBack();
        error_log('user_transactions POST error: ' . $e->getMessage());
        http_response_code(500);
        echo json_encode(['success' => false, 'message' => 'Failed to update handover status.']);
        exit;
    }
}

http_response_code(405);
echo json_encode(['success' => false, 'message' => 'Method Not Allowed.']);
