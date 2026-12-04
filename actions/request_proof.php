<?php
/**
 * iCareDonate — Private Beneficiary Proof Document Retrieval Endpoint
 * actions/request_proof.php?request_id=<id>
 *
 * Strictly authenticated: accessible only to the owning requester or an
 * authorized administrator verified via requireAdminApi().
 */

declare(strict_types=1);

require_once __DIR__ . '/../includes/cors.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/admin_auth.php';
require_once __DIR__ . '/../includes/database.php';
require_once __DIR__ . '/../includes/file_storage.php';

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    http_response_code(405);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode(['success' => false, 'message' => 'Method not allowed.']);
    exit;
}

$viewerId = getAuthenticatedUserId();
if (session_status() === PHP_SESSION_ACTIVE) {
    session_write_close();
}

if ($viewerId === null) {
    http_response_code(401);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode(['success' => false, 'message' => 'Unauthorized. Please log in to access proof documents.']);
    exit;
}

$requestId = (int)($_GET['request_id'] ?? 0);
if ($requestId <= 0) {
    http_response_code(400);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode(['success' => false, 'message' => 'Invalid request ID.']);
    exit;
}

$pdo = getDB();
if ($pdo === null) {
    http_response_code(503);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode(['success' => false, 'message' => 'Database connection unavailable.']);
    exit;
}

try {
    $requestedType = strtolower(trim((string)($_GET['type'] ?? 'proof')));
    $isSupportingPdf = ($requestedType === 'supporting_pdf');

    $stmt = $pdo->prepare("
        SELECT r.id,
               r.requester_id,
               r.proof_file_id,
               r.proof_file_path
        FROM requests r
        WHERE r.id = :rid
        LIMIT 1
    ");
    $stmt->execute([':rid' => $requestId]);
    $reqRow = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$reqRow) {
        http_response_code(404);
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode(['success' => false, 'message' => 'Assistance request not found.']);
        exit;
    }

    $isOwner = ((int)$reqRow['requester_id'] === $viewerId);
    if (!$isOwner) {
        // Delegates to existing authoritative DB admin authorization check (exits 403 if not admin)
        requireAdminApi($pdo);
    }

    $row = null;
    if ($isSupportingPdf) {
        $row = icd_get_latest_uploaded_file($pdo, 'request_supporting_pdf', 'request', $requestId, true);
    } else {
        if (!empty($reqRow['proof_file_id'])) {
            $fStmt = $pdo->prepare("
                SELECT mime_type, sha256_hex, file_data, original_name
                FROM uploaded_files
                WHERE id = :fid AND purpose = 'request_proof'
                LIMIT 1
            ");
            $fStmt->execute([':fid' => (int)$reqRow['proof_file_id']]);
            $row = $fStmt->fetch(PDO::FETCH_ASSOC) ?: null;
        }
        if ($row === null) {
            $row = icd_get_latest_uploaded_file($pdo, 'request_proof', 'request', $requestId, true);
        }
    }

    $asAttachment = !empty($_GET['download']);
    $blob = $row ? ($row['file_data'] ?? null) : null;
    if (is_resource($blob)) {
        $blob = stream_get_contents($blob);
    }

    if (is_string($blob) && $blob !== '') {
        $mime = (string)($row['mime_type'] ?: 'application/octet-stream');
        $sha  = (string)($row['sha256_hex'] ?: hash('sha256', $blob));
        $extMap = [
            'application/pdf' => 'pdf',
            'image/jpeg'      => 'jpg',
            'image/png'       => 'png',
            'image/webp'      => 'webp',
        ];
        $ext = $extMap[$mime] ?? 'bin';
        $suffix = $isSupportingPdf ? '-supporting.' : '-proof.';
        icd_stream_binary_response(
            $blob,
            $mime,
            $sha,
            'request-' . $requestId . $suffix . $ext,
            false,
            $asAttachment
        );
    }

    http_response_code(404);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode(['success' => false, 'message' => 'Proof document not found.']);
} catch (Throwable $e) {
    error_log('request_proof.php error: ' . $e->getMessage());
    http_response_code(500);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode(['success' => false, 'message' => 'Failed to retrieve proof document.']);
}
