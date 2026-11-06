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

if (!isset($_POST['post_id'])) {
    echo json_encode(['status' => 'error', 'message' => 'Missing post_id']);
    exit();
}

$post_id = (int)$_POST['post_id'];

// Get current post details
$get_likes = mysqli_query($con, "SELECT likes, added_by FROM posts WHERE id='$post_id'");
if (mysqli_num_rows($get_likes) == 0) {
    echo json_encode(['status' => 'error', 'message' => 'Post not found']);
    exit();
}

$row = mysqli_fetch_array($get_likes);
$total_likes = (int)$row['likes'];
$user_liked = $row['added_by'];

// Get post author's total likes
$user_details_query = mysqli_query($con, "SELECT num_likes FROM users WHERE username='$user_liked'");
$u_row = mysqli_fetch_array($user_details_query);
$total_user_likes = (int)($u_row['num_likes'] ?? 0);

// Check if user already liked this post
$check_query = mysqli_query($con, "SELECT id FROM likes WHERE username='$userLoggedIn' AND post_id='$post_id'");
$already_liked = (mysqli_num_rows($check_query) > 0);

if ($already_liked) {
    // UNLIKE
    $total_likes = max(0, $total_likes - 1);
    mysqli_query($con, "UPDATE posts SET likes='$total_likes' WHERE id='$post_id'");
    
    $total_user_likes = max(0, $total_user_likes - 1);
    mysqli_query($con, "UPDATE users SET num_likes='$total_user_likes' WHERE username='$user_liked'");
    
    mysqli_query($con, "DELETE FROM likes WHERE username='$userLoggedIn' AND post_id='$post_id'");
    $liked = false;
} else {
    // LIKE
    $total_likes++;
    mysqli_query($con, "UPDATE posts SET likes='$total_likes' WHERE id='$post_id'");
    
    $total_user_likes++;
    mysqli_query($con, "UPDATE users SET num_likes='$total_user_likes' WHERE username='$user_liked'");
    
    mysqli_query($con, "INSERT INTO likes VALUES(default, '$userLoggedIn', '$post_id')");
    $liked = true;

    // Send notification to author if not liking own post
    if ($user_liked != $userLoggedIn) {
        $notification = new Notification($con, $userLoggedIn);
        $notification->insertNotification($post_id, $user_liked, "like");
    }
}

$like_label = ($total_likes == 1) ? "1 Like" : $total_likes . " Likes";

echo json_encode([
    'status' => 'success',
    'liked' => $liked,
    'likes' => $total_likes,
    'label' => $like_label
]);
