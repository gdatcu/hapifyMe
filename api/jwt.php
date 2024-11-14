<?php
require_once('/home/ggehgokt/test.hapifyme.com/vendor/autoload.php');

use Firebase\JWT\JWT;
use Firebase\JWT\Key;

// Load JWT secret key from a configuration file or environment variable
$keys = include('/home/ggehgokt/random/keys.php');
$jwt_secret_key = $keys['jwt_secret_key'];