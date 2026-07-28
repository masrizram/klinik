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

$pageTitle = 'Manajemen Antrian';
$current_page = 'queue';
require_once __DIR__ . '/../../../includes/header.php';
require_once __DIR__ . '/../../../includes/sidebar.php';
require_once __DIR__ . '/../../../modules/libraries/Auth.php';

$auth = new Auth();
$auth->requireAdmin();

$db = Database::getInstance()->getConnection();

// Handle non-AJAX fallback for quick status change (kept for compatibility)
if (isset($_GET['action']) && isset($_GET['id'])) {
    $id = (int)$_GET['id'];
    $action = $_GET['action'];
    try {
        if ($action === 'cancel') {
            $stmt = $db->prepare("UPDATE patient_queue SET status='cancelled', completed_at=NOW() WHERE id=:id");
            $stmt->execute([':id' => $id]);
            $msg = 'Antrian berhasil dibatalkan';
        } elseif ($action === 'complete') {
            $stmt = $db->prepare("UPDATE patient_queue SET status='completed', completed_at=NOW() WHERE id=:id");
            $stmt->execute([':id' => $id]);
            $msg = 'Antrian berhasil diselesaikan';
        } elseif ($action === 'delete') {
            $stmt = $db->prepare("DELETE FROM patient_queue WHERE id=:id");
            $stmt->execute([':id' => $id]);
            $msg = 'Data antrian berhasil dihapus';
        } else {
            $msg = '';
        }
        if ($msg) {
            $_SESSION['flash_message'] = $msg;
            $_SESSION['flash_type'] = 'success';
        }
    } catch (PDOException $e) {
        $_SESSION['flash_message'] = 'Gagal memproses: ' . $e->getMessage();
        $_SESSION['flash_type'] = 'error';
    }
    header('Location: index.php');
    exit;
}

// Get filter parameters
$search = trim($_GET['search'] ?? '');
$status = trim($_GET['status'] ?? '');
$doctor = trim($_GET['doctor'] ?? '');
$date_from = trim($_GET['date_from'] ?? '');
$date_to = trim($_GET['date_to'] ?? '');
$page = max(1, (int)($_GET['page'] ?? 1));
$per_page = max(5, min(100, (int)($_GET['per_page'] ?? 10)));
$sort = trim($_GET['sort'] ?? 'q.created_at');
$order = strtoupper(trim($_GET['order'] ?? 'ASC'));
$order = in_array($order, ['ASC', 'DESC']) ? $order : 'ASC';

// Whitelist sort columns
$allowed_sort = [
    'q.queue_number', 'q.patient_name', 'q.status', 'q.created_at',
    'queue_number', 'patient_name', 'status', 'created_at',
    'doctor_name'
];
if (!in_array($sort, $allowed_sort)) {
    $sort = 'q.created_at';
}

$offset = ($page - 1) * $per_page;

// Build query with filters
$sql = "SELECT q.*, u.full_name as doctor_name, d.disease_name 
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

// Get total count for pagination
$count_sql = "SELECT COUNT(*) FROM patient_queue q WHERE 1=1";
$count_params = [];
if ($search !== '') {
    $count_sql .= " AND (q.patient_name LIKE :search OR q.queue_number LIKE :search)";
    $count_params[':search'] = "%$search%";
}
if ($status !== '') {
    $count_sql .= " AND q.status = :status";
    $count_params[':status'] = $status;
}
if ($doctor !== '') {
    $count_sql .= " AND q.assigned_doctor_id = :doctor";
    $count_params[':doctor'] = (int)$doctor;
}
if ($date_from !== '') {
    $count_sql .= " AND DATE(q.created_at) >= :date_from";
    $count_params[':date_from'] = $date_from;
}
if ($date_to !== '') {
    $count_sql .= " AND DATE(q.created_at) <= :date_to";
    $count_params[':date_to'] = $date_to;
}
$count_stmt = $db->prepare($count_sql);
$count_stmt->execute($count_params);
$totalQueue = $count_stmt->fetchColumn();
$total_pages = ceil($totalQueue / $per_page);

$sql .= " ORDER BY $sort $order LIMIT $per_page OFFSET $offset";

$stmt = $db->prepare($sql);
$stmt->execute($params);
$queue = $stmt->fetchAll();

// Get statistics
$stats = $db->query("SELECT 
    COUNT(*) as total,
    SUM(CASE WHEN status = 'waiting' THEN 1 ELSE 0 END) as waiting,
    SUM(CASE WHEN status = 'called' THEN 1 ELSE 0 END) as called,
    SUM(CASE WHEN status = 'in_progress' THEN 1 ELSE 0 END) as in_progress,
    SUM(CASE WHEN status = 'completed' THEN 1 ELSE 0 END) as completed,
    SUM(CASE WHEN status = 'cancelled' THEN 1 ELSE 0 END) as cancelled
    FROM patient_queue")->fetch();

$doctors = $db->query("SELECT id, full_name FROM users WHERE role IN ('admin', 'doctor') AND is_active = 1 ORDER BY full_name")->fetchAll();

// Generate CSRF token
$csrf = csrf_token();

// Render tampilan (HTML) via view terpisah
require_once __DIR__ . '/views/index.view.php';
