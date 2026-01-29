<?php
require_once('/home/gbrmlvka/apps.qualiadept.eu/hapifyme/vendor/autoload.php');

use Firebase\JWT\JWT;
use Firebase\JWT\Key;

// Load JWT secret key from a configuration file or environment variable
$keys = include('/home/gbrmlvka/random/keys.php');
$jwt_secret_key = $keys['jwt_secret_key'];
