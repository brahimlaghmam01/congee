<?php

namespace utils;

class JWT {
    /**
     * Encode JWT token
     */
    public static function encode($payload, $secret = null, $algorithm = 'HS256') {
        $secret = $secret ?? JWT_SECRET;

        // Create header
        $header = [
            'alg' => $algorithm,
            'typ' => 'JWT'
        ];

        // Add issued at and expiry
        $payload['iat'] = time();
        $payload['exp'] = time() + JWT_EXPIRY;

        // Encode header and payload
        $header = self::base64UrlEncode(json_encode($header));
        $payload = self::base64UrlEncode(json_encode($payload));
        $signature = self::sign("$header.$payload", $secret, $algorithm);

        return "$header.$payload.$signature";
    }

    /**
     * Decode and verify JWT token
     */
    public static function decode($token, $secret = null) {
        $secret = $secret ?? JWT_SECRET;

        $parts = explode('.', $token);
        if (count($parts) !== 3) {
            throw new \Exception('Invalid token format');
        }

        [$headerEncoded, $payloadEncoded, $signatureEncoded] = $parts;

        // Verify signature
        $expectedSignature = self::sign("$headerEncoded.$payloadEncoded", $secret, JWT_ALGORITHM);
        if (!hash_equals($signatureEncoded, $expectedSignature)) {
            throw new \Exception('Invalid token signature');
        }

        // Decode payload
        $payload = json_decode(self::base64UrlDecode($payloadEncoded), true);

        if (!$payload) {
            throw new \Exception('Invalid token payload');
        }

        // Check expiry
        if (isset($payload['exp']) && $payload['exp'] < time()) {
            throw new \Exception('Token has expired');
        }

        return $payload;
    }

    /**
     * Get token from Authorization header
     */
    public static function getBearerToken() {
        $headers = getallheaders();
        if (!$headers || !is_array($headers)) {
            return null;
        }

        // Case-insensitive Authorization header lookup
        $authHeader = null;
        foreach ($headers as $key => $value) {
            if (strtolower($key) === 'authorization') {
                $authHeader = $value;
                break;
            }
        }

        if (!$authHeader) {
            return null;
        }

        $matches = [];
        if (preg_match('/Bearer\s+([^\s]+)/', $authHeader, $matches)) {
            return $matches[1];
        }

        return null;
    }


    /**
     * Sign data with secret
     */
    private static function sign($data, $secret, $algorithm = 'HS256') {
        switch ($algorithm) {
            case 'HS256':
                return self::base64UrlEncode(hash_hmac('sha256', $data, $secret, true));
            case 'HS512':
                return self::base64UrlEncode(hash_hmac('sha512', $data, $secret, true));
            default:
                throw new \Exception('Unsupported algorithm: ' . $algorithm);
        }
    }

    /**
     * Base64 URL encode
     */
    private static function base64UrlEncode($data) {
        return rtrim(strtr(base64_encode($data), '+/', '-_'), '=');
    }

    /**
     * Base64 URL decode
     */
    private static function base64UrlDecode($data) {
        return base64_decode(strtr($data, '-_', '+/') . str_repeat('=', 4 - strlen($data) % 4));
    }
}
