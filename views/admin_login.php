<?php
/**
 * Back Office Login Page (Admin)
 */
require_once __DIR__ . '/../core/Session.php';
Session::start();

// Redirect if already logged in as admin
if (Session::isLoggedIn() && Session::getUserRole() === 'admin') {
    header('Location: admin_dashboard.php');
    exit;
}

// Load and output HTML
$html = file_get_contents(__DIR__ . '/html/admin_login.html');
echo $html;
?>
