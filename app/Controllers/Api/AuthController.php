<?php

namespace App\Controllers\Api;

use App\Infrastructure\Http\Request;
use App\Infrastructure\Http\Response;
use App\Services\AuthService;
use InvalidArgumentException;

class AuthController
{
    private AuthService $authService;

    public function __construct()
    {
        $this->authService = new AuthService();
    }

    /**
     * User registration endpoint.
     */
    public function register(Request $request): void
    {
        try {
            $userId = $this->authService->register(
                (string) $request->input('name', ''),
                (string) $request->input('email', ''),
                (string) $request->input('password', '')
            );

            Response::json([
                'message' => 'User registered successfully.',
                'user_id' => $userId
            ], 201);
        } catch (InvalidArgumentException $e) {
            Response::json(['error' => $e->getMessage()], $e->getCode() ?: 400);
        }
    }

    /**
     * Authentication/login endpoint.
     */
    public function login(Request $request): void
    {
        try {
            $token = $this->authService->login(
                (string) $request->input('email', ''),
                (string) $request->input('password', '')
            );

            Response::json([
                'token_type' => 'Bearer',
                'token'      => $token
            ], 200);
        } catch (InvalidArgumentException $e) {
            Response::json(['error' => $e->getMessage()], $e->getCode() ?: 401);
        }
    }
}