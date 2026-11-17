<?php
require_once __DIR__ . '/../services/Response.php';

class UserController {
    /**
     * GET /api/v1/users/:username
     */
    public static function getProfile(mysqli $con, string $username, ?array $currentUser): void {
        $username = mysqli_real_escape_string($con, $username);
        $uQ = mysqli_query($con, "SELECT id, first_name, last_name, username, profile_pic, num_posts, num_likes, user_closed, signup_date FROM users WHERE username='$username'");
        $user = mysqli_fetch_assoc($uQ);

        if (!$user) {
            Response::error('User not found', 404);
        }

        $userObj = new User($con, $username);
        $friendsList = $userObj->getFriendsList();

        $loggedUser = $currentUser ? $currentUser['username'] : null;
        $isSelf = ($loggedUser === $username);
        $isFriend = false;
        $requestSent = false;
        $requestReceived = false;
        $mutualFriends = 0;

        if ($loggedUser && !$isSelf) {
            $loggedUserObj = new User($con, $loggedUser);
            $isFriend = $loggedUserObj->isFriend($username);
            $requestSent = $loggedUserObj->didSendRequest($username);
            $requestReceived = $loggedUserObj->didReceiveRequest($username);
            $mutualFriends = $loggedUserObj->getMutualFriends($username);
        }

        // Check for pinned post
        $pinnedPost = null;
        $pinQ = mysqli_query($con, "SELECT * FROM posts WHERE added_by='$username' AND (pinned='yes' OR pinned=1) AND deleted='no' LIMIT 1");
        if ($pinRow = mysqli_fetch_assoc($pinQ)) {
            $pinnedPost = PostController::formatPostRow($con, $pinRow, $loggedUser);
        }

        Response::json([
            'id'             => (int)$user['id'],
            'username'       => $user['username'],
            'first_name'     => $user['first_name'],
            'last_name'      => $user['last_name'],
            'name'           => trim($user['first_name'] . ' ' . $user['last_name']),
            'profile_pic'    => $user['profile_pic'],
            'num_posts'      => (int)$user['num_posts'],
            'num_likes'      => (int)$user['num_likes'],
            'friends_count'  => count($friendsList),
            'signup_date'    => $user['signup_date'],
            'is_closed'      => ($user['user_closed'] === 'yes'),
            'relationship'   => [
                'is_self'          => $isSelf,
                'is_friend'        => $isFriend,
                'request_sent'     => $requestSent,
                'request_received' => $requestReceived,
                'mutual_friends'   => $mutualFriends
            ],
            'pinned_post'    => $pinnedPost
        ], 200);
    }

