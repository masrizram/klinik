<?php
// View: render halaman diseases (dipisah dari index.php untuk kemudahan baca).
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
            <i class="fas fa-disease"></i>
        </div>
        <div class="nexus-stat-content">
            <div class="nexus-stat-label">Total Penyakit</div>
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
    <div class="nexus-stat-card">
        <div class="nexus-stat-icon" style="background: var(--color-info);">
            <i class="fas fa-stethoscope"></i>
        </div>
        <div class="nexus-stat-content">
            <div class="nexus-stat-label">Total Diagnosis</div>
            <div class="nexus-stat-value"><?php echo $totalDiagnosis; ?></div>
        </div>
    </div>
</div>

<!-- Filters -->
<div class="nexus-filters">
    <form method="GET" id="filterForm" style="display: flex; flex-direction: column; gap: 1rem; width: 100%;">
        <div style="display: flex; gap: 0.75rem; flex-wrap: wrap; align-items: end;">
            <div class="nexus-search-box" style="flex: 1; min-width: 250px;">
                <i class="fas fa-search"></i>
                <input type="text" name="search" id="searchInput" placeholder="Cari penyakit, kode, atau deskripsi..." value="<?php echo htmlspecialchars($search); ?>" autocomplete="off">
            </div>
            <select name="status" class="nexus-select-filter">
                <option value="">Semua Status</option>
                <option value="active" <?php echo $status === 'active' ? 'selected' : ''; ?>>Aktif</option>
                <option value="inactive" <?php echo $status === 'inactive' ? 'selected' : ''; ?>>Nonaktif</option>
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
            <a href="create.php" class="nexus-btn nexus-btn-primary"><i class="fas fa-plus"></i> Tambah Penyakit</a>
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
            <span class="font-semibold" style="font-size: 0.9rem; color: var(--color-base-content);">Penyakit</span>
            <span class="nexus-toolbar-count"><?php echo $totalDiseases; ?> total</span>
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
                    <th class="sortable <?php echo $sort == 'd.disease_code' ? 'sort-' . strtolower($order) : ''; ?>" data-sort="d.disease_code" onclick="toggleSort('d.disease_code')">Kode</th>
                    <th class="sortable <?php echo $sort == 'd.disease_name' ? 'sort-' . strtolower($order) : ''; ?>" data-sort="d.disease_name" onclick="toggleSort('d.disease_name')">Nama Penyakit</th>
                    <th class="sortable <?php echo $sort == 'rule_count' ? 'sort-' . strtolower($order) : ''; ?>" data-sort="rule_count" onclick="toggleSort('rule_count')">Rules</th>
                    <th class="sortable <?php echo $sort == 'diagnosis_count' ? 'sort-' . strtolower($order) : ''; ?>" data-sort="diagnosis_count" onclick="toggleSort('diagnosis_count')">Diagnosis</th>
                    <th>Deskripsi</th>
                    <th class="sortable <?php echo $sort == 'd.is_active' ? 'sort-' . strtolower($order) : ''; ?>" data-sort="d.is_active" onclick="toggleSort('d.is_active')">Status</th>
                    <th class="text-center">Aksi</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($diseases as $disease): ?>
                <tr data-id="<?php echo $disease['id']; ?>">
                    <td class="td-check">
                        <input type="checkbox" class="row-checkbox" value="<?php echo $disease['id']; ?>" onchange="updateBulkBar()">
                    </td>
                    <td>
                        <span class="nexus-badge nexus-badge-outline"><?php echo htmlspecialchars($disease['disease_code']); ?></span>
                    </td>
                    <td>
                        <div class="nexus-table-cell-title">
                            <?php if ($disease['image']): ?>
                                <div class="nexus-table-avatar">
                                    <img src="/uploads/disease_images/<?php echo $disease['image']; ?>" alt="<?php echo htmlspecialchars($disease['disease_name']); ?>">
                                </div>
                            <?php else: ?>
                                <div class="nexus-table-avatar" style="background: color-mix(in srgb, var(--color-primary) 15%, transparent); color: var(--color-primary);">
                                    <i class="fas fa-disease"></i>
                                </div>
                            <?php endif; ?>
                            <div>
                                <div class="nexus-table-name inline-edit" data-id="<?php echo $disease['id']; ?>" data-field="disease_name" title="Klik untuk edit"><?php echo htmlspecialchars($disease['disease_name']); ?></div>
                            </div>
                        </div>
                    </td>
                    <td>
                        <span class="nexus-badge nexus-badge-info"><?php echo $disease['rule_count']; ?> rules</span>
                    </td>
                    <td>
                        <span class="nexus-badge nexus-badge-warning"><?php echo $disease['diagnosis_count']; ?>x</span>
                    </td>
                    <td>
                        <span class="nexus-table-meta inline-edit" data-id="<?php echo $disease['id']; ?>" data-field="description" title="Klik untuk edit"><?php echo htmlspecialchars(substr($disease['description'] ?? '', 0, 60)); ?>...</span>
                    </td>
                    <td>
                        <?php if ($disease['is_active']): ?>
                            <span class="nexus-badge nexus-badge-success"><i class="fas fa-check" style="font-size: 0.6rem;"></i> Aktif</span>
                        <?php else: ?>
                            <span class="nexus-badge nexus-badge-error"><i class="fas fa-times" style="font-size: 0.6rem;"></i> Nonaktif</span>
                        <?php endif; ?>
                    </td>
                    <td>
                        <div class="nexus-actions">
                            <a href="show.php?id=<?php echo $disease['id']; ?>" class="nexus-btn-icon view" title="Lihat"><i class="fas fa-eye"></i></a>
                            <a href="edit.php?id=<?php echo $disease['id']; ?>" class="nexus-btn-icon edit" title="Edit"><i class="fas fa-edit"></i></a>
                            <a href="javascript:void(0)" onclick="confirmToggleStatus(<?php echo $disease['id']; ?>, <?php echo $disease['is_active'] ? 'true' : 'false'; ?>)" class="nexus-btn-icon <?php echo $disease['is_active'] ? 'warning' : 'success'; ?>" title="<?php echo $disease['is_active'] ? 'Nonaktifkan' : 'Aktifkan'; ?>"><i class="fas fa-<?php echo $disease['is_active'] ? 'pause' : 'play'; ?>"></i></a>
                            <button onclick="confirmDelete(<?php echo $disease['id']; ?>)" class="nexus-btn-icon delete" title="Hapus"><i class="fas fa-trash"></i></button>
                        </div>
                    </td>
                </tr>
                <?php endforeach; ?>
                <?php if (empty($diseases)): ?>
                <tr>
                    <td colspan="8">
                        <div class="nexus-empty">
                            <div class="nexus-empty-icon"><i class="fas fa-disease"></i></div>
                            <div class="nexus-empty-title">Belum ada data penyakit</div>
                            <div class="nexus-empty-text">Tambahkan penyakit baru untuk memulai</div>
                            <a href="create.php" class="nexus-btn nexus-btn-primary nexus-btn-sm" style="margin-top: 1rem;">Tambah Penyakit</a>
                        </div>
                    </td>
                </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
    <?php if (!empty($diseases)): ?>
    <div class="nexus-table-footer">
        <div class="nexus-table-info">
            Menampilkan <strong><?php echo ($offset + 1); ?>-<?php echo min($offset + $per_page, $totalDiseases); ?></strong> dari <strong><?php echo $totalDiseases; ?></strong> data penyakit
            <?php if ($search || $status || $date_from || $date_to): ?>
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
<script src="<?php echo asset_url('js/admin-diseases.js'); ?>"></script>
