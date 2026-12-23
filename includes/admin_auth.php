<?php
/**
 * SHARED PENTADBIR SISTEM GUARD, TELEMETRY AGGREGATOR & NAVIGATION
 * Memastikan pengasingan akses Pentadbir dan penyelarasan data Pemohon + Pegawai.
 */
if (session_status() === PHP_SESSION_NONE) {
    @session_start();
}

require_once __DIR__ . '/../config/db.php';

function requireAdminAuth() {
    if (empty($_SESSION['admin']) || $_SESSION['admin'] !== true) {
        header('Location: login.php?auth_required=1');
        exit();
    }
    return [
        'admin_name' => $_SESSION['username'] ?? 'Pentadbir Sistem MyNikah',
        'admin_id' => $_SESSION['user_id'] ?? 8
    ];
}

function handleAdminPostAction($adminName) {
    $result = ['success' => '', 'error' => ''];
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        return $result;
    }
    $action = $_POST['action'] ?? '';

    if ($action === 'admin_approve_app') {
        $appRef = trim((string)($_POST['app_ref'] ?? ''));
        $appState = dbNormalizeStateName($_POST['app_state'] ?? 'Melaka');
        if ($appRef !== '') {
            dbOfficerApprove($appRef, $adminName . ' (Pentadbir Sistem)', 'Pentadbir Pusat MyNikah • ' . $appState, 'LULUS', 'Diluluskan melalui pemantauan Pentadbir Sistem');
            $result['success'] = "Permohonan $appRef ($appState) telah berjaya disahkan dan DILULUSKAN oleh Pentadbir Sistem.";
        }
    } elseif ($action === 'admin_update_doc') {
        $docKey = trim((string)($_POST['doc_id'] ?? ''));
        $docStatus = ($_POST['doc_status'] ?? 'Approved') === 'Rejected' ? 'Rejected' : 'Approved';
        $docState = dbNormalizeStateName($_POST['doc_state'] ?? '');
        $remarks = trim((string)($_POST['doc_remarks'] ?? ''));
        if ($remarks === '') {
            $remarks = ($docStatus === 'Approved')
                ? "Disahkan oleh Pentadbir Sistem ($adminName)"
                : "Ditolak oleh Pentadbir Sistem ($adminName). Sila muat naik salinan yang jelas.";
        }
        if ($docKey !== '') {
            $ok = dbUpdateDocApproval($docKey, $docStatus, $adminName . ' (Pentadbir)', $remarks, $docState);
            if ($ok) {
                dbAppendAuditLog('ADMIN_DOC_' . strtoupper($docStatus), 'admin', $docKey, strtoupper($docStatus), $remarks, $docState);
                $result['success'] = "Status dokumen ($docKey) berjaya dikemaskini kepada $docStatus.";
            } else {
                $result['error'] = "Dokumen ($docKey) tidak dijumpai dalam rekod negeri berkenaan.";
            }
        }
    } elseif ($action === 'admin_approve_state_docs') {
        $targetState = trim((string)($_POST['target_state'] ?? 'Semua'));
        dbApproveAllUploadedDocs($adminName . ' (Pentadbir)', $targetState);
        dbAppendAuditLog('ADMIN_BULK_DOC_APPROVE', 'admin', $targetState, 'LULUS', 'Kelulusan pukal dokumen negeri ' . $targetState, $targetState !== 'Semua' ? $targetState : '');
        $result['success'] = "Semua dokumen sokongan bagi negeri $targetState telah berjaya diluluskan.";
    } elseif ($action === 'admin_reset_state_docs') {
        $targetState = trim((string)($_POST['target_state'] ?? 'Semua'));
        dbResetUploadedDocsByState($targetState);
        dbAppendAuditLog('ADMIN_RESET_DOCS', 'admin', $targetState, 'RESET', 'Set semula status dokumen bagi ' . $targetState, $targetState !== 'Semua' ? $targetState : '');
        $result['success'] = "Status dokumen sokongan bagi ($targetState) telah dikembalikan kepada Menunggu Kelulusan.";
    }

    return $result;
}

