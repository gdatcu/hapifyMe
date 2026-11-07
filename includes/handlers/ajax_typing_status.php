<?php
require '../../config/config.php';

header('Content-Type: application/json');

if (!isset($_SESSION['username'])) {
    echo json_encode(['status' => 'error', 'message' => 'Not authenticated']);
    exit();
}

$userLoggedIn = $_SESSION['username'];
$action = $_POST['action'] ?? '';
$typing = $_POST['typing'] ?? null;
$user_to = trim($_POST['user_to'] ?? '');

if (empty($user_to)) {
    echo json_encode(['status' => 'error', 'message' => 'Missing target user']);
    exit();
}

$user_to = mysqli_real_escape_string($con, $user_to);

$is_typing_action = ($action === 'typing' || $typing === '1' || $typing === 1 || $typing === 'true');
$is_stop_action = ($action === 'stop' || $typing === '0' || $typing === 0 || $typing === 'false');

if ($is_typing_action) {
    $now = date("Y-m-d H:i:s");
    mysqli_query($con, "REPLACE INTO typing_status (username, user_to, last_typed) VALUES ('$userLoggedIn', '$user_to', '$now')");
    echo json_encode(['status' => 'success', 'typing' => true]);
} elseif ($is_stop_action) {
    mysqli_query($con, "DELETE FROM typing_status WHERE username='$userLoggedIn' AND user_to='$user_to'");
    echo json_encode(['status' => 'success', 'typing' => false]);
} else {
    echo json_encode(['status' => 'error', 'message' => 'Invalid action']);
}
?>
