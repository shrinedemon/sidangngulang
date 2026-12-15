<?php
// file: modules/penjualan/kasir.php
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
    Functions::redirect(BASE_URL . 'modules/auth/login.php');
    exit();
}

if (!$auth->checkPermission(LEVEL_KASIR)) {
    Functions::redirect(BASE_URL . 'index.php', 'Anda tidak memiliki akses ke halaman kasir!', 'error');
    exit();
}

$database = new Database();
$conn = $database->getConnection();

// Ambil data metode bayar
$metode_bayar_result = $conn->query("SELECT id_metode, nama_metode, kode_metode FROM metode_bayar WHERE is_aktif = 1 ORDER BY id_metode");

// Ambil data barang
$barang_result = $conn->query("SELECT id_barang, kode_barang, nama_barang, harga_jual, stok, is_titipan FROM barang WHERE stok > 0 ORDER BY nama_barang");

// Include barcode scanner
require_once __DIR__ . '/../barcode/hpbarcode.php';
$barcodeScanner = new HPBarcodeScanner();

$page_title = 'Kasir - ' . SITE_NAME;
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.5/font/bootstrap-icons.css">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <link rel="stylesheet" href="kasir.css?v=<?= time() ?>">
    <link rel="manifest" href="<?= BASE_URL ?>manifest.json">
    <meta name="theme-color" content="#0d6efd">
    <meta name="mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-status-bar-style" content="black-translucent">
    <link rel="apple-touch-icon" href="<?= BASE_URL ?>assets/icons/icon-192x192.png">
    <script src="https://unpkg.com/html5-qrcode"></script>
