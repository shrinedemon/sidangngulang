<?php
// file: modules/user/log_activity.php
if (session_status() === PHP_SESSION_NONE) session_start();

require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../config/constants.php';
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/functions.php';

$auth = new Auth();
if (!$auth->checkAuth() || $_SESSION['level'] != 'admin') {
    $_SESSION['error'] = 'Akses ditolak! Hanya admin yang bisa melihat log aktivitas.';
    Functions::redirect('../../index.php');
}

$db = (new Database())->getConnection();

// Handle export
if (isset($_GET['export'])) {
    exportLogAktivitas($db);
    exit;
}

// Process filters
$filters = processFilters();
$pagination = setupPagination();

try {
    // Get data dengan filter
    $data = getLogData($db, $filters, $pagination);
    
    // Get stats
    $stats = getActivityStats($db, $filters);
    $topUsers = getTopUsers($db, $filters);
    
} catch (Exception $e) {
    $error = "Error: " . $e->getMessage();
    $data = ['activities' => [], 'total' => 0, 'pages' => 0];
    $stats = [
        'total' => 0, 'unique_users' => 0, 'logins' => 0,
        'creates' => 0, 'updates' => 0, 'deletes' => 0, 
        'today' => 0
    ];
    $topUsers = [];
}

$page_title = 'Log Aktivitas - ' . SITE_NAME;
require_once __DIR__ . '/../../templates/header.php';
?>

