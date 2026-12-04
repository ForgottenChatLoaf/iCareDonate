<?php
/**
 * iCareDonate — Administrative User & Administrator Account Management Endpoint
 * actions/admin_users.php
 *
 * GET: Retrieves user & administrator profiles, status, activity history, and metrics.
 * POST: Create admin (Head Admin only), update admin/user profile, change role (Head Admin only),
 *       initiate secure password reset (Head Admin only), and moderate (suspend/ban/activate).
 * Strictly prevents exposing password hashes or plaintext passwords.
 */

declare(strict_types=1);

require_once __DIR__ . '/../includes/admin_auth.php';
require_once __DIR__ . '/../includes/disposable_domains.php';
require_once __DIR__ . '/../includes/locations_psgc.php';
require_once __DIR__ . '/../includes/file_storage.php';

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store, no-cache, must-revalidate');

$pdo = getDB();
if ($pdo === null) {
    http_response_code(503);
    echo json_encode([
        'success' => false,
        'error'   => 'Database connection is currently unavailable.',
        'code'    => 'DB_UNAVAILABLE'
    ]);
    exit;
}

$admin = requireAdminRoleApi($pdo, ['moderator']);
$headRoles = ['admin', 'head_admin', 'superadmin'];
$allAdminRoles = ['admin', 'head_admin', 'superadmin', 'donation_admin', 'campaign_admin', 'moderator', 'support_admin'];
$isHeadAdmin = in_array($admin['role'], $headRoles, true);

/**
 * Authority hierarchy tier based on backend permissions:
 *   Tier 3: Head / Super Administrators (platform-wide authority)
 *   Tier 2: Specialized Administrators (domain-scoped authority)
 *   Tier 1: Community Members (donor / requester)
 */
$getAuthorityTier = static function (string $role) use ($headRoles, $allAdminRoles): int {
    $r = strtolower(trim($role));
    if (in_array($r, $headRoles, true)) return 3;
    if (in_array($r, $allAdminRoles, true)) return 2;
    return 1;
};

