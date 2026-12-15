<?php
// ✅ PERSIS SEPERTI FILE LU - session_start() saja
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// ✅ PERSIS SEPERTI FILE LU - include header saja  
include __DIR__ . '/../../templates/header.php';

$db = (new Database())->getConnection();

// ✅ PERSIS SEPERTI FILE LU - Handle void transaction
if (isset($_GET['void'])) {
    $id_penjualan = (int)$_GET['void'];
    
    try {
        $db->beginTransaction();
        
        // 1. Get transaction details untuk restore stok
        $stmt = $db->prepare("
            SELECT d.id_barang, d.qty, b.nama_barang 
            FROM detail_penjualan d 
            JOIN barang b ON d.id_barang = b.id_barang
            WHERE d.id_penjualan = ?
        ");
        $stmt->execute([$id_penjualan]);
        $details = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        // 2. Restore stok barang
        foreach ($details as $item) {
            $stmt = $db->prepare("
                UPDATE barang 
                SET stok = stok + ? 
                WHERE id_barang = ?
            ");
            $stmt->execute([$item['qty'], $item['id_barang']]);
        }
        
        // 3. Update status transaksi jadi 'batal' (jangan delete!)
        $stmt = $db->prepare("
            UPDATE penjualan 
            SET status = 'batal', 
                updated_at = NOW() 
            WHERE id_penjualan = ?
        ");
        $stmt->execute([$id_penjualan]);
        
        $db->commit();
        
        // ✅ LOG ACTIVITY - Void transaksi berhasil
        $items_count = count($details);
        Functions::logActivity(
            "Membatalkan transaksi: {$details[0]['nama_barang']} dan " . ($items_count - 1) . " item lainnya (Stok dikembalikan)", 
            'delete', 
            'penjualan'
        );
        
        Functions::redirect('history.php', 'Transaksi berhasil dibatalkan! Stok telah dikembalikan.', 'success');
        
    } catch(PDOException $e) {
        $db->rollBack();
        
        // ✅ LOG ACTIVITY - Void transaksi gagal
        Functions::logActivity(
            "Gagal membatalkan transaksi: " . $e->getMessage(), 
            'system', 
            'penjualan'
        );
        
        Functions::redirect('history.php', 'Gagal membatalkan transaksi: ' . $e->getMessage(), 'error');
    }
}

// ✅ PERSIS SEPERTI FILE LU - Get filter parameters
$start_date = $_GET['start_date'] ?? date('Y-m-01');
$end_date = $_GET['end_date'] ?? date('Y-m-t');
$status = $_GET['status'] ?? 'all';

// ✅ YANG GUE TAMBAHIN: Pagination parameters
$page = isset($_GET['page']) ? max(1, (int)$_GET['page']) : 1;
$per_page = isset($_GET['per_page']) ? (int)$_GET['per_page'] : 25;
$allowed_per_page = [10, 25, 50, 100, 250, 500];
if (!in_array($per_page, $allowed_per_page)) {
    $per_page = 25;
}
$offset = ($page - 1) * $per_page;

// ✅ PERSIS SEPERTI FILE LU - Build query (TANPA PAGINATION DULU)
$query = "
    SELECT p.*, u.nama_user, m.nama_metode 
    FROM penjualan p 
    LEFT JOIN user u ON p.id_user = u.id_user 
    LEFT JOIN metode_bayar m ON p.id_metode_bayar = m.id_metode 
    WHERE DATE(p.tanggal_penjualan) BETWEEN ? AND ?
";

$params = [$start_date, $end_date];

if ($status !== 'all') {
    $query .= " AND p.status = ?";
    $params[] = $status;
}

$query .= " ORDER BY p.tanggal_penjualan DESC";

try {
    // ✅ YANG GUE TAMBAHIN: Count total records
    $count_query = "SELECT COUNT(*) as total FROM penjualan p WHERE DATE(p.tanggal_penjualan) BETWEEN ? AND ?";
    $count_params = [$start_date, $end_date];
    
    if ($status !== 'all') {
        $count_query .= " AND p.status = ?";
        $count_params[] = $status;
    }
    
    $count_stmt = $db->prepare($count_query);
    $count_stmt->execute($count_params);
    $total_records = $count_stmt->fetch(PDO::FETCH_ASSOC)['total'];
    $total_pages = ceil($total_records / $per_page);
    
    // ✅ YANG GUE TAMBAHIN: Add pagination to query (PAKAI CONCATENATION)
    $query .= " LIMIT $per_page OFFSET $offset";
    
    // ✅ PERSIS SEPERTI FILE LU - Execute query
    $stmt = $db->prepare($query);
    $stmt->execute($params);
    $transactions = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
} catch(PDOException $e) {
    $transactions = [];
    $total_records = 0;
    $total_pages = 0;
    error_log("Error fetching transactions: " . $e->getMessage());
}
?>

<!-- ✅ PERSIS SEPERTI FILE LU - HTML Structure -->
<div class="container-fluid">
    <div class="row">
        <div class="col-12">
            <h2 class="mb-4">
                <i class="bi bi-clock-history"></i> History Transaksi
            </h2>
        </div>
    </div>

    <!-- Filter Section -->
    <div class="card mb-4">
        <div class="card-header">
            <h5 class="card-title mb-0">
                <i class="bi bi-funnel"></i> Filter Transaksi
            </h5>
        </div>
        <div class="card-body">
            <form method="GET" action="">
                <div class="row g-3">
                    <div class="col-md-3">
                        <label for="start_date" class="form-label">Tanggal Mulai</label>
                        <input type="date" class="form-control" id="start_date" name="start_date" value="<?= $start_date ?>">
                    </div>
                    <div class="col-md-3">
                        <label for="end_date" class="form-label">Tanggal Akhir</label>
                        <input type="date" class="form-control" id="end_date" name="end_date" value="<?= $end_date ?>">
                    </div>
                    <div class="col-md-3">
                        <label for="status" class="form-label">Status</label>
                        <select class="form-select" id="status" name="status">
                            <option value="all" <?= $status === 'all' ? 'selected' : '' ?>>Semua Status</option>
                            <option value="selesai" <?= $status === 'selesai' ? 'selected' : '' ?>>Selesai</option>
                            <option value="batal" <?= $status === 'batal' ? 'selected' : '' ?>>Dibatalkan</option>
                        </select>
                    </div>
                    <!-- ✅ YANG GUE TAMBAHIN: Dropdown items per page -->
                    <div class="col-md-3">
                        <label for="per_page" class="form-label">Items per Page</label>
                        <select class="form-select" id="per_page" name="per_page">
                            <?php foreach ($allowed_per_page as $value): ?>
                                <option value="<?= $value ?>" <?= $per_page == $value ? 'selected' : '' ?>>
                                    <?= $value ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-12">
                        <button type="submit" class="btn btn-primary">
                            <i class="bi bi-filter"></i> Terapkan Filter
                        </button>
                    </div>
                </div>
            </form>
        </div>
    </div>

    <!-- Transactions Table -->
    <div class="card">
        <div class="card-header d-flex justify-content-between align-items-center">
            <h5 class="card-title mb-0">
                <i class="bi bi-list"></i> Daftar Transaksi
            </h5>
            <div>
                <span class="badge bg-info"><?= count($transactions) ?> Transaksi</span>
                <?php if (!empty($transactions)): ?>
                    <span class="badge bg-success ms-2">
                        Total: <?= Functions::formatRupiah(array_sum(array_column($transactions, 'total_harga'))) ?>
                    </span>
                <?php endif; ?>
                <!-- ✅ YANG GUE TAMBAHIN: Pagination info -->
                <?php if ($total_pages > 1): ?>
                    <span class="badge bg-secondary ms-2">Halaman <?= $page ?> dari <?= $total_pages ?></span>
                <?php endif; ?>
            </div>
        </div>
        <div class="card-body">
            <?php if (empty($transactions)): ?>
                <div class="text-center py-4">
                    <i class="bi bi-receipt display-1 text-muted"></i>
                    <h5 class="text-muted">Tidak ada transaksi</h5>
                    <p class="text-muted">Tidak ada data transaksi untuk periode yang dipilih</p>
                </div>
            <?php else: ?>
                <div class="table-responsive">
                    <table class="table table-striped table-hover">
                        <thead class="table-dark">
                            <tr>
                                <th>#</th>
                                <th>No. Faktur</th>
                                <th>Tanggal</th>
                                <th>Kasir</th>
                                <th>Total</th>
                                <th>Metode</th>
                                <th>Status</th>
                                <th>Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($transactions as $index => $t): ?>
                            <tr>
                                <td><?= $offset + $index + 1 ?></td>
                                <td>
                                    <span class="badge bg-secondary"><?= $t['no_faktur'] ?></span>
                                </td>
                                <td><?= Functions::formatDateTime($t['tanggal_penjualan']) ?></td>
                                <td><?= $t['nama_user'] ?></td>
                                <td class="fw-bold <?= $t['status'] == 'batal' ? 'text-decoration-line-through text-muted' : 'text-success' ?>">
                                    <?= Functions::formatRupiah($t['total_harga']) ?>
                                </td>
                                <td>
                                    <span class="badge bg-info"><?= $t['nama_metode'] ?></span>
                                </td>
                                <td>
                                    <?= Functions::getStatusBadge($t['status']) ?>
                                </td>
                                <td>
                                    <div class="btn-group btn-group-sm">
                                        <a href="detail.php?id=<?= $t['id_penjualan'] ?>" class="btn btn-outline-info">
                                            <i class="bi bi-eye"></i> Detail
                                        </a>
                                        <a href="cetak.php?id=<?= $t['id_penjualan'] ?>" target="_blank" class="btn btn-outline-primary">
                                            <i class="bi bi-receipt"></i> Struk
                                        </a>
                                        <?php if ($t['status'] == 'selesai' && $_SESSION['level'] == 'admin'): ?>
                                        <a href="history.php?void=<?= $t['id_penjualan'] ?>" 
                                        class="btn btn-outline-danger"
                                        onclick="return confirm('Yakin batalkan transaksi <?= $t['no_faktur'] ?>? Stok akan dikembalikan.')">
                                            <i class="bi bi-x-circle"></i> Batalkan
                                        </a>
                                        <?php endif; ?>
                                    </div>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>

                <!-- ✅ PAGINATION YANG LEBIH SMART -->
<?php if ($total_pages > 1): ?>
<nav aria-label="Page navigation" class="mt-4">
    <ul class="pagination justify-content-center">
        <!-- First Page -->
        <li class="page-item <?= $page <= 1 ? 'disabled' : '' ?>">
            <a class="page-link" href="?<?= http_build_query(array_merge($_GET, ['page' => 1])) ?>">
                <i class="bi bi-chevron-double-left"></i>
            </a>
        </li>
        
        <!-- Previous Page -->
        <li class="page-item <?= $page <= 1 ? 'disabled' : '' ?>">
            <a class="page-link" href="?<?= http_build_query(array_merge($_GET, ['page' => $page - 1])) ?>">
                <i class="bi bi-chevron-left"></i>
            </a>
        </li>
        
        <!-- Smart Page Numbers - MAX 7 Pages -->
        <?php
        $start_page = max(1, $page - 3);
        $end_page = min($total_pages, $page + 3);
        
        // Adjust if near start
        if ($start_page == 1) {
            $end_page = min($total_pages, 7);
        }
        
        // Adjust if near end  
        if ($end_page == $total_pages) {
            $start_page = max(1, $total_pages - 6);
        }
        
        for ($i = $start_page; $i <= $end_page; $i++): 
        ?>
            <li class="page-item <?= $i == $page ? 'active' : '' ?>">
                <a class="page-link" href="?<?= http_build_query(array_merge($_GET, ['page' => $i])) ?>">
                    <?= $i ?>
                </a>
            </li>
        <?php endfor; ?>
        
        <!-- Next Page -->
        <li class="page-item <?= $page >= $total_pages ? 'disabled' : '' ?>">
            <a class="page-link" href="?<?= http_build_query(array_merge($_GET, ['page' => $page + 1])) ?>">
                <i class="bi bi-chevron-right"></i>
            </a>
        </li>
        
        <!-- Last Page -->
        <li class="page-item <?= $page >= $total_pages ? 'disabled' : '' ?>">
            <a class="page-link" href="?<?= http_build_query(array_merge($_GET, ['page' => $total_pages])) ?>">
                <i class="bi bi-chevron-double-right"></i>
            </a>
        </li>
    </ul>
    
    <!-- Page Info -->
    <div class="text-center mt-2">
        <small class="text-muted">
            Halaman <?= $page ?> dari <?= $total_pages ?> 
            | Total <?= number_format($total_records) ?> transaksi
        </small>
    </div>
</nav>
<?php endif; ?>

                <!-- Summary -->
                <div class="row mt-4">
                    <div class="col-md-4">
                        <div class="card bg-success text-white">
                            <div class="card-body text-center py-3">
                                <h4><?= count(array_filter($transactions, function($t) { return $t['status'] == 'selesai'; })) ?></h4>
                                <small>Transaksi Selesai</small>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="card bg-danger text-white">
                            <div class="card-body text-center py-3">
                                <h4><?= count(array_filter($transactions, function($t) { return $t['status'] == 'batal'; })) ?></h4>
                                <small>Transaksi Dibatalkan</small>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="card bg-info text-white">
                            <div class="card-body text-center py-3">
                                <h4><?= Functions::formatRupiah(array_sum(array_column(array_filter($transactions, function($t) { return $t['status'] == 'selesai'; }), 'total_harga'))) ?></h4>
                                <small>Total Penjualan</small>
                            </div>
                        </div>
                    </div>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<?php 
// ✅ PERSIS SEPERTI FILE LU - Include footer
include __DIR__ . '/../../templates/footer.php'; 
?>