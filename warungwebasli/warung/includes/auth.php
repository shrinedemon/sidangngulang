<?php
// Hapus session_start() dari sini, pindahkan ke file yang membutuhkan
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/constants.php';

class Auth {
    private $db;
    
    public function __construct() {
        $this->db = (new Database())->getConnection();
    }
    
    public function login($username, $password) {
        try {
            $query = "SELECT * FROM user WHERE login = :username AND level IN ('admin','kasir','gudang')";
            $stmt = $this->db->prepare($query);
            $stmt->bindParam(":username", $username);
            $stmt->execute();
            
            if ($stmt->rowCount() == 1) {
                $user = $stmt->fetch(PDO::FETCH_ASSOC);
                
                if (password_verify($password, $user['password'])) {
                    // Verifikasi status akun aktif
                    if (isset($user['is_aktif']) && (int)$user['is_aktif'] !== 1) {
                        $this->logLogin($user['id_user'], $user['nama_user'], 'failed', 'Akun dinonaktifkan');
                        if (session_status() === PHP_SESSION_NONE) {
                            session_start();
                        }
                        $_SESSION['login_error'] = 'Akun Anda dinonaktifkan. Silakan hubungi administrator.';
                        return false;
                    }

                    $_SESSION['user_id'] = $user['id_user'];
                    $_SESSION['username'] = $user['login'];
                    $_SESSION['nama_user'] = $user['nama_user'];
                    $_SESSION['level'] = $user['level'];
                    $_SESSION['login_time'] = time();
                    
                    // Log login success
                    $this->logLogin($user['id_user'], $user['nama_user'], 'success');
                    return true;
                }
            }
            
            // Log failed attempt
            $this->logLogin(null, $username, 'failed', 'Invalid credentials');
            return false;
            
        } catch(PDOException $e) {
            error_log("Login error: " . $e->getMessage());
            return false;
        }
    }
    
    public function checkAuth() {
        if (!isset($_SESSION['user_id']) || !isset($_SESSION['level'])) {
            return false;
        }
        
        // Check session timeout
        if (time() - $_SESSION['login_time'] > SESSION_TIMEOUT) {
            $this->logout();
            return false;
        }
        
        // Update login time
        $_SESSION['login_time'] = time();
        return true;
    }
    
    public function logout() {
        // Log logout
        if (isset($_SESSION['user_id'])) {
            $this->logLogout($_SESSION['user_id']);
        }
        
        session_unset();
        session_destroy();
    }
    
    private function logLogin($user_id, $nama_user, $status, $keterangan = '') {
        try {
            $query = "INSERT INTO log_login (id_user, nama_user, ip_address, user_agent, status, keterangan) 
                     VALUES (:id_user, :nama_user, :ip_address, :user_agent, :status, :keterangan)";
            $stmt = $this->db->prepare($query);
            $stmt->bindValue(":id_user", $user_id, $user_id === null ? PDO::PARAM_NULL : PDO::PARAM_INT);
            $stmt->bindParam(":nama_user", $nama_user);
            $stmt->bindParam(":ip_address", $_SERVER['REMOTE_ADDR']);
            $stmt->bindParam(":user_agent", $_SERVER['HTTP_USER_AGENT']);
            $stmt->bindParam(":status", $status);
            $stmt->bindParam(":keterangan", $keterangan);
            $stmt->execute();
            
            return $this->db->lastInsertId();
        } catch(PDOException $e) {
            error_log("Log login error: " . $e->getMessage());
            return false;
        }
    }
    
    private function logLogout($user_id) {
        try {
            $query = "UPDATE log_login SET logout_time = NOW() 
                     WHERE id_user = :user_id AND logout_time IS NULL 
                     ORDER BY id_log DESC LIMIT 1";
            $stmt = $this->db->prepare($query);
            $stmt->bindParam(":user_id", $user_id);
            $stmt->execute();
        } catch(PDOException $e) {
            error_log("Log logout error: " . $e->getMessage());
        }
    }
    
    public function checkPermission($required_level) {
        if (!$this->checkAuth()) {
            return false;
        }
        
        $user_level = $_SESSION['level'];
        $levels = [LEVEL_GUDANG => 1, LEVEL_KASIR => 2, LEVEL_ADMIN => 3];
        
        return isset($levels[$user_level]) && $levels[$user_level] >= $levels[$required_level];
    }

    /**
     * ✅ BRUTE FORCE PROTECTION
     * Check if there are too many failed login attempts from this IP
     */
    public function isBruteForce($ip) {
        try {
            $query = "SELECT COUNT(*) as failed_count FROM log_login 
                     WHERE ip_address = :ip 
                     AND status = 'failed' 
                     AND login_time > DATE_SUB(NOW(), INTERVAL 15 MINUTE)";
            $stmt = $this->db->prepare($query);
            $stmt->bindParam(":ip", $ip);
            $stmt->execute();
            $row = $stmt->fetch(PDO::FETCH_ASSOC);
            
            return ($row['failed_count'] ?? 0) >= 5;
        } catch(PDOException $e) {
            error_log("Brute force check error: " . $e->getMessage());
            return false;
        }
    }
}
?>