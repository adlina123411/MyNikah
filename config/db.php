<?php
/**
 * Database Connection & Data Access Layer
 * MyNikah Bersepadu
 */

$host = "localhost";
$dbname = "mynikah_navigator";
$username = "root";
$password = "";

$pdo = null;

try {
    $pdo = new PDO(
        "mysql:host=$host;dbname=$dbname;charset=utf8mb4",
        $username,
        $password,
        [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_TIMEOUT => 3
        ]
    );
} catch (Exception $e) {
    // Graceful fallback for environments where MySQL is unreachable
    $pdo = null;
    error_log("MyNikah DB Connection Notice: " . $e->getMessage());
}

/**
 * Get active PDO connection safely
 */
function getDB() {
    global $pdo;
    return $pdo;
}

/**
 * 0. HELPERS: Normalize State Names & Persistent JSON Store Fallback
 */
if (!function_exists('dbNormalizeStateName')) {
    function dbNormalizeStateName($state = 'Melaka') {
        $clean = strtoupper(trim((string)$state));
        if ($clean === '') return 'Melaka';
        if (strpos($clean, 'SABAH') !== false) return 'Sabah';
        if (strpos($clean, 'SARAWAK') !== false) return 'Sarawak';
        if (strpos($clean, 'PINANG') !== false || strpos($clean, 'PENANG') !== false) return 'Pulau Pinang';
        if (strpos($clean, 'PAHANG') !== false) return 'Pahang';
        if (strpos($clean, 'KELANTAN') !== false) return 'Kelantan';
        if (strpos($clean, 'SELANGOR') !== false) return 'Selangor';
        if (strpos($clean, 'JOHOR') !== false) return 'Johor';
        if (strpos($clean, 'SEMBILAN') !== false) return 'Negeri Sembilan';
        if (strpos($clean, 'PERAK') !== false) return 'Perak';
        if (strpos($clean, 'KEDAH') !== false) return 'Kedah';
        if (strpos($clean, 'PERLIS') !== false) return 'Perlis';
        if (strpos($clean, 'TERENGGANU') !== false) return 'Terengganu';
        if (strpos($clean, 'PUTRAJAYA') !== false) return 'Putrajaya';
        if (strpos($clean, 'LABUAN') !== false) return 'Labuan';
        if (strpos($clean, 'LUMPUR') !== false || strpos($clean, 'WILAYAH') !== false) return 'Kuala Lumpur';
        if (strpos($clean, 'MELAKA') !== false) return 'Melaka';
        return trim((string)$state);
    }
}

if (!function_exists('dbReadJsonStore')) {
    function dbReadJsonStore($filename) {
        $path = __DIR__ . '/../uploads/' . $filename;
        if (!file_exists($path)) return [];
        $raw = @file_get_contents($path);
        if (!$raw) return [];
        $decoded = json_decode($raw, true);
        return is_array($decoded) ? $decoded : [];
    }
}

if (!function_exists('dbWriteJsonStore')) {
    function dbWriteJsonStore($filename, $data) {
        $dir = __DIR__ . '/../uploads/';
        if (!is_dir($dir)) {
            @mkdir($dir, 0777, true);
        }
        $path = $dir . $filename;
        return @file_put_contents($path, json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE)) !== false;
    }
}

if (!function_exists('dbSaveRegisteredApplication')) {
    function dbSaveRegisteredApplication($record) {
        $ref = trim((string)($record['reference_no'] ?? ''));
        if ($ref === '') return false;
        $record['groom_state'] = dbNormalizeStateName($record['groom_state'] ?? ($record['state'] ?? 'Melaka'));
        $record['bride_state'] = dbNormalizeStateName($record['bride_state'] ?? $record['groom_state']);
        $record['state'] = $record['groom_state'];
        $record['state_jurisdiction'] = $record['groom_state'];
        $store = dbReadJsonStore('app_registry.json');
        $store[$ref] = array_merge($store[$ref] ?? [], $record);
        $ok = dbWriteJsonStore('app_registry.json', $store);
        if ($ok && function_exists('dbAppendAuditLog')) {
            dbAppendAuditLog('DAFTAR_PERMOHONAN', 'pemohon', $ref, 'BERJAYA', ($record['full_name'] ?? 'Pemohon') . ' mendaftar di negeri ' . $record['groom_state'], $record['groom_state']);
        }
        return $ok;
    }
}

/**
 * 1. DAFTAR AKAUN: Create User
 */
function dbCreateUser($ic_no, $full_name, $email, $phone_no, $mother_name, $password, $role = 'pemohon', $state = 'Melaka') {
    $db = getDB();
    if (!$db) return false;

    try {
        $stmt = $db->prepare("
            INSERT INTO users (ic_no, full_name, email, phone_no, mother_name, password, role, state)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?)
            ON DUPLICATE KEY UPDATE 
                full_name = VALUES(full_name),
                email = VALUES(email),
                phone_no = VALUES(phone_no),
                mother_name = VALUES(mother_name),
                password = VALUES(password),
                state = VALUES(state)
        ");
        $stmt->execute([$ic_no, $full_name, $email, $phone_no, $mother_name, $password, $role, $state]);
        return $db->lastInsertId() ?: true;
    } catch (Exception $e) {
        error_log("dbCreateUser Error: " . $e->getMessage());
        return false;
    }
}

/**
 * 2. LOG MASUK: Get user by IC or Username (Hyphenated & Clean Support + JSON fallback)
 */
