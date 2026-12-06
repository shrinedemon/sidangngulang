# BUKU SAKU & PANDUAN PEMBELAJARAN SINTAKS KODING PROYEK WARUNG
## SMANDAMART POS PROGRESSIVE WEB APP (PWA) — KOPERASI SMAN 2 BANDAR LAMPUNG
**Penyusun:** Muhammad Daffa Rafif Wibowo (122140036) | **Program Studi:** Teknik Informatika ITERA
**Fokus Dokumen:** Hafalan Cepat Sintaks Beserta Contoh 1 Baris Nyata untuk Seluruh 56 Kode Implementasi Bab IV (`Kode 4.1`–`4.56`) & Pembaruan *Cutover Pure SQL* (`warung no offline`) + Kotak Detail Bedah 54 Sintaks untuk Sidang Skripsi.

---

# BAGIAN 1: FORMULA HAFALAN KILAT PERBANDINGAN SINTAKS BESERTA CONTOH KODE NYATA
> **Panduan Belajar:** Setiap simbol dilengkapi 1 baris kode nyata dari seluruh **56 Daftar Kode Bab IV Implementasi** (`Kode 4.1` s.d. `Kode 4.56`) serta pembaruan versi final *Cutover* (`warung no offline`), lengkap dengan uraian rinci cara kerja sintaks dan fungsi aplikasi yang dihasilkannya. Pada akhir Bagian 1 tersedia tabel **Indeks Pelacakan 56 Kode Implementasi Bab IV** untuk pencarian cepat saat sidang.

### KELOMPOK 01: OPERATOR SAMA DENGAN & PEMBANDING
- **`= (Satu Sama Dengan)`** : Untuk MENGISI / MENUGASKAN nilai ke dalam variabel (*Assignment*). Contoh umum: `$total = 50000;`
  - *Contoh Nyata (`Kode 4.1`):* `$filter_tanggal = $_GET['tanggal'] ?? '';`
  - *Menjadi Fungsi Apa:* Simbol `=` mengisi variabel `$filter_tanggal` dengan masukan query URL dari tombol cari; bila kosong otomatis berisi string kosong agar halaman Log Login Admin langsung dapat menyaring riwayat berdasarkan tanggal pilihan.
  - *Contoh Nyata (`Kode 4.29`):* `$today = date('Y-m-d');`
  - *Menjadi Fungsi Apa:* Menugaskan tanggal peladen saat ini berformat tahun-bulan-tanggal ke variabel `$today` sebagai batas harian mutlak ketika kasir membuka daftar riwayat transaksi penjualan.
  - *Contoh Nyata (`Kode 4.37`):* `$harga_pokok = str_replace(['Rp', '.', ' ', ','], '', $_POST['harga_pokok'] ?? 'Rp 0');`
  - *Menjadi Fungsi Apa:* Menyimpan hasil pembersihan input form tambah barang gudang (membuang teks `Rp`, titik, koma, dan spasi) ke `$harga_pokok` agar siap diubah ke tipe desimal sebelum masuk basis data.
- **`== (Dua Sama Dengan)`** : Untuk MEMBANDINGKAN NILAI SAJA tanpa peduli tipe datanya (*Loose Equality*). Contoh: `'5' == 5` bernilai TRUE karena PHP otomatis mengonversi string ke integer.
  - *Contoh Nyata (`Kode 4.1`):* `if (isset($_GET['export']) && $_GET['export'] == 'csv') {`
  - *Menjadi Fungsi Apa:* Memeriksa apakah nilai parameter URL `export` sama dengan teks `'csv'` guna memicu fungsi pengunduhan laporan audit log login admin menjadi berkas spreadsheet `.csv`.
  - *Contoh Nyata (`Kode 4.7`):* `if ($id_barang == 0) {`
  - *Menjadi Fungsi Apa:* Mengecek apakah ID barang bernilai nol (termasuk `'0'` dari form AJAX), yang langsung melempar pesan gagal agar penyesuaian stok admin tidak berjalan pada produk kosong.
  - *Contoh Nyata (`Kode 4.39`):* `if ($id_barang == 0) {`
  - *Menjadi Fungsi Apa:* Melakukan validasi serupa pada modul penyesuaian stok gudang untuk memastikan staf benar-benar memilih referensi produk sebelum transaksi pemutakhiran stok dimulai.
  - *Contoh Nyata (`Kode 4.50`):* `if ($_SESSION['level'] == 'kasir') { $start_date = $today; $end_date = $today; }`
  - *Menjadi Fungsi Apa:* Membandingkan peran sesi yang sedang login terhadap teks `'kasir'`; jika benar, sistem memaksa tanggal awal dan akhir riwayat transaksi kasir mobile terkunci hanya pada hari ini.
- **`=== (Tiga Sama Dengan)`** : Untuk MEMBANDINGKAN NILAI DAN TIPE DATA SEKALIGUS secara mutlak (*Strict Equality*). Wajib dipakai untuk cek rute aksi dan status sesi agar tidak tembus *type juggling*.
  - *Contoh Nyata (`Kode 4.5`):* `if (isset($_GET['ajax']) && $_GET['ajax'] === 'autocomplete') {`
  - *Menjadi Fungsi Apa:* Mengunci rute endpoint pencarian barang agar hanya mengeksekusi keluaran saran cepat JSON ketika parameter HTTP tepat bertipe string `'autocomplete'`.
  - *Contoh Nyata (`Kode 4.8`):* `if ($action === 'add') {`
  - *Menjadi Fungsi Apa:* Menyeleksi cabang logika penambahan mitra pemilik barang titipan admin hanya jika nilai dan tipe data `$action` persis string `'add'`.
  - *Contoh Nyata (`Kode 4.33`):* `if (session_status() === PHP_SESSION_NONE) {`
  - *Menjadi Fungsi Apa:* Mengecek kesamaan identik antara status sesi PHP dan konstanta integer `PHP_SESSION_NONE` sebelum memanggil `session_start()` pada prosedur logout aktor kasir.
  - *Contoh Nyata (`Kode 4.45`):* `if (session_status() === PHP_SESSION_NONE) {`
  - *Menjadi Fungsi Apa:* Memastikan sesi PHP belum menyala sebelum menginisiasi ulang sesi pada skrip logout staf gudang agar perekaman log aktivitas keluar tidak memicu peringatan sesi ganda.
- **`!= (Tidak Sama Dengan)`** : Untuk mengecek apakah nilainya berbeda tanpa mengecek tipe data (*Loose Inequality*).
  - *Contoh Nyata (`Kode 4.4`):* `if ($_SESSION['level'] != 'admin') {`
  - *Menjadi Fungsi Apa:* Menjadi gerbang pengaman fungsi pembatalan nota (*void*) dan pemulihan stok di riwayat admin; pengguna selain admin otomatis ditolak dan dikembalikan ke daftar riwayat.
  - *Contoh Nyata (`Kode 4.30`):* `if ($_SESSION['level'] != 'admin') {`
  - *Menjadi Fungsi Apa:* Menerapkan penolakan otorisasi yang sama pada fitur *void* riwayat penjualan kasir sehingga kasir tidak bisa membatalkan nota yang sudah tercetak tanpa izin administrator.
- **`!== (Tidak Identik)`** : Untuk mengecek apakah nilai ATAU tipe datanya berbeda secara mutlak (*Strict Inequality*). Wajib untuk membedakan integer `0` dengan boolean `false` atau `1`.
  - *Contoh Nyata (`Kode 4.53` purwarupa `sw.js`):* `if (key !== CACHE_NAME) return caches.delete(key);`
  - *Menjadi Fungsi Apa:* Pada fase *activate Service Worker*, membandingkan nama kontainer cache peramban satu per satu secara ketat terhadap konstanta `CACHE_NAME` baru guna menghapus cache versi lama.
  - *Contoh Nyata (`warung no offline/ajax_kasir.php:262`):* `if (!$metode || intval($metode['is_aktif']) !== 1) {`
  - *Menjadi Fungsi Apa:* Memblokir metode pembayaran pada proses bayar *Cutover Pure SQL* apabila metode tidak ditemukan di MySQL atau nilai integer kolom `is_aktif` bukan mutlak `1`.

### KELOMPOK 02: SIMBOL TANDA TANYA & PENGUJIAN KONDISI
- **`? (Tanda Tanya SQL)`** : *Placeholder* parameter aman pada *Prepared Statement* PDO. Mencegah 100 persen *SQL Injection* karena nilai disuntikkan terpisah dari instruksi kueri SQL.
  - *Contoh Nyata (`Kode 4.12`):* `$whereConditions = ["pt.tanggal_pembayaran BETWEEN ? AND ?"];`
  - *Menjadi Fungsi Apa:* Menyiapkan dua slot parameter tanggal aman untuk menyaring rentang riwayat pembayaran setoran barang titipan di modul admin dari ancaman injeksi kueri.
  - *Contoh Nyata (`Kode 4.44`):* `$whereConditions = ["pt.tanggal_pembayaran BETWEEN ? AND ?"];`
  - *Menjadi Fungsi Apa:* Menahan nilai tanggal awal dan akhir pada kueri riwayat pembayaran konsinyasi di modul staf gudang sebelum dieksekusi dengan larik `$params`.
  - *Contoh Nyata (`warung no offline/ajax_kasir.php:134`):* `$stmt = $db->prepare("SELECT stok FROM barang WHERE id_barang = ?");`
  - *Menjadi Fungsi Apa:* Memeriksa ketersediaan stok barang nyata langsung ke peladen SQL (*Pure SQL*) saat kasir menambahkan item atau mengubah kuantitas keranjang.
- **`? dan : (Operator Ternary)`** : Shorthand IF-ELSE satu baris: `(kondisi) ? nilai_true : nilai_false`. Mengubah kondisi boolean menjadi nilai atau label tampilan ringkas.
  - *Contoh Nyata (`Kode 4.15`):* `$is_aktif = isset($_POST['is_aktif']) ? 1 : 0;`
  - *Menjadi Fungsi Apa:* Mengonversi keberadaan centang formulir metode bayar (`isset(...)`) menjadi angka `1` jika dicentang atau `0` bila kosong sebelum disimpan ke tabel `metode_bayar`.
  - *Contoh Nyata (`Kode 4.37`):* `$id_pemilik = $is_titipan ? (int)($_POST['id_pemilik'] ?? 0) : null;`
  - *Menjadi Fungsi Apa:* Mengisi `$id_pemilik` dari pilihan dropdown mitra apabila barang ditandai sebagai titipan (`$is_titipan`), atau otomatis mengisinya `null` jika barang milik pribadi koperasi.
- **`?? (Null Coalescing)`** : Untuk memberikan NILAI DEFAULT FALLBACK jika variabel bernilai NULL atau belum diset tanpa memicu PHP Warning *Undefined array key*.
  - *Contoh Nyata (`Kode 4.29`):* `$kasir_filter = $_GET['kasir'] ?? 'all';`
  - *Menjadi Fungsi Apa:* Memberi nilai bawaan `'all'` pada filter kasir riwayat penjualan saat halaman pertama kali dibuka tanpa parameter URL `?kasir=...`.
  - *Contoh Nyata (`Kode 4.31`):* `$end_date = $_GET['end_date'] ?? date('Y-m-d');`
  - *Menjadi Fungsi Apa:* Mengisi otomatis tanggal akhir laporan penjualan dengan tanggal hari ini jika administrator atau kasir tidak mengirimkan parameter `end_date` di URL.
  - *Contoh Nyata (`warung no offline/ajax_kasir.php:46`):* `$id_user = $_SESSION['user_id'] ?? 0;`
  - *Menjadi Fungsi Apa:* Membaca ID kasir yang sedang aktif dengan cadangan angka `0` agar pengecekan otorisasi sesi tidak gagal ketika kunci sesi belum terbentuk.
- **`?: (Elvis Operator)`** : Ternary singkat tanpa nilai tengah (`$a ?: $default`); jika `$a` bernilai truthy pakai `$a`, bila falsy/kosong pakai `$default`.
  - *Contoh Nyata (`warung no offline/database.php:118`):* `$id_user = $id_user ?: ($_SESSION['user_id'] ?? 0);`
  - *Menjadi Fungsi Apa:* Mengisi otomatis ID pelaku aktivitas dari sesi berjalan apabila pemanggil fungsi pencatat log sistem tidak menyertakan argumen ID pengguna secara manual.
- **`switch ... case (Percabangan Banyak Kasus)`** : Struktur seleksi multi-cabang yang mengevaluasi satu ekspresi terhadap beberapa nilai konstan sekaligus agar kode jauh lebih rapi daripada rantai `elseif`.
  - *Contoh Nyata (`Kode 4.16`):* `switch($group_by) {`
  - *Menjadi Fungsi Apa:* Memilih pola format tanggal SQL (`'%Y-%u'` untuk minggu atau `'%Y-%m'` untuk bulan) guna membentuk sumbu waktu grafik analisis tren penjualan admin.
  - *Contoh Nyata (`Kode 4.34`):* `switch(strtolower($level)) {`
  - *Menjadi Fungsi Apa:* Fungsi pembantu perutean pasca-login (`getDashboardFileByLevel`) yang memetakan peran `'admin'`, `'kasir'`, dan `'gudang'` ke file dasbor masing-masing (`admin_dashboard.php`, `kasir_dashboard.php`, `gudang_dashboard.php`).

### KELOMPOK 03: SIMBOL PANAH & AKSES OBJEK
- **`-> (Single Arrow Objek)`** : Untuk MEMANGGIL METHOD ATAU PROPERTI OBJEK dari class yang sudah di-instansiasi via `new`.
  - *Contoh Nyata (`Kode 4.3`):* `if (!$auth->checkPermission(LEVEL_KASIR)) {`
  - *Menjadi Fungsi Apa:* Memanggil metode pemeriksa hak akses `checkPermission()` dari objek `$auth` guna menolak akun di luar level kasir/admin memasuki halaman POS kasir.
  - *Contoh Nyata (`Kode 4.28`):* `$metode_bayar_result = $conn->query("SELECT id_metode, nama_metode FROM metode_bayar WHERE is_aktif = 1");`
  - *Menjadi Fungsi Apa:* Menjalankan kueri SQL langsung melalui objek koneksi `$conn` pada inisialisasi kasir untuk mengambil daftar metode pembayaran aktif (`Tunai`, `QRIS`, dll.).
  - *Contoh Nyata (`Kode 4.48`):* `<?php $barcodeScanner->renderScanButton('searchBarang', 'scanCompleteTrigger', 'btn-outline-primary'); ?>`
  - *Menjadi Fungsi Apa:* Memanggil metode objek pemindai `$barcodeScanner` langsung dari templat HTML kasir mobile guna merender tombol pemicu kamera barcode terhubung ke input `#searchBarang`.
- **`=> (Double Arrow Array)`** : Untuk MEMASANGKAN KUNCI (*KEY*) DENGAN NILAI (*VALUE*) pada Array Asosiatif PHP.
  - *Contoh Nyata (`Kode 4.18`):* `$kas_data[$p] = ['period' => $p, 'tanggal' => $row['tanggal'], 'pemasukan' => 0, 'pengeluaran' => 0, 'saldo' => 0];`
  - *Menjadi Fungsi Apa:* Membangun kerangka asosiatif berisi lima kunci terstruktur per periode waktu di memori PHP agar data pemasukan penjualan dan biaya pengeluaran bisa disatukan dalam satu tabel laporan kas.
  - *Contoh Nyata (`Kode 4.56` purwarupa `sync.php`):* `echo json_encode(['success' => false, 'message' => 'Unauthorized']);`
  - *Menjadi Fungsi Apa:* Memasangkan kunci status penolakan (`'success' => false`) beserta keterangannya (`'message'`) guna membentuk respons JSON HTTP 401 ketika sinkronisasi luring purwarupa belum memiliki sesi login sah.
  - *Contoh Nyata (`warung no offline/ajax_kasir.php:16`):* `$response = ['success' => $success];`
  - *Menjadi Fungsi Apa:* Menjadi dasar array respon standar endpoint AJAX kasir versi final sebelum digabungkan dengan payload keranjang atau nomor faktur terbaru.
- **`:: (Scope Resolution Operator)`** : Untuk MEMANGGIL METHOD STATIS ATAU KONSTANTA langsung dari nama class tanpa membuat objek `new`.
  - *Contoh Nyata (`Kode 4.2`):* `$today_sales = $stmt->fetch(PDO::FETCH_ASSOC);`
  - *Menjadi Fungsi Apa:* Mengakses konstanta mode pengambilan kelas bawaan `PDO` agar hasil rekapitulasi penjualan harian dasbor admin kembali dalam bentuk array berindeks nama kolom (`total_transaksi`, `total_penjualan`).
  - *Contoh Nyata (`Kode 4.26`):* `Functions::logActivity('Logout dari sistem', 'logout', 'auth');`
  - *Menjadi Fungsi Apa:* Memanggil fungsi utilitas statis `logActivity()` milik class `Functions` untuk merekam jejak logout aktor admin/pengguna ke tabel audit sebelum memori sesi dihancurkan.
  - *Contoh Nyata (`Kode 4.35`):* `Functions::redirect('../../modules/auth/login.php');`
  - *Menjadi Fungsi Apa:* Memanggil pengalih rute statis di awal halaman dasbor staf gudang guna memaksa pengguna yang belum terautentikasi kembali ke formulir login.
  - *Contoh Nyata (`Kode 4.46`):* `<input type="hidden" name="csrf_token" value="<?= Security::generateCSRFToken() ?>">`
  - *Menjadi Fungsi Apa:* Menjalankan metode statis `Security::generateCSRFToken()` secara langsung di formulir login mobile untuk menanamkan token anti-pemalsuan form.
- **`$this-> (Pseudo-variable)`** : Merujuk ke *instance* objek yang sedang aktif berjalan di dalam definisi class saat ini (di JavaScript menggunakan `this.`).
  - *Contoh Nyata (`Kode 4.26`):* `$this->logLogout($_SESSION['user_id']);`
  - *Menjadi Fungsi Apa:* Memanggil metode internal `logLogout()` milik class `Auth` sendiri guna mencatat waktu `logout_time` ke tabel `log_login` ketika pengguna keluar.
  - *Contoh Nyata (`Kode 4.55` purwarupa `SyncManager`):* `this.syncData();`
  - *Menjadi Fungsi Apa:* Pada pendengar event `'online'` di JavaScript purwarupa, `this.` merujuk ke objek `SyncManager` aktif untuk langsung memicu pengunggahan antrean transaksi dari IndexedDB ke peladen.

### KELOMPOK 04: SIMBOL TEKS STRING & ARITMATIKA
- **`. (Titik Penggabung)`** : Khusus untuk MENGGABUNGKAN DUA TEKS STRING di PHP (jangan pernah memakai `+` untuk menggabung teks di PHP).
  - *Contoh Nyata (`Kode 4.3`):* `Functions::redirect(BASE_URL . 'index.php', 'Anda tidak memiliki akses ke halaman kasir!', 'error');`
  - *Menjadi Fungsi Apa:* Merangkai konstanta URL dasar aplikasi `BASE_URL` dengan string `'index.php'` untuk menghasilkan alamat pengalihan penuh saat akses halaman kasir ditolak.
  - *Contoh Nyata (`Kode 4.19`):* `$profit_stmt->execute([$start_date . ' 00:00:00', $end_date . ' 23:59:59']);`
  - *Menjadi Fungsi Apa:* Menggabungkan teks jam awal `' 00:00:00'` dan jam akhir `' 23:59:59'` ke filter tanggal agar laporan laba rugi mencakup transaksi dari detik pertama hingga detik terakhir hari terpilih.
- **`+ dan - (Penjumlahan & Pengurangan Aritmatika)`** : Operasi matematis murni di PHP, SQL, maupun JavaScript (penambahan nilai stok/angka maupun pengurangan saldo dan laba bersih).
  - *Contoh Nyata (`Kode 4.4` — Pemulihan Stok):* `$stmt = $db->prepare("UPDATE barang SET stok = stok + ? WHERE id_barang = ?");`
  - *Menjadi Fungsi Apa:* Menggunakan operator `+` di dalam SQL untuk menambahkan kembali kuantitas item yang dibatalkan (*void*) oleh admin langsung ke kolom `stok` barang di MySQL.
  - *Contoh Nyata (`Kode 4.11` & `Kode 4.43` — Selisih Hutang Konsinyasi):* `$saldo_hutang = $pemilik['total_penjualan'] - $pemilik['total_dibayar'];`
  - *Menjadi Fungsi Apa:* Menggunakan operator `-` untuk menghitung sisa kewajiban koperasi kepada mitra penitip (total barang terjual dikurangi total setoran terbayar) pada panel admin (`Kode 4.11`) maupun panel gudang (`Kode 4.43`).
  - *Contoh Nyata (`warung no offline/assets/js/main.js:244`):* `let month = String(d.getMonth() + 1).padStart(2, '0');`
  - *Menjadi Fungsi Apa:* Menambahkan `1` pada indeks bulan JavaScript berbasis nol (0–11) menjadi angka bulan kalender standar (`01`–`12`) untuk pratinjau filter tanggal.
- **`.= (Titik Sama Dengan)`** : Untuk MENAMBAHKAN TEKS BARU ke akhir variabel string yang sudah ada secara bertahap (Append String).
  - *Contoh Nyata (`Kode 4.50`):* `$query .= " ORDER BY p.tanggal_penjualan DESC";`
  - *Menjadi Fungsi Apa:* Menyambung klausa pengurutan waktu ke akhir kueri `$query` riwayat penjualan mobile setelah pembatasan filter kasir hari ini disusun sebelumnya, sehingga nota terbaru selalu muncul di baris teratas.
- **`+= dan -= (Akumulator Variabel)`** : Untuk MENAMBAH ATAU MENGURANG angka secara langsung ke dalam variabel akumulator yang sama.
  - *Contoh Nyata (`Kode 4.18`):* `$total_pemasukan += $row['total_penjualan'];`
  - *Menjadi Fungsi Apa:* Terus menambahkan nilai `total_penjualan` dari setiap periode di perulangan `foreach` ke total pemasukan laporan arus kas agar angka ringkasan bagian bawah terhitung akurat.
- **`++ dan --`** : Untuk MENAMBAH 1 ANGKA (*Increment*) atau MENGURANG 1 ANGKA (*Decrement*) pada penghitung perulangan.
  - *Contoh Nyata (`warung no offline/ajax_kasir.php:271`):* `for ($attempt = 0; $attempt < 5; $attempt++) {`
  - *Menjadi Fungsi Apa:* Menambah pencacah `$attempt` satu angka setiap putaran pencarian nomor faktur unik agar sistem mencoba maksimal 5 kali sebelum melempar galat bila terjadi tabrakan nomor nota.

### KELOMPOK 05: OPERATOR LOGIKA & EVALUASI CEPAT
- **`&& (Logical AND)`** : KEDUA SYARAT WAJIB BENAR SEMUA dengan sifat *Short-circuit*: jika syarat kiri salah, syarat kanan langsung dilewati agar tidak memicu error.
  - *Contoh Nyata (`Kode 4.5`):* `if (isset($_GET['ajax']) && $_GET['ajax'] === 'autocomplete') {`
  - *Menjadi Fungsi Apa:* Mengecek keberadaan kunci `'ajax'` terlebih dahulu sebelum membaca isinya, menjamin endpoint pencarian barang otomatis aman dari peringatan kunci kosong bila dibuka tanpa parameter.
  - *Contoh Nyata (`warung no offline/ajax_kasir.php:328`):* `if (isset($db) && $db->inTransaction()) {`
  - *Menjadi Fungsi Apa:* Memastikan objek koneksi `$db` sudah tercipta sebelum memeriksa `inTransaction()` agar pemanggilan pembatalan transaksi tidak menimbulkan fatal error HTTP 500.
