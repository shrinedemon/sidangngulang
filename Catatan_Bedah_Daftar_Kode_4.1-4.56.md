# CATATAN BEDAH DAFTAR KODE BAB IV
## Kode 4.1 – 4.56 — "Sintaks ini mengubah tampilan yang mana?"

**Objek belajar:** `thesis.pdf` (Bab IV — Implementasi Sistem), proyek `warung no offline/` (arsitektur final **Pure SQL + App Shell**)
**Cara baca:** setiap kode dijelaskan 4 hal: (1) layar/gambar yang terhubung, (2) fungsi, (3) jenis pengaruhnya ke tampilan, (4) baris sintaks penting → apa yang berubah di layar.

---

## 0. KUNCI DULU: 3 JENIS PENGARUH KODE KE TAMPILAN

| Label | Arti | Contoh di proyek ini |
|---|---|---|
| 🎨 **A — MENGUBAH TAMPILAN** | Kode menulis HTML/CSS/JS yang langsung mengatur bentuk, warna, posisi, atau memunculkan elemen | `sticky-top`, `col-8`, `badge bg-success`, `<style>.form-control-lg{padding-right:45px}</style>`, modal scanner, manifest PWA |
| 🖼️ **B — MENAMPILKAN DATA** | Desain halaman tetap, tetapi **isi** (angka, baris tabel, grafik, badge) berubah karena hasil kueri SQL/filter | kartu dashboard, tabel log, grafik tren, saldo hutang |
| ⚙️ **C — FUNGSI SAJA** | Tidak ada perubahan visual saat normal; hanya menjaga logika, keamanan, atau menyimpan data. Kalau gagal, biasanya baru muncul pesan error/redirect | `beginTransaction()`, `password_hash()`, validasi, otorisasi, logout, `Functions::redirect()` |

**Prinsip penting yang sering ditanyakan penguji:**
1. PHP **tidak menggambar layar**. PHP hanya menghasilkan teks HTML. Yang "menggambar" adalah HTML + CSS (Bootstrap) di browser.
2. Karena itu, kode yang isinya hanya `if`, `try`, `prepare()`, `commit()`, `session_destroy()` **tidak akan kelihatan** di screenshot — itu wajar, bukan berarti kodenya tidak berfungsi.
3. Kode yang mengubah tampilan hampir selalu mengandung salah satu dari: `echo` / `<?= ?>`, tag HTML, nama class CSS, `header('Location: ...')`, atau JavaScript yang menyentuh DOM (`innerHTML`, `classList`, `style.display`).
4. Kode yang hanya mengubah **isi** tampilan mengandung `SELECT ... FROM ...` lalu hasilnya di-loop dengan `foreach` menjadi baris tabel/kartu.
5. Beberapa kode di Bab IV adalah **potongan (excerpt)** — di daftar kode ada komentar `... ditiadakan`. Efek yang dijelaskan di bawah adalah efek fitur utuh di file aslinya.

---

## 1. INDEKS CEPAT 56 KODE

| No | Topik / Layar | Jenis | Yang berubah di layar |
|---|---|---|---|
| 4.1 | Log Login — filter + ekspor CSV | 🖼️ B | Baris tabel tersaring; klik ekspor → file CSV terunduh |
| 4.2 | Dashboard Admin — agregasi | 🖼️ B | Angka 4 kartu statistik & peringatan stok |
| 4.3 | Mode Kasir — inisialisasi | ⚙️ C | Isi dropdown metode bayar & data barang; tombol scan |
| 4.4 | Void transaksi (admin) | ⚙️ C | Status nota berubah menjadi **Batal**, stok naik, alert bila bukan admin |
| 4.5 | Daftar Barang — pencarian | 🖼️ B | Daftar saran (autocomplete) & baris tabel hasil cari |
| 4.6 | Tambah Barang — simpan | ⚙️ C | Pesan error di form / pindah halaman + notifikasi sukses |
| 4.7 | Update Stok — AJAX | ⚙️ C | Pesan error/sukses di panel AJAX tanpa reload |
| 4.8 | Data Pemilik Titipan | 🖼️ B | Kartu/baris pemilik + angka jumlah barang, stok, nilai |
| 4.9 | Barang Titipan — filter | 🖼️ B | Tabel tersaring; kolom untung per item & potensi untung |
| 4.10 | Saldo Hutang Titipan | 🖼️ B | 3 kartu metrik + urutan tabel berdasarkan sisa hutang |
| 4.11 | Bayar ke Pemilik | ⚙️ C | Pesan error nominal > hutang; saldo turun setelah simpan |
| 4.12 | History Pembayaran | 🖼️ B | Baris riwayat sesuai rentang tanggal + nama mitra/petugas |
| 4.13 | Pengeluaran — filter | 🖼️ B | 2 kartu total + tabel pengeluaran |
| 4.14 | Tambah Pengeluaran | ⚙️ C | Redirect + notifikasi sukses |
| 4.15 | Metode Bayar | ⚙️ C | Baris metode baru; badge aktif/nonaktif; error duplikat |
| 4.16 | Laporan Penjualan — tren | 🖼️ B | Sumbu/label grafik harian–mingguan–bulanan |
| 4.17 | Laporan Stok — ringkasan | 🖼️ B | Kartu total, nilai modal/jual, habis/menipis/tersedia |
| 4.18 | Laporan Kas | 🖼️ B | Tabel pemasukan–pengeluaran–saldo berjalan + grafik |
| 4.19 | Laporan Keuntungan | 🖼️ B | Laba kotor/bersih, margin %, grafik tren |
| 4.20 | Laba Rugi | 🖼️ B | Baris omzet, HPP, laba, pengeluaran, growth % |
| 4.21 | Laporan User | 🖼️ B | Kolom transaksi hari ini, omzet 30 hari, login terakhir |
| 4.22 | Daftar User — paginasi | 🖼️ B | Jumlah baris per halaman + tombol halaman |
| 4.23 | Tambah User | ⚙️ C | Tidak ada (sandi di-hash); sukses → redirect |
| 4.24 | Log Login — durasi | 🖼️ B | Teks "2j 15m" dan badge kuning "Masih Login" |
| 4.25 | Log Aktivitas | 🖼️ B | Kartu hitung login/create/update/delete + Top 5 user |
| 4.26 | Logout (admin) | ⚙️ C | Pindah ke halaman login; logout_time terisi |
| 4.27 | Dashboard Kasir — kutipan | 🖼️ B | Teks sapaan + kutipan acak berubah tiap refresh |
| 4.28 | Mode Kasir (versi kasir) | ⚙️ C | Sama seperti 4.3 (dropdown & data) |
| 4.29 | Riwayat kasir — kunci hari ini | 🖼️ B | Input filter tanggal/nama kasir **nonaktif**; hanya hari ini |
| 4.30 | Void oleh kasir | ⚙️ C | Alert "Akses ditolak" lalu balik ke riwayat |
| 4.31 | Laporan Penjualan — otorisasi | ⚙️ C | Redirect bila bukan admin/kasir; tanggal default bulan ini |
| 4.32 | Laporan Stok — tolak kasir | ⚙️ C | Redirect ke beranda + alert merah (gambar penolakan) |
| 4.33 | Logout kasir | ⚙️ C | Pindah ke login |
| 4.34 | Routing login per level | ⚙️ C | Halaman tujuan setelah login berbeda per peran |
| 4.35 | Dashboard Gudang — otorisasi | ⚙️ C | Redirect bila bukan gudang/admin |
| 4.36 | Data Barang — CSRF | ⚙️ C | Token tersembunyi; hapus ditolak bila token salah |
| 4.37 | Tambah Barang (gudang) | ⚙️ C | Pesan error validasi; dropdown pemilik muncul bila titipan |
| 4.38 | Laporan Stok (gudang) | 🖼️ B | Kartu valuasi & status stok |
| 4.39 | Update Stok (gudang) — AJAX | ⚙️ C | Pesan validasi di panel, tanpa reload |
| 4.40 | Data Pemilik (gudang) | 🖼️ B | Sama seperti 4.8 |
| 4.41 | Barang Titipan (gudang) | 🖼️ B | Sama seperti 4.9 |
| 4.42 | Saldo Hutang (gudang) | 🖼️ B | Sama seperti 4.10 |
| 4.43 | Bayar Pemilik (gudang) | ⚙️ C | Sama seperti 4.11 |
| 4.44 | History Pembayaran (gudang) | 🖼️ B | Sama seperti 4.12 |
| 4.45 | Logout gudang | ⚙️ C | Pindah ke login |
| 4.46 | Login mobile — CSS | 🎨 A | Padding ikon mata, input besar, tombol selebar layar |
| 4.47 | Dashboard kasir mobile | 🎨 A | Grid tombol 8/6 kolom, sapaan, kutipan, ikon |
| 4.48 | Transaksi kasir mobile | 🎨 A | Bar biru lengket di atas, badge transaksi, badge keranjang |
| 4.49 | Modal scanner barcode | 🎨 A | Jendela kamera pop-up + bingkai bidik + tombol |
| 4.50 | Riwayat kasir mobile | 🖼️ B | Hanya nota hari ini milik kasir tersebut |
| 4.51 | Navigasi bawah + konfirmasi logout | 🎨 A | Bar navigasi bawah khusus HP + dialog konfirmasi keluar |
| 4.52 | manifest.json (PWA) | 🎨 A | Nama app, ikon home screen, warna tema, mode tanpa address bar |
| 4.53 | Service Worker App Shell (sw.js) | ⚙️ C | Aset antarmuka di-cache; halaman PHP & transaksi tetap Network-Only; offline → halaman 503 |
| 4.54 | Registrasi SW & pembersihan IndexedDB purwarupa (kasir.php) | 🎨 A / ⚙️ C | Badge merah "Koneksi Peladen Terputus"; tombol bayar terkunci saat offline |
| 4.55 | Pengaman fail-closed (kasir.js) | ⚙️ C | Alert penolakan saat offline; transaksi tidak pernah diantrekan di browser |
| 4.56 | Checkout atomik Pure SQL (ajax_kasir.php) | ⚙️ C | Hanya balasan JSON; nota, detail, stok, dan log tersimpan atomik di peladen |

---

## 2. CATATAN PER KODE

### BAGIAN A — ADMIN & SISTEM UMUM (Kode 4.1 – 4.27)

---

### Kode 4.1 — Filter Query dan Ekspor CSV pada Halaman Log Login
**Layar:** Log Login admin (`modules/user/log_login.php`) — Gambar "Iterasi 1 User dan System – Log Login" (`figure/logloginimplementasi.png`)
**Jenis:** 🖼️ **B — Menampilkan data** (+ unduhan file)
**Fungsi:** Menyaring riwayat login berdasarkan tanggal, nama user, dan status, lalu menyediakan tombol ekspor CSV.

**Sintaks → efek di layar**
- `$_GET['tanggal'] ?? ''` → nilai kotak filter diambil dari URL. Kalau URL `?tanggal=2026-10-01`, kotak tanggal terisi dan tabel langsung tersaring.
- `$where_conditions[] = "..."` lalu `implode(" AND ", ...)` → jumlah dan isi baris tabel berubah mengikuti kombinasi filter yang dipilih.
- `LEFT JOIN user u ON ll.id_user = u.id_user` → kolom **Username** dan **Level** terisi; kalau `JOIN` biasa, baris log yang usernya sudah dihapus bisa hilang dari tabel.
- `ORDER BY ll.login_time DESC LIMIT 200` → urutan terbaru di atas, tabel berhenti di 200 baris (tidak jadi sangat panjang).
- `header('Content-Type: text/csv')` + `Content-Disposition: attachment` → saat tombol **Export CSV** diklik, browser **mengunduh file** `log_login_TANGGAL.csv`, bukan pindah halaman.
- `fputcsv($output, [...])` → isi file CSV persis kolom yang tampil di tabel.

