<?php
/**
 * KAWALAN CAPAIAN & BIDANG KUASA EKSLUSIF PEGAWAI PENTADBIRAN MENGIKUT NEGERI
 * Memastikan pegawai pentadbiran hanya boleh mengakses rekod dan dokumen negeri sendiri
 * selepas log masuk yang sah menggunakan ID Pengguna Pegawai & Kata Laluan.
 */

if (!function_exists('officerStatePortalUrl')) {
    function officerStatePortalUrl($state) {
        $clean = strtoupper(trim((string)$state));
        if (strpos($clean, 'SABAH') !== false) return 'pegawaiSabah.php';
        if (strpos($clean, 'SARAWAK') !== false) return 'pegawaiSarawak.php';
        if (strpos($clean, 'PINANG') !== false || strpos($clean, 'PENANG') !== false) return 'pegawaiPenang.php';
        if (strpos($clean, 'PAHANG') !== false) return 'pegawaiPahang.php';
        if (strpos($clean, 'KELANTAN') !== false) return 'pegawaiKelantan.php';
        if (!empty($state) && strtoupper($state) !== 'SEMUA') {
            return 'pegawaiSPPIM.php?negeri=' . urlencode($state);
        }
        return 'login.php?role=pegawai&auth_required=1';
    }
}

if (!function_exists('requireOfficerJurisdiction')) {
    function requireOfficerJurisdiction($portalTarget) {
        if (session_status() === PHP_SESSION_NONE) {
            @session_start();
        }

        // 1. Wajib log masuk sebagai pegawai dengan negeri bidang kuasa yang sah
        if (empty($_SESSION['officer']) || empty($_SESSION['officer_state'])) {
            header('Location: login.php?role=pegawai&auth_required=1');
            exit();
        }

        $officerState = trim((string)$_SESSION['officer_state']);
        $sppimStates = [
            'Melaka', 'Selangor', 'Negeri Sembilan', 'Perak', 'Kedah',
            'Perlis', 'Terengganu', 'Johor', 'Kuala Lumpur', 'Putrajaya', 'Labuan'
        ];

        // Tidak membenarkan akses tanpa negeri khusus
        if (strcasecmp($officerState, 'Semua') === 0 || $officerState === '') {
            unset($_SESSION['officer'], $_SESSION['officer_state'], $_SESSION['officer_name'], $_SESSION['officer_dept'], $_SESSION['officer_username']);
            header('Location: login.php?role=pegawai&auth_required=1');
            exit();
        }

        // 2. Semak kesepadanan portal dengan negeri pegawai yang log masuk
        if ($portalTarget === 'SPPIM') {
            $matchedState = null;
            foreach ($sppimStates as $st) {
                if (strcasecmp($officerState, $st) === 0) {
                    $matchedState = $st;
                    break;
                }
            }

            // Jika pegawai negeri bukan SPPIM (cth: Sabah/Sarawak/Penang/Pahang/Kelantan) cuba buka pegawaiSPPIM.php
            if ($matchedState === null) {
                $ownUrl = officerStatePortalUrl($officerState);
                $sep = (strpos($ownUrl, '?') !== false) ? '&' : '?';
                header('Location: ' . $ownUrl . $sep . 'denied=1');
                exit();
            }

            // Halang pertukaran parameter ?negeri= ke negeri SPPIM lain
            if (isset($_GET['negeri']) && strcasecmp(trim((string)$_GET['negeri']), $matchedState) !== 0) {
                header('Location: pegawaiSPPIM.php?negeri=' . urlencode($matchedState) . '&denied=1');
                exit();
            }

            $officerState = $matchedState;
        } else {
            // Portal Mandiri (Sabah, Sarawak, Pulau Pinang, Pahang, Kelantan)
            if (strcasecmp($officerState, $portalTarget) !== 0) {
                $ownUrl = officerStatePortalUrl($officerState);
                $sep = (strpos($ownUrl, '?') !== false) ? '&' : '?';
                header('Location: ' . $ownUrl . $sep . 'denied=1');
                exit();
            }
        }

        return [
            'state'  => $officerState,
            'name'   => $_SESSION['officer_name'] ?? 'Pegawai Pentadbiran',
            'dept'   => $_SESSION['officer_dept'] ?? ('Jabatan Agama Islam ' . $officerState),
            'denied' => isset($_GET['denied'])
        ];
    }
}

