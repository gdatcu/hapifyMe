<?php
require '../../config/config.php';

header('Content-Type: application/json');

$username = $_SESSION['username'] ?? '';
$ip = $_SERVER['REMOTE_ADDR'] ?? '';

if (empty($username)) {
    // If guest, track by IP hash to prevent spamming
    $username = 'guest_' . substr(md5($ip), 0, 16);
}

$raw_ids = $_POST['post_ids'] ?? '';
$post_ids = [];

if (is_array($raw_ids)) {
    $post_ids = array_map('intval', $raw_ids);
} elseif (is_string($raw_ids)) {
    $parts = explode(',', $raw_ids);
    foreach ($parts as $p) {
        $val = (int)trim($p);
        if ($val > 0) $post_ids[] = $val;
    }
}

$post_ids = array_unique(array_filter($post_ids, function($id) { return $id > 0; }));

if (empty($post_ids)) {
    echo json_encode(['status' => 'error', 'message' => 'No valid post IDs provided']);
    exit();
}

$now = date("Y-m-d H:i:s");
$username_escaped = mysqli_real_escape_string($con, $username);
$ip_escaped = mysqli_real_escape_string($con, $ip);

foreach ($post_ids as $pid) {
    // Attempt deduplicated view insert
    $insert_q = mysqli_query($con, "INSERT IGNORE INTO post_views (post_id, username, ip_address, date_viewed) VALUES ('$pid', '$username_escaped', '$ip_escaped', '$now')");
    if (mysqli_affected_rows($con) > 0) {
        mysqli_query($con, "UPDATE posts SET views = views + 1 WHERE id='$pid'");
    }
}

// Return current view counts
$in_clause = implode(',', $post_ids);
$res_query = mysqli_query($con, "SELECT id, views, likes, shares, added_by FROM posts WHERE id IN ($in_clause)");
$counts = [];
$analytics = [];

while ($row = mysqli_fetch_assoc($res_query)) {
    $id = (int)$row['id'];
    $views = (int)$row['views'];
    $likes = (int)$row['likes'];
    $shares = (int)$row['shares'];

    // Comments count for this post
    $c_query = mysqli_query($con, "SELECT id FROM comments WHERE post_id='$id' AND removed='no'");
    $comments = mysqli_num_rows($c_query);

    // Engagement calculation: (likes + comments + shares) / max(views, 1)
    $eng_rate = round((($likes + $comments + $shares) / max($views, 1)) * 100, 1);

    $counts[$id] = $views;
    $analytics[$id] = [
        'views' => $views,
        'likes' => $likes,
        'comments' => $comments,
        'shares' => $shares,
        'engagement_rate' => $eng_rate . '%'
    ];
}

echo json_encode([
    'status' => 'success',
    'counts' => $counts,
    'analytics' => $analytics
]);
?>
