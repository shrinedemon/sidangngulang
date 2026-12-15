<?php
// ✅ BARIS PALING ATAS - TANPA OUTPUT SEBELUMNYA
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Generate CSRF token jika belum ada
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../config/constants.php';
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/security.php';

// ✅ LOAD FUNCTIONS SETELAH DATABASE
require_once __DIR__ . '/../../includes/functions.php';

$auth = new Auth();

if (!$auth->checkAuth()) {
    header("Location: ../../modules/auth/login.php");
    exit();
}

// Only admin and gudang can access
if (!in_array($_SESSION['level'], ['admin', 'gudang'])) {
    $_SESSION['flash_message'] = 'Akses ditolak!';
    $_SESSION['flash_type'] = 'error';
    header("Location: ../../index.php");
    exit();
}

$db = (new Database())->getConnection();

// ✅ Handle POST delete request - SEBELUM OUTPUT APAPUN
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete'])) {
    // CSRF validation
    if (!isset($_POST['csrf_token']) || $_POST['csrf_token'] !== ($_SESSION['csrf_token'] ?? '')) {
        $_SESSION['flash_message'] = 'Token CSRF tidak valid!';
        $_SESSION['flash_type'] = 'error';
        header("Location: index.php");
        exit();
    }
    
    $id_barang = (int)$_POST['delete'];
    
    try {
        // Get barang info untuk log activity
        $stmt = $db->prepare("SELECT nama_barang FROM barang WHERE id_barang = ?");
        $stmt->execute([$id_barang]);
        $barang_info = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if (!$barang_info) {
            $_SESSION['flash_message'] = 'Barang tidak ditemukan!';
            $_SESSION['flash_type'] = 'error';
            header("Location: index.php");
            exit();
        }
        
        $stmt = $db->prepare("DELETE FROM barang WHERE id_barang = ?");
        $stmt->execute([$id_barang]);
        
        // ✅ LOG ACTIVITY - Delete barang berhasil
        logActivityManual($db, "Menghapus barang: {$barang_info['nama_barang']}", 'delete', 'barang');
        
        $_SESSION['flash_message'] = 'Barang berhasil dihapus!';
        $_SESSION['flash_type'] = 'success';
        header("Location: index.php");
        exit();
    } catch(PDOException $e) {
        // ✅ LOG ACTIVITY - Delete barang gagal
        logActivityManual($db, "Gagal menghapus barang: " . $e->getMessage(), 'system', 'barang');
        
        $_SESSION['flash_message'] = 'Gagal menghapus barang: ' . $e->getMessage();
        $_SESSION['flash_type'] = 'error';
        header("Location: index.php");
        exit();
    }
}

// ✅ AJAX AUTOCOMPLETE ENDPOINT
if (isset($_GET['ajax']) && $_GET['ajax'] === 'autocomplete') {
    $term = $_GET['term'] ?? '';
    
    if (strlen($term) < 2) {
        echo json_encode([]);
        exit();
    }
    
    try {
        $search_term = "%$term%";
        $query = "SELECT b.nama_barang, b.kode_barang, p.nama_pemilik 
                  FROM barang b 
                  LEFT JOIN pemilik_barang_titipan p ON b.id_pemilik = p.id_pemilik 
                  WHERE b.nama_barang LIKE ? OR b.kode_barang LIKE ? OR p.nama_pemilik LIKE ?
                  LIMIT 10";
        
        $stmt = $db->prepare($query);
        $stmt->execute([$search_term, $search_term, $search_term]);
        $results = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        $suggestions = [];
        foreach ($results as $row) {
            // Highlight matching text
            $highlighted_name = preg_replace("/(" . preg_quote($term, '/') . ")/i", "<strong>$1</strong>", $row['nama_barang']);
            $highlighted_code = preg_replace("/(" . preg_quote($term, '/') . ")/i", "<strong>$1</strong>", $row['kode_barang']);
            
            $suggestions[] = [
                'nama_barang' => $row['nama_barang'],
                'kode_barang' => $row['kode_barang'],
                'nama_pemilik' => $row['nama_pemilik'],
                'display' => "
                    <div class='d-flex justify-content-between'>
                        <span>{$highlighted_name}</span>
                        <small class='text-muted'>{$highlighted_code}</small>
                    </div>
                    " . ($row['nama_pemilik'] ? "<small class='text-muted'>Pemilik: {$row['nama_pemilik']}</small>" : "")
            ];
        }
        
        echo json_encode($suggestions);
        exit();
        
    } catch(PDOException $e) {
        echo json_encode([]);
        exit();
    }
}

