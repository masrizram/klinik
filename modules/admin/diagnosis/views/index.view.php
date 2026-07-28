<?php
// View: render halaman diagnosis (dipisah dari index.php untuk kemudahan baca).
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
            <i class="fas fa-stethoscope"></i>
        </div>
        <div class="nexus-stat-content">
            <div class="nexus-stat-label">Total Diagnosis</div>
            <div class="nexus-stat-value"><?php echo $stats['total']; ?></div>
        </div>
    </div>
    <div class="nexus-stat-card">
        <div class="nexus-stat-icon" style="background: var(--color-warning);">
            <i class="fas fa-clock"></i>
        </div>
        <div class="nexus-stat-content">
            <div class="nexus-stat-label">Menunggu</div>
            <div class="nexus-stat-value"><?php echo $stats['pending']; ?></div>
        </div>
    </div>
    <div class="nexus-stat-card">
        <div class="nexus-stat-icon" style="background: var(--color-success);">
            <i class="fas fa-check-circle"></i>
        </div>
        <div class="nexus-stat-content">
            <div class="nexus-stat-label">Disetujui</div>
            <div class="nexus-stat-value"><?php echo $stats['approved']; ?></div>
        </div>
    </div>
    <div class="nexus-stat-card">
        <div class="nexus-stat-icon" style="background: var(--color-error);">
            <i class="fas fa-times-circle"></i>
        </div>
        <div class="nexus-stat-content">
            <div class="nexus-stat-label">Ditolak</div>
            <div class="nexus-stat-value"><?php echo $stats['rejected']; ?></div>
        </div>
    </div>
</div>

