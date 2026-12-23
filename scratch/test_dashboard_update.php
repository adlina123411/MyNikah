<?php
// Test Dashboard auto bride/groom name & ic, remove kariah & remove buttons
echo "=== MEMULAKAN UJIAN PAPAN PEMUKA PEMOHON ===\n\n";

// Test Case 1: Load Dashboard with the user's specific reference from screenshot (MNK-2026-45835)
session_start();
$_SESSION['user_ic'] = '020725-04-0041';
$_SESSION['reference_no'] = 'MNK-2026-45835';

ob_start();
include __DIR__ . '/../applicantDashboard.php';
$html = ob_get_clean();

echo "1. Semakan Data Pada Papan Pemuka (MNK-2026-45835):\n";

// Check groom & bride name
$hasGroomName = strpos($html, 'MUHAMMAD ADLII BIN MOHD NIZAM') !== false;
$hasBrideName = strpos($html, 'NUR FARIZAH NATASYA BINTI HAMZAH') !== false;
echo "   - Nama Pihak Lelaki Dipaparkan: " . ($hasGroomName ? "[BERJAYA]" : "[GAGAL]") . "\n";
echo "   - Nama Pihak Perempuan Dipaparkan: " . ($hasBrideName ? "[BERJAYA]" : "[GAGAL]") . "\n";

// Check groom & bride MyKad
$hasGroomIc = strpos($html, 'MyKad Lelaki: <strong class="font-mono text-white font-bold">020725-04-0041</strong>') !== false;
$hasBrideIc = strpos($html, 'MyKad Perempuan: <strong class="font-mono text-white font-bold">021128-01-2012</strong>') !== false;
echo "   - MyKad Lelaki Dipaparkan: " . ($hasGroomIc ? "[BERJAYA]" : "[GAGAL]") . "\n";
echo "   - MyKad Perempuan Dipaparkan: " . ($hasBrideIc ? "[BERJAYA]" : "[GAGAL]") . "\n";

// Check kariah removal in hero card
$hasHeroKariah = preg_match('/MyKad Perempuan:.*Kariah:/s', $html);
echo "   - Kariah Dikeluarkan Dari Kad Utama: " . (!$hasHeroKariah ? "[BERJAYA]" : "[GAGAL]") . "\n";

// Check buttons removal
$hasBtnMuatTurun = strpos($html, 'Muat Turun Borang 2A') !== false;
$hasBtnJadualkan = strpos($html, 'Jadualkan Temu Duga</a>') !== false || strpos($html, '<span>Jadualkan Temu Duga</span>') !== false;
echo "   - Butang 'Muat Turun Borang 2A' Dikeluarkan: " . (!$hasBtnMuatTurun ? "[BERJAYA]" : "[GAGAL]") . "\n";
echo "   - Butang 'Jadualkan Temu Duga' Dikeluarkan Dari Kad: " . (!$hasBtnJadualkan ? "[BERJAYA]" : "[GAGAL]") . "\n\n";

if ($hasGroomName && $hasBrideName && $hasGroomIc && $hasBrideIc && !$hasHeroKariah && !$hasBtnMuatTurun && !$hasBtnJadualkan) {
    echo ">>> SEMUA 6 SYARAT UJIAN PAPAN PEMUKA BERJAYA DIPENUHI 100%! <<<\n";
} else {
    echo ">>> TERDAPAT KEGAGALAN DALAM UJIAN <<<\n";
}
