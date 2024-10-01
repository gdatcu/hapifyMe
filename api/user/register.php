<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Set CORS headers
header("Access-Control-Allow-Origin: https://hapifyme.com"); // Replace with your actual domain
header("Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS");
header("Access-Control-Allow-Headers: Authorization, Content-Type");

// Handle preflight request for OPTIONS method
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit; // Stop processing for preflight requests
}

require_once('../config.php');

// Check if required fields are provided
if (!isset($_POST['username']) || !isset($_POST['password']) || !isset($_POST['email']) || !isset($_POST['first_name']) || !isset($_POST['last_name'])) {
    header('HTTP/1.1 400 Bad Request');
    echo json_encode([
        'status' => 'error',
        'message' => 'Username, password, email, first name, and last name are required.'
    ]);
    exit;
}

// Collect input data
$username = $_POST['username'];
$password = password_hash($_POST['password'], PASSWORD_BCRYPT);
$email = $_POST['email'];
$firstName = $_POST['first_name'];
$lastName = $_POST['last_name'];
$profilePic = isset($_POST['profile_pic']) ? $_POST['profile_pic'] : 'default_profile_pic.png'; // Default value

// Check if username or email already exists
$stmt = $pdo->prepare("SELECT * FROM users WHERE username = ? OR email = ?");
$stmt->execute([$username, $email]);
if ($stmt->fetch()) {
    echo json_encode([
        'status' => 'error',
        'message' => 'Username or email already exists.'
    ]);
    exit;
}

// Generate a confirmation token
$confirmationToken = bin2hex(random_bytes(16));  // Token for email confirmation

// Register the user in the database
$stmt = $pdo->prepare("INSERT INTO users (username, password, email, first_name, last_name, profile_pic, signup_date, confirmed, confirmation_token) 
                       VALUES (?, ?, ?, ?, ?, ?, NOW(), 0, ?)");
$stmt->execute([$username, $password, $email, $firstName, $lastName, $profilePic, $confirmationToken]);

// Get the newly created user's ID
$userId = $pdo->lastInsertId();

// Generate a secure random API key (32 bytes = 64 characters in hex)
$apiKey = bin2hex(random_bytes(32));

// Store the API key in the database
$stmt = $pdo->prepare("INSERT INTO api_keys (api_key, user_id) VALUES (?, ?)");
$stmt->execute([$apiKey, $userId]);

// Output the success message, confirmation token, and API key
echo json_encode([
    'status' => 'success',
    'message' => 'User registered successfully. Use the token to confirm your account.',
    'api_key' => $apiKey,  // Return the API key to the user
    'confirmation_token' => $confirmationToken  // Return the confirmation token for email verification
]);
?>
