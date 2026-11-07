$(document).ready(function() {
	// =========================================================================
	// Composer Poll Creator Interactions
	// =========================================================================
	var $pollToggleBtn = $("#poll_toggle_btn");
	var $pollBox = $("#composer_poll_box");
	var $pollOptionsList = $("#poll_options_list");
	var $addPollOptBtn = $("#add_poll_option_btn");
	var $closePollBtn = $("#close_poll_btn");

	if ($pollToggleBtn.length && $pollBox.length) {
		$pollToggleBtn.on("click", function(e) {
			e.preventDefault();
			$pollBox.slideToggle(200, function() {
				if ($pollBox.is(":visible")) {
					$("#poll_question").focus();
					$pollToggleBtn.addClass("active");
				} else {
					$pollToggleBtn.removeClass("active");
				}
			});
		});

		$closePollBtn.on("click", function(e) {
			e.preventDefault();
			$pollBox.slideUp(200, function() {
				$pollToggleBtn.removeClass("active");
				$("#poll_question").val("");
				$pollOptionsList.find(".poll_opt_input").val("");
				while ($pollOptionsList.children().length > 2) {
					$pollOptionsList.children().last().remove();
				}
				$addPollOptBtn.show();
			});
		});

		$addPollOptBtn.on("click", function(e) {
			e.preventDefault();
			var count = $pollOptionsList.children().length;
			if (count < 4) {
				var newNum = count + 1;
				var $newOpt = $(
					'<div class="poll_opt_item" style="display:none;">' +
						'<input type="text" name="poll_options[]" class="poll_field poll_opt_input" placeholder="Option ' + newNum + '" maxlength="200">' +
						'<button type="button" class="btn_remove_poll_opt" title="Remove option"><i class="fa fa-times"></i></button>' +
					'</div>'
				);
				$pollOptionsList.append($newOpt);
				$newOpt.slideDown(150, function() {
					$newOpt.find("input").focus();
				});

				if ($pollOptionsList.children().length >= 4) {
					$addPollOptBtn.hide();
				}
			}
		});

		$(document).on("click", ".btn_remove_poll_opt", function(e) {
			e.preventDefault();
			var $item = $(this).closest(".poll_opt_item");
			$item.slideUp(150, function() {
				$item.remove();
				$pollOptionsList.find(".poll_opt_input").each(function(idx) {
					$(this).attr("placeholder", "Option " + (idx + 1));
				});
				if ($pollOptionsList.children().length < 4) {
					$addPollOptBtn.show();
				}
			});
		});
	}


	$('#search_text_input').focus(function() {
		if(window.matchMedia( "(min-width: 800px)" ).matches) {
			$(this).animate({width: '250px'}, 500);
		}
	});

	$('.button_holder').on('click', function() {
		document.search_form.submit();
	})

	//Button for profile post
	$('#submit_profile_post').click(function(){
		var bodyVal = $("form.profile_post textarea[name='post_body']").val();
		if (!bodyVal || !bodyVal.trim()) {
			$("form.profile_post textarea[name='post_body']").focus();
			return;
		}

		var btn = $(this);
		btn.prop('disabled', true).html('<i class="fa fa-spinner fa-spin"></i> Posting...');

		var formData = new FormData($("form.profile_post")[0]);

		$.ajax({
			type: "POST",
			url: "includes/handlers/ajax_submit_profile_post.php",
			data: formData,
			processData: false,
			contentType: false,
			success: function(msg) {
				$("#post_form").modal('hide');
				location.reload();
			},
			error: function() {
				btn.prop('disabled', false).text('Post');
				alert('Could not submit post. Please check your connection and try again.');
			}
		});
	});

	// Modern Post Composer: auto-expand and character counter
	$('#post_text').on('input', function() {
		this.style.height = 'auto';
		this.style.height = Math.max(50, this.scrollHeight) + 'px';

		var len = $(this).val().length;
		var counter = $('#char_counter');
		counter.text(len + ' / 280');

		if (len > 280) {
			counter.addClass('char_counter_danger').removeClass('char_counter_warn');
			$('#post_button').prop('disabled', true).addClass('btn_disabled');
		} else if (len > 240) {
			counter.addClass('char_counter_warn').removeClass('char_counter_danger');
			$('#post_button').prop('disabled', false).removeClass('btn_disabled');
		} else {
			counter.removeClass('char_counter_warn char_counter_danger');
			$('#post_button').prop('disabled', false).removeClass('btn_disabled');
		}
	});

	// Modern Post Composer: Live Image Preview
	$('#fileToUpload').on('change', function() {
		var file = this.files && this.files[0];
		if (file) {
			var validTypes = ['image/jpeg', 'image/png', 'image/jpg'];
			if (validTypes.indexOf(file.type.toLowerCase()) === -1) {
				alert('Please select a valid image file (PNG, JPG, JPEG).');
				$(this).val('');
				$('#image_preview_wrapper').hide();
				return;
			}
			if (file.size > 10 * 1024 * 1024) {
				alert('Selected image exceeds the 10MB limit.');
				$(this).val('');
				$('#image_preview_wrapper').hide();
				return;
			}

			var reader = new FileReader();
			reader.onload = function(e) {
				$('#image_preview').attr('src', e.target.result);
				var sizeFormatted = (file.size / 1024 / 1024).toFixed(2) + ' MB';
				if (file.size < 1024 * 1024) {
					sizeFormatted = (file.size / 1024).toFixed(0) + ' KB';
				}
				$('#preview_filename').text(file.name + ' (' + sizeFormatted + ')');
				$('#image_preview_wrapper').slideDown(200);
			};
			reader.readAsDataURL(file);
		} else {
			$('#image_preview_wrapper').hide();
		}
	});

	// Remove Selected Image
	$('#remove_image_btn').on('click', function(e) {
		e.preventDefault();
		$('#fileToUpload').val('');
		$('#image_preview').attr('src', '');
		$('#preview_filename').text('');
		$('#image_preview_wrapper').slideUp(200);
	});


});