// ─────────────────────────────────────────────────────────────
// POST: Account Provisioning, Editing, Password Reset & Moderation
// ─────────────────────────────────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $rawInput = file_get_contents('php://input');
    $payload  = json_decode($rawInput, true) ?? $_POST;
    if (!icd_verify_csrf_request(is_array($payload) ? $payload : null)) {
        http_response_code(403);
        echo json_encode(['success' => false, 'message' => 'Invalid security token. Please refresh and try again.']);
        exit;
    }

    $action = trim((string)($payload['action'] ?? ''));

    // 1. Create Administrator (Head Admin Only)
    if ($action === 'create_admin') {
        if (!$isHeadAdmin) {
            http_response_code(403);
            echo json_encode(['success' => false, 'message' => 'Forbidden. Only Head Administrators can provision administrator accounts.']);
            exit;
        }
        $name       = trim((string)($payload['name'] ?? ''));
        $email      = strtolower(trim((string)($payload['email'] ?? '')));
        $password   = (string)($payload['password'] ?? '');
        $phone      = trim((string)($payload['phone'] ?? ''));
        $department = trim((string)($payload['department'] ?? ''));
        $reqRole    = strtolower(trim((string)($payload['role'] ?? 'donation_admin')));
        $allowedCreateRoles = ['admin', 'head_admin', 'donation_admin', 'campaign_admin', 'moderator', 'support_admin'];
        $assignedRole = in_array($reqRole, $allowedCreateRoles, true) ? $reqRole : 'donation_admin';

        if ($name === '' || mb_strlen($name) < 2 || !preg_match("/^[\p{L}\s.'\x{2018}\x{2019}-]+$/u", $name)) {
            http_response_code(422);
            echo json_encode(['success' => false, 'message' => 'Valid letter-only display name is required.']);
            exit;
        }
        $emailCheck = icd_validate_email_strict($email);
        if (!$emailCheck['valid']) {
            http_response_code(422);
            echo json_encode(['success' => false, 'field' => 'email', 'message' => $emailCheck['error']]);
            exit;
        }
        $email = $emailCheck['email'];
        if ($phone !== '' && !preg_match('/^09\d{2}-\d{3}-\d{4}$/', $phone)) {
            http_response_code(422);
            echo json_encode(['success' => false, 'message' => 'Mobile phone must follow the format 09XX-XXX-XXXX.']);
            exit;
        }
        if ($department !== '' && !preg_match("/^[\p{L}\s.&'-]+$/u", $department)) {
            http_response_code(422);
            echo json_encode(['success' => false, 'message' => 'Department must contain letters only.']);
            exit;
        }
        $pwErr = icd_validate_password_policy($password);
        if ($pwErr !== null) {
            http_response_code(422);
            echo json_encode(['success' => false, 'message' => $pwErr]);
            exit;
        }

        $stmtCheck = $pdo->prepare('SELECT id FROM users WHERE LOWER(email) = LOWER(:email) LIMIT 1');
        $stmtCheck->execute([':email' => $email]);
        if ($stmtCheck->fetch()) {
            http_response_code(409);
            echo json_encode(['success' => false, 'message' => 'A user account with this email already exists.']);
            exit;
        }

        $nameParts = preg_split('/\s+/', $name);
        $firstName = $nameParts[0] ?? $name;
        $lastName  = implode(' ', array_slice($nameParts, 1)) ?: 'Administrator';

        $hash = password_hash($password, PASSWORD_DEFAULT);
        $stmtIns = $pdo->prepare("
            INSERT INTO users (name, first_name, last_name, email, password_hash, must_change_password, phone, department, role, status, created_at, updated_at)
            VALUES (:name, :fn, :ln, :email, :hash, 1, :phone, :dept, :role, 'active', NOW(), NOW())
        ");
        $stmtIns->execute([
            ':name'  => $name,
            ':fn'    => $firstName,
            ':ln'    => $lastName,
            ':email' => $email,
            ':hash'  => $hash,
            ':phone' => $phone !== '' ? $phone : null,
            ':dept'  => $department !== '' ? $department : null,
            ':role'  => $assignedRole,
        ]);
        $newAdminId = (int)$pdo->lastInsertId();

        logAdminAction($pdo, 'ADMIN_CREATED', $admin['id'], $admin['name'], 'user', $newAdminId, "Created {$assignedRole} account for {$name} ({$email})", 'Created via administrator portal');
        echo json_encode(['success' => true, 'message' => "Admin account for {$name} ({$assignedRole}) created successfully.", 'id' => $newAdminId]);
        exit;
    }

    $targetId = (int)($payload['id'] ?? 0);
    $reason   = trim((string)($payload['reason'] ?? ''));

    if ($targetId <= 0) {
        http_response_code(422);
        echo json_encode(['success' => false, 'message' => 'Valid user ID is required.']);
        exit;
    }

    try {
        $stmtUser = $pdo->prepare('SELECT id, name, first_name, last_name, email, phone, city, barangay, department, role, status, COALESCE(verification_status, "unverified") AS verification_status, COALESCE(requester_status, "not_requested") AS requester_status FROM users WHERE id = :id LIMIT 1');
        $stmtUser->execute([':id' => $targetId]);
        $target = $stmtUser->fetch();

        if (!$target) {
            http_response_code(404);
            echo json_encode(['success' => false, 'message' => 'Target user account not found.']);
            exit;
        }

        $targetIsAdmin = in_array($target['role'], $allAdminRoles, true);

        // 2. Update Administrator Profile & Role (Head Admin Only)
        if ($action === 'update_admin') {
            if (!$isHeadAdmin) {
                http_response_code(403);
                echo json_encode(['success' => false, 'message' => 'Forbidden. Only Head Administrators can edit administrator accounts.']);
                exit;
            }

            $firstName  = trim((string)($payload['first_name'] ?? ''));
            $lastName   = trim((string)($payload['last_name'] ?? ''));
            $name       = trim((string)($payload['name'] ?? trim($firstName . ' ' . $lastName)));
            $email      = strtolower(trim((string)($payload['email'] ?? $target['email'])));
            $phone      = trim((string)($payload['phone'] ?? ($target['phone'] ?? '')));
            $department = trim((string)($payload['department'] ?? ($target['department'] ?? '')));
            $newRole    = strtolower(trim((string)($payload['role'] ?? $target['role'])));

            if ($name === '' || mb_strlen($name) < 2 || !preg_match("/^[\p{L}\s.'\x{2018}\x{2019}-]+$/u", $name)) {
                http_response_code(422);
                echo json_encode(['success' => false, 'message' => 'Administrator name must contain letters only (at least 2 characters).']);
                exit;
            }
            if ($phone !== '' && !preg_match('/^09\d{2}-\d{3}-\d{4}$/', $phone)) {
                http_response_code(422);
                echo json_encode(['success' => false, 'message' => 'Mobile phone must follow the format 09XX-XXX-XXXX.']);
                exit;
            }
            if ($department !== '' && !preg_match("/^[\p{L}\s.&'-]+$/u", $department)) {
                http_response_code(422);
                echo json_encode(['success' => false, 'message' => 'Department must contain letters only.']);
                exit;
            }
            $emailCheck = icd_validate_email_strict($email);
            if (!$emailCheck['valid']) {
                http_response_code(422);
                echo json_encode(['success' => false, 'field' => 'email', 'message' => $emailCheck['error']]);
                exit;
            }
            $email = $emailCheck['email'];
            $allowedAdminRoles = ['admin', 'head_admin', 'donation_admin', 'campaign_admin', 'moderator', 'support_admin'];
            if (!in_array($newRole, $allowedAdminRoles, true)) {
                http_response_code(422);
                echo json_encode(['success' => false, 'message' => 'Invalid administrator role specified.']);
                exit;
            }

            // Protect last active Head Administrator from demotion
            if (in_array($target['role'], $headRoles, true) && !in_array($newRole, $headRoles, true)) {
                $headCount = (int)$pdo->query("SELECT COUNT(*) FROM users WHERE role IN ('admin', 'head_admin', 'superadmin') AND status = 'active'")->fetchColumn();
                if ($headCount <= 1) {
                    http_response_code(409);
                    echo json_encode(['success' => false, 'message' => 'Action blocked: Cannot demote the last active Head Administrator.']);
                    exit;
                }
            }

            // Email uniqueness check
            $dup = $pdo->prepare('SELECT id FROM users WHERE LOWER(email) = LOWER(:email) AND id != :id LIMIT 1');
            $dup->execute([':email' => $email, ':id' => $targetId]);
            if ($dup->fetch()) {
                http_response_code(409);
                echo json_encode(['success' => false, 'message' => 'Another account already uses this email address.']);
                exit;
            }

            if ($firstName === '' && $lastName === '') {
                $parts = preg_split('/\s+/', $name);
                $firstName = $parts[0] ?? $name;
                $lastName  = implode(' ', array_slice($parts, 1));
            }

            $pdo->prepare("
                UPDATE users
                SET name = :name, first_name = :fn, last_name = :ln, email = :email,
                    phone = :phone, department = :dept, role = :role, updated_at = NOW()
                WHERE id = :id
            ")->execute([
                ':name'  => $name,
                ':fn'    => $firstName,
                ':ln'    => $lastName,
                ':email' => $email,
                ':phone' => $phone !== '' ? $phone : null,
                ':dept'  => $department !== '' ? $department : null,
                ':role'  => $newRole,
                ':id'    => $targetId,
            ]);

            if ($targetId === $admin['id']) {
                $_SESSION['icd_name']  = $name;
                $_SESSION['icd_email'] = $email;
                $_SESSION['icd_role']  = $newRole;
            }

            logAdminAction($pdo, 'ADMIN_UPDATED', $admin['id'], $admin['name'], 'user', $targetId, "Updated administrator {$name} ({$email}, role={$newRole})");
            echo json_encode(['success' => true, 'message' => "Administrator {$name} updated successfully."]);
            exit;
        }

        // 3. Update Regular User Details (Head Admin or Moderator for non-admins)
        if ($action === 'update_user') {
            if ($targetIsAdmin && !$isHeadAdmin) {
                http_response_code(403);
                echo json_encode(['success' => false, 'message' => 'Forbidden. Moderators cannot edit administrator accounts.']);
                exit;
            }

            $firstName = trim((string)($payload['first_name'] ?? ''));
            $lastName  = trim((string)($payload['last_name'] ?? ''));
            $name      = trim((string)($payload['name'] ?? trim($firstName . ' ' . $lastName)));
            $email     = strtolower(trim((string)($payload['email'] ?? $target['email'])));
            $phone     = trim((string)($payload['phone'] ?? ($target['phone'] ?? '')));
            $city      = trim((string)($payload['city'] ?? ($target['city'] ?? '')));
            $barangay  = trim((string)($payload['barangay'] ?? ($target['barangay'] ?? '')));

            if ($name === '' || mb_strlen($name) < 2 || !preg_match("/^[\p{L}\s.'\x{2018}\x{2019}-]+$/u", $name)) {
                http_response_code(422);
                echo json_encode(['success' => false, 'message' => 'User name must contain letters only (at least 2 characters).']);
                exit;
            }
            if ($phone !== '' && !preg_match('/^09\d{2}-\d{3}-\d{4}$/', $phone)) {
                http_response_code(422);
                echo json_encode(['success' => false, 'message' => 'Mobile phone must follow the format 09XX-XXX-XXXX.']);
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
            $emailCheck = icd_validate_email_strict($email);
            if (!$emailCheck['valid']) {
                http_response_code(422);
                echo json_encode(['success' => false, 'field' => 'email', 'message' => $emailCheck['error']]);
                exit;
            }
            $email = $emailCheck['email'];

            $dup = $pdo->prepare('SELECT id FROM users WHERE LOWER(email) = LOWER(:email) AND id != :id LIMIT 1');
            $dup->execute([':email' => $email, ':id' => $targetId]);
            if ($dup->fetch()) {
                http_response_code(409);
                echo json_encode(['success' => false, 'message' => 'Another account already uses this email address.']);
                exit;
            }

            if ($firstName === '' && $lastName === '') {
                $parts = preg_split('/\s+/', $name);
                $firstName = $parts[0] ?? $name;
                $lastName  = implode(' ', array_slice($parts, 1));
            }

            // Only Head Admin can change a regular user's role between donor/requester
            $roleToSave = $target['role'];
            if ($isHeadAdmin && isset($payload['role'])) {
                $reqUserRole = strtolower(trim((string)$payload['role']));
                if (in_array($reqUserRole, ['donor', 'requester'], true)) {
                    $roleToSave = $reqUserRole;
                }
            }

            $pdo->prepare("
                UPDATE users
                SET name = :name, first_name = :fn, last_name = :ln, email = :email,
                    phone = :phone, city = :city, barangay = :brgy, role = :role, updated_at = NOW()
                WHERE id = :id
            ")->execute([
                ':name'  => $name,
                ':fn'    => $firstName,
                ':ln'    => $lastName,
                ':email' => $email,
                ':phone' => $phone !== '' ? $phone : null,
                ':city'  => $city !== '' ? $city : null,
                ':brgy'  => $barangay !== '' ? $barangay : null,
                ':role'  => $roleToSave,
                ':id'    => $targetId,
            ]);

            logAdminAction($pdo, 'USER_UPDATED', $admin['id'], $admin['name'], 'user', $targetId, "Updated user profile for {$name} ({$email})");
            echo json_encode(['success' => true, 'message' => "User {$name} updated successfully."]);
            exit;
        }

        // 4. Initiate Secure Single-Use Password Reset (Head Admin Only)
        if ($action === 'initiate_password_reset') {
            if (!$isHeadAdmin) {
                http_response_code(403);
                echo json_encode(['success' => false, 'message' => 'Forbidden. Only Head Administrators can initiate password resets.']);
                exit;
            }
            if ($targetId === (int)$admin['id']) {
                http_response_code(403);
                echo json_encode(['success' => false, 'code' => 'SELF_MODERATION_FORBIDDEN', 'message' => 'Use your Profile & Security page to change your own password.']);
                exit;
            }
            if ($getAuthorityTier((string)$admin['role']) <= $getAuthorityTier((string)$target['role'])) {
                http_response_code(403);
                echo json_encode(['success' => false, 'code' => 'INSUFFICIENT_AUTHORITY', 'message' => 'Forbidden. You cannot reset the password of an equal or higher authority administrator.']);
                exit;
            }

            $rawToken  = bin2hex(random_bytes(32));
            $tokenHash = hash('sha256', $rawToken);

            $pdo->beginTransaction();
            // Invalidate any previous unused reset tokens for this user
            $pdo->prepare("UPDATE password_resets SET used_at = NOW() WHERE user_id = :uid AND used_at IS NULL")
                ->execute([':uid' => $targetId]);
            $pdo->prepare("
                INSERT INTO password_resets (user_id, token_hash, expires_at, created_by, created_at)
                VALUES (:uid, :th, DATE_ADD(NOW(), INTERVAL 1 HOUR), :by, NOW())
            ")->execute([
                ':uid' => $targetId,
                ':th'  => $tokenHash,
                ':by'  => $admin['id'],
            ]);
            $pdo->prepare("UPDATE users SET must_change_password = 1, updated_at = NOW() WHERE id = :uid")
                ->execute([':uid' => $targetId]);
            icd_invalidate_user_sessions($pdo, $targetId, null);
            $pdo->commit();

            logAdminAction($pdo, 'PASSWORD_RESET_INITIATED', $admin['id'], $admin['name'], 'user', $targetId, "Initiated 1-hour single-use password reset for {$target['name']} ({$target['email']})");

            $resetUrl = _icd_root() . 'frontend/reset-password.html?token=' . $rawToken;
            echo json_encode([
                'success'   => true,
                'message'   => "Secure single-use password reset link generated for {$target['name']} (expires in 1 hour). Existing sessions invalidated.",
                'reset_url' => $resetUrl,
                'token'     => $rawToken,
            ]);
            exit;
        }

        // 4b. Update Account Verification Status (Admin / Moderator)
        if ($action === 'update_verification') {
            if ($targetId === (int)$admin['id']) {
                http_response_code(403);
                echo json_encode(['success' => false, 'message' => 'Action blocked: Administrators cannot verify or modify their own verification status.']);
                exit;
            }
            $newVerif = strtolower(trim((string)($payload['verification_status'] ?? '')));
            $allowedVerif = ['unverified', 'pending_review', 'verified', 'rejected'];
            if (!in_array($newVerif, $allowedVerif, true)) {
                http_response_code(422);
                echo json_encode(['success' => false, 'message' => 'Invalid verification status specified.']);
                exit;
            }
            if ($newVerif === 'rejected' && $reason === '') {
                http_response_code(422);
                echo json_encode(['success' => false, 'message' => 'Please provide a brief reason when rejecting account verification.']);
                exit;
            }
            if ($newVerif === 'verified') {
                if (icd_get_latest_uploaded_file($pdo, 'verification_evidence', 'user_verification', $targetId, false) === null) {
                    http_response_code(422);
                    echo json_encode([
                        'success' => false,
                        'code'    => 'INCOMPLETE_EVIDENCE',
                        'message' => 'Cannot verify account: user has not uploaded required verification image evidence.',
                    ]);
                    exit;
                }
            }

            $prevVerif = (string)($target['verification_status'] ?? 'unverified');
            $verifBy   = in_array($newVerif, ['verified', 'rejected'], true) ? (int)$admin['id'] : null;
            $verifAt   = in_array($newVerif, ['verified', 'rejected'], true) ? date('Y-m-d H:i:s') : null;
            $verifReason = $reason !== '' ? mb_substr($reason, 0, 255) : null;

            $pdo->prepare("
                UPDATE users
                SET verification_status = :vs,
                    verified_by = :vb,
                    verified_at = :va,
                    verification_reason = :vr,
                    updated_at = NOW()
                WHERE id = :id
            ")->execute([
                ':vs' => $newVerif,
                ':vb' => $verifBy,
                ':va' => $verifAt,
                ':vr' => $verifReason,
                ':id' => $targetId,
            ]);

            logAdminAction(
                $pdo,
                'USER_VERIFICATION_UPDATED',
                $admin['id'],
                $admin['name'],
                'user',
                $targetId,
                "Updated account verification for {$target['name']} from {$prevVerif} to {$newVerif}",
                $verifReason ?: 'Account verification review'
            );

            try {
                $msgMap = [
                    'verified'       => 'Your iCareDonate account has been reviewed and verified by an administrator.',
                    'pending_review' => 'Your iCareDonate account verification is currently pending administrator review.',
                    'rejected'       => 'Your account verification was not approved' . ($verifReason ? ': ' . $verifReason : '.'),
                    'unverified'     => 'Your account verification status has been reset to Unverified.',
                ];
                $pdo->prepare("
                    INSERT INTO notifications (user_id, title, message, type, is_read, created_at)
                    VALUES (:uid, 'Account Verification Status Updated', :msg, 'verification', 0, NOW())
                ")->execute([':uid' => $targetId, ':msg' => $msgMap[$newVerif]]);
            } catch (PDOException $e) {}

            echo json_encode([
                'success'             => true,
                'message'             => "Account verification status updated to {$newVerif}.",
                'verification_status' => $newVerif,
                'verified_at'         => $verifAt,
                'verified_by_name'    => $verifBy !== null ? $admin['name'] : null,
                'verification_reason' => $verifReason,
            ]);
            exit;
        }

        // 4c. Update Requester Participation Approval Status (Separate from Identity Verification)
        if ($action === 'update_requester_status') {
            if ($targetIsAdmin && !$isHeadAdmin) {
                http_response_code(403);
                echo json_encode(['success' => false, 'message' => 'Forbidden. Moderators cannot review administrator accounts.']);
                exit;
            }
            $newReqStatus = strtolower(trim((string)($payload['requester_status'] ?? '')));
            $allowedReq = ['not_requested', 'pending_review', 'approved', 'rejected'];
            if (!in_array($newReqStatus, $allowedReq, true)) {
                http_response_code(422);
                echo json_encode(['success' => false, 'message' => 'Invalid requester participation status specified.']);
                exit;
            }
            if ($newReqStatus === 'rejected' && $reason === '') {
                http_response_code(422);
                echo json_encode(['success' => false, 'message' => 'Please provide a brief reason when rejecting requester participation.']);
                exit;
            }
            if ($newReqStatus === 'approved') {
                if (trim((string)($target['phone'] ?? '')) === '' || trim((string)($target['city'] ?? '')) === '' || trim((string)($target['barangay'] ?? '')) === '') {
                    http_response_code(422);
                    echo json_encode([
                        'success' => false,
                        'code'    => 'INCOMPLETE_REQUESTER_DETAILS',
                        'message' => 'Cannot approve requester participation: mobile number, city, and barangay are required.',
                    ]);
                    exit;
                }
            }

            $prevReqStatus = (string)($target['requester_status'] ?? 'not_requested');
            $revBy = in_array($newReqStatus, ['approved', 'rejected'], true) ? (int)$admin['id'] : null;
            $revAt = in_array($newReqStatus, ['approved', 'rejected'], true) ? date('Y-m-d H:i:s') : null;
            $reqReason = $reason !== '' ? mb_substr($reason, 0, 255) : null;

            $pdo->prepare("
                UPDATE users
                SET requester_status = :rs,
                    requester_reviewed_by = :rb,
                    requester_reviewed_at = :ra,
                    requester_reason = :rr,
                    updated_at = NOW()
                WHERE id = :id
            ")->execute([
                ':rs' => $newReqStatus,
                ':rb' => $revBy,
                ':ra' => $revAt,
                ':rr' => $reqReason,
                ':id' => $targetId,
            ]);

            logAdminAction(
                $pdo,
                'REQUESTER_PARTICIPATION_UPDATED',
                $admin['id'],
                $admin['name'],
                'user',
                $targetId,
                "Updated requester participation for {$target['name']} from {$prevReqStatus} to {$newReqStatus}",
                $reqReason ?: 'Requester participation review'
            );

            try {
                $msgMap = [
                    'approved'       => 'Your request to submit assistance requests has been approved by an administrator.',
                    'pending_review' => 'Your requester participation request is currently pending administrator review.',
                    'rejected'       => 'Your requester participation request was not approved' . ($reqReason ? ': ' . $reqReason : '.'),
                    'not_requested'  => 'Your requester participation status has been reset.',
                ];
                $pdo->prepare("
                    INSERT INTO notifications (user_id, title, message, type, is_read, created_at)
                    VALUES (:uid, 'Requester Participation Status Updated', :msg, 'system', 0, NOW())
                ")->execute([':uid' => $targetId, ':msg' => $msgMap[$newReqStatus]]);
            } catch (PDOException $e) {}

            echo json_encode([
                'success'                  => true,
                'message'                  => "Requester participation status updated to {$newReqStatus}.",
                'requester_status'         => $newReqStatus,
                'requester_reviewed_at'    => $revAt,
                'requester_reviewed_by_name' => $revBy !== null ? $admin['name'] : null,
                'requester_reason'         => $reqReason,
            ]);
            exit;
        }

        // 5. Moderation actions: enforce self-moderation & authority hierarchy server-side
        if ($targetId === (int)$admin['id']) {
            http_response_code(403);
            echo json_encode(['success' => false, 'code' => 'SELF_MODERATION_FORBIDDEN', 'message' => 'You cannot moderate your own account.']);
            exit;
        }

        $actorTier  = $getAuthorityTier((string)$admin['role']);
        $targetTier = $getAuthorityTier((string)$target['role']);
        if ($actorTier <= $targetTier) {
            http_response_code(403);
            echo json_encode(['success' => false, 'code' => 'INSUFFICIENT_AUTHORITY', 'message' => 'Forbidden. You cannot moderate an account with equal or higher authority.']);
            exit;
        }

        // Prevent removing, suspending, or banning the last active Head Administrator
        if (in_array($target['role'], $headRoles, true) && in_array($action, ['suspend', 'ban'], true)) {
            $headCount = (int)$pdo->query("SELECT COUNT(*) FROM users WHERE role IN ('admin', 'head_admin', 'superadmin') AND status = 'active'")->fetchColumn();
            if ($headCount <= 1) {
                http_response_code(409);
                echo json_encode(['success' => false, 'message' => 'Action blocked: Cannot suspend or ban the last active Head Administrator.']);
                exit;
            }
        }

        $targetName = $target['name'];
        $targetStatus = strtolower((string)($target['status'] ?? 'active'));

        $isMeaningfulReason = static function (string $r): bool {
            $compact = preg_replace('/\s+/', '', $r);
            if (mb_strlen($r) < 10 || mb_strlen($compact) < 8) {
                return false;
            }
            if (preg_match('/^(.)\1+$/u', $compact) || preg_match('/(.)\1{4,}/u', $r)) {
                return false;
            }
            return true;
        };

        switch ($action) {
            case 'warn':
                if (!$isMeaningfulReason($reason)) {
                    http_response_code(422);
                    echo json_encode(['success' => false, 'field' => 'reason', 'message' => 'Please enter a meaningful formal warning reason (at least 10 characters, no repeated filler).']);
                    exit;
                }
                // Prevent accidental duplicate warning within 2 minutes
                try {
                    $dupW = $pdo->prepare("
                        SELECT id FROM audit_logs
                        WHERE action = 'USER_WARNED' AND actor_id = :aid AND target_id = :tid
                          AND LOWER(reason) = LOWER(:rsn) AND created_at >= (NOW() - INTERVAL 2 MINUTE)
                        LIMIT 1
                    ");
                    $dupW->execute([':aid' => $admin['id'], ':tid' => $targetId, ':rsn' => $reason]);
                    if ($dupW->fetch()) {
                        http_response_code(409);
                        echo json_encode(['success' => false, 'message' => 'This warning was already issued recently.']);
                        exit;
                    }
                } catch (PDOException $e) {}
                logAdminAction($pdo, 'USER_WARNED', $admin['id'], $admin['name'], 'user', $targetId, "Issued warning to {$targetName}", $reason);
                try {
                    $pdo->prepare("
                        INSERT INTO notifications (user_id, title, message, type, is_read, created_at)
                        VALUES (:uid, 'Account Warning Notice', :msg, 'warning', 0, NOW())
                    ")->execute([':uid' => $targetId, ':msg' => 'Administrator warning: ' . $reason]);
                } catch (PDOException $e) {}
                echo json_encode(['success' => true, 'message' => "Formal warning issued to {$targetName}."]);
                exit;

            case 'suspend':
                if ($targetStatus === 'suspended') {
                    http_response_code(409);
                    echo json_encode(['success' => false, 'message' => "Account #{$targetId} ({$targetName}) is already suspended."]);
                    exit;
                }
                if (!$isMeaningfulReason($reason)) {
                    http_response_code(422);
                    echo json_encode(['success' => false, 'field' => 'reason', 'message' => 'A meaningful suspension reason (at least 10 characters, no repeated filler) is required.']);
                    exit;
                }
                $pdo->beginTransaction();
                $pdo->prepare("UPDATE users SET status = 'suspended', status_reason = :reason, updated_at = NOW() WHERE id = :id")
                    ->execute([':reason' => $reason, ':id' => $targetId]);
                $archStmt = $pdo->prepare("UPDATE donations SET status = 'archived', updated_at = NOW() WHERE donor_id = :id AND status IN ('approved', 'pending')");
                $archStmt->execute([':id' => $targetId]);
                $archivedCount = $archStmt->rowCount();
                icd_invalidate_user_sessions($pdo, $targetId, null);
                $pdo->commit();
                logAdminAction($pdo, 'USER_SUSPENDED', $admin['id'], $admin['name'], 'user', $targetId, "Suspended {$targetName}; archived {$archivedCount} active/pending donation(s)", $reason);
                echo json_encode(['success' => true, 'message' => "Account #{$targetId} ({$targetName}) has been suspended and {$archivedCount} active donation(s) archived.", 'status' => 'suspended', 'archived_donations' => $archivedCount]);
                exit;

            case 'ban':
                if ($targetStatus === 'banned') {
                    http_response_code(409);
                    echo json_encode(['success' => false, 'message' => "Account #{$targetId} ({$targetName}) is already permanently banned."]);
                    exit;
                }
                if (!$isMeaningfulReason($reason)) {
                    http_response_code(422);
                    echo json_encode(['success' => false, 'field' => 'reason', 'message' => 'A meaningful ban reason (at least 10 characters, no repeated filler) is required.']);
                    exit;
                }
                $pdo->beginTransaction();
                $pdo->prepare("UPDATE users SET status = 'banned', status_reason = :reason, updated_at = NOW() WHERE id = :id")
                    ->execute([':reason' => $reason, ':id' => $targetId]);
                $archStmt = $pdo->prepare("UPDATE donations SET status = 'archived', updated_at = NOW() WHERE donor_id = :id AND status IN ('approved', 'pending')");
                $archStmt->execute([':id' => $targetId]);
                $archivedCount = $archStmt->rowCount();
                icd_invalidate_user_sessions($pdo, $targetId, null);
                $pdo->commit();
                logAdminAction($pdo, 'USER_BANNED', $admin['id'], $admin['name'], 'user', $targetId, "Banned {$targetName}; archived {$archivedCount} active/pending donation(s)", $reason);
                echo json_encode(['success' => true, 'message' => "Account #{$targetId} ({$targetName}) has been permanently banned and {$archivedCount} active donation(s) archived.", 'status' => 'banned', 'archived_donations' => $archivedCount]);
                exit;

            case 'activate':
            case 'restore':
            case 'approve_verification':
                $pdo->prepare("UPDATE users SET status = 'active', status_reason = NULL, updated_at = NOW() WHERE id = :id")
                    ->execute([':id' => $targetId]);
                logAdminAction($pdo, 'USER_RESTORED', $admin['id'], $admin['name'], 'user', $targetId, "Activated {$targetName}", 'Account activated in good standing');
                echo json_encode(['success' => true, 'message' => "Account #{$targetId} ({$targetName}) is now active.", 'status' => 'active']);
                exit;

            case 'delete_permanently':
                if (!$isHeadAdmin) {
                    http_response_code(403);
                    echo json_encode(['success' => false, 'message' => 'Forbidden. Only Head Administrators or Superadmins can permanently delete accounts.']);
                    exit;
                }
                if (in_array($target['role'], $headRoles, true)) {
                    $headCount = (int)$pdo->query("SELECT COUNT(*) FROM users WHERE role IN ('admin', 'head_admin', 'superadmin') AND status = 'active'")->fetchColumn();
                    if ($headCount <= 1) {
                        http_response_code(409);
                        echo json_encode(['success' => false, 'message' => 'Action blocked: Cannot delete the last active Head Administrator.']);
                        exit;
                    }
                }
                $confirmName = trim((string)($payload['confirm_name'] ?? ''));
                if ($confirmName === '' || mb_strtolower($confirmName, 'UTF-8') !== mb_strtolower($targetName, 'UTF-8')) {
                    http_response_code(422);
                    echo json_encode(['success' => false, 'field' => 'confirm_name', 'message' => 'Please type the exact account name to confirm permanent deletion.']);
                    exit;
                }

                // Safeguard: block permanent deletion if unresolved handovers/transactions exist
                $unresolvedHandovers = 0;
                try {
                    $hStmt = $pdo->prepare("SELECT COUNT(*) FROM handovers WHERE (donor_id = :id1 OR requester_id = :id2) AND status IN ('scheduled', 'pending', 'in_progress')");
                    $hStmt->execute([':id1' => $targetId, ':id2' => $targetId]);
                    $unresolvedHandovers = (int)$hStmt->fetchColumn();
                } catch (PDOException $e) {}
                if ($unresolvedHandovers > 0) {
                    http_response_code(409);
                    echo json_encode([
                        'success' => false,
                        'code'    => 'UNRESOLVED_TRANSACTIONS',
                        'message' => "Action blocked: Account #{$targetId} has {$unresolvedHandovers} unresolved handover/claim transaction(s). Complete or cancel them before permanent deletion."
                    ]);
                    exit;
                }

                $pdo->beginTransaction();

                // Collect related donation & request IDs before cascade delete
                $donIds = [];
                try {
                    $dStmt = $pdo->prepare('SELECT id FROM donations WHERE donor_id = :uid');
                    $dStmt->execute([':uid' => $targetId]);
                    $donIds = array_map('intval', $dStmt->fetchAll(PDO::FETCH_COLUMN));
                } catch (PDOException $e) {}

                $reqIds = [];
                try {
                    $rStmt = $pdo->prepare('SELECT id FROM requests WHERE requester_id = :uid');
                    $rStmt->execute([':uid' => $targetId]);
                    $reqIds = array_map('intval', $rStmt->fetchAll(PDO::FETCH_COLUMN));
                } catch (PDOException $e) {}

                $deletedFilesCount = 0;
                // Clean up orphaned uploaded_files MEDIUMBLOBs for donations, requests, and avatar
                if (!empty($donIds)) {
                    $inDon = implode(',', array_fill(0, count($donIds), '?'));
                    try {
                        $ufDel = $pdo->prepare("DELETE FROM uploaded_files WHERE entity_type = 'donation' AND entity_id IN ({$inDon})");
                        $ufDel->execute($donIds);
                        $deletedFilesCount += $ufDel->rowCount();
                    } catch (PDOException $e) {}
                }
                if (!empty($reqIds)) {
                    $inReq = implode(',', array_fill(0, count($reqIds), '?'));
                    try {
                        $ufDelR = $pdo->prepare("DELETE FROM uploaded_files WHERE entity_type = 'request' AND entity_id IN ({$inReq})");
                        $ufDelR->execute($reqIds);
                        $deletedFilesCount += $ufDelR->rowCount();
                    } catch (PDOException $e) {}
                }
                try {
                    $ufDelA = $pdo->prepare("DELETE FROM uploaded_files WHERE entity_type IN ('avatar', 'user_avatar') AND entity_id = :uid");
                    $ufDelA->execute([':uid' => $targetId]);
                    $deletedFilesCount += $ufDelA->rowCount();
                } catch (PDOException $e) {}

                // Explicit cleanup of sessions, avatars, notifications, password resets
                foreach (['user_sessions', 'user_avatars', 'notifications', 'password_resets', 'user_achievements'] as $tbl) {
                    try {
                        $pdo->prepare("DELETE FROM {$tbl} WHERE user_id = :uid")->execute([':uid' => $targetId]);
                    } catch (PDOException $e) {}
                }

                // Physically delete user (cascades donations, requests, handovers, support_conversations)
                $delUser = $pdo->prepare('DELETE FROM users WHERE id = :id');
                $delUser->execute([':id' => $targetId]);
                $pdo->commit();

                // Non-PII audit record
                logAdminAction(
                    $pdo,
                    'USER_PERMANENTLY_DELETED',
                    $admin['id'],
                    $admin['name'],
                    'user',
                    $targetId,
                    "Permanently deleted account #{$targetId} (role={$target['role']}); removed " . count($donIds) . " donation(s), " . count($reqIds) . " request(s), {$deletedFilesCount} uploaded file(s)",
                    $reason !== '' ? $reason : 'Permanent account deletion by Head Administrator'
                );

                echo json_encode([
                    'success' => true,
                    'message' => "Account #{$targetId} has been permanently deleted along with " . count($donIds) . " donation(s), " . count($reqIds) . " request(s), and {$deletedFilesCount} uploaded file(s).",
                    'deleted_user_id' => $targetId,
                ]);
                exit;

            default:
                http_response_code(400);
                echo json_encode(['success' => false, 'message' => 'Invalid action requested.']);
                exit;
        }

    } catch (Throwable $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        error_log('admin_users POST error: ' . $e->getMessage());
        http_response_code(500);
        echo json_encode(['success' => false, 'message' => 'Failed to execute account operation.']);
        exit;
    }
}

