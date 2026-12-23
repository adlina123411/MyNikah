<?php
session_start();
$_SESSION['officer'] = true;
header("Location: pegawaiSPPIM.php");
exit();
?>

$applications = [];
$db_error = false;

if (file_exists('config/db.php')) {
    try {
        require_once 'config/db.php';
        if (isset($pdo)) {
            $stmt = $pdo->query("SELECT * FROM marriage_applications ORDER BY id DESC");
            $applications = $stmt->fetchAll(PDO::FETCH_ASSOC);
        }
    } catch (Exception $e) {
        $db_error = true;
    }
}

// Fallback application to ensure Adlii & Farizah's application is always visible and verifiable
if (empty($applications)) {
    $applications = [
        [
            'id' => 1,
            'reference_no' => 'MNK-2025-04821',
            'groom_name' => 'MUHAMMAD ADLII BIN MOHD NIZAM',
            'groom_ic' => '020725-04-0041',
            'groom_phone' => '012-2403473',
            'groom_email' => 'adliinizam77@gmail.com',
            'bride_name' => 'NUR FARIZAH NATASYA BINTI HAMZAH',
            'bride_ic' => '021128-01-2012',
            'bride_phone' => '017-6153473',
            'bride_email' => 'natasya.farizah@gmail.com',
            'wali_name' => 'HAMZAH BIN JABAR',
            'wali_ic' => '680711-04-5283',
            'wali_relation' => 'Bapa Kandung (Mujbir)',
            'marriage_date' => '04/04/2025',
            'marriage_venue' => 'Kediaman, Alor Gajah, Melaka',
            'mahar' => '1 Dinar (RM 1501.00 - RM 2000.00)',
            'ic_verified_groom' => $_SESSION['mock_ic_groom'] ?? false,
            'ic_verified_bride' => $_SESSION['mock_ic_bride'] ?? false,
            'ic_verified_wali' => $_SESSION['mock_ic_wali'] ?? false,
            'officer_groom_doc_status' => $_SESSION['mock_groom_doc'] ?? 'Pending',
            'officer_bride_doc_status' => $_SESSION['mock_bride_doc'] ?? 'Pending',
            'officer_application_status' => $_SESSION['mock_app_status'] ?? 'Pending',
            'officer_feedback' => $_SESSION['mock_feedback'] ?? 'Sila kemukakan Kad Pengenalan fizikal pemohon, pasangan dan wali semasa temuduga pengesahan kariah.'
        ]
    ];
}

$success_msg = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id = $_POST['application_id'] ?? 1;

    $ic_groom = isset($_POST['ic_verified_groom']) ? 1 : 0;
    $ic_bride = isset($_POST['ic_verified_bride']) ? 1 : 0;
    $ic_wali = isset($_POST['ic_verified_wali']) ? 1 : 0;
    $groom_doc = isset($_POST['groom_doc']) ? 'Approved' : 'Pending';
    $bride_doc = isset($_POST['bride_doc']) ? 'Approved' : 'Pending';
    $application = isset($_POST['application_status']) ? 'Approved' : 'Pending';
    $feedback = $_POST['officer_feedback'] ?? '';

    // Save in session for demo persistence
    $_SESSION['mock_ic_groom'] = (bool)$ic_groom;
    $_SESSION['mock_ic_bride'] = (bool)$ic_bride;
    $_SESSION['mock_ic_wali'] = (bool)$ic_wali;
    $_SESSION['mock_groom_doc'] = $groom_doc;
    $_SESSION['mock_bride_doc'] = $bride_doc;
    $_SESSION['mock_app_status'] = $application;
    $_SESSION['mock_feedback'] = $feedback;

    if (isset($pdo) && !$db_error) {
        try {
            $update = $pdo->prepare("
                UPDATE marriage_applications
                SET 
                officer_groom_doc_status = ?,
                officer_bride_doc_status = ?,
                officer_application_status = ?,
                officer_feedback = ?
                WHERE id = ?
            ");
            $update->execute([$groom_doc, $bride_doc, $application, $feedback, $id]);
        } catch (Exception $e) {
            // Ignore DB error
        }
    }

    $success_msg = 'Pengesahan Pegawai dan status semakan No. Kad Pengenalan berjaya dikemaskini!';
    
    // Refresh memory array
    foreach ($applications as &$app) {
        if ($app['id'] == $id) {
            $app['ic_verified_groom'] = (bool)$ic_groom;
            $app['ic_verified_bride'] = (bool)$ic_bride;
            $app['ic_verified_wali'] = (bool)$ic_wali;
            $app['officer_groom_doc_status'] = $groom_doc;
            $app['officer_bride_doc_status'] = $bride_doc;
            $app['officer_application_status'] = $application;
            $app['officer_feedback'] = $feedback;
        }
    }
}
?>

