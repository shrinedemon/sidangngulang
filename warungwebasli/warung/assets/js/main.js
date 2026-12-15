// SMANDAMART Main JavaScript
$(document).ready(function() {
    // Auto-dismiss alerts after 5 seconds
    $('.alert').delay(5000).fadeOut('slow');
    
    // Confirm before delete actions
    $('.btn-delete').on('click', function(e) {
        if (!confirm('Apakah Anda yakin ingin menghapus data ini?')) {
            e.preventDefault();
            return false;
        }
    });
    
    // Format Rupiah seperti mobile banking
    $('.format-rupiah').each(function() {
        if ($(this).val() === '' || $(this).val() === '0') {
            $(this).val('Rp 0');
        }
    });
    
    // Numeric only input
    $('.numeric-only').on('keypress', function(e) {
        let charCode = (e.which) ? e.which : e.keyCode;
        if (charCode > 31 && (charCode < 48 || charCode > 57)) {
            e.preventDefault();
            return false;
        }
        return true;
    });
    
    // Auto capitalize
    $('.auto-capitalize').on('blur', function() {
        $(this).val($(this).val().toUpperCase());
    });
    
    // Loading state for buttons
    $('.btn-loading').on('click', function() {
        let btn = $(this);
        btn.prop('disabled', true);
        btn.html('<span class="loading me-2"></span>Loading...');
    });

    // Generate kode barang
    $(document).on('click', '.btn-generate', function() {
        generateKodeBarang();
    });
});

// Format Rupiah seperti mobile banking
function formatRupiahMobile(angka) {
    let number_string = angka.replace(/[^,\d]/g, '').toString();
    
    // Handle empty
    if (!number_string) {
        return 'Rp 0';
    }
    
    // Remove leading zeros except for single zero
    number_string = number_string.replace(/^0+(\d)/, '$1');
    
    let split = number_string.split(',');
    let sisa = split[0].length % 3;
    let rupiah = split[0].substr(0, sisa);
    let ribuan = split[0].substr(sisa).match(/\d{3}/gi);
    
    if (ribuan) {
        let separator = sisa ? '.' : '';
        rupiah += separator + ribuan.join('.');
    }
    
    rupiah = split[1] != undefined ? rupiah + ',' + split[1] : rupiah;
    return 'Rp ' + (rupiah || '0');
}

// Remove format untuk perhitungan
function removeFormatRupiah(rupiah) {
    let numeric = rupiah.replace(/[^\d]/g, '');
    return numeric === '' ? 0 : parseInt(numeric);
}

// Event handler untuk input Rupiah
$(document).on('input', '.format-rupiah', function() {
    let input = $(this);
    let cursorPosition = this.selectionStart;
    let originalValue = input.val();
    
    // Simpan cursor position relative to numbers only
    let numbersBeforeCursor = originalValue.substring(0, cursorPosition).replace(/[^\d]/g, '');
    let numbersCountBeforeCursor = numbersBeforeCursor.length;
    
    // Get current numeric value
    let currentNumeric = removeFormatRupiah(originalValue);
    
    // Handle backspace/delete - jika hasilnya 0, biarkan "Rp 0"
    if (currentNumeric === 0 && originalValue !== 'Rp 0') {
        input.val('Rp 0');
        // Set cursor setelah "Rp "
        setTimeout(() => {
            input[0].setSelectionRange(4, 4);
        }, 0);
        return;
    }
    
    // Format the value
    let formatted = formatRupiahMobile(currentNumeric.toString());
    input.val(formatted);
    
    // Calculate new cursor position
    let newFormatted = formatted;
    let numbersProcessed = 0;
    let newCursorPosition = 0;
    
    // Find the position in new formatted string
    for (let i = 0; i < newFormatted.length && numbersProcessed < numbersCountBeforeCursor; i++) {
        if (newFormatted[i].match(/\d/)) {
            numbersProcessed++;
        }
        newCursorPosition = i + 1;
    }
    
    // Set cursor position
    setTimeout(() => {
        input[0].setSelectionRange(newCursorPosition, newCursorPosition);
    }, 0);
});

