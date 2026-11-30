<?php
/**
 * iCareDonate — Server-Side Logout Handler
 * actions/logout.php
 *
 * Invalidates the active PHP session cookie AND deletes the SHA-256 hashed
 * Bearer token from `user_sessions` so neither can be reused after logout.
 */

declare(strict_types=1);

require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/database.php';

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store, no-cache, must-revalidate');

// Extract Bearer token if provided
$authHeader = $_SERVER['HTTP_AUTHORIZATION'] ?? ($_SERVER['REDIRECT_HTTP_AUTHORIZATION'] ?? '');
if ($authHeader === '' && function_exists('apache_request_headers')) {
    $headers = apache_request_headers();
    $authHeader = $headers['Authorization'] ?? ($headers['authorization'] ?? '');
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

// Clear all session variables and expire the PHP session cookie
$_SESSION = [];
if (ini_get('session.use_cookies')) {
    $params = session_get_cookie_params();
    setcookie(
        session_name(),
        '',
        time() - 42000,
        $params['path'],
        $params['domain'],
        (bool)$params['secure'],
        (bool)$params['httponly']
    );
}
if (session_status() === PHP_SESSION_ACTIVE) {
    session_destroy();
}

echo json_encode([
    'success' => true,
    'message' => 'Logged out successfully.',
]);
