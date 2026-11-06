<?php 
include("includes/header.php");

$profile_id = $user['username'];
$imgSrc = "";
$result_path = "";
$msg = "";
$has_gd = extension_loaded('gd') && function_exists('imagecreatetruecolor');

// Remove temp image if starting fresh
if (!isset($_POST['x']) && !isset($_FILES['image']['name'])){
	$temppath = 'assets/images/profile_pics/' . $profile_id . '_temp.jpeg';
	if (file_exists($temppath)){ @unlink($temppath); }
} 

// Step 1: Upload Original Image
if(isset($_FILES['image']['name']) && !empty($_FILES['image']['name'])){	
	$ImageName = $_FILES['image']['name'];
	$ImageSize = $_FILES['image']['size'];
	$ImageTempName = $_FILES['image']['tmp_name'];
	
	$ImageType = @explode('/', $_FILES['image']['type']);
	$type = isset($ImageType[1]) ? strtolower($ImageType[1]) : 'jpeg';
	if($type == 'pjpeg' || $type == 'jpg') $type = 'jpeg';

	$uploaddir = __DIR__ . '/assets/images/profile_pics'; 
	if (!is_dir($uploaddir)) { @mkdir($uploaddir, 0777, true); }

	$file_temp_name = $profile_id . '_original.' . md5(time()) . '.' . $type;
	$fullpath = $uploaddir . "/" . $file_temp_name;
	$file_name = $profile_id . '_temp.jpeg';
	$fullpath_2 = $uploaddir . "/" . $file_name;

	if(move_uploaded_file($ImageTempName, $fullpath)) { 
		chmod($fullpath, 0777);

		if ($has_gd) {
			clearstatcache();				
			$original_size = @getimagesize($fullpath);
			if($original_size) {
				$original_width = $original_size[0];
				$original_height = $original_size[1];	
				$main_width = 500;
				$main_height = max(1, (int)($original_height / ($original_width / $main_width)));

				$src2 = null;
				if(($type == "gif") && function_exists('imagecreatefromgif')){
					$src2 = @imagecreatefromgif($fullpath);
				} elseif(($type == "jpeg" || $type == "jpg") && function_exists('imagecreatefromjpeg')){
					$src2 = @imagecreatefromjpeg($fullpath);
				} elseif(($type == "png") && function_exists('imagecreatefrompng')){ 
					$src2 = @imagecreatefrompng($fullpath);
				}

				if($src2) {
					$main = imagecreatetruecolor($main_width, $main_height);
					imagecopyresampled($main, $src2, 0, 0, 0, 0, $main_width, $main_height, $original_width, $original_height);
					imagejpeg($main, $fullpath_2, 90);
					chmod($fullpath_2, 0777);
					imagedestroy($src2);
					imagedestroy($main);
					@unlink($fullpath);
					$imgSrc = "assets/images/profile_pics/" . $file_name;
					$src = $file_name;
				} else {
					$msg = "Could not process image. Please upload a valid JPG, PNG, or GIF.";
				}
			} else {
				$msg = "Invalid image file format.";
			}
		} else {
			// Fallback if GD is disabled: use uploaded file directly
			$finalname = $profile_id . md5(time()) . "n." . $type;
			$dest_file = $uploaddir . "/" . $finalname;
			@rename($fullpath, $dest_file);
			$result_path = "assets/images/profile_pics/" . $finalname;
			mysqli_query($con, "UPDATE users SET profile_pic='$result_path' WHERE username='$userLoggedIn'");
			header("Location: " . $userLoggedIn);
			exit();
		}
	} else {
		$msg = "File upload failed. Please try again.";
	}
}