if (!function_exists('renderOfficerDocCards')) {
    /**
     * Render kad dokumen sokongan sebenar yang dimuat naik oleh pemohon negeri berkenaan
     */
    function renderOfficerDocCards($liveDocs, $stateName, $partyFilter = 'ALL', $btnAccent = 'blue') {
        $filtered = [];
        foreach ($liveDocs as $k => $doc) {
            $p = strtoupper(trim((string)($doc['party'] ?? 'LELAKI')));
            if ($partyFilter !== 'ALL' && $p !== strtoupper($partyFilter)) {
                continue;
            }
            $filtered[$k] = $doc;
        }

        if (empty($filtered)) {
            return '<div class="col-span-full p-5 rounded-2xl border-2 border-dashed border-slate-200 bg-white/80 text-center space-y-1.5">'
                 . '<div class="w-10 h-10 rounded-xl bg-slate-100 text-slate-400 mx-auto flex items-center justify-center"><i class="fa-regular fa-folder-open text-base"></i></div>'
                 . '<strong class="text-xs font-bold text-slate-700 block">Tiada Dokumen Dimuat Naik Untuk Negeri ' . htmlspecialchars($stateName) . '</strong>'
                 . '<p class="text-[11px] text-slate-500">Dokumen yang dimuat naik oleh pemohon berdaftar di bawah negeri <strong>' . htmlspecialchars($stateName) . '</strong> akan dipaparkan di sini secara automatik.</p>'
                 . '</div>';
        }

        $accentBtnMap = [
            'blue'    => 'bg-blue-50 hover:bg-blue-100 text-blue-700 border-blue-200',
            'pink'    => 'bg-pink-50 hover:bg-pink-100 text-pink-700 border-pink-200',
            'sky'     => 'bg-sky-50 hover:bg-sky-100 text-sky-700 border-sky-200',
            'red'     => 'bg-red-50 hover:bg-red-100 text-red-700 border-red-200',
            'teal'    => 'bg-teal-50 hover:bg-teal-100 text-teal-700 border-teal-200',
            'amber'   => 'bg-amber-50 hover:bg-amber-100 text-amber-800 border-amber-200',
            'emerald' => 'bg-emerald-50 hover:bg-emerald-100 text-emerald-800 border-emerald-200',
        ];
        $viewBtnClass = $accentBtnMap[$btnAccent] ?? $accentBtnMap['blue'];

        $out = '';
        foreach ($filtered as $k => $docData) {
            $docKey = $docData['doc_key'] ?? $k;
            $docCode = $docData['doc_id'] ?? $k;
            $docTitle = $docData['doc_title'] ?? $docCode;
            $party = strtoupper(trim((string)($docData['party'] ?? 'LELAKI')));
            $docStatus = $docData['approval_status'] ?? 'Pending';
            $fileName = $docData['file_name'] ?? ($docCode . '.pdf');
            $fileUrl = $docData['file_url'] ?? ($docData['file_path'] ?? '');
            $appName = $docData['applicant_name'] ?? 'Pemohon Berdaftar';
            $refNo = $docData['reference_no'] ?? '-';
            $uploadedAt = $docData['uploaded_at'] ?? '';
            $isGroom = ($party === 'LELAKI');

            $cardClass = ($docStatus === 'Approved')
                ? 'bg-emerald-50/50 border-emerald-200'
                : (($docStatus === 'Rejected') ? 'bg-rose-50/50 border-rose-200' : 'bg-white border-slate-200');

            $badgeHtml = '';
            if ($docStatus === 'Approved') {
                $badgeHtml = '<span class="bg-emerald-100 text-emerald-800 border border-emerald-300 font-extrabold text-[9px] px-2 py-0.5 rounded-full inline-flex items-center gap-1 whitespace-nowrap"><i class="fa-solid fa-circle-check text-[9px]"></i> Diluluskan Pegawai</span>';
            } elseif ($docStatus === 'Rejected') {
                $badgeHtml = '<span class="bg-rose-100 text-rose-800 border border-rose-300 font-extrabold text-[9px] px-2 py-0.5 rounded-full inline-flex items-center gap-1 whitespace-nowrap"><i class="fa-solid fa-circle-xmark text-[9px]"></i> Tidak Diluluskan</span>';
            } else {
                $badgeHtml = '<span class="bg-amber-100 text-amber-800 border border-amber-300 font-extrabold text-[9px] px-2 py-0.5 rounded-full inline-flex items-center gap-1 whitespace-nowrap"><i class="fa-solid fa-clock text-[9px]"></i> Belum Diluluskan</span>';
            }

            $jsCode = htmlspecialchars(addslashes($docCode), ENT_QUOTES);
            $jsTitle = htmlspecialchars(addslashes($docTitle), ENT_QUOTES);
            $jsParty = htmlspecialchars(addslashes($party), ENT_QUOTES);
            $jsFileName = htmlspecialchars(addslashes($fileName), ENT_QUOTES);
            $jsStatus = htmlspecialchars(addslashes($docStatus), ENT_QUOTES);
            $jsState = htmlspecialchars(addslashes($stateName), ENT_QUOTES);
            $jsUrl = htmlspecialchars(addslashes($fileUrl), ENT_QUOTES);
            $jsKey = htmlspecialchars(addslashes($docKey), ENT_QUOTES);

            $out .= '<div class="p-3 rounded-xl border ' . $cardClass . ' space-y-2">';
            $out .= '<div class="flex items-start justify-between gap-2">';
            $out .= '<div class="min-w-0">';
            $out .= '<div class="flex items-center gap-1.5 flex-wrap">';
            $out .= '<span class="text-[10px] font-extrabold px-1.5 py-0.5 rounded ' . ($isGroom ? 'bg-blue-100 text-blue-800' : 'bg-pink-100 text-pink-800') . '">' . htmlspecialchars($party) . '</span>';
            $out .= '<span class="text-[10px] font-mono font-bold text-slate-600 bg-slate-100 px-1.5 py-0.5 rounded">' . htmlspecialchars($refNo) . '</span>';
            $out .= '</div>';
            $out .= '<strong class="text-slate-800 font-bold block mt-1 leading-snug">' . htmlspecialchars($docTitle) . '</strong>';
            $out .= '<span class="text-[10px] text-slate-600 block">Pemohon: <strong>' . htmlspecialchars($appName) . '</strong>' . ($uploadedAt ? ' • ' . htmlspecialchars($uploadedAt) : '') . '</span>';
            $out .= '<span class="text-[10px] text-blue-700 font-mono block truncate"><i class="fa-regular fa-file-lines mr-1"></i>' . htmlspecialchars($fileName) . '</span>';
            $out .= '</div>';
            $out .= '<div class="shrink-0">' . $badgeHtml . '</div>';
            $out .= '</div>';

            $out .= '<div class="flex items-center justify-end gap-1.5 pt-1.5 border-t border-slate-200/60">';
            $out .= '<button type="button" onclick="viewPegawaiDoc(\'' . $jsCode . '\', \'' . $jsTitle . '\', \'' . $jsParty . '\', \'' . $jsFileName . '\', \'' . $jsStatus . '\', \'' . $jsState . '\', \'' . $jsUrl . '\')" class="px-2.5 py-1 ' . $viewBtnClass . ' border font-bold text-[10px] rounded-lg transition shadow-2xs flex items-center gap-1 active:scale-95" title="Lihat dan semak fail dokumen fizikal pemohon"><i class="fa-regular fa-eye text-[10px]"></i><span>Lihat Fail</span></button>';
            if ($docStatus !== 'Approved') {
                $out .= '<button type="submit" name="action" value="update_doc_status" onclick="setDocFormFields(\'' . $jsKey . '\', \'Approved\')" class="px-2.5 py-1 bg-emerald-600 hover:bg-emerald-700 text-white font-extrabold text-[10px] rounded-lg transition shadow-2xs flex items-center gap-1 active:scale-95"><i class="fa-solid fa-check text-[9px]"></i><span>Luluskan</span></button>';
            }
            if ($docStatus !== 'Rejected') {
                $out .= '<button type="submit" name="action" value="update_doc_status" onclick="setDocFormFields(\'' . $jsKey . '\', \'Rejected\')" class="px-2.5 py-1 bg-white hover:bg-rose-50 text-rose-600 border border-rose-300 font-bold text-[10px] rounded-lg transition flex items-center gap-1 active:scale-95"><i class="fa-solid fa-xmark text-[9px]"></i><span>Tolak</span></button>';
            }
            $out .= '</div></div>';
        }
        return $out;
    }
}

