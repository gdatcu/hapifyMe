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
        $pinQ = mysqli_query($con, "SELECT * FROM posts WHERE added_by='$username' AND pinned=1 AND deleted='no' LIMIT 1");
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
            WHERE (added_by='$username' AND user_to='none') 
               OR user_to='$username' 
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
        $userObj = new User($con, $username);
        $userObj->sendRequest($targetUsername);

        Response::json(['message' => 'Friend request sent successfully', 'status' => 'sent'], 200);
    }

    /**
     * POST /api/v1/friends/respond
     */
    public static function respondFriendRequest(mysqli $con, array $currentUser): void {
        $body = Response::getBody();
        $fromUser = mysqli_real_escape_string($con, trim($body['from_user'] ?? ''));
        $action = strtolower(trim($body['action'] ?? 'accept')); // accept or reject

        if (empty($fromUser)) {
            Response::error('from_user is required', 422);
        }

        $username = $currentUser['username'];
        $userObj = new User($con, $username);

        if ($action === 'accept') {
            // Delete request and add friends to both lists
            mysqli_query($con, "DELETE FROM friend_requests WHERE user_to='$username' AND user_from='$fromUser'");
            
            // Add friend to user
            $q1 = mysqli_query($con, "SELECT friend_array FROM users WHERE username='$username'");
            $r1 = mysqli_fetch_assoc($q1);
            $newArr1 = $r1['friend_array'] . $fromUser . ",";
            mysqli_query($con, "UPDATE users SET friend_array='$newArr1' WHERE username='$username'");

            // Add user to friend
            $q2 = mysqli_query($con, "SELECT friend_array FROM users WHERE username='$fromUser'");
            $r2 = mysqli_fetch_assoc($q2);
            $newArr2 = $r2['friend_array'] . $username . ",";
            mysqli_query($con, "UPDATE users SET friend_array='$newArr2' WHERE username='$fromUser'");

            Response::json(['message' => 'Friend request accepted', 'status' => 'friends'], 200);
        } else {
            mysqli_query($con, "DELETE FROM friend_requests WHERE user_to='$username' AND user_from='$fromUser'");
            Response::json(['message' => 'Friend request declined', 'status' => 'declined'], 200);
        }
    }
}