// ✅ Helper function untuk log activity tanpa circular dependency
function logActivityManual($db, $description, $activity_type = 'system', $activity_module = 'general') {
    try {
        $id_user = $_SESSION['user_id'] ?? 0;
        $nama_user = $_SESSION['nama_user'] ?? 'System';
        $level_user = $_SESSION['level'] ?? 'system';
        $ip_address = $_SERVER['REMOTE_ADDR'] ?? '';
        $user_agent = $_SERVER['HTTP_USER_AGENT'] ?? '';
        
        $query = "INSERT INTO log_activity 
                 (id_user, nama_user, level_user, activity_type, activity_module, description, ip_address, user_agent) 
                 VALUES (:id_user, :nama_user, :level_user, :activity_type, :activity_module, :description, :ip_address, :user_agent)";
        
        $stmt = $db->prepare($query);
        $stmt->bindParam(":id_user", $id_user);
        $stmt->bindParam(":nama_user", $nama_user);
        $stmt->bindParam(":level_user", $level_user);
        $stmt->bindParam(":activity_type", $activity_type);
        $stmt->bindParam(":activity_module", $activity_module);
        $stmt->bindParam(":description", $description);
        $stmt->bindParam(":ip_address", $ip_address);
        $stmt->bindParam(":user_agent", $user_agent);
        
        return $stmt->execute();
        
    } catch(PDOException $e) {
        error_log("Log activity error: " . $e->getMessage());
        return false;
    }
}

// ✅ PAGINATION & LIMIT SETTINGS
$limit_options = [20, 40, 50, 100, 200, 'all'];
$get_limit = $_GET['limit'] ?? 20;

// Default limit
$limit = 20;
if ($get_limit === 'all') {
    $limit = 999999; // Sangat besar untuk menampilkan semua
} elseif (in_array((int)$get_limit, $limit_options)) {
    $limit = (int)$get_limit;
}

$page = isset($_GET['page']) ? max(1, (int)$_GET['page']) : 1;
$offset = ($page - 1) * $limit;

// ✅ FILTERS CONFIGURATION
$search = $_GET['search'] ?? '';
$stok_status = $_GET['stok_status'] ?? '';
$jenis = $_GET['jenis'] ?? '';

$where_clauses = [];
$query_params = [];

if (!empty($search)) {
    $where_clauses[] = "(b.nama_barang LIKE ? OR b.kode_barang LIKE ? OR p.nama_pemilik LIKE ?)";
    $search_term = "%$search%";
    $query_params[] = $search_term;
    $query_params[] = $search_term;
    $query_params[] = $search_term;
}

if (!empty($stok_status)) {
    if ($stok_status === 'aman') {
        $where_clauses[] = "b.stok >= 10";
    } elseif ($stok_status === 'menipis') {
        $where_clauses[] = "b.stok > 0 AND b.stok < 10";
    } elseif ($stok_status === 'habis') {
        $where_clauses[] = "b.stok = 0";
    }
}

if (!empty($jenis)) {
    if ($jenis === 'sendiri') {
        $where_clauses[] = "b.id_pemilik IS NULL";
    } elseif ($jenis === 'titipan') {
        $where_clauses[] = "b.id_pemilik IS NOT NULL";
    }
}

$where_sql = !empty($where_clauses) ? "WHERE " . implode(" AND ", $where_clauses) : "";
$count_params = $query_params;

// ✅ SORTING CONFIGURATION
$sort_columns = [
    'nama_barang' => 'Nama Barang',
    'kode_barang' => 'Kode Barang', 
    'harga_pokok' => 'Harga Pokok',
    'harga_jual' => 'Harga Jual',
    'stok' => 'Stok',
    'created_at' => 'Tanggal Dibuat'
];

$default_sort = 'created_at';
$default_order = 'DESC';

$sort = isset($_GET['sort']) && array_key_exists($_GET['sort'], $sort_columns) 
    ? $_GET['sort'] 
    : $default_sort;

$order = isset($_GET['order']) && in_array(strtoupper($_GET['order']), ['ASC', 'DESC']) 
    ? strtoupper($_GET['order']) 
    : $default_order;

// ✅ QUERY YANG SAMA PERSIS DENGAN TEST - PASTI WORK
$query = "
    SELECT b.*, p.nama_pemilik 
    FROM barang b 
    LEFT JOIN pemilik_barang_titipan p ON b.id_pemilik = p.id_pemilik 
    $where_sql
    ORDER BY $sort $order
    LIMIT $limit OFFSET $offset
";

$count_query = "
    SELECT COUNT(*) as total 
    FROM barang b 
    LEFT JOIN pemilik_barang_titipan p ON b.id_pemilik = p.id_pemilik 
    $where_sql
";

// ✅ STATISTICS QUERY
$stats_query = "
    SELECT 
        COUNT(*) as total,
        SUM(CASE WHEN b.stok >= 10 THEN 1 ELSE 0 END) as aman,
        SUM(CASE WHEN b.stok < 10 AND b.stok > 0 THEN 1 ELSE 0 END) as menipis,
        SUM(CASE WHEN b.stok = 0 THEN 1 ELSE 0 END) as habis
    FROM barang b 
    LEFT JOIN pemilik_barang_titipan p ON b.id_pemilik = p.id_pemilik 
    $where_sql
";

