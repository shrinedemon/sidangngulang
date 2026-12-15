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

// Only gudang and admin can access
if (!in_array($_SESSION['level'], ['gudang', 'admin'])) {
    Functions::redirect('../../index.php', 'Akses ditolak!', 'error');
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard Gudang - <?= SITE_NAME ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css">
    <link href="../../assets/css/style.css" rel="stylesheet">
</head>
<body>
    <!-- Desktop Navigation -->
    <nav class="navbar navbar-expand-lg navbar-dark bg-primary d-none d-lg-block">
        <div class="container">
            <a class="navbar-brand fw-bold" href="../../index.php">
                <i class="bi bi-shop"></i> <?= SITE_NAME ?>
            </a>
            
            <div class="navbar-nav ms-auto">
                <span class="navbar-text me-3">
                    <i class="bi bi-person-circle"></i> 
                    <?= $_SESSION['nama_user'] ?> (<?= $_SESSION['level'] ?>)
                </span>
                <a href="../../modules/auth/logout.php" class="btn btn-outline-light btn-sm">
                    <i class="bi bi-box-arrow-right"></i> Logout
                </a>
            </div>
        </div>
    </nav>

    <!-- Mobile Bottom Navigation -->
    <nav class="navbar navbar-dark bg-primary fixed-bottom d-lg-none mobile-nav">
        <div class="container-fluid">
            <div class="navbar-nav w-100 d-flex flex-row justify-content-between">
                <a class="nav-link text-center" href="../../index.php">
                    <i class="bi bi-house d-block"></i>
                    <small>Beranda</small>
                </a>
                <?php if ($_SESSION['level'] == 'admin'): ?>
                <a class="nav-link text-center" href="../../modules/user/index.php">
                    <i class="bi bi-people d-block"></i>
                    <small>User</small>
                </a>
                <?php endif; ?>
                <a class="nav-link text-center" href="../../modules/barang/index.php">
                    <i class="bi bi-box-seam d-block"></i>
                    <small>Barang</small>
                </a>
                <?php if ($_SESSION['level'] == 'kasir' || $_SESSION['level'] == 'admin'): ?>
                <a class="nav-link text-center" href="../../modules/penjualan/kasir.php">
                    <i class="bi bi-cash-coin d-block"></i>
                    <small>Kasir</small>
                </a>
                <?php endif; ?>
                <a class="nav-link text-center" href="../../modules/auth/logout.php">
                    <i class="bi bi-power d-block"></i>
                    <small>Logout</small>
                </a>
            </div>
        </div>
    </nav>

    <div class="container-fluid py-3 mb-5 mb-lg-0">
        <?php 
        // Show flash message manually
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
        ?>

        <div class="row">
            <div class="col-12">
                <h2 class="mb-4">
                    <i class="bi bi-box-seam"></i> Dashboard Gudang
                </h2>
            </div>
        </div>

        <div class="row">
            <div class="col-md-8">
                <div class="card">
                    <div class="card-body text-center py-5">
                        <i class="bi bi-box-seam display-1 text-success mb-3"></i>
                        <h3>Selamat Datang, <?= $_SESSION['nama_user'] ?>!</h3>
                        <p class="text-muted">Kelola stok barang dengan mudah</p>
                        <a href="../barang/index.php" class="btn btn-success btn-lg mt-3">
                            <i class="bi bi-boxes"></i> Kelola Barang
                        </a>
                    </div>
                </div>
            </div>
            
            <div class="col-md-4">
                <div class="card">
                    <div class="card-header">
                        <h5 class="card-title mb-0">Menu Cepat</h5>
                    </div>
                    <div class="card-body">
                        <div class="d-grid gap-2">
                            <a href="../barang/index.php" class="btn btn-outline-success text-start">
                                <i class="bi bi-boxes"></i> Data Barang
                            </a>
                            <a href="../barang/tambah.php" class="btn btn-outline-primary text-start">
                                <i class="bi bi-plus-circle"></i> Tambah Barang
                            </a>
                            <a href="../laporan/stok.php" class="btn btn-outline-warning text-start">
                                <i class="bi bi-graph-down"></i> Laporan Stok
                            </a>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Bootstrap JS -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <!-- jQuery -->
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <!-- Custom JS -->
    <script src="../../assets/js/main.js"></script>
</body>
</html>