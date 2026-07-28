<?php
$pageTitle = 'Beranda';
require_once 'includes/header.php';
require_once 'includes/navbar.php';

// Hitung statistik basis pengetahuan secara dinamis dari database
$statPenyakit = $statGejala = $statRules = 0;
try {
    require_once 'modules/libraries/Database.php';
    $db = Database::getInstance()->getConnection();
    $statPenyakit = (int) $db->query("SELECT COUNT(*) FROM diseases")->fetchColumn();
    $statGejala   = (int) $db->query("SELECT COUNT(*) FROM symptoms")->fetchColumn();
    $statRules    = (int) $db->query("SELECT COUNT(*) FROM rules")->fetchColumn();
} catch (Throwable $e) {
    // fallback aman jika koneksi gagal: tampilkan 0 (bukan angka statis yang bisa salah)
    $statPenyakit = 0; $statGejala = 0; $statRules = 0;
}
?>

<!-- Hero Section -->
<section class="relative overflow-hidden">
    <div class="absolute inset-0 bg-gradient-to-br from-primary/5 via-transparent to-secondary/5"></div>
    <div class="hero min-h-[85vh] relative">
        <div class="hero-content flex-col lg:flex-row-reverse gap-12 lg:gap-16 max-w-7xl mx-auto px-4">
            <div class="text-center lg:text-left max-w-2xl animate-fade-in">
                <div class="inline-flex items-center gap-2 px-4 py-2 rounded-full bg-primary/10 text-primary text-sm font-medium mb-6">
                    <i class="fas fa-sparkles"></i>
                    Sistem Pakar Diagnosa Gigi
                </div>
                <h1 class="text-5xl lg:text-6xl font-extrabold mb-4 leading-tight">
                    <span class="bg-gradient-to-r from-primary via-secondary to-accent bg-clip-text text-transparent">KPRJ Abdullah & Apotek Nabilah</span>
                </h1>
                <p class="text-2xl font-bold text-gray-800 dark:text-gray-200 mb-4">
                    Sistem Pakar Diagnosis Penyakit Gigi & Mulut
                </p>
                <p class="text-lg text-gray-600 dark:text-gray-400 mb-8 leading-relaxed">
                    Dapatkan diagnosis awal untuk masalah gigi dan mulut Anda menggunakan 
                    sistem pakar dengan metode Forward Chaining. Cepat, mudah, dan gratis!
                </p>
                
                <div class="flex flex-wrap gap-4 justify-center lg:justify-start">
                    <a href="<?php echo base_url('modules/expert/diagnose.php'); ?>" class="btn btn-primary btn-lg gap-2 shadow-lg shadow-primary/30 hover:shadow-xl hover:shadow-primary/40 transition-all">
                        <i class="fas fa-stethoscope"></i> Mulai Diagnosis
                    </a>
                    <a href="<?php echo base_url('modules/expert/education.php'); ?>" class="btn btn-outline btn-lg gap-2 hover:shadow-lg transition-all">
                        <i class="fas fa-book-medical"></i> Edukasi
                    </a>
                </div>
                
                <!-- Stats -->
                <div class="stats shadow-2xl mt-10 w-full bg-base-100/80 backdrop-blur border border-base-200">
                    <div class="stat">
                        <div class="stat-figure text-primary">
                            <i class="fas fa-disease text-3xl"></i>
                        </div>
                        <div class="stat-title text-sm font-medium">Penyakit</div>
                        <div class="stat-value text-primary text-2xl"><?= $statPenyakit ?>+</div>
                        <div class="stat-desc">Jenis penyakit gigi</div>
                    </div>
                    <div class="stat">
                        <div class="stat-figure text-secondary">
                            <i class="fas fa-notes-medical text-3xl"></i>
                        </div>
                        <div class="stat-title text-sm font-medium">Gejala</div>
                        <div class="stat-value text-secondary text-2xl"><?= $statGejala ?>+</div>
                        <div class="stat-desc">Gejala terdata</div>
                    </div>
                    <div class="stat">
                        <div class="stat-figure text-accent">
                            <i class="fas fa-code-branch text-3xl"></i>
                        </div>
                        <div class="stat-title text-sm font-medium">Rules</div>
                        <div class="stat-value text-accent text-2xl"><?= $statRules ?>+</div>
                        <div class="stat-desc">Aturan diagnosa</div>
                    </div>
                </div>
            </div>
            
            <!-- Hero Card -->
            <div class="card bg-base-100/90 backdrop-blur shadow-2xl max-w-md w-full border border-base-200 animate-fade-in" style="animation-delay: 0.2s">
                <figure class="px-10 pt-10">
                    <div class="relative">
                        <div class="absolute inset-0 bg-gradient-to-br from-primary/20 to-secondary/20 rounded-full blur-3xl"></div>
                        <i class="fas fa-tooth text-[120px] text-primary relative z-10"></i>
                    </div>
                </figure>
                <div class="card-body items-center text-center">
                    <h2 class="card-title text-2xl">Konsultasi Gratis</h2>
                    <p class="text-gray-600 dark:text-gray-400">Pilih gejala yang Anda alami dan dapatkan hasil diagnosis secara instan</p>
                    <div class="card-actions mt-4 w-full">
                        <a href="<?php echo base_url('modules/expert/diagnose.php'); ?>" class="btn btn-primary btn-block gap-2">
                            <i class="fas fa-stethoscope"></i> Mulai Konsultasi
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- How It Works -->
<section class="py-20 bg-base-200/50">
    <div class="container mx-auto px-4">
        <div class="text-center mb-16">
            <h2 class="text-4xl font-bold mb-4">Bagaimana Cara Kerjanya?</h2>
            <p class="text-gray-600 dark:text-gray-400 max-w-2xl mx-auto">Proses diagnosis yang sederhana dan akurat untuk membantu Anda memahami kondisi kesehatan gigi Anda</p>
        </div>
        
        <div class="grid grid-cols-1 md:grid-cols-3 gap-8 max-w-5xl mx-auto">
            <div class="card bg-base-100 shadow-xl hover:shadow-2xl transition-all duration-300 hover:-translate-y-1 border border-base-200 group">
                <div class="card-body items-center text-center">
                    <div class="w-16 h-16 bg-primary/10 rounded-2xl flex items-center justify-center mb-4 group-hover:bg-primary group-hover:text-primary-content transition-all">
                        <span class="text-3xl font-bold text-primary group-hover:text-primary-content">1</span>
                    </div>
                    <h3 class="card-title text-xl">Pilih Gejala</h3>
                    <p class="text-gray-600 dark:text-gray-400">Pilih gejala yang Anda alami dari daftar yang disediakan</p>
                </div>
            </div>
            
            <div class="card bg-base-100 shadow-xl hover:shadow-2xl transition-all duration-300 hover:-translate-y-1 border border-base-200 group">
                <div class="card-body items-center text-center">
                    <div class="w-16 h-16 bg-secondary/10 rounded-2xl flex items-center justify-center mb-4 group-hover:bg-secondary group-hover:text-secondary-content transition-all">
                        <span class="text-3xl font-bold text-secondary group-hover:text-secondary-content">2</span>
                    </div>
                    <h3 class="card-title text-xl">Analisis Sistem</h3>
                    <p class="text-gray-600 dark:text-gray-400">Sistem menganalisis gejala menggunakan metode Forward Chaining</p>
                </div>
            </div>
            
            <div class="card bg-base-100 shadow-xl hover:shadow-2xl transition-all duration-300 hover:-translate-y-1 border border-base-200 group">
                <div class="card-body items-center text-center">
                    <div class="w-16 h-16 bg-accent/10 rounded-2xl flex items-center justify-center mb-4 group-hover:bg-accent group-hover:text-accent-content transition-all">
                        <span class="text-3xl font-bold text-accent group-hover:text-accent-content">3</span>
                    </div>
                    <h3 class="card-title text-xl">Hasil Diagnosis</h3>
                    <p class="text-gray-600 dark:text-gray-400">Dapatkan hasil diagnosis lengkap dengan solusi dan pencegahan</p>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- Features Section -->