$(document).click(function(e){

	if(e.target.className != "search_results" && e.target.id != "search_text_input") {

		$(".search_results").html("");
		$('.search_results_footer').html("");
		$('.search_results_footer').toggleClass("search_results_footer_empty");
		$('.search_results_footer').toggleClass("search_results_footer");
	}

	if(e.target.className != "dropdown_data_window") {

		$(".dropdown_data_window").html("");
		$(".dropdown_data_window").css({"padding" : "0px", "height" : "0px"});
	}


});

function deleteMessage(messageId, element) {
	$.post("includes/handlers/ajax_delete_message.php", {id:messageId}, function(data) {
		var $msg = $(element).closest(".message");
		$msg.addClass("is_deleted").html("<span class='deleted_note'><i class='fa fa-trash-o'></i> Message deleted</span>");
		setTimeout(function() {
			var $row = $msg.closest(".message_row");
			if ($row.length) {
				$row.fadeOut(250, function() { $(this).remove(); });
			} else {
				$msg.fadeOut(250, function() { $(this).remove(); });
			} 
		}, 900);
	});
}

function getUsers(value, user) {
	$.post("includes/handlers/ajax_friend_search.php", {query:value, userLoggedIn:user}, function(data) {
		$(".results").html(data);
	});
}

function getDropdownData(user, type) {

	if($(".dropdown_data_window").css("height") == "0px") {

		var pageName;

		if(type == 'notification') {
			pageName = "ajax_load_notifications.php";
			$("span").remove("#unread_notification");
		}
		else if (type == 'message') {
			pageName = "ajax_load_messages.php";
			$("span").remove("#unread_message");
		}

		var ajaxreq = $.ajax({
			url: "includes/handlers/" + pageName,
			type: "POST",
			data: "page=1&userLoggedIn=" + user,
			cache: false,

			success: function(response) {
				$(".dropdown_data_window").html(response);
				$(".dropdown_data_window").css({"padding" : "0px", "height": "280px", "border" : "1px solid #DADADA"});
				$("#dropdown_data_type").val(type);
			}

		});

	}
	else {
		$(".dropdown_data_window").html("");
		$(".dropdown_data_window").css({"padding" : "0px", "height": "0px", "border" : "none"});
	}

}


function getLiveSearchUsers(value, user) {

	$.post("includes/handlers/ajax_search.php", {query:value, userLoggedIn: user}, function(data) {

		if($(".search_results_footer_empty")[0]) {
			$(".search_results_footer_empty").toggleClass("search_results_footer");
			$(".search_results_footer_empty").toggleClass("search_results_footer_empty");
		}

		$('.search_results').html(data);
		$('.search_results_footer').html("<a href='search.php?q=" + value + "'>See All Results</a>");

		if(data == "") {
			$('.search_results_footer').html("");
			$('.search_results_footer').toggleClass("search_results_footer_empty");
			$('.search_results_footer').toggleClass("search_results_footer");
		}

	});

}










// Rich Reactions & Post Actions
function submitReaction(postId, reactionType, el, ev) {
	var e = ev || window.event;
	if (e) {
		if (typeof e.stopPropagation === "function") e.stopPropagation();
		if (typeof e.preventDefault === "function") e.preventDefault();
	}
	var $container = $("#reactions_container_" + postId);
	var $btn = $("#react_btn_" + postId);
	var $summary = $("#reactions_summary_" + postId);

	// Hide popover immediately upon selecting a reaction
	$container.removeClass("active");
	var $popover = $container.find(".reactions_popover");
	$popover.css("pointer-events", "none");
	setTimeout(function() {
		$popover.css("pointer-events", "");
	}, 350);

	// Optimistic animation feedback
	$btn.addClass("animating");
	setTimeout(function() { $btn.removeClass("animating"); }, 300);

	$.post("includes/handlers/ajax_like.php", { post_id: postId, reaction: reactionType }, function(response) {
		if (response && response.status === 'success') {
			$btn.find(".react_icon").text(response.btn_emoji);
			$btn.find(".like_count_label").text(response.btn_label);
			$btn.css("color", response.btn_color || "");
			$btn.attr("data-current-reaction", response.user_reaction || "");

			if (response.reacted) {
				$btn.addClass("reacted");
			} else {
				$btn.removeClass("reacted");
				$btn.css("color", "");
			}

			$summary.html(response.summary_html);
		}
	}, "json");
}

function toggleDefaultReaction(postId, btn, ev) {
	var e = ev || window.event;
	if (e) {
		if (typeof e.stopPropagation === "function") e.stopPropagation();
		if (typeof e.preventDefault === "function") e.preventDefault();
	}
	var $btn = $(btn);
	var curReaction = $btn.attr("data-current-reaction");
	var targetReaction = curReaction ? curReaction : "like";
	submitReaction(postId, targetReaction, btn, e);
}

// Backward compatibility for togglePostLike
function togglePostLike(postId, btn, ev) {
	toggleDefaultReaction(postId, btn, ev);
}

// Copy Post Link to Clipboard
function copyPostLink(postId, btn, ev) {
	var e = ev || window.event;
	if (e) {
		if (typeof e.stopPropagation === "function") e.stopPropagation();
		if (typeof e.preventDefault === "function") e.preventDefault();
	}
	var $btn = $(btn);
	var originalHtml = $btn.html();
	var fullUrl = window.location.origin + window.location.pathname.replace(/\/[^\/]*$/, '/') + "post.php?id=" + postId;

	function showSuccess() {
		$btn.addClass("copied").html("<i class='fa fa-check' style='color:#10b981;'></i> <span>Copied!</span>");
		setTimeout(function() {
			$btn.removeClass("copied").html(originalHtml);
		}, 2000);
	}

	if (navigator.clipboard && window.isSecureContext) {
		navigator.clipboard.writeText(fullUrl).then(showSuccess).catch(fallbackCopy);
	} else {
		fallbackCopy();
	}

	function fallbackCopy() {
		var tempInput = document.createElement("input");
		tempInput.value = fullUrl;
		document.body.appendChild(tempInput);
		tempInput.select();
		try {
			document.execCommand("copy");
			showSuccess();
		} catch (err) {
			console.error("Copy failed", err);
		}
		document.body.removeChild(tempInput);
	}
}

