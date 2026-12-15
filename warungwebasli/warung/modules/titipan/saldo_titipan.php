<?php
// file: modules/titipan/saldo_titipan.php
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

// Only admin and gudang can access
if (!in_array($_SESSION['level'], ['admin', 'gudang'])) {
    Functions::redirect('../../index.php', 'Akses ditolak!', 'error');
}

$db = (new Database())->getConnection();

// Get saldo data for all pemilik
try {
    $stmt = $db->prepare("
        SELECT 
            p.*,
            COALESCE((
                SELECT SUM(b.harga_pokok * dp.qty) 
                FROM penjualan pj 
                JOIN detail_penjualan dp ON pj.id_penjualan = dp.id_penjualan 
                JOIN barang b ON dp.id_barang = b.id_barang 
                WHERE b.id_pemilik = p.id_pemilik 
                AND pj.status = 'selesai'
                AND pj.tanggal_penjualan BETWEEN ? AND ?
            ), 0) as total_penjualan_periode,
            COALESCE((
                SELECT SUM(b.harga_pokok * dp.qty) 
                FROM penjualan pj 
                JOIN detail_penjualan dp ON pj.id_penjualan = dp.id_penjualan 
                JOIN barang b ON dp.id_barang = b.id_barang 
                WHERE b.id_pemilik = p.id_pemilik 
                AND pj.status = 'selesai'
            ), 0) as total_penjualan_all,
            COALESCE((
                SELECT SUM(pt.total_dibayar) 
                FROM pembayaran_titipan pt 
                WHERE pt.id_pemilik = p.id_pemilik
                AND pt.tanggal_pembayaran BETWEEN ? AND ?
            ), 0) as total_dibayar_periode,
            COALESCE((
                SELECT SUM(pt.total_dibayar) 
                FROM pembayaran_titipan pt 
                WHERE pt.id_pemilik = p.id_pemilik
            ), 0) as total_dibayar_all
        FROM pemilik_barang_titipan p 
        WHERE p.is_aktif = 1
        ORDER BY (total_penjualan_all - total_dibayar_all) DESC, p.nama_pemilik
    ");
    
    // Default period: current month
    $start_date = date('Y-m-01');
    $end_date = date('Y-m-d');
    
    $stmt->execute([$start_date . ' 00:00:00', $end_date . ' 23:59:59', $start_date, $end_date]);
    $saldo_data = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch(PDOException $e) {
    $saldo_data = [];
    $error = "Error mengambil data saldo: " . $e->getMessage();
}

// Calculate totals
$total_penjualan_all = 0;
$total_dibayar_all = 0;
$total_hutang_all = 0;

foreach ($saldo_data as $row) {
    $total_penjualan_all += $row['total_penjualan_all'];
    $total_dibayar_all += $row['total_dibayar_all'];
    $total_hutang_all += ($row['total_penjualan_all'] - $row['total_dibayar_all']);
}

$page_title = 'Saldo Hutang Titipan - ' . SITE_NAME;
require_once __DIR__ . '/../../templates/header.php';
?>

<div class="container-fluid py-3">
    <div class="row">
        <div class="col-12">
            <div class="card">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <h5 class="card-title mb-0">
                        <i class="bi bi-calculator"></i> Saldo Hutang ke Pemilik
                    </h5>
                    <div>
                        <a href="bayar_titipan.php" class="btn btn-success btn-sm">
                            <i class="bi bi-cash-coin"></i> Bayar
                        </a>
                        <a href="?export=excel" class="btn btn-primary btn-sm">
                            <i class="bi bi-file-earmark-excel"></i> Excel
                        </a>
                    </div>
                </div>
                <div class="card-body">
                    <!-- Summary Cards -->
                    <div class="row mb-4">
                        <div class="col-md-4">
                            <div class="card bg-primary text-white">
                                <div class="card-body">
                                    <div class="d-flex justify-content-between">
                                        <div>
                                            <h6 class="card-title">Total Penjualan</h6>
                                            <h3>Rp <?= number_format($total_penjualan_all, 0, ',', '.') ?></h3>
                                        </div>
                                        <div class="align-self-center">
                                            <i class="bi bi-cart-check display-4 opacity-50"></i>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="card bg-success text-white">
                                <div class="card-body">
                                    <div class="d-flex justify-content-between">
                                        <div>
                                            <h6 class="card-title">Total Dibayar</h6>
                                            <h3>Rp <?= number_format($total_dibayar_all, 0, ',', '.') ?></h3>
                                        </div>
                                        <div class="align-self-center">
                                            <i class="bi bi-cash-coin display-4 opacity-50"></i>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="card bg-danger text-white">
                                <div class="card-body">
                                    <div class="d-flex justify-content-between">
                                        <div>
                                            <h6 class="card-title">Total Hutang</h6>
                                            <h3>Rp <?= number_format($total_hutang_all, 0, ',', '.') ?></h3>
                                        </div>
                                        <div class="align-self-center">
                                            <i class="bi bi-clock-history display-4 opacity-50"></i>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <?php if (isset($error)): ?>
                    <div class="alert alert-danger">
                        <?= $error ?>
                    </div>
                    <?php endif; ?>

                    <!-- Saldo Table -->
                    <div class="table-responsive">
                        <table class="table table-striped table-bordered table-hover">
                            <thead class="table-dark">
                                <tr>
                                    <th width="50">#</th>
                                    <th>Pemilik</th>
                                    <th width="150" class="text-end">Total Penjualan</th>
                                    <th width="150" class="text-end">Total Dibayar</th>
                                    <th width="150" class="text-end">Saldo Hutang</th>
                                    <th width="100" class="text-center">Status</th>
                                    <th width="120" class="text-center">Aksi</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (empty($saldo_data)): ?>
                                <tr>
                                    <td colspan="7" class="text-center text-muted py-4">
                                        <i class="bi bi-inbox display-4 d-block mb-2"></i>
                                        Tidak ada data saldo hutang
                                    </td>
                                </tr>
                                <?php else: ?>
                                <?php foreach ($saldo_data as $index => $row): ?>
                                <?php 
                                $saldo_hutang = $row['total_penjualan_all'] - $row['total_dibayar_all'];
                                $status_class = $saldo_hutang == 0 ? 'bg-success' : ($saldo_hutang > 0 ? 'bg-warning' : 'bg-danger');
                                $status_text = $saldo_hutang == 0 ? 'Lunas' : ($saldo_hutang > 0 ? 'Ada Hutang' : 'Kelebihan Bayar');
                                ?>
                                <tr>
                                    <td><?= $index + 1 ?></td>
                                    <td>
                                        <div>
                                            <strong><?= htmlspecialchars($row['nama_pemilik']) ?></strong>
                                            <?php if ($row['no_telp']): ?>
                                                <br>
                                                <small class="text-muted">
                                                    <i class="bi bi-telephone"></i> 
                                                    <?= htmlspecialchars($row['no_telp']) ?>
                                                </small>
                                            <?php endif; ?>
                                        </div>
                                    </td>
                                    <td class="text-end">
                                        <strong>Rp <?= number_format($row['total_penjualan_all'], 0, ',', '.') ?></strong>
                                    </td>
                                    <td class="text-end text-success">
                                        <strong>Rp <?= number_format($row['total_dibayar_all'], 0, ',', '.') ?></strong>
                                    </td>
                                    <td class="text-end">
                                        <?php 
                                        $saldo_class = $saldo_hutang == 0 ? 'text-success' : ($saldo_hutang > 0 ? 'text-danger' : 'text-warning');
                                        ?>
                                        <span class="<?= $saldo_class ?>">
                                            <strong>Rp <?= number_format($saldo_hutang, 0, ',', '.') ?></strong>
                                        </span>
                                    </td>
                                    <td class="text-center">
                                        <span class="badge <?= $status_class ?>">
                                            <?= $status_text ?>
                                        </span>
                                    </td>
                                    <td class="text-center">
                                        <div class="btn-group btn-group-sm">
                                            <a href="bayar_titipan.php?id_pemilik=<?= $row['id_pemilik'] ?>" class="btn btn-outline-primary" title="Bayar">
                                                <i class="bi bi-cash-coin"></i>
                                            </a>
                                            <a href="history_bayar_titipan.php?id_pemilik=<?= $row['id_pemilik'] ?>" class="btn btn-outline-info" title="History Bayar">
                                                <i class="bi bi-clock-history"></i>
                                            </a>
                                            <a href="barang.php?id_pemilik=<?= $row['id_pemilik'] ?>" class="btn btn-outline-secondary" title="Lihat Barang">
                                                <i class="bi bi-box"></i>
                                            </a>
                                        </div>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                                <?php endif; ?>
                            </tbody>
                            <?php if (!empty($saldo_data)): ?>
                            <tfoot class="table-secondary">
                                <tr>
                                    <th colspan="2">TOTAL</th>
                                    <th class="text-end">Rp <?= number_format($total_penjualan_all, 0, ',', '.') ?></th>
                                    <th class="text-end text-success">Rp <?= number_format($total_dibayar_all, 0, ',', '.') ?></th>
                                    <th class="text-end text-danger">Rp <?= number_format($total_hutang_all, 0, ',', '.') ?></th>
                                    <th class="text-center">-</th>
                                    <th class="text-center">-</th>
                                </tr>
                            </tfoot>
                            <?php endif; ?>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<?php
require_once __DIR__ . '/../../templates/footer.php';
?>