**Kalau diubah:** hapus `implode` → semua log tampil (filter tidak bekerja). Ganti `LIMIT 200` jadi 2000 → tabel panjang dan lambat. Salah header → CSV tampil sebagai teks di browser.

> Catatan: di daftar kode, `$where_sql` dipakai tetapi pembentukannya tidak ikut ditampilkan; di file asli ada `$where_sql = 'WHERE ' . implode(' AND ', $where_conditions);` (baris 54–56).

---

### Kode 4.2 — Agregasi Data Penjualan dan Stok pada Dashboard Admin
**Layar:** Dashboard Admin (`modules/dashboard/admin_dashboard.php`) — Gambar "Halaman Dashboard Admin" (`figure/dashboard_admin_implementasi.jpeg`)
**Jenis:** 🖼️ **B — Menampilkan data**
**Fungsi:** Mengisi empat kartu statistik: transaksi/omzet hari ini, stok menipis, stok habis, dan nilai inventaris.

**Sintaks → efek di layar**
- `COUNT(*)`, `COALESCE(SUM(total_harga), 0)` → angka besar di kartu "Penjualan Hari Ini"/"Total Transaksi". `COALESCE` membuat kartu menampilkan **Rp 0** bukan kosong.
- `WHERE DATE(tanggal_penjualan) = ?` → angka berubah setiap hari; transaksi kemarin tidak ikut.
- `WHERE stok < 10 AND stok > 0` → badge/kartu "Stok Menipis" menghitung barang yang hampir habis.
- `WHERE stok = 0` → kartu "Stok Habis".
- `SUM(stok * harga_pokok)` → kartu "Nilai Inventaris" (rupiah modal barang).
- `$stmt->fetch(...)['total']` → satu angka scalar yang dicetak ke HTML.

**Kalau diubah:** hapus `DATE()` → semua transaksi sepanjang masa dijumlahkan, kartu membengkak. Hapus `COALESCE` → kartu kosong/0 tanpa format saat tabel belum ada data.

---

### Kode 4.3 — Validasi Akses dan Inisialisasi Data pada Halaman Kasir
**Layar:** Penjualan – Mode Kasir (`modules/penjualan/kasir.php`) — Gambar "Halaman Penjualan – Mode Kasir" (`figure/modekasirimplementasi.png`)
**Jenis:** ⚙️ **C — Fungsi saja** (yang terlihat hanya efek tidak langsung: isi dropdown & tombol scan)
**Fungsi:** Memastikan hanya kasir yang boleh masuk, menyiapkan koneksi, metode bayar aktif, daftar barang berstok, dan modul pemindai.

**Sintaks → efek di layar**
- `checkPermission(LEVEL_KASIR)` → jika bukan kasir: `Functions::redirect(...)` membuat layar **berpindah** ke halaman lain + pesan error.
- `SELECT ... FROM metode_bayar WHERE is_aktif = 1` → **isi dropdown "Metode Bayar"** di panel pembayaran. Metode nonaktif tidak muncul.
- `SELECT ... FROM barang WHERE stok > 0` → data produk untuk pencarian/keranjang; barang stok 0 tidak bisa dipilih.
- `require_once __DIR__ . '/../barcode/hpbarcode.php'` + `new HPBarcodeScanner()` → tombol/modal kamera tersedia di halaman (elemen visual baru dimunculkan oleh kelas ini).
- `exit()` → menghentikan render halaman, sehingga HTML kasir tidak terkirim.

**Kalau diubah:** hapus `is_aktif = 1` → metode bayar nonaktif ikut muncul di kasir. Hapus `stok > 0` → barang habis tetap bisa dijual.

---

### Kode 4.4 — Hak Akses Void dan Pemulihan Stok oleh Administrator
**Layar:** Riwayat Penjualan admin (`modules/penjualan/history.php`) — Kartu/tabel riwayat
**Jenis:** ⚙️ **C — Fungsi saja** (+ alert & perubahan isi tabel)
**Fungsi:** Membatalkan nota (void) hanya oleh admin dan mengembalikan stok barang.

**Sintaks → efek di layar**
- `if ($_SESSION['level'] != 'admin')` → menampilkan `alert("Akses ditolak...")` lalu `window.location.href='history.php'` — dialog browser muncul, halaman kembali ke riwayat.
- `(int)$_GET['void']` → ID nota diambil dari tombol "Void"; hanya baris yang diklik yang diproses.
- `beginTransaction()` / (di file asli `commit()`) → semua perubahan stok disimpan sekaligus; kalau gagal, tidak ada stok yang berubah setengah.
- `SELECT d.id_barang, d.qty FROM detail_penjualan` → daftar item yang harus dikembalikan.
- `UPDATE barang SET stok = stok + ?` → **angka stok di daftar barang naik** setelah void.
- Status nota di tabel `penjualan` diubah menjadi `'batal'` (bukan dihapus) → **badge status pada baris riwayat berubah menjadi Batal**, sedangkan barisnya tetap ada saat filter status `all`.

**Kalau diubah:** hapus pengecekan level → kasir bisa membatalkan nota sendiri (celah otorisasi). Hapus loop update stok → stok fisik dan sistem tidak sinkron.

---

### Kode 4.5 — Filter Pencarian dan Pengambilan Data Barang
**Layar:** Barang – Daftar Barang (`modules/barang/index.php`) — Gambar "Halaman Barang – Daftar Barang" (`figure/daftarbarangimplementasi.png`)
**Jenis:** 🖼️ **B — Menampilkan data**
**Fungsi:** Menyediakan pencarian cepat (autocomplete AJAX) dan filter tabel barang.

**Sintaks → efek di layar**
- `if (isset($_GET['ajax']) && $_GET['ajax'] === 'autocomplete')` → mode khusus: halaman **tidak** mengirim HTML, hanya `json_encode(...)`; JavaScript memakainya untuk daftar saran.
- `strlen($term) < 2` → pengguna baru mengetik 1 huruf: daftar saran kosong (tidak muncul).
- `LIKE ?` dengan `"%$term%"` → saran muncul untuk nama barang, kode barang, atau nama pemilik yang mengandung kata kunci.
- `LIMIT 10` → maksimal 10 kotak saran, tidak menutupi seluruh layar.
- `LEFT JOIN pemilik_barang_titipan p` → saran bisa menampilkan nama pemilik untuk barang titipan.
- `WHERE b.nama_barang LIKE ? OR ...` pada kueri utama → **jumlah baris tabel** berubah saat menekan Cari, dan `$count_params` menjaga paginasi tetap konsisten.

**Kalau diubah:** hapus `LIMIT 10` → daftar saran sangat panjang. Salah alias tabel → error SQL dan tabel barang kosong.

---

### Kode 4.6 — Penyimpanan dan Validasi Tambah Barang
**Layar:** Barang – Tambah Barang (`modules/barang/tambah.php`) — Gambar "Halaman Barang – Tambah Barang" (`figure/tambahbarangimplementasi.png`)
**Jenis:** ⚙️ **C — Fungsi saja** (+ pesan error / notifikasi)
**Fungsi:** Memvalidasi isian dan menyimpan barang baru.

**Sintaks → efek di layar**
- `if (empty($kode_barang) || empty($nama_barang)) $error = '...'` → teks peringatan (biasanya alert merah) muncul di atas/dalam form; tidak pindah halaman.
- `elseif ($harga_jual <= $harga_pokok)` → menolak harga jual rugi; pesan "Harga jual harus lebih besar dari harga pokok!" tampil.
- `SELECT id_barang ... WHERE kode_barang = ?` + `rowCount() > 0` → pesan "Kode barang sudah digunakan!".
- `INSERT INTO barang (...) VALUES (?, ...)` → setelah sukses, **barang baru muncul sebagai baris/kartu di Daftar Barang**.
- `Functions::redirect(..., 'Barang berhasil ditambahkan!', 'success')` → halaman berpindah ke daftar + toast/flash hijau.
- `catch (PDOException $e)` → pesan gagal tampil, bukan layar putih.

**Kalau diubah:** hapus cek duplikasi → dua barang dengan kode sama. Hapus prepared statement → rawan SQL injection (tidak mengubah tampilan, tetapi berbahaya).

---

### Kode 4.7 — Transaksi Pembaruan Stok Barang
**Layar:** Barang – Update Stok (`modules/barang/stok/update.php` + `modules/barang/stok/ajax_update.php`) — Gambar "Halaman Barang – Update Stok" (`figure/updatestokimplementasi.png`)
**Jenis:** ⚙️ **C — Fungsi saja**
**Fungsi:** Menyesuaikan stok (stok opname/barang rusak) dan mencatat riwayatnya secara atomik.

**Sintaks → efek di layar**
- `throw new Exception('Pilih barang terlebih dahulu!')` → pesan error dikirim balik ke AJAX dan tampil di panel/modal, **tanpa reload**.
- `if ($stokBaru < 0)` → stok minus ditolak; angka di form tidak berubah.
- `!in_array($jenisPenyesuaian, $allowedJenis, true)` → jenis penyesuaian di luar daftar (`stok_opname`, `restock`, `koreksi`, `rusak`, `expired`, `hilang`, `retur`) ditolak.
- `mb_strlen(trim($keterangan)) < 5` → keterangan wajib minimal 5 karakter sebelum tombol simpan memproses.
- `beginTransaction()` → update `barang` + insert `log_stok` harus sukses bersama.
- `SELECT ... FOR UPDATE` (pembacaan stok lama) → baris dikunci, lalu nilai "stok sebelum" dicatat di `log_stok`.
- Setelah sukses, **angka stok di tabel berubah** dan **baris baru muncul di Riwayat Stok** (`log_stok`).

**Kalau diubah:** hapus transaksi → stok berubah tetapi riwayat gagal tercatat. Hapus validasi → stok bisa minus.

---

### Kode 4.8 — Manajemen Data dan Agregasi Pemilik Titipan
**Layar:** Titipan – Data Pemilik (`modules/titipan/pemilik.php`) — Gambar "Iterasi 2 Titipan – Data Pemilik" (`figure/halamantitipandatapemilikimplementasi.png`)
**Jenis:** 🖼️ **B — Menampilkan data**
**Fungsi:** Menambah mitra penitip dan menampilkan statistik portofolionya.

**Sintaks → efek di layar**
- `if ($action === 'add')` → hanya form tambah yang diproses; aksi lain tidak mengganggu tampilan.
- `Security::sanitize($_POST['nama_pemilik'])` → nama tampil bersih (tanpa tag HTML berbahaya).
- `rowCount() > 0` → pesan "Nama pemilik sudah terdaftar!" muncul dan **tidak ada kartu baru**.
- `LEFT JOIN barang b ... AND b.is_titipan = 1` → pemilik tanpa barang tetap tampil (angka 0), bukan hilang.
- `COUNT(b.id_barang)`, `SUM(b.stok)`, `SUM(harga_jual * stok)` → tiga angka statistik di kartu/tabel pemilik.
- `GROUP BY p.id_pemilik` → satu baris per pemilik, bukan satu baris per barang.
- `ORDER BY nama_pemilik ASC` → urutan abjad pada daftar.

**Kalau diubah:** ganti `LEFT JOIN` jadi `JOIN` → pemilik baru yang belum punya barang tidak muncul. Hapus `is_titipan = 1` → barang biasa ikut terhitung sebagai titipan.

---

