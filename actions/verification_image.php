<?php
/**
 * iCareDonate — Private Account Verification Evidence Retrieval Endpoint
 * actions/verification_image.php?user_id=<id>
 *
 * Strictly authenticated: accessible only to the owning user or an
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
    echo json_encode(['success' => false, 'message' => 'Unauthorized. Please log in to access verification evidence.']);
    exit;
}

$targetUserId = (int)($_GET['user_id'] ?? $viewerId);
if ($targetUserId <= 0) {
    http_response_code(400);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode(['success' => false, 'message' => 'Invalid user ID.']);
    exit;
}

$pdo = getDB();
if ($pdo === null) {
    http_response_code(503);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode(['success' => false, 'message' => 'Database connection unavailable.']);
    exit;
}

$isOwner = ($targetUserId === $viewerId);
if (!$isOwner) {
    requireAdminApi($pdo);
}

try {
    $row = icd_get_latest_uploaded_file($pdo, 'verification_evidence', 'user_verification', $targetUserId, true);
    if (!$row) {
        http_response_code(404);
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode(['success' => false, 'message' => 'No verification evidence uploaded for this account.']);
        exit;
    }

    $blob = $row['file_data'] ?? null;
    if (is_resource($blob)) {
        $blob = stream_get_contents($blob);
    }
    if (!is_string($blob) || $blob === '') {
        http_response_code(404);
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode(['success' => false, 'message' => 'Verification evidence file is empty or missing.']);
        exit;
    }

    $mime = (string)($row['mime_type'] ?: 'application/octet-stream');
    $sha  = (string)($row['sha256_hex'] ?: hash('sha256', $blob));
    $extMap = [
        'image/jpeg' => 'jpg',
        'image/png'  => 'png',
        'image/webp' => 'webp',
    ];
    $ext  = $extMap[$mime] ?? 'bin';
    $name = 'verification_user_' . $targetUserId . '.' . $ext;
    $asAttachment = !empty($_GET['download']);

    icd_stream_binary_response($blob, $mime, $sha, $name, false, $asAttachment);
} catch (Throwable $e) {
    http_response_code(500);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode(['success' => false, 'message' => 'Failed to retrieve verification evidence.']);
}
