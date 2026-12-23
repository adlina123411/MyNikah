<?php
if (session_status() === PHP_SESSION_NONE) {
    @session_start();
}

require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/includes/officer_auth.php';

// Wajib sah log masuk sebagai pegawai & kunci kepada negeri bidang kuasa sahaja
$auth = requireOfficerJurisdiction('SPPIM');
$selected_state = $auth['state'];
$officer_name = $auth['name'];
$officer_role = 'Pegawai Pemeriksa Perkahwinan & Pendaftar Kanan (' . $selected_state . ')';
$officer_dept = $auth['dept'];
$access_denied_notice = !empty($auth['denied']);

// 11 SPPIM States labels
$sppim_states = [
    'Melaka' => 'Melaka (JAIM)',
    'Selangor' => 'Selangor (JAIS)',
    'Negeri Sembilan' => 'Negeri Sembilan (JHEIANS)',
    'Perak' => 'Perak (JAIPK)',
    'Kedah' => 'Kedah (JAIK)',
    'Perlis' => 'Perlis (JAIPS)',
    'Terengganu' => 'Terengganu (JHEAT)',
    'Johor' => 'Johor (JAINJ)',
    'Kuala Lumpur' => 'W.P Kuala Lumpur (JAWI)',
    'Putrajaya' => 'W.P Putrajaya (JAWI)',
    'Labuan' => 'W.P Labuan (JAWI)'
];

// 11 SPPIM Applicant Queue Data
$raw_sppim_queue = [
    [
        'id' => 1,
        'ref' => 'MNK-2025-04821',
        'state' => 'Melaka',
        'agency' => 'JAIM (Melaka Tengah)',
        'groom_name' => 'MUHAMMAD ADLII BIN MOHD NIZAM',
        'groom_ic' => '020725-04-0041',
        'bride_name' => 'NUR FARIZAH NATASYA BINTI HAMZAH',
        'bride_ic' => '021128-01-2012',
        'kariah' => 'Masjid Padang Sebang, Alor Gajah',
        'akad_date' => '04 April 2025',
        'fee_status' => 'RM 70.00 (Lulus FPX)',
        'docs_status' => '35 / 35 Dokumen Sedia',
        'status' => $_SESSION['app_status_1'] ?? (!empty($_SESSION['app_verified_MNK']) ? 'Approved' : 'Pending')
    ],
    [
        'id' => 2,
        'ref' => 'SGR-2025-08192',
        'state' => 'Selangor',
        'agency' => 'JAIS (Petaling)',
        'groom_name' => 'AMIRUL HAKIM BIN ROSLAN',
        'groom_ic' => '990514-10-5891',
        'bride_name' => 'SITI NURHALIZA BINTI ZULKIFLI',
        'bride_ic' => '010822-10-6102',
        'kariah' => 'Masjid Sultan Salahuddin Abdul Aziz Shah, Shah Alam',
        'akad_date' => '12 April 2025',
        'fee_status' => 'RM 70.00 (Lulus FPX)',
        'docs_status' => '35 / 35 Dokumen Sedia',
        'status' => $_SESSION['app_status_2'] ?? 'Pending'
    ],
    [
        'id' => 3,
        'ref' => 'KUL-2025-03714',
        'state' => 'Kuala Lumpur',
        'agency' => 'JAWI (Segambut)',
        'groom_name' => 'FARHAN DANIEL BIN KAMARUDIN',
        'groom_ic' => '970311-14-5231',
        'bride_name' => 'AISYAH BINTI MOHD NOOR',
        'bride_ic' => '990615-14-6088',
        'kariah' => 'Masjid Wilayah Persekutuan, Jalan Duta',
        'akad_date' => '18 April 2025',
        'fee_status' => 'RM 30.00 (Lulus FPX)',
        'docs_status' => '35 / 35 Dokumen Sedia',
        'status' => $_SESSION['app_status_3'] ?? 'Pending'
    ],
    [
        'id' => 4,
        'ref' => 'JHR-2025-09241',
        'state' => 'Johor',
        'agency' => 'JAINJ (Johor Bahru)',
        'groom_name' => 'LUQMAN HAKIM BIN ISMAIL',
        'groom_ic' => '981204-01-5743',
        'bride_name' => 'NUR ANIS BINTI AZMAN',
        'bride_ic' => '000418-01-6294',
        'kariah' => 'Masjid Sultan Abu Bakar, Johor Bahru',
        'akad_date' => '25 April 2025',
        'fee_status' => 'RM 70.00 (Lulus FPX)',
        'docs_status' => '35 / 35 Dokumen Sedia',
        'status' => $_SESSION['app_status_4'] ?? 'Pending'
    ],
    [
        'id' => 5,
        'ref' => 'PRK-2025-01588',
        'state' => 'Perak',
        'agency' => 'JAIPk (Kuala Kangsar)',
        'groom_name' => 'KHAIRUL ANUAR BIN MOHD ZAIN',
        'groom_ic' => '960918-08-5117',
        'bride_name' => 'FATIN NABILAH BINTI RAZAK',
        'bride_ic' => '980725-08-6032',
        'kariah' => 'Masjid Ubudiah, Kuala Kangsar',
        'akad_date' => '02 Mei 2025',
        'fee_status' => 'RM 70.00 (Lulus FPX)',
        'docs_status' => '35 / 35 Dokumen Sedia',
        'status' => $_SESSION['app_status_5'] ?? 'Pending'
    ],
    [
        'id' => 6,
        'ref' => 'NSN-2025-04671',
        'state' => 'Negeri Sembilan',
        'agency' => 'JHEAINS (Seremban)',
        'groom_name' => 'MUHAMMAD HAZIQ BIN SHUKOR',
        'groom_ic' => '971109-05-5629',
        'bride_name' => 'NURUL AIN BINTI JAAFAR',
        'bride_ic' => '990302-05-6418',
        'kariah' => 'Masjid Negeri, Seremban',
        'akad_date' => '09 Mei 2025',
        'fee_status' => 'RM 70.00 (Lulus FPX)',
        'docs_status' => '35 / 35 Dokumen Sedia',
        'status' => $_SESSION['app_status_6'] ?? 'Pending'
    ],
    [
        'id' => 7,
        'ref' => 'KDH-2025-02844',
        'state' => 'Kedah',
        'agency' => 'JAIK (Kota Setar)',
        'groom_name' => 'SYAFIQ AKMAL BIN HASHIM',
        'groom_ic' => '980612-02-5341',
        'bride_name' => 'NUR DIANA BINTI MANSOR',
        'bride_ic' => '000918-02-6120',
        'kariah' => 'Masjid Zahir, Alor Setar',
        'akad_date' => '16 Mei 2025',
        'fee_status' => 'RM 70.00 (Lulus FPX)',
        'docs_status' => '35 / 35 Dokumen Sedia',
        'status' => $_SESSION['app_status_7'] ?? 'Pending'
    ],
    [
        'id' => 8,
        'ref' => 'TRG-2025-06122',
        'state' => 'Terengganu',
        'agency' => 'JHEAT (Kuala Terengganu)',
        'groom_name' => 'AHMAD DANISH BIN ZULKEFLI',
        'groom_ic' => '970824-11-5409',
        'bride_name' => 'WAN NURUL HUDA BINTI WAN LATIF',
        'bride_ic' => '990115-11-6388',
        'kariah' => 'Masjid Kristal, Wan Man, Kuala Terengganu',
        'akad_date' => '23 Mei 2025',
        'fee_status' => 'RM 70.00 (Lulus FPX)',
        'docs_status' => '35 / 35 Dokumen Sedia',
        'status' => $_SESSION['app_status_8'] ?? 'Pending'
    ],
    [
        'id' => 9,
        'ref' => 'PLS-2025-01045',
        'state' => 'Perlis',
        'agency' => 'JAIPs (Kangar)',
        'groom_name' => 'MOHD ALIFF BIN BASIR',
        'groom_ic' => '960430-09-5021',
        'bride_name' => 'SITI HAJAR BINTI SALLEH',
        'bride_ic' => '981112-09-5990',
        'kariah' => 'Masjid Alwi, Kangar, Perlis',
        'akad_date' => '30 Mei 2025',
        'fee_status' => 'RM 30.00 (Lulus FPX)',
        'docs_status' => '35 / 35 Dokumen Sedia',
        'status' => $_SESSION['app_status_9'] ?? 'Pending'
    ],
    [
        'id' => 10,
        'ref' => 'PJY-2025-01933',
        'state' => 'Putrajaya',
        'agency' => 'JAWI (Putrajaya)',
        'groom_name' => 'ZULKIFLI BIN ABDUL RAHMAN',
        'groom_ic' => '950218-16-5227',
        'bride_name' => 'NUR SYAZWANI BINTI AZIZ',
        'bride_ic' => '970704-16-6012',
        'kariah' => 'Masjid Tuanku Mizan Zainal Abidin (Besi), Presint 3',
        'akad_date' => '06 Jun 2025',
        'fee_status' => 'RM 70.00 (Lulus FPX)',
        'docs_status' => '35 / 35 Dokumen Sedia',
        'status' => $_SESSION['app_status_10'] ?? 'Pending'
    ],
    [
        'id' => 11,
        'ref' => 'LBN-2025-00872',
        'state' => 'Labuan',
        'agency' => 'JAWI (Labuan)',
        'groom_name' => 'MOHD SHAHRIZAL BIN JAAFAR',
        'groom_ic' => '960814-15-5115',
        'bride_name' => 'DAYANG SUHANA BINTI AWANG BESAR',
        'bride_ic' => '981005-15-6204',
        'kariah' => 'Masjid Jamek An-Nur, W.P. Labuan',
        'akad_date' => '13 Jun 2025',
        'fee_status' => 'RM 70.00 (Lulus FPX)',
        'docs_status' => '35 / 35 Dokumen Sedia',
        'status' => $_SESSION['app_status_11'] ?? 'Pending'
    ]
];

