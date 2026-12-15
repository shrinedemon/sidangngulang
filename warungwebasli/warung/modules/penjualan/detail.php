<?php
// file: modules/penjualan/detail.php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../config/constants.php';
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/functions.php';

$auth = new Auth();

if (!$auth->checkAuth()) {
    Functions::redirect(BASE_URL . 'modules/auth/login.php');
    exit();
}

if (!$auth->checkPermission(LEVEL_KASIR)) {
    Functions::redirect(BASE_URL . 'index.php', 'Anda tidak memiliki akses!', 'error');
    exit();
}

// Get ID penjualan dari URL
$id_penjualan = $_GET['id'] ?? 0;

if (!$id_penjualan) {
    Functions::redirect(BASE_URL . 'modules/penjualan/kasir.php', 'ID penjualan tidak valid!', 'error');
    exit();
}

$database = new Database();
$conn = $database->getConnection();

// Ambil data penjualan
$stmt = $conn->prepare("
    SELECT p.*, u.nama_user, m.nama_metode, m.kode_metode
    FROM penjualan p 
    LEFT JOIN user u ON p.id_user = u.id_user 
    LEFT JOIN metode_bayar m ON p.id_metode_bayar = m.id_metode 
    WHERE p.id_penjualan = ?
");
$stmt->execute([$id_penjualan]);
$penjualan = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$penjualan) {
    Functions::redirect(BASE_URL . 'modules/penjualan/kasir.php', 'Data penjualan tidak ditemukan!', 'error');
    exit();
}

