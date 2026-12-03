<?php
/**
 * iCareDonate — Donation Submission Handler (POST only)
 * actions/submit_donation.php
 *
 * Validates donation listing fields, enforces the pending submission restriction,
 * and persists to MySQL donations table with transaction safety and notification generation.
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

// 1. Authenticate Donor
$userId = getAuthenticatedUserId();
if ($userId === null) {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Please log in to submit a donation listing.']);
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

// Anti-abuse & security gates: CSRF, Honeypot, Rate Limit, Account Status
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

icd_enforce_rate_limit('submit_donation', 10, 900, $userId);

// Verify account is active
$stCheck = $pdo->prepare('SELECT status FROM users WHERE id = :uid LIMIT 1');
$stCheck->execute([':uid' => $userId]);
$uStatus = strtolower((string)($stCheck->fetchColumn() ?: 'active'));
if ($uStatus === 'suspended' || $uStatus === 'banned') {
    http_response_code(403);
    echo json_encode(['success' => false, 'message' => 'Your account is currently ' . $uStatus . ' and cannot submit donations.']);
    exit;
}

$getScalar = static function (string $key, string $default = '') use ($jsonBody): string {
    $val = $_POST[$key] ?? ($jsonBody[$key] ?? $default);
    return is_scalar($val) ? trim((string)$val) : $default;
};

$title          = $getScalar('title') ?: $getScalar('item_title');
$category       = $getScalar('category', 'other-essentials');
$description    = $getScalar('description');
$quantityRaw    = $getScalar('quantity_total') !== '' ? $getScalar('quantity_total') : ($getScalar('quantity') !== '' ? $getScalar('quantity') : '1');
$quantity       = ctype_digit($quantityRaw) ? (int)$quantityRaw : 0;
$unit           = strtolower($getScalar('unit'));
$donorName      = $getScalar('donor_name');
$donorPhoneRaw  = $getScalar('donor_phone');
$donorPhoneDigits = preg_replace('/\D/', '', $donorPhoneRaw);
$donorPhone     = preg_match('/^09\d{9}$/', $donorPhoneDigits)
    ? substr($donorPhoneDigits, 0, 4) . '-' . substr($donorPhoneDigits, 4, 3) . '-' . substr($donorPhoneDigits, 7, 4)
    : $donorPhoneRaw;

$conditionType  = trim((string)($_POST['condition_type'] ?? ($_POST['condition'] ?? ($jsonBody['condition_type'] ?? ($jsonBody['condition'] ?? 'Good')))));
$pickupMethod   = trim((string)($_POST['pickup_method'] ?? ($jsonBody['pickup_method'] ?? 'pickup')));
$pickupCity     = trim((string)($_POST['pickup_city'] ?? ($jsonBody['pickup_city'] ?? '')));
$pickupBarangay = trim((string)($_POST['pickup_barangay'] ?? ($jsonBody['pickup_barangay'] ?? '')));
$pickupLocation = trim((string)($_POST['pickup_location'] ?? ($jsonBody['pickup_location'] ?? '')));

if ($pickupLocation !== '' && ($pickupCity === '' || $pickupBarangay === '')) {
    $locParts = array_map('trim', explode(',', $pickupLocation));
    if (count($locParts) >= 2) {
        $pickupBarangay = $pickupBarangay ?: $locParts[0];
        $pickupCity     = $pickupCity ?: implode(', ', array_slice($locParts, 1));
    } else {
        $pickupBarangay = $pickupBarangay ?: $locParts[0];
        $pickupCity     = $pickupCity ?: $locParts[0];
    }
}

// Validation
$errors = [];
if ($title === '' || mb_strlen($title) < 3) {
    $errors[] = 'Please provide a clear item title for your donation (at least 3 characters).';
} elseif (mb_strlen($title) > 150) {
    $errors[] = 'Item title must not exceed 150 characters.';
} elseif (!icd_is_meaningful_text($title, 1)) {
    $errors[] = 'Please enter a meaningful donation title (avoid symbol-only, digit-only, or random characters).';
}

if (mb_strlen($description) < 10) {
    $errors[] = 'Please provide a meaningful item description (at least 10 characters).';
} elseif (mb_strlen($description) > 2000) {
    $errors[] = 'Description must not exceed 2,000 characters.';
} elseif (!icd_is_meaningful_text($description, 2)) {
    $errors[] = 'Please describe the donated item clearly in words (avoid keyboard-mash or repeated characters).';
}

$expirationDate = trim((string)($_POST['expiration_date'] ?? ($jsonBody['expiration_date'] ?? '')));
$requiresExpiry = in_array(strtolower($category), ['food-groceries', 'medical-first-aid', 'medical-hygiene', '1', '4'], true);
$todayPh = (new DateTimeImmutable('now', new DateTimeZone('Asia/Manila')))->format('Y-m-d');
if ($requiresExpiry && $expirationDate === '') {
    $errors[] = 'Expiration date is required for Food and Medical donations.';
} elseif ($expirationDate !== '') {
    $dtExp = DateTimeImmutable::createFromFormat('Y-m-d', $expirationDate);
    if (!$dtExp || $dtExp->format('Y-m-d') !== $expirationDate) {
        $errors[] = 'Expiration date must use a valid YYYY-MM-DD date.';
    } elseif ($expirationDate < $todayPh) {
        $errors[] = 'Expiration date cannot be in the past.';
    }
}

if ($quantityRaw === '' || !ctype_digit($quantityRaw) || $quantity < 1 || $quantity > 10000) {
    $errors[] = 'Quantity must be a whole number between 1 and 10,000.';
}

$allowedUnits = ['pcs', 'packs', 'sets', 'kg'];
if ($unit === '' || !in_array($unit, $allowedUnits, true)) {
    $errors[] = 'Unit must be one of the following: pcs, packs, sets, or kg.';
}

if ($donorName === '' || mb_strlen($donorName) < 2 || mb_strlen($donorName) > 150 || !preg_match("/^[\p{L}\s.'\x{2018}\x{2019}-]+$/u", $donorName)) {
    $errors[] = 'Donor contact name must be 2–150 characters and contain only letters, spaces, periods, hyphens, or apostrophes.';
}

if ($donorPhone === '' || !preg_match('/^09\d{2}-\d{3}-\d{4}$/', $donorPhone)) {
    $errors[] = 'Contact phone number is required and must follow the format 09XX-XXX-XXXX (e.g., 0960-213-2833).';
}


$condNormalized = strtolower(str_replace([' ', '-'], '_', $conditionType));
$acceptedCondMap = [
    'new'         => 'new',
    'brand_new'   => 'new',
    'like_new'    => 'like_new',
    'gently_used' => 'like_new',
    'good'        => 'good',
    'refurbished' => 'good',
    'fair'        => 'fair',
    'poor'        => 'poor',
];
if (!isset($acceptedCondMap[$condNormalized])) {
    $errors[] = 'Please select a valid item condition (Brand New, Like New, Good, or Fair).';
}

if ($pickupCity === '' || mb_strlen($pickupCity) > 100) {
    $errors[] = 'Please specify a valid city/municipality for handover coordination.';
}

if ($pickupBarangay === '' || mb_strlen($pickupBarangay) > 100) {
    $errors[] = 'Please specify a valid barangay for handover coordination.';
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

// 3. Handle Optional Multi-Photo Upload (E-01: up to 4 photos, backward-compatible with single item_photo)
$uploadedPaths = [];
$photoQueue = [];

if (!empty($_FILES['item_photos']) && is_array($_FILES['item_photos'])) {
    $f = $_FILES['item_photos'];
    if (is_array($f['name'])) {
        $cnt = count($f['name']);
        for ($i = 0; $i < $cnt; $i++) {
            if (!empty($f['name'][$i]) || (int)($f['error'][$i] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE) {
                $photoQueue[] = [
                    'name'     => $f['name'][$i] ?? '',
                    'tmp_name' => $f['tmp_name'][$i] ?? '',
                    'error'    => $f['error'][$i] ?? UPLOAD_ERR_NO_FILE,
                    'size'     => $f['size'][$i] ?? 0,
                ];
            }
        }
    } elseif (!empty($f['name'])) {
        $photoQueue[] = $f;
    }
}
$singleFallback = $_FILES['item_photo'] ?? ($_FILES['image'] ?? null);
if ($singleFallback && is_array($singleFallback) && !empty($singleFallback['name'])) {
    $photoQueue[] = $singleFallback;
}

if (count($photoQueue) > 4) {
    http_response_code(422);
    echo json_encode(['success' => false, 'message' => 'You may upload a maximum of 4 photographs per donation.']);
    exit;
}

if (!empty($photoQueue)) {
    $uploadDir = __DIR__ . '/../uploads/donations';
    if (!is_dir($uploadDir)) {
        @mkdir($uploadDir, 0755, true);
    }
    if (!is_file($uploadDir . '/.htaccess')) {
        @file_put_contents($uploadDir . '/.htaccess', "Options -ExecCGI\nphp_flag engine off\n<FilesMatch \"\\.(php|phtml|php5|php7|php8|phar)$\">\n  Require all denied\n</FilesMatch>\n");
    }

    $maxBytes = 5 * 1024 * 1024;
    $allowedMimes = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];
    $finfo = finfo_open(FILEINFO_MIME_TYPE);

    foreach ($photoQueue as $pIdx => $pf) {
        if ((int)($pf['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
            if ($finfo) finfo_close($finfo);
            http_response_code(422);
            echo json_encode(['success' => false, 'message' => 'Photo #' . ($pIdx + 1) . ' failed to upload. Please try again.']);
            exit;
        }
        if ((int)($pf['size'] ?? 0) <= 0 || (int)($pf['size'] ?? 0) > $maxBytes) {
            if ($finfo) finfo_close($finfo);
            http_response_code(422);
            echo json_encode(['success' => false, 'message' => 'Photo #' . ($pIdx + 1) . ' exceeds the 5 MB size limit.']);
            exit;
        }
        if (preg_match('/\.(php|phtml|phar|exe|sh|bat|cmd|js|html?|svg)\./i', (string)($pf['name'] ?? ''))) {
            if ($finfo) finfo_close($finfo);
            http_response_code(422);
            echo json_encode(['success' => false, 'message' => 'Invalid filename on photo #' . ($pIdx + 1) . '. Double extensions are not permitted.']);
            exit;
        }
        $mime = $finfo ? (string)finfo_file($finfo, (string)$pf['tmp_name']) : '';
        if (!isset($allowedMimes[$mime])) {
            if ($finfo) finfo_close($finfo);
            http_response_code(422);
            echo json_encode(['success' => false, 'message' => 'Invalid file format on photo #' . ($pIdx + 1) . '. Please upload JPG, PNG, or WEBP.']);
            exit;
        }
        $imgInfo = @getimagesize((string)$pf['tmp_name']);
        if ($imgInfo === false || empty($imgInfo[0]) || empty($imgInfo[1]) || $imgInfo[0] > 8000 || $imgInfo[1] > 8000) {
            if ($finfo) finfo_close($finfo);
            http_response_code(422);
            echo json_encode(['success' => false, 'message' => 'Photo #' . ($pIdx + 1) . ' is invalid, corrupted, or exceeds 8000x8000px.']);
            exit;
        }
        $safeFileName = 'don_' . $userId . '_' . bin2hex(random_bytes(8)) . '.' . $allowedMimes[$mime];
        $targetPath = $uploadDir . '/' . $safeFileName;
        if (move_uploaded_file((string)$pf['tmp_name'], $targetPath)) {
            $uploadedPaths[] = 'uploads/donations/' . $safeFileName;
        }
    }
    if ($finfo) finfo_close($finfo);
}

$imageUrl = $uploadedPaths[0] ?? null;

// 4. Enforce Business Rule: Pending Submission Restriction (Atomic Check)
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

    $condition = $acceptedCondMap[$condNormalized] ?? 'good';

    // Normalize handover_method enum ('pickup','meetup','delivery')
    $methodLower = strtolower($pickupMethod);
    $validMethods = ['pickup', 'meetup', 'delivery'];
    $handoverMethod = in_array($methodLower, $validMethods, true) ? $methodLower : 'pickup';

    $location = trim($pickupBarangay . ', ' . $pickupCity);

    // Resolve category_id if exists
    $categoryId = null;
    try {
        $catStmt = $pdo->prepare('SELECT id FROM categories WHERE slug = :cat OR name = :cat LIMIT 1');
        $catStmt->execute([':cat' => $category]);
        $catRow = $catStmt->fetch();
        if ($catRow) {
            $categoryId = (int)$catRow['id'];
        }
    } catch (PDOException $e) {}

    // 5. Insert the Donation Record
    $insertStmt = $pdo->prepare("
        INSERT INTO donations (
            donor_id, category_id, title, category, description, image_url, quantity, unit,
            `condition`, location, barangay, city, handover_method, status, created_at
        ) VALUES (
            :uid, :cat_id, :title, :cat, :desc, :img, :qty, :unit,
            :cond, :loc, :brgy, :city, :method, 'pending', NOW()
        )
    ");
    $insertStmt->execute([
        ':uid'     => $userId,
        ':cat_id'  => $categoryId,
        ':title'   => $title,
        ':cat'     => $category,
        ':desc'    => $description,
        ':img'     => $imageUrl,
        ':qty'     => $quantity,
        ':unit'    => $unit ?: 'pcs',
        ':cond'    => $condition,
        ':loc'     => $location,
        ':brgy'    => $pickupBarangay,
        ':city'    => $pickupCity,
        ':method'  => $handoverMethod,
    ]);

    $newDonationId = (int)$pdo->lastInsertId();

    // Persist uploaded gallery images to donation_images (E-01)
    if (!empty($uploadedPaths)) {
        try {
            $insImg = $pdo->prepare("
                INSERT INTO donation_images (donation_id, file_path, is_primary, sort_order)
                VALUES (:did, :fp, :prim, :so)
            ");
            foreach ($uploadedPaths as $idx => $fp) {
                $insImg->execute([
                    ':did'  => $newDonationId,
                    ':fp'   => $fp,
                    ':prim' => ($idx === 0) ? 1 : 0,
                    ':so'   => $idx,
                ]);
            }
        } catch (PDOException $e) {
            error_log('donation_images insert error: ' . $e->getMessage());
        }
    }

    // 5. Generate Automated System Notification for Donor
    try {
        $stmtNotif = $pdo->prepare("
            INSERT INTO notifications (user_id, title, message, type, is_read, created_at)
            VALUES (:uid, :title, :msg, 'donation', 0, NOW())
        ");
        $stmtNotif->execute([
            ':uid'   => $userId,
            ':title' => 'Donation Listing Submitted',
            ':msg'   => 'Your donation listing for "' . $title . '" (#' . $newDonationId . ') was submitted and is pending verification by community coordinators.',
        ]);
    } catch (PDOException $e) {}

    $pdo->commit();

    http_response_code(200);
    echo json_encode([
        'success'     => true,
        'message'     => 'Donation listing submitted successfully! Community moderators will review and publish your listing.',
        'donation_id' => $newDonationId,
        'image_url'   => $imageUrl,
        'images'      => $uploadedPaths,
        'redirect'    => 'donations.html',
    ]);
    exit;

} catch (PDOException $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    error_log('Error submitting donation: ' . $e->getMessage());

    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => 'Unable to submit your donation at this time. Please try again.',
    ]);
    exit;
}
