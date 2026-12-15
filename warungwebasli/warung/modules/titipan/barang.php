<?php
// file: modules/titipan/barang.php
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

// Only admin and gudang can access titipan
if (!in_array($_SESSION['level'], ['admin', 'gudang'])) {
    Functions::redirect('../../index.php', 'Akses ditolak!', 'error');
}

$db = (new Database())->getConnection();

// Get parameters for filtering
$id_pemilik = $_GET['id_pemilik'] ?? '';
$status_stok = $_GET['status_stok'] ?? ''; // low, available, out

// Build query
$whereConditions = ["b.is_titipan = 1"];
$params = [];

if (!empty($id_pemilik)) {
    $whereConditions[] = "b.id_pemilik = ?";
    $params[] = $id_pemilik;
}

if (!empty($status_stok)) {
    if ($status_stok === 'low') {
        $whereConditions[] = "b.stok <= 5 AND b.stok > 0";
    } elseif ($status_stok === 'out') {
        $whereConditions[] = "b.stok = 0";
    } elseif ($status_stok === 'available') {
        $whereConditions[] = "b.stok > 5";
    }
}

$whereClause = implode(" AND ", $whereConditions);

// Get total records for pagination
try {
    $countStmt = $db->prepare("
        SELECT COUNT(*) as total 
        FROM barang b
        LEFT JOIN pemilik_barang_titipan p ON b.id_pemilik = p.id_pemilik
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

// Get barang titipan data
try {
    $stmt = $db->prepare("
        SELECT 
            b.*,
            p.nama_pemilik,
            p.no_telp,
            (b.harga_jual - b.harga_pokok) as keuntungan_per_item,
            (b.harga_jual - b.harga_pokok) * b.stok as potensi_keuntungan
        FROM barang b
        LEFT JOIN pemilik_barang_titipan p ON b.id_pemilik = p.id_pemilik
        WHERE $whereClause
        ORDER BY b.stok ASC, b.nama_barang
        LIMIT $perPage OFFSET $offset
    ");
    $stmt->execute($params);
    $barang_titipan = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch(PDOException $e) {
    $barang_titipan = [];
    $error = "Error mengambil data barang titipan: " . $e->getMessage();
}

// Get pemilik list for filter
try {
    $pemilikStmt = $db->query("SELECT id_pemilik, nama_pemilik FROM pemilik_barang_titipan WHERE is_aktif = 1 ORDER BY nama_pemilik");
    $pemilikList = $pemilikStmt->fetchAll(PDO::FETCH_ASSOC);
} catch(PDOException $e) {
    $pemilikList = [];
}

// Calculate totals
$total_barang = count($barang_titipan);
$total_stok = 0;
$total_potensi_keuntungan = 0;

foreach ($barang_titipan as $barang) {
    $total_stok += $barang['stok'];
    $total_potensi_keuntungan += $barang['potensi_keuntungan'];
}

// Status stok options
$statusOptions = [
    '' => 'Semua Status',
    'available' => 'Stok Tersedia (>5)',
    'low' => 'Stok Menipis (1-5)',
    'out' => 'Stok Habis'
];

$page_title = 'Barang Titipan - ' . SITE_NAME;
require_once __DIR__ . '/../../templates/header.php';
?>

<div class="container-fluid py-3">
    <div class="row">
        <div class="col-12">
            <div class="card">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <h5 class="card-title mb-0">
                        <i class="bi bi-bag-check"></i> Barang Titipan
                    </h5>
                    <div>
                        <button type="button" class="btn btn-outline-primary btn-sm" data-bs-toggle="modal" data-bs-target="#filterModal">
                            <i class="bi bi-funnel"></i> Filter
                        </button>
                        <a href="../barang/tambah.php" class="btn btn-success btn-sm">
                            <i class="bi bi-plus-circle"></i> Tambah Barang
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
                                            <h6 class="card-title">Total Barang</h6>
                                            <h3><?= number_format($total_barang) ?></h3>
                                        </div>
                                        <div class="align-self-center">
                                            <i class="bi bi-box display-4 opacity-50"></i>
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
                                            <h6 class="card-title">Total Stok</h6>
                                            <h3><?= number_format($total_stok) ?></h3>
                                        </div>
                                        <div class="align-self-center">
                                            <i class="bi bi-archive display-4 opacity-50"></i>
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
                                            <h6 class="card-title">Pemilik Aktif</h6>
                                            <h3><?= number_format(count($pemilikList)) ?></h3>
                                        </div>
                                        <div class="align-self-center">
                                            <i class="bi bi-people display-4 opacity-50"></i>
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
                                            <h6 class="card-title">Potensi Keuntungan</h6>
                                            <h3>Rp <?= number_format($total_potensi_keuntungan, 0, ',', '.') ?></h3>
                                        </div>
                                        <div class="align-self-center">
                                            <i class="bi bi-currency-dollar display-4 opacity-50"></i>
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
                                    <?php if (!empty($status_stok)): ?>
                                        | Status: <strong><?= $statusOptions[$status_stok] ?? '' ?></strong>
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

                    <!-- Barang Titipan Table -->
                    <div class="table-responsive">
                        <table class="table table-striped table-bordered table-hover">
                            <thead class="table-dark">
                                <tr>
                                    <th width="50">#</th>
                                    <th>Barang</th>
                                    <th width="120">Pemilik</th>
                                    <th width="100" class="text-center">Stok</th>
                                    <th width="120" class="text-end">Harga Pokok</th>
                                    <th width="120" class="text-end">Harga Jual</th>
                                    <th width="120" class="text-end">Keuntungan/Item</th>
                                    <th width="120" class="text-end">Potensi Keuntungan</th>
                                    <th width="100" class="text-center">Aksi</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (empty($barang_titipan)): ?>
                                <tr>
                                    <td colspan="9" class="text-center text-muted py-4">
                                        <i class="bi bi-inbox display-4 d-block mb-2"></i>
                                        Tidak ada data barang titipan
                                        <br>
                                        <a href="../barang/tambah.php" class="btn btn-primary btn-sm mt-2">
                                            <i class="bi bi-plus-circle"></i> Tambah Barang Titipan Pertama
                                        </a>
                                    </td>
                                </tr>
                                <?php else: ?>
                                <?php foreach ($barang_titipan as $index => $row): ?>
                                <tr>
                                    <td><?= $index + 1 + $offset ?></td>
                                    <td>
                                        <div>
                                            <strong><?= htmlspecialchars($row['kode_barang']) ?></strong><br>
                                            <span class="text-muted"><?= htmlspecialchars($row['nama_barang']) ?></span>
                                            <br>
                                            <small class="text-muted">
                                                Update: <?= date('d/m/Y H:i', strtotime($row['updated_at'])) ?>
                                            </small>
                                        </div>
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
                                    <td class="text-center">
                                        <?php 
                                        $stok_badge = '';
                                        if ($row['stok'] == 0) {
                                            $stok_badge = 'bg-danger';
                                        } elseif ($row['stok'] <= 5) {
                                            $stok_badge = 'bg-warning';
                                        } else {
                                            $stok_badge = 'bg-success';
                                        }
                                        ?>
                                        <span class="badge <?= $stok_badge ?>">
                                            <?= number_format($row['stok']) ?> pcs
                                        </span>
                                    </td>
                                    <td class="text-end">
                                        <span class="text-muted">Rp <?= number_format($row['harga_pokok'], 0, ',', '.') ?></span>
                                    </td>
                                    <td class="text-end">
                                        <strong class="text-primary">Rp <?= number_format($row['harga_jual'], 0, ',', '.') ?></strong>
                                    </td>
                                    <td class="text-end">
                                        <?php 
                                        $keuntungan = $row['keuntungan_per_item'];
                                        $keuntungan_class = $keuntungan > 0 ? 'text-success' : 'text-danger';
                                        ?>
                                        <span class="<?= $keuntungan_class ?>">
                                            <strong>Rp <?= number_format($keuntungan, 0, ',', '.') ?></strong>
                                        </span>
                                    </td>
                                    <td class="text-end">
                                        <span class="text-success">
                                            <strong>Rp <?= number_format($row['potensi_keuntungan'], 0, ',', '.') ?></strong>
                                        </span>
                                    </td>
                                    <td class="text-center">
                                        <div class="btn-group btn-group-sm">
                                            <a href="../barang/edit.php?id=<?= $row['id_barang'] ?>" class="btn btn-outline-primary" title="Edit">
                                                <i class="bi bi-pencil"></i>
                                            </a>
                                            <a href="../barang/stok/update.php" class="btn btn-outline-warning" title="Update Stok">
                                                <i class="bi bi-arrow-repeat"></i>
                                            </a>
                                            <a href="../penjualan/kasir.php?scan=<?= $row['kode_barang'] ?>" class="btn btn-outline-success" title="Jual Barang">
                                                <i class="bi bi-cart-plus"></i>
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
                <h5 class="modal-title"><i class="bi bi-funnel"></i> Filter Barang Titipan</h5>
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
                    
                    <div class="mb-3">
                        <label class="form-label">Status Stok</label>
                        <select class="form-select" name="status_stok">
                            <?php foreach ($statusOptions as $value => $label): ?>
                            <option value="<?= $value ?>" 
                                <?= ($status_stok == $value) ? 'selected' : '' ?>>
                                <?= $label ?>
                            </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>
                <div class="modal-footer">
                    <a href="barang.php" class="btn btn-secondary">Reset</a>
                    <button type="submit" class="btn btn-primary">Terapkan Filter</button>
                </div>
            </form>
        </div>
    </div>
</div>

<?php
require_once __DIR__ . '/../../templates/footer.php';
?>