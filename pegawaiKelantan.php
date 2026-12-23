<?php
if (session_status() === PHP_SESSION_NONE) {
    @session_start();
}

require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/includes/officer_auth.php';

$auth = requireOfficerJurisdiction('Kelantan');
$officer_name = $auth['name'];
$officer_role = 'Pegawai Bahagian Perkahwinan & Pendaftar Nikah JAHEAIK';
$officer_dept = $auth['dept'];
$access_denied_notice = !empty($auth['denied']);

// 4 Kelantan Applicants Queue Data
$raw_kelantan_queue = [
    [
        'id' => 1,
        'ref' => 'KLT-2025-05231',
        'district' => 'Kota Bharu',
        'agency' => 'PAID Kota Bharu',
        'groom_name' => 'NIK MOHD LUQMAN BIN NIK ABDULLAH',
        'groom_ic' => '960921-03-5245',
        'bride_name' => 'WAN FATIMAH ZAHRA BINTI WAN HASSAN',
        'bride_ic' => '981210-03-6112',
        'kariah' => 'Masjid Muhammadi, Kota Bharu',
        'akad_date' => '21 April 2025',
        'fee_status' => 'RM 70.00 (Lulus KelantanPay)',
        'docs_status' => '30 / 30 Dokumen Sedia',
        'status' => $_SESSION['klt_status_1'] ?? 'Pending'
    ],
    [
        'id' => 2,
        'ref' => 'KLT-2025-05448',
        'district' => 'Pasir Mas',
        'agency' => 'PAID Pasir Mas',
        'groom_name' => 'CHE MUHAMMAD SYUKRI BIN CHE MAT',
        'groom_ic' => '970314-03-5189',
        'bride_name' => 'NOR AMIRA BINTI MOHD DAUD',
        'bride_ic' => '990729-03-6050',
        'kariah' => 'Masjid Bandar Pasir Mas',
        'akad_date' => '28 April 2025',
        'fee_status' => 'RM 70.00 (Lulus KelantanPay)',
        'docs_status' => '30 / 30 Dokumen Sedia',
        'status' => $_SESSION['klt_status_2'] ?? 'Pending'
    ],
    [
        'id' => 3,
        'ref' => 'KLT-2025-05890',
        'district' => 'Bachok',
        'agency' => 'PAID Bachok',
        'groom_name' => 'WAN AHMAD TAJUDDIN BIN WAN DERAMAN',
        'groom_ic' => '980205-03-5331',
        'bride_name' => 'SITI KHADIJAH BINTI ISMAIL',
        'bride_ic' => '000612-03-6284',
        'kariah' => 'Masjid Mahmudi, Bachok',
        'akad_date' => '05 Mei 2025',
        'fee_status' => 'RM 70.00 (Lulus KelantanPay)',
        'docs_status' => '30 / 30 Dokumen Sedia',
        'status' => $_SESSION['klt_status_3'] ?? 'Pending'
    ],
    [
        'id' => 4,
        'ref' => 'KLT-2025-06114',
        'district' => 'Tumpat',
        'agency' => 'PAID Tumpat',
        'groom_name' => 'MOHD RIDZWAN BIN ABU BAKAR',
        'groom_ic' => '950819-03-5099',
        'bride_name' => 'NURUL ATIKAH BINTI ZULKIFLI',
        'bride_ic' => '971104-03-5972',
        'kariah' => 'Masjid Ismaili, Bandar Tumpat',
        'akad_date' => '12 Mei 2025',
        'fee_status' => 'RM 70.00 (Lulus KelantanPay)',
        'docs_status' => '30 / 30 Dokumen Sedia',
        'status' => $_SESSION['klt_status_4'] ?? 'Pending'
    ]
];

