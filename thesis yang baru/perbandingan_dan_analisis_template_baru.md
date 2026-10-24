# Catatan Analisis Perbandingan Template Tugas Akhir
**Program Studi Teknik Informatika - Institut Teknologi Sumatera (ITERA)**

- **Tanggal Analisis:** 24 Oktober 2026
- **Objek Analisis:**
  1. **Naskah Berjalan (File yang Sudah Jadi):**  
     `c:\xampp\htdocs\tagithubril\Latex-TA-IF-ITERA-main` (Penulis: Muhammad Daffa Rafif Wibowo / 122140036, Versi 2025.5 + Kustomisasi)
  2. **Template Murni Hasil Download Baru:**  
     `c:\xampp\htdocs\Latex-TA-IF-ITERA-main\Latex-TA-IF-ITERA-main` (Template resmi unduhan GitHub, Versi 2026.1)

---

## 1. Ringkasan Eksekutif (Status Kesesuaian)

| Parameter Evaluasi | Status | Keterangan |
| :--- | :---: | :--- |
| **Standar Format Kertas** | **SESUAI (100%)** | Keduanya menggunakan layout resmi terbaru ITERA: **UNESCO (155 x 230 mm)**, bukan A4 lama. |
| **Cadangan Template Versi A4** | **IDENTIK (100%)** | Subfolder `Template TA 2025 - Versi A4` pada kedua direktori memiliki struktur dan isi berkas yang sama persis. |
| **Kompilasi Dokumen** | **SUKSES** | Naskah berjalan berhasil terkompilasi penuh via `pdflatex` (417 halaman, 13.8 MB) tanpa *fatal error*. |
| **Kualitas Konfigurasi** | **LEBIH UNGGUL** | Naskah berjalan sudah mengintegrasikan berbagai perbaikan teknis (*headheight fix*, `indonesian` babel, font Courier 10pt berwarna, dan filter tanda kutip BibLaTeX). |
| **Perlu Penyesuaian** | **MINOR** | Disarankan memperbarui redaksi kalimat pada `chapters/statement.tex` agar selaras dengan klausul sanksi plagiarisme terbaru 2026.1. |

> **Kesimpulan:** Anda **TIDAK PERLU** memindahkan bab-bab skripsi Anda ke folder template yang baru. Template yang Anda gunakan saat ini sudah valid dan sesuai dengan pedoman perpustakaan ITERA.

---

## 2. Matriks Perbandingan Detail

### A. Berkas Utama: `thesis.tex`

| Elemen Konfigurasi | Template Baru (Versi 2026.1) | Naskah Berjalan (`tagithubril`) | Analisis & Rekomendasi |
| :--- | :--- | :--- | :--- |
| **Versi Dokumen** | `Version 2026.1` (Editor: +Cornelius Linux 2022) | `Version 2025.5` (Editor: Ardoni, Minggus, Alfaina) | Penanda revisi template internal prodi. |
| **Document Class** | `\documentclass[article]{report}` | `\documentclass[11pt,article]{report}` | **Naskah berjalan lebih tepat** karena secara eksplisit mematok ukuran huruf 11pt (standar UNESCO). |
| **Pengaturan Margin (`geometry`)** | `paperwidth=155mm, paperheight=230mm, top=2cm, bottom=2cm, left=2cm, right=2cm, bindingoffset=0.5cm` | Sama persis + tambahan `headheight=14pt` | **Naskah berjalan lebih unggul** karena `headheight=14pt` mengeliminasi pesan peringatan (*warning*) LaTeX. |
| **Import Sitasi (BibLaTeX)** | `\bibliography{references.bib}` | `\addbibresource{references.bib}` | **Naskah berjalan lebih tepat** secara sintaks standar modern paket `biblatex`. |
| **Paket Tambahan** | Standar | `\usepackage{rotating}` | Diperlukan pada naskah berjalan untuk tabel/diagram lebar (posisi *landscape*). |
| **Halaman Awal (*Frontmatter*)** | Semua lembar diaktifkan | `approval`, `statement`, `publication`, `forewords`, `motto` saat ini ditutup komentar (`%`) | Normal untuk tahap bimbingan/draf; wajib diaktifkan kembali saat pencetakan akhir ke perpustakaan. |
| **Daftar Kode Program** | Ditutup komentar (`%`) | Diaktifkan (`\lstlistoflistings`) | Menampilkan indeks kode program di daftar isi laporan. |
| **Catatan Komposisi Pustaka** | Menyertakan aturan rasio referensi pada komentar | Belum ada catatan komentar | **Aturan Baru:** Minimal 30 jurnal internasional (Inggris), 15 jurnal nasional (Indonesia), dan 3 buku referensi resmi. |

---

### B. Berkas Konfigurasi Gaya: `config/config.sty`

