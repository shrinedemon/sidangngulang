<?php
// modules/penjualan/ajax_kasir.php

// Turn off errors untuk production
error_reporting(0);
ini_set('display_errors', 0);

// Start session
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Set JSON header
header('Content-Type: application/json; charset=utf-8');

// Response function
function sendResponse($success, $message = '', $data = []) {
    $response = ['success' => $success];
    if ($message) $response['message'] = $message;
    echo json_encode(array_merge($response, $data));
    exit;
}

try {
    // Include required files
    require_once __DIR__ . '/../../config/database.php';
    require_once __DIR__ . '/../../config/constants.php';
    require_once __DIR__ . '/../../includes/auth.php';
    require_once __DIR__ . '/../../includes/security.php';
    require_once __DIR__ . '/../../includes/functions.php';

    // Verifikasi autentikasi dan hak akses Kasir/Admin
    $auth = new Auth();
    if (!$auth->checkPermission(LEVEL_KASIR)) {
        http_response_code(403);
        sendResponse(false, 'Akses ditolak atau sesi telah berakhir. Silakan login ulang.');
    }

    // Initialize database connection
    $database = new Database();
    $db = $database->getConnection();
    if (!$db) {
        http_response_code(500);
        sendResponse(false, 'Gagal terhubung ke basis data peladen.');
    }

    // Initialize cart
    if (!isset($_SESSION['keranjang'])) {
        $_SESSION['keranjang'] = [];
    }

    // Get user ID
    $id_user = intval($_SESSION['user_id'] ?? 0);
    if ($id_user <= 0) {
        http_response_code(401);
        sendResponse(false, 'User tidak valid. Silakan login ulang.');
    }

    // Get action
    $action = $_POST['action'] ?? $_GET['action'] ?? '';
    if (!$action) {
        sendResponse(false, 'Parameter action tidak ditemukan');
    }

    // Handle actions
    switch ($action) {
        case 'get_keranjang':
            $keranjang = $_SESSION['keranjang'];
            $total = 0;

            foreach ($keranjang as $item) {
                $total += $item['subtotal'];
            }

            sendResponse(true, '', [
                'keranjang' => $keranjang,
                'total' => $total
            ]);
            break;

        case 'tambah_keranjang':
            $id_barang = intval($_POST['id_barang'] ?? 0);
            $qty = intval($_POST['qty'] ?? 1);

            if ($id_barang <= 0 || $qty <= 0) {
                sendResponse(false, 'ID barang atau kuantitas tidak valid');
            }

            // Get barang data from database
            $stmt = $db->prepare("SELECT id_barang, kode_barang, nama_barang, harga_jual, stok, is_titipan FROM barang WHERE id_barang = ?");
            $stmt->execute([$id_barang]);
            $barang = $stmt->fetch(PDO::FETCH_ASSOC);

            if (!$barang) {
                sendResponse(false, 'Barang tidak ditemukan');
            }

            if (intval($barang['stok']) < $qty) {
                sendResponse(false, 'Stok tidak mencukupi. Stok tersedia: ' . $barang['stok']);
            }

            // Add to cart or update quantity
            if (isset($_SESSION['keranjang'][$id_barang])) {
                $newQty = $_SESSION['keranjang'][$id_barang]['qty'] + $qty;
                if (intval($barang['stok']) < $newQty) {
                    sendResponse(false, 'Stok tidak mencukupi. Stok tersedia: ' . $barang['stok']);
                }
                $_SESSION['keranjang'][$id_barang]['harga'] = floatval($barang['harga_jual']);
                $_SESSION['keranjang'][$id_barang]['stok'] = intval($barang['stok']);
                $_SESSION['keranjang'][$id_barang]['qty'] = $newQty;
                $_SESSION['keranjang'][$id_barang]['subtotal'] = floatval($barang['harga_jual']) * $newQty;
            } else {
                $_SESSION['keranjang'][$id_barang] = [
                    'id' => $id_barang,
                    'kode' => $barang['kode_barang'],
                    'nama' => $barang['nama_barang'],
                    'harga' => floatval($barang['harga_jual']),
                    'qty' => $qty,
                    'stok' => intval($barang['stok']),
                    'subtotal' => floatval($barang['harga_jual']) * $qty,
                    'is_titipan' => intval($barang['is_titipan'])
                ];
            }

            sendResponse(true, 'Barang berhasil ditambahkan ke keranjang', [
                'keranjang' => $_SESSION['keranjang']
            ]);
            break;

        case 'update_keranjang':
            $id_barang = intval($_POST['id_barang'] ?? 0);
            $qty = intval($_POST['qty'] ?? 1);

            if ($id_barang <= 0 || !isset($_SESSION['keranjang'][$id_barang])) {
                sendResponse(false, 'Item tidak ditemukan di keranjang');
            }

            if ($qty <= 0) {
                sendResponse(false, 'Kuantitas harus lebih dari 0');
            }

            // Check stock availability & authoritative price
            $stmt = $db->prepare("SELECT harga_jual, stok FROM barang WHERE id_barang = ?");
            $stmt->execute([$id_barang]);
            $barang = $stmt->fetch(PDO::FETCH_ASSOC);

            if (!$barang || intval($barang['stok']) < $qty) {
                sendResponse(false, 'Stok tidak mencukupi. Stok tersedia: ' . ($barang['stok'] ?? 0));
            }

            // Update cart
            $harga = floatval($barang['harga_jual']);
            $_SESSION['keranjang'][$id_barang]['harga'] = $harga;
            $_SESSION['keranjang'][$id_barang]['stok'] = intval($barang['stok']);
            $_SESSION['keranjang'][$id_barang]['qty'] = $qty;
            $_SESSION['keranjang'][$id_barang]['subtotal'] = $harga * $qty;

            sendResponse(true, 'Quantity berhasil diupdate', [
                'keranjang' => $_SESSION['keranjang']
            ]);
            break;

        case 'hapus_keranjang':
            $id_barang = intval($_POST['id_barang'] ?? 0);

            if ($id_barang <= 0 || !isset($_SESSION['keranjang'][$id_barang])) {
                sendResponse(false, 'Item tidak ditemukan di keranjang');
            }

            unset($_SESSION['keranjang'][$id_barang]);

            sendResponse(true, 'Item berhasil dihapus dari keranjang', [
                'keranjang' => $_SESSION['keranjang']
            ]);
            break;

        case 'reset_keranjang':
            $_SESSION['keranjang'] = [];
            sendResponse(true, 'Keranjang berhasil direset', [
                'keranjang' => []
            ]);
            break;

        case 'get_total_hari_ini':
            $tanggal_sekarang = date('Y-m-d');

            $stmt = $db->prepare("
                SELECT 
                    COUNT(*) as total_transaksi,
                    COALESCE(SUM(total_harga), 0) as total_penjualan,
                    COALESCE(SUM(total_bayar), 0) as total_pendapatan
                FROM penjualan 
                WHERE DATE(tanggal_penjualan) = ? 
                AND status = 'selesai'
            ");
            $stmt->execute([$tanggal_sekarang]);
            $result = $stmt->fetch(PDO::FETCH_ASSOC);

            sendResponse(true, '', [
                'total_transaksi' => intval($result['total_transaksi']),
                'total_penjualan' => floatval($result['total_penjualan']),
                'total_pendapatan' => floatval($result['total_pendapatan'])
            ]);
            break;

        case 'proses_pembayaran':
            if (empty($_SESSION['keranjang'])) {
                sendResponse(false, 'Keranjang belanja kosong');
            }

            $total_bayar = floatval($_POST['total_bayar'] ?? 0);
            $id_metode_bayar = intval($_POST['id_metode_bayar'] ?? 1);
            if ($id_metode_bayar <= 0) {
                sendResponse(false, 'Metode pembayaran tidak valid');
            }

            // Start atomic SQL transaction
            $db->beginTransaction();

            try {
                // 1. Kunci baris barang (FOR UPDATE), validasi stok DB, dan hitung ulang harga otoritatif peladen
                $validated_items = [];
                $total_harga = 0.0;
                $stmt_lock = $db->prepare("SELECT id_barang, nama_barang, harga_pokok, harga_jual, stok FROM barang WHERE id_barang = ? FOR UPDATE");

                foreach ($_SESSION['keranjang'] as $item) {
                    $barang_id = intval($item['id'] ?? 0);
                    $qty = intval($item['qty'] ?? 0);
                    if ($barang_id <= 0 || $qty <= 0) {
                        throw new Exception('Data item keranjang tidak valid.');
                    }

                    $stmt_lock->execute([$barang_id]);
                    $barang_data = $stmt_lock->fetch(PDO::FETCH_ASSOC);
                    if (!$barang_data) {
                        throw new Exception('Barang tidak ditemukan di basis data.');
                    }
                    if (intval($barang_data['stok']) < $qty) {
                        throw new Exception('Stok tidak mencukupi untuk ' . $barang_data['nama_barang'] . ' (tersisa: ' . intval($barang_data['stok']) . ')');
                    }

                    $harga_jual = floatval($barang_data['harga_jual']);
                    $harga_pokok = floatval($barang_data['harga_pokok']);
                    $subtotal = $harga_jual * $qty;
                    $total_harga += $subtotal;

                    $validated_items[] = [
                        'id' => $barang_id,
                        'qty' => $qty,
                        'harga_pokok' => $harga_pokok,
                        'harga_jual' => $harga_jual,
                        'subtotal' => $subtotal
                    ];
                }

                if ($total_harga <= 0) {
                    throw new Exception('Total transaksi tidak valid.');
                }
                if ($total_bayar < $total_harga) {
                    throw new Exception('Jumlah bayar kurang dari total belanja.');
                }

                // 2. Validasi metode bayar aktif dan hitung charge fee
                $stmt_metode = $db->prepare("SELECT charge_persen, charge_flat, is_aktif FROM metode_bayar WHERE id_metode = ?");
                $stmt_metode->execute([$id_metode_bayar]);
                $metode = $stmt_metode->fetch(PDO::FETCH_ASSOC);
                if (!$metode || intval($metode['is_aktif']) !== 1) {
                    throw new Exception('Metode pembayaran tidak aktif atau tidak ditemukan.');
                }
                $charge_fee = ($total_harga * floatval($metode['charge_persen']) / 100) + floatval($metode['charge_flat']);

                // 3. Bangkitkan nomor faktur unik anti-bentrok
                $no_faktur = Security::generateNoFaktur();
                $stmt_cek_faktur = $db->prepare("SELECT 1 FROM penjualan WHERE no_faktur = ? LIMIT 1");
                for ($attempt = 0; $attempt < 5; $attempt++) {
                    $stmt_cek_faktur->execute([$no_faktur]);
                    if (!$stmt_cek_faktur->fetchColumn()) {
                        break;
                    }
                    $no_faktur = Security::generateNoFaktur();
                }

                // 4. Insert main sale record
                $stmt = $db->prepare("
                    INSERT INTO penjualan (no_faktur, id_user, total_harga, total_bayar, kembalian, status, id_metode_bayar, charge_fee)
                    VALUES (?, ?, ?, ?, ?, 'selesai', ?, ?)
                ");
                $stmt->execute([
                    $no_faktur,
                    $id_user,
                    $total_harga,
                    $total_bayar,
                    $total_bayar - $total_harga,
                    $id_metode_bayar,
                    $charge_fee
                ]);
                $id_penjualan = $db->lastInsertId();

                // 5. Insert sale details - Trigger 'after_insert_detail_penjualan' memotong stok & mencatat log_stok secara atomik
                $stmt_detail = $db->prepare("
                    INSERT INTO detail_penjualan (id_penjualan, id_barang, qty, harga_pokok, harga_satuan, subtotal)
                    VALUES (?, ?, ?, ?, ?, ?)
                ");
                foreach ($validated_items as $v_item) {
                    $stmt_detail->execute([
                        $id_penjualan,
                        $v_item['id'],
                        $v_item['qty'],
                        $v_item['harga_pokok'],
                        $v_item['harga_jual'],
                        $v_item['subtotal']
                    ]);
                }

                // 6. Log activity & commit atomik
                Functions::logActivity(
                    "Memproses penjualan dengan no faktur: $no_faktur, total: Rp " . number_format($total_harga, 0, ',', '.'),
                    'create',
                    'penjualan'
                );
                $db->commit();
                $_SESSION['keranjang'] = [];
                sendResponse(true, 'Pembayaran berhasil diproses', [
                    'no_faktur' => $no_faktur,
                    'id_penjualan' => $id_penjualan
                ]);
            } catch (Exception $e) {
                if (isset($db) && $db->inTransaction()) {
                    $db->rollBack();
                }
                sendResponse(false, 'Gagal menyimpan transaksi: ' . $e->getMessage());
            }
            break;

        default:
            sendResponse(false, 'Action tidak valid: ' . $action);
    }
} catch (Exception $e) {
    if (isset($db) && $db instanceof PDO && $db->inTransaction()) {
        $db->rollBack();
    }
    sendResponse(false, 'Terjadi kesalahan sistem: ' . $e->getMessage());
}
?>
