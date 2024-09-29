<?php
// api/system/health_check.php

// Include your database connection
require_once('../config.php');

// Prepare the response array
$response = [
    'status' => 'success',
    'message' => 'System is healthy',
    'services' => []
];

// Check Database Connection
try {
    $stmt = $pdo->query("SELECT 1");
    $dbStatus = $stmt ? 'operational' : 'down';
} catch (Exception $e) {
    $dbStatus = 'down';
    $response['status'] = 'error';
    $response['message'] = 'System has issues';
}

// Add database status to response
$response['services']['database'] = $dbStatus;

// More service checks can be added here if needed
// Example: Check a key API, Cache, etc.

// Output the JSON response
header('Content-Type: application/json');
echo json_encode($response);
?>
