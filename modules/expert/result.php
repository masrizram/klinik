<?php
require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../modules/libraries/ExpertEngine.php';

// Check session BEFORE any output
if (!isset($_SESSION['diagnosis_result'])) {
    header('Location: diagnose.php');
    exit;
}

$pageTitle = 'Hasil Diagnosis';
require_once __DIR__ . '/../../includes/header.php';
require_once __DIR__ . '/../../includes/navbar.php';

$result = $_SESSION['diagnosis_result'];
$primary = $result['primary_diagnosis'];
$differential = $result['differential_diagnosis'];
$matchedRules = $result['matched_rules'];
$selectedSymptoms = $result['selected_symptoms'];
$anamnesisDetected = $result['anamnesis_detected_symptoms'] ?? [];
$patientName = $_SESSION['patient_name'] ?? 'Anonim';
$patientAge = $_SESSION['patient_age'] ?? '-';
$patientMedicalNo = $_SESSION['patient_medical_no'] ?? '';
$patientGender = $_SESSION['patient_gender'] ?? '';
$patientBirthDate = $_SESSION['patient_birth_date'] ?? '';
$patientPhone = $_SESSION['patient_phone'] ?? '';
$patientAddress = $_SESSION['patient_address'] ?? '';
$anamnesis = $_SESSION['anamnesis'] ?? '';

$db = Database::getInstance()->getConnection();
$patientId = null;
if (!empty($patientMedicalNo)) {
    $stmt = $db->prepare("SELECT id FROM patients WHERE medical_record_no = :rm LIMIT 1");
    $stmt->execute([':rm' => $patientMedicalNo]);
    $patient = $stmt->fetch();
    if ($patient) {
        $patientId = $patient['id'];
    }
} elseif ($patientName !== 'Anonim') {
    $stmt = $db->prepare("SELECT id FROM patients WHERE full_name = :name LIMIT 1");
    $stmt->execute([':name' => $patientName]);
    $patient = $stmt->fetch();
    if ($patient) {
        $patientId = $patient['id'];
    }
}

$diseaseId = $primary ? $primary['disease_id'] : null;
$diseaseName = $primary ? $primary['disease_name'] : null;
$selectedSymptomsJson = json_encode($selectedSymptoms);
$matchedRulesJson = json_encode($matchedRules);
$anamnesisDetectedJson = json_encode($anamnesisDetected);