// Ambil detail penjualan
$stmt = $conn->prepare("
    SELECT d.*, b.nama_barang, b.kode_barang, b.is_titipan
    FROM detail_penjualan d 
    LEFT JOIN barang b ON d.id_barang = b.id_barang 
    WHERE d.id_penjualan = ?
    ORDER BY d.id_detail
");
$stmt->execute([$id_penjualan]);
$detail_penjualan = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Hitung total items
$total_items = array_sum(array_column($detail_penjualan, 'qty'));
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Struk - <?= SITE_NAME ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <style>
        :root {
            --primary-color: #0d6efd;
            --success-color: #198754;
            --danger-color: #dc3545;
            --warning-color: #ffc107;
        }
        
        body {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            padding-bottom: 80px;
        }
        
        .mobile-receipt {
            background: white;
            border-radius: 20px;
            box-shadow: 0 10px 30px rgba(0,0,0,0.2);
            overflow: hidden;
            margin: 20px 10px;
        }
        
        .receipt-header {
            background: linear-gradient(135deg, var(--primary-color), #0a58ca);
            color: white;
            padding: 25px 20px;
            text-align: center;
            position: relative;
        }
        
        .receipt-badge {
            position: absolute;
            top: 15px;
            right: 20px;
            background: var(--success-color);
            color: white;
            padding: 5px 12px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: bold;
        }
        
        .receipt-content {
            padding: 0;
        }
        
        .receipt-section {
            padding: 20px;
            border-bottom: 1px solid #f0f0f0;
        }
        
        .receipt-section:last-child {
            border-bottom: none;
        }
        
        .item-row {
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            padding: 12px 0;
            border-bottom: 1px dashed #f0f0f0;
        }
        
        .item-row:last-child {
            border-bottom: none;
        }
        
        .item-info {
            flex: 1;
        }
        
        .item-name {
            font-weight: 600;
            margin-bottom: 4px;
            line-height: 1.3;
        }
        
        .item-meta {
            font-size: 12px;
            color: #666;
        }
        
        .item-price {
            text-align: right;
            font-weight: 600;
        }
        
        .badge-titipan {
            background: var(--warning-color);
            color: #000;
            font-size: 10px;
            padding: 2px 6px;
        }
        
        .total-section {
            background: #f8f9fa;
            border-radius: 15px;
            padding: 20px;
            margin: 15px;
        }
        
        .total-row {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 8px 0;
            font-size: 16px;
        }
        
        .grand-total {
            font-size: 20px;
            font-weight: bold;
            color: var(--success-color);
            border-top: 2px dashed #ddd;
            padding-top: 12px;
            margin-top: 8px;
        }
        
        .payment-method {
            background: #e8f5e8;
            border: 1px solid #c8e6c9;
            border-radius: 10px;
            padding: 15px;
            margin: 10px 0;
        }
        
        .action-buttons {
            position: fixed;
            bottom: 0;
            left: 0;
            right: 0;
            background: white;
            padding: 15px;
            box-shadow: 0 -5px 20px rgba(0,0,0,0.1);
            display: flex;
            gap: 10px;
        }
        
        .btn-action {
            flex: 1;
            border-radius: 15px;
            padding: 15px;
            font-weight: 600;
            border: none;
        }
        
        .btn-print {
            background: var(--primary-color);
            color: white;
        }
        
        .btn-new {
            background: var(--success-color);
            color: white;
        }
        
        .datetime {
            font-size: 13px;
            opacity: 0.8;
        }
        
        .faktur-number {
            font-size: 14px;
            font-weight: 600;
            margin-top: 5px;
        }
        
        @media print {
            body {
                background: white !important;
            }
            .action-buttons {
                display: none !important;
            }
            .mobile-receipt {
                box-shadow: none !important;
                margin: 0 !important;
            }
        }
        
        /* Animations */
        .success-animation {
            animation: successPulse 2s ease-in-out;
        }
        
        @keyframes successPulse {
            0% { transform: scale(1); }
            50% { transform: scale(1.02); }
            100% { transform: scale(1); }
        }
    </style>
</head>
<body class="mobile-optimized">
    <!-- Receipt Container -->
    <div class="mobile-receipt success-animation">
        <!-- Header -->
        <div class="receipt-header">
            <div class="receipt-badge">
                <i class="fas fa-check-circle me-1"></i>SUKSES
            </div>
            <h4 class="mb-2">
                <i class="fas fa-store me-2"></i><?= SITE_NAME ?>
            </h4>
            <p class="mb-1">Transaksi Berhasil</p>
            <div class="datetime">
                <i class="far fa-clock me-1"></i>
                <?= date('d/m/Y H:i:s', strtotime($penjualan['created_at'])) ?>
            </div>
            <div class="faktur-number">
                <?= htmlspecialchars($penjualan['no_faktur']) ?>
            </div>
        </div>

        <div class="receipt-content">
            <!-- Kasir Info -->
            <div class="receipt-section">
                <div class="d-flex justify-content-between align-items-center">
                    <div>
                        <small class="text-muted">Dilayani oleh</small>
                        <div class="fw-bold"><?= htmlspecialchars($penjualan['nama_user']) ?></div>
                    </div>
                    <div class="text-end">
                        <small class="text-muted"><?= $total_items ?> item</small>
                        <div class="payment-method">
                            <i class="fas fa-credit-card me-1"></i>
                            <?= htmlspecialchars($penjualan['nama_metode']) ?>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Items -->
            <div class="receipt-section">
                <h6 class="mb-3">
                    <i class="fas fa-list me-2"></i>Detail Pembelian
                </h6>
                <?php foreach ($detail_penjualan as $item): ?>
                <div class="item-row">
                    <div class="item-info">
                        <div class="item-name">
                            <?= htmlspecialchars($item['nama_barang']) ?>
                            <?php if ($item['is_titipan']): ?>
                            <span class="badge-titipan">Titipan</span>
                            <?php endif; ?>
                        </div>
                        <div class="item-meta">
                            <?= $item['qty'] ?> x Rp <?= number_format($item['harga_satuan'], 0, ',', '.') ?>
                            | <?= htmlspecialchars($item['kode_barang']) ?>
                        </div>
                    </div>
                    <div class="item-price text-success">
                        Rp <?= number_format($item['subtotal'], 0, ',', '.') ?>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>

            <!-- Total -->
            <div class="total-section">
                <div class="total-row">
                    <span>Subtotal:</span>
                    <span>Rp <?= number_format($penjualan['total_harga'], 0, ',', '.') ?></span>
                </div>
                <?php if ($penjualan['charge_fee'] > 0): ?>
                <div class="total-row">
                    <span>Biaya Layanan:</span>
                    <span>Rp <?= number_format($penjualan['charge_fee'], 0, ',', '.') ?></span>
                </div>
                <?php endif; ?>
                <div class="total-row">
                    <span>Total Bayar:</span>
                    <span class="fw-bold">Rp <?= number_format($penjualan['total_harga'], 0, ',', '.') ?></span>
                </div>
                <div class="total-row">
                    <span>Tunai:</span>
                    <span>Rp <?= number_format($penjualan['total_bayar'], 0, ',', '.') ?></span>
                </div>
                <div class="total-row grand-total">
                    <span>Kembalian:</span>
                    <span>Rp <?= number_format($penjualan['kembalian'], 0, ',', '.') ?></span>
                </div>
            </div>

            <!-- Footer Message -->
            <div class="receipt-section text-center text-muted">
                <p class="mb-2">
                    <i class="fas fa-shield-alt me-1"></i>
                    Transaksi Aman & Terverifikasi
                </p>
                <small>
                    Terima kasih telah berbelanja di <?= SITE_NAME ?>
                </small>
            </div>
        </div>
    </div>

    <!-- Fixed Action Buttons -->
    <div class="action-buttons">
        <button class="btn-action btn-print" onclick="printReceipt()">
            <i class="fas fa-print me-2"></i>Print Struk
        </button>
        <a href="kasir.php" class="btn-action btn-new">
            <i class="fas fa-plus me-2"></i>Transaksi Baru
        </a>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Print receipt
        function printReceipt() {
            window.print();
        }
        
        // Auto print jika parameter print=1
        if (window.location.search.includes('print=1')) {
            setTimeout(() => {
                window.print();
            }, 1000);
        }
        
        // Keyboard shortcuts untuk kasir
        document.addEventListener('keydown', function(e) {
            // ESC - Kembali ke kasir
            if (e.key === 'Escape') {
                window.location.href = 'kasir.php';
            }
            // P - Print struk
            if (e.key === 'p' || e.key === 'P') {
                printReceipt();
            }
            // N - Transaksi baru
            if (e.key === 'n' || e.key === 'N') {
                window.location.href = 'kasir.php';
            }
        });
        
        // Swipe down untuk refresh (optional)
        let startY;
        document.addEventListener('touchstart', e => {
            startY = e.touches[0].clientY;
        });
        
        document.addEventListener('touchend', e => {
            const endY = e.changedTouches[0].clientY;
            if (startY - endY > 100) { // swipe down
                window.location.href = 'kasir.php';
            }
        });
        
        // Play success sound
        function playSuccessSound() {
            const audio = new Audio('<?= BASE_URL ?>assets/sound/success.mp3');
            audio.play().catch(e => console.log('Audio play failed'));
        }
        
        // Play sound ketika page load
        window.addEventListener('load', playSuccessSound);
        
        console.log('Detail pembayaran loaded - Mobile optimized for kasir');
    </script>
</body>
</html>