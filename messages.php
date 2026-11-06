<?php 
include("includes/header.php");

$message_obj = new Message($con, $userLoggedIn);

if(isset($_GET['u']))
	$user_to = $_GET['u'];
else {
	$user_to = $message_obj->getMostRecentUser();
	if($user_to == false)
		$user_to = 'new';
}

if($user_to != "new")
	$user_to_obj = new User($con, $user_to);

if(isset($_POST['post_message'])) {
	if(isset($_POST['message_body']) && trim($_POST['message_body']) != "") {
		$body = mysqli_real_escape_string($con, $_POST['message_body']);
		$date = date("Y-m-d H:i:s");
		$message_obj->sendMessage($user_to, $body, $date);
	}
}
?>

<div class="messages_page_container">
	<!-- Left Panel: Conversations List -->
	<aside class="messages_sidebar modern_card">
		<div class="messages_sidebar_header">
			<h3 class="messages_title"><i class="fa fa-comments" style="color:var(--primary);"></i> Messages</h3>
			<a href="messages.php?u=new" class="new_msg_btn" title="Compose New Message">
				<i class="fa fa-pencil-square-o"></i> <span>New</span>
			</a>
		</div>

		<div class="loaded_conversations">
			<?php echo $message_obj->getConvos($user_to); ?>
		</div>
	</aside>

	<!-- Right Panel: Chat Thread Window -->
	<main class="chat_window modern_card">
		<?php if($user_to != "new"): ?>
			<div class="chat_header">
				<a href="<?php echo htmlspecialchars($user_to); ?>" class="chat_header_user">
					<div class="chat_avatar_wrap">
						<img src="<?php echo $user_to_obj->getProfilePic(); ?>" onerror="this.src='assets/images/profile_pics/defaults/head_deep_blue.png'" class="chat_header_avatar" alt="User avatar">
						<span class="chat_online_badge" title="Active"></span>
					</div>
					<div>
						<h4 class="chat_header_name"><?php echo htmlspecialchars($user_to_obj->getFirstAndLastName()); ?></h4>
						<span class="chat_header_handle">@<?php echo htmlspecialchars($user_to); ?></span>
					</div>
				</a>
				<div class="chat_header_actions">
					<a href="<?php echo htmlspecialchars($user_to); ?>" class="chat_view_profile_btn">
						<i class="fa fa-user"></i> <span>View Profile</span>
					</a>
				</div>
			</div>

			<div class="loaded_messages" id="scroll_messages">
				<?php echo $message_obj->getMessages($user_to); ?>
			</div>

			<div class="message_post_area">
				<form action="messages.php?u=<?php echo urlencode($user_to); ?>" method="POST" class="message_form" id="chat_post_form">
					<textarea name="message_body" id="message_textarea" placeholder="Type a message to <?php echo htmlspecialchars($user_to_obj->getFirstAndLastName()); ?>... (Enter to send, Shift+Enter for new line)" rows="1"></textarea>
					<button type="submit" name="post_message" id="message_submit" class="message_send_btn" title="Send message">
						<i class="fa fa-paper-plane"></i> <span>Send</span>
					</button>
				</form>
			</div>

			<script>
				(function() {
					var div = document.getElementById("scroll_messages");
					if(div) {
						div.scrollTop = div.scrollHeight;
					}
					var textarea = document.getElementById("message_textarea");
					var form = document.getElementById("chat_post_form");
					if(textarea && form) {
						textarea.addEventListener("input", function() {
							this.style.height = "auto";
							this.style.height = Math.min(140, Math.max(38, this.scrollHeight)) + "px";
						});

						textarea.addEventListener("keydown", function(e) {
							if(e.key === "Enter" && !e.shiftKey) {
								e.preventDefault();
								if(textarea.value.trim().length > 0) {
									form.submit();
								}
							}
						});
					}
				})();
			</script>

		<?php else: ?>
			<div class="chat_header">
				<h4 class="chat_header_name"><i class="fa fa-edit" style="color:var(--primary);"></i> Compose New Message</h4>
			</div>

			<div class="new_convo_search_box">
				<div class="new_convo_hero">
					<i class="fa fa-paper-plane-o new_convo_icon"></i>
					<h3>New Conversation</h3>
					<p class="new_convo_desc">Search for any friend by name to start a new chat thread:</p>
				</div>
				<div class="search_input_wrap">
					<i class="fa fa-search search_icon_inside"></i>
					<input type="text" onkeyup='getUsers(this.value, "<?php echo $userLoggedIn; ?>")' name="q" placeholder="Type a friend's name..." autocomplete="off" id="search_text_input" class="search_page_input">
				</div>
				<div class="results" style="margin-top: 14px;"></div>
			</div>
		<?php endif; ?>
	</main>
</div>

</div><!-- .wrapper -->
</body>
</html>
