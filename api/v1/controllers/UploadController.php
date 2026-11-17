<?php
require_once __DIR__ . '/../services/Response.php';

class UploadController {
    private static array $allowedImageTypes = [
        IMAGETYPE_JPEG => ['ext' => 'jpg',  'mime' => 'image/jpeg'],
        IMAGETYPE_PNG  => ['ext' => 'png',  'mime' => 'image/png'],
        IMAGETYPE_GIF  => ['ext' => 'gif',  'mime' => 'image/gif'],
        IMAGETYPE_WEBP => ['ext' => 'webp', 'mime' => 'image/webp'],
    ];

    /**
     * Validate raw image bytes with getimagesizefromstring and save to disk
     */
    private static function saveBase64Image(string $rawBase64, string $relativeDir, string $prefix = ''): array {
        if (preg_match('/^data:image\/([a-zA-Z0-9.+-]+);base64,/', $rawBase64)) {
            $rawBase64 = substr($rawBase64, strpos($rawBase64, ',') + 1);
        }

        $data = base64_decode(preg_replace('/\s+/', '', $rawBase64), true);
        if ($data === false || $data === '') {
            Response::error('Invalid base64 image data', 422);
        }

        if (strlen($data) > 10 * 1024 * 1024) {
            Response::error('Image exceeds 10MB limit', 422);
        }

        $imgInfo = @getimagesizefromstring($data);
        if ($imgInfo === false || !isset(self::$allowedImageTypes[$imgInfo[2]])) {
            Response::error('Invalid image content. Allowed: JPG, PNG, GIF, WEBP', 422);
        }

        $meta = self::$allowedImageTypes[$imgInfo[2]];
        $uniqueName = $prefix . uniqid() . '.' . $meta['ext'];
        $targetPath = dirname(__DIR__, 3) . '/' . $relativeDir . $uniqueName;

        if (file_put_contents($targetPath, $data) === false) {
            Response::error('Failed to write base64 image to disk', 500);
        }

        return [
            'path' => $relativeDir . $uniqueName,
            'size' => strlen($data),
            'mime' => $meta['mime']
        ];
    }

    /**
     * Validate multipart uploaded file with getimagesize and move to disk
     */
    private static function saveMultipartImage(array $file, string $relativeDir, string $prefix = ''): array {
        if ($file['error'] !== UPLOAD_ERR_OK) {
            Response::error('File upload error code: ' . $file['error'], 400);
        }

        if ($file['size'] > 10 * 1024 * 1024) {
            Response::error('Image file exceeds the 10MB size limit', 422);
        }

        $imgInfo = @getimagesize($file['tmp_name']);
        if ($imgInfo === false || !isset(self::$allowedImageTypes[$imgInfo[2]])) {
            Response::error('Invalid image content. Allowed: JPG, PNG, GIF, WEBP', 422);
        }

        $meta = self::$allowedImageTypes[$imgInfo[2]];
        $uniqueName = $prefix . uniqid() . '.' . $meta['ext'];
        $targetPath = dirname(__DIR__, 3) . '/' . $relativeDir . $uniqueName;

        if (!move_uploaded_file($file['tmp_name'], $targetPath)) {
            Response::error('Failed to save uploaded file on server', 500);
        }

        return [
            'path' => $relativeDir . $uniqueName,
            'size' => (int)$file['size'],
            'mime' => $meta['mime']
        ];
    }

    /**
     * POST /api/v1/upload/media
     * Upload an image file for posts or messages (multipart/form-data or JSON base64)
     */
    public static function uploadMedia(mysqli $con, array $currentUser): void {
        $saved = null;
        $relativeDir = 'assets/images/posts/';

        $fileKey = isset($_FILES['file']) ? 'file' : (isset($_FILES['image']) ? 'image' : null);
        if ($fileKey && !empty($_FILES[$fileKey]['tmp_name'])) {
            $saved = self::saveMultipartImage($_FILES[$fileKey], $relativeDir);
        } else {
            $body = Response::getBody();
            $base64 = $body['base64'] ?? $body['image_base64'] ?? $body['image'] ?? $body['file'] ?? null;
            if (!empty($base64) && is_string($base64)) {
                $saved = self::saveBase64Image($base64, $relativeDir);
            }
        }

        if (!$saved) {
            Response::error('No image file or image_base64 provided', 422);
        }

        $scheme = (isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on') ? 'https' : 'http';
        $host = $_SERVER['HTTP_HOST'] ?? 'localhost';
        $fullUrl = $scheme . '://' . $host . '/' . ltrim($saved['path'], '/');

        Response::json([
            'url'       => $saved['path'],
            'file_path' => $saved['path'],
            'full_url'  => $fullUrl,
            'size'      => $saved['size'],
            'mime_type' => $saved['mime']
        ], 201);
    }

    /**
     * POST /api/v1/users/profile/picture
     * Upload and set a new profile avatar for current user
     */
    public static function updateProfilePicture(mysqli $con, array $currentUser): void {
        $username = $currentUser['username'];
        $relativeDir = 'assets/images/profile_pics/';
        $prefix = $username . '_';
        $saved = null;

        $fileKey = isset($_FILES['file']) ? 'file' : (isset($_FILES['image']) ? 'image' : null);
        if ($fileKey && !empty($_FILES[$fileKey]['tmp_name'])) {
            $saved = self::saveMultipartImage($_FILES[$fileKey], $relativeDir, $prefix);
        } else {
            $body = Response::getBody();
            $base64 = $body['base64'] ?? $body['image_base64'] ?? $body['image'] ?? $body['file'] ?? null;
            if (!empty($base64) && is_string($base64)) {
                $saved = self::saveBase64Image($base64, $relativeDir, $prefix);
            }
        }

        if (!$saved) {
            Response::error('No valid image file uploaded', 422);
        }

        $escapedPath = mysqli_real_escape_string($con, $saved['path']);
        mysqli_query($con, "UPDATE users SET profile_pic='$escapedPath' WHERE username='$username'");

        Response::json([
            'profile_pic' => $saved['path'],
            'message'     => 'Profile avatar updated successfully'
        ], 200);
    }
}
