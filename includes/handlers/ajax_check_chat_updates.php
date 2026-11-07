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
$other_user = trim($_REQUEST['other_user'] ?? '');
$last_message_id = (int)($_REQUEST['last_message_id'] ?? 0);

if (empty($other_user)) {
    echo json_encode(['status' => 'error', 'message' => 'Missing other_user']);
    exit();
}

$other_user = mysqli_real_escape_string($con, $other_user);

// 1. Check typing status (within past 4 seconds)
$typing_query = mysqli_query($con, "SELECT last_typed FROM typing_status WHERE username='$other_user' AND user_to='$userLoggedIn' AND last_typed >= NOW() - INTERVAL 4 SECOND");
$is_typing = (mysqli_num_rows($typing_query) > 0);

// 2. Check for new incoming messages
$new_msg_query = mysqli_query($con, "SELECT * FROM messages WHERE user_to='$userLoggedIn' AND user_from='$other_user' AND id > '$last_message_id' AND deleted='no' ORDER BY id ASC");
$has_new = (mysqli_num_rows($new_msg_query) > 0);
$new_messages_html = "";
$max_id = $last_message_id;

if ($has_new) {
    // Mark as opened
    mysqli_query($con, "UPDATE messages SET opened='yes' WHERE user_to='$userLoggedIn' AND user_from='$other_user' AND id > '$last_message_id'");

    while ($row = mysqli_fetch_assoc($new_msg_query)) {
        $id = $row['id'];
        if ($id > $max_id) $max_id = $id;

        $body = $row['body'];
        $clean_body = nl2br(htmlspecialchars($body, ENT_QUOTES, 'UTF-8'));
        $url_pattern = '/(https?:\/\/[^\s<]+)/i';
        $formatted_body = preg_replace($url_pattern, '<a href="$1" target="_blank" rel="noopener noreferrer" class="chat_link">$1</a>', $clean_body);
        $time_formatted = !empty($row['date']) ? date("g:i A", strtotime($row['date'])) : "";

        $button = "<span class='deleteButton' onclick='deleteMessage($id, this)' title='Delete message'><i class='fa fa-times'></i></span>";

        $new_messages_html .= "<div class='message_row message_row_incoming' data-msg-id='$id'>
                                <div class='message incoming' id='green'>
                                    $button
                                    <div class='message_text'>$formatted_body</div>
                                    " . (!empty($time_formatted) ? "<div class='message_meta'><span class='message_time'>$time_formatted</span></div>" : "") . "
                                </div>
                               </div>";
    }
}

// 3. Check if user's outgoing messages were seen
$seen_query = mysqli_query($con, "SELECT id FROM messages WHERE user_from='$userLoggedIn' AND user_to='$other_user' AND opened='yes' ORDER BY id DESC LIMIT 1");
$seen_id = 0;
if (mysqli_num_rows($seen_query) > 0) {
    $seen_id = (int)mysqli_fetch_assoc($seen_query)['id'];
}

echo json_encode([
    'status' => 'success',
    'is_typing' => $is_typing,
    'has_new' => $has_new,
    'new_messages_html' => $new_messages_html,
    'last_message_id' => $max_id,
    'seen_id' => $seen_id
]);
?>