// Save diagnosis to database with duplicate prevention.
// Untuk pasien anonim, kita simpan setiap hasil diagnosis unik per sesi
// (berdasarkan hash kombinasi gejala + penyakit), sehingga statistik klinik
// tidak hilang saat pengguna tidak mengisi nama.
//
// JIKA pasien mengisi nama (bukan Anonim) DAN belum terdaftar sebagai pasien,
// kita BUATKAN record pasien baru + generate No. RM otomatis, lalu kaitkan
// diagnosis ke patient_id tersebut agar muncul di modul Data Pasien.
if (empty($_SESSION['diagnosis_saved']) && !empty($diseaseId)) {
    try {
        // Jika nama diisi dan pasien belum ditemukan, buatkan record pasien + RM otomatis.
        if ($patientId === null && $patientName !== 'Anonim' && $patientName !== '') {
            // Cek sekali lagi berdasarkan nama (case-insensitive) untuk menghindari duplikat.
            $checkName = $db->prepare("SELECT id FROM patients WHERE LOWER(full_name) = LOWER(:name) LIMIT 1");
            $checkName->execute([':name' => $patientName]);
            $found = $checkName->fetch();
            if ($found) {
                $patientId = $found['id'];
            } else {
                // Generate No. RM otomatis: RM-XXX (urutan pasien saat ini + 1)
                $countStmt = $db->query("SELECT COUNT(*) as cnt FROM patients");
                $recordCount = (int)$countStmt->fetch()['cnt'];
                $medicalRecordNo = 'RM-' . str_pad($recordCount + 1, 3, '0', STR_PAD_LEFT);
                // Pastikan RM unik (hindari benturan jika ada penghapusan)
                while (true) {
                    $rmCheck = $db->prepare("SELECT id FROM patients WHERE medical_record_no = :rm LIMIT 1");
                    $rmCheck->execute([':rm' => $medicalRecordNo]);
                    if (!$rmCheck->fetch()) break;
                    $recordCount++;
                    $medicalRecordNo = 'RM-' . str_pad($recordCount + 1, 3, '0', STR_PAD_LEFT);
                }

                $insertPatient = $db->prepare("
                    INSERT INTO patients (medical_record_no, full_name, gender, birth_date, age, phone, address, created_at)
                    VALUES (:rm, :name, :gender, :birth, :age, :phone, :address, NOW())
                ");
                $insertPatient->execute([
                    ':rm' => $medicalRecordNo,
                    ':name' => $patientName,
                    ':gender' => $patientGender !== '' ? $patientGender : null,
                    ':birth' => $patientBirthDate !== '' ? $patientBirthDate : null,
                    ':age' => is_numeric($patientAge) ? (int)$patientAge : null,
                    ':phone' => $patientPhone !== '' ? $patientPhone : null,
                    ':address' => $patientAddress !== '' ? $patientAddress : null,
                ]);
                $patientId = $db->lastInsertId();
                $patientMedicalNo = $medicalRecordNo;
            }
        }

        // Hash unik untuk mencegah simpan ganda pada refresh halaman yang sama.
        $fingerprint = md5($patientName . '|' . $diseaseId . '|' . $selectedSymptomsJson . '|' . $matchedRulesJson);
        $checkStmt = $db->prepare("SELECT id FROM diagnosis_results WHERE session_fingerprint = :fp ORDER BY created_at DESC LIMIT 1");
        $checkStmt->execute([':fp' => $fingerprint]);
        $existing = $checkStmt->fetch();

        if (!$existing) {
            // Cari kolom session_fingerprint; jika tidak ada, abaikan (SELECT di atas tetap aman).
            $hasFp = false;
            try {
                $colStmt = $db->query("SHOW COLUMNS FROM diagnosis_results LIKE 'session_fingerprint'");
                $hasFp = $colStmt->fetch() !== false;
            } catch (Exception $e) {
                $hasFp = false;
            }

            if ($hasFp) {
                $stmt = $db->prepare("
                    INSERT INTO diagnosis_results (patient_id, patient_name, patient_age, patient_gender, patient_birth_date, patient_phone, patient_address, disease_id, disease_name, selected_symptoms, matched_rules, anamnesis, anamnesis_detected_symptoms, approval_status, session_fingerprint)
                    VALUES (:patient_id, :patient_name, :patient_age, :patient_gender, :patient_birth_date, :patient_phone, :patient_address, :disease_id, :disease_name, :selected_symptoms, :matched_rules, :anamnesis, :anamnesis_detected, 'pending', :fp)
                ");
                $stmt->execute([
                    ':patient_id' => $patientId,
                    ':patient_name' => $patientName,
                    ':patient_age' => is_numeric($patientAge) ? (int)$patientAge : null,
                    ':patient_gender' => $patientGender !== '' ? $patientGender : null,
                    ':patient_birth_date' => $patientBirthDate !== '' ? $patientBirthDate : null,
                    ':patient_phone' => $patientPhone !== '' ? $patientPhone : null,
                    ':patient_address' => $patientAddress !== '' ? $patientAddress : null,
                    ':disease_id' => $diseaseId,
                    ':disease_name' => $diseaseName,
                    ':selected_symptoms' => $selectedSymptomsJson,
                    ':matched_rules' => $matchedRulesJson,
                    ':anamnesis' => $anamnesis,
                    ':anamnesis_detected' => $anamnesisDetectedJson,
                    ':fp' => $fingerprint,
                ]);
            } else {
                // Fallback tanpa kolom fingerprint (kompatibel dgn schema lama).
                $stmt = $db->prepare("
                    INSERT INTO diagnosis_results (patient_id, patient_name, patient_age, patient_gender, patient_birth_date, patient_phone, patient_address, disease_id, disease_name, selected_symptoms, matched_rules, anamnesis, anamnesis_detected_symptoms, approval_status)
                    VALUES (:patient_id, :patient_name, :patient_age, :patient_gender, :patient_birth_date, :patient_phone, :patient_address, :disease_id, :disease_name, :selected_symptoms, :matched_rules, :anamnesis, :anamnesis_detected, 'pending')
                ");
                $stmt->execute([
                    ':patient_id' => $patientId,
                    ':patient_name' => $patientName,
                    ':patient_age' => is_numeric($patientAge) ? (int)$patientAge : null,
                    ':patient_gender' => $patientGender !== '' ? $patientGender : null,
                    ':patient_birth_date' => $patientBirthDate !== '' ? $patientBirthDate : null,
                    ':patient_phone' => $patientPhone !== '' ? $patientPhone : null,
                    ':patient_address' => $patientAddress !== '' ? $patientAddress : null,
                    ':disease_id' => $diseaseId,
                    ':disease_name' => $diseaseName,
                    ':selected_symptoms' => $selectedSymptomsJson,
                    ':matched_rules' => $matchedRulesJson,
                    ':anamnesis' => $anamnesis,
                    ':anamnesis_detected' => $anamnesisDetectedJson,
                ]);
            }
            $_SESSION['last_diagnosis_id'] = $db->lastInsertId();
        } else {
            $_SESSION['last_diagnosis_id'] = $existing['id'];
        }
        $_SESSION['diagnosis_saved'] = true;
    } catch (Exception $e) {
        error_log("Failed to save diagnosis: " . $e->getMessage());
        // Don't block the user from seeing results
    }
}

?>

<div class="container mx-auto px-4 py-12">
    <div class="max-w-4xl mx-auto">
        <!-- Progress Steps -->
        <ul class="steps steps-horizontal w-full mb-12">
            <li class="step step-primary font-semibold">Pilih Gejala</li>
            <li class="step step-primary font-semibold">Hasil Diagnosis</li>
        </ul>
        
        <?php if ($primary): ?>
        <div class="max-w-4xl mx-auto animate-fade-in">
            <!-- Primary Diagnosis -->
            <div class="card bg-gradient-to-br from-success/10 via-primary/5 to-secondary/10 shadow-xl mb-8 border-2 border-success/20">
                <div class="card-body text-center">
                    <div class="mb-4">
                        <div class="inline-flex items-center justify-center w-20 h-20 rounded-full bg-success/10">
                            <i class="fas fa-check-circle text-5xl text-success"></i>
                        </div>
                    </div>
                    <h2 class="card-title text-3xl justify-center mb-2">Hasil Diagnosis</h2>
                    <h3 class="text-4xl font-bold bg-gradient-to-r from-primary to-secondary bg-clip-text text-transparent mb-4">
                        <?php echo htmlspecialchars($primary['disease_name']); ?>
                    </h3>
                    
                    <div class="flex flex-wrap items-center justify-center gap-3 mb-4">
                        <span class="badge badge-lg badge-success gap-2">
                            <i class="fas fa-check"></i>
                            <?php echo $primary['match_count']; ?> aturan terpenuhi
                        </span>
                        <span class="badge badge-lg badge-primary gap-2">
                            <i class="fas fa-percentage"></i>
                            <?php echo round($primary['match_percentage']); ?>% kecocokan
                        </span>
                    </div>
                    
                    <div class="w-full max-w-md mx-auto">
                        <div class="flex justify-between text-sm mb-1">
                            <span>Tingkat Kecocokan</span>
                            <span class="font-bold"><?php echo round($primary['match_percentage']); ?>%</span>
                        </div>
                        <div class="h-3 bg-base-200 rounded-full overflow-hidden">
                            <div class="h-full bg-gradient-to-r from-primary to-secondary rounded-full transition-all duration-1000" style="width: <?php echo round($primary['match_percentage']); ?>%"></div>
                        </div>
                    </div>
                </div>
            </div>
            
            <!-- Info Pasien & Gejala -->
            <div class="grid grid-cols-1 md:grid-cols-2 gap-6 mb-8">
                <div class="card bg-base-100 shadow-lg border border-base-200 hover:shadow-xl transition-all">
                    <div class="card-body">
                        <h3 class="card-title">
                            <i class="fas fa-user text-primary"></i> Informasi Pasien
                        </h3>
                        <div class="mt-4 space-y-3">
                            <div class="flex items-center gap-3 p-3 rounded-lg bg-base-50">
                                <i class="fas fa-user text-gray-400 w-5"></i>
                                <div>
                                    <div class="text-xs text-gray-500">Nama</div>
                                    <div class="font-medium"><?php echo htmlspecialchars($patientName); ?></div>
                                </div>
                            </div>
                            <div class="flex items-center gap-3 p-3 rounded-lg bg-base-50">
                                <i class="fas fa-calendar text-gray-400 w-5"></i>
                                <div>
                                    <div class="text-xs text-gray-500">Usia</div>
                                    <div class="font-medium"><?php echo htmlspecialchars($patientAge); ?> tahun</div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                
                <div class="card bg-base-100 shadow-lg border border-base-200 hover:shadow-xl transition-all">
                    <div class="card-body">
                        <h3 class="card-title">
                            <i class="fas fa-notes-medical text-primary"></i> Gejala Dipilih
                        </h3>
                        <div class="mt-4 flex flex-wrap gap-2">
                            <?php foreach ($selectedSymptoms as $symptom): ?>
                                <span class="badge badge-primary badge-lg gap-1">
                                    <i class="fas fa-check text-xs"></i>
                                    <?php echo htmlspecialchars($symptom['name']); ?>
                                </span>
                            <?php endforeach; ?>
                        </div>
                        
                        <?php if (!empty($anamnesisDetected)): ?>
                        <div class="mt-4 pt-4 border-t border-base-200">
                            <h4 class="text-sm font-semibold text-accent mb-2">
                                <i class="fas fa-robot"></i> Gejala Terdeteksi dari Anamnesis:
                            </h4>
                            <div class="flex flex-wrap gap-2">
                                <?php foreach ($anamnesisDetected as $symptom): ?>
                                    <span class="badge badge-accent badge-lg gap-1">
                                        <i class="fas fa-magic text-xs"></i>
                                        <?php echo htmlspecialchars($symptom['name']); ?>
                                    </span>
                                <?php endforeach; ?>
                            </div>
                        </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
            
            <!-- Deskripsi Penyakit -->
            <div class="card bg-base-100 shadow-lg border border-base-200 mb-6">
                <div class="card-body">
                    <h3 class="card-title text-xl">
                        <i class="fas fa-info-circle text-info"></i> Deskripsi Penyakit
                    </h3>
                    <div class="mt-4 p-4 rounded-lg bg-base-50 text-base-content">
                        <p class="leading-relaxed"><?php echo nl2br(htmlspecialchars($primary['description'] ?? 'Deskripsi tidak tersedia')); ?></p>
                    </div>
                </div>
            </div>
            
            <!-- Solusi -->
            <?php if (!empty($primary['solution'])): ?>
            <div class="card bg-base-100 shadow-lg border border-base-200 mb-6">
                <div class="card-body">
                    <h3 class="card-title text-xl">
                        <i class="fas fa-lightbulb text-warning"></i> Solusi & Penanganan
                    </h3>
                    <div class="mt-4 p-4 rounded-lg bg-warning/5 border border-warning/20">
                        <div class="prose dark:prose-invert max-w-none text-base-content">
                            <?php echo nl2br(htmlspecialchars($primary['solution'])); ?>
                        </div>
                    </div>
                </div>
            </div>
            <?php endif; ?>
            
            <!-- Pencegahan -->
            <?php if (!empty($primary['prevention'])): ?>
            <div class="card bg-base-100 shadow-lg border border-base-200 mb-6">
                <div class="card-body">
                    <h3 class="card-title text-xl">
                        <i class="fas fa-shield-alt text-success"></i> Pencegahan
                    </h3>
                    <div class="mt-4 p-4 rounded-lg bg-success/5 border border-success/20">
                        <div class="prose dark:prose-invert max-w-none text-base-content">
                            <?php echo nl2br(htmlspecialchars($primary['prevention'])); ?>
                        </div>
                    </div>
                </div>
            </div>
            <?php endif; ?>
            
            <!-- Aturan yang Terpicu -->
            <div class="card bg-base-100 shadow-lg border border-base-200 mb-6">
                <div class="card-body">
                    <h3 class="card-title text-xl mb-4">
                        <i class="fas fa-code-branch text-accent"></i> Aturan yang Terpenuhi (Forward Chaining)
                    </h3>
                    
                    <div class="space-y-2">
                        <?php foreach ($matchedRules as $index => $rule): ?>
                            <div class="collapse collapse-arrow bg-base-200 border border-base-300">
                                <input type="checkbox" /> 
                                <div class="collapse-title font-medium">
                                    <span class="badge badge-primary mr-2"><?php echo $rule['rule_code']; ?></span>
                                    <?php echo htmlspecialchars($rule['description'] ?? 'Aturan Diagnosa'); ?>
                                </div>
                                <div class="collapse-content">
                                    <div class="mt-3">
                                        <p class="font-semibold mb-2 text-sm">Gejala yang cocok:</p>
                                        <ul class="list-disc list-inside space-y-1">
                                            <?php foreach ($rule['symptoms'] as $symptom): ?>
                                                <li class="text-success flex items-center gap-2">
                                                    <i class="fas fa-check-circle text-xs"></i>
                                                    <?php echo htmlspecialchars($symptom['name']); ?>
                                                </li>
                                            <?php endforeach; ?>
                                        </ul>
                                    </div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            </div>
            
            <!-- Diagnosis Banding (Differential) -->
            <?php if (!empty($differential)): ?>
            <div class="card bg-base-100 shadow-lg border border-base-200 mb-6">
                <div class="card-body">
                    <h3 class="card-title text-xl mb-4">
                        <i class="fas fa-balance-scale text-accent"></i> Diagnosis Banding
                    </h3>
                    
                    <div class="overflow-x-auto">
                        <table class="table table-sm table-zebra">
                            <thead>
                                <tr>
                                    <th>No</th>
                                    <th>Penyakit</th>
                                    <th>Aturan Terpenuhi</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($differential as $index => $diag): ?>
                                <tr>
                                    <td><?php echo $index + 2; ?></td>
                                    <td>
                                        <span class="font-semibold"><?php echo htmlspecialchars($diag['disease_name']); ?></span>
                                        <br />
                                        <small class="text-gray-500"><?php echo substr(htmlspecialchars($diag['description'] ?? ''), 0, 80); ?>...</small>
                                    </td>
                                    <td>
                                        <span class="badge badge-warning"><?php echo $diag['match_count']; ?> aturan</span>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
            <?php endif; ?>
            
            <!-- Action Buttons -->
            <div class="flex flex-wrap gap-4 justify-center mt-8">
                <a href="diagnose.php" class="btn btn-outline btn-lg gap-2">
                    <i class="fas fa-redo"></i> Diagnosis Ulang
                </a>
                <?php if (!empty($_SESSION['last_diagnosis_id'])): ?>
                <a href="print.php?id=<?php echo (int)$_SESSION['last_diagnosis_id']; ?>" class="btn btn-outline btn-lg gap-2">
                    <i class="fas fa-print"></i> Cetak Hasil
                </a>
                <a href="download_pdf.php?id=<?php echo (int)$_SESSION['last_diagnosis_id']; ?>" class="btn btn-outline btn-lg gap-2">
                    <i class="fas fa-file-pdf"></i> Download PDF
                </a>
                <?php endif; ?>
                <a href="feedback.php?diagnosis_id=<?php echo isset($_SESSION['last_diagnosis_id']) ? $_SESSION['last_diagnosis_id'] : 0; ?>&patient_name=<?php echo urlencode($patientName); ?>" class="btn btn-warning btn-lg gap-2">
                    <i class="fas fa-star"></i> Beri Feedback
                </a>
                <a href="<?php echo base_url(''); ?>" class="btn btn-primary btn-lg gap-2">
                    <i class="fas fa-home"></i> Kembali ke Beranda
                </a>
            </div>
            
            <!-- Disclaimer -->
            <div class="alert alert-warning mt-8 border-warning/30">
                <i class="fas fa-exclamation-triangle text-xl"></i>
                <div>
                    <div class="font-bold text-lg">Disclaimer</div>
                    <div class="text-sm mt-1">
                        Hasil diagnosis ini bersifat informatif dan bukan merupakan diagnosis medis resmi. 
                        Konsultasikan dengan dokter gigi untuk diagnosis dan penanganan yang tepat.
                    </div>
                </div>
            </div>
        </div>
        
        <?php else: ?>
        <!-- Tidak ada diagnosis -->
        <div class="max-w-2xl mx-auto text-center animate-fade-in">
            <div class="card bg-warning/5 shadow-xl border-2 border-warning/20">
                <div class="card-body py-16">
                    <div class="inline-flex items-center justify-center w-20 h-20 rounded-full bg-warning/10 mb-6">
                        <i class="fas fa-search text-4xl text-warning"></i>
                    </div>
                    <h2 class="card-title text-2xl justify-center">Diagnosis Tidak Dapat Dipastikan</h2>
                    <p class="mt-4 text-lg text-gray-600 dark:text-gray-400 max-w-md mx-auto">
                        Gejala yang Anda pilih belum cukup untuk menentukan diagnosis yang akurat. 
                        Silakan pilih lebih banyak gejala atau konsultasikan langsung dengan dokter gigi.
                    </p>
                    <div class="card-actions justify-center mt-8">
                        <a href="diagnose.php" class="btn btn-primary btn-lg gap-2">
                            <i class="fas fa-redo"></i> Coba Lagi
                        </a>
                    </div>
                </div>
            </div>
        </div>
        <?php endif; ?>
    </div>
</div>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>
<?php
// Only clear session data after the page has been rendered
// This prevents issues with page refresh
Session::remove('diagnosis_result');
Session::remove('selected_symptoms');
Session::remove('patient_name');
Session::remove('patient_age');
Session::remove('anamnesis');
Session::remove('diagnosis_saved');
// Keep last_diagnosis_id for feedback link
?>