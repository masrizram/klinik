<?php
require_once __DIR__ . '/../../../config/config.php';
require_once __DIR__ . '/../../../modules/libraries/Auth.php';

$auth = new Auth();
$auth->requireAdmin();

$db = Database::getInstance()->getConnection();

$search = trim($_GET['search'] ?? '');
$disease_filter = trim($_GET['disease'] ?? '');
$status_filter = trim($_GET['status'] ?? '');

$where = ["1=1"];
$params = [];
if ($search !== '') {
    $where[] = "(r.rule_code LIKE :search OR r.description LIKE :search)";
    $params[':search'] = "%$search%";
}
if ($disease_filter !== '') {
    $where[] = "r.disease_id = :disease";
    $params[':disease'] = (int)$disease_filter;
}
if ($status_filter !== '') {
    $where[] = "r.is_active = :status";
    $params[':status'] = $status_filter === 'active' ? 1 : 0;
}
$whereClause = 'WHERE ' . implode(' AND ', $where);

$sql = "SELECT r.*, d.disease_name, d.disease_code, COUNT(rs.id) as symptom_count FROM rules r LEFT JOIN diseases d ON r.disease_id = d.id LEFT JOIN rule_symptoms rs ON rs.rule_id = r.id $whereClause GROUP BY r.id ORDER BY r.rule_code ASC";
$stmt = $db->prepare($sql);
$stmt->execute($params);
$rules = $stmt->fetchAll();

