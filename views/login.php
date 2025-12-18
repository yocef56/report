<?php
require_once __DIR__ . '/../core/Session.php';
Session::start();

// Redirect if already logged in
if (Session::isLoggedIn()) {
    $role = Session::getUserRole();
    if ($role === 'student') header('Location: student_dashboard.php');
    elseif ($role === 'teacher') header('Location: teacher_dashboard.php');
    else header('Location: admin_dashboard.php');
    exit;
}

// Load HTML form
echo file_get_contents(__DIR__ . '/html/login.html');
