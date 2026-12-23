<?php
/**
 * ADMIN LOGOUT HANDLER
 */
if (session_status() === PHP_SESSION_NONE) {
    @session_start();
}
require_once __DIR__ . '/config/db.php';

if (!empty($_SESSION['admin'])) {
    if (function_exists('dbAppendAuditLog')) {
        dbAppendAuditLog('ADMIN_LOGOUT', 'admin', $_SESSION['username'] ?? 'admin', 'BERJAYA', 'Pentadbir sistem log keluar daripada portal');
    }
}

unset($_SESSION['admin'], $_SESSION['username']);
header('Location: login.php?logout=1');
exit();
