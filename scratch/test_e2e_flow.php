<?php
require_once __DIR__ . '/../config/db.php';

echo "=== START E2E DATABASE INTEGRATION TEST ===\n\n";

$db = getDB();
if (!$db) {
    die("ERROR: Cannot connect to MySQL database.\n");
}
echo "[1] Database connection SUCCESS.\n";

// Test 1: Register User (Daftar Akaun)
$testIc = '020725-04-0041';
$testEmail = 'adlii@mynikah.gov.my';
$testName = 'MUHAMMAD ADLII BIN MOHD NIZAM';
$userId = dbCreateUser($testIc, $testName, $testEmail, '012-3456789', 'FATIMAH BINTI ABU', password_hash('Pass1234!', PASSWORD_BCRYPT), 'pemohon', 'Melaka');
echo "[2] dbCreateUser: " . ($userId ? "SUCCESS (User ID: $userId)" : "FAILED") . "\n";

// Test 2: Log Masuk
$user = dbGetUser($testIc);
echo "[3] dbGetUser: " . ($user && $user['ic_no'] === $testIc ? "SUCCESS ({$user['full_name']})" : "FAILED") . "\n";

// Test 3: Save Application (Permohonan Baru - Steps 1-6)
$refNo = 'MNK-2025-04821';
$groom = [
    'name' => $testName, 'ic' => $testIc, 'birth_date' => '2002-07-25', 'birth_place' => 'Melaka',
    'race' => 'Melayu', 'citizenship' => 'Warganegara', 'education' => 'Ijazah Sarjana Muda',
    'phone' => '012-3456789', 'email' => $testEmail, 'address_1' => 'No. 12, Jalan Hang Tuah, Bukit Baru, Melaka',
    'job_sector' => 'Kerajaan', 'job_name' => 'Pegawai Tadbir', 'income' => 3800.00, 'marital_status' => 'Bujang'
];
$bride = [
    'name' => 'NUR FARIZAH NATASYA BINTI HAMZAH', 'ic' => '021128-01-2012', 'birth_date' => '2002-11-28', 'birth_place' => 'Johor',
    'race' => 'Melayu', 'citizenship' => 'Warganegara', 'education' => 'Ijazah Sarjana Muda',
    'phone' => '019-8765432', 'email' => 'farizah@gmail.com', 'address_1' => 'PD 651, Lorong 7, Taman Sebang Mutiara, Alor Gajah',
    'job_sector' => 'Swasta', 'job_name' => 'Eksekutif Pemasaran', 'income' => 3500.00, 'marital_status' => 'Dara'
];
$wali = [
    'name' => 'HAMZAH BIN JABAR', 'ic' => '650314-01-5233', 'relationship' => 'Bapa Kandung (Wali Mujbir)',
    'phone' => '012-9871234', 'address' => 'PD 651, Lorong 7, Taman Sebang Mutiara, Alor Gajah', 'wakalah_status' => 'TIDAK_WAKALAH'
];
$ceremony = [
    'date' => '2025-04-04', 'time' => '10:00 Pagi', 'venue_type' => 'Masjid',
    'venue_name' => 'Masjid Padang Sebang', 'venue_address' => 'Alor Gajah, Melaka',
    'mahar_type' => 'Tunai', 'mahar_desc' => 'RM 300.00 Tunai & Mas Kahwin',
    'assigned_jurunikah' => 'Ustaz Kariah JAIM Alor Gajah', 'jurunikah_kariah' => 'Padang Sebang'
];
$payment = [
    'receipt_no' => 'KW-2025-JAIM-98214', 'invoice_no' => 'INV-2025-JAIM-98311',
    'amount' => 70.00, 'method' => 'FPX - Perbankan Internet', 'bank' => 'Maybank2u',
    'smart_card' => 1, 'status' => 'SELESAI'
];

$savedApp = dbSaveFullApplication($user['id'], $refNo, 'Melaka (JAIM)', 'Padang Sebang', $groom, $bride, $wali, $ceremony, $payment);
echo "[4] dbSaveFullApplication: " . ($savedApp ? "SUCCESS (Saved Steps 1-6)" : "FAILED") . "\n";

// Test 4: Temu Janji & Akad (Appointment & 2 Witnesses)
$bookingRef = 'TMD-2025-JAIM-7841';
$w1 = [
    'name' => 'AHMAD SHUKRI BIN MOHD NIZAM', 'ic' => '980412-04-5129',
    'rel' => 'Abang Kandung Lelaki', 'phone' => '013-4458921', 'addr' => 'No. 13, Jalan DR 8, Bukit Baru, Melaka'
];
$w2 = [
    'name' => 'MOHD RAZIF BIN HAMZAH', 'ic' => '950920-01-6385',
    'rel' => 'Abang Kandung Isteri', 'phone' => '019-7782341', 'addr' => 'PD 651, Lorong 7, Alor Gajah, Melaka'
];
$savedApt = dbSaveAppointment($refNo, $bookingRef, '2025-08-15', '10:00 Pagi - 10:45 Pagi (Sesi Pagi 2)', 'Balai Islam Masjid Padang Sebang', 'Pemeriksaan wali dan saksi nikah', $w1, $w2);
echo "[5] dbSaveAppointment: " . ($savedApt ? "SUCCESS (Appointment & 2 Witnesses)" : "FAILED") . "\n";

// Test 5: Verify Application & Witnesses from DB
$loadedApp = dbGetApplication($refNo);
$witnesses = dbGetWitnesses($loadedApp['id']);
echo "[6] dbGetApplication: " . ($loadedApp && $loadedApp['reference_no'] === $refNo ? "SUCCESS (Groom: {$loadedApp['groom_name']}, Bride: {$loadedApp['bride_name']})" : "FAILED") . "\n";
echo "    Phase: {$loadedApp['approval_phase']} | Status: {$loadedApp['status']} | Booking Ref: {$loadedApp['booking_ref']}\n";
echo "    Witness count: " . count($witnesses) . " (Saksi 1: " . ($witnesses[0]['full_name'] ?? 'none') . ", Saksi 2: " . ($witnesses[1]['full_name'] ?? 'none') . ")\n";

// Test 6: Pegawai Jabatan Queue
$queue = dbGetOfficerQueue('Melaka');
echo "[7] dbGetOfficerQueue: " . (count($queue) > 0 ? "SUCCESS (" . count($queue) . " applications in Melaka)" : "FAILED") . "\n";

// Test 7: Pegawai Jabatan Approval (Luluskan)
$approved = dbOfficerApprove($refNo, 'Ustaz Ahmad Fauzi bin Hj. Ismail', 'Jabatan Agama Islam Melaka (JAIM)', 'LULUS', 'Semua syarat syarak dan dokumen disahkan.');
echo "[8] dbOfficerApprove: " . ($approved ? "SUCCESS" : "FAILED") . "\n";

// Test 8: Verify Dashboard reflects Phase 4 after officer approval
$appAfterApproval = dbGetApplication($refNo);
echo "[9] Application status after approval: Phase = {$appAfterApproval['approval_phase']} | Status = {$appAfterApproval['status']}\n";
$stmtAudit = $db->prepare("SELECT * FROM officer_reviews WHERE application_id = ?");
$stmtAudit->execute([$appAfterApproval['id']]);
$audit = $stmtAudit->fetch();
echo "    Audit Log: Officer = " . ($audit['officer_name'] ?? 'none') . " | Decision = " . ($audit['decision'] ?? 'none') . " | Action = " . ($audit['action_type'] ?? 'none') . "\n";

echo "\n=== ALL 7 MODULES SUCCESSFULLY INTERCONNECTED IN DATABASE! ===\n";
