<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);

// require_once('/test.hapifyme.com/api/config.php'); 
// require_once('/test.hapifyme.com/vendor/autoload.php');

require_once '../config.php';
require_once('/home/gbrmlvka/apps.qualiadept.eu/hapifyme/vendor/autoload.phpp');

use Firebase\JWT\JWT;

$keys = include('/home/ggehgokt/random/keys.php');
$jwt_secret_key = $keys['jwt_secret_key'];

header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Methods: POST, OPTIONS");
header("Access-Control-Allow-Headers: Content-Type, Authorization");

if ($_SERVER['REQUEST_METHOD'] == 'OPTIONS') {
    http_response_code(200);
    exit;
}

// Add this line!
header("Content-Type: application/json");

$data = json_decode(file_get_contents('php://input'), true);

if (!isset($data['username']) || !isset($data['password'])) {
    http_response_code(400);
    echo json_encode(['status' => 'error', 'message' => 'Username and password are required']);
    exit;
}

$username = $data['username'];
$password = $data['password'];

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

$jwt_token = JWT::encode($payload, $jwt_secret_key, 'HS256');

// Log the generated token (for debugging)
error_log("Generated JWT: " . $jwt_token);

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
