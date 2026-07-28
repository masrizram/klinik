<?php
$pageTitle = 'Laporan';
$current_page = 'reports';
require_once __DIR__ . '/../../../includes/header.php';
require_once __DIR__ . '/../../../includes/sidebar.php';
require_once __DIR__ . '/../../../modules/libraries/Auth.php';

$auth = new Auth();
$auth->requireAdmin();

$db = Database::getInstance()->getConnection();

// Custom date range override
if (!empty($_GET['start_date']) && !empty($_GET['end_date'])) {
    $period = 'custom';
    $startDate = $_GET['start_date'];
    $endDate = $_GET['end_date'];
} else {
    $period = $_GET['period'] ?? '30d';
    $startDate = date('Y-m-d', strtotime('-30 days'));
    $endDate = date('Y-m-d');

    switch ($period) {
        case '7d':
            $startDate = date('Y-m-d', strtotime('-7 days'));
            break;
        case 'today':
            $startDate = date('Y-m-d');
            break;
        case 'month':
            $startDate = date('Y-m-01');
            $endDate = date('Y-m-t');
            break;
        case 'year':
            $startDate = date('Y-01-01');
            $endDate = date('Y-12-31');
            break;
    }
}

$period_days = (strtotime($endDate) - strtotime($startDate)) / 86400 + 1;
$prevStart = date('Y-m-d', strtotime($startDate . ' -' . ($period_days + 1) . ' days'));
$prevEnd = date('Y-m-d', strtotime($startDate . ' -1 day'));

$stmt = $db->prepare("SELECT COUNT(*) as total FROM diagnosis_results WHERE DATE(created_at) BETWEEN :s AND :e");
$stmt->execute([':s' => $startDate, ':e' => $endDate]);
$periodDiagnoses = $stmt->fetch()['total'];

$stmt = $db->prepare("SELECT COUNT(*) as total FROM patients WHERE DATE(created_at) BETWEEN :s AND :e");
$stmt->execute([':s' => $startDate, ':e' => $endDate]);
$periodPatients = $stmt->fetch()['total'];

$stmt = $db->prepare("SELECT COUNT(*) as total FROM diagnosis_results WHERE DATE(created_at) BETWEEN :s AND :e");
$stmt->execute([':s' => $prevStart, ':e' => $prevEnd]);
$prevDiagnoses = $stmt->fetch()['total'];

$stmt = $db->prepare("SELECT COUNT(*) as total FROM patients WHERE DATE(created_at) BETWEEN :s AND :e");
$stmt->execute([':s' => $prevStart, ':e' => $prevEnd]);
$prevPatients = $stmt->fetch()['total'];

$diagChange = $prevDiagnoses > 0 ? round((($periodDiagnoses - $prevDiagnoses) / $prevDiagnoses) * 100, 1) : 0;
$patientChange = $prevPatients > 0 ? round((($periodPatients - $prevPatients) / $prevPatients) * 100, 1) : 0;

$stmt = $db->prepare("SELECT approval_status, COUNT(*) as count FROM diagnosis_results WHERE DATE(created_at) BETWEEN :s AND :e GROUP BY approval_status");
$stmt->execute([':s' => $startDate, ':e' => $endDate]);
$approvalStats = $stmt->fetchAll();
$totalDiag = array_sum(array_column($approvalStats, 'count'));

// Derive approval counts for precision metric
$apprApproved = $apprRejected = $apprPending = 0;
foreach ($approvalStats as $s) {
    if ($s['approval_status'] === 'approved') $apprApproved = (int)$s['count'];
    elseif ($s['approval_status'] === 'rejected') $apprRejected = (int)$s['count'];
    else $apprPending = (int)$s['count'];
}
// Precision vs doctor approval: dari yang sudah diputuskan (approved+rejected), berapa % disetujui
$docAgreement = ($apprApproved + $apprRejected) > 0
    ? round($apprApproved / ($apprApproved + $apprRejected) * 100, 1) : 0;

$stmt = $db->prepare("SELECT d.disease_name, COUNT(*) as count FROM diagnosis_results dr JOIN diseases d ON dr.disease_id = d.id WHERE DATE(dr.created_at) BETWEEN :s AND :e GROUP BY d.id, d.disease_name ORDER BY count DESC LIMIT 5");
$stmt->execute([':s' => $startDate, ':e' => $endDate]);
$topDiseases = $stmt->fetchAll();

