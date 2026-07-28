<?php
// View: render halaman queue (dipisah dari index.php untuk kemudahan baca).
// Variabel $prep (data PHP) tersedia karena di-include dalam scope yang sama.
?>

<!-- Flash Messages -->
<?php if ($flash_message): ?>
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            setTimeout(function() {
                Swal.fire({
                    icon: '<?php echo $flash_type; ?>',
                    title: '<?php echo $flash_message; ?>',
                    timer: 3000,
                    showConfirmButton: false,
                    toast: true,
                    position: 'top-end'
                });
            }, 300);
        });
    </script>
<?php endif; ?>

<!-- Statistics Cards -->
<div class="nexus-stats-grid" style="margin-bottom: 1.5rem;">
    <div class="nexus-stat-card">
        <div class="nexus-stat-icon" style="background: var(--color-primary);">
            <i class="fas fa-list-ol"></i>
        </div>
        <div class="nexus-stat-content">
            <div class="nexus-stat-label">Total Antrian</div>
            <div class="nexus-stat-value"><?php echo $stats['total']; ?></div>
        </div>
    </div>
    <div class="nexus-stat-card">
        <div class="nexus-stat-icon" style="background: var(--color-warning);">
            <i class="fas fa-clock"></i>
        </div>
        <div class="nexus-stat-content">
            <div class="nexus-stat-label">Menunggu</div>
            <div class="nexus-stat-value"><?php echo $stats['waiting']; ?></div>
        </div>
    </div>
    <div class="nexus-stat-card">
        <div class="nexus-stat-icon" style="background: var(--color-info);">
            <i class="fas fa-bell"></i>
        </div>
        <div class="nexus-stat-content">
            <div class="nexus-stat-label">Dipanggil</div>
            <div class="nexus-stat-value"><?php echo $stats['called']; ?></div>
        </div>
    </div>
    <div class="nexus-stat-card">
        <div class="nexus-stat-icon" style="background: var(--color-accent);">
            <i class="fas fa-spinner"></i>
        </div>
        <div class="nexus-stat-content">
            <div class="nexus-stat-label">Berlangsung</div>
            <div class="nexus-stat-value"><?php echo $stats['in_progress']; ?></div>
        </div>
    </div>
    <div class="nexus-stat-card">
        <div class="nexus-stat-icon" style="background: var(--color-success);">
            <i class="fas fa-check"></i>
        </div>
        <div class="nexus-stat-content">
            <div class="nexus-stat-label">Selesai</div>
            <div class="nexus-stat-value"><?php echo $stats['completed']; ?></div>
        </div>
    </div>
</div>

