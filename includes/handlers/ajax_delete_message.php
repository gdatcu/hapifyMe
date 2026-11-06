<?php
require_once __DIR__ . '/../../config/config.php';

if(isset($_POST['id'])) {
	$id = mysqli_real_escape_string($con, $_POST['id']);

	$query = mysqli_query($con, "DELETE FROM messages WHERE id='$id'");
}
?>
