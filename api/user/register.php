<?php

include '../config.php';
header("Content-Type: application/json");

// Function to sanitize input data
function validateInput($data) {
    return htmlspecialchars(stripslashes(trim($data)));
}

// Function to send a JSON response with an HTTP status code
function sendResponse($status_code, $status, $message) {
    http_response_code($status_code);
    echo json_encode([
        'status' => $status,
        'message' => $message
    ]);
    exit;
}

// Read input data (handles both form-data and JSON)
$input = json_decode(file_get_contents('php://input'), true);
if (!$input) {
    $input = $_POST;
}

// Validate input data
$first_name = validateInput($input['first_name'] ?? '');
$last_name = validateInput($input['last_name'] ?? '');
$username = validateInput($input['username'] ?? '');
$email = filter_var($input['email'] ?? '', FILTER_VALIDATE_EMAIL) ? $input['email'] : '';
$password = $input['password'] ?? '';

// Basic validation: all fields are required
if (empty($first_name) || empty($last_name) || empty($username) || empty($email) || empty($password)) {
    sendResponse(400, 'error', 'All fields are required.');
}

// Check if the email or username already exists in the database
$sql = "SELECT * FROM users WHERE email = :email OR username = :username";
$stmt = $pdo->prepare($sql);
$stmt->execute(['email' => $email, 'username' => $username]);
$user_exists = $stmt->fetch();

if ($user_exists) {
    sendResponse(409, 'error', 'Email or Username already taken.');
}

// Hash the password securely
$hashed_password = password_hash($password, PASSWORD_BCRYPT);

// Prepare SQL query to insert the new user
$sql = "INSERT INTO users (first_name, last_name, username, email, password, signup_date, profile_pic, num_posts, num_likes, user_closed, friend_array)
        VALUES (:first_name, :last_name, :username, :email, :password, CURDATE(), :profile_pic, 0, 0, 'no', ',')";

$stmt = $pdo->prepare($sql);
$profile_pic = 'assets/images/defaults/profile_pic.png'; // Default profile picture

// Execute the insert query
try {
    $stmt->execute([
        'first_name' => $first_name,
        'last_name' => $last_name,
        'username' => $username,
        'email' => $email,
        'password' => $hashed_password,
        'profile_pic' => $profile_pic
    ]);
    sendResponse(201, 'success', 'User registered successfully!');
} catch (Exception $e) {
    sendResponse(500, 'error', 'Registration failed. Please try again later.');
}
?>
