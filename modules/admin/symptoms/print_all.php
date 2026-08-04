<?php
require_once __DIR__ . '/../../../config/config.php';
require_once __DIR__ . '/../../../modules/libraries/Auth.php';

$auth = new Auth();
$auth->requireAdmin();

$db = Database::getInstance()->getConnection();

$search = trim($_GET['search'] ?? '');
$status = trim($_GET['status'] ?? '');
$date_from = trim($_GET['date_from'] ?? '');
$date_to = trim($_GET['date_to'] ?? '');

$sql = "SELECT * FROM symptoms WHERE 1=1";
$params = [];
if ($search !== '') {
    $sql .= " AND (symptom_name LIKE :search OR symptom_code LIKE :search OR description LIKE :search)";
    $params[':search'] = "%$search%";
}
if ($status !== '') {
    $sql .= " AND is_active = :status";
    $params[':status'] = $status == 'active' ? 1 : 0;
}
if ($date_from !== '') {
    $sql .= " AND DATE(created_at) >= :date_from";
    $params[':date_from'] = $date_from;
}
if ($date_to !== '') {
    $sql .= " AND DATE(created_at) <= :date_to";
    $params[':date_to'] = $date_to;
}
$sql .= " ORDER BY symptom_code ASC";

$stmt = $db->prepare($sql);
$stmt->execute($params);
$symptoms = $stmt->fetchAll();

$clinic_name = APP_NAME;
$clinic_address = 'Jl. Pekapuran No.4 A, Sukatani, Kec. Tapos, Kota Depok, Jawa Barat 16455';
$clinic_phone = '021-87743157';

// Set flags to skip header and footer
$skip_header = true;
$skip_footer = true;

// Generate unique filename for download (Indonesian format)
$date_now = date('d-m-Y_H-i-s');
$download_filename = 'Laporan_Data_Gejala_' . $date_now;
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Cetak Data Gejala - <?php echo htmlspecialchars($clinic_name); ?></title>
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
        doc.text('LAPORAN DATA GEJALA', doc.internal.pageSize.width / 2, 44, { align: 'center' });

        doc.setFontSize(9);
        doc.setTextColor(mutedColor[0], mutedColor[1], mutedColor[2]);
        doc.text('Per Tanggal: ' + downloadDate, doc.internal.pageSize.width / 2, 49, { align: 'center' });

        // Table data
        const headers = [['No', 'Kode', 'Nama Gejala', 'Deskripsi', 'Tipe', 'Bobot', 'Kategori', 'Status']];
        const rows = [];

        <?php $no = 1; foreach ($symptoms as $s): ?>
        rows.push([
            '<?php echo $no++; ?>',
            '<?php echo htmlspecialchars($s['symptom_code']); ?>',
            '<?php echo htmlspecialchars($s['symptom_name']); ?>',
            '<?php echo htmlspecialchars(substr($s['description'] ?? '-', 0, 80)); ?>',
            '<?php echo $s['symptom_type'] === 'mayor' ? 'Mayor' : 'Minor'; ?>',
            '<?php echo htmlspecialchars($s['weight'] ?? '1'); ?>',
            '<?php echo htmlspecialchars($s['category'] ?? 'umum'); ?>',
            '<?php echo $s['is_active'] ? 'Aktif' : 'Nonaktif'; ?>'
        ]);
        <?php endforeach; ?>

        if (rows.length === 0) {
            rows.push(['-', '-', 'Tidak ada data gejala', '-', '-', '-', '-', '-']);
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
                1: { cellWidth: 22, halign: 'center' },
                2: { cellWidth: 35 },
                3: { cellWidth: 50 },
                4: { cellWidth: 20, halign: 'center' },
                5: { cellWidth: 18, halign: 'center' },
                6: { cellWidth: 25 },
                7: { cellWidth: 20, halign: 'center' },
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
            <h2 style="font-size: 16px; margin: 5px 0;">LAPORAN DATA GEJALA</h2>
            <p style="font-size: 11px;">Per Tanggal: <?php echo date('d/m/Y H:i'); ?></p>
        </div>

        <div class="overflow-x-auto">
            <table class="table table-sm">
                <thead>
                    <tr>
                        <th>No</th>
                        <th>Kode</th>
                        <th>Nama Gejala</th>
                        <th>Deskripsi</th>
                        <th>Tipe</th>
                        <th>Bobot</th>
                        <th>Kategori</th>
                        <th>Status</th>
                    </tr>
                </thead>
                <tbody>
                    <?php $no = 1; foreach ($symptoms as $s): ?>
                    <tr>
                        <td><?php echo $no++; ?></td>
                        <td><strong><?php echo htmlspecialchars($s['symptom_code']); ?></strong></td>
                        <td><?php echo htmlspecialchars($s['symptom_name']); ?></td>
                        <td style="font-size: 10px;"><?php echo htmlspecialchars(substr($s['description'] ?? '-', 0, 100)); ?></td>
                        <td><?php echo $s['symptom_type'] === 'mayor' ? 'Mayor' : 'Minor'; ?></td>
                        <td><?php echo htmlspecialchars($s['weight'] ?? '1'); ?></td>
                        <td><?php echo htmlspecialchars($s['category'] ?? 'umum'); ?></td>
                        <td>
                            <?php if ($s['is_active']): ?>
                                <span class="badge badge-success badge-sm">Aktif</span>
                            <?php else: ?>
                                <span class="badge badge-error badge-sm">Nonaktif</span>
                            <?php endif; ?>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                    <?php if (empty($symptoms)): ?>
                    <tr><td colspan="8" class="text-center">Tidak ada data gejala</td></tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
        <div class="mt-3 text-sm text-base-content/60">
            Total: <strong><?php echo count($symptoms); ?></strong> gejala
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