// Handle Verification Action (Terhad kepada $selected_state Sahaja)
$success_msg = '';
$error_msg = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    
    // Bulk Approve All Applicants for THIS State Only
    if ($action === 'bulk_approve') {
        foreach ($raw_sppim_queue as $rApp) {
            if (strcasecmp($rApp['state'], $selected_state) === 0) {
                $_SESSION['app_status_' . $rApp['id']] = 'Approved';
                if ($rApp['ref'] === 'MNK-2025-04821') {
                    $_SESSION['app_verified_MNK'] = true;
                    $_SESSION['ic_verified_groom'] = true;
                    $_SESSION['ic_verified_bride'] = true;
                    $_SESSION['ic_verified_wali'] = true;
                    $_SESSION['approval_phase'] = 4;
                }
            }
        }

        dbOfficerBulkApprove($officer_name, $officer_dept, $selected_state);
        dbApproveAllUploadedDocs($officer_name, $selected_state);
        $success_msg = "Semua permohonan dan dokumen sokongan bagi negeri $selected_state telah berjaya DILULUSKAN oleh Pegawai Pentadbiran ($officer_name)!";
    } 
    // Single Applicant Approve (verify state ownership)
    elseif ($action === 'approve_single') {
        $appId = (int)($_POST['app_id'] ?? 0);
        $appRef = $_POST['app_ref'] ?? 'Permohonan';
        $owned = false;
        foreach ($raw_sppim_queue as $rApp) {
            if ((int)$rApp['id'] === $appId && strcasecmp($rApp['state'], $selected_state) === 0) {
                $owned = true;
                break;
            }
        }
        // Check DB record if not in static demo list
        if (!$owned && function_exists('dbGetOfficerQueue')) {
            foreach (dbGetOfficerQueue($selected_state) as $dbItem) {
                if ((int)$dbItem['id'] === $appId || strcasecmp($dbItem['reference_no'], $appRef) === 0) {
                    $owned = true;
                    break;
                }
            }
        }

        if ($owned) {
            $_SESSION['app_status_' . $appId] = 'Approved';
            if ($appRef === 'MNK-2025-04821' && strcasecmp($selected_state, 'Melaka') === 0) {
                $_SESSION['app_verified_MNK'] = true;
                $_SESSION['ic_verified_groom'] = true;
                $_SESSION['ic_verified_bride'] = true;
                $_SESSION['ic_verified_wali'] = true;
                $_SESSION['approval_phase'] = 4;
            }
            dbApproveAllUploadedDocs($officer_name, $selected_state);
            dbOfficerApprove($appRef ?: $appId, $officer_name, $officer_dept, 'LULUS', "Disahkan dan diluluskan oleh $officer_name ($selected_state)");
            $success_msg = "Permohonan $appRef ($selected_state) telah berjaya disahkan dan DILULUSKAN oleh Pegawai Pentadbiran!";
        } else {
            $error_msg = "Akses ditolak: Permohonan tersebut tidak berada di bawah bidang kuasa negeri $selected_state.";
        }
    }
    // Deep verification form submission
    elseif ($action === 'verify_application') {
        $targetAppId = (int)($_POST['target_app_id'] ?? 1);
        $targetAppRef = trim((string)($_POST['target_app_ref'] ?? 'MNK-2025-04821'));
        $_SESSION['app_status_' . $targetAppId] = 'Approved';
        if ($targetAppRef === 'MNK-2025-04821' && strcasecmp($selected_state, 'Melaka') === 0) {
            $_SESSION['app_verified_MNK'] = true;
            $_SESSION['ic_verified_groom'] = true;
            $_SESSION['ic_verified_bride'] = true;
            $_SESSION['ic_verified_wali'] = true;
            $_SESSION['approval_phase'] = 4;
        }

        dbApproveAllUploadedDocs($officer_name, $selected_state);
        $notes = $_POST['officer_remarks'] ?? "Semua maklumat MyKad dan dokumen sokongan SPPIM telah disahkan mematuhi Enakmen Keluarga Islam Negeri $selected_state.";
        dbOfficerApprove($targetAppRef, $officer_name, $officer_dept, 'LULUS', $notes);
        $success_msg = "Permohonan No. $targetAppRef ($selected_state) serta fail dokumen sokongan negeri ini telah berjaya DISAHKAN dan LULUS untuk Fasa 4!";
    } 
    // Approve All Uploaded Supporting Documents (State Scoped)
    elseif ($action === 'approve_all_docs') {
        dbApproveAllUploadedDocs($officer_name, $selected_state);
        $success_msg = "Semua dokumen sokongan permohonan bagi negeri $selected_state telah berjaya disemak dan DILULUSKAN oleh $officer_name!";
    }
    // Update Specific Supporting Document Status (State Scoped)
    elseif ($action === 'update_doc_status') {
        $docId = $_POST['doc_id'] ?? '';
        $docStatus = $_POST['doc_status'] ?? 'Approved'; // 'Approved' or 'Rejected'
        $docRemarks = $_POST['doc_remarks'] ?? (($docStatus === 'Approved') ? "Disahkan sah dan lengkap oleh $officer_name ($selected_state)" : "Dokumen ditolak. Sila muat naik semula salinan yang jelas dan disahkan.");
        if ($docId) {
            $ok = dbUpdateDocApproval($docId, $docStatus, $officer_name, $docRemarks, $selected_state);
            if ($ok) {
                $success_msg = ($docStatus === 'Approved')
                    ? "Dokumen sokongan ($docId) negeri $selected_state telah DILULUSKAN oleh Pegawai Pentadbiran!"
                    : "Dokumen sokongan ($docId) negeri $selected_state telah DITOLAK. Pemohon diminta memuat naik semula.";
            } else {
                $error_msg = "Akses ditolak: Dokumen ($docId) bukan di bawah bidang kuasa negeri $selected_state.";
            }
        }
    }
    // Reset status for testing (State Scoped)
    elseif ($action === 'reset_queue') {
        foreach ($raw_sppim_queue as $rApp) {
            if (strcasecmp($rApp['state'], $selected_state) === 0) {
                unset($_SESSION['app_status_' . $rApp['id']]);
            }
        }
        if (strcasecmp($selected_state, 'Melaka') === 0) {
            unset($_SESSION['app_verified_MNK']);
            unset($_SESSION['ic_verified_groom']);
            unset($_SESSION['ic_verified_bride']);
            unset($_SESSION['ic_verified_wali']);
            $_SESSION['approval_phase'] = 3;
        }

        if (function_exists('dbResetUploadedDocsByState')) {
            dbResetUploadedDocsByState($selected_state);
        }
        $success_msg = "Status permohonan dan dokumen sokongan bagi negeri $selected_state telah dikembalikan ke status Menunggu Kelulusan.";
    }
}

