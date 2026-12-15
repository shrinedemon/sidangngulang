<?php
// SESSION START HARUS PERTAMA!
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// REQUIRE FILE - PASTIKAN PATH BENAR
$base_dir = __DIR__ . '/../../';
require_once $base_dir . 'config/database.php';
require_once $base_dir . 'config/constants.php';
require_once $base_dir . 'includes/auth.php';
require_once $base_dir . 'includes/security.php';
require_once $base_dir . 'includes/functions.php';

// DEBUG: Check if everything loaded
if (!defined('SITE_NAME')) {
    die('ERROR: SITE_NAME constant not loaded!');
}

$auth = new Auth();

// CHECK AUTH
if (!$auth->checkAuth()) {
    Functions::redirect('../../modules/auth/login.php');
    exit();
}

// ONLY ADMIN CAN ACCESS
if ($_SESSION['level'] != 'admin') {
    Functions::redirect('../../index.php', 'Akses ditolak!', 'error');
}

$db = (new Database())->getConnection();

// Get transaction ID
$id_penjualan = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if ($id_penjualan == 0) {
    Functions::redirect('history.php', 'Transaksi tidak valid!', 'error');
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
    $stmt->execute([$id_penjualan]);
    $transaction = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$transaction) {
        Functions::redirect('history.php', 'Transaksi tidak ditemukan!', 'error');
    }
    
    // Get transaction details
    $stmt = $db->prepare("
        SELECT d.*, b.nama_barang, b.kode_barang, b.stok as stok_sekarang,
               b.is_titipan, b.id_pemilik, p.nama_pemilik
        FROM detail_penjualan d
        LEFT JOIN barang b ON d.id_barang = b.id_barang
        LEFT JOIN pemilik_barang_titipan p ON b.id_pemilik = p.id_pemilik
        WHERE d.id_penjualan = ?
        ORDER BY d.id_detail
    ");
    $stmt->execute([$id_penjualan]);
    $details = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
} catch(PDOException $e) {
    Functions::redirect('history.php', 'Error: ' . $e->getMessage(), 'error');
}

