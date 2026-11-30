<?php
/**
 * iCareDonate QA — Regular Test User Seeder
 * qa/seeds/seed_test_user.php
 *
 * Idempotently provisions one active regular donor account in `icaredonate_test`
 * and stores its credentials outside htdocs in:
 *   C:\xampp\local_secrets\TEST_USER_CREDENTIALS.txt
 *
 * Never prints passwords to stdout or logs.
 */

declare(strict_types=1);

require_once __DIR__ . '/_qa_db_guard.php';

$pdo = qa_get_test_pdo();

$secretsDir  = 'C:\\xampp\\local_secrets';
$secretsFile = $secretsDir . '\\TEST_USER_CREDENTIALS.txt';

$account = [
    'name'       => 'Elena Santos',
    'first_name' => 'Elena',
    'last_name'  => 'Santos',
    'email'      => 'elena.santos.qa@icaredonate.local',
    'phone'      => '0917-555-0148',
    'role'       => 'donor',
    'status'     => 'active',
    'city'       => 'Quezon City',
    'barangay'   => 'Loyola Heights',
    'province'   => 'Metro Manila',
];

function qa_generate_password(int $length = 16): string {
    $alphabet = 'ABCDEFGHJKLMNPQRSTUVWXYZabcdefghijkmnopqrstuvwxyz23456789!@#$%^&*';
    $maxIdx   = strlen($alphabet) - 1;
    $pw       = '';
    for ($i = 0; $i < $length; $i++) {
        $pw .= $alphabet[random_int(0, $maxIdx)];
    }
    return $pw;
}

$stmt = $pdo->prepare('SELECT id, name, email, role, status FROM users WHERE email = :email LIMIT 1');
$stmt->execute([':email' => $account['email']]);
$existing = $stmt->fetch();

if ($existing) {
    if ($existing['role'] !== 'donor' || $existing['status'] !== 'active') {
        fwrite(STDERR, "ABORTED: Existing QA user #{$existing['id']} has unexpected role/status ({$existing['role']}/{$existing['status']}).\n");
        exit(1);
    }

    if (!file_exists($secretsFile)) {
        // Credentials file missing: rotate password securely so testers have valid credentials
        $plainPassword = qa_generate_password();
        $hash          = password_hash($plainPassword, PASSWORD_DEFAULT);
        $pdo->prepare('UPDATE users SET password_hash = :hash, updated_at = NOW() WHERE id = :id')
            ->execute([':hash' => $hash, ':id' => (int)$existing['id']]);
        if (!is_dir($secretsDir)) {
            mkdir($secretsDir, 0700, true);
        }
        $content = implode("\r\n", [
            'iCareDonate QA Regular Test User Credentials',
            '==========================================',
            'Account Name         : ' . $account['name'],
            'Login Email          : ' . $account['email'],
            'Password             : ' . $plainPassword,
            'Account Role         : ' . $account['role'],
            'Database User ID     : ' . (int)$existing['id'],
            'Database Environment : icaredonate_test (127.0.0.1:3306)',
            'Creation Date        : ' . date('Y-m-d H:i:s T'),
            '',
        ]);
        file_put_contents($secretsFile, $content);
        echo "Reused QA test user ID={$existing['id']} and refreshed credentials file.\n";
    } else {
        echo "Reused existing QA test user ID={$existing['id']} ({$account['email']}); credentials file preserved.\n";
    }
    exit(0);
}

$plainPassword = qa_generate_password();
$passwordHash  = password_hash($plainPassword, PASSWORD_DEFAULT);

$pdo->beginTransaction();
try {
    $ins = $pdo->prepare("
        INSERT INTO users (
            name, first_name, last_name, email, password_hash, must_change_password,
            phone, role, status, city, barangay, province, recognition_opt_in,
            created_at, updated_at
        ) VALUES (
            :name, :first_name, :last_name, :email, :password_hash, 0,
            :phone, :role, :status, :city, :barangay, :province, 1,
            NOW(), NOW()
        )
    ");
    $ins->execute([
        ':name'          => $account['name'],
        ':first_name'    => $account['first_name'],
        ':last_name'     => $account['last_name'],
        ':email'         => $account['email'],
        ':password_hash' => $passwordHash,
        ':phone'         => $account['phone'],
        ':role'          => $account['role'],
        ':status'        => $account['status'],
        ':city'          => $account['city'],
        ':barangay'      => $account['barangay'],
        ':province'      => $account['province'],
    ]);
    $userId = (int)$pdo->lastInsertId();
    $pdo->commit();
} catch (Throwable $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    fwrite(STDERR, "ERROR creating QA test user: " . $e->getMessage() . "\n");
    exit(1);
}

if (!is_dir($secretsDir)) {
    mkdir($secretsDir, 0700, true);
}

$content = implode("\r\n", [
    'iCareDonate QA Regular Test User Credentials',
    '==========================================',
    'Account Name         : ' . $account['name'],
    'Login Email          : ' . $account['email'],
    'Password             : ' . $plainPassword,
    'Account Role         : ' . $account['role'],
    'Database User ID     : ' . $userId,
    'Database Environment : icaredonate_test (127.0.0.1:3306)',
    'Creation Date        : ' . date('Y-m-d H:i:s T'),
    '',
]);
file_put_contents($secretsFile, $content);

echo "Created QA test user ID={$userId} ({$account['email']}). Credentials written to {$secretsFile}.\n";
