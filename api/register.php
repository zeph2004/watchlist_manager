<?php

declare(strict_types=1);

require __DIR__ . '/../src/bootstrap.php';

use Repositories\UserRepository;
use Services\AuthService;

try {
    $data = request_data();
    $pdo = Database::connection();
    $auth = new AuthService(new UserRepository($pdo));

    $userId = $auth->register(
        trim((string) ($data['username'] ?? '')),
        trim((string) ($data['email'] ?? '')),
        (string) ($data['password'] ?? '')
    );

    $_SESSION['user_id'] = $userId;

    json_response(['message' => 'User registered.', 'user_id' => $userId], 201);
} catch (Throwable $error) {
    json_response(['error' => $error->getMessage()], 400);
}

