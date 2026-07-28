<?php
$pageTitle = 'Edit Pasien';
$current_page = 'patients';

// Include config and libraries FIRST for session & DB access
require_once __DIR__ . '/../../../config/config.php';
require_once __DIR__ . '/../../../modules/libraries/Auth.php';

$auth = new Auth();
$auth->requireAdmin();

$db = Database::getInstance()->getConnection();
$errors = [];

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

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Verify CSRF
    verify_csrf();

    $medical_record_no = trim($_POST['medical_record_no'] ?? '');
    $full_name = trim($_POST['full_name'] ?? '');
    $gender = $_POST['gender'] ?? '';
    $birth_date = $_POST['birth_date'] ?? '';
    $age = (int)($_POST['age'] ?? $patient['age'] ?? 0);
    // Usia dihitung otomatis dari tanggal lahir (birth_date = sumber kebenaran)
    if (!empty($birth_date) && strtotime($birth_date) !== false) {
        $dob = new DateTime($birth_date);
        $now = new DateTime();
        $calcAge = $now->diff($dob)->y;
        if ($calcAge >= 0 && $calcAge <= 120) {
            $age = $calcAge;
        }
    }
    $phone = trim($_POST['phone'] ?? '');
    $address = trim($_POST['address'] ?? '');
    $allergies = trim($_POST['allergies'] ?? '');
    $medical_history = trim($_POST['medical_history'] ?? '');

    if (empty($medical_record_no)) $errors[] = 'No. Rekam Medis harus diisi';
    if (empty($full_name)) $errors[] = 'Nama pasien harus diisi';
    if (empty($gender)) $errors[] = 'Jenis kelamin harus diisi';

    // Check for duplicate medical record number (exclude current record)
    if (empty($errors)) {
        $stmt = $db->prepare("SELECT id FROM patients WHERE medical_record_no = :rm AND id != :id");
        $stmt->execute([':rm' => $medical_record_no, ':id' => $id]);
        if ($stmt->fetch()) $errors[] = 'No. Rekam Medis sudah digunakan';
    }

    if (empty($errors)) {
        $stmt = $db->prepare("
            UPDATE patients SET medical_record_no=:rm, full_name=:name, gender=:gender, birth_date=:birth,
            age=:age, phone=:phone, address=:address, allergies=:allergies, medical_history=:history
            WHERE id=:id
        ");
        $stmt->execute([
            ':rm' => $medical_record_no,
            ':name' => $full_name,
            ':gender' => $gender,
            ':birth' => $birth_date ?: null,
            ':age' => $age ?: null,
            ':phone' => $phone,
            ':address' => $address,
            ':allergies' => $allergies,
            ':history' => $medical_history,
            ':id' => $id
        ]);

        // Audit log
        $auditStmt = $db->prepare("INSERT INTO audit_log (user_id, action, table_name, record_id, old_values, new_values, ip_address, user_agent) VALUES (:user_id, 'update', 'patients', :record_id, :old_values, :new_values, :ip, :ua)");
        $auditStmt->execute([
            ':user_id' => $_SESSION['user_id'] ?? 0,
            ':record_id' => $id,
            ':old_values' => json_encode([
                'medical_record_no' => $patient['medical_record_no'],
                'full_name' => $patient['full_name'],
                'gender' => $patient['gender']
            ]),
            ':new_values' => json_encode([
                'medical_record_no' => $medical_record_no,
                'full_name' => $full_name,
                'gender' => $gender
            ]),
            ':ip' => $_SERVER['REMOTE_ADDR'] ?? '',
            ':ua' => $_SERVER['HTTP_USER_AGENT'] ?? ''
        ]);

        // Set flash message using Session class and redirect
        Session::set('flash_message', 'Data pasien berhasil diperbarui');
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
        <h1 class="nexus-page-title">Edit Pasien</h1>
        <div class="nexus-breadcrumb">
            <a href="../dashboard.php">Dashboard</a>
            <span>/</span>
            <a href="index.php">Pasien</a>
            <span>/</span>
            <span>Edit: <?php echo htmlspecialchars($patient['full_name']); ?></span>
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

<div class="nexus-card" style="max-width: 720px;">
    <div class="nexus-card-body">
        <form method="POST" style="display: flex; flex-direction: column; gap: 1.25rem;">
            <?php echo csrf_field(); ?>
            <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 1rem;">
                <div>
                    <label class="nexus-form-label">No. Rekam Medis *</label>
                    <input type="text" name="medical_record_no" class="nexus-input" value="<?php echo htmlspecialchars($patient['medical_record_no']); ?>" required>
                </div>
                <div>
                    <label class="nexus-form-label">Nama Pasien *</label>
                    <input type="text" name="full_name" class="nexus-input" value="<?php echo htmlspecialchars($patient['full_name']); ?>" required>
                </div>
            </div>

            <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 1rem;">
                <div>
                    <label class="nexus-form-label">Jenis Kelamin *</label>
                    <select name="gender" class="nexus-select" required>
                        <option value="">Pilih</option>
                        <option value="L" <?php echo $patient['gender'] == 'L' ? 'selected' : ''; ?>>Laki-laki</option>
                        <option value="P" <?php echo $patient['gender'] == 'P' ? 'selected' : ''; ?>>Perempuan</option>
                    </select>
                </div>
                <div>
                    <label class="nexus-form-label">Tanggal Lahir</label>
                    <input type="date" name="birth_date" class="nexus-input" value="<?php echo htmlspecialchars($patient['birth_date'] ?? ''); ?>">
                </div>
            </div>

            <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 1rem;">
                <div>
                    <label class="nexus-form-label">Usia <span style="font-weight: normal; opacity: 0.5;">(otomatis)</span></label>
                    <input type="number" name="age" id="age" class="nexus-input" placeholder="Otomatis dari tanggal lahir" value="<?php echo htmlspecialchars($patient['age'] ?? ''); ?>" min="0" max="120" readonly>
                    <p style="font-size: 0.75rem; opacity: 0.6; margin-top: 0.35rem;">Usia dihitung otomatis dari Tanggal Lahir.</p>
                </div>
                <div>
                    <label class="nexus-form-label">Telepon</label>
                    <input type="text" name="phone" class="nexus-input" value="<?php echo htmlspecialchars($patient['phone'] ?? ''); ?>">
                </div>
            </div>

            <div>
                <label class="nexus-form-label">Alamat</label>
                <textarea name="address" class="nexus-textarea" placeholder="Alamat lengkap"><?php echo htmlspecialchars($patient['address'] ?? ''); ?></textarea>
            </div>

            <div>
                <label class="nexus-form-label">Alergi</label>
                <textarea name="allergies" class="nexus-textarea" placeholder="Contoh: Antibiotik, Penicillin"><?php echo htmlspecialchars($patient['allergies'] ?? ''); ?></textarea>
            </div>

            <div>
                <label class="nexus-form-label">Riwayat Medis</label>
                <textarea name="medical_history" class="nexus-textarea" placeholder="Riwayat penyakit sebelumnya"><?php echo htmlspecialchars($patient['medical_history'] ?? ''); ?></textarea>
            </div>

            <div style="display: flex; justify-content: flex-end; gap: 0.75rem; padding-top: 1rem; border-top: 1px solid var(--color-base-300);">
                <a href="index.php" class="nexus-btn nexus-btn-ghost">Batal</a>
                <button type="submit" class="nexus-btn nexus-btn-primary"><i class="fas fa-save"></i> Update</button>
            </div>
        </form>
    </div>
</div>

<?php require_once __DIR__ . '/../../../includes/sidebar_end.php'; ?>

<script>
(function () {
    var birthInput = document.querySelector('input[name="birth_date"]');
    var ageInput = document.getElementById('age');
    if (!birthInput || !ageInput) return;

    function calcAge() {
        var val = birthInput.value;
        if (!val) { ageInput.value = ''; return; }
        var dob = new Date(val);
        if (isNaN(dob.getTime())) { ageInput.value = ''; return; }
        var now = new Date();
        var age = now.getFullYear() - dob.getFullYear();
        var m = now.getMonth() - dob.getMonth();
        if (m < 0 || (m === 0 && now.getDate() < dob.getDate())) age--;
        if (age < 0 || age > 120) { ageInput.value = ''; return; }
        ageInput.value = age;
    }

    birthInput.addEventListener('change', calcAge);
    birthInput.addEventListener('input', calcAge);
    calcAge();
})();
</script>