$stmt = $db->prepare("
    SELECT DATE(created_at) as date, COUNT(*) as count 
    FROM diagnosis_results 
    WHERE DATE(created_at) BETWEEN :s AND :e
    GROUP BY DATE(created_at) ORDER BY DATE(created_at) ASC
");
$stmt->execute([':s' => $startDate, ':e' => $endDate]);
$trendData = $stmt->fetchAll();

$stmt = $db->prepare("
    SELECT p.gender, COUNT(dr.id) as count
    FROM diagnosis_results dr
    JOIN patients p ON dr.patient_id = p.id
    WHERE DATE(dr.created_at) BETWEEN :s AND :e
    GROUP BY p.gender
");
$stmt->execute([':s' => $startDate, ':e' => $endDate]);
$genderData = $stmt->fetchAll();

$genderLabel = function ($val) {
    if ($val === 'L') return 'Laki-laki';
    if ($val === 'P') return 'Perempuan';
    return 'Tidak Diketahui';
};

$genderLabelsJs = [];
foreach ($genderData as $g) {
    $genderLabelsJs[] = $genderLabel($g['gender']);
}

$stmt = $db->prepare("
    SELECT d.disease_name, d.disease_code, COUNT(dr.id) as total,
        SUM(CASE WHEN dr.approval_status = 'approved' THEN 1 ELSE 0 END) as approved,
        SUM(CASE WHEN dr.approval_status = 'rejected' THEN 1 ELSE 0 END) as rejected,
        SUM(CASE WHEN dr.approval_status = 'pending' THEN 1 ELSE 0 END) as pending
    FROM diagnosis_results dr
    JOIN diseases d ON dr.disease_id = d.id
    WHERE DATE(dr.created_at) BETWEEN :s AND :e
    GROUP BY d.id, d.disease_name, d.disease_code
    ORDER BY total DESC
");
$stmt->execute([':s' => $startDate, ':e' => $endDate]);
$diseaseBreakdown = $stmt->fetchAll();

$chartCount = ($period === 'year') ? 12 : min(10, max(5, $period_days > 1 ? 7 : $period_days));
if ($period === 'year') {
    $stmt = $db->prepare("SELECT MONTH(created_at) as month, COUNT(*) as count FROM diagnosis_results WHERE YEAR(created_at) = :y GROUP BY MONTH(created_at)");
    $stmt->execute([':y' => date('Y')]);
    $monthlyTrend = $stmt->fetchAll();
}

/* ============================================================
   PERBAIKAN 1 & 4: Statistik Akurasi & Kepuasan dari tabel feedback
   ============================================================ */
$stmt = $db->prepare("
    SELECT COUNT(*) as total,
        AVG(rating) as avg_rating,
        SUM(CASE WHEN matches = 'yes' THEN 1 ELSE 0 END) as m_yes,
        SUM(CASE WHEN matches = 'no' THEN 1 ELSE 0 END) as m_no,
        SUM(CASE WHEN matches = 'unsure' THEN 1 ELSE 0 END) as m_unsure
    FROM feedback f
    JOIN diagnosis_results dr ON f.diagnosis_result_id = dr.id
    WHERE DATE(dr.created_at) BETWEEN :s AND :e
");
$stmt->execute([':s' => $startDate, ':e' => $endDate]);
$fb = $stmt->fetch();
$fbTotal = (int)$fb['total'];
$fbAvg = $fb['avg_rating'] !== null ? round((float)$fb['avg_rating'], 2) : null;
$fbYes = (int)$fb['m_yes'];
$fbNo = (int)$fb['m_no'];
$fbUnsure = (int)$fb['m_unsure'];
// Akurasi sistem (perspektif pasien): Sesuai / total feedback
$accuracyYes = ($fbYes + $fbNo + $fbUnsure) > 0
    ? round($fbYes / ($fbYes + $fbNo + $fbUnsure) * 100, 1) : 0;
// Precision murni (tanpa unsure): Sesuai / (Sesuai + Tidak)
$precisionPat = ($fbYes + $fbNo) > 0
    ? round($fbYes / ($fbYes + $fbNo) * 100, 1) : 0;

$feedbackData = [
    'total'   => $fbTotal,
    'avg'     => $fbAvg,
    'yes'     => $fbYes,
    'no'      => $fbNo,
    'unsure'  => $fbUnsure,
];

/* ============================================================
   PERBAIKAN 2: Distribusi diagnosis berdasarkan kelompok usia
   ============================================================ */
$ageOrder = [
    'Anak (0-11)'     => 0,
    'Remaja (12-17)'  => 1,
    'Dewasa (18-59)'  => 2,
    'Lansia (60+)'    => 3,
];
$stmt = $db->prepare("
    SELECT 
        CASE 
            WHEN p.age IS NULL THEN 'Tidak Diketahui'
            WHEN p.age < 12 THEN 'Anak (0-11)'
            WHEN p.age BETWEEN 12 AND 17 THEN 'Remaja (12-17)'
            WHEN p.age BETWEEN 18 AND 59 THEN 'Dewasa (18-59)'
            ELSE 'Lansia (60+)'
        END as age_group,
        COUNT(*) as count
    FROM diagnosis_results dr
    JOIN patients p ON dr.patient_id = p.id
    WHERE DATE(dr.created_at) BETWEEN :s AND :e
    GROUP BY age_group
");
$stmt->execute([':s' => $startDate, ':e' => $endDate]);
$ageRaw = $stmt->fetchAll();
$ageData = [];
foreach ($ageRaw as $row) {
    $key = $row['age_group'];
    $ageData[$key] = (int)$row['count'];
}
// Pastikan semua kelompok ada (urutan tetap)
$sortedAge = [];
foreach ($ageOrder as $label => $ord) {
    $sortedAge[] = ['group' => $label, 'count' => $ageData[$label] ?? 0];
}
if (isset($ageData['Tidak Diketahui'])) {
    $sortedAge[] = ['group' => 'Tidak Diketahui', 'count' => $ageData['Tidak Diketahui']];
}
$ageLabels = array_column($sortedAge, 'group');
$ageCounts = array_column($sortedAge, 'count');

/* ============================================================
   PERBAIKAN 3: Performa antrian (waktu tunggu, batal, selesai)
   ============================================================ */
$stmt = $db->prepare("
    SELECT 
        COUNT(*) as total_queue,
        SUM(CASE WHEN status = 'completed' THEN 1 ELSE 0 END) as completed,
        SUM(CASE WHEN status = 'cancelled' THEN 1 ELSE 0 END) as cancelled,
        AVG(TIMESTAMPDIFF(MINUTE, created_at, completed_at)) as avg_wait
    FROM patient_queue
    WHERE DATE(created_at) BETWEEN :s AND :e
");
$stmt->execute([':s' => $startDate, ':e' => $endDate]);
$q = $stmt->fetch();
$queueStats = [
    'total'     => (int)$q['total_queue'],
    'completed' => (int)$q['completed'],
    'cancelled' => (int)$q['cancelled'],
    'avg_wait'  => $q['avg_wait'] !== null ? round((float)$q['avg_wait'], 0) : null,
];

// Data agregat untuk export (JavaScript)
$reportJson = json_encode([
    'period'       => $startDate . ' s/d ' . $endDate,
    'periodLabel'  => $period,
    'diagnoses'    => $periodDiagnoses,
    'patients'     => $periodPatients,
    'accuracy'     => $accuracyYes,
    'precisionPat' => $precisionPat,
    'docAgreement' => $docAgreement,
    'feedback'     => $feedbackData,
    'age'          => $sortedAge,
    'queue'        => $queueStats,
    'diseaseBreakdown' => array_map(function ($r) use ($totalDiag) {
        return [
            'code' => $r['disease_code'],
            'name' => $r['disease_name'],
            'total' => (int)$r['total'],
            'approved' => (int)$r['approved'],
            'rejected' => (int)$r['rejected'],
            'pending' => (int)$r['pending'],
            'pct' => $totalDiag > 0 ? round(($r['total'] / $totalDiag) * 100, 1) : 0,
        ];
    }, $diseaseBreakdown),
]);
?>

<div class="nexus-page-header" style="margin-bottom: 1.5rem;">
    <div class="nexus-page-header-actions">
        <div>
            <h1 class="nexus-page-title">Laporan</h1>
            <div class="nexus-breadcrumb">
                <a href="<?php echo base_url('modules/admin/dashboard.php'); ?>">Dashboard</a>
                <span>/</span>
                <span>Laporan</span>
            </div>
        </div>
    </div>
</div>

<div class="nexus-card" style="margin-bottom: 1.5rem;">
    <div class="nexus-card-body">
        <form method="GET" style="display: flex; flex-wrap: wrap; align-items: end; gap: 0.75rem;">
            <div style="display: flex; gap: 0.25rem;">
                <a href="?period=7d" class="nexus-date-btn <?php echo $period == '7d' ? 'active' : ''; ?>">7 Hari</a>
                <a href="?period=30d" class="nexus-date-btn <?php echo $period == '30d' ? 'active' : ''; ?>">30 Hari</a>
                <a href="?period=month" class="nexus-date-btn <?php echo $period == 'month' ? 'active' : ''; ?>">Bulan Ini</a>
                <a href="?period=year" class="nexus-date-btn <?php echo $period == 'year' ? 'active' : ''; ?>">Tahun Ini</a>
            </div>
            <div style="display: flex; gap: 0.5rem; align-items: center; margin-left: 1rem;">
                <input type="date" name="start_date" value="<?php echo $startDate; ?>" class="nexus-input" style="width: 130px;">
                <span style="font-size: 0.8rem; color: var(--color-base-content); opacity: 0.35;">s/d</span>
                <input type="date" name="end_date" value="<?php echo $endDate; ?>" class="nexus-input" style="width: 130px;">
                <button type="submit" class="nexus-btn nexus-btn-primary nexus-btn-sm"><i class="fas fa-filter"></i> Terapkan</button>
            </div>
        </form>
    </div>
</div>

<div id="reportsContainer">

<!-- KPI Utama -->
<div class="nexus-stat-grid" style="margin-bottom: 2rem;">
    <div class="nexus-stat-card">
        <div class="nexus-stat-header">
            <span class="nexus-stat-label">Diagnosis Periode Ini</span>
            <div class="nexus-stat-icon icon-primary"><i class="fas fa-stethoscope"></i></div>
        </div>
        <div class="nexus-stat-value"><?php echo $periodDiagnoses; ?></div>
        <div>
            <span class="nexus-stat-change <?php echo $diagChange >= 0 ? 'positive' : 'negative'; ?>">
                <?php echo $diagChange >= 0 ? '+' : ''; ?><?php echo $diagChange; ?>%
            </span>
            <span class="nexus-table-meta">vs periode sebelumnya</span>
        </div>
    </div>
    <div class="nexus-stat-card">
        <div class="nexus-stat-header">
            <span class="nexus-stat-label">Pasien Baru</span>
            <div class="nexus-stat-icon icon-secondary"><i class="fas fa-user-plus"></i></div>
        </div>
        <div class="nexus-stat-value"><?php echo $periodPatients; ?></div>
        <div>
            <span class="nexus-stat-change <?php echo $patientChange >= 0 ? 'positive' : 'negative'; ?>">
                <?php echo $patientChange >= 0 ? '+' : ''; ?><?php echo $patientChange; ?>%
            </span>
            <span class="nexus-table-meta">vs periode sebelumnya</span>
        </div>
    </div>
    <div class="nexus-stat-card">
        <div class="nexus-stat-header">
            <span class="nexus-stat-label">Total Diagnosis</span>
            <div class="nexus-stat-icon icon-warning"><i class="fas fa-check-double"></i></div>
        </div>
        <div class="nexus-stat-value"><?php echo $totalDiag; ?></div>
        <span class="nexus-table-meta">Periode yang dipilih</span>
    </div>
    <div class="nexus-stat-card">
        <div class="nexus-stat-header">
            <span class="nexus-stat-label">Kesepakatan Dokter</span>
            <div class="nexus-stat-icon icon-success"><i class="fas fa-user-md"></i></div>
        </div>
        <div class="nexus-stat-value"><?php echo $docAgreement; ?><span style="font-size:1rem;">%</span></div>
        <span class="nexus-table-meta" title="Persentase diagnosis yang disetujui dokter dari total yang sudah diputuskan (approved + rejected)">dari diagnosis diputuskan</span>
    </div>
</div>

<!-- PERBAIKAN 1 & 4: Akurasi & Kepuasan -->
<div class="nexus-stat-grid" style="margin-bottom: 2rem;">
    <div class="nexus-stat-card">
        <div class="nexus-stat-header">
            <span class="nexus-stat-label">Rata-rata Kepuasan</span>
            <div class="nexus-stat-icon icon-warning"><i class="fas fa-star"></i></div>
        </div>
        <div class="nexus-stat-value">
            <?php echo $fbAvg !== null ? $fbAvg : '-'; ?>
            <span style="font-size:1rem; color: var(--color-accent);"><?php echo $fbAvg !== null ? '/5' : ''; ?></span>
        </div>
        <span class="nexus-table-meta"><?php echo $fbTotal; ?> ulasan pasien</span>
    </div>
    <div class="nexus-stat-card">
        <div class="nexus-stat-header">
            <span class="nexus-stat-label" title="Persentase feedback pasien yang menjawab 'Sesuai' dari seluruh feedback">Akurasi Sistem</span>
            <div class="nexus-stat-icon icon-primary"><i class="fas fa-bullseye"></i></div>
        </div>
        <div class="nexus-stat-value"><?php echo $accuracyYes; ?><span style="font-size:1rem;">%</span></div>
        <span class="nexus-table-meta">Sesuai / total feedback</span>
    </div>
    <div class="nexus-stat-card">
        <div class="nexus-stat-header">
            <span class="nexus-stat-label">Precision (tanpa ragu)</span>
            <div class="nexus-stat-icon icon-secondary"><i class="fas fa-crosshairs"></i></div>
        </div>
        <div class="nexus-stat-value"><?php echo $precisionPat; ?><span style="font-size:1rem;">%</span></div>
        <span class="nexus-table-meta" title="Persentase feedback 'Sesuai' dari total feedback yang yakin (Sesuai + Tidak, tidak termasuk Ragu)">dari feedback yakin</span>
    </div>
    <div class="nexus-stat-card">
        <div class="nexus-stat-header">
            <span class="nexus-stat-label">Total Feedback</span>
            <div class="nexus-stat-icon icon-info"><i class="fas fa-comments"></i></div>
        </div>
        <div class="nexus-stat-value"><?php echo $fbTotal; ?></div>
        <span class="nexus-table-meta">Ulasan terkumpul</span>
    </div>
</div>

<div class="nexus-grid-2" style="margin-bottom: 2rem;">
    <div class="nexus-card">
        <div class="nexus-card-header">
            <div class="nexus-card-title"><i class="fas fa-chart-line"></i> Tren Diagnosis</div>
        </div>
        <div class="nexus-card-body">
            <div class="nexus-chart-wrapper">
                <canvas id="trendChart"></canvas>
            </div>
        </div>
    </div>
    <div class="nexus-card">
        <div class="nexus-card-header">
            <div class="nexus-card-title"><i class="fas fa-venus-mars" style="color: var(--color-secondary);"></i> Distribusi Gender</div>
        </div>
        <div class="nexus-card-body">
            <div class="nexus-chart-wrapper" style="display: flex; justify-content: center;">
                <canvas id="genderChart" style="max-width: 280px;"></canvas>
            </div>
        </div>
    </div>
</div>

<div class="nexus-card" style="margin-bottom: 2rem;">
    <div class="nexus-card-header">
        <div class="nexus-card-title"><i class="fas fa-trophy" style="color: var(--color-accent);"></i> Top 5 Penyakit Paling Sering</div>
    </div>
    <div class="nexus-card-body">
        <div class="nexus-chart-wrapper">
            <canvas id="diseaseChart"></canvas>
        </div>
    </div>
</div>

<div class="nexus-grid-2" style="margin-bottom: 2rem;">
    <div class="nexus-card">
        <div class="nexus-card-header">
            <div class="nexus-card-title"><i class="fas fa-check-double" style="color: var(--color-info);"></i> Status Approval</div>
        </div>
        <div class="nexus-card-body">
            <div style="display: flex; flex-direction: column; gap: 0.75rem;">
                <?php foreach ($approvalStats as $stat): ?>
                <?php
                $badge = match($stat['approval_status']) { 'approved' => 'nexus-badge-success', 'rejected' => 'nexus-badge-error', default => 'nexus-badge-warning' };
                $label = match($stat['approval_status']) { 'approved' => 'Disetujui', 'rejected' => 'Ditolak', default => 'Menunggu' };
                $pct = $totalDiag > 0 ? round(($stat['count'] / $totalDiag) * 100) : 0;
                ?>
                <div style="display: flex; align-items: center; justify-content: space-between; padding: 0.75rem 1rem; border-radius: 0.75rem; background: var(--color-base-200);">
                    <span class="nexus-badge <?php echo $badge; ?>"><?php echo $label; ?></span>
                    <div style="text-align: right;">
                        <span style="font-weight: 700; font-size: 1.25rem;"><?php echo $stat['count']; ?></span>
                        <span class="nexus-table-meta" style="margin-left: 0.5rem;"><?php echo $pct; ?>%</span>
                    </div>
                </div>
                <?php endforeach; ?>
                <?php if (empty($approvalStats)): ?>
                <div style="text-align: center; padding: 3rem; color: var(--color-base-content); opacity: 0.3;">
                    <p>Belum ada data</p>
                </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
    <div class="nexus-card">
        <div class="nexus-card-header">
            <div class="nexus-card-title"><i class="fas fa-chart-bar" style="color: var(--color-accent);"></i> Breakdown per Gender</div>
        </div>
        <div class="nexus-card-body">
            <div style="display: flex; flex-direction: column; gap: 0.75rem;">
                <?php foreach ($genderData as $g): ?>
                <?php $pct = $totalDiag > 0 ? round(($g['count'] / $totalDiag) * 100) : 0; ?>
                <div style="display: flex; align-items: center; gap: 1rem;">
                    <div style="width: 80px; font-size: 0.8rem; font-weight: 500; color: var(--color-base-content);"><?php echo $genderLabel($g['gender']); ?></div>
                    <div style="flex: 1; height: 10px; background: var(--color-base-200); border-radius: 999px; overflow: hidden;">
                        <div style="height: 100%; background: linear-gradient(90deg, var(--color-primary), var(--color-secondary)); border-radius: 999px; width: <?php echo $pct; ?>%; transition: width 0.8s ease;"></div>
                    </div>
                    <span style="font-weight: 700; font-size: 0.875rem; min-width: 30px; text-align: right;"><?php echo $g['count']; ?></span>
                </div>
                <?php endforeach; ?>
                <?php if (empty($genderData)): ?>
                <div style="text-align: center; padding: 3rem; color: var(--color-base-content); opacity: 0.3;">
                    <p>Belum ada data</p>
                </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<!-- PERBAIKAN 1 & 2: Feedback & Distribusi Usia -->
<div class="nexus-grid-2" style="margin-bottom: 2rem;">
    <div class="nexus-card">
        <div class="nexus-card-header">
            <div class="nexus-card-title"><i class="fas fa-comments" style="color: var(--color-warning);"></i> Umpan Balik Pasien (Akurasi)</div>
        </div>
        <div class="nexus-card-body">
            <div class="nexus-chart-wrapper" style="display: flex; justify-content: center;">
                <canvas id="feedbackChart" style="max-width: 300px;"></canvas>
            </div>
            <div style="display: flex; justify-content: center; gap: 1.5rem; margin-top: 1rem; font-size: 0.8rem; color: var(--color-base-content);">
                <span><i class="fas fa-circle" style="color:#10b981;"></i> Sesuai: <?php echo $fbYes; ?></span>
                <span><i class="fas fa-circle" style="color:#ef4444;"></i> Tidak: <?php echo $fbNo; ?></span>
                <span><i class="fas fa-circle" style="color:#f59e0b;"></i> Ragu: <?php echo $fbUnsure; ?></span>
            </div>
            <?php if ($fbTotal == 0): ?>
            <div style="text-align: center; padding: 1.5rem; color: var(--color-base-content); opacity: 0.3;">
                <p>Belum ada feedback di periode ini</p>
            </div>
            <?php endif; ?>
        </div>
    </div>
    <div class="nexus-card">
        <div class="nexus-card-header">
            <div class="nexus-card-title"><i class="fas fa-birthday-cake" style="color: var(--color-secondary);"></i> Distribusi Usia Pasien</div>
        </div>
        <div class="nexus-card-body">
            <div class="nexus-chart-wrapper">
                <canvas id="ageChart"></canvas>
            </div>
        </div>
    </div>
</div>

<!-- PERBAIKAN 3: Performa Antrian -->
<div class="nexus-card" style="margin-bottom: 2rem;">
    <div class="nexus-card-header">
        <div class="nexus-card-title"><i class="fas fa-list-ol" style="color: var(--color-info);"></i> Performa Antrian</div>
    </div>
    <div class="nexus-card-body">
        <div class="nexus-stat-grid" style="margin-bottom: 0;">
            <div class="nexus-stat-card">
                <div class="nexus-stat-header">
                    <span class="nexus-stat-label">Total Antrian</span>
                    <div class="nexus-stat-icon icon-primary"><i class="fas fa-ticket-alt"></i></div>
                </div>
                <div class="nexus-stat-value"><?php echo $queueStats['total']; ?></div>
                <span class="nexus-table-meta">Periode ini</span>
            </div>
            <div class="nexus-stat-card">
                <div class="nexus-stat-header">
                    <span class="nexus-stat-label">Selesai Dilayani</span>
                    <div class="nexus-stat-icon icon-success"><i class="fas fa-check-circle"></i></div>
                </div>
                <div class="nexus-stat-value"><?php echo $queueStats['completed']; ?></div>
                <span class="nexus-table-meta">
                    <?php echo $queueStats['total'] > 0 ? round($queueStats['completed'] / $queueStats['total'] * 100) : 0; ?>% dari total
                </span>
            </div>
            <div class="nexus-stat-card">
                <div class="nexus-stat-header">
                    <span class="nexus-stat-label">Dibatalkan</span>
                    <div class="nexus-stat-icon icon-error"><i class="fas fa-times-circle"></i></div>
                </div>
                <div class="nexus-stat-value"><?php echo $queueStats['cancelled']; ?></div>
                <span class="nexus-table-meta">
                    <?php echo $queueStats['total'] > 0 ? round($queueStats['cancelled'] / $queueStats['total'] * 100) : 0; ?>% dari total
                </span>
            </div>
            <div class="nexus-stat-card">
                <div class="nexus-stat-header">
                    <span class="nexus-stat-label">Rata-rata Waktu Tunggu</span>
                    <div class="nexus-stat-icon icon-warning"><i class="fas fa-stopwatch"></i></div>
                </div>
                <div class="nexus-stat-value">
                    <?php echo $queueStats['avg_wait'] !== null ? $queueStats['avg_wait'] : '-'; ?>
                    <span style="font-size:1rem;"><?php echo $queueStats['avg_wait'] !== null ? 'mnt' : ''; ?></span>
                </div>
                <span class="nexus-table-meta">Panggil → Selesai</span>
            </div>
        </div>
    </div>
</div>

<div class="nexus-card">
    <div class="nexus-card-header">
        <div class="nexus-card-title"><i class="fas fa-table"></i> Breakdown per Penyakit</div>
    </div>
    <div class="nexus-table-container" style="padding: 0;">
        <table class="nexus-table" id="reportsTable">
            <thead>
                <tr>
                    <th>Kode</th>
                    <th>Nama Penyakit</th>
                    <th>Total</th>
                    <th>Disetujui</th>
                    <th>Ditolak</th>
                    <th>Menunggu</th>
                    <th>%</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($diseaseBreakdown as $row): ?>
                <tr>
                    <td><span class="nexus-badge nexus-badge-outline font-mono"><?php echo htmlspecialchars($row['disease_code']); ?></span></td>
                    <td class="nexus-table-name"><?php echo htmlspecialchars($row['disease_name']); ?></td>
                    <td style="font-weight: 700;"><?php echo $row['total']; ?></td>
                    <td><span class="nexus-badge nexus-badge-success"><?php echo $row['approved']; ?></span></td>
                    <td><span class="nexus-badge nexus-badge-error"><?php echo $row['rejected']; ?></span></td>
                    <td><span class="nexus-badge nexus-badge-warning"><?php echo $row['pending']; ?></span></td>
                    <td class="nexus-table-meta"><?php echo $totalDiag > 0 ? round(($row['total'] / $totalDiag) * 100, 1) : 0; ?>%</td>
                </tr>
                <?php endforeach; ?>
                <?php if (empty($diseaseBreakdown)): ?>
                <tr>
                    <td colspan="7" style="text-align: center; padding: 3rem; color: var(--color-base-content); opacity: 0.3;">
                        Belum ada data diagnosis di periode ini
                    </td>
                </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

</div><!-- /#reportsContainer -->

<script>
Chart.defaults.font.family = "'Inter', sans-serif";
Chart.defaults.color = '#64748b';

var chartColors = ['#6366f1', '#ec4899', '#f59e0b', '#10b981', '#ef4444'];

var reportData = <?php echo $reportJson; ?>;

var trendCtx = document.getElementById('trendChart');
if (trendCtx) {
    new Chart(trendCtx, {
        type: 'line',
        data: {
            labels: <?php echo json_encode(array_column($trendData, 'date')); ?>,
            datasets: [{
                label: 'Diagnosis',
                data: <?php echo json_encode(array_column($trendData, 'count')); ?>,
                borderColor: '#6366f1',
                backgroundColor: 'rgba(99, 102, 241, 0.1)',
                fill: true,
                tension: 0.4,
                pointRadius: 4,
                pointHoverRadius: 6
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: { legend: { display: false } },
            scales: {
                y: { beginAtZero: true, ticks: { stepSize: 1, precision: 0 } }
            }
        }
    });
}

var genderCtx = document.getElementById('genderChart');
if (genderCtx) {
    new Chart(genderCtx, {
        type: 'doughnut',
        data: {
            labels: <?php echo json_encode($genderLabelsJs); ?>,
            datasets: [{
                data: <?php echo json_encode(array_column($genderData, 'count')); ?>,
                backgroundColor: ['#6366f1', '#ec4899', '#f59e0b'],
                borderWidth: 2,
                borderColor: '#fff'
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            cutout: '65%',
            plugins: { legend: { position: 'bottom' } }
        }
    });
}

var diseaseCtx = document.getElementById('diseaseChart');
if (diseaseCtx) {
    new Chart(diseaseCtx, {
        type: 'bar',
        data: {
            labels: <?php echo json_encode(array_column($topDiseases, 'disease_name')); ?>,
            datasets: [{
                label: 'Jumlah Diagnosis',
                data: <?php echo json_encode(array_column($topDiseases, 'count')); ?>,
                backgroundColor: chartColors,
                borderRadius: 8,
                borderSkipped: false
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            indexAxis: 'y',
            plugins: { legend: { display: false } },
            scales: {
                x: { beginAtZero: true, ticks: { stepSize: 1, precision: 0 } },
                y: { grid: { display: false } }
            }
        }
    });
}

// PERBAIKAN 1: Feedback (Akurasi) doughnut
var feedbackCtx = document.getElementById('feedbackChart');
if (feedbackCtx) {
    new Chart(feedbackCtx, {
        type: 'doughnut',
        data: {
            labels: ['Sesuai', 'Tidak Sesuai', 'Ragu'],
            datasets: [{
                data: [reportData.feedback.yes, reportData.feedback.no, reportData.feedback.unsure],
                backgroundColor: ['#10b981', '#ef4444', '#f59e0b'],
                borderWidth: 2,
                borderColor: '#fff'
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            cutout: '60%',
            plugins: { legend: { position: 'bottom' } }
        }
    });
}

// PERBAIKAN 2: Distribusi Usia pasien (bar)
var ageCtx = document.getElementById('ageChart');
if (ageCtx) {
    new Chart(ageCtx, {
        type: 'bar',
        data: {
            labels: <?php echo json_encode($ageLabels); ?>,
            datasets: [{
                label: 'Jumlah Diagnosis',
                data: <?php echo json_encode($ageCounts); ?>,
                backgroundColor: ['#6366f1', '#ec4899', '#f59e0b', '#10b981', '#94a3b8'],
                borderRadius: 8,
                borderSkipped: false
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: { legend: { display: false } },
            scales: {
                y: { beginAtZero: true, ticks: { stepSize: 1, precision: 0 } },
                x: { grid: { display: false } }
            }
        }
    });
}

</script>

<?php require_once __DIR__ . '/../../../includes/sidebar_end.php'; ?>
<?php  ?>