<section class="py-20">
    <div class="container mx-auto px-4">
        <div class="text-center mb-16">
             <h2 class="text-4xl font-bold mb-4">Mengapa Memilih KPRJ Abdullah & Apotek Nabilah?</h2>
            <p class="text-gray-600 dark:text-gray-400 max-w-2xl mx-auto">Teknologi kecerdasan buatan untuk diagnosis penyakit gigi yang akurat dan mudah diakses</p>
        </div>
        
        <div class="grid grid-cols-1 md:grid-cols-3 gap-8 max-w-5xl mx-auto">
            <div class="card bg-base-100 shadow-lg hover:shadow-xl transition-all border border-base-200">
                <div class="card-body">
                    <div class="w-12 h-12 bg-primary/10 rounded-xl flex items-center justify-center mb-4">
                        <i class="fas fa-brain text-2xl text-primary"></i>
                    </div>
                    <h3 class="card-title text-lg">AI Powered</h3>
                    <p class="text-sm text-gray-600 dark:text-gray-400">Menggunakan sistem pakar dengan metode Forward Chaining untuk diagnosis yang akurat</p>
                </div>
            </div>
            
            <div class="card bg-base-100 shadow-lg hover:shadow-xl transition-all border border-base-200">
                <div class="card-body">
                    <div class="w-12 h-12 bg-success/10 rounded-xl flex items-center justify-center mb-4">
                        <i class="fas fa-bolt text-2xl text-success"></i>
                    </div>
                    <h3 class="card-title text-lg">Cepat & Mudah</h3>
                    <p class="text-sm text-gray-600 dark:text-gray-400">Dapatkan hasil diagnosis dalam hitungan detik dengan antarmuka yang sederhana</p>
                </div>
            </div>
            
            <div class="card bg-base-100 shadow-lg hover:shadow-xl transition-all border border-base-200">
                <div class="card-body">
                    <div class="w-12 h-12 bg-accent/10 rounded-xl flex items-center justify-center mb-4">
                        <i class="fas fa-shield-alt text-2xl text-accent"></i>
                    </div>
                    <h3 class="card-title text-lg">Gratis & Privat</h3>
                    <p class="text-sm text-gray-600 dark:text-gray-400">Layanan konsultasi gratis dengan menjamin privasi data pasien Anda</p>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- Call to Action -->
