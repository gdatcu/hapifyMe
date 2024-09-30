<?php
// api/user/delete_profile.php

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

// Check if user_id is provided in the URL
if (!isset($_GET['user_id'])) {
    echo json_encode(['status' => 'error', 'message' => 'User ID is required.']);
    exit;
}

$userId = $_GET['user_id'];

// Delete the user
$stmt = $pdo->prepare("DELETE FROM users WHERE id = ?");
$stmt->execute([$userId]);

if ($stmt->rowCount() > 0) {
    echo json_encode(['status' => 'success', 'message' => 'User deleted successfully.']);
} else {
    echo json_encode(['status' => 'error', 'message' => 'User not found or could not be deleted.']);
}
