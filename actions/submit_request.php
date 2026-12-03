<?php
/**
 * iCareDonate — Assistance Request Submission Handler (POST only)
 * actions/submit_request.php
 *
 * Validates request data, enforces the pending submission restriction,
 * collects and verifies requester personal & contact details, and persists
 * to MySQL requests table with transaction safety and notification generation.
 */

declare(strict_types=1);

require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/database.php';
require_once __DIR__ . '/../includes/rate_limiter.php';

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store, no-cache, must-revalidate');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Method Not Allowed. POST required.']);
    exit;
}

// 1. Authenticate Requester
$userId = getAuthenticatedUserId();
if ($userId === null) {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Please log in to submit an assistance request.']);
    exit;
}

// 2. Database Connection
$pdo = getDB();
if ($pdo === null) {
    http_response_code(503);
    echo json_encode(['success' => false, 'message' => 'Database service is currently unavailable. Please try again shortly.']);
    exit;
}

// Read payload from POST or JSON
$rawInput = file_get_contents('php://input');
$jsonBody = json_decode($rawInput, true) ?? [];
$mergedInput = !empty($_POST) ? $_POST : $jsonBody;

if (!icd_verify_csrf_request($mergedInput)) {
    http_response_code(403);
    echo json_encode(['success' => false, 'message' => 'Security verification failed (invalid CSRF token). Please refresh and try again.']);
    exit;
}

if (icd_is_honeypot_triggered($mergedInput)) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Submission could not be verified. Please try again.']);
    exit;
}

icd_enforce_rate_limit('submit_request', 10, 900, $userId);

// Verify account is active AND requester capability is enabled
$stCheck = $pdo->prepare('SELECT status, phone, city, barangay FROM users WHERE id = :uid LIMIT 1');
$stCheck->execute([':uid' => $userId]);
$uCheckRow = $stCheck->fetch();
$uStatus = strtolower((string)($uCheckRow['status'] ?? 'active'));
if ($uStatus === 'suspended' || $uStatus === 'banned') {
    http_response_code(403);
    echo json_encode(['success' => false, 'message' => 'Your account is currently ' . $uStatus . ' and cannot submit requests.']);
    exit;
}
if (!$uCheckRow || empty(trim((string)$uCheckRow['phone'])) || empty(trim((string)$uCheckRow['city'])) || empty(trim((string)$uCheckRow['barangay']))) {
    http_response_code(403);
    echo json_encode([
        'success' => false,
        'code'    => 'REQUESTER_DISABLED',
        'message' => 'Please enable Assistance Requests in your Profile & Settings (mobile number, city, and barangay required) before submitting a request.',
    ]);
    exit;
}

$donationId      = isset($_POST['donation_id']) ? (int)$_POST['donation_id'] : (isset($jsonBody['donation_id']) ? (int)$jsonBody['donation_id'] : null);
$itemTitle       = trim((string)($_POST['item_title'] ?? ($jsonBody['item_title'] ?? '')));
$category        = trim((string)($_POST['category'] ?? ($jsonBody['category'] ?? '')));
$quantityRaw     = trim((string)($_POST['quantity'] ?? ($_POST['quantity_needed'] ?? ($jsonBody['quantity'] ?? ($jsonBody['quantity_needed'] ?? '1')))));
$quantity        = ctype_digit($quantityRaw) ? (int)$quantityRaw : 0;
$unit            = trim((string)($_POST['unit'] ?? ($jsonBody['unit'] ?? 'packs')));
$reason          = trim((string)($_POST['reason'] ?? ($_POST['situation'] ?? ($jsonBody['reason'] ?? ($jsonBody['situation'] ?? '')))));
$proofType       = trim((string)($_POST['proof_type'] ?? ($jsonBody['proof_type'] ?? 'Certificate of Indigency')));
$urgencyRaw      = trim((string)($_POST['urgency'] ?? ($jsonBody['urgency'] ?? 'Medium')));