<!-- ========== MAIN CONTENT ========== -->
<div class="container-fluid py-4">
    
    <!-- HEADER & STATS -->
    <div class="row mb-4">
        <div class="col-12">
            <div class="d-flex justify-content-between align-items-center mb-4">
                <div>
                    <h1 class="h3 mb-1 text-gray-800">
                        <i class="bi bi-activity me-2"></i>Log Aktivitas Sistem
                    </h1>
                    <p class="text-muted">Monitor semua aktivitas user dalam sistem</p>
                </div>
                <div class="d-flex gap-2">
                    <button class="btn btn-outline-primary" data-bs-toggle="modal" data-bs-target="#filterModal">
                        <i class="bi bi-funnel me-1"></i>Filter
                    </button>
                    <a href="?export=excel&<?= http_build_query($_GET) ?>" class="btn btn-success">
                        <i class="bi bi-file-earmark-excel me-1"></i>Export
                    </a>
                </div>
            </div>
        </div>
    </div>

    <!-- STATISTICS CARDS -->
    <div class="row mb-4">
        <?php 
        $statCards = [
            ['title' => 'Total Aktivitas', 'value' => $stats['total'], 'color' => 'primary', 'icon' => 'bi-activity'],
            ['title' => 'User Aktif', 'value' => $stats['unique_users'], 'color' => 'info', 'icon' => 'bi-people'],
            ['title' => 'Login', 'value' => $stats['logins'], 'color' => 'success', 'icon' => 'bi-box-arrow-in-right'],
            ['title' => 'Data Dibuat', 'value' => $stats['creates'], 'color' => 'warning', 'icon' => 'bi-plus-circle'],
            ['title' => 'Data Diubah', 'value' => $stats['updates'], 'color' => 'danger', 'icon' => 'bi-pencil'],
            ['title' => 'Hari Ini', 'value' => $stats['today'], 'color' => 'secondary', 'icon' => 'bi-calendar-day']
        ];
        
        foreach ($statCards as $card): 
        ?>
        <div class="col-xl-2 col-md-4 col-sm-6 mb-3">
            <div class="card border-left-<?= $card['color'] ?> shadow h-100 py-2">
                <div class="card-body">
                    <div class="row no-gutters align-items-center">
                        <div class="col mr-2">
                            <div class="text-xs font-weight-bold text-<?= $card['color'] ?> text-uppercase mb-1">
                                <?= $card['title'] ?>
                            </div>
                            <div class="h5 mb-0 font-weight-bold text-gray-800">
                                <?= number_format($card['value']) ?>
                            </div>
                        </div>
                        <div class="col-auto">
                            <i class="<?= $card['icon'] ?> fa-2x text-<?= $card['color'] ?>"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <?php endforeach; ?>
    </div>

    <!-- CHARTS & TOP USERS -->
    <div class="row mb-4">
        <!-- Activity Chart -->
        <div class="col-xl-8 col-lg-7">
            <div class="card shadow mb-4">
                <div class="card-header py-3 d-flex justify-content-between align-items-center">
                    <h6 class="m-0 font-weight-bold text-primary">
                        <i class="bi bi-pie-chart me-1"></i>Distribusi Aktivitas
                    </h6>
                </div>
                <div class="card-body">
                    <div class="chart-pie pt-4 pb-2">
                        <canvas id="activityChart" height="200"></canvas>
                    </div>
                    <div class="mt-4 text-center" id="customLegend">
                        <span class="badge bg-success legend-btn cursor-pointer p-2 mx-1 mb-2" onclick="toggleDataChart(0)">
                            <i class="bi bi-box-arrow-in-right"></i> Login
                        </span>
                        <span class="badge bg-primary legend-btn cursor-pointer p-2 mx-1 mb-2" onclick="toggleDataChart(1)">
                            <i class="bi bi-plus-circle"></i> Create
                        </span>
                        <span class="badge bg-warning text-dark legend-btn cursor-pointer p-2 mx-1 mb-2" onclick="toggleDataChart(2)">
                            <i class="bi bi-pencil"></i> Update
                        </span>
                        <span class="badge bg-danger legend-btn cursor-pointer p-2 mx-1 mb-2" onclick="toggleDataChart(3)">
                            <i class="bi bi-trash"></i> Delete
                        </span>
                    </div>
                </div>
            </div>
        </div>

        <!-- Top Users -->
        <div class="col-xl-4 col-lg-5">
            <div class="card shadow mb-4">
                <div class="card-header py-3">
                    <h6 class="m-0 font-weight-bold text-primary">
                        <i class="bi bi-trophy me-1"></i>Top 5 User Paling Aktif
                    </h6>
                </div>
                <div class="card-body">
                    <?php if (empty($topUsers)): ?>
                        <div class="text-center text-muted py-3">
                            <i class="bi bi-people display-4 d-block mb-2"></i>
                            Tidak ada data user
                        </div>
                    <?php else: ?>
                        <?php foreach ($topUsers as $index => $user): ?>
                        <div class="d-flex align-items-center mb-3">
                            <div class="flex-shrink-0">
                                <div class="bg-primary rounded-circle d-flex align-items-center justify-content-center" 
                                     style="width: 40px; height: 40px;">
                                    <span class="text-white fw-bold"><?= $index + 1 ?></span>
                                </div>
                            </div>
                            <div class="flex-grow-1 ms-3">
                                <div class="fw-bold text-gray-900"><?= htmlspecialchars($user['nama_user']) ?></div>
                                <div class="text-sm text-muted">
                                    @<?= htmlspecialchars($user['login']) ?> • 
                                    <span class="badge bg-<?= $user['level'] == 'admin' ? 'danger' : 'success' ?>">
                                        <?= ucfirst($user['level']) ?>
                                    </span>
                                </div>
                            </div>
                            <div class="flex-shrink-0">
                                <span class="badge bg-primary rounded-pill"><?= number_format($user['activity_count']) ?></span>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>

    <!-- FILTER SUMMARY -->
    <?php if ($filters['has_filter']): ?>
    <div class="alert alert-info d-flex align-items-center">
        <i class="bi bi-info-circle me-2 fs-5"></i>
        <div class="flex-grow-1">
            <small>
                Menampilkan data dengan filter: 
                <?php if ($filters['user_id']): ?>
                    <span class="badge bg-primary me-1">User: <?= htmlspecialchars($filters['user_name']) ?></span>
                <?php endif; ?>
                <?php if ($filters['activity_type'] && $filters['activity_type'] != 'all'): ?>
                    <span class="badge bg-info me-1">Tipe: <?= ucfirst($filters['activity_type']) ?></span>
                <?php endif; ?>
                <?php if ($filters['search']): ?>
                    <span class="badge bg-warning me-1">Pencarian: "<?= htmlspecialchars($filters['search']) ?>"</span>
                <?php endif; ?>
                <span class="badge bg-secondary me-1">
                    Periode: <?= date('d/m/Y', strtotime($filters['start_date'])) ?> - <?= date('d/m/Y', strtotime($filters['end_date'])) ?>
                </span>
            </small>
        </div>
        <a href="log_activity.php" class="btn btn-sm btn-outline-info">Reset Filter</a>
    </div>
    <?php endif; ?>

    <!-- MAIN TABLE -->
    <div class="card shadow">
        <div class="card-header py-3 d-flex justify-content-between align-items-center">
            <h6 class="m-0 font-weight-bold text-primary">
                <i class="bi bi-list-ul me-1"></i>Daftar Aktivitas
                <span class="badge bg-primary ms-2"><?= number_format($data['total']) ?> records</span>
            </h6>
            <div class="d-flex gap-2 align-items-center">
                <small class="text-muted">
                    Halaman <?= $pagination['page'] ?> dari <?= $data['pages'] ?>
                </small>
            </div>
        </div>
        <div class="card-body">
            
            <?php if (isset($error)): ?>
            <div class="alert alert-danger d-flex align-items-center">
                <i class="bi bi-exclamation-triangle me-2"></i>
                <?= $error ?>
            </div>
            <?php endif; ?>

            <?php if (empty($data['activities'])): ?>
            <div class="text-center py-5">
                <i class="bi bi-activity display-1 text-muted d-block mb-3"></i>
                <h5 class="text-muted">Tidak ada data aktivitas</h5>
                <?php if ($filters['has_filter']): ?>
                <p class="text-muted">Coba ubah filter pencarian Anda</p>
                <?php endif; ?>
            </div>
            <?php else: ?>
            
            <div class="table-responsive">
                <table class="table table-hover table-striped">
                    <thead class="table-dark">
                        <tr>
                            <th width="60">#</th>
                            <th width="150">Waktu</th>
                            <th>User</th>
                            <th width="120">Tipe</th>
                            <th>Deskripsi</th>
                            <th width="120">IP Address</th>
                            <th width="80" class="text-center">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($data['activities'] as $index => $activity): ?>
                        <tr>
                            <td class="text-muted"><?= $pagination['offset'] + $index + 1 ?></td>
                            <td>
                                <small>
                                    <div class="fw-bold"><?= date('d/m/Y', strtotime($activity['created_at'])) ?></div>
                                    <div class="text-muted"><?= date('H:i:s', strtotime($activity['created_at'])) ?></div>
                                </small>
                            </td>
                            <td>
                                <div class="d-flex align-items-center">
                                    <div class="flex-shrink-0">
                                        <div class="bg-<?= $activity['level'] == 'admin' ? 'danger' : 'success' ?> rounded-circle d-flex align-items-center justify-content-center" 
                                             style="width: 32px; height: 32px;">
                                            <span class="text-white fw-bold small">
                                                <?= strtoupper(substr($activity['nama_user'], 0, 1)) ?>
                                            </span>
                                        </div>
                                    </div>
                                    <div class="flex-grow-1 ms-2">
                                        <div class="fw-bold"><?= htmlspecialchars($activity['nama_user']) ?></div>
                                        <small class="text-muted">@<?= htmlspecialchars($activity['login']) ?></small>
                                    </div>
                                </div>
                            </td>
                            <td>
                                <?= getActivityBadge($activity['activity_type']) ?>
                            </td>
                            <td>
                                <div class="activity-desc">
                                    <?= htmlspecialchars($activity['description']) ?>
                                    <?php if (!empty($activity['user_agent'])): ?>
                                    <div class="mt-1">
                                        <small class="text-muted">
                                            <i class="bi bi-laptop me-1"></i>
                                            <?= detectDevice($activity['user_agent']) ?>
                                        </small>
                                    </div>
                                    <?php endif; ?>
                                </div>
                            </td>
                            <td>
                                <code class="text-muted"><?= $activity['ip_address'] ?: 'N/A' ?></code>
                            </td>
                            <td class="text-center">
                                <button class="btn btn-sm btn-outline-primary" 
                                        onclick="showActivityDetail(<?= htmlspecialchars(json_encode($activity)) ?>)"
                                        title="Detail">
                                    <i class="bi bi-eye"></i>
                                </button>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>

            <!-- PAGINATION -->
            <?php if ($data['pages'] > 1): ?>
            <nav aria-label="Page navigation" class="mt-4">
                <ul class="pagination justify-content-center">
                    <!-- Previous -->
                    <li class="page-item <?= $pagination['page'] <= 1 ? 'disabled' : '' ?>">
                        <a class="page-link" href="?<?= http_build_query(array_merge($_GET, ['page' => $pagination['page'] - 1])) ?>">
                            <i class="bi bi-chevron-left"></i>
                        </a>
                    </li>
                    
                    <!-- Page Numbers -->
                    <?php for ($i = 1; $i <= $data['pages']; $i++): ?>
                        <?php if ($i == 1 || $i == $data['pages'] || ($i >= $pagination['page'] - 2 && $i <= $pagination['page'] + 2)): ?>
                        <li class="page-item <?= $i == $pagination['page'] ? 'active' : '' ?>">
                            <a class="page-link" href="?<?= http_build_query(array_merge($_GET, ['page' => $i])) ?>">
                                <?= $i ?>
                            </a>
                        </li>
                        <?php elseif ($i == $pagination['page'] - 3 || $i == $pagination['page'] + 3): ?>
                        <li class="page-item disabled">
                            <span class="page-link">...</span>
                        </li>
                        <?php endif; ?>
                    <?php endfor; ?>
                    
                    <!-- Next -->
                    <li class="page-item <?= $pagination['page'] >= $data['pages'] ? 'disabled' : '' ?>">
                        <a class="page-link" href="?<?= http_build_query(array_merge($_GET, ['page' => $pagination['page'] + 1])) ?>">
                            <i class="bi bi-chevron-right"></i>
                        </a>
                    </li>
                </ul>
            </nav>
            <?php endif; ?>
            
            <?php endif; ?>
        </div>
    </div>