### Kode 4.9 — Filter Dinamis dan Kalkulasi Barang Titipan
**Layar:** Titipan – Barang Titipan (`modules/titipan/barang.php`) — Gambar "Iterasi 2 Titipan – Barang Titipan" (`figure/halamantitipanbarangtitipanimplementasi.png`)
**Jenis:** 🖼️ **B — Menampilkan data**
**Fungsi:** Menyaring katalog konsinyasi dan menghitung untung per item.

**Sintaks → efek di layar**
- `$whereConditions = ["b.is_titipan = 1"]` → tabel hanya berisi barang titipan.
- `if (!empty($id_pemilik)) $whereConditions[] = "b.id_pemilik = ?"` → memilih pemilik di dropdown mempersempit baris.
- `status_stok === 'low' / 'out' / 'available'` → filter "Menipis / Habis / Tersedia": `stok <= 5`, `stok = 0`, `stok > 5`.
- `implode(" AND ", ...)` → semua filter berlaku bersamaan; kalau `implode` salah, kueri error dan tabel kosong.
- `(harga_jual - harga_pokok) as keuntungan_per_item` → **kolom untung** baru di tabel.
- `... * stok as potensi_keuntungan` → kolom potensi untung total.
- `ORDER BY b.stok ASC` → barang paling sedikit tampil paling atas (mudah dipantau).
- `LIMIT $perPage OFFSET $offset` → hanya sejumlah baris per halaman.

---

### Kode 4.10 — Subkueri Agregasi Saldo Hutang Titipan
**Layar:** Titipan – Saldo Hutang (`modules/titipan/saldo_titipan.php`) — Gambar "Halaman Titipan – Saldo Hutang" (`figure/halamantitipansaldohutangimplementasi.png`)
**Jenis:** 🖼️ **B — Menampilkan data**
**Fungsi:** Menghitung total penjualan titipan, total dibayar, dan sisa hutang koperasi ke mitra.

**Sintaks → efek di layar**
- Subkueri `SELECT SUM(b.harga_pokok * dp.qty) ... WHERE pj.status='selesai'` → **nilai "Total Penjualan"** per mitra (hanya nota selesai, nota void tidak dihitung).
- Subkueri `SELECT SUM(pt.total_dibayar)` → **nilai "Sudah Dibayar"**.
- `COALESCE(..., 0)` → kolom tetap tampil **Rp 0** walau belum ada penjualan/pembayaran.
- `total_penjualan_all - total_dibayar_all` → **nilai "Sisa Hutang"** di kartu dan tabel; inilah angka yang dipakai tombol Bayar.
- `WHERE p.is_aktif = 1` → mitra nonaktif tidak tampil.
- `ORDER BY (selisih) DESC` → mitra dengan hutang terbesar ada di paling atas.

**Kalau diubah:** hapus `status='selesai'` → nilai barang yang sudah di-void ikut menambah hutang.

---

### Kode 4.11 — Validasi dan Pencatatan Pembayaran Titipan
**Layar:** Titipan – Bayar ke Pemilik (`modules/titipan/bayar_titipan.php`)
**Jenis:** ⚙️ **C — Fungsi saja**
**Fungsi:** Mencatat pembayaran ke mitra dan mencegah bayar melebihi hutang.

**Sintaks → efek di layar**
- `str_replace(['Rp', '.', ' ', ','], '', ...)` → input "Rp 1.500.000" diubah menjadi angka 1500000; kolom nominal bisa diformat seribu tanpa error.
- `(float)` → hasilnya benar-benar angka, bukan teks.
- `$saldo_hutang = total_penjualan - total_dibayar` → angka sisa hutang yang tampil di form.
- `if ($total_dibayar > $saldo_hutang)` → pesan merah "Jumlah pembayaran melebihi saldo hutang (Rp ...)"; tombol tidak menyimpan.
- `INSERT INTO pembayaran_titipan (... id_user)` → **baris baru di History Pembayaran** dan **sisa hutang di tabel Saldo turun**.
- `number_format($saldo_hutang, 0, ',', '.')` → angka pada pesan tampil bergaya Rupiah.

---

### Kode 4.12 — Filter Periode dan Relasi Riwayat Pembayaran
**Layar:** Titipan – History Pembayaran (`modules/titipan/history_bayar_titipan.php`) — Gambar "Iterasi 2 Titipan – History Pembayaran" (`figure/halamantitipanhistorypembayaranimplementasi.png`)
**Jenis:** 🖼️ **B — Menampilkan data**
**Fungsi:** Menampilkan riwayat pembayaran per periode dan per mitra.

**Sintaks → efek di layar**
- `"pt.tanggal_pembayaran BETWEEN ? AND ?"` → memilih rentang tanggal mengubah jumlah baris riwayat.
- `if (!empty($id_pemilik)) $whereConditions[] = "pt.id_pemilik = ?"` → filter mitra mempersempit tabel.
- `LEFT JOIN pemilik_barang_titipan p` → kolom **Nama Pemilik** & **No. Telp** terisi.
- `LEFT JOIN user u` → kolom **Petugas** (siapa yang membayar) terisi.
- `ORDER BY tanggal_pembayaran DESC, created_at DESC` → pembayaran terbaru paling atas.
- `LIMIT $perPage OFFSET $offset` → tabel per halaman.

---

### Kode 4.13 — Filter Agregasi dan Relasi Data Pengeluaran
**Layar:** Keuangan – Pengeluaran (`modules/pengeluaran/index.php`) — Gambar "Iterasi 1 Keuangan – Pengeluaran" (`figure/keuanganpengeluaranimplementasi.png`)
**Jenis:** 🖼️ **B — Menampilkan data**
**Fungsi:** Menampilkan daftar beban operasional dan totalnya.

**Sintaks → efek di layar**
- `"p.tanggal BETWEEN ? AND ?"` → tabel dan kartu total mengikuti rentang tanggal.
- `if (!empty($jenis)) ... "p.jenis = ?"` → filter kategori (gaji, listrik, sewa) menyaring baris.
- `SELECT COUNT(*) as total, COALESCE(SUM(p.jumlah),0) as total_jumlah` → **dua kartu ringkasan**: jumlah catatan & total rupiah.
- `LEFT JOIN user u` → kolom **Nama Petugas**.
- `ORDER BY p.tanggal DESC, p.created_at DESC` → pengeluaran terbaru di atas.
- `LIMIT/OFFSET` → paginasi.

**Kalau diubah:** hapus `COALESCE` → kartu total kosong (bukan 0) saat belum ada pengeluaran.

---

### Kode 4.14 — Form Input dan Sanitasi Tambah Pengeluaran
**Layar:** Keuangan – Tambah Pengeluaran (`modules/pengeluaran/tambah.php`) — Gambar "Iterasi 1 Keuangan – Tambah Pengeluaran" (`figure/keuangantambahpengeluaranimplementasi.png`)
**Jenis:** ⚙️ **C — Fungsi saja**
**Fungsi:** Menyimpan pengeluaran baru dengan input bersih.

**Sintaks → efek di layar**
- `if ($_SERVER['REQUEST_METHOD'] === 'POST')` → blok hanya berjalan saat tombol Simpan ditekan, bukan saat halaman dibuka.
- `Security::sanitize()` → teks keterangan tampil aman di tabel.
- `str_replace(['Rp', '.', ' ', ','], '', ...)` + `(float)` → nominal "Rp 50.000" tersimpan sebagai 50000 dan tampil rapi.
- `$tanggal = $_POST['tanggal'] ?? date('Y-m-d')` → kalau tanggal kosong, hari ini dipakai.
- `INSERT INTO pengeluaran (..., id_user)` → **baris baru di tabel Pengeluaran** dan total kartu bertambah.
- `Functions::redirect('index.php', '...', 'success')` → pindah halaman + notifikasi hijau.
- `$_SESSION['user_id']` → kolom petugas terisi otomatis (tidak ada input pilihan user di form).

---

### Kode 4.15 — Deteksi Duplikasi dan Modifikasi Metode Bayar
**Layar:** Keuangan – Metode Bayar (`modules/pembayaran/metode_bayar.php`) — Gambar "Iterasi 1 Keuangan – Metode Bayar" (`figure/keuanganmetodebayarimplementasi.png`)
**Jenis:** ⚙️ **C — Fungsi saja** (efek tidak langsung ke badge & dropdown kasir)
**Fungsi:** Menambah/mengubah kanal pembayaran (Tunai, Transfer, QRIS) beserta biaya tambahan.

**Sintaks → efek di layar**
- `$action = $_POST['action'] ?? ''` + `if ($action === 'add')` → satu file melayani tambah/ubah/hapus tanpa halaman terpisah.
- `Security::sanitize()` → nama metode tampil bersih di tabel.
- `(float)($_POST['charge_persen'] ?? 0)` → kolom biaya persen berisi angka, bukan teks.
- `isset($_POST['is_aktif']) ? 1 : 0` → checkbox menghasilkan **badge "Aktif" / "Nonaktif"** dan menentukan metode muncul/tidak di dropdown kasir.
- `rowCount() > 0` → pesan "Kode metode sudah digunakan!" dan tidak ada baris ganda.
- `INSERT INTO metode_bayar` → **baris baru muncul** di tabel metode bayar.

---

### Kode 4.16 — Filter Dinamis dan Pengelompokan Tren Penjualan
**Layar:** Laporan – Laporan Penjualan (`modules/laporan/penjualan.php`) — Gambar "Halaman Laporan – Laporan Penjualan" (`figure/laporanawalimplementasi.png`)
**Jenis:** 🖼️ **B — Menampilkan data**
**Fungsi:** Mengubah bentuk tren penjualan sesuai pilihan harian/mingguan/bulanan.

**Sintaks → efek di layar**
- `switch($group_by)` → menentukan format pengelompokan; inilah yang membuat **label sumbu-X grafik** berubah ("01 Oktober 2026" vs "Minggu 40" vs "October 2026").
- `DATE_FORMAT(p.tanggal_penjualan, '%Y-%u')` → satu titik grafik = satu minggu.
- `DATE_FORMAT(..., '%Y-%m')` → satu titik = satu bulan.
- `default: DATE(...)` → mode harian.
- `COUNT(*) as total_transaksi`, `SUM(total_harga)` → tinggi batang/garis grafik dan tabel rekap.
- `GROUP BY $groupByFormat ORDER BY period ASC` → urutan waktu kiri→kanan; kalau salah, grafik acak.
- `$sales_trend->fetchAll()` → array yang di-`json_encode` ke Chart.js (bukan HTML).

---

### Kode 4.17 — Kondisional Kueri Agregasi dan Valuasi Stok
**Layar:** Laporan – Laporan Stok (`modules/laporan/stok.php`) — Gambar "Iterasi 1 Laporan – Laporan Stok" (`figure/laporanstokimplementasi.png`)
**Jenis:** 🖼️ **B — Menampilkan data**
**Fungsi:** Menghitung ringkasan kesehatan stok dan nilai inventaris.

**Sintaks → efek di layar**
- `COUNT(*) as total_barang` + `SUM(b.stok)` → kartu "Total Barang" & "Total Stok".
- `SUM(b.stok * b.harga_pokok)` → kartu **nilai modal**; `* harga_jual` → kartu **potensi omzet**.
- `SUM(CASE WHEN b.stok = 0 THEN 1 ELSE 0 END)` → kartu "Habis" (menghitung baris, bukan menjumlah stok).
- `CASE WHEN b.stok <= 5 AND b.stok > 0` → kartu "Menipis".
- `CASE WHEN b.stok > 5` → kartu "Tersedia".
- `LEFT JOIN pemilik_barang_titipan p` + `(stok*harga_pokok) as nilai_investasi` → kolom pemilik & nilai investasi di tabel rincian.
- `$whereClause` → semua kartu dan tabel ikut filter yang dipilih.

