// File JS untuk modul admin: queue
// Dipisah dari index.php agar lebih mudah dibaca.
// Menggunakan variabel global CSRF_TOKEN (didefinisikan inline di index.php).

// CSRF Token

// ==========================================
// COLUMN TOGGLE
// ==========================================
document.getElementById('columnToggle').addEventListener('change', function() {
    const val = this.value;
    const colIndexes = {
        'essential': [0, 1, 2, 4, 7], // checkbox, no, nama, status, aksi
        'detailed': [0, 1, 2, 3, 4, 5, 6, 7], // all
        'all': [0, 1, 2, 3, 4, 5, 6, 7]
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
    const currentSort = url.searchParams.get('sort') || 'q.created_at';
    const currentOrder = url.searchParams.get('order') || 'ASC';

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

// Also submit on select change in filter form
document.querySelectorAll('#filterForm select[name="status"], #filterForm select[name="doctor"]').forEach(sel => {
    sel.addEventListener('change', () => document.getElementById('filterForm').submit());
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
        case 'complete':
            confirmText = `Tandai ${ids.length} antrian sebagai selesai?`;
            break;
        case 'cancel':
            confirmText = `Batalkan ${ids.length} antrian?`;
            break;
        case 'delete':
            confirmText = `Hapus ${ids.length} antrian? Data yang dihapus tidak dapat dikembalikan!`;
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
// INLINE EDIT
// ==========================================
document.querySelectorAll('.inline-edit').forEach(el => {
    el.addEventListener('click', function() {
        if (this.querySelector('.inline-edit-input')) return; // already editing

        const id = this.dataset.id;
        const field = this.dataset.field;
        const currentText = this.textContent.trim().replace(/\.\.\.$/, '');

        const input = document.createElement('input');
        input.type = 'text';
        input.className = 'inline-edit-input';
        input.value = currentText;
        input.style.width = Math.max(currentText.length * 8, 100) + 'px';

        const actions = document.createElement('span');
        actions.className = 'inline-edit-actions';
        actions.innerHTML = `
            <button class="inline-edit-save" title="Simpan"><i class="fas fa-check"></i></button>
            <button class="inline-edit-cancel" title="Batal"><i class="fas fa-times"></i></button>
        `;

        this.innerHTML = '';
        this.appendChild(input);
        this.appendChild(actions);
        input.focus();
        input.select();

        input.addEventListener('keydown', function(e) {
            if (e.key === 'Enter') saveInlineEdit(id, field, input.value, el);
            if (e.key === 'Escape') cancelInlineEdit(el, currentText);
        });

        actions.querySelector('.inline-edit-save').addEventListener('click', function() {
            saveInlineEdit(id, field, input.value, el);
        });

        actions.querySelector('.inline-edit-cancel').addEventListener('click', function() {
            cancelInlineEdit(el, currentText);
        });
    });
});

function saveInlineEdit(id, field, value, el) {
    if (!value.trim()) {
        Swal.fire('Error', 'Nilai tidak boleh kosong', 'error');
        return;
    }

    fetch('index.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
        body: 'ajax_inline_edit=true&id=' + id + '&field=' + field + '&value=' + encodeURIComponent(value) + '&csrf_token=' + CSRF_TOKEN,
        credentials: 'same-origin'
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            el.textContent = value;
            showToast('success', data.message);
        } else {
            Swal.fire({ icon: 'error', title: data.message || 'Gagal menyimpan', confirmButtonText: 'OK' });
            cancelInlineEdit(el, el.textContent);
        }
    })
    .catch(error => {
        Swal.fire({ icon: 'error', title: 'Error', text: error.message, confirmButtonText: 'OK' });
        cancelInlineEdit(el, el.textContent);
    });
}

function cancelInlineEdit(el, originalText) {
    el.innerHTML = originalText;
}

// ==========================================
// STATUS CHANGE
// ==========================================
function changeStatus(id, newStatus) {
    const labels = {
        'called': 'Memanggil antrian...',
        'in_progress': 'Memulai antrian...',
        'completed': 'Menyelesaikan antrian...',
        'cancelled': 'Membatalkan antrian...',
        'waiting': 'Mengembalikan antrian ke menunggu...'
    };
    Swal.fire({
        title: labels[newStatus] || 'Memproses...',
        allowOutsideClick: false,
        didOpen: () => Swal.showLoading()
    });

    fetch('index.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
        body: 'ajax_status=true&id=' + id + '&status=' + newStatus + '&csrf_token=' + CSRF_TOKEN,
        credentials: 'same-origin'
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            Swal.fire({
                icon: 'success',
                title: data.message,
                timer: 1500,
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

// ==========================================
// ASSIGN DOCTOR
// ==========================================
document.querySelectorAll('.doctor-select').forEach(sel => {
    sel.addEventListener('change', function() {
        const id = this.dataset.id;
        const doctorId = this.value;

        fetch('index.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
            body: 'ajax_assign=true&id=' + id + '&doctor_id=' + doctorId + '&csrf_token=' + CSRF_TOKEN,
            credentials: 'same-origin'
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                showToast('success', data.message);
            } else {
                Swal.fire({ icon: 'error', title: data.message || 'Gagal', confirmButtonText: 'OK' });
            }
        })
        .catch(error => {
            Swal.fire({ icon: 'error', title: 'Terjadi kesalahan', text: error.message, confirmButtonText: 'OK' });
        });
    });
});

// ==========================================
// EXPORT CSV
// ==========================================
function exportCSV() {
    const form = document.getElementById('filterForm');
    const search = form.querySelector('[name="search"]').value;
    const status = form.querySelector('[name="status"]').value;
    const doctor = form.querySelector('[name="doctor"]').value;
    const date_from = form.querySelector('[name="date_from"]').value;
    const date_to = form.querySelector('[name="date_to"]').value;

    const exportForm = document.createElement('form');
    exportForm.method = 'POST';
    exportForm.action = 'index.php';
    exportForm.innerHTML = `
        <input type="hidden" name="ajax_export_csv" value="1">
        <input type="hidden" name="search" value="${search}">
        <input type="hidden" name="status" value="${status}">
        <input type="hidden" name="doctor" value="${doctor}">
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
        title: 'Hapus antrian ini?',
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

// ==========================================
// CREATE MODAL
// ==========================================
function openCreateModal() {
    document.getElementById('createForm').reset();
    document.getElementById('createModal').style.display = 'flex';
}
function closeCreateModal() {
    document.getElementById('createModal').style.display = 'none';
}
// Close on backdrop click
document.getElementById('createModal').addEventListener('click', function(e) {
    if (e.target === this) closeCreateModal();
});
// Submit create form
document.getElementById('createForm').addEventListener('submit', function(e) {
    e.preventDefault();
    const pn = document.getElementById('cq_name').value.trim();
    if (!pn) {
        Swal.fire('Error', 'Nama pasien wajib diisi', 'error');
        return;
    }
    Swal.fire({ title: 'Menyimpan...', allowOutsideClick: false, didOpen: () => Swal.showLoading() });
    const fd = new URLSearchParams(new FormData(this));
    fd.append('ajax_create', '1');
    fd.append('csrf_token', CSRF_TOKEN);
    fetch('index.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
        body: fd.toString(),
        credentials: 'same-origin'
    })
    .then(r => r.json())
    .then(data => {
        if (data.success) {
            Swal.fire({ icon: 'success', title: data.message, timer: 1500, showConfirmButton: false })
                .then(() => location.reload());
        } else {
            Swal.fire({ icon: 'error', title: data.message || 'Gagal', confirmButtonText: 'OK' });
        }
    })
    .catch(error => {
        Swal.fire({ icon: 'error', title: 'Terjadi kesalahan', text: error.message, confirmButtonText: 'OK' });
    });
});