function buildAdminTelemetry() {
    $applications = dbGetOfficerQueue('Semua');
    $documents = dbGetAllUploadedDocuments();
    $stateDirectory = dbGetAdminSystemStateDirectory();
    $auditLogs = dbGetAuditLogs(80);
    $appRegistry = dbReadJsonStore('app_registry.json');
    $docsRegistry = dbReadJsonStore('docs_registry.json');

    $db = getDB();
    $dbConnected = ($db !== null);
    $registeredUsers = [];
    if ($db) {
        try {
            $stmt = $db->query("SELECT id, ic_no, full_name, email, phone_no, role, state, department, created_at FROM users ORDER BY id DESC LIMIT 100");
            $registeredUsers = $stmt->fetchAll() ?: [];
        } catch (Exception $e) {
            $registeredUsers = [];
        }
    }
    // Merge JSON registered applicants if missing from DB list
    $seenUserIc = [];
    foreach ($registeredUsers as $u) {
        $seenUserIc[strtoupper(preg_replace('/[^a-zA-Z0-9_]/', '', (string)($u['ic_no'] ?? '')))] = true;
    }
    foreach ($appRegistry as $rec) {
        $cleanIc = strtoupper(preg_replace('/[^a-zA-Z0-9_]/', '', (string)($rec['ic_no'] ?? '')));
        if ($cleanIc !== '' && !isset($seenUserIc[$cleanIc])) {
            $seenUserIc[$cleanIc] = true;
            $registeredUsers[] = [
                'id' => $rec['user_id'] ?? crc32($cleanIc),
                'ic_no' => $rec['ic_no'] ?? '-',
                'full_name' => $rec['full_name'] ?? 'Pemohon Baharu',
                'email' => $rec['email'] ?? '-',
                'phone_no' => $rec['phone_no'] ?? '-',
                'role' => 'pemohon',
                'state' => dbNormalizeStateName($rec['groom_state'] ?? ($rec['state'] ?? 'Melaka')),
                'department' => 'Pendaftaran Dalam Talian',
                'created_at' => $rec['created_at'] ?? date('Y-m-d H:i:s')
            ];
        }
    }

    // Aggregate per-application document progress & state stats
    $docsByRef = [];
    $docStats = ['total' => count($documents), 'pending' => 0, 'approved' => 0, 'rejected' => 0];
    $stateMetrics = [];

    foreach ($stateDirectory as $sRow) {
        $sName = $sRow['state'];
        $stateMetrics[$sName] = array_merge($sRow, [
            'apps_total' => 0,
            'apps_pending' => 0,
            'apps_approved' => 0,
            'docs_total' => 0,
            'docs_pending' => 0,
            'docs_approved' => 0,
            'docs_rejected' => 0
        ]);
    }

    foreach ($documents as $doc) {
        $st = $doc['approval_status'] ?? 'Pending';
        $dState = dbNormalizeStateName($doc['state'] ?? 'Melaka');
        $dRef = $doc['reference_no'] ?? '';

        if ($st === 'Approved') $docStats['approved']++;
        elseif ($st === 'Rejected') $docStats['rejected']++;
        else $docStats['pending']++;

        if ($dRef !== '') {
            if (!isset($docsByRef[$dRef])) {
                $docsByRef[$dRef] = ['total' => 0, 'approved' => 0, 'pending' => 0, 'rejected' => 0];
            }
            $docsByRef[$dRef]['total']++;
            if ($st === 'Approved') $docsByRef[$dRef]['approved']++;
            elseif ($st === 'Rejected') $docsByRef[$dRef]['rejected']++;
            else $docsByRef[$dRef]['pending']++;
        }

        if (isset($stateMetrics[$dState])) {
            $stateMetrics[$dState]['docs_total']++;
            if ($st === 'Approved') $stateMetrics[$dState]['docs_approved']++;
            elseif ($st === 'Rejected') $stateMetrics[$dState]['docs_rejected']++;
            else $stateMetrics[$dState]['docs_pending']++;
        }
    }

    $appStats = ['total' => count($applications), 'pending' => 0, 'approved' => 0, 'rejected' => 0];
    foreach ($applications as &$app) {
        $aState = dbNormalizeStateName($app['state'] ?? 'Melaka');
        $app['state'] = $aState;
        $aStatus = strtoupper((string)($app['status'] ?? 'DIHANTAR'));
        $isAppApproved = ($aStatus === 'LULUS' || $aStatus === 'APPROVED');
        $isAppRejected = ($aStatus === 'DITOLAK' || $aStatus === 'REJECTED');
        $app['is_approved'] = $isAppApproved;
        $app['doc_progress'] = $docsByRef[$app['reference_no'] ?? ''] ?? ['total' => 0, 'approved' => 0, 'pending' => 0, 'rejected' => 0];

        if ($isAppApproved) $appStats['approved']++;
        elseif ($isAppRejected) $appStats['rejected']++;
        else $appStats['pending']++;

        if (isset($stateMetrics[$aState])) {
            $stateMetrics[$aState]['apps_total']++;
            if ($isAppApproved) $stateMetrics[$aState]['apps_approved']++;
            else $stateMetrics[$aState]['apps_pending']++;
        }
    }
    unset($app);

    $pemohonUsersCount = 0;
    foreach ($registeredUsers as $ru) {
        if (strtolower((string)($ru['role'] ?? 'pemohon')) === 'pemohon') {
            $pemohonUsersCount++;
        }
    }

    return [
        'applications' => $applications,
        'documents' => $documents,
        'docsByRef' => $docsByRef,
        'stateDirectory' => $stateDirectory,
        'stateMetrics' => $stateMetrics,
        'auditLogs' => $auditLogs,
        'registeredUsers' => $registeredUsers,
        'pemohonUsersCount' => $pemohonUsersCount,
        'appStats' => $appStats,
        'docStats' => $docStats,
        'health' => [
            'db_online' => $dbConnected,
            'app_registry_count' => is_array($appRegistry) ? count($appRegistry) : 0,
            'docs_registry_count' => is_array($docsRegistry) ? count($docsRegistry) : 0,
            'audit_count' => count($auditLogs)
        ]
    ];
}

