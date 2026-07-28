<?php
require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../modules/libraries/ExpertEngine.php';

$expert = new ExpertEngine();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();

    $selectedSymptoms = $_POST['symptoms'] ?? [];
    $patientName = trim($_POST['patient_name'] ?? '');
    $patientGender = trim($_POST['patient_gender'] ?? '');
    $patientBirthDate = trim($_POST['patient_birth_date'] ?? '');
    $patientPhone = trim($_POST['patient_phone'] ?? '');
    $patientAddress = trim($_POST['patient_address'] ?? '');
    $anamnesis = trim($_POST['anamnesis'] ?? '');

    $patientName = strip_tags($patientName);
    $patientName = substr($patientName, 0, 100);

    // Usia dihitung otomatis dari Tanggal Lahir (field Usia dihapus dari form)
    $patientAge = '';
    if ($patientBirthDate !== '' && strtotime($patientBirthDate) !== false) {
        $dob = new DateTime($patientBirthDate);
        $now = new DateTime();
        $age = $now->diff($dob)->y;
        if ($age >= 0 && $age <= 120) {
            $patientAge = $age;
        }
    }

    // No. Rekam Medis di-generate otomatis di backend (field dihapus dari form)
    $patientMedicalNo = '';

    $anamnesis = strip_tags($anamnesis);
    $anamnesis = substr($anamnesis, 0, 500);

    $validSymptoms = [];
    $allSymptoms = $expert->getAllSymptoms();
    $validSymptomIds = array_column($allSymptoms, 'id');
    foreach ($selectedSymptoms as $symptomId) {
        if (is_numeric($symptomId) && in_array((int)$symptomId, $validSymptomIds)) {
            $validSymptoms[] = (int)$symptomId;
        }
    }

    Session::remove('diagnosis_result');
    Session::remove('selected_symptoms');
    Session::remove('patient_name');
    Session::remove('patient_age');
    Session::remove('patient_medical_no');
    Session::remove('patient_gender');
    Session::remove('patient_birth_date');
    Session::remove('patient_phone');
    Session::remove('patient_address');
    Session::remove('anamnesis');

    // Validasi: Nama Pasien wajib diisi (agar pasien otomatis terdaftar di Data Pasien)
    if ($patientName === '') {
        $error = 'Nama pasien wajib diisi';
    } elseif (count($validSymptoms) >= 2) {
        $result = $expert->diagnose($validSymptoms, $anamnesis);

        $_SESSION['diagnosis_result'] = $result;
        $_SESSION['selected_symptoms'] = $validSymptoms;
        $_SESSION['patient_name'] = $patientName;
        $_SESSION['patient_age'] = $patientAge;
        $_SESSION['patient_medical_no'] = $patientMedicalNo;
        $_SESSION['patient_gender'] = $patientGender;
        $_SESSION['patient_birth_date'] = $patientBirthDate;
        $_SESSION['patient_phone'] = $patientPhone;
        $_SESSION['patient_address'] = $patientAddress;
        $_SESSION['anamnesis'] = $anamnesis;

        header('Location: result.php');
        exit;
    } else {
        $error = 'Pilih minimal 2 gejala untuk diagnosis yang lebih akurat';
    }
}

$pageTitle = 'Diagnosis Penyakit Gigi';
require_once __DIR__ . '/../../includes/header.php';
require_once __DIR__ . '/../../includes/navbar.php';

$symptomsByCategory = $expert->getSymptomsByCategory();
$categoryLabels = [
    'umum' => ['icon' => 'fa-notes-medical', 'color' => 'text-accent', 'label' => 'Gejala Umum'],
    'gigi' => ['icon' => 'fa-tooth', 'color' => 'text-primary', 'label' => 'Gejala Gigi'],
    'gusi' => ['icon' => 'fa-teeth', 'color' => 'text-secondary', 'label' => 'Gejala Gusi'],
    'lidah' => ['icon' => 'fa-language', 'color' => 'text-info', 'label' => 'Gejala Lidah'],
];
$categoryOrder = ['umum', 'gigi', 'gusi', 'lidah'];
?>

