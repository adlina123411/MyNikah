<?php
if (session_status() === PHP_SESSION_NONE) {
    @session_start();
}

// Optional database connection
if (file_exists(__DIR__ . '/config/db.php')) {
    try {
        require_once __DIR__ . '/config/db.php';
    } catch (Exception $e) {
        // Fallback without DB crash
    }
}

// Helper function to render state dropdown options with pre-selected state
if (!function_exists('renderStateOptions')) {
    function renderStateOptions($selectedState = '') {
        $states = [
            'JOHOR' => 'JOHOR',
            'KEDAH' => 'KEDAH',
            'KELANTAN' => 'KELANTAN',
            'MELAKA' => 'MELAKA',
            'NEGERI SEMBILAN' => 'NEGERI SEMBILAN',
            'PAHANG' => 'PAHANG',
            'PERAK' => 'PERAK',
            'PERLIS' => 'PERLIS',
            'PULAU PINANG' => 'PULAU PINANG',
            'SABAH' => 'SABAH',
            'SARAWAK' => 'SARAWAK',
            'SELANGOR' => 'SELANGOR',
            'TERENGGANU' => 'TERENGGANU',
            'KUALA LUMPUR' => 'WILAYAH PERSEKUTUAN (KUALA LUMPUR)',
            'PUTRAJAYA' => 'WILAYAH PERSEKUTUAN (PUTRAJAYA)',
            'LABUAN' => 'WILAYAH PERSEKUTUAN (LABUAN)',
        ];
        $cleanSelected = strtoupper(trim((string)$selectedState));
        $out = '<option value="" disabled' . (empty($cleanSelected) ? ' selected' : '') . '>-- Sila Pilih Negeri --</option>';
        foreach ($states as $val => $label) {
            $isSel = false;
            if (!empty($cleanSelected)) {
                if ($cleanSelected === $val || strpos($cleanSelected, $val) !== false || strpos($val, $cleanSelected) !== false) {
                    $isSel = true;
                } elseif (strpos($cleanSelected, 'PINANG') !== false && $val === 'PULAU PINANG') {
                    $isSel = true;
                } elseif (strpos($cleanSelected, 'SEMBILAN') !== false && $val === 'NEGERI SEMBILAN') {
                    $isSel = true;
                }
            }
            $selAttr = $isSel ? ' selected' : '';
            $out .= "<option value=\"$val\"$selAttr>$label</option>\n";
        }
        return $out;
    }
}

// Active step from GET or default 1
$current_step = isset($_GET['step']) ? max(1, min(6, (int)$_GET['step'])) : 1;

// Synchronize Application and Applicant Data with Papan Pemuka (applicantDashboard.php)
$user_id = $_SESSION['user_id'] ?? null;
$reference_no = $_SESSION['reference_no'] ?? ($_SESSION['registered_ref'] ?? '');
$user_name = $_SESSION['user_name'] ?? ($_SESSION['registered_name'] ?? '');
$user_ic = $_SESSION['user_ic'] ?? ($_SESSION['registered_ic'] ?? '');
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

    if (!empty($dbApp['bride_status'])) $_SESSION['bride_status'] = $dbApp['bride_status'];
    if (!empty($dbApp['wali_name'])) $_SESSION['wali_name'] = $dbApp['wali_name'];
    if (!empty($dbApp['akad_date']) && $dbApp['akad_date'] !== '0000-00-00') {
        $_SESSION['cadangan_tarikh'] = (strpos($dbApp['akad_date'], '-') !== false) ? date('d/m/Y', strtotime($dbApp['akad_date'])) : $dbApp['akad_date'];
    }
    if (!empty($dbApp['akad_time'])) $_SESSION['cadangan_masa'] = $dbApp['akad_time'];
    if (!empty($dbApp['akad_venue'])) $_SESSION['cadangan_lokasi'] = $dbApp['akad_venue'];
    if (!empty($dbApp['akad_address'])) $_SESSION['cadangan_alamat'] = $dbApp['akad_address'];
    if (!empty($dbApp['assigned_jurunikah'])) $_SESSION['jurunikah_nama'] = $dbApp['assigned_jurunikah'];
    if (!empty($dbApp['jurunikah_kariah'])) $_SESSION['jurunikah_kariah'] = $dbApp['jurunikah_kariah'];
    if (!empty($dbApp['booking_ref'])) $_SESSION['booking_ref'] = $dbApp['booking_ref'];
}

// Hydrate ONLY from active user registration / database (leave unfilled fields blank)
if (empty($user_name)) $user_name = $_SESSION['user_name'] ?? '';
if (empty($user_ic)) $user_ic = $_SESSION['user_ic'] ?? '';
$bride_name = !empty($_SESSION['bride_name']) ? $_SESSION['bride_name'] : ($dbApp['bride_name'] ?? ($_SESSION['registered_bride_name'] ?? ''));
$bride_ic = !empty($_SESSION['bride_ic']) ? $_SESSION['bride_ic'] : ($dbApp['bride_ic'] ?? ($_SESSION['registered_bride_ic'] ?? ''));
$_SESSION['bride_name'] = $bride_name;
$_SESSION['bride_ic'] = $bride_ic;

$groom_state = !empty($dbApp['groom_state']) ? $dbApp['groom_state'] : (!empty($dbApp['state_jurisdiction']) ? $dbApp['state_jurisdiction'] : (!empty($_SESSION['groom_state']) ? $_SESSION['groom_state'] : (!empty($_SESSION['registered_groom_state']) ? $_SESSION['registered_groom_state'] : 'Melaka')));
$bride_state = !empty($dbApp['bride_state']) ? $dbApp['bride_state'] : (!empty($_SESSION['bride_state']) ? $_SESSION['bride_state'] : (!empty($_SESSION['registered_bride_state']) ? $_SESSION['registered_bride_state'] : $groom_state));
if (function_exists('dbNormalizeStateName')) {
    $groom_state = dbNormalizeStateName($groom_state);
    $bride_state = dbNormalizeStateName($bride_state);
}
$step5OfficerLelaki = function_exists('dbGetOfficerForState') ? dbGetOfficerForState($groom_state) : ['dept' => 'Jabatan Agama Islam ' . $groom_state, 'label' => $groom_state];
$step5OfficerPerempuan = function_exists('dbGetOfficerForState') ? dbGetOfficerForState($bride_state) : ['dept' => 'Jabatan Agama Islam ' . $bride_state, 'label' => $bride_state];
$groomJabatanLabel = $step5OfficerLelaki['label'] ?? $groom_state;
$groomJabatanDept = $step5OfficerLelaki['dept'] ?? ('Jabatan Agama Islam ' . $groom_state);
$groomJabatanAcronym = preg_match('/\(([^)]+)\)/', $groomJabatanLabel, $mG) ? $mG[1] : 'JAIN';
$brideJabatanLabel = $step5OfficerPerempuan['label'] ?? $bride_state;
$brideJabatanAcronym = preg_match('/\(([^)]+)\)/', $brideJabatanLabel, $mB) ? $mB[1] : 'JAIN';
$groomJabatanDisplay = $groomJabatanAcronym . ' ' . $groom_state;
$_SESSION['groom_state'] = $groom_state;
$_SESSION['bride_state'] = $bride_state;
if (empty($jurisdiction)) $jurisdiction = $groom_state;
if (empty($reference_no)) $reference_no = $_SESSION['registered_ref'] ?? '';

// Synchronized values ONLY from registration & saved application (blank when unfilled):
// Groom
$val_groom_ic = $user_ic;
$val_groom_name = $user_name;
$val_groom_dob = !empty($dbApp['groom_birth_date']) && $dbApp['groom_birth_date'] !== '0000-00-00' ? ((strpos($dbApp['groom_birth_date'], '-') !== false) ? date('d/m/Y', strtotime($dbApp['groom_birth_date'])) : $dbApp['groom_birth_date']) : '';
$val_groom_pob = $dbApp['groom_birth_place'] ?? '';
$val_groom_age = !empty($val_groom_dob) ? (date('Y') - (int)substr($val_groom_dob, -4)) . ' Tahun' : '';
$val_groom_race = $dbApp['groom_race'] ?? 'MELAYU';
$val_groom_email = !empty($dbApp['groom_email']) ? $dbApp['groom_email'] : ($_SESSION['user_email'] ?? ($_SESSION['registered_groom_email'] ?? ''));
$val_groom_phone = !empty($dbApp['groom_phone']) ? $dbApp['groom_phone'] : ($_SESSION['user_phone'] ?? ($_SESSION['registered_groom_phone'] ?? ''));
$val_groom_warganegara = !empty($dbApp['groom_citizenship']) ? $dbApp['groom_citizenship'] : 'WARGANEGARA';
$val_groom_oku = !empty($dbApp['groom_oku']) ? $dbApp['groom_oku'] : 'TIDAK';
$val_groom_marital = !empty($dbApp['groom_marital']) ? $dbApp['groom_marital'] : 'TERUNA';
$val_groom_edu = $dbApp['groom_education'] ?? 'IJAZAH SARJANA MUDA';
$val_groom_mualaf = !empty($dbApp['groom_mualaf']) ? $dbApp['groom_mualaf'] : 'TIDAK';
$val_groom_religious_edu = $dbApp['groom_religious_edu'] ?? 'DIPLOMA';

$val_groom_addr_1 = $dbApp['groom_address'] ?? '';
$val_groom_addr_2 = $dbApp['groom_address_2'] ?? '';
$val_groom_addr_3 = '';
$val_groom_country = 'MALAYSIA';
$val_groom_state = strtoupper($groom_state);
$val_groom_city = $dbApp['groom_city'] ?? '';
$val_groom_district = $dbApp['groom_district'] ?? '';
$val_groom_postcode = $dbApp['groom_postcode'] ?? '';
$val_groom_kariah = $dbApp['kariah_zone'] ?? ($kariah_zone ?? '');
$val_groom_parlimen = '';
$val_groom_dun = '';

$val_groom_job_type = $dbApp['groom_job_type'] ?? 'SWASTA';
$val_groom_job_title = $dbApp['groom_job'] ?? '';
$val_groom_income = !empty($dbApp['groom_income']) && (float)$dbApp['groom_income'] > 0 ? number_format((float)$dbApp['groom_income'], 2, '.', '') : '';
$val_groom_work_addr_1 = $dbApp['groom_work_address'] ?? '';
$val_groom_work_addr_2 = '';
$val_groom_work_addr_3 = '';
$val_groom_work_country = 'MALAYSIA';
$val_groom_work_state = $val_groom_state;
$val_groom_work_city = '';
$val_groom_work_postcode = '';
$val_groom_work_phone = $dbApp['groom_work_phone'] ?? '';

// Bride
$val_bride_ic = $bride_ic;
$val_bride_name = $bride_name;
$val_bride_dob = !empty($dbApp['bride_birth_date']) && $dbApp['bride_birth_date'] !== '0000-00-00' ? ((strpos($dbApp['bride_birth_date'], '-') !== false) ? date('d/m/Y', strtotime($dbApp['bride_birth_date'])) : $dbApp['bride_birth_date']) : '';
$val_bride_pob = $dbApp['bride_birth_place'] ?? '';
$val_bride_age = !empty($val_bride_dob) ? (date('Y') - (int)substr($val_bride_dob, -4)) . ' Tahun' : '';
$val_bride_race = 'MELAYU';
$val_bride_email = !empty($dbApp['bride_email']) ? $dbApp['bride_email'] : ($_SESSION['bride_email'] ?? ($_SESSION['registered_bride_email'] ?? ''));
$val_bride_phone = !empty($dbApp['bride_phone']) ? $dbApp['bride_phone'] : ($_SESSION['bride_phone'] ?? ($_SESSION['registered_bride_phone'] ?? ''));
$val_bride_warganegara = 'WARGANEGARA';
$val_bride_oku = 'TIDAK';
$val_bride_marital = !empty($dbApp['bride_marital']) ? $dbApp['bride_marital'] : (!empty($dbApp['bride_status']) ? $dbApp['bride_status'] : 'DARA');
$val_bride_edu = $dbApp['bride_education'] ?? 'DIPLOMA';
$val_bride_mualaf = 'TIDAK';
$val_bride_religious_edu = 'DIPLOMA';

$val_bride_addr_1 = $dbApp['bride_address'] ?? '';
$val_bride_addr_2 = $dbApp['bride_address_2'] ?? '';
$val_bride_addr_3 = '';
$val_bride_country = 'MALAYSIA';
$val_bride_state = strtoupper($bride_state);
$val_bride_city = $dbApp['bride_city'] ?? '';
$val_bride_district = $dbApp['bride_district'] ?? '';
$val_bride_postcode = $dbApp['bride_postcode'] ?? '';
$val_bride_kariah = $kariah_zone ?? '';
$val_bride_parlimen = '';
$val_bride_dun = '';

$val_bride_job_type = $dbApp['bride_job_type'] ?? 'KERAJAAN';
$val_bride_job_title = $dbApp['bride_job'] ?? '';
$val_bride_income = !empty($dbApp['bride_income']) && (float)$dbApp['bride_income'] > 0 ? number_format((float)$dbApp['bride_income'], 2, '.', '') : '';
$val_bride_work_addr_1 = $dbApp['bride_work_address'] ?? '';
$val_bride_work_addr_2 = '';
$val_bride_work_addr_3 = '';
$val_bride_work_country = 'MALAYSIA';
$val_bride_work_state = $val_bride_state;
$val_bride_work_city = '';
$val_bride_work_postcode = '';
$val_bride_work_phone = $dbApp['bride_work_phone'] ?? '';

// Wali
$val_wali_relation = !empty($dbApp['wali_relationship']) ? $dbApp['wali_relationship'] : 'BAPA KANDUNG';
$val_wali_name = !empty($dbApp['wali_name']) ? $dbApp['wali_name'] : ($_SESSION['wali_name'] ?? '');
$val_wali_ic = $dbApp['wali_ic'] ?? '';
$val_wali_phone = $dbApp['wali_phone'] ?? '';
$val_wali_addr_1 = $dbApp['wali_address'] ?? '';
$val_wali_addr_2 = $dbApp['wali_address_2'] ?? '';
$val_wali_addr_3 = '';
$val_wali_city = $dbApp['wali_city'] ?? '';
$val_wali_district = $dbApp['wali_district'] ?? '';
$val_wali_state = !empty($dbApp['wali_state']) ? strtoupper($dbApp['wali_state']) : $val_bride_state;
$val_wali_postcode = $dbApp['wali_postcode'] ?? '';

// Ceremony
$val_marriage_date = !empty($_SESSION['cadangan_tarikh']) ? $_SESSION['cadangan_tarikh'] : (!empty($dbApp['akad_date']) && $dbApp['akad_date'] !== '0000-00-00' ? ((strpos($dbApp['akad_date'], '-') !== false) ? date('d/m/Y', strtotime($dbApp['akad_date'])) : $dbApp['akad_date']) : '');
$val_marriage_state = strtoupper($val_groom_state);
$val_marriage_venue_type = !empty($dbApp['akad_venue_type']) ? $dbApp['akad_venue_type'] : 'KEDIAMAN';
$val_marriage_venue_addr_1 = !empty($dbApp['akad_address']) ? $dbApp['akad_address'] : ($_SESSION['cadangan_alamat'] ?? '');
$val_marriage_venue_addr_2 = '';
$val_marriage_venue_addr_3 = '';
$val_marriage_district = $dbApp['groom_district'] ?? '';
$val_marriage_city = '';
$val_marriage_kariah = $kariah_zone ?? '';
$val_marriage_postcode = '';
$val_mahar_type = !empty($dbApp['mahar_type']) ? $dbApp['mahar_type'] : 'BARANGAN';
$val_mahar_val = $dbApp['mahar'] ?? '';
$val_hantaran = !empty($dbApp['hantaran_amount']) && (float)$dbApp['hantaran_amount'] > 0 ? 'RM ' . number_format((float)$dbApp['hantaran_amount'], 2) : '';

