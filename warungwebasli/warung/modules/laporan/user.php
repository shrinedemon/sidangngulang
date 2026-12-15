<?php
// file: modules/laporan/user.php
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

// Only admin can access user report
if ($_SESSION['level'] != 'admin') {
    Functions::redirect('../../index.php', 'Akses ditolak! Hanya admin yang bisa melihat laporan user.', 'error');
}

$db = (new Database())->getConnection();

// Get parameters for filtering
$level = $_GET['level'] ?? '';
$status = $_GET['status'] ?? 'active';
$sort_by = $_GET['sort_by'] ?? 'nama_asc';

try {
    // Build WHERE conditions
    $whereConditions = ["1=1"];
    $params = [];
    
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
    $orderBy = "u.nama_user ASC";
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
    }
    
    // Get user statistics
    $statsStmt = $db->prepare("
        SELECT 
            COUNT(*) as total_users,
            COUNT(CASE WHEN u.level = 'admin' THEN 1 END) as total_admin,
            COUNT(CASE WHEN u.level = 'kasir' THEN 1 END) as total_kasir,
            COUNT(CASE WHEN u.level = 'gudang' THEN 1 END) as total_gudang,
            COUNT(CASE WHEN u.is_aktif = 1 THEN 1 END) as active_users,
            COUNT(CASE WHEN u.is_aktif = 0 THEN 1 END) as inactive_users,
            COUNT(CASE WHEN DATE(u.last_login) = CURDATE() THEN 1 END) as logged_in_today
        FROM user u
        WHERE $whereClause
    ");
    $statsStmt->execute($params);
    $user_stats = $statsStmt->fetch(PDO::FETCH_ASSOC);
    
    // Get user list with detailed info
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
                SELECT MAX(ll.login_time) 
                FROM log_login ll 
                WHERE ll.id_user = u.id_user 
                AND ll.status = 'success'
            ), u.created_at) as last_login_time,
            COALESCE((
                SELECT COUNT(*) 
                FROM log_login ll 
                WHERE ll.id_user = u.id_user 
                AND ll.status = 'success'
                AND ll.login_time >= DATE_SUB(NOW(), INTERVAL 30 DAY)
            ), 0) as total_login_30_hari
        FROM user u
        WHERE $whereClause
        ORDER BY $orderBy
    ");
    $userStmt->execute($params);
    $user_data = $userStmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Get user activity log (last 7 days)
    $activityStmt = $db->prepare("
        SELECT 
            la.id_user,
            u.nama_user,
            COUNT(*) as total_activities,
            COUNT(CASE WHEN la.activity_type = 'login' THEN 1 END) as total_logins,
            COUNT(CASE WHEN la.activity_type = 'create' THEN 1 END) as total_creates,
            COUNT(CASE WHEN la.activity_type = 'update' THEN 1 END) as total_updates,
            COUNT(CASE WHEN la.activity_type = 'delete' THEN 1 END) as total_deletes,
            MAX(la.created_at) as last_activity
        FROM log_activity la
        JOIN user u ON la.id_user = u.id_user
        WHERE la.created_at >= DATE_SUB(NOW(), INTERVAL 7 DAY)
        GROUP BY la.id_user, u.nama_user
        ORDER BY total_activities DESC
        LIMIT 10
    ");
    $activityStmt->execute();
    $user_activities = $activityStmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Get login statistics by hour (for peak hours)
    $loginHourStmt = $db->prepare("
        SELECT 
            HOUR(ll.login_time) as hour,
            COUNT(*) as total_logins,
            COUNT(DISTINCT ll.id_user) as unique_users
        FROM log_login ll
        WHERE ll.login_time >= DATE_SUB(NOW(), INTERVAL 30 DAY)
        AND ll.status = 'success'
        GROUP BY HOUR(ll.login_time)
        ORDER BY hour ASC
    ");
    $loginHourStmt->execute();
    $login_by_hour = $loginHourStmt->fetchAll(PDO::FETCH_ASSOC);
    
} catch(PDOException $e) {
    $error = "Error mengambil data user: " . $e->getMessage();
    $user_stats = [
        'total_users' => 0, 'total_admin' => 0, 'total_kasir' => 0, 
        'total_gudang' => 0, 'active_users' => 0, 'inactive_users' => 0,
        'logged_in_today' => 0
    ];
    $user_data = $user_activities = $login_by_hour = [];
}

$page_title = 'Laporan User & Karyawan - ' . SITE_NAME;
require_once __DIR__ . '/../../templates/header.php';
?>

<div class="container-fluid py-3">
    <div class="row">
        <div class="col-12">
            <div class="card">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <h5 class="card-title mb-0">
                        <i class="bi bi-people-fill"></i> Laporan User & Karyawan Analytics
                    </h5>
                    <div>
                        <button type="button" class="btn btn-outline-primary btn-sm" data-bs-toggle="modal" data-bs-target="#filterModal">
                            <i class="bi bi-funnel"></i> Filter
                        </button>
                        <a href="?export=excel" class="btn btn-success btn-sm">
                            <i class="bi bi-file-earmark-excel"></i> Export
                        </a>
                    </div>
                </div>
                <div class="card-body">
                    <!-- Filter Summary -->
                    <div class="row mb-4">
                        <div class="col-md-12">
                            <div class="alert alert-info py-2">
                                <small>
                                    <i class="bi bi-info-circle"></i> 
                                    <?php if ($level && $level != 'all'): ?>
                                        | Level: <strong><?= ucfirst($level) ?></strong>
                                    <?php endif; ?>
                                    <?php if ($status != 'all'): ?>
                                        | Status: <strong><?= $status == 'active' ? 'Aktif' : 'Non-Aktif' ?></strong>
                                    <?php endif; ?>
                                    | Total: <strong><?= number_format($user_stats['total_users']) ?></strong> user
                                </small>
                            </div>
                        </div>
                    </div>

                    <?php if (isset($error)): ?>
                    <div class="alert alert-danger">
                        <?= $error ?>
                    </div>
                    <?php endif; ?>

                    <!-- User Statistics Cards -->
                    <div class="row mb-4">
                        <div class="col-md-2">
                            <div class="card bg-primary text-white">
                                <div class="card-body text-center p-3">
                                    <h6 class="card-title mb-1">Total User</h6>
                                    <h4><?= number_format($user_stats['total_users']) ?></h4>
                                    <small>Semua karyawan</small>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-2">
                            <div class="card bg-success text-white">
                                <div class="card-body text-center p-3">
                                    <h6 class="card-title mb-1">Admin</h6>
                                    <h4><?= number_format($user_stats['total_admin']) ?></h4>
                                    <small>Super user</small>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-2">
                            <div class="card bg-info text-white">
                                <div class="card-body text-center p-3">
                                    <h6 class="card-title mb-1">Kasir</h6>
                                    <h4><?= number_format($user_stats['total_kasir']) ?></h4>
                                    <small>Frontline</small>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-2">
                            <div class="card bg-warning text-white">
                                <div class="card-body text-center p-3">
                                    <h6 class="card-title mb-1">Gudang</h6>
                                    <h4><?= number_format($user_stats['total_gudang']) ?></h4>
                                    <small>Inventory</small>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-2">
                            <div class="card bg-dark text-white">
                                <div class="card-body text-center p-3">
                                    <h6 class="card-title mb-1">Aktif</h6>
                                    <h4><?= number_format($user_stats['active_users']) ?></h4>
                                    <small>User aktif</small>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-2">
                            <div class="card bg-secondary text-white">
                                <div class="card-body text-center p-3">
                                    <h6 class="card-title mb-1">Login Hari Ini</h6>
                                    <h4><?= number_format($user_stats['logged_in_today']) ?></h4>
                                    <small>Aktif hari ini</small>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Charts Row -->
                    <div class="row mb-4">
                        <!-- User Distribution Chart -->
                        <div class="col-md-6">
                            <div class="card">
                                <div class="card-header bg-light">
                                    <h6 class="card-title mb-0">
                                        <i class="bi bi-pie-chart"></i> Distribusi User by Level
                                    </h6>
                                </div>
                                <div class="card-body">
                                    <canvas id="userDistributionChart" height="250"></canvas>
                                </div>
                            </div>
                        </div>
                        
                        <!-- Login Activity by Hour -->
                        <div class="col-md-6">
                            <div class="card">
                                <div class="card-header bg-light">
                                    <h6 class="card-title mb-0">
                                        <i class="bi bi-clock-history"></i> Aktivitas Login per Jam (30 Hari)
                                    </h6>
                                </div>
                                <div class="card-body">
                                    <canvas id="loginHourChart" height="250"></canvas>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- User Activity Leaderboard -->
                    <div class="row mb-4">
                        <div class="col-md-12">
                            <div class="card">
                                <div class="card-header bg-light">
                                    <h6 class="card-title mb-0">
                                        <i class="bi bi-trophy"></i> Top 10 User Paling Aktif (7 Hari Terakhir)
                                    </h6>
                                </div>
                                <div class="card-body">
                                    <div class="table-responsive">
                                        <table class="table table-sm table-hover">
                                            <thead class="table-light">
                                                <tr>
                                                    <th>#</th>
                                                    <th>User</th>
                                                    <th class="text-center">Total Aktivitas</th>
                                                    <th class="text-center">Login</th>
                                                    <th class="text-center">Create</th>
                                                    <th class="text-center">Update</th>
                                                    <th class="text-center">Delete</th>
                                                    <th class="text-center">Aktivitas Terakhir</th>
                                                    <th class="text-center">Performance</th>
                                                </tr>
                                            </thead>
                                            <tbody>
                                                <?php if (empty($user_activities)): ?>
                                                <tr>
                                                    <td colspan="9" class="text-center text-muted py-3">
                                                        Tidak ada data aktivitas 7 hari terakhir
                                                    </td>
                                                </tr>
                                                <?php else: ?>
                                                <?php 
                                                $max_activities = max(array_column($user_activities, 'total_activities'));
                                                foreach ($user_activities as $index => $activity): 
                                                    $performance = $max_activities > 0 ? ($activity['total_activities'] / $max_activities) * 100 : 0;
                                                ?>
                                                <tr>
                                                    <td><?= $index + 1 ?></td>
                                                    <td>
                                                        <strong><?= htmlspecialchars($activity['nama_user']) ?></strong>
                                                    </td>
                                                    <td class="text-center">
                                                        <span class="badge bg-primary"><?= number_format($activity['total_activities']) ?></span>
                                                    </td>
                                                    <td class="text-center">
                                                        <span class="badge bg-success"><?= number_format($activity['total_logins']) ?></span>
                                                    </td>
                                                    <td class="text-center">
                                                        <span class="badge bg-info"><?= number_format($activity['total_creates']) ?></span>
                                                    </td>
                                                    <td class="text-center">
                                                        <span class="badge bg-warning"><?= number_format($activity['total_updates']) ?></span>
                                                    </td>
                                                    <td class="text-center">
                                                        <span class="badge bg-danger"><?= number_format($activity['total_deletes']) ?></span>
                                                    </td>
                                                    <td class="text-center">
                                                        <small class="text-muted">
                                                            <?= $activity['last_activity'] ? date('d/m H:i', strtotime($activity['last_activity'])) : '-' ?>
                                                        </small>
                                                    </td>
                                                    <td class="text-center">
                                                        <div class="progress" style="height: 20px;">
                                                            <div class="progress-bar bg-<?= $performance >= 80 ? 'success' : ($performance >= 50 ? 'warning' : 'info') ?>" 
                                                                 role="progressbar" 
                                                                 style="width: <?= $performance ?>%"
                                                                 aria-valuenow="<?= $performance ?>" 
                                                                 aria-valuemin="0" 
                                                                 aria-valuemax="100">
                                                                <?= number_format($performance, 1) ?>%
                                                            </div>
                                                        </div>
                                                    </td>
                                                </tr>
                                                <?php endforeach; ?>
                                                <?php endif; ?>
                                            </tbody>
                                        </table>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Detailed User Table -->
                    <div class="row">
                        <div class="col-md-12">
                            <div class="card">
                                <div class="card-header bg-light d-flex justify-content-between align-items-center">
                                    <h6 class="card-title mb-0">
                                        <i class="bi bi-list-ul"></i> Detail Data User & Karyawan
                                    </h6>
                                    <div class="btn-group btn-group-sm">
                                        <a href="?<?= http_build_query(array_merge($_GET, ['sort_by' => 'nama_asc'])) ?>" 
                                           class="btn btn-<?= $sort_by == 'nama_asc' ? 'primary' : 'outline-primary' ?>">Nama A-Z</a>
                                        <a href="?<?= http_build_query(array_merge($_GET, ['sort_by' => 'nama_desc'])) ?>" 
                                           class="btn btn-<?= $sort_by == 'nama_desc' ? 'primary' : 'outline-primary' ?>">Nama Z-A</a>
                                        <a href="?<?= http_build_query(array_merge($_GET, ['sort_by' => 'latest'])) ?>" 
                                           class="btn btn-<?= $sort_by == 'latest' ? 'primary' : 'outline-primary' ?>">Terbaru</a>
                                        <a href="?<?= http_build_query(array_merge($_GET, ['sort_by' => 'level'])) ?>" 
                                           class="btn btn-<?= $sort_by == 'level' ? 'primary' : 'outline-primary' ?>">By Level</a>
                                    </div>
                                </div>
                                <div class="card-body">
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
                                                    <th width="120" class="text-center">Login 30 Hari</th>
                                                    <th width="150" class="text-center">Terakhir Login</th>
                                                    <th width="150" class="text-center">Bergabung</th>
                                                    <th width="100" class="text-center">Aksi</th>
                                                </tr>
                                            </thead>
                                            <tbody>
                                                <?php if (empty($user_data)): ?>
                                                <tr>
                                                    <td colspan="11" class="text-center text-muted py-4">
                                                        <i class="bi bi-people display-4 d-block mb-2"></i>
                                                        Tidak ada data user
                                                    </td>
                                                </tr>
                                                <?php else: ?>
                                                <?php foreach ($user_data as $index => $user): ?>
                                                <tr>
                                                    <td><?= $index + 1 ?></td>
                                                    <td>
                                                        <div>
                                                            <strong><?= htmlspecialchars($user['nama_user']) ?></strong><br>
                                                            <small class="text-muted">@<?= htmlspecialchars($user['login']) ?></small>
                                                            <br>
                                                            <small class="text-muted">ID: <?= $user['id_user'] ?></small>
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
                                                        <span class="badge bg-<?= $user['total_login_30_hari'] > 0 ? 'dark' : 'secondary' ?>">
                                                            <?= number_format($user['total_login_30_hari']) ?>x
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
                                                            <a href="../user/edit.php?id=<?= $user['id_user'] ?>" 
                                                               class="btn btn-outline-warning" title="Edit">
                                                                <i class="bi bi-pencil"></i>
                                                            </a>
                                                            <button class="btn btn-outline-info" 
                                                                    onclick="viewUserActivity(<?= $user['id_user'] ?>)"
                                                                    title="Aktivitas">
                                                                <i class="bi bi-activity"></i>
                                                            </button>
                                                        </div>
                                                    </td>
                                                </tr>
                                                <?php endforeach; ?>
                                                <?php endif; ?>
                                            </tbody>
                                        </table>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Filter Modal -->
<div class="modal fade" id="filterModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title"><i class="bi bi-funnel"></i> Filter Laporan User</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form method="GET" action="">
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label">Level User</label>
                        <select class="form-select" name="level">
                            <option value="all">Semua Level</option>
                            <option value="admin" <?= $level == 'admin' ? 'selected' : '' ?>>Admin</option>
                            <option value="kasir" <?= $level == 'kasir' ? 'selected' : '' ?>>Kasir</option>
                            <option value="gudang" <?= $level == 'gudang' ? 'selected' : '' ?>>Gudang</option>
                        </select>
                    </div>
                    
                    <div class="mb-3">
                        <label class="form-label">Status User</label>
                        <select class="form-select" name="status">
                            <option value="all">Semua Status</option>
                            <option value="active" <?= $status == 'active' ? 'selected' : '' ?>>Aktif</option>
                            <option value="inactive" <?= $status == 'inactive' ? 'selected' : '' ?>>Non-Aktif</option>
                        </select>
                    </div>
                </div>
                <div class="modal-footer">
                    <a href="user.php" class="btn btn-secondary">Reset</a>
                    <button type="submit" class="btn btn-primary">Terapkan Filter</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- User Detail Modal -->
<div class="modal fade" id="userDetailModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title"><i class="bi bi-person-badge"></i> Detail User</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body" id="userDetailContent">
                <!-- Detail content will be loaded here -->
            </div>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    // User Distribution Chart
    const distributionCtx = document.getElementById('userDistributionChart').getContext('2d');
    const userDistributionChart = new Chart(distributionCtx, {
        type: 'doughnut',
        data: {
            labels: ['Admin', 'Kasir', 'Gudang'],
            datasets: [{
                data: [
                    <?= $user_stats['total_admin'] ?>,
                    <?= $user_stats['total_kasir'] ?>,
                    <?= $user_stats['total_gudang'] ?>
                ],
                backgroundColor: [
                    '#dc3545',
                    '#28a745', 
                    '#ffc107'
                ],
                borderWidth: 2,
                borderColor: '#fff'
            }]
        },
        options: {
            responsive: true,
            plugins: {
                legend: {
                    position: 'bottom',
                }
            }
        }
    });

    // Login Hour Chart
    const loginCtx = document.getElementById('loginHourChart').getContext('2d');
    
    // Prepare data for 24 hours
    let hourLabels = Array.from({length: 24}, (_, i) => i + ':00');
    let loginData = Array(24).fill(0);
    let uniqueUserData = Array(24).fill(0);
    
    <?php foreach ($login_by_hour as $hour): ?>
        loginData[<?= $hour['hour'] ?>] = <?= $hour['total_logins'] ?>;
        uniqueUserData[<?= $hour['hour'] ?>] = <?= $hour['unique_users'] ?>;
    <?php endforeach; ?>
    
    const loginHourChart = new Chart(loginCtx, {
        type: 'bar',
        data: {
            labels: hourLabels,
            datasets: [
                {
                    label: 'Total Login',
                    data: loginData,
                    backgroundColor: 'rgba(40, 167, 69, 0.8)',
                    yAxisID: 'y'
                },
                {
                    label: 'User Unik',
                    data: uniqueUserData,
                    backgroundColor: 'rgba(23, 162, 184, 0.6)',
                    type: 'line',
                    yAxisID: 'y1'
                }
            ]
        },
        options: {
            responsive: true,
            scales: {
                y: {
                    type: 'linear',
                    display: true,
                    position: 'left',
                    beginAtZero: true
                },
                y1: {
                    type: 'linear',
                    display: true,
                    position: 'right',
                    grid: {
                        drawOnChartArea: false
                    },
                    beginAtZero: true
                }
            }
        }
    });
});

// View user detail
function viewUserDetail(userId) {
    // Show loading
    document.getElementById('userDetailContent').innerHTML = `
        <div class="text-center py-4">
            <div class="spinner-border text-primary" role="status">
                <span class="visually-hidden">Loading...</span>
            </div>
            <p class="mt-2">Memuat detail user...</p>
        </div>
    `;
    
    // Show modal
    const detailModal = new bootstrap.Modal(document.getElementById('userDetailModal'));
    detailModal.show();
    
    // Load detail via AJAX (you'll need to create this endpoint)
    // For now, we'll show a simple message
    setTimeout(() => {
        document.getElementById('userDetailContent').innerHTML = `
            <div class="alert alert-info">
                <i class="bi bi-info-circle"></i>
                Fitur detail user dalam pengembangan...
                <br>
                <small>User ID: ${userId}</small>
            </div>
        `;
    }, 1000);
}

// View user activity
function viewUserActivity(userId) {
    // Redirect to user activity log with filter
    window.location.href = `../user/log_activity.php?user_id=${userId}`;
}
</script>

<?php
require_once __DIR__ . '/../../templates/footer.php';
?>