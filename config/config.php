<?php
$hapify_start_time = microtime(true);
// Load Composer autoloader
if (file_exists(__DIR__ . '/../vendor/autoload.php')) {
    require_once __DIR__ . '/../vendor/autoload.php';
} elseif (file_exists('/home/gbrmlvka/apps.qualiadept.eu/hapifyme/vendor/autoload.php')) {
    require_once '/home/gbrmlvka/apps.qualiadept.eu/hapifyme/vendor/autoload.php';
}

ob_start(); // Turns on output buffering

// Only start session if none is active
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

date_default_timezone_set("Europe/Bucharest");

// Database configuration (supports environment variables for Docker/local, with hosted server defaults)
$servername = getenv('DB_HOST') ?: "localhost";
$port       = getenv('DB_PORT') ? (int)getenv('DB_PORT') : 3306;
$username   = getenv('DB_USER') ?: "gbrmlvka_hapifymeadm";
$password   = (getenv('DB_PASS') !== false && getenv('DB_PASS') !== null) ? getenv('DB_PASS') : "qazXSW@1393";
$dbname     = getenv('DB_NAME') ?: "gbrmlvka_testsocial";

// Create connection
try {
    mysqli_report(MYSQLI_REPORT_OFF);
    $con = @new mysqli($servername, $username, $password, $dbname, $port);
    if ($con->connect_error) {
        // Fallback for local environments if standard port 3306 failed
        if (($servername === "localhost" || $servername === "127.0.0.1") && $port === 3306) {
            $con = @new mysqli($servername, $username, $password, $dbname, 3307);
            if ($con->connect_error) {
                $con = @new mysqli($servername, "root", "", $dbname, 3307);
            }
        }
    }
    if ($con->connect_error) {
        throw new Exception($con->connect_error);
    }

    // Auto-migrate schema (tables, columns, indexes) on startup
    require_once __DIR__ . '/../includes/classes/SchemaMigrator.php';
    SchemaMigrator::run($con);

} catch (Throwable $e) {
    error_log("Database connection failed: " . $e->getMessage());
    die("Connection failed: " . $e->getMessage());
}
?>