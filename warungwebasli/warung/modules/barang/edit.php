<?php
// file: modules/barang/edit.php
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

// Get barang ID from URL
$id_barang = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if ($id_barang == 0) {
    Functions::redirect('index.php', 'Barang tidak valid!', 'error');
}

// Get barang data
try {
    $stmt = $db->prepare("
        SELECT b.*, p.nama_pemilik 
        FROM barang b 
        LEFT JOIN pemilik_barang_titipan p ON b.id_pemilik = p.id_pemilik 
        WHERE b.id_barang = ?
    ");
    $stmt->execute([$id_barang]);
    $barang = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$barang) {
        Functions::redirect('index.php', 'Barang tidak ditemukan!', 'error');
    }
} catch(PDOException $e) {
    Functions::redirect('index.php', 'Error: ' . $e->getMessage(), 'error');
}

// Get pemilik for titipan
try {
    $stmt = $db->query("SELECT * FROM pemilik_barang_titipan WHERE is_aktif = 1 ORDER BY nama_pemilik");
    $pemilik = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch(PDOException $e) {
    $pemilik = [];
}

$error = '';

// Handle form submission
if ($_POST) {
    $kode_barang = Security::sanitize($_POST['kode_barang'] ?? '');
    $nama_barang = Security::sanitize($_POST['nama_barang'] ?? '');
    
    // Handle harga format conversion - YANG BARU
    $harga_pokok = $_POST['harga_pokok'] ?? 'Rp 0';
    $harga_jual = $_POST['harga_jual'] ?? 'Rp 0';
    
    // Convert Rupiah format to numeric - handle "Rp 0"
    $harga_pokok = str_replace(['Rp', '.', ' ', ','], '', $harga_pokok);
    $harga_jual = str_replace(['Rp', '.', ' ', ','], '', $harga_jual);
    
    // Convert to float, "0" jika empty
    $harga_pokok = (float)$harga_pokok;
    $harga_jual = (float)$harga_jual;
    
    // Jika hasilnya NaN, set ke 0
    if (is_nan($harga_pokok)) $harga_pokok = 0;
    if (is_nan($harga_jual)) $harga_jual = 0;
    
    $stok = (int)($_POST['stok'] ?? 0);
    $is_titipan = isset($_POST['is_titipan']) ? 1 : 0;
    $id_pemilik = $is_titipan ? (int)($_POST['id_pemilik'] ?? 0) : null;
    
    // Validation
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
            // Check if kode barang already exists (excluding current barang)
            $stmt = $db->prepare("SELECT id_barang FROM barang WHERE kode_barang = ? AND id_barang != ?");
            $stmt->execute([$kode_barang, $id_barang]);
            
            if ($stmt->rowCount() > 0) {
                $error = 'Kode barang sudah digunakan!';
            } else {
                // Update barang
                $stmt = $db->prepare("
                    UPDATE barang SET 
                        kode_barang = ?, nama_barang = ?, harga_pokok = ?, harga_jual = ?, stok = ?,
                        is_titipan = ?, id_pemilik = ?, updated_at = NOW()
                    WHERE id_barang = ?
                ");
                
                $stmt->execute([
                    $kode_barang, $nama_barang, $harga_pokok, $harga_jual, $stok,
                    $is_titipan, $id_pemilik, $id_barang
                ]);
                
                // KODE PENCATAT LOG DISISIPKAN DI SINI
                Database::logActivity($db, $_SESSION['user_id'], 'update', 'Mengubah data barang: ' . $nama_barang);
                
                Functions::redirect('index.php', 'Barang berhasil diupdate!', 'success');
            }
        } catch(PDOException $e) {
            $error = 'Gagal update barang: ' . $e->getMessage();
        }
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit Barang - <?= SITE_NAME ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css">
    <link rel="stylesheet" href="../../assets/css/style.css">
    <style>
        .harga-warning {
            display: none;
            color: #dc3545;
            font-size: 0.875rem;
            margin-top: 0.25rem;
        }
        .profit-info {
            color: #198754;
            font-size: 0.875rem;
            margin-top: 0.25rem;
        }
        .titipan-note {
            background-color: #fff3cd;
            border: 1px solid #ffeaa7;
            border-radius: 0.375rem;
            padding: 0.75rem;
            margin-bottom: 1rem;
        }
        .current-pemilik {
            background-color: #e7f3ff;
            border-radius: 0.375rem;
            padding: 0.5rem;
            margin-bottom: 0.5rem;
        }
        .field-required::after {
            content: " *";
            color: #dc3545;
        }
        .format-rupiah {
            font-family: 'Courier New', monospace;
            font-weight: 500;
            letter-spacing: 0.5px;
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
                <a class="nav-link text-center active" href="../../modules/barang/index.php">
                    <i class="bi bi-box-seam d-block"></i>
                    <small>Barang</small>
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
        <div class="row justify-content-center">
            <div class="col-md-8">
                <div class="card">
                    <div class="card-header">
                        <h5 class="card-title mb-0">
                            <i class="bi bi-pencil"></i> Edit Barang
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

                        <!-- Current Info -->
                        <?php if ($barang['is_titipan']): ?>
                        <div class="current-pemilik">
                            <i class="bi bi-info-circle"></i>
                            <strong>Barang Titipan</strong> - 
                            Pemilik: <?= $barang['nama_pemilik'] ?? 'Tidak diketahui' ?>
                        </div>
                        <?php endif; ?>

                        <form method="POST" action="" id="barangForm">
                            <div class="row">
                                <div class="col-md-6">
                                    <div class="mb-3">
                                        <label for="kode_barang" class="form-label field-required">Kode Barang</label>
                                        
                                        <!-- KOTAK INPUT DAN TOMBOL GENERATE (BARU) -->
                                        <div class="input-group">
                                            <input type="text" class="form-control" id="kode_barang" name="kode_barang" 
                                                value="<?= htmlspecialchars($_POST['kode_barang'] ?? $barang['kode_barang']) ?>" required>
                                            <button class="btn btn-outline-primary btn-generate" type="button" id="btnGenerate" title="Generate Kode Baru">
                                                <i class="bi bi-arrow-repeat"></i> Generate
                                            </button>
                                        </div>
                                        <div class="form-text">Kode unik untuk barang</div>

                                        <!-- WADAH BARCODE VISUAL (BARU) -->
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
                                        <label for="nama_barang" class="form-label field-required">Nama Barang</label>
                                        <input type="text" class="form-control" id="nama_barang" name="nama_barang" 
                                               value="<?= htmlspecialchars($_POST['nama_barang'] ?? $barang['nama_barang']) ?>" required>
                                    </div>
                                </div>
                            </div>

                            <div class="row">
                                <div class="col-md-6">
                                    <div class="mb-3">
                                        <label for="harga_pokok" class="form-label">Harga Pokok</label>
                                        <input type="text" class="form-control format-rupiah" id="harga_pokok" name="harga_pokok" 
                                               value="Rp <?= number_format($_POST['harga_pokok'] ?? $barang['harga_pokok'], 0, ',', '.') ?>">
                                        <div class="form-text">Harga dari penitip (untuk titipan) / Harga beli (untuk barang sendiri)</div>
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="mb-3">
                                        <label for="harga_jual" class="form-label field-required">Harga Jual</label>
                                        <input type="text" class="form-control format-rupiah" id="harga_jual" name="harga_jual" 
                                               value="Rp <?= number_format($_POST['harga_jual'] ?? $barang['harga_jual'], 0, ',', '.') ?>" required>
                                        <div id="hargaWarning" class="harga-warning">
                                            <i class="bi bi-exclamation-triangle"></i> Harga jual harus lebih besar dari harga pokok!
                                        </div>
                                        <div id="profitInfo" class="profit-info"></div>
                                    </div>
                                </div>
                            </div>

                            <div class="mb-3">
                                <label for="stok" class="form-label field-required">Stok</label>
                                <input type="number" class="form-control" id="stok" name="stok" 
                                       value="<?= htmlspecialchars($_POST['stok'] ?? $barang['stok']) ?>" min="0" required>
                            </div>

                            <div class="mb-3">
                                <div class="form-check">
                                    <input class="form-check-input" type="checkbox" id="is_titipan" name="is_titipan" 
                                           <?= (($_POST['is_titipan'] ?? $barang['is_titipan']) ? 'checked' : '') ?>>
                                    <label class="form-check-label fw-bold" for="is_titipan">
                                        <i class="bi bi-box-arrow-in-down"></i> Barang Titipan
                                    </label>
                                </div>
                                <div class="form-text">
                                    Centang jika barang titipan
                                </div>
                            </div>

                            <div id="titipan_fields" style="display: <?= (($_POST['is_titipan'] ?? $barang['is_titipan']) ? 'block' : 'none') ?>;">
                                <div class="titipan-note">
                                    <i class="bi bi-info-circle"></i> 
                                    <strong>Barang Titipan:</strong> Barang milik orang lain yang dijual di toko. 
                                    Harga pokok adalah harga dari pemilik barang.
                                </div>
                                
                                <div class="mb-3">
                                    <label for="id_pemilik" class="form-label" id="label_pemilik">Pemilik Barang</label>
                                    <select class="form-select" id="id_pemilik" name="id_pemilik">
                                        <option value="">Pilih Pemilik</option>
                                        <?php foreach ($pemilik as $p): ?>
                                        <option value="<?= $p['id_pemilik'] ?>" 
                                            <?= (($_POST['id_pemilik'] ?? $barang['id_pemilik']) == $p['id_pemilik'] ? 'selected' : '') ?>>
                                            <?= $p['nama_pemilik'] ?> 
                                            <?php if ($p['no_telp']): ?>
                                                (<?= $p['no_telp'] ?>)
                                            <?php endif; ?>
                                        </option>
                                        <?php endforeach; ?>
                                    </select>
                                    <?php if (empty($pemilik)): ?>
                                    <div class="form-text text-warning">
                                        <i class="bi bi-exclamation-triangle"></i>
                                        Belum ada data pemilik. 
                                        <a href="../titipan/pemilik.php" class="text-warning">Tambah pemilik dulu</a>
                                    </div>
                                    <?php endif; ?>
                                </div>
                            </div>

                            <div class="d-grid gap-2 d-md-flex justify-content-md-end">
                                <a href="index.php" class="btn btn-secondary me-md-2">
                                    <i class="bi bi-arrow-left"></i> Kembali
                                </a>
                                <button type="submit" class="btn btn-primary" id="submitBtn">
                                    <i class="bi bi-check-lg"></i> Update Barang
                                </button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Bootstrap JS -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <!-- jQuery -->
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <!-- Load main.js functions -->
    <script src="../../assets/js/main.js"></script>
    
    <!-- LIBRARY JSBARCODE (BARU) -->
    <script src="https://cdn.jsdelivr.net/npm/jsbarcode@3.11.5/dist/JsBarcode.all.min.js"></script>

    <script>
        $(document).ready(function() {
            console.log('Edit barang loaded with main.js functions');
            
            // Toggle titipan fields - TANPA MENGUNCI HARGA POKOK
            $('#is_titipan').change(function() {
                if ($(this).is(':checked')) {
                    $('#titipan_fields').slideDown();
                    $('#id_pemilik').prop('required', true);
                    $('#label_pemilik').addClass('field-required');
                    // Harga pokok TIDAK dikunci, bisa diinput harga dari penitip
                } else {
                    $('#titipan_fields').slideUp();
                    $('#id_pemilik').prop('required', false);
                    $('#label_pemilik').removeClass('field-required');
                    // Harga pokok tetap bisa diedit
                }
                validateHarga();
            });

            // Real-time validation untuk harga
            function validateHarga() {
                const hargaPokok = removeFormatRupiah($('#harga_pokok').val());
                const hargaJual = removeFormatRupiah($('#harga_jual').val());
                const isTitipan = $('#is_titipan').is(':checked');
                
                let isValid = true;
                
                // Validasi harga jual vs harga pokok
                if (hargaPokok > 0 && hargaJual > 0 && hargaJual <= hargaPokok) {
                    $('#harga_jual').addClass('is-invalid');
                    $('#hargaWarning').show();
                    isValid = false;
                } else {
                    $('#harga_jual').removeClass('is-invalid');
                    $('#hargaWarning').hide();
                }
                
                // Hitung profit margin
                if (hargaPokok > 0 && hargaJual > 0 && hargaJual > hargaPokok) {
                    const profit = hargaJual - hargaPokok;
                    const margin = ((profit / hargaPokok) * 100).toFixed(1);
                    $('#profitInfo').html(`<i class="bi bi-graph-up"></i> Profit: ${formatRupiah(profit.toString())} (${margin}%)`).show();
                } else {
                    $('#profitInfo').hide();
                }
                
                // Enable/disable submit button
                $('#submitBtn').prop('disabled', !isValid);
                
                return isValid;
            }

            // Panggil validasi saat input berubah
            $('.format-rupiah').on('input', function() {
                validateHarga();
            });

            // Panggil validasi saat halaman load
            validateHarga();

            // Validasi sebelum submit form
            $('#barangForm').on('submit', function(e) {
                const isTitipan = $('#is_titipan').is(':checked');
                const idPemilik = $('#id_pemilik').val();
                
                // Validasi manual untuk titipan
                if (isTitipan && (!idPemilik || idPemilik === '')) {
                    e.preventDefault();
                    alert('❌ Pemilik barang harus dipilih untuk barang titipan!');
                    $('#titipan_fields').slideDown();
                    $('#id_pemilik').focus();
                    return false;
                }
                
                // Validasi harga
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
            
            // Trigger saat tombol generate diklik
            $('#btnGenerate').on('click', function() {
                setTimeout(function() {
                    let currentVal = $('#kode_barang').val();
                    drawBarcode(currentVal);
                }, 100);
            });
        }); // <--- INI PENUTUP $(document).ready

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
</body>
</html>