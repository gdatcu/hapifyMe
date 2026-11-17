<?php
require_once __DIR__ . '/../services/Response.php';

class PostController {
    /**
     * Helper to format a post database row into a rich mobile-ready JSON object
     */
    public static function formatPostRow(mysqli $con, array $row, ?string $userLoggedIn): array {
        $id = (int)$row['id'];
        $addedBy = $row['added_by'];
        $body = $row['body'];
        $image = $row['image'] ?? '';

        // Author details
        $userQ = mysqli_query($con, "SELECT first_name, last_name, profile_pic FROM users WHERE username='$addedBy'");
        $userRow = mysqli_fetch_assoc($userQ);
        $authorName = $userRow ? trim($userRow['first_name'] . ' ' . $userRow['last_name']) : $addedBy;
        $authorPic  = ($userRow && !empty($userRow['profile_pic']) && file_exists(__DIR__ . '/../../' . $userRow['profile_pic']))
            ? $userRow['profile_pic']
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

        // Comments count
        $commQ = mysqli_query($con, "SELECT COUNT(*) as cnt FROM comments WHERE post_id='$id' AND removed='no'");
        $commRow = mysqli_fetch_assoc($commQ);
        $commentsCount = (int)($commRow['cnt'] ?? 0);

        // User personalization context
        $hasLiked = false;
        $userReaction = null;
        $isSaved = false;

        if (!empty($userLoggedIn)) {
            $likeQ = mysqli_query($con, "SELECT type FROM likes WHERE username='$userLoggedIn' AND post_id='$id'");
            if ($likeRow = mysqli_fetch_assoc($likeQ)) {
                $hasLiked = true;
                $userReaction = $likeRow['type'] ?? 'like';
            }

            $savedQ = mysqli_query($con, "SELECT id FROM saved_posts WHERE username='$userLoggedIn' AND post_id='$id'");
            $isSaved = (mysqli_num_rows($savedQ) > 0);
        }

        // Poll payload
        $pollPayload = null;
        if (!empty($row['has_poll']) && $row['has_poll'] === 'yes') {
            $pollQ = mysqli_query($con, "SELECT * FROM polls WHERE post_id='$id' LIMIT 1");
            if ($pollRow = mysqli_fetch_assoc($pollQ)) {
                $pollId = (int)$pollRow['id'];
                $totalVotes = (int)$pollRow['total_votes'];

                $userVoteOptId = null;
                if (!empty($userLoggedIn)) {
                    $uvQ = mysqli_query($con, "SELECT option_id FROM poll_votes WHERE poll_id='$pollId' AND username='$userLoggedIn' LIMIT 1");
                    if ($uvRow = mysqli_fetch_assoc($uvQ)) {
                        $userVoteOptId = (int)$uvRow['option_id'];
                    }
                }

                $optsQ = mysqli_query($con, "SELECT * FROM poll_options WHERE poll_id='$pollId' ORDER BY id ASC");
                $options = [];
                while ($opt = mysqli_fetch_assoc($optsQ)) {
                    $optVotes = (int)$opt['votes'];
                    $pct = $totalVotes > 0 ? round(($optVotes / $totalVotes) * 100) : 0;
                    $options[] = [
                        'id'          => (int)$opt['id'],
                        'option_text' => $opt['option_text'],
                        'votes'       => $optVotes,
                        'percent'     => $pct,
                        'user_voted'  => ($userVoteOptId === (int)$opt['id'])
                    ];
                }

                $pollPayload = [
                    'id'              => $pollId,
                    'question'        => $pollRow['question'],
                    'total_votes'     => $totalVotes,
                    'user_has_voted'  => ($userVoteOptId !== null),
                    'user_voted_opt'  => $userVoteOptId,
                    'options'         => $options
                ];
            }
        }

        // Shared post payload
        $sharedPayload = null;
        if (!empty($row['shared_post_id']) && (int)$row['shared_post_id'] > 0) {
            $origId = (int)$row['shared_post_id'];
            $origQ = mysqli_query($con, "SELECT * FROM posts WHERE id='$origId' AND deleted='no'");
            if ($origRow = mysqli_fetch_assoc($origQ)) {
                $origAuthor = $origRow['added_by'];
                $origUserQ = mysqli_query($con, "SELECT first_name, last_name, profile_pic FROM users WHERE username='$origAuthor'");
                $origUserRow = mysqli_fetch_assoc($origUserQ);
                $sharedPayload = [
                    'id'         => $origId,
                    'added_by'   => [
                        'username' => $origAuthor,
                        'name'     => $origUserRow ? trim($origUserRow['first_name'] . ' ' . $origUserRow['last_name']) : $origAuthor,
                        'avatar'   => $origUserRow['profile_pic'] ?? ''
                    ],
                    'body'       => $origRow['body'],
                    'image_url'  => !empty($origRow['image']) ? $origRow['image'] : null,
                    'date_added' => $origRow['date_added']
                ];
            }
        }

        return [
            'id'             => $id,
            'body'           => $body,
            'added_by'       => [
                'username' => $addedBy,
                'name'     => $authorName,
                'avatar'   => $authorPic
            ],
            'user_to'        => $row['user_to'] !== 'none' ? $row['user_to'] : null,
            'date_added'     => $row['date_added'],
            'time_ago'       => $timeAgo,
            'image_url'      => !empty($image) ? $image : null,
            'likes_count'    => (int)($row['likes'] ?? 0),
            'shares_count'   => (int)($row['shares'] ?? 0),
            'views_count'    => (int)($row['views'] ?? 0),
            'comments_count' => $commentsCount,
            'is_pinned'      => (!empty($row['pinned']) && ($row['pinned'] === 'yes' || (int)$row['pinned'] === 1)),
            'is_edited'      => (!empty($row['edited']) && ($row['edited'] === 'yes' || (int)$row['edited'] === 1)),
            'user_context'   => [
                'has_liked'     => $hasLiked,
                'user_reaction' => $userReaction,
                'is_saved'      => $isSaved,
                'is_author'     => (!empty($userLoggedIn) && $userLoggedIn === $addedBy)
            ],
            'poll'           => $pollPayload,
            'shared_post'    => $sharedPayload
        ];
    }

