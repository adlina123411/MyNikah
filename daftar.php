<?php
if (session_status() === PHP_SESSION_NONE) {
    @session_start();
}

$error_msg = '';
$success_msg = '';

// Optional database connection
if (file_exists(__DIR__ . '/config/db.php')) {
    try {
        require_once __DIR__ . '/config/db.php';
    } catch (Exception $e) {
        // Fallback without DB crash
    }
}

// Handle Form Submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $groom_ic = trim($_POST['groom_ic'] ?? '');
    $groom_name = trim($_POST['groom_name'] ?? '');
    $groom_phone = trim($_POST['groom_phone'] ?? '');
    $groom_email = trim($_POST['groom_email'] ?? '');
    $groom_mother = trim($_POST['groom_mother'] ?? '');
    $groom_state = trim($_POST['groom_state'] ?? 'Melaka');
    if (empty($groom_state)) $groom_state = 'Melaka';
    if (function_exists('dbNormalizeStateName')) {
        $groom_state = dbNormalizeStateName($groom_state);
    }

    $bride_ic = trim($_POST['bride_ic'] ?? '');
    $bride_name = trim($_POST['bride_name'] ?? '');
    $bride_phone = trim($_POST['bride_phone'] ?? '');
    $bride_email = trim($_POST['bride_email'] ?? '');
    $bride_mother = trim($_POST['bride_mother'] ?? '');
    $bride_state = trim($_POST['bride_state'] ?? $groom_state);
    if (empty($bride_state)) $bride_state = $groom_state;
    if (function_exists('dbNormalizeStateName')) {
        $bride_state = dbNormalizeStateName($bride_state);
    }

    if (empty($groom_ic) || empty($groom_name)) {
        $error_msg = 'Sila lengkapkan nombor MyKad dan nama penuh pihak pemohon.';
    } else {
        $ref = 'MNK-' . date('Y') . '-' . rand(10000, 99999);
        $clean_password = $ref;
        $hashed_password = password_hash($clean_password, PASSWORD_BCRYPT);

        // 1. Create User in `users` table
        if (function_exists('dbCreateUser')) {
            $userId = dbCreateUser($groom_ic, $groom_name, $groom_email, $groom_phone, $groom_mother, $hashed_password, 'pemohon', $groom_state);
        } else {
            $userId = false;
        }

        // 2. Create Application & Partner Details in DB
        $db = function_exists('getDB') ? getDB() : ($pdo ?? null);
        if ($db) {
            try {
                // Fetch user ID if needed
                $uStmt = $db->prepare("SELECT id FROM users WHERE ic_no = ?");
                $uStmt->execute([$groom_ic]);
                $userId = $uStmt->fetchColumn();

                if ($userId) {
                    $stmt = $db->prepare("
                        INSERT INTO marriage_applications (reference_no, user_id, state_jurisdiction, kariah_zone, status, approval_phase, ic_verification_status)
                        VALUES (?, ?, ?, '', 'DRAF', 0, 'MENUNGGU_SEMAKAN')
                        ON DUPLICATE KEY UPDATE state_jurisdiction = VALUES(state_jurisdiction), updated_at = NOW()
                    ");
                    $stmt->execute([$ref, $userId, $groom_state]);
                    
                    $stmtAppId = $db->prepare("SELECT id FROM marriage_applications WHERE reference_no = ?");
                    $stmtAppId->execute([$ref]);
                    $appId = $stmtAppId->fetchColumn();

                    if ($appId) {
                        // Save Groom details
                        $stmtG = $db->prepare("
                            INSERT INTO applicant_details (application_id, ic_no, full_name, email, phone, state)
                            VALUES (?, ?, ?, ?, ?, ?)
                            ON DUPLICATE KEY UPDATE full_name = VALUES(full_name), email = VALUES(email), phone = VALUES(phone), state = VALUES(state)
                        ");
                        $stmtG->execute([$appId, $groom_ic, $groom_name, $groom_email, $groom_phone, $groom_state]);

                        // Save Bride details only from what the user actually entered
                        $final_bride_name = $bride_name;
                        $final_bride_ic = $bride_ic;
                        $final_bride_phone = $bride_phone;
                        $final_bride_email = $bride_email;

                        $stmtB = $db->prepare("
                            INSERT INTO bride_details (application_id, ic_no, full_name, email, phone, state)
                            VALUES (?, ?, ?, ?, ?, ?)
                            ON DUPLICATE KEY UPDATE full_name = VALUES(full_name), email = VALUES(email), phone = VALUES(phone), ic_no = VALUES(ic_no), state = VALUES(state)
                        ");
                        $stmtB->execute([$appId, $final_bride_ic, $final_bride_name, $final_bride_email, $final_bride_phone, $bride_state]);
                    }
                }
            } catch (Exception $e) {
                error_log("Daftar DB Error: " . $e->getMessage());
            }
        }

        $final_bride_name = $bride_name;
        $final_bride_ic = $bride_ic;
        $final_bride_phone = $bride_phone;
        $final_bride_email = $bride_email;

        // Persist registration into JSON registry so Pegawai of chosen state always receives it across sessions
        if (function_exists('dbSaveRegisteredApplication')) {
            dbSaveRegisteredApplication([
                'user_id' => $userId ?: crc32($ref),
                'reference_no' => $ref,
                'ic_no' => $groom_ic,
                'full_name' => $groom_name,
                'email' => $groom_email,
                'phone_no' => $groom_phone,
                'mother_name' => $groom_mother,
                'password' => $hashed_password,
                'groom_state' => $groom_state,
                'bride_name' => $final_bride_name,
                'bride_ic' => $final_bride_ic,
                'bride_email' => $final_bride_email,
                'bride_phone' => $final_bride_phone,
                'bride_state' => $bride_state,
                'kariah_zone' => '',
                'status' => 'DRAF',
                'approval_phase' => 0,
                'created_at' => date('Y-m-d H:i:s')
            ]);
        }

        // Store registration info in session for login prefill and persistence
        $_SESSION['registered_ic'] = $groom_ic;
        $_SESSION['registered_name'] = $groom_name;
        $_SESSION['registered_groom_state'] = $groom_state;
        $_SESSION['registered_groom_email'] = $groom_email;
        $_SESSION['registered_groom_phone'] = $groom_phone;
        $_SESSION['registered_bride_name'] = $final_bride_name;
        $_SESSION['registered_bride_ic'] = $final_bride_ic;
        $_SESSION['registered_bride_state'] = $bride_state;
        $_SESSION['registered_bride_email'] = $final_bride_email;
        $_SESSION['registered_bride_phone'] = $final_bride_phone;
        $_SESSION['registered_ref'] = $ref;
        $_SESSION['registered_pass'] = $clean_password;

        $registration_success = true;
        $registered_ic = $groom_ic;
        $registered_name = $groom_name;
        $registered_groom_state = $groom_state;
        $registered_bride_name = $final_bride_name;
        $registered_bride_ic = $final_bride_ic;
        $registered_bride_state = $bride_state;
        $registered_ref = $ref;
        $registered_pass = $clean_password;
        $registered_email = $groom_email;
        $registered_phone = $groom_phone;
        $registered_bride_email = $final_bride_email;
        $registered_bride_phone = $final_bride_phone;
    }
}
?>
<!DOCTYPE html>
<html lang="ms">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Daftar Akaun Pemohon Baharu • MyNikah Sistem Pengesahan Identiti Digital</title>

    <!-- Google Fonts: Plus Jakarta Sans -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">

    <!-- FontAwesome 6 Icons -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">

    <!-- Tailwind CSS CDN -->
    <script src="https://cdn.tailwindcss.com"></script>
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    fontFamily: {
                        sans: ['"Plus Jakarta Sans"', 'sans-serif'],
                    }
                }
            }
        }
    </script>

    <style>
        body {
            font-family: 'Plus Jakarta Sans', sans-serif;
            background-color: #f8fafc;
            background-image: radial-gradient(#cbd5e1 1px, transparent 1px);
            background-size: 18px 18px;
        }
    </style>
</head>
<body class="min-h-screen text-slate-800 antialiased flex flex-col justify-between py-6 sm:py-10 selection:bg-blue-600 selection:text-white">

    <div class="max-w-6xl w-full mx-auto px-4 sm:px-6 lg:px-8">
        
        <!-- ========================================== -->
        <!-- MAIN REGISTRATION SPLIT CARD               -->
        <!-- ========================================== -->
        <div class="bg-white rounded-3xl shadow-[0_25px_60px_-15px_rgba(15,23,42,0.12)] border border-slate-200/80 border-t-4 border-t-blue-600 overflow-hidden grid grid-cols-1 lg:grid-cols-12">
            
            <!-- -------------------------------------- -->
            <!-- LEFT COLUMN: Info & Integration Panel  -->
            <!-- -------------------------------------- -->
            <div class="lg:col-span-5 bg-slate-50/70 border-r border-slate-200/80 p-6 sm:p-8 flex flex-col justify-between relative overflow-hidden">
                
                <!-- Large Subtle 8-Pointed Islamic Geometric Star Background Watermark -->
                <div class="absolute -top-10 -right-10 text-slate-200/50 text-[180px] pointer-events-none select-none">
                    <i class="fa-solid fa-star-of-david"></i>
                </div>

                <div class="relative z-10 space-y-6">
                    
                    <!-- Logo & Gov Title (MyNikahLogo2) -->
                    <div>
                        <div class="flex items-center gap-3">
                            <a href="index.php" class="inline-block group" title="Kembali ke Laman Utama">
                                <img src="images/MyNikahLogo2.png" alt="MyNikah Logo" class="h-12 sm:h-14 w-auto object-contain brightness-0 group-hover:opacity-85 transition-all" style="filter: brightness(0);">
                            </a>
                        </div>
                    </div>

                    <!-- Title & Summary -->
                    <div>
                        <h2 class="text-base sm:text-lg font-extrabold text-slate-900 leading-snug">
                            Daftar Akaun Pemohon Baharu MyNikah
                        </h2>
                        <p class="text-xs text-slate-500 mt-2 leading-relaxed font-normal">
                            Akaun gerbang tunggal bersepadu bagi urusan permohonan kebenaran berkahwin, pendaftaran kursus pra-perkahwinan (MBKP), semakan status kelulusan, dan pengeluaran Sijil Nikah Digital kebangsaan.
                        </p>
                    </div>

                    <!-- Automatic Integration Features -->
                    <div>
                        <h3 class="text-[11px] font-extrabold text-slate-800 tracking-wider uppercase mb-3">
                            Rangkaian Integrasi Automatik
                        </h3>

                        <div class="space-y-3">
                            <!-- Card 2: KKM e-Health -->
                            <div class="bg-white border border-slate-200/80 p-3.5 rounded-2xl shadow-2xs flex items-start gap-3">
                                <div class="w-9 h-9 rounded-xl bg-emerald-50 text-emerald-600 flex items-center justify-center shrink-0 text-sm">
                                    <i class="fa-solid fa-notes-medical"></i>
                                </div>
                                <div>
                                    <h4 class="text-xs font-bold text-slate-900">Integrasi KKM e-Health</h4>
                                    <p class="text-[11px] text-slate-500 mt-0.5 leading-snug font-normal">
                                        Pautan automatik slip keputusan ujian saringan HIV klinik kesihatan kerajaan.
                                    </p>
                                </div>
                            </div>

                            <!-- Card 3: SPPIM & E-Syariah -->
                            <div class="bg-white border border-slate-200/80 p-3.5 rounded-2xl shadow-2xs flex items-start gap-3">
                                <div class="w-9 h-9 rounded-xl bg-blue-50 text-blue-600 flex items-center justify-center shrink-0 text-sm">
                                    <i class="fa-solid fa-scale-balanced"></i>
                                </div>
                                <div>
                                    <h4 class="text-xs font-bold text-slate-900">Integrasi SPPIM & E-Syariah</h4>
                                    <p class="text-[11px] text-slate-500 mt-0.5 leading-snug font-normal">
                                        Semakan rekod status perkahwinan, cerai, atau tauliah wali secara berpusat seluruh negeri.
                                    </p>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Syariah Legal Warning Box -->
                    <div class="bg-red-50/80 border border-red-200/80 rounded-2xl p-4 text-xs text-slate-700 leading-relaxed">
                        <strong class="text-red-700 font-bold flex items-center gap-1.5 mb-1 text-xs">
                            <i class="fa-solid fa-triangle-exclamation"></i>
                            <span>Peringatan Undang-Undang Syariah</span>
                        </strong>
                        <p class="text-[11px] text-slate-600 leading-normal font-normal">
                            Tertakluk kepada Seksyen 38 Akta/Enakmen Undang-Undang Keluarga Islam. Memberikan keterangan palsu semasa pendaftaran akaun merupakan suatu kesalahan jenayah dan boleh didenda atau dipenjarakan.
                        </p>
                    </div>

                </div>

                <!-- Bottom Support Contact Card -->
                <div class="relative z-10 pt-6 mt-6 border-t border-slate-200/80">
                    <div class="bg-white border border-slate-200/80 rounded-2xl p-3.5 flex items-center gap-3.5 shadow-2xs">
                        <div class="w-10 h-10 rounded-xl bg-slate-100 text-slate-600 flex items-center justify-center shrink-0 text-sm">
                            <i class="fa-solid fa-headset"></i>
                        </div>
                        <div>
                            <span class="text-[11px] text-slate-500 block leading-tight font-medium">Talian Bantuan Sokongan Pendaftaran</span>
                            <div class="flex items-center gap-1">
                                <strong class="text-xs font-bold text-slate-900">03-8886 4000</strong>
                                <span class="text-slate-500 text-xs">(NIKAH)</span>
                            </div>
                            <span class="text-[10px] text-slate-400 block font-normal mt-0.5">Isnin – Jumaat (8:00 PG – 5:00 PTG)</span>
                        </div>
                    </div>
                </div>

            </div>


            <!-- -------------------------------------- -->
            <!-- RIGHT COLUMN: Registration Form        -->
            <!-- -------------------------------------- -->
            <div class="lg:col-span-7 bg-white p-6 sm:p-9 flex flex-col justify-between">
                
                <div>
                    <!-- Top Divider Label -->
                    <div class="relative my-4 text-center">
                        <div class="absolute inset-0 flex items-center">
                            <div class="w-full border-t border-slate-200"></div>
                        </div>
                        <span class="relative bg-white px-3 text-[11px] font-extrabold text-slate-500 tracking-wider uppercase">
                            DAFTAR MENGGUNAKAN MYKAD
                        </span>
                    </div>

                    <!-- Error Alert if any -->
                    <?php if (!empty($error_msg)): ?>
                    <div class="mb-5 p-3.5 rounded-xl bg-red-50 border border-red-200 text-red-700 text-xs flex items-center gap-2">
                        <i class="fa-solid fa-circle-exclamation text-sm shrink-0"></i>
                        <span><?= htmlspecialchars($error_msg) ?></span>
                    </div>
                    <?php endif; ?>

                    <form action="daftar.php" method="POST" class="space-y-5">

                            <!-- BLOCK 1: PIHAK LELAKI (BAKAL SUAMI - MYKAD) -->
                            <div class="bg-[#f8fafc] border border-slate-200/90 rounded-2xl p-4 sm:p-5 space-y-3.5 shadow-2xs">
                                
                                <!-- Header -->
                                <div class="flex items-center justify-between">
                                    <div class="flex items-center gap-2">
                                        <span class="w-2 h-2 rounded-full bg-blue-600"></span>
                                        <h3 class="font-extrabold text-xs text-slate-900 tracking-wide uppercase">
                                            PIHAK LELAKI (BAKAL SUAMI)
                                        </h3>
                                    </div>
                                    <span class="bg-blue-100 text-blue-700 text-[10px] font-extrabold px-2.5 py-0.5 rounded-full uppercase">
                                        Pemohon 1
                                    </span>
                                </div>

                                <!-- Field 1: IC -->
                                <div>
                                    <div class="flex items-center justify-between text-xs font-bold text-slate-700 mb-1">
                                        <span>Nombor MyKad Lelaki</span>
                                        <span class="text-[10px] text-slate-400 font-medium">12 Digit</span>
                                    </div>
                                    <input type="text" id="groom_ic" name="groom_ic" required placeholder="020725-04-0041" class="w-full bg-white border border-slate-200 text-slate-800 rounded-xl px-3.5 py-2.5 text-xs sm:text-sm focus:border-blue-600 focus:ring-2 focus:ring-blue-100 outline-none transition">
                                </div>

                                <!-- Field 2: Full Name -->
                                <div>
                                    <label class="block text-xs font-bold text-slate-700 mb-1">
                                        Nama Penuh Pihak Lelaki (Mengikut MyKad)
                                    </label>
                                    <input type="text" id="groom_name" name="groom_name" required placeholder="CTH: MUHAMMAD ADLII BIN MOHD NIZAM" class="w-full bg-white border border-slate-200 text-slate-800 rounded-xl px-3.5 py-2.5 text-xs sm:text-sm uppercase placeholder:normal-case focus:border-blue-600 focus:ring-2 focus:ring-blue-100 outline-none transition">
                                </div>

                                <!-- Field 3: Phone -->
                                <div>
                                    <div class="flex items-center justify-between text-xs font-bold text-slate-700 mb-1">
                                        <span>Nombor Telefon Bimbit Lelaki</span>
                                        <span class="text-[10px] text-slate-400 font-medium">SMS OTP</span>
                                    </div>
                                    <div class="relative">
                                        <input type="tel" id="groom_phone" name="groom_phone" required placeholder="012-2403473" class="w-full bg-white border border-slate-200 text-slate-800 rounded-xl px-3.5 py-2.5 text-xs sm:text-sm focus:border-blue-600 focus:ring-2 focus:ring-blue-100 outline-none transition">
                                        <i class="fa-solid fa-mobile-screen-button absolute right-3.5 top-3 text-slate-400 text-xs"></i>
                                    </div>
                                </div>

                                <!-- Field 4: Email -->
                                <div>
                                    <div class="flex items-center justify-between text-xs font-bold text-slate-700 mb-1">
                                        <span>Alamat E-mel Pihak Lelaki</span>
                                        <span class="text-[10px] text-slate-400 font-medium">Notifikasi</span>
                                    </div>
                                    <div class="relative">
                                        <input type="email" id="groom_email" name="groom_email" required placeholder="adliinizam77@gmail.com" class="w-full bg-white border border-slate-200 text-slate-800 rounded-xl px-3.5 py-2.5 text-xs sm:text-sm focus:border-blue-600 focus:ring-2 focus:ring-blue-100 outline-none transition">
                                        <i class="fa-regular fa-envelope absolute right-3.5 top-3 text-slate-400 text-xs"></i>
                                    </div>
                                </div>

                                <!-- Field 5: Mother's Name -->
                                <div>
                                    <div class="flex items-center justify-between text-xs font-bold text-slate-700 mb-1">
                                        <span>Nama Ibu Kandung (Keselamatan)</span>
                                        <span class="text-[10px] font-bold text-blue-600 bg-blue-50 px-2 py-0.5 rounded">Pengesahan JPN</span>
                                    </div>
                                    <div class="relative">
                                        <input type="text" id="groom_mother" name="groom_mother" placeholder="CTH: FATIMAH BINTI AHMAD" class="w-full bg-white border border-slate-200 text-slate-800 rounded-xl px-3.5 py-2.5 text-xs sm:text-sm uppercase placeholder:normal-case focus:border-blue-600 focus:ring-2 focus:ring-blue-100 outline-none transition">
                                        <i class="fa-solid fa-shield-halved absolute right-3.5 top-3 text-slate-400 text-xs"></i>
                                    </div>
                                </div>

                                <!-- Field: Negeri Lelaki -->
                                <div>
                                    <div class="flex items-center justify-between text-xs font-bold text-slate-700 mb-1">
                                        <span>Negeri Pihak Lelaki (Bakal Suami)</span>
                                        <span class="text-[10px] text-blue-600 font-semibold bg-blue-50 px-2 py-0.5 rounded">Bidang Kuasa Negeri</span>
                                    </div>
                                    <div class="relative">
                                        <select id="groom_state" name="groom_state" required class="w-full bg-white border border-slate-200 text-slate-800 rounded-xl px-3.5 py-2.5 text-xs sm:text-sm focus:border-blue-600 focus:ring-2 focus:ring-blue-100 outline-none transition cursor-pointer font-medium">
                                            <option value="Melaka" selected>Melaka (JAIM)</option>
                                            <option value="Selangor">Selangor (JAIS)</option>
                                            <option value="Negeri Sembilan">Negeri Sembilan (JHEIANS)</option>
                                            <option value="Perak">Perak (JAIPK)</option>
                                            <option value="Kedah">Kedah (JAIK)</option>
                                            <option value="Perlis">Perlis (JAIPS)</option>
                                            <option value="Terengganu">Terengganu (JHEAT)</option>
                                            <option value="Johor">Johor (JAINJ)</option>
                                            <option value="Wilayah Persekutuan (Kuala Lumpur)">W.P Kuala Lumpur (JAWI)</option>
                                            <option value="Wilayah Persekutuan (Putrajaya)">W.P Putrajaya (JAWI)</option>
                                            <option value="Wilayah Persekutuan (Labuan)">W.P Labuan (JAWI)</option>
                                            <option value="Sabah">Sabah (JHEAINS)</option>
                                            <option value="Sarawak">Sarawak (JAIS)</option>
                                            <option value="Pahang">Pahang (JAIP)</option>
                                            <option value="Pulau Pinang">Pulau Pinang (JHEAIPP)</option>
                                            <option value="Kelantan">Kelantan (JAHEAIK)</option>
                                        </select>
                                    </div>
                                </div>

                            </div>

                            <!-- BLOCK 2: PIHAK PEREMPUAN (BAKAL ISTERI - MYKAD) -->
                            <div class="bg-[#f8fafc] border border-slate-200/90 rounded-2xl p-4 sm:p-5 space-y-3.5 shadow-2xs">
                                
                                <!-- Header -->
                                <div class="flex items-center justify-between">
                                    <div class="flex items-center gap-2">
                                        <span class="w-2 h-2 rounded-full bg-emerald-600"></span>
                                        <h3 class="font-extrabold text-xs text-slate-900 tracking-wide uppercase">
                                             PIHAK PEREMPUAN (BAKAL ISTERI)
                                        </h3>
                                    </div>
                                    <span class="bg-blue-100 text-blue-700 text-[10px] font-extrabold px-2.5 py-0.5 rounded-full uppercase">
                                        Pemohon 2
                                    </span>
                                </div>

                                <!-- Field 1: IC -->
                                <div>
                                    <div class="flex items-center justify-between text-xs font-bold text-slate-700 mb-1">
                                        <span>Nombor MyKad Perempuan</span>
                                        <span class="text-[10px] text-slate-400 font-medium">12 Digit</span>
                                    </div>
                                    <input type="text" id="bride_ic" name="bride_ic" placeholder="021128-01-2012" class="w-full bg-white border border-slate-200 text-slate-800 rounded-xl px-3.5 py-2.5 text-xs sm:text-sm focus:border-blue-600 focus:ring-2 focus:ring-blue-100 outline-none transition">
                                </div>

                                <!-- Field 2: Full Name -->
                                <div>
                                    <label class="block text-xs font-bold text-slate-700 mb-1">
                                        Nama Penuh Pihak Perempuan (Mengikut MyKad)
                                    </label>
                                    <input type="text" id="bride_name" name="bride_name" placeholder="CTH: NUR FARIZAH NATASYA BINTI HAMZAH" class="w-full bg-white border border-slate-200 text-slate-800 rounded-xl px-3.5 py-2.5 text-xs sm:text-sm uppercase placeholder:normal-case focus:border-blue-600 focus:ring-2 focus:ring-blue-100 outline-none transition">
                                </div>

                                <!-- Field 3: Phone -->
                                <div>
                                    <div class="flex items-center justify-between text-xs font-bold text-slate-700 mb-1">
                                        <span>Nombor Telefon Bimbit Perempuan</span>
                                        <span class="text-[10px] text-slate-400 font-medium">SMS OTP</span>
                                    </div>
                                    <div class="relative">
                                        <input type="tel" id="bride_phone" name="bride_phone" placeholder="017-6153473" class="w-full bg-white border border-slate-200 text-slate-800 rounded-xl px-3.5 py-2.5 text-xs sm:text-sm focus:border-blue-600 focus:ring-2 focus:ring-blue-100 outline-none transition">
                                        <i class="fa-solid fa-mobile-screen-button absolute right-3.5 top-3 text-slate-400 text-xs"></i>
                                    </div>
                                </div>

                                <!-- Field 4: Email -->
                                <div>
                                    <div class="flex items-center justify-between text-xs font-bold text-slate-700 mb-1">
                                        <span>Alamat E-mel Pihak Perempuan</span>
                                        <span class="text-[10px] text-slate-400 font-medium">Notifikasi</span>
                                    </div>
                                    <div class="relative">
                                        <input type="email" id="bride_email" name="bride_email" placeholder="natasya.farizah@gmail.com" class="w-full bg-white border border-slate-200 text-slate-800 rounded-xl px-3.5 py-2.5 text-xs sm:text-sm focus:border-blue-600 focus:ring-2 focus:ring-blue-100 outline-none transition">
                                        <i class="fa-regular fa-envelope absolute right-3.5 top-3 text-slate-400 text-xs"></i>
                                    </div>
                                </div>

                                <!-- Field 5: Mother's Name -->
                                <div>
                                    <div class="flex items-center justify-between text-xs font-bold text-slate-700 mb-1">
                                        <span>Nama Ibu Kandung (Keselamatan)</span>
                                        <span class="text-[10px] font-bold text-blue-600 bg-blue-50 px-2 py-0.5 rounded">Pengesahan JPN</span>
                                    </div>
                                    <div class="relative">
                                        <input type="text" id="bride_mother" name="bride_mother" placeholder="CTH: ROHANA BINTI ISMAIL" class="w-full bg-white border border-slate-200 text-slate-800 rounded-xl px-3.5 py-2.5 text-xs sm:text-sm uppercase placeholder:normal-case focus:border-blue-600 focus:ring-2 focus:ring-blue-100 outline-none transition">
                                        <i class="fa-solid fa-shield-halved absolute right-3.5 top-3 text-slate-400 text-xs"></i>
                                    </div>
                                </div>

                                <!-- Field: Negeri Perempuan -->
                                <div>
                                    <div class="flex items-center justify-between text-xs font-bold text-slate-700 mb-1">
                                        <span>Negeri Pihak Perempuan (Bakal Isteri)</span>
                                        <span class="text-[10px] text-emerald-600 font-semibold bg-emerald-50 px-2 py-0.5 rounded">Bidang Kuasa Negeri</span>
                                    </div>
                                    <div class="relative">
                                        <select id="bride_state" name="bride_state" required class="w-full bg-white border border-slate-200 text-slate-800 rounded-xl px-3.5 py-2.5 text-xs sm:text-sm focus:border-blue-600 focus:ring-2 focus:ring-blue-100 outline-none transition cursor-pointer font-medium">
                                            <option value="Melaka" selected>Melaka (JAIM)</option>
                                            <option value="Selangor">Selangor (JAIS)</option>
                                            <option value="Negeri Sembilan">Negeri Sembilan (JHEIANS)</option>
                                            <option value="Perak">Perak (JAIPK)</option>
                                            <option value="Kedah">Kedah (JAIK)</option>
                                            <option value="Perlis">Perlis (JAIPS)</option>
                                            <option value="Terengganu">Terengganu (JHEAT)</option>
                                            <option value="Johor">Johor (JAINJ)</option>
                                            <option value="Wilayah Persekutuan (Kuala Lumpur)">W.P Kuala Lumpur (JAWI)</option>
                                            <option value="Wilayah Persekutuan (Putrajaya)">W.P Putrajaya (JAWI)</option>
                                            <option value="Wilayah Persekutuan (Labuan)">W.P Labuan (JAWI)</option>
                                            <option value="Sabah">Sabah (JHEAINS)</option>
                                            <option value="Sarawak">Sarawak (JAIS)</option>
                                            <option value="Pahang">Pahang (JAIP)</option>
                                            <option value="Pulau Pinang">Pulau Pinang (JHEAIPP)</option>
                                            <option value="Kelantan">Kelantan (JAHEAIK)</option>
                                        </select>
                                    </div>
                                </div>

                            </div>

                        <!-- ================================== -->
                        <!-- AGREEMENTS & CHECKBOXES            -->
                        <!-- ================================== -->
                        <div class="space-y-3 pt-1 text-xs text-slate-600 leading-relaxed font-normal">
                            <!-- Checkbox 1 -->
                            <label class="flex items-start gap-2.5 cursor-pointer">
                                <input type="checkbox" required class="mt-0.5 w-4 h-4 rounded text-blue-600 border-slate-300 focus:ring-blue-500 shrink-0">
                                <span>
                                    Saya dengan ini memperakui bahawa semua maklumat yang dimasukkan adalah benar, sah dan selaras dengan rekod rasmi Jabatan Pendaftaran Negara. Saya bersetuju dengan <a href="#" class="text-blue-600 font-bold hover:underline">Terma Perkhidmatan</a> dan <a href="#" class="text-blue-600 font-bold hover:underline">Dasar Privasi MyNikah Kerajaan Malaysia</a>.
                                </span>
                            </label>

                            <!-- Checkbox 2 -->
                            <label class="flex items-start gap-2.5 cursor-pointer">
                                <input type="checkbox" checked class="mt-0.5 w-4 h-4 rounded text-blue-600 border-slate-300 focus:ring-blue-500 shrink-0">
                                <span>
                                    Saya bersetuju menerima notifikasi kemas kini kelulusan borang, tarikh temuduga wali, dan pautan Sijil Nikah Digital melalui SMS rasmi (GOV) dan e-mel berdaftar.
                                </span>
                            </label>
                        </div>


                        <!-- ================================== -->
                        <!-- SUBMIT BUTTON & LOGIN LINK         -->
                        <!-- ================================== -->
                        <div class="pt-2">
                            <button type="submit" class="w-full bg-[#0f172a] hover:bg-slate-800 text-white font-bold text-sm py-4 px-4 rounded-xl shadow-md transition flex items-center justify-center gap-2 active:scale-[0.99]">
                                <span>Daftar Akaun & Cipta Profil Pemohon</span>
                                <i class="fa-solid fa-arrow-right text-xs"></i>
                            </button>
                        </div>

                        <div class="text-center pt-2 text-xs text-slate-500">
                            Sudah mempunyai akaun MyNikah yang sah? 
                            <a href="login.php" class="text-blue-600 font-bold hover:underline">Log Masuk Rasmi Sekarang &rarr;</a>
                        </div>

                    </form>

                </div>

            </div>

        </div>

    </div>

    <!-- ========================================== -->
    <!-- JAVASCRIPT LOGIC                           -->
    <!-- ========================================== -->
    <script>
        // Custom Toast Notification for Clipboard / Status
        function showSimToast(title, message, type) {
            const existing = document.getElementById('simToastNotice');
            if (existing) existing.remove();

            const toast = document.createElement('div');
            toast.id = 'simToastNotice';
            toast.className = 'fixed bottom-5 right-5 z-50 max-w-sm sm:max-w-md bg-white border border-slate-200 shadow-2xl rounded-2xl p-4 flex items-start gap-3.5 transition-all transform duration-300 translate-y-6 opacity-0';
            toast.innerHTML = `
                <div class="w-9 h-9 rounded-xl ${type === 'success' ? 'bg-emerald-50 text-emerald-600' : 'bg-blue-50 text-blue-600'} flex items-center justify-center shrink-0 text-base">
                    <i class="fa-solid fa-circle-check"></i>
                </div>
                <div class="flex-1 pr-1">
                    <h5 class="text-xs font-extrabold text-slate-900">${title}</h5>
                    <p class="text-[11px] text-slate-600 mt-0.5 leading-relaxed font-normal">${message}</p>
                </div>
                <button type="button" onclick="this.parentElement.remove()" class="text-slate-400 hover:text-slate-600 text-xs mt-0.5 p-1">
                    <i class="fa-solid fa-xmark"></i>
                </button>
            `;
            document.body.appendChild(toast);
            setTimeout(() => {
                toast.classList.remove('translate-y-6', 'opacity-0');
            }, 30);
            setTimeout(() => {
                if (toast && toast.parentElement) {
                    toast.classList.add('translate-y-6', 'opacity-0');
                    setTimeout(() => { if (toast && toast.parentElement) toast.remove(); }, 300);
                }
            }, 6000);
        }
    </script>

    <?php if (!empty($registration_success)): ?>
    <!-- ======================================================== -->
    <!-- MODAL KEJAYAAN PENDAFTARAN & SLIP NO. RUJUKAN RASMI      -->
    <!-- ======================================================== -->
    <div id="modalRegistrationSuccess" class="fixed inset-0 z-50 bg-slate-950/80 backdrop-blur-md flex items-center justify-center p-4 overflow-y-auto">
        <div class="relative bg-white rounded-3xl shadow-2xl max-w-lg w-full overflow-hidden border border-slate-200 transform transition-all animate-in fade-in zoom-in duration-300 my-8">
            
            <!-- Top Gov Header Banner -->
            <div class="bg-[#0f172a] text-white p-6 sm:p-7 relative overflow-hidden">
                <div class="absolute -right-8 -top-8 text-white/5 text-9xl pointer-events-none select-none">
                    <i class="fa-solid fa-file-circle-check"></i>
                </div>
                
                <div class="flex items-center justify-between mb-4 relative z-10">
                    <div class="flex items-center gap-2.5">
                        <img src="images/MyNikahLogo2.png" alt="MyNikah" class="h-8 w-auto brightness-0 invert">
                        <span class="text-[10px] font-extrabold uppercase tracking-widest text-slate-300 border-l border-slate-700 pl-2.5">Portal Rasmi Kerajaan</span>
                    </div>
                    <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full bg-emerald-500/20 text-emerald-300 border border-emerald-400/30 text-[10px] font-bold">
                        <span class="w-1.5 h-1.5 rounded-full bg-emerald-400 animate-ping"></span>
                        <span>AKAUN DIAKTIFKAN</span>
                    </span>
                </div>

                <div class="flex items-center gap-3.5 relative z-10">
                    <div class="w-12 h-12 rounded-2xl bg-emerald-500/20 border border-emerald-400/40 text-emerald-400 flex items-center justify-center text-2xl shadow-inner shrink-0">
                        <i class="fa-solid fa-circle-check"></i>
                    </div>
                    <div>
                        <h3 class="text-lg font-black text-white tracking-tight">Pendaftaran Akaun Berjaya!</h3>
                        <p class="text-xs text-slate-300 mt-0.5 font-normal">Akaun anda telah didaftarkan dalam sistem pangkalan data MyNikah.</p>
                    </div>
                </div>
            </div>

            <!-- Body -->
            <div class="p-6 sm:p-7 space-y-5 bg-white">
                
                <!-- Spotlight Box: No. Rujukan Permohonan -->
                <div class="bg-gradient-to-br from-blue-50 via-indigo-50/50 to-slate-50 border-2 border-blue-500/80 rounded-2xl p-5 shadow-sm space-y-3">
                    <div class="flex items-center justify-between text-xs font-bold text-blue-950 uppercase tracking-wider">
                        <span class="flex items-center gap-1.5">
                            <i class="fa-solid fa-receipt text-blue-600"></i>
                            <span>No. Rujukan Permohonan Rasmi Anda</span>
                        </span>
                        <span class="text-[10px] bg-blue-600 text-white font-black px-2 py-0.5 rounded-full">Kredensial Log Masuk</span>
                    </div>

                    <div class="bg-white border border-blue-200 rounded-xl p-3.5 flex items-center justify-between gap-3 shadow-inner">
                        <span id="copyRefTarget" class="font-mono text-xl sm:text-2xl font-black text-slate-900 tracking-wider select-all"><?= htmlspecialchars($registered_ref) ?></span>
                        <button type="button" onclick="salinNoRujukanModal('<?= htmlspecialchars($registered_ref) ?>')" id="btnModalCopy" class="px-3.5 py-2 bg-blue-600 hover:bg-blue-700 text-white font-bold text-xs rounded-xl shadow-xs transition flex items-center gap-1.5 active:scale-95 shrink-0">
                            <i class="fa-regular fa-copy text-sm"></i>
                            <span id="btnModalCopyText">Salin No. Rujukan</span>
                        </button>
                    </div>

                    <p class="text-[11px] text-blue-900 leading-relaxed font-normal">
                        <i class="fa-solid fa-circle-info text-blue-600 mr-1"></i>
                        <strong>Sila simpan nombor ini!</strong> Anda perlu menggunakan <strong>No. MyKad</strong> dan <strong>No. Rujukan Permohonan</strong> ini untuk log masuk ke portal bagi menyemak status borang dan temu janji.
                    </p>
                </div>

                <!-- Slip Details Table -->
                <div class="bg-slate-50 border border-slate-200/80 rounded-2xl p-4 space-y-2.5 text-xs">
                    <div class="text-[10px] font-extrabold uppercase tracking-wider text-slate-400 mb-1 border-b border-slate-200/80 pb-1.5 flex items-center justify-between">
                        <span>Maklumat Pengenalan Akaun</span>
                        <span><?= date('d/m/Y, h:i A') ?></span>
                    </div>
                    <div class="flex items-center justify-between">
                        <span class="text-slate-500 font-medium">Nama Pemohon (Lelaki):</span>
                        <span class="font-bold text-slate-900 text-right"><?= htmlspecialchars($registered_name) ?> <span class="text-[11px] font-semibold text-blue-700 bg-blue-50 px-2 py-0.5 rounded border border-blue-200">Negeri: <?= htmlspecialchars($registered_groom_state ?? 'Melaka') ?></span></span>
                    </div>
                    <div class="flex items-center justify-between">
                        <span class="text-slate-500 font-medium">Nombor MyKad:</span>
                        <span class="font-mono font-bold text-slate-900"><?= htmlspecialchars($registered_ic) ?></span>
                    </div>
                    <div class="flex items-center justify-between">
                        <span class="text-slate-500 font-medium">Bakal Isteri (Perempuan):</span>
                        <span class="font-bold text-slate-900 text-right"><?= !empty($registered_bride_name) ? htmlspecialchars($registered_bride_name) : '-' ?> <span class="text-[11px] font-semibold text-pink-700 bg-pink-50 px-2 py-0.5 rounded border border-pink-200">Negeri: <?= htmlspecialchars($registered_bride_state ?? 'Melaka') ?></span></span>
                    </div>
                    <div class="flex items-center justify-between">
                        <span class="text-slate-500 font-medium">MyKad Bakal Isteri:</span>
                        <span class="font-mono font-bold text-slate-900"><?= !empty($registered_bride_ic) ? htmlspecialchars($registered_bride_ic) : '-' ?></span>
                    </div>
                    <div class="flex items-center justify-between">
                        <span class="text-slate-500 font-medium">Kredensial Log Masuk:</span>
                        <span class="font-mono font-bold text-blue-700 bg-blue-50 px-2.5 py-0.5 rounded-lg border border-blue-200 text-[11px]">No. Rujukan Permohonan</span>
                    </div>
                    <?php $assignedOfficerInfo = function_exists('dbGetOfficerForState') ? dbGetOfficerForState($registered_groom_state ?? 'Melaka') : null; ?>
                    <?php if ($assignedOfficerInfo): ?>
                    <div class="pt-2 mt-1 border-t border-slate-200 flex items-start justify-between gap-2">
                        <span class="text-slate-500 font-medium">Pegawai Pengesahan Negeri:</span>
                        <span class="font-bold text-emerald-700 text-right text-[11px]">
                            <?= htmlspecialchars($assignedOfficerInfo['dept']) ?>
                        </span>
                    </div>
                    <?php endif; ?>
                </div>

                <!-- Action CTAs -->
                <div class="space-y-2.5 pt-1">
                    <a href="login.php?registered=1" class="w-full bg-[#0f172a] hover:bg-slate-800 text-white font-extrabold text-sm py-3.5 px-4 rounded-xl shadow-md transition flex items-center justify-center gap-2 active:scale-95 text-center">
                        <span>Teruskan Ke Log Masuk Sekarang (Auto-Isi)</span>
                        <i class="fa-solid fa-arrow-right text-xs"></i>
                    </a>
                    
                    <div class="grid grid-cols-2 gap-2 text-xs">
                        <button type="button" onclick="window.print()" class="py-2.5 px-3 bg-slate-100 hover:bg-slate-200 text-slate-700 font-bold rounded-xl transition flex items-center justify-center gap-1.5 border border-slate-200">
                            <i class="fa-solid fa-print"></i>
                            <span>Cetak Slip</span>
                        </button>
                        <button type="button" onclick="salinNoRujukanModal('<?= htmlspecialchars($registered_ref) ?>')" class="py-2.5 px-3 bg-emerald-50 hover:bg-emerald-100 text-emerald-800 font-bold rounded-xl transition flex items-center justify-center gap-1.5 border border-emerald-200">
                            <i class="fa-regular fa-clipboard"></i>
                            <span>Salin No. Rujukan</span>
                        </button>
                    </div>
                </div>

                <!-- Auto Redirect Countdown Timer Notice -->
                <p class="text-center text-[11px] text-slate-400 font-normal">
                    Sistem akan mengalihkan anda ke halaman log masuk secara automatik dalam <span id="countdownSec" class="font-bold text-slate-700">15</span> saat...
                </p>

            </div>
        </div>
    </div>

    <script>
        function salinNoRujukanModal(text) {
            navigator.clipboard.writeText(text).then(() => {
                const btn = document.getElementById('btnModalCopyText');
                if (btn) btn.textContent = '✓ Berjaya Disalin!';
                showSimToast('No. Rujukan Disalin', 'Nombor Rujukan ' + text + ' telah disalin ke papan keratan (clipboard).', 'success');
                setTimeout(() => {
                    if (btn) btn.textContent = 'Salin No. Rujukan';
                }, 2500);
            }).catch(() => {
                // Fallback for older browsers
                const tempInput = document.createElement('input');
                tempInput.value = text;
                document.body.appendChild(tempInput);
                tempInput.select();
                document.execCommand('copy');
                document.body.removeChild(tempInput);
                const btn = document.getElementById('btnModalCopyText');
                if (btn) btn.textContent = '✓ Berjaya Disalin!';
                setTimeout(() => {
                    if (btn) btn.textContent = 'Salin No. Rujukan';
                }, 2500);
            });
        }

        // Auto countdown timer to redirect
        let timeLeft = 15;
        const countdownTimer = setInterval(() => {
            timeLeft--;
            const el = document.getElementById('countdownSec');
            if (el) el.textContent = timeLeft;
            if (timeLeft <= 0) {
                clearInterval(countdownTimer);
                window.location.href = 'login.php?registered=1';
            }
        }, 1000);
    </script>
    <?php endif; ?>
</body>
</html>