<!-- Filters -->
<div class="nexus-filters">
    <form method="GET" id="filterForm" style="display: flex; flex-direction: column; gap: 1rem; width: 100%;">
        <div style="display: flex; gap: 0.75rem; flex-wrap: wrap; align-items: end;">
            <div class="nexus-search-box" style="flex: 1; min-width: 250px;">
                <i class="fas fa-search"></i>
                <input type="text" name="search" id="searchInput" placeholder="Cari pasien atau No. antrian..." value="<?php echo htmlspecialchars($search); ?>" autocomplete="off">
            </div>
            <select name="status" class="nexus-select-filter">
                <option value="">Semua Status</option>
                <option value="waiting" <?php echo $status === 'waiting' ? 'selected' : ''; ?>>Menunggu</option>
                <option value="called" <?php echo $status === 'called' ? 'selected' : ''; ?>>Dipanggil</option>
                <option value="in_progress" <?php echo $status === 'in_progress' ? 'selected' : ''; ?>>Berlangsung</option>
                <option value="completed" <?php echo $status === 'completed' ? 'selected' : ''; ?>>Selesai</option>
                <option value="cancelled" <?php echo $status === 'cancelled' ? 'selected' : ''; ?>>Dibatalkan</option>
            </select>
            <select name="doctor" class="nexus-select-filter">
                <option value="">Semua Dokter</option>
                <?php foreach ($doctors as $doc): ?>
                    <option value="<?php echo $doc['id']; ?>" <?php echo $doctor == $doc['id'] ? 'selected' : ''; ?>><?php echo htmlspecialchars($doc['full_name']); ?></option>
                <?php endforeach; ?>
            </select>
            <div style="display: flex; gap: 0.5rem; align-items: end;">
                <div>
                    <label style="font-size: 0.75rem; color: var(--color-base-content); opacity: 0.7; margin-bottom: 0.25rem; display: block;">Dari Tanggal</label>
                    <input type="date" name="date_from" class="nexus-input" value="<?php echo htmlspecialchars($date_from); ?>" style="padding: 0.5rem;">
                </div>
                <div>
                    <label style="font-size: 0.75rem; color: var(--color-base-content); opacity: 0.7; margin-bottom: 0.25rem; display: block;">Sampai Tanggal</label>
                    <input type="date" name="date_to" class="nexus-input" value="<?php echo htmlspecialchars($date_to); ?>" style="padding: 0.5rem;">
                </div>
            </div>
            <button type="submit" class="nexus-btn nexus-btn-primary"><i class="fas fa-filter"></i> Filter</button>
            <a href="index.php" class="nexus-btn nexus-btn-ghost"><i class="fas fa-times"></i> Reset</a>
        </div>
        <div style="display: flex; gap: 0.75rem; flex-wrap: wrap; align-items: center; padding-top: 0.5rem; border-top: 1px solid var(--color-base-300);">
            <a href="javascript:void(0)" onclick="openCreateModal()" class="nexus-btn nexus-btn-primary" title="Tambah antrian baru"><i class="fas fa-plus"></i> Antrian Baru</a>
            <a href="javascript:void(0)" onclick="exportCSV()" class="nexus-btn nexus-btn-outline"><i class="fas fa-file-csv"></i> Export CSV</a>
            <a href="print_all.php<?php echo isset($_SERVER['QUERY_STRING']) && $_SERVER['QUERY_STRING'] ? '?' . $_SERVER['QUERY_STRING'] : ''; ?>" class="nexus-btn nexus-btn-outline" target="_blank"><i class="fas fa-print"></i> Cetak</a>
            <div style="margin-left: auto; display: flex; gap: 0.5rem; align-items: center;">
                <span style="font-size: 0.875rem; color: var(--color-base-content); opacity: 0.7;">Tampilkan:</span>
                <select id="columnToggle" class="nexus-select-filter" style="padding: 0.4rem 0.6rem; font-size: 0.875rem;">
                    <option value="all">Semua Kolom</option>
                    <option value="essential">Essential</option>
                    <option value="detailed">Detail</option>
                </select>
            </div>
        </div>
        <input type="hidden" name="sort" value="<?php echo htmlspecialchars($sort); ?>">
        <input type="hidden" name="order" value="<?php echo htmlspecialchars($order); ?>">
        <input type="hidden" name="per_page" value="<?php echo $per_page; ?>">
    </form>
</div>

<!-- Bulk Actions Bar -->
<div id="bulkActionsBar" class="nexus-bulk-actions" style="display: none; margin-bottom: 0;">
    <span style="font-size: 0.85rem; font-weight: 600; color: var(--color-primary);">
        <span id="selectedCount">0</span> data dipilih
    </span>
    <select id="bulkActionSelect">
        <option value="">-- Pilih Aksi --</option>
        <option value="complete">Tandai Selesai</option>
        <option value="cancel">Batalkan</option>
        <option value="delete">Hapus</option>
    </select>
    <button onclick="executeBulkAction()" class="nexus-btn nexus-btn-primary nexus-btn-sm">
        <i class="fas fa-check"></i> Terapkan
    </button>
    <button onclick="clearSelection()" class="nexus-btn nexus-btn-ghost nexus-btn-sm">
        <i class="fas fa-times"></i> Batal
    </button>
</div>