// Check database for active applications
$dbQueue = dbGetOfficerQueue($selected_state);
$dbRefs = [];
if (!empty($dbQueue)) {
    foreach ($dbQueue as $dbRow) {
        $dbRefs[$dbRow['reference_no']] = $dbRow;
    }
}

// Update raw queue items with DB state if present
foreach ($raw_sppim_queue as &$rItem) {
    if (isset($dbRefs[$rItem['ref']])) {
        $dbRow = $dbRefs[$rItem['ref']];
        if ($dbRow['approval_phase'] >= 4 || $dbRow['status'] === 'LULUS') {
            $rItem['status'] = 'Approved';
            $_SESSION['app_status_' . $rItem['id']] = 'Approved';
        }
        if (!empty($dbRow['groom_name'])) $rItem['groom_name'] = $dbRow['groom_name'];
        if (!empty($dbRow['groom_ic'])) $rItem['groom_ic'] = $dbRow['groom_ic'];
        if (!empty($dbRow['bride_name'])) $rItem['bride_name'] = $dbRow['bride_name'];
        if (!empty($dbRow['bride_ic'])) $rItem['bride_ic'] = $dbRow['bride_ic'];
        if (!empty($dbRow['kariah'])) $rItem['kariah'] = $dbRow['kariah'];
        unset($dbRefs[$rItem['ref']]);
    }
}
unset($rItem);

// Prepend any newly registered user application from DB that isn't in raw queue
$extraQueue = [];
$nextId = 100;
foreach ($dbRefs as $unmatchedRef => $dbRow) {
    $nextId++;
    $extraQueue[] = [
        'id' => $dbRow['id'] ?? $nextId,
        'ref' => $dbRow['reference_no'],
        'state' => $dbRow['state'] ?? 'Melaka',
        'agency' => ($dbRow['state'] ?? 'Melaka') . ' (Jabatan Agama Islam)',
        'groom_name' => $dbRow['groom_name'] ?: 'Pemohon Baru',
        'groom_ic' => $dbRow['groom_ic'] ?: '-',
        'bride_name' => $dbRow['bride_name'] ?: 'Pasangan Pengantin',
        'bride_ic' => $dbRow['bride_ic'] ?: '-',
        'kariah' => $dbRow['kariah'] ?: 'Kariah Masjid',
        'akad_date' => !empty($dbRow['akad_date']) ? date('d F Y', strtotime($dbRow['akad_date'])) : 'Akan Ditetapkan',
        'fee_status' => ($dbRow['payment_status'] === 'SELESAI' || $dbRow['fee_amount'] > 0) ? 'RM ' . number_format($dbRow['fee_amount'] ?: 70, 2) . ' (Lulus FPX)' : 'RM 70.00 (Lulus FPX)',
        'docs_status' => '35 / 35 Dokumen Sedia',
        'status' => ($dbRow['approval_phase'] >= 4 || $dbRow['status'] === 'LULUS' || ($_SESSION['app_status_' . $dbRow['id']] ?? '') === 'Approved') ? 'Approved' : 'Pending'
    ];
}

$combined_queue = array_merge($extraQueue, $raw_sppim_queue);

// Refresh queue statuses after post
$sppim_queue = [];
$total_pending = 0;
$total_approved = 0;

foreach ($combined_queue as $item) {
    // Filter strictly by logged-in officer's state
    if (strcasecmp($item['state'], $selected_state) !== 0) {
        continue;
    }

    $item_id = $item['id'];
    $cur_status = $_SESSION['app_status_' . $item_id] ?? ($item['status'] ?? 'Pending');
    if ($item['ref'] === 'MNK-2025-04821' && isset($_SESSION['app_verified_MNK']) && $_SESSION['app_verified_MNK']) {
        $cur_status = 'Approved';
    }
    $item['status'] = $cur_status;
    
    if ($cur_status === 'Approved') $total_approved++;
    else $total_pending++;

    $sppim_queue[] = $item;
}

