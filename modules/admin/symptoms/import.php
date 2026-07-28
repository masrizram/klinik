<?php
$pageTitle = 'Import Data Gejala';
$current_page = 'symptoms';
require_once __DIR__ . '/../../../config/config.php';
require_once __DIR__ . '/../../../modules/libraries/Auth.php';

$auth = new Auth();
$auth->requireAdmin();
$db = Database::getInstance()->getConnection();
$message = '';
$message_type = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['import_csv'])) {
    verify_csrf();

    if (isset($_FILES['csv_file']) && $_FILES['csv_file']['error'] === UPLOAD_ERR_OK) {
        $file = fopen($_FILES['csv_file']['tmp_name'], 'r');
        if ($file !== FALSE) {
            $success_count = 0;
            $error_count = 0;
            $errors = [];
            $line_number = 0;

            fgetcsv($file);
            $db->beginTransaction();

            try {
                while (($row = fgetcsv($file)) !== FALSE) {
                    $line_number++;
                    if (count($row) < 2) continue;

                    $symptom_code = trim($row[0]);
                    $symptom_name = trim($row[1]);
                    $description = trim($row[2] ?? '');
                    $symptom_type = trim($row[3] ?? 'minor');
                    $weight = isset($row[4]) && $row[4] !== '' ? floatval($row[4]) : 1;
                    $category = trim($row[5] ?? 'umum');
                    $is_active = isset($row[6]) ? (int)$row[6] : 1;

                    if (empty($symptom_code) || empty($symptom_name)) {
                        $error_count++;
                        $errors[] = "Baris $line_number: Kode dan nama gejala harus diisi";
                        continue;
                    }

                    $stmt = $db->prepare("SELECT id FROM symptoms WHERE symptom_code = :code");
                    $stmt->execute([':code' => $symptom_code]);
                    if ($stmt->fetch()) {
                        $error_count++;
                        $errors[] = "Baris $line_number: Kode gejala '$symptom_code' sudah ada (skip)";
                        continue;
                    }

                    $stmt = $db->prepare("INSERT INTO symptoms (symptom_code, symptom_name, description, symptom_type, weight, category, is_active) VALUES (:code, :name, :desc, :type, :weight, :category, :active)");
                    $stmt->execute([
                        ':code' => $symptom_code, ':name' => $symptom_name, ':desc' => $description ?: null,
                        ':type' => $symptom_type, ':weight' => $weight, ':category' => $category, ':active' => $is_active
                    ]);
                    $success_count++;
                }

                $db->commit();

                if ($success_count > 0) {
                    $auditStmt = $db->prepare("INSERT INTO audit_log (user_id, action, table_name, record_id, new_values, ip_address, user_agent) VALUES (:user_id, 'import', 'symptoms', :record_id, :new_values, :ip, :ua)");
                    $auditStmt->execute([
                        ':user_id' => $_SESSION['user_id'] ?? 0, ':record_id' => "imported_$success_count",
                        ':new_values' => json_encode(['success_count' => $success_count, 'error_count' => $error_count, 'filename' => $_FILES['csv_file']['name']]),
                        ':ip' => $_SERVER['REMOTE_ADDR'] ?? '', ':ua' => $_SERVER['HTTP_USER_AGENT'] ?? ''
                    ]);
                }

                if ($success_count > 0) {
                    $message = "Berhasil import $success_count data gejala";
                    $message_type = 'success';
                }
                if ($error_count > 0) {
                    $message .= "<br><br><strong>Error ($error_count):</strong><br>" . implode('<br>', array_slice($errors, 0, 10));
                    if ($error_count > 10) $message .= "<br>... dan " . ($error_count - 10) . " error lainnya";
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

require_once __DIR__ . '/../../../includes/header.php';
require_once __DIR__ . '/../../../includes/sidebar.php';
?>
<div class="nexus-page-header" style="margin-bottom: 1.5rem;">
    <div>
        <h1 class="nexus-page-title">Import Data Gejala</h1>
        <div class="nexus-breadcrumb">
            <a href="../dashboard.php">Dashboard</a><span>/</span>
            <a href="index.php">Gejala</a><span>/</span><span>Import</span>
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
                <code>symptom_code, symptom_name, description, symptom_type, weight, category, is_active</code>
            </div>
            <div class="nexus-import-example">
                <strong>Contoh data:</strong><br>
                <code>G48, Benih gigi abnormal, Pertumbuhan gigi yang tumbuh di posisi tidak normal, minor, 1, gigi, 1</code>
            </div>
            <div class="nexus-import-notes">
                <strong>Catatan:</strong>
                <ul>
                    <li>Kolom <code>symptom_type</code>: mayor atau minor (opsional, default: minor)</li>
                    <li>Kolom <code>weight</code>: angka desimal (opsional, default: 1)</li>
                    <li>Kolom <code>category</code>: misal umum, gigi, gusi, lidah (opsional, default: umum)</li>
                    <li>Kolom <code>is_active</code>: 1 = Aktif, 0 = Nonaktif (opsional, default: 1)</li>
                    <li>Kode gejala harus unik dan tidak boleh duplikat</li>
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
