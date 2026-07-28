<?php
require_once __DIR__ . '/Database.php';
require_once __DIR__ . '/Session.php';

class Auth {
    private $db;
    
    public function __construct() {
        $this->db = Database::getInstance()->getConnection();
    }
    
    public function login($username, $password) {
        $stmt = $this->db->prepare("SELECT * FROM users WHERE username = :username AND is_active = 1");
        $stmt->execute([':username' => $username]);
        $user = $stmt->fetch();
        
        if ($user && password_verify($password, $user['password'])) {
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
        
        return false;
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