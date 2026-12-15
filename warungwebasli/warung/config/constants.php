<?php

declare(strict_types=1);

define('SITE_NAME', 'SMANDAMART');
define('SITE_VERSION', '2.0');
define('DEFAULT_CURRENCY', 'Rp');

// User levels
define('LEVEL_ADMIN', 'admin');
define('LEVEL_KASIR', 'kasir');
define('LEVEL_GUDANG', 'gudang');

// Session timeout (30 minutes)
define('SESSION_TIMEOUT', 1800);

// Path constants
define('BASE_PATH', dirname(__DIR__));

// Dynamic BASE_URL handler (Localhost & Hosting support)
if (!defined('BASE_URL')) {
    $httpHost = $_SERVER['HTTP_HOST'] ?? '';

    // Jika diakses dari domain hosting resmi
    if (strpos($httpHost, 'smandabdl.sch.id') !== false) {
        define('BASE_URL', 'https://warung.smandabdl.sch.id/');
    } else {
        // Lingkungan Localhost / Jaringan Lokal
        $protocol = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https://' : 'http://';
        $host = !empty($httpHost) ? $httpHost : 'localhost';

        // Deteksi subfolder aplikasi secara dinamis relatif terhadap Document Root
        $docRoot = isset($_SERVER['DOCUMENT_ROOT']) ? str_replace('\\', '/', realpath($_SERVER['DOCUMENT_ROOT']) ?: $_SERVER['DOCUMENT_ROOT']) : '';
        $currentPath = str_replace('\\', '/', BASE_PATH);

        if (!empty($docRoot) && stripos($currentPath, $docRoot) === 0) {
            $subDir = trim(substr($currentPath, strlen($docRoot)), '/');
            $baseFolder = $subDir !== '' ? '/' . $subDir . '/' : '/';
        } else {
            // Default subfolder XAMPP
            $baseFolder = '/warung/';
        }

        define('BASE_URL', $protocol . $host . $baseFolder);
    }
}

define('UPLOAD_PATH', 'uploads/');

// ================= CLOUDFLARE TURNSTILE CONFIGURATION =================
define('CF_TURNSTILE_SITE_KEY', '0x4AAAAAAF1rttMRS8xcUh1f');
define('CF_TURNSTILE_SECRET_KEY', '0x4AAAAAAF1rtj6LOgCEBLJM34uKbjrq8CA');
