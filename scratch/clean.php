<?php
require_once __DIR__ . '/../config/db.php';
$pdo = getDB();
if ($pdo) {
    $pdo->prepare("DELETE FROM users WHERE ic_no IN ('990101041123', '990202015564')")->execute();
    echo "Cleaned test records successfully.\n";
}
