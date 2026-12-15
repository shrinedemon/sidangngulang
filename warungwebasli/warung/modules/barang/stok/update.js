/**
 * update.js - Stock Update Module Controller
 * SMANDAMART POS & Warung Management
 * Standar: Vanilla JavaScript ES6+ (No jQuery, Fetch API, Event Delegation)
 */

'use strict';

class StokUpdateApp {
    constructor() {
        this.selectedBarang = null;
        this.isSubmitting = false;
        this.searchTimeout = null;
        this.notificationTimeout = null;

        this.dom = {};
        this.init();
    }

    /**
     * Inisialisasi referensi DOM dan binding event
     */
    init() {
        this.cacheDOM();
        this.bindEvents();
        this.focusSearch();
    }

    /**
     * Simpan referensi elemen DOM yang sering digunakan
     */
    cacheDOM() {
        this.dom = {
            searchContainer: document.querySelector('.search-container'),
            searchInput: document.getElementById('barang_search'),
            searchClear: document.getElementById('searchClear'),
            searchResults: document.getElementById('searchResults'),
            resultsList: document.getElementById('resultsList'),

            selectedProduct: document.getElementById('selectedProduct'),
            selectedName: document.getElementById('selectedName'),
            selectedCode: document.getElementById('selectedCode'),
            selectedStock: document.getElementById('selectedStock'),
            removeSelectedBtn: document.getElementById('removeSelectedBtn'),

            stokForm: document.getElementById('stokForm'),
            csrfToken: document.getElementById('csrf_token'),
            idBarang: document.getElementById('id_barang'),
            jenisPenyesuaian: document.getElementById('jenis_penyesuaian'),
            stokSistem: document.getElementById('stok_sistem'),
            stokBaru: document.getElementById('stok_baru'),
            keterangan: document.getElementById('keterangan'),
            submitBtn: document.getElementById('submitBtn'),

            previewSebelum: document.getElementById('previewSebelum'),
            previewSesudah: document.getElementById('previewSesudah'),
            previewSelisih: document.getElementById('previewSelisih'),
            previewWarning: document.getElementById('previewWarning'),
            warningText: document.getElementById('warningText'),

            loadingOverlay: document.getElementById('loadingOverlay'),
            notification: document.getElementById('notification'),
            notificationText: document.getElementById('notificationText')
        };
    }

    /**
     * Daftarkan seluruh event listener
     */
    bindEvents() {
        // 1. Pencarian barang dengan debouncing
        this.dom.searchInput.addEventListener('input', (e) => this.handleSearchInput(e));
        this.dom.searchClear.addEventListener('click', () => this.clearSearch());

        // 2. Event delegation untuk hasil pencarian
        this.dom.resultsList.addEventListener('click', (e) => {
            const itemElement = e.target.closest('.result-item');
            if (itemElement) {
                const itemData = {
                    id_barang: itemElement.dataset.id,
                    kode_barang: itemElement.dataset.kode,
                    nama_barang: itemElement.dataset.nama,
                    stok: parseInt(itemElement.dataset.stok, 10) || 0
                };
                this.selectBarang(itemData);
            }
        });

        // 3. Tombol hapus pilihan barang
        if (this.dom.removeSelectedBtn) {
            this.dom.removeSelectedBtn.addEventListener('click', () => this.clearSelection());
        }

        // 4. Tombol Penyesuaian Cepat (Quick adjust +/-)
        document.addEventListener('click', (e) => {
            const quickBtn = e.target.closest('.quick-btn');
            if (quickBtn) {
                this.handleQuickAdjust(quickBtn);
            }
        });

        // 5. Input formulir & perhitungan kalkulasi real-time
        this.dom.stokBaru.addEventListener('input', () => this.updatePreview());
        this.dom.jenisPenyesuaian.addEventListener('change', () => this.validateForm());
        this.dom.keterangan.addEventListener('input', () => this.validateForm());

        // 6. Submit formulir penyesuaian stok
        this.dom.stokForm.addEventListener('submit', (e) => this.handleSubmit(e));

        // 7. Tutup hasil pencarian jika klik di luar container
        document.addEventListener('click', (e) => {
            if (!this.dom.searchContainer.contains(e.target)) {
                this.hideResults();
            }
        });

        // 8. Tutup hasil pencarian jika tekan tombol Escape
        document.addEventListener('keydown', (e) => {
            if (e.key === 'Escape') {
                this.hideResults();
            }
        });
    }