<div class="container mx-auto px-4 py-12">
    <div class="max-w-4xl mx-auto">
        <div class="text-center mb-10">
            <h1 class="text-4xl font-bold mb-3">Diagnosis Penyakit Gigi</h1>
            <p class="text-gray-600 dark:text-gray-400 max-w-2xl mx-auto">Pilih gejala yang Anda alami dan sistem akan menganalisis kemungkinan penyakit menggunakan metode Forward Chaining</p>
        </div>
        
        <!-- Progress Steps -->
        <ul class="steps steps-horizontal w-full mb-12">
            <li class="step step-primary font-semibold">Pilih Gejala</li>
            <li class="step">Hasil Diagnosis</li>
        </ul>
        
        <div class="card bg-base-100 shadow-xl border border-base-200">
            <div class="card-body">
                <h2 class="card-title text-2xl mb-6">
                    <i class="fas fa-clipboard-list text-primary"></i>
                    Pilih Gejala yang Anda Alami
                </h2>
                
                <div class="alert alert-info mb-6 border-0 bg-info/10">
                    <i class="fas fa-info-circle"></i>
                    <span class="font-medium">Pilih minimal 2 gejala yang paling sesuai dengan kondisi Anda saat ini untuk hasil yang lebih akurat</span>
                </div>
                
                <?php if (isset($error)): ?>
                    <div class="alert alert-error mb-6 animate-fade-in">
                        <i class="fas fa-exclamation-circle"></i>
                        <span><?php echo $error; ?></span>
                    </div>
                <?php endif; ?>
                
                <form method="POST" id="diagnosisForm" onsubmit="return confirmDiagnosis()">
                    <?php echo csrf_field(); ?>
                    <!-- Data Pasien -->
                    <div class="grid grid-cols-1 md:grid-cols-3 gap-4 mb-6">
                        <div class="form-control">
                            <label class="label">
                                <span class="label-text font-semibold">Nama (Wajib)</span>
                            </label>
                            <label class="input input-bordered flex items-center gap-2">
                                <i class="fas fa-user text-gray-400"></i>
                                <input type="text" name="patient_name" class="grow" placeholder="Nama Anda" required />
                            </label>
                        </div>
                        <div class="form-control">
                            <label class="label">
                                <span class="label-text font-semibold">Jenis Kelamin (Opsional)</span>
                            </label>
                            <select name="patient_gender" class="select select-bordered w-full">
                                <option value="">Tidak diisi</option>
                                <option value="L">Laki-laki</option>
                                <option value="P">Perempuan</option>
                            </select>
                        </div>
                        <div class="form-control">
                            <label class="label">
                                <span class="label-text font-semibold">Tanggal Lahir (Opsional)</span>
                            </label>
                            <label class="input input-bordered flex items-center gap-2">
                                <i class="fas fa-birthday-cake text-gray-400"></i>
                                <input type="date" name="patient_birth_date" class="grow" id="patientBirthDate" />
                            </label>
                            <span class="label-text-alt opacity-60">Usia akan dihitung otomatis</span>
                        </div>
                        <div class="form-control">
                            <label class="label">
                                <span class="label-text font-semibold">No. Telepon (Opsional)</span>
                            </label>
                            <label class="input input-bordered flex items-center gap-2">
                                <i class="fas fa-phone text-gray-400"></i>
                                <input type="text" name="patient_phone" class="grow" placeholder="08xxxxxxxxxx" />
                            </label>
                        </div>
                        <div class="form-control md:col-span-3">
                            <label class="label">
                                <span class="label-text font-semibold">Alamat (Opsional)</span>
                            </label>
                            <textarea name="patient_address" class="textarea textarea-bordered" placeholder="Alamat lengkap"></textarea>
                        </div>
                    </div>
                    
                    <!-- Pencarian Gejala -->
                    <div class="form-control mb-6">
                        <label class="label">
                            <span class="label-text font-semibold">Cari Gejala</span>
                        </label>
                        <label class="input input-bordered flex items-center gap-2">
                            <i class="fas fa-search text-gray-400"></i>
                            <input type="text" class="grow" placeholder="Ketik untuk mencari gejala..." id="symptomSearch" />
                        </label>
                    </div>
                    
                    <!-- Select All / Deselect All -->
                    <div class="flex flex-wrap gap-2 mb-4">
                        <button type="button" id="selectAllBtn" class="btn btn-sm btn-outline btn-primary gap-1">
                            <i class="fas fa-check-double"></i> Pilih Semua
                        </button>
                        <button type="button" id="deselectAllBtn" class="btn btn-sm btn-outline gap-1">
                            <i class="fas fa-times"></i> Hapus Semua
                        </button>
                        <button type="button" id="expandAllBtn" class="btn btn-sm btn-ghost gap-1">
                            <i class="fas fa-chevron-down"></i> Buka Semua
                        </button>
                        <button type="button" id="collapseAllBtn" class="btn btn-sm btn-ghost gap-1">
                            <i class="fas fa-chevron-up"></i> Tutup Semua
                        </button>
                    </div>
                    
                    <!-- Daftar Gejala per Kategori -->
                    <div class="space-y-4 mb-6" id="symptomsContainer">
                        <?php foreach ($categoryOrder as $cat): ?>
                            <?php if (isset($symptomsByCategory[$cat]) && !empty($symptomsByCategory[$cat])): 
                                $catInfo = $categoryLabels[$cat] ?? ['icon' => 'fa-list', 'color' => 'text-primary', 'label' => ucfirst($cat)];
                            ?>
                            <div class="collapse collapse-arrow bg-base-200/50 border border-base-300 rounded-xl">
                                <input type="checkbox" checked /> 
                                <div class="collapse-title font-semibold text-lg flex items-center gap-2">
                                    <i class="fas <?php echo $catInfo['icon']; ?> <?php echo $catInfo['color']; ?>"></i>
                                    <?php echo $catInfo['label']; ?>
                                    <span class="badge badge-sm badge-ghost ml-auto category-count" data-category="<?php echo $cat; ?>">0 dipilih</span>
                                </div>
                                <div class="collapse-content">
                                    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-2 pt-2">
                                        <?php foreach ($symptomsByCategory[$cat] as $symptom): ?>
                                            <label class="card bg-base-100 cursor-pointer hover:bg-primary/5 transition-all symptom-card border-2 border-transparent hover:border-primary/30">
                                                <div class="card-body p-3">
                                                    <div class="flex items-start gap-3">
                                                        <input type="checkbox" 
                                                               name="symptoms[]" 
                                                               value="<?php echo $symptom['id']; ?>" 
                                                               class="checkbox checkbox-primary checkbox-sm symptom-checkbox mt-0.5" />
                                                        <div class="flex-1 min-w-0">
                                                            <div class="font-medium text-sm"><?php echo htmlspecialchars($symptom['symptom_name']); ?></div>
                                                            <div class="text-xs text-gray-500 mt-0.5"><?php echo htmlspecialchars(substr($symptom['description'] ?? '', 0, 50)); ?></div>
                                                        </div>
                                                    </div>
                                                </div>
                                            </label>
                                        <?php endforeach; ?>
                                    </div>
                                </div>
                            </div>
                            <?php endif; ?>
                        <?php endforeach; ?>
                    </div>
                    
                    <!-- Counter -->
                    <div class="flex items-center justify-between p-4 rounded-xl bg-base-200 mb-6">
                        <span class="text-sm font-medium text-gray-600">Gejala dipilih:</span>
                        <span class="text-2xl font-bold text-primary" id="symptomCount">0</span>
                    </div>
                    
                    <!-- Anamnesis -->
                    <div class="form-control mb-6">
                        <label class="label">
                            <span class="label-text font-semibold">Keluhan Tambahan (Opsional)</span>
                        </label>
                        <textarea name="anamnesis" class="textarea textarea-bordered h-24" placeholder="Ceritakan keluhan yang Anda alami... Contoh: Saya merasa ngilu saat minum air dingin, gusi saya bengkak dan berdarah saat menyikat gigi"></textarea>
                    </div>
                    
                    <div class="card-actions justify-end">
                        <button type="submit" class="btn btn-primary btn-lg gap-2" id="submitBtn" disabled>
                            <i class="fas fa-stethoscope"></i> Mulai Diagnosis
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<!-- Confirmation Modal -->
<dialog id="confirmModal" class="modal">
    <div class="modal-box">
        <h3 class="font-bold text-lg mb-4">
            <i class="fas fa-stethoscope text-primary mr-2"></i>
            Konfirmasi Diagnosis
        </h3>
        <p class="mb-4">Anda akan memulai diagnosis dengan <span id="confirmCount" class="font-bold text-primary">0</span> gejala yang dipilih.</p>
        <div id="confirmSymptomList" class="flex flex-wrap gap-1 mb-4 max-h-40 overflow-y-auto"></div>
        <div class="modal-action">
            <button class="btn btn-ghost" onclick="document.getElementById('confirmModal').close()">Batal</button>
            <button class="btn btn-primary" onclick="document.getElementById('diagnosisForm').submit(); this.disabled=true; this.innerHTML='<i class=\'fas fa-spinner fa-spin\'></i> Memproses...'">
                <i class="fas fa-check"></i> Ya, Diagnosis
            </button>
        </div>
    </div>
    <form method="dialog" class="modal-backdrop">
        <button>close</button>
    </form>
