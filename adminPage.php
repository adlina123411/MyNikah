<?php
require_once __DIR__ . '/includes/admin_auth.php';
$adminAuth = requireAdminAuth();
$adminName = $adminAuth['admin_name'];

$selectedState = trim((string)($_GET['state'] ?? 'Semua'));
if ($selectedState !== '' && strcasecmp($selectedState, 'Semua') !== 0) {
    $selectedState = dbNormalizeStateName($selectedState);
} else {
    $selectedState = 'Semua';
}
$selectedRole = trim((string)($_GET['role'] ?? 'Semua'));
$searchQuery = trim((string)($_GET['q'] ?? ''));
$inspectRef = trim((string)($_GET['ref'] ?? ''));

// Handle CSV Export before HTML output
if (($_GET['export'] ?? '') === 'csv') {
    $telemetry = buildAdminTelemetry();
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="mynikah_laporan_sistem_' . date('Ymd_His') . '.csv"');
    $out = fopen('php://output', 'w');
    fputcsv($out, ['No. Rujukan', 'Negeri', 'Pemohon Lelaki', 'MyKad Lelaki', 'Pasangan Perempuan', 'MyKad Perempuan', 'Kariah', 'Dokumen Lulus', 'Jumlah Dokumen', 'Status Permohonan', 'Tarikh']);
    foreach ($telemetry['applications'] as $row) {
        if ($selectedState !== 'Semua' && strcasecmp($row['state'] ?? '', $selectedState) !== 0) continue;
        $dp = $row['doc_progress'] ?? ['approved' => 0, 'total' => 0];
        fputcsv($out, [
            $row['reference_no'] ?? '',
            $row['state'] ?? '',
            $row['groom_name'] ?? '',
            $row['groom_ic'] ?? '',
            $row['bride_name'] ?? '',
            $row['bride_ic'] ?? '',
            $row['kariah'] ?? '',
            $dp['approved'],
            $dp['total'],
            $row['status'] ?? '',
            $row['created_at'] ?? ''
        ]);
    }
    fclose($out);
    exit();
}

$actionResult = handleAdminPostAction($adminName);
$success_msg = $actionResult['success'];
$error_msg = $actionResult['error'];

$telemetry = buildAdminTelemetry();
$allApps = $telemetry['applications'];
$allDocs = $telemetry['documents'];
$stateMetrics = $telemetry['stateMetrics'];
$registeredUsers = $telemetry['registeredUsers'];
$auditLogs = dbGetAuditLogs(100, $selectedRole);

// Filter applications & documents for state/query
$filteredApps = array_values(array_filter($allApps, function($a) use ($selectedState, $searchQuery) {
    if ($selectedState !== 'Semua' && strcasecmp($a['state'] ?? '', $selectedState) !== 0) return false;
    if ($searchQuery !== '') {
        $hay = strtolower(($a['reference_no'] ?? '') . ' ' . ($a['groom_name'] ?? '') . ' ' . ($a['bride_name'] ?? '') . ' ' . ($a['groom_ic'] ?? '') . ' ' . ($a['state'] ?? ''));
        if (strpos($hay, strtolower($searchQuery)) === false) return false;
    }
    return true;
}));

$filteredDocs = array_values(array_filter($allDocs, function($d) use ($selectedState, $searchQuery) {
    if ($selectedState !== 'Semua' && strcasecmp($d['state'] ?? '', $selectedState) !== 0) return false;
    if ($searchQuery !== '') {
        $hay = strtolower(($d['reference_no'] ?? '') . ' ' . ($d['applicant_name'] ?? '') . ' ' . ($d['doc_name'] ?? '') . ' ' . ($d['file_name'] ?? ''));
        if (strpos($hay, strtolower($searchQuery)) === false) return false;
    }
    return true;
}));

$filteredUsers = array_values(array_filter($registeredUsers, function($u) use ($selectedState, $searchQuery) {
    if ($selectedState !== 'Semua' && strcasecmp(dbNormalizeStateName($u['state'] ?? ''), $selectedState) !== 0) return false;
    if ($searchQuery !== '') {
        $hay = strtolower(($u['ic_no'] ?? '') . ' ' . ($u['full_name'] ?? '') . ' ' . ($u['email'] ?? ''));
        if (strpos($hay, strtolower($searchQuery)) === false) return false;
    }
    return true;
}));

