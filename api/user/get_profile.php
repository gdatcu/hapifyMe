<?php
// api/user/get_profile.php

// Include your database connection
require_once('../config.php');

// Check if the Authorization header is present
if (!isset($_SERVER['PHP_AUTH_USER']) || !isset($_SERVER['PHP_AUTH_PW'])) {
    header('HTTP/1.1 401 Unauthorized');
    echo json_encode([
        'status' => 'error',
        'message' => 'Unauthorized - Missing credentials'
    ]);
    exit;
}

// Retrieve the username and password from the Authorization header
$username = $_SERVER['PHP_AUTH_USER'];
$password = $_SERVER['PHP_AUTH_PW'];

// Validate the username and password against the database
$stmt = $pdo->prepare("SELECT * FROM users WHERE username = ?");
$stmt->execute([$username]);
$user = $stmt->fetch();

if (!$user || !password_verify($password, $user['password'])) {
    // Invalid credentials
    header('HTTP/1.1 401 Unauthorized');
    echo json_encode([
        'status' => 'error',
        'message' => 'Invalid username or password'
    ]);
    exit;
}

// If the user is authenticated, proceed to get the requested profile
if (isset($_GET['user_id'])) {
    $userId = $_GET['user_id'];

    // Fetch the user's profile from the database
    $stmt = $pdo->prepare("SELECT id, first_name, last_name, username, email, signup_date, profile_pic FROM users WHERE id = ?");
    $stmt->execute([$userId]);
    $profile = $stmt->fetch();

    if ($profile) {
        echo json_encode([
            'status' => 'success',
            'message' => 'Profile retrieved successfully.',
            'user' => $profile
        ]);
    } else {
        echo json_encode([
            'status' => 'error',
            'message' => 'User not found.'
        ]);
    }
} else {
    echo json_encode([
        'status' => 'error',
        'message' => 'User ID is required.'
    ]);
}
