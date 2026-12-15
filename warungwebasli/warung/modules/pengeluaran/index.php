<?php
// file: modules/pengeluaran/index.php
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

// Only admin can access pengeluaran
if ($_SESSION['level'] !== 'admin') {
    Functions::redirect('../../index.php', 'Akses ditolak!', 'error');
}

$db = (new Database())->getConnection();

// Get parameters for filtering
$start_date = $_GET['start_date'] ?? date('Y-m-01');
$end_date = $_GET['end_date'] ?? date('Y-m-d');
$jenis = $_GET['jenis'] ?? '';

// Validate dates
if (!strtotime($start_date)) $start_date = date('Y-m-01');
if (!strtotime($end_date)) $end_date = date('Y-m-d');

// Build query
$whereConditions = ["p.tanggal BETWEEN ? AND ?"];
$params = [$start_date, $end_date];

if (!empty($jenis)) {
    $whereConditions[] = "p.jenis = ?";
    $params[] = $jenis;
}

$whereClause = implode(" AND ", $whereConditions);

// Get total records and total amount for pagination
try {
    $countStmt = $db->prepare("
        SELECT COUNT(*) as total, COALESCE(SUM(p.jumlah), 0) as total_jumlah 
        FROM pengeluaran p
        WHERE $whereClause
    ");
    $countStmt->execute($params);
    $result = $countStmt->fetch(PDO::FETCH_ASSOC);
    $totalRecords = $result['total'];
    $totalAmount = $result['total_jumlah'];
} catch(PDOException $e) {
    $totalRecords = 0;
    $totalAmount = 0;
}

// Pagination
$perPage = 20;
$totalPages = ceil($totalRecords / $perPage);
$currentPage = isset($_GET['page']) ? max(1, (int)$_GET['page']) : 1;
$offset = ($currentPage - 1) * $perPage;

// Calculate showing range
$startItem = $offset + 1;
$endItem = min($offset + $perPage, $totalRecords);

// Get pengeluaran data
try {
    $stmt = $db->prepare("
        SELECT 
            p.*,
            u.nama_user
        FROM pengeluaran p
        LEFT JOIN user u ON p.id_user = u.id_user
        WHERE $whereClause
        ORDER BY p.tanggal DESC, p.created_at DESC
        LIMIT $perPage OFFSET $offset
    ");
    $stmt->execute($params);
    $pengeluaran = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch(PDOException $e) {
    $pengeluaran = [];
    $error = "Error mengambil data pengeluaran: " . $e->getMessage();
}

// Jenis options
$jenisOptions = [
    '' => 'Semua Jenis',
    'gaji' => 'Gaji Karyawan',
    'listrik' => 'Listrik',
    'air' => 'Air',
    'sewa' => 'Sewa',
    'sampah' => 'Sampah',
    'lainnya' => 'Lainnya'
];

// Get jenis colors for badges
$jenisColors = [
    'gaji' => 'primary',
    'listrik' => 'warning',
    'air' => 'info',
    'sewa' => 'secondary',
    'sampah' => 'dark',
    'lainnya' => 'success'
];

$page_title = 'Data Pengeluaran - ' . SITE_NAME;
require_once __DIR__ . '/../../templates/header.php';
?>

<div class="container-fluid py-3">
    <div class="row">
        <div class="col-12">
            <div class="card">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <h5 class="card-title mb-0">
                        <i class="bi bi-cash-stack"></i> Data Pengeluaran
                    </h5>
                    <div>
                        <button type="button" class="btn btn-outline-primary btn-sm" data-bs-toggle="modal" data-bs-target="#filterModal">
                            <i class="bi bi-funnel"></i> Filter
                        </button>
                        <a href="tambah.php" class="btn btn-success btn-sm">
                            <i class="bi bi-plus-circle"></i> Tambah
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
                                            <h6 class="card-title">Total Records</h6>
                                            <h3><?= number_format($totalRecords) ?></h3>
                                        </div>
                                        <div class="align-self-center">
                                            <i class="bi bi-receipt display-4 opacity-50"></i>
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
                                            <h6 class="card-title">Total Pengeluaran</h6>
                                            <h3>Rp <?= number_format($totalAmount, 0, ',', '.') ?></h3>
                                        </div>
                                        <div class="align-self-center">
                                            <i class="bi bi-cash-coin display-4 opacity-50"></i>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="card bg-info text-white">
                                <div class="card-body">
                                    <div class="d-flex justify-content-between">
                                        <div>
                                            <h6 class="card-title">Rata-rata/Hari</h6>
                                            <?php
                                            $days = max(1, (strtotime($end_date) - strtotime($start_date)) / (60 * 60 * 24) + 1);
                                            $avgPerDay = $totalAmount / $days;
                                            ?>
                                            <h3>Rp <?= number_format($avgPerDay, 0, ',', '.') ?></h3>
                                        </div>
                                        <div class="align-self-center">
                                            <i class="bi bi-graph-up display-4 opacity-50"></i>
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
                                    Menampilkan data dari <strong><?= date('d/m/Y', strtotime($start_date)) ?></strong> 
                                    sampai <strong><?= date('d/m/Y', strtotime($end_date)) ?></strong>
                                    <?php if (!empty($jenis)): ?>
                                        | Jenis: <strong><?= $jenisOptions[$jenis] ?? '' ?></strong>
                                    <?php endif; ?>
                                    | Total: <strong><?= number_format($totalRecords) ?></strong> records
                                    | Showing: <strong><?= number_format($startItem) ?>-<?= number_format($endItem) ?></strong>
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

                    <!-- Pengeluaran Table -->
                    <div class="table-responsive">
                        <table class="table table-striped table-bordered table-hover">
                            <thead class="table-dark">
                                <tr>
                                    <th width="120">Tanggal</th>
                                    <th width="120">Jenis</th>
                                    <th>Keterangan</th>
                                    <th width="150">Jumlah</th>
                                    <th width="120">User</th>
                                    <th width="100">Aksi</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (empty($pengeluaran)): ?>
                                <tr>
                                    <td colspan="6" class="text-center text-muted py-4">
                                        <i class="bi bi-inbox display-4 d-block mb-2"></i>
                                        Tidak ada data pengeluaran
                                        <br>
                                        <a href="tambah.php" class="btn btn-primary btn-sm mt-2">
                                            <i class="bi bi-plus-circle"></i> Tambah Pengeluaran Pertama
                                        </a>
                                    </td>
                                </tr>
                                <?php else: ?>
                                <?php foreach ($pengeluaran as $row): ?>
                                <tr>
                                    <td>
                                        <small class="text-muted">
                                            <?= date('d/m/Y', strtotime($row['tanggal'])) ?>
                                        </small>
                                    </td>
                                    <td>
                                        <span class="badge bg-<?= $jenisColors[$row['jenis']] ?? 'secondary' ?>">
                                            <?= $jenisOptions[$row['jenis']] ?? $row['jenis'] ?>
                                        </span>
                                    </td>
                                    <td>
                                        <?= htmlspecialchars($row['keterangan']) ?>
                                        <br>
                                        <small class="text-muted">
                                            Dibuat: <?= date('d/m/Y H:i', strtotime($row['created_at'])) ?>
                                        </small>
                                    </td>
                                    <td class="text-end">
                                        <strong class="text-danger">Rp <?= number_format($row['jumlah'], 0, ',', '.') ?></strong>
                                    </td>
                                    <td>
                                        <small class="text-muted"><?= htmlspecialchars($row['nama_user'] ?? 'System') ?></small>
                                    </td>
                                    <td>
                                        <div class="btn-group btn-group-sm">
                                            <a href="edit.php?id=<?= $row['id_pengeluaran'] ?>" class="btn btn-outline-primary" title="Edit">
                                                <i class="bi bi-pencil"></i>
                                            </a>
                                            <button type="button" class="btn btn-outline-danger btn-delete" 
                                                    data-id="<?= $row['id_pengeluaran'] ?>" 
                                                    data-desc="<?= htmlspecialchars($row['keterangan']) ?>"
                                                    title="Hapus">
                                                <i class="bi bi-trash"></i>
                                            </button>
                                        </div>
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
                <h5 class="modal-title"><i class="bi bi-funnel"></i> Filter Pengeluaran</h5>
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
                        <label class="form-label">Jenis Pengeluaran</label>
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
                    <a href="index.php" class="btn btn-secondary">Reset</a>
                    <button type="submit" class="btn btn-primary">Terapkan Filter</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Delete Confirmation Modal -->
<div class="modal fade" id="deleteModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title"><i class="bi bi-exclamation-triangle text-danger"></i> Konfirmasi Hapus</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <p>Apakah Anda yakin ingin menghapus pengeluaran:</p>
                <p><strong id="deleteDescription"></strong></p>
                <p class="text-danger"><small>Data yang dihapus tidak dapat dikembalikan!</small></p>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                <a href="#" id="deleteConfirm" class="btn btn-danger">Hapus</a>
            </div>
        </div>
    </div>
</div>

<script>
// Pure JavaScript - no jQuery needed
document.addEventListener('DOMContentLoaded', function() {
    const deleteButtons = document.querySelectorAll('.btn-delete');
    
    deleteButtons.forEach(button => {
        button.addEventListener('click', function() {
            const id = this.getAttribute('data-id');
            const desc = this.getAttribute('data-desc');
            
            document.getElementById('deleteDescription').textContent = desc;
            document.getElementById('deleteConfirm').href = 'hapus.php?id=' + id;
            
            // Show modal using Bootstrap 5
            const modal = new bootstrap.Modal(document.getElementById('deleteModal'));
            modal.show();
        });
    });
});
</script>
<?php
require_once __DIR__ . '/../../templates/footer.php';
?>