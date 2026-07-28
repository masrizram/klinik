<?php
$pageTitle = 'Tambah Pasien';
$current_page = 'patients';

// Include config and libraries FIRST for session & DB access
require_once __DIR__ . '/../../../config/config.php';
require_once __DIR__ . '/../../../modules/libraries/Auth.php';

$auth = new Auth();
$auth->requireAdmin();

$db = Database::getInstance()->getConnection();
$errors = [];

// Auto-generate medical record number
$stmt = $db->query("SELECT MAX(CAST(SUBSTRING(medical_record_no, 3) AS UNSIGNED)) as max_num FROM patients WHERE medical_record_no REGEXP '^RM[0-9]+$'");
$row = $stmt->fetch();
$next_num = ($row['max_num'] ?? 0) + 1;
$auto_rm = 'RM' . str_pad($next_num, 4, '0', STR_PAD_LEFT);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Verify CSRF
    verify_csrf();

    $medical_record_no = trim($_POST['medical_record_no'] ?? '');
    // If empty, use auto-generated
    if (empty($medical_record_no)) {
        $medical_record_no = $auto_rm;
    }
    $full_name = trim($_POST['full_name'] ?? '');
    $gender = $_POST['gender'] ?? '';
    $birth_date = $_POST['birth_date'] ?? '';
    $age = (int)($_POST['age'] ?? 0);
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

    // Check for duplicate medical record number
    if (empty($errors)) {
        $stmt = $db->prepare("SELECT id FROM patients WHERE medical_record_no = :rm");
        $stmt->execute([':rm' => $medical_record_no]);
        if ($stmt->fetch()) $errors[] = 'No. Rekam Medis sudah digunakan';
    }

    if (empty($errors)) {
        $stmt = $db->prepare("
            INSERT INTO patients (medical_record_no, full_name, gender, birth_date, age, phone, address, allergies, medical_history)
            VALUES (:rm, :name, :gender, :birth, :age, :phone, :address, :allergies, :history)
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
            ':history' => $medical_history
        ]);

        $new_id = $db->lastInsertId();

        // Audit log
        $auditStmt = $db->prepare("INSERT INTO audit_log (user_id, action, table_name, record_id, new_values, ip_address, user_agent) VALUES (:user_id, 'create', 'patients', :record_id, :new_values, :ip, :ua)");
        $auditStmt->execute([
            ':user_id' => $_SESSION['user_id'] ?? 0,
            ':record_id' => $new_id,
            ':new_values' => json_encode([
                'medical_record_no' => $medical_record_no,
                'full_name' => $full_name,
                'gender' => $gender
            ]),
            ':ip' => $_SERVER['REMOTE_ADDR'] ?? '',
            ':ua' => $_SERVER['HTTP_USER_AGENT'] ?? ''
        ]);

        // Set flash message using Session class and redirect
        Session::set('flash_message', 'Data pasien berhasil ditambahkan');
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
        <h1 class="nexus-page-title">Tambah Pasien</h1>
        <div class="nexus-breadcrumb">
            <a href="../dashboard.php">Dashboard</a>
            <span>/</span>
            <a href="index.php">Pasien</a>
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

<div class="nexus-card" style="max-width: 720px;">
    <div class="nexus-card-body">
        <form method="POST" style="display: flex; flex-direction: column; gap: 1.25rem;">
            <?php echo csrf_field(); ?>
            <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 1rem;">
                <div>
                    <label class="nexus-form-label">No. Rekam Medis * <span style="font-weight: normal; opacity: 0.5;">(otomatis: <?php echo $auto_rm; ?>)</span></label>
                    <input type="text" name="medical_record_no" class="nexus-input" placeholder="<?php echo $auto_rm; ?>" value="<?php echo htmlspecialchars($_POST['medical_record_no'] ?? $auto_rm); ?>" required>
                </div>
                <div>
                    <label class="nexus-form-label">Nama Pasien *</label>
                    <input type="text" name="full_name" class="nexus-input" placeholder="Nama pasien" value="<?php echo htmlspecialchars($_POST['full_name'] ?? ''); ?>" required>
                </div>
            </div>

            <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 1rem;">
                <div>
                    <label class="nexus-form-label">Jenis Kelamin *</label>
                    <select name="gender" class="nexus-select" required>
                        <option value="">Pilih</option>
                        <option value="L" <?php echo ($_POST['gender'] ?? '') == 'L' ? 'selected' : ''; ?>>Laki-laki</option>
                        <option value="P" <?php echo ($_POST['gender'] ?? '') == 'P' ? 'selected' : ''; ?>>Perempuan</option>
                    </select>
                </div>
                <div>
                    <label class="nexus-form-label">Tanggal Lahir</label>
                    <input type="date" name="birth_date" class="nexus-input" value="<?php echo htmlspecialchars($_POST['birth_date'] ?? ''); ?>">
                </div>
            </div>

            <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 1rem;">
                <div>
                    <label class="nexus-form-label">Usia <span style="font-weight: normal; opacity: 0.5;">(otomatis)</span></label>
                    <input type="number" name="age" id="age" class="nexus-input" placeholder="Otomatis dari tanggal lahir" value="<?php echo htmlspecialchars($_POST['age'] ?? ''); ?>" min="0" max="120" readonly>
                    <p style="font-size: 0.75rem; opacity: 0.6; margin-top: 0.35rem;">Usia dihitung otomatis dari Tanggal Lahir.</p>
                </div>
                <div>
                    <label class="nexus-form-label">Telepon</label>
                    <input type="text" name="phone" class="nexus-input" placeholder="No. telepon" value="<?php echo htmlspecialchars($_POST['phone'] ?? ''); ?>">
                </div>
            </div>

            <div>
                <label class="nexus-form-label">Alamat</label>
                <textarea name="address" class="nexus-textarea" placeholder="Alamat lengkap"><?php echo htmlspecialchars($_POST['address'] ?? ''); ?></textarea>
            </div>

            <div>
                <label class="nexus-form-label">Alergi</label>
                <textarea name="allergies" class="nexus-textarea" placeholder="Contoh: Antibiotik, Penicillin"><?php echo htmlspecialchars($_POST['allergies'] ?? ''); ?></textarea>
            </div>

            <div>
                <label class="nexus-form-label">Riwayat Medis</label>
                <textarea name="medical_history" class="nexus-textarea" placeholder="Riwayat penyakit sebelumnya"><?php echo htmlspecialchars($_POST['medical_history'] ?? ''); ?></textarea>
            </div>

            <div style="display: flex; justify-content: flex-end; gap: 0.75rem; padding-top: 1rem; border-top: 1px solid var(--color-base-300);">
                <a href="index.php" class="nexus-btn nexus-btn-ghost">Batal</a>
                <button type="submit" class="nexus-btn nexus-btn-primary"><i class="fas fa-save"></i> Simpan</button>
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
