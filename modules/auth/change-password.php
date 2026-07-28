<?php
$pageTitle = 'Ubah Password';
require_once __DIR__ . '/../../modules/libraries/Auth.php';
require_once __DIR__ . '/../../modules/libraries/Session.php';

Session::start();

if (!Session::isLoggedIn()) {
    header('Location: /KPRJ/modules/auth/login.php');
    exit;
}

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $current_password = $_POST['current_password'] ?? '';
    $new_password = $_POST['new_password'] ?? '';
    $confirm_password = $_POST['confirm_password'] ?? '';
    
    $auth = new Auth();
    $db = Database::getInstance()->getConnection();
    
    $stmt = $db->prepare("SELECT * FROM users WHERE id = :id");
    $stmt->execute([':id' => Session::get('user_id')]);
    $user = $stmt->fetch();
    
    if (!$user || !password_verify($current_password, $user['password'])) {
        $error = 'Password saat ini tidak sesuai';
    } elseif (strlen($new_password) < 6) {
        $error = 'Password baru minimal 6 karakter';
    } elseif ($new_password !== $confirm_password) {
        $error = 'Konfirmasi password tidak sesuai';
    } else {
        $hashed = password_hash($new_password, PASSWORD_DEFAULT);
        $stmt = $db->prepare("UPDATE users SET password = :pass, must_change_password = 0 WHERE id = :id");
        $stmt->execute([':pass' => $hashed, ':id' => Session::get('user_id')]);
        
        $success = 'Password berhasil diubah!';
        echo '<script>setTimeout(() => window.location.href = "/KPRJ/modules/admin/dashboard.php", 2000);</script>';
    }
}

require_once __DIR__ . '/../../includes/header.php';
require_once __DIR__ . '/../../includes/navbar.php';
?>

<div class="min-h-screen flex items-center justify-center py-12 px-4 relative overflow-hidden">
    <div class="absolute inset-0 bg-gradient-to-br from-primary/10 via-base-100 to-secondary/10"></div>
    <div class="absolute top-0 left-0 w-full h-full overflow-hidden pointer-events-none">
        <div class="absolute -top-40 -right-40 w-80 h-80 bg-primary/20 rounded-full blur-3xl"></div>
        <div class="absolute top-1/2 -left-40 w-80 h-80 bg-secondary/20 rounded-full blur-3xl"></div>
    </div>
    
    <div class="max-w-md w-full relative z-10 animate-fade-in">
        <div class="text-center mb-8">
            <div class="inline-flex items-center justify-center w-16 h-16 rounded-2xl bg-gradient-to-br from-primary to-secondary shadow-xl mb-4">
                <i class="fas fa-key text-3xl text-white"></i>
            </div>
            <h1 class="text-2xl font-bold">Ubah Password</h1>
            <p class="text-gray-600 dark:text-gray-400">Perbarui password akun Anda</p>
        </div>
        
        <div class="card bg-base-100/90 backdrop-blur shadow-2xl border border-base-200">
            <div class="card-body">
                <?php if ($error): ?>
                    <div class="alert alert-error mb-4 animate-fade-in">
                        <i class="fas fa-exclamation-circle"></i>
                        <span><?php echo $error; ?></span>
                    </div>
                <?php endif; ?>
                
                <?php if ($success): ?>
                    <div class="alert alert-success mb-4 animate-fade-in">
                        <i class="fas fa-check-circle"></i>
                        <span><?php echo $success; ?></span>
                    </div>
                <?php endif; ?>
                
                <form method="POST" class="space-y-4">
                    <div class="form-control">
                        <label class="label"><span class="label-text font-semibold">Password Saat Ini</span></label>
                        <label class="input input-bordered flex items-center gap-2 bg-base-50">
                            <i class="fas fa-lock text-gray-400"></i>
                            <input type="password" name="current_password" class="grow" required />
                        </label>
                    </div>
                    
                    <div class="form-control">
                        <label class="label"><span class="label-text font-semibold">Password Baru</span></label>
                        <label class="input input-bordered flex items-center gap-2 bg-base-50">
                            <i class="fas fa-key text-gray-400"></i>
                            <input type="password" name="new_password" class="grow" required minlength="6" />
                        </label>
                    </div>
                    
                    <div class="form-control">
                        <label class="label"><span class="label-text font-semibold">Konfirmasi Password</span></label>
                        <label class="input input-bordered flex items-center gap-2 bg-base-50">
                            <i class="fas fa-check-double text-gray-400"></i>
                            <input type="password" name="confirm_password" class="grow" required minlength="6" />
                        </label>
                    </div>
                    
                    <button type="submit" class="btn btn-primary w-full gap-2 shadow-lg shadow-primary/30">
                        <i class="fas fa-save"></i> Ubah Password
                    </button>
                </form>
            </div>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>