| Fitur / Parameter | Template Baru (Versi 2026.1) | Naskah Berjalan (`tagithubril`) | Keunggulan Naskah Berjalan |
| :--- | :--- | :--- | :--- |
| **Dukungan Bahasa (Babel)** | `\usepackage[bahasa]{babel}` | `\usepackage[indonesian]{babel}` | Menggunakan pengenal bahasa baku modern LaTeX (`indonesian`), menghindari *warning deprecated*. |
| **Font Blok Kode (`listings`)** | Font standar monokrom `\scriptsize` | `\usepackage{courier}` + `\fontsize{10pt}{12pt}` | Blok kode program tampil tajam dengan font Courier New 10pt dan *line spacing* yang proporsional. |
| **Pewarnaan Kode Program** | Monokrom (hitam-putih) | Komentar: Hijau, *Keyword*: Biru, *String*: Merah | Kode program pada naskah jauh lebih mudah dibaca oleh penguji/pembimbing. |
| **Filter Kutip Typografis BibLaTeX** | Belum ada | `\DeclareFieldFormat` pada judul dan buku | Mencegah karakter tanda petik berubah menjadi tanda tanya (`?`) saat di-compile dengan `pdflatex`. |
| **Format Bingkai Rumus** | Rumus polos tanpa bingkai, nomor rumus di kanan | Rumus di dalam bingkai kotak `\fbox`, nomor rumus di tengah bawah | Desain bingkai konsisten dan menonjolkan rumus penting. |
| **Penomoran Rumus** | Berdasarkan section: `Rumus X.Y` | Berdasarkan bab: `\renewcommand\theequation{Rumus~\arabic{chapter}.\arabic{equation}}` | Penomoran rumus rapi terikat pada Bab utama. |

---

### C. Berkas Halaman Formal: `chapters/`

#### 1. Halaman Pernyataan Orisinalitas (`chapters/statement.tex`)
* **Naskah Berjalan (Versi Lama):**
  > *"Tugas Akhir dengan judul “...” adalah karya saya sendiri, dan semua sumber baik yang dikutip maupun dirujuk telah saya nyatakan benar..."* (diikuti tabel isian Nama, NIM, Tanda Tangan, Tanggal).
* **Template Baru (Versi 2026.1 - Sesuai Pedoman Resmi Terbaru):**
  > *"Saya yang bertanda tangan di bawah ini*  
  > *Menyatakan bahwa Tugas Akhir dengan judul : “{\thetitle}” adalah benar karya saya sendiri. Seluruh sumber baik yang dikutip maupun dirujuk dalam penulisan tugas akhir ini telah saya cantumkan secara benar sesuai dengan kaidah penulisan ilmiah.*  
  > *Apabila di kemudian hari ditemukan adanya unsur plagiarisme dalam karya ini, maka saya bersedia menerima sanksi sesuai ketentuan yang berlaku di institusi saya.*  
  > *Demikian pernyataan ini saya buat dengan sesungguhnya.*  
  > *Lampung Selatan, \todayIndo"*  
  > *(Tanda tangan, Nama, NIM)*

#### 2. Halaman Persetujuan Publikasi (`chapters/publication.tex`)
* Template baru: `Lampung Selatan, \todayIndo`
* Naskah berjalan: `Dibuat di : Lampung Selatan \ Pada tanggal : \todayIndo` (Perbedaan redaksional minor, keduanya valid).

#### 3. Lembar Pengesahan (`chapters/approval.tex`)
* Naskah berjalan menyesuaikan lebar kolom tanda tangan `0.6\textwidth` (lebih pas dengan margin UNESCO ber-binding offset).

---

## 3. Checklist Tindakan untuk Mahasiswa

- [ ] **Pertahankan Template Utama:** Tetap kerjakan skripsi di `c:\xampp\htdocs\tagithubril\Latex-TA-IF-ITERA-main`.
- [x] **Pembaruan Redaksi Orisinalitas:** **SELESAI (24 Okt 2026).** Redaksi kalimat resmi klausul sanksi plagiarisme ITERA telah disisipkan ke `chapters/statement.tex` dan diaktifkan pada `thesis.tex` (terkompilasi rapi tepat 1 halaman pada halaman `ii`).
- [ ] **Audit Komposisi Daftar Pustaka (Status Riil):**
  - Artikel Bahasa Indonesia: **23 disitasi / target $\ge$ 15** $\rightarrow$ **AMAN (Surplus +8)**
  - Artikel Bahasa Inggris: **9 disitasi / target $\ge$ 30** $\rightarrow$ **KURANG 21 ARTIKEL**
  - Buku / E-Book: **0 buku / target $\ge$ 3** $\rightarrow$ **KURANG 3 BUKU**
- [ ] **Finalisasi Pra-Sidang / Perpustakaan:** Buka tanda komentar (`%`) pada lembar `approval`, `publication`, dan `forewords` di `thesis.tex` sebelum mengekspor draf cetak final.