$urgencyMap = [
    'standard' => 'Medium',
    'low'      => 'Low',
    'medium'   => 'Medium',
    'high'     => 'High',
    'critical' => 'Critical',
];
$urgency = $urgencyMap[strtolower($urgencyRaw)] ?? 'Medium';

// Requester Personal & Contact Information
$getReqScalar = static function (string $key, string $default = '') use ($jsonBody): string {
    $val = $_POST[$key] ?? ($jsonBody[$key] ?? $default);
    return is_scalar($val) ? trim((string)$val) : $default;
};
$requesterName   = $getReqScalar('requester_name');
$contactRaw      = $getReqScalar('contact_number') ?: $getReqScalar('requester_phone');
$contactDigits   = preg_replace('/\D/', '', $contactRaw);
if (preg_match('/^63(9\d{9})$/', $contactDigits, $cm)) {
    $contactDigits = '0' . $cm[1];
}
$contactNumber   = preg_match('/^09\d{9}$/', $contactDigits)
    ? substr($contactDigits, 0, 4) . '-' . substr($contactDigits, 4, 3) . '-' . substr($contactDigits, 7, 4)
    : $contactRaw;
$barangay        = $getReqScalar('barangay');
$city            = $getReqScalar('city');
$completeAddress = $getReqScalar('complete_address') ?: $getReqScalar('requester_address');

if ($completeAddress !== '' && ($barangay === '' || $city === '')) {
    $addrParts = array_map('trim', explode(',', $completeAddress));
    if (count($addrParts) >= 2) {
        $barangay = $barangay ?: $addrParts[0];
        $city     = $city ?: implode(', ', array_slice($addrParts, 1));
    } else {
        $barangay = $barangay ?: $addrParts[0];
        $city     = $city ?: $addrParts[0];
    }
}

if ($itemTitle === '' && $category !== '') {
    $itemTitle = ucwords(str_replace('-', ' ', $category)) . ' Assistance';
}

// 3. Fallback: Retrieve missing personal info from users table if not passed
if ($requesterName === '') {
    try {
        $stmtUser = $pdo->prepare('SELECT name, email FROM users WHERE id = :uid LIMIT 1');
        $stmtUser->execute([':uid' => $userId]);
        $uRow = $stmtUser->fetch();
        if ($uRow && !empty($uRow['name'])) {
            $requesterName = (string)$uRow['name'];
        }
    } catch (PDOException $e) {}
}

// 4. Server-Side Validation: Personal & Contact Information
$errors = [];
$namePattern = "/^[\p{L}\s.'\x{2018}\x{2019}-]+$/u";
$cityPattern = "/^[\p{L}\p{N}\s.,'-]+$/u";

if ($requesterName === '' || mb_strlen($requesterName) < 2 || mb_strlen($requesterName) > 150 || !preg_match($namePattern, $requesterName)) {
    $errors[] = 'Full legal name must be 2–150 characters and contain only letters, spaces, periods, hyphens, or apostrophes.';
}

// Philippine mobile format: 09XX-XXX-XXXX (e.g., 0960-213-2833)
if ($contactNumber === '' || !preg_match('/^09\d{2}-\d{3}-\d{4}$/', $contactNumber)) {
    $errors[] = 'Active contact number must follow the format 09XX-XXX-XXXX (e.g., 0960-213-2833).';
}

if ($barangay === '' || mb_strlen($barangay) > 100) {
    $errors[] = 'Please provide your Barangay or locality (max 100 characters) for coordination.';
}

if ($city === '' || mb_strlen($city) > 100 || !preg_match($cityPattern, $city)) {
    $errors[] = 'City or Municipality must be 100 characters or fewer and contain valid location characters.';
}

if ($completeAddress === '' || mb_strlen($completeAddress) < 5) {
    $errors[] = 'Please provide your complete residential or delivery coordination address.';
} elseif (mb_strlen($completeAddress) > 1000) {
    $errors[] = 'Complete address must not exceed 1,000 characters.';
}

