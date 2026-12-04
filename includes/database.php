<?php
/**
 * iCareDonate — Database Connection (PDO Singleton)
 * includes/database.php
 *
 * On Render, credentials are injected as environment variables.
 * On XAMPP/localhost, loads from .env file in the project root.
 *
 * Environment variables read:
 *   DB_HOST      — MySQL hostname
 *   DB_PORT      — MySQL port
 *   DB_DATABASE  — Database name
 *   DB_USERNAME  — DB user
 *   DB_PASSWORD  — DB password
 *   DB_SSL_CA    — (optional) path to CA cert for SSL connections (Aiven)
 */

declare(strict_types=1);

// Load .env file for local development (XAMPP) if it exists
$envFile = dirname(__DIR__) . '/.env';
if (file_exists($envFile)) {
    $lines = file($envFile, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
    foreach ($lines as $line) {
        $line = trim($line);
        if ($line === '' || str_starts_with($line, '#')) continue;
        if (str_contains($line, '=')) {
            [$key, $val] = explode('=', $line, 2);
            $key = trim($key);
            $val = trim($val);
            if (!getenv($key)) {
                putenv("$key=$val");
                $_ENV[$key] = $val;
            }
        }
    }
}

$appEnv  = strtolower((string)(getenv('APP_ENV') ?: 'development'));
$isProd  = ($appEnv === 'production' || getenv('RENDER') !== false);

$host     = getenv('DB_HOST')       ?: ($isProd ? '' : '127.0.0.1');
$port     = getenv('DB_PORT')       ?: '3306';
$dbName   = getenv('DB_DATABASE')   ?: ($isProd ? '' : 'icaredonate');
$dbUser   = getenv('DB_USERNAME')   ?: ($isProd ? '' : 'root');
$dbPass   = getenv('DB_PASSWORD')   ?: '';
$sslCa    = getenv('DB_SSL_CA')     ?: '';
$sslCaPem = getenv('DB_SSL_CA_PEM') ?: '';
$charset  = 'utf8mb4';

$pdo = null;
if ($isProd && ($host === '' || $dbName === '' || $dbUser === '')) {
    error_log('Database configuration error: Missing required DB_HOST, DB_DATABASE, or DB_USERNAME in production.');
} else {
    $dsn = "mysql:host={$host};port={$port};dbname={$dbName};charset={$charset}";
    $options = [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES   => false,
    ];

    // Resolve SSL CA certificate for TiDB Cloud / remote MySQL (always verify server cert).
    // Never apply remote SSL CA certificates to local loopback connections (127.0.0.1 / localhost).
    $isLoopback = in_array(strtolower($host), ['127.0.0.1', 'localhost', '::1'], true);
    $resolvedCa = '';
    if (!$isLoopback) {
        if ($sslCa !== '' && file_exists($sslCa)) {
            // 1. File path provided directly (local dev: local_secrets/icaredonate_cert.pem)
            $resolvedCa = $sslCa;
        } elseif ($sslCaPem !== '') {
            // 2. Inline PEM content via DB_SSL_CA_PEM env var (Render production)
            //    Normalize newlines: handle both literal \n escape sequences (from env var
            //    editors that don't support real newlines) and already-expanded newlines.
            $pemContent = $sslCaPem;
            // Replace escaped \n sequences that weren't expanded by the shell/env loader
            $pemContent = str_replace('\\n', "\n", $pemContent);
            // Collapse any CRLF to LF (Windows env var copy-paste artefact)
            $pemContent = str_replace("\r\n", "\n", $pemContent);
            $pemContent = str_replace("\r", "\n", $pemContent);
            $pemContent = trim($pemContent) . "\n"; // ensure single trailing newline

            // Validate it at least looks like a PEM block before writing
            if (str_contains($pemContent, '-----BEGIN CERTIFICATE-----')) {
                $tmpCaPath = sys_get_temp_dir() . '/icd_tidb_ca.pem';

                // Only rewrite if content has changed (avoids thrashing on every request)
                $needsWrite = !file_exists($tmpCaPath)
                    || sha1_file($tmpCaPath) !== sha1($pemContent);

                if ($needsWrite) {
                    $written = file_put_contents($tmpCaPath, $pemContent, LOCK_EX);
                    if ($written !== false) {
                        // Restrict to owner-read-only (least privilege; CA cert is public
                        // data but no need for world-readable on a shared server)
                        @chmod($tmpCaPath, 0600);
                    } else {
                        error_log('iCareDonate: Failed to write TiDB CA cert to ' . $tmpCaPath);
                    }
                }

                if (file_exists($tmpCaPath) && filesize($tmpCaPath) > 0) {
                    $resolvedCa = $tmpCaPath;
                } else {
                    error_log('iCareDonate: DB_SSL_CA_PEM was set but temp cert file is missing or empty — TLS CA will not be applied.');
                }
            } else {
                error_log('iCareDonate: DB_SSL_CA_PEM does not appear to contain a valid PEM certificate block.');
            }
        } elseif (($isProd || str_contains($host, 'tidbcloud.com')) && file_exists('/etc/ssl/certs/ca-certificates.crt')) {
            // 3. Fallback: use OS system CA bundle (Render's Debian image ships this)
            $resolvedCa = '/etc/ssl/certs/ca-certificates.crt';
        }
    }

    // SSL certificate verification is always enforced — never downgrade to unverified
    if ($resolvedCa !== '') {
        $options[PDO::MYSQL_ATTR_SSL_CA]                = $resolvedCa;
        $options[PDO::MYSQL_ATTR_SSL_VERIFY_SERVER_CERT] = true;
    }

    try {
        $pdo = new PDO($dsn, $dbUser, $dbPass, $options);
    } catch (PDOException $e) {
        error_log('Database connection error: ' . $e->getMessage());
        $pdo = null;
    }
}

/**
 * Returns the active PDO database connection or null on failure.
 */
function getDB(): ?PDO {
    global $pdo;
    return $pdo;
}