    /**
     * GET /api/v1/posts
     */
    public static function getFeed(mysqli $con, array $currentUser): void {
        $userLoggedIn = $currentUser['username'];
        $page  = max(1, (int)($_GET['page'] ?? 1));
        $limit = min(50, max(1, (int)($_GET['limit'] ?? 10)));
        $feedType = $_GET['feed'] ?? 'friends'; // friends, all, saved
        $offset = ($page - 1) * $limit;

        if ($feedType === 'saved') {
            $queryStr = "SELECT p.* FROM posts p 
                         INNER JOIN saved_posts s ON p.id = s.post_id 
                         WHERE s.username = '$userLoggedIn' AND p.deleted = 'no' 
                         ORDER BY s.id DESC LIMIT $offset, $limit";
        } elseif ($feedType === 'all') {
            $queryStr = "SELECT * FROM posts WHERE deleted='no' ORDER BY id DESC LIMIT $offset, $limit";
        } else {
            // Default: Friends + Self feed
            $userObj = new User($con, $userLoggedIn);
            $friends = $userObj->getFriendsList();
            $friends[] = $userLoggedIn;
            $escaped = array_map(function($u) use ($con) { return "'" . mysqli_real_escape_string($con, (string)$u) . "'"; }, $friends);
            $inClause = implode(",", $escaped);

            $queryStr = "SELECT * FROM posts WHERE deleted='no' AND (added_by IN ($inClause) OR user_to='$userLoggedIn') ORDER BY id DESC LIMIT $offset, $limit";
        }

        $res = mysqli_query($con, $queryStr);
        $posts = [];
        while ($row = mysqli_fetch_assoc($res)) {
            $posts[] = self::formatPostRow($con, $row, $userLoggedIn);
        }

        $hasMore = count($posts) === $limit;
        Response::paginate($posts, $page, $limit, null, $hasMore);
    }

