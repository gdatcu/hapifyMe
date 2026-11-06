<?php
if (file_exists(__DIR__ . '/../vendor/autoload.php')) {
    require_once __DIR__ . '/../vendor/autoload.php';
} elseif (file_exists('/home/gbrmlvka/apps.qualiadept.eu/hapifyme/vendor/autoload.php')) {
    require_once '/home/gbrmlvka/apps.qualiadept.eu/hapifyme/vendor/autoload.php';
}

use Firebase\JWT\JWT;
use Firebase\JWT\Key;

// Locate and load JWT secret key
$jwt_secret_key = getenv('JWT_SECRET');

if (!$jwt_secret_key) {
    if (file_exists(__DIR__ . '/../keys.php')) {
        $keys = include __DIR__ . '/../keys.php';
        $jwt_secret_key = $keys['jwt_key'] ?? $keys['jwt_secret_key'] ?? null;
    } elseif (file_exists('/home/gbrmlvka/apps.qualiadept.eu/hapifyme/keys.php')) {
        $keys = include '/home/gbrmlvka/apps.qualiadept.eu/hapifyme/keys.php';
        $jwt_secret_key = $keys['jwt_key'] ?? $keys['jwt_secret_key'] ?? null;
    } elseif (file_exists('/home/gbrmlvka/random/keys.php')) {
        $keys = include '/home/gbrmlvka/random/keys.php';
        $jwt_secret_key = $keys['jwt_key'] ?? $keys['jwt_secret_key'] ?? null;
    }
}

if (!$jwt_secret_key) {
    $jwt_secret_key = 'c71f54a86b97b0a701a21e64627b725ef14d02568f94d9361a49fa7e46244ab9';
}

if (!isset($config)) {
    $config = [];
}
$config['jwt_key'] = $jwt_secret_key;
$config['jwt_secret_key'] = $jwt_secret_key;

return [
    'jwt_key' => $jwt_secret_key,
    'jwt_secret_key' => $jwt_secret_key
];
