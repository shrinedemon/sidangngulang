---
name: thesis_guidelines
description: Panduan penulisan akademik, tipografi Times New Roman 11pt, font kode Courier New 10pt, format sitasi IEEE kotak-kotak [1], penghapusan tanda kurung dan bold tidak perlu, perapian tabel bebas overflow, eliminasi AI slop, dan catatan akhir respons.
---

# Panduan Penulisan & Format Dokumen Tugas Akhir ITERA

Aturan ini berlaku mutlak saat menyusun, merevisi, dan merapikan dokumen LaTeX Tugas Akhir di repositori ini:

## 1. Catatan Wajib di Akhir Respons (Post-Response Notes)
- Setiap kali menyelesaikan perintah atau prompt, asisten **wajib memberikan catatan ringkas dan komprehensif di akhir respons**.
- Catatan mencakup: rincian berkas yang diubah, nomor halaman PDF yang terdampak, serta status kompilasi dokumen.

## 2. Penebalan Teks (Bold) Mutlak Hanya untuk Bab dan Sub-Bab
- **Dilarang keras menebalkan teks (`\textbf{...}`) di dalam kalimat paragraf isi narasi**.
- Penebalan teks (*bold*) **hanya khusus dan eksklusif** diperbolehkan untuk:
  - Judul Bab (`\chapter`), Sub-bab (`\section`), dan Sub-sub-bab (`\subsection`, `\subsubsection`).
  - Penomoran modul struktural utama (misalnya: `\noindent \textbf{1. Judul Modul}`).
  - Label kepala judul tabel dan gambar pada *caption* resmi.
- Seluruh teks paragraf isi, istilah teknis, kesimpulan, dan evaluasi wajib menggunakan bobot teks normal reguler (tidak ditebalkan).

## 3. Eliminasi Tanda Kurung `( )` yang Tidak Perlu
- Hindari penggunaan tanda kurung `( )` yang berlebihan dan tidak esensial di tengah kalimat naratif.
- Jangan menyelipkan singkatan atau istilah terjemahan berulang kali di dalam kurung jika sudah diperkenalkan sebelumnya.
- Rangkai kalimat secara alami dan mengalir dalam prosa akademik langsung tanpa menyela alur membaca dengan tanda kurung tambahan yang tidak dibutuhkan.

## 4. Standar Format Sitasi IEEE Kotak-Kotak (`[1]`, `[2]`)
- Sitasi pustaka rujukan **wajib menggunakan format IEEE numerik di dalam tanda kurung siku/kotak (`[1]`, `[2]`, `[1]--[3]`)**, bukan format nama-tahun `(Penulis, Tahun)`.
- Konfigurasi pada berkas `config/config.sty` menggunakan paket `biblatex` dengan opsi `style=ieee`:
  `\usepackage[backend=bibtex,style=ieee]{biblatex}`.
- Setiap kali kompilasi dilakukan setelah perubahan sitasi, perintah `bibtex thesis` wajib dijalankan di samping `pdflatex` agar nomor indeks referensi selalu terhubung sempurna dan tidak menampilkan tanda tanya `[?]`.

## 5. Tipografi Dokumen Utama (Times New Roman 11pt)
- Seluruh isi dokumen utama wajib menggunakan tipografi **Times New Roman ukuran 11pt** sesuai format template perpustakaan ITERA.
- Konfigurasi pada dokumen induk (`thesis.tex`):
  `\documentclass[11pt,article]{report}` dipadukan dengan paket `newtxtext` dan `newtxmath`.

## 6. Tipografi Blok Kode Program (Courier New 10pt)
- Seluruh blok cuplikan kode sumber (`listings` / `lstlisting`) wajib menggunakan font keluarga typewriter **Courier New** dengan ukuran **10pt**.
- Konfigurasi pada `config/config.sty`:
  - Paket font: `\usepackage{courier}` (atau `\renewcommand{\ttdefault}{pcr}`).
  - Opsi `basicstyle` pada `\lstset`: `\fontsize{10pt}{12pt}\selectfont\ttfamily`.

## 7. Penataan Tabel Bebas Margin Overflow (Zero Overflow)
- Seluruh tabel dari bab awal hingga akhir tidak boleh ada teks yang terpotong atau keluar menabrak batas margin kertas (*overfull \hbox*).
- Menyesuaikan proporsi kolom dengan lebar efektif kertas UNESCO (lebar teks ~110 mm) menggunakan lingkungan `tabularx` dengan kolom `X`, atau penentuan lebar spesifik kolom paragraf `p{...}` berkolaborasikan `\begingroup \footnotesize \setlength{\tabcolsep}{...}`.
- Jika tabel sangat panjang, gunakan lingkungan `longtable` dengan pembagian kolom yang proporsional dan selalu tutup dengan `\endgroup`.

## 8. Eliminasi "AI Slop" & Gaya Bahasa Akademik Murni
- Dilarang keras menggunakan format daftar butir peluru khas AI (`-` atau `*`) dan hiperbola dramatis di dalam narasi tesis.
- Teks deskripsi dan pembahasan harus disajikan dalam bentuk paragraf akademik utuh, formal, mengalir, dan objektif.

## 9. Fokus LaTeX Murni & Konfirmasi Sebelum Perubahan Besar
- Seluruh pemrosesan dokumen dikerjakan murni melalui kompilator LaTeX (`pdflatex` dan `bibtex`) tanpa dependensi skrip eksternal yang tidak diperlukan.
- Perapian dilakukan konsisten dari halaman depan hingga lampiran.
- Apabila terdapat kebutuhan modifikasi yang berpotensi mengubah struktur konten secara signifikan atau terdapat ambiguitas, **tanyakan dan konfirmasikan terlebih dahulu kepada pengguna** sebelum mengeksekusi perubahan.