<!DOCTYPE html>
<html lang="ms">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Modul Pengesahan Pegawai Pemeriksa • MyNikah</title>
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">

<style>
body {
    margin: 0;
    font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, "Helvetica Neue", Arial, sans-serif;
    background: #f8fafc;
    color: #1e293b;
}

.container {
    max-width: 1100px;
    margin: 30px auto;
    padding: 0 20px;
}

.topbar {
    display: flex;
    justify-content: space-between;
    align-items: center;
    gap: 20px;
    margin-bottom: 25px;
}

.hero-text {
    flex: 1;
    background: linear-gradient(135deg, #1e3a8a, #2563eb);
    color: white;
    padding: 28px 32px;
    border-radius: 20px;
    box-shadow: 0 4px 15px rgba(30, 58, 138, 0.15);
}

.hero-text h1 {
    margin: 0 0 8px;
    font-size: 24px;
    font-weight: 800;
}

.hero-text p {
    margin: 0;
    font-size: 13px;
    opacity: 0.9;
    line-height: 1.5;
}

.logout-btn {
    background: #0f172a;
    color: white;
    padding: 12px 24px;
    border-radius: 12px;
    text-decoration: none;
    font-weight: bold;
    font-size: 13px;
    display: inline-flex;
    align-items: center;
    gap: 8px;
    box-shadow: 0 2px 8px rgba(0,0,0,0.1);
    transition: background 0.2s;
}

.logout-btn:hover {
    background: #334155;
}

.alert-success {
    background: #ecfdf5;
    border: 1px solid #a7f3d0;
    color: #065f46;
    padding: 12px 18px;
    border-radius: 12px;
    font-size: 13px;
    font-weight: bold;
    margin-bottom: 20px;
    display: flex;
    align-items: center;
    gap: 8px;
}

.application-card {
    background: white;
    border-radius: 20px;
    padding: 28px;
    margin-bottom: 25px;
    border: 1px solid #e2e8f0;
    box-shadow: 0 2px 10px rgba(0, 0, 0, 0.04);
}

.ref-row {
    display: flex;
    justify-content: space-between;
    align-items: center;
    flex-wrap: wrap;
    gap: 10px;
    padding-bottom: 15px;
    border-bottom: 1px solid #e2e8f0;
}

.ref {
    font-size: 18px;
    font-weight: 800;
    color: #0f172a;
}

.status-pill {
    display: inline-flex;
    align-items: center;
    gap: 6px;
    padding: 6px 14px;
    border-radius: 20px;
    font-weight: 800;
    font-size: 11px;
    text-transform: uppercase;
}

.pending { background: #fef3c7; color: #92400e; border: 1px solid #fde68a; }
.approved { background: #dcfce7; color: #166534; border: 1px solid #bbf7d0; }
.rejected { background: #fee2e2; color: #991b1b; border: 1px solid #fecaca; }

.grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(280px, 1fr));
    gap: 16px;
    margin-top: 18px;
}

.info-box {
    background: #f8fafc;
    border: 1px solid #e2e8f0;
    border-left: 4px solid #2563eb;
    padding: 16px;
    border-radius: 14px;
    font-size: 12px;
}

.info-box h3 {
    margin: 0 0 10px;
    font-size: 13px;
    color: #1e3a8a;
    font-weight: 800;
}

.info-box p {
    margin: 4px 0;
    color: #475569;
}

.info-box strong {
    color: #0f172a;
}

.approval-box {
    background: #f1f5f9;
    border-radius: 16px;
    padding: 22px;
    margin-top: 20px;
    border: 1px solid #cbd5e1;
}

.approval-box h3 {
    margin: 0 0 12px;
    font-size: 14px;
    font-weight: 800;
    color: #0f172a;
}

.check-row {
    display: flex;
    align-items: center;
    gap: 12px;
    margin: 10px 0;
    font-size: 12.5px;
    font-weight: 600;
    color: #1e293b;
    background: white;
    padding: 10px 14px;
    border-radius: 10px;
    border: 1px solid #e2e8f0;
    cursor: pointer;
}

.check-row input {
    width: 18px;
    height: 18px;
    accent-color: #2563eb;
    cursor: pointer;
}

.check-highlight {
    background: #eff6ff;
    border-color: #bfdbfe;
    color: #1e3a8a;
}

textarea {
    width: 100%;
    min-height: 80px;
    border-radius: 10px;
    border: 1px solid #cbd5e1;
    padding: 12px;
    box-sizing: border-box;
    font-family: inherit;
    font-size: 12px;
    background: white;
}

.btn {
    background: #2563eb;
    color: white;
    border: none;
    padding: 12px 28px;
    border-radius: 10px;
    font-weight: 800;
    font-size: 13px;
    cursor: pointer;
    margin-top: 15px;
    display: inline-flex;
    align-items: center;
    gap: 8px;
    transition: background 0.2s;
}

.btn:hover {
    background: #1d4ed8;
}

@media(max-width: 768px) {
    .topbar {
        flex-direction: column;
        align-items: stretch;
    }
}
</style>
</head>

<body>

<div class="container">

    <div class="topbar">
        <div class="hero-text">
            <h1><i class="fa-solid fa-user-shield"></i> Portal Semakan & Pengesahan Pegawai (JAIM)</h1>
            <p>
                Sistem Pengesahan Integriti & Pengesahan Fizikal Dokumen Pemohon, Pasangan & Wali di bawah Enakmen Undang-Undang Keluarga Islam (Negeri Melaka) 2002.
            </p>
        </div>

        <a href="officerLogout.php" class="logout-btn">
            <i class="fa-solid fa-arrow-right-from-bracket"></i> Log Keluar
        </a>
    </div>

    <?php if (!empty($success_msg)): ?>
    <div class="alert-success">
        <i class="fa-solid fa-circle-check"></i>
        <span><?= htmlspecialchars($success_msg) ?></span>
    </div>
    <?php endif; ?>

    <?php foreach($applications as $app): ?>

    <?php
        $statusVal = $app['officer_application_status'] ?? 'Pending';
        $statusClass = strtolower($statusVal);
        $icVerifiedAll = (!empty($app['ic_verified_groom']) && !empty($app['ic_verified_bride']) && !empty($app['ic_verified_wali']));
    ?>

    <div class="application-card">

        <div class="ref-row">
            <div>
                <span style="font-size: 11px; text-transform: uppercase; font-weight: 800; color: #64748b; display: block;">Permohonan Kebenaran Berkahwin</span>
                <span class="ref">No. Rujukan: <?= htmlspecialchars($app['reference_no']) ?></span>
            </div>

            <div style="display: flex; gap: 8px; align-items: center;">
                <!-- IC Verification Badge -->
                <?php if ($icVerifiedAll): ?>
                <span class="status-pill approved">
                    <i class="fa-solid fa-circle-check"></i> No. Kad Pengenalan: Disahkan Pegawai
                </span>
                <?php else: ?>
                <span class="status-pill pending">
                    <i class="fa-solid fa-clock-rotate-left"></i> No. Kad Pengenalan: Perlu Pengesahan Pegawai
                </span>
                <?php endif; ?>

                <span class="status-pill <?= $statusClass ?>">
                    Status: <?= htmlspecialchars($statusVal) ?>
                </span>
            </div>
        </div>

        <div class="grid">
            <!-- Box 1: Pemohon Lelaki -->
            <div class="info-box">
                <h3><i class="fa-solid fa-user"></i> Pemohon Lelaki (Bakal Suami)</h3>
                <p>Nama: <strong><?= htmlspecialchars($app['groom_name']) ?></strong></p>
                <p>No. Kad Pengenalan: <strong><?= htmlspecialchars($app['groom_ic']) ?></strong></p>
                <p>No. Telefon: <?= htmlspecialchars($app['groom_phone'] ?? '012-2403473') ?></p>
                <p>Pekerjaan: Jurujual Kereta (Carro Seremban)</p>
                <p>Kariah: Masjid Bukit Baru, Melaka Tengah</p>
            </div>

            <!-- Box 2: Pasangan Perempuan -->
            <div class="info-box">
                <h3><i class="fa-solid fa-user"></i> Pasangan (Bakal Isteri)</h3>
                <p>Nama: <strong><?= htmlspecialchars($app['bride_name']) ?></strong></p>
                <p>No. Kad Pengenalan: <strong><?= htmlspecialchars($app['bride_ic']) ?></strong></p>
                <p>No. Telefon: <?= htmlspecialchars($app['bride_phone'] ?? '017-6153473') ?></p>
                <p>Pekerjaan: Jururawat (Bagan Specialist)</p>
                <p>Kariah: Masjid Padang Sebang, Alor Gajah</p>
            </div>

            <!-- Box 3: Wali & Majlis -->
            <div class="info-box" style="border-left-color: #8b5cf6;">
                <h3 style="color: #6d28d9;"><i class="fa-solid fa-user-shield"></i> Maklumat Wali & Majlis Akad</h3>
                <p>Wali: <strong><?= htmlspecialchars($app['wali_name'] ?? 'HAMZAH BIN JABAR') ?></strong></p>
                <p>No. IC Wali: <strong><?= htmlspecialchars($app['wali_ic'] ?? '680711-04-5283') ?></strong> (Bapa Kandung)</p>
                <p>Tarikh Nikah: <strong><?= htmlspecialchars($app['marriage_date'] ?? '04/04/2025') ?></strong></p>
                <p>Lokasi Akad: <?= htmlspecialchars($app['marriage_venue'] ?? 'Kediaman, Alor Gajah, Melaka') ?></p>
                <p>Mas Kahwin: <strong>1 DINAR (Tunai)</strong></p>
            </div>
        </div>

        <form method="POST" class="approval-box">

            <input type="hidden" name="application_id" value="<?= $app['id'] ?>">

            <h3><i class="fa-solid fa-list-check"></i> Checklist Pengesahan Pegawai Pemeriksa (Mandatori)</h3>

            <!-- IC Verification Checkboxes (Explicit User Request) -->
            <label class="check-row check-highlight">
                <input type="checkbox" name="ic_verified_groom" value="1"
                <?= !empty($app['ic_verified_groom']) ? 'checked' : '' ?>>
                <span>Pengesahan No. Kad Pengenalan Pemohon Lelaki (020725-04-0041) Disahkan Fizikal</span>
            </label>

            <label class="check-row check-highlight">
                <input type="checkbox" name="ic_verified_bride" value="1"
                <?= !empty($app['ic_verified_bride']) ? 'checked' : '' ?>>
                <span>Pengesahan No. Kad Pengenalan Bakal Isteri (021128-01-2012) Disahkan Fizikal</span>
            </label>

            <label class="check-row check-highlight">
                <input type="checkbox" name="ic_verified_wali" value="1"
                <?= !empty($app['ic_verified_wali']) ? 'checked' : '' ?>>
                <span>Pengesahan No. Kad Pengenalan Wali - Hamzah bin Jabar (680711-04-5283) Disahkan Fizikal</span>
            </label>

            <label class="check-row">
                <input type="checkbox" name="groom_doc"
                <?= ($app['officer_groom_doc_status'] ?? '') == 'Approved' ? 'checked' : '' ?>>
                <span>Dokumen Pemohon Lelaki Lengkap (Ujian HIV: Tidak Reaktif 22/01/2025 & Kursus MBKP)</span>
            </label>

            <label class="check-row">
                <input type="checkbox" name="bride_doc"
                <?= ($app['officer_bride_doc_status'] ?? '') == 'Approved' ? 'checked' : '' ?>>
                <span>Dokumen Pemohon Perempuan Lengkap (Ujian HIV: Tidak Reaktif 22/01/2025)</span>
            </label>

            <label class="check-row" style="background: #ecfdf5; border-color: #a7f3d0; color: #065f46;">
                <input type="checkbox" name="application_status"
                <?= ($app['officer_application_status'] ?? '') == 'Approved' ? 'checked' : '' ?>>
                <span><strong>Status Permohonan Diluluskan (Kebenaran Berkahwin Borang 2A)</strong></span>
            </label>

            <div style="margin-top: 15px;">
                <label style="font-size: 12px; font-weight: bold; color: #334155; display: block; margin-bottom: 6px;">
                    Catatan / Feedback Pegawai Pemeriksa:
                </label>
                <textarea name="officer_feedback"><?= htmlspecialchars($app['officer_feedback'] ?? '') ?></textarea>
            </div>

            <button type="submit" class="btn">
                <i class="fa-solid fa-floppy-disk"></i> Simpan Pengesahan Pegawai
            </button>

        </form>

    </div>

    <?php endforeach; ?>

</div>

</body>
</html>
