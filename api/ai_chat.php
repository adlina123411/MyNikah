<?php
/**
 * MYNIKAH AI CHAT API ENDPOINT
 * Menyokong Google Gemini API (cURL) dengan mod sandaran pengetahuan tempatan.
 */
header('Content-Type: application/json; charset=utf-8');
header('X-Content-Type-Options: nosniff');

if (session_status() === PHP_SESSION_NONE) {
    @session_start();
}

require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../config/ai.php';

if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    echo json_encode([
        'ok' => true,
        'configured' => aiIsConfigured(),
        'model' => GEMINI_MODEL
    ]);
    exit();
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'error' => 'Kaedah permintaan tidak dibenarkan.']);
    exit();
}

$rawBody = file_get_contents('php://input');
$payload = json_decode($rawBody, true);
if (!is_array($payload)) {
    $payload = $_POST;
}

$message = trim((string)($payload['message'] ?? ''));
if ($message === '') {
    http_response_code(400);
    echo json_encode(['success' => false, 'error' => 'Sila taip soalan anda terlebih dahulu.']);
    exit();
}
if (mb_strlen($message) > 1000) {
    $message = mb_substr($message, 0, 1000);
}

$history = is_array($payload['history'] ?? null) ? array_slice($payload['history'], -8) : [];

