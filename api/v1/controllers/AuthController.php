<?php
require_once __DIR__ . '/../services/Response.php';
require_once __DIR__ . '/../services/JWT.php';

class AuthController {
    /**
     * POST /api/v1/auth/login
     */
    public static function login(mysqli $con): void {
        $body = Response::getBody();
        $login = trim($body['email'] ?? $body['username'] ?? $body['login'] ?? $body['log_email'] ?? '');
        $password = (string)($body['password'] ?? $body['log_password'] ?? '');

        if (empty($login) || empty($password)) {
            Response::error('Email or username and password are required', 422);
        }

        $stmt = $con->prepare("SELECT * FROM users WHERE email = ? OR username = ? LIMIT 1");
        $stmt->bind_param("ss", $login, $login);
        $stmt->execute();
        $result = $stmt->get_result();
        $user = $result->fetch_assoc();
        $stmt->close();

        if (!$user) {
            Response::error('Invalid credentials', 401);
        }

        $hashedPassword = $user['password'];
        $passwordMatches = password_verify($password, $hashedPassword);

        // Fallback for md5 or plaintext legacy passwords with auto-upgrade
        if (!$passwordMatches && (md5($password) === $hashedPassword || $password === $hashedPassword)) {
            $passwordMatches = true;
            $newHash = password_hash($password, PASSWORD_BCRYPT);
            $upgradeStmt = $con->prepare('UPDATE users SET password = ? WHERE id = ?');
            if ($upgradeStmt) {
                $userId = (int)$user['id'];
                $upgradeStmt->bind_param('si', $newHash, $userId);
                $upgradeStmt->execute();
                $upgradeStmt->close();
            }
        }

        if (!$passwordMatches) {
            Response::error('Invalid email or password', 401);
        }

        if ($user['user_closed'] === 'yes') {
            Response::error('Invalid credentials or account closed', 401);
        }

        $username = $user['username'];
        $token = JWT::encode([
            'sub'       => $username,
            'user_id'   => (int)$user['id']
        ]);

        Response::json([
            'token'      => $token,
            'token_type' => 'Bearer',
            'expires_in' => 2592000,
            'user'       => [
                'id'          => (int)$user['id'],
                'username'    => $user['username'],
                'first_name'  => $user['first_name'],
                'last_name'   => $user['last_name'],
                'email'       => $user['email'],
                'profile_pic' => $user['profile_pic'],
                'num_posts'   => (int)$user['num_posts'],
                'num_likes'   => (int)$user['num_likes']
            ]
        ], 200);
    }