- **`|| (Logical OR)`** : SALAH SATU SYARAT SAJA SUDAH CUKUP BENAR untuk langsung masuk ke blok penolakan atau validasi formulir.
  - *Contoh Nyata (`Kode 4.6`):* `if (empty($kode_barang) || empty($nama_barang)) {`
  - *Menjadi Fungsi Apa:* Menolak penyimpanan barang baru jika admin membiarkan kode barang kosong ATAU nama barang kosong, menjaga keutuhan atribut identitas utama produk.
  - *Contoh Nyata (`Kode 4.7`):* `if (empty($jenis_penyesuaian) || empty($keterangan)) {`
  - *Menjadi Fungsi Apa:* Memblokir pembaruan stok AJAX admin apabila salah satu alasan audit (`jenis_penyesuaian` atau `keterangan`) belum diisi.
  - *Contoh Nyata (`Kode 4.37`):* `if (empty($kode_barang) || empty($nama_barang)) {`
  - *Menjadi Fungsi Apa:* Validasi wajib pada halaman tambah barang aktor gudang untuk memastikan tidak ada barang yang masuk ke basis data tanpa kode dan nama lengkap.
  - *Contoh Nyata (`warung no offline/ajax_kasir.php:75`):* `if ($id_barang <= 0 || $qty <= 0) {`
  - *Menjadi Fungsi Apa:* Menjalankan aturan pengujian batas (*Boundary Value Analysis*) guna menolak item keranjang apabila ID barang tidak valid atau kuantitas bernilai nol/negatif.
- **`! (Logical NOT)`** : MEMBALIKKAN KONDISI BOOLEAN menjadi kebalikannya (`true` jadi `false`, tidak diizinkan menjadi diblokir).
  - *Contoh Nyata (`Kode 4.9` & `Kode 4.41`):* `if (!empty($id_pemilik)) {`
  - *Menjadi Fungsi Apa:* Membalik hasil fungsi `empty()` agar klausa filter mitra penitip hanya disisipkan ke kueri daftar barang titipan admin (`Kode 4.9`) maupun gudang (`Kode 4.41`) apabila user memilih pemilik tertentu.
  - *Contoh Nyata (`Kode 4.27`):* `if (!in_array($_SESSION['level'], ['kasir', 'admin'])) {`
  - *Menjadi Fungsi Apa:* Membentuk gerbang otorisasi RBAC pada dasbor kasir: jika peran pengguna tidak berada dalam daftar `['kasir', 'admin']`, sistem langsung mengalihkan akses keluar.
  - *Contoh Nyata (`Kode 4.31`):* `if (!in_array($_SESSION['level'], ['admin', 'kasir'])) {`
  - *Menjadi Fungsi Apa:* Mengunci halaman laporan penjualan agar aktor gudang atau tamu yang bukan `admin`/`kasir` otomatis ditolak dengan pesan akses ditolak.
  - *Contoh Nyata (`Kode 4.32`):* `if (!in_array($_SESSION['level'], ['admin', 'gudang'])) {`
  - *Menjadi Fungsi Apa:* Membatasi laporan stok barang agar kasir tidak dapat mengakses modul valuasi persediaan gudang dan admin.
  - *Contoh Nyata (`Kode 4.35`):* `if (!in_array($_SESSION['level'], ['gudang', 'admin'])) {`
  - *Menjadi Fungsi Apa:* Mengunci akses dasbor khusus staf gudang sehingga hanya aktor berlevel `gudang` maupun `admin` yang diizinkan melintas.

### KELOMPOK 06: SUPERGLOBALS & PROTOKOL HTTP
- **`$_POST`** : Menerima data tersembunyi dari HTTP REQUEST BODY untuk login, simpan barang, pelunasan hutang, dan pembayaran kasir agar tidak bocor di bilah alamat URL.
  - *Contoh Nyata (`Kode 4.8` & `Kode 4.40`):* `$nama_pemilik = Security::sanitize($_POST['nama_pemilik'] ?? '');`
  - *Menjadi Fungsi Apa:* Mengambil nama mitra penitip dari formulir POST pada manajemen titipan admin (`Kode 4.8`) maupun gudang (`Kode 4.40`) sekaligus langsung menyaring karakter berbahaya sebelum cek duplikasi.
  - *Contoh Nyata (`Kode 4.11`):* `$total_dibayar = (float)str_replace(['Rp', '.', ' ', ','], '', $_POST['total_dibayar']);`
  - *Menjadi Fungsi Apa:* Menangkap masukan uang pembayaran setoran konsinyasi dari form POST admin, membuang awalan `Rp`, titik, spasi, dan koma, lalu mengonversinya langsung menjadi float untuk memvalidasi batas saldo hutang.
  - *Contoh Nyata (`Kode 4.43`):* `$total_dibayar = str_replace(['Rp', '.', ' ', ','], '', $_POST['total_dibayar']);`
  - *Menjadi Fungsi Apa:* Membersihkan teks format Rupiah dari input POST modul pembayaran konsinyasi gudang sebelum di-cast ke `(float)$total_dibayar` dan dibandingkan dengan batas saldo hutang mitra.
- **`$_GET`** : Menerima parameter publik dari URL QUERY STRING untuk pencarian cepat, filter laporan, dan tombol aksi pembatalan nota.
  - *Contoh Nyata (`Kode 4.1`):* `$filter_tanggal = $_GET['tanggal'] ?? '';`
  - *Menjadi Fungsi Apa:* Menangkap nilai tanggal dari alamat URL formulir filter GET pada halaman riwayat login agar query `log_login` tersaring sesuai pilihan admin.
  - *Contoh Nyata (`Kode 4.4` & `Kode 4.30`):* `if (isset($_GET['void'])) {`
  - *Menjadi Fungsi Apa:* Mendeteksi klik tombol batal transaksi yang mengirim parameter `?void=ID` lewat URL pada modul riwayat admin (`Kode 4.4`) dan modul pembatalan penjualan (`Kode 4.30`) untuk memulai rutinitas pemulihan stok.
- **`$_SESSION`** : Menyimpan status autentikasi, hak akses, nama pengguna, dan keranjang belanja DI MEMORI SERVER terkait cookie `PHPSESSID` peramban.
  - *Contoh Nyata (`Kode 4.47`):* `<h3 class="sparkle-text">Hai, <?= $_SESSION['nama_user'] ?>!</h3>`
  - *Menjadi Fungsi Apa:* Mengambil nama lengkap pengguna yang tersimpan di variabel sesi peladen untuk mencetak sapaan personal pada layar sambutan dasbor kasir mobile.
  - *Contoh Nyata (`warung no offline/ajax_kasir.php:42`):* `if (!isset($_SESSION['keranjang'])) {`
  - *Menjadi Fungsi Apa:* Menginisialisasi wadah keranjang belanja sesi di peladen saat kasir pertama kali memindai barang agar daftar item tetap konsisten di sepanjang transaksi.
- **`$_SERVER`** : Menyimpan metadata peladen Apache seperti metode HTTP (`GET`/`POST`), alamat IP klien, dan *User-Agent* untuk keamanan form serta audit forensik.
  - *Contoh Nyata (`Kode 4.14`):* `if ($_SERVER['REQUEST_METHOD'] === 'POST') {`
  - *Menjadi Fungsi Apa:* Mengunci handler penyimpanan biaya pengeluaran operasional (`modules/pengeluaran/add.php`) supaya hanya mengeksekusi query `INSERT` saat request benar-benar datang dari pengiriman form POST yang sah.
- **`header('Location: ...') & header('Content-Type: ...')`** : Mengirim header kontrol HTTP langsung ke peramban sebelum konten HTML/JSON dicetak, baik untuk pengalihan halaman (`302 Redirect`) maupun deklarasi tipe konten (`application/json`).
  - *Contoh Nyata (`Kode 4.36`):* `header("Location: ../../index.php");`
  - *Menjadi Fungsi Apa:* Memerintahkan peramban pengguna agar seketika berpindah ke halaman utama saat gagal lolos pemeriksaan otorisasi pada modul master data barang.
  - *Contoh Nyata (`Kode 4.56` purwarupa `sync.php`):* `header('Content-Type: application/json');`
  - *Menjadi Fungsi Apa:* Menetapkan tipe MIME balasan endpoint sinkronisasi sebagai `application/json` agar script `SyncManager` di sisi peramban mem-parsing respon secara terstruktur.
  - *Contoh Nyata (`warung no offline/index.php:35`):* `header("Location: modules/dashboard/$dashboardFile");`
  - *Menjadi Fungsi Apa:* Mengarahkan pengguna yang sudah masuk langsung ke berkas dasbor sesuai hak akses jabatannya masing-masing.
- **`exit() / die()`** : MENGHENTIKAN INTERPRETER PHP SEKETIKA agar kode sensitif atau HTML di baris bawahnya tidak ikut tereksekusi setelah redirect atau output JSON.
  - *Contoh Nyata (`Kode 4.28`):* `exit();`
  - *Menjadi Fungsi Apa:* Dipasang persis setelah `Functions::redirect(...)` di kepala halaman kasir (`Kode 4.28`) agar HTML keranjang, harga barang, dan scanner kasir tidak terunduh diam-diam oleh pengguna tak berhak.
  - *Contoh Nyata (`warung no offline/ajax_kasir.php:19`):* `exit;`
  - *Menjadi Fungsi Apa:* Menghentikan skrip AJAX kasir seketika seusai `echo json_encode(...)` di dalam fungsi `sendResponse()` agar format JSON tidak rusak oleh karakter tambahan.

### KELOMPOK 07: DATABASE PDO & INTEGRITAS DATA TRANSAKSI ACID
- **`new PDO(...) & getConnection()`** : Membuka koneksi basis data MySQL berorientasi objek yang mendukung transaksi atomik ACID dan *Prepared Statements*.
  - *Contoh Nyata (`Kode 4.31`):* `$db = (new Database())->getConnection();`
  - *Menjadi Fungsi Apa:* Menginstansiasi kelas koneksi terpusat dan memanggil `getConnection()` guna mendapatkan objek PDO aktif bagi penarikan data laporan penjualan lintas aktor.
  - *Contoh Nyata (`warung no offline/config/database.php:43`):* `$this->conn = new PDO($dsn, $this->username, $this->password);`
  - *Menjadi Fungsi Apa:* Membentuk objek koneksi PDO inti aplikasi menuju basis data `warung` lokal maupun `rajj1525_warungdb` di peladen produksi.
- **`$db->prepare()`** : Menyusun cetak biru kueri SQL ber-placeholder `?` agar data parameter dipisahkan mutlak dari struktur instruksi SQL.
  - *Contoh Nyata (`Kode 4.13`):* `$countStmt = $db->prepare("`
  - *Menjadi Fungsi Apa:* Menyiapkan kueri ringkasan `SELECT COUNT(*) as total, COALESCE(SUM(p.jumlah), 0)` di modul pengeluaran dengan klausa `WHERE` dinamis ber-placeholder aman sebelum dieksekusi.
  - *Contoh Nyata (`Kode 4.22`):* `$countStmt = $db->prepare("`
  - *Menjadi Fungsi Apa:* Mengompilasi kueri prasyarat penghitung jumlah total karyawan (`SELECT COUNT(*) as total FROM user u`) pada modul manajemen pengguna guna menyusun pembagian halaman (*pagination*) tanpa membebani memori.
  - *Contoh Nyata (`Kode 4.38`):* `$summaryStmt = $db->prepare("`
  - *Menjadi Fungsi Apa:* Menyiapkan templat kueri agregasi valuasi stok aset gudang (HPP dan nilai jual total) sebelum parameter filter dinamis disuntikkan.
- **`$stmt->execute()`** : Menyuntikkan larik data masukan ke tanda tanya `?` SQL secara aman dan menjalankan kueri pada mesin InnoDB.
  - *Contoh Nyata (`Kode 4.2`):* `$stmt->execute([$today]);`
  - *Menjadi Fungsi Apa:* Memasukkan nilai tanggal `$today` ke kueri ringkasan omzet dan jumlah nota hari ini yang tampil di kartu utama dasbor admin.
  - *Contoh Nyata (`Kode 4.12` & `Kode 4.44`):* `$stmt->execute($params);`
  - *Menjadi Fungsi Apa:* Mengirim larik dinamis `$params` berisi tanggal awal, tanggal akhir, dan ID pemilik opsional untuk mengeksekusi riwayat pembayaran titipan di modul admin (`Kode 4.12`) maupun modul gudang (`Kode 4.44`).
- **`$stmt->fetch(PDO::FETCH_ASSOC)`** : Mengambil 1 BARIS data hasil kueri sebagai array asosiatif bernama kolom (sangat hemat RAM peladen untuk metrik ringkasan).
  - *Contoh Nyata (`Kode 4.17`):* `$summary = $summaryStmt->fetch(PDO::FETCH_ASSOC);`
  - *Menjadi Fungsi Apa:* Menarik satu baris hasil rekapitulasi kondisi persediaan (total item, jumlah barang habis stok nol, barang menipis) ke array `$summary` pada modul laporan stok admin.
  - *Contoh Nyata (`Kode 4.20`):* `$revenueData = $revenueStmt->fetch(PDO::FETCH_ASSOC);`
  - *Menjadi Fungsi Apa:* Mengambil satu baris angka omzet penjualan kotor periode terpilih pada laporan laba rugi sebelum dihitung selisihnya dengan kueri HPP.
- **`$stmt->fetchAll()`** : Mengambil SELURUH BARIS hasil kueri sekaligus ke memori peladen untuk dicetak pada tabel panjang, ekspor file, atau data grafik.
  - *Contoh Nyata (`Kode 4.1`):* `$logs = $stmt->fetchAll(PDO::FETCH_ASSOC);`
  - *Menjadi Fungsi Apa:* Mengumpulkan seluruh baris riwayat autentikasi dari tabel `log_login` ke variabel `$logs` untuk dirender ke tabel HTML audit trail maupun diekspor ke CSV.
  - *Contoh Nyata (`Kode 4.10`):* `$saldo_data = $stmt->fetchAll(PDO::FETCH_ASSOC);`
  - *Menjadi Fungsi Apa:* Mengambil seluruh baris mitra pemilik titipan beserta total penjualan konsinyasi dan total pembayarannya agar tabel tagihan konsinyasi tampil lengkap.
  - *Contoh Nyata (`Kode 4.16`):* `$sales_trend = $trendStmt->fetchAll(PDO::FETCH_ASSOC);`
  - *Menjadi Fungsi Apa:* Menarik seluruh titik data agregasi penjualan harian/mingguan/bulanan untuk disuplai ke grafik tren pendapatan SMANDAMART.
- **`$db->beginTransaction()`** : MENGUNCI TRANSAKSI DIMULAI sehingga seluruh operasi sisip nota, detail, dan ubah stok diperlakukan sebagai satu paket atomik ACID.
  - *Contoh Nyata (`Kode 4.4`):* `$db->beginTransaction();`
  - *Menjadi Fungsi Apa:* Memulai transaksi atomik pada fitur pembatalan penjualan (*void*) agar pengembalian stok per item barang dan perubahan status faktur menjadi `'batal'` diproses dalam satu kesatuan utuh.
  - *Contoh Nyata (`Kode 4.39`):* `$db->beginTransaction();`
  - *Menjadi Fungsi Apa:* Memulai penguncian transaksi pada penyesuaian stok gudang via AJAX sehingga pembaruan kolom `stok` di tabel `barang` selalu selaras dengan pencatatan riwayat di `log_stok`.
  - *Contoh Nyata (`warung no offline/ajax_kasir.php:208`):* `$db->beginTransaction();`
  - *Menjadi Fungsi Apa:* Membuka mode transaksi ACID pada proses bayar kasir *Cutover Pure SQL* agar pembuatan faktur, detail penjualan, dan pemotongan stok via trigger MySQL tidak pernah sukses separuh.
- **`$db->commit()`** : MENYIMPAN PERMANEN seluruh rangkaian operasi SQL sejak `beginTransaction()` jika seluruh validasi sukses tanpa eksepsi.
  - *Contoh Nyata (`Kode 4.23`):* `$db->commit();`
  - *Menjadi Fungsi Apa:* Mengesahkan penambahan akun staf baru beserta pencatatan log aktivitas admin secara permanen ke pangkalan data setelah validasi dan hashing selesai bebas galat.
  - *Contoh Nyata (`warung no offline/ajax_kasir.php:319`):* `$db->commit();`
  - *Menjadi Fungsi Apa:* Menetapkan penulisan transaksi pembayaran kasir beserta potongan stok produk di MySQL secara permanen dan langsung melepas kunci baris InnoDB.
- **`$db->rollBack()`** : MEMBATALKAN TOTAL seluruh rangkaian operasi sejak `beginTransaction()` apabila ada satu saja kesalahan agar data tidak rusak setengah jadi.
  - *Contoh Nyata (`Kode 4.23`):* `$db->rollBack();`
  - *Menjadi Fungsi Apa:* Memutar balik penyisipan data user baru apabila penulisan log aktivitas atau validasi gagal di tengah proses penambahan pengguna.
  - *Contoh Nyata (`warung no offline/ajax_kasir.php:329`):* `$db->rollBack();`
  - *Menjadi Fungsi Apa:* Mengembalikan kondisi stok barang dan tabel penjualan seperti sebelum tombol bayar ditekan apabila terjadi galat stok kurang di tengah checkout kasir.
- **`$db->inTransaction()`** : Memeriksa apakah koneksi PDO benar-benar sedang berada di dalam transaksi aktif sebelum memanggil pembatalan.
  - *Contoh Nyata (`warung no offline/ajax_kasir.php:328` & `proses.php:138`):* `if (isset($db) && $db->inTransaction()) {`
  - *Menjadi Fungsi Apa:* Mencegah galat fatal *There is no active transaction* (HTTP 500) yang sempat ditemukan dalam pengujian *Black Box* ketika error validasi terjadi di luar blok transaksi aktif.
- **`SELECT ... FOR UPDATE`** : Mengunci baris target pada level mesin InnoDB selama transaksi berlangsung agar transaksi konkuren lain menunggu hingga proses bayar selesai.
  - *Contoh Nyata (`warung no offline/ajax_kasir.php:214`):* `$stmt_lock = $db->prepare("SELECT id_barang, nama_barang, harga_pokok, harga_jual, stok FROM barang WHERE id_barang = ? FOR UPDATE");`
  - *Menjadi Fungsi Apa:* Menutup celah *race condition* antarperangkat kasir dan menjamin kalkulasi total, HPP, serta pemeriksaan stok pada *Pure SQL* membaca angka terbaru dari peladen.
- **`$db->lastInsertId()`** : Mengambil ID auto-increment baris yang baru saja dimasukkan secara *thread-safe* khusus milik sesi koneksi berjalan.
  - *Contoh Nyata (`Kode 4.56` purwarupa `sync.php`):* `$id_penjualan = $conn->lastInsertId();`
  - *Menjadi Fungsi Apa:* Menangkap ID faktur kepala (`penjualan`) yang baru disisipkan selama sinkronisasi purwarupa agar setiap item di tabel `detail_penjualan` tertaut ke ID faktur yang benar.
  - *Contoh Nyata (`warung no offline/ajax_kasir.php:294`):* `$id_penjualan = $db->lastInsertId();`
  - *Menjadi Fungsi Apa:* Menautkan setiap baris produk belanja kasir final ke nomor urut ID nota `penjualan` yang baru terbit.
- **`try ... catch`** : Menangkap eksepsi galat PDO maupun validasi logika bisnis agar program tidak membocorkan informasi peladen dan segera melakukan pemulihan bersih.
  - *Contoh Nyata (`Kode 4.30`):* `try {`
  - *Menjadi Fungsi Apa:* Membungkus seluruh rangkaian transaksi *void* dan pemulihan stok di dalam blok pelindung eksepsi sehingga kegagalan SQL langsung ditangkap blok `catch` untuk memicu `rollBack()`.

### KELOMPOK 08: KEAMANAN SIBER, SESI & KRIPTOGRAFI
- **`password_hash()`** : Mengubah kata sandi teks biasa menjadi HASH SATU ARAH BCRYPT bergaram acak (*salted*) sehingga sandi asli tetap terlindungi meski basis data diretas.
  - *Contoh Nyata (`Kode 4.23`):* `$hashed_password = password_hash($password, PASSWORD_DEFAULT);`
  - *Menjadi Fungsi Apa:* Mengenkripsi kata sandi staf baru memakai algoritma Bcrypt standar PHP saat admin mendaftarkan akun pengguna baru.
- **`password_verify()`** : Mencocokkan masukan kata sandi login pengguna dengan hash Bcrypt di basis data tanpa pernah mendekripsinya kembali.
  - *Contoh Nyata (`warung no offline/includes/auth.php:27`):* `if (password_verify($password, $user['password'])) {`
  - *Menjadi Fungsi Apa:* Memverifikasi keaslian kata sandi pengguna saat masuk ke sistem SMANDAMART secara kriptografis sebelum sesi diizinkan aktif.
- **`session_regenerate_id(true)`** : Menerbitkan ID sesi baru acak dan langsung menghapus berkas sesi lama tepat setelah login sukses untuk mencegah *Session Fixation*.
  - *Contoh Nyata (`warung no offline/modules/auth/login.php:54`):* `session_regenerate_id(true);`
  - *Menjadi Fungsi Apa:* Memutus celah peretas yang mencoba menanam ID sesi tetap sebelum pengguna masuk ke dasbor kasir, gudang, atau admin.
- **`random_bytes(32) & bin2hex()`** : Membentuk token acak kriptografis 64 karakter heksadesimal dari sumber acak aman OS untuk memvalidasi keaslian pengirim formulir.
  - *Contoh Nyata (`Kode 4.36`):* `$_SESSION['csrf_token'] = bin2hex(random_bytes(32));`
  - *Menjadi Fungsi Apa:* Membangkitkan token rahasia CSRF sekali sesi pada inisialisasi modul data barang agar aksi tambah, ubah, atau hapus barang tidak dapat dipalsukan dari situs luar.
- **`htmlspecialchars()`** : Mengonversi tanda `<`, `>`, dan kutipan HTML menjadi entitas teks aman saat dicetak ke antarmuka guna mencegah *Cross-Site Scripting* (XSS).
  - *Contoh Nyata (`warung no offline/modules/penjualan/kasir.php:141`):* `<strong><?php echo htmlspecialchars($barang['nama_barang']); ?></strong>`
  - *Menjadi Fungsi Apa:* Menetralkan teks nama produk pada kartu pemilihan cepat kasir agar skrip HTML berbahaya yang mungkin tertulis di nama barang tidak dieksekusi oleh peramban.
- **`number_format()`** : Memformat bilangan mentah menjadi string nominal mata uang rapi dengan pemisah ribuan titik (`Rp 15.000`).
  - *Contoh Nyata (`Kode 4.11` & `Kode 4.43`):* `$error = "Jumlah pembayaran melebihi saldo hutang (Rp " . number_format($saldo_hutang, 0, ',', '.') . ")";`
  - *Menjadi Fungsi Apa:* Menampilkan angka batas saldo hutang konsinyasi dalam format rupiah standar Indonesia yang mudah dibaca admin (`Kode 4.11`) maupun staf gudang (`Kode 4.43`) saat validasi nominal bayar berlebih ditolak.

### KELOMPOK 09: SQL QUERY DATABASE MARIADB
- **`COALESCE(SUM(total), 0)`** : Mengubah nilai `NULL` dari hasil fungsi agregasi pada himpunan baris kosong menjadi angka `0` agar perhitungan PHP/JS tidak rusak.
  - *Contoh Nyata (`Kode 4.17` — Kombinasi `CASE WHEN`):* `COALESCE(SUM(CASE WHEN b.stok = 0 THEN 1 ELSE 0 END), 0) as barang_habis,`
  - *Menjadi Fungsi Apa:* Menghitung berapa banyak jenis produk yang stoknya nol secara kondisional di tabel `barang` dan menjamin hasilnya minimal angka `0` untuk panel laporan stok admin.
  - *Contoh Nyata (`Kode 4.20`):* `SELECT COALESCE(SUM(total_harga), 0) as total_penjualan`
  - *Menjadi Fungsi Apa:* Mengamankan kueri omzet laporan laba rugi agar saat rentang tanggal belum memiliki transaksi selesai, omzet tetap terbaca `0` alih-alih `NULL`.
  - *Contoh Nyata (`Kode 4.38`):* `COALESCE(SUM(b.stok * b.harga_pokok), 0) as total_nilai_pokok,`
  - *Menjadi Fungsi Apa:* Menghitung total nilai modal aset seluruh stok barang yang tersedia di gudang (`stok` dikalikan `harga_pokok`) tanpa risiko mengembalikan `NULL` ketika gudang kosong.
  - *Contoh Nyata (`Kode 4.42` — Correlated Subquery berpelindung COALESCE):* `SELECT SUM(b.harga_pokok * dp.qty)`
  - *Menjadi Fungsi Apa:* Subkueri berkorelasi di dalam pembungkus `COALESCE(..., 0)` pada modul konsinyasi gudang yang menjumlahkan total hak penjualan barang titipan tiap mitra dengan nilai cadangan `0` jika mitra belum mencatatkan penjualan.
