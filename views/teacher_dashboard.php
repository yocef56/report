<?php
/**
 * Teacher Dashboard
 */
require_once __DIR__ . '/../core/Session.php';
Session::start();
Session::requireRole('teacher');

$userName = Session::get('user_full_name');

// Load HTML and replace placeholders
$html = file_get_contents(__DIR__ . '/html/teacher_dashboard.html');
$html = str_replace('{{USER_NAME}}', htmlspecialchars($userName), $html);
echo $html;
?>
