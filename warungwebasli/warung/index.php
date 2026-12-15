<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once 'includes/auth.php';
require_once 'config/constants.php';

$auth = new Auth();

if (!$auth->checkAuth()) {
    header("Location: modules/auth/login.php");
    exit();
}

// Redirect to appropriate dashboard based on user level
$level = $_SESSION['level'];

// Tentukan file dashboard berdasarkan level
switch(strtolower($level)) {
    case LEVEL_ADMIN:
        $dashboardFile = 'admin_dashboard.php';
        break;
    case LEVEL_KASIR:
        $dashboardFile = 'kasir_dashboard.php';
        break;
    case LEVEL_GUDANG:
        $dashboardFile = 'gudang_dashboard.php';
        break;
    default:
        $dashboardFile = 'index.php';
        break;
}

header("Location: modules/dashboard/$dashboardFile");
exit();
?>