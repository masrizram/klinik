<?php
// View: render halaman rules (dipisah dari index.php untuk kemudahan baca).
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
            <i class="fas fa-code-branch"></i>
        </div>
        <div class="nexus-stat-content">
            <div class="nexus-stat-label">Total Aturan</div>
            <div class="nexus-stat-value"><?php echo $stats['total']; ?></div>
        </div>
    </div>
    <div class="nexus-stat-card">
        <div class="nexus-stat-icon" style="background: var(--color-success);">
            <i class="fas fa-check-circle"></i>
        </div>
        <div class="nexus-stat-content">
            <div class="nexus-stat-label">Aktif</div>
            <div class="nexus-stat-value"><?php echo $stats['active']; ?></div>
        </div>
    </div>
    <div class="nexus-stat-card">
        <div class="nexus-stat-icon" style="background: var(--color-error);">
            <i class="fas fa-times-circle"></i>
        </div>
        <div class="nexus-stat-content">
            <div class="nexus-stat-label">Nonaktif</div>
            <div class="nexus-stat-value"><?php echo $stats['inactive']; ?></div>
        </div>
    </div>
</div>

<!-- Filters -->
<div class="nexus-filters">
    <form method="GET" id="filterForm" style="display: flex; flex-direction: column; gap: 1rem; width: 100%;">
        <div style="display: flex; gap: 0.75rem; flex-wrap: wrap; align-items: end;">
            <div class="nexus-search-box" style="flex: 1; min-width: 250px;">
                <i class="fas fa-search"></i>
                <input type="text" name="search" id="searchInput" placeholder="Cari aturan, kode, atau deskripsi..." value="<?php echo htmlspecialchars($search); ?>" autocomplete="off">
            </div>
            <select name="disease" class="nexus-select-filter">
                <option value="">Semua Penyakit</option>
                <?php foreach ($allDiseases as $d): ?>
                    <option value="<?php echo $d['id']; ?>" <?php echo $disease_filter == $d['id'] ? 'selected' : ''; ?>><?php echo htmlspecialchars($d['disease_name']); ?> (<?php echo $d['disease_code']; ?>)</option>
                <?php endforeach; ?>
            </select>
            <select name="status" class="nexus-select-filter">
                <option value="">Semua Status</option>
                <option value="active" <?php echo $status_filter === 'active' ? 'selected' : ''; ?>>Aktif</option>
                <option value="inactive" <?php echo $status_filter === 'inactive' ? 'selected' : ''; ?>>Nonaktif</option>
            </select>
            <button type="submit" class="nexus-btn nexus-btn-primary"><i class="fas fa-filter"></i> Filter</button>
            <a href="index.php" class="nexus-btn nexus-btn-ghost"><i class="fas fa-times"></i> Reset</a>
        </div>
        <div style="display: flex; gap: 0.75rem; flex-wrap: wrap; align-items: center; padding-top: 0.5rem; border-top: 1px solid var(--color-base-300);">
            <a href="create.php" class="nexus-btn nexus-btn-primary"><i class="fas fa-plus"></i> Tambah Aturan</a>
            <a href="import.php" class="nexus-btn nexus-btn-outline"><i class="fas fa-file-import"></i> Import CSV</a>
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
        <option value="activate">Aktifkan</option>
        <option value="deactivate">Nonaktifkan</option>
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
            <span class="font-semibold" style="font-size: 0.9rem; color: var(--color-base-content);">Aturan (Rules)</span>
            <span class="nexus-toolbar-count"><?php echo $totalRules; ?> total</span>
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
                    <th class="sortable <?php echo $sort == 'r.rule_code' ? 'sort-' . strtolower($order) : ''; ?>" data-sort="r.rule_code" onclick="toggleSort('r.rule_code')">Kode</th>
                    <th class="sortable <?php echo $sort == 'r.description' ? 'sort-' . strtolower($order) : ''; ?>" data-sort="r.description" onclick="toggleSort('r.description')">Deskripsi</th>
                    <th class="sortable <?php echo $sort == 'disease_name' ? 'sort-' . strtolower($order) : ''; ?>" data-sort="disease_name" onclick="toggleSort('disease_name')">Penyakit</th>
                    <th class="sortable <?php echo $sort == 'symptom_count' ? 'sort-' . strtolower($order) : ''; ?>" data-sort="symptom_count" onclick="toggleSort('symptom_count')">Gejala</th>
                    <th class="sortable <?php echo $sort == 'r.is_active' ? 'sort-' . strtolower($order) : ''; ?>" data-sort="r.is_active" onclick="toggleSort('r.is_active')">Status</th>
                    <th class="text-center">Aksi</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($rules as $rule): ?>
                <tr data-id="<?php echo $rule['id']; ?>">
                    <td class="td-check">
                        <input type="checkbox" class="row-checkbox" value="<?php echo $rule['id']; ?>" onchange="updateBulkBar()">
                    </td>
                    <td>
                        <span class="nexus-badge nexus-badge-outline font-mono"><?php echo htmlspecialchars($rule['rule_code']); ?></span>
                    </td>
                    <td>
                        <span class="nexus-table-name inline-edit" data-id="<?php echo $rule['id']; ?>" data-field="description" title="Klik untuk edit"><?php echo htmlspecialchars(substr($rule['description'] ?? '-', 0, 60)); ?></span>
                    </td>
                    <td class="nexus-table-meta"><?php echo htmlspecialchars($rule['disease_name'] ?? 'N/A'); ?></td>
                    <td>
                        <span class="nexus-badge nexus-badge-info"><?php echo $rule['symptom_count']; ?> gejala</span>
                    </td>
                    <td>
                        <?php if ($rule['is_active']): ?>
                            <span class="nexus-badge nexus-badge-success"><i class="fas fa-check" style="font-size: 0.6rem;"></i> Aktif</span>
                        <?php else: ?>
                            <span class="nexus-badge nexus-badge-error"><i class="fas fa-times" style="font-size: 0.6rem;"></i> Nonaktif</span>
                        <?php endif; ?>
                    </td>
                    <td>
                        <div class="nexus-actions">
                            <a href="show.php?id=<?php echo $rule['id']; ?>" class="nexus-btn-icon view" title="Lihat"><i class="fas fa-eye"></i></a>
                            <a href="edit.php?id=<?php echo $rule['id']; ?>" class="nexus-btn-icon edit" title="Edit"><i class="fas fa-edit"></i></a>
                            <a href="javascript:void(0)" onclick="confirmToggleStatus(<?php echo $rule['id']; ?>, <?php echo $rule['is_active'] ? 'true' : 'false'; ?>)" class="nexus-btn-icon <?php echo $rule['is_active'] ? 'warning' : 'success'; ?>" title="<?php echo $rule['is_active'] ? 'Nonaktifkan' : 'Aktifkan'; ?>"><i class="fas fa-<?php echo $rule['is_active'] ? 'pause' : 'play'; ?>"></i></a>
                            <button onclick="confirmDelete(<?php echo $rule['id']; ?>)" class="nexus-btn-icon delete" title="Hapus"><i class="fas fa-trash"></i></button>
                        </div>
                    </td>
                </tr>
                <?php endforeach; ?>
                <?php if (empty($rules)): ?>
                <tr>
                    <td colspan="7">
                        <div class="nexus-empty">
                            <div class="nexus-empty-icon"><i class="fas fa-code-branch"></i></div>
                            <div class="nexus-empty-title">Belum ada data aturan</div>
                            <div class="nexus-empty-text">Tambahkan aturan baru untuk memulai</div>
                            <a href="create.php" class="nexus-btn nexus-btn-primary nexus-btn-sm" style="margin-top: 1rem;">Tambah Aturan Pertama</a>
                        </div>
                    </td>
                </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
    <?php if (!empty($rules)): ?>
    <div class="nexus-table-footer">
        <div class="nexus-table-info">
            Menampilkan <strong><?php echo ($offset + 1); ?>-<?php echo min($offset + $per_page, $totalRules); ?></strong> dari <strong><?php echo $totalRules; ?></strong> data aturan
            <?php if ($search || $disease_filter || $status_filter): ?>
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
<script src="<?php echo asset_url('js/admin-rules.js'); ?>"></script>