    /**
     * Handler input pencarian barang
     */
    handleSearchInput(e) {
        const term = e.target.value.trim();

        if (term.length > 0) {
            this.dom.searchClear.style.display = 'flex';
        } else {
            this.dom.searchClear.style.display = 'none';
            this.hideResults();
            return;
        }

        clearTimeout(this.searchTimeout);

        if (term.length < 2) {
            this.hideResults();
            return;
        }

        // Tampilkan indikator mencari
        this.dom.resultsList.innerHTML = '<div class="p-3 text-center text-muted"><i class="bi bi-hourglass-split me-1"></i> Mencari barang...</div>';
        this.showResults();

        // Debounce 300ms untuk efisiensi request ke server
        this.searchTimeout = setTimeout(() => {
            this.searchBarang(term);
        }, 300);
    }

    /**
     * Reset input pencarian
     */
    clearSearch() {
        this.dom.searchInput.value = '';
        this.dom.searchClear.style.display = 'none';
        this.hideResults();
        this.dom.searchInput.focus();
    }

    /**
     * Request pencarian barang via Fetch API
     */
    async searchBarang(term) {
        try {
            const formData = new FormData();
            formData.append('action', 'search_barang');
            formData.append('search', term);

            const response = await fetch('ajax_update.php', {
                method: 'POST',
                body: formData
            });

            if (!response.ok) {
                throw new Error(`HTTP error! status: ${response.status}`);
            }

            const result = await response.json();

            if (result.success) {
                if (Array.isArray(result.data) && result.data.length > 0) {
                    this.displayResults(result.data);
                } else {
                    this.displayNoResults(term);
                }
            } else {
                this.showNotification(result.message || 'Gagal mencari barang', 'error');
                this.displayNoResults(term);
            }
        } catch (error) {
            console.error('Fetch error saat mencari barang:', error);
            this.showNotification('Gagal terhubung ke server', 'error');
            this.displayNoResults(term);
        }
    }

    /**
     * Render daftar hasil pencarian ke DOM
     */
    displayResults(items) {
        this.dom.resultsList.innerHTML = '';

        items.forEach((item) => {
            const itemElement = document.createElement('div');
            itemElement.className = 'result-item';
            itemElement.dataset.id = item.id_barang;
            itemElement.dataset.kode = item.kode_barang;
            itemElement.dataset.nama = item.nama_barang;
            itemElement.dataset.stok = item.stok;

            itemElement.innerHTML = `
                <span class="result-code">${this.escapeHtml(item.kode_barang)}</span>
                <span class="result-name">${this.escapeHtml(item.nama_barang)}</span>
                <span class="result-stock">Stok saat ini: <strong>${this.formatNumber(item.stok)}</strong></span>
            `;

            this.dom.resultsList.appendChild(itemElement);
        });

        this.showResults();
    }

    /**
     * Tampilan ketika barang tidak ditemukan
     */
    displayNoResults(term) {
        this.dom.resultsList.innerHTML = `
            <div class="p-4 text-center text-muted">
                <i class="bi bi-search display-6 text-muted mb-2 d-block"></i>
                <div class="fw-semibold">Tidak ada barang untuk "${this.escapeHtml(term)}"</div>
                <small>Coba gunakan kata kunci nama atau kode barang lainnya</small>
            </div>
        `;
        this.showResults();
    }

    /**
     * Pilih barang dari hasil pencarian
     */
    selectBarang(barang) {
        this.selectedBarang = barang;

        // Isi form fields
        this.dom.idBarang.value = barang.id_barang;
        this.dom.stokSistem.value = this.formatNumber(barang.stok);
        this.dom.stokBaru.value = barang.stok;

        // Tampilkan info produk terpilih
        this.dom.selectedName.textContent = barang.nama_barang;
        if (this.dom.selectedCode) {
            this.dom.selectedCode.textContent = barang.kode_barang;
        }
        this.dom.selectedStock.textContent = this.formatNumber(barang.stok);
        this.dom.selectedProduct.style.display = 'block';

        // Sembunyikan hasil pencarian dan bersihkan input pencarian
        this.hideResults();
        this.dom.searchInput.value = '';
        this.dom.searchClear.style.display = 'none';

        // Fokus ke input stok baru dan update preview
        this.focusStokInput();
        this.updatePreview();

        this.showNotification(`Barang ${barang.kode_barang} berhasil dipilih`, 'success');
    }

    /**
     * Hapus pilihan barang saat ini
     */
    clearSelection() {
        this.selectedBarang = null;
        this.dom.idBarang.value = '';
        this.dom.stokSistem.value = '';
        this.dom.stokBaru.value = '';

        this.dom.selectedProduct.style.display = 'none';
        this.resetPreview();
        this.validateForm();
        this.focusSearch();

        this.showNotification('Pilihan barang dibatalkan', 'info');
    }