// Handle Verification Action
$success_msg = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    
    // Bulk Approve All Kelantan Applicants
    if ($action === 'bulk_approve') {
        $qInfo = dbBuildStateOfficerQueue('Kelantan', $raw_kelantan_queue, 'klt_status_');
        foreach ($qInfo['queue'] as $qItem) {
            $_SESSION['klt_status_' . $qItem['id']] = 'Approved';
        }
        dbOfficerBulkApprove($officer_name, $officer_dept, 'Kelantan');
        dbApproveAllUploadedDocs($officer_name, 'Kelantan');
        $success_msg = 'Semua ' . count($qInfo['queue']) . ' permohonan kebenaran nikah dan dokumen sokongan Negeri Kelantan (JAHEAIK e-Nikah) telah berjaya DILULUSKAN secara pukal oleh Pegawai Pentadbiran! Surat Kebenaran Berkahwin sedia dijana.';
    } 
    // Single Applicant Approve
    elseif ($action === 'approve_single') {
        $appId = trim((string)($_POST['app_id'] ?? '1'));
        $appRef = $_POST['app_ref'] ?? 'Permohonan';
        $_SESSION['klt_status_' . $appId] = 'Approved';
        dbOfficerApprove($appRef ?: $appId, $officer_name, $officer_dept, 'LULUS', "Disahkan oleh Pegawai Pentadbiran JAHEAIK Kelantan");
        dbApproveAllUploadedDocs($officer_name, 'Kelantan');
        $success_msg = "Permohonan $appRef (JAHEAIK Kelantan) serta dokumen sokongan telah berjaya disahkan dan DILULUSKAN oleh Pegawai Pentadbiran!";
    }
    // Deep verification form submission
    elseif ($action === 'verify_application') {
        $targetAppId = trim((string)($_POST['target_app_id'] ?? '1'));
        $targetAppRef = trim((string)($_POST['target_app_ref'] ?? 'KLT-2025-05231'));
        $_SESSION['klt_status_' . $targetAppId] = 'Approved';
        dbOfficerApprove($targetAppRef ?: $targetAppId, $officer_name, $officer_dept, 'LULUS', 'Pengesahan dan kelulusan rasmi JAHEAIK Kelantan');
        dbApproveAllUploadedDocs($officer_name, 'Kelantan');
        $success_msg = "Pengesahan dan kelulusan permohonan e-Nikah Negeri Kelantan ($targetAppRef) serta fail dokumen sokongan berjaya direkodkan dan diluluskan!";
    } 
    // Approve All Uploaded Supporting Documents
    elseif ($action === 'approve_all_docs') {
        dbApproveAllUploadedDocs($officer_name, 'Kelantan');
        $success_msg = "Semua dokumen sokongan permohonan telah berjaya disemak dan DILULUSKAN oleh Pegawai Pentadbiran JAHEAIK Kelantan ($officer_name)!";
    }
    // Update Specific Supporting Document Status (Khusus Kelantan Sahaja)
    elseif ($action === 'update_doc_status') {
        $docId = $_POST['doc_id'] ?? '';
        $docStatus = $_POST['doc_status'] ?? 'Approved'; // 'Approved' or 'Rejected'
        $docRemarks = $_POST['doc_remarks'] ?? (($docStatus === 'Approved') ? "Disahkan sah dan lengkap oleh Pegawai Pentadbiran JAHEAIK Kelantan ($officer_name)" : "Dokumen ditolak. Sila muat naik semula salinan yang jelas.");
        if ($docId) {
            $ok = dbUpdateDocApproval($docId, $docStatus, $officer_name, $docRemarks, 'Kelantan');
            if ($ok) {
                $success_msg = ($docStatus === 'Approved')
                    ? "Dokumen sokongan ($docId) telah DILULUSKAN oleh Pegawai Pentadbiran JAHEAIK Kelantan!"
                    : "Dokumen sokongan ($docId) telah DITOLAK oleh Pegawai Pentadbiran JAHEAIK Kelantan.";
            } else {
                $error_msg = "Akses ditolak: Dokumen ($docId) bukan di bawah bidang kuasa JAHEAIK Kelantan.";
            }
        }
    }
    // Reset status for testing (Kelantan sahaja)
    elseif ($action === 'reset_queue') {
        $qInfo = dbBuildStateOfficerQueue('Kelantan', $raw_kelantan_queue, 'klt_status_');
        foreach ($qInfo['queue'] as $qItem) {
            unset($_SESSION['klt_status_' . $qItem['id']]);
        }
        if (function_exists('dbResetUploadedDocsByState')) {
            dbResetUploadedDocsByState('Kelantan');
        }
        $success_msg = 'Semua status permohonan dan dokumen Kelantan telah dikembalikan ke status Menunggu Kelulusan untuk tujuan ujian.';
    }
}

// Refresh queue statuses (menggabungkan permohonan berdaftar baharu + senarai sedia ada)
$queue_bundle = dbBuildStateOfficerQueue('Kelantan', $raw_kelantan_queue, 'klt_status_');
$kelantan_queue = $queue_bundle['queue'];
$total_pending = $queue_bundle['total_pending'];
$total_approved = $queue_bundle['total_approved'];

