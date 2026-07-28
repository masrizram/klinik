<?php
$pageTitle = 'Edukasi Penyakit Gigi';
require_once __DIR__ . '/../../includes/header.php';
require_once __DIR__ . '/../../includes/navbar.php';
require_once __DIR__ . '/../../modules/libraries/ExpertEngine.php';

$expert = new ExpertEngine();
$diseases = $expert->getAllDiseases();
?>

<div class="container mx-auto px-4 py-12">
    <div class="text-center mb-16">
        <div class="inline-flex items-center gap-2 px-4 py-2 rounded-full bg-primary/10 text-primary text-sm font-medium mb-4">
            <i class="fas fa-book-medical"></i>
            Edukasi Kesehatan
        </div>
        <h1 class="text-4xl lg:text-5xl font-bold mb-4">
            <span class="bg-gradient-to-r from-primary to-secondary bg-clip-text text-transparent">Edukasi Penyakit Gigi & Mulut</span>
        </h1>
        <p class="text-xl text-gray-600 dark:text-gray-400 max-w-3xl mx-auto leading-relaxed">
            Kenali berbagai penyakit gigi dan mulut, gejala, serta cara penanganannya untuk menjaga kesehatan mulut Anda
        </p>
    </div>
    
    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6 max-w-7xl mx-auto">
        <?php foreach ($diseases as $disease): ?>
            <div class="card bg-base-100 shadow-lg hover:shadow-2xl transition-all duration-300 border border-base-200 hover:-translate-y-1 group">
                <figure class="px-6 pt-6 relative">
                    <?php if ($disease['image']): ?>
                        <img src="/uploads/disease_images/<?php echo $disease['image']; ?>" 
                             alt="<?php echo htmlspecialchars($disease['disease_name']); ?>" 
                             class="rounded-xl h-48 w-full object-cover" />
                    <?php else: ?>
                        <div class="bg-gradient-to-br from-primary/10 to-secondary/10 rounded-xl h-48 w-full flex items-center justify-center border border-primary/10">
                            <i class="fas fa-tooth text-6xl text-primary/20 group-hover:text-primary/40 transition-colors"></i>
                        </div>
                    <?php endif; ?>
                    <div class="absolute top-8 right-8">
                        <span class="badge badge-outline backdrop-blur bg-white/80 dark:bg-base-100/80"><?php echo htmlspecialchars($disease['disease_code']); ?></span>
                    </div>
                </figure>
                <div class="card-body">
                    <h2 class="card-title text-lg"><?php echo htmlspecialchars($disease['disease_name']); ?></h2>
                    <p class="text-sm text-gray-600 dark:text-gray-400 line-clamp-2"><?php echo htmlspecialchars(substr($disease['description'] ?? '', 0, 120)); ?>...</p>
                    
                    <div class="collapse collapse-arrow mt-3 bg-base-50 border border-base-200">
                        <input type="checkbox" /> 
                        <div class="collapse-title font-medium text-primary text-sm">
                            Baca Selengkapnya
                        </div>
                        <div class="collapse-content">
                            <div class="space-y-3 pt-2">
                                <div>
                                    <h4 class="font-semibold text-info text-sm"><i class="fas fa-info-circle"></i> Deskripsi</h4>
                                    <p class="text-sm mt-1"><?php echo nl2br(htmlspecialchars($disease['description'] ?? '-')); ?></p>
                                </div>
                                <?php if (!empty($disease['solution'])): ?>
                                <div>
                                    <h4 class="font-semibold text-warning text-sm"><i class="fas fa-lightbulb"></i> Solusi</h4>
                                    <p class="text-sm mt-1"><?php echo nl2br(htmlspecialchars($disease['solution'])); ?></p>
                                </div>
                                <?php endif; ?>
                                <?php if (!empty($disease['prevention'])): ?>
                                <div>
                                    <h4 class="font-semibold text-success text-sm"><i class="fas fa-shield-alt"></i> Pencegahan</h4>
                                    <p class="text-sm mt-1"><?php echo nl2br(htmlspecialchars($disease['prevention'])); ?></p>
                                </div>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        <?php endforeach; ?>
    </div>
    
    <?php if (empty($diseases)): ?>
    <div class="text-center py-20">
        <div class="inline-flex items-center justify-center w-20 h-20 rounded-full bg-base-200 mb-4">
            <i class="fas fa-book-medical text-4xl text-gray-400"></i>
        </div>
        <h3 class="text-xl font-semibold text-gray-600">Belum ada data penyakit</h3>
        <p class="text-gray-500 mt-2">Data edukasi akan segera tersedia</p>
    </div>
    <?php endif; ?>
</div>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>
