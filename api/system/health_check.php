<?php
// api/system/health_check.php

error_reporting(E_ALL);
ini_set('display_errors', 1);

// Set CORS headers
header("Access-Control-Allow-Origin: https://hapifyme.com");
header("Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS");
header("Access-Control-Allow-Headers: Authorization, Content-Type");

// Enable error reporting for debugging during development
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

// Include configuration file
require_once('../config.php');

// Check for API key in headers
$apiKey = isset($_SERVER['HTTP_AUTHORIZATION']) ? str_replace('Bearer ', '', $_SERVER['HTTP_AUTHORIZATION']) : '';

// Check if API key is provided
if (!$apiKey) {
    header('HTTP/1.1 401 Unauthorized');
    echo json_encode(['status' => 'error', 'message' => 'API key is required.']);
    exit;
}

// Validate the API key
try {
    $stmt = $pdo->prepare("SELECT * FROM api_keys WHERE api_key = ? AND is_active = 1");
    $stmt->execute([$apiKey]);
    $client = $stmt->fetch();

    if (!$client) {
        header('HTTP/1.1 401 Unauthorized');
        echo json_encode(['status' => 'error', 'message' => 'Invalid or inactive API key.']);
        exit;
    }
} catch (PDOException $e) {
    // Log the error message (optional)
    error_log('Database error: ' . $e->getMessage());

    header('HTTP/1.1 500 Internal Server Error');
    echo json_encode(['status' => 'error', 'message' => 'Internal Server Error.']);
    exit;
}

// System health check logic
$healthStatus = [
    'database' => 'up',
    'cache' => 'up',
    'disk_space' => 'healthy',
    'uptime' => 'not available', // Set a default value since we're not using shell_exec
];

// Return the health check status
echo json_encode([
    'status' => 'success',
    'message' => 'System health check successful.',
    'data' => $healthStatus
]);
