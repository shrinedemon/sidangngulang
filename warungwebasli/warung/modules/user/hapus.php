<?php

declare(strict_types=1);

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
}

// Hanya user berlevel admin yang memiliki hak akses
if (($_SESSION['level'] ?? '') !== 'admin') {
    Functions::redirect(BASE_URL . 'index.php', 'Akses ditolak! Hanya admin yang berhak mengelola user.', 'error');
}

$idUser = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if ($idUser <= 0) {
    Functions::redirect('index.php', 'ID User tidak valid!', 'error');
}

// Mencegah menghapus akun sendiri yang sedang aktif digunakan
if ($idUser === (int)($_SESSION['user_id'] ?? 0)) {
    Functions::redirect('index.php', 'Anda tidak dapat menghapus akun Anda sendiri yang sedang digunakan.', 'error');
}

$db = (new Database())->getConnection();
if (!$db) {
    Functions::redirect('index.php', 'Gagal terhubung ke database.', 'error');
}

try {
    // Ambil data user yang akan dihapus
    $stmtUser = $db->prepare('SELECT id_user, login, nama_user, level, is_aktif FROM user WHERE id_user = ?');
    $stmtUser->execute([$idUser]);
    $user = $stmtUser->fetch(PDO::FETCH_ASSOC);

    if (!$user) {
        Functions::redirect('index.php', 'User tidak ditemukan atau sudah dihapus!', 'error');
    }

    // Jika user adalah admin, pastikan bukan admin aktif terakhir
    if ($user['level'] === 'admin') {
        $stmtAdminCount = $db->query("SELECT COUNT(*) AS total FROM user WHERE level = 'admin' AND is_aktif = 1");
        $adminCount = (int)($stmtAdminCount->fetch(PDO::FETCH_ASSOC)['total'] ?? 0);

        if ($adminCount <= 1) {
            Functions::redirect('index.php', 'Tidak dapat menghapus atau menonaktifkan admin terakhir di sistem!', 'error');
        }
    }

    // Cek relasi transaksi (penjualan, pengeluaran, pembayaran titipan)
    $stmtCheckPenjualan = $db->prepare('SELECT COUNT(*) AS total FROM penjualan WHERE id_user = ?');
    $stmtCheckPenjualan->execute([$idUser]);
    $totalPenjualan = (int)($stmtCheckPenjualan->fetch(PDO::FETCH_ASSOC)['total'] ?? 0);

    $stmtCheckPengeluaran = $db->prepare('SELECT COUNT(*) AS total FROM pengeluaran WHERE id_user = ?');
    $stmtCheckPengeluaran->execute([$idUser]);
    $totalPengeluaran = (int)($stmtCheckPengeluaran->fetch(PDO::FETCH_ASSOC)['total'] ?? 0);

    $stmtCheckTitipan = $db->prepare('SELECT COUNT(*) AS total FROM pembayaran_titipan WHERE id_user = ?');
    $stmtCheckTitipan->execute([$idUser]);
    $totalTitipan = (int)($stmtCheckTitipan->fetch(PDO::FETCH_ASSOC)['total'] ?? 0);

    $hasTransactions = ($totalPenjualan > 0 || $totalPengeluaran > 0 || $totalTitipan > 0);

    if ($hasTransactions) {
        // Soft delete (nonaktifkan user) agar integritas data laporan keuangan tetap terjaga
        $stmtUpdate = $db->prepare('UPDATE user SET is_aktif = 0 WHERE id_user = ?');
        $stmtUpdate->execute([$idUser]);

        Functions::logActivity(
            "Menonaktifkan user {$user['nama_user']} ({$user['login']}) karena memiliki {$totalPenjualan} transaksi penjualan & {$totalPengeluaran} pengeluaran",
            'update',
            'user'
        );

        Functions::redirect(
            'index.php',
            "User \"{$user['nama_user']}\" memiliki riwayat transaksi, sehingga akun dinonaktifkan (bukan dihapus permanen) demi integritas laporan keuangan.",
            'warning'
        );
    } else {
        // Hapus permanen jika user belum pernah memiliki transaksi
        $stmtDelete = $db->prepare('DELETE FROM user WHERE id_user = ?');
        $stmtDelete->execute([$idUser]);

        Functions::logActivity(
            "Menghapus user permanen: {$user['nama_user']} ({$user['login']})",
            'delete',
            'user'
        );

        Functions::redirect('index.php', "User \"{$user['nama_user']}\" berhasil dihapus dari sistem.", 'success');
    }
} catch (PDOException $e) {
    error_log('[User Delete Error] ' . $e->getMessage());
    Functions::redirect('index.php', 'Terjadi kesalahan saat memproses penghapusan user.', 'error');
}
