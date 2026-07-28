<?php
$pageTitle = 'Tambah Gejala';
$current_page = 'symptoms';
require_once __DIR__ . '/../../../config/config.php';
require_once __DIR__ . '/../../../modules/libraries/Auth.php';

$auth = new Auth();
$auth->requireAdmin();
$db = Database::getInstance()->getConnection();
$errors = [];

// Daftar kategori gejala (harus mencakup semua nilai yg sudah ada di DB)
$categories = [
    'umum' => 'Gejala Umum',
    'gigi' => 'Gejala Gigi',
    'gusi' => 'Gejala Gusi',
    'lidah' => 'Gejala Lidah',
];
$currentCategory = $_POST['category'] ?? 'umum';

$stmt = $db->query("SELECT MAX(CAST(SUBSTRING(symptom_code, 2) AS UNSIGNED)) as max_num FROM symptoms WHERE symptom_code REGEXP '^G[0-9]+$'");
$row = $stmt->fetch();
$next_num = ($row['max_num'] ?? 0) + 1;
$auto_code = 'G' . str_pad($next_num, 3, '0', STR_PAD_LEFT);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $symptom_code = trim($_POST['symptom_code'] ?? '');
    if (empty($symptom_code)) $symptom_code = $auto_code;
    $symptom_name = trim($_POST['symptom_name'] ?? '');
    $description = trim($_POST['description'] ?? '');
    $symptom_type = trim($_POST['symptom_type'] ?? 'minor');
    $weight = floatval($_POST['weight'] ?? 1);
    $category = trim($_POST['category'] ?? 'umum');
    $is_active = isset($_POST['is_active']) ? 1 : 0;

    if (empty($symptom_code)) $errors[] = 'Kode gejala harus diisi';
    if (empty($symptom_name)) $errors[] = 'Nama gejala harus diisi';

    if (empty($errors)) {
        $stmt = $db->prepare("SELECT id FROM symptoms WHERE symptom_code = :code");
        $stmt->execute([':code' => $symptom_code]);
        if ($stmt->fetch()) $errors[] = 'Kode gejala sudah digunakan';
    }

    if (empty($errors)) {
        $stmt = $db->prepare("INSERT INTO symptoms (symptom_code, symptom_name, description, symptom_type, weight, category, is_active) VALUES (:code, :name, :desc, :type, :weight, :category, :active)");
        $stmt->execute([
            ':code' => $symptom_code, ':name' => $symptom_name, ':desc' => $description,
            ':type' => $symptom_type, ':weight' => $weight, ':category' => $category, ':active' => $is_active
        ]);
        $new_id = $db->lastInsertId();

        $auditStmt = $db->prepare("INSERT INTO audit_log (user_id, action, table_name, record_id, new_values, ip_address, user_agent) VALUES (:user_id, 'create', 'symptoms', :record_id, :new_values, :ip, :ua)");
        $auditStmt->execute([
            ':user_id' => $_SESSION['user_id'] ?? 0, ':record_id' => $new_id,
            ':new_values' => json_encode(['symptom_code' => $symptom_code, 'symptom_name' => $symptom_name, 'symptom_type' => $symptom_type, 'weight' => $weight, 'category' => $category, 'is_active' => $is_active]),
            ':ip' => $_SERVER['REMOTE_ADDR'] ?? '', ':ua' => $_SERVER['HTTP_USER_AGENT'] ?? ''
        ]);

        Session::set('flash_message', 'Data gejala berhasil ditambahkan');
        Session::set('flash_type', 'success');
        header('Location: index.php');
        exit;
    }
}

require_once __DIR__ . '/../../../includes/header.php';
require_once __DIR__ . '/../../../includes/sidebar.php';
?>
<div class="nexus-page-header" style="margin-bottom: 1.5rem;">
    <div>
        <h1 class="nexus-page-title">Tambah Gejala</h1>
        <div class="nexus-breadcrumb">
            <a href="../dashboard.php">Dashboard</a><span>/</span>
            <a href="index.php">Gejala</a><span>/</span><span>Tambah</span>
        </div>
    </div>
