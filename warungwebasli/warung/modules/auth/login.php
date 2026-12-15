<?php
// Session start hanya di sini
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../config/constants.php';
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/security.php';
require_once __DIR__ . '/../../includes/functions.php';

// ✅ 1. SECURITY HEADERS
header("X-Frame-Options: DENY");
header("X-Content-Type-Options: nosniff");
header("X-XSS-Protection: 1; mode=block");

$auth = new Auth();

// Redirect if already logged in
if ($auth->checkAuth()) {
    $level = $_SESSION['level'];
    
    // Function untuk mendapatkan dashboard file berdasarkan level
    $dashboardFile = getDashboardFileByLevel($level);
    Functions::redirect(BASE_URL . "modules/dashboard/$dashboardFile");
}

$error = '';

// ✅ 2. BRUTE FORCE CHECK
$ip = $_SERVER['REMOTE_ADDR'];
if ($auth->isBruteForce($ip)) {
    $error = 'Terlalu banyak percobaan login gagal. Silakan tunggu 15 menit.';
    Functions::logActivity("Login diblokir sementara: brute force suspect (IP: $ip)", 'system', 'auth');
}

if ($_POST && empty($error)) {
    // ✅ 3. CSRF & BOT VERIFICATION
    $csrf_token = $_POST['csrf_token'] ?? '';
    $turnstile_response = $_POST['cf-turnstile-response'] ?? '';
    $client_ip = $_SERVER['HTTP_CF_CONNECTING_IP'] ?? $_SERVER['HTTP_X_FORWARDED_FOR'] ?? $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0';
    if (strpos($client_ip, ',') !== false) {
        $client_ip = trim(explode(',', $client_ip)[0]);
    }
    $client_ip = filter_var($client_ip, FILTER_VALIDATE_IP) ?: '0.0.0.0';

    if (!Security::verifyCSRFToken($csrf_token)) {
        $error = 'Sesi tidak valid. Silakan coba lagi.';
        Functions::logActivity('Percobaan akses login via CSRF / Invalid token', 'system', 'auth');
    } elseif (!Security::verifyTurnstile($turnstile_response, $client_ip)) {
        $error = 'Verifikasi keamanan Cloudflare gagal. Silakan centang kotak verifikasi.';
        Functions::logActivity('Login gagal: Turnstile verification failed', 'system', 'auth');
    } else {
        $username = Security::sanitize($_POST['username'] ?? '');
        $password = $_POST['password'] ?? '';
        
        if (empty($username) || empty($password)) {
            $error = 'Username dan password harus diisi!';
            Functions::logActivity('Login gagal: username/password kosong', 'system', 'auth');
        } else {
            if ($auth->login($username, $password)) {
                // ✅ 4. SESSION REGENERATION
                session_regenerate_id(true);
                
                $level = $_SESSION['level'];
                
                // Function untuk mendapatkan dashboard file berdasarkan level
                $dashboardFile = getDashboardFileByLevel($level);
                
                // LOG ACTIVITY - Login success
                Functions::logActivity('Login ke sistem berhasil', 'login', 'auth');
                
                Functions::redirect(BASE_URL . "modules/dashboard/$dashboardFile");
            } else {
                $error = $_SESSION['login_error'] ?? 'Username atau password salah!';
                unset($_SESSION['login_error']);
                
                // LOG ACTIVITY - Login failed
                Functions::logActivity("Login gagal: username $username ($error)", 'system', 'auth');
            }
        }
    }
}

/**
 * Helper function to get dashboard file based on user level
 * (Temporary function until Functions class is updated)
 */