</dialog>

<script>
// Search functionality
document.getElementById('symptomSearch').addEventListener('input', function(e) {
    const searchTerm = e.target.value.toLowerCase();
    const cards = document.querySelectorAll('.symptom-card');
    
    cards.forEach(card => {
        const text = card.textContent.toLowerCase();
        card.style.display = text.includes(searchTerm) ? '' : 'none';
    });
    
    // Show/hide category headers based on visible children
    document.querySelectorAll('.collapse').forEach(collapse => {
        const visibleCards = collapse.querySelectorAll('.symptom-card[style*="display: block"], .symptom-card:not([style*="display: none"])');
        const allCards = collapse.querySelectorAll('.symptom-card');
        if (allCards.length > 0 && visibleCards.length === 0) {
            collapse.style.display = 'none';
        } else {
            collapse.style.display = '';
        }
    });
});

// Count checkboxes and update UI
const checkboxes = document.querySelectorAll('.symptom-checkbox');
const countDisplay = document.getElementById('symptomCount');
const submitBtn = document.getElementById('submitBtn');

function updateCount() {
    const checkedCount = document.querySelectorAll('.symptom-checkbox:checked').length;
    countDisplay.textContent = checkedCount;
    submitBtn.disabled = checkedCount < 2;
    
    if (checkedCount >= 2) {
        countDisplay.classList.add('text-success');
        countDisplay.classList.remove('text-primary');
    } else {
        countDisplay.classList.remove('text-success');
        countDisplay.classList.add('text-primary');
    }
    
    // Update category counts
    document.querySelectorAll('.category-count').forEach(el => {
        const category = el.dataset.category;
        const container = el.closest('.collapse');
        const checked = container.querySelectorAll('.symptom-checkbox:checked').length;
        el.textContent = checked + ' dipilih';
    });
}

