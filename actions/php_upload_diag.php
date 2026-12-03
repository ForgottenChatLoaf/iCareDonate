<?php
/**
 * iCareDonate — Temporary Admin-Protected PHP Upload Limits Diagnostic
 * actions/php_upload_diag.php
 *
 * TEMPORARY: Remove immediately after verifying Render PHP runtime limits.
 */

declare(strict_types=1);

require_once __DIR__ . '/../includes/cors.php';
require_once __DIR__ . '/../includes/admin_auth.php';

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store, no-cache, must-revalidate');

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Method not allowed.']);
    exit;
}

requireAdminApi();

echo json_encode([
    'success'             => true,
    'upload_max_filesize' => (string)ini_get('upload_max_filesize'),
    'post_max_size'       => (string)ini_get('post_max_size'),
    'memory_limit'        => (string)ini_get('memory_limit'),
]);
