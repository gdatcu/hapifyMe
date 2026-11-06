<?php 
require '../../config/config.php';

header('Content-Type: application/json');

if (!isset($_SESSION['username'])) {
	echo json_encode(['status' => 'error', 'message' => 'Unauthorized']);
	exit();
}

$userLoggedIn = $_SESSION['username'];
$post_id = isset($_GET['post_id']) ? (int)$_GET['post_id'] : (isset($_POST['post_id']) ? (int)$_POST['post_id'] : 0);

if ($post_id <= 0) {
	echo json_encode(['status' => 'error', 'message' => 'Invalid post ID']);
	exit();
}

$result = $_POST['result'] ?? '';

if ($result === 'true' || $result === true || $result === '1' || $result === 1) {
	// Verify post existence and ownership
	$check_query = mysqli_query($con, "SELECT id, added_by, user_to FROM posts WHERE id='$post_id' AND deleted='no'");
	if (mysqli_num_rows($check_query) === 0) {
		echo json_encode(['status' => 'error', 'message' => 'Post not found or already deleted']);
		exit();
	}

	$row = mysqli_fetch_assoc($check_query);
	$added_by = $row['added_by'];
	$user_to  = $row['user_to'];

	// Strictly verify author or wall recipient ownership
	if ($userLoggedIn !== $added_by && $userLoggedIn !== $user_to) {
		echo json_encode(['status' => 'error', 'message' => 'Forbidden: You do not have permission to delete this post']);
		exit();
	}

	// Soft-delete post
	$delete_query = mysqli_query($con, "UPDATE posts SET deleted='yes' WHERE id='$post_id'");

	// Decrement post author's post count
	mysqli_query($con, "UPDATE users SET num_posts = GREATEST(0, num_posts - 1) WHERE username='$added_by'");

	echo json_encode(['status' => 'success', 'post_id' => $post_id, 'message' => 'Post deleted successfully']);
	exit();
}

echo json_encode(['status' => 'cancelled', 'message' => 'Action cancelled']);
exit();
?>
