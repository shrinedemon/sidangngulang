<?php
// file: modules/laporan/kas.php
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
        $date_format_penjualan = "DATE_FORMAT(tanggal_penjualan, '%Y-%u')";
        $group_sql_penjualan = "YEARWEEK(tanggal_penjualan)";
        $date_format_pengeluaran = "DATE_FORMAT(tanggal, '%Y-%u')";
        $group_sql_pengeluaran = "YEARWEEK(tanggal)";
        break;
    case 'month':
        $date_format_penjualan = "DATE_FORMAT(tanggal_penjualan, '%Y-%m')";
        $group_sql_penjualan = "YEAR(tanggal_penjualan), MONTH(tanggal_penjualan)";
        $date_format_pengeluaran = "DATE_FORMAT(tanggal, '%Y-%m')";
        $group_sql_pengeluaran = "YEAR(tanggal), MONTH(tanggal)";
        break;
    default: // day
        $date_format_penjualan = "DATE(tanggal_penjualan)";
        $group_sql_penjualan = "DATE(tanggal_penjualan)";
        $date_format_pengeluaran = "DATE(tanggal)";
        $group_sql_pengeluaran = "DATE(tanggal)";
}

// Get Penjualan Data (Pemasukan)
try {
    $penjualan_stmt = $db->prepare("
        SELECT 
            {$date_format_penjualan} as period,
            DATE(tanggal_penjualan) as tanggal,
            SUM(total_harga) as total_penjualan,
            SUM(total_harga) as tunai,
            0 as non_tunai,
            COUNT(*) as total_transaksi
        FROM penjualan 
        WHERE tanggal_penjualan BETWEEN ? AND ? 
            AND status = 'selesai'
        GROUP BY {$group_sql_penjualan}
        ORDER BY tanggal_penjualan
    ");
    $penjualan_stmt->execute([$start_date . ' 00:00:00', $end_date . ' 23:59:59']);
    $penjualan_data = $penjualan_stmt->fetchAll(PDO::FETCH_ASSOC);
} catch(PDOException $e) {
    $penjualan_data = [];
    $error = "Error mengambil data penjualan: " . $e->getMessage();
}

// Get Pengeluaran Data
try {
    $pengeluaran_stmt = $db->prepare("
        SELECT 
            {$date_format_pengeluaran} as period,
            tanggal as tanggal,
            SUM(jumlah) as total_pengeluaran,
            COUNT(*) as total_record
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
$kas_data = [];
$total_pemasukan = 0;
$total_pengeluaran = 0;
$total_tunai = 0;
$total_non_tunai = 0;
$total_transaksi = 0;

// Process penjualan data
foreach ($penjualan_data as $row) {
    $period = $row['period'];
    if (!isset($kas_data[$period])) {
        $kas_data[$period] = [
            'period' => $period,
            'tanggal' => $row['tanggal'],
            'pemasukan' => 0,
            'pengeluaran' => 0,
            'tunai' => 0,
            'non_tunai' => 0,
            'transaksi' => 0,
            'saldo' => 0
        ];
    }
    
    $kas_data[$period]['pemasukan'] += $row['total_penjualan'];
    $kas_data[$period]['tunai'] += $row['tunai'];
    $kas_data[$period]['non_tunai'] += $row['non_tunai'];
    $kas_data[$period]['transaksi'] += $row['total_transaksi'];
    
    $total_pemasukan += $row['total_penjualan'];
    $total_tunai += $row['tunai'];
    $total_non_tunai += $row['non_tunai'];
    $total_transaksi += $row['total_transaksi'];
}

// Process pengeluaran data
foreach ($pengeluaran_data as $row) {
    $period = $row['period'];
    if (!isset($kas_data[$period])) {
        $kas_data[$period] = [
            'period' => $period,
            'tanggal' => $row['tanggal'],
            'pemasukan' => 0,
            'pengeluaran' => 0,
            'tunai' => 0,
            'non_tunai' => 0,
            'transaksi' => 0,
            'saldo' => 0
        ];
    }
    
    $kas_data[$period]['pengeluaran'] += $row['total_pengeluaran'];
    $total_pengeluaran += $row['total_pengeluaran'];
}

// Calculate running balance and format dates
$running_balance = 0;
foreach ($kas_data as &$row) {
    $row['saldo'] = $row['pemasukan'] - $row['pengeluaran'];
    $running_balance += $row['saldo'];
    $row['running_balance'] = $running_balance;
    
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

// Calculate averages
$total_days = max(1, count($kas_data));
$avg_pemasukan = $total_pemasukan / $total_days;
$avg_pengeluaran = $total_pengeluaran / $total_days;
$avg_saldo = ($total_pemasukan - $total_pengeluaran) / $total_days;

// Prepare data for charts
$chart_labels = [];
$chart_pemasukan = [];
$chart_pengeluaran = [];
$chart_saldo = [];

foreach ($kas_data as $row) {
    $chart_labels[] = $row['period_display'];
    $chart_pemasukan[] = $row['pemasukan'];
    $chart_pengeluaran[] = $row['pengeluaran'];
    $chart_saldo[] = $row['running_balance'];
}

$page_title = 'Laporan Kas - ' . SITE_NAME;
require_once __DIR__ . '/../../templates/header.php';
?>

<div class="container-fluid py-3">
    <div class="row">
        <div class="col-12">
            <div class="card">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <h5 class="card-title mb-0">
                        <i class="bi bi-cash-coin"></i> Laporan Kas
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
                            <div class="card bg-success text-white">
                                <div class="card-body">
                                    <div class="d-flex justify-content-between">
                                        <div>
                                            <h6 class="card-title">Total Pemasukan</h6>
                                            <h4>Rp <?= number_format($total_pemasukan, 0, ',', '.') ?></h4>
                                            <small>Rata²: Rp <?= number_format($avg_pemasukan, 0, ',', '.') ?>/hari</small>
                                        </div>
                                        <div class="align-self-center">
                                            <i class="bi bi-arrow-down-circle display-6 opacity-50"></i>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-3">
                            <div class="card bg-danger text-white">
                                <div class="card-body">
                                    <div class="d-flex justify-content-between">
                                        <div>
                                            <h6 class="card-title">Total Pengeluaran</h6>
                                            <h4>Rp <?= number_format($total_pengeluaran, 0, ',', '.') ?></h4>
                                            <small>Rata²: Rp <?= number_format($avg_pengeluaran, 0, ',', '.') ?>/hari</small>
                                        </div>
                                        <div class="align-self-center">
                                            <i class="bi bi-arrow-up-circle display-6 opacity-50"></i>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-3">
                            <div class="card bg-primary text-white">
                                <div class="card-body">
                                    <div class="d-flex justify-content-between">
                                        <div>
                                            <h6 class="card-title">Saldo Bersih</h6>
                                            <h4>Rp <?= number_format($total_pemasukan - $total_pengeluaran, 0, ',', '.') ?></h4>
                                            <small>Rata²: Rp <?= number_format($avg_saldo, 0, ',', '.') ?>/hari</small>
                                        </div>
                                        <div class="align-self-center">
                                            <i class="bi bi-graph-up display-6 opacity-50"></i>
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
                                            <h6 class="card-title">Total Transaksi</h6>
                                            <h4><?= number_format($total_transaksi) ?></h4>
                                            <small>Tunai: Rp <?= number_format($total_tunai, 0, ',', '.') ?></small>
                                            <br>
                                            <small>Non-tunai: Rp <?= number_format($total_non_tunai, 0, ',', '.') ?></small>
                                        </div>
                                        <div class="align-self-center">
                                            <i class="bi bi-receipt display-6 opacity-50"></i>
                                        </div>
                                    </div>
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
                                    | Total periode: <strong><?= count($kas_data) ?></strong>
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
                                        <i class="bi bi-graph-up"></i> Grafik Arus Kas
                                    </h6>
                                </div>
                                <div class="card-body">
                                    <canvas id="kasChart" height="250"></canvas>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="card">
                                <div class="card-header">
                                    <h6 class="card-title mb-0">
                                        <i class="bi bi-pie-chart"></i> Komposisi Pembayaran
                                    </h6>
                                </div>
                                <div class="card-body">
                                    <canvas id="paymentChart" height="250"></canvas>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Kas Table -->
                    <div class="card">
                        <div class="card-header">
                            <h6 class="card-title mb-0">
                                <i class="bi bi-table"></i> Detail Arus Kas
                            </h6>
                        </div>
                        <div class="card-body">
                            <div class="table-responsive">
                                <table class="table table-striped table-bordered table-hover">
                                    <thead class="table-dark">
                                        <tr>
                                            <th width="150">Periode</th>
                                            <th width="150" class="text-end">Pemasukan</th>
                                            <th width="150" class="text-end">Pengeluaran</th>
                                            <th width="150" class="text-end">Saldo Harian</th>
                                            <th width="150" class="text-end">Saldo Akumulasi</th>
                                            <th width="100" class="text-center">Transaksi</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php if (empty($kas_data)): ?>
                                        <tr>
                                            <td colspan="6" class="text-center text-muted py-4">
                                                <i class="bi bi-inbox display-4 d-block mb-2"></i>
                                                Tidak ada data kas untuk periode yang dipilih
                                            </td>
                                        </tr>
                                        <?php else: ?>
                                        <?php foreach ($kas_data as $row): ?>
                                        <tr>
                                            <td><?= $row['period_display'] ?></td>
                                            <td class="text-end text-success">
                                                <strong>Rp <?= number_format($row['pemasukan'], 0, ',', '.') ?></strong>
                                                <?php if ($row['tunai'] > 0 || $row['non_tunai'] > 0): ?>
                                                <br>
                                                <small class="text-muted">
                                                    Tunai: Rp <?= number_format($row['tunai'], 0, ',', '.') ?>
                                                    | Non-tunai: Rp <?= number_format($row['non_tunai'], 0, ',', '.') ?>
                                                </small>
                                                <?php endif; ?>
                                            </td>
                                            <td class="text-end text-danger">
                                                <strong>Rp <?= number_format($row['pengeluaran'], 0, ',', '.') ?></strong>
                                            </td>
                                            <td class="text-end">
                                                <?php 
                                                $saldo_class = $row['saldo'] >= 0 ? 'text-success' : 'text-danger';
                                                $saldo_icon = $row['saldo'] >= 0 ? 'bi-arrow-up' : 'bi-arrow-down';
                                                ?>
                                                <span class="<?= $saldo_class ?>">
                                                    <i class="bi <?= $saldo_icon ?>"></i>
                                                    Rp <?= number_format($row['saldo'], 0, ',', '.') ?>
                                                </span>
                                            </td>
                                            <td class="text-end">
                                                <strong>Rp <?= number_format($row['running_balance'], 0, ',', '.') ?></strong>
                                            </td>
                                            <td class="text-center">
                                                <span class="badge bg-primary"><?= number_format($row['transaksi']) ?></span>
                                            </td>
                                        </tr>
                                        <?php endforeach; ?>
                                        <?php endif; ?>
                                    </tbody>
                                    <?php if (!empty($kas_data)): ?>
                                    <tfoot class="table-secondary">
                                        <tr>
                                            <th>TOTAL</th>
                                            <th class="text-end text-success">Rp <?= number_format($total_pemasukan, 0, ',', '.') ?></th>
                                            <th class="text-end text-danger">Rp <?= number_format($total_pengeluaran, 0, ',', '.') ?></th>
                                            <th class="text-end">Rp <?= number_format($total_pemasukan - $total_pengeluaran, 0, ',', '.') ?></th>
                                            <th class="text-end">Rp <?= number_format($running_balance, 0, ',', '.') ?></th>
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
                <h5 class="modal-title"><i class="bi bi-funnel"></i> Filter Laporan Kas</h5>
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
                    <a href="kas.php" class="btn btn-secondary">Reset</a>
                    <button type="submit" class="btn btn-primary">Terapkan Filter</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    // Kas Chart
    const kasCtx = document.getElementById('kasChart').getContext('2d');
    const kasChart = new Chart(kasCtx, {
        type: 'line',
        data: {
            labels: <?= json_encode($chart_labels) ?>,
            datasets: [
                {
                    label: 'Pemasukan',
                    data: <?= json_encode($chart_pemasukan) ?>,
                    borderColor: '#28a745',
                    backgroundColor: 'rgba(40, 167, 69, 0.1)',
                    fill: true,
                    tension: 0.4
                },
                {
                    label: 'Pengeluaran',
                    data: <?= json_encode($chart_pengeluaran) ?>,
                    borderColor: '#dc3545',
                    backgroundColor: 'rgba(220, 53, 69, 0.1)',
                    fill: true,
                    tension: 0.4
                },
                {
                    label: 'Saldo Akumulasi',
                    data: <?= json_encode($chart_saldo) ?>,
                    borderColor: '#007bff',
                    backgroundColor: 'rgba(0, 123, 255, 0.1)',
                    fill: true,
                    tension: 0.4,
                    borderDash: [5, 5]
                }
            ]
        },
        options: {
            responsive: true,
            plugins: {
                title: {
                    display: true,
                    text: 'Arus Kas Over Time'
                },
                tooltip: {
                    mode: 'index',
                    intersect: false,
                    callbacks: {
                        label: function(context) {
                            let label = context.dataset.label || '';
                            if (label) {
                                label += ': ';
                            }
                            label += 'Rp ' + context.parsed.y.toLocaleString('id-ID');
                            return label;
                        }
                    }
                }
            },
            scales: {
                y: {
                    beginAtZero: true,
                    ticks: {
                        callback: function(value) {
                            return 'Rp ' + value.toLocaleString('id-ID');
                        }
                    }
                }
            }
        }
    });

    // Payment Composition Chart
    const paymentCtx = document.getElementById('paymentChart').getContext('2d');
    const paymentChart = new Chart(paymentCtx, {
        type: 'doughnut',
        data: {
            labels: ['Tunai', 'Non-Tunai'],
            datasets: [{
                data: [<?= $total_tunai ?>, <?= $total_non_tunai ?>],
                backgroundColor: ['#28a745', '#17a2b8'],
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
                            const total = context.dataset.data.reduce((a, b) => a + b, 0);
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