<?php
/**
 * Authentication Controller
 */
require_once __DIR__ . '/../models/User.php';
require_once __DIR__ . '/../core/Session.php';

class AuthController {
    private $userModel;
    
    public function __construct() {
        $this->userModel = new User();
    }
    
    /**
     * Handle login
     */
    public function login($username, $password, $role) {
        $user = $this->userModel->authenticate($username, $password);
        
        if ($user && $user['role'] === $role) {
            Session::start();
            Session::set('user_id', $user['id']);
            Session::set('user_username', $user['username']);
            Session::set('user_full_name', $user['full_name']);
            Session::set('user_role', $user['role']);
            Session::set('user_email', $user['email']);
            
            return [
                'success' => true,
                'message' => 'Login successful',
                'user' => $user
            ];
        }
        
        return [
            'success' => false,
            'message' => 'Invalid username, password, or role'
        ];
    }
    
    /**
     * Handle logout
     */
    public function logout() {
        Session::destroy();
        return [
            'success' => true,
            'message' => 'Logged out successfully'
        ];
    }
    
    /**
     * Check if user is logged in
     */
    public function isLoggedIn() {
        return Session::isLoggedIn();
    }
    
    /**
     * Get current user
     */
    public function getCurrentUser() {
        if (!Session::isLoggedIn()) {
            return null;
        }
        
        return [
            'id' => Session::get('user_id'),
            'username' => Session::get('user_username'),
            'full_name' => Session::get('user_full_name'),
            'role' => Session::get('user_role'),
            'email' => Session::get('user_email')
        ];
    }
}