<!-- Table Card -->
<div class="nexus-card">
    <div class="nexus-toolbar">
        <div class="nexus-toolbar-left">
            <span class="font-semibold" style="font-size: 0.9rem; color: var(--color-base-content);">Antrian Pasien</span>
            <span class="nexus-toolbar-count"><?php echo $totalQueue; ?> total</span>
        </div>
        <div class="nexus-toolbar-right">
            <div class="nexus-per-page">
                <span>Baris:</span>
                <select id="perPageSelect" onchange="changePerPage(this.value)">
                    <option value="5" <?php echo $per_page == 5 ? 'selected' : ''; ?>>5</option>
                    <option value="10" <?php echo $per_page == 10 ? 'selected' : ''; ?>>10</option>
                    <option value="25" <?php echo $per_page == 25 ? 'selected' : ''; ?>>25</option>
                    <option value="50" <?php echo $per_page == 50 ? 'selected' : ''; ?>>50</option>
                    <option value="100" <?php echo $per_page == 100 ? 'selected' : ''; ?>>100</option>
                </select>
            </div>
            <a href="index.php" class="nexus-btn nexus-btn-ghost nexus-btn-sm"><i class="fas fa-sync-alt"></i> Refresh</a>
        </div>
    </div>
    <div class="nexus-table-container">
        <table class="nexus-table" id="dataTable">
            <thead>
                <tr>
                    <th class="th-check">
                        <input type="checkbox" id="selectAll" onchange="toggleSelectAll(this)">
                    </th>
                    <th class="sortable <?php echo $sort == 'q.queue_number' ? 'sort-' . strtolower($order) : ''; ?>" data-sort="q.queue_number" onclick="toggleSort('q.queue_number')">No. Antrian</th>
                    <th class="sortable <?php echo $sort == 'q.patient_name' ? 'sort-' . strtolower($order) : ''; ?>" data-sort="q.patient_name" onclick="toggleSort('q.patient_name')">Nama Pasien</th>
                    <th>Keluhan</th>
                    <th class="sortable <?php echo $sort == 'q.status' ? 'sort-' . strtolower($order) : ''; ?>" data-sort="q.status" onclick="toggleSort('q.status')">Status</th>
                    <th>Dokter</th>
                    <th class="sortable <?php echo $sort == 'q.created_at' ? 'sort-' . strtolower($order) : ''; ?>" data-sort="q.created_at" onclick="toggleSort('q.created_at')">Tgl Daftar</th>
                    <th class="text-center">Aksi</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($queue as $item): ?>
                <tr data-id="<?php echo $item['id']; ?>">
                    <td class="td-check">
                        <input type="checkbox" class="row-checkbox" value="<?php echo $item['id']; ?>" onchange="updateBulkBar()">
                    </td>
                    <td>
                        <span class="nexus-badge nexus-badge-outline font-mono"><?php echo htmlspecialchars($item['queue_number']); ?></span>
                    </td>
                    <td>
                        <div class="nexus-table-cell-title">
                            <div class="nexus-table-avatar" style="background: var(--color-secondary); color: #fff;">
                                <?php echo strtoupper(substr($item['patient_name'], 0, 1)); ?>
                            </div>
                            <div>
                                <div class="nexus-table-name inline-edit" data-id="<?php echo $item['id']; ?>" data-field="patient_name" title="Klik untuk edit"><?php echo htmlspecialchars($item['patient_name']); ?></div>
                                <div class="nexus-table-meta"><?php echo htmlspecialchars($item['patient_phone'] ?? '-'); ?></div>
                            </div>
                        </div>
                    </td>
                    <td>
                        <span class="nexus-table-meta inline-edit" data-id="<?php echo $item['id']; ?>" data-field="complaint" title="Klik untuk edit"><?php echo htmlspecialchars(substr($item['complaint'] ?? '', 0, 50)); ?><?php echo strlen($item['complaint'] ?? '') > 50 ? '...' : ''; ?></span>
                    </td>
                    <td>
                        <?php
                        $badge = match($item['status']) {
                            'waiting' => 'nexus-badge-warning', 'called' => 'nexus-badge-info', 'in_progress' => 'nexus-badge-primary',
                            'completed' => 'nexus-badge-success', 'cancelled' => 'nexus-badge-error',
                        };
                        $label = match($item['status']) {
                            'waiting' => 'Menunggu', 'called' => 'Dipanggil', 'in_progress' => 'Berlangsung',
                            'completed' => 'Selesai', 'cancelled' => 'Dibatalkan',
                        };
                        ?>
                        <span class="nexus-badge <?php echo $badge; ?>"><?php echo $label; ?></span>
                    </td>
                    <td>
                        <select class="nexus-select-filter doctor-select" data-id="<?php echo $item['id']; ?>" style="padding: 0.25rem 0.5rem; font-size: 0.8rem; min-width: 120px;">
                            <option value="">- Belum ada -</option>
                            <?php foreach ($doctors as $doc): ?>
                                <option value="<?php echo $doc['id']; ?>" <?php echo ($item['assigned_doctor_id'] ?? '') == $doc['id'] ? 'selected' : ''; ?>><?php echo htmlspecialchars($doc['full_name']); ?></option>
                            <?php endforeach; ?>
                        </select>
                    </td>
                    <td class="nexus-table-meta"><?php echo date('d/m/Y H:i', strtotime($item['created_at'])); ?></td>
                    <td>
                        <div class="nexus-actions">
                            <?php if ($item['status'] == 'waiting'): ?>
                                <a href="javascript:void(0)" onclick="changeStatus(<?php echo $item['id']; ?>, 'called')" class="nexus-btn-icon view" title="Panggil"><i class="fas fa-bell"></i></a>
                                <a href="javascript:void(0)" onclick="changeStatus(<?php echo $item['id']; ?>, 'cancelled')" class="nexus-btn-icon delete" title="Batalkan"><i class="fas fa-ban"></i></a>
                            <?php endif; ?>
                            <?php if ($item['status'] == 'called'): ?>
                                <a href="javascript:void(0)" onclick="changeStatus(<?php echo $item['id']; ?>, 'in_progress')" class="nexus-btn-icon view" title="Mulai"><i class="fas fa-play"></i></a>
                                <a href="javascript:void(0)" onclick="changeStatus(<?php echo $item['id']; ?>, 'cancelled')" class="nexus-btn-icon delete" title="Batalkan"><i class="fas fa-ban"></i></a>
                            <?php endif; ?>
                            <?php if ($item['status'] == 'in_progress'): ?>
                                <a href="javascript:void(0)" onclick="changeStatus(<?php echo $item['id']; ?>, 'completed')" class="nexus-btn-icon approve" title="Selesai"><i class="fas fa-check"></i></a>
                            <?php endif; ?>
                            <a href="print_ticket.php?id=<?php echo $item['id']; ?>" target="_blank" class="nexus-btn-icon" title="Cetak Tiket" style="color: var(--color-accent);"><i class="fas fa-print"></i></a>
                            <button onclick="confirmDelete(<?php echo $item['id']; ?>)" class="nexus-btn-icon delete" title="Hapus"><i class="fas fa-trash"></i></button>
                        </div>
                    </td>
                </tr>
                <?php endforeach; ?>
                <?php if (empty($queue)): ?>
                <tr>
                    <td colspan="8">
                        <div class="nexus-empty">
                            <div class="nexus-empty-icon"><i class="fas fa-list-ol"></i></div>
                            <div class="nexus-empty-title">Belum ada antrian</div>
                            <div class="nexus-empty-text">Tambahkan antrian baru untuk memulai</div>
                            <a href="javascript:void(0)" onclick="openCreateModal()" class="nexus-btn nexus-btn-primary nexus-btn-sm" style="margin-top: 1rem;">Antrian Baru</a>
                        </div>
                    </td>
                </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
    <?php if (!empty($queue)): ?>
    <div class="nexus-table-footer">
        <div class="nexus-table-info">
            Menampilkan <strong><?php echo ($offset + 1); ?>-<?php echo min($offset + $per_page, $totalQueue); ?></strong> dari <strong><?php echo $totalQueue; ?></strong> data antrian
            <?php if ($search || $status || $doctor || $date_from || $date_to): ?>
                <span style="opacity: 0.7; margin-left: 0.5rem;">(dengan filter aktif)</span>
            <?php endif; ?>
        </div>
        <?php if ($total_pages > 1): ?>
        <div class="nexus-pagination" style="border: none; background: transparent; padding: 0.75rem 1.5rem 0 0; margin-top: 0.75rem; border-top: 1px solid var(--color-base-300);">
            <?php if ($page > 1): ?>
                <a href="?<?php echo http_build_query(array_merge($_GET, ['page' => $page - 1])); ?>" class="nexus-page-link"><i class="fas fa-chevron-left"></i></a>
            <?php endif; ?>

            <?php
            $start_page = max(1, $page - 2);
            $end_page = min($total_pages, $page + 2);

            if ($start_page > 1) {
                echo '<a href="?' . http_build_query(array_merge($_GET, ['page' => 1])) . '" class="nexus-page-link">1</a>';
                if ($start_page > 2) {
                    echo '<span class="nexus-page-link disabled">...</span>';
                }
            }

            for ($i = $start_page; $i <= $end_page; $i++):
            ?>
                <a href="?<?php echo http_build_query(array_merge($_GET, ['page' => $i])); ?>" class="nexus-page-link <?php echo $i === $page ? 'active' : ''; ?>"><?php echo $i; ?></a>
            <?php endfor; ?>

            <?php if ($end_page < $total_pages): ?>
                <?php if ($end_page < $total_pages - 1): ?>
                    <span class="nexus-page-link disabled">...</span>
                <?php endif; ?>
                <a href="?<?php echo http_build_query(array_merge($_GET, ['page' => $total_pages])); ?>" class="nexus-page-link"><?php echo $total_pages; ?></a>
            <?php endif; ?>

            <?php if ($page < $total_pages): ?>
                <a href="?<?php echo http_build_query(array_merge($_GET, ['page' => $page + 1])); ?>" class="nexus-page-link"><i class="fas fa-chevron-right"></i></a>
            <?php endif; ?>
        </div>
        <?php endif; ?>
    </div>
    <?php endif; ?>
