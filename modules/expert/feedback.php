<?php
$pageTitle = 'Feedback Diagnosis';
require_once __DIR__ . '/../../includes/header.php';
require_once __DIR__ . '/../../includes/navbar.php';

$diagnosisId = isset($_GET['diagnosis_id']) ? (int)$_GET['diagnosis_id'] : 0;
$patientName = isset($_GET['patient_name']) ? htmlspecialchars($_GET['patient_name']) : '';

$db = Database::getInstance()->getConnection();

// Verify diagnosis exists
if ($diagnosisId > 0) {
    $stmt = $db->prepare("SELECT id, patient_name, disease_name FROM diagnosis_results WHERE id = :id");
    $stmt->execute([':id' => $diagnosisId]);
    $diagnosis = $stmt->fetch();
    if (!$diagnosis) {
        $diagnosisId = 0;
    } else {
        $patientName = htmlspecialchars($diagnosis['patient_name']);
    }
}

// Check if feedback already exists
$existingFeedback = null;
if ($diagnosisId > 0) {
    $stmt = $db->prepare("SELECT * FROM feedback WHERE diagnosis_result_id = :id");
    $stmt->execute([':id' => $diagnosisId]);
    $existingFeedback = $stmt->fetch();
}

// Handle form submission
$success = false;
$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    
    $submittedDiagnosisId = (int)($_POST['diagnosis_id'] ?? 0);
    $rating = (int)($_POST['rating'] ?? 0);
    $matches = $_POST['matches'] ?? 'unsure';
    $comment = trim($_POST['comment'] ?? '');
    $submittedPatientName = trim($_POST['patient_name'] ?? '');
    
    $comment = strip_tags($comment);
    $comment = substr($comment, 0, 1000);
    $submittedPatientName = strip_tags($submittedPatientName);
    $submittedPatientName = substr($submittedPatientName, 0, 100);
    
    if ($rating < 1 || $rating > 5) {
        $error = 'Rating harus antara 1-5';
    } elseif (!in_array($matches, ['yes', 'no', 'unsure'])) {
        $error = 'Pilihan kesesuaian tidak valid';
    } elseif ($submittedDiagnosisId <= 0) {
        $error = 'ID diagnosis tidak valid';
    } else {
        // Check if feedback already exists - update or insert
        $checkStmt = $db->prepare("SELECT id FROM feedback WHERE diagnosis_result_id = :id");
        $checkStmt->execute([':id' => $submittedDiagnosisId]);
        $existing = $checkStmt->fetch();
        
        if ($existing) {
            $stmt = $db->prepare("
                UPDATE feedback SET rating = :rating, matches = :matches, comment = :comment, patient_name = :patient_name
                WHERE diagnosis_result_id = :diagnosis_id
            ");
        } else {
            $stmt = $db->prepare("
                INSERT INTO feedback (diagnosis_result_id, patient_name, rating, matches, comment)
                VALUES (:diagnosis_id, :patient_name, :rating, :matches, :comment)
            ");
        }
        
        $stmt->execute([
            ':diagnosis_id' => $submittedDiagnosisId,
            ':patient_name' => $submittedPatientName,
            ':rating' => $rating,
            ':matches' => $matches,
            ':comment' => $comment,
        ]);
        
        $success = true;
    }
}
?>

<div class="container mx-auto px-4 py-12">
    <div class="max-w-2xl mx-auto">
        <div class="text-center mb-10">
            <h1 class="text-4xl font-bold mb-3">Feedback Diagnosis</h1>
            <p class="text-gray-600 dark:text-gray-400">Bantu kami meningkatkan akurasi diagnosis dengan memberikan feedback Anda</p>
        </div>
        
        <?php if ($success): ?>
        <div class="card bg-base-100 shadow-xl border border-success/20">
            <div class="card-body text-center py-16">
                <div class="inline-flex items-center justify-center w-20 h-20 rounded-full bg-success/10 mb-6">
                    <i class="fas fa-check-circle text-5xl text-success"></i>
                </div>
                <h2 class="card-title text-2xl justify-center mb-4">Terima Kasih!</h2>
                <p class="text-lg text-gray-600 dark:text-gray-400 max-w-md mx-auto mb-8">
                    Feedback Anda telah kami simpan dan akan digunakan untuk meningkatkan kualitas sistem diagnosis.
                </p>
                <div class="flex flex-wrap gap-4 justify-center">
                    <a href="<?php echo base_url('modules/expert/diagnose.php'); ?>" class="btn btn-primary btn-lg gap-2">
                        <i class="fas fa-stethoscope"></i> Diagnosis Baru
                    </a>
                    <a href="<?php echo base_url(''); ?>" class="btn btn-outline btn-lg gap-2">
                        <i class="fas fa-home"></i> Kembali ke Beranda
                    </a>
                </div>
            </div>
        </div>
        <?php elseif ($diagnosisId <= 0 && !$success): ?>
        <div class="card bg-warning/5 shadow-xl border-2 border-warning/20">
            <div class="card-body text-center py-16">
                <div class="inline-flex items-center justify-center w-20 h-20 rounded-full bg-warning/10 mb-6">
                    <i class="fas fa-exclamation-triangle text-4xl text-warning"></i>
                </div>
                <h2 class="card-title text-2xl justify-center">Diagnosis Tidak Ditemukan</h2>
                <p class="mt-4 text-lg text-gray-600 dark:text-gray-400 max-w-md mx-auto">
                    Silakan lakukan diagnosis terlebih dahulu sebelum memberikan feedback.
                </p>
                <div class="card-actions justify-center mt-8">
                    <a href="diagnose.php" class="btn btn-primary btn-lg gap-2">
                        <i class="fas fa-stethoscope"></i> Mulai Diagnosis
                    </a>
                </div>
            </div>
        </div>
        <?php elseif ($existingFeedback && !$success): ?>
        <div class="alert alert-info mb-6">
            <i class="fas fa-info-circle"></i>
            <span>Anda sudah memberikan feedback untuk diagnosis ini. Anda dapat memperbaruinya di bawah ini.</span>
        </div>
        <?php endif; ?>
        
        <?php if (!$success && $diagnosisId > 0): ?>
        <div class="card bg-base-100 shadow-xl border border-base-200">
            <div class="card-body">
                <?php if ($existingFeedback): ?>
                <h2 class="card-title text-2xl mb-6">
                    <i class="fas fa-edit text-warning"></i>
                    Perbarui Feedback
                </h2>
                <?php else: ?>
                <h2 class="card-title text-2xl mb-6">
                    <i class="fas fa-star text-warning"></i>
                    Berikan Feedback
                </h2>
                <?php endif; ?>
                
                <?php if ($error): ?>
                    <div class="alert alert-error mb-6">
                        <i class="fas fa-exclamation-circle"></i>
                        <span><?php echo $error; ?></span>
                    </div>
                <?php endif; ?>
                
                <form method="POST">
                    <?php echo csrf_field(); ?>
                    <input type="hidden" name="diagnosis_id" value="<?php echo $diagnosisId; ?>">
                    <input type="hidden" name="patient_name" value="<?php echo $patientName; ?>">
                    
                    <!-- Patient Info -->
                    <div class="bg-base-200 rounded-lg p-4 mb-6">
                        <div class="flex items-center gap-3">
                            <i class="fas fa-user text-primary text-xl"></i>
                            <div>
                                <div class="text-sm text-gray-500">Pasien</div>
                                <div class="font-semibold"><?php echo $patientName ?: 'Anonim'; ?></div>
                            </div>
                            <?php if (isset($diagnosis)): ?>
                            <div class="ml-auto text-right">
                                <div class="text-sm text-gray-500">Diagnosis</div>
                                <div class="font-semibold text-primary"><?php echo htmlspecialchars($diagnosis['disease_name']); ?></div>
                            </div>
                            <?php endif; ?>
                        </div>
                    </div>
                    
                    <!-- Rating -->
                    <div class="form-control mb-6">
                        <label class="label">
                            <span class="label-text font-semibold">Rating Kepuasan</span>
                        </label>
                        <div class="rating rating-lg rating-half" id="starRating">
                            <input type="radio" name="rating" value="1" class="rating-hidden" <?php echo ($existingFeedback && $existingFeedback['rating'] == 1) ? 'checked' : ''; ?> />
                            <input type="radio" name="rating" value="0.5" class="star mask mask-star-2 mask-half-1 bg-orange-400" disabled />
                            <input type="radio" name="rating" value="1" class="star mask mask-star-2 mask-half-2 bg-orange-400" <?php echo ($existingFeedback && $existingFeedback['rating'] == 1) ? 'checked' : ''; ?> />
                            <input type="radio" name="rating" value="1.5" class="star mask mask-star-2 mask-half-1 bg-orange-400" disabled />
                            <input type="radio" name="rating" value="2" class="star mask mask-star-2 mask-half-2 bg-orange-400" <?php echo ($existingFeedback && $existingFeedback['rating'] == 2) ? 'checked' : ''; ?> />
                            <input type="radio" name="rating" value="2.5" class="star mask mask-star-2 mask-half-1 bg-orange-400" disabled />
                            <input type="radio" name="rating" value="3" class="star mask mask-star-2 mask-half-2 bg-orange-400" <?php echo ($existingFeedback && $existingFeedback['rating'] == 3) ? 'checked' : ''; ?> />
                            <input type="radio" name="rating" value="3.5" class="star mask mask-star-2 mask-half-1 bg-orange-400" disabled />
                            <input type="radio" name="rating" value="4" class="star mask mask-star-2 mask-half-2 bg-orange-400" <?php echo ($existingFeedback && $existingFeedback['rating'] == 4) ? 'checked' : ''; ?> />
                            <input type="radio" name="rating" value="4.5" class="star mask mask-star-2 mask-half-1 bg-orange-400" disabled />
                            <input type="radio" name="rating" value="5" class="star mask mask-star-2 mask-half-2 bg-orange-400" <?php echo ($existingFeedback && $existingFeedback['rating'] == 5) ? 'checked' : ''; ?> />
                        </div>
                        <div class="flex justify-between text-xs text-gray-400 mt-1 px-1">
                            <span>1 - Tidak Puas</span>
                            <span>5 - Sangat Puas</span>
                        </div>
                    </div>
                    
                    <!-- Kesesuaian Diagnosis -->
                    <div class="form-control mb-6">
                        <label class="label">
                            <span class="label-text font-semibold">Apakah diagnosis sesuai dengan kondisi Anda?</span>
                        </label>
                        <div class="flex flex-wrap gap-4 mt-2">
                            <label class="flex items-center gap-2 cursor-pointer">
                                <input type="radio" name="matches" value="yes" class="radio radio-success" <?php echo ($existingFeedback && $existingFeedback['matches'] == 'yes') ? 'checked' : ''; ?> />
                                <span class="font-medium">Ya, sesuai</span>
                            </label>
                            <label class="flex items-center gap-2 cursor-pointer">
                                <input type="radio" name="matches" value="no" class="radio radio-error" <?php echo ($existingFeedback && $existingFeedback['matches'] == 'no') ? 'checked' : ''; ?> />
                                <span class="font-medium">Tidak sesuai</span>
                            </label>
                            <label class="flex items-center gap-2 cursor-pointer">
                                <input type="radio" name="matches" value="unsure" class="radio radio-warning" <?php echo (!$existingFeedback || $existingFeedback['matches'] == 'unsure') ? 'checked' : ''; ?> />
                                <span class="font-medium">Tidak yakin</span>
                            </label>
                        </div>
                    </div>
                    
                    <!-- Comment -->
                    <div class="form-control mb-6">
                        <label class="label">
                            <span class="label-text font-semibold">Komentar / Saran (Opsional)</span>
                        </label>
                        <textarea name="comment" class="textarea textarea-bordered h-32" placeholder="Ceritakan pengalaman Anda dengan diagnosis ini..."><?php echo $existingFeedback ? htmlspecialchars($existingFeedback['comment']) : ''; ?></textarea>
                    </div>
                    
                    <div class="card-actions justify-end">
                        <a href="result.php" class="btn btn-ghost btn-lg gap-2">
                            <i class="fas fa-arrow-left"></i> Kembali
                        </a>
                        <button type="submit" class="btn btn-primary btn-lg gap-2">
                            <i class="fas fa-paper-plane"></i> Kirim Feedback
                        </button>
                    </div>
                </form>
            </div>
        </div>
        <?php endif; ?>
    </div>
</div>

<script>
// Fix for star rating - ensure only whole numbers are submitted
document.addEventListener('DOMContentLoaded', function() {
    const ratingInputs = document.querySelectorAll('input[name="rating"]');
    ratingInputs.forEach(input => {
        input.addEventListener('change', function() {
            // Ensure value is a whole number 1-5
            const val = parseFloat(this.value);
            if (val !== Math.floor(val)) {
                this.value = Math.round(val);
            }
        });
    });
});
</script>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>