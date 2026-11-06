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
$poll_id = isset($_POST['poll_id']) ? (int)$_POST['poll_id'] : 0;
$option_id = isset($_POST['option_id']) ? (int)$_POST['option_id'] : 0;

if ($poll_id <= 0 || $option_id <= 0) {
    echo json_encode(['status' => 'error', 'message' => 'Invalid poll or option ID']);
    exit();
}

// Check poll exists and is open
$poll_query = mysqli_query($con, "SELECT * FROM polls WHERE id='$poll_id'");
if (mysqli_num_rows($poll_query) == 0) {
    echo json_encode(['status' => 'error', 'message' => 'Poll not found']);
    exit();
}
$poll = mysqli_fetch_assoc($poll_query);
if ($poll['closed'] === 'yes') {
    echo json_encode(['status' => 'error', 'message' => 'This poll has ended']);
    exit();
}

// Verify option belongs to this poll
$opt_query = mysqli_query($con, "SELECT id FROM poll_options WHERE id='$option_id' AND poll_id='$poll_id'");
if (mysqli_num_rows($opt_query) == 0) {
    echo json_encode(['status' => 'error', 'message' => 'Invalid option for this poll']);
    exit();
}

// Check if user already voted
$vote_check = mysqli_query($con, "SELECT id FROM poll_votes WHERE poll_id='$poll_id' AND username='$userLoggedIn'");
if (mysqli_num_rows($vote_check) > 0) {
    echo json_encode(['status' => 'error', 'message' => 'You have already voted in this poll']);
    exit();
}

// Record vote
$now = date("Y-m-d H:i:s");
$insert_vote = mysqli_query($con, "INSERT INTO poll_votes (poll_id, option_id, username, date_voted) VALUES ('$poll_id', '$option_id', '$userLoggedIn', '$now')");
$update_count = mysqli_query($con, "UPDATE poll_options SET votes=votes+1 WHERE id='$option_id'");

if ($insert_vote && $update_count) {
    $post_obj = new Post($con, $userLoggedIn);
    $updated_html = $post_obj->getPollHtmlByPollId($poll_id, $userLoggedIn);

    echo json_encode([
        'status' => 'success',
        'poll_id' => $poll_id,
        'poll_html' => $updated_html,
        'message' => 'Vote recorded successfully'
    ]);
} else {
    echo json_encode(['status' => 'error', 'message' => 'Database error recording vote']);
}
?>