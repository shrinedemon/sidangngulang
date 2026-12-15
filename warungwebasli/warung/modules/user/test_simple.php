<?php
// test_simple.php
session_start();
echo "<h1>TEST SIMPLE</h1>";
echo "Session User: " . ($_SESSION['nama_user'] ?? 'NOT SET') . "<br>";
echo "Session Level: " . ($_SESSION['level'] ?? 'NOT SET') . "<br>";

require_once __DIR__ . '/../../config/database.php';
$db = (new Database())->getConnection();

$stmt = $db->query("SELECT * FROM log_login ORDER BY login_time DESC LIMIT 5");
$logs = $stmt->fetchAll(PDO::FETCH_ASSOC);

echo "<h2>Data dari database:</h2>";
foreach($logs as $log) {
    echo $log['nama_user'] . " - " . $log['login_time'] . "<br>";
}
?>