function dbGetUser($identifier) {
    $clean = preg_replace('/[^a-zA-Z0-9_]/', '', $identifier);
    $db = getDB();
    if ($db) {
        try {
            $stmt = $db->prepare("
                SELECT * FROM users 
                WHERE ic_no = ? 
                   OR REPLACE(REPLACE(ic_no, '-', ''), ' ', '') = ? 
                LIMIT 1
            ");
            $stmt->execute([$identifier, $clean]);
            $row = $stmt->fetch();
            if ($row) return $row;
        } catch (Exception $e) {
            error_log("dbGetUser Error: " . $e->getMessage());
        }
    }

    // Fallback to persistent JSON registry if DB is offline or user registered offline
    $store = dbReadJsonStore('app_registry.json');
    foreach (array_reverse($store, true) as $rec) {
        $recIc = $rec['ic_no'] ?? '';
        $recClean = preg_replace('/[^a-zA-Z0-9_]/', '', $recIc);
        if (strcasecmp($recIc, $identifier) === 0 || ($clean !== '' && strcasecmp($recClean, $clean) === 0)) {
            return [
                'id' => $rec['user_id'] ?? crc32($rec['reference_no'] ?? $recIc),
                'ic_no' => $recIc,
                'full_name' => $rec['full_name'] ?? 'Pemohon',
                'email' => $rec['email'] ?? '',
                'phone_no' => $rec['phone_no'] ?? '',
                'mother_name' => $rec['mother_name'] ?? '',
                'password' => $rec['password'] ?? '',
                'role' => 'pemohon',
                'state' => $rec['groom_state'] ?? ($rec['state'] ?? 'Melaka')
            ];
        }
    }
    return null;
}

/**
 * 3. PAPAN PEMUKA & PERMOHONAN: Get Full Application Record
 */
function dbGetApplication($reference_no, $user_id = null) {
    $db = getDB();
    if ($db) {
        try {
        $sql = "SELECT a.*, 
                       u.ic_no as user_ic, u.full_name as user_name, u.email as user_email, u.phone_no as user_phone, u.state as user_state,
                       COALESCE(NULLIF(g.full_name, ''), u.full_name, '') as groom_name, 
                       COALESCE(NULLIF(g.ic_no, ''), u.ic_no, '') as groom_ic, 
                       g.birth_date as groom_birth_date, g.birth_place as groom_birth_place, 
                       COALESCE(NULLIF(g.phone, ''), u.phone_no, '') as groom_phone, 
                       COALESCE(NULLIF(g.email, ''), u.email, '') as groom_email, 
                       COALESCE(NULLIF(g.citizenship, ''), '') as groom_citizenship, 
                       COALESCE(NULLIF(g.oku_status, ''), '') as groom_oku, 
                       COALESCE(NULLIF(g.mualaf_status, ''), '') as groom_mualaf, 
                       COALESCE(NULLIF(g.marital_status, ''), '') as groom_marital, 
                       COALESCE(NULLIF(g.education_level, ''), '') as groom_education, 
                       COALESCE(NULLIF(g.religion_education, ''), '') as groom_religious_edu, 
                       COALESCE(NULLIF(g.address_1, ''), '') as groom_address, 
                       COALESCE(NULLIF(g.address_2, ''), '') as groom_address_2, 
                       COALESCE(NULLIF(g.postcode, ''), '') as groom_postcode, 
                       COALESCE(NULLIF(g.city, ''), '') as groom_city, 
                       COALESCE(NULLIF(g.district, ''), '') as groom_district, 
                       COALESCE(NULLIF(g.state, ''), a.state_jurisdiction, u.state, '') as groom_state, 
                       COALESCE(NULLIF(g.job_type, ''), '') as groom_job_type, 
                       COALESCE(NULLIF(g.job_name, ''), '') as groom_job, 
                       g.income as groom_income, 
                       COALESCE(NULLIF(g.work_address, ''), '') as groom_work_address, 
                       COALESCE(NULLIF(g.work_phone, ''), '') as groom_work_phone,
                       
                       COALESCE(NULLIF(b.full_name, ''), '') as bride_name, 
                       COALESCE(NULLIF(b.ic_no, ''), '') as bride_ic, 
                       b.birth_date as bride_birth_date, b.birth_place as bride_birth_place, 
                       COALESCE(NULLIF(b.phone, ''), '') as bride_phone, 
                       COALESCE(NULLIF(b.email, ''), '') as bride_email, 
                       COALESCE(NULLIF(b.citizenship, ''), '') as bride_citizenship, 
                       COALESCE(NULLIF(b.oku_status, ''), '') as bride_oku, 
                       COALESCE(NULLIF(b.mualaf_status, ''), '') as bride_mualaf, 
                       COALESCE(NULLIF(b.marital_status, ''), '') as bride_marital, 
                       COALESCE(NULLIF(b.education_level, ''), '') as bride_education, 
                       COALESCE(NULLIF(b.religion_education, ''), '') as bride_religious_edu, 
                       COALESCE(NULLIF(b.address_1, ''), '') as bride_address, 
                       COALESCE(NULLIF(b.address_2, ''), '') as bride_address_2, 
                       COALESCE(NULLIF(b.postcode, ''), '') as bride_postcode, 
                       COALESCE(NULLIF(b.city, ''), '') as bride_city, 
                       COALESCE(NULLIF(b.district, ''), '') as bride_district, 
                       COALESCE(NULLIF(b.state, ''), a.state_jurisdiction, u.state, '') as bride_state, 
                       COALESCE(NULLIF(b.job_type, ''), '') as bride_job_type, 
                       COALESCE(NULLIF(b.job_name, ''), '') as bride_job, 
                       COALESCE(NULLIF(b.marital_status, ''), '') as bride_status, 
                       b.income as bride_income, 
                       COALESCE(NULLIF(b.work_address, ''), '') as bride_work_address, 
                       COALESCE(NULLIF(b.work_phone, ''), '') as bride_work_phone,
                       
                       COALESCE(NULLIF(w.full_name, ''), '') as wali_name, 
                       COALESCE(NULLIF(w.ic_no, ''), '') as wali_ic, 
                       COALESCE(NULLIF(w.relationship, ''), '') as wali_relationship, 
                       COALESCE(NULLIF(w.phone, ''), '') as wali_phone, 
                       COALESCE(NULLIF(w.address_1, ''), '') as wali_address, 
                       COALESCE(NULLIF(w.address_2, ''), '') as wali_address_2, 
                       COALESCE(NULLIF(w.postcode, ''), '') as wali_postcode, 
                       COALESCE(NULLIF(w.city, ''), '') as wali_city, 
                       COALESCE(NULLIF(w.state, ''), NULLIF(b.state, ''), '') as wali_state, 
                       COALESCE(NULLIF(w.wakalah_status, ''), '') as wali_wakalah_status,
                       
                       c.proposed_date as akad_date, 
                       COALESCE(NULLIF(c.proposed_time, ''), '') as akad_time, 
                       COALESCE(NULLIF(c.venue_type, ''), '') as akad_venue_type, 
                       COALESCE(NULLIF(c.venue_name, ''), '') as akad_venue, 
                       COALESCE(NULLIF(c.venue_address, ''), '') as akad_address, 
                       COALESCE(NULLIF(c.mahar_type, ''), '') as mahar_type, 
                       c.mahar_amount, 
                       COALESCE(NULLIF(c.mahar_desc, ''), '') as mahar, 
                       c.hantaran_amount, 
                       COALESCE(NULLIF(c.assigned_jurunikah, ''), '') as assigned_jurunikah, 
                       COALESCE(NULLIF(c.jurunikah_kariah, ''), a.kariah_zone, '') as jurunikah_kariah, 
                       COALESCE(NULLIF(c.jurunikah_tauliah, ''), '') as jurunikah_tauliah,
                       
                       p.receipt_no, p.amount as fee_amount, p.payment_method, p.payment_status, p.paid_at,
                       apt.booking_ref, apt.appointment_date, apt.time_slot as interview_time, apt.venue as interview_venue, apt.status as appointment_status
                FROM marriage_applications a
                LEFT JOIN users u ON a.user_id = u.id
                LEFT JOIN applicant_details g ON a.id = g.application_id
                LEFT JOIN bride_details b ON a.id = b.application_id
                LEFT JOIN wali_details w ON a.id = w.application_id
                LEFT JOIN marriage_ceremony c ON a.id = c.application_id
                LEFT JOIN payments p ON a.id = p.application_id
                LEFT JOIN interview_appointments apt ON a.id = apt.application_id
                WHERE 1=1 ";

        $params = [];
        if (!empty($reference_no)) {
            $sql .= " AND a.reference_no = ? ";
            $params[] = $reference_no;
        } elseif (!empty($user_id)) {
            $sql .= " AND a.user_id = ? ORDER BY a.id DESC LIMIT 1 ";
            $params[] = $user_id;
        } else {
            return null;
        }

        $stmt = $db->prepare($sql);
        $stmt->execute($params);
        $row = $stmt->fetch();
        if ($row) return $row;
        } catch (Exception $e) {
            error_log('dbGetApplication failed: ' . $e->getMessage());
        }
    }

    // JSON store fallback
    $store = dbReadJsonStore('app_registry.json');
    $matched = null;
    if (!empty($reference_no) && isset($store[$reference_no])) {
        $matched = $store[$reference_no];
    } elseif (!empty($user_id)) {
        foreach (array_reverse($store, true) as $rec) {
            if (($rec['user_id'] ?? null) == $user_id || crc32($rec['reference_no'] ?? ($rec['ic_no'] ?? '')) == $user_id) {
                $matched = $rec;
                break;
            }
        }
    }
    if ($matched) {
        return [
            'id' => $matched['id'] ?? crc32($matched['reference_no']),
            'reference_no' => $matched['reference_no'],
            'state_jurisdiction' => $matched['groom_state'] ?? 'Melaka',
            'kariah_zone' => $matched['kariah_zone'] ?? '',
            'status' => $matched['status'] ?? 'DRAF',
            'approval_phase' => isset($matched['approval_phase']) ? (int)$matched['approval_phase'] : 0,
            'user_ic' => $matched['ic_no'] ?? '',
            'user_name' => $matched['full_name'] ?? '',
            'user_email' => $matched['email'] ?? '',
            'user_phone' => $matched['phone_no'] ?? '',
            'groom_name' => $matched['full_name'] ?? '',
            'groom_ic' => $matched['ic_no'] ?? '',
            'groom_email' => $matched['email'] ?? '',
            'groom_phone' => $matched['phone_no'] ?? '',
            'groom_state' => $matched['groom_state'] ?? 'Melaka',
            'groom_birth_date' => $matched['groom_birth_date'] ?? '',
            'groom_birth_place' => $matched['groom_birth_place'] ?? '',
            'groom_citizenship' => $matched['groom_citizenship'] ?? '',
            'groom_marital' => $matched['groom_marital'] ?? '',
            'groom_education' => $matched['groom_education'] ?? '',
            'groom_address' => $matched['groom_address'] ?? '',
            'groom_address_2' => $matched['groom_address_2'] ?? '',
            'groom_postcode' => $matched['groom_postcode'] ?? '',
            'groom_city' => $matched['groom_city'] ?? '',
            'groom_district' => $matched['groom_district'] ?? '',
            'groom_job_type' => $matched['groom_job_type'] ?? '',
            'groom_job' => $matched['groom_job'] ?? '',
            'groom_income' => $matched['groom_income'] ?? 0,
            'groom_work_address' => $matched['groom_work_address'] ?? '',
            'groom_work_phone' => $matched['groom_work_phone'] ?? '',
            'bride_name' => $matched['bride_name'] ?? '',
            'bride_ic' => $matched['bride_ic'] ?? '',
            'bride_email' => $matched['bride_email'] ?? '',
            'bride_phone' => $matched['bride_phone'] ?? '',
            'bride_state' => $matched['bride_state'] ?? ($matched['groom_state'] ?? 'Melaka'),
            'bride_status' => $matched['bride_status'] ?? ($matched['bride_marital'] ?? ''),
            'bride_marital' => $matched['bride_marital'] ?? '',
            'bride_birth_date' => $matched['bride_birth_date'] ?? '',
            'bride_birth_place' => $matched['bride_birth_place'] ?? '',
            'bride_education' => $matched['bride_education'] ?? '',
            'bride_address' => $matched['bride_address'] ?? '',
            'bride_address_2' => $matched['bride_address_2'] ?? '',
            'bride_postcode' => $matched['bride_postcode'] ?? '',
            'bride_city' => $matched['bride_city'] ?? '',
            'bride_district' => $matched['bride_district'] ?? '',
            'bride_job_type' => $matched['bride_job_type'] ?? '',
            'bride_job' => $matched['bride_job'] ?? '',
            'bride_income' => $matched['bride_income'] ?? 0,
            'bride_work_address' => $matched['bride_work_address'] ?? '',
            'bride_work_phone' => $matched['bride_work_phone'] ?? '',
            'wali_name' => $matched['wali_name'] ?? '',
            'wali_ic' => $matched['wali_ic'] ?? '',
            'wali_relationship' => $matched['wali_relationship'] ?? '',
            'wali_phone' => $matched['wali_phone'] ?? '',
            'wali_address' => $matched['wali_address'] ?? '',
            'wali_address_2' => $matched['wali_address_2'] ?? '',
            'wali_postcode' => $matched['wali_postcode'] ?? '',
            'wali_city' => $matched['wali_city'] ?? '',
            'wali_state' => $matched['wali_state'] ?? '',
            'akad_date' => $matched['akad_date'] ?? '',
            'akad_time' => $matched['akad_time'] ?? '',
            'akad_venue_type' => $matched['akad_venue_type'] ?? '',
            'akad_venue' => $matched['akad_venue'] ?? '',
            'akad_address' => $matched['akad_address'] ?? '',
            'mahar_type' => $matched['mahar_type'] ?? '',
            'mahar' => $matched['mahar'] ?? '',
            'assigned_jurunikah' => $matched['assigned_jurunikah'] ?? '',
            'jurunikah_kariah' => $matched['jurunikah_kariah'] ?? '',
            'booking_ref' => $matched['booking_ref'] ?? '',
            'appointment_date' => $matched['appointment_date'] ?? '',
            'interview_time' => $matched['interview_time'] ?? '',
            'interview_venue' => $matched['interview_venue'] ?? '',
            'saksi_status' => $matched['saksi_status'] ?? '',
            'saksi_keterangan' => $matched['saksi_keterangan'] ?? '',
            'fee_amount' => $matched['fee_amount'] ?? 0,
            'payment_status' => $matched['payment_status'] ?? 'BELUM_DIBAYAR'
        ];
    }
    return null;
}

/**
 * 4. PERMOHONAN BARU: Save Full Application (6 Steps)
 */
function dbSaveFullApplication($userId, $refNo, $state, $kariah, $groom, $bride, $wali, $ceremony, $payment) {
    if (!empty($refNo)) {
        dbSaveRegisteredApplication([
            'reference_no' => $refNo,
            'user_id' => $userId,
            'groom_state' => $state,
            'kariah_zone' => $kariah,
            'full_name' => $groom['name'] ?? '',
            'ic_no' => $groom['ic'] ?? '',
            'email' => $groom['email'] ?? '',
            'phone_no' => $groom['phone'] ?? '',
            'groom_birth_date' => $groom['birth_date'] ?? '',
            'groom_birth_place' => $groom['birth_place'] ?? '',
            'groom_citizenship' => $groom['citizenship'] ?? '',
            'groom_marital' => $groom['marital_status'] ?? '',
            'groom_education' => $groom['education'] ?? '',
            'groom_address' => $groom['addr1'] ?? '',
            'groom_address_2' => $groom['addr2'] ?? '',
            'groom_postcode' => $groom['postcode'] ?? '',
            'groom_city' => $groom['city'] ?? '',
            'groom_district' => $groom['district'] ?? '',
            'groom_job_type' => $groom['job_type'] ?? '',
            'groom_job' => $groom['job'] ?? '',
            'groom_income' => $groom['income'] ?? 0,
            'groom_work_address' => $groom['work_addr'] ?? '',
            'groom_work_phone' => $groom['work_phone'] ?? '',
            'bride_name' => $bride['name'] ?? '',
            'bride_ic' => $bride['ic'] ?? '',
            'bride_email' => $bride['email'] ?? '',
            'bride_phone' => $bride['phone'] ?? '',
            'bride_state' => $bride['state'] ?? $state,
            'bride_marital' => $bride['marital_status'] ?? '',
            'bride_status' => $bride['marital_status'] ?? '',
            'bride_birth_date' => $bride['birth_date'] ?? '',
            'bride_birth_place' => $bride['birth_place'] ?? '',
            'bride_education' => $bride['education'] ?? '',
            'bride_address' => $bride['addr1'] ?? '',
            'bride_address_2' => $bride['addr2'] ?? '',
            'bride_postcode' => $bride['postcode'] ?? '',
            'bride_city' => $bride['city'] ?? '',
            'bride_district' => $bride['district'] ?? '',
            'bride_job_type' => $bride['job_type'] ?? '',
            'bride_job' => $bride['job'] ?? '',
            'bride_income' => $bride['income'] ?? 0,
            'bride_work_address' => $bride['work_addr'] ?? '',
            'bride_work_phone' => $bride['work_phone'] ?? '',
            'wali_name' => $wali['name'] ?? '',
            'wali_ic' => $wali['ic'] ?? '',
            'wali_relationship' => $wali['rel'] ?? '',
            'wali_phone' => $wali['phone'] ?? '',
            'wali_address' => $wali['addr1'] ?? '',
            'wali_address_2' => $wali['addr2'] ?? '',
            'wali_postcode' => $wali['postcode'] ?? '',
            'wali_city' => $wali['city'] ?? '',
            'wali_state' => $wali['state'] ?? '',
            'akad_date' => $ceremony['date'] ?? '',
            'akad_time' => $ceremony['time'] ?? '',
            'akad_venue_type' => $ceremony['venue_type'] ?? '',
            'akad_venue' => $ceremony['venue_name'] ?? '',
            'akad_address' => $ceremony['venue_address'] ?? '',
            'mahar_type' => $ceremony['mahar_type'] ?? '',
            'mahar' => $ceremony['mahar_desc'] ?? '',
            'assigned_jurunikah' => $ceremony['jurunikah'] ?? '',
            'jurunikah_kariah' => $ceremony['kariah'] ?? $kariah,
            'fee_amount' => $payment['amount'] ?? 0,
            'payment_status' => !empty($payment['receipt_no']) ? 'SELESAI' : 'BELUM_DIBAYAR',
            'status' => 'DIHANTAR',
            'approval_phase' => 3
        ]);
    }
    $db = getDB();
    if (!$db) return !empty($refNo);

    try {
        $db->beginTransaction();

        // 1. marriage_applications
        $stmt = $db->prepare("
            INSERT INTO marriage_applications (reference_no, user_id, state_jurisdiction, kariah_zone, status, approval_phase, ic_verification_status)
            VALUES (?, ?, ?, ?, 'DIHANTAR', 3, 'MENUNGGU_SEMAKAN')
            ON DUPLICATE KEY UPDATE 
                state_jurisdiction = VALUES(state_jurisdiction),
                kariah_zone = VALUES(kariah_zone),
                status = VALUES(status),
                approval_phase = VALUES(approval_phase)
        ");
        $stmt->execute([$refNo, $userId, $state, $kariah]);

        // Get application id
        $stmtId = $db->prepare("SELECT id FROM marriage_applications WHERE reference_no = ?");
        $stmtId->execute([$refNo]);
        $appId = $stmtId->fetchColumn();

        if (!$appId) {
            $db->rollBack();
            return false;
        }

        // 2. applicant_details (Groom)
        $stmt = $db->prepare("
            INSERT INTO applicant_details (application_id, ic_no, full_name, birth_date, birth_place, email, phone, citizenship, oku_status, mualaf_status, marital_status, education_level, religion_education, address_1, address_2, postcode, city, district, state, job_type, job_name, income, work_address, work_phone)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
            ON DUPLICATE KEY UPDATE
                ic_no = VALUES(ic_no), full_name = VALUES(full_name), birth_date = VALUES(birth_date), birth_place = VALUES(birth_place),
                email = VALUES(email), phone = VALUES(phone), citizenship = VALUES(citizenship), oku_status = VALUES(oku_status), mualaf_status = VALUES(mualaf_status),
                marital_status = VALUES(marital_status), education_level = VALUES(education_level), religion_education = VALUES(religion_education),
                address_1 = VALUES(address_1), address_2 = VALUES(address_2), postcode = VALUES(postcode), city = VALUES(city), district = VALUES(district),
                state = VALUES(state), job_type = VALUES(job_type), job_name = VALUES(job_name), income = VALUES(income), work_address = VALUES(work_address), work_phone = VALUES(work_phone)
        ");
        $stmt->execute([
            $appId,
            $groom['ic'] ?? '', $groom['name'] ?? '', $groom['birth_date'] ?? null, $groom['birth_place'] ?? '',
            $groom['email'] ?? '', $groom['phone'] ?? '', $groom['citizenship'] ?? 'WARGANEGARA',
            $groom['oku'] ?? 'TIDAK', $groom['mualaf'] ?? 'TIDAK',
            $groom['marital_status'] ?? 'TERUNA', $groom['education'] ?? '', $groom['religious_edu'] ?? 'DIPLOMA',
            $groom['addr1'] ?? '', $groom['addr2'] ?? '', $groom['postcode'] ?? '',
            $groom['city'] ?? '', $groom['district'] ?? '', $groom['state'] ?? '',
            $groom['job_type'] ?? 'SWASTA', $groom['job'] ?? '', $groom['income'] ?? 0.00,
            $groom['work_addr'] ?? '', $groom['work_phone'] ?? ''
        ]);

        // 3. bride_details (Bride)
        $stmt = $db->prepare("
            INSERT INTO bride_details (application_id, ic_no, full_name, birth_date, birth_place, email, phone, citizenship, oku_status, mualaf_status, marital_status, education_level, religion_education, address_1, address_2, postcode, city, district, state, job_type, job_name, income, work_address, work_phone)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
            ON DUPLICATE KEY UPDATE
                ic_no = VALUES(ic_no), full_name = VALUES(full_name), birth_date = VALUES(birth_date), birth_place = VALUES(birth_place),
                email = VALUES(email), phone = VALUES(phone), citizenship = VALUES(citizenship), oku_status = VALUES(oku_status), mualaf_status = VALUES(mualaf_status),
                marital_status = VALUES(marital_status), education_level = VALUES(education_level), religion_education = VALUES(religion_education),
                address_1 = VALUES(address_1), address_2 = VALUES(address_2), postcode = VALUES(postcode), city = VALUES(city), district = VALUES(district),
                state = VALUES(state), job_type = VALUES(job_type), job_name = VALUES(job_name), income = VALUES(income), work_address = VALUES(work_address), work_phone = VALUES(work_phone)
        ");
        $stmt->execute([
            $appId,
            $bride['ic'] ?? '', $bride['name'] ?? '', $bride['birth_date'] ?? null, $bride['birth_place'] ?? '',
            $bride['email'] ?? '', $bride['phone'] ?? '', $bride['citizenship'] ?? 'WARGANEGARA',
            $bride['oku'] ?? 'TIDAK', $bride['mualaf'] ?? 'TIDAK',
            $bride['marital_status'] ?? 'DARA', $bride['education'] ?? '', $bride['religious_edu'] ?? 'DIPLOMA',
            $bride['addr1'] ?? '', $bride['addr2'] ?? '', $bride['postcode'] ?? '',
            $bride['city'] ?? '', $bride['district'] ?? '', $bride['state'] ?? '',
            $bride['job_type'] ?? 'KERAJAAN', $bride['job'] ?? '', $bride['income'] ?? 0.00,
            $bride['work_addr'] ?? '', $bride['work_phone'] ?? ''
        ]);

        // 4. wali_details (Wali)
        $stmt = $db->prepare("
            INSERT INTO wali_details (application_id, full_name, ic_no, relationship, phone, address_1, address_2, postcode, city, state, wakalah_status)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
            ON DUPLICATE KEY UPDATE
                full_name = VALUES(full_name), ic_no = VALUES(ic_no), relationship = VALUES(relationship),
                phone = VALUES(phone), address_1 = VALUES(address_1), address_2 = VALUES(address_2), postcode = VALUES(postcode),
                city = VALUES(city), state = VALUES(state), wakalah_status = VALUES(wakalah_status)
        ");
        $stmt->execute([
            $appId,
            $wali['name'] ?? '', $wali['ic'] ?? '', $wali['rel'] ?? 'BAPA KANDUNG',
            $wali['phone'] ?? '', $wali['addr1'] ?? '', $wali['addr2'] ?? '',
            $wali['postcode'] ?? '', $wali['city'] ?? '', $wali['state'] ?? '',
            $wali['wakalah_status'] ?? 'SENDIRI'
        ]);

        // 5. marriage_ceremony
        $stmt = $db->prepare("
            INSERT INTO marriage_ceremony (application_id, proposed_date, proposed_time, venue_type, venue_name, venue_address, mahar_type, mahar_amount, mahar_desc, assigned_jurunikah, jurunikah_kariah, jurunikah_tauliah)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
            ON DUPLICATE KEY UPDATE
                proposed_date = VALUES(proposed_date), proposed_time = VALUES(proposed_time),
                venue_type = VALUES(venue_type), venue_name = VALUES(venue_name), venue_address = VALUES(venue_address),
                mahar_type = VALUES(mahar_type), mahar_amount = VALUES(mahar_amount), mahar_desc = VALUES(mahar_desc),
                assigned_jurunikah = VALUES(assigned_jurunikah), jurunikah_kariah = VALUES(jurunikah_kariah)
        ");
        $stmt->execute([
            $appId,
            $ceremony['date'] ?? null, $ceremony['time'] ?? '10:00 Pagi',
            $ceremony['venue_type'] ?? 'Kediaman', $ceremony['venue_name'] ?? 'Kediaman Pengantin Perempuan',
            $ceremony['venue_address'] ?? '', $ceremony['mahar_type'] ?? 'Tunai',
            $ceremony['mahar_amount'] ?? 0.00, $ceremony['mahar_desc'] ?? '1 DINAR EMAS',
            $ceremony['jurunikah'] ?? 'Ustaz Ahmad Fadhil', $ceremony['kariah'] ?? 'Masjid Padang Sebang',
            $ceremony['tauliah'] ?? 'JNK-MLK-2024-041'
        ]);

        // 6. payments (Langkah 6)
        $stmt = $db->prepare("
            INSERT INTO payments (application_id, receipt_no, invoice_no, amount, payment_method, bank_name, smart_card_opted, payment_status, transaction_ref)
            VALUES (?, ?, ?, ?, ?, ?, ?, 'LULUS', ?)
            ON DUPLICATE KEY UPDATE
                receipt_no = VALUES(receipt_no), amount = VALUES(amount), payment_method = VALUES(payment_method),
                bank_name = VALUES(bank_name), smart_card_opted = VALUES(smart_card_opted), payment_status = VALUES(payment_status)
        ");
        $stmt->execute([
            $appId,
            $payment['receipt_no'] ?? ('MLK-KEW38-' . date('Y') . '-' . rand(100000, 999999)),
            $payment['invoice_no'] ?? ('INV-' . date('Y') . '-JAIM-' . rand(10000, 99999)),
            $payment['amount'] ?? 70.00,
            $payment['method'] ?? 'FPX',
            $payment['bank'] ?? 'Maybank2u',
            $payment['smart_card'] ?? 1,
            $payment['trans_ref'] ?? ('FPX-AUTH-' . rand(100000, 999999))
        ]);

        $db->commit();
        return $appId;
    } catch (Exception $e) {
        $db->rollBack();
        error_log("dbSaveFullApplication Error: " . $e->getMessage());
        return false;
    }
}

/**
 * 5. TEMU JANJI & AKAD: Save Appointment and 2 Witnesses
 */
function dbSaveAppointment($refNo, $bookingRef, $date, $timeSlot, $venue, $notes, $witness1, $witness2) {
    if (!empty($refNo)) {
        $hasW1 = !empty(trim((string)($witness1['name'] ?? '')));
        $hasW2 = !empty(trim((string)($witness2['name'] ?? '')));
        $wCount = ($hasW1 ? 1 : 0) + ($hasW2 ? 1 : 0);
        dbSaveRegisteredApplication([
            'reference_no' => $refNo,
            'booking_ref' => $bookingRef,
            'appointment_date' => $date,
            'interview_time' => $timeSlot,
            'interview_venue' => $venue,
            'saksi_status' => $wCount === 2 ? '2 Saksi Lengkap' : ($wCount === 1 ? '1 Saksi Didaftarkan' : ''),
            'saksi_keterangan' => $wCount > 0 ? 'Rekod Temu Janji & Saksi Disimpan' : ''
        ]);
    }
    $db = getDB();
    if (!$db) return !empty($refNo);

    try {
        $stmtApp = $db->prepare("SELECT id FROM marriage_applications WHERE reference_no = ?");
        $stmtApp->execute([$refNo]);
        $appId = $stmtApp->fetchColumn();

        if (!$appId) return false;

        $db->beginTransaction();

        // 1. Appointment
        $stmt = $db->prepare("
            INSERT INTO interview_appointments (application_id, booking_ref, appointment_date, time_slot, venue, officer_name, special_notes, status)
            VALUES (?, ?, ?, ?, ?, 'Ustaz Kariah JAIM Alor Gajah', ?, 'DISAHKAN')
            ON DUPLICATE KEY UPDATE
                booking_ref = VALUES(booking_ref),
                appointment_date = VALUES(appointment_date),
                time_slot = VALUES(time_slot),
                venue = VALUES(venue),
                special_notes = VALUES(special_notes),
                status = VALUES(status)
        ");
        $stmt->execute([$appId, $bookingRef, $date, $timeSlot, $venue, $notes]);

        $stmtAptId = $db->prepare("SELECT id FROM interview_appointments WHERE application_id = ?");
        $stmtAptId->execute([$appId]);
        $aptId = $stmtAptId->fetchColumn();

        // Clear existing witnesses for this application before re-inserting
        $db->prepare("DELETE FROM witnesses WHERE application_id = ?")->execute([$appId]);

        // 2. Witnesses
        if (!empty($witness1['name'])) {
            $stmtW1 = $db->prepare("
                INSERT INTO witnesses (application_id, appointment_id, witness_number, full_name, ic_no, relationship, phone, address, verification_status)
                VALUES (?, ?, 1, ?, ?, ?, ?, ?, 'DISAHKAN')
            ");
            $stmtW1->execute([$appId, $aptId, $witness1['name'], $witness1['ic'] ?? '', $witness1['rel'] ?? '', $witness1['phone'] ?? '', $witness1['addr'] ?? '']);
        }

        if (!empty($witness2['name'])) {
            $stmtW2 = $db->prepare("
                INSERT INTO witnesses (application_id, appointment_id, witness_number, full_name, ic_no, relationship, phone, address, verification_status)
                VALUES (?, ?, 2, ?, ?, ?, ?, ?, 'DISAHKAN')
            ");
            $stmtW2->execute([$appId, $aptId, $witness2['name'], $witness2['ic'] ?? '', $witness2['rel'] ?? '', $witness2['phone'] ?? '', $witness2['addr'] ?? '']);
        }

        $db->commit();
        return true;
    } catch (Exception $e) {
        $db->rollBack();
        error_log("dbSaveAppointment Error: " . $e->getMessage());
        return false;
    }
}

/**
 * 6. SAKSI: Get Witnesses for Application
 */
function dbGetWitnesses($appId) {
    $db = getDB();
    if (!$db) return [];

    try {
        $stmt = $db->prepare("SELECT * FROM witnesses WHERE application_id = ? ORDER BY witness_number ASC");
        $stmt->execute([$appId]);
        return $stmt->fetchAll() ?: [];
    } catch (Exception $e) {
        error_log("dbGetWitnesses Error: " . $e->getMessage());
        return [];
    }
}

/**
 * 7. PEGAWAI JABATAN: Get Application Queue for Officer (DB + JSON Registry Merged)
 */
function dbGetOfficerQueue($stateFilter = 'Semua') {
    $normFilter = ($stateFilter !== 'Semua' && !empty($stateFilter)) ? dbNormalizeStateName($stateFilter) : 'Semua';
    $results = [];
    $seenRefs = [];

    $db = getDB();
    if ($db) {
        try {
            $sql = "SELECT a.id, a.reference_no, a.state_jurisdiction as state, a.kariah_zone as kariah, a.status, a.approval_phase, a.ic_verification_status, a.created_at,
                           g.full_name as groom_name, g.ic_no as groom_ic,
                           b.full_name as bride_name, b.ic_no as bride_ic,
                           c.proposed_date as akad_date,
                           p.amount as fee_amount, p.payment_status,
                           apt.booking_ref, apt.appointment_date, apt.status as interview_status
                    FROM marriage_applications a
                    LEFT JOIN applicant_details g ON a.id = g.application_id
                    LEFT JOIN bride_details b ON a.id = b.application_id
                    LEFT JOIN marriage_ceremony c ON a.id = c.application_id
                    LEFT JOIN payments p ON a.id = p.application_id
                    LEFT JOIN interview_appointments apt ON a.id = apt.application_id
                    WHERE 1=1 ";

            $params = [];
            if ($normFilter !== 'Semua') {
                $sql .= " AND a.state_jurisdiction LIKE ? ";
                $params[] = "%$normFilter%";
            }

            $sql .= " ORDER BY a.id DESC ";

            $stmt = $db->prepare($sql);
            $stmt->execute($params);
            $rows = $stmt->fetchAll() ?: [];
            foreach ($rows as $r) {
                $results[] = $r;
                if (!empty($r['reference_no'])) {
                    $seenRefs[$r['reference_no']] = true;
                }
            }
        } catch (Exception $e) {
            error_log("dbGetOfficerQueue Error: " . $e->getMessage());
        }
    }

    // Merge registered records from JSON registry store
    $store = dbReadJsonStore('app_registry.json');
    foreach (array_reverse($store, true) as $rec) {
        $ref = $rec['reference_no'] ?? '';
        if ($ref === '' || isset($seenRefs[$ref])) continue;
        $recState = dbNormalizeStateName($rec['groom_state'] ?? ($rec['state'] ?? 'Melaka'));
        if ($normFilter !== 'Semua' && strcasecmp($recState, $normFilter) !== 0) {
            continue;
        }
        $seenRefs[$ref] = true;
        $results[] = [
            'id' => $rec['id'] ?? crc32($ref),
            'reference_no' => $ref,
            'state' => $recState,
            'kariah' => $rec['kariah_zone'] ?? '-',
            'status' => $rec['status'] ?? 'DRAF',
            'approval_phase' => isset($rec['approval_phase']) ? (int)$rec['approval_phase'] : 0,
            'ic_verification_status' => 'MENUNGGU_SEMAKAN',
            'created_at' => $rec['created_at'] ?? date('Y-m-d H:i:s'),
            'groom_name' => $rec['full_name'] ?? 'Pemohon Baru',
            'groom_ic' => $rec['ic_no'] ?? '-',
            'bride_name' => $rec['bride_name'] ?? '-',
            'bride_ic' => $rec['bride_ic'] ?? '-',
            'akad_date' => $rec['akad_date'] ?? '-',
            'fee_amount' => 70.00,
            'payment_status' => 'SELESAI'
        ];
    }

    return $results;
}

/**
 * 7B. SHARED QUEUE BUILDER FOR STATE PORTALS
 */
if (!function_exists('dbBuildStateOfficerQueue')) {
    function dbBuildStateOfficerQueue($stateName, $rawQueue = [], $sessionPrefix = 'app_status_') {
        if (session_status() === PHP_SESSION_NONE) @session_start();
        $normState = dbNormalizeStateName($stateName);
        $dbQueue = dbGetOfficerQueue($normState);
        $dbRefs = [];
        foreach ($dbQueue as $dbRow) {
            if (!empty($dbRow['reference_no'])) {
                $dbRefs[$dbRow['reference_no']] = $dbRow;
            }
        }

        // Sync static demo items with DB if present
        foreach ($rawQueue as &$rItem) {
            $ref = $rItem['ref'] ?? '';
            if ($ref !== '' && isset($dbRefs[$ref])) {
                $dbRow = $dbRefs[$ref];
                if (($dbRow['approval_phase'] ?? 0) >= 4 || ($dbRow['status'] ?? '') === 'LULUS') {
                    $rItem['status'] = 'Approved';
                    $_SESSION[$sessionPrefix . $rItem['id']] = 'Approved';
                }
                if (!empty($dbRow['groom_name'])) $rItem['groom_name'] = $dbRow['groom_name'];
                if (!empty($dbRow['groom_ic'])) $rItem['groom_ic'] = $dbRow['groom_ic'];
                if (!empty($dbRow['bride_name'])) $rItem['bride_name'] = $dbRow['bride_name'];
                if (!empty($dbRow['bride_ic'])) $rItem['bride_ic'] = $dbRow['bride_ic'];
                if (!empty($dbRow['kariah'])) $rItem['kariah'] = $dbRow['kariah'];
                unset($dbRefs[$ref]);
            }
        }
        unset($rItem);

        // Prepend any newly registered applicants for this state
        $extraQueue = [];
        $nextId = 100;
        foreach ($dbRefs as $dbRow) {
            $nextId++;
            $rowId = $dbRow['id'] ?? $nextId;
            $rowRef = $dbRow['reference_no'];
            $isApproved = (($dbRow['approval_phase'] ?? 0) >= 4 || ($dbRow['status'] ?? '') === 'LULUS' || ($_SESSION[$sessionPrefix . $rowId] ?? '') === 'Approved');
            $extraQueue[] = [
                'id' => $rowId,
                'ref' => $rowRef,
                'state' => $normState,
                'district' => $normState,
                'division' => $normState,
                'agency' => $normState . ' (Pemohon Berdaftar)',
                'groom_name' => $dbRow['groom_name'] ?: 'Pemohon Baru',
                'groom_ic' => $dbRow['groom_ic'] ?: '-',
                'bride_name' => $dbRow['bride_name'] ?: 'Pasangan Pengantin',
                'bride_ic' => $dbRow['bride_ic'] ?: '-',
                'kariah' => $dbRow['kariah'] ?: ('Kariah ' . $normState),
                'akad_date' => !empty($dbRow['akad_date']) ? date('d M Y', strtotime($dbRow['akad_date'])) : 'Akan Ditetapkan',
                'fee_status' => 'RM ' . number_format((float)($dbRow['fee_amount'] ?? 70), 2) . ' (Lulus FPX)',
                'docs_status' => 'Menunggu Semakan Pegawai',
                'status' => $isApproved ? 'Approved' : 'Pending',
                'is_registered' => true
            ];
        }

        $combined = array_merge($extraQueue, $rawQueue);
        $finalQueue = [];
        $totalPending = 0;
        $totalApproved = 0;

        foreach ($combined as $item) {
            $curStatus = $_SESSION[$sessionPrefix . $item['id']] ?? ($item['status'] ?? 'Pending');
            if (($item['ref'] ?? '') === 'MNK-2025-04821' && !empty($_SESSION['app_verified_MNK'])) {
                $curStatus = 'Approved';
            }
            $item['status'] = $curStatus;
            if ($curStatus === 'Approved') $totalApproved++;
            else $totalPending++;
            $finalQueue[] = $item;
        }

        return [
            'queue' => $finalQueue,
            'total_pending' => $totalPending,
            'total_approved' => $totalApproved
        ];
    }
}

/**
 * 8. PEGAWAI JABATAN: Approve / Verify Application (Single)
 */
function dbOfficerApprove($appIdentifier, $officerName, $stateDept, $decision = 'LULUS', $notes = '') {
    $newStatus = ($decision === 'LULUS') ? 'LULUS' : 'DITOLAK';
    $newPhase = ($decision === 'LULUS') ? 4 : 3;

    // Sync JSON registry fallback
    $store = dbReadJsonStore('app_registry.json');
    $updatedStore = false;
    foreach ($store as $refKey => &$rec) {
        if (strcasecmp($refKey, (string)$appIdentifier) === 0 || (string)($rec['id'] ?? '') === (string)$appIdentifier) {
            $rec['status'] = $newStatus;
            $rec['approval_phase'] = $newPhase;
            $rec['officer_name'] = $officerName;
            $rec['officer_notes'] = $notes;
            $updatedStore = true;
        }
    }
    unset($rec);
    if ($updatedStore) {
        dbWriteJsonStore('app_registry.json', $store);
    }
    if (function_exists('dbAppendAuditLog')) {
        dbAppendAuditLog('PENGESAHAN_PERMOHONAN', 'pegawai', (string)$appIdentifier, $newStatus, $officerName . ' (' . $stateDept . '): ' . ($notes ?: $decision));
    }

    $db = getDB();
    if (!$db) return $updatedStore;

    try {
        $db->beginTransaction();

        $appId = null;
        if (is_numeric($appIdentifier)) {
            $appId = (int)$appIdentifier;
            $stmt = $db->prepare("
                UPDATE marriage_applications 
                SET status = ?, approval_phase = ?, ic_verification_status = 'DISAHKAN', updated_at = NOW()
                WHERE id = ?
            ");
            $stmt->execute([$newStatus, $newPhase, $appId]);
        } else {
            $stmtGet = $db->prepare("SELECT id FROM marriage_applications WHERE reference_no = ?");
            $stmtGet->execute([$appIdentifier]);
            $appId = $stmtGet->fetchColumn();

            if ($appId) {
                $stmt = $db->prepare("
                    UPDATE marriage_applications 
                    SET status = ?, approval_phase = ?, ic_verification_status = 'DISAHKAN', updated_at = NOW()
                    WHERE id = ?
                ");
                $stmt->execute([$newStatus, $newPhase, $appId]);
            }
        }

        if ($appId) {
            $stmtLog = $db->prepare("
                INSERT INTO officer_reviews (application_id, officer_name, state_department, action_type, decision, notes)
                VALUES (?, ?, ?, 'PENGESAHAN_PERMOHONAN', ?, ?)
            ");
            $stmtLog->execute([$appId, $officerName, $stateDept, $decision, $notes]);
        }

        $db->commit();
        return true;
    } catch (Exception $e) {
        $db->rollBack();
        error_log("dbOfficerApprove Error: " . $e->getMessage());
        return false;
    }
}

/**
 * 9. PEGAWAI JABATAN: Bulk Approve Applications
 */
function dbOfficerBulkApprove($officerName, $stateDept, $stateFilter = 'Semua') {
    $normFilter = ($stateFilter !== 'Semua' && !empty($stateFilter)) ? dbNormalizeStateName($stateFilter) : 'Semua';
    $store = dbReadJsonStore('app_registry.json');
    $updatedStore = false;
    foreach ($store as &$rec) {
        $recState = dbNormalizeStateName($rec['groom_state'] ?? ($rec['state'] ?? 'Melaka'));
        if ($normFilter === 'Semua' || strcasecmp($recState, $normFilter) === 0) {
            $rec['status'] = 'LULUS';
            $rec['approval_phase'] = 4;
            $rec['officer_name'] = $officerName;
            $updatedStore = true;
        }
    }
    unset($rec);
    if ($updatedStore) {
        dbWriteJsonStore('app_registry.json', $store);
    }
    if (function_exists('dbAppendAuditLog')) {
        dbAppendAuditLog('PENGESAHAN_PUKAL', 'pegawai', $normFilter, 'LULUS', $officerName . ' (' . $stateDept . '): Kelulusan pukal negeri ' . $normFilter, $normFilter !== 'Semua' ? $normFilter : '');
    }

    $db = getDB();
    if (!$db) return $updatedStore;

    try {
        $db->beginTransaction();

        $sql = "UPDATE marriage_applications SET status = 'LULUS', approval_phase = 4, ic_verification_status = 'DISAHKAN', updated_at = NOW() WHERE 1=1 ";
        $params = [];
        if ($normFilter !== 'Semua') {
            $sql .= " AND state_jurisdiction LIKE ? ";
            $params[] = "%$normFilter%";
        }
        $stmt = $db->prepare($sql);
        $stmt->execute($params);

        $sqlFetch = "SELECT id FROM marriage_applications WHERE status = 'LULUS' ";
        if ($normFilter !== 'Semua') {
            $sqlFetch .= " AND state_jurisdiction LIKE ? ";
        }
        $stmtFetch = $db->prepare($sqlFetch);
        $stmtFetch->execute($params);
        $appIds = $stmtFetch->fetchAll(PDO::FETCH_COLUMN);

        $stmtLog = $db->prepare("
            INSERT INTO officer_reviews (application_id, officer_name, state_department, action_type, decision, notes)
            VALUES (?, ?, ?, 'KELULUSAN_PUKAL', 'LULUS', 'Diluluskan secara pukal oleh Pegawai Pentadbiran Jabatan')
        ");
        foreach ($appIds as $id) {
            $stmtLog->execute([$id, $officerName, $stateDept]);
        }

        $db->commit();
        return true;
    } catch (Exception $e) {
        $db->rollBack();
        error_log("dbOfficerBulkApprove Error: " . $e->getMessage());
        return false;
    }
}

/**
 * 10. PEGAWAI JABATAN: Reset All Applications (Testing Mode)
 */
function dbOfficerResetAll() {
    $db = getDB();
    if (!$db) return false;

    try {
        $db->query("UPDATE marriage_applications SET status = 'DIHANTAR', approval_phase = 3, ic_verification_status = 'MENUNGGU_SEMAKAN'");
        $db->query("DELETE FROM officer_reviews");
        return true;
    } catch (Exception $e) {
        error_log("dbOfficerResetAll Error: " . $e->getMessage());
        return false;
    }
}

/**
 * 11. SECURITY: Timing-attack safe password verification
 */
if (!function_exists('verifyUserPassword')) {
    function verifyUserPassword($inputPassword, $storedPassword) {
        if (empty($inputPassword) || empty($storedPassword)) {
            return false;
        }
        $info = password_get_info($storedPassword);
        if (!empty($info['algo'])) {
            return password_verify($inputPassword, $storedPassword);
        }
        return hash_equals((string)$storedPassword, (string)$inputPassword);
    }
}

/**
 * 12. DOKUMEN SOKONGAN & PEGAWAI PENTADBIRAN MENGIKUT NEGERI
 */
if (!function_exists('dbGetOfficerForState')) {
    function dbGetOfficerForState($stateName = 'Melaka') {
        $clean = strtoupper(trim((string)$stateName));

        if (strpos($clean, 'SABAH') !== false) {
            return [
                'state' => 'Sabah',
                'name' => 'Ustaz Mohd Radzi bin Haji Abdullah',
                'dept' => 'Jabatan Hal Ehwal Agama Islam Negeri Sabah (JHEAINS)',
                'system' => 'Negeri Mandiri',
                'url' => 'pegawaiSabah.php',
                'contact' => '088-210100',
                'badge' => 'Sabah (JHEAINS)',
                'label' => 'Sabah (JHEAINS)'
            ];
        } elseif (strpos($clean, 'SARAWAK') !== false) {
            return [
                'state' => 'Sarawak',
                'name' => 'Ustaz Abang Kassim bin Abang Salleh',
                'dept' => 'Jabatan Agama Islam Sarawak (JAIS)',
                'system' => 'Negeri Mandiri',
                'url' => 'pegawaiSarawak.php',
                'contact' => '082-507000',
                'badge' => 'Sarawak (JAIS)',
                'label' => 'Sarawak (JAIS)'
            ];
        } elseif (strpos($clean, 'PINANG') !== false || strpos($clean, 'PENANG') !== false) {
            return [
                'state' => 'Pulau Pinang',
                'name' => 'Ustaz Wan Khairul Azhar bin Wan Mahmod',
                'dept' => 'Jabatan Hal Ehwal Agama Islam Pulau Pinang (JHEAIPP)',
                'system' => 'Negeri Mandiri',
                'url' => 'pegawaiPenang.php',
                'contact' => '04-2505555',
                'badge' => 'Pulau Pinang (JHEAIPP)',
                'label' => 'Pulau Pinang (JHEAIPP)'
            ];
        } elseif (strpos($clean, 'PAHANG') !== false) {
            return [
                'state' => 'Pahang',
                'name' => 'Ustaz Haji Megat Zulkifli bin Megat Hashim',
                'dept' => 'Jabatan Agama Islam Pahang (JAIP)',
                'system' => 'Negeri Mandiri',
                'url' => 'pegawaiPahang.php',
                'contact' => '09-5142233',
                'badge' => 'Pahang (JAIP)',
                'label' => 'Pahang (JAIP)'
            ];
        } elseif (strpos($clean, 'KELANTAN') !== false) {
            return [
                'state' => 'Kelantan',
                'name' => 'Ustaz Nik Azman bin Nik Daud',
                'dept' => 'Jabatan Hal Ehwal Agama Islam Negeri Kelantan (JAHEAIK)',
                'system' => 'Negeri Mandiri',
                'url' => 'pegawaiKelantan.php',
                'contact' => '09-7443633',
                'badge' => 'Kelantan (JAHEAIK)',
                'label' => 'Kelantan (JAHEAIK)'
            ];
        } elseif (strpos($clean, 'SELANGOR') !== false) {
            return [
                'state' => 'Selangor',
                'name' => 'Ustaz Ahmad Fauzi bin Hj. Ismail',
                'dept' => 'Jabatan Agama Islam Selangor (JAIS)',
                'system' => 'SPPIM',
                'url' => 'pegawaiSPPIM.php?negeri=Selangor',
                'contact' => '03-55143400',
                'badge' => 'Selangor (JAIS)',
                'label' => 'Selangor (JAIS)'
            ];
        } elseif (strpos($clean, 'JOHOR') !== false) {
            return [
                'state' => 'Johor',
                'name' => 'Ustaz Ahmad Fauzi bin Hj. Ismail',
                'dept' => 'Jabatan Agama Islam Negeri Johor (JAINJ)',
                'system' => 'SPPIM',
                'url' => 'pegawaiSPPIM.php?negeri=Johor',
                'contact' => '07-2282900',
                'badge' => 'Johor (JAINJ)',
                'label' => 'Johor (JAINJ)'
            ];
        } elseif (strpos($clean, 'SEMBILAN') !== false) {
            return [
                'state' => 'Negeri Sembilan',
                'name' => 'Ustaz Ahmad Fauzi bin Hj. Ismail',
                'dept' => 'Jabatan Hal Ehwal Agama Islam Negeri Sembilan (JHEIANS)',
                'system' => 'SPPIM',
                'url' => 'pegawaiSPPIM.php?negeri=' . urlencode('Negeri Sembilan'),
                'contact' => '06-7651400',
                'badge' => 'Negeri Sembilan (JHEIANS)',
                'label' => 'Negeri Sembilan (JHEIANS)'
            ];
        } elseif (strpos($clean, 'PERAK') !== false) {
            return [
                'state' => 'Perak',
                'name' => 'Ustaz Ahmad Fauzi bin Hj. Ismail',
                'dept' => 'Jabatan Agama Islam Perak (JAIPK)',
                'system' => 'SPPIM',
                'url' => 'pegawaiSPPIM.php?negeri=Perak',
                'contact' => '05-2081100',
                'badge' => 'Perak (JAIPK)',
                'label' => 'Perak (JAIPK)'
            ];
        } elseif (strpos($clean, 'KEDAH') !== false) {
            return [
                'state' => 'Kedah',
                'name' => 'Ustaz Ahmad Fauzi bin Hj. Ismail',
                'dept' => 'Jabatan Hal Ehwal Agama Islam Kedah (JAIK)',
                'system' => 'SPPIM',
                'url' => 'pegawaiSPPIM.php?negeri=Kedah',
                'contact' => '04-7331555',
                'badge' => 'Kedah (JAIK)',
                'label' => 'Kedah (JAIK)'
            ];
        } elseif (strpos($clean, 'PERLIS') !== false) {
            return [
                'state' => 'Perlis',
                'name' => 'Ustaz Ahmad Fauzi bin Hj. Ismail',
                'dept' => 'Jabatan Hal Ehwal Agama Islam Perlis (JAIPS)',
                'system' => 'SPPIM',
                'url' => 'pegawaiSPPIM.php?negeri=Perlis',
                'contact' => '04-9760200',
                'badge' => 'Perlis (JAIPS)',
                'label' => 'Perlis (JAIPS)'
            ];
        } elseif (strpos($clean, 'TERENGGANU') !== false) {
            return [
                'state' => 'Terengganu',
                'name' => 'Ustaz Ahmad Fauzi bin Hj. Ismail',
                'dept' => 'Jabatan Hal Ehwal Agama Terengganu (JHEAT)',
                'system' => 'SPPIM',
                'url' => 'pegawaiSPPIM.php?negeri=Terengganu',
                'contact' => '09-6252222',
                'badge' => 'Terengganu (JHEAT)',
                'label' => 'Terengganu (JHEAT)'
            ];
        } elseif (strpos($clean, 'PUTRAJAYA') !== false) {
            return [
                'state' => 'Putrajaya',
                'name' => 'Ustaz Mohd Faizal bin Dato’ Bakar',
                'dept' => 'Jabatan Agama Islam Wilayah Persekutuan Putrajaya (JAWI)',
                'system' => 'SPPIM',
                'url' => 'pegawaiSPPIM.php?negeri=Putrajaya',
                'contact' => '03-88842600',
                'badge' => 'W.P Putrajaya (JAWI)',
                'label' => 'W.P Putrajaya (JAWI)'
            ];
        } elseif (strpos($clean, 'LABUAN') !== false) {
            return [
                'state' => 'Labuan',
                'name' => 'Ustaz Mohd Faizal bin Dato’ Bakar',
                'dept' => 'Jabatan Agama Islam Wilayah Persekutuan Labuan (JAWI)',
                'system' => 'SPPIM',
                'url' => 'pegawaiSPPIM.php?negeri=Labuan',
                'contact' => '087-415311',
                'badge' => 'W.P Labuan (JAWI)',
                'label' => 'W.P Labuan (JAWI)'
            ];
        } elseif (strpos($clean, 'LUMPUR') !== false || strpos($clean, 'WILAYAH') !== false) {
            return [
                'state' => 'Kuala Lumpur',
                'name' => 'Ustaz Mohd Faizal bin Dato’ Bakar',
                'dept' => 'Jabatan Agama Islam Wilayah Persekutuan (JAWI)',
                'system' => 'SPPIM',
                'url' => 'pegawaiSPPIM.php?negeri=' . urlencode('Kuala Lumpur'),
                'contact' => '03-22749333',
                'badge' => 'W.P Kuala Lumpur (JAWI)',
                'label' => 'W.P Kuala Lumpur (JAWI)'
            ];
        } else {
            // Default Melaka (JAIM)
            return [
                'state' => 'Melaka',
                'name' => 'Ustaz Ahmad Fauzi bin Hj. Ismail',
                'dept' => 'Jabatan Agama Islam Melaka (JAIM)',
                'system' => 'SPPIM',
                'url' => 'pegawaiSPPIM.php?negeri=Melaka',
                'contact' => '06-3333333',
                'badge' => 'Melaka (JAIM)',
                'label' => 'Melaka (JAIM)'
            ];
        }
    }
}

/**
 * 13. DOKUMEN SOKONGAN: Simpan & Kemaskini Status Dokumen (Sesi + JSON + DB Mengikut Negeri)
 */
if (!function_exists('dbSaveUploadedDocument')) {
    function dbSaveUploadedDocument($docCode, $docName, $party, $state, $status = 'Pending', $fileName = '', $officerName = '', $remarks = '', $fileUrl = '') {
        if (session_status() === PHP_SESSION_NONE) @session_start();

        $normState = dbNormalizeStateName($state);
        $officerInfo = dbGetOfficerForState($normState);
        $now = date('d/m/Y H:i');

        $refNo = trim((string)($_SESSION['reference_no'] ?? ($_SESSION['registered_ref'] ?? 'MNK-2025-04821')));
        $applicantName = trim((string)($_SESSION['user_name'] ?? ($_SESSION['registered_name'] ?? 'Pemohon')));
        $applicantIc = trim((string)($_SESSION['user_ic'] ?? ($_SESSION['registered_ic'] ?? '020725-04-0041')));
        $storageKey = $normState . '|' . $refNo . '|' . $docCode;

        if (!isset($_SESSION['uploaded_documents'])) {
            $_SESSION['uploaded_documents'] = [];
        }

        // Standard sample files fallback
        $sampleMap = [
            'doc_1_l' => 'uploads/documents/doc_1_l_borang_kebenaran_lelaki.pdf',
            'doc_2_l' => 'uploads/documents/doc_2_l_mykad_pemohon_lelaki.pdf',
            'doc_3_l' => 'uploads/documents/doc_3_l_laporan_hiv_kkm_lelaki.pdf',
            'doc_4_l' => 'uploads/documents/doc_4_l_sijil_mbkp_jakim_lelaki.pdf',
            'doc_5_l' => 'uploads/documents/doc_5_l_perakuan_bujang_majikan.pdf',
            'doc_1_p' => 'uploads/documents/doc_1_p_borang_kebenaran_perempuan.pdf',
            'doc_2_p' => 'uploads/documents/doc_2_p_mykad_pasangan_perempuan.pdf',
            'doc_3_p' => 'uploads/documents/doc_3_p_laporan_hiv_kkm_perempuan.pdf',
            'doc_4_p' => 'uploads/documents/doc_4_p_sijil_mbkp_jakim_perempuan.pdf',
            'doc_5_p' => 'uploads/documents/doc_5_p_persetujuan_wali.pdf'
        ];

        $resolvedUrl = !empty($fileUrl) ? $fileUrl : (!empty($_SESSION['uploaded_documents'][$docCode]['file_url']) ? $_SESSION['uploaded_documents'][$docCode]['file_url'] : ($sampleMap[$docCode] ?? ''));

        $record = [
            'doc_key' => $storageKey,
            'doc_id' => $docCode,
            'doc_title' => $docName,
            'party' => strtoupper($party),
            'state' => $normState,
            'reference_no' => $refNo,
            'applicant_name' => $applicantName,
            'applicant_ic' => $applicantIc,
            'file_name' => $fileName ?: basename($resolvedUrl ?: ($docCode . '.pdf')),
            'file_path' => $resolvedUrl,
            'file_url' => $resolvedUrl,
            'file_size' => '1.45 MB',
            'uploaded_at' => $now,
            'approval_status' => $status,
            'officer_name' => $officerName ?: $officerInfo['name'],
            'officer_dept' => $officerInfo['dept'],
            'officer_url' => $officerInfo['url'],
            'remarks' => $remarks
        ];

        $_SESSION['uploaded_documents'][$docCode] = $record;

        // Persist across sessions/logins in JSON document registry
        $docStore = dbReadJsonStore('docs_registry.json');
        $docStore[$storageKey] = $record;
        dbWriteJsonStore('docs_registry.json', $docStore);

        // Also try saving to DB if table exists
        $db = getDB();
        if ($db) {
            try {
                $appId = 1;
                if (!empty($refNo)) {
                    $s = $db->prepare("SELECT id FROM marriage_applications WHERE reference_no = ?");
                    $s->execute([$refNo]);
                    $appId = $s->fetchColumn() ?: 1;
                }
                $dbStatus = ($status === 'Approved') ? 'DISAHKAN' : (($status === 'Rejected') ? 'BELUM_DIMUAT_NAIK' : 'DIMUAT_NAIK');
                $isVer = ($status === 'Approved') ? 1 : 0;
                $stmt = $db->prepare("
                    INSERT INTO application_documents (application_id, party, document_code, document_name, file_path, upload_status, verified_by_officer, uploaded_at)
                    VALUES (?, ?, ?, ?, ?, ?, ?, NOW())
                    ON DUPLICATE KEY UPDATE upload_status = VALUES(upload_status), verified_by_officer = VALUES(verified_by_officer), file_path = VALUES(file_path)
                ");
                $stmt->execute([$appId, strtoupper($party) === 'LELAKI' ? 'LELAKI' : 'PEREMPUAN', $docCode, $docName, $resolvedUrl ?: ($fileName ?: ($docCode . '.pdf')), $dbStatus, $isVer]);
            } catch (Exception $e) {
                error_log("dbSaveUploadedDocument DB Notice: " . $e->getMessage());
            }
        }

        return $record;
    }
}

/**
 * 14. DOKUMEN SOKONGAN: Ambil Semua Status Dokumen (Tapisan mengikut negeri atau rujukan pemohon)
 */
if (!function_exists('dbGetUploadedDocuments')) {
    function dbGetUploadedDocuments($stateFilter = '', $refFilter = '') {
        if (session_status() === PHP_SESSION_NONE) @session_start();

        $docStore = dbReadJsonStore('docs_registry.json');
        $sessionDocs = $_SESSION['uploaded_documents'] ?? [];

        // Merge any session-only docs not yet in store
        foreach ($sessionDocs as $code => $sDoc) {
            $sState = dbNormalizeStateName($sDoc['state'] ?? 'Melaka');
            $sRef = $sDoc['reference_no'] ?? 'MNK-2025-04821';
            $sKey = $sDoc['doc_key'] ?? ($sState . '|' . $sRef . '|' . ($sDoc['doc_id'] ?? $code));
            if (!isset($docStore[$sKey])) {
                $sDoc['doc_key'] = $sKey;
                $sDoc['state'] = $sState;
                $sDoc['reference_no'] = $sRef;
                $docStore[$sKey] = $sDoc;
            }
        }

        $stateFilter = trim((string)$stateFilter);
        $refFilter = trim((string)$refFilter);

        // Officer Mode: Tapis eksklusif mengikut negeri pegawai (kunci unik doc_key)
        if ($stateFilter !== '' && strcasecmp($stateFilter, 'Semua') !== 0) {
            $normTarget = dbNormalizeStateName($stateFilter);
            $filtered = [];
            foreach ($docStore as $key => $doc) {
                $docState = dbNormalizeStateName($doc['state'] ?? '');
                if ($docState !== '' && strcasecmp($docState, $normTarget) === 0) {
                    if ($refFilter === '' || strcasecmp($doc['reference_no'] ?? '', $refFilter) === 0) {
                        $filtered[$key] = $doc;
                    }
                }
            }
            return $filtered;
        }

        // Applicant Mode: Pulangkan dokumen pemohon mengikut doc_id
        $byCode = [];
        foreach ($docStore as $doc) {
            if ($refFilter !== '' && strcasecmp($doc['reference_no'] ?? '', $refFilter) !== 0) {
                continue;
            }
            $code = $doc['doc_id'] ?? '';
            if ($code !== '') {
                $byCode[$code] = $doc;
            }
        }
        return $byCode;
    }
}

/**
 * 15. DOKUMEN SOKONGAN: Kemaskini Kelulusan Pegawai (Mengikut Negeri Bidang Kuasa)
 */
if (!function_exists('dbUpdateDocApproval')) {
    function dbUpdateDocApproval($docKeyOrCode, $status = 'Approved', $officerName = '', $remarks = '', $state = '') {
        if (session_status() === PHP_SESSION_NONE) @session_start();
        if (!isset($_SESSION['uploaded_documents'])) {
            $_SESSION['uploaded_documents'] = [];
        }

        $targetState = $state !== '' ? dbNormalizeStateName($state) : '';
        $docStore = dbReadJsonStore('docs_registry.json');
        $matchedKey = null;

        if (isset($docStore[$docKeyOrCode])) {
            $matchedKey = $docKeyOrCode;
        } else {
            foreach ($docStore as $k => $doc) {
                $docId = $doc['doc_id'] ?? '';
                $docState = dbNormalizeStateName($doc['state'] ?? '');
                if ($docId === $docKeyOrCode && ($targetState === '' || strcasecmp($docState, $targetState) === 0)) {
                    $matchedKey = $k;
                    break;
                }
            }
        }

        if ($matchedKey !== null) {
            $existingState = dbNormalizeStateName($docStore[$matchedKey]['state'] ?? '');
            if ($targetState !== '' && $existingState !== '' && strcasecmp($existingState, $targetState) !== 0) {
                return false; // Halang pegawai negeri lain ubah dokumen negeri berbeza
            }
            $docStore[$matchedKey]['approval_status'] = $status;
            if (!empty($officerName)) {
                $docStore[$matchedKey]['officer_name'] = $officerName;
            }
            if (!empty($remarks)) {
                $docStore[$matchedKey]['remarks'] = $remarks;
            }
            $docStore[$matchedKey]['reviewed_at'] = date('d/m/Y H:i');
            dbWriteJsonStore('docs_registry.json', $docStore);

            $docCode = $docStore[$matchedKey]['doc_id'] ?? $docKeyOrCode;
            if (isset($_SESSION['uploaded_documents'][$docCode])) {
                $_SESSION['uploaded_documents'][$docCode] = $docStore[$matchedKey];
            }
            return true;
        }

        if (isset($_SESSION['uploaded_documents'][$docKeyOrCode])) {
            $existingState = dbNormalizeStateName($_SESSION['uploaded_documents'][$docKeyOrCode]['state'] ?? '');
            if ($targetState !== '' && $existingState !== '' && strcasecmp($existingState, $targetState) !== 0) {
                return false;
            }
            $_SESSION['uploaded_documents'][$docKeyOrCode]['approval_status'] = $status;
            if (!empty($officerName)) $_SESSION['uploaded_documents'][$docKeyOrCode]['officer_name'] = $officerName;
            if (!empty($remarks)) $_SESSION['uploaded_documents'][$docKeyOrCode]['remarks'] = $remarks;
            $_SESSION['uploaded_documents'][$docKeyOrCode]['reviewed_at'] = date('d/m/Y H:i');
            return true;
        }

        return false;
    }
}

/**
 * 16. DOKUMEN SOKONGAN: Luluskan Semua Dokumen Sokongan Negeri Berkenaan
 */
if (!function_exists('dbApproveAllUploadedDocs')) {
    function dbApproveAllUploadedDocs($officerName = '', $state = '') {
        if (session_status() === PHP_SESSION_NONE) @session_start();
        if (!isset($_SESSION['uploaded_documents'])) {
            $_SESSION['uploaded_documents'] = [];
        }

        $targetState = ($state !== '' && strcasecmp($state, 'Semua') !== 0) ? dbNormalizeStateName($state) : '';
        $officerInfo = !empty($targetState) ? dbGetOfficerForState($targetState) : ['name' => $officerName ?: 'Pegawai Pentadbiran Jabatan Agama Islam', 'dept' => 'Jabatan Agama Islam', 'url' => 'pegawaiSPPIM.php'];
        $actOfficer = $officerName ?: $officerInfo['name'];
        $now = date('d/m/Y H:i');

        $docStore = dbReadJsonStore('docs_registry.json');
        foreach ($docStore as $key => &$doc) {
            $docState = dbNormalizeStateName($doc['state'] ?? '');
            if ($targetState !== '' && strcasecmp($docState, $targetState) !== 0) {
                continue;
            }
            $doc['approval_status'] = 'Approved';
            $doc['officer_name'] = $actOfficer;
            $doc['reviewed_at'] = $now;
            $doc['remarks'] = 'Disahkan dan diluluskan sepenuhnya oleh Pegawai Pentadbiran (' . ($targetState ?: 'Negeri') . ')';
            $code = $doc['doc_id'] ?? '';
            if ($code !== '' && isset($_SESSION['uploaded_documents'][$code]) && strcasecmp(dbNormalizeStateName($_SESSION['uploaded_documents'][$code]['state'] ?? ''), $docState) === 0) {
                $_SESSION['uploaded_documents'][$code] = $doc;
            }
        }
        unset($doc);
        dbWriteJsonStore('docs_registry.json', $docStore);

        foreach ($_SESSION['uploaded_documents'] as $code => &$doc) {
            $docState = dbNormalizeStateName($doc['state'] ?? '');
            if ($targetState !== '' && strcasecmp($docState, $targetState) !== 0) {
                continue;
            }
            $doc['approval_status'] = 'Approved';
            $doc['officer_name'] = $actOfficer;
            $doc['reviewed_at'] = $now;
            $doc['remarks'] = 'Disahkan dan diluluskan sepenuhnya oleh Pegawai Pentadbiran (' . ($targetState ?: 'Negeri') . ')';
        }
        unset($doc);

        $db = getDB();
        if ($db) {
            try {
                if ($targetState !== '') {
                    $stmt = $db->prepare("
                        UPDATE application_documents ad
                        INNER JOIN marriage_applications ma ON ad.application_id = ma.id
                        SET ad.upload_status = 'DISAHKAN', ad.verified_by_officer = 1
                        WHERE ma.state_jurisdiction LIKE ?
                    ");
                    $stmt->execute(["%$targetState%"]);
                } else {
                    $db->query("UPDATE application_documents SET upload_status = 'DISAHKAN', verified_by_officer = 1 WHERE 1=1");
                }
            } catch (Exception $e) {
                error_log("dbApproveAllUploadedDocs DB Notice: " . $e->getMessage());
            }
        }

        return true;
    }
}

/**
 * 17. DOKUMEN SOKONGAN: Set Semula / Padam Dokumen
 */
if (!function_exists('dbResetUploadedDocsByState')) {
    function dbResetUploadedDocsByState($state = '') {
        if (session_status() === PHP_SESSION_NONE) @session_start();
        $targetState = ($state !== '' && strcasecmp($state, 'Semua') !== 0) ? dbNormalizeStateName($state) : '';

        $docStore = dbReadJsonStore('docs_registry.json');
        foreach ($docStore as $key => &$doc) {
            $docState = dbNormalizeStateName($doc['state'] ?? '');
            if ($targetState === '' || strcasecmp($docState, $targetState) === 0) {
                $doc['approval_status'] = 'Pending';
                $doc['remarks'] = '';
            }
        }
        unset($doc);
        dbWriteJsonStore('docs_registry.json', $docStore);

        if (!empty($_SESSION['uploaded_documents'])) {
            foreach ($_SESSION['uploaded_documents'] as $code => &$doc) {
                $docState = dbNormalizeStateName($doc['state'] ?? '');
                if ($targetState === '' || strcasecmp($docState, $targetState) === 0) {
                    $doc['approval_status'] = 'Pending';
                    $doc['remarks'] = '';
                }
            }
            unset($doc);
        }
        return true;
    }
}

if (!function_exists('dbDeleteUploadedDocument')) {
    function dbDeleteUploadedDocument($docCode, $refNo = '') {
        if (session_status() === PHP_SESSION_NONE) @session_start();
        if (isset($_SESSION['uploaded_documents'][$docCode])) {
            unset($_SESSION['uploaded_documents'][$docCode]);
        }
        $docStore = dbReadJsonStore('docs_registry.json');
        $changed = false;
        foreach ($docStore as $k => $doc) {
            if (($doc['doc_id'] ?? '') === $docCode && ($refNo === '' || strcasecmp($doc['reference_no'] ?? '', $refNo) === 0)) {
                unset($docStore[$k]);
                $changed = true;
            }
        }
        if ($changed) {
            dbWriteJsonStore('docs_registry.json', $docStore);
        }
        return true;
    }
}

/**
 * 18. PENTADBIR SISTEM: Rekod & Ambil Log Audit Sistem (Pemohon, Pegawai & Admin)
 */
if (!function_exists('dbAppendAuditLog')) {
    function dbAppendAuditLog($action, $role, $identifier, $status, $notes = '', $state = '') {
        $logs = dbReadJsonStore('security_audit.json');
        if (!is_array($logs)) {
            $logs = [];
        }
        $cleanId = (string)$identifier;
        $masked = (strlen($cleanId) > 8 && preg_match('/^\d{6}/', $cleanId))
            ? substr($cleanId, 0, 4) . '****' . substr($cleanId, -2)
            : $cleanId;

        array_unshift($logs, [
            'id' => uniqid('aud_', true),
            'timestamp' => date('Y-m-d H:i:s'),
            'ip' => $_SERVER['REMOTE_ADDR'] ?? '127.0.0.1',
            'action' => (string)$action,
            'role' => strtolower((string)$role),
            'identifier' => $masked,
            'status' => (string)$status,
            'state' => !empty($state) ? dbNormalizeStateName($state) : '',
            'notes' => (string)$notes
        ]);

        if (count($logs) > 200) {
            $logs = array_slice($logs, 0, 200);
        }
        return dbWriteJsonStore('security_audit.json', $logs);
    }
}

if (!function_exists('dbGetAuditLogs')) {
    function dbGetAuditLogs($limit = 60, $roleFilter = '') {
        $logs = dbReadJsonStore('security_audit.json');
        if (!is_array($logs)) {
            $logs = [];
        }

        // Gabungkan rekod officer_reviews daripada MySQL jika ada
        $db = getDB();
        if ($db) {
            try {
                $stmt = $db->query("
                    SELECT o.action_type, o.officer_name, o.state_department, o.decision, o.notes, o.reviewed_at, a.reference_no, a.state_jurisdiction
                    FROM officer_reviews o
                    LEFT JOIN marriage_applications a ON o.application_id = a.id
                    ORDER BY o.reviewed_at DESC
                    LIMIT 40
                ");
                $dbRows = $stmt->fetchAll() ?: [];
                foreach ($dbRows as $r) {
                    $logs[] = [
                        'id' => 'db_rev_' . ($r['reference_no'] ?? '') . '_' . ($r['reviewed_at'] ?? ''),
                        'timestamp' => $r['reviewed_at'] ?? date('Y-m-d H:i:s'),
                        'ip' => 'MySQL-DB',
                        'action' => $r['action_type'] ?? 'PENGESAHAN_PERMOHONAN',
                        'role' => 'pegawai',
                        'identifier' => $r['reference_no'] ?? ($r['officer_name'] ?? 'Pegawai'),
                        'status' => $r['decision'] ?? 'LULUS',
                        'state' => !empty($r['state_jurisdiction']) ? dbNormalizeStateName($r['state_jurisdiction']) : '',
                        'notes' => ($r['officer_name'] ?? 'Pegawai') . ' • ' . ($r['state_department'] ?? '') . (!empty($r['notes']) ? ' — ' . $r['notes'] : '')
                    ];
                }
            } catch (Exception $e) {
                // Abaikan jika jadual tidak wujud atau DB luar talian
            }
        }

        if ($roleFilter !== '' && strcasecmp($roleFilter, 'Semua') !== 0) {
            $logs = array_values(array_filter($logs, function($item) use ($roleFilter) {
                return strcasecmp($item['role'] ?? '', $roleFilter) === 0;
            }));
        }

        usort($logs, function($a, $b) {
            return strcmp((string)($b['timestamp'] ?? ''), (string)($a['timestamp'] ?? ''));
        });

        return array_slice($logs, 0, max(1, (int)$limit));
    }
}

/**
 * 19. PENTADBIR SISTEM: Ambil Semua Dokumen Sokongan Merentas 16 Negeri
 */
if (!function_exists('dbGetAllUploadedDocuments')) {
    function dbGetAllUploadedDocuments($stateFilter = '', $statusFilter = '', $refFilter = '') {
        if (session_status() === PHP_SESSION_NONE) @session_start();
        $docStore = dbReadJsonStore('docs_registry.json');
        $sessionDocs = $_SESSION['uploaded_documents'] ?? [];

        foreach ($sessionDocs as $code => $sDoc) {
            $sState = dbNormalizeStateName($sDoc['state'] ?? 'Melaka');
            $sRef = $sDoc['reference_no'] ?? 'MNK-2025-04821';
            $sKey = $sDoc['doc_key'] ?? ($sState . '|' . $sRef . '|' . ($sDoc['doc_id'] ?? $code));
            if (!isset($docStore[$sKey])) {
                $sDoc['doc_key'] = $sKey;
                $sDoc['state'] = $sState;
                $sDoc['reference_no'] = $sRef;
                $docStore[$sKey] = $sDoc;
            }
        }

        $normState = ($stateFilter !== '' && strcasecmp($stateFilter, 'Semua') !== 0) ? dbNormalizeStateName($stateFilter) : '';
        $statusFilter = trim((string)$statusFilter);
        $refFilter = trim((string)$refFilter);

        $rows = [];
        foreach ($docStore as $key => $doc) {
            $dState = dbNormalizeStateName($doc['state'] ?? 'Melaka');
            if ($normState !== '' && strcasecmp($dState, $normState) !== 0) {
                continue;
            }
            $dStatus = $doc['approval_status'] ?? 'Pending';
            if ($statusFilter !== '' && strcasecmp($statusFilter, 'Semua') !== 0 && strcasecmp($dStatus, $statusFilter) !== 0) {
                continue;
            }
            $dRef = $doc['reference_no'] ?? '';
            if ($refFilter !== '' && strcasecmp($dRef, $refFilter) !== 0) {
                continue;
            }
            $doc['doc_key'] = $doc['doc_key'] ?? $key;
            $doc['state'] = $dState;
            $rows[] = $doc;
        }

        usort($rows, function($a, $b) {
            return strcmp((string)($b['uploaded_at'] ?? ''), (string)($a['uploaded_at'] ?? ''));
        });
        return $rows;
    }
}

/**
 * 20. PENTADBIR SISTEM: Direktori Rasmi 16 Negeri & Pegawai Pentadbiran
 */
if (!function_exists('dbGetAdminSystemStateDirectory')) {
    function dbGetAdminSystemStateDirectory() {
        $map = [
            ['state' => 'Melaka',          'officer_id' => 'JAIM_PEG_081',  'officer_name' => 'Ustaz Ahmad Fauzi bin Hj. Ismail'],
            ['state' => 'Selangor',        'officer_id' => 'JAIS_SGR_01',   'officer_name' => 'Ustaz Mohd Hafizuddin bin Razak'],
            ['state' => 'Negeri Sembilan', 'officer_id' => 'JHEAINS_NS_01', 'officer_name' => 'Ustaz Mohd Ridzuan bin Othman'],
            ['state' => 'Perak',           'officer_id' => 'JAIPK_PRK_01',  'officer_name' => 'Ustaz Abdul Halim bin Mat Yusof'],
            ['state' => 'Kedah',           'officer_id' => 'JAIK_KDH_01',   'officer_name' => 'Ustaz Syed Mohd Azlan bin Syed Ali'],
            ['state' => 'Perlis',          'officer_id' => 'JAIPS_PLS_01',  'officer_name' => 'Ustaz Khairul Anuar bin Che Mat'],
            ['state' => 'Terengganu',      'officer_id' => 'JHEAT_TRG_01',  'officer_name' => 'Ustaz Wan Mohd Fairuz bin Wan Salleh'],
            ['state' => 'Johor',           'officer_id' => 'JAINJ_JHR_01',  'officer_name' => 'Ustaz Haji Sulaiman bin Mohamad'],
            ['state' => 'Kuala Lumpur',    'officer_id' => 'JAWI_PEG_081',  'officer_name' => 'Ustaz Mohd Faizal bin Dato’ Bakar'],
            ['state' => 'Putrajaya',       'officer_id' => 'JAWI_PJY_01',   'officer_name' => 'Ustaz Mohd Faizal bin Dato’ Bakar'],
            ['state' => 'Labuan',          'officer_id' => 'JAWI_LBN_01',   'officer_name' => 'Ustaz Mohd Faizal bin Dato’ Bakar'],
            ['state' => 'Sabah',           'officer_id' => 'JHEAINS_SB_01', 'officer_name' => 'Ustaz Mohd Radzi bin Haji Abdullah'],
            ['state' => 'Sarawak',         'officer_id' => 'JAIS_SW_02',    'officer_name' => 'Ustaz Abang Kassim bin Abang Salleh'],
            ['state' => 'Pulau Pinang',    'officer_id' => 'JHEAIPP_PG_03', 'officer_name' => 'Ustaz Wan Khairul Azhar bin Wan Mahmod'],
            ['state' => 'Pahang',          'officer_id' => 'JAIP_PH_04',    'officer_name' => 'Ustaz Haji Megat Zulkifli bin Megat Hashim'],
            ['state' => 'Kelantan',        'officer_id' => 'JAHEIK_KT_05',  'officer_name' => 'Ustaz Nik Azman bin Nik Daud'],
        ];

        $dir = [];
        foreach ($map as $row) {
            $info = dbGetOfficerForState($row['state']);
            $dir[] = array_merge($info, [
                'state' => $row['state'],
                'officer_id' => $row['officer_id'],
                'name' => $row['officer_name']
            ]);
        }
        return $dir;
    }
}
?>