$primaryApp = $sppim_queue[0] ?? [
    'id' => 0,
    'ref' => '-',
    'state' => $selected_state,
    'agency' => $sppim_states[$selected_state] ?? $selected_state,
    'groom_name' => 'Tiada Rekod Aktif',
    'groom_ic' => '-',
    'bride_name' => 'Tiada Rekod Aktif',
    'bride_ic' => '-',
    'kariah' => 'Kariah ' . $selected_state,
    'akad_date' => '-',
    'fee_status' => 'RM 70.00',
    'status' => 'Pending'
];
$is_verified = (($primaryApp['status'] ?? 'Pending') === 'Approved');
?>
<!DOCTYPE html>
<html lang="ms" class="scroll-smooth">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Portal Pegawai Pentadbiran SPPIM (11 Negeri) • MyNikah</title>

    <!-- Google Fonts -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@300;400;500;600;700;800&family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">

    <!-- FontAwesome 6 -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css" crossorigin="anonymous" referrerpolicy="no-referrer" />

    <!-- Tailwind CSS (Play CDN) -->
    <script src="https://cdn.tailwindcss.com"></script>
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    fontFamily: {
                        sans: ['"Plus Jakarta Sans"', 'Inter', 'sans-serif'],
                    }
                }
            }
        }
    </script>

    <style>
        body {
            font-family: 'Plus Jakarta Sans', sans-serif;
            background-color: #f8fafc;
        }
        .bg-figma-pattern {
            background-color: #f8fafc;
            background-image: radial-gradient(#cbd5e1 1px, transparent 1px);
            background-size: 18px 18px;
        }
    </style>
</head>
<body class="bg-figma-pattern min-h-screen text-slate-800 antialiased flex flex-col">

    <!-- ============================================================== -->
    <!-- UNIVERSAL OFFICER STATE SWITCHER HEADER BAR                     -->
    <!-- ============================================================== -->
    <header class="bg-[#0b172a] text-white border-b border-slate-800 sticky top-0 z-50 px-4 sm:px-6 py-3 shadow-md">
        <div class="max-w-7xl mx-auto flex flex-col md:flex-row items-start md:items-center justify-between gap-3">
            
            <!-- Branding & Exclusive State Jurisdiction Badge -->
            <div class="flex items-center gap-3 flex-wrap">
                <a href="pegawaiSPPIM.php?negeri=<?= urlencode($selected_state) ?>" class="flex items-center gap-2">
                    <img src="images/MyNikahLogo2.png" alt="MyNikah Logo" class="h-8 w-auto object-contain brightness-0 invert">
                    <span class="bg-blue-600 text-white font-extrabold text-[10px] px-2 py-0.5 rounded tracking-wider uppercase">PORTAL PEGAWAI</span>
                </a>

                <div class="h-5 w-px bg-slate-700 hidden sm:block"></div>

                <!-- EXCLUSIVE STATE LOCK BADGE (NO CROSS-STATE SWITCHING) -->
                <div class="flex items-center gap-2 text-xs">
                    <span class="inline-flex items-center gap-1.5 bg-slate-900 border border-blue-500/50 text-blue-300 font-bold text-xs rounded-xl px-3 py-1.5 shadow-inner">
                        <i class="fa-solid fa-lock text-blue-400 text-[10px]"></i>
                        <span>Bidang Kuasa: <?= htmlspecialchars($sppim_states[$selected_state] ?? $selected_state) ?></span>
                    </span>
                </div>
            </div>

            <!-- Officer Profile & Logout -->
            <div class="flex items-center gap-3 self-end md:self-auto">
                <div class="flex items-center gap-2.5 text-xs">
                    <div class="w-8 h-8 rounded-full bg-blue-600 text-white font-bold flex items-center justify-center text-xs">
                        <i class="fa-solid fa-user-shield"></i>
                    </div>
                    <div class="text-left hidden sm:block">
                        <strong class="text-white block leading-tight"><?= htmlspecialchars($officer_name) ?></strong>
                        <span class="text-[10px] text-blue-400 block"><?= htmlspecialchars($officer_dept) ?></span>
                    </div>
                </div>

                <a href="login.php?logout=1&role=pegawai" class="bg-slate-800 hover:bg-red-600 text-slate-300 hover:text-white font-bold text-xs px-3 py-1.5 rounded-xl transition flex items-center gap-1.5 shadow-2xs" title="Log Keluar">
                    <i class="fa-solid fa-arrow-right-from-bracket"></i>
                    <span class="hidden sm:inline">Log Keluar</span>
                </a>
            </div>

        </div>
    </header>


    <!-- ============================================================== -->
    <!-- PORTAL SUB-HEADER (EXCLUSIVE STATE JURISDICTION)               -->
    <!-- ============================================================== -->
    <section class="bg-white border-b border-slate-200/90 shadow-2xs">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 py-4 space-y-3">
            
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                <div>
                    <div class="flex items-center gap-2 flex-wrap">
                        <h1 class="text-lg sm:text-xl font-extrabold text-slate-900 tracking-tight">
                            Portal Pengesahan & Kelulusan Pegawai Pentadbiran (<?= htmlspecialchars($selected_state) ?>)
                        </h1>
                        <span class="bg-blue-50 text-blue-700 border border-blue-200 font-extrabold text-[10px] px-2.5 py-0.5 rounded-full">
                            Akses Eksklusif Negeri
                        </span>
                    </div>
                    <p class="text-xs text-slate-500 mt-0.5">
                        Senarai Semak & Pengesahan Permohonan Perkahwinan Khusus Bagi Negeri <strong><?= htmlspecialchars($selected_state) ?></strong> Sahaja (SPPIM)
                    </p>
                </div>

                <!-- State Badge & Reset Button -->
                <div class="flex items-center gap-2 self-start sm:self-auto flex-wrap">
                    <form action="pegawaiSPPIM.php?negeri=<?= urlencode($selected_state) ?>" method="POST" class="inline">
                        <input type="hidden" name="action" value="reset_queue">
                        <button type="submit" class="bg-slate-100 hover:bg-slate-200 text-slate-600 font-bold text-xs px-3 py-1.5 rounded-xl border border-slate-200 transition flex items-center gap-1.5" title="Set semula status negeri ini untuk ujian">
                            <i class="fa-solid fa-rotate-left text-xs"></i>
                            <span>Set Semula Ujian</span>
                        </button>
                    </form>

                    <span class="bg-slate-100 text-slate-700 font-extrabold text-xs px-3 py-1.5 rounded-xl border border-slate-200 flex items-center gap-2">
                        <i class="fa-solid fa-shield-halved text-blue-600"></i>
                        <span>Negeri Sah: <strong><?= htmlspecialchars($sppim_states[$selected_state] ?? $selected_state) ?></strong></span>
                    </span>
                </div>
            </div>

        </div>
    </section>


    <!-- ============================================================== -->
    <!-- MAIN CONTENT AREA                                              -->
    <!-- ============================================================== -->
    <main class="max-w-7xl mx-auto px-4 sm:px-6 py-6 space-y-6 flex-1 w-full">
        
        <?php if (!empty($access_denied_notice)): ?>
        <div class="bg-rose-50 border border-rose-200 rounded-2xl p-4 text-rose-800 text-xs font-bold flex items-center justify-between gap-3 shadow-xs">
            <div class="flex items-center gap-2.5">
                <i class="fa-solid fa-shield-exclamation text-rose-600 text-base"></i>
                <span>Akses ke negeri lain disekat. Akaun pegawai anda hanya dibenarkan menyemak dokumen bagi negeri <strong><?= htmlspecialchars($selected_state) ?></strong> sahaja.</span>
            </div>
            <button type="button" onclick="this.parentElement.remove()" class="text-rose-600 hover:text-rose-900">
                <i class="fa-solid fa-xmark"></i>
            </button>
        </div>
        <?php endif; ?>

        <?php if (!empty($error_msg)): ?>
        <div class="bg-rose-50 border border-rose-200 rounded-2xl p-4 text-rose-800 text-xs font-bold flex items-center justify-between gap-3 shadow-xs">
            <div class="flex items-center gap-2.5">
                <i class="fa-solid fa-circle-exclamation text-rose-600 text-base"></i>
                <span><?= htmlspecialchars($error_msg) ?></span>
            </div>
            <button type="button" onclick="this.parentElement.remove()" class="text-rose-600 hover:text-rose-900">
                <i class="fa-solid fa-xmark"></i>
            </button>
        </div>
        <?php endif; ?>

        <?php if (!empty($success_msg)): ?>
        <div class="bg-emerald-50 border border-emerald-200 rounded-2xl p-4 text-emerald-800 text-xs font-bold flex items-center justify-between gap-3 shadow-xs">
            <div class="flex items-center gap-2.5">
                <i class="fa-solid fa-circle-check text-emerald-600 text-base"></i>
                <span><?= htmlspecialchars($success_msg) ?></span>
            </div>
            <button type="button" onclick="this.parentElement.remove()" class="text-emerald-600 hover:text-emerald-900">
                <i class="fa-solid fa-xmark"></i>
            </button>
        </div>
        <?php endif; ?>

        <!-- STATISTICS CARDS (4 Counters - Scoped to State) -->
        <div class="grid grid-cols-2 lg:grid-cols-4 gap-4">
            
            <div class="bg-white p-4 rounded-2xl border border-slate-200 shadow-2xs space-y-1">
                <div class="flex items-center justify-between text-slate-400 text-xs font-bold">
                    <span>JUMLAH PERMOHONAN</span>
                    <i class="fa-solid fa-folder-open text-blue-600"></i>
                </div>
                <strong class="text-2xl font-extrabold text-slate-900 block"><?= count($sppim_queue) ?></strong>
                <span class="text-[10px] text-slate-500 font-medium">Permohonan Negeri <?= htmlspecialchars($selected_state) ?></span>
            </div>

            <div class="bg-white p-4 rounded-2xl border border-slate-200 shadow-2xs space-y-1">
                <div class="flex items-center justify-between text-amber-600 text-xs font-bold">
                    <span>MENUNGGU KELULUSAN</span>
                    <i class="fa-solid fa-clock-rotate-left text-amber-500"></i>
                </div>
                <strong class="text-2xl font-extrabold text-amber-600 block"><?= $total_pending ?></strong>
                <span class="text-[10px] text-amber-700 font-medium">Perlu Pengesahan Pegawai Tadbir</span>
            </div>

            <div class="bg-white p-4 rounded-2xl border border-slate-200 shadow-2xs space-y-1">
                <div class="flex items-center justify-between text-emerald-600 text-xs font-bold">
                    <span>LULUS / DISAHKAN</span>
                    <i class="fa-solid fa-circle-check text-emerald-500"></i>
                </div>
                <strong class="text-2xl font-extrabold text-emerald-600 block"><?= $total_approved ?></strong>
                <span class="text-[10px] text-emerald-700 font-medium">Surat Kebenaran Borang 4 Dijana</span>
            </div>

            <div class="bg-white p-4 rounded-2xl border border-slate-200 shadow-2xs space-y-1">
                <div class="flex items-center justify-between text-purple-600 text-xs font-bold">
                    <span>SESI TEMU DUGA KARIAH</span>
                    <i class="fa-solid fa-calendar-check text-purple-500"></i>
                </div>
                <strong class="text-2xl font-extrabold text-purple-600 block"><?= count($sppim_queue) ?></strong>
                <span class="text-[10px] text-purple-700 font-medium">Slot Ditetapkan Bersama Jurunikah</span>
            </div>

        </div>


        <!-- ========================================================== -->
        <!-- QUEUE TABLE: SENARAI PERMOHONAN MENUNGGU KELULUSAN PEGAWAI -->
        <!-- ========================================================== -->
        <div class="bg-white rounded-3xl border border-slate-200/90 shadow-md overflow-hidden space-y-4">
            
            <!-- Table Header Bar -->
            <div class="p-5 sm:p-6 border-b border-slate-100 flex flex-col md:flex-row md:items-center justify-between gap-4 bg-slate-50/50">
                <div>
                    <div class="flex items-center gap-2">
                        <i class="fa-solid fa-list-check text-blue-600 text-lg"></i>
                        <h2 class="text-base sm:text-lg font-extrabold text-slate-900 tracking-tight">
                            Senarai Permohonan Menunggu Kelulusan Pegawai Pentadbiran (SPPIM)
                        </h2>
                    </div>
                    <p class="text-xs text-slate-500 mt-0.5">
                        Pegawai Pentadbiran boleh menyemak butiran setiap permohonan atau meluluskan kesemua permohonan secara pukal.
                    </p>
                </div>

                <!-- Master Bulk Actions -->
                <div class="flex items-center gap-2.5 flex-wrap">
                    
                    <!-- Search Input -->
                    <div class="relative">
                        <i class="fa-solid fa-magnifying-glass absolute left-3 top-2.5 text-slate-400 text-xs"></i>
                        <input type="text" id="inputQueueSearch" onkeyup="filterQueueTable()" placeholder="Cari nama / MyKad / No. Rujukan..." class="bg-white border border-slate-300 rounded-xl pl-8 pr-3 py-1.5 text-xs text-slate-800 placeholder:text-slate-400 focus:outline-hidden focus:ring-2 focus:ring-blue-500 shadow-2xs w-48 sm:w-60">
                    </div>

                    <!-- BULK APPROVE BUTTON -->
                    <form action="pegawaiSPPIM.php?negeri=<?= urlencode($selected_state) ?>" method="POST" onsubmit="return confirm('Adakah anda pasti mahu meluluskan KESEMUA permohonan pemohon di bawah sistem SPPIM secara pukal?');">
                        <input type="hidden" name="action" value="bulk_approve">
                        <button type="submit" class="bg-emerald-600 hover:bg-emerald-700 text-white font-extrabold text-xs px-4 py-2 rounded-xl shadow-md transition flex items-center gap-2 active:scale-95">
                            <i class="fa-solid fa-check-double text-xs"></i>
                            <span>Luluskan Semua (Pukal)</span>
                        </button>
                    </form>

                </div>
            </div>

            <!-- Responsive Table -->
            <div class="overflow-x-auto">
                <table class="w-full text-left text-xs" id="tableQueueSPPIM">
                    <thead class="bg-slate-100 text-[10px] font-extrabold uppercase text-slate-600 tracking-wider border-y border-slate-200">
                        <tr>
                            <th class="py-3 px-4 w-12 text-center">Bil</th>
                            <th class="py-3 px-4">No. Rujukan & Negeri</th>
                            <th class="py-3 px-4">Pasangan Pemohon & MyKad</th>
                            <th class="py-3 px-4">Cadangan Akad & Kariah</th>
                            <th class="py-3 px-4">Semakan Fi (Kew. 38)</th>
                            <th class="py-3 px-4">Dokumen Sokongan</th>
                            <th class="py-3 px-4 text-center">Status Kelulusan</th>
                            <th class="py-3 px-4 text-right">Tindakan Pegawai</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100" id="queueTableBody">
                        <?php if (empty($sppim_queue)): ?>
                        <tr>
                            <td colspan="8" class="text-center py-8 text-slate-400 text-xs">
                                Tiada permohonan ditemui bagi negeri ini. Sila pilih tab "Semua" untuk melihat kesemua 11 negeri.
                            </td>
                        </tr>
                        <?php else: ?>
                            <?php foreach ($sppim_queue as $idx => $app): ?>
                            <?php $isAppApproved = ($app['status'] === 'Approved'); ?>
                            <tr class="hover:bg-blue-50/30 transition queue-row" data-search="<?= strtolower($app['ref'] . ' ' . $app['groom_name'] . ' ' . $app['groom_ic'] . ' ' . $app['bride_name'] . ' ' . $app['bride_ic'] . ' ' . $app['state']) ?>">
                                
                                <td class="py-3.5 px-4 text-center font-bold text-slate-400">
                                    <?= $idx + 1 ?>
                                </td>

                                <!-- No Rujukan & State -->
                                <td class="py-3.5 px-4">
                                    <strong class="font-mono text-slate-900 block"><?= htmlspecialchars($app['ref']) ?></strong>
                                    <span class="inline-flex items-center gap-1 text-[10px] font-bold text-blue-700 bg-blue-50 px-2 py-0.5 rounded border border-blue-200/60 mt-0.5">
                                        <?= htmlspecialchars($app['state']) ?>
                                    </span>
                                </td>

                                <!-- Couple Names -->
                                <td class="py-3.5 px-4">
                                    <div class="space-y-0.5">
                                        <div class="flex items-center gap-1.5">
                                            <i class="fa-solid fa-mars text-blue-600 text-[10px]"></i>
                                            <strong class="text-slate-900"><?= htmlspecialchars($app['groom_name']) ?></strong>
                                        </div>
                                        <div class="text-[11px] text-slate-500 font-mono pl-3.5">
                                            MyKad: <?= htmlspecialchars($app['groom_ic']) ?>
                                        </div>
                                        <div class="flex items-center gap-1.5 pt-1">
                                            <i class="fa-solid fa-venus text-pink-600 text-[10px]"></i>
                                            <span class="text-slate-800 font-semibold"><?= htmlspecialchars($app['bride_name']) ?></span>
                                        </div>
                                    </div>
                                </td>

                                <!-- Venue & Date -->
                                <td class="py-3.5 px-4">
                                    <strong class="text-slate-800 block"><?= htmlspecialchars($app['akad_date']) ?></strong>
                                    <span class="text-[11px] text-slate-500 block leading-tight"><?= htmlspecialchars($app['kariah']) ?></span>
                                </td>

                                <!-- Fee Status -->
                                <td class="py-3.5 px-4">
                                    <span class="bg-emerald-50 text-emerald-700 border border-emerald-300 font-bold text-[10px] px-2 py-0.5 rounded-full inline-flex items-center gap-1">
                                        <i class="fa-solid fa-check text-[9px]"></i>
                                        <?= htmlspecialchars($app['fee_status']) ?>
                                    </span>
                                </td>

                                <!-- Docs Checklist -->
                                <td class="py-3.5 px-4">
                                    <span class="bg-slate-100 text-slate-700 text-[10px] font-extrabold px-2 py-0.5 rounded border border-slate-200">
                                        <?= htmlspecialchars($app['docs_status']) ?>
                                    </span>
                                </td>

                                <!-- Status Badge -->
                                <td class="py-3.5 px-4 text-center">
                                    <?php if ($isAppApproved): ?>
                                        <span class="bg-emerald-50 text-emerald-700 border border-emerald-300 font-extrabold text-[10px] px-2.5 py-1 rounded-full inline-flex items-center gap-1 shadow-2xs">
                                            <i class="fa-solid fa-circle-check text-xs"></i>
                                            <span>LULUS & SAH</span>
                                        </span>
                                    <?php else: ?>
                                        <span class="bg-amber-50 text-amber-800 border border-amber-300 font-extrabold text-[10px] px-2.5 py-1 rounded-full inline-flex items-center gap-1 shadow-2xs">
                                            <span class="w-1.5 h-1.5 rounded-full bg-amber-500 animate-pulse"></span>
                                            <span>Menunggu Kelulusan</span>
                                        </span>
                                    <?php endif; ?>
                                </td>

                                <!-- Row Action Buttons -->
                                <td class="py-3.5 px-4 text-right">
                                    <div class="flex items-center justify-end gap-1.5 flex-wrap">
                                        
                                        <!-- Review Details button -->
                                        <a href="#semakanTerperinci" onclick="highlightApplicant('<?= htmlspecialchars($app['ref']) ?>')" class="px-2.5 py-1.5 bg-slate-100 hover:bg-slate-200 text-slate-700 font-bold text-[11px] rounded-lg transition" title="Semak butiran lengkap">
                                            Semak
                                        </a>

                                        <!-- Direct Approve Button for Row -->
                                        <?php if (!$isAppApproved): ?>
                                        <form action="pegawaiSPPIM.php?negeri=<?= urlencode($selected_state) ?>" method="POST" class="inline">
                                            <input type="hidden" name="action" value="approve_single">
                                            <input type="hidden" name="app_id" value="<?= $app['id'] ?>">
                                            <input type="hidden" name="app_ref" value="<?= htmlspecialchars($app['ref']) ?>">
                                            <button type="submit" class="px-3 py-1.5 bg-blue-600 hover:bg-blue-700 text-white font-extrabold text-[11px] rounded-lg shadow-2xs transition flex items-center gap-1 active:scale-95">
                                                <i class="fa-solid fa-check text-[10px]"></i>
                                                <span>Luluskan</span>
                                            </button>
                                        </form>
                                        <?php else: ?>
                                        <button type="button" onclick="alert('Mencetak Borang 4 Surat Kebenaran Berkahwin bagi permohonan <?= htmlspecialchars($app['ref']) ?>...')" class="px-3 py-1.5 bg-emerald-600 hover:bg-emerald-700 text-white font-extrabold text-[11px] rounded-lg shadow-2xs transition flex items-center gap-1">
                                            <i class="fa-solid fa-print text-[10px]"></i>
                                            <span>Borang 4</span>
                                        </button>
                                        <?php endif; ?>

                                    </div>
                                </td>

                            </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>

            <!-- Table Footer Summary -->
            <div class="p-4 border-t border-slate-100 bg-slate-50/50 flex flex-col sm:flex-row sm:items-center justify-between gap-2 text-xs text-slate-500">
                <span>Memaparkan <strong><?= count($sppim_queue) ?></strong> permohonan perkahwinan di bawah sistem SPPIM</span>
                <span class="text-blue-600 font-semibold">Semua pengesahan dipautkan dengan pangkalan data JPN & JAKIM</span>
            </div>

        </div>


        <!-- ========================================================== -->
        <!-- APPLICATION VERIFICATION DEEP DIVE (STATE SCOPED)          -->
        <!-- ========================================================== -->
        <div id="semakanTerperinci" class="bg-white rounded-3xl border border-slate-200/90 shadow-md overflow-hidden">
            
            <!-- Card Header -->
            <div class="bg-[#0b172a] text-white p-5 sm:p-6 flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                <div class="space-y-1.5">
                    <div class="flex items-center gap-2.5 flex-wrap">
                        <span class="bg-blue-600 text-white font-mono font-bold text-xs px-2.5 py-0.5 rounded-md">
                            NO. RUJUKAN: <?= htmlspecialchars($primaryApp['ref']) ?>
                        </span>
                        <span class="bg-emerald-500/20 text-emerald-300 border border-emerald-400/40 text-[10px] font-bold px-2 py-0.5 rounded-md">
                            Sistem SPPIM (<?= htmlspecialchars($primaryApp['agency']) ?>)
                        </span>
                        <span class="text-slate-400 text-xs">• Tarikh Akad: <?= htmlspecialchars($primaryApp['akad_date']) ?></span>
                    </div>
                    <h2 class="text-lg sm:text-xl font-extrabold text-white">
                        <?= htmlspecialchars($primaryApp['groom_name']) ?> & <?= htmlspecialchars($primaryApp['bride_name']) ?>
                    </h2>
                    <p class="text-xs text-slate-300">
                        Kariah Cawangan: <?= htmlspecialchars($primaryApp['kariah']) ?> (<?= htmlspecialchars($selected_state) ?>)
                    </p>
                </div>

                <!-- Status Badge -->
                <div>
                    <?php if ($is_verified): ?>
                        <span class="bg-emerald-500 text-white font-extrabold text-xs px-4 py-2 rounded-xl flex items-center gap-2 shadow-md">
                            <i class="fa-solid fa-circle-check"></i>
                            <span>STATUS: PERMOHONAN DISAHKAN & LULUS</span>
                        </span>
                    <?php else: ?>
                        <span class="bg-amber-500 text-slate-900 font-extrabold text-xs px-4 py-2 rounded-xl flex items-center gap-2 shadow-md animate-pulse">
                            <i class="fa-solid fa-clock-rotate-left"></i>
                            <span>STATUS: PERLU PENGESAHAN PEGAWAI</span>
                        </span>
                    <?php endif; ?>
                </div>
            </div>

            <!-- Card Body / Verification Sections -->
            <form action="pegawaiSPPIM.php?negeri=<?= urlencode($selected_state) ?>" method="POST" class="p-6 space-y-6">
                <input type="hidden" name="action" value="verify_application">
                <input type="hidden" name="target_app_id" value="<?= (int)$primaryApp['id'] ?>">
                <input type="hidden" name="target_app_ref" value="<?= htmlspecialchars($primaryApp['ref']) ?>">
                <input type="hidden" id="target_doc_id" name="doc_id" value="">
                <input type="hidden" id="target_doc_status" name="doc_status" value="">

                <!-- SECTION 1: PENGESAHAN NO. KAD PENGENALAN (3 PIHAK) -->
                <div class="space-y-3">
                    <div class="flex items-center justify-between border-b border-slate-100 pb-2">
                        <h3 class="text-xs font-extrabold uppercase tracking-wider text-slate-900 flex items-center gap-2">
                            <i class="fa-solid fa-id-card text-blue-600"></i>
                            <span>1. PENGESAHAN STATUTORI NOMBOR KAD PENGENALAN (MYKAD)</span>
                        </h3>
                        <span class="text-[10px] text-amber-700 bg-amber-50 border border-amber-200 px-2 py-0.5 rounded font-bold">
                            Tindakan Pegawai Diperlukan
                        </span>
                    </div>

                    <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                        
                        <!-- Groom MyKad -->
                        <div class="p-4 rounded-2xl bg-slate-50 border border-slate-200 space-y-2">
                            <div class="flex items-center justify-between">
                                <span class="text-[10px] font-bold text-slate-400 uppercase">PEMOHON (LELAKI)</span>
                                <span class="w-2 h-2 rounded-full <?= $is_verified ? 'bg-emerald-500' : 'bg-amber-500' ?>"></span>
                            </div>
                            <strong class="text-xs font-extrabold text-slate-900 block"><?= htmlspecialchars($primaryApp['groom_name']) ?></strong>
                            <div class="text-xs font-mono font-bold text-blue-700 bg-blue-50/70 p-2 rounded-lg border border-blue-200">
                                <?= htmlspecialchars($primaryApp['groom_ic']) ?>
                            </div>
                            <label class="flex items-center gap-2 text-xs text-slate-700 cursor-pointer pt-1">
                                <input type="checkbox" name="ic_verified_groom" checked class="rounded text-blue-600">
                                <span class="font-bold">Sahkan MyKad Sah (JPN)</span>
                            </label>
                        </div>

                        <!-- Bride MyKad -->
                        <div class="p-4 rounded-2xl bg-slate-50 border border-slate-200 space-y-2">
                            <div class="flex items-center justify-between">
                                <span class="text-[10px] font-bold text-slate-400 uppercase">PASANGAN (PEREMPUAN)</span>
                                <span class="w-2 h-2 rounded-full <?= $is_verified ? 'bg-emerald-500' : 'bg-amber-500' ?>"></span>
                            </div>
                            <strong class="text-xs font-extrabold text-slate-900 block"><?= htmlspecialchars($primaryApp['bride_name']) ?></strong>
                            <div class="text-xs font-mono font-bold text-blue-700 bg-blue-50/70 p-2 rounded-lg border border-blue-200">
                                <?= htmlspecialchars($primaryApp['bride_ic']) ?>
                            </div>
                            <label class="flex items-center gap-2 text-xs text-slate-700 cursor-pointer pt-1">
                                <input type="checkbox" name="ic_verified_bride" checked class="rounded text-blue-600">
                                <span class="font-bold">Sahkan MyKad Sah (JPN)</span>
                            </label>
                        </div>

                        <!-- Wali MyKad -->
                        <div class="p-4 rounded-2xl bg-slate-50 border border-slate-200 space-y-2">
                            <div class="flex items-center justify-between">
                                <span class="text-[10px] font-bold text-slate-400 uppercase">WALI MUJBIR (BAPA)</span>
                                <span class="w-2 h-2 rounded-full <?= $is_verified ? 'bg-emerald-500' : 'bg-amber-500' ?>"></span>
                            </div>
                            <strong class="text-xs font-extrabold text-slate-900 block">HAMZAH BIN JABAR</strong>
                            <div class="text-xs font-mono font-bold text-blue-700 bg-blue-50/70 p-2 rounded-lg border border-blue-200">
                                680711-04-5283
                            </div>
                            <label class="flex items-center gap-2 text-xs text-slate-700 cursor-pointer pt-1">
                                <input type="checkbox" name="ic_verified_wali" checked class="rounded text-blue-600">
                                <span class="font-bold">Sahkan MyKad Sah (JPN)</span>
                            </label>
                        </div>

                    </div>
                </div>

                <!-- SECTION 2: SENARAI SEMAKAN DOKUMEN SOKONGAN SPPIM (KHUSUS NEGERI INI SAHAJA) -->
                <?php
                $liveDocs = function_exists('dbGetUploadedDocuments') ? dbGetUploadedDocuments($selected_state) : [];

                $totalGroomUploaded = 0;
                $countApprovedGroom = 0;
                $totalBrideUploaded = 0;
                $countApprovedBride = 0;
                foreach ($liveDocs as $dItem) {
                    $p = strtoupper(trim((string)($dItem['party'] ?? 'LELAKI')));
                    if ($p === 'PEREMPUAN') {
                        $totalBrideUploaded++;
                        if (($dItem['approval_status'] ?? '') === 'Approved') $countApprovedBride++;
                    } else {
                        $totalGroomUploaded++;
                        if (($dItem['approval_status'] ?? '') === 'Approved') $countApprovedGroom++;
                    }
                }
                ?>
                <div class="space-y-4 pt-4 border-t border-slate-100">
                    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 border-b border-slate-100 pb-3">
                        <div>
                            <h3 class="text-xs sm:text-sm font-extrabold uppercase tracking-wider text-slate-900 flex items-center gap-2">
                                <i class="fa-solid fa-folder-tree text-blue-600"></i>
                                <span>2. SEMAKAN & KELULUSAN DOKUMEN SOKONGAN SPPIM (NEGERI <?= strtoupper(htmlspecialchars($selected_state)) ?>)</span>
                            </h3>
                            <p class="text-[11px] text-slate-500 mt-0.5">
                                Fail dokumen sokongan yang dimuat naik oleh pemohon Negeri <?= htmlspecialchars($selected_state) ?> mestilah disahkan oleh Pegawai Pentadbiran sebelum permohonan diluluskan.
                            </p>
                        </div>
                        <div class="flex items-center gap-2 shrink-0 flex-wrap">
                            <button type="submit" name="action" value="approve_all_docs" class="px-3.5 py-1.5 bg-emerald-600 hover:bg-emerald-700 text-white font-extrabold text-xs rounded-xl shadow-xs transition flex items-center gap-1.5 active:scale-95" title="Sahkan dan luluskan semua dokumen sokongan pemohon & pasangan">
                                <i class="fa-solid fa-check-double text-xs"></i>
                                <span>Luluskan Semua Dokumen Sokongan</span>
                            </button>
                            <a href="dokumenSokongan.php" target="_blank" class="px-3 py-1.5 bg-slate-100 hover:bg-slate-200 text-slate-700 font-bold text-xs rounded-xl border border-slate-300 transition flex items-center gap-1" title="Buka paparan dokumen sokongan pemohon">
                                <i class="fa-solid fa-arrow-up-right-from-square text-[10px]"></i>
                                <span>Portal Pemohon</span>
                            </a>
                        </div>
                    </div>

                    <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
                        
                        <!-- Pihak Lelaki (Dokumen SPPIM Lelaki) -->
                        <div class="p-4 rounded-2xl border border-blue-200 bg-white space-y-3 shadow-2xs">
                            <div class="flex items-center justify-between pb-2 border-b border-slate-100">
                                <strong class="text-xs font-bold text-blue-900 flex items-center gap-1.5">
                                    <i class="fa-solid fa-mars text-blue-600"></i>
                                    Dokumen Pihak Lelaki (Bidang Kuasa <?= htmlspecialchars($selected_state) ?>)
                                </strong>
                                <span class="<?= ($totalGroomUploaded > 0 && $countApprovedGroom === $totalGroomUploaded) ? 'bg-emerald-50 text-emerald-700 border-emerald-300' : 'bg-amber-50 text-amber-800 border-amber-300' ?> border text-[10px] font-extrabold px-2.5 py-0.5 rounded-full">
                                    <?= $countApprovedGroom ?> / <?= $totalGroomUploaded ?> Diluluskan
                                </span>
                            </div>

                            <div class="space-y-2 max-h-80 overflow-y-auto text-xs pr-1">
                                <?= renderOfficerDocCards($liveDocs, $selected_state, 'LELAKI', 'blue') ?>
                            </div>
                        </div>

                        <!-- Pihak Perempuan (Dokumen SPPIM Perempuan) -->
                        <div class="p-4 rounded-2xl border border-pink-200 bg-white space-y-3 shadow-2xs">
                            <div class="flex items-center justify-between pb-2 border-b border-slate-100">
                                <strong class="text-xs font-bold text-pink-900 flex items-center gap-1.5">
                                    <i class="fa-solid fa-venus text-pink-600"></i>
                                    Dokumen Pihak Perempuan (Bidang Kuasa <?= htmlspecialchars($selected_state) ?>)
                                </strong>
                                <span class="<?= ($totalBrideUploaded > 0 && $countApprovedBride === $totalBrideUploaded) ? 'bg-emerald-50 text-emerald-700 border-emerald-300' : 'bg-amber-50 text-amber-800 border-amber-300' ?> border text-[10px] font-extrabold px-2.5 py-0.5 rounded-full">
                                    <?= $countApprovedBride ?> / <?= $totalBrideUploaded ?> Diluluskan
                                </span>
                            </div>

                            <div class="space-y-2 max-h-80 overflow-y-auto text-xs pr-1">
                                <?= renderOfficerDocCards($liveDocs, $selected_state, 'PEREMPUAN', 'pink') ?>
                            </div>
                        </div>

                    </div>
                </div>

                <!-- SECTION 3: BAYARAN FI & TEMU DUGA KARIAH -->
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4 pt-4 border-t border-slate-100">
                    <div class="p-4 rounded-2xl bg-slate-50 border border-slate-200 space-y-1.5 text-xs">
                        <span class="text-[10px] font-extrabold uppercase text-slate-400 block">STATUS BAYARAN RESIT RASMI</span>
                        <div class="flex items-center justify-between">
                            <strong class="text-slate-900 font-extrabold text-sm">Resit Kew. 38: MLK-KEW38-2025-098311</strong>
                            <span class="bg-emerald-50 text-emerald-700 border border-emerald-300 px-2 py-0.5 rounded text-[10px] font-bold">LULUS FPX (RM 70.00)</span>
                        </div>
                        <p class="text-slate-500 text-[11px]">Fi Pendaftaran Borang 2A, Khidmat Pentadbiran Kariah, & Kad Pintar Digital Berbayar.</p>
                    </div>

                    <div class="p-4 rounded-2xl bg-slate-50 border border-slate-200 space-y-1.5 text-xs">
                        <span class="text-[10px] font-extrabold uppercase text-slate-400 block">SLOT TEMU DUGA KARIAH</span>
                        <div class="flex items-center justify-between">
                            <strong class="text-slate-900 font-extrabold text-sm">15 Ogos 2025 • 10:00 Pagi</strong>
                            <span class="bg-blue-50 text-blue-700 border border-blue-300 px-2 py-0.5 rounded text-[10px] font-bold">Balai Islam Padang Sebang</span>
                        </div>
                        <p class="text-slate-500 text-[11px]">Bersama Ustaz Ahmad Fadhil (Jurunikah Kariah) & 2 Orang Saksi Sah.</p>
                    </div>
                </div>

                <!-- SECTION 4: ULASAN & KELULUSAN PEGAWAI -->
                <div class="space-y-3 pt-4 border-t border-slate-100">
                    <label class="text-xs font-extrabold uppercase tracking-wider text-slate-900 block">
                        Ulasan Pegawai Pemeriksa (Catatan Rasmi JAIN):
                    </label>
                    <textarea name="officer_remarks" rows="2" class="w-full bg-white border border-slate-300 rounded-xl p-3 text-xs text-slate-800 focus:outline-hidden focus:ring-2 focus:ring-blue-500"><?= $is_verified ? 'Semua butiran MyKad dan dokumen sokongan SPPIM telah disemak dan disahkan mematuhi Enakmen Keluarga Islam Melaka. Kebenaran Nikah Diluluskan.' : 'Maklumat MyKad pemohon, pasangan dan wali disahkan padan dengan pangkalan data JPN. Menunggu penyerahan dokumen fizikal semasa temuduga kariah.' ?></textarea>

                    <!-- Action Buttons -->
                    <div class="flex items-center justify-end gap-3 pt-2 flex-wrap">
                        <button type="submit" name="action" value="request_update" class="px-4 py-2.5 bg-slate-100 hover:bg-slate-200 text-slate-700 font-bold text-xs rounded-xl transition flex items-center gap-1.5 shadow-2xs">
                            <i class="fa-solid fa-pen-to-square"></i>
                            <span>Minta Pemohon Kemaskini</span>
                        </button>
                        <button type="button" onclick="alert('Mencetak Surat Kebenaran Berkahwin Rasmi (Borang 4 JAIM)...')" class="px-4 py-2.5 bg-white border border-slate-300 hover:bg-slate-50 text-slate-700 font-bold text-xs rounded-xl transition flex items-center gap-1.5 shadow-2xs">
                            <i class="fa-solid fa-print"></i>
                            <span>Cetak Borang 4 (Kebenaran)</span>
                        </button>
                        <button type="submit" name="action" value="verify_application" class="px-6 py-2.5 bg-blue-600 hover:bg-blue-700 text-white font-extrabold text-xs rounded-xl shadow-md transition flex items-center gap-2 active:scale-95">
                            <i class="fa-solid fa-signature"></i>
                            <span><?= $is_verified ? 'Kemas Kini Pengesahan Lulus' : 'Sahkan & Luluskan Permohonan (Borang 4)' ?></span>
                        </button>
                    </div>
                </div>

            </form>

        </div>

    </main>

    <!-- JavaScript Filter for Queue Table -->
    <script>
        function filterQueueTable() {
            const input = document.getElementById('inputQueueSearch');
            const filter = input.value.toLowerCase();
            const rows = document.querySelectorAll('.queue-row');

            rows.forEach(row => {
                const searchData = row.getAttribute('data-search') || '';
                if (searchData.includes(filter)) {
                    row.style.display = '';
                } else {
                    row.style.display = 'none';
                }
            });
        }

        function highlightApplicant(ref) {
            const target = document.getElementById('semakanTerperinci');
            if (target) {
                target.scrollIntoView({ behavior: 'smooth' });
            }
        }

        function setDocFormFields(docId, docStatus) {
            const inputId = document.getElementById('target_doc_id');
            const inputStatus = document.getElementById('target_doc_status');
            if (inputId) inputId.value = docId;
            if (inputStatus) inputStatus.value = docStatus;
        }
    </script>

    <?php include __DIR__ . '/includes/modal_pegawai_view_doc.php'; ?>
    <?php include __DIR__ . '/includes/ai_widget.php'; ?>
</body>
</html>
