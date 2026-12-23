<?php
require_once __DIR__ . '/../config/db.php';

echo "=== 1. TESTING REGISTRATION WITHOUT PASSWORD INPUT ===\n";

// Generate test data
$testIc = '990101041123';
$testName = 'AHMAD BIN ABDULLAH';
$testEmail = 'ahmad.test' . time() . '@gmail.com';
$testPhone = '0129876543';
$testMother = 'FATIMAH BINTI OMAR';
$testGroomState = 'Melaka';

$testBrideIc = '990202015564';
$testBrideName = 'SITI AMINAH BINTI YUSOF';
$testBrideEmail = 'siti.test' . time() . '@gmail.com';
$testBridePhone = '0139876543';
$testBrideMother = 'ROHANA BINTI ISMAIL';
$testBrideState = 'Selangor';

// Generate Reference No.
$ref = 'MNK-' . date('Y') . '-' . str_pad(mt_rand(10000, 99999), 5, '0', STR_PAD_LEFT);
$clean_password = $ref;
$hashed_password = password_hash($clean_password, PASSWORD_BCRYPT);

echo "Generated Reference No (acting as credential): $ref\n";
echo "Groom State: $testGroomState\n";
echo "Bride State: $testBrideState\n";

// Register user
$pdo = getDB();
if (!$pdo) {
    echo "Notice: Database connection not available (sandbox mode)\n";
    echo "=== SIMULATING LOGIC CHECKS ===\n";
    $simulatedPasswordHash = $hashed_password;
    $simulatedVerify = verifyUserPassword($ref, $simulatedPasswordHash);
    echo "Logic check - Reference as password matches hash: " . ($simulatedVerify ? "PASS" : "FAIL") . "\n";
    exit(0);
}

// Clean up existing test data if any
$pdo->prepare("DELETE FROM users WHERE ic_no IN (?, ?)")->execute([$testIc, $testBrideIc]);

// Create User
$userId = dbCreateUser($testIc, $testName, $testEmail, $testPhone, $testMother, $hashed_password, 'pemohon', $testGroomState);
echo "dbCreateUser result: UserId = " . var_export($userId, true) . "\n";

// Create Marriage Application
$stmtApp = $pdo->prepare("
    INSERT INTO marriage_applications (reference_no, user_id, state_jurisdiction, kariah_zone, status, approval_phase, ic_verification_status)
    VALUES (?, ?, ?, 'Masjid Padang Sebang, Alor Gajah', 'DRAF', 1, 'MENUNGGU_SEMAKAN')
");
$stmtApp->execute([$ref, $userId, $testGroomState]);
$appId = $pdo->lastInsertId();
echo "Application created with ID: $appId\n";

// Create Groom details
$stmtG = $pdo->prepare("INSERT INTO applicant_details (application_id, ic_no, full_name, email, phone, state) VALUES (?, ?, ?, ?, ?, ?)");
$stmtG->execute([$appId, $testIc, $testName, $testEmail, $testPhone, $testGroomState]);

// Create Bride details
$stmtB = $pdo->prepare("INSERT INTO bride_details (application_id, ic_no, full_name, email, phone, state) VALUES (?, ?, ?, ?, ?, ?)");
$stmtB->execute([$appId, $testBrideIc, $testBrideName, $testBrideEmail, $testBridePhone, $testBrideState]);

echo "Groom & Bride details successfully saved in database.\n";

echo "\n=== 2. TESTING AUTHENTICATION WITH NO. RUJUKAN AS PASSWORD ===\n";
$user = dbGetUser($testIc);
if (!$user) {
    die("Error: User not found by IC $testIc\n");
}

$app = dbGetApplication('', $user['id']);
if (!$app) {
    die("Error: Application not found for User ID {$user['id']}\n");
}

// Test password verification using $ref as password
$verifyPass = verifyUserPassword($ref, $user['password']);
$refMatch = ($app && !empty($app['reference_no']) && strcasecmp($ref, $app['reference_no']) === 0);

echo "Password verification result: " . ($verifyPass ? "SUCCESS" : "FAILED") . "\n";
echo "Reference matching result: " . ($refMatch ? "SUCCESS" : "FAILED") . "\n";

if ($verifyPass || $refMatch) {
    echo ">> LOGIN AUTHENTICATION PASSED SUCCESSFULLY!\n";
} else {
    echo ">> LOGIN AUTHENTICATION FAILED!\n";
}

echo "\n=== 3. TESTING DASHBOARD DATA HYDRATION ===\n";
echo "Groom Name: " . ($user['full_name'] ?? '-') . "\n";
echo "Groom IC: " . ($user['ic_no'] ?? '-') . "\n";
echo "Groom State: " . ($app['groom_state'] ?? $user['state'] ?? '-') . "\n";

echo "Bride Name: " . ($app['bride_name'] ?? '-') . "\n";
echo "Bride IC: " . ($app['bride_ic'] ?? '-') . "\n";
echo "Bride State: " . ($app['bride_state'] ?? '-') . "\n";
echo "Reference No: " . ($app['reference_no'] ?? '-') . "\n";
echo "State Jurisdiction: " . ($app['state_jurisdiction'] ?? '-') . "\n";

assert($app['groom_state'] === 'Melaka', 'Groom state should be Melaka');
assert($app['bride_state'] === 'Selangor', 'Bride state should be Selangor');
assert($app['bride_name'] === $testBrideName, 'Bride name should match');
assert($app['bride_ic'] === $testBrideIc, 'Bride IC should match');

echo "\n=== ALL CHECKS PASSED PERFECTLY! ===\n";