try {
    // Get total count for pagination
    $count_stmt = $db->prepare($count_query);
    $count_stmt->execute($count_params);
    $total_count = $count_stmt->fetch(PDO::FETCH_ASSOC)['total'];
    $total_pages = ceil($total_count / $limit);

    // Ensure page doesn't exceed total pages
    if ($page > $total_pages && $total_pages > 0) {
        $page = $total_pages;
        $offset = ($page - 1) * $limit;
    }

    // Get data with pagination and sorting - FIX: PAKAI QUERY LANGSUNG TANPA BIND COMPLEX
    $final_query = "
        SELECT b.*, p.nama_pemilik 
        FROM barang b 
        LEFT JOIN pemilik_barang_titipan p ON b.id_pemilik = p.id_pemilik 
        $where_sql
        ORDER BY $sort $order
        LIMIT $limit OFFSET $offset
    ";
    
    $stmt = $db->prepare($final_query);
    $stmt->execute($query_params);
    $barang = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // Get statistics berdasarkan search
    $stats_stmt = $db->prepare($stats_query);
    $stats_stmt->execute($count_params);
    $stats = $stats_stmt->fetch(PDO::FETCH_ASSOC);

    // Jika stats null, set default
    if (!$stats) {
        $stats = ['total' => 0, 'aman' => 0, 'menipis' => 0, 'habis' => 0];
    }

} catch(PDOException $e) {
    $barang = [];
    $total_count = 0;
    $total_pages = 1;
    $stats = ['total' => 0, 'aman' => 0, 'menipis' => 0, 'habis' => 0];
    error_log("Error fetching barang: " . $e->getMessage());
}

// ✅ FUNCTION TO BUILD SORTING URL
function buildSortUrl($column, $current_sort, $current_order) {
    $params = $_GET;
    $params['sort'] = $column;
    
    if ($current_sort === $column) {
        $params['order'] = $current_order === 'ASC' ? 'DESC' : 'ASC';
    } else {
        $params['order'] = 'ASC';
    }
    
    $params['page'] = 1;
    
    return '?' . http_build_query($params);
}

// ✅ FUNCTION TO GET SORT ICON
function getSortIcon($column, $current_sort, $current_order) {
    if ($current_sort !== $column) {
        return '<i class="bi bi-arrow-down-up text-muted"></i>';
    }
    
    return $current_order === 'ASC' 
        ? '<i class="bi bi-arrow-up"></i>' 
        : '<i class="bi bi-arrow-down"></i>';
}

// ✅ FUNCTION TO TRUNCATE TEXT
function truncateText($text, $length = 50) {
    if (strlen($text) <= $length) {
        return $text;
    }
    return substr($text, 0, $length) . '...';
}

// ✅ SIMPLE ESCAPE FUNCTION
function escape($string) {
    return htmlspecialchars($string ?? '', ENT_QUOTES, 'UTF-8');
}

// ✅ SIMPLE FORMAT RUPIAH FUNCTION  
function formatRupiah($number) {
    if (!is_numeric($number)) {
        return 'Rp 0';
    }
    return 'Rp ' . number_format($number, 0, ',', '.');
}

// ✅ INCLUDE HEADER
include __DIR__ . '/../../templates/header.php';
?>