**Kalau diubah:** `SUM(CASE ...)` diganti `COUNT` biasa → angka status salah. Hapus `> 0` pada "menipis" → stok 0 terhitung menipis dan habis sekaligus.

---

### Kode 4.18 — Sinkronisasi dan Penggabungan Memori Laporan Kas
**Layar:** Laporan – Laporan Kas (`modules/laporan/kas.php`) — Gambar "Halaman Laporan – Laporan Kas" (`figure/laporankasimplementasi.png`)
**Jenis:** 🖼️ **B — Menampilkan data**
**Fungsi:** Menggabungkan pemasukan (penjualan) dan pengeluaran per periode menjadi satu tabel saldo.

**Sintaks → efek di layar**
- `$kas_data = []` → wadah sementara; belum terlihat di layar.
- `foreach ($penjualan_data as $row)` + `if (!isset($kas_data[$p]))` → membuat **satu baris periode**; kalau tidak dicek, periode yang sama bisa dobel.
- `$kas_data[$p]['pemasukan'] += ...` → kolom **Pemasukan** di tabel.
- Loop kedua untuk pengeluaran → kolom **Pengeluaran** pada baris periode yang sama.
- `$row['saldo'] = pemasukan - pengeluaran` → kolom **Saldo**.
- `$running_balance += $row['saldo']` → kolom **Saldo Berjalan** (kumulatif dari periode pertama).
- `unset($row)` → mencegah nilai referensi loop terakhir bocor ke baris lain (bug angka).
- Hasil array dipakai Chart.js → dua garis/kurva pemasukan vs pengeluaran.

---

### Kode 4.19 — Integrasi Kueri Detail Penjualan dan Kalkulasi Laba
**Layar:** Laporan – Laporan Keuntungan (`modules/laporan/keuntungan.php`)
**Jenis:** 🖼️ **B — Menampilkan data**
**Fungsi:** Menghitung laba kotor dari HPP dan laba bersih setelah pengeluaran.

**Sintaks → efek di layar**
- `JOIN detail_penjualan dp` → perhitungan per item, bukan hanya total nota.
- `SUM(dp.subtotal)` → total penjualan per periode.
- `SUM(dp.harga_pokok * dp.qty)` → total HPP (modal).
- `SUM(dp.subtotal - (harga_pokok * qty))` → **laba kotor** yang tampil di kartu/grafik.
- `COUNT(DISTINCT p.id_penjualan)` → jumlah transaksi (tidak dobel walau banyak item).
- `SUM(dp.qty)` → jumlah item terjual.
- `WHERE ... p.status = 'selesai'` → nota void tidak menambah laba.
- `$row['keuntungan_bersih'] = laba_kotor - pengeluaran` → **laba bersih**.
- `$margin_kotor = (laba_kotor / penjualan) * 100` dan `$margin_bersih` → **persentase margin** di kartu.
- `$total_penjualan > 0 ? ... : 0` → mencegah pembagian nol (tampil 0%, bukan error).

---

### Kode 4.20 — Isolasi Kueri HPP dan Kalkulasi Neraca Laba Rugi
**Layar:** Laporan – Laba Rugi (`modules/laporan/laba_rugi.php`)
**Jenis:** 🖼️ **B — Menampilkan data**
**Fungsi:** Menyusun laporan laba rugi dan pertumbuhan omzet.

**Sintaks → efek di layar**
- `SUM(total_harga) ... status='selesai'` → baris **Omzet/Penjualan**.
- `SUM(dp.qty * b.harga_pokok)` + `JOIN barang` → baris **HPP**.
- `$laba_kotor = total_penjualan - hpp` → baris **Laba Kotor**.
- `$laba_bersih = laba_kotor - total_pengeluaran` → baris **Laba Bersih**.
- `if ($prev_revenue > 0)` + `((now - prev)/prev)*100` → **persentase pertumbuhan** (bisa + atau −) di kartu perbandingan bulan.
- `COALESCE(..., 0)` → baris tetap Rp 0 saat tidak ada transaksi.

**Kalau diubah:** lupa filter `status='selesai'` → omzet dan laba membengkak oleh nota batal. Bagi langsung tanpa cek `prev_revenue > 0` → error division by zero.

---

### Kode 4.21 — Sub-Kueri Perhitungan Kinerja dan Keterlibatan Pengguna
**Layar:** Laporan – Laporan User (`modules/laporan/user.php`) — Gambar "Iterasi 1 Laporan – Laporan User" (`figure/laporanuserimplementasi.png`)
**Jenis:** 🖼️ **B — Menampilkan data**
**Fungsi:** Menambahkan metrik kinerja tiap akun ke tabel user.

**Sintaks → efek di layar**
- Subquery `COUNT(*) ... DATE(tanggal_penjualan)=CURDATE()` → kolom **"Transaksi Hari Ini"** per kasir.
- Subquery `SUM(total_harga) ... >= DATE_SUB(NOW(), INTERVAL 30 DAY)` → kolom **omzet 30 hari**.
- Subquery `MAX(ll.login_time) ... status='success'` → kolom **Login Terakhir**.
- `COALESCE(..., u.created_at)` → kalau belum pernah login, tampil tanggal akun dibuat (kolom tidak kosong).
- `SUM` tanpa `COALESCE` di subquery pertama juga dibungkus → angka 0, bukan `NULL`.
- `WHERE $whereClause ORDER BY $orderBy` → pencarian/urutan tabel user.

**Catatan:** subquery di `SELECT` dijalankan per baris user; untuk data kecil aman, untuk data besar lebih lambat.

---

### Kode 4.22 — Optimasi Paginasi dan Limitasi Kueri Tabel Pengguna
**Layar:** User dan Sistem – Daftar User (`modules/user/index.php`) — Gambar "Iterasi 1 User dan System – Daftar User"
**Jenis:** 🖼️ **B — Menampilkan data**
**Fungsi:** Membagi tabel user menjadi halaman.

**Sintaks → efek di layar**
- `SELECT COUNT(*)` → angka total user (tidak dikirim ke layar sebagai kolom).
- `ceil($total_users / $limit)` → **jumlah tombol halaman** di bawah tabel.
- `LIMIT $limit OFFSET $offset` → hanya baris halaman aktif yang tampil; halaman 1 dan 2 isinya berbeda.
- Subquery 7 hari & `last_login_time` → kolom kinerja mingguan dan login terakhir.
- `ORDER BY $orderBy` → klik judul kolom mengubah urutan.

**Kalau diubah:** hapus `LIMIT` → semua user dimuat (tabel panjang, memori boros). Salah hitung offset → halaman 2 mengulang baris halaman 1.

---

### Kode 4.23 — Transaksi Atomik dan Fungsi Enkripsi Profil Pengguna Baru
**Layar:** User dan Sistem – Tambah User (`modules/user/tambah.php`) — Gambar "Halaman User dan Sistem – Tambah User" (`figure/tambahuserimplementasi.png`)
**Jenis:** ⚙️ **C — Fungsi saja**
**Fungsi:** Menyimpan akun baru dengan sandi ter-hash dan log audit.

**Sintaks → efek di layar**
- `password_hash($password, PASSWORD_DEFAULT)` → sandi di database menjadi `$2y$10$...`; **form tetap menampilkan titik-titik**, tidak ada perubahan visual.
- `beginTransaction()` + `commit()` → user dan log tersimpan bersama; kalau satu gagal, tidak ada user "setengah jadi".
- `INSERT INTO user (...)` → **baris akun baru di Daftar User**.
- `$db->lastInsertId()` → ID untuk keperluan berikutnya (tidak tampil).
- `INSERT INTO log_activity (..., ip_address, user_agent)` → **baris baru di Log Aktivitas** dengan IP & browser.
- `catch + rollBack()` → pesan error, bukan akun tanpa log.
- `$success` → flash message hijau setelah redirect.

---

### Kode 4.24 — Filter Kueri Forensik Login dan Konversi Manipulasi Waktu
**Layar:** User dan Sistem – Log Login (`modules/user/log_login.php`) — Gambar "Iterasi 1 User dan System – Log Login" (`figure/logloginimplementasi.png`)
**Jenis:** 🖼️ **B — Menampilkan data** (+ badge = elemen visual)
**Fungsi:** Menampilkan log login dan durasi sesi.

**Sintaks → efek di layar**
- `LEFT JOIN user` → kolom username/level.
- `ORDER BY login_time DESC LIMIT 200` → 200 baris terbaru.
- `new DateTime($login_time)`, `new DateTime($logout_time)`, `->diff()` → teks **durasi** "1j 20m" di kolom Durasi.
- `echo $diff->h . 'j ' . $diff->i . 'm'` → format jam & menit.
- `if ($log['logout_time']) ... else echo '<span class="badge bg-warning">Masih Login</span>'` → **badge kuning** pada baris yang belum logout. Ini contoh kode PHP yang langsung menghasilkan elemen visual berwarna.
- `$where_sql` + `$params` (di file asli) → filter tanggal/user/status.

**Kalau diubah:** hapus `else` → baris tanpa logout menampilkan durasi kosong. Lupa `DATE()` pada filter → pencocokan tanggal gagal karena kolom berisi datetime.

---

### Kode 4.25 — Moduler Pemeringkatan Top User dan Agregasi Dasbor Log
**Layar:** User dan Sistem – Log Aktivitas (`modules/user/log_activity.php`) — Gambar "Iterasi 1 User dan System – Log Aktivitas" (`figure/logaktivitasimplementasi.png`)
**Jenis:** 🖼️ **B — Menampilkan data**
**Fungsi:** Menghitung statistik aktivitas dan lima user paling aktif.

**Sintaks → efek di layar**
- `function getActivityStats($db, $filters)` → fungsi mengembalikan satu baris angka; dipakai mengisi **kartu-kartu dasbor**.
- `COUNT(*)`, `COUNT(DISTINCT id_user)` → total aktivitas & jumlah user unik.
- `SUM(activity_type = 'login')` → MySQL menghitung boolean 1/0; menghasilkan **jumlah login** (cara ringkas, bukan `CASE`).
- `SUM(activity_type='create'/'update'/'delete')` → angka per jenis aksi, biasanya dengan badge warna berbeda.
- `SUM(DATE(created_at) = CURDATE())` → aktivitas hari ini.
- `getTopUsers()` + `JOIN user` + `ORDER BY activity_count DESC LIMIT 5` → daftar **Top 5** di panel samping.
- `BETWEEN ? AND ?` → semua angka mengikuti filter tanggal.

---

### Kode 4.26 — Pencatatan Sesi Keluar dan Penghancuran Memori
**Layar:** Halaman Logout admin (`modules/auth/logout.php`)
**Jenis:** ⚙️ **C — Fungsi saja**
**Fungsi:** Mencatat logout, menghapus sesi, kembali ke login.

**Sintaks → efek di layar**
- `Functions::logActivity(...)` → baris "Logout dari sistem" muncul di Log Aktivitas.
- `$auth->logout()` → memanggil `logLogout()`: `UPDATE log_login SET logout_time = NOW() WHERE ... logout_time IS NULL` → kolom **Logout Time** dan **Durasi** di Log Login terisi.
- `session_unset()` → semua variabel sesi (nama, level) hilang.
- `session_destroy()` → cookie sesi dihapus; halaman berikutnya tidak lagi mengenali user.
- `Functions::redirect(BASE_URL . 'modules/auth/login.php')` → **layar berpindah ke halaman login**.
- `exit()` → sisa HTML tidak dikirim.

---

