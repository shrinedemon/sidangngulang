# BUKU SAKU & PANDUAN PEMBELAJARAN SINTAKS KODING PROYEK WARUNG
## SMANDAMART POS PROGRESSIVE WEB APP (PWA) — KOPERASI SMAN 2 BANDAR LAMPUNG
**Penyusun:** Muhammad Daffa Pratama (121140130) | **Program Studi:** Teknik Informatika ITERA
**Fokus Dokumen:** Hafalan Cepat List Perbandingan Sintaks ('X untuk ini, sedangkan Y untuk itu') & Kotak Detail Bedah 54 Sintaks Koding untuk Persiapan Sidang Ulang Skripsi.

---

# BAGIAN 1: FORMULA HAFALAN KILAT PERBANDINGAN SINTAKS ("X UNTUK INI, SEDANGKAN Y UNTUK ITU")
> 💡 **Gunakan bagian ini untuk hafalan super cepat (10 menit sebelum masuk ruang sidang)!**

### 📌 KELOMPOK 01: OPERATOR SAMA DENGAN & PEMBANDING
- **`= (Satu Sama Dengan)`** : Untuk MENGISI / MENUGASKAN nilai ke dalam variabel (Assignment). Contoh: $total = 50000;
- **`== (Dua Sama Dengan)`** : Untuk MEMBANDINGKAN NILAI SAJA tanpa peduli tipe datanya (Loose Equality). Contoh: '5' == 5 bernilai TRUE karena PHP otomatis mengonversi string ke integer.
- **`=== (Tiga Sama Dengan)`** : Untuk MEMBANDINGKAN NILAI DAN TIPE DATA SEKALIGUS secara mutlak (Strict Equality). Contoh: '5' === 5 bernilai FALSE karena string tidak sama dengan integer. Wajib untuk cek hak akses kasir agar tidak tembus bypass.
- **`!= (Tidak Sama Dengan)`** : Untuk mengecek apakah nilainya berbeda tanpa mengecek tipe data (Loose Inequality).
- **`!== (Tidak Identik)`** : Untuk mengecek apakah nilai ATAU tipe datanya berbeda secara mutlak (Strict Inequality). Wajib untuk mengecek hasil false boolean vs angka 0.

### 📌 KELOMPOK 02: SIMBOL TANDA TANYA & PENGUJIAN KONDISI
- **`? (Tanda Tanya SQL)`** : Placeholder parameter aman pada Prepared Statement PDO (WHERE id = ?). Mencegah 100% SQL Injection karena data disuntikkan terpisah dari instruksi SQL.
- **`? dan : (Operator Ternary)`** : Shorthand IF-ELSE satu baris: (kondisi) ? nilai_true : nilai_false. Digunakan untuk pewarnaan badge status kasir.
- **`?? (Null Coalescing)`** : Untuk memberikan NILAI DEFAULT FALLBACK jika variabel bernilai NULL atau belum diset ($_GET['cari'] ?? ''). Mencegah error PHP Warning Undefined key.
- **`?: (Elvis Operator)`** : Ternary singkat tanpa nilai tengah: $a ?: $default (jika $a truthy gunakan $a, jika falsy/kosong gunakan $default).

### 📌 KELOMPOK 03: SIMBOL PANAH & AKSES OBJEK
- **`-> (Single Arrow Objek)`** : Untuk MEMANGGIL METHOD ATAU PROPERTI OBJEK dari class yang di-instansiasi via 'new' ($db->prepare(), $auth->checkPermission()).
- **`=> (Double Arrow Array)`** : Untuk MEMASANGKAN KUNCI (KEY) DENGAN NILAI (VALUE) pada Array Asosiatif (['status' => 'success', 'total' => 15000]).
- **`:: (Scope Resolution Operator)`** : Untuk MEMANGGIL METHOD STATIS ATAU KONSTANTA langsung dari nama class tanpa membuat objek 'new' (Functions::redirect(), PDO::FETCH_ASSOC).
- **`$this-> (Pseudo-variable)`** : Merujuk ke instance objek yang sedang aktif berjalan di dalam class saat ini ($this->conn).