$primaryApp = $kelantan_queue[0] ?? [
    'id' => 1,
    'ref_no' => 'KLT-2025-05231',
    'groom' => 'NIK MOHD LUQMAN BIN NIK ABDULLAH',
    'bride' => 'WAN FATIMAH ZAHRA BINTI WAN HASSAN',
    'district' => 'PAID Jajahan Kota Bharu',
    'kariah' => 'Masjid Muhammadi, Kota Bharu, Kelantan',
    'status' => 'Pending'
];
$is_primary_approved = (($primaryApp['status'] ?? 'Pending') === 'Approved');
?>
<!DOCTYPE html>
<html lang="ms" class="scroll-smooth">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Portal Pegawai Pengesahan Kelantan (JAHEAIK) • MyNikah</title>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@300;400;500;600;700;800&family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css" crossorigin="anonymous" referrerpolicy="no-referrer" />
    <script src="https://cdn.tailwindcss.com"></script>
    <style>
        body { font-family: 'Plus Jakarta Sans', sans-serif; background-color: #f8fafc; }
        .bg-figma-pattern { background-color: #f8fafc; background-image: radial-gradient(#cbd5e1 1px, transparent 1px); background-size: 18px 18px; }
    </style>
</head>
<body class="bg-figma-pattern min-h-screen text-slate-800 antialiased flex flex-col">

    <!-- Universal Officer Switcher Header -->
    <header class="bg-[#0b172a] text-white border-b border-slate-800 sticky top-0 z-50 px-4 sm:px-6 py-3 shadow-md">
        <div class="max-w-7xl mx-auto flex flex-col md:flex-row items-start md:items-center justify-between gap-3">
            <div class="flex items-center gap-3 flex-wrap">
                <a href="pegawaiKelantan.php" class="flex items-center gap-2">
                    <img src="images/MyNikahLogo2.png" alt="MyNikah Logo" class="h-8 w-auto object-contain brightness-0 invert">
                    <span class="bg-emerald-600 text-white font-extrabold text-[10px] px-2 py-0.5 rounded tracking-wider uppercase">PORTAL KELANTAN</span>
                </a>
                <div class="h-5 w-px bg-slate-700 hidden sm:block"></div>
                <div class="flex items-center gap-2 text-xs">
                    <span class="inline-flex items-center gap-1.5 bg-slate-900 border border-emerald-500/50 text-emerald-300 font-bold text-xs rounded-xl px-3 py-1.5 shadow-inner">
                        <i class="fa-solid fa-lock text-emerald-400 text-[10px]"></i>
                        <span>Bidang Kuasa: Kelantan (JAHEAIK)</span>
                    </span>
                </div>
            </div>

            <div class="flex items-center gap-3 self-end md:self-auto">
                <div class="flex items-center gap-2.5 text-xs">
                    <div class="w-8 h-8 rounded-full bg-emerald-600 text-white font-bold flex items-center justify-center text-xs">
                        <i class="fa-solid fa-user-shield"></i>
                    </div>
                    <div class="text-left hidden sm:block">
                        <strong class="text-white block leading-tight"><?= htmlspecialchars($officer_name) ?></strong>
                        <span class="text-[10px] text-emerald-400 block"><?= htmlspecialchars($officer_dept) ?></span>
                    </div>
                </div>
                <a href="login.php?logout=1&role=pegawai" class="bg-slate-800 hover:bg-red-600 text-slate-300 hover:text-white font-bold text-xs px-3 py-1.5 rounded-xl transition flex items-center gap-1.5 shadow-2xs">
                    <i class="fa-solid fa-arrow-right-from-bracket"></i>
                    <span class="hidden sm:inline">Log Keluar</span>
                </a>
            </div>
        </div>
    </header>

    <!-- Sub-header -->
    <section class="bg-white border-b border-slate-200/90 shadow-2xs">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 py-4 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
            <div>
                <div class="flex items-center gap-2 flex-wrap">
                    <h1 class="text-lg sm:text-xl font-extrabold text-slate-900 tracking-tight">
                        Portal Pegawai Pengesahan Kelantan (JAHEAIK)
                    </h1>
                    <span class="bg-emerald-50 text-emerald-700 border border-emerald-200 font-extrabold text-[10px] px-2.5 py-0.5 rounded-full">
                        Enakmen Undang-Undang Keluarga Islam (Kelantan) 2002
                    </span>
                </div>
                <p class="text-xs text-slate-500 mt-0.5">
                    Senarai Semak & Pengesahan Pukal Permohonan Nikah Jajahan Kota Bharu, Pasir Mas, Bachok, Tumpat, Machang & Tanah Merah
                </p>
            </div>
            
            <div class="flex items-center gap-2 self-start sm:self-auto flex-wrap">
                <form action="pegawaiKelantan.php" method="POST" class="inline">
                    <input type="hidden" name="action" value="reset_queue">
                    <button type="submit" class="bg-slate-100 hover:bg-slate-200 text-slate-600 font-bold text-xs px-3 py-1.5 rounded-xl border border-slate-200 transition flex items-center gap-1.5" title="Set semula status untuk ujian">
                        <i class="fa-solid fa-rotate-left text-xs"></i>
                        <span>Set Semula Ujian</span>
                    </button>
                </form>
                <span class="bg-slate-100 text-slate-700 font-extrabold text-xs px-3 py-1.5 rounded-xl border border-slate-200 flex items-center gap-2">
                    <i class="fa-solid fa-moon text-emerald-600"></i>
                    <span>Zon: <strong>Kelantan (JAHEAIK)</strong></span>
                </span>
            </div>
        </div>
    </section>

    <!-- Main Content -->
    <main class="max-w-7xl mx-auto px-4 sm:px-6 py-6 space-y-6 flex-1 w-full">
        <?php if (!empty($access_denied_notice)): ?>
        <div class="bg-rose-50 border border-rose-200 rounded-2xl p-4 text-rose-800 text-xs font-bold flex items-center justify-between gap-3 shadow-xs">
            <div class="flex items-center gap-2.5">
                <i class="fa-solid fa-shield-exclamation text-rose-600 text-base"></i>
                <span>Akses ke portal negeri lain disekat. Akaun pegawai anda hanya dibenarkan menyemak dokumen Negeri Kelantan (JAHEAIK) sahaja.</span>
            </div>
            <button type="button" onclick="this.parentElement.remove()" class="text-rose-600"><i class="fa-solid fa-xmark"></i></button>
        </div>
        <?php endif; ?>

        <?php if (!empty($error_msg)): ?>
        <div class="bg-rose-50 border border-rose-200 rounded-2xl p-4 text-rose-800 text-xs font-bold flex items-center justify-between gap-3 shadow-xs">
            <div class="flex items-center gap-2.5">
                <i class="fa-solid fa-circle-exclamation text-rose-600 text-base"></i>
                <span><?= htmlspecialchars($error_msg) ?></span>
            </div>
            <button type="button" onclick="this.parentElement.remove()" class="text-rose-600"><i class="fa-solid fa-xmark"></i></button>
        </div>
        <?php endif; ?>

        <?php if (!empty($success_msg)): ?>
        <div class="bg-emerald-50 border border-emerald-200 rounded-2xl p-4 text-emerald-800 text-xs font-bold flex items-center justify-between gap-3 shadow-xs">
            <div class="flex items-center gap-2.5">
                <i class="fa-solid fa-circle-check text-emerald-600 text-base"></i>
                <span><?= htmlspecialchars($success_msg) ?></span>
            </div>
            <button type="button" onclick="this.parentElement.remove()" class="text-emerald-600"><i class="fa-solid fa-xmark"></i></button>
        </div>
        <?php endif; ?>

        <!-- STATISTICS CARDS (4 Counters) -->
        <div class="grid grid-cols-2 lg:grid-cols-4 gap-4">
            <div class="bg-white p-4 rounded-2xl border border-slate-200 shadow-2xs space-y-1">
                <div class="flex items-center justify-between text-slate-400 text-xs font-bold">
                    <span>JUMLAH PERMOHONAN</span>
                    <i class="fa-solid fa-folder-open text-emerald-600"></i>
                </div>
                <strong class="text-2xl font-extrabold text-slate-900 block"><?= count($kelantan_queue) ?></strong>
                <span class="text-[10px] text-slate-500 font-medium">Jajahan di Bawah JAHEAIK</span>
            </div>

            <div class="bg-white p-4 rounded-2xl border border-slate-200 shadow-2xs space-y-1">
                <div class="flex items-center justify-between text-amber-600 text-xs font-bold">
                    <span>MENUNGGU KELULUSAN</span>
                    <i class="fa-solid fa-clock-rotate-left text-amber-500"></i>
                </div>
                <strong class="text-2xl font-extrabold text-amber-600 block"><?= $total_pending ?></strong>
                <span class="text-[10px] text-amber-700 font-medium">Perlu Pengesahan Pegawai Pentadbiran</span>
            </div>

            <div class="bg-white p-4 rounded-2xl border border-slate-200 shadow-2xs space-y-1">
                <div class="flex items-center justify-between text-emerald-600 text-xs font-bold">
                    <span>LULUS / DISAHKAN</span>
                    <i class="fa-solid fa-circle-check text-emerald-500"></i>
                </div>
                <strong class="text-2xl font-extrabold text-emerald-600 block"><?= $total_approved ?></strong>
                <span class="text-[10px] text-emerald-700 font-medium">Surat Kebenaran JAHEAIK Sedia</span>
            </div>

            <div class="bg-white p-4 rounded-2xl border border-slate-200 shadow-2xs space-y-1">
                <div class="flex items-center justify-between text-emerald-600 text-xs font-bold">
                    <span>TEMU DUGA / KARIAH</span>
                    <i class="fa-solid fa-calendar-check text-emerald-500"></i>
                </div>
                <strong class="text-2xl font-extrabold text-emerald-600 block">4</strong>
                <span class="text-[10px] text-emerald-700 font-medium">Slot Ditetapkan Bersama Jurunikah</span>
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
                        <i class="fa-solid fa-list-check text-emerald-600 text-lg"></i>
                        <h2 class="text-base sm:text-lg font-extrabold text-slate-900 tracking-tight">
                            Senarai Permohonan Menunggu Kelulusan Pegawai Pentadbiran (Kelantan)
                        </h2>
                    </div>
                    <p class="text-xs text-slate-500 mt-0.5">
                        Pegawai Pentadbiran boleh menyemak butiran setiap pemohon atau meluluskan kesemua permohonan secara pukal.
                    </p>
                </div>

                <!-- Master Bulk Actions -->
                <div class="flex items-center gap-2.5 flex-wrap">
                    <!-- Search Input -->
                    <div class="relative">
                        <i class="fa-solid fa-magnifying-glass absolute left-3 top-2.5 text-slate-400 text-xs"></i>
                        <input type="text" id="inputQueueSearch" onkeyup="filterQueueTable()" placeholder="Cari nama / MyKad / No. Rujukan..." class="bg-white border border-slate-300 rounded-xl pl-8 pr-3 py-1.5 text-xs text-slate-800 placeholder:text-slate-400 focus:outline-hidden focus:ring-2 focus:ring-emerald-500 shadow-2xs w-48 sm:w-60">
                    </div>

                    <!-- BULK APPROVE BUTTON -->
                    <form action="pegawaiKelantan.php" method="POST" onsubmit="return confirm('Adakah anda pasti mahu meluluskan KESEMUA permohonan pemohon di bawah JAHEAIK Kelantan secara pukal?');">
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
                <table class="w-full text-left text-xs" id="tableQueueKelantan">
                    <thead class="bg-slate-100 text-[10px] font-extrabold uppercase text-slate-600 tracking-wider border-y border-slate-200">
                        <tr>
                            <th class="py-3 px-4 w-12 text-center">Bil</th>
                            <th class="py-3 px-4">No. Rujukan & Jajahan</th>
                            <th class="py-3 px-4">Pasangan Pemohon & MyKad</th>
                            <th class="py-3 px-4">Cadangan Akad & Kariah</th>
                            <th class="py-3 px-4">Semakan Fi (Kew. 38)</th>
                            <th class="py-3 px-4">Dokumen Sokongan</th>
                            <th class="py-3 px-4 text-center">Status Kelulusan</th>
                            <th class="py-3 px-4 text-right">Tindakan Pegawai</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100" id="queueTableBody">
                        <?php foreach ($kelantan_queue as $idx => $app): ?>
                        <?php $isAppApproved = ($app['status'] === 'Approved'); ?>
                        <tr class="hover:bg-emerald-50/30 transition queue-row" data-search="<?= strtolower($app['ref'] . ' ' . $app['groom_name'] . ' ' . $app['groom_ic'] . ' ' . $app['bride_name'] . ' ' . $app['bride_ic'] . ' ' . $app['district']) ?>">
                            
                            <td class="py-3.5 px-4 text-center font-bold text-slate-400">
                                <?= $idx + 1 ?>
                            </td>

                            <!-- No Rujukan & District -->
                            <td class="py-3.5 px-4">
                                <strong class="font-mono text-slate-900 block"><?= htmlspecialchars($app['ref']) ?></strong>
                                <span class="inline-flex items-center gap-1 text-[10px] font-bold text-emerald-700 bg-emerald-50 px-2 py-0.5 rounded border border-emerald-200/60 mt-0.5">
                                    <i class="fa-solid fa-location-dot text-[9px]"></i> Jajahan <?= htmlspecialchars($app['district']) ?>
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
                                    <a href="#semakanTerperinci" class="px-2.5 py-1.5 bg-slate-100 hover:bg-slate-200 text-slate-700 font-bold text-[11px] rounded-lg transition" title="Semak butiran lengkap">
                                        Semak
                                    </a>

                                    <?php if (!$isAppApproved): ?>
                                    <form action="pegawaiKelantan.php" method="POST" class="inline">
                                        <input type="hidden" name="action" value="approve_single">
                                        <input type="hidden" name="app_id" value="<?= $app['id'] ?>">
                                        <input type="hidden" name="app_ref" value="<?= htmlspecialchars($app['ref']) ?>">
                                        <button type="submit" class="px-3 py-1.5 bg-emerald-600 hover:bg-emerald-700 text-white font-extrabold text-[11px] rounded-lg shadow-2xs transition flex items-center gap-1 active:scale-95">
                                            <i class="fa-solid fa-check text-[10px]"></i>
                                            <span>Luluskan</span>
                                        </button>
                                    </form>
                                    <?php else: ?>
                                    <button type="button" onclick="alert('Mencetak Kebenaran Berkahwin JAHEAIK Kelantan bagi permohonan <?= htmlspecialchars($app['ref']) ?>...')" class="px-3 py-1.5 bg-emerald-600 hover:bg-emerald-700 text-white font-extrabold text-[11px] rounded-lg shadow-2xs transition flex items-center gap-1">
                                        <i class="fa-solid fa-print text-[10px]"></i>
                                        <span>Kebenaran</span>
                                    </button>
                                    <?php endif; ?>
                                </div>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>

            <!-- Table Footer Summary -->
            <div class="p-4 border-t border-slate-100 bg-slate-50/50 flex flex-col sm:flex-row sm:items-center justify-between gap-2 text-xs text-slate-500">
                <span>Memaparkan <strong><?= count($kelantan_queue) ?></strong> permohonan perkahwinan di bawah JAHEAIK Kelantan</span>
                <span class="text-emerald-600 font-semibold">Enakmen Undang-Undang Keluarga Islam (Kelantan) 2002</span>
            </div>
        </div>

        <!-- ========================================================== -->
        <!-- DETAILED APPLICATION VERIFICATION CARD (KLT-2025-05231)   -->
        <!-- ========================================================== -->
        <div id="semakanTerperinci" class="bg-white rounded-3xl border border-slate-200 shadow-md overflow-hidden">
            <div class="bg-[#0b172a] text-white p-5 sm:p-6 flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                <div class="space-y-1">
                    <div class="flex items-center gap-2">
                        <span class="bg-emerald-600 text-white font-mono font-bold text-xs px-2.5 py-0.5 rounded">NO. RUJUKAN: <?= htmlspecialchars($primaryApp['ref_no'] ?? 'KLT-2025-05231') ?></span>
                        <span class="bg-slate-800 text-slate-300 text-[10px] font-bold px-2 py-0.5 rounded"><?= htmlspecialchars($primaryApp['district'] ?? 'JAHEAIK Kelantan') ?></span>
                    </div>
                    <h2 class="text-lg sm:text-xl font-extrabold text-white"><?= htmlspecialchars($primaryApp['groom'] ?? '') ?> & <?= htmlspecialchars($primaryApp['bride'] ?? '') ?></h2>
                    <p class="text-xs text-slate-300">Kariah: <?= htmlspecialchars($primaryApp['kariah'] ?? '-') ?></p>
                </div>
                
                <?php if ($is_primary_approved): ?>
                    <span class="bg-emerald-500/20 text-emerald-300 border border-emerald-400 text-xs font-bold px-3 py-1.5 rounded-xl flex items-center gap-1.5">
                        <i class="fa-solid fa-circle-check text-xs"></i> Permohonan Telah Diluluskan
                    </span>
                <?php else: ?>
                    <span class="bg-amber-500/20 text-amber-300 border border-amber-400 text-xs font-bold px-3 py-1.5 rounded-xl flex items-center gap-1.5">
                        <i class="fa-solid fa-clock-rotate-left text-xs"></i> Menunggu Semakan Pegawai
                    </span>
                <?php endif; ?>
            </div>

            <!-- Verification Checklist for Kelantan -->
            <form action="pegawaiKelantan.php" method="POST" class="p-6 space-y-6">
                <input type="hidden" name="action" value="verify_application">
                <input type="hidden" name="target_app_id" value="<?= htmlspecialchars((string)($primaryApp['id'] ?? '1')) ?>">
                <input type="hidden" name="target_app_ref" value="<?= htmlspecialchars($primaryApp['ref_no'] ?? 'KLT-2025-05231') ?>">
                <input type="hidden" id="target_doc_id" name="doc_id" value="">
                <input type="hidden" id="target_doc_status" name="doc_status" value="">
                
                <!-- LIVE SUPPORTING DOCUMENTS REVIEW & APPROVAL (KHUSUS KELANTAN SAHAJA) -->
                <?php
                $liveDocs = function_exists('dbGetUploadedDocuments') ? dbGetUploadedDocuments('Kelantan') : [];
                $totalDocsCount = count($liveDocs);
                $countApproved = 0;
                foreach ($liveDocs as $dRow) {
                    if (($dRow['approval_status'] ?? 'Pending') === 'Approved') $countApproved++;
                }
                ?>
                <div class="space-y-3 bg-emerald-50/40 p-5 rounded-2xl border border-emerald-200 shadow-2xs">
                    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 border-b border-emerald-200/80 pb-3">
                        <div>
                            <h3 class="text-xs sm:text-sm font-extrabold uppercase tracking-wider text-slate-900 flex items-center gap-2">
                                <i class="fa-solid fa-folder-tree text-emerald-600"></i>
                                <span>SEMAKAN & KELULUSAN DOKUMEN SOKONGAN JAHEAIK KELANTAN</span>
                            </h3>
                            <p class="text-[11px] text-slate-500 mt-0.5">
                                Fail dokumen sokongan yang dimuat naik oleh pemohon Negeri Kelantan dipaparkan di sini untuk pengesahan Pegawai Pentadbiran JAHEAIK Kelantan.
                            </p>
                        </div>
                        <div class="flex items-center gap-2 shrink-0 flex-wrap">
                            <span class="<?= ($totalDocsCount > 0 && $countApproved === $totalDocsCount) ? 'bg-emerald-100 text-emerald-800 border-emerald-300' : 'bg-amber-100 text-amber-800 border-amber-300' ?> border text-xs font-extrabold px-3 py-1 rounded-full">
                                <?= $countApproved ?> / <?= $totalDocsCount ?> Diluluskan
                            </span>
                            <button type="submit" name="action" value="approve_all_docs" class="px-3.5 py-1.5 bg-emerald-600 hover:bg-emerald-700 text-white font-extrabold text-xs rounded-xl shadow-xs transition flex items-center gap-1.5 active:scale-95" title="Sahkan dan luluskan semua dokumen sokongan pemohon">
                                <i class="fa-solid fa-check-double text-xs"></i>
                                <span>Luluskan Semua Dokumen Sokongan</span>
                            </button>
                            <a href="dokumenSokongan.php" target="_blank" class="px-3 py-1.5 bg-white hover:bg-slate-100 text-slate-700 font-bold text-xs rounded-xl border border-slate-300 transition flex items-center gap-1">
                                <i class="fa-solid fa-arrow-up-right-from-square text-[10px]"></i>
                                <span>Portal Pemohon</span>
                            </a>
                        </div>
                    </div>

                    <div class="grid grid-cols-1 md:grid-cols-2 gap-3 text-xs max-h-80 overflow-y-auto pr-1">
                        <?= renderOfficerDocCards($liveDocs, 'Kelantan', 'ALL', 'emerald') ?>
                    </div>
                </div>

                <div class="space-y-3">
                    <h3 class="text-xs font-extrabold uppercase text-slate-900 border-b pb-2 flex items-center gap-2">
                        <i class="fa-solid fa-clipboard-check text-emerald-600"></i>
                        <span>SEMAKAN DOKUMEN MANDATORI NEGERI KELANTAN (JAHEAIK e-NIKAH)</span>
                    </h3>

                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4 text-xs">
                        <div class="space-y-2.5 p-4 rounded-2xl bg-slate-50 border border-slate-200">
                            <strong class="text-slate-900 block font-bold">Dokumen Pemohon & Pasangan:</strong>
                            <label class="flex items-center gap-2 cursor-pointer"><input type="checkbox" checked class="rounded text-emerald-600"> <span>Salinan Kad Pengenalan Pemohon Lelaki & Perempuan</span></label>
                            <label class="flex items-center gap-2 cursor-pointer"><input type="checkbox" checked class="rounded text-emerald-600"> <span>Borang Akuan Mastautin Kelantan (Disahkan Penghulu Mukim)</span></label>
                            <label class="flex items-center gap-2 cursor-pointer"><input type="checkbox" checked class="rounded text-emerald-600"> <span>Sijil Kursus Pra-Perkahwinan Islam MBKP JAHEAIK/JAKIM</span></label>
                            <label class="flex items-center gap-2 cursor-pointer"><input type="checkbox" checked class="rounded text-emerald-600"> <span>Laporan Ujian Saringan Kesihatan HIV KKM Kelantan</span></label>
                            <label class="flex items-center gap-2 cursor-pointer"><input type="checkbox" checked class="rounded text-emerald-600"> <span>Surat Perakuan Status Terkini Pemohon Lelaki/Perempuan</span></label>
                        </div>

                        <div class="space-y-2.5 p-4 rounded-2xl bg-slate-50 border border-slate-200">
                            <strong class="text-slate-900 block font-bold">Dokumen Wali & Pengesahan Khas:</strong>
                            <label class="flex items-center gap-2 cursor-pointer"><input type="checkbox" checked class="rounded text-emerald-600"> <span>Salinan Kad Pengenalan Wali & Sijil Nikah Ibu Bapa</span></label>
                            <label class="flex items-center gap-2 cursor-pointer"><input type="checkbox" class="rounded text-emerald-600"> <span>Surat Kebenaran Berkahwin ATM / PDRM</span></label>
                            <label class="flex items-center gap-2 cursor-pointer"><input type="checkbox" class="rounded text-emerald-600"> <span>Perintah Mahkamah Syariah Kelantan (Wali Hakim / Poligami)</span></label>
                            <label class="flex items-center gap-2 cursor-pointer"><input type="checkbox" class="rounded text-emerald-600"> <span>Surat Perakuan Cerai / Sijil Kematian Suami (Bagi Janda/Balu)</span></label>
                            <label class="flex items-center gap-2 cursor-pointer"><input type="checkbox" class="rounded text-emerald-600"> <span>Surat Akuan Masuk Islam Majlis Agama Islam Kelantan (MAIK)</span></label>
                        </div>
                    </div>
                </div>

                <div class="space-y-2 pt-2 border-t">
                    <label class="text-xs font-bold text-slate-700 block">Ulasan Pegawai Pemeriksa JAHEAIK:</label>
                    <textarea rows="2" class="w-full bg-white border border-slate-300 rounded-xl p-3 text-xs focus:ring-2 focus:ring-emerald-500">Semua syarat perkahwinan di bawah Enakmen Undang-Undang Keluarga Islam Kelantan telah dipatuhi. Permohonan diluluskan.</textarea>
                </div>

                <div class="flex items-center justify-end gap-3 pt-2">
                    <button type="button" onclick="alert('Mencetak Kebenaran Berkahwin JAHEAIK Kelantan...')" class="px-4 py-2.5 bg-white border border-slate-300 text-slate-700 font-bold text-xs rounded-xl shadow-2xs hover:bg-slate-50">
                        <i class="fa-solid fa-print mr-1"></i> Cetak Kebenaran
                    </button>
                    <button type="submit" class="px-6 py-2.5 bg-emerald-600 hover:bg-emerald-700 text-white font-extrabold text-xs rounded-xl shadow-md transition active:scale-95">
                        <i class="fa-solid fa-check mr-1"></i> Sahkan Permohonan Kelantan
                    </button>
                </div>
            </form>
        </div>
    </main>

    <script>
        function filterQueueTable() {
            var input = document.getElementById("inputQueueSearch");
            var filter = input.value.toLowerCase().trim();
            var rows = document.querySelectorAll("#tableQueueKelantan .queue-row");
            rows.forEach(function(row) {
                var searchText = row.getAttribute("data-search") || "";
                if (searchText.indexOf(filter) > -1) {
                    row.style.display = "";
                } else {
                    row.style.display = "none";
                }
            });
        }

        function setDocFormFields(docId, docStatus) {
            var inputId = document.getElementById('target_doc_id');
            var inputStatus = document.getElementById('target_doc_status');
            if (inputId) inputId.value = docId;
            if (inputStatus) inputStatus.value = docStatus;
        }
    </script>
    <?php include __DIR__ . '/includes/modal_pegawai_view_doc.php'; ?>
    <?php include __DIR__ . '/includes/ai_widget.php'; ?>
</body>
</html>
