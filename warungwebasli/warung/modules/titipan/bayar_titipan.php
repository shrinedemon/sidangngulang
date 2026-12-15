<?php
// file: modules/titipan/bayar_titipan.php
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

// Get pemilik list
try {
    $pemilikStmt = $db->query("
        SELECT p.*, 
               COALESCE((
                   SELECT SUM(b.harga_pokok * dp.qty) 
                   FROM penjualan pj 
                   JOIN detail_penjualan dp ON pj.id_penjualan = dp.id_penjualan 
                   JOIN barang b ON dp.id_barang = b.id_barang 
                   WHERE b.id_pemilik = p.id_pemilik 
                   AND pj.status = 'selesai'
               ), 0) as total_penjualan,
               COALESCE((
                   SELECT SUM(pt.total_dibayar) 
                   FROM pembayaran_titipan pt 
                   WHERE pt.id_pemilik = p.id_pemilik
               ), 0) as total_dibayar
        FROM pemilik_barang_titipan p 
        WHERE p.is_aktif = 1
        ORDER BY p.nama_pemilik
    ");
    $pemilikList = $pemilikStmt->fetchAll(PDO::FETCH_ASSOC);
} catch(PDOException $e) {
    $pemilikList = [];
    $error = "Error mengambil data pemilik: " . $e->getMessage();
}

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id_pemilik = (int)($_POST['id_pemilik'] ?? 0);
    $total_dibayar = $_POST['total_dibayar'] ?? '0';
    $tanggal_pembayaran = $_POST['tanggal_pembayaran'] ?? date('Y-m-d');
    $keterangan = Security::sanitize($_POST['keterangan'] ?? '');
    
    // Convert Rupiah format to numeric
    $total_dibayar = str_replace(['Rp', '.', ' ', ','], '', $total_dibayar);
    $total_dibayar = (float)$total_dibayar;
    
    // Validation
    if ($id_pemilik == 0) {
        $error = 'Pilih pemilik terlebih dahulu!';
    } elseif ($total_dibayar <= 0) {
        $error = 'Jumlah pembayaran harus lebih dari 0!';
    } elseif (empty($tanggal_pembayaran)) {
        $error = 'Tanggal pembayaran harus diisi!';
    } else {
        try {
            // Get pemilik data for saldo check
            $pemilik = null;
            foreach ($pemilikList as $p) {
                if ($p['id_pemilik'] == $id_pemilik) {
                    $pemilik = $p;
                    break;
                }
            }
            
            if (!$pemilik) {
                throw new Exception('Pemilik tidak ditemukan!');
            }
            
            $saldo_hutang = $pemilik['total_penjualan'] - $pemilik['total_dibayar'];
            
            // Check if payment exceeds debt
            if ($total_dibayar > $saldo_hutang) {
                $error = "Jumlah pembayaran (Rp " . number_format($total_dibayar, 0, ',', '.') . 
                        ") melebihi saldo hutang (Rp " . number_format($saldo_hutang, 0, ',', '.') . ")";
            } else {
                // Insert pembayaran
                $stmt = $db->prepare("
                    INSERT INTO pembayaran_titipan (
                        id_pemilik, total_dibayar, tanggal_pembayaran, keterangan, id_user
                    ) VALUES (?, ?, ?, ?, ?)
                ");
                
                $result = $stmt->execute([
                    $id_pemilik,
                    $total_dibayar,
                    $tanggal_pembayaran,
                    $keterangan,
                    $_SESSION['user_id']
                ]);
                
                if ($result) {
                    $success = "Pembayaran sebesar Rp " . number_format($total_dibayar, 0, ',', '.') . 
                              " kepada " . $pemilik['nama_pemilik'] . " berhasil dicatat!";
                    
                    // Clear form
                    $_POST = [];
                } else {
                    $error = 'Gagal mencatat pembayaran!';
                }
            }
        } catch(PDOException $e) {
            $error = 'Gagal mencatat pembayaran: ' . $e->getMessage();
        }
    }
}

$page_title = 'Bayar Ke Pemilik - ' . SITE_NAME;
require_once __DIR__ . '/../../templates/header.php';
?>

<div class="container-fluid py-3">
    <div class="row justify-content-center">
        <div class="col-md-8">
            <div class="card">
                <div class="card-header">
                    <h5 class="card-title mb-0">
                        <i class="bi bi-cash-coin"></i> Pembayaran ke Pemilik Barang
                    </h5>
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

                    <form method="POST" action="" id="bayarForm">
                        <div class="row">
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label for="id_pemilik" class="form-label">Pilih Pemilik *</label>
                                    <select class="form-select" id="id_pemilik" name="id_pemilik" required>
                                        <option value="">Pilih Pemilik</option>
                                        <?php foreach ($pemilikList as $pemilik): ?>
                                        <?php 
                                        $saldo_hutang = $pemilik['total_penjualan'] - $pemilik['total_dibayar'];
                                        ?>
                                        <option value="<?= $pemilik['id_pemilik'] ?>" 
                                            <?= ($_POST['id_pemilik'] ?? '') == $pemilik['id_pemilik'] ? 'selected' : '' ?>
                                            data-penjualan="<?= $pemilik['total_penjualan'] ?>"
                                            data-dibayar="<?= $pemilik['total_dibayar'] ?>"
                                            data-saldo="<?= $saldo_hutang ?>">
                                            <?= htmlspecialchars($pemilik['nama_pemilik']) ?> 
                                            (Saldo: Rp <?= number_format($saldo_hutang, 0, ',', '.') ?>)
                                        </option>
                                        <?php endforeach; ?>
                                    </select>
                                    <div class="form-text">Pilih pemilik yang akan dibayar</div>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label for="tanggal_pembayaran" class="form-label">Tanggal Pembayaran *</label>
                                    <input type="date" class="form-control" id="tanggal_pembayaran" name="tanggal_pembayaran" 
                                           value="<?= htmlspecialchars($_POST['tanggal_pembayaran'] ?? date('Y-m-d')) ?>" required>
                                </div>
                            </div>
                        </div>

                        <!-- Saldo Info -->
                        <div id="saldoInfo" class="alert alert-info" style="display: none;">
                            <div class="row">
                                <div class="col-md-4">
                                    <small>Total Penjualan:</small><br>
                                    <strong id="infoPenjualan">Rp 0</strong>
                                </div>
                                <div class="col-md-4">
                                    <small>Total Dibayar:</small><br>
                                    <strong id="infoDibayar" class="text-success">Rp 0</strong>
                                </div>
                                <div class="col-md-4">
                                    <small>Saldo Hutang:</small><br>
                                    <strong id="infoSaldo" class="text-danger">Rp 0</strong>
                                </div>
                            </div>
                        </div>

                        <div class="mb-3">
                            <label for="total_dibayar" class="form-label">Jumlah Pembayaran *</label>
                            <input type="text" class="form-control format-rupiah" id="total_dibayar" name="total_dibayar" 
                                   value="<?= htmlspecialchars($_POST['total_dibayar'] ?? 'Rp 0') ?>" required>
                            <div class="form-text">Masukkan jumlah yang dibayarkan ke pemilik</div>
                        </div>

                        <div class="mb-3">
                            <label for="keterangan" class="form-label">Keterangan</label>
                            <textarea class="form-control" id="keterangan" name="keterangan" rows="3" 
                                      placeholder="Contoh: Pembayaran penjualan bulan Oktober, Pelunasan, dll..."><?= htmlspecialchars($_POST['keterangan'] ?? '') ?></textarea>
                            <div class="form-text">Keterangan tambahan untuk pembayaran</div>
                        </div>

                        <div class="d-grid gap-2 d-md-flex justify-content-md-end">
                            <a href="pemilik.php" class="btn btn-secondary me-md-2">
                                <i class="bi bi-arrow-left"></i> Kembali
                            </a>
                            <button type="submit" class="btn btn-primary" id="submitBtn">
                                <i class="bi bi-cash-coin"></i> Simpan Pembayaran
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const pemilikSelect = document.getElementById('id_pemilik');
    const saldoInfo = document.getElementById('saldoInfo');
    const totalDibayarInput = document.getElementById('total_dibayar');
    
    // Update saldo info when pemilik is selected
    pemilikSelect.addEventListener('change', function() {
        const selectedOption = this.options[this.selectedIndex];
        
        if (selectedOption.value) {
            const penjualan = parseFloat(selectedOption.getAttribute('data-penjualan')) || 0;
            const dibayar = parseFloat(selectedOption.getAttribute('data-dibayar')) || 0;
            const saldo = parseFloat(selectedOption.getAttribute('data-saldo')) || 0;
            
            document.getElementById('infoPenjualan').textContent = 'Rp ' + penjualan.toLocaleString('id-ID');
            document.getElementById('infoDibayar').textContent = 'Rp ' + dibayar.toLocaleString('id-ID');
            document.getElementById('infoSaldo').textContent = 'Rp ' + saldo.toLocaleString('id-ID');
            
            saldoInfo.style.display = 'block';
            
            // Auto-set payment amount to remaining balance
            if (saldo > 0) {
                totalDibayarInput.value = 'Rp ' + saldo.toLocaleString('id-ID');
            }
        } else {
            saldoInfo.style.display = 'none';
        }
    });
    
    // Trigger change on page load if there's a selected value
    if (pemilikSelect.value) {
        pemilikSelect.dispatchEvent(new Event('change'));
    }
    
    // Form validation
    document.getElementById('bayarForm').addEventListener('submit', function(e) {
        const totalDibayar = removeFormatRupiah(totalDibayarInput.value);
        const saldoElement = document.getElementById('infoSaldo');
        const saldo = saldoElement ? removeFormatRupiah(saldoElement.textContent) : 0;
        
        if (totalDibayar <= 0) {
            e.preventDefault();
            alert('❌ Jumlah pembayaran harus lebih dari 0!');
            totalDibayarInput.focus();
            return false;
        }
        
        if (totalDibayar > saldo) {
            e.preventDefault();
            alert('❌ Jumlah pembayaran melebihi saldo hutang!');
            totalDibayarInput.focus();
            return false;
        }
        
        if (!confirm('Apakah Anda yakin ingin menyimpan pembayaran ini?')) {
            e.preventDefault();
            return false;
        }
        
        return true;
    });
});
</script>

<?php
require_once __DIR__ . '/../../templates/footer.php';
?>