<?php
// templates/header.php
// PAKAI INI YANG AMAN:
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/constants.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/security.php';
require_once __DIR__ . '/../includes/functions.php';

$auth = new Auth();

if (!$auth->checkAuth()) {
    Functions::redirect(BASE_URL . 'modules/auth/login.php');
    exit();
}

// Determine user level for menu access
$user_level = $_SESSION['level'];
$is_admin = ($user_level == LEVEL_ADMIN);
$is_kasir = ($user_level == LEVEL_KASIR);
$is_gudang = ($user_level == LEVEL_GUDANG);

// AMBIL URL SAAT INI UNTUK PENANDA MENU AKTIF
$current_uri = $_SERVER['REQUEST_URI'];
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= SITE_NAME ?> v<?= SITE_VERSION ?></title>
    <link rel="manifest" href="<?= BASE_URL ?>manifest.json">
    <meta name="theme-color" content="#0d6efd">
    <meta name="mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-status-bar-style" content="black-translucent">
    <link rel="apple-touch-icon" href="<?= BASE_URL ?>assets/icons/icon-192x192.png">
    
    <!-- Bootstrap 5 CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Bootstrap Icons -->
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css">
    <!-- Custom CSS -->
    <link href="<?= BASE_URL ?>assets/css/style.css?v=<?= SITE_VERSION ?>" rel="stylesheet">
      <!-- Chart.js -->
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
     <script src="https://unpkg.com/html5-qrcode"></script>
