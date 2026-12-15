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
    SELECT p.*, u.nama_user, m.nama_metode 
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
    SELECT d.*, b.nama_barang, b.kode_barang 
    FROM detail_penjualan d 
    LEFT JOIN barang b ON d.id_barang = b.id_barang 
    WHERE d.id_penjualan = ?
");
$stmt->execute([$id_penjualan]);
$detail_penjualan = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Detail Penjualan - <?= SITE_NAME ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <style>
        .receipt {
            max-width: 400px;
            margin: 0 auto;
            background: white;
            padding: 20px;
            border: 1px solid #ddd;
        }
        .receipt-header {
            text-align: center;
            border-bottom: 2px dashed #333;
            padding-bottom: 15px;
            margin-bottom: 15px;
        }
        .receipt-item {
            display: flex;
            justify-content: space-between;
            margin-bottom: 8px;
        }
        .receipt-total {
            border-top: 2px dashed #333;
            padding-top: 15px;
            margin-top: 15px;
            font-weight: bold;
        }
        @media print {
            .no-print {
                display: none !important;
            }
            .receipt {
                border: none;
                box-shadow: none;
            }
        }
    </style>
</head>
<body>
    <div class="container mt-4">
        <!-- Header -->
        <div class="d-flex justify-content-between align-items-center mb-4 no-print">
            <h2>
                <i class="fas fa-receipt"></i>
                Detail Penjualan
            </h2>
            <div>
                <button class="btn btn-success me-2" onclick="window.print()">
                    <i class="fas fa-print"></i> Print Struk
                </button>
                <a href="kasir.php" class="btn btn-primary">
                    <i class="fas fa-plus"></i> Transaksi Baru
                </a>
            </div>
        </div>

        <!-- Receipt -->
        <div class="receipt shadow">
            <!-- Header Receipt -->
            <div class="receipt-header">
                <h4 class="mb-2"><?= SITE_NAME ?></h4>
                <p class="mb-1">Struk Penjualan</p>
                <p class="mb-0">
                    <small><?= date('d/m/Y H:i:s', strtotime($penjualan['created_at'])) ?></small>
                </p>
            </div>

            <!-- Info Penjualan -->
            <div class="mb-3">
                <div class="receipt-item">
                    <span>No Faktur:</span>
                    <span><strong><?= htmlspecialchars($penjualan['no_faktur']) ?></strong></span>
                </div>
                <div class="receipt-item">
                    <span>Kasir:</span>
                    <span><?= htmlspecialchars($penjualan['nama_user']) ?></span>
                </div>
                <div class="receipt-item">
                    <span>Metode Bayar:</span>
                    <span><?= htmlspecialchars($penjualan['nama_metode']) ?></span>
                </div>
            </div>

            <!-- Items -->
            <div class="mb-3">
                <div class="receipt-item text-muted">
                    <span>Barang</span>
                    <span>Subtotal</span>
                </div>
                <?php foreach ($detail_penjualan as $item): ?>
                <div class="receipt-item">
                    <span>
                        <?= htmlspecialchars($item['nama_barang']) ?> 
                        (<?= $item['qty'] ?> x Rp <?= number_format($item['harga_satuan'], 0, ',', '.') ?>)
                    </span>
                    <span>Rp <?= number_format($item['subtotal'], 0, ',', '.') ?></span>
                </div>
                <?php endforeach; ?>
            </div>

            <!-- Total -->
            <div class="receipt-total">
                <div class="receipt-item">
                    <span>Total:</span>
                    <span>Rp <?= number_format($penjualan['total_harga'], 0, ',', '.') ?></span>
                </div>
                <div class="receipt-item">
                    <span>Bayar:</span>
                    <span>Rp <?= number_format($penjualan['total_bayar'], 0, ',', '.') ?></span>
                </div>
                <div class="receipt-item">
                    <span>Kembali:</span>
                    <span>Rp <?= number_format($penjualan['kembalian'], 0, ',', '.') ?></span>
                </div>
            </div>

            <!-- Footer -->
            <div class="text-center mt-4">
                <p class="mb-1">Terima kasih atas kunjungannya</p>
                <p class="text-muted"><small>Barang yang sudah dibeli tidak dapat dikembalikan</small></p>
            </div>
        </div>

        <!-- Action Buttons -->
        <div class="text-center mt-4 no-print">
            <a href="kasir.php" class="btn btn-lg btn-success">
                <i class="fas fa-cash-register"></i> Mulai Transaksi Baru
            </a>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Auto print jika parameter print=1
        if (window.location.search.includes('print=1')) {
            window.print();
        }
        
        // Keyboard shortcut
        document.addEventListener('keydown', function(e) {
            if (e.key === 'Escape') {
                window.location.href = 'kasir.php';
            }
        });
    </script>
</body>
</html>