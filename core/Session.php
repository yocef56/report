<?php
/**
 * Session Management
 */
class Session {
    public static function start() {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
    }
    
    public static function set($key, $value) {
        self::start();
        $_SESSION[$key] = $value;
    }
    
    public static function get($key, $default = null) {
        self::start();
        return isset($_SESSION[$key]) ? $_SESSION[$key] : $default;
    }
    
    public static function has($key) {
        self::start();
        return isset($_SESSION[$key]);
    }
    
    public static function remove($key) {
        self::start();
        unset($_SESSION[$key]);
    }
    
    public static function destroy() {
        self::start();
        session_destroy();
    }
    
    public static function isLoggedIn() {
        return self::has('user_id');
    }
    
    public static function getUserRole() {
        return self::get('user_role');
    }
    
    public static function requireLogin() {
        if (!self::isLoggedIn()) {
            // Get the base path from the current script location
            $basePath = str_replace($_SERVER['DOCUMENT_ROOT'], '', dirname($_SERVER['SCRIPT_FILENAME']));
            $basePath = str_replace('\\', '/', $basePath);
            if (strpos($basePath, '/views') !== false) {
                header('Location: login.php');
            } else {
                header('Location: views/login.php');
            }
            exit;
        }
    }
    
    public static function requireRole($role) {
        self::requireLogin();
        if (self::getUserRole() !== $role) {
            // Get the base path from the current script location
            $basePath = str_replace($_SERVER['DOCUMENT_ROOT'], '', dirname($_SERVER['SCRIPT_FILENAME']));
            $basePath = str_replace('\\', '/', $basePath);
            if (strpos($basePath, '/views') !== false) {
                header('Location: login.php');
            } else {
                header('Location: views/login.php');
            }
            exit;
        }
    }
}

