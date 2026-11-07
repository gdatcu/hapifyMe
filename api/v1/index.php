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
require_once __DIR__ . '/controllers/CommentController.php';
require_once __DIR__ . '/controllers/MessageController.php';
require_once __DIR__ . '/controllers/UserController.php';
require_once __DIR__ . '/controllers/DiscoveryController.php';
require_once __DIR__ . '/controllers/UploadController.php';
require_once __DIR__ . '/controllers/LinkPreviewController.php';
require_once __DIR__ . '/controllers/DeviceController.php';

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
            'docs_url'=> '/api/v1/docs/',
            'endpoints' => [
                'auth'          => ['POST /auth/login', 'POST /auth/register', 'GET /auth/me', 'POST /auth/refresh', 'POST /auth/logout', 'POST /auth/forgot-password', 'POST /auth/reset-password'],
                'posts'         => ['GET /posts', 'POST /posts', 'GET /posts/:id', 'PUT /posts/:id', 'DELETE /posts/:id', 'POST /posts/:id/react', 'POST /posts/:id/save', 'GET /posts/saved', 'POST /posts/:id/repost', 'POST /posts/:id/poll/vote', 'POST /posts/:id/pin', 'POST /posts/views', 'GET /posts/:id/views', 'GET /posts/:id/reactions'],
                'comments'      => ['GET /posts/:id/comments', 'POST /posts/:id/comments', 'DELETE /comments/:id'],
                'messages'      => ['GET /messages/conversations', 'GET /messages/:username', 'POST /messages/:username', 'DELETE /messages/:id', 'POST /messages/:username/seen', 'POST /messages/typing'],
                'users'         => ['GET /users/:username', 'GET /users/:username/posts', 'GET /users/:username/friends', 'GET /users/:username/mutual-friends', 'PUT /users/profile', 'POST /users/profile/picture', 'POST /users/close-account'],
                'friends'       => ['GET /friends/requests', 'POST /friends/request/:username', 'POST /friends/cancel/:username', 'POST /friends/respond', 'POST /friends/remove/:username'],
                'discovery'     => ['GET /notifications', 'POST /notifications/mark-read', 'GET /search', 'GET /search/posts', 'GET /trends', 'GET /hashtags/:tag'],
                'media'         => ['POST /upload/media'],
                'links'         => ['GET /links/preview?url=...'],
                'devices'       => ['POST /devices/register', 'DELETE /devices/unregister'],
                'system'        => ['GET /health']
            ]
        ], 200);
    }

    // --- System Health Check ---
    if ($path === '/health' && $method === 'GET') {
        $start = microtime(true);
        $dbPing = @mysqli_ping($con);
        $latencyMs = round((microtime(true) - $start) * 1000, 2);
        Response::json([
            'status'      => $dbPing ? 'healthy' : 'degraded',
            'service'     => 'hapifyMe REST API v1',
            'database'    => $dbPing ? 'connected' : 'disconnected',
            'latency_ms'  => $latencyMs,
            'php_version' => PHP_VERSION,
            'timestamp'   => date('c')
        ], $dbPing ? 200 : 503);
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
    if ($path === '/auth/refresh' && $method === 'POST') {
        $user = AuthMiddleware::authenticate($con);
        AuthController::refresh($con, $user);
    }
    if ($path === '/auth/logout' && $method === 'POST') {
        $user = AuthMiddleware::authenticate($con);
        AuthController::logout($con, $user);
    }
    if ($path === '/auth/forgot-password' && $method === 'POST') {
        AuthController::forgotPassword($con);
    }
    if ($path === '/auth/reset-password' && $method === 'POST') {
        AuthController::resetPassword($con);
    }

    // --- Posts & Feed ---
    if ($path === '/posts/saved' && $method === 'GET') {
        $user = AuthMiddleware::authenticate($con);
        PostController::getSavedPosts($con, $user);
    }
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
        } elseif ($method === 'PUT') {
            PostController::editPost($con, $postId, AuthMiddleware::authenticate($con));
        } elseif ($method === 'DELETE') {
            PostController::deletePost($con, $postId, AuthMiddleware::authenticate($con));
        }
    }
    if (preg_match('#^/posts/([0-9]+)/pin$#', $path, $m) && $method === 'POST') {
        PostController::togglePin($con, (int)$m[1], AuthMiddleware::authenticate($con));
    }
    if (preg_match('#^/posts/([0-9]+)/views$#', $path, $m) && $method === 'GET') {
        PostController::getPostViews($con, (int)$m[1], AuthMiddleware::authenticate($con));
    }
    if (preg_match('#^/posts/([0-9]+)/reactions$#', $path, $m) && $method === 'GET') {
        PostController::getReactions($con, (int)$m[1], AuthMiddleware::optionalUser($con));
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

    // --- Comments ---
    if (preg_match('#^/posts/([0-9]+)/comments$#', $path, $m)) {
        $postId = (int)$m[1];
        if ($method === 'GET') {
            CommentController::getComments($con, $postId, AuthMiddleware::optionalUser($con));
        } elseif ($method === 'POST') {
            CommentController::createComment($con, $postId, AuthMiddleware::authenticate($con));
        }
    }
    if (preg_match('#^/comments/([0-9]+)$#', $path, $m) && $method === 'DELETE') {
        CommentController::deleteComment($con, (int)$m[1], AuthMiddleware::authenticate($con));
    }

    // --- Media & Uploads ---
    if ($path === '/upload/media' && $method === 'POST') {
        UploadController::uploadMedia($con, AuthMiddleware::authenticate($con));
    }
    if ($path === '/users/profile/picture' && $method === 'POST') {
        UploadController::updateProfilePicture($con, AuthMiddleware::authenticate($con));
    }

    // --- Messages & Chat ---
    if ($path === '/messages/conversations' && $method === 'GET') {
        MessageController::getConversations($con, AuthMiddleware::authenticate($con));
    }
    if ($path === '/messages/typing' && $method === 'POST') {
        MessageController::setTyping($con, AuthMiddleware::authenticate($con));
    }
    if (preg_match('#^/messages/([0-9]+)$#', $path, $m) && $method === 'DELETE') {
        MessageController::deleteMessage($con, (int)$m[1], AuthMiddleware::authenticate($con));
    }
    if (preg_match('#^/messages/([a-zA-Z0-9_.-]+)/seen$#', $path, $m) && $method === 'POST') {
        MessageController::markAsSeen($con, $m[1], AuthMiddleware::authenticate($con));
    }
    if (preg_match('#^/messages/([a-zA-Z0-9_.-]+)$#', $path, $m)) {
        $otherUser = $m[1];
        if ($method === 'GET') {
            MessageController::getMessages($con, $otherUser, AuthMiddleware::authenticate($con));
        } elseif ($method === 'POST') {
            MessageController::sendMessage($con, $otherUser, AuthMiddleware::authenticate($con));
        }
    }

    // --- Users & Profile Settings ---
    if ($path === '/users/profile' && ($method === 'PUT' || $method === 'POST')) {
        UserController::updateProfile($con, AuthMiddleware::authenticate($con));
    }
    if ($path === '/users/close-account' && $method === 'POST') {
        UserController::closeAccount($con, AuthMiddleware::authenticate($con));
    }
    if (preg_match('#^/users/([a-zA-Z0-9_.-]+)$#', $path, $m) && $method === 'GET') {
        UserController::getProfile($con, $m[1], AuthMiddleware::optionalUser($con));
    }
    if (preg_match('#^/users/([a-zA-Z0-9_.-]+)/posts$#', $path, $m) && $method === 'GET') {
        UserController::getUserPosts($con, $m[1], AuthMiddleware::optionalUser($con));
    }
    if (preg_match('#^/users/([a-zA-Z0-9_.-]+)/friends$#', $path, $m) && $method === 'GET') {
        UserController::getFriends($con, $m[1]);
    }
    if (preg_match('#^/users/([a-zA-Z0-9_.-]+)/mutual-friends$#', $path, $m) && $method === 'GET') {
        UserController::getMutualFriendsList($con, $m[1], AuthMiddleware::authenticate($con));
    }

    // --- Friendship Lifecycle ---
    if ($path === '/friends/requests' && $method === 'GET') {
        UserController::getFriendRequests($con, AuthMiddleware::authenticate($con));
    }
    if (preg_match('#^/friends/request/([a-zA-Z0-9_.-]+)$#', $path, $m) && $method === 'POST') {
        UserController::sendFriendRequest($con, $m[1], AuthMiddleware::authenticate($con));
    }
    if (preg_match('#^/friends/cancel/([a-zA-Z0-9_.-]+)$#', $path, $m) && $method === 'POST') {
        UserController::cancelFriendRequest($con, $m[1], AuthMiddleware::authenticate($con));
    }
    if (preg_match('#^/friends/remove/([a-zA-Z0-9_.-]+)$#', $path, $m) && $method === 'POST') {
        UserController::removeFriend($con, $m[1], AuthMiddleware::authenticate($con));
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
    if ($path === '/search/posts' && $method === 'GET') {
        DiscoveryController::searchPosts($con, AuthMiddleware::optionalUser($con));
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

    // --- Mobile Push Devices ---
    if ($path === '/devices/register' && $method === 'POST') {
        DeviceController::registerDevice($con, AuthMiddleware::authenticate($con));
    }
    if ($path === '/devices/unregister' && ($method === 'DELETE' || $method === 'POST')) {
        DeviceController::unregisterDevice($con, AuthMiddleware::authenticate($con));
    }

    // --- Link Previews ---
    if ($path === '/links/preview' && $method === 'GET') {
        LinkPreviewController::getPreview();
    }

    // Route not found
    Response::error("Endpoint not found: $method $path", 404);

} catch (Throwable $e) {
    error_log("API Error: " . $e->getMessage() . " in " . $e->getFile() . ":" . $e->getLine());
    Response::error("Internal server error: " . $e->getMessage(), 500);
}
