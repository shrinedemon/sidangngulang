<?php

declare(strict_types=1);

/**
 * Database Connection Handler
 * SMANDAMART POS & Warung Management
 */
class Database
{
    private string $host = 'localhost';
    private string $dbName;
    private string $username;
    private string $password;
    public ?PDO $conn = null;

    public function __construct()
    {
        if ($this->isLocal()) {
            // Konfigurasi Localhost (XAMPP / Development)
            $this->host = 'localhost';
            $this->dbName = 'warung';
            $this->username = 'root';
            $this->password = '';
        } else {
            // Konfigurasi Hosting (Production)
            $this->host = 'localhost';
            $this->dbName = 'smae5245_warung';
            $this->username = 'smae5245_wrgusr';
            $this->password = 'Yv?mJmY@VHI-Rf3D';
        }
    }

    /**
     * Mendapatkan koneksi PDO Database
     */
    public function getConnection(): ?PDO
    {
        $this->conn = null;

        try {
            $dsn = "mysql:host={$this->host};dbname={$this->dbName};charset=utf8mb4";
            $this->conn = new PDO($dsn, $this->username, $this->password);
            $this->conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        } catch (PDOException $exception) {
            $this->logError($exception->getMessage());

            if ($this->isLocal()) {
                echo 'Database connection error: ' . htmlspecialchars($exception->getMessage(), ENT_QUOTES, 'UTF-8');
            } else {
                echo 'Terjadi kendala koneksi ke database. Silakan hubungi administrator.';
            }
        }

        return $this->conn;
    }

    /**
     * Memeriksa apakah aplikasi berjalan di environment lokal atau hosting
     */
    private function isLocal(): bool
    {
        $httpHost = $_SERVER['HTTP_HOST'] ?? '';

        // Jika domain hosting terdeteksi, gunakan konfigurasi hosting
        if (strpos($httpHost, 'smandabdl.sch.id') !== false) {
            return false;
        }

        $serverName = $_SERVER['SERVER_NAME'] ?? '';
        $serverAddr = $_SERVER['SERVER_ADDR'] ?? '';

        // Deteksi localhost & loopback IP
        if (
            strpos($httpHost, 'localhost') !== false ||
            strpos($httpHost, '127.0.0.1') !== false ||
            $serverName === 'localhost' ||
            $serverName === '127.0.0.1' ||
            $serverAddr === '127.0.0.1' ||
            $serverAddr === '::1'
        ) {
            return true;
        }

        // Deteksi IP jaringan lokal (misal testing dari smartphone / barcode scanner via WiFi)
        if (
            preg_match('/^(192\.168\.|10\.|172\.(1[6-9]|2[0-9]|3[0-1])\.)/', $httpHost) === 1 ||
            preg_match('/^(192\.168\.|10\.|172\.(1[6-9]|2[0-9]|3[0-1])\.)/', $serverAddr) === 1
        ) {
            return true;
        }

        // Deteksi environment lokal jika dijalankan via CLI di Windows / direktori XAMPP
        if (PHP_SAPI === 'cli' && (PHP_OS_FAMILY === 'Windows' || strpos(__DIR__, 'xampp') !== false)) {
            return true;
        }

        return false;
    }

    /**
     * Mencatat pesan error ke file logs/error.log
     */
    private function logError(string $message): void
    {
        $logDir = dirname(__DIR__) . '/logs';
        if (!is_dir($logDir)) {
            @mkdir($logDir, 0755, true);
        }

        $logFile = $logDir . '/error.log';
        $formattedMessage = sprintf("[%s] [Database Error] %s%s", date('Y-m-d H:i:s'), $message, PHP_EOL);
        @error_log($formattedMessage, 3, $logFile);
    }

    /**
     * Mencatat log aktivitas ke tabel log_activity
     */
    public static function logActivity(?PDO $db, $id_user, string $activity_type, string $description, string $module = 'general'): void
    {
        try {
            $id_user = $id_user ?: ($_SESSION['user_id'] ?? 0);
            $nama_user = $_SESSION['nama_user'] ?? 'System';
            $level_user = $_SESSION['level'] ?? 'admin';
            $ip_address = $_SERVER['REMOTE_ADDR'] ?? '127.0.0.1';
            $user_agent = $_SERVER['HTTP_USER_AGENT'] ?? '';

            if (!$db) {
                $db = (new self())->getConnection();
            }

            if ($db) {
                $stmt = $db->prepare("
                    INSERT INTO log_activity 
                    (id_user, nama_user, level_user, activity_type, activity_module, description, ip_address, user_agent) 
                    VALUES (?, ?, ?, ?, ?, ?, ?, ?)
                ");
                $stmt->execute([
                    $id_user,
                    $nama_user,
                    $level_user,
                    $activity_type,
                    $module,
                    $description,
                    $ip_address,
                    $user_agent
                ]);
            }
        } catch (PDOException $e) {
            error_log("Gagal mencatat log_activity: " . $e->getMessage());
        }
    }
}