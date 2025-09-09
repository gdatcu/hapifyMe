<?php
// api/user/delete_profile.php

error_reporting(E_ALL);
ini_set('display_errors', 1);

// Include dependințele necesare
require_once('../config.php');
require_once('/home/ggehgokt/test.hapifyme.com/vendor/autoload.php'); // Composer Autoloader

// Folosește namespace-ul Firebase JWT
use Firebase\JWT\JWT;
use Firebase\JWT\Key;

// Încarcă cheia secretă JWT
$keys = include('/home/ggehgokt/random/keys.php');
$jwt_secret_key = $keys['jwt_secret_key'];

// Setare headere CORS și Content-Type
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Methods: DELETE, OPTIONS");
header("Access-Control-Allow-Headers: Authorization, Content-Type");
header("Content-Type: application/json");

// Gestionare cerere preflight OPTIONS
if ($_SERVER['REQUEST_METHOD'] == 'OPTIONS') {
    http_response_code(200);
    exit();
}

// Restricționează la metoda DELETE
if ($_SERVER['REQUEST_METHOD'] != 'DELETE') {
    http_response_code(405); // Method Not Allowed
    echo json_encode([
        "status" => "error",
        "message" => "Method Not Allowed. Only DELETE is allowed."
    ]);
    exit;
}

// **MODIFICARE 1: Logica de autentificare cu JWT**
// =======================================================
// Verifică header-ul de autorizare
$headers = getallheaders();
if (!isset($headers['Authorization'])) {
    http_response_code(401);
    echo json_encode(['status' => 'error', 'message' => 'Authorization token is required.']);
    exit;
}

// Extrage token-ul JWT
$authHeader = $headers['Authorization'];
list($jwt) = sscanf($authHeader, 'Bearer %s');

if (empty($jwt)) {
    http_response_code(401);
    echo json_encode(['status' => 'error', 'message' => 'Invalid token format.']);
    exit;
}

try {
    // Decodează token-ul JWT
    $decoded = JWT::decode($jwt, new Key($jwt_secret_key, 'HS256'));
    // Extrage user ID din payload-ul token-ului
    $userId = $decoded->user_id;
} catch (Exception $e) {
    http_response_code(401);
    echo json_encode(['status' => 'error', 'message' => 'Invalid or expired token: ' . $e->getMessage()]);
    exit;
}
// =======================================================


// **MODIFICARE 2: Logica de ștergere folosește $userId din JWT**
// =======================================================
// Șterge utilizatorul din tabela `users`
$stmt = $pdo->prepare("DELETE FROM users WHERE id = ?");
$stmt->execute([$userId]);

if ($stmt->rowCount() > 0) {
    // **MODIFICARE 3: S-a eliminat dezactivarea API Key**
    // Acum nu mai este necesar să interacționăm cu tabela `api_keys`
    
    http_response_code(200); // OK
    echo json_encode(['status' => 'success', 'message' => 'User profile deleted successfully.']);
} else {
    http_response_code(404); // Not Found
    echo json_encode(['status' => 'error', 'message' => 'User not found or could not be deleted.']);
}
