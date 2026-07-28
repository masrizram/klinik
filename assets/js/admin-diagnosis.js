// File JS untuk modul admin: diagnosis
// Dipisah dari index.php agar lebih mudah dibaca.
// Menggunakan variabel global CSRF_TOKEN (didefinisikan inline di index.php).

// CSRF Token

// ==========================================
// COLUMN TOGGLE
// ==========================================
document.getElementById('columnToggle').addEventListener('change', function() {
    const val = this.value;
    const cols = document.querySelectorAll('#dataTable thead th, #dataTable tbody td');
    const colIndexes = {
        'essential': [0, 1, 2, 4, 5, 6], // checkbox, tanggal, pasien, diagnosis, status, aksi
        'detailed': [0, 1, 2, 3, 4, 5, 6], // all
        'all': [0, 1, 2, 3, 4, 5, 6]
    };

    const visible = colIndexes[val] || colIndexes['all'];

    document.querySelectorAll('#dataTable tr').forEach(row => {
        row.querySelectorAll('th, td').forEach((cell, idx) => {
            if (visible.includes(idx)) {
                cell.classList.remove('col-hidden');
            } else {
                cell.classList.add('col-hidden');
            }
        });
    });
});

// ==========================================
// PER-PAGE SELECTOR
// ==========================================
function changePerPage(val) {
    const url = new URL(window.location.href);
    url.searchParams.set('per_page', val);
    url.searchParams.set('page', 1);
    window.location.href = url.toString();
}

// ==========================================
// SORTING
// ==========================================
function toggleSort(field) {
    const url = new URL(window.location.href);
    const currentSort = url.searchParams.get('sort') || 'dr.created_at';
    const currentOrder = url.searchParams.get('order') || 'DESC';

    if (currentSort === field) {
        url.searchParams.set('order', currentOrder === 'ASC' ? 'DESC' : 'ASC');
    } else {
        url.searchParams.set('sort', field);
        url.searchParams.set('order', 'ASC');
    }
    url.searchParams.set('page', 1);
    window.location.href = url.toString();
}

// ==========================================
// REAL-TIME SEARCH (debounced)
// ==========================================
let searchTimeout;
document.getElementById('searchInput').addEventListener('input', function() {
    clearTimeout(searchTimeout);
    searchTimeout = setTimeout(() => {
        document.getElementById('filterForm').submit();
    }, 500);
});

// ==========================================
// BULK ACTIONS
// ==========================================
function toggleSelectAll(source) {
    document.querySelectorAll('.row-checkbox').forEach(cb => cb.checked = source.checked);
    updateBulkBar();
}

function updateBulkBar() {
    const checked = document.querySelectorAll('.row-checkbox:checked');
    const bar = document.getElementById('bulkActionsBar');
    const count = document.getElementById('selectedCount');

    if (checked.length > 0) {
        bar.style.display = 'flex';
        count.textContent = checked.length;
    } else {
        bar.style.display = 'none';
        document.getElementById('selectAll').checked = false;
    }
}

function clearSelection() {
    document.querySelectorAll('.row-checkbox').forEach(cb => cb.checked = false);
    updateBulkBar();
}

function executeBulkAction() {
    const action = document.getElementById('bulkActionSelect').value;
    if (!action) {
        Swal.fire('Peringatan', 'Pilih aksi terlebih dahulu', 'warning');
        return;
    }

    const checked = document.querySelectorAll('.row-checkbox:checked');
    const ids = Array.from(checked).map(cb => cb.value);

    if (ids.length === 0) {
        Swal.fire('Peringatan', 'Tidak ada data yang dipilih', 'warning');
        return;
    }

    let confirmText = '';
    let icon = 'question';

    switch(action) {
        case 'approve':
            confirmText = `Setujui ${ids.length} diagnosis?`;
            break;
        case 'reject':
            confirmText = `Tolak ${ids.length} diagnosis?`;
            break;
        case 'delete':
            confirmText = `Hapus ${ids.length} diagnosis? Data yang dihapus tidak dapat dikembalikan!`;
            icon = 'warning';
            break;
    }

    Swal.fire({
        title: 'Konfirmasi',
        text: confirmText,
        icon: icon,
        showCancelButton: true,
        confirmButtonColor: action === 'delete' ? '#ef4444' : '#6366f1',
        cancelButtonColor: '#6b7280',
        confirmButtonText: 'Ya, Lanjutkan!',
        cancelButtonText: 'Batal'
    }).then((result) => {
        if (result.isConfirmed) {
            Swal.fire({
                title: 'Memproses...',
                allowOutsideClick: false,
                didOpen: () => Swal.showLoading()
            });

            fetch('index.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                body: 'ajax_bulk_action=true&bulk_action=' + action + '&ids=' + JSON.stringify(ids) + '&csrf_token=' + CSRF_TOKEN,
                credentials: 'same-origin'
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    Swal.fire({
                        icon: 'success',
                        title: data.message,
                        timer: 2000,
                        showConfirmButton: false
                    }).then(() => location.reload());
                } else {
                    Swal.fire({ icon: 'error', title: data.message || 'Operasi gagal', confirmButtonText: 'OK' });
                }
            })
            .catch(error => {
                Swal.fire({ icon: 'error', title: 'Terjadi kesalahan', text: error.message, confirmButtonText: 'OK' });
            });
        }
    });
}

