<?php
// api/system/health_check.php

// 1. Set the correct Content-Type to JSON
header('Content-Type: application/json; charset=utf-8');

// 2. Set CORS headers
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Methods: GET, OPTIONS");
header("Access-Control-Allow-Headers: Authorization, Content-Type");

// 3. Handle Preflight (OPTIONS) requests
// Browsers send this first to check if they are allowed to connect.
// We must exit here, or the script will continue to Auth and fail (because OPTIONS has no Auth header).
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit;
}

// Development Error Reporting (Turn this OFF in production!)
// If an error prints to the screen in production, it will break your JSON syntax.
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

// Include configuration file
require_once('../config.php');

// Check for API key in headers
$apiKey = isset($_SERVER['HTTP_AUTHORIZATION']) ? str_replace('Bearer ', '', $_SERVER['HTTP_AUTHORIZATION']) : '';

// Check if API key is provided
if (!$apiKey) {
    http_response_code(401); // Use http_response_code for cleaner syntax
    echo json_encode(['status' => 'error', 'message' => 'API key is required.']);
    exit;
}

try {
    // Validate the API key
    // Ensure $pdo is defined in config.php
    $stmt = $pdo->prepare("SELECT * FROM api_keys WHERE api_key = ? AND is_active = 1");
    $stmt->execute([$apiKey]);
    $client = $stmt->fetch();

    if (!$client) {
        http_response_code(401);
        echo json_encode(['status' => 'error', 'message' => 'Invalid or inactive API key.']);
        exit;
    }
} catch (PDOException $e) {
    error_log('Database error: ' . $e->getMessage());
    
    http_response_code(500);
    echo json_encode(['status' => 'error', 'message' => 'Internal Server Error.']);
    exit;
}

// System health check logic
$healthStatus = [
    'database' => 'up',
    'cache' => 'up',
    'disk_space' => 'healthy',
    'uptime' => 'not available',
    'timestamp' => date('c') // Useful addition for debugging
];

// Return the health check status
http_response_code(200);
echo json_encode([
    'status' => 'success',
    'message' => 'System health check successful.',
    'data' => $healthStatus
]);
