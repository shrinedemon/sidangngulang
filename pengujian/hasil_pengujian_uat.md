# Laporan Hasil Pengujian Sistem (Smanda Mart)
## Berdasarkan Respon Riil Lapangan (Koperasi SMAN 2 Bandar Lampung)

Dokumen ini mendokumentasikan data hasil pengujian riil yang diperoleh dari kuesioner Google Form / berkas `UAT (Responses).xlsx`. Pengujian dilakukan terhadap seluruh aktor pengguna Koperasi SMAN 2 Bandar Lampung, mencakup **Black Box Testing** (13 skenario fungsional) dan **User Acceptance Testing (UAT)** (8 butir pertanyaan non-fungsional berbasis ISO/IEC 25010).

---

## 1. Profil Responden Pengujian

Pengujian lapangan melibatkan **4 (empat) responden / respons** yang mewakili seluruh peran operasional di Koperasi SMAN 2 Bandar Lampung:

| No | Nama Responden | Peran / Jabatan (*Role*) | Tanggal Pengujian | Waktu (*Timestamp*) |
|:--:|:---|:---:|:---:|:---:|
| 1 | **Erma Rodiya** | Kasir | 13 Oktober 2026 | 06:36:49 |
| 2 | **Lestari Ciptawati** | Gudang | 13 Oktober 2026 | 09:07:30 |
| 3 | **Septiana Jumnara, S.E.** | Gudang | 13 Oktober 2026 | 09:32:21 |
| 4 | **Lestari Ciptawati** | Admin | 14 Oktober 2026 | 18:18:44 |

---

## 2. Hasil Black Box Testing (Pengujian Fungsional)

Setiap responden mencoba langsung 13 skenario fungsional sistem. Seluruh responden memberikan penilaian **Valid** untuk ke-13 skenario tanpa ditemukan galat (*error*):

| Kode | Skenario Pengujian | Hasil yang Diharapkan | Responden 1 (Kasir) | Responden 2 (Gudang) | Responden 3 (Gudang) | Responden 4 (Admin) | Status Akhir |
|:---:|:---|:---|:---:|:---:|:---:|:---:|:---:|
| **F01** | Login Sistem | Kredensial terverifikasi, diarahkan ke dashboard sesuai role | Valid | Valid | Valid | Valid | **Valid** |
| **F02** | Manajemen Pengguna | Data user baru tersimpan dan akun dapat login | Valid | Valid | Valid | Valid | **Valid** |
| **F03** | Manajemen Barang | Barang baru tersimpan dan tampil di tabel master | Valid | Valid | Valid | Valid | **Valid** |
| **F04** | Transaksi Penjualan | Transaksi berhasil dicatat dan faktur/struk dibuat | Valid | Valid | Valid | Valid | **Valid** |
| **F05** | Kalkulasi Otomatis | Perhitungan total belanja dan kembalian otomatis & presisi | Valid | Valid | Valid | Valid | **Valid** |
| **F06** | Scan Barcode/QR | Kode dipindai langsung masuk ke keranjang belanja | Valid | Valid | Valid | Valid | **Valid** |
| **F07** | Manajemen Stok | Stok barang otomatis terpotong sesuai kuantitas terjual | Valid | Valid | Valid | Valid | **Valid** |
| **F08** | Pencatatan Restock | Riwayat barang masuk tercatat dan stok bertambah | Valid | Valid | Valid | Valid | **Valid** |
| **F09** | Laporan Penjualan | Rekapitulasi penjualan tersaji akurat sesuai filter waktu | Valid | Valid | Valid | Valid | **Valid** |
| **F10** | Laporan Keuangan | Rekapitulasi pemasukan & pengeluaran operasional akurat | Valid | Valid | Valid | Valid | **Valid** |
| **F11** | Pencarian Data | Filter pencarian cepat menyaring data relevan | Valid | Valid | Valid | Valid | **Valid** |
| **F12** | Mode Offline (PWA) | Transaksi luring tersimpan lokal dan tersinkron saat daring | Valid | Valid | Valid | Valid | **Valid** |
| **F13** | Dashboard Informasi | Widget ringkasan data memuat informasi real-time | Valid | Valid | Valid | Valid | **Valid** |

