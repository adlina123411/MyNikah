<?php
if (session_status() === PHP_SESSION_NONE) {
    @session_start();
}

// Connect to Database
if (file_exists(__DIR__ . '/config/db.php')) {
    require_once __DIR__ . '/config/db.php';
}

// Check or default applicant session info
$user_id = $_SESSION['user_id'] ?? null;
$reference_no = $_SESSION['reference_no'] ?? '';
$user_name = $_SESSION['user_name'] ?? '';
$user_ic = $_SESSION['user_ic'] ?? '';
$kariah_zone = $_SESSION['kariah_zone'] ?? '';
$jurisdiction = $_SESSION['jurisdiction'] ?? '';
$approval_phase = $_SESSION['approval_phase'] ?? 0;
$app_status = $_SESSION['app_status'] ?? 'DRAF';

// If DB connection active, fetch latest live record connected to this user/ref
$dbApp = null;
if (function_exists('dbGetApplication')) {
    if (!empty($reference_no)) {
        $dbApp = dbGetApplication($reference_no);
    } elseif (!empty($user_id)) {
        $dbApp = dbGetApplication('', $user_id);
    } elseif (!empty($user_ic)) {
        $u = dbGetUser($user_ic);
        if ($u) {
            $user_id = $u['id'];
            $dbApp = dbGetApplication('', $user_id);
        }
    }
}

if ($dbApp) {
    $reference_no = $dbApp['reference_no'];
    $_SESSION['reference_no'] = $reference_no;
    $user_name = !empty($dbApp['user_name']) ? $dbApp['user_name'] : (!empty($dbApp['groom_name']) ? $dbApp['groom_name'] : $user_name);
    $user_ic = !empty($dbApp['user_ic']) ? $dbApp['user_ic'] : (!empty($dbApp['groom_ic']) ? $dbApp['groom_ic'] : $user_ic);
    $jurisdiction = !empty($dbApp['state_jurisdiction']) ? $dbApp['state_jurisdiction'] : $jurisdiction;
    $kariah_zone = !empty($dbApp['kariah_zone']) ? $dbApp['kariah_zone'] : $kariah_zone;
    $approval_phase = isset($dbApp['approval_phase']) ? (int)$dbApp['approval_phase'] : (int)$approval_phase;
    $app_status = !empty($dbApp['status']) ? $dbApp['status'] : $app_status;

    $bride_name = !empty($dbApp['bride_name']) ? $dbApp['bride_name'] : ($_SESSION['bride_name'] ?? '');
    $bride_ic = !empty($dbApp['bride_ic']) ? $dbApp['bride_ic'] : ($_SESSION['bride_ic'] ?? '');
    $_SESSION['bride_name'] = $bride_name;
    $_SESSION['bride_ic'] = $bride_ic;

    $_SESSION['bride_status'] = $dbApp['bride_status'] ?? '';
    $_SESSION['wali_name'] = $dbApp['wali_name'] ?? '';
    $_SESSION['cadangan_tarikh'] = (!empty($dbApp['akad_date']) && $dbApp['akad_date'] !== '0000-00-00')
        ? ((strpos($dbApp['akad_date'], '-') !== false) ? date('d/m/Y', strtotime($dbApp['akad_date'])) : $dbApp['akad_date'])
        : '';
    $_SESSION['cadangan_masa'] = $dbApp['akad_time'] ?? '';
    $_SESSION['cadangan_lokasi'] = $dbApp['akad_venue'] ?? '';
    $_SESSION['cadangan_alamat'] = $dbApp['akad_address'] ?? '';
    $_SESSION['jurunikah_nama'] = $dbApp['assigned_jurunikah'] ?? '';
    $_SESSION['jurunikah_kariah'] = $dbApp['jurunikah_kariah'] ?? '';
    $_SESSION['booking_ref'] = $dbApp['booking_ref'] ?? '';
    $_SESSION['saksi_status'] = $dbApp['saksi_status'] ?? '';
    $_SESSION['saksi_keterangan'] = $dbApp['saksi_keterangan'] ?? '';
    if (empty($_SESSION['saksi_status']) && function_exists('dbGetWitnesses') && !empty($dbApp['id'])) {
        $wRows = dbGetWitnesses($dbApp['id']);
        if (!empty($wRows)) {
            $wc = count($wRows);
            $_SESSION['saksi_status'] = $wc >= 2 ? '2 Saksi Lengkap' : ($wc . ' Saksi Didaftarkan');
            $_SESSION['saksi_keterangan'] = 'Disahkan Bersama Kariah';
        }
    }
}

// Hydrate ONLY from active user registration / database (clear unfilled fields)
if (empty($user_name)) $user_name = $_SESSION['user_name'] ?? '';
if (empty($user_ic)) $user_ic = $_SESSION['user_ic'] ?? '';
$bride_name = !empty($_SESSION['bride_name']) ? $_SESSION['bride_name'] : ($dbApp['bride_name'] ?? ($_SESSION['registered_bride_name'] ?? ''));
$bride_ic = !empty($_SESSION['bride_ic']) ? $_SESSION['bride_ic'] : ($dbApp['bride_ic'] ?? ($_SESSION['registered_bride_ic'] ?? ''));
$_SESSION['bride_name'] = $bride_name;
$_SESSION['bride_ic'] = $bride_ic;

$groom_state = !empty($dbApp['groom_state']) ? $dbApp['groom_state'] : (!empty($dbApp['state_jurisdiction']) ? $dbApp['state_jurisdiction'] : (!empty($_SESSION['groom_state']) ? $_SESSION['groom_state'] : (!empty($_SESSION['registered_groom_state']) ? $_SESSION['registered_groom_state'] : 'Melaka')));
$bride_state = !empty($dbApp['bride_state']) ? $dbApp['bride_state'] : (!empty($_SESSION['bride_state']) ? $_SESSION['bride_state'] : (!empty($_SESSION['registered_bride_state']) ? $_SESSION['registered_bride_state'] : $groom_state));
$_SESSION['groom_state'] = $groom_state;
$_SESSION['bride_state'] = $bride_state;

