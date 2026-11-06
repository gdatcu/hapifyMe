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
$valid_reactions = ['like', 'love', 'haha', 'wow', 'sad', 'angry'];
$reaction = isset($_POST['reaction']) && in_array($_POST['reaction'], $valid_reactions) ? $_POST['reaction'] : 'like';

// Emoji and label dictionary
$reaction_meta = [
    'like'  => ['emoji' => '👍', 'label' => 'Like',  'color' => '#3b82f6'],
    'love'  => ['emoji' => '❤️', 'label' => 'Love',  'color' => '#ef4444'],
    'haha'  => ['emoji' => '😂', 'label' => 'Haha',  'color' => '#f59e0b'],
    'wow'   => ['emoji' => '😮', 'label' => 'Wow',   'color' => '#eab308'],
    'sad'   => ['emoji' => '😢', 'label' => 'Sad',   'color' => '#38bdf8'],
    'angry' => ['emoji' => '😡', 'label' => 'Angry', 'color' => '#f97316']
];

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

// Check if user already reacted to this post
$check_query = mysqli_query($con, "SELECT id, type FROM likes WHERE username='$userLoggedIn' AND post_id='$post_id'");
$has_existing = (mysqli_num_rows($check_query) > 0);

$user_reaction = null;
$reacted = false;

if ($has_existing) {
    $existing_row = mysqli_fetch_array($check_query);
    $current_type = $existing_row['type'] ?? 'like';

    if ($current_type === $reaction) {
        // TOGGLE OFF: remove existing reaction
        $total_likes = max(0, $total_likes - 1);
        mysqli_query($con, "UPDATE posts SET likes='$total_likes' WHERE id='$post_id'");

        $total_user_likes = max(0, $total_user_likes - 1);
        mysqli_query($con, "UPDATE users SET num_likes='$total_user_likes' WHERE username='$user_liked'");

        mysqli_query($con, "DELETE FROM likes WHERE username='$userLoggedIn' AND post_id='$post_id'");
        $reacted = false;
        $user_reaction = null;
    } else {
        // SWITCH REACTION TYPE (e.g. from like to love)
        mysqli_query($con, "UPDATE likes SET type='$reaction' WHERE username='$userLoggedIn' AND post_id='$post_id'");
        $reacted = true;
        $user_reaction = $reaction;

        if ($user_liked != $userLoggedIn) {
            $notification = new Notification($con, $userLoggedIn);
            $notification->insertNotification($post_id, $user_liked, $reaction);
        }
    }
} else {
    // ADD NEW REACTION
    $total_likes++;
    mysqli_query($con, "UPDATE posts SET likes='$total_likes' WHERE id='$post_id'");

    $total_user_likes++;
    mysqli_query($con, "UPDATE users SET num_likes='$total_user_likes' WHERE username='$user_liked'");

    mysqli_query($con, "INSERT INTO likes VALUES(default, '$userLoggedIn', '$post_id', '$reaction')");
    $reacted = true;
    $user_reaction = $reaction;

    if ($user_liked != $userLoggedIn) {
        $notification = new Notification($con, $userLoggedIn);
        $notification->insertNotification($post_id, $user_liked, $reaction);
    }
}

// Fetch top 3 reaction types for this post
$top_query = mysqli_query($con, "SELECT type, COUNT(*) as cnt FROM likes WHERE post_id='$post_id' GROUP BY type ORDER BY cnt DESC LIMIT 3");
$top_emojis = [];
while ($t_row = mysqli_fetch_assoc($top_query)) {
    $t = $t_row['type'];
    if (isset($reaction_meta[$t])) {
        $top_emojis[] = $reaction_meta[$t]['emoji'];
    }
}

$summary_html = "";
if ($total_likes > 0) {
    $emojis_str = implode("", $top_emojis);
    $summary_html = "<span class='react_badges'>$emojis_str</span> <span class='react_count'>$total_likes</span>";
}

$active_meta = $user_reaction && isset($reaction_meta[$user_reaction]) ? $reaction_meta[$user_reaction] : null;

echo json_encode([
    'status'        => 'success',
    'reacted'       => $reacted,
    'user_reaction' => $user_reaction,
    'total_likes'   => $total_likes,
    'summary_html'  => $summary_html,
    'btn_emoji'     => $active_meta ? $active_meta['emoji'] : '👍',
    'btn_label'     => $active_meta ? $active_meta['label'] : 'Like',
    'btn_color'     => $active_meta ? $active_meta['color'] : ''
]);
