<?php
/**
 * Student Dashboard
 */
require_once __DIR__ . '/../core/Session.php';
Session::start();
Session::requireRole('student');

$userName = Session::get('user_full_name');

// Load HTML and replace placeholders
$html = file_get_contents(__DIR__ . '/html/student_dashboard.html');
$html = str_replace('{{USER_NAME}}', htmlspecialchars($userName), $html);
echo $html;
?>
