<?php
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

// Only admin can access
if ($_SESSION['level'] != 'admin') {
    Functions::redirect('../../index.php', 'Akses ditolak!', 'error');
}

$db = (new Database())->getConnection();

// Get user ID from URL
$id_user = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if ($id_user == 0) {
    Functions::redirect('index.php', 'User tidak valid!', 'error');
}

// Get user data
try {
    $stmt = $db->prepare("SELECT * FROM user WHERE id_user = ?");
    $stmt->execute([$id_user]);
    $user = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$user) {
        Functions::redirect('index.php', 'User tidak ditemukan!', 'error');
    }
} catch(PDOException $e) {
    Functions::redirect('index.php', 'Error: ' . $e->getMessage(), 'error');
}

$error = '';

// Handle form submission
if ($_POST) {
    $nama_user = Security::sanitize($_POST['nama_user'] ?? '');
    $login = Security::sanitize($_POST['login'] ?? '');
    $level = Security::sanitize($_POST['level'] ?? 'kasir');
    $is_aktif = isset($_POST['is_aktif']) ? (int)$_POST['is_aktif'] : 1;
    $password = $_POST['password'] ?? '';
    $password_confirm = $_POST['password_confirm'] ?? '';
    
    // Validation
    if (empty($nama_user) || empty($login)) {
        $error = 'Nama dan username harus diisi!';
    } elseif ($id_user === (int)($_SESSION['user_id'] ?? 0) && $is_aktif === 0) {
        $error = 'Anda tidak dapat menonaktifkan akun Anda sendiri yang sedang digunakan!';
    } elseif (!empty($password) && $password !== $password_confirm) {
        $error = 'Konfirmasi password tidak sesuai!';
    } elseif (!empty($password) && strlen($password) < 6) {
        $error = 'Password minimal 6 karakter!';
    } else {
        try {
            // Check if username already exists (excluding current user)
            $stmt = $db->prepare("SELECT id_user FROM user WHERE login = ? AND id_user != ?");
            $stmt->execute([$login, $id_user]);
            
            if ($stmt->rowCount() > 0) {
                $error = 'Username sudah digunakan!';
            } else {
                // Jika level admin dinonaktifkan, pastikan bukan admin aktif terakhir
                if ($user['level'] === 'admin' && $is_aktif === 0) {
                    $stmtAdminCount = $db->prepare("SELECT COUNT(*) AS total FROM user WHERE level = 'admin' AND is_aktif = 1 AND id_user != ?");
                    $stmtAdminCount->execute([$id_user]);
                    $activeAdminsLeft = (int)($stmtAdminCount->fetch(PDO::FETCH_ASSOC)['total'] ?? 0);

                    if ($activeAdminsLeft < 1) {
                        $error = 'Tidak dapat menonaktifkan admin terakhir di sistem!';
                    }
                }

                if (empty($error)) {
                    // Update user
                    if (!empty($password)) {
                        // Update with new password
                        $hashed_password = password_hash($password, PASSWORD_DEFAULT);
                        $stmt = $db->prepare("UPDATE user SET nama_user = ?, login = ?, level = ?, is_aktif = ?, password = ? WHERE id_user = ?");
                        $stmt->execute([$nama_user, $login, $level, $is_aktif, $hashed_password, $id_user]);
                    } else {
                        // Update without changing password
                        $stmt = $db->prepare("UPDATE user SET nama_user = ?, login = ?, level = ?, is_aktif = ? WHERE id_user = ?");
                        $stmt->execute([$nama_user, $login, $level, $is_aktif, $id_user]);
                    }

                    Functions::logActivity("Mengubah data user: $nama_user ($login) - Status: " . ($is_aktif ? 'Aktif' : 'Non-Aktif'), 'update', 'user');
                    Functions::redirect('index.php', 'User berhasil diupdate!', 'success');
                }
            }
        } catch(PDOException $e) {
            $error = 'Gagal update user: ' . $e->getMessage();
        }
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit User - <?= SITE_NAME ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css">
    <link href="../../assets/css/style.css" rel="stylesheet">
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
                <a class="nav-link text-center active" href="../../modules/user/index.php">
                    <i class="bi bi-people d-block"></i>
                    <small>User</small>
                </a>
                <?php endif; ?>
                <a class="nav-link text-center" href="../../modules/barang/index.php">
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
            <div class="col-md-6">
                <div class="card">
                    <div class="card-header">
                        <h5 class="card-title mb-0">
                            <i class="bi bi-pencil"></i> Edit User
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

                        <form method="POST" action="">
                            <div class="mb-3">
                                <label for="nama_user" class="form-label">Nama Lengkap</label>
                                <input type="text" class="form-control" id="nama_user" name="nama_user" 
                                       value="<?= htmlspecialchars($_POST['nama_user'] ?? $user['nama_user']) ?>" required>
                            </div>

                            <div class="mb-3">
                                <label for="login" class="form-label">Username</label>
                                <input type="text" class="form-control" id="login" name="login" 
                                       value="<?= htmlspecialchars($_POST['login'] ?? $user['login']) ?>" required>
                                <div class="form-text">Username untuk login</div>
                            </div>

                            <div class="mb-3">
                                <label for="level" class="form-label">Level User</label>
                                <select class="form-select" id="level" name="level" required>
                                    <option value="kasir" <?= ($_POST['level'] ?? $user['level']) == 'kasir' ? 'selected' : '' ?>>Kasir</option>
                                    <option value="gudang" <?= ($_POST['level'] ?? $user['level']) == 'gudang' ? 'selected' : '' ?>>Gudang</option>
                                    <option value="admin" <?= ($_POST['level'] ?? $user['level']) == 'admin' ? 'selected' : '' ?>>Admin</option>
                                </select>
                            </div>

                            <div class="mb-3">
                                <label for="is_aktif" class="form-label">Status Akun</label>
                                <select class="form-select" id="is_aktif" name="is_aktif" required>
                                    <option value="1" <?= (string)($_POST['is_aktif'] ?? $user['is_aktif']) === '1' ? 'selected' : '' ?>>Aktif (Bisa Login)</option>
                                    <option value="0" <?= (string)($_POST['is_aktif'] ?? $user['is_aktif']) === '0' ? 'selected' : '' ?>>Non-Aktif (Diblokir / Tidak Bisa Login)</option>
                                </select>
                                <div class="form-text">User non-aktif tidak akan dapat login, tetapi riwayat transaksi kasir & keuangannya tetap aman di laporan.</div>
                            </div>

                            <div class="mb-3">
                                <label for="password" class="form-label">Password Baru</label>
                                <input type="password" class="form-control" id="password" name="password">
                                <div class="form-text">Kosongkan jika tidak ingin mengubah password</div>
                            </div>

                            <div class="mb-4">
                                <label for="password_confirm" class="form-label">Konfirmasi Password Baru</label>
                                <input type="password" class="form-control" id="password_confirm" name="password_confirm">
                            </div>

                            <div class="d-grid gap-2 d-md-flex justify-content-md-end">
                                <a href="index.php" class="btn btn-secondary me-md-2">
                                    <i class="bi bi-arrow-left"></i> Kembali
                                </a>
                                <button type="submit" class="btn btn-primary">
                                    <i class="bi bi-check-lg"></i> Update User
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
    <!-- Custom JS -->
    <script src="../../assets/js/main.js"></script>
</body>
</html>