<?php
if (session_status() === PHP_SESSION_NONE) {
    @session_start();
}

require_once __DIR__ . '/config/db.php';

// Handle POST request to save appointment & witnesses
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'save_appointment') {
    header('Content-Type: application/json; charset=utf-8');
    
    $refNo = trim($_POST['ref_no'] ?? ($_SESSION['reference_no'] ?? 'MNK-2025-04821'));
    $bookingRef = trim($_POST['booking_ref'] ?? '');
    if (empty($bookingRef)) {
        $bookingRef = 'TMD-2025-JAIM-' . rand(1000, 9999);
    }
    $date = trim($_POST['appointment_date'] ?? '2025-08-15');
    $timeSlot = trim($_POST['time_slot'] ?? '10:00 Pagi - 10:45 Pagi (Sesi Pagi 2)');
    $venue = trim($_POST['venue'] ?? 'Balai Islam Masjid Padang Sebang');
    $notes = trim($_POST['notes'] ?? '');

    $w1 = [
        'name' => trim($_POST['w1_name'] ?? ''),
        'ic' => trim($_POST['w1_ic'] ?? ''),
        'rel' => trim($_POST['w1_rel'] ?? ''),
        'phone' => trim($_POST['w1_phone'] ?? ''),
        'addr' => trim($_POST['w1_addr'] ?? '')
    ];

    $w2 = [
        'name' => trim($_POST['w2_name'] ?? ''),
        'ic' => trim($_POST['w2_ic'] ?? ''),
        'rel' => trim($_POST['w2_rel'] ?? ''),
        'phone' => trim($_POST['w2_phone'] ?? ''),
        'addr' => trim($_POST['w2_addr'] ?? '')
    ];

    $saved = dbSaveAppointment($refNo, $bookingRef, $date, $timeSlot, $venue, $notes, $w1, $w2);

    // Update Session
    $_SESSION['booking_ref'] = $bookingRef;
    $_SESSION['appointment_date'] = $date;
    $_SESSION['time_slot'] = $timeSlot;
    $_SESSION['appointment_venue'] = $venue;
    $_SESSION['appointment_status'] = 'DISAHKAN';

    echo json_encode([
        'success' => true,
        'booking_ref' => $bookingRef,
        'db_saved' => $saved,
        'message' => 'Slot temu duga dan butiran saksi berjaya disimpan dalam pangkalan data MyNikah!'
    ]);
    exit;
}

// User session data (synced only from account/DB, blank when unfilled)
$user_id = $_SESSION['user_id'] ?? null;
$reference_no = $_SESSION['reference_no'] ?? ($_SESSION['registered_ref'] ?? '');

