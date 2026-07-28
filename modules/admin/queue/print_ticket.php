<?php
require_once __DIR__ . '/../../../includes/header.php';
require_once __DIR__ . '/../../../modules/libraries/Auth.php';

$auth = new Auth();
$auth->requireAdmin();

$db = Database::getInstance()->getConnection();

$id = (int)($_GET['id'] ?? 0);
$stmt = $db->prepare("SELECT q.*, u.full_name as doctor_name FROM patient_queue q LEFT JOIN users u ON q.assigned_doctor_id = u.id WHERE q.id = :id");
$stmt->execute([':id' => $id]);
$item = $stmt->fetch();

if (!$item) {
    die('Antrian tidak ditemukan');
}
$clinic_name = get_setting('clinic_name', 'Klinik Gigi');
$clinic_phone = get_setting('clinic_phone', '');
$clinic_address = get_setting('clinic_address', '');
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Tiket Antrian - <?php echo htmlspecialchars($item['queue_number']); ?></title>
    <link href="<?php echo asset_url('vendor/fonts/inter/inter.css'); ?>" rel="stylesheet">
    <link href="<?php echo asset_url('vendor/tailwind/tailwind.js'); ?>" rel="stylesheet">
    <style>
        body { font-family: 'Inter', sans-serif; }
        @media print {
            body { padding: 0; margin: 0; }
            .no-print { display: none !important; }
            .ticket-container { box-shadow: none !important; border: 2px solid #000 !important; }
        }
    </style>
</head>
<body class="bg-gray-100 min-h-screen flex items-center justify-center p-4">
    <div class="max-w-md w-full">
        <div class="ticket-container bg-white rounded-2xl shadow-2xl border-2 border-gray-800 overflow-hidden">
            <div class="bg-gradient-to-r from-primary to-secondary text-white text-center p-4">
                <h1 class="text-2xl font-bold"><?php echo htmlspecialchars($clinic_name); ?></h1>
                <p class="text-sm opacity-90">Tiket Antrian Pasien</p>
            </div>
            <div class="p-6">
                <div class="text-center mb-6">
                    <div class="text-sm text-gray-500 uppercase tracking-wider mb-1">Nomor Antrian</div>
                    <div class="text-6xl font-extrabold text-primary tracking-tight"><?php echo htmlspecialchars($item['queue_number']); ?></div>
                    <div class="mt-2 text-xs text-gray-400"><?php echo date('d/m/Y H:i'); ?></div>
                </div>
                <div class="border-t border-b border-gray-200 py-4 space-y-2">
                    <div class="flex justify-between"><span class="text-gray-500">Nama</span><span class="font-semibold"><?php echo htmlspecialchars($item['patient_name']); ?></span></div>
                    <div class="flex justify-between"><span class="text-gray-500">Keluhan</span><span class="font-medium text-right max-w-[60%]"><?php echo htmlspecialchars(substr($item['complaint'] ?? '', 0, 40)); ?></span></div>
                    <div class="flex justify-between"><span class="text-gray-500">Dokter</span><span class="font-medium"><?php echo htmlspecialchars($item['doctor_name'] ?? 'Menunggu'); ?></span></div>
                </div>
                <div class="text-center text-xs text-gray-400 mt-4">
                    <?php if ($clinic_phone): ?><span><?php echo htmlspecialchars($clinic_phone); ?></span><?php endif; ?>
                </div>
            </div>
        </div>
        <div class="no-print mt-4 flex gap-2 justify-center">
            <button onclick="window.print()" class="btn btn-primary"><i class="fas fa-print"></i> Cetak</button>
            <a href="index.php" class="btn btn-ghost">Kembali</a>
        </div>
    </div>
</body>
</html>