    /**
     * Tombol shortcut penyesuaian cepat (+1, -1, +5, -5, +10, -10)
     */
    handleQuickAdjust(button) {
        if (!this.selectedBarang) {
            this.showNotification('Silakan cari dan pilih barang terlebih dahulu!', 'warning');
            this.focusSearch();
            return;
        }

        const adjust = parseInt(button.dataset.adjust, 10) || 0;
        const current = parseInt(this.dom.stokBaru.value, 10) || 0;
        const newVal = Math.max(0, current + adjust);

        this.dom.stokBaru.value = newVal;

        // Visual feedback tombol
        button.classList.add('pulse');
        setTimeout(() => button.classList.remove('pulse'), 200);

        this.updatePreview();
    }

    /**
     * Update perhitungan kalkulator selisih stok secara real-time
     */
    updatePreview() {
        if (!this.selectedBarang) {
            this.resetPreview();
            return;
        }

        const stokSistem = parseInt(this.selectedBarang.stok, 10) || 0;
        const stokBaru = parseInt(this.dom.stokBaru.value, 10) || 0;
        const selisih = stokBaru - stokSistem;

        this.dom.previewSebelum.textContent = this.formatNumber(stokSistem);
        this.dom.previewSesudah.textContent = this.formatNumber(stokBaru);

        // Format angka selisih dengan tanda + atau -
        const selisihText = (selisih > 0 ? '+' : '') + this.formatNumber(selisih);
        this.dom.previewSelisih.textContent = selisihText;

        // Styling warna selisih
        this.dom.previewSelisih.classList.remove('text-success', 'text-danger', 'text-secondary');
        if (selisih > 0) {
            this.dom.previewSelisih.classList.add('text-success');
        } else if (selisih < 0) {
            this.dom.previewSelisih.classList.add('text-danger');
        } else {
            this.dom.previewSelisih.classList.add('text-secondary');
        }

        // Peringatan perubahan stok ekstrem
        this.showWarnings(selisih, stokBaru);

        // Validasi formulir
        this.validateForm();
    }

    /**
     * Tampilkan peringatan jika selisih penyesuaian sangat besar
     */
    showWarnings(selisih, stokBaru) {
        if (stokBaru < 0) {
            this.dom.warningText.textContent = 'Stok tidak boleh bernilai negatif!';
            this.dom.previewWarning.style.display = 'flex';
        } else if (selisih > 100) {
            this.dom.warningText.textContent = 'Penambahan stok sangat besar (> 100 pcs)! Pastikan perhitungan fisik telah sesuai.';
            this.dom.previewWarning.style.display = 'flex';
        } else if (selisih < -50) {
            this.dom.warningText.textContent = 'Pengurangan stok signifikan (< -50 pcs)! Pastikan alasan penyesuaian tercatat jelas.';
            this.dom.previewWarning.style.display = 'flex';
        } else {
            this.dom.previewWarning.style.display = 'none';
        }
    }

    /**
     * Reset tampilan preview
     */
    resetPreview() {
        this.dom.previewSebelum.textContent = '0';
        this.dom.previewSesudah.textContent = '0';
        this.dom.previewSelisih.textContent = '0';
        this.dom.previewSelisih.classList.remove('text-success', 'text-danger');
        this.dom.previewSelisih.classList.add('text-secondary');
        this.dom.previewWarning.style.display = 'none';
    }

    /**
     * Validasi kelengkapan formulir sebelum submit
     */
    validateForm() {
        const errors = [];

        if (!this.selectedBarang) {
            errors.push('Pilih barang terlebih dahulu');
        }

        const stokBaruVal = this.dom.stokBaru.value.trim();
        const stokBaru = parseInt(stokBaruVal, 10);
        if (stokBaruVal === '' || isNaN(stokBaru) || stokBaru < 0) {
            errors.push('Nilai stok baru tidak boleh negatif');
        }

        const jenis = this.dom.jenisPenyesuaian.value;
        if (!jenis) {
            errors.push('Pilih jenis penyesuaian');
        }

        const keterangan = this.dom.keterangan.value.trim();
        if (keterangan.length < 5) {
            errors.push('Keterangan minimal 5 karakter');
        }

        const isValid = errors.length === 0;
        this.dom.submitBtn.disabled = !isValid;

        return errors;
    }

