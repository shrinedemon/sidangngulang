# Draft Kuesioner Google Form: Pengujian Sistem (Smanda Mart)

Dokumen ini berisi draf pertanyaan untuk pembuatan Google Form yang akan disebarkan kepada 3 aktor pengguna (Admin, Kasir, Pengelola Gudang) Koperasi SMAN 2 Bandar Lampung. Pengujian dibagi menjadi dua bagian: **Black Box Testing** (untuk pengujian fungsional) dan **User Acceptance Testing (UAT)** (untuk pengujian non-fungsional guna mengukur tingkat penerimaan pengguna).

---

## Bagian 1: Data Responden
Bagian awal Google Form untuk mengetahui identitas/peran responden.
- **Nama:** (Isian Singkat)
- **Peran / Jabatan (Role):** (Pilihan Ganda: Admin / Kasir / Pengelola Gudang)
- **Tanggal Pengujian:** (Tanggal)

---

## Bagian 2: Black Box Testing (Pengujian Fungsional)
Bagian ini diisi oleh pengguna (Admin/Kasir/Gudang) dengan mencoba langsung fitur sistem (berdasarkan *Use Case*). Pilihan jawabannya adalah **Valid (Berhasil)** atau **Tidak Valid (Gagal / Error)**.

| Kode | Skenario Pengujian | Hasil yang Diharapkan | Jawaban di Form | Catatan Tambahan (Opsional) |
|---|---|---|---|---|
| **F01** | **Login Sistem**: Memasukkan username dan password. | Sistem memverifikasi kredensial dan mengarahkan pengguna ke dashboard sesuai dengan hak akses (admin/kasir/gudang). | [ ] Valid <br> [ ] Tidak Valid | *(Isian Panjang)* |
| **F02** | **Manajemen Pengguna**: Admin menambah pengguna baru dan mengatur hak aksesnya. | Data pengguna baru tersimpan di basis data dan akun dapat digunakan untuk login. | [ ] Valid <br> [ ] Tidak Valid | *(Isian Panjang)* |
| **F03** | **Manajemen Barang**: Menambahkan data barang baru (nama, harga, stok, kategori). | Data barang berhasil tersimpan dan tampil pada tabel daftar master barang. | [ ] Valid <br> [ ] Tidak Valid | *(Isian Panjang)* |
| **F04** | **Transaksi Penjualan**: Memilih barang ke keranjang dan menekan proses transaksi. | Transaksi penjualan berhasil dicatat dan faktur/struk dibuat oleh sistem. | [ ] Valid <br> [ ] Tidak Valid | *(Isian Panjang)* |
| **F05** | **Kalkulasi Otomatis**: Menginput nominal uang bayar pelanggan saat transaksi. | Sistem presisi menghitung total belanja dan menampilkan kembalian secara otomatis tanpa galat. | [ ] Valid <br> [ ] Tidak Valid | *(Isian Panjang)* |
| **F06** | **Scan Barcode/QR**: Memindai kode barang pada modul kasir menggunakan kamera/alat. | Barang yang dipindai langsung masuk ke daftar keranjang belanja otomatis. | [ ] Valid <br> [ ] Tidak Valid | *(Isian Panjang)* |
| **F07** | **Manajemen Stok (Transaksi)**: Menyelesaikan satu transaksi hingga pembayaran. | Sistem otomatis memotong jumlah stok barang sesuai dengan kuantitas terjual. | [ ] Valid <br> [ ] Tidak Valid | *(Isian Panjang)* |
| **F08** | **Pencatatan Restock**: Gudang menginput jumlah barang masuk di inventaris. | Riwayat barang masuk tercatat di sistem dan stok bertambah otomatis. | [ ] Valid <br> [ ] Tidak Valid | *(Isian Panjang)* |
| **F09** | **Laporan Penjualan**: Filter waktu (harian/mingguan/bulanan) lalu cetak/unduh. | Sistem menyajikan rekapitulasi data penjualan akurat sesuai rentang waktu. | [ ] Valid <br> [ ] Tidak Valid | *(Isian Panjang)* |
| **F10** | **Laporan Keuangan**: Akses laporan keuangan, filter periode, tampilkan. | Sistem menyajikan rekapitulasi total pemasukan dan pengeluaran operasional akurat. | [ ] Valid <br> [ ] Tidak Valid | *(Isian Panjang)* |
| **F11** | **Pencarian Data**: Mengetikkan kata kunci nama barang/transaksi. | Sistem secara cepat menyaring dan menampilkan data relevan. | [ ] Valid <br> [ ] Tidak Valid | *(Isian Panjang)* |
| **F12** | **Mode Offline (PWA)**: Memutuskan koneksi internet, transaksi baru, sambung kembali. | Transaksi offline berhasil, tersimpan lokal, dan otomatis tersinkron ke server saat online. | [ ] Valid <br> [ ] Tidak Valid | *(Isian Panjang)* |
| **F13** | **Dashboard Informasi**: Membuka dashboard sesaat setelah login. | Sistem menampilkan widget ringkasan (pendapatan, sisa stok) secara real-time. | [ ] Valid <br> [ ] Tidak Valid | *(Isian Panjang)* |