</head>
<body>
    <!-- Desktop Navigation -->
    <nav class="navbar navbar-expand-lg navbar-dark bg-primary d-none d-lg-block">
        <div class="container">
            <a class="navbar-brand fw-bold" href="<?= BASE_URL ?>index.php">
                <i class="bi bi-shop"></i> <?= SITE_NAME ?>
            </a>

            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#mainNavbar">
                <span class="navbar-toggler-icon"></span>
            </button>

            <div class="collapse navbar-collapse" id="mainNavbar">
                <ul class="navbar-nav me-auto">
                    <!-- Dashboard Menu -->
                    <!-- Penjualan Menu (Kasir & Admin) -->
                    <?php if ($is_admin || $is_kasir): ?>
                    <li class="nav-item dropdown">
                        <a class="nav-link dropdown-toggle <?= strpos($current_uri, '/modules/penjualan/') !== false ? 'active fw-bold' : '' ?>" href="#" role="button" data-bs-toggle="dropdown">
                            <i class="bi bi-cash-coin"></i> Penjualan
                        </a>
                        <ul class="dropdown-menu">
                            <li>
                                <a class="dropdown-item <?= strpos($current_uri, '/penjualan/kasir.php') !== false ? 'active fw-bold' : '' ?>" href="<?= BASE_URL ?>modules/penjualan/kasir.php">
                                    <i class="bi bi-cart-plus"></i> Mode Kasir
                                </a>
                            </li>
                            <li>
                                <a class="dropdown-item <?= strpos($current_uri, '/penjualan/history.php') !== false ? 'active fw-bold' : '' ?>" href="<?= BASE_URL ?>modules/penjualan/history.php">
                                    <i class="bi bi-clock-history"></i> Riwayat Penjualan
                                </a>
                            </li>
                        </ul>
                    </li>
                    <?php endif; ?>

                    <!-- Barang Menu (Admin & Gudang) -->
                    <?php if ($is_admin || $is_gudang): ?>
                    <li class="nav-item dropdown">
                        <a class="nav-link dropdown-toggle <?= strpos($current_uri, '/modules/barang/') !== false ? 'active fw-bold' : '' ?>" href="#" role="button" data-bs-toggle="dropdown">
                            <i class="bi bi-box-seam"></i> Barang
                        </a>
                        <ul class="dropdown-menu">
                            <li>
                                <a class="dropdown-item <?= (strpos($current_uri, '/barang/') !== false && strpos($current_uri, '/stok/') === false && strpos($current_uri, 'tambah.php') === false) ? 'active fw-bold' : '' ?>" href="<?= BASE_URL ?>modules/barang/index.php">
                                    <i class="bi bi-list-ul"></i> Daftar Barang
                                </a>
                            </li>
                            <li>
                                <a class="dropdown-item <?= strpos($current_uri, '/barang/tambah.php') !== false ? 'active fw-bold' : '' ?>" href="<?= BASE_URL ?>modules/barang/tambah.php">
                                    <i class="bi bi-plus-circle"></i> Tambah Barang
                                </a>
                            </li>
                            <li><hr class="dropdown-divider"></li>
                            <li>
                                <a class="dropdown-item <?= strpos($current_uri, '/stok/history.php') !== false ? 'active fw-bold' : '' ?>" href="<?= BASE_URL ?>modules/barang/stok/history.php">
                                    <i class="bi bi-archive"></i> Riwayat Stok
                                </a>
                            </li>
                            <li>
                                <a class="dropdown-item <?= strpos($current_uri, '/stok/update.php') !== false ? 'active fw-bold' : '' ?>" href="<?= BASE_URL ?>modules/barang/stok/update.php">
                                    <i class="bi bi-arrow-repeat"></i> Update Stok
                                </a>
                            </li>
                        </ul>
                    </li>
                    <?php endif; ?>

                    <!-- Titipan Menu (Admin & Gudang) -->
                    <?php if ($is_admin || $is_gudang): ?>
                    <li class="nav-item dropdown">
                        <a class="nav-link dropdown-toggle <?= strpos($current_uri, '/modules/titipan/') !== false ? 'active fw-bold' : '' ?>" href="#" role="button" data-bs-toggle="dropdown">
                            <i class="bi bi-bag-check"></i> Titipan
                        </a>
                        <ul class="dropdown-menu">
                            <li>
                                <a class="dropdown-item <?= strpos($current_uri, '/titipan/pemilik.php') !== false ? 'active fw-bold' : '' ?>" href="<?= BASE_URL ?>modules/titipan/pemilik.php">
                                    <i class="bi bi-person-badge"></i> Data Pemilik
                                </a>
                            </li>
                            <li>
                                <a class="dropdown-item <?= strpos($current_uri, '/titipan/barang.php') !== false ? 'active fw-bold' : '' ?>" href="<?= BASE_URL ?>modules/titipan/barang.php">
                                    <i class="bi bi-boxes"></i> Barang Titipan
                                </a>
                            </li>
                            <li><hr class="dropdown-divider"></li>
                            <li>
                                <a class="dropdown-item <?= strpos($current_uri, '/titipan/saldo_titipan.php') !== false ? 'active fw-bold' : '' ?>" href="<?= BASE_URL ?>modules/titipan/saldo_titipan.php">
                                    <i class="bi bi-calculator"></i> Saldo Hutang
                                </a>
                            </li>
                            <li>
                                <a class="dropdown-item <?= strpos($current_uri, '/titipan/bayar_titipan.php') !== false ? 'active fw-bold' : '' ?>" href="<?= BASE_URL ?>modules/titipan/bayar_titipan.php">
                                    <i class="bi bi-cash-coin"></i> Bayar ke Pemilik
                                </a>
                            </li>
                            <li>
                                <a class="dropdown-item <?= strpos($current_uri, '/titipan/history_bayar_titipan.php') !== false ? 'active fw-bold' : '' ?>" href="<?= BASE_URL ?>modules/titipan/history_bayar_titipan.php">
                                    <i class="bi bi-clock-history"></i> History Pembayaran
                                </a>
                            </li>
                        </ul>
                    </li>
                    <?php endif; ?>

                    <!-- Pengeluaran Menu (Admin) -->
                    <?php if ($is_admin): ?>
                    <li class="nav-item dropdown">
                        <a class="nav-link dropdown-toggle <?= (strpos($current_uri, '/modules/pengeluaran/') !== false || strpos($current_uri, '/modules/pembayaran/') !== false) ? 'active fw-bold' : '' ?>" href="#" role="button" data-bs-toggle="dropdown">
                            <i class="bi bi-currency-exchange"></i> Keuangan
                        </a>
                        <ul class="dropdown-menu">
                            <li>
                                <a class="dropdown-item <?= strpos($current_uri, '/pengeluaran/index.php') !== false ? 'active fw-bold' : '' ?>" href="<?= BASE_URL ?>modules/pengeluaran/index.php">
                                    <i class="bi bi-cash-stack"></i> Pengeluaran
                                </a>
                            </li>
                            <li>
                                <a class="dropdown-item <?= strpos($current_uri, '/pengeluaran/tambah.php') !== false ? 'active fw-bold' : '' ?>" href="<?= BASE_URL ?>modules/pengeluaran/tambah.php">
                                    <i class="bi bi-plus-circle"></i> Tambah Pengeluaran
                                </a>
                            </li>
                            <li><hr class="dropdown-divider"></li>
                            <li>
                                <a class="dropdown-item <?= strpos($current_uri, '/pembayaran/metode_bayar.php') !== false ? 'active fw-bold' : '' ?>" href="<?= BASE_URL ?>modules/pembayaran/metode_bayar.php">
                                    <i class="bi bi-credit-card"></i> Metode Bayar
                                </a>
                            </li>
                        </ul>
                    </li>
                    <?php endif; ?>

                    <!-- Laporan Menu (Admin & Kasir) -->
                    <?php if ($is_admin || $is_kasir): ?>
                    <li class="nav-item dropdown">
                        <a class="nav-link dropdown-toggle <?= strpos($current_uri, '/modules/laporan/') !== false ? 'active fw-bold' : '' ?>" href="#" role="button" data-bs-toggle="dropdown">
                            <i class="bi bi-graph-up"></i> Laporan
                        </a>
                        <ul class="dropdown-menu">
                            <li>
                                <a class="dropdown-item <?= strpos($current_uri, '/laporan/penjualan.php') !== false ? 'active fw-bold' : '' ?>" href="<?= BASE_URL ?>modules/laporan/penjualan.php">
                                    <i class="bi bi-receipt"></i> Laporan Penjualan
                                </a>
                            </li>
                            <li>
                                <a class="dropdown-item <?= strpos($current_uri, '/laporan/stok.php') !== false ? 'active fw-bold' : '' ?>" href="<?= BASE_URL ?>modules/laporan/stok.php">
                                    <i class="bi bi-archive"></i> Laporan Stok
                                </a>
                            </li>
                            <?php if ($is_admin): ?>
                            <li>
                                <a class="dropdown-item <?= strpos($current_uri, '/laporan/kas.php') !== false ? 'active fw-bold' : '' ?>" href="<?= BASE_URL ?>modules/laporan/kas.php">
                                    <i class="bi bi-cash-coin"></i> Laporan Kas
                                </a>
                            </li>
                            <li>
                                <a class="dropdown-item <?= strpos($current_uri, '/laporan/keuntungan.php') !== false ? 'active fw-bold' : '' ?>" href="<?= BASE_URL ?>modules/laporan/keuntungan.php">
                                    <i class="bi bi-graph-up-arrow"></i> Laporan Keuntungan
                                </a>
                            </li>
                            <li>
                                <a class="dropdown-item <?= strpos($current_uri, '/laporan/laba_rugi.php') !== false ? 'active fw-bold' : '' ?>" href="<?= BASE_URL ?>modules/laporan/laba_rugi.php">
                                    <i class="bi bi-calculator"></i> Laba Rugi
                                </a>
                            </li>
                            <li>
                                <a class="dropdown-item <?= strpos($current_uri, '/laporan/user.php') !== false ? 'active fw-bold' : '' ?>" href="<?= BASE_URL ?>modules/laporan/user.php">
                                    <i class="bi bi-people"></i> Laporan User
                                </a>
                            </li>
                            <?php endif; ?>
                        </ul>
                    </li>
                    <?php endif; ?>

                    <!-- User Management (Admin Only) -->
                    <?php if ($is_admin): ?>
                    <li class="nav-item dropdown">
                        <a class="nav-link dropdown-toggle <?= strpos($current_uri, '/modules/user/') !== false ? 'active fw-bold' : '' ?>" href="#" role="button" data-bs-toggle="dropdown">
                            <i class="bi bi-people"></i> User & System
                        </a>
                        <ul class="dropdown-menu">
                            <li>
                                <a class="dropdown-item <?= (strpos($current_uri, '/user/index.php') !== false) ? 'active fw-bold' : '' ?>" href="<?= BASE_URL ?>modules/user/index.php">
                                    <i class="bi bi-list-ul"></i> Daftar User
                                </a>
                            </li>
                            <li>
                                <a class="dropdown-item <?= strpos($current_uri, '/user/tambah.php') !== false ? 'active fw-bold' : '' ?>" href="<?= BASE_URL ?>modules/user/tambah.php">
                                    <i class="bi bi-person-plus"></i> Tambah User
                                </a>
                            </li>
                            <li><hr class="dropdown-divider"></li>
                            <li>
                                <a class="dropdown-item <?= strpos($current_uri, '/user/log_login.php') !== false ? 'active fw-bold' : '' ?>" href="<?= BASE_URL ?>modules/user/log_login.php">
                                    <i class="bi bi-clock-history"></i> Log Login
                                </a>
                            </li>
                            <li>
                                <a class="dropdown-item <?= strpos($current_uri, '/user/log_activity.php') !== false ? 'active fw-bold' : '' ?>" href="<?= BASE_URL ?>modules/user/log_activity.php">
                                    <i class="bi bi-activity"></i> Log Aktivitas
                                </a>
                            </li>
                        </ul>
                    </li>
                    <?php endif; ?>
                </ul>

                <!-- User Info & Logout -->
                <div class="navbar-nav ms-auto">
                    <span class="navbar-text me-3">
                        <i class="bi bi-person-circle"></i> 
                        <?= $_SESSION['nama_user'] ?> 
                        <span class="fw-bold text-white ms-1">(<?= ucfirst($_SESSION['level']) ?>)</span>
                    </span>
                    <a href="<?= BASE_URL ?>modules/auth/logout.php" class="btn btn-outline-light btn-sm" onclick="return confirm('Apakah Anda yakin ingin keluar dari sistem?');">
                        <i class="bi bi-box-arrow-right"></i> Logout
                    </a>
                </div>
            </div>
        </div>
    </nav>

    <!-- Mobile Bottom Navigation - KASIR -->
    <?php if ($is_kasir): ?>
    <nav class="navbar navbar-dark bg-primary fixed-bottom d-lg-none mobile-nav">
        <div class="container-fluid">
            <div class="navbar-nav w-100 d-flex flex-row justify-content-between">
                <!-- Dashboard -->
                <a class="nav-link text-center <?= strpos($current_uri, '/modules/') === false ? 'active fw-bold' : '' ?>" href="<?= BASE_URL ?>index.php">
                    <i class="bi bi-house d-block"></i>
                    <small>Beranda</small>
                </a>
                
                <!-- Kasir -->
                <a class="nav-link text-center <?= strpos($current_uri, '/penjualan/kasir.php') !== false ? 'active fw-bold' : '' ?>" href="<?= BASE_URL ?>modules/penjualan/kasir.php">
                    <i class="bi bi-cart-plus d-block"></i>
                    <small>Kasir</small>
                </a>
                
                <!-- Riwayat Penjualan -->
                <a class="nav-link text-center <?= strpos($current_uri, '/penjualan/history.php') !== false ? 'active fw-bold' : '' ?>" href="<?= BASE_URL ?>modules/penjualan/history.php">
                    <i class="bi bi-clock-history d-block"></i>
                    <small>Riwayat</small>
                </a>
                
                <!-- Logout -->
                <a class="nav-link text-center" href="<?= BASE_URL ?>modules/auth/logout.php" onclick="return confirm('Apakah Anda yakin ingin keluar dari sistem?');">
                    <i class="bi bi-power d-block"></i>
                    <small>Logout</small>
                </a>
            </div>
        </div>
    </nav>
    <?php endif; ?>

    <!-- Mobile Bottom Navigation - GUDANG -->
    <?php if ($is_gudang): ?>
    <nav class="navbar navbar-dark bg-primary fixed-bottom d-lg-none mobile-nav">
        <div class="container-fluid">
            <div class="navbar-nav w-100 d-flex flex-row justify-content-between">
                <!-- Dashboard -->
                <a class="nav-link text-center <?= strpos($current_uri, '/modules/') === false ? 'active fw-bold' : '' ?>" href="<?= BASE_URL ?>index.php">
                    <i class="bi bi-house d-block"></i>
                    <small>Beranda</small>
                </a>
                
                <!-- Barang -->
                <a class="nav-link text-center <?= (strpos($current_uri, '/modules/barang/') !== false && strpos($current_uri, '/stok/') === false) ? 'active fw-bold' : '' ?>" href="<?= BASE_URL ?>modules/barang/index.php">
                    <i class="bi bi-box-seam d-block"></i>
                    <small>Barang</small>
                </a>
                
                <!-- Titipan -->
                <a class="nav-link text-center <?= strpos($current_uri, '/modules/titipan/') !== false ? 'active fw-bold' : '' ?>" href="<?= BASE_URL ?>modules/titipan/pemilik.php">
                    <i class="bi bi-bag-check d-block"></i>
                    <small>Titipan</small>
                </a>
                
                <!-- Stok -->
                <div class="nav-item dropdown">
                    <a class="nav-link text-center dropdown-toggle <?= strpos($current_uri, '/stok/') !== false ? 'active fw-bold' : '' ?>" href="#" role="button" data-bs-toggle="dropdown">
                        <i class="bi bi-archive d-block"></i>
                        <small>Stok</small>
                    </a>
                    <ul class="dropdown-menu dropdown-menu-dark">
                        <li>
                            <a class="dropdown-item <?= strpos($current_uri, '/stok/history.php') !== false ? 'active fw-bold' : '' ?>" href="<?= BASE_URL ?>modules/barang/stok/history.php">
                                <i class="bi bi-clock-history me-2"></i>Riwayat Stok
                            </a>
                        </li>
                        <li>
                            <a class="dropdown-item <?= strpos($current_uri, '/stok/update.php') !== false ? 'active fw-bold' : '' ?>" href="<?= BASE_URL ?>modules/barang/stok/update.php">
                                <i class="bi bi-arrow-repeat me-2"></i>Update Stok
                            </a>
                        </li>
                    </ul>
                </div>
                
                <!-- Logout -->
                <a class="nav-link text-center" href="<?= BASE_URL ?>modules/auth/logout.php" onclick="return confirm('Apakah Anda yakin ingin keluar dari sistem?');">
                    <i class="bi bi-power d-block"></i>
                    <small>Logout</small>
                </a>
            </div>
        </div>
    </nav>
    <?php endif; ?>

    <!-- Mobile Bottom Navigation - ADMIN -->
    <?php if ($is_admin): ?>
    <nav class="navbar navbar-dark bg-primary fixed-bottom d-lg-none mobile-nav">
        <div class="container-fluid">
            <div class="navbar-nav w-100 d-flex flex-row justify-content-between">
                <!-- Dashboard -->
                <a class="nav-link text-center <?= strpos($current_uri, '/modules/') === false ? 'active fw-bold' : '' ?>" href="<?= BASE_URL ?>index.php">
                    <i class="bi bi-house d-block"></i>
                    <small>Beranda</small>
                </a>
                
                <!-- Kasir (Quick Access) -->
                <a class="nav-link text-center <?= strpos($current_uri, '/penjualan/kasir.php') !== false ? 'active fw-bold' : '' ?>" href="<?= BASE_URL ?>modules/penjualan/kasir.php">
                    <i class="bi bi-cart-plus d-block"></i>
                    <small>Kasir</small>
                </a>
                
                <!-- Main Menu Dropdown -->
                <div class="nav-item dropdown">
                    <a class="nav-link text-center dropdown-toggle <?= (strpos($current_uri, '/modules/') !== false && strpos($current_uri, '/penjualan/kasir.php') === false) ? 'active fw-bold' : '' ?>" href="#" role="button" data-bs-toggle="dropdown">
                        <i class="bi bi-grid-3x3 d-block"></i>
                        <small>Menu</small>
                    </a>
                    <ul class="dropdown-menu dropdown-menu-dark">
                        <!-- Barang Section -->
                        <li><h6 class="dropdown-header">Barang</h6></li>
                        <li>
                            <a class="dropdown-item <?= (strpos($current_uri, '/barang/') !== false && strpos($current_uri, '/stok/') === false) ? 'active fw-bold' : '' ?>" href="<?= BASE_URL ?>modules/barang/index.php">
                                <i class="bi bi-list-ul me-2"></i>Daftar Barang
                            </a>
                        </li>
                        <li>
                            <a class="dropdown-item <?= strpos($current_uri, '/barang/tambah.php') !== false ? 'active fw-bold' : '' ?>" href="<?= BASE_URL ?>modules/barang/tambah.php">
                                <i class="bi bi-plus-circle me-2"></i>Tambah Barang
                            </a>
                        </li>
                        <li>
                            <a class="dropdown-item <?= strpos($current_uri, '/stok/history.php') !== false ? 'active fw-bold' : '' ?>" href="<?= BASE_URL ?>modules/barang/stok/history.php">
                                <i class="bi bi-clock-history me-2"></i>Riwayat Stok
                            </a>
                        </li>
                        <li>
                            <a class="dropdown-item <?= strpos($current_uri, '/stok/update.php') !== false ? 'active fw-bold' : '' ?>" href="<?= BASE_URL ?>modules/barang/stok/update.php">
                                <i class="bi bi-arrow-repeat me-2"></i>Update Stok
                            </a>
                        </li>
                        
                        <!-- Titipan Section -->
                        <li><h6 class="dropdown-header">Titipan</h6></li>
                        <li>
                            <a class="dropdown-item <?= strpos($current_uri, '/titipan/pemilik.php') !== false ? 'active fw-bold' : '' ?>" href="<?= BASE_URL ?>modules/titipan/pemilik.php">
                                <i class="bi bi-person-badge me-2"></i>Pemilik
                            </a>
                        </li>
                        <li>
                            <a class="dropdown-item <?= strpos($current_uri, '/titipan/barang.php') !== false ? 'active fw-bold' : '' ?>" href="<?= BASE_URL ?>modules/titipan/barang.php">
                                <i class="bi bi-boxes me-2"></i>Barang Titipan
                            </a>
                        </li>
                        <li>
                            <a class="dropdown-item <?= strpos($current_uri, '/titipan/saldo_titipan.php') !== false ? 'active fw-bold' : '' ?>" href="<?= BASE_URL ?>modules/titipan/saldo_titipan.php">
                                <i class="bi bi-calculator me-2"></i>Saldo Hutang
                            </a>
                        </li>
                        
                        <!-- Keuangan Section -->
                        <li><h6 class="dropdown-header">Keuangan</h6></li>
                        <li>
                            <a class="dropdown-item <?= strpos($current_uri, '/pengeluaran/index.php') !== false ? 'active fw-bold' : '' ?>" href="<?= BASE_URL ?>modules/pengeluaran/index.php">
                                <i class="bi bi-cash-stack me-2"></i>Pengeluaran
                            </a>
                        </li>
                        <li>
                            <a class="dropdown-item <?= strpos($current_uri, '/pembayaran/metode_bayar.php') !== false ? 'active fw-bold' : '' ?>" href="<?= BASE_URL ?>modules/pembayaran/metode_bayar.php">
                                <i class="bi bi-credit-card me-2"></i>Metode Bayar
                            </a>
                        </li>
                        
                        <!-- Laporan Section -->
                        <li><h6 class="dropdown-header">Laporan</h6></li>
                        <li>
                            <a class="dropdown-item <?= strpos($current_uri, '/laporan/penjualan.php') !== false ? 'active fw-bold' : '' ?>" href="<?= BASE_URL ?>modules/laporan/penjualan.php">
                                <i class="bi bi-receipt me-2"></i>Penjualan
                            </a>
                        </li>
                        <li>
                            <a class="dropdown-item <?= strpos($current_uri, '/laporan/stok.php') !== false ? 'active fw-bold' : '' ?>" href="<?= BASE_URL ?>modules/laporan/stok.php">
                                <i class="bi bi-archive me-2"></i>Stok
                            </a>
                        </li>
                        <li>
                            <a class="dropdown-item <?= strpos($current_uri, '/laporan/kas.php') !== false ? 'active fw-bold' : '' ?>" href="<?= BASE_URL ?>modules/laporan/kas.php">
                                <i class="bi bi-cash-coin me-2"></i>Kas
                            </a>
                        </li>
                        <li>
                            <a class="dropdown-item <?= strpos($current_uri, '/laporan/keuntungan.php') !== false ? 'active fw-bold' : '' ?>" href="<?= BASE_URL ?>modules/laporan/keuntungan.php">
                                <i class="bi bi-graph-up-arrow me-2"></i>Keuntungan
                            </a>
                        </li>
                        
                        <!-- User Section -->
                        <li><h6 class="dropdown-header">System</h6></li>
                        <li>
                            <a class="dropdown-item <?= strpos($current_uri, '/user/index.php') !== false ? 'active fw-bold' : '' ?>" href="<?= BASE_URL ?>modules/user/index.php">
                                <i class="bi bi-people me-2"></i>User
                            </a>
                        </li>
                        <li>
                            <a class="dropdown-item <?= strpos($current_uri, '/user/log_login.php') !== false ? 'active fw-bold' : '' ?>" href="<?= BASE_URL ?>modules/user/log_login.php">
                                <i class="bi bi-clock-history me-2"></i>Log Login
                            </a>
                        </li>
                        <li>
                            <a class="dropdown-item <?= strpos($current_uri, '/user/log_activity.php') !== false ? 'active fw-bold' : '' ?>" href="<?= BASE_URL ?>modules/user/log_activity.php">
                                <i class="bi bi-activity me-2"></i>Log Aktivitas
                            </a>
                        </li>
                    </ul>
                </div>
                
                <!-- Logout -->
                <a class="nav-link text-center" href="<?= BASE_URL ?>modules/auth/logout.php" onclick="return confirm('Apakah Anda yakin ingin keluar dari sistem?');">
                    <i class="bi bi-power d-block"></i>
                    <small>Logout</small>
                </a>
            </div>
        </div>
    </nav>
    <?php endif; ?>

    <div class="container-fluid py-3 mb-5 mb-lg-0">
        <?php Functions::showFlashMessage(); ?>