    /**
     * GET /api/v1/posts/:id
     */
    public static function getPost(mysqli $con, int $postId, ?array $currentUser): void {
        $stmt = $con->prepare("SELECT * FROM posts WHERE id = ? AND deleted = 'no'");
        $stmt->bind_param("i", $postId);
        $stmt->execute();
        $res = $stmt->get_result();
        $row = $res->fetch_assoc();
        $stmt->close();

        if (!$row) {
            Response::error('Post not found or deleted', 404);
        }

        $userLoggedIn = $currentUser ? $currentUser['username'] : null;
        Response::json(self::formatPostRow($con, $row, $userLoggedIn), 200);
    }

    /**
     * POST /api/v1/posts
     */
    public static function createPost(mysqli $con, array $currentUser): void {
        $body = Response::getBody();
        $text = trim($body['post_text'] ?? $body['body'] ?? '');
        $userTo = !empty($body['user_to']) ? trim($body['user_to']) : 'none';

        $pollData = null;
        if (!empty($body['poll']) && is_array($body['poll'])) {
            $pollQuestion = trim($body['poll']['question'] ?? '');
            $options = $body['poll']['options'] ?? [];
            if (!empty($pollQuestion) && is_array($options)) {
                $cleanOptions = array_values(array_filter(array_map('trim', $options)));
                if (count($cleanOptions) >= 2) {
                    $pollData = [
                        'question' => $pollQuestion,
                        'options'  => $cleanOptions
                    ];
                }
            }
        }

        // Image upload handling (pre-uploaded url, multipart or base64)
        $imageName = "";
        $rootDir = dirname(__DIR__, 3);
        $postsUploadDir = $rootDir . "/assets/images/posts/";
        if (!is_dir($postsUploadDir)) {
            @mkdir($postsUploadDir, 0777, true);
        }

        if (!empty($body['image_url']) || !empty($body['image'])) {
            $imageName = trim($body['image_url'] ?? $body['image']);
        } elseif (!empty($_FILES['fileToUpload']['name'])) {
            $imageFileType = strtolower(pathinfo($_FILES['fileToUpload']['name'], PATHINFO_EXTENSION));
            if (in_array($imageFileType, ['jpg', 'jpeg', 'png', 'webp'])) {
                $uniqueName = "assets/images/posts/" . uniqid() . "." . $imageFileType;
                if (move_uploaded_file($_FILES['fileToUpload']['tmp_name'], $rootDir . "/" . $uniqueName)) {
                    $imageName = $uniqueName;
                }
            }
        } elseif (!empty($body['image_base64'])) {
            $data = $body['image_base64'];
            $type = 'jpg';
            if (preg_match('/^data:image\/(\w+);base64,/', $data, $m)) {
                $data = substr($data, strpos($data, ',') + 1);
                $type = strtolower($m[1]);
            }
            $data = str_replace(' ', '+', $data);
            $decoded = base64_decode($data);
            if ($decoded !== false) {
                $ext = in_array($type, ['jpg', 'jpeg', 'png', 'webp', 'gif']) ? ($type === 'jpeg' ? 'jpg' : $type) : 'jpg';
                $uniqueName = "assets/images/posts/" . uniqid() . "." . $ext;
                if (file_put_contents($rootDir . "/" . $uniqueName, $decoded) !== false) {
                    $imageName = $uniqueName;
                }
            }
        }

        if (empty($text) && empty($imageName)) {
            Response::error('Post text or image is required', 422);
        }

        $postObj = new Post($con, $currentUser['username']);
        $postObj->submitPost($text, $userTo, $imageName, $pollData);

        // Fetch newly created post
        $username = $currentUser['username'];
        $lastQ = mysqli_query($con, "SELECT * FROM posts WHERE added_by='$username' ORDER BY id DESC LIMIT 1");
        $newRow = mysqli_fetch_assoc($lastQ);

        Response::json(self::formatPostRow($con, $newRow, $username), 201);
    }

