<?php
/**
 * iCareDonate — Email Ownership Verification Endpoint
 * actions/verify_email.php
 *
 * Uses expiring (24-hour), single-use SHA-256 hashed tokens stored in
 * `email_verifications` so email ownership is confirmed separately from
 * disposable-domain blocking.
 */

declare(strict_types=1);

require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/database.php';
require_once __DIR__ . '/../includes/admin_auth.php';
require_once __DIR__ . '/../includes/mailer.php';
require_once __DIR__ . '/../includes/rate_limiter.php';

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store, no-cache, must-revalidate');

$pdo = getDB();
if ($pdo === null) {
    http_response_code(503);
    echo json_encode(['success' => false, 'message' => 'Database connection unavailable.']);
    exit;
}

try {
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS `email_verifications` (
            `id`          INT AUTO_INCREMENT PRIMARY KEY,
            `user_id`     INT NOT NULL,
            `email`       VARCHAR(255) NOT NULL,
            `token_hash`  CHAR(64) NOT NULL,
            `expires_at`  DATETIME NOT NULL,
            `used_at`     DATETIME NULL,
            `verified_at` DATETIME NULL,
            `created_at`  TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            INDEX `idx_ev_token` (`token_hash`),
            INDEX `idx_ev_user` (`user_id`),
            CONSTRAINT `fk_ev_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
    ");
} catch (Throwable $e) {
    error_log('email_verifications ensure table error: ' . $e->getMessage());
}

$raw = file_get_contents('php://input');
$payload = json_decode($raw, true);
if (!is_array($payload)) {
    $payload = $_POST;
}

$method = strtoupper($_SERVER['REQUEST_METHOD'] ?? 'GET');
$token  = trim((string)($_GET['token'] ?? ($payload['token'] ?? '')));
$action = trim((string)($payload['action'] ?? ($token !== '' ? 'confirm' : 'send')));

if ($action === 'confirm' || ($method === 'GET' && $token !== '')) {
    if ($token === '' || strlen($token) < 32) {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'Invalid or missing verification token.']);
        exit;
    }

    $tokenHash = hash('sha256', $token);
    try {
        $pdo->beginTransaction();
        $stmt = $pdo->prepare("
            SELECT ev.id, ev.user_id, ev.email, ev.used_at, (ev.expires_at <= NOW()) AS is_expired, u.name
            FROM email_verifications ev
            INNER JOIN users u ON u.id = ev.user_id
            WHERE ev.token_hash = :th
            LIMIT 1
            FOR UPDATE
        ");
        $stmt->execute([':th' => $tokenHash]);
        $row = $stmt->fetch();

        if (!$row) {
            $pdo->rollBack();
            http_response_code(400);
            echo json_encode(['success' => false, 'message' => 'This verification link is invalid.']);
            exit;
        }
        if ($row['used_at'] !== null) {
            $pdo->rollBack();
            http_response_code(400);
            echo json_encode(['success' => false, 'message' => 'This verification link has already been used.']);
            exit;
        }
        if ((int)($row['is_expired'] ?? 1) === 1) {
            $pdo->rollBack();
            http_response_code(400);
            echo json_encode(['success' => false, 'message' => 'This verification link has expired. Please request a new one.']);
            exit;
        }

        $pdo->prepare("UPDATE email_verifications SET used_at = NOW(), verified_at = NOW() WHERE id = :id")
            ->execute([':id' => (int)$row['id']]);
        $pdo->commit();

        logAdminAction($pdo, 'EMAIL_VERIFIED', (int)$row['user_id'], (string)$row['name'], 'user', (int)$row['user_id'], 'Email ownership verified via single-use token');

        echo json_encode(['success' => true, 'message' => 'Your email address has been verified successfully.']);
        exit;
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) $pdo->rollBack();
        error_log('verify_email confirm error: ' . $e->getMessage());
        http_response_code(500);
        echo json_encode(['success' => false, 'message' => 'Unable to verify email right now.']);
        exit;
    }
}

// POST action=send (authenticated user requests a new verification email)
if ($method !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Method not allowed.']);
    exit;
}

$uid = getAuthenticatedUserId();
if ($uid === null) {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Authentication required.']);
    exit;
}
if (!icd_verify_csrf_request($payload)) {
    http_response_code(403);
    echo json_encode(['success' => false, 'message' => 'Invalid security token. Please refresh and try again.']);
    exit;
}
icd_enforce_rate_limit('verify_email_' . $uid, 5, 900);

$uStmt = $pdo->prepare('SELECT id, name, email FROM users WHERE id = :id LIMIT 1');
$uStmt->execute([':id' => $uid]);
$user = $uStmt->fetch();
if (!$user) {
    http_response_code(404);
    echo json_encode(['success' => false, 'message' => 'Account not found.']);
    exit;
}

$rawToken  = bin2hex(random_bytes(32));
$tokenHash = hash('sha256', $rawToken);

$pdo->prepare('UPDATE email_verifications SET used_at = NOW() WHERE user_id = :uid AND used_at IS NULL')
    ->execute([':uid' => $uid]);
$pdo->prepare('INSERT INTO email_verifications (user_id, email, token_hash, expires_at) VALUES (:uid, :em, :th, DATE_ADD(NOW(), INTERVAL 24 HOUR))')
    ->execute([':uid' => $uid, ':em' => $user['email'], ':th' => $tokenHash]);

$publicBase = rtrim((string)(getenv('APP_PUBLIC_URL') ?: 'https://icaredonate.vercel.app'), '/');
$verifyUrl  = $publicBase . '/actions/verify_email.php?token=' . urlencode($rawToken);
$safeName   = htmlspecialchars((string)$user['name'], ENT_QUOTES, 'UTF-8');
$safeUrl    = htmlspecialchars($verifyUrl, ENT_QUOTES, 'UTF-8');
$htmlBody   = "<p>Hello {$safeName},</p><p>Please confirm your email address within 24 hours:</p><p><a href=\"{$safeUrl}\">{$safeUrl}</a></p>";
$mailRes    = icd_send_email((string)$user['email'], (string)$user['name'], 'Verify your iCareDonate email', $htmlBody);

if (!$mailRes['sent']) {
    error_log('verify_email send skipped/failed (' . $mailRes['provider'] . '): ' . ($mailRes['error'] ?? 'unknown'));
}

echo json_encode([
    'success' => true,
    'message' => 'If mail delivery is configured, a verification link has been sent to your email address.',
]);