### 📌 KELOMPOK 04: SIMBOL TEKS STRING & ARITMATIKA
- **`. (Titik Penggabung)`** : Khusus untuk MENGGABUNGKAN DUA TEKS STRING di PHP ('Halo ' . 'Daffa' = 'Halo Daffa'). Jangan pakai + untuk string di PHP.
- **`+ (Tanda Tambah)`** : Khusus untuk OPERASI PENJUMLAHAN ANGKA MATEMATIKA (10 + 5 = 15).
- **`.= (Titik Sama Dengan)`** : Untuk MENAMBAHKAN TEKS BARU ke akhir variabel teks yang sudah ada ($query .= ' AND status = 1').
- **`+= dan -=`** : Untuk MENAMBAH ATAU MENGURANG angka pada variabel yang sama ($total += $subtotal; $stok -= $qty).
- **`++ dan --`** : Untuk MENAMBAH 1 ANGKA (Increment) atau MENGURANG 1 ANGKA (Decrement) pada counter perulangan.

### 📌 KELOMPOK 05: OPERATOR LOGIKA & EVALUASI CEPAT
- **`&& (Logical AND)`** : KEDUA SYARAT WAJIB BENAR SEMUA. Menerapkan Short-circuit: jika syarat kiri salah, syarat kanan tidak pernah dieksekusi.
- **`|| (Logical OR)`** : SALAH SATU SYARAT SAJA SUDAH CUKUP BENAR. Jika syarat kiri benar, syarat kanan langsung dilewati.
- **`! (Logical NOT)`** : MEMBALIKKAN KONDISI BOOLEAN (!empty($cari) artinya jika variabel cari tidak kosong).

### 📌 KELOMPOK 06: SUPERGLOBALS & PROTOKOL HTTP
- **`$_POST`** : Menerima data dari HTTP REQUEST BODY di balik layar. Wajib untuk login & transaksi bayar kasir karena aman dan tidak muncul di URL bar.
- **`$_GET`** : Menerima data dari URL QUERY STRING (?id=5&cari=kopi). Cocok untuk pencarian, filter laporan, dan pagination agar link bisa di-copy/bookmark.
- **`$_SESSION`** : Menyimpan status login dan hak akses pengguna DI SERVER, dihubungkan dengan token cookie PHPSESSID di browser kasir.
- **`$_SERVER`** : Menyimpan metadata server Apache ($_SERVER['REQUEST_METHOD'] === 'POST' untuk validasi form).
- **`header('Location: ...')`** : Mengalihkan peramban pengguna ke halaman lain (HTTP 302 Redirect).
- **`exit() / die()`** : MENGHENTIKAN INTERPRETER SERVER SEKETIKA. Wajib dipanggil setelah redirect agar baris kode rahasia di bawahnya tidak bocor dieksekusi!

### 📌 KELOMPOK 07: DATABASE PDO & INTEGRITAS DATA TRANSAKSI ACID
- **`new PDO(...)`** : Koneksi basis data seragam berorientasi objek yang mendukung transaksi ACID dan mencegah SQL Injection.
- **`$db->prepare()`** : Menyusun cetak biru query SQL dengan placeholder (?) agar data dipisahkan secara mutlak dari instruksi kode.
- **`$stmt->execute()`** : Menyuntikkan array parameter data ke placeholder secara aman.
- **`$stmt->fetch(PDO::FETCH_ASSOC)`** : Mengambil 1 BARIS data sebagai array asosiatif dengan nama kolom sebagai kuncinya (hemat memori RAM server).
- **`$stmt->fetchAll()`** : Mengambil SELURUH BARIS data sekaligus ke memori (cocok untuk tabel data master).
- **`$db->beginTransaction()`** : MENGUNCI TRANSAKSI DIMULAI. State basis data dibekukan, perubahan belum ditulis permanen ke disk.
- **`$db->commit()`** : MENYIMPAN SELURUH OPERASI TRANSAKSI PERMANEN jika faktur, detail item, dan pengurangan stok semua sukses.
- **`$db->rollBack()`** : MEMBATALKAN TOTAL SELURUH TRANSAKSI jika ada satu saja item yang gagal (Bukti nyata Integritas Data Kasir!).
- **`$db->lastInsertId()`** : Mengambil ID auto-increment faktur terbaru secara thread-safe untuk dipasang sebagai foreign key di detail penjualan.
- **`try ... catch`** : Menangkap error eksepsi basis data agar sistem tidak crash dan tidak membocorkan struktur tabel ke publik.