- **`DATE() & CURDATE()`** : Memangkas jam-menit-detik pada kolom waktu SQL (`DATETIME`/`TIMESTAMP`) menjadi tanggal murni lalu mencocokkannya dengan tanggal peladen hari ini (`CURDATE()`).
  - *Contoh Nyata (`Kode 4.21`):* `WHERE p.id_user = u.id_user AND DATE(p.tanggal_penjualan) = CURDATE()`
  - *Menjadi Fungsi Apa:* Menjadi subkueri pengukur produktivitas pada daftar user yang menghitung khusus berapa banyak struk transaksi yang ditangani seorang kasir pada hari ini.
  - *Contoh Nyata (`Kode 4.25`):* `SUM(DATE(created_at) = CURDATE()) as today`
  - *Menjadi Fungsi Apa:* Memanfaatkan evaluasi kondisi boolean SQL (`1`/`0`) di dalam `SUM()` untuk merangkum total aktivitas sistem sepanjang hari ini secara instan di kartu statistik log aktivitas.
- **`COUNT(*) vs SUM()`** : `COUNT(*)` menghitung cacah baris/struk transaksi, sedangkan `SUM()` menjumlahkan nilai kuantitatif rupiah atau jumlah unit.
  - *Contoh Nyata (`Kode 4.13`):* `SELECT COUNT(*) as total, COALESCE(SUM(p.jumlah), 0) as total_jumlah`
  - *Menjadi Fungsi Apa:* Mengambil dua metrik sekaligus dari tabel pengeluaran: jumlah frekuensi nota pengeluaran (`COUNT(*)`) serta total nominal rupiah biaya keluar (`SUM`) untuk kartu ringkasan atas.
  - *Contoh Nyata (`Kode 4.22`):* `SELECT COUNT(*) as total`
  - *Menjadi Fungsi Apa:* Menghitung total jumlah pengguna yang sesuai kriteria pencarian modul manajemen user guna menentukan jumlah total halaman pembagian tabel (*pagination*).
- **`INNER JOIN` (alias `JOIN`)** : Menggabungkan dua tabel hanya untuk baris yang memiliki kecocokan kunci relasi di kedua tabel.
  - *Contoh Nyata (`Kode 4.10`):* `JOIN detail_penjualan dp ON pj.id_penjualan = dp.id_penjualan`
  - *Menjadi Fungsi Apa:* Memadukan faktur `penjualan` berstatus `'selesai'` dengan rincian `detail_penjualan` di subkueri admin agar hanya produk titipan yang sah laku terjual yang menambah nilai tagihan pemilik barang.
  - *Contoh Nyata (`Kode 4.19`):* `SUM(dp.subtotal - (dp.harga_pokok * dp.qty)) as total_keuntungan,`
  - *Menjadi Fungsi Apa:* Setelah menggabungkan tabel nota dengan detailnya via `JOIN`, menghitung laba kotor riil (`subtotal - HPP dikali qty`) dari setiap item yang berhasil terjual pada periode laporan laba rugi.
  - *Contoh Nyata (`Kode 4.42`):* `JOIN detail_penjualan dp ON pj.id_penjualan = dp.id_penjualan`
  - *Menjadi Fungsi Apa:* Menarik rincian unit barang konsinyasi yang laku dari tiap faktur guna menghitung saldo tagihan pemilik titipan pada dasbor dan modul gudang.
- **`LEFT JOIN`** : Menampilkan SELURUH baris tabel utama di kiri meskipun pasangannya di tabel kanan belum ada atau bernilai `NULL`.
  - *Contoh Nyata (`Kode 4.9` & `Kode 4.41`):* `LEFT JOIN pemilik_barang_titipan p ON b.id_pemilik = p.id_pemilik`
  - *Menjadi Fungsi Apa:* Menyajikan daftar barang titipan lengkap di panel admin (`Kode 4.9`) maupun gudang (`Kode 4.41`) sambil menempelkan profil nama serta nomor telepon mitra penitipnya tanpa menghilangkan barang jika data pemilik terhapus/kosong.
  - *Contoh Nyata (`Kode 4.24`):* `LEFT JOIN user u ON ll.id_user = u.id_user`
  - *Menjadi Fungsi Apa:* Menampilkan seluruh rekaman forensik keamanan di tabel `log_login` termasuk upaya gagal masuk oleh username tak dikenal yang tidak memiliki `id_user` di tabel `user`.

### KELOMPOK 10: JAVASCRIPT, AJAX & DOM CLIENT-SIDE
- **`const`** : Mendeklarasikan variabel referensi TETAP (*block-scoped*) yang identitas rujukannya tidak boleh ditimpa ulang di dalam blok skrip.
  - *Contoh Nyata (`Kode 4.53` purwarupa `sw.js`):* `const CACHE_NAME = 'kasir-cache-v5';`
  - *Menjadi Fungsi Apa:* Mengunci nama versi kontainer *Cache Storage* pada purwarupa *Service Worker*; pada versi final *Cutover*, nilainya diselaraskan menjadi `'smandamart-appshell-v1'`.
  - *Contoh Nyata (`Kode 4.54` purwarupa `idb-manager.js`):* `const DB_NAME = 'kasir-offline-db';`
  - *Menjadi Fungsi Apa:* Mendefinisikan nama konstan pangkalan data NoSQL lokal peramban saat tahap purwarupa sebelum dibersihkan total saat transisi ke *Pure SQL*.
- **`let`** : Mendeklarasikan variabel DINAMIS (*block-scoped*) yang nilainya memang dirancang terus berubah selama interaksi kasir berjalan.
  - *Contoh Nyata (`warung no offline/kasir.js:4`):* `let cart = [];`
  - *Menjadi Fungsi Apa:* Menjadi wadah larik keranjang belanja di memori peramban yang terus diperbarui isinya setiap kali kasir memindai barcode atau menghapus item.
- **`var`** : Deklarasi variabel JavaScript generasi lama (*function-scoped*) yang rentan *hoisting* dan perlahan digantikan oleh `const` / `let`.
  - *Contoh Nyata (`warung no offline/modules/barang/index.php:954`):* `var tooltipTriggerList = [].slice.call(document.querySelectorAll('[title]'));`
  - *Menjadi Fungsi Apa:* Masih muncul pada inisialisasi komponen *tooltip* Bootstrap bawaan tabel data barang, berbeda dari kode skrip kasir baru yang konsisten memakai `const` dan `let`.
- **`async function`** : Menandai suatu fungsi berjalan secara asinkron tanpa memblokir antarmuka utama dan selalu mengembalikan sebuah objek *Promise*.
  - *Contoh Nyata (`Kode 4.54` purwarupa `idb-manager.js`):* `init: async function() {`
  - *Menjadi Fungsi Apa:* Menandai metode inisialisasi IndexedDB purwarupa agar pembukaan pangkalan data peramban berjalan di latar belakang tanpa membekukan layar tombol kasir.
  - *Contoh Nyata (`warung no offline/kasir.php:304`):* `window.addEventListener('load', async () => {`
  - *Menjadi Fungsi Apa:* Menjalankan pembersihan *Service Worker* usang serta pendaftaran *App Shell* baru secara asinkron tepat setelah halaman kasir selesai dimuat.
- **`await`** : Menunda eksekusi baris kode berikutnya di dalam blok `async` sampai hasil *Promise* selesai diterima secara bersih.
  - *Contoh Nyata (`warung no offline/kasir.php:306`):* `const regs = await navigator.serviceWorker.getRegistrations();`
  - *Menjadi Fungsi Apa:* Memastikan peramban selesai menghimpun daftar seluruh *Service Worker* lama lebih dahulu sebelum loop penghapusan versi usang dijalankan.
- **`fetch()`** : Antarmuka AJAX modern berbasis *Promise* untuk mengirim maupun menerima permintaan jaringan HTTP di latar belakang.
  - *Contoh Nyata (`Kode 4.55` purwarupa `sync-manager.js`):* `const response = await fetch('sync.php', {`
  - *Menjadi Fungsi Apa:* Mengirimkan satu per satu antrean transaksi luring purwarupa lewat permintaan HTTP POST asinkron ke endpoint peladen `sync.php`.
  - *Contoh Nyata (`warung no offline/sw.js:55`):* `fetch(req).catch(() => new Response(..., { status: 503 }))`
  - *Menjadi Fungsi Apa:* Meneruskan seluruh permintaan navigasi halaman PHP versi final *Cutover* langsung ke jaringan peladen SQL (*Network-Only*), bukan dari salinan cache lokal.
- **`JSON.stringify()`** : Mengubah objek JavaScript di memori menjadi string teks JSON agar bisa dikirim lewat body permintaan HTTP.
  - *Contoh Nyata (`Kode 4.55` purwarupa `sync-manager.js`):* `body: new URLSearchParams({ action: 'sync_transaction', data: JSON.stringify(item) })`
  - *Menjadi Fungsi Apa:* Mengubah objek data belanja luring purwarupa (`item`) menjadi string JSON terformat agar bisa dikirimkan dalam parameter POST `'data'` menuju endpoint `sync.php`.
- **`JSON.parse()`** : Mengonversi teks balasan JSON mentah dari peladen kembali menjadi objek atau array JavaScript aktif siap diolah DOM.
  - *Contoh Nyata (`warung no offline/modules/barang/index.php:983`):* `const results = JSON.parse(currentRequest.responseText);`
  - *Menjadi Fungsi Apa:* Memecah teks JSON hasil pencarian barang dari server agar dapat di-looping dan ditampilkan sebagai daftar saran otomatis (*autocomplete*) pada input pencarian.
- **`event.preventDefault()`** : Mencegah aksi bawaan elemen peramban (seperti *reload* halaman otomatis ketika tombol submit atau tombol `Enter` ditekan).
  - *Contoh Nyata (`warung no offline/kasir.js:423`):* `e.preventDefault();`
  - *Menjadi Fungsi Apa:* Menghentikan perilaku pengiriman form standar saat kasir menekan `Enter` pada kolom scan barcode sehingga skrip langsung memanggil endpoint AJAX pencarian barang tanpa me-refresh layar.
- **`onclick="..." (Event Handler HTML Inline)`** : Atribut HTML yang mengaitkan peristiwa klik pengguna langsung ke panggilan fungsi JavaScript atau dialog konfirmasi peramban.
  - *Contoh Nyata (`Kode 4.49`):* `<button class="btn btn-outline-primary btn-sm" onclick="switchCamera()">Ganti Kamera</button>`
  - *Menjadi Fungsi Apa:* Menjalankan fungsi `switchCamera()` ketika kasir mengetuk tombol di dalam modal pemindai barcode ponsel untuk beralih antara kamera depan dan belakang secara instan.
  - *Contoh Nyata (`Kode 4.51`):* `<a class="nav-link" href="logout.php" onclick="return confirm('Yakin ingin keluar?');"><i class="bi bi-power"></i> Logout</a>`
  - *Menjadi Fungsi Apa:* Menahan tautan keluar di bilah navigasi bawah ponsel melalui kata kunci `return`; jika kasir menekan Batal (`false`), navigasi ke `logout.php` urung dieksekusi sehingga transaksi yang belum selesai tetap aman.

### KELOMPOK 11: ARSITEKTUR PWA, MANIFEST, *SERVICE WORKER* & *CUTOVER INDEXEDDB*
- **`start_url & display (manifest.json)`** : Properti kunci *Web App Manifest* yang menentukan URL pembuka saat ikon dipasang dan menghilangkan bilah navigasi peramban (`standalone`) layaknya aplikasi asli.
  - *Contoh Nyata (`Kode 4.52` purwarupa `manifest.json`):* `"start_url": "./kasir.php",`
  - *Menjadi Fungsi Apa:* Pada manifes awal purwarupa, mengarahkan ikon aplikasi terinstal agar membuka halaman `kasir.php` dalam mode `standalone` tanpa bilah URL Chrome; pada versi *Cutover* (`warung no offline/manifest.json`), rutenya diperbarui ke `index.php` agar mencakup semua peran SMANDAMART.
- **`navigator.serviceWorker.register()`** : Mendaftarkan berkas pekerja latar belakang `sw.js` agar aplikasi web memenuhi syarat instalasi lintas perangkat PWA (*portabilitas*).
  - *Contoh Nyata (`warung no offline/footer.php:13`, `login.php:266`, `kasir.php:312`):* `navigator.serviceWorker.register('<?= BASE_URL ?>sw.js', { scope: '<?= BASE_URL ?>' })`
  - *Menjadi Fungsi Apa:* Memasang pengendali *App Shell* terpusat dari root proyek bagi seluruh pengguna (Login, Admin, Gudang, Kasir) sehingga aplikasi terpasang seragam di Windows maupun Android.
- **`caches.open() & caches.keys()`** : Mengelola penyimpanan lokal `Cache Storage` hanya untuk aset statis *App Shell* dan menghapus kontainer versi usang tanpa menyentuh data transaksi.
  - *Contoh Nyata (`Kode 4.53` purwarupa `sw.js`):* `caches.keys().then((keys) => Promise.all(`
  - *Menjadi Fungsi Apa:* Menyisir seluruh nama cache tersimpan pada fase *activate* purwarupa untuk membersihkan kontainer cache versi lawas; pada versi final *Cutover* (`warung no offline/sw.js:15`), strategi diubah murni menjadi penyimpanan aset antarmuka `APP_SHELL_ASSETS` saja.
- **`event.respondWith()`** : Mencegat setiap lalu lintas permintaan HTTP di peramban untuk dikendalikan peruteannya lewat *Service Worker*.
  - *Contoh Nyata (`warung no offline/sw.js:54`):* `event.respondWith(fetch(req).catch(() => new Response(..., { status: 503 })));`
  - *Menjadi Fungsi Apa:* Memaksa seluruh permintaan halaman `.php` dan API transaksi wajib menembak langsung ke peladen SQL (*Network-Only Pure SQL*) agar kasir tidak pernah melihat angka stok atau saldo hutang basi dari cache.
- **`window.indexedDB.open() & deleteDatabase()`** : Basis data NoSQL lokal peramban yang diuji pada fase purwarupa (`Kode 4.54`), lalu dihapus pada fase final *Cutover* demi keutuhan integritas tunggal *Pure SQL*.
  - *Contoh Nyata (`Kode 4.54` purwarupa `idb-manager.js`):* `const request = indexedDB.open(DB_NAME, DB_VERSION);`
  - *Menjadi Fungsi Apa:* Pada fase purwarupa awal, membuka pangkalan data `kasir-offline-db` berversi 2 di peramban guna menampung cadangan transaksi luring sementara sebelum disinkronkan.
  - *Contoh Nyata (`warung no offline/kasir.php:320` *Cutover*):* `indexedDB.deleteDatabase('kasir-offline-db');`
  - *Menjadi Fungsi Apa:* Pada versi akhir *Cutover*, otomatis menyapu bersih pangkalan data `kasir-offline-db` dari peramban seluruh perangkat koperasi guna meniadakan risiko konflik stok konsinyasi maupun penjualan ganda (*overselling*).
- **`navigator.onLine`** : Properti boolean bawaan peramban yang membaca ketersediaan jaringan perangkat pada suatu waktu.
  - *Contoh Nyata (`Kode 4.55` purwarupa `sync-manager.js`):* `isOnline: navigator.onLine,`
  - *Menjadi Fungsi Apa:* Pada tahap purwarupa, mendeteksi pulihnya sinyal daring agar fungsi `syncData()` otomatis mengunggah antrean transaksi dari IndexedDB ke peladen.
  - *Contoh Nyata (`warung no offline/kasir.js:70` *Cutover Fail-Closed*):* `if (!navigator.onLine) { alert('Koneksi jaringan ke peladen terputus...'); return; }`
  - *Menjadi Fungsi Apa:* Pada arsitektur final *Pure SQL*, bertransformasi menjadi gerbang pengaman *fail-closed* yang menampilkan spanduk peringatan `#connection-warning` sekaligus memblokir transaksi bayar ketika perangkat luring.

### KELOMPOK 12: OOP (*OBJECT ORIENTED PROGRAMMING*) & STRUKTUR KELAS
- **`class`** : Cetak biru pemrograman berorientasi objek yang menyatukan properti data dan metode perilaku terkait ke dalam satu modul logika bersih.
  - *Contoh Nyata (`warung no offline/includes/auth.php:6`):* `class Auth {`
  - *Menjadi Fungsi Apa:* Menyatukan logika autentikasi login, batas percobaan *brute force*, pembaruan sesi, serta verifikasi otorisasi peran ke dalam satu kelas terstruktur.
- **`new`** : Kata kunci pencipta *instance* objek nyata di memori berdasarkan cetak biru `class` agar properti dan fungsinya bisa dipakai.
  - *Contoh Nyata (`Kode 4.3` & `Kode 4.28`):* `$database = new Database();`
  - *Menjadi Fungsi Apa:* Menciptakan objek pengelola koneksi basis data di awal halaman kasir (`Kode 4.28`) maupun objek `$auth = new Auth()` (`Kode 4.3`) sebelum otorisasi dan kueri dijalankan.
- **`public`** : Penentu hak akses terbuka bagi metode atau properti kelas agar dapat dipanggil dari skrip modul mana pun di luar tubuh kelas.
  - *Contoh Nyata (`Kode 4.26`):* `public function logout() {`
  - *Menjadi Fungsi Apa:* Membuka metode `logout()` secara publik di kelas `Auth` agar halaman logout milik admin, kasir, maupun staf gudang sama-sama dapat mengeksekusi penghancuran sesi terpadu.
- **`private`** : Penentu hak akses tertutup agar properti maupun fungsi sensitif hanya dapat dijalankan dari dalam kelas pemiliknya sendiri.
  - *Contoh Nyata (`warung no offline/includes/auth.php:86`):* `private function logLogin($user_id, $nama_user, $status, $keterangan = '') {`
  - *Menjadi Fungsi Apa:* Melindungi metode perekam ke tabel `log_login` agar skrip luar tidak dapat menyuntikkan jejak audit masuk palsu secara sembarangan.
- **`function` (Deklarasi Fungsi Pembantu Modular)** : Membungkus blok algoritma atau kueri statistik yang sering dipakai ulang ke dalam satu fungsi bernama yang menerima parameter input.
  - *Contoh Nyata (`Kode 4.25`):* `function getActivityStats($db, $filters) {`
  - *Menjadi Fungsi Apa:* Memisahkan kueri kompleks penghitung jumlah aktivitas hari ini, jumlah user unik, aktivitas login, dan aksi tambah data ke dalam satu fungsi modular bersih bagi dasbor *Audit Trail* admin.
- **`__construct()`** : Metode khusus (*Magic Method*) di dalam class yang otomatis dijalankan pertama kali tepat ketika objek diciptakan melalui kata kunci `new`.
  - *Contoh Nyata (`warung no offline/includes/auth.php:9`):* `public function __construct() { $this->db = (new Database())->getConnection(); }`
  - *Menjadi Fungsi Apa:* Otomatis menginisialisasi koneksi PDO database milik kelas `Auth` seketika `$auth = new Auth()` dipanggil tanpa memanggil prosedur penghubung tambahan.
- **`json_encode() & json_decode()`** : Jembatan serialisasi format pertukaran data timbal balik antara PHP di sisi peladen dan JavaScript di sisi peramban.
  - *Contoh Nyata (`Kode 4.56` purwarupa `sync.php`):* `$transaction = json_decode($_POST['data'] ?? '', true);`
  - *Menjadi Fungsi Apa:* Mengurai kembali teks payload JSON transaksi yang dikirim peramban selama pengujian sinkronisasi purwarupa menjadi array asosiatif PHP (parameter `true`) siap sisip ke tabel penjualan.
  - *Contoh Nyata (`warung no offline/ajax_kasir.php:18`):* `echo json_encode(array_merge($response, $data));`
  - *Menjadi Fungsi Apa:* Mengubah larik PHP hasil keranjang atau pembayaran kasir final menjadi teks JSON agar jQuery dapat memutakhirkan layar kasir tanpa muat ulang halaman.
- **`PRIMARY KEY vs FOREIGN KEY`** : `PRIMARY KEY` menjamin identitas baris tunggal yang unik, sedangkan `FOREIGN KEY` menjaga integritas referensial antartabel InnoDB.
  - *Contoh Nyata (`warung no offline/skema_db.sql:437`):* `ADD CONSTRAINT barang_ibfk_1 FOREIGN KEY (id_pemilik) REFERENCES pemilik_barang_titipan (id_pemilik);`
  - *Menjadi Fungsi Apa:* Mengikat setiap barang konsinyasi di tabel `barang` agar wajib menunjuk ke ID mitra penitip yang benar-benar terdaftar di tabel `pemilik_barang_titipan`.