<!-- Filters -->
<div class="nexus-filters">
    <form method="GET" id="filterForm" style="display: flex; flex-direction: column; gap: 1rem; width: 100%;">
        <div style="display: flex; gap: 0.75rem; flex-wrap: wrap; align-items: end;">
            <div class="nexus-search-box" style="flex: 1; min-width: 250px;">
                <i class="fas fa-search"></i>
                <input type="text" name="search" id="searchInput" placeholder="Cari pasien, diagnosis, atau No. RM..." value="<?php echo htmlspecialchars($search); ?>" autocomplete="off">
            </div>
            <select name="status" class="nexus-select-filter" onchange="this.form.submit()">
                <option value="">Semua Status</option>
                <option value="pending" <?php echo $status === 'pending' ? 'selected' : ''; ?>>Menunggu</option>
                <option value="approved" <?php echo $status === 'approved' ? 'selected' : ''; ?>>Disetujui</option>
                <option value="rejected" <?php echo $status === 'rejected' ? 'selected' : ''; ?>>Ditolak</option>
            </select>
            <select name="disease" class="nexus-select-filter" onchange="this.form.submit()">
                <option value="">Semua Penyakit</option>
                <?php foreach ($allDiseases as $d): ?>
                    <option value="<?php echo htmlspecialchars($d['disease_code']); ?>" <?php echo $disease === $d['disease_code'] ? 'selected' : ''; ?>>
                        <?php echo htmlspecialchars($d['disease_code'] . ' - ' . $d['disease_name']); ?>
                    </option>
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
            <a href="print_all.php<?php echo isset($_SERVER['QUERY_STRING']) && $_SERVER['QUERY_STRING'] ? '?' . $_SERVER['QUERY_STRING'] : ''; ?>" class="nexus-btn nexus-btn-outline" target="_blank"><i class="fas fa-print"></i> Cetak</a>
            <a href="javascript:void(0)" onclick="exportCSV()" class="nexus-btn nexus-btn-outline"><i class="fas fa-file-csv"></i> Export CSV</a>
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
        <option value="approve">Setujui</option>
        <option value="reject">Tolak</option>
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
            <span class="font-semibold" style="font-size: 0.9rem; color: var(--color-base-content);">Hasil Diagnosis</span>
            <span class="nexus-toolbar-count"><?php echo $total; ?> total</span>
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
                    <th class="sortable <?php echo $sort == 'dr.created_at' ? 'sort-' . strtolower($order) : ''; ?>" data-sort="dr.created_at" onclick="toggleSort('dr.created_at')">Tanggal</th>
                    <th class="sortable <?php echo $sort == 'dr.patient_name' ? 'sort-' . strtolower($order) : ''; ?>" data-sort="dr.patient_name" onclick="toggleSort('dr.patient_name')">Pasien</th>
                    <th>No. RM</th>
                    <th class="sortable <?php echo $sort == 'd.disease_name' ? 'sort-' . strtolower($order) : ''; ?>" data-sort="d.disease_name" onclick="toggleSort('d.disease_name')">Diagnosis</th>
                    <th class="sortable <?php echo $sort == 'dr.approval_status' ? 'sort-' . strtolower($order) : ''; ?>" data-sort="dr.approval_status" onclick="toggleSort('dr.approval_status')">Status</th>
                    <th class="text-center">Aksi</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($diagnoses as $diag): ?>
                <tr data-id="<?php echo $diag['id']; ?>">
                    <td class="td-check">
                        <input type="checkbox" class="row-checkbox" value="<?php echo $diag['id']; ?>" onchange="updateBulkBar()">
                    </td>
                    <td class="nexus-table-meta"><?php echo format_date($diag['created_at']); ?></td>
                    <td>
                        <div class="nexus-table-cell-title">
                            <div class="nexus-table-avatar" style="background: var(--color-primary); color: #fff;">
                                <?php echo strtoupper(substr($diag['patient_name'] ?? 'A', 0, 1)); ?>
                            </div>
                            <div class="nexus-table-name"><?php echo htmlspecialchars($diag['patient_name'] ?? 'Anonim'); ?></div>
                        </div>
                    </td>
                    <td><span class="nexus-badge nexus-badge-outline font-mono" style="font-size: 0.65rem;"><?php echo htmlspecialchars($diag['medical_record_no'] ?? '-'); ?></span></td>
                    <td><span class="nexus-badge nexus-badge-primary"><?php echo htmlspecialchars($diag['disease_name'] ?? 'N/A'); ?></span></td>
                    <td>
                        <?php
                        $badge = match($diag['approval_status']) {
                            'approved' => 'nexus-badge-success',
                            'rejected' => 'nexus-badge-error',
                            default => 'nexus-badge-warning'
                        };
                        $label = match($diag['approval_status']) {
                            'approved' => 'Disetujui',
                            'rejected' => 'Ditolak',
                            default => 'Menunggu'
                        };
                        ?>
                        <span class="nexus-badge <?php echo $badge; ?>"><i class="fas fa-<?php echo $diag['approval_status'] == 'approved' ? 'check' : ($diag['approval_status'] == 'rejected' ? 'times' : 'clock'); ?>" style="font-size: 0.6rem;"></i> <?php echo $label; ?></span>
                    </td>
                    <td>
                        <div class="nexus-actions">
                            <a href="detail.php?id=<?php echo $diag['id']; ?>" class="nexus-btn-icon view" title="Detail"><i class="fas fa-eye"></i></a>
                            <?php if ($diag['approval_status'] == 'pending'): ?>
                                <a href="approve.php?id=<?php echo $diag['id']; ?>&action=approve" class="nexus-btn-icon approve" title="Setujui" onclick="return confirm('Setujui diagnosis ini?')"><i class="fas fa-check"></i></a>
                                <a href="reject.php?id=<?php echo $diag['id']; ?>&confirm=1" class="nexus-btn-icon delete" title="Tolak" onclick="return confirm('Tolak diagnosis ini?')"><i class="fas fa-times"></i></a>
                            <?php endif; ?>
                            <button onclick="confirmDelete(<?php echo $diag['id']; ?>)" class="nexus-btn-icon delete" title="Hapus"><i class="fas fa-trash"></i></button>
                        </div>
                    </td>
                </tr>
                <?php endforeach; ?>
                <?php if (empty($diagnoses)): ?>
                <tr>
                    <td colspan="7">
                        <div class="nexus-empty">
                            <div class="nexus-empty-icon"><i class="fas fa-stethoscope"></i></div>
                            <div class="nexus-empty-title">Belum ada data diagnosis</div>
                            <div class="nexus-empty-text">Data diagnosis akan muncul setelah pasien melakukan pemeriksaan</div>
                        </div>
                    </td>
                </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
    <?php if (!empty($diagnoses)): ?>
    <div class="nexus-table-footer">
        <div class="nexus-table-info">
            Menampilkan <strong><?php echo ($offset + 1); ?>-<?php echo min($offset + $per_page, $total); ?></strong> dari <strong><?php echo $total; ?></strong> hasil diagnosis
            <?php if ($search || $status || $disease || $date_from || $date_to): ?>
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

<script>
    const CSRF_TOKEN = '<?php echo $csrf; ?>';
</script>
<script src="<?php echo asset_url('js/admin-diagnosis.js'); ?>"></script>
