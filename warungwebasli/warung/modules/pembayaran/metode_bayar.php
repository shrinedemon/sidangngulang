<?php
// file: modules/pembayaran/metode_bayar.php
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

// Only admin can access metode bayar
if ($_SESSION['level'] !== 'admin') {
    Functions::redirect('../../index.php', 'Akses ditolak!', 'error');
}

$db = (new Database())->getConnection();

$error = '';
$success = '';

// Handle form submission for adding/editing
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    
    if ($action === 'add') {
        // Add new metode bayar
        $nama_metode = Security::sanitize($_POST['nama_metode'] ?? '');
        $kode_metode = Security::sanitize($_POST['kode_metode'] ?? '');
        $charge_persen = (float)($_POST['charge_persen'] ?? 0);
        $charge_flat = (float)($_POST['charge_flat'] ?? 0);
        $is_aktif = isset($_POST['is_aktif']) ? 1 : 0;
        
        // Validation
        if (empty($nama_metode) || empty($kode_metode)) {
            $error = 'Nama dan kode metode harus diisi!';
        } else {
            try {
                // Check if kode_metode already exists
                $stmt = $db->prepare("SELECT id_metode FROM metode_bayar WHERE kode_metode = ?");
                $stmt->execute([$kode_metode]);
                
                if ($stmt->rowCount() > 0) {
                    $error = 'Kode metode sudah digunakan!';
                } else {
                    // Insert new metode bayar
                    $stmt = $db->prepare("
                        INSERT INTO metode_bayar (
                            nama_metode, kode_metode, charge_persen, charge_flat, is_aktif
                        ) VALUES (?, ?, ?, ?, ?)
                    ");
                    
                    $result = $stmt->execute([
                        $nama_metode,
                        $kode_metode,
                        $charge_persen,
                        $charge_flat,
                        $is_aktif
                    ]);
                    
                    if ($result) {
                        $success = 'Metode pembayaran berhasil ditambahkan!';
                    } else {
                        $error = 'Gagal menambah metode pembayaran!';
                    }
                }
            } catch(PDOException $e) {
                $error = 'Gagal menambah metode pembayaran: ' . $e->getMessage();
            }
        }
    }
    elseif ($action === 'edit') {
        // Edit existing metode bayar
        $id_metode = (int)($_POST['id_metode'] ?? 0);
        $nama_metode = Security::sanitize($_POST['nama_metode'] ?? '');
        $kode_metode = Security::sanitize($_POST['kode_metode'] ?? '');
        $charge_persen = (float)($_POST['charge_persen'] ?? 0);
        $charge_flat = (float)($_POST['charge_flat'] ?? 0);
        $is_aktif = isset($_POST['is_aktif']) ? 1 : 0;
        
        // Validation
        if ($id_metode == 0) {
            $error = 'ID metode tidak valid!';
        } elseif (empty($nama_metode) || empty($kode_metode)) {
            $error = 'Nama dan kode metode harus diisi!';
        } else {
            try {
                // Check if kode_metode already exists (excluding current)
                $stmt = $db->prepare("SELECT id_metode FROM metode_bayar WHERE kode_metode = ? AND id_metode != ?");
                $stmt->execute([$kode_metode, $id_metode]);
                
                if ($stmt->rowCount() > 0) {
                    $error = 'Kode metode sudah digunakan!';
                } else {
                    // Update metode bayar
                    $stmt = $db->prepare("
                        UPDATE metode_bayar SET 
                            nama_metode = ?, kode_metode = ?, charge_persen = ?, charge_flat = ?, is_aktif = ?
                        WHERE id_metode = ?
                    ");
                    
                    $result = $stmt->execute([
                        $nama_metode,
                        $kode_metode,
                        $charge_persen,
                        $charge_flat,
                        $is_aktif,
                        $id_metode
                    ]);
                    
                    if ($result) {
                        $success = 'Metode pembayaran berhasil diupdate!';
                    } else {
                        $error = 'Gagal update metode pembayaran!';
                    }
                }
            } catch(PDOException $e) {
                $error = 'Gagal update metode pembayaran: ' . $e->getMessage();
            }
        }
    }
    elseif ($action === 'toggle_status') {
        // Toggle aktif/nonaktif
        $id_metode = (int)($_POST['id_metode'] ?? 0);
        $is_aktif = (int)($_POST['is_aktif'] ?? 0);
        
        try {
            $stmt = $db->prepare("UPDATE metode_bayar SET is_aktif = ? WHERE id_metode = ?");
            $stmt->execute([$is_aktif, $id_metode]);
            $success = 'Status metode pembayaran berhasil diupdate!';
        } catch(PDOException $e) {
            $error = 'Gagal update status: ' . $e->getMessage();
        }
    }
}

// Get all metode bayar
try {
    $stmt = $db->query("SELECT * FROM metode_bayar ORDER BY is_aktif DESC, nama_metode");
    $metode_bayar = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch(PDOException $e) {
    $metode_bayar = [];
    $error = "Error mengambil data metode bayar: " . $e->getMessage();
}

// Count stats
$total_metode = count($metode_bayar);
$aktif_metode = count(array_filter($metode_bayar, function($m) { return $m['is_aktif'] == 1; }));

$page_title = 'Metode Pembayaran - ' . SITE_NAME;
require_once __DIR__ . '/../../templates/header.php';
?>

<div class="container-fluid py-3">
    <div class="row">
        <div class="col-12">
            <div class="card">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <h5 class="card-title mb-0">
                        <i class="bi bi-credit-card"></i> Metode Pembayaran
                    </h5>
                    <div>
                        <button type="button" class="btn btn-success btn-sm" data-bs-toggle="modal" data-bs-target="#addModal">
                            <i class="bi bi-plus-circle"></i> Tambah Metode
                        </button>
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
                                            <h6 class="card-title">Total Metode</h6>
                                            <h3><?= number_format($total_metode) ?></h3>
                                        </div>
                                        <div class="align-self-center">
                                            <i class="bi bi-credit-card display-4 opacity-50"></i>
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
                                            <h6 class="card-title">Aktif</h6>
                                            <h3><?= number_format($aktif_metode) ?></h3>
                                        </div>
                                        <div class="align-self-center">
                                            <i class="bi bi-check-circle display-4 opacity-50"></i>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="card bg-secondary text-white">
                                <div class="card-body">
                                    <div class="d-flex justify-content-between">
                                        <div>
                                            <h6 class="card-title">Nonaktif</h6>
                                            <h3><?= number_format($total_metode - $aktif_metode) ?></h3>
                                        </div>
                                        <div class="align-self-center">
                                            <i class="bi bi-x-circle display-4 opacity-50"></i>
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

                    <!-- Metode Bayar Table -->
                    <div class="table-responsive">
                        <table class="table table-striped table-bordered table-hover">
                            <thead class="table-dark">
                                <tr>
                                    <th width="50">#</th>
                                    <th>Nama Metode</th>
                                    <th width="120">Kode</th>
                                    <th width="120">Charge %</th>
                                    <th width="120">Charge Flat</th>
                                    <th width="100">Status</th>
                                    <th width="150">Aksi</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (empty($metode_bayar)): ?>
                                <tr>
                                    <td colspan="7" class="text-center text-muted py-4">
                                        <i class="bi bi-credit-card display-4 d-block mb-2"></i>
                                        Tidak ada data metode pembayaran
                                        <br>
                                        <button type="button" class="btn btn-primary btn-sm mt-2" data-bs-toggle="modal" data-bs-target="#addModal">
                                            <i class="bi bi-plus-circle"></i> Tambah Metode Pertama
                                        </button>
                                    </td>
                                </tr>
                                <?php else: ?>
                                <?php foreach ($metode_bayar as $index => $row): ?>
                                <tr>
                                    <td><?= $index + 1 ?></td>
                                    <td>
                                        <strong><?= htmlspecialchars($row['nama_metode']) ?></strong>
                                        <br>
                                        <small class="text-muted">
                                            Dibuat: <?= date('d/m/Y H:i', strtotime($row['created_at'])) ?>
                                        </small>
                                    </td>
                                    <td>
                                        <code><?= htmlspecialchars($row['kode_metode']) ?></code>
                                    </td>
                                    <td class="text-center">
                                        <?php if ($row['charge_persen'] > 0): ?>
                                            <span class="badge bg-warning"><?= number_format($row['charge_persen'], 2) ?>%</span>
                                        <?php else: ?>
                                            <span class="badge bg-secondary">0%</span>
                                        <?php endif; ?>
                                    </td>
                                    <td class="text-center">
                                        <?php if ($row['charge_flat'] > 0): ?>
                                            <span class="badge bg-info">Rp <?= number_format($row['charge_flat'], 0, ',', '.') ?></span>
                                        <?php else: ?>
                                            <span class="badge bg-secondary">Rp 0</span>
                                        <?php endif; ?>
                                    </td>
                                    <td class="text-center">
                                        <?php if ($row['is_aktif']): ?>
                                            <span class="badge bg-success">Aktif</span>
                                        <?php else: ?>
                                            <span class="badge bg-secondary">Nonaktif</span>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <div class="btn-group btn-group-sm">
                                            <button type="button" class="btn btn-outline-primary btn-edit" 
                                                    data-bs-toggle="modal" data-bs-target="#editModal"
                                                    data-id="<?= $row['id_metode'] ?>"
                                                    data-nama="<?= htmlspecialchars($row['nama_metode']) ?>"
                                                    data-kode="<?= htmlspecialchars($row['kode_metode']) ?>"
                                                    data-charge-persen="<?= $row['charge_persen'] ?>"
                                                    data-charge-flat="<?= $row['charge_flat'] ?>"
                                                    data-aktif="<?= $row['is_aktif'] ?>"
                                                    title="Edit">
                                                <i class="bi bi-pencil"></i>
                                            </button>
                                            
                                            <?php if ($row['is_aktif']): ?>
                                                <button type="button" class="btn btn-outline-warning btn-toggle" 
                                                        data-id="<?= $row['id_metode'] ?>" data-aktif="0"
                                                        title="Nonaktifkan">
                                                    <i class="bi bi-pause"></i>
                                                </button>
                                            <?php else: ?>
                                                <button type="button" class="btn btn-outline-success btn-toggle" 
                                                        data-id="<?= $row['id_metode'] ?>" data-aktif="1"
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
                <h5 class="modal-title"><i class="bi bi-plus-circle"></i> Tambah Metode Pembayaran</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form method="POST" action="">
                <div class="modal-body">
                    <input type="hidden" name="action" value="add">
                    
                    <div class="mb-3">
                        <label class="form-label">Nama Metode *</label>
                        <input type="text" class="form-control" name="nama_metode" 
                               placeholder="Contoh: DANA, QRIS, OVO, Transfer BCA" required>
                        <div class="form-text">Nama yang akan ditampilkan di kasir</div>
                    </div>
                    
                    <div class="mb-3">
                        <label class="form-label">Kode Metode *</label>
                        <input type="text" class="form-control" name="kode_metode" 
                               placeholder="Contoh: dana, qris, ovo, bca" required>
                        <div class="form-text">Kode unik untuk sistem (huruf kecil, tanpa spasi)</div>
                    </div>
                    
                    <div class="row">
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label class="form-label">Charge Persen (%)</label>
                                <input type="number" class="form-control" name="charge_persen" 
                                       step="0.01" min="0" max="10" value="0">
                                <div class="form-text">Biaya dalam persen (contoh: 0.7 untuk 0.7%)</div>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label class="form-label">Charge Flat (Rp)</label>
                                <input type="number" class="form-control" name="charge_flat" 
                                       min="0" value="0">
                                <div class="form-text">Biaya flat dalam Rupiah</div>
                            </div>
                        </div>
                    </div>
                    
                    <div class="mb-3">
                        <div class="form-check">
                            <input class="form-check-input" type="checkbox" name="is_aktif" id="addIsAktif" checked>
                            <label class="form-check-label" for="addIsAktif">
                                Aktif (tampilkan di kasir)
                            </label>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-primary">Tambah Metode</button>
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
                <h5 class="modal-title"><i class="bi bi-pencil"></i> Edit Metode Pembayaran</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form method="POST" action="">
                <div class="modal-body">
                    <input type="hidden" name="action" value="edit">
                    <input type="hidden" name="id_metode" id="editId">
                    
                    <div class="mb-3">
                        <label class="form-label">Nama Metode *</label>
                        <input type="text" class="form-control" name="nama_metode" id="editNama" required>
                    </div>
                    
                    <div class="mb-3">
                        <label class="form-label">Kode Metode *</label>
                        <input type="text" class="form-control" name="kode_metode" id="editKode" required>
                    </div>
                    
                    <div class="row">
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label class="form-label">Charge Persen (%)</label>
                                <input type="number" class="form-control" name="charge_persen" id="editChargePersen"
                                       step="0.01" min="0" max="10">
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label class="form-label">Charge Flat (Rp)</label>
                                <input type="number" class="form-control" name="charge_flat" id="editChargeFlat"
                                       min="0">
                            </div>
                        </div>
                    </div>
                    
                    <div class="mb-3">
                        <div class="form-check">
                            <input class="form-check-input" type="checkbox" name="is_aktif" id="editIsAktif">
                            <label class="form-check-label" for="editIsAktif">
                                Aktif (tampilkan di kasir)
                            </label>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-primary">Update Metode</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Toggle Status Form -->
<form method="POST" action="" id="toggleForm" style="display: none;">
    <input type="hidden" name="action" value="toggle_status">
    <input type="hidden" name="id_metode" id="toggleId">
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
            document.getElementById('editKode').value = this.getAttribute('data-kode');
            document.getElementById('editChargePersen').value = this.getAttribute('data-charge-persen');
            document.getElementById('editChargeFlat').value = this.getAttribute('data-charge-flat');
            document.getElementById('editIsAktif').checked = this.getAttribute('data-aktif') === '1';
        });
    });
    
    // Toggle status handler
    const toggleButtons = document.querySelectorAll('.btn-toggle');
    toggleButtons.forEach(button => {
        button.addEventListener('click', function() {
            if (confirm('Apakah Anda yakin ingin mengubah status metode pembayaran ini?')) {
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