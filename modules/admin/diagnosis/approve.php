<?php
require_once __DIR__ . '/../../../config/config.php';
require_once __DIR__ . '/../../../modules/libraries/Auth.php';

$auth = new Auth();
$auth->requireAdmin();

$db = Database::getInstance()->getConnection();

$id = (int)($_GET['id'] ?? 0);
$action = $_GET['action'] ?? '';

$stmt = $db->prepare("SELECT * FROM diagnosis_results WHERE id = :id");
$stmt->execute([':id' => $id]);
$diagnosis = $stmt->fetch();

if (!$diagnosis) {
    header('Location: index.php');
    exit;
}

$validActions = ['approve', 'reject'];
if (!in_array($action, $validActions)) {
    header('Location: index.php');
    exit;
}

$status = ($action === 'approve') ? 'approved' : 'rejected';

// Start transaction for data consistency
$db->beginTransaction();

try {
    // Update diagnosis status
    $stmt = $db->prepare("
        UPDATE diagnosis_results 
        SET approval_status = :status, approved_by = :user_id, approved_at = NOW() 
        WHERE id = :id
    ");
    $stmt->execute([
        ':status' => $status,
        ':user_id' => $_SESSION['user_id'],
        ':id' => $id
    ]);
    
    // If approved and patient_id is NULL, create patient record automatically
    if ($status === 'approved' && empty($diagnosis['patient_id'])) {
        // Check if patient with same name already exists (case-insensitive)
        $checkStmt = $db->prepare("SELECT id FROM patients WHERE LOWER(full_name) = LOWER(:name) LIMIT 1");
        $checkStmt->execute([':name' => $diagnosis['patient_name']]);
        $existingPatient = $checkStmt->fetch();

        if (!$existingPatient && !empty($diagnosis['patient_name']) && $diagnosis['patient_name'] !== 'Anonim') {
            // Generate unique medical record number
            $recordCount = (int)$db->query("SELECT COUNT(*) as cnt FROM patients")->fetch()['cnt'];
            $medicalRecordNo = 'RM-' . str_pad($recordCount + 1, 3, '0', STR_PAD_LEFT);
            while (true) {
                $rmCheck = $db->prepare("SELECT id FROM patients WHERE medical_record_no = :rm LIMIT 1");
                $rmCheck->execute([':rm' => $medicalRecordNo]);
                if (!$rmCheck->fetch()) break;
                $recordCount++;
                $medicalRecordNo = 'RM-' . str_pad($recordCount + 1, 3, '0', STR_PAD_LEFT);
            }

            // Create new patient record (carry over data from diagnosis_results)
            $insertStmt = $db->prepare("
                INSERT INTO patients (medical_record_no, full_name, gender, birth_date, age, phone, address, created_at)
                VALUES (:medical_record_no, :full_name, :gender, :birth, :age, :phone, :address, NOW())
            ");
            $insertStmt->execute([
                ':medical_record_no' => $medicalRecordNo,
                ':full_name' => $diagnosis['patient_name'],
                ':gender' => !empty($diagnosis['patient_gender']) ? $diagnosis['patient_gender'] : null,
                ':birth' => !empty($diagnosis['patient_birth_date']) ? $diagnosis['patient_birth_date'] : null,
                ':age' => $diagnosis['patient_age'],
                ':phone' => !empty($diagnosis['patient_phone']) ? $diagnosis['patient_phone'] : null,
                ':address' => !empty($diagnosis['patient_address']) ? $diagnosis['patient_address'] : null,
            ]);

            $newPatientId = $db->lastInsertId();

            // Update diagnosis_results with the new patient_id
            $updateStmt = $db->prepare("UPDATE diagnosis_results SET patient_id = :patient_id WHERE id = :id");
            $updateStmt->execute([
                ':patient_id' => $newPatientId,
                ':id' => $id
            ]);
        }
    }
    
    $db->commit();
    header('Location: index.php?' . $action . 'd=1');
    exit;
    
} catch (Exception $e) {
    $db->rollBack();
    error_log("Failed to approve diagnosis: " . $e->getMessage());
    header('Location: index.php?error=1');
    exit;
}
?>
