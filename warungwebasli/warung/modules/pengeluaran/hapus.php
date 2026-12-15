<?php
// file: modules/pengeluaran/hapus.php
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

// Get pengeluaran data for confirmation
try {
    $stmt = $db->prepare("SELECT * FROM pengeluaran WHERE id_pengeluaran = ?");
    $stmt->execute([$id_pengeluaran]);
    $pengeluaran = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$pengeluaran) {
        Functions::redirect('index.php', 'Pengeluaran tidak ditemukan!', 'error');
    }
} catch(PDOException $e) {
    Functions::redirect('index.php', 'Error: ' . $e->getMessage(), 'error');
}

// Handle deletion
try {
    $stmt = $db->prepare("DELETE FROM pengeluaran WHERE id_pengeluaran = ?");
    $stmt->execute([$id_pengeluaran]);
    
    Functions::logActivity("Menghapus data pengeluaran: {$pengeluaran['keterangan']} (Rp " . number_format((float)$pengeluaran['jumlah'], 0, ',', '.') . ")", 'delete', 'pengeluaran');
    Functions::redirect('index.php', 'Pengeluaran berhasil dihapus!', 'success');
    
} catch(PDOException $e) {
    Functions::redirect('index.php', 'Gagal menghapus pengeluaran: ' . $e->getMessage(), 'error');
}
?>