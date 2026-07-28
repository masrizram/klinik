<?php
$pageTitle = 'Detail Penyakit';
$current_page = 'diseases';

// Include config and libraries FIRST for session & DB access
require_once __DIR__ . '/../../../config/config.php';
require_once __DIR__ . '/../../../modules/libraries/Auth.php';

$auth = new Auth();
$auth->requireAdmin();

$db = Database::getInstance()->getConnection();

$id = (int)($_GET['id'] ?? 0);
$stmt = $db->prepare("SELECT * FROM diseases WHERE id = :id");
$stmt->execute([':id' => $id]);
$disease = $stmt->fetch();

if (!$disease) {
    Session::set('flash_message', 'Data penyakit tidak ditemukan');
    Session::set('flash_type', 'error');
    header('Location: index.php');
    exit;
}

// Get related statistics
$stmt = $db->prepare("SELECT COUNT(*) FROM rules WHERE disease_id = :id AND is_active = 1");
$stmt->execute([':id' => $id]);
$ruleCount = $stmt->fetchColumn();

$stmt = $db->prepare("SELECT COUNT(*) FROM diagnosis_results WHERE disease_id = :id");
$stmt->execute([':id' => $id]);
$diagnosisCount = $stmt->fetchColumn();

// Render header and sidebar AFTER processing
require_once __DIR__ . '/../../../includes/header.php';
require_once __DIR__ . '/../../../includes/sidebar.php';
?>

<div class="nexus-page-header" style="margin-bottom: 1.5rem;">
    <div>
        <h1 class="nexus-page-title">Detail Penyakit</h1>
        <div class="nexus-breadcrumb">
            <a href="../dashboard.php">Dashboard</a>
            <span>/</span>
            <a href="index.php">Penyakit</a>
            <span>/</span>
            <span><?php echo htmlspecialchars($disease['disease_name']); ?></span>
        </div>
    </div>
</div>