### Perhitungan Efektivitas Black Box Testing:
$$\text{Nilai Efektivitas} = \frac{\sum \text{Pengujian Sesuai}}{\sum \text{Jumlah Skenario}} \times 100\% = \frac{13}{13} \times 100\% = \mathbf{100\%}$$

---

## 3. Hasil User Acceptance Testing (UAT)

Instrumen UAT terdiri dari 8 butir pertanyaan yang mengukur 5 karakteristik mutu ISO/IEC 25010 menggunakan Skala Likert 1 - 5:
- **SS (5)**: Sangat Setuju
- **S (4)**: Setuju
- **R (3)**: Ragu-Ragu
- **TS (2)**: Tidak Setuju
- **STS (1)**: Sangat Tidak Setuju

### A. Data Mentah Penilaian Responden

| Kode NF | Variabel Kualitas | Erma (Kasir) | Lestari (Gudang) | Septiana (Gudang) | Lestari (Admin) |
|:---:|:---|:---:|:---:|:---:|:---:|
| **NF01** | *Interaction Capability* | 5 (SS) | 5 (SS) | 5 (SS) | 5 (SS) |
| **NF02** | *Performance Efficiency* | 5 (SS) | 5 (SS) | 5 (SS) | 5 (SS) |
| **NF07** | *Performance Efficiency* | 5 (SS) | 5 (SS) | 5 (SS) | 5 (SS) |
| **NF03** | *Reliability* | 4 (S) | 5 (SS) | 5 (SS) | 5 (SS) |
| **NF04** | *Reliability* | 3 (R) | 5 (SS) | 5 (SS) | 5 (SS) |
| **NF06** | *Reliability* | 4 (S) | 5 (SS) | 5 (SS) | 5 (SS) |
| **NF05** | *Compatibility* | 5 (SS) | 5 (SS) | 5 (SS) | 5 (SS) |
| **NF08** | *Maintainability* | 5 (SS) | 5 (SS) | 5 (SS) | 5 (SS) |

---

### B. Tabel Distribusi Frekuensi & Skor $Q_n$

Rumus perhitungan nilai $Q_n$:
$$Q_n = \sum_{i=1}^{5} (F_i \times S_i) = (F_{SS} \times 5) + (F_S \times 4) + (F_R \times 3) + (F_{TS} \times 2) + (F_{STS} \times 1)$$

| No | Kode | Pertanyaan Pengujian | SS (5) | S (4) | R (3) | TS (2) | STS (1) | Skor $Q_n$ |
|:--:|:---:|:---|:---:|:---:|:---:|:---:|:---:|:---:|
| 1 | **NF01** | Apakah antarmuka sistem terasa sederhana, konsisten, dan mudah dipahami untuk operasional sehari-hari? | 4 | 0 | 0 | 0 | 0 | **20** |
| 2 | **NF02** | Apakah sistem memberikan respon yang cepat saat melakukan proses login, input transaksi, dan cari barang? | 4 | 0 | 0 | 0 | 0 | **20** |
| 3 | **NF07** | Apakah performa sistem tetap stabil dan tidak menurun meskipun data barang dan transaksi bertambah? | 4 | 0 | 0 | 0 | 0 | **20** |
| 4 | **NF03** | Apakah sistem berjalan dengan stabil dan jarang mengalami kesalahan (*error*) saat digunakan? | 3 | 1 | 0 | 0 | 0 | **19** |
| 5 | **NF04** | Apakah sistem tetap dapat diakses dan digunakan mencatat transaksi saat tanpa koneksi internet? | 3 | 0 | 1 | 0 | 0 | **18** |
| 6 | **NF06** | Apakah data transaksi dan stok tersimpan konsisten tanpa duplikasi saat sinkronisasi offline ke online? | 3 | 1 | 0 | 0 | 0 | **19** |
| 7 | **NF05** | Apakah sistem berfungsi normal saat diakses melalui berbagai perangkat (*desktop/mobile*) & *browser*? | 4 | 0 | 0 | 0 | 0 | **20** |
| 8 | **NF08** | Apakah struktur informasi dan manajemen data memudahkan pemeliharaan maupun pengembangan fitur? | 4 | 0 | 0 | 0 | 0 | **20** |
| **Total** | | | **29** | **2** | **1** | **0** | **0** | **156** |
| **Rata-rata** | | | **3.63** | **0.25** | **0.13** | **0.00** | **0.00** | **19.50** |

