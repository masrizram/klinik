<?php
if (!isset($_SESSION['user_id'])) {
    header('Location: ' . base_url('modules/auth/login.php'));
    exit;
}
?>
<!-- Mobile Header -->
<div class="nexus-mobile-header">
    <button class="nexus-mobile-menu-btn" onclick="toggleSidebar()">
        <i class="fas fa-bars"></i>
    </button>
    <span class="nexus-mobile-title"><?php echo APP_NAME; ?></span>
</div>

<!-- Sidebar Overlay (mobile) -->
<div class="nexus-sidebar-overlay" id="sidebarOverlay" onclick="toggleSidebar()"></div>

<!-- Sidebar -->
<aside class="nexus-sidebar" id="nexusSidebar">
    <!-- Header -->
    <div class="nexus-sidebar-header">
        <div class="nexus-sidebar-logo">
            <i class="fas fa-tooth"></i>
        </div>
        <div class="nexus-sidebar-brand">
            KPRJ Abdullah
            <small>Panel Administrator</small>
        </div>
    </div>

    <!-- Navigation -->
    <nav class="nexus-nav">
        <div class="nexus-nav-section">Utama</div>
        <a href="<?php echo base_url('modules/admin/dashboard.php'); ?>" class="nexus-nav-item <?php echo ($current_page ?? '') == 'dashboard' ? 'active' : ''; ?>">
            <i class="fas fa-tachometer-alt"></i> Dashboard
        </a>

        <div class="nexus-nav-section">Master Data</div>
        <a href="<?php echo base_url('modules/admin/diseases/index.php'); ?>" class="nexus-nav-item <?php echo ($current_page ?? '') == 'diseases' ? 'active' : ''; ?>">
            <i class="fas fa-disease"></i> Penyakit
        </a>
        <a href="<?php echo base_url('modules/admin/symptoms/index.php'); ?>" class="nexus-nav-item <?php echo ($current_page ?? '') == 'symptoms' ? 'active' : ''; ?>">
            <i class="fas fa-notes-medical"></i> Gejala
        </a>
        <a href="<?php echo base_url('modules/admin/rules/index.php'); ?>" class="nexus-nav-item <?php echo ($current_page ?? '') == 'rules' ? 'active' : ''; ?>">
            <i class="fas fa-code-branch"></i> Aturan (Rules)
        </a>

        <div class="nexus-nav-section">Klinik</div>
        <a href="<?php echo base_url('modules/admin/patients/index.php'); ?>" class="nexus-nav-item <?php echo ($current_page ?? '') == 'patients' ? 'active' : ''; ?>">
            <i class="fas fa-users"></i> Pasien
        </a>
        <a href="<?php echo base_url('modules/admin/diagnosis/index.php'); ?>" class="nexus-nav-item <?php echo ($current_page ?? '') == 'diagnosis' ? 'active' : ''; ?>">
            <i class="fas fa-stethoscope"></i> Hasil Diagnosis
            <?php
            try {
                $notifDb = Database::getInstance()->getConnection();
                $notifStmt = $notifDb->query("SELECT COUNT(*) as total FROM diagnosis_results WHERE approval_status = 'pending'");
                $pendingCount = $notifStmt->fetch()['total'];
                if ($pendingCount > 0): ?>
                    <span class="badge badge-error badge-sm ml-auto"><?php echo $pendingCount; ?></span>
                <?php endif;
            } catch (Exception $e) {
                // Silently fail
            }
            ?>
        </a>
        <a href="<?php echo base_url('modules/admin/queue/index.php'); ?>" class="nexus-nav-item <?php echo ($current_page ?? '') == 'queue' ? 'active' : ''; ?>">
            <i class="fas fa-list-ol"></i> Antrian
        </a>
        <a href="<?php echo base_url('modules/admin/reports/index.php'); ?>" class="nexus-nav-item <?php echo ($current_page ?? '') == 'reports' ? 'active' : ''; ?>">
            <i class="fas fa-chart-bar"></i> Laporan
        </a>

        <div class="nexus-nav-section">Akun</div>
        <a href="<?php echo base_url('modules/admin/users/index.php'); ?>" class="nexus-nav-item <?php echo ($current_page ?? '') == 'users' ? 'active' : ''; ?>">
            <i class="fas fa-user-shield"></i> Manajemen User
        </a>
        <a href="<?php echo base_url('modules/auth/logout.php'); ?>" class="nexus-nav-item" style="color: var(--color-error); opacity: 0.7;">
            <i class="fas fa-sign-out-alt"></i> Logout
        </a>
    </nav>

    <!-- Footer / User Card -->
    <div class="nexus-sidebar-footer">
        <div class="nexus-user-card">
            <div class="nexus-user-avatar">
                <?php echo strtoupper(substr($_SESSION['full_name'] ?? 'U', 0, 1)); ?>
            </div>
            <div class="nexus-user-info">
                <div class="nexus-user-name"><?php echo htmlspecialchars($_SESSION['full_name'] ?? 'User'); ?></div>
                <div class="nexus-user-role">Administrator</div>
            </div>
        </div>
    </div>
</aside>

<!-- Main Content Wrapper -->
<div class="nexus-main">
    <div class="nexus-content">