    /**
     * POST /api/v1/auth/register
     */
    public static function register(mysqli $con): void {
        $body = Response::getBody();

        $firstName = strip_tags(trim($body['first_name'] ?? $body['reg_fname'] ?? ''));
        $lastName  = strip_tags(trim($body['last_name'] ?? $body['reg_lname'] ?? ''));
        $rawEmail  = trim($body['email'] ?? $body['reg_email'] ?? '');
        $email     = filter_var($rawEmail, FILTER_VALIDATE_EMAIL);
        $password  = (string)($body['password'] ?? $body['reg_password'] ?? '');

        $emailConfirm    = $body['reg_email2'] ?? $body['email_confirmation'] ?? null;
        $passwordConfirm = $body['reg_password2'] ?? $body['password_confirmation'] ?? null;

        $errors = [];
        if (strlen($firstName) < 2 || strlen($firstName) > 25) {
            $errors['first_name'] = 'First name must be between 2 and 25 characters';
        }
        if (strlen($lastName) < 2 || strlen($lastName) > 25) {
            $errors['last_name'] = 'Last name must be between 2 and 25 characters';
        }
        if (!$email) {
            $errors['email'] = 'Invalid email address';
        } elseif ($emailConfirm !== null && trim((string)$emailConfirm) !== $rawEmail) {
            $errors['email_confirmation'] = 'Emails do not match';
        }
        if (strlen($password) < 5) {
            $errors['password'] = 'Password must be at least 5 characters long';
        } elseif ($passwordConfirm !== null && (string)$passwordConfirm !== $password) {
            $errors['password_confirmation'] = 'Passwords do not match';
        }

        if (!empty($errors)) {
            Response::error('Validation failed', 422, $errors);
        }

        // Check if email already registered
        $stmt = $con->prepare("SELECT id FROM users WHERE email = ?");
        $stmt->bind_param("s", $email);
        $stmt->execute();
        $stmt->store_result();
        if ($stmt->num_rows > 0) {
            $stmt->close();
            Response::error('Email is already registered', 409, ['email' => 'Email already in use']);
        }
        $stmt->close();

        // Generate clean username
        $baseUsername = strtolower($firstName . "_" . $lastName);
        $baseUsername = preg_replace('/[^a-z0-9_]/', '', $baseUsername);
        $username = $baseUsername;
        $i = 0;
        while (true) {
            $checkStmt = $con->prepare("SELECT id FROM users WHERE username = ?");
            $checkStmt->bind_param("s", $username);
            $checkStmt->execute();
            $checkStmt->store_result();
            if ($checkStmt->num_rows === 0) {
                $checkStmt->close();
                break;
            }
            $checkStmt->close();
            $i++;
            $username = $baseUsername . "_" . $i;
        }

        // Default avatar
        $defaults = [
            'assets/images/profile_pics/defaults/head_deep_blue.png',
            'assets/images/profile_pics/defaults/head_emerald.png',
            'assets/images/profile_pics/defaults/head_sun_flower.png',
            'assets/images/profile_pics/defaults/head_turquoise.png',
            'assets/images/profile_pics/defaults/head_wet_asphalt.png'
        ];
        $profilePic = $defaults[array_rand($defaults)];

        $passwordHash = password_hash($password, PASSWORD_BCRYPT);
        $signupDate = date("Y-m-d");

        $insertStmt = $con->prepare("INSERT INTO users (first_name, last_name, username, email, password, signup_date, profile_pic, num_posts, num_likes, user_closed, friend_array) VALUES (?, ?, ?, ?, ?, ?, ?, 0, 0, 'no', ',')");
        $insertStmt->bind_param("sssssss", $firstName, $lastName, $username, $email, $passwordHash, $signupDate, $profilePic);
        if (!$insertStmt->execute()) {
            $insertStmt->close();
            Response::error('Could not create account', 500);
        }
        $newId = $insertStmt->insert_id;
        $insertStmt->close();

        $token = JWT::encode([
            'sub'     => $username,
            'user_id' => $newId
        ]);

        Response::json([
            'token'      => $token,
            'token_type' => 'Bearer',
            'expires_in' => 2592000,
            'user'       => [
                'id'          => $newId,
                'username'    => $username,
                'first_name'  => $firstName,
                'last_name'   => $lastName,
                'email'       => $email,
                'profile_pic' => $profilePic,
                'num_posts'   => 0,
                'num_likes'   => 0
            ]
        ], 201);
    }

    /**
     * GET /api/v1/auth/me
     */
    public static function me(mysqli $con, array $currentUser): void {
        $username = $currentUser['username'];
        $userObj = new User($con, $username);

        $unreadMsgs  = $userObj->getNumberOfFriendRequests(); // or messages
        $unreadReqs  = $userObj->getNumberOfFriendRequests();
        $friendsList = $userObj->getFriendsList();

        // Live unread messages count
        $msgQ = mysqli_query($con, "SELECT COUNT(*) as unread FROM messages WHERE user_to='$username' AND opened='no' AND deleted='no'");
        $msgRow = mysqli_fetch_assoc($msgQ);
        $numUnreadMsgs = (int)($msgRow['unread'] ?? 0);

        // Live unread notifications count
        $notifQ = mysqli_query($con, "SELECT COUNT(*) as unread FROM notifications WHERE user_to='$username' AND opened='no'");
        $notifRow = mysqli_fetch_assoc($notifQ);
        $numUnreadNotifs = (int)($notifRow['unread'] ?? 0);

        Response::json([
            'user' => [
                'id'            => (int)$currentUser['id'],
                'username'      => $currentUser['username'],
                'first_name'    => $currentUser['first_name'],
                'last_name'     => $currentUser['last_name'],
                'email'         => $currentUser['email'],
                'profile_pic'   => $currentUser['profile_pic'],
                'num_posts'     => (int)$currentUser['num_posts'],
                'num_likes'     => (int)$currentUser['num_likes'],
                'friends_count' => count($friendsList),
                'counts'        => [
                    'unread_messages'      => $numUnreadMsgs,
                    'unread_notifications' => $numUnreadNotifs,
                    'pending_requests'     => (int)$unreadReqs
                ]
            ]
        ], 200);
    }

    /**
     * POST /api/v1/auth/refresh
     * Refresh active JWT token without re-login
     */
    public static function refresh(mysqli $con, array $currentUser): void {
        $username = $currentUser['username'];
        $q = mysqli_query($con, "SELECT id, username, email, first_name, last_name, user_closed FROM users WHERE username='$username'");
        $user = mysqli_fetch_assoc($q);

        if (!$user || $user['user_closed'] === 'yes') {
            Response::error('User account is closed or not found', 401);
        }

        $token = JWT::encode([
            'sub'      => $user['username'],
            'user_id'  => (int)$user['id'],
            'username' => $user['username']
        ]);

        Response::json([
            'token'     => $token,
            'token_type'=> 'Bearer',
            'expires_in'=> 30 * 24 * 60 * 60,
            'user'      => [
                'id'         => (int)$user['id'],
                'username'   => $user['username'],
                'name'       => trim($user['first_name'] . ' ' . $user['last_name']),
                'email'      => $user['email']
            ]
        ], 200);
    }

