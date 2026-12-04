<?php
/**
 * iCareDonate — Account Registration Form Handler (POST only)
 * actions/signup_process.php
 *
 * Validates registration fields, prevents duplicate emails, hashes passwords with
 * PHP password_hash(PASSWORD_DEFAULT), and inserts accounts into MySQL via PDO.
 * Never allows public registration of administrator accounts.
 */

declare(strict_types=1);

require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/database.php';
require_once __DIR__ . '/../includes/disposable_domains.php';

$isJson = (
    (!empty($_SERVER['HTTP_ACCEPT']) && str_contains($_SERVER['HTTP_ACCEPT'], 'application/json')) ||
    (!empty($_SERVER['CONTENT_TYPE']) && str_contains($_SERVER['CONTENT_TYPE'], 'application/json'))
);

function sendSignupResponse(bool $success, string $message, string $redirectUrl = '', ?array $user = null, bool $isJson = false, ?string $token = null): void {
    if ($isJson) {
        header('Content-Type: application/json; charset=utf-8');
        http_response_code($success ? 200 : 400);
        echo json_encode([
            'success'  => $success,
            'message'  => $message,
            'redirect' => $redirectUrl,
            // Only return a token on confirmed success and when one was persisted.
            'token'    => ($success && $token !== null) ? $token : null,
            'user'     => $user,
        ]);
        exit;
    }

    if (!$success) {
        header('Location: ' . _icd_root() . 'signup.php?error=' . urlencode($message));
        exit;
    }

    header('Location: ' . $redirectUrl);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    if ($isJson) {
        sendSignupResponse(false, 'Method Not Allowed. POST required.', '', null, true);
    }
    header('Location: ' . _icd_root() . 'signup.php');
    exit;
}

$rawInput = file_get_contents('php://input');
$jsonBody = json_decode($rawInput, true);
if (!is_array($jsonBody)) {
    $jsonBody = [];
}

$getStr = static function (string $key, string $default = '') use ($jsonBody): string {
    $val = $_POST[$key] ?? ($jsonBody[$key] ?? $default);
    return is_scalar($val) ? trim((string)$val) : $default;
};
$getRawStr = static function (string $key) use ($jsonBody): string {
    $val = $_POST[$key] ?? ($jsonBody[$key] ?? '');
    return is_scalar($val) ? (string)$val : '';
};

$firstName = $getStr('first_name');
$lastName  = $getStr('last_name');
$email     = $getStr('email');
$password  = $getRawStr('password');
$confirmPw = $getRawStr('confirm_password');
$roleReq   = strtolower($getStr('role', 'donor'));

// Combine name
$fullName = trim($firstName . ' ' . $lastName);
if ($fullName === '') {
    $fullName = $getStr('name');
    if ($fullName !== '') {
        $parts = preg_split('/\s+/', $fullName);
        $firstName = $parts[0] ?? $fullName;
        $lastName  = implode(' ', array_slice($parts, 1));
    }
}

// ── 1. Validation ───────────────────────────────────────────────────────────
$namePattern = "/^[\p{L}\s.'\x{2018}\x{2019}-]+$/u";

if ($firstName === '' || mb_strlen($firstName, 'UTF-8') < 2 || mb_strlen($firstName, 'UTF-8') > 100 || !preg_match($namePattern, $firstName)) {
    sendSignupResponse(false, 'First name must be 2 to 100 characters and contain only letters, spaces, periods, hyphens, or apostrophes.', '', null, $isJson);
}

if ($lastName === '' || mb_strlen($lastName, 'UTF-8') < 2 || mb_strlen($lastName, 'UTF-8') > 100 || !preg_match($namePattern, $lastName)) {
    sendSignupResponse(false, 'Last name must be 2 to 100 characters and contain only letters, spaces, periods, hyphens, or apostrophes.', '', null, $isJson);
}

if ($fullName === '' || mb_strlen($fullName, 'UTF-8') < 2 || mb_strlen($fullName, 'UTF-8') > 150 || !preg_match($namePattern, $fullName)) {
    sendSignupResponse(false, 'Please enter a valid first and last name (2 to 150 characters, letters only).', '', null, $isJson);
}

$emailCheck = icd_validate_email_strict($email);
if (!$emailCheck['valid']) {
    sendSignupResponse(false, $emailCheck['error'] ?? 'Please enter a valid email address.', '', null, $isJson);
}
$email = $emailCheck['email'];

