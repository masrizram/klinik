<?php
$pageTitle = 'Import Data Aturan';
$current_page = 'rules';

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

                    // Expected columns: rule_code, disease_code, description, is_active
                    if (count($row) < 2) continue;

                    $rule_code = trim($row[0]);
                    $disease_code = trim($row[1]);
                    $description = trim($row[2] ?? '');
                    $is_active = isset($row[3]) ? (int)$row[3] : 1;

                    // Validation
                    if (empty($rule_code) || empty($disease_code)) {
                        $error_count++;
                        $errors[] = "Baris $line_number: Kode aturan dan kode penyakit harus diisi";
                        continue;
                    }

                    // Look up disease by code
                    $stmt = $db->prepare("SELECT id FROM diseases WHERE disease_code = :dcode");
                    $stmt->execute([':dcode' => $disease_code]);
                    $disease = $stmt->fetch();
                    if (!$disease) {
                        $error_count++;
                        $errors[] = "Baris $line_number: Kode penyakit '$disease_code' tidak ditemukan (skip)";
                        continue;
                    }

                    // Check if rule_code already exists
                    $stmt = $db->prepare("SELECT id FROM rules WHERE rule_code = :code");
                    $stmt->execute([':code' => $rule_code]);
                    if ($stmt->fetch()) {
                        $error_count++;
                        $errors[] = "Baris $line_number: Kode aturan '$rule_code' sudah ada (skip)";
                        continue;
                    }

                    // Insert rule
                    $stmt = $db->prepare("
                        INSERT INTO rules (rule_code, disease_id, description, is_active)
                        VALUES (:code, :did, :desc, :active)
                    ");

                    $stmt->execute([
                        ':code' => $rule_code,
                        ':did' => $disease['id'],
                        ':desc' => $description ?: null,
                        ':active' => $is_active
                    ]);

                    $success_count++;
                }

                $db->commit();

                // Audit log
                if ($success_count > 0) {
                    $auditStmt = $db->prepare("INSERT INTO audit_log (user_id, action, table_name, record_id, new_values, ip_address, user_agent) VALUES (:user_id, 'import', 'rules', :record_id, :new_values, :ip, :ua)");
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
                    $message = "Berhasil import $success_count data aturan";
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
        <h1 class="nexus-page-title">Import Data Aturan</h1>
        <div class="nexus-breadcrumb">
            <a href="../dashboard.php">Dashboard</a>
            <span>/</span>
            <a href="index.php">Aturan</a>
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
                <code>rule_code, disease_code, description, is_active</code>
            </div>
            <div class="nexus-import-example">
                <strong>Contoh data:</strong><br>
                <code>R046, P01, Aturan untuk karies sederhana, 1</code>
            </div>
            <div class="nexus-import-notes">
                <strong>Catatan:</strong>
                <ul>
                    <li>Kolom <code>is_active</code>: 1 = Aktif, 0 = Nonaktif (opsional, default: 1)</li>
                    <li>Kode penyakit harus sudah terdaftar di tabel diseases</li>
                    <li>Kode aturan harus unik dan tidak boleh duplikat</li>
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