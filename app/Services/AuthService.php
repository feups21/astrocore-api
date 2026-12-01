<?php

namespace App\Services;

use App\Infrastructure\Auth;
use App\Repositories\UserRepository;
use InvalidArgumentException;

class AuthService
{
    private UserRepository $userRepository;

    public function __construct(?UserRepository $userRepository = null)
    {
        $this->userRepository = $userRepository ?? new UserRepository();
    }

    /**
     * Registers a new user while validating business rules.
     *
     * @throws InvalidArgumentException
     */
    public function register(string $name, string $email, string $password): int
    {
        $name     = trim($name);
        $email    = trim($email);
        $password = trim($password);

        if (empty($name) || empty($email) || empty($password)) {
            throw new InvalidArgumentException('Name, email, and password are required fields.', 400);
        }

        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            throw new InvalidArgumentException('Invalid email address provided.', 400);
        }

        if ($this->userRepository->findByEmail($email)) {
            throw new InvalidArgumentException('An account with this email already exists.', 409);
        }

        $hashedPassword = Auth::hashPassword($password);

        return $this->userRepository->create([
            'name'     => $name,
            'email'    => $email,
            'password' => $hashedPassword,
        ]);
    }

    /**
     * Authenticates credentials and generates the JWT token.
     *
     * @throws InvalidArgumentException
     */
    public function login(string $email, string $password): string
    {
        $email    = trim($email);
        $password = trim($password);

        if (empty($email) || empty($password)) {
            throw new InvalidArgumentException('Email and password are required fields.', 400);
        }

        $user = $this->userRepository->findByEmail($email);

        if (!$user || !Auth::verifyPassword($password, $user['password'])) {
            throw new InvalidArgumentException('Invalid email or password.', 401);
        }

        return Auth::generateToken([
            'sub'   => $user['id'],
            'email' => $user['email'],
        ]);
    }
}