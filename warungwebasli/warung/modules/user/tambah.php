<?php
// file: modules/user/tambah.php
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

// Only admin can access user management
if ($_SESSION['level'] != 'admin') {
    Functions::redirect('../../index.php', 'Akses ditolak! Hanya admin yang bisa menambah user.', 'error');
}

$db = (new Database())->getConnection();

// Initialize variables
$errors = [];
$success = '';
$form_data = [
    'login' => '',
    'nama_user' => '',
    'level' => 'kasir',
    'is_aktif' => 1
];

// Process form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Sanitize input
    $form_data['login'] = trim($_POST['login'] ?? '');
    $form_data['nama_user'] = trim($_POST['nama_user'] ?? '');
    $form_data['level'] = $_POST['level'] ?? 'kasir';
    $form_data['is_aktif'] = isset($_POST['is_aktif']) ? 1 : 0;
    $password = $_POST['password'] ?? '';
    $confirm_password = $_POST['confirm_password'] ?? '';

    // Validation
    if (empty($form_data['login'])) {
        $errors['login'] = 'Username wajib diisi';
    } elseif (strlen($form_data['login']) < 3) {
        $errors['login'] = 'Username minimal 3 karakter';
    } elseif (!preg_match('/^[a-zA-Z0-9_]+$/', $form_data['login'])) {
        $errors['login'] = 'Username hanya boleh mengandung huruf, angka, dan underscore';
    } else {
        // Check if username already exists
        try {
            $checkStmt = $db->prepare("SELECT id_user FROM user WHERE login = ?");
            $checkStmt->execute([$form_data['login']]);
            if ($checkStmt->fetch()) {
                $errors['login'] = 'Username sudah digunakan';
            }
        } catch(PDOException $e) {
            $errors[] = 'Error checking username: ' . $e->getMessage();
        }
    }

    if (empty($form_data['nama_user'])) {
        $errors['nama_user'] = 'Nama user wajib diisi';
    } elseif (strlen($form_data['nama_user']) < 2) {
        $errors['nama_user'] = 'Nama user minimal 2 karakter';
    }

    if (empty($password)) {
        $errors['password'] = 'Password wajib diisi';
    } elseif (strlen($password) < 6) {
        $errors['password'] = 'Password minimal 6 karakter';
    } elseif (!preg_match('/[A-Z]/', $password) || !preg_match('/[a-z]/', $password) || !preg_match('/[0-9]/', $password)) {
        $errors['password'] = 'Password harus mengandung huruf besar, huruf kecil, dan angka';
    }

    if ($password !== $confirm_password) {
        $errors['confirm_password'] = 'Konfirmasi password tidak cocok';
    }

    if (!in_array($form_data['level'], ['admin', 'kasir', 'gudang'])) {
        $errors['level'] = 'Level user tidak valid';
    }

    // If no errors, insert user
    if (empty($errors)) {
        try {
            $db->beginTransaction();

            // Hash password
            $hashed_password = password_hash($password, PASSWORD_DEFAULT);

            // Insert user
            $insertStmt = $db->prepare("
                INSERT INTO user (login, nama_user, password, level, is_aktif, created_at, updated_at) 
                VALUES (?, ?, ?, ?, ?, NOW(), NOW())
            ");
            $insertStmt->execute([
                $form_data['login'],
                $form_data['nama_user'],
                $hashed_password,
                $form_data['level'],
                $form_data['is_aktif']
            ]);

            $new_user_id = $db->lastInsertId();

            // Log activity
            $logStmt = $db->prepare("
                INSERT INTO log_activity (id_user, activity_type, description, ip_address, user_agent) 
                VALUES (?, 'create', ?, ?, ?)
            ");
            $logStmt->execute([
                $_SESSION['user_id'],
                "Menambah user baru: {$form_data['nama_user']} ({$form_data['login']}) - Level: {$form_data['level']}",
                $_SERVER['REMOTE_ADDR'],
                $_SERVER['HTTP_USER_AGENT']
            ]);

            $db->commit();

            $success = "User <strong>{$form_data['nama_user']}</strong> berhasil ditambahkan!";
            
            // Reset form
            $form_data = [
                'login' => '',
                'nama_user' => '',
                'level' => 'kasir',
                'is_aktif' => 1
            ];

        } catch(PDOException $e) {
            $db->rollBack();
            $errors[] = 'Error menambah user: ' . $e->getMessage();
        }
    }
}

$page_title = 'Tambah User - ' . SITE_NAME;
require_once __DIR__ . '/../../templates/header.php';
?>

<div class="container-fluid py-3">
    <div class="row justify-content-center">
        <div class="col-md-8 col-lg-6">
            <div class="card">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <h5 class="card-title mb-0">
                        <i class="bi bi-person-plus"></i> Tambah User Baru
                    </h5>
                    <a href="index.php" class="btn btn-outline-secondary btn-sm">
                        <i class="bi bi-arrow-left"></i> Kembali
                    </a>
                </div>
                <div class="card-body">
                    <?php if ($success): ?>
                    <div class="alert alert-success">
                        <i class="bi bi-check-circle-fill"></i> <?= $success ?>
                        <div class="mt-2">
                            <a href="index.php" class="btn btn-success btn-sm">Lihat Daftar User</a>
                            <a href="tambah.php" class="btn btn-outline-primary btn-sm">Tambah User Lain</a>
                        </div>
                    </div>
                    <?php endif; ?>

                    <?php if (!empty($errors)): ?>
                    <div class="alert alert-danger">
                        <i class="bi bi-exclamation-triangle-fill"></i>
                        <strong>Terjadi kesalahan:</strong>
                        <ul class="mb-0 mt-2">
                            <?php foreach ($errors as $error): ?>
                                <li><?= $error ?></li>
                            <?php endforeach; ?>
                        </ul>
                    </div>
                    <?php endif; ?>

                    <form method="POST" id="userForm" class="needs-validation" novalidate>
                        <div class="row">
                            <div class="col-md-6">
                                <!-- Login Info -->
                                <div class="card mb-4">
                                    <div class="card-header bg-light">
                                        <h6 class="card-title mb-0">
                                            <i class="bi bi-person-badge"></i> Informasi Login
                                        </h6>
                                    </div>
                                    <div class="card-body">
                                        <div class="mb-3">
                                            <label for="login" class="form-label">
                                                Username <span class="text-danger">*</span>
                                            </label>
                                            <input type="text" 
                                                   class="form-control <?= isset($errors['login']) ? 'is-invalid' : '' ?>" 
                                                   id="login" 
                                                   name="login" 
                                                   value="<?= htmlspecialchars($form_data['login']) ?>" 
                                                   required
                                                   minlength="3"
                                                   pattern="[a-zA-Z0-9_]+"
                                                   placeholder="contoh: kasir_01">
                                            <div class="form-text">
                                                Hanya boleh huruf, angka, dan underscore. Minimal 3 karakter.
                                            </div>
                                            <?php if (isset($errors['login'])): ?>
                                            <div class="invalid-feedback">
                                                <?= $errors['login'] ?>
                                            </div>
                                            <?php endif; ?>
                                        </div>

                                        <div class="mb-3">
                                            <label for="nama_user" class="form-label">
                                                Nama Lengkap <span class="text-danger">*</span>
                                            </label>
                                            <input type="text" 
                                                   class="form-control <?= isset($errors['nama_user']) ? 'is-invalid' : '' ?>" 
                                                   id="nama_user" 
                                                   name="nama_user" 
                                                   value="<?= htmlspecialchars($form_data['nama_user']) ?>" 
                                                   required
                                                   minlength="2"
                                                   placeholder="Nama lengkap user">
                                            <?php if (isset($errors['nama_user'])): ?>
                                            <div class="invalid-feedback">
                                                <?= $errors['nama_user'] ?>
                                            </div>
                                            <?php endif; ?>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <div class="col-md-6">
                                <!-- Security & Role -->
                                <div class="card mb-4">
                                    <div class="card-header bg-light">
                                        <h6 class="card-title mb-0">
                                            <i class="bi bi-shield-lock"></i> Keamanan & Role
                                        </h6>
                                    </div>
                                    <div class="card-body">
                                        <div class="mb-3">
                                            <label for="password" class="form-label">
                                                Password <span class="text-danger">*</span>
                                            </label>
                                            <div class="input-group">
                                                <input type="password" 
                                                       class="form-control <?= isset($errors['password']) ? 'is-invalid' : '' ?>" 
                                                       id="password" 
                                                       name="password" 
                                                       required
                                                       minlength="6"
                                                       placeholder="Minimal 6 karakter">
                                                <button type="button" class="btn btn-outline-secondary" onclick="togglePassword('password')">
                                                    <i class="bi bi-eye"></i>
                                                </button>
                                            </div>
                                            <div class="form-text">
                                                Harus mengandung huruf besar, huruf kecil, dan angka.
                                            </div>
                                            <?php if (isset($errors['password'])): ?>
                                            <div class="invalid-feedback">
                                                <?= $errors['password'] ?>
                                            </div>
                                            <?php endif; ?>
                                        </div>

                                        <div class="mb-3">
                                            <label for="confirm_password" class="form-label">
                                                Konfirmasi Password <span class="text-danger">*</span>
                                            </label>
                                            <div class="input-group">
                                                <input type="password" 
                                                       class="form-control <?= isset($errors['confirm_password']) ? 'is-invalid' : '' ?>" 
                                                       id="confirm_password" 
                                                       name="confirm_password" 
                                                       required
                                                       placeholder="Ketik ulang password">
                                                <button type="button" class="btn btn-outline-secondary" onclick="togglePassword('confirm_password')">
                                                    <i class="bi bi-eye"></i>
                                                </button>
                                            </div>
                                            <?php if (isset($errors['confirm_password'])): ?>
                                            <div class="invalid-feedback">
                                                <?= $errors['confirm_password'] ?>
                                            </div>
                                            <?php endif; ?>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Role & Status -->
                        <div class="card mb-4">
                            <div class="card-header bg-light">
                                <h6 class="card-title mb-0">
                                    <i class="bi bi-person-gear"></i> Role & Status
                                </h6>
                            </div>
                            <div class="card-body">
                                <div class="row">
                                    <div class="col-md-6">
                                        <div class="mb-3">
                                            <label for="level" class="form-label">
                                                Level User <span class="text-danger">*</span>
                                            </label>
                                            <select class="form-select <?= isset($errors['level']) ? 'is-invalid' : '' ?>" 
                                                    id="level" 
                                                    name="level" 
                                                    required>
                                                <option value="kasir" <?= $form_data['level'] == 'kasir' ? 'selected' : '' ?>>Kasir</option>
                                                <option value="gudang" <?= $form_data['level'] == 'gudang' ? 'selected' : '' ?>>Gudang</option>
                                                <option value="admin" <?= $form_data['level'] == 'admin' ? 'selected' : '' ?>>Admin</option>
                                            </select>
                                            <div class="form-text">
                                                <strong>Admin:</strong> Akses penuh sistem<br>
                                                <strong>Kasir:</strong> Transaksi penjualan<br>
                                                <strong>Gudang:</strong> Management stok barang
                                            </div>
                                            <?php if (isset($errors['level'])): ?>
                                            <div class="invalid-feedback">
                                                <?= $errors['level'] ?>
                                            </div>
                                            <?php endif; ?>
                                        </div>
                                    </div>
                                    <div class="col-md-6">
                                        <div class="mb-3">
                                            <label class="form-label">Status User</label>
                                            <div class="form-check form-switch">
                                                <input class="form-check-input" 
                                                       type="checkbox" 
                                                       id="is_aktif" 
                                                       name="is_aktif" 
                                                       value="1" 
                                                       <?= $form_data['is_aktif'] ? 'checked' : '' ?>>
                                                <label class="form-check-label" for="is_aktif">
                                                    User Aktif
                                                </label>
                                            </div>
                                            <div class="form-text">
                                                Non-aktifkan jika user sedang tidak bertugas.
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Level Info Cards -->
                        <div class="row mb-4">
                            <div class="col-md-4">
                                <div class="card border-primary">
                                    <div class="card-body text-center">
                                        <i class="bi bi-cash-coin display-6 text-primary"></i>
                                        <h6 class="card-title mt-2">Kasir</h6>
                                        <small class="text-muted">
                                            Melayani transaksi penjualan, melihat laporan harian
                                        </small>
                                    </div>
                                </div>
                            </div>
                            <div class="col-md-4">
                                <div class="card border-warning">
                                    <div class="card-body text-center">
                                        <i class="bi bi-box-seam display-6 text-warning"></i>
                                        <h6 class="card-title mt-2">Gudang</h6>
                                        <small class="text-muted">
                                            Management stok barang, restock, laporan inventory
                                        </small>
                                    </div>
                                </div>
                            </div>
                            <div class="col-md-4">
                                <div class="card border-danger">
                                    <div class="card-body text-center">
                                        <i class="bi bi-shield-shaded display-6 text-danger"></i>
                                        <h6 class="card-title mt-2">Admin</h6>
                                        <small class="text-muted">
                                            Akses penuh sistem, management user, semua laporan
                                        </small>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Form Actions -->
                        <div class="d-flex justify-content-between">
                            <a href="index.php" class="btn btn-outline-secondary">
                                <i class="bi bi-arrow-left"></i> Kembali
                            </a>
                            <div>
                                <button type="reset" class="btn btn-outline-danger">
                                    <i class="bi bi-arrow-clockwise"></i> Reset
                                </button>
                                <button type="submit" class="btn btn-success">
                                    <i class="bi bi-person-plus"></i> Tambah User
                                </button>
                            </div>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
function togglePassword(fieldId) {
    const field = document.getElementById(fieldId);
    const icon = field.nextElementSibling.querySelector('i');
    
    if (field.type === 'password') {
        field.type = 'text';
        icon.classList.remove('bi-eye');
        icon.classList.add('bi-eye-slash');
    } else {
        field.type = 'password';
        icon.classList.remove('bi-eye-slash');
        icon.classList.add('bi-eye');
    }
}

// Password strength indicator
document.getElementById('password').addEventListener('input', function() {
    const password = this.value;
    const strength = checkPasswordStrength(password);
    const strengthBar = document.getElementById('passwordStrength');
    
    if (strengthBar) {
        strengthBar.style.width = strength.percentage + '%';
        strengthBar.className = 'progress-bar ' + strength.class;
        strengthBar.textContent = strength.text;
    }
});

function checkPasswordStrength(password) {
    let strength = 0;
    
    if (password.length >= 6) strength++;
    if (password.match(/[a-z]/)) strength++;
    if (password.match(/[A-Z]/)) strength++;
    if (password.match(/[0-9]/)) strength++;
    if (password.match(/[^a-zA-Z0-9]/)) strength++;
    
    switch(strength) {
        case 0:
        case 1:
            return { percentage: 20, class: 'bg-danger', text: 'Lemah' };
        case 2:
            return { percentage: 40, class: 'bg-warning', text: 'Cukup' };
        case 3:
            return { percentage: 60, class: 'bg-info', text: 'Baik' };
        case 4:
            return { percentage: 80, class: 'bg-primary', text: 'Kuat' };
        case 5:
            return { percentage: 100, class: 'bg-success', text: 'Sangat Kuat' };
    }
}

// Form validation
document.getElementById('userForm').addEventListener('submit', function(e) {
    if (!this.checkValidity()) {
        e.preventDefault();
        e.stopPropagation();
    }
    this.classList.add('was-validated');
});
</script>

<?php
require_once __DIR__ . '/../../templates/footer.php';
?>