// Load from DB if connected
$dbApp = (!empty($reference_no) || !empty($user_id)) ? dbGetApplication($reference_no, $user_id) : null;
if ($dbApp) {
    $reference_no = $dbApp['reference_no'] ?? $reference_no;
    $user_name = $dbApp['groom_name'] ?: ($dbApp['user_name'] ?: ($_SESSION['user_name'] ?? ''));
    $user_ic = $dbApp['groom_ic'] ?: ($dbApp['user_ic'] ?: ($_SESSION['user_ic'] ?? ''));
    $bride_name = $dbApp['bride_name'] ?: ($_SESSION['bride_name'] ?? '');
    $bride_ic = $dbApp['bride_ic'] ?: ($_SESSION['bride_ic'] ?? '');
    $wali_name = $dbApp['wali_name'] ?: ($_SESSION['wali_name'] ?? '');
    $wali_ic = $dbApp['wali_ic'] ?: ($_SESSION['wali_ic'] ?? '');
    $kariah_zone = $dbApp['kariah_zone'] ?: ($_SESSION['kariah_zone'] ?? '');
    $jurisdiction = $dbApp['state_jurisdiction'] ?: ($_SESSION['jurisdiction'] ?? ($_SESSION['groom_state'] ?? ''));
    $booking_ref = $dbApp['booking_ref'] ?: ($_SESSION['booking_ref'] ?? '');
    $saved_date = $dbApp['appointment_date'] ?? '';
    $saved_slot = $dbApp['interview_time'] ?? '';
    $saved_venue = $dbApp['interview_venue'] ?? '';

    // Load witnesses from DB
    $dbWitnesses = dbGetWitnesses($dbApp['id']);
    $w1_data = $dbWitnesses[0] ?? [];
    $w2_data = $dbWitnesses[1] ?? [];
} else {
    $user_name = $_SESSION['user_name'] ?? '';
    $user_ic = $_SESSION['user_ic'] ?? '';
    $bride_name = $_SESSION['bride_name'] ?? '';
    $bride_ic = $_SESSION['bride_ic'] ?? '';
    $wali_name = $_SESSION['wali_name'] ?? '';
    $wali_ic = $_SESSION['wali_ic'] ?? '';
    $kariah_zone = $_SESSION['kariah_zone'] ?? '';
    $jurisdiction = $_SESSION['jurisdiction'] ?? '';
    $booking_ref = $_SESSION['booking_ref'] ?? '';
    $saved_date = '';
    $saved_slot = '';
    $saved_venue = '';
    $w1_data = [];
    $w2_data = [];
}
?>
<!DOCTYPE html>
<html lang="ms" class="scroll-smooth">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Jadualkan Temu Duga Kariah - MyNikah SPPIM Melaka</title>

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

        .bg-figma-pattern {
            background-color: #f8fafc;
            background-image: radial-gradient(#cbd5e1 1px, transparent 1px);
            background-size: 18px 18px;
        }

        .sppim-card {
            background: #ffffff;
            border-radius: 1.5rem;
            border: 1px solid rgba(226, 232, 240, 0.9);
            box-shadow: 0 1px 3px rgba(0, 0, 0, 0.03);
            transition: all 0.2s ease-in-out;
        }

        .sppim-card:hover {
            box-shadow: 0 4px 14px rgba(0, 0, 0, 0.05);
        }

        .sppim-header {
            background-color: #0b172a;
            color: #ffffff;
            padding: 1rem 1.25rem;
            font-weight: 700;
            font-size: 0.8125rem;
            letter-spacing: 0.025em;
        }

        .slot-pill.active {
            border-color: #2563eb;
            background-color: #eff6ff;
            box-shadow: 0 0 0 2px rgba(37, 99, 235, 0.2);
        }

        @media print {
            aside, header, footer, .no-print {
                display: none !important;
            }
            .print-only {
                display: block !important;
            }
            main {
                padding: 0 !important;
                margin: 0 !important;
            }
        }
    </style>
</head>
<body class="bg-figma-pattern min-h-screen text-slate-800 antialiased flex">

    <!-- ============================================================== -->
    <!-- LEFT SIDEBAR (Dark Navy GovTech Theme - Standardized v3.2)     -->
    <!-- ============================================================== -->
    <aside id="sidebarNav" class="w-64 bg-[#0a1628] text-slate-300 flex flex-col justify-between fixed inset-y-0 left-0 z-40 transform -translate-x-full md:translate-x-0 transition-transform duration-300 ease-in-out border-r border-slate-800 shadow-xl">
        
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

                <!-- 4. Temujanji & Akad (CURRENT ACTIVE PAGE) -->
                <a href="temujanjiAkad.php" class="flex items-center justify-between px-3.5 py-2.5 rounded-xl text-xs font-bold bg-blue-600/15 text-blue-400 border border-blue-500/20 shadow-xs transition">
                    <div class="flex items-center gap-3">
                        <i class="fa-regular fa-calendar-check text-sm w-4"></i>
                        <span>Temujanji & Akad</span>
                    </div>
                    <span class="w-2 h-2 rounded-full bg-blue-500 animate-pulse"></span>
                </a>

            </nav>
        </div>

        <!-- Sidebar Bottom User Profile & Logout -->
        <div class="p-4 border-t border-slate-800/80 space-y-3">
            <div class="flex items-center justify-between px-2 text-xs">
                <div class="flex items-center gap-2.5">
                    <div class="w-8 h-8 rounded-full bg-blue-600 text-white font-bold flex items-center justify-center text-xs">
                        <?= !empty($user_name) ? strtoupper(substr($user_name, 0, 2)) : '--' ?>
                    </div>
                    <div>
                        <strong class="text-xs font-bold text-white block leading-tight truncate max-w-[120px]"><?= !empty($user_name) ? htmlspecialchars($user_name) : '-' ?></strong>
                        <span class="text-[10px] text-slate-400 block font-mono"><?= !empty($user_ic) ? htmlspecialchars($user_ic) : '-' ?></span>
                    </div>
                </div>
                <a href="login.php" class="text-slate-400 hover:text-red-400 p-1.5 rounded-lg hover:bg-slate-800 transition" title="Log Keluar">
                    <i class="fa-solid fa-arrow-right-from-bracket text-sm"></i>
                </a>
            </div>

            <!-- Security Trust Footnote -->
            <div class="px-2 py-2 rounded-xl bg-slate-900/80 border border-slate-800 text-[10px] text-slate-400 flex items-center gap-2">
                <i class="fa-solid fa-shield-halved text-blue-400 text-xs"></i>
                <span>Enakmen Keluarga Islam Melaka</span>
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
        <!-- TOP HEADER BAR (GovTech Standard)                          -->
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
                    <span class="bg-blue-50 text-blue-700 font-bold px-2.5 py-0.5 rounded-full text-[11px] flex items-center gap-1.5 border border-blue-200/60">
                        <span class="w-1.5 h-1.5 rounded-full bg-blue-600"></span>
                        <?= !empty($jurisdiction) ? htmlspecialchars($jurisdiction) : '-' ?>
                    </span>
                    <span class="text-slate-300 hidden sm:inline">•</span>
                    <span class="text-slate-500 font-medium hidden sm:inline">Kariah <?= !empty($kariah_zone) ? 'Cawangan ' . htmlspecialchars($kariah_zone) : 'Belum Ditetapkan' ?></span>
                </div>
            </div>

            <!-- Right Side Actions & User Info -->
            <div class="flex items-center gap-3">
                
                <button type="button" onclick="isiContohTemuduga()" class="hidden sm:flex items-center gap-2 px-3 py-1.5 rounded-full border border-blue-200 bg-blue-50 hover:bg-blue-100 text-blue-700 text-xs font-bold transition shadow-2xs" title="Isi data contoh temu duga">
                    <i class="fa-solid fa-wand-magic-sparkles text-xs"></i>
                    <span>Isi Contoh</span>
                </button>

                <button type="button" onclick="kosongkanTemuduga()" class="hidden sm:flex items-center gap-2 px-3 py-1.5 rounded-full border border-slate-200 bg-white hover:bg-slate-50 text-slate-700 text-xs font-bold transition shadow-2xs" title="Kosongkan borang temu duga">
                    <i class="fa-solid fa-rotate-left text-xs text-slate-500"></i>
                    <span>Kosongkan</span>
                </button>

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
                        <span class="text-[10px] text-slate-500 font-bold block leading-tight"><?= !empty($user_name) ? 'Pemohon Sah' : 'Belum Log Masuk' ?></span>
                    </div>
                </div>

            </div>

        </header>

        <!-- ========================================================== -->
        <!-- SUB-HEADER TITLE BAR                                       -->
        <!-- ========================================================== -->
        <section class="bg-white border-b border-slate-200/80 px-4 sm:px-6 lg:px-8 py-5">
            <div class="max-w-7xl mx-auto flex flex-col md:flex-row md:items-center justify-between gap-4">
                
                <div class="flex items-start gap-3.5">
                    <div class="w-12 h-12 rounded-2xl bg-[#0f172a] text-white flex items-center justify-center shrink-0 shadow-sm">
                        <i class="fa-regular fa-calendar-check text-xl text-blue-400"></i>
                    </div>
                    <div>
                        <div class="flex items-center gap-2 flex-wrap text-xs mb-1">
                            <span class="font-extrabold text-slate-900 tracking-wider">NO. RUJUKAN: <?= !empty($reference_no) ? htmlspecialchars($reference_no) : '-' ?></span>
                            <span class="text-slate-300">•</span>
                            <span class="bg-amber-50 text-amber-800 border border-amber-300 font-extrabold px-2.5 py-0.5 rounded-full text-[10px] flex items-center gap-1.5 shadow-2xs">
                                <i class="fa-solid fa-clock-rotate-left text-amber-600"></i>
                                Fasa 3: Pengesahan Kaunter & Temu Duga
                            </span>
                            <span class="bg-blue-50 text-blue-700 border border-blue-200/60 font-bold px-2 py-0.5 rounded text-[10px] flex items-center gap-1">
                                <span class="w-1.5 h-1.5 rounded-full bg-blue-600"></span>
                                <?= !empty($jurisdiction) ? htmlspecialchars($jurisdiction) : '-' ?>
                            </span>
                        </div>
                        <h1 class="text-lg sm:text-xl font-extrabold text-slate-900 tracking-tight leading-tight">
                            Jadualkan Temu Duga Kariah & Majlis Akad
                        </h1>
                        <p class="text-xs text-slate-500 mt-0.5 flex items-center gap-1.5">
                            <i class="fa-solid fa-mosque text-slate-400 text-[10px]"></i>
                            <span>Penetapan slot temu duga bersama Jurunikah Kariah & perakuan saksi pernikahan di bawah Enakmen Undang-Undang Keluarga Islam (Melaka) 2002.</span>
                        </p>
                    </div>
                </div>

                <!-- Right Quick Links -->
                <div class="flex items-center gap-2 flex-wrap self-start md:self-auto">
                    <a href="applicantDashboard.php" class="bg-slate-100 hover:bg-slate-200 text-slate-700 font-bold text-xs px-4 py-2.5 rounded-xl transition flex items-center gap-1.5 shadow-2xs">
                        <i class="fa-solid fa-arrow-left text-slate-500"></i>
                        <span>Papan Pemuka</span>
                    </a>
                    <button type="button" onclick="cetakSlipTemuduga()" class="bg-white border border-slate-200 hover:bg-slate-50 text-slate-700 font-bold text-xs px-4 py-2.5 rounded-xl transition flex items-center gap-1.5 shadow-2xs">
                        <i class="fa-solid fa-print text-slate-500"></i>
                        <span>Cetak Slip</span>
                    </button>
                </div>

            </div>
        </section>


        <!-- ========================================================== -->
        <!-- MAIN DASHBOARD CONTENT AREA                                -->
        <!-- ========================================================== -->
        <main class="p-4 sm:p-6 lg:p-8 space-y-6 max-w-7xl mx-auto w-full">
            
            <!-- Toast Notification -->
            <div id="toastNotification" class="fixed top-20 right-6 z-50 hidden bg-slate-900 text-white text-xs font-bold px-4 py-3 rounded-2xl shadow-xl flex items-center gap-3 border border-slate-700 animate-bounce">
                <i class="fa-solid fa-circle-check text-emerald-400 text-base"></i>
                <span id="toastMessage">Tindakan berjaya disimpan!</span>
            </div>

            <!-- ------------------------------------------------------ -->
            <!-- 1. HERO SUMMARY CARD (Deep Navy)                       -->
            <!-- ------------------------------------------------------ -->
            <section class="bg-[#0b172a] rounded-3xl p-6 sm:p-8 text-white relative shadow-lg overflow-hidden border border-slate-800">
                <div class="absolute -right-20 -bottom-20 w-80 h-80 bg-blue-600/20 rounded-full blur-3xl pointer-events-none"></div>

                <div class="relative z-10 space-y-4">
                    <div class="flex items-center gap-2.5 flex-wrap">
                        <span class="bg-slate-900/80 border border-slate-700/80 text-amber-400 text-xs font-extrabold px-3 py-1 rounded-full flex items-center gap-2 shadow-xs">
                            <span class="w-2 h-2 rounded-full <?= !empty($reference_no) ? 'bg-amber-400 animate-pulse' : 'bg-slate-500' ?>"></span>
                            No. Rujukan Borang: <?= !empty($reference_no) ? htmlspecialchars($reference_no) : '-' ?>
                        </span>
                        <span class="bg-blue-500/20 border border-blue-400/30 text-blue-300 text-xs font-extrabold px-3 py-1 rounded-full flex items-center gap-1.5">
                            <i class="fa-regular fa-calendar-check text-blue-400"></i>
                            No. Siri Temuduga: <?= !empty($booking_ref) ? htmlspecialchars($booking_ref) : '-' ?>
                        </span>
                        <span class="bg-emerald-950/70 border border-emerald-800/60 text-emerald-400 text-xs font-semibold px-3 py-1 rounded-full flex items-center gap-1.5">
                            <i class="fa-solid fa-circle-check text-xs"></i>
                            <?= !empty($reference_no) ? 'Resit Fi Kew. 38 Telah Disahkan (RM 70.00)' : 'Status Bayaran: -' ?>
                        </span>
                    </div>

                    <div>
                        <h2 class="text-xl sm:text-2xl font-extrabold tracking-tight text-white leading-tight">
                            <?= !empty($user_name) ? htmlspecialchars($user_name) : '-' ?><?= !empty($bride_name) ? ' & ' . htmlspecialchars($bride_name) : '' ?>
                        </h2>
                        <p class="text-xs text-slate-300 font-medium mt-1.5 flex items-center gap-2 flex-wrap">
                            <span>MyKad Lelaki: <strong class="font-mono text-white font-bold"><?= !empty($user_ic) ? htmlspecialchars($user_ic) : '-' ?></strong></span>
                            <span class="text-slate-500">•</span>
                            <span>MyKad Perempuan: <strong class="font-mono text-white font-bold"><?= !empty($bride_ic) ? htmlspecialchars($bride_ic) : '-' ?></strong></span>
                            <span class="text-slate-500">•</span>
                            <span>Kariah: <span class="text-white"><?= !empty($kariah_zone) ? htmlspecialchars($kariah_zone) : '-' ?></span></span>
                        </p>
                    </div>

                    <div class="pt-2 border-t border-slate-800/80 flex flex-col sm:flex-row sm:items-center justify-between gap-3 text-xs">
                        <div class="flex items-center gap-2 text-slate-300">
                            <i class="fa-solid fa-user-tie text-blue-400 text-sm"></i>
                            <span>Jurunikah Kariah Ditugaskan: <strong class="text-white"><?= !empty($_SESSION['jurunikah_nama']) ? htmlspecialchars($_SESSION['jurunikah_nama']) : 'Belum Ditugaskan' ?></strong></span>
                        </div>
                        <span class="text-amber-300 font-bold bg-amber-500/10 border border-amber-500/30 px-3 py-1 rounded-full">
                            <?= !empty($reference_no) ? 'Status: Sedia Untuk Penetapan Tarikh Temu Duga' : 'Status: Belum Bermula' ?>
                        </span>
                    </div>
                </div>
            </section>


            <!-- ------------------------------------------------------ -->
            <!-- 2. MAIN 2-COLUMN BOOKING INTERFACE (8 Col Left, 4 Right)-->
            <!-- ------------------------------------------------------ -->
            <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
                
                <!-- ================================================== -->
                <!-- LEFT COLUMN: Booking Form & Checklist (8 Cols)     -->
                <!-- ================================================== -->
                <div class="lg:col-span-8 space-y-6">
                    
                    <!-- CARD 1: PEMILIHAN LOKASI, TARIKH & SLOT MASA TEMU DUGA -->
                    <div class="sppim-card overflow-hidden">
                        
                        <div class="sppim-header flex items-center justify-between">
                            <div class="flex items-center gap-2.5">
                                <i class="fa-regular fa-calendar-days text-blue-400 text-base"></i>
                                <span>1. PEMILIHAN PUSAT ZON, TARIKH & SLOT MASA TEMU DUGA</span>
                            </div>
                            <span class="bg-[#1b285d] text-blue-200 text-[10px] font-mono font-bold px-2.5 py-0.5 rounded border border-blue-400/20">
                                LANGKAH 1 DARI 3
                            </span>
                        </div>

                        <div class="p-5 sm:p-7 space-y-6">

                            <!-- 1.1 Pusat Zon / Lokasi Temu Duga -->
                            <div class="space-y-2">
                                <label class="text-xs font-extrabold text-slate-900 block flex items-center justify-between">
                                    <span>Pusat Zon / Lokasi Sesi Temu Duga:</span>
                                    <span class="text-[10px] text-blue-600 font-bold">Mengikut Kariah Berdaftar</span>
                                </label>
                                
                                <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                                    
                                    <!-- Option 1: Balai Islam Masjid Padang Sebang (Default/Recommended) -->
                                    <label class="relative flex flex-col p-3.5 rounded-2xl border-2 border-blue-600 bg-blue-50/40 cursor-pointer transition shadow-2xs hover:border-blue-700" id="optLokasi1">
                                        <input type="radio" name="lokasi_temuduga" value="Balai Islam Masjid Padang Sebang" checked onchange="updateLokasi(this.value, 'optLokasi1')" class="absolute top-3.5 right-3.5 text-blue-600 focus:ring-blue-500">
                                        <span class="w-8 h-8 rounded-xl bg-blue-600 text-white flex items-center justify-center text-xs font-bold mb-2">
                                            <i class="fa-solid fa-mosque"></i>
                                        </span>
                                        <strong class="text-xs font-extrabold text-slate-900 leading-tight">Balai Islam Masjid Padang Sebang</strong>
                                        <span class="text-[11px] text-blue-700 font-bold mt-1">Kariah Pengantin Perempuan</span>
                                        <span class="text-[10px] text-slate-500 mt-1 leading-snug">Alor Gajah, Melaka (Disyorkan)</span>
                                    </label>

                                    <!-- Option 2: PAID Alor Gajah -->
                                    <label class="relative flex flex-col p-3.5 rounded-2xl border border-slate-200 bg-white cursor-pointer transition shadow-2xs hover:border-slate-300" id="optLokasi2">
                                        <input type="radio" name="lokasi_temuduga" value="PAID Alor Gajah (Kaunter Perkahwinan)" onchange="updateLokasi(this.value, 'optLokasi2')" class="absolute top-3.5 right-3.5 text-blue-600 focus:ring-blue-500">
                                        <span class="w-8 h-8 rounded-xl bg-slate-100 text-slate-700 flex items-center justify-center text-xs font-bold mb-2">
                                            <i class="fa-solid fa-building-columns"></i>
                                        </span>
                                        <strong class="text-xs font-extrabold text-slate-900 leading-tight">PAID Alor Gajah</strong>
                                        <span class="text-[11px] text-slate-600 font-bold mt-1">Kaunter Bahagian Perkahwinan</span>
                                        <span class="text-[10px] text-slate-500 mt-1 leading-snug">Kompleks Islam Daerah, Aras 1</span>
                                    </label>

                                    <!-- Option 3: Masjid Bukit Baru -->
                                    <label class="relative flex flex-col p-3.5 rounded-2xl border border-slate-200 bg-white cursor-pointer transition shadow-2xs hover:border-slate-300" id="optLokasi3">
                                        <input type="radio" name="lokasi_temuduga" value="Masjid Bukit Baru, Melaka Tengah" onchange="updateLokasi(this.value, 'optLokasi3')" class="absolute top-3.5 right-3.5 text-blue-600 focus:ring-blue-500">
                                        <span class="w-8 h-8 rounded-xl bg-slate-100 text-slate-700 flex items-center justify-center text-xs font-bold mb-2">
                                            <i class="fa-solid fa-kaaba"></i>
                                        </span>
                                        <strong class="text-xs font-extrabold text-slate-900 leading-tight">Masjid Bukit Baru</strong>
                                        <span class="text-[11px] text-slate-600 font-bold mt-1">Kariah Pengantin Lelaki</span>
                                        <span class="text-[10px] text-slate-500 mt-1 leading-snug">Bukit Baru, Melaka Tengah</span>
                                    </label>

                                </div>
                            </div>

                            <!-- 1.2 Tarikh Temu Duga & Quick Date Buttons -->
                            <div class="space-y-3 pt-2 border-t border-slate-100">
                                <label class="text-xs font-extrabold text-slate-900 block flex items-center justify-between">
                                    <span>Pilih Tarikh Temu Duga:</span>
                                    <span class="text-[10px] text-slate-500 font-normal">Sila pilih hari bekerja atau sesi temu duga khas kariah</span>
                                </label>
                                
                                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 items-center">
                                    <div class="relative">
                                        <input type="date" id="inputTarikhTemuduga" value="<?= htmlspecialchars($saved_date) ?>" min="2025-04-01" max="2026-12-31" onchange="updateTarikhInput(this.value)" class="w-full bg-white border border-slate-300 rounded-xl px-4 py-2.5 text-xs font-bold text-slate-800 focus:outline-hidden focus:ring-2 focus:ring-blue-500 shadow-2xs cursor-pointer">
                                    </div>
                                    <div class="flex items-center gap-1.5 text-xs text-slate-700 bg-slate-50 border border-slate-200/80 px-3 py-2 rounded-xl">
                                        <i class="fa-solid fa-calendar-check text-xs text-slate-500"></i>
                                        <span id="lblTarikhStatus">Tarikh Terpilih: <strong><?= !empty($saved_date) ? htmlspecialchars($saved_date) : 'Belum Dipilih' ?></strong></span>
                                    </div>
                                </div>

                                <!-- Quick Dates recommendation -->
                                <div class="space-y-1.5 pt-1">
                                    <span class="text-[10px] font-extrabold text-slate-400 uppercase tracking-wider block">CADANGAN TARIKH TERPANTAS DIBUKA:</span>
                                    <div class="flex items-center gap-2 flex-wrap">
                                        <button type="button" onclick="setQuickDate('2025-08-15', '15 Ogos 2025 (Jumaat)')" class="px-3 py-1.5 rounded-lg border border-blue-200 bg-blue-50 text-blue-700 text-xs font-bold hover:bg-blue-100 transition shadow-2xs">
                                            Jumaat, 15 Ogos 2025 (Terpantas)
                                        </button>
                                        <button type="button" onclick="setQuickDate('2025-08-18', '18 Ogos 2025 (Isnin)')" class="px-3 py-1.5 rounded-lg border border-slate-200 bg-white text-slate-700 text-xs font-bold hover:bg-slate-50 transition shadow-2xs">
                                            Isnin, 18 Ogos 2025
                                        </button>
                                        <button type="button" onclick="setQuickDate('2025-08-20', '20 Ogos 2025 (Rabu)')" class="px-3 py-1.5 rounded-lg border border-slate-200 bg-white text-slate-700 text-xs font-bold hover:bg-slate-50 transition shadow-2xs">
                                            Rabu, 20 Ogos 2025
                                        </button>
                                        <button type="button" onclick="setQuickDate('2025-08-22', '22 Ogos 2025 (Jumaat)')" class="px-3 py-1.5 rounded-lg border border-slate-200 bg-white text-slate-700 text-xs font-bold hover:bg-slate-50 transition shadow-2xs">
                                            Jumaat, 22 Ogos 2025
                                        </button>
                                    </div>
                                </div>
                            </div>

                            <!-- 1.3 Pilih Slot Masa (Grid of interactive time radio cards) -->
                            <div class="space-y-3 pt-2 border-t border-slate-100">
                                <label class="text-xs font-extrabold text-slate-900 block flex items-center justify-between">
                                    <span>Pilih Slot Masa Temu Duga:</span>
                                    <span class="text-[10px] text-slate-500 font-normal">Kapasiti: Maksimum 4 pemohon bagi setiap sesi 45 minit</span>
                                </label>

                                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-3" id="containerSlotMasa">
                                    
                                    <!-- Slot 1 -->
                                    <label class="slot-pill flex items-start justify-between p-3.5 rounded-2xl border border-slate-200 bg-white cursor-pointer transition shadow-2xs hover:border-blue-400" onclick="selectSlotRadio(this, '09:00 Pagi - 09:45 Pagi (Sesi Pagi 1)')">
                                        <div class="space-y-1">
                                            <span class="text-[10px] font-extrabold uppercase tracking-wider text-slate-400 block">SESI PAGI 1</span>
                                            <strong class="text-xs font-extrabold text-slate-900 block">09:00 - 09:45 Pagi</strong>
                                            <span class="text-[10px] text-emerald-600 font-bold block">Tersedia (2 Slot Kosong)</span>
                                        </div>
                                        <input type="radio" name="slot_masa" value="09:00 Pagi - 09:45 Pagi (Sesi Pagi 1)" class="mt-1 text-blue-600 focus:ring-blue-500">
                                    </label>

                                    <!-- Slot 2 -->
                                    <label class="slot-pill flex items-start justify-between p-3.5 rounded-2xl border border-slate-200 bg-white cursor-pointer transition shadow-2xs hover:border-blue-400" onclick="selectSlotRadio(this, '10:00 Pagi - 10:45 Pagi (Sesi Pagi 2)')">
                                        <div class="space-y-1">
                                            <div class="flex items-center gap-1.5">
                                                <span class="text-[10px] font-extrabold uppercase tracking-wider text-slate-500 block">SESI PAGI 2</span>
                                                <span class="bg-blue-600 text-white text-[8px] font-extrabold px-1.5 py-0.2 rounded">PILIHAN</span>
                                            </div>
                                            <strong class="text-xs font-extrabold text-slate-900 block">10:00 - 10:45 Pagi</strong>
                                            <span class="text-[10px] text-blue-700 font-bold block">Tersedia (3 Slot Kosong)</span>
                                        </div>
                                        <input type="radio" name="slot_masa" value="10:00 Pagi - 10:45 Pagi (Sesi Pagi 2)" class="mt-1 text-blue-600 focus:ring-blue-500">
                                    </label>

                                    <!-- Slot 3 -->
                                    <label class="slot-pill flex items-start justify-between p-3.5 rounded-2xl border border-slate-200 bg-white cursor-pointer transition shadow-2xs hover:border-blue-400" onclick="selectSlotRadio(this, '11:15 Pagi - 12:00 Tengah Hari (Sesi Pagi 3)')">
                                        <div class="space-y-1">
                                            <span class="text-[10px] font-extrabold uppercase tracking-wider text-slate-400 block">SESI PAGI 3</span>
                                            <strong class="text-xs font-extrabold text-slate-900 block">11:15 - 12:00 Tgh Hari</strong>
                                            <span class="text-[10px] text-emerald-600 font-bold block">Tersedia (1 Slot Kosong)</span>
                                        </div>
                                        <input type="radio" name="slot_masa" value="11:15 Pagi - 12:00 Tengah Hari (Sesi Pagi 3)" class="mt-1 text-blue-600 focus:ring-blue-500">
                                    </label>

                                    <!-- Slot 4 -->
                                    <label class="slot-pill flex items-start justify-between p-3.5 rounded-2xl border border-slate-200 bg-white cursor-pointer transition shadow-2xs hover:border-blue-400" onclick="selectSlotRadio(this, '02:30 Petang - 03:15 Petang (Sesi Petang 1)')">
                                        <div class="space-y-1">
                                            <span class="text-[10px] font-extrabold uppercase tracking-wider text-slate-400 block">SESI PETANG 1</span>
                                            <strong class="text-xs font-extrabold text-slate-900 block">02:30 - 03:15 Petang</strong>
                                            <span class="text-[10px] text-emerald-600 font-bold block">Tersedia (4 Slot Kosong)</span>
                                        </div>
                                        <input type="radio" name="slot_masa" value="02:30 Petang - 03:15 Petang (Sesi Petang 1)" class="mt-1 text-blue-600 focus:ring-blue-500">
                                    </label>

                                    <!-- Slot 5 -->
                                    <label class="slot-pill flex items-start justify-between p-3.5 rounded-2xl border border-slate-200 bg-white cursor-pointer transition shadow-2xs hover:border-blue-400" onclick="selectSlotRadio(this, '03:30 Petang - 04:15 Petang (Sesi Petang 2)')">
                                        <div class="space-y-1">
                                            <span class="text-[10px] font-extrabold uppercase tracking-wider text-slate-400 block">SESI PETANG 2</span>
                                            <strong class="text-xs font-extrabold text-slate-900 block">03:30 - 04:15 Petang</strong>
                                            <span class="text-[10px] text-emerald-600 font-bold block">Tersedia (3 Slot Kosong)</span>
                                        </div>
                                        <input type="radio" name="slot_masa" value="03:30 Petang - 04:15 Petang (Sesi Petang 2)" class="mt-1 text-blue-600 focus:ring-blue-500">
                                    </label>

                                </div>
                            </div>

                            <!-- 1.4 Kehadiran Bersama (Senarai Semak Kehadiran Wajib) -->
                            <div class="space-y-3 pt-2 border-t border-slate-100">
                                <label class="text-xs font-extrabold text-slate-900 block flex items-center justify-between">
                                    <span>Kehadiran Bersama (Senarai Semak Wajib Semasa Sesi):</span>
                                    <span class="text-[10px] text-emerald-700 font-bold">Diselaraskan dengan Jurunikah</span>
                                </label>

                                <div class="bg-slate-50/80 border border-slate-200/80 rounded-2xl p-4 space-y-2.5">
                                    <label class="flex items-start gap-3 cursor-pointer">
                                        <input type="checkbox" id="chkHadirPemohon" onchange="updateKehadiranSummary()" class="mt-0.5 w-4 h-4 rounded text-blue-600 border-slate-300 focus:ring-blue-500">
                                        <div>
                                            <strong class="text-xs font-extrabold text-slate-900 block">Pemohon (Bakal Pengantin Lelaki)</strong>
                                            <span class="text-[11px] text-slate-500 leading-tight block">
                                                <?= !empty($user_name) ? htmlspecialchars($user_name) : '-' ?> (No. MyKad: <span class="font-mono"><?= !empty($user_ic) ? htmlspecialchars($user_ic) : '-' ?></span>)
                                            </span>
                                        </div>
                                    </label>

                                    <label class="flex items-start gap-3 cursor-pointer">
                                        <input type="checkbox" id="chkHadirPasangan" onchange="updateKehadiranSummary()" class="mt-0.5 w-4 h-4 rounded text-blue-600 border-slate-300 focus:ring-blue-500">
                                        <div>
                                            <strong class="text-xs font-extrabold text-slate-900 block">Bakal Isteri (Pengantin Perempuan)</strong>
                                            <span class="text-[11px] text-slate-500 leading-tight block">
                                                <?= !empty($bride_name) ? htmlspecialchars($bride_name) : '-' ?> (No. MyKad: <span class="font-mono"><?= !empty($bride_ic) ? htmlspecialchars($bride_ic) : '-' ?></span>)
                                            </span>
                                        </div>
                                    </label>

                                    <label class="flex items-start gap-3 cursor-pointer">
                                        <input type="checkbox" id="chkHadirWali" onchange="updateKehadiranSummary()" class="mt-0.5 w-4 h-4 rounded text-blue-600 border-slate-300 focus:ring-blue-500">
                                        <div>
                                            <strong class="text-xs font-extrabold text-slate-900 block">Wali Mujbir (Bapa Kandung)</strong>
                                            <span class="text-[11px] text-slate-500 leading-tight block">
                                                <?= !empty($wali_name) ? htmlspecialchars($wali_name) : '-' ?> (No. MyKad: <span class="font-mono"><?= !empty($wali_ic) ? htmlspecialchars($wali_ic) : '-' ?></span>) — <em>Wajib bagi pengesahan persetujuan wali dan Borang 2C jika wakalah</em>
                                            </span>
                                        </div>
                                    </label>

                                    <label class="flex items-start gap-3 cursor-pointer">
                                        <input type="checkbox" id="chkHadirSaksi" onchange="updateKehadiranSummary()" class="mt-0.5 w-4 h-4 rounded text-blue-600 border-slate-300 focus:ring-blue-500">
                                        <div>
                                            <strong class="text-xs font-extrabold text-slate-900 block">2 Orang Saksi Sah Perkahwinan</strong>
                                            <span class="text-[11px] text-slate-500 leading-tight block">
                                                Kedua-dua saksi wajib hadir bersama MyKad ASAL untuk pengesahan identiti dan perakuan di hadapan jurunikah.
                                            </span>
                                        </div>
                                    </label>
                                </div>
                            </div>

                            <!-- 1.5 Catatan Khas Pemohon -->
                            <div class="space-y-1.5 pt-2 border-t border-slate-100">
                                <label for="txtCatatanTemuduga" class="text-xs font-extrabold text-slate-900 block">
                                    Catatan Khas / Permintaan Tambahan Kepada Jurunikah (Pilihan):
                                </label>
                                <textarea id="txtCatatanTemuduga" rows="2" placeholder="Contoh: Bapa (wali) memerlukan sesi awal kerana urusan rawatan dialisis pada sebelah petang." class="w-full bg-white border border-slate-300 rounded-xl px-3.5 py-2.5 text-xs text-slate-800 focus:outline-hidden focus:ring-2 focus:ring-blue-500 shadow-2xs"></textarea>
                            </div>

                        </div>
                    </div>


                    <!-- CARD 2: MAKLUMAT & PENGESAHAN 2 ORANG SAKSI NIKAH SAH -->
                    <div class="sppim-card overflow-hidden">
                        
                        <div class="sppim-header flex items-center justify-between">
                            <div class="flex items-center gap-2.5">
                                <i class="fa-solid fa-users text-blue-400 text-base"></i>
                                <span>2. MAKLUMAT & BUTIRAN 2 ORANG SAKSI PERKAHWINAN SAH</span>
                            </div>
                            <span class="bg-[#1b285d] text-blue-200 text-[10px] font-mono font-bold px-2.5 py-0.5 rounded border border-blue-400/20">
                                SYARAT SYARAK
                            </span>
                        </div>

                        <div class="p-5 sm:p-7 space-y-5">
                            
                            <!-- Syarak Criteria Alert -->
                            <div class="bg-blue-50/70 border border-blue-200/80 rounded-2xl p-4 text-xs space-y-1.5">
                                <div class="flex items-center gap-2 text-blue-900 font-extrabold">
                                    <i class="fa-solid fa-scale-balanced text-blue-700"></i>
                                    <span>SYARAT SAH SAKSI PERKAHWINAN MENGIKUT HUKUM SYARAK:</span>
                                </div>
                                <p class="text-blue-950/90 leading-relaxed font-normal">
                                    Saksi mestilah <strong>Lelaki, Beragama Islam, Baligh, Berakal, Merdeka, Adil</strong>, bukan orang yang menjadi wali bagi akad nikah tersebut, dan mempunyai dokumen pengenalan diri MyKad yang sah untuk disemak oleh Jurunikah Kariah.
                                </p>
                            </div>

                            <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
                                
                                <!-- SAKSI 1 -->
                                <div class="p-4 rounded-2xl border border-slate-200 bg-slate-50/50 space-y-3">
                                    <div class="flex items-center justify-between pb-2 border-b border-slate-200">
                                        <div class="flex items-center gap-2">
                                            <span class="w-6 h-6 rounded-lg bg-blue-600 text-white font-extrabold text-xs flex items-center justify-center">1</span>
                                            <strong class="text-xs font-extrabold text-slate-900">Saksi Pertama (Pihak Lelaki)</strong>
                                        </div>
                                        <span class="text-[10px] font-bold text-slate-600 bg-slate-100 px-2 py-0.5 rounded border border-slate-200">Perlu Diisi</span>
                                    </div>

                                    <div>
                                        <label class="text-[11px] font-bold text-slate-600 block mb-1">Nama Penuh Seperti Dalam MyKad:</label>
                                        <input type="text" id="saksi1_name" value="<?= htmlspecialchars($w1_data['full_name'] ?? '') ?>" placeholder="Contoh: AHMAD SHUKRI BIN MOHD NIZAM" class="w-full bg-white border border-slate-300 rounded-xl px-3 py-2 text-xs font-bold text-slate-800">
                                    </div>

                                    <div class="grid grid-cols-2 gap-2">
                                        <div>
                                            <label class="text-[11px] font-bold text-slate-600 block mb-1">No. MyKad:</label>
                                            <input type="text" id="saksi1_ic" value="<?= htmlspecialchars($w1_data['ic_no'] ?? '') ?>" placeholder="980412-04-5129" class="w-full bg-white border border-slate-300 rounded-xl px-3 py-2 text-xs font-mono font-bold text-slate-800">
                                        </div>
                                        <div>
                                            <label class="text-[11px] font-bold text-slate-600 block mb-1">Hubungan:</label>
                                            <input type="text" id="saksi1_rel" value="<?= htmlspecialchars($w1_data['relationship'] ?? '') ?>" placeholder="Abang Kandung" class="w-full bg-white border border-slate-300 rounded-xl px-3 py-2 text-xs font-bold text-slate-800">
                                        </div>
                                    </div>

                                    <div>
                                        <label class="text-[11px] font-bold text-slate-600 block mb-1">No. Telefon Bimbit:</label>
                                        <input type="text" id="saksi1_phone" value="<?= htmlspecialchars($w1_data['phone'] ?? '') ?>" placeholder="013-XXXXXXX" class="w-full bg-white border border-slate-300 rounded-xl px-3 py-2 text-xs font-bold text-slate-800">
                                    </div>

                                    <div>
                                        <label class="text-[11px] font-bold text-slate-600 block mb-1">Alamat Kediaman:</label>
                                        <input type="text" id="saksi1_addr" value="<?= htmlspecialchars($w1_data['address'] ?? '') ?>" placeholder="Alamat penuh saksi mengikut MyKad" class="w-full bg-white border border-slate-300 rounded-xl px-3 py-2 text-xs text-slate-800">
                                    </div>
                                </div>

                                <!-- SAKSI 2 -->
                                <div class="p-4 rounded-2xl border border-slate-200 bg-slate-50/50 space-y-3">
                                    <div class="flex items-center justify-between pb-2 border-b border-slate-200">
                                        <div class="flex items-center gap-2">
                                            <span class="w-6 h-6 rounded-lg bg-pink-600 text-white font-extrabold text-xs flex items-center justify-center">2</span>
                                            <strong class="text-xs font-extrabold text-slate-900">Saksi Kedua (Pihak Perempuan)</strong>
                                        </div>
                                        <span class="text-[10px] font-bold text-slate-600 bg-slate-100 px-2 py-0.5 rounded border border-slate-200">Perlu Diisi</span>
                                    </div>

                                    <div>
                                        <label class="text-[11px] font-bold text-slate-600 block mb-1">Nama Penuh Seperti Dalam MyKad:</label>
                                        <input type="text" id="saksi2_name" value="<?= htmlspecialchars($w2_data['full_name'] ?? '') ?>" placeholder="Contoh: MOHD RAZIF BIN HAMZAH" class="w-full bg-white border border-slate-300 rounded-xl px-3 py-2 text-xs font-bold text-slate-800">
                                    </div>

                                    <div class="grid grid-cols-2 gap-2">
                                        <div>
                                            <label class="text-[11px] font-bold text-slate-600 block mb-1">No. MyKad:</label>
                                            <input type="text" id="saksi2_ic" value="<?= htmlspecialchars($w2_data['ic_no'] ?? '') ?>" placeholder="950920-01-6385" class="w-full bg-white border border-slate-300 rounded-xl px-3 py-2 text-xs font-mono font-bold text-slate-800">
                                        </div>
                                        <div>
                                            <label class="text-[11px] font-bold text-slate-600 block mb-1">Hubungan:</label>
                                            <input type="text" id="saksi2_rel" value="<?= htmlspecialchars($w2_data['relationship'] ?? '') ?>" placeholder="Abang Kandung Isteri" class="w-full bg-white border border-slate-300 rounded-xl px-3 py-2 text-xs font-bold text-slate-800">
                                        </div>
                                    </div>

                                    <div>
                                        <label class="text-[11px] font-bold text-slate-600 block mb-1">No. Telefon Bimbit:</label>
                                        <input type="text" id="saksi2_phone" value="<?= htmlspecialchars($w2_data['phone'] ?? '') ?>" placeholder="019-XXXXXXX" class="w-full bg-white border border-slate-300 rounded-xl px-3 py-2 text-xs font-bold text-slate-800">
                                    </div>

                                    <div>
                                        <label class="text-[11px] font-bold text-slate-600 block mb-1">Alamat Kediaman:</label>
                                        <input type="text" id="saksi2_addr" value="<?= htmlspecialchars($w2_data['address'] ?? '') ?>" placeholder="Alamat penuh saksi mengikut MyKad" class="w-full bg-white border border-slate-300 rounded-xl px-3 py-2 text-xs text-slate-800">
                                    </div>
                                </div>

                            </div>

                        </div>
                    </div>


                    <!-- CARD 3: BUTIRAN CADANGAN MAJLIS AKAD NIKAH -->
                    <div class="sppim-card overflow-hidden">
                        
                        <div class="sppim-header flex items-center justify-between">
                            <div class="flex items-center gap-2.5">
                                <i class="fa-regular fa-heart text-blue-400 text-base"></i>
                                <span>3. RINGKASAN PENETAPAN MAJLIS AKAD NIKAH</span>
                            </div>
                            <span class="bg-[#1b285d] text-blue-200 text-[10px] font-mono font-bold px-2.5 py-0.5 rounded border border-blue-400/20">
                                LANGKAH 4 BORANG 2A
                            </span>
                        </div>

                        <div class="p-5 sm:p-7 space-y-4">
                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                                
                                <div class="p-4 rounded-2xl bg-slate-50 border border-slate-200 flex items-start gap-3.5">
                                    <div class="w-10 h-10 rounded-xl bg-blue-600 text-white flex items-center justify-center shrink-0 shadow-xs">
                                        <i class="fa-regular fa-calendar-days text-base"></i>
                                    </div>
                                    <div>
                                        <span class="text-[10px] text-slate-400 font-extrabold uppercase tracking-wider block">Cadangan Tarikh & Masa Akad:</span>
                                        <strong class="text-sm font-extrabold text-slate-900 block mt-0.5"><?= !empty($_SESSION['cadangan_tarikh']) ? htmlspecialchars($_SESSION['cadangan_tarikh']) : '-' ?></strong>
                                        <span class="text-xs text-slate-500 font-medium"><?= !empty($_SESSION['cadangan_masa']) ? htmlspecialchars($_SESSION['cadangan_masa']) : 'Belum Ditetapkan' ?></span>
                                    </div>
                                </div>

                                <div class="p-4 rounded-2xl bg-slate-50 border border-slate-200 flex items-start gap-3.5">
                                    <div class="w-10 h-10 rounded-xl bg-slate-900 text-white flex items-center justify-center shrink-0 shadow-xs">
                                        <i class="fa-solid fa-house-chimney text-base text-blue-400"></i>
                                    </div>
                                    <div>
                                        <span class="text-[10px] text-slate-400 font-extrabold uppercase tracking-wider block">Lokasi Akad Nikah:</span>
                                        <strong class="text-sm font-extrabold text-slate-900 block mt-0.5"><?= !empty($_SESSION['cadangan_lokasi']) ? htmlspecialchars($_SESSION['cadangan_lokasi']) : '-' ?></strong>
                                        <span class="text-xs text-slate-500 font-medium leading-tight block"><?= !empty($_SESSION['cadangan_alamat']) ? htmlspecialchars($_SESSION['cadangan_alamat']) : 'Belum Ditetapkan' ?></span>
                                    </div>
                                </div>

                                <div class="p-4 rounded-2xl bg-slate-50 border border-slate-200 flex items-start gap-3.5">
                                    <div class="w-10 h-10 rounded-xl bg-amber-500 text-white flex items-center justify-center shrink-0 shadow-xs">
                                        <i class="fa-solid fa-coins text-base"></i>
                                    </div>
                                    <div>
                                        <span class="text-[10px] text-slate-400 font-extrabold uppercase tracking-wider block">Mahar / Mas Kahwin:</span>
                                        <strong class="text-sm font-extrabold text-slate-900 block mt-0.5"><?= !empty($_SESSION['mahar']) ? htmlspecialchars($_SESSION['mahar']) : '-' ?></strong>
                                        <span class="text-xs text-emerald-700 font-bold"><?= !empty($_SESSION['mahar']) ? 'Bayaran Tunai Semasa Akad' : 'Belum Ditetapkan' ?></span>
                                    </div>
                                </div>

                                <div class="p-4 rounded-2xl bg-slate-50 border border-slate-200 flex items-start gap-3.5">
                                    <div class="w-10 h-10 rounded-xl bg-indigo-600 text-white flex items-center justify-center shrink-0 shadow-xs">
                                        <i class="fa-solid fa-user-tie text-base"></i>
                                    </div>
                                    <div>
                                        <span class="text-[10px] text-slate-400 font-extrabold uppercase tracking-wider block">Jurunikah Ditugaskan:</span>
                                        <strong class="text-sm font-extrabold text-slate-900 block mt-0.5"><?= !empty($_SESSION['jurunikah_nama']) ? htmlspecialchars($_SESSION['jurunikah_nama']) : '-' ?></strong>
                                        <span class="text-xs text-slate-500 font-medium"><?= !empty($_SESSION['jurunikah_tauliah']) ? 'Tauliah: ' . htmlspecialchars($_SESSION['jurunikah_tauliah']) : 'Belum Ditugaskan' ?></span>
                                    </div>
                                </div>

                            </div>
                        </div>

                    </div>

                </div>


                <!-- ================================================== -->
                <!-- RIGHT COLUMN: Summary & Live Booking Card (4 Cols) -->
                <!-- ================================================== -->
                <div class="lg:col-span-4 space-y-6">
                    
                    <!-- CARD A: SLIP RINGKASAN TEMPAHAN TEMU DUGA -->
                    <div class="sppim-card overflow-hidden sticky top-20 shadow-md">
                        
                        <div class="sppim-header flex items-center justify-between">
                            <div class="flex items-center gap-2">
                                <i class="fa-solid fa-ticket text-blue-400"></i>
                                <span>SLIP TEMPAHAN TEMU DUGA</span>
                            </div>
                            <span class="text-[10px] bg-blue-900/60 text-blue-200 px-2 py-0.5 rounded font-mono font-bold">
                                KARIAH JAIM
                            </span>
                        </div>

                        <div class="p-5 space-y-5">
                            
                            <!-- Status Pill -->
                            <div class="flex items-center justify-between pb-3 border-b border-slate-100">
                                <span class="text-xs font-bold text-slate-500">Status Slot:</span>
                                <span id="badgeSlotStatus" class="bg-slate-100 text-slate-700 border border-slate-300 font-extrabold text-[11px] px-3 py-1 rounded-full flex items-center gap-1.5 shadow-2xs">
                                    <span class="w-2 h-2 rounded-full bg-slate-400"></span>
                                    <span id="txtSlotStatus">Belum Ditempah</span>
                                </span>
                            </div>

                            <!-- Live Summary Details -->
                            <div class="space-y-3 text-xs bg-slate-50 p-4 rounded-2xl border border-slate-200/80">
                                <div>
                                    <span class="text-[10px] font-extrabold uppercase tracking-wider text-slate-400 block">No. Siri Temujanji:</span>
                                    <strong class="font-mono text-slate-900 text-xs font-bold"><?= !empty($booking_ref) ? htmlspecialchars($booking_ref) : '-' ?></strong>
                                </div>
                                <div>
                                    <span class="text-[10px] font-extrabold uppercase tracking-wider text-slate-400 block">Tarikh Temu Duga:</span>
                                    <strong class="text-slate-900 text-sm font-extrabold" id="sideSummaryTarikh">Belum Dipilih</strong>
                                </div>
                                <div>
                                    <span class="text-[10px] font-extrabold uppercase tracking-wider text-slate-400 block">Slot Masa Sesi:</span>
                                    <strong class="text-blue-700 text-xs font-extrabold" id="sideSummaryMasa">Belum Dipilih</strong>
                                </div>
                                <div>
                                    <span class="text-[10px] font-extrabold uppercase tracking-wider text-slate-400 block">Pusat Zon / Lokasi:</span>
                                    <strong class="text-slate-900 text-xs font-bold" id="sideSummaryLokasi">Belum Dipilih</strong>
                                </div>
                                <div>
                                    <span class="text-[10px] font-extrabold uppercase tracking-wider text-slate-400 block">Pegawai Penemuduga:</span>
                                    <strong class="text-slate-900 text-xs font-bold" id="sideSummaryPegawai"><?= !empty($_SESSION['jurunikah_nama']) ? htmlspecialchars($_SESSION['jurunikah_nama']) : 'Belum Ditugaskan' ?></strong>
                                </div>
                                <div>
                                    <span class="text-[10px] font-extrabold uppercase tracking-wider text-slate-400 block">Senarai Kehadiran Bersama:</span>
                                    <span class="text-slate-700 font-medium block" id="sideSummaryHadir">Belum Dipilih</span>
                                </div>
                            </div>

                            <!-- Actions -->
                            <div class="space-y-2.5 pt-1">
                                <button type="button" onclick="sahkanSlotTemuduga()" id="btnSahkanSlot" class="w-full bg-blue-600 hover:bg-blue-700 text-white font-extrabold text-xs py-3 px-4 rounded-xl shadow-md transition flex items-center justify-center gap-2 active:scale-95">
                                    <i class="fa-solid fa-calendar-check text-xs"></i>
                                    <span id="btnSahkanText">Sahkan & Tempah Slot Temu Duga</span>
                                </button>

                                <button type="button" onclick="simpanDrafTemuduga()" class="w-full bg-white border border-slate-300 hover:bg-slate-50 text-slate-700 font-bold text-xs py-2.5 px-4 rounded-xl transition flex items-center justify-center gap-2 shadow-2xs">
                                    <i class="fa-regular fa-floppy-disk text-slate-500"></i>
                                    <span>Simpan Draf Temujanji</span>
                                </button>
                                
                                <button type="button" onclick="cetakSlipTemuduga()" class="w-full bg-slate-100 hover:bg-slate-200 text-slate-700 font-bold text-xs py-2.5 px-4 rounded-xl transition flex items-center justify-center gap-2">
                                    <i class="fa-solid fa-print text-slate-500"></i>
                                    <span>Cetak Slip Pengesahan</span>
                                </button>
                            </div>

                        </div>
                    </div>


                    <!-- CARD B: SENARAI SEMAK DOKUMEN FIZIKAL WAJIB DIBAWA -->
                    <div class="sppim-card overflow-hidden">
                        
                        <div class="sppim-header flex items-center justify-between">
                            <div class="flex items-center gap-2">
                                <i class="fa-solid fa-folder-open text-blue-400"></i>
                                <span>DOKUMEN FIZIKAL WAJIB DIBAWA</span>
                            </div>
                            <span class="bg-[#1b285d] text-blue-200 text-[10px] font-mono font-bold px-2 py-0.5 rounded">
                                7 DOKUMEN
                            </span>
                        </div>

                        <div class="p-5 space-y-3 text-xs">
                            <p class="text-[11px] text-slate-500 leading-relaxed">
                                Sila pastikan dokumen asal dan salinan disahkan berikut dibawa bersama semasa sesi temu duga:
                            </p>

                            <ul class="space-y-2.5 divide-y divide-slate-100">
                                <li class="pt-2 flex items-start gap-2.5">
                                    <i class="fa-solid fa-circle-check text-emerald-600 mt-0.5"></i>
                                    <span class="text-slate-800">1. Borang Permohonan Kebenaran Berkahwin (Borang 2A Lelaki) yang dicetak & ditandatangani.</span>
                                </li>
                                <li class="pt-2 flex items-start gap-2.5">
                                    <i class="fa-solid fa-circle-check text-emerald-600 mt-0.5"></i>
                                    <span class="text-slate-800">2. MyKad ASAL Pemohon, Bakal Isteri, Wali Mujbir & 2 Orang Saksi.</span>
                                </li>
                                <li class="pt-2 flex items-start gap-2.5">
                                    <i class="fa-solid fa-circle-check text-emerald-600 mt-0.5"></i>
                                    <span class="text-slate-800">3. Salinan Resit Rasmi Perbendaharaan Kew. 38 (RM 70.00).</span>
                                </li>
                                <li class="pt-2 flex items-start gap-2.5">
                                    <i class="fa-solid fa-circle-check text-emerald-600 mt-0.5"></i>
                                    <span class="text-slate-800">4. Sijil Kursus Pra-Perkahwinan Islam (MBKPI) ASAL.</span>
                                </li>
                                <li class="pt-2 flex items-start gap-2.5">
                                    <i class="fa-solid fa-circle-check text-emerald-600 mt-0.5"></i>
                                    <span class="text-slate-800">5. Keputusan Ujian Saringan HIV KKM yang sah (dalam tempoh 6 bulan).</span>
                                </li>
                                <li class="pt-2 flex items-start gap-2.5">
                                    <i class="fa-solid fa-circle-check text-emerald-600 mt-0.5"></i>
                                    <span class="text-slate-800">6. Surat Perakuan Nikah Ibu Bapa Kandung Pemohon Perempuan ASAL / Salinan Sah.</span>
                                </li>
                                <li class="pt-2 flex items-start gap-2.5">
                                    <i class="fa-solid fa-circle-check text-emerald-600 mt-0.5"></i>
                                    <span class="text-slate-800">7. Borang Wakalah Wali (Borang 2C) jika wali mewakilkan akad.</span>
                                </li>
                            </ul>
                        </div>
                    </div>


                    <!-- CARD C: PERINGATAN TATATERTIB & ETIKA PAKAIAN -->
                    <div class="sppim-card overflow-hidden bg-slate-50/50">
                        <div class="p-5 space-y-3 text-xs">
                            <div class="flex items-center gap-2 text-slate-900 font-extrabold">
                                <i class="fa-solid fa-shirt text-blue-600 text-sm"></i>
                                <span>Etika Pakaian & Ketepatan Masa:</span>
                            </div>
                            <p class="text-slate-600 leading-relaxed font-normal">
                                Pemohon dan kehadiran bersama diwajibkan berpakaian menutup aurat, kemas dan sopan (Baju Melayu lengkap / Baju Kurung / Kemeja berlengan panjang).
                            </p>
                            <div class="p-3 bg-amber-50 border border-amber-200/80 rounded-xl text-[11px] text-amber-900 space-y-1">
                                <strong class="block font-bold">Peringatan Integriti:</strong>
                                <span>Pemberian sebarang wang saku atau imbuhan secara terus kepada pegawai atau jurunikah adalah dilarang di bawah Enakmen Tatatertib Perkhidmatan Awam Melaka.</span>
                            </div>
                        </div>
                    </div>

                </div>

            </div>

        </main>

    </div>


    <!-- ============================================================== -->
    <!-- MODAL 1: SLIP RASMI PENGESAHAN TEMU DUGA KARIAH               -->
    <!-- ============================================================== -->
    <div id="modalSlipPengesahan" class="fixed inset-0 bg-slate-900/70 z-50 hidden backdrop-blur-xs flex items-center justify-center p-4 overflow-y-auto">
        <div class="bg-white rounded-3xl max-w-2xl w-full p-6 sm:p-8 shadow-2xl border border-slate-200 my-8 relative space-y-5">
            
            <button type="button" onclick="closeModal('modalSlipPengesahan')" class="absolute top-4 right-4 text-slate-400 hover:text-slate-600 p-2 rounded-xl hover:bg-slate-100 transition">
                <i class="fa-solid fa-xmark text-lg"></i>
            </button>

            <!-- Slip Header -->
            <div class="border-b border-slate-200 pb-4 text-center space-y-1.5">
                <div class="flex items-center justify-center gap-2 mb-1">
                    <img src="images/MyNikahLogo2.png" alt="MyNikah Logo" class="h-10 w-auto object-contain">
                </div>
                <div class="text-[11px] font-extrabold uppercase tracking-wider text-slate-600">
                    JABATAN AGAMA ISLAM MELAKA (JAIM) • BAHAGIAN UNDANG-UNDANG KELUARGA
                </div>
                <h3 class="text-lg font-extrabold text-slate-900 tracking-tight">
                    SLIP PENGESAHAN TEMU DUGA KARIAH (BORANG 2A)
                </h3>
                <div class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-extrabold bg-emerald-50 text-emerald-700 border border-emerald-300">
                    <i class="fa-solid fa-circle-check text-xs"></i>
                    <span>STATUS: TEMPAHAN SLOT TEMU DUGA DISAHKAN</span>
                </div>
            </div>

            <!-- Booking Info Grid -->
            <div class="grid grid-cols-2 sm:grid-cols-3 gap-3 text-xs bg-slate-50 p-4 rounded-2xl border border-slate-200">
                <div>
                    <span class="text-[10px] font-extrabold text-slate-400 uppercase block">No. Siri Temujanji:</span>
                    <strong class="font-mono text-slate-900 text-xs"><?= htmlspecialchars($booking_ref) ?></strong>
                </div>
                <div>
                    <span class="text-[10px] font-extrabold text-slate-400 uppercase block">No. Rujukan Borang:</span>
                    <strong class="font-mono text-slate-900 text-xs"><?= htmlspecialchars($reference_no) ?></strong>
                </div>
                <div>
                    <span class="text-[10px] font-extrabold text-slate-400 uppercase block">Tarikh Sesi:</span>
                    <strong class="text-slate-900 text-xs" id="modalSlipTarikh">15 Ogos 2025 (Jumaat)</strong>
                </div>
                <div>
                    <span class="text-[10px] font-extrabold text-slate-400 uppercase block">Slot Masa:</span>
                    <strong class="text-blue-700 text-xs" id="modalSlipMasa">10:00 - 10:45 Pagi</strong>
                </div>
                <div>
                    <span class="text-[10px] font-extrabold text-slate-400 uppercase block">Pusat Zon / Lokasi:</span>
                    <strong class="text-slate-900 text-xs" id="modalSlipLokasi">Balai Islam Masjid Padang Sebang</strong>
                </div>
                <div>
                    <span class="text-[10px] font-extrabold text-slate-400 uppercase block">Jurunikah Kariah:</span>
                    <strong class="text-slate-900 text-xs">Ustaz Ahmad Fadhil</strong>
                </div>
            </div>

            <!-- Couple & Presence Details -->
            <div class="text-xs space-y-2 p-3 bg-white rounded-xl border border-slate-200">
                <div class="flex justify-between border-b border-slate-100 pb-2">
                    <span class="text-slate-500">Pemohon (Lelaki):</span>
                    <strong class="text-slate-900"><?= htmlspecialchars($user_name) ?> (<?= htmlspecialchars($user_ic) ?>)</strong>
                </div>
                <div class="flex justify-between border-b border-slate-100 pb-2">
                    <span class="text-slate-500">Bakal Isteri:</span>
                    <strong class="text-slate-900"><?= htmlspecialchars($bride_name) ?> (<?= htmlspecialchars($bride_ic) ?>)</strong>
                </div>
                <div class="flex justify-between border-b border-slate-100 pb-2">
                    <span class="text-slate-500">Wali Mujbir:</span>
                    <strong class="text-slate-900"><?= htmlspecialchars($wali_name) ?> (<?= htmlspecialchars($wali_ic) ?>)</strong>
                </div>
                <div class="flex justify-between">
                    <span class="text-slate-500">Saksi Hadir:</span>
                    <strong class="text-slate-900">2 Orang Saksi (Ahmad Shukri & Mohd Razif)</strong>
                </div>
            </div>

            <!-- Barcode Simulation -->
            <div class="text-center pt-1 border-t border-slate-100">
                <div class="font-mono text-2xl font-bold tracking-widest text-slate-700 py-1">
                    *TMD-2025-JAIM-7841*
                </div>
                <span class="text-[10px] text-slate-400 block">Sila bawa slip ini bersama semasa menghadiri sesi temu duga fizikal</span>
            </div>

            <!-- Modal Action Buttons -->
            <div class="flex items-center justify-end gap-2.5 pt-2 border-t border-slate-100 flex-wrap">
                <button type="button" onclick="window.print()" class="px-4 py-2.5 bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-bold rounded-xl transition flex items-center gap-1.5 shadow-2xs">
                    <i class="fa-solid fa-print text-xs"></i>
                    <span>Cetak Slip Rasmi</span>
                </button>
                <button type="button" onclick="alert('Slip Pengesahan Temu Duga TMD-2025-JAIM-7841 telah berjaya dimuat turun dalam format PDF!');" class="px-4 py-2.5 bg-white border border-slate-300 hover:bg-slate-50 text-slate-700 text-xs font-bold rounded-xl transition flex items-center gap-1.5 shadow-2xs">
                    <i class="fa-solid fa-download text-xs"></i>
                    <span>Muat Turun PDF</span>
                </button>
                <button type="button" onclick="window.location.href='applicantDashboard.php';" class="px-5 py-2.5 bg-blue-600 hover:bg-blue-700 text-white text-xs font-extrabold rounded-xl shadow-md transition flex items-center gap-2">
                    <i class="fa-solid fa-check text-xs"></i>
                    <span>Selesai & Ke Papan Pemuka</span>
                </button>
            </div>

        </div>
    </div>


    <!-- ============================================================== -->
    <!-- MODAL 2: BANTUAN KAUNTER                                      -->
    <!-- ============================================================== -->
    <div id="modalBantuan" class="fixed inset-0 bg-slate-900/60 z-50 hidden backdrop-blur-xs flex items-center justify-center p-4">
        <div class="bg-white rounded-3xl max-w-md w-full p-6 shadow-2xl border border-slate-200 space-y-4">
            <div class="flex items-center justify-between pb-3 border-b border-slate-100">
                <div class="flex items-center gap-2.5">
                    <div class="w-8 h-8 rounded-xl bg-blue-50 text-blue-600 flex items-center justify-center font-bold text-sm">
                        <i class="fa-solid fa-headset"></i>
                    </div>
                    <div>
                        <h4 class="text-sm font-extrabold text-slate-900">Bantuan Kaunter Perkahwinan</h4>
                        <span class="text-[10px] text-slate-400">JAIM Melaka Tengah & PAID Alor Gajah</span>
                    </div>
                </div>
                <button type="button" onclick="closeModal('modalBantuan')" class="text-slate-400 hover:text-slate-600 p-1">
                    <i class="fa-solid fa-xmark text-lg"></i>
                </button>
            </div>
            <div class="space-y-3 text-xs text-slate-600">
                <div class="p-3 bg-slate-50 rounded-2xl border border-slate-200">
                    <strong class="text-slate-900 block mb-1">Talian Meja Bantuan JAIM:</strong>
                    <span class="text-blue-600 font-extrabold text-base">06-333 3333 / 06-556 1234</span>
                </div>
                <div class="p-3 bg-slate-50 rounded-2xl border border-slate-200">
                    <strong class="text-slate-900 block mb-1">Waktu Temu Duga Kariah:</strong>
                    <span>Isnin – Jumaat: 9:00 Pagi – 4:30 Petang</span>
                </div>
            </div>
            <div class="text-right pt-2">
                <button type="button" onclick="closeModal('modalBantuan')" class="px-5 py-2.5 bg-slate-900 text-white text-xs font-bold rounded-xl">
                    Tutup
                </button>
            </div>
        </div>
    </div>


    <!-- ============================================================== -->
    <!-- JAVASCRIPTS CONTROLLER                                         -->
    <!-- ============================================================== -->
    <script>
        let currentLokasi = 'Belum Dipilih';
        let currentTarikh = 'Belum Dipilih';
        let currentTarikhRaw = '';
        let currentSlotMasa = 'Belum Dipilih';
        let isSlotConfirmed = false;

        // Toggle mobile sidebar
        function toggleSidebar() {
            const sidebar = document.getElementById('sidebarNav');
            const overlay = document.getElementById('sidebarOverlay');
            sidebar.classList.toggle('-translate-x-full');
            overlay.classList.toggle('hidden');
        }

        // Modals control
        function openModal(id) {
            const modal = document.getElementById(id);
            if (modal) modal.classList.remove('hidden');
        }

        function closeModal(id) {
            const modal = document.getElementById(id);
            if (modal) modal.classList.add('hidden');
        }

        // Isi Contoh Temu Duga (Demo / Pengujian)
        function isiContohTemuduga() {
            setQuickDate('2025-08-15', '15 Ogos 2025 (Jumaat)');
            
            // Choose radio Balai Islam
            const r1 = document.querySelector('input[name="lokasi_temuduga"][value="Balai Islam Masjid Padang Sebang"]');
            if (r1) {
                r1.checked = true;
                updateLokasi('Balai Islam Masjid Padang Sebang', 'optLokasi1');
            }

            // Choose slot 2
            const slot2Card = document.querySelectorAll('.slot-pill')[1];
            if (slot2Card) {
                selectSlotRadio(slot2Card, '10:00 Pagi - 10:45 Pagi (Sesi Pagi 2)');
            }

            // Check checkboxes
            ['chkHadirPemohon', 'chkHadirPasangan', 'chkHadirWali', 'chkHadirSaksi'].forEach(id => {
                const el = document.getElementById(id);
                if (el) el.checked = true;
            });
            updateKehadiranSummary();

            // Fill Saksi 1
            const s1n = document.getElementById('saksi1_name'); if (s1n) s1n.value = 'AHMAD SHUKRI BIN MOHD NIZAM';
            const s1i = document.getElementById('saksi1_ic'); if (s1i) s1i.value = '980412-04-5129';
            const s1r = document.getElementById('saksi1_rel'); if (s1r) s1r.value = 'Abang Kandung Lelaki';
            const s1p = document.getElementById('saksi1_phone'); if (s1p) s1p.value = '013-4458921';
            const s1a = document.getElementById('saksi1_addr'); if (s1a) s1a.value = 'No. 13, Jalan DR 8, Taman Delima Raya, Bukit Baru, Melaka';

            // Fill Saksi 2
            const s2n = document.getElementById('saksi2_name'); if (s2n) s2n.value = 'MOHD RAZIF BIN HAMZAH';
            const s2i = document.getElementById('saksi2_ic'); if (s2i) s2i.value = '950920-01-6385';
            const s2r = document.getElementById('saksi2_rel'); if (s2r) s2r.value = 'Abang Kandung Isteri';
            const s2p = document.getElementById('saksi2_phone'); if (s2p) s2p.value = '019-7782341';
            const s2a = document.getElementById('saksi2_addr'); if (s2a) s2a.value = 'PD 651, Lorong 7, Taman Sebang Mutiara, Alor Gajah, Melaka';

            showToast('Maklumat contoh temu duga & 2 orang saksi berjaya diisi.');
        }

        // Kosongkan Temu Duga
        function kosongkanTemuduga() {
            const input = document.getElementById('inputTarikhTemuduga');
            if (input) input.value = '';
            currentTarikh = 'Belum Dipilih';
            currentTarikhRaw = '';
            currentSlotMasa = 'Belum Dipilih';
            currentLokasi = 'Belum Dipilih';

            const lblStatus = document.getElementById('lblTarikhStatus');
            if (lblStatus) lblStatus.innerHTML = 'Tarikh Terpilih: <strong>Belum Dipilih</strong>';

            const sideTarikh = document.getElementById('sideSummaryTarikh');
            if (sideTarikh) sideTarikh.textContent = 'Belum Dipilih';

            const sideMasa = document.getElementById('sideSummaryMasa');
            if (sideMasa) sideMasa.textContent = 'Belum Dipilih';

            const sideLokasi = document.getElementById('sideSummaryLokasi');
            if (sideLokasi) sideLokasi.textContent = 'Belum Dipilih';

            // Uncheck slot pills
            const allSlots = document.querySelectorAll('.slot-pill');
            allSlots.forEach(pill => {
                pill.classList.remove('active', 'border-2', 'border-blue-600', 'bg-blue-50/50');
                pill.classList.add('border-slate-200', 'bg-white');
                const radio = pill.querySelector('input[type="radio"]');
                if (radio) radio.checked = false;
            });

            // Uncheck presence
            ['chkHadirPemohon', 'chkHadirPasangan', 'chkHadirWali', 'chkHadirSaksi'].forEach(id => {
                const el = document.getElementById(id);
                if (el) el.checked = false;
            });
            updateKehadiranSummary();

            // Clear Saksi 1 & 2
            ['saksi1_name', 'saksi1_ic', 'saksi1_rel', 'saksi1_phone', 'saksi1_addr',
             'saksi2_name', 'saksi2_ic', 'saksi2_rel', 'saksi2_phone', 'saksi2_addr'].forEach(id => {
                const el = document.getElementById(id);
                if (el) el.value = '';
            });

            const txtCatatan = document.getElementById('txtCatatanTemuduga');
            if (txtCatatan) txtCatatan.value = '';

            // Reset status badge
            const badge = document.getElementById('badgeSlotStatus');
            const txt = document.getElementById('txtSlotStatus');
            if (badge && txt) {
                badge.className = 'bg-slate-100 text-slate-700 border border-slate-300 font-extrabold text-[11px] px-3 py-1 rounded-full flex items-center gap-1.5 shadow-2xs';
                txt.textContent = 'Belum Ditempah';
            }

            showToast('Semua input temu duga dikosongkan.');
        }

        // Update Location
        function updateLokasi(lokasiName, cardId) {
            currentLokasi = lokasiName;
            
            // Reset borders
            ['optLokasi1', 'optLokasi2', 'optLokasi3'].forEach(id => {
                const el = document.getElementById(id);
                if (el) {
                    el.classList.remove('border-2', 'border-blue-600', 'bg-blue-50/40');
                    el.classList.add('border', 'border-slate-200', 'bg-white');
                }
            });

            // Highlight chosen
            const activeEl = document.getElementById(cardId);
            if (activeEl) {
                activeEl.classList.add('border-2', 'border-blue-600', 'bg-blue-50/40');
                activeEl.classList.remove('border-slate-200', 'bg-white');
            }

            const sideLokasi = document.getElementById('sideSummaryLokasi');
            if (sideLokasi) sideLokasi.textContent = lokasiName;

            showToast(`Pusat Zon Temu Duga dikemaskini: ${lokasiName}`);
        }

        // Update Date from Picker
        function updateTarikhInput(val) {
            if (!val) return;
            currentTarikhRaw = val;
            
            // Format to Malay readable date
            const dateObj = new Date(val);
            const days = ['Ahad', 'Isnin', 'Selasa', 'Rabu', 'Khamis', 'Jumaat', 'Sabtu'];
            const months = ['Januari', 'Februari', 'Mac', 'April', 'Mei', 'Jun', 'Julai', 'Ogos', 'September', 'Oktober', 'November', 'Disember'];
            
            const dayName = days[dateObj.getDay()];
            const dayNum = dateObj.getDate();
            const monthName = months[dateObj.getMonth()];
            const yearNum = dateObj.getFullYear();

            currentTarikh = `${dayNum} ${monthName} ${yearNum} (${dayName})`;
            
            const sideTarikh = document.getElementById('sideSummaryTarikh');
            if (sideTarikh) sideTarikh.textContent = currentTarikh;

            const lblStatus = document.getElementById('lblTarikhStatus');
            if (lblStatus) lblStatus.innerHTML = `Tarikh Terpilih: <strong>${currentTarikh}</strong>`;

            showToast(`Tarikh Temu Duga dipilih: ${currentTarikh}`);
        }

        // Set quick date from pills
        function setQuickDate(rawDate, formattedDate) {
            const input = document.getElementById('inputTarikhTemuduga');
            if (input) input.value = rawDate;
            currentTarikhRaw = rawDate;
            currentTarikh = formattedDate;

            const sideTarikh = document.getElementById('sideSummaryTarikh');
            if (sideTarikh) sideTarikh.textContent = currentTarikh;

            const lblStatus = document.getElementById('lblTarikhStatus');
            if (lblStatus) lblStatus.innerHTML = `Tarikh Terpilih: <strong>${currentTarikh}</strong>`;

            showToast(`Tarikh pantas dipilih: ${formattedDate}`);
        }

        // Select slot radio
        function selectSlotRadio(cardEl, slotText) {
            currentSlotMasa = slotText;
            
            // Remove active from all slot cards
            const allSlots = document.querySelectorAll('.slot-pill');
            allSlots.forEach(pill => {
                pill.classList.remove('active', 'border-2', 'border-blue-600', 'bg-blue-50/50');
                pill.classList.add('border-slate-200', 'bg-white');
            });

            // Add active to selected
            cardEl.classList.add('active', 'border-2', 'border-blue-600', 'bg-blue-50/50');
            cardEl.classList.remove('border-slate-200', 'bg-white');

            const radio = cardEl.querySelector('input[type="radio"]');
            if (radio) radio.checked = true;

            const sideMasa = document.getElementById('sideSummaryMasa');
            if (sideMasa) sideMasa.textContent = slotText;

            showToast(`Slot Masa dipilih: ${slotText.split('(')[0].trim()}`);
        }

        // Update presence summary
        function updateKehadiranSummary() {
            const hL = document.getElementById('chkHadirPemohon').checked;
            const hP = document.getElementById('chkHadirPasangan').checked;
            const hW = document.getElementById('chkHadirWali').checked;
            const hS = document.getElementById('chkHadirSaksi').checked;

            let arr = [];
            if (hL) arr.push('Pemohon');
            if (hP) arr.push('Bakal Isteri');
            if (hW) arr.push('Wali');
            if (hS) arr.push('2 Saksi');

            const sideHadir = document.getElementById('sideSummaryHadir');
            if (sideHadir) {
                sideHadir.textContent = arr.length > 0 ? arr.join(', ') : '[Tiada kehadiran ditanda]';
            }
        }

        // Toast Helper
        function showToast(msg) {
            const toast = document.getElementById('toastNotification');
            const toastMsg = document.getElementById('toastMessage');
            if (toast && toastMsg) {
                toastMsg.textContent = msg;
                toast.classList.remove('hidden');
                setTimeout(() => {
                    toast.classList.add('hidden');
                }, 3000);
            }
        }

        // Sahkan Slot Temu Duga
        function sahkanSlotTemuduga() {
            const chkHadirLelaki = document.getElementById('chkHadirPemohon');
            const chkHadirWali = document.getElementById('chkHadirWali');
            const chkHadirSaksi = document.getElementById('chkHadirSaksi');

            if (!chkHadirLelaki.checked || !chkHadirWali.checked || !chkHadirSaksi.checked) {
                alert('Peringatan: Pemohon (Lelaki), Wali Mujbir, dan 2 Orang Saksi Sah wajib ditandakan untuk menghadiri sesi temu duga kariah.');
                return;
            }

            isSlotConfirmed = true;

            // Update Side Badge
            const badge = document.getElementById('badgeSlotStatus');
            const txt = document.getElementById('txtSlotStatus');
            if (badge && txt) {
                badge.className = 'bg-emerald-50 text-emerald-800 border border-emerald-300 font-extrabold text-[11px] px-3 py-1 rounded-full flex items-center gap-1.5 shadow-2xs';
                txt.textContent = 'Slot Disahkan';
            }

            const btnSahkan = document.getElementById('btnSahkanText');
            if (btnSahkan) btnSahkan.textContent = 'Kemas Kini Slot Temu Duga';

            // Fill modal slip details
            const mTarikh = document.getElementById('modalSlipTarikh');
            const mMasa = document.getElementById('modalSlipMasa');
            const mLokasi = document.getElementById('modalSlipLokasi');
            if (mTarikh) mTarikh.textContent = currentTarikh;
            if (mMasa) mMasa.textContent = currentSlotMasa;
            if (mLokasi) mLokasi.textContent = currentLokasi;

            // Persist to Database via AJAX
            const formData = new FormData();
            formData.append('action', 'save_appointment');
            formData.append('ref_no', '<?= htmlspecialchars($reference_no) ?>');
            formData.append('booking_ref', '<?= !empty($booking_ref) ? htmlspecialchars($booking_ref) : "TMD-2025-JAIM-" . rand(1000, 9999) ?>');
            formData.append('appointment_date', currentTarikh || document.getElementById('inputTarikhTemuduga').value);
            formData.append('time_slot', currentSlotMasa);
            formData.append('venue', currentLokasi);
            formData.append('notes', document.getElementById('txtCatatanTemuduga')?.value || '');

            formData.append('w1_name', document.getElementById('saksi1_name')?.value || '');
            formData.append('w1_ic', document.getElementById('saksi1_ic')?.value || '');
            formData.append('w1_rel', document.getElementById('saksi1_rel')?.value || '');
            formData.append('w1_phone', document.getElementById('saksi1_phone')?.value || '');
            formData.append('w1_addr', document.getElementById('saksi1_addr')?.value || '');

            formData.append('w2_name', document.getElementById('saksi2_name')?.value || '');
            formData.append('w2_ic', document.getElementById('saksi2_ic')?.value || '');
            formData.append('w2_rel', document.getElementById('saksi2_rel')?.value || '');
            formData.append('w2_phone', document.getElementById('saksi2_phone')?.value || '');
            formData.append('w2_addr', document.getElementById('saksi2_addr')?.value || '');

            fetch('temujanjiAkad.php', {
                method: 'POST',
                body: formData
            }).then(r => r.json()).then(res => {
                if (res.booking_ref) {
                    showToast('Slot temu duga dan butiran saksi berjaya disimpan dalam pangkalan data MyNikah!');
                }
            }).catch(e => {
                console.warn('DB Sync fallback:', e);
            });

            openModal('modalSlipPengesahan');
        }

        // Simpan draf temujanji
        function simpanDrafTemuduga() {
            const formData = new FormData();
            formData.append('action', 'save_appointment');
            formData.append('ref_no', '<?= htmlspecialchars($reference_no) ?>');
            formData.append('booking_ref', '<?= !empty($booking_ref) ? htmlspecialchars($booking_ref) : "TMD-2025-JAIM-" . rand(1000, 9999) ?>');
            formData.append('appointment_date', currentTarikh || document.getElementById('inputTarikhTemuduga').value);
            formData.append('time_slot', currentSlotMasa);
            formData.append('venue', currentLokasi);
            formData.append('notes', document.getElementById('txtCatatanTemuduga')?.value || '');

            formData.append('w1_name', document.getElementById('saksi1_name')?.value || '');
            formData.append('w1_ic', document.getElementById('saksi1_ic')?.value || '');
            formData.append('w1_rel', document.getElementById('saksi1_rel')?.value || '');
            formData.append('w1_phone', document.getElementById('saksi1_phone')?.value || '');
            formData.append('w1_addr', document.getElementById('saksi1_addr')?.value || '');

            formData.append('w2_name', document.getElementById('saksi2_name')?.value || '');
            formData.append('w2_ic', document.getElementById('saksi2_ic')?.value || '');
            formData.append('w2_rel', document.getElementById('saksi2_rel')?.value || '');
            formData.append('w2_phone', document.getElementById('saksi2_phone')?.value || '');
            formData.append('w2_addr', document.getElementById('saksi2_addr')?.value || '');

            fetch('temujanjiAkad.php', {
                method: 'POST',
                body: formData
            }).then(r => r.json()).then(res => {
                showToast('Draf slot temu duga dan butiran saksi berjaya disimpan dalam pangkalan data MyNikah!');
            }).catch(e => {
                showToast('Draf slot temu duga dan butiran saksi disimpan secara lokal!');
            });
        }

        // Cetak slip temuduga
        function cetakSlipTemuduga() {
            const mTarikh = document.getElementById('modalSlipTarikh');
            const mMasa = document.getElementById('modalSlipMasa');
            const mLokasi = document.getElementById('modalSlipLokasi');
            if (mTarikh) mTarikh.textContent = currentTarikh;
            if (mMasa) mMasa.textContent = currentSlotMasa;
            if (mLokasi) mLokasi.textContent = currentLokasi;

            openModal('modalSlipPengesahan');
        }
    </script>

    <?php include __DIR__ . '/includes/ai_widget.php'; ?>
</body>
</html>
