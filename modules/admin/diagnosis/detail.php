<?php
require_once __DIR__ . '/../../../includes/functions.php';
require_once __DIR__ . '/../../../modules/libraries/Auth.php';
require_once __DIR__ . '/../../../config/config.php';

$auth = new Auth();
$auth->requireAdmin();

$db = Database::getInstance()->getConnection();

$id = (int)($_GET['id'] ?? 0);
$stmt = $db->prepare("
    SELECT dr.*, d.disease_name, d.disease_code, d.description, d.solution, d.prevention,
           p.full_name as patient_name, p.medical_record_no, p.phone, p.age
    FROM diagnosis_results dr
    LEFT JOIN diseases d ON dr.disease_id = d.id
    LEFT JOIN patients p ON dr.patient_id = p.id
    WHERE dr.id = :id
");
$stmt->execute([':id' => $id]);
$diagnosis = $stmt->fetch();

if (!$diagnosis) {
    header('Location: index.php');
    exit;
}

$pageTitle = 'Detail Diagnosis';
$current_page = 'diagnosis';
require_once __DIR__ . '/../../../includes/header.php';
require_once __DIR__ . '/../../../includes/sidebar.php';
?>

<div class="nexus-page-header">
    <div>
        <h1 class="nexus-page-title"><i class="fas fa-stethoscope"></i> Detail Diagnosis</h1>
        <div class="nexus-breadcrumb">
            <a href="../dashboard.php">Dashboard</a> / <a href="index.php">Hasil Diagnosis</a> / <span>Detail</span>
        </div>
    </div>
    <div class="nexus-page-header-actions">
        <?php if ($diagnosis['approval_status'] == 'pending'): ?>
            <a href="approve.php?id=<?php echo $diagnosis['id']; ?>&action=approve" class="nexus-btn nexus-btn-success nexus-btn-sm" onclick="return confirm('Setujui diagnosis ini?')"><i class="fas fa-check"></i> Setujui</a>
            <a href="reject.php?id=<?php echo $diagnosis['id']; ?>&confirm=1" class="nexus-btn nexus-btn-error nexus-btn-sm" onclick="return confirm('Tolak diagnosis ini?')"><i class="fas fa-times"></i> Tolak</a>
        <?php endif; ?>
        <a href="print_single.php?id=<?php echo $diagnosis['id']; ?>" class="nexus-btn nexus-btn-outline nexus-btn-sm" target="_blank"><i class="fas fa-print"></i> Cetak</a>
        <a href="download_pdf.php?id=<?php echo $diagnosis['id']; ?>" class="nexus-btn nexus-btn-secondary nexus-btn-sm"><i class="fas fa-file-pdf"></i> Download PDF</a>
        <a href="index.php" class="nexus-btn nexus-btn-ghost nexus-btn-sm"><i class="fas fa-arrow-left"></i> Kembali</a>
    </div>
</div>

<div class="nexus-grid-2" style="margin-top: 1.5rem;">
    <!-- Main info card -->
    <div class="nexus-card" style="grid-column: 1 / -1;">
        <div class="nexus-card-body">
            <div class="nexus-flex-between" style="flex-wrap: wrap; gap: 1rem;">
                <h2 class="nexus-card-title">
                    <i class="fas fa-stethoscope" style="color: var(--color-primary);"></i>
                    <?php echo htmlspecialchars($diagnosis['disease_name'] ?? 'N/A'); ?>
                    <?php if (!empty($diagnosis['disease_code'])): ?>
                        <span class="nexus-badge nexus-badge-outline font-mono" style="font-size: 0.65rem; margin-left: 0.5rem;"><?php echo htmlspecialchars($diagnosis['disease_code']); ?></span>
                    <?php endif; ?>
                </h2>
                <div class="nexus-actions">
                    <?php
                    $badge = match($diagnosis['approval_status']) {
                        'approved' => 'nexus-badge-success',
                        'rejected' => 'nexus-badge-error',
                        default => 'nexus-badge-warning'
                    };
                    $label = match($diagnosis['approval_status']) {
                        'approved' => 'Disetujui',
                        'rejected' => 'Ditolak',
                        default => 'Menunggu'
                    };
                    ?>
                    <span class="nexus-badge <?php echo $badge; ?> nexus-badge-lg"><i class="fas fa-<?php echo $diagnosis['approval_status'] == 'approved' ? 'check' : ($diagnosis['approval_status'] == 'rejected' ? 'times' : 'clock'); ?>" style="font-size: 0.6rem;"></i> <?php echo $label; ?></span>
                </div>
            </div>
            <div class="nexus-info-grid" style="margin-top: 1rem;">
                <div class="nexus-info-item">
                    <i class="fas fa-user text-gray-400"></i>
                    <div>
                        <div class="nexus-info-label">Pasien</div>
                        <div class="nexus-info-value"><?php echo htmlspecialchars($diagnosis['patient_name'] ?? 'Anonim'); ?></div>
                    </div>
                </div>
                <div class="nexus-info-item">
                    <i class="fas fa-id-card text-gray-400"></i>
                    <div>
                        <div class="nexus-info-label">No. RM</div>
                        <div class="nexus-info-value"><?php echo htmlspecialchars($diagnosis['medical_record_no'] ?? '-'); ?></div>
                    </div>
                </div>
                <div class="nexus-info-item">
                    <i class="fas fa-phone text-gray-400"></i>
                    <div>
                        <div class="nexus-info-label">Telepon</div>
                        <div class="nexus-info-value"><?php echo htmlspecialchars($diagnosis['phone'] ?? '-'); ?></div>
                    </div>
                </div>
                <div class="nexus-info-item">
                    <i class="fas fa-birthday-cake text-gray-400"></i>
                    <div>
                        <div class="nexus-info-label">Usia</div>
                        <div class="nexus-info-value"><?php echo htmlspecialchars($diagnosis['age'] ?? '-'); ?> thn</div>
                    </div>
                </div>
                <div class="nexus-info-item">
                    <i class="fas fa-calendar text-gray-400"></i>
                    <div>
                        <div class="nexus-info-label">Tanggal</div>
                        <div class="nexus-info-value"><?php echo format_date($diagnosis['created_at']); ?></div>
                    </div>
                </div>
                <?php if (!empty($diagnosis['approved_at'])): ?>
                <div class="nexus-info-item">
                    <i class="fas fa-user-md text-gray-400"></i>
                    <div>
                        <div class="nexus-info-label">Diproses Pada</div>
                        <div class="nexus-info-value"><?php echo format_date($diagnosis['approved_at']); ?></div>
                    </div>
                </div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <?php if (!empty($diagnosis['description'])): ?>
    <div class="nexus-card">
        <div class="nexus-card-body">
            <h3 class="nexus-card-title text-lg"><i class="fas fa-info-circle" style="color: var(--color-info);"></i> Deskripsi</h3>
            <div class="nexus-box nexus-box-muted" style="margin-top: 0.75rem;">
                <?php echo nl2br(htmlspecialchars($diagnosis['description'])); ?>
            </div>
        </div>
    </div>
    <?php endif; ?>

    <?php if (!empty($diagnosis['solution'])): ?>
    <div class="nexus-card">
        <div class="nexus-card-body">
            <h3 class="nexus-card-title text-lg"><i class="fas fa-lightbulb" style="color: var(--color-warning);"></i> Solusi</h3>
            <div class="nexus-box nexus-box-warning" style="margin-top: 0.75rem;">
                <?php echo nl2br(htmlspecialchars($diagnosis['solution'])); ?>
            </div>
        </div>
    </div>
    <?php endif; ?>

    <?php if (!empty($diagnosis['prevention'])): ?>
    <div class="nexus-card">
        <div class="nexus-card-body">
            <h3 class="nexus-card-title text-lg"><i class="fas fa-shield-alt" style="color: var(--color-success);"></i> Pencegahan</h3>
            <div class="nexus-box nexus-box-success" style="margin-top: 0.75rem;">
                <?php echo nl2br(htmlspecialchars($diagnosis['prevention'])); ?>
            </div>
        </div>
    </div>
    <?php endif; ?>

    <?php if (!empty($diagnosis['selected_symptoms'])): ?>
    <div class="nexus-card" style="grid-column: 1 / -1;">
        <div class="nexus-card-body">
            <h3 class="nexus-card-title text-lg"><i class="fas fa-notes-medical" style="color: var(--color-primary);"></i> Gejala Terpilih</h3>
            <div class="nexus-badge-row" style="margin-top: 0.75rem;">
                <?php
                $symptoms = json_decode($diagnosis['selected_symptoms'], true) ?? [];
                if (is_array($symptoms)) {
                    foreach ($symptoms as $symptom):
                        $name = is_array($symptom) ? ($symptom['name'] ?? json_encode($symptom)) : $symptom;
                ?>
                    <span class="nexus-badge nexus-badge-primary"><i class="fas fa-check" style="font-size: 0.6rem;"></i> <?php echo htmlspecialchars($name); ?></span>
                <?php
                    endforeach;
                }
                ?>
            </div>
        </div>
    </div>
    <?php endif; ?>

    <?php if (!empty($diagnosis['anamnesis'])): ?>
    <div class="nexus-card" style="grid-column: 1 / -1;">
        <div class="nexus-card-body">
            <h3 class="nexus-card-title text-lg"><i class="fas fa-comment-medical" style="color: var(--color-secondary);"></i> Anamnesis</h3>
            <div class="nexus-box nexus-box-muted" style="margin-top: 0.75rem;">
                <?php echo nl2br(htmlspecialchars($diagnosis['anamnesis'])); ?>
            </div>
        </div>
    </div>
    <?php endif; ?>

    <?php if (!empty($diagnosis['matched_rules'])): ?>
    <div class="nexus-card" style="grid-column: 1 / -1;">
        <div class="nexus-card-body">
            <h3 class="nexus-card-title text-lg"><i class="fas fa-code-branch" style="color: var(--color-secondary);"></i> Aturan yang Terpenuhi</h3>
            <div class="nexus-badge-row" style="margin-top: 0.75rem;">
                <?php
                $rules = json_decode($diagnosis['matched_rules'], true) ?? [];
                if (is_array($rules)) {
                    foreach ($rules as $rule):
                        $code = is_array($rule) ? ($rule['rule_code'] ?? json_encode($rule)) : $rule;
                ?>
                    <span class="nexus-badge nexus-badge-secondary"><i class="fas fa-check" style="font-size: 0.6rem;"></i> <?php echo htmlspecialchars($code); ?></span>
                <?php
                    endforeach;
                }
                ?>
            </div>
        </div>
    </div>
    <?php endif; ?>

    <?php if (!empty($diagnosis['doctor_notes'])): ?>
    <div class="nexus-card" style="grid-column: 1 / -1;">
        <div class="nexus-card-body">
            <h3 class="nexus-card-title text-lg"><i class="fas fa-user-md" style="color: var(--color-info);"></i> Catatan Dokter</h3>
            <div class="nexus-box nexus-box-info" style="margin-top: 0.75rem;">
                <?php echo nl2br(htmlspecialchars($diagnosis['doctor_notes'])); ?>
            </div>
        </div>
    </div>
    <?php endif; ?>
</div>

<?php require_once __DIR__ . '/../../../includes/sidebar_end.php'; ?>
