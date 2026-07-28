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

    $ids = array_map('intval', $ids);
    $ids = array_filter($ids, function($v) { return $v > 0; });

    // Never allow acting on self (prevent admin locking themselves out)
    $selfId = (int)($_SESSION['user_id'] ?? 0);
    $ids = array_filter($ids, function($v) use ($selfId) { return $v !== $selfId; });

    if (empty($ids)) {
        ob_end_clean();
        header('Content-Type: application/json');
        echo json_encode(['success' => false, 'message' => 'Tidak ada data valid (tidak dapat memproses akun Anda sendiri)']);
        die();
    }

    $placeholders = implode(',', array_fill(0, count($ids), '?'));
    $affected = 0;

    try {
        switch ($action) {
            case 'activate':
                $stmt = $db->prepare("UPDATE users SET is_active = 1 WHERE id IN ($placeholders)");
                $stmt->execute($ids);
                $affected = $stmt->rowCount();
                $msg = "$affected user berhasil diaktifkan";
                break;
            case 'deactivate':
                $stmt = $db->prepare("UPDATE users SET is_active = 0 WHERE id IN ($placeholders)");
                $stmt->execute($ids);
                $affected = $stmt->rowCount();
                $msg = "$affected user berhasil dinonaktifkan";
                break;
            case 'delete':
                // Check if any are referenced in patient_queue
                $stmt = $db->prepare("SELECT COUNT(*) FROM patient_queue WHERE assigned_doctor_id IN ($placeholders)");
                $stmt->execute($ids);
                $refCount = $stmt->fetchColumn();
                if ($refCount > 0) {
                    ob_end_clean();
                    header('Content-Type: application/json');
                    echo json_encode(['success' => false, 'message' => "Tidak dapat menghapus: $refCount antrian masih mereferensi user tersebut"]);
                    die();
                }
                $stmt = $db->prepare("DELETE FROM users WHERE id IN ($placeholders)");
                $stmt->execute($ids);
                $affected = $stmt->rowCount();
                $msg = "$affected user berhasil dihapus";
                break;
            default:
                ob_end_clean();
                header('Content-Type: application/json');
                echo json_encode(['success' => false, 'message' => 'Aksi tidak dikenal']);
                die();
        }

        $auditStmt = $db->prepare("INSERT INTO audit_log (user_id, action, table_name, record_id, new_values, ip_address, user_agent) VALUES (:user_id, :action, 'users', :record_id, :new_values, :ip, :ua)");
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

    $allowed_fields = ['full_name', 'username'];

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

    // Prevent editing self username is allowed; just check duplicate username
    try {
        if ($field === 'username') {
            $stmt = $db->prepare("SELECT id FROM users WHERE username = :un AND id != :id");
            $stmt->execute([':un' => $value, ':id' => $id]);
            if ($stmt->fetch()) {
                ob_end_clean();
                header('Content-Type: application/json');
                echo json_encode(['success' => false, 'message' => 'Username sudah digunakan']);
                die();
            }
        }

        $stmt = $db->prepare("UPDATE users SET $field = :value WHERE id = :id");
        $stmt->execute([':value' => $value, ':id' => $id]);

        $auditStmt = $db->prepare("INSERT INTO audit_log (user_id, action, table_name, record_id, new_values, ip_address, user_agent) VALUES (:user_id, 'inline_edit', 'users', :record_id, :new_values, :ip, :ua)");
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

    // Prevent deleting self
    if ($id === (int)($_SESSION['user_id'] ?? 0)) {
        ob_end_clean();
        header('Content-Type: application/json');
        echo json_encode(['success' => false, 'message' => 'Anda tidak dapat menghapus akun Anda sendiri']);
        die();
    }

    try {
        // Check reference
        $stmt = $db->prepare("SELECT COUNT(*) FROM patient_queue WHERE assigned_doctor_id = :id");
        $stmt->execute([':id' => $id]);
        if ($stmt->fetchColumn() > 0) {
            ob_end_clean();
            header('Content-Type: application/json');
            echo json_encode(['success' => false, 'message' => 'Tidak dapat menghapus: user masih direferensi di tabel antrian']);
            die();
        }

        $stmt = $db->prepare("DELETE FROM users WHERE id = :id");
        $stmt->execute([':id' => $id]);

        $auditStmt = $db->prepare("INSERT INTO audit_log (user_id, action, table_name, record_id, new_values, ip_address, user_agent) VALUES (:user_id, 'delete', 'users', :record_id, :new_values, :ip, :ua)");
        $auditStmt->execute([
            ':user_id' => $_SESSION['user_id'] ?? 0,
            ':record_id' => $id,
            ':new_values' => json_encode(['deleted' => true]),
            ':ip' => $_SERVER['REMOTE_ADDR'] ?? '',
            ':ua' => $_SERVER['HTTP_USER_AGENT'] ?? ''
        ]);

        ob_end_clean();
        header('Content-Type: application/json');
        echo json_encode(['success' => true, 'message' => 'User berhasil dihapus']);
    } catch (PDOException $e) {
        ob_end_clean();
        header('Content-Type: application/json');
        echo json_encode(['success' => false, 'message' => 'Gagal menghapus: ' . $e->getMessage()]);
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

    // Prevent deactivating self
    if ($id === (int)($_SESSION['user_id'] ?? 0)) {
        ob_end_clean();
        header('Content-Type: application/json');
        echo json_encode(['success' => false, 'message' => 'Anda tidak dapat menonaktifkan akun Anda sendiri']);
        die();
    }

    try {
        $stmt = $db->prepare("UPDATE users SET is_active = NOT is_active WHERE id = :id");
        $stmt->execute([':id' => $id]);

        $stmt = $db->prepare("SELECT is_active FROM users WHERE id = :id");
        $stmt->execute([':id' => $id]);
        $new_status = $stmt->fetchColumn();

        $auditStmt = $db->prepare("INSERT INTO audit_log (user_id, action, table_name, record_id, new_values, ip_address, user_agent) VALUES (:user_id, 'toggle_status', 'users', :record_id, :new_values, :ip, :ua)");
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
            echo json_encode(['success' => true, 'message' => 'User berhasil diaktifkan', 'is_active' => true]);
        } else {
            echo json_encode(['success' => true, 'message' => 'User berhasil dinonaktifkan', 'is_active' => false]);
        }
    } catch (PDOException $e) {
        ob_end_clean();
        header('Content-Type: application/json');
        echo json_encode(['success' => false, 'message' => 'Gagal mengubah status user']);
    }
    die();
}

// Handle AJAX: Create user
if (isset($_POST['ajax_create'])) {
    if (!Session::isLoggedIn() || !Session::isAdmin()) {
        ob_end_clean();
        header('Content-Type: application/json');
        echo json_encode(['success' => false, 'message' => 'Unauthorized']);
        die();
    }

    verify_csrf_ajax();

    $db = Database::getInstance()->getConnection();
    $username = trim($_POST['username'] ?? '');
    $full_name = trim($_POST['full_name'] ?? '');
    $password = $_POST['password'] ?? '';
    $role = $_POST['role'] ?? 'doctor';
    $gender = $_POST['gender'] ?? null;
    $is_active = isset($_POST['is_active']) ? 1 : 0;

    if ($username === '' || $full_name === '' || $password === '') {
        ob_end_clean();
        header('Content-Type: application/json');
        echo json_encode(['success' => false, 'message' => 'Username, nama, dan password wajib diisi']);
        die();
    }

    $allowed_roles = ['superadmin', 'admin', 'doctor'];
    if (!in_array($role, $allowed_roles)) {
        $role = 'doctor';
    }

    $allowed_genders = ['male', 'female'];
    if (!in_array($gender, $allowed_genders)) {
        $gender = null;
    }

    try {
        $stmt = $db->prepare("SELECT id FROM users WHERE username = :un");
        $stmt->execute([':un' => $username]);
        if ($stmt->fetch()) {
            ob_end_clean();
            header('Content-Type: application/json');
            echo json_encode(['success' => false, 'message' => 'Username sudah digunakan']);
            die();
        }

        $hash = password_hash($password, PASSWORD_DEFAULT);
        $stmt = $db->prepare("INSERT INTO users (username, password, full_name, gender, role, is_active, must_change_password, created_at) VALUES (:un, :pw, :fn, :g, :role, :act, 1, NOW())");
        $stmt->execute([
            ':un' => $username,
            ':pw' => $hash,
            ':fn' => $full_name,
            ':g' => $gender,
            ':role' => $role,
            ':act' => $is_active
        ]);
        $newId = $db->lastInsertId();

        $auditStmt = $db->prepare("INSERT INTO audit_log (user_id, action, table_name, record_id, new_values, ip_address, user_agent) VALUES (:user_id, 'create', 'users', :record_id, :new_values, :ip, :ua)");
        $auditStmt->execute([
            ':user_id' => $_SESSION['user_id'] ?? 0,
            ':record_id' => $newId,
            ':new_values' => json_encode(['username' => $username, 'role' => $role]),
            ':ip' => $_SERVER['REMOTE_ADDR'] ?? '',
            ':ua' => $_SERVER['HTTP_USER_AGENT'] ?? ''
        ]);

        ob_end_clean();
        header('Content-Type: application/json');
        echo json_encode(['success' => true, 'message' => 'User berhasil ditambahkan', 'id' => $newId]);
    } catch (PDOException $e) {
        ob_end_clean();
        header('Content-Type: application/json');
        echo json_encode(['success' => false, 'message' => 'Gagal menambahkan user: ' . $e->getMessage()]);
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
    $role_filter = trim($_POST['role'] ?? '');
    $status = trim($_POST['status'] ?? '');

    $sql = "SELECT username, full_name, role, is_active, last_login, created_at FROM users WHERE 1=1";
    $params = [];
    if ($search !== '') {
        $sql .= " AND (username LIKE :search OR full_name LIKE :search)";
        $params[':search'] = "%$search%";
    }
    if ($role_filter !== '') {
        $sql .= " AND role = :role";
        $params[':role'] = $role_filter;
    }
    if ($status !== '') {
        $sql .= " AND is_active = :status";
        $params[':status'] = $status == 'active' ? 1 : 0;
    }
    $sql .= " ORDER BY full_name ASC";

    $stmt = $db->prepare($sql);
    $stmt->execute($params);
    $data = $stmt->fetchAll();

    ob_end_clean();
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="data_user_' . date('Y-m-d') . '.csv"');
    $output = fopen('php://output', 'w');
    fputcsv($output, ['Username', 'Nama Lengkap', 'Role', 'Status', 'Login Terakhir', 'Tgl Daftar']);
    foreach ($data as $row) {
        fputcsv($output, [
            $row['username'],
            $row['full_name'],
            ucfirst($row['role']),
            $row['is_active'] ? 'Aktif' : 'Nonaktif',
            $row['last_login'],
            $row['created_at']
        ]);
    }
    fclose($output);
    die();
}

// Clear output buffer for normal page rendering
ob_end_clean();