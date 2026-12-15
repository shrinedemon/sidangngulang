<?php
class Security {
    public static function sanitize($input) {
        if (is_array($input)) {
            return array_map([self::class, 'sanitize'], $input);
        }
        
        $input = trim($input);
        $input = stripslashes($input);
        $input = htmlspecialchars($input, ENT_QUOTES, 'UTF-8');
        return $input;
    }
    
    public static function validateEmail($email) {
        return filter_var($email, FILTER_VALIDATE_EMAIL);
    }
    
    public static function validateNumber($number) {
        return filter_var($number, FILTER_VALIDATE_FLOAT) !== false;
    }
    
    public static function generateCSRFToken() {
        if (empty($_SESSION['csrf_token'])) {
            $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
        }
        return $_SESSION['csrf_token'];
    }
    
    public static function verifyCSRFToken($token) {
        return isset($_SESSION['csrf_token']) && hash_equals($_SESSION['csrf_token'], $token);
    }
    
    public static function generateNoFaktur() {
        return 'SM-' . date('Ymd') . '-' . str_pad(mt_rand(1, 9999), 4, '0', STR_PAD_LEFT);
    }

    /**
     * Verifikasi token Cloudflare Turnstile
     *
     * @param string|null $token Response token dari $_POST['cf-turnstile-response']
     * @param string|null $remoteIp IP client (opsional)
     * @return bool True jika valid / lolos tantangan Cloudflare, False jika gagal/bot
     */
    public static function verifyTurnstile(?string $token, ?string $remoteIp = null): bool {
        if (empty($token) || !defined('CF_TURNSTILE_SECRET_KEY')) {
            return false;
        }

        $url = 'https://challenges.cloudflare.com/turnstile/v0/siteverify';
        $postData = [
            'secret'   => CF_TURNSTILE_SECRET_KEY,
            'response' => $token,
        ];

        if (!empty($remoteIp) && filter_var($remoteIp, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE)) {
            $postData['remoteip'] = $remoteIp;
        }

        try {
            if (function_exists('curl_init')) {
                $ch = curl_init($url);
                curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
                curl_setopt($ch, CURLOPT_POST, true);
                curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query($postData));
                curl_setopt($ch, CURLOPT_TIMEOUT, 8);
                curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, 5);

                if (file_exists('D:/xampp/apache/bin/curl-ca-bundle.crt')) {
                    curl_setopt($ch, CURLOPT_CAINFO, 'D:/xampp/apache/bin/curl-ca-bundle.crt');
                }

                $response = curl_exec($ch);
                $curlError = curl_error($ch);
                curl_close($ch);

                if ($response === false) {
                    error_log('[Warung Turnstile Error] cURL failed: ' . $curlError);
                    return false;
                }
            } else {
                $options = [
                    'http' => [
                        'header'  => "Content-type: application/x-www-form-urlencoded\r\n",
                        'method'  => 'POST',
                        'content' => http_build_query($postData),
                        'timeout' => 8,
                    ],
                ];
                $context = stream_context_create($options);
                $response = @file_get_contents($url, false, $context);
                if ($response === false) {
                    error_log('[Warung Turnstile Error] file_get_contents failed');
                    return false;
                }
            }

            $result = json_decode($response, true);
            return !empty($result['success']);
        } catch (\Throwable $e) {
            error_log('[Warung Turnstile Error] Exception: ' . $e->getMessage());
            return false;
        }
    }
}
?>