### Kode 4.27 — Keamanan Sesi dan Logika Kutipan Acak pada Dashboard Kasir
**Layar:** Dashboard Kasir (`modules/dashboard/kasir_dashboard.php`) — Gambar "Halaman Dashboard Kasir" (`figure/dashboardkasirimplementasi.png`)
**Jenis:** 🖼️ **B — Menampilkan data** (teks berubah)
**Fungsi:** Mengunci akses dan menampilkan kutipan motivasi acak.

**Sintaks → efek di layar**
- `if (!$auth->checkAuth()) redirect(...)` → user yang belum login langsung dilempar ke halaman login.
- `in_array($_SESSION['level'], ['kasir','admin'])` → level lain (gudang) ditolak dengan pesan error.
- `$quotes = [ ... ]` → kumpulan teks; tidak tampil sampai dipilih.
- `$quotes[array_rand($quotes)]` → **teks kutipan berbeda setiap refresh**; inilah satu-satunya bagian yang berubah-ubah di dasbor.
- `$_SESSION['nama_user']` (dipakai di view) → sapaan "Hai, Nama!" berubah sesuai akun.

**Kalau diubah:** ganti `array_rand` dengan `$quotes[0]` → kutipan selalu sama (tampilan statis). Hapus `checkAuth` → halaman bisa dibuka tanpa login.

---

### BAGIAN B — HAK AKSES KASIR (Kode 4.28 – 4.33)

---

### Kode 4.28 — Validasi dan Referensi Data pada Halaman Kasir
**Layar:** Penjualan – Mode Kasir (versi kasir) (`modules/penjualan/kasir.php`)
**Jenis:** ⚙️ **C — Fungsi saja**
**Fungsi:** Sama seperti Kode 4.3, versi ringkas untuk peran kasir.

**Sintaks → efek di layar**
- `checkPermission(LEVEL_KASIR)` + `redirect` → halaman kasir tidak tampil untuk peran lain.
- `SELECT ... metode_bayar WHERE is_aktif = 1` → **opsi dropdown pembayaran**.
- `SELECT ... barang WHERE stok > 0` → data barang yang bisa dicari/dijual.
- `new HPBarcodeScanner()` → elemen tombol/modal scanner disiapkan.

> Kode 4.3 dan 4.28 isinya hampir sama. 4.3 dipakai pada narasi admin (inisialisasi halaman), 4.28 pada narasi kasir. Kalau ditanya penguji: "fungsinya identik, yang berbeda hanya konteks subbab dan ringkasan kueri."

---

### Kode 4.29 — Logika Pembatasan Filter Riwayat Transaksi Khusus Kasir
**Layar:** Penjualan – Riwayat Penjualan (versi kasir) (`modules/penjualan/history.php`)
**Jenis:** 🖼️ **B — Menampilkan data** (+ kontrol filter menjadi nonaktif = perubahan visual)
**Fungsi:** Mengunci kasir hanya melihat transaksi hari ini.

**Sintaks → efek di layar**
- `$today = date('Y-m-d')` → tanggal acuan.
- `$start_date = $_GET['start_date'] ?? $today` → admin bisa memilih tanggal; default hari ini.
- `if ($user_level == 'kasir') { $start_date = $today; $end_date = $today; }` → **tabel hanya berisi nota hari ini**, apa pun URL yang diketik.
- `$disable_date_filter = true;` → input tanggal di UI diberi atribut `disabled`/disembunyikan → **kotak filter terlihat abu-abu/tidak bisa diklik**.
- `$disable_kasir_filter = true;` → dropdown pilih kasir nonaktif.
- `else { ... false }` → untuk admin kontrol filter aktif kembali.

**Kalau diubah:** hapus pemaksaan tanggal → kasir bisa melihat histori hari lain. Hapus `disable_*` → kontrol tampak aktif tetapi diabaikan (membingungkan pengguna).

---

### Kode 4.30 — Pembatalan Transaksi dan Pemulihan Stok Barang
**Layar:** Riwayat Penjualan kasir (`modules/penjualan/history.php`)
**Jenis:** ⚙️ **C — Fungsi saja**
**Fungsi:** Sama seperti Kode 4.4; menegaskan void hanya untuk admin.

**Sintaks → efek di layar**
- `if ($_SESSION['level'] != 'admin')` → `alert("Akses ditolak!")` + redirect → **dialog browser** lalu kembali ke riwayat.
- `(int)$_GET['void']` → hanya nota yang dipilih.
- `SELECT ... JOIN barang` → daftar item + nama barang untuk pengembalian stok.
- `foreach ($details ...) UPDATE barang SET stok = stok + qty` → **stok naik**.
- `beginTransaction()` → perubahan stok dan status nota harus konsisten.
- Setelah selesai → **status nota berubah menjadi `batal`** di tabel riwayat, bukan dihapus; stok sudah kembali.

---

### Kode 4.31 — Logika Otorisasi Lintas Aktor pada Modul Laporan Penjualan
**Layar:** Laporan – Laporan Penjualan (`modules/laporan/penjualan.php`)
**Jenis:** ⚙️ **C — Fungsi saja**
**Fungsi:** Mengizinkan admin & kasir membuka laporan, menolak peran lain.

**Sintaks → efek di layar**
- `checkAuth()` → belum login = ke halaman login.
- `!in_array($_SESSION['level'], ['admin','kasir'])` → gudang ditolak: `redirect(..., 'Akses ditolak!', 'error')` → **pindah halaman dengan alert merah**.
- `new Database()` baru dijalankan setelah lolos → kueri tidak dieksekusi untuk user tak berhak.
- `$_GET['start_date'] ?? $today` / `end_date ?? $today` → **nilai awal kotak tanggal: hari ini s/d hari ini**; `$firstOfMonth` disediakan untuk pintasan rentang bulan berjalan.
- `$_GET['id_user']`, `$_GET['id_metode_bayar']` → filter yang tampil terpilih di dropdown.

---

### Kode 4.32 — Logika Penolakan Akses Laporan Stok untuk Aktor Kasir
**Layar:** Penolakan akses Laporan Stok (`modules/laporan/stok.php`) — Gambar "Penolakan Akses pada Halaman Laporan Stok (Aktor Kasir)" (`figure/laporanstokimplementasikasir.png`)
**Jenis:** ⚙️ **C — Fungsi saja** (hasilnya justru tampilan halaman lain)
**Fungsi:** Memblokir kasir dari laporan stok.

**Sintaks → efek di layar**
- `checkAuth()` → validasi sesi.
- `!in_array($_SESSION['level'], ['admin','gudang'])` → kondisi benar untuk kasir.
- `Functions::redirect('../../index.php', 'Akses ditolak!', 'error')` → **layar berpindah ke beranda** dan menampilkan flash error. Inilah yang tertangkap pada gambar penolakan akses.
- Tidak ada `exit()` setelah redirect di potongan ini; di praktiknya redirect diikuti `exit` agar kode bawah tidak jalan.

**Kalau diubah:** ubah array menjadi `['admin','gudang','kasir']` → kasir bisa membuka laporan stok (kebocoran hak akses).

---

### Kode 4.33 — Prosedur Penghentian Sesi (Logout) untuk Aktor Kasir
**Layar:** Logout kasir (`modules/auth/logout.php`)
**Jenis:** ⚙️ **C — Fungsi saja**
**Fungsi:** Memastikan sesi aktif, mencatat logout, menghapus sesi.

**Sintaks → efek di layar**
- `if (session_status() === PHP_SESSION_NONE) session_start()` → mencegah error "session already started" / sesi tidak terbaca.
- `Functions::logActivity('Logout dari sistem', 'logout', 'auth')` → baris log baru.
- `$auth->logout()` → `session_unset()` + `session_destroy()`.
- `Functions::redirect(BASE_URL . 'modules/auth/login.php')` → **halaman login**.
- `exit()` → tidak ada output sisa.

---

### BAGIAN C — HAK AKSES GUDANG (Kode 4.34 – 4.45)

---

### Kode 4.34 — Logika Perutean Pasca-Otentikasi Khusus untuk Aktor Gudang pada Modul Login
**Layar:** Login (`modules/auth/login.php` → dashboard masing-masing)
**Jenis:** ⚙️ **C — Fungsi saja** (menentukan halaman mana yang terbuka)
**Fungsi:** Memilih dashboard berdasarkan level user.

**Sintaks → efek di layar**
- `switch(strtolower($level))` → level "GUDANG"/"gudang" diperlakukan sama.
- `case LEVEL_ADMIN: return 'admin_dashboard.php';` → setelah login admin, **halaman yang terbuka** adalah dashboard admin.
- `case LEVEL_KASIR: return 'kasir_dashboard.php';` → kasir ke dashboard kasir.
- `case LEVEL_GUDANG: return 'gudang_dashboard.php';` → gudang ke dashboard gudang (inti kode ini).
- `default: return 'index.php';` → level tak dikenal tidak masuk dashboard mana pun.

**Kalau diubah:** semua `return` disamakan → kasir bisa mendarat di dashboard admin (walaupun menu admin tetap harus dijaga otorisasi halaman).

---

### Kode 4.35 — Implementasi Isolasi Hak Akses Tingkat Gudang pada Dashboard
**Layar:** Dashboard Gudang (`modules/dashboard/gudang_dashboard.php`) — Gambar "Halaman Dashboard Gudang" (`figure/halamandashboardgudangimplementasi.png`)
**Jenis:** ⚙️ **C — Fungsi saja**
**Fungsi:** Mengunci dashboard gudang hanya untuk gudang & admin.

**Sintaks → efek di layar**
- `checkAuth()` → sesi wajib.
- `!in_array($_SESSION['level'], ['gudang','admin'])` → kasir ditolak.
- `Functions::redirect('../../index.php', 'Akses ditolak!', 'error')` → **berpindah ke beranda + alert merah**; dashboard gudang tidak dirender.
- Jika lolos → seluruh isi dashboard (tombol Kelola Barang, panel pintasan) tampil normal.

---

### Kode 4.36 — Inisialisasi Token CSRF dan Manajemen Hak Akses pada Modul Data Barang
**Layar:** Gudang – Data Barang (`modules/barang/index.php`)
**Jenis:** ⚙️ **C — Fungsi saja**
**Fungsi:** Mencegah penghapusan data lewat situs lain (CSRF) dan membatasi peran.

**Sintaks → efek di layar**
- `empty($_SESSION['csrf_token'])` + `bin2hex(random_bytes(32))` → token 64 karakter disimpan di sesi. **Tidak terlihat** karena dikirim sebagai `<input type="hidden">`.
- `!in_array($_SESSION['level'], ['admin','gudang'])` → kasir ditolak: flash error + `header("Location: ../../index.php")`.
- `if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete']))` → blok hanya untuk tombol hapus.
- `$_POST['csrf_token'] !== $_SESSION['csrf_token']` → jika token salah, **penghapusan dibatalkan** dan muncul pesan "Token CSRF tidak valid!"; baris barang tetap ada.
- Jika valid → kode lanjut ke `DELETE` (baris hilang dari tabel).

---

### Kode 4.37 — Logika Validasi Formulir dan Sanitasi Data pada Halaman Tambah Barang
**Layar:** Gudang – Tambah Barang (`modules/barang/tambah.php`) — Gambar "Iterasi 1 Barang – Tambah Barang" (`figure/tambahbarangimplementasi.png`)
**Jenis:** ⚙️ **C — Fungsi saja** (+ dropdown yang muncul)
**Fungsi:** Membersihkan input harga & memvalidasi aturan bisnis.

