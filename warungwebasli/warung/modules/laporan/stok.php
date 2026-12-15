<?php
// file: modules/laporan/stok.php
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

// Only admin and gudang can access stock report
if (!in_array($_SESSION['level'], ['admin', 'gudang'])) {
    Functions::redirect('../../index.php', 'Akses ditolak!', 'error');
}

$db = (new Database())->getConnection();

// Get parameters for filtering
$kategori = $_GET['kategori'] ?? ''; // titipan, non_titipan, all
$status_stok = $_GET['status_stok'] ?? ''; // low, out, available, all
$sort_by = $_GET['sort_by'] ?? 'stok_asc'; // stok_asc, stok_desc, nama_asc, nama_desc

try {
    // Build WHERE conditions
    $whereConditions = ["1=1"];
    $params = [];
    
    if ($kategori === 'titipan') {
        $whereConditions[] = "b.is_titipan = 1";
    } elseif ($kategori === 'non_titipan') {
        $whereConditions[] = "b.is_titipan = 0";
    }
    
    if ($status_stok === 'low') {
        $whereConditions[] = "b.stok <= 5 AND b.stok > 0";
    } elseif ($status_stok === 'out') {
        $whereConditions[] = "b.stok = 0";
    } elseif ($status_stok === 'available') {
        $whereConditions[] = "b.stok > 5";
    }
    
    $whereClause = implode(" AND ", $whereConditions);
    
    // Build ORDER BY
    $orderBy = "b.nama_barang ASC";
    switch($sort_by) {
        case 'stok_asc':
            $orderBy = "b.stok ASC, b.nama_barang ASC";
            break;
        case 'stok_desc':
            $orderBy = "b.stok DESC, b.nama_barang ASC";
            break;
        case 'nama_asc':
            $orderBy = "b.nama_barang ASC";
            break;
        case 'nama_desc':
            $orderBy = "b.nama_barang DESC";
            break;
    }
    
    // Get stock summary
    $summaryStmt = $db->prepare("
        SELECT 
            COUNT(*) as total_barang,
            COALESCE(SUM(b.stok), 0) as total_stok,
            COALESCE(SUM(b.stok * b.harga_pokok), 0) as total_nilai_pokok,
            COALESCE(SUM(b.stok * b.harga_jual), 0) as total_nilai_jual,
            COALESCE(SUM(CASE WHEN b.stok = 0 THEN 1 ELSE 0 END), 0) as barang_habis,
            COALESCE(SUM(CASE WHEN b.stok <= 5 AND b.stok > 0 THEN 1 ELSE 0 END), 0) as barang_menipis,
            COALESCE(SUM(CASE WHEN b.stok > 5 THEN 1 ELSE 0 END), 0) as barang_tersedia
        FROM barang b
        WHERE $whereClause
    ");
    $summaryStmt->execute($params);
    $summary = $summaryStmt->fetch(PDO::FETCH_ASSOC);
    
    // Get stock data with details
    $stockStmt = $db->prepare("
        SELECT 
            b.*,
            p.nama_pemilik,
            p.no_telp as telp_pemilik,
            (b.harga_jual - b.harga_pokok) as keuntungan_per_item,
            (b.stok * (b.harga_jual - b.harga_pokok)) as potensi_keuntungan,
            (b.stok * b.harga_pokok) as nilai_investasi
        FROM barang b
        LEFT JOIN pemilik_barang_titipan p ON b.id_pemilik = p.id_pemilik
        WHERE $whereClause
        ORDER BY $orderBy
    ");
    $stockStmt->execute($params);
    $stock_data = $stockStmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Get stock movement (last 30 days)
    $movementStmt = $db->prepare("
        SELECT 
            b.id_barang,
            b.kode_barang,
            b.nama_barang,
            COALESCE(SUM(CASE WHEN ls.jenis = 'penjualan' THEN ls.selisih ELSE 0 END), 0) as terjual,
            COALESCE(SUM(CASE WHEN ls.jenis = 'restock' THEN ls.selisih ELSE 0 END), 0) as restock,
            COALESCE(SUM(CASE WHEN ls.jenis IN ('adjustment', 'koreksi') THEN ls.selisih ELSE 0 END), 0) as adjustment
        FROM barang b
        LEFT JOIN log_stok ls ON b.id_barang = ls.id_barang 
            AND ls.created_at >= DATE_SUB(NOW(), INTERVAL 30 DAY)
        WHERE $whereClause
        GROUP BY b.id_barang, b.kode_barang, b.nama_barang
        HAVING terjual != 0 OR restock != 0 OR adjustment != 0
        ORDER BY terjual DESC
        LIMIT 10
    ");
    $movementStmt->execute($params);
    $stock_movement = $movementStmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Get stock by category
    $categoryStmt = $db->prepare("
        SELECT 
            CASE 
                WHEN b.is_titipan = 1 THEN 'Barang Titipan'
                ELSE 'Barang Milik Sendiri'
            END as kategori,
            COUNT(*) as jumlah_barang,
            COALESCE(SUM(b.stok), 0) as total_stok,
            COALESCE(SUM(b.stok * b.harga_pokok), 0) as total_nilai_pokok
        FROM barang b
        WHERE $whereClause
        GROUP BY b.is_titipan
    ");
    $categoryStmt->execute($params);
    $stock_by_category = $categoryStmt->fetchAll(PDO::FETCH_ASSOC);
    
} catch(PDOException $e) {
    $error = "Error mengambil data stok: " . $e->getMessage();
    $summary = [
        'total_barang' => 0, 
        'total_stok' => 0, 
        'total_nilai_pokok' => 0,
        'total_nilai_jual' => 0,
        'barang_habis' => 0,
        'barang_menipis' => 0,
        'barang_tersedia' => 0
    ];
    $stock_data = $stock_movement = $stock_by_category = [];
}

$page_title = 'Laporan Stok - ' . SITE_NAME;
require_once __DIR__ . '/../../templates/header.php';
?>

<div class="container-fluid py-3">
    <div class="row">
        <div class="col-12">
            <div class="card">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <h5 class="card-title mb-0">
                        <i class="bi bi-archive"></i> Laporan Stok & Inventory
                    </h5>
                    <div>
                        <button type="button" class="btn btn-outline-primary btn-sm" data-bs-toggle="modal" data-bs-target="#filterModal">
                            <i class="bi bi-funnel"></i> Filter
                        </button>
                        <a href="?export=excel" class="btn btn-success btn-sm">
                            <i class="bi bi-file-earmark-excel"></i> Export
                        </a>
                    </div>
                </div>
                <div class="card-body">
                    <!-- Filter Summary -->
                    <div class="row mb-4">
                        <div class="col-md-12">
                            <div class="alert alert-info py-2">
                                <small>
                                    <i class="bi bi-info-circle"></i> 
                                    <?php if ($kategori && $kategori != 'all'): ?>
                                        | Kategori: <strong><?= $kategori == 'titipan' ? 'Barang Titipan' : 'Barang Milik Sendiri' ?></strong>
                                    <?php endif; ?>
                                    <?php if ($status_stok && $status_stok != 'all'): ?>
                                        | Status: <strong>
                                        <?= $status_stok == 'low' ? 'Stok Menipis' : 
                                              ($status_stok == 'out' ? 'Stok Habis' : 'Stok Tersedia') ?>
                                        </strong>
                                    <?php endif; ?>
                                    | Total: <strong><?= number_format($summary['total_barang']) ?></strong> barang
                                </small>
                            </div>
                        </div>
                    </div>

                    <?php if (isset($error)): ?>
                    <div class="alert alert-danger">
                        <?= $error ?>
                    </div>
                    <?php endif; ?>

                    <!-- Summary Cards -->
                    <div class="row mb-4">
                        <div class="col-md-2">
                            <div class="card bg-primary text-white">
                                <div class="card-body text-center p-3">
                                    <h6 class="card-title mb-1">Total Barang</h6>
                                    <h4><?= number_format($summary['total_barang']) ?></h4>
                                    <small>Jenis barang</small>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-2">
                            <div class="card bg-info text-white">
                                <div class="card-body text-center p-3">
                                    <h6 class="card-title mb-1">Total Stok</h6>
                                    <h4><?= number_format($summary['total_stok']) ?></h4>
                                    <small>Unit tersedia</small>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-2">
                            <div class="card bg-warning text-white">
                                <div class="card-body text-center p-3">
                                    <h6 class="card-title mb-1">Nilai Investasi</h6>
                                    <h6>Rp <?= number_format($summary['total_nilai_pokok'], 0, ',', '.') ?></h6>
                                    <small>Harga pokok</small>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-2">
                            <div class="card bg-success text-white">
                                <div class="card-body text-center p-3">
                                    <h6 class="card-title mb-1">Potensi Penjualan</h6>
                                    <h6>Rp <?= number_format($summary['total_nilai_jual'], 0, ',', '.') ?></h6>
                                    <small>Jika terjual semua</small>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-2">
                            <div class="card bg-danger text-white">
                                <div class="card-body text-center p-3">
                                    <h6 class="card-title mb-1">Stok Habis</h6>
                                    <h4><?= number_format($summary['barang_habis']) ?></h4>
                                    <small>Perlu restock</small>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-2">
                            <div class="card bg-secondary text-white">
                                <div class="card-body text-center p-3">
                                    <h6 class="card-title mb-1">Stok Menipis</h6>
                                    <h4><?= number_format($summary['barang_menipis']) ?></h4>
                                    <small>≤ 5 unit</small>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Stock Status Overview -->
                    <div class="row mb-4">
                        <div class="col-md-8">
                            <div class="card">
                                <div class="card-header bg-light d-flex justify-content-between align-items-center">
                                    <h6 class="card-title mb-0">
                                        <i class="bi bi-pie-chart"></i> Status Stok
                                    </h6>
                                </div>
                                <div class="card-body">
                                    <canvas id="stockStatusChart" height="250"></canvas>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="card">
                                <div class="card-header bg-light">
                                    <h6 class="card-title mb-0">
                                        <i class="bi bi-tags"></i> Stok by Kategori
                                    </h6>
                                </div>
                                <div class="card-body">
                                    <canvas id="stockCategoryChart" height="250"></canvas>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Stock Movement -->
                    <div class="row mb-4">
                        <div class="col-md-12">
                            <div class="card">
                                <div class="card-header bg-light">
                                    <h6 class="card-title mb-0">
                                        <i class="bi bi-arrow-left-right"></i> Pergerakan Stok (30 Hari Terakhir)
                                    </h6>
                                </div>
                                <div class="card-body">
                                    <div class="table-responsive">
                                        <table class="table table-sm table-hover">
                                            <thead class="table-light">
                                                <tr>
                                                    <th>#</th>
                                                    <th>Barang</th>
                                                    <th class="text-end">Terjual</th>
                                                    <th class="text-end">Restock</th>
                                                    <th class="text-end">Adjustment</th>
                                                    <th class="text-end">Net Change</th>
                                                    <th>Trend</th>
                                                </tr>
                                            </thead>
                                            <tbody>
                                                <?php if (empty($stock_movement)): ?>
                                                <tr>
                                                    <td colspan="7" class="text-center text-muted py-3">
                                                        Tidak ada pergerakan stok dalam 30 hari terakhir
                                                    </td>
                                                </tr>
                                                <?php else: ?>
                                                <?php foreach ($stock_movement as $index => $movement): 
                                                    $net_change = $movement['restock'] + $movement['adjustment'] + $movement['terjual'];
                                                    $trend_icon = $net_change > 0 ? 'bi-arrow-up-circle text-success' : 
                                                                 ($net_change < 0 ? 'bi-arrow-down-circle text-danger' : 'bi-dash-circle text-secondary');
                                                ?>
                                                <tr>
                                                    <td><?= $index + 1 ?></td>
                                                    <td>
                                                        <div>
                                                            <strong><?= htmlspecialchars($movement['kode_barang']) ?></strong><br>
                                                            <small class="text-muted"><?= htmlspecialchars($movement['nama_barang']) ?></small>
                                                        </div>
                                                    </td>
                                                    <td class="text-end text-danger">
                                                        <strong><?= number_format(abs($movement['terjual'])) ?></strong>
                                                    </td>
                                                    <td class="text-end text-success">
                                                        <strong>+<?= number_format($movement['restock']) ?></strong>
                                                    </td>
                                                    <td class="text-end text-warning">
                                                        <strong><?= $movement['adjustment'] >= 0 ? '+' : '' ?><?= number_format($movement['adjustment']) ?></strong>
                                                    </td>
                                                    <td class="text-end">
                                                        <strong class="<?= $net_change > 0 ? 'text-success' : ($net_change < 0 ? 'text-danger' : 'text-secondary') ?>">
                                                            <?= $net_change > 0 ? '+' : '' ?><?= number_format($net_change) ?>
                                                        </strong>
                                                    </td>
                                                    <td class="text-center">
                                                        <i class="bi <?= $trend_icon ?>"></i>
                                                    </td>
                                                </tr>
                                                <?php endforeach; ?>
                                                <?php endif; ?>
                                            </tbody>
                                        </table>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Detailed Stock Table -->
                    <div class="row">
                        <div class="col-md-12">
                            <div class="card">
                                <div class="card-header bg-light d-flex justify-content-between align-items-center">
                                    <h6 class="card-title mb-0">
                                        <i class="bi bi-list-ul"></i> Detail Stok Barang
                                    </h6>
                                    <div class="btn-group btn-group-sm">
                                        <a href="?<?= http_build_query(array_merge($_GET, ['sort_by' => 'stok_asc'])) ?>" 
                                           class="btn btn-<?= $sort_by == 'stok_asc' ? 'primary' : 'outline-primary' ?>">Stok ↑</a>
                                        <a href="?<?= http_build_query(array_merge($_GET, ['sort_by' => 'stok_desc'])) ?>" 
                                           class="btn btn-<?= $sort_by == 'stok_desc' ? 'primary' : 'outline-primary' ?>">Stok ↓</a>
                                        <a href="?<?= http_build_query(array_merge($_GET, ['sort_by' => 'nama_asc'])) ?>" 
                                           class="btn btn-<?= $sort_by == 'nama_asc' ? 'primary' : 'outline-primary' ?>">Nama A-Z</a>
                                        <a href="?<?= http_build_query(array_merge($_GET, ['sort_by' => 'nama_desc'])) ?>" 
                                           class="btn btn-<?= $sort_by == 'nama_desc' ? 'primary' : 'outline-primary' ?>">Nama Z-A</a>
                                    </div>
                                </div>
                                <div class="card-body">
                                    <div class="table-responsive">
                                        <table class="table table-striped table-hover">
                                            <thead class="table-dark">
                                                <tr>
                                                    <th width="50">#</th>
                                                    <th>Barang</th>
                                                    <th width="120">Pemilik</th>
                                                    <th width="100" class="text-center">Stok</th>
                                                    <th width="120" class="text-end">Harga Pokok</th>
                                                    <th width="120" class="text-end">Harga Jual</th>
                                                    <th width="120" class="text-end">Keuntungan/Item</th>
                                                    <th width="140" class="text-end">Nilai Investasi</th>
                                                    <th width="140" class="text-end">Potensi Keuntungan</th>
                                                    <th width="100" class="text-center">Status</th>
                                                </tr>
                                            </thead>
                                            <tbody>
                                                <?php if (empty($stock_data)): ?>
                                                <tr>
                                                    <td colspan="10" class="text-center text-muted py-4">
                                                        <i class="bi bi-inbox display-4 d-block mb-2"></i>
                                                        Tidak ada data stok
                                                    </td>
                                                </tr>
                                                <?php else: ?>
                                                <?php foreach ($stock_data as $index => $row): 
                                                    $stok_badge = '';
                                                    $status_text = '';
                                                    if ($row['stok'] == 0) {
                                                        $stok_badge = 'bg-danger';
                                                        $status_text = 'Habis';
                                                    } elseif ($row['stok'] <= 5) {
                                                        $stok_badge = 'bg-warning';
                                                        $status_text = 'Menipis';
                                                    } else {
                                                        $stok_badge = 'bg-success';
                                                        $status_text = 'Tersedia';
                                                    }
                                                ?>
                                                <tr>
                                                    <td><?= $index + 1 ?></td>
                                                    <td>
                                                        <div>
                                                            <strong><?= htmlspecialchars($row['kode_barang']) ?></strong><br>
                                                            <span class="text-muted"><?= htmlspecialchars($row['nama_barang']) ?></span>
                                                            <br>
                                                            <small class="text-muted">
                                                                Update: <?= date('d/m/Y H:i', strtotime($row['updated_at'])) ?>
                                                            </small>
                                                        </div>
                                                    </td>
                                                    <td>
                                                        <?php if ($row['is_titipan'] && $row['nama_pemilik']): ?>
                                                            <div>
                                                                <strong><?= htmlspecialchars($row['nama_pemilik']) ?></strong>
                                                                <?php if ($row['telp_pemilik']): ?>
                                                                    <br>
                                                                    <small class="text-muted"><?= htmlspecialchars($row['telp_pemilik']) ?></small>
                                                                <?php endif; ?>
                                                            </div>
                                                        <?php else: ?>
                                                            <span class="badge bg-secondary">Milik Sendiri</span>
                                                        <?php endif; ?>
                                                    </td>
                                                    <td class="text-center">
                                                        <span class="badge <?= $stok_badge ?>">
                                                            <?= number_format($row['stok']) ?> pcs
                                                        </span>
                                                    </td>
                                                    <td class="text-end">
                                                        <span class="text-muted">Rp <?= number_format($row['harga_pokok'], 0, ',', '.') ?></span>
                                                    </td>
                                                    <td class="text-end">
                                                        <strong class="text-primary">Rp <?= number_format($row['harga_jual'], 0, ',', '.') ?></strong>
                                                    </td>
                                                    <td class="text-end">
                                                        <?php 
                                                        $keuntungan = $row['keuntungan_per_item'];
                                                        $keuntungan_class = $keuntungan > 0 ? 'text-success' : 'text-danger';
                                                        ?>
                                                        <span class="<?= $keuntungan_class ?>">
                                                            <strong>Rp <?= number_format($keuntungan, 0, ',', '.') ?></strong>
                                                        </span>
                                                    </td>
                                                    <td class="text-end">
                                                        <span class="text-warning">
                                                            <strong>Rp <?= number_format($row['nilai_investasi'], 0, ',', '.') ?></strong>
                                                        </span>
                                                    </td>
                                                    <td class="text-end">
                                                        <span class="text-success">
                                                            <strong>Rp <?= number_format($row['potensi_keuntungan'], 0, ',', '.') ?></strong>
                                                        </span>
                                                    </td>
                                                    <td class="text-center">
                                                        <span class="badge <?= $stok_badge ?>">
                                                            <?= $status_text ?>
                                                        </span>
                                                    </td>
                                                </tr>
                                                <?php endforeach; ?>
                                                <?php endif; ?>
                                            </tbody>
                                        </table>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Filter Modal -->
<div class="modal fade" id="filterModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title"><i class="bi bi-funnel"></i> Filter Laporan Stok</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form method="GET" action="">
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label">Kategori Barang</label>
                        <select class="form-select" name="kategori">
                            <option value="all">Semua Kategori</option>
                            <option value="titipan" <?= $kategori == 'titipan' ? 'selected' : '' ?>>Barang Titipan</option>
                            <option value="non_titipan" <?= $kategori == 'non_titipan' ? 'selected' : '' ?>>Barang Milik Sendiri</option>
                        </select>
                    </div>
                    
                    <div class="mb-3">
                        <label class="form-label">Status Stok</label>
                        <select class="form-select" name="status_stok">
                            <option value="all">Semua Status</option>
                            <option value="available" <?= $status_stok == 'available' ? 'selected' : '' ?>>Stok Tersedia (>5)</option>
                            <option value="low" <?= $status_stok == 'low' ? 'selected' : '' ?>>Stok Menipis (1-5)</option>
                            <option value="out" <?= $status_stok == 'out' ? 'selected' : '' ?>>Stok Habis (0)</option>
                        </select>
                    </div>
                </div>
                <div class="modal-footer">
                    <a href="stok.php" class="btn btn-secondary">Reset</a>
                    <button type="submit" class="btn btn-primary">Terapkan Filter</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    // Stock Status Chart
    const statusCtx = document.getElementById('stockStatusChart').getContext('2d');
    const stockStatusChart = new Chart(statusCtx, {
        type: 'doughnut',
        data: {
            labels: ['Stok Tersedia', 'Stok Menipis', 'Stok Habis'],
            datasets: [{
                data: [
                    <?= $summary['barang_tersedia'] ?>,
                    <?= $summary['barang_menipis'] ?>,
                    <?= $summary['barang_habis'] ?>
                ],
                backgroundColor: [
                    '#28a745',
                    '#ffc107', 
                    '#dc3545'
                ],
                borderWidth: 2,
                borderColor: '#fff'
            }]
        },
        options: {
            responsive: true,
            plugins: {
                legend: {
                    position: 'bottom',
                },
                tooltip: {
                    callbacks: {
                        label: function(context) {
                            let label = context.label || '';
                            let value = context.raw || 0;
                            let total = <?= $summary['total_barang'] ?>;
                            let percentage = total > 0 ? (value / total * 100).toFixed(1) : 0;
                            return `${label}: ${value} barang (${percentage}%)`;
                        }
                    }
                }
            }
        }
    });

    // Stock Category Chart
    const categoryCtx = document.getElementById('stockCategoryChart').getContext('2d');
    const stockCategoryChart = new Chart(categoryCtx, {
        type: 'pie',
        data: {
            labels: <?= json_encode(array_column($stock_by_category, 'kategori')) ?>,
            datasets: [{
                data: <?= json_encode(array_column($stock_by_category, 'total_stok')) ?>,
                backgroundColor: [
                    '#007bff',
                    '#6f42c1'
                ]
            }]
        },
        options: {
            responsive: true,
            plugins: {
                legend: {
                    position: 'bottom'
                },
                tooltip: {
                    callbacks: {
                        label: function(context) {
                            let label = context.label || '';
                            let value = context.raw || 0;
                            let total = <?= $summary['total_stok'] ?>;
                            let percentage = total > 0 ? (value / total * 100).toFixed(1) : 0;
                            return `${label}: ${value} unit (${percentage}%)`;
                        }
                    }
                }
            }
        }
    });
});
</script>

<?php
require_once __DIR__ . '/../../templates/footer.php';
?>