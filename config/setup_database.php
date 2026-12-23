<?php
/**
 * Setup & Initialize MyNikah Database
 */
$host = "localhost";
$username = "root";
$password = "";

try {
    // 1. Connect without db to ensure database exists
    $pdo = new PDO("mysql:host=$host;charset=utf8mb4", $username, $password, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION
    ]);

    $sqlFile = dirname(__DIR__) . '/database.sql';
    if (!file_exists($sqlFile)) {
        die("Ralat: Fail database.sql tidak dijumpai di $sqlFile\n");
    }

    $sql = file_get_contents($sqlFile);

    // Execute queries
    $pdo->exec($sql);
    echo "BERJAYA: Pangkalan data 'mynikah_navigator' dan semua 11 jadual berkait berjaya dicipta!\n";

    // Verify tables
    $pdo->exec("USE `mynikah_navigator`");
    $tables = $pdo->query("SHOW TABLES")->fetchAll(PDO::FETCH_COLUMN);
    echo "Senarai jadual (" . count($tables) . "):\n";
    foreach ($tables as $t) {
        $count = $pdo->query("SELECT COUNT(*) FROM `$t`")->fetchColumn();
        echo " - $t ($count rekod)\n";
    }

} catch (Exception $e) {
    echo "RALAT: " . $e->getMessage() . "\n";
}
