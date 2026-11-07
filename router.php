<?php
$uri = urldecode(parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH));

// Serve existing static or php files directly (including api/v1/docs/...)
if ($uri !== '/' && file_exists(__DIR__ . $uri) && !is_dir(__DIR__ . $uri)) {
    return false;
}

// Serve directory index if present (e.g. /api/v1/docs/ -> /api/v1/docs/index.html)
if (is_dir(__DIR__ . $uri) && file_exists(rtrim(__DIR__ . $uri, '/') . '/index.html')) {
    header('Location: ' . rtrim($uri, '/') . '/index.html');
    return true;
}

// Route API v1 requests directly to API gateway
if ($uri === '/api/v1' || strpos($uri, '/api/v1/') === 0) {
    require __DIR__ . '/api/v1/index.php';
    return true;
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
