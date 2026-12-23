<?php
if (session_status() === PHP_SESSION_NONE) {
    @session_start();
}

require_once __DIR__ . '/config/db.php';

// Handle AJAX Endpoints for Document Upload & Officer Approval
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    header('Content-Type: application/json');
    $action = $_POST['action'];

    if ($action === 'save_doc_upload') {
        $docId = $_POST['doc_id'] ?? '';
        $docTitle = $_POST['doc_title'] ?? '';
        $party = $_POST['party'] ?? 'LELAKI';
        $state = $_POST['state'] ?? 'Melaka';
        $fileName = $_POST['file_name'] ?? ($docId . '.pdf');
        $initialStatus = 'Pending'; // Belum Diluluskan / Menunggu Kelulusan Pegawai Pentadbiran
        $fileUrl = '';

        $targetDir = __DIR__ . '/uploads/documents/';
        if (!is_dir($targetDir)) {
            @mkdir($targetDir, 0777, true);
        }

        // 1. Process physical file upload
        if (!empty($_FILES['doc_file']) && $_FILES['doc_file']['error'] === UPLOAD_ERR_OK) {
            $uploaded = $_FILES['doc_file'];
            $origName = basename($uploaded['name']);
            $ext = strtolower(pathinfo($origName, PATHINFO_EXTENSION));
            if (in_array($ext, ['pdf', 'jpg', 'jpeg', 'png', 'webp'])) {
                $cleanName = preg_replace('/[^a-zA-Z0-9_\-\.]/', '_', $origName);
                $uniqueName = $docId . '_' . time() . '_' . $cleanName;
                $dest = $targetDir . $uniqueName;
                if (move_uploaded_file($uploaded['tmp_name'], $dest)) {
                    $fileName = $origName;
                    $fileUrl = 'uploads/documents/' . $uniqueName;
                }
            }
        }

        // 2. Process data_url fallback if sent
        if (empty($fileUrl) && !empty($_POST['data_url'])) {
            $dataUrl = $_POST['data_url'];
            if (strpos($dataUrl, 'data:') === 0) {
                $ext = 'pdf';
                if (strpos($dataUrl, 'image/png') !== false) $ext = 'png';
                elseif (strpos($dataUrl, 'image/jpeg') !== false) $ext = 'jpg';
                elseif (strpos($dataUrl, 'image/webp') !== false) $ext = 'webp';

                $uniqueName = $docId . '_' . time() . '.' . $ext;
                $parts = explode(',', $dataUrl);
                if (isset($parts[1])) {
                    $binary = base64_decode($parts[1]);
                    if ($binary && file_put_contents($targetDir . $uniqueName, $binary)) {
                        $fileUrl = 'uploads/documents/' . $uniqueName;
                    }
                }
            }
        }

        $saved = dbSaveUploadedDocument($docId, $docTitle, $party, $state, $initialStatus, $fileName, '', '', $fileUrl);
        echo json_encode(['success' => true, 'data' => $saved, 'file_url' => $fileUrl]);
        exit();
    } elseif ($action === 'update_doc_approval') {
        $docId = $_POST['doc_id'] ?? '';
        $status = $_POST['status'] ?? 'Approved'; // 'Approved', 'Rejected', 'Pending'
        $officerName = $_POST['officer_name'] ?? '';
        $remarks = $_POST['remarks'] ?? '';
        $state = $_POST['state'] ?? '';

        dbUpdateDocApproval($docId, $status, $officerName, $remarks, $state);
        $refNo = $_SESSION['reference_no'] ?? ($_SESSION['registered_ref'] ?? 'MNK-2025-04821');
        $docs = dbGetUploadedDocuments('', $refNo);
        echo json_encode(['success' => true, 'doc' => $docs[$docId] ?? null]);
        exit();
    } elseif ($action === 'approve_all_docs') {
        $state = $_POST['state'] ?? 'Melaka';
        $officerInfo = dbGetOfficerForState($state);
        dbApproveAllUploadedDocs($officerInfo['name'], $state);
        $refNo = $_SESSION['reference_no'] ?? ($_SESSION['registered_ref'] ?? 'MNK-2025-04821');
        echo json_encode(['success' => true, 'documents' => dbGetUploadedDocuments('', $refNo)]);
        exit();
    } elseif ($action === 'delete_doc') {
        $docId = $_POST['doc_id'] ?? '';
        $refNo = $_SESSION['reference_no'] ?? ($_SESSION['registered_ref'] ?? 'MNK-2025-04821');
        if (function_exists('dbDeleteUploadedDocument')) {
            dbDeleteUploadedDocument($docId, $refNo);
        } elseif (isset($_SESSION['uploaded_documents'][$docId])) {
            unset($_SESSION['uploaded_documents'][$docId]);
        }
        echo json_encode(['success' => true]);
        exit();
    } elseif ($action === 'get_all_docs') {
        $refNo = $_SESSION['reference_no'] ?? ($_SESSION['registered_ref'] ?? 'MNK-2025-04821');
        $docs = dbGetUploadedDocuments('', $refNo);
        echo json_encode(['success' => true, 'documents' => $docs]);
        exit();
    }
}

// User session data (synced only from registered account)
$user_name = $_SESSION['user_name'] ?? ($_SESSION['registered_name'] ?? '');
$user_ic = $_SESSION['user_ic'] ?? ($_SESSION['registered_ic'] ?? '');
$reference_no = $_SESSION['reference_no'] ?? ($_SESSION['registered_ref'] ?? '');
$kariah_zone = $_SESSION['kariah_zone'] ?? '';
$jurisdiction = $_SESSION['jurisdiction'] ?? ($_SESSION['groom_state'] ?? 'Melaka');

$negeri_lelaki = dbNormalizeStateName($_SESSION['groom_state'] ?? ($_SESSION['registered_groom_state'] ?? ($_SESSION['jurisdiction'] ?? 'Melaka')));
$negeri_perempuan = dbNormalizeStateName($_SESSION['bride_state'] ?? ($_SESSION['registered_bride_state'] ?? $negeri_lelaki));
$selected_negeri = dbNormalizeStateName($_GET['negeri'] ?? $negeri_lelaki);

$officer_lelaki = dbGetOfficerForState($negeri_lelaki);
$officer_perempuan = dbGetOfficerForState($negeri_perempuan);

