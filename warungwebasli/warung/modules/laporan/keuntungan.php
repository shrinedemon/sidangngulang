<?php
// file: modules/laporan/keuntungan.php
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

// Only admin can access laporan
if ($_SESSION['level'] !== 'admin') {
    Functions::redirect('../../index.php', 'Akses ditolak!', 'error');
}

$db = (new Database())->getConnection();

// Get parameters for filtering
$start_date = $_GET['start_date'] ?? date('Y-m-01');
$end_date = $_GET['end_date'] ?? date('Y-m-d');
$group_by = $_GET['group_by'] ?? 'day'; // day, week, month

// Validate dates
if (!strtotime($start_date)) $start_date = date('Y-m-01');
if (!strtotime($end_date)) $end_date = date('Y-m-d');

// Calculate date range for SQL - SEPARATE VARIABLES FOR EACH TABLE
// Untuk penjualan (kolom: tanggal_penjualan)
$date_format_penjualan = '';
$group_sql_penjualan = '';

// Untuk pengeluaran (kolom: tanggal)  
$date_format_pengeluaran = '';
$group_sql_pengeluaran = '';

switch ($group_by) {
    case 'week':
        $date_format_penjualan = "DATE_FORMAT(p.tanggal_penjualan, '%Y-%u')";
        $group_sql_penjualan = "YEARWEEK(p.tanggal_penjualan)";
        $date_format_pengeluaran = "DATE_FORMAT(tanggal, '%Y-%u')";
        $group_sql_pengeluaran = "YEARWEEK(tanggal)";
        break;
    case 'month':
        $date_format_penjualan = "DATE_FORMAT(p.tanggal_penjualan, '%Y-%m')";
        $group_sql_penjualan = "YEAR(p.tanggal_penjualan), MONTH(p.tanggal_penjualan)";
        $date_format_pengeluaran = "DATE_FORMAT(tanggal, '%Y-%m')";
        $group_sql_pengeluaran = "YEAR(tanggal), MONTH(tanggal)";
        break;
    default: // day
        $date_format_penjualan = "DATE(p.tanggal_penjualan)";
        $group_sql_penjualan = "DATE(p.tanggal_penjualan)";
        $date_format_pengeluaran = "DATE(tanggal)";
        $group_sql_pengeluaran = "DATE(tanggal)";
}

