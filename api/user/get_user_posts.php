<?php
error_reporting(E_ALL);
ini_set('display_errors', 0);

// 1. Load the database configuration
require_once __DIR__ . '/../config.php';

// 2. Load JWT configuration and autoloader
$jwt_config = require_once __DIR__ . '/../jwt.php';
$jwt_secret_key = $jwt_secret_key ?? $jwt_config['jwt_key'] ?? ($config['jwt_key'] ?? null);

// Validation to prevent Fatal Error if the key is missing from the array
if (!$jwt_secret_key) {
    header("Content-Type: application/json");
    http_response_code(500);
    echo json_encode(['status' => 'error', 'message' => 'JWT secret key is not defined']);
    exit;
}

use Firebase\JWT\JWT;
use Firebase\JWT\Key;

// Allow CORS
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS");
header("Access-Control-Allow-Headers: Content-Type, Authorization, X-Requested-With");
header("Access-Control-Allow-Credentials: true");

// For preflight requests (OPTIONS)
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    header("Access-Control-Max-Age: 86400"); // Cache preflight response for 24 hours
    http_response_code(200);
    exit();
}

// Set Content-Type as JSON
header("Content-Type: application/json");

// Restrict methods
if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    http_response_code(405); // Method Not Allowed
    echo json_encode([
        "status" => "error",
        "message" => "Method Not Allowed. Only GET and OPTIONS are allowed."
    ]);
    exit;
}

// Check for the Authorization header
$authHeader = $_SERVER['HTTP_AUTHORIZATION'] ?? $_SERVER['REDIRECT_HTTP_AUTHORIZATION'] ?? null;
if (!$authHeader && function_exists('getallheaders')) {
    $headers = getallheaders();
    $authHeader = $headers['Authorization'] ?? $headers['authorization'] ?? null;
}

if (!$authHeader) {
    http_response_code(401);
    echo json_encode(['status' => 'error', 'message' => 'Authorization token required']);
    exit;
}

// Extract JWT from Authorization header
$jwt = null;
if (preg_match('/Bearer\s+(.+)$/i', $authHeader, $matches)) {
    $jwt = $matches[1];
}

if (empty($jwt)) {
    http_response_code(401);
    echo json_encode(['status' => 'error', 'message' => 'Invalid token']);
    exit;
}

try {
    // Decode JWT token
    $decoded = JWT::decode($jwt, new Key($jwt_secret_key, 'HS256'));
} catch (Exception $e) {
    http_response_code(401);
    echo json_encode(['status' => 'error', 'message' => 'Invalid token: ' . $e->getMessage()]);
    exit;
}

// Use user ID from decoded token
$user_id = $decoded->user_id;

// Fetch user information to get friends list
$stmt = $pdo->prepare("SELECT username, friend_array FROM users WHERE id = ?");
$stmt->execute([$user_id]);
$user = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$user) {
    http_response_code(404);
    echo json_encode(['status' => 'error', 'message' => 'User not found']);
    exit;
}

// Get the list of friends
$friends_array = json_decode($user['friend_array'], true);
$friends_ids = [];

if ($friends_array && is_array($friends_array)) {
    $friends_ids = array_map('trim', $friends_array);
}

// Prepare SQL query to fetch posts
$query = "SELECT p.*, u.first_name, u.last_name, u.profile_pic 
          FROM posts p 
          JOIN users u ON p.added_by = u.username 
          WHERE p.added_by = ?";

// If there are friends, add them to the query
if (!empty($friends_ids)) {
    $placeholders = implode(",", array_fill(0, count($friends_ids), '?'));
    $query .= " OR p.added_by IN ($placeholders)";
}

// Complete the query
$query .= " ORDER BY p.date_added DESC";

// Prepare statement
$stmt = $pdo->prepare($query);

// Bind parameters dynamically
$params = [$user['username']]; // Always bind the user's username first
if (!empty($friends_ids)) {
    $params = array_merge($params, $friends_ids);
}

// Execute statement with parameters
$stmt->execute($params);

// Fetch results
$posts = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Return posts in JSON format
echo json_encode([
    'status' => 'success',
    'posts' => $posts
]);
?>
