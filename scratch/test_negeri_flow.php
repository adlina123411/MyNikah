<?php
// Test Negeri for Groom and Bride across Registration -> Login -> Dashboard
require_once __DIR__ . '/../config/db.php';

echo "=== MEMULAKAN UJIAN INTEGRASI NEGERI PASANGAN ===\n\n";

$testGroomIc = '940303-10-1234';
$testGroomName = 'KHAIRUL ANUAR BIN MD NOR';
$testGroomState = 'Selangor';

$testBrideIc = '960808-01-5678';
$testBrideName = 'FATIN FARHANA BINTI ZAINAL';
$testBrideState = 'Johor';

// 1. Submit Registration POST
$_SERVER['REQUEST_METHOD'] = 'POST';
$_POST['groom_ic'] = $testGroomIc;
$_POST['groom_name'] = $testGroomName;
$_POST['groom_phone'] = '019-1234567';
$_POST['groom_email'] = 'khairul@example.com';
$_POST['groom_mother'] = 'HALIMAH BINTI HUSSEIN';
$_POST['groom_password'] = 'khairul123';
$_POST['groom_state'] = $testGroomState;

$_POST['bride_ic'] = $testBrideIc;
$_POST['bride_name'] = $testBrideName;
$_POST['bride_phone'] = '017-7654321';
$_POST['bride_email'] = 'fatin@example.com';
$_POST['bride_mother'] = 'ZALEHA BINTI AHMAD';
$_POST['bride_state'] = $testBrideState;

ob_start();
include __DIR__ . '/../daftar.php';
$daftarHtml = ob_get_clean();

$ref = $_SESSION['registered_ref'] ?? '';
echo "1. Ujian Pendaftaran di daftar.php:\n";
echo "   - No. Rujukan Dijana: {$ref}\n";
echo "   - Input Negeri Lelaki ('{$testGroomState}') Disimpan: " . (($_SESSION['registered_groom_state'] ?? '') === $testGroomState ? "[BERJAYA]" : "[GAGAL]") . "\n";
echo "   - Input Negeri Perempuan ('{$testBrideState}') Disimpan: " . (($_SESSION['registered_bride_state'] ?? '') === $testBrideState ? "[BERJAYA]" : "[GAGAL]") . "\n";
echo "   - Slip Pengesahan Papar Negeri Lelaki: " . (strpos($daftarHtml, $testGroomState) !== false ? "[BERJAYA]" : "[GAGAL]") . "\n";
echo "   - Slip Pengesahan Papar Negeri Perempuan: " . (strpos($daftarHtml, $testBrideState) !== false ? "[BERJAYA]" : "[GAGAL]") . "\n\n";

// 2. Check Database Storage
$db = getDB();
$stmt = $db->prepare("SELECT a.reference_no, g.state as gstate, b.state as bstate FROM marriage_applications a LEFT JOIN applicant_details g ON a.id = g.application_id LEFT JOIN bride_details b ON a.id = b.application_id WHERE a.reference_no = ?");
$stmt->execute([$ref]);
$row = $stmt->fetch(PDO::FETCH_ASSOC);

echo "2. Ujian Semakan Rekod Pangkalan Data:\n";
echo "   - Rekod Negeri Lelaki dalam applicant_details: '{$row['gstate']}' " . ($row['gstate'] === $testGroomState ? "[BERJAYA]" : "[GAGAL]") . "\n";
echo "   - Rekod Negeri Perempuan dalam bride_details: '{$row['bstate']}' " . ($row['bstate'] === $testBrideState ? "[BERJAYA]" : "[GAGAL]") . "\n\n";

// 3. Login using Reference Number
$token = bin2hex(random_bytes(16));
$_SESSION['csrf_token'] = $token;
$_SERVER['REQUEST_METHOD'] = 'POST';
$_POST['csrf_token'] = $token;
$_POST['role'] = 'pemohon';
$_POST['identifier'] = $testGroomIc;
$_POST['password'] = $ref;

ob_start();
include __DIR__ . '/../login.php';
$loginHtml = ob_get_clean();

echo "3. Ujian Sesi Log Masuk di login.php:\n";
echo "   - Sesi groom_state Ditetapkan: '{$_SESSION['groom_state']}' " . (($_SESSION['groom_state'] ?? '') === $testGroomState ? "[BERJAYA]" : "[GAGAL]") . "\n";
echo "   - Sesi bride_state Ditetapkan: '{$_SESSION['bride_state']}' " . (($_SESSION['bride_state'] ?? '') === $testBrideState ? "[BERJAYA]" : "[GAGAL]") . "\n\n";

// 4. Render Dashboard and check outputs
ob_start();
include __DIR__ . '/../applicantDashboard.php';
$dashHtml = ob_get_clean();

echo "4. Ujian Paparan di applicantDashboard.php:\n";
$hasHeaderStates = strpos($dashHtml, "Lelaki: $testGroomState") !== false && strpos($dashHtml, "Perempuan: $testBrideState") !== false;
$hasHeroBadges = strpos($dashHtml, "Negeri Lelaki: $testGroomState") !== false && strpos($dashHtml, "Negeri Perempuan: $testBrideState") !== false;
$hasHeroSubtitle = strpos($dashHtml, "Negeri: $testGroomState") !== false && strpos($dashHtml, "Negeri: $testBrideState") !== false;
$hasBrideCardState = strpos($dashHtml, "Negeri: $testBrideState") !== false;

echo "   - Header Bar Papar Negeri Kedua-dua Pihak: " . ($hasHeaderStates ? "[BERJAYA]" : "[GAGAL]") . "\n";
echo "   - Kad Utama Hero Papar Lencana Negeri Kedua-dua Pihak: " . ($hasHeroBadges ? "[BERJAYA]" : "[GAGAL]") . "\n";
echo "   - Subtajuk Nama Pasangan Papar Negeri Kedua-dua Pihak: " . ($hasHeroSubtitle ? "[BERJAYA]" : "[GAGAL]") . "\n";
echo "   - Kad Maklumat Bakal Isteri Papar Negeri: " . ($hasBrideCardState ? "[BERJAYA]" : "[GAGAL]") . "\n\n";

if ($hasHeaderStates && $hasHeroBadges && $hasHeroSubtitle && $hasBrideCardState && $row['gstate'] === $testGroomState && $row['bstate'] === $testBrideState) {
    echo ">>> KESEMUA UJIAN NEGERI LELAKI & PEREMPUAN BERJAYA 100%! <<<\n";
} else {
    echo ">>> TERDAPAT KELEMAHAN DALAM UJIAN <<<\n";
}