<!-- HTML CODE -->
<div class="container-fluid">
    <div class="row">
        <div class="col-12">
            <div class="d-flex justify-content-between align-items-center mb-4">
                <h2 class="mb-0">
                    <i class="bi bi-box-seam"></i> Manajemen Barang
                </h2>
                <div class="no-print d-flex align-items-center">
                    <div class="me-3 text-muted small d-none d-md-block">
                        <span class="me-2"><i class="bi bi-box"></i> Total: <strong><?= number_format($stats['total']) ?></strong></span>
                        <span class="me-2 text-success"><i class="bi bi-check-circle"></i> Aman: <strong><?= number_format($stats['aman']) ?></strong></span>
                        <span class="me-2 text-warning"><i class="bi bi-exclamation-triangle"></i> Menipis: <strong><?= number_format($stats['menipis']) ?></strong></span>
                        <span class="text-danger"><i class="bi bi-x-circle"></i> Habis: <strong><?= number_format($stats['habis']) ?></strong></span>
                    </div>
                    <button onclick="window.print()" class="btn btn-outline-secondary me-2">
                        <i class="bi bi-printer"></i> Cetak Laporan
                    </button>
                    <a href="tambah.php" class="btn btn-primary">
                        <i class="bi bi-plus-circle"></i> Tambah Barang
                    </a>
                </div>
            </div>
        </div>
    </div>

    <div class="card">
        <div class="card-header d-flex justify-content-between align-items-center">
            <div class="print-header text-center mb-4">
                <h3>LAPORAN DAFTAR BARANG</h3>
                <p class="mb-0"><?= SITE_NAME ?></p>
                <small>Dicetak pada: <?= date('d/m/Y H:i') ?></small>
            </div>
            <h5 class="card-title mb-0 no-print">
                <i class="bi bi-list"></i> Daftar Barang
            </h5>
            <div>
                <span class="badge bg-info"><?= number_format($total_count) ?> Barang</span>
                <?php if ($stats['menipis'] > 0): ?>
                    <span class="badge bg-warning text-dark ms-2"><?= $stats['menipis'] ?> Low Stock</span>
                <?php endif; ?>
                <?php if ($stats['habis'] > 0): ?>
                    <span class="badge bg-danger ms-2"><?= $stats['habis'] ?> Out of Stock</span>
                <?php endif; ?>
            </div>
        </div>
        <div class="card-body">
            <!-- SEARCH FORM WITH AUTOCOMPLETE -->
            <div class="row mb-3">
                <div class="col-md-6">
                    <form method="GET" class="d-flex" id="searchForm">
                        <div class="position-relative flex-grow-1">
                            <input type="text" name="search" class="form-control me-2" 
                                   id="searchInput"
                                   placeholder="Cari nama barang, kode, atau pemilik..." 
                                   value="<?= escape($search) ?>"
                                   autocomplete="off">
                            <!-- Autocomplete dropdown -->
                            <div class="autocomplete-results position-absolute top-100 start-0 end-0 bg-white border mt-1 shadow-lg rounded d-none" 
                                 id="autocompleteResults" style="z-index: 1050; max-height: 300px; overflow-y: auto;">
                                <!-- Results will be populated by JavaScript -->
                            </div>
                        </div>
                        <div class="ms-2 no-print" style="min-width: 130px;">
                            <select name="stok_status" class="form-select form-select-sm" onchange="this.form.submit()">
                                <option value="">Semua Stok</option>
                                <option value="aman" <?= $stok_status === 'aman' ? 'selected' : '' ?>>Stok Aman</option>
                                <option value="menipis" <?= $stok_status === 'menipis' ? 'selected' : '' ?>>Stok Menipis</option>
                                <option value="habis" <?= $stok_status === 'habis' ? 'selected' : '' ?>>Stok Habis</option>
                            </select>
                        </div>
                        <div class="ms-2 no-print" style="min-width: 130px;">
                            <select name="jenis" class="form-select form-select-sm" onchange="this.form.submit()">
                                <option value="">Semua Jenis</option>
                                <option value="sendiri" <?= $jenis === 'sendiri' ? 'selected' : '' ?>>Milik Sendiri</option>
                                <option value="titipan" <?= $jenis === 'titipan' ? 'selected' : '' ?>>Barang Titipan</option>
                            </select>
                        </div>
                        <div class="ms-2 no-print" style="min-width: 100px;">
                            <div class="input-group input-group-sm">
                                <span class="input-group-text px-1">Limit</span>
                                <select name="limit" class="form-select px-1" onchange="this.form.submit()">
                                    <?php foreach ($limit_options as $opt): ?>
                                        <option value="<?= $opt ?>" <?= (string)$get_limit === (string)$opt ? 'selected' : '' ?>>
                                            <?= $opt === 'all' ? 'Semua' : $opt ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                        </div>
                        <button type="submit" class="btn btn-outline-primary ms-2 btn-sm">
                            <i class="bi bi-search"></i>
                        </button>
                        <?php if (!empty($search) || !empty($stok_status) || !empty($jenis) || $get_limit != 20): ?>
                            <a href="?" class="btn btn-outline-secondary ms-2 btn-sm">
                                <i class="bi bi-x-circle"></i> Clear
                            </a>
                        <?php endif; ?>
                    </form>
                </div>
                <div class="col-md-12 mt-2">
                    <?php if (!empty($search) || !empty($stok_status) || !empty($jenis)): ?>
                        <div class="alert alert-success py-1 px-2 mb-0 d-inline-block w-100">
                            <small>
                                <i class="bi bi-filter"></i> 
                                Filter aktif: 
                                <?php if (!empty($search)): ?> <strong>Search: "<?= escape($search) ?>"</strong> <?php endif; ?>
                                <?php if (!empty($stok_status)): ?> <strong>Status: <?= $stok_status ?></strong> <?php endif; ?>
                                <?php if (!empty($jenis)): ?> <strong>Jenis: <?= $jenis ?></strong> <?php endif; ?>
                                <span class="badge bg-primary ms-2"><?= number_format($total_count) ?> hasil ditemukan</span>
                                <a href="?" class="text-danger ms-2">
                                    <i class="bi bi-x-circle"></i> Reset Semua
                                </a>
                            </small>
                        </div>
                    <?php endif; ?>
                </div>
            </div>

            <?php if (empty($barang)): ?>
                <div class="text-center py-4">
                    <i class="bi bi-box-seam display-1 text-muted"></i>
                    <h5 class="text-muted"><?= empty($search) ? 'Belum ada barang' : 'Barang tidak ditemukan' ?></h5>
                    <p class="text-muted"><?= empty($search) ? 'Tambahkan barang pertama Anda' : 'Coba dengan kata kunci lain' ?></p>
                    <a href="tambah.php" class="btn btn-primary">
                        <i class="bi bi-plus-circle"></i> Tambah Barang
                    </a>
                    <?php if (!empty($search)): ?>
                        <a href="?" class="btn btn-outline-secondary ms-2">
                            <i class="bi bi-arrow-left"></i> Kembali ke Semua Barang
                        </a>
                    <?php endif; ?>
                </div>
            <?php else: ?>
                <!-- SORTING INFO & PAGINATION TOP -->
                <div class="row mb-3">
                    <div class="col-md-6">
                        <?php if ($sort !== $default_sort || $order !== $default_order): ?>
                            <div class="alert alert-info py-2">
                                <small>
                                    <i class="bi bi-sort-down"></i> 
                                    Diurutkan berdasarkan: <strong><?= $sort_columns[$sort] ?></strong> 
                                    (<?= $order === 'ASC' ? 'A-Z / Terkecil' : 'Z-A / Terbesar' ?>)
                                    <a href="?<?= http_build_query(array_merge($_GET, ['sort' => $default_sort, 'order' => $default_order, 'page' => 1])) ?>" class="text-danger ms-2">
                                        <i class="bi bi-x-circle"></i> Reset
                                    </a>
                                </small>
                            </div>
                        <?php endif; ?>
                    </div>
                    <div class="col-md-6">
                        <?php if ($total_pages > 1): ?>
                            <div class="d-flex justify-content-end align-items-center">
                                <small class="text-muted me-3">
                                    Halaman <?= $page ?> dari <?= $total_pages ?>
                                </small>
                                <!-- Pagination Top -->
                                <nav>
                                    <ul class="pagination pagination-sm mb-0">
                                        <li class="page-item <?= $page <= 1 ? 'disabled' : '' ?>">
                                            <a class="page-link" href="?<?= http_build_query(array_merge($_GET, ['page' => 1])) ?>">
                                                <i class="bi bi-chevron-double-left"></i>
                                            </a>
                                        </li>
                                        <li class="page-item <?= $page <= 1 ? 'disabled' : '' ?>">
                                            <a class="page-link" href="?<?= http_build_query(array_merge($_GET, ['page' => $page - 1])) ?>">
                                                <i class="bi bi-chevron-left"></i>
                                            </a>
                                        </li>
                                        
                                        <?php
                                        $start_page = max(1, $page - 2);
                                        $end_page = min($total_pages, $page + 2);
                                        
                                        for ($i = $start_page; $i <= $end_page; $i++): 
                                        ?>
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
                                        <li class="page-item <?= $page >= $total_pages ? 'disabled' : '' ?>">
                                            <a class="page-link" href="?<?= http_build_query(array_merge($_GET, ['page' => $total_pages])) ?>">
                                                <i class="bi bi-chevron-double-right"></i>
                                            </a>
                                        </li>
                                    </ul>
                                </nav>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>

                <!-- TABLE CONTENT -->
                <div class="table-responsive">
                    <table class="table table-hover table-excel">
                        <thead class="table-dark">
                            <tr>
                                <th width="50">#</th>
                                <th style="width: 20ch;">
                                    <a href="<?= buildSortUrl('kode_barang', $sort, $order) ?>" class="text-black text-decoration-none">
                                        Kode <?= getSortIcon('kode_barang', $sort, $order) ?>
                                    </a>
                                </th>
                                <th>
                                    <a href="<?= buildSortUrl('nama_barang', $sort, $order) ?>" class="text-black text-decoration-none">
                                        Nama Barang <?= getSortIcon('nama_barang', $sort, $order) ?>
                                    </a>
                                </th>
                                <th>
                                    <a href="<?= buildSortUrl('harga_pokok', $sort, $order) ?>" class="text-black text-decoration-none">
                                        Harga Pokok <?= getSortIcon('harga_pokok', $sort, $order) ?>
                                    </a>
                                </th>
                                <th style="width: 15ch;">
                                    <a href="<?= buildSortUrl('harga_jual', $sort, $order) ?>" class="text-black text-decoration-none">
                                        Harga Jual <?= getSortIcon('harga_jual', $sort, $order) ?>
                                    </a>
                                </th>
                                <th>
                                    <a href="<?= buildSortUrl('stok', $sort, $order) ?>" class="text-black text-decoration-none">
                                        Stok <?= getSortIcon('stok', $sort, $order) ?>
                                    </a>
                                </th>
                                <th>Jenis</th>
                                <th width="200">Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php 
                            $start_number = ($page - 1) * $limit + 1;
                            foreach ($barang as $index => $item): 
                            ?>
                            <tr>
                                <td class="text-muted"><?= $start_number + $index ?></td>
                                <td>
                                    <strong><?= $item['kode_barang'] ?></strong>
                                </td>
                                <td>
                                    <div class="d-flex flex-column">
                                        <span class="fw-bold"><?= escape($item['nama_barang']) ?></span>
                                        <?php if (!empty($search)): ?>
                                            <small class="text-success">
                                                <i class="bi bi-check-circle"></i> Cocok dengan pencarian
                                            </small>
                                        <?php endif; ?>
                                    </div>
                                </td>
                                <td><?= formatRupiah($item['harga_pokok']) ?></td>
                                <td>
                                    <strong><?= formatRupiah($item['harga_jual']) ?></strong>
                                </td>
                                <td>
                                    <?php if ($item['stok'] == 0): ?>
                                        <span class="badge bg-danger"><?= $item['stok'] ?> (Habis)</span>
                                    <?php elseif ($item['stok'] < 10): ?>
                                        <span class="badge bg-warning text-dark"><?= $item['stok'] ?> (Low)</span>
                                    <?php else: ?>
                                        <span class="badge bg-success"><?= $item['stok'] ?></span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <?php if ($item['is_titipan']): ?>
                                        <span class="badge bg-info">Titipan</span>
                                        <?php if (!empty($item['nama_pemilik'])): ?>
                                            <small class="text-muted d-block" title="<?= escape($item['nama_pemilik']) ?>">
                                                <?= truncateText($item['nama_pemilik'], 20) ?>
                                            </small>
                                        <?php endif; ?>
                                    <?php else: ?>
                                        <span class="badge bg-primary">Milik Sendiri</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <div class="btn-group btn-group-sm">
                                        <button type="button" class="btn btn-outline-secondary" onclick="printBarcodeItem('<?= escape($item['kode_barang']) ?>', '<?= escape($item['nama_barang']) ?>', '<?= formatRupiah($item['harga_jual']) ?>')" title="Cetak Barcode Label">
                                            <i class="bi bi-upc"></i>
                                        </button>
                                        <a href="edit.php?id=<?= $item['id_barang'] ?>" class="btn btn-outline-primary" title="Edit">
                                            <i class="bi bi-pencil"></i>
                                        </a>
                                        <a href="stok/update.php?id=<?= $item['id_barang'] ?>" class="btn btn-outline-warning" title="Update Stok">
                                            <i class="bi bi-arrow-repeat"></i>
                                        </a>
                                        
                                        <form method="POST" action="index.php" class="d-inline" 
                                              onsubmit="return confirm('Yakin hapus barang <?= escape($item['nama_barang']) ?>? Tindakan ini tidak dapat dibatalkan!')">
                                            <input type="hidden" name="delete" value="<?= $item['id_barang'] ?>">
                                            <input type="hidden" name="csrf_token" value="<?= $_SESSION['csrf_token'] ?>">
                                            <button type="submit" class="btn btn-outline-danger" title="Hapus">
                                                <i class="bi bi-trash"></i>
                                            </button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>

                <!-- PAGINATION BOTTOM & STATISTICS -->
                <?php if ($total_pages > 1): ?>
                    <div class="row mt-4">
                        <div class="col-md-6">
                            <small class="text-muted">
                                Menampilkan <?= count($barang) ?> dari <?= number_format($total_count) ?> barang
                                (Halaman <?= $page ?> dari <?= $total_pages ?>)
                            </small>
                        </div>
                        <div class="col-md-6">
                            <nav class="d-flex justify-content-end">
                                <ul class="pagination pagination-sm">
                                    <li class="page-item <?= $page <= 1 ? 'disabled' : '' ?>">
                                        <a class="page-link" href="?<?= http_build_query(array_merge($_GET, ['page' => 1])) ?>">
                                            <i class="bi bi-chevron-double-left"></i> First
                                        </a>
                                    </li>
                                    <li class="page-item <?= $page <= 1 ? 'disabled' : '' ?>">
                                        <a class="page-link" href="?<?= http_build_query(array_merge($_GET, ['page' => $page - 1])) ?>">
                                            <i class="bi bi-chevron-left"></i> Prev
                                        </a>
                                    </li>
                                    
                                    <?php
                                    $start_page = max(1, $page - 2);
                                    $end_page = min($total_pages, $page + 2);
                                    
                                    for ($i = $start_page; $i <= $end_page; $i++): 
                                    ?>
                                        <li class="page-item <?= $i == $page ? 'active' : '' ?>">
                                            <a class="page-link" href="?<?= http_build_query(array_merge($_GET, ['page' => $i])) ?>">
                                                <?= $i ?>
                                            </a>
                                        </li>
                                    <?php endfor; ?>
                                    
                                    <li class="page-item <?= $page >= $total_pages ? 'disabled' : '' ?>">
                                        <a class="page-link" href="?<?= http_build_query(array_merge($_GET, ['page' => $page + 1])) ?>">
                                            Next <i class="bi bi-chevron-right"></i>
                                        </a>
                                    </li>
                                    <li class="page-item <?= $page >= $total_pages ? 'disabled' : '' ?>">
                                        <a class="page-link" href="?<?= http_build_query(array_merge($_GET, ['page' => $total_pages])) ?>">
                                            Last <i class="bi bi-chevron-double-right"></i>
                                        </a>
                                    </li>
                                </ul>
                            </nav>
                        </div>
                    </div>
                <?php endif; ?>

                <!-- SUMMARY STATISTICS -->
                <div class="row mt-4">
                    <div class="col-md-3 col-6 mb-3">
                        <div class="card bg-primary text-white h-100 shadow-sm">
                            <div class="card-body text-center py-3">
                                <h4><?= number_format($stats['total']) ?></h4>
                                <small>Total Barang</small>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-3 col-6 mb-3">
                        <div class="card bg-success text-white h-100 shadow-sm">
                            <div class="card-body text-center py-3">
                                <h4><?= number_format($stats['aman']) ?></h4>
                                <small>Stok Aman</small>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-3 col-6 mb-3">
                        <div class="card bg-warning text-dark h-100 shadow-sm">
                            <div class="card-body text-center py-3">
                                <h4><?= number_format($stats['menipis']) ?></h4>
                                <small>Stok Menipis</small>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-3 col-6 mb-3">
                        <div class="card bg-danger text-white h-100 shadow-sm">
                            <div class="card-body text-center py-3">
                                <h4><?= number_format($stats['habis']) ?></h4>
                                <small>Stok Habis</small>
                            </div>
                        </div>
                    </div>
                </div>

            <?php endif; ?>
        </div>
    </div>