// Handle item correction
if ($_POST && isset($_POST['correct_item'])) {
    $id_detail = (int)$_POST['id_detail'];
    $new_qty = (int)$_POST['new_qty'];
    
    try {
        $db->beginTransaction();
        
        // 1. Get original data
        $stmt = $db->prepare("
            SELECT d.qty as old_qty, d.id_barang, d.harga_satuan, b.nama_barang, b.stok
            FROM detail_penjualan d
            LEFT JOIN barang b ON d.id_barang = b.id_barang
            WHERE d.id_detail = ?
        ");
        $stmt->execute([$id_detail]);
        $item_data = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if (!$item_data) {
            throw new Exception("Item tidak ditemukan!");
        }
        
        $old_qty = $item_data['old_qty'];
        $id_barang = $item_data['id_barang'];
        $harga_satuan = $item_data['harga_satuan'];
        $current_stock = $item_data['stok'];
        
        // 2. Validate new quantity
        if ($new_qty < 1) {
            throw new Exception("Quantity minimal 1!");
        }
        
        // 3. Calculate stock adjustment
        $qty_diff = $new_qty - $old_qty;
        
        // Check if enough stock available (for increase)
        if ($qty_diff > 0 && $current_stock < $qty_diff) {
            throw new Exception("Stok tidak mencukupi! Stok tersedia: " . $current_stock);
        }
        
        if ($qty_diff != 0) {
            // 4. Update stock
            $stmt = $db->prepare("UPDATE barang SET stok = stok - ? WHERE id_barang = ?");
            $stmt->execute([$qty_diff, $id_barang]);
            
            // 5. Update transaction detail
            $new_subtotal = $harga_satuan * $new_qty;
            
            $stmt = $db->prepare("
                UPDATE detail_penjualan 
                SET qty = ?, subtotal = ? 
                WHERE id_detail = ?
            ");
            $stmt->execute([$new_qty, $new_subtotal, $id_detail]);
            
            // 6. Update main transaction total
            $stmt = $db->prepare("
                UPDATE penjualan 
                SET total_harga = (
                    SELECT SUM(subtotal) FROM detail_penjualan WHERE id_penjualan = ?
                ),
                updated_at = NOW()
                WHERE id_penjualan = ?
            ");
            $stmt->execute([$id_penjualan, $id_penjualan]);
            
            // 7. Recalculate payment if needed
            if ($transaction['total_bayar'] > 0) {
                $new_total = $transaction['total_harga'] + ($new_subtotal - ($harga_satuan * $old_qty));
                $new_kembalian = $transaction['total_bayar'] - $new_total;
                
                if ($new_kembalian >= 0) {
                    $stmt = $db->prepare("
                        UPDATE penjualan 
                        SET total_harga = ?, kembalian = ?, updated_at = NOW()
                        WHERE id_penjualan = ?
                    ");
                    $stmt->execute([$new_total, $new_kembalian, $id_penjualan]);
                }
            }
            
            // 8. Log stock adjustment
            $stmt = $db->prepare("
                INSERT INTO log_stok (id_barang, stok_sebelum, stok_sesudah, selisih, jenis, id_referensi, id_user, keterangan)
                VALUES (?, ?, ?, ?, 'koreksi', ?, ?, ?)
            ");
            $stmt->execute([
                $id_barang,
                $current_stock,
                $current_stock - $qty_diff,
                -$qty_diff,
                $id_penjualan,
                $_SESSION['user_id'],
                "Koreksi penjualan {$transaction['no_faktur']}: {$old_qty} → {$new_qty}"
            ]);
        }
        
        $db->commit();
        
        Functions::redirect('detail.php?id=' . $id_penjualan, 'Item berhasil dikoreksi! Stok disesuaikan.', 'success');
        
    } catch(Exception $e) {
        $db->rollBack();
        Functions::redirect('detail.php?id=' . $id_penjualan, 'Gagal koreksi item: ' . $e->getMessage(), 'error');
    }
}

// Handle remove item
if ($_POST && isset($_POST['remove_item'])) {
    $id_detail = (int)$_POST['id_detail'];
    
    try {
        $db->beginTransaction();
        
        // 1. Get item data untuk restore stok
        $stmt = $db->prepare("
            SELECT d.qty, d.id_barang, d.harga_satuan, b.nama_barang, b.stok
            FROM detail_penjualan d
            LEFT JOIN barang b ON d.id_barang = b.id_barang
            WHERE d.id_detail = ?
        ");
        $stmt->execute([$id_detail]);
        $item_data = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if (!$item_data) {
            throw new Exception("Item tidak ditemukan!");
        }
        
        $subtotal_to_remove = $item_data['harga_satuan'] * $item_data['qty'];
        
        // 2. Restore stock
        $stmt = $db->prepare("UPDATE barang SET stok = stok + ? WHERE id_barang = ?");
        $stmt->execute([$item_data['qty'], $item_data['id_barang']]);
        
        // 3. Delete item from transaction
        $stmt = $db->prepare("DELETE FROM detail_penjualan WHERE id_detail = ?");
        $stmt->execute([$id_detail]);
        
        // 4. Update main transaction total
        $new_total = $transaction['total_harga'] - $subtotal_to_remove;
        $new_kembalian = $transaction['total_bayar'] - $new_total;
        
        $stmt = $db->prepare("
            UPDATE penjualan 
            SET total_harga = ?, 
                kembalian = ?,
                updated_at = NOW()
            WHERE id_penjualan = ?
        ");
        $stmt->execute([$new_total, $new_kembalian, $id_penjualan]);
        
        // 5. Log stock restoration
        $stmt = $db->prepare("
            INSERT INTO log_stok (id_barang, stok_sebelum, stok_sesudah, selisih, jenis, id_referensi, id_user, keterangan)
            VALUES (?, ?, ?, ?, 'retur', ?, ?, ?)
        ");
        $stmt->execute([
            $item_data['id_barang'],
            $item_data['stok'],
            $item_data['stok'] + $item_data['qty'],
            $item_data['qty'],
            $id_penjualan,
            $_SESSION['user_id'],
            "Hapus item dari penjualan {$transaction['no_faktur']}"
        ]);
        
        $db->commit();
        
        Functions::redirect('detail.php?id=' . $id_penjualan, 'Item berhasil dihapus! Stok dikembalikan.', 'success');
        
    } catch(Exception $e) {
        $db->rollBack();
        Functions::redirect('detail.php?id=' . $id_penjualan, 'Gagal hapus item: ' . $e->getMessage(), 'error');
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Detail Transaksi - <?= SITE_NAME ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css">
    
    <style>
        .item-titipan { background-color: #fff3cd !important; border-left: 4px solid #ffc107; }
        .max-stock-hint { font-size: 0.75rem; color: #6c757d; }
        .stock-low { color: #dc3545; font-weight: bold; }
        .stock-medium { color: #ffc107; font-weight: bold; }
        .stock-good { color: #198754; }
    </style>
</head>
<body>
    <!-- Simple Navigation -->
    <nav class="navbar navbar-expand-lg navbar-dark bg-primary">
        <div class="container">
            <a class="navbar-brand" href="../../index.php">
                <i class="bi bi-shop"></i> <?= SITE_NAME ?>
            </a>
            <div class="navbar-nav ms-auto">
                <a class="nav-link" href="history.php">
                    <i class="bi bi-arrow-left"></i> Kembali ke History
                </a>
                <span class="nav-link">User: <?= $_SESSION['nama_user'] ?? 'Unknown' ?></span>
            </div>
        </div>
    </nav>
    
    <div class="container-fluid py-3">
        <div class="row">
            <div class="col-12">
                <div class="d-flex justify-content-between align-items-center mb-4">
                    <h2 class="mb-0">
                        <i class="bi bi-receipt"></i> Detail Transaksi
                    </h2>
                    <div>
                        <a href="history.php" class="btn btn-secondary">
                            <i class="bi bi-arrow-left"></i> Kembali
                        </a>
                        <a href="cetak.php?id=<?= $id_penjualan ?>" target="_blank" class="btn btn-primary">
                            <i class="bi bi-printer"></i> Cetak Ulang
                        </a>
                    </div>
                </div>
                
                <?php Functions::showFlashMessage(); ?>
            </div>
        </div>

        <!-- Transaction Info -->
        <div class="card mb-4">
            <div class="card-header">
                <h5 class="card-title mb-0">
                    <i class="bi bi-info-circle"></i> Informasi Transaksi
                </h5>
            </div>
            <div class="card-body">
                <div class="row">
                    <div class="col-md-3 mb-3">
                        <strong>No. Faktur:</strong><br>
                        <span class="badge bg-secondary"><?= Functions::escape($transaction['no_faktur']) ?></span>
                    </div>
                    <div class="col-md-3 mb-3">
                        <strong>Tanggal:</strong><br>
                        <?= Functions::formatDateTime($transaction['tanggal_penjualan']) ?>
                    </div>
                    <div class="col-md-3 mb-3">
                        <strong>Kasir:</strong><br>
                        <?= Functions::escape($transaction['nama_user']) ?>
                    </div>
                    <div class="col-md-3 mb-3">
                        <strong>Total:</strong><br>
                        <span class="fw-bold text-success fs-5"><?= Functions::formatRupiah($transaction['total_harga']) ?></span>
                    </div>
                </div>
            </div>
        </div>

        <!-- Items Table -->
        <div class="card">
            <div class="card-header">
                <h5 class="card-title mb-0">
                    <i class="bi bi-list-check"></i> Daftar Item
                    <small class="text-muted">(Klik tombol ✔ untuk update quantity)</small>
                </h5>
            </div>
            <div class="card-body">
                <?php if (empty($details)): ?>
                    <div class="text-center py-4">
                        <i class="bi bi-cart-x display-1 text-muted"></i>
                        <h5 class="text-muted">Tidak ada item</h5>
                    </div>
                <?php else: ?>
                <div class="table-responsive">
                    <table class="table table-striped table-hover">
                        <thead>
                            <tr>
                                <th>#</th>
                                <th>Nama Barang</th>
                                <th>Qty</th>
                                <th>Harga</th>
                                <th>Subtotal</th>
                                <th>Stok Sekarang</th>
                                <th>Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($details as $index => $item): 
                                $max_qty = $item['stok_sekarang'] + $item['qty'];
                                $is_titipan = $item['is_titipan'] == 1;
                            ?>
                            <tr class="<?= $is_titipan ? 'item-titipan' : '' ?>">
                                <td><?= $index + 1 ?></td>
                                <td>
                                    <div>
                                        <?= Functions::escape($item['nama_barang']) ?>
                                        <?php if ($is_titipan): ?>
                                            <span class="badge bg-warning text-dark ms-1">
                                                <i class="bi bi-box-arrow-in-down"></i> Titipan
                                            </span>
                                        <?php endif; ?>
                                    </div>
                                    <small class="text-muted"><?= Functions::escape($item['kode_barang']) ?></small>
                                </td>
                                <td>
                                    <!-- SIMPLE FORM TANPA JAVASCRIPT COMPLEX -->
                                    <form method="POST" action="" class="d-inline" 
                                          onsubmit="return confirmUpdate(this)">
                                        <input type="hidden" name="id_detail" value="<?= $item['id_detail'] ?>">
                                        <input type="hidden" name="correct_item" value="1">
                                        <div class="input-group input-group-sm" style="width: 140px;">
                                            <input type="number" class="form-control" name="new_qty" 
                                                value="<?= $item['qty'] ?>" min="1" max="<?= $max_qty ?>">
                                            <button type="submit" class="btn btn-outline-primary">
                                                <i class="bi bi-check"></i>
                                            </button>
                                        </div>
                                        <div class="max-stock-hint mt-1">
                                            Max: <?= $max_qty ?>
                                        </div>
                                    </form>
                                </td>
                                <td><?= Functions::formatRupiah($item['harga_satuan']) ?></td>
                                <td class="fw-bold"><?= Functions::formatRupiah($item['subtotal']) ?></td>
                                <td>
                                    <span class="badge bg-<?= $item['stok_sekarang'] < 5 ? 'danger' : ($item['stok_sekarang'] < 10 ? 'warning' : 'success') ?>">
                                        <?= $item['stok_sekarang'] ?>
                                    </span>
                                </td>
                                <td>
                                    <form method="POST" action="" class="d-inline">
                                        <input type="hidden" name="id_detail" value="<?= $item['id_detail'] ?>">
                                        <input type="hidden" name="remove_item" value="1">
                                        <button type="submit" class="btn btn-outline-danger btn-sm"
                                                onclick="return confirm('Hapus <?= Functions::escape($item['nama_barang']) ?>? Stok akan dikembalikan.')">
                                            <i class="bi bi-trash"></i>
                                        </button>
                                    </form>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
                <?php endif; ?>
            </div>
        </div>

        <!-- Void Transaction -->
        <?php if ($transaction['status'] == 'selesai'): ?>
        <div class="card mt-4 border-warning">
            <div class="card-header bg-warning text-dark">
                <h5 class="card-title mb-0">
                    <i class="bi bi-exclamation-triangle"></i> Batalkan Transaksi
                </h5>
            </div>
            <div class="card-body">
                <a href="history.php?void=<?= $id_penjualan ?>" 
                   class="btn btn-danger"
                   onclick="return confirm('Batalkan transaksi <?= Functions::escape($transaction['no_faktur']) ?>? Semua stok akan dikembalikan.')">
                    <i class="bi bi-x-circle"></i> Batalkan Transaksi
                </a>
            </div>
        </div>
        <?php endif; ?>
    </div>

    <!-- SIMPLE JAVASCRIPT -->
    <script>
    function confirmUpdate(form) {
        const newQty = parseInt(form.new_qty.value);
        const oldQty = <?= $item['qty'] ?? 0 ?>;
        const itemName = '<?= addslashes($item['nama_barang'] ?? '') ?>';
        
        if (newQty === oldQty) {
            alert('Quantity tidak berubah!');
            return false;
        }
        
        return confirm(`Update ${itemName} dari ${oldQty} menjadi ${newQty}?`);
    }
    </script>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>