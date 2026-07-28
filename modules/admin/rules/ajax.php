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
            case 'activate':
                $stmt = $db->prepare("UPDATE rules SET is_active = 1 WHERE id IN ($placeholders)");
                $stmt->execute($ids);
                $affected = $stmt->rowCount();
                $msg = "$affected aturan berhasil diaktifkan";
                break;
            case 'deactivate':
                $stmt = $db->prepare("UPDATE rules SET is_active = 0 WHERE id IN ($placeholders)");
                $stmt->execute($ids);
                $affected = $stmt->rowCount();
                $msg = "$affected aturan berhasil dinonaktifkan";
                break;
            case 'delete':
                $stmt = $db->prepare("DELETE FROM rules WHERE id IN ($placeholders)");
                $stmt->execute($ids);
                $affected = $stmt->rowCount();
                // Also clean up related rule_symptoms
                $stmt = $db->prepare("DELETE FROM rule_symptoms WHERE rule_id IN ($placeholders)");
                $stmt->execute($ids);
                $msg = "$affected aturan berhasil dihapus";
                break;
            default:
                ob_end_clean();
                header('Content-Type: application/json');
                echo json_encode(['success' => false, 'message' => 'Aksi tidak dikenal']);
                die();
        }
        
        // Audit log
        $auditStmt = $db->prepare("INSERT INTO audit_log (user_id, action, table_name, record_id, new_values, ip_address, user_agent) VALUES (:user_id, :action, 'rules', :record_id, :new_values, :ip, :ua)");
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
    
    $allowed_fields = ['rule_code', 'description'];
    
    if (!in_array($field, $allowed_fields)) {
        ob_end_clean();
        header('Content-Type: application/json');
        echo json_encode(['success' => false, 'message' => 'Field tidak valid']);
        die();
    }
    
    if (empty($value)) {
        ob_end_clean();
        header('Content-Type: application/json');
        echo json_encode(['success' => false, 'message' => 'Nilai tidak boleh kosong']);
        die();
    }
    
    try {
        // Check duplicate rule_code if editing
        if ($field === 'rule_code') {
            $stmt = $db->prepare("SELECT id FROM rules WHERE rule_code = :code AND id != :id");
            $stmt->execute([':code' => $value, ':id' => $id]);
            if ($stmt->fetch()) {
                ob_end_clean();
                header('Content-Type: application/json');
                echo json_encode(['success' => false, 'message' => 'Kode aturan sudah digunakan']);
                die();
            }
        }
        
        $stmt = $db->prepare("UPDATE rules SET $field = :value WHERE id = :id");
        $stmt->execute([':value' => $value, ':id' => $id]);
        
        // Audit log
        $auditStmt = $db->prepare("INSERT INTO audit_log (user_id, action, table_name, record_id, new_values, ip_address, user_agent) VALUES (:user_id, 'inline_edit', 'rules', :record_id, :new_values, :ip, :ua)");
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
        // Delete related rule_symptoms first
        $stmt = $db->prepare("DELETE FROM rule_symptoms WHERE rule_id = :id");
        $stmt->execute([':id' => $id]);
        
        $stmt = $db->prepare("DELETE FROM rules WHERE id = :id");
        $stmt->execute([':id' => $id]);
        
        // Audit log
        $auditStmt = $db->prepare("INSERT INTO audit_log (user_id, action, table_name, record_id, new_values, ip_address, user_agent) VALUES (:user_id, 'delete', 'rules', :record_id, :new_values, :ip, :ua)");
        $auditStmt->execute([
            ':user_id' => $_SESSION['user_id'] ?? 0,
            ':record_id' => $id,
            ':new_values' => json_encode(['deleted' => true]),
            ':ip' => $_SERVER['REMOTE_ADDR'] ?? '',
            ':ua' => $_SERVER['HTTP_USER_AGENT'] ?? ''
        ]);
        
        ob_end_clean();
        header('Content-Type: application/json');
        echo json_encode(['success' => true, 'message' => 'Data aturan berhasil dihapus']);
    } catch (PDOException $e) {
        ob_end_clean();
        header('Content-Type: application/json');
        echo json_encode(['success' => false, 'message' => 'Gagal menghapus: data ini masih digunakan di tabel lain']);
    }
    die();
}

// Handle AJAX: Toggle status
if (isset($_POST['ajax_toggle_status'])) {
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
        $stmt = $db->prepare("UPDATE rules SET is_active = NOT is_active WHERE id = :id");
        $stmt->execute([':id' => $id]);
        
        $stmt = $db->prepare("SELECT is_active FROM rules WHERE id = :id");
        $stmt->execute([':id' => $id]);
        $new_status = $stmt->fetchColumn();
        
        // Audit log
        $auditStmt = $db->prepare("INSERT INTO audit_log (user_id, action, table_name, record_id, new_values, ip_address, user_agent) VALUES (:user_id, 'toggle_status', 'rules', :record_id, :new_values, :ip, :ua)");
        $auditStmt->execute([
            ':user_id' => $_SESSION['user_id'] ?? 0,
            ':record_id' => $id,
            ':new_values' => json_encode(['is_active' => (bool)$new_status]),
            ':ip' => $_SERVER['REMOTE_ADDR'] ?? '',
            ':ua' => $_SERVER['HTTP_USER_AGENT'] ?? ''
        ]);
        
        ob_end_clean();
        header('Content-Type: application/json');
        if ($new_status) {
            echo json_encode(['success' => true, 'message' => 'Status aturan berhasil diaktifkan', 'is_active' => true]);
        } else {
            echo json_encode(['success' => true, 'message' => 'Status aturan berhasil dinonaktifkan', 'is_active' => false]);
        }
    } catch (PDOException $e) {
        ob_end_clean();
        header('Content-Type: application/json');
        echo json_encode(['success' => false, 'message' => 'Gagal mengubah status aturan']);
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
    $disease_filter = trim($_POST['disease'] ?? '');
    
    $sql = "SELECT r.rule_code, r.description, r.is_active, r.created_at, d.disease_name, d.disease_code FROM rules r LEFT JOIN diseases d ON r.disease_id = d.id WHERE 1=1";
    $params = [];
    if ($search !== '') {
        $sql .= " AND (r.rule_code LIKE :search OR r.description LIKE :search)";
        $params[':search'] = "%$search%";
    }
    if ($disease_filter !== '') {
        $sql .= " AND r.disease_id = :disease";
        $params[':disease'] = (int)$disease_filter;
    }
    if ($status !== '') {
        $sql .= " AND r.is_active = :status";
        $params[':status'] = $status == 'active' ? 1 : 0;
    }
    $sql .= " ORDER BY r.rule_code ASC";
    
    $stmt = $db->prepare($sql);
    $stmt->execute($params);
    $data = $stmt->fetchAll();
    
    ob_end_clean();
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="data_aturan_' . date('Y-m-d') . '.csv"');
    $output = fopen('php://output', 'w');
    fputcsv($output, ['Kode Aturan', 'Deskripsi', 'Penyakit', 'Kode Penyakit', 'Status', 'Dibuat']);
    foreach ($data as $row) {
        fputcsv($output, [
            $row['rule_code'],
            $row['description'],
            $row['disease_name'] ?? 'N/A',
            $row['disease_code'] ?? '-',
            $row['is_active'] ? 'Aktif' : 'Nonaktif',
            $row['created_at']
        ]);
    }
    fclose($output);
    die();
}

// Clear output buffer for normal page rendering
ob_end_clean();