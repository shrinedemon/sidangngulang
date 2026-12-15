<?php
// File: modules/user/log_login.php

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

include __DIR__ . '/../../templates/header.php';

$db = (new Database())->getConnection();

// Handle filter
$filter_tanggal = $_GET['tanggal'] ?? '';
$filter_user = $_GET['user'] ?? '';
$filter_status = $_GET['status'] ?? '';

// Build query dengan filter
$where_conditions = [];
$params = [];

if (!empty($filter_tanggal)) {
    $where_conditions[] = "DATE(ll.login_time) = ?";
    $params[] = $filter_tanggal;
}

if (!empty($filter_user)) {
    $where_conditions[] = "ll.nama_user LIKE ?";
    $params[] = "%$filter_user%";
}

if (!empty($filter_status) && $filter_status != 'all') {
    $where_conditions[] = "ll.status = ?";
    $params[] = $filter_status;
}

$where_sql = '';
if (!empty($where_conditions)) {
    $where_sql = 'WHERE ' . implode(' AND ', $where_conditions);
}

// Query untuk mendapatkan log login
$query = "SELECT ll.*, u.login as username, u.level 
          FROM log_login ll 
          LEFT JOIN user u ON ll.id_user = u.id_user 
          $where_sql
          ORDER BY ll.login_time DESC 
          LIMIT 200";

$stmt = $db->prepare($query);
$stmt->execute($params);
$logs = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Ambil data user untuk filter
$users_stmt = $db->query("SELECT DISTINCT nama_user FROM user ORDER BY nama_user");
$users = $users_stmt->fetchAll(PDO::FETCH_COLUMN);
?>