### 📌 KELOMPOK 08: KEAMANAN SIBER, SESI & KRIPTOGRAFI
- **`password_hash()`** : Mengamankan kata sandi menjadi HASH SATU ARAH BCRYPT dengan salt acak dan work factor tinggi (Anti Brute-Force & Rainbow Table).
- **`password_verify()`** : Memverifikasi kecocokan sandi terhadap hash tanpa pernah membuka dekripsi hash (aman dari Timing Attack).
- **`session_regenerate_id(true)`** : Menerbitkan ID sesi baru acak saat login sukses dan menghapus sesi lama untuk menolak serangan Session Fixation.
- **`random_bytes(32) & bin2hex()`** : Menghasilkan token CSRF acak dengan entropi kriptografis dari kernel OS untuk melindungi formulir kasir.
- **`htmlspecialchars()`** : Menetralkan karakter <script> menjadi entitas teks aman (&lt;script&gt;) saat dicetak ke layar HTML (Anti XSS).
- **`number_format()`** : Mengubah angka mentah database menjadi format rupiah bertitik (Rp 15.000) untuk tampilan kasir.

### 📌 KELOMPOK 09: SQL QUERY DATABASE MARIADB
- **`COALESCE(SUM(total), 0)`** : MENGGANTI HASIL NULL DENGAN ANGKA 0 jika belum ada penjualan hari ini, mencegah error matematika PHP.
- **`DATE(tanggal_penjualan)`** : MEMOTONG JAM-MENIT-DETIK dari kolom DATETIME agar filter transaksi harian akurat.
- **`COUNT(*) vs SUM()`** : COUNT(*) menghitung TOTAL STRUK/BARIS transaksi, sedangkan SUM() menjumlahkan TOTAL RUPIAH/KUANTITAS.
- **`INNER JOIN`** : HANYA MENAMPILKAN DATA JIKA KEDUA TABEL SALING BERHUBUNGAN (struk penjualan dengan rincian itemnya).
- **`LEFT JOIN`** : MENAMPILKAN SEMUA DATA TABEL KIRI meskipun di tabel kanan kosong/NULL (barang toko tetap tampil meski bukan barang titipan).

### 📌 KELOMPOK 10: JAVASCRIPT & AJAX CLIENT-SIDE
- **`const`** : Variabel KONSTAN yang nilainya tetap dan tidak bisa di-reassign (URL API, konfigurasi).
- **`let`** : Variabel DINAMIS dengan block-scope {} yang nilainya bisa berubah (total hitungan belanja kasir).
- **`var`** : Sintaks variabel LAMA ber-function scope yang rawan bug hoisting (sudah ditinggalkan di JS modern).
- **`async function`** : Fungsi yang berjalan ASINKRON DI LATAR BELAKANG dan mengembalikan Promise.
- **`await`** : MENUNGGU HASIL PROMISE SELESAI tanpa membuat layar kasir freeze/macet (Non-blocking I/O).
- **`fetch()`** : Mengirim dan menerima request HTTP secara AJAX modern tanpa me-reload halaman kasir.
- **`JSON.stringify()`** : Mengubah OBJEK JavaScript menjadi TEKS STRING JSON agar bisa dikirim lewat jaringan.
- **`JSON.parse()`** : Mengubah TEKS STRING JSON dari server menjadi OBJEK JavaScript aktif di memori browser.
- **`event.preventDefault()`** : MENCEGAH FORM ME-RELOAD HALAMAN bawaan browser saat tombol bayar ditekan kasir.

