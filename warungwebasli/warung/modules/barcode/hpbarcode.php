<?php
// file: modules/barcode/hpbarcode.php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../config/constants.php';
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/security.php';
require_once __DIR__ . '/../../includes/functions.php';

class HPBarcodeScanner {
    private $auth;
    
    public function __construct() {
        $this->auth = new Auth();
    }
    
    /**
     * Check if user has permission to use barcode scanner
     */
    public function checkPermission() {
        if (!$this->auth->checkAuth()) {
            Functions::redirect('../../modules/auth/login.php');
            exit();
        }
        
        $allowed_roles = ['admin', 'gudang', 'kasir'];
        if (!in_array($_SESSION['level'], $allowed_roles)) {
            Functions::redirect('../../index.php', 'Akses ditolak!', 'error');
            exit();
        }
        
        return true;
    }
    
    /**
     * Render barcode scanner modal
     */
    public function renderScannerModal($targetField = 'kode_barang', $nextField = 'nama_barang') {
        ?>
        <!-- Modal Scanner -->
        <div class="modal fade" id="scanModal" tabindex="-1" aria-hidden="true">
            <div class="modal-dialog modal-dialog-centered">
                <div class="modal-content">
                    <div class="modal-header">
                        <h5 class="modal-title"><i class="bi bi-upc-scan"></i> Scan Barcode Produk</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                    </div>
                    <div class="modal-body text-center">
                        <div id="reader-container">
                            <div id="reader"></div>
                            <div id="scan-frame">
                                <div class="scan-line"></div>
                            </div>
                            <div id="scanner-overlay">
                                <div class="scanner-text">Arahkan kamera ke barcode</div>
                            </div>
                        </div>

                        <div class="scanner-controls mt-3">
                            <div class="btn-group w-100">
                                <button class="btn btn-outline-primary" onclick="switchCamera()" id="switchCameraBtn">
                                    <i class="bi bi-camera-video"></i> Ganti Kamera
                                </button>
                                <button class="btn btn-outline-warning" onclick="resetScanner()">
                                    <i class="bi bi-arrow-repeat"></i> Mulai Ulang
                                </button>
                            </div>
                        </div>

                        <div id="scanner-status" class="text-center mt-2"></div>

                        <div class="alert alert-info mt-3 small">
                            <i class="bi bi-info-circle"></i>
                            Pastikan barcode berada dalam area kotak biru. Pencahayaan cukup untuk hasil terbaik.
                        </div>

                        <div class="input-group mt-3">
                            <input type="text" id="manualBarcode" class="form-control" placeholder="Atau input barcode manual" onkeypress="handleManualInput(event)">
                            <button class="btn btn-primary" type="button" onclick="processManualBarcode()">
                                <i class="bi bi-check"></i> Input
                            </button>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button class="btn btn-secondary" data-bs-dismiss="modal">Tutup Scanner</button>
                    </div>
                </div>
            </div>
        </div>

        <style>
        /* Scanner Styles */
        #reader-container {
          position: relative;
          width: 100%;
          max-width: 440px;
          min-height: 280px;
          margin: 0 auto;
          border-radius: 12px;
          overflow: hidden;
          background: #000;
          border: 2px solid #dee2e6;
        }

