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

		<div class="convo_search_wrap">
			<i class="fa fa-search convo_search_icon"></i>
			<input type="text" id="convo_search_input" placeholder="Search conversations..." autocomplete="off">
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
						<div class="chat_header_sub">
							<span class="chat_header_handle">@<?php echo htmlspecialchars($user_to); ?></span>
							<span id="chat_typing_status" style="display:none;" class="chat_typing_indicator"><i class="fa fa-circle"></i> typing...</span>
						</div>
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
				<div class="message_row message_row_incoming" id="typing_bubble" style="display:none;">
					<div class="message incoming typing_bubble_box">
						<span class="typing_dot"></span>
						<span class="typing_dot"></span>
						<span class="typing_dot"></span>
					</div>
				</div>
			</div>

			<div class="message_post_area">
				<form action="messages.php?u=<?php echo urlencode($user_to); ?>" method="POST" class="message_form" id="chat_post_form">
					<input type="hidden" name="user_to" id="chat_user_to" value="<?php echo htmlspecialchars($user_to); ?>">
					<textarea name="message_body" id="message_textarea" placeholder="Type a message to <?php echo htmlspecialchars($user_to_obj->getFirstAndLastName()); ?>... (Enter to send, Shift+Enter for new line)" rows="1"></textarea>
					<button type="submit" name="post_message" id="message_submit" class="message_send_btn" title="Send message">
						<i class="fa fa-paper-plane"></i> <span>Send</span>
					</button>
				</form>
			</div>

			<script>
				(function() {
					var userTo = <?php echo json_encode($user_to); ?>;
					var messagesContainer = document.getElementById("scroll_messages");
					var textarea = document.getElementById("message_textarea");
					var form = document.getElementById("chat_post_form");
					var typingBubble = document.getElementById("typing_bubble");
					var typingHeader = document.getElementById("chat_typing_status");

					function scrollToBottom() {
						if(messagesContainer) {
							messagesContainer.scrollTop = messagesContainer.scrollHeight;
						}
					}
					scrollToBottom();

					// Auto-expand textarea
					if(textarea) {
						textarea.addEventListener("input", function() {
							this.style.height = "auto";
							this.style.height = Math.min(140, Math.max(38, this.scrollHeight)) + "px";
						});
					}

					// Compute highest existing message ID
					var lastMessageId = 0;
					function updateMaxMessageId() {
						var rows = document.querySelectorAll(".message_row[data-msg-id]");
						rows.forEach(function(row) {
							var id = parseInt(row.getAttribute("data-msg-id"), 10);
							if(!isNaN(id) && id > lastMessageId) {
								lastMessageId = id;
							}
						});
					}
					updateMaxMessageId();

					// Typing indicator broadcast
					var isCurrentlyTyping = false;
					var typingTimer = null;

					function sendTypingPing(status) {
						if(status === isCurrentlyTyping) return;
						isCurrentlyTyping = status;
						var fd = new FormData();
						fd.append("user_to", userTo);
						fd.append("typing", status ? "1" : "0");
						fetch("includes/handlers/ajax_typing_status.php", {
							method: "POST",
							body: fd
						}).catch(function(err) {});
					}

					if(textarea) {
						textarea.addEventListener("input", function() {
							if(textarea.value.trim().length > 0) {
								sendTypingPing(true);
								clearTimeout(typingTimer);
								typingTimer = setTimeout(function() {
									sendTypingPing(false);
								}, 2500);
							} else {
								sendTypingPing(false);
							}
						});
					}

					// AJAX send message
					function submitChatMessage() {
						var body = textarea.value.trim();
						if(body.length === 0) return;

						var fd = new FormData();
						fd.append("user_to", userTo);
						fd.append("message_body", body);

						textarea.value = "";
						textarea.style.height = "38px";
						sendTypingPing(false);

						fetch("includes/handlers/ajax_send_message.php", {
							method: "POST",
							body: fd
						})
						.then(function(res) { return res.json(); })
						.then(function(data) {
							if(data.status === "success") {
								// Remove empty state if present
								var emptyState = messagesContainer.querySelector(".chat_empty_state");
								if(emptyState) {
									emptyState.remove();
								}

								// Insert before typing bubble
								if(typingBubble) {
									typingBubble.insertAdjacentHTML("beforebegin", data.message_html);
								} else {
									messagesContainer.insertAdjacentHTML("beforeend", data.message_html);
								}

								if(data.message_id > lastMessageId) {
									lastMessageId = data.message_id;
								}
								scrollToBottom();

								// Update active convo preview in sidebar
								var activeConvo = document.querySelector(".dropdown_msg_link.active_convo");
								if(activeConvo) {
									var textEl = activeConvo.querySelector(".dropdown_msg_text");
									if(textEl) {
										textEl.innerHTML = "<span class='dropdown_msg_prefix'>You said: </span>" + (data.last_preview.replace(/^You: /, ''));
									}
									var timeEl = activeConvo.querySelector(".dropdown_msg_time");
									if(timeEl) {
										timeEl.textContent = data.time_formatted;
									}
								}
							}
						})
						.catch(function(err) {
							console.error("Failed to send message:", err);
						});
					}

					if(form && textarea) {
						form.addEventListener("submit", function(e) {
							e.preventDefault();
							submitChatMessage();
						});

						textarea.addEventListener("keydown", function(e) {
							if(e.key === "Enter" && !e.shiftKey) {
								e.preventDefault();
								submitChatMessage();
							}
						});
					}

					// Poller for typing status & live messages
					function pollChatUpdates() {
						fetch("includes/handlers/ajax_check_chat_updates.php?other_user=" + encodeURIComponent(userTo) + "&last_message_id=" + lastMessageId)
						.then(function(res) { return res.json(); })
						.then(function(data) {
							if(data.status === "success") {
								// 1. Typing status
								if(data.is_typing) {
									if(typingBubble) typingBubble.style.display = "";
									if(typingHeader) typingHeader.style.display = "inline-flex";
									scrollToBottom();
								} else {
									if(typingBubble) typingBubble.style.display = "none";
									if(typingHeader) typingHeader.style.display = "none";
								}

								// 2. Incoming messages
								if(data.has_new && data.new_messages_html) {
									var emptyState = messagesContainer.querySelector(".chat_empty_state");
									if(emptyState) {
										emptyState.remove();
									}
									if(typingBubble) {
										typingBubble.insertAdjacentHTML("beforebegin", data.new_messages_html);
									} else {
										messagesContainer.insertAdjacentHTML("beforeend", data.new_messages_html);
									}
									lastMessageId = Math.max(lastMessageId, data.last_message_id);
									scrollToBottom();
								}

								// 3. Seen status on outgoing messages
								if(data.seen_id && data.seen_id > 0) {
									var deliveredIcons = document.querySelectorAll(".message_row_outgoing .message_status_icon.delivered");
									deliveredIcons.forEach(function(icon) {
										var row = icon.closest(".message_row");
										if(row) {
											var msgId = parseInt(row.getAttribute("data-msg-id"), 10);
											if(!isNaN(msgId) && msgId <= data.seen_id) {
												icon.className = "message_status_icon seen";
												icon.setAttribute("title", "Seen");
												icon.innerHTML = "<i class='fa fa-check-circle'></i>";
											}
										}
									});
								}
							}
						})
						.catch(function(err) {});
					}

					// Poll every 3 seconds
					var chatPollInterval = setInterval(pollChatUpdates, 3000);
					window.addEventListener("beforeunload", function() {
						clearInterval(chatPollInterval);
						sendTypingPing(false);
					});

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

<script>
	// Conversation thread search filter
	(function() {
		var convoSearch = document.getElementById("convo_search_input");
		if(convoSearch) {
			convoSearch.addEventListener("input", function() {
				var q = this.value.trim().toLowerCase();
				var links = document.querySelectorAll(".loaded_conversations .dropdown_msg_link");
				var matches = 0;
				links.forEach(function(link) {
					var name = link.getAttribute("data-name") || "";
					var username = link.getAttribute("data-username") || "";
					if(!q || name.indexOf(q) !== -1 || username.indexOf(q) !== -1) {
						link.style.display = "";
						matches++;
					} else {
						link.style.display = "none";
					}
				});

				var noResults = document.getElementById("no_convo_search_results");
				if(q && matches === 0) {
					if(!noResults) {
						var el = document.createElement("div");
						el.id = "no_convo_search_results";
						el.className = "no_convos_msg";
						el.style.cssText = "padding:20px; text-align:center; color:var(--text-muted); font-size:13px;";
						el.textContent = "No conversations found matching \"" + q + "\"";
						document.querySelector(".loaded_conversations").appendChild(el);
					} else {
						noResults.style.display = "";
						noResults.textContent = "No conversations found matching \"" + q + "\"";
					}
				} else if(noResults) {
					noResults.style.display = "none";
				}
			});
		}
	})();
</script>

</div><!-- .wrapper -->
</body>
</html>
