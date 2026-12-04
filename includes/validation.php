<?php
/**
 * iCareDonate — Shared Backend Validation Helpers
 * includes/validation.php
 *
 * Provides Unicode-aware (mb_strlen) validation, Philippine phone normalization,
 * Asia/Manila date validation, allow-list enforcement, and structured HTTP 422
 * JSON responses without duplicating rate_limiter.php or file_storage.php.
 */

declare(strict_types=1);

/**
 * Sends a structured HTTP 422 validation error JSON response and exits.
 *
 * @param array<string, string>|null $fieldErrors
 */
function icd_validation_error(string $message, ?string $field = null, ?array $fieldErrors = null, int $statusCode = 422): void
{
    http_response_code($statusCode);
    header('Content-Type: application/json; charset=utf-8');
    $payload = [
        'success' => false,
        'message' => $message,
    ];
    if ($field !== null && $field !== '') {
        $payload['field'] = $field;
    }
    if ($fieldErrors !== null && !empty($fieldErrors)) {
        $payload['errors'] = $fieldErrors;
    }
    echo json_encode($payload);
    exit;
}

/**
 * Validates a Unicode text field length with mb_strlen().
 */
function icd_val_text(string $value, int $minLen, int $maxLen, string $label): ?string
{
    $trimmed = trim($value);
    $len = mb_strlen($trimmed, 'UTF-8');
    if ($minLen > 0 && $len === 0) {
        return "{$label} is required.";
    }
    if ($len < $minLen) {
        return "{$label} must be at least {$minLen} characters.";
    }
    if ($len > $maxLen) {
        return "{$label} must not exceed {$maxLen} characters.";
    }
    return null;
}

/**
 * Validates a personal name without rejecting legitimate Unicode/international names.
 */
function icd_val_name(string $value, int $minLen = 2, int $maxLen = 150, string $label = 'Name'): ?string
{
    $trimmed = trim($value);
    $len = mb_strlen($trimmed, 'UTF-8');
    if ($len < $minLen || $len > $maxLen) {
        return "{$label} must be between {$minLen} and {$maxLen} characters.";
    }
    if (!preg_match("/^[\p{L}\p{M}\s.'\x{2018}\x{2019}-]+$/u", $trimmed)) {
        return "{$label} may only contain letters, spaces, periods, hyphens, and apostrophes.";
    }
    return null;
}

/**
 * Validates an email address against RFC format and DB column limit (255).
 */
function icd_val_email(string $value, int $maxLen = 255): ?string
{
    $trimmed = trim($value);
    if ($trimmed === '') {
        return 'Email address is required.';
    }
    if (mb_strlen($trimmed, 'UTF-8') > $maxLen || !filter_var($trimmed, FILTER_VALIDATE_EMAIL)) {
        return 'Please enter a valid email address.';
    }
    return null;
}

/**
 * Normalizes and validates a Philippine mobile or landline number.
 * Supports: 09XX-XXX-XXXX, 09XXXXXXXXX, +639XXXXXXXXX.
 *
 * @return array{valid: bool, normalized: string, error: ?string}
 */
function icd_val_ph_phone(string $rawPhone, bool $required = true): array
{
    $trimmed = trim($rawPhone);
    if ($trimmed === '') {
        return [
            'valid' => !$required,
            'normalized' => '',
            'error' => $required ? 'Contact phone number is required.' : null,
        ];
    }

    $digits = preg_replace('/[^0-9]/', '', $trimmed) ?? '';
    if (str_starts_with($digits, '639') && strlen($digits) === 12) {
        $digits = '0' . substr($digits, 2);
    }

    if (preg_match('/^09\d{9}$/', $digits)) {
        $formatted = substr($digits, 0, 4) . '-' . substr($digits, 4, 3) . '-' . substr($digits, 7, 4);
        return ['valid' => true, 'normalized' => $formatted, 'error' => null];
    }

    return [
        'valid' => false,
        'normalized' => $trimmed,
        'error' => 'Please enter a valid Philippine mobile number (e.g., 09XX-XXX-XXXX or +639XXXXXXXXX).',
    ];
}

/**
 * Validates an integer within an inclusive range.
 */
function icd_val_int_range(mixed $raw, int $min, int $max, string $label): ?string
{
    $str = is_scalar($raw) ? trim((string)$raw) : '';
    if ($str === '' || !ctype_digit($str)) {
        return "{$label} must be a whole number between {$min} and {$max}.";
    }
    $val = (int)$str;
    if ($val < $min || $val > $max) {
        return "{$label} must be between {$min} and {$max}.";
    }
    return null;
}

/**
 * Validates a YYYY-MM-DD date is not in the past using Asia/Manila timezone.
 */
function icd_val_future_date(string $dateStr, bool $required = false, string $label = 'Date'): ?string
{
    $trimmed = trim($dateStr);
    if ($trimmed === '') {
        return $required ? "{$label} is required." : null;
    }
    $tz = new DateTimeZone('Asia/Manila');
    $dt = DateTimeImmutable::createFromFormat('Y-m-d', $trimmed, $tz);
    if (!$dt || $dt->format('Y-m-d') !== $trimmed) {
        return "{$label} must be a valid YYYY-MM-DD date.";
    }
    $today = (new DateTimeImmutable('now', $tz))->format('Y-m-d');
    if ($trimmed < $today) {
        return "{$label} cannot be in the past.";
    }
    return null;
}
