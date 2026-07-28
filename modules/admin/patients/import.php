<?php
$pageTitle = 'Import Data Pasien';
$current_page = 'patients';

// Include config and libraries FIRST for session & DB access
require_once __DIR__ . '/../../../config/config.php';
require_once __DIR__ . '/../../../modules/libraries/Auth.php';

$auth = new Auth();
$auth->requireAdmin();

$db = Database::getInstance()->getConnection();
$message = '';
$message_type = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['import_csv'])) {
    // Verify CSRF
    verify_csrf();

    if (isset($_FILES['csv_file']) && $_FILES['csv_file']['error'] === UPLOAD_ERR_OK) {
        $file = fopen($_FILES['csv_file']['tmp_name'], 'r');

        if ($file !== FALSE) {
            $success_count = 0;
            $error_count = 0;
            $errors = [];
            $line_number = 0;

            // Skip header row
            fgetcsv($file);

            $db->beginTransaction();

            try {
                while (($row = fgetcsv($file)) !== FALSE) {
                    $line_number++;

                    // Expected columns: medical_record_no, full_name, gender, age, phone, address, allergies, medical_history
                    if (count($row) < 2) continue;

                    $medical_record_no = trim($row[0]);
                    $full_name = trim($row[1]);
                    $gender = trim($row[2] ?? '');
                    $age = isset($row[3]) && $row[3] !== '' ? (int)$row[3] : null;
                    $phone = trim($row[4] ?? '');
                    $address = trim($row[5] ?? '');
                    $allergies = trim($row[6] ?? '');
                    $medical_history = trim($row[7] ?? '');

                    // Normalize gender
                    if (strtolower($gender) === 'laki-laki' || strtolower($gender) === 'l') $gender = 'L';
                    elseif (strtolower($gender) === 'perempuan' || strtolower($gender) === 'p') $gender = 'P';
                    else $gender = '';

                    // Validation
                    if (empty($medical_record_no) || empty($full_name)) {
                        $error_count++;
                        $errors[] = "Baris $line_number: No. RM dan nama pasien harus diisi";
                        continue;
                    }

                    // Check if medical_record_no already exists
                    $stmt = $db->prepare("SELECT id FROM patients WHERE medical_record_no = :rm");
                    $stmt->execute([':rm' => $medical_record_no]);
                    if ($stmt->fetch()) {
                        $error_count++;
                        $errors[] = "Baris $line_number: No. RM '$medical_record_no' sudah ada (skip)";
                        continue;
                    }

                    // Insert patient
                    $stmt = $db->prepare("
                        INSERT INTO patients (medical_record_no, full_name, gender, birth_date, age, phone, address, allergies, medical_history)
                        VALUES (:rm, :name, :gender, NULL, :age, :phone, :address, :allergies, :history)
                    ");

                    $stmt->execute([
                        ':rm' => $medical_record_no,
                        ':name' => $full_name,
                        ':gender' => $gender,
                        ':age' => $age,
                        ':phone' => $phone,
                        ':address' => $address ?: null,
                        ':allergies' => $allergies ?: null,
                        ':history' => $medical_history ?: null
                    ]);

                    $success_count++;
                }

                $db->commit();

                // Audit log
                if ($success_count > 0) {
                    $auditStmt = $db->prepare("INSERT INTO audit_log (user_id, action, table_name, record_id, new_values, ip_address, user_agent) VALUES (:user_id, 'import', 'patients', :record_id, :new_values, :ip, :ua)");
                    $auditStmt->execute([
                        ':user_id' => $_SESSION['user_id'] ?? 0,
                        ':record_id' => "imported_$success_count",
                        ':new_values' => json_encode([
                            'success_count' => $success_count,
                            'error_count' => $error_count,
                            'filename' => $_FILES['csv_file']['name']
                        ]),
                        ':ip' => $_SERVER['REMOTE_ADDR'] ?? '',
                        ':ua' => $_SERVER['HTTP_USER_AGENT'] ?? ''
                    ]);
                }

                if ($success_count > 0) {
                    $message = "Berhasil import $success_count data pasien";
                    $message_type = 'success';
                }

                if ($error_count > 0) {
                    $message .= "<br><br><strong>Error ($error_count):</strong><br>" . implode('<br>', array_slice($errors, 0, 10));
                    if ($error_count > 10) {
                        $message .= "<br>... dan " . ($error_count - 10) . " error lainnya";
                    }
                    $message_type = $success_count > 0 ? 'warning' : 'error';
                }

            } catch (PDOException $e) {
                $db->rollBack();
                $message = "Gagal import data: " . htmlspecialchars($e->getMessage());
                $message_type = 'error';
            }

            fclose($file);
        } else {
            $message = "Gagal membaca file CSV";
            $message_type = 'error';
        }
    } else {
        $message = "Gagal upload file. Pastikan file CSV valid";
        $message_type = 'error';
    }
}

// Render header and sidebar AFTER processing
require_once __DIR__ . '/../../../includes/header.php';
require_once __DIR__ . '/../../../includes/sidebar.php';
?>

<div class="nexus-page-header" style="margin-bottom: 1.5rem;">
    <div>
        <h1 class="nexus-page-title">Import Data Pasien</h1>
        <div class="nexus-breadcrumb">
            <a href="../dashboard.php">Dashboard</a>
            <span>/</span>
            <a href="index.php">Pasien</a>
            <span>/</span>
            <span>Import</span>
        </div>
    </div>
</div>

<?php if ($message): ?>
    <div class="nexus-alert nexus-alert-<?php echo $message_type; ?>" style="margin-bottom: 1.5rem;">
        <i class="fas fa-<?php echo $message_type === 'success' ? 'check-circle' : ($message_type === 'warning' ? 'exclamation-triangle' : 'exclamation-circle'); ?>"></i>
        <span><?php echo $message; ?></span>
    </div>
<?php endif; ?>

<div class="nexus-card" style="max-width: 800px;">
    <div class="nexus-card-body">
        <div class="nexus-import-guide">
            <h3><i class="fas fa-info-circle"></i> Petunjuk Import CSV</h3>
            <ul>
                <li>Format file: <strong>CSV (Comma Separated Values)</strong></li>
                <li>Encoding file: <strong>UTF-8</strong></li>
                <li>Delimiter: <strong>Koma (,)</strong></li>
                <li>Baris pertama akan diabaikan (header)</li>
                <li>Kolom yang diharapkan (dalam urutan):</li>
            </ul>
            <div class="nexus-import-example">
                <code>medical_record_no, full_name, gender, age, phone, address, allergies, medical_history</code>
            </div>
            <div class="nexus-import-example">
                <strong>Contoh data:</strong><br>
                <code>RM0001, Budi Santoso, L, 25, 08123456789, Jl. Mawar No. 10, Tidak ada, Tidak ada</code>
            </div>
            <div class="nexus-import-notes">
                <strong>Catatan:</strong>
                <ul>
                    <li>Kolom <code>gender</code>: L = Laki-laki, P = Perempuan</li>
                    <li>No. Rekam Medis harus unik dan tidak boleh duplikat</li>
                    <li>Data yang sudah ada akan dilewati (skip)</li>
                </ul>
            </div>
        </div>

        <div style="margin-bottom: 1.5rem;">
            <a href="template.csv" class="nexus-btn nexus-btn-outline" download>
                <i class="fas fa-download"></i> Download Template CSV
            </a>
        </div>

        <form method="POST" enctype="multipart/form-data" style="display: flex; flex-direction: column; gap: 1.5rem;">
            <?php echo csrf_field(); ?>
            <div>
                <label class="nexus-form-label">Pilih File CSV *</label>
                <input type="file" name="csv_file" accept=".csv" class="nexus-input" required style="padding: 0.5rem;">
                <div style="font-size: 0.75rem; color: var(--color-base-content); opacity: 0.7; margin-top: 0.25rem;">
                    Maksimal ukuran file: 10MB
                </div>
            </div>

            <div style="display: flex; gap: 0.75rem; padding-top: 1rem; border-top: 1px solid var(--color-base-300);">
                <button type="submit" name="import_csv" class="nexus-btn nexus-btn-primary">
                    <i class="fas fa-upload"></i> Import Data
                </button>
                <a href="index.php" class="nexus-btn nexus-btn-ghost">Batal</a>
            </div>
        </form>
    </div>
</div>

<?php require_once __DIR__ . '/../../../includes/sidebar_end.php'; ?>
