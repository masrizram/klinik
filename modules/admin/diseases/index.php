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

$pageTitle = 'Manajemen Penyakit';
$current_page = 'diseases';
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
        $stmt = $db->prepare("DELETE FROM diseases WHERE id = :id");
        $stmt->execute([':id' => $id]);
        $_SESSION['flash_message'] = 'Data penyakit berhasil dihapus';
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
        $stmt = $db->prepare("UPDATE diseases SET is_active = NOT is_active WHERE id = :id");
        $stmt->execute([':id' => $id]);
        
        $stmt = $db->prepare("SELECT is_active FROM diseases WHERE id = :id");
        $stmt->execute([':id' => $id]);
        $new_status = $stmt->fetchColumn();
        
        if ($new_status) {
            $_SESSION['flash_message'] = 'Status penyakit berhasil diaktifkan';
        } else {
            $_SESSION['flash_message'] = 'Status penyakit berhasil dinonaktifkan';
        }
        $_SESSION['flash_type'] = 'success';
    } catch (PDOException $e) {
        $_SESSION['flash_message'] = 'Gagal mengubah status penyakit';
        $_SESSION['flash_type'] = 'error';
    }
    header('Location: index.php');
    exit;
}

// Get filter parameters
$search = trim($_GET['search'] ?? '');
$status = trim($_GET['status'] ?? '');
$date_from = trim($_GET['date_from'] ?? '');
$date_to = trim($_GET['date_to'] ?? '');
$page = max(1, (int)($_GET['page'] ?? 1));
$per_page = max(5, min(100, (int)($_GET['per_page'] ?? 10)));
$sort = trim($_GET['sort'] ?? 'd.disease_code');
$order = strtoupper(trim($_GET['order'] ?? 'ASC'));
$order = in_array($order, ['ASC', 'DESC']) ? $order : 'ASC';

// Whitelist sort columns
$allowed_sort = [
    'd.disease_code', 'd.disease_name', 'd.is_active', 'd.created_at',
    'disease_code', 'disease_name', 'is_active', 'created_at',
    'rule_count', 'diagnosis_count'
];
if (!in_array($sort, $allowed_sort)) {
    $sort = 'd.disease_code';
}

$offset = ($page - 1) * $per_page;

// Build query with filters - OPTIMIZED with LEFT JOIN instead of subqueries
$sql = "SELECT d.*, 
               COALESCE(r.rule_count, 0) as rule_count,
               COALESCE(diag.diagnosis_count, 0) as diagnosis_count
        FROM diseases d
        LEFT JOIN (
            SELECT disease_id, COUNT(*) as rule_count 
            FROM rules 
            WHERE is_active = 1 
            GROUP BY disease_id
        ) r ON r.disease_id = d.id
        LEFT JOIN (
            SELECT disease_id, COUNT(*) as diagnosis_count 
            FROM diagnosis_results 
            GROUP BY disease_id
        ) diag ON diag.disease_id = d.id
        WHERE 1=1";
$params = [];

if ($search !== '') {
    $sql .= " AND (d.disease_name LIKE :search OR d.disease_code LIKE :search OR d.description LIKE :search)";
    $params[':search'] = "%$search%";
}
if ($status !== '') {
    $sql .= " AND d.is_active = :status";
    $params[':status'] = $status == 'active' ? 1 : 0;
}
if ($date_from !== '') {
    $sql .= " AND DATE(d.created_at) >= :date_from";
    $params[':date_from'] = $date_from;
}
if ($date_to !== '') {
    $sql .= " AND DATE(d.created_at) <= :date_to";
    $params[':date_to'] = $date_to;
}

// Get total count for pagination
$count_sql = "SELECT COUNT(*) FROM diseases d WHERE 1=1";
$count_params = [];
if ($search !== '') {
    $count_sql .= " AND (d.disease_name LIKE :search OR d.disease_code LIKE :search OR d.description LIKE :search)";
    $count_params[':search'] = "%$search%";
}
if ($status !== '') {
    $count_sql .= " AND d.is_active = :status";
    $count_params[':status'] = $status == 'active' ? 1 : 0;
}
if ($date_from !== '') {
    $count_sql .= " AND DATE(d.created_at) >= :date_from";
    $count_params[':date_from'] = $date_from;
}
if ($date_to !== '') {
    $count_sql .= " AND DATE(d.created_at) <= :date_to";
    $count_params[':date_to'] = $date_to;
}
$count_stmt = $db->prepare($count_sql);
$count_stmt->execute($count_params);
$totalDiseases = $count_stmt->fetchColumn();
$total_pages = ceil($totalDiseases / $per_page);

$sql .= " ORDER BY $sort $order LIMIT $per_page OFFSET $offset";

$stmt = $db->prepare($sql);
$stmt->execute($params);
$diseases = $stmt->fetchAll();

// Get statistics
$stats = $db->query("SELECT 
    COUNT(*) as total,
    SUM(CASE WHEN is_active = 1 THEN 1 ELSE 0 END) as active,
    SUM(CASE WHEN is_active = 0 THEN 1 ELSE 0 END) as inactive
    FROM diseases")->fetch();

// Get total diagnosis count
$totalDiagnosis = $db->query("SELECT COUNT(*) FROM diagnosis_results")->fetchColumn();

// Generate CSRF token
$csrf = csrf_token();

// Render tampilan (HTML) via view terpisah
require_once __DIR__ . '/views/index.view.php';
