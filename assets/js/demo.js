$(document).ready(function() {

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










function togglePostLike(postId, btn) {
	var $btn = $(btn);
	var isLiked = $btn.hasClass("liked");
	var $icon = $btn.find("i");
	var $label = $btn.find(".like_count_label");

	if (isLiked) {
		$btn.removeClass("liked");
		$icon.removeClass("fa-heart").addClass("fa-heart-o");
	} else {
		$btn.addClass("liked");
		$icon.removeClass("fa-heart-o").addClass("fa-heart");
	}

	$.post("includes/handlers/ajax_like.php", { post_id: postId }, function(response) {
		if (response && response.status === 'success') {
			$label.text(response.label);
			if (response.liked) {
				$btn.addClass("liked");
				$icon.removeClass("fa-heart-o").addClass("fa-heart");
			} else {
				$btn.removeClass("liked");
				$icon.removeClass("fa-heart").addClass("fa-heart-o");
			}
		}
	}, "json");
}
