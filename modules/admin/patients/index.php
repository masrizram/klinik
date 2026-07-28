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

$pageTitle = 'Manajemen Pasien';
$current_page = 'patients';
require_once __DIR__ . '/../../../includes/header.php';
require_once __DIR__ . '/../../../includes/sidebar.php';
require_once __DIR__ . '/../../../modules/libraries/Auth.php';

$auth = new Auth();
$auth->requireAdmin();

$db = Database::getInstance()->getConnection();

// Handle single delete (non-AJAX fallback)
if (isset($_GET['delete'])) {
    $id = (int)$_GET['delete'];
    try {
        $stmt = $db->prepare("DELETE FROM patients WHERE id = :id");
        $stmt->execute([':id' => $id]);
        $_SESSION['flash_message'] = 'Data pasien berhasil dihapus';
        $_SESSION['flash_type'] = 'success';
    } catch (PDOException $e) {
        $_SESSION['flash_message'] = 'Gagal menghapus: data pasien masih memiliki riwayat diagnosis';
        $_SESSION['flash_type'] = 'error';
    }
    header('Location: index.php');
    exit;
}

// Get filter parameters
$search = trim($_GET['search'] ?? '');
$gender_filter = trim($_GET['gender'] ?? '');
$age_min = trim($_GET['age_min'] ?? '');
$age_max = trim($_GET['age_max'] ?? '');
$phone_filter = trim($_GET['phone'] ?? '');
$page = max(1, (int)($_GET['page'] ?? 1));
$per_page = max(5, min(100, (int)($_GET['per_page'] ?? 10)));
$sort = trim($_GET['sort'] ?? 'p.created_at');
$order = strtoupper(trim($_GET['order'] ?? 'DESC'));
$order = in_array($order, ['ASC', 'DESC']) ? $order : 'DESC';

// Whitelist sort columns
$allowed_sort = [
    'p.medical_record_no', 'p.full_name', 'p.gender', 'p.age', 'p.phone', 'p.created_at',
    'medical_record_no', 'full_name', 'gender', 'age', 'phone', 'created_at'
];
if (!in_array($sort, $allowed_sort)) {
    $sort = 'p.created_at';
}

$offset = ($page - 1) * $per_page;

// Build query with filters
$sql = "SELECT p.* FROM patients p WHERE 1=1";
$params = [];

if ($search !== '') {
    $sql .= " AND (p.full_name LIKE :search OR p.medical_record_no LIKE :search)";
    $params[':search'] = "%$search%";
}
if ($gender_filter !== '') {
    $sql .= " AND p.gender = :gender";
    $params[':gender'] = $gender_filter;
}
if ($age_min !== '' && is_numeric($age_min)) {
    $sql .= " AND p.age >= :age_min";
    $params[':age_min'] = (int)$age_min;
}
if ($age_max !== '' && is_numeric($age_max)) {
    $sql .= " AND p.age <= :age_max";
    $params[':age_max'] = (int)$age_max;
}
if ($phone_filter !== '') {
    $sql .= " AND p.phone LIKE :phone";
    $params[':phone'] = "%$phone_filter%";
}

// Get total count for pagination
$count_sql = "SELECT COUNT(*) FROM patients p WHERE 1=1";
$count_params = [];
if ($search !== '') {
    $count_sql .= " AND (p.full_name LIKE :search OR p.medical_record_no LIKE :search)";
    $count_params[':search'] = "%$search%";
}
if ($gender_filter !== '') {
    $count_sql .= " AND p.gender = :gender";
    $count_params[':gender'] = $gender_filter;
}
if ($age_min !== '' && is_numeric($age_min)) {
    $count_sql .= " AND p.age >= :age_min";
    $count_params[':age_min'] = (int)$age_min;
}
if ($age_max !== '' && is_numeric($age_max)) {
    $count_sql .= " AND p.age <= :age_max";
    $count_params[':age_max'] = (int)$age_max;
}
if ($phone_filter !== '') {
    $count_sql .= " AND p.phone LIKE :phone";
    $count_params[':phone'] = "%$phone_filter%";
}
$count_stmt = $db->prepare($count_sql);
$count_stmt->execute($count_params);
$totalPatients = $count_stmt->fetchColumn();
$total_pages = ceil($totalPatients / $per_page);

$sql .= " ORDER BY $sort $order LIMIT $per_page OFFSET $offset";

$stmt = $db->prepare($sql);
$stmt->execute($params);
$patients = $stmt->fetchAll();

// Get statistics
$stats = $db->query("SELECT
    COUNT(*) as total,
    SUM(CASE WHEN gender = 'L' THEN 1 ELSE 0 END) as male,
    SUM(CASE WHEN gender = 'P' THEN 1 ELSE 0 END) as female
    FROM patients")->fetch();

// Get total diagnosis count
$totalDiagnosis = $db->query("SELECT COUNT(*) FROM diagnosis_results")->fetchColumn();

// Generate CSRF token
$csrf = csrf_token();

// Render tampilan (HTML) via view terpisah
require_once __DIR__ . '/views/index.view.php';