    /**
     * GET /api/v1/users/:username/posts
     */
    public static function getUserPosts(mysqli $con, string $username, ?array $currentUser): void {
        $username = mysqli_real_escape_string($con, $username);
        $page  = max(1, (int)($_GET['page'] ?? 1));
        $limit = min(50, max(1, (int)($_GET['limit'] ?? 10)));
        $offset = ($page - 1) * $limit;

        $loggedUser = $currentUser ? $currentUser['username'] : null;

        $q = mysqli_query($con, "
            SELECT * FROM posts 
            WHERE ((added_by='$username' AND user_to='none') 
               OR user_to='$username') 
               AND deleted='no' 
            ORDER BY pinned DESC, id DESC LIMIT $offset, $limit
        ");

        $posts = [];
        while ($row = mysqli_fetch_assoc($q)) {
            $posts[] = PostController::formatPostRow($con, $row, $loggedUser);
        }

        $hasMore = count($posts) === $limit;
        Response::paginate($posts, $page, $limit, null, $hasMore);
    }

    /**
     * GET /api/v1/users/:username/friends
     */
    public static function getFriends(mysqli $con, string $username): void {
        $username = mysqli_real_escape_string($con, $username);
        $userObj = new User($con, $username);
        $friends = $userObj->getFriendsList();

        if (empty($friends)) {
            Response::json([], 200);
        }

        $escaped = array_map(function($u) use ($con) { return "'" . mysqli_real_escape_string($con, (string)$u) . "'"; }, $friends);
        $inClause = implode(",", $escaped);

        $q = mysqli_query($con, "SELECT id, first_name, last_name, username, profile_pic FROM users WHERE username IN ($inClause) AND user_closed='no'");
        $list = [];
        while ($row = mysqli_fetch_assoc($q)) {
            $list[] = [
                'id'          => (int)$row['id'],
                'username'    => $row['username'],
                'name'        => trim($row['first_name'] . ' ' . $row['last_name']),
                'profile_pic' => $row['profile_pic']
            ];
        }

        Response::json($list, 200);
    }

    /**
     * POST /api/v1/friends/request/:username
     */
    public static function sendFriendRequest(mysqli $con, string $targetUsername, array $currentUser): void {
        $username = $currentUser['username'];
        $targetUsername = trim($targetUsername);

        if ($targetUsername === $username) {
            Response::error('You cannot send a friend request to yourself', 422);
        }

        $targetEscaped = mysqli_real_escape_string($con, $targetUsername);
        $targetQ = mysqli_query($con, "SELECT id, user_closed FROM users WHERE username='$targetEscaped' LIMIT 1");
        $targetRow = $targetQ ? mysqli_fetch_assoc($targetQ) : null;
        if (!$targetRow || $targetRow['user_closed'] === 'yes') {
            Response::error('User not found', 404);
        }

        $userObj = new User($con, $username);
        if ($userObj->isFriend($targetUsername)) {
            Response::error('You are already friends with this user', 409);
        }
        if ($userObj->didSendRequest($targetUsername)) {
            Response::error('Friend request already sent', 409);
        }
        if ($userObj->didReceiveRequest($targetUsername)) {
            Response::error('This user has already sent you a friend request', 409);
        }

        $userObj->sendRequest($targetUsername);

        Response::json(['message' => 'Friend request sent successfully', 'status' => 'sent'], 200);
    }

    /**
     * POST /api/v1/friends/respond
     */
    public static function respondFriendRequest(mysqli $con, array $currentUser): void {
        $body = Response::getBody();
        $fromUser = mysqli_real_escape_string($con, trim($body['from_user'] ?? ''));
        $action = strtolower(trim((string)($body['action'] ?? 'accept')));

        if (empty($fromUser)) {
            Response::error('from_user is required', 422);
        }

        if (!in_array($action, ['accept', 'reject', 'decline'], true)) {
            Response::error('Invalid action. Allowed: accept, decline, reject', 422);
        }

        $username = $currentUser['username'];
        $reqQ = mysqli_query($con, "SELECT id FROM friend_requests WHERE user_to='$username' AND user_from='$fromUser' LIMIT 1");
        if (!$reqQ || mysqli_num_rows($reqQ) === 0) {
            Response::error('No pending friend request from this user', 404);
        }

        if ($action === 'accept') {
            // Delete request and add friends to both lists
            mysqli_query($con, "DELETE FROM friend_requests WHERE user_to='$username' AND user_from='$fromUser'");
            
            // Add friend to user if not already present
            $q1 = mysqli_query($con, "SELECT friend_array FROM users WHERE username='$username'");
            $r1 = mysqli_fetch_assoc($q1);
            $arr1 = $r1['friend_array'] ?? ',';
            if (strpos($arr1, ',' . $fromUser . ',') === false) {
                $newArr1 = mysqli_real_escape_string($con, $arr1 . $fromUser . ",");
                mysqli_query($con, "UPDATE users SET friend_array='$newArr1' WHERE username='$username'");
            }

            // Add user to friend if not already present
            $q2 = mysqli_query($con, "SELECT friend_array FROM users WHERE username='$fromUser'");
            $r2 = mysqli_fetch_assoc($q2);
            $arr2 = $r2['friend_array'] ?? ',';
            if (strpos($arr2, ',' . $username . ',') === false) {
                $newArr2 = mysqli_real_escape_string($con, $arr2 . $username . ",");
                mysqli_query($con, "UPDATE users SET friend_array='$newArr2' WHERE username='$fromUser'");
            }

            Response::json(['message' => 'Friend request accepted', 'status' => 'friends'], 200);
        } else {
            mysqli_query($con, "DELETE FROM friend_requests WHERE user_to='$username' AND user_from='$fromUser'");
            Response::json(['message' => 'Friend request declined', 'status' => 'declined'], 200);
        }
    }

    /**
     * PUT /api/v1/users/profile
     * Update current user's profile details and/or password
     */
    public static function updateProfile(mysqli $con, array $currentUser): void {
        $username = $currentUser['username'];
        $body = Response::getBody();

        // 1. Details update (first_name, last_name, email)
        $firstName = isset($body['first_name']) ? mysqli_real_escape_string($con, trim($body['first_name'])) : null;
        $lastName  = isset($body['last_name']) ? mysqli_real_escape_string($con, trim($body['last_name'])) : null;
        $email     = isset($body['email']) ? mysqli_real_escape_string($con, trim($body['email'])) : null;

        $updates = [];
        if ($firstName !== null) {
            if (strlen($firstName) < 2 || strlen($firstName) > 25) {
                Response::error('First name must be between 2 and 25 characters', 422);
            }
            $updates[] = "first_name='$firstName'";
        }

        if ($lastName !== null) {
            if (strlen($lastName) < 2 || strlen($lastName) > 25) {
                Response::error('Last name must be between 2 and 25 characters', 422);
            }
            $updates[] = "last_name='$lastName'";
        }

        if ($email !== null) {
            if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
                Response::error('Invalid email format', 422);
            }
            $emailCheck = mysqli_query($con, "SELECT username FROM users WHERE email='$email' AND username != '$username'");
            if (mysqli_num_rows($emailCheck) > 0) {
                Response::error('Email is already in use by another account', 409);
            }
            $updates[] = "email='$email'";
        }

        // 2. Password update
        $oldPassword = $body['old_password'] ?? null;
        $newPassword = $body['new_password'] ?? null;

        if ($newPassword !== null) {
            if (empty($oldPassword)) {
                Response::error('Old password is required to change password', 422);
            }
            $pwQ = mysqli_query($con, "SELECT password FROM users WHERE username='$username'");
            $pwRow = mysqli_fetch_assoc($pwQ);
            $storedHash = $pwRow['password'] ?? '';
            $matches = password_verify((string)$oldPassword, $storedHash)
                || md5((string)$oldPassword) === $storedHash
                || (string)$oldPassword === $storedHash;
            if (!$matches) {
                Response::error('Current password is incorrect', 401);
            }
            if (strlen((string)$newPassword) < 5) {
                Response::error('New password must be at least 5 characters', 422);
            }
            $newHash = mysqli_real_escape_string($con, password_hash((string)$newPassword, PASSWORD_BCRYPT));
            $updates[] = "password='$newHash'";
        }

        if (empty($updates)) {
            Response::error('No fields provided for update', 422);
        }

        $sql = "UPDATE users SET " . implode(', ', $updates) . " WHERE username='$username'";
        if (!mysqli_query($con, $sql)) {
            Response::error('Failed to update profile: ' . mysqli_error($con), 500);
        }

        // Fetch refreshed user record
        $refreshedQ = mysqli_query($con, "SELECT id, first_name, last_name, username, email, profile_pic, num_posts, num_likes FROM users WHERE username='$username'");
        $refreshed = mysqli_fetch_assoc($refreshedQ);

        Response::json([
            'message' => 'Profile updated successfully',
            'user'    => [
                'id'          => (int)$refreshed['id'],
                'username'    => $refreshed['username'],
                'first_name'  => $refreshed['first_name'],
                'last_name'   => $refreshed['last_name'],
                'name'        => trim($refreshed['first_name'] . ' ' . $refreshed['last_name']),
                'email'       => $refreshed['email'],
                'profile_pic' => $refreshed['profile_pic']
            ]
        ], 200);
    }

