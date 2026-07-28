    <footer class="footer bg-base-200 text-base-content p-10 mt-10 border-t border-base-300">
        <aside class="items-center grid-flow-col">
            <div class="w-12 h-12 rounded-xl bg-gradient-to-br from-primary to-secondary flex items-center justify-center shadow-lg mb-4">
                <i class="fas fa-tooth text-2xl text-white"></i>
            </div>
            <div>
                <h6 class="footer-title font-bold text-lg"><?php echo APP_NAME; ?></h6>
                <p class="text-sm text-base-content/60">Sistem Pakar Diagnosa Penyakit Gigi & Mulut</p>
            </div>
        </aside>
        <nav class="text-base-content">
            <h6 class="footer-title font-semibold">Menu</h6>
            <a href="<?php echo base_url(''); ?>" class="link link-hover">Beranda</a>
            <a href="<?php echo base_url('modules/expert/diagnose.php'); ?>" class="link link-hover">Diagnosis</a>
            <a href="<?php echo base_url('modules/expert/education.php'); ?>" class="link link-hover">Edukasi</a>
            <a href="<?php echo base_url('modules/admin/dashboard.php'); ?>" class="link link-hover">Dashboard</a>
        </nav>
        <nav class="text-base-content">
            <h6 class="footer-title font-semibold">Hubungi Kami</h6>
            <a class="link link-hover gap-2"><i class="fas fa-map-marker-alt text-xs"></i> Jl. Pekapuran No.4 A, Sukatani, Kec. Tapos, Kota Depok, Jawa Barat 16455</a>
            <a class="link link-hover gap-2"><i class="fas fa-phone text-xs"></i> 021-87743157</a>
        </nav>
    </footer>
    
    <footer class="footer footer-center bg-base-300 p-4 border-t border-base-300">
        <aside>
            <p>Copyright &copy; <?php echo date('Y'); ?> <?php echo APP_NAME; ?> - All rights reserved. Built with <i class="fas fa-heart text-error text-xs"></i> and DaisyUI</p>
        </aside>
    </footer>
    
    <div id="toast-container" class="toast toast-end z-50"></div>
    
    <script src="<?php echo asset_url('vendor/jquery/jquery-3.7.1.min.js'); ?>"></script>
    <script src="<?php echo asset_url('vendor/datatables/js/jquery.dataTables.min.js'); ?>"></script>
    <script src="<?php echo asset_url('vendor/datatables/js/dataTables.buttons.min.js'); ?>"></script>
    <script src="<?php echo asset_url('vendor/datatables/js/buttons.html5.min.js'); ?>"></script>
    <script src="<?php echo asset_url('vendor/datatables/js/buttons.print.min.js'); ?>"></script>
    <script src="<?php echo asset_url('vendor/jszip/jszip.min.js'); ?>"></script>
    <script src="<?php echo asset_url('vendor/datatables/js/dataTables.responsive.min.js'); ?>"></script>
    
    <?php
    // Check if footer should be skipped (for print pages)
    if (isset($skip_footer) && $skip_footer === true) {
        exit;
    }
    ?>
    
    <script>
    function exportToPDF(tableId, filename) {
        try {
            const { jsPDF } = window.jspdf;
            const doc = new jsPDF('l');
            const dataTable = $('#' + tableId).DataTable();
            const headers = Array.from(document.querySelectorAll('#' + tableId + ' thead tr th')).map(th => th.textContent.trim());
            const rows = [];
            document.querySelectorAll('#' + tableId + ' tbody tr').forEach(tr => {
                const row = [];
                tr.querySelectorAll('td').forEach(td => {
                    row.push(td.textContent.trim().replace(/\s+/g, ' '));
                });
                rows.push(row);
            });
            doc.autoTable({ head: [headers], body: rows, startY: 20 });
            doc.save(filename + '.pdf');
        } catch(e) {
            showToast('Gagal export PDF: ' + e.message, 'error');
        }
    }
    
    function exportToExcel(tableId, filename) {
        try {
            const wb = XLSX.utils.table_to_book(document.getElementById(tableId), { sheet: 'Sheet1' });
            XLSX.writeFile(wb, filename + '.xlsx');
        } catch(e) {
            showToast('Gagal export Excel: ' + e.message, 'error');
        }
    }
    
    function exportToCSV(tableId, filename) {
        try {
            let csv = '';
            const table = document.getElementById(tableId);
            const rows = table.querySelectorAll('tr');
            rows.forEach(row => {
                const cols = row.querySelectorAll('th, td');
                const rowData = [];
                cols.forEach(col => rowData.push('"' + col.innerText.replace(/"/g, '""') + '"'));
                csv += rowData.join(',') + '\n';
            });
            const blob = new Blob([csv], { type: 'text/csv;charset=utf-8;' });
            const link = document.createElement('a');
            link.href = URL.createObjectURL(blob);
            link.download = filename + '.csv';
            link.click();
        } catch(e) {
            showToast('Gagal export CSV: ' + e.message, 'error');
        }
    }
    </script>
    
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            const themeController = document.querySelector('.theme-controller');
            if (themeController) {
                themeController.addEventListener('change', function() {
                    document.documentElement.setAttribute('data-theme', this.checked ? 'dark' : 'light');
                });
            }
            
            // Check for success toast from pages like edit.php and create.php
            if (window.showSuccessToast && window.successToastMessage) {
                setTimeout(function() {
                    Swal.fire({
                        icon: window.successToastType || 'success',
                        title: window.successToastMessage,
                        timer: 3000,
                        showConfirmButton: false,
                        toast: true,
                        position: 'top-end'
                    });
                }, 300);
            }
        });
        
        function showToast(message, type = 'success') {
            const icons = {
                success: 'success',
                error: 'error',
                warning: 'warning',
                info: 'info'
            };
            Swal.fire({
                icon: icons[type] || 'info',
                title: message,
                timer: 3000,
                showConfirmButton: false,
                toast: true,
                position: 'top-end'
            });
        }
    </script>
    
    <script>
    // SweetAlert2 confirmation functions for diseases module (global scope)
    window.confirmDelete = function(id) {
        Swal.fire({
            title: 'Hapus penyakit ini?',
            text: "Data yang dihapus tidak dapat dikembalikan!",
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#ef4444',
            cancelButtonColor: '#6b7280',
            confirmButtonText: 'Ya, Hapus!',
            cancelButtonText: 'Batal'
        }).then((result) => {
            if (result.isConfirmed) {
                // Show loading
                Swal.fire({
                    title: 'Menghapus...',
                    allowOutsideClick: false,
                    didOpen: () => {
                        Swal.showLoading();
                    }
                });
                
                // AJAX delete using fetch
                fetch('index.php', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/x-www-form-urlencoded',
                    },
                    body: 'ajax_delete=true&id=' + id
                })
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        Swal.fire({
                            icon: 'success',
                            title: data.message,
                            timer: 2000,
                            showConfirmButton: false
                        }).then(() => {
                            location.reload();
                        });
                    } else {
                        Swal.fire({
                            icon: 'error',
                            title: data.message,
                            confirmButtonText: 'OK'
                        });
                    }
                })
                .catch(error => {
                    Swal.fire({
                        icon: 'error',
                        title: 'Terjadi kesalahan sistem',
                        confirmButtonText: 'OK'
                    });
                });
            }
        });
    };
    
    window.confirmToggleStatus = function(id, currentStatus) {
        const actionText = currentStatus ? 'menonaktifkan' : 'mengaktifkan';
        Swal.fire({
            title: 'Ubah status penyakit?',
            text: `Apakah Anda yakin ingin ${actionText} penyakit ini?`,
            icon: 'question',
            showCancelButton: true,
            confirmButtonColor: '#6366f1',
            cancelButtonColor: '#6b7280',
            confirmButtonText: 'Ya, Ubah!',
            cancelButtonText: 'Batal'
        }).then((result) => {
            if (result.isConfirmed) {
                // Show loading
                Swal.fire({
                    title: 'Memproses...',
                    allowOutsideClick: false,
                    didOpen: () => {
                        Swal.showLoading();
                    }
                });
                
                // AJAX toggle status using fetch
                fetch('index.php', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/x-www-form-urlencoded',
                    },
                    body: 'ajax_toggle_status=true&id=' + id
                })
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        Swal.fire({
                            icon: 'success',
                            title: data.message,
                            timer: 2000,
                            showConfirmButton: false
                        }).then(() => {
                            location.reload();
                        });
                    } else {
                        Swal.fire({
                            icon: 'error',
                            title: data.message,
                            confirmButtonText: 'OK'
                        });
                    }
                })
                .catch(error => {
                    Swal.fire({
                        icon: 'error',
                        title: 'Terjadi kesalahan sistem',
                        confirmButtonText: 'OK'
                    });
                });
            }
        });
    };
    
    // Initialize DataTable after jQuery is loaded
    $(document).ready(function() {
        if ($('#dataTable').length) {
            $('#dataTable').DataTable({
                dom: 'Bfrtip',
                buttons: [
                    { extend: 'copy', text: '<i class="fas fa-copy"></i> Salin', className: 'btn btn-xs' },
                    { extend: 'csv', text: '<i class="fas fa-file-csv"></i> CSV', className: 'btn btn-xs' },
                    { extend: 'excel', text: '<i class="fas fa-file-excel"></i> Excel', className: 'btn btn-xs' },
                    { extend: 'pdf', text: '<i class="fas fa-file-pdf"></i> PDF', className: 'btn btn-xs' },
                    { extend: 'print', text: '<i class="fas fa-print"></i> Cetak', className: 'btn btn-xs' }
                ],
                pageLength: 10,
                order: [[0, 'asc']],
                language: { 
                    search:'<i class="fas fa-search"></i>',
                    lengthMenu:'Tampilkan _MENU_',
                    info:'_START_ - _END_ dari _TOTAL_ data',
                    paginate: { first:'<<', last:'>>', next:'>', previous:'<' } 
                },
                columnDefs: [
                    { orderable: false, targets: [7] }
                ]
            });
            
            // Column toggle functionality
            $('#columnToggle').on('change', function() {
                const value = $(this).val();
                if (value === 'essential') {
                    $('#dataTable').DataTable().column(4).visible(false);
                    $('#dataTable').DataTable().column(5).visible(false);
                } else if (value === 'detailed') {
                    $('#dataTable').DataTable().column(4).visible(true);
                    $('#dataTable').DataTable().column(5).visible(true);
                } else {
                    $('#dataTable').DataTable().column(4).visible(true);
                    $('#dataTable').DataTable().column(5).visible(true);
                }
            });
        }
    });
    </script>
</body>
</html>
