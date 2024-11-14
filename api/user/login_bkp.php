<?php
// Include your database connection and any necessary configuration

error_reporting(E_ALL);
ini_set('display_errors', 1);

// Allow CORS
    header("Access-Control-Allow-Origin: *"); // or specify "http://localhost:60124" for more security
    header("Access-Control-Allow-Methods: GET, POST, OPTIONS");
    header("Access-Control-Allow-Headers: Content-Type, Authorization, API-Key");
    
    // Handle preflight request
    if ($_SERVER['REQUEST_METHOD'] == 'OPTIONS') {
        http_response_code(200);
        exit;
    }

require_once('../config.php');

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

// Validate the API key from the database
$apiKey = $headers['Authorization'];
$stmt = $pdo->prepare("SELECT * FROM api_keys WHERE api_key = ? AND is_active = 1");
$stmt->execute([$apiKey]);
$client = $stmt->fetch();

if (!$client) {
    header('HTTP/1.1 401 Unauthorized');
    echo json_encode([
        'status' => 'error',
        'message' => 'Unauthorized - Invalid API key'
    ]);
    exit;
}

// If the API key is valid, proceed with login logic

// Read the JSON input
$data = json_decode(file_get_contents('php://input'), true);

// Check if required fields are provided
if (!isset($data['username']) || !isset($data['password'])) {
    header('HTTP/1.1 400 Bad Request');
    echo json_encode([
        'status' => 'error',
        'message' => 'Username and password are required'
    ]);
    exit;
}

$username = $data['username'];
$password = $data['password'];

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
