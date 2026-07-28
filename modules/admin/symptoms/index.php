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

$pageTitle = 'Manajemen Gejala';
$current_page = 'symptoms';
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
        // Check if used in rule_symptoms or symptom_contradictions
        $stmt = $db->prepare("SELECT COUNT(*) FROM rule_symptoms WHERE symptom_id = :id");
        $stmt->execute([':id' => $id]);
        $ruleCount = $stmt->fetchColumn();

        $stmt = $db->prepare("SELECT COUNT(*) FROM symptom_contradictions WHERE symptom_id_a = :id OR symptom_id_b = :id");
        $stmt->execute([':id' => $id]);
        $contradictionCount = $stmt->fetchColumn();

        if ($ruleCount > 0 || $contradictionCount > 0) {
            $usedIn = [];
            if ($ruleCount > 0) $usedIn[] = "$ruleCount data di rule_symptoms";
            if ($contradictionCount > 0) $usedIn[] = "$contradictionCount data di symptom_contradictions";
            $_SESSION['flash_message'] = 'Gagal menghapus: data ini masih digunakan di ' . implode(' dan ', $usedIn);
            $_SESSION['flash_type'] = 'error';
        } else {
            $stmt = $db->prepare("DELETE FROM symptoms WHERE id = :id");
            $stmt->execute([':id' => $id]);
            $_SESSION['flash_message'] = 'Data gejala berhasil dihapus';
            $_SESSION['flash_type'] = 'success';
        }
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
        $stmt = $db->prepare("UPDATE symptoms SET is_active = NOT is_active WHERE id = :id");
        $stmt->execute([':id' => $id]);

        $stmt = $db->prepare("SELECT is_active FROM symptoms WHERE id = :id");
        $stmt->execute([':id' => $id]);
        $new_status = $stmt->fetchColumn();

        if ($new_status) {
            $_SESSION['flash_message'] = 'Status gejala berhasil diaktifkan';
        } else {
            $_SESSION['flash_message'] = 'Status gejala berhasil dinonaktifkan';
        }
        $_SESSION['flash_type'] = 'success';
    } catch (PDOException $e) {
        $_SESSION['flash_message'] = 'Gagal mengubah status gejala';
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
$sort = trim($_GET['sort'] ?? 's.symptom_code');
$order = strtoupper(trim($_GET['order'] ?? 'ASC'));
$order = in_array($order, ['ASC', 'DESC']) ? $order : 'ASC';

// Whitelist sort columns
$allowed_sort = [
    's.symptom_code', 's.symptom_name', 's.is_active', 's.created_at',
    'symptom_code', 'symptom_name', 'is_active', 'created_at',
    'rule_count', 'contradiction_count'
];
if (!in_array($sort, $allowed_sort)) {
    $sort = 's.symptom_code';
}

$offset = ($page - 1) * $per_page;

// Build query with filters - OPTIMIZED with LEFT JOIN instead of subqueries
$sql = "SELECT s.*,
               COALESCE(r.rule_count, 0) as rule_count,
               COALESCE(c.contradiction_count, 0) as contradiction_count
        FROM symptoms s
        LEFT JOIN (
            SELECT symptom_id, COUNT(*) as rule_count
            FROM rule_symptoms
            GROUP BY symptom_id
        ) r ON r.symptom_id = s.id
        LEFT JOIN (
            SELECT symptom_id_a as symptom_id, COUNT(*) as contradiction_count
            FROM symptom_contradictions
            GROUP BY symptom_id_a
        ) c ON c.symptom_id = s.id
        WHERE 1=1";
$params = [];

if ($search !== '') {
    $sql .= " AND (s.symptom_name LIKE :search OR s.symptom_code LIKE :search OR s.description LIKE :search)";
    $params[':search'] = "%$search%";
}
if ($status !== '') {
    $sql .= " AND s.is_active = :status";
    $params[':status'] = $status == 'active' ? 1 : 0;
}
if ($date_from !== '') {
    $sql .= " AND DATE(s.created_at) >= :date_from";
    $params[':date_from'] = $date_from;
}
if ($date_to !== '') {
    $sql .= " AND DATE(s.created_at) <= :date_to";
    $params[':date_to'] = $date_to;
}

// Get total count for pagination
$count_sql = "SELECT COUNT(*) FROM symptoms s WHERE 1=1";
$count_params = [];
if ($search !== '') {
    $count_sql .= " AND (s.symptom_name LIKE :search OR s.symptom_code LIKE :search OR s.description LIKE :search)";
    $count_params[':search'] = "%$search%";
}
if ($status !== '') {
    $count_sql .= " AND s.is_active = :status";
    $count_params[':status'] = $status == 'active' ? 1 : 0;
}
if ($date_from !== '') {
    $count_sql .= " AND DATE(s.created_at) >= :date_from";
    $count_params[':date_from'] = $date_from;
}
if ($date_to !== '') {
    $count_sql .= " AND DATE(s.created_at) <= :date_to";
    $count_params[':date_to'] = $date_to;
}
$count_stmt = $db->prepare($count_sql);
$count_stmt->execute($count_params);
$totalSymptoms = $count_stmt->fetchColumn();
$total_pages = ceil($totalSymptoms / $per_page);

$sql .= " ORDER BY $sort $order LIMIT $per_page OFFSET $offset";

$stmt = $db->prepare($sql);
$stmt->execute($params);
$symptoms = $stmt->fetchAll();

// Get statistics
$stats = $db->query("SELECT
    COUNT(*) as total,
    SUM(CASE WHEN is_active = 1 THEN 1 ELSE 0 END) as active,
    SUM(CASE WHEN is_active = 0 THEN 1 ELSE 0 END) as inactive
    FROM symptoms")->fetch();

// Get total rule_symptoms count
$totalRuleSymptoms = $db->query("SELECT COUNT(*) FROM rule_symptoms")->fetchColumn();

// Get total contradiction count
$totalContradictions = $db->query("SELECT COUNT(*) FROM symptom_contradictions")->fetchColumn();

// Generate CSRF token
$csrf = csrf_token();

// Render tampilan (HTML) via view terpisah
require_once __DIR__ . '/views/index.view.php';
