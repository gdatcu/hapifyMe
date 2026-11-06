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
$post_body = isset($_POST['post_body']) ? trim($_POST['post_body']) : '';

if ($post_id <= 0) {
    echo json_encode(['status' => 'error', 'message' => 'Invalid post ID']);
    exit();
}

// Check post existence and verify author
$check_query = mysqli_query($con, "SELECT added_by, body FROM posts WHERE id='$post_id' AND deleted='no'");
if (mysqli_num_rows($check_query) == 0) {
    echo json_encode(['status' => 'error', 'message' => 'Post not found or deleted']);
    exit();
}

$row = mysqli_fetch_array($check_query);
if ($row['added_by'] !== $userLoggedIn) {
    echo json_encode(['status' => 'error', 'message' => 'Unauthorized: you can only edit your own posts']);
    exit();
}

// Sanitize post body
$body = strip_tags($post_body);
$check_empty = preg_replace('/\s+/', '', $body);
if ($check_empty === '') {
    echo json_encode(['status' => 'error', 'message' => 'Post cannot be empty']);
    exit();
}

$body = mysqli_real_escape_string($con, $body);
$body = str_replace('\r\n', "\n", $body);
$body = nl2br($body);

// Check for YouTube links if present
$body_array = preg_split("/\s+/", $body);
foreach($body_array as $key => $value) {
    if(strpos($value, "www.youtube.com/watch?v=") !== false) {
        $link = preg_split("!&!", $value);
        $value = preg_replace("!watch\?v=!", "embed/", $link[0]);
        $value = "<br><iframe width=\'420\' height=\'315\' src=\'" . $value ."\'></iframe><br>";
        $body_array[$key] = $value;
    }
}
$body = implode(" ", $body_array);

// Update database
$update = mysqli_query($con, "UPDATE posts SET body='$body', edited='yes', date_edited=NOW() WHERE id='$post_id' AND added_by='$userLoggedIn'");

if ($update) {
    // Process hashtags for trends
    preg_match_all('/#([a-zA-Z0-9_]{2,50})/u', $body, $hash_matches);
    if (!empty($hash_matches[1])) {
        $post_obj = new Post($con, $userLoggedIn);
        foreach ($hash_matches[1] as $htag) {
            $post_obj->calculateTrend($htag);
        }
    }

    $clean_body = stripslashes($body);
    $formatted_html = Post::formatPostBody($clean_body);
    $raw_body = preg_replace('/<br\s*\/?>/i', "\n", $clean_body);

    echo json_encode([
        'status' => 'success',
        'body' => $formatted_html,
        'raw_body' => $raw_body,
        'is_edited' => true,
        'message' => 'Post updated successfully'
    ]);
} else {
    echo json_encode(['status' => 'error', 'message' => 'Database error while saving post']);
}
?>