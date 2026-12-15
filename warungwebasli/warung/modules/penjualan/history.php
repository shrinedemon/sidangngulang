<?php
// ✅ Session start
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// ✅ ACCESS CONTROL - Blokir gudang & cek login
if (!isset($_SESSION['level']) || $_SESSION['level'] == 'gudang') {
    // ✅ GANTI DENGAN JAVASCRIPT REDIRECT
    echo '<script>alert("Akses ditolak!"); window.location.href = "login.php";</script>';
    exit();
}

// ✅ Include header  
include __DIR__ . '/../../templates/header.php';

$db = (new Database())->getConnection();

// ✅ Handle void transaction (HANYA ADMIN)
if (isset($_GET['void'])) {
    // Cek level user untuk void action
    if ($_SESSION['level'] != 'admin') {
        // ✅ GANTI DENGAN JAVASCRIPT REDIRECT
        echo '<script>alert("Akses ditolak! Hanya admin yang bisa membatalkan transaksi."); window.location.href = "history.php";</script>';
        exit();
    }
    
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
        
        // ✅ GANTI DENGAN JAVASCRIPT REDIRECT
        echo '<script>alert("Transaksi berhasil dibatalkan! Stok telah dikembalikan."); window.location.href = "history.php";</script>';
        exit();
        
    } catch(PDOException $e) {
        $db->rollBack();
        
        // ✅ LOG ACTIVITY - Void transaksi gagal
        Functions::logActivity(
            "Gagal membatalkan transaksi: " . $e->getMessage(), 
            'system', 
            'penjualan'
        );
        
        // ✅ GANTI DENGAN JAVASCRIPT REDIRECT
        echo '<script>alert("Gagal membatalkan transaksi: ' . $e->getMessage() . '"); window.location.href = "history.php";</script>';
        exit();
    }
}

// ✅ PERBAIKAN: Gunakan user_id saja (yang sudah ada di auth.php)
$current_user_id = $_SESSION['user_id'] ?? 0;
$user_level = $_SESSION['level'] ?? '';

// ✅ Get filter parameters - FLEKSIBEL BERDASARKAN LEVEL
$today = date('Y-m-d');
$start_date = $_GET['start_date'] ?? $today;
$end_date = $_GET['end_date'] ?? $today;
$status = $_GET['status'] ?? 'all';
$kasir_filter = $_GET['kasir'] ?? 'all';

// ✅ KASIR: Force tanggal hari ini & hanya transaksi sendiri
if ($user_level == 'kasir') {
    $start_date = $today;
    $end_date = $today;
    $disable_date_filter = true;
    $disable_kasir_filter = true;
} else {
    $disable_date_filter = false;
    $disable_kasir_filter = false;
}

// ✅ Pagination parameters
$page = isset($_GET['page']) ? max(1, (int)$_GET['page']) : 1;
$per_page = isset($_GET['per_page']) ? (int)$_GET['per_page'] : 25;
$allowed_per_page = [10, 25, 50, 100, 250, 500];
if (!in_array($per_page, $allowed_per_page)) {
    $per_page = 25;
}
$offset = ($page - 1) * $per_page;

// ✅ Build query dengan filter berdasarkan level user
$query = "
    SELECT p.*, u.nama_user, m.nama_metode 
    FROM penjualan p 
    LEFT JOIN user u ON p.id_user = u.id_user 
    LEFT JOIN metode_bayar m ON p.id_metode_bayar = m.id_metode 
    WHERE DATE(p.tanggal_penjualan) BETWEEN ? AND ?
";

$params = [$start_date, $end_date];

// ✅ KASIR: Hanya bisa lihat transaksi milik sendiri
if ($user_level == 'kasir') {
    $query .= " AND p.id_user = ?";
    $params[] = $current_user_id;
}

// ✅ ADMIN: Filter berdasarkan kasir tertentu
if ($user_level == 'admin' && $kasir_filter !== 'all') {
    $query .= " AND p.id_user = ?";
    $params[] = $kasir_filter;
}

if ($status !== 'all') {
    $query .= " AND p.status = ?";
    $params[] = $status;
}

$query .= " ORDER BY p.tanggal_penjualan DESC";

// ✅ Get daftar kasir untuk filter (admin only)
$kasir_list = [];
if ($user_level == 'admin') {
    try {
        $stmt = $db->prepare("SELECT id_user, nama_user FROM user WHERE level = 'kasir' AND is_aktif = 1 ORDER BY nama_user");
        $stmt->execute();
        $kasir_list = $stmt->fetchAll(PDO::FETCH_ASSOC);
    } catch(PDOException $e) {
        error_log("Error fetching kasir list: " . $e->getMessage());
    }
}