function renderAdminNavbar($activePage, $adminName) {
    $isDash = ($activePage === 'dashboard');
    $isMonitor = ($activePage === 'monitor');
    $navDash = $isDash
        ? 'bg-white text-slate-900 font-bold px-4 py-1.5 rounded-full shadow-xs text-xs tracking-tight transition'
        : 'text-slate-600 hover:text-blue-600 font-semibold px-3.5 py-1.5 rounded-full text-xs tracking-tight transition';
    $navMonitor = $isMonitor
        ? 'bg-white text-slate-900 font-bold px-4 py-1.5 rounded-full shadow-xs text-xs tracking-tight transition'
        : 'text-slate-600 hover:text-blue-600 font-semibold px-3.5 py-1.5 rounded-full text-xs tracking-tight transition';

    return '<nav class="w-full bg-white border-b border-slate-200/70 sticky top-0 z-40 shadow-[0_2px_12px_rgba(0,0,0,0.03)] backdrop-blur-md bg-white/95">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-3 flex items-center justify-between gap-4">
            <!-- Left: MyNikahLogo2_dark -->
            <a href="adminDashboard.php" class="flex items-center group shrink-0">
                <img src="images/MyNikahLogo2_dark.png" alt="MyNikah • Portal Hal Ehwal Perkahwinan Islam Malaysia" class="h-12 sm:h-14 md:h-16 w-auto object-contain group-hover:scale-[1.02] transition-transform">
            </a>

            <!-- Center: Pill Navigation Container (Desktop) -->
            <div class="hidden lg:flex items-center bg-slate-100/80 p-1.5 rounded-full border border-slate-200/70">
                <a href="adminDashboard.php" class="' . $navDash . '">Papan Pemuka Utama</a>
                <a href="adminPage.php" class="' . $navMonitor . '">Pemantauan Pemohon &amp; Sistem</a>
                <a href="index.php" target="_blank" class="text-slate-600 hover:text-blue-600 font-semibold px-3.5 py-1.5 rounded-full text-xs tracking-tight transition">Portal Awam</a>
            </div>

            <!-- Right: Admin Pill & Log Keluar -->
            <div class="flex items-center gap-2.5">
                <div class="hidden sm:flex items-center gap-2 bg-slate-100/80 border border-slate-200/80 rounded-full px-3.5 py-1.5">
                    <span class="w-2 h-2 rounded-full bg-emerald-500 animate-pulse"></span>
                    <span class="text-xs font-bold text-slate-800">' . htmlspecialchars($adminName) . '</span>
                </div>
                <a href="adminLogout.php" class="bg-slate-800 hover:bg-red-600 text-slate-300 hover:text-white font-bold text-xs px-3 py-1.5 rounded-xl transition flex items-center gap-1.5 shadow-2xs" title="Log Keluar">
                    <i class="fa-solid fa-arrow-right-from-bracket"></i>
                    <span class="hidden sm:inline">Log Keluar</span>
                </a>
                <button type="button" onclick="var m=document.getElementById(\'adminMobileNav\');if(m)m.classList.toggle(\'hidden\');" class="lg:hidden p-2 rounded-lg text-slate-600 hover:bg-slate-100 focus:outline-none">
                    <i class="fa-solid fa-bars text-lg"></i>
                </button>
            </div>
        </div>

        <!-- Mobile Navigation Menu -->
        <div id="adminMobileNav" class="hidden lg:hidden border-t border-slate-200 bg-white px-4 pt-2 pb-4 space-y-1">
            <a href="adminDashboard.php" class="block px-3 py-2 rounded-lg text-sm font-bold ' . ($isDash ? 'text-blue-600 bg-blue-50' : 'text-slate-700 hover:bg-slate-50') . '">Papan Pemuka Utama</a>
            <a href="adminPage.php" class="block px-3 py-2 rounded-lg text-sm font-bold ' . ($isMonitor ? 'text-blue-600 bg-blue-50' : 'text-slate-700 hover:bg-slate-50') . '">Pemantauan Pemohon &amp; Sistem</a>
            <a href="index.php" target="_blank" class="block px-3 py-2 rounded-lg text-sm font-semibold text-slate-700 hover:bg-slate-50">Portal Awam</a>
        </div>
    </nav>';
}