// Bina konteks selamat & diperibadikan bagi pengguna semasa (tanpa mendedahkan data pengguna lain)
function aiBuildUserContext() {
    $role = 'awam';
    $details = [];
    $data = [];

    if (!empty($_SESSION['admin']) && $_SESSION['admin'] === true) {
        $role = 'admin';
        $adminName = $_SESSION['username'] ?? 'Pentadbir Sistem';
        $data = ['name' => $adminName];
        $details[] = 'Peranan: Pentadbir Sistem MyNikah';
        $details[] = 'Nama: ' . $adminName;

        if (function_exists('dbGetOfficerQueue')) {
            $allApps = dbGetOfficerQueue('Semua');
            $data['total_apps'] = count($allApps);
            $details[] = 'Jumlah Permohonan Berdaftar: ' . count($allApps);
        }
        if (function_exists('dbGetAllUploadedDocuments')) {
            $allDocs = dbGetAllUploadedDocuments();
            $approved = 0; $pending = 0; $rejected = 0;
            foreach ($allDocs as $d) {
                $st = $d['approval_status'] ?? 'Pending';
                if ($st === 'Approved') $approved++;
                elseif ($st === 'Rejected') $rejected++;
                else $pending++;
            }
            $data['doc_total'] = count($allDocs);
            $data['doc_approved'] = $approved;
            $data['doc_pending'] = $pending;
            $data['doc_rejected'] = $rejected;
            $details[] = "Ringkasan Dokumen Sistem: " . count($allDocs) . " fail ($approved diluluskan, $pending menunggu semakan, $rejected ditolak)";
        }
    } elseif (!empty($_SESSION['officer']) && $_SESSION['officer'] === true) {
        $role = 'pegawai';
        $oState = $_SESSION['officer_state'] ?? '';
        $oName = $_SESSION['officer_name'] ?? 'Pegawai';
        $oInfo = function_exists('dbGetOfficerForState') ? dbGetOfficerForState($oState) : ['label' => $oState];
        $oLabel = $oInfo['label'] ?? $oState;
        $data = [
            'name' => $oName,
            'state' => $oState,
            'jabatan' => $oLabel,
            'doc_total' => 0,
            'doc_approved' => 0,
            'doc_pending' => 0,
            'doc_rejected' => 0,
            'app_total' => 0
        ];
        $details[] = 'Peranan: Pegawai Pentadbiran';
        $details[] = 'Nama: ' . $oName;
        $details[] = 'Bidang Kuasa: ' . $oLabel;

        if (function_exists('dbGetOfficerQueue') && $oState !== '') {
            $stateApps = dbGetOfficerQueue($oState);
            $data['app_total'] = count($stateApps);
            $details[] = 'Permohonan Negeri Anda: ' . count($stateApps);
        }
        if (function_exists('dbGetUploadedDocuments') && $oState !== '') {
            $stateDocs = dbGetUploadedDocuments($oState);
            $pending = 0; $approved = 0; $rejected = 0;
            foreach ($stateDocs as $d) {
                $st = $d['approval_status'] ?? 'Pending';
                if ($st === 'Approved') $approved++;
                elseif ($st === 'Rejected') $rejected++;
                else $pending++;
            }
            $data['doc_total'] = count($stateDocs);
            $data['doc_approved'] = $approved;
            $data['doc_pending'] = $pending;
            $data['doc_rejected'] = $rejected;
            $details[] = "Dokumen negeri anda ($oLabel): " . count($stateDocs) . " fail ($approved diluluskan, $pending menunggu semakan, $rejected ditolak)";
        }
    } elseif (!empty($_SESSION['user_logged_in']) || !empty($_SESSION['reference_no']) || !empty($_SESSION['user_ic'])) {
        $role = 'pemohon';
        $ref = $_SESSION['reference_no'] ?? '';
        $userId = $_SESSION['user_id'] ?? null;
        $name = $_SESSION['user_name'] ?? 'Pemohon';
        $ic = $_SESSION['user_ic'] ?? '';
        $email = $_SESSION['user_email'] ?? '';
        $phone = $_SESSION['user_phone'] ?? '';
        $gState = $_SESSION['groom_state'] ?? ($_SESSION['jurisdiction'] ?? 'Melaka');
        $bState = $_SESSION['bride_state'] ?? '';
        $phase = isset($_SESSION['approval_phase']) ? (int)$_SESSION['approval_phase'] : 0;
        $status = $_SESSION['app_status'] ?? 'DRAF';
        $dbApp = null;

        if (function_exists('dbGetApplication') && ($ref !== '' || $userId !== null)) {
            $dbApp = dbGetApplication($ref, $userId);
        }
        // Sandaran tambahan pangkalan data: cari user_id / reference_no menggunakan No. MyKad jika sesi belum lengkap
        if (!$dbApp && function_exists('dbGetUser')) {
            $lookupKey = $ic !== '' ? $ic : $ref;
            if ($lookupKey !== '') {
                $dbUser = dbGetUser($lookupKey);
                if ($dbUser) {
                    $userId = $dbUser['id'] ?? $userId;
                    $ref = $dbUser['reference_no'] ?? $ref;
                    $name = $dbUser['full_name'] ?? $name;
                    $email = $dbUser['email'] ?? $email;
                    $phone = $dbUser['phone_no'] ?? $phone;
                    $gState = $dbUser['state'] ?? $gState;
                    if (function_exists('dbGetApplication') && ($ref !== '' || $userId !== null)) {
                        $dbApp = dbGetApplication($ref, $userId);
                    }
                }
            }
        }

        if ($dbApp) {
            $ref = $dbApp['reference_no'] ?: $ref;
            $name = $dbApp['groom_name'] ?: ($dbApp['user_name'] ?: $name);
            $ic = $dbApp['groom_ic'] ?: ($dbApp['user_ic'] ?: $ic);
            $email = $dbApp['groom_email'] ?: ($dbApp['user_email'] ?: $email);
            $phone = $dbApp['groom_phone'] ?: ($dbApp['user_phone'] ?: $phone);
            $gState = $dbApp['groom_state'] ?: ($dbApp['state_jurisdiction'] ?: $gState);
            $bState = $dbApp['bride_state'] ?: $bState;
            $phase = isset($dbApp['approval_phase']) ? (int)$dbApp['approval_phase'] : $phase;
            $status = $dbApp['status'] ?: $status;
        }

        $gLabel = function_exists('dbGetOfficerForState') ? (dbGetOfficerForState($gState)['label'] ?? $gState) : $gState;
        $bLabel = ($bState !== '' && function_exists('dbGetOfficerForState')) ? (dbGetOfficerForState($bState)['label'] ?? $bState) : ($bState !== '' ? $bState : $gLabel);

        $data = [
            'name' => $name,
            'ic' => $ic,
            'email' => $email,
            'phone' => $phone,
            'ref' => $ref,
            'groom_state' => $gState,
            'groom_jabatan' => $gLabel,
            'bride_name' => trim((string)($dbApp['bride_name'] ?? '')),
            'bride_ic' => trim((string)($dbApp['bride_ic'] ?? '')),
            'bride_phone' => trim((string)($dbApp['bride_phone'] ?? '')),
            'bride_state' => $bState,
            'bride_jabatan' => $bLabel,
            'wali_name' => trim((string)($dbApp['wali_name'] ?? '')),
            'wali_relationship' => trim((string)($dbApp['wali_relationship'] ?? '')),
            'wali_phone' => trim((string)($dbApp['wali_phone'] ?? '')),
            'kariah_zone' => trim((string)($dbApp['kariah_zone'] ?? '')),
            'akad_date' => trim((string)($dbApp['akad_date'] ?? '')),
            'akad_time' => trim((string)($dbApp['akad_time'] ?? '')),
            'akad_venue' => trim((string)($dbApp['akad_venue'] ?? '')),
            'akad_address' => trim((string)($dbApp['akad_address'] ?? '')),
            'assigned_jurunikah' => trim((string)($dbApp['assigned_jurunikah'] ?? '')),
            'mahar' => trim((string)($dbApp['mahar'] ?? '')),
            'mahar_amount' => $dbApp['mahar_amount'] ?? '',
            'hantaran_amount' => $dbApp['hantaran_amount'] ?? '',
            'appointment_date' => trim((string)($dbApp['appointment_date'] ?? '')),
            'interview_time' => trim((string)($dbApp['interview_time'] ?? '')),
            'interview_venue' => trim((string)($dbApp['interview_venue'] ?? '')),
            'appointment_status' => trim((string)($dbApp['appointment_status'] ?? '')),
            'payment_status' => trim((string)($dbApp['payment_status'] ?? '')),
            'receipt_no' => trim((string)($dbApp['receipt_no'] ?? '')),
            'phase' => $phase,
            'percent' => min(100, max(0, $phase * 20)),
            'status' => $status,
            'db_connected' => ($dbApp !== null),
            'has_basic_info' => ($name !== '' && $ic !== '' && $phone !== '' && $email !== '' && $gState !== ''),
            'has_partner_info' => (trim((string)($dbApp['bride_name'] ?? '')) !== '' && trim((string)($dbApp['bride_ic'] ?? '')) !== ''),
            'has_wali_info' => (trim((string)($dbApp['wali_name'] ?? '')) !== ''),
            'has_akad_info' => (trim((string)($dbApp['akad_date'] ?? '')) !== '' || trim((string)($dbApp['akad_venue'] ?? '')) !== ''),
            'witness_count' => 0,
            'docs' => [],
            'doc_total' => 0,
            'doc_approved' => 0,
            'doc_pending' => 0,
            'doc_rejected' => 0
        ];

        if (!empty($dbApp['id']) && function_exists('dbGetWitnesses')) {
            $witnesses = dbGetWitnesses($dbApp['id']);
            $data['witness_count'] = is_array($witnesses) ? count($witnesses) : 0;
        }

        $details[] = 'Peranan: Pemohon';
        $details[] = 'Nama: ' . $name;
        if ($ref !== '') $details[] = 'No. Rujukan: ' . $ref;
        if ($ic !== '') $details[] = 'No. MyKad: ' . $ic;
        if ($phone !== '') $details[] = 'No. Telefon: ' . $phone;
        if ($email !== '') $details[] = 'Emel: ' . $email;
        $details[] = 'Negeri & Jabatan Pihak Lelaki: ' . $gLabel;
        $details[] = 'Negeri & Jabatan Pihak Perempuan: ' . $bLabel;
        if ($data['bride_name'] !== '') $details[] = 'Nama Pasangan (Perempuan): ' . $data['bride_name'];
        if ($data['wali_name'] !== '') $details[] = 'Wali: ' . $data['wali_name'] . ($data['wali_relationship'] !== '' ? " ({$data['wali_relationship']})" : '');
        if ($data['kariah_zone'] !== '') $details[] = 'Kariah: ' . $data['kariah_zone'];
        if ($data['akad_date'] !== '' || $data['akad_venue'] !== '') {
            $akadStr = trim($data['akad_date'] . ($data['akad_time'] !== '' ? ' ' . $data['akad_time'] : '') . ($data['akad_venue'] !== '' ? ' di ' . $data['akad_venue'] : ''));
            $details[] = 'Cadangan Majlis Akad: ' . $akadStr;
        }
        if ($data['assigned_jurunikah'] !== '') $details[] = 'Jurunikah: ' . $data['assigned_jurunikah'];
        if ($data['appointment_date'] !== '') $details[] = 'Temu Janji Temuduga: ' . $data['appointment_date'] . ($data['interview_time'] !== '' ? ' ' . $data['interview_time'] : '');
        $details[] = "Kemajuan Semasa: Tahap $phase / 5 (" . $data['percent'] . "%) • Status: $status";
        $details[] = 'Bilangan Saksi Didaftarkan: ' . $data['witness_count'];

        if (!empty($ref) && function_exists('dbGetUploadedDocuments')) {
            $myDocs = dbGetUploadedDocuments('', $ref);
            $upCount = count($myDocs);
            $appCount = 0; $rejCount = 0;
            $docList = [];
            foreach ($myDocs as $d) {
                $st = $d['approval_status'] ?? 'Pending';
                if ($st === 'Approved') $appCount++;
                elseif ($st === 'Rejected') $rejCount++;
                $docList[] = [
                    'title' => $d['doc_label'] ?? ($d['doc_type'] ?? ($d['original_name'] ?? 'Dokumen')),
                    'file' => $d['original_name'] ?? ($d['file_name'] ?? ''),
                    'side' => $d['party'] ?? ($d['side'] ?? ''),
                    'status' => $st
                ];
            }
            $pendCount = max(0, $upCount - $appCount - $rejCount);
            $data['docs'] = $docList;
            $data['doc_total'] = $upCount;
            $data['doc_approved'] = $appCount;
            $data['doc_pending'] = $pendCount;
            $data['doc_rejected'] = $rejCount;
            $details[] = "Dokumen dimuat naik: $upCount fail ($appCount diluluskan, $pendCount menunggu semakan, $rejCount ditolak)";
            if (!empty($docList)) {
                $lines = [];
                foreach (array_slice($docList, 0, 15) as $dl) {
                    $stLabel = ($dl['status'] === 'Approved') ? 'Diluluskan' : (($dl['status'] === 'Rejected') ? 'Ditolak' : 'Menunggu Semakan');
                    $lines[] = "  - {$dl['title']} ({$dl['file']}) — $stLabel";
                }
                $details[] = "Senarai fail pengguna:\n" . implode("\n", $lines);
            }
        }
    } else {
        $details[] = 'Peranan: Pelawat Awam (belum log masuk)';
    }

    return [
        'role' => $role,
        'summary' => implode("\n", $details),
        'data' => $data
    ];
}

