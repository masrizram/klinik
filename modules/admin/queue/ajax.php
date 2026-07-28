<?php
// Start output buffering IMMEDIATELY to prevent any unwanted output
ob_start();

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
                $stmt = $db->prepare("DELETE FROM patient_queue WHERE id IN ($placeholders)");
                $stmt->execute($ids);
                $affected = $stmt->rowCount();
                $msg = "$affected antrian berhasil dihapus";
                break;
            case 'cancel':
                // Hanya batalkan antrian yang belum selesai
                $stmt = $db->prepare("UPDATE patient_queue SET status = 'cancelled', completed_at = NOW() WHERE id IN ($placeholders) AND status NOT IN ('completed','cancelled')");
                $stmt->execute($ids);
                $affected = $stmt->rowCount();
                $msg = "$affected antrian berhasil dibatalkan";
                break;
            case 'complete':
                $stmt = $db->prepare("UPDATE patient_queue SET status = 'completed', completed_at = NOW() WHERE id IN ($placeholders) AND status NOT IN ('completed')");
                $stmt->execute($ids);
                $affected = $stmt->rowCount();
                $msg = "$affected antrian berhasil ditandai selesai";
                break;
            default:
                ob_end_clean();
                header('Content-Type: application/json');
                echo json_encode(['success' => false, 'message' => 'Aksi tidak dikenal']);
                die();
        }

        // Audit log
        $auditStmt = $db->prepare("INSERT INTO audit_log (user_id, action, table_name, record_id, new_values, ip_address, user_agent) VALUES (:user_id, :action, 'patient_queue', :record_id, :new_values, :ip, :ua)");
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

    $allowed_fields = ['patient_name', 'complaint', 'queue_number'];

    if (!in_array($field, $allowed_fields)) {
        ob_end_clean();
        header('Content-Type: application/json');
        echo json_encode(['success' => false, 'message' => 'Field tidak valid']);
        die();
    }

    if ($field === 'queue_number' && $value === '') {
        ob_end_clean();
        header('Content-Type: application/json');
        echo json_encode(['success' => false, 'message' => 'Nilai tidak boleh kosong']);
        die();
    }
    if ($field === 'patient_name' && $value === '') {
        ob_end_clean();
        header('Content-Type: application/json');
        echo json_encode(['success' => false, 'message' => 'Nilai tidak boleh kosong']);
        die();
    }

    try {
        // Check duplicate queue number if editing
        if ($field === 'queue_number') {
            $stmt = $db->prepare("SELECT id FROM patient_queue WHERE queue_number = :qn AND id != :id");
            $stmt->execute([':qn' => $value, ':id' => $id]);
            if ($stmt->fetch()) {
                ob_end_clean();
                header('Content-Type: application/json');
                echo json_encode(['success' => false, 'message' => 'Nomor antrian sudah digunakan']);
                die();
            }
        }

        $stmt = $db->prepare("UPDATE patient_queue SET $field = :value WHERE id = :id");
        $stmt->execute([':value' => $value, ':id' => $id]);

        // Audit log
        $auditStmt = $db->prepare("INSERT INTO audit_log (user_id, action, table_name, record_id, new_values, ip_address, user_agent) VALUES (:user_id, 'inline_edit', 'patient_queue', :record_id, :new_values, :ip, :ua)");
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
        $stmt = $db->prepare("DELETE FROM patient_queue WHERE id = :id");
        $stmt->execute([':id' => $id]);

        // Audit log
        $auditStmt = $db->prepare("INSERT INTO audit_log (user_id, action, table_name, record_id, new_values, ip_address, user_agent) VALUES (:user_id, 'delete', 'patient_queue', :record_id, :new_values, :ip, :ua)");
        $auditStmt->execute([
            ':user_id' => $_SESSION['user_id'] ?? 0,
            ':record_id' => $id,
            ':new_values' => json_encode(['deleted' => true]),
            ':ip' => $_SERVER['REMOTE_ADDR'] ?? '',
            ':ua' => $_SERVER['HTTP_USER_AGENT'] ?? ''
        ]);

        ob_end_clean();
        header('Content-Type: application/json');
        echo json_encode(['success' => true, 'message' => 'Data antrian berhasil dihapus']);
    } catch (PDOException $e) {
        ob_end_clean();
        header('Content-Type: application/json');
        echo json_encode(['success' => false, 'message' => 'Gagal menghapus: ' . $e->getMessage()]);
    }
    die();
}

