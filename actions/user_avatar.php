<?php
/**
 * iCareDonate — Profile Avatar Upload, Retrieval, Visibility & Removal Endpoint
 * actions/user_avatar.php
 *
 * GET:
 *   - ?user_id=<id> (optional, defaults to authenticated user):
 *     Returns { success, has_avatar, data_uri, is_public } respecting privacy:
 *     - Owners can always view their own avatar.
 *     - Administrators' avatars are never publicly exposed.
 *     - Non-admin users' avatars are private by default (is_public = 0).
 * POST:
 *   - multipart/form-data with 'avatar' file (JPEG/PNG/WebP, max 5 MB):
 *     Validates MIME via finfo + getimagesize, optionally re-encodes via GD if
 *     available, and persists to durable TiDB `user_avatars` table.
 *   - JSON/POST action=remove: removes user's avatar (reverts to initials fallback).
 *   - JSON/POST action=set_visibility: toggles is_public (0|1) for non-admin users.
 */

declare(strict_types=1);

require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/database.php';

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store, no-cache, must-revalidate');

$pdo = getDB();
if ($pdo === null) {
    http_response_code(503);
    echo json_encode(['success' => false, 'message' => 'Database connection unavailable.']);
    exit;
}

$viewerId = getAuthenticatedUserId();
if ($_SERVER['REQUEST_METHOD'] === 'GET' && session_status() === PHP_SESSION_ACTIVE) {
    session_write_close();
}
$adminRoles = ['admin', 'head_admin', 'superadmin', 'moderator', 'donation_admin', 'campaign_admin', 'support_admin'];

if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    $targetId = isset($_GET['user_id']) ? (int)$_GET['user_id'] : (int)($viewerId ?? 0);
    if ($targetId <= 0) {
        http_response_code(401);
        echo json_encode(['success' => false, 'message' => 'Unauthorized.']);
        exit;
    }

    try {
        $stmt = $pdo->prepare("
            SELECT u.id, u.role, a.data_uri, a.mime_type, a.is_public
            FROM users u
            LEFT JOIN user_avatars a ON a.user_id = u.id
            WHERE u.id = :uid
            LIMIT 1
        ");
        $stmt->execute([':uid' => $targetId]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$row) {
            http_response_code(404);
            echo json_encode(['success' => false, 'message' => 'Account not found.']);
            exit;
        }

        $isOwner = ($viewerId !== null && (int)$viewerId === $targetId);
        $targetIsAdmin = in_array(strtolower((string)($row['role'] ?? '')), $adminRoles, true);
        $isPublic = !$targetIsAdmin && ((int)($row['is_public'] ?? 0) === 1);

        $viewerIsAdmin = false;
        if ($viewerId !== null && !$isOwner) {
            $vStmt = $pdo->prepare('SELECT role FROM users WHERE id = :vid LIMIT 1');
            $vStmt->execute([':vid' => $viewerId]);
            $vRole = strtolower((string)($vStmt->fetchColumn() ?: ''));
            $viewerIsAdmin = in_array($vRole, $adminRoles, true);
        }

        if (!$isOwner && !$isPublic && !$viewerIsAdmin) {
            http_response_code(403);
            echo json_encode(['success' => false, 'message' => 'This profile photo is private.']);
            exit;
        }

        $hasAvatar = !empty($row['data_uri']);
        echo json_encode([
            'success'    => true,
            'has_avatar' => $hasAvatar,
            'data_uri'   => $hasAvatar ? (string)$row['data_uri'] : null,
            'is_public'  => $isPublic,
            'is_admin'   => $targetIsAdmin,
        ]);
        exit;
    } catch (Throwable $e) {
        error_log('user_avatar GET error: ' . $e->getMessage());
        http_response_code(500);
        echo json_encode(['success' => false, 'message' => 'Failed to retrieve profile photo.']);
        exit;
    }
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Method Not Allowed.']);
    exit;
}

if ($viewerId === null) {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Unauthorized. Please log in.']);
    exit;
}

$rawInput = file_get_contents('php://input');
$jsonBody = json_decode($rawInput, true);
$payload  = is_array($jsonBody) ? $jsonBody : $_POST;

if (!icd_verify_csrf_request(is_array($payload) ? $payload : null)) {
    http_response_code(403);
    echo json_encode(['success' => false, 'message' => 'Invalid security token. Please refresh and try again.']);
    exit;
}

$action = trim((string)($payload['action'] ?? (isset($_FILES['avatar']) ? 'upload' : '')));

