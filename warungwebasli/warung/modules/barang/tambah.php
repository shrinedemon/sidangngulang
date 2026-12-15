<?php
// file: modules/barang/tambah.php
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
    Functions::redirect(BASE_URL . 'modules/auth/login.php');
    exit();
}

// Only admin and gudang can access
if (!in_array($_SESSION['level'], ['admin', 'gudang'])) {
    Functions::redirect(BASE_URL . 'index.php', 'Akses ditolak!', 'error');
}

$db = (new Database())->getConnection();

// Get pemilik for titipan
try {
    $stmt = $db->query("SELECT * FROM pemilik_barang_titipan WHERE is_aktif = 1 ORDER BY nama_pemilik");
    $pemilik = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch(PDOException $e) {
    $pemilik = [];
}

$error = '';

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $kode_barang = Security::sanitize($_POST['kode_barang'] ?? '');
    $nama_barang = Security::sanitize($_POST['nama_barang'] ?? '');
    
    $harga_pokok = $_POST['harga_pokok'] ?? 'Rp 0';
    $harga_jual = $_POST['harga_jual'] ?? 'Rp 0';
    
    $harga_pokok = str_replace(['Rp', '.', ' ', ','], '', $harga_pokok);
    $harga_jual = str_replace(['Rp', '.', ' ', ','], '', $harga_jual);
    
    $harga_pokok = (float)$harga_pokok;
    $harga_jual = (float)$harga_jual;
    
    if (is_nan($harga_pokok)) $harga_pokok = 0;
    if (is_nan($harga_jual)) $harga_jual = 0;
    
    $stok = (int)($_POST['stok'] ?? 0);
    $is_titipan = isset($_POST['is_titipan']) ? 1 : 0;
    $id_pemilik = $is_titipan ? (int)($_POST['id_pemilik'] ?? 0) : null;
    
    if (empty($kode_barang) || empty($nama_barang)) {
        $error = 'Kode dan nama barang harus diisi!';
    } elseif ($harga_jual <= 0) {
        $error = 'Harga jual harus lebih dari 0!';
    } elseif ($harga_jual <= $harga_pokok) {
        $error = 'Harga jual harus lebih besar dari harga pokok!';
    } elseif ($is_titipan && empty($id_pemilik)) {
        $error = 'Pemilik harus dipilih untuk barang titipan!';
    } else {
        try {
            $stmt = $db->prepare("SELECT id_barang FROM barang WHERE kode_barang = ?");
            $stmt->execute([$kode_barang]);
            
            if ($stmt->rowCount() > 0) {
                $error = 'Kode barang sudah digunakan!';
            } else {
                $stmt = $db->prepare("
                    INSERT INTO barang (
                        kode_barang, nama_barang, harga_pokok, harga_jual, stok, 
                        is_titipan, id_pemilik
                    ) VALUES (?, ?, ?, ?, ?, ?, ?)
                ");
                
                $result = $stmt->execute([
                    $kode_barang, $nama_barang, $harga_pokok, $harga_jual, $stok, $is_titipan, $id_pemilik
                ]);
                
                if ($result) {
                    // KODE PENCATAT LOG DISISIPKAN DI SINI
                    Database::logActivity($db, $_SESSION['user_id'], 'create', 'Menambahkan barang baru: ' . $nama_barang);
                    
                    Functions::redirect(BASE_URL . 'modules/barang/index.php', 'Barang berhasil ditambahkan!', 'success');
                } else {
                    $error = 'Gagal menambah barang: Tidak ada baris yang terpengaruh';
                }
            }
        } catch(PDOException $e) {
            $error = 'Gagal menambah barang: ' . $e->getMessage();
        }
    }
    
    $form_data = [
        'kode_barang' => $_POST['kode_barang'] ?? '',
        'nama_barang' => $_POST['nama_barang'] ?? '',
        'harga_pokok' => $_POST['harga_pokok'] ?? 'Rp 0',
        'harga_jual' => $_POST['harga_jual'] ?? 'Rp 0',
        'stok' => $_POST['stok'] ?? '0',
        'is_titipan' => isset($_POST['is_titipan']),
        'id_pemilik' => $_POST['id_pemilik'] ?? ''
    ];
}

require_once __DIR__ . '/../barcode/hpbarcode.php';
$barcodeScanner = new HPBarcodeScanner();

$page_title = 'Tambah Barang - ' . SITE_NAME;
require_once __DIR__ . '/../../templates/header.php';
?>

<div class="container-fluid py-3 mb-5 mb-lg-0">
    <div class="row justify-content-center">
        <div class="col-md-8">
            <div class="card">
                <div class="card-header">
                    <h5 class="card-title mb-0">
                        <i class="bi bi-plus-circle"></i> Tambah Barang Baru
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

                    <form method="POST" action="" id="barangForm" class="form-barang">
                        <div class="row">
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label for="kode_barang" class="form-label">Kode Barang *</label>
                                    <div class="input-group">
                                        <input type="text" class="form-control" id="kode_barang" name="kode_barang" 
                                            value="<?= htmlspecialchars($form_data['kode_barang'] ?? '') ?>" required>
                                        <?php $barcodeScanner->renderScanButton('kode_barang', 'nama_barang', 'btn-outline-success'); ?>
                                        <button class="btn btn-outline-primary btn-generate" type="button" id="btnGenerate" title="Generate Kode Baru">
                                            <i class="bi bi-arrow-repeat"></i> Generate
                                        </button>
                                    </div>
                                    <div class="form-text">
                                        <small><i class="bi bi-info-circle"></i> Scan barcode produk atau generate kode baru</small>
                                    </div>
                                    
                                    <!-- WADAH BARCODE VISUAL -->
                                    <div id="barcodeContainer" class="mt-3 text-center" style="display: none;">
                                        <div class="border p-3 bg-white d-inline-block rounded shadow-sm">
                                            <svg id="barcodeImage"></svg>
                                            <div class="mt-2 text-center">
                                                <button type="button" class="btn btn-sm btn-outline-secondary" onclick="printGeneratedBarcode()">
                                                    <i class="bi bi-printer"></i> Cetak Label
                                                </button>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label for="nama_barang" class="form-label">Nama Barang *</label>
                                    <input type="text" class="form-control" id="nama_barang" name="nama_barang" 
                                           value="<?= htmlspecialchars($form_data['nama_barang'] ?? '') ?>" required>
                                </div>
                            </div>
                        </div>

                        <div class="row">
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label for="harga_pokok" class="form-label">Harga Pokok</label>
                                    <input type="text" class="form-control format-rupiah" id="harga_pokok" name="harga_pokok" 
                                           value="<?= htmlspecialchars($form_data['harga_pokok'] ?? 'Rp 0') ?>">
                                    <div class="form-text">Harga beli / modal</div>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label for="harga_jual" class="form-label">Harga Jual *</label>
                                    <input type="text" class="form-control format-rupiah" id="harga_jual" name="harga_jual" 
                                           value="<?= htmlspecialchars($form_data['harga_jual'] ?? 'Rp 0') ?>" required>
                                    <div id="hargaWarning" class="harga-warning">
                                        <i class="bi bi-exclamation-triangle"></i> Harga jual harus lebih besar!
                                    </div>
                                    <div id="profitInfo" class="profit-info"></div>
                                </div>
                            </div>
                        </div>

                        <div class="mb-3">
                            <label for="stok" class="form-label">Stok Awal *</label>
                            <input type="number" class="form-control" id="stok" name="stok" 
                                   value="<?= htmlspecialchars($form_data['stok'] ?? '0') ?>" min="0" required>
                        </div>

                        <div class="mb-3">
                            <div class="form-check">
                                <input class="form-check-input" type="checkbox" id="is_titipan" name="is_titipan" 
                                       <?= ($form_data['is_titipan'] ?? false) ? 'checked' : '' ?>>
                                <label class="form-check-label fw-bold" for="is_titipan">
                                    <i class="bi bi-box-arrow-in-down"></i> Barang Titipan
                                </label>
                            </div>
                        </div>

                        <div id="titipan_fields" style="display: <?= ($form_data['is_titipan'] ?? false) ? 'block' : 'none' ?>;">
                            <div class="mb-3">
                                <label for="id_pemilik" class="form-label">Pemilik Barang *</label>
                                <select class="form-select" id="id_pemilik" name="id_pemilik" <?= ($form_data['is_titipan'] ?? false) ? 'required' : '' ?>>
                                    <option value="">Pilih Pemilik</option>
                                    <?php foreach ($pemilik as $p): ?>
                                    <option value="<?= $p['id_pemilik'] ?>" 
                                        <?= ($form_data['id_pemilik'] ?? '') == $p['id_pemilik'] ? 'selected' : '' ?>>
                                        <?= htmlspecialchars($p['nama_pemilik']) ?> 
                                    </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                        </div>

                        <div class="d-grid gap-2 d-md-flex justify-content-md-end mt-4">
                            <a href="<?= BASE_URL ?>modules/barang/index.php" class="btn btn-secondary me-md-2">
                                <i class="bi bi-arrow-left"></i> Kembali
                            </a>
                            <button type="submit" class="btn btn-primary" id="submitBtn">
                                <i class="bi bi-plus-circle"></i> Tambah Barang
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>

<?php $barcodeScanner->renderScannerModal('kode_barang', 'nama_barang'); ?>

<!-- 1. FOOTER HARUS DIPANGGIL LEBIH DULU! -->
<?php require_once __DIR__ . '/../../templates/footer.php'; ?>

<!-- 2. LIBRARY JSBARCODE -->
<script src="https://cdn.jsdelivr.net/npm/jsbarcode@3.11.5/dist/JsBarcode.all.min.js"></script>

<!-- 3. KODE LOGIKANYA -->
<script>
$(document).ready(function() {
    $('#is_titipan').change(function() {
        if ($(this).is(':checked')) {
            $('#titipan_fields').slideDown();
            $('#id_pemilik').prop('required', true);
        } else {
            $('#titipan_fields').slideUp();
            $('#id_pemilik').prop('required', false);
        }
        validateHarga();
    });

    function validateHarga() {
        const hargaPokok = removeFormatRupiah($('#harga_pokok').val());
        const hargaJual = removeFormatRupiah($('#harga_jual').val());
        let isValid = true;
        
        if (hargaPokok > 0 && hargaJual > 0 && hargaJual <= hargaPokok) {
            $('#harga_jual').addClass('is-invalid');
            $('#hargaWarning').show();
            isValid = false;
        } else {
            $('#harga_jual').removeClass('is-invalid');
            $('#hargaWarning').hide();
        }
        
        if (hargaPokok > 0 && hargaJual > 0 && hargaJual > hargaPokok) {
            const profit = hargaJual - hargaPokok;
            const margin = ((profit / hargaPokok) * 100).toFixed(1);
            $('#profitInfo').html(`<i class="bi bi-graph-up"></i> Profit: ${formatRupiah(profit.toString())} (${margin}%)`).show();
        } else {
            $('#profitInfo').hide();
        }
        
        $('#submitBtn').prop('disabled', !isValid);
        return isValid;
    }

    $('.format-rupiah').on('input', function() {
        validateHarga();
    });
    
    validateHarga();

    $('#barangForm').on('submit', function(e) {
        const isTitipan = $('#is_titipan').is(':checked');
        const idPemilik = $('#id_pemilik').val();
        
        if (isTitipan && (!idPemilik || idPemilik === '')) {
            e.preventDefault();
            alert('❌ Pemilik barang harus dipilih untuk barang titipan!');
            $('#titipan_fields').slideDown();
            $('#id_pemilik').focus();
            return false;
        }
        if (!validateHarga()) {
            e.preventDefault();
            alert('❌ Harga jual harus lebih besar dari harga pokok!');
            return false;
        }
        return true;
    });

    // ==========================================
    // KODE LOGIKA JSBARCODE (VERSI ROBUST)
    // ==========================================
    let lastBarcodeValue = "";

    function drawBarcode(value) {
        if (typeof JsBarcode === 'function' && value && value.trim() !== '') {
            $('#barcodeContainer').slideDown();
            JsBarcode("#barcodeImage", value, {
                format: "CODE128", 
                width: 2,
                height: 50,
                displayValue: true,
                fontSize: 16,
                margin: 10
            });
        } else {
            $('#barcodeContainer').slideUp();
        }
    }

    // Auto-Watcher
    setInterval(function() {
        let currentValue = $('#kode_barang').val();
        if (currentValue !== lastBarcodeValue) {
            lastBarcodeValue = currentValue;
            drawBarcode(currentValue);
        }
    }, 200);
}); 

// Fungsi Cetak Label
function printGeneratedBarcode() {
    const svgData = document.getElementById('barcodeContainer').innerHTML;
    const printWindow = window.open('', '_blank', 'width=600,height=400');
    
    printWindow.document.write(`
        <html>
            <head>
                <title>Cetak Label Barcode</title>
                <style>
                    body { display: flex; justify-content: center; align-items: center; height: 100vh; margin: 0; }
                    button { display: none !important; }
                </style>
            </head>
            <body>
                ${svgData}
                <script>
                    window.onload = function() { window.print(); setTimeout(function() { window.close(); }, 500); }
                <\/script>
            </body>
        </html>
    `);
    printWindow.document.close();
}
</script>