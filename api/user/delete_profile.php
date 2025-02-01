<?php
// api/user/delete_profile.php

error_reporting(E_ALL);
ini_set('display_errors', 1);

// Handle preflight OPTIONS request
if ($_SERVER['REQUEST_METHOD'] == 'OPTIONS') {
    header("Access-Control-Allow-Origin: *");
    header("Access-Control-Allow-Methods: DELETE, OPTIONS");
    header("Access-Control-Allow-Headers: Authorization, Content-Type");
    http_response_code(200);  // Return 200 OK for OPTIONS request
    exit();  // Exit to prevent further execution of the script
}

// Set CORS headers for DELETE requests
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Methods: DELETE, OPTIONS");
header("Access-Control-Allow-Headers: Authorization, Content-Type");

require_once('../config.php');

// Check for API key in headers
$apiKey = $_SERVER['HTTP_AUTHORIZATION'] ?? '';

if (!$apiKey) {
    header('HTTP/1.1 401 Unauthorized');
    echo json_encode(['status' => 'error', 'message' => 'API key is required.']);
    exit;
}

// Validate the API key and get the associated user ID
$stmt = $pdo->prepare("SELECT user_id FROM api_keys WHERE api_key = ? AND is_active = 1");
$stmt->execute([$apiKey]);
$user = $stmt->fetch();

if (!$user) {
    header('HTTP/1.1 401 Unauthorized');
    echo json_encode(['status' => 'error', 'message' => 'Invalid or inactive API key.']);
    exit;
}

// Get the user ID from the retrieved data
$userId = $user['user_id'];

// Delete the user
$stmt = $pdo->prepare("DELETE FROM users WHERE id = ?");
$stmt->execute([$userId]);

if ($stmt->rowCount() > 0) {
    // Deactivate the API key
    $stmt = $pdo->prepare("UPDATE api_keys SET is_active = 0 WHERE user_id = ?");
    $stmt->execute([$userId]);
    
    echo json_encode(['status' => 'success', 'message' => 'User deleted successfully.']);
} else {
    echo json_encode(['status' => 'error', 'message' => 'User not found or could not be deleted.']);
}