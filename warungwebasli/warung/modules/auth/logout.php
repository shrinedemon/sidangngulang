<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/../../config/constants.php';
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/functions.php';

// LOG ACTIVITY sebelum logout
if (isset($_SESSION['nama_user'])) {
    Functions::logActivity('Logout dari sistem', 'logout', 'auth');
}

$auth = new Auth();
$auth->logout();

Functions::redirect(BASE_URL . 'modules/auth/login.php');
exit();
?>