### 📌 KELOMPOK 11: ARSITEKTUR PWA, SERVICE WORKER & OFFLINE ENGINE
- **`navigator.serviceWorker.register()`** : Mendaftarkan background worker thread sw.js untuk mengendalikan lalu lintas jaringan browser kasir.
- **`caches.open() & caches.match()`** : Strategi CACHE-FIRST: menyimpan dan menyajikan aset visual kasir (HTML, CSS, JS) dari memori lokal saat offline.
- **`event.respondWith()`** : Mencegat request HTTP browser dan menjawabnya langsung menggunakan aset dari Cache Storage lokal.
- **`window.indexedDB.open()`** : Basis data NoSQL lokal browser kasir berkapasitas ratusan MB, asinkron, dan mendukung transaksi (jauh lebih unggul dari localStorage yang cuma 5MB).
- **`navigator.onLine`** : Properti pendeteksi apakah perangkat kasir sedang terhubung jaringan atau offline, memicu sinkronisasi otomatis.

### 📌 KELOMPOK 12: OOP (OBJECT ORIENTED PROGRAMMING) & STRUKTUR KELAS
- **`class`** : Cetak biru / template pembungkus fungsi dan data terpadu.
- **`new`** : Membuat instance objek nyata di memori berdasarkan cetak biru class ($auth = new Auth()).
- **`public`** : Method atau properti yang BISA DIAKSES BEBAS dari luar class.
- **`private`** : Method atau properti sensitif yang HANYA BISA DIAKSES DI DALAM class itu sendiri.
- **`__construct()`** : Magic method yang OTOMATIS BERJALAN PERTAMA KALI saat objek dibuat via 'new'.
- **`json_encode() & json_decode()`** : Jembatan serialisasi data antara backend PHP dengan frontend JavaScript kasir PWA.
- **`PRIMARY KEY vs FOREIGN KEY`** : PRIMARY KEY menjamin keunikan identitas baris, sedangkan FOREIGN KEY menjaga integritas relasi antar-tabel dengan mesin InnoDB.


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
## MODUL 7: ARSITEKTUR PWA & OFFLINE ENGINE
## ==============================================================================

### [38] Portabilitas vs Konektivitas — Kenapa PWA Dipilih untuk Kasir?
- **Bahasa / Lingkungan:** Konsep Arsitektur Rekayasa Perangkat Lunak
- **Frekuensi Kemunculan:** Fondasi Arsitektur Skripsi
- **Lokasi Berkas di `warung/`:** `Bab I, Bab III, Bab IV, dan seluruh modul PWA warung`

**Contoh Potongan Kode Nyata:**
```php
// Konfigurasi Web App Manifest & Service Worker:
// Memungkinkan aplikasi diinstal di Windows, Android, dan Linux tanpa kompilasi terpisah.
```

**1. Mengapa Ditulis Begini? (Analisis Logika & Arsitektur):**
Ini adalah jawaban langsung atas evaluasi penguji Anda! Mengapa PWA? PWA sejatinya bukan sekadar solusi saat mati lampu/konektivitas, melainkan keunggulan utama PWA adalah PORTABILITAS TINGGI (Cross-Platform Portability): satu basis kode web tunggal (HTML5, CSS3, JS, PHP) dapat berjalan dan diinstal layaknya aplikasi native di laptop kasir Windows, tablet iPad manajer koperasi, maupun smartphone Android staf gudang tanpa perlu membangun 3 aplikasi terpisah dengan Java Android, Swift iOS, dan C# Windows. Fitur Service Worker dan IndexedDB melengkapi portabilitas ini dengan ketahanan operasional saat sinyal wifi koperasi melemah.

