<?php
header('Content-Type: application/json');

require_once __DIR__ . '/../../controllers/AuthController.php';
require_once __DIR__ . '/../../core/Session.php';

Session::start();

// Read JSON input
$input = json_decode(file_get_contents('php://input'), true);
if (!$input) {
    echo json_encode(['success' => false, 'message' => 'No input provided']);
    exit;
}

$controller = new AuthController();
$result = $controller->login(
    $input['username'] ?? '',
    $input['password'] ?? '',
    $input['role'] ?? ''
);

// Return JSON response
echo json_encode($result);
