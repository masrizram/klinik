<?php
$pageTitle = 'Login';
require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../modules/libraries/Auth.php';
require_once __DIR__ . '/../../modules/libraries/Session.php';

Session::start();

if (Session::isLoggedIn()) {
    header('Location: ' . base_url('modules/admin/dashboard.php'));
    exit;
}

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $auth = new Auth();
    $username = $_POST['username'] ?? '';
    $password = $_POST['password'] ?? '';
    
    $user = $auth->login($username, $password);
    
    if ($user) {
        if ($user['must_change_password']) {
            header('Location: change-password.php');
        } else {
            header('Location: ' . base_url('modules/admin/dashboard.php'));
        }
        exit;
    } else {
        $error = 'Username atau password salah!';
    }
}

require_once __DIR__ . '/../../includes/header.php';
?>

<div class="min-h-screen flex items-center justify-center py-12 px-4 relative overflow-hidden">
    <div class="absolute inset-0 bg-gradient-to-br from-primary/10 via-base-100 to-secondary/10"></div>
    <div class="absolute top-0 left-0 w-full h-full overflow-hidden pointer-events-none">
        <div class="absolute -top-40 -right-40 w-80 h-80 bg-primary/20 rounded-full blur-3xl"></div>
        <div class="absolute top-1/2 -left-40 w-80 h-80 bg-secondary/20 rounded-full blur-3xl"></div>
        <div class="absolute -bottom-40 right-1/4 w-80 h-80 bg-accent/20 rounded-full blur-3xl"></div>
    </div>
    
    <div class="max-w-md w-full relative z-10 animate-fade-in">
        <div class="text-center mb-8">
            <div class="inline-flex items-center justify-center w-20 h-20 rounded-2xl bg-gradient-to-br from-primary to-secondary shadow-2xl mb-4">
                <i class="fas fa-tooth text-4xl text-white"></i>
            </div>
            <h1 class="text-3xl font-bold">KPRJ Abdullah & Apotek Nabilah</h1>
            <p class="text-gray-600 dark:text-gray-400">Silakan login untuk melanjutkan</p>
        </div>
        
        <div class="card bg-base-100/90 backdrop-blur shadow-2xl border border-base-200">
            <div class="card-body">
                <?php if ($error): ?>
                    <div class="alert alert-error mb-4 animate-fade-in">
                        <i class="fas fa-exclamation-circle"></i>
                        <span><?php echo $error; ?></span>
                    </div>
                <?php endif; ?>
                
                <form method="POST" class="space-y-4">
                    <div class="form-control">
                        <label class="label"><span class="label-text font-semibold">Username</span></label>
                        <label class="input input-bordered flex items-center gap-2 bg-base-50">
                            <i class="fas fa-user text-gray-400"></i>
                            <input type="text" name="username" class="grow" placeholder="Masukkan username" required autofocus />
                        </label>
                    </div>
                    
                    <div class="form-control">
                        <label class="label"><span class="label-text font-semibold">Password</span></label>
                        <label class="input input-bordered flex items-center gap-2 bg-base-50">
                            <i class="fas fa-lock text-gray-400"></i>
                            <input type="password" name="password" class="grow" placeholder="Masukkan password" required />
                        </label>
                    </div>
                    
                    <button type="submit" class="btn btn-primary w-full gap-2 shadow-lg shadow-primary/30">
                        <i class="fas fa-sign-in-alt"></i> Login
                    </button>
                </form>
            </div>
        </div>
        
        <div class="text-center mt-6">
            <a href="<?php echo base_url(''); ?>" class="btn btn-ghost btn-sm gap-2">
                <i class="fas fa-arrow-left"></i> Kembali ke Beranda
            </a>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>