    /**
     * GET /api/v1/friends/requests
     * Fetch pending incoming and outgoing friend requests
     */
    public static function getFriendRequests(mysqli $con, array $currentUser): void {
        $username = $currentUser['username'];
        $userObj = new User($con, $username);

        // 1. Incoming requests
        $inQ = mysqli_query($con, "SELECT id, user_from FROM friend_requests WHERE user_to='$username' ORDER BY id DESC");
        $incoming = [];
        while ($row = mysqli_fetch_assoc($inQ)) {
            $from = $row['user_from'];
            $fObj = new User($con, $from);
            $incoming[] = [
                'request_id'     => (int)$row['id'],
                'username'       => $from,
                'name'           => $fObj->getFirstAndLastName(),
                'profile_pic'    => $fObj->getProfilePic(),
                'mutual_friends' => $userObj->getMutualFriends($from)
            ];
        }

        // 2. Outgoing requests
        $outQ = mysqli_query($con, "SELECT id, user_to FROM friend_requests WHERE user_from='$username' ORDER BY id DESC");
        $outgoing = [];
        while ($row = mysqli_fetch_assoc($outQ)) {
            $to = $row['user_to'];
            $tObj = new User($con, $to);
            $outgoing[] = [
                'request_id'     => (int)$row['id'],
                'username'       => $to,
                'name'           => $tObj->getFirstAndLastName(),
                'profile_pic'    => $tObj->getProfilePic(),
                'mutual_friends' => $userObj->getMutualFriends($to)
            ];
        }

        Response::json([
            'incoming' => $incoming,
            'outgoing' => $outgoing,
            'total_incoming' => count($incoming),
            'total_outgoing' => count($outgoing)
        ], 200);
    }

