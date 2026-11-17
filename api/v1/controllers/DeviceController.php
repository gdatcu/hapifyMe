<?php
require_once __DIR__ . '/../services/Response.php';

class DeviceController {
    /**
     * POST /api/v1/devices/register
     * Register an FCM or APNs device push notification token
     */
    public static function registerDevice(mysqli $con, array $currentUser): void {
        $username = $currentUser['username'];
        $body = Response::getBody();

        $token = trim($body['token'] ?? $body['device_token'] ?? '');
        $platform = strtolower(trim((string)($body['platform'] ?? 'android')));

        if (empty($token)) {
            Response::error('Device token is required', 422);
        }

        if (!in_array($platform, ['ios', 'android', 'web'], true)) {
            Response::error('Invalid platform. Allowed: ios, android, web', 422);
        }

        $tokenEscaped = mysqli_real_escape_string($con, $token);
        $platformEscaped = mysqli_real_escape_string($con, $platform);
        $now = date("Y-m-d H:i:s");

        $sql = "INSERT INTO device_tokens (username, token, platform, created_at, updated_at) 
                VALUES ('$username', '$tokenEscaped', '$platformEscaped', '$now', '$now')
                ON DUPLICATE KEY UPDATE platform='$platformEscaped', updated_at='$now'";

        if (!mysqli_query($con, $sql)) {
            Response::error('Failed to register device: ' . mysqli_error($con), 500);
        }

        Response::json([
            'message'  => 'Device registered for push notifications successfully',
            'platform' => $platform,
            'status'   => 'registered'
        ], 200);
    }

    /**
     * DELETE /api/v1/devices/unregister
     * Unregister a device push notification token
     */
    public static function unregisterDevice(mysqli $con, array $currentUser): void {
        $username = $currentUser['username'];
        $body = Response::getBody();
        $token = trim($_GET['token'] ?? $body['token'] ?? $body['device_token'] ?? '');

        if (empty($token)) {
            Response::error('Device token is required to unregister', 422);
        }

        $tokenEscaped = mysqli_real_escape_string($con, $token);
        mysqli_query($con, "DELETE FROM device_tokens WHERE username='$username' AND token='$tokenEscaped'");

        Response::json([
            'message' => 'Device unregistered successfully',
            'status'  => 'unregistered'
        ], 200);
    }
}
