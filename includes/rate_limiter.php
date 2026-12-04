<?php
/**
 * iCareDonate — Lightweight Sliding-Window Rate Limiter
 * includes/rate_limiter.php
 *
 * Campus-friendly rate limiting combining IP address and authenticated user ID.
 * Prevents automated spam and rapid-fire prank submissions without blocking
 * normal users on shared networks.
 */

declare(strict_types=1);

function _icd_rate_limit_file(string $actionKey, ?int $userId = null): string {
    $ip = $_SERVER['REMOTE_ADDR'] ?? '127.0.0.1';
    $identity = $userId !== null ? "u{$userId}_{$ip}" : "ip_{$ip}";
    $bucketKey = hash('sha256', $actionKey . '|' . $identity);

    $dir = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'icd_ratelimit';
    if (!is_dir($dir)) {
        @mkdir($dir, 0700, true);
    }

    return $dir . DIRECTORY_SEPARATOR . $bucketKey . '.json';
}

function _icd_read_rate_limit_attempts(string $file, int $windowSeconds): array {
    $cutoff = time() - $windowSeconds;
    if (!is_file($file)) {
        return [];
    }
    $raw = @file_get_contents($file);
    $decoded = $raw ? json_decode($raw, true) : null;
    if (!is_array($decoded)) {
        return [];
    }
    return array_values(array_filter($decoded, static fn($ts): bool => is_int($ts) && $ts > $cutoff));
}

/**
 * Checks whether a rate-limit bucket is currently exceeded without recording a new attempt.
 * Returns null if allowed, or retry-after seconds if throttled.
 */
function icd_check_rate_limit(string $actionKey, int $maxAttempts = 10, int $windowSeconds = 900, ?int $userId = null): ?int {
    if (PHP_SAPI === 'cli' && getenv('ICD_TEST_RATE_LIMIT') !== '1') {
        return null;
    }

    $file = _icd_rate_limit_file($actionKey, $userId);
    $attempts = _icd_read_rate_limit_attempts($file, $windowSeconds);
    if (count($attempts) >= $maxAttempts) {
        $oldest = (int)min($attempts);
        return max(1, ($oldest + $windowSeconds) - time());
    }
    return null;
}

/**
 * Records a single attempt in a rate-limit bucket.
 */
function icd_record_rate_limit_attempt(string $actionKey, int $windowSeconds = 900, ?int $userId = null): void {
    if (PHP_SAPI === 'cli' && getenv('ICD_TEST_RATE_LIMIT') !== '1') {
        return;
    }

    $file = _icd_rate_limit_file($actionKey, $userId);
    $attempts = _icd_read_rate_limit_attempts($file, $windowSeconds);
    $attempts[] = time();
    @file_put_contents($file, json_encode($attempts), LOCK_EX);
}

/**
 * Clears a rate-limit bucket (e.g., after successful authentication).
 */
function icd_clear_rate_limit(string $actionKey, ?int $userId = null): void {
    $file = _icd_rate_limit_file($actionKey, $userId);
    if (is_file($file)) {
        @unlink($file);
    }
}

/**
 * Checks whether a rate-limit bucket is exceeded without recording a new attempt.
 * Sends HTTP 429 JSON response and exits if throttled.
 */
function icd_abort_if_rate_limited(string $actionKey, int $maxAttempts = 10, int $windowSeconds = 900, ?int $userId = null): void {
    if (PHP_SAPI === 'cli' && getenv('ICD_TEST_RATE_LIMIT') !== '1') {
        return;
    }

    $retryAfter = icd_check_rate_limit($actionKey, $maxAttempts, $windowSeconds, $userId);
    if ($retryAfter !== null) {
        header('Retry-After: ' . $retryAfter);
        http_response_code(429);
        echo json_encode([
            'success' => false,
            'code'    => 'RATE_LIMITED',
            'message' => 'Too many submissions in a short period. Please wait a few minutes before trying again.',
        ]);
        exit;
    }
}

/**
 * Checks and records an attempt against a rate-limit bucket.
 * Sends HTTP 429 JSON response and exits if the limit is exceeded.
 */
function icd_enforce_rate_limit(string $actionKey, int $maxAttempts = 10, int $windowSeconds = 900, ?int $userId = null): void {
    // Allow isolated CLI unit tests to bypass unless explicitly testing rate limits
    if (PHP_SAPI === 'cli' && getenv('ICD_TEST_RATE_LIMIT') !== '1') {
        return;
    }

    icd_abort_if_rate_limited($actionKey, $maxAttempts, $windowSeconds, $userId);
    icd_record_rate_limit_attempt($actionKey, $windowSeconds, $userId);
}

/**
 * Checks honeypot field and spam/repeated-character patterns.
 */
function icd_is_honeypot_triggered(array $payload): bool {
    $hp = trim((string)($payload['website_url'] ?? ($payload['hp_field'] ?? '')));
    return $hp !== '';
}

function icd_has_excessive_repetition(string $text): bool {
    return (bool)preg_match('/(.)\1{9,}/u', $text);
}

/**
 * Proportionate, language-safe meaningful-text check (supports English & Filipino).
 * Rejects digit-only, symbol-only, keyboard-mash single tokens, and repeated-char spam.
 */
function icd_is_meaningful_text(string $text, int $minWords = 2): bool {
    $trimmed = trim($text);
    if ($trimmed === '' || !preg_match('/\p{L}/u', $trimmed)) {
        return false;
    }
    $compact = preg_replace('/\s+/u', '', $trimmed);
    if (preg_match('/^\d+$/', $compact) || preg_match('/(.)\1{5,}/u', $trimmed)) {
        return false;
    }
    $words = preg_split('/\s+/u', $trimmed, -1, PREG_SPLIT_NO_EMPTY);
    if (count($words) < $minWords && mb_strlen($trimmed) >= 12) {
        return false;
    }
    if (preg_match('/\d{4,}\p{L}{4,}|\p{L}{3,}\d{3,}\p{L}+/u', $trimmed)) {
        return false;
    }
    if (preg_match('/[bcdfghjklmnpqrstvwxyz]{8,}/iu', $trimmed)) {
        return false;
    }
    return true;
}
