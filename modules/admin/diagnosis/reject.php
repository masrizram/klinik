<?php
require_once __DIR__ . '/../../../config/config.php';
require_once __DIR__ . '/../../../modules/libraries/Auth.php';

$auth = new Auth();
$auth->requireAdmin();

$db = Database::getInstance()->getConnection();

$id = (int)($_GET['id'] ?? 0);
$stmt = $db->prepare("SELECT * FROM diagnosis_results WHERE id = :id");
$stmt->execute([':id' => $id]);
$diagnosis = $stmt->fetch();

if (!$diagnosis) {
    header('Location: index.php');
    exit;
}

// Handle direct rejection via GET (for the icon button in the table)
if (isset($_GET['confirm']) && $_GET['confirm'] == '1') {
    $stmt = $db->prepare("
        UPDATE diagnosis_results
        SET approval_status = 'rejected', approved_by = :user_id, approved_at = NOW()
        WHERE id = :id
    ");
    $stmt->execute([
        ':user_id' => $_SESSION['user_id'],
        ':id' => $id
    ]);
    header('Location: index.php?rejected=1');
    exit;
}

if (isset($_POST['reject'])) {
    $doctor_notes = trim($_POST['doctor_notes'] ?? '');
    $correct_disease = (int)($_POST['correct_disease'] ?? 0);
    $stmt = $db->prepare("
        UPDATE diagnosis_results
        SET approval_status = 'rejected', approved_by = :user_id, approved_at = NOW(), doctor_notes = :notes" . ($correct_disease ? ", disease_id = :disease" : "") . "
        WHERE id = :id
    ");
    $params = [
        ':user_id' => $_SESSION['user_id'],
        ':notes' => $doctor_notes,
        ':id' => $id
    ];
    if ($correct_disease) {
        $params[':disease'] = $correct_disease;
    }
    $stmt->execute($params);
    header('Location: index.php?rejected=1');
    exit;
}

$diseases = $db->query("SELECT * FROM diseases WHERE is_active = 1 ORDER BY disease_name")->fetchAll();
$csrf = csrf_token();

$pageTitle = 'Tolak Diagnosis';
$current_page = 'diagnosis';
require_once __DIR__ . '/../../../includes/header.php';
require_once __DIR__ . '/../../../includes/sidebar.php';
?>

<div class="nexus-page-header">
    <div>
        <h1 class="nexus-page-title"><i class="fas fa-times-circle"></i> Tolak Diagnosis</h1>
        <div class="nexus-breadcrumb">
            <a href="../dashboard.php">Dashboard</a> / <a href="index.php">Hasil Diagnosis</a> / <span>Tolak</span>
        </div>
    </div>
    <div class="nexus-page-header-actions">
        <a href="index.php" class="nexus-btn nexus-btn-ghost nexus-btn-sm"><i class="fas fa-arrow-left"></i> Kembali</a>
    </div>
</div>

<div class="nexus-card" style="max-width: 720px; margin-top: 1.5rem;">
    <div class="nexus-card-body">
        <div class="nexus-box nexus-box-warning" style="display: flex; gap: 0.75rem; align-items: flex-start;">
            <i class="fas fa-exclamation-triangle" style="margin-top: 0.15rem;"></i>
            <div>
                <div class="nexus-card-title" style="margin-bottom: 0.25rem;">Konfirmasi Penolakan</div>
                <div style="font-size: 0.875rem;">Anda akan menolak diagnosis untuk <strong><?php echo htmlspecialchars($diagnosis['patient_name']); ?></strong> dengan penyakit <strong><?php echo htmlspecialchars($diagnosis['disease_name'] ?? 'N/A'); ?></strong></div>
            </div>
        </div>

        <div class="nexus-info-grid" style="margin: 1.25rem 0;">
            <div class="nexus-info-item">
                <i class="fas fa-user"></i>
                <div>
                    <div class="nexus-info-label">Pasien</div>
                    <div class="nexus-info-value"><?php echo htmlspecialchars($diagnosis['patient_name']); ?></div>
                </div>
            </div>
            <div class="nexus-info-item">
                <i class="fas fa-stethoscope"></i>
                <div>
                    <div class="nexus-info-label">Diagnosis</div>
                    <div class="nexus-info-value"><?php echo htmlspecialchars($diagnosis['disease_name'] ?? 'N/A'); ?></div>
                </div>
            </div>
            <div class="nexus-info-item">
                <i class="fas fa-calendar"></i>
                <div>
                    <div class="nexus-info-label">Tanggal</div>
                    <div class="nexus-info-value"><?php echo format_date($diagnosis['created_at']); ?></div>
                </div>
            </div>
        </div>

        <form method="POST">
            <input type="hidden" name="csrf_token" value="<?php echo $csrf; ?>">
            <div class="nexus-form-group">
                <label class="nexus-form-label">Catatan Dokter (Opsional)</label>
                <textarea name="doctor_notes" class="nexus-textarea" rows="4" placeholder="Berikan alasan penolakan..."><?php echo htmlspecialchars($_POST['doctor_notes'] ?? ''); ?></textarea>
            </div>
            <div class="nexus-form-group">
                <label class="nexus-form-label">Diagnosis Banding</label>
                <select name="correct_disease" class="nexus-select-filter" style="width: 100%;">
                    <option value="">-- Pilih Diagnosis yang Tepat --</option>
                    <?php foreach ($diseases as $d): ?>
                        <option value="<?php echo $d['id']; ?>" <?php echo ($_POST['correct_disease'] ?? '') == $d['id'] ? 'selected' : ''; ?>>
                            <?php echo htmlspecialchars($d['disease_name']); ?> (<?php echo $d['disease_code']; ?>)
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="nexus-form-actions" style="justify-content: flex-end; border-top: 1px solid var(--color-base-300); padding-top: 1rem;">
                <a href="index.php" class="nexus-btn nexus-btn-ghost">Batal</a>
                <button type="submit" name="reject" class="nexus-btn nexus-btn-error gap-2"><i class="fas fa-times-circle"></i> Tolak Diagnosis</button>
            </div>
        </form>
    </div>
</div>

<?php require_once __DIR__ . '/../../../includes/sidebar_end.php'; ?>