### INDEKS PELACAKAN LENGKAP 56 DAFTAR KODE BAB IV (KODE 4.1 - 4.56)
| No. Kode | Judul Kode Implementasi (Bab IV) | Kelompok & Simbol Pembahas |
| :--- | :--- | :--- |
| `Kode 4.1` | Implementasi Filter Query dan Ekspor CSV pada Halaman Log Login | Kel. 01 (`=`, `==`), Kel. 06 (`$_GET`), Kel. 07 (`fetchAll`) |
| `Kode 4.2` | Implementasi Agregasi Data Penjualan dan Stok pada Dashboard Admin | Kel. 03 (`::`), Kel. 07 (`execute`) |
| `Kode 4.3` | Implementasi Validasi Akses dan Inisialisasi Data pada Halaman Kasir | Kel. 03 (`->`), Kel. 04 (`.`), Kel. 12 (`new`) |
| `Kode 4.4` | Implementasi Hak Akses Void dan Pemulihan Stok oleh Administrator | Kel. 01 (`!=`), Kel. 04 (`+`), Kel. 06 (`$_GET`), Kel. 07 (`beginTransaction`) |
| `Kode 4.5` | Implementasi Filter Pencarian dan Pengambilan Data Barang | Kel. 01 (`===`), Kel. 05 (`&&`) |
| `Kode 4.6` | Implementasi Penyimpanan dan Validasi Tambah Barang | Kel. 05 (`\|\|`) |
| `Kode 4.7` | Implementasi Transaksi Pembaruan Stok Barang | Kel. 01 (`==`), Kel. 05 (`\|\|`) |
| `Kode 4.8` | Implementasi Manajemen Data dan Agregasi Pemilik Titipan | Kel. 01 (`===`), Kel. 06 (`$_POST`) |
| `Kode 4.9` | Implementasi Filter Dinamis dan Kalkulasi Barang Titipan | Kel. 05 (`!`), Kel. 09 (`LEFT JOIN`) |
| `Kode 4.10` | Implementasi Subkueri Agregasi Saldo Hutang Titipan | Kel. 07 (`fetchAll`), Kel. 09 (`INNER JOIN`) |
| `Kode 4.11` | Implementasi Validasi dan Pencatatan Pembayaran Titipan | Kel. 04 (`-`), Kel. 06 (`$_POST`), Kel. 08 (`number_format`) |
| `Kode 4.12` | Implementasi Filter Periode dan Relasi Riwayat Pembayaran | Kel. 02 (`?`), Kel. 07 (`execute`) |
| `Kode 4.13` | Implementasi Filter Agregasi dan Relasi Data Pengeluaran | Kel. 07 (`prepare`), Kel. 09 (`COUNT(*) vs SUM()`) |
| `Kode 4.14` | Implementasi Form Input dan Sanitasi Tambah Pengeluaran | Kel. 06 (`$_SERVER`) |
| `Kode 4.15` | Implementasi Deteksi Duplikasi dan Modifikasi Metode Bayar | Kel. 02 (`? dan :`) |
| `Kode 4.16` | Implementasi Filter Dinamis dan Pengelompokan Tren Penjualan | Kel. 02 (`switch ... case`), Kel. 07 (`fetchAll`) |
| `Kode 4.17` | Implementasi Kondisional Kueri Agregasi dan Valuasi Stok | Kel. 07 (`fetch`), Kel. 09 (`COALESCE`) |
| `Kode 4.18` | Implementasi Sinkronisasi dan Penggabungan Memori Laporan Kas | Kel. 03 (`=>`), Kel. 04 (`+=`) |
| `Kode 4.19` | Implementasi Integrasi Kueri Detail Penjualan dan Kalkulasi Laba | Kel. 04 (`.`), Kel. 09 (`INNER JOIN`) |
| `Kode 4.20` | Implementasi Isolasi Kueri HPP dan Kalkulasi Neraca Laba Rugi | Kel. 07 (`fetch`), Kel. 09 (`COALESCE`) |
| `Kode 4.21` | Implementasi Sub-Kueri Perhitungan Kinerja dan Keterlibatan Pengguna | Kel. 09 (`DATE() & CURDATE()`) |
| `Kode 4.22` | Implementasi Optimasi Paginasi dan Limitasi Kueri Tabel Pengguna | Kel. 07 (`prepare`), Kel. 09 (`COUNT(*) vs SUM()`) |
| `Kode 4.23` | Implementasi Transaksi Atomik dan Fungsi Enkripsi Profil Pengguna Baru | Kel. 07 (`commit`, `rollBack`), Kel. 08 (`password_hash`) |
| `Kode 4.24` | Implementasi Filter Kueri Forensik Login dan Konversi Manipulasi Waktu | Kel. 09 (`LEFT JOIN`) |
| `Kode 4.25` | Implementasi Moduler Pemeringkatan Top User dan Agregasi Dasbor Log | Kel. 09 (`DATE() & CURDATE()`), Kel. 12 (`function`) |
| `Kode 4.26` | Implementasi Pencatatan Sesi Keluar dan Penghancuran Memori | Kel. 03 (`::`, `$this->`), Kel. 12 (`public`) |
| `Kode 4.27` | Implementasi Keamanan Sesi dan Logika Kutipan Acak pada Dashboard Kasir | Kel. 05 (`!`) |
| `Kode 4.28` | Implementasi Validasi dan Referensi Data pada Halaman Kasir | Kel. 03 (`->`), Kel. 06 (`exit()`), Kel. 12 (`new`) |
| `Kode 4.29` | Logika Pembatasan Filter Riwayat Transaksi Khusus Kasir | Kel. 01 (`=`), Kel. 02 (`??`) |
| `Kode 4.30` | Implementasi Pembatalan Transaksi dan Pemulihan Stok Barang | Kel. 01 (`!=`), Kel. 06 (`$_GET`), Kel. 07 (`try ... catch`) |
| `Kode 4.31` | Logika Otorisasi Lintas Aktor pada Modul Laporan Penjualan | Kel. 02 (`??`), Kel. 05 (`!`), Kel. 07 (`new PDO`) |
| `Kode 4.32` | Logika Penolakan Akses Laporan Stok untuk Aktor Kasir | Kel. 05 (`!`) |
| `Kode 4.33` | Prosedur Penghentian Sesi (Logout) untuk Aktor Kasir | Kel. 01 (`===`) |
| `Kode 4.34` | Logika Perutean Pasca-Otentikasi Khusus untuk Aktor Gudang pada Modul Login | Kel. 02 (`switch ... case`) |
| `Kode 4.35` | Implementasi Isolasi Hak Akses Tingkat Gudang pada Dashboard | Kel. 03 (`::`), Kel. 05 (`!`) |
| `Kode 4.36` | Inisialisasi Token CSRF dan Manajemen Hak Akses pada Modul Data Barang | Kel. 06 (`header`), Kel. 08 (`random_bytes & bin2hex`) |
| `Kode 4.37` | Logika Validasi Formulir dan Sanitasi Data pada Halaman Tambah Barang | Kel. 01 (`=`), Kel. 02 (`? dan :`), Kel. 05 (`\|\|`) |
| `Kode 4.38` | Logika Kueri Agregasi Metrik Valuasi pada Laporan Stok | Kel. 07 (`prepare`), Kel. 09 (`COALESCE`) |
| `Kode 4.39` | Logika Validasi Penyesuaian Stok Terintegrasi AJAX | Kel. 01 (`==`), Kel. 07 (`beginTransaction`) |
| `Kode 4.40` | Implementasi Manajemen Data dan Agregasi Pemilik Titipan (Modul Gudang) | Kel. 06 (`$_POST`) |
| `Kode 4.41` | Implementasi Filter Dinamis dan Kalkulasi Barang Titipan (Modul Gudang) | Kel. 05 (`!`), Kel. 09 (`LEFT JOIN`) |
| `Kode 4.42` | Implementasi Subkueri Agregasi Saldo Hutang Titipan (Modul Gudang) | Kel. 09 (`COALESCE`, `INNER JOIN`) |
| `Kode 4.43` | Implementasi Validasi dan Pencatatan Pembayaran Titipan (Modul Gudang) | Kel. 04 (`-`), Kel. 06 (`$_POST`), Kel. 08 (`number_format`) |
| `Kode 4.44` | Implementasi Filter Periode dan Relasi Riwayat Pembayaran (Modul Gudang) | Kel. 02 (`?`), Kel. 07 (`execute`) |
| `Kode 4.45` | Prosedur Penghentian Sesi (Logout) untuk Aktor Gudang | Kel. 01 (`===`) |
| `Kode 4.46` | Formulir Autentikasi dan CSS Responsif Login Mobile | Kel. 03 (`::`) |
| `Kode 4.47` | Logika PHP dan Grid Tombol Aksi Dasbor Kasir Mobile | Kel. 06 (`$_SESSION`) |
| `Kode 4.48` | Bilah Status Agregasi dan Input Scanner Transaksi Kasir Mobile | Kel. 03 (`->`) |
| `Kode 4.49` | Implementasi Modal Pemindai Barcode Kamera Ponsel | Kel. 10 (`onclick="..."`) |
| `Kode 4.50` | Pembatasan Hak Akses Kasir dan Kueri SQL Riwayat Hari Ini | Kel. 01 (`==`), Kel. 04 (`.=`) |
| `Kode 4.51` | Pemicu Konfirmasi Logout pada Navigasi Bawah dan Penanganan Sesi | Kel. 10 (`onclick="..."`) |
| `Kode 4.52` | Konfigurasi Web App Manifest (manifest.json) | Kel. 11 (`start_url & display`) |
| `Kode 4.53` | Implementasi Siklus Hidup dan Strategi Caching Service Worker (sw.js) | Kel. 01 (`!==`), Kel. 10 (`const`), Kel. 11 (`caches.open()`) |
| `Kode 4.54` | Inisialisasi Object Store dan Penyimpanan Transaksi Luring pada IndexedDB | Kel. 10 (`const`, `async`), Kel. 11 (`window.indexedDB`) |
| `Kode 4.55` | Implementasi Deteksi Koneksi dan Sinkronisasi Otomatis Antrean Transaksi | Kel. 03 (`this.`), Kel. 10 (`fetch()`, `JSON.stringify()`), Kel. 11 (`navigator.onLine`) |
| `Kode 4.56` | Prosedur Pemrosesan Sinkronisasi Transaksi Luring pada Sisi Peladen (sync.php) | Kel. 03 (`=>`), Kel. 06 (`header`), Kel. 07 (`lastInsertId()`), Kel. 12 (`json_decode`) |


---

# BAGIAN 2: KOTAK DETAIL PENJELASAN 54 SINTAKS KODING PROYEK WARUNG
> 📘 **Gunakan bagian ini jika penguji meminta penjelasan mendalam, bedah baris kode nyata, dan skrip jawaban lisan resmi!**


## ==============================================================================
## MODUL 1: OPERATOR & LOGIKA DASAR
## ==============================================================================

### [01] Operator Strict Equality (===) — Kenapa Tiga Tanda Sama Dengan?
- **Bahasa / Lingkungan:** PHP & JavaScript
- **Frekuensi Kemunculan:** 330 kali di proyek warung
- **Lokasi Berkas di `warung/`:** `index.php:2, modules/penjualan/kasir.php:15, assets/js/main.js:95`

**Contoh Potongan Kode Nyata:**
```php
if ($auth->getLevel() === 'kasir') {
    // Buka antarmuka kasir
}
```

**1. Mengapa Ditulis Begini? (Analisis Logika & Arsitektur):**
Tiga tanda sama dengan (===) disebut 'Strict Equality' (Identitas Mutlak). Operator ini membandingkan NILAI sekaligus TIPE DATA kedua belah pihak secara ketat. Berbeda dengan dua tanda sama dengan (==) yang melakukan 'Type Juggling' (konversi tipe data otomatis secara implisit), operator '===' mencegah bug fatal di mana angka 0, string kosong '', boolean false, atau null dianggap sama. Dalam sistem kasir, membandingkan status atau hak akses dengan '==' sangat berbahaya karena '0' == false menghasilkan true, sehingga kasir tanpa izin berpotensi lolos autentikasi.

**2. Skrip Jawaban Lisan ke Dewan Penguji:**
> "Izin menjelaskan Dewan Penguji, alasan saya menggunakan tiga tanda sama dengan (===) adalah untuk menerapkan Strict Comparison. Operator ini memastikan komparasi tidak hanya mencocokkan nilainya, melainkan juga memvalidasi tipe datanya secara absolut tanpa konversi implisit (Type Juggling) PHP. Hal ini krusial pada modul autentikasi kasir agar nilai boolean false atau integer 0 tidak salah diinterpretasikan sebagai string kosong atau null yang dapat menimbulkan celah eskalasi hak akses."

**3. Celah Ujian / Jebakan Dewan Penguji:**
> ⚠️ **Perhatian Sidang:** Penguji sering menguji: 'Apa yang terjadi jika $role berisi integer 0 lalu dibandingkan dengan string kosong "" menggunakan == vs ===?' (Jawab: dengan == hasilnya TRUE karena PHP mengonversi string ke integer 0; sedangkan dengan === hasilnya FALSE karena tipenya integer vs string).

---

### [02] Operator Loose Equality (==) — Kenapa Dua Tanda Sama Dengan & Kapan Bahaya?
- **Bahasa / Lingkungan:** PHP & JavaScript
- **Frekuensi Kemunculan:** 643 kali di proyek warung
- **Lokasi Berkas di `warung/`:** `index.php:2, modules/barang/index.php:45`

**Contoh Potongan Kode Nyata:**
```php
if ($status == 'aktif') {
    // Tampilkan barang yang berstatus aktif
}
```

**1. Mengapa Ditulis Begini? (Analisis Logika & Arsitektur):**
Dua tanda sama dengan (==) membandingkan nilai setelah mengonversi kedua operan ke tipe yang sama (Loose Comparison). Ini dipakai ketika tipe data input dari form atau URL (yang selalu bertipe string) ingin dicocokkan dengan angka integer atau enum database tanpa perlu casting manual. Namun, operator ini tidak boleh dipakai untuk verifikasi token keamanan atau hash sandi karena rentan terhadap kerentanan Type Juggling PHP.

**2. Skrip Jawaban Lisan ke Dewan Penguji:**
> "Izin menjelaskan, operator dua tanda sama dengan (==) melakukan komparasi nilai secara fleksibel (Loose Equality) di mana PHP secara otomatis melakukan type conversion antar operan. Saya menggunakannya pada pencocokan filter umum di mana nilai parameter GET bertipe string dicocokkan dengan nilai enum database. Namun untuk validasi hak akses dan keamanan token, saya membatasi hanya menggunakan strict equality (===)."

**3. Celah Ujian / Jebakan Dewan Penguji:**
> ⚠️ **Perhatian Sidang:** Penguji bisa bertanya: 'Kenapa Anda tidak mengganti semua == menjadi === di seluruh kode?' (Jawab: Karena input parameter dari URL ($_GET) dan form ($_POST) bertipe string, jika kolom database bertipe integer, komparasi === akan menghasilkan false kecuali dilakukan konversi tipe manual (int)$_GET['id']).

---

### [03] Operator Strict Inequality (!==) — Tidak Identik
- **Bahasa / Lingkungan:** PHP & JavaScript
- **Frekuensi Kemunculan:** 148 kali di proyek warung
- **Lokasi Berkas di `warung/`:** `assets/js/main.js:95, modules/penjualan/kasir.php:20`

**Contoh Potongan Kode Nyata:**
```php
if ($response.status !== 'success') {
    alert('Transaksi gagal diproses: ' + $response.message);
}
```

**1. Mengapa Ditulis Begini? (Analisis Logika & Arsitektur):**
Operator '!==' memastikan bahwa dua nilai TIDAK SAMA, baik dari segi nilai maupun tipe data. Operator ini sangat penting saat memverifikasi hasil fungsi seperti strpos() di PHP (yang mengembalikan false jika tidak ditemukan, atau integer 0 jika ditemukan di karakter pertama). Menggunakan '!=' pada strpos() akan memicu bug karena integer 0 dianggap false.

**2. Skrip Jawaban Lisan ke Dewan Penguji:**
> "Izin menjelaskan Dewan Penguji, operator '!==' adalah kebalikan dari strict equality, yaitu memastikan ketidaksamaan secara mutlak baik nilai maupun tipe datanya. Ini saya terapkan saat memeriksa respon API JSON dan hasil fungsi built-in seperti strpos() agar nilai false boolean tidak tertukar dengan indeks integer 0."

**3. Celah Ujian / Jebakan Dewan Penguji:**
> ⚠️ **Perhatian Sidang:** Penguji bertanya: 'Apa bedanya if (!val) dengan if (val !== false)?' (Jawab: !val mengevaluasi 0, '', null, undefined, dan false sebagai true. Sedangkan val !== false hanya mengecek jika nilainya secara eksplisit bukan boolean false).

---

### [04] Operator Null Coalescing (??) — Kenapa Tanda Tanya Dobel?
- **Bahasa / Lingkungan:** PHP 7.0+
- **Frekuensi Kemunculan:** 308 kali di proyek warung
- **Lokasi Berkas di `warung/`:** `config/constants.php:27, modules/penjualan/kasir.php:33, modules/user/log_login.php:29`

**Contoh Potongan Kode Nyata:**
```php
$filter_tanggal = $_GET['tanggal'] ?? '';
$limit = $_GET['limit'] ?? 50;
```

**1. Mengapa Ditulis Begini? (Analisis Logika & Arsitektur):**
Tanda tanya dobel (??) adalah Null Coalescing Operator yang diperkenalkan sejak PHP 7.0. Sintaks ini memeriksa apakah variabel/kunci array di sebelah kiri ada (isset) dan tidak bernilai NULL. Jika ada dan tidak null, ia mengembalikan nilai tersebut; jika tidak ada atau bernilai null, ia mengembalikan nilai default di sebelah kanan. Sintaks ini meringkas penulisan klasik 'isset($_GET['x']) ? $_GET['x'] : ''' menjadi satu baris bersih tanpa memicu warning E_WARNING: Undefined array key.

**2. Skrip Jawaban Lisan ke Dewan Penguji:**
> "Izin menjelaskan, operator tanda tanya ganda (??) adalah Null Coalescing Operator yang hadir di PHP 7+. Tujuannya adalah menangani input opsional dari parameter query string atau array tanpa menimbulkan PHP Warning 'Undefined array key'. Jika kunci tersebut dikirimkan oleh pengguna, maka nilainya dipakai; jika tidak dikirimkan atau nilainya null, sistem secara otomatis menetapkan nilai fallback default yang telah saya tentukan."

**3. Celah Ujian / Jebakan Dewan Penguji:**
> ⚠️ **Perhatian Sidang:** Penguji bertanya: 'Apa bedanya ?? dengan operator ternary ?:' (Jawab: Operator ternary '?:' menguji truthiness; jika nilainya 0 atau string kosong '', ternary akan mengambil nilai default di kanan. Sedangkan '??' hanya menguji apakah nilainya null atau belum di-set, jadi nilai 0 atau '' tetap dipertahankan).

---

### [05] Operator Ternary (?:) — Kondisi Satu Baris
- **Bahasa / Lingkungan:** PHP & JavaScript
- **Frekuensi Kemunculan:** 816 kali di proyek warung
- **Lokasi Berkas di `warung/`:** `assets/js/main.js:23, modules/dashboard/admin_dashboard.php:54`

**Contoh Potongan Kode Nyata:**
```php
$status_badge = ($row['stok'] > 5) ? 'badge-success' : 'badge-danger';
```

**1. Mengapa Ditulis Begini? (Analisis Logika & Arsitektur):**
Operator ternary adalah bentuk singkat dari struktur if-else untuk menghasilkan suatu ekspresi nilai secara inline. Strukturnya adalah (kondisi) ? ekspresi_true : ekspresi_false. Sangat ideal untuk menentukan class CSS, teks status badge, atau formatting output tampilan tanpa membuat blok if-else berjenjang yang memperpanjang naskah kode.

**2. Skrip Jawaban Lisan ke Dewan Penguji:**
> "Izin Dewan Penguji, operator ternary saya gunakan untuk conditional expression satu baris, terutama pada penentuan tampilan label status, warna badge antarmuka kasir, dan penomoran halaman dinamis agar kode lebih ringkas dan mudah dibaca tanpa mengorbankan performa."

**3. Celah Ujian / Jebakan Dewan Penguji:**
> ⚠️ **Perhatian Sidang:** Penguji bertanya: 'Bolehkah membuat ternary bersarang (nested ternary) di PHP 8?' (Jawab: PHP 8 melarang unparenthesized nested ternary karena membingungkan arah asosiatif; jika bersarang wajib menggunakan tanda kurung eksplisit).

---

### [06] Operator Objek (->) — Single Arrow / Akses Anggota Objek
- **Bahasa / Lingkungan:** PHP (OOP)
- **Frekuensi Kemunculan:** 1451 kali di proyek warung
- **Lokasi Berkas di `warung/`:** `index.php:11, config/database.php:129, includes/auth.php:25`

**Contoh Potongan Kode Nyata:**
```php
$stmt = $this->conn->prepare($query);
$auth->checkPermission(LEVEL_KASIR);
```

**1. Mengapa Ditulis Begini? (Analisis Logika & Arsitektur):**
Tanda panah tunggal (->) digunakan dalam pemrograman berorientasi objek (OOP) di PHP untuk mengakses properti (variabel milik objek) atau memanggil method (fungsi milik objek) dari sebuah instance class yang telah dibuat. Simbol ini mirip dengan operator titik (.) di Java, Python, atau JavaScript.

**2. Skrip Jawaban Lisan ke Dewan Penguji:**
> "Izin menjelaskan, simbol tanda panah tunggal (->) adalah Object Operator di PHP. Simbol ini digunakan untuk memanggil method atau mengakses properti dari sebuah instance class objek, seperti ketika instance objek database memanggil method prepare() untuk menyusun query atau memanggil method checkPermission() pada objek autentikasi."

**3. Celah Ujian / Jebakan Dewan Penguji:**
> ⚠️ **Perhatian Sidang:** Penguji bertanya: 'Kapan kita pakai -> dan kapan pakai :: (titik dua ganda)?' (Jawab: Tanda -> dipakai untuk memanggil instance method/properti dari objek yang sudah di-instansiasi via 'new', sedangkan :: dipakai untuk static method, constant class, atau parent class tanpa membuat instance objek).

---

### [07] Operator Asosiasi Array (=>) — Double Arrow / Pasangan Key-Value
- **Bahasa / Lingkungan:** PHP
- **Frekuensi Kemunculan:** 605 kali di proyek warung
- **Lokasi Berkas di `warung/`:** `modules/barang/index.php:88, assets/js/main.js:98, includes/functions.php:40`

**Contoh Potongan Kode Nyata:**
```php
$response = [
    'status' => 'success',
    'message' => 'Transaksi kasir berhasil disimpan',
    'invoice' => $no_faktur
];
```

**1. Mengapa Ditulis Begini? (Analisis Logika & Arsitektur):**
Tanda panah ganda (=>) digunakan untuk mendefinisikan array asosiatif di PHP, yaitu menghubungkan kunci (key/index bernama) dengan nilai (value)-nya. Selain itu, tanda ini digunakan dalam perulangan 'foreach ($items as $key => $item)' untuk mengekstrak indeks sekaligus datanya.

**2. Skrip Jawaban Lisan ke Dewan Penguji:**
> "Izin menjelaskan, simbol panah ganda (=>) adalah Array Association Operator di PHP. Simbol ini memetakan sebuah kunci (key) ke nilainya (value) pada struktur data Array Asosiatif, yang selanjutnya diserialisasi menjadi JSON untuk respon AJAX ke sisi klien kasir PWA."

**3. Celah Ujian / Jebakan Dewan Penguji:**
> ⚠️ **Perhatian Sidang:** Penguji bertanya: 'Apa bedanya array asosiatif dengan array terindeks (numerik)?' (Jawab: Array terindeks menggunakan angka berurutan 0, 1, 2... sedangkan array asosiatif menggunakan string deskriptif sebagai kuncinya).

---

### [08] Operator Penggabungan String (. dan .=) — Titik & Titik Sama Dengan
- **Bahasa / Lingkungan:** PHP
- **Frekuensi Kemunculan:** Ratusan kali di proyek warung
- **Lokasi Berkas di `warung/`:** `includes/functions.php:15, modules/user/log_login.php:38`

**Contoh Potongan Kode Nyata:**
```php
$query = "SELECT * FROM barang WHERE 1=1";
if (!empty($cari)) {
    $query .= " AND nama_barang LIKE ?";
}
```

**1. Mengapa Ditulis Begini? (Analisis Logika & Arsitektur):**
Di PHP, operator titik (.) digunakan khusus untuk penggabungan teks (String Concatenation), bukan tanda tambah (+). Operator '.=' adalah Concatenation Assignment yang menambahkan teks baru ke akhir variabel string yang sudah ada. Menggunakan tanda tambah (+) untuk string di PHP akan menyebabkan PHP mencoba mengonversinya menjadi angka aritmatika dan memicu Type Error di PHP 8.

**2. Skrip Jawaban Lisan ke Dewan Penguji:**
> "Izin menjelaskan, operator titik (.) dan titik-sama-dengan (.=) adalah string concatenation di PHP. Saya menggunakannya untuk menyusun klausa SQL dinamis secara bertahap berdasarkan filter yang dipilih pengguna, sehingga query hanya memuat filter yang benar-benar aktif tanpa merusak struktur sintaks SQL."

**3. Celah Ujian / Jebakan Dewan Penguji:**
> ⚠️ **Perhatian Sidang:** Penguji bertanya: 'Apa output dari echo "5" + "10" vs echo "5" . "10"?' (Jawab: "5" + "10" menghasilkan angka 15 karena operasi aritmatika, sedangkan "5" . "10" menghasilkan string "510" karena penggabungan teks).

---

### [09] Operator Logika (&&, ||, !) & Short-Circuit Evaluation
- **Bahasa / Lingkungan:** PHP & JavaScript
- **Frekuensi Kemunculan:** Ratusan kali di proyek warung
- **Lokasi Berkas di `warung/`:** `modules/penjualan/kasir.php:18, config/database.php:45`

**Contoh Potongan Kode Nyata:**
```php
if (isset($_SESSION['user_id']) && $_SESSION['level'] === 'admin') {
    // Berikan akses penuh ke menu pengaturan
}
```

**1. Mengapa Ditulis Begini? (Analisis Logika & Arsitektur):**
Operator && (AND), || (OR), dan ! (NOT) mengendalikan aliran logika. Fitur penting dari operator ini adalah 'Short-Circuit Evaluation'. Pada 'A && B', jika kondisi A bernilai false, PHP/JS TIDAK AKAN pernah mengeksekusi kondisi B karena hasilnya pasti false. Hal ini mencegah error fatal seperti memeriksa $_SESSION['level'] saat $_SESSION['user_id'] belum diset.

