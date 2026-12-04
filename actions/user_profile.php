<?php
/**
 * iCareDonate — User & Admin Profile & Account Security CRUD Endpoint
 * actions/user_profile.php
 *
 * GET: Returns authenticated user's safe profile fields (never password_hash).
 * POST: Update personal info (including email uniqueness check), change password
 *       (with current password verification, policy check, session regeneration,
 *       and other-session invalidation), or deactivate own account.
 *       Blocks role/status mass-assignment.
 */

declare(strict_types=1);

require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/locations_psgc.php';
require_once __DIR__ . '/../includes/disposable_domains.php';
require_once __DIR__ . '/../includes/file_storage.php';
require_once __DIR__ . '/../includes/database.php';

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store, no-cache, must-revalidate');

$userId = getAuthenticatedUserId();
if ($userId === null) {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Unauthorized. Please log in.']);
    exit;
}

$pdo = getDB();
if ($pdo === null) {
    http_response_code(503);
    echo json_encode(['success' => false, 'message' => 'Database connection unavailable.']);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $payload = json_decode(file_get_contents('php://input'), true) ?? $_POST;
    if (!icd_verify_csrf_request(is_array($payload) ? $payload : null)) {
        http_response_code(403);
        echo json_encode(['success' => false, 'message' => 'Invalid security token. Please refresh and try again.']);
        exit;
    }

    $action = trim((string)($payload['action'] ?? 'update_profile'));

    try {
        if ($action === 'update_profile') {
            if (!is_array($payload)) {
                $payload = [];
            }

            // Fetch existing record to preserve omitted fields and verify role
            $stmtCur = $pdo->prepare("
                SELECT id, role, first_name, last_name, email, phone, city, barangay, department, recognition_opt_in
                FROM users WHERE id = :uid LIMIT 1
            ");
            $stmtCur->execute([':uid' => $userId]);
            $currentUser = $stmtCur->fetch();
            if (!$currentUser) {
                http_response_code(404);
                echo json_encode(['success' => false, 'message' => 'User account not found.']);
                exit;
            }

            $adminRoles = ['admin', 'head_admin', 'superadmin', 'moderator', 'donation_admin', 'campaign_admin', 'support_admin'];
            $isAdminUser = in_array(strtolower((string)($currentUser['role'] ?? '')), $adminRoles, true);

            $getScalar = static function (array $src, string $key): string {
                $val = $src[$key] ?? '';
                return is_scalar($val) ? trim((string)$val) : '';
            };

            $firstName = $getScalar($payload, 'first_name');
            $lastName  = $getScalar($payload, 'last_name');
            $email     = array_key_exists('email', $payload) ? strtolower($getScalar($payload, 'email')) : '';

            $namePattern = "/^[\p{L}\s.'\x{2018}\x{2019}-]+$/u";
            $cityPattern = "/^[\p{L}\p{N}\s.,'-]+$/u";
            $deptPattern = "/^[\p{L}\s.&'-]+$/u";

            if ($firstName === '' || $lastName === '') {
                http_response_code(422);
                echo json_encode(['success' => false, 'message' => 'Please complete all required fields.']);
                exit;
            }
            if (mb_strlen($firstName, 'UTF-8') < 2 || mb_strlen($firstName, 'UTF-8') > 100 || !preg_match($namePattern, $firstName)) {
                http_response_code(422);
                echo json_encode(['success' => false, 'field' => 'first_name', 'message' => 'First name must be 2 to 100 characters and contain only letters, spaces, periods, hyphens, or apostrophes.']);
                exit;
            }

            if (mb_strlen($lastName, 'UTF-8') < 2 || mb_strlen($lastName, 'UTF-8') > 100 || !preg_match($namePattern, $lastName)) {
                http_response_code(422);
                echo json_encode(['success' => false, 'field' => 'last_name', 'message' => 'Last name must be 2 to 100 characters and contain only letters, spaces, periods, hyphens, or apostrophes.']);
                exit;
            }

            $fullName = trim($firstName . ' ' . $lastName);
            if (mb_strlen($fullName) < 2 || mb_strlen($fullName) > 150) {
                http_response_code(422);
                echo json_encode(['success' => false, 'message' => 'Full name must be between 2 and 150 characters.']);
                exit;
            }

            $setParts = [
                'name = :name',
                'first_name = :fn',
                'last_name = :ln',
                'updated_at = NOW()',
            ];
            $params = [
                ':name' => $fullName,
                ':fn'   => $firstName,
                ':ln'   => $lastName,
                ':uid'  => $userId,
            ];

            if (array_key_exists('phone', $payload)) {
                $phoneRaw = $getScalar($payload, 'phone');
                if ($phoneRaw !== '') {
                    $digits = preg_replace('/\D/', '', $phoneRaw);
                    if (preg_match('/^63(9\d{9})$/', $digits, $m)) {
                        $digits = '0' . $m[1];
                    }
                    if (preg_match('/^09\d{9}$/', $digits)) {
                        $phone = substr($digits, 0, 4) . '-' . substr($digits, 4, 3) . '-' . substr($digits, 7, 4);
                    } else {
                        $phone = $phoneRaw;
                    }
                    if (!preg_match('/^09\d{2}-\d{3}-\d{4}$/', $phone)) {
                        http_response_code(422);
                        echo json_encode(['success' => false, 'message' => 'Mobile phone must follow the format 09XX-XXX-XXXX (e.g., 0960-213-2833).']);
                        exit;
                    }
                    $setParts[] = 'phone = :phone';
                    $params[':phone'] = $phone;
                } else {
                    $setParts[] = 'phone = NULL';
                }
            }

            if (array_key_exists('city', $payload) || array_key_exists('barangay', $payload)) {
                $city = array_key_exists('city', $payload) ? $getScalar($payload, 'city') : (string)($currentUser['city'] ?? '');
                $barangay = array_key_exists('barangay', $payload) ? $getScalar($payload, 'barangay') : (string)($currentUser['barangay'] ?? '');
                $locCheck = icd_psgc_validate_location($city, $barangay, '', true);
                if (!$locCheck['valid']) {
                    http_response_code(422);
                    echo json_encode(['success' => false, 'field' => $locCheck['field'] ?? 'city', 'message' => $locCheck['error']]);
                    exit;
                }
                $city = $locCheck['city'];
                $barangay = $locCheck['barangay'];
                $setParts[] = 'city = :city';
                $params[':city'] = $city;
                $setParts[] = 'barangay = :brgy';
                $params[':brgy'] = $barangay;
            }

            if ($isAdminUser && array_key_exists('department', $payload)) {
                $department = $getScalar($payload, 'department');
                if ($department !== '' && (mb_strlen($department) > 120 || !preg_match($deptPattern, $department))) {
                    http_response_code(422);
                    echo json_encode(['success' => false, 'message' => 'Department / Sector must be 120 characters or fewer and contain only letters, spaces, periods, hyphens, apostrophes, or &.']);
                    exit;
                }
                $setParts[] = 'department = :dept';
                $params[':dept'] = $department !== '' ? $department : null;
            }

            if (array_key_exists('recognition_opt_in', $payload)) {
                $recOptIn = ((int)(is_scalar($payload['recognition_opt_in']) ? $payload['recognition_opt_in'] : 1)) ? 1 : 0;
                $setParts[] = 'recognition_opt_in = :opt';
                $params[':opt'] = $recOptIn;
            }

            if (array_key_exists('email', $payload)) {
                $emailCheck = icd_validate_email_strict($email);
                if (!$emailCheck['valid']) {
                    http_response_code(422);
                    echo json_encode(['success' => false, 'field' => 'email', 'message' => $emailCheck['error'] ?? 'Please enter a valid email address.']);
                    exit;
                }
                $email = $emailCheck['email'];
                $dupStmt = $pdo->prepare('SELECT id FROM users WHERE LOWER(email) = LOWER(:email) AND id != :uid LIMIT 1');
                $dupStmt->execute([':email' => $email, ':uid' => $userId]);
                if ($dupStmt->fetch()) {
                    http_response_code(409);
                    echo json_encode(['success' => false, 'message' => 'This email address is already associated with another account.']);
                    exit;
                }
                $setParts[] = 'email = :email';
                $params[':email'] = $email;
            }

            $fields = implode(', ', $setParts);
            $pdo->prepare("UPDATE users SET {$fields} WHERE id = :uid")->execute($params);

            $_SESSION['icd_name'] = $fullName;
            if ($email !== '') {
                $_SESSION['icd_email'] = $email;
            }

            $stmtRef = $pdo->prepare("
                SELECT id, name, first_name, last_name, email, phone, role, status, COALESCE(verification_status, 'unverified') AS verification_status, verified_at, verification_reason, city, barangay, province, department, recognition_opt_in, must_change_password, created_at, last_login_at
                FROM users WHERE id = :uid LIMIT 1
            ");
            $stmtRef->execute([':uid' => $userId]);
            $updated = $stmtRef->fetch();

            echo json_encode([
                'success' => true,
                'message' => 'Your profile has been updated successfully.',
                'profile' => $updated,
            ]);
            exit;
        }

        if ($action === 'change_password') {
            $curr = (string)($payload['current_password'] ?? '');
            $new  = (string)($payload['new_password'] ?? '');
            $conf = (string)($payload['confirm_password'] ?? '');

            if ($curr === '' || $new === '' || $conf === '') {
                http_response_code(422);
                echo json_encode(['success' => false, 'message' => 'Please complete all required password fields.']);
                exit;
            }

            if ($new !== $conf) {
                http_response_code(422);
                echo json_encode(['success' => false, 'message' => 'Your passwords do not match.']);
                exit;
            }

            $pwErr = icd_validate_password_policy($new);
            if ($pwErr !== null) {
                http_response_code(422);
                echo json_encode(['success' => false, 'message' => $pwErr]);
                exit;
            }

            $stmt = $pdo->prepare("SELECT password_hash FROM users WHERE id = :uid LIMIT 1");
            $stmt->execute([':uid' => $userId]);
            $row = $stmt->fetch();
            if (!$row || !password_verify($curr, (string)$row['password_hash'])) {
                http_response_code(403);
                echo json_encode(['success' => false, 'message' => 'Current password is incorrect.']);
                exit;
            }

            // Prevent password reuse by verifying against the stored password hash
            if (password_verify($new, (string)$row['password_hash'])) {
                http_response_code(422);
                echo json_encode(['success' => false, 'message' => 'Your new password must be different from your current password.']);
                exit;
            }

            $newHash = password_hash($new, PASSWORD_DEFAULT);
            $pdo->prepare("UPDATE users SET password_hash = :hash, must_change_password = 0, updated_at = NOW() WHERE id = :uid")
                ->execute([':hash' => $newHash, ':uid' => $userId]);

            $_SESSION['icd_must_change_password'] = false;
            if (session_status() === PHP_SESSION_ACTIVE) {
                session_regenerate_id(true);
            }

            // Invalidate other active sessions while preserving current Bearer token if present
            $keepToken = null;
            $authHeader = $_SERVER['HTTP_AUTHORIZATION'] ?? ($_SERVER['REDIRECT_HTTP_AUTHORIZATION'] ?? '');
            if (preg_match('/Bearer\s+(\S+)/i', $authHeader, $m)) {
                $keepToken = $m[1];
            }
            icd_invalidate_user_sessions($pdo, $userId, $keepToken);

            echo json_encode([
                'success' => true,
                'message' => 'Your password has been updated successfully.',
                'must_change_password' => false,
            ]);
            exit;
        }

        if ($action === 'enable_requester') {
            $stmtCur = $pdo->prepare("
                SELECT id, role, status, phone, city, barangay
                FROM users WHERE id = :uid LIMIT 1
            ");
            $stmtCur->execute([':uid' => $userId]);
            $currentUser = $stmtCur->fetch();
            if (!$currentUser) {
                http_response_code(404);
                echo json_encode(['success' => false, 'message' => 'User account not found.']);
                exit;
            }
            $uStatus = strtolower((string)($currentUser['status'] ?? 'active'));
            if (in_array($uStatus, ['suspended', 'banned'], true)) {
                http_response_code(403);
                echo json_encode(['success' => false, 'message' => 'Your account is currently ' . $uStatus . '.']);
                exit;
            }

            // Never allow participation onboarding to alter administrative authorization roles
            $adminRoles = ['admin', 'head_admin', 'superadmin', 'moderator', 'donation_admin', 'campaign_admin', 'support_admin'];
            $currentRole = strtolower((string)($currentUser['role'] ?? 'donor'));
            $isAdminUser = in_array($currentRole, $adminRoles, true);

            $getScalar = static function (array $src, string $key): string {
                $val = $src[$key] ?? '';
                return is_scalar($val) ? trim((string)$val) : '';
            };

            $phoneRaw = $getScalar($payload, 'phone');
            $city     = $getScalar($payload, 'city');
            $barangay = $getScalar($payload, 'barangay');

            $cityPattern = "/^[\p{L}\p{N}\s.,'-]+$/u";
            $digits = preg_replace('/\D/', '', $phoneRaw);
            if (preg_match('/^63(9\d{9})$/', $digits, $m)) {
                $digits = '0' . $m[1];
            }
            $phone = preg_match('/^09\d{9}$/', $digits)
                ? substr($digits, 0, 4) . '-' . substr($digits, 4, 3) . '-' . substr($digits, 7, 4)
                : $phoneRaw;

            if ($phone === '' || !preg_match('/^09\d{2}-\d{3}-\d{4}$/', $phone)) {
                http_response_code(422);
                echo json_encode(['success' => false, 'field' => 'phone', 'message' => 'Active PH mobile number (09XX-XXX-XXXX) is required for assistance handover coordination.']);
                exit;
            }
            $locCheck = icd_psgc_validate_location($city, $barangay, '', true);
            if (!$locCheck['valid']) {
                http_response_code(422);
                echo json_encode(['success' => false, 'field' => $locCheck['field'] ?? 'city', 'message' => $locCheck['error']]);
                exit;
            }
            $city     = $locCheck['city'];
            $barangay = $locCheck['barangay'];

            $upd = $pdo->prepare("
                UPDATE users
                SET phone = :phone,
                    city = :city,
                    barangay = :brgy,
                    requester_status = 'pending_review',
                    requester_reviewed_by = NULL,
                    requester_reviewed_at = NULL,
                    requester_reason = NULL,
                    updated_at = NOW()
                WHERE id = :uid
            ");
            $upd->execute([
                ':phone' => $phone,
                ':city'  => $city,
                ':brgy'  => $barangay,
                ':uid'   => $userId,
            ]);

            echo json_encode([
                'success'          => true,
                'message'          => 'Assistance request participation submitted and is pending administrator review.',
                'role'             => $currentUser['role'],
                'requester_status' => 'pending_review',
                'capabilities'     => [
                    'can_donate'  => true,
                    'can_request' => false,
                    'is_admin'    => $isAdminUser,
                ],
                'profile'          => [
                    'phone'            => $phone,
                    'city'             => $city,
                    'barangay'         => $barangay,
                    'requester_status' => 'pending_review',
                    'requester_reason' => null,
                ],
            ]);
            exit;
        }

        if ($action === 'deactivate_account') {
            $roleStmt = $pdo->prepare("SELECT role FROM users WHERE id = :uid LIMIT 1");
            $roleStmt->execute([':uid' => $userId]);
            $role = (string)$roleStmt->fetchColumn();
            if (in_array($role, ['admin', 'head_admin', 'superadmin'], true)) {
                $headCount = (int)$pdo->query("SELECT COUNT(*) FROM users WHERE role IN ('admin', 'head_admin', 'superadmin') AND status = 'active'")->fetchColumn();
                if ($headCount <= 1) {
                    http_response_code(409);
                    echo json_encode(['success' => false, 'message' => 'Cannot deactivate the last active Head Administrator.']);
                    exit;
                }
            }

            $pdo->prepare("UPDATE users SET status = 'suspended', status_reason = 'User self-deactivated', updated_at = NOW() WHERE id = :uid")
                ->execute([':uid' => $userId]);
            icd_invalidate_user_sessions($pdo, $userId, null);
            if (session_status() === PHP_SESSION_ACTIVE) {
                session_destroy();
            }

            echo json_encode(['success' => true, 'message' => 'Your account has been deactivated.']);
            exit;
        }

        if ($action === 'upload_verification') {
            $file = $_FILES['verification_doc'] ?? null;
            if (!$file || !is_array($file) || ($file['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
                http_response_code(422);
                echo json_encode(['success' => false, 'message' => 'Please upload a valid verification image (JPG, PNG, or WEBP up to 5 MB).']);
                exit;
            }
            $vImg = icd_validate_uploaded_image($file, 5 * 1024 * 1024);
            if (empty($vImg['ok'])) {
                http_response_code(422);
                echo json_encode(['success' => false, 'message' => $vImg['error'] ?? 'Invalid verification image. Only JPG, PNG, or WEBP up to 5 MB are allowed.']);
                exit;
            }

            $fileId = icd_store_uploaded_file($pdo, (int)$userId, 'verification_evidence', 'user_verification', (int)$userId, $vImg);
            if ($fileId <= 0) {
                http_response_code(500);
                echo json_encode(['success' => false, 'message' => 'Could not store verification image securely.']);
                exit;
            }

            $pdo->prepare("UPDATE users SET verification_status = 'pending_review', verification_reason = NULL, updated_at = NOW() WHERE id = :uid")
                ->execute([':uid' => $userId]);

            echo json_encode([
                'success'                => true,
                'verification_status'    => 'pending_review',
                'verification_file_id'   => $fileId,
                'verification_image_url' => 'actions/verification_image.php?user_id=' . (int)$userId . '&v=' . $fileId,
                'verification_file_name' => (string)($vImg['original_name'] ?? 'verification_image'),
                'message'                => 'Verification image uploaded securely and queued for administrator review.',
            ]);
            exit;
        }

        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'Unsupported profile action.']);
        exit;
    } catch (Throwable $e) {
        error_log('user_profile error: ' . $e->getMessage());
        http_response_code(500);
        echo json_encode(['success' => false, 'message' => 'Database error updating profile.']);
        exit;
    }
}

// GET: Safe user profile
try {
    $stmt = $pdo->prepare("
        SELECT id, name, first_name, last_name, email, phone, role, status,
               COALESCE(verification_status, 'unverified') AS verification_status, verified_at, verification_reason,
               COALESCE(requester_status, 'not_requested') AS requester_status, requester_reviewed_at, requester_reason,
               city, barangay, province, department, recognition_opt_in, must_change_password, created_at, last_login_at
        FROM users WHERE id = :uid LIMIT 1
    ");
    $stmt->execute([':uid' => $userId]);
    $profile = $stmt->fetch();
    if (!$profile) {
        http_response_code(404);
        echo json_encode(['success' => false, 'message' => 'User not found.']);
        exit;
    }
    $adminRoles = ['admin', 'head_admin', 'superadmin', 'moderator', 'donation_admin', 'campaign_admin', 'support_admin'];
    $isAdminUser = in_array(strtolower((string)($profile['role'] ?? '')), $adminRoles, true);
    $reqStatus = strtolower((string)($profile['requester_status'] ?? 'not_requested'));
    $hasRequesterContact = ($reqStatus === 'approved') && !empty($profile['phone']) && !empty($profile['city']) && !empty($profile['barangay']);
    $profile['capabilities'] = [
        'can_donate'  => true,
        'can_request' => $hasRequesterContact,
        'is_admin'    => $isAdminUser,
    ];
    $vRow = icd_get_latest_uploaded_file($pdo, 'verification_evidence', 'user_verification', (int)$userId, false);
    if ($vRow !== null) {
        $profile['verification_file_id'] = (int)$vRow['id'];
        $profile['verification_image_url'] = 'actions/verification_image.php?user_id=' . (int)$userId . '&v=' . (int)$vRow['id'];
        $profile['verification_file_name'] = (string)($vRow['original_name'] ?? 'verification_image');
    }
    echo json_encode(['success' => true, 'profile' => $profile]);
} catch (Throwable $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Failed to load profile.']);
}
