<?php
require_once __DIR__ . '/../services/JWT.php';
require_once __DIR__ . '/../services/Response.php';

class AuthMiddleware {
    /**
     * Extract bearer token from Authorization header or environment
     */
    public static function getBearerToken(): ?string {
        $header = null;
        if (isset($_SERVER['HTTP_AUTHORIZATION'])) {
            $header = trim($_SERVER['HTTP_AUTHORIZATION']);
        } elseif (isset($_SERVER['REDIRECT_HTTP_AUTHORIZATION'])) {
            $header = trim($_SERVER['REDIRECT_HTTP_AUTHORIZATION']);
        } elseif (function_exists('getallheaders')) {
            $headers = getallheaders();
            foreach ($headers as $key => $val) {
                if (strtolower($key) === 'authorization') {
                    $header = trim($val);
                    break;
                }
            }
        }

        if ($header && preg_match('/Bearer\s(\S+)/i', $header, $matches)) {
            return $matches[1];
        }

        // Optional query param token fallback (useful for image previews/downloads)
        if (!empty($_GET['token'])) {
            return trim($_GET['token']);
        }

        return null;
    }

    /**
     * Check whether a decoded JWT's jti has been revoked
     */
    private static function isTokenRevoked(mysqli $con, array $payload): bool {
        if (empty($payload['jti'])) {
            return false;
        }
        $stmt = @$con->prepare("SELECT 1 FROM revoked_tokens WHERE jti = ? LIMIT 1");
        if (!$stmt) {
            return false;
        }
        $jti = (string)$payload['jti'];
        $stmt->bind_param("s", $jti);
        $stmt->execute();
        $stmt->store_result();
        $revoked = $stmt->num_rows > 0;
        $stmt->close();
        return $revoked;
    }

    /**
     * Enforce authentication. Returns user data array on success, stops with 401 on failure.
     */
    public static function authenticate(mysqli $con): array {
        $token = self::getBearerToken();
        if (!$token) {
            Response::error('Unauthorized: Missing Bearer token in Authorization header', 401);
        }

        $payload = JWT::decode($token);
        if (!$payload || empty($payload['sub'])) {
            Response::error('Unauthorized: Invalid or expired token', 401);
        }

        if (self::isTokenRevoked($con, $payload)) {
            Response::error('Unauthorized: Invalid or expired token', 401);
        }

        $username = mysqli_real_escape_string($con, $payload['sub']);
        $stmt = $con->prepare("SELECT id, first_name, last_name, username, email, profile_pic, num_posts, num_likes, user_closed, signup_date FROM users WHERE username = ?");
        $stmt->bind_param("s", $username);
        $stmt->execute();
        $result = $stmt->get_result();
        $user = $result->fetch_assoc();
        $stmt->close();

        if (!$user) {
            Response::error('Unauthorized: User no longer exists', 401);
        }

        if ($user['user_closed'] === 'yes') {
            Response::error('Unauthorized: This account has been closed', 403);
        }

        return $user;
    }

    /**
     * Optional authentication for endpoints that support anonymous view with personalization
     */
    public static function optionalUser(mysqli $con): ?array {
        $token = self::getBearerToken();
        if (!$token) {
            return null;
        }

        $payload = JWT::decode($token);
        if (!$payload || empty($payload['sub']) || self::isTokenRevoked($con, $payload)) {
            return null;
        }

        $username = mysqli_real_escape_string($con, $payload['sub']);
        $stmt = $con->prepare("SELECT id, first_name, last_name, username, email, profile_pic, num_posts, num_likes, user_closed, signup_date FROM users WHERE username = ? AND user_closed = 'no'");
        $stmt->bind_param("s", $username);
        $stmt->execute();
        $result = $stmt->get_result();
        $user = $result->fetch_assoc();
        $stmt->close();

        return $user ?: null;
    }
}
