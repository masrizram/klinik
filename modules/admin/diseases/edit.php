<?php
$pageTitle = 'Edit Penyakit';
$current_page = 'diseases';

// Include config and libraries FIRST for session & DB access
require_once __DIR__ . '/../../../config/config.php';
require_once __DIR__ . '/../../../modules/libraries/Auth.php';

$auth = new Auth();
$auth->requireAdmin();

$db = Database::getInstance()->getConnection();
$errors = [];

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

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Verify CSRF
    verify_csrf();
    
    $disease_code = trim($_POST['disease_code'] ?? '');
    $disease_name = trim($_POST['disease_name'] ?? '');
    $description = trim($_POST['description'] ?? '');
    $solution = trim($_POST['solution'] ?? '');
    $prevention = trim($_POST['prevention'] ?? '');
    $is_active = isset($_POST['is_active']) ? 1 : 0;

    // Validation
    if (empty($disease_code)) $errors[] = 'Kode penyakit harus diisi';
    if (empty($disease_name)) $errors[] = 'Nama penyakit harus diisi';

    // Check for duplicate disease code (exclude current record)
    if (empty($errors)) {
        $stmt = $db->prepare("SELECT id FROM diseases WHERE disease_code = :code AND id != :id");
        $stmt->execute([':code' => $disease_code, ':id' => $id]);
        if ($stmt->fetch()) $errors[] = 'Kode penyakit sudah digunakan';
    }

    // Handle image upload
    $image_name = $disease['image'];
    if (isset($_FILES['image']) && $_FILES['image']['error'] === UPLOAD_ERR_OK) {
        $upload_dir = __DIR__ . '/../../../uploads/disease_images/';
        if (!is_dir($upload_dir)) mkdir($upload_dir, 0755, true);

        $allowed_extensions = ['jpg', 'jpeg', 'png', 'gif', 'webp'];
        $ext = strtolower(pathinfo($_FILES['image']['name'], PATHINFO_EXTENSION));

        if (in_array($ext, $allowed_extensions)) {
            // Delete old image if exists
            if ($disease['image'] && file_exists($upload_dir . $disease['image'])) {
                unlink($upload_dir . $disease['image']);
            }
            $image_name = time() . '_' . uniqid() . '.' . $ext;
            move_uploaded_file($_FILES['image']['tmp_name'], $upload_dir . $image_name);
        } else {
            $errors[] = 'Format gambar harus JPG, JPEG, PNG, GIF, atau WebP';
        }
    }

    // Update database if no errors
    if (empty($errors)) {
        $stmt = $db->prepare("
            UPDATE diseases SET disease_code=:code, disease_name=:name, description=:desc,
            solution=:solution, prevention=:prevention, image=:image, is_active=:active
            WHERE id=:id
        ");
        $stmt->execute([
            ':code' => $disease_code,
            ':name' => $disease_name,
            ':desc' => $description,
            ':solution' => $solution,
            ':prevention' => $prevention,
            ':image' => $image_name,
            ':active' => $is_active,
            ':id' => $id
        ]);

        // Audit log
        $auditStmt = $db->prepare("INSERT INTO audit_log (user_id, action, table_name, record_id, old_values, new_values, ip_address, user_agent) VALUES (:user_id, 'update', 'diseases', :record_id, :old_values, :new_values, :ip, :ua)");
        $auditStmt->execute([
            ':user_id' => $_SESSION['user_id'] ?? 0,
            ':record_id' => $id,
            ':old_values' => json_encode([
                'disease_code' => $disease['disease_code'],
                'disease_name' => $disease['disease_name'],
                'is_active' => $disease['is_active']
            ]),
            ':new_values' => json_encode([
                'disease_code' => $disease_code,
                'disease_name' => $disease_name,
                'is_active' => $is_active
            ]),
            ':ip' => $_SERVER['REMOTE_ADDR'] ?? '',
            ':ua' => $_SERVER['HTTP_USER_AGENT'] ?? ''
        ]);

        // Set flash message using Session class and redirect
        Session::set('flash_message', 'Data penyakit berhasil diperbarui');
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
        <h1 class="nexus-page-title">Edit Penyakit</h1>
        <div class="nexus-breadcrumb">
            <a href="../dashboard.php">Dashboard</a>
            <span>/</span>
            <a href="index.php">Penyakit</a>
            <span>/</span>
            <span>Edit: <?php echo htmlspecialchars($disease['disease_name']); ?></span>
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
        <form method="POST" enctype="multipart/form-data" style="display: flex; flex-direction: column; gap: 1.25rem;">
            <?php echo csrf_field(); ?>
            <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 1rem;">
                <div>
                    <label class="nexus-form-label">Kode Penyakit *</label>
                    <input type="text" name="disease_code" class="nexus-input" value="<?php echo htmlspecialchars($disease['disease_code']); ?>" required>
                </div>
                <div>
                    <label class="nexus-form-label">Nama Penyakit *</label>
                    <input type="text" name="disease_name" class="nexus-input" value="<?php echo htmlspecialchars($disease['disease_name']); ?>" required>
                </div>
            </div>

            <div>
                <label class="nexus-form-label">Deskripsi</label>
                <textarea name="description" class="nexus-textarea"><?php echo htmlspecialchars($disease['description'] ?? ''); ?></textarea>
            </div>

            <div>
                <label class="nexus-form-label">Solusi & Penanganan</label>
                <textarea name="solution" class="nexus-textarea"><?php echo htmlspecialchars($disease['solution'] ?? ''); ?></textarea>
            </div>

            <div>
                <label class="nexus-form-label">Pencegahan</label>
                <textarea name="prevention" class="nexus-textarea"><?php echo htmlspecialchars($disease['prevention'] ?? ''); ?></textarea>
            </div>

            <div>
                <label class="nexus-form-label">Gambar</label>
                <?php if ($disease['image']): ?>
                    <div style="margin-bottom: 0.75rem;">
                        <img src="/uploads/disease_images/<?php echo $disease['image']; ?>" style="width: 5rem; height: 5rem; object-fit: cover; border-radius: 0.75rem; border: 1px solid var(--color-base-300);">
                    </div>
                <?php endif; ?>
                <input type="file" name="image" accept="image/*" class="nexus-input" style="padding: 0.4rem;">
                <?php if ($disease['image']): ?>
                    <p class="text-xs text-gray-500 mt-1">Upload gambar baru untuk mengganti yang lama. Format: JPG, JPEG, PNG, GIF, WebP.</p>
                <?php else: ?>
                    <p class="text-xs text-gray-500 mt-1">Format: JPG, JPEG, PNG, GIF, WebP. Maksimal 2MB.</p>
                <?php endif; ?>
            </div>

            <div>
                <label style="display: flex; align-items: center; gap: 0.5rem; cursor: pointer; font-size: 0.875rem; color: var(--color-base-content);">
                    <input type="checkbox" name="is_active" class="nexus-input" style="width: auto;" <?php echo $disease['is_active'] ? 'checked' : ''; ?>>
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