// 5. Server-Side Validation: Request Details
if ($itemTitle === '') {
    $itemTitle = 'Community Assistance Resource';
} elseif (mb_strlen($itemTitle) < 5 || mb_strlen($itemTitle) > 100) {
    $errors[] = 'Item or assistance needed must be between 5 and 100 characters.';
} elseif (!icd_is_meaningful_text($itemTitle, 1)) {
    $errors[] = 'Please enter a meaningful item or assistance title.';
}

$allowedCategories = [
    'food-groceries', 'school-supplies', 'clothing-shoes', 'medical-first-aid',
    'medical-hygiene', 'household-goods', 'household-essentials', 'books-educational',
    'toys-games', 'electronics-gadgets', 'electronics-devices', 'other-essentials'
];
if ($category !== '' && !in_array(strtolower($category), $allowedCategories, true)) {
    $errors[] = 'Please select a valid assistance category.';
}

$allowedUnits = ['packs', 'pcs', 'pieces', 'boxes', 'bottles', 'sets', 'kg', 'liters', 'bags', 'items', 'units', 'bundles', 'pairs'];
if (!in_array(strtolower($unit), $allowedUnits, true)) {
    $errors[] = 'Please select a valid quantity unit.';
}

$maxQty = in_array(strtolower($category), ['food-groceries', 'medical-first-aid', 'medical-hygiene'], true) ? 50 : 20;
if ($quantityRaw === '' || !ctype_digit($quantityRaw) || $quantity < 1) {
    $errors[] = 'Requested quantity must be a whole number of at least 1.';
} elseif ($quantity > $maxQty) {
    $errors[] = "Requested quantity cannot exceed {$maxQty} {$unit} for this category.";
}

if ($reason === '' || mb_strlen($reason) < 20 || mb_strlen($reason) > 500) {
    $errors[] = 'Please describe the specific situation or purpose of your request (20 to 500 characters).';
} elseif (!icd_is_meaningful_text($reason, 2)) {
    $errors[] = 'Please describe your situation in clear words (avoid keyboard-mash or repeated characters).';
}

if (!empty($errors)) {
    http_response_code(422);
    echo json_encode([
        'success' => false,
        'message' => $errors[0],
        'errors'  => $errors,
    ]);
    exit;
}