</div>

<!-- ========== MODALS ========== -->

<!-- Filter Modal -->
<div class="modal fade" id="filterModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">
                    <i class="bi bi-funnel me-2"></i>Filter Log Aktivitas
                </h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form method="GET">
                <div class="modal-body">
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label class="form-label">User</label>
                            <select class="form-select" name="user_id">
                                <option value="">Semua User</option>
                                <?php foreach (getAllUsers($db) as $user): ?>
                                <option value="<?= $user['id_user'] ?>" 
                                    <?= $filters['user_id'] == $user['id_user'] ? 'selected' : '' ?>>
                                    <?= htmlspecialchars($user['nama_user']) ?> (<?= htmlspecialchars($user['login']) ?>)
                                </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Tipe Aktivitas</label>
                            <select class="form-select" name="activity_type">
                                <option value="all">Semua Tipe</option>
                                <option value="login" <?= $filters['activity_type'] == 'login' ? 'selected' : '' ?>>Login</option>
                                <option value="create" <?= $filters['activity_type'] == 'create' ? 'selected' : '' ?>>Create</option>
                                <option value="update" <?= $filters['activity_type'] == 'update' ? 'selected' : '' ?>>Update</option>
                                <option value="delete" <?= $filters['activity_type'] == 'delete' ? 'selected' : '' ?>>Delete</option>
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Tanggal Mulai</label>
                            <input type="date" class="form-control" name="start_date" 
                                   value="<?= $filters['start_date'] ?>" max="<?= date('Y-m-d') ?>">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Tanggal Akhir</label>
                            <input type="date" class="form-control" name="end_date" 
                                   value="<?= $filters['end_date'] ?>" max="<?= date('Y-m-d') ?>">
                        </div>
                        <div class="col-12">
                            <label class="form-label">Pencarian</label>
                            <input type="text" class="form-control" name="search" 
                                   value="<?= htmlspecialchars($filters['search']) ?>" 
                                   placeholder="Cari deskripsi atau nama user...">
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <a href="log_activity.php" class="btn btn-secondary">Reset</a>
                    <button type="submit" class="btn btn-primary">Terapkan Filter</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Detail Modal -->
