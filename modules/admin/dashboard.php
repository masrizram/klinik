<?php
$pageTitle = 'Dashboard';
$current_page = 'dashboard';
require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../modules/libraries/Auth.php';
require_once __DIR__ . '/../../modules/libraries/Database.php';

$auth = new Auth();
$auth->requireAdmin();

$db = Database::getInstance()->getConnection();

if (!empty($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest' && isset($_GET['search'])) {
    $searchTerm = '%' . $_GET['search'] . '%';
    $results = [];

    $stmt = $db->prepare("SELECT id, full_name as name, 'patient' as type, medical_record_no as extra FROM patients WHERE full_name LIKE :term LIMIT 5");
    $stmt->execute([':term' => $searchTerm]);
    $results = array_merge($results, $stmt->fetchAll());

    $stmt = $db->prepare("SELECT id, patient_name as name, 'diagnosis' as type, disease_name as extra FROM diagnosis_results WHERE patient_name LIKE :term LIMIT 5");
    $stmt->execute([':term' => $searchTerm]);
    $results = array_merge($results, $stmt->fetchAll());

    $stmt = $db->prepare("SELECT id, disease_name as name, 'disease' as type, disease_code as extra FROM diseases WHERE disease_name LIKE :term LIMIT 5");
    $stmt->execute([':term' => $searchTerm]);
    $results = array_merge($results, $stmt->fetchAll());

    if (empty($results)) {
        echo '<div class="p-6 text-center" style="color: var(--color-base-content); opacity: 0.4;"><i class="fas fa-search text-3xl mb-3"></i><p>Tidak ada hasil ditemukan</p></div>';
    } else {
        foreach ($results as $r) {
            $typeLabel = match($r['type']) {
                'patient' => 'Pasien',
                'diagnosis' => 'Diagnosis',
                'disease' => 'Penyakit',
                default => 'Lainnya'
            };
            $url = match($r['type']) {
                'patient' => base_url('modules/admin/patients/index.php?search=') . urlencode($r['name']),
                'diagnosis' => base_url('modules/admin/diagnosis/index.php?search=') . urlencode($r['name']),
                'disease' => base_url('modules/admin/diseases/index.php?search=') . urlencode($r['name']),
                default => '#'
            };
            $icon = match($r['type']) {
                'patient' => 'user',
                'diagnosis' => 'stethoscope',
                'disease' => 'virus',
                default => 'search'
            };
            echo '<a href="' . $url . '" class="flex items-center gap-3 p-3 hover:bg-base-200/50 transition-colors border-b border-base-200 last:border-b-0">';
            echo '<div class="w-10 h-10 rounded-xl bg-base-200 flex items-center justify-center flex-shrink-0">';
            echo '<i class="fas fa-' . $icon . '" style="color: var(--color-primary);"></i>';
            echo '</div>';
            echo '<div class="flex-1 min-w-0">';
            echo '<div class="font-medium text-sm truncate" style="color: var(--color-base-content);">' . htmlspecialchars($r['name']) . '</div>';
            echo '<div class="text-xs" style="color: var(--color-base-content); opacity: 0.4;">' . htmlspecialchars($r['extra'] ?? '') . '</div>';
            echo '</div>';
            echo '<span class="nexus-badge nexus-badge-primary">' . $typeLabel . '</span>';
            echo '</a>';
        }
    }
    exit;
}

require_once __DIR__ . '/../../includes/header.php';
require_once __DIR__ . '/../../includes/sidebar.php';

$dateRange = $_GET['date_range'] ?? '7d';
$startDate = null;
$endDate = null;

switch ($dateRange) {
    case 'today':
        $startDate = date('Y-m-d');
        $endDate = date('Y-m-d');
        break;
    case '7d':
        $startDate = date('Y-m-d', strtotime('-7 days'));
        $endDate = date('Y-m-d');
        break;
    case '30d':
        $startDate = date('Y-m-d', strtotime('-30 days'));
        $endDate = date('Y-m-d');
        break;
    case 'custom':
        $startDate = $_GET['start_date'] ?? date('Y-m-d', strtotime('-7 days'));
        $endDate = $_GET['end_date'] ?? date('Y-m-d');
        break;
    default:
        $startDate = date('Y-m-d', strtotime('-7 days'));
        $endDate = date('Y-m-d');
        $dateRange = '7d';
}

$whereNoDate = "WHERE DATE(dr.created_at) BETWEEN :start_date AND :end_date";

// Statistik
$stmt = $db->prepare("SELECT COUNT(*) as total FROM patients");
$stmt->execute();
$totalPatients = $stmt->fetch()['total'];

// Pasien baru dalam rentang tanggal terpilih
$stmt = $db->prepare("SELECT COUNT(*) as total FROM patients WHERE DATE(created_at) BETWEEN :start_date AND :end_date");
$stmt->execute([':start_date' => $startDate, ':end_date' => $endDate]);
$newPatients = $stmt->fetch()['total'];

$stmt = $db->prepare("SELECT COUNT(*) as total FROM diagnosis_results dr $whereNoDate");
$stmt->execute([':start_date' => $startDate, ':end_date' => $endDate]);
$todayDiagnoses = $stmt->fetch()['total'];

$stmt = $db->prepare("SELECT COUNT(*) as total FROM patient_queue WHERE status = 'waiting'");
$stmt->execute();
$waitingQueue = $stmt->fetch()['total'];

$stmt = $db->prepare("SELECT COUNT(*) as total FROM diagnosis_results dr WHERE dr.approval_status = 'pending' AND DATE(dr.created_at) BETWEEN :start_date AND :end_date");
$stmt->execute([':start_date' => $startDate, ':end_date' => $endDate]);
$pendingApprovals = $stmt->fetch()['total'];

$stmt = $db->query("SELECT COUNT(*) as total FROM diseases WHERE is_active = 1");
$totalDiseases = $stmt->fetch()['total'];

$stmt = $db->query("SELECT COUNT(*) as total FROM symptoms WHERE is_active = 1");
$totalSymptoms = $stmt->fetch()['total'];

$stmt = $db->query("SELECT COUNT(*) as total FROM rules WHERE is_active = 1");
$totalRules = $stmt->fetch()['total'];

// Previous period for comparison
$prevStart = null;
$prevEnd = null;
switch ($dateRange) {
    case 'today':
        $prevStart = date('Y-m-d', strtotime('-1 day'));
        $prevEnd = date('Y-m-d', strtotime('-1 day'));
        break;
    case '7d':
        $prevStart = date('Y-m-d', strtotime('-14 days'));
        $prevEnd = date('Y-m-d', strtotime('-8 days'));
        break;
    case '30d':
        $prevStart = date('Y-m-d', strtotime('-60 days'));
        $prevEnd = date('Y-m-d', strtotime('-31 days'));
        break;
    case 'custom':
        $diff = (strtotime($startDate) - strtotime($endDate)) / 86400;
        $prevStart = date('Y-m-d', strtotime($startDate . ' -1 day'));
        $prevEnd = date('Y-m-d', strtotime($prevStart . ' +' . abs($diff) . ' days'));
        break;
}
$prevParams = [':start_date' => $prevStart, ':end_date' => $prevEnd];

// Pasien baru pada periode sebelumnya (untuk perbandingan)
$stmt = $db->prepare("SELECT COUNT(*) as total FROM patients WHERE DATE(created_at) BETWEEN :start_date AND :end_date");
$stmt->execute($prevParams);
$prevNewPatients = $stmt->fetch()['total'];

$stmt = $db->prepare("SELECT COUNT(*) as total FROM diagnosis_results dr WHERE DATE(dr.created_at) BETWEEN :start_date AND :end_date");
$stmt->execute($prevParams);
$prevDiagnoses = $stmt->fetch()['total'];

$stmt = $db->prepare("SELECT COUNT(*) as total FROM patient_queue WHERE status = 'waiting' AND DATE(created_at) BETWEEN :start_date AND :end_date");
$stmt->execute($prevParams);
$prevWaitingQueue = $stmt->fetch()['total'];

$stmt = $db->prepare("SELECT COUNT(*) as total FROM diagnosis_results dr WHERE dr.approval_status = 'pending' AND DATE(dr.created_at) BETWEEN :start_date AND :end_date");
$stmt->execute($prevParams);
$prevPendingApprovals = $stmt->fetch()['total'];

function calcChange($current, $previous) {
    if ($previous == 0 && $current == 0) return ['percent' => 0, 'type' => 'neutral'];
    if ($previous == 0) return ['percent' => 100, 'type' => 'positive'];
    $change = (($current - $previous) / $previous) * 100;
    $type = $change >= 0 ? 'positive' : 'negative';
    return ['percent' => round(abs($change), 1), 'type' => $type];
}

$diagnosisChange = calcChange($todayDiagnoses, $prevDiagnoses);
$queueChange = calcChange($waitingQueue, $prevWaitingQueue);
$approvalChange = calcChange($pendingApprovals, $prevPendingApprovals);
$patientChange = calcChange($newPatients, $prevNewPatients);

// Diagnosis trend data (last 7 days)
$trendDays = 7;
$stmt = $db->prepare("
    SELECT DATE(created_at) as date, COUNT(*) as count 
    FROM diagnosis_results dr 
    WHERE DATE(created_at) BETWEEN DATE_SUB(CURDATE(), INTERVAL :days DAY) AND CURDATE()
    GROUP BY DATE(created_at) 
    ORDER BY DATE(created_at) ASC
");
$stmt->execute([':days' => $trendDays]);
$trendData = $stmt->fetchAll();

$trendLabels = [];
$trendValues = [];
for ($i = $trendDays - 1; $i >= 0; $i--) {
    $date = date('Y-m-d', strtotime("-$i days"));
    $label = date('d/m', strtotime($date));
    $trendLabels[] = $label;
    $found = false;
    foreach ($trendData as $row) {
        if ($row['date'] == $date) {
            $trendValues[] = (int)$row['count'];
            $found = true;
            break;
        }
    }
    if (!$found) {
        $trendValues[] = 0;
    }
}

// Diagnosis by gender (doughnut)
$stmt = $db->query("
    SELECT p.gender, COUNT(dr.id) as count
    FROM diagnosis_results dr
    JOIN patients p ON dr.patient_id = p.id
    GROUP BY p.gender
");
$genderData = $stmt->fetchAll();

$genderLabels = [];
$genderValues = [];
foreach ($genderData as $row) {
    $genderLabels[] = $row['gender'] == 'L' ? 'Laki-laki' : 'Perempuan';
    $genderValues[] = (int)$row['count'];
}
$genderColors = ['#6366f1', '#ec4899'];

// Top 5 diseases
$stmt = $db->query("
    SELECT d.disease_name, COUNT(dr.id) as count
    FROM diagnosis_results dr
    JOIN diseases d ON dr.disease_id = d.id
    GROUP BY dr.disease_id, d.disease_name
    ORDER BY count DESC
    LIMIT 5
");
$topDiseases = $stmt->fetchAll();

$diseaseLabels = [];
$diseaseValues = [];
foreach ($topDiseases as $row) {
    $diseaseLabels[] = $row['disease_name'];
    $diseaseValues[] = (int)$row['count'];
}

// Demographics - age groups
$stmt = $db->query("
    SELECT 
        CASE 
            WHEN age BETWEEN 0 AND 17 THEN '0-17'
            WHEN age BETWEEN 18 AND 35 THEN '18-35'
            WHEN age BETWEEN 36 AND 55 THEN '36-55'
            WHEN age BETWEEN 56 AND 70 THEN '56-70'
            ELSE '70+' 
        END as age_group,
        COUNT(*) as count
    FROM patients
    WHERE age IS NOT NULL
    GROUP BY age_group
    ORDER BY age_group
");
$ageData = $stmt->fetchAll();

$ageLabels = [];
$ageValues = [];
foreach ($ageData as $row) {
    $ageLabels[] = $row['age_group'] . ' tahun';
    $ageValues[] = (int)$row['count'];
}

// Demographics - gender breakdown
$stmt = $db->query("
    SELECT gender, COUNT(*) as count
    FROM patients
    WHERE gender IS NOT NULL
    GROUP BY gender
");
$demoGenderData = $stmt->fetchAll();

$demoGenderLabels = [];
$demoGenderValues = [];
foreach ($demoGenderData as $row) {
    $demoGenderLabels[] = $row['gender'] == 'L' ? 'Laki-laki' : 'Perempuan';
    $demoGenderValues[] = (int)$row['count'];
}

// Recent diagnoses
$stmt = $db->query("
    SELECT dr.*, d.disease_name 
    FROM diagnosis_results dr 
    LEFT JOIN diseases d ON dr.disease_id = d.id 
    ORDER BY dr.created_at DESC LIMIT 5
");
$recentDiagnoses = $stmt->fetchAll();

$searchQuery = $_GET['search'] ?? '';

$stmt = $db->prepare("SELECT dr.*, d.disease_name FROM diagnosis_results dr LEFT JOIN diseases d ON dr.disease_id = d.id WHERE dr.approval_status = 'pending' ORDER BY dr.created_at DESC LIMIT 5");
$stmt->execute();
$pendingNotifications = $stmt->fetchAll();

$maxDiseaseCount = !empty($diseaseValues) ? max($diseaseValues) : 1;
$diseaseBarColors = ['#6366f1', '#ec4899', '#f59e0b', '#10b981', '#ef4444'];
?>

<!-- Date Range Filter -->
<div class="nexus-date-range nexus-fade-in delay-1" style="margin-bottom: 1.5rem;">
    <a href="?date_range=today<?php echo $searchQuery ? '&search=' . urlencode($searchQuery) : ''; ?>" class="nexus-date-btn <?php echo $dateRange == 'today' ? 'active' : ''; ?>">
        <i class="fas fa-calendar-day mr-1"></i> Hari Ini
    </a>
    <a href="?date_range=7d<?php echo $searchQuery ? '&search=' . urlencode($searchQuery) : ''; ?>" class="nexus-date-btn <?php echo $dateRange == '7d' ? 'active' : ''; ?>">
        <i class="fas fa-calendar-week mr-1"></i> 7 Hari
    </a>
    <a href="?date_range=30d<?php echo $searchQuery ? '&search=' . urlencode($searchQuery) : ''; ?>" class="nexus-date-btn <?php echo $dateRange == '30d' ? 'active' : ''; ?>">
        <i class="fas fa-calendar mr-1"></i> 30 Hari
    </a>
    <a href="?date_range=custom<?php echo $searchQuery ? '&search=' . urlencode($searchQuery) : ''; ?>" class="nexus-date-btn <?php echo $dateRange == 'custom' ? 'active' : ''; ?>">
        <i class="fas fa-calendar-alt mr-1"></i> Kustom
    </a>
    <?php if ($dateRange == 'custom'): ?>
    <form method="GET" class="nexus-date-custom" id="customDateForm">
        <input type="hidden" name="date_range" value="custom">
        <?php if ($searchQuery): ?><input type="hidden" name="search" value="<?php echo htmlspecialchars($searchQuery); ?>"><?php endif; ?>
        <input type="date" name="start_date" value="<?php echo htmlspecialchars($startDate); ?>">
        <span>s/d</span>
        <input type="date" name="end_date" value="<?php echo htmlspecialchars($endDate); ?>">
        <button type="submit" class="nexus-btn nexus-btn-primary nexus-btn-sm"><i class="fas fa-filter"></i></button>
    </form>
    <?php endif; ?>
</div>

<!-- Quick Search -->
<div class="nexus-quick-search nexus-fade-in delay-2" style="margin-bottom: 1.5rem;">
    <i class="fas fa-search"></i>
    <input type="text" id="quickSearch" placeholder="Cari pasien, diagnosis, atau penyakit..." 
           value="<?php echo htmlspecialchars($searchQuery); ?>" autocomplete="off">
    <div id="searchResults" class="nexus-quick-search-results"></div>
</div>

<!-- Quick Actions -->
<div class="nexus-action-grid nexus-fade-in delay-3" style="margin-bottom: 2rem;">
    <a href="<?php echo base_url('modules/expert/diagnose.php'); ?>" class="nexus-action-card" style="background: linear-gradient(135deg, var(--color-primary), #4f46e5); color: #fff;">
        <div class="nexus-action-icon"><i class="fas fa-stethoscope"></i></div>
        <div class="nexus-action-label">Diagnosis Baru</div>
    </a>
    <a href="<?php echo base_url('modules/admin/patients/create.php'); ?>" class="nexus-action-card" style="background: linear-gradient(135deg, var(--color-secondary), #db2777); color: #fff;">
        <div class="nexus-action-icon"><i class="fas fa-user-plus"></i></div>
        <div class="nexus-action-label">Tambah Pasien</div>
    </a>
    <a href="<?php echo base_url('modules/admin/queue/index.php'); ?>" class="nexus-action-card" style="background: linear-gradient(135deg, var(--color-warning), #d97706); color: #fff;">
        <div class="nexus-action-icon"><i class="fas fa-list-ol"></i></div>
        <div class="nexus-action-label">Antrian</div>
    </a>
    <a href="<?php echo base_url('modules/admin/reports/index.php'); ?>" class="nexus-action-card" style="background: linear-gradient(135deg, var(--color-success), #059669); color: #fff;">
        <div class="nexus-action-icon"><i class="fas fa-chart-bar"></i></div>
        <div class="nexus-action-label">Laporan</div>
    </a>
</div>

<!-- Stat Cards -->
<div class="nexus-stat-grid nexus-fade-in delay-4" style="margin-bottom: 2rem;">
    <div class="nexus-stat-card">
        <div class="nexus-stat-header">
            <span class="nexus-stat-label">Pasien Baru</span>
            <div class="nexus-stat-icon icon-primary"><i class="fas fa-user-plus"></i></div>
        </div>
        <div class="nexus-stat-value"><?php echo $newPatients; ?></div>
        <div>
            <span class="nexus-stat-change <?php echo $patientChange['type']; ?>">
                <?php if ($patientChange['type'] == 'positive'): ?><i class="fas fa-arrow-up" style="font-size: 0.6rem;"></i>
                <?php elseif ($patientChange['type'] == 'negative'): ?><i class="fas fa-arrow-down" style="font-size: 0.6rem;"></i>
                <?php else: ?><i class="fas fa-minus" style="font-size: 0.6rem;"></i><?php endif; ?>
                <?php echo $patientChange['percent']; ?>%
            </span>
            <span style="font-size: 0.7rem; color: var(--color-base-content); opacity: 0.35; margin-left: 0.375rem;">vs periode sebelumnya · total <?php echo $totalPatients; ?></span>
        </div>
    </div>
    <div class="nexus-stat-card">
        <div class="nexus-stat-header">
            <span class="nexus-stat-label">Diagnosis</span>
            <div class="nexus-stat-icon icon-success"><i class="fas fa-stethoscope"></i></div>
        </div>
        <div class="nexus-stat-value"><?php echo $todayDiagnoses; ?></div>
        <div>
            <span class="nexus-stat-change <?php echo $diagnosisChange['type']; ?>">
                <?php if ($diagnosisChange['type'] == 'positive'): ?><i class="fas fa-arrow-up" style="font-size: 0.6rem;"></i>
                <?php elseif ($diagnosisChange['type'] == 'negative'): ?><i class="fas fa-arrow-down" style="font-size: 0.6rem;"></i>
                <?php else: ?><i class="fas fa-minus" style="font-size: 0.6rem;"></i><?php endif; ?>
                <?php echo $diagnosisChange['percent']; ?>%
            </span>
            <span style="font-size: 0.7rem; color: var(--color-base-content); opacity: 0.35; margin-left: 0.375rem;">vs periode sebelumnya</span>
        </div>
    </div>
    <div class="nexus-stat-card">
        <div class="nexus-stat-header">
            <span class="nexus-stat-label">Antrian</span>
            <div class="nexus-stat-icon icon-warning"><i class="fas fa-clock"></i></div>
        </div>
        <div class="nexus-stat-value"><?php echo $waitingQueue; ?></div>
        <div>
            <span class="nexus-stat-change <?php echo $queueChange['type']; ?>">
                <?php if ($queueChange['type'] == 'positive'): ?><i class="fas fa-arrow-up" style="font-size: 0.6rem;"></i>
                <?php elseif ($queueChange['type'] == 'negative'): ?><i class="fas fa-arrow-down" style="font-size: 0.6rem;"></i>
                <?php else: ?><i class="fas fa-minus" style="font-size: 0.6rem;"></i><?php endif; ?>
                <?php echo $queueChange['percent']; ?>%
            </span>
            <span style="font-size: 0.7rem; color: var(--color-base-content); opacity: 0.35; margin-left: 0.375rem;">vs periode sebelumnya</span>
        </div>
    </div>
    <div class="nexus-stat-card">
        <div class="nexus-stat-header">
            <span class="nexus-stat-label">Pending Approval</span>
            <div class="nexus-stat-icon icon-error"><i class="fas fa-check-circle"></i></div>
        </div>
        <div class="nexus-stat-value"><?php echo $pendingApprovals; ?></div>
        <div>
            <span class="nexus-stat-change <?php echo $approvalChange['type']; ?>">
                <?php if ($approvalChange['type'] == 'positive'): ?><i class="fas fa-arrow-up" style="font-size: 0.6rem;"></i>
                <?php elseif ($approvalChange['type'] == 'negative'): ?><i class="fas fa-arrow-down" style="font-size: 0.6rem;"></i>
                <?php else: ?><i class="fas fa-minus" style="font-size: 0.6rem;"></i><?php endif; ?>
                <?php echo $approvalChange['percent']; ?>%
            </span>
            <span style="font-size: 0.7rem; color: var(--color-base-content); opacity: 0.35; margin-left: 0.375rem;">vs periode sebelumnya</span>
        </div>
    </div>
</div>

<!-- Charts Row 1 -->
<div class="grid grid-cols-1 lg:grid-cols-2 gap-6 nexus-fade-in delay-5" style="margin-bottom: 2rem;">
    <!-- Diagnosis Trend -->
    <div class="nexus-card">
        <div class="nexus-card-header">
            <div class="nexus-card-title">
                <i class="fas fa-chart-line"></i> Tren Diagnosis
            </div>
            <div style="display: flex; gap: 0.25rem;">
                <button onclick="setTrendRange(7)" id="trend7d" class="nexus-date-btn active" style="font-size: 0.7rem; padding: 0.25rem 0.5rem;">7 Hari</button>
                <button onclick="setTrendRange(30)" id="trend30d" class="nexus-date-btn" style="font-size: 0.7rem; padding: 0.25rem 0.5rem;">30 Hari</button>
            </div>
        </div>
        <div class="nexus-card-body">
            <div class="nexus-chart-wrapper">
                <canvas id="trendChart"></canvas>
            </div>
        </div>
    </div>

    <!-- Diagnosis by Gender -->
    <div class="nexus-card">
        <div class="nexus-card-header">
            <div class="nexus-card-title">
                <i class="fas fa-venus-mars" style="color: var(--color-secondary);"></i> Diagnosis Berdasarkan Gender
            </div>
        </div>
        <div class="nexus-card-body">
            <div class="nexus-chart-wrapper" style="display: flex; justify-content: center;">
                <canvas id="genderChart" style="max-width: 280px;"></canvas>
            </div>
        </div>
    </div>
</div>

<!-- Charts Row 2 -->
<div class="grid grid-cols-1 lg:grid-cols-2 gap-6 nexus-fade-in delay-5" style="margin-bottom: 2rem;">
    <!-- Top 5 Diseases -->
    <div class="nexus-card">
        <div class="nexus-card-header">
            <div class="nexus-card-title">
                <i class="fas fa-virus" style="color: var(--color-accent);"></i> Top 5 Penyakit Terbanyak
            </div>
        </div>
        <div class="nexus-card-body">
            <div class="nexus-disease-list">
                <?php foreach ($topDiseases as $idx => $d): 
                    $pct = $diseaseValues[$idx] / $maxDiseaseCount * 100;
                    $color = $diseaseBarColors[$idx % count($diseaseBarColors)];
                ?>
                <div class="nexus-disease-item">
                    <span class="nexus-disease-name"><?php echo htmlspecialchars($d['disease_name']); ?></span>
                    <div class="nexus-disease-bar">
                        <div class="nexus-disease-bar-fill" style="width: <?php echo $pct; ?>%; background: <?php echo $color; ?>;"></div>
                    </div>
                    <span class="nexus-disease-count"><?php echo $d['count']; ?></span>
                </div>
                <?php endforeach; ?>
                <?php if (empty($topDiseases)): ?>
                <div style="text-align: center; padding: 2rem; color: var(--color-base-content); opacity: 0.3;">
                    <i class="fas fa-inbox" style="font-size: 2rem; margin-bottom: 0.5rem;"></i>
                    <div style="font-size: 0.85rem;">Belum ada data</div>
                </div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <!-- Demographics -->
    <div class="nexus-card">
        <div class="nexus-card-header">
            <div class="nexus-card-title">
                <i class="fas fa-users" style="color: var(--color-info);"></i> Demografi Pasien
            </div>
        </div>
        <div class="nexus-card-body">
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div style="position: relative; height: 200px;">
                    <canvas id="demoGenderChart"></canvas>
                </div>
                <div style="position: relative; height: 200px;">
                    <canvas id="ageChart"></canvas>
                </div>
            </div>
            <div class="nexus-chart-colors">
                <div class="nexus-chart-legend">
                    <span class="nexus-chart-dot" style="background: var(--color-primary);"></span>
                    Laki-laki
                </div>
                <div class="nexus-chart-legend">
                    <span class="nexus-chart-dot" style="background: var(--color-secondary);"></span>
                    Perempuan
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Recent Diagnoses -->
<div class="nexus-card nexus-fade-in delay-5" style="margin-bottom: 2rem;">
    <div class="nexus-card-header">
        <div class="nexus-card-title">
            <i class="fas fa-history"></i> Diagnosis Terbaru
        </div>
        <a href="<?php echo base_url('modules/admin/diagnosis/index.php'); ?>" class="nexus-btn nexus-btn-ghost nexus-btn-sm">
            <span>Lihat Semua</span>
            <i class="fas fa-arrow-right" style="font-size: 0.7rem;"></i>
        </a>
    </div>
    <div class="nexus-card-body-no-padding">
        <div class="nexus-table-container">
            <table class="nexus-table">
                <thead>
                    <tr>
                        <th>Pasien</th>
                        <th>Diagnosis</th>
                        <th>Status</th>
                        <th>Tanggal</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($recentDiagnoses as $diag): ?>
                    <tr>
                        <td>
                            <div class="nexus-table-cell-title">
                                <div class="nexus-table-avatar" style="background: var(--color-primary); color: #fff;">
                                    <?php echo strtoupper(substr($diag['patient_name'] ?: 'A', 0, 1)); ?>
                                </div>
                                <div>
                                    <div class="nexus-table-name"><?php echo htmlspecialchars($diag['patient_name'] ?: 'Anonim'); ?></div>
                                </div>
                            </div>
                        </td>
                        <td><span class="nexus-badge nexus-badge-primary"><?php echo htmlspecialchars($diag['disease_name'] ?? 'N/A'); ?></span></td>
                        <td>
                            <?php
                            $badge = match($diag['approval_status']) {
                                'approved' => 'nexus-badge-success',
                                'rejected' => 'nexus-badge-error',
                                default => 'nexus-badge-warning'
                            };
                            $label = match($diag['approval_status']) {
                                'approved' => 'Disetujui',
                                'rejected' => 'Ditolak',
                                default => 'Menunggu'
                            };
                            ?>
                            <span class="nexus-badge <?php echo $badge; ?>"><?php echo $label; ?></span>
                        </td>
                        <td><span class="nexus-table-meta"><?php echo date('d/m/Y H:i', strtotime($diag['created_at'])); ?></span></td>
                    </tr>
                    <?php endforeach; ?>
                    <?php if (empty($recentDiagnoses)): ?>
                    <tr>
                        <td colspan="4">
                            <div class="nexus-empty">
                                <div class="nexus-empty-icon"><i class="fas fa-inbox"></i></div>
                                <div class="nexus-empty-title">Belum ada data diagnosis</div>
                            </div>
                        </td>
                    </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- Charts JavaScript -->
<script>
const trendLabels = <?php echo json_encode($trendLabels); ?>;
const trendValues = <?php echo json_encode($trendValues); ?>;
const genderLabels = <?php echo json_encode($genderLabels); ?>;
const genderValues = <?php echo json_encode($genderValues); ?>;
const genderColors = <?php echo json_encode($genderColors); ?>;
const demoGenderLabels = <?php echo json_encode($demoGenderLabels); ?>;
const demoGenderValues = <?php echo json_encode($demoGenderValues); ?>;
const ageLabels = <?php echo json_encode($ageLabels); ?>;
const ageValues = <?php echo json_encode($ageValues); ?>;

const chartDefaults = {
    responsive: true,
    maintainAspectRatio: false,
    plugins: {
        legend: {
            labels: {
                color: getComputedStyle(document.documentElement).getPropertyValue('--color-base-content').trim() || '#333',
                font: { family: 'Inter' }
            }
        }
    }
};

// Trend Chart
const trendCtx = document.getElementById('trendChart').getContext('2d');
new Chart(trendCtx, {
    type: 'line',
    data: {
        labels: trendLabels,
        datasets: [{
            label: 'Jumlah Diagnosis',
            data: trendValues,
            borderColor: '#6366f1',
            backgroundColor: 'rgba(99, 102, 241, 0.1)',
            borderWidth: 3,
            fill: true,
            tension: 0.4,
            pointBackgroundColor: '#6366f1',
            pointBorderColor: '#fff',
            pointBorderWidth: 2,
            pointRadius: 4,
            pointHoverRadius: 6
        }]
    },
    options: {
        ...chartDefaults,
        scales: {
            x: { grid: { display: false }, ticks: { color: getComputedStyle(document.documentElement).getPropertyValue('--color-base-content').trim() || '#666', opacity: 0.5 } },
            y: { beginAtZero: true, ticks: { stepSize: 1, color: getComputedStyle(document.documentElement).getPropertyValue('--color-base-content').trim() || '#666' } }
        }
    }
});

// Gender Doughnut
const genderCtx = document.getElementById('genderChart').getContext('2d');
new Chart(genderCtx, {
    type: 'doughnut',
    data: {
        labels: genderLabels,
        datasets: [{
            data: genderValues,
            backgroundColor: genderColors,
            borderWidth: 3,
            borderColor: getComputedStyle(document.documentElement).getPropertyValue('--color-base-100').trim() || '#fff'
        }]
    },
    options: {
        ...chartDefaults,
        cutout: '65%',
        plugins: {
            legend: { position: 'bottom' }
        }
    }
});

// Demo Gender Pie
const demoGenderCtx = document.getElementById('demoGenderChart').getContext('2d');
new Chart(demoGenderCtx, {
    type: 'pie',
    data: {
        labels: demoGenderLabels,
        datasets: [{
            data: demoGenderValues,
            backgroundColor: genderColors,
            borderWidth: 3,
            borderColor: getComputedStyle(document.documentElement).getPropertyValue('--color-base-100').trim() || '#fff'
        }]
    },
    options: {
        ...chartDefaults,
        plugins: {
            legend: { display: false }
        }
    }
});

// Age Bar Chart
const ageCtx = document.getElementById('ageChart').getContext('2d');
new Chart(ageCtx, {
    type: 'bar',
    data: {
        labels: ageLabels,
        datasets: [{
            label: 'Jumlah Pasien',
            data: ageValues,
            backgroundColor: '#ec4899',
            borderRadius: 8,
            borderSkipped: false,
            barThickness: 24
        }]
    },
    options: {
        ...chartDefaults,
        indexAxis: 'y',
        scales: {
            x: { beginAtZero: true, ticks: { stepSize: 1, color: getComputedStyle(document.documentElement).getPropertyValue('--color-base-content').trim() || '#666' } },
            y: { grid: { display: false }, ticks: { color: getComputedStyle(document.documentElement).getPropertyValue('--color-base-content').trim() || '#666' } }
        },
        plugins: {
            legend: { display: false }
        }
    }
});

function setTrendRange(days) {
    document.getElementById('trend7d').className = days === 7 ? 'nexus-date-btn active' : 'nexus-date-btn';
    document.getElementById('trend30d').className = days === 30 ? 'nexus-date-btn active' : 'nexus-date-btn';
}
</script>

<!-- Search JavaScript -->
<script>
const searchInput = document.getElementById('quickSearch');
const searchResults = document.getElementById('searchResults');

searchInput.addEventListener('input', function() {
    const query = this.value.trim();
    if (query.length < 2) {
        searchResults.style.display = 'none';
        return;
    }

    fetch('<?php echo base_url('modules/admin/dashboard.php?search='); ?>' + encodeURIComponent(query), {
        headers: { 'X-Requested-With': 'XMLHttpRequest' }
    })
    .then(function(r) { return r.text(); })
    .then(function(html) {
        searchResults.innerHTML = html;
        searchResults.style.display = 'block';
    })
    .catch(function() { searchResults.style.display = 'none'; });
});

searchInput.addEventListener('blur', function() {
    setTimeout(function() { searchResults.style.display = 'none'; }, 200);
});

searchInput.addEventListener('focus', function() {
    if (this.value.trim().length >= 2) {
        searchResults.style.display = 'block';
    }
});

document.addEventListener('click', function(e) {
    if (!e.target.closest('.nexus-quick-search')) {
        searchResults.style.display = 'none';
    }
});
</script>

<?php require_once __DIR__ . '/../../includes/sidebar_end.php'; ?>
<?php  ?>