    /**
     * POST /api/v1/auth/logout
     * Log out current device session
     */
    public static function logout(mysqli $con, array $currentUser): void {
        $username = $currentUser['username'];
        $body = Response::getBody();
        $deviceToken = trim($body['device_token'] ?? '');

        if (!empty($deviceToken)) {
            $escaped = mysqli_real_escape_string($con, $deviceToken);
            mysqli_query($con, "DELETE FROM device_tokens WHERE username='$username' AND token='$escaped'");
        }

        // Revoke current JWT token
        $bearer = AuthMiddleware::getBearerToken();
        if ($bearer) {
            $payload = JWT::decode($bearer);
            if ($payload && !empty($payload['jti'])) {
                $jti = (string)$payload['jti'];
                $expiresAt = date('Y-m-d H:i:s', (int)($payload['exp'] ?? (time() + 2592000)));
                $stmt = @$con->prepare("INSERT IGNORE INTO revoked_tokens (jti, expires_at) VALUES (?, ?)");
                if ($stmt) {
                    $stmt->bind_param("ss", $jti, $expiresAt);
                    $stmt->execute();
                    $stmt->close();
                }
                @mysqli_query($con, "DELETE FROM revoked_tokens WHERE expires_at < NOW()");
            }
        }

        Response::json([
            'message' => 'Logged out successfully',
            'status'  => 'logged_out'
        ], 200);
    }

    /**
     * POST /api/v1/auth/forgot-password
     * Request password reset token
     */
    public static function forgotPassword(mysqli $con): void {
        $body = Response::getBody();
        $email = filter_var(trim($body['email'] ?? ''), FILTER_VALIDATE_EMAIL);

        if (!$email) {
            Response::error('A valid email address is required', 422);
        }

        $emailEscaped = mysqli_real_escape_string($con, $email);
        $userQ = mysqli_query($con, "SELECT id, username FROM users WHERE email='$emailEscaped' AND user_closed='no'");

        if (mysqli_num_rows($userQ) > 0) {
            // Generate secure reset token
            $resetToken = bin2hex(random_bytes(32));
            $expiresAt = date("Y-m-d H:i:s", time() + 3600); // 1 hour
            $createdAt = date("Y-m-d H:i:s");

            mysqli_query($con, "INSERT INTO password_resets (email, token, expires_at, created_at) VALUES ('$emailEscaped', '$resetToken', '$expiresAt', '$createdAt')");
        }

        // Always return success for security (prevent email enumeration)
        Response::json([
            'message'          => 'If an account exists with that email, password reset instructions have been generated.',
            'reset_token_sent' => true
        ], 200);
    }

    /**
     * POST /api/v1/auth/reset-password
     * Consume a password reset token and update password
     */
    public static function resetPassword(mysqli $con): void {
        $body = Response::getBody();
        $token = trim($body['token'] ?? '');
        $newPassword = (string)($body['new_password'] ?? $body['password'] ?? '');

        if (empty($token) || empty($newPassword)) {
            Response::error('Token and new password are required', 422);
        }

        if (strlen($newPassword) < 5) {
            Response::error('New password must be at least 5 characters', 422);
        }

        $tokenEscaped = mysqli_real_escape_string($con, $token);
        $now = date("Y-m-d H:i:s");

        $q = mysqli_query($con, "SELECT id, email FROM password_resets WHERE token='$tokenEscaped' AND expires_at > '$now' LIMIT 1");
        $resetRow = mysqli_fetch_assoc($q);

        if (!$resetRow) {
            Response::error('Invalid or expired password reset token', 400);
        }

        $email = $resetRow['email'];
        $newHash = password_hash($newPassword, PASSWORD_BCRYPT);
        $newMd5 = md5($newPassword); // For legacy fallback compatibility

        // Update password in users table
        $updateQ = mysqli_query($con, "UPDATE users SET password='$newHash' WHERE email='$email'");
        if (!$updateQ) {
            Response::error('Failed to update password in database', 500);
        }

        // Delete used token
        mysqli_query($con, "DELETE FROM password_resets WHERE email='$email'");

        Response::json([
            'message' => 'Password has been reset successfully. You can now log in with your new password.',
            'status'  => 'password_reset_success'
        ], 200);
    }
}
