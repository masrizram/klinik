<?php
$pageTitle = 'Detail Aturan';
$current_page = 'rules';

// Include config and libraries FIRST for session & DB access
require_once __DIR__ . '/../../../config/config.php';
require_once __DIR__ . '/../../../modules/libraries/Auth.php';

$auth = new Auth();
$auth->requireAdmin();

$db = Database::getInstance()->getConnection();

$id = (int)($_GET['id'] ?? 0);
$stmt = $db->prepare("
    SELECT r.*, d.disease_name, d.disease_code 
    FROM rules r 
    LEFT JOIN diseases d ON r.disease_id = d.id 
    WHERE r.id = :id
");
$stmt->execute([':id' => $id]);
$rule = $stmt->fetch();

if (!$rule) {
    Session::set('flash_message', 'Data aturan tidak ditemukan');
    Session::set('flash_type', 'error');
    header('Location: index.php');
    exit;
}

// Get related symptom count
$stmt = $db->prepare("SELECT COUNT(*) FROM rule_symptoms rs JOIN symptoms s ON rs.symptom_id = s.id WHERE rs.rule_id = :id AND s.is_active = 1");
$stmt->execute([':id' => $id]);
$symptomCount = $stmt->fetchColumn();

// Get related symptoms detail
$stmt = $db->prepare("
    SELECT s.symptom_code, s.symptom_name 
    FROM rule_symptoms rs 
    LEFT JOIN symptoms s ON rs.symptom_id = s.id 
    WHERE rs.rule_id = :rule_id 
    ORDER BY s.symptom_code ASC
");
$stmt->execute([':rule_id' => $id]);
$symptoms = $stmt->fetchAll();

// Render header and sidebar AFTER processing
require_once __DIR__ . '/../../../includes/header.php';
require_once __DIR__ . '/../../../includes/sidebar.php';
?>

<div class="nexus-page-header" style="margin-bottom: 1.5rem;">
    <div>
        <h1 class="nexus-page-title">Detail Aturan</h1>
        <div class="nexus-breadcrumb">
            <a href="../dashboard.php">Dashboard</a>
            <span>/</span>
            <a href="index.php">Aturan</a>
            <span>/</span>
            <span><?php echo htmlspecialchars($rule['rule_code']); ?></span>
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
                        <span class="nexus-badge nexus-badge-outline font-mono" style="font-size: 1.125rem; padding: 0.25rem 0.75rem;"><?php echo htmlspecialchars($rule['rule_code']); ?></span>
                    </div>
                    <h2 class="nexus-page-title" style="font-size: 1.5rem; margin: 0;">Aturan</h2>
                </div>
                <div>
                    <?php if ($rule['is_active']): ?>
                        <span class="nexus-badge nexus-badge-success" style="font-size: 0.875rem;"><i class="fas fa-check"></i> Aktif</span>
                    <?php else: ?>
                        <span class="nexus-badge nexus-badge-error" style="font-size: 0.875rem;"><i class="fas fa-times"></i> Nonaktif</span>
                    <?php endif; ?>
                </div>
            </div>
            
            <!-- Stats row -->
            <div class="d-flex gap-3" style="display: flex; gap: 1rem; flex-wrap: wrap;">
                <div class="flex items-center gap-3 p-3 rounded-lg" style="background: var(--color-base-200);">
                    <i class="fas fa-code-branch" style="color: var(--color-info); opacity: 0.5;"></i>
                    <div>
                        <div style="font-size: 0.75rem; color: var(--color-base-content); opacity: 0.6;">Gejala</div>
                        <div style="font-weight: 500;"><?php echo $symptomCount; ?> gejala</div>
                    </div>
                </div>
                <div class="flex items-center gap-3 p-3 rounded-lg" style="background: var(--color-base-200);">
                    <i class="fas fa-calendar-plus" style="color: var(--color-base-content); opacity: 0.5;"></i>
                    <div>
                        <div style="font-size: 0.75rem; color: var(--color-base-content); opacity: 0.6;">Tanggal Dibuat</div>
                        <div style="font-weight: 500;"><?php echo format_date($rule['created_at']); ?></div>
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
                <?php echo nl2br(htmlspecialchars($rule['description'] ?? 'Tidak tersedia')); ?>
            </div>
        </div>
    </div>

    <!-- Disease Reference -->
    <div class="nexus-card">
        <div class="nexus-card-body">
            <h3 style="font-size: 1.25rem; font-weight: 600; margin-bottom: 1rem;"><i class="fas fa-notes-medical" style="color: var(--color-warning);"></i> Terkait Penyakit</h3>
            <div class="flex items-center gap-3 flex-wrap">
                <span class="nexus-badge nexus-badge-outline font-mono text-sm">Penyakit: <?php echo htmlspecialchars($rule['disease_name'] ?? 'N/A'); ?></span>
                <span class="nexus-badge nexus-badge-outline font-mono text-sm">Kode: <?php echo htmlspecialchars($rule['disease_code'] ?? '-'); ?></span>
            </div>
        </div>
    </div>

    <!-- Symptoms -->
    <div class="nexus-card">
        <div class="nexus-card-body">
            <h3 style="font-size: 1.25rem; font-weight: 600; margin-bottom: 1rem;"><i class="fas fa-stethoscope" style="color: var(--color-primary);"></i> Gejala Terkait</h3>
            <div class="overflow-x-auto mt-4">
                <table class="nexus-table">
                    <thead>
                        <tr>
                            <th>Kode Gejala</th>
                            <th>Nama Gejala</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($symptoms as $symptom): ?>
                        <tr class="hover:bg-base-200/50 transition-colors">
                            <td><span class="nexus-badge nexus-badge-outline font-mono"><?php echo htmlspecialchars($symptom['symptom_code']); ?></span></td>
                            <td class="font-medium"><?php echo htmlspecialchars($symptom['symptom_name']); ?></td>
                        </tr>
                        <?php endforeach; ?>
                        <?php if (empty($symptoms)): ?>
                        <tr><td colspan="2" class="text-center py-12">
                            <div class="flex flex-col items-center gap-3 text-gray-400">
                                <i class="fas fa-inbox text-5xl"></i>
                                <span class="text-lg font-medium">Belum ada gejala terkait</span>
                            </div>
                        </td></tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <!-- Action buttons -->
    <div style="display: flex; gap: 0.75rem; padding-top: 1rem;">
        <a href="edit.php?id=<?php echo $rule['id']; ?>" class="nexus-btn nexus-btn-primary"><i class="fas fa-edit"></i> Edit</a>
        <a href="index.php" class="nexus-btn nexus-btn-ghost">Kembali</a>
    </div>
</div>

<?php require_once __DIR__ . '/../../../includes/sidebar_end.php'; ?>
