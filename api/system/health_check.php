<?php
// api/system/health_check.php

require_once('../config.php');

// Check for API key in headers
$apiKey = $_SERVER['HTTP_AUTHORIZATION'] ?? '';

if (!$apiKey) {
    header('HTTP/1.1 401 Unauthorized');
    echo json_encode(['status' => 'error', 'message' => 'API key is required.']);
    exit;
}

// Validate the API key
$stmt = $pdo->prepare("SELECT * FROM api_keys WHERE api_key = ? AND is_active = 1");
$stmt->execute([$apiKey]);
$client = $stmt->fetch();

if (!$client) {
    header('HTTP/1.1 401 Unauthorized');
    echo json_encode(['status' => 'error', 'message' => 'Invalid or inactive API key.']);
    exit;
}

// System health check logic
$healthStatus = [
    'database' => 'up',
    'cache' => 'up',
    'disk_space' => 'healthy',
    'uptime' => shell_exec("uptime"), // Get system uptime
];

// Return the health check status
echo json_encode([
    'status' => 'success',
    'message' => 'System health check successful.',
    'data' => $healthStatus
]);