$has_active_application = !empty($reference_no);
$progress_pct = $has_active_application ? min(100, max(0, $approval_phase * 20)) : 0;
?>
<!DOCTYPE html>
<html lang="ms" class="scroll-smooth">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Papan Pemuka Pemohon MyNikah</title>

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

        /* Subtle modern dot matrix background */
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
                
                <!-- 1. Papan Pemuka (Active) -->
                <a href="applicantDashboard.php" class="flex items-center justify-between px-3.5 py-2.5 rounded-xl text-xs font-bold bg-blue-600/15 text-blue-400 border border-blue-500/20 shadow-xs transition">
                    <div class="flex items-center gap-3">
                        <i class="fa-solid fa-table-columns text-sm w-4"></i>
                        <span>Papan Pemuka</span>
                    </div>
                    <span class="w-2 h-2 rounded-full bg-blue-500 animate-pulse"></span>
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
                <a href="#aliran-kemajuan" class="flex items-center justify-between px-3.5 py-2.5 rounded-xl text-xs font-semibold text-slate-400 hover:bg-white/5 hover:text-white transition group">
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
        <header class="bg-white border-b border-slate-200/80 sticky top-0 z-30 px-4 sm:px-6 lg:px-8 py-3.5 flex items-center justify-between">
            
            <!-- Left Side: Jurisdiction & Kariah Info -->
            <div class="flex items-center gap-3">
                <button type="button" onclick="toggleSidebar()" class="md:hidden text-slate-600 hover:text-slate-900 p-2 rounded-xl border border-slate-200 hover:bg-slate-50 transition shrink-0" title="Buka Menu">
                    <i class="fa-solid fa-bars text-base"></i>
                </button>

                <div class="flex items-center gap-2 flex-wrap text-xs">
                    <i class="fa-solid fa-landmark text-blue-600 text-sm"></i>
                    <span class="text-slate-500 font-semibold">Negeri Pemohon:</span>
                    <span class="bg-blue-50 text-blue-700 font-bold px-2.5 py-0.5 rounded-full text-[11px] flex items-center gap-1.5 border border-blue-200/60">
                        <span class="w-1.5 h-1.5 rounded-full bg-blue-600"></span>
                        Lelaki: <?= htmlspecialchars($groom_state) ?>
                    </span>
                    <span class="bg-pink-50 text-pink-700 font-bold px-2.5 py-0.5 rounded-full text-[11px] flex items-center gap-1.5 border border-pink-200/60">
                        <span class="w-1.5 h-1.5 rounded-full bg-pink-500"></span>
                        Perempuan: <?= htmlspecialchars($bride_state) ?>
                    </span>
                </div>
            </div>

            <!-- Right Side Actions & User Info -->
            <div class="flex items-center gap-3">
                
                <!-- Bantuan Kaunter Button -->
                <button type="button" onclick="openModal('modalBantuan')" class="hidden sm:flex items-center gap-2 px-3.5 py-1.5 rounded-full border border-slate-200 bg-white hover:bg-slate-50 text-slate-700 text-xs font-bold shadow-2xs transition">
                    <i class="fa-solid fa-headset text-slate-500"></i>
                    <span>Bantuan Kaunter</span>
                </button>

                <!-- User Profile Pill -->
                <div class="flex items-center gap-2.5 pl-2 border-l border-slate-200">
                    <div class="w-8 h-8 rounded-full bg-slate-200 text-slate-700 flex items-center justify-center font-bold text-xs ring-2 ring-white">
                        <i class="fa-solid fa-user text-slate-500 text-xs"></i>
                    </div>
                    <div class="text-left hidden lg:block">
                        <span class="text-xs font-extrabold text-slate-900 block leading-tight"><?= !empty($user_name) ? htmlspecialchars($user_name) : '-' ?></span>
                        <span class="text-[10px] text-slate-500 font-bold block leading-tight"><?= !empty($user_name) ? 'Pemohon Sah (' . htmlspecialchars($groom_state) . ')' : 'Belum Log Masuk' ?></span>
                    </div>
                </div>

            </div>

        </header>


        <!-- ========================================================== -->
        <!-- MAIN DASHBOARD CONTENT AREA                                -->
        <!-- ========================================================== -->
        <main class="p-4 sm:p-6 lg:p-8 space-y-6 max-w-7xl mx-auto w-full">
            
            <?php if (isset($_GET['status']) && $_GET['status'] === 'paid'): ?>
            <!-- Success Payment Notification Banner -->
            <div id="bannerPaidSuccess" class="bg-gradient-to-r from-emerald-600 to-teal-700 text-white rounded-2xl p-4 sm:p-5 shadow-lg flex flex-col sm:flex-row items-start sm:items-center justify-between gap-4 border border-emerald-400/40">
                <div class="flex items-start sm:items-center gap-3.5">
                    <div class="w-11 h-11 rounded-xl bg-white/20 backdrop-blur-xs flex items-center justify-center shrink-0 text-white text-xl shadow-inner">
                        <i class="fa-solid fa-receipt"></i>
                    </div>
                    <div>
                        <div class="flex items-center gap-2 flex-wrap">
                            <span class="font-extrabold text-sm sm:text-base">Pembayaran Fi & Muat Naik Dokumen Berjaya!</span>
                            <span class="bg-emerald-900/60 border border-emerald-300/40 text-emerald-200 text-[10px] font-mono font-bold px-2 py-0.5 rounded-full">Kew. 38 Dijana</span>
                        </div>
                        <p class="text-xs text-emerald-100 mt-0.5 leading-relaxed">
                            Resit Perbendaharaan Rasmi telah direkodkan. Permohonan No. <strong><?= htmlspecialchars($reference_no) ?></strong> telah disahkan dan dipromosikan ke <strong>Fasa 3: Pengesahan Kaunter & Temu Duga Bersama Jurunikah Kariah</strong>.
                        </p>
                    </div>
                </div>
                <div class="flex items-center gap-2 shrink-0 self-end sm:self-center">
                    <a href="#aliran-kemajuan" class="bg-white hover:bg-emerald-50 text-emerald-900 font-extrabold text-xs px-4 py-2 rounded-xl transition shadow-xs flex items-center gap-1.5">
                        <i class="fa-solid fa-timeline text-xs"></i>
                        <span>Lihat Aliran Status (Fasa 3)</span>
                    </a>
                    <button type="button" onclick="document.getElementById('bannerPaidSuccess').remove()" class="text-white/80 hover:text-white p-2 rounded-xl hover:bg-white/10 transition" title="Tutup">
                        <i class="fa-solid fa-xmark text-sm"></i>
                    </button>
                </div>
            </div>
            <?php endif; ?>

            <!-- ------------------------------------------------------ -->
            <!-- 1. HERO WELCOME CARD (Deep Navy Card)                  -->
            <!-- ------------------------------------------------------ -->
            <section class="bg-[#0b172a] rounded-3xl p-6 sm:p-8 text-white relative shadow-lg overflow-hidden border border-slate-800">
                
                <!-- Background ambient decorative glow -->
                <div class="absolute -right-20 -bottom-20 w-80 h-80 bg-blue-600/20 rounded-full blur-3xl pointer-events-none"></div>

                <div class="relative z-10 space-y-3.5">
                    
                    <!-- Top Badges Row -->
                    <div class="flex items-center gap-2.5 flex-wrap">
                        <span class="bg-slate-900/80 border border-slate-700/80 text-amber-400 text-xs font-extrabold px-3 py-1 rounded-full flex items-center gap-2 shadow-xs">
                            <span class="w-2 h-2 rounded-full <?= $has_active_application ? 'bg-amber-400 animate-pulse' : 'bg-slate-500' ?>"></span>
                            No. Rujukan: <?= !empty($reference_no) ? htmlspecialchars($reference_no) : '-' ?>
                        </span>
                        <span class="bg-amber-500/20 border border-amber-400/40 text-amber-300 text-xs font-extrabold px-3 py-1 rounded-full flex items-center gap-1.5 shadow-xs">
                            <i class="fa-solid fa-clock-rotate-left text-amber-400 text-xs"></i>
                            No. Kad Pengenalan: <?= $has_active_application ? 'Perlu Pengesahan Pegawai' : '-' ?>
                        </span>
                        <span class="bg-blue-950/70 border border-blue-800/60 text-blue-300 text-xs font-semibold px-3 py-1 rounded-full flex items-center gap-1.5">
                            <i class="fa-solid fa-location-dot text-blue-400 text-xs"></i>
                            Negeri Lelaki: <?= htmlspecialchars($groom_state) ?>
                        </span>
                        <span class="bg-pink-950/70 border border-pink-800/60 text-pink-300 text-xs font-semibold px-3 py-1 rounded-full flex items-center gap-1.5">
                            <i class="fa-solid fa-location-dot text-pink-400 text-xs"></i>
                            Negeri Perempuan: <?= htmlspecialchars($bride_state) ?>
                        </span>
                        <span class="bg-emerald-950/70 border border-emerald-800/60 text-emerald-400 text-xs font-semibold px-3 py-1 rounded-full flex items-center gap-1.5">
                            <?= $has_active_application ? 'Profil Bersatu Dipautkan' : 'Tiada Permohonan Aktif' ?>
                        </span>
                    </div>

                    <!-- Couple Names Headline (Nama Pihak Lelaki & Nama Pihak Perempuan) -->
                    <div>
                        <h1 class="text-2xl sm:text-3xl font-extrabold tracking-tight text-white leading-tight">
                            <?= htmlspecialchars($user_name) ?> <span class="text-amber-400 font-black">&</span> <?= htmlspecialchars($bride_name) ?>
                        </h1>
                        <p class="text-xs text-slate-300 font-medium mt-2 flex items-center gap-2 flex-wrap">
                            <span>MyKad Lelaki: <strong class="font-mono text-white font-bold"><?= htmlspecialchars($user_ic) ?></strong> <span class="bg-blue-500/20 text-blue-200 px-2 py-0.5 rounded-md text-[10px] font-bold border border-blue-400/30">Negeri: <?= htmlspecialchars($groom_state) ?></span></span>
                            <span class="text-slate-500">•</span>
                            <span>MyKad Perempuan: <strong class="font-mono text-white font-bold"><?= htmlspecialchars($bride_ic) ?></strong> <span class="bg-pink-500/20 text-pink-200 px-2 py-0.5 rounded-md text-[10px] font-bold border border-pink-400/30">Negeri: <?= htmlspecialchars($bride_state) ?></span></span>
                        </p>
                    </div>

                    <!-- Status Highlight Sub-Banner -->
                    <div>
                        <div class="inline-flex items-center gap-2 <?= $has_active_application ? 'bg-amber-500/10 border border-amber-500/30 text-amber-300' : 'bg-slate-800/80 border border-slate-700/80 text-slate-300' ?> text-xs font-bold px-3.5 py-2 rounded-xl">
                            <i class="fa-solid <?= $has_active_application ? 'fa-clipboard-check text-amber-400' : 'fa-circle-info text-slate-400' ?> text-xs shrink-0"></i>
                            <span><?= $has_active_application ? 'Permohonan Dihantar - Menunggu Pengesahan No. Kad Pengenalan & Temu Duga Pegawai' : 'Sila klik menu "Permohonan Baru" untuk memulakan permohonan kebenaran berkahwin.' ?></span>
                        </div>
                    </div>

                </div>
            </section>


            <!-- ------------------------------------------------------ -->
            <!-- 2. ALIRAN & KEMAJUAN PERMOHONAN NIKAH (5-Step Progress)-->
            <!-- ------------------------------------------------------ -->
            <section id="aliran-kemajuan" class="bg-white rounded-3xl p-6 border border-slate-200/80 shadow-2xs">
                
                <!-- Section Header with Progress Percentage -->
                <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 mb-6 pb-5 border-b border-slate-100">
                    <div>
                        <div class="flex items-center gap-2 flex-wrap">
                            <h2 class="text-base sm:text-lg font-extrabold text-slate-900 tracking-tight">
                                Aliran & Kemajuan Permohonan Nikah
                            </h2>
                            <span class="bg-blue-50 text-blue-700 border border-blue-200/60 text-[10px] font-bold px-2.5 py-0.5 rounded-full">
                                Enakmen Keluarga Islam
                            </span>
                        </div>
                        <p class="text-xs text-slate-500 mt-0.5 font-normal">
                            Sistem bersepadu pemantauan kelulusan enakmen keluarga islam mengikut piawaian JAKIM/JAWI
                        </p>
                    </div>

                    <!-- Right Progress Gauge -->
                    <div class="flex items-center gap-3">
                        <div class="w-28 sm:w-36 h-2 bg-slate-100 rounded-full overflow-hidden">
                            <div class="bg-blue-600 h-full rounded-full transition-all duration-500" style="width: <?= $progress_pct ?>%"></div>
                        </div>
                        <span class="<?= ($has_active_application && $approval_phase > 0) ? 'bg-blue-50 text-blue-700 border-blue-200/60' : 'bg-slate-100 text-slate-600 border-slate-200/80' ?> border text-xs font-bold px-3 py-1 rounded-full flex items-center gap-1.5 shrink-0">
                            <i class="fa-regular fa-clock <?= ($has_active_application && $approval_phase > 0) ? 'text-blue-500' : 'text-slate-400' ?> text-xs"></i>
                            Tahap <?= $approval_phase ?> / 5 Selesai (<?= $progress_pct ?>%)
                        </span>
                    </div>
                </div>

                <!-- 5 Horizontal Stepper Steps (Dynamic from DB) -->
                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-3">
                    
                    <!-- Step 1: Maklumat Asas -->
                    <div class="p-3.5 rounded-2xl <?= $approval_phase >= 1 ? 'bg-emerald-50/80 border-emerald-200/80' : 'bg-slate-50/80 border-slate-200/80' ?> border flex flex-col justify-between">
                        <div class="flex items-center justify-between mb-2">
                            <div class="w-7 h-7 rounded-full <?= $approval_phase >= 1 ? 'bg-emerald-600 text-white' : 'bg-slate-200 text-slate-500' ?> flex items-center justify-center text-xs font-extrabold">
                                <?= $approval_phase >= 1 ? '<i class="fa-solid fa-check"></i>' : '1' ?>
                            </div>
                            <span class="<?= $approval_phase >= 1 ? 'bg-emerald-100 text-emerald-800' : 'bg-slate-200/70 text-slate-500' ?> font-extrabold text-[9px] px-2 py-0.5 rounded-md">
                                FASA 1
                            </span>
                        </div>
                        <div>
                            <strong class="text-xs font-bold text-slate-800 block">Maklumat Asas</strong>
                            <span class="text-[10px] <?= $approval_phase >= 1 ? 'text-emerald-700 font-bold' : 'text-slate-400' ?> block leading-tight mt-0.5"><?= $approval_phase >= 1 ? 'Selesai Didaftar' : 'Belum Selesai' ?></span>
                        </div>
                    </div>

                    <!-- Step 2: Saringan & Kursus -->
                    <div class="p-3.5 rounded-2xl <?= $approval_phase >= 2 ? 'bg-emerald-50/80 border-emerald-200/80' : 'bg-slate-50/80 border-slate-200/80' ?> border flex flex-col justify-between">
                        <div class="flex items-center justify-between mb-2">
                            <div class="w-7 h-7 rounded-full <?= $approval_phase >= 2 ? 'bg-emerald-600 text-white' : 'bg-slate-200 text-slate-500' ?> flex items-center justify-center text-xs font-extrabold">
                                <?= $approval_phase >= 2 ? '<i class="fa-solid fa-check"></i>' : '2' ?>
                            </div>
                            <span class="<?= $approval_phase >= 2 ? 'bg-emerald-100 text-emerald-800' : 'bg-slate-200/70 text-slate-500' ?> font-extrabold text-[9px] px-2 py-0.5 rounded-md">
                                FASA 2
                            </span>
                        </div>
                        <div>
                            <strong class="text-xs font-bold text-slate-800 block">Saringan & Kursus</strong>
                            <span class="text-[10px] <?= $approval_phase >= 2 ? 'text-emerald-700 font-bold' : 'text-slate-400' ?> block leading-tight mt-0.5"><?= $approval_phase >= 2 ? 'Lulus Saringan' : 'Belum Selesai' ?></span>
                        </div>
                    </div>

                    <!-- Step 3: Pengesahan & Wali -->
                    <div class="p-3.5 rounded-2xl <?= $approval_phase > 3 ? 'bg-emerald-50/80 border-emerald-200/80' : ($approval_phase == 3 ? 'bg-amber-50/80 border-amber-300' : 'bg-slate-50/80 border-slate-200/80') ?> border flex flex-col justify-between">
                        <div class="flex items-center justify-between mb-2">
                            <div class="w-7 h-7 rounded-full <?= $approval_phase > 3 ? 'bg-emerald-600 text-white' : ($approval_phase == 3 ? 'bg-amber-500 text-white animate-pulse' : 'bg-slate-200 text-slate-500') ?> flex items-center justify-center text-xs font-extrabold">
                                <?= $approval_phase > 3 ? '<i class="fa-solid fa-check"></i>' : '3' ?>
                            </div>
                            <span class="<?= $approval_phase > 3 ? 'bg-emerald-100 text-emerald-800' : ($approval_phase == 3 ? 'bg-amber-200 text-amber-900' : 'bg-slate-200/70 text-slate-500') ?> font-extrabold text-[9px] px-2 py-0.5 rounded-md">
                                FASA 3
                            </span>
                        </div>
                        <div>
                            <strong class="text-xs font-bold text-slate-800 block">Pengesahan & Wali</strong>
                            <span class="text-[10px] <?= $approval_phase > 3 ? 'text-emerald-700 font-bold' : ($approval_phase == 3 ? 'text-amber-700 font-bold' : 'text-slate-400') ?> block leading-tight mt-0.5"><?= $approval_phase > 3 ? 'Selesai Temuduga' : ($approval_phase == 3 ? 'Temuduga Kariah' : 'Belum Selesai') ?></span>
                        </div>
                    </div>

                    <!-- Step 4: Kebenaran PAID -->
                    <div class="p-3.5 rounded-2xl <?= $approval_phase >= 4 ? 'bg-emerald-50/80 border-emerald-200/80' : 'bg-slate-50/80 border-slate-200/80' ?> border flex flex-col justify-between">
                        <div class="flex items-center justify-between mb-2">
                            <div class="w-7 h-7 rounded-full <?= $approval_phase >= 4 ? 'bg-emerald-600 text-white' : 'bg-slate-200 text-slate-500' ?> flex items-center justify-center text-xs font-extrabold">
                                <?= $approval_phase >= 4 ? '<i class="fa-solid fa-check"></i>' : '4' ?>
                            </div>
                            <span class="<?= $approval_phase >= 4 ? 'bg-emerald-100 text-emerald-800' : 'bg-slate-200/70 text-slate-500' ?> font-extrabold text-[9px] px-2 py-0.5 rounded-md">
                                FASA 4
                            </span>
                        </div>
                        <div>
                            <strong class="text-xs font-bold text-slate-800 block">Kebenaran PAID</strong>
                            <span class="text-[10px] <?= $approval_phase >= 4 ? 'text-emerald-700 font-bold' : 'text-slate-400' ?> block leading-tight mt-0.5"><?= $approval_phase >= 4 ? 'Lulus Kebenaran' : 'Belum Selesai' ?></span>
                        </div>
                    </div>

                    <!-- Step 5: Penetapan Akad -->
                    <div class="p-3.5 rounded-2xl <?= $approval_phase >= 5 ? 'bg-emerald-50/80 border-emerald-200/80' : 'bg-slate-50/80 border-slate-200/80' ?> border flex flex-col justify-between">
                        <div class="flex items-center justify-between mb-2">
                            <div class="w-7 h-7 rounded-full <?= $approval_phase >= 5 ? 'bg-emerald-600 text-white' : 'bg-slate-200 text-slate-500' ?> flex items-center justify-center text-xs font-extrabold">
                                <?= $approval_phase >= 5 ? '<i class="fa-solid fa-check"></i>' : '5' ?>
                            </div>
                            <span class="<?= $approval_phase >= 5 ? 'bg-emerald-100 text-emerald-800' : 'bg-slate-200/70 text-slate-500' ?> font-extrabold text-[9px] px-2 py-0.5 rounded-md">
                                FASA 5
                            </span>
                        </div>
                        <div>
                            <strong class="text-xs font-bold text-slate-800 block">Penetapan Akad</strong>
                            <span class="text-[10px] <?= $approval_phase >= 5 ? 'text-emerald-700 font-bold' : 'text-slate-400' ?> block leading-tight mt-0.5"><?= $approval_phase >= 5 ? 'Selesai Ijab Qabul' : 'Belum Selesai' ?></span>
                        </div>
                    </div>

                </div>

            </section>


            <!-- ------------------------------------------------------ -->
            <!-- 3. MAIN DASHBOARD GRID (8 Cols Left, 4 Cols Right)     -->
            <!-- ------------------------------------------------------ -->
            <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
                
                <!-- ================================================== -->
                <!-- LEFT COLUMN: Wedding Details & Partner Profile (8) -->
                <!-- ================================================== -->
                <div class="lg:col-span-8 space-y-6">
                    
                    <!-- Card A: Maklumat Cadangan Majlis Akad -->
                    <div class="bg-white rounded-3xl p-6 border border-slate-200/80 shadow-2xs">
                        
                        <div class="flex items-center justify-between pb-4 border-b border-slate-100 flex-wrap gap-2">
                            <div class="flex items-center gap-3">
                                <div class="w-9 h-9 rounded-full bg-blue-50 text-blue-600 flex items-center justify-center text-sm">
                                    <i class="fa-regular fa-heart"></i>
                                </div>
                                <div>
                                    <h3 class="text-sm sm:text-base font-extrabold text-slate-900 leading-tight">
                                        Maklumat Cadangan Majlis Akad
                                    </h3>
                                    <p class="text-[11px] text-slate-400">
                                        Perincian tarikh, jurunikah, dan lokasi masjid
                                    </p>
                                </div>
                            </div>
                            <?php
                            $cadanganStateLabel = function_exists('dbGetOfficerForState') ? (dbGetOfficerForState($groom_state)['label'] ?? $groom_state) : $groom_state;
                            $hasCadanganFilled = !empty($_SESSION['cadangan_tarikh']) || !empty($_SESSION['cadangan_lokasi']);
                            ?>
                            <span class="<?= $hasCadanganFilled ? 'bg-emerald-50 text-emerald-700 border-emerald-200/60' : 'bg-slate-100 text-slate-600 border-slate-200/80' ?> border text-xs font-bold px-3 py-1 rounded-full flex items-center gap-1.5">
                                <i class="fa-solid <?= $hasCadanganFilled ? 'fa-circle-check' : 'fa-clock' ?> text-xs"></i>
                                <?= htmlspecialchars($cadanganStateLabel) ?>
                            </span>
                        </div>

                        <!-- 4 Detail Blocks (2x2 Grid) -->
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 mt-5">
                            
                            <!-- Box 1: Tarikh & Masa -->
                            <div class="p-4 rounded-2xl bg-slate-50 border border-slate-200/70 flex items-start gap-3.5">
                                <div class="w-10 h-10 rounded-xl bg-blue-600 text-white flex items-center justify-center shrink-0 shadow-xs">
                                    <i class="fa-regular fa-calendar-days text-base"></i>
                                </div>
                                <div>
                                    <span class="text-[10px] text-slate-400 font-extrabold uppercase tracking-wider block">Tarikh & Masa Cadangan</span>
                                    <strong class="text-sm font-extrabold text-slate-900 block mt-0.5"><?= !empty($_SESSION['cadangan_tarikh']) ? htmlspecialchars($_SESSION['cadangan_tarikh']) : '-' ?></strong>
                                    <span class="text-xs text-slate-500 font-medium"><?= !empty($_SESSION['cadangan_masa']) ? htmlspecialchars($_SESSION['cadangan_masa']) : 'Belum Ditetapkan' ?></span>
                                </div>
                            </div>

                            <!-- Box 2: Lokasi Masjid -->
                            <div class="p-4 rounded-2xl bg-slate-50 border border-slate-200/70 flex items-start gap-3.5">
                                <div class="w-10 h-10 rounded-xl bg-slate-900 text-white flex items-center justify-center shrink-0 shadow-xs">
                                    <i class="fa-solid fa-house-chimney text-base text-blue-400"></i>
                                </div>
                                <div>
                                    <span class="text-[10px] text-slate-400 font-extrabold uppercase tracking-wider block">Lokasi Akad Nikah</span>
                                    <strong class="text-sm font-extrabold text-slate-900 block mt-0.5"><?= !empty($_SESSION['cadangan_lokasi']) ? htmlspecialchars($_SESSION['cadangan_lokasi']) : '-' ?></strong>
                                    <span class="text-xs text-slate-500 font-medium"><?= !empty($_SESSION['cadangan_alamat']) ? htmlspecialchars($_SESSION['cadangan_alamat']) : 'Belum Ditetapkan' ?></span>
                                </div>
                            </div>

                            <!-- Box 3: Jurunikah Ditugaskan -->
                            <div class="p-4 rounded-2xl bg-slate-50 border border-slate-200/70 flex items-start gap-3.5">
                                <div class="w-10 h-10 rounded-xl bg-indigo-600 text-white flex items-center justify-center shrink-0 shadow-xs">
                                    <i class="fa-solid fa-user-tie text-base"></i>
                                </div>
                                <div>
                                    <span class="text-[10px] text-slate-400 font-extrabold uppercase tracking-wider block">Jurunikah Ditugaskan</span>
                                    <strong class="text-sm font-extrabold text-slate-900 block mt-0.5"><?= !empty($_SESSION['jurunikah_nama']) ? htmlspecialchars($_SESSION['jurunikah_nama']) : '-' ?></strong>
                                    <span class="text-xs text-slate-500 font-medium"><?= !empty($_SESSION['jurunikah_kariah']) ? 'Kariah: ' . htmlspecialchars($_SESSION['jurunikah_kariah']) : 'Belum Ditugaskan' ?></span>
                                </div>
                            </div>

                            <!-- Box 4: Status 2 Saksi -->
                            <div class="p-4 rounded-2xl bg-slate-50 border border-slate-200/70 flex items-start gap-3.5">
                                <div class="w-10 h-10 rounded-xl bg-emerald-600 text-white flex items-center justify-center shrink-0 shadow-xs">
                                    <i class="fa-solid fa-user-group text-base"></i>
                                </div>
                                <div>
                                    <span class="text-[10px] text-slate-400 font-extrabold uppercase tracking-wider block">Status 2 Orang Saksi</span>
                                    <strong class="text-sm font-extrabold text-slate-900 block mt-0.5"><?= !empty($_SESSION['saksi_status']) ? htmlspecialchars($_SESSION['saksi_status']) : '-' ?></strong>
                                    <span class="text-xs text-slate-500 font-medium"><?= !empty($_SESSION['saksi_keterangan']) ? htmlspecialchars($_SESSION['saksi_keterangan']) : 'Belum Didaftarkan' ?></span>
                                </div>
                            </div>

                        </div>

                    </div>


                    <!-- Card B: Maklumat Bakal Isteri -->
                    <div class="bg-white rounded-3xl p-6 border border-slate-200/80 shadow-2xs">
                        <div class="flex flex-col sm:flex-row items-start sm:items-center gap-4">
                            
                            <!-- Avatar with Verified Badge -->
                            <div class="relative shrink-0">
                                <div class="w-16 h-16 rounded-full bg-slate-100 border-2 border-slate-200 flex items-center justify-center text-slate-400 text-2xl overflow-hidden shadow-xs">
                                    <i class="fa-solid fa-user"></i>
                                </div>
                                <span class="absolute -bottom-1 -right-1 w-5 h-5 rounded-full <?= !empty($_SESSION['bride_name']) ? 'bg-amber-500 text-white' : 'bg-slate-300 text-slate-500' ?> flex items-center justify-center text-[10px] ring-2 ring-white" title="Status Pengesahan">
                                    <i class="fa-solid fa-clock-rotate-left"></i>
                                </span>
                            </div>

                            <!-- Partner Details -->
                            <div class="flex-1 space-y-1">
                                <span class="text-[10px] font-extrabold text-blue-600 tracking-wider uppercase block">
                                    Maklumat Bakal Isteri
                                </span>
                                <h3 class="text-lg font-extrabold text-slate-900 tracking-tight leading-tight">
                                    <?= !empty($bride_name) ? htmlspecialchars($bride_name) : '<span class="text-slate-400">Belum Diisi</span>' ?>
                                </h3>
                                <p class="text-xs text-slate-500 font-medium flex items-center gap-1.5 flex-wrap">
                                    <span>No. KP: <span class="font-mono text-slate-700 font-bold"><?= !empty($bride_ic) ? htmlspecialchars($bride_ic) : '-' ?></span></span>
                                    <span>•</span>
                                    <span>Warganegara (Malaysia)</span>
                                    <span>•</span>
                                    <span class="inline-flex items-center gap-1 bg-pink-50 text-pink-700 px-2.5 py-0.5 rounded-full font-bold text-[11px] border border-pink-200">
                                        <i class="fa-solid fa-location-dot text-[10px]"></i>
                                        Negeri: <?= htmlspecialchars($bride_state) ?>
                                    </span>
                                </p>
                                <p class="text-xs text-slate-700 font-bold">
                                    Wali: <span class="font-extrabold text-slate-900"><?= !empty($_SESSION['wali_name']) ? htmlspecialchars($_SESSION['wali_name']) : '-' ?></span>
                                </p>
                                <div class="flex items-center gap-2 pt-1 flex-wrap">
                                    <span class="text-xs font-bold text-slate-700 bg-slate-100 border border-slate-200/60 px-3 py-1 rounded-full">
                                        Status: <?= !empty($_SESSION['bride_status']) ? htmlspecialchars($_SESSION['bride_status']) : '-' ?>
                                    </span>
                                    <span class="text-xs font-bold text-slate-700 bg-slate-100 border border-slate-200 px-3 py-1 rounded-full flex items-center gap-1">
                                        <i class="fa-solid fa-clock-rotate-left text-slate-400 text-xs"></i>
                                        IC: <?= !empty($_SESSION['bride_ic']) ? 'Perlu Pengesahan Pegawai' : '-' ?>
                                    </span>
                                    <a href="javascript:void(0)" onclick="<?= !empty($_SESSION['bride_name']) ? "alert('Borang 2C: Pengesahan Wakalah & Persetujuan Wali sedia dimuat turun.');" : "alert('Sila buat permohonan terlebih dahulu.');" ?>" class="text-xs font-bold text-blue-700 bg-blue-50 border border-blue-200/60 hover:bg-blue-100 px-3 py-1 rounded-full transition flex items-center gap-1.5">
                                        <i class="fa-regular fa-file-pdf text-blue-600"></i>
                                        <span>Borang 2C Sedia</span>
                                    </a>
                                </div>
                            </div>

                        </div>
                    </div>


                    <!-- Card C: Status Pengesahan Wali & Saksi Kariah -->
                    <div class="bg-white rounded-3xl p-5 border border-slate-200/80 shadow-2xs flex flex-col sm:flex-row items-start sm:items-center justify-between gap-3">
                        <div class="flex items-center gap-3.5">
                            <div class="w-10 h-10 rounded-2xl bg-amber-50 text-amber-600 flex items-center justify-center text-lg shrink-0 border border-amber-200/60">
                                <i class="fa-solid fa-user-shield"></i>
                            </div>
                            <div>
                                <div class="flex items-center gap-2 flex-wrap">
                                    <strong class="text-sm font-extrabold text-slate-900">Status Pengesahan Wali & Saksi Kariah</strong>
                                    <span class="<?= $has_active_application ? 'bg-amber-100 text-amber-800' : 'bg-slate-100 text-slate-600' ?> text-[10px] font-extrabold px-2.5 py-0.5 rounded-full">
                                        <?= $has_active_application ? 'Fasa 3 Sedang Diproses' : 'Belum Bermula' ?>
                                    </span>
                                    <span class="text-[10px] text-slate-400 font-medium">Enakmen 2/1984 Sek. 13</span>
                                </div>
                                <p class="text-xs text-slate-500 mt-0.5 font-normal">
                                    Semakan persetujuan wali mujbir dan rekod saksi perkahwinan
                                </p>
                            </div>
                        </div>
                    </div>

                </div>


                <!-- ================================================== -->
                <!-- RIGHT COLUMN: Actions Required & Document List (4) -->
                <!-- ================================================== -->
                <div class="lg:col-span-4 space-y-6">
                    
                    <!-- Callout Card 1: TINDAKAN DIPERLUKAN SEGERA (Amber Warning Card) -->
                    <div class="bg-amber-50/70 border border-amber-300/80 rounded-3xl p-6 shadow-2xs space-y-3.5">
                        
                        <!-- Header -->
                        <div class="flex items-center justify-between">
                            <div class="flex items-center gap-2.5">
                                <div class="w-7 h-7 rounded-xl bg-amber-500 text-white flex items-center justify-center font-bold text-sm shadow-xs">
                                    <i class="fa-solid fa-exclamation"></i>
                                </div>
                                <span class="text-[11px] font-extrabold text-amber-900 tracking-wider uppercase">
                                    Tindakan Diperlukan Segera
                                </span>
                            </div>
                            <span class="bg-amber-200/70 text-amber-900 text-[10px] font-extrabold px-2 py-0.5 rounded-full">
                                Fasa 3
                            </span>
                        </div>

                        <!-- Card Content -->
                        <div>
                            <h4 class="text-sm font-extrabold text-slate-900 leading-snug">
                                Surat Pengesahan Taraf Perkahwinan Majikan
                            </h4>
                            <p class="text-xs text-slate-600 leading-relaxed font-normal mt-1.5">
                                Sila muat naik Surat Akuan Taraf Perkahwinan Bujang yang bertandatangan majikan rasmi atau Penghulu/Ketua Kampung sebelum sesi temuduga kariah. (Format PDF, maksimum 5MB).
                            </p>
                        </div>

                        <!-- Action Buttons -->
                        <div class="pt-1 space-y-2">
                            <button type="button" onclick="openModal('modalUploadSurat')" class="w-full bg-[#d97706] hover:bg-[#b45309] text-white font-bold text-xs py-3 px-4 rounded-xl shadow-xs transition flex items-center justify-center gap-2">
                                <i class="fa-solid fa-arrow-up-from-bracket text-xs"></i>
                                <span>Muat Naik Dokumen (PDF)</span>
                            </button>
                            <a href="javascript:void(0)" onclick="alert('Templat Surat Akuan Bujang Majikan (.DOCX) dimuat turun.');" class="text-xs font-bold text-slate-600 hover:text-slate-900 flex items-center justify-center gap-1.5 py-1 text-center hover:underline">
                                <i class="fa-solid fa-file-arrow-down text-slate-400"></i>
                                <span>Templat Rasmi (.DOCX)</span>
                            </a>
                        </div>

                    </div>


                    <!-- Card 2: Status Dokumen Mandatori & Kelulusan Pegawai -->
                    <?php
                    $liveDocs = function_exists('dbGetUploadedDocuments') ? dbGetUploadedDocuments('', $reference_no) : ($_SESSION['uploaded_documents'] ?? []);
                    $totalApproved = 0;
                    $totalDocs = count($liveDocs);
                    foreach ($liveDocs as $ld) {
                        if (($ld['approval_status'] ?? '') === 'Approved') $totalApproved++;
                    }

                    // Jika pemohon sudah memuat naik dokumen khusus negeri mereka, paparkan senarai sebenar tersebut
                    if (!empty($liveDocs)) {
                        $dashDocs = [];
                        foreach (array_slice($liveDocs, 0, 6, true) as $code => $lDoc) {
                            $dashDocs[$code] = [
                                'title' => $lDoc['doc_title'] ?? $code,
                                'default_desc' => 'Pegawai Negeri (' . ($lDoc['state'] ?? $groom_state) . ')'
                            ];
                        }
                    } else {
                        // Standard mandatory documents for dashboard display
                        $dashDocs = [
                            'doc_2_l' => ['title' => 'Salinan MyKad Pemohon Lelaki', 'default_desc' => 'Perlu Disahkan oleh Pegawai Pentadbiran (' . $groom_state . ')'],
                            'doc_3_l' => ['title' => 'Laporan Ujian Saringan HIV KKM', 'default_desc' => 'KKM • Tidak Reaktif'],
                            'doc_4_l' => ['title' => 'Sijil Kursus Pra-Perkahwinan (MBKP)', 'default_desc' => 'Diiktiraf JAKIM / JAIN'],
                            'doc_5_l' => ['title' => 'Surat Perakuan Bujang Majikan / Penghulu', 'default_desc' => 'Pengesahan Status Bujang']
                        ];
                    }
                    ?>
                    <div class="bg-white rounded-3xl p-6 border border-slate-200/80 shadow-2xs space-y-4">
                        
                        <div class="flex items-center justify-between pb-3 border-b border-slate-100 flex-wrap gap-2">
                            <div class="flex items-center gap-2">
                                <i class="fa-regular fa-folder-closed text-blue-600 text-sm"></i>
                                <h4 class="text-sm font-extrabold text-slate-900">
                                    Status Dokumen Mandatori & Kelulusan Pegawai
                                </h4>
                            </div>
                            <span class="<?= $totalApproved > 0 ? 'bg-emerald-50 text-emerald-700 border-emerald-300' : 'bg-amber-50 text-amber-800 border-amber-300' ?> border text-xs font-extrabold px-2.5 py-0.5 rounded-full">
                                <?= $totalApproved > 0 ? ($totalApproved . ' Diluluskan Pegawai') : 'Menunggu Kelulusan' ?>
                            </span>
                        </div>

                        <!-- 4 Document Status Items -->
                        <div class="space-y-3">
                            <?php foreach ($dashDocs as $dKey => $dInfo): 
                                $docData = $liveDocs[$dKey] ?? null;
                                $status = $docData['approval_status'] ?? ($has_active_application ? 'Pending' : 'None');
                            ?>
                            <div class="flex items-center justify-between p-2.5 rounded-xl hover:bg-slate-50 transition border border-transparent hover:border-slate-100">
                                <div class="flex items-center gap-2.5">
                                    <?php if ($status === 'Approved'): ?>
                                        <i class="fa-solid fa-circle-check text-emerald-500 text-base shrink-0"></i>
                                    <?php elseif ($status === 'Rejected'): ?>
                                        <i class="fa-solid fa-circle-xmark text-rose-500 text-base shrink-0"></i>
                                    <?php elseif ($status === 'Pending'): ?>
                                        <i class="fa-solid fa-clock text-amber-500 text-base shrink-0"></i>
                                    <?php else: ?>
                                        <i class="fa-regular fa-circle-xmark text-slate-300 text-base shrink-0"></i>
                                    <?php endif; ?>
                                    <div>
                                        <strong class="text-xs font-bold text-slate-800 block"><?= htmlspecialchars($dInfo['title']) ?></strong>
                                        <span class="text-[10px] text-slate-500 block font-semibold">
                                            <?php if ($status === 'Approved'): ?>
                                                <span class="text-emerald-700">Diluluskan oleh Pegawai (<?= htmlspecialchars($groom_state) ?>)</span>
                                            <?php elseif ($status === 'Rejected'): ?>
                                                <span class="text-rose-600">Ditolak (Perlu Muat Naik Semula)</span>
                                            <?php elseif ($status === 'Pending'): ?>
                                                <span class="text-amber-700">Menunggu Kelulusan Pegawai (<?= htmlspecialchars($groom_state) ?>)</span>
                                            <?php else: ?>
                                                Belum Dimuat Naik
                                            <?php endif; ?>
                                        </span>
                                    </div>
                                </div>
                                <span class="<?php
                                    if ($status === 'Approved') echo 'bg-emerald-50 text-emerald-700 border-emerald-300';
                                    elseif ($status === 'Rejected') echo 'bg-rose-50 text-rose-700 border-rose-300';
                                    elseif ($status === 'Pending') echo 'bg-amber-50 text-amber-800 border-amber-300';
                                    else echo 'bg-slate-100 text-slate-500 border-slate-200';
                                ?> border text-[10px] font-extrabold px-2.5 py-0.5 rounded-full whitespace-nowrap">
                                    <?php
                                    if ($status === 'Approved') echo 'Diluluskan';
                                    elseif ($status === 'Rejected') echo 'Tidak Diluluskan';
                                    elseif ($status === 'Pending') echo 'Belum Diluluskan';
                                    else echo 'Belum Dimuat Naik';
                                    ?>
                                </span>
                            </div>
                            <?php endforeach; ?>
                        </div>

                        <!-- Footer Link -->
                        <div class="pt-2 border-t border-slate-100 text-center">
                            <a href="dokumenSokongan.php" class="text-xs font-bold text-blue-600 hover:text-blue-700 inline-flex items-center gap-1.5 hover:underline">
                                <span>Urus & Semak Kelulusan Pegawai Mengikut Negeri</span>
                                <i class="fa-solid fa-arrow-right text-[10px]"></i>
                            </a>
                        </div>

                    </div>

                </div>

            </div>

        </main>

    </div>


    <!-- ============================================================== -->
    <!-- MODALS (Interactive Popups)                                    -->
    <!-- ============================================================== -->

    <!-- Modal 1: Upload Surat Majikan -->
    <div id="modalUploadSurat" class="fixed inset-0 bg-slate-900/60 z-50 hidden backdrop-blur-xs flex items-center justify-center p-4">
        <div class="bg-white rounded-3xl max-w-lg w-full p-6 shadow-2xl border border-slate-200 space-y-4">
            <div class="flex items-center justify-between pb-3 border-b border-slate-100">
                <div class="flex items-center gap-2.5">
                    <div class="w-8 h-8 rounded-xl bg-amber-100 text-amber-700 flex items-center justify-center font-bold text-sm">
                        <i class="fa-solid fa-cloud-arrow-up"></i>
                    </div>
                    <div>
                        <h4 class="text-sm font-extrabold text-slate-900">Muat Naik Surat Pengesahan Majikan</h4>
                        <span class="text-[10px] text-slate-400">Format PDF sahaja • Maksimum 5MB</span>
                    </div>
                </div>
                <button type="button" onclick="closeModal('modalUploadSurat')" class="text-slate-400 hover:text-slate-600 p-1">
                    <i class="fa-solid fa-xmark text-lg"></i>
                </button>
            </div>

            <!-- Drag and drop zone -->
            <div class="border-2 border-dashed border-slate-200 hover:border-blue-500 rounded-2xl p-8 text-center cursor-pointer bg-slate-50/50 hover:bg-blue-50/20 transition group">
                <i class="fa-solid fa-file-arrow-up text-3xl text-slate-400 group-hover:text-blue-600 transition-colors"></i>
                <p class="text-xs font-bold text-slate-700 mt-2">Pilih fail daripada peranti anda atau seret ke sini</p>
                <p class="text-[10px] text-slate-400 mt-0.5">Surat_Akuan_Bujang_Majikan.pdf</p>
                <input type="file" class="hidden" id="fileUploadInput" onchange="handleFileSelected(this)">
                <button type="button" onclick="document.getElementById('fileUploadInput').click()" class="mt-4 px-4 py-2 bg-white border border-slate-200 text-slate-700 hover:bg-slate-50 font-bold text-xs rounded-xl shadow-2xs">
                    Pilih Fail Dokumen
                </button>
            </div>

            <div class="flex items-center justify-end gap-2 pt-2">
                <button type="button" onclick="closeModal('modalUploadSurat')" class="px-4 py-2.5 text-xs font-bold text-slate-600 hover:bg-slate-100 rounded-xl transition">
                    Batal
                </button>
                <button type="button" onclick="simulasiMuatNaik()" class="px-5 py-2.5 bg-blue-600 hover:bg-blue-700 text-white text-xs font-bold rounded-xl shadow-xs transition">
                    Hantar Dokumen
                </button>
            </div>
        </div>
    </div>


    <!-- Modal 2: Jadualkan Temu Duga -->
    <div id="modalTemuduga" class="fixed inset-0 bg-slate-900/60 z-50 hidden backdrop-blur-xs flex items-center justify-center p-4">
        <div class="bg-white rounded-3xl max-w-lg w-full p-6 shadow-2xl border border-slate-200 space-y-4">
            <div class="flex items-center justify-between pb-3 border-b border-slate-100">
                <div class="flex items-center gap-2.5">
                    <div class="w-8 h-8 rounded-xl bg-blue-100 text-blue-700 flex items-center justify-center font-bold text-sm">
                        <i class="fa-regular fa-calendar-check"></i>
                    </div>
                    <div>
                        <h4 class="text-sm font-extrabold text-slate-900">Jadualkan Temu Duga Kariah</h4>
                        <span class="text-[10px] text-slate-400">Pusat Zon: Segambut / Jalan Duta</span>
                    </div>
                </div>
                <button type="button" onclick="closeModal('modalTemuduga')" class="text-slate-400 hover:text-slate-600 p-1">
                    <i class="fa-solid fa-xmark text-lg"></i>
                </button>
            </div>

            <div class="space-y-3 text-xs">
                <div>
                    <label class="block font-bold text-slate-700 mb-1">Pilih Tarikh Temu Duga</label>
                    <input type="date" value="" class="w-full border border-slate-200 rounded-xl px-3.5 py-2.5 text-xs font-semibold focus:border-blue-600 outline-none">
                </div>
                <div>
                    <label class="block font-bold text-slate-700 mb-1">Pilih Slot Masa</label>
                    <select class="w-full border border-slate-200 rounded-xl px-3.5 py-2.5 text-xs font-semibold focus:border-blue-600 outline-none">
                        <option value="" disabled selected>-- Sila Pilih Slot Masa --</option>
                        <option>10:00 Pagi - 10:45 Pagi (Sesi Pagi 1)</option>
                        <option>11:30 Pagi - 12:15 Tengah Hari (Sesi Pagi 2)</option>
                        <option>02:30 Petang - 03:15 Petang (Sesi Petang 1)</option>
                    </select>
                </div>
                <div>
                    <label class="block font-bold text-slate-700 mb-1">Kehadiran Bersama</label>
                    <div class="space-y-1.5 pt-1">
                        <label class="flex items-center gap-2"><input type="checkbox" class="rounded text-blue-600"> <span>Pemohon (Lelaki)</span></label>
                        <label class="flex items-center gap-2"><input type="checkbox" class="rounded text-blue-600"> <span>Wali Mujbir (Bapa Kandung)</span></label>
                        <label class="flex items-center gap-2"><input type="checkbox" class="rounded text-blue-600"> <span>2 Orang Saksi Sah</span></label>
                    </div>
                </div>
            </div>

            <div class="flex items-center justify-between gap-2 pt-2 border-t border-slate-100 flex-wrap">
                <a href="temujanjiAkad.php" class="px-4 py-2 text-xs font-bold text-blue-700 bg-blue-50 hover:bg-blue-100 rounded-xl transition flex items-center gap-1.5 border border-blue-200">
                    <i class="fa-solid fa-arrow-up-right-from-square text-[10px]"></i>
                    <span>Buka Halaman Penuh</span>
                </a>
                <div class="flex items-center gap-2">
                    <button type="button" onclick="closeModal('modalTemuduga')" class="px-4 py-2.5 text-xs font-bold text-slate-600 hover:bg-slate-100 rounded-xl transition">
                        Tutup
                    </button>
                    <button type="button" onclick="alert('Slot Temu Duga Kariah berjaya ditempah pada 15 Ogos 2025 (10:00 Pagi). SMS notifikasi rasmi telah dihantar.'); closeModal('modalTemuduga');" class="px-5 py-2.5 bg-blue-600 hover:bg-blue-700 text-white text-xs font-bold rounded-xl shadow-xs transition">
                        Sahkan Slot Temu Duga
                    </button>
                </div>
            </div>
        </div>
    </div>


    <!-- Modal 3: Bantuan Kaunter -->
    <div id="modalBantuan" class="fixed inset-0 bg-slate-900/60 z-50 hidden backdrop-blur-xs flex items-center justify-center p-4">
        <div class="bg-white rounded-3xl max-w-md w-full p-6 shadow-2xl border border-slate-200 space-y-4">
            <div class="flex items-center justify-between pb-3 border-b border-slate-100">
                <div class="flex items-center gap-2.5">
                    <div class="w-8 h-8 rounded-xl bg-blue-50 text-blue-600 flex items-center justify-center font-bold text-sm">
                        <i class="fa-solid fa-headset"></i>
                    </div>
                    <div>
                        <h4 class="text-sm font-extrabold text-slate-900">Bantuan Kaunter MyNikah</h4>
                        <span class="text-[10px] text-slate-400">JAWI Cawangan Segambut / Putrajaya</span>
                    </div>
                </div>
                <button type="button" onclick="closeModal('modalBantuan')" class="text-slate-400 hover:text-slate-600 p-1">
                    <i class="fa-solid fa-xmark text-lg"></i>
                </button>
            </div>
            <div class="space-y-3 text-xs text-slate-600">
                <div class="p-3 bg-slate-50 rounded-2xl border border-slate-200">
                    <strong class="text-slate-900 block mb-1">Talian Bebas Tol Pusat:</strong>
                    <span class="text-blue-600 font-extrabold text-base">1-800-88-NIKAH (64524)</span>
                </div>
                <div class="p-3 bg-slate-50 rounded-2xl border border-slate-200">
                    <strong class="text-slate-900 block mb-1">Waktu Operasi Kaunter:</strong>
                    <span>Isnin – Jumaat (8:00 Pagi – 5:00 Petang)</span>
                </div>
            </div>
            <div class="text-right pt-2">
                <button type="button" onclick="closeModal('modalBantuan')" class="px-5 py-2.5 bg-slate-900 text-white text-xs font-bold rounded-xl">
                    Tutup
                </button>
            </div>
        </div>
    </div>


    <!-- JAVASCRIPTS -->
    <script>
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

        function openModal(id) {
            const el = document.getElementById(id);
            if (el) el.classList.remove('hidden');
        }

        function closeModal(id) {
            const el = document.getElementById(id);
            if (el) el.classList.add('hidden');
        }

        function muatTurunBorang2A() {
            alert('Memuat turun Borang 2A (Permohonan Kebenaran Berkahwin Lelaki) format PDF rasmi dengan nombor rujukan MNK-2025-04821...');
        }

        function handleFileSelected(input) {
            if (input.files && input.files[0]) {
                alert('Fail dipilih: ' + input.files[0].name + ' (' + (input.files[0].size / 1024).toFixed(1) + ' KB)');
            }
        }

        function simulasiMuatNaik() {
            alert('Surat Pengesahan Majikan berjaya dimuat naik dan dihantar untuk semakan pegawai kariah!');
            closeModal('modalUploadSurat');
        }
    </script>
    <?php include __DIR__ . '/includes/ai_widget.php'; ?>
</body>
</html>