function toggleSavePost(postId, btn, ev) {
	var e = ev || window.event;
	if (e) {
		if (typeof e.stopPropagation === "function") e.stopPropagation();
		if (typeof e.preventDefault === "function") e.preventDefault();
	}
	var $btn = $(btn);
	var isSaved = $btn.hasClass("saved");

	// Optimistic UI toggle
	if (isSaved) {
		$btn.removeClass("saved");
		$btn.find("i").removeClass("fa-bookmark").addClass("fa-bookmark-o");
		$btn.find("span").text("Save");
		$btn.attr("title", "Save post");
	} else {
		$btn.addClass("saved");
		$btn.find("i").removeClass("fa-bookmark-o").addClass("fa-bookmark");
		$btn.find("span").text("Saved");
		$btn.attr("title", "Remove from saved");
	}

	$.ajax({
		url: "includes/handlers/ajax_save_post.php",
		type: "POST",
		data: { post_id: postId },
		dataType: "json",
		success: function(response) {
			if (response && response.status === 'success') {
				if (response.saved) {
					$btn.addClass("saved");
					$btn.find("i").removeClass("fa-bookmark-o").addClass("fa-bookmark");
					$btn.find("span").text("Saved");
					$btn.attr("title", "Remove from saved");
				} else {
					$btn.removeClass("saved");
					$btn.find("i").removeClass("fa-bookmark").addClass("fa-bookmark-o");
					$btn.find("span").text("Save");
					$btn.attr("title", "Save post");

					// If on saved.php and unsaved a post, smoothly animate removal
					if (window.location.pathname.indexOf("saved.php") !== -1) {
						var $post = $btn.closest(".status_post");
						var $commentBox = $post.next(".post_comment");
						var $hr = $commentBox.next("hr");
						$post.add($commentBox).add($hr).slideUp(300, function() {
							$(this).remove();
							var remaining = $(".posts_area .status_post").length;
							var $counter = $("#saved_posts_counter");
							if ($counter.length) {
								$counter.text(remaining);
							}
							if (remaining === 0) {
								location.reload();
							}
						});
					}
				}
			} else {
				// Revert on error
				if (isSaved) {
					$btn.addClass("saved");
					$btn.find("i").removeClass("fa-bookmark-o").addClass("fa-bookmark");
					$btn.find("span").text("Saved");
				} else {
					$btn.removeClass("saved");
					$btn.find("i").removeClass("fa-bookmark").addClass("fa-bookmark-o");
					$btn.find("span").text("Save");
				}
			}
		},
		error: function() {
			// Revert on network failure
			if (isSaved) {
				$btn.addClass("saved");
				$btn.find("i").removeClass("fa-bookmark-o").addClass("fa-bookmark");
				$btn.find("span").text("Saved");
			} else {
				$btn.removeClass("saved");
				$btn.find("i").removeClass("fa-bookmark").addClass("fa-bookmark-o");
				$btn.find("span").text("Save");
			}
		}
	});
}

function openEditPost(postId, ev) {
	var e = ev || window.event;
	if (e) {
		if (typeof e.stopPropagation === "function") e.stopPropagation();
		if (typeof e.preventDefault === "function") e.preventDefault();
	}
	var $content = $("#post_body_content_" + postId);
	var $rawTextarea = $("#raw_post_body_" + postId);
	var $editContainer = $("#inline_edit_" + postId);
	var $editTextarea = $("#edit_textarea_" + postId);

	if (!$editContainer.length) return;

	var rawText = $rawTextarea.val() || "";
	$editTextarea.val(rawText);

	$content.hide();
	$editContainer.slideDown(150, function() {
		$editTextarea.focus();
		var len = $editTextarea.val().length;
		if ($editTextarea[0].setSelectionRange) {
			$editTextarea[0].setSelectionRange(len, len);
		}
		$editTextarea.css("height", "auto");
		$editTextarea.css("height", Math.max(70, $editTextarea[0].scrollHeight) + "px");
	});

	$editTextarea.off("keydown.edit").on("keydown.edit", function(ke) {
		if (ke.key === "Escape" || ke.keyCode === 27) {
			cancelEditPost(postId, ke);
		} else if ((ke.ctrlKey || ke.metaKey) && (ke.key === "Enter" || ke.keyCode === 13)) {
			saveEditPost(postId, ke);
		}
	});

	$editTextarea.off("input.edit").on("input.edit", function() {
		this.style.height = "auto";
		this.style.height = Math.max(70, this.scrollHeight) + "px";
	});
}

function cancelEditPost(postId, ev) {
	var e = ev || window.event;
	if (e) {
		if (typeof e.stopPropagation === "function") e.stopPropagation();
		if (typeof e.preventDefault === "function") e.preventDefault();
	}
	var $content = $("#post_body_content_" + postId);
	var $editContainer = $("#inline_edit_" + postId);

	$editContainer.slideUp(150, function() {
		$content.fadeIn(150);
	});
}

function saveEditPost(postId, ev) {
	var e = ev || window.event;
	if (e) {
		if (typeof e.stopPropagation === "function") e.stopPropagation();
		if (typeof e.preventDefault === "function") e.preventDefault();
	}
	var $content = $("#post_body_content_" + postId);
	var $rawTextarea = $("#raw_post_body_" + postId);
	var $editContainer = $("#inline_edit_" + postId);
	var $editTextarea = $("#edit_textarea_" + postId);
	var $saveBtn = $("#save_edit_btn_" + postId);
	var $badge = $("#edited_badge_" + postId);

	var newText = $.trim($editTextarea.val());
	if (newText === "") {
		$editTextarea.focus();
		$editTextarea.addClass("edit_input_error");
		setTimeout(function() { $editTextarea.removeClass("edit_input_error"); }, 600);
		return;
	}

	var originalSaveHtml = $saveBtn.html();
	$saveBtn.prop("disabled", true).html("<i class='fa fa-spinner fa-spin'></i> <span>Saving...</span>");

	$.ajax({
		url: "includes/handlers/ajax_edit_post.php",
		type: "POST",
		data: { post_id: postId, post_body: newText },
		dataType: "json",
		success: function(response) {
			$saveBtn.prop("disabled", false).html(originalSaveHtml);
			if (response && response.status === "success") {
				$content.html(response.body);
				$rawTextarea.val(response.raw_body);
				if ($badge.length) {
					$badge.fadeIn(200);
				}
				$editContainer.slideUp(150, function() {
					$content.fadeIn(150);
				});
			} else {
				alert(response && response.message ? response.message : "Error saving post");
			}
		},
		error: function() {
			$saveBtn.prop("disabled", false).html(originalSaveHtml);
			alert("Connection error while saving post. Please try again.");
		}
	});
}


