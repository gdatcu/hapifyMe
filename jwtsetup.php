<?php
$jwt_secret_key = bin2hex(random_bytes(32)); // Generates a 64-character hexadecimal key
echo $jwt_secret_key;
?>