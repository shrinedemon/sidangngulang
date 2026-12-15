<?php
//require_once __DIR__ . '/database.php';

class Functions {
    
    /**
     * Format number to Rupiah currency
     */
    public static function formatRupiah($number) {
        if (!is_numeric($number)) {
            return 'Rp 0';
        }
        return 'Rp ' . number_format($number, 0, ',', '.');
    }
    
    /**
     * Format date to specified format
     */
    public static function formatDate($date, $format = 'd/m/Y') {
        if (empty($date) || $date == '0000-00-00') {
            return '';
        }
        
        $timestamp = strtotime($date);
        if ($timestamp === false) {
            return '';
        }
        
        return date($format, $timestamp);
    }
    
    /**
     * Format datetime to specified format
     */
    public static function formatDateTime($datetime, $format = 'd/m/Y H:i') {
        if (empty($datetime) || $datetime == '0000-00-00 00:00:00') {
            return '';
        }
        
        $timestamp = strtotime($datetime);
        if ($timestamp === false) {
            return '';
        }
        
        return date($format, $timestamp);
    }
    
    /**
     * Redirect with optional flash message
     */
    public static function redirect($url, $message = '', $type = 'success') {
        if (!empty($message)) {
            if (session_status() === PHP_SESSION_NONE) {
                session_start();
            }
            $_SESSION['flash_message'] = $message;
            $_SESSION['flash_type'] = $type;
        }
        header("Location: " . $url);
        exit();
    }
    
    /**
     * Display flash message if exists
     */
    public static function showFlashMessage() {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        
        if (isset($_SESSION['flash_message'])) {
            $type = $_SESSION['flash_type'] ?? 'info';
            $message = $_SESSION['flash_message'];
            
            $alert_class = '';
            $icon = '';
            
            switch($type) {
                case 'success': 
                    $alert_class = 'alert-success';
                    $icon = 'bi-check-circle';
                    break;
                case 'error': 
                    $alert_class = 'alert-danger';
                    $icon = 'bi-exclamation-triangle';
                    break;
                case 'warning': 
                    $alert_class = 'alert-warning';
                    $icon = 'bi-exclamation-circle';
                    break;
                default: 
                    $alert_class = 'alert-info';
                    $icon = 'bi-info-circle';
            }
            
            echo "<div class='alert $alert_class alert-dismissible fade show' role='alert'>
                    <i class='bi $icon me-2'></i>
                    $message
                    <button type='button' class='btn-close' data-bs-dismiss='alert'></button>
                  </div>";
            
            unset($_SESSION['flash_message'], $_SESSION['flash_type']);
        }
    }
    
    /**
     * Get badge for user level
     */
    public static function getLevelBadge($level) {
        $badges = [
            'admin' => '<span class="badge bg-danger"><i class="bi bi-shield-check"></i> Admin</span>',
            'kasir' => '<span class="badge bg-primary"><i class="bi bi-cash-coin"></i> Kasir</span>',
            'gudang' => '<span class="badge bg-warning text-dark"><i class="bi bi-box-seam"></i> Gudang</span>',
            'system' => '<span class="badge bg-dark"><i class="bi bi-gear"></i> System</span>'
        ];
        return $badges[$level] ?? '<span class="badge bg-secondary">Unknown</span>';
    }
    
    /**
     * Get badge for status
     */
    public static function getStatusBadge($status) {
        $badges = [
            'active' => '<span class="badge bg-success">Aktif</span>',
            'inactive' => '<span class="badge bg-secondary">Non-Aktif</span>',
            'pending' => '<span class="badge bg-warning">Pending</span>',
            'completed' => '<span class="badge bg-success">Selesai</span>',
            'cancelled' => '<span class="badge bg-danger">Dibatalkan</span>',
            'selesai' => '<span class="badge bg-success">Selesai</span>',
            'batal' => '<span class="badge bg-danger">Batal</span>'
        ];
        return $badges[$status] ?? '<span class="badge bg-secondary">' . ucfirst($status) . '</span>';
    }
    
    /**
     * Get badge for activity type
     */
    public static function getActivityBadge($type) {
        $badges = [
            'login' => '<span class="badge bg-success">Login</span>',
            'logout' => '<span class="badge bg-secondary">Logout</span>',
            'create' => '<span class="badge bg-info">Create</span>',
            'update' => '<span class="badge bg-warning">Update</span>',
            'delete' => '<span class="badge bg-danger">Delete</span>',
            'view' => '<span class="badge bg-primary">View</span>',
            'system' => '<span class="badge bg-dark">System</span>'
        ];
        return $badges[$type] ?? '<span class="badge bg-secondary">' . ucfirst($type) . '</span>';
    }
    
    /**
     * Sanitize output for HTML display
     */
    public static function escape($string) {
        return htmlspecialchars($string, ENT_QUOTES, 'UTF-8');
    }
    
    /**
     * Generate random string
     */
    public static function generateRandomString($length = 10) {
        $characters = '0123456789abcdefghijklmnopqrstuvwxyzABCDEFGHIJKLMNOPQRSTUVWXYZ';
        $randomString = '';
        
        for ($i = 0; $i < $length; $i++) {
            $randomString .= $characters[rand(0, strlen($characters) - 1)];
        }
        
        return $randomString;
    }
    
