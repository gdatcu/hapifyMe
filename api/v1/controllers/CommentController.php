<?php
require_once __DIR__ . '/../services/Response.php';

class CommentController {
    /**
     * Helper to format a single comment row into JSON
     */
    public static function formatCommentRow(mysqli $con, array $row, ?string $userLoggedIn): array {
        $id = (int)$row['id'];
        $postId = (int)$row['post_id'];
        $postedBy = $row['posted_by'];
        $postedTo = $row['posted_to'];
        $body = $row['post_body'];

        // Author info
        $uQ = mysqli_query($con, "SELECT first_name, last_name, profile_pic FROM users WHERE username='$postedBy'");
        $uRow = mysqli_fetch_assoc($uQ);
        $authorName = $uRow ? trim($uRow['first_name'] . ' ' . $uRow['last_name']) : $postedBy;
        $authorPic = ($uRow && !empty($uRow['profile_pic']) && file_exists(dirname(__DIR__, 3) . '/' . $uRow['profile_pic']))
            ? $uRow['profile_pic']
            : 'assets/images/profile_pics/defaults/head_deep_blue.png';

        // Time ago
        $dateAdded = new DateTime($row['date_added']);
        $now = new DateTime(date("Y-m-d H:i:s"));
        $interval = $dateAdded->diff($now);
        if ($interval->y >= 1) $timeAgo = $interval->y . "y ago";
        elseif ($interval->m >= 1) $timeAgo = $interval->m . "mo ago";
        elseif ($interval->d >= 1) $timeAgo = $interval->d . "d ago";
        elseif ($interval->h >= 1) $timeAgo = $interval->h . "h ago";
        elseif ($interval->i >= 1) $timeAgo = $interval->i . "m ago";
        else $timeAgo = "Just now";

        // Auto-link @mentions and #hashtags
        $formattedBody = $body;
        $formattedBody = preg_replace('/#([a-zA-Z0-9_]{2,50})/u', '<a href="hashtag.php?tag=$1" class="post_hashtag">#$1</a>', $formattedBody);
        $formattedBody = preg_replace('/(?<=^|\s|[.,;:!?(\\[])@([a-zA-Z0-9_-]{2,60})/u', '<a href="$1" class="user_mention">@$1</a>', $formattedBody);

        $canDelete = false;
        if (!empty($userLoggedIn)) {
            $canDelete = ($userLoggedIn === $postedBy || $userLoggedIn === $postedTo);
        }

        return [
            'id'             => $id,
            'post_id'        => $postId,
            'body'           => $body,
            'body_formatted' => $formattedBody,
            'author'         => [
                'username' => $postedBy,
                'name'     => $authorName,
                'avatar'   => $authorPic
            ],
            'date_added'     => $row['date_added'],
            'time_ago'       => $timeAgo,
            'can_delete'     => $canDelete
        ];
    }

    /**
     * GET /api/v1/posts/:id/comments
     */
    public static function getComments(mysqli $con, int $postId, ?array $currentUser): void {
        $userLoggedIn = $currentUser ? $currentUser['username'] : null;

        $page = max(1, (int)($_GET['page'] ?? 1));
        $limit = min(100, max(1, (int)($_GET['limit'] ?? 50)));
        $offset = ($page - 1) * $limit;

        $fetchLimit = $limit + 1;
        $q = mysqli_query($con, "SELECT * FROM comments WHERE post_id='$postId' AND removed='no' ORDER BY id ASC LIMIT $offset, $fetchLimit");

        $comments = [];
        while ($row = mysqli_fetch_assoc($q)) {
            $comments[] = self::formatCommentRow($con, $row, $userLoggedIn);
        }

        $hasMore = count($comments) > $limit;
        if ($hasMore) {
            array_pop($comments);
        }

        Response::paginate($comments, $page, $limit, null, $hasMore);
    }