function votePoll(pollId, optionId, btn, ev) {
	var e = ev || window.event;
	if (e) {
		if (typeof e.stopPropagation === "function") e.stopPropagation();
		if (typeof e.preventDefault === "function") e.preventDefault();
	}
	var $btn = $(btn);
	var $container = $("#post_poll_container_" + pollId);

	$btn.addClass("voting").prop("disabled", true);
	$container.find(".poll_vote_btn").prop("disabled", true);

	$.ajax({
		url: "includes/handlers/ajax_vote_poll.php",
		type: "POST",
		data: { poll_id: pollId, option_id: optionId },
		dataType: "json",
		success: function(response) {
			if (response && response.status === "success") {
				var $newContainer = $(response.poll_html);
				$container.fadeOut(150, function() {
					$container.replaceWith($newContainer);
					$newContainer.hide().fadeIn(200);
				});
			} else {
				$container.find(".poll_vote_btn").prop("disabled", false).removeClass("voting");
				alert(response && response.message ? response.message : "Error recording vote");
			}
		},
		error: function() {
			$container.find(".poll_vote_btn").prop("disabled", false).removeClass("voting");
			alert("Connection error recording vote. Please try again.");
		}
	});
}

// Floating Back to Top Button & Reaction Interactions
$(document).ready(function() {
	// Reactions hover & mobile touch activation
	$(document).on("mouseenter", ".reactions_container", function() {
		$(this).addClass("active");
	});
	$(document).on("mouseleave", ".reactions_container", function() {
		var $el = $(this);
		setTimeout(function() {
			if (!$el.is(":hover")) {
				$el.removeClass("active");
			}
		}, 180);
	});

	var $backToTop = $("#back_to_top");
	if ($backToTop.length) {
		$(window).on("scroll", function() {
			if ($(this).scrollTop() > 300) {
				$backToTop.addClass("visible");
			} else {
				$backToTop.removeClass("visible");
			}
		});

		$(document).on("click", "#back_to_top", function(e) {
			e.preventDefault();
			if (typeof window.scrollTo === "function") {
				window.scrollTo({ top: 0, behavior: "smooth" });
			} else {
				$("html, body").scrollTop(0);
			}
		});
	}

	// Reactive Post Deletion with slideUp animation
	$(document).on("click", ".delete_button", function(e) {
		e.stopPropagation();
		e.preventDefault();
		var $btn = $(this);
		var postId = $btn.attr("data-id") || $btn.attr("id").replace("post", "");
		var $postCard = $btn.closest(".status_post");

		bootbox.confirm({
			message: "Are you sure you want to delete this post? This cannot be undone.",
			buttons: {
				confirm: {
					label: "<i class='fa fa-trash'></i> Delete",
					className: "btn-danger"
				},
				cancel: {
					label: "Cancel",
					className: "btn-default"
				}
			},
			callback: function(result) {
				if (result) {
					$.post("includes/form_handlers/delete_post.php", { post_id: postId, result: true }, function(response) {
						if (response && response.status === "success") {
							$postCard.slideUp(300, function() {
								$(this).next("hr").remove();
								$(this).remove();
							});

							// Optimistically update user's post count chip
							var $postStat = $(".tech_stat_chip:first .stat_num");
							if ($postStat.length) {
								var curVal = parseInt($postStat.text(), 10) || 0;
								$postStat.text(Math.max(0, curVal - 1));
							}
						} else {
							bootbox.alert(response.message || "Failed to delete post.");
						}
					}, "json");
				}
			}
		});
	});

	// =========================================================================
	// Fullscreen Image Lightbox Viewer
	// =========================================================================
	var currentZoom = 1;
	var $lightbox = $("#hapify_lightbox");
	var $lightboxImg = $("#lightbox_img");
	var $lightboxWrap = $(".lightbox_img_wrap");
	var $lightboxDownload = $("#lightbox_download");

	function setZoom(level) {
		currentZoom = Math.min(3, Math.max(0.6, level));
		$lightboxWrap.css("transform", "scale(" + currentZoom + ")");
	}

	function openLightbox(src) {
		if (!src) return;
		currentZoom = 1;
		setZoom(1);
		$lightboxImg.attr("src", src);
		$lightboxDownload.attr("href", src);
		$lightbox.fadeIn(200);
		$("body").css("overflow", "hidden");
	}

	function closeLightbox() {
		$lightbox.fadeOut(180, function() {
			$lightboxImg.attr("src", "");
			setZoom(1);
			$("body").css("overflow", "");
		});
	}

	// Delegated click on any post image or element with data-lightbox
	$(document).on("click", ".postedImage, [data-lightbox]", function(e) {
		e.stopPropagation();
		e.preventDefault();
		var src = $(this).attr("data-lightbox") || $(this).find("img").attr("src") || $(this).attr("src");
		openLightbox(src);
	});

	// Close controls
	$("#lightbox_close, .lightbox_backdrop").on("click", function(e) {
		e.stopPropagation();
		closeLightbox();
	});

	// Zoom Controls
	$("#lightbox_zoom_in").on("click", function(e) {
		e.stopPropagation();
		setZoom(currentZoom + 0.35);
	});

	$("#lightbox_zoom_out").on("click", function(e) {
		e.stopPropagation();
		setZoom(currentZoom - 0.35);
	});

	$("#lightbox_zoom_reset").on("click", function(e) {
		e.stopPropagation();
		setZoom(1);
	});

	// Toggle 1x / 1.6x zoom on image click
	$lightboxImg.on("click", function(e) {
		e.stopPropagation();
		if (currentZoom > 1) {
			setZoom(1);
		} else {
			setZoom(1.6);
		}
	});

	// Keyboard shortcuts: ESC to close, + / - to zoom
	$(document).on("keydown", function(e) {
		if ($lightbox.is(":visible")) {
			if (e.key === "Escape" || e.keyCode === 27) {
				closeLightbox();
			} else if (e.key === "+" || e.key === "=") {
				setZoom(currentZoom + 0.35);
			} else if (e.key === "-" || e.key === "_") {
				setZoom(currentZoom - 0.35);
			} else if (e.key === "0") {
				setZoom(1);
			}
		}
	});

	// =========================================================================
	// Interactive Composer Emoji Picker
	// =========================================================================
	var emojiData = {
		smileys: [
			{ e: "😀", n: "grinning smile happy" },
			{ e: "😃", n: "smiley happy joy" },
			{ e: "😄", n: "smile laughing happy" },
			{ e: "😁", n: "grin beaming happy" },
			{ e: "😆", n: "laugh closed eyes funny" },
			{ e: "😅", n: "sweat smile relief" },
			{ e: "😂", n: "joy tears laughing rofl" },
			{ e: "🤣", n: "rofl rolling laughing" },
			{ e: "😊", n: "blush sweet smile" },
			{ e: "😇", n: "angel halo innocent" },
			{ e: "🙂", n: "slight smile happy" },
			{ e: "😉", n: "wink flirt" },
			{ e: "😍", n: "heart eyes love adore" },
			{ e: "🥰", n: "hearts in love smiling" },
			{ e: "😘", n: "kiss blow love" },
			{ e: "😋", n: "yum delicious food" },
			{ e: "😜", n: "crazy tongue wink play" },
			{ e: "😎", n: "cool sunglasses boss" },
			{ e: "🤩", n: "star eyes excited wow" },
			{ e: "🥳", n: "party celebrate hat horn" },
			{ e: "😏", n: "smirk sly" },
			{ e: "🤔", n: "thinking wonder doubt" },
			{ e: "🤫", n: "shh quiet secret" },
			{ e: "🥱", n: "yawn tired bored" },
			{ e: "😴", n: "sleep snoring bed" },
			{ e: "🤯", n: "mind blown shocked explode" },
			{ e: "🤠", n: "cowboy hat western" },
			{ e: "🥺", n: "pleading begging puppy eyes" },
			{ e: "😢", n: "cry sad tear" },
			{ e: "😭", n: "sob loud cry devastated" },
			{ e: "😱", n: "scream shocked terrified" },
			{ e: "😡", n: "angry mad red pout" },
			{ e: "😈", n: "devil horns smile purple" }
		],
		gestures: [
			{ e: "👍", n: "thumbs up like good agree yes" },
			{ e: "👎", n: "thumbs down dislike no bad" },
			{ e: "👌", n: "ok perfect good nice" },
			{ e: "✌️", n: "peace victory two" },
			{ e: "🤞", n: "crossed fingers luck hope" },
			{ e: "🤟", n: "love you hand sign" },
			{ e: "🤘", n: "rock on horns heavy metal" },
			{ e: "🤙", n: "call me hang loose shaka" },
			{ e: "👈", n: "point left finger" },
			{ e: "👉", n: "point right finger" },
			{ e: "👆", n: "point up finger" },
			{ e: "👇", n: "point down finger" },
			{ e: "👋", n: "wave waving hello goodbye" },
			{ e: "👏", n: "clap applause bravo praise" },
			{ e: "🙌", n: "raising hands hooray celebrate" },
			{ e: "🤝", n: "handshake deal agreement friends" },
			{ e: "🙏", n: "pray please thank you namaste" },
			{ e: "💪", n: "muscle flex strong power" },
			{ e: "👊", n: "fist bump punch hit" },
			{ e: "💃", n: "dancing woman red dress party" },
			{ e: "🕺", n: "dancing man groove disco" }
		],
		hearts: [
			{ e: "❤️", n: "red heart love passion" },
			{ e: "🧡", n: "orange heart warmth" },
			{ e: "💛", n: "yellow heart friendship" },
			{ e: "💚", n: "green heart nature" },
			{ e: "💙", n: "blue heart trust peace" },
			{ e: "💜", n: "purple heart luxury magic" },
			{ e: "🖤", n: "black heart dark" },
			{ e: "🤍", n: "white heart pure clean" },
			{ e: "🤎", n: "brown heart earth" },
			{ e: "💔", n: "broken heart heartbreak sad" },
			{ e: "❣️", n: "heart exclamation mark love" },
			{ e: "💕", n: "two hearts love cute" },
			{ e: "💞", n: "revolving hearts romance" },
			{ e: "💓", n: "beating heart pulse alive" },
			{ e: "💗", n: "growing heart love" },
			{ e: "💖", n: "sparkling heart sparkle" },
			{ e: "💘", n: "cupid arrow heart love" },
			{ e: "💝", n: "gift heart ribbon bow" },
			{ e: "🔥", n: "fire flame lit hot trend" },
			{ e: "✨", n: "sparkles shiny clean new magic" },
			{ e: "🌟", n: "glowing star bright" }
		],
		celebration: [
			{ e: "🎉", n: "party popper confetti celebrate win" },
			{ e: "🎊", n: "confetti ball party celebrate" },
			{ e: "🎈", n: "balloon birthday fun red" },
			{ e: "🎁", n: "gift present box birthday" },
			{ e: "🎂", n: "birthday cake candles dessert" },
			{ e: "🍰", n: "cake slice strawberry sweet" },
			{ e: "🍾", n: "champagne bottle pop alcohol" },
			{ e: "🥂", n: "clinking glasses cheers toast" },
			{ e: "🍻", n: "beers cheers mugs drink" },
			{ e: "🏆", n: "trophy gold winner award first" },
			{ e: "🥇", n: "first gold medal winner" },
			{ e: "🎯", n: "target bullseye goal accurate" },
			{ e: "🚀", n: "rocket launch fly space fast" },
			{ e: "💎", n: "diamond gem luxury rich" },
			{ e: "💡", n: "light bulb idea smart thought" },
			{ e: "🎵", n: "music note song sound melody" },
			{ e: "🎶", n: "musical notes audio tunes" },
			{ e: "🎸", n: "guitar rock instrument music" },
			{ e: "🎮", n: "video game controller gaming" },
			{ e: "🍿", n: "popcorn movie theater snack" }
		],
		nature: [
			{ e: "🐶", n: "dog puppy pet cute bark" },
			{ e: "🐱", n: "cat kitty pet cute meow" },
			{ e: "🐰", n: "rabbit bunny animal cute hop" },
			{ e: "🦊", n: "fox animal red clever" },
			{ e: "🐻", n: "bear animal brown teddy" },
			{ e: "🐼", n: "panda bear animal cute" },
			{ e: "🦁", n: "lion king animal brave" },
			{ e: "🐯", n: "tiger animal stripes wild" },
			{ e: "🐵", n: "monkey ape animal funny" },
			{ e: "🐧", n: "penguin bird cold snow cute" },
			{ e: "🌸", n: "cherry blossom flower pink spring" },
			{ e: "🌹", n: "rose flower red romance love" },
			{ e: "🌻", n: "sunflower yellow flower summer" },
			{ e: "🌴", n: "palm tree tropical island beach" },
			{ e: "🍀", n: "four leaf clover lucky green irish" },
			{ e: "☀️", n: "sun sunny weather bright heat" },
			{ e: "⭐", n: "star gold night sky" },
			{ e: "🌙", n: "crescent moon night sleep" },
			{ e: "🌈", n: "rainbow colors weather nature" }
		],
		food: [
			{ e: "🍕", n: "pizza slice cheese Italian fast food" },
			{ e: "🍔", n: "burger hamburger fast food beef" },
			{ e: "🍟", n: "french fries potato salty fast food" },
			{ e: "🌭", n: "hot dog mustard sausage fast food" },
			{ e: "🌮", n: "taco mexican food crunchy" },
			{ e: "🌯", n: "burrito wrap mexican food" },
			{ e: "🍣", n: "sushi japanese food raw fish" },
			{ e: "🍜", n: "ramen noodles bowl hot soup" },
			{ e: "🍩", n: "donut sweet glaze pink chocolate" },
			{ e: "🍪", n: "cookie chocolate chip sweet baked" },
			{ e: "🍫", n: "chocolate bar sweet candy" },
			{ e: "🍦", n: "ice cream soft serve cone summer" },
			{ e: "☕", n: "coffee hot mug morning caffeine" },
			{ e: "🍵", n: "tea green matcha hot drink" },
			{ e: "🥤", n: "cup with straw soda drink cold" },
			{ e: "🍎", n: "red apple fruit healthy fresh" },
			{ e: "🍓", n: "strawberry fruit berry red sweet" },
			{ e: "🥑", n: "avocado fruit healthy green guacamole" }
		]
	};

	var currentCategory = "smileys";
	var $emojiPopover = $("#emoji_picker_popover");
	var $emojiGrid = $("#emoji_picker_grid");
	var $emojiSearch = $("#emoji_search_input");

	function renderEmojis(filterText) {
		$emojiGrid.empty();
		var results = [];

		if (filterText && filterText.trim().length > 0) {
			var q = filterText.toLowerCase().trim();
			// Search across all categories
			Object.keys(emojiData).forEach(function(cat) {
				emojiData[cat].forEach(function(item) {
					if (item.n.indexOf(q) !== -1 || item.e.indexOf(q) !== -1) {
						if (!results.some(function(r) { return r.e === item.e; })) {
							results.push(item);
						}
					}
				});
			});
		} else {
			results = emojiData[currentCategory] || emojiData.smileys;
		}

		if (results.length === 0) {
			$emojiGrid.html("<div class='emoji_empty_search'>No emojis found for \"" + $("<div>").text(filterText).html() + "\"</div>");
			return;
		}

		results.forEach(function(item) {
			var $btn = $("<button type='button' class='emoji_item'></button>")
				.text(item.e)
				.attr("title", item.n)
				.attr("data-emoji", item.e);
			$emojiGrid.append($btn);
		});
	}

	// Toggle popover
	$("#emoji_picker_btn").on("click", function(e) {
		e.stopPropagation();
		if ($emojiPopover.is(":visible")) {
			$emojiPopover.fadeOut(150);
		} else {
			$emojiPopover.fadeIn(180);
			$emojiSearch.val("");
			renderEmojis();
			setTimeout(function() { $emojiSearch.focus(); }, 100);
		}
	});

	// Category tabs
	$(document).on("click", ".emoji_tab", function(e) {
		e.stopPropagation();
		$(".emoji_tab").removeClass("active");
		$(this).addClass("active");
		currentCategory = $(this).attr("data-cat");
		$emojiSearch.val("");
		renderEmojis();
	});

	// Search filter
	$emojiSearch.on("input", function() {
		renderEmojis($(this).val());
	});

	// Insert emoji into post textarea at caret
	$(document).on("click", ".emoji_item", function(e) {
		e.stopPropagation();
		e.preventDefault();
		var emoji = $(this).attr("data-emoji");
		var textarea = document.getElementById("post_text");

		if (textarea) {
			var start = textarea.selectionStart || 0;
			var end = textarea.selectionEnd || 0;
			var text = textarea.value;

			textarea.value = text.substring(0, start) + emoji + text.substring(end);
			textarea.selectionStart = textarea.selectionEnd = start + emoji.length;
			textarea.focus();

			// Trigger auto-expand & character count updater
			$(textarea).trigger("input");
		}
	});

	// Close on click outside
	$(document).on("click", function(e) {
		if (!$(e.target).closest(".emoji_picker_wrapper").length) {
			if ($emojiPopover.is(":visible")) {
				$emojiPopover.fadeOut(150);
			}
		}
	});

	// Close on Escape
	$(document).on("keydown", function(e) {
		if ($emojiPopover.is(":visible") && (e.key === "Escape" || e.keyCode === 27)) {
			$emojiPopover.fadeOut(150);
		}
	});
});