<div class="container-fluid">
    <div class="row">
        <div class="col-12">
            <h2 class="mb-4">
                <i class="bi bi-clock-history"></i> Log Login User
            </h2>

            <!-- Filter Section -->
            <div class="card mb-4">
                <div class="card-header">
                    <h5 class="card-title mb-0">
                        <i class="bi bi-funnel"></i> Filter Log Login
                    </h5>
                </div>
                <div class="card-body">
                    <form method="GET" class="row g-3">
                        <div class="col-md-3">
                            <label for="tanggal" class="form-label">Tanggal</label>
                            <input type="date" class="form-control" id="tanggal" name="tanggal" 
                                   value="<?= Functions::escape($filter_tanggal) ?>">
                        </div>
                        <div class="col-md-3">
                            <label for="user" class="form-label">User</label>
                            <select class="form-select" id="user" name="user">
                                <option value="">Semua User</option>
                                <?php foreach ($users as $user): ?>
                                    <option value="<?= Functions::escape($user) ?>" 
                                        <?= $filter_user == $user ? 'selected' : '' ?>>
                                        <?= Functions::escape($user) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-3">
                            <label for="status" class="form-label">Status</label>
                            <select class="form-select" id="status" name="status">
                                <option value="all">Semua Status</option>
                                <option value="success" <?= $filter_status == 'success' ? 'selected' : '' ?>>Success</option>
                                <option value="failed" <?= $filter_status == 'failed' ? 'selected' : '' ?>>Failed</option>
                            </select>
                        </div>
                        <div class="col-md-3">
                            <label class="form-label">&nbsp;</label>
                            <div class="d-grid gap-2">
                                <button type="submit" class="btn btn-primary">
                                    <i class="bi bi-search"></i> Filter
                                </button>
                                <a href="log_login.php" class="btn btn-outline-secondary">
                                    <i class="bi bi-arrow-clockwise"></i> Reset
                                </a>
                            </div>
                        </div>
                    </form>
                </div>
            </div>

            <!-- Log Table -->
            <div class="card">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <h5 class="card-title mb-0">Riwayat Login System</h5>
                    <div>
                        <span class="badge bg-info"><?= count($logs) ?> Entri</span>
                        <a href="?export=csv" class="btn btn-sm btn-success ms-2">
                            <i class="bi bi-download"></i> Export CSV
                        </a>
                    </div>
                </div>
                <div class="card-body">
                    <?php if (empty($logs)): ?>
                        <div class="text-center text-muted py-5">
                            <i class="bi bi-info-circle display-4"></i>
                            <p class="mt-3">Tidak ada data log login</p>
                            <small>Data log login akan tampil ketika user melakukan login ke sistem</small>
                        </div>
                    <?php else: ?>
                        <div class="table-responsive">
                            <table class="table table-striped table-bordered">
                                <thead class="table-dark">
                                    <tr>
                                        <th width="50">#</th>
                                        <th width="150">User</th>
                                        <th width="100">Level</th>
                                        <th width="160">Login Time</th>
                                        <th width="160">Logout Time</th>
                                        <th width="120">Durasi</th>
                                        <th width="120">IP Address</th>
                                        <th width="100">Status</th>
                                        <th>Keterangan</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($logs as $index => $log): ?>
                                    <tr>
                                        <td><?= $index + 1 ?></td>
                                        <td>
                                            <strong><?= Functions::escape($log['nama_user']) ?></strong>
                                            <?php if (!empty($log['username'])): ?>
                                                <br><small class="text-muted">@<?= Functions::escape($log['username']) ?></small>
                                            <?php endif; ?>
                                        </td>
                                        <td><?= Functions::getLevelBadge($log['level'] ?? 'unknown') ?></td>
                                        <td>
                                            <small><?= Functions::formatDateTime($log['login_time'], 'd/m/Y H:i:s') ?></small>
                                        </td>
                                        <td>
                                            <?php if ($log['logout_time']): ?>
                                                <small><?= Functions::formatDateTime($log['logout_time'], 'd/m/Y H:i:s') ?></small>
                                            <?php else: ?>
                                                <span class="badge bg-warning">Masih Login</span>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <?php if ($log['logout_time']): ?>
                                                <?php
                                                $login = new DateTime($log['login_time']);
                                                $logout = new DateTime($log['logout_time']);
                                                $diff = $logout->diff($login);
                                                echo $diff->h . 'j ' . $diff->i . 'm';
                                                ?>
                                            <?php else: ?>
                                                <span class="text-muted">-</span>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <code class="small"><?= Functions::escape($log['ip_address']) ?></code>
                                        </td>
                                        <td>
                                            <span class="badge bg-<?= $log['status'] == 'success' ? 'success' : 'danger' ?>">
                                                <?= ucfirst($log['status']) ?>
                                            </span>
                                        </td>
                                        <td><?= Functions::escape($log['keterangan'] ?? '-') ?></td>
                                    </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>

                        <!-- Statistics -->
                        <div class="row mt-4">
                            <div class="col-md-3">
                                <div class="card bg-success text-white">
                                    <div class="card-body text-center">
                                        <h4><?= count(array_filter($logs, fn($log) => $log['status'] == 'success')) ?></h4>
                                        <small>Login Success</small>
                                    </div>
                                </div>
                            </div>
                            <div class="col-md-3">
                                <div class="card bg-danger text-white">
                                    <div class="card-body text-center">
                                        <h4><?= count(array_filter($logs, fn($log) => $log['status'] == 'failed')) ?></h4>
                                        <small>Login Failed</small>
                                    </div>
                                </div>
                            </div>
                            <div class="col-md-3">
                                <div class="card bg-info text-white">
                                    <div class="card-body text-center">
                                        <h4><?= count(array_filter($logs, fn($log) => !empty($log['logout_time']))) ?></h4>
                                        <small>Logout</small>
                                    </div>
                                </div>
                            </div>
                            <div class="col-md-3">
                                <div class="card bg-warning text-dark">
                                    <div class="card-body text-center">
                                        <h4><?= count(array_filter($logs, fn($log) => empty($log['logout_time']))) ?></h4>
                                        <small>Still Active</small>
                                    </div>
                                </div>
                            </div>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</div>
<script>
// Auto refresh setiap 30 detik
setTimeout(() => {
    window.location.reload();
}, 30000);

// Atau manual refresh button
document.addEventListener('DOMContentLoaded', function() {
    const refreshBtn = document.createElement('button');
    refreshBtn.className = 'btn btn-sm btn-outline-primary ms-2';
    refreshBtn.innerHTML = '<i class="bi bi-arrow-clockwise"></i> Refresh';
    refreshBtn.onclick = () => window.location.reload();
    
    document.querySelector('.card-header .badge').after(refreshBtn);
});
</script>
<style>
.table th {
    font-size: 0.875rem;
}

.table td {
    font-size: 0.875rem;
    vertical-align: middle;
}
</style>

<?php 
// Handle export CSV
if (isset($_GET['export']) && $_GET['export'] == 'csv') {
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename=log_login_' . date('Y-m-d') . '.csv');
    
    $output = fopen('php://output', 'w');
    fputcsv($output, ['User', 'Level', 'Login Time', 'Logout Time', 'IP Address', 'Status', 'Keterangan']);
    
    foreach ($logs as $log) {
        fputcsv($output, [
            $log['nama_user'],
            $log['level'],
            $log['login_time'],
            $log['logout_time'] ?? '',
            $log['ip_address'],
            $log['status'],
            $log['keterangan'] ?? ''
        ]);
    }
    fclose($output);
    exit;
}

include __DIR__ . '/../../templates/footer.php'; 

?>
