<?php
// file: modules/user/index.php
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
    Functions::redirect('../../index.php', 'Akses ditolak! Hanya admin yang bisa mengelola user.', 'error');
}

$db = (new Database())->getConnection();

// Get parameters for filtering and search
$search = $_GET['search'] ?? '';
$level = $_GET['level'] ?? '';
$status = $_GET['status'] ?? 'all';
$sort_by = $_GET['sort_by'] ?? 'latest';

// Pagination
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$limit = 10;
$offset = ($page - 1) * $limit;

try {
    // Build WHERE conditions
    $whereConditions = ["1=1"];
    $params = [];
    
    if (!empty($search)) {
        $whereConditions[] = "(u.nama_user LIKE ? OR u.login LIKE ?)";
        $params[] = "%$search%";
        $params[] = "%$search%";
    }
    
    if (!empty($level) && $level != 'all') {
        $whereConditions[] = "u.level = ?";
        $params[] = $level;
    }
    
    if ($status === 'active') {
        $whereConditions[] = "u.is_aktif = 1";
    } elseif ($status === 'inactive') {
        $whereConditions[] = "u.is_aktif = 0";
    }
    
    $whereClause = implode(" AND ", $whereConditions);
    
    // Build ORDER BY
    $orderBy = "u.created_at DESC";
    switch($sort_by) {
        case 'nama_asc':
            $orderBy = "u.nama_user ASC";
            break;
        case 'nama_desc':
            $orderBy = "u.nama_user DESC";
            break;
        case 'latest':
            $orderBy = "u.created_at DESC";
            break;
        case 'oldest':
            $orderBy = "u.created_at ASC";
            break;
        case 'level':
            $orderBy = "u.level ASC, u.nama_user ASC";
            break;
        case 'last_login':
            $orderBy = "u.last_login DESC";
            break;
    }
    
    // Get total count for pagination
    $countStmt = $db->prepare("
        SELECT COUNT(*) as total 
        FROM user u 
        WHERE $whereClause
    ");
    $countStmt->execute($params);
    $total_users = $countStmt->fetch(PDO::FETCH_ASSOC)['total'];
    $total_pages = ceil($total_users / $limit);
    
    // Get user data with statistics
    $userStmt = $db->prepare("
        SELECT 
            u.*,
            COALESCE((
                SELECT COUNT(*) 
                FROM penjualan p 
                WHERE p.id_user = u.id_user 
                AND DATE(p.tanggal_penjualan) = CURDATE()
            ), 0) as transaksi_hari_ini,
            COALESCE((
                SELECT COUNT(*) 
                FROM penjualan p 
                WHERE p.id_user = u.id_user 
                AND p.tanggal_penjualan >= DATE_SUB(NOW(), INTERVAL 7 DAY)
            ), 0) as transaksi_7_hari,
            COALESCE((
                SELECT SUM(p.total_harga) 
                FROM penjualan p 
                WHERE p.id_user = u.id_user 
                AND p.tanggal_penjualan >= DATE_SUB(NOW(), INTERVAL 30 DAY)
            ), 0) as total_penjualan_30_hari,
            COALESCE((
                SELECT COUNT(*) 
                FROM log_login ll 
                WHERE ll.id_user = u.id_user 
                AND ll.status = 'success'
                AND ll.login_time >= DATE_SUB(NOW(), INTERVAL 7 DAY)
            ), 0) as login_7_hari,
            COALESCE((
                SELECT MAX(ll.login_time) 
                FROM log_login ll 
                WHERE ll.id_user = u.id_user 
                AND ll.status = 'success'
            ), u.created_at) as last_login_time
        FROM user u
        WHERE $whereClause
        ORDER BY $orderBy
        LIMIT $limit OFFSET $offset
    ");
    $userStmt->execute($params);
    $users = $userStmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Get user statistics for dashboard
    $statsStmt = $db->prepare("
        SELECT 
            COUNT(*) as total_users,
            COUNT(CASE WHEN level = 'admin' THEN 1 END) as total_admin,
            COUNT(CASE WHEN level = 'kasir' THEN 1 END) as total_kasir,
            COUNT(CASE WHEN level = 'gudang' THEN 1 END) as total_gudang,
            COUNT(CASE WHEN is_aktif = 1 THEN 1 END) as active_users,
            COUNT(CASE WHEN is_aktif = 0 THEN 1 END) as inactive_users,
            COUNT(CASE WHEN DATE(last_login) = CURDATE() THEN 1 END) as logged_in_today
        FROM user
    ");
    $statsStmt->execute();
    $user_stats = $statsStmt->fetch(PDO::FETCH_ASSOC);
    
} catch(PDOException $e) {
    $error = "Error mengambil data user: " . $e->getMessage();
    $users = [];
    $user_stats = [
        'total_users' => 0, 'total_admin' => 0, 'total_kasir' => 0, 
        'total_gudang' => 0, 'active_users' => 0, 'inactive_users' => 0,
        'logged_in_today' => 0
    ];
    $total_users = 0;
    $total_pages = 0;
}

$page_title = 'Manajemen User - ' . SITE_NAME;
require_once __DIR__ . '/../../templates/header.php';
?>

<div class="container-fluid py-3">
    <div class="row">
        <div class="col-12">
            <!-- Compact Statistics Cards -->
            <div class="row g-2 mb-3">
                <div class="col-6 col-md-2">
                    <a href="index.php?status=all" class="text-decoration-none">
                        <div class="card border-0 shadow-sm bg-primary bg-opacity-10 text-primary p-2 text-center rounded-3 h-100 <?= ($status === 'all' || empty($status)) && empty($level) && empty($search) ? 'border border-primary border-2' : '' ?>">
                            <small class="text-uppercase fw-semibold" style="font-size: 0.72rem;">Total User</small>
                            <span class="fs-4 fw-bold mt-1"><?= number_format($user_stats['total_users']) ?></span>
                        </div>
                    </a>
                </div>
                <div class="col-6 col-md-2">
                    <a href="index.php?level=admin" class="text-decoration-none">
                        <div class="card border-0 shadow-sm bg-danger bg-opacity-10 text-danger p-2 text-center rounded-3 h-100 <?= $level === 'admin' ? 'border border-danger border-2' : '' ?>">
                            <small class="text-uppercase fw-semibold" style="font-size: 0.72rem;">Admin</small>
                            <span class="fs-4 fw-bold mt-1"><?= number_format($user_stats['total_admin']) ?></span>
                        </div>
                    </a>
                </div>
                <div class="col-6 col-md-2">
                    <a href="index.php?level=kasir" class="text-decoration-none">
                        <div class="card border-0 shadow-sm bg-info bg-opacity-10 text-info p-2 text-center rounded-3 h-100 <?= $level === 'kasir' ? 'border border-info border-2' : '' ?>">
                            <small class="text-uppercase fw-semibold" style="font-size: 0.72rem;">Kasir</small>
                            <span class="fs-4 fw-bold mt-1"><?= number_format($user_stats['total_kasir']) ?></span>
                        </div>
                    </a>
                </div>
                <div class="col-6 col-md-2">
                    <a href="index.php?level=gudang" class="text-decoration-none">
                        <div class="card border-0 shadow-sm bg-warning bg-opacity-10 text-warning p-2 text-center rounded-3 h-100 <?= $level === 'gudang' ? 'border border-warning border-2' : '' ?>">
                            <small class="text-uppercase fw-semibold" style="font-size: 0.72rem;">Gudang</small>
                            <span class="fs-4 fw-bold mt-1"><?= number_format($user_stats['total_gudang']) ?></span>
                        </div>
                    </a>
                </div>
                <div class="col-6 col-md-2">
                    <a href="index.php?status=active" class="text-decoration-none">
                        <div class="card border-0 shadow-sm bg-success bg-opacity-10 text-success p-2 text-center rounded-3 h-100 <?= $status === 'active' ? 'border border-success border-2' : '' ?>">
                            <small class="text-uppercase fw-semibold" style="font-size: 0.72rem;">Aktif</small>
                            <span class="fs-4 fw-bold mt-1"><?= number_format($user_stats['active_users']) ?></span>
                        </div>
                    </a>
                </div>
                <div class="col-6 col-md-2">
                    <a href="index.php?status=inactive" class="text-decoration-none">
                        <div class="card border-0 shadow-sm bg-secondary bg-opacity-10 text-secondary p-2 text-center rounded-3 h-100 <?= $status === 'inactive' ? 'border border-secondary border-2' : '' ?>">
                            <small class="text-uppercase fw-semibold" style="font-size: 0.72rem;">Non-Aktif</small>
                            <span class="fs-4 fw-bold mt-1"><?= number_format($user_stats['inactive_users']) ?></span>
                        </div>
                    </a>
                </div>
            </div>

            <div class="card">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <h5 class="card-title mb-0">
                        <i class="bi bi-people-fill"></i> Manajemen User & Karyawan
                    </h5>
                    <div class="d-flex gap-2">
                        <a href="tambah.php" class="btn btn-success btn-sm">
                            <i class="bi bi-person-plus"></i> Tambah User
                        </a>
                    </div>
                </div>
                <div class="card-body">
                    <!-- Quick Actions -->
                    <div class="row mb-3">
                        <div class="col-md-12">
                            <div class="d-flex gap-2 flex-wrap">
                                <a href="log_login.php" class="btn btn-outline-info btn-sm">
                                    <i class="bi bi-clock-history"></i> Log Login
                                </a>
                                <a href="log_activity.php" class="btn btn-outline-secondary btn-sm">
                                    <i class="bi bi-activity"></i> Log Aktivitas
                                </a>
                                <a href="../laporan/user.php" class="btn btn-outline-warning btn-sm">
                                    <i class="bi bi-graph-up"></i> Laporan User
                                </a>
                            </div>
                        </div>
                    </div>

                    <!-- Inline Search & Filter Bar -->
                    <div class="card bg-light border-0 shadow-sm mb-3">
                        <div class="card-body p-3">
                            <form method="GET" action="" class="row g-2 align-items-center">
                                <!-- Input Pencarian -->
                                <div class="col-12 col-md-4">
                                    <div class="input-group">
                                        <span class="input-group-text bg-white border-end-0 text-muted"><i class="bi bi-search"></i></span>
                                        <input type="text" class="form-control border-start-0" name="search" 
                                               value="<?= htmlspecialchars($search) ?>" 
                                               placeholder="Cari nama atau username...">
                                    </div>
                                </div>

                                <!-- Filter Status (Aktif / Non-Aktif) -->
                                <div class="col-6 col-md-2">
                                    <select class="form-select" name="status">
                                        <option value="all" <?= ($status === 'all' || empty($status)) ? 'selected' : '' ?>>Semua Status</option>
                                        <option value="active" <?= $status === 'active' ? 'selected' : '' ?>>Aktif</option>
                                        <option value="inactive" <?= $status === 'inactive' ? 'selected' : '' ?>>Non-Aktif</option>
                                    </select>
                                </div>

                                <!-- Filter Level -->
                                <div class="col-6 col-md-2">
                                    <select class="form-select" name="level">
                                        <option value="all" <?= (empty($level) || $level === 'all') ? 'selected' : '' ?>>Semua Level</option>
                                        <option value="admin" <?= $level === 'admin' ? 'selected' : '' ?>>Admin</option>
                                        <option value="kasir" <?= $level === 'kasir' ? 'selected' : '' ?>>Kasir</option>
                                        <option value="gudang" <?= $level === 'gudang' ? 'selected' : '' ?>>Gudang</option>
                                    </select>
                                </div>

                                <!-- Urutkan -->
                                <div class="col-6 col-md-2">
                                    <select class="form-select" name="sort_by">
                                        <option value="latest" <?= $sort_by === 'latest' ? 'selected' : '' ?>>Terbaru</option>
                                        <option value="oldest" <?= $sort_by === 'oldest' ? 'selected' : '' ?>>Terlama</option>
                                        <option value="nama_asc" <?= $sort_by === 'nama_asc' ? 'selected' : '' ?>>Nama A-Z</option>
                                        <option value="nama_desc" <?= $sort_by === 'nama_desc' ? 'selected' : '' ?>>Nama Z-A</option>
                                    </select>
                                </div>

                                <!-- Tombol Filter & Reset -->
                                <div class="col-12 col-md-2 d-flex gap-1">
                                    <button type="submit" class="btn btn-primary flex-fill">
                                        <i class="bi bi-funnel-fill"></i> Terapkan
                                    </button>
                                    <?php if (!empty($search) || ($level && $level !== 'all') || ($status && $status !== 'all') || $sort_by !== 'latest'): ?>
                                    <a href="index.php" class="btn btn-outline-secondary" title="Reset Filter">
                                        <i class="bi bi-arrow-counterclockwise"></i>
                                    </a>
                                    <?php endif; ?>
                                </div>
                            </form>
                        </div>
                    </div>

                    <!-- Filter Summary (Jika filter aktif) -->
                    <?php if (!empty($search) || ($level && $level !== 'all') || ($status && $status !== 'all')): ?>
                    <div class="row mb-2">
                        <div class="col-md-12">
                            <div class="alert alert-info py-2 mb-2 d-flex justify-content-between align-items-center">
                                <small>
                                    <i class="bi bi-info-circle-fill me-1"></i> Filter Aktif:
                                    <?php if (!empty($search)): ?>
                                        <span class="badge bg-light text-dark border ms-1">Pencarian: "<?= htmlspecialchars($search) ?>"</span>
                                    <?php endif; ?>
                                    <?php if ($level && $level !== 'all'): ?>
                                        <span class="badge bg-light text-dark border ms-1">Level: <?= ucfirst($level) ?></span>
                                    <?php endif; ?>
                                    <?php if ($status && $status !== 'all'): ?>
                                        <span class="badge bg-light text-dark border ms-1">Status: <?= $status === 'active' ? 'Aktif' : 'Non-Aktif' ?></span>
                                    <?php endif; ?>
                                    <span class="ms-2 text-muted">(Ditemukan <strong><?= number_format($total_users) ?></strong> user)</span>
                                </small>
                                <a href="index.php" class="btn btn-sm btn-link text-decoration-none py-0">Reset</a>
                            </div>
                        </div>
                    </div>
                    <?php endif; ?>

                    <?php if (isset($error)): ?>
                    <div class="alert alert-danger">
                        <?= $error ?>
                    </div>
                    <?php endif; ?>

                    <!-- Users Table -->
                    <div class="table-responsive">
                        <table class="table table-striped table-hover">
                            <thead class="table-dark">
                                <tr>
                                    <th width="50">#</th>
                                    <th>User</th>
                                    <th width="100" class="text-center">Level</th>
                                    <th width="120" class="text-center">Status</th>
                                    <th width="120" class="text-center">Transaksi Hari Ini</th>
                                    <th width="120" class="text-center">Transaksi 7 Hari</th>
                                    <th width="150" class="text-end">Penjualan 30 Hari</th>
                                    <th width="120" class="text-center">Login 7 Hari</th>
                                    <th width="150" class="text-center">Terakhir Login</th>
                                    <th width="120" class="text-center">Bergabung</th>
                                    <th width="160" class="text-center">Aksi</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (empty($users)): ?>
                                <tr>
                                    <td colspan="11" class="text-center text-muted py-4">
                                        <i class="bi bi-people display-4 d-block mb-2"></i>
                                        Tidak ada data user
                                        <?php if (!empty($search) || $level || $status != 'all'): ?>
                                        <br>
                                        <small>Coba ubah filter atau <a href="index.php">reset filter</a></small>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                                <?php else: ?>
                                <?php foreach ($users as $index => $user): ?>
                                <tr>
                                    <td><?= $offset + $index + 1 ?></td>
                                    <td>
                                        <div class="d-flex align-items-center">
                                            <div class="avatar me-3">
                                                <div class="bg-<?= $user['level'] == 'admin' ? 'danger' : ($user['level'] == 'kasir' ? 'success' : 'warning') ?> rounded-circle d-flex align-items-center justify-content-center text-white" style="width: 40px; height: 40px;">
                                                    <i class="bi bi-person-fill"></i>
                                                </div>
                                            </div>
                                            <div>
                                                <strong><?= htmlspecialchars($user['nama_user']) ?></strong>
                                                <br>
                                                <small class="text-muted">@<?= htmlspecialchars($user['login']) ?></small>
                                                <br>
                                                <small class="text-muted">ID: <?= $user['id_user'] ?></small>
                                            </div>
                                        </div>
                                    </td>
                                    <td class="text-center">
                                        <?php
                                        $level_badge = [
                                            'admin' => 'bg-danger',
                                            'kasir' => 'bg-success', 
                                            'gudang' => 'bg-warning'
                                        ][$user['level']] ?? 'bg-secondary';
                                        ?>
                                        <span class="badge <?= $level_badge ?>">
                                            <i class="bi bi-<?= $user['level'] == 'admin' ? 'shield-shaded' : ($user['level'] == 'kasir' ? 'cash-coin' : 'box-seam') ?>"></i>
                                            <?= ucfirst($user['level']) ?>
                                        </span>
                                    </td>
                                    <td class="text-center">
                                        <?php if ($user['is_aktif']): ?>
                                            <span class="badge bg-success">
                                                <i class="bi bi-check-circle"></i> Aktif
                                            </span>
                                        <?php else: ?>
                                            <span class="badge bg-secondary">
                                                <i class="bi bi-x-circle"></i> Non-Aktif
                                            </span>
                                        <?php endif; ?>
                                    </td>
                                    <td class="text-center">
                                        <span class="badge bg-<?= $user['transaksi_hari_ini'] > 0 ? 'primary' : 'secondary' ?>">
                                            <?= number_format($user['transaksi_hari_ini']) ?> trans
                                        </span>
                                    </td>
                                    <td class="text-center">
                                        <span class="badge bg-info">
                                            <?= number_format($user['transaksi_7_hari']) ?> trans
                                        </span>
                                    </td>
                                    <td class="text-end">
                                        <?php if ($user['total_penjualan_30_hari'] > 0): ?>
                                            <strong class="text-success">
                                                Rp <?= number_format($user['total_penjualan_30_hari'], 0, ',', '.') ?>
                                            </strong>
                                        <?php else: ?>
                                            <span class="text-muted">-</span>
                                        <?php endif; ?>
                                    </td>
                                    <td class="text-center">
                                        <span class="badge bg-<?= $user['login_7_hari'] > 0 ? 'dark' : 'secondary' ?>">
                                            <?= number_format($user['login_7_hari']) ?>x
                                        </span>
                                    </td>
                                    <td class="text-center">
                                        <small class="text-muted">
                                            <?= $user['last_login_time'] ? date('d/m/Y H:i', strtotime($user['last_login_time'])) : 'Belum login' ?>
                                        </small>
                                    </td>
                                    <td class="text-center">
                                        <small class="text-muted">
                                            <?= date('d/m/Y', strtotime($user['created_at'])) ?>
                                        </small>
                                    </td>
                                    <td class="text-center">
                                        <div class="btn-group btn-group-sm">
                                            <button class="btn btn-outline-primary" 
                                                    onclick="viewUserDetail(<?= $user['id_user'] ?>)"
                                                    title="Detail">
                                                <i class="bi bi-eye"></i>
                                            </button>
                                            <a href="edit.php?id=<?= $user['id_user'] ?>" 
                                               class="btn btn-outline-warning" title="Edit Data">
                                                <i class="bi bi-pencil"></i>
                                            </a>
                                            <?php if ($user['is_aktif']): ?>
                                                <?php if ($user['id_user'] != $_SESSION['user_id']): ?>
                                                <button class="btn btn-outline-secondary" 
                                                        onclick="toggleStatus(<?= $user['id_user'] ?>, '<?= htmlspecialchars($user['nama_user'], ENT_QUOTES, 'UTF-8') ?>', 1)"
                                                        title="Nonaktifkan Akun">
                                                    <i class="bi bi-person-x"></i>
                                                </button>
                                                <?php else: ?>
                                                <button class="btn btn-outline-secondary" disabled title="Tidak bisa menonaktifkan akun sendiri">
                                                    <i class="bi bi-person-x"></i>
                                                </button>
                                                <?php endif; ?>
                                            <?php else: ?>
                                                <button class="btn btn-outline-success" 
                                                        onclick="toggleStatus(<?= $user['id_user'] ?>, '<?= htmlspecialchars($user['nama_user'], ENT_QUOTES, 'UTF-8') ?>', 0)"
                                                        title="Aktifkan Akun">
                                                    <i class="bi bi-person-check"></i>
                                                </button>
                                            <?php endif; ?>
                                            <?php if ($user['id_user'] != $_SESSION['user_id']): ?>
                                            <button class="btn btn-outline-danger" 
                                                    onclick="confirmDelete(<?= $user['id_user'] ?>, '<?= htmlspecialchars($user['nama_user'], ENT_QUOTES, 'UTF-8') ?>')"
                                                    title="Hapus">
                                                <i class="bi bi-trash"></i>
                                            </button>
                                            <?php else: ?>
                                            <button class="btn btn-outline-secondary" disabled title="Tidak bisa hapus diri sendiri">
                                                <i class="bi bi-trash"></i>
                                            </button>
                                            <?php endif; ?>
                                        </div>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>

                    <!-- Pagination -->
                    <?php if ($total_pages > 1): ?>
                    <nav aria-label="Page navigation">
                        <ul class="pagination justify-content-center">
                            <li class="page-item <?= $page <= 1 ? 'disabled' : '' ?>">
                                <a class="page-link" href="?<?= http_build_query(array_merge($_GET, ['page' => $page - 1])) ?>">
                                    <i class="bi bi-chevron-left"></i>
                                </a>
                            </li>
                            
                            <?php for ($i = 1; $i <= $total_pages; $i++): ?>
                                <li class="page-item <?= $i == $page ? 'active' : '' ?>">
                                    <a class="page-link" href="?<?= http_build_query(array_merge($_GET, ['page' => $i])) ?>">
                                        <?= $i ?>
                                    </a>
                                </li>
                            <?php endfor; ?>
                            
                            <li class="page-item <?= $page >= $total_pages ? 'disabled' : '' ?>">
                                <a class="page-link" href="?<?= http_build_query(array_merge($_GET, ['page' => $page + 1])) ?>">
                                    <i class="bi bi-chevron-right"></i>
                                </a>
                            </li>
                        </ul>
                    </nav>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
function toggleStatus(userId, userName, currentStatus) {
    const actionText = currentStatus === 1 ? 'menonaktifkan' : 'mengaktifkan kembali';
    if (confirm(`Apakah Anda yakin ingin ${actionText} akun user "${userName}"?`)) {
        window.location.href = `toggle_status.php?id=${userId}`;
    }
}

function confirmDelete(userId, userName) {
    if (confirm(`Apakah Anda yakin ingin menghapus user "${userName}"?`)) {
        window.location.href = `hapus.php?id=${userId}`;
    }
}

function viewUserDetail(userId) {
    // Implement view user detail modal
    alert(`Detail user ID: ${userId} - Fitur dalam pengembangan`);
}
</script>

<?php
require_once __DIR__ . '/../../templates/footer.php';
?>