        #reader {
          width: 100%;
          min-height: 280px;
        }

        #reader video {
          width: 100% !important;
          height: auto !important;
          max-height: 350px;
          object-fit: cover;
          border-radius: 10px;
        }

        #scan-frame {
          position: absolute;
          top: 50%;
          left: 50%;
          transform: translate(-50%, -50%);
          width: 80%;
          height: 40%;
          border: 3px solid #0d6efd;
          border-radius: 8px;
          box-shadow: 0 0 0 1000px rgba(0, 0, 0, 0.3);
          z-index: 10;
          pointer-events: none;
        }

        .scan-line {
          position: absolute;
          height: 2px;
          width: 100%;
          background: linear-gradient(90deg, transparent, #0d6efd, transparent);
          top: 0;
          animation: scan 2s ease-in-out infinite;
        }

        @keyframes scan {
          0% { top: 0; opacity: 0; }
          50% { opacity: 1; }
          100% { top: 100%; opacity: 0; }
        }

        #scanner-overlay {
          position: absolute;
          top: 0;
          left: 0;
          width: 100%;
          height: 100%;
          pointer-events: none;
          z-index: 5;
        }

        .scanner-text {
          position: absolute;
          top: 20%;
          left: 50%;
          transform: translateX(-50%);
          color: white;
          font-weight: bold;
          text-shadow: 1px 1px 2px rgba(0,0,0,0.8);
          text-align: center;
        }

        .scanner-controls {
          display: flex;
          gap: 10px;
          justify-content: center;
        }

        #scanner-status {
          font-size: 0.875rem;
          margin-top: 0.5rem;
        }

        .scanner-success {
          color: #198754;
          font-weight: bold;
        }

        .scanner-error {
          color: #dc3545;
        }

        .scanner-warning {
          color: #ffc107;
        }
        </style>

        <script>
        // Scanner variables
        let html5QrCode = null;
        let isScanning = false;
        let currentCameraId = null;
        let availableCameras = [];
        const SCANNER_TARGET_FIELD = '<?= $targetField ?>';
        const SCANNER_NEXT_FIELD = '<?= $nextField ?>';

        // Inisialisasi scanner saat modal benar-benar sudah terbuka (shown.bs.modal)
        $('#scanModal').on('shown.bs.modal', function() {
            let attempts = 0;
            const checkAndInit = () => {
                const reader = document.getElementById('reader');
                if (reader && reader.clientWidth > 0) {
                    initializeScanner();
                } else if (attempts < 10) {
                    attempts++;
                    setTimeout(checkAndInit, 100);
                } else {
                    initializeScanner();
                }
            };
            setTimeout(checkAndInit, 120);
        });

        // Cleanup saat modal ditutup
        $('#scanModal').on('hidden.bs.modal', function() {
            stopScanner();
        });

        async function initializeScanner() {
            try {
                showScannerStatus('Menginisialisasi scanner...', 'info');
                
                // Bersihkan instance sebelumnya jika ada
                if (html5QrCode) {
                    await stopScanner();
                }

                // Inisialisasi scanner baru dengan akselerasi native barcode detector bila ada
                html5QrCode = new Html5Qrcode("reader", {
                    verbose: false,
                    experimentalFeatures: {
                        useBarCodeDetectorIfSupported: true
                    }
                });
                
                // Ambil daftar kamera
                try {
                    availableCameras = await Html5Qrcode.getCameras();
                } catch (camErr) {
                    console.warn('Gagal membaca list kamera, akan mencoba mode facingMode:', camErr);
                    availableCameras = [];
                }

                if (availableCameras && availableCameras.length > 0) {
                    showScannerStatus(`Ditemukan ${availableCameras.length} kamera`, 'info');
                    
                    // Prioritaskan kamera belakang jika ada, jika tidak pakai kamera pertama (webcam laptop)
                    const backCamera = availableCameras.find(cam => 
                        cam.label && (cam.label.toLowerCase().includes('back') || 
                                     cam.label.toLowerCase().includes('rear') ||
                                     cam.label.toLowerCase().includes('belakang') ||
                                     cam.label.toLowerCase().includes('environment'))
                    );
                    
                    currentCameraId = backCamera ? backCamera.id : availableCameras[0].id;
                    await startCamera(currentCameraId);
                } else {
                    // Fallback langsung menggunakan facingMode
                    showScannerStatus('Menghubungkan ke kamera...', 'info');
                    await startCameraWithFacingMode();
                }
                
            } catch (error) {
                console.error('Scanner initialization error:', error);
                handleScannerError(error);
            }
        }

        async function startCamera(cameraId) {
            if (isScanning) return;

            try {
                const config = {
                    fps: 15
                };

                showScannerStatus('Menyalakan kamera...', 'info');
                
                await html5QrCode.start(
                    cameraId,
                    config,
                    onScanSuccess,
                    onScanFailure
                );
                
                isScanning = true;
                showScannerStatus('Scanner aktif - Arahkan barcode ke kotak', 'success');
                updateCameraButton();
                
            } catch (error) {
                console.warn('Start dengan camera ID gagal, mencoba fallback facingMode:', error);
                await startCameraWithFacingMode();
            }
        }

        async function startCameraWithFacingMode() {
            if (isScanning) return;
            const config = {
                fps: 15
            };
            try {
                await html5QrCode.start(
                    { facingMode: "environment" },
                    config,
                    onScanSuccess,
                    onScanFailure
                );
                isScanning = true;
                showScannerStatus('Scanner aktif - Arahkan barcode ke kotak', 'success');
            } catch (errEnv) {
                console.warn('Environment facingMode gagal, mencoba user camera:', errEnv);
                try {
                    await html5QrCode.start(
                        { facingMode: "user" },
                        config,
                        onScanSuccess,
                        onScanFailure
                    );
                    isScanning = true;
                    showScannerStatus('Scanner aktif - Arahkan barcode ke kotak', 'success');
                } catch (errUser) {
                    handleScannerError(errUser);
                }
            }
        }

        async function stopScanner() {
            if (html5QrCode) {
                try {
                    if (isScanning) {
                        await html5QrCode.stop();
                        isScanning = false;
                    }
                    html5QrCode.clear();
                    showScannerStatus('Scanner dihentikan', 'info');
                } catch (error) {
                    console.error("Error stopping scanner:", error);
                }
            }
        }

        function onScanSuccess(decodedText, decodedResult) {
            // Vibrate if available (mobile devices)
            if (navigator.vibrate) {
                navigator.vibrate(100);
            }
            
            showScannerStatus('Barcode berhasil di-scan!', 'success');
            
            const target = window.SCANNER_TARGET_FIELD || SCANNER_TARGET_FIELD;
            const next = window.SCANNER_NEXT_FIELD || SCANNER_NEXT_FIELD;

            // Add slight delay for better UX
            setTimeout(() => {
                stopScanner();
                $('#' + target).val(decodedText.trim()).trigger('input');
                $('#scanModal').modal('hide');
                
                if (next && $('#' + next).length) {
                    $('#' + next).focus();
                }
            }, 500);
        }

        function onScanFailure(error) {
            // Silent failure - don't show every scan attempt error
            // console.log('Scan attempt failed:', error);
        }

        async function switchCamera() {
            if (availableCameras.length < 2) {
                showScannerStatus('Hanya 1 kamera tersedia', 'warning');
                return;
            }

            try {
                showScannerStatus('Berganti kamera...', 'info');
                await stopScanner();
                
                // Find next camera
                const currentIndex = availableCameras.findIndex(cam => cam.id === currentCameraId);
                const nextIndex = (currentIndex + 1) % availableCameras.length;
                currentCameraId = availableCameras[nextIndex].id;
                
                await startCamera(currentCameraId);
                showScannerStatus(`Kamera ${nextIndex + 1} aktif`, 'success');
                
            } catch (error) {
                handleScannerError(error);
            }
        }

        function resetScanner() {
            stopScanner().then(() => {
                setTimeout(() => initializeScanner(), 500);
            });
        }

        function processManualBarcode() {
            const barcode = $('#manualBarcode').val().trim();
            if (barcode) {
                stopScanner();
                const target = window.SCANNER_TARGET_FIELD || SCANNER_TARGET_FIELD;
                const next = window.SCANNER_NEXT_FIELD || SCANNER_NEXT_FIELD;
                $('#' + target).val(barcode).trigger('input');
                $('#scanModal').modal('hide');
                
                if (next && $('#' + next).length) {
                    $('#' + next).focus();
                }
            } else {
                showScannerStatus('Masukkan kode barcode', 'warning');
            }
        }

        function handleManualInput(event) {
            if (event.key === 'Enter') {
                processManualBarcode();
            }
        }

        function handleScannerError(error) {
            console.error('Scanner error:', error);
            
            let errorMessage = 'Error tidak diketahui';
            const errStr = (error && error.message ? error.message : String(error)).toLowerCase();
            
            if (errStr.includes('notallowederror') || errStr.includes('permission denied')) {
                errorMessage = 'Izin kamera ditolak. Silakan berikan izin kamera di browser Anda.';
            } else if (errStr.includes('notfounderror') || errStr.includes('tidak ada kamera')) {
                errorMessage = 'Tidak ada perangkat kamera yang terdeteksi.';
            } else if (errStr.includes('notreadableerror') || errStr.includes('could not start video source')) {
                errorMessage = 'Kamera sedang digunakan oleh aplikasi lain atau tidak dapat diakses.';
            } else if (window.isSecureContext === false) {
                errorMessage = 'Kamera diblokir browser karena halaman dibuka tanpa HTTPS / bukan localhost.';
            } else {
                errorMessage = `Gagal mengakses kamera: ${error.message || error}`;
            }
            
            showScannerStatus(errorMessage, 'error');
            $('#manualBarcode').focus();
        }

        function showScannerStatus(message, type = 'info') {
            let statusElement = $('#scanner-status');
            if (statusElement.length === 0) {
                $('.scanner-controls').after('<div id="scanner-status" class="text-center"></div>');
                statusElement = $('#scanner-status');
            }
            
            statusElement.removeClass('scanner-success scanner-error scanner-warning text-info');
            
            switch(type) {
                case 'success':
                    statusElement.addClass('scanner-success');
                    break;
                case 'error':
                    statusElement.addClass('scanner-error');
                    break;
                case 'warning':
                    statusElement.addClass('scanner-warning');
                    break;
                default:
                    statusElement.addClass('text-info');
            }
            
            statusElement.html(`<i class="bi bi-${getStatusIcon(type)}"></i> ${message}`);
        }

        function getStatusIcon(type) {
            switch(type) {
                case 'success': return 'check-circle';
                case 'error': return 'exclamation-triangle';
                case 'warning': return 'exclamation-triangle';
                default: return 'info-circle';
            }
        }

        function updateCameraButton() {
            const btn = $('#switchCameraBtn');
            if (availableCameras.length > 1) {
                btn.show();
            } else {
                btn.hide();
            }
        }

        // Handle page visibility changes (pause scanner when tab not active)
        document.addEventListener('visibilitychange', function() {
            if (document.hidden) {
                // Tab is hidden - pause scanner
                if (isScanning) {
                    stopScanner();
                }
            } else if ($('#scanModal').hasClass('show')) {
                // Tab is visible and scanner modal is open - restart scanner
                setTimeout(() => initializeScanner(), 1000);
            }
        });
        </script>
        <?php
    }
    
    /**
     * Render scan button
     */
    public function renderScanButton($targetField = 'kode_barang', $nextField = 'nama_barang', $buttonClass = 'btn-outline-success') {
        ?>
        <button class="btn <?= $buttonClass ?>" type="button" 
                data-bs-toggle="modal" data-bs-target="#scanModal" 
                title="Scan Barcode"
                onclick="setScannerTarget('<?= $targetField ?>', '<?= $nextField ?>')">
            <i class="bi bi-upc-scan"></i>
        </button>
        
        <script>
        function setScannerTarget(targetField, nextField) {
            // Set scanner target fields
            window.SCANNER_TARGET_FIELD = targetField;
            window.SCANNER_NEXT_FIELD = nextField;
        }
        </script>
        <?php
    }
}
?>