function getDashboardFileByLevel($level) {
    switch(strtolower($level)) {
        case LEVEL_ADMIN:
            return 'admin_dashboard.php';
        case LEVEL_KASIR:
            return 'kasir_dashboard.php';
        case LEVEL_GUDANG:
            return 'gudang_dashboard.php';
        default:
            // Default fallback
            return 'index.php';
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - <?= SITE_NAME ?></title>
    <link rel="manifest" href="<?= BASE_URL ?>manifest.json">
    <meta name="theme-color" content="#0d6efd">
    <meta name="mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-capable" content="yes">
    <link rel="apple-touch-icon" href="<?= BASE_URL ?>assets/icons/icon-192x192.png">
    <!-- Cloudflare Turnstile API -->
    <script src="https://challenges.cloudflare.com/turnstile/v0/api.js" async defer></script>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css">
    <style>
        body {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            display: flex;
            align-items: center;
        }
        .login-card {
            background: white;
            border-radius: 15px;
            box-shadow: 0 10px 30px rgba(0,0,0,0.2);
        }
        .brand-logo {
            font-size: 2.5rem;
            color: #667eea;
        }
        .password-input-group {
            position: relative;
        }
        .password-toggle {
            position: absolute;
            right: 10px;
            top: 50%;
            transform: translateY(-50%);
            background: none;
            border: none;
            color: #6c757d;
            cursor: pointer;
            z-index: 5;
        }
        .password-toggle:hover {
            color: #495057;
        }
        .form-control-lg {
            padding-right: 45px; /* Space for toggle button */
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="row justify-content-center">
            <div class="col-md-5">
                <div class="login-card p-5">
                    <div class="text-center mb-4">
                        <i class="bi bi-shop brand-logo"></i>
                        <h2 class="mt-2 fw-bold text-primary"><?= SITE_NAME ?></h2>
                        <p class="text-muted">v<?= SITE_VERSION ?></p>
                    </div>
                    
                    <?php if ($error): ?>
                    <div class="alert alert-danger alert-dismissible fade show" role="alert">
                        <i class="bi bi-exclamation-triangle me-2"></i>
                        <?= $error ?>
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                    </div>
                    <?php endif; ?>
                    
                    <form method="POST" action="" id="loginForm">
                        <!-- ✅ 5. CSRF TOKEN -->
                        <input type="hidden" name="csrf_token" value="<?= Security::generateCSRFToken() ?>">
                        
                        <div class="mb-3">
                            <label for="username" class="form-label">
                                <i class="bi bi-person"></i> Username
                            </label>
                            <input type="text" class="form-control form-control-lg" id="username" name="username" 
                                   value="<?= htmlspecialchars($_POST['username'] ?? '') ?>" 
                                   required autofocus autocomplete="username">
                        </div>
                        
                        <div class="mb-4">
                            <label for="password" class="form-label">
                                <i class="bi bi-lock"></i> Password
                            </label>
                            <div class="password-input-group">
                                <input type="password" class="form-control form-control-lg" 
                                       id="password" name="password" required autocomplete="current-password">
                                <button type="button" class="password-toggle" id="togglePassword">
                                    <i class="bi bi-eye" id="toggleIcon"></i>
                                </button>
                            </div>
                            <div class="form-text">
                                Tekan Enter untuk login cepat
                            </div>
                        </div>

                        <!-- Cloudflare Turnstile Verification Widget -->
                        <div class="mb-3 d-flex justify-content-center">
                            <div class="cf-turnstile" data-sitekey="<?= CF_TURNSTILE_SITE_KEY ?>" data-theme="light"></div>
                        </div>
                        
                        <button type="submit" class="btn btn-primary btn-lg w-100 py-2 mb-3">
                            <i class="bi bi-box-arrow-in-right"></i> Login
                        </button>
                        
                        <div class="text-center">
                            <small class="text-muted">
                                <i class="bi bi-info-circle"></i> 
                                Gunakan username dan password yang diberikan admin
                            </small>
                        </div>
                    </form>
                    
                    <div class="text-center mt-4 pt-3 border-top">
                        <div class="container">
                            <p class="mb-1">
                                &copy; <?php echo date('Y'); ?> ta
                                <span class="text-muted">v2.0</span>
                            </p>
                            <small class="text-muted">
                                <i class="bi bi-code-slash"></i>
                                Developed by M.Daffa Rafif Wibowo
                            </small>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Password toggle functionality
        document.addEventListener('DOMContentLoaded', function() {
            const toggleButton = document.getElementById('togglePassword');
            const passwordInput = document.getElementById('password');
            const toggleIcon = document.getElementById('toggleIcon');
            
            if (toggleButton && passwordInput) {
                toggleButton.addEventListener('click', function() {
                    // Toggle password visibility
                    const type = passwordInput.getAttribute('type') === 'password' ? 'text' : 'password';
                    passwordInput.setAttribute('type', type);
                    
                    // Toggle icon
                    toggleIcon.classList.toggle('bi-eye');
                    toggleIcon.classList.toggle('bi-eye-slash');
                    
                    // Focus back to input
                    passwordInput.focus();
                });
            }
            
            // Enter key to submit form
            document.getElementById('loginForm').addEventListener('keypress', function(e) {
                if (e.key === 'Enter' && e.target.type !== 'textarea') {
                    if (!e.target.matches('button')) {
                        e.preventDefault();
                        
                        // If password field is focused and filled, submit form
                        if (e.target.id === 'password' && e.target.value.trim() !== '') {
                            this.submit();
                        }
                    }
                }
            });
            
            // Auto-focus username on page load
            document.getElementById('username')?.focus();
        });

        if ('serviceWorker' in navigator) {
            window.addEventListener('load', async () => {
                try {
                    await navigator.serviceWorker.register('<?= BASE_URL ?>sw.js', { scope: '<?= BASE_URL ?>' });
                } catch (error) {
                    console.warn('Service Worker setup skipped:', error);
                }
            });
        }
    </script>
</body>
</html>