    /**
     * POST /api/v1/friends/cancel/:username
     */
    public static function cancelFriendRequest(mysqli $con, string $targetUsername, array $currentUser): void {
        $username = $currentUser['username'];
        $userObj = new User($con, $username);
        $userObj->cancelRequest($targetUsername);

        Response::json([
            'message' => 'Friend request cancelled successfully',
            'status'  => 'cancelled',
            'is_friend_request_sent' => false
        ], 200);
    }

    /**
     * POST /api/v1/friends/remove/:username
     */
    public static function removeFriend(mysqli $con, string $targetUsername, array $currentUser): void {
        $username = $currentUser['username'];
        $userObj = new User($con, $username);
        $userObj->removeFriend($targetUsername);

        Response::json([
            'message' => 'Friend removed successfully',
            'status'  => 'removed',
            'is_friend' => false
        ], 200);
    }

    /**
     * POST /api/v1/users/close-account
     */
    public static function closeAccount(mysqli $con, array $currentUser): void {
        $username = $currentUser['username'];
        mysqli_query($con, "UPDATE users SET user_closed='yes' WHERE username='$username'");

        Response::json([
            'message' => 'Account closed successfully',
            'status'  => 'closed'
        ], 200);
    }

    /**
     * GET /api/v1/users/:username/mutual-friends
     * Get detailed list of mutual friends between current user and target user
     */
    public static function getMutualFriendsList(mysqli $con, string $targetUsername, array $currentUser): void {
        $username = $currentUser['username'];
        $targetUsername = mysqli_real_escape_string($con, $targetUsername);

        $targetObj = new User($con, $targetUsername);
        $userObj = new User($con, $username);

        $myFriends = $userObj->getFriendsList();
        $theirFriends = $targetObj->getFriendsList();

        $mutualUsernames = array_values(array_intersect($myFriends, $theirFriends));

        if (empty($mutualUsernames)) {
            Response::json([
                'target_username' => $targetUsername,
                'mutual_count'    => 0,
                'mutual_friends'  => []
            ], 200);
        }

        $escaped = array_map(function($u) use ($con) { return "'" . mysqli_real_escape_string($con, (string)$u) . "'"; }, $mutualUsernames);
        $inClause = implode(",", $escaped);

        $q = mysqli_query($con, "SELECT id, first_name, last_name, username, profile_pic FROM users WHERE username IN ($inClause) AND user_closed='no'");
        $mutualList = [];
        while ($row = mysqli_fetch_assoc($q)) {
            $mutualList[] = [
                'id'          => (int)$row['id'],
                'username'    => $row['username'],
                'name'        => trim($row['first_name'] . ' ' . $row['last_name']),
                'profile_pic' => $row['profile_pic']
            ];
        }

        Response::json([
            'target_username' => $targetUsername,
            'mutual_count'    => count($mutualList),
            'mutual_friends'  => $mutualList
        ], 200);
    }
}
