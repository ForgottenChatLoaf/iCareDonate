<?php
/**
 * iCareDonate — Secure Donation Image Retrieval Endpoint
 * actions/donation_image.php?id=<donation_image_id>
 *
 * Streams donation photographs stored in TiDB `uploaded_files` (MEDIUMBLOB)
 * with public/authenticated visibility enforcement and ETag caching.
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

$imageId = (int)($_GET['id'] ?? 0);
if ($imageId <= 0) {
    http_response_code(400);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode(['success' => false, 'message' => 'Invalid image ID.']);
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
    $stmt = $pdo->prepare("
        SELECT di.id AS image_id,
               di.donation_id,
               di.file_path,
               di.uploaded_file_id,
               d.donor_id,
               d.status AS donation_status,
               d.quantity,
               uf.mime_type,
               uf.sha256_hex,
               uf.file_data,
               uf.original_name
        FROM donation_images di
        INNER JOIN donations d ON d.id = di.donation_id
        LEFT JOIN uploaded_files uf
               ON uf.id = di.uploaded_file_id
              AND uf.purpose = 'donation_image'
        WHERE di.id = :img_id
        LIMIT 1
    ");
    $stmt->execute([':img_id' => $imageId]);
    $row = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$row) {
        http_response_code(404);
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode(['success' => false, 'message' => 'Donation image not found.']);
        exit;
    }

    $statusLower = strtolower((string)($row['donation_status'] ?? ''));
    $isPublic = ($statusLower === 'approved' && (int)($row['quantity'] ?? 0) > 0);

    if (!$isPublic) {
        $viewerId = getAuthenticatedUserId();
        if (session_status() === PHP_SESSION_ACTIVE) {
            session_write_close();
        }
        if ($viewerId === null) {
            http_response_code(403);
            header('Content-Type: application/json; charset=utf-8');
            echo json_encode(['success' => false, 'message' => 'This donation image is not publicly accessible.']);
            exit;
        }

        $isOwner = ((int)$row['donor_id'] === $viewerId);
        $hasClaimAccess = false;
        if (!$isOwner && in_array($statusLower, ['approved', 'claimed', 'completed'], true)) {
            $claimStmt = $pdo->prepare("
                SELECT 1
                FROM requests
                WHERE donation_id = :did
                  AND requester_id = :uid
                  AND status IN ('pending', 'under_review', 'approved', 'completed')
                LIMIT 1
            ");
            $claimStmt->execute([':did' => (int)$row['donation_id'], ':uid' => $viewerId]);
            $hasClaimAccess = (bool)$claimStmt->fetchColumn();
        }

        if (!$isOwner && !$hasClaimAccess) {
            // Enforces authoritative DB admin role/status check (exits 403 if not admin)
            requireAdminApi($pdo);
        }
    } elseif (session_status() === PHP_SESSION_ACTIVE) {
        session_write_close();
    }

    $blob = $row['file_data'] ?? null;
    if (is_resource($blob)) {
        $blob = stream_get_contents($blob);
    }

    if (is_string($blob) && $blob !== '') {
        $mime = (string)($row['mime_type'] ?: 'image/jpeg');
        $sha  = (string)($row['sha256_hex'] ?: hash('sha256', $blob));
        $extMap = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];
        $ext = $extMap[$mime] ?? 'bin';
        icd_stream_binary_response(
            $blob,
            $mime,
            $sha,
            'donation-' . (int)$row['donation_id'] . '-' . $imageId . '.' . $ext,
            $isPublic,
            false
        );
    }

    // Legacy fallback if uploaded_file_id is NULL and a local file still exists on disk
    $legacyPath = ltrim(str_replace('\\', '/', (string)($row['file_path'] ?? '')), '/');
    if ($legacyPath !== '' && (str_starts_with($legacyPath, 'uploads/donations/') || str_starts_with($legacyPath, 'assets/'))) {
        $appRoot = realpath(__DIR__ . '/..');
        $fullPath = $appRoot ? realpath($appRoot . DIRECTORY_SEPARATOR . $legacyPath) : false;
        if ($appRoot && $fullPath && str_starts_with($fullPath, $appRoot) && is_file($fullPath)) {
            $bytes = file_get_contents($fullPath);
            if (is_string($bytes) && $bytes !== '') {
                $finfo = finfo_open(FILEINFO_MIME_TYPE);
                $mime = $finfo ? (string)finfo_file($finfo, $fullPath) : 'image/jpeg';
                if ($finfo) {
                    finfo_close($finfo);
                }
                if (in_array($mime, ['image/jpeg', 'image/png', 'image/webp'], true)) {
                    icd_stream_binary_response(
                        $bytes,
                        $mime,
                        hash('sha256', $bytes),
                        basename($fullPath),
                        $isPublic,
                        false
                    );
                }
            }
        }
    }

    http_response_code(404);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode(['success' => false, 'message' => 'Image file data not found.']);
} catch (Throwable $e) {
    error_log('donation_image.php error: ' . $e->getMessage());
    http_response_code(500);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode(['success' => false, 'message' => 'Failed to retrieve donation image.']);
}