// ─────────────────────────────────────────────────────────────
// GET: Query User & Admin Accounts
// ─────────────────────────────────────────────────────────────
$singleId = isset($_GET['id']) ? (int)$_GET['id'] : 0;
$status   = trim((string)($_GET['status'] ?? 'all'));
$search   = trim((string)($_GET['search'] ?? $_GET['q'] ?? ''));
$role     = trim((string)($_GET['role'] ?? ''));
$roleExact = trim((string)($_GET['role_exact'] ?? ''));

try {
    if ($singleId > 0 && isset($_GET['action']) && $_GET['action'] === 'deletion_impact') {
        if (!$isHeadAdmin) {
            http_response_code(403);
            echo json_encode(['success' => false, 'message' => 'Forbidden. Only Head Administrators can inspect account deletion impact.']);
            exit;
        }
        $uStmt = $pdo->prepare('SELECT id, name, email, role, status FROM users WHERE id = :id LIMIT 1');
        $uStmt->execute([':id' => $singleId]);
        $uRow = $uStmt->fetch();
        if (!$uRow) {
            http_response_code(404);
            echo json_encode(['success' => false, 'message' => 'User not found.']);
            exit;
        }

        $impact = [
            'donations_total'      => 0,
            'donations_active'     => 0,
            'requests_total'       => 0,
            'requests_active'      => 0,
            'donation_images'      => 0,
            'user_avatars'         => 0,
            'support_conversations'=> 0,
            'notifications'        => 0,
            'handovers_unresolved' => 0,
        ];
        try {
            $d = $pdo->prepare("SELECT COUNT(*) AS tot, SUM(CASE WHEN status IN ('pending','approved','claimed') THEN 1 ELSE 0 END) AS act FROM donations WHERE donor_id = :uid");
            $d->execute([':uid' => $singleId]);
            $dr = $d->fetch();
            $impact['donations_total'] = (int)($dr['tot'] ?? 0);
            $impact['donations_active'] = (int)($dr['act'] ?? 0);
        } catch (PDOException $e) {}
        try {
            $r = $pdo->prepare("SELECT COUNT(*) AS tot, SUM(CASE WHEN status IN ('pending','approved') THEN 1 ELSE 0 END) AS act FROM requests WHERE requester_id = :uid");
            $r->execute([':uid' => $singleId]);
            $rr = $r->fetch();
            $impact['requests_total'] = (int)($rr['tot'] ?? 0);
            $impact['requests_active'] = (int)($rr['act'] ?? 0);
        } catch (PDOException $e) {}
        try {
            $im = $pdo->prepare("SELECT COUNT(*) FROM donation_images di INNER JOIN donations d ON di.donation_id = d.id WHERE d.donor_id = :uid");
            $im->execute([':uid' => $singleId]);
            $impact['donation_images'] = (int)$im->fetchColumn();
        } catch (PDOException $e) {}
        try {
            $av = $pdo->prepare("SELECT COUNT(*) FROM user_avatars WHERE user_id = :uid");
            $av->execute([':uid' => $singleId]);
            $impact['user_avatars'] = (int)$av->fetchColumn();
        } catch (PDOException $e) {}
        try {
            $sc = $pdo->prepare("SELECT COUNT(*) FROM support_conversations WHERE user_id = :uid");
            $sc->execute([':uid' => $singleId]);
            $impact['support_conversations'] = (int)$sc->fetchColumn();
        } catch (PDOException $e) {}
        try {
            $nt = $pdo->prepare("SELECT COUNT(*) FROM notifications WHERE user_id = :uid");
            $nt->execute([':uid' => $singleId]);
            $impact['notifications'] = (int)$nt->fetchColumn();
        } catch (PDOException $e) {}
        try {
            $ho = $pdo->prepare("SELECT COUNT(*) FROM handovers WHERE (donor_id = :uid1 OR requester_id = :uid2) AND status IN ('scheduled','pending','in_progress')");
            $ho->execute([':uid1' => $singleId, ':uid2' => $singleId]);
            $impact['handovers_unresolved'] = (int)$ho->fetchColumn();
        } catch (PDOException $e) {}

        $actorTier  = $getAuthorityTier((string)$admin['role']);
        $targetTier = $getAuthorityTier((string)$uRow['role']);
        $isSelf     = ((int)$uRow['id'] === (int)$admin['id']);
        $blockReasons = [];
        if ($isSelf) $blockReasons[] = 'You cannot permanently delete your own account.';
        if ($actorTier <= $targetTier) $blockReasons[] = 'Insufficient authority for this account role.';
        if ($impact['handovers_unresolved'] > 0) $blockReasons[] = "{$impact['handovers_unresolved']} unresolved handover(s) must be completed or cancelled first.";

        echo json_encode([
            'success'       => true,
            'user'          => $uRow,
            'impact'        => $impact,
            'can_delete'    => empty($blockReasons),
            'block_reasons' => $blockReasons,
        ]);
        exit;
    }

    if ($singleId > 0) {
        $stmtUser = $pdo->prepare("
            SELECT u.id, u.name, u.first_name, u.last_name, u.email, u.role,
                   COALESCE(u.phone, '') AS phone,
                   COALESCE(u.city, 'Metro Manila') AS city,
                   COALESCE(u.barangay, '') AS barangay,
                   COALESCE(u.department, '') AS department,
                   u.status, u.status_reason,
                   COALESCE(u.verification_status, 'unverified') AS verification_status,
                   u.verified_by, vb.name AS verified_by_name, u.verified_at, u.verification_reason,
                   COALESCE(u.requester_status, 'not_requested') AS requester_status,
                   u.requester_reviewed_by, rb.name AS requester_reviewed_by_name, u.requester_reviewed_at, u.requester_reason,
                   u.must_change_password, u.created_at, u.last_login_at
            FROM users u
            LEFT JOIN users vb ON vb.id = u.verified_by
            LEFT JOIN users rb ON rb.id = u.requester_reviewed_by
            WHERE u.id = :id
            LIMIT 1
        ");
        $stmtUser->execute([':id' => $singleId]);
        $user = $stmtUser->fetch();

        if (!$user) {
            http_response_code(404);
            echo json_encode(['success' => false, 'message' => 'User not found.']);
            exit;
        }

        $vRow = icd_get_latest_uploaded_file($pdo, 'verification_evidence', 'user_verification', $singleId, false);
        if ($vRow !== null) {
            $user['verification_file_id'] = (int)$vRow['id'];
            $user['verification_image_url'] = 'actions/verification_image.php?user_id=' . (int)$singleId . '&v=' . (int)$vRow['id'];
            $user['verification_file_name'] = (string)($vRow['original_name'] ?? 'verification_image');
            $user['verification_submitted_at'] = (string)($vRow['created_at'] ?? '');
        }

        $userDonations = [];
        try {
            $stmtDon = $pdo->prepare("SELECT id, title, category, quantity, unit, status, created_at FROM donations WHERE donor_id = :uid ORDER BY created_at DESC LIMIT 20");
            $stmtDon->execute([':uid' => $singleId]);
            $userDonations = $stmtDon->fetchAll();
        } catch (PDOException $e) {}

        $userRequests = [];
        try {
            $stmtReq = $pdo->prepare("
                SELECT r.id, COALESCE(NULLIF(r.item_title, ''), d.title, 'Community Request') AS item_title,
                       r.quantity, r.unit, r.status, r.created_at
                FROM requests r
                LEFT JOIN donations d ON r.donation_id = d.id
                WHERE r.requester_id = :uid
                ORDER BY r.created_at DESC LIMIT 20
            ");
            $stmtReq->execute([':uid' => $singleId]);
            $userRequests = $stmtReq->fetchAll();
        } catch (PDOException $e) {}

        $actorTier  = $getAuthorityTier((string)$admin['role']);
        $targetTier = $getAuthorityTier((string)$user['role']);
        $isSelf     = ((int)$user['id'] === (int)$admin['id']);
        $canMod     = !$isSelf && ($actorTier > $targetTier);
        $user['is_self'] = $isSelf;
        $user['can_moderate'] = $canMod;
        $user['is_test_account'] = str_ends_with(strtolower((string)$user['email']), '@icaredonate.test');

        echo json_encode([
            'success'          => true,
            'user'             => $user,
            'data'             => $user,
            'donations'        => $userDonations,
            'requests'         => $userRequests,
            'current_admin_id' => (int)$admin['id'],
            'can_moderate'     => $canMod,
        ]);
        exit;
    }

    $includeTest = (isset($_GET['include_test']) && $_GET['include_test'] === '1');
    $baseWhere = ' WHERE 1=1';
    if (!$includeTest) {
        $baseWhere .= " AND LOWER(u.email) NOT LIKE '%@icaredonate.test'";
    }
    $baseParams = [];

    if ($roleExact !== '') {
        $baseWhere .= ' AND u.role = :role_exact';
        $baseParams[':role_exact'] = $roleExact;
    } elseif ($role === 'admin') {
        $baseWhere .= " AND u.role IN ('admin', 'head_admin', 'donation_admin', 'campaign_admin', 'moderator', 'support_admin', 'superadmin')";
    } elseif ($role === 'regular') {
        $baseWhere .= " AND u.role IN ('donor', 'requester')";
    } elseif ($role !== '') {
        $baseWhere .= ' AND u.role = :role';
        $baseParams[':role'] = $role;
    }

    if ($search !== '') {
        $baseWhere .= ' AND (u.name LIKE :s OR u.email LIKE :s OR u.city LIKE :s)';
        $baseParams[':s'] = '%' . $search . '%';
    }

    $statusWhere = '';
    $listParams = $baseParams;
    if ($status === 'pending_identity') {
        $statusWhere = " AND u.verification_status = 'pending_review'";
    } elseif ($status === 'pending_requester') {
        $statusWhere = " AND u.requester_status = 'pending_review'";
    } elseif ($status !== '' && $status !== 'all') {
        $statusWhere = ' AND u.status = :status';
        $listParams[':status'] = $status;
    }

    $sql = "
        SELECT u.id, u.name, u.first_name, u.last_name, u.email, u.role,
               COALESCE(u.phone, '') AS phone,
               COALESCE(u.city, 'Metro Manila') AS city,
               COALESCE(u.barangay, '') AS barangay,
               COALESCE(u.department, '') AS department,
               u.status, COALESCE(u.verification_status, 'unverified') AS verification_status, u.verified_at,
               COALESCE(u.requester_status, 'not_requested') AS requester_status, u.requester_reviewed_at,
               u.must_change_password, u.created_at, u.last_login_at
        FROM users u
        {$baseWhere}{$statusWhere}
        ORDER BY u.id ASC LIMIT 200
    ";

    $stmt = $pdo->prepare($sql);
    $stmt->execute($listParams);
    $users = $stmt->fetchAll();
    $actorTier = $getAuthorityTier((string)$admin['role']);
    foreach ($users as &$uRow) {
        $isSelf = ((int)$uRow['id'] === (int)$admin['id']);
        $targetTier = $getAuthorityTier((string)($uRow['role'] ?? 'donor'));
        $uRow['is_self'] = $isSelf;
        $uRow['can_moderate'] = !$isSelf && ($actorTier > $targetTier);
        $uRow['is_test_account'] = str_ends_with(strtolower((string)($uRow['email'] ?? '')), '@icaredonate.test');
    }
    unset($uRow);

    $counts = [
        'all'                  => 0,
        'active'               => 0,
        'pending_verification' => 0,
        'pending_identity'     => 0,
        'pending_requester'    => 0,
        'suspended'            => 0,
        'banned'               => 0,
    ];
    try {
        $cStmt = $pdo->prepare("
            SELECT
                COUNT(*) AS total,
                SUM(CASE WHEN u.status = 'active' THEN 1 ELSE 0 END) AS active_cnt,
                SUM(CASE WHEN u.status = 'pending_verification' THEN 1 ELSE 0 END) AS pending_cnt,
                SUM(CASE WHEN u.verification_status = 'pending_review' THEN 1 ELSE 0 END) AS pending_id_cnt,
                SUM(CASE WHEN u.requester_status = 'pending_review' THEN 1 ELSE 0 END) AS pending_req_cnt,
                SUM(CASE WHEN u.status = 'suspended' THEN 1 ELSE 0 END) AS suspended_cnt,
                SUM(CASE WHEN u.status = 'banned' THEN 1 ELSE 0 END) AS banned_cnt
            FROM users u
            {$baseWhere}
        ");
        $cStmt->execute($baseParams);
        $cRow = $cStmt->fetch();
        if ($cRow) {
            $counts['all']                  = (int)$cRow['total'];
            $counts['active']               = (int)$cRow['active_cnt'];
            $counts['pending_verification'] = (int)$cRow['pending_cnt'];
            $counts['pending_identity']     = (int)$cRow['pending_id_cnt'];
            $counts['pending_requester']    = (int)$cRow['pending_req_cnt'];
            $counts['suspended']            = (int)$cRow['suspended_cnt'];
            $counts['banned']               = (int)$cRow['banned_cnt'];
        }
    } catch (PDOException $e) {}

    echo json_encode([
        'success'          => true,
        'users'            => $users,
        'counts'           => $counts,
        'current_admin_id' => (int)$admin['id'],
    ]);
} catch (Throwable $e) {
    error_log('admin_users GET error: ' . $e->getMessage());
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Failed to load user accounts.']);
}
