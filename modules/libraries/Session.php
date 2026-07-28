<?php
class Session {
    public static function start() {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
    }
    
    public static function set($key, $value) {
        $_SESSION[$key] = $value;
    }
    
    public static function get($key, $default = null) {
        return $_SESSION[$key] ?? $default;
    }
    
    public static function has($key) {
        return isset($_SESSION[$key]);
    }
    
    public static function remove($key) {
        unset($_SESSION[$key]);
    }
    
    public static function destroy() {
        session_destroy();
        $_SESSION = [];
    }
    
    public static function isLoggedIn() {
        return self::has('user_id');
    }
    
    public static function isAdmin() {
        return in_array(self::get('role'), ['superadmin', 'admin', 'doctor']);
    }
    
    public static function getUser() {
        return [
            'id' => self::get('user_id'),
            'username' => self::get('username'),
            'full_name' => self::get('full_name'),
            'role' => self::get('role')
        ];
    }
}
?>