---

## Bagian 3: User Acceptance Testing (UAT) — Pengujian Kebutuhan Non-Fungsional (Tingkat Penerimaan)
Bagian ini menguji pemenuhan kebutuhan non-fungsional sistem dan mengukur tingkat penerimaan pengguna (*acceptance level*) berdasarkan 5 karakteristik mutu ISO/IEC 25010 (dengan penyesuaian *Interaction Capability*). Skala jawaban menggunakan **Skala Likert (1 - 5)**:
- **1** = Sangat Tidak Setuju (STS)
- **2** = Tidak Setuju (TS)
- **3** = Ragu-Ragu (R)
- **4** = Setuju (S)
- **5** = Sangat Setuju (SS)

| Kode | Aspek Pengujian | Pertanyaan | Pilihan Skala (1-5) |
|---|---|---|---|
| **NF01** | *Interaction Capability* | Apakah antarmuka sistem terasa sederhana, konsisten, dan mudah dipahami untuk penggunaan operasional sehari-hari? | 1 - 2 - 3 - 4 - 5 |
| **NF02** | *Performance Efficiency* | Apakah sistem memberikan respon yang cepat saat melakukan proses utama seperti *login*, input transaksi, dan pencarian barang? | 1 - 2 - 3 - 4 - 5 |
| **NF07** | *Performance Efficiency* | Apakah performa sistem tetap stabil dan tidak menurun secara signifikan meskipun jumlah data barang dan transaksi terus bertambah? | 1 - 2 - 3 - 4 - 5 |
| **NF03** | *Reliability* | Apakah sistem berjalan dengan stabil dan jarang mengalami kesalahan (*error*) saat digunakan dalam operasional rutin koperasi? | 1 - 2 - 3 - 4 - 5 |
| **NF04** | *Reliability* | Apakah sistem tetap dapat diakses dan digunakan untuk mencatat transaksi meskipun perangkat dalam kondisi tanpa koneksi internet? | 1 - 2 - 3 - 4 - 5 |
| **NF06** | *Reliability* | Apakah data transaksi dan stok tersimpan dengan konsisten serta tidak terjadi duplikasi data saat proses sinkronisasi dari *offline* ke *online*? | 1 - 2 - 3 - 4 - 5 |
| **NF05** | *Compatibility* | Apakah sistem dapat berfungsi dengan normal saat diakses melalui berbagai perangkat (*desktop* dan *mobile*) serta berbagai jenis *browser*? | 1 - 2 - 3 - 4 - 5 |
| **NF08** | *Maintainability* | Apakah struktur informasi dan manajemen data dalam sistem memudahkan admin dalam melakukan pemeliharaan maupun pengembangan fitur di masa mendatang? | 1 - 2 - 3 - 4 - 5 |

---

## Bagian 4: Pesan Penutup & Ucapan Terima Kasih (Confirmation Message)
Pesan ini dapat dipasang pada pengaturan Google Form (**Settings > Presentation > Confirmation message**) setelah responden menekan tombol *Submit / Kirim*:

> **"Terima kasih yang sebesar-besarnya kami haturkan kepada Bapak/Ibu pengurus Koperasi SMAN 2 Bandar Lampung atas waktu, kesediaan, dan bimbingannya dalam menguji sistem Smanda Mart ini.**  
> 
> **Setiap penilaian dan masukan yang Bapak/Ibu berikan sangat berharga bagi penyempurnaan sistem serta penyelesaian tugas akhir/skripsi kami. Semoga sistem ini dapat membawa manfaat nyata dan mempermudah kegiatan operasional koperasi ke depannya.**  
> 
> **Semoga Bapak dan Ibu senantiasa diberikan kesehatan, keberkahan, dan kelancaran dalam bertugas. Salam hormat kami."**

---

### Tips Memasukkan ke Google Form:
1. Buat **Section** terpisah antara Identitas (Bagian 1), Uji Fungsional/Black Box (Bagian 2), dan Uji UAT (Bagian 3).
2. Untuk **Black Box**, gunakan tipe soal **"Multiple Choice"** (Pilihan Ganda) dengan opsi Valid / Tidak Valid. Tambahkan opsi teks singkat untuk "Catatan" jika mereka memilih Tidak Valid.
3. Untuk **UAT**, gunakan tipe soal **"Linear Scale" (Skala Linier)** dari 1 hingga 5, beri label: 1 (Sangat Tidak Setuju) dan 5 (Sangat Setuju).
4. Di bagian **Settings > Presentation > Confirmation message**, salin teks ucapan terima kasih di atas agar otomatis muncul begitu Bapak/Ibu menekan tombol kirim.