</div>

<style>
/* Excel Premium Style for Desktop only */
@media (min-width: 992px) {
    /* Supaya sticky header jalan, container tidak boleh overflow: auto/hidden */
    .card-body, .table-responsive {
        overflow: visible !important;
    }
    
    .table-excel {
        font-size: 0.85rem;
        border-collapse: separate !important; /* Pakai separate agar sticky border rapi */
        border-spacing: 0;
    }
    
    .table-excel thead th {
        background-color: #1d6f42 !important; /* Excel Green */
        color: white !important;
        padding-top: 0.6rem !important;
        padding-bottom: 0.6rem !important;
        vertical-align: middle;
        position: sticky;
        top: -1px; /* Sedikit offset agar nutup sempurna */
        z-index: 1000;
        box-shadow: inset 0 1px 0 #165a35, inset 0 -1px 0 #165a35; /* Simulasikan border */
    }
    
    .table-excel td {
        border: 1px solid #dee2e6 !important;
        padding: 0.4rem 0.6rem !important;
        vertical-align: middle;
    }
    .table-excel tr:hover {
        background-color: #f1f8f5 !important;
    }
    /* Menghilangkan border bootstrap default yang double */
    .table-excel {
        border-collapse: collapse !important;
    }
}

/* Print Only Styles */
@media print {
    /* Sembunyikan elemen navigasi dan tombol */
    .no-print, 
    .btn-group, 
    .navbar, 
    .mobile-nav, 
    .pagination, 
    .alert, 
    .card-header .no-print, 
    #searchForm, 
    .breadcrumb,
    .badge-info,
    .badge-warning,
    .badge-danger,
    th[width="200"], /* Kolom Aksi */
    td:last-child {  /* Isi Kolom Aksi */
        display: none !important;
    }

    body {
        background-color: white !important;
        padding: 0 !important;
        margin: 0 !important;
        color: black !important;
        overflow: visible !important;
        height: auto !important;
    }

    html {
        overflow: visible !important;
        height: auto !important;
    }

    .table-responsive {
        overflow: visible !important;
        display: block !important;
    }

    .card, .card-body {
        overflow: visible !important;
        border: none !important;
        box-shadow: none !important;
        padding: 0 !important;
    }

    /* Paksa tabel agar tampil ala grid excel saat diprint */
    .table-excel {
        width: 100% !important;
        border-collapse: collapse !important;
        font-size: 10pt !important;
        color: black !important;
    }

    .table-excel thead th {
        background-color: #f2f2f2 !important; 
        color: black !important;
        border: 1px solid #000 !important;
        -webkit-print-color-adjust: exact;
    }

    .table-excel td {
        border: 1px solid #000 !important;
        color: black !important;
    }

    .print-header {
        display: block !important;
        text-align: center;
        margin-bottom: 20px;
    }

    /* Tampilkan teks hitam putih untuk status stok saat print */
    .badge {
        color: black !important;
        background: transparent !important;
        padding: 0 !important;
        font-weight: normal !important;
    }
}

