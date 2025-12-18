<?php
/**
 * PDF Download API
 * Generates and downloads a PDF report
 */
require_once __DIR__ . '/../controllers/ReportController.php';
require_once __DIR__ . '/../core/Session.php';

Session::start();
if (!Session::isLoggedIn()) {
    http_response_code(401);
    die('Authentication required');
}

$reportId = isset($_GET['id']) ? intval($_GET['id']) : 0;

if (!$reportId) {
    die('Report ID is required');
}

$reportController = new ReportController();
$result = $reportController->getById($reportId);

if (!$result['success'] || !$result['data']) {
    die('Report not found');
}

$report = $result['data'];

// Generate HTML for PDF
$html = '
<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <title>Report #' . $report['id'] . '</title>
    <style>
        body {
            font-family: Arial, sans-serif;
            padding: 40px;
            color: #333;
        }
        .header {
            border-bottom: 3px solid #f5576c;
            padding-bottom: 20px;
            margin-bottom: 30px;
        }
        .header h1 {
            color: #f5576c;
            margin: 0;
        }
        .info-section {
            margin-bottom: 25px;
        }
        .info-row {
            margin-bottom: 10px;
        }
        .label {
            font-weight: bold;
            display: inline-block;
            width: 150px;
        }
        .content-box {
            background: #f9f9f9;
            padding: 20px;
            border-radius: 5px;
            margin-top: 15px;
            border-left: 4px solid #f5576c;
        }
        .rating {
            color: #ffc107;
            font-size: 20px;
        }
        .footer {
            margin-top: 40px;
            padding-top: 20px;
            border-top: 1px solid #ddd;
            font-size: 12px;
            color: #666;
            text-align: center;
        }
    </style>
</head>
<body>
    <div class="header">
        <h1>EduMind Report #' . htmlspecialchars($report['id']) . '</h1>
        <p>Generated on: ' . date('Y-m-d H:i:s') . '</p>
    </div>
    
    <div class="info-section">
        <div class="info-row">
            <span class="label">Student:</span>
            <span>' . htmlspecialchars($report['student_name'] ?? $report['student_username'] ?? 'N/A') . '</span>
        </div>';
        
if (!empty($report['teacher_name'])) {
    $html .= '
        <div class="info-row">
            <span class="label">Teacher:</span>
            <span>' . htmlspecialchars($report['teacher_name'] ?? $report['teacher_username'] ?? 'N/A') . '</span>
        </div>';
}

$html .= '
        <div class="info-row">
            <span class="label">Type:</span>
            <span>' . htmlspecialchars($report['type']) . '</span>
        </div>
        <div class="info-row">
            <span class="label">Status:</span>
            <span>' . htmlspecialchars($report['status']) . '</span>
        </div>';

if (!empty($report['quiz']) || !empty($report['lesson'])) {
    $html .= '
        <div class="info-row">
            <span class="label">' . (!empty($report['quiz']) ? 'Quiz' : 'Lesson') . ':</span>
            <span>' . htmlspecialchars($report['quiz'] ?? $report['lesson']) . '</span>
        </div>';
}

$html .= '
        <div class="info-row">
            <span class="label">Created Date:</span>
            <span>' . htmlspecialchars($report['created_date']) . '</span>
        </div>
    </div>
    
    <div class="content-box">
        <h3>Report Content</h3>
        <p>' . nl2br(htmlspecialchars($report['content'])) . '</p>
    </div>';

if (!empty($report['admin_feedback'])) {
    $html .= '
    <div class="content-box" style="background: #e7f4e4; border-left-color: #28a745;">
        <h3>Admin Feedback</h3>
        <p>' . nl2br(htmlspecialchars($report['admin_feedback'])) . '</p>';
    
    if (!empty($report['admin_rating'])) {
        $stars = str_repeat('★', $report['admin_rating']) . str_repeat('☆', 5 - $report['admin_rating']);
        $html .= '<p><strong>Rating:</strong> <span class="rating">' . $stars . '</span> (' . $report['admin_rating'] . '/5)</p>';
    }
    
    $html .= '</div>';
}

$html .= '
    <div class="footer">
        <p>This is an official report from EduMind System</p>
        <p>Report ID: ' . $report['id'] . ' | Generated: ' . date('Y-m-d H:i:s') . '</p>
    </div>
</body>
</html>';

// Set headers for PDF download
header('Content-Type: text/html');
header('Content-Disposition: attachment; filename="report_' . $report['id'] . '.html"');
header('Content-Length: ' . strlen($html));

echo $html;

