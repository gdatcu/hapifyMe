<?php
require_once('../config.php');

// Check if token is provided
if (!isset($_GET['token'])) {
    echo json_encode([
        'status' => 'error',
        'message' => 'Invalid confirmation link.'
    ]);
    exit;
}

$token = $_GET['token'];

// Check if the token exists and matches an unconfirmed user
$stmt = $pdo->prepare("SELECT * FROM users WHERE token = ? AND confirmed = 0");
$stmt->execute([$token]);
$user = $stmt->fetch();

if ($user) {
    // Confirm the user
    $stmt = $pdo->prepare("UPDATE users SET confirmed = 1, token = NULL WHERE token = ?");
    $stmt->execute([$token]);

    echo json_encode([
        'status' => 'success',
        'message' => 'Email confirmed successfully. You can now log in.'
    ]);
} else {
    echo json_encode([
        'status' => 'error',
        'message' => 'Invalid or expired token.'
    ]);
}
?>
