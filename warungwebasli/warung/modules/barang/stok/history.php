<?php
// file: modules/barang/stok/history.php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/../../../config/database.php';
require_once __DIR__ . '/../../../config/constants.php';
require_once __DIR__ . '/../../../includes/auth.php';
require_once __DIR__ . '/../../../includes/security.php';
require_once __DIR__ . '/../../../includes/functions.php';

$auth = new Auth();

if (!$auth->checkAuth()) {
    Functions::redirect('../../../modules/auth/login.php');
    exit();
}

// Only admin, gudang, and kasir can access
if (!in_array($_SESSION['level'], ['admin', 'gudang', 'kasir'])) {
    Functions::redirect('../../../index.php', 'Akses ditolak!', 'error');
}

$db = (new Database())->getConnection();

// Get parameters for filtering
$start_date = $_GET['start_date'] ?? date('Y-m-01');
$end_date = $_GET['end_date'] ?? date('Y-m-d');
$id_barang = $_GET['id_barang'] ?? '';
$jenis = $_GET['jenis'] ?? '';

// Validate dates
if (!strtotime($start_date)) $start_date = date('Y-m-01');
if (!strtotime($end_date)) $end_date = date('Y-m-d');

// Build query
$whereConditions = ["ls.created_at BETWEEN ? AND ?"];
$params = [$start_date . ' 00:00:00', $end_date . ' 23:59:59'];

if (!empty($id_barang)) {
    $whereConditions[] = "ls.id_barang = ?";
    $params[] = $id_barang;
}

if (!empty($jenis)) {
    $whereConditions[] = "ls.jenis = ?";
    $params[] = $jenis;
}

$whereClause = implode(" AND ", $whereConditions);