</div>
<?php if (!empty($errors)): ?>
    <div class="nexus-alert nexus-alert-error" style="margin-bottom: 1.5rem;">
        <i class="fas fa-exclamation-circle"></i>
        <ul class="list-disc list-inside" style="font-size: 0.875rem;">
            <?php foreach ($errors as $error): ?><li><?php echo htmlspecialchars($error); ?></li><?php endforeach; ?>
        </ul>
    </div>
<?php endif; ?>
<div class="nexus-card" style="max-width: 640px;">
    <div class="nexus-card-body">
        <form method="POST" style="display: flex; flex-direction: column; gap: 1.25rem;">
            <?php echo csrf_field(); ?>
            <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 1rem;">
                <div>
                    <label class="nexus-form-label">Kode Gejala * <span style="font-weight: normal; opacity: 0.5;">(otomatis: <?php echo $auto_code; ?>)</span></label>
                    <input type="text" name="symptom_code" class="nexus-input" placeholder="<?php echo $auto_code; ?>" value="<?php echo htmlspecialchars($_POST['symptom_code'] ?? $auto_code); ?>" required>
                </div>
                <div>
                    <label class="nexus-form-label">Nama Gejala *</label>
                    <input type="text" name="symptom_name" class="nexus-input" placeholder="Nama gejala" value="<?php echo htmlspecialchars($_POST['symptom_name'] ?? ''); ?>" required>
                </div>
            </div>
            <div>
                <label class="nexus-form-label">Deskripsi</label>
                <textarea name="description" class="nexus-textarea" placeholder="Deskripsi gejala"><?php echo htmlspecialchars($_POST['description'] ?? ''); ?></textarea>
            </div>
            <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 1rem;">
                <div>
                    <label class="nexus-form-label">Tipe Gejala</label>
                    <select name="symptom_type" class="nexus-input" style="padding: 0.5rem;">
                        <option value="mayor" <?php echo (($_POST['symptom_type'] ?? '') === 'mayor') ? 'selected' : ''; ?>>Mayor</option>
                        <option value="minor" <?php echo (($_POST['symptom_type'] ?? 'minor') === 'minor') ? 'selected' : ''; ?>>Minor</option>
                    </select>
                </div>
                <div>
                    <label class="nexus-form-label">Bobot (Weight)</label>
                    <input type="number" name="weight" class="nexus-input" step="0.1" min="0" value="<?php echo htmlspecialchars($_POST['weight'] ?? '1'); ?>">
                    <p style="font-size: 0.75rem; opacity: 0.6; margin-top: 0.35rem;">Bobot pengaruh gejala dalam diagnosis. 1 = standar, &gt;1 lebih berpengaruh, &lt;1 kurang berpengaruh. Contoh data: 0.8, 1, 1.5.</p>
                </div>
            </div>
            <div>
                <label class="nexus-form-label">Kategori</label>
                <select name="category" class="nexus-input" style="padding: 0.5rem;">
                    <?php foreach ($categories as $catVal => $catLabel): ?>
                        <option value="<?php echo $catVal; ?>" <?php echo $currentCategory === $catVal ? 'selected' : ''; ?>><?php echo $catLabel; ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div>
                <label style="display: flex; align-items: center; gap: 0.5rem; cursor: pointer; font-size: 0.875rem; color: var(--color-base-content);">
                    <input type="checkbox" name="is_active" class="nexus-input" style="width: auto;" <?php echo (!isset($_POST['is_active']) || $_POST['is_active']) ? 'checked' : ''; ?>>
                    <span class="nexus-form-label" style="margin-bottom: 0;">Status Aktif</span>
                </label>
            </div>
            <div style="display: flex; justify-content: flex-end; gap: 0.75rem; padding-top: 1rem; border-top: 1px solid var(--color-base-300);">
                <a href="index.php" class="nexus-btn nexus-btn-ghost">Batal</a>
                <button type="submit" class="nexus-btn nexus-btn-primary"><i class="fas fa-save"></i> Simpan</button>
            </div>
        </form>
    </div>
</div>
<?php require_once __DIR__ . '/../../../includes/sidebar_end.php'; ?>