    /**
     * POST /api/v1/posts/:id/react
     */
    public static function react(mysqli $con, int $postId, array $currentUser): void {
        $postCheck = mysqli_query($con, "SELECT id FROM posts WHERE id='$postId' AND deleted='no'");
        if (!$postCheck || mysqli_num_rows($postCheck) === 0) {
            Response::error('Post not found', 404);
        }

        $body = Response::getBody();
        $rawReaction = $body['reaction'] ?? null;
        $reaction = $rawReaction === null ? 'like' : strtolower(trim((string)$rawReaction));
        $validTypes = ['like', 'love', 'haha', 'wow', 'sad', 'angry'];
        if (!in_array($reaction, $validTypes, true)) {
            Response::error('Invalid reaction type. Allowed: like, love, haha, wow, sad, angry', 422);
        }

        $username = $currentUser['username'];
        $chk = mysqli_query($con, "SELECT * FROM likes WHERE username='$username' AND post_id='$postId'");
        $hasLiked = (mysqli_num_rows($chk) > 0);

        if ($hasLiked) {
            $row = mysqli_fetch_assoc($chk);
            $curType = $row['type'] ?? 'like';
            if ($curType === $reaction) {
                // Remove reaction (toggle off)
                mysqli_query($con, "DELETE FROM likes WHERE username='$username' AND post_id='$postId'");
                mysqli_query($con, "UPDATE posts SET likes = GREATEST(0, likes - 1) WHERE id='$postId'");
                $reacted = false;
                $activeReaction = null;
            } else {
                // Change reaction type
                mysqli_query($con, "UPDATE likes SET type='$reaction' WHERE username='$username' AND post_id='$postId'");
                $reacted = true;
                $activeReaction = $reaction;
            }
        } else {
            // New reaction
            mysqli_query($con, "INSERT INTO likes (username, post_id, type) VALUES ('$username', '$postId', '$reaction')");
            mysqli_query($con, "UPDATE posts SET likes = likes + 1 WHERE id='$postId'");
            $reacted = true;
            $activeReaction = $reaction;
        }

        // Return updated likes count
        $cntQ = mysqli_query($con, "SELECT likes FROM posts WHERE id='$postId'");
        $cntRow = mysqli_fetch_assoc($cntQ);

        Response::json([
            'post_id'         => $postId,
            'reacted'         => $reacted,
            'user_reaction'   => $activeReaction,
            'likes_count'     => (int)($cntRow['likes'] ?? 0)
        ], 200);
    }

    /**
     * POST /api/v1/posts/:id/save
     */
    public static function toggleSave(mysqli $con, int $postId, array $currentUser): void {
        $username = $currentUser['username'];
        $chk = mysqli_query($con, "SELECT id FROM saved_posts WHERE username='$username' AND post_id='$postId'");

        if (mysqli_num_rows($chk) > 0) {
            mysqli_query($con, "DELETE FROM saved_posts WHERE username='$username' AND post_id='$postId'");
            Response::json(['post_id' => $postId, 'is_saved' => false, 'message' => 'Post removed from saved bookmarks'], 200);
        } else {
            $date = date("Y-m-d H:i:s");
            mysqli_query($con, "INSERT INTO saved_posts (username, post_id, date_saved) VALUES ('$username', '$postId', '$date')");
            Response::json(['post_id' => $postId, 'is_saved' => true, 'message' => 'Post saved successfully'], 200);
        }
    }

    /**
     * POST /api/v1/posts/:id/repost
     */
    public static function repost(mysqli $con, int $postId, array $currentUser): void {
        $origQ = mysqli_query($con, "SELECT id FROM posts WHERE id='$postId' AND deleted='no' LIMIT 1");
        if (!$origQ || mysqli_num_rows($origQ) === 0) {
            Response::error('Post not found', 404);
        }

        $body = Response::getBody();
        $commentary = trim($body['commentary'] ?? $body['comment'] ?? $body['body'] ?? '');
        $username = $currentUser['username'];

        $postObj = new Post($con, $username);
        $newPostId = $postObj->submitSharePost($postId, $commentary);

        if ($newPostId) {
            mysqli_query($con, "UPDATE posts SET shares = shares + 1 WHERE id='$postId'");
            $newQ = mysqli_query($con, "SELECT * FROM posts WHERE id='$newPostId'");
            $newRow = mysqli_fetch_assoc($newQ);
            Response::json(self::formatPostRow($con, $newRow, $username), 201);
        } else {
            Response::error('Could not share post', 400);
        }
    }

