<?php
require_once __DIR__ . '/../services/Response.php';

class UploadController {
    /**
     * POST /api/v1/upload/media
     * Upload an image file for posts or messages (multipart/form-data or JSON base64)
     */
    public static function uploadMedia(mysqli $con, array $currentUser): void {
        $savedPath = null;
        $fileSize = 0;
        $mimeType = 'image/jpeg';

        // 1. Multipart file upload
        $fileKey = isset($_FILES['file']) ? 'file' : (isset($_FILES['image']) ? 'image' : null);
        if ($fileKey && !empty($_FILES[$fileKey]['tmp_name'])) {
            $file = $_FILES[$fileKey];

            if ($file['error'] !== UPLOAD_ERR_OK) {
                Response::error('File upload error code: ' . $file['error'], 400);
            }

            if ($file['size'] > 10 * 1024 * 1024) {
                Response::error('Image file exceeds the 10MB size limit', 422);
            }

            $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
            if (!in_array($ext, ['jpg', 'jpeg', 'png', 'webp', 'gif'])) {
                Response::error('Invalid image type. Allowed: JPG, PNG, WEBP, GIF', 422);
            }

            $uniqueName = uniqid() . '.' . $ext;
            $relativeDir = 'assets/images/posts/';
            $targetPath = dirname(__DIR__, 3) . '/' . $relativeDir . $uniqueName;

            if (move_uploaded_file($file['tmp_name'], $targetPath)) {
                $savedPath = $relativeDir . $uniqueName;
                $fileSize = $file['size'];
                $mimeType = mime_content_type($targetPath) ?: 'image/' . $ext;
            } else {
                Response::error('Failed to save uploaded file on server', 500);
            }
        } else {
            // 2. Base64 JSON upload
            $body = Response::getBody();
            $base64 = $body['base64'] ?? $body['image_base64'] ?? $body['image'] ?? $body['file'] ?? null;

            if (!empty($base64) && is_string($base64)) {
                $ext = 'jpg';
                if (preg_match('/^data:image\/(\w+);base64,/', $base64, $m)) {
                    $ext = strtolower($m[1]);
                    $base64 = substr($base64, strpos($base64, ',') + 1);
                }

                $data = base64_decode($base64);
                if ($data === false) {
                    Response::error('Invalid base64 image data', 422);
                }

                if (strlen($data) > 10 * 1024 * 1024) {
                    Response::error('Image exceeds 10MB limit', 422);
                }

                $uniqueName = uniqid() . '.' . ($ext === 'jpeg' ? 'jpg' : $ext);
                $relativeDir = 'assets/images/posts/';
                $targetPath = dirname(__DIR__, 3) . '/' . $relativeDir . $uniqueName;

                if (file_put_contents($targetPath, $data)) {
                    $savedPath = $relativeDir . $uniqueName;
                    $fileSize = strlen($data);
                    $mimeType = 'image/' . $ext;
                } else {
                    Response::error('Failed to write base64 image to disk', 500);
                }
            }
        }

        if (!$savedPath) {
            Response::error('No image file or image_base64 provided', 422);
        }

        $scheme = (isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on') ? 'https' : 'http';
        $host = $_SERVER['HTTP_HOST'] ?? 'localhost';
        $fullUrl = $scheme . '://' . $host . '/' . ltrim($savedPath, '/');

        Response::json([
            'url'       => $savedPath,
            'file_path' => $savedPath,
            'full_url'  => $fullUrl,
            'size'      => $fileSize,
            'mime_type' => $mimeType
        ], 201);
    }

    /**
     * POST /api/v1/users/profile/picture
     * Upload and set a new profile avatar for current user
     */
    public static function updateProfilePicture(mysqli $con, array $currentUser): void {
        $savedPath = null;
        $username = $currentUser['username'];

        $fileKey = isset($_FILES['file']) ? 'file' : (isset($_FILES['image']) ? 'image' : null);
        if ($fileKey && !empty($_FILES[$fileKey]['tmp_name'])) {
            $file = $_FILES[$fileKey];
            $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
            if (!in_array($ext, ['jpg', 'jpeg', 'png', 'webp'])) {
                Response::error('Invalid image type. Allowed: JPG, PNG, WEBP', 422);
            }

            $uniqueName = $username . '_' . uniqid() . '.' . $ext;
            $relativeDir = 'assets/images/profile_pics/';
            $targetPath = dirname(__DIR__, 3) . '/' . $relativeDir . $uniqueName;

            if (move_uploaded_file($file['tmp_name'], $targetPath)) {
                $savedPath = $relativeDir . $uniqueName;
            }
        } else {
            $body = Response::getBody();
            $base64 = $body['base64'] ?? $body['image_base64'] ?? $body['image'] ?? $body['file'] ?? null;
            if (!empty($base64) && is_string($base64)) {
                $ext = 'jpg';
                if (preg_match('/^data:image\/(\w+);base64,/', $base64, $m)) {
                    $ext = strtolower($m[1]);
                    $base64 = substr($base64, strpos($base64, ',') + 1);
                }
                $data = base64_decode($base64);
                if ($data !== false) {
                    $uniqueName = $username . '_' . uniqid() . '.' . $ext;
                    $relativeDir = 'assets/images/profile_pics/';
                    $targetPath = dirname(__DIR__, 3) . '/' . $relativeDir . $uniqueName;
                    if (file_put_contents($targetPath, $data)) {
                        $savedPath = $relativeDir . $uniqueName;
                    }
                }
            }
        }

        if (!$savedPath) {
            Response::error('No valid image file uploaded', 422);
        }

        // Update database
        $escapedPath = mysqli_real_escape_string($con, $savedPath);
        mysqli_query($con, "UPDATE users SET profile_pic='$escapedPath' WHERE username='$username'");

        Response::json([
            'profile_pic' => $savedPath,
            'message'     => 'Profile avatar updated successfully'
        ], 200);
    }
}
