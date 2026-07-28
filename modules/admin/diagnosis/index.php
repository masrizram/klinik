<?php
// -----------------------------------------------------------------
// DELEGASI AJAX: request POST dengan key 'ajax_*' ditangani ajax.php
// agar file ini (index.php) fokus pada render halaman. JS tetap POST ke index.php.
// -----------------------------------------------------------------
if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    $__isAjax = false;
    foreach (array_keys($_POST) as $__k) {
        if (strpos($__k, 'ajax_') === 0) { $__isAjax = true; break; }
    }
    if ($__isAjax) {
        require_once __DIR__ . '/ajax.php';
        exit;
    }
}

require_once __DIR__ . '/../../../config/config.php';

ob_start();

// Read flash message from session BEFORE any output
$flash_message = Session::get('flash_message');
$flash_type = Session::get('flash_type', 'success');
Session::remove('flash_message');
Session::remove('flash_type');

$pageTitle = 'Hasil Diagnosis';
$current_page = 'diagnosis';
require_once __DIR__ . '/../../../includes/header.php';
require_once __DIR__ . '/../../../includes/sidebar.php';
require_once __DIR__ . '/../../../modules/libraries/Auth.php';
require_once __DIR__ . '/../../../includes/functions.php';

$auth = new Auth();
$auth->requireAdmin();

$db = Database::getInstance()->getConnection();

// Handle single delete (non-AJAX fallback)
if (isset($_GET['delete'])) {
    $id = (int)$_GET['delete'];
    try {
        $stmt = $db->prepare("DELETE FROM diagnosis_results WHERE id = ?");
        $stmt->execute([$id]);
        $_SESSION['flash_message'] = 'Data diagnosis berhasil dihapus';
        $_SESSION['flash_type'] = 'success';
    } catch (PDOException $e) {
        $_SESSION['flash_message'] = 'Gagal menghapus: ' . $e->getMessage();
        $_SESSION['flash_type'] = 'error';
    }
    header('Location: index.php');
    exit;
}

// Get filter parameters
$search = trim($_GET['search'] ?? '');
$status = trim($_GET['status'] ?? '');
$disease = trim($_GET['disease'] ?? '');
$date_from = trim($_GET['date_from'] ?? '');
$date_to = trim($_GET['date_to'] ?? '');
$page = max(1, (int)($_GET['page'] ?? 1));
$per_page = max(5, min(100, (int)($_GET['per_page'] ?? 10)));
$sort = trim($_GET['sort'] ?? 'dr.created_at');
$order = strtoupper(trim($_GET['order'] ?? 'DESC'));
$order = in_array($order, ['ASC', 'DESC']) ? $order : 'DESC';

// Whitelist sort columns
$allowed_sort = [
    'dr.created_at', 'dr.patient_name', 'd.disease_name', 'dr.approval_status'
];
if (!in_array($sort, $allowed_sort)) {
    $sort = 'dr.created_at';
}

$offset = ($page - 1) * $per_page;

// Build WHERE clause
$where = 'WHERE 1=1';
$params = [];
$count_params = [];

if ($search !== '') {
    $where .= " AND (dr.patient_name LIKE ? OR d.disease_name LIKE ? OR p.medical_record_no LIKE ?)";
    $params = array_merge($params, ["%$search%", "%$search%", "%$search%"]);
    $count_params = array_merge($count_params, ["%$search%", "%$search%", "%$search%"]);
}
if ($status !== '') {
    $where .= " AND dr.approval_status = ?";
    $params[] = $status;
    $count_params[] = $status;
}
if ($disease !== '') {
    $where .= " AND d.disease_code LIKE ?";
    $params[] = "%$disease%";
    $count_params[] = "%$disease%";
}
if ($date_from !== '') {
    $where .= " AND DATE(dr.created_at) >= ?";
    $params[] = $date_from;
    $count_params[] = $date_from;
}
if ($date_to !== '') {
    $where .= " AND DATE(dr.created_at) <= ?";
    $params[] = $date_to;
    $count_params[] = $date_to;
}

// Total count
$count_sql = "SELECT COUNT(*) FROM diagnosis_results dr
              LEFT JOIN diseases d ON dr.disease_id = d.id
              LEFT JOIN patients p ON dr.patient_id = p.id $where";
$count_stmt = $db->prepare($count_sql);
$count_stmt->execute($count_params);
$total = $count_stmt->fetchColumn();
$total_pages = ceil($total / $per_page);

// Data
$sql = "SELECT dr.*, d.disease_name, d.disease_code, p.full_name as patient_full_name, p.medical_record_no, p.phone
        FROM diagnosis_results dr
        LEFT JOIN diseases d ON dr.disease_id = d.id
        LEFT JOIN patients p ON dr.patient_id = p.id
        $where
        ORDER BY $sort $order
        LIMIT $per_page OFFSET $offset";
$stmt = $db->prepare($sql);
$stmt->execute($params);
$diagnoses = $stmt->fetchAll();

// Statistics
$stats = $db->query("SELECT
    COUNT(*) as total,
    SUM(CASE WHEN approval_status = 'pending' THEN 1 ELSE 0 END) as pending,
    SUM(CASE WHEN approval_status = 'approved' THEN 1 ELSE 0 END) as approved,
    SUM(CASE WHEN approval_status = 'rejected' THEN 1 ELSE 0 END) as rejected
    FROM diagnosis_results")->fetch();

// Disease list for filter dropdown
$allDiseases = $db->query("SELECT disease_code, disease_name FROM diseases ORDER BY disease_name")->fetchAll();

// Generate CSRF token
$csrf = csrf_token();

// Render tampilan (HTML) via view terpisah
require_once __DIR__ . '/views/index.view.php';