try {
    $uStmt = $pdo->prepare('SELECT id, role FROM users WHERE id = :uid LIMIT 1');
    $uStmt->execute([':uid' => $viewerId]);
    $viewerRow = $uStmt->fetch(PDO::FETCH_ASSOC);
    if (!$viewerRow) {
        http_response_code(404);
        echo json_encode(['success' => false, 'message' => 'User account not found.']);
        exit;
    }
    $viewerIsAdmin = in_array(strtolower((string)($viewerRow['role'] ?? '')), $adminRoles, true);

    if ($action === 'remove') {
        $pdo->prepare('DELETE FROM user_avatars WHERE user_id = :uid')->execute([':uid' => $viewerId]);
        echo json_encode(['success' => true, 'message' => 'Profile photo removed.', 'has_avatar' => false, 'data_uri' => null]);
        exit;
    }

    if ($action === 'set_visibility') {
        if ($viewerIsAdmin) {
            http_response_code(403);
            echo json_encode(['success' => false, 'message' => 'Administrator profile photos are private and cannot be made public.']);
            exit;
        }
        $isPublic = !empty($payload['is_public']) ? 1 : 0;
        $pdo->prepare('UPDATE user_avatars SET is_public = :pub, updated_at = NOW() WHERE user_id = :uid')
            ->execute([':pub' => $isPublic, ':uid' => $viewerId]);
        echo json_encode(['success' => true, 'is_public' => ($isPublic === 1), 'message' => 'Photo visibility updated.']);
        exit;
    }

    if ($action === 'upload') {
        $file = $_FILES['avatar'] ?? null;
        if (!$file || !is_array($file) || ($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
            http_response_code(422);
            echo json_encode(['success' => false, 'message' => 'Please select a valid image file to upload.']);
            exit;
        }

        $maxBytes = 5 * 1024 * 1024;
        if ((int)($file['size'] ?? 0) <= 0 || (int)($file['size'] ?? 0) > $maxBytes) {
            http_response_code(422);
            echo json_encode(['success' => false, 'message' => 'Profile photo must be under 5 MB.']);
            exit;
        }

        $finfo = finfo_open(FILEINFO_MIME_TYPE);
        $mime = $finfo ? (string)finfo_file($finfo, $file['tmp_name']) : '';
        if ($finfo) finfo_close($finfo);

        $allowedMimes = ['image/jpeg', 'image/png', 'image/webp'];
        if (!in_array($mime, $allowedMimes, true)) {
            http_response_code(422);
            echo json_encode(['success' => false, 'message' => 'Unsupported format. Please upload a JPEG, PNG, or WebP image (SVG and executables are rejected).']);
            exit;
        }

        $imgInfo = @getimagesize($file['tmp_name']);
        if ($imgInfo === false || empty($imgInfo[0]) || empty($imgInfo[1])) {
            http_response_code(422);
            echo json_encode(['success' => false, 'message' => 'Uploaded file is not a valid raster image.']);
            exit;
        }

        $rawBytes = file_get_contents($file['tmp_name']);
        if ($rawBytes === false) {
            http_response_code(500);
            echo json_encode(['success' => false, 'message' => 'Unable to read uploaded image.']);
            exit;
        }

        // Re-encode via GD if available to guarantee metadata stripping & 256x256 square crop
        $finalMime = $mime;
        $finalBytes = $rawBytes;
        if (function_exists('imagecreatefromstring') && function_exists('imagecreatetruecolor')) {
            $src = @imagecreatefromstring($rawBytes);
            if ($src !== false) {
                $w = imagesx($src);
                $h = imagesy($src);
                $side = min($w, $h);
                $sx = (int)floor(($w - $side) / 2);
                $sy = (int)floor(($h - $side) / 2);
                $dst = imagecreatetruecolor(256, 256);
                imagealphablending($dst, false);
                imagesavealpha($dst, true);
                imagecopyresampled($dst, $src, 0, 0, $sx, $sy, 256, 256, $side, $side);
                ob_start();
                if ($mime === 'image/png') {
                    imagepng($dst, null, 6);
                    $finalMime = 'image/png';
                } elseif ($mime === 'image/webp' && function_exists('imagewebp')) {
                    imagewebp($dst, null, 85);
                    $finalMime = 'image/webp';
                } else {
                    imagejpeg($dst, null, 86);
                    $finalMime = 'image/jpeg';
                }
                $reencoded = ob_get_clean();
                imagedestroy($src);
                imagedestroy($dst);
                if (is_string($reencoded) && strlen($reencoded) > 0) {
                    $finalBytes = $reencoded;
                }
            }
        }

        if (strlen($finalBytes) > 1024 * 1024) {
            http_response_code(422);
            echo json_encode(['success' => false, 'message' => 'Processed image is too large. Please choose a smaller image.']);
            exit;
        }

        $dataUri = 'data:' . $finalMime . ';base64,' . base64_encode($finalBytes);
        $isPublic = (!$viewerIsAdmin && !empty($_POST['is_public'])) ? 1 : 0;

        $up = $pdo->prepare("
            INSERT INTO user_avatars (user_id, mime_type, data_uri, is_public, updated_at)
            VALUES (:uid, :mime, :uri, :pub, NOW())
            ON DUPLICATE KEY UPDATE
                mime_type = VALUES(mime_type),
                data_uri  = VALUES(data_uri),
                is_public = VALUES(is_public),
                updated_at = NOW()
        ");
        $up->execute([
            ':uid'  => $viewerId,
            ':mime' => $finalMime,
            ':uri'  => $dataUri,
            ':pub'  => $isPublic,
        ]);

        echo json_encode([
            'success'    => true,
            'message'    => 'Profile photo updated successfully.',
            'has_avatar' => true,
            'data_uri'   => $dataUri,
            'is_public'  => ($isPublic === 1),
        ]);
        exit;
    }

    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Unsupported avatar action.']);
} catch (Throwable $e) {
    error_log('user_avatar POST error: ' . $e->getMessage());
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Failed to process profile photo.']);
}