**Sintaks → efek di layar**
- `str_replace(['Rp', '.', ' ', ','], '', ...)` → harga "Rp 12.500" bisa diketik; yang tersimpan 12500.
- `(float)` → nilai benar-benar numerik.
- `isset($_POST['is_titipan']) ? 1 : 0` → checkbox "Barang Titipan" menentukan nilai kolom.
- `$is_titipan ? (int)$_POST['id_pemilik'] : null` → jika titipan, **dropdown pemilik wajib dipilih**; jika bukan, dropdown diabaikan/disembunyikan oleh JS.
- `elseif ($harga_jual <= 0)` → error "Harga jual harus lebih dari 0!".
- `elseif ($harga_jual <= $harga_pokok)` → error anti-rugi.
- `elseif ($is_titipan && empty($id_pemilik))` → error "Pemilik harus dipilih untuk barang titipan!".
- `rowCount() > 0` → error kode barang ganda.

---

### Kode 4.38 — Logika Kueri Agregasi Metrik Valuasi pada Laporan Stok
**Layar:** Gudang – Laporan Stok (`modules/laporan/stok.php`)
**Jenis:** 🖼️ **B — Menampilkan data**
**Fungsi:** Sama seperti Kode 4.17 — kartu valuasi & status stok untuk gudang.

**Sintaks → efek di layar**
- `COUNT(*)`, `SUM(b.stok)`, `SUM(stok*harga_pokok)`, `SUM(stok*harga_jual)` → empat kartu angka.
- `SUM(CASE WHEN b.stok = 0 ...)` / `<= 5` / `> 5` → tiga kartu status (habis/menipis/tersedia).
- `WHERE $whereClause` + `execute($params)` → angka kartu berubah saat filter kepemilikan (reguler/titipan) dipilih.
- `fetch(PDO::FETCH_ASSOC)` → satu baris berisi semua angka; tiap elemen dicetak ke kartu berbeda.

---

### Kode 4.39 — Logika Validasi Penyesuaian Stok Terintegrasi AJAX
**Layar:** Gudang – Update Stok (`modules/barang/stok/ajax_update.php`) — Gambar "Halaman Update Stok Gudang" (`figure/updatestokgudangimplementasi.png`)
**Jenis:** ⚙️ **C — Fungsi saja**
**Fungsi:** Validasi permintaan `update_stok` sebelum mengubah database.

**Sintaks → efek di layar**
- `case 'update_stok':` → endpoint melayani banyak aksi; hanya aksi ini yang diproses.
- `(int)($_POST['id_barang'] ?? 0)` → ID aman; 0 berarti belum pilih.
- `Security::sanitize()` → teks jenis/keterangan bersih.
- `throw new Exception('Pilih barang terlebih dahulu!')` → pesan dikirim sebagai JSON error dan **ditampilkan di panel AJAX** (tanpa reload).
- `if ($stokBaru < 0)` → stok minus ditolak.
- `!in_array($jenisPenyesuaian, $allowedJenis, true)` dan `mb_strlen(trim($keterangan)) < 5` → jenis penyesuaian harus valid dan keterangan minimal 5 karakter.
- `beginTransaction()` + `SELECT ... FOR UPDATE` → update stok dan riwayat `log_stok` harus bersama, tanpa race condition.

---

### Kode 4.40 — Manajemen Data dan Agregasi Pemilik Titipan (Modul Gudang)
**Layar:** Gudang – Titipan Data Pemilik (`modules/titipan/pemilik.php`)
**Jenis:** 🖼️ **B — Menampilkan data**
**Fungsi:** Identik dengan Kode 4.8, dipakai pada alur gudang.

**Sintaks → efek di layar**
- `$action === 'add'` → hanya form tambah diproses.
- cek `rowCount()` nama ganda → pesan error, tidak ada kartu baru.
- `LEFT JOIN barang ... is_titipan=1` + `COUNT/SUM` → **kartu pemilik** dengan jumlah barang, total stok, nilai.
- `GROUP BY p.id_pemilik` → satu kartu per mitra.
- `ORDER BY nama_pemilik ASC` → urutan abjad.

---

### Kode 4.41 — Filter Dinamis dan Kalkulasi Barang Titipan (Modul Gudang)
**Layar:** Gudang – Barang Titipan (`modules/titipan/barang.php`)
**Jenis:** 🖼️ **B — Menampilkan data**
**Fungsi:** Identik dengan Kode 4.9.

**Sintaks → efek di layar**
- `is_titipan = 1` → hanya barang konsinyasi.
- filter `id_pemilik` → tabel per mitra.
- `status_stok low/out/available` → baris menipis/habis/tersedia.
- `keuntungan_per_item` & `potensi_keuntungan` → dua kolom hitung.
- `ORDER BY stok ASC` → stok paling sedikit di atas.
- `LIMIT/OFFSET` → paginasi.

---

### Kode 4.42 — Subkueri Agregasi Saldo Hutang Titipan (Modul Gudang)
**Layar:** Gudang – Saldo Hutang (`modules/titipan/saldo_titipan.php`)
**Jenis:** 🖼️ **B — Menampilkan data**
**Fungsi:** Identik dengan Kode 4.10.

**Sintaks → efek di layar**
- subquery total penjualan `SUM(harga_pokok*qty)` status selesai → kolom total penjualan.
- subquery `SUM(total_dibayar)` → kolom terbayar.
- `COALESCE(...,0)` → 0 saat kosong.
- selisih keduanya → sisa hutang di kartu/tabel.
- `WHERE is_aktif = 1` → mitra aktif saja.
- `ORDER BY selisih DESC` → hutang terbesar di atas.

---

### Kode 4.43 — Validasi dan Pencatatan Pembayaran Titipan (Modul Gudang)
**Layar:** Gudang – Bayar Pemilik (`modules/titipan/bayar_titipan.php`)
**Jenis:** ⚙️ **C — Fungsi saja**
**Fungsi:** Identik dengan Kode 4.11.

**Sintaks → efek di layar**
- `str_replace` + `(float)` → format Rupiah jadi angka.
- `$saldo_hutang = total_penjualan - total_dibayar` → angka sisa hutang.
- `if ($total_dibayar > $saldo_hutang)` → pesan error; simpan dibatalkan.
- `number_format(...)` → nominal pada pesan tampil "Rp 1.000.000".
- `INSERT ... id_user` → baris history baru, saldo turun, nama petugas tercatat.

---

### Kode 4.44 — Filter Periode dan Relasi Riwayat Pembayaran (Modul Gudang)
**Layar:** Gudang – History Pembayaran (`modules/titipan/history_bayar_titipan.php`)
**Jenis:** 🖼️ **B — Menampilkan data**
**Fungsi:** Identik dengan Kode 4.12.

**Sintaks → efek di layar**
- `BETWEEN ? AND ?` → rentang tanggal mengubah baris.
- filter `id_pemilik` → per mitra.
- `LEFT JOIN pemilik` & `LEFT JOIN user` → kolom nama mitra, telepon, petugas.
- `ORDER BY pt.tanggal_pembayaran DESC, pt.created_at DESC` → terbaru di atas.
- `LIMIT/OFFSET` → paginasi.

---

### Kode 4.45 — Prosedur Penghentian Sesi (Logout) untuk Aktor Gudang
**Layar:** Logout gudang (`modules/auth/logout.php`)
**Jenis:** ⚙️ **C — Fungsi saja**
**Fungsi:** Sama seperti logout lainnya, khusus alur gudang.

**Sintaks → efek di layar**
- `session_status() === PHP_SESSION_NONE` + `session_start()` → sesi siap.
- `Functions::logActivity('Logout dari sistem', 'logout', 'auth')` → satu teks log yang sama untuk semua peran, muncul di Log Aktivitas.
- `$auth->logout()` → hapus sesi.
- `redirect(...login.php)` → halaman login.

---

### BAGIAN D — KASIR MOBILE (Kode 4.46 – 4.51)

---

### Kode 4.46 — Formulir Autentikasi dan CSS Responsif Login Mobile
**Layar:** Login kasir di ponsel (`modules/auth/login.php`) — Gambar "Iterasi 3 / Login mobile"
**Jenis:** 🎨 **A — MENGUBAH TAMPILAN** (CSS murni)
**Fungsi:** Membuat form login nyaman di layar sentuh.

**Sintaks → efek di layar**
- `<style>.form-control-lg { padding-right: 45px; }</style>` → **padding kanan input bertambah** agar ikon mata tidak menimpa teks sandi. Berkas `login.php` versi final tidak lagi memakai `font-size: 16px !important`; ukuran dasar Bootstrap `1rem` (16px) sudah cukup mencegah auto-zoom Safari.
- `<form method="POST" action="" id="loginForm">` → struktur form; `action=""` mengirim ke halaman itu sendiri.
- `<input type="hidden" name="csrf_token" value="<?= Security::generateCSRFToken() ?>">` → tidak terlihat, tetapi ikut terkirim.
- `class="form-control form-control-lg"` → kotak input besar khas Bootstrap.
- `placeholder="Username"` / `"Password"` → teks abu-abu di dalam kotak.
- `required autofocus` → browser menolak submit kosong (gelembung validasi) dan kursor otomatis di kolom username.
- `class="btn btn-primary btn-lg w-100 py-2"` → **tombol biru selebar layar**.
- `class="password-toggle"` + `<i class="bi bi-eye">` → ikon mata di kanan kolom sandi untuk lihat/sembunyikan.

---

### Kode 4.47 — Logika PHP dan Grid Tombol Aksi Dasbor Kasir Mobile
**Layar:** Dashboard Kasir mobile — Gambar "Halaman Dashboard Kasir (Tampilan Mobile)" (`figure/sshp2.jpeg`)
**Jenis:** 🎨 **A — MENGUBAH TAMPILAN** (grid & teks)
**Fungsi:** Menampilkan sapaan, kutipan, dan tiga tombol aksi.

**Sintaks → efek di layar**
- `$quotes = [...]` + `array_rand()` → teks kutipan acak.
- `<?= $_SESSION['nama_user'] ?>` → **nama kasir** tercetak di judul "Hai, ...!".
- `<?= $randomQuote ?>` → kalimat kutipan di bawah judul.
- `class="container-fluid py-3 mb-5 mb-lg-0"` → padding atas/bawah, teks tengah ditangani `.welcome-section`; `mb-5` memberi ruang agar tidak tertutup navigasi bawah di HP.
- `class="row g-3 mb-4 justify-content-center"` → baris grid dengan jarak antar tombol.
- `class="col-8"` → tombol **Beranda** selebar 8/12 layar.
- `class="col-6"` → tombol **Riwayat** dan **Transaksi Baru** masing-masing setengah layar (berdampingan).
- `class="quick-action-btn"` → gaya tombol khusus (warna/bentuk dari CSS).
- `<i class="bi bi-cart-plus">`, `bi-clock-history`, `bi-house` → **ikon** di dalam tombol.
- `href="../../index.php"`, `../penjualan/history.php`, `../penjualan/kasir.php` → tujuan tiap tombol.

---

### Kode 4.48 — Bilah Status Agregasi dan Input Scanner Transaksi Kasir Mobile
**Layar:** Transaksi kasir mobile — Gambar "Halaman Transaksi Penjualan – Mode Kasir (Tampilan Mobile)" (`figure/sshp3.jpeg`)
**Jenis:** 🎨 **A — MENGUBAH TAMPILAN**
**Fungsi:** Bar status lengket di atas + kolom pencarian/scan.