    /**
     * POST /api/v1/posts/:id/poll/vote
     */
    public static function votePoll(mysqli $con, int $postId, array $currentUser): void {
        $body = Response::getBody();
        $optionId = (int)($body['option_id'] ?? 0);
        $username = $currentUser['username'];

        if ($optionId <= 0) {
            Response::error('option_id is required', 422);
        }

        // Verify poll exists
        $pollQ = mysqli_query($con, "SELECT id FROM polls WHERE post_id='$postId' LIMIT 1");
        $poll = mysqli_fetch_assoc($pollQ);
        if (!$poll) {
            Response::error('Poll not found on this post', 404);
        }
        $pollId = (int)$poll['id'];

        // Verify option_id belongs to this poll
        $optQ = mysqli_query($con, "SELECT id FROM poll_options WHERE id='$optionId' AND poll_id='$pollId' LIMIT 1");
        if (!$optQ || mysqli_num_rows($optQ) === 0) {
            Response::error('Invalid poll option for this poll', 422);
        }

        // Check if already voted
        $chk = mysqli_query($con, "SELECT id FROM poll_votes WHERE poll_id='$pollId' AND username='$username'");
        if (mysqli_num_rows($chk) > 0) {
            Response::error('You have already voted on this poll', 409);
        }

        // Record vote
        $now = date("Y-m-d H:i:s");
        mysqli_query($con, "INSERT INTO poll_votes (poll_id, option_id, username, date_voted) VALUES ('$pollId', '$optionId', '$username', '$now')");
        mysqli_query($con, "UPDATE poll_options SET votes = votes + 1 WHERE id='$optionId'");
        mysqli_query($con, "UPDATE polls SET total_votes = total_votes + 1 WHERE id='$pollId'");

        // Return updated poll object
        $pRowQ = mysqli_query($con, "SELECT * FROM posts WHERE id='$postId'");
        $pRow = mysqli_fetch_assoc($pRowQ);
        $formatted = self::formatPostRow($con, $pRow, $username);
        Response::json($formatted['poll'], 200);
    }

    /**
     * POST /api/v1/posts/views
     */
    public static function recordViews(mysqli $con, array $currentUser): void {
        $body = Response::getBody();
        $postIds = $body['post_ids'] ?? [];
        if (!is_array($postIds) || empty($postIds)) {
            Response::error('post_ids array is required', 422);
        }

        $username = $currentUser['username'];
        $now = date("Y-m-d H:i:s");
        $recorded = 0;

        foreach ($postIds as $rawId) {
            $pId = (int)$rawId;
            if ($pId <= 0) continue;

            $insert = mysqli_query($con, "INSERT IGNORE INTO post_views (post_id, username, view_date) VALUES ('$pId', '$username', '$now')");
            if ($insert && mysqli_affected_rows($con) > 0) {
                mysqli_query($con, "UPDATE posts SET views = views + 1 WHERE id='$pId'");
                $recorded++;
            }
        }

        Response::json(['recorded_impressions' => $recorded], 200);
    }

    /**
     * DELETE /api/v1/posts/:id
     */
    public static function deletePost(mysqli $con, int $postId, array $currentUser): void {
        $username = $currentUser['username'];
        $q = mysqli_query($con, "SELECT added_by, user_to FROM posts WHERE id='$postId' AND deleted='no'");
        $post = mysqli_fetch_assoc($q);

        if (!$post) {
            Response::error('Post not found', 404);
        }

        if ($post['added_by'] !== $username && $post['user_to'] !== $username) {
            Response::error('Forbidden: You can only delete your own posts', 403);
        }

        mysqli_query($con, "UPDATE posts SET deleted='yes' WHERE id='$postId'");
        // Decrement user posts count if author
        if ($post['added_by'] === $username) {
            mysqli_query($con, "UPDATE users SET num_posts = GREATEST(0, num_posts - 1) WHERE username='$username'");
        }

        Response::json(['post_id' => $postId, 'deleted' => true], 200);
    }

