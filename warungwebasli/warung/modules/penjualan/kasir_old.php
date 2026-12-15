<?php
// file: modules/penjualan/kasir.php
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

// Cek permission - hanya admin dan kasir yang boleh akses
if (!$auth->checkPermission(LEVEL_KASIR)) {
    Functions::redirect(BASE_URL . 'index.php', 'Anda tidak memiliki akses ke halaman kasir!', 'error');
    exit();
}

$message = '';
$message_type = '';

// Inisialisasi koneksi database
$database = new Database();
$conn = $database->getConnection();

// Handle proses penjualan ketika form disubmit
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['proses_penjualan'])) {
    $total_bayar = floatval($_POST['total_bayar']);
    $id_metode_bayar = intval($_POST['id_metode_bayar'] ?? 1);
    $cart = json_decode($_POST['cart'], true);
    
    if (empty($cart)) {
        $message = 'Keranjang kosong!';
        $message_type = 'danger';
    } else {
        // Hitung total harga dari keranjang
        $total_harga = 0;
        foreach ($cart as $item) {
            $total_harga += $item['harga'] * $item['qty'];
        }
        
        if ($total_bayar < $total_harga) {
            $message = 'Uang yang dibayar kurang!';
            $message_type = 'danger';
        } else {
            try {
                // Mulai transaksi
                $conn->beginTransaction();
                
                // Generate nomor faktur
                $no_faktur = Security::generateNoFaktur();
                
                // Cek apakah nomor faktur sudah ada
                $check_faktur = $conn->prepare("SELECT id_penjualan FROM penjualan WHERE no_faktur = ?");
                $check_faktur->execute([$no_faktur]);
                
                while ($check_faktur->rowCount() > 0) {
                    $no_faktur = Security::generateNoFaktur();
                    $check_faktur->execute([$no_faktur]);
                }
                
                // Hitung charge fee jika ada
                $charge_fee = 0;
                if ($id_metode_bayar > 1) {
                    $stmt_metode = $conn->prepare("SELECT charge_persen, charge_flat FROM metode_bayar WHERE id_metode = ?");
                    $stmt_metode->execute([$id_metode_bayar]);
                    $metode = $stmt_metode->fetch(PDO::FETCH_ASSOC);
                    
                    if ($metode) {
                        $charge_fee = ($total_harga * $metode['charge_persen'] / 100) + $metode['charge_flat'];
                    }
                }
                
                // Insert penjualan
                $kembalian = $total_bayar - $total_harga;
                $insert_penjualan = $conn->prepare("INSERT INTO penjualan (no_faktur, id_user, total_harga, total_bayar, kembalian, id_metode_bayar, charge_fee) VALUES (?, ?, ?, ?, ?, ?, ?)");
                $insert_penjualan->execute([
                    $no_faktur, 
                    $_SESSION['user_id'], 
                    $total_harga, 
                    $total_bayar, 
                    $kembalian,
                    $id_metode_bayar,
                    $charge_fee
                ]);
                $id_penjualan = $conn->lastInsertId();
                
                // Insert detail penjualan (stok akan diupdate oleh trigger)
                foreach ($cart as $item) {
                    // Ambil harga pokok saat transaksi
                    $hp_stmt = $conn->prepare("SELECT harga_pokok, is_titipan, id_pemilik FROM barang WHERE id_barang = ?");
                    $hp_stmt->execute([$item['id']]);
                    $barang_data = $hp_stmt->fetch(PDO::FETCH_ASSOC);
                    
                    $harga_pokok = $barang_data ? floatval($barang_data['harga_pokok']) : 0;
                    $is_titipan = $barang_data ? $barang_data['is_titipan'] : 0;
                    $id_pemilik = $barang_data ? $barang_data['id_pemilik'] : null;
                    
                    // Insert detail
                    $subtotal = $item['harga'] * $item['qty'];
                    $insert_detail = $conn->prepare("INSERT INTO detail_penjualan (id_penjualan, id_barang, qty, harga_pokok, harga_satuan, subtotal) VALUES (?, ?, ?, ?, ?, ?)");
                    $insert_detail->execute([
                        $id_penjualan, 
                        $item['id'], 
                        $item['qty'], 
                        $harga_pokok, 
                        $item['harga'], 
                        $subtotal
                    ]);
                }
                
                $conn->commit();
                
                // Log aktivitas
                Functions::logActivity(
                    "Memproses penjualan dengan no faktur: $no_faktur, total: Rp " . number_format($total_harga, 0, ',', '.'),
                    'create',
                    'penjualan'
                );
                
                // Redirect ke halaman detail dengan pesan sukses
                Functions::redirect(BASE_URL . 'modules/penjualan/detail.php?id=' . $id_penjualan . '&success=1');
                exit();
                
            } catch (Exception $e) {
                $conn->rollBack();
                $message = 'Gagal memproses penjualan! Error: ' . $e->getMessage();
                $message_type = 'danger';
                error_log("Penjualan error: " . $e->getMessage());
            }
        }
    }
}