<div class="modal fade" id="detailModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Detail Aktivitas</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body" id="detailContent">
                <!-- Content diisi oleh JavaScript -->
            </div>
        </div>
    </div>
</div>

<!-- ========== JAVASCRIPT ========== -->
<script>
// Chart
let activityChart; // Jadikan variabel global agar bisa diakses oleh fungsi klik

document.addEventListener('DOMContentLoaded', function() {
    const ctx = document.getElementById('activityChart').getContext('2d');
    activityChart = new Chart(ctx, {
        type: 'doughnut',
        data: {
            labels: ['Login', 'Create', 'Update', 'Delete'],
            datasets: [{
                data: [
                    <?= $stats['logins'] ?>,
                    <?= $stats['creates'] ?>,
                    <?= $stats['updates'] ?>,
                    <?= $stats['deletes'] ?>
                ],
                backgroundColor: [
                    '#28a745', '#007bff', '#ffc107', '#dc3545'
                ],
                borderWidth: 2,
                borderColor: '#fff'
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: { 
                    display: false // Matikan legend bawaan agar tidak ada dua
                }
            }
        }
    });
});

// Fungsi untuk klik tombol legend
function toggleDataChart(index) {
    const meta = activityChart.getDatasetMeta(0);
    const alreadyHidden = meta.data[index].hidden;

    // Toggle tampilan potongan grafik
    meta.data[index].hidden = !alreadyHidden;
    activityChart.update();

    // Toggle efek transparan pada tombol yang di-klik
    const badges = document.querySelectorAll('#customLegend .legend-btn');
    if (badges[index]) {
        badges[index].classList.toggle('disabled-legend', !alreadyHidden);
    }
}

// Show Activity Detail
function showActivityDetail(activity) {
    const content = `
        <div class="row">
            <div class="col-md-6">
                <h6>Informasi Aktivitas</h6>
                <table class="table table-sm table-bordered">
                    <tr><td width="140"><strong>ID</strong></td><td>${activity.id_activity}</td></tr>
                    <tr><td><strong>Waktu</strong></td><td>${formatDateTime(activity.created_at)}</td></tr>
                    <tr><td><strong>Tipe</strong></td><td>${getActivityTypeBadge(activity.activity_type)}</td></tr>
                    <tr><td><strong>IP Address</strong></td><td><code>${activity.ip_address || 'N/A'}</code></td></tr>
                </table>
            </div>
            <div class="col-md-6">
                <h6>Informasi User</h6>
                <table class="table table-sm table-bordered">
                    <tr><td width="140"><strong>Nama</strong></td><td>${activity.nama_user}</td></tr>
                    <tr><td><strong>Username</strong></td><td>@${activity.login}</td></tr>
                    <tr><td><strong>Level</strong></td><td>${getLevelBadge(activity.level)}</td></tr>
                </table>
            </div>
        </div>
        <div class="row mt-3">
            <div class="col-12">
                <h6>Deskripsi</h6>
                <div class="border rounded p-3 bg-light">
                    ${activity.description}
                </div>
            </div>
        </div>
        ${activity.user_agent ? `
        <div class="row mt-3">
            <div class="col-12">
                <h6>Informasi Device</h6>
                <div class="text-muted small">
                    <i class="bi bi-laptop me-1"></i>
                    ${detectUserAgent(activity.user_agent)}
                </div>
            </div>
        </div>
        ` : ''}
    `;
    
    document.getElementById('detailContent').innerHTML = content;
    new bootstrap.Modal(document.getElementById('detailModal')).show();
}

// Helper functions
function formatDateTime(datetime) {
    const date = new Date(datetime);
    return date.toLocaleDateString('id-ID') + ' ' + date.toLocaleTimeString('id-ID');
}

function getActivityTypeBadge(type) {
    const badges = {
        'login': '<span class="badge bg-success">Login</span>',
        'create': '<span class="badge bg-primary">Create</span>',
        'update': '<span class="badge bg-warning">Update</span>',
        'delete': '<span class="badge bg-danger">Delete</span>'
    };
    return badges[type] || '<span class="badge bg-secondary">' + type + '</span>';
}

function getLevelBadge(level) {
    return level === 'admin' 
        ? '<span class="badge bg-danger">Admin</span>'
        : '<span class="badge bg-success">' + level.charAt(0).toUpperCase() + level.slice(1) + '</span>';
}

function detectUserAgent(ua) {
    if (ua.includes('Mobile')) return 'Mobile Device';
    if (ua.includes('Windows')) return 'Windows';
    if (ua.includes('Mac')) return 'Mac OS';
    if (ua.includes('Linux')) return 'Linux';
    return 'Unknown Device';
}

// Auto refresh setiap 2 menit
setTimeout(() => {
    if (!document.hidden) {
        window.location.reload();
    }
}, 120000);
</script>

<style>
/* Efek Tombol Legend Interaktif */
.legend-btn {
    transition: all 0.3s ease;
    box-shadow: 0 2px 4px rgba(0,0,0,0.1);
    user-select: none;
    font-size: 13px;
    border: 2px solid transparent;
}

.legend-btn:hover {
    transform: translateY(-3px) scale(1.05);
    box-shadow: 0 5px 15px rgba(0,0,0,0.2);
}

.legend-btn:active {
    transform: translateY(0) scale(0.95);
}

.legend-btn.disabled-legend {
    opacity: 0.4;
    filter: grayscale(80%);
    box-shadow: none;
}

.cursor-pointer {
    cursor: pointer;
}
.activity-desc {
    max-width: 400px;
    word-wrap: break-word;
}
.chart-pie {
    position: relative;
    height: 200px;
}
.border-left-primary { border-left: 0.25rem solid #4e73df !important; }
.border-left-success { border-left: 0.25rem solid #1cc88a !important; }
.border-left-info { border-left: 0.25rem solid #36b9cc !important; }
.border-left-warning { border-left: 0.25rem solid #f6c23e !important; }
.border-left-danger { border-left: 0.25rem solid #e74a3b !important; }
.border-left-secondary { border-left: 0.25rem solid #858796 !important; }
</style>

<?php
require_once __DIR__ . '/../../templates/footer.php';

// ========== PHP FUNCTIONS ========== //

function processFilters() {
    $user_id = $_GET['user_id'] ?? '';
    $activity_type = $_GET['activity_type'] ?? 'all';
    $start_date = $_GET['start_date'] ?? date('Y-m-01');
    $end_date = $_GET['end_date'] ?? date('Y-m-d');
    $search = $_GET['search'] ?? '';
    
    // Validate dates
    if (!strtotime($start_date)) $start_date = date('Y-m-01');
    if (!strtotime($end_date)) $end_date = date('Y-m-d');
    if (strtotime($end_date) < strtotime($start_date)) $end_date = $start_date;
    
    // Get user name for display
    $user_name = '';
    if ($user_id) {
        $db = (new Database())->getConnection();
        $stmt = $db->prepare("SELECT nama_user FROM user WHERE id_user = ?");
        $stmt->execute([$user_id]);
        $user = $stmt->fetch();
        $user_name = $user['nama_user'] ?? '';
    }
    
    return [
        'user_id' => $user_id,
        'user_name' => $user_name,
        'activity_type' => $activity_type,
        'start_date' => $start_date,
        'end_date' => $end_date,
        'search' => $search,
        'has_filter' => !empty($user_id) || !empty($search) || ($activity_type != 'all') || 
                        $start_date != date('Y-m-01') || $end_date != date('Y-m-d')
    ];
}

function setupPagination() {
    $page = isset($_GET['page']) ? max(1, (int)$_GET['page']) : 1;
    $limit = 20;
    $offset = ($page - 1) * $limit;
    
    return ['page' => $page, 'limit' => $limit, 'offset' => $offset];
}

function getLogData($db, $filters, $pagination) {
    // Build WHERE conditions
    $where = ["1=1"];
    $params = [];
    
    if ($filters['user_id']) {
        $where[] = "la.id_user = ?";
        $params[] = $filters['user_id'];
    }
    
    if ($filters['activity_type'] != 'all') {
        $where[] = "la.activity_type = ?";
        $params[] = $filters['activity_type'];
    }
    
    if ($filters['search']) {
        $where[] = "(la.description LIKE ? OR u.nama_user LIKE ? OR u.login LIKE ?)";
        $searchTerm = "%{$filters['search']}%";
        $params[] = $searchTerm;
        $params[] = $searchTerm;
        $params[] = $searchTerm;
    }
    
    $where[] = "DATE(la.created_at) BETWEEN ? AND ?";
    $params[] = $filters['start_date'];
    $params[] = $filters['end_date'];
    
    $whereClause = implode(" AND ", $where);
    
    // Get total count
    $countStmt = $db->prepare("
        SELECT COUNT(*) as total 
        FROM log_activity la
        JOIN user u ON la.id_user = u.id_user
        WHERE $whereClause
    ");
    $countStmt->execute($params);
    $total = $countStmt->fetch()['total'];
    
    // Calculate pages
    $pages = ceil($total / $pagination['limit']);
    $pages = min($pages, 100); // Limit to 100 pages max
    
    // Get data
    $stmt = $db->prepare("
        SELECT la.*, u.nama_user, u.login, u.level
        FROM log_activity la
        JOIN user u ON la.id_user = u.id_user
        WHERE $whereClause
        ORDER BY la.created_at DESC
        LIMIT {$pagination['limit']} OFFSET {$pagination['offset']}
    ");
    $stmt->execute($params);
    $activities = $stmt->fetchAll();
    
    return [
        'activities' => $activities,
        'total' => $total,
        'pages' => $pages
    ];
}

function getActivityStats($db, $filters) {
    $params = [$filters['start_date'], $filters['end_date']];
    
    $stmt = $db->prepare("
        SELECT 
            COUNT(*) as total,
            COUNT(DISTINCT id_user) as unique_users,
            SUM(activity_type = 'login') as logins,
            SUM(activity_type = 'create') as creates,
            SUM(activity_type = 'update') as updates,
            SUM(activity_type = 'delete') as deletes,
            SUM(DATE(created_at) = CURDATE()) as today
        FROM log_activity 
        WHERE DATE(created_at) BETWEEN ? AND ?
    ");
    $stmt->execute($params);
    return $stmt->fetch();
}

function getTopUsers($db, $filters) {
    $params = [$filters['start_date'], $filters['end_date']];
    
    $stmt = $db->prepare("
        SELECT u.nama_user, u.login, u.level, COUNT(*) as activity_count
        FROM log_activity la
        JOIN user u ON la.id_user = u.id_user
        WHERE DATE(la.created_at) BETWEEN ? AND ?
        GROUP BY la.id_user
        ORDER BY activity_count DESC
        LIMIT 5
    ");
    $stmt->execute($params);
    return $stmt->fetchAll();
}

function getAllUsers($db) {
    $stmt = $db->query("SELECT id_user, nama_user, login FROM user ORDER BY nama_user");
    return $stmt->fetchAll();
}

function getActivityBadge($type) {
    $badges = [
        'login' => '<span class="badge bg-success"><i class="bi bi-box-arrow-in-right"></i> Login</span>',
        'create' => '<span class="badge bg-primary"><i class="bi bi-plus-circle"></i> Create</span>',
        'update' => '<span class="badge bg-warning"><i class="bi bi-pencil"></i> Update</span>',
        'delete' => '<span class="badge bg-danger"><i class="bi bi-trash"></i> Delete</span>'
    ];
    return $badges[$type] ?? '<span class="badge bg-secondary">' . ucfirst($type) . '</span>';
}

function detectDevice($userAgent) {
    if (strpos($userAgent, 'Mobile') !== false) return 'Mobile';
    if (strpos($userAgent, 'Windows') !== false) return 'Windows';
    if (strpos($userAgent, 'Mac') !== false) return 'Mac';
    if (strpos($userAgent, 'Linux') !== false) return 'Linux';
    return 'Device';
}

function exportLogAktivitas($db) {
    $filters = processFilters();
    $data = getLogData($db, $filters, ['limit' => 10000, 'offset' => 0]);
    
    header('Content-Type: application/vnd.ms-excel');
    header('Content-Disposition: attachment;filename="log_aktivitas_' . date('Y-m-d_His') . '.xls"');
    
    echo "<table border='1'>";
    echo "<tr><td colspan='7' style='background:#ddd;'><b>LOG AKTIVITAS - " . SITE_NAME . "</b></td></tr>";
    echo "<tr><td colspan='7'>Periode: {$filters['start_date']} - {$filters['end_date']}</td></tr>";
    echo "<tr><td colspan='7'>Diekspor: " . date('d/m/Y H:i:s') . "</td></tr>";
    echo "<tr></tr>";
    
    echo "<tr style='background:#f0f0f0;'>";
    echo "<th>No</th><th>Waktu</th><th>User</th><th>Level</th><th>Tipe</th><th>Deskripsi</th><th>IP</th>";
    echo "</tr>";
    
    foreach ($data['activities'] as $i => $row) {
        echo "<tr>";
        echo "<td>" . ($i+1) . "</td>";
        echo "<td>" . $row['created_at'] . "</td>";
        echo "<td>" . htmlspecialchars($row['nama_user']) . " (@" . htmlspecialchars($row['login']) . ")</td>";
        echo "<td>" . $row['level'] . "</td>";
        echo "<td>" . $row['activity_type'] . "</td>";
        echo "<td>" . htmlspecialchars($row['description']) . "</td>";
        echo "<td>" . $row['ip_address'] . "</td>";
        echo "</tr>";
    }
    echo "</table>";
    exit;
}
?>