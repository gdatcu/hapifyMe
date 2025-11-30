<?php
// api/user/update_profile.php

error_reporting(E_ALL);
ini_set('display_errors', 1);

// 1. Set the correct Content-Type to JSON
header('Content-Type: application/json; charset=utf-8');

// Handle preflight OPTIONS request
if ($_SERVER['REQUEST_METHOD'] == 'OPTIONS') {
    header("Access-Control-Allow-Origin: *");
    header("Access-Control-Allow-Methods: PUT, OPTIONS");
    header("Access-Control-Allow-Headers: Authorization, Content-Type");
    http_response_code(200);  // Return 200 OK for OPTIONS request
    exit();  // Exit to prevent further execution of the script
}

// Set CORS headers for PUT requests
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Methods: PUT, OPTIONS");
header("Access-Control-Allow-Headers: Authorization, Content-Type");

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

// Proceed with the update profile logic
if ($_SERVER['REQUEST_METHOD'] === 'PUT') {
    // Read and decode the incoming JSON data
    $data = json_decode(file_get_contents("php://input"), true);

    // Ensure we have the user ID, which should ideally be part of the payload
    if (!isset($data['user_id'])) {
        echo json_encode(['status' => 'error', 'message' => 'User ID is required.']);
        exit;
    }

    // Validate required fields
    if (empty($data['first_name']) || empty($data['last_name']) || empty($data['email'])) {
        echo json_encode(['status' => 'error', 'message' => 'First name, last name, and email are required.']);
        exit;
    }

    // Update the user profile in the database
    $stmt = $pdo->prepare("UPDATE users SET first_name = ?, last_name = ?, email = ?, profile_pic = ? WHERE id = ?");
    $profilePic = isset($data['profile_pic']) ? $data['profile_pic'] : null; // Allow null if no profile pic is provided
    $stmt->execute([$data['first_name'], $data['last_name'], $data['email'], $profilePic, $data['user_id']]);


    if ($stmt->rowCount() > 0) {
        echo json_encode(['status' => 'success', 'message' => 'Profile updated successfully.']);
    } else {
        echo json_encode(['status' => 'error', 'message' => 'No changes made to the profile.']);
    }
} else {
    echo json_encode(['status' => 'error', 'message' => 'Invalid request method. Use PUT to update the profile.']);
}
