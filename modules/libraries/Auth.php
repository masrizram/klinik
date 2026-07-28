<?php
require_once __DIR__ . '/Database.php';
require_once __DIR__ . '/Session.php';

class Auth {
    private $db;
    
    public function __construct() {
        $this->db = Database::getInstance()->getConnection();
    }
    
    public function login($username, $password) {
        // Rate limiting: blokir setelah 5 gagal dalam 15 menit per IP
        $this->enforceLoginRateLimit();

        $stmt = $this->db->prepare("SELECT * FROM users WHERE username = :username AND is_active = 1");
        $stmt->execute([':username' => $username]);
        $user = $stmt->fetch();
        
        if ($user && password_verify($password, $user['password'])) {
            $this->clearLoginFailures();
            session_regenerate_id(true);
            Session::set('user_id', $user['id']);
            Session::set('username', $user['username']);
            Session::set('full_name', $user['full_name']);
            Session::set('role', $user['role']);
            
            // Update last login
            $updateStmt = $this->db->prepare("UPDATE users SET last_login = NOW() WHERE id = :id");
            $updateStmt->execute([':id' => $user['id']]);
            
            $this->logAudit($user['id'], 'login', 'users', $user['id']);
            
            return $user;
        }
        
        $this->recordLoginFailure();
        return false;
    }

    /**
     * Cegah brute-force: maksimal 5 percobaan gagal per IP dalam 15 menit.
     * State disimpan di logs/login_attempts.json (tanpa tabel DB baru).
     */
    private function loginAttemptsFile() {
        return __DIR__ . '/../../logs/login_attempts.json';
    }

    private function getLoginAttempts() {
        $file = $this->loginAttemptsFile();
        if (!file_exists($file)) return [];
        $data = json_decode(file_get_contents($file), true);
        return is_array($data) ? $data : [];
    }

    private function recordLoginFailure() {
        $ip = $_SERVER['REMOTE_ADDR'] ?? 'unknown';
        $data = $this->getLoginAttempts();
        if (!isset($data[$ip])) {
            $data[$ip] = ['count' => 0, 'first' => time(), 'last' => time()];
        }
        $data[$ip]['count']++;
        $data[$ip]['last'] = time();
        if ($data[$ip]['count'] === 1) {
            $data[$ip]['first'] = time();
        }
        file_put_contents($this->loginAttemptsFile(), json_encode($data));
    }

    private function clearLoginFailures() {
        $ip = $_SERVER['REMOTE_ADDR'] ?? 'unknown';
        $data = $this->getLoginAttempts();
        unset($data[$ip]);
        file_put_contents($this->loginAttemptsFile(), json_encode($data));
    }

    private function enforceLoginRateLimit() {
        $ip = $_SERVER['REMOTE_ADDR'] ?? 'unknown';
        $data = $this->getLoginAttempts();
        if (!isset($data[$ip])) return;

        $window = 15 * 60; // 15 menit
        $limit = 5;
        $entry = $data[$ip];

        // Reset window jika sudah lewat
        if (time() - $entry['first'] > $window) {
            unset($data[$ip]);
            file_put_contents($this->loginAttemptsFile(), json_encode($data));
            return;
        }
        if ($entry['count'] >= $limit) {
            $wait = $window - (time() - $entry['first']);
            die('Terlalu banyak percobaan login gagal. Coba lagi dalam ' . ceil($wait / 60) . ' menit.');
        }
    }

    public function logout() {
        $userId = Session::get('user_id');
        if ($userId) {
            $this->logAudit($userId, 'logout', 'users', $userId);
        }
        Session::destroy();
    }
    
    public function requireAuth() {
        if (!Session::isLoggedIn()) {
            header('Location: ' . base_url('modules/auth/login.php'));
            exit;
        }
    }
    
    public function requireAdmin() {
        $this->requireAuth();
        if (!Session::isAdmin()) {
            header('Location: ' . base_url('modules/auth/login.php'));
            exit;
        }
    }
    
    private function logAudit($userId, $action, $table, $recordId) {
        $stmt = $this->db->prepare("
            INSERT INTO audit_log (user_id, action, table_name, record_id, ip_address, user_agent)
            VALUES (:user_id, :action, :table_name, :record_id, :ip_address, :user_agent)
        ");
        
        $stmt->execute([
            ':user_id' => $userId,
            ':action' => $action,
            ':table_name' => $table,
            ':record_id' => $recordId,
            ':ip_address' => $_SERVER['REMOTE_ADDR'] ?? null,
            ':user_agent' => $_SERVER['HTTP_USER_AGENT'] ?? null
        ]);
    }
}
?>