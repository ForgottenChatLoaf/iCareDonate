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

    // Resolve SSL CA certificate for TiDB Cloud / remote MySQL (always verify server cert)
    $resolvedCa = '';
    if ($sslCa !== '' && file_exists($sslCa)) {
        $resolvedCa = $sslCa;
    } elseif ($sslCaPem !== '') {
        $tmpCaPath = sys_get_temp_dir() . '/icd_tidb_ca.pem';
        if (!file_exists($tmpCaPath) || sha1_file($tmpCaPath) !== sha1($sslCaPem)) {
            @file_put_contents($tmpCaPath, str_replace("\\n", "\n", $sslCaPem));
        }
        if (file_exists($tmpCaPath)) {
            $resolvedCa = $tmpCaPath;
        }
    } elseif (($isProd || str_contains($host, 'tidbcloud.com')) && file_exists('/etc/ssl/certs/ca-certificates.crt')) {
        $resolvedCa = '/etc/ssl/certs/ca-certificates.crt';
    }

    if ($resolvedCa !== '') {
        $options[PDO::MYSQL_ATTR_SSL_CA]               = $resolvedCa;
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
