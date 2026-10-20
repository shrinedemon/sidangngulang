# apply_two_page_per_item.py
import re

content = r'''\subsubsection{Antarmuka Kasir Mode Mobile (Responsif Smartphone)}

Selain dioperasikan melalui perangkat komputer meja (\textit{desktop}) atau laptop pada meja kasir utama, sistem informasi \textit{Point of Sales} (POS) Koperasi SMAN 2 Bandar Lampung dirancang secara adaptif dan responsif untuk diakses melalui perangkat bergerak (\textit{smartphone}) dengan memanfaatkan arsitektur \textit{Progressive Web App} (PWA). Optimalisasi tampilan ponsel ini secara khusus difokuskan pada peran kasir guna memberikan mobilitas tinggi bagi staf koperasi dalam melayani transaksi siswa saat jam istirahat sekolah yang padat, memfasilitasi pelayanan kasir keliling di area kantin dan koperasi, serta memanfaatkan kamera gawai secara langsung sebagai pemindai kode batang (\textit{barcode scanner}) tanpa memerlukan perangkat keras pemindai USB eksternal.

Seluruh antarmuka kasir versi ponsel dibangun dengan mengadopsi prinsip desain yang ramah sentuhan (\textit{touch-friendly interface}), di antaranya: penetapan ukuran target sentuh (\textit{touch target size}) minimal 48 piksel pada kolom input dan tombol aksi guna mencegah kesalahan ketuk (\textit{misclick}), pemanfaatan kueri media CSS (\textit{media queries}) untuk menata ulang tata letak antarmuka agar proporsional pada layar ponsel berorientasi potret (rentang resolusi 360px hingga 480px), serta penyematan bilah navigasi bawah tetap (\textit{Fixed Mobile Bottom Navigation}) yang mempermudah kasir mengoperasikan sistem dengan satu tangan (\textit{one-handed operation}).

Guna menyajikan dokumentasi implementasi sistem yang rapi, terstruktur, dan mudah dipahami, setiap komponen antarmuka kasir mobile disajikan secara berpasangan dalam alur yang konsisten: halaman pertama menyajikan deskripsi antarmuka pengguna (\textit{User Interface}) beserta tangkapan layarnya (\textit{screenshot}), diikuti halaman kedua yang memaparkan penjelasan arsitektur logika program beserta cuplikan kode implementasi teknisnya. Rincian implementasi antarmuka kasir mode ponsel dijabarkan melalui enam modul utama berikut:

\clearpage
\noindent \textbf{1. Halaman Login Kasir (Tampilan Mobile)}

Halaman \textit{Login Kasir} pada tampilan ponsel cerdas dirancang untuk memfasilitasi proses autentikasi pengguna secara cepat dan ergonomis melalui layar sentuh, sebagaimana disajikan pada Gambar \ref{fig:kasir_hp_login}. Tampilan ini mengadaptasi tata letak formulir desktop menjadi kartu adaptif (\textit{fluid responsive card}) yang memenuhi lebar layar peramban seluler dengan batas tepi (\textit{margin}) yang ramping dan proporsional. Kartu login memuat logo toko, nama sistem SMANDAMART, dan penanda versi sistem (v2.0). Formulir autentikasi terdiri atas kolom isian \textit{Username} dengan ikon pengguna dan kolom \textit{Password} yang dilengkapi tombol pengalih visibilitas kata sandi (ikon mata) di sisi kanan kolom input. Di bawahnya, tersedia teks petunjuk aksesibilitas ``Tekan Enter untuk login cepat'', tombol masuk (\textit{Login}) berukuran penuh (\textit{full-width}) yang mudah ditekan dengan ibu jari, serta teks bantuan penggunaan akun dari admin dan catatan kaki hak cipta pengembang.

\begin{figure}[H]
    \centering
    \fbox{\includegraphics[height=6.5cm, keepaspectratio]{figure/sshp1.jpeg}}
    \caption{Halaman Login Kasir (Tampilan Mobile)}
    \label{fig:kasir_hp_login}
\end{figure}

\clearpage
Secara teknis, implementasi halaman login mobile pada berkas \texttt{modules/auth/login.php} menggabungkan penataan lembar gaya CSS responsif dengan lapisan perlindungan keamanan tingkat peladen. Pada peramban seluler, ukuran huruf pada kontrol input dikunci minimal 16 piksel guna mencegah peramban (seperti Google Chrome Android dan Safari iOS) melakukan perbesaran layar otomatis (\textit{auto-zoom}) saat kolom disentuh. Selain itu, skrip backend mengintegrasikan pemeriksaan perlindungan serangan \textit{brute force} berbasis alamat IP pengguna melalui metode \texttt{Auth::isBruteForce()}, verifikasi token keamanan CSRF, sanitasi data masukan, serta regenerasi nomor sesi untuk mencegah ancaman pembajakan sesi (\textit{session hijacking}). Implementasi kode penataan responsif dan struktur formulir autentikasi halaman login tersebut disajikan pada Kode berikut.

\begin{lstlisting}[language=HTML, caption={Implementasi Form Autentikasi dan CSS Responsif Halaman Login Mobile}]
<!-- File: modules/auth/login.php - Pengaturan Gaya Responsif Mobile -->
<style>
.login-card {
    background: white;
    border-radius: 15px;
    box-shadow: 0 10px 30px rgba(0,0,0,0.2);
}
.password-input-group { position: relative; }
.password-toggle {
    position: absolute; right: 10px; top: 50%;
    transform: translateY(-50%); background: none;
    border: none; color: #6c757d; cursor: pointer; z-index: 5;
}
.form-control-lg {
    padding-right: 45px; /* Ruang untuk tombol toggle mata */
    font-size: 16px !important; /* Mencegah auto-zoom ponsel */
}
</style>

<!-- Struktur Formulir Autentikasi Mobile dengan CSRF dan Toggle Password -->
<form method="POST" action="" id="loginForm">
    <input type="hidden" name="csrf_token" value="<?= Security::generateCSRFToken() ?>">
    <div class="mb-3">
        <label for="username" class="form-label"><i class="bi bi-person"></i> Username</label>
        <input type="text" class="form-control form-control-lg" id="username" name="username" 
               value="<?= htmlspecialchars($_POST['username'] ?? '') ?>" required autofocus autocomplete="username">
    </div>
    <div class="mb-4">
        <label for="password" class="form-label"><i class="bi bi-lock"></i> Password</label>
        <div class="password-input-group">
            <input type="password" class="form-control form-control-lg" 
                   id="password" name="password" required autocomplete="current-password">
            <button type="button" class="password-toggle" id="togglePassword">
                <i class="bi bi-eye" id="toggleIcon"></i>
            </button>
        </div>
        <div class="form-text">Tekan Enter untuk login cepat</div>
    </div>
    <button type="submit" class="btn btn-primary btn-lg w-100 py-2 mb-3">
        <i class="bi bi-box-arrow-in-right"></i> Login
    </button>
</form>
\end{lstlisting}

\clearpage
\noindent \textbf{2. Halaman Dashboard Kasir (Tampilan Mobile)}

Halaman \textit{Dashboard Kasir} versi ponsel cerdas menyajikan pusat kendali operasional kasir dalam format tata letak kolom vertikal tunggal (\textit{single-column layout}) yang ringkas dan bebas dari pergeseran horizontal (\textit{zero horizontal scrolling}), sebagaimana diperlihatkan pada Gambar \ref{fig:kasir_hp_dashboard}. Bagian atas halaman memuat kartu selamat datang personal (\textit{welcome card}) berlatar belakang gradien hijau lembut dengan ilustrasi avatar kasir, mikro-animasi ikon melayang (hati, bintang, keranjang), serta sapaan nama dinamis sesuai akun yang sedang aktif (``Hai, kasir coba!''). Kartu ini juga menampilkan kutipan motivasi kerja harian yang diacak secara otomatis oleh sistem untuk memelihara semangat pelayanan prima staf koperasi.

Tepat di bawah kartu sapaan, sistem menyajikan panel aksi cepat (\textit{Quick Actions Grid}) yang dirancang dengan susunan grid bertumpuk yang seimbang: tombol ``Beranda'' berukuran lebar (\textit{col-8}) berwarna biru, tombol ``Riwayat'' (\textit{col-6}) bergradien ungu untuk mengakses catatan penjualan, serta tombol ``Transaksi Baru'' (\textit{col-6}) bergradien oranye untuk langsung membuka modul kasir penjualan. Selain itu, pada bagian dasar layar tersemat bilah navigasi bawah tetap (\textit{Mobile Bottom Navigation Bar}) berwarna biru tua yang memuat empat menu sentuh utama: Beranda, Kasir, Riwayat, dan Logout.

\begin{figure}[H]
    \centering
    \fbox{\includegraphics[height=6.5cm, keepaspectratio]{figure/sshp2.jpeg}}
    \caption{Halaman Dashboard Kasir (Tampilan Mobile)}
    \label{fig:kasir_hp_dashboard}
\end{figure}

\clearpage
Implementasi halaman dasbor kasir mobile pada berkas \texttt{modules/dashboard/kasir\_dashboard.php} mengintegrasikan mekanisme pengacakan kutipan motivasi menggunakan fungsi bawaan PHP \texttt{array\_rand()} dari larik kutipan \texttt{\$quotes}, serta memvalidasi hak akses otorisasi agar hanya pengguna dengan peran kasir dan admin yang dapat mengakses antarmuka ini. Di sisi peramban, tampilan dihubungkan dengan bilah navigasi bawah ponsel pada berkas \texttt{templates/header.php} yang dikunci di posisi dasar viewport menggunakan kelas Bootstrap \texttt{fixed-bottom}. Struktur tata letak grid tombol aksi cepat dan integrasi navigasi bawah ponsel disajikan pada Kode berikut.

\begin{lstlisting}[language=PHP, caption={Logika PHP dan Grid Tombol Aksi Cepat Dasbor Kasir Mobile}]
// File: modules/dashboard/kasir_dashboard.php - Quote Acak & Grid Tombol Aksi
$quotes = [
    "Ketelitian dan senyuman ramah Anda sangat berarti bagi seluruh warga sekolah. Terima kasih atas dedikasi yang luar biasa!",
    "Terima kasih atas kesabaran dan keramahan yang selalu Anda tunjukkan, bahkan di saat jam-jam paling ramai sekalipun.",
    "Ketelitian Anda dalam bertransaksi adalah fondasi kepercayaan warga sekolah terhadap SMANDAMART. Kerja yang sangat bagus!",
    "Terima kasih telah menjadi ujung tombak SMANDAMART yang andal. Setiap interaksi dengan pembeli adalah citra kita bersama!"
];
$randomQuote = $quotes[array_rand($quotes)];

// Include Header & Navigasi Mobile Bawah
include __DIR__ . '/../../templates/header.php';
?>

<!-- Struktur Grid Aksi Cepat Dasbor Kasir Mobile -->
<div class="container-fluid py-3 mb-5 mb-lg-0">
    <div class="welcome-section text-center position-relative">
        <div class="user-avatar floating"><i class="bi bi-person-fill"></i></div>
        <h3 class="sparkle-text">Hai, <?= $_SESSION['nama_user'] ?>!</h3>
        <p class="mb-3 welcome-message"><?= $randomQuote ?></p>
    </div>

    <!-- Quick Actions Grid (3 Tombol Seimbang) -->
    <div class="row g-3 mb-4 justify-content-center">
        <div class="col-8">
            <a href="../../index.php" class="quick-action-btn">
                <i class="bi bi-cart-plus"></i>
                <span>Beranda</span><small class="opacity-75">Beranda</small>
            </a>
        </div>
        <div class="col-6">
            <a href="../penjualan/history.php" class="quick-action-btn" style="background: linear-gradient(135deg, #9370db, #8a2be2);">
                <i class="bi bi-clock-history"></i>
                <span>Riwayat</span><small class="opacity-75">Lihat history</small>
            </a>
        </div>
        <div class="col-6">
            <a href="../penjualan/kasir.php" class="quick-action-btn" style="background: linear-gradient(135deg, #ffa500, #ff8c00);">
                <i class="bi bi-house"></i>
                <span>Transaksi Baru</span><small class="opacity-75">Buat penjualan</small>
            </a>
        </div>
    </div>
</div>
\end{lstlisting}

\clearpage
\noindent \textbf{3. Halaman Transaksi Penjualan - Mode Kasir (Tampilan Mobile)}

Halaman \textit{Transaksi Penjualan - Mode Kasir} pada perangkat bergerak (Gambar \ref{fig:kasir_hp_transaksi}) merupakan modul operasional inti tempat kasir melayani transaksi siswa secara langsung. Pada bagian atas layar, antarmuka dibekali bilah navigasi lekat (\textit{sticky navbar}) berwarna biru yang menyajikan informasi agregasi penjualan hari berjalan secara \textit{real-time} (``Hari Ini: 0 Transaksi | Rp 0''), ikon lencana keranjang belanja dengan indikator kuantitas item, serta tombol kembali ke menu utama.

Di bawah bilah navigasi, terdapat kartu ``Cari Barang'' yang mengintegrasikan tombol pemindai kode batang kamera ponsel di sisi kiri kolom pencarian, kotak input teks dengan penampung teks (\textit{placeholder}) ``Scan barcode atau ketik nama barang...'', serta tombol bersimbol silang untuk mereset kata kunci pencarian seketika. Pada bagian bawah panel pencarian, terdapat kartu ``Keranjang Belanja'' yang menampilkan status kosong (\textit{empty cart state}) dengan ikon keranjang belanja besar dan teks ``Keranjang kosong'' saat belum ada produk yang dipilih oleh kasir.

\begin{figure}[H]
    \centering
    \fbox{\includegraphics[height=6.5cm, keepaspectratio]{figure/sshp3.jpeg}}
    \caption{Halaman Transaksi Penjualan - Mode Kasir (Tampilan Mobile)}
    \label{fig:kasir_hp_transaksi}
\end{figure}

\clearpage
Secara programatis, berkas \texttt{modules/penjualan/kasir.php} mengonfigurasi parameter aplikasi web progresif (PWA) melalui penanda meta \texttt{theme-color}, \texttt{apple-mobile-web-app-capable}, serta tautan berkas \texttt{manifest.json}. Halaman ini memuat pustaka pemindai kode batang \texttt{html5-qrcode} dan memanggil komponen kelas \texttt{HPBarcodeScanner} untuk menyematkan tombol pemindai kamera langsung ke dalam kelompok masukan pencarian barang. Pengambilan data barang memvalidasi ketersediaan stok fisik di pangkalan data secara dinamis. Struktur kode implementasi modul transaksi kasir mobile tersebut disajikan pada Kode berikut.

\begin{lstlisting}[language=HTML, caption={Implementasi Bilah Status dan Pencarian Transaksi Kasir Mobile}]
<!-- File: modules/penjualan/kasir.php - Bilah Status dan Input Scanner Kamera -->
<nav class="navbar navbar-dark bg-primary sticky-top">
    <div class="container-fluid d-flex justify-content-between align-items-center">
        <a class="navbar-brand fw-bold" href="<?= BASE_URL ?>index.php">
            <i class="fas fa-cash-register"></i> <span>Kasir <?= SITE_NAME ?></span>
        </a>
        <div class="navbar-nav mx-auto d-flex flex-row align-items-center">
            <div class="text-white text-center">
                <small class="d-block" style="font-size: 0.75rem; opacity: 0.9;">
                    <i class="fas fa-calendar-day me-1"></i>Hari Ini
                </small>
                <div class="d-flex gap-3 align-items-center">
                    <span class="badge bg-success"><span id="totalTransaksiHariIni">0</span> Transaksi</span>
                    <span class="fw-bold ms-2">Rp <span id="totalPenjualanHariIni">0</span></span>
                </div>
            </div>
        </div>
        <div class="navbar-nav ms-auto d-flex flex-row align-items-center">
            <div class="position-relative me-3">
                <i class="fas fa-shopping-cart text-white fs-5"></i>
                <span class="cart-badge" id="cartBadge">0</span>
            </div>
            <a href="<?= BASE_URL ?>index.php" class="btn btn-outline-light btn-sm">
                <i class="fas fa-arrow-left"></i>
            </a>
        </div>
    </div>
</nav>

<!-- Kontainer Pencarian Barang Terintegrasi Scanner Barcode Kamera -->
<div class="input-group mb-3 mt-3">
    <?php $barcodeScanner->renderScanButton('searchBarang', 'scanCompleteTrigger', 'btn-outline-primary'); ?>
    <input type="text" class="form-control search-input" id="searchBarang" 
           placeholder="Scan barcode atau ketik nama barang..." autocomplete="off">
    <button class="btn btn-outline-secondary" type="button" onclick="clearSearch()">
        <i class="fas fa-times"></i>
    </button>
</div>
\end{lstlisting}

\clearpage
\noindent \textbf{4. Modal Pemindai Barcode Kamera Ponsel (Tampilan Mobile)}

Fitur \textit{Modal Pemindai Barcode Kamera Ponsel} (Gambar \ref{fig:kasir_hp_scanner}) merupakan kapabilitas unggulan PWA yang mengonversi kamera bawaan ponsel pintar kasir menjadi pemindai kode batang optik waktu nyata tanpa memerlukan alat pemindai fisik eksternal. Saat kasir mengetuk tombol pemindai pada kolom pencarian barang, jendela dialog sembulan (\textit{modal dialog}) bertajuk ``Scan Barcode Produk'' akan langsung ditampilkan di layar ponsel. 

Jendela modal ini memuat area penampil video kamera (\textit{viewfinder}) dengan kotak panduan bidik berwarna biru (\textit{scan frame}) dan garis pemindai bergerak, disertai teks petunjuk ``Arahkan kamera ke barcode''. Di bawah bidang pemindaian, tersedia dua tombol kontrol kamera: tombol ``Ganti Kamera'' untuk membalik sensor antara kamera belakang dan depan, serta tombol ``Mulai Ulang'' untuk merefresh proses pemindaian apabila fokus kamera terhenti. Sistem juga menyajikan panel informasi pencahayaan, kolom masukan alternatif bertuliskan ``Atau input barcode manual'' yang dilengkapi tombol ``Input'', serta tombol ``Tutup Scanner'' di bagian bawah dialog.

\begin{figure}[H]
    \centering
    \fbox{\includegraphics[height=6.5cm, keepaspectratio]{figure/sshp4.jpeg}}
    \caption{Modal Pemindai Barcode Kamera Ponsel (Tampilan Mobile)}
    \label{fig:kasir_hp_scanner}
\end{figure}

\clearpage
Secara teknis, antarmuka modal ini dibangun oleh kelas objek \texttt{HPBarcodeScanner} pada berkas \texttt{modules/barcode/hpbarcode.php} melalui metode \texttt{renderScannerModal()}. Pemindaian video ditangani oleh pustaka JavaScript \texttt{Html5Qrcode} yang mengunci orientasi lensa pada kamera belakang gawai (\texttt{facingMode: "environment"}). Saat kode batang berhasil dikenali di dalam kotak bidik, sistem mengeksekusi fungsi umpan balik suara bip, menutup modal secara otomatis, dan segera menginput nomor barcode ke keranjang transaksi penjualan. Potongan kode struktur modal scanner kamera tersebut disajikan pada Kode berikut.

\begin{lstlisting}[language=HTML, caption={Implementasi Modal Pemindai Barcode Kamera Ponsel pada hpbarcode.php}]
<!-- File: modules/barcode/hpbarcode.php - Struktur Modal Scanner Kamera -->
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
                    <div id="scan-frame"><div class="scan-line"></div></div>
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
\end{lstlisting}

\clearpage
\noindent \textbf{5. Halaman Riwayat Penjualan Kasir - History Transaksi Hari Ini (Tampilan Mobile)}

Halaman \textit{History Transaksi Kasir} pada tampilan peranti bergerak (Gambar \ref{fig:kasir_hp_history}) difungsikan untuk melacak rekam jejak nota transaksi yang telah diselesaikan oleh kasir bersangkutan. Sesuai dengan pembatasan hak akses berbasis peran (\textit{Role-Based Access Control} / RBAC), judul halaman secara dinamis menampilkan ``History Transaksi - Hari Ini'' dengan lencana peringatan berwarna oranye bertuliskan ``Mode Kasir: Hanya Transaksi Hari Ini''. Pembatasan ini diterapkan untuk mencegah kasir melihat riwayat transaksi di luar tanggal dinas aktifnya.

Untuk menjaga tampilan layar ponsel tetap bersih dan nyaman dibaca, halaman ini menyertakan tombol sakelar responsif bertuliskan ``Tampilkan Filter'' (\textit{filter mobile toggle}) yang menyembunyikan parameter formulir filter tanggal yang rumit. Di bawah panel filter, antarmuka menyajikan panel ``Daftar Transaksi (0 Transaksi)'' dengan tata letak kartu responsif (\textit{responsive card layout}) yang mengadaptasi tabel data desktop menjadi kartu transaksi bertumpuk ramah layar sentuh, lengkap dengan penanganan status kosong (\textit{empty state}) saat kasir belum memproses penjualan pada hari tersebut.

\begin{figure}[H]
    \centering
    \fbox{\includegraphics[height=6.5cm, keepaspectratio]{figure/sshp5.jpeg}}
    \caption{Halaman History Transaksi - Hari Ini (Tampilan Mobile)}
    \label{fig:kasir_hp_history}
\end{figure}

\clearpage
Secara teknis, logika pembatasan riwayat transaksi kasir diimplementasikan pada berkas \texttt{modules/penjualan/history.php}. Ketika variabel sesi mendeteksi peran pengguna bernilai \texttt{'kasir'}, sistem secara otomatis mengunci parameter tanggal pada tanggal hari ini (\texttt{\$start\_date = \$today; \$end\_date = \$today;}) dan menonaktifkan kontrol masukan tanggal. Kueri SQL PDO dipersiapkan dengan parameter penyaringan \texttt{WHERE DATE(p.tanggal\_penjualan) BETWEEN ? AND ? AND p.id\_user = ?} sehingga kasir hanya dapat mengakses data transaksinya sendiri. Struktur kode penyaringan dan kendali antarmuka mobile tersebut disajikan pada Kode berikut.

\begin{lstlisting}[language=PHP, caption={Pembatasan Hak Akses Kasir dan Logika Kueri History Transaksi Hari Ini}]
// File: modules/penjualan/history.php - Pembatasan Hak Akses Kasir & Kueri SQL
$current_user_id = $_SESSION['user_id'] ?? 0;
$user_level = $_SESSION['level'] ?? '';
$today = date('Y-m-d');

// Kasir: Kunci filter hanya pada transaksi hari ini milik sendiri
if ($user_level == 'kasir') {
    $start_date = $today;
    $end_date = $today;
    $disable_date_filter = true;
    $disable_kasir_filter = true;
}

// Kueri SQL Aman (Prepared Statement) Khusus Hak Akses Kasir
$query = "SELECT p.*, u.nama_user, m.nama_metode 
          FROM penjualan p 
          LEFT JOIN user u ON p.id_user = u.id_user 
          LEFT JOIN metode_bayar m ON p.id_metode_bayar = m.id_metode 
          WHERE DATE(p.tanggal_penjualan) BETWEEN ? AND ?";
$params = [$start_date, $end_date];

if ($user_level == 'kasir') {
    $query .= " AND p.id_user = ?";
    $params[] = $current_user_id; // Isolasi data hanya milik kasir yang login
}
$query .= " ORDER BY p.tanggal_penjualan DESC";
\end{lstlisting}

\clearpage
\noindent \textbf{6. Dialog Konfirmasi Logout Kasir (Tampilan Mobile)}

Antarmuka \textit{Dialog Konfirmasi Logout Kasir} pada tampilan peranti bergerak diwujudkan melalui mekanisme dialog sembulan konfirmasi bawaan peramban seluler (\textit{native browser alert dialog}), sebagaimana ditampilkan pada Gambar \ref{fig:kasir_hp_logout}. Dialog ini dipicu ketika kasir menyentuh tombol keluar (ikon daya \textit{power}) yang terletak pada bilah navigasi bawah ponsel (\textit{Mobile Bottom Navigation}). Sistem peramban seluler segera memunculkan dialog sembulan modal dengan pesan konfirmasi: ``warung.rajanet.net menyatakan: Apakah Anda yakin ingin keluar dari sistem?''.

Hadirnya dialog konfirmasi ini berfungsi sebagai mekanisme pengaman ganda (\textit{double guard confirmation}) guna mencegah risiko kasir keluar dari sesi kerja secara tidak sengaja (\textit{accidental touch}) saat perangkat ponsel sedang digenggam atau bergerak di kantin. Dialog menyediakan dua tombol tindakan yang tegas: tombol ``Batal'' untuk membatalkan proses keluar dan kembali ke halaman operasional, serta tombol ``Oke'' untuk menyetujui pemutusan sesi.

\begin{figure}[H]
    \centering
    \fbox{\includegraphics[height=6.5cm, keepaspectratio]{figure/sshp6.jpeg}}
    \caption{Dialog Konfirmasi Logout Kasir (Tampilan Mobile)}
    \label{fig:kasir_hp_logout}
\end{figure}

\clearpage
Secara teknis, pemanggilan dialog konfirmasi ini disematkan langsung pada elemen navigasi bawah berkas \texttt{templates/header.php} menggunakan atribut penangan peristiwa peramban \texttt{onclick="return confirm('Apakah Anda yakin ingin keluar dari sistem?');"}. Apabila kasir menekan tombol ``Oke'', peramban akan meneruskan permintaan HTTP ke pengendali \texttt{modules/auth/logout.php}. Skrip tersebut mula-mula merekam aktivitas keluarnya kasir ke dalam tabel audit sistem melalui \texttt{Functions::logActivity()}, kemudian memanggil metode \texttt{Auth::logout()} untuk menghancurkan seluruh data sesi di memori peladen, dan terakhir mengalihkan tampilan kembali ke halaman login utama. Kode pemicu konfirmasi navigasi dan skrip pemrosesan \textit{logout} disajikan pada Kode berikut.

\begin{lstlisting}[language=PHP, caption={Pemicu Konfirmasi Logout pada Navigasi Mobile dan Penanganan Sesi}]
<!-- File: templates/header.php - Bilah Navigasi Bawah Ponsel dengan Konfirmasi -->
<?php if ($is_kasir): ?>
<nav class="navbar navbar-dark bg-primary fixed-bottom d-lg-none mobile-nav">
    <div class="container-fluid d-flex justify-content-around">
        <a class="nav-link text-center" href="<?= BASE_URL ?>index.php"><i class="bi bi-house d-block"></i><small>Beranda</small></a>
        <a class="nav-link text-center" href="<?= BASE_URL ?>modules/penjualan/kasir.php"><i class="bi bi-cart d-block"></i><small>Kasir</small></a>
        <a class="nav-link text-center" href="<?= BASE_URL ?>modules/penjualan/history.php"><i class="bi bi-clock-history d-block"></i><small>Riwayat</small></a>
        <a class="nav-link text-center" href="<?= BASE_URL ?>modules/auth/logout.php" 
           onclick="return confirm('Apakah Anda yakin ingin keluar dari sistem?');">
            <i class="bi bi-power d-block"></i><small>Logout</small>
        </a>
    </div>
</nav>
<?php endif; ?>

<?php
// File: modules/auth/logout.php - Pencatatan Audit Log & Pembersihan Sesi
if (session_status() === PHP_SESSION_NONE) { session_start(); }
require_once __DIR__ . '/../../config/constants.php';
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/functions.php';

// 1. Audit Trail: Catat aktivitas keluar kasir
if (isset($_SESSION['nama_user'])) {
    Functions::logActivity('Logout dari sistem', 'logout', 'auth');
}

// 2. Penghancuran Sesi dan Pembersihan Memori
$auth = new Auth();
$auth->logout();

// 3. Pengalihan Aman ke Halaman Login
Functions::redirect(BASE_URL . 'modules/auth/login.php');
exit();
?>
\end{lstlisting}
'''

with open(r'chapters/chapter-4.tex', 'r', encoding='utf-8') as f:
    lines = f.readlines()

start_idx = None
end_idx = None

for i, line in enumerate(lines):
    if r'\subsubsection{Antarmuka Kasir Mode Mobile (Responsif Smartphone)}' in line and start_idx is None:
        start_idx = i
    if r'\subsubsection{Implementasi Arsitektur \textit{Progressive Web App} (PWA)}' in line:
        end_idx = i
        break

print(f'Replacing lines {start_idx+1} to {end_idx}')
new_lines = lines[:start_idx] + [content + '\n\n'] + lines[end_idx:]

with open(r'chapters/chapter-4.tex', 'w', encoding='utf-8') as f:
    f.writelines(new_lines)

print('Success! Total lines in chapter-4.tex:', len(new_lines))