**2. Skrip Jawaban Lisan ke Dewan Penguji:**
> "Izin menjelaskan, saya menggunakan operator logika && dengan memanfaatkan prinsip Short-Circuit Evaluation. Kondisi isset($_SESSION['user_id']) diletakkan di sebelah kiri agar jika sesi belum aktif, sistem langsung berhenti mengevaluasi dan tidak memicu error saat mengakses indeks level pengguna di sebelah kanan."

**3. Celah Ujian / Jebakan Dewan Penguji:**
> ⚠️ **Perhatian Sidang:** Penguji bertanya: 'Apa bedanya && dengan operator AND kata (word AND) di PHP?' (Jawab: Simbol && memiliki tingkat prioritas / operator precedence lebih tinggi dibanding operator kata 'and', sehingga lebih aman dari kesalahan penugasan assignment $x = false and true).

---


## ==============================================================================
## MODUL 2: SUPERGLOBALS & PROTOKOL HTTP
## ==============================================================================

### [10] Superglobal $_POST — Kenapa Form & Transaksi Memakai POST?
- **Bahasa / Lingkungan:** PHP
- **Frekuensi Kemunculan:** 148 kali di proyek warung
- **Lokasi Berkas di `warung/`:** `modules/auth/login.php:38, modules/penjualan/proses.php:12, sync.php:15`

**Contoh Potongan Kode Nyata:**
```php
$username = trim($_POST['username'] ?? '');
$password = $_POST['password'] ?? '';
```

**1. Mengapa Ditulis Begini? (Analisis Logika & Arsitektur):**
Variabel $_POST adalah superglobal PHP yang menampung data yang dikirim melalui HTTP Request Body dengan metode POST. Alasan metode POST digunakan untuk login, transaksi kasir, dan perubahan data: 1) Data tidak terlihat pada address bar URL browser sehingga kata sandi tidak terekam di riwayat browsing atau log web server; 2) Tidak memiliki batasan panjang ketat seperti URL query string; 3) Mencegah eksekusi aksi transaksi ganda yang tidak disengaja oleh crawler mesin pencari (prinsip idempotensi HTTP).

**2. Skrip Jawaban Lisan ke Dewan Penguji:**
> "Izin Dewan Penguji, variabel superglobal $_POST digunakan untuk menerima data yang dikirim melalui HTTP Request Body. Saya memilih metode POST untuk autentikasi dan penyimpanan transaksi kasir karena data sensitif seperti password dan payload transaksi tidak boleh terpapar di URL query string, tidak tersimpan di riwayat browser, serta mematuhi spesifikasi RFC HTTP di mana operasi yang mengubah state basis data wajib menggunakan metode POST, bukan GET."

**3. Celah Ujian / Jebakan Dewan Penguji:**
> ⚠️ **Perhatian Sidang:** Penguji bertanya: 'Apakah data di $_POST sudah otomatis aman dari serangan SQL Injection dan XSS?' (Jawab: Belum! Data $_POST hanyalah payload masukan mentah; keamanan basis data tetap wajib menggunakan PDO Prepared Statements dan sanitasi output htmlspecialchars).

---

### [11] Superglobal $_GET — Kenapa Pencarian & Filter Memakai GET?
- **Bahasa / Lingkungan:** PHP
- **Frekuensi Kemunculan:** 162 kali di proyek warung
- **Lokasi Berkas di `warung/`:** `modules/barang/edit.php:28, modules/barang/index.php:31, modules/laporan/stok.php:15`

**Contoh Potongan Kode Nyata:**
```php
$id_barang = (int)($_GET['id'] ?? 0);
$keyword = trim($_GET['cari'] ?? '');
```

**1. Mengapa Ditulis Begini? (Analisis Logika & Arsitektur):**
Variabel $_GET menampung data dari URL Query String (seperti ?id=5&cari=kopi). Metode GET bersifat idempotent dan safe, artinya pemanggilan berulang kali tidak mengubah state data di server. Alasan GET dipakai untuk fitur cari, filter tanggal laporan, dan penomoran halaman (pagination): pengguna dapat menyalin link URL, membagikannya, me-reload halaman tanpa muncul dialog peringatan 'Confirm Form Resubmission', dan dapat di-bookmark secara langsung.

**2. Skrip Jawaban Lisan ke Dewan Penguji:**
> "Izin menjelaskan, variabel superglobal $_GET digunakan untuk menangani parameter query string pada URL. Saya menggunakannya untuk operasi read-only seperti pencarian barang, filter tanggal laporan, dan penomoran halaman karena metode GET memungkinkan URL di-bookmark dan di-refresh kembali oleh pengguna tanpa memicu peringatan browser Resubmit Form."

**3. Celah Ujian / Jebakan Dewan Penguji:**
> ⚠️ **Perhatian Sidang:** Penguji bertanya: 'Bolehkah aksi hapus barang (delete) memakai link <a href="hapus.php?id=5"> via GET?' (Jawab: SANGAT TIDAK DISARANKAN karena rentan serangan CSRF dan web crawler bisa memicu penghapusan otomatis tanpa konfirmasi; operasi delete seharusnya menggunakan form POST dengan token CSRF).

---

### [12] Superglobal $_SESSION — Manajemen Sesi Login & Hak Akses
- **Bahasa / Lingkungan:** PHP
- **Frekuensi Kemunculan:** 186 kali di proyek warung
- **Lokasi Berkas di `warung/`:** `index.php:17, modules/auth/login.php:52, includes/auth.php:30`

**Contoh Potongan Kode Nyata:**
```php
$_SESSION['user_id'] = $user['id_user'];
$_SESSION['username'] = $user['username'];
$_SESSION['level'] = $user['level'];
```

**1. Mengapa Ditulis Begini? (Analisis Logika & Arsitektur):**
HTTP adalah protokol yang tidak menyimpan status (Stateless). Untuk mengenali kasir yang berpindah-pindah halaman, PHP menggunakan Sesi. Data sesi disimpan secara aman di sisi server (dalam file session server), sementara browser kasir hanya menyimpan cookie bernama PHPSESSID yang berisi ID unik acak. Superglobal $_SESSION memungkinkan aplikasi mengingat siapa pengguna yang sedang aktif, apa tingkat hak aksesnya (kasir, gudang, admin), dan mencegah akses ilegal ke modul yang bukan wewenangnya.

**2. Skrip Jawaban Lisan ke Dewan Penguji:**
> "Izin menjelaskan, variabel superglobal $_SESSION digunakan untuk memelihara state login pengguna di atas protokol HTTP yang bersifat stateless. Data sensitif seperti level hak akses dan user_id disimpan di server, sedangkan browser klien hanya memegang token cookie PHPSESSID. Setiap kali halaman dimuat, sistem membaca $_SESSION untuk memverifikasi apakah kasir memiliki wewenang sah membuka modul tersebut."

**3. Celah Ujian / Jebakan Dewan Penguji:**
> ⚠️ **Perhatian Sidang:** Penguji bertanya: 'Apa yang harus dipanggil sebelum kita bisa membaca atau menulis variabel $_SESSION?' (Jawab: Wajib memanggil fungsi session_start() di baris paling atas sebelum ada output HTML yang dikirim ke browser).

---

### [13] Superglobal $_SERVER — Informasi Lingkungan Server & Header
- **Bahasa / Lingkungan:** PHP
- **Frekuensi Kemunculan:** 41 kali di proyek warung
- **Lokasi Berkas di `warung/`:** `config/constants.php:21, modules/auth/login.php:15`

**Contoh Potongan Kode Nyata:**
```php
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Proses hanya jika permintaan dikirim via metode POST
}
```

**1. Mengapa Ditulis Begini? (Analisis Logika & Arsitektur):**
Variabel $_SERVER berisi informasi yang disediakan oleh web server Apache/Nginx, seperti header permintaan, IP pengguna, nama host domain, jalur skrip, dan metode request HTTP yang sedang berjalan. Pengecekan $_SERVER['REQUEST_METHOD'] === 'POST' adalah pola baku untuk memisahkan logika tampilan formulir (GET) dengan logika pemrosesan data (POST) dalam satu file PHP.

**2. Skrip Jawaban Lisan ke Dewan Penguji:**
> "Izin menjelaskan, superglobal $_SERVER menyediakan metadata eksekusi dari web server Apache. Pemeriksaan $_SERVER['REQUEST_METHOD'] === 'POST' saya gunakan sebagai gerbang validasi (guard clause) untuk memastikan skrip pemrosesan transaksi hanya dieksekusi saat ada pengiriman data formulir yang sah, mencegah eksekusi liar dari akses langsung URL browser."

**3. Celah Ujian / Jebakan Dewan Penguji:**
> ⚠️ **Perhatian Sidang:** Penguji bertanya: 'Apakah nilai $_SERVER['REMOTE_ADDR'] (IP Address) bisa dipalsukan klien?' (Jawab: Bisa jika ada reverse proxy / Cloudflare; untuk membaca IP asli di belakang proxy perlu mengecek header HTTP_X_FORWARDED_FOR dengan validasi IP proxy terpercaya).

---

### [14] Fungsi header() — Pengalihan Halaman & Penetapan Tipe Konten
- **Bahasa / Lingkungan:** PHP
- **Frekuensi Kemunculan:** 31 kali di proyek warung
- **Lokasi Berkas di `warung/`:** `index.php:12, modules/auth/login.php:60, modules/barang/stok/ajax_update.php:15`

**Contoh Potongan Kode Nyata:**
```php
header('Content-Type: application/json; charset=utf-8');
header('Location: ' . BASE_URL . 'modules/penjualan/kasir.php');
exit();
```

**1. Mengapa Ditulis Begini? (Analisis Logika & Arsitektur):**
Fungsi header() digunakan untuk mengirimkan header HTTP mentah (raw HTTP headers) ke browser sebelum dokumen dikirim. Ada dua penggunaan utama di sistem warung: 1) 'Content-Type: application/json' untuk memberitahu browser bahwa respon adalah data JSON mentah untuk AJAX, bukan halaman HTML; 2) 'Location: ...' untuk melakukan HTTP 302 Redirect (pengalihan halaman) setelah login berhasil atau transaksi selesai diproses.

**2. Skrip Jawaban Lisan ke Dewan Penguji:**
> "Izin Dewan Penguji, fungsi header() bertugas memanipulasi header protokol HTTP. Pada endpoint AJAX kasir, saya menetapkan header Content-Type application/json agar browser mem-parsing output sebagai objek JSON murni. Sedangkan pada navigasi formulir, saya mengirim header Location untuk mengarahkan pengguna kembali ke halaman utama sesuai pola Post/Redirect/Get (PRG) guna mencegah duplikasi transaksi saat halaman di-refresh."

**3. Celah Ujian / Jebakan Dewan Penguji:**
> ⚠️ **Perhatian Sidang:** Penguji bertanya: 'Kenapa kadang muncul error "Headers already sent"?' (Jawab: Karena fungsi header() dipanggil setelah ada output karakter, spasi kosong, atau tag HTML yang sudah terlanjur terkirim ke browser).

---

### [15] Fungsi exit() / die() — Kenapa Wajib Ditulis Setelah header(Location)?
- **Bahasa / Lingkungan:** PHP
- **Frekuensi Kemunculan:** 67 kali di proyek warung
- **Lokasi Berkas di `warung/`:** `index.php:13, modules/penjualan/kasir.php:17, includes/auth.php:18`

**Contoh Potongan Kode Nyata:**
```php
if (!$auth->checkPermission(LEVEL_KASIR)) {
    header('Location: ' . BASE_URL . 'index.php?error=unauthorized');
    exit(); // SANGAT KRUSIAL!
}
```

**1. Mengapa Ditulis Begini? (Analisis Logika & Arsitektur):**
Fungsi exit() atau die() menghentikan eksekusi skrip PHP seketika pada baris tersebut. Ini adalah celah keamanan paling umum di kalangan mahasiswa: memanggil header('Location: ...') TANPA exit(). Di balik layar, header() hanya mengirimkan instruksi redirect ke browser, namun interpreter PHP di server TETAP MELANJUTKAN eksekusi kode di baris-baris bawahnya! Jika penyerang menggunakan cURL atau mematikan fitur auto-redirect di browser, ia tetap bisa melihat konten rahasia atau memicu aksi database di bawahnya. Menambahkan exit() menutup celah fatal ini.

**2. Skrip Jawaban Lisan ke Dewan Penguji:**
> "Izin menjelaskan Dewan Penguji, pemanggilan exit() setelah header('Location: ...') adalah best practice keamanan yang wajib diterapkan. Hal ini karena header redirect hanya memberikan instruksi pada browser klien, sedangkan interpreter PHP di server akan terus mengeksekusi baris kode di bawahnya sampai tuntas jika tidak dihentikan secara eksplisit oleh exit(). Dengan memanggil exit(), saya memastikan seluruh proses server terputus seketika dan data sensitif di bawahnya tidak dapat diakses."

**3. Celah Ujian / Jebakan Dewan Penguji:**
> ⚠️ **Perhatian Sidang:** Penguji bertanya: 'Apa bedanya exit() dan die() di PHP?' (Jawab: Secara internal di PHP, keduanya adalah alias identik dari bahasa C; die() sering menerima argumen string pesan sebelum berhenti, namun perilakunya sama persis).

---


## ==============================================================================
## MODUL 3: DATABASE, PDO & INTEGRITAS ACID
## ==============================================================================

### [16] Class PDO vs mysqli — Kenapa Arsitektur Memilih PDO?
- **Bahasa / Lingkungan:** PHP Data Objects
- **Frekuensi Kemunculan:** Dipakai di seluruh koneksi basis data warung
- **Lokasi Berkas di `warung/`:** `config/database.php:35, classes/Database.php:20`

**Contoh Potongan Kode Nyata:**
```php
$this->conn = new PDO(
    "mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=utf8mb4",
    DB_USER, DB_PASS,
    [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC
    ]
);
```

**1. Mengapa Ditulis Begini? (Analisis Logika & Arsitektur):**
Sistem warung menggunakan ekstensi PDO (PHP Data Objects) alih-alih ekstensi mysqli karena: 1) PDO mendukung Database Abstraction Layer (jika di masa depan koperasi ingin migrasi dari MariaDB/MySQL ke PostgreSQL, kode query prepared statement tetap kompatibel tanpa merombak total fungsi); 2) Dukungan Named Parameters (:id) yang lebih bersih; 3) Mekanisme Exception Error handling terpadu (PDOException); 4) Dukungan transaksi ACID (beginTransaction, commit, rollBack) yang konsisten dan handal.

**2. Skrip Jawaban Lisan ke Dewan Penguji:**
> "Izin Dewan Penguji, alasan arsitektur memilih PDO dibandingkan mysqli adalah karena PDO menyediakan antarmuka abstraksi basis data yang seragam, berorientasi objek murni, serta memiliki dukungan penanganan error berbasis Exception (PDOException). Selain itu, PDO menjamin konsistensi eksekusi transaksi basis data untuk menjaga integritas transaksi kasir sesuai prinsip ACID."

**3. Celah Ujian / Jebakan Dewan Penguji:**
> ⚠️ **Perhatian Sidang:** Penguji bertanya: 'Apa arti charset=utf8mb4 pada DSN PDO?' (Jawab: Mendukung penyimpanan karakter Unicode 4-byte secara penuh, termasuk emoji dan simbol khusus tanpa pemotongan data atau celah encoding injection).

---

### [17] PDO::prepare() — Prepared Statements & Pencegahan SQL Injection
- **Bahasa / Lingkungan:** PHP PDO
- **Frekuensi Kemunculan:** 160 kali di proyek warung
- **Lokasi Berkas di `warung/`:** `config/database.php:129, modules/penjualan/kasir.php:45, modules/barang/edit.php:38`

**Contoh Potongan Kode Nyata:**
```php
// CARA AMAN DENGAN PREPARED STATEMENT:
$stmt = $db->prepare("SELECT * FROM users WHERE username = ? AND password = ?");
$stmt->execute([$user_input, $pass_hash]);

// JANGAN PERNAH SEPERTI INI (SQL INJECTION VULNERABLE):
// $db->query("SELECT * FROM users WHERE username = '$user_input'");
```

**1. Mengapa Ditulis Begini? (Analisis Logika & Arsitektur):**
Fungsi prepare() memisahkan dua proses: tahap kompilasi struktur query SQL dan tahap pengiriman data parameter pengguna. Pada query biasa yang disambung (string concatenation), karakter kutip (') dari penyerang (seperti ' OR '1'='1) akan merusak struktur sintaks SQL di server basis data. Dengan prepared statement, server MariaDB mengompilasi cetak biru query terlebih dahulu dengan tanda tanya (?) sebagai placeholder. Ketika data pengguna dikirim via execute(), basis data memperlakukannya murni sebagai nilai data (literal data), bukan sebagai perintah kode SQL yang dapat dieksekusi. Ini mematikan 100% celah SQL Injection.

**2. Skrip Jawaban Lisan ke Dewan Penguji:**
> "Izin menjelaskan Dewan Penguji, method prepare() adalah mekanisme Prepared Statement untuk mencegah serangan SQL Injection secara mutlak. Mesin basis data membedakan secara tegas antara instruksi kode SQL dengan data input masukan pengguna. Simbol placeholder (?) menandai lokasi data yang belum terisi, dan saat nilai dikirimkan melalui execute(), MariaDB memperlakukannya murni sebagai data mentah tanpa pernah mengeksekusi karakter berbahaya di dalamnya sebagai perintah SQL."

**3. Celah Ujian / Jebakan Dewan Penguji:**
> ⚠️ **Perhatian Sidang:** Penguji bertanya: 'Jika query saya tidak menerima input dari pengguna (misal SELECT * FROM kategori), apakah tetap perlu pakai prepare() atau boleh query()?' (Jawab: Boleh menggunakan query() karena statis tanpa parameter, namun prepare() tetap baik untuk konsistensi kode).

---

### [18] PDOStatement::execute() — Eksekusi Query Terparameter
- **Bahasa / Lingkungan:** PHP PDO
- **Frekuensi Kemunculan:** 164 kali di proyek warung
- **Lokasi Berkas di `warung/`:** `config/database.php:134, modules/penjualan/kasir.php:48, sync.php:75`

**Contoh Potongan Kode Nyata:**
```php
$stmt->execute([
    $id_barang,
    $jumlah_beli,
    $harga_satuan,
    $subtotal
]);
```

**1. Mengapa Ditulis Begini? (Analisis Logika & Arsitektur):**
Method execute() mengeksekusi pernyataan SQL yang sebelumnya telah disiapkan oleh prepare(). Argumen yang dikirimkan adalah array nilai yang urutannya mencocokkan setiap placeholder (?) di dalam query. Method ini mengembalikan nilai boolean (true jika eksekusi basis data berhasil, atau false/throw exception jika terjadi pelanggaran integritas data seperti foreign key constraint atau duplikasi primary key).

**2. Skrip Jawaban Lisan ke Dewan Penguji:**
> "Izin menjelaskan, method execute() bertugas mengirimkan array parameter input ke mesin basis data untuk disisipkan ke dalam placeholder query yang telah dikompilasi sebelumnya. Pada proses transaksi kasir, method ini mengembalikan status keberhasilan eksekusi baris data penjualan."

**3. Celah Ujian / Jebakan Dewan Penguji:**
> ⚠️ **Perhatian Sidang:** Penguji bertanya: 'Apa yang terjadi jika jumlah elemen di array execute() tidak sama dengan jumlah tanda tanya (?) di prepare()?' (Jawab: PDO akan melempar PDOException dengan pesan 'Invalid parameter number: number of bound variables does not match number of tokens').

---

### [19] PDO::FETCH_ASSOC — Kenapa Mengambil Data Sebagai Array Asosiatif?
- **Bahasa / Lingkungan:** PHP PDO
- **Frekuensi Kemunculan:** 119 kali di proyek warung
- **Lokasi Berkas di `warung/`:** `includes/auth.php:25, modules/barang/edit.php:42, modules/dashboard/admin_dashboard.php:33`

**Contoh Potongan Kode Nyata:**
```php
$stmt->execute([$id]);
$barang = $stmt->fetch(PDO::FETCH_ASSOC);
// Diakses via nama kolom: $barang['nama_barang'], $barang['harga_jual']
```

**1. Mengapa Ditulis Begini? (Analisis Logika & Arsitektur):**
Konstanta FETCH_ASSOC menginstruksikan PDO agar mengembalikan baris data hanya dalam bentuk array asosiatif dengan nama kolom tabel sebagai kuncinya ($row['nama_barang']). Secara default tanpa FETCH_ASSOC, PDO menggunakan PDO::FETCH_BOTH yang mengembalikan array asosiatif SEKALIGUS array indeks numerik ($row[0] dan $row['nama_barang']). Ini menggandakan konsumsi memori RAM server PHP sebesar dua kali lipat untuk data yang sama. Menggunakan FETCH_ASSOC menghemat alokasi memori server dan membuat kode lebih ekspresif serta tahan terhadap perubahan urutan kolom di tabel basis data.

**2. Skrip Jawaban Lisan ke Dewan Penguji:**
> "Izin menjelaskan Dewan Penguji, konstanta PDO::FETCH_ASSOC saya gunakan untuk mengambil rekaman basis data dalam format array asosiatif murni. Hal ini mencegah overhead pemborosan memori RAM di server yang terjadi pada mode default FETCH_BOTH (yang menduplikasi indeks numerik dan string sekaligus). Selain itu, pengaksesan field menggunakan nama kolom ($row['nama_barang']) membuat kode tetap aman meskipun urutan kolom pada skema tabel basis data diubah di masa mendatang."

**3. Celah Ujian / Jebakan Dewan Penguji:**
> ⚠️ **Perhatian Sidang:** Penguji bertanya: 'Kapan kita menggunakan fetch() dan kapan fetchAll()?' (Jawab: fetch() mengambil 1 baris record secara hemat memori, ideal untuk verifikasi data tunggal atau perulangan while; sedangkan fetchAll() memuat seluruh baris hasil query ke dalam array memori sekaligus, cocok untuk tabel data berukuran kecil-menengah).

---

### [20] PDO::beginTransaction(), commit(), & rollBack() — Integritas Transaksi ACID Kasir
- **Bahasa / Lingkungan:** PHP PDO
- **Frekuensi Kemunculan:** 10 berkas inti di modul kasir & stok warung
- **Lokasi Berkas di `warung/`:** `modules/barang/stok/ajax_update.php:117-189, modules/penjualan/kasir.php:85, sync.php:60`

**Contoh Potongan Kode Nyata:**
```php
try {
    $db->beginTransaction(); // [1] KUNCI TRANSAKSI DIMULAI
    
    // 1. Simpan Header Penjualan
    $stmt1 = $db->prepare("INSERT INTO penjualan (no_faktur, total_harga) VALUES (?, ?)");
    $stmt1->execute([$no_faktur, $total]);
    $id_penjualan = $db->lastInsertId();
    
    // 2. Simpan Detail Item & Kurangi Stok Barang
    foreach ($items as $item) {
        $stmt2 = $db->prepare("INSERT INTO detail_penjualan (id_penjualan, id_barang, qty) VALUES (?, ?, ?)");
        $stmt2->execute([$id_penjualan, $item['id'], $item['qty']]);
        
        $stmt3 = $db->prepare("UPDATE barang SET stok = stok - ? WHERE id_barang = ?");
        $stmt3->execute([$item['qty'], $item['id']]);
    }
    
    $db->commit(); // [2] SIMPAN PERMANEN KARENA SEMUA BERHASIL
} catch (Exception $e) {
    $db->rollBack(); // [3] BATALKAN TOTAL JIKA ADA SATU SAJA YANG GAGAL!
    throw $e;
}
```

**1. Mengapa Ditulis Begini? (Analisis Logika & Arsitektur):**
Ini adalah jantung dari INTEGRITAS DATA pada aplikasi kasir transaksi keuangan. Dalam transaksi kasir dengan 5 item belanja: sistem harus menginsert 1 baris penjualan, 5 baris detail_penjualan, dan mengupdate stok 5 barang. Bayangkan jika di item ke-4 server mati atau stok barang tidak cukup. Tanpa transaksi, data penjualan sudah tercatat tetapi stok barang tidak terpotong (inkonsistensi data parah). Mekanisme Transaksi menjamin prinsip ACID: ATOMICITY (semua operasi sukses bersamaan, atau batal total bersamaan tanpa sisa), CONSISTENCY (integritas relasi tabel terjaga), ISOLATION (transaksi kasir A tidak saling tindih dengan kasir B), dan DURABILITY (data yang di-commit tersimpan permanen di disk MariaDB).

**2. Skrip Jawaban Lisan ke Dewan Penguji:**
> "Izin Dewan Penguji, ini adalah implementasi Database Transaction untuk menjamin Integritas Data Transaksi Kasir berdasarkan prinsip ACID (Atomicity, Consistency, Isolation, Durability). Pada saat kasir menekan tombol bayar, method beginTransaction() membekukan state basis data. Seluruh query penulisan faktur, rincian detail barang, dan pemotongan stok dieksekusi secara atomic. Jika seluruh operasi sukses, method commit() menyimpan perubahan secara permanen. Namun jika terjadi kegagalan sistem di tengah jalan, blok catch akan memicu rollBack() untuk membatalkan seluruh perubahan tanpa meninggalkan data yatim (orphaned records) ataupun ketidaksinkronan stok barang koperasi."

**3. Celah Ujian / Jebakan Dewan Penguji:**
> ⚠️ **Perhatian Sidang:** Penguji bertanya: 'Tabel MariaDB Anda jenis storage engine-nya apa? Apakah MyISAM mendukung transaksi ini?' (Jawab: Mesin tabel WAJIB menggunakan InnoDB, karena storage engine MyISAM TIDAK MENDUKUNG transaksi/foreign key; skema tabel warung menggunakan InnoDB).

---

### [21] PDO::lastInsertId() — Pengambilan ID Kunci Utama Auto-Increment
- **Bahasa / Lingkungan:** PHP PDO
- **Frekuensi Kemunculan:** 7 kali di proyek warung
- **Lokasi Berkas di `warung/`:** `includes/auth.php:105, modules/penjualan/proses.php:54, sync.php:82`

**Contoh Potongan Kode Nyata:**
```php
$stmt->execute([$no_faktur, $total_bayar]);
$id_penjualan_baru = $db->lastInsertId();
// Digunakan langsung untuk foreign key detail_penjualan.id_penjualan
```

**1. Mengapa Ditulis Begini? (Analisis Logika & Arsitektur):**
Fungsi lastInsertId() mengembalikan nilai primary key AUTO_INCREMENT yang baru saja digenerate oleh koneksi basis data pada query INSERT terakhir. Ini jauh lebih aman dibanding melakukan query manual 'SELECT MAX(id) FROM penjualan' yang rentan terkena Race Condition (kondisi di mana kasir lain melakukan insert di milidetik yang sama sehingga ID yang diambil tertukar). lastInsertId() dijamin aman pada level thread koneksi PDO.

**2. Skrip Jawaban Lisan ke Dewan Penguji:**
> "Izin menjelaskan Dewan Penguji, fungsi lastInsertId() digunakan untuk mengambil ID auto-increment yang baru saja digenerate pada tabel header penjualan. Nilai ini saya pasang sebagai Foreign Key pada tabel detail_penjualan. Cara ini thread-safe dan mencegah terjadinya Race Condition dibandingkan jika melakukan query manual SELECT MAX(id)."

**3. Celah Ujian / Jebakan Dewan Penguji:**
> ⚠️ **Perhatian Sidang:** Penguji bertanya: 'Apa yang dikembalikan lastInsertId() jika tabel tidak memiliki kolom AUTO_INCREMENT?' (Jawab: Mengembalikan string "0").

---

### [22] try ... catch (PDOException $e) — Penanganan Error & Eksepsi Terstruktur
- **Bahasa / Lingkungan:** PHP
- **Frekuensi Kemunculan:** 107 kali di proyek warung
- **Lokasi Berkas di `warung/`:** `config/database.php:41, modules/barang/stok/ajax_update.php:185, sync.php:110`

**Contoh Potongan Kode Nyata:**
```php
try {
    // Blok kode yang berisiko memicu kegagalan database
    $stmt->execute();
} catch (PDOException $e) {
    error_log("Database Error: " . $e->getMessage());
    echo json_encode(['status' => 'error', 'message' => 'Terjadi kendala pada sistem basis data.']);
}
```

**1. Mengapa Ditulis Begini? (Analisis Logika & Arsitektur):**
Blok try-catch mencegah aplikasi kasir mengalami Crash Fatal (White Screen of Death) saat query gagal. Selain itu, menangkap error secara terkendali sangat krusial untuk aspek Keamanan Siber: jika error dibiarkan tercetak mentah ke layar browser kasir, pesan error MariaDB akan mengekspos nama database, nama tabel, nama kolom, dan alamat IP server ke pihak luar (Information Leakage). Dengan try-catch, error dicatat di log server secara rahasia, sementara pengguna hanya menerima pesan ramah yang aman.

**2. Skrip Jawaban Lisan ke Dewan Penguji:**
> "Izin Dewan Penguji, blok try-catch saya terapkan untuk menangani Exception basis data secara elegan dan mencegah celah Information Disclosure. Jika terjadi galat query, sistem tidak menampilkan stack trace MariaDB yang memuat struktur sensitif tabel ke antarmuka pengguna, melainkan mencatatnya ke log server tertutup dan mengembalikan respon JSON terstandar agar alur aplikasi tidak terputus."

**3. Celah Ujian / Jebakan Dewan Penguji:**
> ⚠️ **Perhatian Sidang:** Penguji bertanya: 'Apa bedanya catch (Exception $e) dengan catch (PDOException $e)?' (Jawab: PDOException khusus menangani galat basis data PDO, sedangkan Exception adalah kelas induk dari seluruh jenis eksepsi di PHP).

---


## ==============================================================================
## MODUL 4: KEAMANAN SIBER & KRIPTOGRAFI
## ==============================================================================

### [23] password_hash() & PASSWORD_BCRYPT — Hashing Kata Sandi Satu Arah
- **Bahasa / Lingkungan:** PHP
- **Frekuensi Kemunculan:** 2 kali di proyek warung
- **Lokasi Berkas di `warung/`:** `modules/user/edit.php:90, modules/user/tambah.php:45`

**Contoh Potongan Kode Nyata:**
```php
$hashed_password = password_hash($password_mentah, PASSWORD_BCRYPT);
```

**1. Mengapa Ditulis Begini? (Analisis Logika & Arsitektur):**
Kata sandi TIDAK BOLEH disimpan dalam bentuk teks biasa (plaintext) ataupun dienkripsi dua arah. Kata sandi wajib di-HASH secara satu arah (One-Way Hashing). Proyek warung menggunakan algoritma BCRYPT (bukan MD5 atau SHA1) karena: 1) MD5 dan SHA1 sangat cepat dihitung sehingga rentan diserang via Brute Force dan Rainbow Table; 2) BCRYPT memiliki fitur 'Key Stretching' yang membuat komputasi sengaja lambat bagi peretas; 3) BCRYPT secara otomatis menghasilkan Salt acak (kriptografis) yang disematkan dalam output hash 60 karakter, sehingga dua kata sandi yang sama persis (misal 'admin123') akan menghasilkan string hash yang sama sekali berbeda di database.

