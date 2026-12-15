<?php
// file: modules/dashboard/admin.php

// Include header template
include __DIR__ . '/../../templates/header.php';

$db = (new Database())->getConnection();

// Get statistics for today
$today = date('Y-m-d');
$yesterday = date('Y-m-d', strtotime('-1 day'));
$current_month = date('Y-m');
$last_month = date('Y-m', strtotime('-1 month'));

try {
    // Total users
    $stmt = $db->query("SELECT COUNT(*) as total FROM user");
    $total_users = $stmt->fetch(PDO::FETCH_ASSOC)['total'];
    
    // Total products
    $stmt = $db->query("SELECT COUNT(*) as total FROM barang");
    $total_products = $stmt->fetch(PDO::FETCH_ASSOC)['total'];
    
    // Today's sales
    $stmt = $db->prepare("
        SELECT 
            COUNT(*) as total_transaksi,
            COALESCE(SUM(total_harga), 0) as total_penjualan,
            COALESCE(SUM(total_bayar), 0) as total_bayar
        FROM penjualan 
        WHERE DATE(tanggal_penjualan) = ?
    ");
    $stmt->execute([$today]);
    $today_sales = $stmt->fetch(PDO::FETCH_ASSOC);
    
    // Yesterday's sales for comparison
    $stmt = $db->prepare("
        SELECT 
            COUNT(*) as total_transaksi,
            COALESCE(SUM(total_harga), 0) as total_penjualan
        FROM penjualan 
        WHERE DATE(tanggal_penjualan) = ?
    ");
    $stmt->execute([$yesterday]);
    $yesterday_sales = $stmt->fetch(PDO::FETCH_ASSOC);
    
    // Monthly sales
    $stmt = $db->prepare("
        SELECT 
            COUNT(*) as total_transaksi,
            COALESCE(SUM(total_harga), 0) as total_penjualan
        FROM penjualan 
        WHERE DATE_FORMAT(tanggal_penjualan, '%Y-%m') = ?
    ");
    $stmt->execute([$current_month]);
    $month_sales = $stmt->fetch(PDO::FETCH_ASSOC);
    
    // Last month sales
    $stmt = $db->prepare("
        SELECT 
            COUNT(*) as total_transaksi,
            COALESCE(SUM(total_harga), 0) as total_penjualan
        FROM penjualan 
        WHERE DATE_FORMAT(tanggal_penjualan, '%Y-%m') = ?
    ");
    $stmt->execute([$last_month]);
    $last_month_sales = $stmt->fetch(PDO::FETCH_ASSOC);
    
    // Low stock products
    $stmt = $db->query("SELECT COUNT(*) as total FROM barang WHERE stok < 10 AND stok > 0");
    $low_stock = $stmt->fetch(PDO::FETCH_ASSOC)['total'];
    
    // Out of stock products
    $stmt = $db->query("SELECT COUNT(*) as total FROM barang WHERE stok = 0");
    $out_of_stock = $stmt->fetch(PDO::FETCH_ASSOC)['total'];
    
    // Total inventory value
    $stmt = $db->query("SELECT SUM(stok * harga_pokok) as total FROM barang");
    $inventory_value = $stmt->fetch(PDO::FETCH_ASSOC)['total'] ?? 0;
    
    // Today's sales by payment method
    $stmt = $db->prepare("
        SELECT m.nama_metode, COUNT(*) as count, SUM(p.total_harga) as total
        FROM penjualan p
        JOIN metode_bayar m ON p.id_metode_bayar = m.id_metode
        WHERE DATE(p.tanggal_penjualan) = ?
        GROUP BY m.nama_metode
        ORDER BY total DESC
    ");
    $stmt->execute([$today]);
    $today_payment_methods = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Top selling products today
    $stmt = $db->prepare("
        SELECT b.nama_barang, SUM(d.qty) as total_terjual, SUM(d.subtotal) as total_penjualan
        FROM detail_penjualan d
        JOIN barang b ON d.id_barang = b.id_barang
        JOIN penjualan p ON d.id_penjualan = p.id_penjualan
        WHERE DATE(p.tanggal_penjualan) = ?
        GROUP BY b.id_barang, b.nama_barang
        ORDER BY total_terjual DESC
        LIMIT 5
    ");
    $stmt->execute([$today]);
    $top_products_today = $stmt->fetchAll(PDO::FETCH_ASSOC);
    

// ✅ TREND PENJUALAN DINAMIS (RENTANG TANGGAL)
    // Set default 7 hari terakhir jika tidak ada tanggal yang dipilih
    $start_date = isset($_GET['start_date']) ? $_GET['start_date'] : date('Y-m-d', strtotime('-7 days'));
    $end_date = isset($_GET['end_date']) ? $_GET['end_date'] : date('Y-m-d');
    
    // Format judul agar tanggalnya enak dibaca (contoh: 01 Aug 2026 - 07 Aug 2026)
    $judul_grafik = "Trend Penjualan (" . date('d M Y', strtotime($start_date)) . " - " . date('d M Y', strtotime($end_date)) . ")";

    // Menggunakan prepared statement (tanda '?') untuk mencegah SQL Injection dari input user
    $stmt = $db->prepare("
        SELECT 
            DATE(tanggal_penjualan) as tanggal,
            COUNT(*) as total_transaksi,
            SUM(total_harga) as total_penjualan
        FROM penjualan 
        WHERE DATE(tanggal_penjualan) BETWEEN ? AND ?
        GROUP BY DATE(tanggal_penjualan)
        ORDER BY tanggal DESC
    ");
    $stmt->execute([$start_date, $end_date]);
    $sales_trend = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Recent transactions
    $stmt = $db->query("
        SELECT p.*, u.nama_user, m.nama_metode
        FROM penjualan p
        LEFT JOIN user u ON p.id_user = u.id_user
        LEFT JOIN metode_bayar m ON p.id_metode_bayar = m.id_metode
        ORDER BY p.tanggal_penjualan DESC
        LIMIT 5
    ");
    $recent_transactions = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
} catch(PDOException $e) {
    error_log("Dashboard error: " . $e->getMessage());
    // Set default values
    $total_users = $total_products = $low_stock = $out_of_stock = 0;
    $today_sales = $yesterday_sales = $month_sales = $last_month_sales = [
        'total_transaksi' => 0, 
        'total_penjualan' => 0,
        'total_bayar' => 0
    ];
    $today_payment_methods = $top_products_today = $sales_trend = $recent_transactions = [];
    $inventory_value = 0;
}

// Calculate growth percentages
$today_growth = $yesterday_sales['total_penjualan'] > 0 ? 
    (($today_sales['total_penjualan'] - $yesterday_sales['total_penjualan']) / $yesterday_sales['total_penjualan']) * 100 : 0;

$month_growth = $last_month_sales['total_penjualan'] > 0 ? 
    (($month_sales['total_penjualan'] - $last_month_sales['total_penjualan']) / $last_month_sales['total_penjualan']) * 100 : 0;
?>

<!-- Content Section - Dashboard Admin -->
<div class="row">
    <div class="col-12">
        <h2 class="mb-4">
            <i class="bi bi-speedometer2"></i> Dashboard Admin
            <small class="text-muted fs-6"><?= date('d F Y') ?></small>
        </h2>
    </div>
</div>

<!-- Key Metrics Row -->
<div class="row g-3 mb-4">
    <!-- Today's Sales -->
    <div class="col-xl-3 col-md-6">
        <!-- Tambahkan h-100 di sini -->
        <div class="card bg-primary text-white h-100">
            <div class="card-body">
                <div class="d-flex justify-content-between">
                    <div>
                        <h4 class="mb-0"><?= Functions::formatRupiah($today_sales['total_penjualan']) ?></h4>
                        <small>Penjualan Hari Ini</small>
                        <div class="mt-1">
                            <span class="badge bg-<?= $today_growth >= 0 ? 'success' : 'danger' ?>">
                                <i class="bi bi-arrow-<?= $today_growth >= 0 ? 'up' : 'down' ?>"></i>
                                <?= number_format(abs($today_growth), 1) ?>%
                            </span>
                            <small>vs Kemarin</small>
                        </div>
                    </div>
                    <div class="align-self-center">
                        <i class="bi bi-currency-dollar fs-1 opacity-50"></i>
                    </div>
                </div>
                <div class="mt-2">
                    <small><?= $today_sales['total_transaksi'] ?> Transaksi</small>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Monthly Sales -->
    <div class="col-xl-3 col-md-6">
        <!-- Tambahkan h-100 di sini -->
        <div class="card bg-success text-white h-100">
            <div class="card-body">
                <div class="d-flex justify-content-between">
                    <div>
                        <h4 class="mb-0"><?= Functions::formatRupiah($month_sales['total_penjualan']) ?></h4>
                        <small>Penjualan Bulan Ini</small>
                        <div class="mt-1">
                            <span class="badge bg-<?= $month_growth >= 0 ? 'success' : 'danger' ?>">
                                <i class="bi bi-arrow-<?= $month_growth >= 0 ? 'up' : 'down' ?>"></i>
                                <?= number_format(abs($month_growth), 1) ?>%
                            </span>
                            <small>vs Bulan Lalu</small>
                        </div>
                    </div>
                    <div class="align-self-center">
                        <i class="bi bi-graph-up fs-1 opacity-50"></i>
                    </div>
                </div>
                <div class="mt-2">
                    <small><?= $month_sales['total_transaksi'] ?> Transaksi</small>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Inventory -->
    <div class="col-xl-3 col-md-6">
        <!-- Tambahkan h-100 di sini -->
        <div class="card bg-info text-white h-100">
            <div class="card-body">
                <div class="d-flex justify-content-between">
                    <div>
                        <h4 class="mb-0"><?= Functions::formatRupiah($inventory_value) ?></h4>
                        <small>Nilai Inventory</small>
                    </div>
                    <div class="align-self-center">
                        <i class="bi bi-box-seam fs-1 opacity-50"></i>
                    </div>
                </div>
                <div class="mt-2">
                    <small><?= $total_products ?> Produk</small>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Stock Alerts -->
    <div class="col-xl-3 col-md-6">
        <!-- Tambahkan h-100 di sini -->
        <div class="card bg-warning text-dark h-100">
            <div class="card-body">
                <div class="d-flex justify-content-between">
                    <div>
                        <h4 class="mb-0"><?= $low_stock + $out_of_stock ?></h4>
                        <small>Perhatian Stok</small>
                    </div>
                    <div class="align-self-center">
                        <i class="bi bi-exclamation-triangle fs-1 opacity-50"></i>
                    </div>
                </div>
                <div class="mt-2">
                    <small>
                        <span class="badge bg-warning"><?= $low_stock ?> Menipis</span>
                        <span class="badge bg-danger"><?= $out_of_stock ?> Habis</span>
                    </small>
                </div>
            </div>
        </div>
    </div>
</div>

<div class="row">
    <!-- Left Column - Charts -->
    <div class="col-lg-8">
        <!-- ✅ SALES TREND CHART DINAMIS -->
<!-- ✅ SALES TREND CHART DINAMIS (RENTANG TANGGAL) -->
        <div class="card mb-4">
            <!-- Gunakan flex-wrap agar input tidak berantakan jika dibuka di layar kecil (HP) -->
            <div class="card-header d-flex flex-column flex-lg-row justify-content-between align-items-lg-center gap-2">
                <h5 class="card-title mb-0">
                    <i class="bi bi-graph-up"></i> <?= isset($judul_grafik) ? $judul_grafik : 'Trend Penjualan' ?>
                </h5>
                <form action="" method="GET" class="d-flex align-items-center gap-2" id="formFilterTrend">
                    <!-- Input Tanggal Awal -->
                    <div class="input-group input-group-sm" style="width: auto;">
                        <span class="input-group-text bg-light"><i class="bi bi-calendar"></i></span>
                        <input type="date" name="start_date" class="form-control" value="<?= htmlspecialchars($start_date) ?>" required max="<?= date('Y-m-d') ?>">
                    </div>
                    
                    <span class="text-muted small">s/d</span>
                    
                    <!-- Input Tanggal Akhir -->
                    <div class="input-group input-group-sm" style="width: auto;">
                        <span class="input-group-text bg-light"><i class="bi bi-calendar"></i></span>
                        <input type="date" name="end_date" class="form-control" value="<?= htmlspecialchars($end_date) ?>" required max="<?= date('Y-m-d') ?>">
                    </div>
                    
                    <!-- Tombol Cari -->
                    <button type="submit" class="btn btn-primary btn-sm">
                        <i class="bi bi-search"></i>
                    </button>
                </form>
            </div>
            <div class="card-body">
                <canvas id="salesTrendChart" height="250"></canvas>
            </div>
        </div>

        <!-- Today's Performance -->
        <div class="row">
            <!-- Isi Payment Methods dan Top Products biarkan tetap di sini seperti aslinya -->
            <div class="col-md-6">
                <div class="card">
                    <div class="card-header">
                        <h5 class="card-title mb-0">
                            <i class="bi bi-credit-card"></i> Metode Pembayaran Hari Ini
                        </h5>
                    </div>
                    <div class="card-body">
                        <?php if (empty($today_payment_methods)): ?>
                            <div class="text-center text-muted py-3">
                                <i class="bi bi-info-circle"></i>
                                <p>Belum ada transaksi hari ini</p>
                            </div>
                        <?php else: ?>
                            <div class="list-group list-group-flush">
                                <?php foreach ($today_payment_methods as $method): ?>
                                <div class="list-group-item d-flex justify-content-between align-items-center">
                                    <span><?= $method['nama_metode'] ?></span>
                                    <div class="text-end">
                                        <div class="fw-bold"><?= Functions::formatRupiah($method['total']) ?></div>
                                        <small class="text-muted"><?= $method['count'] ?> transaksi</small>
                                    </div>
                                </div>
                                <?php endforeach; ?>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>

            <!-- Top Products -->
            <div class="col-md-6">
                <div class="card">
                    <div class="card-header">
                        <h5 class="card-title mb-0">
                            <i class="bi bi-trophy"></i> Produk Terlaris Hari Ini
                        </h5>
                    </div>
                    <div class="card-body">
                        <?php if (empty($top_products_today)): ?>
                            <div class="text-center text-muted py-3">
                                <i class="bi bi-info-circle"></i>
                                <p>Belum ada penjualan hari ini</p>
                            </div>
                        <?php else: ?>
                            <div class="list-group list-group-flush">
                                <?php foreach ($top_products_today as $index => $product): ?>
                                <div class="list-group-item">
                                    <div class="d-flex justify-content-between align-items-start">
                                        <div>
                                            <span class="badge bg-primary me-2">#<?= $index + 1 ?></span>
                                            <?= htmlspecialchars($product['nama_barang']) ?>
                                        </div>
                                        <div class="text-end">
                                            <div class="fw-bold"><?= $product['total_terjual'] ?> pcs</div>
                                            <small class="text-muted"><?= Functions::formatRupiah($product['total_penjualan']) ?></small>
                                        </div>
                                    </div>
                                </div>
                                <?php endforeach; ?>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Right Column - Quick Info -->
    <div class="col-lg-4">
        <!-- Quick Actions -->
        <div class="card mb-4">
            <div class="card-header">
                <h5 class="card-title mb-0">
                    <i class="bi bi-lightning"></i> Quick Actions
                </h5>
            </div>
            <div class="card-body">
                <div class="d-grid gap-2">
                    <a href="../penjualan/kasir.php" class="btn btn-outline-primary text-start">
                        <i class="bi bi-cash-coin"></i> Mode Kasir
                    </a>
                    <a href="../barang/index.php" class="btn btn-outline-success text-start">
                        <i class="bi bi-box-seam"></i> Kelola Barang
                    </a>
                    <a href="../user/index.php" class="btn btn-outline-info text-start">
                        <i class="bi bi-people"></i> Kelola User
                    </a>
                    <a href="../laporan/penjualan.php" class="btn btn-outline-warning text-start">
                        <i class="bi bi-graph-up"></i> Laporan Penjualan
                    </a>
                    <a href="../titipan/pemilik.php" class="btn btn-outline-secondary text-start">
                        <i class="bi bi-person-badge"></i> Pemilik Titipan
                    </a>
                </div>
            </div>
        </div>

        <!-- Recent Transactions -->
        <div class="card">
            <div class="card-header">
                <h5 class="card-title mb-0">
                    <i class="bi bi-clock-history"></i> Transaksi Terbaru
                </h5>
            </div>
            <div class="card-body">
                <?php if (empty($recent_transactions)): ?>
                    <div class="text-center text-muted py-3">
                        <i class="bi bi-receipt"></i>
                        <p>Belum ada transaksi</p>
                    </div>
                <?php else: ?>
                    <div class="list-group list-group-flush">
                        <?php foreach ($recent_transactions as $transaction): ?>
                        <div class="list-group-item px-0">
                            <div class="d-flex justify-content-between align-items-start">
                                <div>
                                    <div class="fw-bold"><?= $transaction['no_faktur'] ?></div>
                                    <small class="text-muted">
                                        <?= Functions::formatDate($transaction['tanggal_penjualan'], 'H:i') ?> • 
                                        <?= $transaction['nama_user'] ?>
                                    </small>
                                </div>
                                <div class="text-end">
                                    <div class="fw-bold text-success"><?= Functions::formatRupiah($transaction['total_harga']) ?></div>
                                    <small class="badge bg-info"><?= $transaction['nama_metode'] ?></small>
                                </div>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    </div>
                    <div class="text-center mt-2">
                        <a href="../penjualan/history.php" class="btn btn-sm btn-outline-primary">
                            Lihat Semua Transaksi
                        </a>
                    </div>
                <?php endif; ?>
            </div>
        </div>

        <!-- System Info -->
        <div class="card mt-4">
            <div class="card-header">
                <h5 class="card-title mb-0">
                    <i class="bi bi-info-circle"></i> Info Sistem
                </h5>
            </div>
            <div class="card-body">
                <div class="list-group list-group-flush">
                    <div class="list-group-item d-flex justify-content-between px-0">
                        <span>Total User</span>
                        <span class="badge bg-primary"><?= $total_users ?></span>
                    </div>
                    <div class="list-group-item d-flex justify-content-between px-0">
                        <span>Total Produk</span>
                        <span class="badge bg-success"><?= $total_products ?></span>
                    </div>
                    <div class="list-group-item d-flex justify-content-between px-0">
                        <span>Transaksi Hari Ini</span>
                        <span class="badge bg-info"><?= $today_sales['total_transaksi'] ?></span>
                    </div>
                    <div class="list-group-item d-flex justify-content-between px-0">
                         <span>Barang Perlu Restok</span>
                        <span class="badge bg-warning text-dark"><?= $low_stock + $out_of_stock ?></span>
</div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- JavaScript untuk Chart -->
<script>
// ✅ SALES TREND CHART 7 HARI (FITUR UTAMA)
const salesTrendData = <?= json_encode($sales_trend) ?>;
    
if (salesTrendData.length > 0) {
    const dates = salesTrendData.map(item => {
        const date = new Date(item.tanggal);
        return date.toLocaleDateString('id-ID', { day: 'numeric', month: 'short' });
    }).reverse();
    
    const sales = salesTrendData.map(item => item.total_penjualan || 0).reverse();
    const transactions = salesTrendData.map(item => item.total_transaksi || 0).reverse();

    const ctx = document.getElementById('salesTrendChart').getContext('2d');
    new Chart(ctx, {
        type: 'line',
        data: {
            labels: dates,
            datasets: [
                {
                    label: 'Total Penjualan (Rp)',
                    data: sales,
                    borderColor: '#0d6efd',
                    backgroundColor: 'rgba(13, 110, 253, 0.1)',
                    tension: 0.4,
                    fill: true
                },
                {
                    label: 'Jumlah Transaksi',
                    data: transactions,
                    borderColor: '#198754',
                    backgroundColor: 'rgba(25, 135, 84, 0.1)',
                    tension: 0.4,
                    fill: true
                }
            ]
        },
        options: {
            responsive: true,
            plugins: {
                legend: {
                    position: 'top',
                },
                tooltip: {
                    mode: 'index',
                    intersect: false
                }
            },
            scales: {
                y: {
                    beginAtZero: true
                }
            }
        }
    });
} else {
    document.getElementById('salesTrendChart').innerHTML = `
        <div class="text-center text-muted py-5">
            <i class="bi bi-graph-up display-4"></i>
            <p>Belum ada data penjualan</p>
        </div>
    `;
}

// Auto refresh dashboard every 60 seconds
setTimeout(() => {
    window.location.reload();
}, 60000);
</script>

<!-- Include footer template -->
<?php include __DIR__ . '/../../templates/footer.php'; ?>