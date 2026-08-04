<?php
function redirect($url) {
    header('Location: ' . $url);
    exit;
}

function base_url($path = '') {
    return APP_URL . ($path ? '/' . ltrim($path, '/') : '');
}

function asset_url($path) {
    return APP_URL . '/assets/' . ltrim($path, '/');
}

function upload_url($path) {
    return APP_URL . '/uploads/' . ltrim($path, '/');
}

function csrf_token() {
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function csrf_field() {
    return '<input type="hidden" name="csrf_token" value="' . csrf_token() . '">';
}

function verify_csrf() {
    $token = $_POST['csrf_token'] ?? $_GET['csrf_token'] ?? '';
    if (empty($token) || empty($_SESSION['csrf_token']) || !hash_equals($_SESSION['csrf_token'], $token)) {
        die('CSRF token mismatch');
    }
    // Regenerate token after successful verification to prevent replay attacks
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}


/**
 * Verifikasi CSRF token untuk request AJAX TANPA meregenerasi token.
 * (Tidak meregenerasi agar beberapa AJAX berurutan di satu halaman admin tetap valid.)
 * Jika gagal: bersihkan output, kirim JSON 403, dan hentikan eksekusi.
 */
function verify_csrf_ajax($dieOnFail = true) {
    $token = $_POST['csrf_token'] ?? $_GET['csrf_token'] ?? '';
    if (empty($token) || empty($_SESSION['csrf_token']) || !hash_equals($_SESSION['csrf_token'], $token)) {
        if ($dieOnFail) {
            if (ob_get_level() > 0) { ob_end_clean(); }
            header('Content-Type: application/json');
            http_response_code(403);
            echo json_encode(['success' => false, 'message' => 'CSRF token mismatch']);
            die();
        }
        return false;
    }
    return true;
}

function format_date($date, $format = 'd/m/Y H:i') {
    return date($format, strtotime($date));
}

/**
 * Format tanggal menjadi huruf Indonesia, mis. "4 Agustus 2026".
 */
function format_tanggal_indo($date) {
    $bulan = [
        1 => 'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni',
        'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'
    ];
    $ts = is_numeric($date) ? (int)$date : strtotime($date);
    if ($ts === false || $ts === null) {
        return $date;
    }
    return date('d', $ts) . ' ' . $bulan[(int)date('n', $ts)] . ' ' . date('Y', $ts);
}

/**
 * Ambil nama kota/kabupaten dari alamat klinik untuk blok tanda tangan.
 * Contoh: "Jl. ... Kota Depok, Jawa Barat" -> "Kota Depok".
 * Jika tidak ditemukan, fallback ke $default.
 */
function get_clinic_city($address = null, $default = 'Depok') {
    if ($address === null) {
        $address = get_setting('clinic_address', '');
    }
    if (preg_match('/(Kota|Kabupaten)\s+([^,]+)/i', $address, $m)) {
        return trim($m[1] . ' ' . $m[2]);
    }
    return $default;
}

function format_currency($amount) {
    return 'Rp ' . number_format($amount, 0, ',', '.');
}

function get_setting($key, $default = '') {
    static $settings = null;
    if ($settings === null) {
        $db = Database::getInstance()->getConnection();
        $stmt = $db->query("SELECT setting_key, setting_value FROM clinic_settings");
        $settings = [];
        foreach ($stmt->fetchAll() as $row) {
            $settings[$row['setting_key']] = $row['setting_value'];
        }
    }
    return $settings[$key] ?? $default;
}

function is_active($page) {
    return ($_GET['page'] ?? '') === $page ? 'active' : '';
}

function escape($string) {
    return htmlspecialchars($string ?? '', ENT_QUOTES, 'UTF-8');
}

function export_csv($filename, $headers, $data) {
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename=' . $filename);
    $output = fopen('php://output', 'w');
    fputcsv($output, $headers);
    foreach ($data as $row) {
        fputcsv($output, $row);
    }
    fclose($output);
    exit;
}

function export_pdf_simple($html_content, $filename) {
    // Strategi: jika library mPDF tersedia via Composer, gunakan itu.
    // Jika tidak (vendor/ tidak ada), fallback ke tampilan cetak HTML yang
    // bisa disimpan sebagai PDF lewat dialog Print browser (Ctrl/Cmd+P).
    $vendorAutoload = __DIR__ . '/../../vendor/autoload.php';
    if (file_exists($vendorAutoload)) {
        require_once $vendorAutoload;
    }
    if (class_exists('\\Mpdf\\Mpdf')) {
        try {
            $mpdf = new \Mpdf\Mpdf();
            $mpdf->WriteHTML($html_content);
            $mpdf->Output($filename, 'D');
            exit;
        } catch (Exception $e) {
            // jatuh ke fallback print view di bawah
        }
    }

    // Fallback: render HTML printable dan panggil window.print() otomatis.
    $safeName = preg_replace('/[^A-Za-z0-9_\-]/', '_', $filename);
    header('Content-Type: text/html; charset=utf-8');
    echo '<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="utf-8">
<title>' . htmlspecialchars($safeName, ENT_QUOTES, 'UTF-8') . '</title>
<style>
  body { font-family: Arial, sans-serif; padding: 24px; color: #111; }
  .no-print { margin-bottom: 16px; }
  @media print { .no-print { display: none; } }
  table { border-collapse: collapse; width: 100%; }
  th, td { border: 1px solid #999; padding: 6px 8px; }
</style>
</head>
<body>
  <div class="no-print">
    <button onclick="window.print()">Cetak / Simpan sebagai PDF</button>
    <p>Jika PDF tidak otomatis terunduh, gunakan tombol di atas lalu pilih "Simpan sebagai PDF".</p>
  </div>
  ' . $html_content . '
  <script>window.onload = function(){ setTimeout(function(){ window.print(); }, 400); };</script>
</body>
</html>';
    exit;
}

function get_age_from_birthdate($birth_date) {
    if (empty($birth_date)) return null;
    $dob = new DateTime($birth_date);
    $now = new DateTime();
    return $now->diff($dob)->y;
}

function build_filter_query($filters, $allowed_fields) {
    $conditions = [];
    $params = [];
    foreach ($filters as $field => $value) {
        if (in_array($field, $allowed_fields) && !empty($value) && $value !== '') {
            $conditions[] = "$field LIKE :$field";
            $params[":$field"] = '%' . $value . '%';
        }
    }
    $where = count($conditions) > 0 ? 'WHERE ' . implode(' AND ', $conditions) : '';
    return [$where, $params];
}

function paginate($page = 1, $perPage = 10, $total = 0) {
    $page = max(1, (int)$page);
    $perPage = max(1, (int)$perPage);
    $totalPages = max(1, (int)ceil($total / $perPage));
    $page = min($page, $totalPages);
    $offset = ($page - 1) * $perPage;
    
    $html = '<div class="flex justify-between items-center mt-4 gap-2">';
    
    if ($page > 1) {
        $html .= '<a href="?' . http_build_query(array_merge($_GET, ['page' => $page - 1])) . '" class="btn btn-sm btn-ghost"><i class="fas fa-chevron-left"></i></a>';
    }
    
    for ($i = 1; $i <= $totalPages; $i++) {
        $active = $i == $page ? 'btn-primary' : 'btn-ghost';
        $html .= '<a href="?' . http_build_query(array_merge($_GET, ['page' => $i])) . '" class="btn btn-sm ' . $active . '">' . $i . '</a>';
    }
    
    if ($page < $totalPages) {
        $html .= '<a href="?' . http_build_query(array_merge($_GET, ['page' => $page + 1])) . '" class="btn btn-sm btn-ghost"><i class="fas fa-chevron-right"></i></a>';
    }
    
    $html .= '</div>';
    return $html;
}

/**
 * Sanitize an array of integers (for symptom IDs, etc.)
 */
function sanitize_int_array($input) {
    if (!is_array($input)) return [];
    return array_values(array_unique(array_map(function($val) {
        return filter_var($val, FILTER_VALIDATE_INT);
    }, array_filter($input, 'is_numeric'))));
}

/**
 * Validate an integer within a range
 */
function validate_int_range($value, $min = 1, $max = 120) {
    $int = filter_var($value, FILTER_VALIDATE_INT, [
        'options' => ['min_range' => $min, 'max_range' => $max]
    ]);
    return $int !== false ? $int : null;
}

/**
 * Get time ago string
 */
function time_ago($datetime) {
    $timestamp = strtotime($datetime);
    $diff = time() - $timestamp;
    
    if ($diff < 60) return 'baru saja';
    if ($diff < 3600) return floor($diff / 60) . ' menit yang lalu';
    if ($diff < 86400) return floor($diff / 3600) . ' jam yang lalu';
    if ($diff < 604800) return floor($diff / 86400) . ' hari yang lalu';
    return date('d/m/Y', $timestamp);
}