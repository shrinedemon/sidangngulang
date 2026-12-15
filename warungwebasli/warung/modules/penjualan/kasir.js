// file: modules/penjualan/kasir.js
// Pure SQL Server-Side Architecture (No Client-Side Offline Transaction Queue)

let cart = [];
let barangData = window.barangData || {};

console.log('Kasir.js loaded (Pure SQL) - Barang data:', Object.keys(barangData).length, 'items');

// AJAX REQUEST FUNCTION (Pure SQL Server-Side)
function ajaxRequest(action, data = {}) {
    return $.ajax({
        url: 'ajax_kasir.php',
        type: 'POST',
        data: { ...data, action: action },
        dataType: 'json',
        timeout: 10000
    }).fail(function (xhr, status, error) {
        console.error('AJAX Error:', status, error);
    });
}

// FUNCTION: LOAD TOTAL PENJUALAN HARI INI
function loadTotalHariIni() {
    if (!navigator.onLine) return;

    ajaxRequest('get_total_hari_ini')
        .done(function (response) {
            if (response && response.success) {
                const totalTransaksi = response.total_transaksi;
                const totalPenjualan = response.total_penjualan;

                document.getElementById('totalTransaksiHariIni').textContent = totalTransaksi;
                document.getElementById('totalPenjualanHariIni').textContent = totalPenjualan.toLocaleString('id-ID');
            }
        })
        .fail(function (error) {
            console.error('Gagal load total hari ini:', error);
        });
}

// FUNCTION: REFRESH TOTAL SETELAH TRANSAKSI
function refreshTotalHariIni() {
    setTimeout(() => {
        loadTotalHariIni();
    }, 2000);
}

// LOAD KERANJANG DARI SESSION PELADEN
function loadKeranjang() {
    if (!navigator.onLine) return;

    ajaxRequest('get_keranjang')
        .done(function (response) {
            if (response && response.success) {
                if (Array.isArray(response.keranjang)) {
                    cart = response.keranjang;
                } else if (typeof response.keranjang === 'object' && response.keranjang !== null) {
                    cart = Object.values(response.keranjang);
                } else {
                    cart = [];
                }
                updateCartDisplay();
            }
        })
        .fail(function (error) {
            console.error('Failed to load cart:', error);
        });
}

// FUNCTION ADD TO CART DENGAN PENJAGA FAIL-CLOSED PURE SQL
function addToCartAndClose(id, kode, nama, harga, stok, is_titipan = 0) {
    if (!navigator.onLine) {
        alert('Koneksi jaringan ke peladen terputus. Transaksi membutuhkan koneksi aktif demi integritas Pure SQL.');
        return;
    }

    ajaxRequest('tambah_keranjang', { id_barang: id, qty: 1 })
        .done(function (response) {
            if (response.success) {
                playBeep();
                loadKeranjang();
                document.getElementById('searchBarang').value = '';
                document.getElementById('searchResults').style.display = 'none';
                document.getElementById('searchBarang').focus();
            } else {
                alert(response.message || 'Gagal menambahkan barang!');
            }
        })
        .fail(function () {
            alert('Gagal terhubung ke peladen SQL! Pastikan jaringan aktif lalu coba lagi.');
        });
}

// FUNCTION ADD TO CART BIASA
function addToCart(id, kode, nama, harga, stok, is_titipan = 0) {
    addToCartAndClose(id, kode, nama, harga, stok, is_titipan);
}

// FUNCTION PLAY BEEP
function playBeep() {
    const beepSound = document.getElementById('beepSound');
    if (beepSound) {
        beepSound.play().catch(e => console.log('Audio play failed:', e));
    }
}

// FUNCTION REMOVE FROM CART
function removeFromCart(id) {
    if (!navigator.onLine) {
        alert('Koneksi jaringan ke peladen terputus. Penghapusan item membutuhkan koneksi aktif demi integritas Pure SQL.');
        return;
    }

    if (!confirm('Hapus barang dari keranjang?')) return;

    ajaxRequest('hapus_keranjang', { id_barang: id })
        .done(function (response) {
            if (response.success) {
                loadKeranjang();
            } else {
                alert(response.message || 'Gagal menghapus barang!');
            }
        })
        .fail(function () {
            alert('Gagal terhubung ke peladen SQL! Pastikan jaringan aktif lalu coba lagi.');
        });
}