function renderAdminDocModalScript($formAction) {
    return '
    <form id="adminDocActionForm" action="' . htmlspecialchars($formAction) . '" method="POST" class="hidden">
        <input type="hidden" name="action" value="admin_update_doc">
        <input type="hidden" id="adm_doc_id" name="doc_id" value="">
        <input type="hidden" id="adm_doc_status" name="doc_status" value="">
        <input type="hidden" id="adm_doc_state" name="doc_state" value="">
    </form>
    <script>
        function submitAdminDocAction(docKey, docStatus, docState) {
            document.getElementById("adm_doc_id").value = docKey;
            document.getElementById("adm_doc_status").value = docStatus;
            document.getElementById("adm_doc_state").value = docState;
            document.getElementById("adminDocActionForm").submit();
        }
    </script>';
}

function renderAdminDocRowHtml($doc) {
    $docKey = $doc['doc_key'] ?? ($doc['doc_id'] ?? '');
    $docTitle = $doc['doc_name'] ?? ($doc['doc_id'] ?? 'Dokumen');
    $party = strtoupper((string)($doc['party'] ?? 'LELAKI'));
    $state = $doc['state'] ?? 'Melaka';
    $refNo = $doc['reference_no'] ?? '-';
    $applicantName = $doc['applicant_name'] ?? 'Pemohon';
    $fileName = $doc['file_name'] ?? 'dokumen.pdf';
    $fileUrl = $doc['file_url'] ?? ($doc['file_path'] ?? '');
    $status = $doc['approval_status'] ?? 'Pending';
    $officerName = $doc['officer_name'] ?? '-';
    $uploadedAt = $doc['uploaded_at'] ?? '-';

    if ($status === 'Approved') {
        $badge = '<span class="bg-emerald-100 text-emerald-800 border border-emerald-200 text-[10px] font-extrabold px-2.5 py-0.5 rounded-full inline-flex items-center gap-1"><i class="fa-solid fa-circle-check"></i> Diluluskan</span>';
    } elseif ($status === 'Rejected') {
        $badge = '<span class="bg-rose-100 text-rose-800 border border-rose-200 text-[10px] font-extrabold px-2.5 py-0.5 rounded-full inline-flex items-center gap-1"><i class="fa-solid fa-circle-xmark"></i> Ditolak</span>';
    } else {
        $badge = '<span class="bg-amber-100 text-amber-800 border border-amber-200 text-[10px] font-extrabold px-2.5 py-0.5 rounded-full inline-flex items-center gap-1"><i class="fa-solid fa-clock"></i> Menunggu</span>';
    }

    $partyClass = ($party === 'PEREMPUAN') ? 'bg-pink-100 text-pink-800' : 'bg-blue-100 text-blue-800';
    $jsKey = htmlspecialchars(addslashes((string)$docKey), ENT_QUOTES);
    $jsTitle = htmlspecialchars(addslashes((string)$docTitle), ENT_QUOTES);
    $jsParty = htmlspecialchars(addslashes((string)$party), ENT_QUOTES);
    $jsFile = htmlspecialchars(addslashes((string)$fileName), ENT_QUOTES);
    $jsStatus = htmlspecialchars(addslashes((string)$status), ENT_QUOTES);
    $jsState = htmlspecialchars(addslashes((string)$state), ENT_QUOTES);
    $jsUrl = htmlspecialchars(addslashes((string)$fileUrl), ENT_QUOTES);

    $html = '<tr class="hover:bg-slate-50/80 transition border-b border-slate-100 last:border-b-0">
        <td class="px-4 py-3">
            <a href="adminPage.php?ref=' . urlencode($refNo) . '" class="font-mono font-bold text-indigo-700 hover:underline text-xs block">' . htmlspecialchars($refNo) . '</a>
            <span class="text-[11px] font-semibold text-slate-700 block truncate max-w-[180px]">' . htmlspecialchars($applicantName) . '</span>
        </td>
        <td class="px-4 py-3">
            <span class="bg-slate-100 text-slate-800 border border-slate-200 text-[10px] font-extrabold px-2 py-0.5 rounded-lg">' . htmlspecialchars($state) . '</span>
            <span class="block text-[10px] text-slate-400 mt-1">' . htmlspecialchars($uploadedAt) . '</span>
        </td>
        <td class="px-4 py-3">
            <span class="text-[9px] font-extrabold px-1.5 py-0.5 rounded ' . $partyClass . '">' . htmlspecialchars($party) . '</span>
            <strong class="block text-xs font-bold text-slate-900 mt-0.5">' . htmlspecialchars($docTitle) . '</strong>
            <span class="text-[10px] font-mono text-slate-500">' . htmlspecialchars($fileName) . '</span>
        </td>
        <td class="px-4 py-3">
            ' . $badge . '
            <span class="block text-[10px] text-slate-500 mt-1">' . htmlspecialchars($officerName) . '</span>
        </td>
        <td class="px-4 py-3 text-right whitespace-nowrap">
            <div class="inline-flex items-center gap-1.5">
                <button type="button" onclick="viewPegawaiDoc(\'' . $jsKey . '\', \'' . $jsTitle . '\', \'' . $jsParty . '\', \'' . $jsFile . '\', \'' . $jsStatus . '\', \'' . $jsState . '\', \'' . $jsUrl . '\')" class="px-2.5 py-1 bg-indigo-50 hover:bg-indigo-100 text-indigo-700 border border-indigo-200 font-bold text-[10px] rounded-lg transition flex items-center gap-1">
                    <i class="fa-regular fa-eye"></i><span>Lihat Fail</span>
                </button>';
    if ($status !== 'Approved') {
        $html .= '<button type="button" onclick="submitAdminDocAction(\'' . $jsKey . '\', \'Approved\', \'' . $jsState . '\')" class="px-2.5 py-1 bg-emerald-600 hover:bg-emerald-700 text-white font-bold text-[10px] rounded-lg transition">Lulus</button>';
    }
    if ($status !== 'Rejected') {
        $html .= '<button type="button" onclick="submitAdminDocAction(\'' . $jsKey . '\', \'Rejected\', \'' . $jsState . '\')" class="px-2.5 py-1 bg-white hover:bg-rose-50 text-rose-600 border border-rose-200 font-bold text-[10px] rounded-lg transition">Tolak</button>';
    }
    $html .= '</div></td></tr>';
    return $html;
}