// Optional single-applicant Dossier Inspection
$dossierApp = null;
$dossierDocs = [];
$dossierOfficer = null;
if ($inspectRef !== '') {
    $dossierApp = dbGetApplication($inspectRef);
    if (!$dossierApp) {
        foreach ($allApps as $a) {
            if (strcasecmp($a['reference_no'] ?? '', $inspectRef) === 0) {
                $dossierApp = $a;
                break;
            }
        }
    }
    $dossierState = dbNormalizeStateName($dossierApp['groom_state'] ?? ($dossierApp['state_jurisdiction'] ?? ($dossierApp['state'] ?? 'Melaka')));
    $dossierOfficer = dbGetOfficerForState($dossierState);
    $dossierDocs = dbGetAllUploadedDocuments('', '', $inspectRef);
}

$selfQueryUrl = 'adminPage.php' . ($inspectRef !== '' ? '?ref=' . urlencode($inspectRef) : ($selectedState !== 'Semua' ? '?state=' . urlencode($selectedState) : ''));
?>
<!DOCTYPE html>
<html lang="ms" class="scroll-smooth">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Halaman Pemantauan Pemohon &amp; Pentadbir Sistem • MyNikah</title>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css" crossorigin="anonymous" referrerpolicy="no-referrer" />
    <script src="https://cdn.tailwindcss.com"></script>
    <style>
        body { font-family: 'Plus Jakarta Sans', sans-serif; background-color: #0b172a; }
        .bg-figma-pattern { background-color: #0b172a; background-image: radial-gradient(#1e293b 1px, transparent 1px); background-size: 18px 18px; }
    </style>
</head>
<body class="bg-figma-pattern min-h-screen text-slate-800 antialiased flex flex-col">

    <?= renderAdminNavbar('monitor', $adminName) ?>

    <main class="max-w-7xl w-full mx-auto px-4 sm:px-6 lg:px-8 py-6 sm:py-8 space-y-6 flex-1">

        <?php if (!empty($success_msg)): ?>
        <div class="p-4 rounded-2xl bg-emerald-50 border border-emerald-300 text-emerald-800 text-xs font-bold flex items-center justify-between shadow-xs">
            <div class="flex items-center gap-2.5">
                <i class="fa-solid fa-circle-check text-emerald-600 text-base"></i>
                <span><?= htmlspecialchars($success_msg) ?></span>
            </div>
            <button type="button" onclick="this.parentElement.remove()" class="text-emerald-600"><i class="fa-solid fa-xmark"></i></button>
        </div>
        <?php endif; ?>

        <?php if (!empty($error_msg)): ?>
        <div class="p-4 rounded-2xl bg-rose-50 border border-rose-300 text-rose-800 text-xs font-bold flex items-center justify-between shadow-xs">
            <div class="flex items-center gap-2.5">
                <i class="fa-solid fa-triangle-exclamation text-rose-600 text-base"></i>
                <span><?= htmlspecialchars($error_msg) ?></span>
            </div>
            <button type="button" onclick="this.parentElement.remove()" class="text-rose-600"><i class="fa-solid fa-xmark"></i></button>
        </div>
        <?php endif; ?>

        <?php if ($inspectRef !== ''): ?>
        <!-- ========================================================== -->
        <!-- SINGLE APPLICANT DOSSIER INSPECTOR                         -->
        <!-- ========================================================== -->
        <div class="flex items-center justify-between gap-3">
            <a href="adminPage.php" class="inline-flex items-center gap-2 px-3.5 py-2 bg-white hover:bg-slate-50 border border-slate-300 rounded-xl text-xs font-bold text-slate-700 transition">
                <i class="fa-solid fa-arrow-left"></i>
                <span>Kembali ke Pemantauan Penuh</span>
            </a>
            <a href="adminDashboard.php" class="text-xs font-bold text-indigo-300 hover:text-white hover:underline transition">Ke Papan Pemuka &rarr;</a>
        </div>

        <div class="bg-white rounded-3xl border border-slate-200 shadow-md overflow-hidden">
            <div class="bg-[#0b172a] text-white p-6 flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                <div class="space-y-1">
                    <div class="flex items-center gap-2 flex-wrap">
                        <span class="bg-indigo-600 text-white font-mono font-bold text-xs px-2.5 py-0.5 rounded">NO. RUJUKAN: <?= htmlspecialchars($inspectRef) ?></span>
                        <?php if ($dossierOfficer): ?>
                            <span class="bg-slate-800 text-slate-200 text-[10px] font-bold px-2.5 py-0.5 rounded"><?= htmlspecialchars($dossierOfficer['badge']) ?></span>
                        <?php endif; ?>
                    </div>
                    <?php if ($dossierApp): ?>
                        <h1 class="text-lg sm:text-xl font-extrabold text-white">
                            <?= htmlspecialchars($dossierApp['groom_name'] ?? 'Pemohon') ?> &amp; <?= htmlspecialchars($dossierApp['bride_name'] ?? 'Pasangan') ?>
                        </h1>
                        <p class="text-xs text-slate-300">
                            Negeri Bidang Kuasa: <strong><?= htmlspecialchars($dossierApp['groom_state'] ?? ($dossierApp['state_jurisdiction'] ?? ($dossierApp['state'] ?? '-'))) ?></strong>
                            • Kariah: <?= htmlspecialchars($dossierApp['kariah_zone'] ?? ($dossierApp['kariah'] ?? '-')) ?>
                        </p>
                    <?php else: ?>
                        <h1 class="text-lg font-extrabold text-white">Rekod Permohonan Tidak Dijumpai</h1>
                    <?php endif; ?>
                </div>
                <?php if ($dossierApp): ?>
                    <form action="<?= htmlspecialchars($selfQueryUrl) ?>" method="POST">
                        <input type="hidden" name="action" value="admin_approve_app">
                        <input type="hidden" name="app_ref" value="<?= htmlspecialchars($inspectRef) ?>">
                        <input type="hidden" name="app_state" value="<?= htmlspecialchars($dossierApp['groom_state'] ?? ($dossierApp['state'] ?? 'Melaka')) ?>">
                        <button type="submit" class="px-4 py-2.5 bg-emerald-600 hover:bg-emerald-700 text-white font-extrabold text-xs rounded-xl shadow-xs transition flex items-center gap-2">
                            <i class="fa-solid fa-check-double"></i>
                            <span>Sahkan &amp; Luluskan Permohonan</span>
                        </button>
                    </form>
                <?php endif; ?>
            </div>

            <?php if ($dossierApp): ?>
            <div class="p-6 space-y-6">
                <div class="grid grid-cols-1 md:grid-cols-3 gap-4 text-xs">
                    <div class="p-4 rounded-2xl bg-slate-50 border border-slate-200 space-y-1.5">
                        <span class="text-[10px] font-extrabold text-blue-700 uppercase">Maklumat Pemohon (Lelaki)</span>
                        <strong class="block text-sm text-slate-900"><?= htmlspecialchars($dossierApp['groom_name'] ?? '-') ?></strong>
                        <p class="text-slate-600 font-mono">MyKad: <?= htmlspecialchars($dossierApp['groom_ic'] ?? ($dossierApp['user_ic'] ?? '-')) ?></p>
                        <p class="text-slate-600">Tel: <?= htmlspecialchars($dossierApp['groom_phone'] ?? ($dossierApp['user_phone'] ?? '-')) ?></p>
                        <p class="text-slate-600">Emel: <?= htmlspecialchars($dossierApp['groom_email'] ?? ($dossierApp['user_email'] ?? '-')) ?></p>
                    </div>
                    <div class="p-4 rounded-2xl bg-slate-50 border border-slate-200 space-y-1.5">
                        <span class="text-[10px] font-extrabold text-pink-700 uppercase">Maklumat Pasangan (Perempuan)</span>
                        <strong class="block text-sm text-slate-900"><?= htmlspecialchars($dossierApp['bride_name'] ?? '-') ?></strong>
                        <p class="text-slate-600 font-mono">MyKad: <?= htmlspecialchars($dossierApp['bride_ic'] ?? '-') ?></p>
                        <p class="text-slate-600">Tel: <?= htmlspecialchars($dossierApp['bride_phone'] ?? '-') ?></p>
                        <p class="text-slate-600">Negeri: <?= htmlspecialchars($dossierApp['bride_state'] ?? '-') ?></p>
                    </div>
                    <div class="p-4 rounded-2xl bg-indigo-50/60 border border-indigo-200 space-y-1.5">
                        <span class="text-[10px] font-extrabold text-indigo-700 uppercase">Pegawai Pentadbiran Ditugaskan</span>
                        <strong class="block text-sm text-slate-900"><?= htmlspecialchars($dossierOfficer['name'] ?? '-') ?></strong>
                        <p class="text-slate-600"><?= htmlspecialchars($dossierOfficer['dept'] ?? '-') ?></p>
                        <p class="text-slate-600">Sistem: <strong><?= htmlspecialchars($dossierOfficer['system'] ?? '-') ?></strong></p>
                        <p class="text-slate-600">Status Permohonan: <strong class="text-indigo-800"><?= htmlspecialchars($dossierApp['status'] ?? 'DIHANTAR') ?></strong></p>
                    </div>
                </div>

                <div class="border border-slate-200 rounded-2xl overflow-hidden">
                    <div class="px-4 py-3 bg-slate-50 border-b border-slate-200 flex items-center justify-between">
                        <strong class="text-xs font-extrabold text-slate-900">Dokumen Sokongan Dimuat Naik (<?= count($dossierDocs) ?> Fail)</strong>
                        <span class="text-[11px] text-slate-500">Klik "Lihat Fail" untuk pratonton dokumen pemohon</span>
                    </div>
                    <div class="overflow-x-auto">
                        <table class="w-full text-left border-collapse">
                            <tbody class="text-xs">
                                <?php if (empty($dossierDocs)): ?>
                                    <tr><td colspan="5" class="px-4 py-6 text-center text-slate-400 font-semibold">Tiada dokumen sokongan dimuat naik untuk nombor rujukan ini lagi.</td></tr>
                                <?php else: foreach ($dossierDocs as $d): ?>
                                    <?= renderAdminDocRowHtml($d) ?>
                                <?php endforeach; endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
            <?php endif; ?>
        </div>

        <?php else: ?>
        <!-- ========================================================== -->
        <!-- DUAL SYSTEM MONITORING PAGE (PEMOHON & PENTADBIR SISTEM)   -->
        <!-- ========================================================== -->
        <div class="bg-white p-5 sm:p-6 rounded-3xl border border-slate-200 shadow-xs space-y-4">
            <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-4">
                <div>
                    <h1 class="text-xl font-extrabold text-slate-900">Halaman Pemantauan Sistem: Pemohon &amp; Pentadbir</h1>
                    <p class="text-xs text-slate-500">Saring mengikut negeri atau carian untuk memantau akaun pemohon, dokumen sokongan, pegawai negeri, dan log aktiviti.</p>
                </div>
                <div class="flex flex-wrap items-center gap-2">
                    <a href="adminPage.php?export=csv<?= $selectedState !== 'Semua' ? '&state=' . urlencode($selectedState) : '' ?>" class="px-3.5 py-2 bg-emerald-600 hover:bg-emerald-700 text-white font-bold text-xs rounded-xl transition flex items-center gap-1.5">
                        <i class="fa-solid fa-download"></i>
                        <span>Muat Turun CSV</span>
                    </a>
                </div>
            </div>

            <form action="adminPage.php" method="GET" class="grid grid-cols-1 sm:grid-cols-4 gap-3 pt-2 border-t border-slate-100">
                <div>
                    <label class="block text-[10px] font-extrabold text-slate-500 uppercase mb-1">Negeri Bidang Kuasa</label>
                    <select name="state" class="w-full text-xs font-semibold bg-slate-50 border border-slate-200 rounded-xl px-3 py-2.5 outline-none focus:border-indigo-500">
                        <option value="Semua" <?= $selectedState === 'Semua' ? 'selected' : '' ?>>Semua 16 Negeri &amp; Wilayah</option>
                        <?php foreach (array_keys($stateMetrics) as $stName): ?>
                            <option value="<?= htmlspecialchars($stName) ?>" <?= $selectedState === $stName ? 'selected' : '' ?>><?= htmlspecialchars($stName) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div>
                    <label class="block text-[10px] font-extrabold text-slate-500 uppercase mb-1">Peranan Log Audit</label>
                    <select name="role" class="w-full text-xs font-semibold bg-slate-50 border border-slate-200 rounded-xl px-3 py-2.5 outline-none focus:border-indigo-500">
                        <option value="Semua" <?= $selectedRole === 'Semua' ? 'selected' : '' ?>>Semua Peranan</option>
                        <option value="pemohon" <?= $selectedRole === 'pemohon' ? 'selected' : '' ?>>Pemohon</option>
                        <option value="pegawai" <?= $selectedRole === 'pegawai' ? 'selected' : '' ?>>Pegawai Pentadbiran</option>
                        <option value="admin" <?= $selectedRole === 'admin' ? 'selected' : '' ?>>Pentadbir Sistem</option>
                    </select>
                </div>
                <div>
                    <label class="block text-[10px] font-extrabold text-slate-500 uppercase mb-1">Carian Nama / Rujukan / MyKad</label>
                    <input type="text" name="q" value="<?= htmlspecialchars($searchQuery) ?>" placeholder="Contoh: MNK-2025 atau 990101..." class="w-full text-xs bg-slate-50 border border-slate-200 rounded-xl px-3 py-2.5 outline-none focus:border-indigo-500">
                </div>
                <div class="flex items-end gap-2">
                    <button type="submit" class="flex-1 py-2.5 bg-indigo-600 hover:bg-indigo-700 text-white font-bold text-xs rounded-xl transition">Tapis Rekod</button>
                    <a href="adminPage.php" class="px-3.5 py-2.5 bg-slate-100 hover:bg-slate-200 text-slate-700 font-bold text-xs rounded-xl transition">Reset</a>
                </div>
            </form>
        </div>

        <!-- DUAL PANELS: PEMOHON vs PEGAWAI PENTADBIRAN -->
        <div class="grid grid-cols-1 xl:grid-cols-2 gap-6">

            <!-- PANEL 1: PEMANTAUAN PEMOHON -->
            <section class="bg-white rounded-3xl border border-slate-200 shadow-xs overflow-hidden flex flex-col">
                <div class="p-5 border-b border-slate-100 bg-blue-50/40 flex items-center justify-between gap-3">
                    <div class="flex items-center gap-2.5">
                        <div class="w-9 h-9 rounded-xl bg-blue-600 text-white flex items-center justify-center text-sm"><i class="fa-solid fa-users"></i></div>
                        <div>
                            <h2 class="text-sm font-extrabold text-slate-900">Pemantauan Pemohon &amp; Permohonan</h2>
                            <p class="text-[11px] text-slate-500"><?= count($filteredApps) ?> permohonan • <?= count($filteredUsers) ?> akaun berdaftar</p>
                        </div>
                    </div>
                </div>
                <div class="overflow-x-auto max-h-[420px] overflow-y-auto">
                    <table class="w-full text-left border-collapse">
                        <thead class="sticky top-0 bg-slate-50 z-10">
                            <tr class="text-[10px] font-extrabold uppercase tracking-wider text-slate-500 border-b border-slate-200">
                                <th class="px-4 py-3">Rujukan &amp; Pasangan</th>
                                <th class="px-4 py-3">Negeri</th>
                                <th class="px-4 py-3">Dokumen / Status</th>
                                <th class="px-4 py-3 text-right">Dokumen</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100 text-xs">
                            <?php if (empty($filteredApps)): ?>
                                <tr><td colspan="4" class="px-4 py-8 text-center text-slate-400 font-semibold">Tiada rekod pemohon bagi tapisan ini.</td></tr>
                            <?php else: foreach ($filteredApps as $app):
                                $ref = $app['reference_no'] ?? '-';
                                $dp = $app['doc_progress'];
                            ?>
                            <tr class="hover:bg-slate-50/70 transition">
                                <td class="px-4 py-3">
                                    <span class="font-mono font-bold text-indigo-700 block"><?= htmlspecialchars($ref) ?></span>
                                    <strong class="text-slate-900 block"><?= htmlspecialchars($app['groom_name'] ?? '-') ?></strong>
                                    <span class="text-[10px] text-slate-500">&amp; <?= htmlspecialchars($app['bride_name'] ?? '-') ?></span>
                                </td>
                                <td class="px-4 py-3">
                                    <span class="bg-slate-100 text-slate-800 font-bold text-[10px] px-2 py-0.5 rounded-lg"><?= htmlspecialchars($app['state'] ?? '-') ?></span>
                                    <span class="block text-[10px] text-slate-400 mt-1"><?= htmlspecialchars($app['kariah'] ?? '-') ?></span>
                                </td>
                                <td class="px-4 py-3">
                                    <span class="text-[11px] font-bold text-slate-700 block"><?= $dp['approved'] ?>/<?= $dp['total'] ?> Dokumen</span>
                                    <span class="inline-block mt-1 text-[10px] font-extrabold px-2 py-0.5 rounded-full <?= $app['is_approved'] ? 'bg-emerald-100 text-emerald-800' : 'bg-amber-100 text-amber-800' ?>">
                                        <?= htmlspecialchars($app['status'] ?? 'DIHANTAR') ?>
                                    </span>
                                </td>
                                <td class="px-4 py-3 text-right">
                                    <a href="adminPage.php?ref=<?= urlencode($ref) ?>" class="inline-flex items-center gap-1 px-2.5 py-1.5 bg-slate-900 hover:bg-blue-600 text-white font-bold text-[10px] rounded-lg transition">
                                        <span>Lihat</span>
                                    </a>
                                </td>
                            </tr>
                            <?php endforeach; endif; ?>
                        </tbody>
                    </table>
                </div>
            </section>

            <!-- PANEL 2: PEMANTAUAN PENTADBIR & PEGAWAI NEGERI -->
            <section class="bg-white rounded-3xl border border-slate-200 shadow-xs overflow-hidden flex flex-col">
                <div class="p-5 border-b border-slate-100 bg-indigo-50/40 flex items-center justify-between gap-3 flex-wrap">
                    <div class="flex items-center gap-2.5">
                        <div class="w-9 h-9 rounded-xl bg-indigo-600 text-white flex items-center justify-center text-sm"><i class="fa-solid fa-building-user"></i></div>
                        <div>
                            <h2 class="text-sm font-extrabold text-slate-900">Pemantauan Pegawai &amp; Pentadbir Negeri</h2>
                            <p class="text-[11px] text-slate-500">Kawalan dokumen &amp; beban kes bagi <?= $selectedState === 'Semua' ? '16 Negeri' : htmlspecialchars($selectedState) ?></p>
                        </div>
                    </div>
                    <div class="flex items-center gap-1.5">
                        <form action="<?= htmlspecialchars($selfQueryUrl) ?>" method="POST" class="inline">
                            <input type="hidden" name="action" value="admin_approve_state_docs">
                            <input type="hidden" name="target_state" value="<?= htmlspecialchars($selectedState) ?>">
                            <button type="submit" class="px-2.5 py-1.5 bg-emerald-600 hover:bg-emerald-700 text-white font-bold text-[10px] rounded-lg transition">Luluskan Semua Dokumen</button>
                        </form>
                        <form action="<?= htmlspecialchars($selfQueryUrl) ?>" method="POST" class="inline">
                            <input type="hidden" name="action" value="admin_reset_state_docs">
                            <input type="hidden" name="target_state" value="<?= htmlspecialchars($selectedState) ?>">
                            <button type="submit" class="px-2.5 py-1.5 bg-white hover:bg-amber-50 text-amber-700 border border-amber-300 font-bold text-[10px] rounded-lg transition">Set Semula Dokumen</button>
                        </form>
                    </div>
                </div>
                <div class="overflow-x-auto max-h-[420px] overflow-y-auto">
                    <table class="w-full text-left border-collapse">
                        <thead class="sticky top-0 bg-slate-50 z-10">
                            <tr class="text-[10px] font-extrabold uppercase tracking-wider text-slate-500 border-b border-slate-200">
                                <th class="px-4 py-3">Negeri &amp; ID Pegawai</th>
                                <th class="px-4 py-3">Pegawai Bertugas</th>
                                <th class="px-4 py-3 text-center">Kes (Lulus/Tunggu)</th>
                                <th class="px-4 py-3 text-center">Dokumen</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100 text-xs">
                            <?php foreach ($stateMetrics as $stName => $sm):
                                if ($selectedState !== 'Semua' && strcasecmp($stName, $selectedState) !== 0) continue;
                            ?>
                            <tr class="hover:bg-slate-50/70 transition">
                                <td class="px-4 py-3">
                                    <strong class="text-slate-900 block"><?= htmlspecialchars($stName) ?></strong>
                                    <span class="font-mono text-[10px] font-bold text-indigo-700 bg-indigo-50 px-1.5 py-0.5 rounded"><?= htmlspecialchars($sm['officer_id']) ?></span>
                                </td>
                                <td class="px-4 py-3">
                                    <span class="font-semibold text-slate-800 block"><?= htmlspecialchars($sm['name']) ?></span>
                                    <span class="text-[10px] text-slate-500"><?= htmlspecialchars($sm['badge']) ?></span>
                                </td>
                                <td class="px-4 py-3 text-center">
                                    <span class="font-bold text-emerald-700"><?= $sm['apps_approved'] ?></span> / <span class="font-bold text-amber-600"><?= $sm['apps_pending'] ?></span>
                                </td>
                                <td class="px-4 py-3 text-center">
                                    <span class="font-bold text-slate-800"><?= $sm['docs_approved'] ?> / <?= $sm['docs_total'] ?></span>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </section>
        </div>

        <!-- FULL DOCUMENT MONITORING SECTION -->
        <section class="bg-white rounded-3xl border border-slate-200 shadow-xs overflow-hidden">
            <div class="p-5 border-b border-slate-200 bg-slate-50/70 flex items-center justify-between">
                <div>
                    <h2 class="text-sm font-extrabold text-slate-900">Pemantauan Dokumen Sokongan Pemohon (<?= count($filteredDocs) ?> Fail)</h2>
                    <p class="text-[11px] text-slate-500">Semak fail fizikal yang dimuat naik oleh pemohon atau sahkan status pengesahan bagi pihak negeri.</p>
                </div>
            </div>
            <div class="overflow-x-auto">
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
                        <?php if (empty($filteredDocs)): ?>
                            <tr><td colspan="5" class="px-5 py-8 text-center text-slate-400 font-semibold">Tiada fail dokumen sokongan dijumpai bagi tapisan ini.</td></tr>
                        <?php else: foreach ($filteredDocs as $doc): ?>
                            <?= renderAdminDocRowHtml($doc) ?>
                        <?php endforeach; endif; ?>
                    </tbody>
                </table>
            </div>
        </section>

        <!-- SECURITY & ACTIVITY AUDIT FEED -->
        <section class="bg-white rounded-3xl border border-slate-200 shadow-xs overflow-hidden">
            <div class="p-5 border-b border-slate-200 bg-slate-50/70 flex items-center justify-between">
                <div>
                    <h2 class="text-sm font-extrabold text-slate-900">Log Audit Keselamatan &amp; Aktiviti Sistem (<?= count($auditLogs) ?> Rekod)</h2>
                    <p class="text-[11px] text-slate-500">Jejak audit masa nyata bagi percubaan log masuk Pemohon, Pegawai Pentadbiran, dan Pentadbir Sistem.</p>
                </div>
            </div>
            <div class="overflow-x-auto max-h-96 overflow-y-auto">
                <table class="w-full text-left border-collapse">
                    <thead class="sticky top-0 bg-slate-50">
                        <tr class="text-[10px] font-extrabold uppercase tracking-wider text-slate-500 border-b border-slate-200">
                            <th class="px-4 py-3">Masa</th>
                            <th class="px-4 py-3">Peranan</th>
                            <th class="px-4 py-3">Tindakan</th>
                            <th class="px-4 py-3">Pengenalan</th>
                            <th class="px-4 py-3">Negeri</th>
                            <th class="px-4 py-3">Status &amp; Nota</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 text-xs">
                        <?php if (empty($auditLogs)): ?>
                            <tr><td colspan="6" class="px-5 py-8 text-center text-slate-400 font-semibold">Belum ada rekod log audit bagi tapisan ini.</td></tr>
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
        </section>
        <?php endif; ?>

    </main>

    <?= renderAdminDocModalScript($selfQueryUrl) ?>
    <?php include __DIR__ . '/includes/modal_pegawai_view_doc.php'; ?>
    <?php include __DIR__ . '/includes/ai_widget.php'; ?>
</body>
</html>
