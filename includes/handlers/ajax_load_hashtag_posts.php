<?php
require '../../config/config.php';
include("../classes/User.php");
include("../classes/Post.php");

$limit = 10;
$userLoggedIn = $_REQUEST['userLoggedIn'] ?? ($_SESSION['username'] ?? '');
$tag = $_REQUEST['tag'] ?? '';

if (!empty($userLoggedIn) && !empty($tag)) {
	$post = new Post($con, $userLoggedIn);
	$post->loadHashtagPosts($tag, $_REQUEST, $limit);
}
?>