// 6. Enforce Business Rule: Pending Submission Restriction (Atomic Check)
try {
    $pdo->beginTransaction();

    // Check for existing pending donations
    $stmtCheckDon = $pdo->prepare("SELECT id, title FROM donations WHERE donor_id = :uid AND status = 'pending' FOR UPDATE");
    $stmtCheckDon->execute([':uid' => $userId]);
    $pendingDon = $stmtCheckDon->fetch();

    if ($pendingDon) {
        $pdo->rollBack();
        http_response_code(403);
        echo json_encode([
            'success' => false,
            'code'    => 'PENDING_RESTRICTION',
            'message' => 'You already have a donation submission ("' . htmlspecialchars($pendingDon['title']) . '") awaiting admin review. Please wait for the review to finish before submitting another donation or resource request.',
        ]);
        exit;
    }

    // Check for existing pending requests
    $stmtCheckReq = $pdo->prepare("
        SELECT r.id, COALESCE(d.title, 'Assistance Request') AS item_title
        FROM requests r
        LEFT JOIN donations d ON r.donation_id = d.id
        WHERE r.requester_id = :uid AND r.status = 'pending'
        FOR UPDATE
    ");
    $stmtCheckReq->execute([':uid' => $userId]);
    $pendingReq = $stmtCheckReq->fetch();

    if ($pendingReq) {
        $pdo->rollBack();
        http_response_code(403);
        echo json_encode([
            'success' => false,
            'code'    => 'PENDING_RESTRICTION',
            'message' => 'You already have an assistance request ("' . htmlspecialchars($pendingReq['item_title']) . '") awaiting admin review. Please wait for the review to finish before submitting another donation or resource request.',
        ]);
        exit;
    }

    // Duplicate request prevention (same requester & title within 10 minutes)
    $dupReq = $pdo->prepare("
        SELECT id FROM requests
        WHERE requester_id = :uid AND LOWER(item_title) = LOWER(:title)
          AND created_at >= (NOW() - INTERVAL 10 MINUTE)
        LIMIT 1
    ");
    $dupReq->execute([':uid' => $userId, ':title' => $itemTitle]);
    if ($dupReq->fetch()) {
        $pdo->rollBack();
        http_response_code(409);
        echo json_encode(['success' => false, 'message' => 'A similar assistance request was already submitted recently.']);
        exit;
    }

    // Handle optional proof file upload (size, MIME, and Apache 2.4 execution-blocking)
    $proofFilePath = null;
    $proofFile = $_FILES['proof_file'] ?? ($_FILES['proof'] ?? ($_FILES['proof_doc'] ?? null));
    if ($proofFile && is_array($proofFile) && !empty($proofFile['name'])) {
        if ($proofFile['error'] !== UPLOAD_ERR_OK) {
            $pdo->rollBack();
            http_response_code(422);
            echo json_encode(['success' => false, 'message' => 'Proof document upload failed. Please try again.']);
            exit;
        }
        if (preg_match('/\.(php|phtml|phar|exe|sh|bat|cmd|js|html?|svg)\./i', (string)$proofFile['name'])) {
            $pdo->rollBack();
            http_response_code(422);
            echo json_encode(['success' => false, 'message' => 'Invalid proof filename. Double extensions are not permitted.']);
            exit;
        }
        $maxProofBytes = 5 * 1024 * 1024;
        if ((int)($proofFile['size'] ?? 0) > $maxProofBytes) {
            $pdo->rollBack();
            http_response_code(422);
            echo json_encode(['success' => false, 'message' => 'Proof document exceeds the 5MB size limit.']);
            exit;
        }

        $finfo = finfo_open(FILEINFO_MIME_TYPE);
        $mime = $finfo ? (string)finfo_file($finfo, $proofFile['tmp_name']) : '';
        if ($finfo) {
            finfo_close($finfo);
        }

        $allowedProofMimes = [
            'application/pdf' => 'pdf',
            'image/jpeg'      => 'jpg',
            'image/png'       => 'png',
            'image/webp'      => 'webp',
        ];
        if (!isset($allowedProofMimes[$mime])) {
            $pdo->rollBack();
            http_response_code(422);
            echo json_encode(['success' => false, 'message' => 'Invalid proof file format. Allowed formats: PDF, JPG, PNG, or WEBP.']);
            exit;
        }
        if ($mime === 'application/pdf') {
            $pdfHead = @file_get_contents($proofFile['tmp_name'], false, null, 0, 5);
            if ($pdfHead !== '%PDF-') {
                $pdo->rollBack();
                http_response_code(422);
                echo json_encode(['success' => false, 'message' => 'Uploaded PDF document is invalid or corrupted.']);
                exit;
            }
        } elseif (str_starts_with($mime, 'image/') && @getimagesize($proofFile['tmp_name']) === false) {
            $pdo->rollBack();
            http_response_code(422);
            echo json_encode(['success' => false, 'message' => 'Uploaded proof image is invalid or corrupted.']);
            exit;
        }

        $uploadDir = __DIR__ . '/../uploads/proofs';
        if (!is_dir($uploadDir)) {
            @mkdir($uploadDir, 0755, true);
        }
        if (!is_file($uploadDir . '/.htaccess')) {
            @file_put_contents(
                $uploadDir . '/.htaccess',
                "Options -Indexes -ExecCGI\n<FilesMatch \"\\.(php|phtml|php5|php7|php8|phar|cgi|pl)$\">\n  Require all denied\n</FilesMatch>\n"
            );
        }
        $ext = $allowedProofMimes[$mime];
        $safeName = 'proof_' . $userId . '_' . bin2hex(random_bytes(8)) . '.' . $ext;
        if (move_uploaded_file($proofFile['tmp_name'], $uploadDir . '/' . $safeName)) {
            $proofFilePath = 'uploads/proofs/' . $safeName;
        }
    }

    // If donationId passed, verify it exists, is approved, and does NOT belong to the requester (F-04)
    $finalDonationId = null;
    if ($donationId !== null && $donationId > 0) {
        $checkDid = $pdo->prepare('SELECT id, donor_id, status FROM donations WHERE id = :id LIMIT 1');
        $checkDid->execute([':id' => $donationId]);
        $donTarget = $checkDid->fetch(PDO::FETCH_ASSOC);
        if (!$donTarget) {
            $pdo->rollBack();
            http_response_code(404);
            echo json_encode(['success' => false, 'message' => 'The referenced donation listing was not found.']);
            exit;
        }
        if ((int)$donTarget['donor_id'] === (int)$userId) {
            $pdo->rollBack();
            http_response_code(403);
            echo json_encode([
                'success' => false,
                'code'    => 'SELF_CLAIM_FORBIDDEN',
                'message' => 'You cannot submit an assistance request for your own donation listing.',
            ]);
            exit;
        }
        if (strtolower((string)$donTarget['status']) !== 'approved') {
            $pdo->rollBack();
            http_response_code(409);
            echo json_encode(['success' => false, 'message' => 'This donation listing is not currently open for requests.']);
            exit;
        }
        $finalDonationId = $donationId;
    }

    $compiledMessage = $reason;

    // 7. Insert the Assistance Request into MySQL
    $insertStmt = $pdo->prepare("
        INSERT INTO requests (
            requester_id, donation_id, item_title, message, quantity, unit, urgency,
            proof_type, proof_file_path, contact_number, barangay, city, complete_address,
            status, created_at
        ) VALUES (
            :uid, :did, :item_title, :msg, :qty, :unit, :urgency,
            :proof, :file_path, :contact, :brgy, :city, :addr,
            'pending', NOW()
        )
    ");

    $insertStmt->execute([
        ':uid'        => $userId,
        ':did'        => $finalDonationId,
        ':item_title' => $itemTitle,
        ':msg'        => $compiledMessage,
        ':qty'        => $quantity,
        ':unit'       => $unit ?: 'items',
        ':urgency'    => $urgency,
        ':proof'      => $proofType ?: 'Certificate of Indigency',
        ':file_path'  => $proofFilePath,
        ':contact'    => $contactNumber,
        ':brgy'       => $barangay,
        ':city'       => $city,
        ':addr'       => $completeAddress,
    ]);

    $newRequestId = (int)$pdo->lastInsertId();

    // 8. Generate Automated System Notification for Requester
    try {
        $stmtNotif = $pdo->prepare("
            INSERT INTO notifications (user_id, title, message, type, is_read, created_at)
            VALUES (:uid, :title, :msg, 'request', 0, NOW())
        ");
        $stmtNotif->execute([
            ':uid'   => $userId,
            ':title' => 'Assistance Request Submitted',
            ':msg'   => 'Your assistance request for "' . $itemTitle . '" (#' . $newRequestId . ') was submitted and is pending verification by community coordinators.',
        ]);
    } catch (PDOException $e) {
        // Notification failure is non-fatal to the request transaction
    }

    $pdo->commit();

    http_response_code(200);
    echo json_encode([
        'success'    => true,
        'message'    => 'Assistance request submitted successfully! Community coordinators will verify your information.',
        'request_id' => $newRequestId,
        'redirect'   => 'requests.html',
    ]);
    exit;

} catch (PDOException $e) {
    if ($pdo->inTransaction()) {    
        $pdo->rollBack();
    }
    error_log('Error submitting request: ' . $e->getMessage());

    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => 'Unable to submit your request at this time. Please try again.',
    ]);
    exit;
}
