<?php
require_once __DIR__ . '/../../config/config.php';

// Sisi pengguna (pasien/ahli). Data diambil dari DB berdasarkan ID diagnosis
// yang disimpan saat halaman result.php di-render.
$id = (int)($_GET['id'] ?? ($_SESSION['last_diagnosis_id'] ?? 0));
if ($id <= 0) {
    header('Location: diagnose.php');
    exit;
}

$db = Database::getInstance()->getConnection();
$stmt = $db->prepare("
    SELECT dr.*, d.disease_name, d.disease_code, d.description, d.solution, d.prevention,
           p.full_name as patient_name, p.medical_record_no, p.phone, p.gender, p.birth_date, p.address
    FROM diagnosis_results dr
    LEFT JOIN diseases d ON dr.disease_id = d.id
    LEFT JOIN patients p ON dr.patient_id = p.id
    WHERE dr.id = :id
");
$stmt->execute([':id' => $id]);
$diagnosis = $stmt->fetch();

if (!$diagnosis) {
    header('Location: diagnose.php');
    exit;
}

$patName = $diagnosis['patient_name'] ?? 'Anonim';
$patRM = $diagnosis['medical_record_no'] ?? '-';
$patPhone = $diagnosis['phone'] ?? ($diagnosis['patient_phone'] ?? '-');
$patGender = $diagnosis['gender'] ?? ($diagnosis['patient_gender'] ?? '');
$patBirth = $diagnosis['birth_date'] ?? ($diagnosis['patient_birth_date'] ?? '');
$patAge = $diagnosis['patient_age'];
$patAddress = $diagnosis['address'] ?? ($diagnosis['patient_address'] ?? '-');
$genderLabel = $patGender === 'L' ? 'Laki-laki' : ($patGender === 'P' ? 'Perempuan' : '-');

$clinic_name = get_setting('clinic_name', 'Klinik Gigi');
$clinic_address = get_setting('clinic_address', '');
$clinic_phone = get_setting('clinic_phone', '');

$statusLabel = match($diagnosis['approval_status']) {
    'approved' => 'Disetujui',
    'rejected' => 'Ditolak',
    default => 'Menunggu'
};

// ---- Escape helper ----
$e = function ($s) { return htmlspecialchars($s ?? '', ENT_QUOTES, 'UTF-8'); };

// ---- Build plain-text PDF content ----
$lines = [];
$lines[] = $clinic_name;
if ($clinic_address) $lines[] = $clinic_address;
if ($clinic_phone) $lines[] = 'Telp: ' . $clinic_phone;
$lines[] = str_repeat('=', 60);
$lines[] = 'HASIL DIAGNOSIS PASIEN';
$lines[] = 'Dicetak: ' . date('d/m/Y H:i');
$lines[] = str_repeat('=', 60);
$lines[] = '';
$lines[] = 'DIAGNOSA : ' . ($diagnosis['disease_name'] ?? 'N/A') . (empty($diagnosis['disease_code']) ? '' : ' (' . $diagnosis['disease_code'] . ')');
$lines[] = 'STATUS   : ' . $statusLabel;
$lines[] = '';
$lines[] = 'DATA PASIEN';
$lines[] = str_repeat('-', 60);
$lines[] = 'Nama           : ' . $patName;
$lines[] = 'No. RM         : ' . $patRM;
$lines[] = 'Jenis Kelamin  : ' . $genderLabel;
$lines[] = 'Tanggal Lahir  : ' . ($patBirth ? date('d/m/Y', strtotime($patBirth)) : '-');
$lines[] = 'Usia           : ' . ($patAge ? $patAge . ' thn' : '-');
$lines[] = 'Telepon        : ' . $patPhone;
$lines[] = 'Alamat         : ' . $patAddress;
$lines[] = 'Tgl Diagnosis  : ' . format_date($diagnosis['created_at']);
$lines[] = '';

if (!empty($diagnosis['description'])) {
    $lines[] = 'DESKRIPSI';
    $lines[] = str_repeat('-', 60);
    $lines[] = wordwrap(strip_tags($diagnosis['description']), 90, "\n");
    $lines[] = '';
}
if (!empty($diagnosis['solution'])) {
    $lines[] = 'SOLUSI';
    $lines[] = str_repeat('-', 60);
    $lines[] = wordwrap(strip_tags($diagnosis['solution']), 90, "\n");
    $lines[] = '';
}
if (!empty($diagnosis['prevention'])) {
    $lines[] = 'PENCEGAHAN';
    $lines[] = str_repeat('-', 60);
    $lines[] = wordwrap(strip_tags($diagnosis['prevention']), 90, "\n");
    $lines[] = '';
}
if (!empty($diagnosis['selected_symptoms'])) {
    $symptoms = json_decode($diagnosis['selected_symptoms'], true) ?? [];
    if (is_array($symptoms)) {
        $lines[] = 'GEJALA TERPILIH';
        $lines[] = str_repeat('-', 60);
        foreach ($symptoms as $symptom) {
            $name = is_array($symptom) ? ($symptom['name'] ?? json_encode($symptom)) : $symptom;
            $lines[] = ' - ' . $name;
        }
        $lines[] = '';
    }
}
if (!empty($diagnosis['matched_rules'])) {
    $rules = json_decode($diagnosis['matched_rules'], true) ?? [];
    if (is_array($rules)) {
        $lines[] = 'ATURAN YANG TERPENUHI';
        $lines[] = str_repeat('-', 60);
        foreach ($rules as $rule) {
            $code = is_array($rule) ? ($rule['rule_code'] ?? json_encode($rule)) : $rule;
            $lines[] = ' - ' . $code;
        }
        $lines[] = '';
    }
}
if (!empty($diagnosis['doctor_notes'])) {
    $lines[] = 'CATATAN DOKTER';
    $lines[] = str_repeat('-', 60);
    $lines[] = wordwrap(strip_tags($diagnosis['doctor_notes']), 90, "\n");
    $lines[] = '';
}
$lines[] = str_repeat('=', 60);
$lines[] = 'Dicetak pada: ' . date('d/m/Y H:i:s') . ' | ' . $clinic_name;
$lines[] = '';
$lines[] = str_repeat(' ', 30) . get_clinic_city($clinic_address) . ', ' . format_tanggal_indo(time());
$lines[] = str_repeat(' ', 30) . 'Penanggung Jawab,';
$lines[] = '';
$lines[] = '';
$lines[] = str_repeat(' ', 30) . '( Kepala Klinik )';

$text = implode("\n", $lines);

// ---- Emit a minimal valid PDF (no external library, offline-friendly) ----
function pdf_escape($s) {
    return str_replace(['\\', '(', ')'], ['\\\\', '\\(', '\\)'], $s);
}

$objects = [];
// Build content stream
$fontSize = 10;
$leading = 14;
$startY = 800;
$content = "BT\n/F1 $fontSize Tf\n$leading TL\n40 $startY Td\n";
foreach (explode("\n", $text) as $ln) {
    $content .= '(' . pdf_escape($ln) . ") '\n";
}
$content .= "ET";

$contentStream = $content;

$objects[] = "<< /Type /Catalog /Pages 2 0 R >>";
$objects[] = "<< /Type /Pages /Kids [3 0 R] /Count 1 >>";
$objects[] = "<< /Type /Page /Parent 2 0 R /MediaBox [0 0 595 842] /Resources << /Font << /F1 5 0 R >> >> /Contents 4 0 R >>";
$objects[] = "<< /Length " . strlen($contentStream) . " >>\nstream\n" . $contentStream . "\nendstream";
$objects[] = "<< /Type /Font /Subtype /Type1 /BaseFont /Courier >>";

// Assemble PDF
$pdf = "%PDF-1.4\n";
$offsets = [];
foreach ($objects as $i => $obj) {
    $offsets[$i + 1] = strlen($pdf);
    $pdf .= ($i + 1) . " 0 obj\n" . $obj . "\nendobj\n";
}
$xrefPos = strlen($pdf);
$pdf .= "xref\n0 " . (count($objects) + 1) . "\n";
$pdf .= "0000000000 65535 f \n";
foreach ($offsets as $off) {
    $pdf .= str_pad($off, 10, '0', STR_PAD_LEFT) . " 00000 n \n";
}
$pdf .= "trailer\n<< /Size " . (count($objects) + 1) . " /Root 1 0 R >>\nstartxref\n" . $xrefPos . "\n%%EOF";

$filename = 'diagnosis-' . $diagnosis['id'] . '-' . preg_replace('/[^A-Za-z0-9_-]/', '', str_replace(' ', '_', $patName)) . '.pdf';
header('Content-Type: application/pdf');
header('Content-Disposition: attachment; filename="' . $filename . '"');
header('Cache-Control: no-cache, no-store, must-revalidate');
echo $pdf;
exit;