**2. Skrip Jawaban Lisan ke Dewan Penguji:**
> "Izin Dewan Penguji, fungsi password_hash() dengan algoritma PASSWORD_BCRYPT digunakan untuk menjamin keamanan kredensial akun kasir dan admin. Algoritma Bcrypt menerapkan fungsi derivasi kunci berbasis Blowfish yang menyertakan salt dinamis acak dan faktor biaya komputasi (cost factor). Hal ini menjamin bahwa database kebal terhadap serangan Rainbow Table dan kamus Brute Force modern, serta memenuhi standar keamanan OWASP terkini."

**3. Celah Ujian / Jebakan Dewan Penguji:**
> ⚠️ **Perhatian Sidang:** Penguji bertanya: 'Berapa panjang karakter kolom password di skema tabel users Anda?' (Jawab: Wajib minimal VARCHAR(60) atau VARCHAR(255) karena Bcrypt selalu menghasilkan output tepat 60 karakter; jika diset VARCHAR(32) seperti era MD5 maka hash akan terpotong dan login akan gagal selamanya).

---

### [24] password_verify() — Verifikasi Kata Sandi Tanpa Dekripsi
- **Bahasa / Lingkungan:** PHP
- **Frekuensi Kemunculan:** 2 kali di proyek warung
- **Lokasi Berkas di `warung/`:** `includes/auth.php:27, modules/auth/login.php:48`

**Contoh Potongan Kode Nyata:**
```php
if (password_verify($password_input, $user_data['password'])) {
    // Kata sandi cocok, buat sesi login pengguna
}
```

**1. Mengapa Ditulis Begini? (Analisis Logika & Arsitektur):**
Karena hash satu arah tidak bisa di-dekripsi balik, satu-satunya cara memeriksa kebenaran sandi adalah dengan memanggil password_verify(). Fungsi ini mengekstrak parameter salt dan cost dari string hash di database, lalu memroses password masukan kasir dengan parameter yang sama persis untuk membandingkan kecocokannya. Selain itu, fungsi ini kebal terhadap 'Timing Attack' karena membandingkan karakter dengan waktu komputasi konstan (Constant-Time String Comparison).

**2. Skrip Jawaban Lisan ke Dewan Penguji:**
> "Izin menjelaskan, fungsi password_verify() bertugas memvalidasi password inputan pengguna terhadap string hash Bcrypt yang tersimpan di basis data tanpa perlu mendekripsi hash tersebut. Fungsi ini mengekstrak salt otomatis yang tersimpan di dalam hash dan melakukan verifikasi konstan waktu untuk mencegah celah keamanan Timing Attack."

**3. Celah Ujian / Jebakan Dewan Penguji:**
> ⚠️ **Perhatian Sidang:** Penguji bertanya: 'Bolehkah memverifikasi password dengan if (password_hash($pass) == $hash_db)?' (Jawab: TIDAK BOLEH dan pasti GAGAL! Karena password_hash() menghasilkan salt acak baru setiap kali dipanggil, sehingga hasilnya tidak akan pernah sama dengan hash yang lama).

---

### [25] session_regenerate_id(true) — Penolak Serangan Session Fixation
- **Bahasa / Lingkungan:** PHP
- **Frekuensi Kemunculan:** 1 kali di modul autentikasi warung
- **Lokasi Berkas di `warung/`:** `modules/auth/login.php:54`

**Contoh Potongan Kode Nyata:**
```php
// Setelah kredensial login terverifikasi benar:
session_regenerate_id(true);
$_SESSION['user_id'] = $user['id_user'];
```

**1. Mengapa Ditulis Begini? (Analisis Logika & Arsitektur):**
Ini adalah teknik mitigasi terhadap serangan pembajakan sesi 'Session Fixation'. Dalam skenario serangan: peretas membuat ID sesi tertentu dan menjebak kasir untuk membuka browser dengan ID tersebut. Jika setelah login aplikasi tetap mempertahankan ID sesi lama, peretas dapat mengakses akun kasir tanpa perlu mengetahui username/password-nya! Memanggil session_regenerate_id(true) memaksa PHP membuang ID sesi lama dan menerbitkan ID sesi baru yang sepenuhnya acak dan bersih, sekaligus menghapus file sesi lama di server.

**2. Skrip Jawaban Lisan ke Dewan Penguji:**
> "Izin Dewan Penguji, fungsi session_regenerate_id(true) dipanggil seketika setelah kasir berhasil memverifikasi kredensial login. Tujuannya adalah memitigasi serangan Session Fixation dengan cara mengganti ID sesi yang lama dengan ID sesi baru yang di-generate secara acak oleh kernel, serta menghapus rekaman sesi lama dari server sehingga sesi tidak dapat dibajak oleh pihak ketiga."

**3. Celah Ujian / Jebakan Dewan Penguji:**
> ⚠️ **Perhatian Sidang:** Penguji bertanya: 'Apa maksud parameter boolean true di dalam session_regenerate_id(true)?' (Jawab: Parameter true menginstruksikan server agar segera menghapus file rekaman sesi lama di disk server sehingga tidak menjadi sampah atau dimanfaatkan peretas).

---

### [26] random_bytes() & bin2hex() — Generator Token CSRF Kriptografis
- **Bahasa / Lingkungan:** PHP 7.0+
- **Frekuensi Kemunculan:** 2 kali di modul keamanan warung
- **Lokasi Berkas di `warung/`:** `includes/security.php:24, config/constants.php:40`

**Contoh Potongan Kode Nyata:**
```php
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}
```

**1. Mengapa Ditulis Begini? (Analisis Logika & Arsitektur):**
Fungsi bawaan rand() atau mt_rand() tidak aman untuk kebutuhan keamanan karena algoritma Pseudo-Random Generator-nya dapat ditebak (*predictable*). Fungsi random_bytes(32) menghasilkan 32 byte deret acak dari Cryptographically Secure Pseudo-Random Number Generator (CSPRNG) yang bersumber dari entropy kernel sistem operasi. Fungsi bin2hex() mengubah byte biner tersebut menjadi representasi string heksadesimal 64 karakter yang aman dikirimkan lewat form HTML sebagai token pelindung CSRF (Cross-Site Request Forgery).

**2. Skrip Jawaban Lisan ke Dewan Penguji:**
> "Izin Dewan Penguji, kombinasi random_bytes(32) dan bin2hex() digunakan untuk menghasilkan token CSRF yang memiliki entropi kriptografis tinggi. Generator acak ini menggunakan CSPRNG kernel sistem operasi yang tidak dapat ditebak secara matematis, memastikan formulir aksi kasir terlindungi dari serangan pemalsuan permintaan antar-situs (Cross-Site Request Forgery)."

**3. Celah Ujian / Jebakan Dewan Penguji:**
> ⚠️ **Perhatian Sidang:** Penguji bertanya: 'Kenapa tidak memakai md5(time()) atau mt_rand() saja untuk token CSRF?' (Jawab: Karena fungsi time() dan mt_rand() berbasis waktu dan algoritma deterministik yang sangat mudah ditebak dan diretas dengan serangan brute-force otomatis).

---

### [27] htmlspecialchars() — Sanitasi Output Pencegah XSS (Cross-Site Scripting)
- **Bahasa / Lingkungan:** PHP
- **Frekuensi Kemunculan:** 150 kali di proyek warung
- **Lokasi Berkas di `warung/`:** `config/database.php:50, modules/barang/index.php:62, includes/functions.php:22`

**Contoh Potongan Kode Nyata:**
```php
echo htmlspecialchars($row['nama_barang'], ENT_QUOTES, 'UTF-8');
```

**1. Mengapa Ditulis Begini? (Analisis Logika & Arsitektur):**
Jika ada pengguna nakal yang menginput nama barang '<script>alert(document.cookie)</script>' atau atribut injeksi HTML, teks tersebut akan dieksekusi oleh browser kasir lain saat memuat halaman jika dicetak langsung dengan 'echo'. Fungsi htmlspecialchars() menetralkan karakter khusus HTML: '<' diubah menjadi '&lt;', '>' menjadi '&gt;', '&' menjadi '&amp;', dan tanda kutip (') atau (") diubah menjadi entitas HTML aman (&quot; / &#039;). Dengan demikian, browser hanya merendernya sebagai teks biasa di layar tanpa mengeksekusinya sebagai skrip berbahaya.

**2. Skrip Jawaban Lisan ke Dewan Penguji:**
> "Izin menjelaskan Dewan Penguji, fungsi htmlspecialchars() dengan flag ENT_QUOTES dan encoding UTF-8 adalah benteng pertahanan terhadap celah keamanan Cross-Site Scripting (XSS). Fungsi ini menetralkan karakter reserved HTML seperti tag script dan tanda kurung siku menjadi entitas teks aman, sehingga data masukan pengguna yang dicetak ke layar browser kasir tidak dapat mengeksekusi payload JavaScript berbahaya di sisi klien."

**3. Celah Ujian / Jebakan Dewan Penguji:**
> ⚠️ **Perhatian Sidang:** Penguji bertanya: 'Kapan sanitasi ini harus dilakukan? Saat data masuk ke database atau saat data dicetak ke layar?' (Jawab: Sanitasi XSS dilakukan saat data DICETAK KE LAYAR (Output Encoding); di database data tetap disimpan murni tanpa entitas html agar pencarian LIKE SQL dan ekspor laporan tetap akurat).

---

### [28] number_format() — Pemformatan Desimal & Pemisah Ribuan Rupiah
- **Bahasa / Lingkungan:** PHP
- **Frekuensi Kemunculan:** 227 kali di proyek warung
- **Lokasi Berkas di `warung/`:** `includes/functions.php:13, modules/penjualan/kasir.php:67, modules/laporan/penjualan.php:40`

**Contoh Potongan Kode Nyata:**
```php
function rupiah($angka) {
    return 'Rp ' . number_format((float)$angka, 0, ',', '.');
}
```

**1. Mengapa Ditulis Begini? (Analisis Logika & Arsitektur):**
Di basis data MariaDB, nilai uang disimpan dalam format angka murni (misal: 1500000) bertipe BIGINT atau DECIMAL agar operasi penjumlahan SUM() dan perhitungan laba akurat tanpa pembulatan error. Fungsi number_format($angka, 0, ',', '.') mengubah angka mentah tersebut menjadi string ramah mata uang Indonesia: 0 angka di belakang koma, tanda koma (,) sebagai pemisah desimal, dan tanda titik (.) sebagai pemisah ribuan ('Rp 1.500.000').

**2. Skrip Jawaban Lisan ke Dewan Penguji:**
> "Izin menjelaskan, fungsi number_format() digunakan untuk memformat nilai numerik uang dari tipe data basis data menjadi representasi moneter standar Rupiah Indonesia dengan pemisah ribuan berupa tanda titik (.) guna meningkatkan keterbacaan kasir dan manajer koperasi pada struk dan laporan keuangan."

**3. Celah Ujian / Jebakan Dewan Penguji:**
> ⚠️ **Perhatian Sidang:** Penguji bertanya: 'Bolehkah hasil format number_format ini disimpan kembali ke kolom harga di tabel basis data?' (Jawab: TIDAK BOLEH! Kolom harga bertipe angka; jika dimasukkan string dengan tanda titik, MariaDB akan memotong nilainya dan data keuangan menjadi korup).

---


## ==============================================================================
## MODUL 5: SQL ADVANCED QUERY
## ==============================================================================

### [29] COALESCE() — SQL Penanganan Nilai NULL pada Agregat Keuangan
- **Bahasa / Lingkungan:** SQL (MariaDB)
- **Frekuensi Kemunculan:** 57 kali di proyek warung
- **Lokasi Berkas di `warung/`:** `skema_db.sql:82, modules/dashboard/admin_dashboard.php:28, modules/laporan/laba_rugi.php:35`

**Contoh Potongan Kode Nyata:**
```php
SELECT 
    COUNT(*) as total_transaksi,
    COALESCE(SUM(total_harga), 0) as total_penjualan
FROM penjualan 
WHERE DATE(tanggal_penjualan) = ?
```

**1. Mengapa Ditulis Begini? (Analisis Logika & Arsitektur):**
Fungsi agregat SQL SUM() memiliki perilaku khusus: jika tidak ada satupun transaksi penjualan pada hari itu, SUM() TIDAK MENGEMBALIKAN ANGKA 0, melainkan mengembalikan nilai NULL! Di PHP, jika nilai NULL ini dimasukkan ke operasi matematika atau dikirim ke antarmuka, ia dapat memicu TypeError atau tampilan kosong di dashboard. Fungsi COALESCE(nilai, default) mengevaluasi parameter dari kiri ke kanan dan mengembalikan nilai non-null pertama. Jika SUM() menghasilkan NULL, COALESCE otomatis mengembalikan angka 0.

**2. Skrip Jawaban Lisan ke Dewan Penguji:**
> "Izin Dewan Penguji, fungsi SQL COALESCE() saya pasang pada kalkulasi agregat SUM() keuangan untuk mencegah kembalian nilai NULL ketika belum ada transaksi pada tanggal tersebut. COALESCE bertindak sebagai fallback nilai default yang memastikan query selalu mengembalikan nilai numerik 0, sehingga operasi perhitungan di dashboard admin tidak menghasilkan galat matematika ataupun inkonsistensi tipe data."

**3. Celah Ujian / Jebakan Dewan Penguji:**
> ⚠️ **Perhatian Sidang:** Penguji bertanya: 'Apa bedanya COALESCE() dengan fungsi IFNULL() di MySQL?' (Jawab: IFNULL() hanya menerima 2 argumen dan hanya ada di MySQL/MariaDB; sedangkan COALESCE() adalah standar ANSI SQL yang menerima argumen tak terbatas dan kompatibel di semua mesin basis data).

---

### [30] DATE() — Ekstraksi Tanggal pada Kolom DATETIME
- **Bahasa / Lingkungan:** SQL (MariaDB)
- **Frekuensi Kemunculan:** 36 kali di proyek warung
- **Lokasi Berkas di `warung/`:** `modules/dashboard/admin_dashboard.php:31, modules/user/log_login.php:35`

**Contoh Potongan Kode Nyata:**
```php
WHERE DATE(tanggal_penjualan) = ?
-- Memotong '2026-11-27 14:32:10' menjadi '2026-11-27'
```

**1. Mengapa Ditulis Begini? (Analisis Logika & Arsitektur):**
Kolom tanggal_penjualan bertipe DATETIME yang menyimpan tanggal beserta jam, menit, dan detik (YYYY-MM-DD HH:MM:SS). Jika kita memfilter dengan klausa 'WHERE tanggal_penjualan = '2026-11-27'', basis data akan menganggapnya '2026-11-27 00:00:00' sehingga transaksi jam 08:00 pagi tidak akan pernah ditemukan. Fungsi DATE() memotong bagian jam-menit-detik sehingga pencocokan tanggal harian kasir akurat.

**2. Skrip Jawaban Lisan ke Dewan Penguji:**
> "Izin menjelaskan, fungsi DATE() pada klausa WHERE digunakan untuk mengekstrak komponen tanggal kalender dari kolom DATETIME, sehingga penyaringan transaksi harian kasir mencakup seluruh transaksi dari jam 00:00:00 hingga 23:59:59 pada tanggal yang bersangkutan."

**3. Celah Ujian / Jebakan Dewan Penguji:**
> ⚠️ **Perhatian Sidang:** Penguji bertanya: 'Apakah memakai fungsi DATE(kolom) pada WHERE memengaruhi performa indeks?' (Jawab: Ya, membungkus kolom dalam fungsi mencegah penggunaan indeks B-Tree secara optimal; untuk data jutaan baris lebih baik menggunakan rentang 'WHERE tanggal_penjualan >= '2026-11-27 00:00:00' AND tanggal_penjualan <= '2026-11-27 23:59:59'').

---

### [31] COUNT(*) vs SUM() — Menghitung Baris vs Menjumlahkan Nominal
- **Bahasa / Lingkungan:** SQL (MariaDB)
- **Frekuensi Kemunculan:** 134 kali di proyek warung
- **Lokasi Berkas di `warung/`:** `skema_db.sql:72, modules/dashboard/admin_dashboard.php:27`

**Contoh Potongan Kode Nyata:**
```php
SELECT COUNT(*) as jumlah_struk, SUM(total_harga) as omset_hari_ini FROM penjualan;
```

**1. Mengapa Ditulis Begini? (Analisis Logika & Arsitektur):**
COUNT(*) menghitung TOTAL BANYAKNYA BARIS / STRUK TRANSAKSI yang cocok dengan kriteria (misal: kasir mencetak 45 struk belanja). Sedangkan SUM(total_harga) menjumlahkan NILAI ANGKA yang ada di kolom tersebut untuk mendapatkan total perputaran uang / omset (misal: Rp 4.500.000).

**2. Skrip Jawaban Lisan ke Dewan Penguji:**
> "Izin menjelaskan, fungsi COUNT(*) digunakan untuk menghitung frekuensi transaksi atau volume baris data yang tercatat, sedangkan SUM() digunakan untuk menjumlahkan akumulasi nilai finansial atau kuantitas unit barang dari kolom numerik."

**3. Celah Ujian / Jebakan Dewan Penguji:**
> ⚠️ **Perhatian Sidang:** Penguji bertanya: 'Apa bedanya COUNT(*) dengan COUNT(nama_kolom)?' (Jawab: COUNT(*) menghitung semua baris termasuk yang bernilai NULL, sedangkan COUNT(nama_kolom) hanya menghitung baris yang kolomnya TIDAK bernilai NULL).

---

### [32] INNER JOIN vs LEFT JOIN — Relasi Tabel Master & Barang Titipan
- **Bahasa / Lingkungan:** SQL (MariaDB)
- **Frekuensi Kemunculan:** 67 kali di proyek warung
- **Lokasi Berkas di `warung/`:** `modules/barang/edit.php:39, modules/penjualan/history.php:25, modules/titipan/laporan.php:18`

**Contoh Potongan Kode Nyata:**
```php
-- CONTOH INNER JOIN (Harus saling berelasi):
SELECT p.no_faktur, dp.nama_barang, dp.qty 
FROM penjualan p 
INNER JOIN detail_penjualan dp ON p.id_penjualan = dp.id_penjualan;

-- CONTOH LEFT JOIN (Data master barang tetap tampil meski bukan barang titipan):
SELECT b.nama_barang, t.nama_pemilik 
FROM barang b 
LEFT JOIN pemilik_titipan t ON b.id_pemilik = t.id_pemilik;
```

**1. Mengapa Ditulis Begini? (Analisis Logika & Arsitektur):**
INNER JOIN hanya menampilkan baris data jika kunci relasi ada di KEDUA BELAH TABEL. Jika faktur tidak memiliki detail barang, baris tersebut tidak akan muncul. Sebaliknya, LEFT JOIN menampilkan SELURUH BARIS dari tabel kiri (barang), dan jika pada tabel kanan (pemilik_titipan) tidak ada data relasinya (misal barang toko biasa, bukan barang titipan), kolom pemilik akan diisi nilai NULL tanpa menghilangkan data barang tersebut dari layar.

**2. Skrip Jawaban Lisan ke Dewan Penguji:**
> "Izin Dewan Penguji, INNER JOIN digunakan ketika data mutlak harus memiliki relasi di kedua tabel, seperti antara struk penjualan dengan rincian itemnya. Sedangkan LEFT JOIN saya gunakan pada modul barang dan titipan agar seluruh daftar barang master tetap tampil di antarmuka kasir, meskipun barang tersebut adalah inventaris toko sendiri yang tidak memiliki relasi ke tabel supplier titipan luar."

**3. Celah Ujian / Jebakan Dewan Penguji:**
> ⚠️ **Perhatian Sidang:** Penguji bertanya: 'Apa yang terjadi jika kita mengganti LEFT JOIN dengan INNER JOIN pada tabel barang dan pemilik titipan?' (Jawab: Seluruh barang milik toko koperasi sendiri akan HILANG dari daftar kasir karena id_pemilik-nya NULL, hanya barang konsinyasi titipan yang muncul).

---


## ==============================================================================
## MODUL 6: JAVASCRIPT & AJAX CLIENT-SIDE
## ==============================================================================

### [33] const vs let vs var — Kenapa var Ditinggalkan di JavaScript Modern?
- **Bahasa / Lingkungan:** JavaScript (ES6+)
- **Frekuensi Kemunculan:** Dipakai di seluruh skrip JS warung
- **Lokasi Berkas di `warung/`:** `assets/js/main.js:15, modules/penjualan/kasir.js:20`

**Contoh Potongan Kode Nyata:**
```php
const API_ENDPOINT = 'sync.php'; // Tetap & tidak bisa diubah
let totalBelanja = 0;             // Nilai bisa bertambah seiring scan barang
```

**1. Mengapa Ditulis Begini? (Analisis Logika & Arsitektur):**
Pada JavaScript standar lama (ES5), variabel dideklarasikan dengan 'var' yang memiliki 'Function Scope' dan mengalami bug 'Hoisting' (variabel bisa diakses sebelum dideklarasikan sehingga menghasilkan undefined). Standar modern ES6 memperkenalkan: 1) 'const' untuk referensi nilai konstan yang tidak boleh diubah (seperti konfigurasi URL, instansiasi objek library); 2) 'let' untuk variabel yang nilainya dinamis dengan 'Block Scope' (hanya hidup di dalam kurung kurawal {} tempat ia dibuat). Ini mencegah kebocoran variabel antar-fungsi di antarmuka kasir.