// Handle submission / draft save / full application AJAX
$msg_success = '';
if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    $action = $_POST['action'] ?? 'save_draft';

    $groom_name = trim($_POST['groom_name'] ?? ($user_name ?? ''));
    $groom_ic = trim($_POST['groom_ic'] ?? ($user_ic ?? ''));
    $bride_name = trim($_POST['bride_name'] ?? ($bride_name ?? ''));
    $bride_ic = trim($_POST['bride_ic'] ?? ($bride_ic ?? ''));
    $ref_no = trim($_POST['ref_no'] ?? '') ?: ($reference_no ?: ('MNK-' . date('Y') . '-' . rand(10000, 99999)));
    $jurisdiction = trim($_POST['groom_state'] ?? ($_POST['jurisdiction'] ?? $groom_state)) ?: 'Melaka';
    $kariah = trim($_POST['marriage_kariah'] ?? ($_POST['groom_kariah'] ?? ($_POST['kariah'] ?? $kariah_zone)));

    // Retrieve or create User in DB
    $userId = $_SESSION['user_id'] ?? null;
    if (function_exists('dbGetUser') && !empty($groom_ic)) {
        $u = dbGetUser($groom_ic);
        if ($u) {
            $userId = $u['id'];
        } else {
            $createdId = dbCreateUser($groom_ic, $groom_name, $_POST['groom_email'] ?? '', $_POST['groom_phone'] ?? '', '', 'password123', 'pemohon', $jurisdiction);
            if ($createdId && is_numeric($createdId)) $userId = $createdId;
        }
    }
    if (!$userId) $userId = 1;

    $groomState = trim($_POST['groom_state'] ?? $groom_state);
    $brideState = trim($_POST['bride_state'] ?? $bride_state);

    $groomData = [
        'name' => $groom_name,
        'ic' => $groom_ic,
        'email' => $_POST['groom_email'] ?? ($val_groom_email ?? ''),
        'phone' => $_POST['groom_phone'] ?? ($val_groom_phone ?? ''),
        'birth_date' => !empty($_POST['groom_dob']) ? (strpos($_POST['groom_dob'], '/') !== false ? implode('-', array_reverse(explode('/', $_POST['groom_dob']))) : $_POST['groom_dob']) : null,
        'birth_place' => $_POST['groom_pob'] ?? ($val_groom_pob ?? ''),
        'citizenship' => $_POST['groom_warganegara'] ?? 'WARGANEGARA',
        'oku' => $_POST['groom_oku'] ?? 'TIDAK',
        'mualaf' => $_POST['groom_mualaf'] ?? 'TIDAK',
        'marital_status' => $_POST['groom_marital'] ?? ($val_groom_marital ?? 'TERUNA'),
        'education' => $_POST['groom_education'] ?? ($val_groom_edu ?? 'IJAZAH SARJANA MUDA'),
        'religious_edu' => $_POST['groom_religious_edu'] ?? 'DIPLOMA',
        'addr1' => $_POST['groom_addr_1'] ?? ($val_groom_addr_1 ?? ''),
        'addr2' => $_POST['groom_addr_2'] ?? ($val_groom_addr_2 ?? ''),
        'postcode' => $_POST['groom_postcode'] ?? '',
        'city' => $_POST['groom_city'] ?? '',
        'district' => $_POST['groom_district'] ?? '',
        'state' => $groomState,
        'job_type' => $_POST['groom_job_type'] ?? 'SWASTA',
        'job' => $_POST['groom_job_title'] ?? ($_POST['groom_job'] ?? ($val_groom_job_title ?? '')),
        'income' => (float)($_POST['groom_income'] ?? ($val_groom_income ?? 0)),
        'work_addr' => $_POST['groom_work_addr_1'] ?? '',
        'work_phone' => $_POST['groom_work_phone'] ?? ''
    ];

    $brideData = [
        'name' => $bride_name,
        'ic' => $bride_ic,
        'email' => $_POST['bride_email'] ?? ($val_bride_email ?? ''),
        'phone' => $_POST['bride_phone'] ?? ($val_bride_phone ?? ''),
        'birth_date' => !empty($_POST['bride_dob']) ? (strpos($_POST['bride_dob'], '/') !== false ? implode('-', array_reverse(explode('/', $_POST['bride_dob']))) : $_POST['bride_dob']) : null,
        'birth_place' => $_POST['bride_pob'] ?? ($val_bride_pob ?? ''),
        'citizenship' => $_POST['bride_warganegara'] ?? 'WARGANEGARA',
        'oku' => $_POST['bride_oku'] ?? 'TIDAK',
        'mualaf' => $_POST['bride_mualaf'] ?? 'TIDAK',
        'marital_status' => $_POST['bride_marital'] ?? ($val_bride_marital ?? 'DARA'),
        'education' => $_POST['bride_education'] ?? ($val_bride_edu ?? 'DIPLOMA'),
        'religious_edu' => $_POST['bride_religious_edu'] ?? 'DIPLOMA',
        'addr1' => $_POST['bride_addr_1'] ?? ($val_bride_addr_1 ?? ''),
        'addr2' => $_POST['bride_addr_2'] ?? ($val_bride_addr_2 ?? ''),
        'postcode' => $_POST['bride_postcode'] ?? '',
        'city' => $_POST['bride_city'] ?? '',
        'district' => $_POST['bride_district'] ?? '',
        'state' => $brideState,
        'job_type' => $_POST['bride_job_type'] ?? 'KERAJAAN',
        'job' => $_POST['bride_job_title'] ?? ($_POST['bride_job'] ?? ($val_bride_job_title ?? '')),
        'income' => (float)($_POST['bride_income'] ?? ($val_bride_income ?? 0)),
        'work_addr' => $_POST['bride_work_addr_1'] ?? '',
        'work_phone' => $_POST['bride_work_phone'] ?? ''
    ];

    $waliData = [
        'name' => $_POST['wali_name'] ?? ($val_wali_name ?? ''),
        'ic' => $_POST['wali_ic'] ?? ($val_wali_ic ?? ''),
        'rel' => $_POST['wali_relation'] ?? ($_POST['wali_rel'] ?? ($val_wali_relation ?? 'Bapa Kandung')),
        'phone' => $_POST['wali_phone'] ?? ($val_wali_phone ?? ''),
        'addr1' => $_POST['wali_addr_1'] ?? ($val_wali_addr_1 ?? ''),
        'addr2' => $_POST['wali_addr_2'] ?? ($val_wali_addr_2 ?? ''),
        'postcode' => $_POST['wali_postcode'] ?? '',
        'city' => $_POST['wali_city'] ?? '',
        'state' => $_POST['wali_state'] ?? $brideState,
        'wakalah_status' => $_POST['akad_method'] ?? 'SENDIRI'
    ];

    $venueTypeRaw = trim((string)($_POST['marriage_venue_type'] ?? ($_POST['venue_type'] ?? '')));
    $venueNameRaw = trim((string)($_POST['marriage_venue_name'] ?? ($_POST['venue_name'] ?? '')));
    if ($venueNameRaw === '' && $venueTypeRaw !== '') {
        if (stripos($venueTypeRaw, 'KEDIAMAN') !== false) $venueNameRaw = 'Kediaman Pengantin';
        elseif (stripos($venueTypeRaw, 'MASJID') !== false) $venueNameRaw = !empty($kariah) ? $kariah : 'Masjid / Surau';
        else $venueNameRaw = ucwords(strtolower($venueTypeRaw));
    }
    $addrParts = array_filter([
        trim((string)($_POST['marriage_venue_addr_1'] ?? '')),
        trim((string)($_POST['marriage_venue_addr_2'] ?? '')),
        trim((string)($_POST['marriage_venue_addr_3'] ?? '')),
        trim((string)($_POST['marriage_postcode'] ?? '')),
        trim((string)($_POST['marriage_city'] ?? '')),
        trim((string)($_POST['marriage_district'] ?? '')),
        trim((string)($_POST['marriage_state'] ?? ''))
    ]);
    $venueAddrCombined = !empty($addrParts) ? implode(', ', $addrParts) : trim((string)($_POST['venue_addr'] ?? ''));

    $ceremonyData = [
        'date' => !empty($_POST['marriage_date']) ? (strpos($_POST['marriage_date'], '/') !== false ? implode('-', array_reverse(explode('/', $_POST['marriage_date']))) : $_POST['marriage_date']) : ($_POST['ceremony_date'] ?? null),
        'time' => trim((string)($_POST['marriage_time'] ?? ($_POST['ceremony_time'] ?? ''))),
        'venue_type' => $venueTypeRaw ?: 'KEDIAMAN',
        'venue_name' => $venueNameRaw,
        'venue_address' => $venueAddrCombined,
        'mahar_type' => $_POST['mahar_type'] ?? 'Tunai',
        'mahar_amount' => (float)($_POST['mahar_amount'] ?? 0),
        'mahar_desc' => $_POST['mahar_val'] ?? ($_POST['mahar_desc'] ?? ''),
        'jurunikah' => '',
        'kariah' => $kariah,
        'tauliah' => ''
    ];

    $receiptNo = 'MLK-KEW38-' . date('Y') . '-' . rand(100000, 999999);
    $paymentData = [
        'receipt_no' => $receiptNo,
        'invoice_no' => 'INV-' . date('Y') . '-JAIM-' . rand(10000, 99999),
        'amount' => (!empty($_POST['smart_card']) && $_POST['smart_card'] == '1') ? 70.00 : 30.00,
        'method' => $_POST['pay_method'] ?? 'FPX',
        'bank' => $_POST['pay_bank'] ?? 'Maybank2u',
        'smart_card' => (!empty($_POST['smart_card']) && $_POST['smart_card'] == '1') ? 1 : 0,
        'trans_ref' => 'FPX-AUTH-' . rand(100000, 999999)
    ];

    if (function_exists('dbSaveFullApplication')) {
        dbSaveFullApplication($userId, $ref_no, $jurisdiction, $kariah, $groomData, $brideData, $waliData, $ceremonyData, $paymentData);
    }

    // Always update session variables so dashboard reflects this data immediately
    $_SESSION['reference_no'] = $ref_no;
    $_SESSION['user_id'] = $userId;
    $_SESSION['user_name'] = $groom_name;
    $_SESSION['user_ic'] = $groom_ic;
    $_SESSION['user_email'] = $groomData['email'];
    $_SESSION['user_phone'] = $groomData['phone'];
    $_SESSION['groom_state'] = $groomState;
    $_SESSION['bride_name'] = $bride_name;
    $_SESSION['bride_ic'] = $bride_ic;
    $_SESSION['bride_state'] = $brideState;
    $_SESSION['jurisdiction'] = $groomState;
    $_SESSION['kariah_zone'] = $kariah;
    $_SESSION['wali_name'] = $waliData['name'];
    $_SESSION['cadangan_tarikh'] = trim((string)($_POST['marriage_date'] ?? ''));
    $_SESSION['cadangan_masa'] = $ceremonyData['time'];
    $_SESSION['cadangan_lokasi'] = $ceremonyData['venue_name'];
    $_SESSION['cadangan_alamat'] = $ceremonyData['venue_address'];
    $_SESSION['jurunikah_nama'] = $ceremonyData['jurunikah'];
    $_SESSION['jurunikah_kariah'] = $kariah;
    if ($action === 'save_full_application' || $action === 'submit_final') {
        $_SESSION['approval_phase'] = 3;
        $_SESSION['app_status'] = 'DIHANTAR';
    }

    if (isset($_POST['is_ajax'])) {
        header('Content-Type: application/json');
        echo json_encode([
            'success' => true,
            'ref_no' => $ref_no,
            'receipt_no' => $receiptNo
        ]);
        exit();
    }

    $msg_success = ($action === 'save_full_application' || $action === 'submit_final') 
        ? "Permohonan Kebenaran Berkahwin (Borang 2A) bernombor $ref_no telah berjaya dihantar ke Jabatan Agama Islam!"
        : "Draf permohonan berjaya disimpan dalam sistem awan selamat MyNikah GovTech.";
}
?>
<!DOCTYPE html>
<html lang="ms">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Permohonan Kebenaran Berkahwin MyNikah • Modul Pemohon Rasmi</title>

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
                    },
                    colors: {
                        sppim: {
                            navy: '#243579',
                            dark: '#1c2b66',
                            header: '#283891',
                            bg: '#f8fafc',
                            input: '#edf2f7'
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
            color: #1e293b;
        }
        .step-transition {
            transition: all 0.25s ease-in-out;
        }
        /* SPPIM Accordion Card Styling */
        .sppim-card {
            background-color: #ffffff;
            border-radius: 0.75rem;
            overflow: hidden;
            box-shadow: 0 1px 3px 0 rgba(0, 0, 0, 0.06);
            border: 1px solid #e2e8f0;
            margin-bottom: 1.5rem;
        }
        .sppim-header {
            background-color: #243579;
            color: #ffffff;
            padding: 0.85rem 1.25rem;
            display: flex;
            align-items: center;
            justify-content: space-between;
            font-weight: 800;
            font-size: 0.8125rem;
            letter-spacing: 0.05em;
            text-transform: uppercase;
        }
        .sppim-body {
            padding: 1.25rem 1.5rem;
        }
        .sppim-label {
            display: block;
            font-size: 0.75rem;
            font-weight: 700;
            color: #1e293b;
            margin-bottom: 0.35rem;
        }
        .sppim-req {
            color: #ef4444;
            margin-left: 2px;
        }
        .sppim-input {
            width: 100%;
            background-color: #f1f5f9;
            border: 1px solid #cbd5e1;
            color: #0f172a;
            font-size: 0.8125rem;
            font-weight: 600;
            border-radius: 0.5rem;
            padding: 0.65rem 0.85rem;
            outline: none;
            transition: all 0.2s ease;
        }
        .sppim-input:focus {
            background-color: #ffffff;
            border-color: #2563eb;
            box-shadow: 0 0 0 2px rgba(37, 99, 235, 0.15);
        }
        .sppim-select {
            width: 100%;
            background-color: #f1f5f9;
            border: 1px solid #cbd5e1;
            color: #0f172a;
            font-size: 0.8125rem;
            font-weight: 600;
            border-radius: 0.5rem;
            padding: 0.65rem 0.85rem;
            outline: none;
            transition: all 0.2s ease;
        }
        .sppim-select:focus {
            background-color: #ffffff;
            border-color: #2563eb;
        }
        /* Custom scrollbars */
        ::-webkit-scrollbar {
            width: 6px;
            height: 6px;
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
<body class="min-h-screen flex flex-col antialiased selection:bg-blue-600 selection:text-white">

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

                <!-- 2. Permohonan Baru (Active on applicationForm.php) -->
                <a href="applicationForm.php" class="flex items-center justify-between px-3.5 py-2.5 rounded-xl text-xs font-bold bg-blue-600/15 text-blue-400 border border-blue-500/20 shadow-xs transition group">
                    <div class="flex items-center gap-3">
                        <i class="fa-regular fa-pen-to-square text-sm w-4 text-blue-400"></i>
                        <span>Permohonan Baru</span>
                    </div>
                    <div class="flex items-center gap-1.5">
                        <span class="w-2 h-2 rounded-full bg-blue-500 animate-pulse"></span>
                        <span class="bg-slate-800 text-slate-300 text-[10px] font-bold px-2 py-0.5 rounded-md">2A</span>
                    </div>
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
        <!-- TOP HEADER BAR (Standardized GovTech Header)                -->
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
                        <span id="topJurisdiction"><?= !empty($jurisdiction) ? htmlspecialchars($jurisdiction) : 'Pilih Negeri' ?></span>
                    </span>
                    <span class="text-slate-300 hidden sm:inline">•</span>
                    <span class="text-slate-500 font-medium hidden sm:inline" id="topKariah"><?= !empty($kariah_zone) ? 'Kariah ' . htmlspecialchars($kariah_zone) : 'Kariah: Belum Ditetapkan' ?></span>
                </div>
            </div>

            <!-- Right Side Actions & User Info -->
            <div class="flex items-center gap-3">
                
                <button type="button" onclick="simpanDrafManual()" class="hidden sm:flex items-center gap-2 px-3 py-1.5 rounded-full border border-slate-200 bg-white hover:bg-slate-50 text-slate-700 text-xs font-bold transition shadow-2xs" title="Simpan draf borang">
                    <i class="fa-regular fa-floppy-disk text-slate-500"></i>
                    <span>Simpan Draf</span>
                </button>

                <!-- User Profile Pill -->
                <div class="flex items-center gap-2.5 pl-2 border-l border-slate-200">
                    <div class="w-8 h-8 rounded-full bg-slate-200 text-slate-700 flex items-center justify-center font-bold text-xs ring-2 ring-white" id="headerUserAvatar">
                        <i class="fa-solid fa-user text-slate-500 text-xs"></i>
                    </div>
                    <div class="text-left hidden lg:block">
                        <span class="text-xs font-extrabold text-slate-900 block leading-tight" id="headerUserName"><?= !empty($user_name) ? htmlspecialchars($user_name) : '-' ?></span>
                        <span class="text-[10px] text-emerald-600 font-bold block leading-tight">Pemohon Sah</span>
                    </div>
                </div>

            </div>

        </header>

        <!-- ========================================================== -->
        <!-- SUB-HEADER APPLICATION STATUS & REFERENCE BAR              -->
        <!-- ========================================================== -->
        <section class="bg-white border-b border-slate-200/80 px-4 sm:px-6 lg:px-8 py-5">
            <div class="max-w-7xl mx-auto flex flex-col md:flex-row md:items-center justify-between gap-4">
                
                <!-- Title & Metadata -->
                <div class="flex items-start gap-3.5">
                    <div class="w-12 h-12 rounded-2xl bg-[#0f172a] text-white flex items-center justify-center shrink-0 shadow-sm">
                        <i class="fa-solid fa-book-bookmark text-xl text-blue-400"></i>
                    </div>
                    <div>
                        <div class="flex items-center gap-2 flex-wrap text-xs mb-1">
                            <span class="font-extrabold text-slate-900 tracking-wider">NO. RUJUKAN: <span id="headerRefNo"><?= !empty($reference_no) ? htmlspecialchars($reference_no) : '-' ?></span></span>
                            <input type="hidden" name="ref_no" id="input_ref_no" value="<?= htmlspecialchars($reference_no) ?>">
                            <span class="text-slate-300">•</span>
                            
                            <!-- Officer Verification Badge -->
                            <span id="headerIcBadge" class="bg-slate-100 text-slate-600 border border-slate-200 font-bold px-2.5 py-0.5 rounded-full text-[10px] flex items-center gap-1.5 shadow-2xs">
                                <?= !empty($reference_no) ? '<i class="fa-solid fa-clock-rotate-left text-amber-600"></i> No. Kad Pengenalan: Perlu Pengesahan Pegawai' : '<i class="fa-regular fa-file"></i> Borang Permohonan Baru' ?>
                            </span>

                            <span class="bg-blue-50 text-blue-700 border border-blue-200/60 font-bold px-2 py-0.5 rounded text-[10px] flex items-center gap-1" id="headerStateBadge">
                                <span class="w-1.5 h-1.5 rounded-full bg-blue-600"></span>
                                <span id="lblHeaderNegeri"><?= !empty($jurisdiction) ? htmlspecialchars($jurisdiction) : 'Negeri Pendaftaran' ?></span>
                            </span>
                        </div>
                        <h1 class="text-lg sm:text-xl font-extrabold text-slate-900 tracking-tight leading-tight">
                            Permohonan Kebenaran Berkahwin
                        </h1>
                        <p class="text-xs text-slate-500 mt-0.5 flex items-center gap-1.5">
                            <i class="fa-solid fa-landmark text-slate-400 text-[10px]"></i>
                            <span id="headerEnactmentLabel"><?= !empty($jurisdiction) ? 'Di Bawah Enakmen Undang-Undang Keluarga Islam ' . htmlspecialchars($jurisdiction) : 'Enakmen Undang-Undang Keluarga Islam' ?></span>
                        </p>
                    </div>
                </div>

                <!-- Right Action Buttons in Sub-Header -->
                <div class="flex items-center gap-2 flex-wrap self-start md:self-auto">
                    <!-- Quick Autofill & Reset buttons for testing -->
                    <button type="button" onclick="isiDataContoh()" class="bg-blue-50 border border-blue-200 hover:bg-blue-100 text-blue-700 font-bold text-xs px-3.5 py-2.5 rounded-xl shadow-2xs transition flex items-center gap-1.5" title="Isi semua data contoh secara automatik">
                        <i class="fa-solid fa-wand-magic-sparkles text-blue-600"></i>
                        <span>Isi Contoh</span>
                    </button>
                    <button type="button" onclick="kosongkanBorang()" class="bg-slate-50 border border-slate-200 hover:bg-slate-100 text-slate-700 font-bold text-xs px-3 py-2.5 rounded-xl shadow-2xs transition flex items-center gap-1.5" title="Kosongkan semua data dalam borang">
                        <i class="fa-solid fa-rotate-left text-slate-500"></i>
                        <span>Kosongkan</span>
                    </button>
                    <button type="button" onclick="simpanDrafManual()" class="bg-white border border-slate-200 hover:border-slate-300 hover:bg-slate-50 text-slate-700 font-bold text-xs px-3.5 py-2.5 rounded-xl shadow-2xs transition flex items-center gap-1.5">
                        <i class="fa-regular fa-floppy-disk text-slate-500"></i>
                        <span>Simpan Draf</span>
                    </button>
                </div>

            </div>
        </section>


        <!-- ========================================================== -->
        <!-- 6-STEP HORIZONTAL STEPPER NAVIGATION                       -->
        <!-- ========================================================== -->
        <nav class="bg-white border-b border-slate-200/80 px-4 sm:px-6 lg:px-8 py-3.5 sticky top-0 z-20 shadow-2xs overflow-x-auto">
            <div class="max-w-7xl mx-auto flex items-center justify-between min-w-[880px] gap-2">
                
                <!-- STEP 1: Maklumat Pemohon -->
                <button type="button" onclick="goToStep(1)" id="stepTab-1" class="step-btn flex-1 p-2.5 rounded-2xl flex items-center gap-3 transition border text-left bg-blue-50/70 border-blue-600 text-blue-900 shadow-2xs">
                    <div class="w-8 h-8 rounded-full bg-[#0f172a] text-white font-extrabold flex items-center justify-center shrink-0 text-xs" id="stepIcon-1">
                        1
                    </div>
                    <div class="min-w-0">
                        <span class="text-[10px] font-extrabold tracking-wider uppercase block text-blue-700" id="stepStatus-1">LANGKAH 1 (SEMASA)</span>
                        <strong class="text-xs font-bold text-slate-900 truncate block">Maklumat Pemohon</strong>
                    </div>
                </button>

                <div class="w-4 h-0.5 bg-slate-200 shrink-0" id="stepLine-1"></div>

                <!-- STEP 2: Maklumat Pasangan -->
                <button type="button" onclick="goToStep(2)" id="stepTab-2" class="step-btn flex-1 p-2.5 rounded-2xl flex items-center gap-3 transition border border-transparent hover:border-slate-200 hover:bg-slate-50 text-left text-slate-500">
                    <div class="w-8 h-8 rounded-full bg-slate-200 text-slate-700 font-extrabold flex items-center justify-center shrink-0 text-xs" id="stepIcon-2">
                        2
                    </div>
                    <div class="min-w-0">
                        <span class="text-[10px] font-extrabold tracking-wider uppercase block text-slate-400" id="stepStatus-2">LANGKAH 2</span>
                        <strong class="text-xs font-bold text-slate-800 truncate block">Maklumat Pasangan</strong>
                    </div>
                </button>

                <div class="w-4 h-0.5 bg-slate-200 shrink-0" id="stepLine-2"></div>

                <!-- STEP 3: Wali & Saksi -->
                <button type="button" onclick="goToStep(3)" id="stepTab-3" class="step-btn flex-1 p-2.5 rounded-2xl flex items-center gap-3 transition border border-transparent hover:border-slate-200 hover:bg-slate-50 text-left text-slate-500">
                    <div class="w-8 h-8 rounded-full bg-slate-200 text-slate-700 font-extrabold flex items-center justify-center shrink-0 text-xs" id="stepIcon-3">
                        3
                    </div>
                    <div class="min-w-0">
                        <span class="text-[10px] font-extrabold tracking-wider uppercase block text-slate-400" id="stepStatus-3">LANGKAH 3</span>
                        <strong class="text-xs font-bold text-slate-800 truncate block">Maklumat Wali</strong>
                    </div>
                </button>

                <div class="w-4 h-0.5 bg-slate-200 shrink-0" id="stepLine-3"></div>

                <!-- STEP 4: Kebenaran & Mahar -->
                <button type="button" onclick="goToStep(4)" id="stepTab-4" class="step-btn flex-1 p-2.5 rounded-2xl flex items-center gap-3 transition border border-transparent hover:border-slate-200 hover:bg-slate-50 text-left text-slate-500">
                    <div class="w-8 h-8 rounded-full bg-slate-200 text-slate-700 font-extrabold flex items-center justify-center shrink-0 text-xs" id="stepIcon-4">
                        4
                    </div>
                    <div class="min-w-0">
                        <span class="text-[10px] font-extrabold tracking-wider uppercase block text-slate-400" id="stepStatus-4">LANGKAH 4</span>
                        <strong class="text-xs font-bold text-slate-800 truncate block">Kebenaran & Mahar</strong>
                    </div>
                </button>

                <div class="w-4 h-0.5 bg-slate-200 shrink-0" id="stepLine-4"></div>

                <!-- STEP 5: Dokumen Sokongan -->
                <button type="button" onclick="goToStep(5)" id="stepTab-5" class="step-btn flex-1 p-2.5 rounded-2xl flex items-center gap-3 transition border border-transparent hover:border-slate-200 hover:bg-slate-50 text-left text-slate-500">
                    <div class="w-8 h-8 rounded-full bg-slate-200 text-slate-700 font-extrabold flex items-center justify-center shrink-0 text-xs" id="stepIcon-5">
                        5
                    </div>
                    <div class="min-w-0">
                        <span class="text-[10px] font-extrabold tracking-wider uppercase block text-slate-400" id="stepStatus-5">LANGKAH 5</span>
                        <strong class="text-xs font-bold text-slate-800 truncate block">Dokumen Sokongan</strong>
                    </div>
                </button>

                <div class="w-4 h-0.5 bg-slate-200 shrink-0" id="stepLine-5"></div>

                <!-- STEP 6: Pembayaran Fi -->
                <button type="button" onclick="goToStep(6)" id="stepTab-6" class="step-btn flex-1 p-2.5 rounded-2xl flex items-center gap-3 transition border border-transparent hover:border-slate-200 hover:bg-slate-50 text-left text-slate-500">
                    <div class="w-8 h-8 rounded-full bg-slate-200 text-slate-700 font-extrabold flex items-center justify-center shrink-0 text-xs" id="stepIcon-6">
                        6
                    </div>
                    <div class="min-w-0">
                        <span class="text-[10px] font-extrabold tracking-wider uppercase block text-slate-400" id="stepStatus-6">LANGKAH 6</span>
                        <strong class="text-xs font-bold text-slate-800 truncate block">Pembayaran Fi</strong>
                    </div>
                </button>

            </div>
        </nav>


        <!-- ============================================================== -->
        <!-- MAIN FORM BODY & STEP CONTENTS                                 -->
        <!-- ============================================================== -->
        <main class="p-4 sm:p-6 lg:p-8 max-w-7xl mx-auto w-full flex-1">
            
            <!-- Step Incomplete Warning Notice (Appears when user tries to advance without completing current step) -->
            <div id="stepValidationAlert" class="mb-6 p-4 sm:p-5 rounded-2xl bg-red-50/95 border-2 border-red-400 text-red-950 hidden items-start gap-3.5 shadow-md animate-in fade-in duration-200">
                <div class="w-10 h-10 rounded-xl bg-red-600 text-white flex items-center justify-center shrink-0 mt-0.5 shadow-xs">
                    <i class="fa-solid fa-triangle-exclamation text-lg"></i>
                </div>
                <div class="text-xs space-y-2 flex-1 min-w-0">
                    <div class="flex items-center justify-between gap-2">
                        <strong id="valAlertTitle" class="text-red-950 font-extrabold text-sm sm:text-base block">
                            Langkah 1 Belum Lengkap: Sila Lengkapkan Semua Maklumat Mandatori
                        </strong>
                        <button type="button" onclick="closeStepValidationAlert()" class="text-red-400 hover:text-red-700 text-base font-bold p-1">
                            <i class="fa-solid fa-xmark"></i>
                        </button>
                    </div>
                    <p id="valAlertDesc" class="text-red-800 leading-relaxed font-semibold">
                        Anda perlu melengkapkan semua ruangan wajib bertanda (<span class="text-red-600 font-black">*</span>) bagi langkah ini sebelum dibenarkan beralih ke langkah seterusnya:
                    </p>
                    <div id="valAlertMissingList" class="flex flex-wrap gap-1.5 pt-1 max-h-36 overflow-y-auto">
                        <!-- Missing Field Badges injected dynamically -->
                    </div>
                    <div class="pt-2.5 flex items-center gap-2.5 flex-wrap">
                        <button type="button" onclick="focusFirstInvalid()" class="px-3.5 py-2 bg-red-600 hover:bg-red-700 text-white font-extrabold text-xs rounded-xl shadow-xs transition flex items-center gap-1.5 active:scale-95">
                            <i class="fa-solid fa-arrow-down text-xs"></i>
                            <span>Isi Ruangan Ini Sekarang</span>
                        </button>
                        <button type="button" onclick="closeStepValidationAlert()" class="px-3 py-2 bg-white border border-red-300 hover:bg-red-100/50 text-red-800 font-bold text-xs rounded-xl transition">
                            Tutup Peringatan
                        </button>
                    </div>
                </div>
            </div>

            <!-- Floating Toast for Scrolled Down / Mobile Views -->
            <div id="floatingValidationToast" class="fixed bottom-24 right-4 sm:right-8 z-50 max-w-sm w-full bg-slate-900 text-white p-4 rounded-2xl shadow-2xl border border-red-500/80 hidden animate-in slide-in-from-bottom-5 duration-300">
                <div class="flex items-start gap-3">
                    <div class="w-8 h-8 rounded-xl bg-red-600 text-white flex items-center justify-center shrink-0">
                        <i class="fa-solid fa-triangle-exclamation text-sm"></i>
                    </div>
                    <div class="flex-1 min-w-0">
                        <h5 class="text-xs font-black text-amber-300 uppercase tracking-wider" id="toastValTitle">Langkah Belum Lengkap</h5>
                        <p class="text-[11px] text-slate-300 mt-1 leading-snug" id="toastValMsg">Sila lengkapkan maklumat mandatori sebelum ke langkah seterusnya.</p>
                        <button type="button" onclick="focusFirstInvalid()" class="mt-2 text-[11px] font-bold text-blue-400 hover:text-blue-300 underline flex items-center gap-1">
                            <span>Tunjuk ruangan yang perlu diisi &rarr;</span>
                        </button>
                    </div>
                    <button type="button" onclick="closeFloatingToast()" class="text-slate-400 hover:text-white p-1">
                        <i class="fa-solid fa-xmark text-xs"></i>
                    </button>
                </div>
            </div>

            <!-- Draft Saved Toast Banner -->
            <div id="draftSaveToast" class="mb-5 p-3.5 rounded-2xl bg-emerald-50 border border-emerald-200 text-emerald-800 text-xs font-bold hidden items-center gap-2 shadow-sm animate-in fade-in duration-200">
                <i class="fa-solid fa-circle-check text-emerald-600 text-sm"></i>
                <span id="draftSaveMsg">Draf permohonan berjaya disimpan.</span>
            </div>

            <!-- Warning Notice regarding Officer Verification of IC -->
            <div class="mb-6 p-4 rounded-2xl bg-amber-50/90 border border-amber-300 text-amber-950 flex items-start gap-3 shadow-2xs">
                <div class="w-8 h-8 rounded-xl bg-amber-500/20 text-amber-700 flex items-center justify-center shrink-0 mt-0.5">
                    <i class="fa-solid fa-user-shield text-base"></i>
                </div>
                <div class="text-xs space-y-1">
                    <strong class="text-amber-900 font-extrabold block text-sm">Pemberitahuan: Semakan & Pengesahan No. Kad Pengenalan Oleh Pegawai</strong>
                    <p class="text-amber-800 leading-relaxed font-normal">
                        Sila pastikan maklumat kad pengenalan (No. MyKad) diisi dengan tepat mengikut kad pengenalan asal. Nombor kad pengenalan pemohon, pasangan, dan wali <strong>wajib melalui proses semakan dan pengesahan fizikal oleh Pegawai Pemeriksa <?= htmlspecialchars($groomJabatanDept) ?></strong> sebelum kebenaran berkahwin diluluskan.
                    </p>
                </div>
            </div>

            <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 sm:gap-8 items-start">
                
                <!-- ====================================================== -->
                <!-- LEFT MAIN COLUMN: STEP FORMS (COL-SPAN-8)             -->
                <!-- ====================================================== -->
                <div class="lg:col-span-8 space-y-6">

                    <!-- ================================================== -->
                    <!-- STEP 1 CONTENT: MAKLUMAT PEMOHON                   -->
                    <!-- ================================================== -->
                    <div id="stepContent-1" class="step-page space-y-6">
                        
                        <!-- CARD 1: MAKLUMAT PENGENALAN (Screenshot 1) -->
                        <div class="sppim-card">
                            <div class="sppim-header">
                                <span>MAKLUMAT PENGENALAN</span>
                                <i class="fa-solid fa-chevron-up text-white/80 text-xs"></i>
                            </div>
                            <div class="sppim-body">
                                <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-6">
                                    <div class="flex-1 space-y-2">
                                        <label class="sppim-label">
                                            No. Kad Pengenalan (Baru)<span class="sppim-req">*</span>
                                        </label>
                                        <input type="text" id="groom_ic" name="groom_ic" value="<?= htmlspecialchars($val_groom_ic) ?>" placeholder="Contoh: 020725040041" maxlength="14" class="sppim-input text-base font-bold tracking-wider" oninput="updateSummary()">
                                        
                                        <!-- Verification Badge Requirement -->
                                        <div class="pt-2 flex items-center gap-2 flex-wrap">
                                            <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-[11px] font-extrabold bg-amber-50 text-amber-800 border border-amber-300 shadow-2xs">
                                                 <i class="fa-solid fa-user-shield text-amber-600"></i>
                                                Perlu Pengesahan Pegawai
                                            </span>
                                            <span class="text-[11px] text-slate-500 font-medium">
                                                * Tertakluk kepada semakan fizikal oleh Pegawai Pemeriksa <?= htmlspecialchars($groomJabatanAcronym) ?>
                                            </span>
                                        </div>
                                    </div>

                                    <!-- Photo Avatar Box as shown in Screenshot 1 -->
                                    <div class="w-28 sm:w-32 h-36 sm:h-40 border-2 border-slate-700 bg-white p-2 flex flex-col items-center justify-center text-center shrink-0 rounded shadow-xs">
                                        <span class="text-[10px] font-bold text-slate-500 leading-tight block mb-2">Gambar<br>Pemohon</span>
                                        <div class="w-16 h-20 bg-slate-300 rounded flex flex-col items-center justify-end overflow-hidden">
                                            <i class="fa-solid fa-user-tie text-slate-500 text-3xl mb-1"></i>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- CARD 2: MAKLUMAT PEMOHON (Screenshot 2) -->
                        <div class="sppim-card">
                            <div class="sppim-header">
                                <span>MAKLUMAT PEMOHON</span>
                                <i class="fa-solid fa-chevron-up text-white/80 text-xs"></i>
                            </div>
                            <div class="sppim-body space-y-4">
                                
                                <!-- Nama Penuh -->
                                <div>
                                    <label class="sppim-label">
                                        Nama Mengikut Kad Pengenalan/Pasport<span class="sppim-req">*</span>
                                    </label>
                                    <input type="text" id="groom_name" name="groom_name" value="<?= htmlspecialchars($val_groom_name) ?>" placeholder="Contoh: MUHAMMAD ADLII BIN MOHD NIZAM" class="sppim-input font-bold uppercase" oninput="updateSummary()">
                                </div>

                                <!-- 2 Columns Grid -->
                                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                                    
                                    <!-- Tarikh Lahir with calendar icon -->
                                    <div>
                                        <label class="sppim-label">Tarikh Lahir<span class="sppim-req">*</span></label>
                                        <div class="relative flex items-center">
                                            <input type="text" id="groom_dob" name="groom_dob" value="<?= htmlspecialchars($val_groom_dob) ?>" placeholder="DD/MM/YYYY" class="sppim-input pr-10 font-medium">
                                            <span class="absolute right-3 text-blue-500 bg-blue-100 p-1 rounded"><i class="fa-regular fa-calendar text-xs"></i></span>
                                        </div>
                                    </div>

                                    <!-- Tempat Lahir -->
                                    <div>
                                        <label class="sppim-label">Tempat Lahir</label>
                                        <input type="text" id="groom_pob" name="groom_pob" value="<?= htmlspecialchars($val_groom_pob) ?>" placeholder="Contoh: MELAKA" class="sppim-input uppercase" list="list_negeri">
                                    </div>

                                    <!-- Umur -->
                                    <div>
                                        <label class="sppim-label">Umur</label>
                                        <input type="text" id="groom_age" name="groom_age" value="<?= htmlspecialchars($val_groom_age) ?>" placeholder="Contoh: 24 Tahun" class="sppim-input">
                                    </div>

                                    <!-- Bangsa -->
                                    <div>
                                        <label class="sppim-label">Bangsa<span class="sppim-req">*</span></label>
                                        <select id="groom_race" name="groom_race" class="sppim-select">
                                            <option value="" disabled>-- Sila Pilih --</option>
                                            <option value="MELAYU" <?= ($val_groom_race === 'MELAYU') ? 'selected' : '' ?>>MELAYU</option>
                                            <option value="CINA" <?= ($val_groom_race === 'CINA') ? 'selected' : '' ?>>CINA</option>
                                            <option value="INDIA" <?= ($val_groom_race === 'INDIA') ? 'selected' : '' ?>>INDIA</option>
                                            <option value="LAIN-LAIN" <?= ($val_groom_race === 'LAIN-LAIN') ? 'selected' : '' ?>>LAIN-LAIN</option>
                                        </select>
                                    </div>

                                    <!-- E-mel -->
                                    <div>
                                        <label class="sppim-label">E-mel<span class="sppim-req">*</span></label>
                                        <input type="email" id="groom_email" name="groom_email" value="<?= htmlspecialchars($val_groom_email) ?>" placeholder="nama@email.com" class="sppim-input">
                                    </div>

                                    <!-- No. Tel -->
                                    <div>
                                        <label class="sppim-label">No. Tel<span class="sppim-req">*</span></label>
                                        <input type="tel" id="groom_phone" name="groom_phone" value="<?= htmlspecialchars($val_groom_phone) ?>" placeholder="Contoh: 0122403473" class="sppim-input">
                                    </div>

                                    <!-- Status Warganegara -->
                                    <div>
                                        <label class="sppim-label">Status Warganegara<span class="sppim-req">*</span></label>
                                        <div class="flex items-center gap-4 pt-1">
                                            <label class="flex items-center gap-2 cursor-pointer text-xs font-bold text-slate-800">
                                                <input type="radio" name="groom_warganegara" id="groom_warga_1" value="WARGANEGARA" <?= ($val_groom_warganegara !== 'BUKAN WARGANEGARA') ? 'checked' : '' ?> class="w-4 h-4 text-blue-600">
                                                <span>WARGANEGARA</span>
                                            </label>
                                            <label class="flex items-center gap-2 cursor-pointer text-xs font-semibold text-slate-600">
                                                <input type="radio" name="groom_warganegara" id="groom_warga_2" value="BUKAN WARGANEGARA" <?= ($val_groom_warganegara === 'BUKAN WARGANEGARA') ? 'checked' : '' ?> class="w-4 h-4 text-blue-600">
                                                <span>BUKAN WARGANEGARA</span>
                                            </label>
                                        </div>
                                    </div>

                                    <!-- Status OKU -->
                                    <div>
                                        <label class="sppim-label">Status OKU</label>
                                        <div class="flex items-center gap-4 pt-1">
                                            <label class="flex items-center gap-2 cursor-pointer text-xs font-semibold text-slate-600">
                                                <input type="radio" name="groom_oku" id="groom_oku_1" value="YA" <?= ($val_groom_oku === 'YA') ? 'checked' : '' ?> class="w-4 h-4 text-blue-600">
                                                <span>YA</span>
                                            </label>
                                            <label class="flex items-center gap-2 cursor-pointer text-xs font-bold text-slate-800">
                                                <input type="radio" name="groom_oku" id="groom_oku_2" value="TIDAK" <?= ($val_groom_oku !== 'YA') ? 'checked' : '' ?> class="w-4 h-4 text-blue-600">
                                                <span>TIDAK</span>
                                            </label>
                                        </div>
                                    </div>

                                    <!-- Status Perkahwinan -->
                                    <div>
                                        <label class="sppim-label">Status<span class="sppim-req">*</span></label>
                                        <select id="groom_marital" name="groom_marital" class="sppim-select">
                                            <option value="" disabled>-- Sila Pilih --</option>
                                            <option value="TERUNA" <?= ($val_groom_marital === 'TERUNA') ? 'selected' : '' ?>>TERUNA</option>
                                            <option value="DUDA BERMATI ISTERI" <?= ($val_groom_marital === 'DUDA BERMATI ISTERI') ? 'selected' : '' ?>>DUDA BERMATI ISTERI</option>
                                            <option value="DUDA BERCERAI" <?= ($val_groom_marital === 'DUDA BERCERAI') ? 'selected' : '' ?>>DUDA BERCERAI</option>
                                            <option value="BERKAHWIN (POLIGAMI)" <?= ($val_groom_marital === 'BERKAHWIN (POLIGAMI)') ? 'selected' : '' ?>>BERKAHWIN (POLIGAMI)</option>
                                        </select>
                                    </div>

                                    <!-- Pendidikan Tertinggi -->
                                    <div>
                                        <label class="sppim-label">Pendidikan Tertinggi<span class="sppim-req">*</span></label>
                                        <select id="groom_education" name="groom_education" class="sppim-select">
                                            <option value="" disabled>-- Sila Pilih --</option>
                                            <option value="DIPLOMA" <?= ($val_groom_edu === 'DIPLOMA') ? 'selected' : '' ?>>DIPLOMA</option>
                                            <option value="IJAZAH SARJANA MUDA" <?= ($val_groom_edu === 'IJAZAH SARJANA MUDA') ? 'selected' : '' ?>>IJAZAH SARJANA MUDA</option>
                                            <option value="STPM / SPM" <?= ($val_groom_edu === 'STPM / SPM') ? 'selected' : '' ?>>STPM / SPM</option>
                                            <option value="SARJANA (MASTER)" <?= ($val_groom_edu === 'SARJANA (MASTER)') ? 'selected' : '' ?>>SARJANA (MASTER)</option>
                                            <option value="DOKTOR FALSAFAH (PHD)" <?= ($val_groom_edu === 'DOKTOR FALSAFAH (PHD)') ? 'selected' : '' ?>>DOKTOR FALSAFAH (PHD)</option>
                                        </select>
                                    </div>

                                    <!-- Saudara Baru (Mualaf) -->
                                    <div>
                                        <label class="sppim-label">Saudara Baru (Mualaf)</label>
                                        <div class="flex items-center gap-4 pt-1">
                                            <label class="flex items-center gap-2 cursor-pointer text-xs font-semibold text-slate-600">
                                                <input type="radio" name="groom_mualaf" id="groom_mualaf_1" value="YA" <?= ($val_groom_mualaf === 'YA') ? 'checked' : '' ?> class="w-4 h-4 text-blue-600">
                                                <span>YA</span>
                                            </label>
                                            <label class="flex items-center gap-2 cursor-pointer text-xs font-bold text-slate-800">
                                                <input type="radio" name="groom_mualaf" id="groom_mualaf_2" value="TIDAK" <?= ($val_groom_mualaf !== 'YA') ? 'checked' : '' ?> class="w-4 h-4 text-blue-600">
                                                <span>TIDAK</span>
                                            </label>
                                        </div>
                                    </div>

                                    <!-- Pendidikan Agama -->
                                    <div>
                                        <label class="sppim-label">Pendidikan Agama</label>
                                        <select id="groom_religious_edu" name="groom_religious_edu" class="sppim-select">
                                            <option value="" disabled>-- Sila Pilih --</option>
                                            <option value="DIPLOMA" <?= ($val_groom_religious_edu === 'DIPLOMA') ? 'selected' : '' ?>>DIPLOMA</option>
                                            <option value="SEKOLAH MENENGAH AGAMA (SMA)" <?= ($val_groom_religious_edu === 'SEKOLAH MENENGAH AGAMA (SMA)') ? 'selected' : '' ?>>SEKOLAH MENENGAH AGAMA (SMA)</option>
                                            <option value="SIJIL PENGAJIAN ISLAM" <?= ($val_groom_religious_edu === 'SIJIL PENGAJIAN ISLAM') ? 'selected' : '' ?>>SIJIL PENGAJIAN ISLAM</option>
                                            <option value="SEKOLAH RENDAH AGAMA (SRA)" <?= ($val_groom_religious_edu === 'SEKOLAH RENDAH AGAMA (SRA)') ? 'selected' : '' ?>>SEKOLAH RENDAH AGAMA (SRA)</option>
                                            <option value="TIADA" <?= ($val_groom_religious_edu === 'TIADA') ? 'selected' : '' ?>>TIADA PENDIDIKAN FORMAL AGAMA</option>
                                        </select>
                                    </div>

                                </div>

                            </div>
                        </div>

                        <!-- CARD 3: ALAMAT TETAP (Screenshot 3) -->
                        <div class="sppim-card">
                            <div class="sppim-header">
                                <span>ALAMAT TETAP</span>
                                <i class="fa-solid fa-chevron-up text-white/80 text-xs"></i>
                            </div>
                            <div class="sppim-body space-y-3.5">
                                
                                <div>
                                    <label class="sppim-label">
                                        Alamat Tetap (Seperti dalam dokumen pengenalan)<span class="sppim-req">*</span>
                                    </label>
                                    <div class="space-y-2">
                                        <input type="text" id="groom_addr_1" name="groom_addr_1" value="<?= htmlspecialchars($val_groom_addr_1) ?>" placeholder="Alamat Baris 1" class="sppim-input uppercase">
                                        <input type="text" id="groom_addr_2" name="groom_addr_2" value="<?= htmlspecialchars($val_groom_addr_2) ?>" placeholder="Alamat Baris 2" class="sppim-input uppercase">
                                        <input type="text" id="groom_addr_3" name="groom_addr_3" value="<?= htmlspecialchars($val_groom_addr_3) ?>" placeholder="Alamat Baris 3 (Pilihan)" class="sppim-input uppercase">
                                    </div>
                                </div>

                                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                                    <div>
                                        <label class="sppim-label">Negara<span class="sppim-req">*</span></label>
                                        <select id="groom_country" name="groom_country" class="sppim-select">
                                            <option value="MALAYSIA" selected>MALAYSIA</option>
                                        </select>
                                    </div>

                                    <div>
                                        <label class="sppim-label">Negeri<span class="sppim-req">*</span></label>
                                        <select id="groom_state" name="groom_state" class="sppim-select">
                                            <?= renderStateOptions($val_groom_state) ?>
                                        </select>
                                    </div>

                                    <div>
                                        <label class="sppim-label">Bandar</label>
                                        <input type="text" id="groom_city" name="groom_city" value="<?= htmlspecialchars($val_groom_city) ?>" placeholder="Bandar" class="sppim-input uppercase">
                                    </div>

                                    <div>
                                        <label class="sppim-label">Daerah<span class="sppim-req">*</span></label>
                                        <input type="text" id="groom_district" name="groom_district" value="<?= htmlspecialchars($val_groom_district) ?>" placeholder="Contoh: KUALA LUMPUR atau ALOR GAJAH" class="sppim-input uppercase font-medium" list="list_daerah">
                                    </div>

                                    <div>
                                        <label class="sppim-label">Poskod<span class="sppim-req">*</span></label>
                                        <input type="text" id="groom_postcode" name="groom_postcode" value="<?= htmlspecialchars($val_groom_postcode) ?>" placeholder="Poskod" class="sppim-input font-bold">
                                    </div>
                                </div>

                            </div>
                        </div>

                        <!-- CARD 4: ALAMAT BERMASTAUTIN/ SEMASA (Screenshot 4) -->
                        <div class="sppim-card">
                            <div class="sppim-header">
                                <span>ALAMAT BERMASTAUTIN/ SEMASA</span>
                                <i class="fa-solid fa-chevron-up text-white/80 text-xs"></i>
                            </div>
                            <div class="sppim-body space-y-3.5">
                                
                                <div class="flex items-center justify-between pb-1">
                                    <label class="sppim-label mb-0">
                                        Alamat Bermastautin/ Semasa<span class="sppim-req">*</span>
                                    </label>
                                    <label class="flex items-center gap-2 cursor-pointer text-xs font-semibold text-blue-700">
                                        <input type="checkbox" id="groom_same_addr" onchange="salinAlamatTetapGroom()" class="w-4 h-4 text-blue-600 rounded">
                                        <span>Sama Seperti Alamat Tetap</span>
                                    </label>
                                </div>

                                <div class="space-y-2">
                                    <input type="text" id="groom_stay_addr_1" name="groom_stay_addr_1" value="<?= htmlspecialchars($val_groom_addr_1) ?>" placeholder="Alamat Baris 1" class="sppim-input uppercase">
                                    <input type="text" id="groom_stay_addr_2" name="groom_stay_addr_2" value="<?= htmlspecialchars($val_groom_addr_2) ?>" placeholder="Alamat Baris 2" class="sppim-input uppercase">
                                    <input type="text" id="groom_stay_addr_3" name="groom_stay_addr_3" value="<?= htmlspecialchars($val_groom_addr_3) ?>" placeholder="Alamat Baris 3" class="sppim-input uppercase">
                                </div>

                                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                                    <div>
                                        <label class="sppim-label">Negara<span class="sppim-req">*</span></label>
                                        <select id="groom_stay_country" name="groom_stay_country" class="sppim-select">
                                            <option value="MALAYSIA" selected>MALAYSIA</option>
                                        </select>
                                    </div>

                                    <div>
                                        <label class="sppim-label">Negeri<span class="sppim-req">*</span></label>
                                        <select id="groom_stay_state" name="groom_stay_state" class="sppim-select">
                                            <?= renderStateOptions($val_groom_state) ?>
                                        </select>
                                    </div>

                                    <div>
                                        <label class="sppim-label">Bandar</label>
                                        <input type="text" id="groom_stay_city" name="groom_stay_city" value="<?= htmlspecialchars($val_groom_city) ?>" placeholder="Bandar" class="sppim-input uppercase">
                                    </div>

                                    <div>
                                        <label class="sppim-label">Daerah<span class="sppim-req">*</span></label>
                                        <input type="text" id="groom_stay_district" name="groom_stay_district" value="<?= htmlspecialchars($val_groom_district) ?>" placeholder="Contoh: KUALA LUMPUR atau ALOR GAJAH" class="sppim-input uppercase font-medium" list="list_daerah">
                                    </div>

                                    <div>
                                        <label class="sppim-label">Poskod<span class="sppim-req">*</span></label>
                                        <input type="text" id="groom_stay_postcode" name="groom_stay_postcode" value="<?= htmlspecialchars($val_groom_postcode) ?>" placeholder="Poskod" class="sppim-input font-bold">
                                    </div>

                                    <div>
                                        <label class="sppim-label">Kariah<span class="sppim-req">*</span></label>
                                        <input type="text" id="groom_kariah" name="groom_kariah" value="<?= htmlspecialchars($val_groom_kariah) ?>" placeholder="Contoh: MASJID BUKIT BARU / MASJID JAMEK" class="sppim-input uppercase font-medium" list="list_kariah">
                                    </div>

                                    <div>
                                        <label class="sppim-label">Parlimen (Tempat Mastautin)<span class="sppim-req">*</span></label>
                                        <input type="text" id="groom_parlimen" name="groom_parlimen" value="<?= htmlspecialchars($val_groom_parlimen) ?>" placeholder="Contoh: HANG TUAH JAYA" class="sppim-input uppercase">
                                    </div>

                                    <div>
                                        <label class="sppim-label">DUN (Tempat Mastautin)<span class="sppim-req">*</span></label>
                                        <input type="text" id="groom_dun" name="groom_dun" value="<?= htmlspecialchars($val_groom_dun) ?>" placeholder="Contoh: BUKIT KATIL" class="sppim-input uppercase">
                                    </div>
                                </div>

                            </div>
                        </div>

                        <!-- CARD 5: MAKLUMAT PEKERJAAN (Screenshot 5) -->
                        <div class="sppim-card">
                            <div class="sppim-header">
                                <span>MAKLUMAT PEKERJAAN</span>
                                <i class="fa-solid fa-chevron-up text-white/80 text-xs"></i>
                            </div>
                            <div class="sppim-body space-y-3.5">
                                
                                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                                    <div>
                                        <label class="sppim-label">Jenis Pekerjaan<span class="sppim-req">*</span></label>
                                        <select id="groom_job_type" name="groom_job_type" class="sppim-select">
                                            <option value="" disabled>-- Sila Pilih --</option>
                                            <option value="SWASTA" <?= ($val_groom_job_type === 'SWASTA') ? 'selected' : '' ?>>SWASTA</option>
                                            <option value="KERAJAAN" <?= ($val_groom_job_type === 'KERAJAAN') ? 'selected' : '' ?>>KERAJAAN</option>
                                            <option value="BEKERJA SENDIRI / PERNIAGAAN" <?= ($val_groom_job_type === 'BEKERJA SENDIRI / PERNIAGAAN') ? 'selected' : '' ?>>BEKERJA SENDIRI / PERNIAGAAN</option>
                                            <option value="TIDAK BEKERJA" <?= ($val_groom_job_type === 'TIDAK BEKERJA') ? 'selected' : '' ?>>TIDAK BEKERJA</option>
                                        </select>
                                    </div>

                                    <div>
                                        <label class="sppim-label">Pekerjaan<span class="sppim-req">*</span></label>
                                        <input type="text" id="groom_job_title" name="groom_job_title" value="<?= htmlspecialchars($val_groom_job_title) ?>" placeholder="Contoh: JURUJUAL KERETA" class="sppim-input uppercase font-bold" oninput="updateSummary()">
                                    </div>
                                </div>

                                <div>
                                    <label class="sppim-label">Pendapatan<span class="sppim-req">*</span></label>
                                    <div class="relative flex items-center max-w-sm">
                                        <span class="absolute left-3 text-xs font-bold text-slate-500">RM</span>
                                        <input type="text" id="groom_income" name="groom_income" value="<?= htmlspecialchars($val_groom_income) ?>" placeholder="0.00" class="sppim-input pl-10 font-bold">
                                    </div>
                                </div>

                                <div>
                                    <label class="sppim-label">Alamat Tempat Kerja<span class="sppim-req">*</span></label>
                                    <div class="space-y-2">
                                        <input type="text" id="groom_work_addr_1" name="groom_work_addr_1" value="<?= htmlspecialchars($val_groom_work_addr_1) ?>" placeholder="Nama Majikan / Syarikat" class="sppim-input uppercase">
                                        <input type="text" id="groom_work_addr_2" name="groom_work_addr_2" value="<?= htmlspecialchars($val_groom_work_addr_2) ?>" placeholder="Alamat Tempat Kerja" class="sppim-input uppercase">
                                        <input type="text" id="groom_work_addr_3" name="groom_work_addr_3" value="<?= htmlspecialchars($val_groom_work_addr_3) ?>" placeholder="Alamat Baris 3" class="sppim-input uppercase">
                                    </div>
                                </div>

                                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                                    <div>
                                        <label class="sppim-label">Negara<span class="sppim-req">*</span></label>
                                        <select id="groom_work_country" name="groom_work_country" class="sppim-select">
                                            <option value="MALAYSIA" selected>MALAYSIA</option>
                                        </select>
                                    </div>

                                    <div>
                                        <label class="sppim-label">Negeri<span class="sppim-req">*</span></label>
                                        <select id="groom_work_state" name="groom_work_state" class="sppim-select">
                                            <?= renderStateOptions($val_groom_work_state) ?>
                                        </select>
                                    </div>

                                    <div>
                                        <label class="sppim-label">Bandar</label>
                                        <input type="text" id="groom_work_city" name="groom_work_city" value="<?= htmlspecialchars($val_groom_work_city) ?>" placeholder="Bandar" class="sppim-input uppercase">
                                    </div>

                                    <div>
                                        <label class="sppim-label">Poskod<span class="sppim-req">*</span></label>
                                        <input type="text" id="groom_work_postcode" name="groom_work_postcode" value="<?= htmlspecialchars($val_groom_work_postcode) ?>" placeholder="Poskod" class="sppim-input font-bold">
                                    </div>

                                    <div class="sm:col-span-2">
                                        <label class="sppim-label">No. Tel. Tempat Kerja<span class="sppim-req">*</span></label>
                                        <input type="tel" id="groom_work_phone" name="groom_work_phone" value="<?= htmlspecialchars($val_groom_work_phone) ?>" placeholder="Contoh: 016-299 6736" class="sppim-input max-w-sm">
                                    </div>
                                </div>

                            </div>
                        </div>

                    </div>


                    <!-- ================================================== -->
                    <!-- STEP 2 CONTENT: MAKLUMAT PASANGAN (BAKAL ISTERI)   -->
                    <!-- ================================================== -->
                    <div id="stepContent-2" class="step-page space-y-6 hidden">
                        
                        <!-- CARD 1: MAKLUMAT PENGENALAN PASANGAN (Screenshot 6) -->
                        <div class="sppim-card">
                            <div class="sppim-header">
                                <span>MAKLUMAT PENGENALAN</span>
                                <i class="fa-solid fa-chevron-up text-white/80 text-xs"></i>
                            </div>
                            <div class="sppim-body">
                                <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-6">
                                    <div class="flex-1 space-y-2">
                                        <label class="sppim-label">
                                            No. Kad Pengenalan (Baru)<span class="sppim-req">*</span>
                                        </label>
                                        <input type="text" id="bride_ic" name="bride_ic" value="<?= htmlspecialchars($val_bride_ic) ?>" placeholder="Contoh: 021128012012" maxlength="14" class="sppim-input text-base font-bold tracking-wider" oninput="updateSummary()">
                                        
                                        <!-- Verification Badge Requirement -->
                                        <div class="pt-2 flex items-center gap-2 flex-wrap">
                                            <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-[11px] font-extrabold bg-amber-50 text-amber-800 border border-amber-300 shadow-2xs">
                                                <i class="fa-solid fa-user-shield text-amber-600"></i>
                                                Perlu Pengesahan Pegawai
                                            </span>
                                            <span class="text-[11px] text-slate-500 font-medium">
                                                * Tertakluk kepada semakan fizikal oleh Pegawai Pemeriksa <?= htmlspecialchars($groomJabatanAcronym) ?>
                                            </span>
                                        </div>
                                    </div>

                                    <!-- Hijab Female Avatar Box as shown in Screenshot 6 -->
                                    <div class="w-28 sm:w-32 h-36 sm:h-40 border-2 border-slate-700 bg-white p-2 flex flex-col items-center justify-center text-center shrink-0 rounded shadow-xs">
                                        <span class="text-[10px] font-bold text-slate-500 leading-tight block mb-2">Gambar<br>Pemohon</span>
                                        <div class="w-16 h-20 bg-slate-300 rounded flex flex-col items-center justify-end overflow-hidden">
                                            <svg class="w-14 h-16 text-slate-500" viewBox="0 0 24 24" fill="currentColor">
                                                <path d="M12 2a5 5 0 0 0-5 5v1.2C5.8 9.3 5 11 5 13c0 2.2 1.3 4 3 4.7V20c0 1.1.9 2 2 2h4c1.1 0 2-.9 2-2v-2.3c1.7-.7 3-2.5 3-4.7 0-2-.8-3.7-2-4.8V7a5 5 0 0 0-5-5zm0 2c1.7 0 3 1.3 3 3v1h-6V7c0-1.7 1.3-3 3-3z"/>
                                            </svg>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- CARD 2: MAKLUMAT PEMOHON PASANGAN (Screenshot 7) -->
                        <div class="sppim-card">
                            <div class="sppim-header">
                                <span>MAKLUMAT PEMOHON</span>
                                <i class="fa-solid fa-chevron-up text-white/80 text-xs"></i>
                            </div>
                            <div class="sppim-body space-y-4">
                                
                                <!-- Nama Penuh -->
                                <div>
                                    <label class="sppim-label">
                                        Nama Mengikut Kad Pengenalan/Pasport<span class="sppim-req">*</span>
                                    </label>
                                    <input type="text" id="bride_name" name="bride_name" value="<?= htmlspecialchars($val_bride_name) ?>" placeholder="Contoh: NUR FARIZAH NATASYA BINTI HAMZAH" class="sppim-input font-bold uppercase" oninput="updateSummary()">
                                </div>

                                <!-- 2 Columns Grid -->
                                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                                    
                                    <!-- Tarikh Lahir with calendar icon -->
                                    <div>
                                        <label class="sppim-label">Tarikh Lahir<span class="sppim-req">*</span></label>
                                        <div class="relative flex items-center">
                                            <input type="text" id="bride_dob" name="bride_dob" value="<?= htmlspecialchars($val_bride_dob) ?>" placeholder="DD/MM/YYYY" class="sppim-input pr-10 font-medium">
                                            <span class="absolute right-3 text-blue-500 bg-blue-100 p-1 rounded"><i class="fa-regular fa-calendar text-xs"></i></span>
                                        </div>
                                    </div>

                                    <!-- Tempat Lahir -->
                                    <div>
                                        <label class="sppim-label">Tempat Lahir</label>
                                        <input type="text" id="bride_pob" name="bride_pob" value="<?= htmlspecialchars($val_bride_pob) ?>" placeholder="Contoh: JOHOR" class="sppim-input uppercase" list="list_negeri">
                                    </div>

                                    <!-- Umur -->
                                    <div>
                                        <label class="sppim-label">Umur</label>
                                        <input type="text" id="bride_age" name="bride_age" value="<?= htmlspecialchars($val_bride_age) ?>" placeholder="Contoh: 23 Tahun" class="sppim-input">
                                    </div>

                                    <!-- Bangsa -->
                                    <div>
                                        <label class="sppim-label">Bangsa<span class="sppim-req">*</span></label>
                                        <select id="bride_race" name="bride_race" class="sppim-select">
                                            <option value="" disabled>-- Sila Pilih --</option>
                                            <option value="MELAYU" <?= $val_bride_race === 'MELAYU' ? 'selected' : '' ?>>MELAYU</option>
                                            <option value="CINA" <?= $val_bride_race === 'CINA' ? 'selected' : '' ?>>CINA</option>
                                            <option value="INDIA" <?= $val_bride_race === 'INDIA' ? 'selected' : '' ?>>INDIA</option>
                                        </select>
                                    </div>

                                    <!-- E-mel -->
                                    <div>
                                        <label class="sppim-label">E-mel<span class="sppim-req">*</span></label>
                                        <input type="email" id="bride_email" name="bride_email" value="<?= htmlspecialchars($val_bride_email) ?>" placeholder="email@contoh.com" class="sppim-input">
                                    </div>

                                    <!-- No. Tel -->
                                    <div>
                                        <label class="sppim-label">No. Tel<span class="sppim-req">*</span></label>
                                        <input type="tel" id="bride_phone" name="bride_phone" value="<?= htmlspecialchars($val_bride_phone) ?>" placeholder="Contoh: 0176153473" class="sppim-input">
                                    </div>

                                    <!-- Status Warganegara -->
                                    <div>
                                        <label class="sppim-label">Status Warganegara<span class="sppim-req">*</span></label>
                                        <div class="flex items-center gap-4 pt-1">
                                            <label class="flex items-center gap-2 cursor-pointer text-xs font-bold text-slate-800">
                                                <input type="radio" name="bride_warganegara" id="bride_warga_1" value="WARGANEGARA" <?= $val_bride_warganegara === 'WARGANEGARA' ? 'checked' : '' ?> class="w-4 h-4 text-blue-600">
                                                <span>WARGANEGARA</span>
                                            </label>
                                            <label class="flex items-center gap-2 cursor-pointer text-xs font-semibold text-slate-600">
                                                <input type="radio" name="bride_warganegara" id="bride_warga_2" value="BUKAN WARGANEGARA" <?= $val_bride_warganegara !== 'WARGANEGARA' ? 'checked' : '' ?> class="w-4 h-4 text-blue-600">
                                                <span>BUKAN WARGANEGARA</span>
                                            </label>
                                        </div>
                                    </div>

                                    <!-- Status OKU -->
                                    <div>
                                        <label class="sppim-label">Status OKU</label>
                                        <div class="flex items-center gap-4 pt-1">
                                            <label class="flex items-center gap-2 cursor-pointer text-xs font-semibold text-slate-600">
                                                <input type="radio" name="bride_oku" id="bride_oku_1" value="YA" <?= $val_bride_oku === 'YA' ? 'checked' : '' ?> class="w-4 h-4 text-blue-600">
                                                <span>YA</span>
                                            </label>
                                            <label class="flex items-center gap-2 cursor-pointer text-xs font-bold text-slate-800">
                                                <input type="radio" name="bride_oku" id="bride_oku_2" value="TIDAK" <?= $val_bride_oku !== 'YA' ? 'checked' : '' ?> class="w-4 h-4 text-blue-600">
                                                <span>TIDAK</span>
                                            </label>
                                        </div>
                                    </div>

                                    <!-- Status Perkahwinan -->
                                    <div>
                                        <label class="sppim-label">Status<span class="sppim-req">*</span></label>
                                        <select id="bride_marital" name="bride_marital" class="sppim-select">
                                            <option value="" disabled>-- Sila Pilih --</option>
                                            <option value="DARA" <?= $val_bride_marital === 'DARA' ? 'selected' : '' ?>>DARA</option>
                                            <option value="JANDA BERMATI SUAMI" <?= $val_bride_marital === 'JANDA BERMATI SUAMI' ? 'selected' : '' ?>>JANDA BERMATI SUAMI</option>
                                            <option value="JANDA BERCERAI" <?= $val_bride_marital === 'JANDA BERCERAI' ? 'selected' : '' ?>>JANDA BERCERAI</option>
                                        </select>
                                    </div>

                                    <!-- Pendidikan Tertinggi -->
                                    <div>
                                        <label class="sppim-label">Pendidikan Tertinggi<span class="sppim-req">*</span></label>
                                        <select id="bride_education" name="bride_education" class="sppim-select">
                                            <option value="" disabled>-- Sila Pilih --</option>
                                            <option value="DIPLOMA" <?= $val_bride_edu === 'DIPLOMA' ? 'selected' : '' ?>>DIPLOMA</option>
                                            <option value="IJAZAH SARJANA MUDA" <?= $val_bride_edu === 'IJAZAH SARJANA MUDA' ? 'selected' : '' ?>>IJAZAH SARJANA MUDA</option>
                                            <option value="SPM / STPM" <?= $val_bride_edu === 'SPM / STPM' ? 'selected' : '' ?>>SPM / STPM</option>
                                        </select>
                                    </div>

                                    <!-- Saudara Baru (Mualaf) -->
                                    <div>
                                        <label class="sppim-label">Saudara Baru (Mualaf)</label>
                                        <div class="flex items-center gap-4 pt-1">
                                            <label class="flex items-center gap-2 cursor-pointer text-xs font-semibold text-slate-600">
                                                <input type="radio" name="bride_mualaf" id="bride_mualaf_1" value="YA" <?= $val_bride_mualaf === 'YA' ? 'checked' : '' ?> class="w-4 h-4 text-blue-600">
                                                <span>YA</span>
                                            </label>
                                            <label class="flex items-center gap-2 cursor-pointer text-xs font-bold text-slate-800">
                                                <input type="radio" name="bride_mualaf" id="bride_mualaf_2" value="TIDAK" <?= $val_bride_mualaf !== 'YA' ? 'checked' : '' ?> class="w-4 h-4 text-blue-600">
                                                <span>TIDAK</span>
                                            </label>
                                        </div>
                                    </div>

                                    <!-- Pendidikan Agama -->
                                    <div>
                                        <label class="sppim-label">Pendidikan Agama</label>
                                        <select id="bride_religious_edu" name="bride_religious_edu" class="sppim-select">
                                            <option value="" disabled>-- Sila Pilih --</option>
                                            <option value="SEKOLAH MENENGAH AGAMA (SMA)" <?= strpos($val_bride_religious_edu, 'SMA') !== false ? 'selected' : '' ?>>SEKOLAH MENENGAH AGAMA (SMA)</option>
                                            <option value="DIPLOMA PENGAJIAN ISLAM" <?= (strpos($val_bride_religious_edu, 'DIPLOMA') !== false || $val_bride_religious_edu === 'DIPLOMA') ? 'selected' : '' ?>>DIPLOMA PENGAJIAN ISLAM</option>
                                            <option value="SEKOLAH RENDAH AGAMA (SRA)" <?= strpos($val_bride_religious_edu, 'SRA') !== false ? 'selected' : '' ?>>SEKOLAH RENDAH AGAMA (SRA)</option>
                                        </select>
                                    </div>

                                </div>

                            </div>
                        </div>

                        <!-- CARD 3: ALAMAT TETAP PASANGAN (Screenshot 8) -->
                        <div class="sppim-card">
                            <div class="sppim-header">
                                <span>ALAMAT TETAP</span>
                                <i class="fa-solid fa-chevron-up text-white/80 text-xs"></i>
                            </div>
                            <div class="sppim-body space-y-3.5">
                                
                                <div>
                                    <label class="sppim-label">
                                        Alamat Tetap (Seperti dalam dokumen pengenalan)<span class="sppim-req">*</span>
                                    </label>
                                    <div class="space-y-2">
                                        <input type="text" id="bride_addr_1" name="bride_addr_1" value="<?= htmlspecialchars($val_bride_addr_1) ?>" placeholder="Alamat Baris 1" class="sppim-input uppercase">
                                        <input type="text" id="bride_addr_2" name="bride_addr_2" value="<?= htmlspecialchars($val_bride_addr_2) ?>" placeholder="Alamat Baris 2" class="sppim-input uppercase">
                                        <input type="text" id="bride_addr_3" name="bride_addr_3" value="<?= htmlspecialchars($val_bride_addr_3) ?>" placeholder="Alamat Baris 3" class="sppim-input uppercase">
                                    </div>
                                </div>

                                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                                    <div>
                                        <label class="sppim-label">Negara<span class="sppim-req">*</span></label>
                                        <select id="bride_country" name="bride_country" class="sppim-select">
                                            <option value="MALAYSIA" selected>MALAYSIA</option>
                                        </select>
                                    </div>

                                    <div>
                                        <label class="sppim-label">Negeri<span class="sppim-req">*</span></label>
                                        <select id="bride_state" name="bride_state" class="sppim-select">
                                            <?= renderStateOptions($val_bride_state) ?>
                                        </select>
                                    </div>

                                    <div>
                                        <label class="sppim-label">Bandar</label>
                                        <input type="text" id="bride_city" name="bride_city" value="<?= htmlspecialchars($val_bride_city) ?>" placeholder="Bandar" class="sppim-input uppercase">
                                    </div>

                                    <div>
                                        <label class="sppim-label">Daerah<span class="sppim-req">*</span></label>
                                        <input type="text" id="bride_district" name="bride_district" value="<?= htmlspecialchars($val_bride_district) ?>" placeholder="Contoh: KUALA LUMPUR atau ALOR GAJAH" class="sppim-input uppercase font-medium" list="list_daerah">
                                    </div>

                                    <div>
                                        <label class="sppim-label">Poskod<span class="sppim-req">*</span></label>
                                        <input type="text" id="bride_postcode" name="bride_postcode" value="<?= htmlspecialchars($val_bride_postcode) ?>" placeholder="Poskod" class="sppim-input font-bold">
                                    </div>
                                </div>

                            </div>
                        </div>

                        <!-- CARD 4: ALAMAT BERMASTAUTIN/ SEMASA PASANGAN (Screenshot 9) -->
                        <div class="sppim-card">
                            <div class="sppim-header">
                                <span>ALAMAT BERMASTAUTIN/ SEMASA</span>
                                <i class="fa-solid fa-chevron-up text-white/80 text-xs"></i>
                            </div>
                            <div class="sppim-body space-y-3.5">
                                
                                <div class="flex items-center justify-between pb-1">
                                    <label class="sppim-label mb-0">
                                        Alamat Bermastautin/ Semasa<span class="sppim-req">*</span>
                                    </label>
                                    <label class="flex items-center gap-2 cursor-pointer text-xs font-semibold text-blue-700">
                                        <input type="checkbox" id="bride_same_addr" onchange="salinAlamatTetapBride()" class="w-4 h-4 text-blue-600 rounded">
                                        <span>Sama Seperti Alamat Tetap</span>
                                    </label>
                                </div>

                                <div class="space-y-2">
                                    <input type="text" id="bride_stay_addr_1" name="bride_stay_addr_1" value="<?= htmlspecialchars($val_bride_addr_1) ?>" placeholder="Alamat Baris 1" class="sppim-input uppercase">
                                    <input type="text" id="bride_stay_addr_2" name="bride_stay_addr_2" value="<?= htmlspecialchars($val_bride_addr_2) ?>" placeholder="Alamat Baris 2" class="sppim-input uppercase">
                                    <input type="text" id="bride_stay_addr_3" name="bride_stay_addr_3" value="<?= htmlspecialchars($val_bride_addr_3) ?>" placeholder="Alamat Baris 3" class="sppim-input uppercase">
                                </div>

                                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                                    <div>
                                        <label class="sppim-label">Negara<span class="sppim-req">*</span></label>
                                        <select id="bride_stay_country" name="bride_stay_country" class="sppim-select">
                                            <option value="MALAYSIA" selected>MALAYSIA</option>
                                        </select>
                                    </div>

                                    <div>
                                        <label class="sppim-label">Negeri<span class="sppim-req">*</span></label>
                                        <select id="bride_stay_state" name="bride_stay_state" class="sppim-select">
                                            <?= renderStateOptions($val_bride_state) ?>
                                        </select>
                                    </div>

                                    <div>
                                        <label class="sppim-label">Bandar</label>
                                        <input type="text" id="bride_stay_city" name="bride_stay_city" value="<?= htmlspecialchars($val_bride_city) ?>" placeholder="Bandar" class="sppim-input uppercase">
                                    </div>

                                    <div>
                                        <label class="sppim-label">Daerah<span class="sppim-req">*</span></label>
                                        <input type="text" id="bride_stay_district" name="bride_stay_district" value="<?= htmlspecialchars($val_bride_district) ?>" placeholder="Contoh: KUALA LUMPUR atau ALOR GAJAH" class="sppim-input uppercase font-medium" list="list_daerah">
                                    </div>

                                    <div>
                                        <label class="sppim-label">Poskod<span class="sppim-req">*</span></label>
                                        <input type="text" id="bride_stay_postcode" name="bride_stay_postcode" value="<?= htmlspecialchars($val_bride_postcode) ?>" placeholder="Poskod" class="sppim-input font-bold">
                                    </div>

                                    <div>
                                        <label class="sppim-label">Kariah<span class="sppim-req">*</span></label>
                                        <input type="text" id="bride_kariah" name="bride_kariah" value="<?= htmlspecialchars($val_bride_kariah) ?>" placeholder="Contoh: MASJID PADANG SEBANG / MASJID WILAYAH" class="sppim-input uppercase font-medium" list="list_kariah">
                                    </div>

                                    <div>
                                        <label class="sppim-label">Parlimen (Tempat Mastautin)<span class="sppim-req">*</span></label>
                                        <input type="text" id="bride_parlimen" name="bride_parlimen" value="<?= htmlspecialchars($val_bride_parlimen) ?>" placeholder="Contoh: ALOR GAJAH" class="sppim-input uppercase">
                                    </div>

                                    <div>
                                        <label class="sppim-label">DUN (Tempat Mastautin)<span class="sppim-req">*</span></label>
                                        <input type="text" id="bride_dun" name="bride_dun" value="<?= htmlspecialchars($val_bride_dun) ?>" placeholder="Contoh: GADEK" class="sppim-input uppercase">
                                    </div>
                                </div>

                            </div>
                        </div>

                        <!-- CARD 5: MAKLUMAT PEKERJAAN PASANGAN (Screenshot 10) -->
                        <div class="sppim-card">
                            <div class="sppim-header">
                                <span>MAKLUMAT PEKERJAAN</span>
                                <i class="fa-solid fa-chevron-up text-white/80 text-xs"></i>
                            </div>
                            <div class="sppim-body space-y-3.5">
                                
                                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                                    <div>
                                        <label class="sppim-label">Jenis Pekerjaan<span class="sppim-req">*</span></label>
                                        <select id="bride_job_type" name="bride_job_type" class="sppim-select">
                                            <option value="" disabled>-- Sila Pilih --</option>
                                            <option value="SWASTA" <?= $val_bride_job_type === 'SWASTA' ? 'selected' : '' ?>>SWASTA</option>
                                            <option value="KERAJAAN" <?= $val_bride_job_type === 'KERAJAAN' ? 'selected' : '' ?>>KERAJAAN</option>
                                            <option value="BEKERJA SENDIRI" <?= $val_bride_job_type === 'BEKERJA SENDIRI' ? 'selected' : '' ?>>BEKERJA SENDIRI</option>
                                        </select>
                                    </div>

                                    <div>
                                        <label class="sppim-label">Pekerjaan<span class="sppim-req">*</span></label>
                                        <input type="text" id="bride_job_title" name="bride_job_title" value="<?= htmlspecialchars($val_bride_job_title) ?>" placeholder="Contoh: JURURAWAT" class="sppim-input uppercase font-bold" oninput="updateSummary()">
                                    </div>
                                </div>

                                <div>
                                    <label class="sppim-label">Pendapatan<span class="sppim-req">*</span></label>
                                    <div class="relative flex items-center max-w-sm">
                                        <span class="absolute left-3 text-xs font-bold text-slate-500">RM</span>
                                        <input type="text" id="bride_income" name="bride_income" value="<?= htmlspecialchars($val_bride_income) ?>" placeholder="0.00" class="sppim-input pl-10 font-bold">
                                    </div>
                                </div>

                                <div>
                                    <label class="sppim-label">Alamat Tempat Kerja<span class="sppim-req">*</span></label>
                                    <div class="space-y-2">
                                        <input type="text" id="bride_work_addr_1" name="bride_work_addr_1" value="<?= htmlspecialchars($val_bride_work_addr_1) ?>" placeholder="Nama Majikan / Hospital / Klinik" class="sppim-input uppercase">
                                        <input type="text" id="bride_work_addr_2" name="bride_work_addr_2" value="<?= htmlspecialchars($val_bride_work_addr_2) ?>" placeholder="Alamat Tempat Kerja" class="sppim-input uppercase">
                                        <input type="text" id="bride_work_addr_3" name="bride_work_addr_3" value="<?= htmlspecialchars($val_bride_work_addr_3) ?>" placeholder="Alamat Baris 3" class="sppim-input uppercase">
                                    </div>
                                </div>

                                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                                    <div>
                                        <label class="sppim-label">Negara<span class="sppim-req">*</span></label>
                                        <select id="bride_work_country" name="bride_work_country" class="sppim-select">
                                            <option value="MALAYSIA" selected>MALAYSIA</option>
                                        </select>
                                    </div>

                                    <div>
                                        <label class="sppim-label">Negeri<span class="sppim-req">*</span></label>
                                        <select id="bride_work_state" name="bride_work_state" class="sppim-select">
                                            <?= renderStateOptions($val_bride_work_state) ?>
                                        </select>
                                    </div>

                                    <div>
                                        <label class="sppim-label">Bandar</label>
                                        <input type="text" id="bride_work_city" name="bride_work_city" value="<?= htmlspecialchars($val_bride_work_city) ?>" placeholder="Bandar" class="sppim-input uppercase">
                                    </div>

                                    <div>
                                        <label class="sppim-label">Poskod<span class="sppim-req">*</span></label>
                                        <input type="text" id="bride_work_postcode" name="bride_work_postcode" value="<?= htmlspecialchars($val_bride_work_postcode) ?>" placeholder="Poskod" class="sppim-input font-bold">
                                    </div>

                                    <div class="sm:col-span-2">
                                        <label class="sppim-label">No. Tel. Tempat Kerja<span class="sppim-req">*</span></label>
                                        <input type="tel" id="bride_work_phone" name="bride_work_phone" value="<?= htmlspecialchars($val_bride_work_phone) ?>" placeholder="Contoh: 04-371 0000" class="sppim-input max-w-sm">
                                    </div>
                                </div>

                            </div>
                        </div>

                    </div>


                    <!-- ================================================== -->
                    <!-- STEP 3 CONTENT: WALI & SAKSI                       -->
                    <!-- ================================================== -->
                    <div id="stepContent-3" class="step-page space-y-6 hidden">
                        
                        <!-- CARD 1: MAKLUMAT WALI (Screenshot 14) -->
                        <div class="sppim-card">
                            <div class="sppim-header">
                                <span>MAKLUMAT WALI</span>
                                <i class="fa-solid fa-chevron-up text-white/80 text-xs"></i>
                            </div>
                            <div class="sppim-body space-y-4">
                                
                                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                                    
                                    <!-- Hubungan Dengan Wali -->
                                    <div>
                                        <label class="sppim-label">Hubungan Dengan Wali<span class="sppim-req">*</span></label>
                                        <select id="wali_relation" name="wali_relation" class="sppim-select" onchange="updateSummary()">
                                            <option value="" disabled>-- Sila Pilih --</option>
                                            <option value="BAPA KANDUNG" <?= $val_wali_relation === 'BAPA KANDUNG' ? 'selected' : '' ?>>BAPA KANDUNG</option>
                                            <option value="DATUK SEBELAH BAPA" <?= $val_wali_relation === 'DATUK SEBELAH BAPA' ? 'selected' : '' ?>>DATUK SEBELAH BAPA</option>
                                            <option value="SAUDARA LELAKI SEIBU SEBAPA" <?= $val_wali_relation === 'SAUDARA LELAKI SEIBU SEBAPA' ? 'selected' : '' ?>>SAUDARA LELAKI SEIBU SEBAPA</option>
                                            <option value="BAPA SAUDARA SEBELAH BAPA" <?= $val_wali_relation === 'BAPA SAUDARA SEBELAH BAPA' ? 'selected' : '' ?>>BAPA SAUDARA SEBELAH BAPA</option>
                                            <option value="WALI HAKIM / RAJA" <?= $val_wali_relation === 'WALI HAKIM / RAJA' ? 'selected' : '' ?>>WALI HAKIM / RAJA</option>
                                        </select>
                                    </div>

                                    <!-- Tarikh Nikah Ibu Bapa -->
                                    <div>
                                        <label class="sppim-label">Tarikh Nikah Ibu Bapa</label>
                                        <div class="relative flex items-center">
                                            <input type="text" id="wali_parents_marriage_date" name="wali_parents_marriage_date" value="14/08/1990" placeholder="DD/MM/YYYY" class="sppim-input pr-10 font-medium">
                                            <span class="absolute right-3 text-blue-500 bg-blue-100 p-1 rounded"><i class="fa-regular fa-calendar text-xs"></i></span>
                                        </div>
                                    </div>

                                    <!-- Jenis Kad Pengenalan Wali -->
                                    <div>
                                        <label class="sppim-label">Jenis Kad Pengenalan Wali<span class="sppim-req">*</span></label>
                                        <select id="wali_ic_type" name="wali_ic_type" class="sppim-select">
                                            <option value="No. Kad Pengenalan (Baru)" selected>No. Kad Pengenalan (Baru)</option>
                                            <option value="No. Kad Pengenalan (Lama)">No. Kad Pengenalan (Lama)</option>
                                            <option value="No. Pasport">No. Pasport</option>
                                        </select>
                                    </div>

                                    <!-- No. Kad Pengenalan Wali -->
                                    <div>
                                        <div class="flex items-center justify-between mb-1">
                                            <label class="sppim-label mb-0">No. Kad Pengenalan Wali<span class="sppim-req">*</span></label>
                                            <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[10px] font-extrabold bg-amber-50 text-amber-800 border border-amber-300">
                                                <i class="fa-solid fa-clock-rotate-left text-amber-600"></i> Perlu Pengesahan Pegawai
                                            </span>
                                        </div>
                                        <input type="text" id="wali_ic" name="wali_ic" value="<?= htmlspecialchars($val_wali_ic) ?>" placeholder="Contoh: 680711045283" maxlength="14" class="sppim-input font-bold tracking-wider" oninput="updateSummary()">
                                    </div>

                                    <!-- Nama Penuh Wali -->
                                    <div>
                                        <label class="sppim-label">Nama Penuh Wali<span class="sppim-req">*</span></label>
                                        <input type="text" id="wali_name" name="wali_name" value="<?= htmlspecialchars($val_wali_name) ?>" placeholder="Contoh: HAMZAH BIN JABAR" class="sppim-input uppercase font-bold" oninput="updateSummary()">
                                    </div>

                                    <!-- Tarikh Lahir Wali -->
                                    <div>
                                        <label class="sppim-label">Tarikh Lahir Wali</label>
                                        <div class="relative flex items-center">
                                            <input type="text" id="wali_dob" name="wali_dob" value="11/07/1968" placeholder="DD/MM/YYYY" class="sppim-input pr-10 font-medium">
                                            <span class="absolute right-3 text-blue-500 bg-blue-100 p-1 rounded"><i class="fa-regular fa-calendar text-xs"></i></span>
                                        </div>
                                    </div>

                                    <!-- Warganegara Wali -->
                                    <div>
                                        <label class="sppim-label">Warganegara Wali</label>
                                        <select id="wali_citizenship" name="wali_citizenship" class="sppim-select">
                                            <option value="MALAYSIA" selected>MALAYSIA</option>
                                        </select>
                                    </div>

                                    <!-- Bangsa -->
                                    <div>
                                        <label class="sppim-label">Bangsa</label>
                                        <select id="wali_race" name="wali_race" class="sppim-select">
                                            <option value="MELAYU" selected>MELAYU</option>
                                            <option value="CINA">CINA</option>
                                            <option value="INDIA">INDIA</option>
                                        </select>
                                    </div>

                                </div>

                                <!-- Checkbox: Sama Seperti Tempat Tinggal Perempuan -->
                                <div class="pt-2 border-t border-slate-200">
                                    <label class="flex items-center gap-2 cursor-pointer text-xs font-semibold text-blue-700 mb-3">
                                        <input type="checkbox" id="wali_same_addr" onchange="salinAlamatTetapWali()" class="w-4 h-4 text-blue-600 rounded">
                                        <span>Sama Seperti Tempat Tinggal Perempuan</span>
                                    </label>

                                    <label class="sppim-label">Alamat Tempat Tinggal Wali</label>
                                    <div class="space-y-2">
                                        <input type="text" id="wali_addr_1" name="wali_addr_1" value="<?= htmlspecialchars($val_wali_addr_1) ?>" placeholder="Alamat Baris 1" class="sppim-input uppercase">
                                        <input type="text" id="wali_addr_2" name="wali_addr_2" value="<?= htmlspecialchars($val_wali_addr_2) ?>" placeholder="Alamat Baris 2" class="sppim-input uppercase">
                                        <input type="text" id="wali_addr_3" name="wali_addr_3" value="<?= htmlspecialchars($val_wali_addr_3) ?>" placeholder="Alamat Baris 3" class="sppim-input uppercase">
                                    </div>
                                </div>

                                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                                    <div>
                                        <label class="sppim-label">Negara</label>
                                        <select id="wali_country" name="wali_country" class="sppim-select">
                                            <option value="MALAYSIA" selected>MALAYSIA</option>
                                        </select>
                                    </div>

                                    <div>
                                        <label class="sppim-label">Negeri</label>
                                        <select id="wali_state" name="wali_state" class="sppim-select">
                                            <?= renderStateOptions($val_wali_state) ?>
                                        </select>
                                    </div>

                                    <div>
                                        <label class="sppim-label">Bandar</label>
                                        <input type="text" id="wali_city" name="wali_city" value="<?= htmlspecialchars($val_wali_city) ?>" placeholder="Bandar" class="sppim-input uppercase">
                                    </div>

                                    <div>
                                        <label class="sppim-label">Poskod</label>
                                        <input type="text" id="wali_postcode" name="wali_postcode" value="<?= htmlspecialchars($val_wali_postcode) ?>" placeholder="Poskod" class="sppim-input font-bold">
                                    </div>

                                    <div class="sm:col-span-2">
                                        <label class="sppim-label">No. Tel. Wali<span class="sppim-req">*</span></label>
                                        <input type="tel" id="wali_phone" name="wali_phone" value="<?= htmlspecialchars($val_wali_phone) ?>" placeholder="Contoh: 017-2991784" class="sppim-input max-w-sm">
                                    </div>
                                </div>

                            </div>
                        </div>

                        <!-- CARD 2: KAEDAH AKAD NIKAH OLEH WALI & SAKSI -->
                        <div class="sppim-card">
                            <div class="sppim-header">
                                <span>KAEDAH AKAD NIKAH OLEH WALI & SAKSI</span>
                                <i class="fa-solid fa-chevron-up text-white/80 text-xs"></i>
                            </div>
                            <div class="sppim-body space-y-4">
                                <div>
                                    <label class="sppim-label">Penentuan Kaedah Ijab Kabul Oleh Wali</label>
                                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 pt-1">
                                        <label class="border border-slate-200 bg-white rounded-2xl p-4 cursor-pointer hover:bg-slate-50 space-y-2 block">
                                            <div class="flex items-center gap-2">
                                                <input type="radio" name="akad_method" id="akad_method_1" value="sendiri" checked class="w-4 h-4 text-blue-600">
                                                <strong class="text-xs font-bold text-slate-900">Wali Sendiri Mengakadkan</strong>
                                            </div>
                                            <p class="text-[11px] text-slate-600 leading-relaxed">
                                                Bapa kandung (Wali Mujbir) hadir secara langsung mengakadkan pengantin di hadapan Jurunikah Kariah semasa majlis.
                                            </p>
                                        </label>

                                        <label class="border border-slate-200 bg-white rounded-2xl p-4 cursor-pointer hover:bg-slate-50 space-y-2 block">
                                            <div class="flex items-center gap-2">
                                                <input type="radio" name="akad_method" id="akad_method_2" value="wakalah" class="w-4 h-4 text-blue-600">
                                                <strong class="text-xs font-bold text-slate-700">Wali Mewakilkan (Wakalah)</strong>
                                            </div>
                                            <p class="text-[11px] text-slate-500 leading-relaxed">
                                                Wali mewakilkan lafaz ijab kepada Jurunikah Bertauliah JAIM melalui Borang Wakalah Wali.
                                            </p>
                                        </label>
                                    </div>
                                </div>
                            </div>
                        </div>

                    </div>


                    <!-- ================================================== -->
                    <!-- STEP 4 CONTENT: KEBENARAN, MAHAR & SARINGAN HIV    -->
                    <!-- ================================================== -->
                    <div id="stepContent-4" class="step-page space-y-6 hidden">
                        
                        <!-- CARD 1: MAKLUMAT KEBENARAN (Screenshot 11) -->
                        <div class="sppim-card">
                            <div class="sppim-header">
                                <span>MAKLUMAT KEBENARAN</span>
                                <i class="fa-solid fa-chevron-up text-white/80 text-xs"></i>
                            </div>
                            <div class="sppim-body space-y-4">
                                
                                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                                    
                                    <!-- Tarikh Cadangan Berkahwin -->
                                    <div>
                                        <label class="sppim-label">Tarikh Cadangan Berkahwin<span class="sppim-req">*</span></label>
                                        <div class="relative flex items-center">
                                            <input type="text" id="marriage_date" name="marriage_date" value="<?= htmlspecialchars($val_marriage_date) ?>" placeholder="DD/MM/YYYY" class="sppim-input pr-10 font-bold" oninput="updateSummary()">
                                            <span class="absolute right-3 text-blue-500 bg-blue-100 p-1 rounded"><i class="fa-regular fa-calendar text-xs"></i></span>
                                        </div>
                                    </div>

                                    <div></div>

                                    <!-- Negara Cadangan Berkahwin -->
                                    <div>
                                        <label class="sppim-label">Negara Cadangan Berkahwin<span class="sppim-req">*</span></label>
                                        <select id="marriage_country" name="marriage_country" class="sppim-select">
                                            <option value="MALAYSIA" selected>MALAYSIA</option>
                                        </select>
                                    </div>

                                    <!-- Negeri Cadangan Berkahwin -->
                                    <div>
                                        <label class="sppim-label">Negeri Cadangan Berkahwin<span class="sppim-req">*</span></label>
                                        <select id="marriage_state" name="marriage_state" class="sppim-select">
                                            <?= renderStateOptions($val_marriage_state) ?>
                                        </select>
                                    </div>

                                    <!-- Jenis Tempat Nikah -->
                                    <div>
                                        <label class="sppim-label">Jenis Tempat Nikah<span class="sppim-req">*</span></label>
                                        <select id="marriage_venue_type" name="marriage_venue_type" class="sppim-select">
                                            <option value="" disabled>-- Sila Pilih --</option>
                                            <option value="KEDIAMAN" <?= strtoupper($val_marriage_venue_type) === 'KEDIAMAN' ? 'selected' : '' ?>>KEDIAMAN</option>
                                            <option value="MASJID / SURAU" <?= (strpos(strtoupper($val_marriage_venue_type), 'MASJID') !== false || strtoupper($val_marriage_venue_type) === 'MASJID / SURAU') ? 'selected' : '' ?>>MASJID / SURAU</option>
                                            <option value="DEWAN / PREMIS" <?= strtoupper($val_marriage_venue_type) === 'DEWAN / PREMIS' ? 'selected' : '' ?>>DEWAN / PREMIS</option>
                                        </select>
                                    </div>

                                    <!-- Radio: Sama Dengan Perempuan / Lelaki -->
                                    <div class="flex items-center gap-4 pt-5">
                                        <label class="flex items-center gap-2 cursor-pointer text-xs font-bold text-slate-800">
                                            <input type="radio" name="tempat_nikah_sama" id="tempat_sama_p" value="perempuan" checked class="w-4 h-4 text-blue-600">
                                            <span>Sama Dengan Perempuan</span>
                                        </label>
                                        <label class="flex items-center gap-2 cursor-pointer text-xs font-semibold text-slate-600">
                                            <input type="radio" name="tempat_nikah_sama" id="tempat_sama_l" value="lelaki" class="w-4 h-4 text-blue-600">
                                            <span>Sama Dengan Lelaki</span>
                                        </label>
                                    </div>

                                </div>

                                <!-- Alamat Tempat Nikah -->
                                <div>
                                    <label class="sppim-label">Alamat Tempat Nikah<span class="sppim-req">*</span></label>
                                    <div class="space-y-2">
                                        <input type="text" id="marriage_venue_addr_1" name="marriage_venue_addr_1" value="<?= htmlspecialchars($val_marriage_venue_addr_1) ?>" placeholder="Alamat Tempat Nikah Baris 1" class="sppim-input uppercase">
                                        <input type="text" id="marriage_venue_addr_2" name="marriage_venue_addr_2" value="<?= htmlspecialchars($val_marriage_venue_addr_2) ?>" placeholder="Alamat Tempat Nikah Baris 2" class="sppim-input uppercase">
                                        <input type="text" id="marriage_venue_addr_3" name="marriage_venue_addr_3" value="<?= htmlspecialchars($val_marriage_venue_addr_3) ?>" placeholder="Alamat Baris 3" class="sppim-input uppercase">
                                    </div>
                                </div>

                                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                                    <div>
                                        <label class="sppim-label">Daerah<span class="sppim-req">*</span></label>
                                        <input type="text" id="marriage_district" name="marriage_district" value="<?= htmlspecialchars($val_marriage_district) ?>" placeholder="Contoh: KUALA LUMPUR atau ALOR GAJAH" class="sppim-input uppercase font-medium" list="list_daerah">
                                    </div>

                                    <div>
                                        <label class="sppim-label">Bandar<span class="sppim-req">*</span></label>
                                        <input type="text" id="marriage_city" name="marriage_city" value="<?= htmlspecialchars($val_marriage_city) ?>" placeholder="Bandar" class="sppim-input uppercase">
                                    </div>

                                    <div>
                                        <label class="sppim-label">Kariah/Mukim<span class="sppim-req">*</span></label>
                                        <input type="text" id="marriage_kariah" name="marriage_kariah" value="<?= htmlspecialchars($val_marriage_kariah) ?>" placeholder="Contoh: MASJID PADANG SEBANG / KARIAH KEDIAMAN" class="sppim-input uppercase font-medium" list="list_kariah">
                                    </div>

                                    <div>
                                        <label class="sppim-label">Poskod<span class="sppim-req">*</span></label>
                                        <input type="text" id="marriage_postcode" name="marriage_postcode" value="<?= htmlspecialchars($val_marriage_postcode) ?>" placeholder="Poskod" class="sppim-input font-bold">
                                    </div>
                                </div>

                            </div>
                        </div>

                        <!-- CARD 2: MAKLUMAT MAS KAHWIN / HANTARAN (Screenshot 12) -->
                        <div class="sppim-card">
                            <div class="sppim-header">
                                <span>MAKLUMAT MAS KAHWIN / HANTARAN</span>
                                <i class="fa-solid fa-chevron-up text-white/80 text-xs"></i>
                            </div>
                            <div class="sppim-body space-y-4">
                                
                                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                                    <!-- Jenis Mas Kahwin -->
                                    <div>
                                        <label class="sppim-label">Jenis Mas Kahwin</label>
                                        <select id="mahar_type" name="mahar_type" class="sppim-select">
                                            <option value="" disabled>-- Sila Pilih --</option>
                                            <option value="BARANGAN" <?= $val_mahar_type === 'BARANGAN' ? 'selected' : '' ?>>BARANGAN</option>
                                            <option value="WANG TUNAI" <?= $val_mahar_type === 'WANG TUNAI' ? 'selected' : '' ?>>WANG TUNAI</option>
                                            <option value="HUTANG" <?= $val_mahar_type === 'HUTANG' ? 'selected' : '' ?>>HUTANG</option>
                                        </select>
                                    </div>

                                    <!-- Tunai / Hutang Checkbox/Radio -->
                                    <div class="flex items-center gap-5 pt-5">
                                        <label class="flex items-center gap-2 cursor-pointer text-xs font-bold text-slate-800">
                                            <input type="radio" name="bayaran_mas_kahwin" id="bayaran_tunai" value="TUNAI" checked class="w-4 h-4 text-blue-600">
                                            <span>TUNAI</span>
                                        </label>
                                        <label class="flex items-center gap-2 cursor-pointer text-xs font-semibold text-slate-600">
                                            <input type="radio" name="bayaran_mas_kahwin" id="bayaran_hutang" value="HUTANG" class="w-4 h-4 text-blue-600">
                                            <span>HUTANG</span>
                                        </label>
                                    </div>

                                    <!-- Mas Kahwin -->
                                    <div>
                                        <label class="sppim-label">Mas Kahwin</label>
                                        <input type="text" id="mahar_val" name="mahar_val" value="<?= htmlspecialchars($val_mahar_val) ?>" placeholder="Contoh: 1 DINAR" class="sppim-input font-bold uppercase" oninput="updateSummary()">
                                    </div>

                                    <!-- Julat Nilai Mas Kahwin (RM) -->
                                    <div>
                                        <label class="sppim-label">Julat Nilai Mas Kahwin (RM)</label>
                                        <select id="mahar_range" name="mahar_range" class="sppim-select">
                                            <option value="" disabled>-- Sila Pilih --</option>
                                            <option value="RM 1501.00 - RM 2000.00" selected>RM 1501.00 - RM 2000.00</option>
                                            <option value="RM 501.00 - RM 1000.00">RM 501.00 - RM 1000.00</option>
                                            <option value="RM 1001.00 - RM 1500.00">RM 1001.00 - RM 1500.00</option>
                                            <option value="RM 2001.00 - RM 3000.00">RM 2001.00 - RM 3000.00</option>
                                        </select>
                                    </div>

                                    <!-- Pemberian Lain -->
                                    <div class="sm:col-span-2">
                                        <label class="sppim-label">Pemberian Lain</label>
                                        <input type="text" id="hantaran_other" name="hantaran_other" value="RM 10,000.00" placeholder="Contoh: HANTARAN" class="sppim-input font-bold uppercase">
                                    </div>
                                </div>

                            </div>
                        </div>

                        <!-- CARD 3: MAKLUMAT UJIAN SARINGAN HIV (Screenshot 13) -->
                        <div class="sppim-card">
                            <div class="sppim-header">
                                <span>MAKLUMAT UJIAN SARINGAN HIV</span>
                                <button type="button" onclick="alert('Mencetak Borang Permohonan Ujian Saringan HIV KKM/JAIM...')" class="bg-blue-600 hover:bg-blue-700 text-white font-extrabold text-[11px] px-3 py-1 rounded-md flex items-center gap-1.5 shadow-2xs transition">
                                    <i class="fa-solid fa-print"></i>
                                    <span>CETAK BORANG HIV</span>
                                </button>
                            </div>
                            <div class="sppim-body space-y-4">
                                
                                <!-- Green Panduan Alert Box from Screenshot 13 -->
                                <div class="bg-emerald-50/90 border border-emerald-300 rounded-xl p-4 text-emerald-950 text-xs space-y-2 font-medium">
                                    <div class="flex items-center gap-2 text-emerald-700 font-bold mb-1">
                                        <span class="w-5 h-5 rounded-full bg-emerald-600 text-white flex items-center justify-center text-[10px]">!</span>
                                        <span>Panduan Saringan HIV</span>
                                    </div>
                                    <ol class="list-decimal pl-5 space-y-1 text-[11px] leading-relaxed text-emerald-900">
                                        <li>Keputusan HIV boleh dikemaskini selepas ujian saringan dijalankan</li>
                                        <li>Sila abaikan Borang Permohonan Ujian Saringan HIV yang disediakan di dalam CETAK BORANG sekiranya cetakan borang ini telah dibuat di sini.</li>
                                    </ol>
                                </div>

                                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                                    
                                    <!-- Tarikh Ujian (Lelaki) -->
                                    <div>
                                        <label class="sppim-label">Tarikh Ujian (Lelaki)</label>
                                        <div class="relative flex items-center">
                                            <input type="text" id="hiv_date_groom" name="hiv_date_groom" value="15/01/2025" placeholder="DD/MM/YYYY" class="sppim-input pr-10 font-bold">
                                            <span class="absolute right-3 text-blue-500 bg-blue-100 p-1 rounded"><i class="fa-regular fa-calendar text-xs"></i></span>
                                        </div>
                                    </div>

                                    <!-- Tarikh Ujian (Perempuan) -->
                                    <div>
                                        <label class="sppim-label">Tarikh Ujian (Perempuan)</label>
                                        <div class="relative flex items-center">
                                            <input type="text" id="hiv_date_bride" name="hiv_date_bride" value="18/01/2025" placeholder="DD/MM/YYYY" class="sppim-input pr-10 font-bold">
                                            <span class="absolute right-3 text-blue-500 bg-blue-100 p-1 rounded"><i class="fa-regular fa-calendar text-xs"></i></span>
                                        </div>
                                    </div>

                                    <!-- Keputusan Ujian (Lelaki) -->
                                    <div>
                                        <label class="sppim-label">Keputusan Ujian (Lelaki)</label>
                                        <select id="hiv_result_groom" name="hiv_result_groom" class="sppim-select font-bold">
                                            <option value="TIDAK REAKTIF" selected>TIDAK REAKTIF</option>
                                            <option value="REAKTIF">REAKTIF</option>
                                        </select>
                                    </div>

                                    <!-- Keputusan Ujian (Perempuan) -->
                                    <div>
                                        <label class="sppim-label">Keputusan Ujian (Perempuan)</label>
                                        <select id="hiv_result_bride" name="hiv_result_bride" class="sppim-select font-bold">
                                            <option value="TIDAK REAKTIF" selected>TIDAK REAKTIF</option>
                                            <option value="REAKTIF">REAKTIF</option>
                                        </select>
                                    </div>

                                </div>

                            </div>
                        </div>

                    </div>


                    <!-- ================================================== -->
                    <!-- STEP 5 CONTENT: DOKUMEN & PERAKUAN (FINAL)         -->
                    <!-- ================================================== -->
                    <div id="stepContent-5" class="step-page space-y-6 hidden">
                        
                        <!-- CARD 1: Hab Dokumen Sokongan Rasmi Mengikut Negeri -->
                        <div class="sppim-card">
                            <div class="sppim-header">
                                <div class="flex items-center gap-2">
                                    <i class="fa-regular fa-folder-open text-amber-300"></i>
                                    <span>HAB DOKUMEN SOKONGAN MENGIKUT NEGERI</span>
                                </div>
                                <span class="bg-amber-400 text-slate-900 text-[10px] font-extrabold px-2.5 py-0.5 rounded-full flex items-center gap-1 shadow-2xs">
                                    <i class="fa-solid fa-user-shield text-slate-900 text-xs"></i>
                                    Perlu Pengesahan Pegawai
                                </span>
                            </div>
                            <div class="sppim-body space-y-5">
                                
                                <!-- Automatic State Detection Banner -->
                                <div class="bg-slate-900 text-white rounded-2xl p-4 sm:p-5 border border-slate-800 space-y-4 shadow-sm overflow-hidden">
                                    
                                    <!-- Header Row with Portal Penuh Button -->
                                    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                                        <div class="flex items-start sm:items-center gap-3 min-w-0 flex-1">
                                            <div class="w-10 h-10 rounded-xl bg-blue-600 text-white flex items-center justify-center shrink-0 shadow-xs mt-0.5 sm:mt-0">
                                                <i class="fa-solid fa-map-location-dot text-base"></i>
                                            </div>
                                            <div class="min-w-0 flex-1">
                                                <div class="flex items-center gap-2 flex-wrap">
                                                    <span class="text-xs font-extrabold text-white">Negeri Pendaftaran Permohonan Pasangan:</span>
                                                    <span class="bg-emerald-500/20 text-emerald-300 border border-emerald-400/40 text-[10px] font-extrabold px-2 py-0.5 rounded-md inline-block">
                                                        <i class="fa-solid fa-lock mr-1"></i>Auto Mengikut Pendaftaran
                                                    </span>
                                                </div>
                                                <p class="text-[11px] text-slate-400 mt-0.5 leading-relaxed">
                                                    Negeri bidang kuasa ditetapkan secara automatik berdasarkan maklumat pendaftaran akaun anda.
                                                </p>
                                            </div>
                                        </div>
                                        <a href="dokumenSokongan.php" target="_blank" class="px-3.5 py-2 bg-blue-600 hover:bg-blue-700 text-white text-xs font-bold rounded-xl transition flex items-center gap-1.5 shrink-0 self-start sm:self-center whitespace-nowrap shadow-xs" title="Buka Portal Dokumen Sokongan Penuh">
                                            <i class="fa-solid fa-up-right-from-square text-xs"></i>
                                            <span>Portal Penuh</span>
                                        </a>
                                    </div>

                                    <!-- Dual Auto-Detected State Cards Grid -->
                                    <div class="grid grid-cols-1 md:grid-cols-2 gap-3 pt-1">
                                        
                                        <!-- Card 1: Pihak Lelaki (Auto) -->
                                        <div class="bg-slate-800/80 rounded-xl p-3 border border-slate-700/80 space-y-2">
                                            <div class="flex items-center justify-between gap-2 flex-wrap">
                                                <span class="text-xs font-bold text-blue-300 flex items-center gap-1.5">
                                                    <i class="fa-solid fa-person text-blue-400"></i>
                                                    <span>Negeri Pihak Lelaki:</span>
                                                </span>
                                                <span id="step5BadgeLelaki" class="bg-blue-500/20 text-blue-300 border border-blue-400/30 text-[10px] font-extrabold px-2 py-0.5 rounded truncate max-w-[170px]">
                                                    <?= htmlspecialchars($groom_state) ?>
                                                </span>
                                            </div>
                                            <input type="hidden" id="step5SelectNegeriLelaki" value="<?= htmlspecialchars($groom_state) ?>">
                                            <div class="w-full bg-slate-900/90 text-white text-xs font-bold rounded-lg border border-slate-700 px-3 py-2.5 flex items-center justify-between gap-2">
                                                <span id="step5DisplayNegeriLelaki" class="truncate"><?= htmlspecialchars($groom_state) ?></span>
                                                <span class="text-[10px] text-emerald-400 font-extrabold shrink-0"><i class="fa-solid fa-circle-check mr-1"></i>Tetapan Akaun</span>
                                            </div>
                                        </div>

                                        <!-- Card 2: Pihak Perempuan (Auto) -->
                                        <div class="bg-slate-800/80 rounded-xl p-3 border border-slate-700/80 space-y-2">
                                            <div class="flex items-center justify-between gap-2 flex-wrap">
                                                <span class="text-xs font-bold text-pink-300 flex items-center gap-1.5">
                                                    <i class="fa-solid fa-person-dress text-pink-400"></i>
                                                    <span>Negeri Pihak Perempuan:</span>
                                                </span>
                                                <span id="step5BadgePerempuan" class="bg-pink-500/20 text-pink-300 border border-pink-400/30 text-[10px] font-extrabold px-2 py-0.5 rounded truncate max-w-[170px]">
                                                    <?= htmlspecialchars($bride_state) ?>
                                                </span>
                                            </div>
                                            <input type="hidden" id="step5SelectNegeriPerempuan" value="<?= htmlspecialchars($bride_state) ?>">
                                            <div class="w-full bg-slate-900/90 text-white text-xs font-bold rounded-lg border border-slate-700 px-3 py-2.5 flex items-center justify-between gap-2">
                                                <span id="step5DisplayNegeriPerempuan" class="truncate"><?= htmlspecialchars($bride_state) ?></span>
                                                <span class="text-[10px] text-emerald-400 font-extrabold shrink-0"><i class="fa-solid fa-circle-check mr-1"></i>Tetapan Akaun</span>
                                            </div>
                                        </div>

                                    </div>

                                    <!-- Overall Progress Gauge in Step 5 -->
                                    <div class="bg-slate-800/80 rounded-xl p-3 border border-slate-700/80 space-y-2">
                                        <div class="flex items-center justify-between text-xs">
                                            <span class="text-slate-300 font-bold flex items-center gap-1.5">
                                                <i class="fa-solid fa-bars-progress text-blue-400"></i>
                                                <span>Kemajuan Muat Naik Dokumen:</span>
                                            </span>
                                            <div class="flex items-center gap-2">
                                                <span class="text-amber-400 font-extrabold" id="step5UploadedText">0 daripada 13 Dokumen Selesai</span>
                                                <span class="bg-blue-600/40 text-blue-300 text-[10px] font-extrabold px-2 py-0.5 rounded font-mono" id="step5Percentage">0%</span>
                                            </div>
                                        </div>
                                        <div class="w-full h-2.5 bg-slate-900 rounded-full overflow-hidden">
                                            <div id="step5ProgressBar" class="h-full bg-gradient-to-r from-blue-500 to-indigo-500 rounded-full transition-all duration-500 w-[0%]"></div>
                                        </div>
                                    </div>
                                </div>

                                <!-- Filter Buttons & Actions Bar -->
                                <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 pt-1">
                                    <div class="flex items-center gap-2 overflow-x-auto pb-1 sm:pb-0" id="step5FilterTabs">
                                        <!-- Dynamically generated via JS -->
                                    </div>

                                    <div class="flex items-center gap-2 shrink-0">
                                        <button type="button" onclick="kosongkanDokumenStep5()" class="px-3 py-1.5 bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-bold rounded-lg transition flex items-center gap-1">
                                            <i class="fa-solid fa-rotate-left text-xs"></i>
                                            <span>Kosongkan</span>
                                        </button>
                                    </div>
                                </div>

                                <!-- Dynamic Document Items Container -->
                                <div id="step5DocItemsList" class="space-y-3 pt-2">
                                    <!-- Injected via JavaScript -->
                                </div>

                            </div>
                        </div>

                        <!-- CARD 2: Perakuan & Akuan Sumpah Undang-Undang -->
                        <div class="sppim-card">
                            <div class="sppim-header">
                                <span>PERAKUAN & AKUAN SUMPAH UNDANG-UNDANG</span>
                                <i class="fa-solid fa-chevron-up text-white/80 text-xs"></i>
                            </div>
                            <div class="sppim-body space-y-4">
                                
                                <div class="bg-red-50 border border-red-200 rounded-xl p-4 text-xs text-red-900">
                                    <strong class="font-extrabold block text-red-950 mb-1">Peringatan Liabiliti Perundangan Syariah:</strong>
                                    Memberikan kenyataan palsu atau mengemukakan dokumen tiruan merupakan kesalahan di bawah Enakmen Undang-Undang Keluarga Islam (Negeri Melaka) 2002 dan boleh didenda atau dipenjarakan.
                                </div>

                                <label class="flex items-start gap-3 p-3.5 rounded-xl border border-slate-200 bg-slate-50/50 cursor-pointer hover:bg-slate-50 transition">
                                    <input type="checkbox" id="step5_perakuan" required class="mt-1 w-4 h-4 rounded text-blue-600 border-slate-300">
                                    <div class="text-xs leading-relaxed text-slate-700">
                                        <strong class="font-extrabold text-slate-900 block mb-0.5">Akuan Ketepatan Maklumat Pemohon</strong>
                                        <span>
                                            Saya dengan ini mengaku bahawa segala butiran maklumat diri, maklumat pasangan dan maklumat wali yang dinyatakan di dalam borang ini adalah benar dan bersedia untuk diperiksa dan disahkan oleh Pegawai Pemeriksa <?= htmlspecialchars($groomJabatanDept) ?>.
                                        </span>
                                    </div>
                                </label>

                            </div>
                        </div>

                    </div>


                    <!-- ================================================== -->
                    <!-- STEP 6 CONTENT: PEMBAYARAN FI & RESIT RASMI        -->
                    <!-- ================================================== -->
                    <div id="stepContent-6" class="step-page space-y-6 hidden">
                        
                        <!-- Top Notice: Pemberitahuan Pembayaran Rasmi Enakmen Perkahwinan Islam -->
                        <div class="bg-white border border-slate-200/90 rounded-2xl p-5 sm:p-6 shadow-2xs space-y-2">
                            <div class="flex items-start gap-3.5">
                                <div class="w-10 h-10 rounded-xl bg-slate-100 text-slate-700 flex items-center justify-center shrink-0 mt-0.5">
                                    <i class="fa-solid fa-file-invoice-dollar text-slate-700 text-lg"></i>
                                </div>
                                <div class="space-y-1.5 flex-1">
                                    <h3 class="text-sm sm:text-base font-extrabold text-slate-900 leading-snug">
                                        Pemberitahuan: Pembayaran Rasmi Enakmen Perkahwinan Islam & Resit Perbendaharaan
                                    </h3>
                                    <div>
                                        <span class="inline-block bg-slate-100 text-slate-600 font-extrabold text-[9px] px-2 py-0.5 rounded tracking-wider uppercase">
                                            PEKELILING KEWANGAN <?= htmlspecialchars($groomJabatanAcronym) ?> 2025
                                        </span>
                                    </div>
                                    <p class="text-xs text-slate-600 leading-relaxed pt-0.5">
                                        Pembayaran fi pendaftaran permohonan kebenaran berkahwin diproses secara selamat melalui Gerbang Pembayaran Elektronik Kerajaan (PayNet / FPX). Resit rasmi elektronik <strong>(Kew. 38)</strong> akan dijana serta-merta dan disimpan di dalam arkib profil pemohon setelah transaksi diperakui berjaya.
                                    </p>
                                </div>
                            </div>
                        </div>

                        <!-- CARD 1: 1. PERINCIAN FI & CAJ PERKHIDMATAN PERMOHONAN -->
                        <div class="sppim-card overflow-hidden">
                            <div class="sppim-header flex items-center justify-between">
                                <div class="flex items-center gap-2">
                                    <i class="fa-solid fa-file-invoice text-blue-400"></i>
                                    <span>1. PERINCIAN FI & CAJ PERKHIDMATAN PERMOHONAN</span>
                                </div>
                                <span class="bg-[#1b285d] text-blue-200 text-[10px] font-mono font-bold px-2.5 py-0.5 rounded border border-blue-400/20">
                                    FI-JAI-MLK-01
                                </span>
                            </div>

                            <div class="p-4 sm:p-6 space-y-5">
                                
                                <!-- Fee Table / Rows -->
                                <div class="overflow-x-auto">
                                    <table class="w-full text-left border-collapse">
                                        <thead>
                                            <tr class="border-b border-slate-200/80 text-[10px] font-extrabold text-slate-400 uppercase tracking-wider">
                                                <th class="py-2.5 pr-3">KOD PERKHIDMATAN</th>
                                                <th class="py-2.5 px-3">KETERANGAN FI & ENAKMEN</th>
                                                <th class="py-2.5 px-3 text-center">STATUS</th>
                                                <th class="py-2.5 pl-3 text-right">KADAR (RM)</th>
                                            </tr>
                                        </thead>
                                        <tbody class="divide-y divide-slate-100 text-xs">
                                            <!-- Row 1: JAIM-F01 -->
                                            <tr>
                                                <td class="py-3.5 pr-3 align-top font-mono font-extrabold text-blue-600 text-[11px] whitespace-nowrap">
                                                    JAIM-F01
                                                </td>
                                                <td class="py-3.5 px-3 align-top">
                                                    <strong class="font-extrabold text-slate-900 block text-xs">
                                                        Fi Permohonan Kebenaran Berkahwin (Borang 2A)
                                                    </strong>
                                                    <span class="text-[11px] text-slate-500 block mt-0.5">
                                                        Enakmen Undang-Undang Keluarga Islam (Melaka) 2002 - Jadual Pertama
                                                    </span>
                                                </td>
                                                <td class="py-3.5 px-3 align-top text-center whitespace-nowrap">
                                                    <span class="bg-blue-100 text-blue-800 text-[10px] font-extrabold px-2.5 py-0.5 rounded-full">
                                                        Wajib
                                                    </span>
                                                </td>
                                                <td class="py-3.5 pl-3 align-top text-right font-extrabold text-slate-900 text-xs">
                                                    10.00
                                                </td>
                                            </tr>

                                            <!-- Row 2: JAIM-F04 -->
                                            <tr>
                                                <td class="py-3.5 pr-3 align-top font-mono font-extrabold text-blue-600 text-[11px] whitespace-nowrap">
                                                    JAIM-F04
                                                </td>
                                                <td class="py-3.5 px-3 align-top">
                                                    <strong class="font-extrabold text-slate-900 block text-xs">
                                                        Fi Pendaftaran Kebenaran Nikah & Khidmat Pentadbiran Kariah
                                                    </strong>
                                                    <span class="text-[11px] text-slate-500 block mt-0.5">
                                                        Pentadbiran Pejabat Agama Islam Daerah & Semakan Dokumen Jurunikah
                                                    </span>
                                                </td>
                                                <td class="py-3.5 px-3 align-top text-center whitespace-nowrap">
                                                    <span class="bg-blue-100 text-blue-800 text-[10px] font-extrabold px-2.5 py-0.5 rounded-full">
                                                        Wajib
                                                    </span>
                                                </td>
                                                <td class="py-3.5 pl-3 align-top text-right font-extrabold text-slate-900 text-xs">
                                                    15.00
                                                </td>
                                            </tr>

                                            <!-- Row 3: MNK-DIG02 -->
                                            <tr>
                                                <td class="py-3.5 pr-3 align-top font-mono font-extrabold text-blue-600 text-[11px] whitespace-nowrap">
                                                    MNK-DIG02
                                                </td>
                                                <td class="py-3.5 px-3 align-top">
                                                    <strong class="font-extrabold text-slate-900 block text-xs">
                                                        Caj Pemprosesan Sistem Digital MyNikah & Integrasi Kriptografi MyDigital ID
                                                    </strong>
                                                    <span class="text-[11px] text-slate-500 block mt-0.5">
                                                        Sijil Digital Berpusat JAKIM, Pengesahan JPN & Keselamatan Blok Rantaian
                                                    </span>
                                                </td>
                                                <td class="py-3.5 px-3 align-top text-center whitespace-nowrap">
                                                    <span class="bg-blue-100 text-blue-800 text-[10px] font-extrabold px-2.5 py-0.5 rounded-full">
                                                        Wajib
                                                    </span>
                                                </td>
                                                <td class="py-3.5 pl-3 align-top text-right font-extrabold text-slate-900 text-xs">
                                                    5.00
                                                </td>
                                            </tr>

                                            <!-- Row 4: MNK-CRD-SP (Optional Smart Card with Checkbox) -->
                                            <tr class="bg-blue-50/20">
                                                <td class="py-3.5 pr-3 align-top font-mono font-extrabold text-blue-600 text-[11px] whitespace-nowrap">
                                                    MNK-CRD-SP
                                                </td>
                                                <td class="py-3.5 px-3 align-top">
                                                    <div class="flex items-start gap-2.5">
                                                        <input type="checkbox" id="chkSmartCard" onchange="toggleSmartCard(this.checked)" class="mt-0.5 w-4 h-4 rounded text-blue-600 border-slate-300 focus:ring-blue-500 cursor-pointer">
                                                        <div>
                                                            <div class="flex items-center gap-2 flex-wrap">
                                                                <label for="chkSmartCard" class="font-extrabold text-slate-900 text-xs cursor-pointer">
                                                                    Kad Perakuan Nikah Pintar Digital
                                                                </label>
                                                                <span class="bg-blue-600 text-white text-[9px] font-extrabold px-2 py-0.5 rounded tracking-wider uppercase">
                                                                    PREMIUM RASMI
                                                                </span>
                                                            </div>
                                                            <span class="text-[11px] text-slate-500 block mt-0.5">
                                                                Kad Pintar Bersalut Emas Rasmi Negeri Melaka berserta cip keselamatan QR & dompet pengesahan JAKIM
                                                            </span>
                                                        </div>
                                                    </div>
                                                </td>
                                                <td class="py-3.5 px-3 align-top text-center whitespace-nowrap">
                                                    <span id="badgeCardStatus" class="bg-slate-100 text-slate-500 text-[10px] font-extrabold px-2.5 py-0.5 rounded-full">
                                                        Pilihan Tambahan
                                                    </span>
                                                </td>
                                                <td class="py-3.5 pl-3 align-top text-right font-extrabold text-slate-900 text-xs">
                                                    40.00
                                                </td>
                                            </tr>
                                        </tbody>
                                    </table>
                                </div>

                                <!-- Subtotals & Grand Total Box -->
                                <div class="bg-slate-50/70 border border-slate-200/80 rounded-2xl p-4 sm:p-5 space-y-3">
                                    <div class="space-y-2 text-xs">
                                        <div class="flex justify-between items-center text-slate-600">
                                            <span>Jumlah Kecil Fi Asas Kerajaan:</span>
                                            <strong class="font-bold text-slate-800">RM 30.00</strong>
                                        </div>
                                        <div class="flex justify-between items-center text-slate-600">
                                            <span>Perolehan Kad Pintar Digital (Terpilih):</span>
                                            <strong class="font-bold text-slate-800" id="lblSubtotalCard">RM 40.00</strong>
                                        </div>
                                        <div class="flex justify-between items-center text-slate-600">
                                            <span class="flex items-center gap-1.5">
                                                <span>Caj Transaksi Gerbang PayNet / MEPS:</span>
                                                <i class="fa-solid fa-circle-check text-emerald-600 text-xs"></i>
                                            </span>
                                            <strong class="text-emerald-700 font-bold">RM 0.00 (Diserap Kerajaan)</strong>
                                        </div>
                                    </div>

                                    <!-- Highlighted Total Card -->
                                    <div class="pt-3 border-t border-slate-200/80 flex items-center justify-between">
                                        <div>
                                            <div class="text-xs font-extrabold text-slate-900 uppercase tracking-wider">JUMLAH KESELURUHAN</div>
                                            <span class="bg-rose-50 text-rose-700 border border-rose-200 font-extrabold text-[9px] px-2 py-0.5 rounded tracking-wider uppercase mt-0.5 inline-block">
                                                BAYARAN DIWAJIBKAN
                                            </span>
                                        </div>
                                        <div class="text-3xl sm:text-4xl font-extrabold text-slate-900" id="lblGrandTotal">
                                            RM 70.00
                                        </div>
                                    </div>
                                </div>

                            </div>
                        </div>

                        <!-- CARD 2: 2. PILIHAN KAEDAH PEMBAYARAN ELEKTRONIK -->
                        <div class="sppim-card overflow-hidden">
                            <div class="sppim-header flex items-center justify-between">
                                <div class="flex items-center gap-2">
                                    <i class="fa-regular fa-credit-card text-blue-400"></i>
                                    <span>2. PILIHAN KAEDAH PEMBAYARAN ELEKTRONIK</span>
                                </div>
                                <span class="bg-[#1b285d] text-blue-200 text-[10px] font-mono font-bold px-2.5 py-0.5 rounded border border-blue-400/20">
                                    LANGKAH PENGESAHAN 2/3
                                </span>
                            </div>

                            <div class="p-4 sm:p-6 space-y-5">
                                
                                <!-- 3 Payment Methods Cards -->
                                <div class="grid grid-cols-1 md:grid-cols-3 gap-3.5">
                                    
                                    <!-- Option 1: FPX (Default Selected) -->
                                    <label class="payment-method-card relative flex flex-col justify-between p-4 rounded-2xl border-2 border-blue-600 bg-blue-50/40 cursor-pointer transition shadow-2xs" id="cardOptFPX">
                                        <div class="space-y-2">
                                            <div class="flex items-center justify-between">
                                                <div class="flex items-center gap-2">
                                                    <input type="radio" name="payment_method" value="FPX" checked onchange="selectPaymentMethod('FPX')" class="w-4 h-4 text-blue-600 focus:ring-blue-500">
                                                    <strong class="text-xs font-extrabold text-slate-900">Perbankan FPX</strong>
                                                </div>
                                                <span class="bg-blue-600 text-white text-[9px] font-extrabold px-2 py-0.5 rounded">
                                                    DISYORKAN
                                                </span>
                                            </div>
                                            <p class="text-[11px] text-slate-600 leading-snug">
                                                Akaun Simpanan / Semasa bank tempatan dalam talian secara langsung.
                                            </p>
                                        </div>
                                        <div class="pt-3 border-t border-slate-200/60 mt-3 text-[10px] font-bold text-slate-400 tracking-wider">
                                            FPX B2C / MEPS
                                        </div>
                                    </label>

                                    <!-- Option 2: Kad Debit / Kredit -->
                                    <label class="payment-method-card relative flex flex-col justify-between p-4 rounded-2xl border border-slate-200 bg-white cursor-pointer transition hover:border-slate-300" id="cardOptCard">
                                        <div class="space-y-2">
                                            <div class="flex items-center justify-between">
                                                <div class="flex items-center gap-2">
                                                    <input type="radio" name="payment_method" value="CARD" onchange="selectPaymentMethod('CARD')" class="w-4 h-4 text-blue-600 focus:ring-blue-500">
                                                    <strong class="text-xs font-bold text-slate-800">Kad Debit/Kredit</strong>
                                                </div>
                                                <i class="fa-solid fa-credit-card text-slate-400 text-sm"></i>
                                            </div>
                                            <p class="text-[11px] text-slate-600 leading-snug">
                                                Visa, Mastercard dan MyDebit dengan pengesahan 3D Secure OTP.
                                            </p>
                                        </div>
                                        <div class="pt-3 border-t border-slate-100 mt-3 text-[10px] font-medium text-slate-400">
                                            MyDebit • Visa • Mastercard
                                        </div>
                                    </label>

                                    <!-- Option 3: DuitNow QR -->
                                    <label class="payment-method-card relative flex flex-col justify-between p-4 rounded-2xl border border-slate-200 bg-white cursor-pointer transition hover:border-slate-300" id="cardOptQR">
                                        <div class="space-y-2">
                                            <div class="flex items-center justify-between">
                                                <div class="flex items-center gap-2">
                                                    <input type="radio" name="payment_method" value="QR" onchange="selectPaymentMethod('QR')" class="w-4 h-4 text-blue-600 focus:ring-blue-500">
                                                    <strong class="text-xs font-bold text-slate-800">DuitNow QR</strong>
                                                </div>
                                                <i class="fa-solid fa-qrcode text-slate-400 text-sm"></i>
                                            </div>
                                            <p class="text-[11px] text-slate-600 leading-snug">
                                                Imbas kod QR Kebangsaan melalui Touch 'n Go, Boost, atau Aplikasi Perbankan.
                                            </p>
                                        </div>
                                        <div class="pt-3 border-t border-slate-100 mt-3 text-[10px] font-medium text-slate-400">
                                            DuitNow • TNG eWallet
                                        </div>
                                    </label>

                                </div>

                                <!-- Bank Selector Box (Active for FPX) -->
                                <div id="boxFPXBank" class="space-y-3 pt-4 border-t border-slate-100">
                                    <div class="flex items-center justify-between flex-wrap gap-2">
                                        <label for="selectBank" class="text-xs font-bold text-slate-800">Pilih Bank Pembayar (Akaun Peribadi B2C):</label>
                                        <span class="text-emerald-700 font-bold text-xs flex items-center gap-1.5">
                                            <span class="w-2 h-2 rounded-full bg-emerald-500 animate-pulse"></span>
                                            Sistem FPX Beroperasi Normal
                                        </span>
                                    </div>
                                    
                                    <select id="selectBank" onchange="updateSelectedBank(this.value)" class="w-full bg-white border border-slate-300 rounded-xl px-3.5 py-2.5 text-xs font-bold text-slate-800 focus:outline-hidden focus:ring-2 focus:ring-blue-500 shadow-2xs">
                                        <option value="" selected disabled>-- Sila Pilih Bank Pembayar --</option>
                                        <option value="Maybank2u">Maybank2u / Malayan Banking Berhad (Aktif)</option>
                                        <option value="CIMB Clicks">CIMB Clicks / CIMB Bank Berhad (Aktif)</option>
                                        <option value="Bank Islam">Bank Islam Malaysia Berhad (Aktif)</option>
                                        <option value="RHB Now">RHB Now / RHB Bank Berhad (Aktif)</option>
                                        <option value="Public Bank">Public Bank / PBe Online (Aktif)</option>
                                        <option value="AmBank">AmBank (M) Berhad (Aktif)</option>
                                        <option value="Bank Muamalat">Bank Muamalat Malaysia Berhad (Aktif)</option>
                                        <option value="Hong Leong Connect">Hong Leong Connect (Aktif)</option>
                                        <option value="Affin Bank">Affin Bank Berhad (Aktif)</option>
                                        <option value="BSN">BSN / Bank Simpanan Nasional (Aktif)</option>
                                    </select>

                                    <!-- Quick Access Buttons -->
                                    <div class="space-y-2 pt-1">
                                        <span class="text-[10px] font-extrabold uppercase tracking-wider text-slate-400 block">
                                            AKSES PANTAS BANK UTAMA:
                                        </span>
                                        <div class="grid grid-cols-2 sm:grid-cols-4 gap-2.5">
                                            <button type="button" onclick="quickSelectBank('Maybank2u')" class="bank-pill-btn flex items-center gap-2 p-2 rounded-xl border border-slate-200 bg-white hover:bg-slate-50 transition text-left shadow-2xs">
                                                <span class="w-6 h-6 rounded-md bg-[#ffc800] text-black font-extrabold text-[9px] flex items-center justify-center shrink-0">M2U</span>
                                                <span class="text-xs font-bold text-slate-800">Maybank2u</span>
                                            </button>
                                            <button type="button" onclick="quickSelectBank('CIMB Clicks')" class="bank-pill-btn flex items-center gap-2 p-2 rounded-xl border border-slate-200 bg-white hover:bg-slate-50 transition text-left shadow-2xs">
                                                <span class="w-6 h-6 rounded-md bg-[#ed1c24] text-white font-extrabold text-[9px] flex items-center justify-center shrink-0">CIMB</span>
                                                <span class="text-xs font-bold text-slate-800">CIMB Clicks</span>
                                            </button>
                                            <button type="button" onclick="quickSelectBank('Bank Islam')" class="bank-pill-btn flex items-center gap-2 p-2 rounded-xl border border-slate-200 bg-white hover:bg-slate-50 transition text-left shadow-2xs">
                                                <span class="w-6 h-6 rounded-md bg-[#007f3d] text-white font-extrabold text-[8px] flex items-center justify-center shrink-0">BIMB</span>
                                                <span class="text-xs font-bold text-slate-800">Bank Islam</span>
                                            </button>
                                            <button type="button" onclick="quickSelectBank('RHB Now')" class="bank-pill-btn flex items-center gap-2 p-2 rounded-xl border border-slate-200 bg-white hover:bg-slate-50 transition text-left shadow-2xs">
                                                <span class="w-6 h-6 rounded-md bg-[#005ba9] text-white font-extrabold text-[9px] flex items-center justify-center shrink-0">RHB</span>
                                                <span class="text-xs font-bold text-slate-800">RHB Now</span>
                                            </button>
                                        </div>
                                    </div>
                                </div>

                                <!-- Card Input Simulation (Hidden by default, shown when CARD is selected) -->
                                <div id="boxCardInput" class="hidden space-y-3 pt-4 border-t border-slate-100">
                                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                                        <div class="sm:col-span-2">
                                            <label class="text-xs font-bold text-slate-700 block mb-1">Nombor Kad Debit/Kredit:</label>
                                            <input type="text" placeholder="4111 2222 3333 4444" class="w-full bg-white border border-slate-300 rounded-xl px-3.5 py-2.5 text-xs font-mono font-bold text-slate-800 focus:outline-hidden focus:ring-2 focus:ring-blue-500">
                                        </div>
                                        <div>
                                            <label class="text-xs font-bold text-slate-700 block mb-1">Tarikh Luput (MM/YY):</label>
                                            <input type="text" placeholder="12/28" class="w-full bg-white border border-slate-300 rounded-xl px-3.5 py-2.5 text-xs font-mono font-bold text-slate-800 focus:outline-hidden focus:ring-2 focus:ring-blue-500">
                                        </div>
                                        <div>
                                            <label class="text-xs font-bold text-slate-700 block mb-1">Kod Keselamatan (CVV):</label>
                                            <input type="password" maxlength="4" placeholder="•••" class="w-full bg-white border border-slate-300 rounded-xl px-3.5 py-2.5 text-xs font-mono font-bold text-slate-800 focus:outline-hidden focus:ring-2 focus:ring-blue-500">
                                        </div>
                                    </div>
                                </div>

                                <!-- DuitNow QR Simulation (Hidden by default, shown when QR is selected) -->
                                <div id="boxQROutput" class="hidden space-y-3 pt-4 border-t border-slate-100 text-center">
                                    <div class="inline-block p-4 bg-white border-2 border-slate-300 rounded-2xl shadow-xs">
                                        <div class="w-44 h-44 mx-auto bg-slate-50 border border-slate-200 rounded-xl flex flex-col items-center justify-center p-3">
                                            <i class="fa-solid fa-qrcode text-6xl text-slate-800"></i>
                                            <span class="text-[10px] font-mono font-bold text-slate-500 mt-2">MYNIKAH-DUITNOW-QR</span>
                                        </div>
                                        <span class="text-xs font-bold text-slate-800 block mt-2">Imbas untuk Bayar RM 70.00</span>
                                        <span class="text-[10px] text-slate-400">Sokong Touch 'n Go, Boost, GrabPay, & Semua Aplikasi Bank</span>
                                    </div>
                                </div>

                            </div>
                        </div>

                        <!-- CARD 3: 3. PENGAKUAN PEMBAYAR & PERAKUAN INTEGRITI -->
                        <div class="sppim-card overflow-hidden">
                            <div class="sppim-header flex items-center justify-between">
                                <div class="flex items-center gap-2">
                                    <i class="fa-solid fa-shield-halved text-blue-400"></i>
                                    <span>3. PENGAKUAN PEMBAYAR & PERAKUAN INTEGRITI</span>
                                </div>
                                <span class="bg-[#1b285d] text-blue-200 text-[10px] font-mono font-bold px-2.5 py-0.5 rounded border border-blue-400/20">
                                    SEKSYEN 131
                                </span>
                            </div>

                            <div class="p-4 sm:p-6 space-y-4">
                                
                                <!-- Legal Notice Alert -->
                                <div class="bg-blue-50/70 border border-blue-200/80 rounded-2xl p-4 text-xs space-y-1.5">
                                    <div class="flex items-center gap-2 text-blue-900 font-extrabold">
                                        <i class="fa-solid fa-scale-balanced text-blue-700"></i>
                                        <span>AKTA PENCEGAHAN RASUAH & ENAKMEN TATATERTIB KEWANGAN</span>
                                    </div>
                                    <p class="text-blue-950/90 leading-relaxed font-normal">
                                        Pemohon diingatkan bahawa segala bayaran urusan permohonan kebenaran nikah di bawah <?= htmlspecialchars($groomJabatanAcronym) ?> adalah melalui resit rasmi sistem perbankan. Sebarang bentuk pemberian wang secara langsung kepada jurunikah atau pegawai sebelum/semasa temu duga adalah dilarang sama sekali.
                                    </p>
                                </div>

                                <!-- Integrity Checkboxes -->
                                <div class="space-y-3 pt-1">
                                    <label class="flex items-start gap-3 cursor-pointer">
                                        <input type="checkbox" id="chkAgreePay1" required class="mt-0.5 w-4 h-4 rounded text-blue-600 border-slate-300 focus:ring-blue-500">
                                        <span class="text-xs text-slate-700 leading-relaxed">
                                            Saya mengaku dan mengesahkan bahawa segala butiran transaksi dan bayaran fi ini adalah bagi permohonan <strong id="agreeRefText"><?= !empty($reference_no) ? 'No. ' . htmlspecialchars($reference_no) : 'ini' ?></strong> dan bersetuju bahawa fi pentadbiran ini tidak boleh dikembalikan <em>(non-refundable)</em> setelah pemprosesan dokumen dimulakan oleh Jabatan Agama Islam.
                                        </span>
                                    </label>
                                    <label class="flex items-start gap-3 cursor-pointer">
                                        <input type="checkbox" id="chkAgreePay2" required class="mt-0.5 w-4 h-4 rounded text-blue-600 border-slate-300 focus:ring-blue-500">
                                        <span class="text-xs text-slate-700 leading-relaxed">
                                            Saya faham bahawa resit bayaran rasmi <strong>Kew. 38</strong> perlu disimpan atau ditunjukkan secara digital semasa sesi temu duga bersama Jurunikah Kariah dan semasa penyerahan borang asal di Pejabat Agama Islam Daerah.
                                        </span>
                                    </label>
                                </div>

                            </div>
                        </div>

                        <!-- Step 6 Bottom Action Bar -->
                        <div class="bg-white border border-slate-200/90 rounded-2xl p-4 sm:p-5 shadow-2xs flex flex-col sm:flex-row items-center justify-between gap-4">
                            <div class="flex items-center gap-2 text-xs text-slate-600 w-full sm:w-auto">
                                <span class="w-2.5 h-2.5 rounded-full bg-blue-600 animate-pulse"></span>
                                <span class="font-bold text-slate-800">Status Transaksi:</span>
                                <span class="text-slate-500">Sesi Pembayaran Selamat SSL 256-bit diaktifkan.</span>
                            </div>
                            <div class="flex items-center gap-2.5 w-full sm:w-auto justify-end flex-wrap">
                                <button type="button" onclick="goToStep(5)" class="bg-white border border-slate-200 hover:bg-slate-100 text-slate-700 font-bold text-xs px-4 py-2.5 rounded-xl shadow-2xs transition flex items-center gap-1.5">
                                    <i class="fa-solid fa-arrow-left text-xs"></i>
                                    <span>Kembali ke Langkah 5 (Dokumen)</span>
                                </button>
                                <button type="button" onclick="simpanDrafManual()" class="bg-white border border-slate-200 hover:bg-slate-100 text-slate-700 font-bold text-xs px-4 py-2.5 rounded-xl shadow-2xs transition flex items-center gap-1.5">
                                    <i class="fa-regular fa-bookmark text-slate-400"></i>
                                    <span>Simpan Draf</span>
                                </button>
                                <button type="button" onclick="prosesBayaran()" id="btnPayNow" class="bg-blue-600 hover:bg-blue-700 text-white font-extrabold text-xs px-5 py-2.5 rounded-xl shadow-md transition flex items-center gap-2 active:scale-95">
                                    <i class="fa-solid fa-lock text-xs"></i>
                                    <span id="btnPayNowText">Bayar Sekarang & Jana Resit (RM 70.00)</span>
                                    <i class="fa-solid fa-arrow-right text-xs"></i>
                                </button>
                            </div>
                        </div>

                    </div>

                </div>


                <!-- ====================================================== -->
                <!-- RIGHT CONTEXTUAL COLUMN: PER-STEP SIDEBAR (COL-SPAN-4) -->
                <!-- ====================================================== -->
                <div class="lg:col-span-4 space-y-6">

                    <!-- ================================================== -->
                    <!-- RIGHT SIDEBAR FOR STEP 1: Maklumat Pemohon         -->
                    <!-- ================================================== -->
                    <div id="sideContent-1" class="side-panel space-y-5">
                        
                        <!-- Profil Pemohon Card -->
                        <div class="bg-white border border-slate-200/90 rounded-2xl p-5 shadow-2xs space-y-4">
                            <div class="flex items-center justify-between">
                                <span class="text-[10px] font-extrabold text-slate-400 tracking-wider uppercase">Ringkasan Pemohon</span>
                                <span class="bg-amber-50 text-amber-800 border border-amber-300 text-[10px] font-extrabold px-2 py-0.5 rounded-full flex items-center gap-1">
                                    <i class="fa-solid fa-clock-rotate-left text-xs"></i>
                                    Perlu Pengesahan
                                </span>
                            </div>

                            <div class="flex items-center gap-3.5">
                                <div class="w-12 h-12 rounded-2xl bg-gradient-to-tr from-blue-700 to-indigo-600 text-white font-extrabold text-base flex items-center justify-center shadow-xs" id="sideGroomAvatar">
                                    <?= !empty($val_groom_name) ? strtoupper(substr($val_groom_name, 0, 2)) : '--' ?>
                                </div>
                                <div>
                                    <strong class="text-sm font-extrabold text-slate-900 block leading-tight" id="sideGroomName"><?= htmlspecialchars($val_groom_name) ?></strong>
                                    <span class="text-xs text-slate-500" id="sideGroomJob"><?= htmlspecialchars($val_groom_job_title) ?></span>
                                </div>
                            </div>

                            <div class="bg-slate-50 border border-slate-200/70 rounded-xl p-3.5 space-y-2 text-xs">
                                <div class="flex justify-between items-center">
                                    <span class="text-slate-500 text-[11px]">No. Kad Pengenalan:</span>
                                    <strong class="text-slate-900 font-mono text-[11px]" id="sideGroomIc"><?= htmlspecialchars($val_groom_ic) ?></strong>
                                </div>
                                <div class="flex justify-between items-center">
                                    <span class="text-slate-500 text-[11px]">Status Pengesahan IC:</span>
                                    <strong class="text-amber-700 text-[11px] font-bold">Pegawai <?= htmlspecialchars($groomJabatanAcronym) ?></strong>
                                </div>
                                <div class="flex justify-between items-center">
                                    <span class="text-slate-500 text-[11px]">Jabatan Pentadbiran:</span>
                                    <strong class="text-blue-700 text-[11px] font-bold"><?= htmlspecialchars($groomJabatanDisplay) ?></strong>
                                </div>
                            </div>
                        </div>

                        <!-- Panduan Pengesahan Kad Pengenalan -->
                        <div class="bg-amber-50/70 border border-amber-200/80 rounded-2xl p-5 shadow-2xs space-y-2.5 text-xs text-amber-950">
                            <div class="flex items-center gap-2">
                                <i class="fa-solid fa-circle-info text-amber-600 text-sm"></i>
                                <strong class="font-extrabold text-amber-900">Arahan Verifikasi Pegawai</strong>
                            </div>
                            <p class="text-[11px] text-amber-800 leading-relaxed font-normal">
                                Nombor kad pengenalan akan disahkan secara manual oleh Pegawai Pemeriksa di kaunter <?= htmlspecialchars($groomJabatanAcronym) ?> bersama kad pengenalan fizikal pemohon sebelum Borang Kebenaran Nikah (Borang 2A) dikeluarkan.
                            </p>
                        </div>

                    </div>


                    <!-- ================================================== -->
                    <!-- RIGHT SIDEBAR FOR STEP 2: Maklumat Pasangan        -->
                    <!-- ================================================== -->
                    <div id="sideContent-2" class="side-panel space-y-5 hidden">
                        
                        <!-- Profil Ringkas Pasangan -->
                        <div class="bg-white border border-slate-200/90 rounded-2xl p-5 shadow-2xs space-y-4">
                            <div class="flex items-center justify-between">
                                <span class="text-[10px] font-extrabold text-slate-400 tracking-wider uppercase">Bakal Isteri</span>
                                <span class="bg-amber-50 text-amber-800 border border-amber-300 text-[10px] font-extrabold px-2 py-0.5 rounded-full flex items-center gap-1">
                                    <i class="fa-solid fa-clock-rotate-left text-xs"></i>
                                    Perlu Pengesahan
                                </span>
                            </div>

                            <div class="flex items-center gap-3.5">
                                <div class="w-12 h-12 rounded-2xl bg-gradient-to-tr from-rose-500 to-pink-600 text-white font-extrabold text-base flex items-center justify-center shadow-xs" id="sideBrideAvatar">
                                    <?= !empty($val_bride_name) ? strtoupper(substr($val_bride_name, 0, 2)) : '--' ?>
                                </div>
                                <div>
                                    <strong class="text-sm font-extrabold text-slate-900 block leading-tight" id="sideBrideName"><?= htmlspecialchars($val_bride_name) ?></strong>
                                    <span class="text-xs text-slate-500" id="sideBrideJob"><?= htmlspecialchars($val_bride_job_title) ?></span>
                                </div>
                            </div>

                            <div class="bg-slate-50 border border-slate-200/70 rounded-xl p-3.5 space-y-2 text-xs">
                                <div class="flex justify-between items-center">
                                    <span class="text-slate-500 text-[11px]">No. Kad Pengenalan:</span>
                                    <strong class="text-slate-900 font-mono text-[11px]" id="sideBrideIc"><?= htmlspecialchars($val_bride_ic) ?></strong>
                                </div>
                                <div class="flex justify-between items-center">
                                    <span class="text-slate-500 text-[11px]">Status Pengesahan IC:</span>
                                    <strong class="text-amber-700 text-[11px] font-bold">Pegawai <?= htmlspecialchars($brideJabatanAcronym) ?></strong>
                                </div>
                                <div class="flex justify-between items-center">
                                    <span class="text-slate-500 text-[11px]">Status Perkahwinan:</span>
                                    <strong class="text-slate-800 text-[11px] font-bold" id="sideBrideStatus"><?= htmlspecialchars($val_bride_marital) ?></strong>
                                </div>
                            </div>
                        </div>

                    </div>


                    <!-- ================================================== -->
                    <!-- RIGHT SIDEBAR FOR STEP 3: Wali & Saksi             -->
                    <!-- ================================================== -->
                    <div id="sideContent-3" class="side-panel space-y-5 hidden">
                        
                        <div class="bg-white border border-slate-200/90 rounded-2xl p-5 shadow-2xs space-y-3.5">
                            <h4 class="text-xs font-extrabold text-slate-900 flex items-center gap-2">
                                <i class="fa-solid fa-user-shield text-blue-600"></i>
                                Ringkasan Wali Nasab
                            </h4>
                            <div class="bg-slate-50 border border-slate-200/80 rounded-xl p-3.5 space-y-2 text-xs">
                                <div class="flex justify-between">
                                    <span class="text-slate-400 text-[11px]">Nama Wali:</span>
                                    <strong class="text-slate-800 text-[11px]" id="sideWaliName"><?= htmlspecialchars($val_wali_name) ?></strong>
                                </div>
                                <div class="flex justify-between">
                                    <span class="text-slate-400 text-[11px]">Hubungan:</span>
                                    <span class="text-emerald-700 font-bold text-[11px]" id="sideWaliRelation"><?= htmlspecialchars($val_wali_relation) ?></span>
                                </div>
                                <div class="flex justify-between">
                                    <span class="text-slate-400 text-[11px]">No. Kad Pengenalan:</span>
                                    <strong class="text-slate-800 font-mono text-[11px]" id="sideWaliIc"><?= htmlspecialchars($val_wali_ic) ?></strong>
                                </div>
                                <div class="flex justify-between">
                                    <span class="text-slate-400 text-[11px]">Status Verifikasi:</span>
                                    <span class="bg-amber-100 text-amber-800 font-bold px-2 py-0.5 rounded text-[10px]">Perlu Pengesahan Pegawai</span>
                                </div>
                            </div>
                        </div>

                    </div>


                    <!-- ================================================== -->
                    <!-- RIGHT SIDEBAR FOR STEP 4: Kebenaran & Mahar        -->
                    <!-- ================================================== -->
                    <div id="sideContent-4" class="side-panel space-y-5 hidden">
                        
                        <div class="bg-white border border-slate-200/90 rounded-2xl p-5 shadow-2xs space-y-3.5">
                            <h4 class="text-xs font-extrabold text-slate-900 flex items-center gap-2">
                                <i class="fa-solid fa-clipboard-check text-blue-600"></i>
                                Ringkasan Akad Nikah & Mahar
                            </h4>
                            <div class="bg-slate-50 border border-slate-200/80 rounded-xl p-3.5 space-y-2 text-xs">
                                <div class="flex justify-between">
                                    <span class="text-slate-400 text-[11px]">Tarikh Majlis:</span>
                                    <strong class="text-slate-800 text-[11px]" id="sideNikahDate"><?= htmlspecialchars($val_marriage_date) ?></strong>
                                </div>
                                <div class="flex justify-between">
                                    <span class="text-slate-400 text-[11px]">Mas Kahwin:</span>
                                    <strong class="text-emerald-700 text-[11px]" id="sideMaharVal"><?= htmlspecialchars($val_mahar_val) ?></strong>
                                </div>
                            </div>
                        </div>

                    </div>


                    <!-- ================================================== -->
                    <!-- RIGHT SIDEBAR FOR STEP 5: Dokumen & Perakuan       -->
                    <!-- ================================================== -->
                    <div id="sideContent-5" class="side-panel space-y-5 hidden">
                        
                        <div class="bg-white border border-slate-200/90 rounded-2xl p-5 shadow-2xs space-y-4">
                            <div class="flex items-center justify-between">
                                <span class="text-[10px] font-extrabold text-slate-400 tracking-wider uppercase">Ringkasan Permohonan</span>
                                <span class="bg-blue-100 text-blue-800 text-[10px] font-extrabold px-2 py-0.5 rounded">Borang 2A</span>
                            </div>

                            <div class="space-y-2 text-xs border-t border-slate-100 pt-3">
                                <div class="flex justify-between">
                                    <span class="text-slate-400 text-[11px]">No. Rujukan:</span>
                                    <strong class="font-extrabold text-slate-900 text-[11px]" id="sideFinalRef"><?= htmlspecialchars($reference_no) ?></strong>
                                </div>
                                <div class="flex justify-between">
                                    <span class="text-slate-400 text-[11px]">Pemohon:</span>
                                    <span class="font-bold text-slate-800 text-[11px] truncate max-w-[150px]" id="sideFinalGroom"><?= htmlspecialchars($val_groom_name) ?></span>
                                </div>
                                <div class="flex justify-between">
                                    <span class="text-slate-400 text-[11px]">Pasangan:</span>
                                    <span class="font-bold text-slate-800 text-[11px] truncate max-w-[150px]" id="sideFinalBride"><?= htmlspecialchars($val_bride_name) ?></span>
                                </div>
                                <div class="flex justify-between">
                                    <span class="text-slate-400 text-[11px]">Wali:</span>
                                    <span class="font-bold text-slate-800 text-[11px]" id="sideFinalWali"><?= htmlspecialchars($val_wali_name) ?></span>
                                </div>
                                <div class="flex justify-between pt-1 border-t border-slate-100">
                                    <span class="text-slate-400 text-[11px]">Negeri Pendaftaran:</span>
                                    <strong class="font-extrabold text-blue-700 text-[11px]" id="sideFinalNegeri"><?= htmlspecialchars($groom_state) ?> & <?= htmlspecialchars($bride_state) ?></strong>
                                </div>
                                <div class="flex justify-between">
                                    <span class="text-slate-400 text-[11px]">Status Dokumen:</span>
                                    <span class="font-extrabold text-amber-700 text-[11px]" id="sideFinalDocProgress">0 Dimuat Naik</span>
                                </div>
                            </div>

                            <div class="bg-amber-50 border border-amber-200 p-3 rounded-xl text-[11px] text-amber-900 space-y-1">
                                <strong class="font-extrabold block">Tindakan Pegawai Diperlukan:</strong>
                                <span>Semakan &amp; pengesahan fizikal MyKad pemohon, bakal isteri &amp; wali di <?= htmlspecialchars($step5OfficerLelaki['dept'] ?? ('Pejabat Agama Islam ' . $groom_state)) ?>.</span>
                            </div>
                        </div>

                    </div>


                    <!-- ================================================== -->
                    <!-- RIGHT SIDEBAR FOR STEP 6: Ringkasan Transaksi     -->
                    <!-- ================================================== -->
                    <div id="sideContent-6" class="side-panel space-y-5 hidden">
                        
                        <!-- Proforma Invois Kewangan Card -->
                        <div class="bg-white border border-slate-200/90 rounded-2xl p-5 shadow-2xs space-y-4">
                            <div class="flex items-center justify-between">
                                <span class="text-[10px] font-extrabold text-slate-400 tracking-wider uppercase">PROFORMA INVOIS KEWANGAN</span>
                            </div>
                            <h3 class="text-base font-extrabold text-slate-900 leading-tight">Ringkasan Transaksi</h3>

                            <div class="flex items-center justify-between py-2 border-y border-slate-100">
                                <span class="text-xs text-slate-500 font-semibold">STATUS BAYARAN:</span>
                                <span class="bg-blue-50 text-blue-700 border border-blue-200/60 text-[10px] font-extrabold px-2.5 py-0.5 rounded-full flex items-center gap-1.5">
                                    <span class="w-1.5 h-1.5 rounded-full bg-blue-600 animate-pulse"></span>
                                    Menunggu Pembayaran
                                </span>
                            </div>

                            <div class="space-y-2.5 text-xs">
                                <div class="flex justify-between items-center">
                                    <span class="text-slate-400 text-[11px]">No. Invois Proforma:</span>
                                    <strong class="font-mono text-slate-800 text-[11px]" id="sideSummaryInvois">-</strong>
                                </div>
                                <div class="flex justify-between items-center">
                                    <span class="text-slate-400 text-[11px]">No. Rujukan Borang:</span>
                                    <strong class="font-mono text-slate-800 text-[11px]" id="sideSummaryRef"><?= !empty($reference_no) ? htmlspecialchars($reference_no) : '-' ?></strong>
                                </div>
                                <div class="flex justify-between items-center">
                                    <span class="text-slate-400 text-[11px]">Tarikh & Masa Sesi:</span>
                                    <strong class="text-slate-800 text-[11px]"><?= date('d M Y, h:i A') ?></strong>
                                </div>
                                <div class="flex justify-between items-center">
                                    <span class="text-slate-400 text-[11px]">Kaedah Dipilih:</span>
                                    <strong class="text-slate-800 text-[11px]" id="sideSummaryKaedah">-</strong>
                                </div>
                                <div class="flex justify-between items-center">
                                    <span class="text-slate-400 text-[11px]">Bank Saluran:</span>
                                    <strong class="text-slate-800 text-[11px]" id="sideSummaryBank">-</strong>
                                </div>
                            </div>

                            <div class="bg-slate-50/90 border border-slate-200/90 rounded-2xl p-4 space-y-2 text-center">
                                <span class="text-[10px] font-extrabold uppercase tracking-wider text-slate-400 block">AMAUN PERLU DIBAYAR</span>
                                <div class="text-3xl font-extrabold text-slate-900" id="sideSummaryTotal">RM 70.00</div>
                                <div class="text-emerald-700 text-[11px] font-bold flex items-center justify-center gap-1.5">
                                    <i class="fa-solid fa-circle-check"></i>
                                    <span>Bebas Cukai Perkhidmatan (SST 0%)</span>
                                </div>
                                <div class="text-slate-400 text-[10px] flex items-center justify-center gap-1.5 pt-1">
                                    <i class="fa-solid fa-shield-halved"></i>
                                    <span>Dipantau oleh Bank Negara Malaysia (BNM)</span>
                                </div>
                            </div>
                        </div>

                        <!-- Peringatan Rasmi Kaunter Jabatan Agama Card -->
                        <div class="bg-white border border-slate-200/90 rounded-2xl p-5 shadow-2xs space-y-3.5">
                            <div class="flex items-center gap-2 text-slate-900 font-extrabold text-xs">
                                <i class="fa-solid fa-id-card-clip text-blue-600"></i>
                                <span>Peringatan Rasmi Kaunter <?= htmlspecialchars($groomJabatanAcronym) ?></span>
                            </div>
                            <p class="text-xs text-slate-600 leading-relaxed">
                                Sebaik sahaja transaksi bayaran disahkan berjaya, status permohonan akan terus beralih ke:
                            </p>

                            <div class="bg-blue-50/70 border border-blue-200/80 rounded-xl p-3 text-xs space-y-1">
                                <span class="text-[10px] font-extrabold tracking-wider uppercase text-blue-700 block">STATUS SETERUSNYA:</span>
                                <div class="font-extrabold text-blue-950 flex items-center gap-2">
                                    <i class="fa-solid fa-user-check text-blue-600"></i>
                                    <span>Fasa 3: Pengesahan Kaunter & Temu Duga</span>
                                </div>
                            </div>

                            <div class="pt-3 border-t border-slate-100 text-xs text-slate-600 space-y-1">
                                <div class="flex items-center gap-1.5 font-bold text-slate-800">
                                    <i class="fa-solid fa-headset text-slate-400"></i>
                                    <span>Talian Meja Bantuan Khidmat Bayaran:</span>
                                </div>
                                <div class="font-bold text-blue-600 text-sm">03-8886 4000</div>
                                <div class="text-[11px] text-slate-400">Waktu Pejabat: 8.00 pagi - 5.00 petang (Isnin - Jumaat)</div>
                            </div>
                        </div>

                    </div>

                </div>

            </div>

            <!-- Global Datalist for Negeri Suggestions -->
            <datalist id="list_negeri">
                <option value="JOHOR"></option>
                <option value="KEDAH"></option>
                <option value="KELANTAN"></option>
                <option value="MELAKA"></option>
                <option value="NEGERI SEMBILAN"></option>
                <option value="PAHANG"></option>
                <option value="PERAK"></option>
                <option value="PERLIS"></option>
                <option value="PULAU PINANG"></option>
                <option value="SABAH"></option>
                <option value="SARAWAK"></option>
                <option value="SELANGOR"></option>
                <option value="TERENGGANU"></option>
                <option value="WILAYAH PERSEKUTUAN KUALA LUMPUR"></option>
                <option value="WILAYAH PERSEKUTUAN PUTRAJAYA"></option>
                <option value="WILAYAH PERSEKUTUAN LABUAN"></option>
            </datalist>

            <!-- Global Datalist for Daerah Typing & Suggestions -->
            <datalist id="list_daerah">
                <!-- Melaka -->
                <option value="ALOR GAJAH"></option>
                <option value="MELAKA TENGAH"></option>
                <option value="JASIN"></option>
                <!-- Wilayah Persekutuan -->
                <option value="KUALA LUMPUR"></option>
                <option value="PUTRAJAYA"></option>
                <option value="LABUAN"></option>
                <!-- Selangor -->
                <option value="PETALING"></option>
                <option value="HULU LANGAT"></option>
                <option value="KLANG"></option>
                <option value="GOMBAK"></option>
                <option value="KUALA SELANGOR"></option>
                <option value="SEPANG"></option>
                <option value="KUALA LANGAT"></option>
                <option value="HULU SELANGOR"></option>
                <option value="SABAK BERNAM"></option>
                <!-- Johor -->
                <option value="JOHOR BAHRU"></option>
                <option value="BATU PAHAT"></option>
                <option value="MUAR"></option>
                <option value="KLUANG"></option>
                <option value="KULAI"></option>
                <option value="SEGAMAT"></option>
                <option value="PONTIAN"></option>
                <option value="KOTA TINGGI"></option>
                <option value="MERSING"></option>
                <option value="TANGKAK"></option>
                <!-- Negeri Sembilan -->
                <option value="SEREMBAN"></option>
                <option value="PORT DICKSON"></option>
                <option value="JEMPOL"></option>
                <option value="TAMPIN"></option>
                <option value="KUALA PILAH"></option>
                <option value="REMBAU"></option>
                <option value="JELEBU"></option>
                <!-- Perak -->
                <option value="KINTA"></option>
                <option value="LARUT, MATANG DAN SELAMA"></option>
                <option value="MANJUNG"></option>
                <option value="HILIR PERAK"></option>
                <option value="KERIAN"></option>
                <option value="BATANG PADANG"></option>
                <option value="KUALA KANGSAR"></option>
                <option value="KAMPAR"></option>
                <option value="BAGAN DATUK"></option>
                <!-- Pulau Pinang -->
                <option value="TIMUR LAUT"></option>
                <option value="BARAT DAYA"></option>
                <option value="SEBERANG PERAI UTARA"></option>
                <option value="SEBERANG PERAI TENGAH"></option>
                <option value="SEBERANG PERAI SELATAN"></option>
                <!-- Kedah -->
                <option value="KOTA SETAR"></option>
                <option value="KUALA MUDA"></option>
                <option value="KULIM"></option>
                <option value="KUBANG PASU"></option>
                <option value="BALING"></option>
                <option value="LANGKAWI"></option>
                <option value="YAN"></option>
                <option value="PADANG TERAP"></option>
                <option value="POKOK SENA"></option>
                <option value="SIK"></option>
                <option value="PENDANG"></option>
                <option value="BANDAR BAHARU"></option>
                <!-- Pahang -->
                <option value="KUANTAN"></option>
                <option value="TEMERLOH"></option>
                <option value="BENTONG"></option>
                <option value="MARAN"></option>
                <option value="ROMPIN"></option>
                <option value="PEKAN"></option>
                <option value="RAUB"></option>
                <option value="JERANTUT"></option>
                <option value="LIPIS"></option>
                <option value="CAMERON HIGHLANDS"></option>
                <option value="BERA"></option>
                <!-- Terengganu -->
                <option value="KUALA TERENGGANU"></option>
                <option value="KEMAMAN"></option>
                <option value="DUNGUN"></option>
                <option value="BESUT"></option>
                <option value="MARANG"></option>
                <option value="HULU TERENGGANU"></option>
                <option value="SETIU"></option>
                <option value="KUALA NERUS"></option>
                <!-- Kelantan -->
                <option value="KOTA BHARU"></option>
                <option value="PASIR MAS"></option>
                <option value="TUMPAT"></option>
                <option value="BACHOK"></option>
                <option value="TANAH MERAH"></option>
                <option value="PASIR PUTEH"></option>
                <option value="KUALA KRAI"></option>
                <option value="MACHANG"></option>
                <option value="GUA MUSANG"></option>
                <option value="JELI"></option>
                <!-- Perlis -->
                <option value="KANGAR"></option>
                <option value="ARAU"></option>
                <option value="PADANG BESAR"></option>
                <!-- Sabah -->
                <option value="KOTA KINABALU"></option>
                <option value="SANDAKAN"></option>
                <option value="TAWAU"></option>
                <option value="PENAMPANG"></option>
                <option value="LAHAD DATU"></option>
                <option value="KENINGAU"></option>
                <option value="TUARAN"></option>
                <!-- Sarawak -->
                <option value="KUCHING"></option>
                <option value="MIRI"></option>
                <option value="SIBU"></option>
                <option value="BINTULU"></option>
                <option value="SAMARAHAN"></option>
                <option value="SRI AMAN"></option>
                <option value="SARIKEI"></option>
            </datalist>

            <!-- Global Datalist for Kariah Suggestions -->
            <datalist id="list_kariah">
                <option value="MASJID BUKIT BARU"></option>
                <option value="MASJID AL-AZIM (MASJID NEGERI)"></option>
                <option value="MASJID PERINGGIT"></option>
                <option value="MASJID PADANG SEBANG"></option>
                <option value="MASJID AL-EHSAN ALOR GAJAH"></option>
                <option value="MASJID ALOR GAJAH"></option>
                <option value="MASJID WILAYAH PERSEKUTUAN"></option>
                <option value="MASJID NEGARA"></option>
                <option value="MASJID JAMEK KAMPUNG BARU"></option>
                <option value="MASJID PUTRA"></option>
                <option value="MASJID TUANKU MIZAN ZAINAL ABIDIN"></option>
                <option value="MASJID SULTAN SALAHUDDIN ABDUL AZIZ SHAH"></option>
            </datalist>

        </main>


        <!-- ========================================================== -->
        <!-- STICKY BOTTOM ACTION FOOTER BAR                            -->
        <!-- ========================================================== -->
        <footer class="sticky bottom-0 bg-white/95 backdrop-blur-md border-t border-slate-200/90 z-30 px-4 sm:px-6 lg:px-8 py-3.5 shadow-[0_-4px_12px_rgba(0,0,0,0.03)]">
            <div class="max-w-7xl mx-auto flex flex-col sm:flex-row items-center justify-between gap-3">
                
                <!-- Autosave Security Indicator -->
                <div class="flex items-center gap-2 text-xs text-slate-500">
                    <span class="w-2 h-2 rounded-full bg-emerald-500 animate-pulse"></span>
                    <span class="text-[11px] font-medium">Data borang disimpan secara berpusat dalam pelayan selamat MyNikah.</span>
                </div>

                <!-- Action Navigation Buttons -->
                <div class="flex items-center gap-2.5 w-full sm:w-auto justify-end">
                    
                    <!-- Back Button (hidden on Step 1) -->
                    <button type="button" id="btnBackStep" onclick="prevStep()" class="hidden bg-white border border-slate-200 hover:bg-slate-100 text-slate-700 font-bold text-xs px-4 py-2.5 rounded-xl shadow-2xs transition flex items-center gap-1.5">
                        <i class="fa-solid fa-arrow-left text-xs"></i>
                        <span id="btnBackText">Kembali</span>
                    </button>

                    <!-- Save Draft Button -->
                    <button type="button" onclick="simpanDrafManual()" class="bg-white border border-slate-200 hover:bg-slate-100 text-slate-700 font-bold text-xs px-4 py-2.5 rounded-xl shadow-2xs transition flex items-center gap-1.5">
                        <i class="fa-regular fa-floppy-disk text-slate-400"></i>
                        <span>Simpan Draf</span>
                    </button>

                    <!-- Print Draft PDF (Visible on Step 5) -->
                    <button type="button" id="btnPrintDraft" onclick="openModal('modalCetakPDF')" class="hidden bg-slate-100 hover:bg-slate-200 text-slate-800 font-bold text-xs px-4 py-2.5 rounded-xl transition flex items-center gap-1.5">
                        <i class="fa-solid fa-print text-slate-500"></i>
                        <span>Cetak Draf Borang 2A</span>
                    </button>

                    <!-- Next Step Button (Step 1 to 4) -->
                    <button type="button" id="btnNextStep" onclick="nextStep()" class="bg-[#243579] hover:bg-[#1c2b66] text-white font-bold text-xs px-5 py-2.5 rounded-xl shadow-md transition flex items-center gap-2 active:scale-95">
                        <span id="btnNextText">Seterusnya: Langkah 2 (Maklumat Pasangan)</span>
                        <i class="fa-solid fa-arrow-right text-xs"></i>
                    </button>

                    <!-- Submit Button (Visible on Step 5) -->
                    <button type="button" id="btnFinalSubmit" onclick="hantarPermohonan()" class="hidden bg-blue-600 hover:bg-blue-700 text-white font-extrabold text-xs px-6 py-2.5 rounded-xl shadow-md transition flex items-center gap-2 active:scale-95">
                        <span>Hantar Permohonan Untuk Semakan Pegawai</span>
                        <i class="fa-solid fa-arrow-right text-xs"></i>
                    </button>

                    <!-- Pay Now Button (Visible on Step 6) -->
                    <button type="button" id="btnFooterPay" onclick="prosesBayaran()" class="hidden bg-blue-600 hover:bg-blue-700 text-white font-extrabold text-xs px-6 py-2.5 rounded-xl shadow-md transition flex items-center gap-2 active:scale-95">
                        <i class="fa-solid fa-lock text-xs"></i>
                        <span id="btnFooterPayText">Bayar Sekarang & Jana Resit (RM 70.00)</span>
                        <i class="fa-solid fa-arrow-right text-xs"></i>
                    </button>

                </div>

            </div>
        </footer>

    </div>


    <!-- ============================================================== -->
    <!-- MODALS (Cetak PDF)                                             -->
    <!-- ============================================================== -->

    <!-- Modal Cetak Draf PDF (Borang 2A) -->
    <div id="modalCetakPDF" class="fixed inset-0 bg-slate-900/60 backdrop-blur-xs z-50 hidden flex items-center justify-center p-4">
        <div class="bg-white rounded-3xl max-w-xl w-full p-6 sm:p-7 shadow-2xl border border-slate-200 relative">
            <button onclick="closeModal('modalCetakPDF')" class="absolute top-4 right-4 text-slate-400 hover:text-slate-600 p-1">
                <i class="fa-solid fa-xmark text-lg"></i>
            </button>
            <div class="space-y-4">
                <div class="flex items-center gap-3">
                    <div class="w-10 h-10 rounded-xl bg-red-50 text-red-600 flex items-center justify-center shrink-0">
                        <i class="fa-solid fa-file-pdf text-lg"></i>
                    </div>
                    <div>
                        <h3 class="text-base font-extrabold text-slate-900">Pratonton Draf Borang 2A</h3>
                        <p class="text-xs text-slate-500">Borang Permohonan Kebenaran Berkahwin Negeri Melaka (Lelaki)</p>
                    </div>
                </div>

                <div class="border border-slate-200 rounded-2xl p-4 bg-slate-50 text-xs space-y-3 font-mono">
                    <div class="border-b border-slate-200 pb-2 flex justify-between items-center text-[11px]">
                        <strong>BORANG 2A [SEKSYEN 16]</strong>
                        <span class="bg-amber-100 text-amber-800 px-2 py-0.5 rounded font-sans font-bold text-[10px]">PERLU PENGESAHAN PEGAWAI</span>
                    </div>
                    <p class="text-slate-600 text-[11px] leading-relaxed">
                        KERAJAAN NEGERI <?= htmlspecialchars(strtoupper($groom_state)) ?> • <?= htmlspecialchars(strtoupper($groomJabatanDept)) ?><br>
                        PERMOHONAN UNTUK KEBENARAN BERKAHWIN DI BAWAH ENAKMEN UNDANG-UNDANG KELUARGA ISLAM 2002
                    </p>
                    <div class="bg-white p-3 rounded-xl border border-slate-200 space-y-1 text-[11px]">
                        <div>PEMOHON: <span id="modalPdfGroom">BELUM DIISI</span></div>
                        <div>PASANGAN: <span id="modalPdfBride">BELUM DIISI</span></div>
                        <div>WALI: <span id="modalPdfWali">BELUM DIISI</span></div>
                        <div>CADANGAN AKAD: <span id="modalPdfDate">BELUM DIISI</span></div>
                    </div>
                </div>

                <div class="flex items-center justify-end gap-2 pt-2">
                    <button type="button" onclick="closeModal('modalCetakPDF')" class="px-4 py-2.5 rounded-xl border border-slate-200 text-xs font-bold text-slate-700 hover:bg-slate-50">
                        Tutup
                    </button>
                    <button type="button" onclick="window.print()" class="px-5 py-2.5 rounded-xl bg-[#243579] hover:bg-[#1c2b66] text-white text-xs font-bold shadow-md flex items-center gap-2">
                        <i class="fa-solid fa-print"></i>
                        <span>Cetak Dokumen</span>
                    </button>
                </div>
            </div>
        </div>
    </div>

    <!-- Modal Preview Dokumen Step 5 (Fail Sebenar Pemohon) -->
    <div id="modalPreviewDokumenStep5" class="fixed inset-0 bg-slate-900/75 backdrop-blur-xs z-50 hidden flex items-center justify-center p-3 sm:p-5">
        <div class="bg-white rounded-3xl max-w-4xl w-full p-5 sm:p-6 shadow-2xl border border-slate-200 relative space-y-4 max-h-[94vh] flex flex-col">
            
            <div class="flex items-center justify-between pb-3 border-b border-slate-100 shrink-0">
                <div class="flex items-center gap-3 min-w-0">
                    <div class="w-10 h-10 rounded-xl bg-blue-100 text-blue-700 flex items-center justify-center font-bold text-lg shrink-0">
                        <i class="fa-regular fa-file-pdf"></i>
                    </div>
                    <div class="min-w-0">
                        <h4 class="text-sm font-extrabold text-slate-900 truncate" id="step5PreviewTitle">Pratonton Dokumen Sokongan</h4>
                        <span class="text-[11px] text-slate-400 font-mono block truncate" id="step5PreviewFilename">-</span>
                    </div>
                </div>
                <div class="flex items-center gap-2 shrink-0">
                    <a id="step5PreviewExternalLink" href="#" target="_blank" rel="noopener noreferrer" class="px-3 py-1.5 bg-slate-100 hover:bg-blue-600 hover:text-white text-slate-700 text-xs font-bold rounded-xl transition inline-flex items-center gap-1.5">
                        <i class="fa-solid fa-arrow-up-right-from-square"></i>
                        <span class="hidden sm:inline">Tab Baharu</span>
                    </a>
                    <a id="step5PreviewDownloadLink" href="#" download class="px-3 py-1.5 bg-blue-600 hover:bg-blue-700 text-white text-xs font-bold rounded-xl transition inline-flex items-center gap-1.5">
                        <i class="fa-solid fa-download"></i>
                        <span class="hidden sm:inline">Muat Turun</span>
                    </a>
                    <button onclick="closeModal('modalPreviewDokumenStep5')" class="text-slate-400 hover:text-slate-600 p-1.5 rounded-lg hover:bg-slate-100">
                        <i class="fa-solid fa-xmark text-lg"></i>
                    </button>
                </div>
            </div>

            <!-- Real File Preview Container -->
            <div class="grow overflow-y-auto space-y-3">
                <div id="step5PreviewFileContainer" class="w-full bg-slate-900 rounded-2xl overflow-hidden border border-slate-200 flex items-center justify-center min-h-[420px] max-h-[580px]">
                    <!-- Injected dynamically -->
                </div>
                <div class="flex items-center justify-between text-xs text-slate-500 pt-1">
                    <span id="step5PreviewDocName" class="font-bold text-slate-700">-</span>
                    <span id="step5PreviewMeta" class="font-mono text-[11px] text-slate-400">-</span>
                </div>
            </div>

            <div class="flex items-center justify-between pt-3 border-t border-slate-100 shrink-0">
                <div class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-extrabold bg-emerald-50 text-emerald-700 border border-emerald-200">
                    <i class="fa-solid fa-circle-check"></i>
                    <span>Telah Dimuat Naik ke Pelayan MyNikah</span>
                </div>
                <button type="button" onclick="closeModal('modalPreviewDokumenStep5')" class="px-4 py-2 text-xs font-bold text-slate-600 hover:bg-slate-100 rounded-xl transition">
                    Tutup
                </button>
            </div>

        </div>
    </div>


    <!-- ============================================================== -->
    <!-- MODALS UNTUK LANGKAH 6: PROSES BAYARAN & RESIT KEW. 38          -->
    <!-- ============================================================== -->

    <!-- Modal Proses Bayaran (FPX Loading Simulation) -->
    <div id="modalProsesBayaran" class="fixed inset-0 bg-slate-900/70 backdrop-blur-xs z-50 hidden flex items-center justify-center p-4">
        <div class="bg-white rounded-3xl max-w-md w-full p-6 sm:p-8 shadow-2xl border border-slate-200 text-center space-y-4">
            <div class="w-16 h-16 rounded-2xl bg-blue-50 border border-blue-200 mx-auto flex items-center justify-center text-blue-600 text-2xl shadow-xs">
                <i class="fa-solid fa-circle-notch fa-spin text-3xl text-blue-600"></i>
            </div>
            <div>
                <h3 class="text-base font-extrabold text-slate-900">Menghubungkan ke Gerbang FPX...</h3>
                <p class="text-xs text-slate-500 mt-1">
                    Sila tunggu sebentar sementara transaksi anda disahkan dengan PayNet dan institusi perbankan.
                </p>
            </div>
            <div class="p-3 rounded-xl bg-slate-50 border border-slate-200/80 text-[11px] text-slate-600 flex items-center justify-center gap-2">
                <i class="fa-solid fa-lock text-emerald-600 text-xs"></i>
                <span>Disulitkan dengan Saluran Keselamatan SSL 256-Bit</span>
            </div>
        </div>
    </div>

    <!-- Modal Resit Rasmi Perbendaharaan Negeri Melaka (Kew. 38) -->
    <div id="modalResitKew38" class="fixed inset-0 bg-slate-900/70 backdrop-blur-xs z-50 hidden flex items-center justify-center p-4 overflow-y-auto">
        <div class="bg-white rounded-3xl max-w-2xl w-full p-6 sm:p-8 shadow-2xl border border-slate-200 my-8 relative space-y-5">
            
            <!-- Close Button -->
            <button onclick="closeModal('modalResitKew38')" class="absolute top-4 right-4 text-slate-400 hover:text-slate-600 p-2 rounded-xl hover:bg-slate-100 transition">
                <i class="fa-solid fa-xmark text-lg"></i>
            </button>

            <!-- Government Receipt Header -->
            <div class="border-b border-slate-200 pb-4 text-center space-y-2">
                <div class="flex items-center justify-center gap-2 mb-1">
                    <img src="images/MyNikahLogo2.png" alt="MyNikah Logo" class="h-10 w-auto object-contain">
                </div>
                <div class="text-[11px] font-extrabold uppercase tracking-wider text-slate-600">
                    KERAJAAN NEGERI <?= htmlspecialchars(strtoupper($groom_state)) ?> • <?= htmlspecialchars(strtoupper($groomJabatanDept)) ?>
                </div>
                <h3 class="text-lg font-extrabold text-slate-900 tracking-tight">
                    RESIT RASMI ELEKTRONIK (KEW. 38 - PINDAAN 2021)
                </h3>
                <div class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-extrabold bg-emerald-50 text-emerald-700 border border-emerald-300">
                    <i class="fa-solid fa-circle-check text-xs"></i>
                    <span>STATUS: TRANSAKSI BERJAYA (LULUS FPX)</span>
                </div>
            </div>

            <!-- Receipt Metadata Grid -->
            <div class="grid grid-cols-2 sm:grid-cols-3 gap-3 text-xs bg-slate-50 p-4 rounded-2xl border border-slate-200/80">
                <div>
                    <span class="text-[10px] font-extrabold text-slate-400 uppercase block">No. Resit Perbendaharaan:</span>
                    <strong class="font-mono text-slate-900 text-xs">MLK-KEW38-2025-098311</strong>
                </div>
                <div>
                    <span class="text-[10px] font-extrabold text-slate-400 uppercase block">No. Rujukan Borang:</span>
                    <strong class="font-mono text-slate-900 text-xs"><?= !empty($reference_no) ? htmlspecialchars($reference_no) : '-' ?></strong>
                </div>
                <div>
                    <span class="text-[10px] font-extrabold text-slate-400 uppercase block">Tarikh & Masa:</span>
                    <strong class="text-slate-900 text-xs"><?= date('d/m/Y H:i:s') ?></strong>
                </div>
                <div>
                    <span class="text-[10px] font-extrabold text-slate-400 uppercase block">Kaedah Bayaran:</span>
                    <strong class="text-slate-900 text-xs" id="receiptPaymentMethod">FPX - Maybank2u</strong>
                </div>
                <div>
                    <span class="text-[10px] font-extrabold text-slate-400 uppercase block">No. Kelulusan FPX:</span>
                    <strong class="font-mono text-slate-900 text-xs">FPX-AUTH-889312</strong>
                </div>
                <div>
                    <span class="text-[10px] font-extrabold text-slate-400 uppercase block">Pusat Pungutan:</span>
                    <strong class="text-slate-900 text-xs"><?= htmlspecialchars($groomJabatanDisplay) ?></strong>
                </div>
            </div>

            <!-- Payer Details -->
            <div class="text-xs space-y-1 px-1">
                <span class="text-slate-400 text-[11px] block">Diterima Daripada:</span>
                <strong class="text-slate-900 font-extrabold text-sm block"><?= htmlspecialchars($user_name) ?> (<?= htmlspecialchars($user_ic) ?>)</strong>
                <span class="text-slate-500 text-[11px] block">Tujuan: Permohonan Kebenaran Berkahwin (Borang 2A Lelaki) & Sijil Nikah Pintar</span>
            </div>

            <!-- Receipt Breakdown Table -->
            <div class="border border-slate-200 rounded-xl overflow-hidden">
                <table class="w-full text-left text-xs">
                    <thead class="bg-slate-100 text-[10px] font-extrabold text-slate-600 uppercase border-b border-slate-200">
                        <tr>
                            <th class="py-2.5 px-3">Perihal Bayaran</th>
                            <th class="py-2.5 px-3 text-right">Amaun (RM)</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        <tr>
                            <td class="py-2.5 px-3 text-slate-800">Fi Permohonan Kebenaran Berkahwin (Borang 2A)</td>
                            <td class="py-2.5 px-3 text-right font-bold text-slate-900">10.00</td>
                        </tr>
                        <tr>
                            <td class="py-2.5 px-3 text-slate-800">Fi Pendaftaran Kebenaran Nikah & Khidmat Pentadbiran Kariah</td>
                            <td class="py-2.5 px-3 text-right font-bold text-slate-900">15.00</td>
                        </tr>
                        <tr>
                            <td class="py-2.5 px-3 text-slate-800">Caj Pemprosesan Sistem Digital MyNikah & Kriptografi MyDigital ID</td>
                            <td class="py-2.5 px-3 text-right font-bold text-slate-900">5.00</td>
                        </tr>
                        <tr id="receiptCardRow">
                            <td class="py-2.5 px-3 text-slate-800">Kad Perakuan Nikah Pintar Digital Bersalut Emas Rasmi (Pilihan)</td>
                            <td class="py-2.5 px-3 text-right font-bold text-slate-900">40.00</td>
                        </tr>
                    </tbody>
                    <tfoot class="bg-blue-50/70 border-t-2 border-slate-200 font-extrabold">
                        <tr>
                            <td class="py-3 px-3 text-slate-900 text-xs uppercase">JUMLAH KESELURUHAN DITERIMA</td>
                            <td class="py-3 px-3 text-right text-base text-blue-900" id="receiptTotalAmount">RM 70.00</td>
                        </tr>
                    </tfoot>
                </table>
            </div>

            <!-- Electronic Signature Note -->
            <div class="flex items-center justify-between text-[10px] text-slate-400 border-t border-slate-100 pt-3">
                <div class="flex items-center gap-1.5">
                    <i class="fa-solid fa-shield-halved text-emerald-600"></i>
                    <span>Resit ini dijana secara komputer. Tandatangan fizikal tidak diperlukan.</span>
                </div>
                <span class="font-mono">PENGESAHAN: <?= htmlspecialchars($groomJabatanAcronym) ?>-DIGITAL-SIGN-OK</span>
            </div>

            <!-- Actions -->
            <div class="flex items-center justify-end gap-2.5 pt-2 flex-wrap">
                <button type="button" onclick="window.print()" class="px-4 py-2.5 bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-bold rounded-xl transition flex items-center gap-1.5 shadow-2xs">
                    <i class="fa-solid fa-print text-xs"></i>
                    <span>Cetak Resit Kew. 38</span>
                </button>
                <button type="button" onclick="alert('Resit Rasmi Kew. 38 bernombor MLK-KEW38-2025-098311 telah dimuat turun!');" class="px-4 py-2.5 bg-white border border-slate-300 hover:bg-slate-50 text-slate-700 text-xs font-bold rounded-xl transition flex items-center gap-1.5 shadow-2xs">
                    <i class="fa-solid fa-download text-xs"></i>
                    <span>Muat Turun PDF</span>
                </button>
                <button type="button" onclick="window.location.href='applicantDashboard.php?status=paid';" class="px-5 py-2.5 bg-blue-600 hover:bg-blue-700 text-white text-xs font-extrabold rounded-xl shadow-md transition flex items-center gap-2">
                    <i class="fa-solid fa-check text-xs"></i>
                    <span>Selesai & Ke Papan Pemuka</span>
                </button>
            </div>

        </div>
    </div>


    <!-- ============================================================== -->
    <!-- JAVASCRIPT CONTROLLERS                                         -->
    <!-- ============================================================== -->
    <script>
        let currentStep = <?= $current_step ?>;
        const totalSteps = 6;

        const stepTitles = {
            1: 'Maklumat Pemohon',
            2: 'Maklumat Pasangan',
            3: 'Maklumat Wali',
            4: 'Kebenaran & Mahar',
            5: 'Dokumen Sokongan',
            6: 'Pembayaran Fi'
        };

        // ==========================================================
        // SISTEM VALIDASI MANDATORI SETIAP LANGKAH (STEP-BY-STEP)
        // Pengguna WAJIB melengkapkan setiap langkah sebelum ke langkah seterusnya
        // ==========================================================
        const stepRequirements = {
            1: [
                { id: 'groom_ic', label: 'No. Kad Pengenalan Pemohon' },
                { id: 'groom_name', label: 'Nama Penuh Pemohon' },
                { id: 'groom_dob', label: 'Tarikh Lahir Pemohon' },
                { id: 'groom_race', label: 'Bangsa Pemohon' },
                { id: 'groom_email', label: 'Alamat E-mel Pemohon' },
                { id: 'groom_phone', label: 'No. Tel. Bimbit Pemohon' },
                { id: 'groom_marital', label: 'Status Perkahwinan Pemohon' },
                { id: 'groom_addr_1', label: 'Alamat Tetap Pemohon' },
                { id: 'groom_state', label: 'Negeri Alamat Tetap' },
                { id: 'groom_district', label: 'Daerah Alamat Tetap' },
                { id: 'groom_postcode', label: 'Poskod Alamat Tetap' },
                { id: 'groom_job_title', label: 'Pekerjaan / Jawatan Pemohon' }
            ],
            2: [
                { id: 'bride_ic', label: 'No. Kad Pengenalan Pasangan' },
                { id: 'bride_name', label: 'Nama Penuh Pasangan' },
                { id: 'bride_dob', label: 'Tarikh Lahir Pasangan' },
                { id: 'bride_race', label: 'Bangsa Pasangan' },
                { id: 'bride_email', label: 'Alamat E-mel Pasangan' },
                { id: 'bride_phone', label: 'No. Tel. Bimbit Pasangan' },
                { id: 'bride_marital', label: 'Status Perkahwinan Pasangan' },
                { id: 'bride_addr_1', label: 'Alamat Tetap Pasangan' },
                { id: 'bride_state', label: 'Negeri Pasangan' },
                { id: 'bride_district', label: 'Daerah Pasangan' },
                { id: 'bride_postcode', label: 'Poskod Pasangan' },
                { id: 'bride_job_title', label: 'Pekerjaan Pasangan' }
            ],
            3: [
                { id: 'wali_relation', label: 'Hubungan Dengan Wali' },
                { id: 'wali_ic_type', label: 'Jenis Kad Pengenalan Wali' },
                { id: 'wali_ic', label: 'No. Kad Pengenalan Wali' },
                { id: 'wali_name', label: 'Nama Penuh Wali' },
                { id: 'wali_phone', label: 'No. Tel. Bimbit Wali' },
                { id: 'wali_addr_1', label: 'Alamat Kediaman Wali' }
            ],
            4: [
                { id: 'marriage_date', label: 'Tarikh Cadangan Berkahwin' },
                { id: 'marriage_country', label: 'Negara Cadangan Berkahwin' },
                { id: 'marriage_state', label: 'Negeri Cadangan Berkahwin' },
                { id: 'marriage_venue_type', label: 'Jenis Tempat Nikah' },
                { id: 'mahar_val', label: 'Nilai Mas Kahwin' }
            ],
            5: [
                { id: 'step5_perakuan', label: 'Akuan Ketepatan Maklumat Pemohon (Perakuan Undang-Undang)', type: 'checkbox' }
            ]
        };

        let lastFirstInvalidEl = null;

        // Semak status kelengkapan sesuatu langkah (stepNumber: 1..5)
        function validateStep(stepNum) {
            const reqs = stepRequirements[stepNum] || [];
            const missing = [];
            let firstEl = null;

            reqs.forEach(req => {
                const el = document.getElementById(req.id);
                if (!el) return;

                let ok = true;
                if (req.type === 'checkbox') {
                    ok = el.checked;
                } else if (el.tagName === 'SELECT') {
                    ok = el.value && el.value.trim() !== '' && !el.value.includes('-- Sila Pilih --');
                } else {
                    ok = el.value && el.value.trim().length > 0;
                }

                if (!ok) {
                    missing.push({ id: req.id, label: req.label, el: el });
                    if (!firstEl) firstEl = el;
                }
            });

            return {
                valid: missing.length === 0,
                missing: missing,
                missingLabels: missing.map(m => m.label),
                firstEl: firstEl
            };
        }

        // Semak adakah langkah sasaran boleh diakses (semua langkah sebelum mesti lengkap)
        function isStepAccessible(targetStep) {
            if (targetStep <= 1) return true;
            for (let s = 1; s < targetStep; s++) {
                const res = validateStep(s);
                if (!res.valid) return false;
            }
            return true;
        }

        // Beri garisan merah / penyerlah kepada ruangan yang masih kosong
        function highlightStepErrors(missingList) {
            missingList.forEach(m => {
                const el = m.el;
                if (!el) return;
                el.classList.add('border-red-500', 'bg-red-50/20', 'ring-2', 'ring-red-300');

                const removeErr = () => {
                    el.classList.remove('border-red-500', 'bg-red-50/20', 'ring-2', 'ring-red-300');
                    el.removeEventListener('input', removeErr);
                    el.removeEventListener('change', removeErr);
                    updateStepView(); // Kemaskini status tab terkunci secara masa nyata
                };
                el.addEventListener('input', removeErr);
                el.addEventListener('change', removeErr);
            });
        }

        // Paparkan notifikasi amaran apabila pengguna cuba melompat langkah yang belum lengkap
        function showStepIncompleteAlert(failedStep, missingLabels, targetStep) {
            const alertBox = document.getElementById('stepValidationAlert');
            const titleEl = document.getElementById('valAlertTitle');
            const descEl = document.getElementById('valAlertDesc');
            const listEl = document.getElementById('valAlertMissingList');

            const floatingBox = document.getElementById('floatingValidationToast');
            const toastTitle = document.getElementById('toastValTitle');
            const toastMsg = document.getElementById('toastValMsg');

            const stepName = stepTitles[failedStep] || `Langkah ${failedStep}`;
            const targetName = stepTitles[targetStep] || `Langkah ${targetStep}`;

            const titleText = `Langkah ${failedStep} (${stepName}) Belum Lengkap!`;
            const descText = (failedStep === targetStep - 1)
                ? `Sila lengkapkan semua ruangan mandatori bertanda (*) dalam Langkah ${failedStep} (${stepName}) sebelum beralih ke Langkah ${targetStep} (${targetName}).`
                : `Anda perlu melengkapkan maklumat dalam Langkah ${failedStep} (${stepName}) terlebih dahulu sebelum dibenarkan membuka Langkah ${targetStep} (${targetName}).`;

            if (titleEl) titleEl.textContent = titleText;
            if (descEl) descEl.textContent = descText;

            if (listEl) {
                listEl.innerHTML = missingLabels.slice(0, 10).map(lbl => 
                    `<span class="bg-red-100 text-red-800 border border-red-200 text-[10px] font-bold px-2 py-0.5 rounded-md flex items-center gap-1 shadow-2xs">
                        <i class="fa-solid fa-asterisk text-[8px] text-red-600"></i> ${lbl}
                    </span>`
                ).join('') + (missingLabels.length > 10 ? `<span class="text-[10px] text-red-700 font-bold self-center">+ ${missingLabels.length - 10} lagi ruangan</span>` : '');
            }

            if (alertBox) {
                alertBox.classList.remove('hidden');
                alertBox.classList.add('flex');
            }

            // Papar toast terapung
            if (toastTitle) toastTitle.textContent = `Langkah ${failedStep} Perlu Dilengkapkan`;
            if (toastMsg) toastMsg.textContent = `${missingLabels.length} ruangan mandatori masih kosong sebelum boleh ke Langkah ${targetStep}.`;
            if (floatingBox) {
                floatingBox.classList.remove('hidden');
            }
        }

        function closeStepValidationAlert() {
            const alertBox = document.getElementById('stepValidationAlert');
            if (alertBox) {
                alertBox.classList.add('hidden');
                alertBox.classList.remove('flex');
            }
        }

        function closeFloatingToast() {
            const floatingBox = document.getElementById('floatingValidationToast');
            if (floatingBox) floatingBox.classList.add('hidden');
        }

        function focusFirstInvalid() {
            if (lastFirstInvalidEl) {
                lastFirstInvalidEl.scrollIntoView({ behavior: 'smooth', block: 'center' });
                try { lastFirstInvalidEl.focus(); } catch(e){}
            }
        }

        // ==========================================================
        // PANDU ARAH LANGKAH (ENFORCED STEP NAVIGATION)
        // ==========================================================
        function goToStep(targetStep) {
            if (targetStep < 1 || targetStep > totalSteps) return;

            // Navigasi ke belakang (semak semula): Sentiasa dibenarkan
            if (targetStep <= currentStep) {
                closeStepValidationAlert();
                closeFloatingToast();
                currentStep = targetStep;
                updateStepView();
                window.scrollTo({ top: 0, behavior: 'smooth' });
                return;
            }

            // Navigasi ke hadapan: WAJIB lengkapkan setiap langkah terdahulu secara berturutan
            for (let s = currentStep; s < targetStep; s++) {
                const val = validateStep(s);
                if (!val.valid) {
                    lastFirstInvalidEl = val.firstEl;
                    currentStep = s; // Kekalkan pada langkah yang belum lengkap
                    updateStepView();
                    highlightStepErrors(val.missing);
                    showStepIncompleteAlert(s, val.missingLabels, targetStep);

                    if (val.firstEl) {
                        val.firstEl.scrollIntoView({ behavior: 'smooth', block: 'center' });
                        try { val.firstEl.focus(); } catch(e){}
                    }
                    return;
                }
            }

            // Semua langkah terdahulu telah disahkan lengkap! Beralih ke langkah sasaran
            closeStepValidationAlert();
            closeFloatingToast();
            currentStep = targetStep;
            updateStepView();
            window.scrollTo({ top: 0, behavior: 'smooth' });
        }

        function nextStep() {
            if (currentStep < totalSteps) {
                goToStep(currentStep + 1);
            }
        }

        function prevStep() {
            if (currentStep > 1) {
                goToStep(currentStep - 1);
            }
        }

        function updateStepView() {
            // Sembunyikan semua kandungan borang dan panel sisi
            for (let i = 1; i <= totalSteps; i++) {
                const content = document.getElementById(`stepContent-${i}`);
                const side = document.getElementById(`sideContent-${i}`);
                if (content) content.classList.add('hidden');
                if (side) side.classList.add('hidden');

                // Kemaskini gaya Navigasi Langkah Atas (Stepper Header)
                const tab = document.getElementById(`stepTab-${i}`);
                const icon = document.getElementById(`stepIcon-${i}`);
                const status = document.getElementById(`stepStatus-${i}`);
                const line = document.getElementById(`stepLine-${i}`);

                if (tab && icon && status) {
                    if (i < currentStep) {
                        // Langkah yang telah diselesaikan (Hijau SELESAI)
                        tab.className = 'step-btn flex-1 p-2.5 rounded-2xl flex items-center gap-3 transition border border-emerald-300 bg-emerald-50/70 text-left text-emerald-950 shadow-2xs hover:bg-emerald-100/60 cursor-pointer';
                        icon.className = 'w-8 h-8 rounded-full bg-emerald-600 text-white font-extrabold flex items-center justify-center shrink-0 text-xs shadow-xs';
                        icon.innerHTML = '<i class="fa-solid fa-check text-xs"></i>';
                        status.textContent = `LANGKAH ${i} (SELESAI)`;
                        status.className = 'text-[10px] font-extrabold tracking-wider uppercase block text-emerald-700';
                        tab.title = `Langkah ${i} (${stepTitles[i]}) telah selesai. Klik untuk semak semula.`;
                        if (line) line.className = 'w-4 h-0.5 bg-emerald-400 shrink-0';
                    } else if (i === currentStep) {
                        // Langkah semasa sedang aktif (Biru Gelap SEMASA)
                        tab.className = 'step-btn flex-1 p-2.5 rounded-2xl flex items-center gap-3 transition border text-left bg-blue-50/90 border-blue-600 text-blue-950 shadow-2xs ring-2 ring-blue-500/20';
                        icon.className = 'w-8 h-8 rounded-full bg-[#0f172a] text-white font-extrabold flex items-center justify-center shrink-0 text-xs shadow-xs';
                        icon.textContent = i;
                        status.textContent = `LANGKAH ${i} (SEMASA)`;
                        status.className = 'text-[10px] font-extrabold tracking-wider uppercase block text-blue-700';
                        tab.title = `Langkah ${i} (${stepTitles[i]}) - Sedang Diisi`;
                        if (line) line.className = 'w-4 h-0.5 bg-slate-200 shrink-0';
                    } else {
                        // Langkah masa hadapan (Semak keterbukaan / terkunci)
                        const accessible = isStepAccessible(i);
                        if (accessible) {
                            tab.className = 'step-btn flex-1 p-2.5 rounded-2xl flex items-center gap-3 transition border border-slate-200 hover:border-slate-300 hover:bg-slate-50 text-left text-slate-700 cursor-pointer';
                            icon.className = 'w-8 h-8 rounded-full bg-slate-200 text-slate-700 font-extrabold flex items-center justify-center shrink-0 text-xs';
                            icon.textContent = i;
                            status.textContent = `LANGKAH ${i}`;
                            status.className = 'text-[10px] font-extrabold tracking-wider uppercase block text-slate-400';
                            tab.title = `Langkah ${i} (${stepTitles[i]}) sedia untuk diisi.`;
                        } else {
                            tab.className = 'step-btn flex-1 p-2.5 rounded-2xl flex items-center gap-3 transition border border-slate-200/60 bg-slate-50/50 text-left text-slate-400 opacity-60 cursor-not-allowed';
                            icon.className = 'w-8 h-8 rounded-full bg-slate-200/80 text-slate-400 font-extrabold flex items-center justify-center shrink-0 text-xs';
                            icon.innerHTML = '<i class="fa-solid fa-lock text-[10px] text-slate-400"></i>';
                            status.textContent = `LANGKAH ${i} (TERKUNCI)`;
                            status.className = 'text-[10px] font-extrabold tracking-wider uppercase block text-slate-400';
                            tab.title = `Langkah ${i} (${stepTitles[i]}) terkunci. Lengkapkan Langkah ${i - 1} terlebih dahulu.`;
                        }
                        if (line) line.className = 'w-4 h-0.5 bg-slate-200 shrink-0';
                    }
                }
            }

            // Paparkan kandungan langkah semasa & panel ringkasan sisi
            const activeContent = document.getElementById(`stepContent-${currentStep}`);
            const activeSide = document.getElementById(`sideContent-${currentStep}`);
            if (activeContent) activeContent.classList.remove('hidden');
            if (activeSide) activeSide.classList.remove('hidden');

            // Kemaskini butang pandu arah di bahagian bawah (Footer Navigation)
            const btnBack = document.getElementById('btnBackStep');
            const btnBackText = document.getElementById('btnBackText');
            const btnNext = document.getElementById('btnNextStep');
            const btnNextText = document.getElementById('btnNextText');
            const btnPrint = document.getElementById('btnPrintDraft');
            const btnSubmit = document.getElementById('btnFinalSubmit');
            const btnFooterPay = document.getElementById('btnFooterPay');

            if (currentStep === 1) {
                btnBack.classList.add('hidden');
            } else {
                btnBack.classList.remove('hidden');
                btnBackText.textContent = `Kembali ke Langkah ${currentStep - 1}`;
            }

            if (currentStep === 5) {
                btnNext.classList.remove('hidden');
                btnNextText.textContent = `Seterusnya: Langkah 6 (Pembayaran Fi)`;
                btnPrint.classList.remove('hidden');
                btnSubmit.classList.add('hidden');
                if (btnFooterPay) btnFooterPay.classList.add('hidden');
                initStep5Docs();
            } else if (currentStep === 6) {
                btnNext.classList.add('hidden');
                btnPrint.classList.add('hidden');
                btnSubmit.classList.add('hidden');
                if (btnFooterPay) btnFooterPay.classList.remove('hidden');
            } else {
                btnNext.classList.remove('hidden');
                btnNextText.textContent = `Seterusnya: Langkah ${currentStep + 1} (${stepTitles[currentStep + 1]})`;
                btnPrint.classList.add('hidden');
                btnSubmit.classList.add('hidden');
                if (btnFooterPay) btnFooterPay.classList.add('hidden');
            }
        }

        // ==========================================================
        // LANGKAH 6: PEMBAYARAN FI & PROSES TRANSAKSI
        // ==========================================================
        let hasSmartCard = true;
        let selectedPayMethod = 'FPX';
        let selectedBankName = 'Maybank2u';

        function toggleSmartCard(isChecked) {
            hasSmartCard = isChecked;
            const subtotalCard = document.getElementById('lblSubtotalCard');
            const grandTotal = document.getElementById('lblGrandTotal');
            const sideTotal = document.getElementById('sideSummaryTotal');
            const payBtnText = document.getElementById('btnPayNowText');
            const footerPayBtnText = document.getElementById('btnFooterPayText');
            const badgeCardStatus = document.getElementById('badgeCardStatus');

            if (isChecked) {
                if (subtotalCard) subtotalCard.textContent = 'RM 40.00';
                if (grandTotal) grandTotal.textContent = 'RM 70.00';
                if (sideTotal) sideTotal.textContent = 'RM 70.00';
                if (payBtnText) payBtnText.textContent = 'Bayar Sekarang & Jana Resit (RM 70.00)';
                if (footerPayBtnText) footerPayBtnText.textContent = 'Bayar Sekarang & Jana Resit (RM 70.00)';
                if (badgeCardStatus) {
                    badgeCardStatus.textContent = 'Pilihan Terpilih';
                    badgeCardStatus.className = 'bg-slate-100 text-slate-700 text-[10px] font-extrabold px-2.5 py-0.5 rounded-full';
                }
            } else {
                if (subtotalCard) subtotalCard.textContent = 'RM 0.00 (Tidak Dipilih)';
                if (grandTotal) grandTotal.textContent = 'RM 30.00';
                if (sideTotal) sideTotal.textContent = 'RM 30.00';
                if (payBtnText) payBtnText.textContent = 'Bayar Sekarang & Jana Resit (RM 30.00)';
                if (footerPayBtnText) footerPayBtnText.textContent = 'Bayar Sekarang & Jana Resit (RM 30.00)';
                if (badgeCardStatus) {
                    badgeCardStatus.textContent = 'Dikecualikan';
                    badgeCardStatus.className = 'bg-slate-50 text-slate-400 text-[10px] font-extrabold px-2.5 py-0.5 rounded-full';
                }
            }
        }

        function selectPaymentMethod(method) {
            selectedPayMethod = method;
            const cardFPX = document.getElementById('cardOptFPX');
            const cardCARD = document.getElementById('cardOptCard');
            const cardQR = document.getElementById('cardOptQR');
            const boxFPX = document.getElementById('boxFPXBank');
            const boxCard = document.getElementById('boxCardInput');
            const boxQR = document.getElementById('boxQROutput');
            const sideKaedah = document.getElementById('sideSummaryKaedah');

            [cardFPX, cardCARD, cardQR].forEach(c => {
                if (c) {
                    c.classList.remove('border-2', 'border-blue-600', 'bg-blue-50/40');
                    c.classList.add('border-slate-200', 'bg-white');
                }
            });

            if (boxFPX) boxFPX.classList.add('hidden');
            if (boxCard) boxCard.classList.add('hidden');
            if (boxQR) boxQR.classList.add('hidden');

            if (method === 'FPX') {
                if (cardFPX) {
                    cardFPX.classList.add('border-2', 'border-blue-600', 'bg-blue-50/40');
                    cardFPX.classList.remove('border-slate-200', 'bg-white');
                }
                if (boxFPX) boxFPX.classList.remove('hidden');
                if (sideKaedah) sideKaedah.textContent = 'FPX - Perbankan Internet';
            } else if (method === 'CARD') {
                if (cardCARD) {
                    cardCARD.classList.add('border-2', 'border-blue-600', 'bg-blue-50/40');
                    cardCARD.classList.remove('border-slate-200', 'bg-white');
                }
                if (boxCard) boxCard.classList.remove('hidden');
                if (sideKaedah) sideKaedah.textContent = 'Kad Debit/Kredit';
            } else if (method === 'QR') {
                if (cardQR) {
                    cardQR.classList.add('border-2', 'border-blue-600', 'bg-blue-50/40');
                    cardQR.classList.remove('border-slate-200', 'bg-white');
                }
                if (boxQR) boxQR.classList.remove('hidden');
                if (sideKaedah) sideKaedah.textContent = 'DuitNow QR';
            }
        }

        function updateSelectedBank(bankName) {
            selectedBankName = bankName;
            const sideBank = document.getElementById('sideSummaryBank');
            if (sideBank) sideBank.textContent = bankName;
        }

        function quickSelectBank(bankName) {
            const selectEl = document.getElementById('selectBank');
            if (selectEl) {
                for (let i = 0; i < selectEl.options.length; i++) {
                    if (selectEl.options[i].value === bankName) {
                        selectEl.selectedIndex = i;
                        break;
                    }
                }
            }
            updateSelectedBank(bankName);
        }

        // Kumpul semua medan borang dari Langkah 1 hingga 6 untuk disegerakkan ke Database & Sesi
        function kumpulDataBorang(action = 'save_draft') {
            const fd = new FormData();
            fd.append('action', action);
            fd.append('is_ajax', '1');

            const headerRef = document.getElementById('headerRefNo') || document.getElementById('headerRefNumber');
            const hiddenRef = document.getElementById('input_ref_no');
            const cleanRef = headerRef ? headerRef.textContent.replace('NO. RUJUKAN:', '').trim() : (hiddenRef ? hiddenRef.value.trim() : '');
            fd.append('ref_no', cleanRef && cleanRef !== '-' ? cleanRef : '');

            // Kumpul semua input, select, textarea
            document.querySelectorAll('input, select, textarea').forEach(el => {
                if (!el.name) return;
                if (el.type === 'radio' || el.type === 'checkbox') {
                    if (el.checked) fd.append(el.name, el.value);
                } else {
                    fd.append(el.name, el.value);
                }
            });

            return fd;
        }

        function prosesBayaran() {
            const agree1 = document.getElementById('chkAgreePay1');
            const agree2 = document.getElementById('chkAgreePay2');
            if ((agree1 && !agree1.checked) || (agree2 && !agree2.checked)) {
                alert('Sila tandakan kedua-dua perakuan integriti dan pengesahan pembayaran sebelum meneruskan.');
                return;
            }

            // Open Processing Modal
            const modalProcess = document.getElementById('modalProsesBayaran');
            if (modalProcess) modalProcess.classList.remove('hidden');

            // Gather all form fields across Step 1 to 6 to save into Database
            const fd = kumpulDataBorang('save_full_application');
            fd.append('pay_method', selectedPayMethod || 'FPX');
            fd.append('pay_bank', selectedBankName || 'Maybank2u');
            fd.append('smart_card', hasSmartCard ? '1' : '0');

            fetch('applicationForm.php', {
                method: 'POST',
                body: fd
            })
            .then(res => res.json())
            .then(data => {
                setTimeout(() => {
                    if (modalProcess) modalProcess.classList.add('hidden');
                    const totalAmount = hasSmartCard ? 'RM 70.00' : 'RM 30.00';
                    const elReceiptTotal = document.getElementById('receiptTotalAmount');
                    const elReceiptMethod = document.getElementById('receiptPaymentMethod');
                    if (elReceiptTotal) elReceiptTotal.textContent = totalAmount;
                    if (elReceiptMethod) {
                        elReceiptMethod.textContent = selectedPayMethod === 'FPX' ? `FPX - ${selectedBankName}` : (selectedPayMethod === 'CARD' ? 'Kad Debit/Kredit' : 'DuitNow QR');
                    }
                    
                    const cardRow = document.getElementById('receiptCardRow');
                    if (cardRow) {
                        if (hasSmartCard) cardRow.classList.remove('hidden');
                        else cardRow.classList.add('hidden');
                    }

                    const modalReceipt = document.getElementById('modalResitKew38');
                    if (modalReceipt) modalReceipt.classList.remove('hidden');
                }, 1000);
            })
            .catch(err => {
                console.warn('DB save notice:', err);
                setTimeout(() => {
                    if (modalProcess) modalProcess.classList.add('hidden');
                    const modalReceipt = document.getElementById('modalResitKew38');
                    if (modalReceipt) modalReceipt.classList.remove('hidden');
                }, 1000);
            });
        }

        // Simpan Draf Manual (Disegerakkan terus ke Pangkalan Data MySQL & Sesi Papan Pemuka)
        function simpanDrafManual() {
            const toast = document.getElementById('draftSaveToast');
            const msg = document.getElementById('draftSaveMsg');
            const fd = kumpulDataBorang('save_draft');

            fetch('applicationForm.php', {
                method: 'POST',
                body: fd
            })
            .then(r => r.json())
            .then(data => {
                const ref = data.ref_no || '';
                msg.textContent = `Draf permohonan ${ref ? '[' + ref + '] ' : ''}Langkah ${currentStep} (${stepTitles[currentStep]}) berjaya disimpan dan disegerakkan ke Papan Pemuka pada ${new Date().toLocaleTimeString('ms-MY')}!`;
                toast.classList.remove('hidden');
                setTimeout(() => {
                    toast.classList.add('hidden');
                }, 4000);
            })
            .catch(err => {
                msg.textContent = `Draf permohonan Langkah ${currentStep} (${stepTitles[currentStep]}) disimpan pada ${new Date().toLocaleTimeString('ms-MY')}!`;
                toast.classList.remove('hidden');
                setTimeout(() => {
                    toast.classList.add('hidden');
                }, 4000);
            });
        }

        // Hantar Permohonan (Disegerakkan terus ke Pangkalan Data & Kemaskini Papan Pemuka)
        function hantarPermohonan() {
            const fd = kumpulDataBorang('save_full_application');
            const headerRef = document.getElementById('headerRefNo') || document.getElementById('headerRefNumber');
            const hiddenRef = document.getElementById('input_ref_no');
            const currentRef = headerRef ? headerRef.textContent.replace('NO. RUJUKAN:', '').trim() : (hiddenRef ? hiddenRef.value.trim() : 'MNK-2026-45835');

            fetch('applicationForm.php', {
                method: 'POST',
                body: fd
            })
            .then(r => r.json())
            .then(data => {
                const ref = data.ref_no || currentRef;
                const deptLabel = <?= json_encode($step5OfficerLelaki['dept'] ?? ('Jabatan Agama Islam ' . $groom_state)) ?>;
                alert(`Permohonan ${ref} telah berjaya dihantar ke ${deptLabel}. Sila tunggu semakan dan pengesahan No. Kad Pengenalan daripada Pegawai Pemeriksa.`);
                window.location.href = 'applicantDashboard.php?status=submitted';
            })
            .catch(() => {
                const deptLabel = <?= json_encode($step5OfficerLelaki['dept'] ?? ('Jabatan Agama Islam ' . $groom_state)) ?>;
                alert(`Permohonan ${currentRef} telah berjaya dihantar ke ${deptLabel}. Sila tunggu semakan dan pengesahan No. Kad Pengenalan daripada Pegawai Pemeriksa.`);
                window.location.href = 'applicantDashboard.php?status=submitted';
            });
        }

        // Salin Alamat Tetap ke Alamat Semasa Groom
        function salinAlamatTetapGroom() {
            const chk = document.getElementById('groom_same_addr');
            if (chk.checked) {
                document.getElementById('groom_stay_addr_1').value = document.getElementById('groom_addr_1').value;
                document.getElementById('groom_stay_addr_2').value = document.getElementById('groom_addr_2').value;
                document.getElementById('groom_stay_addr_3').value = document.getElementById('groom_addr_3').value;
                document.getElementById('groom_stay_country').value = document.getElementById('groom_country').value;
                document.getElementById('groom_stay_state').value = document.getElementById('groom_state').value;
                document.getElementById('groom_stay_city').value = document.getElementById('groom_city').value;
                document.getElementById('groom_stay_district').value = document.getElementById('groom_district').value;
                document.getElementById('groom_stay_postcode').value = document.getElementById('groom_postcode').value;
            } else {
                document.getElementById('groom_stay_addr_1').value = '';
                document.getElementById('groom_stay_addr_2').value = '';
                document.getElementById('groom_stay_addr_3').value = '';
                document.getElementById('groom_stay_country').selectedIndex = 0;
                document.getElementById('groom_stay_state').selectedIndex = 0;
                document.getElementById('groom_stay_city').value = '';
                document.getElementById('groom_stay_district').selectedIndex = 0;
                document.getElementById('groom_stay_postcode').value = '';
            }
        }

        // Salin Alamat Tetap ke Alamat Semasa Bride
        function salinAlamatTetapBride() {
            const chk = document.getElementById('bride_same_addr');
            if (chk.checked) {
                document.getElementById('bride_stay_addr_1').value = document.getElementById('bride_addr_1').value;
                document.getElementById('bride_stay_addr_2').value = document.getElementById('bride_addr_2').value;
                document.getElementById('bride_stay_addr_3').value = document.getElementById('bride_addr_3').value;
                document.getElementById('bride_stay_country').value = document.getElementById('bride_country').value;
                document.getElementById('bride_stay_state').value = document.getElementById('bride_state').value;
                document.getElementById('bride_stay_city').value = document.getElementById('bride_city').value;
                document.getElementById('bride_stay_district').value = document.getElementById('bride_district').value;
                document.getElementById('bride_stay_postcode').value = document.getElementById('bride_postcode').value;
            } else {
                document.getElementById('bride_stay_addr_1').value = '';
                document.getElementById('bride_stay_addr_2').value = '';
                document.getElementById('bride_stay_addr_3').value = '';
                document.getElementById('bride_stay_country').selectedIndex = 0;
                document.getElementById('bride_stay_state').selectedIndex = 0;
                document.getElementById('bride_stay_city').value = '';
                document.getElementById('bride_stay_district').selectedIndex = 0;
                document.getElementById('bride_stay_postcode').value = '';
            }
        }

        // Salin Alamat Tempat Tinggal Wali
        function salinAlamatTetapWali() {
            const chk = document.getElementById('wali_same_addr');
            if (chk.checked) {
                document.getElementById('wali_addr_1').value = document.getElementById('bride_addr_1').value || 'PD 651, LORONG 7';
                document.getElementById('wali_addr_2').value = document.getElementById('bride_addr_2').value || 'TAMAN SEBANG MUTIARA';
                document.getElementById('wali_country').value = 'MALAYSIA';
                document.getElementById('wali_state').value = 'MELAKA';
                document.getElementById('wali_city').value = document.getElementById('bride_city').value || 'ALOR GAJAH';
                document.getElementById('wali_postcode').value = document.getElementById('bride_postcode').value || '78000';
            } else {
                document.getElementById('wali_addr_1').value = '';
                document.getElementById('wali_addr_2').value = '';
                document.getElementById('wali_country').selectedIndex = 0;
                document.getElementById('wali_state').selectedIndex = 0;
                document.getElementById('wali_city').value = '';
                document.getElementById('wali_postcode').value = '';
            }
        }

        // Dynamic Summary updater
        function updateSummary() {
            const groomName = document.getElementById('groom_name').value.trim();
            const groomIc = document.getElementById('groom_ic').value.trim();
            const groomJob = document.getElementById('groom_job_title').value.trim();
            const brideName = document.getElementById('bride_name').value.trim();
            const brideIc = document.getElementById('bride_ic').value.trim();
            const brideJob = document.getElementById('bride_job_title').value.trim();
            const waliName = document.getElementById('wali_name').value.trim();
            const waliIc = document.getElementById('wali_ic').value.trim();
            const nikahDate = document.getElementById('marriage_date').value.trim();
            const maharVal = document.getElementById('mahar_val').value.trim();

            if (groomName) {
                document.getElementById('sideGroomName').textContent = groomName;
                document.getElementById('sideGroomAvatar').textContent = groomName.substring(0, 2).toUpperCase();
                if (document.getElementById('sidebarUserLabel')) document.getElementById('sidebarUserLabel').textContent = groomName;
                if (document.getElementById('sidebarUserAvatar')) document.getElementById('sidebarUserAvatar').textContent = groomName.substring(0, 2).toUpperCase();
                if (document.getElementById('headerUserName')) document.getElementById('headerUserName').textContent = groomName;
                document.getElementById('sideFinalGroom').textContent = groomName;
                document.getElementById('docGroomLabel').textContent = `${groomName} (${groomIc || 'IC Belum Diisi'})`;
                document.getElementById('modalPdfGroom').textContent = `${groomName} (${groomIc || '-'})`;
            } else {
                document.getElementById('sideGroomName').textContent = '[Belum Diisi]';
                document.getElementById('sideGroomAvatar').textContent = '--';
                if (document.getElementById('sidebarUserLabel')) document.getElementById('sidebarUserLabel').textContent = '-';
                if (document.getElementById('sidebarUserAvatar')) document.getElementById('sidebarUserAvatar').textContent = '--';
                if (document.getElementById('headerUserName')) document.getElementById('headerUserName').textContent = '-';
                document.getElementById('sideFinalGroom').textContent = '[Belum Diisi]';
                document.getElementById('docGroomLabel').textContent = 'Sila lengkapkan maklumat di Langkah 1';
                document.getElementById('modalPdfGroom').textContent = 'BELUM DIISI';
            }

            document.getElementById('sideGroomIc').textContent = groomIc || '-';
            if (document.getElementById('sidebarIcLabel')) document.getElementById('sidebarIcLabel').textContent = groomIc || '-';
            document.getElementById('sideGroomJob').textContent = groomJob || '-';

            if (brideName) {
                document.getElementById('sideBrideName').textContent = brideName;
                document.getElementById('sideBrideAvatar').textContent = brideName.substring(0, 2).toUpperCase();
                document.getElementById('sideFinalBride').textContent = brideName;
                document.getElementById('docBrideLabel').textContent = `${brideName} (${brideIc || 'IC Belum Diisi'})`;
                document.getElementById('modalPdfBride').textContent = `${brideName} (${brideIc || '-'})`;
            } else {
                document.getElementById('sideBrideName').textContent = '[Belum Diisi]';
                document.getElementById('sideBrideAvatar').textContent = '--';
                document.getElementById('sideFinalBride').textContent = '[Belum Diisi]';
                document.getElementById('docBrideLabel').textContent = 'Sila lengkapkan maklumat di Langkah 2';
                document.getElementById('modalPdfBride').textContent = 'BELUM DIISI';
            }

            document.getElementById('sideBrideIc').textContent = brideIc || '-';
            document.getElementById('sideBrideJob').textContent = brideJob || '-';

            if (waliName) {
                document.getElementById('sideWaliName').textContent = waliName;
                document.getElementById('sideFinalWali').textContent = waliName;
                document.getElementById('docWaliLabel').textContent = `${waliName} (${waliIc || 'IC Belum Diisi'})`;
                document.getElementById('modalPdfWali').textContent = `${waliName} (${waliIc || '-'})`;
            } else {
                document.getElementById('sideWaliName').textContent = '[Belum Diisi]';
                document.getElementById('sideFinalWali').textContent = '[Belum Diisi]';
                document.getElementById('docWaliLabel').textContent = 'Sila lengkapkan maklumat di Langkah 3';
                document.getElementById('modalPdfWali').textContent = 'BELUM DIISI';
            }
            document.getElementById('sideWaliIc').textContent = waliIc || '-';

            document.getElementById('sideNikahDate').textContent = nikahDate || '-';
            document.getElementById('modalPdfDate').textContent = nikahDate || 'BELUM DIISI';
            document.getElementById('sideMaharVal').textContent = maharVal || '-';
        }

        // KOSONGKAN SEMUA DATA DALAM BORANG (Make All Data Blank)
        function kosongkanBorang() {
            // Text and tel and email inputs
            document.querySelectorAll('input[type="text"], input[type="email"], input[type="tel"]').forEach(input => {
                input.value = '';
            });

            // Radio and checkboxes
            document.querySelectorAll('input[type="radio"], input[type="checkbox"]').forEach(input => {
                input.checked = false;
            });

            // Select dropdowns
            document.querySelectorAll('select').forEach(sel => {
                sel.selectedIndex = 0;
            });

            // Clear uploaded docs from storage
            try {
                localStorage.removeItem('mynikah_uploaded_docs');
            } catch(e) {}
            if (typeof renderStep5Docs === 'function') {
                renderStep5Docs();
            }

            // Reset header display
            const headerRef = document.getElementById('headerRefNo');
            if (headerRef) headerRef.textContent = '-';
            const topJuris = document.getElementById('topJurisdiction');
            if (topJuris) topJuris.textContent = 'Pilih Negeri';
            const topKar = document.getElementById('topKariah');
            if (topKar) topKar.textContent = 'Kariah: Belum Ditetapkan';

            updateSummary();
            closeStepValidationAlert();
            closeFloatingToast();
            document.querySelectorAll('.border-red-500').forEach(el => {
                el.classList.remove('border-red-500', 'bg-red-50/20', 'ring-2', 'ring-red-300');
            });
            currentStep = 1;
            updateStepView();
            alert('Semua ruangan borang telah dikosongkan!');
        }

        // ISI DATA CONTOH (Adlii & Farizah)
        function isiDataContoh() {
            // Step 1: Groom
            document.getElementById('groom_ic').value = '020725040041';
            document.getElementById('groom_name').value = 'MUHAMMAD ADLII BIN MOHD NIZAM';
            document.getElementById('groom_dob').value = '25/07/2002';
            document.getElementById('groom_pob').value = 'MELAKA';
            document.getElementById('groom_age').value = '24 Tahun 3 Bulan 16 Hari';
            document.getElementById('groom_race').value = 'MELAYU';
            document.getElementById('groom_email').value = 'adliinizam77@gmail.com';
            document.getElementById('groom_phone').value = '0122403473';
            document.getElementById('groom_warga_1').checked = true;
            document.getElementById('groom_oku_2').checked = true;
            document.getElementById('groom_marital').value = 'TERUNA';
            document.getElementById('groom_education').value = 'DIPLOMA';
            document.getElementById('groom_mualaf_2').checked = true;
            document.getElementById('groom_religious_edu').value = 'DIPLOMA';

            document.getElementById('groom_addr_1').value = 'NO. 13, JALAN DR 8';
            document.getElementById('groom_addr_2').value = 'TAMAN DELIMA RAYA';
            document.getElementById('groom_country').value = 'MALAYSIA';
            document.getElementById('groom_state').value = 'MELAKA';
            document.getElementById('groom_city').value = 'BUKIT BARU';
            document.getElementById('groom_district').value = 'MELAKA TENGAH';
            document.getElementById('groom_postcode').value = '75150';

            document.getElementById('groom_same_addr').checked = true;
            salinAlamatTetapGroom();
            document.getElementById('groom_kariah').value = 'MASJID BUKIT BARU';
            document.getElementById('groom_parlimen').value = 'HANG TUAH JAYA';
            document.getElementById('groom_dun').value = 'BUKIT KATIL';

            document.getElementById('groom_job_type').value = 'SWASTA';
            document.getElementById('groom_job_title').value = 'JURUJUAL KERETA';
            document.getElementById('groom_income').value = '3,000.00';
            document.getElementById('groom_work_addr_1').value = 'CARRO (FORMERLY MYTUKAR) SEREMBAN - RETAIL EXPERIENCE & SERVICE CENTRE';
            document.getElementById('groom_work_addr_2').value = '340, JLN HARUAN 2, OAKLAND INDUSTRI PARK, 70300 SEREMBAN, NEGERI SEMBILAN';
            document.getElementById('groom_work_country').value = 'MALAYSIA';
            document.getElementById('groom_work_state').value = 'NEGERI SEMBILAN';
            document.getElementById('groom_work_city').value = 'SEREMBAN';
            document.getElementById('groom_work_postcode').value = '70300';
            document.getElementById('groom_work_phone').value = '016-299 6736';

            // Step 2: Bride
            document.getElementById('bride_ic').value = '021128012012';
            document.getElementById('bride_name').value = 'NUR FARIZAH NATASYA BINTI HAMZAH';
            document.getElementById('bride_dob').value = '28/11/2002';
            document.getElementById('bride_pob').value = 'JOHOR';
            document.getElementById('bride_age').value = '23 Tahun 11 Bulan 13 Hari';
            document.getElementById('bride_race').value = 'MELAYU';
            document.getElementById('bride_email').value = 'natasya.farizah@gmail.com';
            document.getElementById('bride_phone').value = '0176153473';
            document.getElementById('bride_warga_1').checked = true;
            document.getElementById('bride_oku_2').checked = true;
            document.getElementById('bride_marital').value = 'DARA';
            document.getElementById('bride_education').value = 'DIPLOMA';
            document.getElementById('bride_mualaf_2').checked = true;
            document.getElementById('bride_religious_edu').value = 'SEKOLAH MENENGAH AGAMA (SMA)';

            document.getElementById('bride_addr_1').value = 'PD 651, LORONG 7';
            document.getElementById('bride_addr_2').value = 'TAMAN SEBANG MUTIARA';
            document.getElementById('bride_country').value = 'MALAYSIA';
            document.getElementById('bride_state').value = 'MELAKA';
            document.getElementById('bride_city').value = 'ALOR GAJAH';
            document.getElementById('bride_district').value = 'ALOR GAJAH';
            document.getElementById('bride_postcode').value = '78000';

            document.getElementById('bride_same_addr').checked = true;
            salinAlamatTetapBride();
            document.getElementById('bride_kariah').value = 'MASJID PADANG SEBANG';
            document.getElementById('bride_parlimen').value = 'ALOR GAJAH';
            document.getElementById('bride_dun').value = 'GADEK';

            document.getElementById('bride_job_type').value = 'SWASTA';
            document.getElementById('bride_job_title').value = 'JURURAWAT';
            document.getElementById('bride_income').value = '2,300.00';
            document.getElementById('bride_work_addr_1').value = 'BAGAN SPECIALIST CENTRE';
            document.getElementById('bride_work_addr_2').value = 'JALAN BAGAN 1, TAMAN BAGAN';
            document.getElementById('bride_work_country').value = 'MALAYSIA';
            document.getElementById('bride_work_state').value = 'PULAU PINANG';
            document.getElementById('bride_work_city').value = 'BUTTERWORTH';
            document.getElementById('bride_work_postcode').value = '13400';
            document.getElementById('bride_work_phone').value = '04-371 0000';

            // Step 3: Wali
            document.getElementById('wali_relation').value = 'BAPA KANDUNG';
            document.getElementById('wali_parents_marriage_date').value = '20/08/1994';
            document.getElementById('wali_ic_type').value = 'No. Kad Pengenalan (Baru)';
            document.getElementById('wali_ic').value = '680711045283';
            document.getElementById('wali_name').value = 'HAMZAH BIN JABAR';
            document.getElementById('wali_dob').value = '11/07/1968';
            document.getElementById('wali_citizenship').value = 'MALAYSIA';
            document.getElementById('wali_race').value = 'MELAYU';
            document.getElementById('wali_same_addr').checked = true;
            salinAlamatTetapWali();
            document.getElementById('wali_phone').value = '0172991784';
            document.getElementById('akad_method_1').checked = true;

            // Step 4: Kebenaran & Mahar
            document.getElementById('marriage_date').value = '04/04/2025';
            document.getElementById('marriage_country').value = 'MALAYSIA';
            document.getElementById('marriage_state').value = 'MELAKA';
            document.getElementById('marriage_venue_type').value = 'KEDIAMAN';
            document.getElementById('tempat_sama_p').checked = true;
            document.getElementById('marriage_venue_addr_1').value = 'PD651, LORONG 7,';
            document.getElementById('marriage_venue_addr_2').value = 'TAMAN SEBANG MUTIARA';
            document.getElementById('marriage_district').value = 'ALOR GAJAH';
            document.getElementById('marriage_city').value = 'MELAKA';
            document.getElementById('marriage_kariah').value = 'MASJID PADANG SEBANG';
            document.getElementById('marriage_postcode').value = '78000';

            document.getElementById('mahar_type').value = 'BARANGAN';
            document.getElementById('bayaran_tunai').checked = true;
            document.getElementById('mahar_val').value = '1 DINAR';
            document.getElementById('mahar_range').value = 'RM 1501.00 - RM 2000.00';
            document.getElementById('hantaran_other').value = 'HANTARAN';

            document.getElementById('hiv_date_groom').value = '22/01/2025';
            document.getElementById('hiv_date_bride').value = '22/01/2025';
            document.getElementById('hiv_result_groom').value = 'TIDAK REAKTIF';
            document.getElementById('hiv_result_bride').value = 'TIDAK REAKTIF';

            // Step 5: Perakuan & Simulasi Dokumen
            const cbPerakuan = document.getElementById('step5_perakuan');
            if (cbPerakuan) cbPerakuan.checked = true;
            if (typeof simulasiMuatNaikStep5 === 'function') simulasiMuatNaikStep5();

            document.querySelectorAll('.border-red-500').forEach(el => {
                el.classList.remove('border-red-500', 'bg-red-50/20', 'ring-2', 'ring-red-300');
            });
            closeStepValidationAlert();
            closeFloatingToast();
            updateSummary();
            updateStepView();
            alert('Data contoh (Muhammad Adlii & Nur Farizah Natasya) berjaya diisi ke dalam borang!');
        }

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

        // ==========================================================
        // STEP 5: DOKUMEN SOKONGAN BERASASKAN NEGERI CONTROLLER
        // ==========================================================
        const NEGERI_STEP5_CONFIG = {
            'sppim': {
                name: 'SPPIM (11 Negeri)',
                systemBadge: 'SPPIM (Melaka & 10 Negeri)',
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
                    { id: 'sppim_p_15', no: 15, title: 'DOKUMEN KEBENARAN BERKAHWIN DARI PASANGAN (BAGI PASANGAN BUKAN WARGANEGARA)', tag: 'Bukan Warganegara', desc: 'Pengesahan kedutaan dan Konsular Wisma Putra Kementerian Luar Negeri' },
                    { id: 'sppim_p_16', no: 16, title: 'BORANG WAKALAH WALI (JIKA WALI BERHASRAT UNTUK MEWAKILKAN KEPADA SESEORANG YANG LAIN SEBAGAI JURUNIKAH)', tag: 'Jika Berkenaan', desc: 'Surat wakalah wali rasmi jika akad diwakilkan' },
                    { id: 'sppim_p_17', no: 17, title: 'BORANG SUSUNAN TERTIB WALI (JIKA WALI BUKAN WALI MUJBIR NYATAKAN PADA KETERANGAN SAMA ADA TIADA ATAU TELAH MENINGGAL DUNIA)', tag: 'Jika Berkenaan', desc: 'Jadual susunan tertib wali mengikut hukum syarak' },
                    { id: 'sppim_p_18', no: 18, title: 'BORANG PENGESAHAN TANDATANGAN WALI', tag: 'Wajib', desc: 'Borang persetujuan dan pengesahan tandatangan wali di hadapan pendaftar kariah' },
                    { id: 'sppim_p_19', no: 19, title: 'PENGESAHAN TEMPAT TINGGAL JIKA ALAMAT DALAM KAD PENGENALAN BUKAN DARI DAERAH / NEGERI TEMPAT PERMOHONAN', tag: 'Bermastautin', desc: 'Surat pengesahan majikan / penghulu / bil utiliti' },
                    { id: 'sppim_p_20', no: 20, title: 'PERINTAH BERSALING DARI MAHKAMAH SYARIAH NEGERI TEMPAT BERKAHWIN SEKIRANYA PEMOHON MENDAPAT PERINTAH / PENGHAKIMAN DARIPADA NEGERI PEMOHON BAGI KES BAWAH UMUR / WALI ENGGAN / WALI HAKIM / WALI RAJA', tag: 'Jika Berkaitan', desc: 'Perintah timbal balik mahkamah syariah negeri tempat berkahwin' },
                    { id: 'sppim_p_21', no: 21, title: 'PEMAKLUMAN KEPUTUSAN UJIAN SARINGAN HIV JABATAN AGAMA ISLAM NEGERI', tag: 'Wajib', desc: 'Borang pemakluman HIV rasmi JAIM/JAIN' },
                    { id: 'sppim_p_22', no: 22, title: 'SIJIL NIKAH IBU BAPA WALI JIKA WALI SELAIN WALI MUJBIR DAN WALI SAUDARA SEIBU SEBAPA ATAU SEBAPA YANG AKAN MENJADI WALI YANG SAH BERDAFTAR DI MALAYSIA ATAU TELAH DISAHKAN OLEH PEJABAT KEDUTAAN NEGARANYA DI MALAYSIA', tag: 'Jika Berkenaan', desc: 'Bagi wali selain wali mujbir (cth: bapa saudara / datuk saudara)' }
                ]
            },
            'sarawak': {
                name: 'Sarawak (JAIS)',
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
            'sabah': {
                name: 'Sabah (JHEAINS)',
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
            'penang': {
                name: 'Pulau Pinang (JHEAIPP)',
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
            'pahang': {
                name: 'Pahang (JAIP)',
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
            'kelantan': {
                name: 'Kelantan (JAHEAIK)',
                systemBadge: 'Sistem Negeri: Kelantan (JAHEAIK)',
                negeriList: ['Kelantan'],
                hasGenderFilter: true,
                lelaki: [
                    { id: 'klt_l_1', no: 1, title: 'Salinan IC/passport pemohon lelaki yang disahkan', tag: 'Wajib', optional: false, desc: 'Salinan MyKad atau pasport pemohon lelaki yang telah disahkan' },
                    { id: 'klt_l_2', no: 2, title: 'Salinan IC/passport pemohon perempuan yang disahkan', tag: 'Wajib', optional: false, desc: 'Salinan MyKad atau pasport pemohon perempuan yang telah disahkan' },
                    { id: 'klt_l_3', no: 3, title: 'Salinan Sijil Kursus Pra-Perkahwinan', tag: 'Wajib', optional: false, desc: 'Sijil kursus pra-perkahwinan MBKPI yang diiktiraf JAHEAIK' },
                    { id: 'klt_l_4', no: 4, title: 'Laporan Ujian Saringan HIV', tag: 'Mandatori KKM', optional: false, desc: 'Keputusan ujian saringan HIV klinik kesihatan kerajaan' },
                    { id: 'klt_l_5', no: 5, title: 'Surat Perakuan Cerai — jika duda/janda', tag: 'Pilihan (Opsional)', optional: true, desc: 'Opsional: muat naik hanya jika berstatus duda atau janda' },
                    { id: 'klt_l_6', no: 6, title: 'Salinan kenyataan/kad pengislaman — jika mualaf', tag: 'Pilihan (Opsional)', optional: true, desc: 'Opsional: muat naik hanya jika saudara baharu / mualaf' },
                    { id: 'klt_l_7', no: 7, title: 'Kelulusan KAGAT — jika anggota tentera', tag: 'Pilihan (Opsional)', optional: true, desc: 'Opsional: muat naik hanya jika anggota Angkatan Tentera Malaysia (KAGAT)' },
                    { id: 'klt_l_8', no: 8, title: 'Kelulusan PDRM — jika anggota polis', tag: 'Pilihan (Opsional)', optional: true, desc: 'Opsional: muat naik hanya jika anggota Polis Diraja Malaysia (PDRM)' },
                    { id: 'klt_l_9', no: 9, title: 'Borang wakalah wali — jika wali tidak hadir', tag: 'Pilihan (Opsional)', optional: true, desc: 'Opsional: muat naik hanya jika wali tidak dapat hadir semasa akad nikah' },
                    { id: 'klt_l_10', no: 10, title: 'Salinan Surat Kematian — jika balu/duda kerana kematian pasangan', tag: 'Pilihan (Opsional)', optional: true, desc: 'Opsional: muat naik hanya jika balu atau duda akibat kematian pasangan' },
                    { id: 'klt_l_11', no: 11, title: 'Perintah Mahkamah — jika poligami', tag: 'Pilihan (Opsional)', optional: true, desc: 'Opsional: muat naik hanya bagi permohonan berpoligami' }
                ],
                perempuan: [
                    { id: 'klt_p_1', no: 1, title: 'Salinan IC/passport pemohon lelaki yang disahkan', tag: 'Wajib', optional: false, desc: 'Salinan MyKad atau pasport pemohon lelaki yang telah disahkan' },
                    { id: 'klt_p_2', no: 2, title: 'Salinan IC/passport pemohon perempuan yang disahkan', tag: 'Wajib', optional: false, desc: 'Salinan MyKad atau pasport pemohon perempuan yang telah disahkan' },
                    { id: 'klt_p_3', no: 3, title: 'Salinan Sijil Kursus Pra-Perkahwinan', tag: 'Wajib', optional: false, desc: 'Sijil kursus pra-perkahwinan MBKPI yang diiktiraf JAHEAIK' },
                    { id: 'klt_p_4', no: 4, title: 'Laporan Ujian Saringan HIV', tag: 'Mandatori KKM', optional: false, desc: 'Keputusan ujian saringan HIV klinik kesihatan kerajaan' },
                    { id: 'klt_p_5', no: 5, title: 'Surat Perakuan Cerai — jika duda/janda', tag: 'Pilihan (Opsional)', optional: true, desc: 'Opsional: muat naik hanya jika berstatus duda atau janda' },
                    { id: 'klt_p_6', no: 6, title: 'Salinan kenyataan/kad pengislaman — jika mualaf', tag: 'Pilihan (Opsional)', optional: true, desc: 'Opsional: muat naik hanya jika saudara baharu / mualaf' },
                    { id: 'klt_p_7', no: 7, title: 'Kelulusan KAGAT — jika anggota tentera', tag: 'Pilihan (Opsional)', optional: true, desc: 'Opsional: muat naik hanya jika anggota Angkatan Tentera Malaysia (KAGAT)' },
                    { id: 'klt_p_8', no: 8, title: 'Kelulusan PDRM — jika anggota polis', tag: 'Pilihan (Opsional)', optional: true, desc: 'Opsional: muat naik hanya jika anggota Polis Diraja Malaysia (PDRM)' },
                    { id: 'klt_p_9', no: 9, title: 'Borang wakalah wali — jika wali tidak hadir', tag: 'Pilihan (Opsional)', optional: true, desc: 'Opsional: muat naik hanya jika wali tidak dapat hadir semasa akad nikah' },
                    { id: 'klt_p_10', no: 10, title: 'Salinan Surat Kematian — jika balu/duda kerana kematian pasangan', tag: 'Pilihan (Opsional)', optional: true, desc: 'Opsional: muat naik hanya jika balu atau duda akibat kematian pasangan' },
                    { id: 'klt_p_11', no: 11, title: 'Perintah Mahkamah — jika poligami', tag: 'Pilihan (Opsional)', optional: true, desc: 'Opsional: muat naik hanya bagi permohonan berpoligami' }
                ]
            }
        };

        let step5NegeriLelaki = 'Melaka';
        let step5SystemKeyLelaki = 'sppim';
        let step5NegeriPerempuan = 'Melaka';
        let step5SystemKeyPerempuan = 'sppim';
        let step5GenderTab = 'lelaki';

        function detectStep5SystemKey(negeriName) {
            const clean = (negeriName || '').trim().toLowerCase();
            if (clean.includes('sarawak')) return 'sarawak';
            if (clean.includes('sabah')) return 'sabah';
            if (clean.includes('pinang') || clean.includes('penang')) return 'penang';
            if (clean.includes('pahang')) return 'pahang';
            if (clean.includes('kelantan')) return 'kelantan';
            return 'sppim';
        }

        const STEP5_STATE_LABELS = <?= json_encode(function_exists('dbGetAdminSystemStateDirectory') ? array_column(dbGetAdminSystemStateDirectory(), 'label', 'state') : []) ?>;

        function getStep5StateLabel(negeriVal) {
            if (!negeriVal) return '';
            if (STEP5_STATE_LABELS[negeriVal]) return STEP5_STATE_LABELS[negeriVal];
            const clean = negeriVal.toLowerCase();
            for (const k in STEP5_STATE_LABELS) {
                if (clean.includes(k.toLowerCase())) return STEP5_STATE_LABELS[k];
            }
            return negeriVal;
        }

        function tukarNegeriLelakiStep5(negeriVal) {
            step5NegeriLelaki = negeriVal;
            step5SystemKeyLelaki = detectStep5SystemKey(negeriVal);
            const label = getStep5StateLabel(negeriVal);

            const badge = document.getElementById('step5BadgeLelaki');
            if (badge) badge.textContent = label;

            const disp = document.getElementById('step5DisplayNegeriLelaki');
            if (disp) disp.textContent = label;

            const sideNegeri = document.getElementById('sideFinalNegeri');
            if (sideNegeri) sideNegeri.textContent = `${getStep5StateLabel(step5NegeriLelaki)} & ${getStep5StateLabel(step5NegeriPerempuan)}`;

            renderStep5FilterTabs();
            renderStep5Docs();
        }

        function tukarNegeriPerempuanStep5(negeriVal) {
            step5NegeriPerempuan = negeriVal;
            step5SystemKeyPerempuan = detectStep5SystemKey(negeriVal);
            const label = getStep5StateLabel(negeriVal);

            const badge = document.getElementById('step5BadgePerempuan');
            if (badge) badge.textContent = label;

            const disp = document.getElementById('step5DisplayNegeriPerempuan');
            if (disp) disp.textContent = label;

            const sideNegeri = document.getElementById('sideFinalNegeri');
            if (sideNegeri) sideNegeri.textContent = `${getStep5StateLabel(step5NegeriLelaki)} & ${getStep5StateLabel(step5NegeriPerempuan)}`;

            renderStep5FilterTabs();
            renderStep5Docs();
        }

        function initStep5Docs() {
            const regLelaki = <?= json_encode($groom_state) ?>;
            const regPerempuan = <?= json_encode($bride_state) ?>;
            const s1Negeri = (document.getElementById('groom_state') && document.getElementById('groom_state').value) ? document.getElementById('groom_state').value : '';
            const s2Negeri = (document.getElementById('bride_state') && document.getElementById('bride_state').value) ? document.getElementById('bride_state').value : '';
            const s4Negeri = (document.getElementById('marriage_state') && document.getElementById('marriage_state').value) ? document.getElementById('marriage_state').value : '';
            
            let detectedLelaki = regLelaki || s1Negeri || 'Melaka';
            let detectedPerempuan = regPerempuan || s2Negeri || s4Negeri || detectedLelaki || 'Melaka';

            const inputElL = document.getElementById('step5SelectNegeriLelaki');
            if (inputElL) inputElL.value = detectedLelaki;
            tukarNegeriLelakiStep5(detectedLelaki);

            const inputElP = document.getElementById('step5SelectNegeriPerempuan');
            if (inputElP) inputElP.value = detectedPerempuan;
            tukarNegeriPerempuanStep5(detectedPerempuan);
        }

        function isOptionalStep5Doc(doc) {
            return !!(doc && (doc.optional === true || /\bjika\b/i.test(doc.title || '')));
        }

        function renderStep5FilterTabs() {
            const container = document.getElementById('step5FilterTabs');
            if (!container) return;
            const sysL = NEGERI_STEP5_CONFIG[step5SystemKeyLelaki];
            const sysP = NEGERI_STEP5_CONFIG[step5SystemKeyPerempuan];
            const stored = getStep5StoredDocs();

            const lList = (sysL.lelaki || []).filter(d => !isOptionalStep5Doc(d));
            const pList = (sysP.perempuan || []).filter(d => !isOptionalStep5Doc(d));

            let lUp = 0;
            lList.forEach(d => { if (stored[d.id]) lUp++; });

            let pUp = 0;
            pList.forEach(d => { if (stored[d.id]) pUp++; });

            container.innerHTML = `
                <button type="button" onclick="setStep5GenderTab('lelaki')" class="px-3.5 py-2 rounded-xl text-xs font-bold transition flex items-center gap-2 ${step5GenderTab === 'lelaki' ? 'bg-blue-600 text-white shadow-xs' : 'bg-slate-100 text-slate-700 hover:bg-slate-200'}">
                    <i class="fa-solid fa-person text-sm"></i>
                    <span>Pihak Lelaki (${step5NegeriLelaki})</span>
                    <span class="text-[10px] px-2 py-0.5 rounded-full font-mono ${step5GenderTab === 'lelaki' ? 'bg-blue-800 text-blue-200' : 'bg-slate-200 text-slate-700'}">${lUp}/${lList.length}</span>
                </button>
                <button type="button" onclick="setStep5GenderTab('perempuan')" class="px-3.5 py-2 rounded-xl text-xs font-bold transition flex items-center gap-2 ${step5GenderTab === 'perempuan' ? 'bg-pink-600 text-white shadow-xs' : 'bg-slate-100 text-slate-700 hover:bg-slate-200'}">
                    <i class="fa-solid fa-person-dress text-sm"></i>
                    <span>Pihak Perempuan (${step5NegeriPerempuan})</span>
                    <span class="text-[10px] px-2 py-0.5 rounded-full font-mono ${step5GenderTab === 'perempuan' ? 'bg-pink-800 text-pink-200' : 'bg-slate-200 text-slate-700'}">${pUp}/${pList.length}</span>
                </button>
            `;
        }

        function setStep5GenderTab(tab) {
            step5GenderTab = (tab === 'perempuan') ? 'perempuan' : 'lelaki';
            renderStep5FilterTabs();
            renderStep5Docs();
        }

        function getStep5DocsList() {
            if (step5GenderTab === 'perempuan') {
                const sys = NEGERI_STEP5_CONFIG[step5SystemKeyPerempuan];
                return sys.perempuan || [];
            } else {
                const sys = NEGERI_STEP5_CONFIG[step5SystemKeyLelaki];
                return sys.lelaki || [];
            }
        }

        const step5RefNo = <?= json_encode($reference_no ?: 'MNK-2025-04821') ?>;
        const step5StorageKey = 'mynikah_uploaded_docs_' + step5RefNo;
        const step5ServerDocs = <?= json_encode(function_exists('dbGetUploadedDocuments') ? dbGetUploadedDocuments('', $reference_no ?: 'MNK-2025-04821') : []) ?> || {};

        function getStep5StoredDocs() {
            let local = {};
            try {
                const s = localStorage.getItem(step5StorageKey);
                local = s ? JSON.parse(s) : {};
            } catch (e) {
                local = {};
            }
            for (let k in step5ServerDocs) {
                const item = step5ServerDocs[k];
                const prev = local[k] || {};
                local[k] = {
                    id: item.doc_id || k,
                    name: item.file_name || prev.name || (k + '.pdf'),
                    size: item.file_size || prev.size || '1.45 MB',
                    time: item.uploaded_at || prev.time || '-',
                    approval_status: item.approval_status || 'Pending',
                    state: item.state || 'Melaka',
                    party: item.party || 'LELAKI',
                    file_url: item.file_url || item.file_path || prev.file_url || '',
                    data_url: prev.data_url || ''
                };
            }
            return local;
        }

        function saveStep5StoredDocs(data) {
            try {
                localStorage.setItem(step5StorageKey, JSON.stringify(data));
            } catch (e) {}
        }

        function renderStep5Docs() {
            const list = getStep5DocsList();
            const container = document.getElementById('step5DocItemsList');
            if (!container) return;

            const stored = getStep5StoredDocs();
            let html = '';
            let uploadedCount = 0;

            list.forEach((doc, idx) => {
                const isUp = !!stored[doc.id];
                const isOpt = isOptionalStep5Doc(doc);
                if (isUp && !isOpt) uploadedCount++;
                const fileInfo = stored[doc.id] || null;

                const approvalStatus = fileInfo ? (fileInfo.approval_status || 'Pending') : 'None';
                const isApproved = approvalStatus === 'Approved';
                const isRejected = approvalStatus === 'Rejected';
                const isPending = approvalStatus === 'Pending';

                const activeNegeri = step5GenderTab === 'perempuan' ? step5NegeriPerempuan : step5NegeriLelaki;
                let officerUrl = 'pegawaiSPPIM.php?negeri=' + encodeURIComponent(activeNegeri);
                const cleanNegeri = activeNegeri.toLowerCase();
                if (cleanNegeri.includes('sabah')) officerUrl = 'pegawaiSabah.php';
                else if (cleanNegeri.includes('sarawak')) officerUrl = 'pegawaiSarawak.php';
                else if (cleanNegeri.includes('pinang') || cleanNegeri.includes('penang')) officerUrl = 'pegawaiPenang.php';
                else if (cleanNegeri.includes('pahang')) officerUrl = 'pegawaiPahang.php';
                else if (cleanNegeri.includes('kelantan')) officerUrl = 'pegawaiKelantan.php';

                let tagClass = 'bg-slate-100 text-slate-700 border-slate-200';
                if (doc.tag.includes('Wajib') || doc.tag.includes('Mandatori')) {
                    tagClass = 'bg-red-50 text-red-700 border-red-200';
                } else if (doc.tag.includes('Pengesahan')) {
                    tagClass = 'bg-amber-50 text-amber-800 border-amber-300 font-extrabold';
                }

                let rowBorder = 'border-slate-200';
                if (isApproved) {
                    rowBorder = 'border-emerald-300 bg-emerald-50/20';
                } else if (isRejected) {
                    rowBorder = 'border-red-300 bg-red-50/20';
                } else if (isUp) {
                    rowBorder = 'border-amber-300 bg-amber-50/15';
                }

                html += `
                    <div class="bg-slate-50 border rounded-xl p-3.5 flex flex-col sm:flex-row sm:items-center justify-between gap-3 transition ${rowBorder}">
                        <div class="flex items-start gap-3 flex-1 min-w-0">
                            <div class="w-8 h-8 rounded-lg ${isApproved ? 'bg-emerald-600 text-white' : (isRejected ? 'bg-red-600 text-white' : (isUp ? 'bg-amber-500 text-white' : 'bg-blue-100 text-blue-900'))} text-xs font-bold flex items-center justify-center shrink-0">
                                ${isApproved ? '<i class="fa-solid fa-check"></i>' : (isRejected ? '<i class="fa-solid fa-xmark"></i>' : (doc.no || (idx + 1)))}
                            </div>
                            <div class="space-y-1 flex-1">
                                <div class="flex items-center gap-2 flex-wrap">
                                    <strong class="text-xs font-bold text-slate-900 leading-tight">${doc.title}</strong>
                                </div>
                                <p class="text-[11px] text-slate-500 font-normal leading-relaxed">${doc.desc}</p>
                                
                                ${isUp ? `
                                    <div class="pt-1.5 space-y-1">
                                        <div class="flex items-center gap-2 flex-wrap">
                                            <span class="inline-flex items-center gap-1.5 px-2 py-0.5 rounded text-[10px] font-bold bg-slate-100 text-slate-800 border border-slate-200">
                                                <i class="fa-regular fa-file-pdf text-blue-600"></i>
                                                <span class="font-mono truncate max-w-[160px]">${fileInfo.name}</span>
                                                <span>(${fileInfo.size})</span>
                                            </span>
                                            ${isApproved ? `
                                                <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-[10px] font-extrabold bg-emerald-100 text-emerald-800 border border-emerald-300 shadow-2xs">
                                                    <i class="fa-solid fa-circle-check text-emerald-600"></i> Diluluskan oleh Pegawai Pentadbiran (${activeNegeri})
                                                </span>
                                            ` : (isRejected ? `
                                                <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-[10px] font-extrabold bg-red-100 text-red-800 border border-red-300 shadow-2xs">
                                                    <i class="fa-solid fa-circle-xmark text-red-600"></i> Tidak Diluluskan (Perlu Muat Naik Semula)
                                                </span>
                                            ` : `
                                                <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-[10px] font-extrabold bg-amber-100 text-amber-800 border border-amber-300 shadow-2xs">
                                                    <i class="fa-solid fa-clock-rotate-left text-amber-600"></i> Belum Diluluskan (Menunggu Pegawai ${activeNegeri})
                                                </span>
                                            `)}
                                        </div>
                                        <div class="flex items-center gap-2 flex-wrap text-[10px] text-slate-400">
                                            <span>Dimuat naik: ${fileInfo.time}</span>
                                        </div>
                                    </div>
                                ` : ''}
                            </div>
                        </div>

                        <div class="flex items-center gap-2 shrink-0 self-end sm:self-center">
                            <input type="file" id="step5File_${doc.id}" class="hidden" accept=".pdf,.jpg,.jpeg,.png" onchange="handleStep5FileSelected(this, '${doc.id}', '${encodeURIComponent(doc.title)}')">
                            
                            ${isUp ? `
                                <button type="button" onclick="previewStep5Doc('${doc.id}', '${encodeURIComponent(doc.title)}')" class="px-2.5 py-1.5 bg-blue-50 hover:bg-blue-100 text-blue-700 text-xs font-bold rounded-lg border border-blue-200">
                                    <i class="fa-regular fa-eye"></i> Lihat
                                </button>
                                <button type="button" onclick="document.getElementById('step5File_${doc.id}').click()" class="px-2.5 py-1.5 bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-bold rounded-lg">
                                    Ganti
                                </button>
                                <button type="button" onclick="deleteStep5Doc('${doc.id}')" class="px-2 py-1.5 bg-red-50 hover:bg-red-100 text-red-600 text-xs font-bold rounded-lg">
                                    <i class="fa-regular fa-trash-can"></i>
                                </button>
                            ` : `
                                <button type="button" onclick="document.getElementById('step5File_${doc.id}').click()" class="px-3.5 py-2 bg-blue-600 hover:bg-blue-700 text-white shadow-2xs text-xs font-bold rounded-xl flex items-center gap-1.5">
                                    <i class="fa-solid fa-cloud-arrow-up text-xs"></i>
                                    <span>Pilih Fail</span>
                                </button>
                            `}
                        </div>
                    </div>
                `;
            });

            container.innerHTML = html;

            // Update stats (dokumen pilihan tidak menyekat kelengkapan wajib)
            const requiredList = list.filter(d => !isOptionalStep5Doc(d));
            const total = requiredList.length;
            const pct = total > 0 ? Math.min(100, Math.round((uploadedCount / total) * 100)) : 0;
            const textEl = document.getElementById('step5UploadedText');
            const pctEl = document.getElementById('step5Percentage');
            const barEl = document.getElementById('step5ProgressBar');
            const sideProgress = document.getElementById('sideFinalDocProgress');

            const tabLabel = step5GenderTab === 'perempuan' ? `Pihak Perempuan • ${step5NegeriPerempuan}` : `Pihak Lelaki • ${step5NegeriLelaki}`;

            if (textEl) textEl.textContent = `${uploadedCount} daripada ${total} Dokumen Selesai (${tabLabel})`;
            if (pctEl) pctEl.textContent = `${pct}%`;
            if (barEl) barEl.style.width = `${pct}%`;
            if (sideProgress) sideProgress.textContent = `${uploadedCount}/${total} Dimuat Naik (${pct}%)`;

            // Refresh filter tab counts
            renderStep5FilterTabs();
        }

        function handleStep5FileSelected(input, docId, encodedTitle) {
            if (input.files && input.files[0]) {
                const f = input.files[0];
                const sz = f.size > 1048576 ? (f.size / (1024*1024)).toFixed(2) + ' MB' : (f.size / 1024).toFixed(1) + ' KB';
                const stored = getStep5StoredDocs();
                const activeNegeri = step5GenderTab === 'perempuan' ? step5NegeriPerempuan : step5NegeriLelaki;
                const localBlobUrl = URL.createObjectURL(f);

                stored[docId] = {
                    id: docId,
                    name: f.name,
                    size: sz,
                    time: new Date().toLocaleTimeString('ms-MY', { hour: '2-digit', minute: '2-digit' }),
                    approval_status: 'Pending', // Belum Diluluskan / Menunggu Kelulusan Pegawai Pentadbiran
                    state: activeNegeri,
                    party: step5GenderTab.toUpperCase(),
                    file_url: localBlobUrl
                };
                saveStep5StoredDocs(stored);
                renderStep5Docs();

                const reader = new FileReader();
                reader.onload = function(e) {
                    const dataUrl = e.target.result;
                    if (stored[docId]) {
                        stored[docId].data_url = dataUrl;
                        saveStep5StoredDocs(stored);
                    }

                    // Send AJAX to server with ACTUAL FILE
                    const fd = new FormData();
                    fd.append('action', 'save_doc_upload');
                    fd.append('doc_id', docId);
                    fd.append('doc_title', decodeURIComponent(encodedTitle));
                    fd.append('party', step5GenderTab.toUpperCase());
                    fd.append('state', activeNegeri);
                    fd.append('file_name', f.name);
                    fd.append('doc_file', f);
                    fd.append('data_url', dataUrl);

                    fetch('dokumenSokongan.php', { method: 'POST', body: fd })
                        .then(res => res.json())
                        .then(resp => {
                            if (resp && resp.file_url && stored[docId]) {
                                stored[docId].file_url = resp.file_url;
                                saveStep5StoredDocs(stored);
                            }
                        })
                        .catch(err => console.warn(err));
                };
                reader.readAsDataURL(f);
            }
        }

        function setStep5DocApprovalStatus(docId, newStatus) {
            const stored = getStep5StoredDocs();
            if (!stored[docId]) return;
            const activeNegeri = step5GenderTab === 'perempuan' ? step5NegeriPerempuan : step5NegeriLelaki;
            stored[docId].approval_status = newStatus;
            saveStep5StoredDocs(stored);
            renderStep5Docs();

            const fd = new FormData();
            fd.append('action', 'update_doc_approval');
            fd.append('doc_id', docId);
            fd.append('status', newStatus);
            fd.append('state', stored[docId].state || activeNegeri);
            fetch('dokumenSokongan.php', { method: 'POST', body: fd }).catch(e => console.warn(e));
        }

        function deleteStep5Doc(docId) {
            if (confirm('Padam fail dokumen ini?')) {
                const stored = getStep5StoredDocs();
                delete stored[docId];
                saveStep5StoredDocs(stored);
                renderStep5Docs();

                const fd = new FormData();
                fd.append('action', 'delete_doc');
                fd.append('doc_id', docId);
                fetch('dokumenSokongan.php', { method: 'POST', body: fd }).catch(e => console.warn(e));
            }
        }

        function previewStep5Doc(docId, encodedTitle) {
            const title = decodeURIComponent(encodedTitle);
            const stored = getStep5StoredDocs();
            const info = stored[docId];
            if (!info) return;

            document.getElementById('step5PreviewTitle').textContent = title;
            document.getElementById('step5PreviewDocName').textContent = title;
            document.getElementById('step5PreviewFilename').textContent = info.name || (docId + '.pdf');
            document.getElementById('step5PreviewMeta').textContent = `Saiz: ${info.size || '1.2 MB'} • Masa Dimuat Naik: ${info.time || 'Hari ini'}`;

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

            const extLink = document.getElementById('step5PreviewExternalLink');
            const dlLink = document.getElementById('step5PreviewDownloadLink');
            if (extLink) extLink.href = url;
            if (dlLink) {
                dlLink.href = url;
                dlLink.download = info.name || (docId + '.pdf');
            }

            const container = document.getElementById('step5PreviewFileContainer');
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

            openModal('modalPreviewDokumenStep5');
        }

        function simulasiMuatNaikStep5() {
            const list = getStep5DocsList().filter(doc => !isOptionalStep5Doc(doc));
            const stored = getStep5StoredDocs();
            list.forEach(doc => {
                const cleanName = doc.title.toLowerCase().replace(/[^a-z0-9]/g, '_').substring(0, 25) + '.pdf';
                stored[doc.id] = {
                    name: cleanName,
                    size: (Math.random() * 1.5 + 0.3).toFixed(1) + ' MB',
                    time: new Date().toLocaleTimeString('ms-MY', { hour: '2-digit', minute: '2-digit' })
                };
            });
            saveStep5StoredDocs(stored);
            renderStep5Docs();
            const cbPerakuan = document.getElementById('step5_perakuan');
            if (cbPerakuan) cbPerakuan.checked = true;
            updateStepView();
            alert('Semua dokumen contoh bagi negeri ini berjaya disimulasikan sebagai telah dimuat naik!');
        }

        function kosongkanDokumenStep5() {
            if (confirm('Kosongkan semua muat naik dokumen bagi langkah ini?')) {
                const list = getStep5DocsList();
                const stored = getStep5StoredDocs();
                list.forEach(doc => {
                    delete stored[doc.id];
                });
                saveStep5StoredDocs(stored);
                renderStep5Docs();
            }
        }

        // Initialize state on load
        document.addEventListener('DOMContentLoaded', () => {
            updateStepView();
            updateSummary();
            initStep5Docs();

            // Re-evaluate stepper accessible state whenever any input/select/checkbox changes
            document.querySelectorAll('input, select').forEach(el => {
                el.addEventListener('input', () => {
                    updateStepView();
                });
                el.addEventListener('change', () => {
                    updateStepView();
                });
            });
        });
    </script>
    <?php include __DIR__ . '/includes/ai_widget.php'; ?>
</body>
</html>