// FUNCTION UPDATE QTY
function updateQty(id, newQty) {
    if (!navigator.onLine) {
        alert('Koneksi jaringan ke peladen terputus. Perubahan kuantitas membutuhkan koneksi aktif demi integritas Pure SQL.');
        updateCartDisplay();
        return;
    }

    if (newQty <= 0) {
        removeFromCart(id);
        return;
    }

    ajaxRequest('update_keranjang', { id_barang: id, qty: newQty })
        .done(function (response) {
            if (response.success) {
                loadKeranjang();
            } else {
                alert(response.message || 'Gagal update quantity!');
                loadKeranjang();
            }
        })
        .fail(function () {
            alert('Gagal terhubung ke peladen SQL! Pastikan jaringan aktif lalu coba lagi.');
            updateCartDisplay();
        });
}

// FUNCTION AUTO SCROLL KE ITEM TERAKHIR
function autoScrollToLastItem() {
    setTimeout(() => {
        const cartItems = document.getElementById('cartItems');
        if (!cartItems) return;
        const cartItemElements = cartItems.querySelectorAll('.cart-item');

        if (cartItemElements.length > 2) {
            const lastItem = cartItemElements[cartItemElements.length - 1];
            if (lastItem) {
                lastItem.scrollIntoView({
                    behavior: 'smooth',
                    block: 'nearest',
                    inline: 'start'
                });
            }
        }
    }, 100);
}

// FUNCTION UPDATE CART DISPLAY
function updateCartDisplay() {
    const cartItems = document.getElementById('cartItems');
    const actionPanel = document.getElementById('actionPanel');
    const cartBadge = document.getElementById('cartBadge');
    const totalSection = document.getElementById('totalSection');

    if (cart.length === 0) {
        cartItems.innerHTML = `
            <div class="text-center text-muted py-5">
                <i class="fas fa-shopping-cart fa-3x mb-3"></i>
                <br>Keranjang kosong
            </div>
        `;
        actionPanel.style.display = 'none';
        totalSection.style.display = 'none';
        cartBadge.textContent = '0';
        return;
    }

    let html = '';
    let total = 0;

    cart.forEach(item => {
        const price = item.harga || item.harga_jual || 0;
        const subtotal = price * item.qty;
        total += subtotal;

        html += `
            <div class="cart-item" data-item-id="${item.id}">
                <div class="row align-items-center">
                    <div class="col-5">
                        <strong class="d-block">${item.nama}</strong>
                        ${item.is_titipan == 1 ? '<span class="badge badge-titipan">Titipan</span>' : ''}
                        <small class="text-muted d-block">${item.kode}</small>
                    </div>
                    <div class="col-2 text-center">
                        <span class="badge bg-primary">Rp ${price.toLocaleString('id-ID')}</span>
                    </div>
                    <div class="col-3">
                        <div class="d-flex align-items-center justify-content-center">
                            <button class="btn btn-sm btn-outline-secondary quantity-btn me-1"
                                    onclick="updateQty(${item.id}, ${item.qty - 1})">-</button>
                            <input type="number" class="form-control quantity-input" value="${item.qty}"
                                   onchange="updateQty(${item.id}, parseInt(this.value))" min="1" max="${item.stok}">
                            <button class="btn btn-sm btn-outline-secondary quantity-btn ms-1"
                                    onclick="updateQty(${item.id}, ${item.qty + 1})">+</button>
                        </div>
                    </div>
                    <div class="col-2 text-end">
                        <strong class="text-success d-block">Rp ${subtotal.toLocaleString('id-ID')}</strong>
                        <button class="btn btn-sm btn-outline-danger mt-1" onclick="removeFromCart(${item.id})">
                            <i class="fas fa-trash"></i>
                        </button>
                    </div>
                </div>
            </div>
        `;
    });

    cartItems.innerHTML = html;

    const totalHargaElement = document.getElementById('totalHarga');
    const totalDisplayElement = document.getElementById('totalDisplayMobile');

    if (totalHargaElement) {
        totalHargaElement.textContent = 'Rp ' + total.toLocaleString('id-ID');
    }
    if (totalDisplayElement) {
        totalDisplayElement.textContent = 'Rp ' + total.toLocaleString('id-ID');
    }

    totalSection.style.display = 'block';
    actionPanel.style.display = 'block';
    cartBadge.textContent = cart.length;

    updateKembalian();
    autoScrollToLastItem();
}