// Handle AJAX: Status transition
if (isset($_POST['ajax_status'])) {
    if (!Session::isLoggedIn() || !Session::isAdmin()) {
        ob_end_clean();
        header('Content-Type: application/json');
        echo json_encode(['success' => false, 'message' => 'Unauthorized']);
        die();
    }

    verify_csrf_ajax();

    $db = Database::getInstance()->getConnection();
    $id = (int)$_POST['id'];
    $newStatus = $_POST['status'] ?? '';

    $allowed = ['waiting','called','in_progress','completed','cancelled'];
    if (!in_array($newStatus, $allowed)) {
        ob_end_clean();
        header('Content-Type: application/json');
        echo json_encode(['success' => false, 'message' => 'Status tidak valid']);
        die();
    }

    try {
        if ($newStatus === 'called') {
            $stmt = $db->prepare("UPDATE patient_queue SET status = 'called', called_at = NOW() WHERE id = :id");
        } elseif ($newStatus === 'completed') {
            $stmt = $db->prepare("UPDATE patient_queue SET status = 'completed', completed_at = NOW() WHERE id = :id");
        } elseif ($newStatus === 'cancelled') {
            $stmt = $db->prepare("UPDATE patient_queue SET status = 'cancelled', completed_at = NOW() WHERE id = :id");
        } else {
            $stmt = $db->prepare("UPDATE patient_queue SET status = :s WHERE id = :id");
        }
        $stmt->execute($newStatus === 'called' || $newStatus === 'completed' || $newStatus === 'cancelled'
            ? [':id' => $id]
            : [':s' => $newStatus, ':id' => $id]);

        // Audit log
        $auditStmt = $db->prepare("INSERT INTO audit_log (user_id, action, table_name, record_id, new_values, ip_address, user_agent) VALUES (:user_id, 'status_change', 'patient_queue', :record_id, :new_values, :ip, :ua)");
        $auditStmt->execute([
            ':user_id' => $_SESSION['user_id'] ?? 0,
            ':record_id' => $id,
            ':new_values' => json_encode(['status' => $newStatus]),
            ':ip' => $_SERVER['REMOTE_ADDR'] ?? '',
            ':ua' => $_SERVER['HTTP_USER_AGENT'] ?? ''
        ]);

        ob_end_clean();
        header('Content-Type: application/json');
        echo json_encode(['success' => true, 'message' => 'Status antrian berhasil diperbarui', 'status' => $newStatus]);
    } catch (PDOException $e) {
        ob_end_clean();
        header('Content-Type: application/json');
        echo json_encode(['success' => false, 'message' => 'Gagal mengubah status antrian']);
    }
    die();
}