**2. Skrip Jawaban Lisan ke Dewan Penguji:**
> "Izin menjelaskan Dewan Penguji, saya menggunakan standar JavaScript modern ES6 dengan const dan let untuk mencegah efek samping deklarasi var lama yang berbasis function-scope dan rawan bug hoisting. Variabel konstan seperti endpoint API dan konfigurasi menggunakan const, sedangkan variabel akumulator transaksi kasir menggunakan let yang terisolasi dalam lingkup blok kurung kurawal."

**3. Celah Ujian / Jebakan Dewan Penguji:**
> ⚠️ **Perhatian Sidang:** Penguji bertanya: 'Apakah isi objek yang dideklarasikan dengan const bisa dimodifikasi propertinya?' (Jawab: BISA! const mengunci referensi memorinya agar tidak di-reassign variabel lain, namun properti internal di dalamnya seperti obj.status = 'success' tetap bisa diubah).

---

### [34] async function & await — Penanganan Asinkron Non-Blocking Kasir PWA
- **Bahasa / Lingkungan:** JavaScript
- **Frekuensi Kemunculan:** 33 kali (async) & 35 kali (await) di modul JS warung
- **Lokasi Berkas di `warung/`:** `modules/barang/stok/update.js:169-175, modules/penjualan/includes/idb-manager.js:45`

**Contoh Potongan Kode Nyata:**
```php
async function simpanTransaksiKeIndexedDB(transaksi) {
    try {
        const db = await openDatabasePromise();
        const tx = db.transaction('keranjang', 'readwrite');
        await tx.store.put(transaksi);
        console.log('Transaksi tersimpan di penyimpanan offline browser');
    } catch (err) {
        console.error('Gagal menulis ke IndexedDB:', err);
    }
}
```

**1. Mengapa Ditulis Begini? (Analisis Logika & Arsitektur):**
JavaScript berjalan di atas Single Thread (Event Loop). Jika operasi I/O yang berat (seperti menulis data ke database browser IndexedDB atau mengirim HTTP Request) dijalankan secara sinkron (blocking), maka browser kasir akan MEMBEKU (freeze), kursor macet, dan scanner barcode tidak merespon selama beberapa milidetik. Kata kunci 'async' menandai bahwa fungsi tersebut berjalan secara asinkron di latar belakang dan mengembalikan sebuah Promise. Kata kunci 'await' menunda eksekusi kode di dalam fungsi itu sampai operasi selesai TANPA MEMBLOKIR antarmuka UI kasir.

**2. Skrip Jawaban Lisan ke Dewan Penguji:**
> "Izin Dewan Penguji, sintaks async/await adalah mekanisme penanganan asynchronous berbasis Promise pada JavaScript modern. Saya menerapkannya pada modul offline engine IndexedDB dan pengiriman transaksi AJAX agar operasi I/O database browser berjalan non-blocking di latar belakang event loop, sehingga antarmuka kasir dan scanner barcode tetap responsif 60 FPS tanpa jeda freeze."

**3. Celah Ujian / Jebakan Dewan Penguji:**
> ⚠️ **Perhatian Sidang:** Penguji bertanya: 'Di mana kata kunci await boleh diletakkan?' (Jawab: Pada ES2017 await hanya boleh diletakkan di dalam fungsi yang diawali kata kunci async; namun pada browser modern mendukung Top-Level Await di dalam JavaScript Module).

---

### [35] fetch() API — AJAX Modern Pengganti XMLHttpRequest
- **Bahasa / Lingkungan:** JavaScript
- **Frekuensi Kemunculan:** 74 kali di modul warung
- **Lokasi Berkas di `warung/`:** `includes/auth.php:25, modules/penjualan/kasir.js:112, sync.php:12`

**Contoh Potongan Kode Nyata:**
```php
const response = await fetch('proses_bayar.php', {
    method: 'POST',
    headers: {
        'Content-Type': 'application/json'
    },
    body: JSON.stringify(dataPesanan)
});
const result = await response.json();
```

**1. Mengapa Ditulis Begini? (Analisis Logika & Arsitektur):**
fetch() adalah antarmuka modern bawaan browser untuk melakukan komunikasi jaringan HTTP (AJAX) secara asinkron berbasis Promise. fetch() menggantikan objek jadul XMLHttpRequest (XHR) yang membutuhkan callback berbelit-belit (Callback Hell). Dengan fetch(), kasir dapat memproses pembayaran dan mencetak struk tanpa perlu memuat ulang (reload) seluruh halaman web.

**2. Skrip Jawaban Lisan ke Dewan Penguji:**
> "Izin menjelaskan, fetch() API adalah antarmuka bawaan peramban web modern untuk menjalankan AJAX berbasis Promise. Saya menggunakannya untuk mengirimkan data keranjang kasir ke server secara asinkron di balik layar tanpa melakukan reload halaman, sehingga pengalaman pengguna kasir menyerupai aplikasi desktop native."

**3. Celah Ujian / Jebakan Dewan Penguji:**
> ⚠️ **Perhatian Sidang:** Penguji bertanya: 'Apakah fetch() melempar error (reject) jika server mengembalikan HTTP 404 atau 500?' (Jawab: TIDAK! fetch() hanya melempar reject jika terjadi kegagalan jaringan fisik / offline; untuk status 404/500 kita harus mengecek properti response.ok secara manual).

---

### [36] JSON.stringify() & JSON.parse() — Serialisasi & Deserialisasi Objek
- **Bahasa / Lingkungan:** JavaScript
- **Frekuensi Kemunculan:** Puluhan kali di modul kasir & sync
- **Lokasi Berkas di `warung/`:** `modules/penjualan/kasir.js:115, modules/penjualan/includes/sync-manager.js:40`

**Contoh Potongan Kode Nyata:**
```php
// 1. Mengubah objek JavaScript menjadi teks JSON untuk dikirim ke server:
const payloadString = JSON.stringify(keranjangBelanja);

// 2. Mengubah teks string JSON dari server menjadi objek JavaScript:
const dataObjek = JSON.parse(teksResponServer);
```

**1. Mengapa Ditulis Begini? (Analisis Logika & Arsitektur):**
Protokol HTTP hanya dapat mentransmisikan data berupa teks string mentah atau byte. Struktur data objek JavaScript di memori kasir (seperti array berisi nama barang, harga, dan kuantitas) tidak bisa dikirim langsung melalui kabel jaringan. JSON.stringify() melakukan 'Serialisasi' (mengubah objek memori menjadi string teks terformat JSON). Di sisi penerima, JSON.parse() melakukan 'Deserialisasi' (merekonstruksi kembali teks JSON menjadi struktur objek JavaScript asli).

**2. Skrip Jawaban Lisan ke Dewan Penguji:**
> "Izin menjelaskan, JSON.stringify() digunakan untuk melakukan serialisasi struktur objek array keranjang belanja kasir menjadi string teks JSON yang siap dikirimkan melalui payload HTTP POST. Sedangkan JSON.parse() digunakan untuk mendeserialisasi teks respon dari server menjadi objek JavaScript aktif di memori klien."

**3. Celah Ujian / Jebakan Dewan Penguji:**
> ⚠️ **Perhatian Sidang:** Penguji bertanya: 'Apa yang terjadi jika JSON.parse() menerima teks yang formatnya bukan JSON valid?' (Jawab: Akan memicu SyntaxError fatal; oleh karena itu JSON.parse() sebaiknya dibungkus dalam blok try-catch).

---

### [37] addEventListener('DOMContentLoaded') & event.preventDefault()
- **Bahasa / Lingkungan:** JavaScript
- **Frekuensi Kemunculan:** Puluhan kali di seluruh berkas JavaScript warung
- **Lokasi Berkas di `warung/`:** `assets/js/main.js:10, modules/penjualan/kasir.js:15`

**Contoh Potongan Kode Nyata:**
```php
document.addEventListener('DOMContentLoaded', () => {
    const formKasir = document.getElementById('form-transaksi');
    formKasir.addEventListener('submit', (e) => {
        e.preventDefault(); // Mencegah reload halaman bawaan browser
        eksekusiPembayaran();
    });
});
```

**1. Mengapa Ditulis Begini? (Analisis Logika & Arsitektur):**
1) Event 'DOMContentLoaded' memastikan bahwa seluruh struktur tag HTML telah selesai dibangun oleh parser browser sebelum skrip JavaScript dijalankan. Jika skrip mencari elemen form sebelum HTML selesai dimuat, maka hasilnya adalah null dan skrip akan error; 2) 'event.preventDefault()' membatalkan aksi bawaan (default action) browser saat formulir di-submit (yaitu melakukan reload halaman secara utuh). Dengan membatalkan reload, sistem kasir dapat mengambil alih alur pengiriman data menggunakan fetch() AJAX.

**2. Skrip Jawaban Lisan ke Dewan Penguji:**
> "Izin menjelaskan, listener DOMContentLoaded menjamin skrip manipulasi kasir hanya dieksekusi setelah seluruh Document Object Model selesai dimuat oleh peramban. Sedangkan event.preventDefault() bertugas mencegat perilaku default formulir HTML yang me-reload halaman, sehingga alur submit formulir dialihkan ke eksekusi AJAX asinkron."

**3. Celah Ujian / Jebakan Dewan Penguji:**
> ⚠️ **Perhatian Sidang:** Penguji bertanya: 'Apa bedanya DOMContentLoaded dengan event window.onload?' (Jawab: DOMContentLoaded aktif segera setelah teks HTML selesai di-parse tanpa menunggu gambar dan stylesheet selesai diunduh; sedangkan window.onload menunggu seluruh aset gambar dan CSS selesai di-download total).

---


## ==============================================================================
## MODUL 7: ARSITEKTUR PWA, *APP SHELL*, & EVALUASI PURWARUPA
## ==============================================================================

### [38] Portabilitas vs Konektivitas — Kenapa PWA Dipilih untuk Kasir?
- **Bahasa / Lingkungan:** Konsep Arsitektur Rekayasa Perangkat Lunak
- **Frekuensi Kemunculan:** Fondasi Arsitektur Skripsi (Bab I, II, III, IV Subbab 4.3.6)
- **Lokasi Berkas di `warung/` & `warung no offline/`:** `manifest.json`, `sw.js`, `modules/penjualan/kasir.php`

**Contoh Potongan Kode Nyata:**
```php
// manifest.json (root warung no offline) & sw.js:
// Fokus portabilitas lintas Windows & Android via App Shell, dengan transaksi Pure SQL peladen.
```

**1. Mengapa Ditulis Begini? (Analisis Logika & Arsitektur):**
Ini adalah jawaban langsung atas evaluasi penguji Anda! Mengapa PWA? Keunggulan utama PWA pada penelitian ini adalah PORTABILITAS TINGGI (Cross-Platform Portability): satu basis kode web tunggal dapat dipasang layaknya aplikasi native di komputer kasir Windows, tablet iPad manajer koperasi, maupun smartphone Android staf gudang tanpa perlu membangun aplikasi terpisah. Pada tahap purwarupa (Kode 4.52–4.56), penyangga IndexedDB sempat diujicobakan untuk gangguan sinyal sesaat; namun setelah evaluasi UAT menunjukkan keraguan kasir pada butir NF04 dan merujuk analisis integritas ACID SQL vs BASE NoSQL, tahap Cutover menonaktifkan antrean lokal IndexedDB agar sistem beroperasi dalam arsitektur Pure SQL terpusat di MySQL disertai App Shell caching PWA.

**2. Skrip Jawaban Lisan ke Dewan Penguji:**
> "Izin Dewan Penguji, fokus utama pemilihan Progressive Web App pada sistem SMANDAMART Koperasi ini adalah aspek Portabilitas Perangkat Lunak sesuai ISO/IEC 25010. Satu basis kode terpadu dapat dipasang seragam dari komputer kasir Windows hingga ponsel Android gudang tanpa kompilasi terpisah. Untuk menjaga integritas transaksi keuangan ACID pascaevaluasi UAT butir NF04, arsitektur tahap Cutover memusatkan seluruh pembukuan secara Pure SQL di MySQL peladen sementara Service Worker menjalankan App Shell caching guna mempercepat muat layar."

**3. Celah Ujian / Jebakan Dewan Penguji:**
> ⚠️ **Perhatian Sidang:** Penguji bertanya: 'Kenapa tidak membuat aplikasi Android native saja dengan Kotlin/Flutter, dan kenapa IndexedDB dinonaktifkan di tahap Cutover?' (Jawab: Koperasi butuh operasi di komputer kasir Windows maupun ponsel gudang dari satu basis kode sehingga PWA lebih efisien; sedangkan penonaktifan IndexedDB pada tahap Cutover mencegah selisih stok dan pembukuan tertunda berdasarkan temuan keraguan kasir pada NF04).

---

### [39] navigator.serviceWorker.register() — Pendaftaran Service Worker Global
- **Bahasa / Lingkungan:** JavaScript PWA API
- **Frekuensi Kemunculan:** Terdaftar di modul Login, Template Global, dan Kasir (`warung no offline`)
- **Lokasi Berkas:** `templates/footer.php:13`, `modules/auth/login.php:266`, `modules/penjualan/kasir.php:312`

**Contoh Potongan Kode Nyata:**
```php
if ('serviceWorker' in navigator) {
    navigator.serviceWorker.register('<?= BASE_URL ?>sw.js', { scope: '<?= BASE_URL ?>' })
        .catch(err => console.warn('Service Worker skipped:', err));
}
```

**1. Mengapa Ditulis Begini? (Analisis Logika & Arsitektur):**
Pengecekan 'serviceWorker' in navigator menerapkan prinsip 'Progressive Enhancement' agar peramban lama tidak error. Pada versi final warung no offline, registrasi sw.js dipindahkan ke cakupan global (BASE_URL) di login.php, footer.php, dan kasir.php agar Admin, Gudang, dan Kasir semua memperoleh portabilitas instalasi PWA.

**2. Skrip Jawaban Lisan ke Dewan Penguji:**
> "Izin menjelaskan, navigator.serviceWorker.register() mendaftarkan sw.js dari cakupan root BASE_URL sehingga bukan hanya kasir, melainkan Admin dan Pengelola Gudang juga dapat memasang aplikasi secara portabel di desktop maupun ponsel."

**3. Celah Ujian / Jebakan Dewan Penguji:**
> ⚠️ **Perhatian Sidang:** Penguji bertanya: 'Kenapa Service Worker wajib dijalankan di atas protokol HTTPS atau localhost?' (Jawab: Karena Service Worker memiliki wewenang mencegat lalu lintas jaringan; demi keamanan dari serangan Man-in-the-Middle, browser mewajibkan koneksi terenkripsi HTTPS kecuali di localhost).

---

### [40] caches.open() & caches.match() — Mekanisme Caching App Shell Statis
- **Bahasa / Lingkungan:** JavaScript Cache Storage API
- **Frekuensi Kemunculan:** Berkas `sw.js` (`Kode 4.53` & `warung no offline/sw.js`)
- **Lokasi Berkas:** `sw.js:15-83`

**Contoh Potongan Kode Nyata:**
```php
const CACHE_NAME = 'smandamart-appshell-v1';
const APP_SHELL_ASSETS = [
    './assets/css/style.css', './assets/js/main.js',
    './assets/sound/scan.mp3', './modules/penjualan/kasir.js'
];
self.addEventListener('install', event => {
    event.waitUntil(caches.open(CACHE_NAME).then(c => Promise.allSettled(APP_SHELL_ASSETS.map(a => c.add(a)))));
});
```

**1. Mengapa Ditulis Begini? (Analisis Logika & Arsitektur):**
Cache Storage API pada versi final Pure SQL difokuskan secara ketat sebagai penyimpan App Shell (aset statis CSS, JS, ikon, suara scan). Seluruh dokumen PHP dinamis serta permintaan API transaksi dikecualikan agar kasir tidak pernah melihat data stok atau harga kadaluwarsa.

**2. Skrip Jawaban Lisan ke Dewan Penguji:**
> "Izin Dewan Penguji, caches.open() dan caches.match() menyimpan aset statis antarmuka App Shell agar halaman kasir terbuka seketika lintas perangkat. Berbeda dengan tahap purwarupa awal, versi final Cutover melarang penyimpanan respons halaman PHP di cache demi menjamin konsistensi data Pure SQL."

**3. Celah Ujian / Jebakan Dewan Penguji:**
> ⚠️ **Perhatian Sidang:** Penguji bertanya: 'Bagaimana cara memperbarui tampilan kasir jika ada perubahan kodingan CSS/JS di server?' (Jawab: Menaikkan string versi CACHE_NAME misalnya dari v1 ke v2; saat Service Worker aktif, event activate otomatis menghapus cache versi lama).

---

### [41] event.respondWith() — Pemisahan Jalur App Shell vs Network-Only Pure SQL
- **Bahasa / Lingkungan:** JavaScript Service Worker Event
- **Frekuensi Kemunculan:** 2 blok di berkas `sw.js`
- **Lokasi Berkas:** `sw.js:54-83` (`warung no offline`)

**Contoh Potongan Kode Nyata:**
```php
if (url.pathname.endsWith('.php') || req.mode === 'navigate') {
    event.respondWith(fetch(req).catch(() => new Response('Koneksi Terputus', { status: 503 })));
    return;
}
```

**1. Mengapa Ditulis Begini? (Analisis Logika & Arsitektur):**
Service Worker bertindak sebagai proxy lalu lintas jaringan. Pada warung no offline, seluruh permintaan .php, navigasi HTML dinamis, dan POST dialirkan ketat secara Network-Only menuju peladen MySQL. Hanya aset statis (CSS, JS, gambar, audio) yang dilayani lewat Stale-While-Revalidate.

**2. Skrip Jawaban Lisan ke Dewan Penguji:**
> "Izin menjelaskan, event.respondWith() memisahkan jalur permintaan HTTP: berkas PHP transaksi wajib berjalan Network-Only demi integritas Pure SQL dan mengembalikan status 503 bila terputus, sedangkan aset statis App Shell tetap dilayani cepat dari Cache Storage."

**3. Celah Ujian / Jebakan Dewan Penguji:**
> ⚠️ **Perhatian Sidang:** Penguji bertanya: 'Apakah request POST untuk simpan transaksi kasir boleh di-cache via event.respondWith()?' (Jawab: Tidak bisa dan tidak boleh! Cache API hanya mendukung GET; transaksi pembayaran POST wajib dieksekusi langsung secara atomik di peladen SQL).

---

### [42] window.indexedDB.open() & deleteDatabase() — Jejak Purwarupa vs Cutover
- **Bahasa / Lingkungan:** JavaScript IndexedDB API
- **Frekuensi Kemunculan:** `Kode 4.54` (purwarupa) → dibersihkan di `warung no offline/kasir.php` & `footer.php`
- **Lokasi Berkas:** `Kode 4.54 (Bab IV chapter-4.tex)`, `kasir.php:319-321 (warung no offline)`

**Contoh Potongan Kode Nyata:**
```php
// Fase Purwarupa (Kode 4.54): const request = indexedDB.open('kasir-offline-db', 2);
// Fase Cutover (warung no offline):
if (window.indexedDB && typeof indexedDB.deleteDatabase === 'function') {
    indexedDB.deleteDatabase('kasir-offline-db');
}
```

**1. Mengapa Ditulis Begini? (Analisis Logika & Arsitektur):**
Pada fase purwarupa Iterasi 3 (Kode 4.54), IndexedDB dipilih dibanding localStorage karena beroperasi asinkron dan berkapasitas besar untuk menyimpan wadah barang, cart, dan sync_queue. Namun pada tahap Cutover setelah mempertimbangkan temuan keraguan kasir di butir UAT NF04 serta risiko selisih stok antarperangkat, basis data klien tersebut dinonaktifkan dan dibersihkan via deleteDatabase().

