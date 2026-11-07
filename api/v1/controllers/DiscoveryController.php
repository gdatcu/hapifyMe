<?php
require_once __DIR__ . '/../services/Response.php';

class DiscoveryController {
    /**
     * GET /api/v1/notifications
     */
    public static function getNotifications(mysqli $con, array $currentUser): void {
        $username = $currentUser['username'];
        $page  = max(1, (int)($_GET['page'] ?? 1));
        $limit = min(50, max(1, (int)($_GET['limit'] ?? 20)));
        $offset = ($page - 1) * $limit;

        $q = mysqli_query($con, "SELECT * FROM notifications WHERE user_to='$username' ORDER BY id DESC LIMIT $offset, $limit");
        $notifications = [];
        while ($row = mysqli_fetch_assoc($q)) {
            $userFrom = $row['user_from'];
            $uQ = mysqli_query($con, "SELECT first_name, last_name, profile_pic FROM users WHERE username='$userFrom'");
            $uRow = mysqli_fetch_assoc($uQ);

            $notifications[] = [
                'id'         => (int)$row['id'],
                'user_from'  => [
                    'username' => $userFrom,
                    'name'     => $uRow ? trim($uRow['first_name'] . ' ' . $uRow['last_name']) : $userFrom,
                    'avatar'   => $uRow['profile_pic'] ?? ''
                ],
                'message'    => strip_tags($row['message']),
                'link'       => $row['link'],
                'date_added' => $row['datetime'],
                'opened'     => ($row['opened'] === 'yes'),
                'viewed'     => ($row['viewed'] === 'yes')
            ];
        }

        $cntQ = mysqli_query($con, "SELECT COUNT(*) as unread FROM notifications WHERE user_to='$username' AND opened='no'");
        $cntRow = mysqli_fetch_assoc($cntQ);
        $unreadCount = (int)($cntRow['unread'] ?? 0);

        Response::json([
            'unread_count'  => $unreadCount,
            'notifications' => $notifications
        ], 200);
    }

    /**
     * POST /api/v1/notifications/mark-read
     */
    public static function markNotificationsRead(mysqli $con, array $currentUser): void {
        $username = $currentUser['username'];
        $body = Response::getBody();
        $notifId = isset($body['id']) ? (int)$body['id'] : 0;

        if ($notifId > 0) {
            mysqli_query($con, "UPDATE notifications SET opened='yes', viewed='yes' WHERE id='$notifId' AND user_to='$username'");
        } else {
            mysqli_query($con, "UPDATE notifications SET opened='yes', viewed='yes' WHERE user_to='$username'");
        }

        Response::json(['success' => true], 200);
    }

    /**
     * GET /api/v1/search?q=...
     */
    public static function search(mysqli $con, ?array $currentUser): void {
        $query = trim($_GET['q'] ?? '');
        if (empty($query)) {
            Response::json([], 200);
        }

        $escaped = mysqli_real_escape_string($con, $query);
        $names = explode(" ", $escaped);

        if (count($names) >= 2) {
            $q = mysqli_query($con, "SELECT id, first_name, last_name, username, profile_pic FROM users WHERE (first_name LIKE '%$names[0]%' AND last_name LIKE '%$names[1]%') AND user_closed='no' LIMIT 15");
        } else {
            $q = mysqli_query($con, "SELECT id, first_name, last_name, username, profile_pic FROM users WHERE (first_name LIKE '%$names[0]%' OR last_name LIKE '%$names[0]%' OR username LIKE '%$names[0]%') AND user_closed='no' LIMIT 15");
        }

        $results = [];
        $loggedUser = $currentUser ? $currentUser['username'] : null;

        while ($row = mysqli_fetch_assoc($q)) {
            $targetUser = $row['username'];
            $mutual = 0;
            if ($loggedUser && $loggedUser !== $targetUser) {
                $userObj = new User($con, $loggedUser);
                $mutual = $userObj->getMutualFriends($targetUser);
            }

            $results[] = [
                'id'             => (int)$row['id'],
                'username'       => $row['username'],
                'name'           => trim($row['first_name'] . ' ' . $row['last_name']),
                'profile_pic'    => $row['profile_pic'],
                'mutual_friends' => $mutual
            ];
        }

        Response::json($results, 200);
    }

    /**
     * GET /api/v1/trends
     */
    public static function getTrends(mysqli $con): void {
        $q = mysqli_query($con, "SELECT title, hits FROM trends ORDER BY hits DESC LIMIT 15");
        $trends = [];
        while ($row = mysqli_fetch_assoc($q)) {
            $tag = ltrim($row['title'], '#');
            $trends[] = [
                'tag'   => $tag,
                'title' => '#' . $tag,
                'hits'  => (int)$row['hits']
            ];
        }
        Response::json($trends, 200);
    }

    /**
     * GET /api/v1/hashtags/:tag
     */
    public static function getHashtagPosts(mysqli $con, string $tag, ?array $currentUser): void {
        $tag = ltrim(trim($tag), '#');
        $escaped = mysqli_real_escape_string($con, $tag);
        $page  = max(1, (int)($_GET['page'] ?? 1));
        $limit = min(50, max(1, (int)($_GET['limit'] ?? 10)));
        $offset = ($page - 1) * $limit;

        $pattern = "%#" . $escaped . "%";
        $q = mysqli_query($con, "SELECT * FROM posts WHERE body LIKE '$pattern' AND deleted='no' ORDER BY id DESC LIMIT $offset, $limit");

        $posts = [];
        $loggedUser = $currentUser ? $currentUser['username'] : null;
        while ($row = mysqli_fetch_assoc($q)) {
            $posts[] = PostController::formatPostRow($con, $row, $loggedUser);
        }

        $hasMore = count($posts) === $limit;
        Response::paginate($posts, $page, $limit, null, $hasMore);
    }

    /**
     * GET /api/v1/search/posts?q=...
     * Search posts by text keywords
     */
    public static function searchPosts(mysqli $con, ?array $currentUser): void {
        $query = trim($_GET['q'] ?? '');
        if (empty($query)) {
            Response::json([], 200);
        }

        $page  = max(1, (int)($_GET['page'] ?? 1));
        $limit = min(50, max(1, (int)($_GET['limit'] ?? 10)));
        $offset = ($page - 1) * $limit;

        $escaped = mysqli_real_escape_string($con, $query);
        $q = mysqli_query($con, "
            SELECT * FROM posts 
            WHERE body LIKE '%$escaped%' AND deleted='no' 
            ORDER BY id DESC LIMIT $offset, $limit
        ");

        $posts = [];
        $loggedUser = $currentUser ? $currentUser['username'] : null;
        while ($row = mysqli_fetch_assoc($q)) {
            $posts[] = PostController::formatPostRow($con, $row, $loggedUser);
        }

        $hasMore = count($posts) === $limit;
        Response::paginate($posts, $page, $limit, null, $hasMore);
    }
}
