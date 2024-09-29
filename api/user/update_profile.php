<?php
// api/user/update_profile.php

// Include your database connection
require_once('../config/config.php');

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

// If the user is authenticated, proceed to update the profile
if ($_SERVER['REQUEST_METHOD'] === 'PUT') {
    // Parse incoming JSON data
    $data = json_decode(file_get_contents("php://input"), true);

    // Validate input data
    if (empty($data['first_name']) || empty($data['last_name']) || empty($data['email'])) {
        echo json_encode([
            'status' => 'error',
            'message' => 'First name, last name, and email are required.'
        ]);
        exit;
    }

    // Prepare the SQL update statement
    $stmt = $pdo->prepare("UPDATE users SET first_name = ?, last_name = ?, email = ?, profile_pic = ? WHERE id = ?");
    $profilePic = isset($data['profile_pic']) ? $data['profile_pic'] : $user['profile_pic']; // Retain the old profile picture if not updated
    $stmt->execute([$data['first_name'], $data['last_name'], $data['email'], $profilePic, $user['id']]);

    // Check if the update was successful
    if ($stmt->rowCount() > 0) {
        echo json_encode([
            'status' => 'success',
            'message' => 'Profile updated successfully.'
        ]);
    } else {
        echo json_encode([
            'status' => 'error',
            'message' => 'No changes made to the profile.'
        ]);
    }
} else {
    echo json_encode([
        'status' => 'error',
        'message' => 'Invalid request method. Use PUT to update the profile.'
    ]);
}
