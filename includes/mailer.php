<?php
/**
 * iCareDonate — Configurable Transactional Email Helper
 * includes/mailer.php
 *
 * Reads provider configuration exclusively from environment variables:
 *   - MAIL_PROVIDER   : 'resend' | 'brevo' | 'none' (auto-detects from API key if unset)
 *   - RESEND_API_KEY  : API key for Resend (https://api.resend.com/emails)
 *   - BREVO_API_KEY   : API key for Brevo (https://api.brevo.com/v3/smtp/email)
 *   - MAIL_FROM       : Sender address (e.g. "iCareDonate <no-reply@example.com>")
 *   - APP_PUBLIC_URL  : Public frontend base URL for links (e.g. "https://icaredonate.vercel.app")
 */

declare(strict_types=1);

/**
 * Sends a transactional email via configured HTTPS provider.
 *
 * @return array{sent: bool, provider: string, error: ?string}
 */
function icd_send_email(string $toEmail, string $toName, string $subject, string $htmlBody, string $textBody = ''): array
{
    $resendKey = trim((string)(getenv('RESEND_API_KEY') ?: ''));
    $brevoKey  = trim((string)(getenv('BREVO_API_KEY') ?: ''));
    $provider  = strtolower(trim((string)(getenv('MAIL_PROVIDER') ?: '')));

    if ($provider === '') {
        if ($resendKey !== '') {
            $provider = 'resend';
        } elseif ($brevoKey !== '') {
            $provider = 'brevo';
        } else {
            $provider = 'none';
        }
    }

    $fromRaw = trim((string)(getenv('MAIL_FROM') ?: ''));
    if ($provider === 'none' || $fromRaw === '') {
        return [
            'sent'     => false,
            'provider' => $provider,
            'error'    => 'No transactional mail provider or MAIL_FROM configured.',
        ];
    }

    if ($provider === 'resend') {
        if ($resendKey === '') {
            return ['sent' => false, 'provider' => 'resend', 'error' => 'RESEND_API_KEY is not configured.'];
        }
        $payload = json_encode([
            'from'    => $fromRaw,
            'to'      => [$toEmail],
            'subject' => $subject,
            'html'    => $htmlBody,
            'text'    => $textBody !== '' ? $textBody : strip_tags($htmlBody),
        ]);
        return _icd_http_post_json(
            'https://api.resend.com/emails',
            ['Authorization: Bearer ' . $resendKey, 'Content-Type: application/json'],
            (string)$payload,
            'resend'
        );
    }

    if ($provider === 'brevo') {
        if ($brevoKey === '') {
            return ['sent' => false, 'provider' => 'brevo', 'error' => 'BREVO_API_KEY is not configured.'];
        }
        $senderName  = 'iCareDonate';
        $senderEmail = $fromRaw;
        if (preg_match('/^(.+?)\s*<([^>]+)>$/', $fromRaw, $m)) {
            $senderName  = trim($m[1], "\"' ");
            $senderEmail = trim($m[2]);
        }
        $payload = json_encode([
            'sender'      => ['name' => $senderName, 'email' => $senderEmail],
            'to'          => [['email' => $toEmail, 'name' => $toName !== '' ? $toName : $toEmail]],
            'subject'     => $subject,
            'htmlContent' => $htmlBody,
            'textContent' => $textBody !== '' ? $textBody : strip_tags($htmlBody),
        ]);
        return _icd_http_post_json(
            'https://api.brevo.com/v3/smtp/email',
            ['api-key: ' . $brevoKey, 'Content-Type: application/json', 'Accept: application/json'],
            (string)$payload,
            'brevo'
        );
    }

    return ['sent' => false, 'provider' => $provider, 'error' => "Unsupported MAIL_PROVIDER: {$provider}"];
}

/**
 * Executes an HTTPS JSON POST request via cURL.
 *
 * @param string[] $headers
 * @return array{sent: bool, provider: string, error: ?string}
 */
function _icd_http_post_json(string $url, array $headers, string $jsonBody, string $provider): array
{
    if (!function_exists('curl_init')) {
        return ['sent' => false, 'provider' => $provider, 'error' => 'PHP cURL extension is not available.'];
    }
    $ch = curl_init($url);
    curl_setopt_array($ch, [
        CURLOPT_POST           => true,
        CURLOPT_HTTPHEADER     => $headers,
        CURLOPT_POSTFIELDS     => $jsonBody,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_TIMEOUT        => 10,
        CURLOPT_SSL_VERIFYPEER => true,
    ]);
    $resp   = curl_exec($ch);
    $status = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $curlErr = curl_error($ch);
    curl_close($ch);

    if ($resp === false || $curlErr !== '') {
        return ['sent' => false, 'provider' => $provider, 'error' => 'Mail HTTP error: ' . $curlErr];
    }
    if ($status < 200 || $status >= 300) {
        return ['sent' => false, 'provider' => $provider, 'error' => "Mail provider returned HTTP {$status}"];
    }
    return ['sent' => true, 'provider' => $provider, 'error' => null];
}
