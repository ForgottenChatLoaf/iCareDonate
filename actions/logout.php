<?php
/**
 * iCareDonate — Server-Side Logout Handler
 * actions/logout.php
 *
 * Invalidates the active PHP session cookie AND deletes the SHA-256 hashed
 * Bearer token from `user_sessions` so neither can be reused after logout.
 */

declare(strict_types=1);

require_once __DIR__ . '/../includes/cors.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/database.php';

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store, no-cache, must-revalidate');

// Extract Bearer token if provided
$authHeader = $_SERVER['HTTP_AUTHORIZATION'] ?? ($_SERVER['REDIRECT_HTTP_AUTHORIZATION'] ?? '');
if ($authHeader === '' && function_exists('apache_request_headers')) {
    $headers = apache_request_headers();
    if (is_array($headers)) {
        $authHeader = $headers['Authorization'] ?? ($headers['authorization'] ?? '');
    }
}

if ($authHeader !== '' && preg_match('/Bearer\s+(\S+)/i', $authHeader, $matches)) {
    $rawToken = $matches[1];
    $pdo = getDB();
    if ($pdo !== null) {
        try {
            $tokenHash = hash('sha256', $rawToken);
            $stmt = $pdo->prepare('DELETE FROM user_sessions WHERE token = :token');
            $stmt->execute([':token' => $tokenHash]);
        } catch (PDOException $e) {
            error_log('logout.php token delete error: ' . $e->getMessage());
        }
    }
}

// Clear all session variables and expire the PHP session cookie with matching SameSite/Secure params
$_SESSION = [];
if (ini_get('session.use_cookies')) {
    $params = session_get_cookie_params();
    $isSecure = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
        || (!empty($_SERVER['HTTP_X_FORWARDED_PROTO']) && $_SERVER['HTTP_X_FORWARDED_PROTO'] === 'https');
    setcookie(session_name(), '', [
        'expires'  => time() - 42000,
        'path'     => $params['path'] ?: '/',
        'domain'   => $params['domain'] ?: '',
        'secure'   => (bool)($params['secure'] ?? $isSecure),
        'httponly' => (bool)($params['httponly'] ?? true),
        'samesite' => $params['samesite'] ?? ($isSecure ? 'None' : 'Lax'),
    ]);
}
if (session_status() === PHP_SESSION_ACTIVE) {
    session_destroy();
}

echo json_encode([
    'success' => true,
    'message' => 'Logged out successfully.',
]);
