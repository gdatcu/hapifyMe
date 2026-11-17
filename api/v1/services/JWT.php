<?php
/**
 * Lightweight, zero-dependency JWT (JSON Web Token) encoder & decoder
 * Implements RFC 7519 using HMAC-SHA256 (HS256)
 */
class JWT {
    private static function base64UrlEncode(string $data): string {
        return rtrim(strtr(base64_encode($data), '+/', '-_'), '=');
    }

    private static function base64UrlDecode(string $data): string {
        return base64_decode(strtr($data, '-_', '+/'));
    }

    public static function getSecret(): string {
        return getenv('JWT_SECRET') ?: 'hapifyMe_2026_super_secret_jwt_key_secure_mobile_api';
    }

    /**
     * Encode payload into a signed JWT string
     *
     * @param array $payload Claims array (e.g. ['sub' => $username, 'user_id' => $id])
     * @param int $ttlSeconds Time to live in seconds (default: 30 days)
     * @param string|null $secret
     * @return string
     */
    public static function encode(array $payload, int $ttlSeconds = 2592000, ?string $secret = null): string {
        $secret = $secret ?? self::getSecret();
        $header = ['typ' => 'JWT', 'alg' => 'HS256'];

        $issuedAt = time();
        $payload['iat'] = $issuedAt;
        if (!isset($payload['exp'])) {
            $payload['exp'] = $issuedAt + $ttlSeconds;
        }
        if (!isset($payload['jti'])) {
            $payload['jti'] = bin2hex(random_bytes(16));
        }

        $headerJson = json_encode($header);
        $payloadJson = json_encode($payload);

        $headerEncoded = self::base64UrlEncode($headerJson);
        $payloadEncoded = self::base64UrlEncode($payloadJson);

        $signature = hash_hmac('sha256', "$headerEncoded.$payloadEncoded", $secret, true);
        $signatureEncoded = self::base64UrlEncode($signature);

        return "$headerEncoded.$payloadEncoded.$signatureEncoded";
    }

    /**
     * Decode and verify a JWT string
     *
     * @param string $token
     * @param string|null $secret
     * @return array|null Returns payload array if valid, null if invalid/expired/tampered
     */
    public static function decode(string $token, ?string $secret = null): ?array {
        $secret = $secret ?? self::getSecret();
        $parts = explode('.', $token);

        if (count($parts) !== 3) {
            return null;
        }

        [$headerEncoded, $payloadEncoded, $signatureEncoded] = $parts;

        // Verify signature using timing-safe comparison
        $expectedSignature = hash_hmac('sha256', "$headerEncoded.$payloadEncoded", $secret, true);
        $providedSignature = self::base64UrlDecode($signatureEncoded);

        if (!hash_equals($expectedSignature, $providedSignature)) {
            return null;
        }

        $payloadJson = self::base64UrlDecode($payloadEncoded);
        $payload = json_decode($payloadJson, true);

        if (!is_array($payload)) {
            return null;
        }

        // Expiration check
        if (isset($payload['exp']) && $payload['exp'] < time()) {
            return null; // Token expired
        }

        return $payload;
    }
}