.print-header {
    display: none;
}

.table th a {
    transition: color 0.2s ease;
}
.table th a:hover {
    color: #ffc107 !important;
}
.pagination .page-item.active .page-link {
    background-color: #0d6efd;
    border-color: #0d6efd;
}
[title] {
    cursor: help;
}
.btn-group-sm > .btn {
    padding: 0.25rem 0.5rem;
}
.btn-group form {
    margin: 0;
}

/* Autocomplete Styles */
.autocomplete-results {
    box-shadow: 0 0.5rem 1rem rgba(0, 0, 0, 0.15);
}
.autocomplete-item {
    padding: 0.75rem 1rem;
    border-bottom: 1px solid #dee2e6;
    cursor: pointer;
    transition: background-color 0.15s ease;
}
.autocomplete-item:hover {
    background-color: #f8f9fa;
}
.autocomplete-item:last-child {
    border-bottom: none;
}
.autocomplete-item.active {
    background-color: #0d6efd;
    color: white;
}
.autocomplete-item small {
    font-size: 0.75rem;
}
.loading-spinner {
    display: inline-block;
    width: 1rem;
    height: 1rem;
    border: 2px solid #f3f3f3;
    border-top: 2px solid #0d6efd;
    border-radius: 50%;
    animation: spin 1s linear infinite;
}
@keyframes spin {
    0% { transform: rotate(0deg); }
    100% { transform: rotate(360deg); }
}
</style>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const searchInput = document.getElementById('searchInput');
    const autocompleteResults = document.getElementById('autocompleteResults');
    let currentRequest = null;
    let selectedIndex = -1;

    // Simple tooltip initialization
    var tooltipTriggerList = [].slice.call(document.querySelectorAll('[title]'));
    var tooltipList = tooltipTriggerList.map(function (tooltipTriggerEl) {
        return new bootstrap.Tooltip(tooltipTriggerEl);
    });

    // Autocomplete functionality
    searchInput.addEventListener('input', function() {
        const term = this.value.trim();
        
        // Cancel previous request
        if (currentRequest) {
            currentRequest.abort();
        }
        
        // Clear results if term is too short
        if (term.length < 2) {
            hideAutocomplete();
            return;
        }
        
        // Show loading
        showLoading();
        
        // Make AJAX request
        currentRequest = new XMLHttpRequest();
        currentRequest.open('GET', `?ajax=autocomplete&term=${encodeURIComponent(term)}`, true);
        
        currentRequest.onload = function() {
            if (currentRequest.status === 200) {
                const results = JSON.parse(currentRequest.responseText);
                displayAutocompleteResults(results);
            }
            currentRequest = null;
        };
        
        currentRequest.onerror = function() {
            hideAutocomplete();
            currentRequest = null;
        };
        
        currentRequest.send();
    });

    // Keyboard navigation
    searchInput.addEventListener('keydown', function(e) {
        const items = autocompleteResults.querySelectorAll('.autocomplete-item');
        
        switch(e.key) {
            case 'ArrowDown':
                e.preventDefault();
                selectedIndex = Math.min(selectedIndex + 1, items.length - 1);
                updateSelection();
                break;
                
            case 'ArrowUp':
                e.preventDefault();
                selectedIndex = Math.max(selectedIndex - 1, -1);
                updateSelection();
                break;
                
            case 'Enter':
                if (selectedIndex >= 0 && items[selectedIndex]) {
                    e.preventDefault();
                    items[selectedIndex].click();
                }
                break;
                
            case 'Escape':
                hideAutocomplete();
                break;
        }
    });

    // Hide autocomplete when clicking outside
    document.addEventListener('click', function(e) {
        if (!searchInput.contains(e.target) && !autocompleteResults.contains(e.target)) {
            hideAutocomplete();
        }
    });

    function showLoading() {
        autocompleteResults.innerHTML = `
            <div class="autocomplete-item text-center text-muted">
                <div class="loading-spinner me-2"></div>
                Mencari...
            </div>
        `;
        autocompleteResults.classList.remove('d-none');
        selectedIndex = -1;
    }

    function displayAutocompleteResults(results) {
        if (results.length === 0) {
            autocompleteResults.innerHTML = `
                <div class="autocomplete-item text-center text-muted">
                    <i class="bi bi-search me-2"></i>
                    Tidak ditemukan
                </div>
            `;
        } else {
            autocompleteResults.innerHTML = results.map((result, index) => `
                <div class="autocomplete-item ${index === 0 ? 'active' : ''}" 
                     data-nama="${result.nama_barang}" 
                     data-kode="${result.kode_barang}">
                    ${result.display}
                </div>
            `).join('');
            
            // Add click event listeners
            autocompleteResults.querySelectorAll('.autocomplete-item').forEach((item, index) => {
                item.addEventListener('click', function() {
                    searchInput.value = this.getAttribute('data-nama');
                    hideAutocomplete();
                    // Optionally submit form automatically
                    document.getElementById('searchForm').submit();
                });
                
                item.addEventListener('mouseenter', function() {
                    selectedIndex = index;
                    updateSelection();
                });
            });
        }
        
        autocompleteResults.classList.remove('d-none');
        selectedIndex = 0;
        updateSelection();
    }

    function updateSelection() {
        const items = autocompleteResults.querySelectorAll('.autocomplete-item');
        items.forEach((item, index) => {
            item.classList.toggle('active', index === selectedIndex);
        });
    }

    function hideAutocomplete() {
        autocompleteResults.classList.add('d-none');
        selectedIndex = -1;
    }

    // Clear autocomplete when form is submitted
    document.getElementById('searchForm').addEventListener('submit', function() {
        hideAutocomplete();
    });
});
</script>

