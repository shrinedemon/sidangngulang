<?php
// file: modules/titipan/history_bayar_titipan.php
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

// Only admin and gudang can access
if (!in_array($_SESSION['level'], ['admin', 'gudang'])) {
    Functions::redirect('../../index.php', 'Akses ditolak!', 'error');
}

$db = (new Database())->getConnection();

// Get parameters for filtering
$id_pemilik = $_GET['id_pemilik'] ?? '';
$start_date = $_GET['start_date'] ?? date('Y-m-01');
$end_date = $_GET['end_date'] ?? date('Y-m-d');

// Validate dates
if (!strtotime($start_date)) $start_date = date('Y-m-01');
if (!strtotime($end_date)) $end_date = date('Y-m-d');

// Build query
$whereConditions = ["pt.tanggal_pembayaran BETWEEN ? AND ?"];
$params = [$start_date, $end_date];

if (!empty($id_pemilik)) {
    $whereConditions[] = "pt.id_pemilik = ?";
    $params[] = $id_pemilik;
}

$whereClause = implode(" AND ", $whereConditions);

// Get total records for pagination
try {
    $countStmt = $db->prepare("
        SELECT COUNT(*) as total 
        FROM pembayaran_titipan pt
        LEFT JOIN pemilik_barang_titipan p ON pt.id_pemilik = p.id_pemilik
        WHERE $whereClause
    ");
    $countStmt->execute($params);
    $totalRecords = $countStmt->fetch(PDO::FETCH_ASSOC)['total'];
} catch(PDOException $e) {
    $totalRecords = 0;
}

// Pagination
$perPage = 20;
$totalPages = ceil($totalRecords / $perPage);
$currentPage = isset($_GET['page']) ? max(1, (int)$_GET['page']) : 1;
$offset = ($currentPage - 1) * $perPage;

// Get history data
try {
    $stmt = $db->prepare("
        SELECT 
            pt.*,
            p.nama_pemilik,
            p.no_telp,
            u.nama_user
        FROM pembayaran_titipan pt
        LEFT JOIN pemilik_barang_titipan p ON pt.id_pemilik = p.id_pemilik
        LEFT JOIN user u ON pt.id_user = u.id_user
        WHERE $whereClause
        ORDER BY pt.tanggal_pembayaran DESC, pt.created_at DESC
        LIMIT $perPage OFFSET $offset
    ");
    $stmt->execute($params);
    $history_data = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch(PDOException $e) {
    $history_data = [];
    $error = "Error mengambil data history: " . $e->getMessage();
}

// Get pemilik list for filter
try {
    $pemilikStmt = $db->query("SELECT id_pemilik, nama_pemilik FROM pemilik_barang_titipan WHERE is_aktif = 1 ORDER BY nama_pemilik");
    $pemilikList = $pemilikStmt->fetchAll(PDO::FETCH_ASSOC);
} catch(PDOException $e) {
    $pemilikList = [];
}

// Calculate totals
$total_dibayar = 0;
foreach ($history_data as $row) {
    $total_dibayar += $row['total_dibayar'];
}

$page_title = 'History Pembayaran Titipan - ' . SITE_NAME;
require_once __DIR__ . '/../../templates/header.php';
?>

<div class="container-fluid py-3">
    <div class="row">
        <div class="col-12">
            <div class="card">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <h5 class="card-title mb-0">
                        <i class="bi bi-clock-history"></i> History Pembayaran ke Pemilik
                    </h5>
                    <div>
                        <button type="button" class="btn btn-outline-primary btn-sm" data-bs-toggle="modal" data-bs-target="#filterModal">
                            <i class="bi bi-funnel"></i> Filter
                        </button>
                        <a href="bayar_titipan.php" class="btn btn-success btn-sm">
                            <i class="bi bi-cash-coin"></i> Bayar Baru
                        </a>
                    </div>
                </div>
                <div class="card-body">
                    <!-- Summary Card -->
                    <div class="row mb-4">
                        <div class="col-md-12">
                            <div class="card bg-info text-white">
                                <div class="card-body">
                                    <div class="d-flex justify-content-between">
                                        <div>
                                            <h6 class="card-title">Total Pembayaran Periode Ini</h6>
                                            <h3>Rp <?= number_format($total_dibayar, 0, ',', '.') ?></h3>
                                            <small>
                                                <?= count($history_data) ?> transaksi | 
                                                <?= date('d/m/Y', strtotime($start_date)) ?> - <?= date('d/m/Y', strtotime($end_date)) ?>
                                            </small>
                                        </div>
                                        <div class="align-self-center">
                                            <i class="bi bi-cash-stack display-4 opacity-50"></i>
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
                                    <?php if (!empty($id_pemilik)): ?>
                                        | Pemilik: <strong>
                                        <?php 
                                        $pemilikFound = array_filter($pemilikList, function($p) use ($id_pemilik) {
                                            return $p['id_pemilik'] == $id_pemilik;
                                        });
                                        if (!empty($pemilikFound)) {
                                            $pemilik = reset($pemilikFound);
                                            echo htmlspecialchars($pemilik['nama_pemilik']);
                                        }
                                        ?>
                                        </strong>
                                    <?php endif; ?>
                                    | Total: <strong><?= number_format($totalRecords) ?></strong> records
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
                                    <th width="120">Tanggal Bayar</th>
                                    <th>Pemilik</th>
                                    <th width="150" class="text-end">Jumlah Bayar</th>
                                    <th>Keterangan</th>
                                    <th width="120">User</th>
                                    <th width="100" class="text-center">Aksi</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (empty($history_data)): ?>
                                <tr>
                                    <td colspan="6" class="text-center text-muted py-4">
                                        <i class="bi bi-inbox display-4 d-block mb-2"></i>
                                        Tidak ada data history pembayaran
                                        <br>
                                        <a href="bayar_titipan.php" class="btn btn-primary btn-sm mt-2">
                                            <i class="bi bi-cash-coin"></i> Buat Pembayaran Pertama
                                        </a>
                                    </td>
                                </tr>
                                <?php else: ?>
                                <?php foreach ($history_data as $row): ?>
                                <tr>
                                    <td>
                                        <small class="text-muted">
                                            <?= date('d/m/Y', strtotime($row['tanggal_pembayaran'])) ?>
                                            <br>
                                            <?= date('H:i', strtotime($row['created_at'])) ?>
                                        </small>
                                    </td>
                                    <td>
                                        <div>
                                            <strong><?= htmlspecialchars($row['nama_pemilik']) ?></strong>
                                            <?php if ($row['no_telp']): ?>
                                                <br>
                                                <small class="text-muted"><?= htmlspecialchars($row['no_telp']) ?></small>
                                            <?php endif; ?>
                                        </div>
                                    </td>
                                    <td class="text-end text-success">
                                        <strong>Rp <?= number_format($row['total_dibayar'], 0, ',', '.') ?></strong>
                                    </td>
                                    <td>
                                        <?= htmlspecialchars($row['keterangan'] ?? '-') ?>
                                        <br>
                                        <small class="text-muted">
                                            Dicatat: <?= date('d/m/Y H:i', strtotime($row['created_at'])) ?>
                                        </small>
                                    </td>
                                    <td>
                                        <small><?= htmlspecialchars($row['nama_user']) ?></small>
                                    </td>
                                    <td class="text-center">
                                        <div class="btn-group btn-group-sm">
                                            <button type="button" class="btn btn-outline-info btn-sm" 
                                                    onclick="showDetail(<?= $row['id_pembayaran'] ?>)"
                                                    title="Detail">
                                                <i class="bi bi-eye"></i>
                                            </button>
                                            <a href="?print=<?= $row['id_pembayaran'] ?>" 
                                               class="btn btn-outline-primary btn-sm" 
                                               target="_blank"
                                               title="Print">
                                                <i class="bi bi-printer"></i>
                                            </a>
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
                            <li class="page-item <?= $currentPage == 1 ? 'disabled' : '' ?>">
                                <a class="page-link" href="?<?= http_build_query(array_merge($_GET, ['page' => $currentPage - 1])) ?>">
                                    <i class="bi bi-chevron-left"></i> Previous
                                </a>
                            </li>
                            
                            <?php for ($i = 1; $i <= $totalPages; $i++): ?>
                                <li class="page-item <?= $i == $currentPage ? 'active' : '' ?>">
                                    <a class="page-link" href="?<?= http_build_query(array_merge($_GET, ['page' => $i])) ?>">
                                        <?= $i ?>
                                    </a>
                                </li>
                            <?php endfor; ?>
                            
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
                <h5 class="modal-title"><i class="bi bi-funnel"></i> Filter History Pembayaran</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form method="GET" action="">
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label">Pemilik Barang</label>
                        <select class="form-select" name="id_pemilik">
                            <option value="">Semua Pemilik</option>
                            <?php foreach ($pemilikList as $pemilik): ?>
                            <option value="<?= $pemilik['id_pemilik'] ?>" 
                                <?= ($id_pemilik == $pemilik['id_pemilik']) ? 'selected' : '' ?>>
                                <?= htmlspecialchars($pemilik['nama_pemilik']) ?>
                            </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    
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
                </div>
                <div class="modal-footer">
                    <a href="history_bayar_titipan.php" class="btn btn-secondary">Reset</a>
                    <button type="submit" class="btn btn-primary">Terapkan Filter</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Detail Modal -->
<div class="modal fade" id="detailModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title"><i class="bi bi-eye"></i> Detail Pembayaran</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body" id="detailContent">
                <!-- Detail content will be loaded here -->
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Tutup</button>
            </div>
        </div>
    </div>
</div>

<script>
function showDetail(id_pembayaran) {
    // Show loading
    document.getElementById('detailContent').innerHTML = `
        <div class="text-center py-4">
            <div class="spinner-border text-primary" role="status">
                <span class="visually-hidden">Loading...</span>
            </div>
            <p class="mt-2">Memuat detail pembayaran...</p>
        </div>
    `;
    
    // Show modal
    const detailModal = new bootstrap.Modal(document.getElementById('detailModal'));
    detailModal.show();
    
    // Load detail via AJAX
    fetch(`ajax_detail_pembayaran.php?id_pembayaran=${id_pembayaran}`)
        .then(response => response.text())
        .then(html => {
            document.getElementById('detailContent').innerHTML = html;
        })
        .catch(error => {
            document.getElementById('detailContent').innerHTML = `
                <div class="alert alert-danger">
                    <i class="bi bi-exclamation-triangle"></i> 
                    Gagal memuat detail: ${error}
                </div>
            `;
        });
}

// Handle print parameter
<?php if (isset($_GET['print'])): ?>
window.open('cetak_pembayaran.php?id=<?= $_GET['print'] ?>', '_blank');
// Remove print parameter from URL
window.history.replaceState({}, document.title, window.location.pathname + '?' + 
    new URLSearchParams(window.location.search).toString().replace(/[?&]print=[^&]/, ''));
<?php endif; ?>
</script>

<?php
require_once __DIR__ . '/../../templates/footer.php';
?>