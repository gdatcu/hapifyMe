// /api/user/reset_password.php

<?php
// Include your database connection
require_once('../config/config.php');

// Check if the reset token and new password are provided
if (!isset($_POST['token']) || !isset($_POST['new_password'])) {
    echo json_encode([
        'status' => 'error',
        'message' => 'Token and new password are required'
    ]);
    exit;
}

$token = $_POST['token'];
$new_password = password_hash($_POST['new_password'], PASSWORD_BCRYPT);

// Find the user by the reset token
$stmt = $pdo->prepare("SELECT id, reset_expiry FROM users WHERE reset_token = ?");
$stmt->execute([$token]);
$user = $stmt->fetch();

if (!$user || strtotime($user['reset_expiry']) < time()) {
    echo json_encode([
        'status' => 'error',
        'message' => 'Invalid or expired reset token'
    ]);
    exit;
}

// Update the user's password and clear the reset token
$stmt = $pdo->prepare("UPDATE users SET password = ?, reset_token = NULL, reset_expiry = NULL WHERE id = ?");
$stmt->execute([$new_password, $user['id']]);

// Return success response
echo json_encode([
    'status' => 'success',
    'message' => 'Password has been successfully reset'
]);