**Sintaks → efek di layar**
- `class="... bg-primary text-white p-2 sticky-top"` → **bar biru penuh** dengan teks putih, menempel di atas saat halaman digulir.
- `d-flex justify-content-between align-items-center` → isi bar tersusun kiri–tengah–kanan sejajar vertikal.
- `Kasir <?= SITE_NAME ?>` → nama toko di kiri.
- `<span class="badge bg-success"><span id="totalTransaksiHariIni">0</span> Transaksi</span>` → **badge hijau** jumlah transaksi; angka 0 diisi ulang oleh JavaScript.
- `Rp <span id="totalPenjualanHariIni">0</span>` → omzet harian.
- `<i class="fas fa-shopping-cart">` + `<span class="cart-badge" id="cartBadge">0</span>` → ikon keranjang dengan **angka bulat merah** jumlah item.
- `class="input-group mb-3"` → kolom scan + input menyatu.
- `$barcodeScanner->renderScanButton('searchBarang', 'scanCompleteTrigger', 'btn-outline-primary')` → **tombol scan** (ikon kamera) di kiri input.
- `class="form-control search-input" id="searchBarang" placeholder="Scan barcode atau ketik nama barang..."` → kotak input dengan teks petunjuk.

---

### Kode 4.49 — Implementasi Modal Pemindai Barcode Kamera Ponsel
**Layar:** Modal scanner — Gambar "Modal Pemindai Barcode Kamera Ponsel" (`figure/sshp4.jpeg`)
**Jenis:** 🎨 **A — MENGUBAH TAMPILAN**
**Fungsi:** Menampilkan jendela kamera pemindai.

**Sintaks → efek di layar**
- `<div class="modal fade" id="scanModal" tabindex="-1">` → elemen **tersembunyi** sampai tombol scan memicu `modal.show`; saat muncul ada animasi fade.
- `modal-dialog-centered` → jendela **di tengah layar**.
- `modal-body text-center` → padding & teks tengah.
- `<h5 class="modal-title">` + ikon `bi-upc-scan` → judul "Scan Barcode Produk" + ikon.
- `<div id="reader-container"><div id="reader"></div><div id="scan-frame"></div></div>` → `#reader` tempat video kamera (diisi pustaka Html5Qrcode), `#scan-frame` kotak bingkai bidik di atas video.
- `class="btn-group w-100"` di dalam `.scanner-controls` → dua tombol berdampingan selebar modal.
- `onclick="switchCamera()"` → tombol **Ganti Kamera**.
- `onclick="resetScanner()"` → tombol **Mulai Ulang**.
- `class="input-group mt-3"` + `id="manualBarcode"` + `onclick="processManualBarcode()"` → baris **input barcode manual** + tombol Input (cadangan bila kamera gagal).

---

### Kode 4.50 — Pembatasan Hak Akses Kasir dan Kueri SQL Riwayat Hari Ini
**Layar:** Riwayat Penjualan kasir mobile (`modules/penjualan/history.php`)
**Jenis:** 🖼️ **B — Menampilkan data**
**Fungsi:** Hanya menampilkan nota hari ini milik kasir yang login.

**Sintaks → efek di layar**
- `$today = date('Y-m-d')` → tanggal hari ini.
- `if ($_SESSION['level'] == 'kasir') { $start_date = $today; $end_date = $today; }` → **daftar hanya hari ini**.
- `LEFT JOIN user u` → kolom nama kasir.
- `LEFT JOIN metode_bayar m` → kolom metode pembayaran.
- `WHERE DATE(p.tanggal_penjualan) BETWEEN ? AND ?` → rentang tanggal.
- `$query .= " AND p.id_user = ?"; $params[] = $_SESSION['user_id'];` → **nota kasir lain tidak tampil**, hanya milik sendiri.
- `ORDER BY p.tanggal_penjualan DESC` → nota terbaru di atas.

**Kalau diubah:** hapus syarat `id_user` → kasir melihat transaksi rekan lain (privasi & rekonsiliasi kacau).

---

### Kode 4.51 — Pemicu Konfirmasi Logout pada Navigasi Bawah dan Penanganan Sesi
**Layar:** Navigasi bawah kasir mobile (`templates/header.php`) + logout
**Jenis:** 🎨 **A — MENGUBAH TAMPILAN** (+ fungsi logout)
**Fungsi:** Bar navigasi bawah khusus HP dan dialog konfirmasi keluar.

**Sintaks → efek di layar**
- `<nav class="navbar navbar-dark bg-primary fixed-bottom d-lg-none mobile-nav">` → **bar biru menempel di bawah layar**; `d-lg-none` menyembunyikannya di desktop (hanya tampil di HP/tablet kecil).
- `class="container-fluid"` + `class="navbar-nav w-100 d-flex flex-row justify-content-between"` → empat menu tersebar rata kiri–kanan.
- `<a class="nav-link" href="<?= BASE_URL ?>index.php"><i class="bi bi-house"></i><small>Beranda</small></a>` → menu Beranda.
- `href="<?= BASE_URL ?>modules/penjualan/kasir.php"` + `bi-cart-plus` → menu Kasir.
- `href="<?= BASE_URL ?>modules/penjualan/history.php"` + `bi-clock-history` → menu Riwayat.
- `href="<?= BASE_URL ?>modules/auth/logout.php" onclick="return confirm('Apakah Anda yakin ingin keluar dari sistem?');"` → saat disentuh muncul **dialog konfirmasi browser**; klik "Cancel" membatalkan navigasi, "OK" melanjutkan logout.
- `Functions::logActivity(...)`, `(new Auth())->logout()`, `redirect(login)` → setelah konfirmasi: sesi dihapus dan **layar pindah ke login**.

---

### BAGIAN E — PWA APP SHELL & PURE SQL (Kode 4.52 – 4.56)

> **Konteks penting:** Bagian ini adalah implementasi **final**. Referensi *IndexedDB*, `sync.php`, `IDBManager`, `SyncManager`, dan antrean transaksi luring hanya milik purwarupa yang sudah dihapus pada tahap *Cutover*. Pada kode final, browser tidak pernah menyimpan transaksi; semua pembukuan diproses atomik oleh MySQL di peladen.

---

### Kode 4.52 — Konfigurasi Web App Manifest Global (manifest.json)
**Layar:** Pemasangan PWA di HP/desktop (bukan halaman HTML biasa)
**Jenis:** 🎨 **A — MENGUBAH TAMPILAN** (tampilan aplikasi setelah dipasang)
**Fungsi:** Menentukan identitas, ikon, dan mode tampilan aplikasi. Berkas diletakkan di direktori akar dan ditautkan global melalui `templates/header.php`, `modules/auth/login.php`, serta `modules/penjualan/kasir.php`.

**Sintaks → efek di layar**
- `"name": "SMANDAMART POS"` → nama lengkap pada prompt instalasi / daftar aplikasi.
- `"short_name": "SMANDAMART"` → label pendek di bawah ikon home screen.
- `"description": "Sistem Point of Sales Portabel Koperasi SMAN 2 Bandar Lampung"` → keterangan aplikasi pada prompt instalasi.
- `"start_url": "./index.php"` → halaman pertama yang dibuka saat ikon diketuk; rute awal terpadu untuk desktop dan ponsel.
- `"scope": "./"` → seluruh aplikasi berada dalam satu cakupan PWA.
- `"display": "standalone"` → saat dibuka dari ikon, **address bar browser hilang** (terlihat seperti aplikasi native).
- `"background_color": "#ffffff"` → warna latar **splash screen** saat aplikasi dibuka.
- `"theme_color": "#0d6efd"` → warna tema (status bar/warna toolbar) biru, senada Bootstrap primary.
- `"icons": [ ... ]` → **delapan ikon** (72, 96, 128, 144, 152, 192, 384, 512 piksel) di `assets/icons/`; ukuran 512 dipakai untuk splash/instalasi, 192 untuk ikon kecil.
- `"type": "image/png"` → browser tahu format gambar.

**Kalau diubah:** hapus `display: standalone` → terbuka di dalam tab browser. Hapus ikon 512 → prompt instalasi bisa gagal/tanpa ikon. Ganti `start_url` ke halaman yang salah → ikon membuka rute yang tidak sesuai.

---

### Kode 4.53 — Implementasi Service Worker App Shell dan Jalur Network-Only Pure SQL (sw.js)
**Layar:** Semua halaman (tidak menggambar elemen; mengatur aset yang dimuat)
**Jenis:** ⚙️ **C — Fungsi saja**
**Fungsi:** Menyimpan aset antarmuka statis (App Shell) dan memastikan seluruh halaman PHP serta transaksi selalu menuju peladen SQL, bukan cache.

**Sintaks → efek di layar**
- `const CACHE_NAME = 'smandamart-appshell-v1'` → nama "keranjang" cache; ganti versi = cache lama dibuang.
- `const APP_SHELL_ASSETS = ['./assets/css/style.css', './assets/js/main.js', './assets/sound/scan.mp3', ikon 192/512, './modules/penjualan/kasir.css', './modules/penjualan/kasir.js']` → hanya aset statis yang dijamin tersedia; tidak ada `idb-manager.js`/`sync-manager.js`.
- `install` + `Promise.allSettled(APP_SHELL_ASSETS.map(...cache.add))` → aset disimpan saat pertama dibuka; satu aset gagal tidak membatalkan seluruh instalasi.
- `self.skipWaiting()` → service worker baru langsung aktif, tidak menunggu tab lama ditutup.
- `activate` + `caches.keys()` + `if (key !== CACHE_NAME) caches.delete(key)` → cache versi lama dihapus; mencegah **CSS/JS lama tetap dipakai** setelah update.
- `self.clients.claim()` → halaman yang sudah terbuka langsung dikendalikan SW baru.
- `if (req.method !== 'GET') return;` → **POST AJAX** (checkout, login, CRUD) tidak pernah dicegat/di-cache; langsung ke peladen SQL.
- `url.pathname.endsWith('.php') || url.pathname.endsWith('/') || req.mode === 'navigate' || accept text/html` → seluruh halaman dinamis **Network-Only**; `fetch(req).catch(... new Response(...))` mengembalikan halaman peringatan **status 503** "Koneksi Peladen Terputus — Pure SQL" saat offline.
- Aset statis: `caches.match(req)` dulu lalu `fetch` di belakang (**Stale-While-Revalidate**) + `cache.put` → tampilan cepat, pembaruan diam-diam.
- Pustaka eksternal (Bootstrap, jQuery, Chart.js) tidak masuk `APP_SHELL_ASSETS`; dimuat dari CDN saat dibutuhkan dan tidak dijamin tersedia dari pre-cache.

**Kalau diubah:** hapus `caches.delete` → pengguna bisa melihat tampilan versi lama. Hapus guard `.php`/`navigate` → halaman SQL bisa tersaji dari cache/basi. Cache `ajax_kasir.php` → data transaksi palsu/basi.

---

### Kode 4.54 — Penghapusan IndexedDB Purwarupa, Registrasi Service Worker Global, dan Indikator Koneksi (kasir.php)
**Layar:** Bar atas halaman kasir (`modules/penjualan/kasir.php`) — badge merah `#connection-warning` dan tombol **BAYAR**
**Jenis:** 🎨 **A — MENGUBAH TAMPILAN** (badge & tombol) + ⚙️ **C — Fungsi saja** (registrasi SW & pembersihan)
**Fungsi:** Menuntaskan migrasi dari purwarupa luring ke **Pure SQL**: mencabut service worker modul lama, mendaftarkan `sw.js` global, menghapus sisa database `kasir-offline-db`, dan mengunci pembayaran saat koneksi terputus.