    /**
     * PUT /api/v1/posts/:id
     * Edit an existing post (author only)
     */
    public static function editPost(mysqli $con, int $postId, array $currentUser): void {
        $username = $currentUser['username'];
        $body = Response::getBody();
        $text = trim($body['post_text'] ?? $body['body'] ?? '');

        if (empty($text)) {
            Response::error('Post body cannot be empty', 422);
        }

        $q = mysqli_query($con, "SELECT * FROM posts WHERE id='$postId' AND deleted='no'");
        $post = mysqli_fetch_assoc($q);

        if (!$post) {
            Response::error('Post not found', 404);
        }

        if ($post['added_by'] !== $username) {
            Response::error('Forbidden: You can only edit your own posts', 403);
        }

        $escaped = mysqli_real_escape_string($con, strip_tags($text));
        $escaped = nl2br($escaped);

        $update = mysqli_query($con, "UPDATE posts SET body='$escaped', edited='yes', date_edited=NOW() WHERE id='$postId'");
        if (!$update) {
            Response::error('Database error while updating post', 500);
        }

        // Re-index hashtags
        preg_match_all('/#([a-zA-Z0-9_]{2,50})/u', $escaped, $hashMatches);
        if (!empty($hashMatches[1])) {
            $postObj = new Post($con, $username);
            foreach ($hashMatches[1] as $htag) {
                $postObj->calculateTrend($htag);
            }
        }

        // Fetch refreshed post
        $refQ = mysqli_query($con, "SELECT * FROM posts WHERE id='$postId'");
        $refRow = mysqli_fetch_assoc($refQ);

        Response::json(self::formatPostRow($con, $refRow, $username), 200);
    }

