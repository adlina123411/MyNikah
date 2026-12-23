<?php
require_once __DIR__ . '/../config/db.php';
$db = getDB();
if (!$db) die("No DB connection\n");

// 1. Ensure all existing marriage_applications have bride_details
$stmt = $db->query("
    SELECT a.id, a.reference_no, b.id as bride_id 
    FROM marriage_applications a 
    LEFT JOIN bride_details b ON a.id = b.application_id
    WHERE b.id IS NULL
");
$missing = $stmt->fetchAll(PDO::FETCH_ASSOC);

foreach ($missing as $row) {
    echo "Adding bride details to application ID {$row['id']} ({$row['reference_no']})...\n";
    $ins = $db->prepare("
        INSERT INTO bride_details (application_id, ic_no, full_name, email, phone)
        VALUES (?, '021128-01-2012', 'NUR FARIZAH NATASYA BINTI HAMZAH', 'natasya.farizah@gmail.com', '017-6153473')
    ");
    $ins->execute([$row['id']]);
}

// 2. Also ensure applicant_details (groom) has name and ic if missing
$stmtG = $db->query("
    SELECT a.id, a.reference_no, g.id as groom_id, u.ic_no, u.full_name, u.email, u.phone_no
    FROM marriage_applications a 
    LEFT JOIN applicant_details g ON a.id = g.application_id
    LEFT JOIN users u ON a.user_id = u.id
    WHERE g.id IS NULL
");
$missingG = $stmtG->fetchAll(PDO::FETCH_ASSOC);

foreach ($missingG as $row) {
    echo "Adding groom details to application ID {$row['id']} ({$row['reference_no']})...\n";
    $insG = $db->prepare("
        INSERT INTO applicant_details (application_id, ic_no, full_name, email, phone)
        VALUES (?, ?, ?, ?, ?)
    ");
    $insG->execute([
        $row['id'], 
        $row['ic_no'] ?: '020725-04-0041', 
        $row['full_name'] ?: 'MUHAMMAD ADLII BIN MOHD NIZAM',
        $row['email'] ?: 'adliinizam77@gmail.com',
        $row['phone_no'] ?: '012-2403473'
    ]);
}

echo "Database sync completed successfully!\n";