</head>
<body class="mobile-optimized">
    <nav class="navbar navbar-dark bg-primary sticky-top">
        <div class="container-fluid">
            <a class="navbar-brand fw-bold" href="<?= BASE_URL ?>index.php">
                <i class="fas fa-cash-register"></i>
                <span>Kasir <?= SITE_NAME ?></span>
            </a>
            
            <!-- INFO PENJUALAN HARI INI -->
            <div class="navbar-nav mx-auto d-flex flex-row align-items-center">
                <div class="text-white text-center">
                    <small class="d-block" style="font-size: 0.75rem; opacity: 0.9;">
                        <i class="fas fa-calendar-day me-1"></i>Hari Ini
                    </small>
                    <div class="d-flex gap-3 align-items-center">
                        <span class="badge bg-success">
                            <i class="fas fa-receipt me-1"></i>
                            <span id="totalTransaksiHariIni">0</span> Transaksi
                        </span>
                        <span class="fw-bold" style="font-size: 1.1rem;">
                            <i class="fas fa-money-bill-wave me-1"></i>
                            Rp <span id="totalPenjualanHariIni">0</span>
                        </span>
                    </div>
                </div>
            </div>
            
            <!-- INDIKATOR STATUS KONEKSI PELADEN (PURE SQL) -->
            <div class="navbar-nav mx-auto" id="connection-warning" style="display: none;">
                <span class="badge bg-danger">
                    <i class="fas fa-wifi-slash me-1"></i> Koneksi Peladen Terputus (Pure SQL Aktif)
                </span>
            </div>
            
            <div class="navbar-nav ms-auto d-flex flex-row align-items-center">
                <span class="navbar-text me-3 d-none d-sm-inline">
                    <i class="fas fa-user"></i> <?= $_SESSION['nama_user'] ?>
                </span>
                <div class="position-relative me-3">
                    <i class="fas fa-shopping-cart text-white fs-5"></i>
                    <span class="cart-badge" id="cartBadge">0</span>
                </div>
                <a href="<?= BASE_URL ?>index.php" class="btn btn-outline-light btn-sm">
                    <i class="fas fa-arrow-left"></i>
                    <span class="d-none d-sm-inline">Kembali</span>
                </a>
            </div>
        </div>
    </nav>



    <div class="container-fluid mt-3">
        <div class="row">
            <!-- Search Barang -->
            <div class="col-md-4">
                <div class="card shadow-sm">
                    <div class="card-header bg-white">
                        <h5 class="card-title mb-0">
                            <i class="fas fa-search me-2"></i>Cari Barang
                        </h5>
                    </div>
                    <div class="card-body">
                        <div class="search-container">
                            <div class="input-group mb-3">
                                <?php $barcodeScanner->renderScanButton('searchBarang', 'scanCompleteTrigger', 'btn-outline-primary'); ?>
                                <input type="text" class="form-control search-input" id="searchBarang" 
                                       placeholder="Scan barcode atau ketik nama barang..." autocomplete="off">
                                <button class="btn btn-outline-secondary" type="button" onclick="clearSearch()">
                                    <i class="fas fa-times"></i>
                                </button>
                            </div>
                            <div class="search-results" id="searchResults"></div>
                        </div>

                        <!-- Barang Tersedia -->
                        <div class="mt-3 barang-tersedia-mobile">
                            <h6 class="mb-2">Barang Tersedia:</h6>
                            <div style="max-height: 400px; overflow-y: auto;" id="availableItems">
                                <?php while ($barang = $barang_result->fetch(PDO::FETCH_ASSOC)): ?>
                                <div class="search-item" onclick="addToCartAndClose(<?php echo $barang['id_barang']; ?>, '<?php echo htmlspecialchars($barang['kode_barang']); ?>', '<?php echo htmlspecialchars($barang['nama_barang']); ?>', <?php echo $barang['harga_jual']; ?>, <?php echo $barang['stok']; ?>, <?php echo $barang['is_titipan']; ?>)">
                                    <div class="d-flex justify-content-between align-items-start">
                                        <div class="flex-grow-1">
                                            <strong><?php echo htmlspecialchars($barang['nama_barang']); ?></strong>
                                            <?php if ($barang['is_titipan']): ?>
                                            <span class="badge badge-titipan ms-1">Titipan</span>
                                            <?php endif; ?>
                                            <br>
                                            <small class="text-muted"><?php echo htmlspecialchars($barang['kode_barang']); ?></small>
                                        </div>
                                        <div class="text-end ms-2">
                                            <div class="fw-bold text-success">Rp <?php echo number_format($barang['harga_jual'], 0, ',', '.'); ?></div>
                                            <small class="text-muted">Stok: <?php echo $barang['stok']; ?></small>
                                        </div>
                                    </div>
                                </div>
                                <?php endwhile; ?>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Keranjang -->
            <div class="col-md-8">
                <div class="card shadow-sm">
                    <div class="card-header bg-white">
                        <h5 class="card-title mb-0">
                            <i class="fas fa-shopping-cart me-2"></i>Keranjang Belanja
                        </h5>
                    </div>
                    <div class="card-body p-0">
                        <div id="cartItems">
                            <div class="text-center text-muted py-5">
                                <i class="fas fa-shopping-cart fa-3x mb-3"></i>
                                <br>Keranjang kosong
                            </div>
                        </div>

                        <div class="total-section" id="totalSection" style="display: none;">
                            <div class="row text-center">
                                <div class="col-12">
                                    <h4 class="mb-0">Total: <span id="totalHarga">Rp 0</span></h4>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Fixed Bottom Action Panel - LAYOUT BARU -->
    <div class="fixed-bottom-action" id="actionPanel" style="display: none;">
        <div class="container-fluid">
            <!-- BARIS TOTAL -->
            <div class="row mb-2">
                <div class="col-12">
                    <div class="total-display-mobile text-center">
                        <span class="total-label">Total Belanja:</span>
                        <span class="total-amount" id="totalDisplayMobile">Rp 0</span>
                    </div>
                </div>
            </div>
            
            <!-- BARIS INPUT & ACTION -->
            <div class="row gx-3 align-items-stretch">
                <!-- KOLOM KIRI: BAYAR & KEMBALI -->
                <div class="col-6">
                    <div class="d-flex flex-column justify-content-between h-100 gap-2">
                        <!-- Bayar -->
                        <div>
                            <div class="fw-bold mb-1 text-start" style="font-size: 13px;">Bayar:</div>
                            <div class="input-group input-group-sm">
                                <span class="input-group-text bg-white">Rp</span>
                                <input type="number" class="form-control" id="totalBayar" placeholder="0" min="0" step="1000" autocomplete="off">
                            </div>
                        </div>
                        
                        <!-- Kembali -->
                        <div>
                            <div class="fw-bold mb-1 text-start" style="font-size: 13px;">Kembali:</div>
                            <div class="form-control form-control-sm bg-light text-success fw-bold text-center d-flex align-items-center justify-content-center" style="height: 31px;">
                                <span id="kembalian">Rp 0</span>
                            </div>
                        </div>
                    </div>
                </div>
                
                <!-- KOLOM KANAN: METODE BAYAR & TOMBOL -->
                <div class="col-6">
                    <div class="d-flex flex-column justify-content-between h-100 gap-2">
                        <!-- Metode Bayar -->
                        <div>
                            <div class="fw-bold mb-1 text-start" style="font-size: 13px;">Metode Pembayaran:</div>
                            <select class="form-select form-select-sm" id="metodeBayar">
                                <?php 
                                $metode_bayar_result->execute();
                                while ($metode = $metode_bayar_result->fetch(PDO::FETCH_ASSOC)): 
                                ?>
                                <option value="<?php echo $metode['id_metode']; ?>">
                                    <?php echo htmlspecialchars($metode['nama_metode']); ?>
                                </option>
                                <?php endwhile; ?>
                            </select>
                        </div>
                        
                        <!-- Tombol Bayar -->
                        <div>
                            <!-- Teks transparan ini adalah trik untuk menyamakan tinggi kotak dengan label "Kembali:" di kiri -->
                            <div class="mb-1" style="font-size: 13px; opacity: 0; user-select: none;">Aksi:</div>
                            <button class="btn btn-secondary w-100 fw-bold btn-sm d-flex align-items-center justify-content-center" id="prosesBtn" disabled style="height: 31px;">
                                <i class="fas fa-cash-register me-2"></i> BAYAR
                            </button>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Audio Element untuk Beep Sound -->
    <audio id="beepSound" preload="auto">
        <source src="<?= BASE_URL ?>assets/sound/scan.mp3" type="audio/mpeg">
    </audio>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    
    <!-- Render Barcode Scanner Modal SETELAH jQuery loaded -->
    <?php $barcodeScanner->renderScannerModal('searchBarang', 'scanCompleteTrigger'); ?>
    
    <!-- Hidden Trigger untuk Auto-Enter Scanner -->
    <input type="text" id="scanCompleteTrigger" style="position: absolute; opacity: 0; pointer-events: none;">

    <!-- 1. Load barang data DULU -->
    <script>
        // Initialize barangData
        window.barangData = {};

        // Load barang data for search
        <?php
        $barang_result->execute();
        while ($barang = $barang_result->fetch(PDO::FETCH_ASSOC)): 
        ?>
        window.barangData[<?php echo $barang['id_barang']; ?>] = {
            id: <?php echo $barang['id_barang']; ?>,
            kode: '<?php echo htmlspecialchars($barang['kode_barang']); ?>',
            nama: '<?php echo htmlspecialchars($barang['nama_barang']); ?>',
            harga: <?php echo $barang['harga_jual']; ?>,
            stok: <?php echo $barang['stok']; ?>,
            is_titipan: <?php echo $barang['is_titipan']; ?>
        };
        <?php endwhile; ?>

        console.log('Barang data loaded:', Object.keys(window.barangData).length, 'items');
    </script>



    <!-- 2. Load kasir.js (Pure SQL Architecture) -->
    <script src="kasir.js?v=<?= time() ?>"></script>

    <!-- 3. Initialize aplikasi dan Global PWA App Shell -->
    <script>
        if ('serviceWorker' in navigator) {
            window.addEventListener('load', async () => {
                try {
                    const regs = await navigator.serviceWorker.getRegistrations();
                    for (const reg of regs) {
                        if (reg.active && reg.active.scriptURL.includes('/modules/penjualan/sw.js')) {
                            await reg.unregister();
                        }
                    }
                    await navigator.serviceWorker.register('<?= BASE_URL ?>sw.js', { scope: '<?= BASE_URL ?>' });
                } catch (error) {
                    console.warn('Service Worker setup skipped:', error);
                }
            });
        }

        if (window.indexedDB && typeof indexedDB.deleteDatabase === 'function') {
            try { indexedDB.deleteDatabase('kasir-offline-db'); } catch (e) {}
        }

        function updateConnectionBanner() {
            const warningEl = document.getElementById('connection-warning');
            const prosesBtn = document.getElementById('prosesBtn');
            const online = navigator.onLine;
            if (warningEl) {
                warningEl.style.display = online ? 'none' : 'block';
            }
            if (!online && prosesBtn) {
                prosesBtn.disabled = true;
            } else if (online && typeof updateKembalian === 'function') {
                updateKembalian();
            }
        }

        window.addEventListener('online', updateConnectionBanner);
        window.addEventListener('offline', updateConnectionBanner);

        document.addEventListener('DOMContentLoaded', () => {
            updateConnectionBanner();

            if (typeof initKasir === 'function') {
                initKasir();
                if (typeof loadTotalHariIni === 'function') {
                    loadTotalHariIni();
                }
            } else {
                console.error('initKasir function not found!');
            }
        });
    </script>
</body>
</html>