// Handle AJAX: Assign doctor
if (isset($_POST['ajax_assign'])) {
    if (!Session::isLoggedIn() || !Session::isAdmin()) {
        ob_end_clean();
        header('Content-Type: application/json');
        echo json_encode(['success' => false, 'message' => 'Unauthorized']);
        die();
    }

    verify_csrf_ajax();

    $db = Database::getInstance()->getConnection();
    $id = (int)$_POST['id'];
    $doctor_id = !empty($_POST['doctor_id']) ? (int)$_POST['doctor_id'] : null;

    try {
        $stmt = $db->prepare("UPDATE patient_queue SET assigned_doctor_id = :did WHERE id = :id");
        $stmt->execute([':did' => $doctor_id, ':id' => $id]);

        $doctor_name = '-';
        if ($doctor_id) {
            $dstmt = $db->prepare("SELECT full_name FROM users WHERE id = :id");
            $dstmt->execute([':id' => $doctor_id]);
            $doctor_name = $dstmt->fetchColumn() ?: '-';
        }

        // Audit log
        $auditStmt = $db->prepare("INSERT INTO audit_log (user_id, action, table_name, record_id, new_values, ip_address, user_agent) VALUES (:user_id, 'assign_doctor', 'patient_queue', :record_id, :new_values, :ip, :ua)");
        $auditStmt->execute([
            ':user_id' => $_SESSION['user_id'] ?? 0,
            ':record_id' => $id,
            ':new_values' => json_encode(['doctor_id' => $doctor_id]),
            ':ip' => $_SERVER['REMOTE_ADDR'] ?? '',
            ':ua' => $_SERVER['HTTP_USER_AGENT'] ?? ''
        ]);

        ob_end_clean();
        header('Content-Type: application/json');
        echo json_encode(['success' => true, 'message' => 'Dokter berhasil diperbarui', 'doctor_name' => $doctor_name]);
    } catch (PDOException $e) {
        ob_end_clean();
        header('Content-Type: application/json');
        echo json_encode(['success' => false, 'message' => 'Gagal memperbarui dokter']);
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
    $status = trim($_POST['status'] ?? '');
    $doctor = trim($_POST['doctor'] ?? '');
    $date_from = trim($_POST['date_from'] ?? '');
    $date_to = trim($_POST['date_to'] ?? '');

    $sql = "SELECT q.queue_number, q.patient_name, q.patient_phone, q.complaint, q.status, u.full_name as doctor, d.disease_name, q.created_at
             FROM patient_queue q
             LEFT JOIN users u ON q.assigned_doctor_id = u.id
             LEFT JOIN diagnosis_results dr ON q.diagnosis_result_id = dr.id
             LEFT JOIN diseases d ON dr.disease_id = d.id
             WHERE 1=1";
    $params = [];
    if ($search !== '') {
        $sql .= " AND (q.patient_name LIKE :search OR q.queue_number LIKE :search)";
        $params[':search'] = "%$search%";
    }
    if ($status !== '') {
        $sql .= " AND q.status = :status";
        $params[':status'] = $status;
    }
    if ($doctor !== '') {
        $sql .= " AND q.assigned_doctor_id = :doctor";
        $params[':doctor'] = (int)$doctor;
    }
    if ($date_from !== '') {
        $sql .= " AND DATE(q.created_at) >= :date_from";
        $params[':date_from'] = $date_from;
    }
    if ($date_to !== '') {
        $sql .= " AND DATE(q.created_at) <= :date_to";
        $params[':date_to'] = $date_to;
    }
    $sql .= " ORDER BY q.created_at ASC";

    $stmt = $db->prepare($sql);
    $stmt->execute($params);
    $data = $stmt->fetchAll();

    ob_end_clean();
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="data_antrian_' . date('Y-m-d') . '.csv"');
    $output = fopen('php://output', 'w');
    fputcsv($output, ['No. Antrian', 'Nama Pasien', 'No. HP', 'Keluhan', 'Status', 'Dokter', 'Diagnosis', 'Tgl Daftar']);
    foreach ($data as $row) {
        fputcsv($output, [
            $row['queue_number'],
            $row['patient_name'],
            $row['patient_phone'],
            $row['complaint'],
            ucfirst(str_replace('_', ' ', $row['status'])),
            $row['doctor'],
            $row['disease_name'],
            $row['created_at']
        ]);
    }
    fclose($output);
    die();
}

// Handle AJAX: Create new queue
if (isset($_POST['ajax_create'])) {
    if (!Session::isLoggedIn() || !Session::isAdmin()) {
        ob_end_clean();
        header('Content-Type: application/json');
        echo json_encode(['success' => false, 'message' => 'Unauthorized']);
        die();
    }

    verify_csrf_ajax();

    $db = Database::getInstance()->getConnection();
    $patient_name = trim($_POST['patient_name'] ?? '');
    $patient_phone = trim($_POST['patient_phone'] ?? '');
    $complaint = trim($_POST['complaint'] ?? '');
    $doctor_id = !empty($_POST['doctor_id']) ? (int)$_POST['doctor_id'] : null;

    if ($patient_name === '') {
        ob_end_clean();
        header('Content-Type: application/json');
        echo json_encode(['success' => false, 'message' => 'Nama pasien wajib diisi']);
        die();
    }

    try {
        // Auto-generate queue number: prefix 'A' + daily running number (reset each day)
        $stmt = $db->prepare("SELECT COALESCE(MAX(CAST(SUBSTRING(queue_number,2) AS UNSIGNED)),0)+1 AS next_num FROM patient_queue WHERE DATE(created_at) = CURDATE() AND queue_number REGEXP '^A[0-9]+$'");
        $stmt->execute();
        $next = (int)$stmt->fetchColumn();
        $queue_number = 'A' . str_pad($next, 3, '0', STR_PAD_LEFT);

        $stmt = $db->prepare("INSERT INTO patient_queue (queue_number, patient_name, patient_phone, complaint, status, assigned_doctor_id, created_at) VALUES (:qn, :pn, :pp, :c, 'waiting', :did, NOW())");
        $stmt->execute([
            ':qn' => $queue_number,
            ':pn' => $patient_name,
            ':pp' => $patient_phone ?: null,
            ':c' => $complaint ?: null,
            ':did' => $doctor_id
        ]);
        $newId = $db->lastInsertId();

        // Audit log
        $auditStmt = $db->prepare("INSERT INTO audit_log (user_id, action, table_name, record_id, new_values, ip_address, user_agent) VALUES (:user_id, 'create', 'patient_queue', :record_id, :new_values, :ip, :ua)");
        $auditStmt->execute([
            ':user_id' => $_SESSION['user_id'] ?? 0,
            ':record_id' => $newId,
            ':new_values' => json_encode(['queue_number' => $queue_number, 'patient_name' => $patient_name]),
            ':ip' => $_SERVER['REMOTE_ADDR'] ?? '',
            ':ua' => $_SERVER['HTTP_USER_AGENT'] ?? ''
        ]);

        ob_end_clean();
        header('Content-Type: application/json');
        echo json_encode(['success' => true, 'message' => 'Antrian baru berhasil ditambahkan', 'id' => $newId, 'queue_number' => $queue_number]);
    } catch (PDOException $e) {
        ob_end_clean();
        header('Content-Type: application/json');
        echo json_encode(['success' => false, 'message' => 'Gagal menambahkan antrian: ' . $e->getMessage()]);
    }
    die();
}

// Clear output buffer for normal page rendering
ob_end_clean();