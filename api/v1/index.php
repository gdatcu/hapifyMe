<?php
// API Front Controller & Router for hapifyMe Mobile & Headless Clients
require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../includes/classes/User.php';
require_once __DIR__ . '/../../includes/classes/Post.php';
require_once __DIR__ . '/../../includes/classes/Message.php';
require_once __DIR__ . '/../../includes/classes/Notification.php';

require_once __DIR__ . '/services/JWT.php';
require_once __DIR__ . '/services/Response.php';
require_once __DIR__ . '/middleware/AuthMiddleware.php';
require_once __DIR__ . '/controllers/AuthController.php';
require_once __DIR__ . '/controllers/PostController.php';
require_once __DIR__ . '/controllers/MessageController.php';
require_once __DIR__ . '/controllers/UserController.php';
require_once __DIR__ . '/controllers/DiscoveryController.php';

// Handle CORS early for all requests
Response::handleCors();

// Parse method and path
$method = $_SERVER['REQUEST_METHOD'];
$path = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);

// Normalize path relative to /api/v1
$apiPrefix = '/api/v1';
$pos = strpos($path, $apiPrefix);
if ($pos !== false) {
    $path = substr($path, $pos + strlen($apiPrefix));
}
$path = '/' . trim($path, '/');
if ($path === '//') $path = '/';

// Router Dispatch
try {
    // API Info Root
    if ($path === '/' && $method === 'GET') {
        Response::json([
            'service' => 'hapifyMe Mobile & Web REST API',
            'version' => 'v1.0.0',
            'status'  => 'online',
            'docs'    => [
                'auth'          => ['POST /auth/login', 'POST /auth/register', 'GET /auth/me'],
                'posts'         => ['GET /posts', 'POST /posts', 'GET /posts/:id', 'DELETE /posts/:id', 'POST /posts/:id/react', 'POST /posts/:id/save', 'POST /posts/:id/repost', 'POST /posts/:id/poll/vote', 'POST /posts/views'],
                'messages'      => ['GET /messages/conversations', 'GET /messages/:username', 'POST /messages/:username', 'POST /messages/typing'],
                'users'         => ['GET /users/:username', 'GET /users/:username/posts', 'GET /users/:username/friends', 'POST /friends/request/:username', 'POST /friends/respond'],
                'discovery'     => ['GET /notifications', 'POST /notifications/mark-read', 'GET /search', 'GET /trends', 'GET /hashtags/:tag']
            ]
        ], 200);
    }

    // --- Authentication ---
    if ($path === '/auth/login' && $method === 'POST') {
        AuthController::login($con);
    }
    if ($path === '/auth/register' && $method === 'POST') {
        AuthController::register($con);
    }
    if ($path === '/auth/me' && $method === 'GET') {
        $user = AuthMiddleware::authenticate($con);
        AuthController::me($con, $user);
    }

    // --- Posts & Feed ---
    if ($path === '/posts' && $method === 'GET') {
        $user = AuthMiddleware::authenticate($con);
        PostController::getFeed($con, $user);
    }
    if ($path === '/posts' && $method === 'POST') {
        $user = AuthMiddleware::authenticate($con);
        PostController::createPost($con, $user);
    }
    if ($path === '/posts/views' && $method === 'POST') {
        $user = AuthMiddleware::authenticate($con);
        PostController::recordViews($con, $user);
    }
    if (preg_match('#^/posts/([0-9]+)$#', $path, $m)) {
        $postId = (int)$m[1];
        if ($method === 'GET') {
            PostController::getPost($con, $postId, AuthMiddleware::optionalUser($con));
        } elseif ($method === 'DELETE') {
            PostController::deletePost($con, $postId, AuthMiddleware::authenticate($con));
        }
    }
    if (preg_match('#^/posts/([0-9]+)/react$#', $path, $m) && $method === 'POST') {
        PostController::react($con, (int)$m[1], AuthMiddleware::authenticate($con));
    }
    if (preg_match('#^/posts/([0-9]+)/save$#', $path, $m) && $method === 'POST') {
        PostController::toggleSave($con, (int)$m[1], AuthMiddleware::authenticate($con));
    }
    if (preg_match('#^/posts/([0-9]+)/repost$#', $path, $m) && $method === 'POST') {
        PostController::repost($con, (int)$m[1], AuthMiddleware::authenticate($con));
    }
    if (preg_match('#^/posts/([0-9]+)/poll/vote$#', $path, $m) && $method === 'POST') {
        PostController::votePoll($con, (int)$m[1], AuthMiddleware::authenticate($con));
    }

    // --- Messages & Chat ---
    if ($path === '/messages/conversations' && $method === 'GET') {
        MessageController::getConversations($con, AuthMiddleware::authenticate($con));
    }
    if ($path === '/messages/typing' && $method === 'POST') {
        MessageController::setTyping($con, AuthMiddleware::authenticate($con));
    }
    if (preg_match('#^/messages/([a-zA-Z0-9_.-]+)$#', $path, $m)) {
        $otherUser = $m[1];
        if ($method === 'GET') {
            MessageController::getMessages($con, $otherUser, AuthMiddleware::authenticate($con));
        } elseif ($method === 'POST') {
            MessageController::sendMessage($con, $otherUser, AuthMiddleware::authenticate($con));
        }
    }

    // --- Users & Friends ---
    if (preg_match('#^/users/([a-zA-Z0-9_.-]+)$#', $path, $m) && $method === 'GET') {
        UserController::getProfile($con, $m[1], AuthMiddleware::optionalUser($con));
    }
    if (preg_match('#^/users/([a-zA-Z0-9_.-]+)/posts$#', $path, $m) && $method === 'GET') {
        UserController::getUserPosts($con, $m[1], AuthMiddleware::optionalUser($con));
    }
    if (preg_match('#^/users/([a-zA-Z0-9_.-]+)/friends$#', $path, $m) && $method === 'GET') {
        UserController::getFriends($con, $m[1]);
    }
    if (preg_match('#^/friends/request/([a-zA-Z0-9_.-]+)$#', $path, $m) && $method === 'POST') {
        UserController::sendFriendRequest($con, $m[1], AuthMiddleware::authenticate($con));
    }
    if ($path === '/friends/respond' && $method === 'POST') {
        UserController::respondFriendRequest($con, AuthMiddleware::authenticate($con));
    }

    // --- Notifications, Search & Trends ---
    if ($path === '/notifications' && $method === 'GET') {
        DiscoveryController::getNotifications($con, AuthMiddleware::authenticate($con));
    }
    if ($path === '/notifications/mark-read' && $method === 'POST') {
        DiscoveryController::markNotificationsRead($con, AuthMiddleware::authenticate($con));
    }
    if ($path === '/search' && $method === 'GET') {
        DiscoveryController::search($con, AuthMiddleware::optionalUser($con));
    }
    if ($path === '/trends' && $method === 'GET') {
        DiscoveryController::getTrends($con);
    }
    if (preg_match('#^/hashtags/([a-zA-Z0-9_]+)$#', $path, $m) && $method === 'GET') {
        DiscoveryController::getHashtagPosts($con, $m[1], AuthMiddleware::optionalUser($con));
    }

    // Route not found
    Response::error("Endpoint not found: $method $path", 404);

} catch (Throwable $e) {
    error_log("API Error: " . $e->getMessage() . " in " . $e->getFile() . ":" . $e->getLine());
    Response::error("Internal server error: " . $e->getMessage(), 500);
}