    /**
     * Handler submit formulir penyesuaian stok
     */
    async handleSubmit(e) {
        e.preventDefault();

        if (this.isSubmitting) {
            return;
        }

        const errors = this.validateForm();
        if (errors.length > 0) {
            this.showNotification(errors.join('<br>'), 'error');
            return;
        }

        const confirmed = window.confirm(
            `Simpan penyesuaian stok untuk "${this.selectedBarang.nama_barang}"?\n` +
            `Stok Sistem: ${this.selectedBarang.stok} → Stok Baru: ${this.dom.stokBaru.value}`
        );

        if (!confirmed) {
            return;
        }

        await this.submitForm();
    }

    /**
     * Eksekusi kirim data ke server via Fetch API
     */
    async submitForm() {
        this.isSubmitting = true;
        this.showLoading(true);

        try {
            const formData = new FormData();
            formData.append('action', 'update_stok');
            formData.append('csrf_token', this.dom.csrfToken.value);
            formData.append('id_barang', this.selectedBarang.id_barang);
            formData.append('stok_baru', this.dom.stokBaru.value);
            formData.append('jenis_penyesuaian', this.dom.jenisPenyesuaian.value);
            formData.append('keterangan', this.dom.keterangan.value.trim());

            const response = await fetch('ajax_update.php', {
                method: 'POST',
                body: formData
            });

            if (!response.ok) {
                throw new Error(`HTTP error! status: ${response.status}`);
            }

            const result = await response.json();

            if (result.success) {
                this.showNotification(result.message, 'success');
                this.resetForm();
            } else {
                throw new Error(result.message || 'Gagal menyimpan penyesuaian stok');
            }
        } catch (error) {
            console.error('Submit stock update error:', error);
            this.showNotification(error.message, 'error');
        } finally {
            this.isSubmitting = false;
            this.showLoading(false);
        }
    }

    /**
     * Reset formulir setelah transaksi berhasil disimpan
     */
    resetForm() {
        this.clearSelection();
        this.dom.jenisPenyesuaian.value = '';
        this.dom.keterangan.value = '';
        this.resetPreview();
        this.focusSearch();
    }

    /**
     * Tampilkan Toast Notification kustom
     */
    showNotification(message, type = 'success') {
        clearTimeout(this.notificationTimeout);

        let icon = 'bi-check-circle-fill';
        switch (type) {
            case 'error':
                icon = 'bi-exclamation-circle-fill';
                break;
            case 'warning':
                icon = 'bi-exclamation-triangle-fill';
                break;
            case 'info':
                icon = 'bi-info-circle-fill';
                break;
        }

        const iconElement = this.dom.notification.querySelector('i');
        if (iconElement) {
            iconElement.className = `bi ${icon}`;
        }

        this.dom.notificationText.innerHTML = message;

        // Atur class warna dan animasi
        this.dom.notification.className = 'app-notification';
        this.dom.notification.classList.add(type);
        this.dom.notification.style.display = 'block';

        // Trigger reflow untuk animasi class .show
        void this.dom.notification.offsetWidth;
        this.dom.notification.classList.add('show');

        // Otomatis tutup setelah 4.5 detik
        this.notificationTimeout = setTimeout(() => {
            this.dom.notification.classList.remove('show');
            setTimeout(() => {
                if (!this.dom.notification.classList.contains('show')) {
                    this.dom.notification.style.display = 'none';
                }
            }, 400);
        }, 4500);
    }

    /**
     * Kendali loading overlay
     */
    showLoading(show = true) {
        if (this.dom.loadingOverlay) {
            this.dom.loadingOverlay.style.display = show ? 'flex' : 'none';
        }
    }

    showResults() {
        if (this.dom.searchResults) {
            this.dom.searchResults.style.display = 'block';
        }
    }

    hideResults() {
        if (this.dom.searchResults) {
            this.dom.searchResults.style.display = 'none';
        }
    }

    focusSearch() {
        setTimeout(() => {
            if (this.dom.searchInput) {
                this.dom.searchInput.focus();
            }
        }, 300);
    }

    focusStokInput() {
        setTimeout(() => {
            if (this.dom.stokBaru) {
                this.dom.stokBaru.focus();
                this.dom.stokBaru.select();
            }
        }, 200);
    }

    formatNumber(num) {
        return new Intl.NumberFormat('id-ID').format(num);
    }

    escapeHtml(text) {
        const div = document.createElement('div');
        div.textContent = text ?? '';
        return div.innerHTML;
    }
}

// Inisialisasi aplikasi saat dokumen HTML selesai dimuat
document.addEventListener('DOMContentLoaded', () => {
    window.stokApp = new StokUpdateApp();
});