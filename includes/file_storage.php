<?php
/**
 * iCareDonate — TiDB Binary File Storage Helpers
 * includes/file_storage.php
 *
 * Validates uploaded images/documents (MIME, magic bytes, dimensions, size)
 * and persists/streams raw binary content in `uploaded_files` (MEDIUMBLOB).
 */

declare(strict_types=1);

/**
 * Generates a RFC 4122 UUIDv4 string.
 */
function icd_generate_uuid_v4(): string {
    $data = random_bytes(16);
    $data[6] = chr((ord($data[6]) & 0x0f) | 0x40);
    $data[8] = chr((ord($data[8]) & 0x3f) | 0x80);
    return vsprintf('%s%s-%s-%s-%s-%s%s%s', str_split(bin2hex($data), 4));
}

/**
 * Sanitizes an original filename for metadata storage only.
 */
function icd_sanitize_original_filename(string $name): string {
    $base = basename(str_replace('\\', '/', $name));
    $clean = preg_replace('/[^A-Za-z0-9._-]/', '_', $base) ?? 'file';
    return substr($clean, 0, 200);
}

/**
 * Checks raw binary magic bytes against the detected MIME type.
 */
function icd_verify_magic_bytes(string $bytes, string $mime): bool {
    if ($mime === 'image/jpeg') {
        return strlen($bytes) >= 3 && substr($bytes, 0, 3) === "\xFF\xD8\xFF";
    }
    if ($mime === 'image/png') {
        return strlen($bytes) >= 8 && substr($bytes, 0, 8) === "\x89PNG\r\n\x1A\n";
    }
    if ($mime === 'image/webp') {
        return strlen($bytes) >= 12 && substr($bytes, 0, 4) === 'RIFF' && substr($bytes, 8, 4) === 'WEBP';
    }
    if ($mime === 'application/pdf') {
        return strlen($bytes) >= 5 && substr($bytes, 0, 5) === '%PDF-';
    }
    return false;
}

/**
 * Validates an uploaded raster image (JPG/PNG/WebP, <= $maxBytes).
 *
 * @return array{ok:bool,error?:string,mime?:string,ext?:string,bytes?:string,size?:int,sha256?:string,original_name?:string}
 */
function icd_validate_uploaded_image(array $file, int $maxBytes = 5242880): array {
    $err = (int)($file['error'] ?? UPLOAD_ERR_NO_FILE);
    if ($err !== UPLOAD_ERR_OK) {
        return ['ok' => false, 'error' => 'Image upload failed (code ' . $err . ').'];
    }

    $origName = (string)($file['name'] ?? '');
    if (preg_match('/\.(php|phtml|phar|exe|sh|bat|cmd|js|html?|svg)\./i', $origName)) {
        return ['ok' => false, 'error' => 'Invalid filename. Double extensions are not permitted.'];
    }

    $size = (int)($file['size'] ?? 0);
    if ($size <= 0 || $size > $maxBytes) {
        return ['ok' => false, 'error' => 'Each image must be under 5 MB.'];
    }

    $tmp = (string)($file['tmp_name'] ?? '');
    if ($tmp === '' || !is_uploaded_file($tmp)) {
        return ['ok' => false, 'error' => 'Invalid upload source.'];
    }

    $finfo = finfo_open(FILEINFO_MIME_TYPE);
    $mime = $finfo ? (string)finfo_file($finfo, $tmp) : '';
    if ($finfo) {
        finfo_close($finfo);
    }

    $allowed = [
        'image/jpeg' => 'jpg',
        'image/png'  => 'png',
        'image/webp' => 'webp',
    ];
    if (!isset($allowed[$mime])) {
        return ['ok' => false, 'error' => 'Unsupported format. Only JPG, PNG, or WEBP images are allowed.'];
    }

    $imgInfo = @getimagesize($tmp);
    if ($imgInfo === false || empty($imgInfo[0]) || empty($imgInfo[1]) || $imgInfo[0] > 8000 || $imgInfo[1] > 8000) {
        return ['ok' => false, 'error' => 'Image is invalid, corrupted, or exceeds 8000x8000px.'];
    }

    $bytes = @file_get_contents($tmp);
    if (!is_string($bytes) || strlen($bytes) !== $size || !icd_verify_magic_bytes($bytes, $mime)) {
        return ['ok' => false, 'error' => 'Image contents failed signature verification.'];
    }

    return [
        'ok'            => true,
        'mime'          => $mime,
        'ext'           => $allowed[$mime],
        'bytes'         => $bytes,
        'size'          => $size,
        'sha256'        => hash('sha256', $bytes),
        'original_name' => icd_sanitize_original_filename($origName),
    ];
}