    /**
     * Calculate percentage
     */
    public static function calculatePercentage($part, $total) {
        if ($total == 0) {
            return 0;
        }
        return round(($part / $total) * 100, 2);
    }
    
    /**
     * Validate Indonesian phone number
     */
    public static function validatePhoneNumber($phone) {
        // Remove spaces, dashes, and plus sign
        $phone = preg_replace('/[+\s\-]/', '', $phone);
        
        // Check if it's a valid Indonesian phone number
        return preg_match('/^628[1-9][0-9]{7,11}$/', $phone) || 
               preg_match('/^08[1-9][0-9]{7,11}$/', $phone);
    }
    
    /**
     * Format phone number to Indonesian format
     */
    public static function formatPhoneNumber($phone) {
        // Remove all non-digit characters
        $phone = preg_replace('/[^\d]/', '', $phone);
        
        // Convert to 62 format if it starts with 0
        if (substr($phone, 0, 1) == '0') {
            $phone = '62' . substr($phone, 1);
        }
        
        // Format: +62 XXX XXXX XXXX
        if (strlen($phone) == 12) {
            return '+62 ' . substr($phone, 2, 3) . ' ' . substr($phone, 5, 4) . ' ' . substr($phone, 9);
        }
        
        return '+62 ' . substr($phone, 2);
    }
    
    /**
     * Get current date in various formats
     */
    public static function getCurrentDate($format = 'Y-m-d') {
        return date($format);
    }
    
    /**
     * Get current datetime
     */
    public static function getCurrentDateTime($format = 'Y-m-d H:i:s') {
        return date($format);
    }
    
    /**
     * Calculate age from birth date
     */
    public static function calculateAge($birthDate) {
        $birthDate = new DateTime($birthDate);
        $today = new DateTime();
        $age = $today->diff($birthDate);
        return $age->y;
    }
    
    /**
     * Truncate text with ellipsis
     */
    public static function truncateText($text, $length = 100, $ellipsis = '...') {
        if (strlen($text) <= $length) {
            return $text;
        }
        return substr($text, 0, $length) . $ellipsis;
    }
    
    /**
     * Format file size
     */
    public static function formatFileSize($bytes) {
        if ($bytes >= 1073741824) {
            return number_format($bytes / 1073741824, 2) . ' GB';
        } elseif ($bytes >= 1048576) {
            return number_format($bytes / 1048576, 2) . ' MB';
        } elseif ($bytes >= 1024) {
            return number_format($bytes / 1024, 2) . ' KB';
        } else {
            return $bytes . ' bytes';
        }
    }
    
    /**
     * Generate slug from text
     */
    public static function generateSlug($text) {
        // Replace non-letter or digits by -
        $text = preg_replace('~[^\pL\d]+~u', '-', $text);
        
        // Transliterate
        $text = iconv('utf-8', 'us-ascii//TRANSLIT', $text);
        
        // Remove unwanted characters
        $text = preg_replace('~[^-\w]+~', '', $text);
        
        // Trim
        $text = trim($text, '-');
        
        // Remove duplicate -
        $text = preg_replace('~-+~', '-', $text);
        
        // Lowercase
        $text = strtolower($text);
        
        if (empty($text)) {
            return 'n-a';
        }
        
        return $text;
    }
    
    /**
     * Check if string is JSON
     */
    public static function isJson($string) {
        json_decode($string);
        return json_last_error() === JSON_ERROR_NONE;
    }
    
    /**
     * Get client IP address
     */
    public static function getClientIP() {
        if (!empty($_SERVER['HTTP_CLIENT_IP'])) {
            return $_SERVER['HTTP_CLIENT_IP'];
        } elseif (!empty($_SERVER['HTTP_X_FORWARDED_FOR'])) {
            return $_SERVER['HTTP_X_FORWARDED_FOR'];
        } else {
            return $_SERVER['REMOTE_ADDR'];
        }
    }
    
