<?php
require '../../config/config.php';
include("../classes/User.php");
include("../classes/Message.php");

header('Content-Type: application/json');

if (!isset($_SESSION['username'])) {
    echo json_encode(['status' => 'error', 'message' => 'Not authenticated']);
    exit();
}

$userLoggedIn = $_SESSION['username'];
$user_to = trim($_POST['user_to'] ?? '');
$body = trim($_POST['message_body'] ?? '');

if (empty($user_to) || empty($body)) {
    echo json_encode(['status' => 'error', 'message' => 'User and message body cannot be empty']);
    exit();
}

$user_to_obj = new User($con, $user_to);
if (!$user_to_obj->userExists() || $user_to_obj->isClosed()) {
    echo json_encode(['status' => 'error', 'message' => 'User does not exist or account is closed']);
    exit();
}

$message_obj = new Message($con, $userLoggedIn);
$date = date("Y-m-d H:i:s");
$clean_body = mysqli_real_escape_string($con, $body);

// Clear typing status
mysqli_query($con, "DELETE FROM typing_status WHERE username='$userLoggedIn' AND user_to='$user_to'");

$message_obj->sendMessage($user_to, $clean_body, $date);
$inserted_id = mysqli_insert_id($con);

// Format outgoing message HTML
$escaped_body = nl2br(htmlspecialchars($body, ENT_QUOTES, 'UTF-8'));
$url_pattern = '/(https?:\/\/[^\s<]+)/i';
$formatted_body = preg_replace($url_pattern, '<a href="$1" target="_blank" rel="noopener noreferrer" class="chat_link">$1</a>', $escaped_body);
$time_formatted = date("g:i A", strtotime($date));

$button = "<span class='deleteButton' onclick='deleteMessage($inserted_id, this)' title='Delete message'><i class='fa fa-times'></i></span>";

$message_html = "<div class='message_row message_row_outgoing' data-msg-id='$inserted_id'>
                    <div class='message outgoing' id='blue'>
                        $button
                        <div class='message_text'>$formatted_body</div>
                        <div class='message_meta'>
                            <span class='message_time'>$time_formatted</span>
                            <span class='message_status_icon delivered' title='Delivered'><i class='fa fa-check'></i></span>
                        </div>
                    </div>
                 </div>";

$preview_body = (strlen($body) >= 30) ? substr($body, 0, 30) . "..." : $body;

echo json_encode([
    'status' => 'success',
    'message_id' => $inserted_id,
    'message_html' => $message_html,
    'last_preview' => "You: " . htmlspecialchars($preview_body),
    'time_formatted' => "Just now"
]);
?>