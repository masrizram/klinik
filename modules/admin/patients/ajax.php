<?php
// Start output buffering IMMEDIATELY to prevent any unwanted output
ob_start();

// Include config for database access and session handling
require_once __DIR__ . '/../../../config/config.php';

// ==========================================
// AJAX HANDLERS (before any output)
// ==========================================

// Handle AJAX: Bulk actions
if (isset($_POST['ajax_bulk_action'])) {
    if (!Session::isLoggedIn() || !Session::isAdmin()) {
        ob_end_clean();
        header('Content-Type: application/json');
        echo json_encode(['success' => false, 'message' => 'Unauthorized']);
        die();
    }

    verify_csrf_ajax();

    $db = Database::getInstance()->getConnection();
    $action = $_POST['bulk_action'] ?? '';
    $ids = isset($_POST['ids']) ? json_decode($_POST['ids'], true) : [];

    if (empty($ids) || !is_array($ids)) {
        ob_end_clean();
        header('Content-Type: application/json');
        echo json_encode(['success' => false, 'message' => 'Tidak ada data yang dipilih']);
        die();
    }

    // Sanitize IDs
    $ids = array_map('intval', $ids);
    $ids = array_filter($ids, function($v) { return $v > 0; });

    if (empty($ids)) {
        ob_end_clean();
        header('Content-Type: application/json');
        echo json_encode(['success' => false, 'message' => 'ID tidak valid']);
        die();
    }

    $placeholders = implode(',', array_fill(0, count($ids), '?'));
    $affected = 0;

    try {
        switch ($action) {
            case 'delete':
                // diagnosis_results.patient_id uses ON DELETE SET NULL, so safe
                $stmt = $db->prepare("DELETE FROM patients WHERE id IN ($placeholders)");
                $stmt->execute($ids);
                $affected = $stmt->rowCount();
                $msg = "$affected pasien berhasil dihapus";
                break;
            default:
                ob_end_clean();
                header('Content-Type: application/json');
                echo json_encode(['success' => false, 'message' => 'Aksi tidak dikenal']);
                die();
        }

        // Audit log
        $auditStmt = $db->prepare("INSERT INTO audit_log (user_id, action, table_name, record_id, new_values, ip_address, user_agent) VALUES (:user_id, :action, 'patients', :record_id, :new_values, :ip, :ua)");
        $auditStmt->execute([
            ':user_id' => $_SESSION['user_id'] ?? 0,
            ':action' => 'bulk_' . $action,
            ':record_id' => implode(',', $ids),
            ':new_values' => json_encode(['action' => $action, 'ids' => $ids, 'affected' => $affected]),
            ':ip' => $_SERVER['REMOTE_ADDR'] ?? '',
            ':ua' => $_SERVER['HTTP_USER_AGENT'] ?? ''
        ]);

        ob_end_clean();
        header('Content-Type: application/json');
        echo json_encode(['success' => true, 'message' => $msg, 'affected' => $affected]);
    } catch (PDOException $e) {
        ob_end_clean();
        header('Content-Type: application/json');
        echo json_encode(['success' => false, 'message' => 'Gagal memproses aksi: ' . $e->getMessage()]);
    }
    die();
}

// Handle AJAX: Inline edit
if (isset($_POST['ajax_inline_edit'])) {
    if (!Session::isLoggedIn() || !Session::isAdmin()) {
        ob_end_clean();
        header('Content-Type: application/json');
        echo json_encode(['success' => false, 'message' => 'Unauthorized']);
        die();
    }

    verify_csrf_ajax();

    $db = Database::getInstance()->getConnection();
    $id = (int)$_POST['id'];
    $field = $_POST['field'] ?? '';
    $value = trim($_POST['value'] ?? '');

    $allowed_fields = ['full_name', 'phone', 'address'];

    if (!in_array($field, $allowed_fields)) {
        ob_end_clean();
        header('Content-Type: application/json');
        echo json_encode(['success' => false, 'message' => 'Field tidak valid']);
        die();
    }

    if (empty($value) && $field !== 'address') {
        ob_end_clean();
        header('Content-Type: application/json');
        echo json_encode(['success' => false, 'message' => 'Nilai tidak boleh kosong']);
        die();
    }

    try {
        // Check duplicate medical record no if editing
        if ($field === 'medical_record_no') {
            $stmt = $db->prepare("SELECT id FROM patients WHERE medical_record_no = :no AND id != :id");
            $stmt->execute([':no' => $value, ':id' => $id]);
            if ($stmt->fetch()) {
                ob_end_clean();
                header('Content-Type: application/json');
                echo json_encode(['success' => false, 'message' => 'No. Rekam Medis sudah digunakan']);
                die();
            }
        }

        $stmt = $db->prepare("UPDATE patients SET $field = :value WHERE id = :id");
        $stmt->execute([':value' => $value, ':id' => $id]);

        // Audit log
        $auditStmt = $db->prepare("INSERT INTO audit_log (user_id, action, table_name, record_id, new_values, ip_address, user_agent) VALUES (:user_id, 'inline_edit', 'patients', :record_id, :new_values, :ip, :ua)");
        $auditStmt->execute([
            ':user_id' => $_SESSION['user_id'] ?? 0,
            ':record_id' => $id,
            ':new_values' => json_encode(['field' => $field, 'new_value' => $value]),
            ':ip' => $_SERVER['REMOTE_ADDR'] ?? '',
            ':ua' => $_SERVER['HTTP_USER_AGENT'] ?? ''
        ]);

        ob_end_clean();
        header('Content-Type: application/json');
        echo json_encode(['success' => true, 'message' => 'Data berhasil diperbarui']);
    } catch (PDOException $e) {
        ob_end_clean();
        header('Content-Type: application/json');
        echo json_encode(['success' => false, 'message' => 'Gagal memperbarui data']);
    }
    die();
}