/**
 * Validates an uploaded beneficiary proof file (PDF/JPG/PNG/WebP, <= $maxBytes).
 *
 * @return array{ok:bool,error?:string,mime?:string,ext?:string,bytes?:string,size?:int,sha256?:string,original_name?:string}
 */
function icd_validate_uploaded_proof(array $file, int $maxBytes = 5242880): array {
    $err = (int)($file['error'] ?? UPLOAD_ERR_NO_FILE);
    if ($err !== UPLOAD_ERR_OK) {
        return ['ok' => false, 'error' => 'Proof document upload failed. Please try again.'];
    }

    $origName = (string)($file['name'] ?? '');
    if (preg_match('/\.(php|phtml|phar|exe|sh|bat|cmd|js|html?|svg)\./i', $origName)) {
        return ['ok' => false, 'error' => 'Invalid proof filename. Double extensions are not permitted.'];
    }

    $size = (int)($file['size'] ?? 0);
    if ($size <= 0 || $size > $maxBytes) {
        return ['ok' => false, 'error' => 'Proof document exceeds the 5MB size limit.'];
    }

    $tmp = (string)($file['tmp_name'] ?? '');
    if ($tmp === '' || !is_uploaded_file($tmp)) {
        return ['ok' => false, 'error' => 'Invalid proof upload source.'];
    }

    $finfo = finfo_open(FILEINFO_MIME_TYPE);
    $mime = $finfo ? (string)finfo_file($finfo, $tmp) : '';
    if ($finfo) {
        finfo_close($finfo);
    }

    $allowed = [
        'application/pdf' => 'pdf',
        'image/jpeg'      => 'jpg',
        'image/png'       => 'png',
        'image/webp'      => 'webp',
    ];
    if (!isset($allowed[$mime])) {
        return ['ok' => false, 'error' => 'Invalid proof file format. Allowed formats: PDF, JPG, PNG, or WEBP.'];
    }

    if (str_starts_with($mime, 'image/')) {
        $imgInfo = @getimagesize($tmp);
        if ($imgInfo === false || empty($imgInfo[0]) || empty($imgInfo[1]) || $imgInfo[0] > 8000 || $imgInfo[1] > 8000) {
            return ['ok' => false, 'error' => 'Uploaded proof image is invalid or corrupted.'];
        }
    }

    $bytes = @file_get_contents($tmp);
    if (!is_string($bytes) || strlen($bytes) !== $size || !icd_verify_magic_bytes($bytes, $mime)) {
        return ['ok' => false, 'error' => 'Uploaded proof document is invalid or corrupted.'];
    }

    return [
        'ok'            => true,
        'mime'          => $mime,
        'ext'           => $allowed[$mime],
        'bytes'         => $bytes,
        'size'          => $size,
        'sha256'        => hash('sha256', $bytes),
        'original_name' => icd_sanitize_original_filename($origName),
    ];
}

/**
 * Inserts one validated file into `uploaded_files` and returns the new file ID.
 */