try {
    // ✅ Count total records dengan filter yang sama
    $count_query = "SELECT COUNT(*) as total FROM penjualan p WHERE DATE(p.tanggal_penjualan) BETWEEN ? AND ?";
    $count_params = [$start_date, $end_date];
    
    if ($user_level == 'kasir') {
        $count_query .= " AND p.id_user = ?";
        $count_params[] = $current_user_id;
    }
    
    if ($user_level == 'admin' && $kasir_filter !== 'all') {
        $count_query .= " AND p.id_user = ?";
        $count_params[] = $kasir_filter;
    }
    
    if ($status !== 'all') {
        $count_query .= " AND p.status = ?";
        $count_params[] = $status;
    }
    
    $count_stmt = $db->prepare($count_query);
    $count_stmt->execute($count_params);
    $total_records = $count_stmt->fetch(PDO::FETCH_ASSOC)['total'];
    $total_pages = ceil($total_records / $per_page);
    
    // ✅ Add pagination to query
    $query .= " LIMIT $per_page OFFSET $offset";
    
    // ✅ Execute query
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

<!-- ✅ CSS Responsive -->
<style>
/* Desktop Table */
.desktop-table {
    display: table;
}

/* Mobile Cards */
.mobile-cards {
    display: none;
}

/* Filter Section Responsive */
.filter-card .row {
    align-items: end;
}

.filter-mobile-toggle {
    display: none;
}

.filter-mobile-content {
    display: block;
}

/* Responsive Breakpoint */
@media (max-width: 768px) {
    .desktop-table {
        display: none !important;
    }
    
    .mobile-cards {
        display: block;
    }
    
    .transaction-card {
        border: 1px solid #dee2e6;
        border-radius: 0.375rem;
        margin-bottom: 1rem;
        background: white;
        box-shadow: 0 0.125rem 0.25rem rgba(0, 0, 0, 0.075);
    }
    
    .transaction-card .card-header {
        background: #f8f9fa;
        border-bottom: 1px solid #dee2e6;
        padding: 0.75rem 1rem;
        font-weight: 600;
    }
    
    .transaction-card .card-body {
        padding: 1rem;
    }
    
    .transaction-row {
        display: flex;
        justify-content: between;
        margin-bottom: 0.5rem;
        padding: 0.25rem 0;
        border-bottom: 1px solid #f8f9fa;
    }
    
    .transaction-label {
        font-weight: 600;
        min-width: 100px;
        color: #6c757d;
    }
    
    .transaction-value {
        flex: 1;
    }
    
    .mobile-actions {
        display: flex;
        gap: 0.5rem;
        margin-top: 1rem;
        flex-wrap: wrap;
    }
    
    .mobile-actions .btn {
        flex: 1;
        min-width: 120px;
        font-size: 0.875rem;
    }
    
    /* Mobile Filter Styles */
    .filter-mobile-toggle {
        display: block;
        width: 100%;
        margin-bottom: 1rem;
    }
    
    .filter-mobile-content {
        display: none;
    }
    
    .filter-mobile-content.show {
        display: block;
    }
    
    .filter-card .card-body {
        padding: 1rem;
    }
    
    .filter-card .row {
        margin-bottom: 0.5rem;
    }
    
    .filter-card .col-md-3 {
        margin-bottom: 1rem;
    }
    
    .filter-actions {
        display: flex;
        gap: 0.5rem;
        margin-top: 1rem;
    }
    
    .filter-actions .btn {
        flex: 1;
    }
}

/* Quick Date Filter Styles */
.quick-date-filter {
    display: flex;
    gap: 0.5rem;
    flex-wrap: wrap;
    margin-bottom: 1rem;
}

.quick-date-btn {
    font-size: 0.875rem;
    padding: 0.375rem 0.75rem;
}

@media (max-width: 768px) {
    .quick-date-filter {
        justify-content: space-between;
    }
    
    .quick-date-btn {
        flex: 1;
        min-width: calc(33.333% - 0.5rem);
        font-size: 0.8rem;
        padding: 0.5rem 0.25rem;
    }
}
</style>

<script>
// ✅ JavaScript untuk mobile filter toggle dan quick date
document.addEventListener('DOMContentLoaded', function() {
    // Mobile filter toggle
    const filterToggle = document.getElementById('filterToggle');
    const filterContent = document.getElementById('filterContent');
    
    if (filterToggle && filterContent) {
        filterToggle.addEventListener('click', function() {
            filterContent.classList.toggle('show');
        });
    }
    
    // Quick date filter
    const quickDateButtons = document.querySelectorAll('.quick-date-btn');
    quickDateButtons.forEach(button => {
        button.addEventListener('click', function() {
            const days = this.getAttribute('data-days');
            setQuickDateFilter(days);
        });
    });
});

function setQuickDateFilter(days) {
    const today = new Date();
    const startDate = new Date();
    
    if (days === 'today') {
        startDate.setDate(today.getDate());
    } else if (days === 'yesterday') {
        startDate.setDate(today.getDate() - 1);
    } else {
        startDate.setDate(today.getDate() - parseInt(days));
    }
    
    document.getElementById('start_date').value = startDate.toISOString().split('T')[0];
    document.getElementById('end_date').value = today.toISOString().split('T')[0];
    
    // Auto submit form
    document.getElementById('filterForm').submit();
}
</script>

<!-- ✅ HTML Structure -->
<div class="container-fluid">
    <div class="row">
        <div class="col-12">
            <h2 class="mb-4">
                <i class="bi bi-clock-history"></i> History Transaksi
                <small class="text-muted">
                    - <?= $user_level == 'kasir' ? 'Hari Ini' : 'Periode ' . Functions::formatDate($start_date) . ' - ' . Functions::formatDate($end_date) ?>
                </small>
            </h2>
        </div>
    </div>

    <!-- Quick Date Filter -->
    <?php if ($user_level != 'kasir'): ?>
    <div class="quick-date-filter">
        <small class="w-100 text-muted mb-2">Filter Cepat:</small>
        <button type="button" class="btn btn-outline-primary btn-sm quick-date-btn" data-days="today">Hari Ini</button>
        <button type="button" class="btn btn-outline-secondary btn-sm quick-date-btn" data-days="yesterday">Kemarin</button>
        <button type="button" class="btn btn-outline-info btn-sm quick-date-btn" data-days="7">7 Hari</button>
        <button type="button" class="btn btn-outline-warning btn-sm quick-date-btn" data-days="30">30 Hari</button>
        <button type="button" class="btn btn-outline-success btn-sm quick-date-btn" data-days="90">3 Bulan</button>
    </div>
    <?php endif; ?>

    <!-- Filter Section -->
    <div class="card mb-4 filter-card">
        <div class="card-header">
            <h5 class="card-title mb-0">
                <i class="bi bi-funnel"></i> Filter Transaksi
                <?php if ($user_level == 'kasir'): ?>
                    <span class="badge bg-warning ms-2">Mode Kasir: Hanya Transaksi Hari Ini</span>
                <?php else: ?>
                    <span class="badge bg-info ms-2">Mode Admin: Akses Penuh</span>
                <?php endif; ?>
            </h5>
        </div>
        <div class="card-body">
            <!-- Mobile Filter Toggle -->
            <button type="button" class="btn btn-outline-secondary d-md-none filter-mobile-toggle" id="filterToggle">
                <i class="bi bi-funnel"></i> Tampilkan Filter
            </button>
            
            <form method="GET" action="" id="filterForm" class="filter-mobile-content">
                <div class="row g-3">
                    <!-- Date Range -->
                    <div class="col-md-3">
                        <label for="start_date" class="form-label">Tanggal Mulai</label>
                        <input type="date" class="form-control" id="start_date" name="start_date" 
                               value="<?= $start_date ?>" <?= $disable_date_filter ? 'disabled' : '' ?>>
                        <?php if ($user_level == 'kasir'): ?>
                            <small class="text-muted">Kasir hanya bisa lihat transaksi hari ini</small>
                        <?php endif; ?>
                    </div>
                    <div class="col-md-3">
                        <label for="end_date" class="form-label">Tanggal Akhir</label>
                        <input type="date" class="form-control" id="end_date" name="end_date" 
                               value="<?= $end_date ?>" <?= $disable_date_filter ? 'disabled' : '' ?>>
                    </div>
                    
                    <!-- Status Filter -->
                    <div class="col-md-2">
                        <label for="status" class="form-label">Status</label>
                        <select class="form-select" id="status" name="status">
                            <option value="all" <?= $status === 'all' ? 'selected' : '' ?>>Semua Status</option>
                            <option value="selesai" <?= $status === 'selesai' ? 'selected' : '' ?>>Selesai</option>
                            <option value="batal" <?= $status === 'batal' ? 'selected' : '' ?>>Dibatalkan</option>
                        </select>
                    </div>
                    
                    <!-- Kasir Filter (Admin Only) -->
                    <?php if ($user_level == 'admin'): ?>
                    <div class="col-md-2">
                        <label for="kasir" class="form-label">Kasir</label>
                        <select class="form-select" id="kasir" name="kasir">
                            <option value="all" <?= $kasir_filter === 'all' ? 'selected' : '' ?>>Semua Kasir</option>
                            <?php foreach ($kasir_list as $kasir): ?>
                                <option value="<?= $kasir['id_user'] ?>" <?= $kasir_filter == $kasir['id_user'] ? 'selected' : '' ?>>
                                    <?= $kasir['nama_user'] ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <?php endif; ?>
                    
                    <!-- Items Per Page -->
                    <div class="col-md-2">
                        <label for="per_page" class="form-label">Items per Page</label>
                        <select class="form-select" id="per_page" name="per_page">
                            <?php foreach ($allowed_per_page as $value): ?>
                                <option value="<?= $value ?>" <?= $per_page == $value ? 'selected' : '' ?>>
                                    <?= $value ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    
                    <!-- Filter Actions -->
                    <div class="col-md-12">
                        <div class="filter-actions">
                            <button type="submit" class="btn btn-primary">
                                <i class="bi bi-filter"></i> Terapkan Filter
                            </button>
                            <a href="history.php" class="btn btn-outline-secondary">
                                <i class="bi bi-arrow-clockwise"></i> Reset
                            </a>
                        </div>
                    </div>
                </div>
            </form>
        </div>
    </div>

    <!-- Transactions Section -->
    <div class="card">
        <div class="card-header d-flex justify-content-between align-items-center">
            <h5 class="card-title mb-0">
                <i class="bi bi-list"></i> Daftar Transaksi
                <small class="text-muted">
                    <?php if ($user_level == 'kasir'): ?>
                        (Hanya transaksi hari ini: <?= date('d/m/Y') ?>)
                    <?php else: ?>
                        (Periode: <?= Functions::formatDate($start_date) ?> - <?= Functions::formatDate($end_date) ?>)
                    <?php endif; ?>
                </small>
                <?php if ($user_level == 'kasir'): ?>
                    <small class="text-muted d-block mt-1">(Hanya transaksi milik Anda)</small>
                <?php endif; ?>
            </h5>
            <div>
                <span class="badge bg-info"><?= count($transactions) ?> Transaksi</span>
                <?php if (!empty($transactions)): ?>
                    <span class="badge bg-success ms-2">
                        Total: <?= Functions::formatRupiah(array_sum(array_column($transactions, 'total_harga'))) ?>
                    </span>
                <?php endif; ?>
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
                    <p class="text-muted">
                        Tidak ada transaksi untuk periode yang dipilih.
                        <?php if ($user_level == 'kasir'): ?>
                            <br>Transaksi Anda akan muncul di sini setelah melakukan penjualan.
                        <?php endif; ?>
                    </p>
                </div>
            <?php else: ?>
                
                <!-- ✅ DESKTOP TABLE (Tampil di layar besar) -->
                <div class="desktop-table table-responsive">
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
                                        <?php if ($t['status'] == 'selesai' && $user_level == 'admin'): ?>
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

                <!-- ✅ MOBILE CARDS (Tampil di HP) -->
                <div class="mobile-cards">
                    <?php foreach ($transactions as $index => $t): ?>
                    <div class="transaction-card">
                        <div class="card-header d-flex justify-content-between align-items-center">
                            <span>#<?= $offset + $index + 1 ?> - <?= $t['no_faktur'] ?></span>
                            <?= Functions::getStatusBadge($t['status']) ?>
                        </div>
                        <div class="card-body">
                            <div class="transaction-row">
                                <div class="transaction-label">Tanggal</div>
                                <div class="transaction-value"><?= Functions::formatDateTime($t['tanggal_penjualan']) ?></div>
                            </div>
                            <div class="transaction-row">
                                <div class="transaction-label">Kasir</div>
                                <div class="transaction-value"><?= $t['nama_user'] ?></div>
                            </div>
                            <div class="transaction-row">
                                <div class="transaction-label">Total</div>
                                <div class="transaction-value fw-bold <?= $t['status'] == 'batal' ? 'text-decoration-line-through text-muted' : 'text-success' ?>">
                                    <?= Functions::formatRupiah($t['total_harga']) ?>
                                </div>
                            </div>
                            <div class="transaction-row">
                                <div class="transaction-label">Metode</div>
                                <div class="transaction-value">
                                    <span class="badge bg-info"><?= $t['nama_metode'] ?></span>
                                </div>
                            </div>
                            
                            <div class="mobile-actions">
                                <a href="detail.php?id=<?= $t['id_penjualan'] ?>" class="btn btn-outline-info btn-sm">
                                    <i class="bi bi-eye"></i> Detail
                                </a>
                                <a href="cetak.php?id=<?= $t['id_penjualan'] ?>" target="_blank" class="btn btn-outline-primary btn-sm">
                                    <i class="bi bi-receipt"></i> Struk
                                </a>
                                <?php if ($t['status'] == 'selesai' && $user_level == 'admin'): ?>
                                <a href="history.php?void=<?= $t['id_penjualan'] ?>" 
                                class="btn btn-outline-danger btn-sm"
                                onclick="return confirm('Yakin batalkan transaksi <?= $t['no_faktur'] ?>? Stok akan dikembalikan.')">
                                    <i class="bi bi-x-circle"></i> Batalkan
                                </a>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>

                <!-- ✅ PAGINATION -->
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
// ✅ Include footer
include __DIR__ . '/../../templates/footer.php'; 
?>