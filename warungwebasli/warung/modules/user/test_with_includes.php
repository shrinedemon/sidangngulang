<?php
// test_with_includes.php
error_reporting(E_ALL);
ini_set('display_errors', 1);

echo "<h1>TEST WITH INCLUDES</h1>";

// Include yang sama seperti log_login.php
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../config/constants.php';
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/functions.php';

echo "✅ Includes loaded successfully<br>";

// Test Auth
$auth = new Auth();
echo "✅ Auth object created<br>";

$check = $auth->checkAuth();
echo "Auth check: " . ($check ? 'TRUE' : 'FALSE') . "<br>";

if (!$check || $_SESSION['level'] != 'admin') {
    echo "❌ Would redirect to login<br>";
} else {
    echo "✅ Auth passed - User is admin<br>";
}

// Test Database
$db = (new Database())->getConnection();
echo "✅ Database connected<br>";

// Test Query
try {
    $query = "SELECT ll.*, u.login as username, u.level 
              FROM log_login ll 
              LEFT JOIN user u ON ll.id_user = u.id_user 
              ORDER BY ll.login_time DESC 
              LIMIT 5";
    $stmt = $db->query($query);
    $logs = $stmt->fetchAll(PDO::FETCH_ASSOC);
    echo "✅ Query executed successfully - Found " . count($logs) . " records<br>";
    
    // Test Functions
    echo "Testing Functions::formatDateTime: " . Functions::formatDateTime($logs[0]['login_time']) . "<br>";
    
} catch (Exception $e) {
    echo "❌ Query failed: " . $e->getMessage() . "<br>";
}

// Test Template Include
echo "Testing template include...<br>";
if (file_exists(__DIR__ . '/../../templates/header.php')) {
    echo "✅ Header template exists<br>";
} else {
    echo "❌ Header template not found<br>";
}
?>