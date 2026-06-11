<?php

declare(strict_types=1);

namespace Services;

use Repositories\UserRepository;

final class AuthService
{
    public function __construct(private UserRepository $users)
    {
    }

    public function register(string $username, string $email, string $password): int
    {
        if ($username === '' || $email === '' || $password === '') {
            throw new \InvalidArgumentException('Username, email, and password are required.');
        }

        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            throw new \InvalidArgumentException('Email address is invalid.');
        }

        if (strlen($password) < 8) {
            throw new \InvalidArgumentException('Password must be at least 8 characters.');
        }

        return $this->users->create(
            $username,
            $email,
            password_hash($password, PASSWORD_DEFAULT)
        );
    }

    public function login(string $email, string $password): array
    {
        $user = $this->users->findByEmail($email);

        if (!$user || !password_verify($password, $user['password_hash'])) {
            throw new \RuntimeException('Invalid email or password.');
        }

        return $user;
    }
}