// Ambil data metode bayar
$metode_bayar_result = $conn->query("SELECT id_metode, nama_metode, kode_metode FROM metode_bayar WHERE is_aktif = 1 ORDER BY id_metode");

// Ambil data barang untuk autocomplete
$barang_result = $conn->query("SELECT id_barang, kode_barang, nama_barang, harga_jual, stok, is_titipan FROM barang WHERE stok > 0 ORDER BY nama_barang");
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Kasir - <?= SITE_NAME ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css">
    <script src="https://unpkg.com/html5-qrcode"></script>
    <style>
        .cart-item {
            border-bottom: 1px solid #dee2e6;
            padding: 10px 0;
        }
        .cart-item:last-child {
            border-bottom: none;
        }
        #reader {
            width: 100%;
            max-width: 640px;
            margin: 0 auto;
            display: none;
        }
        .scanner-container {
            margin-bottom: 15px;
        }
        @media (max-width: 768px) {
            .barang-tersedia {
                display: none !important;
            }
            .nav-link span,
            .navbar-brand span {
                display: none;
            }
            .card-title span {
                display: none;
            }
            .nav-link i {
                font-size: 1.2em;
                margin: 0;
            }
            .navbar-brand i {
                font-size: 1.4em;
                margin: 0;
            }
            .nav-link {
                padding: 0.5rem 0.5rem;
            }
        }
        .total-section {
            background-color: #f8f9fa;
            padding: 20px;
            border-radius: 10px;
            margin-top: 20px;
        }
        .search-container {
            position: relative;
        }
        .search-results {
            position: absolute;
            top: 100%;
            left: 0;
            right: 0;
            background: white;
            border: 1px solid #dee2e6;
            border-top: none;
            border-radius: 0 0 10px 10px;
            max-height: 300px;
            overflow-y: auto;
            z-index: 1000;
            display: none;
        }
        .search-item {
            padding: 10px;
            cursor: pointer;
            border-bottom: 1px solid #f8f9fa;
        }
        .search-item:hover {
            background-color: #f8f9fa;
        }
        .search-item:last-child {
            border-bottom: none;
        }
        .beep-success {
            animation: beepFlash 0.3s ease-in-out;
        }
        @keyframes beepFlash {
            0% { background-color: transparent; }
            50% { background-color: #d4edda; }
            100% { background-color: transparent; }
        }
        .badge-titipan {
            background-color: #ffc107;
            color: #000;
        }
    </style>
</head>
<body>
    <!-- Simple Header untuk Kasir -->
    <nav class="navbar navbar-dark bg-primary">
        <div class="container-fluid">
            <a class="navbar-brand fw-bold" href="<?= BASE_URL ?>index.php">
                <i class="fas fa-cash-register"></i> Kasir <?= SITE_NAME ?>
            </a>
            <div class="navbar-nav ms-auto">
                <span class="navbar-text me-3">
                    <i class="fas fa-user"></i> <?= $_SESSION['nama_user'] ?>
                </span>
                <a href="<?= BASE_URL ?>index.php" class="btn btn-outline-light btn-sm">
                    <i class="fas fa-arrow-left"></i> Kembali
                </a>
            </div>
        </div>
    </nav>

    <div class="container-fluid mt-3">
        <div class="row">
            <!-- Search Barang -->
            <div class="col-md-4">
                <div class="card">
                    <div class="card-header">
                        <h5 class="card-title mb-0">
                            <i class="fas fa-search me-2"></i>Cari Barang
                        </h5>
                    </div>
                    <div class="card-body">
                        <?php if ($message): ?>
                        <div class="alert alert-<?php echo $message_type; ?> alert-dismissible fade show" role="alert">
                            <i class="fas fa-<?php echo $message_type == 'success' ? 'check-circle' : 'times-circle'; ?> me-2"></i>
                            <?php echo htmlspecialchars($message); ?>
                            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                        </div>
                        <?php endif; ?>

                        <div class="search-container">
                            <div class="input-group mb-3">
                                <span class="input-group-text" style="cursor: pointer;" id="toggleScanner">
                                    <i class="fas fa-barcode"></i>
                                </span>
                                <input type="text" class="form-control" id="searchBarang" 
                                       placeholder="Scan barcode atau ketik nama barang..." autocomplete="off" autofocus>
                            </div>
                            <div class="search-results" id="searchResults"></div>
                            <div class="scanner-container">
                                <div id="reader"></div>
                            </div>
                        </div>

                        <div class="mt-3 barang-tersedia">
                            <h6>Barang Tersedia:</h6>
                            <div style="max-height: 400px; overflow-y: auto;">
                                <?php while ($barang = $barang_result->fetch(PDO::FETCH_ASSOC)): ?>
                                <div class="search-item" onclick="addToCart(<?php echo $barang['id_barang']; ?>, '<?php echo htmlspecialchars($barang['kode_barang']); ?>', '<?php echo htmlspecialchars($barang['nama_barang']); ?>', <?php echo $barang['harga_jual']; ?>, <?php echo $barang['stok']; ?>, <?php echo $barang['is_titipan']; ?>)">
                                    <div class="d-flex justify-content-between align-items-start">
                                        <div class="flex-grow-1">
                                            <strong><?php echo htmlspecialchars($barang['nama_barang']); ?></strong>
                                            <?php if ($barang['is_titipan']): ?>
                                            <span class="badge badge-titipan badge-sm ms-1">Titipan</span>
                                            <?php endif; ?>
                                            <br>
                                            <small class="text-muted"><?php echo htmlspecialchars($barang['kode_barang']); ?></small>
                                        </div>
                                        <div class="text-end ms-2">
                                            <div class="fw-bold">Rp <?php echo number_format($barang['harga_jual'], 0, ',', '.'); ?></div>
                                            <small class="text-muted">Stok: <?php echo $barang['stok']; ?></small>
                                        </div>
                                    </div>
                                </div>
                                <?php endwhile; ?>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Keranjang -->
            <div class="col-md-8">
                <div class="card">
                    <div class="card-header">
                        <h5 class="card-title mb-0">
                            <i class="fas fa-shopping-cart me-2"></i>Keranjang Belanja
                            <span class="badge bg-primary ms-2" id="cartCount">0</span>
                        </h5>
                    </div>
                    <div class="card-body">
                        <div id="cartItems">
                            <div class="text-center text-muted py-4">
                                <i class="fas fa-shopping-cart fa-3x mb-3"></i>
                                <br>Keranjang kosong
                            </div>
                        </div>

                        <div class="total-section" id="totalSection" style="display: none;">
                            <div class="row mb-3">
                                <div class="col-md-6">
                                    <h5>Total Harga: <span id="totalHarga" class="text-success">Rp 0</span></h5>
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label">Metode Pembayaran:</label>
                                    <select class="form-select" id="metodeBayar" name="id_metode_bayar">
                                        <?php while ($metode = $metode_bayar_result->fetch(PDO::FETCH_ASSOC)): ?>
                                        <option value="<?php echo $metode['id_metode']; ?>">
                                            <?php echo htmlspecialchars($metode['nama_metode']); ?>
                                        </option>
                                        <?php endwhile; ?>
                                    </select>
                                </div>
                            </div>
                            <div class="row">
                                <div class="col-md-6">
                                    <label class="form-label">Uang Diterima:</label>
                                    <div class="input-group">
                                        <span class="input-group-text">Rp</span>
                                        <input type="number" class="form-control" id="totalBayar" 
                                               placeholder="Jumlah uang" min="0" step="1000" autocomplete="off">
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label">Kembalian:</label>
                                    <div class="form-control bg-light">
                                        <strong id="kembalian" class="text-success">Rp 0</strong>
                                    </div>
                                </div>
                            </div>
                            <div class="mt-3">
                                <button class="btn btn-success btn-lg w-100" id="prosesBtn" disabled>
                                    <i class="fas fa-cash-register me-2"></i>PROSES PENJUALAN
                                </button>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Hidden form for processing -->
    <form id="processForm" method="POST" style="display: none;">
        <input type="hidden" name="proses_penjualan" value="1">
        <input type="hidden" name="cart" id="cartData">
        <input type="hidden" name="total_bayar" id="totalBayarData">
        <input type="hidden" name="id_metode_bayar" id="metodeBayarData">
    </form>

    <!-- Audio Element untuk Beep Sound -->
    <audio id="beepSound" preload="auto">
        <source src="<?= BASE_URL ?>assets/sound/scan.mp3" type="audio/mpeg">
    </audio>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script>
        let cart = [];
        let barangData = {};

        // Function untuk memainkan suara beep
        function playBeep() {
            const beepSound = document.getElementById('beepSound');
            beepSound.play().catch(e => console.log('Audio play failed:', e));
            
            // Tambahkan efek visual flash
            const cartElement = document.getElementById('cartItems');
            cartElement.classList.add('beep-success');
            setTimeout(() => {
                cartElement.classList.remove('beep-success');
            }, 300);
        }

        // Load barang data for search
        <?php
        $barang_result->execute();
        while ($barang = $barang_result->fetch(PDO::FETCH_ASSOC)): ?>
        barangData[<?php echo $barang['id_barang']; ?>] = {
            id: <?php echo $barang['id_barang']; ?>,
            kode: '<?php echo htmlspecialchars($barang['kode_barang']); ?>',
            nama: '<?php echo htmlspecialchars($barang['nama_barang']); ?>',
            harga: <?php echo $barang['harga_jual']; ?>,
            stok: <?php echo $barang['stok']; ?>,
            is_titipan: <?php echo $barang['is_titipan']; ?>
        };
        <?php endwhile; ?>

        function addToCart(id, kode, nama, harga, stok, is_titipan = 0) {
            const existingItem = cart.find(item => item.id === id);
            
            if (existingItem) {
                if (existingItem.qty < stok) {
                    existingItem.qty++;
                    playBeep();
                } else {
                    alert('Stok tidak mencukupi!');
                    return;
                }
            } else {
                cart.push({
                    id: id,
                    kode: kode,
                    nama: nama,
                    harga: harga,
                    qty: 1,
                    stok: stok,
                    is_titipan: is_titipan
                });
                playBeep();
            }
            
            updateCartDisplay();
            document.getElementById('searchBarang').value = '';
            document.getElementById('searchBarang').focus();
        }

        function removeFromCart(id) {
            cart = cart.filter(item => item.id !== id);
            updateCartDisplay();
        }

        function updateQty(id, newQty) {
            const item = cart.find(item => item.id === id);
            if (item) {
                if (newQty <= 0) {
                    removeFromCart(id);
                } else if (newQty <= item.stok) {
                    item.qty = newQty;
                } else {
                    alert('Stok tidak mencukupi!');
                    return;
                }
            }
            updateCartDisplay();
        }

        function updateCartDisplay() {
            const cartItems = document.getElementById('cartItems');
            const totalSection = document.getElementById('totalSection');
            const cartCount = document.getElementById('cartCount');
            
            if (cart.length === 0) {
                cartItems.innerHTML = `
                    <div class="text-center text-muted py-4">
                        <i class="fas fa-shopping-cart fa-3x mb-3"></i>
                        <br>Keranjang kosong
                    </div>
                `;
                totalSection.style.display = 'none';
                cartCount.textContent = '0';
                return;
            }

            let html = '';
            let total = 0;

            cart.forEach(item => {
                const subtotal = item.harga * item.qty;
                total += subtotal;
                
                html += `
                    <div class="cart-item">
                        <div class="row align-items-center">
                            <div class="col-md-5">
                                <strong>${item.nama}</strong>
                                ${item.is_titipan ? '<span class="badge badge-titipan badge-sm ms-1">Titipan</span>' : ''}
                                <br>
                                <small class="text-muted">${item.kode}</small>
                            </div>
                            <div class="col-md-2">
                                <span class="badge bg-primary">Rp ${item.harga.toLocaleString('id-ID')}</span>
                            </div>
                            <div class="col-md-2">
                                <div class="input-group input-group-sm">
                                    <button class="btn btn-outline-secondary" type="button" onclick="updateQty(${item.id}, ${item.qty - 1})">-</button>
                                    <input type="number" class="form-control text-center" value="${item.qty}" 
                                           onchange="updateQty(${item.id}, parseInt(this.value))" min="1" max="${item.stok}">
                                    <button class="btn btn-outline-secondary" type="button" onclick="updateQty(${item.id}, ${item.qty + 1})">+</button>
                                </div>
                            </div>
                            <div class="col-md-2">
                                <strong class="text-success">Rp ${subtotal.toLocaleString('id-ID')}</strong>
                            </div>
                            <div class="col-md-1">
                                <button class="btn btn-sm btn-outline-danger" onclick="removeFromCart(${item.id})">
                                    <i class="fas fa-trash"></i>
                                </button>
                            </div>
                        </div>
                    </div>
                `;
            });

            cartItems.innerHTML = html;
            document.getElementById('totalHarga').textContent = 'Rp ' + total.toLocaleString('id-ID');
            totalSection.style.display = 'block';
            cartCount.textContent = cart.length;
            
            updateKembalian();
        }

        function updateKembalian() {
            const totalHarga = cart.reduce((sum, item) => sum + (item.harga * item.qty), 0);
            const totalBayar = parseFloat(document.getElementById('totalBayar').value) || 0;
            const kembalian = totalBayar - totalHarga;
            
            document.getElementById('kembalian').textContent = 'Rp ' + (kembalian >= 0 ? kembalian.toLocaleString('id-ID') : '0');
            
            const prosesBtn = document.getElementById('prosesBtn');
            if (totalBayar >= totalHarga && cart.length > 0) {
                prosesBtn.disabled = false;
            } else {
                prosesBtn.disabled = true;
            }
        }

        // Event listeners
        document.getElementById('totalBayar').addEventListener('input', updateKembalian);
        document.getElementById('totalBayar').addEventListener('keypress', function(e) {
            if (e.key === 'Enter' && !document.getElementById('prosesBtn').disabled) {
                document.getElementById('prosesBtn').click();
            }
        });

        document.getElementById('prosesBtn').addEventListener('click', function() {
            if (cart.length === 0) {
                alert('Keranjang kosong!');
                return;
            }
            
            const totalHarga = cart.reduce((sum, item) => sum + (item.harga * item.qty), 0);
            const totalBayar = parseFloat(document.getElementById('totalBayar').value);
            const metodeBayar = document.getElementById('metodeBayar').value;
            
            if (totalBayar < totalHarga) {
                alert('Uang yang dibayar kurang!');
                return;
            }
            
            if (confirm('Yakin ingin memproses penjualan ini?')) {
                playBeep();
                document.getElementById('cartData').value = JSON.stringify(cart);
                document.getElementById('totalBayarData').value = totalBayar;
                document.getElementById('metodeBayarData').value = metodeBayar;
                document.getElementById('processForm').submit();
            }
        });

        // Search functionality
        document.getElementById('searchBarang').addEventListener('keypress', function(e) {
            if (e.key === 'Enter') {
                e.preventDefault();
                const kode = this.value.trim().toLowerCase();
                let found = null;

                // Cari barang berdasarkan kode persis
                Object.values(barangData).forEach(barang => {
                    if (barang.kode.toLowerCase() === kode) {
                        found = barang;
                    }
                });

                if (found) {
                    addToCart(found.id, found.kode, found.nama, found.harga, found.stok, found.is_titipan);
                    this.value = '';
                    document.getElementById('searchResults').style.display = 'none';
                } else {
                    alert('Barang dengan kode "' + kode + '" tidak ditemukan!');
                }
            }
        });

        // Fitur pencarian barang
        document.getElementById('searchBarang').addEventListener('input', function() {
            const query = this.value.toLowerCase();
            const results = document.getElementById('searchResults');
            
            if (query.length < 2) {
                results.style.display = 'none';
                return;
            }
            
            let html = '';
            let found = false;
            
            Object.values(barangData).forEach(barang => {
                if (barang.nama.toLowerCase().includes(query) || barang.kode.toLowerCase().includes(query)) {
                    html += `
                        <div class="search-item" onclick="addToCart(${barang.id}, '${barang.kode}', '${barang.nama}', ${barang.harga}, ${barang.stok}, ${barang.is_titipan})">
                            <div class="d-flex justify-content-between align-items-start">
                                <div class="flex-grow-1">
                                    <strong>${barang.nama}</strong>
                                    ${barang.is_titipan ? '<span class="badge badge-titipan badge-sm ms-1">Titipan</span>' : ''}
                                    <br>
                                    <small class="text-muted">${barang.kode}</small>
                                </div>
                                <div class="text-end ms-2">
                                    <div class="fw-bold">Rp ${barang.harga.toLocaleString('id-ID')}</div>
                                    <small class="text-muted">Stok: ${barang.stok}</small>
                                </div>
                            </div>
                        </div>
                    `;
                    found = true;
                }
            });
            
            if (found) {
                results.innerHTML = html;
                results.style.display = 'block';
            } else {
                results.style.display = 'none';
            }
        });

        // Sembunyikan hasil pencarian saat klik di luar area
        document.addEventListener('click', function(e) {
            if (!e.target.closest('.search-container')) {
                document.getElementById('searchResults').style.display = 'none';
            }
        });

        // Scanner Barcode Implementation
        const html5QrcodeScanner = new Html5Qrcode("reader");
        let isScanning = false;

        document.getElementById('toggleScanner').addEventListener('click', function() {
            const reader = document.getElementById('reader');
            
            if (!isScanning) {
                reader.style.display = 'block';
                html5QrcodeScanner.start(
                    { facingMode: "environment" },
                    {
                        fps: 10,
                        qrbox: { width: 250, height: 250 }
                    },
                    (decodedText) => {
                        document.getElementById('searchBarang').value = decodedText;
                        const event = new KeyboardEvent('keypress', {
                            key: 'Enter',
                            code: 'Enter',
                            keyCode: 13,
                            which: 13
                        });
                        document.getElementById('searchBarang').dispatchEvent(event);
                        
                        html5QrcodeScanner.stop();
                        reader.style.display = 'none';
                        isScanning = false;
                    },
                    (error) => {
                        // Handle scan error
                    }
                ).catch((err) => {
                    alert("Error mengakses kamera: " + err);
                });
                isScanning = true;
            } else {
                html5QrcodeScanner.stop();
                reader.style.display = 'none';
                isScanning = false;
            }
        });

        // Focus ke search bar saat halaman load
        document.getElementById('searchBarang').focus();
    </script>
</body>
</html>