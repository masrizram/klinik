<?php
// Halaman cetak hasil diagnosis (sisi pengguna / ahli).
// Tampilan dibuat seragam dengan admin/modules/diagnosis/print_single.php.
// Header dimuat NORMAL agar assets/css/style.css (kelas .nexus-*) ikut termuat;
// di akhir kita tutup <body> sendiri tanpa memanggil footer berat (script CDN).
$pageTitle = 'Cetak Hasil Diagnosis';
$current_page = 'print'; // agar body mendapat class "admin" + background putih (sama spt admin)

require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../includes/header.php';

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

// Patient display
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
$statusClass = $diagnosis['approval_status'] == 'approved' ? 'nexus-badge-success' : ($diagnosis['approval_status'] == 'rejected' ? 'nexus-badge-error' : 'nexus-badge-warning');
$statusIcon = $diagnosis['approval_status'] == 'approved' ? 'check' : ($diagnosis['approval_status'] == 'rejected' ? 'times' : 'clock');
?>

<div class="no-print" style="display: flex; gap: 0.5rem; margin-bottom: 1rem;">
    <button onclick="window.print()" class="nexus-btn nexus-btn-primary gap-2"><i class="fas fa-print"></i> Cetak</button>
    <a href="download_pdf.php?id=<?php echo $diagnosis['id']; ?>" class="nexus-btn nexus-btn-secondary gap-2"><i class="fas fa-file-pdf"></i> Download PDF</a>
    <a href="result.php" class="nexus-btn nexus-btn-ghost gap-2"><i class="fas fa-arrow-left"></i> Kembali ke Hasil</a>
</div>

<!-- Kop Klinik (hanya tampil saat dicetak / di PDF) -->
<div class="print-only">
    <div style="text-align: center; padding-bottom: 0.5rem;">
        <div style="font-size: 1.15rem; font-weight: 800; color: var(--color-primary); margin: 0;"><?php echo htmlspecialchars($clinic_name); ?></div>
        <?php if ($clinic_address): ?><div style="font-size: 0.75rem; opacity: 0.7; margin: 0.15rem 0;"><?php echo htmlspecialchars($clinic_address); ?></div><?php endif; ?>
        <?php if ($clinic_phone): ?><div style="font-size: 0.75rem; opacity: 0.7; margin: 0;">Telp: <?php echo htmlspecialchars($clinic_phone); ?></div><?php endif; ?>
        <div style="border-top: 2px solid var(--color-primary); margin: 0.4rem 0 0.2rem;"></div>
        <div style="font-size: 0.95rem; font-weight: 800; text-transform: uppercase; letter-spacing: 0.05em; margin: 0;">Hasil Diagnosis Pasien</div>
        <div style="font-size: 0.7rem; opacity: 0.6; margin: 0.15rem 0 0;">Dicetak: <?php echo date('d/m/Y H:i'); ?></div>
    </div>
</div>