/* =========================================================
   Feature 9: Profile Pinned Posts
   ========================================================= */
function showPinToast(message) {
	var $toast = $("#pin_toast_notice");
	if (!$toast.length) {
		$toast = $("<div id='pin_toast_notice' class='pin_toast_notice'></div>").appendTo("body");
	}
	$toast.html(message).addClass("show");
	clearTimeout($toast.data("hideTimeout"));
	var to = setTimeout(function() {
		$toast.removeClass("show");
	}, 2800);
	$toast.data("hideTimeout", to);
}

function togglePinPost(postId, btn, event) {
	if (event) {
		event.stopPropagation();
		event.preventDefault();
	}

	var $btn = $(btn);
	$btn.prop("disabled", true);

	$.ajax({
		url: "includes/handlers/ajax_pin_post.php",
		type: "POST",
		data: { post_id: postId },
		dataType: "json",
		success: function(response) {
			$btn.prop("disabled", false);
			if (response.status === "success") {
				var $card = $btn.closest(".status_post");
				var $badge = $("#pinned_badge_" + postId);

				if (response.action === "pinned") {
					// 1. Reset any previously pinned post on screen
					$(".post_pin_btn.pinned").not($btn).each(function() {
						$(this).removeClass("pinned").attr("title", "Pin to profile");
						var otherId = $(this).attr("data-id");
						$("#pinned_badge_" + otherId).slideUp(200);
						$(this).closest(".status_post").removeClass("is_pinned");
					});

					// 2. Mark target post as pinned
					$btn.addClass("pinned").attr("title", "Unpin from profile");
					$card.addClass("is_pinned");
					if ($badge.length) {
						$badge.slideDown(200);
					}

					// 3. If on profile page, reorder card to top of .posts_area
					var $postsArea = $card.closest(".posts_area");
					if ($postsArea.length && window.location.pathname.indexOf("profile") !== -1) {
						$card.fadeOut(200, function() {
							$postsArea.prepend($card);
							$card.fadeIn(300);
							$("html, body").animate({ scrollTop: $card.offset().top - 100 }, 300);
						});
					}

					showPinToast("<i class='fa fa-thumb-tack'></i> Post pinned to the top of your profile!");
				} else if (response.action === "unpinned") {
					$btn.removeClass("pinned").attr("title", "Pin to profile");
					$card.removeClass("is_pinned");
					if ($badge.length) {
						$badge.slideUp(200);
					}

					showPinToast("<i class='fa fa-thumb-tack'></i> Post unpinned from your profile.");
				}
			} else {
				alert(response.message || "Failed to update pin status");
			}
		},
		error: function() {
			$btn.prop("disabled", false);
			alert("An error occurred while updating pin status.");
		}
	});
}