    /**
     * Convert number to words (Indonesian)
     */
    public static function numberToWords($number) {
        $number = (float)$number;
        
        $ones = array(
            '', 'satu', 'dua', 'tiga', 'empat', 'lima', 'enam', 'tujuh', 'delapan', 'sembilan',
            'sepuluh', 'sebelas', 'dua belas', 'tiga belas', 'empat belas', 'lima belas', 
            'enam belas', 'tujuh belas', 'delapan belas', 'sembilan belas'
        );
        
        $tens = array(
            '', '', 'dua puluh', 'tiga puluh', 'empat puluh', 'lima puluh', 
            'enam puluh', 'tujuh puluh', 'delapan puluh', 'sembilan puluh'
        );
        
        $thousands = array('', 'ribu', 'juta', 'miliar', 'triliun');
        
        if ($number == 0) {
            return 'nol';
        }
        
        $words = array();
        
        // Handle negative numbers
        if ($number < 0) {
            $words[] = 'minus';
            $number = abs($number);
        }
        
        // Split number into integer and decimal parts
        $integerPart = floor($number);
        $decimalPart = round(($number - $integerPart) * 100);
        
        // Convert integer part
        if ($integerPart > 0) {
            $groups = array();
            while ($integerPart > 0) {
                $groups[] = $integerPart % 1000;
                $integerPart = floor($integerPart / 1000);
            }
            
            foreach ($groups as $i => $group) {
                if ($group > 0) {
                    $groupWords = array();
                    
                    // Hundreds
                    $hundreds = floor($group / 100);
                    if ($hundreds > 0) {
                        if ($hundreds == 1) {
                            $groupWords[] = 'seratus';
                        } else {
                            $groupWords[] = $ones[$hundreds] . ' ratus';
                        }
                    }
                    
                    // Tens and ones
                    $tensOnes = $group % 100;
                    if ($tensOnes > 0) {
                        if ($tensOnes < 20) {
                            $groupWords[] = $ones[$tensOnes];
                        } else {
                            $groupWords[] = $tens[floor($tensOnes / 10)];
                            $onesDigit = $tensOnes % 10;
                            if ($onesDigit > 0) {
                                $groupWords[] = $ones[$onesDigit];
                            }
                        }
                    }
                    
                    // Add thousand word
                    if ($i > 0 && $group == 1 && $i == 1) {
                        $groupWords[] = 'seribu';
                    } else if ($i > 0) {
                        $groupWords[] = $thousands[$i];
                    }
                    
                    array_unshift($words, implode(' ', $groupWords));
                }
            }
        } else {
            $words[] = 'nol';
        }
        
        $result = implode(' ', $words);
        
        // Convert decimal part
        if ($decimalPart > 0) {
            $result .= ' koma ';
            $decimalWords = array();
            $decimalStr = (string)$decimalPart;
            
            for ($i = 0; $i < strlen($decimalStr); $i++) {
                $digit = (int)$decimalStr[$i];
                $decimalWords[] = $ones[$digit];
            }
            
            $result .= implode(' ', $decimalWords);
        }
        
        return $result;
    }
    
    /**
     * Format Rupiah in words
     */
    public static function rupiahInWords($number) {
        $words = self::numberToWords($number);
        return $words . ' rupiah';
    }

    /**
     * Log activity to database
     */
    public static function logActivity($description, $activity_type = 'system', $activity_module = 'general', $id_user = null) {
        try {
            $db = (new Database())->getConnection();
            
            // Default values dari session
            $id_user = $id_user ?? ($_SESSION['user_id'] ?? 0);
            $nama_user = $_SESSION['nama_user'] ?? 'System';
            $level_user = $_SESSION['level'] ?? 'system';
            $ip_address = self::getClientIP();
            $user_agent = $_SERVER['HTTP_USER_AGENT'] ?? '';
            
            $query = "INSERT INTO log_activity 
                     (id_user, nama_user, level_user, activity_type, activity_module, description, ip_address, user_agent) 
                     VALUES (:id_user, :nama_user, :level_user, :activity_type, :activity_module, :description, :ip_address, :user_agent)";
            
            $stmt = $db->prepare($query);
            $stmt->bindParam(":id_user", $id_user);
            $stmt->bindParam(":nama_user", $nama_user);
            $stmt->bindParam(":level_user", $level_user);
            $stmt->bindParam(":activity_type", $activity_type);
            $stmt->bindParam(":activity_module", $activity_module);
            $stmt->bindParam(":description", $description);
            $stmt->bindParam(":ip_address", $ip_address);
            $stmt->bindParam(":user_agent", $user_agent);
            
            return $stmt->execute();
            
        } catch(PDOException $e) {
            error_log("Log activity error: " . $e->getMessage());
            return false;
        }
    }
    
    /**
     * Get dashboard file name based on user level
     */
    public static function getDashboardFile($level) {
        $dashboardMap = [
            'admin' => 'admin.php',
            'kasir' => 'kasir_dashboard.php',  // File sebenarnya
            'gudang' => 'gudang.php'
        ];
        return $dashboardMap[$level] ?? 'login.php';
    }
    
    /**
     * Validate email address
     */
    public static function validateEmail($email) {
        return filter_var($email, FILTER_VALIDATE_EMAIL) !== false;
    }
    
    /**
     * Get days between two dates
     */
    public static function getDaysBetweenDates($date1, $date2) {
        $datetime1 = new DateTime($date1);
        $datetime2 = new DateTime($date2);
        $interval = $datetime1->diff($datetime2);
        return $interval->days;
    }
    
    /**
     * Add days to date
     */
    public static function addDaysToDate($date, $days) {
        $datetime = new DateTime($date);
        $datetime->modify("+$days days");
        return $datetime->format('Y-m-d');
    }
    
    /**
     * Get month name in Indonesian
     */
    public static function getIndonesianMonth($monthNumber) {
        $months = array(
            1 => 'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni',
            'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'
        );
        return $months[$monthNumber] ?? '';
    }
    
    /**
     * Get day name in Indonesian
     */
    public static function getIndonesianDay($dayNumber) {
        $days = array(
            'Minggu', 'Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu'
        );
        return $days[$dayNumber] ?? '';
    }
}
?>