<?php
require_once __DIR__ . '/includes/admin_auth.php';
$adminAuth = requireAdminAuth();
$adminName = $adminAuth['admin_name'];

$actionResult = handleAdminPostAction($adminName);
$success_msg = $actionResult['success'];
$error_msg = $actionResult['error'];

$telemetry = buildAdminTelemetry();
$applications = $telemetry['applications'];
$documents = $telemetry['documents'];
$stateMetrics = $telemetry['stateMetrics'];
$auditLogs = $telemetry['auditLogs'];
$appStats = $telemetry['appStats'];
$docStats = $telemetry['docStats'];
$health = $telemetry['health'];
$pemohonUsersCount = $telemetry['pemohonUsersCount'];
?>
<!DOCTYPE html>
<html lang="ms" class="scroll-smooth">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Papan Pemuka Pentadbir Sistem • MyNikah</title>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css" crossorigin="anonymous" referrerpolicy="no-referrer" />
    <script src="https://cdn.tailwindcss.com"></script>
    <style>
        body { font-family: 'Plus Jakarta Sans', sans-serif; background-color: #0b172a; }
        .bg-figma-pattern { background-color: #0b172a; background-image: radial-gradient(#1e293b 1px, transparent 1px); background-size: 18px 18px; }
    </style>
</head>
<body class="bg-figma-pattern min-h-screen text-slate-800 antialiased flex flex-col">

    <?= renderAdminNavbar('dashboard', $adminName) ?>

    <main class="max-w-7xl w-full mx-auto px-4 sm:px-6 lg:px-8 py-6 sm:py-8 space-y-6 flex-1">

        <!-- TOP BANNER & SYSTEM HEALTH -->
        <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-4 bg-white p-5 sm:p-6 rounded-3xl border border-slate-200 shadow-xs">
            <div class="space-y-1">
                <div class="flex items-center gap-2 flex-wrap">
                    <span class="bg-indigo-100 text-indigo-800 border border-indigo-200 text-[10px] font-extrabold px-2.5 py-0.5 rounded-full uppercase tracking-wider">Pusat Kawalan Negara</span>
                    <?php if ($health['db_online']): ?>
                        <span class="bg-emerald-100 text-emerald-800 border border-emerald-200 text-[10px] font-extrabold px-2.5 py-0.5 rounded-full inline-flex items-center gap-1">
                            <i class="fa-solid fa-database text-[9px]"></i> MySQL Aktif + Sandaran JSON
                        </span>
                    <?php else: ?>
                        <span class="bg-amber-100 text-amber-800 border border-amber-200 text-[10px] font-extrabold px-2.5 py-0.5 rounded-full inline-flex items-center gap-1">
                            <i class="fa-solid fa-hard-drive text-[9px]"></i> Mod Rekod JSON Aktif (<?= $health['app_registry_count'] ?> Daftar / <?= $health['docs_registry_count'] ?> Dokumen)
                        </span>
                    <?php endif; ?>
                </div>
                <h1 class="text-xl sm:text-2xl font-extrabold text-slate-900">Papan Pemuka Pemantauan Pentadbir Sistem</h1>
                <p class="text-xs text-slate-500">Pemantauan menyeluruh aliran <strong>Pemohon</strong>, pengesahan dokumen sokongan <strong>16 Negeri &amp; Wilayah</strong>, dan aktiviti <strong>Pegawai Pentadbiran</strong>.</p>
            </div>
            <div class="flex flex-wrap items-center gap-2.5">
                <a href="adminPage.php" class="px-4 py-2.5 bg-indigo-600 hover:bg-indigo-700 text-white font-bold text-xs rounded-xl shadow-xs transition flex items-center gap-2">
                    <i class="fa-solid fa-desktop"></i>
                    <span>Buka Halaman Pemantauan Penuh</span>
                </a>
                <a href="adminPage.php?export=csv" class="px-4 py-2.5 bg-white hover:bg-slate-50 text-slate-700 border border-slate-300 font-bold text-xs rounded-xl transition flex items-center gap-2">
                    <i class="fa-solid fa-file-csv text-emerald-600"></i>
                    <span>Eksport Laporan CSV</span>
                </a>
            </div>
        </div>

        <?php if (!empty($success_msg)): ?>
        <div class="p-4 rounded-2xl bg-emerald-50 border border-emerald-300 text-emerald-800 text-xs font-bold flex items-center justify-between shadow-xs">
            <div class="flex items-center gap-2.5">
                <i class="fa-solid fa-circle-check text-emerald-600 text-base"></i>
                <span><?= htmlspecialchars($success_msg) ?></span>
            </div>
            <button type="button" onclick="this.parentElement.remove()" class="text-emerald-600 hover:text-emerald-900"><i class="fa-solid fa-xmark"></i></button>
        </div>
        <?php endif; ?>

        <?php if (!empty($error_msg)): ?>
        <div class="p-4 rounded-2xl bg-rose-50 border border-rose-300 text-rose-800 text-xs font-bold flex items-center justify-between shadow-xs">
            <div class="flex items-center gap-2.5">
                <i class="fa-solid fa-triangle-exclamation text-rose-600 text-base"></i>
                <span><?= htmlspecialchars($error_msg) ?></span>
            </div>
            <button type="button" onclick="this.parentElement.remove()" class="text-rose-600 hover:text-rose-900"><i class="fa-solid fa-xmark"></i></button>
        </div>
        <?php endif; ?>

        <!-- KPI SUMMARY CARDS -->
        <div class="grid grid-cols-2 md:grid-cols-3 lg:grid-cols-6 gap-4">
            <div class="bg-white p-4 rounded-2xl border border-slate-200 shadow-2xs space-y-1">
                <div class="flex items-center justify-between text-slate-400 text-[11px] font-bold">
                    <span>JUMLAH PERMOHONAN</span>
                    <i class="fa-solid fa-folder-open text-indigo-600"></i>
                </div>
                <strong class="text-2xl font-extrabold text-slate-900 block"><?= $appStats['total'] ?></strong>
                <span class="text-[10px] text-slate-500 font-medium">Merentas 16 Negeri</span>
            </div>

            <div class="bg-white p-4 rounded-2xl border border-slate-200 shadow-2xs space-y-1">
                <div class="flex items-center justify-between text-slate-400 text-[11px] font-bold">
                    <span>AKAUN PEMOHON</span>
                    <i class="fa-solid fa-users text-blue-600"></i>
                </div>
                <strong class="text-2xl font-extrabold text-blue-700 block"><?= $pemohonUsersCount ?></strong>
                <span class="text-[10px] text-slate-500 font-medium">Pemohon Berdaftar</span>
            </div>

            <div class="bg-white p-4 rounded-2xl border border-slate-200 shadow-2xs space-y-1">
                <div class="flex items-center justify-between text-amber-600 text-[11px] font-bold">
                    <span>MENUNGGU SEMAKAN</span>
                    <i class="fa-solid fa-clock text-amber-500"></i>
                </div>
                <strong class="text-2xl font-extrabold text-amber-600 block"><?= $appStats['pending'] ?></strong>
                <span class="text-[10px] text-amber-700 font-medium">Tindakan Pegawai Negeri</span>
            </div>

            <div class="bg-white p-4 rounded-2xl border border-slate-200 shadow-2xs space-y-1">
                <div class="flex items-center justify-between text-emerald-600 text-[11px] font-bold">
                    <span>PERMOHONAN LULUS</span>
                    <i class="fa-solid fa-circle-check text-emerald-500"></i>
                </div>
                <strong class="text-2xl font-extrabold text-emerald-600 block"><?= $appStats['approved'] ?></strong>
                <span class="text-[10px] text-emerald-700 font-medium">Kebenaran Nikah Sah</span>
            </div>

            <div class="bg-white p-4 rounded-2xl border border-slate-200 shadow-2xs space-y-1">
                <div class="flex items-center justify-between text-slate-400 text-[11px] font-bold">
                    <span>DOKUMEN SOKONGAN</span>
                    <i class="fa-solid fa-file-shield text-violet-600"></i>
                </div>
                <strong class="text-2xl font-extrabold text-slate-900 block"><?= $docStats['total'] ?></strong>
                <span class="text-[10px] text-slate-500 font-medium"><?= $docStats['approved'] ?> Lulus • <?= $docStats['pending'] ?> Menunggu</span>
            </div>

            <div class="bg-white p-4 rounded-2xl border border-slate-200 shadow-2xs space-y-1">
                <div class="flex items-center justify-between text-slate-400 text-[11px] font-bold">
                    <span>SISTEM &amp; PORTAL</span>
                    <i class="fa-solid fa-server text-teal-600"></i>
                </div>
                <strong class="text-2xl font-extrabold text-teal-700 block">16 / 16</strong>
                <span class="text-[10px] text-slate-500 font-medium">SPPIM (11) &amp; Mandiri (5)</span>
            </div>
        </div>

        <!-- DUAL TRACK OVERVIEW: PEMOHON vs PENTADBIRAN SISTEM -->
        <div class="grid grid-cols-1 lg:grid-cols-2 gap-5">
            <!-- Pemantauan Pemohon -->
            <div class="bg-white rounded-3xl border border-slate-200 p-5 shadow-xs space-y-4">
                <div class="flex items-center justify-between border-b border-slate-100 pb-3">
                    <div class="flex items-center gap-2.5">
                        <div class="w-9 h-9 rounded-xl bg-blue-50 text-blue-600 flex items-center justify-center"><i class="fa-solid fa-user-check"></i></div>
                        <div>
                            <h2 class="text-sm font-extrabold text-slate-900">Pemantauan Aliran Pemohon</h2>
                            <p class="text-[11px] text-slate-500">Status pendaftaran akaun, borang nikah &amp; muat naik fail sokongan</p>
                        </div>
                    </div>
                    <a href="adminPage.php?focus=pemohon" class="text-xs font-bold text-blue-600 hover:underline">Lihat Semua &rarr;</a>
                </div>
                <div class="grid grid-cols-3 gap-3 text-center">
                    <div class="p-3 rounded-2xl bg-slate-50 border border-slate-200/80">
                        <span class="text-[10px] font-bold text-slate-500 block">DOKUMEN MENUNGGU</span>
                        <strong class="text-lg font-extrabold text-amber-600"><?= $docStats['pending'] ?></strong>
                    </div>
                    <div class="p-3 rounded-2xl bg-slate-50 border border-slate-200/80">
                        <span class="text-[10px] font-bold text-slate-500 block">DOKUMEN DILULUSKAN</span>
                        <strong class="text-lg font-extrabold text-emerald-600"><?= $docStats['approved'] ?></strong>
                    </div>
                    <div class="p-3 rounded-2xl bg-slate-50 border border-slate-200/80">
                        <span class="text-[10px] font-bold text-slate-500 block">DOKUMEN DITOLAK</span>
                        <strong class="text-lg font-extrabold text-rose-600"><?= $docStats['rejected'] ?></strong>
                    </div>
                </div>
            </div>

            <!-- Pemantauan Pentadbir & Pegawai Negeri -->
            <div class="bg-white rounded-3xl border border-slate-200 p-5 shadow-xs space-y-4">
                <div class="flex items-center justify-between border-b border-slate-100 pb-3">
                    <div class="flex items-center gap-2.5">
                        <div class="w-9 h-9 rounded-xl bg-indigo-50 text-indigo-600 flex items-center justify-center"><i class="fa-solid fa-building-shield"></i></div>
                        <div>
                            <h2 class="text-sm font-extrabold text-slate-900">Pemantauan Sistem &amp; Pegawai Pentadbiran</h2>
                            <p class="text-[11px] text-slate-500">Pengasingan bidang kuasa 1 ID = 1 Negeri &amp; log audit keselamatan</p>
                        </div>
                    </div>
                    <a href="adminPage.php?focus=sistem" class="text-xs font-bold text-indigo-600 hover:underline">Pantau Pegawai &rarr;</a>
                </div>
                <div class="grid grid-cols-3 gap-3 text-center">
                    <div class="p-3 rounded-2xl bg-slate-50 border border-slate-200/80">
                        <span class="text-[10px] font-bold text-slate-500 block">PORTAL SPPIM</span>
                        <strong class="text-lg font-extrabold text-indigo-700">11 Negeri</strong>
                    </div>
                    <div class="p-3 rounded-2xl bg-slate-50 border border-slate-200/80">
                        <span class="text-[10px] font-bold text-slate-500 block">NEGERI MANDIRI</span>
                        <strong class="text-lg font-extrabold text-teal-700">5 Negeri</strong>
                    </div>
                    <div class="p-3 rounded-2xl bg-slate-50 border border-slate-200/80">
                        <span class="text-[10px] font-bold text-slate-500 block">REKOD AUDIT</span>
                        <strong class="text-lg font-extrabold text-slate-800"><?= count($auditLogs) ?></strong>
                    </div>
                </div>
            </div>
        </div>

        <!-- TAB SWITCHER BAR -->
        <div class="bg-white rounded-3xl border border-slate-200 shadow-sm overflow-hidden">
            <div class="px-5 pt-4 border-b border-slate-200 bg-slate-50/60 flex items-center gap-2 overflow-x-auto">
                <button type="button" onclick="switchAdminTab('states')" id="tabBtn-states" class="admin-tab-btn px-4 py-2.5 text-xs font-extrabold rounded-t-xl border-b-2 border-indigo-600 text-indigo-700 bg-white whitespace-nowrap transition">
                    <i class="fa-solid fa-map-location-dot mr-1.5"></i>16 Sistem &amp; Pegawai Negeri
                </button>
                <button type="button" onclick="switchAdminTab('applicants')" id="tabBtn-applicants" class="admin-tab-btn px-4 py-2.5 text-xs font-bold rounded-t-xl border-b-2 border-transparent text-slate-500 hover:text-slate-800 whitespace-nowrap transition">
                    <i class="fa-solid fa-users mr-1.5"></i>Pemantauan Pemohon (<?= count($applications) ?>)
                </button>
                <button type="button" onclick="switchAdminTab('documents')" id="tabBtn-documents" class="admin-tab-btn px-4 py-2.5 text-xs font-bold rounded-t-xl border-b-2 border-transparent text-slate-500 hover:text-slate-800 whitespace-nowrap transition">
                    <i class="fa-solid fa-file-circle-check mr-1.5"></i>Dokumen Sokongan (<?= count($documents) ?>)
                </button>
                <button type="button" onclick="switchAdminTab('audit')" id="tabBtn-audit" class="admin-tab-btn px-4 py-2.5 text-xs font-bold rounded-t-xl border-b-2 border-transparent text-slate-500 hover:text-slate-800 whitespace-nowrap transition">
                    <i class="fa-solid fa-shield-cat mr-1.5"></i>Log Audit Keselamatan (<?= count($auditLogs) ?>)
                </button>
            </div>

            <!-- TAB 1: 16 STATE SYSTEMS MATRIX -->
            <div id="tabPane-states" class="admin-tab-pane overflow-x-auto">
                <table class="w-full text-left border-collapse">
                    <thead>
                        <tr class="bg-slate-50 text-[10px] font-extrabold uppercase tracking-wider text-slate-500 border-b border-slate-200">
                            <th class="px-5 py-3.5">Negeri / Wilayah</th>
                            <th class="px-4 py-3.5">Sistem &amp; Jabatan</th>
                            <th class="px-4 py-3.5">Pegawai Pentadbiran (ID)</th>
                            <th class="px-4 py-3.5 text-center">Permohonan</th>
                            <th class="px-4 py-3.5 text-center">Dokumen Sokongan</th>
                            <th class="px-5 py-3.5 text-right">Tindakan Pantau</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 text-xs">
                        <?php foreach ($stateMetrics as $sName => $sm): ?>
                        <tr class="hover:bg-slate-50/70 transition">
                            <td class="px-5 py-3.5 font-extrabold text-slate-900">
                                <?= htmlspecialchars($sName) ?>
                            </td>
                            <td class="px-4 py-3.5">
                                <span class="text-[10px] font-extrabold px-2 py-0.5 rounded-full <?= $sm['system'] === 'SPPIM' ? 'bg-blue-100 text-blue-800' : 'bg-teal-100 text-teal-800' ?>">
                                    <?= htmlspecialchars($sm['system']) ?>
                                </span>
                                <span class="block text-[11px] text-slate-500 mt-1"><?= htmlspecialchars($sm['badge']) ?></span>
                            </td>
                            <td class="px-4 py-3.5">
                                <span class="font-mono font-bold text-[11px] text-indigo-700 bg-indigo-50 px-2 py-0.5 rounded"><?= htmlspecialchars($sm['officer_id']) ?></span>
                                <span class="block text-[11px] text-slate-700 font-semibold mt-1"><?= htmlspecialchars($sm['name']) ?></span>
                            </td>
                            <td class="px-4 py-3.5 text-center">
                                <span class="font-extrabold text-slate-900"><?= $sm['apps_total'] ?></span>
                                <span class="block text-[10px] text-slate-500"><?= $sm['apps_approved'] ?> Lulus • <?= $sm['apps_pending'] ?> Menunggu</span>
                            </td>
                            <td class="px-4 py-3.5 text-center">
                                <span class="font-extrabold text-slate-900"><?= $sm['docs_total'] ?></span>
                                <span class="block text-[10px] text-slate-500"><?= $sm['docs_approved'] ?> Lulus • <?= $sm['docs_pending'] ?> Menunggu</span>
                            </td>
                            <td class="px-5 py-3.5 text-right whitespace-nowrap">
                                <a href="adminPage.php?state=<?= urlencode($sName) ?>" class="inline-flex items-center gap-1.5 px-3 py-1.5 bg-slate-900 hover:bg-indigo-600 text-white font-bold text-[11px] rounded-xl transition">
                                    <i class="fa-solid fa-magnifying-glass text-[10px]"></i>
                                    <span>Pantau Negeri</span>
                                </a>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>

            <!-- TAB 2: PEMOHON APPLICATIONS MONITOR -->
            <div id="tabPane-applicants" class="admin-tab-pane hidden">
                <div class="p-4 bg-slate-50/70 border-b border-slate-200 flex flex-col sm:flex-row gap-3 items-center justify-between">
                    <div class="relative w-full sm:max-w-sm">
                        <i class="fa-solid fa-magnifying-glass absolute left-3.5 top-1/2 -translate-y-1/2 text-slate-400 text-xs"></i>
                        <input type="text" id="dashAppSearch" oninput="filterDashApps()" placeholder="Cari No. Rujukan, Nama, MyKad atau Negeri..." class="w-full pl-9 pr-3 py-2 text-xs bg-white border border-slate-200 rounded-xl outline-none focus:border-indigo-500">
                    </div>
                    <a href="adminPage.php?focus=pemohon" class="text-xs font-bold text-indigo-700 hover:underline shrink-0">Buka Penapis Lanjutan di Halaman Pantau &rarr;</a>
                </div>
                <div class="overflow-x-auto">
                    <table class="w-full text-left border-collapse">
                        <thead>
                            <tr class="bg-slate-50 text-[10px] font-extrabold uppercase tracking-wider text-slate-500 border-b border-slate-200">
                                <th class="px-4 py-3">No. Rujukan</th>
                                <th class="px-4 py-3">Pasangan (Lelaki &amp; Perempuan)</th>
                                <th class="px-4 py-3">Negeri &amp; Kariah</th>
                                <th class="px-4 py-3 text-center">Dokumen</th>
                                <th class="px-4 py-3">Status</th>
                                <th class="px-4 py-3 text-right">Tindakan</th>
                            </tr>
                        </thead>
                        <tbody id="dashAppsTbody" class="divide-y divide-slate-100 text-xs">
                            <?php if (empty($applications)): ?>
                                <tr><td colspan="6" class="px-5 py-8 text-center text-slate-400 font-semibold">Tiada rekod permohonan ditemui buat masa ini.</td></tr>
                            <?php else: foreach ($applications as $app):
                                $ref = $app['reference_no'] ?? '-';
                                $dp = $app['doc_progress'];
                                $searchHay = strtolower($ref . ' ' . ($app['groom_name'] ?? '') . ' ' . ($app['bride_name'] ?? '') . ' ' . ($app['groom_ic'] ?? '') . ' ' . ($app['state'] ?? ''));
                            ?>
                            <tr class="dash-app-row hover:bg-slate-50/70 transition" data-search="<?= htmlspecialchars($searchHay) ?>">
                                <td class="px-4 py-3">
                                    <span class="font-mono font-bold text-indigo-700 block"><?= htmlspecialchars($ref) ?></span>
                                    <span class="text-[10px] text-slate-400"><?= htmlspecialchars($app['created_at'] ?? '-') ?></span>
                                </td>
                                <td class="px-4 py-3">
                                    <strong class="block text-slate-900"><?= htmlspecialchars($app['groom_name'] ?? '-') ?></strong>
                                    <span class="text-[11px] text-slate-500 block">&amp; <?= htmlspecialchars($app['bride_name'] ?? '-') ?></span>
                                    <span class="text-[10px] font-mono text-slate-400">MyKad: <?= htmlspecialchars($app['groom_ic'] ?? '-') ?></span>
                                </td>
                                <td class="px-4 py-3">
                                    <span class="bg-slate-100 border border-slate-200 text-slate-800 font-extrabold text-[10px] px-2 py-0.5 rounded-lg"><?= htmlspecialchars($app['state'] ?? '-') ?></span>
                                    <span class="block text-[11px] text-slate-500 mt-1"><?= htmlspecialchars($app['kariah'] ?? '-') ?></span>
                                </td>
                                <td class="px-4 py-3 text-center">
                                    <span class="font-bold text-slate-800"><?= $dp['approved'] ?> / <?= $dp['total'] ?></span>
                                    <span class="block text-[10px] text-slate-400">Diluluskan</span>
                                </td>
                                <td class="px-4 py-3">
                                    <?php if ($app['is_approved']): ?>
                                        <span class="bg-emerald-100 text-emerald-800 border border-emerald-200 text-[10px] font-extrabold px-2.5 py-0.5 rounded-full">LULUS</span>
                                    <?php else: ?>
                                        <span class="bg-amber-100 text-amber-800 border border-amber-200 text-[10px] font-extrabold px-2.5 py-0.5 rounded-full"><?= htmlspecialchars($app['status'] ?? 'MENUNGGU') ?></span>
                                    <?php endif; ?>
                                </td>
                                <td class="px-4 py-3 text-right whitespace-nowrap space-x-1">
                                    <a href="adminPage.php?ref=<?= urlencode($ref) ?>" class="inline-flex items-center gap-1 px-2.5 py-1.5 bg-indigo-50 hover:bg-indigo-100 text-indigo-700 border border-indigo-200 font-bold text-[11px] rounded-xl transition">
                                        <i class="fa-regular fa-folder-open"></i><span>Semak Dokumen</span>
                                    </a>
                                    <?php if (!$app['is_approved']): ?>
                                    <form action="adminDashboard.php" method="POST" class="inline">
                                        <input type="hidden" name="action" value="admin_approve_app">
                                        <input type="hidden" name="app_ref" value="<?= htmlspecialchars($ref) ?>">
                                        <input type="hidden" name="app_state" value="<?= htmlspecialchars($app['state'] ?? 'Melaka') ?>">
                                        <button type="submit" class="px-2.5 py-1.5 bg-emerald-600 hover:bg-emerald-700 text-white font-bold text-[11px] rounded-xl transition">Luluskan</button>
                                    </form>
                                    <?php endif; ?>
                                </td>
                            </tr>
                            <?php endforeach; endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- TAB 3: SUPPORTING DOCUMENTS MONITOR -->
            <div id="tabPane-documents" class="admin-tab-pane hidden overflow-x-auto">
                <table class="w-full text-left border-collapse">
                    <thead>
                        <tr class="bg-slate-50 text-[10px] font-extrabold uppercase tracking-wider text-slate-500 border-b border-slate-200">
                            <th class="px-4 py-3">Pemohon &amp; Rujukan</th>
                            <th class="px-4 py-3">Negeri</th>
                            <th class="px-4 py-3">Dokumen &amp; Fail</th>
                            <th class="px-4 py-3">Status &amp; Pegawai</th>
                            <th class="px-4 py-3 text-right">Tindakan</th>
                        </tr>
                    </thead>
                    <tbody class="text-xs">
                        <?php if (empty($documents)): ?>
                            <tr><td colspan="5" class="px-5 py-8 text-center text-slate-400 font-semibold">Belum ada dokumen sokongan dimuat naik oleh pemohon.</td></tr>
                        <?php else: foreach ($documents as $doc): ?>
                            <?= renderAdminDocRowHtml($doc) ?>
                        <?php endforeach; endif; ?>
                    </tbody>
                </table>
            </div>

            <!-- TAB 4: SECURITY AUDIT TRAIL -->
            <div id="tabPane-audit" class="admin-tab-pane hidden overflow-x-auto">
                <table class="w-full text-left border-collapse">
                    <thead>
                        <tr class="bg-slate-50 text-[10px] font-extrabold uppercase tracking-wider text-slate-500 border-b border-slate-200">
                            <th class="px-4 py-3">Masa</th>
                            <th class="px-4 py-3">Peranan</th>
                            <th class="px-4 py-3">Aktiviti / Tindakan</th>
                            <th class="px-4 py-3">Pengenalan / Rujukan</th>
                            <th class="px-4 py-3">Negeri</th>
                            <th class="px-4 py-3">Status &amp; Catatan</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 text-xs">
                        <?php if (empty($auditLogs)): ?>
                            <tr><td colspan="6" class="px-5 py-8 text-center text-slate-400 font-semibold">Tiada rekod log audit direkodkan lagi. Log masuk atau pengesahan akan dipaparkan di sini secara automatik.</td></tr>
                        <?php else: foreach ($auditLogs as $log):
                            $lRole = strtolower((string)($log['role'] ?? 'sistem'));
                            $roleBadge = $lRole === 'admin'
                                ? 'bg-indigo-100 text-indigo-800'
                                : ($lRole === 'pegawai' ? 'bg-teal-100 text-teal-800' : 'bg-blue-100 text-blue-800');
                        ?>
                        <tr class="hover:bg-slate-50/70 transition">
                            <td class="px-4 py-3 font-mono text-[11px] text-slate-500 whitespace-nowrap"><?= htmlspecialchars($log['timestamp'] ?? '-') ?></td>
                            <td class="px-4 py-3"><span class="text-[10px] font-extrabold uppercase px-2 py-0.5 rounded-full <?= $roleBadge ?>"><?= htmlspecialchars($lRole) ?></span></td>
                            <td class="px-4 py-3 font-bold text-slate-800"><?= htmlspecialchars($log['action'] ?? '-') ?></td>
                            <td class="px-4 py-3 font-mono text-[11px] text-slate-700"><?= htmlspecialchars($log['identifier'] ?? '-') ?></td>
                            <td class="px-4 py-3 text-[11px] font-semibold text-slate-600"><?= htmlspecialchars(($log['state'] ?? '') ?: 'Pusat') ?></td>
                            <td class="px-4 py-3">
                                <span class="font-bold text-slate-900 mr-1"><?= htmlspecialchars($log['status'] ?? '-') ?>:</span>
                                <span class="text-slate-600"><?= htmlspecialchars($log['notes'] ?? '') ?></span>
                            </td>
                        </tr>
                        <?php endforeach; endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </main>

    <?= renderAdminDocModalScript('adminDashboard.php') ?>
    <?php include __DIR__ . '/includes/modal_pegawai_view_doc.php'; ?>

    <script>
        function switchAdminTab(tab) {
            document.querySelectorAll('.admin-tab-pane').forEach(el => el.classList.add('hidden'));
            document.querySelectorAll('.admin-tab-btn').forEach(btn => {
                btn.classList.remove('border-indigo-600', 'text-indigo-700', 'bg-white', 'font-extrabold');
                btn.classList.add('border-transparent', 'text-slate-500', 'font-bold');
            });
            const pane = document.getElementById('tabPane-' + tab);
            const activeBtn = document.getElementById('tabBtn-' + tab);
            if (pane) pane.classList.remove('hidden');
            if (activeBtn) {
                activeBtn.classList.add('border-indigo-600', 'text-indigo-700', 'bg-white', 'font-extrabold');
                activeBtn.classList.remove('border-transparent', 'text-slate-500', 'font-bold');
            }
        }

        function filterDashApps() {
            const q = (document.getElementById('dashAppSearch').value || '').toLowerCase().trim();
            document.querySelectorAll('.dash-app-row').forEach(row => {
                const hay = row.getAttribute('data-search') || '';
                row.style.display = (!q || hay.includes(q)) ? '' : 'none';
            });
        }
    </script>
    <?php include __DIR__ . '/includes/ai_widget.php'; ?>
</body>
</html>