/* =========================================================
   Feature 10: Post Share / Repost System
   ========================================================= */
window.currentSharePostId = null;

function openShareModal(postId, event) {
	if (event) {
		event.stopPropagation();
		event.preventDefault();
	}

	window.currentSharePostId = postId;
	var $card = $("[data-post-id='" + postId + "']");
	if (!$card.length) {
		$card = $("#status_post_" + postId);
	}

	var avatar = "assets/images/profile_pics/defaults/head_deep_blue.png";
	var authorName = "User";
	var authorHandle = "";
	var bodyText = "";
	var mediaSrc = "";

	if ($card.length) {
		var $avatarImg = $card.find(".post_profile_pic img");
		if ($avatarImg.length && $avatarImg.attr("src")) {
			avatar = $avatarImg.attr("src");
		}

		var $authorLink = $card.find(".posted_by a").first();
		if ($authorLink.length) {
			authorName = $authorLink.text().trim();
			authorHandle = $authorLink.attr("href") || "";
		}

		var $bodyContent = $card.find(".post_body_content");
		if ($bodyContent.length) {
			bodyText = $bodyContent.html();
		}

		var $mediaImg = $card.find(".postedImage img");
		if ($mediaImg.length && $mediaImg.attr("src")) {
			mediaSrc = $mediaImg.attr("src");
		}
	}

	$("#share_preview_avatar").attr("src", avatar);
	$("#share_preview_name").text(authorName);
	$("#share_preview_handle").text(authorHandle ? ("@" + authorHandle.replace(/^@/, "")) : "");
	$("#share_preview_body").html(bodyText);

	if (mediaSrc) {
		$("#share_preview_img").attr("src", mediaSrc);
		$("#share_preview_media").show();
	} else {
		$("#share_preview_media").hide();
	}

	$("#share_commentary_input").val("");
	$("#hapify_share_modal").fadeIn(150, function() {
		$("#share_commentary_input").focus();
	});
}

