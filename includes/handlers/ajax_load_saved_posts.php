<?php
require '../../config/config.php';
include("../classes/User.php");
include("../classes/Post.php");

$limit = 10;
$userLoggedIn = $_REQUEST['userLoggedIn'] ?? ($_SESSION['username'] ?? '');

if (!empty($userLoggedIn)) {
	$post = new Post($con, $userLoggedIn);
	$post->loadSavedPosts($_REQUEST, $limit);
}
?>