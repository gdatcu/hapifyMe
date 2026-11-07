<?php
require '../../config/config.php';
include("../classes/User.php");
include("../classes/Post.php");
include("../classes/Notification.php");

header('Content-Type: application/json');

if (!isset($_SESSION['username'])) {
    echo json_encode(['status' => 'error', 'message' => 'Not authenticated']);
    exit();
}

$userLoggedIn = $_SESSION['username'];
$post_id = (int)($_POST['post_id'] ?? 0);
$commentary = trim($_POST['commentary'] ?? '');

if ($post_id <= 0) {
    echo json_encode(['status' => 'error', 'message' => 'Invalid post ID']);
    exit();
}

// Check original post exists and not deleted
$query = mysqli_query($con, "SELECT id, added_by, shared_post_id, shares FROM posts WHERE id='$post_id' AND deleted='no'");
if (mysqli_num_rows($query) === 0) {
    echo json_encode(['status' => 'error', 'message' => 'Original post not found or has been deleted']);
    exit();
}

$orig_row = mysqli_fetch_assoc($query);

// Flatten nested shares so root post is shared directly
$root_post_id = ((int)($orig_row['shared_post_id']) > 0) ? (int)$orig_row['shared_post_id'] : (int)$orig_row['id'];

// Check root post exists
$root_q = mysqli_query($con, "SELECT id, added_by, shares FROM posts WHERE id='$root_post_id' AND deleted='no'");
if (mysqli_num_rows($root_q) === 0) {
    echo json_encode(['status' => 'error', 'message' => 'Original post was deleted']);
    exit();
}
$root_row = mysqli_fetch_assoc($root_q);
$root_author = $root_row['added_by'];

$post_obj = new Post($con, $userLoggedIn);
$new_post_id = $post_obj->submitSharePost($root_post_id, $commentary);

// Increment shares count on the root post
mysqli_query($con, "UPDATE posts SET shares = shares + 1 WHERE id='$root_post_id'");

// If original author is someone else, send notification
if ($root_author !== $userLoggedIn) {
    $notification = new Notification($con, $userLoggedIn);
    $notification->insertNotification($new_post_id, $root_author, 'repost');
}

// Fetch updated shares count
$count_q = mysqli_query($con, "SELECT shares FROM posts WHERE id='$root_post_id'");
$new_shares_count = (int)(mysqli_fetch_assoc($count_q)['shares'] ?? 1);

echo json_encode([
    'status' => 'success',
    'message' => 'Post successfully re-shared to your feed!',
    'new_post_id' => $new_post_id,
    'shared_post_id' => $root_post_id,
    'shares_count' => $new_shares_count
]);
?>
