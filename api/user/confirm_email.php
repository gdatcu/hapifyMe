<?php
require_once('../config.php');

// Check if the token is provided
if (!isset($_GET['token'])) {
    header('HTTP/1.1 400 Bad Request');
    echo json_encode([
        'status' => 'error',
        'message' => 'Confirmation token is required.'
    ]);
    exit;
}

$token = $_GET['token'];

// Verify the token
$stmt = $pdo->prepare("SELECT * FROM users WHERE confirmation_token = ? AND confirmed = 0");
$stmt->execute([$token]);
$user = $stmt->fetch();

if (!$user) {
    header('HTTP/1.1 400 Bad Request');
    echo json_encode([
        'status' => 'error',
        'message' => 'Invalid or expired token.'
    ]);
    exit;
}

// Confirm the user
$stmt = $pdo->prepare("UPDATE users SET confirmed = 1, confirmation_token = NULL WHERE confirmation_token = ?");
$stmt->execute([$token]);

echo json_encode([
    'status' => 'success',
    'message' => 'Email confirmed successfully. You can now log in.'
]);
?>