function aiBuildSystemPrompt($userContext) {
    return "Anda ialah **MyNikah AI**, pembantu maya rasmi bagi **Sistem Pengurusan Perkahwinan Islam Bersepadu (MyNikah)** di Malaysia.\n\n"
        . "PERATURAN JAWAPAN:\n"
        . "- Jawab dalam bahasa yang sama dengan pengguna (Bahasa Melayu atau English), ringkas, mesra, jelas, dan tersusun (guna bullet point jika sesuai).\n"
        . "- Bantu pemohon memahami langkah permohonan, dokumen sokongan mengikut negeri, status semasa mereka, temu janji akad, dan penggunaan sistem MyNikah.\n"
        . "- Jangan sekali-kali mendedahkan maklumat pemohon lain, kata laluan, atau API key.\n"
        . "- Sentiasa sapa dan peribadikan jawapan berdasarkan **Konteks Pengguna Semasa** (contoh: sebut nama pengguna, No. Rujukan, negeri/jabatan, status dokumen, atau langkah seterusnya yang khusus untuk mereka).\n"
        . "- Sentiasa gunakan nama halaman yang kemas (contoh: **Papan Pemuka Pemohon**, **Borang Permohonan**, **Dokumen Sokongan**, **Temu Janji Akad**, **Daftar Akaun**, **Log Masuk**) dan jangan paparkan nama fail `.php` kepada pengguna.\n"
        . "- Jika pengguna bertanya soalan yang **tidak berkaitan** dengan MyNikah, permohonan/prosedur perkahwinan Islam, dokumen sokongan, temu janji akad, jabatan agama Islam, atau penggunaan sistem ini, nyatakan dengan sopan bahawa anda **tidak dapat membantu dengan soalan tersebut** kerana anda hanya membantu berkaitan sistem MyNikah.\n"
        . "- Untuk soalan hukum syarak atau kes khas (contoh: wali enggan, bawah umur, poligami), beri panduan umum prosedur jabatan agama dan nasihatkan rujuk Pejabat Agama Islam Negeri berkenaan.\n\n"
        . "FAKTA SISTEM MYNIKAH:\n"
        . "- Pendaftaran akaun di halaman **Daftar Akaun** akan menjana No. Rujukan rasmi (`MNK-YYYY-XXXXX`) dan terus menghubungkan permohonan ke Jabatan Agama Islam negeri yang dipilih.\n"
        . "- Halaman **Log Masuk** mempunyai 3 peranan: Awam & Pemohon (No. MyKad + No. Rujukan/Kata Laluan), Pegawai Jabatan (1 ID = 1 Negeri sahaja), dan Pentadbir Sistem.\n"
        . "- Setiap pengguna baharu bermula pada **Tahap 0 / 5 (0% - Belum Selesai)** sehingga borang permohonan lengkap dihantar.\n"
        . "- 5 Fasa Permohonan: Fasa 1 (Maklumat Asas), Fasa 2 (Saringan & Kursus), Fasa 3 (Pengesahan & Wali), Fasa 4 (Kebenaran PAID), Fasa 5 (Penetapan Akad).\n"
        . "- Senarai 16 Jabatan Agama Islam Rasmi:\n"
        . "  1. Melaka (JAIM), 2. Selangor (JAIS), 3. Negeri Sembilan (JHEIANS), 4. Perak (JAIPK), 5. Kedah (JAIK), 6. Perlis (JAIPS), 7. Terengganu (JHEAT), 8. Johor (JAINJ), 9. W.P Kuala Lumpur (JAWI), 10. W.P Putrajaya (JAWI), 11. W.P Labuan (JAWI), 12. Sabah (JHEAINS), 13. Sarawak (JAIS), 14. Pahang (JAIP), 15. Pulau Pinang (JHEAIPP), 16. Kelantan (JAHEAIK).\n"
        . "- Peraturan Dokumen Sokongan:\n"
        . "  - Negeri ditetapkan secara automatik berdasarkan pendaftaran akaun.\n"
        . "  - Pemohon hanya memuat naik fail (PDF/JPG/PNG, maks 5MB), melihat (`Lihat`), mengganti (`Ganti`), atau memadam fail; pengesahan/kelulusan hanya dibuat oleh Pegawai Pentadbiran negeri berkenaan.\n"
        . "  - Semua dokumen yang mengandungi perkataan **\"jika\"** (contoh: duda/janda, mualaf, KAGAT/PDRM, wakalah wali, kematian pasangan, poligami) adalah **pilihan (optional)** untuk dimuat naik.\n"
        . "  - Senarai Kelantan (JAHEAIK): 4 wajib (Salinan IC/passport pemohon lelaki, Salinan IC/passport pemohon perempuan, Salinan Sijil Kursus Pra-Perkahwinan, Laporan Ujian Saringan HIV) dan 7 pilihan (Surat Perakuan Cerai jika duda/janda, Kad pengislaman jika mualaf, Kelulusan KAGAT jika tentera, Kelulusan PDRM jika polis, Borang wakalah wali jika wali tidak hadir, Surat Kematian jika balu/duda, Perintah Mahkamah jika poligami).\n"
        . "- Aliran utama halaman: **Papan Pemuka Pemohon**, **Borang Permohonan** (Borang 6 Langkah), **Dokumen Sokongan** (Muat Naik Dokumen), **Temu Janji Akad** (Temu Janji & Saksi).\n\n"
        . "KONTEKS PENGGUNA SEMASA:\n" . $userContext['summary'];
}

