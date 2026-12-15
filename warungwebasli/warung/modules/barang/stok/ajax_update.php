<?php
// file: modules/barang/stok/ajax_update.php
declare(strict_types=1);

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/../../../config/database.php';
require_once __DIR__ . '/../../../config/constants.php';
require_once __DIR__ . '/../../../includes/auth.php';
require_once __DIR__ . '/../../../includes/security.php';
require_once __DIR__ . '/../../../includes/functions.php';

header('Content-Type: application/json; charset=UTF-8');

$auth = new Auth();
$response = [
    'success' => false,
    'message' => '',
    'data' => []
];

// 1. Verifikasi Autentikasi
if (!$auth->checkAuth()) {
    $response['message'] = 'Sesi telah berakhir. Silakan login kembali.';
    echo json_encode($response);
    exit;
}

// 2. Verifikasi Hak Akses (Role)
$allowedRoles = ['admin', 'gudang'];
if (!in_array($_SESSION['level'] ?? '', $allowedRoles, true)) {
    $response['message'] = 'Akses ditolak! Anda tidak memiliki izin untuk mengelola stok.';
    echo json_encode($response);
    exit;
}

$db = (new Database())->getConnection();
if (!$db) {
    $response['message'] = 'Gagal terhubung ke database.';
    echo json_encode($response);
    exit;
}

$action = $_POST['action'] ?? '';

