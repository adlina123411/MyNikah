<?php
if (session_status() === PHP_SESSION_NONE) {
    @session_start();
}

// Optional Database connection if available
$db_connected = false;
$search_result = null;
$search_error = '';

if (file_exists(__DIR__ . '/config/db.php')) {
    try {
        require_once __DIR__ . '/config/db.php';
        if (isset($pdo)) {
            $db_connected = true;
        }
    } catch (Exception $e) {
        $db_connected = false;
    }
}

// Handle Quick Search Form Submission
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'semak_status') {
    $mykad = trim($_POST['mykad'] ?? '');
    $rujukan = trim($_POST['rujukan'] ?? '');
    $negeri = trim($_POST['negeri'] ?? '');

    // 1. Check real DB if available
    if ($db_connected && (!empty($mykad) || !empty($rujukan))) {
        try {
            $sql = "SELECT * FROM marriage_applications WHERE 1=1";
            $params = [];

            if (!empty($mykad) && !empty($rujukan)) {
                $sql .= " AND (groom_ic = ? OR bride_ic = ?) AND reference_no = ?";
                $params = [$mykad, $mykad, $rujukan];
            } elseif (!empty($mykad)) {
                $sql .= " AND (groom_ic = ? OR bride_ic = ?)";
                $params = [$mykad, $mykad];
            } elseif (!empty($rujukan)) {
                $sql .= " AND reference_no = ?";
                $params = [$rujukan];
            }

            $stmt = $pdo->prepare($sql);
            $stmt->execute($params);
            $db_row = $stmt->fetch(PDO::FETCH_ASSOC);

            if ($db_row) {
                $search_result = [
                    'source' => 'db',
                    'reference_no' => $db_row['reference_no'] ?? ($rujukan ?: 'MYN-2025-WPKL-88219'),
                    'applicant_name' => $db_row['groom_name'] ?? 'Muhammad Adlii bin Mohd Nizam',
                    'partner_name' => $db_row['bride_name'] ?? 'Nur Farizah Natasya binti Hamzah',
                    'ic_no' => $mykad ?: ($db_row['groom_ic'] ?? '020725040041'),
                    'state' => $negeri ?: 'Melaka',
                    'status' => $db_row['status'] ?? 'DILULUSKAN (BERSYARAT)',
                    'status_badge' => 'bg-emerald-100 text-emerald-800 border-emerald-300',
                    'tarikh_mohon' => $db_row['created_at'] ?? date('d M Y'),
                    'cadangan_akad' => '12 Disember 2026',
                    'pejabat' => 'Pejabat Pentadbiran Agama Islam / JAWI',
                    'catatan' => 'Semakan awal dokumen telah disahkan. Sila hadir bersama saksi pada tarikh temuduga.'
                ];
            }
        } catch (Exception $e) {
            // fallback to demo below
        }
    }

    // 2. Demo / Fallback Mockup Result if DB didn't find or is empty
    if (!$search_result && (!empty($mykad) || !empty($rujukan))) {
        // If query matches sample or general input, show mock data
        $search_result = [
            'source' => 'mock',
            'reference_no' => !empty($rujukan) ? htmlspecialchars($rujukan) : 'MYN-2025-WPKL-88219',
            'applicant_name' => 'Muhammad Firdaus bin Rosli',
            'partner_name' => 'Nurul Ain binti Ahmad',
            'ic_no' => !empty($mykad) ? htmlspecialchars($mykad) : '980415105213',
            'state' => !empty($negeri) ? htmlspecialchars($negeri) : 'Wilayah Persekutuan (Kuala Lumpur, Putrajaya, Labuan)',
            'status' => 'DALAM SEMAKAN PEGAWAI JAIN',
            'status_badge' => 'bg-amber-100 text-amber-800 border-amber-300',
            'tarikh_mohon' => '24 Oktober 2026',
            'cadangan_akad' => '18 Disember 2026',
            'pejabat' => 'JAWI Cawangan Putrajaya (Kompleks Islam Putrajaya)',
            'catatan' => 'Dokumen sokongan (Ujian Saringan HIV & Sijil Kursus MBKP) telah disahkan lengkap.'
        ];
    } elseif (empty($mykad) && empty($rujukan)) {
        $search_error = 'Sila masukkan Nombor MyKad atau Nombor Rujukan permohonan.';
    }
}
?>
<!DOCTYPE html>
<html lang="ms" class="scroll-smooth">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>MyNikah • Portal Hal Ehwal Perkahwinan Islam Malaysia</title>

    <!-- Google Fonts: Plus Jakarta Sans & Inter -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@300;400;500;600;700;800&family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">

    <!-- FontAwesome 6 Icons -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css" integrity="sha512-DTOQO9RWCH3ppGqcWaEA1BIZOC6xxalwEsw9c2QQeAIftl+Vegovlnee1c9QX4TctnWMn13TZye+giMm8e2LwA==" crossorigin="anonymous" referrerpolicy="no-referrer" />

    <!-- Tailwind CSS (Play CDN for modern styling & rapid customization) -->
    <script src="https://cdn.tailwindcss.com"></script>
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    fontFamily: {
                        sans: ['"Plus Jakarta Sans"', 'Inter', 'sans-serif'],
                    },
                    colors: {
                        govblue: {
                            50: '#eff6ff',
                            100: '#dbeafe',
                            500: '#3b82f6',
                            600: '#2563eb',
                            700: '#1d4ed8',
                            800: '#1e40af',
                            900: '#1e3a8a',
                        },
                        govdark: '#0a1628',
                        govtop: '#0f172a',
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

        /* Subtle modern dot matrix background matching the Figma canvas in the screenshot */
        .bg-figma-pattern {
            background-color: #f8fafc;
            background-image: radial-gradient(#cbd5e1 1px, transparent 1px);
            background-size: 18px 18px;
        }

        /* Custom scrollbar */
        ::-webkit-scrollbar {
            width: 8px;
        }
        ::-webkit-scrollbar-track {
            background: #f1f5f9;
        }
        ::-webkit-scrollbar-thumb {
            background: #cbd5e1;
            border-radius: 4px;
        }
        ::-webkit-scrollbar-thumb:hover {
            background: #94a3b8;
        }
    </style>
</head>
<body class="min-h-screen text-slate-800 antialiased flex flex-col justify-between selection:bg-blue-600 selection:text-white">

    <!-- ========================================== -->
    <!-- MAIN HEADER & NAVIGATION BAR               -->
    <!-- ========================================== -->
    <nav class="w-full bg-white border-b border-slate-200/70 sticky top-0 z-40 shadow-[0_2px_12px_rgba(0,0,0,0.03)] backdrop-blur-md bg-white/95">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-3 flex items-center justify-between gap-4">
            
            <!-- Left: Logo & Title (New MyNikah Logo) -->
            <a href="index.php" class="flex items-center group shrink-0">
                <img src="images/MyNikahLogo.png" alt="MyNikah • Portal Hal Ehwal Perkahwinan Islam Malaysia" class="h-12 sm:h-14 md:h-16 w-auto object-contain group-hover:scale-[1.02] transition-transform">
            </a>

            <!-- Center: Navigation Pill Container (Desktop) -->
            <div class="hidden xl:flex items-center bg-slate-100/80 p-1.5 rounded-full border border-slate-200/70">
                <a href="index.php" class="bg-white text-slate-900 font-bold px-4 py-1.5 rounded-full shadow-xs text-xs tracking-tight transition">
                    Laman Utama
                </a>
                <a href="#permohonan" onclick="openModal('modalPermohonan')" class="text-slate-600 hover:text-blue-600 font-semibold px-3.5 py-1.5 rounded-full text-xs tracking-tight transition">
                    Permohonan
                </a>
                <a href="#semakan-card" class="text-slate-600 hover:text-blue-600 font-semibold px-3.5 py-1.5 rounded-full text-xs tracking-tight transition">
                    Semakan Status
                </a>
                <a href="#kursus" onclick="openModal('modalKursus')" class="text-slate-600 hover:text-blue-600 font-semibold px-3.5 py-1.5 rounded-full text-xs tracking-tight transition">
                    Kursus Kahwin
                </a>
                <a href="#direktori" onclick="openModal('modalDirektori')" class="text-slate-600 hover:text-blue-600 font-semibold px-3.5 py-1.5 rounded-full text-xs tracking-tight transition">
                    Direktori Jabatan
                </a>
                <a href="#bantuan" onclick="openModal('modalBantuan')" class="text-slate-600 hover:text-blue-600 font-semibold px-3.5 py-1.5 rounded-full text-xs tracking-tight transition">
                    Meja Bantuan
                </a>
            </div>

            <!-- Right: Log Masuk & Profile Menu -->
            <div class="flex items-center gap-3">
                <!-- Log Masuk Pill Button -->
                <a href="login.php" class="bg-slate-100 hover:bg-slate-200 text-slate-800 font-bold text-xs px-4 py-2 rounded-full border border-slate-200/80 shadow-2xs transition-all duration-150 flex items-center gap-1.5">
                    <span>Log Masuk</span>
                </a>

                <!-- Mobile Menu Hamburger Button -->
                <button type="button" onclick="toggleMobileNav()" class="xl:hidden p-2 rounded-lg text-slate-600 hover:bg-slate-100 focus:outline-none">
                    <i class="fa-solid fa-bars text-lg"></i>
                </button>
            </div>

        </div>

        <!-- Mobile Navigation Menu -->
        <div id="mobileNavMenu" class="hidden xl:hidden border-t border-slate-200 bg-white px-4 pt-2 pb-4 space-y-1">
            <a href="index.php" class="block px-3 py-2 rounded-lg text-sm font-bold text-blue-600 bg-blue-50">Laman Utama</a>
            <a href="javascript:void(0)" onclick="openModal('modalPermohonan')" class="block px-3 py-2 rounded-lg text-sm font-semibold text-slate-700 hover:bg-slate-50">Permohonan</a>
            <a href="#semakan-card" onclick="toggleMobileNav()" class="block px-3 py-2 rounded-lg text-sm font-semibold text-slate-700 hover:bg-slate-50">Semakan Status</a>
            <a href="javascript:void(0)" onclick="openModal('modalKursus')" class="block px-3 py-2 rounded-lg text-sm font-semibold text-slate-700 hover:bg-slate-50">Kursus Kahwin</a>
            <a href="javascript:void(0)" onclick="openModal('modalDirektori')" class="block px-3 py-2 rounded-lg text-sm font-semibold text-slate-700 hover:bg-slate-50">Direktori Jabatan</a>
            <a href="javascript:void(0)" onclick="openModal('modalBantuan')" class="block px-3 py-2 rounded-lg text-sm font-semibold text-slate-700 hover:bg-slate-50">Meja Bantuan</a>
        </div>
    </nav>


    <!-- ========================================== -->
    <!-- 3. ANNOUNCEMENT / WARTA BANNER              -->
    <!-- ========================================== -->
    <aside class="w-full bg-[#0a1628] text-white py-2.5 px-4 sm:px-6 lg:px-8 border-b border-slate-800 shadow-inner">
        <div class="max-w-7xl mx-auto flex flex-col md:flex-row items-start md:items-center justify-between gap-3 text-xs">
            
            <!-- Left: Warta Badge & Announcement text -->
            <div class="flex items-center gap-2.5 flex-1 min-w-0">
                <span class="bg-blue-600 text-white font-extrabold text-[10px] tracking-wider px-2 py-0.5 rounded uppercase shrink-0 shadow-xs">
                    WARTA 2025
                </span>
                <p class="text-slate-200 font-medium truncate sm:text-clip">
                    Pelaksanaan Penuh Integrasi Pangkalan Data Nikah Seluruh Negeri Fasa 3 Kini Aktif di Bawah <span class="font-bold text-white">JAKIM & JAIN</span>.
                </p>
            </div>

            <!-- Right: Office Hours & Quick Guide Link -->
            <div class="flex items-center gap-4 text-slate-300 shrink-0 text-[11px] sm:text-xs">
                <div class="flex items-center gap-1.5 text-slate-300 font-medium">
                    <i class="fa-regular fa-clock text-blue-400"></i>
                    <span>Waktu Khidmat Kaunter: 8:00 PG - 4:30 PTG</span>
                </div>
                <span class="text-slate-700 hidden sm:inline">|</span>
                <a href="#panduan" onclick="openModal('modalPanduan')" class="text-blue-400 hover:text-blue-300 font-bold underline decoration-blue-500/50 underline-offset-4 hover:decoration-blue-300 transition">
                    Bantuan Panduan Nikah 2025
                </a>
            </div>

        </div>
    </aside>


    <!-- ========================================== -->
    <!-- 4. HERO SECTION (MAIN SCREEN)               -->
    <!-- ========================================== -->
    <main class="w-full bg-figma-pattern relative overflow-hidden flex-1 py-10 lg:py-16">
        
        <!-- Soft decorative background blurs -->
        <div class="absolute -top-32 -left-32 w-96 h-96 bg-blue-100/60 rounded-full blur-3xl pointer-events-none"></div>
        <div class="absolute -bottom-32 -right-32 w-96 h-96 bg-indigo-100/50 rounded-full blur-3xl pointer-events-none"></div>

        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 relative z-10">
            <div class="grid grid-cols-1 lg:grid-cols-12 gap-10 lg:gap-12 items-center">

                <!-- -------------------------------------- -->
                <!-- LEFT COLUMN: Headline & Hero Content   -->
                <!-- -------------------------------------- -->
                <div class="lg:col-span-7 space-y-6 sm:space-y-7">

                    <!-- Main Catchy Headline -->
                    <h1 class="text-4xl sm:text-5xl lg:text-[54px] font-extrabold text-slate-900 tracking-tight leading-[1.12]">
                        Gerbang Pengurusan <br>
                        <span class="text-blue-600">Perkahwinan Islam</span> Digital <br>
                        Malaysia
                    </h1>

                    <!-- Description Paragraph -->
                    <p class="text-slate-600 text-base sm:text-lg leading-relaxed max-w-2xl font-normal">
                        Sistem rasmi berpusat bagi permohonan kebenaran berkahwin, pendaftaran nikah antara negeri, kursus pra-perkahwinan (MBKP), serta pengesahan dokumen perkahwinan patuh syariah di bawah kelolaan JAKIM dan Jabatan Agama Islam Negeri (JAIN).
                    </p>

                    <!-- Action Buttons -->
                    <div class="flex flex-wrap items-center gap-3.5 pt-2">
                        <!-- Primary Blue Button -->
                        <button type="button" onclick="openModal('modalPermohonan')" class="inline-flex items-center gap-2.5 bg-blue-600 hover:bg-blue-700 text-white font-bold text-sm px-6 py-3.5 rounded-xl shadow-[0_4px_14px_0_rgba(37,99,235,0.35)] hover:shadow-lg transition-all duration-200 transform hover:-translate-y-0.5 focus:ring-4 focus:ring-blue-100">
                            <i class="fa-regular fa-rectangle-list text-white text-base"></i>
                            <span>Hantar Permohonan Baharu</span>
                        </button>

                        <!-- Secondary White Outline Button -->
                        <a href="#semakan-card" class="inline-flex items-center gap-2 bg-white hover:bg-slate-50 text-slate-700 font-bold text-sm px-5 py-3.5 rounded-xl border border-slate-200/90 shadow-2xs hover:border-slate-300 transition-all duration-200">
                            <i class="fa-solid fa-magnifying-glass text-blue-600 text-xs"></i>
                            <span>Semak Status Permohonan</span>
                        </a>
                    </div>

                    <!-- Stats Row (14 Negeri | 48 Jam | 100% Sah) -->
                    <div class="pt-8 sm:pt-10 border-t border-slate-200/80">
                        <div class="grid grid-cols-3 gap-4 sm:gap-6">
                            
                            <!-- Stat 1 -->
                            <div>
                                <div class="text-2xl sm:text-3xl font-extrabold text-slate-900 tracking-tight">14 Negeri</div>
                                <div class="text-xs text-slate-500 font-medium mt-1 leading-snug">Integrasi Penuh JAIN & JAWI</div>
                            </div>

                            <!-- Stat 2 -->
                            <div class="border-l border-slate-200 pl-4 sm:pl-6">
                                <div class="text-2xl sm:text-3xl font-extrabold text-slate-900 tracking-tight">48 Jam</div>
                                <div class="text-xs text-slate-500 font-medium mt-1 leading-snug">Kelulusan Bersyarat Dokumen</div>
                            </div>

                            <!-- Stat 3 -->
                            <div class="border-l border-slate-200 pl-4 sm:pl-6">
                                <div class="text-2xl sm:text-3xl font-extrabold text-slate-900 tracking-tight">100% Sah</div>
                                <div class="text-xs text-slate-500 font-medium mt-1 leading-snug">Sijil Ber-QR & Tandatangan Sah</div>
                            </div>

                        </div>
                    </div>

                </div>

                <!-- -------------------------------------- -->
                <!-- RIGHT COLUMN: Semakan Pantas Dokumen   -->
                <!-- -------------------------------------- -->
                <div class="lg:col-span-5" id="semakan-card">
                    
                    <div class="bg-white rounded-3xl p-6 sm:p-8 shadow-[0_20px_50px_rgba(15,23,42,0.08)] border border-slate-100 relative">
                        
                        <!-- Card Header -->
                        <div class="flex items-start justify-between gap-3">
                            <div class="flex items-center gap-3.5">
                                <!-- Shield Check Icon Box -->
                                <div class="w-12 h-12 rounded-2xl bg-blue-50 border border-blue-100 flex items-center justify-center text-blue-600 shrink-0 shadow-2xs">
                                    <svg class="w-6 h-6 text-blue-600" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75L11.25 15 15 9.75m-3-7.036A11.959 11.959 0 013.598 6 11.99 11.99 0 003 9.749c0 5.592 3.824 10.29 9 11.623 5.176-1.332 9-6.03 9-11.622 0-1.31-.21-2.571-.598-3.751h-.152c-3.196 0-6.1-1.248-8.25-3.285z" />
                                    </svg>
                                </div>
                                <div>
                                    <h2 class="text-lg font-extrabold text-slate-900 leading-tight">Semakan Pantas Dokumen</h2>
                                    <p class="text-xs text-slate-400 font-medium">Sistem Pengesahan Nasional</p>
                                </div>
                            </div>
                            <!-- Right Pill Badge -->
                            <span class="text-[11px] font-bold px-3 py-1 bg-slate-100 text-slate-600 rounded-full border border-slate-200/60 shrink-0">
                                Borang & Rekod
                            </span>
                        </div>

                        <!-- Instruction text -->
                        <p class="text-xs text-slate-500 mt-4 mb-5 leading-relaxed">
                            Masukkan Nombor Kad Pengenalan Pemohon (MyKad) dan Nombor Rujukan Permohonan untuk semakan status semasa.
                        </p>

                        <!-- Error Alert if any -->
                        <?php if (!empty($search_error)): ?>
                        <div class="mb-4 p-3 rounded-xl bg-red-50 border border-red-200 text-red-700 text-xs flex items-center gap-2">
                            <i class="fa-solid fa-triangle-exclamation"></i>
                            <span><?= htmlspecialchars($search_error) ?></span>
                        </div>
                        <?php endif; ?>

                        <!-- Quick Search Form -->
                        <form action="index.php#semakan-card" method="POST" class="space-y-4">
                            <input type="hidden" name="action" value="semak_status">

                            <!-- Field 1: MyKad / Pasport -->
                            <div>
                                <label for="mykad" class="block text-xs font-bold text-slate-700 mb-1.5">
                                    Nombor MyKad / Pasport:
                                </label>
                                <div class="relative">
                                    <div class="absolute inset-y-0 left-0 pl-3.5 flex items-center pointer-events-none text-slate-400">
                                        <i class="fa-regular fa-id-card text-sm"></i>
                                    </div>
                                    <input type="text" id="mykad" name="mykad" value="<?= htmlspecialchars($_POST['mykad'] ?? '') ?>" placeholder="Contoh: 980415105213 (Tanpa sengkang)" class="w-full bg-[#f8fafc] border border-slate-200 text-slate-800 rounded-xl pl-10 pr-3.5 py-3 text-xs sm:text-sm placeholder:text-slate-400 focus:bg-white focus:border-blue-600 focus:ring-4 focus:ring-blue-100 transition outline-none">
                                </div>
                            </div>

                            <!-- Field 2: Nombor Rujukan -->
                            <div>
                                <label for="rujukan" class="block text-xs font-bold text-slate-700 mb-1.5">
                                    Nombor Rujukan / Kod Permohonan:
                                </label>
                                <div class="relative">
                                    <div class="absolute inset-y-0 left-0 pl-3.5 flex items-center pointer-events-none text-slate-400">
                                        <i class="fa-solid fa-qrcode text-sm"></i>
                                    </div>
                                    <input type="text" id="rujukan" name="rujukan" value="<?= htmlspecialchars($_POST['rujukan'] ?? '') ?>" placeholder="Contoh: MYN-2025-WPKL-88219" class="w-full bg-[#f8fafc] border border-slate-200 text-slate-800 rounded-xl pl-10 pr-3.5 py-3 text-xs sm:text-sm placeholder:text-slate-400 focus:bg-white focus:border-blue-600 focus:ring-4 focus:ring-blue-100 transition outline-none">
                                </div>
                            </div>

                            <!-- Field 3: Negeri Tempat Akad Nikah -->
                            <div>
                                <label for="negeri" class="block text-xs font-bold text-slate-700 mb-1.5">
                                    Negeri Tempat Akad Nikah:
                                </label>
                                <div class="relative">
                                    <select id="negeri" name="negeri" class="w-full bg-[#f8fafc] border border-slate-200 text-slate-800 rounded-xl px-3.5 py-3 text-xs sm:text-sm focus:bg-white focus:border-blue-600 focus:ring-4 focus:ring-blue-100 transition outline-none appearance-none cursor-pointer">
                                        <option value="Wilayah Persekutuan (Kuala Lumpur, Putrajaya, Labuan)">Wilayah Persekutuan (Kuala Lumpur, Putrajaya, Labuan)</option>
                                        <option value="Selangor">Selangor</option>
                                        <option value="Johor">Johor</option>
                                        <option value="Kedah">Kedah</option>
                                        <option value="Kelantan">Kelantan</option>
                                        <option value="Melaka">Melaka</option>
                                        <option value="Negeri Sembilan">Negeri Sembilan</option>
                                        <option value="Pahang">Pahang</option>
                                        <option value="Perak">Perak</option>
                                        <option value="Perlis">Perlis</option>
                                        <option value="Pulau Pinang">Pulau Pinang</option>
                                        <option value="Sabah">Sabah</option>
                                        <option value="Sarawak">Sarawak</option>
                                        <option value="Terengganu">Terengganu</option>
                                    </select>
                                    <div class="absolute inset-y-0 right-0 pr-3.5 flex items-center pointer-events-none text-slate-400">
                                        <i class="fa-solid fa-chevron-down text-xs"></i>
                                    </div>
                                </div>
                            </div>

                            <!-- Submit Button -->
                            <div class="pt-2">
                                <button type="submit" class="w-full bg-blue-600 hover:bg-blue-700 text-white font-bold text-sm py-3.5 px-4 rounded-xl shadow-md shadow-blue-500/20 hover:shadow-lg transition-all flex items-center justify-center gap-2 transform active:scale-[0.99]">
                                    <i class="fa-solid fa-magnifying-glass text-xs"></i>
                                    <span>Semak Rekod Segera</span>
                                </button>
                            </div>

                        </form>

                        <!-- Quick Search Result Box (If searched) -->
                        <?php if ($search_result): ?>
                        <div class="mt-6 p-4 rounded-2xl bg-blue-50/70 border border-blue-200/80 text-xs space-y-3 animate-fade-in">
                            <div class="flex items-center justify-between border-b border-blue-100 pb-2">
                                <span class="font-bold text-slate-900">Keputusan Semakan</span>
                                <span class="px-2.5 py-1 rounded-full text-[10px] font-extrabold uppercase <?= $search_result['status_badge'] ?>">
                                    <?= htmlspecialchars($search_result['status']) ?>
                                </span>
                            </div>
                            <div class="grid grid-cols-2 gap-2 text-slate-600">
                                <div><span class="text-slate-400 block text-[10px]">No. Rujukan:</span> <strong class="text-slate-800"><?= htmlspecialchars($search_result['reference_no']) ?></strong></div>
                                <div><span class="text-slate-400 block text-[10px]">No. MyKad:</span> <strong class="text-slate-800"><?= htmlspecialchars($search_result['ic_no']) ?></strong></div>
                                <div><span class="text-slate-400 block text-[10px]">Nama Pemohon:</span> <strong class="text-slate-800"><?= htmlspecialchars($search_result['applicant_name']) ?></strong></div>
                                <div><span class="text-slate-400 block text-[10px]">Nama Pasangan:</span> <strong class="text-slate-800"><?= htmlspecialchars($search_result['partner_name']) ?></strong></div>
                                <div><span class="text-slate-400 block text-[10px]">Cadangan Akad:</span> <strong class="text-slate-800"><?= htmlspecialchars($search_result['cadangan_akad']) ?></strong></div>
                                <div><span class="text-slate-400 block text-[10px]">Pejabat Agama:</span> <strong class="text-slate-800"><?= htmlspecialchars($search_result['pejabat']) ?></strong></div>
                            </div>
                            <div class="pt-1 text-[11px] text-slate-600 bg-white/70 p-2.5 rounded-xl border border-blue-100">
                                <i class="fa-solid fa-circle-info text-blue-600 mr-1"></i>
                                <?= htmlspecialchars($search_result['catatan']) ?>
                            </div>
                            <div class="pt-1 flex items-center justify-end gap-2">
                                <button type="button" onclick="window.print()" class="px-3 py-1 bg-white border border-slate-200 rounded-lg text-slate-700 font-semibold hover:bg-slate-50 transition">
                                    <i class="fa-solid fa-print mr-1"></i> Cetak
                                </button>
                                <a href="javascript:void(0)" onclick="openModal('modalLogin')" class="px-3 py-1 bg-blue-600 rounded-lg text-white font-semibold hover:bg-blue-700 transition">
                                    Butiran Penuh &rarr;
                                </a>
                            </div>
                        </div>
                        <?php endif; ?>

                        <!-- Card Footer -->
                        <div class="mt-6 pt-4 border-t border-slate-100 flex items-center justify-between text-xs">
                            <div class="flex items-center gap-1.5 text-emerald-700 font-semibold">
                                <i class="fa-solid fa-lock text-emerald-600 text-[11px]"></i>
                                <span>Dilindungi Akta 709</span>
                            </div>
                            <a href="javascript:void(0)" onclick="openModal('modalLupaRujukan')" class="text-blue-600 hover:text-blue-700 hover:underline font-bold transition">
                                Lupa Nombor Rujukan?
                            </a>
                        </div>

                    </div>

                </div>

            </div>
        </div>
    </main>


    <!-- ========================================== -->
    <!-- 5. EMPAT PERKHIDMATAN TERAS MYNIKAH        -->
    <!-- ========================================== -->
    <section class="w-full bg-white py-14 border-t border-slate-200/70" id="perkhidmatan-teras">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            
            <!-- Section Header -->
            <div class="flex flex-col md:flex-row md:items-end justify-between gap-4 mb-10">
                <div>
                    <div class="flex items-center gap-2 text-blue-600 text-xs font-bold uppercase tracking-wider mb-2">
                        <span class="w-1.5 h-1.5 rounded-full bg-blue-600"></span>
                        <span>Khidmat Utama Rakyat</span>
                    </div>
                    <h2 class="text-3xl sm:text-4xl font-extrabold text-slate-900 tracking-tight">
                        Empat Perkhidmatan Teras MyNikah
                    </h2>
                    <p class="text-slate-500 text-sm mt-2 max-w-2xl font-normal">
                        Akses komprehensif bagi urusan permohonan kebenaran, kursus pasca dan sijil perkahwinan.
                    </p>
                </div>
                <a href="javascript:void(0)" onclick="openModal('modalModul')" class="text-xs sm:text-sm font-bold text-blue-600 hover:text-blue-700 flex items-center gap-1.5 shrink-0 self-start md:self-end hover:underline">
                    <span>Lihat Semua Direktori Modul</span>
                    <i class="fa-solid fa-arrow-right text-xs"></i>
                </a>
            </div>

            <!-- 4 Cards Grid -->
            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-6">
                
                <!-- Card 1: Permohonan Kebenaran Berkahwin -->
                <div class="bg-white rounded-3xl p-6 sm:p-7 border border-slate-200/80 shadow-[0_4px_20px_rgba(0,0,0,0.03)] hover:shadow-xl hover:-translate-y-1 transition duration-200 flex flex-col justify-between group">
                    <div>
                        <!-- Top Icon Box -->
                        <div class="w-12 h-12 rounded-2xl bg-blue-50 border border-blue-100 flex items-center justify-center text-blue-600 text-xl group-hover:scale-105 transition-transform">
                            <i class="fa-regular fa-heart"></i>
                        </div>
                        <!-- Pill Tag -->
                        <div class="mt-6 mb-3">
                            <span class="bg-slate-100 text-slate-600 text-[11px] font-bold px-3 py-1 rounded-full uppercase tracking-wide">
                                BORANG 2A / 2C / 2D
                            </span>
                        </div>
                        <!-- Title -->
                        <h3 class="text-lg font-extrabold text-slate-900 leading-snug mb-3">
                            Permohonan Kebenaran Berkahwin
                        </h3>
                        <!-- Description -->
                        <p class="text-xs text-slate-500 leading-relaxed font-normal mb-8">
                            Permohonan kebenaran berkahwin lelaki dan perempuan mengikut kariah mukim, berpasangan sama negeri atau merentas negeri.
                        </p>
                    </div>
                    <!-- Footer Info & Action Link -->
                    <div class="pt-4 border-t border-slate-100 flex items-center justify-between text-xs">
                        <span class="text-slate-400 font-medium">Proses: 3 - 7 Hari</span>
                        <a href="javascript:void(0)" onclick="openModal('modalPermohonan')" class="font-bold text-blue-600 hover:text-blue-700 flex items-center gap-1 group-hover:gap-1.5 transition-all">
                            <span>Mula Mohon</span>
                            <i class="fa-solid fa-arrow-right text-[10px]"></i>
                        </a>
                    </div>
                </div>

                <!-- Card 2: Kursus Pra-Perkahwinan Islam -->
                <div class="bg-white rounded-3xl p-6 sm:p-7 border border-slate-200/80 shadow-[0_4px_20px_rgba(0,0,0,0.03)] hover:shadow-xl hover:-translate-y-1 transition duration-200 flex flex-col justify-between group">
                    <div>
                        <div class="w-12 h-12 rounded-2xl bg-indigo-50 border border-indigo-100 flex items-center justify-center text-indigo-600 text-xl group-hover:scale-105 transition-transform">
                            <i class="fa-solid fa-graduation-cap"></i>
                        </div>
                        <div class="mt-6 mb-3">
                            <span class="bg-indigo-50 text-indigo-700 text-[11px] font-bold px-3 py-1 rounded-full uppercase tracking-wide border border-indigo-100">
                                MODUL MBKP JAKIM
                            </span>
                        </div>
                        <h3 class="text-lg font-extrabold text-slate-900 leading-snug mb-3">
                            Kursus Pra-Perkahwinan Islam
                        </h3>
                        <p class="text-xs text-slate-500 leading-relaxed font-normal mb-8">
                            Pendaftaran penganjuran kursus kahwin bertauliah, tempahan sesi fizikal / hibrid, dan semakan ketulenan Sijil Kursus Kahwin seumur hidup.
                        </p>
                    </div>
                    <div class="pt-4 border-t border-slate-100 flex items-center justify-between text-xs">
                        <span class="text-slate-400 font-medium leading-tight">Yuran: RM 120 (Standard)</span>
                        <a href="javascript:void(0)" onclick="openModal('modalKursus')" class="font-bold text-indigo-600 hover:text-indigo-700 flex items-center gap-1 group-hover:gap-1.5 transition-all">
                            <span>Daftar / Semak</span>
                            <i class="fa-solid fa-arrow-right text-[10px]"></i>
                        </a>
                    </div>
                </div>

                <!-- Card 3: Nikah Luar Negara & Khas -->
                <div class="bg-white rounded-3xl p-6 sm:p-7 border border-slate-200/80 shadow-[0_4px_20px_rgba(0,0,0,0.03)] hover:shadow-xl hover:-translate-y-1 transition duration-200 flex flex-col justify-between group">
                    <div>
                        <div class="w-12 h-12 rounded-2xl bg-teal-50 border border-teal-100 flex items-center justify-center text-teal-600 text-xl group-hover:scale-105 transition-transform">
                            <i class="fa-solid fa-passport"></i>
                        </div>
                        <div class="mt-6 mb-3">
                            <span class="bg-teal-50 text-teal-700 text-[11px] font-bold px-3 py-1 rounded-full uppercase tracking-wide border border-teal-100">
                                LUAR KARIAH / KEDUTAAN
                            </span>
                        </div>
                        <h3 class="text-lg font-extrabold text-slate-900 leading-snug mb-3">
                            Nikah Luar Negara & Khas
                        </h3>
                        <p class="text-xs text-slate-500 leading-relaxed font-normal mb-8">
                            Pengesahan dan pendaftaran nikah yang dilaksanakan di luar Malaysia mengikut undang-undang keluarga Islam serta nikah berwali hakim / mualaf.
                        </p>
                    </div>
                    <div class="pt-4 border-t border-slate-100 flex items-center justify-between text-xs">
                        <span class="text-slate-400 font-medium">Perlu Pengesahan Mahkamah</span>
                        <a href="javascript:void(0)" onclick="openModal('modalNikahKhas')" class="font-bold text-teal-600 hover:text-teal-700 flex items-center gap-1 group-hover:gap-1.5 transition-all">
                            <span>Semak Panduan</span>
                            <i class="fa-solid fa-arrow-right text-[10px]"></i>
                        </a>
                    </div>
                </div>

                <!-- Card 4: Pendaftaran Cerai & Rujuk -->
                <div class="bg-white rounded-3xl p-6 sm:p-7 border border-slate-200/80 shadow-[0_4px_20px_rgba(0,0,0,0.03)] hover:shadow-xl hover:-translate-y-1 transition duration-200 flex flex-col justify-between group">
                    <div>
                        <div class="w-12 h-12 rounded-2xl bg-rose-50 border border-rose-100 flex items-center justify-center text-rose-600 text-xl group-hover:scale-105 transition-transform">
                            <i class="fa-solid fa-scale-unbalanced-flip"></i>
                        </div>
                        <div class="mt-6 mb-3">
                            <span class="bg-rose-50 text-rose-700 text-[11px] font-bold px-3 py-1 rounded-full uppercase tracking-wide border border-rose-100">
                                REKOD NCR NEGERI
                            </span>
                        </div>
                        <h3 class="text-lg font-extrabold text-slate-900 leading-snug mb-3">
                            Pendaftaran Cerai & Rujuk
                        </h3>
                        <p class="text-xs text-slate-500 leading-relaxed font-normal mb-8">
                            Pendaftaran pengesahan rujuk semula dalam edah atau pengeluaran Sijil Cerai selepas perintah sah Mahkamah Syariah bagi pengemaskinian status.
                        </p>
                    </div>
                    <div class="pt-4 border-t border-slate-100 flex items-center justify-between text-xs">
                        <span class="text-slate-400 font-medium">Penyelarasan Mahkamah</span>
                        <a href="javascript:void(0)" onclick="openModal('modalCeraiRujuk')" class="font-bold text-rose-600 hover:text-rose-700 flex items-center gap-1 group-hover:gap-1.5 transition-all">
                            <span>Maklumat Lanjut</span>
                            <i class="fa-solid fa-arrow-right text-[10px]"></i>
                        </a>
                    </div>
                </div>

            </div>
        </div>
    </section>


    <!-- ========================================== -->
    <!-- 6. CARTA ALIR PROSES PERKAHWINAN ISLAM      -->
    <!-- ========================================== -->
    <section class="w-full bg-[#f8fafc] py-16 border-t border-slate-200/70" id="carta-alir">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            
            <!-- Section Header (Centered) -->
            <div class="text-center max-w-3xl mx-auto mb-12">
                <div class="inline-flex items-center gap-1.5 px-3.5 py-1.5 rounded-full bg-blue-50 border border-blue-200/80 text-blue-600 text-xs font-bold uppercase tracking-wider mb-3">
                    <i class="fa-solid fa-folder-tree text-xs"></i>
                    <span>Panduan Lengkap Calon Pengantin</span>
                </div>
                <h2 class="text-3xl sm:text-4xl font-extrabold text-slate-900 tracking-tight">
                    Carta Alir Proses Perkahwinan Islam di Malaysia
                </h2>
                <p class="text-slate-500 text-sm mt-3 font-normal leading-relaxed">
                    Langkah teratur dari fasa persediaan awal sehingga majlis akad nikah dilangsungkan secara sah mengikut Enakmen Undang-Undang Keluarga Islam.
                </p>
            </div>

            <!-- 4 Step Process Cards Grid -->
            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-6">
                
                <!-- Step 1 -->
                <div class="bg-white rounded-3xl p-6 sm:p-7 border border-slate-200/80 shadow-xs flex flex-col justify-between hover:shadow-md transition">
                    <div>
                        <!-- Top Row: Circle Number & Phase Badge -->
                        <div class="flex items-center justify-between">
                            <div class="w-8 h-8 rounded-full bg-slate-900 text-white font-extrabold text-sm flex items-center justify-center">
                                1
                            </div>
                            <span class="inline-flex items-center gap-1 bg-emerald-50 text-emerald-700 border border-emerald-200 text-[11px] font-bold px-2.5 py-0.5 rounded-full">
                                <i class="fa-solid fa-leaf text-[9px]"></i> Fasa Pra-Syarat
                            </span>
                        </div>
                        <h3 class="text-base font-extrabold text-slate-900 mt-5 mb-2 leading-snug">
                            Kursus Kahwin & Ujian Saringan HIV
                        </h3>
                        <p class="text-xs text-slate-500 leading-relaxed mb-6 font-normal">
                            Hadiri Kursus Pra-Perkahwinan Islam (MBKP) dan jalani saringan HIV percuma di mana-mana Klinik Kesihatan Kerajaan (KKM) dalam tempoh 6 bulan sebelum nikah.
                        </p>
                    </div>
                    <!-- Checkmarks List -->
                    <div class="space-y-2 pt-4 border-t border-slate-100 text-xs text-slate-700">
                        <div class="flex items-center gap-2">
                            <i class="fa-solid fa-check text-emerald-500 text-xs"></i>
                            <span class="font-semibold">Sijil MBKP Asal Sah</span>
                        </div>
                        <div class="flex items-center gap-2">
                            <i class="fa-solid fa-check text-emerald-500 text-xs"></i>
                            <span class="font-semibold">Borang KKM Laporan HIV</span>
                        </div>
                    </div>
                </div>

                <!-- Step 2 -->
                <div class="bg-white rounded-3xl p-6 sm:p-7 border border-slate-200/80 shadow-xs flex flex-col justify-between hover:shadow-md transition">
                    <div>
                        <div class="flex items-center justify-between">
                            <div class="w-8 h-8 rounded-full bg-slate-900 text-white font-extrabold text-sm flex items-center justify-center">
                                2
                            </div>
                            <span class="inline-flex items-center gap-1 bg-amber-50 text-amber-700 border border-amber-200 text-[11px] font-bold px-2.5 py-0.5 rounded-full">
                                <i class="fa-solid fa-bolt text-[9px]"></i> Fasa Dalam Talian
                            </span>
                        </div>
                        <h3 class="text-base font-extrabold text-slate-900 mt-5 mb-2 leading-snug">
                            Permohonan Online & Dokumen Wali
                        </h3>
                        <p class="text-xs text-slate-500 leading-relaxed mb-6 font-normal">
                            Isi borang kebenaran berkahwin di MyNikah sekurang-kurangnya 90 hari sebelum tarikh nikah. Muat naik dokumen wali, pengesahan mastautin, dan saksi.
                        </p>
                    </div>
                    <div class="space-y-2 pt-4 border-t border-slate-100 text-xs text-slate-700">
                        <div class="flex items-center gap-2">
                            <i class="fa-solid fa-check text-emerald-500 text-xs"></i>
                            <span class="font-semibold">Borang 2A (Lelaki) / 2C (Wanita)</span>
                        </div>
                        <div class="flex items-center gap-2">
                            <i class="fa-solid fa-check text-emerald-500 text-xs"></i>
                            <span class="font-semibold">Surat Persetujuan Wali Sah</span>
                        </div>
                    </div>
                </div>

                <!-- Step 3 -->
                <div class="bg-white rounded-3xl p-6 sm:p-7 border border-slate-200/80 shadow-xs flex flex-col justify-between hover:shadow-md transition">
                    <div>
                        <div class="flex items-center justify-between">
                            <div class="w-8 h-8 rounded-full bg-slate-900 text-white font-extrabold text-sm flex items-center justify-center">
                                3
                            </div>
                            <span class="inline-flex items-center gap-1 bg-blue-50 text-blue-700 border border-blue-200 text-[11px] font-bold px-2.5 py-0.5 rounded-full">
                                <i class="fa-solid fa-scale-balanced text-[9px]"></i> Pengesahan Kariah
                            </span>
                        </div>
                        <h3 class="text-base font-extrabold text-slate-900 mt-5 mb-2 leading-snug">
                            Temu Duga & Tandatangan Kariah
                        </h3>
                        <p class="text-xs text-slate-500 leading-relaxed mb-6 font-normal">
                            Hadir bersama wali berjumpa Penolong Pendaftar Perkahwinan (Imam Masjid Kariah) untuk sesi temu duga ringkas fardhu ain dan pengesahan borang fizikal.
                        </p>
                    </div>
                    <div class="space-y-2 pt-4 border-t border-slate-100 text-xs text-slate-700">
                        <div class="flex items-center gap-2">
                            <i class="fa-solid fa-check text-emerald-500 text-xs"></i>
                            <span class="font-semibold">Pengesahan Status Bujang</span>
                        </div>
                        <div class="flex items-center gap-2">
                            <i class="fa-solid fa-check text-emerald-500 text-xs"></i>
                            <span class="font-semibold">Tandatangan Imam & Cop Rasmi</span>
                        </div>
                    </div>
                </div>

                <!-- Step 4 -->
                <div class="bg-white rounded-3xl p-6 sm:p-7 border border-slate-200/80 shadow-xs flex flex-col justify-between hover:shadow-md transition">
                    <div>
                        <div class="flex items-center justify-between">
                            <div class="w-8 h-8 rounded-full bg-blue-600 text-white font-extrabold text-sm flex items-center justify-center shadow-xs">
                                4
                            </div>
                            <span class="inline-flex items-center gap-1 bg-emerald-50 text-emerald-700 border border-emerald-200 text-[11px] font-bold px-2.5 py-0.5 rounded-full">
                                <i class="fa-solid fa-award text-[9px]"></i> Kelulusan & Akad
                            </span>
                        </div>
                        <h3 class="text-base font-extrabold text-slate-900 mt-5 mb-2 leading-snug">
                            Surat Kebenaran & Majlis Akad
                        </h3>
                        <p class="text-xs text-slate-500 leading-relaxed mb-6 font-normal">
                            Pejabat Agama Islam Daerah (PAID) mengeluarkan Surat Kebenaran Berkahwin. Jurunikah yang ditauliahkan akan melaksanakan ijab & qabul pada tarikh dipilih.
                        </p>
                    </div>
                    <div class="space-y-2 pt-4 border-t border-slate-100 text-xs text-slate-700">
                        <div class="flex items-center gap-2">
                            <i class="fa-solid fa-check text-emerald-500 text-xs"></i>
                            <span class="font-semibold">Surat Kebenaran Cetak Digital</span>
                        </div>
                        <div class="flex items-center gap-2">
                            <i class="fa-solid fa-check text-emerald-500 text-xs"></i>
                            <span class="font-semibold">Kad Perakuan Nikah Pintar</span>
                        </div>
                    </div>
                </div>

            </div>

        </div>
    </section>


    <!-- ========================================== -->
    <!-- 7. KECEKAPAN PENGURUSAN BERASASKAN DATA    -->
    <!-- ========================================== -->
    <section class="w-full bg-[#060e1e] text-white py-16 sm:py-20 border-t border-slate-800 relative overflow-hidden" id="metrik-data">
        
        <!-- Soft background blur light -->
        <div class="absolute -top-40 -right-40 w-96 h-96 bg-blue-600/10 rounded-full blur-3xl pointer-events-none"></div>

        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 relative z-10">
            <div class="grid grid-cols-1 lg:grid-cols-12 gap-10 lg:gap-14 items-center">
                
                <!-- Left Column -->
                <div class="lg:col-span-5 space-y-5">
                    <div class="flex items-center gap-2 text-blue-400 text-xs font-bold uppercase tracking-wider">
                        <span class="w-1.5 h-1.5 rounded-full bg-blue-400"></span>
                        <span>Metrik Ketelusan Kebangsaan</span>
                    </div>

                    <h2 class="text-3xl sm:text-4xl lg:text-5xl font-extrabold text-white tracking-tight leading-[1.12]">
                        Kecekapan <br>
                        Pengurusan <br>
                        Berasaskan Data
                    </h2>

                    <p class="text-sm text-slate-300 leading-relaxed font-normal max-w-md">
                        Portal MyNikah merekodkan pemprosesan berpusat tanpa henti bagi memastikan setiap perkahwinan rakyat Malaysia diuruskan dengan teratur, sah dari segi hukum syarak dan perundangan sivil.
                    </p>

                    <!-- JAKIM v3.4 Active Badge -->
                    <div class="pt-2">
                        <div class="inline-flex items-center gap-2 px-3.5 py-1.5 rounded-full bg-slate-900/90 border border-slate-800 text-xs text-slate-300">
                            <span class="w-2 h-2 rounded-full bg-emerald-400 animate-pulse"></span>
                            <span class="font-medium">Pangkalan Data Bersepadu JAKIM v3.4 Aktif</span>
                        </div>
                    </div>
                </div>

                <!-- Right Column: 2x2 Grid of Metrics -->
                <div class="lg:col-span-7">
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-5">
                        
                        <!-- Metric Card 1: 14 Negeri -->
                        <div class="bg-slate-900/80 border border-slate-800/90 rounded-2xl p-6 hover:border-slate-700 transition">
                            <div class="flex items-center justify-between">
                                <div class="w-9 h-9 rounded-xl bg-blue-950 text-blue-400 flex items-center justify-center text-sm border border-blue-900/50">
                                    <i class="fa-regular fa-square-check"></i>
                                </div>
                                <span class="text-[10px] font-extrabold uppercase px-2.5 py-1 rounded bg-slate-800/90 text-slate-300 tracking-wider">
                                    SELURUH NEGARA
                                </span>
                            </div>
                            <div class="text-4xl sm:text-5xl font-extrabold text-white mt-5 mb-2 tracking-tight">
                                14
                            </div>
                            <h3 class="text-sm font-bold text-white mb-1.5">
                                Negeri & Wilayah Bersepadu
                            </h3>
                            <p class="text-xs text-slate-400 leading-relaxed font-normal">
                                Penyelarasan penuh antara sistem SPPIM, JAIS, JAINJ, dan JAWI.
                            </p>
                        </div>

                        <!-- Metric Card 2: 482,910+ -->
                        <div class="bg-slate-900/80 border border-slate-800/90 rounded-2xl p-6 hover:border-slate-700 transition">
                            <div class="flex items-center justify-between">
                                <div class="w-9 h-9 rounded-xl bg-blue-950 text-blue-400 flex items-center justify-center text-sm border border-blue-900/50">
                                    <i class="fa-solid fa-circle-check"></i>
                                </div>
                                <span class="text-[10px] font-extrabold uppercase px-2.5 py-1 rounded bg-slate-800/90 text-slate-300 tracking-wider">
                                    TAHUN 2024-2025
                                </span>
                            </div>
                            <div class="text-4xl sm:text-5xl font-extrabold text-white mt-5 mb-2 tracking-tight">
                                482,910+
                            </div>
                            <h3 class="text-sm font-bold text-white mb-1.5">
                                Permohonan Diproses
                            </h3>
                            <p class="text-xs text-slate-400 leading-relaxed font-normal">
                                Pendaftaran kebenaran nikah serta kursus pra-perkahwinan rasmi.
                            </p>
                        </div>

                        <!-- Metric Card 3: 99.4% -->
                        <div class="bg-slate-900/80 border border-slate-800/90 rounded-2xl p-6 hover:border-slate-700 transition">
                            <div class="flex items-center justify-between">
                                <div class="w-9 h-9 rounded-xl bg-blue-950 text-blue-400 flex items-center justify-center text-sm border border-blue-900/50">
                                    <i class="fa-solid fa-gauge-high"></i>
                                </div>
                                <span class="text-[10px] font-extrabold uppercase px-2.5 py-1 rounded bg-slate-800/90 text-slate-300 tracking-wider">
                                    PIAGAM PELANGGAN
                                </span>
                            </div>
                            <div class="text-4xl sm:text-5xl font-extrabold text-white mt-5 mb-2 tracking-tight">
                                99.4%
                            </div>
                            <h3 class="text-sm font-bold text-white mb-1.5">
                                Kelulusan Tepat Masa
                            </h3>
                            <p class="text-xs text-slate-400 leading-relaxed font-normal">
                                Kelulusan permohonan lengkap dikeluarkan dalam tempoh 7 hari bekerja.
                            </p>
                        </div>

                        <!-- Metric Card 4: 2,140+ -->
                        <div class="bg-slate-900/80 border border-slate-800/90 rounded-2xl p-6 hover:border-slate-700 transition">
                            <div class="flex items-center justify-between">
                                <div class="w-9 h-9 rounded-xl bg-blue-950 text-blue-400 flex items-center justify-center text-sm border border-blue-900/50">
                                    <i class="fa-solid fa-user-tie"></i>
                                </div>
                                <span class="text-[10px] font-extrabold uppercase px-2.5 py-1 rounded bg-slate-800/90 text-slate-300 tracking-wider">
                                    KARIAH AKTIF
                                </span>
                            </div>
                            <div class="text-4xl sm:text-5xl font-extrabold text-white mt-5 mb-2 tracking-tight">
                                2,140+
                            </div>
                            <h3 class="text-sm font-bold text-white mb-1.5">
                                Jurunikah Bertauliah
                            </h3>
                            <p class="text-xs text-slate-400 leading-relaxed font-normal">
                                Pendaftar dan Penolong Pendaftar Perkahwinan bertauliah berdaftar.
                            </p>
                        </div>

                    </div>
                </div>

            </div>
        </div>
    </section>


    <!-- ========================================== -->
    <!-- 8. WARTA TERKINI HAL EHWAL PERKAHWINAN     -->
    <!-- ========================================== -->
    <section class="w-full bg-white py-16 border-t border-slate-200/70" id="warta-terkini">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            
            <!-- Section Header -->
            <div class="flex flex-col md:flex-row md:items-end justify-between gap-4 mb-10">
                <div>
                    <div class="flex items-center gap-2 text-blue-600 text-xs font-bold uppercase tracking-wider mb-2">
                        <span class="w-1.5 h-1.5 rounded-full bg-blue-600"></span>
                        <span>Pekeliling & Makluman</span>
                    </div>
                    <h2 class="text-3xl sm:text-4xl font-extrabold text-slate-900 tracking-tight">
                        Warta Terkini Hal Ehwal Perkahwinan
                    </h2>
                    <p class="text-slate-500 text-sm mt-2 max-w-2xl font-normal">
                        Ikuti arahan rasmi, SOP pelaksanaan majlis akad nikah, serta jadual kursus bulanan.
                    </p>
                </div>
                <a href="javascript:void(0)" onclick="openModal('modalWartaLengkap')" class="text-xs sm:text-sm font-bold text-blue-600 hover:text-blue-700 flex items-center gap-1.5 shrink-0 self-start md:self-end hover:underline">
                    <span>Arkib Pengumuman Lengkap</span>
                    <i class="fa-solid fa-arrow-right text-xs"></i>
                </a>
            </div>

            <!-- 3 News Cards Grid -->
            <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
                
                <!-- News 1 -->
                <div onclick="openModal('modalNews1')" class="bg-white rounded-3xl overflow-hidden flex flex-col group cursor-pointer transition-all duration-200 hover:-translate-y-1">
                    <div>
                        <!-- Image Container with Badge -->
                        <div class="relative h-48 w-full overflow-hidden bg-slate-100 rounded-2xl">
                            <img src="https://images.unsplash.com/photo-1519741497674-611481863552?auto=format&fit=crop&w=800&q=80" alt="Majlis Akad Nikah Masjid" class="w-full h-full object-cover group-hover:scale-105 transition-transform duration-300">
                            <span class="absolute top-3 left-3 bg-black text-white text-[10px] font-extrabold px-2.5 py-1 rounded-md tracking-wider uppercase">
                                PEKELILING RASMI
                            </span>
                        </div>
                        <div class="pt-4 pb-2">
                            <div class="flex items-center gap-2 text-xs text-slate-400 mb-2">
                                <i class="fa-regular fa-calendar"></i>
                                <span>12 Mac 2025 • Warta JAKIM / JAIN</span>
                            </div>
                            <h3 class="text-base font-extrabold text-slate-900 leading-snug mb-2 group-hover:text-blue-600 transition-colors">
                                Kemas Kini Garis Panduan Pelaksanaan Majlis Akad Nikah Masjid Kariah Tahun 2025
                            </h3>
                            <p class="text-xs text-slate-500 leading-relaxed font-normal">
                                Jabatan Kemajuan Islam Malaysia menetapkan keseragaman tatacara akad nikah di premis masjid, waktu giliran, dan syarat kehadiran wali sah demi kelancaran majlis.
                            </p>
                        </div>
                    </div>
                </div>

                <!-- News 2 -->
                <div onclick="openModal('modalKursus')" class="bg-white rounded-3xl overflow-hidden flex flex-col group cursor-pointer transition-all duration-200 hover:-translate-y-1">
                    <div>
                        <div class="relative h-48 w-full overflow-hidden bg-slate-100 rounded-2xl">
                            <img src="https://images.unsplash.com/photo-1524178232363-1fb2b075b655?auto=format&fit=crop&w=800&q=80" alt="Kursus Pra Perkahwinan" class="w-full h-full object-cover group-hover:scale-105 transition-transform duration-300">
                            <span class="absolute top-3 left-3 bg-blue-600 text-white text-[10px] font-extrabold px-2.5 py-1 rounded-md tracking-wider uppercase">
                                JADUAL KURSUS
                            </span>
                        </div>
                        <div class="pt-4 pb-2">
                            <div class="flex items-center gap-2 text-xs text-slate-400 mb-2">
                                <i class="fa-regular fa-calendar"></i>
                                <span>8 Mac 2025 • Institut Latihan Islam Malaysia</span>
                            </div>
                            <h3 class="text-base font-extrabold text-slate-900 leading-snug mb-2 group-hover:text-blue-600 transition-colors">
                                Pembukaan Pendaftaran Kursus Pra-Perkahwinan Modul MBKP Sesi April & Mei 2025
                            </h3>
                            <p class="text-xs text-slate-500 leading-relaxed font-normal">
                                Calon pengantin boleh membuat tempahan slot kursus di pusat bertauliah di seluruh cawangan Wilayah Persekutuan dan Selangor bagi mengelakkan kesesakan slot cuti umum.
                            </p>
                        </div>
                    </div>
                </div>

                <!-- News 3 -->
                <div onclick="openModal('modalNews3')" class="bg-white rounded-3xl overflow-hidden flex flex-col group cursor-pointer transition-all duration-200 hover:-translate-y-1">
                    <div>
                        <div class="relative h-48 w-full overflow-hidden bg-slate-100 rounded-2xl">
                            <img src="https://images.unsplash.com/photo-1554224155-6726b3ff858f?auto=format&fit=crop&w=800&q=80" alt="Kad Nikah Pintar" class="w-full h-full object-cover group-hover:scale-105 transition-transform duration-300">
                            <span class="absolute top-3 left-3 bg-purple-600 text-white text-[10px] font-extrabold px-2.5 py-1 rounded-md tracking-wider uppercase">
                                TEKNOLOGI GOV
                            </span>
                        </div>
                        <div class="pt-4 pb-2">
                            <div class="flex items-center gap-2 text-xs text-slate-400 mb-2">
                                <i class="fa-regular fa-calendar"></i>
                                <span>1 Mac 2025 • Bahagian Hal Ehwal Digital</span>
                            </div>
                            <h3 class="text-base font-extrabold text-slate-900 leading-snug mb-2 group-hover:text-blue-600 transition-colors">
                                Pengenalan Kad Perakuan Nikah Pintar dengan Pengesahan Kriptografi Bersepadu
                            </h3>
                            <p class="text-xs text-slate-500 leading-relaxed font-normal">
                                Semua pasangan yang mendaftarkan pernikahan mulai suku kedua 2025 akan menerima Kad Pintar bersama Sijil Fizikal yang boleh disahkan kesahihannya serta-merta melalui kod QR.
                            </p>
                        </div>
                    </div>
                </div>

            </div>
        </div>
    </section>


    <!-- ========================================== -->
    <!-- 9. FAQ & MEJA BANTUAN SOKONGAN             -->
    <!-- ========================================== -->
    <section class="w-full bg-[#f8fafc] py-16 border-t border-slate-200/70" id="soalan-lazim">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            
            <div class="grid grid-cols-1 lg:grid-cols-12 gap-10 lg:gap-12 items-start">
                
                <!-- Left Column: FAQ Accordion -->
                <div class="lg:col-span-7">
                    <div class="flex items-center gap-2 text-blue-600 text-xs font-bold uppercase tracking-wider mb-2">
                        <span class="w-1.5 h-1.5 rounded-full bg-blue-600"></span>
                        <span>Pusat Rujukan Rakyat</span>
                    </div>

                    <h2 class="text-3xl font-extrabold text-slate-900 tracking-tight mb-2">
                        Soalan Lazim Mengenai Permohonan Nikah
                    </h2>
                    <p class="text-xs sm:text-sm text-slate-500 mb-8 font-normal">
                        Jawapan ringkas kepada persoalan perundangan dan prosedur lazim bakal pengantin.
                    </p>

                    <!-- Accordions List -->
                    <div class="space-y-3.5" id="faqAccordionGroup">
                        
                        <!-- Accordion 1 (Active by default) -->
                        <div class="bg-white rounded-2xl border border-slate-200 shadow-2xs overflow-hidden transition-all duration-200">
                            <button type="button" onclick="toggleFaq('faq1')" class="w-full p-5 text-left font-bold text-slate-900 text-xs sm:text-sm flex items-center justify-between gap-3 hover:text-blue-600">
                                <span>Berapa lamakah tempoh sah laku bagi Ujian Saringan HIV dan Sijil Kursus Kahwin?</span>
                                <i id="faq1-icon" class="fa-solid fa-chevron-up text-xs text-slate-400 transition-transform"></i>
                            </button>
                            <div id="faq1-body" class="px-5 pb-5 pt-0 text-xs text-slate-600 leading-relaxed font-normal border-t border-slate-100">
                                <p class="pt-3">
                                    Ujian Saringan HIV pra-perkahwinan hanya sah selama <strong>enam (6) bulan</strong> dari tarikh ujian dijalankan di Klinik Kesihatan Kerajaan. Manakala Sijil Kursus Pra-Perkahwinan Islam (MBKP) sah laku <strong>seumur hidup</strong> dan diiktiraf di seluruh negeri di Malaysia.
                                </p>
                            </div>
                        </div>

                        <!-- Accordion 2 -->
                        <div class="bg-white rounded-2xl border border-slate-200 shadow-2xs overflow-hidden transition-all duration-200">
                            <button type="button" onclick="toggleFaq('faq2')" class="w-full p-5 text-left font-bold text-slate-900 text-xs sm:text-sm flex items-center justify-between gap-3 hover:text-blue-600">
                                <span>Bagaimanakah prosedur sekiranya pasangan berasal dari negeri berbeza?</span>
                                <i id="faq2-icon" class="fa-solid fa-chevron-down text-xs text-slate-400 transition-transform"></i>
                            </button>
                            <div id="faq2-body" class="px-5 pb-5 pt-0 text-xs text-slate-600 leading-relaxed font-normal border-t border-slate-100 hidden">
                                <p class="pt-3">
                                    Pemohon lelaki perlu memulakan permohonan terlebih dahulu di kariah tempat mastautinnya. Setelah lulus dan memperoleh Surat Kebenaran Berkahwin (Borang 2B) daripada Pejabat Agama Islam Daerahnya, salinan dokumen diserahkan kepada pihak perempuan untuk melengkapkan permohonan kebenaran nikah di negeri pihak perempuan.
                                </p>
                            </div>
                        </div>

                        <!-- Accordion 3 -->
                        <div class="bg-white rounded-2xl border border-slate-200 shadow-2xs overflow-hidden transition-all duration-200">
                            <button type="button" onclick="toggleFaq('faq3')" class="w-full p-5 text-left font-bold text-slate-900 text-xs sm:text-sm flex items-center justify-between gap-3 hover:text-blue-600">
                                <span>Apakah tindakan jika bapa kandung (Wali Mujbir) telah meninggal dunia?</span>
                                <i id="faq3-icon" class="fa-solid fa-chevron-down text-xs text-slate-400 transition-transform"></i>
                            </button>
                            <div id="faq3-body" class="px-5 pb-5 pt-0 text-xs text-slate-600 leading-relaxed font-normal border-t border-slate-100 hidden">
                                <p class="pt-3">
                                    Hak perwalian akan berpindah mengikut tertib susunan wali nasab yang sah (contoh: datuk sebelah bapa, saudara lelaki seibu sebapa, saudara lelaki sebapa). Salinan Sijil Kematian bapa kandung wajib disertakan. Sekiranya tiada mana-mana wali nasab yang layak, permohonan kebenaran berwali hakim perlu difailkan di Mahkamah Syariah.
                                </p>
                            </div>
                        </div>

                        <!-- Accordion 4 -->
                        <div class="bg-white rounded-2xl border border-slate-200 shadow-2xs overflow-hidden transition-all duration-200">
                            <button type="button" onclick="toggleFaq('faq4')" class="w-full p-5 text-left font-bold text-slate-900 text-xs sm:text-sm flex items-center justify-between gap-3 hover:text-blue-600">
                                <span>Berapa awal borang permohonan kebenaran nikah boleh dihantar?</span>
                                <i id="faq4-icon" class="fa-solid fa-chevron-down text-xs text-slate-400 transition-transform"></i>
                            </button>
                            <div id="faq4-body" class="px-5 pb-5 pt-0 text-xs text-slate-600 leading-relaxed font-normal border-t border-slate-100 hidden">
                                <p class="pt-3">
                                    Permohonan boleh diisi secara dalam talian seawal <strong>90 hari</strong> dan selewat-lewatnya <strong>14 hari</strong> (permohonan satu negeri) atau <strong>21 hari</strong> (permohonan merentas negeri) sebelum tarikh cadangan majlis akad nikah dilangsungkan.
                                </p>
                            </div>
                        </div>

                    </div>
                </div>

                <!-- Right Column: Meja Bantuan & Talian Sokongan Card -->
                <div class="lg:col-span-5">
                    <div class="bg-white rounded-3xl p-6 sm:p-7 border border-slate-200/80 shadow-[0_4px_25px_rgba(0,0,0,0.04)]">
                        
                        <!-- Header -->
                        <div class="flex items-start gap-3.5 mb-6">
                            <div class="w-10 h-10 rounded-2xl bg-blue-50 border border-blue-100 flex items-center justify-center text-blue-600 text-lg shrink-0">
                                <i class="fa-solid fa-headset"></i>
                            </div>
                            <div>
                                <h3 class="text-base font-extrabold text-slate-900 leading-tight">
                                    Meja Bantuan & Talian Sokongan
                                </h3>
                                <p class="text-xs text-slate-500 mt-1 font-normal leading-relaxed">
                                    Pegawai Khidmat Pelanggan sedia membantu anda bagi isu teknikal sistem MyNikah dan pertanyaan dokumentasi.
                                </p>
                            </div>
                        </div>

                        <!-- 3 Contact Methods -->
                        <div class="space-y-3">
                            
                            <!-- Phone -->
                            <div class="p-3.5 rounded-2xl bg-[#f8fafc] border border-slate-100 flex items-center justify-between">
                                <div>
                                    <span class="text-[11px] text-slate-400 block font-medium">Talian Bebas Tol Pusat:</span>
                                    <strong class="text-sm font-extrabold text-slate-900">03-8886 4000 (Talian Hotline)</strong>
                                </div>
                                <div class="w-10 h-10 rounded-xl bg-slate-900 text-white flex items-center justify-center shrink-0 shadow-xs">
                                    <i class="fa-solid fa-phone text-xs"></i>
                                </div>
                            </div>

                            <!-- Email -->
                            <div class="p-3.5 rounded-2xl bg-[#f8fafc] border border-slate-100 flex items-center justify-between">
                                <div>
                                    <span class="text-[11px] text-slate-400 block font-medium">Emel Rasmi Pertanyaan:</span>
                                    <strong class="text-sm font-extrabold text-slate-900">bantuan@mynikah.gov.my</strong>
                                </div>
                                <div class="w-10 h-10 rounded-xl bg-slate-100 text-slate-600 flex items-center justify-center shrink-0">
                                    <i class="fa-regular fa-envelope text-sm"></i>
                                </div>
                            </div>

                        </div>

                        <!-- Office Hours note -->
                        <div class="flex items-center gap-1.5 text-[11px] text-slate-400 mt-4 mb-5">
                            <i class="fa-regular fa-clock text-blue-500"></i>
                            <span>Isnin-Jumaat (Kecuali Cuti Umum), 8:00 Pagi - 5:00 Petang.</span>
                        </div>

                        <!-- Cari Pejabat Agama Islam Daerah (PAID) Banner -->
                        <div class="bg-[#0f172a] rounded-2xl p-4 flex items-center justify-between gap-3 text-white shadow-sm">
                            <div>
                                <div class="text-[10px] font-bold text-slate-400 uppercase tracking-wider">DIREKTORI JABATAN</div>
                                <div class="text-xs sm:text-sm font-bold text-white mt-0.5">Cari Pejabat Agama Islam Daerah (PAID) Terdekat</div>
                            </div>
                            <button type="button" onclick="openModal('modalDirektori')" class="bg-blue-600 hover:bg-blue-700 text-white font-bold text-xs px-4 py-2.5 rounded-xl shrink-0 transition shadow-xs active:scale-95">
                                Cari Pejabat
                            </button>
                        </div>

                    </div>
                </div>

            </div>

        </div>
    </section>


    <!-- ========================================== -->
    <!-- 6. FOOTER                                  -->
    <!-- ========================================== -->
    <footer class="w-full bg-[#0a1628] text-slate-400 text-xs border-t border-slate-800">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-10">
            <div class="grid grid-cols-1 md:grid-cols-4 gap-8 mb-8">
                
                <!-- Col 1: Portal Info -->
                <div class="md:col-span-2 space-y-4">
                    <a href="index.php" class="inline-block group" title="MyNikah • Portal Hal Ehwal Perkahwinan Islam Malaysia">
                        <img src="images/MyNikahLogo2.png" alt="MyNikah • Malaysia" class="h-14 sm:h-16 w-auto object-contain group-hover:opacity-95 transition-opacity">
                    </a>
                    <p class="text-slate-400 leading-relaxed pr-6 text-xs">
                        Portal Hal Ehwal Perkahwinan Islam Malaysia merupakan inisiatif dalam memartabatkan tadbir urus digital institusi kekeluargaan Islam, memudah cara urusan bakal pengantin dan memelihara rekod sah mengikut Undang-Undang Keluarga Islam.
                    </p>
                    <div class="text-[11px] text-slate-500 pt-2">
                        Kelolaan bersama Jabatan Kemajuan Islam Malaysia (JAKIM) & Jabatan Agama Islam Negeri (JAIN / JAWI / JAIS).
                    </div>
                </div>

                <!-- Col 2: Pautan Pantas -->
                <div>
                    <h5 class="font-bold text-white uppercase tracking-wider text-[11px] mb-3">Pautan Pantas</h5>
                    <ul class="space-y-2 text-xs">
                        <li><a href="index.php" class="hover:text-blue-400 transition">Laman Utama</a></li>
                        <li><a href="javascript:void(0)" onclick="openModal('modalPermohonan')" class="hover:text-blue-400 transition">Borang Permohonan Nikah</a></li>
                        <li><a href="#semakan-card" class="hover:text-blue-400 transition">Semakan Status Kelulusan</a></li>
                        <li><a href="javascript:void(0)" onclick="openModal('modalKursus')" class="hover:text-blue-400 transition">Modul Kursus Pra-Perkahwinan</a></li>
                        <li><a href="javascript:void(0)" onclick="openModal('modalHIV')" class="hover:text-blue-400 transition">Borang Ujian Saringan HIV</a></li>
                    </ul>
                </div>

                <!-- Col 3: Hubungi Kami -->
                <div>
                    <h5 class="font-bold text-white uppercase tracking-wider text-[11px] mb-3">Bantuan & Kaunter</h5>
                    <ul class="space-y-2 text-xs">
                        <li class="flex items-start gap-2">
                            <i class="fa-solid fa-location-dot text-blue-500 mt-1"></i>
                            <span>Kompleks Islam Putrajaya, Blok D, Presint 3, 62675 Putrajaya</span>
                        </li>
                        <li class="flex items-center gap-2">
                            <i class="fa-solid fa-phone text-blue-500"></i>
                            <span>03-8886 4000 (Talian Hotline)</span>
                        </li>
                        <li class="flex items-center gap-2">
                            <i class="fa-solid fa-envelope text-blue-500"></i>
                            <span>bantuan@mynikah.gov.my</span>
                        </li>
                    </ul>
                </div>

            </div>

            <!-- Bottom Copyright -->
            <div class="pt-6 border-t border-slate-800/80 flex flex-col sm:flex-row items-center justify-between gap-3 text-[11px] text-slate-500">
                <p>&copy; <?= date('Y') ?> Hak Cipta Terpelihara Kerajaan Malaysia • MyNikah Sistem Pengurusan Perkahwinan Islam Digital.</p>
                <div class="flex items-center gap-4">
                    <a href="#" class="hover:text-slate-300 transition">Dasar Privasi</a>
                    <span>•</span>
                    <a href="#" class="hover:text-slate-300 transition">Dasar Keselamatan</a>
                    <span>•</span>
                    <a href="#" class="hover:text-slate-300 transition">Penafian</a>
                </div>
            </div>
        </div>
    </footer>


    <!-- ========================================== -->
    <!-- MODALS (INTERACTIVE DIALOGS)               -->
    <!-- ========================================== -->

    <!-- 1. Modal Log Masuk -->
    <div id="modalLogin" class="fixed inset-0 bg-slate-900/60 backdrop-blur-xs z-50 hidden flex items-center justify-center p-4">
        <div class="bg-white rounded-3xl max-w-md w-full p-6 sm:p-8 shadow-2xl relative animate-scale-up">
            <button onclick="closeModal('modalLogin')" class="absolute top-5 right-5 text-slate-400 hover:text-slate-700 text-lg p-1">
                <i class="fa-solid fa-xmark"></i>
            </button>
            <div class="text-center mb-6">
                <div class="w-12 h-12 bg-blue-100 text-blue-600 rounded-2xl flex items-center justify-center mx-auto text-xl mb-3">
                    <i class="fa-solid fa-fingerprint"></i>
                </div>
                <h3 class="text-xl font-bold text-slate-900">Log Masuk MyNikah</h3>
                <p class="text-xs text-slate-500 mt-1">Sila pilih peranan anda untuk mengakses portal</p>
            </div>

            <!-- Tab Switcher -->
            <div class="grid grid-cols-2 gap-2 p-1 bg-slate-100 rounded-xl mb-5 text-xs font-bold text-center">
                <button type="button" onclick="switchLoginTab('pemohon')" id="tabPemohon" class="py-2 rounded-lg bg-white text-blue-600 shadow-2xs">Pemohon Awam</button>
                <button type="button" onclick="switchLoginTab('pegawai')" id="tabPegawai" class="py-2 rounded-lg text-slate-600 hover:text-slate-900">Pegawai JAIN</button>
            </div>

            <!-- Form Pemohon -->
            <form id="formPemohon" onsubmit="event.preventDefault(); alert('Log masuk berjaya disimulasi!'); closeModal('modalLogin');" class="space-y-4 text-xs">
                <div>
                    <label class="block font-bold text-slate-700 mb-1">Nombor Kad Pengenalan (MyKad):</label>
                    <input type="text" placeholder="Contoh: 980415105213" required class="w-full bg-slate-50 border border-slate-200 rounded-xl p-3 outline-none focus:border-blue-600 focus:bg-white">
                </div>
                <div>
                    <label class="block font-bold text-slate-700 mb-1">Kata Laluan:</label>
                    <input type="password" placeholder="••••••••" required class="w-full bg-slate-50 border border-slate-200 rounded-xl p-3 outline-none focus:border-blue-600 focus:bg-white">
                </div>
                <button type="submit" class="w-full bg-blue-600 hover:bg-blue-700 text-white font-bold py-3 rounded-xl shadow-md transition">
                    Log Masuk Sebagai Pemohon
                </button>
            </form>

            <!-- Form Pegawai -->
            <form id="formPegawai" onsubmit="event.preventDefault(); alert('Portal Pegawai: Pengesahan identiti dua faktor dihantar.'); closeModal('modalLogin');" class="space-y-4 text-xs hidden">
                <div>
                    <label class="block font-bold text-slate-700 mb-1">ID Pengguna Pegawai:</label>
                    <input type="text" placeholder="Contoh: JAWI_PEG_044" required class="w-full bg-slate-50 border border-slate-200 rounded-xl p-3 outline-none focus:border-blue-600 focus:bg-white">
                </div>
                <div>
                    <label class="block font-bold text-slate-700 mb-1">Kata Laluan Pegawai:</label>
                    <input type="password" placeholder="••••••••" required class="w-full bg-slate-50 border border-slate-200 rounded-xl p-3 outline-none focus:border-blue-600 focus:bg-white">
                </div>
                <button type="submit" class="w-full bg-slate-900 hover:bg-slate-800 text-white font-bold py-3 rounded-xl shadow-md transition">
                    Log Masuk Portal Rasmi Pegawai
                </button>
            </form>

            <div class="mt-5 text-center text-xs text-slate-500">
                Belum mempunyai akaun? <a href="daftar.php" class="text-blue-600 font-bold hover:underline">Daftar Akaun Baharu</a>
            </div>
        </div>
    </div>

    <!-- 2. Modal Permohonan Baharu -->
    <div id="modalPermohonan" class="fixed inset-0 bg-slate-900/60 backdrop-blur-xs z-50 hidden flex items-center justify-center p-4">
        <div class="bg-white rounded-3xl max-w-md w-full p-6 sm:p-8 shadow-2xl relative animate-scale-up">
            <button onclick="closeModal('modalPermohonan')" class="absolute top-5 right-5 text-slate-400 hover:text-slate-700 text-lg p-1">
                <i class="fa-solid fa-xmark"></i>
            </button>
            <div class="text-center mb-6">
                <div class="w-12 h-12 bg-blue-100 text-blue-600 rounded-2xl flex items-center justify-center mx-auto text-xl mb-3">
                    <i class="fa-solid fa-pen-nib"></i>
                </div>
                <h3 class="text-xl font-bold text-slate-900">Hantar Permohonan Baharu</h3>
                <p class="text-xs text-slate-500 mt-1">Borang permohonan kebenaran berkahwin secara dalam talian</p>
            </div>

            <div class="space-y-4">
                <a href="applicationForm.php" class="flex items-center gap-3.5 p-4 rounded-2xl border border-blue-500 bg-blue-50/40 hover:bg-blue-50 transition group shadow-2xs">
                    <div class="w-11 h-11 rounded-xl bg-blue-600 text-white flex items-center justify-center font-bold text-base shadow-sm shrink-0 group-hover:scale-105 transition-transform">
                        <i class="fa-solid fa-file-signature"></i>
                    </div>
                    <div class="flex-1">
                        <h4 class="text-sm font-bold text-slate-900 group-hover:text-blue-600">Borang Permohonan Perkahwinan</h4>
                        <p class="text-xs text-slate-500">Borang pendaftaran perkahwinan bersepadu (Lelaki & Perempuan)</p>
                    </div>
                    <i class="fa-solid fa-chevron-right text-xs text-blue-600 group-hover:translate-x-0.5 transition-transform"></i>
                </a>

                <div class="pt-2">
                    <a href="applicationForm.php" class="w-full bg-blue-600 hover:bg-blue-700 text-white font-bold text-xs py-3.5 px-4 rounded-xl shadow-md transition flex items-center justify-center gap-2">
                        <span>Buka Borang Permohonan</span>
                        <i class="fa-solid fa-arrow-right text-xs"></i>
                    </a>
                </div>
            </div>
        </div>
    </div>
        </div>
    </div>

    <!-- 3. Modal Lupa Nombor Rujukan -->
    <div id="modalLupaRujukan" class="fixed inset-0 bg-slate-900/60 backdrop-blur-xs z-50 hidden flex items-center justify-center p-4">
        <div class="bg-white rounded-3xl max-w-md w-full p-6 sm:p-8 shadow-2xl relative">
            <button onclick="closeModal('modalLupaRujukan')" class="absolute top-5 right-5 text-slate-400 hover:text-slate-700 text-lg p-1">
                <i class="fa-solid fa-xmark"></i>
            </button>
            <div class="text-center mb-5">
                <div class="w-12 h-12 bg-amber-100 text-amber-600 rounded-2xl flex items-center justify-center mx-auto text-xl mb-3">
                    <i class="fa-solid fa-key"></i>
                </div>
                <h3 class="text-xl font-bold text-slate-900">Dapatkan Semula No. Rujukan</h3>
                <p class="text-xs text-slate-500 mt-1">Kod rujukan akan dihantar melalui SMS & Emel berdaftar</p>
            </div>
            <form onsubmit="event.preventDefault(); alert('Nombor rujukan telah dihantar ke emel berdaftar anda.'); closeModal('modalLupaRujukan');" class="space-y-4 text-xs">
                <div>
                    <label class="block font-bold text-slate-700 mb-1">Nombor MyKad Pemohon:</label>
                    <input type="text" placeholder="Contoh: 980415105213" required class="w-full bg-slate-50 border border-slate-200 rounded-xl p-3 outline-none focus:border-blue-600 focus:bg-white">
                </div>
                <div>
                    <label class="block font-bold text-slate-700 mb-1">Alamat Emel Semasa Permohonan:</label>
                    <input type="email" placeholder="contoh@gmail.com" required class="w-full bg-slate-50 border border-slate-200 rounded-xl p-3 outline-none focus:border-blue-600 focus:bg-white">
                </div>
                <button type="submit" class="w-full bg-blue-600 hover:bg-blue-700 text-white font-bold py-3 rounded-xl shadow-md transition">
                    Hantar Pautan Pemulihan
                </button>
            </form>
        </div>
    </div>

    <!-- 4. Modal Panduan & Lain-lain (Kursus / Direktori / Bantuan) -->
    <div id="modalInfo" class="fixed inset-0 bg-slate-900/60 backdrop-blur-xs z-50 hidden flex items-center justify-center p-4">
        <div class="bg-white rounded-3xl max-w-lg w-full p-6 sm:p-8 shadow-2xl relative">
            <button onclick="closeModal('modalInfo')" class="absolute top-5 right-5 text-slate-400 hover:text-slate-700 text-lg p-1">
                <i class="fa-solid fa-xmark"></i>
            </button>
            <div id="modalInfoContent" class="space-y-4 text-slate-700 text-xs">
                <!-- Dynamically filled -->
            </div>
        </div>
    </div>


    <!-- ========================================== -->
    <!-- JAVASCRIPT CONTROLLERS                     -->
    <!-- ========================================== -->
    <script>
        // Modal Handlers
        function openModal(id) {
            const el = document.getElementById(id);
            if (el) el.classList.remove('hidden');
        }

        function closeModal(id) {
            const el = document.getElementById(id);
            if (el) el.classList.add('hidden');
        }

        // Close on escape key
        document.addEventListener('keydown', (e) => {
            if (e.key === 'Escape') {
                ['modalLogin', 'modalPermohonan', 'modalLupaRujukan', 'modalInfo'].forEach(closeModal);
            }
        });

        // Toggle Mobile Navigation Menu
        function toggleMobileNav() {
            const menu = document.getElementById('mobileNavMenu');
            menu.classList.toggle('hidden');
        }

        // Switch Tabs in Login Modal
        function switchLoginTab(tab) {
            const formPemohon = document.getElementById('formPemohon');
            const formPegawai = document.getElementById('formPegawai');
            const tabPemohon = document.getElementById('tabPemohon');
            const tabPegawai = document.getElementById('tabPegawai');

            if (tab === 'pemohon') {
                formPemohon.classList.remove('hidden');
                formPegawai.classList.add('hidden');
                tabPemohon.className = 'py-2 rounded-lg bg-white text-blue-600 shadow-2xs font-bold';
                tabPegawai.className = 'py-2 rounded-lg text-slate-600 hover:text-slate-900 font-bold';
            } else {
                formPemohon.classList.add('hidden');
                formPegawai.classList.remove('hidden');
                tabPegawai.className = 'py-2 rounded-lg bg-white text-blue-600 shadow-2xs font-bold';
                tabPemohon.className = 'py-2 rounded-lg text-slate-600 hover:text-slate-900 font-bold';
            }
        }

        // Font Size Adjuster for Accessibility
        let baseFontSize = 100;
        function adjustFontSize(delta) {
            baseFontSize += delta * 5;
            if (baseFontSize < 85) baseFontSize = 85;
            if (baseFontSize > 130) baseFontSize = 130;
            document.documentElement.style.fontSize = baseFontSize + '%';
        }

        // High Contrast Toggle
        let isContrast = false;
        function toggleContrast() {
            isContrast = !isContrast;
            if (isContrast) {
                document.documentElement.classList.add('contrast-125');
                document.body.classList.add('invert-[0.05]');
            } else {
                document.documentElement.classList.remove('contrast-125');
                document.body.classList.remove('invert-[0.05]');
            }
        }

        // Language Switcher (Mockup)
        function setLang(lang) {
            document.getElementById('currentLangLabel').textContent = lang;
            if (lang === 'EN') {
                alert('English language mode activated for MyNikah Portal.');
            } else {
                alert('Mod Bahasa Melayu diaktifkan.');
            }
        }

        // Quick helpers for Info Modals
        function modalKursus() {
            document.getElementById('modalInfoContent').innerHTML = `
                <div class="text-center mb-4">
                    <div class="w-12 h-12 bg-emerald-100 text-emerald-600 rounded-2xl flex items-center justify-center mx-auto text-xl mb-2">
                        <i class="fa-solid fa-graduation-cap"></i>
                    </div>
                    <h3 class="text-lg font-bold text-slate-900">Modul Bersepadu Kursus Pra-Perkahwinan (MBKP)</h3>
                    <p class="text-xs text-slate-500">Silibus Standard Kebangsaan JAKIM</p>
                </div>
                <div class="space-y-3 bg-slate-50 p-4 rounded-2xl border border-slate-200">
                    <p><strong>Syarat Kehadiran:</strong> Wajib dihadiri oleh bakal pengantin beragama Islam yang belum pernah berkahwin.</p>
                    <p><strong>Tempoh Sah Sijil:</strong> Sijil MBKP sah seumur hidup dan diiktiraf di seluruh Malaysia.</p>
                    <p><strong>Yuran Rasmi:</strong> Maksimum RM120 mengikut kadar ketetapan JAIN negeri masing-masing.</p>
                </div>
                <button onclick="closeModal('modalInfo')" class="w-full bg-blue-600 text-white font-bold py-2.5 rounded-xl mt-4">Tutup</button>
            `;
            openModal('modalInfo');
        }

        function modalPanduan() {
            document.getElementById('modalInfoContent').innerHTML = `
                <div class="text-center mb-4">
                    <div class="w-12 h-12 bg-blue-100 text-blue-600 rounded-2xl flex items-center justify-center mx-auto text-xl mb-2">
                        <i class="fa-solid fa-book-open"></i>
                    </div>
                    <h3 class="text-lg font-bold text-slate-900">Bantuan Panduan Nikah 2025</h3>
                    <p class="text-xs text-slate-500">Langkah-langkah Prosedur Berkahwin</p>
                </div>
                <ol class="list-decimal list-inside space-y-2.5 bg-slate-50 p-4 rounded-2xl border border-slate-200 text-slate-700">
                    <li><strong>Langkah 1:</strong> Hadir Kursus MBKP & peroleh Sijil Kursus.</li>
                    <li><strong>Langkah 2:</strong> Jalani Ujian Saringan HIV di Klinik Kesihatan Kerajaan.</li>
                    <li><strong>Langkah 3:</strong> Isi Borang Permohonan Online (Lelaki dahulu, kemudian Perempuan).</li>
                    <li><strong>Langkah 4:</strong> Dapatkan Pengesahan Penolong Pendaftar Nikah (Jurunikah / Imam Kariah).</li>
                    <li><strong>Langkah 5:</strong> Hantar dokumen ke Pejabat Agama Islam Daerah (PAID) untuk Kelulusan & Surat Kebenaran.</li>
                </ol>
                <button onclick="closeModal('modalInfo')" class="w-full bg-blue-600 text-white font-bold py-2.5 rounded-xl mt-4">Faham & Tutup</button>
            `;
            openModal('modalInfo');
        }

        function modalDirektori() {
            document.getElementById('modalInfoContent').innerHTML = `
                <div class="text-center mb-4">
                    <div class="w-12 h-12 bg-indigo-100 text-indigo-600 rounded-2xl flex items-center justify-center mx-auto text-xl mb-2">
                        <i class="fa-solid fa-building-columns"></i>
                    </div>
                    <h3 class="text-lg font-bold text-slate-900">Direktori Jabatan Agama Islam Negeri</h3>
                    <p class="text-xs text-slate-500">Hubungi Pejabat Agama Berdekatan</p>
                </div>
                <div class="space-y-2.5 max-h-60 overflow-y-auto pr-1">
                    <div class="p-3 bg-slate-50 rounded-xl border border-slate-200">
                        <strong class="text-slate-800">JAWI (Wilayah Persekutuan KL / Putrajaya / Labuan)</strong>
                        <p class="text-slate-500 text-[11px]">Tel: 03-2274 9333 | Emel: info@jawi.gov.my</p>
                    </div>
                    <div class="p-3 bg-slate-50 rounded-xl border border-slate-200">
                        <strong class="text-slate-800">JAIS (Jabatan Agama Islam Selangor)</strong>
                        <p class="text-slate-500 text-[11px]">Tel: 03-5514 3600 | Emel: info@jais.gov.my</p>
                    </div>
                    <div class="p-3 bg-slate-50 rounded-xl border border-slate-200">
                        <strong class="text-slate-800">JAINJ (Jabatan Agama Islam Negeri Johor)</strong>
                        <p class="text-slate-500 text-[11px]">Tel: 07-223 9012 | Emel: info@jainj.gov.my</p>
                    </div>
                </div>
                <button onclick="closeModal('modalInfo')" class="w-full bg-blue-600 text-white font-bold py-2.5 rounded-xl mt-4">Tutup</button>
            `;
            openModal('modalInfo');
        }

        function modalBantuan() {
            document.getElementById('modalInfoContent').innerHTML = `
                <div class="text-center mb-4">
                    <div class="w-12 h-12 bg-amber-100 text-amber-600 rounded-2xl flex items-center justify-center mx-auto text-xl mb-2">
                        <i class="fa-solid fa-headset"></i>
                    </div>
                    <h3 class="text-lg font-bold text-slate-900">Meja Bantuan MyNikah</h3>
                    <p class="text-xs text-slate-500">Bantuan Teknikal & Pertanyaan Umum</p>
                </div>
                <div class="p-4 bg-slate-50 rounded-2xl border border-slate-200 space-y-2 text-slate-700">
                    <p><i class="fa-solid fa-phone text-blue-600 mr-2"></i><strong>Talian Bebas Tol:</strong> 1-800-88-6964</p>
                    <p><i class="fa-solid fa-clock text-blue-600 mr-2"></i><strong>Waktu Operasi:</strong> Isnin - Jumaat (8.00 pagi - 4.30 petang)</p>
                    <p><i class="fa-solid fa-envelope text-blue-600 mr-2"></i><strong>Tiket Bantuan:</strong> support@mynikah.gov.my</p>
                </div>
                <button onclick="closeModal('modalInfo')" class="w-full bg-blue-600 text-white font-bold py-2.5 rounded-xl mt-4">Tutup</button>
            `;
            openModal('modalInfo');
        }

        function modalHIV() {
            document.getElementById('modalInfoContent').innerHTML = `
                <div class="text-center mb-4">
                    <div class="w-12 h-12 bg-purple-100 text-purple-600 rounded-2xl flex items-center justify-center mx-auto text-xl mb-2">
                        <i class="fa-solid fa-notes-medical"></i>
                    </div>
                    <h3 class="text-lg font-bold text-slate-900">Borang Ujian Saringan HIV Pra-Perkahwinan</h3>
                    <p class="text-xs text-slate-500">Borang Rasmi Kementerian Kesihatan Malaysia & JAKIM</p>
                </div>
                <div class="p-4 bg-slate-50 rounded-2xl border border-slate-200 text-slate-700 space-y-3">
                    <p>Sila muat turun dan cetak Borang Saringan HIV sebelum hadir ke mana-mana Klinik Kesihatan Kerajaan (KKM).</p>
                    <div class="p-3 bg-white rounded-xl border border-purple-200 flex items-center justify-between">
                        <div>
                            <p class="font-bold text-slate-800">BorangHIV_KKM_JAKIM.pdf</p>
                            <span class="text-[10px] text-slate-400">PDF Document (132 KB)</span>
                        </div>
                        <a href="javascript:void(0)" onclick="alert('Memuat turun Borang Saringan HIV');" class="px-3 py-1.5 bg-purple-600 text-white rounded-lg font-bold text-xs hover:bg-purple-700 transition">
                            <i class="fa-solid fa-download mr-1"></i> Muat Turun
                        </a>
                    </div>
                </div>
                <button onclick="closeModal('modalInfo')" class="w-full bg-slate-800 text-white font-bold py-2.5 rounded-xl mt-4">Tutup</button>
            `;
            openModal('modalInfo');
        }

        // FAQ Accordion Handler
        function toggleFaq(id) {
            const body = document.getElementById(id + '-body');
            const icon = document.getElementById(id + '-icon');
            
            // Check if currently open
            const isHidden = body.classList.contains('hidden');
            
            // Optional: close other FAQs or keep independent
            ['faq1', 'faq2', 'faq3', 'faq4'].forEach((item) => {
                const otherBody = document.getElementById(item + '-body');
                const otherIcon = document.getElementById(item + '-icon');
                if (otherBody && otherIcon) {
                    otherBody.classList.add('hidden');
                    otherIcon.className = 'fa-solid fa-chevron-down text-xs text-slate-400 transition-transform';
                }
            });

            if (isHidden) {
                body.classList.remove('hidden');
                icon.className = 'fa-solid fa-chevron-up text-xs text-blue-600 transition-transform';
            }
        }

        // Additional Modals for Core Services & News
        function modalModul() {
            document.getElementById('modalInfoContent').innerHTML = `
                <div class="text-center mb-4">
                    <div class="w-12 h-12 bg-blue-100 text-blue-600 rounded-2xl flex items-center justify-center mx-auto text-xl mb-2">
                        <i class="fa-solid fa-cubes"></i>
                    </div>
                    <h3 class="text-lg font-bold text-slate-900">Direktori Modul & Perkhidmatan MyNikah</h3>
                    <p class="text-xs text-slate-500">Senarai Penuh Modul Bersepadu</p>
                </div>
                <div class="space-y-2 text-slate-700">
                    <div class="p-3 bg-slate-50 rounded-xl border border-slate-200">
                        <strong class="text-slate-900">Modul 1: Kebenaran Berkahwin (Borang 2A/2C)</strong>
                        <p class="text-slate-500 text-[11px]">Bagi warganegara Malaysia mengikut kariah mukim & merentas negeri.</p>
                    </div>
                    <div class="p-3 bg-slate-50 rounded-xl border border-slate-200">
                        <strong class="text-slate-900">Modul 2: Modul Pra-Perkahwinan Islam (MBKP)</strong>
                        <p class="text-slate-500 text-[11px]">Pentauliahan sijil kursus seumur hidup standard JAKIM.</p>
                    </div>
                    <div class="p-3 bg-slate-50 rounded-xl border border-slate-200">
                        <strong class="text-slate-900">Modul 3: Pendaftaran Nikah Luar Negara & Wali Hakim</strong>
                        <p class="text-slate-500 text-[11px]">Pengesahan konsulat kedutaan & perintah Mahkamah Syariah.</p>
                    </div>
                    <div class="p-3 bg-slate-50 rounded-xl border border-slate-200">
                        <strong class="text-slate-900">Modul 4: Pendaftaran Rujuk & Cerai (NCR)</strong>
                        <p class="text-slate-500 text-[11px]">Pengesahan status terkini daftar rekod perkahwinan negeri.</p>
                    </div>
                </div>
                <button onclick="closeModal('modalInfo')" class="w-full bg-blue-600 text-white font-bold py-2.5 rounded-xl mt-4">Tutup</button>
            `;
            openModal('modalInfo');
        }

        function modalNikahKhas() {
            document.getElementById('modalInfoContent').innerHTML = `
                <div class="text-center mb-4">
                    <div class="w-12 h-12 bg-teal-100 text-teal-600 rounded-2xl flex items-center justify-center mx-auto text-xl mb-2">
                        <i class="fa-solid fa-passport"></i>
                    </div>
                    <h3 class="text-lg font-bold text-slate-900">Nikah Luar Negara & Kes Khas</h3>
                    <p class="text-xs text-slate-500">Prosedur Pendaftaran Undang-Undang Keluarga Islam</p>
                </div>
                <div class="space-y-3 bg-slate-50 p-4 rounded-2xl border border-slate-200 text-slate-700">
                    <p><strong>Nikah Luar Negara:</strong> Wajib didaftarkan di Pejabat Agama Islam Negeri dalam tempoh 6 bulan selepas kembali ke Malaysia.</p>
                    <p><strong>Pengesahan Mahkamah:</strong> Perlu mendapatkan Perintah Pengesahan Nikah daripada Mahkamah Syariah terlebih dahulu sebelum Sijil Nikah Malaysia dikeluarkan.</p>
                    <p><strong>Wali Hakim / Mualaf:</strong> Perlu melalui sesi pengesahan susur galur wali nasab atau akuan memeluk Islam sebelum kebenaran nikah dikeluarkan.</p>
                </div>
                <button onclick="closeModal('modalInfo')" class="w-full bg-teal-600 text-white font-bold py-2.5 rounded-xl mt-4">Faham & Tutup</button>
            `;
            openModal('modalInfo');
        }

        function modalCeraiRujuk() {
            document.getElementById('modalInfoContent').innerHTML = `
                <div class="text-center mb-4">
                    <div class="w-12 h-12 bg-rose-100 text-rose-600 rounded-2xl flex items-center justify-center mx-auto text-xl mb-2">
                        <i class="fa-solid fa-scale-unbalanced-flip"></i>
                    </div>
                    <h3 class="text-lg font-bold text-slate-900">Pendaftaran Cerai & Rujuk (NCR)</h3>
                    <p class="text-xs text-slate-500">Sistem Pendaftaran Rekod Syariah</p>
                </div>
                <div class="space-y-3 bg-slate-50 p-4 rounded-2xl border border-slate-200 text-slate-700">
                    <p><strong>Pendaftaran Rujuk Semula:</strong> Hendaklah dibuat bersama pasangan di Pejabat Agama Islam Daerah dalam tempoh edah berkuatkuasa.</p>
                    <p><strong>Pengeluaran Surat Perakuan Cerai:</strong> Dikeluarkan selepas menerima Perintah Sah Perceraian daripada Mahkamah Rendah Syariah.</p>
                </div>
                <button onclick="closeModal('modalInfo')" class="w-full bg-rose-600 text-white font-bold py-2.5 rounded-xl mt-4">Tutup</button>
            `;
            openModal('modalInfo');
        }

        function modalNews1() {
            document.getElementById('modalInfoContent').innerHTML = `
                <div class="text-center mb-4">
                    <span class="bg-black text-white text-[10px] font-bold px-2.5 py-1 rounded">PEKELILING RASMI</span>
                    <h3 class="text-lg font-bold text-slate-900 mt-2">Kemas Kini Garis Panduan Pelaksanaan Majlis Akad Nikah Masjid Kariah 2025</h3>
                    <p class="text-xs text-slate-500">Dikeluarkan oleh JAKIM & JAIN (12 Mac 2025)</p>
                </div>
                <div class="space-y-3 text-slate-700 bg-slate-50 p-4 rounded-2xl border border-slate-200 text-xs leading-relaxed">
                    <p>1. Majlis akad nikah di premis masjid dibenarkan mengikut slot giliran yang telah disahkan oleh Pentadbir Masjid Kariah.</p>
                    <p>2. Kehadiran wali nasab yang sah bersama dua orang saksi lelaki beragama Islam adalah wajib semasa majlis akad.</p>
                    <p>3. Mas kahwin dan hantaran hendaklah disahkan sewaktu sesi temubual bersama jurunikah bertauliah.</p>
                </div>
                <button onclick="closeModal('modalInfo')" class="w-full bg-blue-600 text-white font-bold py-2.5 rounded-xl mt-4">Tutup</button>
            `;
            openModal('modalInfo');
        }

        function modalNews3() {
            document.getElementById('modalInfoContent').innerHTML = `
                <div class="text-center mb-4">
                    <span class="bg-purple-700 text-white text-[10px] font-bold px-2.5 py-1 rounded">TEKNOLOGI GOV</span>
                    <h3 class="text-lg font-bold text-slate-900 mt-2">Kad Perakuan Nikah Pintar dengan Pengesahan Kriptografi</h3>
                    <p class="text-xs text-slate-500">Bahagian Hal Ehwal Digital (1 Mac 2025)</p>
                </div>
                <div class="space-y-3 text-slate-700 bg-slate-50 p-4 rounded-2xl border border-slate-200 text-xs leading-relaxed">
                    <p>Ciri-ciri keselamatan Kad Perakuan Nikah Pintar baharu:</p>
                    <ul class="list-disc list-inside space-y-1">
                        <li>Kod QR Kriptografi Bersepadu yang disahkan oleh JAKIM.</li>
                        <li>Cip pintar nirsentuh (NFC) untuk semakan pantas pihak berkuasa.</li>
                        <li>Pautan terus ke Pangkalan Data Nikah Kebangsaan MyNikah.</li>
                    </ul>
                </div>
                <button onclick="closeModal('modalInfo')" class="w-full bg-purple-700 text-white font-bold py-2.5 rounded-xl mt-4">Tutup</button>
            `;
            openModal('modalInfo');
        }

        function modalSemakJurunikah() {
            document.getElementById('modalInfoContent').innerHTML = `
                <div class="text-center mb-4">
                    <div class="w-12 h-12 bg-blue-100 text-blue-600 rounded-2xl flex items-center justify-center mx-auto text-xl mb-2">
                        <i class="fa-solid fa-user-check"></i>
                    </div>
                    <h3 class="text-lg font-bold text-slate-900">Semakan Tauliah Jurunikah / Penolong Pendaftar</h3>
                    <p class="text-xs text-slate-500">Pangkalan Data Rasmi JAKIM & Jabatan Agama Islam Negeri</p>
                </div>
                <div class="space-y-3 text-xs">
                    <div>
                        <label class="block font-bold text-slate-700 mb-1">Nombor Kad Tauliah Jurunikah:</label>
                        <input type="text" placeholder="Contoh: TN-WPKL-2025-081" class="w-full bg-slate-50 border border-slate-200 rounded-xl p-3 outline-none focus:border-blue-600 focus:bg-white">
                    </div>
                    <button type="button" onclick="alert('Jurunikah disahkan bertauliah dan aktif di bawah JAWI Cawangan Putrajaya.'); closeModal('modalInfo');" class="w-full bg-blue-600 text-white font-bold py-3 rounded-xl shadow-md transition">
                        Sahkan Tauliah
                    </button>
                </div>
            `;
            openModal('modalInfo');
        }

        function modalWartaLengkap() {
            document.getElementById('modalInfoContent').innerHTML = `
                <div class="text-center mb-4">
                    <div class="w-12 h-12 bg-slate-100 text-slate-800 rounded-2xl flex items-center justify-center mx-auto text-xl mb-2">
                        <i class="fa-solid fa-newspaper"></i>
                    </div>
                    <h3 class="text-lg font-bold text-slate-900">Arkib Pengumuman & Pekeliling MyNikah</h3>
                    <p class="text-xs text-slate-500">Semua warta perundangan dan garis panduan perkahwinan</p>
                </div>
                <div class="space-y-2 text-xs text-slate-700 max-h-60 overflow-y-auto pr-1">
                    <div class="p-3 bg-slate-50 rounded-xl border border-slate-200">
                        <span class="text-[10px] text-blue-600 font-bold block">12 Mac 2025</span>
                        <strong class="text-slate-900">Kemas Kini Garis Panduan Pelaksanaan Majlis Akad Nikah 2025</strong>
                    </div>
                    <div class="p-3 bg-slate-50 rounded-xl border border-slate-200">
                        <span class="text-[10px] text-blue-600 font-bold block">8 Mac 2025</span>
                        <strong class="text-slate-900">Pendaftaran Modul Kursus MBKP Sesi April & Mei 2025</strong>
                    </div>
                    <div class="p-3 bg-slate-50 rounded-xl border border-slate-200">
                        <span class="text-[10px] text-blue-600 font-bold block">1 Mac 2025</span>
                        <strong class="text-slate-900">Pengenalan Kad Perakuan Nikah Pintar dengan QR Kriptografi</strong>
                    </div>
                </div>
                <button onclick="closeModal('modalInfo')" class="w-full bg-slate-900 text-white font-bold py-2.5 rounded-xl mt-4">Tutup</button>
            `;
            openModal('modalInfo');
        }

        // Bridge modal triggers
        window.openModal = function(id) {
            if (id === 'modalKursus') modalKursus();
            else if (id === 'modalPanduan') modalPanduan();
            else if (id === 'modalDirektori') modalDirektori();
            else if (id === 'modalBantuan') modalBantuan();
            else if (id === 'modalHIV') modalHIV();
            else if (id === 'modalModul') modalModul();
            else if (id === 'modalNikahKhas') modalNikahKhas();
            else if (id === 'modalCeraiRujuk') modalCeraiRujuk();
            else if (id === 'modalNews1') modalNews1();
            else if (id === 'modalNews3') modalNews3();
            else if (id === 'modalSemakJurunikah') modalSemakJurunikah();
            else if (id === 'modalWartaLengkap') modalWartaLengkap();
            else {
                const el = document.getElementById(id);
                if (el) el.classList.remove('hidden');
            }
        };
    </script>
    <?php include __DIR__ . '/includes/ai_widget.php'; ?>
</body>
</html>