// Handle focus - select semua angka (kecuali "Rp ")
$(document).on('focus', '.format-rupiah', function() {
    let input = $(this);
    setTimeout(() => {
        // Select hanya bagian angkanya saja
        let value = input.val();
        if (value === 'Rp 0') {
            input[0].setSelectionRange(4, 4); // cursor setelah Rp 
        } else {
            input[0].setSelectionRange(4, value.length); // select semua angka
        }
    }, 0);
});

// Handle click - prevent selection of "Rp "
$(document).on('click', '.format-rupiah', function() {
    let input = $(this);
    let value = input.val();
    
    // Jika diklik di area "Rp ", pindahkan cursor ke angka
    setTimeout(() => {
        let cursorPos = this.selectionStart;
        if (cursorPos < 4) {
            input[0].setSelectionRange(4, 4);
        }
    }, 0);
});

// Function untuk generate kode barang
function generateKodeBarang() {
    // Format: BR + random 4 digit angka
    let randomNum = Math.floor(1000 + Math.random() * 9000);
    let generatedCode = 'BR' + randomNum;
    $('#kode_barang').val(generatedCode);
    
    // Optional: Beri feedback visual
    let btn = $('#btnGenerate');
    let originalHtml = btn.html();
    btn.html('<i class="bi bi-check"></i> Generated');
    btn.removeClass('btn-outline-primary').addClass('btn-success');
    
    setTimeout(function() {
        btn.html(originalHtml);
        btn.removeClass('btn-success').addClass('btn-outline-primary');
    }, 1500);
}

// Utility function to format number as Rupiah (legacy - for other uses)
function formatRupiah(angka) {
    let number_string = angka.replace(/[^,\d]/g, '').toString();
    let split = number_string.split(',');
    let sisa = split[0].length % 3;
    let rupiah = split[0].substr(0, sisa);
    let ribuan = split[0].substr(sisa).match(/\d{3}/gi);
    
    if (ribuan) {
        let separator = sisa ? '.' : '';
        rupiah += separator + ribuan.join('.');
    }
    
    rupiah = split[1] != undefined ? rupiah + ',' + split[1] : rupiah;
    return 'Rp ' + rupiah;
}

// AJAX helper function
function ajaxRequest(url, data, successCallback, errorCallback) {
    $.ajax({
        url: url,
        type: 'POST',
        data: data,
        dataType: 'json',
        success: function(response) {
            if (successCallback) successCallback(response);
        },
        error: function(xhr, status, error) {
            console.error('AJAX Error:', error);
            if (errorCallback) errorCallback(error);
            else alert('Terjadi kesalahan: ' + error);
        }
    });
}

// Print utility
function printElement(element) {
    let printContent = $(element).clone();
    $('body').append('<div id="print-container">' + printContent.html() + '</div>');
    
    let printWindow = window.open('', '_blank');
    printWindow.document.write(`
        <html>
            <head>
                <title>Print</title>
                <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
                <style>
                    body { padding: 20px; }
                    .no-print { display: none !important; }
                </style>
            </head>
            <body>
                ${$('#print-container').html()}
            </body>
        </html>
    `);
    
    printWindow.document.close();
    printWindow.focus();
    printWindow.print();
    printWindow.close();
    
    $('#print-container').remove();
}

// Date utilities
function formatDate(date) {
    if (!date) return '';
    let d = new Date(date);
    let day = String(d.getDate()).padStart(2, '0');
    let month = String(d.getMonth() + 1).padStart(2, '0');
    let year = d.getFullYear();
    return day + '/' + month + '/' + year;
}

function getToday() {
    let today = new Date();
    let day = String(today.getDate()).padStart(2, '0');
    let month = String(today.getMonth() + 1).padStart(2, '0');
    let year = today.getFullYear();
    return year + '-' + month + '-' + day;
}