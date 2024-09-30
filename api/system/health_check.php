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

// Check File System Write Access (to uploads/ directory)
$testFile = '../uploads/healthcheck_test.txt';
$fileSystemStatus = 'operational';

if (file_put_contents($testFile, 'health_check') === false) {
    $fileSystemStatus = 'down';
    $response['status'] = 'error';
    $response['message'] = 'System has issues';
} else {
    unlink($testFile); // Clean up test file
}

// Add file system status to response
$response['services']['file_system'] = $fileSystemStatus;

// Check External API
$apiUrl = 'https://jsonplaceholder.typicode.com/todos/1'; // Example of an external API
$ch = curl_init($apiUrl);
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
curl_setopt($ch, CURLOPT_TIMEOUT, 5); // 5 seconds timeout
$apiResponse = curl_exec($ch);
$httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
curl_close($ch);

$apiStatus = ($httpCode === 200) ? 'operational' : 'down';

if ($httpCode !== 200) {
    $response['status'] = 'error';
    $response['message'] = 'System has issues';
}

// Add external API status to response
$response['services']['external_api'] = $apiStatus;

// Check Disk Space (minimum threshold of 100MB free space)
$diskFreeSpace = disk_free_space("/");
$diskFreeSpaceMB = $diskFreeSpace / 1024 / 1024;
$diskStatus = ($diskFreeSpaceMB > 100) ? 'operational' : 'low space';

if ($diskFreeSpaceMB <= 100) {
    $response['status'] = 'error';
    $response['message'] = 'System has issues';
}

// Add disk space status to response
$response['services']['disk_space'] = [
    'status' => $diskStatus,
    'free_space_mb' => round($diskFreeSpaceMB)
];

// Output the JSON response
header('Content-Type: application/json');
echo json_encode($response);
