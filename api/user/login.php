<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);

// 1. Load the database configuration (Assumes config.php is in the project root)
require_once __DIR__ . '/../../config.php';

// 2. Load the Composer autoloader
require_once __DIR__ . '/../../vendor/autoload.php';

// 3. Load your keys from the project root
$key_file = __DIR__ . '/../../keys.php';

if (file_exists($key_file)) {
    // We include it once to get the $config array defined in that file
    include_once($key_file);
} else {
    header("Content-Type: application/json");
    http_response_code(500);
    echo json_encode(['status' => 'error', 'message' => 'Internal Server Error: Secret keys missing.']);
    exit;
}

// 4. Set the secret key from the config array
$jwt_secret_key = $config['jwt_key'] ?? null;

if (!$jwt_secret_key) {
    header("Content-Type: application/json");
    http_response_code(500);
    echo json_encode(['status' => 'error', 'message' => 'Internal Server Error: JWT key not defined.']);
    exit;
}

use Firebase\JWT\JWT;

// Headers
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Methods: POST, OPTIONS");
header("Access-Control-Allow-Headers: Content-Type, Authorization");
header("Content-Type: application/json");

if ($_SERVER['REQUEST_METHOD'] == 'OPTIONS') {
    http_response_code(200);
    exit;
}

// Get the input data
$data = json_decode(file_get_contents('php://input'), true);

if (!isset($data['username']) || !isset($data['password'])) {
    http_response_code(400);
    echo json_encode(['status' => 'error', 'message' => 'Username and password are required']);
    exit;
}

$username = $data['username'];
$password = $data['password'];

// Use the $pdo variable (assumed to be defined in your config.php)
$stmt = $pdo->prepare("SELECT * FROM users WHERE username = ?");
$stmt->execute([$username]);
$user = $stmt->fetch();

if (!$user || !password_verify($password, $user['password'])) {
    http_response_code(401);
    echo json_encode(['status' => 'error', 'message' => 'Invalid username or password']);
    exit;
}

// Generate JWT token
$payload = [
    'iss' => 'hapifyMe',
    'aud' => 'hapifyMeUser',
    'iat' => time(),
    'exp' => time() + (60 * 60), // 1 hour expiration
    'user_id' => $user['id'],
    'username' => $user['username']
];

// Encode using the verified secret key
try {
    $jwt_token = JWT::encode($payload, $jwt_secret_key, 'HS256');
    
    echo json_encode([
        'status' => 'success',
        'message' => 'Login successful',
        'token' => $jwt_token,
        'user' => [
            'id' => $user['id'],
            'username' => $user['username'],
            'email' => $user['email']
        ]
    ]);
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['status' => 'error', 'message' => 'Could not generate token: ' . $e->getMessage()]);
}
