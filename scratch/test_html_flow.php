<?php
// HTML Integration Test for daftar.php and login.php
echo "=== MEMULAKAN UJIAN INTEGRASI HTML & PAPARAN NO. RUJUKAN ===\n\n";

// 1. Test POST on daftar.php
$_SERVER['REQUEST_METHOD'] = 'POST';
$_POST['groom_ic'] = '020725-04-0041';
$_POST['groom_name'] = 'MUHAMMAD ADLII BIN MOHD NIZAM';
$_POST['groom_phone'] = '012-2403473';
$_POST['groom_email'] = 'adliinizam77@gmail.com';
$_POST['groom_mother'] = 'FATIMAH BINTI AHMAD';
$_POST['groom_password'] = 'password123';

ob_start();
include __DIR__ . '/../daftar.php';
$daftarHtml = ob_get_clean();

// Check if modal and ref number are rendered in daftar.php
$hasSuccessModal = strpos($daftarHtml, 'id="modalRegistrationSuccess"') !== false;
$hasRefNoDaftar = preg_match('/MNK-\d{4}-\d{5}/', $daftarHtml, $matchesDaftar);
$refGenerated = $matchesDaftar[0] ?? '';

echo "1. Semakan Laman daftar.php Selepas Pendaftaran:\n";
echo "   - Modal Kejayaan Dipaparkan: " . ($hasSuccessModal ? "[BERJAYA]" : "[GAGAL]") . "\n";
echo "   - No. Rujukan Diberikan Kepada Pengguna: " . ($hasRefNoDaftar ? "[BERJAYA: $refGenerated]" : "[GAGAL]") . "\n";
echo "   - Butang Salin No. Rujukan Wujud: " . (strpos($daftarHtml, 'salinNoRujukanModal') !== false ? "[BERJAYA]" : "[GAGAL]") . "\n";
echo "   - Pautan Teruskan Ke Log Masuk Wujud: " . (strpos($daftarHtml, 'login.php?registered=1') !== false ? "[BERJAYA]" : "[GAGAL]") . "\n\n";

// 2. Test login.php?registered=1 with session
$_SERVER['REQUEST_METHOD'] = 'GET';
$_GET['registered'] = '1';
$_SESSION['registered_ic'] = '020725-04-0041';
$_SESSION['registered_name'] = 'MUHAMMAD ADLII BIN MOHD NIZAM';
$_SESSION['registered_ref'] = $refGenerated;

ob_start();
include __DIR__ . '/../login.php';
$loginHtml = ob_get_clean();

$hasSpotlightCard = strpos($loginHtml, 'No. Rujukan Rasmi Anda') !== false;
$hasRefPrefilled = strpos($loginHtml, 'value="' . $refGenerated . '"') !== false;
$hasIcPrefilled = strpos($loginHtml, 'value="020725-04-0041"') !== false;
$hasSalinFunction = strpos($loginHtml, 'salinNoRujukan') !== false;

echo "2. Semakan Laman login.php?registered=1:\n";
echo "   - Kad Spotlight No. Rujukan Dipaparkan: " . ($hasSpotlightCard ? "[BERJAYA]" : "[GAGAL]") . "\n";
echo "   - Nilai No. Rujukan Dipaparkan Dengan Jelas: " . (strpos($loginHtml, $refGenerated) !== false ? "[BERJAYA]" : "[GAGAL]") . "\n";
echo "   - Ruangan Kata Laluan Diisi Automatik Dengan No. Rujukan: " . ($hasRefPrefilled ? "[BERJAYA]" : "[GAGAL]") . "\n";
echo "   - Ruangan MyKad Diisi Automatik: " . ($hasIcPrefilled ? "[BERJAYA]" : "[GAGAL]") . "\n";
echo "   - Fungsi Salin No. Rujukan (1-Click Copy) Wujud: " . ($hasSalinFunction ? "[BERJAYA]" : "[GAGAL]") . "\n\n";

if ($hasSuccessModal && $hasRefNoDaftar && $hasSpotlightCard && $hasRefPrefilled && $hasIcPrefilled) {
    echo ">>> SEMUA UJIAN INTEGRASI BERJAYA 100%! <<<\n";
} else {
    echo ">>> TERDAPAT KELEMAHAN DALAM INTEGRASI <<<\n";
}