// Step 2: Cropping & Saving
if (isset($_POST['x'])){
	$type = $_POST['type'] ?? 'jpeg';
	$src = 'assets/images/profile_pics/' . $_POST['src'];
	$finalname = $profile_id . md5(time());
	$targ_w = $targ_h = 256;
	$saved = false;

	if ($has_gd && file_exists($src)) {
		$img_r = null;
		if($type == 'jpg' || $type == 'jpeg' || $type == 'JPG' || $type == 'JPEG'){
			$img_r = @imagecreatefromjpeg($src);
		} else if($type == 'png' || $type == 'PNG'){
			$img_r = @imagecreatefrompng($src);
		} else if($type == 'gif' || $type == 'GIF'){
			$img_r = @imagecreatefromgif($src);
		}

		if ($img_r) {
			$dst_r = imagecreatetruecolor($targ_w, $targ_h);
			$crop_x = (int)($_POST['x'] ?? 0);
			$crop_y = (int)($_POST['y'] ?? 0);
			$crop_w = max(1, (int)($_POST['w'] ?? $targ_w));
			$crop_h = max(1, (int)($_POST['h'] ?? $targ_h));

			imagecopyresampled($dst_r, $img_r, 0, 0, $crop_x, $crop_y, $targ_w, $targ_h, $crop_w, $crop_h);
			$out_path = "assets/images/profile_pics/" . $finalname . "n.jpeg";
			imagejpeg($dst_r, $out_path, 92);
			chmod($out_path, 0777);
			imagedestroy($img_r);
			imagedestroy($dst_r);
			@unlink($src);
			$saved = true;
			$result_path = $out_path;
		}
	}

	if (!$saved && file_exists($src)) {
		$result_path = "assets/images/profile_pics/" . $finalname . "n.jpeg";
		@rename($src, $result_path);
	}

	if (!empty($result_path)) {
		mysqli_query($con, "UPDATE users SET profile_pic='$result_path' WHERE username='$userLoggedIn'");
		header("Location: " . $userLoggedIn);
		exit();
	}
}
?>

<div class="upload_page_container">
	<div class="upload_card modern_card">
		<h2 class="upload_title"><i class="fa fa-camera" style="color:var(--primary);"></i> Update Profile Photo</h2>
		<p class="upload_subtitle">Upload a photo to personalize your profile across hapifyMe.</p>

		<?php if(!empty($msg)): ?>
			<div class="alert alert-danger" style="border-radius:var(--radius-md); font-weight:600;">
				<?php echo htmlspecialchars($msg); ?>
			</div>
		<?php endif; ?>

		<?php if(!$imgSrc): ?>
			<form action="upload.php" method="post" enctype="multipart/form-data" class="upload_form">
				<div class="upload_dropzone" onclick="document.getElementById('image').click();">
					<i class="fa fa-cloud-upload upload_icon"></i>
					<h4 class="dropzone_prompt">Click to select an image from your device</h4>
					<p class="dropzone_sub">Supports JPG, PNG, GIF up to 10MB</p>
					<span id="file_selected_name" class="file_name_tag" style="display:none;"></span>
					<input type="file" id="image" name="image" accept="image/jpeg,image/png,image/gif" style="display:none;" onchange="handleFileSelect(this)">
				</div>

				<div class="upload_actions">
					<button type="submit" class="action_btn btn_primary" style="padding:10px 28px;">
						<i class="fa fa-crop"></i> <span>Upload & Crop</span>
					</button>
					<a href="settings.php" class="action_btn btn_secondary" style="padding:10px 20px;">Cancel</a>
				</div>
			</form>
		<?php endif; ?>

		<?php if($imgSrc): ?>
			<div class="crop_workspace">
				<div class="crop_header">
					<h4><i class="fa fa-crop" style="color:var(--primary);"></i> Position & Crop Your Photo</h4>
					<p>Drag the box corners to select a square crop area.</p>
				</div>

				<div class="crop_canvas_wrap">
					<img src="<?php echo htmlspecialchars($imgSrc); ?>" id="jcrop_target" alt="Crop Preview">
				</div>

				<div class="crop_controls">
					<form action="upload.php" method="post" onsubmit="return checkCoords();" style="display:inline-block;">
						<input type="hidden" id="x" name="x" value="0" />
						<input type="hidden" id="y" name="y" value="0" />
						<input type="hidden" id="w" name="w" value="250" />
						<input type="hidden" id="h" name="h" value="250" />
						<input type="hidden" value="jpeg" name="type" />
						<input type="hidden" value="<?php echo htmlspecialchars($src); ?>" name="src" />
						<button type="submit" class="action_btn btn_primary" style="padding:10px 28px;">
							<i class="fa fa-check"></i> Save Profile Picture
						</button>
					</form>

					<a href="upload.php" class="action_btn btn_secondary" style="padding:10px 20px; display:inline-block;">
						<i class="fa fa-times"></i> Cancel
					</a>
				</div>
			</div>
		<?php endif; ?>
	</div>
</div>

<script>
function handleFileSelect(input) {
	if (input.files && input.files[0]) {
		var tag = document.getElementById('file_selected_name');
		tag.textContent = input.files[0].name;
		tag.style.display = 'inline-block';
	}
}
</script>

</div><!-- .wrapper -->
</body>
</html>
