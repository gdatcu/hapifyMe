<?php
$uri = urldecode(parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH));

// Route API v1 requests directly to API gateway
if ($uri === '/api/v1' || strpos($uri, '/api/v1/') === 0) {
    require __DIR__ . '/api/v1/index.php';
    return true;
}

// Serve existing static or php files directly
if ($uri !== '/' && file_exists(__DIR__ . $uri)) {
    return false;
}

// Root directs to index.php (which redirects to login_register.php if not logged in)
if ($uri === '/' || $uri === '') {
    require __DIR__ . '/index.php';
    return true;
}

// Profile route: /username or /username/
if (preg_match('#^/([a-zA-Z0-9_-]+)/?$#', $uri, $matches)) {
    $potentialUser = $matches[1];
    if (file_exists(__DIR__ . '/' . $potentialUser . '.php')) {
        require __DIR__ . '/' . $potentialUser . '.php';
        return true;
    }
    $_GET['profile_username'] = $potentialUser;
    require __DIR__ . '/profile.php';
    return true;
}

return false;
?>