<?php
$pageTitle = 'Cetak Hasil Diagnosis';
require_once __DIR__ . '/../../../includes/header.php';
require_once __DIR__ . '/../../../modules/libraries/Auth.php';

$auth = new Auth();
$auth->requireAdmin();

$db = Database::getInstance()->getConnection();

$status_filter = $_GET['status'] ?? '';
$disease_filter = $_GET['disease'] ?? '';
$date_from = $_GET['date_from'] ?? '';
$date_to = $_GET['date_to'] ?? '';
$search = $_GET['search'] ?? '';

$where = 'WHERE 1=1';
$params = [];

if ($status_filter !== '') {
    $where .= ' AND dr.approval_status = :status';
    $params[':status'] = $status_filter;
}
if ($disease_filter !== '') {
    $where .= ' AND d.disease_code LIKE :disease';
    $params[':disease'] = '%' . $disease_filter . '%';
}
if ($date_from !== '') {
    $where .= ' AND DATE(dr.created_at) >= :date_from';
    $params[':date_from'] = $date_from;
}
if ($date_to !== '') {
    $where .= ' AND DATE(dr.created_at) <= :date_to';
    $params[':date_to'] = $date_to;
}
if ($search !== '') {
    $where .= ' AND (dr.patient_name LIKE :search OR d.disease_name LIKE :search OR p.medical_record_no LIKE :search)';
    $params[':search'] = '%' . $search . '%';
}

$stmt = $db->prepare("
    SELECT dr.*, d.disease_name, d.disease_code, p.full_name as patient_name, p.medical_record_no
    FROM diagnosis_results dr
    LEFT JOIN diseases d ON dr.disease_id = d.id
    LEFT JOIN patients p ON dr.patient_id = p.id
    $where
    ORDER BY dr.created_at DESC
");
$stmt->execute($params);
$diagnoses = $stmt->fetchAll();

$clinic_name = get_setting('clinic_name', 'Klinik Gigi');
$clinic_address = get_setting('clinic_address', '');
$clinic_phone = get_setting('clinic_phone', '');
?>

<div class="no-print" style="display: flex; gap: 0.5rem; margin-bottom: 1rem;">
    <button onclick="window.print()" class="nexus-btn nexus-btn-primary gap-2"><i class="fas fa-print"></i> Cetak / Simpan PDF</button>
    <a href="index.php" class="nexus-btn nexus-btn-ghost gap-2"><i class="fas fa-arrow-left"></i> Kembali</a>
</div>

<div class="print-only" style="text-align: center; margin-bottom: 20px;">
    <h1 style="font-size: 18px; margin: 0;"><?php echo htmlspecialchars($clinic_name); ?></h1>
    <p style="font-size: 12px; margin: 2px 0; color: #555;"><?php echo htmlspecialchars($clinic_address); ?></p>
    <p style="font-size: 12px; margin: 2px 0; color: #555;">Telp: <?php echo htmlspecialchars($clinic_phone); ?></p>
    <hr style="border: 1px solid #6366f1; margin: 10px 0;">
    <h2 style="font-size: 16px; margin: 5px 0;">LAPORAN HASIL DIAGNOSIS</h2>
    <p style="font-size: 11px;">Per Tanggal: <?php echo date('d/m/Y H:i'); ?></p>
    <?php if ($date_from || $date_to): ?>
        <p style="font-size: 10px;">Periode: <?php echo $date_from ?: '-'; ?> s/d <?php echo $date_to ?: '-'; ?></p>
    <?php endif; ?>
</div>

<div class="nexus-card">
    <div class="nexus-card-body">
        <h3 class="nexus-card-title no-print"><i class="fas fa-stethoscope" style="color: var(--color-primary);"></i> Hasil Diagnosis</h3>
        <div style="overflow-x: auto;">
            <table class="nexus-table" style="font-size: 0.8rem;">
                <thead>
                    <tr>
                        <th>No</th>
                        <th>Tanggal</th>
                        <th>Pasien</th>
                        <th>No. RM</th>
                        <th>Diagnosis</th>
                        <th>Gejala Dipilih</th>
                        <th>Status</th>
                    </tr>
                </thead>
                <tbody>
                    <?php $no = 1; foreach ($diagnoses as $d): ?>
                    <?php
                    $selectedSymptoms = json_decode($d['selected_symptoms'], true) ?? [];
                    $flatSymptoms = [];
                    if (is_array($selectedSymptoms)) {
                        array_walk_recursive($selectedSymptoms, function($item) use (&$flatSymptoms) {
                            $flatSymptoms[] = $item;
                        });
                        $symptomList = implode(', ', $flatSymptoms);
                    } else {
                        $symptomList = $d['selected_symptoms'] ?? '-';
                    }

                    $badge = match($d['approval_status']) {
                        'approved' => 'nexus-badge-success',
                        'rejected' => 'nexus-badge-error',
                        default => 'nexus-badge-warning'
                    };
                    $label = match($d['approval_status']) {
                        'approved' => 'Disetujui',
                        'rejected' => 'Ditolak',
                        default => 'Menunggu'
                    };
                    ?>
                    <tr>
                        <td><?php echo $no++; ?></td>
                        <td style="font-size: 0.7rem;"><?php echo date('d/m/Y H:i', strtotime($d['created_at'])); ?></td>
                        <td><?php echo htmlspecialchars($d['patient_name'] ?? 'Anonim'); ?></td>
                        <td><?php echo htmlspecialchars($d['medical_record_no'] ?? '-'); ?></td>
                        <td><strong><?php echo htmlspecialchars($d['disease_name'] ?? 'N/A'); ?></strong></td>
                        <td style="font-size: 0.7rem; max-width: 220px;"><?php echo htmlspecialchars(substr($symptomList, 0, 120)); ?></td>
                        <td><span class="nexus-badge <?php echo $badge; ?>"><?php echo $label; ?></span></td>
                    </tr>
                    <?php endforeach; ?>
                    <?php if (empty($diagnoses)): ?>
                    <tr><td colspan="7" style="text-align: center;">Tidak ada data diagnosis</td></tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
        <div style="margin-top: 0.75rem; font-size: 0.85rem; opacity: 0.7;" class="no-print">
            Total: <strong><?php echo count($diagnoses); ?></strong> diagnosis
        </div>
    </div>
</div>

<div class="print-only" style="text-align: center; font-size: 10px; margin-top: 20px; color: #888; border-top: 1px solid #ddd; padding-top: 10px;">
    <p>Dicetak pada: <?php echo date('d/m/Y H:i:s'); ?> | <?php echo htmlspecialchars($clinic_name); ?></p>
    <div style="text-align: right; margin-top: 24px;">
        <p style="margin: 0;"><?php echo htmlspecialchars(get_clinic_city($clinic_address)); ?>, <?php echo format_tanggal_indo(time()); ?></p>
        <p style="margin: 0 0 48px;">Penanggung Jawab,</p>
        <p style="margin: 0;"><u>Kepala Klinik</u></p>
    </div>
</div>

<?php require_once __DIR__ . '/../../../includes/sidebar_end.php'; ?>