function closeShareModal() {
	$("#hapify_share_modal").fadeOut(150);
	$("#share_commentary_input").val("");
	window.currentSharePostId = null;
}

function copyCurrentShareLink() {
	if (!window.currentSharePostId) return;
	var postUrl = window.location.origin + window.location.pathname.substring(0, window.location.pathname.lastIndexOf('/') + 1) + "post.php?id=" + window.currentSharePostId;

	if (navigator.clipboard && navigator.clipboard.writeText) {
		navigator.clipboard.writeText(postUrl).then(onCopied).catch(fallbackCopy);
	} else {
		fallbackCopy();
	}

	function fallbackCopy() {
		var $temp = $("<input style='position:absolute; left:-9999px;'>");
		$("body").append($temp);
		$temp.val(postUrl).select();
		document.execCommand("copy");
		$temp.remove();
		onCopied();
	}

	function onCopied() {
		var $btn = $("#btn_share_copy_link");
		var origHtml = $btn.html();
		$btn.html("<i class='fa fa-check' style='color:#10b981;'></i> <span>Copied!</span>");
		setTimeout(function() {
			$btn.html(origHtml);
		}, 2200);
		if (typeof showPinToast === "function") {
			showPinToast("<i class='fa fa-link'></i> Post link copied to clipboard!");
		}
	}
}

function submitSharePost() {
	if (!window.currentSharePostId) return;

	var $submitBtn = $("#btn_submit_share");
	var commentary = $("#share_commentary_input").val().trim();
	var postId = window.currentSharePostId;

	$submitBtn.prop("disabled", true).html("<i class='fa fa-spinner fa-spin'></i> <span>Sharing...</span>");

	$.ajax({
		url: "includes/handlers/ajax_repost.php",
		type: "POST",
		data: {
			post_id: postId,
			commentary: commentary
		},
		dataType: "json",
		success: function(response) {
			$submitBtn.prop("disabled", false).html("<i class='fa fa-retweet'></i> <span>Repost</span>");
			if (response.status === "success") {
				closeShareModal();

				// Update share count badge on post
				var $countEl = $("#share_count_" + postId);
				if ($countEl.length) {
					$countEl.text("(" + response.shares_count + ")").show();
				}

				if (typeof showPinToast === "function") {
					showPinToast("<i class='fa fa-retweet'></i> Post re-shared to your feed!");
				}
			} else {
				alert(response.message || "Failed to share post");
			}
		},
		error: function() {
			$submitBtn.prop("disabled", false).html("<i class='fa fa-retweet'></i> <span>Repost</span>");
			alert("An error occurred while sharing the post.");
		}
	});
}

