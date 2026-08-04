<?php
$pageTitle = 'Cetak Data Antrian';
require_once __DIR__ . '/../../../includes/header.php';
require_once __DIR__ . '/../../../modules/libraries/Auth.php';

$auth = new Auth();
$auth->requireAdmin();

$db = Database::getInstance()->getConnection();

$status_filter = $_GET['status'] ?? '';
$doctor_filter = $_GET['doctor'] ?? '';
$search = trim($_GET['search'] ?? '');
$date_from = trim($_GET['date_from'] ?? '');
$date_to = trim($_GET['date_to'] ?? '');

$where = ["1=1"];
$params = [];
if ($status_filter !== '') {
    $where[] = "q.status = :status";
    $params[':status'] = $status_filter;
}
if ($doctor_filter !== '') {
    $where[] = "q.assigned_doctor_id = :doctor";
    $params[':doctor'] = (int)$doctor_filter;
}
if ($search !== '') {
    $where[] = "(q.patient_name LIKE :search OR q.queue_number LIKE :search)";
    $params[':search'] = "%$search%";
}
if ($date_from !== '') {
    $where[] = "DATE(q.created_at) >= :date_from";
    $params[':date_from'] = $date_from;
}
if ($date_to !== '') {
    $where[] = "DATE(q.created_at) <= :date_to";
    $params[':date_to'] = $date_to;
}
$whereClause = 'WHERE ' . implode(' AND ', $where);

$stmt = $db->prepare("
    SELECT q.*, u.full_name as doctor_name, d.disease_name 
    FROM patient_queue q 
    LEFT JOIN users u ON q.assigned_doctor_id = u.id 
    LEFT JOIN diagnosis_results dr ON q.diagnosis_result_id = dr.id 
    LEFT JOIN diseases d ON dr.disease_id = d.id 
    $whereClause
    ORDER BY q.created_at ASC
");
$stmt->execute($params);
$queue = $stmt->fetchAll();

$clinic_name = get_setting('clinic_name', 'Klinik Gigi');
$clinic_address = get_setting('clinic_address', '');
$clinic_phone = get_setting('clinic_phone', '');
?>
<style>
    @media print {
        body { font-family: 'Plus Jakarta Sans', sans-serif; font-size: 12px; }
        .no-print { display: none !important; }
        .print-only { display: block !important; }
        @page { margin: 15mm; }
        table { width: 100%; border-collapse: collapse; }
        th, td { border: 1px solid #000; padding: 5px 7px; text-align: left; font-size: 10px; }
        th { background-color: #6366f1; color: white; font-weight: bold; }
        .header-title { text-align: center; margin-bottom: 20px; }
        .header-title h1 { font-size: 18px; margin: 0; }
        .header-title p { font-size: 12px; margin: 2px 0; color: #555; }
        .footer { text-align: center; font-size: 10px; margin-top: 20px; color: #888; border-top: 1px solid #ddd; padding-top: 10px; }
        .badge { padding: 2px 5px; border-radius: 3px; font-size: 9px; font-weight: bold; }
        .badge-warning { background: #fef3c7; color: #92400e; }
        .badge-info { background: #dbeafe; color: #1e40af; }
        .badge-primary { background: #e0e7ff; color: #3730a3; }
        .badge-success { background: #d1fae5; color: #065f46; }
        .badge-error { background: #fee2e2; color: #991b1b; }
        tr:nth-child(even) { background-color: #f9fafb; }
    }
    .print-only { display: none; }
</style>

<div class="no-print">
    <div class="mb-4 flex gap-2">
        <button onclick="window.print()" class="btn btn-primary gap-2"><i class="fas fa-print"></i> Cetak / Simpan PDF</button>
        <a href="index.php" class="btn btn-ghost gap-2"><i class="fas fa-arrow-left"></i> Kembali</a>
    </div>
</div>

<div class="print-only header-title">
    <h1><?php echo htmlspecialchars($clinic_name); ?></h1>
    <p><?php echo htmlspecialchars($clinic_address); ?></p>
    <p>Telp: <?php echo htmlspecialchars($clinic_phone); ?></p>
    <hr style="border: 1px solid #6366f1; margin: 10px 0;">
    <h2 style="font-size: 16px; margin: 5px 0;">LAPORAN DATA ANTRIAN</h2>
    <p style="font-size: 11px;">Per Tanggal: <?php echo date('d/m/Y H:i'); ?></p>
</div>

<div class="card bg-base-100 shadow-xl border border-base-200">
    <div class="card-body">
        <h3 class="card-title no-print"><i class="fas fa-list-ol text-primary"></i> Data Antrian</h3>
        <div class="overflow-x-auto">
            <table class="table table-sm">
                <thead>
                    <tr>
                        <th>No</th>
                        <th>No. Antrian</th>
                        <th>Nama Pasien</th>
                        <th>Keluhan</th>
                        <th>Diagnosis</th>
                        <th>Dokter</th>
                        <th>Status</th>
                        <th>Tgl Daftar</th>
                    </tr>
                </thead>
                <tbody>
                    <?php $no = 1; foreach ($queue as $item): ?>
                    <?php
                    $badge = match($item['status']) {
                        'waiting' => 'badge-warning', 'called' => 'badge-info', 'in_progress' => 'badge-primary',
                        'completed' => 'badge-success', 'cancelled' => 'badge-error',
                    };
                    $label = match($item['status']) {
                        'waiting' => 'Menunggu', 'called' => 'Dipanggil', 'in_progress' => 'Berlangsung',
                        'completed' => 'Selesai', 'cancelled' => 'Dibatalkan',
                    };
                    ?>
                    <tr>
                        <td><?php echo $no++; ?></td>
                        <td><strong><?php echo htmlspecialchars($item['queue_number']); ?></strong></td>
                        <td><?php echo htmlspecialchars($item['patient_name']); ?></td>
                        <td style="font-size: 9px;"><?php echo htmlspecialchars(substr($item['complaint'] ?? '-', 0, 80)); ?></td>
                        <td style="font-size: 9px;"><?php echo htmlspecialchars($item['disease_name'] ?? '-'); ?></td>
                        <td><?php echo htmlspecialchars($item['doctor_name'] ?? '-'); ?></td>
                        <td><span class="badge <?php echo $badge; ?>"><?php echo $label; ?></span></td>
                        <td style="font-size: 9px;"><?php echo date('d/m/Y H:i', strtotime($item['created_at'])); ?></td>
                    </tr>
                    <?php endforeach; ?>
                    <?php if (empty($queue)): ?>
                    <tr><td colspan="8" class="text-center">Tidak ada data antrian</td></tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
        <div class="mt-3 text-sm text-base-content/60 no-print">
            Total: <strong><?php echo count($queue); ?></strong> antrian
        </div>
    </div>
</div>

<div class="footer print-only">
    <p>Dicetak pada: <?php echo date('d/m/Y H:i:s'); ?> | <?php echo htmlspecialchars($clinic_name); ?></p>
    <div style="text-align: right; margin-top: 24px;">
        <p style="margin: 0;"><?php echo htmlspecialchars(get_clinic_city($clinic_address)); ?>, <?php echo format_tanggal_indo(time()); ?></p>
        <p style="margin: 0 0 48px;">Penanggung Jawab,</p>
        <p style="margin: 0;"><u>Kepala Klinik</u></p>
    </div>
</div>

<?php require_once __DIR__ . '/../../../includes/footer.php'; ?>