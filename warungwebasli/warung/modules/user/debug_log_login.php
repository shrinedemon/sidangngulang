<?php
echo "<h1>🐛 DEBUG LOG LOGIN</h1>";

// Cek session dulu
session_start();
echo "<h3>Session Check:</h3>";
echo "User ID: " . ($_SESSION['user_id'] ?? 'NOT SET') . "<br>";
echo "Level: " . ($_SESSION['level'] ?? 'NOT SET') . "<br>";
echo "Nama User: " . ($_SESSION['nama_user'] ?? 'NOT SET') . "<br>";

// Cek koneksi database
echo "<h3>Database Check:</h3>";
try {
    require_once __DIR__ . '/../../config/database.php';
    $db = (new Database())->getConnection();
    echo "✅ Database Connection: SUCCESS<br>";
    
    // Cek tabel log_login
    $stmt = $db->query("SHOW TABLES LIKE 'log_login'");
    if ($stmt->rowCount() > 0) {
        echo "✅ Table 'log_login': EXISTS<br>";
        
        // Hitung records
        $count_stmt = $db->query("SELECT COUNT(*) as total FROM log_login");
        $count = $count_stmt->fetch();
        echo "✅ Records in log_login: " . $count['total'] . "<br>";
        
        // Tampilkan 5 records terbaru
        $stmt = $db->query("SELECT * FROM log_login ORDER BY login_time DESC LIMIT 5");
        $logs = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        echo "<h3>Sample Data (5 terbaru):</h3>";
        echo "<table border='1' cellpadding='5'>";
        echo "<tr><th>ID</th><th>User</th><th>Login Time</th><th>Status</th></tr>";
        foreach ($logs as $log) {
            echo "<tr>";
            echo "<td>{$log['id_log']}</td>";
            echo "<td>{$log['nama_user']}</td>";
            echo "<td>{$log['login_time']}</td>";
            echo "<td>{$log['status']}</td>";
            echo "</tr>";
        }
        echo "</table>";
    } else {
        echo "❌ Table 'log_login': NOT FOUND<br>";
    }
    
} catch (Exception $e) {
    echo "❌ Database Error: " . $e->getMessage() . "<br>";
}

// Cek path includes
echo "<h3>Path Check:</h3>";
echo "Current Dir: " . __DIR__ . "<br>";
echo "Database File: " . file_exists(__DIR__ . '/../../config/database.php') ? '✅ EXISTS' : '❌ NOT FOUND' . "<br>";
?>