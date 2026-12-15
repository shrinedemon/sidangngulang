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

$db = (new Database())->getConnection();

// Get transaction ID
$transaction_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if ($transaction_id == 0) {
    Functions::redirect('kasir.php', 'Transaksi tidak valid!', 'error');
}

// Get transaction data
try {
    $stmt = $db->prepare("
        SELECT p.*, u.nama_user, m.nama_metode, m.kode_metode
        FROM penjualan p 
        LEFT JOIN user u ON p.id_user = u.id_user 
        LEFT JOIN metode_bayar m ON p.id_metode_bayar = m.id_metode 
        WHERE p.id_penjualan = ?
    ");
    $stmt->execute([$transaction_id]);
    $transaction = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$transaction) {
        Functions::redirect('kasir.php', 'Transaksi tidak ditemukan!', 'error');
    }
    
    // Get transaction details
    $stmt = $db->prepare("
        SELECT d.*, b.nama_barang, b.kode_barang
        FROM detail_penjualan d 
        LEFT JOIN barang b ON d.id_barang = b.id_barang 
        WHERE d.id_penjualan = ?
    ");
    $stmt->execute([$transaction_id]);
    $details = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
} catch(PDOException $e) {
    Functions::redirect('kasir.php', 'Error: ' . $e->getMessage(), 'error');
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Struk - <?= SITE_NAME ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css">
    <style>
        @media print {
            .no-print {
                display: none !important;
            }
            body {
                font-size: 12px;
                padding: 0;
                margin: 0;
            }
            .container {
                max-width: 100% !important;
                padding: 10px;
            }
        }
        .receipt {
            max-width: 300px;
            margin: 0 auto;
            border: 1px solid #ddd;
            padding: 15px;
            font-family: 'Courier New', monospace;
        }
        .receipt-header {
            text-align: center;
            border-bottom: 1px dashed #ddd;
            padding-bottom: 10px;
            margin-bottom: 10px;
        }
        .receipt-item {
            display: flex;
            justify-content: space-between;
            margin-bottom: 5px;
        }
        .receipt-footer {
            border-top: 1px dashed #ddd;
            padding-top: 10px;
            margin-top: 10px;
            text-align: center;
        }
    </style>
</head>
<body>
    <div class="container py-4">
        <div class="row justify-content-center">
            <div class="col-md-6">
                <!-- Action Buttons -->
                <div class="d-flex justify-content-between mb-3 no-print">
                    <a href="kasir.php" class="btn btn-primary">
                        <i class="bi bi-arrow-left"></i> Kembali ke Kasir
                    </a>
                    <button onclick="window.print()" class="btn btn-success">
                        <i class="bi bi-printer"></i> Cetak Struk
                    </button>
                </div>

                <!-- Receipt -->
                <div class="receipt">
                    <div class="receipt-header">
                        <h4 class="mb-1"><?= SITE_NAME ?></h4>
                        <p class="mb-1 small">Terima Kasih Atas Kunjungan Anda</p>
                        <p class="mb-0 small"><?= date('d/m/Y H:i', strtotime($transaction['tanggal_penjualan'])) ?></p>
                    </div>

                    <div class="mb-2">
                        <div class="receipt-item">
                            <span>No. Faktur:</span>
                            <span><?= $transaction['no_faktur'] ?></span>
                        </div>
                        <div class="receipt-item">
                            <span>Kasir:</span>
                            <span><?= $transaction['nama_user'] ?></span>
                        </div>
                    </div>

                    <div class="mb-2">
                        <?php foreach ($details as $item): ?>
                        <div class="receipt-item">
                            <div>
                                <div><?= $item['nama_barang'] ?></div>
                                <small><?= $item['qty'] ?> x <?= Functions::formatRupiah($item['harga_satuan']) ?></small>
                            </div>
                            <div><?= Functions::formatRupiah($item['subtotal']) ?></div>
                        </div>
                        <?php endforeach; ?>
                    </div>

                    <div class="mb-2">
                        <div class="receipt-item">
                            <span>Subtotal:</span>
                            <span><?= Functions::formatRupiah($transaction['total_harga'] - $transaction['charge_fee']) ?></span>
                        </div>
                        <?php if ($transaction['charge_fee'] > 0): ?>
                        <div class="receipt-item">
                            <span>Biaya Admin:</span>
                            <span><?= Functions::formatRupiah($transaction['charge_fee']) ?></span>
                        </div>
                        <?php endif; ?>
                        <div class="receipt-item">
                            <strong>Total:</strong>
                            <strong><?= Functions::formatRupiah($transaction['total_harga']) ?></strong>
                        </div>
                        <div class="receipt-item">
                            <span>Bayar:</span>
                            <span><?= Functions::formatRupiah($transaction['total_bayar']) ?></span>
                        </div>
                        <div class="receipt-item">
                            <strong>Kembali:</strong>
                            <strong><?= Functions::formatRupiah($transaction['kembalian']) ?></strong>
                        </div>
                    </div>

                    <div class="mb-2">
                        <div class="receipt-item">
                            <span>Metode Bayar:</span>
                            <span><?= $transaction['nama_metode'] ?></span>
                        </div>
                    </div>

                    <div class="receipt-footer">
                        <p class="mb-1">*** Terima Kasih ***</p>
                        <p class="mb-0 small">Barang yang sudah dibeli tidak dapat ditukar/dikembalikan</p>
                    </div>
                </div>

                <!-- Success Message -->
                <div class="alert alert-success text-center mt-3 no-print">
                    <h4><i class="bi bi-check-circle"></i> Transaksi Berhasil!</h4>
                    <p class="mb-0">Struk telah dicetak. Transaksi #<?= $transaction['no_faktur'] ?> berhasil diproses.</p>
                </div>
            </div>
        </div>
    </div>

    <!-- Auto print on page load -->
    <script>
        window.onload = function() {
            // Auto print after 1 second
            setTimeout(function() {
                window.print();
            }, 1000);
        };
    </script>
</body>
</html>