<!-- Kartu utama: struktur SAMA PERSIS dengan admin/print_single.php -->
<div class="nexus-card">
    <div class="nexus-card-header">
        <div>
            <div style="font-size: 0.75rem; opacity: 0.6; text-transform: uppercase; letter-spacing: 0.05em;">Diagnosa</div>
            <h2 style="font-size: 1.4rem; font-weight: 800; color: var(--color-base-content); margin: 0;">
                <?php echo htmlspecialchars($diagnosis['disease_name'] ?? 'N/A'); ?>
                <?php if (!empty($diagnosis['disease_code'])): ?>
                    <span class="nexus-badge nexus-badge-outline font-mono" style="font-size: 0.6rem; vertical-align: middle;"><?php echo htmlspecialchars($diagnosis['disease_code']); ?></span>
                <?php endif; ?>
            </h2>
        </div>
        <span class="nexus-badge <?php echo $statusClass; ?> nexus-badge-lg">
            <i class="fas fa-<?php echo $statusIcon; ?>" style="font-size: 0.6rem;"></i> <?php echo $statusLabel; ?>
        </span>
    </div>

    <div class="nexus-card-body">
        <!-- Info Pasien -->
        <div class="nexus-info-grid">
            <div class="nexus-info-item">
                <i class="fas fa-user"></i>
                <div>
                    <div class="nexus-info-label">Nama</div>
                    <div class="nexus-info-value"><?php echo htmlspecialchars($patName); ?></div>
                </div>
            </div>
            <div class="nexus-info-item">
                <i class="fas fa-id-card"></i>
                <div>
                    <div class="nexus-info-label">No. RM</div>
                    <div class="nexus-info-value"><?php echo htmlspecialchars($patRM); ?></div>
                </div>
            </div>
            <div class="nexus-info-item">
                <i class="fas fa-venus-mars"></i>
                <div>
                    <div class="nexus-info-label">Jenis Kelamin</div>
                    <div class="nexus-info-value"><?php echo htmlspecialchars($genderLabel); ?></div>
                </div>
            </div>
            <div class="nexus-info-item">
                <i class="fas fa-birthday-cake"></i>
                <div>
                    <div class="nexus-info-label">Tanggal Lahir</div>
                    <div class="nexus-info-value"><?php echo $patBirth ? date('d/m/Y', strtotime($patBirth)) : '-'; ?></div>
                </div>
            </div>
            <div class="nexus-info-item">
                <i class="fas fa-user-clock"></i>
                <div>
                    <div class="nexus-info-label">Usia</div>
                    <div class="nexus-info-value"><?php echo $patAge ? $patAge . ' thn' : '-'; ?></div>
                </div>
            </div>
            <div class="nexus-info-item">
                <i class="fas fa-phone"></i>
                <div>
                    <div class="nexus-info-label">Telepon</div>
                    <div class="nexus-info-value"><?php echo htmlspecialchars($patPhone); ?></div>
                </div>
            </div>
            <div class="nexus-info-item">
                <i class="fas fa-map-marker-alt"></i>
                <div>
                    <div class="nexus-info-label">Alamat</div>
                    <div class="nexus-info-value"><?php echo htmlspecialchars($patAddress); ?></div>
                </div>
            </div>
            <div class="nexus-info-item">
                <i class="fas fa-calendar"></i>
                <div>
                    <div class="nexus-info-label">Tanggal Diagnosis</div>
                    <div class="nexus-info-value"><?php echo format_date($diagnosis['created_at']); ?></div>
                </div>
            </div>
        </div>

        <?php if (!empty($diagnosis['description'])): ?>
        <div class="nexus-box nexus-box-muted" style="margin-bottom: 0.75rem;">
            <div class="nexus-card-title" style="margin-bottom: 0.5rem;"><i class="fas fa-info-circle" style="color: var(--color-info);"></i> Deskripsi</div>
            <div><?php echo nl2br(htmlspecialchars($diagnosis['description'])); ?></div>
        </div>
        <?php endif; ?>

        <?php if (!empty($diagnosis['solution'])): ?>
        <div class="nexus-box nexus-box-warning" style="margin-bottom: 0.75rem;">
            <div class="nexus-card-title" style="margin-bottom: 0.5rem;"><i class="fas fa-lightbulb" style="color: var(--color-warning);"></i> Solusi</div>
            <div><?php echo nl2br(htmlspecialchars($diagnosis['solution'])); ?></div>
        </div>
        <?php endif; ?>

        <?php if (!empty($diagnosis['prevention'])): ?>
        <div class="nexus-box nexus-box-success" style="margin-bottom: 0.75rem;">
            <div class="nexus-card-title" style="margin-bottom: 0.5rem;"><i class="fas fa-shield-alt" style="color: var(--color-success);"></i> Pencegahan</div>
            <div><?php echo nl2br(htmlspecialchars($diagnosis['prevention'])); ?></div>
        </div>
        <?php endif; ?>

        <?php if (!empty($diagnosis['selected_symptoms'])): ?>
        <div style="margin-bottom: 0.75rem;">
            <div class="nexus-card-title" style="margin-bottom: 0.5rem;"><i class="fas fa-notes-medical" style="color: var(--color-primary);"></i> Gejala Terpilih</div>
            <div class="nexus-badge-row">
                <?php
                $symptoms = json_decode($diagnosis['selected_symptoms'], true) ?? [];
                if (is_array($symptoms)) {
                    foreach ($symptoms as $symptom):
                        $name = is_array($symptom) ? ($symptom['name'] ?? json_encode($symptom)) : $symptom;
                ?>
                    <span class="nexus-badge nexus-badge-primary"><i class="fas fa-check" style="font-size: 0.6rem;"></i> <?php echo htmlspecialchars($name); ?></span>
                <?php endforeach; } ?>
            </div>
        </div>
        <?php endif; ?>

        <?php if (!empty($diagnosis['matched_rules'])): ?>
        <div style="margin-bottom: 0.75rem;">
            <div class="nexus-card-title" style="margin-bottom: 0.5rem;"><i class="fas fa-code-branch" style="color: var(--color-secondary);"></i> Aturan yang Terpenuhi</div>
            <div class="nexus-badge-row">
                <?php
                $rules = json_decode($diagnosis['matched_rules'], true) ?? [];
                if (is_array($rules)) {
                    foreach ($rules as $rule):
                        $code = is_array($rule) ? ($rule['rule_code'] ?? json_encode($rule)) : $rule;
                ?>
                    <span class="nexus-badge nexus-badge-secondary"><i class="fas fa-check" style="font-size: 0.6rem;"></i> <?php echo htmlspecialchars($code); ?></span>
                <?php endforeach; } ?>
            </div>
        </div>
        <?php endif; ?>

        <?php if (!empty($diagnosis['doctor_notes'])): ?>
        <div class="nexus-box nexus-box-info">
            <div class="nexus-card-title" style="margin-bottom: 0.5rem;"><i class="fas fa-user-md" style="color: var(--color-info);"></i> Catatan Dokter</div>
            <div><?php echo nl2br(htmlspecialchars($diagnosis['doctor_notes'])); ?></div>
        </div>
        <?php endif; ?>
    </div>
</div>

<div class="print-only" style="text-align: center; font-size: 0.7rem; margin-top: 1rem; opacity: 0.6; border-top: 1px solid var(--color-base-300); padding-top: 0.5rem;">
    <p style="margin: 0;">Dicetak pada: <?php echo date('d/m/Y H:i:s'); ?> | <?php echo htmlspecialchars($clinic_name); ?></p>
    <div style="text-align: right; margin-top: 16px;">
        <p style="margin: 0;"><?php echo htmlspecialchars(get_clinic_city($clinic_address)); ?>, <?php echo format_tanggal_indo(time()); ?></p>
        <p style="margin: 0 0 40px;">Penanggung Jawab,</p>
        <p style="margin: 0;"><u>Kepala Klinik</u></p>
    </div>
</div>

</body>
</html>
