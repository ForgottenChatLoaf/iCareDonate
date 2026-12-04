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
require_once __DIR__ . '/../includes/locations_psgc.php';
require_once __DIR__ . '/../includes/file_storage.php';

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

icd_abort_if_rate_limited('submit_request', 10, 900, $userId);

// Verify account is active AND requester participation is admin-approved
$stCheck = $pdo->prepare("SELECT status, phone, city, barangay, COALESCE(requester_status, 'not_requested') AS requester_status FROM users WHERE id = :uid LIMIT 1");
$stCheck->execute([':uid' => $userId]);
$uCheckRow = $stCheck->fetch();
$uStatus = strtolower((string)($uCheckRow['status'] ?? 'active'));
if ($uStatus === 'suspended' || $uStatus === 'banned') {
    http_response_code(403);
    echo json_encode(['success' => false, 'message' => 'Your account is currently ' . $uStatus . ' and cannot submit requests.']);
    exit;
}
$reqStatus = strtolower((string)($uCheckRow['requester_status'] ?? 'not_requested'));
if ($reqStatus === 'pending_review') {
    http_response_code(403);
    echo json_encode([
        'success' => false,
        'code'    => 'REQUESTER_PENDING_REVIEW',
        'message' => 'Your requester participation request is currently pending administrator review.',
    ]);
    exit;
}
if ($reqStatus === 'rejected') {
    http_response_code(403);
    echo json_encode([
        'success' => false,
        'code'    => 'REQUESTER_REJECTED',
        'message' => 'Your requester participation request was not approved. Please update your details in Profile & Settings and resubmit.',
    ]);
    exit;
}
if ($reqStatus !== 'approved' || !$uCheckRow || empty(trim((string)$uCheckRow['phone'])) || empty(trim((string)$uCheckRow['city'])) || empty(trim((string)$uCheckRow['barangay']))) {
    http_response_code(403);
    echo json_encode([
        'success' => false,
        'code'    => 'REQUESTER_DISABLED',
        'message' => 'Please submit Assistance Requests participation in your Profile & Settings and wait for administrator approval before submitting a request.',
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
$fieldErrors = [];
$addFieldError = static function (string $field, string $msg) use (&$errors, &$fieldErrors): void {
    $errors[] = $msg;
    if (!isset($fieldErrors[$field])) {
        $fieldErrors[$field] = $msg;
    }
};
$namePattern = "/^[\p{L}\s.'\x{2018}\x{2019}-]+$/u";
$cityPattern = "/^[\p{L}\p{N}\s.,'-]+$/u";

if ($requesterName === '' || mb_strlen($requesterName) < 2 || mb_strlen($requesterName) > 150 || !preg_match($namePattern, $requesterName)) {
    $addFieldError('requester_name', 'Full legal name must be 2 to 150 characters and contain only letters, spaces, periods, hyphens, or apostrophes.');
}

// Philippine mobile format: 09XX-XXX-XXXX (e.g., 0960-213-2833)
if ($contactNumber === '' || !preg_match('/^09\d{2}-\d{3}-\d{4}$/', $contactNumber)) {
    $addFieldError('contact_number', 'Active contact number must follow the format 09XX-XXX-XXXX (e.g., 0960-213-2833).');
}

$locCheck = icd_psgc_validate_location($city, $barangay, '', true);
if (!$locCheck['valid']) {
    $addFieldError($locCheck['field'] ?? 'city', $locCheck['error'] ?? 'Please specify a valid Philippine city/municipality and barangay.');
} else {
    $city     = $locCheck['city'];
    $barangay = $locCheck['barangay'];
}

if ($completeAddress === '' || mb_strlen($completeAddress) < 5) {
    $addFieldError('complete_address', 'Please provide your complete residential or delivery coordination address.');
} elseif (mb_strlen($completeAddress) > 1000) {
    $addFieldError('complete_address', 'Complete address must not exceed 1,000 characters.');
}

// 5. Server-Side Validation: Request Details
$isLinkedDonation = ($donationId !== null && $donationId > 0);
if ($itemTitle === '') {
    $itemTitle = 'Community Assistance Resource';
} elseif ($isLinkedDonation) {
    if (mb_strlen($itemTitle) < 3 || mb_strlen($itemTitle) > 150) {
        $addFieldError('item_title', 'Referenced donation title must be between 3 and 150 characters.');
    }
} elseif (mb_strlen($itemTitle) < 5 || mb_strlen($itemTitle) > 100) {
    $addFieldError('item_title', 'Item or assistance needed must be between 5 and 100 characters.');
} elseif (!icd_is_meaningful_text($itemTitle, 1)) {
    $addFieldError('item_title', 'Please enter a meaningful item or assistance title.');
}

$allowedCategories = [
    'food-groceries', 'school-supplies', 'clothing-shoes', 'medical-first-aid',
    'medical-hygiene', 'household-goods', 'household-essentials', 'books-educational',
    'toys-games', 'electronics-gadgets', 'electronics-devices', 'other-essentials'
];
if ($category !== '' && !in_array(strtolower($category), $allowedCategories, true)) {
    $addFieldError('category', 'Please select a valid assistance category.');
}

$allowedUnits = ['packs', 'pcs', 'pieces', 'boxes', 'bottles', 'sets', 'kg', 'liters', 'bags', 'items', 'units', 'bundles', 'pairs'];
if (!in_array(strtolower($unit), $allowedUnits, true)) {
    $addFieldError('unit', 'Please select a valid quantity unit.');
}

$maxQty = in_array(strtolower($category), ['food-groceries', 'medical-first-aid', 'medical-hygiene'], true) ? 50 : 20;
if ($quantityRaw === '' || !ctype_digit($quantityRaw) || $quantity < 1) {
    $addFieldError('quantity', 'Requested quantity must be a whole number of at least 1.');
} elseif ($quantity > $maxQty) {
    $addFieldError('quantity', "Requested quantity cannot exceed {$maxQty} {$unit} for this category.");
}

if ($reason === '' || mb_strlen($reason) < 20 || mb_strlen($reason) > 500) {
    $addFieldError('reason', 'Please describe the specific situation or purpose of your request (20 to 500 characters).');
} elseif (!icd_is_meaningful_text($reason, 2)) {
    $addFieldError('reason', 'Please describe your situation in clear words (avoid keyboard-mash or repeated characters).');
}

if (!empty($errors)) {
    $firstField = array_key_first($fieldErrors);
    http_response_code(422);
    echo json_encode([
        'success'      => false,
        'field'        => $firstField,
        'field_errors' => $fieldErrors,
        'message'      => $errors[0],
        'errors'       => $errors,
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

    // Require and validate proof IMAGE BEFORE inserting request (stored in TiDB uploaded_files)
    // PDF documents cannot substitute for the required image; PDF may be attached separately as supporting_pdf.
    $validatedProof = null;
    $validatedPdf   = null;
    $proofFilePath  = null;
    $proofFile = $_FILES['proof_file'] ?? ($_FILES['proof'] ?? ($_FILES['proof_doc'] ?? null));
    if (!$proofFile || !is_array($proofFile) || empty($proofFile['name'])) {
        $pdo->rollBack();
        http_response_code(422);
        echo json_encode([
            'success' => false,
            'field'   => 'proof_file',
            'message' => 'Please upload a supporting proof image (JPG, PNG, or WEBP up to 5MB).',
        ]);
        exit;
    }
    $vProof = icd_validate_uploaded_image($proofFile, 5 * 1024 * 1024);
    if (empty($vProof['ok'])) {
        $pdo->rollBack();
        http_response_code(422);
        echo json_encode(['success' => false, 'field' => 'proof_file', 'message' => $vProof['error'] ?? 'Invalid proof image. Only JPG, PNG, or WEBP up to 5MB are allowed.']);
        exit;
    }
    $validatedProof = $vProof;

    $supPdf = $_FILES['supporting_pdf'] ?? null;
    if ($supPdf && is_array($supPdf) && ($supPdf['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE) {
        $vPdf = icd_validate_uploaded_proof($supPdf, 5 * 1024 * 1024);
        if (empty($vPdf['ok']) || ($vPdf['mime'] ?? '') !== 'application/pdf') {
            $pdo->rollBack();
            http_response_code(422);
            echo json_encode([
                'success' => false,
                'field'   => 'supporting_pdf',
                'message' => 'Additional supporting attachment must be a valid PDF document under 5MB.',
            ]);
            exit;
        }
        $validatedPdf = $vPdf;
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

    if ($validatedProof !== null) {
        $proofFileId = icd_store_uploaded_file($pdo, $userId, 'request_proof', 'request', $newRequestId, $validatedProof);
        $proofEndpoint = 'actions/request_proof.php?request_id=' . $newRequestId;
        $pdo->prepare("UPDATE requests SET proof_file_id = :pfid, proof_file_path = :pfp WHERE id = :rid")
            ->execute([':pfid' => $proofFileId, ':pfp' => $proofEndpoint, ':rid' => $newRequestId]);
    }
    if ($validatedPdf !== null) {
        icd_store_uploaded_file($pdo, $userId, 'request_supporting_pdf', 'request', $newRequestId, $validatedPdf);
    }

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
    icd_record_rate_limit_attempt('submit_request', 900, $userId);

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
