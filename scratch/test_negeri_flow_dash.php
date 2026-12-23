<?php
require_once __DIR__ . '/../config/db.php';

session_start();
$_SESSION['reference_no'] = 'MNK-2026-63159';
$_SESSION['user_ic'] = '940303-10-1234';

ob_start();
include __DIR__ . '/../applicantDashboard.php';
$dashHtml = ob_get_clean();

$testGroomState = 'Selangor';
$testBrideState = 'Johor';

echo "4. Ujian Paparan di applicantDashboard.php:\n";
$hasHeaderStates = strpos($dashHtml, "Lelaki: $testGroomState") !== false && strpos($dashHtml, "Perempuan: $testBrideState") !== false;
$hasHeroBadges = strpos($dashHtml, "Negeri Lelaki: $testGroomState") !== false && strpos($dashHtml, "Negeri Perempuan: $testBrideState") !== false;
$hasHeroSubtitle = strpos($dashHtml, "Negeri: $testGroomState") !== false && strpos($dashHtml, "Negeri: $testBrideState") !== false;
$hasBrideCardState = strpos($dashHtml, "Negeri: $testBrideState") !== false;

echo "   - Header Bar Papar Negeri Kedua-dua Pihak: " . ($hasHeaderStates ? "[BERJAYA]" : "[GAGAL]") . "\n";
echo "   - Kad Utama Hero Papar Lencana Negeri Kedua-dua Pihak: " . ($hasHeroBadges ? "[BERJAYA]" : "[GAGAL]") . "\n";
echo "   - Subtajuk Nama Pasangan Papar Negeri Kedua-dua Pihak: " . ($hasHeroSubtitle ? "[BERJAYA]" : "[GAGAL]") . "\n";
echo "   - Kad Maklumat Bakal Isteri Papar Negeri: " . ($hasBrideCardState ? "[BERJAYA]" : "[GAGAL]") . "\n\n";

if ($hasHeaderStates && $hasHeroBadges && $hasHeroSubtitle && $hasBrideCardState) {
    echo ">>> KESEMUA PAPARAN NEGERI PADA PAPAN PEMUKA BERJAYA 100%! <<<\n";
} else {
    echo ">>> TERDAPAT KELEMAHAN <<<\n";
}
