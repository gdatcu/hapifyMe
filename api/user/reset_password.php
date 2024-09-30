<?php
// api/user/reset_password.php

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

// Validate input
if (!isset($_POST['token']) || !isset($_POST['new_password'])) {
    echo json_encode(['status' => 'error', 'message' => 'Token and new password are required.']);
    exit;
}

$token = $_POST['token'];
$newPassword = password_hash($_POST['new_password'], PASSWORD_DEFAULT);

// Check if token is valid and not expired
$stmt = $pdo->prepare("SELECT id FROM users WHERE reset_token = ? AND reset_expiry > NOW()");
$stmt->execute([$token]);
$user = $stmt->fetch();

if (!$user) {
    echo json_encode(['status' => 'error', 'message' => 'Invalid or expired reset token.']);
    exit;
}

// Update the password
$stmt = $pdo->prepare("UPDATE users SET password = ?, reset_token = NULL, reset_expiry = NULL WHERE id = ?");
$stmt->execute([$newPassword, $user['id']]);

echo json_encode(['status' => 'success', 'message' => 'Password updated successfully.']);