checkboxes.forEach(checkbox => {
    checkbox.addEventListener('change', updateCount);
});

// Select All / Deselect All
document.getElementById('selectAllBtn').addEventListener('click', function() {
    const visibleCards = document.querySelectorAll('.symptom-card:not([style*="display: none"])');
    visibleCards.forEach(card => {
        const checkbox = card.querySelector('.symptom-checkbox');
        if (checkbox) checkbox.checked = true;
    });
    updateCount();
});

document.getElementById('deselectAllBtn').addEventListener('click', function() {
    checkboxes.forEach(cb => cb.checked = false);
    updateCount();
});

// Expand / Collapse All
document.getElementById('expandAllBtn').addEventListener('click', function() {
    document.querySelectorAll('.collapse input[type="checkbox"]').forEach(cb => cb.checked = true);
});

document.getElementById('collapseAllBtn').addEventListener('click', function() {
    document.querySelectorAll('.collapse input[type="checkbox"]').forEach(cb => cb.checked = false);
});

// Confirmation dialog
function confirmDiagnosis() {
    const checkedCount = document.querySelectorAll('.symptom-checkbox:checked').length;
    if (checkedCount < 2) return false;
    
    document.getElementById('confirmCount').textContent = checkedCount;
    
    const list = document.getElementById('confirmSymptomList');
    list.innerHTML = '';
    document.querySelectorAll('.symptom-checkbox:checked').forEach(cb => {
        const label = cb.closest('.symptom-card');
        const name = label ? label.querySelector('.font-medium').textContent : 'Gejala #' + cb.value;
        const badge = document.createElement('span');
        badge.className = 'badge badge-primary badge-sm gap-1';
        badge.innerHTML = '<i class="fas fa-check text-xs"></i> ' + name.trim();
        list.appendChild(badge);
    });
    
    document.getElementById('confirmModal').showModal();
    return false; // Prevent default form submission
}

// Initial count
updateCount();
</script>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>