</div>

<?php require_once __DIR__ . '/../../../../includes/sidebar_end.php'; ?>

<!-- Modal Tambah Antrian -->
<div id="createModal" class="nexus-modal" style="display:none; position:fixed; inset:0; background:rgba(0,0,0,0.5); z-index:1000; align-items:center; justify-content:center;">
    <div class="nexus-modal-box" style="background:var(--color-base-100); width:90%; max-width:480px; border-radius:1rem; padding:1.5rem; box-shadow:0 20px 60px rgba(0,0,0,0.3);">
        <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:1rem;">
            <h3 style="margin:0; font-size:1.1rem; color:var(--color-base-content);"><i class="fas fa-plus-circle" style="color:var(--color-primary);"></i> Tambah Antrian Baru</h3>
            <button onclick="closeCreateModal()" style="background:none; border:none; font-size:1.4rem; cursor:pointer; color:var(--color-base-content);">&times;</button>
        </div>
        <form id="createForm">
            <div style="margin-bottom:0.75rem; padding:0.75rem; background:var(--color-base-200); border-radius:0.5rem;">
                <label style="font-size:0.8rem; opacity:0.8; display:block; margin-bottom:0.25rem;">No. Antrian</label>
                <div style="font-size:0.9rem; color:var(--color-base-content);"><i class="fas fa-magic" style="color:var(--color-primary);"></i> Digenerate otomatis (format A001, reset tiap hari)</div>
            </div>
            <div style="margin-bottom:0.75rem;">
                <label style="font-size:0.8rem; opacity:0.8;">Nama Pasien <span style="color:var(--color-error);">*</span></label>
                <input type="text" name="patient_name" id="cq_name" class="nexus-input" placeholder="Nama lengkap pasien" required>
            </div>
            <div style="margin-bottom:0.75rem;">
                <label style="font-size:0.8rem; opacity:0.8;">No. HP</label>
                <input type="text" name="patient_phone" id="cq_phone" class="nexus-input" placeholder="08xxxxxxxxxx">
            </div>
            <div style="margin-bottom:0.75rem;">
                <label style="font-size:0.8rem; opacity:0.8;">Keluhan</label>
                <textarea name="complaint" id="cq_complaint" class="nexus-input" rows="2" placeholder="Keluhan pasien"></textarea>
            </div>
            <div style="margin-bottom:1rem;">
                <label style="font-size:0.8rem; opacity:0.8;">Dokter (opsional)</label>
                <select name="doctor_id" id="cq_doctor" class="nexus-input">
                    <option value="">- Belum ditentukan -</option>
                    <?php foreach ($doctors as $doc): ?>
                        <option value="<?php echo $doc['id']; ?>"><?php echo htmlspecialchars($doc['full_name']); ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div style="display:flex; gap:0.5rem; justify-content:flex-end;">
                <button type="button" onclick="closeCreateModal()" class="nexus-btn nexus-btn-ghost">Batal</button>
                <button type="submit" class="nexus-btn nexus-btn-primary"><i class="fas fa-save"></i> Simpan</button>
            </div>
        </form>
    </div>
</div>

<script>
    const CSRF_TOKEN = '<?php echo $csrf; ?>';
</script>
<script src="<?php echo asset_url('js/admin-queue.js'); ?>"></script>