$pwErr = icd_validate_password_policy($password);
if ($pwErr !== null) {
    sendSignupResponse(false, $pwErr, '', null, $isJson);
}

if ($confirmPw === '' || $password !== $confirmPw) {
    sendSignupResponse(false, 'Passwords do not match. Please verify and try again.', '', null, $isJson);
}

// Security: Public registration ONLY allows 'donor' or 'requester'. NEVER 'admin'.
$allowedRoles = ['donor', 'requester'];
$role = in_array($roleReq, $allowedRoles, true) ? $roleReq : 'donor';

// ── 2. Database Operations (PDO Prepared Statements) ───────────────────────
$pdo = getDB();
if ($pdo === null) {
    sendSignupResponse(false, 'Database service is currently unavailable. Please try again shortly.', '', null, $isJson);
}

try {
    // Check for duplicate email
    $checkStmt = $pdo->prepare('SELECT id FROM users WHERE LOWER(email) = LOWER(:email) LIMIT 1');
    $checkStmt->execute([':email' => $email]);
    if ($checkStmt->fetch()) {
        sendSignupResponse(false, 'An account with this email address already exists. Please log in instead.', '', null, $isJson);
    }

    // Secure password hash
    $passwordHash = password_hash($password, PASSWORD_DEFAULT);

    // Insert user record (persist first_name and last_name alongside combined name)
    $insertStmt = $pdo->prepare(
        'INSERT INTO users (name, first_name, last_name, email, password_hash, role, created_at) VALUES (:name, :fn, :ln, :email, :hash, :role, NOW())'
    );
    $insertStmt->execute([
        ':name'  => $fullName,
        ':fn'    => $firstName !== '' ? $firstName : null,
        ':ln'    => $lastName !== '' ? $lastName : null,
        ':email' => strtolower($email),
        ':hash'  => $passwordHash,
        ':role'  => $role,
    ]);

    $newId = (int)$pdo->lastInsertId();

    // ── 3. Authenticate New User Immediately ────────────────────────────────
    session_regenerate_id(true);

    $initials = strtoupper(substr($firstName ?: 'U', 0, 1) . substr($lastName ?: $firstName, 0, 1));

    $_SESSION['icd_user_id'] = $newId;
    $_SESSION['icd_email']   = strtolower($email);
    $_SESSION['icd_role']    = $role;
    $_SESSION['icd_name']    = $fullName;
    $_SESSION['icd_initials']= $initials;
    $_SESSION['icd_login_at']= time();

    $root = _icd_root();
    $target = ($isJson || getenv('APP_ENV') === 'production') ? 'user/dashboard.html' : ($root . 'user/index.php');

    // Honor safe return redirect if provided
    $returnUrl = trim($_POST['redirect'] ?? ($jsonBody['redirect'] ?? ''));
    if ($returnUrl !== '' && !preg_match('#^(https?:)?//#i', $returnUrl)) {
        $target = $returnUrl;
    }

    // ── 4. Generate and persist API session token ──────────────────────────
    // Store only the SHA-256 hash so a DB leak cannot yield working tokens.
    $sessionToken = 'sess-' . bin2hex(random_bytes(16));
    $sessionTokenHash = hash('sha256', $sessionToken);
    try {
        $stmtSess = $pdo->prepare('INSERT INTO user_sessions (user_id, token, expires_at) VALUES (:uid, :token, DATE_ADD(NOW(), INTERVAL 30 DAY))');
        $stmtSess->execute([':uid' => $newId, ':token' => $sessionTokenHash]);
    } catch (PDOException $e) {
        // user_sessions table not yet created or DB error — session cookie still works same-origin.
        error_log('user_sessions insert error in signup_process: ' . $e->getMessage());
        $sessionToken = null;
    }

    sendSignupResponse(true, 'Account created successfully! Welcome to iCareDonate.', $target, [
        'id'         => $newId,
        'first_name' => $firstName ?: 'Community',
        'last_name'  => $lastName ?: 'Member',
        'email'      => strtolower($email),
        'role'       => $role,
    ], $isJson, $sessionToken);

} catch (PDOException $e) {
    error_log('Registration database error: ' . $e->getMessage());
    sendSignupResponse(false, 'Unable to create account at this time. Please try again.', '', null, $isJson);
}