// ==========================================
// EXPORT CSV
// ==========================================
function exportCSV() {
    const form = document.getElementById('filterForm');
    const search = form.querySelector('[name="search"]').value;
    const status = form.querySelector('[name="status"]').value;
    const disease = form.querySelector('[name="disease"]').value;
    const date_from = form.querySelector('[name="date_from"]').value;
    const date_to = form.querySelector('[name="date_to"]').value;

    const exportForm = document.createElement('form');
    exportForm.method = 'POST';
    exportForm.action = 'index.php';
    exportForm.innerHTML = `
        <input type="hidden" name="ajax_export_csv" value="1">
        <input type="hidden" name="search" value="${search}">
        <input type="hidden" name="status" value="${status}">
        <input type="hidden" name="disease" value="${disease}">
        <input type="hidden" name="date_from" value="${date_from}">
        <input type="hidden" name="date_to" value="${date_to}">
    `;
    document.body.appendChild(exportForm);
    exportForm.submit();
    document.body.removeChild(exportForm);
}

// ==========================================
// TOAST NOTIFICATION
// ==========================================
function showToast(type, message) {
    const existing = document.querySelector('.nexus-toast');
    if (existing) existing.remove();

    const toast = document.createElement('div');
    toast.className = 'nexus-toast nexus-toast-' + type;
    toast.innerHTML = `<i class="fas fa-${type === 'success' ? 'check-circle' : 'info-circle'}"></i> ${message}`;
    document.body.appendChild(toast);

    setTimeout(() => {
        toast.style.opacity = '0';
        toast.style.transform = 'translateX(100%)';
        toast.style.transition = 'all 0.3s ease';
        setTimeout(() => toast.remove(), 300);
    }, 3000);
}

// ==========================================
// DELETE CONFIRMATION
// ==========================================
window.confirmDelete = function(id) {
    Swal.fire({
        title: 'Hapus diagnosis ini?',
        text: "Data yang dihapus tidak dapat dikembalikan!",
        icon: 'warning',
        showCancelButton: true,
        confirmButtonColor: '#ef4444',
        cancelButtonColor: '#6b7280',
        confirmButtonText: 'Ya, Hapus!',
        cancelButtonText: 'Batal'
    }).then((result) => {
        if (result.isConfirmed) {
            Swal.fire({
                title: 'Menghapus...',
                allowOutsideClick: false,
                didOpen: () => Swal.showLoading()
            });

            fetch('index.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                body: 'ajax_delete=true&id=' + id + '&csrf_token=' + CSRF_TOKEN,
                credentials: 'same-origin'
            })
            .then(response => {
                const contentType = response.headers.get('content-type');
                if (contentType && contentType.includes('application/json')) {
                    return response.json();
                } else {
                    return response.text().then(text => {
                        if (response.status === 302 || response.status === 301) {
                            throw new Error('Anda telah logout. Silakan login kembali.');
                        }
                        throw new Error('Terjadi kesalahan. Silakan refresh halaman.');
                    });
                }
            })
            .then(data => {
                if (data.success) {
                    Swal.fire({
                        icon: 'success',
                        title: data.message,
                        timer: 2000,
                        showConfirmButton: false
                    }).then(() => location.reload());
                } else {
                    Swal.fire({ icon: 'error', title: data.message || 'Operasi gagal', confirmButtonText: 'OK' });
                }
            })
            .catch(error => {
                Swal.fire({ icon: 'error', title: 'Terjadi kesalahan', text: error.message || 'Silakan coba lagi', confirmButtonText: 'OK' });
            });
        }
    });
};
