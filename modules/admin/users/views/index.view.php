<?php
// View: render halaman users (dipisah dari index.php untuk kemudahan baca).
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
            <i class="fas fa-users"></i>
        </div>
        <div class="nexus-stat-content">
            <div class="nexus-stat-label">Total User</div>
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
            <i class="fas fa-user-md"></i>
        </div>
        <div class="nexus-stat-content">
            <div class="nexus-stat-label">Dokter</div>
            <div class="nexus-stat-value"><?php echo $stats['doctors']; ?></div>
        </div>
    </div>
</div>

<!-- Filters -->
<div class="nexus-filters">
    <form method="GET" id="filterForm" style="display: flex; flex-direction: column; gap: 1rem; width: 100%;">
        <div style="display: flex; gap: 0.75rem; flex-wrap: wrap; align-items: end;">
            <div class="nexus-search-box" style="flex: 1; min-width: 250px;">
                <i class="fas fa-search"></i>
                <input type="text" name="search" id="searchInput" placeholder="Cari username atau nama..." value="<?php echo htmlspecialchars($search); ?>" autocomplete="off">
            </div>
            <select name="role" class="nexus-select-filter">
                <option value="">Semua Role</option>
                <option value="superadmin" <?php echo $role_filter === 'superadmin' ? 'selected' : ''; ?>>Superadmin</option>
                <option value="admin" <?php echo $role_filter === 'admin' ? 'selected' : ''; ?>>Admin</option>
                <option value="doctor" <?php echo $role_filter === 'doctor' ? 'selected' : ''; ?>>Dokter</option>
            </select>
            <select name="status" class="nexus-select-filter">
                <option value="">Semua Status</option>
                <option value="active" <?php echo $status === 'active' ? 'selected' : ''; ?>>Aktif</option>
                <option value="inactive" <?php echo $status === 'inactive' ? 'selected' : ''; ?>>Nonaktif</option>
            </select>
            <button type="submit" class="nexus-btn nexus-btn-primary"><i class="fas fa-filter"></i> Filter</button>
            <a href="index.php" class="nexus-btn nexus-btn-ghost"><i class="fas fa-times"></i> Reset</a>
        </div>
        <div style="display: flex; gap: 0.75rem; flex-wrap: wrap; align-items: center; padding-top: 0.5rem; border-top: 1px solid var(--color-base-300);">
            <a href="javascript:void(0)" onclick="openCreateModal()" class="nexus-btn nexus-btn-primary"><i class="fas fa-plus"></i> Tambah User</a>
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
            <span class="font-semibold" style="font-size: 0.9rem; color: var(--color-base-content);">User</span>
            <span class="nexus-toolbar-count"><?php echo $totalUsers; ?> total</span>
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
                    <th class="sortable <?php echo $sort == 'u.username' ? 'sort-' . strtolower($order) : ''; ?>" data-sort="u.username" onclick="toggleSort('u.username')">Username</th>
                    <th class="sortable <?php echo $sort == 'u.full_name' ? 'sort-' . strtolower($order) : ''; ?>" data-sort="u.full_name" onclick="toggleSort('u.full_name')">Nama Lengkap</th>
                    <th class="sortable <?php echo $sort == 'u.role' ? 'sort-' . strtolower($order) : ''; ?>" data-sort="u.role" onclick="toggleSort('u.role')">Role</th>
                    <th>Gender</th>
                    <th class="sortable <?php echo $sort == 'u.is_active' ? 'sort-' . strtolower($order) : ''; ?>" data-sort="u.is_active" onclick="toggleSort('u.is_active')">Status</th>
                    <th class="sortable <?php echo $sort == 'u.created_at' ? 'sort-' . strtolower($order) : ''; ?>" data-sort="u.created_at" onclick="toggleSort('u.created_at')">Tgl Daftar</th>
                    <th class="text-center">Aksi</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($users as $user): ?>
                <tr data-id="<?php echo $user['id']; ?>">
                    <td class="td-check">
                        <input type="checkbox" class="row-checkbox" value="<?php echo $user['id']; ?>" onchange="updateBulkBar()" <?php echo $user['id'] === ($_SESSION['user_id'] ?? 0) ? 'disabled title="Akun Anda sendiri"' : ''; ?>>
                    </td>
                    <td>
                        <span class="nexus-badge nexus-badge-outline font-mono inline-edit" data-id="<?php echo $user['id']; ?>" data-field="username" title="Klik untuk edit"><?php echo htmlspecialchars($user['username']); ?></span>
                    </td>
                    <td>
                        <div class="nexus-table-cell-title">
                            <div class="nexus-table-avatar" style="background: var(--color-secondary); color: #fff;">
                                <?php echo strtoupper(substr($user['full_name'], 0, 1)); ?>
                            </div>
                            <div>
                                <div class="nexus-table-name inline-edit" data-id="<?php echo $user['id']; ?>" data-field="full_name" title="Klik untuk edit"><?php echo htmlspecialchars($user['full_name']); ?></div>
                                <?php if (($user['id'] ?? 0) === ($_SESSION['user_id'] ?? 0)): ?>
                                    <div class="nexus-table-meta"><i class="fas fa-star" style="color: var(--color-warning);"></i> Anda</div>
                                <?php endif; ?>
                            </div>
                        </div>
                    </td>
                    <td>
                        <?php
                        $roleBadge = match($user['role']) {
                            'superadmin' => 'nexus-badge-error',
                            'admin' => 'nexus-badge-primary',
                            'doctor' => 'nexus-badge-info',
                            default => 'nexus-badge-outline'
                        };
                        ?>
                        <span class="nexus-badge <?php echo $roleBadge; ?>"><?php echo ucfirst($user['role']); ?></span>
                    </td>
                    <td>
                        <?php if (($user['gender'] ?? '') === 'male'): ?>
                            <span class="nexus-badge nexus-badge-info"><i class="fas fa-mars"></i> L</span>
                        <?php elseif (($user['gender'] ?? '') === 'female'): ?>
                            <span class="nexus-badge nexus-badge-error"><i class="fas fa-venus"></i> P</span>
                        <?php else: ?>
                            <span class="nexus-table-meta">-</span>
                        <?php endif; ?>
                    </td>
                    <td>
                        <?php if ($user['is_active']): ?>
                            <span class="nexus-badge nexus-badge-success"><i class="fas fa-check" style="font-size: 0.6rem;"></i> Aktif</span>
                        <?php else: ?>
                            <span class="nexus-badge nexus-badge-error"><i class="fas fa-times" style="font-size: 0.6rem;"></i> Nonaktif</span>
                        <?php endif; ?>
                    </td>
                    <td class="nexus-table-meta"><?php echo date('d/m/Y', strtotime($user['created_at'])); ?></td>
                    <td>
                        <div class="nexus-actions">
                            <?php if (($user['id'] ?? 0) !== ($_SESSION['user_id'] ?? 0)): ?>
                                <a href="javascript:void(0)" onclick="confirmToggleStatus(<?php echo $user['id']; ?>, <?php echo $user['is_active'] ? 'true' : 'false'; ?>)" class="nexus-btn-icon <?php echo $user['is_active'] ? 'warning' : 'success'; ?>" title="<?php echo $user['is_active'] ? 'Nonaktifkan' : 'Aktifkan'; ?>"><i class="fas fa-<?php echo $user['is_active'] ? 'pause' : 'play'; ?>"></i></a>
                                <button onclick="confirmDelete(<?php echo $user['id']; ?>)" class="nexus-btn-icon delete" title="Hapus"><i class="fas fa-trash"></i></button>
                            <?php else: ?>
                                <span class="nexus-table-meta">—</span>
                            <?php endif; ?>
                        </div>
                    </td>
                </tr>
                <?php endforeach; ?>
                <?php if (empty($users)): ?>
                <tr>
                    <td colspan="7">
                        <div class="nexus-empty">
                            <div class="nexus-empty-icon"><i class="fas fa-user-shield"></i></div>
                            <div class="nexus-empty-title">Belum ada user</div>
                            <div class="nexus-empty-text">Tambahkan user baru untuk memulai</div>
                            <a href="javascript:void(0)" onclick="openCreateModal()" class="nexus-btn nexus-btn-primary nexus-btn-sm" style="margin-top: 1rem;">Tambah User</a>
                        </div>
                    </td>
                </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
    <?php if (!empty($users)): ?>
    <div class="nexus-table-footer">
        <div class="nexus-table-info">
            Menampilkan <strong><?php echo ($offset + 1); ?>-<?php echo min($offset + $per_page, $totalUsers); ?></strong> dari <strong><?php echo $totalUsers; ?></strong> data user
            <?php if ($search || $role_filter || $status): ?>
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

