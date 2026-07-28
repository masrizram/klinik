<?php
$pageTitle = 'Tambah Aturan';
$current_page = 'rules';

// Include config and libraries FIRST for session & DB access
require_once __DIR__ . '/../../../config/config.php';
require_once __DIR__ . '/../../../modules/libraries/Auth.php';

$auth = new Auth();
$auth->requireAdmin();

$db = Database::getInstance()->getConnection();
$errors = [];

// Auto-generate rule code
$stmt = $db->query("SELECT MAX(CAST(SUBSTRING(rule_code, 2) AS UNSIGNED)) as max_num FROM rules WHERE rule_code REGEXP '^R[0-9]+$'");
$row = $stmt->fetch();
$next_num = ($row['max_num'] ?? 0) + 1;
$auto_code = 'R' . str_pad($next_num, 3, '0', STR_PAD_LEFT);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Verify CSRF
    verify_csrf();
    
    $rule_code = trim($_POST['rule_code'] ?? '');
    // If code is empty or same as auto-generated, use auto
    if (empty($rule_code)) {
        $rule_code = $auto_code;
    }
    $disease_id = (int)($_POST['disease_id'] ?? 0);
    $description = trim($_POST['description'] ?? '');
    $is_active = isset($_POST['is_active']) ? 1 : 0;

// Validation
    if (empty($rule_code)) $errors[] = 'Kode aturan harus diisi';
    if ($disease_id == 0) $errors[] = 'Pilih penyakit';
    if (empty($description)) $errors[] = 'Deskripsi aturan harus diisi';

    // Check for duplicate rule code
    if (empty($errors)) {
        $stmt = $db->prepare("SELECT id FROM rules WHERE rule_code = :code");
        $stmt->execute([':code' => $rule_code]);
        if ($stmt->fetch()) $errors[] = 'Kode aturan sudah digunakan';
    }

    // Save to database if no errors
    if (empty($errors)) {
        $stmt = $db->prepare("
            INSERT INTO rules (rule_code, disease_id, description, is_active)
            VALUES (:code, :did, :desc, :active)
        ");
        $stmt->execute([
            ':code' => $rule_code,
            ':did' => $disease_id,
            ':desc' => $description,
            ':active' => $is_active,
        ]);
        
        $new_id = $db->lastInsertId();

        // Audit log
        $auditStmt = $db->prepare("INSERT INTO audit_log (user_id, action, table_name, record_id, new_values, ip_address, user_agent) VALUES (:user_id, 'create', 'rules', :record_id, :new_values, :ip, :ua)");
        $auditStmt->execute([
            ':user_id' => $_SESSION['user_id'] ?? 0,
            ':record_id' => $new_id,
            ':new_values' => json_encode([
                'rule_code' => $rule_code,
                'disease_id' => $disease_id,
                'description' => $description
            ]),
            ':ip' => $_SERVER['REMOTE_ADDR'] ?? '',
            ':ua' => $_SERVER['HTTP_USER_AGENT'] ?? ''
        ]);

        // Set flash message using Session class and redirect
        Session::set('flash_message', 'Data aturan berhasil ditambahkan');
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
        <h1 class="nexus-page-title">Tambah Aturan</h1>
        <div class="nexus-breadcrumb">
            <a href="../dashboard.php">Dashboard</a>
            <span>/</span>
            <a href="index.php">Aturan</a>
            <span>/</span>
            <span>Tambah</span>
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
                    <label class="nexus-form-label">Kode Aturan * <span style="font-weight: normal; opacity: 0.5;">(otomatis: <?php echo $auto_code; ?>)</span></label>
                    <input type="text" name="rule_code" class="nexus-input" placeholder="<?php echo $auto_code; ?>" value="<?php echo htmlspecialchars($_POST['rule_code'] ?? $auto_code); ?>" required>
                </div>
                <div>
                    <label class="nexus-form-label">Penyakit *</label>
                    <select name="disease_id" class="nexus-select" required>
                        <option value="">Pilih Penyakit</option>
                        <?php
                        $diseases = $db->query("SELECT * FROM diseases WHERE is_active = 1 ORDER BY disease_name")->fetchAll();
                        foreach ($diseases as $d):
                        ?>
                            <option value="<?php echo $d['id']; ?>" <?php echo ($d['id'] == ($_POST['disease_id'] ?? 0)) ? 'selected' : ''; ?>>
                                <?php echo htmlspecialchars($d['disease_name']); ?> (<?php echo $d['disease_code']; ?>)
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>

            <div>
                <label class="nexus-form-label">Deskripsi Aturan *</label>
                <textarea name="description" class="nexus-textarea" placeholder="Deskripsi aturan"><?php echo htmlspecialchars($_POST['description'] ?? ''); ?></textarea>
            </div>

            <div>
                <label style="display: flex; align-items: center; gap: 0.5rem; cursor: pointer; font-size: 0.875rem; color: var(--color-base-content);">
                    <input type="checkbox" name="is_active" class="nexus-input" style="width: auto;" <?php echo (!isset($_POST['is_active']) || $_POST['is_active']) ? 'checked' : ''; ?>>
                    <span class="nexus-form-label" style="margin-bottom: 0;">Status Aktif</span>
                </label>
            </div>

            <div style="display: flex; justify-content: flex-end; gap: 0.75rem; padding-top: 1rem; border-top: 1px solid var(--color-base-300);">
                <a href="index.php" class="nexus-btn nexus-btn-ghost">Batal</a>
                <button type="submit" class="nexus-btn nexus-btn-primary">
                    <i class="fas fa-save"></i> Simpan
                </button>
            </div>
        </form>
    </div>
</div>

<?php require_once __DIR__ . '/../../../includes/sidebar_end.php'; ?>