<?php
// file: modules/barang/stok/update.php
declare(strict_types=1);

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/../../../config/database.php';
require_once __DIR__ . '/../../../config/constants.php';
require_once __DIR__ . '/../../../includes/auth.php';
require_once __DIR__ . '/../../../includes/security.php';
require_once __DIR__ . '/../../../includes/functions.php';

$auth = new Auth();

if (!$auth->checkAuth()) {
    Functions::redirect('../../../modules/auth/login.php');
    exit();
}

if (!in_array($_SESSION['level'] ?? '', ['admin', 'gudang'], true)) {
    Functions::redirect('../../../index.php', 'Akses ditolak!', 'error');
}

$page_title = 'Penyesuaian Stok - ' . SITE_NAME;
$csrf_token = Security::generateCSRFToken();

// INCLUDE HEADER (Mencakup doctype, head, CSS frameworks, dan pembuka body)
require_once __DIR__ . '/../../../templates/header.php';
?>

<!-- Custom CSS untuk halaman penyesuaian stok -->
<link rel="stylesheet" href="update.css?v=<?= time() ?>">

<style>
    /* Adjustments untuk layout penyesuaian stok */
    .app-main {
        max-width: 500px;
        margin: 0 auto;
        padding: 20px;
    }
    
    /* Pastikan cukup space untuk bottom nav di mobile */
    @media (max-width: 768px) {
        .app-main {
            padding-bottom: 100px;
        }
    }
</style>

<!-- MAIN CONTENT -->
<main class="app-main">
    <!-- Search Section -->
    <section class="search-section">
        <div class="search-container">
            <div class="search-input-wrapper">
                <i class="bi bi-search search-icon"></i>
                <input type="text" class="search-input" id="barang_search" 
                       placeholder="Cari barang... (nama atau kode)" autocomplete="off">
                <button type="button" class="search-clear" id="searchClear" style="display: none;" title="Hapus pencarian">
                    <i class="bi bi-x"></i>
                </button>
            </div>
            
            <!-- Search Results Dropdown -->
            <div class="search-results" id="searchResults" style="display: none;">
                <div class="results-header">
                    <span>Hasil Pencarian</span>
                </div>
                <div class="results-list" id="resultsList"></div>
            </div>
        </div>
    </section>

    <!-- Selected Product Card -->
    <section class="selected-product" id="selectedProduct" style="display: none;">
        <div class="product-card">
            <div class="product-info">
                <div class="product-badge">BARANG DIPILIH</div>
                <h3 class="product-name" id="selectedName"></h3>
                <div class="product-details">
                    <span class="product-code" id="selectedCode"></span>
                    <span class="product-stock">Stok Sistem: <strong id="selectedStock">0</strong></span>
                </div>
            </div>
            <button type="button" class="remove-btn" id="removeSelectedBtn" title="Hapus pilihan barang">
                <i class="bi bi-x"></i>
            </button>
        </div>
    </section>

    <!-- Adjustment Form -->
    <form id="stokForm" novalidate>
        <!-- Security & Hidden IDs -->
        <input type="hidden" id="csrf_token" name="csrf_token" value="<?= htmlspecialchars($csrf_token, ENT_QUOTES, 'UTF-8') ?>">
        <input type="hidden" id="id_barang" name="id_barang">

        <!-- Adjustment Type Section -->
        <section class="form-section">
            <div class="section-header">
                <h2><i class="bi bi-tags"></i> Jenis Penyesuaian</h2>
            </div>
            <div class="form-group">
                <select class="form-select" id="jenis_penyesuaian" name="jenis_penyesuaian" required>
                    <option value="">Pilih jenis penyesuaian</option>
                    <option value="stok_opname">Stok Opname</option>
                    <option value="restock">Restock Manual</option>
                    <option value="koreksi">Koreksi Data</option>
                    <option value="rusak">Barang Rusak</option>
                    <option value="expired">Barang Expired</option>
                    <option value="hilang">Barang Hilang</option>
                    <option value="retur">Retur Barang</option>
                </select>
            </div>
        </section>

        <!-- Stock Data Section -->
        <section class="form-section">
            <div class="section-header">
                <h2><i class="bi bi-box"></i> Data Stok</h2>
            </div>
            <div class="stock-grid">
                <div class="stock-item">
                    <label for="stok_sistem">Stok Sistem</label>
                    <input type="text" class="stock-input" id="stok_sistem" readonly placeholder="-">
                </div>
                <div class="stock-item">
                    <label for="stok_baru">Stok Baru *</label>
                    <input type="number" class="stock-input primary" id="stok_baru" name="stok_baru" min="0" required placeholder="0">
                </div>
            </div>

            <!-- Quick Adjust Buttons -->
            <div class="quick-adjust-section">
                <label>Penyesuaian Cepat</label>
                <div class="quick-buttons">
                    <button type="button" class="quick-btn minus" data-adjust="-10">-10</button>
                    <button type="button" class="quick-btn minus" data-adjust="-5">-5</button>
                    <button type="button" class="quick-btn minus" data-adjust="-1">-1</button>
                    <button type="button" class="quick-btn plus" data-adjust="1">+1</button>
                    <button type="button" class="quick-btn plus" data-adjust="5">+5</button>
                    <button type="button" class="quick-btn plus" data-adjust="10">+10</button>
                </div>
            </div>
        </section>

        <!-- Description Section -->
        <section class="form-section">
            <div class="section-header">
                <h2><i class="bi bi-chat-text"></i> Keterangan</h2>
            </div>
            <div class="form-group">
                <textarea class="form-textarea" id="keterangan" name="keterangan" rows="3" 
                          placeholder="Contoh: Stok opname fisik, barang rusak di gudang, restock manual..." 
                          required></textarea>
            </div>
        </section>

        <!-- Real-time Preview Section -->
        <section class="preview-section">
            <div class="section-header">
                <h2><i class="bi bi-graph-up"></i> Preview Perubahan</h2>
            </div>
            <div class="preview-cards">
                <div class="preview-card">
                    <div class="preview-label">STOK SEBELUM</div>
                    <div class="preview-value before" id="previewSebelum">0</div>
                </div>
                <div class="preview-card">
                    <div class="preview-label">STOK BARU</div>
                    <div class="preview-value after" id="previewSesudah">0</div>
                </div>
                <div class="preview-card highlight">
                    <div class="preview-label">SELISIH</div>
                    <div class="preview-value difference" id="previewSelisih">0</div>
                </div>
            </div>
            
            <!-- Warning Alert Box -->
            <div class="preview-warning" id="previewWarning" style="display: none;">
                <i class="bi bi-exclamation-triangle"></i>
                <span id="warningText"></span>
            </div>
        </section>

        <!-- Submit Button -->
        <div class="action-section">
            <button type="submit" class="submit-btn primary" id="submitBtn" disabled>
                <i class="bi bi-check-lg"></i>
                Simpan Penyesuaian Stok
            </button>
        </div>
    </form>
</main>

<!-- Loading Overlay -->
<div class="loading-overlay" id="loadingOverlay" style="display: none;">
    <div class="loading-spinner"></div>
    <div class="loading-text">Menyimpan...</div>
</div>

<!-- Notification Toast -->
<div class="app-notification" id="notification" style="display: none;">
    <div class="notification-content">
        <i class="bi bi-check-circle-fill"></i>
        <span id="notificationText"></span>
    </div>
</div>

<!-- Custom Vanilla JavaScript ES6+ -->
<script src="update.js?v=<?= time() ?>"></script>

<?php
// INCLUDE FOOTER
require_once __DIR__ . '/../../../templates/footer.php';
?>