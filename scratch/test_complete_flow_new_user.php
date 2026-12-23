<?php
// Complete End-to-End Test: New User Registration -> Login -> Dashboard Display
require_once __DIR__ . '/../config/db.php';

$newIc = '980101-14-5555';
$newName = 'AHMAD ZULKIFLI BIN HASSAN';
$newBrideIc = '990505-10-6666';
$newBrideName = 'SITI AISYAH BINTI KAMARUDDIN';

// 1. Simulate POST to daftar.php
$_SERVER['REQUEST_METHOD'] = 'POST';
$_POST['groom_ic'] = $newIc;
$_POST['groom_name'] = $newName;
$_POST['groom_phone'] = '013-9998888';
$_POST['groom_email'] = 'zulkifli@example.com';
$_POST['groom_password'] = 'zulpass123';
$_POST['bride_ic'] = $newBrideIc;
$_POST['bride_name'] = $newBrideName;

ob_start();
include __DIR__ . '/../daftar.php';
$daftarOutput = ob_get_clean();

$ref = $_SESSION['registered_ref'] ?? '';
echo "1. Pendaftaran Akaun Pengguna Baharu:\n";
echo "   - No. Rujukan Dijana: {$ref}\n";
echo "   - Nama Lelaki Disimpan: " . ($_SESSION['registered_name'] ?? '') . "\n";
echo "   - Nama Perempuan Disimpan: " . ($_SESSION['registered_bride_name'] ?? '') . "\n\n";

// 2. Set CSRF token in session & post
$token = bin2hex(random_bytes(16));
$_SESSION['csrf_token'] = $token;
$_SERVER['REQUEST_METHOD'] = 'POST';
$_POST['csrf_token'] = $token;
$_POST['role'] = 'pemohon';
$_POST['identifier'] = $newIc;
$_POST['password'] = $ref; // Logging in using reference number!

ob_start();
include __DIR__ . '/../login.php';
$loginOutput = ob_get_clean();

echo "2. Log Masuk Menggunakan No. Rujukan:\n";
echo "   - Status Sesi Pengguna: " . (!empty($_SESSION['user_logged_in']) ? "[BERJAYA]" : "[GAGAL]") . "\n";
echo "   - User ID: " . ($_SESSION['user_id'] ?? '') . "\n";
echo "   - Pihak Lelaki: " . ($_SESSION['user_name'] ?? '') . " (" . ($_SESSION['user_ic'] ?? '') . ")\n";
echo "   - Pihak Perempuan: " . ($_SESSION['bride_name'] ?? '') . " (" . ($_SESSION['bride_ic'] ?? '') . ")\n\n";

// 3. Render Dashboard
ob_start();
include __DIR__ . '/../applicantDashboard.php';
$dashOutput = ob_get_clean();

echo "3. Paparan Papan Pemuka:\n";
$hasBothNames = strpos($dashOutput, $newName) !== false && strpos($dashOutput, $newBrideName) !== false;
$hasBothIcs = strpos($dashOutput, $newIc) !== false && strpos($dashOutput, $newBrideIc) !== false;
$noKariah = !preg_match('/MyKad Perempuan:.*Kariah:/s', $dashOutput);
$noBtns = strpos($dashOutput, 'Muat Turun Borang 2A') === false && strpos($dashOutput, '<span>Jadualkan Temu Duga</span>') === false;

echo "   - Kedua-dua Nama Dipaparkan: " . ($hasBothNames ? "[BERJAYA]" : "[GAGAL]") . "\n";
echo "   - Kedua-dua MyKad Dipaparkan: " . ($hasBothIcs ? "[BERJAYA]" : "[GAGAL]") . "\n";
echo "   - Kariah Dikeluarkan: " . ($noKariah ? "[BERJAYA]" : "[GAGAL]") . "\n";
echo "   - Butang Muat Turun & Jadualkan Dikeluarkan: " . ($noBtns ? "[BERJAYA]" : "[GAGAL]") . "\n\n";

if ($hasBothNames && $hasBothIcs && $noKariah && $noBtns) {
    echo ">>> UJIAN ALIRAN PENUH DAFTAR -> LOG MASUK -> PAPAN PEMUKA 100% BERJAYA! <<<\n";
} else {
    echo ">>> TERDAPAT KELEMAHAN <<<\n";
}
