<?php
// Include your database connection and any necessary configuration
require_once('../config/config.php');

// Check if the API key is present in the Authorization header
$headers = getallheaders();
if (!isset($headers['Authorization'])) {
    header('HTTP/1.1 401 Unauthorized');
    echo json_encode([
        'status' => 'error',
        'message' => 'Unauthorized - Missing API key'
    ]);
    exit;
}

// Validate the API key (you might want to store valid keys in a database or config file)
$apiKey = $headers['Authorization'];
$validApiKey = 'your_predefined_api_key';  // Replace with your logic to validate API keys

if ($apiKey !== $validApiKey) {
    header('HTTP/1.1 401 Unauthorized');
    echo json_encode([
        'status' => 'error',
        'message' => 'Unauthorized - Invalid API key'
    ]);
    exit;
}

// If the API key is valid, proceed with login logic

// Check if required fields are provided
if (!isset($_POST['username']) || !isset($_POST['password'])) {
    header('HTTP/1.1 400 Bad Request');
    echo json_encode([
        'status' => 'error',
        'message' => 'Username and password are required'
    ]);
    exit;
}

$username = $_POST['username'];
$password = $_POST['password'];

// Validate the username and password against the database
$stmt = $pdo->prepare("SELECT * FROM users WHERE username = ?");
$stmt->execute([$username]);
$user = $stmt->fetch();

if (!$user || !password_verify($password, $user['password'])) {
    header('HTTP/1.1 401 Unauthorized');
    echo json_encode([
        'status' => 'error',
        'message' => 'Invalid username or password'
    ]);
    exit;
}

// If the credentials are correct, return success
echo json_encode([
    'status' => 'success',
    'message' => 'Login successful',
    'user' => [
        'id' => $user['id'],
        'username' => $user['username'],
        'email' => $user['email']
    ]
]);
