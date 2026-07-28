<?php
$pageTitle = 'Detail Pasien';
$current_page = 'patients';

// Include config and libraries FIRST for session & DB access
require_once __DIR__ . '/../../../config/config.php';
require_once __DIR__ . '/../../../modules/libraries/Auth.php';

$auth = new Auth();
$auth->requireAdmin();

$db = Database::getInstance()->getConnection();

$id = (int)($_GET['id'] ?? 0);
$stmt = $db->prepare("SELECT * FROM patients WHERE id = :id");
$stmt->execute([':id' => $id]);
$patient = $stmt->fetch();

if (!$patient) {
    Session::set('flash_message', 'Data pasien tidak ditemukan');
    Session::set('flash_type', 'error');
    header('Location: index.php');
    exit;
}

// Get related statistics
$stmt = $db->prepare("SELECT COUNT(*) FROM diagnosis_results WHERE patient_id = :id");
$stmt->execute([':id' => $id]);
$diagnosisCount = $stmt->fetchColumn();

// Render header and sidebar AFTER processing
require_once __DIR__ . '/../../../includes/header.php';
require_once __DIR__ . '/../../../includes/sidebar.php';
?>

<div class="nexus-page-header" style="margin-bottom: 1.5rem;">
    <div>
        <h1 class="nexus-page-title">Detail Pasien</h1>
        <div class="nexus-breadcrumb">
            <a href="../dashboard.php">Dashboard</a>
            <span>/</span>
            <a href="index.php">Pasien</a>
            <span>/</span>
            <span><?php echo htmlspecialchars($patient['full_name']); ?></span>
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
                        <span class="nexus-badge nexus-badge-outline font-mono" style="font-size: 1.125rem; padding: 0.25rem 0.75rem;"><?php echo htmlspecialchars($patient['medical_record_no']); ?></span>
                    </div>
                    <div class="nexus-table-avatar" style="width: 3rem; height: 3rem; font-size: 1.25rem; background: color-mix(in srgb, var(--color-primary) 15%, transparent); color: var(--color-primary);">
                        <?php echo strtoupper(substr($patient['full_name'], 0, 1)); ?>
                    </div>
                    <h2 class="nexus-page-title" style="font-size: 1.5rem; margin: 0;"><?php echo htmlspecialchars($patient['full_name']); ?></h2>
                </div>
                <div>
                    <span class="nexus-badge nexus-badge-neutral" style="font-size: 0.875rem;">
                        <i class="fas fa-<?php echo $patient['gender'] == 'L' ? 'mars' : 'venus'; ?>"></i>
                        <?php echo $patient['gender'] == 'L' ? 'Laki-laki' : 'Perempuan'; ?>
                    </span>
                </div>
            </div>

            <!-- Stats row -->
            <div class="d-flex gap-3" style="display: flex; gap: 1rem; flex-wrap: wrap;">
                <div class="flex items-center gap-3 p-3 rounded-lg" style="background: var(--color-base-200);">
                    <i class="fas fa-birthday-cake" style="color: var(--color-base-content); opacity: 0.5;"></i>
                    <div>
                        <div style="font-size: 0.75rem; color: var(--color-base-content); opacity: 0.6;">Tanggal Lahir</div>
                        <div style="font-weight: 500;"><?php echo htmlspecialchars($patient['birth_date'] ?? 'Tidak diisi'); ?></div>
                    </div>
                </div>
                <div class="flex items-center gap-3 p-3 rounded-lg" style="background: var(--color-base-200);">
                    <i class="fas fa-hourglass-half" style="color: var(--color-base-content); opacity: 0.5;"></i>
                    <div>
                        <div style="font-size: 0.75rem; color: var(--color-base-content); opacity: 0.6;">Usia</div>
                        <div style="font-weight: 500;"><?php echo $patient['age'] ?? '-'; ?> tahun</div>
                    </div>
                </div>
                <div class="flex items-center gap-3 p-3 rounded-lg" style="background: var(--color-base-200);">
                    <i class="fas fa-phone" style="color: var(--color-info); opacity: 0.5;"></i>
                    <div>
                        <div style="font-size: 0.75rem; color: var(--color-base-content); opacity: 0.6;">Telepon</div>
                        <div style="font-weight: 500;"><?php echo htmlspecialchars($patient['phone'] ?? '-'); ?></div>
                    </div>
                </div>
                <div class="flex items-center gap-3 p-3 rounded-lg" style="background: var(--color-base-200);">
                    <i class="fas fa-stethoscope" style="color: var(--color-success); opacity: 0.5;"></i>
                    <div>
                        <div style="font-size: 0.75rem; color: var(--color-base-content); opacity: 0.6;">Diagnosis</div>
                        <div style="font-weight: 500;"><?php echo $diagnosisCount; ?>x diagnosis</div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Contact & Address -->
    <div class="nexus-card">
        <div class="nexus-card-body">
            <h3 style="font-size: 1.25rem; font-weight: 600; margin-bottom: 1rem;"><i class="fas fa-map-marker-alt" style="color: var(--color-info);"></i> Alamat</h3>
            <div class="p-4 rounded-lg leading-relaxed" style="background: var(--color-base-200);">
                <?php echo nl2br(htmlspecialchars($patient['address'] ?? 'Tidak tersedia')); ?>
            </div>
        </div>
    </div>

    <!-- Allergies -->
    <?php if (!empty($patient['allergies'])): ?>
    <div class="nexus-card">
        <div class="nexus-card-body">
            <h3 style="font-size: 1.25rem; font-weight: 600; margin-bottom: 1rem;"><i class="fas fa-allergies" style="color: var(--color-error);"></i> Alergi</h3>
            <div class="p-4 rounded-lg leading-relaxed" style="background: color-mix(in srgb, var(--color-error) 8%, transparent); border: 1px solid color-mix(in srgb, var(--color-error) 20%, transparent);">
                <?php echo nl2br(htmlspecialchars($patient['allergies'])); ?>
            </div>
        </div>
    </div>
    <?php endif; ?>

    <!-- Medical History -->
    <?php if (!empty($patient['medical_history'])): ?>
    <div class="nexus-card">
        <div class="nexus-card-body">
            <h3 style="font-size: 1.25rem; font-weight: 600; margin-bottom: 1rem;"><i class="fas fa-notes-medical" style="color: var(--color-warning);"></i> Riwayat Medis</h3>
            <div class="p-4 rounded-lg leading-relaxed" style="background: color-mix(in srgb, var(--color-warning) 8%, transparent); border: 1px solid color-mix(in srgb, var(--color-warning) 20%, transparent);">
                <?php echo nl2br(htmlspecialchars($patient['medical_history'])); ?>
            </div>
        </div>
    </div>
    <?php endif; ?>

    <!-- Action buttons -->
    <div style="display: flex; gap: 0.75rem; padding-top: 1rem;">
        <a href="edit.php?id=<?php echo $patient['id']; ?>" class="nexus-btn nexus-btn-primary"><i class="fas fa-edit"></i> Edit</a>
        <a href="index.php" class="nexus-btn nexus-btn-ghost">Kembali</a>
    </div>
</div>

<?php require_once __DIR__ . '/../../../includes/sidebar_end.php'; ?>