// Handle AJAX: Delete
if (isset($_POST['ajax_delete'])) {
    if (!Session::isLoggedIn() || !Session::isAdmin()) {
        ob_end_clean();
        header('Content-Type: application/json');
        echo json_encode(['success' => false, 'message' => 'Unauthorized']);
        die();
    }

    verify_csrf_ajax();

    $db = Database::getInstance()->getConnection();
    $id = (int)$_POST['id'];

    try {
        $stmt = $db->prepare("DELETE FROM patients WHERE id = :id");
        $stmt->execute([':id' => $id]);

        // Audit log
        $auditStmt = $db->prepare("INSERT INTO audit_log (user_id, action, table_name, record_id, new_values, ip_address, user_agent) VALUES (:user_id, 'delete', 'patients', :record_id, :new_values, :ip, :ua)");
        $auditStmt->execute([
            ':user_id' => $_SESSION['user_id'] ?? 0,
            ':record_id' => $id,
            ':new_values' => json_encode(['deleted' => true]),
            ':ip' => $_SERVER['REMOTE_ADDR'] ?? '',
            ':ua' => $_SERVER['HTTP_USER_AGENT'] ?? ''
        ]);

        ob_end_clean();
        header('Content-Type: application/json');
        echo json_encode(['success' => true, 'message' => 'Data pasien berhasil dihapus']);
    } catch (PDOException $e) {
        ob_end_clean();
        header('Content-Type: application/json');
        echo json_encode(['success' => false, 'message' => 'Gagal menghapus: data ini masih memiliki riwayat diagnosis']);
    }
    die();
}

// Handle AJAX: Export CSV
if (isset($_POST['ajax_export_csv'])) {
    if (!Session::isLoggedIn() || !Session::isAdmin()) {
        ob_end_clean();
        header('Content-Type: application/json');
        echo json_encode(['success' => false, 'message' => 'Unauthorized']);
        die();
    }

    $db = Database::getInstance()->getConnection();
    $search = trim($_POST['search'] ?? '');
    $gender = trim($_POST['gender'] ?? '');

    $sql = "SELECT medical_record_no, full_name, gender, age, phone, address, allergies, medical_history, created_at FROM patients WHERE 1=1";
    $params = [];
    if ($search !== '') {
        $sql .= " AND (full_name LIKE :search OR medical_record_no LIKE :search)";
        $params[':search'] = "%$search%";
    }
    if ($gender !== '') {
        $sql .= " AND gender = :gender";
        $params[':gender'] = $gender;
    }
    $sql .= " ORDER BY created_at DESC";

    $stmt = $db->prepare($sql);
    $stmt->execute($params);
    $data = $stmt->fetchAll();

    ob_end_clean();
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="data_pasien_' . date('Y-m-d') . '.csv"');
    $output = fopen('php://output', 'w');
    fputcsv($output, ['No RM', 'Nama', 'Gender', 'Usia', 'Telepon', 'Alamat', 'Alergi', 'Riwayat Medis', 'Tgl Daftar']);
    foreach ($data as $row) {
        fputcsv($output, [
            $row['medical_record_no'],
            $row['full_name'],
            $row['gender'] == 'L' ? 'Laki-laki' : ($row['gender'] == 'P' ? 'Perempuan' : '-'),
            $row['age'],
            $row['phone'],
            $row['address'],
            $row['allergies'],
            $row['medical_history'],
            $row['created_at']
        ]);
    }
    fclose($output);
    die();
}

// Clear output buffer for normal page rendering
ob_end_clean();