**Sintaks → efek di layar**
- `<div ... id="connection-warning" style="display: none;">` + `<span class="badge bg-danger"><i class="fas fa-wifi-slash"></i> Koneksi Peladen Terputus (Pure SQL Aktif)</span>` → **badge merah** muncul di bar atas saat offline.
- `navigator.serviceWorker.getRegistrations()` + `reg.active.scriptURL.includes('/modules/penjualan/sw.js')` → `reg.unregister()` → service worker modul purwarupa dicabut.
- `navigator.serviceWorker.register('<?= BASE_URL ?>sw.js', { scope: '<?= BASE_URL ?>' })` → service worker global App Shell aktif untuk seluruh aplikasi.
- `if (window.indexedDB && typeof indexedDB.deleteDatabase === 'function') { indexedDB.deleteDatabase('kasir-offline-db'); }` → **sisa database luring dihapus**; tidak ada lagi antrean transaksi di browser.
- `updateConnectionBanner()`: `navigator.onLine` → `warningEl.style.display = online ? 'none' : 'block'` → badge muncul/hilang seketika.
- `prosesBtn.disabled = true` saat offline; saat online kembali `updateKembalian()` dipanggil → **tombol BAYAR terkunci** selama tidak ada koneksi.
- `window.addEventListener('online', ...)` / `('offline', ...)` → reaksi langsung terhadap perubahan jaringan.
- `DOMContentLoaded` → `initKasir()` + `loadTotalHariIni()` agar data awal dimuat dari peladen.

**Kalau diubah:** hapus pembersihan SW/IndexedDB → SW atau database purwarupa lama bisa membayangi aplikasi final. Hapus `prosesBtn.disabled` → tombol bayar tetap bisa ditekan saat offline (walaupun `kasir.js` pada Kode 4.55 masih menolak transaksi).

---

### Kode 4.55 — Pengaman Koneksi Fail-Closed Sisi Klien pada Modul Kasir Pure SQL (kasir.js)
**Layar:** Halaman kasir (`modules/penjualan/kasir.js`) — dialog alert browser saat offline/gagal AJAX
**Jenis:** ⚙️ **C — Fungsi saja**
**Fungsi:** Menolak penambahan keranjang dan pembayaran sebelum dikirim bila koneksi terputus; tidak ada fallback IndexedDB maupun antrean sinkronisasi.

**Sintaks → efek di layar**
- `ajaxRequest(action, data)` → `$.ajax({ url: 'ajax_kasir.php', type: 'POST', data: { ...data, action }, dataType: 'json', timeout: 10000 })`; seluruh operasi keranjang dan checkout menuju peladen.
- `addToCartAndClose(...)`: `if (!navigator.onLine) { alert('Koneksi jaringan ke peladen terputus...'); return; }` → **barang tidak masuk keranjang** saat offline.
- `prosesPembayaran()`: guard `if (!navigator.onLine) { alert('... transaksi tidak diproses saat offline.'); return; }` → **pembayaran dibatalkan sebelum ada request**.
- `.fail(function () { alert('Gagal terhubung ke peladen SQL...'); })` pada penambahan item dan checkout → kegagalan jaringan tidak berakhir diam-diam.
- Pada checkout sukses: `refreshTotalHariIni()`, `alert('Pembayaran berhasil! No Faktur: ...')`, lalu `window.location.href = 'detail.php?id=...'` → **nota baru tampil di halaman detail**.
- Keranjang disimpan di `$_SESSION['keranjang']` melalui `ajax_kasir.php` (sisi peladen), bukan di `localStorage`/IndexedDB.

**Kalau diubah:** hapus guard `!navigator.onLine` → AJAX offline gagal tanpa pesan yang jelas. Menambahkan fallback lokal → keluar dari arsitektur *Pure SQL* dan berisiko stok ganda.

---

### Kode 4.56 — Pemrosesan Transaksi Atomik Pure SQL dengan Penguncian Baris pada Peladen (ajax_kasir.php)
**Layar:** Tidak ada (endpoint JSON untuk JavaScript)
**Jenis:** ⚙️ **C — Fungsi saja**
**Fungsi:** Memproses checkout kasir sepenuhnya di peladen: validasi sesi/peran, kunci stok, hitung ulang harga, simpan nota + detail, potong stok via trigger, dan commit atomik.

**Sintaks → efek di layar**
- `header('Content-Type: application/json; charset=utf-8')` + `sendResponse()` → balasan selalu JSON, bukan halaman HTML.
- `$auth->checkPermission(LEVEL_KASIR)` → jika tidak berhak: `http_response_code(403)` + `{"success":false,...}`.
- `$action = $_POST['action'] ?? $_GET['action']` + `case 'proses_pembayaran':` → endpoint melayani beberapa aksi keranjang; hanya aksi checkout yang memproses penjualan.
- `$db->beginTransaction()` → seluruh insert dan update harus sukses bersama.
- `SELECT ... FROM barang WHERE id_barang = ? FOR UPDATE` per item → **baris stok dikunci**; stok divalidasi ulang dan `harga_jual`, `harga_pokok`, `subtotal` dihitung ulang dari database (tidak percaya harga dari browser).
- `SELECT charge_persen, charge_flat, is_aktif FROM metode_bayar ...` → metode nonaktif ditolak; `charge_fee` dihitung di peladen.
- `Security::generateNoFaktur()` + loop cek `no_faktur` → nomor nota unik, anti-bentrok.
- `INSERT INTO penjualan (... status 'selesai', charge_fee)` + `lastInsertId()` → data induk nota.
- `INSERT INTO detail_penjualan (...)` per item → rincian; **trigger `after_insert_detail_penjualan`** memotong stok dan mencatat `log_stok` secara atomik (bukan PHP).
- `Functions::logActivity(...)` → jejak audit transaksi.
- `$db->commit(); $_SESSION['keranjang'] = [];` → data permanen dan keranjang dikosongkan.
- `catch` + `if ($db->inTransaction()) $db->rollBack();` + `json_encode(['success'=>false,...])` → tidak ada nota setengah jadi; error dikirim sebagai JSON, bukan layar putih.

**Kalau diubah:** hapus `FOR UPDATE` → dua kasir bisa menjual stok yang sama (oversell). Hapus `beginTransaction()` → nota bisa tersimpan tanpa detail/stok. Hapus hitung ulang harga → harga dari browser bisa dimanipulasi. Ini inti arsitektur **Pure SQL**: tidak ada `sync.php` maupun antrean luring.

---

## 3. RINGKASAN: KODE YANG "KELIHATAN" vs TIDAK

### 🎨 A — Kode yang benar-benar mengubah bentuk/warna/posisi (paling relevan dengan gambar)
`4.46` (CSS login mobile) · `4.47` (grid tombol dasbor) · `4.48` (bar status & badge) · `4.49` (modal kamera) · `4.51` (navigasi bawah + dialog) · `4.52` (manifest PWA) · `4.54` (badge koneksi & tombol bayar terkunci)

### 🖼️ B — Kode yang mengubah ISI layar (desain tetap)
`4.1` `4.2` `4.5` `4.8` `4.9` `4.10` `4.12` `4.13` `4.16` `4.17` `4.18` `4.19` `4.20` `4.21` `4.22` `4.24` `4.25` `4.27` `4.29` `4.38` `4.40` `4.41` `4.42` `4.44` `4.50`

### ⚙️ C — Kode yang tidak mengubah tampilan (fungsi/keamanan/data)
`4.3` `4.4` `4.6` `4.7` `4.11` `4.14` `4.15` `4.23` `4.26` `4.28` `4.30` `4.31` `4.32` `4.33` `4.34` `4.35` `4.36` `4.37` `4.39` `4.43` `4.45` `4.53` `4.55` `4.56`

> Sebagian kode C tetap bisa **memunculkan** sesuatu saat kondisi tertentu: alert penolakan (4.4, 4.30), flash error (4.32), pesan validasi (4.6, 4.7, 4.11, 4.37, 4.39), alert offline (4.55), atau toast sukses (4.6, 4.14). Itu bukan "desain halaman", tetapi umpan balik dari fungsi.

---

## 4. CARA CEPAT MENJAWAB PERTANYAAN PENGUJI

**"Kode ini fungsinya apa dan tampilannya berubah di mana?"**
1. Sebutkan **layar**-nya dulu (mis. "ini halaman Laporan Stok").
2. Sebutkan **jenis**-nya: mengubah tampilan / menampilkan data / fungsi saja.
3. Tunjuk **satu baris sintaks** yang menjadi bukti:
   - Ada `echo`, `<?=`, tag HTML, class Bootstrap → **tampilan**.
   - Ada `SELECT`, `SUM`, `COUNT`, `JOIN`, `foreach` → **isi tampilan**.
   - Ada `prepare`, `beginTransaction`, `password_hash`, `session_destroy`, `header('Location: ...')` → **fungsi**.
4. Jelaskan **akibat jika dihapus** (ini yang membuktikan pemahaman, bukan hafalan).

**"Kenapa kode transaksi/keamanan tidak ada di screenshot?"**
Karena PHP berjalan di server sebelum halaman dikirim. Screenshot hanya menangkap HTML+CSS hasil akhir. Kode seperti `beginTransaction()` tidak menghasilkan pixel; bukti kerjanya ada di data (stok berubah, log bertambah), bukan di tampilan.

**"Kenapa ada kode yang isinya hampir sama (4.3 vs 4.28, 4.8 vs 4.40)?"**
Karena satu fitur dipakai oleh dua peran (admin dan gudang) atau dijelaskan pada dua konteks subbab. Logikanya sama; yang berbeda adalah siapa yang boleh mengakses dan di modul mana file itu berada.

---

## 5. PETA KODE → GAMBAR (untuk belajar sambil melihat screenshot)

| Kode | File gambar di `Latex-TA-IF-ITERA-main/figure/` |
|---|---|
| 4.1, 4.24 | `logloginimplementasi.png` |
| 4.2 | `dashboard_admin_implementasi.jpeg` |
| 4.3, 4.28 | `modekasirimplementasi.png` |
| 4.5 | `daftarbarangimplementasi.png` |
| 4.6, 4.37 | `tambahbarangimplementasi.png` |
| 4.7 | `updatestokimplementasi.png` |
| 4.8, 4.40 | `halamantitipandatapemilikimplementasi.png` |
| 4.9, 4.41 | `halamantitipanbarangtitipanimplementasi.png` |
| 4.10, 4.42 | `halamantitipansaldohutangimplementasi.png` |
| 4.12, 4.44 | `halamantitipanhistorypembayaranimplementasi.png` |
| 4.13 | `keuanganpengeluaranimplementasi.png` |
| 4.14 | `keuangantambahpengeluaranimplementasi.png` |
| 4.15 | `keuanganmetodebayarimplementasi.png` |
| 4.16 | `laporanawalimplementasi.png` |
| 4.17, 4.38 | `laporanstokimplementasi.png` |
| 4.18 | `laporankasimplementasi.png` |
| 4.21 | `laporanuserimplementasi.png` |
| 4.23 | `tambahuserimplementasi.png` |
| 4.25 | `logaktivitasimplementasi.png` |
| 4.27 | `dashboardkasirimplementasi.png` |
| 4.32 | `laporanstokimplementasikasir.png` |
| 4.35 | `halamandashboardgudangimplementasi.png` |
| 4.39 | `updatestokgudangimplementasi.png` |
| 4.47 | `sshp2.jpeg` |
| 4.48 | `sshp3.jpeg` |
| 4.49 | `sshp4.jpeg` |

---

*Dokumen ini disusun dari `thesis.pdf` (Daftar Kode 4.1–4.56) dan verifikasi silang file sumber di `warung no offline/` (arsitektur final *Pure SQL + App Shell*). Untuk kode yang di Bab IV hanya berupa potongan, efek yang dijelaskan mengacu pada fitur utuh di file aslinya.*