function icd_store_uploaded_file(
    PDO $pdo,
    int $ownerUserId,
    string $purpose,
    string $entityType,
    int $entityId,
    array $validated
): int {
    $uuid = icd_generate_uuid_v4();
    $stmt = $pdo->prepare("
        INSERT INTO uploaded_files (
            file_uuid, owner_user_id, purpose, entity_type, entity_id,
            mime_type, file_size_bytes, sha256_hex, original_name, file_data, created_at
        ) VALUES (
            :uuid, :owner, :purpose, :etype, :eid,
            :mime, :sz, :sha, :oname, :fdata, NOW()
        )
    ");
    $stmt->bindValue(':uuid', $uuid, PDO::PARAM_STR);
    $stmt->bindValue(':owner', $ownerUserId, PDO::PARAM_INT);
    $stmt->bindValue(':purpose', $purpose, PDO::PARAM_STR);
    $stmt->bindValue(':etype', $entityType, PDO::PARAM_STR);
    $stmt->bindValue(':eid', $entityId, PDO::PARAM_INT);
    $stmt->bindValue(':mime', (string)$validated['mime'], PDO::PARAM_STR);
    $stmt->bindValue(':sz', (int)$validated['size'], PDO::PARAM_INT);
    $stmt->bindValue(':sha', (string)$validated['sha256'], PDO::PARAM_STR);
    $stmt->bindValue(':oname', (string)($validated['original_name'] ?? ''), PDO::PARAM_STR);
    $stmt->bindValue(':fdata', (string)$validated['bytes'], PDO::PARAM_LOB);
    $stmt->execute();

    return (int)$pdo->lastInsertId();
}

/**
 * Streams a binary file response with ETag / Cache-Control / nosniff headers and exits.
 */
function icd_stream_binary_response(
    string $bytes,
    string $mimeType,
    string $sha256,
    string $downloadName,
    bool $isPublic,
    bool $asAttachment = false
): void {
    header('X-Content-Type-Options: nosniff');
    if ($isPublic) {
        $etag = '"' . $sha256 . '"';
        $ifNoneMatch = trim((string)($_SERVER['HTTP_IF_NONE_MATCH'] ?? ''));
        header('ETag: ' . $etag);
        header('Cache-Control: public, max-age=86400');
        if ($ifNoneMatch !== '' && ($ifNoneMatch === $etag || $ifNoneMatch === 'W/' . $etag)) {
            http_response_code(304);
            exit;
        }
    } else {
        header('Cache-Control: private, no-store, no-cache, must-revalidate');
        header('Pragma: no-cache');
    }

    $disp = $asAttachment ? 'attachment' : 'inline';
    $safeName = preg_replace('/[^A-Za-z0-9._-]/', '_', $downloadName) ?? 'file';
    header('Content-Type: ' . $mimeType);
    header('Content-Length: ' . strlen($bytes));
    header('Content-Disposition: ' . $disp . '; filename="' . $safeName . '"');

    echo $bytes;
    exit;
}

/**
 * Retrieves the latest file row from `uploaded_files` for a given purpose + entity.
 * Set $includeBlob = false for lightweight metadata/existence checks.
 */
function icd_get_latest_uploaded_file(
    PDO $pdo,
    string $purpose,
    string $entityType,
    int $entityId,
    bool $includeBlob = false
): ?array {
    if ($entityId <= 0) {
        return null;
    }
    $cols = $includeBlob
        ? 'id, file_uuid, owner_user_id, mime_type, file_size_bytes, sha256_hex, original_name, file_data, created_at'
        : 'id, file_uuid, owner_user_id, mime_type, file_size_bytes, sha256_hex, original_name, created_at';
    $stmt = $pdo->prepare("
        SELECT {$cols}
        FROM uploaded_files
        WHERE purpose = :purpose
          AND entity_type = :etype
          AND entity_id = :eid
        ORDER BY id DESC
        LIMIT 1
    ");
    $stmt->execute([
        ':purpose' => $purpose,
        ':etype'   => $entityType,
        ':eid'     => $entityId,
    ]);
    $row = $stmt->fetch(PDO::FETCH_ASSOC);
    return $row ?: null;
}
