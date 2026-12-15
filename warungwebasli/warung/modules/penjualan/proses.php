<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../config/constants.php';
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/security.php';
require_once __DIR__ . '/../../includes/functions.php';

header('Content-Type: application/json');

$auth = new Auth();

if (!$auth->checkAuth()) {
    echo json_encode(['success' => false, 'message' => 'Not authenticated']);
    exit();
}

// Only kasir and admin can access
if (!in_array($_SESSION['level'], ['kasir', 'admin'])) {
    echo json_encode(['success' => false, 'message' => 'Access denied']);
    exit();
}

$db = (new Database())->getConnection();

try {
    // Get POST data
    $cart = $_POST['cart'] ?? [];
    $payment_method = (int)($_POST['payment_method'] ?? 1);
    $total_amount = (float)($_POST['total_amount'] ?? 0);
    $amount_paid = (float)($_POST['amount_paid'] ?? 0);
    $change = (float)($_POST['change'] ?? 0);
    
    if (empty($cart)) {
        throw new Exception('Keranjang kosong!');
    }
    
    if ($total_amount <= 0) {
        throw new Exception('Total amount invalid!');
    }
    
    // Begin transaction
    $db->beginTransaction();
    
    // Generate invoice number
    $no_faktur = Security::generateNoFaktur();
    
    // Get payment method details for charge calculation
    $stmt = $db->prepare("SELECT * FROM metode_bayar WHERE id_metode = ?");
    $stmt->execute([$payment_method]);
    $payment_method_data = $stmt->fetch(PDO::FETCH_ASSOC);
    
    $charge_fee = 0;
    if ($payment_method_data) {
        $charge_fee = ($total_amount * $payment_method_data['charge_persen'] / 100) + $payment_method_data['charge_flat'];
    }
    
    // Insert main transaction
    $stmt = $db->prepare("
        INSERT INTO penjualan (
            no_faktur, id_user, total_harga, total_bayar, kembalian, 
            id_metode_bayar, charge_fee
        ) VALUES (?, ?, ?, ?, ?, ?, ?)
    ");
    
    $stmt->execute([
        $no_faktur,
        $_SESSION['user_id'],
        $total_amount,
        $amount_paid,
        $change,
        $payment_method,
        $charge_fee
    ]);
    
    $penjualan_id = $db->lastInsertId();
    
    // Insert transaction details and update stock
    foreach ($cart as $item) {
        $barang_id = (int)$item['id'];
        $quantity = (int)$item['quantity'];
        $price = (float)$item['price'];
        
        // Get product details & lock row for atomic stock check
        $stmt = $db->prepare("SELECT harga_pokok, harga_jual, stok FROM barang WHERE id_barang = ? FOR UPDATE");
        $stmt->execute([$barang_id]);
        $product = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if (!$product) {
            throw new Exception("Product not found: {$barang_id}");
        }
        
        if ($product['stok'] < $quantity) {
            throw new Exception("Insufficient stock for product: {$item['name']}");
        }
        
        $cost_price = (float)$product['harga_pokok'];
        $price = (float)$product['harga_jual'];
        $subtotal = $price * $quantity;
        
        // Insert transaction detail
        $stmt = $db->prepare("
            INSERT INTO detail_penjualan (
                id_penjualan, id_barang, qty, harga_pokok, harga_satuan, subtotal
            ) VALUES (?, ?, ?, ?, ?, ?)
        ");
        
        $stmt->execute([
            $penjualan_id,
            $barang_id,
            $quantity,
            $cost_price,
            $price,
            $subtotal
        ]);
        
        // Catatan: Pemotongan stok barang (stok = stok - qty) dan pencatatan log_stok
        // ditangani secara otomatis dan atomik oleh database trigger 'after_insert_detail_penjualan'
    }
    
    // Commit transaction
    $db->commit();
    
    // KODE PENCATAT LOG DISISIPKAN DI SINI
    Database::logActivity($db, $_SESSION['user_id'], 'create', 'Menyelesaikan transaksi penjualan dengan Faktur: ' . $no_faktur);
    
    echo json_encode([
        'success' => true,
        'transaction_id' => $penjualan_id,
        'invoice_number' => $no_faktur,
        'message' => 'Transaction completed successfully'
    ]);
    
} catch (Exception $e) {
    // Rollback transaction on error if active
    if ($db && $db->inTransaction()) {
        $db->rollBack();
    }
    
    error_log("Transaction error: " . $e->getMessage());
    echo json_encode([
        'success' => false,
        'message' => 'Transaction failed: ' . $e->getMessage()
    ]);
}
?>