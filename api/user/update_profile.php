<?php
// api/user/update_profile.php

require_once('../config/config.php');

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
    parse_str(file_get_contents("php://input"), $data); // Parse the incoming data

    if (empty($data['first_name']) || empty($data['last_name']) || empty($data['email'])) {
        echo json_encode(['status' => 'error', 'message' => 'First name, last name, and email are required.']);
        exit;
    }

    $stmt = $pdo->prepare("UPDATE users SET first_name = ?, last_name = ?, email = ?, profile_pic = ? WHERE id = ?");
    $profilePic = isset($data['profile_pic']) ? $data['profile_pic'] : $user['profile_pic'];
    $stmt->execute([$data['first_name'], $data['last_name'], $data['email'], $profilePic, $user['id']]);

    if ($stmt->rowCount() > 0) {
        echo json_encode(['status' => 'success', 'message' => 'Profile updated successfully.']);
    } else {
        echo json_encode(['status' => 'error', 'message' => 'No changes made to the profile.']);
    }
} else {
    echo json_encode(['status' => 'error', 'message' => 'Invalid request method. Use PUT to update the profile.']);
}