    /**
     * GET /api/v1/posts/saved
     * Get paginated saved / bookmarked posts for authenticated user
     */
    public static function getSavedPosts(mysqli $con, array $currentUser): void {
        $username = $currentUser['username'];
        $page  = max(1, (int)($_GET['page'] ?? 1));
        $limit = min(50, max(1, (int)($_GET['limit'] ?? 10)));
        $offset = ($page - 1) * $limit;

        $q = mysqli_query($con, "
            SELECT p.* FROM saved_posts sp 
            JOIN posts p ON sp.post_id = p.id 
            WHERE sp.username='$username' AND p.deleted='no' 
            ORDER BY sp.id DESC 
            LIMIT $offset, $limit
        ");

        $posts = [];
        while ($row = mysqli_fetch_assoc($q)) {
            $posts[] = self::formatPostRow($con, $row, $username);
        }

        $hasMore = count($posts) === $limit;
        Response::paginate($posts, $page, $limit, null, $hasMore);
    }

    /**
     * POST /api/v1/posts/:id/pin
     * Toggle pinned status on author profile wall (author only)
     */
    public static function togglePin(mysqli $con, int $postId, array $currentUser): void {
        $username = $currentUser['username'];
        $q = mysqli_query($con, "SELECT id, added_by, pinned FROM posts WHERE id='$postId' AND deleted='no'");
        $post = mysqli_fetch_assoc($q);

        if (!$post) {
            Response::error('Post not found', 404);
        }

        if ($post['added_by'] !== $username) {
            Response::error('Forbidden: You can only pin your own posts to your profile', 403);
        }

        $isCurrentlyPinned = ($post['pinned'] === 'yes' || $post['pinned'] === 1 || $post['pinned'] === '1');

        if ($isCurrentlyPinned) {
            mysqli_query($con, "UPDATE posts SET pinned='no' WHERE id='$postId'");
            Response::json([
                'post_id'   => $postId,
                'is_pinned' => false,
                'action'    => 'unpinned',
                'message'   => 'Post unpinned from profile'
            ], 200);
        } else {
            // Unpin any previously pinned post by author
            mysqli_query($con, "UPDATE posts SET pinned='no' WHERE added_by='$username' AND (pinned='yes' OR pinned=1)");
            // Pin this post
            mysqli_query($con, "UPDATE posts SET pinned='yes' WHERE id='$postId'");
            Response::json([
                'post_id'   => $postId,
                'is_pinned' => true,
                'action'    => 'pinned',
                'message'   => 'Post pinned to top of profile'
            ], 200);
        }
    }

    /**
     * GET /api/v1/posts/:id/views
     * Get detailed viewer impressions & engagement analytics (author only)
     */
    public static function getPostViews(mysqli $con, int $postId, array $currentUser): void {
        $username = $currentUser['username'];
        $q = mysqli_query($con, "SELECT id, added_by, views, likes, shares FROM posts WHERE id='$postId' AND deleted='no'");
        $post = mysqli_fetch_assoc($q);

        if (!$post) {
            Response::error('Post not found', 404);
        }

        if ($post['added_by'] !== $username) {
            Response::error('Forbidden: You can only view detailed analytics for your own posts', 403);
        }

        $views = (int)$post['views'];
        $likes = (int)$post['likes'];
        $shares = (int)$post['shares'];

        $cQ = mysqli_query($con, "SELECT id FROM comments WHERE post_id='$postId' AND removed='no'");
        $comments = mysqli_num_rows($cQ);

        $engRate = round((($likes + $comments + $shares) / max($views, 1)) * 100, 1);

        // Fetch recent registered viewers
        $vQ = mysqli_query($con, "
            SELECT pv.view_date, u.username, u.first_name, u.last_name, u.profile_pic 
            FROM post_views pv
            JOIN users u ON pv.username = u.username
            WHERE pv.post_id = '$postId' AND pv.username NOT LIKE 'guest_%'
            ORDER BY pv.id DESC LIMIT 20
        ");

        $viewers = [];
        while ($vRow = mysqli_fetch_assoc($vQ)) {
            $viewers[] = [
                'username'    => $vRow['username'],
                'name'        => trim($vRow['first_name'] . ' ' . $vRow['last_name']),
                'avatar'      => $vRow['profile_pic'] ?? '',
                'viewed_at'   => $vRow['view_date']
            ];
        }

        Response::json([
            'post_id'         => $postId,
            'views'           => $views,
            'likes'           => $likes,
            'comments'        => $comments,
            'shares'          => $shares,
            'engagement_rate' => $engRate . '%',
            'viewers_count'   => count($viewers),
            'recent_viewers'  => $viewers
        ], 200);
    }

    /**
     * GET /api/v1/posts/:id/reactions
     * Get detailed reactions breakdown and list of users who reacted
     */
    public static function getReactions(mysqli $con, int $postId, ?array $currentUser): void {
        $q = mysqli_query($con, "SELECT id FROM posts WHERE id='$postId' AND deleted='no'");
        if (mysqli_num_rows($q) === 0) {
            Response::error('Post not found', 404);
        }

        $typeFilter = trim($_GET['type'] ?? '');
        $whereType = !empty($typeFilter) ? "AND l.type = '" . mysqli_real_escape_string($con, $typeFilter) . "'" : "";

        $lQ = mysqli_query($con, "
            SELECT l.type, u.username, u.first_name, u.last_name, u.profile_pic 
            FROM likes l
            JOIN users u ON l.username = u.username
            WHERE l.post_id = '$postId' $whereType
            ORDER BY l.id DESC
        ");

        $summary = [
            'like'  => 0,
            'love'  => 0,
            'haha'  => 0,
            'wow'   => 0,
            'sad'   => 0,
            'angry' => 0
        ];

        $users = [];
        while ($row = mysqli_fetch_assoc($lQ)) {
            $t = $row['type'] ?: 'like';
            if (isset($summary[$t])) {
                $summary[$t]++;
            } else {
                $summary[$t] = 1;
            }

            $users[] = [
                'username'      => $row['username'],
                'name'          => trim($row['first_name'] . ' ' . $row['last_name']),
                'avatar'        => $row['profile_pic'] ?? '',
                'reaction_type' => $t
            ];
        }

        $total = array_sum($summary);

        Response::json([
            'post_id'         => $postId,
            'total_reactions' => $total,
            'summary'         => $summary,
            'reactors'        => $users
        ], 200);
    }
}
