// /api/user/request_password_reset.php

<?php
// Include your database connection and mail sending library
require_once('../config.php');

// Check if email is provided
if (!isset($_POST['email'])) {
    echo json_encode([
        'status' => 'error',
        'message' => 'Email is required'
    ]);
    exit;
}

$email = $_POST['email'];

// Check if the email exists in the database
$stmt = $pdo->prepare("SELECT id, username FROM users WHERE email = ?");
$stmt->execute([$email]);
$user = $stmt->fetch();

if (!$user) {
    echo json_encode([
        'status' => 'error',
        'message' => 'User with this email does not exist'
    ]);
    exit;
}

// Generate a reset token
$reset_token = bin2hex(random_bytes(32));
$reset_expiry = date('Y-m-d H:i:s', strtotime('+1 hour')); // Token expires in 1 hour

// Save the reset token and expiry in the database
$stmt = $pdo->prepare("UPDATE users SET reset_token = ?, reset_expiry = ? WHERE id = ?");
$stmt->execute([$reset_token, $reset_expiry, $user['id']]);

// Send the reset token to the user's email (you'll need to configure your mail server)
$reset_link = "https://yourwebsite.com/reset_password.php?token=$reset_token";
mail($email, "Password Reset Request", "Click this link to reset your password: $reset_link");

// Return success response
echo json_encode([
    'status' => 'success',
    'message' => 'Password reset link has been sent to your email.'
]);