// Get Profit Data (Penjualan - Harga Pokok) - FIXED VERSION
try {
    $profit_stmt = $db->prepare("
        SELECT 
            {$date_format_penjualan} as period,
            DATE(p.tanggal_penjualan) as tanggal,
            SUM(dp.subtotal) as total_penjualan,                    -- UBAH: p.total_harga → dp.subtotal
            SUM(dp.harga_pokok * dp.qty) as total_harga_pokok,
            SUM(dp.subtotal - (dp.harga_pokok * dp.qty)) as total_keuntungan,  -- UBAH: p.total_harga → dp.subtotal
            COUNT(DISTINCT p.id_penjualan) as total_transaksi,
            SUM(dp.qty) as total_item_terjual,
            AVG(dp.subtotal - (dp.harga_pokok * dp.qty)) as avg_keuntungan_per_transaksi  -- UBAH: p.total_harga → dp.subtotal
        FROM penjualan p
        JOIN detail_penjualan dp ON p.id_penjualan = dp.id_penjualan
        WHERE p.tanggal_penjualan BETWEEN ? AND ? 
            AND p.status = 'selesai'
        GROUP BY {$group_sql_penjualan}
        ORDER BY p.tanggal_penjualan
    ");
    $profit_stmt->execute([$start_date . ' 00:00:00', $end_date . ' 23:59:59']);
    $profit_data = $profit_stmt->fetchAll(PDO::FETCH_ASSOC);
} catch(PDOException $e) {
    $profit_data = [];
    $error = "Error mengambil data keuntungan: " . $e->getMessage();
}

// Get Pengeluaran Data
try {
    $pengeluaran_stmt = $db->prepare("
        SELECT 
            {$date_format_pengeluaran} as period,
            tanggal as tanggal,
            SUM(jumlah) as total_pengeluaran
        FROM pengeluaran 
        WHERE tanggal BETWEEN ? AND ?
        GROUP BY {$group_sql_pengeluaran}
        ORDER BY tanggal
    ");
    $pengeluaran_stmt->execute([$start_date, $end_date]);
    $pengeluaran_data = $pengeluaran_stmt->fetchAll(PDO::FETCH_ASSOC);
} catch(PDOException $e) {
    $pengeluaran_data = [];
    $error = "Error mengambil data pengeluaran: " . $e->getMessage();
}

// Merge data and calculate totals
$keuntungan_data = [];
$total_penjualan = 0;
$total_harga_pokok = 0;
$total_keuntungan_kotor = 0;
$total_pengeluaran = 0;
$total_keuntungan_bersih = 0;
$total_transaksi = 0;
$total_item_terjual = 0;

// Process profit data
foreach ($profit_data as $row) {
    $period = $row['period'];
    if (!isset($keuntungan_data[$period])) {
        $keuntungan_data[$period] = [
            'period' => $period,
            'tanggal' => $row['tanggal'],
            'penjualan' => 0,
            'harga_pokok' => 0,
            'keuntungan_kotor' => 0,
            'pengeluaran' => 0,
            'keuntungan_bersih' => 0,
            'transaksi' => 0,
            'item_terjual' => 0,
            'margin' => 0
        ];
    }
    
    $keuntungan_data[$period]['penjualan'] += $row['total_penjualan'];
    $keuntungan_data[$period]['harga_pokok'] += $row['total_harga_pokok'];
    $keuntungan_data[$period]['keuntungan_kotor'] += $row['total_keuntungan'];
    $keuntungan_data[$period]['transaksi'] += $row['total_transaksi'];
    $keuntungan_data[$period]['item_terjual'] += $row['total_item_terjual'];
    
    // Calculate margin
    if ($row['total_penjualan'] > 0) {
        $keuntungan_data[$period]['margin'] = ($row['total_keuntungan'] / $row['total_penjualan']) * 100;
    }
    
    $total_penjualan += $row['total_penjualan'];
    $total_harga_pokok += $row['total_harga_pokok'];
    $total_keuntungan_kotor += $row['total_keuntungan'];
    $total_transaksi += $row['total_transaksi'];
    $total_item_terjual += $row['total_item_terjual'];
}

// Process pengeluaran data
foreach ($pengeluaran_data as $row) {
    $period = $row['period'];
    if (!isset($keuntungan_data[$period])) {
        $keuntungan_data[$period] = [
            'period' => $period,
            'tanggal' => $row['tanggal'],
            'penjualan' => 0,
            'harga_pokok' => 0,
            'keuntungan_kotor' => 0,
            'pengeluaran' => 0,
            'keuntungan_bersih' => 0,
            'transaksi' => 0,
            'item_terjual' => 0,
            'margin' => 0
        ];
    }
    
    $keuntungan_data[$period]['pengeluaran'] += $row['total_pengeluaran'];
    $total_pengeluaran += $row['total_pengeluaran'];
}

// Calculate net profit and format data
foreach ($keuntungan_data as &$row) {
    $row['keuntungan_bersih'] = $row['keuntungan_kotor'] - $row['pengeluaran'];
    
    // Format period for display
    switch ($group_by) {
        case 'week':
            $row['period_display'] = 'Minggu ' . date('W', strtotime($row['tanggal'])) . ' ' . date('Y', strtotime($row['tanggal']));
            break;
        case 'month':
            $row['period_display'] = date('F Y', strtotime($row['tanggal']));
            break;
        default:
            $row['period_display'] = date('d/m/Y', strtotime($row['tanggal']));
    }
}
unset($row);

// Calculate final totals
$total_keuntungan_bersih = $total_keuntungan_kotor - $total_pengeluaran;

// Calculate averages and percentages
$total_periods = max(1, count($keuntungan_data));
$avg_penjualan_per_period = $total_penjualan / $total_periods;
$avg_keuntungan_per_period = $total_keuntungan_bersih / $total_periods;
$avg_transaksi_per_period = $total_transaksi / $total_periods;

$margin_kotor = $total_penjualan > 0 ? ($total_keuntungan_kotor / $total_penjualan) * 100 : 0;
$margin_bersih = $total_penjualan > 0 ? ($total_keuntungan_bersih / $total_penjualan) * 100 : 0;

// Prepare data for charts
$chart_labels = [];
$chart_penjualan = [];
$chart_keuntungan_kotor = [];
$chart_keuntungan_bersih = [];
$chart_margin = [];

foreach ($keuntungan_data as $row) {
    $chart_labels[] = $row['period_display'];
    $chart_penjualan[] = $row['penjualan'];
    $chart_keuntungan_kotor[] = $row['keuntungan_kotor'];
    $chart_keuntungan_bersih[] = $row['keuntungan_bersih'];
    $chart_margin[] = $row['margin'];
}

$page_title = 'Laporan Keuntungan - ' . SITE_NAME;
require_once __DIR__ . '/../../templates/header.php';
?>

<div class="container-fluid py-3">
    <div class="row">
        <div class="col-12">
            <div class="card">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <h5 class="card-title mb-0">
                        <i class="bi bi-graph-up-arrow"></i> Laporan Keuntungan
                    </h5>
                    <div>
                        <button type="button" class="btn btn-outline-primary btn-sm" data-bs-toggle="modal" data-bs-target="#filterModal">
                            <i class="bi bi-funnel"></i> Filter
                        </button>
                        <a href="?export=excel&<?= http_build_query($_GET) ?>" class="btn btn-success btn-sm">
                            <i class="bi bi-file-earmark-excel"></i> Excel
                        </a>
                    </div>
                </div>
                <div class="card-body">
                    <!-- Summary Cards -->
                    <div class="row mb-4">
                        <div class="col-md-3">
                            <div class="card bg-primary text-white">
                                <div class="card-body">
                                    <div class="d-flex justify-content-between">
                                        <div>
                                            <h6 class="card-title">Total Penjualan</h6>
                                            <h4>Rp <?= number_format($total_penjualan, 0, ',', '.') ?></h4>
                                            <small>Rata²: Rp <?= number_format($avg_penjualan_per_period, 0, ',', '.') ?></small>
                                        </div>
                                        <div class="align-self-center">
                                            <i class="bi bi-cart-check display-6 opacity-50"></i>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-3">
                            <div class="card bg-success text-white">
                                <div class="card-body">
                                    <div class="d-flex justify-content-between">
                                        <div>
                                            <h6 class="card-title">Keuntungan Kotor</h6>
                                            <h4>Rp <?= number_format($total_keuntungan_kotor, 0, ',', '.') ?></h4>
                                            <small>Margin: <?= number_format($margin_kotor, 1) ?>%</small>
                                        </div>
                                        <div class="align-self-center">
                                            <i class="bi bi-currency-dollar display-6 opacity-50"></i>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-3">
                            <div class="card bg-info text-white">
                                <div class="card-body">
                                    <div class="d-flex justify-content-between">
                                        <div>
                                            <h6 class="card-title">Keuntungan Bersih</h6>
                                            <h4>Rp <?= number_format($total_keuntungan_bersih, 0, ',', '.') ?></h4>
                                            <small>Margin: <?= number_format($margin_bersih, 1) ?>%</small>
                                        </div>
                                        <div class="align-self-center">
                                            <i class="bi bi-piggy-bank display-6 opacity-50"></i>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-3">
                            <div class="card bg-warning text-white">
                                <div class="card-body">
                                    <div class="d-flex justify-content-between">
                                        <div>
                                            <h6 class="card-title">Performance</h6>
                                            <h4><?= number_format($total_transaksi) ?> Transaksi</h4>
                                            <small><?= number_format($total_item_terjual) ?> Item</small>
                                            <br>
                                            <small>Rp <?= number_format($avg_keuntungan_per_period, 0, ',', '.') ?>/periode</small>
                                        </div>
                                        <div class="align-self-center">
                                            <i class="bi bi-speedometer2 display-6 opacity-50"></i>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Breakdown Cards -->
                    <div class="row mb-4">
                        <div class="col-md-4">
                            <div class="card">
                                <div class="card-body">
                                    <h6 class="card-title">Harga Pokok Penjualan</h6>
                                    <h3 class="text-secondary">Rp <?= number_format($total_harga_pokok, 0, ',', '.') ?></h3>
                                    <small class="text-muted">Total biaya barang yang dijual</small>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="card">
                                <div class="card-body">
                                    <h6 class="card-title">Total Pengeluaran</h6>
                                    <h3 class="text-danger">Rp <?= number_format($total_pengeluaran, 0, ',', '.') ?></h3>
                                    <small class="text-muted">Biaya operasional toko</small>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="card">
                                <div class="card-body">
                                    <h6 class="card-title">Rata-rata/Transaksi</h6>
                                    <h3 class="text-primary">Rp <?= number_format($total_transaksi > 0 ? $total_keuntungan_bersih / $total_transaksi : 0, 0, ',', '.') ?></h3>
                                    <small class="text-muted">Keuntungan bersih per transaksi</small>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Filter Summary -->
                    <div class="row mb-3">
                        <div class="col-md-12">
                            <div class="alert alert-info py-2">
                                <small>
                                    <i class="bi bi-info-circle"></i> 
                                    Menampilkan laporan dari <strong><?= date('d/m/Y', strtotime($start_date)) ?></strong> 
                                    sampai <strong><?= date('d/m/Y', strtotime($end_date)) ?></strong>
                                    | Group by: <strong><?= $group_by == 'day' ? 'Harian' : ($group_by == 'week' ? 'Mingguan' : 'Bulanan') ?></strong>
                                    | Total periode: <strong><?= count($keuntungan_data) ?></strong>
                                </small>
                            </div>
                        </div>
                    </div>

                    <?php if (isset($error)): ?>
                    <div class="alert alert-danger">
                        <?= $error ?>
                    </div>
                    <?php endif; ?>

                    <!-- Charts -->
                    <div class="row mb-4">
                        <div class="col-md-8">
                            <div class="card">
                                <div class="card-header">
                                    <h6 class="card-title mb-0">
                                        <i class="bi bi-bar-chart"></i> Trend Keuntungan
                                    </h6>
                                </div>
                                <div class="card-body">
                                    <canvas id="profitChart" height="250"></canvas>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="card">
                                <div class="card-header">
                                    <h6 class="card-title mb-0">
                                        <i class="bi bi-pie-chart"></i> Komposisi Pendapatan
                                    </h6>
                                </div>
                                <div class="card-body">
                                    <canvas id="compositionChart" height="250"></canvas>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Profit Table -->
                    <div class="card">
                        <div class="card-header">
                            <h6 class="card-title mb-0">
                                <i class="bi bi-table"></i> Detail Keuntungan per Periode
                            </h6>
                        </div>
                        <div class="card-body">
                            <div class="table-responsive">
                                <table class="table table-striped table-bordered table-hover">
                                    <thead class="table-dark">
                                        <tr>
                                            <th width="150">Periode</th>
                                            <th width="120" class="text-end">Penjualan</th>
                                            <th width="120" class="text-end">Harga Pokok</th>
                                            <th width="120" class="text-end">Keuntungan Kotor</th>
                                            <th width="120" class="text-end">Pengeluaran</th>
                                            <th width="120" class="text-end">Keuntungan Bersih</th>
                                            <th width="80" class="text-center">Margin</th>
                                            <th width="80" class="text-center">Transaksi</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php if (empty($keuntungan_data)): ?>
                                        <tr>
                                            <td colspan="8" class="text-center text-muted py-4">
                                                <i class="bi bi-inbox display-4 d-block mb-2"></i>
                                                Tidak ada data keuntungan untuk periode yang dipilih
                                            </td>
                                        </tr>
                                        <?php else: ?>
                                        <?php foreach ($keuntungan_data as $row): ?>
                                        <tr>
                                            <td><?= $row['period_display'] ?></td>
                                            <td class="text-end">
                                                <strong>Rp <?= number_format($row['penjualan'], 0, ',', '.') ?></strong>
                                            </td>
                                            <td class="text-end text-secondary">
                                                Rp <?= number_format($row['harga_pokok'], 0, ',', '.') ?>
                                            </td>
                                            <td class="text-end text-success">
                                                <strong>Rp <?= number_format($row['keuntungan_kotor'], 0, ',', '.') ?></strong>
                                            </td>
                                            <td class="text-end text-danger">
                                                Rp <?= number_format($row['pengeluaran'], 0, ',', '.') ?>
                                            </td>
                                            <td class="text-end">
                                                <?php 
                                                $net_class = $row['keuntungan_bersih'] >= 0 ? 'text-success' : 'text-danger';
                                                $net_icon = $row['keuntungan_bersih'] >= 0 ? 'bi-arrow-up' : 'bi-arrow-down';
                                                ?>
                                                <span class="<?= $net_class ?>">
                                                    <i class="bi <?= $net_icon ?>"></i>
                                                    Rp <?= number_format($row['keuntungan_bersih'], 0, ',', '.') ?>
                                                </span>
                                            </td>
                                            <td class="text-center">
                                                <?php 
                                                $margin_class = $row['margin'] >= 20 ? 'bg-success' : ($row['margin'] >= 10 ? 'bg-warning' : 'bg-danger');
                                                ?>
                                                <span class="badge <?= $margin_class ?>">
                                                    <?= number_format($row['margin'], 1) ?>%
                                                </span>
                                            </td>
                                            <td class="text-center">
                                                <span class="badge bg-primary"><?= number_format($row['transaksi']) ?></span>
                                            </td>
                                        </tr>
                                        <?php endforeach; ?>
                                        <?php endif; ?>
                                    </tbody>
                                    <?php if (!empty($keuntungan_data)): ?>
                                    <tfoot class="table-secondary">
                                        <tr>
                                            <th>TOTAL</th>
                                            <th class="text-end">Rp <?= number_format($total_penjualan, 0, ',', '.') ?></th>
                                            <th class="text-end">Rp <?= number_format($total_harga_pokok, 0, ',', '.') ?></th>
                                            <th class="text-end text-success">Rp <?= number_format($total_keuntungan_kotor, 0, ',', '.') ?></th>
                                            <th class="text-end text-danger">Rp <?= number_format($total_pengeluaran, 0, ',', '.') ?></th>
                                            <th class="text-end">Rp <?= number_format($total_keuntungan_bersih, 0, ',', '.') ?></th>
                                            <th class="text-center"><?= number_format($margin_bersih, 1) ?>%</th>
                                            <th class="text-center"><?= number_format($total_transaksi) ?></th>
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
    </div>
</div>

<!-- Filter Modal -->
<div class="modal fade" id="filterModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title"><i class="bi bi-funnel"></i> Filter Laporan Keuntungan</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form method="GET" action="">
                <div class="modal-body">
                    <div class="row">
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label class="form-label">Tanggal Mulai</label>
                                <input type="date" class="form-control" name="start_date" 
                                       value="<?= htmlspecialchars($start_date) ?>">
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label class="form-label">Tanggal Akhir</label>
                                <input type="date" class="form-control" name="end_date" 
                                       value="<?= htmlspecialchars($end_date) ?>">
                            </div>
                        </div>
                    </div>
                    
                    <div class="mb-3">
                        <label class="form-label">Group By</label>
                        <select class="form-select" name="group_by">
                            <option value="day" <?= $group_by == 'day' ? 'selected' : '' ?>>Harian</option>
                            <option value="week" <?= $group_by == 'week' ? 'selected' : '' ?>>Mingguan</option>
                            <option value="month" <?= $group_by == 'month' ? 'selected' : '' ?>>Bulanan</option>
                        </select>
                    </div>
                </div>
                <div class="modal-footer">
                    <a href="keuntungan.php" class="btn btn-secondary">Reset</a>
                    <button type="submit" class="btn btn-primary">Terapkan Filter</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    // Profit Trend Chart
    const profitCtx = document.getElementById('profitChart').getContext('2d');
    const profitChart = new Chart(profitCtx, {
        type: 'bar',
        data: {
            labels: <?= json_encode($chart_labels) ?>,
            datasets: [
                {
                    label: 'Penjualan',
                    data: <?= json_encode($chart_penjualan) ?>,
                    backgroundColor: 'rgba(54, 162, 235, 0.6)',
                    borderColor: 'rgba(54, 162, 235, 1)',
                    borderWidth: 1,
                    yAxisID: 'y'
                },
                {
                    label: 'Keuntungan Kotor',
                    data: <?= json_encode($chart_keuntungan_kotor) ?>,
                    backgroundColor: 'rgba(40, 167, 69, 0.6)',
                    borderColor: 'rgba(40, 167, 69, 1)',
                    borderWidth: 1,
                    yAxisID: 'y'
                },
                {
                    label: 'Keuntungan Bersih',
                    data: <?= json_encode($chart_keuntungan_bersih) ?>,
                    backgroundColor: 'rgba(23, 162, 184, 0.6)',
                    borderColor: 'rgba(23, 162, 184, 1)',
                    borderWidth: 1,
                    yAxisID: 'y'
                },
                {
                    label: 'Margin %',
                    data: <?= json_encode($chart_margin) ?>,
                    type: 'line',
                    borderColor: 'rgba(255, 193, 7, 1)',
                    backgroundColor: 'rgba(255, 193, 7, 0.1)',
                    borderWidth: 2,
                    fill: true,
                    yAxisID: 'y1'
                }
            ]
        },
        options: {
            responsive: true,
            plugins: {
                title: {
                    display: true,
                    text: 'Trend Penjualan & Keuntungan'
                },
                tooltip: {
                    mode: 'index',
                    intersect: false,
                    callbacks: {
                        label: function(context) {
                            let label = context.dataset.label || '';
                            if (label.includes('Margin')) {
                                label += ': ' + context.parsed.y.toFixed(1) + '%';
                            } else {
                                label += ': Rp ' + context.parsed.y.toLocaleString('id-ID');
                            }
                            return label;
                        }
                    }
                }
            },
            scales: {
                y: {
                    type: 'linear',
                    display: true,
                    position: 'left',
                    ticks: {
                        callback: function(value) {
                            return 'Rp ' + value.toLocaleString('id-ID');
                        }
                    }
                },
                y1: {
                    type: 'linear',
                    display: true,
                    position: 'right',
                    ticks: {
                        callback: function(value) {
                            return value + '%';
                        }
                    },
                    grid: {
                        drawOnChartArea: false
                    }
                }
            }
        }
    });

    // Composition Chart
    const compositionCtx = document.getElementById('compositionChart').getContext('2d');
    const compositionChart = new Chart(compositionCtx, {
        type: 'doughnut',
        data: {
            labels: ['Keuntungan Bersih', 'Harga Pokok', 'Pengeluaran'],
            datasets: [{
                data: [
                    <?= $total_keuntungan_bersih ?>, 
                    <?= $total_harga_pokok ?>, 
                    <?= $total_pengeluaran ?>
                ],
                backgroundColor: ['#28a745', '#6c757d', '#dc3545'],
                borderWidth: 2,
                borderColor: '#fff'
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
                            const label = context.label || '';
                            const value = context.parsed;
                            const total = <?= $total_penjualan ?>;
                            const percentage = Math.round((value / total) * 100);
                            return `${label}: Rp ${value.toLocaleString('id-ID')} (${percentage}%)`;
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