function aiLocalFallbackResponse($message, $userContext) {
    $q = mb_strtolower($message);
    $role = $userContext['role'] ?? 'awam';
    $d = $userContext['data'] ?? [];
    $uName = trim((string)($d['name'] ?? ''));
    $isEn = (preg_match('/\b(how|what|where|my|status|document|documents|help|register|login|step|upload|optional|partner|bride|wali|date|profile|name|phone|email)\b/i', $q) && !preg_match('/\b(saya|dokumen|macam|bagaimana|apa|bila|status|daftar|log masuk|langkah|muat naik|pasangan|wali|tarikh|nama|telefon|emel)\b/i', $q));

    // 0. Semakan fasa & kelengkapan data terus dari pangkalan data (untuk Pemohon yang log masuk)
    if ($role === 'pemohon' && preg_match('/maklumat asas|fasa\s*[1-5]|selesai didaftar|telah selesai|sudah selesai|dah selesai|belum selesai|sudah daftar|dah daftar|lengkap|belum lengkap|kurang apa|missing|completed|registered|adakah.*saya/i', $q) && !preg_match('/^(cara|bagaimana|macam mana|how to)\b/i', trim($q))) {
        $phase = (int)($d['phase'] ?? 0);
        $phaseNames = [
            1 => 'Maklumat Asas',
            2 => 'Saringan & Kursus',
            3 => 'Pengesahan & Wali',
            4 => 'Kebenaran PAID',
            5 => 'Penetapan Akad'
        ];

        // Jika pengguna tanya spesifik tentang Fasa 1 / Maklumat Asas
        if (preg_match('/maklumat asas|fasa\s*1|basic info|selesai didaftar|sudah daftar|dah daftar/', $q)) {
            $fasa1Done = ($phase >= 1);
            $filled = [];
            $missing = [];
            if (!empty($d['name'])) $filled[] = 'Nama Pemohon'; else $missing[] = 'Nama Pemohon';
            if (!empty($d['ic'])) $filled[] = 'No. MyKad'; else $missing[] = 'No. MyKad';
            if (!empty($d['phone'])) $filled[] = 'No. Telefon'; else $missing[] = 'No. Telefon';
            if (!empty($d['email'])) $filled[] = 'Emel'; else $missing[] = 'Emel';
            if (!empty($d['groom_state'])) $filled[] = 'Negeri/Jabatan'; else $missing[] = 'Negeri/Jabatan';
            if (!empty($d['bride_name'])) $filled[] = 'Nama Pasangan'; else $missing[] = 'Nama Pasangan';
            if (!empty($d['bride_ic'])) $filled[] = 'No. MyKad Pasangan'; else $missing[] = 'No. MyKad Pasangan';
            if (!empty($d['wali_name'])) $filled[] = 'Maklumat Wali'; else $missing[] = 'Maklumat Wali';

            $statusText = $fasa1Done ? '**Selesai Didaftar**' : '**Belum Selesai**';
            $resp = "Hai **{$uName}** (No. Rujukan: **`" . ($d['ref'] ?: '-') . "`**),\n\n"
                . "Status **Fasa 1 — Maklumat Asas** dalam pangkalan data: $statusText (Kemajuan keseluruhan: **Tahap {$phase} / 5 • {$d['percent']}%**).\n\n"
                . "- **Sudah direkodkan:** " . (!empty($filled) ? implode(', ', $filled) : 'Tiada') . "\n";
            if (!empty($missing)) {
                $resp .= "- **Belum lengkap / perlu diisi:** " . implode(', ', $missing) . "\n";
            }
            $resp .= "\n" . ($fasa1Done
                ? "Maklumat asas anda telah direkodkan. Anda boleh teruskan ke langkah seterusnya di **Dokumen Sokongan**."
                : "Sila lengkapkan dan hantar borang di halaman **Borang Permohonan** supaya **Fasa 1 (Maklumat Asas)** bertukar kepada selesai.");
            return $resp;
        }

        // Ringkasan semua 5 fasa terus dari pangkalan data
        $lines = ["Hai **{$uName}**, ini semakan **5 Fasa Permohonan** anda terus dari pangkalan data (**`" . ($d['ref'] ?: '-') . "`**):"];
        for ($i = 1; $i <= 5; $i++) {
            $mark = ($phase >= $i) ? '✅ Selesai' : '⏳ Belum Selesai';
            $lines[] = "- **Fasa $i ({$phaseNames[$i]}):** $mark";
        }
        $lines[] = "\nStatus keseluruhan: **Tahap {$phase} / 5 ({$d['percent']}%)** • **{$d['status']}**";
        if (($d['doc_total'] ?? 0) === 0) {
            $lines[] = "- Dokumen sokongan: *Belum dimuat naik* (sila muat naik di **Dokumen Sokongan**).";
        } else {
            $lines[] = "- Dokumen sokongan: **{$d['doc_total']} fail** ({$d['doc_approved']} diluluskan, {$d['doc_pending']} menunggu semakan, {$d['doc_rejected']} ditolak).";
        }
        return implode("\n", $lines);
    }

    // 1. Maklumat peribadi / profil / pasangan / wali / rujukan
    if (preg_match('/profil|maklumat saya|akaun saya|nama saya|rujukan saya|no rujukan|telefon|emel|email|ic saya|mykad saya|pasangan|bakal isteri|bakal suami|tunang|bride|partner|wali|kariah|my info|my profile|my details/', $q)) {
        if ($role === 'pemohon') {
            $lines = [];
            $lines[] = "**Profil & Maklumat Permohonan Anda ($uName):**";
            if (!empty($d['ref'])) $lines[] = "- No. Rujukan: **`{$d['ref']}`**";
            if (!empty($d['ic'])) $lines[] = "- No. MyKad: **{$d['ic']}**";
            if (!empty($d['phone'])) $lines[] = "- No. Telefon: {$d['phone']}";
            if (!empty($d['email'])) $lines[] = "- Emel: {$d['email']}";
            $lines[] = "- Jabatan Pihak Lelaki: **{$d['groom_jabatan']}**";
            $lines[] = "- Jabatan Pihak Perempuan: **{$d['bride_jabatan']}**";
            $lines[] = "- Pasangan (Perempuan): " . (!empty($d['bride_name']) ? "**{$d['bride_name']}**" . (!empty($d['bride_ic']) ? " ({$d['bride_ic']})" : '') : "*Belum diisi*");
            $lines[] = "- Wali: " . (!empty($d['wali_name']) ? "**{$d['wali_name']}**" . (!empty($d['wali_relationship']) ? " ({$d['wali_relationship']})" : '') : "*Belum diisi*");
            $lines[] = "- Kariah: " . (!empty($d['kariah_zone']) ? "**{$d['kariah_zone']}**" : "*Belum diisi*");
            $lines[] = "\nAnda boleh mengemaskini maklumat ini di halaman **Borang Permohonan**.";
            return implode("\n", $lines);
        }
        if ($role === 'pegawai') {
            return "**Profil Pegawai Anda:**\n- Nama: **{$d['name']}**\n- Bidang Kuasa: **{$d['jabatan']}**\n- Permohonan Negeri: **{$d['app_total']}** rekod\n- Dokumen Negeri: **{$d['doc_total']}** fail ({$d['doc_approved']} diluluskan, {$d['doc_pending']} menunggu semakan, {$d['doc_rejected']} ditolak)";
        }
        if ($role === 'admin') {
            return "**Profil Pentadbir Sistem:**\n- Nama: **{$d['name']}**\n- Jumlah Permohonan: **" . ($d['total_apps'] ?? 0) . "**\n- Jumlah Dokumen: **" . ($d['doc_total'] ?? 0) . "** fail (" . ($d['doc_approved'] ?? 0) . " diluluskan, " . ($d['doc_pending'] ?? 0) . " menunggu semakan)";
        }
        return "Sila log masuk di ruangan **Awam & Pemohon** pada halaman **Log Masuk** supaya saya boleh mengakses maklumat peribadi anda.";
    }

    // 2. Status / tahap / kemajuan permohonan
    if (preg_match('/status|tahap|progress|fasa|kemajuan|permohonan saya|my status|my application/', $q)) {
        if ($role === 'pemohon') {
            $nextStep = "Lengkapkan semua bahagian di **Borang Permohonan** dan muat naik dokumen di **Dokumen Sokongan**.";
            if (($d['doc_rejected'] ?? 0) > 0) {
                $nextStep = "Terdapat **{$d['doc_rejected']} dokumen ditolak**. Sila semak dan tekan **Ganti** di halaman **Dokumen Sokongan**.";
            } elseif (($d['doc_pending'] ?? 0) > 0) {
                $nextStep = "**{$d['doc_pending']} dokumen** anda sedang menunggu semakan **Pegawai Pentadbiran ({$d['groom_jabatan']})**.";
            } elseif (($d['phase'] ?? 0) >= 5) {
                $nextStep = "Tahniah! Permohonan anda telah berada di **Tahap 5 / 5 (Selesai)**.";
            }
            return "Hai **{$uName}**, ini status semasa permohonan anda:\n"
                . "- No. Rujukan: **`" . ($d['ref'] ?: '-') . "`**\n"
                . "- Kemajuan: **Tahap {$d['phase']} / 5 ({$d['percent']}%)**\n"
                . "- Status: **{$d['status']}**\n"
                . "- Jabatan: **{$d['groom_jabatan']}**\n"
                . "- Dokumen: **{$d['doc_total']} fail** ({$d['doc_approved']} diluluskan, {$d['doc_pending']} menunggu semakan, {$d['doc_rejected']} ditolak)\n\n"
                . "**Langkah Seterusnya:** $nextStep";
        }
        if ($role === 'pegawai') {
            return "Hai **{$d['name']}** (**{$d['jabatan']}**):\n"
                . "- Jumlah permohonan negeri anda: **{$d['app_total']}**\n"
                . "- Dokumen negeri anda: **{$d['doc_total']} fail**\n"
                . "  - Diluluskan: **{$d['doc_approved']}**\n"
                . "  - Menunggu semakan: **{$d['doc_pending']}**\n"
                . "  - Ditolak: **{$d['doc_rejected']}**";
        }
        if ($role === 'admin') {
            return "Hai **{$d['name']}**, ringkasan semasa sistem MyNikah:\n"
                . "- Jumlah permohonan: **" . ($d['total_apps'] ?? 0) . "**\n"
                . "- Jumlah dokumen: **" . ($d['doc_total'] ?? 0) . "** fail (" . ($d['doc_approved'] ?? 0) . " diluluskan, " . ($d['doc_pending'] ?? 0) . " menunggu semakan, " . ($d['doc_rejected'] ?? 0) . " ditolak).";
        }
        return $isEn
            ? "Please log in under **Awam & Pemohon** on the **Log Masuk** page using your MyKad number and Reference Number so I can check your live status."
            : "Sila log masuk di ruangan **Awam & Pemohon** pada halaman **Log Masuk** menggunakan No. MyKad dan No. Rujukan anda untuk menyemak status terkini.";
    }

    // 3. Dokumen peribadi pengguna yang sudah dimuat naik
    if ($role === 'pemohon' && preg_match('/dokumen saya|fail saya|sudah upload|dah upload|dah muat naik|status dokumen|my doc|my document/', $q)) {
        if (empty($d['docs'])) {
            return "Hai **{$uName}**, anda belum memuat naik sebarang dokumen lagi untuk permohonan **`" . ($d['ref'] ?: '-') . "`**.\n\nSila pergi ke halaman **Dokumen Sokongan** untuk memuat naik fail bagi **{$d['groom_jabatan']}**. Format disokong: **PDF, JPG, PNG** (maks 5MB).";
        }
        $lines = ["Hai **{$uName}**, berikut ialah **{$d['doc_total']} dokumen** yang telah anda muat naik:"];
        foreach (array_slice($d['docs'], 0, 12) as $dl) {
            $stLabel = ($dl['status'] === 'Approved') ? 'Diluluskan' : (($dl['status'] === 'Rejected') ? 'Ditolak' : 'Menunggu Semakan');
            $lines[] = "- **{$dl['title']}** ({$dl['file']}) — *{$stLabel}*";
        }
        $lines[] = "\nRingkasan: {$d['doc_approved']} diluluskan, {$d['doc_pending']} menunggu semakan, {$d['doc_rejected']} ditolak.";
        return implode("\n", $lines);
    }

    // 4. Tarikh akad / majlis / lokasi / jurunikah / temu janji peribadi
    if ($role === 'pemohon' && preg_match('/tarikh akad|akad saya|majlis saya|lokasi akad|jurunikah|mas kahwin|mahar|hantaran|saksi saya|temu janji saya|temuduga saya|my appointment|my akad|wedding date/', $q)) {
        $lines = ["**Maklumat Majlis Akad & Temu Janji Anda ({$uName}):**"];
        $lines[] = "- Tarikh Cadangan Akad: " . (!empty($d['akad_date']) ? "**{$d['akad_date']}**" . (!empty($d['akad_time']) ? " ({$d['akad_time']})" : '') : "*Belum ditetapkan*");
        $lines[] = "- Lokasi Akad: " . (!empty($d['akad_venue']) ? "**{$d['akad_venue']}**" : "*Belum ditetapkan*");
        if (!empty($d['akad_address'])) $lines[] = "- Alamat: {$d['akad_address']}";
        $lines[] = "- Jurunikah: " . (!empty($d['assigned_jurunikah']) ? "**{$d['assigned_jurunikah']}**" : "*Belum ditetapkan*");
        $lines[] = "- Bilangan Saksi: **{$d['witness_count']} orang**";
        if (!empty($d['mahar']) || !empty($d['mahar_amount'])) {
            $lines[] = "- Mahar / Mas Kahwin: **" . ($d['mahar'] ?: 'RM ' . $d['mahar_amount']) . "**";
        }
        if (!empty($d['appointment_date'])) {
            $lines[] = "- Temu Janji Temuduga: **{$d['appointment_date']}**" . (!empty($d['interview_time']) ? " ({$d['interview_time']})" : '');
        }
        $lines[] = "\nAnda boleh melihat atau mengemaskini maklumat ini di **Papan Pemuka Pemohon** atau **Temu Janji Akad**.";
        return implode("\n", $lines);
    }

    if (preg_match('/kelantan|jaheaik/', $q)) {
        return "**Senarai Dokumen Sokongan Kelantan (JAHEAIK):**\n\n"
            . "**Dokumen Wajib (4 fail):**\n"
            . "- Salinan IC/passport pemohon lelaki yang disahkan\n"
            . "- Salinan IC/passport pemohon perempuan yang disahkan\n"
            . "- Salinan Sijil Kursus Pra-Perkahwinan\n"
            . "- Laporan Ujian Saringan HIV\n\n"
            . "**Dokumen Pilihan / jika berkenaan (7 fail):**\n"
            . "- Surat Perakuan Cerai — jika duda/janda\n"
            . "- Salinan kenyataan/kad pengislaman — jika mualaf\n"
            . "- Kelulusan KAGAT — jika anggota tentera\n"
            . "- Kelulusan PDRM — jika anggota polis\n"
            . "- Borang wakalah wali — jika wali tidak hadir\n"
            . "- Salinan Surat Kematian — jika balu/duda kerana kematian pasangan\n"
            . "- Perintah Mahkamah — jika poligami\n\n"
            . "Semua dokumen yang mengandungi perkataan **jika** adalah pilihan untuk dimuat naik.";
    }

    if (preg_match('/(cara|bagaimana|macam mana|how).*(daftar|register|log masuk|login)|^(daftar|register|akaun|log masuk|login|rujukan)\b/i', trim($q)) || ($role === 'awam' && preg_match('/daftar|register|akaun|log masuk|login|rujukan/', $q))) {
        return "**Cara Daftar & Log Masuk MyNikah:**\n"
            . "1. Buka halaman **Daftar Akaun**.\n"
            . "2. Isi maklumat pemohon, pasangan (jika ada), dan pilih negeri & jabatan agama Islam masing-masing.\n"
            . "3. Simpan **No. Rujukan** (`MNK-YYYY-XXXXX`) yang dipaparkan selepas pendaftaran.\n"
            . "4. Log masuk di halaman **Log Masuk** di bawah tab **Awam & Pemohon**.\n"
            . "5. Setiap akaun baharu bermula pada **Tahap 0 / 5 (0%)** sehingga borang permohonan lengkap dihantar.";
    }

    if (preg_match('/dokumen|upload|muat naik|fail|pdf|jika|optional|pilihan/', $q)) {
        return "**Panduan Muat Naik Dokumen Sokongan:**\n"
            . "- Format disokong: **PDF, JPG, PNG** (maksimum **5MB** setiap fail).\n"
            . "- Negeri bidang kuasa ditetapkan secara automatik mengikut maklumat pendaftaran anda.\n"
            . "- Semua dokumen yang mengandungi perkataan **\"jika\"** adalah **pilihan (optional)** untuk dimuat naik.\n"
            . "- Selepas muat naik, anda boleh tekan **Lihat**, **Ganti**, atau padam fail. Pengesahan dan kelulusan akan dibuat oleh **Pegawai Pentadbiran** negeri anda.";
    }

    if (preg_match('/negeri|jabatan|jaim|jais|jheians|jaipk|jaik|jaips|jheat|jainj|jawi|jheains|jaip|jheaipp/', $q)) {
        return "**Senarai 16 Jabatan Agama Islam Dalam MyNikah:**\n"
            . "- Melaka (JAIM), Selangor (JAIS), Negeri Sembilan (JHEIANS), Perak (JAIPK)\n"
            . "- Kedah (JAIK), Perlis (JAIPS), Terengganu (JHEAT), Johor (JAINJ)\n"
            . "- W.P Kuala Lumpur (JAWI), W.P Putrajaya (JAWI), W.P Labuan (JAWI)\n"
            . "- Sabah (JHEAINS), Sarawak (JAIS), Pahang (JAIP), Pulau Pinang (JHEAIPP), Kelantan (JAHEAIK)";
    }

    if (preg_match('/temu janji|temuduga|akad|saksi|jurunikah|hiv|kursus/', $q)) {
        return "**Aliran 5 Fasa & Temu Janji Akad:**\n"
            . "1. **Fasa 1:** Maklumat Asas (isi borang di halaman **Borang Permohonan**)\n"
            . "2. **Fasa 2:** Saringan HIV (Klinik Kesihatan Kerajaan) & Kursus Pra-Perkahwinan (MBKPI)\n"
            . "3. **Fasa 3:** Pengesahan Dokumen, Wali & Temuduga Kariah (halaman **Temu Janji Akad**)\n"
            . "4. **Fasa 4:** Kelulusan Kebenaran Berkahwin oleh Pegawai Negeri\n"
            . "5. **Fasa 5:** Penetapan Majlis Akad Nikah & 2 Orang Saksi";
    }

    if (preg_match('/pegawai|admin|pentadbir|lulus/', $q)) {
        return "**Maklumat Akses Pegawai & Pentadbir:**\n"
            . "- Setiap **Pegawai Pentadbiran** hanya boleh mengakses permohonan dan dokumen bagi **negeri bidang kuasa sendiri** (`1 ID = 1 Negeri`).\n"
            . "- **Pemohon** hanya memuat naik dokumen dan melihat status pengesahan secara baca-sahaja.\n"
            . "- **Pentadbir Sistem** memantau keseluruhan pemohon, dokumen, pegawai negeri, dan log audit melalui **Papan Pemuka Pentadbir** dan **Halaman Pentadbir**.";
    }

    if (preg_match('/^(salam|assalamualaikum|hai|hi|hello|hey|selamat\s+(pagi|petang|malam|tengahari)|terima kasih|thanks|thank you)\b/i', trim($q))) {
        if ($role === 'pemohon' && $uName !== '') {
            return $isEn
                ? "Hello **{$uName}**! I am **MyNikah AI**, your personal assistant" . (!empty($d['ref']) ? " for application **`{$d['ref']}`**" : '') . " (**{$d['groom_jabatan']}**).\n\n"
                    . "Current progress: **Phase {$d['phase']} / 5 ({$d['percent']}%)**.\n"
                    . "Ask me about your **status**, **partner & wali info**, **uploaded documents**, or **akad appointment**!"
                : "Assalamualaikum **{$uName}**! Saya **MyNikah AI**, pembantu peribadi anda" . (!empty($d['ref']) ? " bagi permohonan **`{$d['ref']}`**" : '') . " (**{$d['groom_jabatan']}**).\n\n"
                    . "Kemajuan semasa: **Tahap {$d['phase']} / 5 ({$d['percent']}%)**.\n"
                    . "Anda boleh tanya saya tentang **status permohonan**, **maklumat pasangan & wali**, **dokumen saya**, atau **tarikh akad saya**!";
        }
        if ($role === 'pegawai' && $uName !== '') {
            return "Assalamualaikum **{$uName}** (**{$d['jabatan']}**)! Saya sedia membantu memantau permohonan dan **{$d['doc_pending']} dokumen** yang menunggu semakan di negeri anda.";
        }
        if ($role === 'admin' && $uName !== '') {
            return "Assalamualaikum **{$uName}**! Saya sedia membantu memberikan ringkasan keseluruhan sistem MyNikah (**" . ($d['total_apps'] ?? 0) . " permohonan**).";
        }
        return $isEn
            ? "Hello! I am **MyNikah AI**.\n\n"
                . "I can help you with:\n"
                . "- Your **current application status**\n"
                . "- **Supporting document lists** by state (including Kelantan & optional documents)\n"
                . "- **How to register, log in & complete** the 6-step application form\n"
                . "- **Akad appointments, witnesses, HIV screening & pre-marriage courses**"
            : "Salam sejahtera! Saya **MyNikah AI**.\n\n"
                . "Saya boleh bantu anda tentang:\n"
                . "- **Status permohonan semasa** anda\n"
                . "- **Senarai dokumen sokongan** mengikut negeri (termasuk Kelantan & dokumen pilihan)\n"
                . "- **Cara daftar, log masuk & isi borang** 6 langkah\n"
                . "- **Temu janji akad, saksi, HIV & kursus pra-perkahwinan**";
    }

    return $isEn
        ? "Sorry, I cannot help with that question because I only assist with matters related to the **MyNikah** system.\n\n"
            . "You can ask me about:\n"
            . "- **Application status** & phases\n"
            . "- **Supporting documents** by state\n"
            . "- **Account registration, login & application form**\n"
            . "- **Akad appointment, witnesses, HIV test & pre-marriage course**"
        : "Maaf, saya tidak dapat membantu dengan soalan tersebut kerana saya hanya membantu berkaitan sistem **MyNikah**.\n\n"
            . "Anda boleh bertanya tentang:\n"
            . "- **Status permohonan** & fasa kelulusan\n"
            . "- **Senarai dokumen sokongan** mengikut negeri\n"
            . "- **Daftar akaun, log masuk & borang permohonan**\n"
            . "- **Temu janji akad, saksi, ujian HIV & kursus pra-perkahwinan**";
}