**2. Skrip Jawaban Lisan ke Dewan Penguji:**
> "Izin Dewan Penguji, fokus utama pemilihan Progressive Web App (PWA) pada sistem SMANDAMART Koperasi ini berakar pada aspek Portabilitas Perangkat Lunak (Software Portability) sesuai standar ISO/IEC 25010. PWA memungkinkan satu basis kode terpadu diinstal secara mulus di berbagai lingkungan operasional koperasi—mulai dari komputer desktop kasir Windows hingga perangkat bergerak Android staf gudang tanpa perlu kompilasi terpisah. Fitur offline engine yang disediakan oleh Service Worker dan IndexedDB menjamin bahwa portabilitas tersebut tetap tangguh beroperasi secara mandiri saat terjadi fluktuasi jaringan, sementara integritas datanya tetap terjaga melalui mekanisme rekonsiliasi transaksi saat sistem kembali terhubung ke server pusat."

**3. Celah Ujian / Jebakan Dewan Penguji:**
> ⚠️ **Perhatian Sidang:** Penguji bertanya: 'Kenapa tidak membuat aplikasi Android native saja dengan Kotlin/Flutter?' (Jawab: Karena koperasi membutuhkan sistem kasir desktop dengan barcode scanner laser dan printer thermal USB di komputer Windows, sekaligus mobilitas di Android; membuat native terpisah membutuhkan biaya dan waktu pemeliharaan dua kali lipat, sedangkan PWA memberikan portabilitas multi-platform dengan single codebase).

---

### [39] navigator.serviceWorker.register() — Pendaftaran Service Worker
- **Bahasa / Lingkungan:** JavaScript PWA API
- **Frekuensi Kemunculan:** 1 kali di modul kasir
- **Lokasi Berkas di `warung/`:** `modules/penjualan/kasir.php:313, assets/js/main.js:40`

**Contoh Potongan Kode Nyata:**
```php
if ('serviceWorker' in navigator) {
    navigator.serviceWorker.register(BASE_URL + 'sw.js')
        .then(reg => console.log('Service Worker terdaftar di scope:', reg.scope))
        .catch(err => console.error('Pendaftaran Service Worker gagal:', err));
}
```

**1. Mengapa Ditulis Begini? (Analisis Logika & Arsitektur):**
Pengecekan 'serviceWorker' in navigator adalah bentuk 'Progressive Enhancement' (memastikan peramban browser kasir mendukung fitur PWA sebelum menjalankannya). Method register() mendaftarkan berkas 'sw.js' sebagai background worker thread independen yang berjalan di luar siklus hidup halaman web kasir. Berkas ini memiliki scope kendali jaringan terhadap seluruh request di folder tersebut.

**2. Skrip Jawaban Lisan ke Dewan Penguji:**
> "Izin menjelaskan, method navigator.serviceWorker.register() bertugas mendaftarkan skrip sw.js sebagai thread Service Worker di latar belakang browser kasir. Pemeriksaan 'serviceWorker' in navigator menerapkan prinsip Progressive Enhancement agar sistem kasir tetap dapat digunakan secara normal pada peramban web lama yang belum mendukung PWA."

**3. Celah Ujian / Jebakan Dewan Penguji:**
> ⚠️ **Perhatian Sidang:** Penguji bertanya: 'Kenapa Service Worker wajib dijalankan di atas protokol HTTPS atau localhost?' (Jawab: Karena Service Worker memiliki wewenang mencegat lalu lintas jaringan; demi keamanan dari serangan Man-in-the-Middle (MitM), browser mewajibkan koneksi terenkripsi HTTPS kecuali di lingkungan pengembangan localhost).

---

### [40] caches.open() & caches.match() — Mekanisme Caching UI Kasir
- **Bahasa / Lingkungan:** JavaScript Cache Storage API
- **Frekuensi Kemunculan:** Berkas sw.js
- **Lokasi Berkas di `warung/`:** `modules/penjualan/sw.js:25-78`

**Contoh Potongan Kode Nyata:**
```php
const CACHE_NAME = 'smandamart-v1';
const ASSETS_TO_CACHE = [
    './kasir.php',
    './assets/css/style.css',
    './assets/js/kasir.js',
    './assets/img/logo.png'
];

// Saat instalasi: simpan aset ke cache lokal browser
self.addEventListener('install', event => {
    event.waitUntil(
        caches.open(CACHE_NAME).then(cache => cache.addAll(ASSETS_TO_CACHE))
    );
});
```