<div class="max-w-4xl space-y-6">
    <!-- Main Info Card -->
    <div class="nexus-card">
        <div class="nexus-card-body">
            <div class="flex items-start justify-between mb-4">
                <div class="flex items-center gap-4">
                    <div>
                        <span class="nexus-badge nexus-badge-outline font-mono" style="font-size: 1.125rem; padding: 0.25rem 0.75rem;"><?php echo htmlspecialchars($disease['disease_code']); ?></span>
                    </div>
                    <h2 class="nexus-page-title" style="font-size: 1.5rem; margin: 0;"><?php echo htmlspecialchars($disease['disease_name']); ?></h2>
                </div>
                <div>
                    <?php if ($disease['is_active']): ?>
                        <span class="nexus-badge nexus-badge-success" style="font-size: 0.875rem;"><i class="fas fa-check"></i> Aktif</span>
                    <?php else: ?>
                        <span class="nexus-badge nexus-badge-error" style="font-size: 0.875rem;"><i class="fas fa-times"></i> Nonaktif</span>
                    <?php endif; ?>
                </div>
            </div>
            
            <?php if ($disease['image']): ?>
            <div class="mb-4">
                <img src="/uploads/disease_images/<?php echo htmlspecialchars($disease['image']); ?>" class="max-w-xs w-full h-auto object-cover rounded-xl shadow-lg" style="border: 1px solid var(--color-base-300);" />
            </div>
            <?php endif; ?>
            
            <!-- Stats row -->
            <div class="d-flex gap-3" style="display: flex; gap: 1rem; flex-wrap: wrap;">
                <div class="flex items-center gap-3 p-3 rounded-lg" style="background: var(--color-base-200);">
                    <i class="fas fa-calendar-plus" style="color: var(--color-base-content); opacity: 0.5;"></i>
                    <div>
                        <div style="font-size: 0.75rem; color: var(--color-base-content); opacity: 0.6;">Tanggal Dibuat</div>
                        <div style="font-weight: 500;"><?php echo format_date($disease['created_at']); ?></div>
                    </div>
                </div>
                <?php if ($disease['updated_at']): ?>
                <div class="flex items-center gap-3 p-3 rounded-lg" style="background: var(--color-base-200);">
                    <i class="fas fa-calendar-check" style="color: var(--color-base-content); opacity: 0.5;"></i>
                    <div>
                        <div style="font-size: 0.75rem; color: var(--color-base-content); opacity: 0.6;">Terakhir Diperbarui</div>
                        <div style="font-weight: 500;"><?php echo format_date($disease['updated_at']); ?></div>
                    </div>
                </div>
                <?php endif; ?>
                <div class="flex items-center gap-3 p-3 rounded-lg" style="background: var(--color-base-200);">
                    <i class="fas fa-code-branch" style="color: var(--color-info); opacity: 0.5;"></i>
                    <div>
                        <div style="font-size: 0.75rem; color: var(--color-base-content); opacity: 0.6;">Rules</div>
                        <div style="font-weight: 500;"><?php echo $ruleCount; ?> rules</div>
                    </div>
                </div>
                <div class="flex items-center gap-3 p-3 rounded-lg" style="background: var(--color-base-200);">
                    <i class="fas fa-stethoscope" style="color: var(--color-warning); opacity: 0.5;"></i>
                    <div>
                        <div style="font-size: 0.75rem; color: var(--color-base-content); opacity: 0.6;">Diagnosis</div>
                        <div style="font-weight: 500;"><?php echo $diagnosisCount; ?>x diagnosis</div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Description -->
    <div class="nexus-card">
        <div class="nexus-card-body">
            <h3 style="font-size: 1.25rem; font-weight: 600; margin-bottom: 1rem;"><i class="fas fa-info-circle" style="color: var(--color-info);"></i> Deskripsi</h3>
            <div class="p-4 rounded-lg leading-relaxed" style="background: var(--color-base-200);">
                <?php echo nl2br(htmlspecialchars($disease['description'] ?? 'Tidak tersedia')); ?>
            </div>
        </div>
    </div>

    <!-- Solution -->
    <?php if (!empty($disease['solution'])): ?>
    <div class="nexus-card">
        <div class="nexus-card-body">
            <h3 style="font-size: 1.25rem; font-weight: 600; margin-bottom: 1rem;"><i class="fas fa-lightbulb" style="color: var(--color-warning);"></i> Solusi & Penanganan</h3>
            <div class="p-4 rounded-lg leading-relaxed" style="background: color-mix(in srgb, var(--color-warning) 8%, transparent); border: 1px solid color-mix(in srgb, var(--color-warning) 20%, transparent);">
                <?php echo nl2br(htmlspecialchars($disease['solution'])); ?>
            </div>
        </div>
    </div>
    <?php endif; ?>

    <!-- Prevention -->
    <?php if (!empty($disease['prevention'])): ?>
    <div class="nexus-card">
        <div class="nexus-card-body">
            <h3 style="font-size: 1.25rem; font-weight: 600; margin-bottom: 1rem;"><i class="fas fa-shield-alt" style="color: var(--color-success);"></i> Pencegahan</h3>
            <div class="p-4 rounded-lg leading-relaxed" style="background: color-mix(in srgb, var(--color-success) 8%, transparent); border: 1px solid color-mix(in srgb, var(--color-success) 20%, transparent);">
                <?php echo nl2br(htmlspecialchars($disease['prevention'])); ?>
            </div>
        </div>
    </div>
    <?php endif; ?>

    <!-- Action buttons -->
    <div style="display: flex; gap: 0.75rem; padding-top: 1rem;">
        <a href="edit.php?id=<?php echo $disease['id']; ?>" class="nexus-btn nexus-btn-primary"><i class="fas fa-edit"></i> Edit</a>
        <a href="index.php" class="nexus-btn nexus-btn-ghost">Kembali</a>
    </div>
</div>

<?php require_once __DIR__ . '/../../../includes/sidebar_end.php'; ?>