<?php
// file: modules/laporan/penjualan.php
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

// Only admin and kasir can access sales report
if (!in_array($_SESSION['level'], ['admin', 'kasir'])) {
    Functions::redirect('../../index.php', 'Akses ditolak!', 'error');
}

$db = (new Database())->getConnection();

$today = date('Y-m-d');
$yesterday = date('Y-m-d', strtotime('-1 day'));
$sevenDaysAgo = date('Y-m-d', strtotime('-6 days'));
$firstOfMonth = date('Y-m-01');

// Get parameters for filtering - DEFAULT ADALAH HARI INI
$id_user = $_GET['id_user'] ?? '';
$id_metode_bayar = $_GET['id_metode_bayar'] ?? '';
$start_date = $_GET['start_date'] ?? $today;
$end_date = $_GET['end_date'] ?? $today;
$group_by = $_GET['group_by'] ?? 'day'; // day, week, month

// Validate dates
if (!strtotime($start_date)) $start_date = $today;
if (!strtotime($end_date)) $end_date = $today;

try {
    // Build WHERE conditions
    $whereConditions = ["p.status = 'selesai'"];
    $params = [];
    
    if (!empty($id_user)) {
        $whereConditions[] = "p.id_user = ?";
        $params[] = $id_user;
    }
    
    if (!empty($id_metode_bayar)) {
        $whereConditions[] = "p.id_metode_bayar = ?";
        $params[] = $id_metode_bayar;
    }
    
    $whereConditions[] = "DATE(p.tanggal_penjualan) BETWEEN ? AND ?";
    $params[] = $start_date;
    $params[] = $end_date;
    
    $whereClause = implode(" AND ", $whereConditions);
    
    // Get sales summary
    $summaryStmt = $db->prepare("
        SELECT 
            COUNT(*) as total_transaksi,
            COALESCE(SUM(p.total_harga), 0) as total_penjualan,
            COALESCE(AVG(p.total_harga), 0) as rata_rata_transaksi,
            COALESCE(SUM(p.charge_fee), 0) as total_charge_fee,
            COALESCE(SUM(p.total_bayar - p.total_harga), 0) as total_pajak
        FROM penjualan p
        WHERE $whereClause
    ");
    $summaryStmt->execute($params);
    $summary = $summaryStmt->fetch(PDO::FETCH_ASSOC);
    
    // Get sales trend by time period
    $groupByFormat = '';
    $groupByLabel = '';
    switch($group_by) {
        case 'week':
            $groupByFormat = "DATE_FORMAT(p.tanggal_penjualan, '%Y-%u')";
            $groupByLabel = "CONCAT('Minggu ', DATE_FORMAT(p.tanggal_penjualan, '%u'))";
            break;
        case 'month':
            $groupByFormat = "DATE_FORMAT(p.tanggal_penjualan, '%Y-%m')";
            $groupByLabel = "DATE_FORMAT(p.tanggal_penjualan, '%M %Y')";
            break;
        default: // day
            $groupByFormat = "DATE(p.tanggal_penjualan)";
            $groupByLabel = "DATE_FORMAT(p.tanggal_penjualan, '%d %M %Y')";
    }
    
    $trendStmt = $db->prepare("
        SELECT 
            $groupByFormat as period,
            $groupByLabel as label,
            COUNT(*) as total_transaksi,
            COALESCE(SUM(p.total_harga), 0) as total_penjualan
        FROM penjualan p
        WHERE $whereClause
        GROUP BY $groupByFormat
        ORDER BY period ASC
    ");
    $trendStmt->execute($params);
    $sales_trend = $trendStmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Get all sold products with current stock remaining
    $productsStmt = $db->prepare("
        SELECT 
            b.id_barang,
            b.kode_barang,
            b.nama_barang,
            b.stok as sisa_barang,
            b.is_titipan,
            COALESCE(SUM(dp.qty), 0) as total_terjual,
            COALESCE(SUM(dp.subtotal), 0) as total_penjualan,
            COALESCE(AVG(dp.harga_satuan), 0) as harga_rata_rata
        FROM penjualan p
        JOIN detail_penjualan dp ON p.id_penjualan = dp.id_penjualan
        JOIN barang b ON dp.id_barang = b.id_barang
        WHERE $whereClause
        GROUP BY b.id_barang, b.kode_barang, b.nama_barang, b.stok, b.is_titipan
        ORDER BY total_terjual DESC
    ");
    $productsStmt->execute($params);
    $sold_products = $productsStmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Top 10 for quick overview
    $top_products = array_slice($sold_products, 0, 10);
    
    // Get sales by hour (peak hours)
    $hoursStmt = $db->prepare("
        SELECT 
            HOUR(p.tanggal_penjualan) as jam,
            COUNT(*) as total_transaksi,
            COALESCE(SUM(p.total_harga), 0) as total_penjualan
        FROM penjualan p
        WHERE $whereClause
        GROUP BY HOUR(p.tanggal_penjualan)
        ORDER BY jam ASC
    ");
    $hoursStmt->execute($params);
    $sales_by_hour = $hoursStmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Get sales by cashier (LEFT JOIN to prevent missing data if cashier is inactive)
    $cashierStmt = $db->prepare("
        SELECT 
            u.id_user,
            COALESCE(u.nama_user, 'Kasir Tidak Diketahui / Terhapus') as nama_user,
            COUNT(*) as total_transaksi,
            COALESCE(SUM(p.total_harga), 0) as total_penjualan,
            COALESCE(AVG(p.total_harga), 0) as rata_rata_transaksi
        FROM penjualan p
        LEFT JOIN user u ON p.id_user = u.id_user
        WHERE $whereClause
        GROUP BY u.id_user, u.nama_user
        ORDER BY total_penjualan DESC
    ");
    $cashierStmt->execute($params);
    $sales_by_cashier = $cashierStmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Get sales by payment method
    $paymentStmt = $db->prepare("
        SELECT 
            m.nama_metode,
            COUNT(*) as total_transaksi,
            COALESCE(SUM(p.total_harga), 0) as total_penjualan,
            COALESCE(SUM(p.charge_fee), 0) as total_charge
        FROM penjualan p
        JOIN metode_bayar m ON p.id_metode_bayar = m.id_metode
        WHERE $whereClause
        GROUP BY m.id_metode, m.nama_metode
        ORDER BY total_penjualan DESC
    ");
    $paymentStmt->execute($params);
    $sales_by_payment = $paymentStmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Get user list for filter
    $userStmt = $db->query("SELECT id_user, nama_user FROM user WHERE level IN ('admin', 'kasir') ORDER BY nama_user");
    $userList = $userStmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Get payment method list for filter
    $paymentMethodStmt = $db->query("SELECT id_metode, nama_metode FROM metode_bayar WHERE is_aktif = 1 ORDER BY nama_metode");
    $paymentMethodList = $paymentMethodStmt->fetchAll(PDO::FETCH_ASSOC);

    // Handle Excel export if requested
    if (isset($_GET['export']) && $_GET['export'] === 'excel') {
        $xlsxLib = __DIR__ . '/../../includes/libs/SimpleXLSXGen.php';
        
        if (file_exists($xlsxLib)) {
            require_once $xlsxLib;
            $filename = "laporan_penjualan_barang_" . date('Ymd_His') . ".xlsx";

            $excelData = [
                ['<b>LAPORAN PENJUALAN BARANG & SISA STOK</b>'],
                ['Periode: ' . date('d/m/Y', strtotime($start_date)) . ' s/d ' . date('d/m/Y', strtotime($end_date))],
                [], // Baris kosong
                [
                    '<style bgcolor="#2c3e50" color="#ffffff"><b>No</b></style>',
                    '<style bgcolor="#2c3e50" color="#ffffff"><b>Kode / Barcode</b></style>',
                    '<style bgcolor="#2c3e50" color="#ffffff"><b>Nama Barang</b></style>',
                    '<style bgcolor="#2c3e50" color="#ffffff"><b>Jenis</b></style>',
                    '<style bgcolor="#2c3e50" color="#ffffff"><b>Stok Awal</b></style>',
                    '<style bgcolor="#2c3e50" color="#ffffff"><b>Terjual</b></style>',
                    '<style bgcolor="#2c3e50" color="#ffffff"><b>Sisa Stok</b></style>',
                    '<style bgcolor="#2c3e50" color="#ffffff"><b>Total Penjualan (Rp)</b></style>',
                    '<style bgcolor="#2c3e50" color="#ffffff"><b>Status Stok</b></style>'
                ]
            ];

            $no = 1;
            $totalExportAwal = 0;
            $totalExportQty = 0;
            $totalExportSisa = 0;
            $totalExportOmset = 0;

            foreach ($sold_products as $p) {
                $sisa = (int)$p['sisa_barang'];
                $terjual = (int)$p['total_terjual'];
                $stokAwal = $sisa + $terjual;
                $omset = (float)$p['total_penjualan'];

                $totalExportAwal += $stokAwal;
                $totalExportQty += $terjual;
                $totalExportSisa += $sisa;
                $totalExportOmset += $omset;

                $statusStok = ($sisa <= 0) ? 'Habis' : (($sisa <= 5) ? 'Menipis' : 'Aman');
                $kategori = !empty($p['is_titipan']) ? 'Titipan' : 'Reguler';

                $excelData[] = [
                    $no++,
                    (string)$p['kode_barang'],
                    (string)$p['nama_barang'],
                    $kategori,
                    $stokAwal,
                    $terjual,
                    $sisa,
                    $omset,
                    $statusStok
                ];
            }

            // Baris Total
            $excelData[] = [
                '', '', '', 
                '<style bgcolor="#f2f2f2"><b>TOTAL:</b></style>',
                '<style bgcolor="#f2f2f2"><b>' . $totalExportAwal . '</b></style>',
                '<style bgcolor="#f2f2f2"><b>' . $totalExportQty . '</b></style>',
                '<style bgcolor="#f2f2f2"><b>' . $totalExportSisa . '</b></style>',
                '<style bgcolor="#f2f2f2"><b>' . $totalExportOmset . '</b></style>',
                ''
            ];

            $xlsx = \Shuchkin\SimpleXLSXGen::fromArray($excelData);
            $xlsx->downloadAs($filename);
            exit();
        } else {
            // Fallback ke .xls tabel HTML jika library tidak ditemukan
            $filename = "laporan_penjualan_barang_" . date('Ymd_His') . ".xls";
            header("Content-Type: application/vnd.ms-excel; charset=utf-8");
            header("Content-Disposition: attachment; filename=\"$filename\"");
            header("Pragma: no-cache");
            header("Expires: 0");

            echo '<html xmlns:x="urn:schemas-microsoft-com:office:excel">';
            echo '<head><meta charset="UTF-8"></head>';
            echo '<body>';
            echo '<h3>LAPORAN PENJUALAN BARANG & SISA STOK</h3>';
            echo '<p>Periode: ' . date('d/m/Y', strtotime($start_date)) . ' s/d ' . date('d/m/Y', strtotime($end_date)) . '</p>';
            echo '<table border="1" cellpadding="5" cellspacing="0">';
            echo '<tr style="background-color: #2c3e50; color: #ffffff; font-weight: bold; text-align: center;">';
            echo '<th>No</th><th>Kode / Barcode</th><th>Nama Barang</th><th>Jenis</th><th>Stok Awal</th><th>Terjual</th><th>Sisa Stok</th><th>Total Penjualan (Rp)</th><th>Status Stok</th>';
            echo '</tr>';

            $no = 1;
            $totalExportAwal = 0;
            $totalExportQty = 0;
            $totalExportSisa = 0;
            $totalExportOmset = 0;
            foreach ($sold_products as $p) {
                $sisa = (int)$p['sisa_barang'];
                $terjual = (int)$p['total_terjual'];
                $stokAwal = $sisa + $terjual;
                $omset = (float)$p['total_penjualan'];

                $totalExportAwal += $stokAwal;
                $totalExportQty += $terjual;
                $totalExportSisa += $sisa;
                $totalExportOmset += $omset;

                $statusStok = ($sisa <= 0) ? 'Habis' : (($sisa <= 5) ? 'Menipis' : 'Aman');
                $kategori = !empty($p['is_titipan']) ? 'Titipan' : 'Reguler';

                echo '<tr>';
                echo '<td style="text-align: center;">' . $no++ . '</td>';
                echo '<td style="mso-number-format:\'\@\';">' . htmlspecialchars($p['kode_barang']) . '</td>';
                echo '<td>' . htmlspecialchars($p['nama_barang']) . '</td>';
                echo '<td style="text-align: center;">' . $kategori . '</td>';
                echo '<td style="text-align: center;">' . $stokAwal . '</td>';
                echo '<td style="text-align: center;">' . $terjual . '</td>';
                echo '<td style="text-align: center;">' . $sisa . '</td>';
                echo '<td style="text-align: right;">' . $omset . '</td>';
                echo '<td style="text-align: center;">' . $statusStok . '</td>';
                echo '</tr>';
            }

            echo '<tr style="font-weight: bold; background-color: #f2f2f2;">';
            echo '<td colspan="4" style="text-align: right;">TOTAL:</td>';
            echo '<td style="text-align: center;">' . $totalExportAwal . '</td>';
            echo '<td style="text-align: center;">' . $totalExportQty . '</td>';
            echo '<td style="text-align: center;">' . $totalExportSisa . '</td>';
            echo '<td style="text-align: right;">' . $totalExportOmset . '</td>';
            echo '<td></td>';
            echo '</tr>';

            echo '</table>';
            echo '</body></html>';
            exit();
        }
    }
    
} catch(PDOException $e) {
    $error = "Error mengambil data penjualan: " . $e->getMessage();
    $summary = ['total_transaksi' => 0, 'total_penjualan' => 0, 'rata_rata_transaksi' => 0];
    $sales_trend = $top_products = $sold_products = $sales_by_hour = $sales_by_cashier = $sales_by_payment = [];
    $userList = $paymentMethodList = [];
}

$totalQtySold = !empty($sold_products) ? array_sum(array_column($sold_products, 'total_terjual')) : 0;

$page_title = 'Laporan Penjualan - ' . SITE_NAME;
require_once __DIR__ . '/../../templates/header.php';
?>

<div class="container-fluid py-2">
    <!-- Header & Action Row -->
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-2">
        <div class="d-flex align-items-center gap-2">
            <h5 class="mb-0 fw-bold text-dark"><i class="bi bi-graph-up text-primary me-1"></i> Laporan Penjualan</h5>
            <span class="badge bg-light text-secondary border">
                <i class="bi bi-calendar3 me-1"></i>
                <?= date('d M Y', strtotime($start_date)) ?> - <?= date('d M Y', strtotime($end_date)) ?>
            </span>
            <?php if (!empty($id_user)): ?>
                <?php 
                $userFound = array_filter($userList, function($u) use ($id_user) {
                    return $u['id_user'] == $id_user;
                });
                if (!empty($userFound)) {
                    $uObj = reset($userFound);
                    echo '<span class="badge bg-info-subtle text-info border"><i class="bi bi-person me-1"></i>' . htmlspecialchars($uObj['nama_user']) . '</span>';
                }
                ?>
            <?php endif; ?>
        </div>
        <div class="d-flex flex-wrap align-items-center gap-1">
            <!-- Quick Preset Date Buttons -->
            <div class="btn-group btn-group-sm" role="group">
                <a href="?start_date=<?= $today ?>&end_date=<?= $today ?><?= !empty($id_user)?'&id_user='.$id_user:'' ?><?= !empty($id_metode_bayar)?'&id_metode_bayar='.$id_metode_bayar:'' ?>" 
                   class="btn <?= ($start_date == $today && $end_date == $today) ? 'btn-primary' : 'btn-outline-secondary' ?>">Hari Ini</a>
                <a href="?start_date=<?= $yesterday ?>&end_date=<?= $yesterday ?><?= !empty($id_user)?'&id_user='.$id_user:'' ?><?= !empty($id_metode_bayar)?'&id_metode_bayar='.$id_metode_bayar:'' ?>" 
                   class="btn <?= ($start_date == $yesterday && $end_date == $yesterday) ? 'btn-primary' : 'btn-outline-secondary' ?>">Kemarin</a>
                <a href="?start_date=<?= $sevenDaysAgo ?>&end_date=<?= $today ?><?= !empty($id_user)?'&id_user='.$id_user:'' ?><?= !empty($id_metode_bayar)?'&id_metode_bayar='.$id_metode_bayar:'' ?>" 
                   class="btn <?= ($start_date == $sevenDaysAgo && $end_date == $today) ? 'btn-primary' : 'btn-outline-secondary' ?>">7 Hari</a>
                <a href="?start_date=<?= $firstOfMonth ?>&end_date=<?= $today ?><?= !empty($id_user)?'&id_user='.$id_user:'' ?><?= !empty($id_metode_bayar)?'&id_metode_bayar='.$id_metode_bayar:'' ?>" 
                   class="btn <?= ($start_date == $firstOfMonth && $end_date == $today) ? 'btn-primary' : 'btn-outline-secondary' ?>">Bulan Ini</a>
            </div>
            
            <button class="btn btn-sm btn-outline-primary" type="button" data-bs-toggle="collapse" data-bs-target="#filterPanel" aria-expanded="false">
                <i class="bi bi-funnel"></i> Custom Filter
            </button>
            <a href="?export=excel&start_date=<?= urlencode($start_date) ?>&end_date=<?= urlencode($end_date) ?>&id_user=<?= urlencode($id_user) ?>&id_metode_bayar=<?= urlencode($id_metode_bayar) ?>" class="btn btn-sm btn-success">
                <i class="bi bi-file-earmark-excel"></i> Excel
            </a>
        </div>
    </div>

    <!-- Collapsible Custom Filter Panel -->
    <div class="collapse mb-2" id="filterPanel">
        <div class="card card-body bg-light border-0 py-2 px-3 shadow-sm">
            <form method="GET" action="" class="row g-2 align-items-end">
                <div class="col-6 col-md-2">
                    <label class="form-label small mb-1 fw-semibold">Tgl Mulai</label>
                    <input type="date" class="form-control form-control-sm" name="start_date" value="<?= $start_date ?>">
                </div>
                <div class="col-6 col-md-2">
                    <label class="form-label small mb-1 fw-semibold">Tgl Akhir</label>
                    <input type="date" class="form-control form-control-sm" name="end_date" value="<?= $end_date ?>">
                </div>
                <div class="col-6 col-md-3">
                    <label class="form-label small mb-1 fw-semibold">Kasir</label>
                    <select class="form-select form-select-sm" name="id_user">
                        <option value="">Semua Kasir</option>
                        <?php foreach ($userList as $user): ?>
                        <option value="<?= $user['id_user'] ?>" <?= ($id_user == $user['id_user']) ? 'selected' : '' ?>>
                            <?= htmlspecialchars($user['nama_user']) ?>
                        </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-6 col-md-3">
                    <label class="form-label small mb-1 fw-semibold">Metode Bayar</label>
                    <select class="form-select form-select-sm" name="id_metode_bayar">
                        <option value="">Semua Metode</option>
                        <?php foreach ($paymentMethodList as $method): ?>
                        <option value="<?= $method['id_metode'] ?>" <?= ($id_metode_bayar == $method['id_metode']) ? 'selected' : '' ?>>
                            <?= htmlspecialchars($method['nama_metode']) ?>
                        </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-12 col-md-2 d-flex gap-1">
                    <button type="submit" class="btn btn-sm btn-primary flex-fill">Terapkan</button>
                    <a href="penjualan.php" class="btn btn-sm btn-outline-secondary">Reset</a>
                </div>
            </form>
        </div>
    </div>

    <?php if (isset($error)): ?>
    <div class="alert alert-danger py-2 mb-2 small">
        <?= $error ?>
    </div>
    <?php endif; ?>

    <!-- Ringkasan Teks Normal -->
    <div class="mb-2 d-flex flex-wrap align-items-center gap-3 small">
        <span>Total Transaksi: <strong><?= number_format($summary['total_transaksi'] ?? 0) ?></strong></span>
        <span>|</span>
        <span>Total Omset: <strong>Rp <?= number_format($summary['total_penjualan'] ?? 0, 0, ',', '.') ?></strong></span>
        <span>|</span>
        <span>Barang Terjual: <strong><?= number_format($totalQtySold) ?> pcs</strong></span>
        <span>|</span>
        <span>Rata-rata / Nota: <strong>Rp <?= number_format($summary['rata_rata_transaksi'] ?? 0, 0, ',', '.') ?></strong></span>
    </div>

    <!-- Tab Navigation (Supercompact Nav-Pills) -->
    <ul class="nav nav-pills nav-fill bg-white p-1 rounded border shadow-sm mb-2" id="reportTabs" role="tablist">
        <li class="nav-item" role="presentation">
            <button class="nav-link active py-1 px-3 fw-semibold" id="tab-barang-btn" data-bs-toggle="pill" data-bs-target="#tab-barang" type="button" role="tab">
                <i class="bi bi-box-seam me-1"></i> Rincian Barang & Sisa Stok (<?= count($sold_products) ?>)
            </button>
        </li>
        <li class="nav-item" role="presentation">
            <button class="nav-link py-1 px-3 fw-semibold" id="tab-grafik-btn" data-bs-toggle="pill" data-bs-target="#tab-grafik" type="button" role="tab">
                <i class="bi bi-graph-up me-1"></i> Grafik Tren & Jam Sibuk
            </button>
        </li>
        <li class="nav-item" role="presentation">
            <button class="nav-link py-1 px-3 fw-semibold" id="tab-kasir-btn" data-bs-toggle="pill" data-bs-target="#tab-kasir" type="button" role="tab">
                <i class="bi bi-people me-1"></i> Kinerja Kasir & Metode Bayar
            </button>
        </li>
    </ul>

    <!-- Tabs Content -->
    <div class="tab-content" id="reportTabsContent">
        <!-- TAB 1: Rincian Barang -->
        <div class="tab-pane fade show active" id="tab-barang" role="tabpanel">
            <div class="card border-0 shadow-sm">
                <div class="card-header bg-white py-2 d-flex flex-wrap justify-content-between align-items-center gap-2">
                    <span class="fw-bold small text-dark"><i class="bi bi-list-check me-1"></i> Daftar Barang Terjual & Sisa Stok</span>
                    <div class="d-flex align-items-center gap-2" style="max-width: 320px; width: 100%;">
                        <div class="input-group input-group-sm">
                            <span class="input-group-text bg-light"><i class="bi bi-search"></i></span>
                            <input type="text" id="searchProductTable" class="form-control" placeholder="Cari nama barang / barcode...">
                        </div>
                    </div>
                </div>
                <div class="card-body p-0">
                    <div class="table-responsive" style="max-height: 520px; overflow-y: auto;">
                        <table class="table table-hover table-striped table-sm align-middle mb-0" id="tableBarangTerjual">
                            <thead class="table-light sticky-top shadow-sm">
                                <tr>
                                    <th class="text-center" style="width: 45px;">No</th>
                                    <th style="width: 130px;">Kode / Barcode</th>
                                    <th>Nama Barang</th>
                                    <th class="text-center" style="width: 85px;">Jenis</th>
                                    <th class="text-center" style="width: 95px;">Stok Awal</th>
                                    <th class="text-center" style="width: 95px;">Terjual</th>
                                    <th class="text-center" style="width: 95px;">Sisa Stok</th>
                                    <th class="text-end" style="width: 140px;">Total Penjualan</th>
                                    <th class="text-center" style="width: 95px;">Status Stok</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (empty($sold_products)): ?>
                                <tr>
                                    <td colspan="9" class="text-center text-muted py-4">
                                        <i class="bi bi-inbox fs-2 d-block mb-1"></i>
                                        Tidak ada barang terjual pada rentang tanggal ini.
                                    </td>
                                </tr>
                                <?php else: ?>
                                    <?php 
                                    $no = 1; 
                                    $totalAwal = 0;
                                    $totalQty = 0;
                                    $totalSisa = 0;
                                    $totalOmset = 0;
                                    foreach ($sold_products as $p): 
                                        $sisa = (int)$p['sisa_barang'];
                                        $terjual = (int)$p['total_terjual'];
                                        $stokAwal = $sisa + $terjual;
                                        $omset = (float)$p['total_penjualan'];

                                        $totalAwal += $stokAwal;
                                        $totalQty += $terjual;
                                        $totalSisa += $sisa;
                                        $totalOmset += $omset;

                                        if ($sisa <= 0) {
                                            $stokBadge = '<span class="badge bg-danger">Habis</span>';
                                        } elseif ($sisa <= 5) {
                                            $stokBadge = '<span class="badge bg-warning text-dark">Menipis</span>';
                                        } else {
                                            $stokBadge = '<span class="badge bg-success">Aman</span>';
                                        }
                                    ?>
                                    <tr>
                                        <td class="text-center text-muted small"><?= $no++ ?></td>
                                        <td><code><?= htmlspecialchars($p['kode_barang']) ?></code></td>
                                        <td class="product-name">
                                            <strong><?= htmlspecialchars($p['nama_barang']) ?></strong>
                                        </td>
                                        <td class="text-center">
                                            <?php if (!empty($p['is_titipan'])): ?>
                                                <span class="badge bg-info text-dark">Titipan</span>
                                            <?php else: ?>
                                                <span class="badge bg-secondary">Reguler</span>
                                            <?php endif; ?>
                                        </td>
                                        <td class="text-center fw-semibold text-secondary">
                                            <?= number_format($stokAwal) ?>
                                        </td>
                                        <td class="text-center fw-bold text-primary">
                                            <?= number_format($terjual) ?>
                                        </td>
                                        <td class="text-center fw-bold">
                                            <?= number_format($sisa) ?>
                                        </td>
                                        <td class="text-end fw-semibold text-success">
                                            Rp <?= number_format($omset, 0, ',', '.') ?>
                                        </td>
                                        <td class="text-center">
                                            <?= $stokBadge ?>
                                        </td>
                                    </tr>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </tbody>
                            <?php if (!empty($sold_products)): ?>
                            <tfoot class="table-light fw-bold sticky-bottom shadow-sm">
                                <tr>
                                    <td colspan="4" class="text-end">Total:</td>
                                    <td class="text-center text-secondary"><?= number_format($totalAwal) ?></td>
                                    <td class="text-center text-primary"><?= number_format($totalQty) ?></td>
                                    <td class="text-center text-dark"><?= number_format($totalSisa) ?></td>
                                    <td class="text-end text-success">Rp <?= number_format($totalOmset, 0, ',', '.') ?></td>
                                    <td></td>
                                </tr>
                            </tfoot>
                            <?php endif; ?>
                        </table>
                    </div>
                </div>
            </div>
        </div>

        <!-- TAB 2: Grafik & Analisis -->
        <div class="tab-pane fade" id="tab-grafik" role="tabpanel">
            <div class="row g-2">
                <div class="col-lg-8">
                    <div class="card border-0 shadow-sm h-100">
                        <div class="card-header bg-white py-2 fw-bold small">
                            <i class="bi bi-graph-up me-1 text-success"></i> Tren Penjualan
                        </div>
                        <div class="card-body">
                            <canvas id="salesTrendChart" height="130"></canvas>
                        </div>
                    </div>
                </div>
                <div class="col-lg-4">
                    <div class="card border-0 shadow-sm h-100">
                        <div class="card-header bg-white py-2 fw-bold small">
                            <i class="bi bi-pie-chart me-1 text-primary"></i> Metode Pembayaran
                        </div>
                        <div class="card-body">
                            <canvas id="paymentMethodChart" height="160"></canvas>
                        </div>
                    </div>
                </div>
                <div class="col-12">
                    <div class="card border-0 shadow-sm">
                        <div class="card-header bg-white py-2 fw-bold small">
                            <i class="bi bi-clock-history me-1 text-info"></i> Jam Sibuk Transaksi (Peak Hours 00:00 - 23:00)
                        </div>
                        <div class="card-body">
                            <canvas id="salesByHourChart" height="70"></canvas>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- TAB 3: Kasir & Metode Bayar -->
        <div class="tab-pane fade" id="tab-kasir" role="tabpanel">
            <div class="row g-2">
                <div class="col-md-7">
                    <div class="card border-0 shadow-sm h-100">
                        <div class="card-header bg-white py-2 fw-bold small">
                            <i class="bi bi-person-check me-1 text-primary"></i> Performa Kasir
                        </div>
                        <div class="card-body p-0">
                            <div class="table-responsive">
                                <table class="table table-hover table-sm align-middle mb-0">
                                    <thead class="table-light">
                                        <tr>
                                            <th>Kasir</th>
                                            <th class="text-center">Transaksi</th>
                                            <th class="text-end">Omset</th>
                                            <th class="text-center" style="width: 140px;">Kontribusi</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php if (empty($sales_by_cashier)): ?>
                                        <tr><td colspan="4" class="text-center text-muted py-3">Tidak ada data</td></tr>
                                        <?php else: 
                                            $max_sales = max(array_column($sales_by_cashier, 'total_penjualan')) ?: 1;
                                            foreach ($sales_by_cashier as $cashier): 
                                                $perf = ($cashier['total_penjualan'] / $max_sales) * 100;
                                        ?>
                                        <tr>
                                            <td class="fw-semibold"><?= htmlspecialchars($cashier['nama_user'] ?? 'Tidak Diketahui') ?></td>
                                            <td class="text-center"><span class="badge bg-secondary"><?= number_format($cashier['total_transaksi']) ?></span></td>
                                            <td class="text-end fw-bold text-success">Rp <?= number_format($cashier['total_penjualan'], 0, ',', '.') ?></td>
                                            <td>
                                                <div class="progress" style="height: 14px;">
                                                    <div class="progress-bar bg-success" style="width: <?= $perf ?>%"><small><?= round($perf) ?>%</small></div>
                                                </div>
                                            </td>
                                        </tr>
                                        <?php endforeach; endif; ?>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="col-md-5">
                    <div class="card border-0 shadow-sm h-100">
                        <div class="card-header bg-white py-2 fw-bold small">
                            <i class="bi bi-credit-card me-1 text-warning"></i> Rincian Metode Pembayaran
                        </div>
                        <div class="card-body p-0">
                            <div class="table-responsive">
                                <table class="table table-hover table-sm align-middle mb-0">
                                    <thead class="table-light">
                                        <tr>
                                            <th>Metode</th>
                                            <th class="text-center">Trx</th>
                                            <th class="text-end">Total</th>
                                            <th class="text-end">Charge</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php if (empty($sales_by_payment)): ?>
                                        <tr><td colspan="4" class="text-center text-muted py-3">Tidak ada data</td></tr>
                                        <?php else: foreach ($sales_by_payment as $pay): ?>
                                        <tr>
                                            <td class="fw-semibold"><?= htmlspecialchars($pay['nama_metode']) ?></td>
                                            <td class="text-center"><span class="badge bg-light text-dark border"><?= number_format($pay['total_transaksi']) ?></span></td>
                                            <td class="text-end fw-bold">Rp <?= number_format($pay['total_penjualan'], 0, ',', '.') ?></td>
                                            <td class="text-end text-muted small">Rp <?= number_format($pay['total_charge'] ?? 0, 0, ',', '.') ?></td>
                                        </tr>
                                        <?php endforeach; endif; ?>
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

<script>
document.addEventListener('DOMContentLoaded', function() {
    // Sales Trend Chart
    const trendCtx = document.getElementById('salesTrendChart')?.getContext('2d');
    let salesTrendChart = null;
    if (trendCtx) {
        salesTrendChart = new Chart(trendCtx, {
            type: 'line',
            data: {
                labels: <?= json_encode(array_column($sales_trend, 'label')) ?>,
                datasets: [{
                    label: 'Total Penjualan',
                    data: <?= json_encode(array_column($sales_trend, 'total_penjualan')) ?>,
                    borderColor: '#28a745',
                    backgroundColor: 'rgba(40, 167, 69, 0.1)',
                    borderWidth: 2,
                    fill: true,
                    tension: 0.3
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: { display: false }
                },
                scales: {
                    y: {
                        beginAtZero: true,
                        ticks: {
                            callback: function(value) {
                                return 'Rp ' + Number(value).toLocaleString('id-ID');
                            }
                        }
                    }
                }
            }
        });
    }

    // Payment Method Chart
    const paymentCtx = document.getElementById('paymentMethodChart')?.getContext('2d');
    let paymentMethodChart = null;
    if (paymentCtx) {
        paymentMethodChart = new Chart(paymentCtx, {
            type: 'doughnut',
            data: {
                labels: <?= json_encode(array_column($sales_by_payment, 'nama_metode')) ?>,
                datasets: [{
                    data: <?= json_encode(array_column($sales_by_payment, 'total_penjualan')) ?>,
                    backgroundColor: [
                        '#0d6efd', '#198754', '#dc3545', '#ffc107', '#0dcaf0',
                        '#6f42c1', '#d63384', '#fd7e14', '#20c997', '#6610f2'
                    ]
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: { position: 'bottom' },
                    tooltip: {
                        callbacks: {
                            label: function(context) {
                                let label = context.label || '';
                                let value = context.raw || 0;
                                let total = <?= (float)($summary['total_penjualan'] ?? 0) ?>;
                                let percentage = total > 0 ? (value / total * 100).toFixed(1) : 0;
                                return `${label}: Rp ${Number(value).toLocaleString('id-ID')} (${percentage}%)`;
                            }
                        }
                    }
                }
            }
        });
    }

    // Sales by Hour Chart
    const hourCtx = document.getElementById('salesByHourChart')?.getContext('2d');
    let salesByHourChart = null;
    if (hourCtx) {
        let hourData = Array(24).fill(0);
        let hourTransactionData = Array(24).fill(0);
        
        <?php foreach ($sales_by_hour as $hour): ?>
            hourData[<?= (int)$hour['jam'] ?>] = <?= (float)$hour['total_penjualan'] ?>;
            hourTransactionData[<?= (int)$hour['jam'] ?>] = <?= (int)$hour['total_transaksi'] ?>;
        <?php endforeach; ?>
        
        salesByHourChart = new Chart(hourCtx, {
            type: 'bar',
            data: {
                labels: Array.from({length: 24}, (_, i) => i + ':00'),
                datasets: [
                    {
                        label: 'Total Penjualan',
                        data: hourData,
                        backgroundColor: 'rgba(40, 167, 69, 0.8)',
                        yAxisID: 'y'
                    },
                    {
                        label: 'Jumlah Transaksi',
                        data: hourTransactionData,
                        borderColor: 'rgba(13, 202, 240, 1)',
                        backgroundColor: 'rgba(13, 202, 240, 0.4)',
                        type: 'line',
                        yAxisID: 'y1'
                    }
                ]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                scales: {
                    y: {
                        type: 'linear',
                        display: true,
                        position: 'left',
                        ticks: {
                            callback: function(value) {
                                return 'Rp ' + Number(value).toLocaleString('id-ID');
                            }
                        }
                    },
                    y1: {
                        type: 'linear',
                        display: true,
                        position: 'right',
                        grid: { drawOnChartArea: false }
                    }
                }
            }
        });
    }

    // Auto-resize charts when Tab 2 (Grafik) is opened
    const tabGrafikBtn = document.getElementById('tab-grafik-btn');
    if (tabGrafikBtn) {
        tabGrafikBtn.addEventListener('shown.bs.tab', function () {
            if (salesTrendChart) salesTrendChart.resize();
            if (paymentMethodChart) paymentMethodChart.resize();
            if (salesByHourChart) salesByHourChart.resize();
        });
    }

    // Instant search filter on product table
    const searchInput = document.getElementById('searchProductTable');
    if (searchInput) {
        searchInput.addEventListener('input', function() {
            const query = this.value.toLowerCase().trim();
            const rows = document.querySelectorAll('#tableBarangTerjual tbody tr');
            rows.forEach(function(row) {
                const nameEl = row.querySelector('.product-name');
                if (nameEl) {
                    const text = row.textContent.toLowerCase();
                    row.style.display = text.includes(query) ? '' : 'none';
                }
            });
        });
    }
});
</script>

<?php
require_once __DIR__ . '/../../templates/footer.php';
?>