**1. Mengapa Ditulis Begini? (Analisis Logika & Arsitektur):**
Cache Storage API adalah sistem penyimpanan pasangan Request/Response HTTP di dalam browser. caches.open() membuka memori penyimpanan aset statis, dan cache.addAll() mengunduh seluruh file tampilan UI kasir saat pertama kali aplikasi dibuka. Ketika kasir offline, caches.match(event.request) mencari kecocokan file di memori lokal peramban. Jika ditemukan, file langsung disajikan tanpa membutuhkan koneksi internet sama sekali.

**2. Skrip Jawaban Lisan ke Dewan Penguji:**
> "Izin Dewan Penguji, fungsi caches.open() dan caches.match() merupakan implementasi strategi Cache-First untuk aset antarmuka statis kasir (HTML shell, CSS, JS, dan icon). Melalui mekanisme ini, aset visual kasir telah di-cache ke dalam penyimpanan peramban pada event install, sehingga aplikasi kasir dapat dibuka secara instan meskipun koneksi jaringan server terputus sepenuhnya."

**3. Celah Ujian / Jebakan Dewan Penguji:**
> ⚠️ **Perhatian Sidang:** Penguji bertanya: 'Bagaimana cara memperbarui tampilan kasir jika ada perubahan kodingan CSS/JS di server?' (Jawab: Mengubah string versi CACHE_NAME dari 'v1' menjadi 'v2'; saat Service Worker baru terdeteksi, event activate akan menghapus cache lama v1 dan mengunduh aset baru v2).

---

### [41] event.respondWith() — Pencegatan Request HTTP oleh Service Worker
- **Bahasa / Lingkungan:** JavaScript Service Worker Event
- **Frekuensi Kemunculan:** 2 kali di berkas sw.js
- **Lokasi Berkas di `warung/`:** `modules/penjualan/sw.js:65`

**Contoh Potongan Kode Nyata:**
```php
self.addEventListener('fetch', event => {
    event.respondWith(
        caches.match(event.request).then(cachedResponse => {
            return cachedResponse || fetch(event.request);
        })
    );
});
```

**1. Mengapa Ditulis Begini? (Analisis Logika & Arsitektur):**
Service Worker bertindak sebagai Network Proxy internal di komputer kasir. Setiap kali browser meminta halaman web atau file (event 'fetch'), event.respondWith() membajak permintaan tersebut. Ia memeriksa: 'Apakah file ini ada di memori cache lokal?'. Jika ada, kirim dari memori lokal (cachedResponse). Jika tidak ada, barulah teruskan permintaan ke server internet melalui fetch(event.request). Ini menghasilkan arsitektur Offline-First yang tangguh.

**2. Skrip Jawaban Lisan ke Dewan Penguji:**
> "Izin menjelaskan, event.respondWith() adalah method milik event fetch yang mencegat setiap permintaan lalu lintas HTTP keluar dari halaman kasir. Method ini mengevaluasi apakah permintaan tersebut dapat dipenuhi dari penyimpanan Cache Storage lokal sebelum memutuskan untuk meneruskannya ke jaringan fisik, menjamin kelancaran navigasi kasir saat offline."

**3. Celah Ujian / Jebakan Dewan Penguji:**
> ⚠️ **Perhatian Sidang:** Penguji bertanya: 'Apakah request POST untuk simpan transaksi kasir boleh di-cache via event.respondWith()?' (Jawab: TIDAK BISA! Cache API browser hanya mendukung request ber-metode GET; request transaksi POST yang gagal harus dialihkan dan disimpan ke IndexedDB).

---

### [42] window.indexedDB.open() — Basis Data Lokal NoSQL Browser Kasir
- **Bahasa / Lingkungan:** JavaScript IndexedDB API
- **Frekuensi Kemunculan:** Modul penyimpanan offline warung
- **Lokasi Berkas di `warung/`:** `modules/penjualan/includes/idb-manager.js:11`