$existing_docs = dbGetUploadedDocuments('', $reference_no);
?>
<!DOCTYPE html>
<html lang="ms" class="scroll-smooth">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dokumen Sokongan Mengikut Negeri • Portal MyNikah Rasmi</title>

    <!-- Google Fonts: Plus Jakarta Sans & Inter -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@300;400;500;600;700;800&family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">

    <!-- FontAwesome 6 Icons -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css" crossorigin="anonymous" referrerpolicy="no-referrer" />

    <!-- Tailwind CSS (Play CDN) -->
    <script src="https://cdn.tailwindcss.com"></script>
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    fontFamily: {
                        sans: ['"Plus Jakarta Sans"', 'Inter', 'sans-serif'],
                    },
                    colors: {
                        navy: {
                            900: '#0a1628',
                            950: '#070f1e',
                        },
                        sppim: {
                            navy: '#243579',
                            dark: '#1b285d',
                            light: '#f1f4fb'
                        }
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

        ::-webkit-scrollbar {
            width: 7px;
            height: 7px;
        }
        ::-webkit-scrollbar-track {
            background: #f1f5f9;
        }
        ::-webkit-scrollbar-thumb {
            background: #cbd5e1;
            border-radius: 4px;
        }

        .doc-card-dropzone.dragover {
            border-color: #2563eb !important;
            background-color: #eff6ff !important;
        }
    </style>
</head>
<body class="min-h-screen text-slate-800 antialiased flex flex-col md:flex-row bg-[#f8fafc] selection:bg-blue-600 selection:text-white">

    <!-- ============================================================== -->
    <!-- LEFT SIDEBAR NAVIGATION (Dark Navy GovTech Layout)             -->
    <!-- ============================================================== -->
    <aside id="sidebarNav" class="w-64 bg-[#0a1628] fixed inset-y-0 left-0 z-40 flex flex-col justify-between transition-transform duration-300 md:translate-x-0 -translate-x-full shadow-xl text-white">
        
        <div>
            <!-- Top Branding Header -->
            <div class="p-5 border-b border-slate-800/80 flex items-center justify-between">
                <a href="applicantDashboard.php" class="inline-block group" title="Kembali ke Papan Pemuka">
                    <img src="images/MyNikahLogo2.png" alt="MyNikah Logo" class="h-14 sm:h-16 w-auto max-w-[205px] object-contain group-hover:opacity-90 transition-opacity">
                </a>
                <button type="button" onclick="toggleSidebar()" class="md:hidden text-slate-400 hover:text-white p-1.5 rounded-lg hover:bg-slate-800 transition">
                    <i class="fa-solid fa-xmark text-lg"></i>
                </button>
            </div>

            <!-- Menu Header with Version -->
            <div class="px-5 pt-5 pb-2 flex items-center justify-between text-[10px] font-extrabold text-slate-400 uppercase tracking-wider">
                <span>Menu Pengurusan</span>
                <span class="text-slate-500 text-[9px] lowercase font-mono">v3.2</span>
            </div>

            <!-- Navigation Links -->
            <nav class="p-3 space-y-1">
                
                <!-- 1. Papan Pemuka -->
                <a href="applicantDashboard.php" class="flex items-center justify-between px-3.5 py-2.5 rounded-xl text-xs font-semibold text-slate-400 hover:bg-white/5 hover:text-white transition group">
                    <div class="flex items-center gap-3">
                        <i class="fa-solid fa-table-columns text-sm w-4 group-hover:text-blue-400 transition-colors"></i>
                        <span>Papan Pemuka</span>
                    </div>
                </a>

                <!-- 2. Permohonan Baru -->
                <a href="applicationForm.php" class="flex items-center justify-between px-3.5 py-2.5 rounded-xl text-xs font-semibold text-slate-400 hover:bg-white/5 hover:text-white transition group">
                    <div class="flex items-center gap-3">
                        <i class="fa-regular fa-pen-to-square text-sm w-4 group-hover:text-blue-400 transition-colors"></i>
                        <span>Permohonan Baru</span>
                    </div>
                    <span class="bg-slate-800 text-slate-300 text-[10px] font-bold px-2 py-0.5 rounded-md">2A</span>
                </a>

                <!-- 3. Status Kelulusan -->
                <a href="applicantDashboard.php#aliran-kemajuan" class="flex items-center justify-between px-3.5 py-2.5 rounded-xl text-xs font-semibold text-slate-400 hover:bg-white/5 hover:text-white transition group">
                    <div class="flex items-center gap-3">
                        <i class="fa-solid fa-list-check text-sm w-4 group-hover:text-blue-400 transition-colors"></i>
                        <span>Status Kelulusan</span>
                    </div>
                    <span class="text-teal-400 text-[10px] font-bold">Fasa 3</span>
                </a>

                <!-- 4. Temujanji & Akad -->
                <a href="temujanjiAkad.php" class="flex items-center justify-between px-3.5 py-2.5 rounded-xl text-xs font-semibold text-slate-400 hover:bg-white/5 hover:text-white transition group">
                    <div class="flex items-center gap-3">
                        <i class="fa-regular fa-calendar-check text-sm w-4 group-hover:text-blue-400 transition-colors"></i>
                        <span>Temujanji & Akad</span>
                    </div>
                </a>

            </nav>
        </div>

        <!-- Sidebar Bottom User Profile & Logout -->
        <div class="p-4 border-t border-slate-800/80 space-y-3">
            <div class="flex items-center justify-between px-2 text-xs">
                <div class="flex items-center gap-2.5">
                    <div class="w-8 h-8 rounded-full bg-blue-600 text-white font-bold flex items-center justify-center text-xs" id="sidebarUserAvatar">
                        <?= !empty($user_name) ? strtoupper(substr($user_name, 0, 2)) : '--' ?>
                    </div>
                    <div>
                        <strong class="text-xs font-bold text-white block leading-tight truncate max-w-[120px]" id="sidebarUserLabel"><?= !empty($user_name) ? htmlspecialchars($user_name) : '-' ?></strong>
                        <span class="text-[10px] text-slate-400 block font-mono" id="sidebarIcLabel"><?= !empty($user_ic) ? htmlspecialchars($user_ic) : '-' ?></span>
                    </div>
                </div>
                <a href="login.php" class="text-slate-400 hover:text-red-400 p-1.5 rounded-lg hover:bg-slate-800 transition" title="Log Keluar">
                    <i class="fa-solid fa-arrow-right-from-bracket text-xs"></i>
                </a>
            </div>
        </div>

    </aside>

    <!-- Sidebar Overlay for mobile -->
    <div id="sidebarOverlay" onclick="toggleSidebar()" class="fixed inset-0 bg-slate-900/60 z-30 hidden md:hidden backdrop-blur-xs"></div>


    <!-- ============================================================== -->
    <!-- MAIN CONTENT WRAPPER                                           -->
    <!-- ============================================================== -->
    <div class="md:pl-64 flex-1 flex flex-col min-h-screen bg-[#f8fafc]">
        
        <!-- ========================================================== -->
        <!-- TOP HEADER BAR                                             -->
        <!-- ========================================================== -->
        <header class="bg-white border-b border-slate-200/80 sticky top-0 z-30 px-4 sm:px-6 lg:px-8 py-3.5 flex items-center justify-between shadow-2xs">
            
            <!-- Left Side: Jurisdiction & Kariah Info -->
            <div class="flex items-center gap-3">
                <button type="button" onclick="toggleSidebar()" class="md:hidden text-slate-600 hover:text-slate-900 p-2 rounded-xl border border-slate-200 hover:bg-slate-50 transition shrink-0" title="Buka Menu">
                    <i class="fa-solid fa-bars text-base"></i>
                </button>

                <div class="flex items-center gap-2 flex-wrap text-xs">
                    <i class="fa-solid fa-landmark text-blue-600 text-sm"></i>
                    <span class="text-slate-500 font-semibold">Bidang Kuasa Negeri:</span>
                    <span class="bg-blue-50 text-blue-700 font-bold px-2.5 py-0.5 rounded-full text-[11px] flex items-center gap-1.5 border border-blue-200/60" id="headerJurisdictionBadge">
                        <span class="w-1.5 h-1.5 rounded-full bg-blue-600"></span>
                        <span id="headerJurisdictionText"><?= !empty($jurisdiction) ? htmlspecialchars($jurisdiction) : '-' ?></span>
                    </span>
                    <span class="text-slate-300 hidden sm:inline">•</span>
                    <span class="text-slate-500 font-medium hidden sm:inline" id="headerKariahText">Kariah <?= !empty($kariah_zone) ? 'Cawangan ' . htmlspecialchars($kariah_zone) : 'Belum Ditetapkan' ?></span>
                </div>
            </div>

            <!-- Right Side Actions & User Info -->
            <div class="flex items-center gap-3">
                
                <button type="button" onclick="kosongkanSemuaDokumen()" class="hidden sm:flex items-center gap-2 px-3 py-1.5 rounded-full border border-slate-200 bg-white hover:bg-slate-50 text-slate-700 text-xs font-bold transition shadow-2xs" title="Kosongkan semua muat naik fail">
                    <i class="fa-solid fa-rotate-left text-xs text-slate-500"></i>
                    <span>Kosongkan</span>
                </button>

                <!-- User Profile Pill -->
                <div class="flex items-center gap-2.5 pl-2 border-l border-slate-200">
                    <div class="w-8 h-8 rounded-full bg-slate-200 text-slate-700 flex items-center justify-center font-bold text-xs ring-2 ring-white">
                        <i class="fa-solid fa-user text-slate-500 text-xs"></i>
                    </div>
                    <div class="text-left hidden lg:block">
                        <span class="text-xs font-extrabold text-slate-900 block leading-tight"><?= !empty($user_name) ? htmlspecialchars($user_name) : '-' ?></span>
                        <span class="text-[10px] text-slate-500 font-bold block leading-tight"><?= !empty($user_name) ? 'Pemohon Sah' : 'Belum Log Masuk' ?></span>
                    </div>
                </div>

            </div>

        </header>


        <!-- ========================================================== -->
        <!-- MAIN DASHBOARD CONTENT AREA                                -->
        <!-- ========================================================== -->
        <main class="p-4 sm:p-6 lg:p-8 space-y-6 max-w-7xl mx-auto w-full">
            
            <!-- ------------------------------------------------------ -->
            <!-- 1. HERO CARD: DOKUMEN SOKONGAN MENGIKUT NEGERI         -->
            <!-- ------------------------------------------------------ -->
            <section class="bg-[#0b172a] rounded-3xl p-6 sm:p-8 text-white relative shadow-lg overflow-hidden border border-slate-800">
                
                <!-- Ambient decorative glow -->
                <div class="absolute -right-20 -bottom-20 w-80 h-80 bg-blue-600/20 rounded-full blur-3xl pointer-events-none"></div>

                <div class="relative z-10 space-y-4">
                    
                    <!-- Top Badge Row -->
                    <div class="flex items-center gap-2.5 flex-wrap">
                        <span class="bg-slate-900/80 border border-slate-700/80 text-amber-400 text-xs font-extrabold px-3 py-1 rounded-full flex items-center gap-2 shadow-xs">
                            <span class="w-2 h-2 rounded-full <?= !empty($reference_no) ? 'bg-amber-400 animate-pulse' : 'bg-slate-500' ?>"></span>
                            No. Rujukan: <?= !empty($reference_no) ? htmlspecialchars($reference_no) : '-' ?>
                        </span>
                        <span class="bg-blue-950/70 border border-blue-800/60 text-blue-300 text-xs font-semibold px-3 py-1 rounded-full flex items-center gap-1.5" id="heroSystemPill">
                            <i class="fa-solid fa-shield-halved text-blue-400 text-xs"></i>
                            <span id="heroSystemName">Sistem Bersepadu SPPIM (11 Negeri)</span>
                        </span>
                        <span class="bg-amber-500/20 border border-amber-400/40 text-amber-300 text-xs font-extrabold px-3 py-1 rounded-full flex items-center gap-1.5 shadow-xs">
                            <i class="fa-solid fa-user-shield text-amber-400 text-xs"></i>
                            No. Kad Pengenalan: <?= !empty($reference_no) ? 'Perlu Pengesahan Pegawai' : '-' ?>
                        </span>
                    </div>

                    <!-- Headline Title -->
                    <div class="max-w-3xl">
                        <h1 class="text-2xl sm:text-3xl font-extrabold tracking-tight text-white leading-tight">
                            Pusat Muat Naik Dokumen Sokongan Mengikut Negeri
                        </h1>
                        <p class="text-xs sm:text-sm text-slate-300 font-normal mt-2 leading-relaxed">
                            Senarai dokumen sokongan rasmi ini <strong class="text-amber-300">dijana dan disusun secara automatik</strong> mengikut enakmen undang-undang dan garis panduan jabatan agama Islam negeri tempat anda mendaftar. Setiap dokumen dilengkapi ruangan muat naik fail individu (PDF/JPG/PNG).
                        </p>
                    </div>

                    <!-- Dual Auto-Detected State Cards (Dikunci Mengikut Pendaftaran) -->
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-3 pt-2">
                        
                        <!-- 1. Pihak Lelaki State Card -->
                        <div class="bg-slate-900/90 border border-slate-700/80 rounded-2xl p-4 space-y-2.5">
                            <div class="flex items-center justify-between gap-2 flex-wrap">
                                <div class="flex items-center gap-2">
                                    <div class="w-7 h-7 rounded-lg bg-blue-600 text-white flex items-center justify-center text-xs">
                                        <i class="fa-solid fa-person"></i>
                                    </div>
                                    <span class="text-xs font-bold text-white">Negeri Pihak Lelaki:</span>
                                </div>
                                <span id="badgeNegeriLelaki" class="bg-blue-500/20 text-blue-300 border border-blue-400/30 text-[10px] font-extrabold px-2 py-0.5 rounded-md truncate max-w-[170px]">
                                    <?= htmlspecialchars($negeri_lelaki) ?>
                                </span>
                            </div>
                            <input type="hidden" id="selectNegeriLelaki" value="<?= htmlspecialchars($negeri_lelaki) ?>">
                            <div class="w-full bg-slate-800/90 text-white text-xs font-bold rounded-xl border border-slate-700 px-3 py-2.5 flex items-center justify-between gap-2">
                                <span id="displayNegeriLelaki" class="truncate"><?= htmlspecialchars($negeri_lelaki) ?></span>
                                <span class="text-[10px] text-emerald-400 font-extrabold shrink-0"><i class="fa-solid fa-lock mr-1"></i>Auto Daftar</span>
                            </div>
                        </div>

                        <!-- 2. Pihak Perempuan State Card -->
                        <div class="bg-slate-900/90 border border-slate-700/80 rounded-2xl p-4 space-y-2.5">
                            <div class="flex items-center justify-between gap-2 flex-wrap">
                                <div class="flex items-center gap-2">
                                    <div class="w-7 h-7 rounded-lg bg-pink-600 text-white flex items-center justify-center text-xs">
                                        <i class="fa-solid fa-person-dress"></i>
                                    </div>
                                    <span class="text-xs font-bold text-white">Negeri Pihak Perempuan:</span>
                                </div>
                                <span id="badgeNegeriPerempuan" class="bg-pink-500/20 text-pink-300 border border-pink-400/30 text-[10px] font-extrabold px-2 py-0.5 rounded-md truncate max-w-[170px]">
                                    <?= htmlspecialchars($negeri_perempuan) ?>
                                </span>
                            </div>
                            <input type="hidden" id="selectNegeriPerempuan" value="<?= htmlspecialchars($negeri_perempuan) ?>">
                            <div class="w-full bg-slate-800/90 text-white text-xs font-bold rounded-xl border border-slate-700 px-3 py-2.5 flex items-center justify-between gap-2">
                                <span id="displayNegeriPerempuan" class="truncate"><?= htmlspecialchars($negeri_perempuan) ?></span>
                                <span class="text-[10px] text-emerald-400 font-extrabold shrink-0"><i class="fa-solid fa-lock mr-1"></i>Auto Daftar</span>
                            </div>
                        </div>

                    </div>

                </div>

            </section>


            <!-- ------------------------------------------------------ -->
            <!-- 2. STATS & PROGRESS OVERVIEW BAR                       -->
            <!-- ------------------------------------------------------ -->
            <section class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
                
                <!-- Stat 1: Total Docs -->
                <div class="bg-white rounded-2xl p-4 sm:p-5 border border-slate-200/80 shadow-2xs flex items-center justify-between">
                    <div>
                        <span class="text-[11px] font-extrabold text-slate-400 uppercase tracking-wider block">Jumlah Diperlukan</span>
                        <strong class="text-2xl font-extrabold text-slate-900 block mt-1" id="statTotalCount">0</strong>
                        <span class="text-[10px] text-slate-500 font-medium" id="statNegeriText">Mengikut Negeri Melaka</span>
                    </div>
                    <div class="w-12 h-12 rounded-2xl bg-blue-50 text-blue-600 flex items-center justify-center text-xl shrink-0">
                        <i class="fa-regular fa-file-lines"></i>
                    </div>
                </div>

                <!-- Stat 2: Pending Approval Docs -->
                <div class="bg-white rounded-2xl p-4 sm:p-5 border border-slate-200/80 shadow-2xs flex items-center justify-between">
                    <div>
                        <span class="text-[11px] font-extrabold text-amber-600 uppercase tracking-wider block">Belum Diluluskan</span>
                        <strong class="text-2xl font-extrabold text-amber-700 block mt-1" id="statPendingApprovalCount">0</strong>
                        <span class="text-[10px] text-slate-500 font-medium">Menunggu kelulusan pegawai</span>
                    </div>
                    <div class="w-12 h-12 rounded-2xl bg-amber-50 text-amber-600 flex items-center justify-center text-xl shrink-0">
                        <i class="fa-solid fa-clock-rotate-left"></i>
                    </div>
                </div>

                <!-- Stat 3: Approved Docs -->
                <div class="bg-white rounded-2xl p-4 sm:p-5 border border-slate-200/80 shadow-2xs flex items-center justify-between">
                    <div>
                        <span class="text-[11px] font-extrabold text-emerald-600 uppercase tracking-wider block">Telah Diluluskan</span>
                        <strong class="text-2xl font-extrabold text-emerald-700 block mt-1" id="statApprovedCount">0</strong>
                        <span class="text-[10px] text-slate-500 font-medium">Disahkan pegawai pentadbiran</span>
                    </div>
                    <div class="w-12 h-12 rounded-2xl bg-emerald-50 text-emerald-600 flex items-center justify-center text-xl shrink-0">
                        <i class="fa-solid fa-circle-check"></i>
                    </div>
                </div>

                <!-- Stat 4: Officer Approval Gauge -->
                <div class="bg-white rounded-2xl p-4 sm:p-5 border border-slate-200/80 shadow-2xs flex flex-col justify-between space-y-2">
                    <div class="flex items-center justify-between">
                        <span class="text-[11px] font-extrabold text-slate-400 uppercase tracking-wider">Kelulusan Pegawai</span>
                        <span class="text-xs font-extrabold text-blue-700 font-mono" id="statPercentage">0%</span>
                    </div>
                    <div class="w-full h-3 bg-slate-100 rounded-full overflow-hidden">
                        <div id="statProgressBar" class="h-full bg-gradient-to-r from-blue-600 to-indigo-600 rounded-full transition-all duration-500 w-[0%]"></div>
                    </div>
                    <div class="flex items-center justify-between text-[10px] text-slate-400">
                        <span>Piawaian Pentadbiran</span>
                        <span id="statStatusLabel" class="font-bold text-amber-600">Menunggu Kelulusan</span>
                    </div>
                </div>

            </section>


            <!-- ------------------------------------------------------ -->
            <!-- 3. FILTER TABS & SEARCH BAR                            -->
            <!-- ------------------------------------------------------ -->
            <div class="bg-white rounded-2xl p-4 border border-slate-200/80 shadow-2xs flex flex-col md:flex-row md:items-center justify-between gap-3 flex-wrap">
                
                <!-- Category Tabs (Dynamically rendered depending on state) -->
                <div class="flex items-center gap-2 overflow-x-auto pb-1 md:pb-0" id="filterTabsContainer">
                    <!-- Populated via JavaScript -->
                </div>

                <!-- Quick Search Input & Print Button -->
                <div class="flex items-center gap-2.5">
                    <div class="relative w-full sm:w-60">
                        <input type="text" id="inputSearchDoc" oninput="cariDokumen(this.value)" placeholder="Cari nama dokumen..." class="w-full bg-slate-50 border border-slate-200 rounded-xl pl-9 pr-3 py-2 text-xs focus:bg-white focus:border-blue-500 outline-none transition">
                        <i class="fa-solid fa-magnifying-glass absolute left-3 top-2.5 text-slate-400 text-xs"></i>
                    </div>

                    <button type="button" onclick="window.print()" class="px-3.5 py-2 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-bold transition flex items-center gap-1.5 shrink-0" title="Cetak Senarai Semak">
                        <i class="fa-solid fa-print text-xs"></i>
                        <span class="hidden sm:inline">Cetak</span>
                    </button>
                </div>

            </div>


            <!-- ------------------------------------------------------ -->
            <!-- 4. DYNAMIC DOCUMENT LIST CARDS                         -->
            <!-- ------------------------------------------------------ -->
            <div class="space-y-4" id="documentCardsList">
                <!-- Injected via JavaScript renderDocumentList() -->
            </div>


            <!-- ------------------------------------------------------ -->
            <!-- 5. BOTTOM ACTIONS & LEGAL COMPLIANCE NOTICE            -->
            <!-- ------------------------------------------------------ -->
            <div class="bg-white rounded-3xl p-6 border border-slate-200/80 shadow-2xs space-y-4">
                
                <div class="bg-blue-50/70 border border-blue-200/80 rounded-2xl p-4 text-xs text-blue-950 flex items-start gap-3">
                    <i class="fa-solid fa-circle-info text-blue-600 text-base shrink-0 mt-0.5"></i>
                    <div class="space-y-1">
                        <strong class="font-bold text-slate-900 block">Peringatan Rasmi Muat Naik & Penyerahan Dokumen Fizikal:</strong>
                        <p class="text-slate-600 leading-relaxed font-normal">
                            Dokumen yang dimuat naik dalam format digital (PDF/JPG/PNG) akan disemak secara dalam talian oleh Pegawai Pemeriksa Jabatan Agama Islam. Sila bawa <strong>dokumen asal</strong> berserta salinan fizikal semasa menghadiri sesi temuduga atau temu janji di Pejabat Agama Islam Daerah.
                        </p>
                    </div>
                </div>

                <div class="flex flex-col sm:flex-row items-center justify-between gap-3 pt-2">
                    <a href="applicantDashboard.php" class="px-5 py-2.5 bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-bold rounded-xl transition flex items-center gap-2">
                        <i class="fa-solid fa-arrow-left"></i>
                        <span>Kembali ke Papan Pemuka</span>
                    </a>

                    <div class="flex items-center gap-2.5 flex-wrap">
                        <a href="applicationForm.php?step=5" class="px-5 py-2.5 bg-slate-800 hover:bg-slate-900 text-white text-xs font-bold rounded-xl transition flex items-center gap-2 shadow-xs">
                            <i class="fa-solid fa-pen-to-square"></i>
                            <span>Buka Borang Permohonan (Langkah 5)</span>
                        </a>

                        <button type="button" onclick="hantarDokumenSelesai()" class="px-6 py-2.5 bg-blue-600 hover:bg-blue-700 text-white text-xs font-bold rounded-xl shadow-xs transition flex items-center gap-2">
                            <i class="fa-solid fa-cloud-arrow-up"></i>
                            <span>Sahkan & Hantar Dokumen</span>
                        </button>
                    </div>
                </div>

            </div>

        </main>
    </div>


    <!-- ============================================================== -->
    <!-- MODAL: PREVIEW DOKUMEN PEMOHON (FAIL SEBENAR)                   -->
    <!-- ============================================================== -->
    <div id="modalPreviewDokumen" class="fixed inset-0 bg-slate-900/75 z-50 hidden backdrop-blur-xs flex items-center justify-center p-3 sm:p-5">
        <div class="bg-white rounded-3xl max-w-4xl w-full p-5 sm:p-6 shadow-2xl border border-slate-200 space-y-4 max-h-[94vh] flex flex-col">
            
            <div class="flex items-center justify-between pb-3 border-b border-slate-100 shrink-0">
                <div class="flex items-center gap-3 min-w-0">
                    <div class="w-10 h-10 rounded-xl bg-blue-100 text-blue-700 flex items-center justify-center font-bold text-lg shrink-0" id="previewModalIcon">
                        <i class="fa-regular fa-file-pdf"></i>
                    </div>
                    <div class="min-w-0">
                        <h4 class="text-sm font-extrabold text-slate-900 truncate" id="previewModalTitle">Pratonton Dokumen</h4>
                        <span class="text-[11px] text-slate-400 font-mono block truncate" id="previewModalFilename">-</span>
                    </div>
                </div>
                <div class="flex items-center gap-2 shrink-0">
                    <a id="previewModalExternalLink" href="#" target="_blank" rel="noopener noreferrer" class="px-3 py-1.5 bg-slate-100 hover:bg-blue-600 hover:text-white text-slate-700 text-xs font-bold rounded-xl transition inline-flex items-center gap-1.5" title="Buka di tab baharu">
                        <i class="fa-solid fa-arrow-up-right-from-square"></i>
                        <span class="hidden sm:inline">Tab Baharu</span>
                    </a>
                    <a id="previewModalDownloadLink" href="#" download class="px-3 py-1.5 bg-blue-600 hover:bg-blue-700 text-white text-xs font-bold rounded-xl transition inline-flex items-center gap-1.5" title="Muat turun fail">
                        <i class="fa-solid fa-download"></i>
                        <span class="hidden sm:inline">Muat Turun</span>
                    </a>
                    <button type="button" onclick="closeModal('modalPreviewDokumen')" class="text-slate-400 hover:text-slate-600 p-1.5 rounded-lg hover:bg-slate-100">
                        <i class="fa-solid fa-xmark text-lg"></i>
                    </button>
                </div>
            </div>

            <!-- Dynamic Real File Preview Container -->
            <div class="grow overflow-y-auto space-y-3">
                <div id="previewModalFileContainer" class="w-full bg-slate-900 rounded-2xl overflow-hidden border border-slate-200 flex items-center justify-center min-h-[420px] max-h-[580px]">
                    <!-- Injected dynamically -->
                </div>
                <div class="flex items-center justify-between text-xs text-slate-500 pt-1">
                    <span id="previewModalDocName" class="font-bold text-slate-700">-</span>
                    <span id="previewModalMeta" class="font-mono text-[11px] text-slate-400">-</span>
                </div>
            </div>

            <div class="flex items-center justify-between pt-3 border-t border-slate-100 shrink-0">
                <div class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-extrabold bg-emerald-50 text-emerald-700 border border-emerald-200">
                    <i class="fa-solid fa-circle-check"></i>
                    <span>Fail Disahkan Digital & Sedia Untuk Semakan Pegawai</span>
                </div>
                <button type="button" onclick="closeModal('modalPreviewDokumen')" class="px-4 py-2 text-xs font-bold text-slate-600 hover:bg-slate-100 rounded-xl transition">
                    Tutup
                </button>
            </div>

        </div>
    </div>


    <!-- ============================================================== -->
    <!-- JAVASCRIPT DATABASE & STATE CONTROLLERS                        -->
    <!-- ============================================================== -->
    <script>
        // MASTER DOCUMENT DATABASE BY STATE / SYSTEM
        const NEGERI_DOCUMENT_CONFIG = {
            // 1. SPPIM (11 Negeri / Wilayah)
            'sppim': {
                name: 'SPPIM (Sistem Pengurusan Perkahwinan Islam Malaysia)',
                systemBadge: 'Sistem Bersepadu SPPIM (11 Negeri)',
                negeriList: ['Melaka', 'Negeri Sembilan', 'Selangor', 'Perak', 'Kedah', 'Perlis', 'Terengganu', 'Johor', 'Kuala Lumpur', 'Putrajaya', 'Labuan'],
                hasGenderFilter: true,
                lelaki: [
                    { id: 'sppim_l_1', no: 1, title: 'BORANG PERMOHONAN UNTUK KEBENARAN BERKAHWIN', tag: 'Wajib', desc: 'Borang 2A Permohonan Kebenaran Berkahwin yang lengkap diisi dan ditandatangani' },
                    { id: 'sppim_l_2', no: 2, title: 'KAD PENGENALAN PEMOHON', tag: 'Perlu Pengesahan Pegawai', desc: 'Salinan MyKad pemohon lelaki yang jelas bahagian depan dan belakang' },
                    { id: 'sppim_l_3', no: 3, title: 'SIJIL KELAHIRAN BAGI WARGANEGARA MALAYSIA YANG TIDAK MEMPUNYAI KAD PENGENALAN (JIKA BERKENAAN)', tag: 'Jika Berkenaan', desc: 'Hanya jika pemohon tidak mempunyai MyKad atau dokumen pengenalan pengganti' },
                    { id: 'sppim_l_4', no: 4, title: 'BORANG PERMOHONAN UJIAN SARINGAN HIV PRA PERKAHWINAN KEMENTERIAN KESIHATAN MALAYSIA', tag: 'Wajib', desc: 'Borang saringan HIV KKM yang telah disahkan oleh Klinik Kesihatan Kerajaan' },
                    { id: 'sppim_l_5', no: 5, title: 'SIJIL/ SURAT/ KAD PERAKUAN ISLAM BAGI SAUDARA BARU. PENGESAHAN DAN PENDAFTARAN DI JABATAN AGAMA ISLAM NEGERI / MAJLIS AGAMA ISLAM NEGERI (JIKA MEMELUK ISLAM DI LUAR NEGARA)', tag: 'Jika Berkenaan', desc: 'Pengesahan dan pendaftaran rasmi di JAIN / MAIN' },
                    { id: 'sppim_l_6', no: 6, title: 'PEMAKLUMAN KEPUTUSAN UJIAN SARINGAN HIV JABATAN AGAMA ISLAM NEGERI', tag: 'Wajib', desc: 'Slip perakuan atau pemakluman rasmi keputusan ujian HIV' },
                    { id: 'sppim_l_7', no: 7, title: 'KEBENARAN MAJIKAN JIKA POLIS ATAU TENTERA', tag: 'Polis/Tentera', desc: 'Surat rasmi kelulusan perkahwinan daripada ketua jabatan atau markas formasi' },
                    { id: 'sppim_l_8', no: 8, title: 'SURAT KEBENARAN MAHKAMAH SYARIAH BAGI PEMOHON BAWAH UMUR', tag: 'Bawah Umur', desc: 'Perintah kebenaran berkahwin di bawah umur daripada Hakim Mahkamah Syariah' },
                    { id: 'sppim_l_9', no: 9, title: 'PERINTAH BERSALING DARI MAHKAMAH SYARIAH NEGERI TEMPAT BERKAHWIN SEKIRANYA PEMOHON MENDAPAT PERINTAH / PENGHAKIMAN DARIPADA NEGERI PEMOHON BAGI KES BAWAH UMUR (JIKA BERKAITAN)', tag: 'Jika Berkaitan', desc: 'Perintah timbal balik Mahkamah Syariah antara negeri jika berkaitan kes bawah umur' },
                    { id: 'sppim_l_10', no: 10, title: 'GAMBAR LELAKI BERUKURAN PASPORT BERLATAR BELAKANG PUTIH', tag: 'Wajib', desc: 'Gambar terkini pemohon lelaki ukuran pasport dengan latar belakang putih' },
                    { id: 'sppim_l_11', no: 11, title: 'PENGESAHAN TEMPAT TINGGAL JIKA ALAMAT DALAM KAD PENGENALAN BUKAN DARI DAERAH / NEGERI TEMPAT PERMOHONAN', tag: 'Bermastautin', desc: 'Surat akuan bermastautin / pengesahan majikan / bil utiliti / penghulu atau ketua kariah' },
                    { id: 'sppim_l_12', no: 12, title: 'SIJIL KURSUS PRAPERKAHWINAN BERDASARKAN MODUL BERSEPADU KURSUS PRAPERKAHWINAN ISLAM (MBKPI) ATAU SIJIL TEMUDUGA PERKAHWINAN ISLAM NEGERI MELAKA (TERUNA BERUMUR 45 TAHUN DAN KE ATAS)', tag: 'Wajib', desc: 'Sijil MBKPI yang sah atau sijil temuduga khas perkahwinan JAIM jika teruna 45 tahun ke atas' },
                    { id: 'sppim_l_13', no: 13, title: 'KAD PENGENALAN / PASPORT PASANGAN', tag: 'Perlu Pengesahan Pegawai', desc: 'Salinan MyKad atau pasport bakal isteri' }
                ],
                perempuan: [
                    { id: 'sppim_p_1', no: 1, title: 'BORANG PERMOHONAN UNTUK KEBENARAN BERKAHWIN', tag: 'Wajib', desc: 'Borang 2 Permohonan Kebenaran Berkahwin Perempuan yang lengkap diisi' },
                    { id: 'sppim_p_2', no: 2, title: 'KAD PENGENALAN PEMOHON', tag: 'Perlu Pengesahan Pegawai', desc: 'Salinan MyKad pemohon perempuan depan dan belakang' },
                    { id: 'sppim_p_3', no: 3, title: 'SIJIL KELAHIRAN BAGI WARGANEGARA MALAYSIA YANG TIDAK MEMPUNYAI KAD PENGENALAN (JIKA BERKENAAN)', tag: 'Jika Berkenaan', desc: 'Bagi warganegara tanpa kad pengenalan rasmi' },
                    { id: 'sppim_p_4', no: 4, title: 'BORANG PERMOHONAN UJIAN SARINGAN HIV PRA PERKAHWINAN KEMENTERIAN KESIHATAN MALAYSIA', tag: 'Wajib', desc: 'Keputusan ujian saringan HIV klinik kesihatan kerajaan yang sah' },
                    { id: 'sppim_p_5', no: 5, title: 'SIJIL/ SURAT/ KAD PERAKUAN ISLAM BAGI SAUDARA BARU. PENGESAHAN DAN PENDAFTARAN DI JABATAN AGAMA ISLAM NEGERI / MAJLIS AGAMA ISLAM NEGERI (JIKA MEMELUK ISLAM DI LUAR NEGARA)', tag: 'Jika Berkenaan', desc: 'Pengesahan dan Pendaftaran di JAIN/MAIN' },
                    { id: 'sppim_p_6', no: 6, title: 'KEBENARAN MAJIKAN JIKA POLIS ATAU TENTERA', tag: 'Polis/Tentera', desc: 'Surat pelepasan dan kebenaran berkahwin daripada majikan beruniform' },
                    { id: 'sppim_p_7', no: 7, title: 'KAD PENGENALAN / PASPORT PASANGAN', tag: 'Perlu Pengesahan Pegawai', desc: 'Salinan MyKad / Pasport bakal suami' },
                    { id: 'sppim_p_8', no: 8, title: 'KAD PENGENALAN WALI', tag: 'Perlu Pengesahan Pegawai', desc: 'Salinan MyKad wali yang sah' },
                    { id: 'sppim_p_9', no: 9, title: 'SIJIL KEMATIAN WALI MUJBIR (BAPA DAN DATUK) JIKA BERKENAAN', tag: 'Jika Berkenaan', desc: 'Sijil kematian asal/cabutan jika bapa atau datuk telah meninggal dunia' },
                    { id: 'sppim_p_10', no: 10, title: 'GAMBAR PEREMPUAN BERTUDUNG BERUKURAN PASPORT BERLATAR BELAKANG PUTIH', tag: 'Wajib', desc: 'Gambar ukuran pasport terkini bertudung kemas berlatar belakang putih' },
                    { id: 'sppim_p_11', no: 11, title: 'PERINTAH PENGHAKIMAN MAHKAMAH SYARIAH BAGI PEMOHON BAWAH UMUR / WALI HAKIM / WALI ENGGAN / JANDA BERHIAS', tag: 'Jika Berkaitan', desc: 'Perintah Mahkamah Syariah bagi kes-kes berstatus khas' },
                    { id: 'sppim_p_12', no: 12, title: 'SIJIL KURSUS PRAPERKAHWINAN BERDASARKAN MODUL BERSEPADU KURSUS PRAPERKAHWINAN ISLAM (MBKPI) ATAU SIJIL TEMUDUGA PERKAHWINAN ISLAM NEGERI MELAKA (DARA BERUMUR 45 TAHUN DAN KE ATAS)', tag: 'Wajib', desc: 'Sijil MBKPI atau sijil temuduga perkahwinan Melaka bagi dara 45 tahun ke atas' },
                    { id: 'sppim_p_13', no: 13, title: 'SIJIL KELAHIRAN PEMOHON DAN WALI JIKA WALI ADALAH SAUDARA LELAKI SEIBU SEBAPA ATAU SEBAPA YANG SAH BERDAFTAR DI MALAYSIA ATAU TELAH DISAHKAN OLEH PEJABAT KEDUTAAN DI NEGARANYA DI MALAYSIA (JIKA BERKENAAN)', tag: 'Jika Berkenaan', desc: 'Sijil kelahiran bagi membuktikan nasab keturunan wali' },
                    { id: 'sppim_p_14', no: 14, title: 'SURAT PERAKUAN NIKAH ATAU SURAT PERAKUAN CERAI ATAU SURAT PERAKUAN RUJU’ IBU BAPA YANG TERDAPAT TARIKH NIKAH IBU BAPA YANG SAH BERDAFTAR DI MALAYSIA ATAU TELAH DISAHKAN OLEH PEJABAT KEDUTAAN NEGARANYA DI MALAYSIA', tag: 'Wajib', desc: 'Sijil nikah ibu bapa pemohon bagi membuktikan tarikh nikah dan kesahtarafan' },
                    { id: 'sppim_p_15', no: 15, title: 'DOKUMEN KEBENARAN BERKAHWIN DARI PASANGAN (BAGI PASANGAN BUKAN WARGANEGARA, DOKUMEN KEBENARAN HENDAKLAH DIKELUARKAN OLEH BADAN BERAUTORITI DI NEGARA TERSEBUT ATAU KEDUTAAN MEREKA DI MALAYSIA DAN DISAHKAN OLEH BAHAGIAN KONSULAR, WISMA PUTRA, KEMENTERIAN LUAR NEGERI)', tag: 'Bukan Warganegara', desc: 'Pengesahan kedutaan dan Konsular Wisma Putra Kementerian Luar Negeri' },
                    { id: 'sppim_p_16', no: 16, title: 'BORANG WAKALAH WALI (JIKA WALI BERHASRAT UNTUK MEWAKILKAN KEPADA SESEORANG YANG LAIN SEBAGAI JURUNIKAH)', tag: 'Jika Berkenaan', desc: 'Surat wakalah wali rasmi jika akad diwakilkan' },
                    { id: 'sppim_p_17', no: 17, title: 'BORANG SUSUNAN TERTIB WALI (JIKA WALI BUKAN WALI MUJBIR NYATAKAN PADA KETERANGAN SAMA ADA TIADA ATAU TELAH MENINGGAL DUNIA)', tag: 'Jika Berkenaan', desc: 'Jadual susunan tertib wali mengikut hukum syarak' },
                    { id: 'sppim_p_18', no: 18, title: 'BORANG PENGESAHAN TANDATANGAN WALI', tag: 'Wajib', desc: 'Borang persetujuan dan pengesahan tandatangan wali di hadapan pendaftar kariah' },
                    { id: 'sppim_p_19', no: 19, title: 'PENGESAHAN TEMPAT TINGGAL JIKA ALAMAT DALAM KAD PENGENALAN BUKAN DARI DAERAH / NEGERI TEMPAT PERMOHONAN', tag: 'Bermastautin', desc: 'Surat pengesahan majikan / penghulu / bil utiliti' },
                    { id: 'sppim_p_20', no: 20, title: 'PERINTAH BERSALING DARI MAHKAMAH SYARIAH NEGERI TEMPAT BERKAHWIN SEKIRANYA PEMOHON MENDAPAT PERINTAH / PENGHAKIMAN DARIPADA NEGERI PEMOHON BAGI KES BAWAH UMUR / WALI ENGGAN / WALI HAKIM / WALI RAJA', tag: 'Jika Berkaitan', desc: 'Perintah timbal balik mahkamah syariah negeri tempat berkahwin' },
                    { id: 'sppim_p_21', no: 21, title: 'PEMAKLUMAN KEPUTUSAN UJIAN SARINGAN HIV JABATAN AGAMA ISLAM NEGERI', tag: 'Wajib', desc: 'Borang pemakluman HIV rasmi JAIM/JAIN' },
                    { id: 'sppim_p_22', no: 22, title: 'SIJIL NIKAH IBU BAPA WALI JIKA WALI SELAIN WALI MUJBIR DAN WALI SAUDARA SEIBU SEBAPA ATAU SEBAPA YANG AKAN MENJADI WALI YANG SAH BERDAFTAR DI MALAYSIA ATAU TELAH DISAHKAN OLEH PEJABAT KEDUTAAN NEGARANYA DI MALAYSIA', tag: 'Jika Berkenaan', desc: 'Bagi wali selain wali mujbir (cth: bapa saudara / datuk saudara)' }
                ]
            },

            // 2. Sarawak
            'sarawak': {
                name: 'Jabatan Agama Islam Sarawak (JAIS)',
                systemBadge: 'Sistem Negeri: Sarawak (JAIS)',
                negeriList: ['Sarawak'],
                hasGenderFilter: true,
                lelaki: [
                    { id: 'swk_l_1', no: 1, title: 'Salinan IC/passport pemohon lelaki yang disahkan', tag: 'Perlu Pengesahan Pegawai', desc: 'Salinan MyKad atau pasport pemohon lelaki dengan pengesahan pegawai' },
                    { id: 'swk_l_2', no: 2, title: 'Salinan IC/passport bakal isteri yang disahkan', tag: 'Perlu Pengesahan Pegawai', desc: 'Salinan MyKad atau pasport pemohon perempuan dengan pengesahan pegawai' },
                    { id: 'swk_l_3', no: 3, title: 'Sijil Kursus Pra-Perkahwinan atau pernyataan lulus temuduga', tag: 'Wajib', desc: 'Sijil MBKPI atau akuan lulus temuduga khas perkahwinan JAIS' },
                    { id: 'swk_l_4', no: 4, title: 'Pengesahan status pemohon oleh majikan/penghulu/ketua masyarakat (warganegara Malaysia)', tag: 'Wajib', desc: 'Surat perakuan bujang/status daripada Ketua Kaum/Penghulu/Majikan' },
                    { id: 'swk_l_5', no: 5, title: 'Sijil cabutan kematian isteri atau Surat Perakuan Cerai (bagi duda)', tag: 'Mengikut Status', desc: 'Dokumen pembubaran perkahwinan terdahulu pemohon lelaki' },
                    { id: 'swk_l_6', no: 6, title: 'Dokumen pengislaman — bagi pasangan mualaf', tag: 'Jika Mualaf', desc: 'Kad Perakuan Masuk Islam JAIS / Majlis Islam Sarawak' },
                    { id: 'swk_l_7', no: 7, title: 'Kelulusan/kebenaran Ketua Jabatan/majikan — polis/tentera', tag: 'Polis/Tentera', desc: 'Bagi anggota beruniform PDRM atau ATM' },
                    { id: 'swk_l_8', no: 8, title: 'Kelulusan Kedutaan/Konsulat/KUA — bagi warganegara asing dari negara tertentu', tag: 'Bukan Warganegara', desc: 'Surat kebenaran kedutaan dan pengesahan imigresen' }
                ],
                perempuan: [
                    { id: 'swk_p_1', no: 1, title: 'Salinan IC/passport pemohon perempuan yang disahkan', tag: 'Perlu Pengesahan Pegawai', desc: 'Salinan MyKad atau pasport pemohon perempuan dengan pengesahan pegawai' },
                    { id: 'swk_p_2', no: 2, title: 'Salinan IC/passport bakal suami yang disahkan', tag: 'Perlu Pengesahan Pegawai', desc: 'Salinan MyKad atau pasport bakal suami dengan pengesahan pegawai' },
                    { id: 'swk_p_3', no: 3, title: 'Salinan IC/passport wali yang disahkan', tag: 'Perlu Pengesahan Pegawai', desc: 'Salinan MyKad atau pasport wali yang disahkan oleh pegawai' },
                    { id: 'swk_p_4', no: 4, title: 'Salinan Surat Perakuan Nikah / Surat Perakuan Cerai ibu dan bapa pemohon perempuan yang disahkan', tag: 'Wajib', desc: 'Bagi membuktikan kesahtarafan dan susunan wali nasab' },
                    { id: 'swk_p_5', no: 5, title: 'Sijil Kursus Pra-Perkahwinan atau pernyataan lulus temuduga', tag: 'Wajib', desc: 'Sijil MBKPI atau akuan lulus temuduga khas perkahwinan JAIS' },
                    { id: 'swk_p_6', no: 6, title: 'Sijil cabutan kematian wali — jika bapa kandung meninggal', tag: 'Jika Berkaitan', desc: 'Cabutan sijil kematian wali daripada JPN Sarawak' },
                    { id: 'swk_p_7', no: 7, title: 'Sijil cabutan kematian suami atau Surat Perakuan Cerai — bagi janda/balu', tag: 'Mengikut Status', desc: 'Dokumen pembubaran perkahwinan terdahulu pemohon perempuan' },
                    { id: 'swk_p_8', no: 8, title: 'Dokumen pengislaman — bagi pasangan mualaf', tag: 'Jika Mualaf', desc: 'Kad Perakuan Masuk Islam JAIS / Majlis Islam Sarawak' },
                    { id: 'swk_p_9', no: 9, title: 'Pengesahan status pemohon oleh majikan/penghulu/ketua masyarakat (warganegara Malaysia)', tag: 'Wajib', desc: 'Surat perakuan bujang/status daripada Ketua Kaum/Penghulu/Majikan' },
                    { id: 'swk_p_10', no: 10, title: 'Kelulusan/kebenaran Ketua Jabatan/majikan — polis/tentera', tag: 'Polis/Tentera', desc: 'Bagi anggota beruniform PDRM atau ATM' },
                    { id: 'swk_p_11', no: 11, title: 'Kelulusan Kedutaan/Konsulat/KUA — bagi warganegara asing dari negara tertentu', tag: 'Bukan Warganegara', desc: 'Surat kebenaran kedutaan dan pengesahan imigresen' }
                ]
            },

            // 3. Sabah
            'sabah': {
                name: 'Jabatan Hal Ehwal Agama Islam Negeri Sabah (JHEAINS)',
                systemBadge: 'Sistem Negeri: Sabah (JHEAINS)',
                negeriList: ['Sabah'],
                hasGenderFilter: true,
                lelaki: [
                    { id: 'sbh_l_1', no: 1, title: 'Salinan IC/passport pemohon lelaki yang disahkan', tag: 'Perlu Pengesahan Pegawai', desc: 'Salinan MyKad pemohon lelaki yang disahkan oleh pegawai' },
                    { id: 'sbh_l_2', no: 2, title: 'Salinan IC/passport bakal isteri yang disahkan', tag: 'Perlu Pengesahan Pegawai', desc: 'Salinan MyKad bakal isteri yang disahkan' },
                    { id: 'sbh_l_3', no: 3, title: 'Sijil Kursus Kahwin — bagi yang bujang dan pemastautin Sabah', tag: 'Wajib', desc: 'Sijil Kursus Pra-Perkahwinan Islam diiktiraf JHEAINS/JAKIM' },
                    { id: 'sbh_l_4', no: 4, title: 'Laporan Saringan Ujian HIV — wajib', tag: 'Mandatori KKM', desc: 'Laporan ujian HIV dari Klinik Kesihatan Kerajaan' },
                    { id: 'sbh_l_5', no: 5, title: 'Surat Kebenaran Berkahwin Majikan — anggota tentera/polis sahaja', tag: 'Polis/Tentera', desc: 'Surat kebenaran daripada pihak berkuasa tentera/polis' },
                    { id: 'sbh_l_6', no: 6, title: 'Sijil Cerai / Sijil Mati isteri — bagi duda', tag: 'Mengikut Status', desc: 'Surat cerai mahkamah atau cabutan sijil mati isteri' },
                    { id: 'sbh_l_7', no: 7, title: 'Jika mualaf: Sijil/Kad Islam', tag: 'Jika Mualaf', desc: 'Dokumen perakuan memeluk agama Islam' }
                ],
                perempuan: [
                    { id: 'sbh_p_1', no: 1, title: 'Salinan IC/passport pemohon perempuan yang disahkan', tag: 'Perlu Pengesahan Pegawai', desc: 'Salinan MyKad pemohon perempuan yang disahkan' },
                    { id: 'sbh_p_2', no: 2, title: 'Salinan IC/passport bakal suami yang disahkan', tag: 'Perlu Pengesahan Pegawai', desc: 'Salinan MyKad bakal suami yang disahkan' },
                    { id: 'sbh_p_3', no: 3, title: 'Sijil Kursus Kahwin — bagi yang bujang dan pemastautin Sabah', tag: 'Wajib', desc: 'Sijil Kursus Pra-Perkahwinan Islam diiktiraf JHEAINS/JAKIM' },
                    { id: 'sbh_p_4', no: 4, title: 'Laporan Saringan Ujian HIV — wajib', tag: 'Mandatori KKM', desc: 'Laporan ujian HIV dari Klinik Kesihatan Kerajaan' },
                    { id: 'sbh_p_5', no: 5, title: 'Dokumen wali: Salinan IC wali yang disahkan', tag: 'Perlu Pengesahan Pegawai', desc: 'Salinan MyKad wali yang disahkan' },
                    { id: 'sbh_p_6', no: 6, title: 'Dokumen wali: Sijil nikah wali yang disahkan', tag: 'Wajib (Wali)', desc: 'Salinan surat perakuan nikah ibu bapa pemohon perempuan' },
                    { id: 'sbh_p_7', no: 7, title: 'Dokumen wali: Sijil kematian wali jika meninggal', tag: 'Jika Berkaitan', desc: 'Sijil kematian bapa jika berpindah kepada wali seterusnya' },
                    { id: 'sbh_p_8', no: 8, title: 'Sijil Cerai / Sijil Mati suami — bagi balu/janda', tag: 'Mengikut Status', desc: 'Surat cerai mahkamah atau cabutan sijil mati bekas suami' },
                    { id: 'sbh_p_9', no: 9, title: 'Surat Kebenaran Berkahwin Majikan — anggota tentera/polis sahaja', tag: 'Polis/Tentera', desc: 'Surat kebenaran majikan beruniform' },
                    { id: 'sbh_p_10', no: 10, title: 'Jika mualaf: Sijil/Kad Islam', tag: 'Jika Mualaf', desc: 'Dokumen perakuan memeluk agama Islam' }
                ]
            },

            // 4. Penang (Pulau Pinang)
            'penang': {
                name: 'Jabatan Hal Ehwal Agama Islam Pulau Pinang (JHEAIPP)',
                systemBadge: 'Sistem Negeri: Pulau Pinang (JHEAIPP)',
                negeriList: ['Pulau Pinang'],
                hasGenderFilter: true,
                lelaki: [
                    { id: 'png_l_1', no: 1, title: 'Borang 1 – Permohonan Kebenaran Berkahwin Lelaki', tag: 'Wajib', desc: 'Borang 1 JHEAIPP yang lengkap diisi' },
                    { id: 'png_l_2', no: 2, title: 'Salinan IC/passport pemohon lelaki yang disahkan', tag: 'Perlu Pengesahan', desc: 'Salinan kad pengenalan pemohon lelaki yang telah disahkan' },
                    { id: 'png_l_3', no: 3, title: 'Salinan IC/passport pemohon perempuan yang disahkan', tag: 'Perlu Pengesahan', desc: 'Salinan kad pengenalan bakal isteri yang disahkan' },
                    { id: 'png_l_4', no: 4, title: 'Salinan IC/passport wali yang disahkan', tag: 'Perlu Pengesahan', desc: 'Salinan kad pengenalan wali bakal isteri' },
                    { id: 'png_l_5', no: 5, title: 'Salinan Sijil Kursus Pra-Perkahwinan', tag: 'Wajib', desc: 'Sijil MBKPI yang sah' },
                    { id: 'png_l_6', no: 6, title: 'Keputusan Ujian Saringan HIV', tag: 'Mandatori KKM', desc: 'Keputusan ujian saringan HIV klinik kesihatan kerajaan' },
                    { id: 'png_l_7', no: 7, title: 'Surat Perakuan Perceraian — jika bercerai', tag: 'Mengikut Status', desc: 'Bagi pemohon lelaki berstatus duda' },
                    { id: 'png_l_8', no: 8, title: 'Salinan surat/kad pengislaman — jika mualaf', tag: 'Jika Mualaf', desc: 'Kad pengislaman daripada MAINPP atau JAIN' },
                    { id: 'png_l_9', no: 9, title: 'Kelulusan KAGAT/PDRM — jika tentera/polis', tag: 'Polis/Tentera', desc: 'Surat kelulusan pihak berkuasa keselamatan' },
                    { id: 'png_l_10', no: 10, title: 'Surat kelulusan berkahwin daripada Kedutaan + Jabatan Imigresen — bagi bukan warganegara', tag: 'Bukan Warganegara', desc: 'Surat kebenaran berkahwin dari kedutaan dan pas imigresen yang sah' },
                    { id: 'png_l_11', no: 11, title: 'Pengesahan ketulenan dokumen oleh Kementerian Luar — bagi bukan warganegara', tag: 'Bukan Warganegara', desc: 'Pengesahan Konsular Wisma Putra' }
                ],
                perempuan: [
                    { id: 'png_p_1', no: 1, title: 'Salinan kad pengenalan pemohon, bakal suami dan wali atau pasport (Jika pemohon warganegara asing)', tag: 'Perlu Pengesahan', desc: 'Dokumen pengenalan diri 3 pihak utama yang disahkan' },
                    { id: 'png_p_2', no: 2, title: 'Salinan Sijil Kursus Pra Perkahwinan', tag: 'Wajib', desc: 'Sijil kursus kahwin MBKPI pemohon perempuan' },
                    { id: 'png_p_3', no: 3, title: 'Borang Ujian Saringan HIV', tag: 'Mandatori KKM', desc: 'Laporan keputusan ujian saringan HIV klinik kerajaan' },
                    { id: 'png_p_4', no: 4, title: 'Surat Perakuan Perceraian (jika pemohon janda)', tag: 'Mengikut Status', desc: 'Sijil cerai yang disahkan oleh Mahkamah/JAIN' },
                    { id: 'png_p_5', no: 5, title: 'Salinan kenyataan Islam (jika pemohon memeluk Islam)', tag: 'Jika Mualaf', desc: 'Sijil/kad akuan masuk Islam' },
                    { id: 'png_p_6', no: 6, title: 'Salinan Sijil Perakuan Nikah Ibu Bapa Kandung (jika berkenaan)', tag: 'Wajib', desc: 'Bagi membuktikan tarikh perkahwinan ibu bapa' },
                    { id: 'png_p_7', no: 7, title: 'Surat Akuan Bersumpah jika Salinan Sijil Perakuan Nikah Ibu Bapa tidak ada', tag: 'Jika Tiada Sijil Nikah', desc: 'Akuan sumpah di hadapan Pesuruhjaya Sumpah' },
                    { id: 'png_p_8', no: 8, title: 'Kelulusan daripada KAGAT/PDRM (jika anggota Tentera/Polis)', tag: 'Polis/Tentera', desc: 'Surat kebenaran perkahwinan majikan bersenjata' },
                    { id: 'png_p_9', no: 9, title: 'Borang wakalah wali (jika perempuan yang walinya mahu mewakilkan akad nikah)', tag: 'Jika Berkenaan', desc: 'Wakalah wali rasmi jika akad diwakilkan' },
                    { id: 'png_p_10', no: 10, title: 'Salinan Sijil Kematian (jika suami atau bapa meninggal dunia)', tag: 'Jika Berkaitan', desc: 'Sijil kematian suami bagi balu atau bapa bagi perpindahan wali' }
                ]
            },

            // 5. Pahang
            'pahang': {
                name: 'Jabatan Agama Islam Pahang (JAIP)',
                systemBadge: 'Sistem Negeri: Pahang (JAIP)',
                negeriList: ['Pahang'],
                hasGenderFilter: true,
                lelaki: [
                    { id: 'phg_l_1', no: 1, title: 'Slip permohonan online yang dicetak', tag: 'Wajib', desc: 'Slip permohonan dari portal e-Munakahat JAIP' },
                    { id: 'phg_l_2', no: 2, title: 'Salinan IC / passport', tag: 'Perlu Pengesahan', desc: 'Salinan MyKad atau pasport pemohon lelaki' },
                    { id: 'phg_l_3', no: 3, title: 'Akuan pemastautinan — jika alamat IC berbeza dengan alamat semasa', tag: 'Bermastautin', desc: 'Pengesahan mastautin oleh Penghulu / JKKK / Ketua Kampung' },
                    { id: 'phg_l_4', no: 4, title: 'Pengesahan Ujian Saringan HIV daripada Klinik Kesihatan Kerajaan Malaysia', tag: 'Mandatori KKM', desc: 'Laporan ujian HIV yang masih sah tempoh 6 bulan' },
                    { id: 'phg_l_5', no: 5, title: 'Salinan surat/kad memeluk Islam — jika saudara Muslim', tag: 'Jika Mualaf', desc: 'Kad akuan masuk Islam' },
                    { id: 'phg_l_6', no: 6, title: 'Surat kebenaran pihak berkuasa — jika anggota tentera/polis', tag: 'Polis/Tentera', desc: 'Kebenaran bertulis daripada ketua formasi' },
                    { id: 'phg_l_7', no: 7, title: 'Salinan IC/passport saksi — Borang 2', tag: 'Wajib', desc: 'Salinan dokumen pengenalan 2 orang saksi perkahwinan' },
                    { id: 'phg_l_8', no: 8, title: 'Bayaran permohonan', tag: 'Resit Bayaran', desc: 'Resit bayaran permohonan kebenaran nikah JAIP' },
                    { id: 'phg_l_9', no: 9, title: 'Asal + salinan Sijil Kursus Pra-Perkahwinan (Teruna/Dara)', tag: 'Status Teruna', desc: 'Sijil modul kursus kahwin MBKPI' },
                    { id: 'phg_l_10', no: 10, title: 'Dokumen perceraian atau kematian pasangan mengikut keadaan (Duda/Balu)', tag: 'Mengikut Status', desc: 'Surat cerai atau sijil kematian bekas isteri' },
                    { id: 'phg_l_11', no: 11, title: 'Kebenaran berpoligami daripada Mahkamah Syariah (Poligami)', tag: 'Poligami', desc: 'Perintah kebenaran poligami Mahkamah Tinggi Syariah' },
                    { id: 'phg_l_12', no: 12, title: 'Dokumen tambahan bagi bukan warganegara (pengesahan status, majikan/pengajian, kedutaan, imigresen)', tag: 'Bukan Warganegara', desc: 'Surat kedutaan dan pas visa sah' }
                ],
                perempuan: [
                    { id: 'phg_p_1', no: 1, title: 'Slip permohonan online yang dicetak', tag: 'Wajib', desc: 'Cetakan slip permohonan nikah perempuan JAIP' },
                    { id: 'phg_p_2', no: 2, title: 'Salinan IC / passport pemohon perempuan', tag: 'Perlu Pengesahan', desc: 'Salinan MyKad pemohon yang jelas' },
                    { id: 'phg_p_3', no: 3, title: 'Salinan IC wali yang disahkan', tag: 'Perlu Pengesahan', desc: 'Salinan kad pengenalan wali nasab' },
                    { id: 'phg_p_4', no: 4, title: 'Asal + salinan sijil kelahiran pemohon dan wali selain bapa/datuk', tag: 'Jika Berkaitan', desc: 'Membuktikan susunan keturunan wali selain bapa kandung' },
                    { id: 'phg_p_5', no: 5, title: 'Asal + salinan sijil kematian wali — jika wali meninggal', tag: 'Jika Berkaitan', desc: 'Sijil kematian bapa atau datuk jika meninggal' },
                    { id: 'phg_p_6', no: 6, title: 'Asal + salinan surat perakuan nikah/cerai ibu bapa kandung', tag: 'Wajib', desc: 'Bagi mengesahkan tarikh pernikahan ibu bapa kandung' },
                    { id: 'phg_p_7', no: 7, title: 'Borang 4 — persetujuan/wakalah wali jika berkaitan', tag: 'Borang 4', desc: 'Borang persetujuan dan wakalah wali perkahwinan JAIP' },
                    { id: 'phg_p_8', no: 8, title: 'Kebenaran berkahwin lelaki — jika lelaki luar daerah/negeri/negara', tag: 'Jika Pasangan Luar', desc: 'Surat kebenaran berkahwin pihak lelaki dari JAIN/negeri berkenaan' },
                    { id: 'phg_p_9', no: 9, title: 'Pengesahan Ujian Saringan HIV daripada Klinik Kesihatan Kerajaan Malaysia', tag: 'Mandatori KKM', desc: 'Keputusan ujian saringan HIV' },
                    { id: 'phg_p_10', no: 10, title: 'Asal + salinan Sijil Kursus Pra-Perkahwinan (Dara)', tag: 'Status Dara', desc: 'Sijil MBKPI yang sah' },
                    { id: 'phg_p_11', no: 11, title: 'Dokumen perceraian atau kematian pasangan mengikut keadaan (Janda/Balu)', tag: 'Mengikut Status', desc: 'Surat perakuan cerai atau sijil kematian suami' },
                    { id: 'phg_p_12', no: 12, title: 'Surat kebenaran pihak berkuasa — jika anggota tentera/polis', tag: 'Polis/Tentera', desc: 'Bagi anggota wanita beruniform' },
                    { id: 'phg_p_13', no: 13, title: 'Salinan surat/kad memeluk Islam — jika saudara Muslim', tag: 'Jika Mualaf', desc: 'Kad perakuan masuk Islam' }
                ]
            },

            // 6. Kelantan
            'kelantan': {
                name: 'Jabatan Hal Ehwal Agama Islam Negeri Kelantan (JAHEAIK)',
                systemBadge: 'Sistem Negeri: Kelantan (JAHEAIK)',
                negeriList: ['Kelantan'],
                hasGenderFilter: true,
                lelaki: [
                    { id: 'klt_l_1', no: 1, title: 'Salinan IC/passport pemohon lelaki yang disahkan', tag: 'Wajib', optional: false, desc: 'Salinan MyKad atau pasport pemohon lelaki yang telah disahkan' },
                    { id: 'klt_l_2', no: 2, title: 'Salinan IC/passport pemohon perempuan yang disahkan', tag: 'Wajib', optional: false, desc: 'Salinan MyKad atau pasport pemohon perempuan yang telah disahkan' },
                    { id: 'klt_l_3', no: 3, title: 'Salinan Sijil Kursus Pra-Perkahwinan', tag: 'Wajib', optional: false, desc: 'Sijil kursus pra-perkahwinan MBKPI yang diiktiraf JAHEAIK' },
                    { id: 'klt_l_4', no: 4, title: 'Laporan Ujian Saringan HIV', tag: 'Mandatori KKM', optional: false, desc: 'Keputusan ujian saringan HIV klinik kesihatan kerajaan' },
                    { id: 'klt_l_5', no: 5, title: 'Surat Perakuan Cerai — jika duda/janda', tag: 'Pilihan (Opsional)', optional: true, desc: 'Opsional: muat naik hanya jika berstatus duda atau janda (surat perakuan cerai mahkamah syariah)' },
                    { id: 'klt_l_6', no: 6, title: 'Salinan kenyataan/kad pengislaman — jika mualaf', tag: 'Pilihan (Opsional)', optional: true, desc: 'Opsional: muat naik hanya jika saudara baharu / mualaf (kad pengislaman JAHEAIK / MAIN)' },
                    { id: 'klt_l_7', no: 7, title: 'Kelulusan KAGAT — jika anggota tentera', tag: 'Pilihan (Opsional)', optional: true, desc: 'Opsional: muat naik hanya jika anggota Angkatan Tentera Malaysia (surat kelulusan KAGAT)' },
                    { id: 'klt_l_8', no: 8, title: 'Kelulusan PDRM — jika anggota polis', tag: 'Pilihan (Opsional)', optional: true, desc: 'Opsional: muat naik hanya jika anggota Polis Diraja Malaysia (surat kelulusan PDRM)' },
                    { id: 'klt_l_9', no: 9, title: 'Borang wakalah wali — jika wali tidak hadir', tag: 'Pilihan (Opsional)', optional: true, desc: 'Opsional: muat naik hanya jika wali tidak dapat hadir semasa akad nikah' },
                    { id: 'klt_l_10', no: 10, title: 'Salinan Surat Kematian — jika balu/duda kerana kematian pasangan', tag: 'Pilihan (Opsional)', optional: true, desc: 'Opsional: muat naik hanya jika balu atau duda akibat kematian pasangan terdahulu' },
                    { id: 'klt_l_11', no: 11, title: 'Perintah Mahkamah — jika poligami', tag: 'Pilihan (Opsional)', optional: true, desc: 'Opsional: muat naik hanya bagi permohonan berpoligami (perintah Mahkamah Syariah Kelantan)' }
                ],
                perempuan: [
                    { id: 'klt_p_1', no: 1, title: 'Salinan IC/passport pemohon lelaki yang disahkan', tag: 'Wajib', optional: false, desc: 'Salinan MyKad atau pasport pemohon lelaki yang telah disahkan' },
                    { id: 'klt_p_2', no: 2, title: 'Salinan IC/passport pemohon perempuan yang disahkan', tag: 'Wajib', optional: false, desc: 'Salinan MyKad atau pasport pemohon perempuan yang telah disahkan' },
                    { id: 'klt_p_3', no: 3, title: 'Salinan Sijil Kursus Pra-Perkahwinan', tag: 'Wajib', optional: false, desc: 'Sijil kursus pra-perkahwinan MBKPI yang diiktiraf JAHEAIK' },
                    { id: 'klt_p_4', no: 4, title: 'Laporan Ujian Saringan HIV', tag: 'Mandatori KKM', optional: false, desc: 'Keputusan ujian saringan HIV klinik kesihatan kerajaan' },
                    { id: 'klt_p_5', no: 5, title: 'Surat Perakuan Cerai — jika duda/janda', tag: 'Pilihan (Opsional)', optional: true, desc: 'Opsional: muat naik hanya jika berstatus duda atau janda (surat perakuan cerai mahkamah syariah)' },
                    { id: 'klt_p_6', no: 6, title: 'Salinan kenyataan/kad pengislaman — jika mualaf', tag: 'Pilihan (Opsional)', optional: true, desc: 'Opsional: muat naik hanya jika saudara baharu / mualaf (kad pengislaman JAHEAIK / MAIN)' },
                    { id: 'klt_p_7', no: 7, title: 'Kelulusan KAGAT — jika anggota tentera', tag: 'Pilihan (Opsional)', optional: true, desc: 'Opsional: muat naik hanya jika anggota Angkatan Tentera Malaysia (surat kelulusan KAGAT)' },
                    { id: 'klt_p_8', no: 8, title: 'Kelulusan PDRM — jika anggota polis', tag: 'Pilihan (Opsional)', optional: true, desc: 'Opsional: muat naik hanya jika anggota Polis Diraja Malaysia (surat kelulusan PDRM)' },
                    { id: 'klt_p_9', no: 9, title: 'Borang wakalah wali — jika wali tidak hadir', tag: 'Pilihan (Opsional)', optional: true, desc: 'Opsional: muat naik hanya jika wali tidak dapat hadir semasa akad nikah' },
                    { id: 'klt_p_10', no: 10, title: 'Salinan Surat Kematian — jika balu/duda kerana kematian pasangan', tag: 'Pilihan (Opsional)', optional: true, desc: 'Opsional: muat naik hanya jika balu atau duda akibat kematian pasangan terdahulu' },
                    { id: 'klt_p_11', no: 11, title: 'Perintah Mahkamah — jika poligami', tag: 'Pilihan (Opsional)', optional: true, desc: 'Opsional: muat naik hanya bagi permohonan berpoligami (perintah Mahkamah Syariah Kelantan)' }
                ]
            }
        };

        // State & storage tracker with synchronized initial states
        let currentNegeriLelaki = '<?= htmlspecialchars($negeri_lelaki) ?>';
        let currentSystemKeyLelaki = 'sppim';
        let currentNegeriPerempuan = '<?= htmlspecialchars($negeri_perempuan) ?>';
        let currentSystemKeyPerempuan = 'sppim';
        let currentGenderTab = 'lelaki'; // 'lelaki', 'perempuan'
        let currentSearchQuery = '';

        // Master Directory: Officer & Department mapping for all Malaysian States
        const STATE_OFFICER_MAP = {
            'melaka': { state: 'Melaka', label: 'Melaka (JAIM)', name: 'Ustaz Ahmad Fauzi bin Hj. Ismail', dept: 'Jabatan Agama Islam Melaka (JAIM)', system: 'SPPIM', url: 'pegawaiSPPIM.php?negeri=Melaka' },
            'selangor': { state: 'Selangor', label: 'Selangor (JAIS)', name: 'Ustaz Ahmad Fauzi bin Hj. Ismail', dept: 'Jabatan Agama Islam Selangor (JAIS)', system: 'SPPIM', url: 'pegawaiSPPIM.php?negeri=Selangor' },
            'negeri sembilan': { state: 'Negeri Sembilan', label: 'Negeri Sembilan (JHEIANS)', name: 'Ustaz Ahmad Fauzi bin Hj. Ismail', dept: 'Jabatan Hal Ehwal Agama Islam Negeri Sembilan (JHEIANS)', system: 'SPPIM', url: 'pegawaiSPPIM.php?negeri=' + encodeURIComponent('Negeri Sembilan') },
            'perak': { state: 'Perak', label: 'Perak (JAIPK)', name: 'Ustaz Ahmad Fauzi bin Hj. Ismail', dept: 'Jabatan Agama Islam Perak (JAIPK)', system: 'SPPIM', url: 'pegawaiSPPIM.php?negeri=Perak' },
            'kedah': { state: 'Kedah', label: 'Kedah (JAIK)', name: 'Ustaz Ahmad Fauzi bin Hj. Ismail', dept: 'Jabatan Hal Ehwal Agama Islam Kedah (JAIK)', system: 'SPPIM', url: 'pegawaiSPPIM.php?negeri=Kedah' },
            'perlis': { state: 'Perlis', label: 'Perlis (JAIPS)', name: 'Ustaz Ahmad Fauzi bin Hj. Ismail', dept: 'Jabatan Hal Ehwal Agama Islam Perlis (JAIPS)', system: 'SPPIM', url: 'pegawaiSPPIM.php?negeri=Perlis' },
            'terengganu': { state: 'Terengganu', label: 'Terengganu (JHEAT)', name: 'Ustaz Ahmad Fauzi bin Hj. Ismail', dept: 'Jabatan Hal Ehwal Agama Terengganu (JHEAT)', system: 'SPPIM', url: 'pegawaiSPPIM.php?negeri=Terengganu' },
            'johor': { state: 'Johor', label: 'Johor (JAINJ)', name: 'Ustaz Ahmad Fauzi bin Hj. Ismail', dept: 'Jabatan Agama Islam Negeri Johor (JAINJ)', system: 'SPPIM', url: 'pegawaiSPPIM.php?negeri=Johor' },
            'kuala lumpur': { state: 'Kuala Lumpur', label: 'W.P Kuala Lumpur (JAWI)', name: 'Ustaz Mohd Faizal bin Dato’ Bakar', dept: 'Jabatan Agama Islam Wilayah Persekutuan Kuala Lumpur (JAWI)', system: 'SPPIM', url: 'pegawaiSPPIM.php?negeri=' + encodeURIComponent('Kuala Lumpur') },
            'putrajaya': { state: 'Putrajaya', label: 'W.P Putrajaya (JAWI)', name: 'Ustaz Mohd Faizal bin Dato’ Bakar', dept: 'Jabatan Agama Islam Wilayah Persekutuan Putrajaya (JAWI)', system: 'SPPIM', url: 'pegawaiSPPIM.php?negeri=Putrajaya' },
            'labuan': { state: 'Labuan', label: 'W.P Labuan (JAWI)', name: 'Ustaz Mohd Faizal bin Dato’ Bakar', dept: 'Jabatan Agama Islam Wilayah Persekutuan Labuan (JAWI)', system: 'SPPIM', url: 'pegawaiSPPIM.php?negeri=Labuan' },
            'sabah': { state: 'Sabah', label: 'Sabah (JHEAINS)', name: 'Ustaz Mohd Radzi bin Haji Abdullah', dept: 'Jabatan Hal Ehwal Agama Islam Negeri Sabah (JHEAINS)', system: 'Negeri Mandiri', url: 'pegawaiSabah.php' },
            'sarawak': { state: 'Sarawak', label: 'Sarawak (JAIS)', name: 'Ustaz Abang Kassim bin Abang Salleh', dept: 'Jabatan Agama Islam Sarawak (JAIS)', system: 'Negeri Mandiri', url: 'pegawaiSarawak.php' },
            'pahang': { state: 'Pahang', label: 'Pahang (JAIP)', name: 'Ustaz Haji Megat Zulkifli bin Megat Hashim', dept: 'Jabatan Agama Islam Pahang (JAIP)', system: 'Negeri Mandiri', url: 'pegawaiPahang.php' },
            'pulau pinang': { state: 'Pulau Pinang', label: 'Pulau Pinang (JHEAIPP)', name: 'Ustaz Wan Khairul Azhar bin Wan Mahmod', dept: 'Jabatan Hal Ehwal Agama Islam Pulau Pinang (JHEAIPP)', system: 'Negeri Mandiri', url: 'pegawaiPenang.php' },
            'kelantan': { state: 'Kelantan', label: 'Kelantan (JAHEAIK)', name: 'Ustaz Nik Azman bin Nik Daud', dept: 'Jabatan Hal Ehwal Agama Islam Negeri Kelantan (JAHEAIK)', system: 'Negeri Mandiri', url: 'pegawaiKelantan.php' }
        };

        function getOfficerInfo(negeri) {
            const clean = (negeri || 'Melaka').toLowerCase().trim();
            for (let k in STATE_OFFICER_MAP) {
                if (clean.includes(k) || k.includes(clean)) {
                    return STATE_OFFICER_MAP[k];
                }
            }
            return STATE_OFFICER_MAP['melaka'];
        }

        // Local in-memory uploaded documents registry (scoped by user reference_no)
        const currentRefNo = <?= json_encode($reference_no) ?> || 'MNK-2025-04821';
        const storageKey = 'mynikah_uploaded_docs_' + currentRefNo;
        let uploadedDocs = {};
        const sessionDocs = <?= json_encode($existing_docs) ?> || {};

        // Load persisted files from localStorage and merge with server/session registry
        function loadStoredUploads() {
            try {
                const stored = localStorage.getItem(storageKey);
                if (stored) {
                    uploadedDocs = JSON.parse(stored);
                }
            } catch (e) {
                uploadedDocs = {};
            }

            // Merge server-side session/JSON/DB docs (gives priority to officer live approvals)
            if (sessionDocs && typeof sessionDocs === 'object') {
                for (let k in sessionDocs) {
                    const item = sessionDocs[k];
                    const existingLocal = uploadedDocs[k] || {};
                    uploadedDocs[k] = {
                        id: item.doc_id || k,
                        name: item.file_name || existingLocal.name || (k + '.pdf'),
                        size: item.file_size || existingLocal.size || '1.45 MB',
                        time: item.uploaded_at || existingLocal.time || new Date().toLocaleTimeString('ms-MY', { hour: '2-digit', minute: '2-digit' }),
                        approval_status: item.approval_status || 'Pending',
                        state: item.state || 'Melaka',
                        party: item.party || 'LELAKI',
                        officer_name: item.officer_name || '',
                        officer_dept: item.officer_dept || '',
                        officer_url: item.officer_url || '',
                        file_url: item.file_url || item.file_path || existingLocal.file_url || '',
                        data_url: existingLocal.data_url || '',
                        remarks: item.remarks || ''
                    };
                }
            }
        }

        function saveUploadsToStorage() {
            try {
                localStorage.setItem(storageKey, JSON.stringify(uploadedDocs));
            } catch (e) {}
        }

        // Identify which system group the state belongs to
        function detectSystemKey(negeriName) {
            const clean = (negeriName || '').trim().toLowerCase();
            if (clean.includes('sarawak')) return 'sarawak';
            if (clean.includes('sabah')) return 'sabah';
            if (clean.includes('pinang') || clean.includes('penang')) return 'penang';
            if (clean.includes('pahang')) return 'pahang';
            if (clean.includes('kelantan')) return 'kelantan';
            return 'sppim';
        }

        function tukarNegeriLelaki(negeriVal) {
            currentNegeriLelaki = negeriVal;
            currentSystemKeyLelaki = detectSystemKey(negeriVal);
            const off = getOfficerInfo(negeriVal);

            const badge = document.getElementById('badgeNegeriLelaki');
            if (badge) badge.textContent = off.label || currentNegeriLelaki;

            const disp = document.getElementById('displayNegeriLelaki');
            if (disp) disp.textContent = off.label || currentNegeriLelaki;

            updateHeaderBadges();
            renderFilterTabs();
            renderDocumentList();
        }

        function tukarNegeriPerempuan(negeriVal) {
            currentNegeriPerempuan = negeriVal;
            currentSystemKeyPerempuan = detectSystemKey(negeriVal);
            const off = getOfficerInfo(negeriVal);

            const badge = document.getElementById('badgeNegeriPerempuan');
            if (badge) badge.textContent = off.label || currentNegeriPerempuan;

            const disp = document.getElementById('displayNegeriPerempuan');
            if (disp) disp.textContent = off.label || currentNegeriPerempuan;

            updateHeaderBadges();
            renderFilterTabs();
            renderDocumentList();
        }

        function updateHeaderBadges() {
            const activeSys = currentGenderTab === 'perempuan' ? NEGERI_DOCUMENT_CONFIG[currentSystemKeyPerempuan] : NEGERI_DOCUMENT_CONFIG[currentSystemKeyLelaki];
            const activeNegeri = currentGenderTab === 'perempuan' ? currentNegeriPerempuan : currentNegeriLelaki;

            const headerBadge = document.getElementById('headerJurisdictionText');
            if (headerBadge) headerBadge.textContent = `${currentNegeriLelaki} & ${currentNegeriPerempuan}`;

            const heroSys = document.getElementById('heroSystemName');
            if (heroSys) heroSys.textContent = activeSys.systemBadge;

            const statNegeri = document.getElementById('statNegeriText');
            if (statNegeri) statNegeri.textContent = `${currentGenderTab === 'perempuan' ? 'Pihak Perempuan' : 'Pihak Lelaki'} • ${activeNegeri}`;

            // Update Dynamic Officer Direct Connection Cards
            const offL = getOfficerInfo(currentNegeriLelaki);
            const offP = getOfficerInfo(currentNegeriPerempuan);

            const badgeL = document.getElementById('officerCardBadgeLelaki');
            const deptL = document.getElementById('officerCardDeptLelaki');
            const nameL = document.getElementById('officerCardNameLelaki');
            const linkL = document.getElementById('btnOfficerLinkLelaki');
            const textL = document.getElementById('btnOfficerNegeriTextLelaki');
            if (badgeL) badgeL.textContent = offL.state;
            if (deptL) deptL.textContent = offL.dept;
            if (nameL) nameL.textContent = offL.name;
            if (linkL) linkL.href = offL.url;
            if (textL) textL.textContent = offL.state;

            const badgeP = document.getElementById('officerCardBadgePerempuan');
            const deptP = document.getElementById('officerCardDeptPerempuan');
            const nameP = document.getElementById('officerCardNamePerempuan');
            const linkP = document.getElementById('btnOfficerLinkPerempuan');
            const textP = document.getElementById('btnOfficerNegeriTextPerempuan');
            if (badgeP) badgeP.textContent = offP.state;
            if (deptP) deptP.textContent = offP.dept;
            if (nameP) nameP.textContent = offP.name;
            if (linkP) linkP.href = offP.url;
            if (textP) textP.textContent = offP.state;
        }

        function isOptionalDoc(doc) {
            return !!(doc && (doc.optional === true || /\bjika\b/i.test(doc.title || '')));
        }

        // Render Filter Tabs
        function renderFilterTabs() {
            const container = document.getElementById('filterTabsContainer');
            if (!container) return;
            const sysL = NEGERI_DOCUMENT_CONFIG[currentSystemKeyLelaki];
            const sysP = NEGERI_DOCUMENT_CONFIG[currentSystemKeyPerempuan];

            const lList = sysL.lelaki || [];
            const pList = sysP.perempuan || [];

            const lRequired = lList.filter(d => !isOptionalDoc(d));
            const pRequired = pList.filter(d => !isOptionalDoc(d));

            let lUp = 0;
            let lApp = 0;
            lRequired.forEach(d => {
                if (uploadedDocs[d.id]) {
                    lUp++;
                    if (uploadedDocs[d.id].approval_status === 'Approved') lApp++;
                }
            });

            let pUp = 0;
            let pApp = 0;
            pRequired.forEach(d => {
                if (uploadedDocs[d.id]) {
                    pUp++;
                    if (uploadedDocs[d.id].approval_status === 'Approved') pApp++;
                }
            });

            // Update Officer Review Status in Cards
            const statusL = document.getElementById('officerCardStatusLelaki');
            if (statusL) {
                if (lApp === lRequired.length && lRequired.length > 0) {
                    statusL.className = 'text-emerald-700 font-extrabold flex items-center gap-1.5';
                    statusL.innerHTML = `<i class="fa-solid fa-circle-check text-emerald-600 text-xs"></i> <span>Semua ${lApp} Dokumen Diluluskan</span>`;
                } else if (lUp > 0) {
                    statusL.className = 'text-amber-700 font-extrabold flex items-center gap-1.5';
                    statusL.innerHTML = `<i class="fa-solid fa-clock-rotate-left text-amber-500 text-xs"></i> <span>${lUp}/${lRequired.length} Dimuat Naik (${lApp} Diluluskan)</span>`;
                } else {
                    statusL.className = 'text-slate-500 font-medium flex items-center gap-1.5';
                    statusL.innerHTML = `<i class="fa-solid fa-circle-info text-slate-400 text-xs"></i> <span>Belum Dimuat Naik</span>`;
                }
            }

            const statusP = document.getElementById('officerCardStatusPerempuan');
            if (statusP) {
                if (pApp === pRequired.length && pRequired.length > 0) {
                    statusP.className = 'text-emerald-700 font-extrabold flex items-center gap-1.5';
                    statusP.innerHTML = `<i class="fa-solid fa-circle-check text-emerald-600 text-xs"></i> <span>Semua ${pApp} Dokumen Diluluskan</span>`;
                } else if (pUp > 0) {
                    statusP.className = 'text-amber-700 font-extrabold flex items-center gap-1.5';
                    statusP.innerHTML = `<i class="fa-solid fa-clock-rotate-left text-amber-500 text-xs"></i> <span>${pUp}/${pRequired.length} Dimuat Naik (${pApp} Diluluskan)</span>`;
                } else {
                    statusP.className = 'text-slate-500 font-medium flex items-center gap-1.5';
                    statusP.innerHTML = `<i class="fa-solid fa-circle-info text-slate-400 text-xs"></i> <span>Belum Dimuat Naik</span>`;
                }
            }

            container.innerHTML = `
                <button type="button" onclick="setGenderTab('lelaki')" class="px-4 py-2 rounded-xl text-xs font-bold transition flex items-center gap-2 ${currentGenderTab === 'lelaki' ? 'bg-blue-600 text-white shadow-xs' : 'bg-slate-100 text-slate-700 hover:bg-slate-200'}">
                    <i class="fa-solid fa-person text-sm"></i>
                    <span>Pihak Lelaki (${currentNegeriLelaki})</span>
                    <span class="text-[10px] px-2 py-0.5 rounded-full font-mono ${currentGenderTab === 'lelaki' ? 'bg-blue-800 text-blue-200' : 'bg-slate-200 text-slate-700'}">${lApp}/${lRequired.length} Diluluskan</span>
                </button>

                <button type="button" onclick="setGenderTab('perempuan')" class="px-4 py-2 rounded-xl text-xs font-bold transition flex items-center gap-2 ${currentGenderTab === 'perempuan' ? 'bg-pink-600 text-white shadow-xs' : 'bg-slate-100 text-slate-700 hover:bg-slate-200'}">
                    <i class="fa-solid fa-person-dress text-sm"></i>
                    <span>Pihak Perempuan (${currentNegeriPerempuan})</span>
                    <span class="text-[10px] px-2 py-0.5 rounded-full font-mono ${currentGenderTab === 'perempuan' ? 'bg-pink-800 text-pink-200' : 'bg-slate-200 text-slate-700'}">${pApp}/${pRequired.length} Diluluskan</span>
                </button>
            `;
        }

        function setGenderTab(tab) {
            currentGenderTab = (tab === 'perempuan') ? 'perempuan' : 'lelaki';
            updateHeaderBadges();
            renderFilterTabs();
            renderDocumentList();
        }

        // Get currently active documents based on filter and search
        function getActiveDocuments() {
            let list = [];
            if (currentGenderTab === 'perempuan') {
                const sys = NEGERI_DOCUMENT_CONFIG[currentSystemKeyPerempuan];
                list = sys.perempuan || [];
            } else {
                const sys = NEGERI_DOCUMENT_CONFIG[currentSystemKeyLelaki];
                list = sys.lelaki || [];
            }

            if (currentSearchQuery.trim() !== '') {
                const q = currentSearchQuery.toLowerCase();
                list = list.filter(d => d.title.toLowerCase().includes(q) || d.desc.toLowerCase().includes(q) || (d.tag && d.tag.toLowerCase().includes(q)));
            }

            return list;
        }

        // Render Document Cards with Prominent Approval Badges & Officer Connections
        function renderDocumentList() {
            const list = getActiveDocuments();
            const container = document.getElementById('documentCardsList');
            if (!container) return;

            const activeNegeri = currentGenderTab === 'perempuan' ? currentNegeriPerempuan : currentNegeriLelaki;
            const activeOfficer = getOfficerInfo(activeNegeri);

            if (list.length === 0) {
                container.innerHTML = `
                    <div class="bg-white rounded-3xl p-10 text-center border border-slate-200 space-y-3">
                        <div class="w-16 h-16 rounded-full bg-slate-100 text-slate-400 mx-auto flex items-center justify-center text-2xl">
                            <i class="fa-regular fa-folder-open"></i>
                        </div>
                        <h4 class="text-sm font-bold text-slate-800">Tiada dokumen dijumpai</h4>
                        <p class="text-xs text-slate-500">Sila ubah carian atau pilih kategori tab yang lain.</p>
                    </div>
                `;
                updateStats();
                return;
            }

            let html = '';
            list.forEach((doc, idx) => {
                const isUploaded = !!uploadedDocs[doc.id];
                const fileInfo = uploadedDocs[doc.id] || null;

                const approvalStatus = fileInfo ? (fileInfo.approval_status || 'Pending') : 'None';
                const isApproved = approvalStatus === 'Approved';
                const isRejected = approvalStatus === 'Rejected';
                const isPending = approvalStatus === 'Pending';

                // Tag colors
                let tagColor = 'bg-slate-100 text-slate-700 border-slate-200';
                if (doc.tag.includes('Wajib') || doc.tag.includes('Mandatori')) {
                    tagColor = 'bg-red-50 text-red-700 border-red-200/80';
                } else if (doc.tag.includes('Pengesahan')) {
                    tagColor = 'bg-amber-50 text-amber-800 border-amber-300 font-extrabold';
                } else if (doc.tag.includes('Polis') || doc.tag.includes('Tentera')) {
                    tagColor = 'bg-blue-50 text-blue-700 border-blue-200';
                }

                // Row border highlight
                let rowBorder = 'border-slate-200/90 hover:border-slate-300 shadow-2xs';
                if (isApproved) {
                    rowBorder = 'border-emerald-300 bg-emerald-50/20 shadow-2xs';
                } else if (isRejected) {
                    rowBorder = 'border-red-300 bg-red-50/20 shadow-2xs';
                } else if (isUploaded) {
                    rowBorder = 'border-amber-300 bg-amber-50/15 shadow-2xs';
                }

                html += `
                    <div id="docRow_${doc.id}" class="bg-white rounded-2xl p-4 sm:p-5 border transition-all duration-200 ${rowBorder}">
                        <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-4">
                            
                            <!-- Left Details -->
                            <div class="flex items-start gap-3.5 flex-1 min-w-0">
                                
                                <div class="w-9 h-9 rounded-xl ${isApproved ? 'bg-emerald-600 text-white' : (isRejected ? 'bg-red-600 text-white' : (isUploaded ? 'bg-amber-500 text-white' : 'bg-slate-100 text-slate-700'))} font-extrabold text-xs flex items-center justify-center shrink-0 border border-slate-200 shadow-2xs">
                                    ${isApproved ? '<i class="fa-solid fa-check"></i>' : (isRejected ? '<i class="fa-solid fa-xmark"></i>' : (doc.no || (idx + 1)))}
                                </div>

                                <div class="space-y-1.5 flex-1">
                                    <div class="flex items-center gap-2 flex-wrap">
                                        <h3 class="text-xs sm:text-sm font-extrabold text-slate-900 leading-snug">
                                            ${doc.title}
                                        </h3>
                                    </div>
                                    <p class="text-[11px] text-slate-500 font-normal leading-relaxed">
                                        ${doc.desc}
                                    </p>

                                    <!-- Uploaded File Badge Info & Approval Status -->
                                    ${isUploaded ? `
                                        <div class="pt-1.5 space-y-1.5">
                                            <div class="flex items-center gap-2 flex-wrap">
                                                
                                                <!-- File name badge -->
                                                <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg text-[11px] font-bold bg-slate-100 text-slate-800 border border-slate-200">
                                                    <i class="fa-regular fa-file-pdf text-blue-600"></i>
                                                    <span class="font-mono truncate max-w-[200px]">${fileInfo.name}</span>
                                                    <span class="text-[10px] text-slate-500">(${fileInfo.size})</span>
                                                </span>

                                                <!-- Prominent Approval Status Badge -->
                                                ${isApproved ? `
                                                    <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-[11px] font-extrabold bg-emerald-50 text-emerald-800 border border-emerald-300 shadow-2xs">
                                                        <i class="fa-solid fa-circle-check text-emerald-600"></i>
                                                        <span>Diluluskan oleh Pegawai Pentadbiran (${activeOfficer.dept.split('(')[0].trim()})</span>
                                                    </span>
                                                ` : (isRejected ? `
                                                    <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-[11px] font-extrabold bg-red-50 text-red-800 border border-red-300 shadow-2xs">
                                                        <i class="fa-solid fa-circle-xmark text-red-600"></i>
                                                        <span>Tidak Diluluskan (Perlu Muat Naik Semula)</span>
                                                    </span>
                                                ` : `
                                                    <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-[11px] font-extrabold bg-amber-50 text-amber-800 border border-amber-300 shadow-2xs">
                                                        <i class="fa-solid fa-clock-rotate-left text-amber-600"></i>
                                                        <span>Belum Diluluskan (Menunggu Kelulusan Pegawai Pentadbiran)</span>
                                                    </span>
                                                `)}
                                            </div>

                                            <div class="flex items-center gap-2 flex-wrap text-[10px]">
                                                <span class="text-slate-400">
                                                    Dimuat naik: ${fileInfo.time}
                                                </span>
                                            </div>
                                        </div>
                                    ` : `
                                        <div class="text-[10px] text-slate-400 flex items-center gap-1.5 pt-0.5">
                                            <i class="fa-solid fa-circle-info text-blue-400"></i>
                                            <span>Format: PDF, JPG, PNG (Maks 5MB) • Disemak oleh Pegawai ${activeOfficer.dept.split('(')[0].trim()}</span>
                                        </div>
                                    `}
                                </div>

                            </div>

                            <!-- Right Upload Controls -->
                            <div class="flex items-center gap-2 shrink-0 self-end lg:self-center">
                                
                                <input type="file" id="fileInput_${doc.id}" class="hidden" accept=".pdf,.jpg,.jpeg,.png" onchange="fileSelected(this, '${doc.id}', '${encodeURIComponent(doc.title)}')">

                                ${isUploaded ? `
                                    <button type="button" onclick="previewDoc('${doc.id}', '${encodeURIComponent(doc.title)}')" class="px-3 py-2 bg-blue-50 hover:bg-blue-100 text-blue-700 text-xs font-bold rounded-xl border border-blue-200/80 transition flex items-center gap-1.5" title="Lihat dokumen">
                                        <i class="fa-regular fa-eye"></i>
                                        <span>Lihat</span>
                                    </button>

                                    <button type="button" onclick="document.getElementById('fileInput_${doc.id}').click()" class="px-3 py-2 bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-bold rounded-xl transition flex items-center gap-1.5" title="Ganti fail ini">
                                        <i class="fa-solid fa-arrow-rotate-right text-xs"></i>
                                        <span>Ganti</span>
                                    </button>

                                    <button type="button" onclick="deleteDoc('${doc.id}')" class="px-2.5 py-2 bg-red-50 hover:bg-red-100 text-red-600 text-xs font-bold rounded-xl border border-red-200 transition" title="Padam fail">
                                        <i class="fa-regular fa-trash-can"></i>
                                    </button>
                                ` : `
                                    <button type="button" onclick="document.getElementById('fileInput_${doc.id}').click()" class="px-4 py-2.5 bg-blue-600 hover:bg-blue-700 text-white shadow-2xs hover:shadow-xs text-xs font-bold rounded-xl transition flex items-center gap-2 group">
                                        <i class="fa-solid fa-cloud-arrow-up text-xs group-hover:-translate-y-0.5 transition-transform"></i>
                                        <span>Muat Naik Fail</span>
                                    </button>
                                `}

                            </div>

                        </div>
                    </div>
                `;
            });

            container.innerHTML = html;
            updateStats();
        }

        // Handle File Selection: Sets to 'Pending' (Belum Diluluskan) initially
        function fileSelected(input, docId, encodedTitle) {
            if (input.files && input.files[0]) {
                const file = input.files[0];
                const sizeKb = (file.size / 1024).toFixed(1);
                const sizeMb = (file.size / (1024 * 1024)).toFixed(2);
                const displaySize = file.size > 1048576 ? `${sizeMb} MB` : `${sizeKb} KB`;
                const title = decodeURIComponent(encodedTitle);
                const activeNegeri = currentGenderTab === 'perempuan' ? currentNegeriPerempuan : currentNegeriLelaki;
                const activeOfficer = getOfficerInfo(activeNegeri);

                // Create local object URL for immediate browser inspection
                const localBlobUrl = URL.createObjectURL(file);

                uploadedDocs[docId] = {
                    id: docId,
                    name: file.name,
                    size: displaySize,
                    time: new Date().toLocaleTimeString('ms-MY', { hour: '2-digit', minute: '2-digit' }),
                    approval_status: 'Pending', // Belum Diluluskan / Menunggu Kelulusan Pegawai Pentadbiran
                    state: activeNegeri,
                    party: currentGenderTab.toUpperCase(),
                    officer_name: activeOfficer.name,
                    officer_dept: activeOfficer.dept,
                    officer_url: activeOfficer.url,
                    file_url: localBlobUrl
                };

                saveUploadsToStorage();
                renderDocumentList();

                // Read file to preserve data_url across sessions/tabs
                const reader = new FileReader();
                reader.onload = function(e) {
                    const dataUrl = e.target.result;
                    if (uploadedDocs[docId]) {
                        uploadedDocs[docId].data_url = dataUrl;
                        saveUploadsToStorage();
                    }

                    // Send AJAX to server WITH THE ACTUAL FILE and data_url
                    const fd = new FormData();
                    fd.append('action', 'save_doc_upload');
                    fd.append('doc_id', docId);
                    fd.append('doc_title', title);
                    fd.append('party', currentGenderTab.toUpperCase());
                    fd.append('state', activeNegeri);
                    fd.append('file_name', file.name);
                    fd.append('doc_file', file);
                    fd.append('data_url', dataUrl);

                    fetch('dokumenSokongan.php', { method: 'POST', body: fd })
                        .then(res => res.json())
                        .then(resp => {
                            if (resp && resp.file_url && uploadedDocs[docId]) {
                                uploadedDocs[docId].file_url = resp.file_url;
                                saveUploadsToStorage();
                            }
                        })
                        .catch(e => console.warn(e));
                };
                reader.readAsDataURL(file);
            }
        }

        // Update Document Approval Status
        function setDocApprovalStatus(docId, newStatus) {
            if (!uploadedDocs[docId]) return;
            const activeNegeri = currentGenderTab === 'perempuan' ? currentNegeriPerempuan : currentNegeriLelaki;
            uploadedDocs[docId].approval_status = newStatus;
            saveUploadsToStorage();
            renderDocumentList();

            const fd = new FormData();
            fd.append('action', 'update_doc_approval');
            fd.append('doc_id', docId);
            fd.append('status', newStatus);
            fd.append('state', uploadedDocs[docId].state || activeNegeri);

            fetch('dokumenSokongan.php', { method: 'POST', body: fd }).catch(e => console.warn(e));
        }

        // Master Action: Approve All Documents
        function luluskanSemuaDokumenSimulasi() {
            const list = getActiveDocuments();
            let count = 0;
            list.forEach(doc => {
                if (uploadedDocs[doc.id]) {
                    uploadedDocs[doc.id].approval_status = 'Approved';
                    count++;
                }
            });

            if (count === 0) {
                // If none uploaded yet, populate sample files and approve them
                simulasiMuatNaikSemua();
                list.forEach(doc => {
                    if (uploadedDocs[doc.id]) {
                        uploadedDocs[doc.id].approval_status = 'Approved';
                    }
                });
            }

            saveUploadsToStorage();
            renderDocumentList();

            const activeNegeri = currentGenderTab === 'perempuan' ? currentNegeriPerempuan : currentNegeriLelaki;
            const fd = new FormData();
            fd.append('action', 'approve_all_docs');
            fd.append('state', activeNegeri);
            fetch('dokumenSokongan.php', { method: 'POST', body: fd }).catch(e => console.warn(e));

            alert(`Semua dokumen sokongan ${currentGenderTab === 'perempuan' ? 'Pihak Perempuan' : 'Pihak Lelaki'} (${activeNegeri}) telah DILULUSKAN oleh Pegawai Pentadbiran!`);
        }

        // Delete Uploaded File
        function deleteDoc(docId) {
            if (confirm('Adakah anda pasti untuk memadam fail dokumen ini?')) {
                delete uploadedDocs[docId];
                saveUploadsToStorage();
                renderDocumentList();

                const fd = new FormData();
                fd.append('action', 'delete_doc');
                fd.append('doc_id', docId);
                fetch('dokumenSokongan.php', { method: 'POST', body: fd }).catch(e => console.warn(e));
            }
        }

        // Preview Document in Modal
        function previewDoc(docId, encodedTitle) {
            const title = decodeURIComponent(encodedTitle);
            const info = uploadedDocs[docId];
            if (!info) return;

            document.getElementById('previewModalTitle').textContent = title;
            document.getElementById('previewModalDocName').textContent = title;
            document.getElementById('previewModalFilename').textContent = info.name || (docId + '.pdf');
            document.getElementById('previewModalMeta').textContent = `Saiz: ${info.size || '1.2 MB'} • Dimuat naik: ${info.time || 'Hari ini'} • Status: ${info.approval_status || 'Pending'}`;

            let url = info.file_url || info.data_url || '';
            if (!url) {
                const sampleMap = {
                    'doc_1_l': 'uploads/documents/doc_1_l_borang_kebenaran_lelaki.pdf',
                    'doc_2_l': 'uploads/documents/doc_2_l_mykad_pemohon_lelaki.pdf',
                    'doc_3_l': 'uploads/documents/doc_3_l_laporan_hiv_kkm_lelaki.pdf',
                    'doc_4_l': 'uploads/documents/doc_4_l_sijil_mbkp_jakim_lelaki.pdf',
                    'doc_5_l': 'uploads/documents/doc_5_l_perakuan_bujang_majikan.pdf',
                    'doc_1_p': 'uploads/documents/doc_1_p_borang_kebenaran_perempuan.pdf',
                    'doc_2_p': 'uploads/documents/doc_2_p_mykad_pasangan_perempuan.pdf',
                    'doc_3_p': 'uploads/documents/doc_3_p_laporan_hiv_kkm_perempuan.pdf',
                    'doc_4_p': 'uploads/documents/doc_4_p_sijil_mbkp_jakim_perempuan.pdf',
                    'doc_5_p': 'uploads/documents/doc_5_p_persetujuan_wali.pdf'
                };
                url = sampleMap[docId] || ('uploads/documents/' + docId + '.pdf');
            }

            const extLink = document.getElementById('previewModalExternalLink');
            const dlLink = document.getElementById('previewModalDownloadLink');
            if (extLink) extLink.href = url;
            if (dlLink) {
                dlLink.href = url;
                dlLink.download = info.name || (docId + '.pdf');
            }

            const container = document.getElementById('previewModalFileContainer');
            const isPdf = url.toLowerCase().includes('.pdf') || url.startsWith('data:application/pdf') || (info.name && info.name.toLowerCase().endsWith('.pdf'));
            const isImage = /\.(jpe?g|png|webp|gif)$/i.test(url) || url.startsWith('data:image/') || (info.name && /\.(jpe?g|png|webp|gif)$/i.test(info.name));

            if (isPdf) {
                container.innerHTML = `<iframe src="${url}#toolbar=1" class="w-full h-[520px] border-0 rounded-2xl bg-slate-900" title="${title}"></iframe>`;
            } else if (isImage) {
                container.innerHTML = `<div class="p-4 flex items-center justify-center w-full h-[520px] bg-slate-950"><img src="${url}" class="max-w-full max-h-[500px] object-contain rounded-xl shadow-xl" alt="${title}"></div>`;
            } else {
                container.innerHTML = `
                    <div class="p-8 text-center text-white space-y-3">
                        <i class="fa-solid fa-file text-4xl text-blue-400"></i>
                        <p class="text-sm font-bold">${info.name || docId}</p>
                        <a href="${url}" target="_blank" class="px-4 py-2 bg-blue-600 rounded-xl inline-block text-xs font-bold text-white">Buka Fail</a>
                    </div>
                `;
            }

            openModal('modalPreviewDokumen');
        }

        // Update Statistics (dokumen pilihan tidak menyekat 100% kelengkapan wajib)
        function updateStats() {
            const list = getActiveDocuments();
            const requiredDocs = list.filter(doc => !isOptionalDoc(doc));
            const total = requiredDocs.length;
            let uploaded = 0;
            let approved = 0;
            let pendingApproval = 0;

            requiredDocs.forEach(doc => {
                if (uploadedDocs[doc.id]) {
                    uploaded++;
                    if (uploadedDocs[doc.id].approval_status === 'Approved') {
                        approved++;
                    } else {
                        pendingApproval++;
                    }
                }
            });

            const percentage = total > 0 ? Math.min(100, Math.round((approved / total) * 100)) : 0;
            const activeNegeri = currentGenderTab === 'perempuan' ? currentNegeriPerempuan : currentNegeriLelaki;
            const tabLabel = currentGenderTab === 'perempuan' ? `Pihak Perempuan • ${currentNegeriPerempuan}` : `Pihak Lelaki • ${currentNegeriLelaki}`;

            const elTotal = document.getElementById('statTotalCount');
            const elPending = document.getElementById('statPendingApprovalCount');
            const elApproved = document.getElementById('statApprovedCount');
            const elPct = document.getElementById('statPercentage');
            const elBar = document.getElementById('statProgressBar');
            const elBadge = document.getElementById('badgeTotalDocs');
            const elNegeri = document.getElementById('statNegeriText');
            const statusLabel = document.getElementById('statStatusLabel');

            if (elTotal) elTotal.textContent = total;
            if (elPending) elPending.textContent = pendingApproval;
            if (elApproved) elApproved.textContent = approved;
            if (elPct) elPct.textContent = `${percentage}%`;
            if (elBar) elBar.style.width = `${percentage}%`;
            if (elBadge) elBadge.textContent = `${total} Fail`;
            if (elNegeri) elNegeri.textContent = tabLabel;

            if (statusLabel) {
                if (approved === total && total > 0) {
                    statusLabel.textContent = 'Semua Diluluskan';
                    statusLabel.className = 'font-bold text-emerald-600';
                } else if (approved > 0) {
                    statusLabel.textContent = `${approved}/${total} Diluluskan`;
                    statusLabel.className = 'font-bold text-blue-600';
                } else if (uploaded > 0) {
                    statusLabel.textContent = 'Menunggu Kelulusan';
                    statusLabel.className = 'font-bold text-amber-600';
                } else {
                    statusLabel.textContent = 'Belum Dimuat Naik';
                    statusLabel.className = 'font-bold text-slate-400';
                }
            }

            // Sync Tab Counts
            renderFilterTabs();
        }

        // Quick search
        function cariDokumen(query) {
            currentSearchQuery = query;
            renderDocumentList();
        }

        // Modal Helpers
        function openModal(id) {
            const el = document.getElementById(id);
            if (el) el.classList.remove('hidden');
        }

        function closeModal(id) {
            const el = document.getElementById(id);
            if (el) el.classList.add('hidden');
        }

        function toggleSidebar() {
            const sidebar = document.getElementById('sidebarNav');
            const overlay = document.getElementById('sidebarOverlay');
            if (sidebar.classList.contains('-translate-x-full')) {
                sidebar.classList.remove('-translate-x-full');
                overlay.classList.remove('hidden');
            } else {
                sidebar.classList.add('-translate-x-full');
                overlay.classList.add('hidden');
            }
        }

        // Simulation Tool: Populate mandatory mock documents for quick demonstration
        function simulasiMuatNaikSemua() {
            const list = getActiveDocuments().filter(doc => !isOptionalDoc(doc));
            const activeNegeri = currentGenderTab === 'perempuan' ? currentNegeriPerempuan : currentNegeriLelaki;
            const activeOfficer = getOfficerInfo(activeNegeri);

            list.forEach(doc => {
                const sampleName = doc.title.toLowerCase().replace(/[^a-z0-9]/g, '_').substring(0, 25) + '.pdf';
                uploadedDocs[doc.id] = {
                    id: doc.id,
                    name: sampleName,
                    size: (Math.random() * 1.5 + 0.3).toFixed(1) + ' MB',
                    time: new Date().toLocaleTimeString('ms-MY', { hour: '2-digit', minute: '2-digit' }),
                    approval_status: 'Pending', // Initially Pending
                    state: activeNegeri,
                    party: currentGenderTab.toUpperCase(),
                    officer_name: activeOfficer.name,
                    officer_dept: activeOfficer.dept,
                    officer_url: activeOfficer.url
                };

                const fd = new FormData();
                fd.append('action', 'save_doc_upload');
                fd.append('doc_id', doc.id);
                fd.append('doc_title', doc.title);
                fd.append('party', currentGenderTab.toUpperCase());
                fd.append('state', activeNegeri);
                fd.append('file_name', sampleName);
                fetch('dokumenSokongan.php', { method: 'POST', body: fd }).catch(e => console.warn(e));
            });

            saveUploadsToStorage();
            renderDocumentList();
            alert('Semua dokumen contoh berjaya disimulasikan sebagai telah dimuat naik (Status: Belum Diluluskan / Menunggu Semakan Pegawai)!');
        }

        // Empty all documents
        function kosongkanSemuaDokumen() {
            if (confirm('Kosongkan semua muat naik dokumen bagi negeri ini?')) {
                const list = getActiveDocuments();
                list.forEach(doc => {
                    delete uploadedDocs[doc.id];
                    const fd = new FormData();
                    fd.append('action', 'delete_doc');
                    fd.append('doc_id', doc.id);
                    fetch('dokumenSokongan.php', { method: 'POST', body: fd }).catch(e => console.warn(e));
                });
                saveUploadsToStorage();
                renderDocumentList();
            }
        }

        // Final Submission Confirmation
        function hantarDokumenSelesai() {
            const list = getActiveDocuments();
            const total = list.length;
            let uploaded = 0;
            let approved = 0;
            list.forEach(doc => {
                if (uploadedDocs[doc.id]) {
                    uploaded++;
                    if (uploadedDocs[doc.id].approval_status === 'Approved') approved++;
                }
            });

            if (uploaded === 0) {
                alert('Sila muat naik sekurang-kurangnya satu dokumen sokongan sebelum menghantar.');
                return;
            }

            const activeParty = currentGenderTab === 'perempuan' ? `Pihak Perempuan (Negeri ${currentNegeriPerempuan})` : `Pihak Lelaki (Negeri ${currentNegeriLelaki})`;
            alert(`Status Dokumen: ${uploaded} fail dimuat naik (${approved} diluluskan oleh Pegawai Pentadbiran, ${uploaded - approved} belum diluluskan). Fail telah disegerakkan ke Portal Pegawai Jabatan Agama Islam ${activeParty}!`);
        }

        // Init on DOM Load
        document.addEventListener('DOMContentLoaded', () => {
            loadStoredUploads();
            tukarNegeriLelaki(currentNegeriLelaki);
            tukarNegeriPerempuan(currentNegeriPerempuan);
        });
    </script>
    <?php include __DIR__ . '/includes/ai_widget.php'; ?>
</body>
</html>
