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
                $stmt = $db->prepare("UPDATE diseases SET is_active = 1 WHERE id IN ($placeholders)");
                $stmt->execute($ids);
                $affected = $stmt->rowCount();
                $msg = "$affected penyakit berhasil diaktifkan";
                break;
            case 'deactivate':
                $stmt = $db->prepare("UPDATE diseases SET is_active = 0 WHERE id IN ($placeholders)");
                $stmt->execute($ids);
                $affected = $stmt->rowCount();
                $msg = "$affected penyakit berhasil dinonaktifkan";
                break;
            case 'delete':
                // Check if any are used in rules
                $stmt = $db->prepare("SELECT COUNT(*) FROM rules WHERE disease_id IN ($placeholders)");
                $stmt->execute($ids);
                $ruleCount = $stmt->fetchColumn();
                
                if ($ruleCount > 0) {
                    ob_end_clean();
                    header('Content-Type: application/json');
                    echo json_encode(['success' => false, 'message' => "Tidak dapat menghapus: $ruleCount data masih digunakan di tabel rules"]);
                    die();
                }
                
                $stmt = $db->prepare("DELETE FROM diseases WHERE id IN ($placeholders)");
                $stmt->execute($ids);
                $affected = $stmt->rowCount();
                $msg = "$affected penyakit berhasil dihapus";
                break;
            default:
                ob_end_clean();
                header('Content-Type: application/json');
                echo json_encode(['success' => false, 'message' => 'Aksi tidak dikenal']);
                die();
        }
        
        // Audit log
        $auditStmt = $db->prepare("INSERT INTO audit_log (user_id, action, table_name, record_id, new_values, ip_address, user_agent) VALUES (:user_id, :action, 'diseases', :record_id, :new_values, :ip, :ua)");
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
    
    $allowed_fields = ['disease_name', 'disease_code', 'description'];
    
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
        // Check duplicate code if editing disease_code
        if ($field === 'disease_code') {
            $stmt = $db->prepare("SELECT id FROM diseases WHERE disease_code = :code AND id != :id");
            $stmt->execute([':code' => $value, ':id' => $id]);
            if ($stmt->fetch()) {
                ob_end_clean();
                header('Content-Type: application/json');
                echo json_encode(['success' => false, 'message' => 'Kode penyakit sudah digunakan']);
                die();
            }
        }
        
        $stmt = $db->prepare("UPDATE diseases SET $field = :value WHERE id = :id");
        $stmt->execute([':value' => $value, ':id' => $id]);
        
        // Audit log
        $auditStmt = $db->prepare("INSERT INTO audit_log (user_id, action, table_name, record_id, new_values, ip_address, user_agent) VALUES (:user_id, 'inline_edit', 'diseases', :record_id, :new_values, :ip, :ua)");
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
        $stmt = $db->prepare("DELETE FROM diseases WHERE id = :id");
        $stmt->execute([':id' => $id]);
        
        // Audit log
        $auditStmt = $db->prepare("INSERT INTO audit_log (user_id, action, table_name, record_id, new_values, ip_address, user_agent) VALUES (:user_id, 'delete', 'diseases', :record_id, :new_values, :ip, :ua)");
        $auditStmt->execute([
            ':user_id' => $_SESSION['user_id'] ?? 0,
            ':record_id' => $id,
            ':new_values' => json_encode(['deleted' => true]),
            ':ip' => $_SERVER['REMOTE_ADDR'] ?? '',
            ':ua' => $_SERVER['HTTP_USER_AGENT'] ?? ''
        ]);
        
        ob_end_clean();
        header('Content-Type: application/json');
        echo json_encode(['success' => true, 'message' => 'Data penyakit berhasil dihapus']);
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
        $stmt = $db->prepare("UPDATE diseases SET is_active = NOT is_active WHERE id = :id");
        $stmt->execute([':id' => $id]);
        
        $stmt = $db->prepare("SELECT is_active FROM diseases WHERE id = :id");
        $stmt->execute([':id' => $id]);
        $new_status = $stmt->fetchColumn();
        
        // Audit log
        $auditStmt = $db->prepare("INSERT INTO audit_log (user_id, action, table_name, record_id, new_values, ip_address, user_agent) VALUES (:user_id, 'toggle_status', 'diseases', :record_id, :new_values, :ip, :ua)");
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
            echo json_encode(['success' => true, 'message' => 'Status penyakit berhasil diaktifkan', 'is_active' => true]);
        } else {
            echo json_encode(['success' => true, 'message' => 'Status penyakit berhasil dinonaktifkan', 'is_active' => false]);
        }
    } catch (PDOException $e) {
        ob_end_clean();
        header('Content-Type: application/json');
        echo json_encode(['success' => false, 'message' => 'Gagal mengubah status penyakit']);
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
    
    $sql = "SELECT disease_code, disease_name, description, solution, prevention, is_active FROM diseases WHERE 1=1";
    $params = [];
    if ($search !== '') {
        $sql .= " AND (disease_name LIKE :search OR disease_code LIKE :search)";
        $params[':search'] = "%$search%";
    }
    if ($status !== '') {
        $sql .= " AND is_active = :status";
        $params[':status'] = $status == 'active' ? 1 : 0;
    }
    $sql .= " ORDER BY disease_code ASC";
    
    $stmt = $db->prepare($sql);
    $stmt->execute($params);
    $data = $stmt->fetchAll();
    
    ob_end_clean();
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="data_penyakit_' . date('Y-m-d') . '.csv"');
    $output = fopen('php://output', 'w');
    fputcsv($output, ['Kode', 'Nama Penyakit', 'Deskripsi', 'Solusi', 'Pencegahan', 'Status']);
    foreach ($data as $row) {
        fputcsv($output, [
            $row['disease_code'],
            $row['disease_name'],
            $row['description'],
            $row['solution'],
            $row['prevention'],
            $row['is_active'] ? 'Aktif' : 'Nonaktif'
        ]);
    }
    fclose($output);
    die();
}

// Clear output buffer for normal page rendering
ob_end_clean();