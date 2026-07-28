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

$flash_message = Session::get('flash_message');
$flash_type = Session::get('flash_type', 'success');
Session::remove('flash_message');
Session::remove('flash_type');

$pageTitle = 'Manajemen User';
$current_page = 'users';
require_once __DIR__ . '/../../../includes/header.php';
require_once __DIR__ . '/../../../includes/sidebar.php';
require_once __DIR__ . '/../../../modules/libraries/Auth.php';

$auth = new Auth();
$auth->requireAdmin();

$db = Database::getInstance()->getConnection();

// Handle non-AJAX fallback
if (isset($_GET['action']) && isset($_GET['id'])) {
    $id = (int)$_GET['id'];
    $action = $_GET['action'];
    try {
        if ($action === 'delete' && $id !== (int)($_SESSION['user_id'] ?? 0)) {
            $stmt = $db->prepare("DELETE FROM users WHERE id = :id");
            $stmt->execute([':id' => $id]);
            $_SESSION['flash_message'] = 'User berhasil dihapus';
            $_SESSION['flash_type'] = 'success';
        } elseif ($action === 'toggle' && $id !== (int)($_SESSION['user_id'] ?? 0)) {
            $stmt = $db->prepare("UPDATE users SET is_active = NOT is_active WHERE id = :id");
            $stmt->execute([':id' => $id]);
            $_SESSION['flash_message'] = 'Status user berhasil diubah';
            $_SESSION['flash_type'] = 'success';
        }
    } catch (PDOException $e) {
        $_SESSION['flash_message'] = 'Gagal: ' . $e->getMessage();
        $_SESSION['flash_type'] = 'error';
    }
    header('Location: index.php');
    exit;
}

// Get filter parameters
$search = trim($_GET['search'] ?? '');
$role_filter = trim($_GET['role'] ?? '');
$status = trim($_GET['status'] ?? '');
$page = max(1, (int)($_GET['page'] ?? 1));
$per_page = max(5, min(100, (int)($_GET['per_page'] ?? 10)));
$sort = trim($_GET['sort'] ?? 'u.full_name');
$order = strtoupper(trim($_GET['order'] ?? 'ASC'));
$order = in_array($order, ['ASC', 'DESC']) ? $order : 'ASC';

$allowed_sort = [
    'u.username', 'u.full_name', 'u.role', 'u.is_active', 'u.created_at',
    'username', 'full_name', 'role', 'is_active', 'created_at'
];
if (!in_array($sort, $allowed_sort)) {
    $sort = 'u.full_name';
}

$offset = ($page - 1) * $per_page;

$sql = "SELECT u.* FROM users u WHERE 1=1";
$params = [];

if ($search !== '') {
    $sql .= " AND (u.username LIKE :search OR u.full_name LIKE :search)";
    $params[':search'] = "%$search%";
}
if ($role_filter !== '') {
    $sql .= " AND u.role = :role";
    $params[':role'] = $role_filter;
}
if ($status !== '') {
    $sql .= " AND u.is_active = :status";
    $params[':status'] = $status == 'active' ? 1 : 0;
}

$count_sql = "SELECT COUNT(*) FROM users u WHERE 1=1";
$count_params = [];
if ($search !== '') {
    $count_sql .= " AND (u.username LIKE :search OR u.full_name LIKE :search)";
    $count_params[':search'] = "%$search%";
}
if ($role_filter !== '') {
    $count_sql .= " AND u.role = :role";
    $count_params[':role'] = $role_filter;
}
if ($status !== '') {
    $count_sql .= " AND u.is_active = :status";
    $count_params[':status'] = $status == 'active' ? 1 : 0;
}
$count_stmt = $db->prepare($count_sql);
$count_stmt->execute($count_params);
$totalUsers = $count_stmt->fetchColumn();
$total_pages = ceil($totalUsers / $per_page);

$sql .= " ORDER BY $sort $order LIMIT $per_page OFFSET $offset";

$stmt = $db->prepare($sql);
$stmt->execute($params);
$users = $stmt->fetchAll();

// Statistics
$stats = $db->query("SELECT
    COUNT(*) as total,
    SUM(CASE WHEN is_active = 1 THEN 1 ELSE 0 END) as active,
    SUM(CASE WHEN is_active = 0 THEN 1 ELSE 0 END) as inactive,
    SUM(CASE WHEN role = 'doctor' THEN 1 ELSE 0 END) as doctors
    FROM users")->fetch();

$csrf = csrf_token();

// Render tampilan (HTML) via view terpisah
require_once __DIR__ . '/views/index.view.php';