---

### C. Tabel Interpretasi Persentase Kelayakan per Pertanyaan

Rumus persentase indeks kelayakan ($P$):
$$P = \frac{Q_n}{N \times 5} \times 100\% = \frac{Q_n}{4 \times 5} \times 100\% = \frac{Q_n}{20} \times 100\%$$

Kriteria interpretasi skor (Tabel 3.7 Skripsi):
- **81% – 100%**: Sangat Layak
- **61% – 80%**: Layak
- **41% – 60%**: Cukup Layak
- **21% – 40%**: Tidak Layak
- **0% – 20%**: Sangat Tidak Layak

| No | Kode NF | Total $Q_n$ | Perhitungan Persentase | Persentase ($P$) | Kategori Kelayakan |
|:--:|:---:|:---:|:---:|:---:|:---:|
| 1 | **NF01** | 20 | $(20 / 20) \times 100\%$ | **100.0%** | Sangat Layak |
| 2 | **NF02** | 20 | $(20 / 20) \times 100\%$ | **100.0%** | Sangat Layak |
| 3 | **NF07** | 20 | $(20 / 20) \times 100\%$ | **100.0%** | Sangat Layak |
| 4 | **NF03** | 19 | $(19 / 20) \times 100\%$ | **95.0%** | Sangat Layak |
| 5 | **NF04** | 18 | $(18 / 20) \times 100\%$ | **90.0%** | Sangat Layak |
| 6 | **NF06** | 19 | $(19 / 20) \times 100\%$ | **95.0%** | Sangat Layak |
| 7 | **NF05** | 20 | $(20 / 20) \times 100\%$ | **100.0%** | Sangat Layak |
| 8 | **NF08** | 20 | $(20 / 20) \times 100\%$ | **100.0%** | Sangat Layak |
| **Rata-rata** | | **19.50** | $(19.50 / 20) \times 100\%$ | **97.5%** | **Sangat Layak** |

---

### D. Rekapitulasi Hasil UAT per Variabel ISO/IEC 25010

| No | Variabel Kualitas | Butir Pertanyaan | Persentase Butir | Rata-rata Variabel | Kategori Kelayakan |
|:--:|:---|:---:|:---:|:---:|:---:|
| 1 | ***Interaction Capability*** | NF01 | 100.0% | **100.0%** | **Sangat Layak** |
| 2 | ***Performance Efficiency*** | NF02<br>NF07 | 100.0%<br>100.0% | **100.0%** | **Sangat Layak** |
| 3 | ***Reliability*** | NF03<br>NF04<br>NF06 | 95.0%<br>90.0%<br>95.0% | **93.3%** | **Sangat Layak** |
| 4 | ***Compatibility*** | NF05 | 100.0% | **100.0%** | **Sangat Layak** |
| 5 | ***Maintainability*** | NF08 | 100.0% | **100.0%** | **Sangat Layak** |
| **Rata-rata Keseluruhan** | *(5 Variabel ISO/IEC 25010)* | | | **98.7%** | **Sangat Layak** |

---

## 4. Kesimpulan Evaluasi Pengujian

1. **Keberhasilan Fungsional (Black Box):** Efektivitas mencapai **100%**, seluruh fitur utama (autentikasi login, transaksi kasir, pemindaian barcode/kamera, pencatatan restock barang, rekapitulasi laporan, dan sinkronisasi offline PWA) beroperasi valid dan sesuai harapan.
2. **Penerimaan Pengguna (UAT):** Memperoleh indeks rata-rata **98.7%** per variabel (dan **97.5%** per butir), yang berada pada predikat **Sangat Layak**.
3. **Catatan Lapangan:** Nilai pada variabel *Reliability* (93.3%) mencerminkan kehati-hatian pihak kasir saat pertama kali menguji transaksi luring tanpa internet (*offline* mode di IndexedDB). Setelah pembuktian bahwa data otomatis tersinkronisasi ke basis data MySQL saat internet terhubung kembali tanpa duplikasi, seluruh pengguna menyatakan kepuasan tinggi terhadap kinerja sistem.
