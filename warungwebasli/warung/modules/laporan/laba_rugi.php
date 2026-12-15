<?php
// file: modules/laporan/laba_rugi.php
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

// Only admin can access laba rugi report
if ($_SESSION['level'] != 'admin') {
    Functions::redirect('../../index.php', 'Akses ditolak! Hanya admin yang bisa melihat laporan laba rugi.', 'error');
}

$db = (new Database())->getConnection();

// Get parameters for filtering
$bulan = $_GET['bulan'] ?? date('Y-m');
$start_date = $_GET['start_date'] ?? date('Y-m-01');
$end_date = $_GET['end_date'] ?? date('Y-m-t');

// If bulan is set, override dates
if (!empty($bulan) && $bulan != date('Y-m')) {
    $start_date = $bulan . '-01';
    $end_date = date('Y-m-t', strtotime($start_date));
}

// Validate dates
if (!strtotime($start_date)) $start_date = date('Y-m-01');
if (!strtotime($end_date)) $end_date = date('Y-m-d');

try {
    // Calculate revenue from sales - QUERY DIPISAH
    $revenueStmt = $db->prepare("
        SELECT COALESCE(SUM(total_harga), 0) as total_penjualan
        FROM penjualan 
        WHERE status = 'selesai' 
        AND DATE(tanggal_penjualan) BETWEEN ? AND ?
    ");
    $revenueStmt->execute([$start_date, $end_date]);
    $revenueData = $revenueStmt->fetch(PDO::FETCH_ASSOC);
    $total_penjualan = $revenueData['total_penjualan'] ?? 0;
    
    // Calculate HPP (Harga Pokok Penjualan) - QUERY TERPISAH
    $hppStmt = $db->prepare("
        SELECT COALESCE(SUM(dp.qty * b.harga_pokok), 0) as hpp
        FROM penjualan p
        JOIN detail_penjualan dp ON p.id_penjualan = dp.id_penjualan
        JOIN barang b ON dp.id_barang = b.id_barang
        WHERE p.status = 'selesai' 
        AND DATE(p.tanggal_penjualan) BETWEEN ? AND ?
    ");
    $hppStmt->execute([$start_date, $end_date]);
    $hppData = $hppStmt->fetch(PDO::FETCH_ASSOC);
    $hpp = $hppData['hpp'] ?? 0;
    
    // Calculate expenses
    $expenseStmt = $db->prepare("
        SELECT 
            jenis,
            COALESCE(SUM(jumlah), 0) as total
        FROM pengeluaran 
        WHERE tanggal BETWEEN ? AND ?
        GROUP BY jenis
    ");
    $expenseStmt->execute([$start_date, $end_date]);
    $expenses = $expenseStmt->fetchAll(PDO::FETCH_ASSOC);
    
    $total_pengeluaran = 0;
    $expense_by_type = [];
    
    foreach ($expenses as $expense) {
        $expense_by_type[$expense['jenis']] = $expense['total'];
        $total_pengeluaran += $expense['total'];
    }
    
    // Calculate laba kotor and laba bersih
    $laba_kotor = $total_penjualan - $hpp;
    $laba_bersih = $laba_kotor - $total_pengeluaran;
    
    // Get previous period for comparison
    $prev_start = date('Y-m-01', strtotime($start_date . ' -1 month'));
    $prev_end = date('Y-m-t', strtotime($prev_start));
    
    $prevRevenueStmt = $db->prepare("
        SELECT COALESCE(SUM(total_harga), 0) as total_penjualan
        FROM penjualan 
        WHERE status = 'selesai' 
        AND DATE(tanggal_penjualan) BETWEEN ? AND ?
    ");
    $prevRevenueStmt->execute([$prev_start, $prev_end]);
    $prev_revenue = $prevRevenueStmt->fetch(PDO::FETCH_ASSOC)['total_penjualan'];
    
    // Calculate growth
    $growth = 0;
    if ($prev_revenue > 0) {
        $growth = (($total_penjualan - $prev_revenue) / $prev_revenue) * 100;
    }
    
} catch(PDOException $e) {
    $error = "Error menghitung laba rugi: " . $e->getMessage();
    $total_penjualan = $hpp = $laba_kotor = $total_pengeluaran = $laba_bersih = 0;
    $expense_by_type = [];
    $growth = 0;
}

$page_title = 'Laporan Laba Rugi - ' . SITE_NAME;
require_once __DIR__ . '/../../templates/header.php';
?>

<div class="container-fluid py-3">
    <div class="row">
        <div class="col-12">
            <div class="card">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <h5 class="card-title mb-0">
                        <i class="bi bi-calculator"></i> Laporan Laba Rugi
                    </h5>
                    <div>
                        <button type="button" class="btn btn-outline-primary btn-sm" data-bs-toggle="modal" data-bs-target="#filterModal">
                            <i class="bi bi-funnel"></i> Filter Periode
                        </button>
                        <a href="?export=excel&start_date=<?= $start_date ?>&end_date=<?= $end_date ?>" class="btn btn-success btn-sm">
                            <i class="bi bi-file-earmark-excel"></i> Export Excel
                        </a>
                    </div>
                </div>
                <div class="card-body">
                    <!-- Period Info -->
                    <div class="row mb-4">
                        <div class="col-md-12">
                            <div class="alert alert-info">
                                <i class="bi bi-calendar me-2"></i>
                                Menampilkan laporan periode: 
                                <strong><?= date('d F Y', strtotime($start_date)) ?></strong> - 
                                <strong><?= date('d F Y', strtotime($end_date)) ?></strong>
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
                        <div class="col-md-3">
                            <div class="card bg-primary text-white">
                                <div class="card-body">
                                    <div class="d-flex justify-content-between">
                                        <div>
                                            <h6 class="card-title">Total Penjualan</h6>
                                            <h3>Rp <?= number_format($total_penjualan, 0, ',', '.') ?></h3>
                                            <?php if ($growth != 0): ?>
                                                <small>
                                                    <i class="bi bi-arrow-<?= $growth > 0 ? 'up' : 'down' ?>"></i>
                                                    <?= number_format(abs($growth), 1) ?>% dari bulan sebelumnya
                                                </small>
                                            <?php endif; ?>
                                        </div>
                                        <div class="align-self-center">
                                            <i class="bi bi-cart-check display-4 opacity-50"></i>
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
                                            <h6 class="card-title">Harga Pokok Penjualan</h6>
                                            <h3>Rp <?= number_format($hpp, 0, ',', '.') ?></h3>
                                        </div>
                                        <div class="align-self-center">
                                            <i class="bi bi-tags display-4 opacity-50"></i>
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
                                            <h6 class="card-title">Laba Kotor</h6>
                                            <h3>Rp <?= number_format($laba_kotor, 0, ',', '.') ?></h3>
                                        </div>
                                        <div class="align-self-center">
                                            <i class="bi bi-graph-up display-4 opacity-50"></i>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-3">
                            <div class="card bg-<?= $laba_bersih >= 0 ? 'success' : 'danger' ?> text-white">
                                <div class="card-body">
                                    <div class="d-flex justify-content-between">
                                        <div>
                                            <h6 class="card-title">Laba/Rugi Bersih</h6>
                                            <h3>Rp <?= number_format(abs($laba_bersih), 0, ',', '.') ?></h3>
                                            <small><?= $laba_bersih >= 0 ? '💪 LABA' : '😥 RUGI' ?></small>
                                        </div>
                                        <div class="align-self-center">
                                            <i class="bi bi-currency-exchange display-4 opacity-50"></i>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Laba Rugi Statement -->
                    <div class="row">
                        <div class="col-md-8">
                            <div class="card">
                                <div class="card-header bg-light">
                                    <h6 class="card-title mb-0">
                                        <i class="bi bi-receipt"></i> Statement Laba Rugi
                                    </h6>
                                </div>
                                <div class="card-body">
                                    <table class="table table-bordered">
                                        <thead class="table-light">
                                            <tr>
                                                <th width="70%">Keterangan</th>
                                                <th width="30%" class="text-end">Jumlah (Rp)</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <!-- PENDAPATAN -->
                                            <tr class="table-success">
                                                <td><strong>PENDAPATAN</strong></td>
                                                <td class="text-end"><strong>Rp <?= number_format($total_penjualan, 0, ',', '.') ?></strong></td>
                                            </tr>
                                            <tr>
                                                <td style="padding-left: 20px;">Penjualan Barang</td>
                                                <td class="text-end">Rp <?= number_format($total_penjualan, 0, ',', '.') ?></td>
                                            </tr>
                                            
                                            <!-- HPP -->
                                            <tr class="table-warning">
                                                <td><strong>HARGA POKOK PENJUALAN (HPP)</strong></td>
                                                <td class="text-end"><strong>Rp <?= number_format($hpp, 0, ',', '.') ?></strong></td>
                                            </tr>
                                            <tr>
                                                <td style="padding-left: 20px;">Harga Pokok Barang Terjual</td>
                                                <td class="text-end">Rp <?= number_format($hpp, 0, ',', '.') ?></td>
                                            </tr>
                                            
                                            <!-- LABA KOTOR -->
                                            <tr class="table-info">
                                                <td><strong>LABA KOTOR</strong></td>
                                                <td class="text-end"><strong>Rp <?= number_format($laba_kotor, 0, ',', '.') ?></strong></td>
                                            </tr>
                                            
                                            <!-- BIAYA OPERASIONAL -->
                                            <tr class="table-danger">
                                                <td><strong>BIAYA OPERASIONAL</strong></td>
                                                <td class="text-end"><strong>Rp <?= number_format($total_pengeluaran, 0, ',', '.') ?></strong></td>
                                            </tr>
                                            <?php foreach ($expense_by_type as $jenis => $jumlah): ?>
                                            <tr>
                                                <td style="padding-left: 20px;">
                                                    <?= ucfirst($jenis) ?>
                                                </td>
                                                <td class="text-end">Rp <?= number_format($jumlah, 0, ',', '.') ?></td>
                                            </tr>
                                            <?php endforeach; ?>
                                            <?php if (empty($expense_by_type)): ?>
                                            <tr>
                                                <td style="padding-left: 20px;" class="text-muted">Tidak ada pengeluaran</td>
                                                <td class="text-end text-muted">-</td>
                                            </tr>
                                            <?php endif; ?>
                                            
                                            <!-- LABA/RUGI BERSIH -->
                                            <tr class="table-<?= $laba_bersih >= 0 ? 'success' : 'danger' ?>">
                                                <td><strong>LABA/RUGI BERSIH</strong></td>
                                                <td class="text-end"><strong>Rp <?= number_format(abs($laba_bersih), 0, ',', '.') ?></strong></td>
                                            </tr>
                                        </tbody>
                                    </table>
                                    
                                    <!-- Summary Message -->
                                    <div class="alert alert-<?= $laba_bersih >= 0 ? 'success' : 'danger' ?> mt-3">
                                        <h6 class="alert-heading">
                                            <?php if ($laba_bersih > 0): ?>
                                                🎉 <strong>SELAMAT! TOKO ANDA UNTUNG!</strong>
                                            <?php elseif ($laba_bersih < 0): ?>
                                                ⚠️ <strong>PERHATIAN! TOKO ANDA RUGI!</strong>
                                            <?php else: ?>
                                                🔄 <strong>BREAK EVEN - TIDAK UNTUNG TIDAK RUGI</strong>
                                            <?php endif; ?>
                                        </h6>
                                        <p class="mb-0">
                                            <?php if ($laba_bersih > 0): ?>
                                                Toko menghasilkan laba bersih sebesar <strong>Rp <?= number_format($laba_bersih, 0, ',', '.') ?></strong> 
                                                pada periode ini. Pertahankan kinerja yang baik!
                                            <?php elseif ($laba_bersih < 0): ?>
                                                Toko mengalami kerugian sebesar <strong>Rp <?= number_format(abs($laba_bersih), 0, ',', '.') ?></strong>. 
                                                Perlu evaluasi strategi penjualan dan pengeluaran.
                                            <?php else: ?>
                                                Toko berada pada titik impas. Perlu upaya untuk meningkatkan penjualan atau mengurangi pengeluaran.
                                            <?php endif; ?>
                                        </p>
                                    </div>
                                </div>
                            </div>
                        </div>
                        
                        <!-- Chart Section -->
                        <div class="col-md-4">
                            <div class="card">
                                <div class="card-header bg-light">
                                    <h6 class="card-title mb-0">
                                        <i class="bi bi-pie-chart"></i> Komposisi Keuangan
                                    </h6>
                                </div>
                                <div class="card-body">
                                    <canvas id="labaRugiChart" width="400" height="400"></canvas>
                                </div>
                            </div>
                            
                            <!-- Quick Stats -->
                            <div class="card mt-3">
                                <div class="card-header bg-light">
                                    <h6 class="card-title mb-0">
                                        <i class="bi bi-speedometer2"></i> Statistik Cepat
                                    </h6>
                                </div>
                                <div class="card-body">
                                    <div class="mb-2">
                                        <small class="text-muted">Margin Laba Kotor</small><br>
                                        <strong class="<?= ($total_penjualan > 0 && ($laba_kotor/$total_penjualan*100) >= 20) ? 'text-success' : 'text-warning' ?>">
                                            <?= number_format(($total_penjualan > 0 ? ($laba_kotor/$total_penjualan*100) : 0), 1) ?>%
                                        </strong>
                                    </div>
                                    <div class="mb-2">
                                        <small class="text-muted">Rasio Biaya Operasional</small><br>
                                        <strong class="<?= ($total_penjualan > 0 && ($total_pengeluaran/$total_penjualan*100) <= 30) ? 'text-success' : 'text-danger' ?>">
                                            <?= number_format(($total_penjualan > 0 ? ($total_pengeluaran/$total_penjualan*100) : 0), 1) ?>%
                                        </strong>
                                    </div>
                                    <div class="mb-2">
                                        <small class="text-muted">Hari dalam Periode</small><br>
                                        <strong><?= (strtotime($end_date) - strtotime($start_date)) / (60*60*24) + 1 ?> hari</strong>
                                    </div>
                                    <div>
                                        <small class="text-muted">Rata-rata Penjualan/Hari</small><br>
                                        <strong>Rp <?= number_format($total_penjualan / max(1, (strtotime($end_date) - strtotime($start_date)) / (60*60*24) + 1), 0, ',', '.') ?></strong>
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
                <h5 class="modal-title"><i class="bi bi-funnel"></i> Filter Periode Laporan</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form method="GET" action="">
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label">Pilih Bulan</label>
                        <input type="month" class="form-control" name="bulan" value="<?= $bulan ?>">
                        <div class="form-text">Kosongkan untuk menggunakan custom range</div>
                    </div>
                    
                    <div class="row">
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label class="form-label">Tanggal Mulai</label>
                                <input type="date" class="form-control" name="start_date" value="<?= $start_date ?>">
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label class="form-label">Tanggal Akhir</label>
                                <input type="date" class="form-control" name="end_date" value="<?= $end_date ?>">
                            </div>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <a href="laba_rugi.php" class="btn btn-secondary">Reset</a>
                    <button type="submit" class="btn btn-primary">Terapkan Filter</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    // Laba Rugi Chart
    const ctx = document.getElementById('labaRugiChart').getContext('2d');
    const labaRugiChart = new Chart(ctx, {
        type: 'doughnut',
        data: {
            labels: ['HPP', 'Biaya Operasional', 'Laba Bersih'],
            datasets: [{
                data: [
                    <?= $hpp ?>,
                    <?= $total_pengeluaran ?>,
                    <?= max(0, $laba_bersih) ?>
                ],
                backgroundColor: [
                    '#ffc107',
                    '#dc3545', 
                    '#28a745'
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
                            let total = <?= $total_penjualan ?>;
                            let percentage = total > 0 ? (value / total * 100).toFixed(1) : 0;
                            return `${label}: Rp ${value.toLocaleString('id-ID')} (${percentage}%)`;
                        }
                    }
                }
            }
        }
    });
    
    // Auto-submit form when month changes
    document.querySelector('input[name="bulan"]').addEventListener('change', function() {
        if (this.value) {
            this.form.submit();
        }
    });
});
</script>

<?php
require_once __DIR__ . '/../../templates/footer.php';
?>