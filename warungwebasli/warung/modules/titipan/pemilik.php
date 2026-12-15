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

// Only admin and gudang can access titipan
if (!in_array($_SESSION['level'], ['admin', 'gudang'])) {
    Functions::redirect('../../index.php', 'Akses ditolak!', 'error');
}

$db = (new Database())->getConnection();

$error = '';
$success = '';

// Handle form submission for adding/editing
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    
    if ($action === 'add') {
        // Add new pemilik
        $nama_pemilik = Security::sanitize($_POST['nama_pemilik'] ?? '');
        $no_telp = Security::sanitize($_POST['no_telp'] ?? '');
        $alamat = Security::sanitize($_POST['alamat'] ?? '');
        $is_aktif = isset($_POST['is_aktif']) ? 1 : 0;
        
        // Validation
        if (empty($nama_pemilik)) {
            $error = 'Nama pemilik harus diisi!';
        } else {
            try {
                // Check if pemilik already exists
                $stmt = $db->prepare("SELECT id_pemilik FROM pemilik_barang_titipan WHERE nama_pemilik = ?");
                $stmt->execute([$nama_pemilik]);
                
                if ($stmt->rowCount() > 0) {
                    $error = 'Nama pemilik sudah terdaftar!';
                } else {
                    // Insert new pemilik
                    $stmt = $db->prepare("
                        INSERT INTO pemilik_barang_titipan (
                            nama_pemilik, no_telp, alamat, is_aktif
                        ) VALUES (?, ?, ?, ?)
                    ");
                    
                    $result = $stmt->execute([
                        $nama_pemilik,
                        $no_telp,
                        $alamat,
                        $is_aktif
                    ]);
                    
                    if ($result) {
                        $success = 'Pemilik barang berhasil ditambahkan!';
                    } else {
                        $error = 'Gagal menambah pemilik barang!';
                    }
                }
            } catch(PDOException $e) {
                $error = 'Gagal menambah pemilik barang: ' . $e->getMessage();
            }
        }
    }
    elseif ($action === 'edit') {
        // Edit existing pemilik
        $id_pemilik = (int)($_POST['id_pemilik'] ?? 0);
        $nama_pemilik = Security::sanitize($_POST['nama_pemilik'] ?? '');
        $no_telp = Security::sanitize($_POST['no_telp'] ?? '');
        $alamat = Security::sanitize($_POST['alamat'] ?? '');
        $is_aktif = isset($_POST['is_aktif']) ? 1 : 0;
        
        // Validation
        if ($id_pemilik == 0) {
            $error = 'ID pemilik tidak valid!';
        } elseif (empty($nama_pemilik)) {
            $error = 'Nama pemilik harus diisi!';
        } else {
            try {
                // Check if pemilik already exists (excluding current)
                $stmt = $db->prepare("SELECT id_pemilik FROM pemilik_barang_titipan WHERE nama_pemilik = ? AND id_pemilik != ?");
                $stmt->execute([$nama_pemilik, $id_pemilik]);
                
                if ($stmt->rowCount() > 0) {
                    $error = 'Nama pemilik sudah terdaftar!';
                } else {
                    // Update pemilik
                    $stmt = $db->prepare("
                        UPDATE pemilik_barang_titipan SET 
                            nama_pemilik = ?, no_telp = ?, alamat = ?, is_aktif = ?
                        WHERE id_pemilik = ?
                    ");
                    
                    $result = $stmt->execute([
                        $nama_pemilik,
                        $no_telp,
                        $alamat,
                        $is_aktif,
                        $id_pemilik
                    ]);
                    
                    if ($result) {
                        $success = 'Data pemilik berhasil diupdate!';
                    } else {
                        $error = 'Gagal update data pemilik!';
                    }
                }
            } catch(PDOException $e) {
                $error = 'Gagal update data pemilik: ' . $e->getMessage();
            }
        }
    }
    elseif ($action === 'toggle_status') {
        // Toggle aktif/nonaktif
        $id_pemilik = (int)($_POST['id_pemilik'] ?? 0);
        $is_aktif = (int)($_POST['is_aktif'] ?? 0);
        
        try {
            $stmt = $db->prepare("UPDATE pemilik_barang_titipan SET is_aktif = ? WHERE id_pemilik = ?");
            $stmt->execute([$is_aktif, $id_pemilik]);
            $success = 'Status pemilik berhasil diupdate!';
        } catch(PDOException $e) {
            $error = 'Gagal update status: ' . $e->getMessage();
        }
    }
}

// Get all pemilik with barang count
try {
    $stmt = $db->prepare("
        SELECT 
            p.*,
            COUNT(b.id_barang) as total_barang,
            COALESCE(SUM(b.stok), 0) as total_stok,
            COALESCE(SUM(b.harga_jual * b.stok), 0) as total_nilai_barang
        FROM pemilik_barang_titipan p
        LEFT JOIN barang b ON p.id_pemilik = b.id_pemilik AND b.is_titipan = 1
        GROUP BY p.id_pemilik
        ORDER BY p.is_aktif DESC, p.nama_pemilik
    ");
    $stmt->execute();
    $pemilik_data = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch(PDOException $e) {
    $pemilik_data = [];
    $error = "Error mengambil data pemilik: " . $e->getMessage();
}

// Calculate stats
$total_pemilik = count($pemilik_data);
$aktif_pemilik = count(array_filter($pemilik_data, function($p) { return $p['is_aktif'] == 1; }));
$total_semua_barang = array_sum(array_column($pemilik_data, 'total_barang'));
$total_semua_stok = array_sum(array_column($pemilik_data, 'total_stok'));

$page_title = 'Pemilik Barang Titipan - ' . SITE_NAME;
require_once __DIR__ . '/../../templates/header.php';
?>

<div class="container-fluid py-3">
    <div class="row">
        <div class="col-12">
            <div class="card">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <h5 class="card-title mb-0">
                        <i class="bi bi-person-badge"></i> Pemilik Barang Titipan
                    </h5>
                    <div>
                        <button type="button" class="btn btn-success btn-sm" data-bs-toggle="modal" data-bs-target="#addModal">
                            <i class="bi bi-person-plus"></i> Tambah Pemilik
                        </button>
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
                                            <h6 class="card-title">Total Pemilik</h6>
                                            <h3><?= number_format($total_pemilik) ?></h3>
                                        </div>
                                        <div class="align-self-center">
                                            <i class="bi bi-people display-4 opacity-50"></i>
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
                                            <h6 class="card-title">Aktif</h6>
                                            <h3><?= number_format($aktif_pemilik) ?></h3>
                                        </div>
                                        <div class="align-self-center">
                                            <i class="bi bi-check-circle display-4 opacity-50"></i>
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
                                            <h6 class="card-title">Total Barang</h6>
                                            <h3><?= number_format($total_semua_barang) ?></h3>
                                        </div>
                                        <div class="align-self-center">
                                            <i class="bi bi-box display-4 opacity-50"></i>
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
                                            <h6 class="card-title">Total Stok</h6>
                                            <h3><?= number_format($total_semua_stok) ?></h3>
                                        </div>
                                        <div class="align-self-center">
                                            <i class="bi bi-archive display-4 opacity-50"></i>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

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

                    <!-- Pemilik Table -->
                    <div class="table-responsive">
                        <table class="table table-striped table-bordered table-hover">
                            <thead class="table-dark">
                                <tr>
                                    <th width="50">#</th>
                                    <th>Data Pemilik</th>
                                    <th width="120" class="text-center">Status</th>
                                    <th width="100" class="text-center">Jumlah Barang</th>
                                    <th width="100" class="text-center">Total Stok</th>
                                    <th width="150" class="text-end">Nilai Barang</th>
                                    <th width="120" class="text-center">Aksi</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (empty($pemilik_data)): ?>
                                <tr>
                                    <td colspan="7" class="text-center text-muted py-4">
                                        <i class="bi bi-person-x display-4 d-block mb-2"></i>
                                        Tidak ada data pemilik barang titipan
                                        <br>
                                        <button type="button" class="btn btn-primary btn-sm mt-2" data-bs-toggle="modal" data-bs-target="#addModal">
                                            <i class="bi bi-person-plus"></i> Tambah Pemilik Pertama
                                        </button>
                                    </td>
                                </tr>
                                <?php else: ?>
                                <?php foreach ($pemilik_data as $index => $row): ?>
                                <tr>
                                    <td><?= $index + 1 ?></td>
                                    <td>
                                        <div>
                                            <strong><?= htmlspecialchars($row['nama_pemilik']) ?></strong>
                                            <?php if ($row['no_telp']): ?>
                                                <br>
                                                <small class="text-muted">
                                                    <i class="bi bi-telephone"></i> 
                                                    <?= htmlspecialchars($row['no_telp']) ?>
                                                </small>
                                            <?php endif; ?>
                                            <?php if ($row['alamat']): ?>
                                                <br>
                                                <small class="text-muted">
                                                    <i class="bi bi-geo-alt"></i> 
                                                    <?= htmlspecialchars($row['alamat']) ?>
                                                </small>
                                            <?php endif; ?>
                                            <br>
                                            <small class="text-muted">
                                                Bergabung: <?= date('d/m/Y', strtotime($row['created_at'])) ?>
                                            </small>
                                        </div>
                                    </td>
                                    <td class="text-center">
                                        <?php if ($row['is_aktif']): ?>
                                            <span class="badge bg-success">Aktif</span>
                                        <?php else: ?>
                                            <span class="badge bg-secondary">Nonaktif</span>
                                        <?php endif; ?>
                                    </td>
                                    <td class="text-center">
                                        <span class="badge bg-primary"><?= number_format($row['total_barang']) ?></span>
                                    </td>
                                    <td class="text-center">
                                        <span class="badge bg-info"><?= number_format($row['total_stok']) ?></span>
                                    </td>
                                    <td class="text-end">
                                        <strong class="text-success">Rp <?= number_format($row['total_nilai_barang'], 0, ',', '.') ?></strong>
                                    </td>
                                    <td class="text-center">
                                        <div class="btn-group btn-group-sm">
                                            <button type="button" class="btn btn-outline-primary btn-edit" 
                                                    data-bs-toggle="modal" data-bs-target="#editModal"
                                                    data-id="<?= $row['id_pemilik'] ?>"
                                                    data-nama="<?= htmlspecialchars($row['nama_pemilik']) ?>"
                                                    data-telp="<?= htmlspecialchars($row['no_telp']) ?>"
                                                    data-alamat="<?= htmlspecialchars($row['alamat']) ?>"
                                                    data-aktif="<?= $row['is_aktif'] ?>"
                                                    title="Edit">
                                                <i class="bi bi-pencil"></i>
                                            </button>
                                            
                                            <a href="barang.php?id_pemilik=<?= $row['id_pemilik'] ?>" class="btn btn-outline-info" title="Lihat Barang">
                                                <i class="bi bi-box"></i>
                                            </a>
                                            
                                            <?php if ($row['is_aktif']): ?>
                                                <button type="button" class="btn btn-outline-warning btn-toggle" 
                                                        data-id="<?= $row['id_pemilik'] ?>" data-aktif="0"
                                                        title="Nonaktifkan">
                                                    <i class="bi bi-pause"></i>
                                                </button>
                                            <?php else: ?>
                                                <button type="button" class="btn btn-outline-success btn-toggle" 
                                                        data-id="<?= $row['id_pemilik'] ?>" data-aktif="1"
                                                        title="Aktifkan">
                                                    <i class="bi bi-play"></i>
                                                </button>
                                            <?php endif; ?>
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

<!-- Add Modal -->
<div class="modal fade" id="addModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title"><i class="bi bi-person-plus"></i> Tambah Pemilik Barang</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form method="POST" action="">
                <div class="modal-body">
                    <input type="hidden" name="action" value="add">
                    
                    <div class="mb-3">
                        <label class="form-label">Nama Pemilik *</label>
                        <input type="text" class="form-control" name="nama_pemilik" 
                               placeholder="Contoh: Budi Santoso, Ibu Sari, PT. ABC" required>
                        <div class="form-text">Nama lengkap pemilik barang</div>
                    </div>
                    
                    <div class="mb-3">
                        <label class="form-label">No. Telepon</label>
                        <input type="text" class="form-control" name="no_telp" 
                               placeholder="Contoh: 081234567890">
                        <div class="form-text">Nomor WhatsApp/telepon untuk kontak</div>
                    </div>
                    
                    <div class="mb-3">
                        <label class="form-label">Alamat</label>
                        <textarea class="form-control" name="alamat" rows="3" 
                                  placeholder="Alamat lengkap pemilik barang"></textarea>
                    </div>
                    
                    <div class="mb-3">
                        <div class="form-check">
                            <input class="form-check-input" type="checkbox" name="is_aktif" id="addIsAktif" checked>
                            <label class="form-check-label" for="addIsAktif">
                                Aktif (dapat menitipkan barang)
                            </label>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-primary">Tambah Pemilik</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Edit Modal -->
<div class="modal fade" id="editModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title"><i class="bi bi-pencil"></i> Edit Data Pemilik</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form method="POST" action="">
                <div class="modal-body">
                    <input type="hidden" name="action" value="edit">
                    <input type="hidden" name="id_pemilik" id="editId">
                    
                    <div class="mb-3">
                        <label class="form-label">Nama Pemilik *</label>
                        <input type="text" class="form-control" name="nama_pemilik" id="editNama" required>
                    </div>
                    
                    <div class="mb-3">
                        <label class="form-label">No. Telepon</label>
                        <input type="text" class="form-control" name="no_telp" id="editTelp">
                    </div>
                    
                    <div class="mb-3">
                        <label class="form-label">Alamat</label>
                        <textarea class="form-control" name="alamat" id="editAlamat" rows="3"></textarea>
                    </div>
                    
                    <div class="mb-3">
                        <div class="form-check">
                            <input class="form-check-input" type="checkbox" name="is_aktif" id="editIsAktif">
                            <label class="form-check-label" for="editIsAktif">
                                Aktif (dapat menitipkan barang)
                            </label>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-primary">Update Data</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Toggle Status Form -->
<form method="POST" action="" id="toggleForm" style="display: none;">
    <input type="hidden" name="action" value="toggle_status">
    <input type="hidden" name="id_pemilik" id="toggleId">
    <input type="hidden" name="is_aktif" id="toggleAktif">
</form>

<script>
document.addEventListener('DOMContentLoaded', function() {
    // Edit modal handler
    const editButtons = document.querySelectorAll('.btn-edit');
    editButtons.forEach(button => {
        button.addEventListener('click', function() {
            document.getElementById('editId').value = this.getAttribute('data-id');
            document.getElementById('editNama').value = this.getAttribute('data-nama');
            document.getElementById('editTelp').value = this.getAttribute('data-telp');
            document.getElementById('editAlamat').value = this.getAttribute('data-alamat');
            document.getElementById('editIsAktif').checked = this.getAttribute('data-aktif') === '1';
        });
    });
    
    // Toggle status handler
    const toggleButtons = document.querySelectorAll('.btn-toggle');
    toggleButtons.forEach(button => {
        button.addEventListener('click', function() {
            const action = this.getAttribute('data-aktif') === '1' ? 'mengaktifkan' : 'menonaktifkan';
            const nama = this.closest('tr').querySelector('strong').textContent;
            
            if (confirm(`Apakah Anda yakin ingin ${action} pemilik "${nama}"?`)) {
                document.getElementById('toggleId').value = this.getAttribute('data-id');
                document.getElementById('toggleAktif').value = this.getAttribute('data-aktif');
                document.getElementById('toggleForm').submit();
            }
        });
    });
});
</script>

<?php
require_once __DIR__ . '/../../templates/footer.php';
?>