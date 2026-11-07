<?php
require '../../config/config.php';

header('Content-Type: application/json');

if (!isset($_SESSION['username'])) {
    echo json_encode(['status' => 'error', 'message' => 'Not authenticated']);
    exit();
}

$userLoggedIn = $_SESSION['username'];
$post_id = (int)($_POST['post_id'] ?? 0);

if ($post_id <= 0) {
    echo json_encode(['status' => 'error', 'message' => 'Invalid post ID']);
    exit();
}

$query = mysqli_query($con, "SELECT id, added_by, pinned FROM posts WHERE id='$post_id' AND deleted='no'");

if (mysqli_num_rows($query) === 0) {
    echo json_encode(['status' => 'error', 'message' => 'Post not found or has been deleted']);
    exit();
}

$row = mysqli_fetch_assoc($query);

if ($row['added_by'] !== $userLoggedIn) {
    echo json_encode(['status' => 'error', 'message' => 'Unauthorized: You can only pin your own posts to your profile']);
    exit();
}

$current_pinned = $row['pinned'] ?? 'no';

if ($current_pinned === 'yes') {
    // Unpin post
    mysqli_query($con, "UPDATE posts SET pinned='no' WHERE id='$post_id'");
    echo json_encode([
        'status' => 'success',
        'action' => 'unpinned',
        'post_id' => $post_id,
        'message' => 'Post unpinned from your profile'
    ]);
} else {
    // Unpin any previously pinned post by this author
    mysqli_query($con, "UPDATE posts SET pinned='no' WHERE added_by='$userLoggedIn' AND pinned='yes'");
    // Pin target post
    mysqli_query($con, "UPDATE posts SET pinned='yes' WHERE id='$post_id'");
    echo json_encode([
        'status' => 'success',
        'action' => 'pinned',
        'post_id' => $post_id,
        'message' => 'Post pinned to the top of your profile'
    ]);
}
?>
