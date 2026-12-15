 <?php
// file: modules/titipan/pemilik.php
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

$error = '';
$success = '';

// Handle form tambah pemilik
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['tambah_pemilik'])) {
    $nama_pemilik = Security::sanitize($_POST['nama_pemilik'] ?? '');
    $no_telp = Security::sanitize($_POST['no_telp'] ?? '');
    $alamat = Security::sanitize($_POST['alamat'] ?? '');
    
    if (empty($nama_pemilik)) {
        $error = 'Nama pemilik harus diisi!';
    } else {
        try {
            $stmt = $db->prepare("
                INSERT INTO pemilik_barang_titipan (nama_pemilik, no_telp, alamat) 
                VALUES (?, ?, ?)
            ");
            
            $result = $stmt->execute([$nama_pemilik, $no_telp, $alamat]);
            
            if ($result) {
                $success = 'Pemilik berhasil ditambahkan!';
                // Clear form
                $_POST = [];
            } else {
                $error = 'Gagal menambah pemilik!';
            }
        } catch(PDOException $e) {
            $error = 'Gagal menambah pemilik: ' . $e->getMessage();
        }
    }
}

// Handle update status aktif/non-aktif
if (isset($_GET['toggle_status'])) {
    $id_pemilik = (int)$_GET['toggle_status'];
    
    try {
        $stmt = $db->prepare("
            UPDATE pemilik_barang_titipan 
            SET is_aktif = NOT is_aktif 
            WHERE id_pemilik = ?
        ");
        
        $stmt->execute([$id_pemilik]);
        $success = 'Status pemilik berhasil diubah!';
    } catch(PDOException $e) {
        $error = 'Gagal mengubah status: ' . $e->getMessage();
    }
}

// Get all pemilik
try {
    $stmt = $db->query("
        SELECT * FROM pemilik_barang_titipan 
        ORDER BY is_aktif DESC, nama_pemilik ASC
    ");
    $pemilik_list = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch(PDOException $e) {
    $pemilik_list = [];
    $error = 'Gagal memuat data pemilik: ' . $e->getMessage();
}

// Count barang titipan per pemilik
$barang_count = [];
try {
    $stmt = $db->query("
        SELECT id_pemilik, COUNT(*) as jumlah_barang 
        FROM barang 
        WHERE is_titipan = 1 AND id_pemilik IS NOT NULL 
        GROUP BY id_pemilik
    ");
    $counts = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    foreach ($counts as $count) {
        $barang_count[$count['id_pemilik']] = $count['jumlah_barang'];
    }
} catch(PDOException $e) {
    // Silent error for count
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Data Pemilik Barang Titipan - <?= SITE_NAME ?></title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css">
<style>
.mobile-nav {
    padding: 0.5rem 0;
}
.mobile-nav .nav-link {
    padding: 0.25rem 0.5rem;
    font-size: 0.75rem;
}
.mobile-nav .nav-link.active {
    background-color: rgba(255,255,255,0.1);
    border-radius: 0.375rem;
}
.status-badge {
    font-size: 0.75rem;
}
.table-responsive {
    max-height: 500px;
}
</style>
</head>
<body>
    <!-- Desktop Navigation -->
    <nav class="navbar navbar-expand-lg navbar-dark bg-primary d-none d-lg-block">
        <div class="container">
            <a class="navbar-brand fw-bold" href="../../index.php">
                <i class="bi bi-shop"></i> <?= SITE_NAME ?>
            </a>
            
            <div class="navbar-nav ms-auto">
                <span class="navbar-text me-3">
                    <i class="bi bi-person-circle"></i> 
                    <?= $_SESSION['nama_user'] ?> (<?= $_SESSION['level'] ?>)
                </span>
                <a href="../../modules/auth/logout.php" class="btn btn-outline-light btn-sm">
                    <i class="bi bi-box-arrow-right"></i> Logout
                </a>
            </div>
        </div>
    </nav>

    <!-- Mobile Bottom Navigation -->
    <nav class="navbar navbar-dark bg-primary fixed-bottom d-lg-none mobile-nav">
        <div class="container-fluid">
            <div class="navbar-nav w-100 d-flex flex-row justify-content-between">
                <a class="nav-link text-center" href="../../index.php">
                    <i class="bi bi-house d-block"></i>
                    <small>Beranda</small>
                </a>
                <?php if ($_SESSION['level'] == 'admin'): ?>
                <a class="nav-link text-center" href="../../modules/user/index.php">
                    <i class="bi bi-people d-block"></i>
                    <small>User</small>
                </a>
                <?php endif; ?>
                <a class="nav-link text-center" href="../../modules/barang/index.php">
                    <i class="bi bi-box-seam d-block"></i>
                    <small>Barang</small>
                </a>
                <a class="nav-link text-center active" href="../../modules/titipan/pemilik.php">
                    <i class="bi bi-person-badge d-block"></i>
                    <small>Pemilik</small>
                </a>
                <?php if ($_SESSION['level'] == 'kasir' || $_SESSION['level'] == 'admin'): ?>
                <a class="nav-link text-center" href="../../modules/penjualan/kasir.php">
                    <i class="bi bi-cash-coin d-block"></i>
                    <small>Kasir</small>
                </a>
                <?php endif; ?>
                <a class="nav-link text-center" href="../../modules/auth/logout.php">
                    <i class="bi bi-power d-block"></i>
                    <small>Logout</small>
                </a>
            </div>
        </div>
    </nav>

    <div class="container-fluid py-3 mb-5 mb-lg-0">
        <div class="row">
            <div class="col-12">
                <div class="card">
                    <div class="card-header d-flex justify-content-between align-items-center">
                        <h5 class="card-title mb-0">
                            <i class="bi bi-person-badge"></i> Data Pemilik Barang Titipan
                        </h5>
                        <button class="btn btn-primary btn-sm" data-bs-toggle="modal" data-bs-target="#tambahPemilikModal">
                            <i class="bi bi-plus-circle"></i> Tambah Pemilik
                        </button>
                    </div>
                    <div class="card-body">
                        <?php if ($error): ?>
                        <div class="alert alert-danger alert-dismissible fade show" role="alert">
                            <i class="bi bi-exclamation-triangle me-2"></i>
                            <?= $error ?>
                            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                        </div>
                        <?php endif; ?>

                        <?php if ($success): ?>
                        <div class="alert alert-success alert-dismissible fade show" role="alert">
                            <i class="bi bi-check-circle me-2"></i>
                            <?= $success ?>
                            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                        </div>
                        <?php endif; ?>

                        <div class="table-responsive">
                            <table class="table table-striped table-hover">
                                <thead class="table-dark">
                                    <tr>
                                        <th>#</th>
                                        <th>Nama Pemilik</th>
                                        <th>No. Telepon</th>
                                        <th>Alamat</th>
                                        <th>Jumlah Barang</th>
                                        <th>Status</th>
                                        <th>Tanggal Dibuat</th>
                                        <th>Aksi</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php if (empty($pemilik_list)): ?>
                                    <tr>
                                        <td colspan="8" class="text-center text-muted py-4">
                                            <i class="bi bi-inbox display-4 d-block mb-2"></i>
                                            Belum ada data pemilik
                                        </td>
                                    </tr>
                                    <?php else: ?>
                                        <?php foreach ($pemilik_list as $index => $pemilik): ?>
                                        <tr>
                                            <td><?= $index + 1 ?></td>
                                            <td>
                                                <strong><?= htmlspecialchars($pemilik['nama_pemilik']) ?></strong>
                                            </td>
                                            <td>
                                                <?php if ($pemilik['no_telp']): ?>
                                                    <?= htmlspecialchars($pemilik['no_telp']) ?>
                                                <?php else: ?>
                                                    <span class="text-muted">-</span>
                                                <?php endif; ?>
                                            </td>
                                            <td>
                                                <?php if ($pemilik['alamat']): ?>
                                                    <?= htmlspecialchars($pemilik['alamat']) ?>
                                                <?php else: ?>
                                                    <span class="text-muted">-</span>
                                                <?php endif; ?>
                                            </td>
                                            <td>
                                                <span class="badge bg-info">
                                                    <?= $barang_count[$pemilik['id_pemilik']] ?? 0 ?> barang
                                                </span>
                                            </td>
                                            <td>
                                                <?php if ($pemilik['is_aktif']): ?>
                                                    <span class="badge bg-success status-badge">
                                                        <i class="bi bi-check-circle"></i> Aktif
                                                    </span>
                                                <?php else: ?>
                                                    <span class="badge bg-secondary status-badge">
                                                        <i class="bi bi-x-circle"></i> Non-Aktif
                                                    </span>
                                                <?php endif; ?>
                                            </td>
                                            <td>
                                                <small class="text-muted">
                                                    <?= Functions::formatDate($pemilik['created_at']) ?>
                                                </small>
                                            </td>
                                            <td>
                                                <div class="btn-group btn-group-sm">
                                                    <a href="?toggle_status=<?= $pemilik['id_pemilik'] ?>" 
                                                       class="btn btn-<?= $pemilik['is_aktif'] ? 'warning' : 'success' ?>"
                                                       title="<?= $pemilik['is_aktif'] ? 'Non-aktifkan' : 'Aktifkan' ?>">
                                                        <i class="bi bi-<?= $pemilik['is_aktif'] ? 'pause' : 'play' ?>"></i>
                                                    </a>
                                                </div>
                                            </td>
                                        </tr>
                                        <?php endforeach; ?>
                                    <?php endif; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Modal Tambah Pemilik -->
    <div class="modal fade" id="tambahPemilikModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title"><i class="bi bi-person-plus"></i> Tambah Pemilik Barang Titipan</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <form method="POST" action="">
                    <div class="modal-body">
                        <div class="mb-3">
                            <label for="nama_pemilik" class="form-label">Nama Pemilik *</label>
                            <input type="text" class="form-control" id="nama_pemilik" name="nama_pemilik" 
                                   value="<?= htmlspecialchars($_POST['nama_pemilik'] ?? '') ?>" required>
                            <div class="form-text">Nama lengkap pemilik barang titipan</div>
                        </div>

                        <div class="mb-3">
                            <label for="no_telp" class="form-label">No. Telepon</label>
                            <input type="text" class="form-control" id="no_telp" name="no_telp" 
                                   value="<?= htmlspecialchars($_POST['no_telp'] ?? '') ?>"
                                   placeholder="Contoh: 081234567890">
                            <div class="form-text">Nomor telepon yang bisa dihubungi</div>
                        </div>

                        <div class="mb-3">
                            <label for="alamat" class="form-label">Alamat</label>
                            <textarea class="form-control" id="alamat" name="alamat" rows="3" 
                                      placeholder="Alamat lengkap pemilik"><?= htmlspecialchars($_POST['alamat'] ?? '') ?></textarea>
                            <div class="form-text">Alamat pemilik (opsional)</div>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                        <button type="submit" name="tambah_pemilik" class="btn btn-primary">
                            <i class="bi bi-plus-circle"></i> Tambah Pemilik
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script>
        $(document).ready(function() {
            // Auto focus on modal show
            $('#tambahPemilikModal').on('shown.bs.modal', function() {
                $('#nama_pemilik').focus();
            });

            // Format phone number
            $('#no_telp').on('input', function() {
                let value = $(this).val().replace(/[^\d]/g, '');
                if (value.length > 2) {
                    value = value.substring(0, 12); // Limit to 12 digits
                }
                $(this).val(value);
            });

            // Show success modal if there's success message
            <?php if ($success): ?>
                // Clear form after success
                $('#tambahPemilikModal').modal('hide');
            <?php endif; ?>
        });
    </script>
</body>
</html>