<section class="relative overflow-hidden">
    <div class="absolute inset-0 bg-gradient-to-r from-primary to-secondary"></div>
    <div class="absolute inset-0 bg-[url('data:image/svg+xml,%3Csvg width=\"60\" height=\"60\" viewBox=\"0 0 60 60\" xmlns=\"http://www.w3.org/2000/svg\"%3E%3Cg fill=\"none\" fill-rule=\"evenodd\"%3E%3Cg fill=\"%23ffffff\" fill-opacity=\"0.08\"%3E%3Cpath d=\"M36 34v-4h-2v4h-4v2h4v4h2v-4h4v-2h-4zm0-30V0h-2v4h-4v2h4v4h2V6h4V4h-4zM6 34v-4H4v4H0v2h4v4h2v-4h4v-2H6zM6 4V0H4v4H0v2h4v4h2V6h4V4H6z\"/%3E%3C/g%3E%3C/g%3E%3C/svg%3E')] opacity-20"></div>
    <div class="container mx-auto px-4 py-20 relative z-10">
        <div class="text-center text-white max-w-3xl mx-auto">
            <h2 class="text-4xl font-bold mb-6">Siap Memulai Diagnosis?</h2>
            <p class="text-xl mb-8 opacity-90">Konsultasikan masalah gigi Anda sekarang, gratis dan tanpa perlu daftar!</p>
            <a href="<?php echo base_url('modules/expert/diagnose.php'); ?>" class="btn btn-lg bg-white text-primary hover:bg-gray-100 gap-2 shadow-xl">
                <i class="fas fa-stethoscope"></i> Mulai Diagnosis Sekarang
            </a>
        </div>
    </div>
</section>

<?php require_once 'includes/footer.php'; ?>
