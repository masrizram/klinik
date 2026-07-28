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

$pageTitle = 'Manajemen Aturan';
$current_page = 'rules';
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
        $stmt = $db->prepare("DELETE FROM rule_symptoms WHERE rule_id = :id");
        $stmt->execute([':id' => $id]);
        $stmt = $db->prepare("DELETE FROM rules WHERE id = :id");
        $stmt->execute([':id' => $id]);
        $_SESSION['flash_message'] = 'Data aturan berhasil dihapus';
        $_SESSION['flash_type'] = 'success';
    } catch (PDOException $e) {
        $_SESSION['flash_message'] = 'Gagal menghapus: data ini masih digunakan di tabel lain';
        $_SESSION['flash_type'] = 'error';
    }
    header('Location: index.php');
    exit;
}

// Handle quick status toggle (non-AJAX fallback)
if (isset($_GET['toggle_status'])) {
    $id = (int)$_GET['toggle_status'];
    try {
        $stmt = $db->prepare("UPDATE rules SET is_active = NOT is_active WHERE id = :id");
        $stmt->execute([':id' => $id]);
        
        $stmt = $db->prepare("SELECT is_active FROM rules WHERE id = :id");
        $stmt->execute([':id' => $id]);
        $new_status = $stmt->fetchColumn();
        
        if ($new_status) {
            $_SESSION['flash_message'] = 'Status aturan berhasil diaktifkan';
        } else {
            $_SESSION['flash_message'] = 'Status aturan berhasil dinonaktifkan';
        }
        $_SESSION['flash_type'] = 'success';
    } catch (PDOException $e) {
        $_SESSION['flash_message'] = 'Gagal mengubah status aturan';
        $_SESSION['flash_type'] = 'error';
    }
    header('Location: index.php');
    exit;
}

// Get filter parameters
$search = trim($_GET['search'] ?? '');
$disease_filter = trim($_GET['disease'] ?? '');
$status_filter = trim($_GET['status'] ?? '');
$page = max(1, (int)($_GET['page'] ?? 1));
$per_page = max(5, min(100, (int)($_GET['per_page'] ?? 10)));
$sort = trim($_GET['sort'] ?? 'r.rule_code');
$order = strtoupper(trim($_GET['order'] ?? 'ASC'));
$order = in_array($order, ['ASC', 'DESC']) ? $order : 'ASC';

// Whitelist sort columns
$allowed_sort = [
    'r.rule_code', 'r.description', 'r.is_active', 'r.created_at',
    'rule_code', 'description', 'is_active', 'created_at',
    'disease_name', 'symptom_count'
];
if (!in_array($sort, $allowed_sort)) {
    $sort = 'r.rule_code';
}

$offset = ($page - 1) * $per_page;

// Build query with filters - OPTIMIZED with LEFT JOIN
$sql = "SELECT r.*, d.disease_name, d.disease_code, 
               COUNT(rs.id) as symptom_count
        FROM rules r 
        LEFT JOIN diseases d ON r.disease_id = d.id 
        LEFT JOIN rule_symptoms rs ON rs.rule_id = r.id
        WHERE 1=1";
$params = [];

if ($search !== '') {
    $sql .= " AND (r.rule_code LIKE :search OR r.description LIKE :search)";
    $params[':search'] = "%$search%";
}
if ($disease_filter !== '') {
    $sql .= " AND r.disease_id = :disease";
    $params[':disease'] = (int)$disease_filter;
}
if ($status_filter !== '') {
    $sql .= " AND r.is_active = :status";
    $params[':status'] = $status_filter === 'active' ? 1 : 0;
}

$sql .= " GROUP BY r.id";

// Get total count for pagination
$count_sql = "SELECT COUNT(*) FROM rules r WHERE 1=1";
$count_params = [];
if ($search !== '') {
    $count_sql .= " AND (r.rule_code LIKE :search OR r.description LIKE :search)";
    $count_params[':search'] = "%$search%";
}
if ($disease_filter !== '') {
    $count_sql .= " AND r.disease_id = :disease";
    $count_params[':disease'] = (int)$disease_filter;
}
if ($status_filter !== '') {
    $count_sql .= " AND r.is_active = :status";
    $count_params[':status'] = $status_filter === 'active' ? 1 : 0;
}
$count_stmt = $db->prepare($count_sql);
$count_stmt->execute($count_params);
$totalRules = $count_stmt->fetchColumn();
$total_pages = ceil($totalRules / $per_page);

$sql .= " ORDER BY $sort $order LIMIT $per_page OFFSET $offset";

$stmt = $db->prepare($sql);
$stmt->execute($params);
$rules = $stmt->fetchAll();

// Get all diseases for filter dropdown
$allDiseases = $db->query("SELECT id, disease_code, disease_name FROM diseases ORDER BY disease_name")->fetchAll();

// Get statistics
$stats = $db->query("SELECT 
    COUNT(*) as total,
    SUM(CASE WHEN is_active = 1 THEN 1 ELSE 0 END) as active,
    SUM(CASE WHEN is_active = 0 THEN 1 ELSE 0 END) as inactive
    FROM rules")->fetch();

// Generate CSRF token
$csrf = csrf_token();

// Render tampilan (HTML) via view terpisah
require_once __DIR__ . '/views/index.view.php';