// FUNCTION UPDATE KEMBALIAN
function updateKembalian() {
    const totalHarga = cart.reduce((sum, item) => sum + ((item.harga || item.harga_jual || 0) * item.qty), 0);
    const totalBayar = parseFloat(document.getElementById('totalBayar').value) || 0;
    const kembalian = totalBayar - totalHarga;

    document.getElementById('kembalian').textContent = 'Rp ' + (kembalian >= 0 ? kembalian.toLocaleString('id-ID') : '0');

    const prosesBtn = document.getElementById('prosesBtn');
    if (navigator.onLine && totalBayar >= totalHarga && cart.length > 0) {
        prosesBtn.disabled = false;
        prosesBtn.classList.remove('btn-secondary');
        prosesBtn.classList.add('btn-success');
    } else {
        prosesBtn.disabled = true;
        prosesBtn.classList.remove('btn-success');
        prosesBtn.classList.add('btn-secondary');
    }

    const totalDisplayElement = document.getElementById('totalDisplayMobile');
    if (totalDisplayElement) {
        totalDisplayElement.textContent = 'Rp ' + totalHarga.toLocaleString('id-ID');
    }
}

// FUNCTION PROSES PEMBAYARAN (PURE SQL ATOMIC)
function prosesPembayaran() {
    if (!navigator.onLine) {
        alert('Koneksi jaringan ke peladen terputus! Demi integritas data Pure SQL, transaksi tidak diproses saat offline.');
        return;
    }
    if (cart.length === 0) {
        alert('Keranjang kosong!');
        return;
    }

    const totalHarga = cart.reduce((sum, item) => sum + ((item.harga || item.harga_jual || 0) * item.qty), 0);
    const totalBayar = parseFloat(document.getElementById('totalBayar').value);
    const metodeBayar = document.getElementById('metodeBayar').value;

    if (isNaN(totalBayar) || totalBayar < totalHarga) {
        alert('Uang yang dibayar kurang!');
        return;
    }

    if (confirm(`Proses pembayaran sebesar Rp ${totalHarga.toLocaleString('id-ID')}?`)) {
        playBeep();
        ajaxRequest('proses_pembayaran', {
            total_bayar: totalBayar,
            id_metode_bayar: metodeBayar
        })
            .done(function (response) {
                if (response.success) {
                    refreshTotalHariIni();
                    alert('Pembayaran berhasil! No Faktur: ' + response.no_faktur);
                    window.location.href = 'detail.php?id=' + response.id_penjualan;
                } else {
                    alert('Gagal: ' + response.message);
                    loadKeranjang();
                }
            })
            .fail(function () {
                alert('Gagal terhubung ke peladen SQL saat memproses pembayaran! Silakan periksa koneksi lalu coba lagi.');
            });
    }
}

// FUNCTION CLEAR SEARCH
function clearSearch() {
    document.getElementById('searchBarang').value = '';
    document.getElementById('searchResults').style.display = 'none';
    document.getElementById('searchBarang').focus();
}

