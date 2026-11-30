<?php
/**
 * iCareDonate QA — Database Safety Guard & Connection Helper
 * qa/seeds/_qa_db_guard.php
 *
 * Enforces strict isolation so QA seed scripts:
 *   1. Run ONLY from PHP CLI (never via HTTP web requests).
 *   2. Connect ONLY to localhost / 127.0.0.1.
 *   3. Operate ONLY against the `icaredonate_test` database.
 *   4. Explicitly refuse `icaredonate`, production, or remote hosts.
 */

declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit("Forbidden: QA seed scripts may only be executed from PHP CLI.\n");
}

function qa_get_test_pdo(): PDO {
    $allowedHosts = ['127.0.0.1', 'localhost'];
    $allowedDb    = 'icaredonate_test';

    // Check project .env files (prefer QA copy .env if present, else local override)
    $qaEnvPath   = 'C:\\xampp\\htdocs\\iCareDonate-QA\\.env';
    $mainEnvPath = dirname(__DIR__, 2) . DIRECTORY_SEPARATOR . '.env';

    $envVars = [];
    $envSource = file_exists($qaEnvPath) ? $qaEnvPath : $mainEnvPath;
    if (file_exists($envSource)) {
        foreach (file($envSource, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) as $line) {
            $line = trim($line);
            if ($line === '' || str_starts_with($line, '#') || !str_contains($line, '=')) {
                continue;
            }
            [$k, $v] = explode('=', $line, 2);
            $envVars[trim($k)] = trim($v);
        }
    }

    $appEnv = strtolower($envVars['APP_ENV'] ?? 'local');
    if ($appEnv === 'production' || getenv('RENDER') !== false) {
        fwrite(STDERR, "ABORTED: Refusing to run QA seed in production/Render environment.\n");
        exit(1);
    }

    $host   = $envVars['DB_HOST'] ?? '127.0.0.1';
    $port   = $envVars['DB_PORT'] ?? '3306';
    $dbName = $envVars['DB_DATABASE'] ?? '';
    $user   = $envVars['DB_USERNAME'] ?? 'root';
    $pass   = $envVars['DB_PASSWORD'] ?? '';

    if (!in_array(strtolower($host), $allowedHosts, true)) {
        fwrite(STDERR, "ABORTED: Host '{$host}' is not an allowed local host (127.0.0.1 / localhost).\n");
        exit(1);
    }

    if ($dbName !== $allowedDb) {
        fwrite(STDERR, "ABORTED: Configured DB_DATABASE is '{$dbName}'. QA seeds ONLY run against '{$allowedDb}'.\n");
        exit(1);
    }

    $dsn = "mysql:host={$host};port={$port};dbname={$allowedDb};charset=utf8mb4";
    $pdo = new PDO($dsn, $user, $pass, [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES   => false,
    ]);

    // Double-check active schema on the MySQL connection itself
    $activeDb = (string)$pdo->query('SELECT DATABASE()')->fetchColumn();
    if ($activeDb !== $allowedDb) {
        fwrite(STDERR, "ABORTED: Active MySQL schema is '{$activeDb}', expected '{$allowedDb}'.\n");
        exit(1);
    }

    return $pdo;
}