<!-- LIBRARY JSBARCODE UNTUK CETAK LABEL DARI DAFTAR BARANG -->
<script src="https://cdn.jsdelivr.net/npm/jsbarcode@3.11.5/dist/JsBarcode.all.min.js"></script>
<script>
function printBarcodeItem(kode, nama, harga) {
    const tempContainer = document.createElement('div');
    tempContainer.style.display = 'none';
    tempContainer.innerHTML = `
        <div id="printArea" style="text-align: center; font-family: 'Segoe UI', Tahoma, sans-serif; padding: 12px; width: 280px; margin: 0 auto;">
            <div style="font-weight: bold; font-size: 13px; margin-bottom: 4px; overflow: hidden; text-overflow: ellipsis; white-space: nowrap;">${nama}</div>
            <svg id="svgBarcodeTemp"></svg>
            <div style="font-weight: 800; font-size: 14px; margin-top: 2px;">${harga}</div>
        </div>
    `;
    document.body.appendChild(tempContainer);

    try {
        JsBarcode(tempContainer.querySelector('#svgBarcodeTemp'), kode, {
            format: "CODE128",
            width: 2,
            height: 48,
            displayValue: true,
            fontSize: 14,
            margin: 6
        });

        const printHtml = tempContainer.querySelector('#printArea').outerHTML;
        const printWindow = window.open('', '_blank', 'width=520,height=420');

        printWindow.document.write(`
            <html>
                <head>
                    <title>Cetak Label Barcode - ${kode}</title>
                    <style>
                        body {
                            display: flex;
                            justify-content: center;
                            align-items: center;
                            min-height: 90vh;
                            margin: 0;
                            background: #fff;
                        }
                        @media print {
                            body { min-height: unset; margin: 0; }
                        }
                    </style>
                </head>
                <body>
                    ${printHtml}
                    <script>
                        window.onload = function() {
                            window.print();
                            setTimeout(function() { window.close(); }, 500);
                        };
                    <\/script>
                </body>
            </html>
        `);
        printWindow.document.close();
    } catch (err) {
        alert('Gagal membuat barcode: ' + err.message);
    } finally {
        document.body.removeChild(tempContainer);
    }
}
</script>

<?php 
include __DIR__ . '/../../templates/footer.php'; 
?>