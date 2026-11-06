<?php
require '../../config/config.php';
include("../classes/User.php");
include("../classes/Post.php");

header('Content-Type: application/json');

if (!isset($_SESSION['username'])) {
    echo json_encode(['status' => 'error', 'message' => 'Not authenticated']);
    exit();
}

$userLoggedIn = $_SESSION['username'];
$post_id = isset($_POST['post_id']) ? (int)$_POST['post_id'] : 0;

if ($post_id <= 0) {
    echo json_encode(['status' => 'error', 'message' => 'Invalid post ID']);
    exit();
}

// Verify post exists and not deleted
$check_post = mysqli_query($con, "SELECT id FROM posts WHERE id='$post_id' AND deleted='no'");
if (mysqli_num_rows($check_post) == 0) {
    echo json_encode(['status' => 'error', 'message' => 'Post not found']);
    exit();
}

// Check if already saved
$check_saved = mysqli_query($con, "SELECT id FROM saved_posts WHERE username='$userLoggedIn' AND post_id='$post_id'");
if (mysqli_num_rows($check_saved) > 0) {
    // Unsave post
    $del = mysqli_query($con, "DELETE FROM saved_posts WHERE username='$userLoggedIn' AND post_id='$post_id'");
    if ($del) {
        echo json_encode([
            'status' => 'success',
            'saved' => false,
            'message' => 'Post removed from saved posts'
        ]);
    } else {
        echo json_encode(['status' => 'error', 'message' => 'Database error removing bookmark']);
    }
} else {
    // Save post
    $now = date("Y-m-d H:i:s");
    $ins = mysqli_query($con, "INSERT INTO saved_posts (username, post_id, date_saved) VALUES ('$userLoggedIn', '$post_id', '$now')");
    if ($ins) {
        echo json_encode([
            'status' => 'success',
            'saved' => true,
            'message' => 'Post saved successfully'
        ]);
    } else {
        echo json_encode(['status' => 'error', 'message' => 'Database error saving post']);
    }
}
?>