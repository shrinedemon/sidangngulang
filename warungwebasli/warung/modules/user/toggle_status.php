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

// Hanya admin yang diizinkan mengubah status user
if (($_SESSION['level'] ?? '') !== 'admin') {
    Functions::redirect(BASE_URL . 'index.php', 'Akses ditolak! Hanya admin yang berhak mengelola status user.', 'error');
}

$idUser = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if ($idUser <= 0) {
    Functions::redirect('index.php', 'ID User tidak valid!', 'error');
}

// Mencegah admin menonaktifkan akun sendiri yang sedang digunakan
if ($idUser === (int)($_SESSION['user_id'] ?? 0)) {
    Functions::redirect('index.php', 'Anda tidak dapat menonaktifkan akun Anda sendiri yang sedang digunakan.', 'error');
}

$db = (new Database())->getConnection();
if (!$db) {
    Functions::redirect('index.php', 'Gagal terhubung ke database.', 'error');
}

try {
    // Ambil data user
    $stmtUser = $db->prepare('SELECT id_user, login, nama_user, level, is_aktif FROM user WHERE id_user = ?');
    $stmtUser->execute([$idUser]);
    $user = $stmtUser->fetch(PDO::FETCH_ASSOC);

    if (!$user) {
        Functions::redirect('index.php', 'User tidak ditemukan!', 'error');
    }

    $currentStatus = (int)($user['is_aktif'] ?? 1);
    $newStatus = $currentStatus === 1 ? 0 : 1;

    // Jika ingin menonaktifkan admin, pastikan bukan admin aktif terakhir
    if ($user['level'] === 'admin' && $newStatus === 0) {
        $stmtAdminCount = $db->prepare("SELECT COUNT(*) AS total FROM user WHERE level = 'admin' AND is_aktif = 1 AND id_user != ?");
        $stmtAdminCount->execute([$idUser]);
        $activeAdminsLeft = (int)($stmtAdminCount->fetch(PDO::FETCH_ASSOC)['total'] ?? 0);

        if ($activeAdminsLeft < 1) {
            Functions::redirect('index.php', 'Tidak dapat menonaktifkan admin aktif terakhir di dalam sistem!', 'error');
        }
    }

    // Update status user
    $stmtUpdate = $db->prepare('UPDATE user SET is_aktif = ? WHERE id_user = ?');
    $stmtUpdate->execute([$newStatus, $idUser]);

    $actionName = $newStatus === 1 ? 'Mengaktifkan' : 'Menonaktifkan';
    $statusText = $newStatus === 1 ? 'diaktifkan (bisa login)' : 'dinonaktifkan (akses login diblokir)';

    Functions::logActivity(
        "{$actionName} akun user: {$user['nama_user']} ({$user['login']})",
        'update',
        'user'
    );

    Functions::redirect(
        'index.php',
        "Status akun user \"{$user['nama_user']}\" berhasil {$statusText}.",
        $newStatus === 1 ? 'success' : 'warning'
    );
} catch (PDOException $e) {
    error_log('[Toggle Status User Error] ' . $e->getMessage());
    Functions::redirect('index.php', 'Terjadi kesalahan saat memperbarui status user.', 'error');
}