<!-- Modal Tambah User -->
<div id="createModal" class="nexus-modal" style="display:none; position:fixed; inset:0; background:rgba(0,0,0,0.5); z-index:1000; align-items:center; justify-content:center;">
    <div class="nexus-modal-box" style="background:var(--color-base-100); width:90%; max-width:480px; border-radius:1rem; padding:1.5rem; box-shadow:0 20px 60px rgba(0,0,0,0.3);">
        <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:1rem;">
            <h3 style="margin:0; font-size:1.1rem; color:var(--color-base-content);"><i class="fas fa-user-plus" style="color:var(--color-primary);"></i> Tambah User Baru</h3>
            <button onclick="closeCreateModal()" style="background:none; border:none; font-size:1.4rem; cursor:pointer; color:var(--color-base-content);">&times;</button>
        </div>
        <form id="createForm">
            <div style="margin-bottom:0.75rem;">
                <label style="font-size:0.8rem; opacity:0.8;">Username <span style="color:var(--color-error);">*</span></label>
                <input type="text" name="username" id="cu_username" class="nexus-input" placeholder="username (tanpa spasi)" required>
            </div>
            <div style="margin-bottom:0.75rem;">
                <label style="font-size:0.8rem; opacity:0.8;">Nama Lengkap <span style="color:var(--color-error);">*</span></label>
                <input type="text" name="full_name" id="cu_name" class="nexus-input" placeholder="Nama lengkap" required>
            </div>
            <div style="margin-bottom:0.75rem;">
                <label style="font-size:0.8rem; opacity:0.8;">Password <span style="color:var(--color-error);">*</span></label>
                <input type="password" name="password" id="cu_pass" class="nexus-input" placeholder="Minimal 6 karakter" required>
            </div>
            <div style="margin-bottom:0.75rem;">
                <label style="font-size:0.8rem; opacity:0.8;">Jenis Kelamin</label>
                <select name="gender" id="cu_gender" class="nexus-input">
                    <option value="">- Tidak diisi -</option>
                    <option value="male">Laki-laki</option>
                    <option value="female">Perempuan</option>
                </select>
            </div>
            <div style="margin-bottom:0.75rem;">
                <label style="font-size:0.8rem; opacity:0.8;">Role</label>
                <select name="role" id="cu_role" class="nexus-input">
                    <option value="doctor">Dokter</option>
                    <option value="admin">Admin</option>
                    <option value="superadmin">Superadmin</option>
                </select>
            </div>
            <div style="margin-bottom:1rem;">
                <label style="font-size:0.8rem; opacity:0.8; display:flex; gap:0.5rem; align-items:center;">
                    <input type="checkbox" name="is_active" id="cu_active" checked> Aktifkan langsung
                </label>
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
<script src="<?php echo asset_url('js/admin-users.js'); ?>"></script>
