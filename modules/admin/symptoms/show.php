<?php
$pageTitle = 'Detail Gejala';
$current_page = 'symptoms';
require_once __DIR__ . '/../../../config/config.php';
require_once __DIR__ . '/../../../modules/libraries/Auth.php';

$auth = new Auth();
$auth->requireAdmin();
$db = Database::getInstance()->getConnection();

$id = (int)($_GET['id'] ?? 0);
$stmt = $db->prepare("SELECT * FROM symptoms WHERE id = :id");
$stmt->execute([':id' => $id]);
$symptom = $stmt->fetch();

if (!$symptom) {
    Session::set('flash_message', 'Data gejala tidak ditemukan');
    Session::set('flash_type', 'error');
    header('Location: index.php');
    exit;
}

$stmt = $db->prepare("SELECT COUNT(*) FROM rule_symptoms WHERE symptom_id = :id");
$stmt->execute([':id' => $id]);
$ruleCount = $stmt->fetchColumn();

$stmt = $db->prepare("SELECT COUNT(*) FROM symptom_contradictions WHERE symptom_id_a = :id OR symptom_id_b = :id");
$stmt->execute([':id' => $id]);
$contradictionCount = $stmt->fetchColumn();

require_once __DIR__ . '/../../../includes/header.php';
require_once __DIR__ . '/../../../includes/sidebar.php';
?>
<div class="nexus-page-header" style="margin-bottom: 1.5rem;">
    <div>
        <h1 class="nexus-page-title">Detail Gejala</h1>
        <div class="nexus-breadcrumb">
            <a href="../dashboard.php">Dashboard</a><span>/</span>
            <a href="index.php">Gejala</a><span>/</span>
            <span><?php echo htmlspecialchars($symptom['symptom_name']); ?></span>
        </div>
    </div>
</div>
<div class="max-w-4xl space-y-6">
    <div class="nexus-card">
        <div class="nexus-card-body">
            <div class="flex items-start justify-between mb-4">
                <div class="flex items-center gap-4">
                    <div>
                        <span class="nexus-badge nexus-badge-outline font-mono" style="font-size: 1.125rem; padding: 0.25rem 0.75rem;"><?php echo htmlspecialchars($symptom['symptom_code']); ?></span>
                    </div>
                    <h2 class="nexus-page-title" style="font-size: 1.5rem; margin: 0;"><?php echo htmlspecialchars($symptom['symptom_name']); ?></h2>
                </div>
                <div>
                    <?php if ($symptom['is_active']): ?>
                        <span class="nexus-badge nexus-badge-success" style="font-size: 0.875rem;"><i class="fas fa-check"></i> Aktif</span>
                    <?php else: ?>
                        <span class="nexus-badge nexus-badge-error" style="font-size: 0.875rem;"><i class="fas fa-times"></i> Nonaktif</span>
                    <?php endif; ?>
                </div>
            </div>
            <div class="d-flex gap-3" style="display: flex; gap: 1rem; flex-wrap: wrap;">
                <div class="flex items-center gap-3 p-3 rounded-lg" style="background: var(--color-base-200);">
                    <i class="fas fa-calendar-plus" style="color: var(--color-base-content); opacity: 0.5;"></i>
                    <div>
                        <div style="font-size: 0.75rem; color: var(--color-base-content); opacity: 0.6;">Tanggal Dibuat</div>
                        <div style="font-weight: 500;"><?php echo format_date($symptom['created_at']); ?></div>
                    </div>
                </div>
                <div class="flex items-center gap-3 p-3 rounded-lg" style="background: var(--color-base-200);">
                    <i class="fas fa-code-branch" style="color: var(--color-info); opacity: 0.5;"></i>
                    <div>
                        <div style="font-size: 0.75rem; color: var(--color-base-content); opacity: 0.6;">Rules</div>
                        <div style="font-weight: 500;"><?php echo $ruleCount; ?> rules</div>
                    </div>
                </div>
                <div class="flex items-center gap-3 p-3 rounded-lg" style="background: var(--color-base-200);">
                    <i class="fas fa-exclamation-triangle" style="color: var(--color-warning); opacity: 0.5;"></i>
                    <div>
                        <div style="font-size: 0.75rem; color: var(--color-base-content); opacity: 0.6;">Kontradiksi</div>
                        <div style="font-weight: 500;"><?php echo $contradictionCount; ?>x</div>
                    </div>
                </div>
                <div class="flex items-center gap-3 p-3 rounded-lg" style="background: var(--color-base-200);">
                    <i class="fas fa-tag" style="color: var(--color-secondary); opacity: 0.5;"></i>
                    <div>
                        <div style="font-size: 0.75rem; color: var(--color-base-content); opacity: 0.6;">Kategori</div>
                        <div style="font-weight: 500;"><?php echo htmlspecialchars($symptom['category'] ?? 'umum'); ?></div>
                    </div>
                </div>
                <div class="flex items-center gap-3 p-3 rounded-lg" style="background: var(--color-base-200);">
                    <i class="fas fa-weight" style="color: var(--color-accent); opacity: 0.5;"></i>
                    <div>
                        <div style="font-size: 0.75rem; color: var(--color-base-content); opacity: 0.6;">Bobot</div>
                        <div style="font-weight: 500;"><?php echo htmlspecialchars($symptom['weight'] ?? '1'); ?></div>
                    </div>
                </div>
                <div class="flex items-center gap-3 p-3 rounded-lg" style="background: var(--color-base-200);">
                    <i class="fas fa-cube" style="color: var(--color-primary); opacity: 0.5;"></i>
                    <div>
                        <div style="font-size: 0.75rem; color: var(--color-base-content); opacity: 0.6;">Tipe</div>
                        <div style="font-weight: 500;"><?php echo $symptom['symptom_type'] === 'mayor' ? 'Mayor' : 'Minor'; ?></div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <div class="nexus-card">
        <div class="nexus-card-body">
            <h3 style="font-size: 1.25rem; font-weight: 600; margin-bottom: 1rem;"><i class="fas fa-info-circle" style="color: var(--color-info);"></i> Deskripsi</h3>
            <div class="p-4 rounded-lg leading-relaxed" style="background: var(--color-base-200);">
                <?php echo nl2br(htmlspecialchars($symptom['description'] ?? 'Tidak tersedia')); ?>
            </div>
        </div>
    </div>
    <div style="display: flex; gap: 0.75rem; padding-top: 1rem;">
        <a href="edit.php?id=<?php echo $symptom['id']; ?>" class="nexus-btn nexus-btn-primary"><i class="fas fa-edit"></i> Edit</a>
        <a href="index.php" class="nexus-btn nexus-btn-ghost">Kembali</a>
    </div>
</div>
<?php require_once __DIR__ . '/../../../includes/sidebar_end.php'; ?>