foreach ($rules as &$rule) {
    $stmt = $db->prepare("
        SELECT s.symptom_code, s.symptom_name 
        FROM rule_symptoms rs 
        JOIN symptoms s ON rs.symptom_id = s.id 
        WHERE rs.rule_id = :rid
        ORDER BY s.symptom_code ASC
    ");
    $stmt->execute([':rid' => $rule['id']]);
    $rule['related_symptoms'] = $stmt->fetchAll();
}
unset($rule);

$clinic_name = APP_NAME;
$clinic_address = 'Jl. Pekapuran No.4 A, Sukatani, Kec. Tapos, Kota Depok, Jawa Barat 16455';
$clinic_phone = '021-87743157';

// Set flags to skip header and footer
$skip_header = true;
$skip_footer = true;

// Generate unique filename for download (Indonesian format)
$date_now = date('d-m-Y_H-i-s');
$download_filename = 'Laporan_Data_Aturan_' . $date_now;
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Cetak Data Aturan - <?php echo htmlspecialchars($clinic_name); ?></title>
    <link href="<?php echo asset_url('vendor/fonts/inter/inter.css'); ?>" rel="stylesheet">
    <link href="<?php echo asset_url('vendor/daisyui/full.min.css'); ?>" rel="stylesheet" type="text/css" />
    <link rel="stylesheet" href="<?php echo asset_url('vendor/fontawesome/css/all.min.css'); ?>">
    <script src="<?php echo asset_url('vendor/jspdf/jspdf.umd.min.js'); ?>"></script>
    <script src="<?php echo asset_url('vendor/jspdf-autotable/jspdf.plugin.autotable.min.js'); ?>"></script>
    <style>
        @media print {
            body { font-family: 'Inter', sans-serif; font-size: 12px; }
            .no-print { display: none !important; }
            @page { margin: 15mm; }
            table { width: 100%; border-collapse: collapse; }
            th, td { border: 1px solid #000; padding: 6px 8px; text-align: left; font-size: 11px; }
            th { background-color: #6366f1; color: white; font-weight: bold; }
            .header-title { text-align: center; margin-bottom: 20px; }
            .header-title h1 { font-size: 18px; margin: 0; }
            .header-title p { font-size: 12px; margin: 2px 0; color: #555; }
            .footer { text-align: center; font-size: 10px; margin-top: 20px; color: #888; border-top: 1px solid #ddd; padding-top: 10px; }
            .badge { padding: 2px 6px; border-radius: 3px; font-size: 10px; }
            .badge-success { background: #d1fae5; color: #065f46; }
            .badge-error { background: #fee2e2; color: #991b1b; }
            tr:nth-child(even) { background-color: #f9fafb; }
        }
        body { font-family: 'Inter', sans-serif; background: #ffffff; padding: 0; margin: 0; }
        .print-container { max-width: 1200px; margin: 0 auto; background: white; padding: 30px; }
    </style>
    <script>
    function downloadPDF() {
        const { jsPDF } = window.jspdf;
        const doc = new jsPDF('l', 'mm', 'a4');
        
        // Document title and metadata
        const clinicName = <?php echo json_encode($clinic_name); ?>;
        const clinicAddress = <?php echo json_encode($clinic_address); ?>;
        const clinicPhone = <?php echo json_encode($clinic_phone); ?>;
        const downloadDate = '<?php echo date('d/m/Y H:i:s'); ?>';
        const filename = <?php echo json_encode($download_filename); ?>;
        
        // Colors
        const primaryColor = [99, 102, 241];
        const textColor = [50, 50, 50];
        const mutedColor = [100, 100, 100];
        
        // Header
        doc.setFontSize(18);
        doc.setTextColor(primaryColor[0], primaryColor[1], primaryColor[2]);
        doc.text(clinicName, doc.internal.pageSize.width / 2, 20, { align: 'center' });
        
        doc.setFontSize(10);
        doc.setTextColor(mutedColor[0], mutedColor[1], mutedColor[2]);
        if (clinicAddress) {
            doc.text(clinicAddress, doc.internal.pageSize.width / 2, 27, { align: 'center' });
        }
        if (clinicPhone) {
            doc.text('Telp: ' + clinicPhone, doc.internal.pageSize.width / 2, 33, { align: 'center' });
        }
        
        // Separator line
        doc.setDrawColor(primaryColor[0], primaryColor[1], primaryColor[2]);
        doc.setLineWidth(0.5);
        doc.line(14, 37, doc.internal.pageSize.width - 14, 37);
        
        // Report title
        doc.setFontSize(14);
        doc.setTextColor(textColor[0], textColor[1], textColor[2]);
        doc.text('LAPORAN DATA ATURAN (RULES)', doc.internal.pageSize.width / 2, 44, { align: 'center' });
        
        doc.setFontSize(9);
        doc.setTextColor(mutedColor[0], mutedColor[1], mutedColor[2]);
        doc.text('Per Tanggal: ' + downloadDate, doc.internal.pageSize.width / 2, 49, { align: 'center' });
        
        // Table data
        const headers = [['No', 'Kode Rule', 'Deskripsi', 'Penyakit', 'Gejala', 'Status']];
        const rows = [];
        
        <?php $no = 1; foreach ($rules as $r): ?>
        rows.push([
            '<?php echo $no++; ?>',
            '<?php echo htmlspecialchars($r['rule_code']); ?>',
            '<?php echo htmlspecialchars(substr($r['description'] ?? '-', 0, 80)); ?>',
            '<?php echo htmlspecialchars($r['disease_name'] ?? 'N/A'); ?>',
            '<?php echo htmlspecialchars(substr(implode(', ', array_map(function($s) { return $s['symptom_name']; }, $r['related_symptoms'])), 0, 80)); ?>',
            '<?php echo $r['is_active'] ? 'Aktif' : 'Nonaktif'; ?>'
        ]);
        <?php endforeach; ?>
        
        if (rows.length === 0) {
            rows.push(['-', '-', 'Tidak ada data aturan', '-', '-', '-']);
        }
        
        doc.autoTable({
            head: headers,
            body: rows,
            startY: 54,
            styles: {
                fontSize: 8,
                cellPadding: 3,
                textColor: textColor,
            },
            headStyles: {
                fillColor: primaryColor,
                textColor: [255, 255, 255],
                fontStyle: 'bold',
                halign: 'center',
            },
            columnStyles: {
                0: { cellWidth: 12, halign: 'center' },
                1: { cellWidth: 28 },
                2: { cellWidth: 55 },
                3: { cellWidth: 35 },
                4: { cellWidth: 40 },
                5: { cellWidth: 18, halign: 'center' },
            },
            alternateRowStyles: {
                fillColor: [245, 247, 250]
            },
            margin: { top: 54 },
        });
        
        // Footer (info cetak di setiap halaman)
        const pageCount = doc.internal.getNumberOfPages();
        for (let i = 1; i <= pageCount; i++) {
            doc.setPage(i);
            doc.setFontSize(8);
            doc.setTextColor(mutedColor[0], mutedColor[1], mutedColor[2]);
            doc.text(
                'Dicetak pada: <?php echo date('d/m/Y H:i:s'); ?> | ' + clinicName,
                doc.internal.pageSize.width / 2,
                doc.internal.pageSize.height - 10,
                { align: 'center' }
            );
        }

        // Blok tanda tangan di halaman terakhir
        doc.setPage(pageCount);
        let signY = (doc.lastAutoTable ? doc.lastAutoTable.finalY : 60) + 28;
        if (signY > doc.internal.pageSize.height - 55) {
            signY = doc.internal.pageSize.height - 55;
        }
        const signX = doc.internal.pageSize.width - 14;
        doc.setFontSize(10);
        doc.setTextColor(textColor[0], textColor[1], textColor[2]);
        doc.text('<?php echo htmlspecialchars(get_clinic_city($clinic_address)); ?>, <?php echo format_tanggal_indo(time()); ?>', signX, signY, { align: 'right' });
        doc.text('Penanggung Jawab,', signX, signY + 5, { align: 'right' });
        doc.text('Kepala Klinik', signX, signY + 32, { align: 'right' });
        
        // Download with unique filename
        doc.save(filename + '.pdf');
    }
    </script>
</head>
<body>
    <div class="no-print" style="padding: 20px; background: #ffffff; border-bottom: 1px solid #e5e7eb; margin-bottom: 20px;">
        <div class="flex gap-2" style="max-width: 1200px; margin: 0 auto;">
            <button onclick="window.print()" class="btn btn-primary gap-2"><i class="fas fa-print"></i> Cetak</button>
            <button onclick="downloadPDF()" class="btn btn-success gap-2"><i class="fas fa-file-pdf"></i> Download PDF</button>
            <a href="index.php" class="btn btn-ghost gap-2"><i class="fas fa-arrow-left"></i> Kembali</a>
        </div>
    </div>

    <div class="print-container" id="printArea">
        <div class="header-title">
            <h1><?php echo htmlspecialchars($clinic_name); ?></h1>
            <p><?php echo htmlspecialchars($clinic_address); ?></p>
            <p>Telp: <?php echo htmlspecialchars($clinic_phone); ?></p>
            <hr style="border: 1px solid #6366f1; margin: 10px 0;">
            <h2 style="font-size: 16px; margin: 5px 0;">LAPORAN DATA ATURAN (RULES)</h2>
            <p style="font-size: 11px;">Per Tanggal: <?php echo date('d/m/Y H:i'); ?></p>
        </div>

        <div class="overflow-x-auto">
            <table class="table table-sm">
                <thead>
                    <tr>
                        <th>No</th>
                        <th>Kode Rule</th>
                        <th>Deskripsi</th>
                        <th>Penyakit</th>
                        <th>Gejala</th>
                        <th>Status</th>
                    </tr>
                </thead>
                <tbody>
                    <?php $no = 1; foreach ($rules as $r): ?>
                    <tr>
                        <td><?php echo $no++; ?></td>
                        <td><strong><?php echo htmlspecialchars($r['rule_code']); ?></strong></td>
                        <td style="font-size: 10px;"><?php echo htmlspecialchars($r['description'] ?? '-'); ?></td>
                        <td><?php echo htmlspecialchars($r['disease_name'] ?? 'N/A'); ?></td>
                        <td style="font-size: 9px;">
                            <?php 
                            $symptomNames = array_map(function($s) { return $s['symptom_name']; }, $r['related_symptoms']);
                            echo htmlspecialchars(implode(', ', $symptomNames));
                            ?>
                        </td>
                        <td>
                            <?php if ($r['is_active']): ?>
                                <span class="badge badge-success badge-sm">Aktif</span>
                            <?php else: ?>
                                <span class="badge badge-error badge-sm">Nonaktif</span>
                            <?php endif; ?>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                    <?php if (empty($rules)): ?>
                    <tr><td colspan="6" class="text-center">Tidak ada data aturan</td></tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
        <div class="mt-3 text-sm text-base-content/60">
            Total: <strong><?php echo count($rules); ?></strong> aturan
        </div>

        <div class="footer">
            <p>Dicetak pada: <?php echo date('d/m/Y H:i:s'); ?> | <?php echo htmlspecialchars($clinic_name); ?></p>
            <div style="text-align: right; margin-top: 24px;">
                <p style="margin: 0;"><?php echo htmlspecialchars(get_clinic_city($clinic_address)); ?>, <?php echo format_tanggal_indo(time()); ?></p>
                <p style="margin: 0 0 48px;">Penanggung Jawab,</p>
                <p style="margin: 0;"><u>Kepala Klinik</u></p>
            </div>
        </div>
    </div>
</body>
</html>