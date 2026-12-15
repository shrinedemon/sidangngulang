<?php
session_start();
echo "<h1>🐛 DEBUG AUTH</h1>";

echo "Session data:<br>";
echo "user_id: " . ($_SESSION['user_id'] ?? 'NOT SET') . "<br>";
echo "level: " . ($_SESSION['level'] ?? 'NOT SET') . "<br>"; 
echo "nama_user: " . ($_SESSION['nama_user'] ?? 'NOT SET') . "<br>";
echo "login_time: " . ($_SESSION['login_time'] ?? 'NOT SET') . "<br>";

if (isset($_SESSION['login_time'])) {
    echo "Current time: " . time() . "<br>";
    echo "Session age: " . (time() - $_SESSION['login_time']) . " seconds<br>";
    echo "SESSION_TIMEOUT: " . (defined('SESSION_TIMEOUT') ? SESSION_TIMEOUT : 'NOT DEFINED') . "<br>";
}

require_once __DIR__ . '/../../includes/auth.php';
$auth = new Auth();

echo "checkAuth(): " . ($auth->checkAuth() ? 'TRUE' : 'FALSE') . "<br>";
?>