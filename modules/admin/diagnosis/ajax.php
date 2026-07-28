<?php
// Start output buffering IMMEDIATELY to prevent any unwanted output
ob_start();

// Include config for database access and session handling
require_once __DIR__ . '/../../../config/config.php';

// ==========================================
// AJAX HANDLERS (before any output)
// ==========================================

// Handle AJAX: Bulk actions (approve / reject / delete)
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
    $userId = $_SESSION['user_id'] ?? null;

    try {
        switch ($action) {
            case 'approve':
                $stmt = $db->prepare("UPDATE diagnosis_results SET approval_status = 'approved', approved_by = ?, approved_at = NOW() WHERE id IN ($placeholders) AND approval_status = 'pending'");
                $stmt->execute(array_merge([$userId], $ids));
                $affected = $stmt->rowCount();
                $msg = "$affected diagnosis berhasil disetujui";
                break;
            case 'reject':
                $stmt = $db->prepare("UPDATE diagnosis_results SET approval_status = 'rejected', approved_by = ?, approved_at = NOW() WHERE id IN ($placeholders) AND approval_status = 'pending'");
                $stmt->execute(array_merge([$userId], $ids));
                $affected = $stmt->rowCount();
                $msg = "$affected diagnosis berhasil ditolak";
                break;
            case 'delete':
                $stmt = $db->prepare("DELETE FROM diagnosis_results WHERE id IN ($placeholders)");
                $stmt->execute($ids);
                $affected = $stmt->rowCount();
                $msg = "$affected diagnosis berhasil dihapus";
                break;
            default:
                ob_end_clean();
                header('Content-Type: application/json');
                echo json_encode(['success' => false, 'message' => 'Aksi tidak dikenal']);
                die();
        }

        // Audit log
        $auditAction = 'bulk_' . $action;
        $auditStmt = $db->prepare("INSERT INTO audit_log (user_id, action, table_name, record_id, new_values, ip_address, user_agent) VALUES (?, ?, 'diagnosis_results', ?, ?, ?, ?)");
        $auditStmt->execute([
            $userId,
            $auditAction,
            implode(',', $ids),
            json_encode(['action' => $action, 'ids' => $ids, 'affected' => $affected]),
            $_SERVER['REMOTE_ADDR'] ?? '',
            $_SERVER['HTTP_USER_AGENT'] ?? ''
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

// Handle AJAX: Single delete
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
        $stmt = $db->prepare("DELETE FROM diagnosis_results WHERE id = ?");
        $stmt->execute([$id]);

        // Audit log
        $auditStmt = $db->prepare("INSERT INTO audit_log (user_id, action, table_name, record_id, new_values, ip_address, user_agent) VALUES (?, 'delete', 'diagnosis_results', ?, ?, ?, ?)");
        $auditStmt->execute([
            $_SESSION['user_id'] ?? 0,
            $id,
            json_encode(['deleted' => true]),
            $_SERVER['REMOTE_ADDR'] ?? '',
            $_SERVER['HTTP_USER_AGENT'] ?? ''
        ]);

        ob_end_clean();
        header('Content-Type: application/json');
        echo json_encode(['success' => true, 'message' => 'Data diagnosis berhasil dihapus']);
    } catch (PDOException $e) {
        ob_end_clean();
        header('Content-Type: application/json');
        echo json_encode(['success' => false, 'message' => 'Gagal menghapus: ' . $e->getMessage()]);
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
    $disease = trim($_POST['disease'] ?? '');
    $date_from = trim($_POST['date_from'] ?? '');
    $date_to = trim($_POST['date_to'] ?? '');

    $sql = "SELECT dr.created_at, dr.patient_name, p.medical_record_no, d.disease_name, d.disease_code, dr.approval_status
            FROM diagnosis_results dr
            LEFT JOIN diseases d ON dr.disease_id = d.id
            LEFT JOIN patients p ON dr.patient_id = p.id
            WHERE 1=1";
    $params = [];
    if ($search !== '') {
        $sql .= " AND (dr.patient_name LIKE ? OR d.disease_name LIKE ? OR p.medical_record_no LIKE ?)";
        $params = array_merge($params, ["%$search%", "%$search%", "%$search%"]);
    }
    if ($status !== '') {
        $sql .= " AND dr.approval_status = ?";
        $params[] = $status;
    }
    if ($disease !== '') {
        $sql .= " AND d.disease_code LIKE ?";
        $params[] = "%$disease%";
    }
    if ($date_from !== '') {
        $sql .= " AND DATE(dr.created_at) >= ?";
        $params[] = $date_from;
    }
    if ($date_to !== '') {
        $sql .= " AND DATE(dr.created_at) <= ?";
        $params[] = $date_to;
    }
    $sql .= " ORDER BY dr.created_at DESC";

    $stmt = $db->prepare($sql);
    $stmt->execute($params);
    $data = $stmt->fetchAll();

    ob_end_clean();
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="hasil_diagnosis_' . date('Y-m-d') . '.csv"');
    $output = fopen('php://output', 'w');
    fputcsv($output, ['Tanggal', 'Pasien', 'No. RM', 'Penyakit', 'Kode', 'Status']);
    foreach ($data as $row) {
        $statusLabel = match($row['approval_status']) {
            'approved' => 'Disetujui',
            'rejected' => 'Ditolak',
            default => 'Menunggu'
        };
        fputcsv($output, [
            $row['created_at'],
            $row['patient_name'],
            $row['medical_record_no'],
            $row['disease_name'],
            $row['disease_code'],
            $statusLabel
        ]);
    }
    fclose($output);
    die();
}

// Clear output buffer for normal page rendering
ob_end_clean();