// AUTOCOMPLETE FUNCTION
function setupSearchHandlers() {
    const searchBarang = document.getElementById('searchBarang');
    const searchResults = document.getElementById('searchResults');

    searchBarang.addEventListener('input', function () {
        const query = this.value.toLowerCase();

        if (query.length < 2) {
            searchResults.style.display = 'none';
            return;
        }

        let html = '';
        let found = false;

        Object.values(barangData).forEach(barang => {
            if (barang.nama.toLowerCase().includes(query) || barang.kode.toLowerCase().includes(query)) {
                html += `
                    <div class="search-item" onclick="addToCartAndClose(${barang.id}, '${barang.kode}', '${barang.nama}', ${barang.harga}, ${barang.stok}, ${barang.is_titipan})">
                        <div class="d-flex justify-content-between align-items-start">
                            <div class="flex-grow-1">
                                <strong>${barang.nama}</strong>
                                ${barang.is_titipan == 1 ? '<span class="badge badge-titipan ms-1">Titipan</span>' : ''}
                                <br>
                                <small class="text-muted">${barang.kode}</small>
                            </div>
                            <div class="text-end ms-2">
                                <div class="fw-bold text-success">Rp ${barang.harga.toLocaleString('id-ID')}</div>
                                <small class="text-muted">Stok: ${barang.stok}</small>
                            </div>
                        </div>
                    </div>
                `;
                found = true;
            }
        });

        if (found) {
            searchResults.innerHTML = html;
            searchResults.style.display = 'block';
        } else {
            searchResults.style.display = 'none';
        }
    });

    // Handle Auto-Enter via Focus Trigger (from HPBarcodeScanner)
    const scanTrigger = document.getElementById('scanCompleteTrigger');
    let scanLock = false;

    if (scanTrigger) {
        scanTrigger.addEventListener('focus', function () {
            if (scanLock) return;
            scanLock = true;
            setTimeout(() => { scanLock = false; }, 2000);

            const searchInput = document.getElementById('searchBarang');
            const query = searchInput.value.trim().toLowerCase();

            if (query) {
                let foundBarang = null;
                Object.values(barangData).forEach(barang => {
                    if (barang.kode.toLowerCase() === query) {
                        foundBarang = barang;
                    }
                });

                if (foundBarang) {
                    addToCartAndClose(foundBarang.id, foundBarang.kode, foundBarang.nama, foundBarang.harga, foundBarang.stok, foundBarang.is_titipan);
                } else {
                    searchInput.focus();
                }
            } else {
                searchInput.focus();
            }
        });
    }

    // Enter key untuk search
    searchBarang.addEventListener('keypress', function (e) {
        if (e.key === 'Enter') {
            e.preventDefault();
            const kode = this.value.trim().toLowerCase();
            if (kode.length === 0) return;

            let foundBarang = null;
            Object.values(barangData).forEach(barang => {
                if (barang.kode.toLowerCase() === kode) {
                    foundBarang = barang;
                }
            });

            if (foundBarang) {
                addToCartAndClose(foundBarang.id, foundBarang.kode, foundBarang.nama, foundBarang.harga, foundBarang.stok, foundBarang.is_titipan);
            } else {
                alert('Barang dengan kode "' + kode + '" tidak ditemukan!');
            }
        }
    });

    // Click outside to close
    document.addEventListener('click', function (e) {
        if (!e.target.closest('.search-container')) {
            searchResults.style.display = 'none';
        }
    });
}

// RESET KERANJANG (untuk debug)
function resetKeranjang() {
    if (!navigator.onLine) {
        alert('Koneksi jaringan ke peladen terputus.');
        return;
    }

    if (confirm('Reset keranjang belanja?')) {
        ajaxRequest('reset_keranjang')
            .done(function (response) {
                if (response.success) {
                    loadKeranjang();
                    alert('Keranjang berhasil direset!');
                }
            });
    }
}

// INITIALIZE APPLICATION (Pure SQL)
function initKasir() {
    console.log('Initializing Kasir Pure SQL - Barang data:', Object.keys(barangData).length, 'items');
    loadKeranjang();
    setupSearchHandlers();
    document.getElementById('searchBarang').focus();
}

// EVENT LISTENERS
document.addEventListener('DOMContentLoaded', function () {
    document.getElementById('totalBayar').addEventListener('input', updateKembalian);
    document.getElementById('prosesBtn').addEventListener('click', prosesPembayaran);

    document.getElementById('totalBayar').addEventListener('keypress', function (e) {
        if (e.key === 'Enter' && !document.getElementById('prosesBtn').disabled) {
            prosesPembayaran();
        }
    });

    window.addEventListener('resize', function () {
        if (window.innerWidth <= 768 && cart.length > 0) {
            setTimeout(autoScrollToLastItem, 50);
        }
    });
});