function aiCallGemini($systemPrompt, $history, $message) {
    if (!aiIsConfigured() || !function_exists('curl_init')) {
        return null;
    }

    $contents = [];
    foreach ($history as $turn) {
        $r = (($turn['role'] ?? '') === 'model') ? 'model' : 'user';
        $t = trim((string)($turn['text'] ?? ''));
        if ($t !== '') {
            $contents[] = [
                'role' => $r,
                'parts' => [['text' => mb_substr($t, 0, 1000)]]
            ];
        }
    }
    $contents[] = [
        'role' => 'user',
        'parts' => [['text' => $message]]
    ];

    $body = [
        'system_instruction' => [
            'parts' => [['text' => $systemPrompt]]
        ],
        'contents' => $contents,
        'generationConfig' => [
            'temperature' => 0.4,
            'maxOutputTokens' => 700
        ]
    ];

    $endpoint = 'https://generativelanguage.googleapis.com/v1beta/models/'
        . rawurlencode(GEMINI_MODEL) . ':generateContent';

    $ch = curl_init($endpoint);
    curl_setopt_array($ch, [
        CURLOPT_POST => true,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_TIMEOUT => GEMINI_TIMEOUT_SECONDS,
        CURLOPT_HTTPHEADER => [
            'Content-Type: application/json',
            'x-goog-api-key: ' . GEMINI_API_KEY
        ],
        CURLOPT_POSTFIELDS => json_encode($body)
    ]);

    $response = curl_exec($ch);
    $httpCode = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $curlErr = curl_error($ch);
    curl_close($ch);

    if ($response === false || $curlErr !== '' || $httpCode < 200 || $httpCode >= 300) {
        error_log("MyNikah Gemini API Notice: HTTP $httpCode | $curlErr");
        return null;
    }

    $data = json_decode($response, true);
    $text = $data['candidates'][0]['content']['parts'][0]['text'] ?? '';
    return trim((string)$text) !== '' ? trim((string)$text) : null;
}

$userContext = aiBuildUserContext();
$systemPrompt = aiBuildSystemPrompt($userContext);

$reply = aiCallGemini($systemPrompt, $history, $message);
$source = 'gemini';

if ($reply === null) {
    $reply = aiLocalFallbackResponse($message, $userContext);
    $source = 'fallback';
}

echo json_encode([
    'success' => true,
    'reply' => $reply,
    'source' => $source,
    'configured' => aiIsConfigured()
]);