    /**
     * POST /api/v1/posts/:id/comments
     */
    public static function createComment(mysqli $con, int $postId, array $currentUser): void {
        $body = Response::getBody();
        $text = trim($body['body'] ?? $body['comment'] ?? $body['post_body'] ?? '');
        $username = $currentUser['username'];

        if (empty($text)) {
            Response::error('Comment body is required', 422);
        }

        // Fetch post info
        $postQ = mysqli_query($con, "SELECT added_by, user_to FROM posts WHERE id='$postId' AND deleted='no'");
        $postRow = mysqli_fetch_assoc($postQ);
        if (!$postRow) {
            Response::error('Post not found or deleted', 404);
        }

        $postedTo = $postRow['added_by'];
        $userTo = $postRow['user_to'];

        $textEscaped = mysqli_real_escape_string($con, $text);
        $now = date("Y-m-d H:i:s");

        $insert = mysqli_query($con, "INSERT INTO comments (post_body, posted_by, posted_to, date_added, removed, post_id) VALUES ('$textEscaped', '$username', '$postedTo', '$now', 'no', '$postId')");
        if (!$insert) {
            Response::error('Failed to submit comment', 500);
        }
        $newId = mysqli_insert_id($con);

        // Notifications dispatch
        if ($postedTo !== $username) {
            $notification = new Notification($con, $username);
            $notification->insertNotification($postId, $postedTo, "comment");
        }

        if ($userTo !== 'none' && $userTo !== $username && $userTo !== $postedTo) {
            $notification = new Notification($con, $username);
            $notification->insertNotification($postId, $userTo, "profile_comment");
        }

        // Notify other commenters
        $commentersQ = mysqli_query($con, "SELECT DISTINCT posted_by FROM comments WHERE post_id='$postId' AND removed='no'");
        $notified = [$username, $postedTo, $userTo];
        while ($cRow = mysqli_fetch_assoc($commentersQ)) {
            $cUser = $cRow['posted_by'];
            if (!in_array($cUser, $notified)) {
                $notif = new Notification($con, $username);
                $notif->insertNotification($postId, $cUser, "comment_non_owner");
                $notified[] = $cUser;
            }
        }

        // Tagged @mentions
        preg_match_all('/(?<=^|\s|[.,;:!?(\\[])@([a-zA-Z0-9_-]{2,60})/u', $text, $mentionMatches);
        if (!empty($mentionMatches[1])) {
            $uniqueMentions = array_unique($mentionMatches[1]);
            $mentionNotif = new Notification($con, $username);
            foreach ($uniqueMentions as $mUser) {
                if (!in_array($mUser, $notified)) {
                    $uCheck = mysqli_query($con, "SELECT username FROM users WHERE username='$mUser' AND user_closed='no'");
                    if (mysqli_num_rows($uCheck) > 0) {
                        $mentionNotif->insertNotification($postId, $mUser, "comment_mention");
                        $notified[] = $mUser;
                    }
                }
            }
        }

        $newRowQ = mysqli_query($con, "SELECT * FROM comments WHERE id='$newId'");
        $newRow = mysqli_fetch_assoc($newRowQ);

        Response::json(self::formatCommentRow($con, $newRow, $username), 201);
    }

    /**
     * DELETE /api/v1/comments/:id
     */
    public static function deleteComment(mysqli $con, int $commentId, array $currentUser): void {
        $username = $currentUser['username'];

        $q = mysqli_query($con, "SELECT id, post_id, posted_by, posted_to FROM comments WHERE id='$commentId' AND removed='no'");
        $comment = mysqli_fetch_assoc($q);

        if (!$comment) {
            Response::error('Comment not found or already deleted', 404);
        }

        if ($comment['posted_by'] !== $username && $comment['posted_to'] !== $username) {
            Response::error('Forbidden: You can only delete your own comments or comments on your post', 403);
        }

        mysqli_query($con, "UPDATE comments SET removed='yes' WHERE id='$commentId'");

        Response::json(['comment_id' => $commentId, 'deleted' => true], 200);
    }
}