try {
    switch ($action) {
        case 'search_barang':
            $search = Security::sanitize($_POST['search'] ?? '');
            if (mb_strlen($search) < 2) {
                $response['success'] = true;
                $response['data'] = [];
                break;
            }

            $sql = "SELECT id_barang, kode_barang, nama_barang, stok 
                    FROM barang 
                    WHERE (nama_barang LIKE ? OR kode_barang LIKE ?) 
                    ORDER BY 
                        CASE 
                            WHEN kode_barang LIKE ? THEN 1
                            WHEN nama_barang LIKE ? THEN 2
                            ELSE 3
                        END,
                        nama_barang
                    LIMIT 10";

            $searchTerm = "%{$search}%";
            $exactSearch = "{$search}%";

            $stmt = $db->prepare($sql);
            $stmt->execute([$searchTerm, $searchTerm, $exactSearch, $exactSearch]);
            $results = $stmt->fetchAll(PDO::FETCH_ASSOC);

            $response['success'] = true;
            $response['data'] = $results;
            break;

        case 'update_stok':
            // Validasi Token CSRF
            $csrfToken = $_POST['csrf_token'] ?? '';
            if (!Security::verifyCSRFToken($csrfToken)) {
                throw new Exception('Token CSRF tidak valid atau telah kedaluwarsa. Silakan refresh halaman.');
            }

            $idBarang = isset($_POST['id_barang']) ? (int)$_POST['id_barang'] : 0;
            $stokBaruRaw = $_POST['stok_baru'] ?? '';
            $jenisPenyesuaian = Security::sanitize($_POST['jenis_penyesuaian'] ?? '');
            $keterangan = Security::sanitize($_POST['keterangan'] ?? '');

            // Validasi input
            if ($idBarang <= 0) {
                throw new Exception('Pilih barang terlebih dahulu!');
            }

            if (!is_numeric($stokBaruRaw)) {
                throw new Exception('Nilai stok baru harus berupa angka!');
            }

            $stokBaru = (int)$stokBaruRaw;
            if ($stokBaru < 0) {
                throw new Exception('Stok tidak boleh bernilai negatif!');
            }

            $allowedJenis = ['stok_opname', 'restock', 'koreksi', 'rusak', 'expired', 'hilang', 'retur'];
            if (!in_array($jenisPenyesuaian, $allowedJenis, true)) {
                throw new Exception('Jenis penyesuaian yang dipilih tidak valid!');
            }

            if (mb_strlen(trim($keterangan)) < 5) {
                throw new Exception('Keterangan penyesuaian stok minimal 5 karakter!');
            }

            // Memulai Transaksi Database
            $db->beginTransaction();

            // Kunci baris data barang untuk mencegah race condition (Concurrency Protection)
            $stmt = $db->prepare("SELECT id_barang, stok, nama_barang, kode_barang FROM barang WHERE id_barang = ? FOR UPDATE");
            $stmt->execute([$idBarang]);
            $barang = $stmt->fetch(PDO::FETCH_ASSOC);

            if (!$barang) {
                throw new Exception('Data barang tidak ditemukan!');
            }

            $stokSebelum = (int)$barang['stok'];
            $stokSesudah = $stokBaru;
            $selisih = $stokSesudah - $stokSebelum;

            // Update stok barang
            $stmt = $db->prepare("UPDATE barang SET stok = ?, updated_at = NOW() WHERE id_barang = ?");
            $stmt->execute([$stokSesudah, $idBarang]);

            // Pemetaan nilai enum kolom 'jenis' pada tabel log_stok
            // ENUM: ('penjualan','restock','adjustment','retur','koreksi')
            $logJenis = 'adjustment';
            if ($jenisPenyesuaian === 'restock') {
                $logJenis = 'restock';
            } elseif ($jenisPenyesuaian === 'retur') {
                $logJenis = 'retur';
            } elseif (in_array($jenisPenyesuaian, ['koreksi', 'rusak', 'expired', 'hilang'], true)) {
                $logJenis = 'koreksi';
            }

            // Catat ke kartu stok (log_stok)
            $selisihFormat = ($selisih > 0 ? "+" : "") . number_format($selisih);
            $logKeterangan = "Penyesuaian stok ({$jenisPenyesuaian}): {$selisihFormat} - {$keterangan}";

            $userId = (int)($_SESSION['user_id'] ?? 0);
            $stmt = $db->prepare("
                INSERT INTO log_stok 
                (id_barang, stok_sebelum, stok_sesudah, selisih, jenis, id_user, keterangan) 
                VALUES (?, ?, ?, ?, ?, ?, ?)
            ");
            $stmt->execute([$idBarang, $stokSebelum, $stokSesudah, $selisih, $logJenis, $userId, $logKeterangan]);

            // Catat ke log aktivitas sistem
            Database::logActivity(
                $db,
                $userId,
                'update',
                "Update stok {$barang['nama_barang']} ({$barang['kode_barang']}): {$stokSebelum} → {$stokSesudah} [{$selisihFormat}]",
                'stok'
            );

            // Commit transaksi
            $db->commit();

            $response['success'] = true;
            $response['message'] = "Stok {$barang['nama_barang']} ({$barang['kode_barang']}) berhasil disesuaikan! " . 
                                  number_format($stokSebelum) . " → " . number_format($stokSesudah) . 
                                  " (" . $selisihFormat . ")";
            $response['data'] = [
                'sebelum' => $stokSebelum,
                'sesudah' => $stokSesudah,
                'selisih' => $selisih,
                'kode_barang' => $barang['kode_barang'],
                'nama_barang' => $barang['nama_barang']
            ];
            break;

        default:
            throw new Exception('Aksi permintaan tidak valid!');
    }
} catch (Throwable $e) {
    if ($db && $db->inTransaction()) {
        $db->rollBack();
    }

    // Log detail error ke file logs/error.log
    $logDir = dirname(__DIR__, 3) . '/logs';
    if (!is_dir($logDir)) {
        @mkdir($logDir, 0755, true);
    }
    $logMessage = sprintf(
        "[%s] [Stock Adjustment Error] %s in %s:%d%s",
        date('Y-m-d H:i:s'),
        $e->getMessage(),
        $e->getFile(),
        $e->getLine(),
        PHP_EOL
    );
    @error_log($logMessage, 3, $logDir . '/error.log');

    $response['success'] = false;
    $response['message'] = $e->getMessage();
}

echo json_encode($response, JSON_UNESCAPED_UNICODE);
exit;