// Get total records for pagination
try {
    $countStmt = $db->prepare("
        SELECT COUNT(*) as total 
        FROM log_stok ls
        LEFT JOIN barang b ON ls.id_barang = b.id_barang
        WHERE $whereClause
    ");
    $countStmt->execute($params);
    $totalRecords = $countStmt->fetch(PDO::FETCH_ASSOC)['total'];
} catch(PDOException $e) {
    $totalRecords = 0;
}

// Pagination - 25 items per page
$perPage = 25;
$totalPages = ceil($totalRecords / $perPage);
$currentPage = isset($_GET['page']) ? max(1, (int)$_GET['page']) : 1;
$offset = ($currentPage - 1) * $perPage;

// Calculate showing range
$startItem = $offset + 1;
$endItem = min($offset + $perPage, $totalRecords);

// Get history data
try {
    $stmt = $db->prepare("
        SELECT 
            ls.*,
            b.kode_barang,
            b.nama_barang,
            u.nama_user
        FROM log_stok ls
        LEFT JOIN barang b ON ls.id_barang = b.id_barang
        LEFT JOIN user u ON ls.id_user = u.id_user
        WHERE $whereClause
        ORDER BY ls.created_at DESC
        LIMIT $perPage OFFSET $offset
    ");
    $stmt->execute($params);
    $history = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch(PDOException $e) {
    $history = [];
    $error = "Error mengambil data history: " . $e->getMessage();
}

// Get barang list for filter
try {
    $barangStmt = $db->query("SELECT id_barang, kode_barang, nama_barang FROM barang ORDER BY nama_barang");
    $barangList = $barangStmt->fetchAll(PDO::FETCH_ASSOC);
} catch(PDOException $e) {
    $barangList = [];
}

// Jenis options
$jenisOptions = [
    '' => 'Semua Jenis',
    'penjualan' => 'Penjualan',
    'restock' => 'Restock',
    'adjustment' => 'Adjustment',
    'retur' => 'Retur',
    'koreksi' => 'Koreksi'
];

$page_title = 'History Perubahan Stok - ' . SITE_NAME;
require_once __DIR__ . '/../../../templates/header.php';
?>

<div class="container-fluid py-3">
    <div class="row">
        <div class="col-12">
            <div class="card">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <h5 class="card-title mb-0">
                        <i class="bi bi-clock-history"></i> History Perubahan Stok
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
                    <!-- Filter Summary -->
                    <div class="row mb-3">
                        <div class="col-md-12">
                            <div class="alert alert-info py-2">
                                <small>
                                    <i class="bi bi-info-circle"></i> 
                                    Menampilkan data dari <strong><?= date('d/m/Y', strtotime($start_date)) ?></strong> 
                                    sampai <strong><?= date('d/m/Y', strtotime($end_date)) ?></strong>
                                    <?php if (!empty($id_barang)): ?>
                                        | Barang: <strong>
                                        <?php 
                                        $barangFound = array_filter($barangList, function($b) use ($id_barang) {
                                            return $b['id_barang'] == $id_barang;
                                        });
                                        if (!empty($barangFound)) {
                                            $barang = reset($barangFound);
                                            echo htmlspecialchars($barang['nama_barang']);
                                        }
                                        ?>
                                        </strong>
                                    <?php endif; ?>
                                    <?php if (!empty($jenis)): ?>
                                        | Jenis: <strong><?= $jenisOptions[$jenis] ?? '' ?></strong>
                                    <?php endif; ?>
                                    | Total: <strong><?= number_format($totalRecords) ?></strong> records
                                    | Showing: <strong><?= number_format($startItem) ?>-<?= number_format($endItem) ?></strong> of <strong><?= number_format($totalRecords) ?></strong>
                                    | <strong><?= $perPage ?></strong> per halaman
                                </small>
                            </div>
                        </div>
                    </div>

                    <?php if (isset($error)): ?>
                    <div class="alert alert-danger">
                        <?= $error ?>
                    </div>
                    <?php endif; ?>

                    <!-- History Table -->
                    <div class="table-responsive">
                        <table class="table table-striped table-bordered table-hover">
                            <thead class="table-dark">
                                <tr>
                                    <th width="150">Waktu</th>
                                    <th>Barang</th>
                                    <th width="100">Before</th>
                                    <th width="100">Difference</th>
                                    <th width="100">After</th>
                                    <th width="120">Jenis</th>
                                    <th>Keterangan</th>
                                    <th width="120">User</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (empty($history)): ?>
                                <tr>
                                    <td colspan="8" class="text-center text-muted py-4">
                                        <i class="bi bi-inbox display-4 d-block mb-2"></i>
                                        Tidak ada data history stok
                                    </td>
                                </tr>
                                <?php else: ?>
                                <?php foreach ($history as $row): ?>
                                <tr>
                                    <td>
                                        <small class="text-muted">
                                            <?= date('d/m/Y', strtotime($row['created_at'])) ?><br>
                                            <?= date('H:i', strtotime($row['created_at'])) ?>
                                        </small>
                                    </td>
                                    <td>
                                        <div>
                                            <strong><?= htmlspecialchars($row['kode_barang']) ?></strong><br>
                                            <small class="text-muted"><?= htmlspecialchars($row['nama_barang']) ?></small>
                                        </div>
                                    </td>
                                    <td class="text-center">
                                        <span class="badge bg-secondary"><?= number_format($row['stok_sebelum']) ?></span>
                                    </td>
                                    <td class="text-center">
                                        <?php 
                                        $selisih = $row['selisih'];
                                        $badge_class = $selisih > 0 ? 'bg-success' : ($selisih < 0 ? 'bg-danger' : 'bg-warning');
                                        $icon = $selisih > 0 ? 'bi-arrow-up' : ($selisih < 0 ? 'bi-arrow-down' : 'bi-dash');
                                        ?>
                                        <span class="badge <?= $badge_class ?>">
                                            <i class="bi <?= $icon ?>"></i>
                                            <?= $selisih > 0 ? '+' : '' ?><?= number_format($selisih) ?>
                                        </span>
                                    </td>
                                    <td class="text-center">
                                        <span class="badge bg-primary"><?= number_format($row['stok_sesudah']) ?></span>
                                    </td>
                                    <td>
                                        <?php 
                                        $jenis_badge = [
                                            'penjualan' => 'primary',
                                            'restock' => 'success',
                                            'adjustment' => 'warning',
                                            'retur' => 'info',
                                            'koreksi' => 'secondary'
                                        ];
                                        $badge_type = $jenis_badge[$row['jenis']] ?? 'secondary';
                                        ?>
                                        <span class="badge bg-<?= $badge_type ?>">
                                            <?= $jenisOptions[$row['jenis']] ?? $row['jenis'] ?>
                                        </span>
                                    </td>
                                    <td>
                                        <small><?= htmlspecialchars($row['keterangan'] ?? '-') ?></small>
                                        <?php if (!empty($row['id_referensi'])): ?>
                                            <br><small class="text-muted">Ref: #<?= $row['id_referensi'] ?></small>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <small class="text-muted"><?= htmlspecialchars($row['nama_user'] ?? 'System') ?></small>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>

                    <!-- Pagination -->
                    <?php if ($totalPages > 1): ?>
                    <nav aria-label="Page navigation">
                        <ul class="pagination justify-content-center">
                            <!-- Previous Page -->
                            <li class="page-item <?= $currentPage == 1 ? 'disabled' : '' ?>">
                                <a class="page-link" href="?<?= http_build_query(array_merge($_GET, ['page' => $currentPage - 1])) ?>">
                                    <i class="bi bi-chevron-left"></i> Previous
                                </a>
                            </li>
                            
                            <!-- Page Numbers -->
                            <?php 
                            $startPage = max(1, $currentPage - 2);
                            $endPage = min($totalPages, $currentPage + 2);
                            
                            // First page
                            if ($startPage > 1): ?>
                            <li class="page-item">
                                <a class="page-link" href="?<?= http_build_query(array_merge($_GET, ['page' => 1])) ?>">1</a>
                            </li>
                            <?php if ($startPage > 2): ?>
                            <li class="page-item disabled">
                                <span class="page-link">...</span>
                            </li>
                            <?php endif; ?>
                            <?php endif; ?>
                            
                            <!-- Middle pages -->
                            <?php for ($i = $startPage; $i <= $endPage; $i++): ?>
                                <li class="page-item <?= $i == $currentPage ? 'active' : '' ?>">
                                    <a class="page-link" href="?<?= http_build_query(array_merge($_GET, ['page' => $i])) ?>">
                                        <?= $i ?>
                                    </a>
                                </li>
                            <?php endfor; ?>
                            
                            <!-- Last page -->
                            <?php if ($endPage < $totalPages): ?>
                            <?php if ($endPage < $totalPages - 1): ?>
                            <li class="page-item disabled">
                                <span class="page-link">...</span>
                            </li>
                            <?php endif; ?>
                            <li class="page-item">
                                <a class="page-link" href="?<?= http_build_query(array_merge($_GET, ['page' => $totalPages])) ?>">
                                    <?= $totalPages ?>
                                </a>
                            </li>
                            <?php endif; ?>
                            
                            <!-- Next Page -->
                            <li class="page-item <?= $currentPage == $totalPages ? 'disabled' : '' ?>">
                                <a class="page-link" href="?<?= http_build_query(array_merge($_GET, ['page' => $currentPage + 1])) ?>">
                                    Next <i class="bi bi-chevron-right"></i>
                                </a>
                            </li>
                        </ul>
                    </nav>
                    
                    <!-- Page Info -->
                    <div class="text-center text-muted mt-2">
                        <small>
                            Halaman <strong><?= $currentPage ?></strong> dari <strong><?= $totalPages ?></strong>
                            | <strong><?= number_format($totalRecords) ?></strong> total records
                        </small>
                    </div>
                    <?php endif; ?>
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
                <h5 class="modal-title"><i class="bi bi-funnel"></i> Filter History Stok</h5>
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
                        <label class="form-label">Barang</label>
                        <select class="form-select" name="id_barang">
                            <option value="">Semua Barang</option>
                            <?php foreach ($barangList as $barang): ?>
                            <option value="<?= $barang['id_barang'] ?>" 
                                <?= ($id_barang == $barang['id_barang']) ? 'selected' : '' ?>>
                                <?= htmlspecialchars($barang['kode_barang']) ?> - <?= htmlspecialchars($barang['nama_barang']) ?>
                            </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    
                    <div class="mb-3">
                        <label class="form-label">Jenis Perubahan</label>
                        <select class="form-select" name="jenis">
                            <?php foreach ($jenisOptions as $value => $label): ?>
                            <option value="<?= $value ?>" 
                                <?= ($jenis == $value) ? 'selected' : '' ?>>
                                <?= $label ?>
                            </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>
                <div class="modal-footer">
                    <a href="history.php" class="btn btn-secondary">Reset</a>
                    <button type="submit" class="btn btn-primary">Terapkan Filter</button>
                </div>
            </form>
        </div>
    </div>
</div>

<?php
require_once __DIR__ . '/../../../templates/footer.php';
?>