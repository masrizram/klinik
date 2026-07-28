<?php
$pageTitle = 'Edit Aturan';
$current_page = 'rules';

// Include config and libraries FIRST for session & DB access
require_once __DIR__ . '/../../../config/config.php';
require_once __DIR__ . '/../../../modules/libraries/Auth.php';

$auth = new Auth();
$auth->requireAdmin();

$db = Database::getInstance()->getConnection();
$errors = [];

$id = (int)($_GET['id'] ?? 0);
$stmt = $db->prepare("SELECT * FROM rules WHERE id = :id");
$stmt->execute([':id' => $id]);
$rule = $stmt->fetch();

if (!$rule) {
    Session::set('flash_message', 'Data aturan tidak ditemukan');
    Session::set('flash_type', 'error');
    header('Location: index.php');
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Verify CSRF
    verify_csrf();
    
    $rule_code = trim($_POST['rule_code'] ?? '');
    $disease_id = (int)($_POST['disease_id'] ?? 0);
    $description = trim($_POST['description'] ?? '');
    $is_active = isset($_POST['is_active']) ? 1 : 0;

    // Validation
    if (empty($rule_code)) $errors[] = 'Kode aturan harus diisi';
    if ($disease_id == 0) $errors[] = 'Pilih penyakit';
    if (empty($description)) $errors[] = 'Deskripsi aturan harus diisi';

    // Check for duplicate rule code (exclude current record)
    if (empty($errors)) {
        $stmt = $db->prepare("SELECT id FROM rules WHERE rule_code = :code AND id != :id");
        $stmt->execute([':code' => $rule_code, ':id' => $id]);
        if ($stmt->fetch()) $errors[] = 'Kode aturan sudah digunakan';
    }

    // Update database if no errors
    if (empty($errors)) {
        $stmt = $db->prepare("
            UPDATE rules SET rule_code=:code, disease_id=:did, description=:desc, is_active=:active
            WHERE id=:id
        ");
        $stmt->execute([
            ':code' => $rule_code,
            ':did' => $disease_id,
            ':desc' => $description,
            ':active' => $is_active,
            ':id' => $id
        ]);

        // Audit log
        $auditStmt = $db->prepare("INSERT INTO audit_log (user_id, action, table_name, record_id, old_values, new_values, ip_address, user_agent) VALUES (:user_id, 'update', 'rules', :record_id, :old_values, :new_values, :ip, :ua)");
        $auditStmt->execute([
            ':user_id' => $_SESSION['user_id'] ?? 0,
            ':record_id' => $id,
            ':old_values' => json_encode([
                'rule_code' => $rule['rule_code'],
                'disease_id' => $rule['disease_id'],
                'description' => $rule['description'],
                'is_active' => $rule['is_active']
            ]),
            ':new_values' => json_encode([
                'rule_code' => $rule_code,
                'disease_id' => $disease_id,
                'description' => $description,
                'is_active' => $is_active
            ]),
            ':ip' => $_SERVER['REMOTE_ADDR'] ?? '',
            ':ua' => $_SERVER['HTTP_USER_AGENT'] ?? ''
        ]);

        // Set flash message using Session class and redirect
        Session::set('flash_message', 'Data aturan berhasil diperbarui');
        Session::set('flash_type', 'success');
        header('Location: index.php');
        exit;
    }
}

// Render header and sidebar AFTER processing
require_once __DIR__ . '/../../../includes/header.php';
require_once __DIR__ . '/../../../includes/sidebar.php';
?>

<div class="nexus-page-header" style="margin-bottom: 1.5rem;">
    <div>
        <h1 class="nexus-page-title">Edit Aturan</h1>
        <div class="nexus-breadcrumb">
            <a href="../dashboard.php">Dashboard</a>
            <span>/</span>
            <a href="index.php">Aturan</a>
            <span>/</span>
            <span>Edit: <?php echo htmlspecialchars($rule['rule_code']); ?></span>
        </div>
    </div>
</div>

<?php if (!empty($errors)): ?>
    <div class="nexus-alert nexus-alert-error" style="margin-bottom: 1.5rem;">
        <i class="fas fa-exclamation-circle"></i>
        <ul class="list-disc list-inside" style="font-size: 0.875rem;">
            <?php foreach ($errors as $error): ?>
                <li><?php echo htmlspecialchars($error); ?></li>
            <?php endforeach; ?>
        </ul>
    </div>
<?php endif; ?>

<div class="nexus-card" style="max-width: 640px;">
    <div class="nexus-card-body">
        <form method="POST" style="display: flex; flex-direction: column; gap: 1.25rem;">
            <?php echo csrf_field(); ?>
            <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 1rem;">
                <div>
                    <label class="nexus-form-label">Kode Aturan *</label>
                    <input type="text" name="rule_code" class="nexus-input" value="<?php echo htmlspecialchars($rule['rule_code']); ?>" required>
                </div>
                <div>
                    <label class="nexus-form-label">Penyakit *</label>
                    <select name="disease_id" class="nexus-select" required>
                        <option value="">Pilih Penyakit</option>
                        <?php
                        $diseases = $db->query("SELECT * FROM diseases WHERE is_active = 1 ORDER BY disease_name")->fetchAll();
                        foreach ($diseases as $d):
                        ?>
                            <option value="<?php echo $d['id']; ?>" <?php echo $d['id'] == $rule['disease_id'] ? 'selected' : ''; ?>>
                                <?php echo htmlspecialchars($d['disease_name']); ?> (<?php echo $d['disease_code']; ?>)
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>

            <div>
                <label class="nexus-form-label">Deskripsi Aturan *</label>
                <textarea name="description" class="nexus-textarea"><?php echo htmlspecialchars($rule['description'] ?? ''); ?></textarea>
            </div>

            <div>
                <label class="nexus-form-label">Gejala Terkait</label>
                <div style="max-height: 16rem; overflow-y: auto; border: 1px solid var(--color-base-300); border-radius: 0.75rem; padding: 0.5rem; display: flex; flex-direction: column; gap: 0.25rem;">
                    <?php
                    $symptoms = $db->query("SELECT * FROM symptoms WHERE is_active = 1 ORDER BY symptom_name")->fetchAll();
                    $stmt = $db->prepare("SELECT symptom_id FROM rule_symptoms WHERE rule_id = :rid");
                    $stmt->execute([':rid' => $id]);
                    $selectedSymptomIds = array_column($stmt->fetchAll(), 'symptom_id');
                    foreach ($symptoms as $symptom):
                    ?>
                        <label style="display: flex; align-items: center; gap: 0.75rem; padding: 0.375rem 0.5rem; border-radius: 0.5rem; cursor: pointer; font-size: 0.875rem;">
                            <input type="checkbox" name="symptoms[]" value="<?php echo $symptom['id']; ?>" class="nexus-input" style="width: auto;" <?php echo in_array($symptom['id'], $selectedSymptomIds) ? 'checked' : ''; ?>>
                            <span style="font-weight: 500;"><?php echo htmlspecialchars($symptom['symptom_name']); ?></span>
                            <span class="nexus-badge nexus-badge-outline" style="font-size: 0.6rem;"><?php echo htmlspecialchars($symptom['symptom_code']); ?></span>
                        </label>
                    <?php endforeach; ?>
                </div>
            </div>

            <div>
                <label style="display: flex; align-items: center; gap: 0.5rem; cursor: pointer; font-size: 0.875rem; color: var(--color-base-content);">
                    <input type="checkbox" name="is_active" class="nexus-input" style="width: auto;" <?php echo $rule['is_active'] ? 'checked' : ''; ?>>
                    <span class="nexus-form-label" style="margin-bottom: 0;">Status Aktif</span>
                </label>
            </div>

            <div style="display: flex; justify-content: flex-end; gap: 0.75rem; padding-top: 1rem; border-top: 1px solid var(--color-base-300);">
                <a href="index.php" class="nexus-btn nexus-btn-ghost">Batal</a>
                <button type="submit" class="nexus-btn nexus-btn-primary">
                    <i class="fas fa-save"></i> Update
                </button>
            </div>
        </form>
    </div>
</div>

<?php require_once __DIR__ . '/../../../includes/sidebar_end.php'; ?>