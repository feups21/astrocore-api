<?php

namespace App\Infrastructure;

class Auth
{
    private static string $defaultSecretKey = 'astro_core_secret_key_change_in_production';

    /**
     * Generates a secure hash for the user's password using the default algorithm.
     */
    public static function hashPassword(string $password): string
    {
        return password_hash($password, PASSWORD_DEFAULT);
    }

    /**
     * Checks if the provided password matches the hash stored in the database.
     */
    public static function verifyPassword(string $password, string $hash): bool
    {
        return password_verify($password, $hash);
    }

    /**
     * Generates a signed JWT Bearer Token with a payload and expiration timeframe (default: 24h).
     */
    public static function generateToken(array $payload, int $ttlInSeconds = 86400): string
    {
        $header = ['alg' => 'HS256', 'typ' => 'JWT'];
        $payload['exp'] = time() + $ttlInSeconds;

        $base64Header = self::base64UrlEncode(json_encode($header));
        $base64Payload = self::base64UrlEncode(json_encode($payload));

        $signature = hash_hmac('sha256', "{$base64Header}.{$base64Payload}", self::getSecretKey(), true);
        $base64Signature = self::base64UrlEncode($signature);

        return "{$base64Header}.{$base64Payload}.{$base64Signature}";
    }

    /**
     * Validates an incoming JWT Bearer Token and returns its payload if valid and unexpired.
     */
    public static function validateToken(string $token): ?array
    {
        $parts = explode('.', $token);

        if (count($parts) !== 3) {
            return null;
        }

        [$base64Header, $base64Payload, $base64Signature] = $parts;

        $expectedSignature = self::base64UrlEncode(
            hash_hmac('sha256', "{$base64Header}.{$base64Payload}", self::getSecretKey(), true)
        );

        if (!hash_equals($expectedSignature, $base64Signature)) {
            return null; // Invalid token signature
        }

        $payload = json_decode(self::base64UrlDecode($base64Payload), true);

        if (!$payload || !isset($payload['exp']) || $payload['exp'] < time()) {
            return null; // Expired or malformed payload
        }

        return $payload;
    }

    /**
     * Retrieves the secret key used for signing tokens from environment or fallback.
     */
    private static function getSecretKey(): string
    {
        return getenv('JWT_SECRET') ?: getenv('APP_SECRET') ?: $_ENV['JWT_SECRET'] ?: $_ENV['APP_SECRET'] ?: self::$defaultSecretKey;
    }

    /**
     * Helper to encode data into URL-safe Base64 format.
     */
    private static function base64UrlEncode(string $data): string
    {
        return rtrim(strtr(base64_encode($data), '+/', '-_'), '=');
    }

    /**
     * Helper to decode URL-safe Base64 format.
     */
    private static function base64UrlDecode(string $data): string
    {
        return base64_decode(strtr($data, '-_', '+/'));
    }
}