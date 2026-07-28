<nav class="navbar glass bg-base-100/80 shadow-md px-4 lg:px-6 sticky top-0 z-50 border-b border-base-200/50">
    <div class="navbar-start">
        <div class="dropdown">
            <div tabindex="0" role="button" class="btn btn-ghost lg:hidden">
                <i class="fas fa-bars text-xl"></i>
            </div>
            <ul tabindex="0" class="menu menu-sm dropdown-content mt-3 z-[1] p-2 shadow-xl bg-base-100 rounded-box w-52 border border-base-200">
                <li><a href="<?php echo base_url(''); ?>"><i class="fas fa-home"></i> Beranda</a></li>
                <li><a href="<?php echo base_url('modules/expert/diagnose.php'); ?>"><i class="fas fa-stethoscope"></i> Diagnosis</a></li>
                <li><a href="<?php echo base_url('modules/expert/education.php'); ?>"><i class="fas fa-book-medical"></i> Edukasi</a></li>
                <?php if (isset($_SESSION['user_id'])): ?>
                    <li><a href="<?php echo base_url('modules/admin/dashboard.php'); ?>"><i class="fas fa-tachometer-alt"></i> Dashboard</a></li>
                    <li><a href="<?php echo base_url('modules/auth/logout.php'); ?>"><i class="fas fa-sign-out-alt"></i> Logout</a></li>
                <?php endif; ?>
            </ul>
        </div>
        <a href="<?php echo base_url(''); ?>" class="btn btn-ghost text-xl gap-2 px-2">
            <i class="fas fa-tooth text-primary text-2xl"></i>
            <span class="font-bold hidden sm:inline text-primary tracking-tight">KPRJ Abdullah</span>
        </a>
    </div>
    
    <div class="navbar-center hidden lg:flex">
        <ul class="menu menu-horizontal px-1 gap-1">
            <li><a href="<?php echo base_url(''); ?>" class="<?php echo ($pageTitle ?? '') == 'Beranda' ? 'active' : ''; ?>">
                <i class="fas fa-home"></i> Beranda
            </a></li>
            <li><a href="<?php echo base_url('modules/expert/diagnose.php'); ?>" class="<?php echo ($pageTitle ?? '') == 'Diagnosis Penyakit Gigi' ? 'active' : ''; ?>">
                <i class="fas fa-stethoscope"></i> Diagnosis
            </a></li>
            <li><a href="<?php echo base_url('modules/expert/education.php'); ?>" class="<?php echo ($pageTitle ?? '') == 'Edukasi Penyakit Gigi' ? 'active' : ''; ?>">
                <i class="fas fa-book-medical"></i> Edukasi
            </a></li>
        </ul>
    </div>
    
    <div class="navbar-end gap-2">
        <label class="swap swap-rotate cursor-pointer">
            <input type="checkbox" class="theme-controller" value="dark" />
            <i class="fas fa-sun swap-on text-lg text-warning"></i>
            <i class="fas fa-moon swap-off text-lg text-primary"></i>
        </label>
        
        <?php if (isset($_SESSION['user_id'])): 
            $db = Database::getInstance()->getConnection();
            $pendingCount = 0;
            $stmt = $db->prepare("SELECT COUNT(*) as total FROM diagnosis_results WHERE approval_status = 'pending'");
            $stmt->execute();
            $pendingCount = $stmt->fetch()['total'];

            $stmt = $db->prepare("SELECT dr.*, d.disease_name FROM diagnosis_results dr LEFT JOIN diseases d ON dr.disease_id = d.id WHERE dr.approval_status = 'pending' ORDER BY dr.created_at DESC LIMIT 5");
            $stmt->execute();
            $notifications = $stmt->fetchAll();
        ?>
            <div class="dropdown dropdown-end">
                <div tabindex="0" role="button" class="btn btn-ghost btn-circle relative">
                    <i class="fas fa-bell text-lg"></i>
                    <?php if ($pendingCount > 0): ?>
                    <span class="absolute -top-1 -right-1 badge badge-error badge-sm animate-pulse"><?php echo $pendingCount; ?></span>
                    <?php endif; ?>
                </div>
                <ul tabindex="0" class="menu menu-sm dropdown-content mt-3 z-[1] p-2 shadow-xl bg-base-100 rounded-box w-80 border border-base-200">
                    <li class="menu-title">
                        <span class="flex justify-between items-center">
                            <span>Notifikasi</span>
                            <?php if ($pendingCount > 0): ?>
                                <span class="badge badge-error badge-sm"><?php echo $pendingCount; ?> pending</span>
                            <?php endif; ?>
                        </span>
                    </li>
                    <?php if (empty($notifications)): ?>
                    <li><div class="text-center py-4 text-gray-400 text-sm">
                        <i class="fas fa-check-circle text-2xl mb-2 text-success"></i>
                        <p>Tidak ada notifikasi baru</p>
                    </div></li>
                    <?php endif; ?>
                    <?php foreach ($notifications as $notif): ?>
                    <li>
                        <a href="<?php echo base_url('modules/admin/diagnosis/index.php'); ?>" class="flex flex-col gap-1 p-3 rounded-lg hover:bg-base-200/50 transition-colors">
                            <div class="flex items-center gap-2">
                                <span class="badge badge-warning badge-xs">Menunggu</span>
                                <span class="text-xs text-gray-400"><?php echo date('d/m/Y H:i', strtotime($notif['created_at'])); ?></span>
                            </div>
                            <div class="text-sm font-medium">
                                <?php echo htmlspecialchars($notif['patient_name'] ?: 'Pasien anonim'); ?>
                                <span class="text-primary"> → </span>
                                <?php echo htmlspecialchars($notif['disease_name'] ?? 'N/A'); ?>
                            </div>
                        </a>
                    </li>
                    <?php endforeach; ?>
                    <?php if (!empty($notifications)): ?>
                    <li class="mt-1">
                        <a href="<?php echo base_url('modules/admin/diagnosis/index.php'); ?>" class="btn btn-ghost btn-sm btn-block gap-2">
                            <span>Lihat Semua</span>
                            <i class="fas fa-arrow-right text-xs"></i>
                        </a>
                    </li>
                    <?php endif; ?>
                </ul>
            </div>

            <div class="dropdown dropdown-end">
                <div tabindex="0" role="button" class="btn btn-ghost btn-circle avatar">
                    <div class="w-10 rounded-full bg-gradient-to-br from-primary to-secondary text-primary-content flex items-center justify-center shadow-md">
                        <span class="text-lg font-bold"><?php echo strtoupper(substr($_SESSION['full_name'] ?? 'U', 0, 1)); ?></span>
                    </div>
                </div>
                <ul tabindex="0" class="menu menu-sm dropdown-content mt-3 z-[1] p-2 shadow-xl bg-base-100 rounded-box w-52 border border-base-200">
                    <li class="menu-title">
                        <span><?php echo htmlspecialchars($_SESSION['full_name'] ?? 'User'); ?></span>
                    </li>
                    <li><a href="<?php echo base_url('modules/admin/dashboard.php'); ?>"><i class="fas fa-tachometer-alt"></i> Dashboard</a></li>
                    <li><a href="<?php echo base_url('modules/auth/logout.php'); ?>" class="text-error"><i class="fas fa-sign-out-alt"></i> Logout</a></li>
                </ul>
            </div>
        <?php else: ?>
            <a href="<?php echo base_url('modules/auth/login.php'); ?>" class="btn btn-primary btn-sm gap-2">
                <i class="fas fa-sign-in-alt"></i> Login
            </a>
        <?php endif; ?>
    </div>
</nav>
