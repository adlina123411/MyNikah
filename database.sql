-- ====================================================================
-- SISTEM PENGURUSAN PERKAHWINAN ISLAM BERSEPADU (MyNikah)
-- Skema Pangkalan Data Bersepadu (Relational Database)
-- Disambungkan Sepenuhnya: 
-- Daftar Akaun > Log Masuk > Papan Pemuka > Permohonan Baru > 
-- Status Kelulusan > Temu Janji & Akad > Pegawai Jabatan
-- ====================================================================

CREATE DATABASE IF NOT EXISTS `mynikah_navigator` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE `mynikah_navigator`;

-- Matikan pemeriksaan foreign key semasa pembinaan jadual
SET FOREIGN_KEY_CHECKS = 0;

-- --------------------------------------------------------------------
-- 1. JADUAL PENGGUNA & AKAUN (Daftar Akaun & Log Masuk)
-- --------------------------------------------------------------------
DROP TABLE IF EXISTS `users`;
CREATE TABLE `users` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `ic_no` VARCHAR(20) NOT NULL UNIQUE COMMENT 'Nombor MyKad Pemohon atau ID Pegawai',
    `full_name` VARCHAR(150) NOT NULL COMMENT 'Nama Penuh Mengikut MyKad',
    `email` VARCHAR(150) NULL,
    `phone_no` VARCHAR(30) NULL,
    `mother_name` VARCHAR(150) NULL COMMENT 'Nama Ibu Kandung untuk Pengesahan JPN',
    `password` VARCHAR(255) NOT NULL COMMENT 'Kata Laluan Disulitkan (Hash) atau Teks Demo',
    `role` ENUM('pemohon', 'pegawai', 'admin') NOT NULL DEFAULT 'pemohon',
    `state` VARCHAR(50) DEFAULT 'Melaka' COMMENT 'Negeri Bidang Kuasa / Pendaftaran',
    `department` VARCHAR(150) NULL COMMENT 'Jabatan contohnya JAIM / JAIS / JHEAINS / JAWI',
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX `idx_users_ic` (`ic_no`),
    INDEX `idx_users_role` (`role`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------------------
-- 2. JADUAL UTAMA PERMOHONAN NIKAH (Permohonan Baru & Papan Pemuka)
-- --------------------------------------------------------------------
DROP TABLE IF EXISTS `marriage_applications`;
CREATE TABLE `marriage_applications` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `reference_no` VARCHAR(30) NOT NULL UNIQUE COMMENT 'No. Rujukan Borang contohnya MNK-2025-04821',
    `user_id` INT NOT NULL COMMENT 'ID Pengguna Pemohon (FK)',
    `state_jurisdiction` VARCHAR(50) NOT NULL DEFAULT 'Melaka' COMMENT 'Negeri Pendaftaran Permohonan',
    `kariah_zone` VARCHAR(150) NULL COMMENT 'Zon Kariah Masjid',
    `status` ENUM('DRAF', 'DIHANTAR', 'MENUNGGU_PENGESAHAN', 'LULUS', 'DITOLAK') NOT NULL DEFAULT 'DRAF',
    `approval_phase` INT NOT NULL DEFAULT 1 COMMENT 'Fasa 1 hingga 5',
    `ic_verification_status` ENUM('MENUNGGU_SEMAKAN', 'DISAHKAN', 'PERLU_PEMBETULAN') NOT NULL DEFAULT 'MENUNGGU_SEMAKAN',
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT `fk_app_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
    INDEX `idx_app_ref` (`reference_no`),
    INDEX `idx_app_state` (`state_jurisdiction`),
    INDEX `idx_app_status` (`status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------------------
-- 3. JADUAL BUTIRAN PEMOHON / LELAKI (Langkah 1)
-- --------------------------------------------------------------------
DROP TABLE IF EXISTS `applicant_details`;
CREATE TABLE `applicant_details` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `application_id` INT NOT NULL UNIQUE,
    `ic_no` VARCHAR(20) NOT NULL,
    `full_name` VARCHAR(150) NOT NULL,
    `birth_date` DATE NULL,
    `birth_place` VARCHAR(100) NULL,
    `email` VARCHAR(150) NULL,
    `phone` VARCHAR(30) NULL,
    `citizenship` VARCHAR(50) DEFAULT 'WARGANEGARA',
    `oku_status` VARCHAR(10) DEFAULT 'TIDAK',
    `mualaf_status` VARCHAR(10) DEFAULT 'TIDAK',
    `marital_status` VARCHAR(50) DEFAULT 'TERUNA',
    `education_level` VARCHAR(100) NULL,
    `religion_education` VARCHAR(100) NULL,
    `address_1` VARCHAR(255) NULL,
    `address_2` VARCHAR(255) NULL,
    `postcode` VARCHAR(10) NULL,
    `city` VARCHAR(100) NULL,
    `district` VARCHAR(100) NULL,
    `state` VARCHAR(50) NULL,
    `job_type` VARCHAR(100) NULL,
    `job_name` VARCHAR(100) NULL,
    `income` DECIMAL(10,2) DEFAULT 0.00,
    `work_address` TEXT NULL,
    `work_phone` VARCHAR(30) NULL,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT `fk_applicant_app` FOREIGN KEY (`application_id`) REFERENCES `marriage_applications` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------------------
-- 4. JADUAL BUTIRAN PASANGAN / PEREMPUAN (Langkah 2)
-- --------------------------------------------------------------------
DROP TABLE IF EXISTS `bride_details`;
CREATE TABLE `bride_details` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `application_id` INT NOT NULL UNIQUE,
    `ic_no` VARCHAR(20) NOT NULL,
    `full_name` VARCHAR(150) NOT NULL,
    `birth_date` DATE NULL,
    `birth_place` VARCHAR(100) NULL,
    `email` VARCHAR(150) NULL,
    `phone` VARCHAR(30) NULL,
    `citizenship` VARCHAR(50) DEFAULT 'WARGANEGARA',
    `oku_status` VARCHAR(10) DEFAULT 'TIDAK',
    `mualaf_status` VARCHAR(10) DEFAULT 'TIDAK',
    `marital_status` VARCHAR(50) DEFAULT 'DARA',
    `education_level` VARCHAR(100) NULL,
    `religion_education` VARCHAR(100) NULL,
    `address_1` VARCHAR(255) NULL,
    `address_2` VARCHAR(255) NULL,
    `postcode` VARCHAR(10) NULL,
    `city` VARCHAR(100) NULL,
    `district` VARCHAR(100) NULL,
    `state` VARCHAR(50) NULL,
    `job_type` VARCHAR(100) NULL,
    `job_name` VARCHAR(100) NULL,
    `income` DECIMAL(10,2) DEFAULT 0.00,
    `work_address` TEXT NULL,
    `work_phone` VARCHAR(30) NULL,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT `fk_bride_app` FOREIGN KEY (`application_id`) REFERENCES `marriage_applications` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------------------
-- 5. JADUAL BUTIRAN WALI MUJBIR (Langkah 3)
-- --------------------------------------------------------------------
DROP TABLE IF EXISTS `wali_details`;
CREATE TABLE `wali_details` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `application_id` INT NOT NULL UNIQUE,
    `full_name` VARCHAR(150) NOT NULL,
    `ic_no` VARCHAR(20) NOT NULL,
    `relationship` VARCHAR(100) DEFAULT 'Bapa Kandung',
    `phone` VARCHAR(30) NULL,
    `address_1` VARCHAR(255) NULL,
    `address_2` VARCHAR(255) NULL,
    `postcode` VARCHAR(10) NULL,
    `city` VARCHAR(100) NULL,
    `state` VARCHAR(50) NULL,
    `wakalah_status` VARCHAR(20) DEFAULT 'TIDAK',
    `wakil_name` VARCHAR(150) NULL,
    `wakil_ic` VARCHAR(20) NULL,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT `fk_wali_app` FOREIGN KEY (`application_id`) REFERENCES `marriage_applications` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------------------
-- 6. JADUAL CADANGAN MAJLIS AKAD NIKAH (Langkah 4)
-- --------------------------------------------------------------------
DROP TABLE IF EXISTS `marriage_ceremony`;
CREATE TABLE `marriage_ceremony` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `application_id` INT NOT NULL UNIQUE,
    `proposed_date` DATE NULL,
    `proposed_time` VARCHAR(50) NULL,
    `venue_type` VARCHAR(50) DEFAULT 'Kediaman',
    `venue_name` VARCHAR(150) NULL,
    `venue_address` TEXT NULL,
    `mahar_type` VARCHAR(50) DEFAULT 'Tunai',
    `mahar_amount` DECIMAL(10,2) DEFAULT 0.00,
    `mahar_desc` VARCHAR(150) NULL,
    `hantaran_amount` DECIMAL(10,2) DEFAULT 0.00,
    `assigned_jurunikah` VARCHAR(150) NULL,
    `jurunikah_kariah` VARCHAR(150) NULL,
    `jurunikah_tauliah` VARCHAR(50) NULL,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT `fk_ceremony_app` FOREIGN KEY (`application_id`) REFERENCES `marriage_applications` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------------------
-- 7. JADUAL TRANSAKSI PEMBAYARAN FI & RESIT KEW. 38 (Langkah 6)
-- --------------------------------------------------------------------
DROP TABLE IF EXISTS `payments`;
CREATE TABLE `payments` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `application_id` INT NOT NULL UNIQUE,
    `receipt_no` VARCHAR(50) NOT NULL UNIQUE COMMENT 'No. Resit Perbendaharaan Rasmi Kew. 38',
    `invoice_no` VARCHAR(50) NULL,
    `amount` DECIMAL(10,2) NOT NULL DEFAULT 70.00,
    `payment_method` VARCHAR(50) DEFAULT 'FPX',
    `bank_name` VARCHAR(100) NULL,
    `smart_card_opted` TINYINT(1) DEFAULT 0,
    `payment_status` ENUM('MENUNGGU', 'LULUS', 'GAGAL') DEFAULT 'LULUS',
    `transaction_ref` VARCHAR(100) NULL,
    `paid_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT `fk_payment_app` FOREIGN KEY (`application_id`) REFERENCES `marriage_applications` (`id`) ON DELETE CASCADE,
    INDEX `idx_receipt_no` (`receipt_no`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------------------
-- 8. JADUAL TEMU JANJI KARIAH (Temu Janji & Akad)
-- --------------------------------------------------------------------
DROP TABLE IF EXISTS `interview_appointments`;
CREATE TABLE `interview_appointments` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `application_id` INT NOT NULL UNIQUE,
    `booking_ref` VARCHAR(50) NOT NULL UNIQUE COMMENT 'No. Siri contohnya TMD-2025-JAIM-7841',
    `appointment_date` DATE NULL,
    `time_slot` VARCHAR(100) NULL,
    `venue` VARCHAR(150) NULL,
    `officer_name` VARCHAR(150) NULL,
    `presence_groom` TINYINT(1) DEFAULT 1,
    `presence_bride` TINYINT(1) DEFAULT 1,
    `presence_wali` TINYINT(1) DEFAULT 1,
    `presence_witnesses` TINYINT(1) DEFAULT 1,
    `special_notes` TEXT NULL,
    `status` ENUM('BELUM_DITEMPAH', 'DIJADUALKAN', 'DISAHKAN', 'SELESAI', 'BATAL') DEFAULT 'DIJADUALKAN',
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT `fk_appointment_app` FOREIGN KEY (`application_id`) REFERENCES `marriage_applications` (`id`) ON DELETE CASCADE,
    INDEX `idx_booking_ref` (`booking_ref`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------------------
-- 9. JADUAL 2 ORANG SAKSI PERKAHWINAN (Temu Janji & Akad)
-- --------------------------------------------------------------------
DROP TABLE IF EXISTS `witnesses`;
CREATE TABLE `witnesses` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `application_id` INT NOT NULL,
    `appointment_id` INT NULL,
    `witness_number` INT NOT NULL COMMENT '1: Saksi Pihak Lelaki, 2: Saksi Pihak Perempuan',
    `full_name` VARCHAR(150) NOT NULL,
    `ic_no` VARCHAR(20) NOT NULL,
    `relationship` VARCHAR(100) NULL,
    `phone` VARCHAR(30) NULL,
    `address` TEXT NULL,
    `verification_status` ENUM('MENUNGGU', 'DISAHKAN', 'TOLAK') DEFAULT 'MENUNGGU',
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT `fk_witness_app` FOREIGN KEY (`application_id`) REFERENCES `marriage_applications` (`id`) ON DELETE CASCADE,
    CONSTRAINT `fk_witness_apt` FOREIGN KEY (`appointment_id`) REFERENCES `interview_appointments` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------------------
-- 10. JADUAL TINDAKAN & AUDIT PEGAWAI JABATAN (Pegawai Jabatan)
-- --------------------------------------------------------------------
DROP TABLE IF EXISTS `officer_reviews`;
CREATE TABLE `officer_reviews` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `application_id` INT NOT NULL,
    `officer_id` INT NULL,
    `officer_name` VARCHAR(150) NOT NULL,
    `state_department` VARCHAR(100) NOT NULL COMMENT 'Contoh: Melaka (JAIM)',
    `action_type` VARCHAR(50) NOT NULL COMMENT 'SEMAK_IC, LULUSKAN, TOLAK, KEMASKINI_FASA',
    `decision` ENUM('LULUS', 'DITOLAK', 'PERLU_TINDAKAN') NOT NULL DEFAULT 'LULUS',
    `notes` TEXT NULL,
    `reviewed_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT `fk_review_app` FOREIGN KEY (`application_id`) REFERENCES `marriage_applications` (`id`) ON DELETE CASCADE,
    CONSTRAINT `fk_review_user` FOREIGN KEY (`officer_id`) REFERENCES `users` (`id`) ON DELETE SET NULL,
    INDEX `idx_review_dept` (`state_department`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------------------
-- 11. JADUAL DOKUMEN SOKONGAN PERMOHONAN
-- --------------------------------------------------------------------
DROP TABLE IF EXISTS `application_documents`;
CREATE TABLE `application_documents` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `application_id` INT NOT NULL,
    `party` ENUM('LELAKI', 'PEREMPUAN') NOT NULL,
    `document_code` VARCHAR(50) NOT NULL,
    `document_name` VARCHAR(255) NOT NULL,
    `is_mandatory` TINYINT(1) DEFAULT 1,
    `file_path` VARCHAR(255) NULL,
    `upload_status` ENUM('BELUM_DIMUAT_NAIK', 'DIMUAT_NAIK', 'DISAHKAN') DEFAULT 'BELUM_DIMUAT_NAIK',
    `verified_by_officer` TINYINT(1) DEFAULT 0,
    `uploaded_at` DATETIME NULL,
    CONSTRAINT `fk_docs_app` FOREIGN KEY (`application_id`) REFERENCES `marriage_applications` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Hidupkan semula pemeriksaan foreign key
SET FOREIGN_KEY_CHECKS = 1;

-- ====================================================================
-- DATA AWALAN / SEEDING CONTOH
-- Menyediakan akaun sedia ada untuk ujian lancar:
-- 1. Pemohon Demo: Muhammad Adlii bin Mohd Nizam (020725-04-0041 / MNK-2025-04821)
-- 2. Pegawai SPPIM & Pegawai 5 Negeri Khas (Sabah, Sarawak, Penang, Pahang, Kelantan)
-- 3. Pentadbir Sistem (admin)
-- ====================================================================

-- A. PENGGUNA AWALAN
INSERT INTO `users` (`id`, `ic_no`, `full_name`, `email`, `phone_no`, `mother_name`, `password`, `role`, `state`, `department`) VALUES
(1, '020725-04-0041', 'MUHAMMAD ADLII BIN MOHD NIZAM', 'adliinizam77@gmail.com', '011-23456789', 'ZAINAB BINTI ISMAIL', 'password123', 'pemohon', 'Melaka', 'JAIM'),
(2, 'JAIM_PEG_081', 'Ustaz Ahmad Fauzi bin Hj. Ismail', 'fauzi@jaim.gov.my', '06-3333333', NULL, 'pegawai123', 'pegawai', 'Melaka', 'Jabatan Agama Islam Melaka (JAIM) / SPPIM'),
(3, 'JHEAINS_SB_01', 'Ustaz Mohd Radzi bin Haji Abdullah', 'radzi@jheains.sabah.gov.my', '088-212345', NULL, 'pegawai123', 'pegawai', 'Sabah', 'Jabatan Hal Ehwal Agama Islam Negeri Sabah (JHEAINS)'),
(4, 'JAIS_SW_02', 'Ustaz Abang Kassim bin Abang Salleh', 'kassim@jais.sarawak.gov.my', '082-445566', NULL, 'pegawai123', 'pegawai', 'Sarawak', 'Jabatan Agama Islam Sarawak (JAIS)'),
(5, 'JHEAIPP_PG_03', 'Ustaz Wan Khairul Azhar bin Wan Mahmod', 'khairul@jheaipp.gov.my', '04-2612345', NULL, 'pegawai123', 'pegawai', 'Pulau Pinang', 'Jabatan Hal Ehwal Agama Islam Pulau Pinang (JHEAIPP)'),
(6, 'JAIP_PH_04', 'Ustaz Haji Megat Zulkifli bin Megat Hashim', 'megat@jaip.pahang.gov.my', '09-5141234', NULL, 'pegawai123', 'pegawai', 'Pahang', 'Jabatan Agama Islam Pahang (JAIP)'),
(7, 'JAHEIK_KT_05', 'Ustaz Nik Azman bin Nik Daud', 'nikazman@jaheik.gov.my', '09-7481234', NULL, 'pegawai123', 'pegawai', 'Kelantan', 'Jabatan Hal Ehwal Agama Islam Kelantan (JAHEIK)'),
(8, 'admin', 'Pentadbir Sistem MyNikah', 'admin@mynikah.gov.my', '03-88864000', NULL, 'admin123', 'admin', 'Kuala Lumpur', 'JAKIM / MyDigital ID')
ON DUPLICATE KEY UPDATE `full_name`=VALUES(`full_name`);

-- B. CONTOH REKOD PERMOHONAN BERSEPADU (Adlii & Farizah)
INSERT INTO `marriage_applications` (`id`, `reference_no`, `user_id`, `state_jurisdiction`, `kariah_zone`, `status`, `approval_phase`, `ic_verification_status`) VALUES
(1, 'MNK-2025-04821', 1, 'Melaka', 'Masjid Padang Sebang, Alor Gajah', 'DIHANTAR', 3, 'MENUNGGU_SEMAKAN')
ON DUPLICATE KEY UPDATE `status`=VALUES(`status`);

INSERT INTO `applicant_details` (`application_id`, `ic_no`, `full_name`, `birth_date`, `birth_place`, `email`, `phone`, `citizenship`, `marital_status`, `education_level`, `address_1`, `address_2`, `postcode`, `city`, `district`, `state`, `job_name`, `income`) VALUES
(1, '020725-04-0041', 'MUHAMMAD ADLII BIN MOHD NIZAM', '2002-07-25', 'Melaka', 'adliinizam77@gmail.com', '011-23456789', 'WARGANEGARA', 'TERUNA', 'IJAZAH SARJANA MUDA', 'No. 12, Jalan Keramat', 'Taman Sebang Mutiara', '78000', 'Alor Gajah', 'Alor Gajah', 'Melaka', 'Pegawai Teknologi Maklumat', 3800.00)
ON DUPLICATE KEY UPDATE `full_name`=VALUES(`full_name`);

INSERT INTO `bride_details` (`application_id`, `ic_no`, `full_name`, `birth_date`, `birth_place`, `email`, `phone`, `citizenship`, `marital_status`, `education_level`, `address_1`, `address_2`, `postcode`, `city`, `district`, `state`, `job_name`, `income`) VALUES
(1, '021128-01-2012', 'NUR FARIZAH NATASYA BINTI HAMZAH', '2002-11-28', 'Johor', 'farizah.natasya@gmail.com', '019-8765432', 'WARGANEGARA', 'DARA', 'DIPLOMA', 'PD 651, Lorong 7', 'Taman Sebang Mutiara', '78000', 'Alor Gajah', 'Alor Gajah', 'Melaka', 'Penolong Pegawai Tadbir', 2900.00)
ON DUPLICATE KEY UPDATE `full_name`=VALUES(`full_name`);

INSERT INTO `wali_details` (`application_id`, `full_name`, `ic_no`, `relationship`, `phone`, `address_1`, `address_2`, `postcode`, `city`, `state`) VALUES
(1, 'HAMZAH BIN JABAR', '680711-04-5283', 'Bapa Kandung', '013-9988776', 'PD 651, Lorong 7', 'Taman Sebang Mutiara', '78000', 'Alor Gajah', 'Melaka')
ON DUPLICATE KEY UPDATE `full_name`=VALUES(`full_name`);

INSERT INTO `marriage_ceremony` (`application_id`, `proposed_date`, `proposed_time`, `venue_type`, `venue_name`, `venue_address`, `mahar_type`, `mahar_amount`, `mahar_desc`, `assigned_jurunikah`, `jurunikah_kariah`, `jurunikah_tauliah`) VALUES
(1, '2025-04-04', '10:00 Pagi', 'Kediaman', 'Kediaman Pengantin Perempuan', 'PD651, Lorong 7, Taman Sebang Mutiara, 78000 Alor Gajah, Melaka', 'Tunai', 1000.00, '1 DINAR EMAS', 'Ustaz Ahmad Fadhil', 'Masjid Padang Sebang', 'JNK-MLK-2024-041')
ON DUPLICATE KEY UPDATE `proposed_date`=VALUES(`proposed_date`);

INSERT INTO `payments` (`application_id`, `receipt_no`, `invoice_no`, `amount`, `payment_method`, `bank_name`, `smart_card_opted`, `payment_status`, `transaction_ref`) VALUES
(1, 'MLK-KEW38-2025-098311', 'INV-2025-JAIM-98311', 70.00, 'FPX', 'Maybank2u', 1, 'LULUS', 'FPX-AUTH-889312')
ON DUPLICATE KEY UPDATE `receipt_no`=VALUES(`receipt_no`);

INSERT INTO `interview_appointments` (`application_id`, `booking_ref`, `appointment_date`, `time_slot`, `venue`, `officer_name`, `status`) VALUES
(1, 'TMD-2025-JAIM-7841', '2025-08-15', '10:00 Pagi - 10:45 Pagi (Sesi Pagi 2)', 'Balai Islam Masjid Padang Sebang', 'Ustaz Kariah JAIM Alor Gajah', 'DIJADUALKAN')
ON DUPLICATE KEY UPDATE `booking_ref`=VALUES(`booking_ref`);

INSERT INTO `witnesses` (`application_id`, `appointment_id`, `witness_number`, `full_name`, `ic_no`, `relationship`, `phone`, `address`, `verification_status`) VALUES
(1, 1, 1, 'AHMAD SHUKRI BIN MOHD NIZAM', '980412-04-5129', 'Abang Kandung Lelaki', '013-4458921', 'No. 13, Jalan DR 8, Taman Delima Raya, Bukit Baru, Melaka', 'DISAHKAN'),
(1, 1, 2, 'MOHD RAZIF BIN HAMZAH', '950920-01-6385', 'Abang Kandung Isteri', '019-7782341', 'PD 651, Lorong 7, Taman Sebang Mutiara, Alor Gajah, Melaka', 'DISAHKAN')
ON DUPLICATE KEY UPDATE `full_name`=VALUES(`full_name`);