**Contoh Potongan Kode Nyata:**
```php
const request = window.indexedDB.open('POS_Offline_DB', 1);
request.onupgradeneeded = (e) => {
    const db = e.target.result;
    if (!db.objectStoreNames.contains('antrean_transaksi')) {
        db.createObjectStore('antrean_transaksi', { keyPath: 'id', autoIncrement: true });
    }
};
```

**1. Mengapa Ditulis Begini? (Analisis Logika & Arsitektur):**
Kenapa IndexedDB, bukan localStorage? 1) localStorage terbatas hanya 5MB, beroperasi secara SINKRON (memperlambat kinerja UI kasir), dan hanya bisa menyimpan string sederhana; 2) Sebaliknya, IndexedDB adalah basis data NoSQL transaksional di dalam browser dengan kapasitas besar (ratusan Megabyte), beroperasi secara ASINKRON (tidak membuat browser freeze), mendukung transaksi atomik (IDBTransaction), dan mampu menyimpan objek JavaScript kompleks lengkap dengan detail item belanja kasir.

**2. Skrip Jawaban Lisan ke Dewan Penguji:**
> "Izin Dewan Penguji, basis data lokal IndexedDB dipilih alih-alih localStorage karena IndexedDB menyediakan sistem penyimpanan NoSQL berbasis objek transaksional yang beroperasi secara asinkron. Kapasitas penyimpanan IndexedDB mencapai ratusan Megabyte dan mendukung Object Store dengan indexing, sehingga mampu menampung antrean ratusan transaksi kasir offline beserta detail itemnya tanpa memblokir thread antarmuka pengguna."

**3. Celah Ujian / Jebakan Dewan Penguji:**
> ⚠️ **Perhatian Sidang:** Penguji bertanya: 'Kapan event onupgradeneeded pada IndexedDB terpicu?' (Jawab: Terpicu saat basis data pertama kali dibuat, atau saat parameter versi basis data dinaikkan ke nomor yang lebih tinggi).

---

### [43] navigator.onLine & Sinkronisasi Otomatis Antrean Kasir
- **Bahasa / Lingkungan:** JavaScript Browser API
- **Frekuensi Kemunculan:** Modul sinkronisasi warung
- **Lokasi Berkas di `warung/`:** `modules/penjualan/includes/sync-manager.js:25`

**Contoh Potongan Kode Nyata:**
```php
window.addEventListener('online', () => {
    console.log('Jaringan kembali terhubung! Memulai sinkronisasi antrean...');
    sinkronkanDataKeServer();
});
window.addEventListener('offline', () => {
    console.warn('Jaringan terputus. Mengaktifkan mode kasir offline.');
});
```

**1. Mengapa Ditulis Begini? (Analisis Logika & Arsitektur):**
Properti 'navigator.onLine' mengembalikan nilai boolean (true jika terhubung, false jika offline). Event 'online' dan 'offline' mendeteksi perubahan status jaringan secara otomatis. Ketika kasir yang tadinya offline kembali mendapatkan sinyal wifi, event 'online' memicu fungsi sinkronisasi: membaca seluruh antrean transaksi di IndexedDB lalu mengirimkannya secara berurutan ke 'sync.php' di server MariaDB.

**2. Skrip Jawaban Lisan ke Dewan Penguji:**
> "Izin menjelaskan, event listener online dan offline bertugas mendeteksi perubahan konektivitas perangkat kasir secara realtime. Saat peramban mendeteksi status online kembali aktif, sistem secara otomatis mengeksekusi modul rekonsiliasi untuk mengirimkan seluruh antrean transaksi yang tertampung di IndexedDB ke endpoint sync.php di server pusat secara terurut."

**3. Celah Ujian / Jebakan Dewan Penguji:**
> ⚠️ **Perhatian Sidang:** Penguji bertanya: 'Apakah navigator.onLine menjamin 100% server bisa diakses?' (Jawab: Tidak selalu; navigator.onLine hanya memeriksa koneksi ke router/LAN lokal; jika internet/server mati tapi kasir masih terhubung ke router wifi, nilainya tetap true. Oleh karena itu sistem warung tetap menguji respon ping fetch HTTP sebelum mulai sinkronisasi).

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
