<?php
/**
 * iCareDonate — Cross-Origin Resource Sharing (CORS) Handler
 * includes/cors.php
 *
 * Restricts cross-origin credential requests to known allowed origins.
 * Unauthenticated public endpoints receive Access-Control-Allow-Origin: *
 * but only when no credentials are involved.
 */

declare(strict_types=1);

if (!function_exists('handleCors')) {
    function handleCors(): void {
        // Explicitly allowed origins (exclude localhost in production)
        $allowedOrigins = [
            'https://icaredonate.vercel.app',
            'https://icaredonate.onrender.com',
        ];
        $extraOrigins = getenv('CORS_ALLOWED_ORIGINS');
        if (is_string($extraOrigins) && trim($extraOrigins) !== '') {
            foreach (explode(',', $extraOrigins) as $extraOrigin) {
                $extraOrigin = rtrim(trim($extraOrigin), '/');
                if ($extraOrigin !== '' && $extraOrigin !== '*' && preg_match('#^https?://#i', $extraOrigin)) {
                    $allowedOrigins[] = $extraOrigin;
                }
            }
        }
        if (getenv('APP_ENV') !== 'production') {
            $allowedOrigins = array_merge($allowedOrigins, [
                'http://localhost',
                'http://localhost:3000',
                'http://localhost:8080',
                'http://127.0.0.1',
            ]);
        }

        $origin = $_SERVER['HTTP_ORIGIN'] ?? '';

        if ($origin !== '') {
            header('Vary: Origin');
            if (in_array($origin, $allowedOrigins, true)) {
                // Trusted origin: allow credentials
                header("Access-Control-Allow-Origin: {$origin}");
                header('Access-Control-Allow-Credentials: true');
                header('Access-Control-Max-Age: 86400');
            }
            // Untrusted origins receive no Access-Control-Allow-Origin header
        } else {
            // Same-origin or server-to-server: no CORS headers needed
        }

        header('Access-Control-Allow-Methods: GET, POST, OPTIONS');
        header('Access-Control-Allow-Headers: Content-Type, Authorization, X-Requested-With, Accept, Origin, X-CSRF-Token');

        if (isset($_SERVER['REQUEST_METHOD']) && strtoupper($_SERVER['REQUEST_METHOD']) === 'OPTIONS') {
            http_response_code(204);
            exit;
        }
    }
}

// Automatically apply CORS on include
handleCors();
