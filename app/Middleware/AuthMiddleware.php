<?php

namespace App\Middleware;

use App\Infrastructure\Auth;
use Exception;

class AuthMiddleware
{
    public function handle(): array
    {
        $authHeader = $this->getAuthorizationHeader();

        if (!$authHeader) {
            $this->unauthorized('Authorization header is missing.');
        }

        if (!preg_match('/^Bearer\s+(.*)$/i', trim($authHeader), $matches)) {
            $this->unauthorized('Invalid authorization header format. Expected "Bearer <token>".');
        }

        $jwtToken = $matches[1];

        // Validação centralizada pelo Auth::validateToken()
        $payload = Auth::validateToken($jwtToken);

        if (!$payload) {
            $this->unauthorized('Invalid or expired token: Signature verification failed.');
        }

        $userId = $payload['sub'] ?? $payload['user_id'] ?? null;

        if (!$userId) {
            $this->unauthorized('Invalid token payload: subject identifier missing.');
        }

        $_REQUEST['authenticated_user_id'] = (int) $userId;

        return [
            'user_id' => (int) $userId,
            'email'   => (string) ($payload['email'] ?? ''),
        ];
    }

    private function getAuthorizationHeader(): ?string
    {
        if (!empty($_SERVER['HTTP_AUTHORIZATION'])) {
            return $_SERVER['HTTP_AUTHORIZATION'];
        }

        if (!empty($_SERVER['REDIRECT_HTTP_AUTHORIZATION'])) {
            return $_SERVER['REDIRECT_HTTP_AUTHORIZATION'];
        }

        if (function_exists('getallheaders')) {
            $headers = getallheaders();
            foreach ($headers as $key => $value) {
                if (strtolower($key) === 'authorization') {
                    return $value;
                }
            }
        }

        return null;
    }

    private function unauthorized(string $message): void
    {
        http_response_code(401);
        header('Content-Type: application/json');
        echo json_encode([
            'status'  => 'error',
            'message' => $message
        ]);
        exit;
    }
}