**2. Skrip Jawaban Lisan ke Dewan Penguji:**
> "Izin Dewan Penguji, IndexedDB awalnya diimplementasikan di purwarupa karena unggul secara asinkron dibanding localStorage. Namun setelah evaluasi UAT butir NF04 menunjukkan keraguan pengguna atas transaksi terputus dan untuk menjaga integritas pembukuan ACID, komponen ini dipensiunkan pada tahap Cutover sehingga transaksi hanya dicatat tunggal oleh MySQL peladen."

**3. Celah Ujian / Jebakan Dewan Penguji:**
> ⚠️ **Perhatian Sidang:** Penguji bertanya: 'Mengapa skrip idb-manager.js tetap ada di dokumen Bab IV skripsi jika sudah dinonaktifkan di tahap Cutover?' (Jawab: Karena Kode 4.54 mendokumentasikan artefak purwarupa Iterasi 3 yang benar-benar diuji pada Black Box F12 dan UAT NF04/NF06 sebelum keputusan penyederhanaan Cutover diambil secara ilmiah di Bab IV).

---

### [43] navigator.onLine — Penjaga Koneksi Fail-Closed Kasir Pure SQL
- **Bahasa / Lingkungan:** JavaScript Browser API
- **Frekuensi Kemunculan:** `Kode 4.55` (purwarupa) → `kasir.php` & `kasir.js` (`warung no offline`)
- **Lokasi Berkas:** `modules/penjualan/kasir.js:70, 240`, `modules/penjualan/kasir.php:323-336`

**Contoh Potongan Kode Nyata:**
```php
if (!navigator.onLine) {
    alert('Koneksi jaringan ke peladen terputus! Demi integritas Pure SQL, transaksi tidak diproses saat offline.');
    return;
}
```

**1. Mengapa Ditulis Begini? (Analisis Logika & Arsitektur):**
Properti navigator.onLine mengembalikan nilai boolean apakah perangkat memiliki sambungan jaringan aktif. Pada versi purwarupa, event offline mengalihkan transaksi ke IndexedDB; sedangkan pada versi final Cutover (warung no offline), navigator.onLine memunculkan indikator peringatan #connection-warning serta menahan tombol bayar secara seketika agar integritas stok dan kas tetap aman di peladen.

**2. Skrip Jawaban Lisan ke Dewan Penguji:**
> "Izin menjelaskan, event listener online dan offline serta pengecekan navigator.onLine pada versi final Cutover bertugas sebagai penjaga fail-closed: jika sambungan putus seketika, tombol bayar dikunci dan muncul spanduk peringatan sehingga tidak ada transaksi tanpa otorisasi MySQL."

**3. Celah Ujian / Jebakan Dewan Penguji:**
> ⚠️ **Perhatian Sidang:** Penguji bertanya: 'Apakah navigator.onLine menjamin 100% server MySQL pasti bisa diakses?' (Jawab: Tidak selalu, karena navigator.onLine hanya membaca status antarmuka jaringan perangkat ke router/Wi-Fi; oleh karena itu AJAX jQuery di kasir.js tetap memasang handler .fail() apabila permintaan ke ajax_kasir.php gagal menjangkau peladen)."

---


## ==============================================================================
## MODUL 8: OOP & STRUKTUR KELAS
## ==============================================================================

### [44] Pola Desain Class Database — Sentralisasi Koneksi OOP
- **Bahasa / Lingkungan:** PHP (OOP)
- **Frekuensi Kemunculan:** Digunakan oleh seluruh modul warung
- **Lokasi Berkas di `warung/`:** `config/database.php:10, classes/Database.php:12`

**Contoh Potongan Kode Nyata:**
```php
class Database {
    private $host = DB_HOST;
    private $db_name = DB_NAME;
    private $username = DB_USER;
    private $password = DB_PASS;
    public $conn;

    public function getConnection() {
        // Inisialisasi dan kembalikan koneksi PDO
    }
}
```

**1. Mengapa Ditulis Begini? (Analisis Logika & Arsitektur):**
Pola arsitektur berbasis class membungkus detail konfigurasi koneksi basis data di satu tempat (Encapsulation). Jika ada perubahan IP server atau password database, pengembang hanya perlu mengubah satu file konfigurasi tanpa perlu mengedit 83 file kodingan lainnya. Ini mematuhi prinsip Single Responsibility Principle (SRP) dan DRY (Don't Repeat Yourself).

**2. Skrip Jawaban Lisan ke Dewan Penguji:**
> "Izin Dewan Penguji, class Database menerapkan prinsip enkapsulasi OOP untuk memusatkan logika koneksi basis data PDO. Seluruh kredensial dan parameter driver diisolasi di satu class sentral, sehingga meningkatkan kemudahan pemeliharaan sistem (maintainability) dan mencegah redundansi kode koneksi di setiap modul halaman."

**3. Celah Ujian / Jebakan Dewan Penguji:**
> ⚠️ **Perhatian Sidang:** Penguji bertanya: 'Kenapa properti $host dan $password diset private?' (Jawab: Agar variabel kredensial sensitif tersebut tidak dapat dibaca atau diubah secara sengaja maupun tidak sengaja dari luar class Database).

---

### [45] public vs private vs protected — Tingkat Akses Enkapsulasi
- **Bahasa / Lingkungan:** PHP (OOP)
- **Frekuensi Kemunculan:** Ratusan kali di seluruh class warung
- **Lokasi Berkas di `warung/`:** `classes/Database.php:15, includes/auth.php:12`

**Contoh Potongan Kode Nyata:**
```php
class Auth {
    private $user_id;       // Hanya bisa diakses internal class Auth
    protected $role;        // Bisa diakses oleh class Auth dan kelas turunannya
    public function login() // Bisa dipanggil bebas dari file luar (login.php)
}
```

**1. Mengapa Ditulis Begini? (Analisis Logika & Arsitektur):**
Enkapsulasi adalah pilar utama OOP untuk melindungi data: 1) 'public': dapat diakses dari mana saja di luar class; 2) 'private': hanya dapat diakses oleh method di dalam class yang sama persis tempat ia dideklarasikan; 3) 'protected': dapat diakses oleh class tersebut dan class turunan (inheritance-nya).

**2. Skrip Jawaban Lisan ke Dewan Penguji:**
> "Izin menjelaskan, visibilitas public, private, dan protected adalah implementasi pilar enkapsulasi OOP. Properti sensitif seperti password dan koneksi internal diatur private untuk menyembunyikan kompleksitas data, sedangkan method layanan antarmuka seperti login() dan checkPermission() diatur public agar dapat digunakan oleh modul-modul transaksi kasir."

**3. Celah Ujian / Jebakan Dewan Penguji:**
> ⚠️ **Perhatian Sidang:** Penguji bertanya: 'Apa yang terjadi jika kita mencoba mengakses $auth->user_id yang bertipe private dari luar?' (Jawab: PHP akan melempar fatal Error: Cannot access private property Auth::$user_id).

---

### [46] Method Constructor (__construct) — Inisialisasi Otomatis Objek
- **Bahasa / Lingkungan:** PHP (Magic Method)
- **Frekuensi Kemunculan:** Di seluruh class OOP warung
- **Lokasi Berkas di `warung/`:** `classes/Auth.php:15, classes/Database.php:18`

**Contoh Potongan Kode Nyata:**
```php
class Auth {
    public function __construct() {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
    }
}
```

**1. Mengapa Ditulis Begini? (Analisis Logika & Arsitektur):**
__construct() adalah Magic Method khusus di PHP yang OTOMATIS DIEKSEKUSI pertama kali saat sebuah objek diciptakan menggunakan kata kunci 'new'. Di class Auth, constructor memastikan bahwa sesi PHP selalu aktif sebelum memeriksa login, sehingga pengembang tidak perlu khawatir lupa memanggil session_start() di setiap halaman.

**2. Skrip Jawaban Lisan ke Dewan Penguji:**
> "Izin menjelaskan, magic method __construct() adalah method constructor yang otomatis dijalankan seketika saat sebuah objek di-instansiasi via kata kunci new. Saya menggunakannya di class Auth untuk mengotomatisasi inisialisasi sesi PHP dan koneksi basis data sehingga objek siap digunakan tanpa konfigurasi berulang."

**3. Celah Ujian / Jebakan Dewan Penguji:**
> ⚠️ **Perhatian Sidang:** Penguji bertanya: 'Bolehkah method __construct mengembalikan nilai return (misal return false)?' (Jawab: TIDAK BISA! Constructor di PHP tidak boleh mengembalikan nilai; jika inisialisasi gagal, constructor harus melempar Exception).

---

### [47] Static Method & Operator Resolusi Lingkup (::) — Pemanggilan Efisien
- **Bahasa / Lingkungan:** PHP
- **Frekuensi Kemunculan:** Puluhan kali di proyek warung
- **Lokasi Berkas di `warung/`:** `includes/functions.php:50, modules/penjualan/kasir.php:16`

**Contoh Potongan Kode Nyata:**
```php
// Memanggil fungsi pembantu tanpa perlu membuat objek 'new Functions()':
Functions::redirect('index.php', 'Akses ditolak!', 'error');
```

**1. Mengapa Ditulis Begini? (Analisis Logika & Arsitektur):**
Operator titik dua ganda (::) disebut 'Scope Resolution Operator' atau 'Paamayim Nekudotayim'. Operator ini digunakan untuk memanggil method atau konstanta statis (static) langsung dari nama class-nya tanpa perlu melakukan alokasi memori objek dengan 'new'. Sangat efisien untuk kelas utilitas bantuan seperti formatting mata uang, redirect, atau sanitasi teks.

**2. Skrip Jawaban Lisan ke Dewan Penguji:**
> "Izin menjelaskan Dewan Penguji, operator titik dua ganda (::) adalah Scope Resolution Operator. Saya menggunakannya untuk memanggil method statis pada class utilitas Functions secara langsung tanpa overhead instansiasi objek baru, membuat kode lebih ringkas dan hemat memori pada fungsi-fungsi pembantu global."

**3. Celah Ujian / Jebakan Dewan Penguji:**
> ⚠️ **Perhatian Sidang:** Penguji bertanya: 'Bolehkah kita menggunakan variabel $this di dalam sebuah static function?' (Jawab: TIDAK BOLEH! Karena method static tidak terikat pada instance objek manapun, sehingga pseudo-variable $this tidak tersedia di dalamnya).

---

### [48] Pseudo-Variable $this-> — Referensi Instance Objek Aktif
- **Bahasa / Lingkungan:** PHP
- **Frekuensi Kemunculan:** Ratusan kali di proyek warung
- **Lokasi Berkas di `warung/`:** `config/database.php:130, classes/Auth.php:25`

**Contoh Potongan Kode Nyata:**
```php
$this->conn = $database->getConnection();
$stmt = $this->conn->prepare($query);
```

**1. Mengapa Ditulis Begini? (Analisis Logika & Arsitektur):**
Variabel '$this' adalah variabel khusus (pseudo-variable) yang merujuk pada objek yang sedang aktif saat ini. Di dalam method class, $this digunakan untuk membedakan antara variabel lokal di dalam fungsi dengan properti milik instance objek class tersebut.

**2. Skrip Jawaban Lisan ke Dewan Penguji:**
> "Izin menjelaskan, variabel $this adalah pseudo-variable bawaan PHP yang mereferensikan instance objek yang sedang berjalan saat ini. Simbol ini digunakan untuk mengakses properti internal atau memanggil method lain di dalam lingkungan objek yang bersangkutan."

**3. Celah Ujian / Jebakan Dewan Penguji:**
> ⚠️ **Perhatian Sidang:** Penguji bertanya: 'Kapan $this bernilai null atau error?' (Jawab: Ketika dipanggil di luar konteks class objek atau ketika dipanggil di dalam static method).

---


## ==============================================================================
## MODUL 9: FUNGSI UTILITAS & STRUKTUR DATA
## ==============================================================================

### [49] json_encode() & json_decode() — Jembatan Data PHP dan JavaScript
- **Bahasa / Lingkungan:** PHP
- **Frekuensi Kemunculan:** 36 kali (json_encode) & 3 kali (json_decode) di warung
- **Lokasi Berkas di `warung/`:** `modules/barang/index.php:88, includes/functions.php:296, sync.php:20`

**Contoh Potongan Kode Nyata:**
```php
// Kirim data ke browser klien kasir:
echo json_encode(['status' => 'success', 'data' => $daftar_barang]);

// Baca data JSON yang dikirim kasir PWA:
$payload = json_decode(file_get_contents('php://input'), true);
```

**1. Mengapa Ditulis Begini? (Analisis Logika & Arsitektur):**
json_encode() mengubah array atau objek PHP menjadi teks string berformat JSON agar dapat dikonsumsi oleh JavaScript di browser kasir. Sebaliknya, saat kasir PWA mengirimkan antrean transaksi via fetch() dengan body JSON mentah, PHP tidak bisa membacanya lewat $_POST biasa; sistem membaca stream mentah 'php://input' lalu memanggil json_decode($json, true) dengan parameter true agar dikonversi menjadi array asosiatif PHP.

**2. Skrip Jawaban Lisan ke Dewan Penguji:**
> "Izin menjelaskan Dewan Penguji, json_encode() dan json_decode() bertindak sebagai jembatan serialisasi data antara backend PHP dengan frontend JavaScript kasir PWA. Pada endpoint sync.php, json_decode dengan flag associative true digunakan untuk merekonstruksi payload JSON transaksi offline yang dikirimkan klien menjadi struktur array asosiatif siap olah di server."

**3. Celah Ujian / Jebakan Dewan Penguji:**
> ⚠️ **Perhatian Sidang:** Penguji bertanya: 'Apa bedanya json_decode($json) dengan json_decode($json, true)?' (Jawab: Tanpa parameter kedua true, json_decode mengembalikan stdClass Object; dengan true, ia mengembalikan Array Asosiatif).

---

### [50] trim(), explode(), & implode() — Pengolahan String & CSV
- **Bahasa / Lingkungan:** PHP
- **Frekuensi Kemunculan:** Puluhan kali di modul laporan & filter
- **Lokasi Berkas di `warung/`:** `modules/user/log_login.php:50, includes/functions.php:30`

**Contoh Potongan Kode Nyata:**
```php
$bersih = trim($_POST['username']); // Hapus spasi liar di awal/akhir input
$array_kata = explode('-', '2026-11-27'); // Pecah string jadi array: ['2026', '11', '27']
$teks_gabung = implode(', ', $daftar_kategori); // Satukan array jadi teks dipisah koma
```

**1. Mengapa Ditulis Begini? (Analisis Logika & Arsitektur):**
1) trim() menghapus karakter spasi kosong, tab, dan newline yang tidak sengaja tertekan di awal atau akhir input kasir; 2) explode() memecah string menjadi array berdasarkan delimiter tertentu (misal memecah tanggal atau token); 3) implode() (atau join) menyatukan kembali elemen-elemen array menjadi satu string utuh.

**2. Skrip Jawaban Lisan ke Dewan Penguji:**
> "Izin menjelaskan, trim() digunakan untuk sanitasi dasar masukan form agar spasi kosong tidak sengaja tersimpan ke basis data. Explode dan implode saya terapkan pada manipulasi data string dan ekspor file laporan CSV agar pemisahan dan penggabungan delimiter berjalan terstandar."

**3. Celah Ujian / Jebakan Dewan Penguji:**
> ⚠️ **Perhatian Sidang:** Penguji bertanya: 'Apa yang terjadi jika memanggil explode('', $string) dengan delimiter kosong?' (Jawab: Di PHP 8 akan melempar ValueError: explode(): Argument #1 ($separator) cannot be empty; untuk memecah per karakter gunakan str_split()).

---

### [51] Perulangan foreach ($array as $key => $val) — Iterasi Item Keranjang Belanja
- **Bahasa / Lingkungan:** PHP
- **Frekuensi Kemunculan:** Ratusan kali di seluruh modul kasir & laporan
- **Lokasi Berkas di `warung/`:** `modules/penjualan/kasir.php:95, sync.php:70`

**Contoh Potongan Kode Nyata:**
```php
foreach ($keranjang as $index => $item) {
    $subtotal = $item['harga'] * $item['qty'];
    $total_belanja += $subtotal;
}
```

**1. Mengapa Ditulis Begini? (Analisis Logika & Arsitektur):**
Perulangan foreach adalah cara paling aman dan bersih di PHP untuk mengulang setiap elemen di dalam array tanpa perlu mengelola variabel counter $i atau memikirkan batas count($array). Menggunakan foreach mencegah bug 'Array Index Out of Bounds' dan secara otomatis menangani array asosiatif.

**2. Skrip Jawaban Lisan ke Dewan Penguji:**
> "Izin menjelaskan, konstruksi foreach adalah mekanisme iterasi khusus array di PHP yang mengisolasi setiap pasangan indeks dan elemen belanja secara terurut. Saya menggunakannya untuk memproses setiap baris item transaksi kasir saat kalkulasi subtotal dan penyimpanan rincian penjualan ke tabel detail_penjualan."

**3. Celah Ujian / Jebakan Dewan Penguji:**
> ⚠️ **Perhatian Sidang:** Penguji bertanya: 'Jika kita ingin mengubah nilai elemen di dalam array saat looping, bagaimana caranya?' (Jawab: Gunakan tanda ampersand & sebagai referensi, contohnya: foreach ($items as &$item) { $item['diskon'] = 0; } lalu panggil unset($item) setelah loop).

---

### [52] switch ... case ... break ... default — Percabangan Multi-Kondisi
- **Bahasa / Lingkungan:** PHP & JavaScript
- **Frekuensi Kemunculan:** Puluhan kali di modul routing & status
- **Lokasi Berkas di `warung/`:** `index.php:30, modules/laporan/index.php:25`

**Contoh Potongan Kode Nyata:**
```php
switch ($aksi) {
    case 'tambah':
        simpanBarangBaru();
        break;
    case 'edit':
        perbaruiBarang();
        break;
    case 'hapus':
        hapusBarang();
        break;
    default:
        tampilkanDaftarBarang();
        break;
}
```

**1. Mengapa Ditulis Begini? (Analisis Logika & Arsitektur):**
Struktur switch-case digunakan ketika satu variabel dievaluasi terhadap banyak kemungkinan nilai konstan. Struktur ini jauh lebih rapi, terstruktur, dan lebih mudah dibaca dibanding rantai if - elseif - elseif - else yang panjang. Kata kunci 'break' wajib disertakan untuk menghentikan aliran agar eksekusi tidak bocor ke case di bawahnya (Fall-through bug). Klausa 'default' bertindak sebagai penanganan fallback jika tidak ada case yang cocok.

**2. Skrip Jawaban Lisan ke Dewan Penguji:**
> "Izin menjelaskan Dewan Penguji, struktur switch-case digunakan sebagai dispatcher aksi pada pengontrol halaman (controller) untuk mengevaluasi parameter aksi. Penggunaan switch mempermudah keterbacaan kode (clean code) dibandingkan if-else berjenjang, dan kata kunci break menjamin eksekusi kode berhenti tepat pada aksi yang dipilih."

**3. Celah Ujian / Jebakan Dewan Penguji:**
> ⚠️ **Perhatian Sidang:** Penguji bertanya: 'Apa yang terjadi jika kita lupa menulis kata kunci break pada suatu case?' (Jawab: Terjadi fenomena Fall-through, di mana PHP akan terus mengeksekusi kode pada case berikutnya meskipun kondisinya tidak cocok).

---

### [53] date() & strtotime() — Perhitungan & Format Waktu Transaksi
- **Bahasa / Lingkungan:** PHP
- **Frekuensi Kemunculan:** Puluhan kali di modul kasir & laporan
- **Lokasi Berkas di `warung/`:** `modules/penjualan/kasir.php:50, modules/user/log_login.php:60`

**Contoh Potongan Kode Nyata:**
```php
$sekarang = date('Y-m-d H:i:s'); // Format standar MariaDB DATETIME
$tujuh_hari_lalu = date('Y-m-d', strtotime('-7 days'));
```

**1. Mengapa Ditulis Begini? (Analisis Logika & Arsitektur):**
date('Y-m-d H:i:s') menghasilkan teks waktu saat ini yang sesuai dengan format penyimpanan kolom DATETIME MariaDB. Fungsi strtotime() adalah fungsi parser waktu yang mengubah representasi string relatif dalam bahasa Inggris (seperti '-7 days', '+1 month', 'now') menjadi angka detik Unix Timestamp, mempermudah pembuatan filter laporan mingguan dan bulanan koperasi tanpa perlu rumus matematika kalender yang rumit.

**2. Skrip Jawaban Lisan ke Dewan Penguji:**
> "Izin menjelaskan, date() digunakan untuk memformat tanggal dan jam ke dalam standar ISO YYYY-MM-DD HH:MM:SS sesuai spesifikasi MariaDB. Sedangkan strtotime() digunakan untuk kalkulasi rentang tanggal dinamis pada filter laporan penjualan mingguan atau bulanan koperasi secara akurat."

**3. Celah Ujian / Jebakan Dewan Penguji:**
> ⚠️ **Perhatian Sidang:** Penguji bertanya: 'Bagaimana cara memastikan jam yang dihasilkan date() sesuai dengan Waktu Indonesia Barat (WIB)?' (Jawab: Wajib menetapkan zona waktu via date_default_timezone_set('Asia/Jakarta') di file konfigurasi utama).

---

### [54] PRIMARY KEY, UNIQUE KEY, & FOREIGN KEY — Integritas Skema Relasional DDL
- **Bahasa / Lingkungan:** SQL DDL (skema_db.sql)
- **Frekuensi Kemunculan:** Di seluruh 11 tabel MariaDB warung
- **Lokasi Berkas di `warung/`:** `skema_db.sql:10-150, Bab IV Subbab 4.3.3`

**Contoh Potongan Kode Nyata:**
```php
CREATE TABLE barang (
    id_barang INT AUTO_INCREMENT PRIMARY KEY,
    kode_barang VARCHAR(50) NOT NULL UNIQUE,
    nama_barang VARCHAR(100) NOT NULL,
    id_pemilik INT NULL,
    FOREIGN KEY (id_pemilik) REFERENCES pemilik_titipan(id_pemilik) ON DELETE SET NULL
) ENGINE=InnoDB;
```

**1. Mengapa Ditulis Begini? (Analisis Logika & Arsitektur):**
Ini adalah fondasi INTEGRITAS DATA di tingkat skema fisik database: 1) 'PRIMARY KEY' (id_barang) adalah pengidentifikasi unik mutlak untuk setiap baris dan diindeks dengan B-Tree; 2) 'UNIQUE KEY' (kode_barang) menjamin tidak ada barcode ganda yang tersimpan di sistem kasir; 3) 'FOREIGN KEY' (id_pemilik) menjamin integritas referensial antar-tabel, di mana sistem menolak jika ada data relasi palsu; 4) 'ENGINE=InnoDB' wajib dipilih agar fitur Foreign Key dan Transaksi ACID (commit/rollback) berfungsi.

**2. Skrip Jawaban Lisan ke Dewan Penguji:**
> "Izin Dewan Penguji, penetapan PRIMARY KEY, UNIQUE KEY, dan FOREIGN KEY pada skema DDL MariaDB adalah pilar penjamin Integritas Data Relasional (Referential Integrity). PRIMARY KEY menjamin keunikan identitas entitas, UNIQUE KEY pada kode_barang mencegah duplikasi pemindaian barcode kasir, dan FOREIGN KEY dengan mesin InnoDB memastikan hubungan antar-tabel terkontrol secara ketat sehingga tidak ada data detail transaksi atau barang konsinyasi titipan yang berstatus yatim (orphaned record)."

**3. Celah Ujian / Jebakan Dewan Penguji:**
> ⚠️ **Perhatian Sidang:** Penguji bertanya: 'Apa arti klausul ON DELETE SET NULL pada foreign key tersebut?' (Jawab: Jika data pemilik titipan dihapus dari sistem, maka kolom id_pemilik pada barang titipan tersebut otomatis diubah menjadi NULL tanpa menghapus data barangnya, sehingga riwayat penjualan barang tersebut di kasir tetap utuh).

---
