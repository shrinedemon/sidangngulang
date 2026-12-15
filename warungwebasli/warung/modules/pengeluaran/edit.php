<?php
// file: modules/pengeluaran/edit.php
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

// Get pengeluaran ID from URL
$id_pengeluaran = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if ($id_pengeluaran == 0) {
    Functions::redirect('index.php', 'Pengeluaran tidak valid!', 'error');
}

// Get pengeluaran data
try {
    $stmt = $db->prepare("
        SELECT p.*, u.nama_user 
        FROM pengeluaran p 
        LEFT JOIN user u ON p.id_user = u.id_user 
        WHERE p.id_pengeluaran = ?
    ");
    $stmt->execute([$id_pengeluaran]);
    $pengeluaran = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$pengeluaran) {
        Functions::redirect('index.php', 'Pengeluaran tidak ditemukan!', 'error');
    }
} catch(PDOException $e) {
    Functions::redirect('index.php', 'Error: ' . $e->getMessage(), 'error');
}

$error = '';
$success = '';

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $jenis = Security::sanitize($_POST['jenis'] ?? '');
    $keterangan = Security::sanitize($_POST['keterangan'] ?? '');
    $jumlah = $_POST['jumlah'] ?? '0';
    $tanggal = $_POST['tanggal'] ?? '';
    
    // Convert Rupiah format to numeric
    $jumlah = str_replace(['Rp', '.', ' ', ','], '', $jumlah);
    $jumlah = (float)$jumlah;
    
    // Validation
    if (empty($jenis)) {
        $error = 'Jenis pengeluaran harus dipilih!';
    } elseif (empty($keterangan)) {
        $error = 'Keterangan harus diisi!';
    } elseif ($jumlah <= 0) {
        $error = 'Jumlah pengeluaran harus lebih dari 0!';
    } elseif (empty($tanggal)) {
        $error = 'Tanggal harus diisi!';
    } else {
        try {
            // Update pengeluaran
            $stmt = $db->prepare("
                UPDATE pengeluaran SET 
                    jenis = ?, keterangan = ?, jumlah = ?, tanggal = ?
                WHERE id_pengeluaran = ?
            ");
            
            $result = $stmt->execute([
                $jenis,
                $keterangan,
                $jumlah,
                $tanggal,
                $id_pengeluaran
            ]);
            
            if ($result) {
                Functions::logActivity("Mengubah data pengeluaran: {$keterangan} (Rp " . number_format($jumlah, 0, ',', '.') . ")", 'update', 'pengeluaran');
                Functions::redirect('index.php', 'Pengeluaran berhasil diupdate!', 'success');
            } else {
                $error = 'Gagal update pengeluaran: Tidak ada baris yang terpengaruh';
            }
        } catch(PDOException $e) {
            $error = 'Gagal update pengeluaran: ' . $e->getMessage();
        }
    }
}

// Jenis options
$jenisOptions = [
    'gaji' => 'Gaji Karyawan',
    'listrik' => 'Listrik',
    'air' => 'Air',
    'sewa' => 'Sewa',
    'sampah' => 'Sampah',
    'lainnya' => 'Lainnya'
];

$page_title = 'Edit Pengeluaran - ' . SITE_NAME;
require_once __DIR__ . '/../../templates/header.php';
?>

<div class="container-fluid py-3">
    <div class="row justify-content-center">
        <div class="col-md-8">
            <div class="card">
                <div class="card-header">
                    <h5 class="card-title mb-0">
                        <i class="bi bi-pencil"></i> Edit Pengeluaran
                    </h5>
                </div>
                <div class="card-body">
                    <!-- Current Info -->
                    <div class="alert alert-info">
                        <i class="bi bi-info-circle"></i>
                        <strong>Info:</strong> Data dibuat oleh 
                        <strong><?= htmlspecialchars($pengeluaran['nama_user'] ?? 'System') ?></strong>
                        pada <?= date('d/m/Y H:i', strtotime($pengeluaran['created_at'])) ?>
                    </div>

                    <?php if ($error): ?>
                    <div class="alert alert-danger alert-dismissible fade show" role="alert">
                        <i class="bi bi-exclamation-triangle me-2"></i>
                        <?= $error ?>
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                    </div>
                    <?php endif; ?>

                    <form method="POST" action="" id="pengeluaranForm">
                        <div class="row">
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label for="tanggal" class="form-label">Tanggal Pengeluaran *</label>
                                    <input type="date" class="form-control" id="tanggal" name="tanggal" 
                                           value="<?= htmlspecialchars($_POST['tanggal'] ?? $pengeluaran['tanggal']) ?>" required>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label for="jenis" class="form-label">Jenis Pengeluaran *</label>
                                    <select class="form-select" id="jenis" name="jenis" required>
                                        <option value="">Pilih Jenis</option>
                                        <?php foreach ($jenisOptions as $value => $label): ?>
                                        <option value="<?= $value ?>" 
                                            <?= (($_POST['jenis'] ?? $pengeluaran['jenis']) == $value ? 'selected' : '') ?>>
                                            <?= $label ?>
                                        </option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                            </div>
                        </div>

                        <div class="mb-3">
                            <label for="keterangan" class="form-label">Keterangan *</label>
                            <textarea class="form-control" id="keterangan" name="keterangan" rows="3" 
                                      placeholder="Contoh: Gaji kasir bulan Januari, Bayar listrik tok, Beli plastik kemasan, dll..." 
                                      required><?= htmlspecialchars($_POST['keterangan'] ?? $pengeluaran['keterangan']) ?></textarea>
                            <div class="form-text">Jelaskan detail pengeluaran dengan jelas</div>
                        </div>

                        <div class="mb-3">
                            <label for="jumlah" class="form-label">Jumlah Pengeluaran *</label>
                            <input type="text" class="form-control format-rupiah" id="jumlah" name="jumlah" 
                                   value="Rp <?= number_format($_POST['jumlah'] ?? $pengeluaran['jumlah'], 0, ',', '.') ?>" required>
                            <div class="form-text">Masukkan jumlah pengeluaran dalam Rupiah</div>
                        </div>

                        <div class="d-grid gap-2 d-md-flex justify-content-md-end">
                            <a href="index.php" class="btn btn-secondary me-md-2">
                                <i class="bi bi-arrow-left"></i> Kembali
                            </a>
                            <button type="submit" class="btn btn-primary" id="submitBtn">
                                <i class="bi bi-check-lg"></i> Update Pengeluaran
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
$(document).ready(function() {
    // Validasi form sebelum submit
    $('#pengeluaranForm').on('submit', function(e) {
        const jumlah = removeFormatRupiah($('#jumlah').val());
        const keterangan = $('#keterangan').val().trim();
        
        if (jumlah <= 0) {
            e.preventDefault();
            alert('❌ Jumlah pengeluaran harus lebih dari 0!');
            $('#jumlah').focus();
            return false;
        }
        
        if (keterangan.length < 5) {
            e.preventDefault();
            alert('❌ Keterangan harus diisi dengan jelas (minimal 5 karakter)!');
            $('#keterangan').focus();
            return false;
        }
        
        return true;
    });

    // Auto-focus ke keterangan setelah page load
    setTimeout(() => {
        $('#keterangan').focus();
    }, 500);
});
</script>

<?php
require_once __DIR__ . '/../../templates/footer.php';
?>