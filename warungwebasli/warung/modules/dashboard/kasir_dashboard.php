<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../config/constants.php';
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/security.php';
require_once __DIR__ . '/../../includes/functions.php';

$auth = new Auth();

if (!$auth->checkAuth()) {
    Functions::redirect('../../modules/auth/login.php');
    exit();
}

// Only kasir and admin can access
if (!in_array($_SESSION['level'], ['kasir', 'admin'])) {
    Functions::redirect('../../index.php', 'Akses ditolak!', 'error');
}

// ✅ RANDOM MOTIVATIONAL QUOTES FOR KASIR
$quotes = [
    "Ketelitian dan senyuman ramah Anda sangat berarti bagi seluruh warga sekolah. Terima kasih atas dedikasi yang luar biasa! ✨😊",
    "Terima kasih atas kesabaran dan keramahan yang selalu Anda tunjukkan, bahkan di saat jam-jam paling ramai sekalipun. 🙏💪",
    "Ketelitian Anda dalam bertransaksi adalah fondasi kepercayaan warga sekolah terhadap SMANDAMART. Kerja yang sangat bagus! 👍📊",
    "Terima kasih telah menjadi ujung tombak SMANDAMART yang andal. Setiap interaksi dengan pembeli adalah citra kita bersama! 🌟😄",
    "Kami melihat kerja keras Anda. Terima kasih telah menjaga ritme kerja dengan baik meskipun antrian sedang panjang. 👀🎯",
    "Pengetahuan Anda tentang produk sangat membantu pembeli. Teruskan semangat berbagi informasi yang baik itu! 💡🙌",
    "Kami bangga memiliki pribadi yang tangguh dan profesional seperti Anda di tim SMANDAMART. Terima kasih atas ketangguhan hati dan pikiran! 💖🧠",
    "Kerja sama tim SMANDAMART hari ini sangat solid. Komunikasi yang Anda jalankan membuat semua proses berjalan lancar! 🤝💫",
    "Terima kasih telah menjadi contoh dalam memberikan pelayanan terbaik. Semangat dan energi positif Anda menginspirasi! 🌈😇",
    "Kami mengucapkan terima kasih atas setiap detail perhatian dan kejelian Anda. Itu semua sangat mendukung kelancaran operasional SMANDAMART! 🙏🎉"
];

// Generate random quote - different every time
$randomQuote = $quotes[array_rand($quotes)];

// ✅ INCLUDE HEADER - SETELAH SEMUA LOGIC SELESAI
include __DIR__ . '/../../templates/header.php';
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>✨ Dashboard Kasir - <?= SITE_NAME ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css">
    <link href="../../assets/css/style.css" rel="stylesheet">
    <link href="kasir.css?v=<?= time() ?>" rel="stylesheet">
</head>
<body>
    <div class="container-fluid py-3 mb-5 mb-lg-0">
        <!-- Flash Messages -->
        <?php 
        if (isset($_SESSION['flash_message'])) {
            $type = $_SESSION['flash_type'] ?? 'info';
            $message = $_SESSION['flash_message'];
            
            $alert_class = $type === 'error' ? 'alert-danger' : 
                          ($type === 'success' ? 'alert-success' : 
                          ($type === 'warning' ? 'alert-warning' : 'alert-info'));
            
            $icon = $type === 'error' ? 'bi-exclamation-triangle' : 
                   ($type === 'success' ? 'bi-check-circle' : 
                   ($type === 'warning' ? 'bi-exclamation-circle' : 'bi-info-circle'));
            
            echo "<div class='alert $alert_class alert-dismissible fade show' role='alert'>
                    <i class='bi $icon me-2'></i>
                    $message
                    <button type='button' class='btn-close' data-bs-dismiss='alert'></button>
                  </div>";
            
            unset($_SESSION['flash_message'], $_SESSION['flash_type']);
        }
        ?>

        <!-- Welcome Section -->
        <div class="welcome-section text-center position-relative">
            <i class="bi bi-heart-fill floating-icon heart floating"></i>
            <i class="bi bi-star-fill floating-icon star floating" style="animation-delay: 1s;"></i>
            <i class="bi bi-cart-fill floating-icon cart floating" style="animation-delay: 2s;"></i>
            
            <div class="user-avatar floating">
                <i class="bi bi-person-fill"></i>
            </div>
            
            <h3 class="sparkle-text">Hai, <?= $_SESSION['nama_user'] ?>! 👋</h3>
            <p class="mb-3 welcome-message"><?= $randomQuote ?></p>
            
            
        </div>

        <!-- Quick Actions Grid - 3 ITEMS SEIMBANG -->
        <div class="row g-3 mb-4 justify-content-center">
            <div class="col-8">
                <a href="../../index.php" class="quick-action-btn">
                    <i class="bi bi-cart-plus"></i>
                    <span>Beranda</span>
                    <small class="opacity-75">Beranda</small>
                </a>
            </div>
            <div class="col-6">
                <a href="../penjualan/history.php" class="quick-action-btn" style="background: linear-gradient(135deg, #9370db, #8a2be2);">
                    <i class="bi bi-clock-history"></i>
                    <span>Riwayat</span>
                    <small class="opacity-75">Lihat history</small>
                </a>
            </div>
            <div class="col-6">
                <a href="../penjualan/kasir.php" class="quick-action-btn" style="background: linear-gradient(135deg, #ffa500, #ff8c00);">
                    <i class="bi bi-house"></i>
                    <span>Transaksi Baru</span>
                    <small class="opacity-75">Buat penjualan</small>
                </a>
            </div>
        </div>

        <!-- Daily Stats -->
    </div>

    <!-- Bootstrap JS -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <!-- jQuery -->
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <!-- Custom JS -->
    <script src="../../assets/js/main.js"></script>
    <script src="kasir.js?v=<?= time() ?>"></script>
</body>
</html>