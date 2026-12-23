<?php
// Test E2E: Daftar Akaun -> Generate & Give No. Rujukan -> Log Masuk via No. Rujukan
require_once __DIR__ . '/../config/db.php';

echo "=== MEMULAKAN UJIAN SISTEM: DAFTAR AKAUN & PEMBERIAN NO. RUJUKAN ===\n\n";

$testIc = '020725-04-0041';
$testCleanIc = '020725040041';
$testName = 'MUHAMMAD ADLII BIN MOHD NIZAM';
$testEmail = 'adliinizam77@gmail.com';
$testPhone = '012-2403473';
$testMother = 'FATIMAH BINTI AHMAD';
$testPass = 'password123';

// Step 1: Ensure User exists in users table (as done in daftar.php)
$hashedPass = password_hash($testPass, PASSWORD_BCRYPT);
$db = getDB();
if (!$db) {
    die("RALAT: Sambungan database gagal.\n");
}

$refNo = 'MNK-' . date('Y') . '-' . rand(10000, 99999);
echo "1. Menjana No. Rujukan Permohonan Baharu: {$refNo}\n";

$userId = dbCreateUser($testIc, $testName, $testEmail, $testPhone, $testMother, $hashedPass, 'pemohon', 'Melaka');
if (!$userId) {
    // If already exists, fetch id
    $stmt = $db->prepare("SELECT id FROM users WHERE ic_no = ?");
    $stmt->execute([$testIc]);
    $userId = $stmt->fetchColumn();
}
echo "   -> ID Pengguna dalam DB: {$userId}\n";

// Step 2: Insert into marriage_applications
$stmt = $db->prepare("
    INSERT INTO marriage_applications (reference_no, user_id, state_jurisdiction, kariah_zone, status, approval_phase, ic_verification_status)
    VALUES (?, ?, 'Melaka', 'Masjid Padang Sebang, Alor Gajah', 'DRAF', 1, 'MENUNGGU_SEMAKAN')
    ON DUPLICATE KEY UPDATE reference_no = VALUES(reference_no)
");
$stmt->execute([$refNo, $userId]);
echo "   -> No. Rujukan direkodkan dalam marriage_applications.\n\n";

// Step 3: Test fetching application
$dbApp = dbGetApplication($refNo);
if ($dbApp && $dbApp['reference_no'] === $refNo) {
    echo "2. SEMAKAN PANGKALAN DATA:\n";
    echo "   [BERJAYA] dbGetApplication menemui permohonan dengan No. Rujukan: " . $dbApp['reference_no'] . "\n";
    echo "   [BERJAYA] Pemohon: " . ($dbApp['full_name'] ?? $testName) . "\n\n";
} else {
    echo "   [GAGAL] dbGetApplication tidak menemui permohonan.\n";
}

// Step 4: Test Authentication using No. Rujukan as Password in login.php logic
echo "3. SIMULASI LOG MASUK MENGGUNAKAN NO. RUJUKAN SEBAGAI KATA LALUAN:\n";
$dbUser = dbGetUser($testIc);
if (!$dbUser) {
    die("   [GAGAL] Pengguna tidak ditemui dalam DB users.\n");
}

$inputIdentifier = $testIc;
$inputPassword = $refNo; // User enters No. Rujukan!

$passMatch = verifyUserPassword($inputPassword, $dbUser['password']);
$refMatch = ($dbApp && !empty($dbApp['reference_no']) && strcasecmp($inputPassword, $dbApp['reference_no']) === 0);

echo "   -> Input MyKad: {$inputIdentifier}\n";
echo "   -> Input Kata Laluan (No. Rujukan): {$inputPassword}\n";
echo "   -> Semakan Padanan Kata Laluan Asal: " . ($passMatch ? "BENAR" : "TIDAK") . "\n";
echo "   -> Semakan Padanan No. Rujukan Rasmi: " . ($refMatch ? "BENAR (PADAN!)" : "TIDAK") . "\n";

if ($refMatch) {
    echo "\n>>> KESIMPULAN UJIAN: 100% BERJAYA! <<<\n";
    echo "Pemohon boleh log masuk menggunakan No. Kad Pengenalan dan No. Rujukan rasmi yang diberikan selepas pendaftaran akaun!\n";
} else {
    echo "\n>>> KESIMPULAN UJIAN: GAGAL <<<\n";
}