// Close Share modal on ESC key
$(document).on("keydown", function(e) {
	if ($("#hapify_share_modal").is(":visible") && (e.key === "Escape" || e.keyCode === 27)) {
		closeShareModal();
	}
});

/* =========================================================
   Feature 11: Dark / Light Mode Theme Switcher
   ========================================================= */
function updateThemeToggleUI(theme) {
	var $btn = $("#theme_toggle_btn");
	if (!$btn.length) return;
	var $icon = $btn.find(".theme_icon");
	if (theme === "dark") {
		$icon.removeClass("fa-moon-o").addClass("fa-sun-o");
		$btn.attr("title", "Switch to Light Mode");
	} else {
		$icon.removeClass("fa-sun-o").addClass("fa-moon-o");
		$btn.attr("title", "Switch to Dark Mode");
	}
}

function toggleTheme() {
	var currentTheme = document.documentElement.getAttribute("data-theme") || "light";
	var newTheme = (currentTheme === "dark") ? "light" : "dark";

	// Enable smooth transition
	$("html").addClass("theme-transitioning");

	document.documentElement.setAttribute("data-theme", newTheme);
	localStorage.setItem("hapify_theme", newTheme);
	updateThemeToggleUI(newTheme);

	setTimeout(function() {
		$("html").removeClass("theme-transitioning");
	}, 300);

	if (typeof showPinToast === "function") {
		var toastMsg = (newTheme === "dark") 
			? "<i class='fa fa-moon-o' style='color:#818cf8;'></i> Switched to Dark Mode" 
			: "<i class='fa fa-sun-o' style='color:#f59e0b;'></i> Switched to Light Mode";
		showPinToast(toastMsg);
	}
}

$(document).ready(function() {
	var activeTheme = document.documentElement.getAttribute("data-theme") || localStorage.getItem("hapify_theme") || "light";
	updateThemeToggleUI(activeTheme);
});

/* =========================================================
   Feature 12: Post Views & Impressions Counter
   ========================================================= */
window.pendingViewBatch = [];
window.viewFlushTimer = null;
window.recordedPostViews = {};

function flushPendingViews() {
	if (!window.pendingViewBatch.length) return;
	var idsToSend = window.pendingViewBatch.slice();
	window.pendingViewBatch = [];

	$.ajax({
		url: "includes/handlers/ajax_record_view.php",
		type: "POST",
		data: { post_ids: idsToSend.join(",") },
		dataType: "json",
		success: function(response) {
			if (response.status === "success" && response.counts) {
				for (var pid in response.counts) {
					var rawVal = response.counts[pid];
					var formatted = (rawVal >= 1000000) ? (Math.round(rawVal / 100000) / 10) + "M" : ((rawVal >= 1000) ? (Math.round(rawVal / 100) / 10) + "K" : rawVal);
					$("#views_num_" + pid).text(formatted);

					if (response.analytics && response.analytics[pid]) {
						var a = response.analytics[pid];
						var $el = $("#post_views_" + pid);
						$el.attr("data-likes", a.likes);
						$el.attr("data-shares", a.shares);
						$el.attr("data-comments", a.comments);
						$el.attr("data-views", a.views);
					}
				}
			}
		}
	});
}

function initImpressionObserver() {
	if (!("IntersectionObserver" in window)) return;

	var observer = new IntersectionObserver(function(entries) {
		entries.forEach(function(entry) {
			if (entry.isIntersecting) {
				var el = entry.target;
				var pid = $(el).attr("data-post-id");
				if (pid && !window.recordedPostViews[pid]) {
					window.recordedPostViews[pid] = true;
					observer.unobserve(el);

					window.pendingViewBatch.push(pid);
					clearTimeout(window.viewFlushTimer);
					window.viewFlushTimer = setTimeout(flushPendingViews, 1200);
				}
			}
		});
	}, {
		threshold: 0.4
	});

	$(".status_post[data-post-id]").each(function() {
		var pid = $(this).attr("data-post-id");
		if (pid && !window.recordedPostViews[pid]) {
			observer.observe(this);
		}
	});

	// Re-observe on ajax completion (infinite scroll)
	$(document).ajaxComplete(function() {
		$(".status_post[data-post-id]").each(function() {
			var pid = $(this).attr("data-post-id");
			if (pid && !window.recordedPostViews[pid]) {
				observer.observe(this);
			}
		});
	});
}

function showPostAnalytics(postId, el, event) {
	if (event) {
		event.stopPropagation();
		event.preventDefault();
	}

	var $el = $(el);
	var isAuthor = $el.attr("data-author") === "1";
	var views = parseInt($el.attr("data-views") || $el.find(".views_num").text().replace(/[^0-9]/g, "") || "0", 10);
	var likes = parseInt($el.attr("data-likes") || "0", 10);
	var shares = parseInt($el.attr("data-shares") || "0", 10);
	var comments = parseInt($el.attr("data-comments") || "0", 10);

	if (!isAuthor) {
		if (typeof showPinToast === "function") {
			showPinToast("<i class='fa fa-eye'></i> Post has " + views + " view" + (views === 1 ? "" : "s"));
		}
		return;
	}

	var totalEng = likes + shares + comments;
	var rate = (views > 0) ? ((totalEng / views) * 100).toFixed(1) + "%" : "0.0%";

	$("#analytics_val_views").text(views);
	$("#analytics_val_likes").text(likes);
	$("#analytics_val_comments").text(comments);
	$("#analytics_val_shares").text(shares);
	$("#analytics_val_rate").text(rate);

	$("#hapify_analytics_modal").fadeIn(150);
}

function closeAnalyticsModal() {
	$("#hapify_analytics_modal").fadeOut(150);
}

$(document).on("keydown", function(e) {
	if ($("#hapify_analytics_modal").is(":visible") && (e.key === "Escape" || e.keyCode === 27)) {
		closeAnalyticsModal();
	}
});

$(document).ready(function() {
	initImpressionObserver();
});
