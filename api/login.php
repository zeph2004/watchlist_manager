<?php

declare(strict_types=1);

require __DIR__ . '/../src/bootstrap.php';

use Repositories\UserRepository;
use Services\AuthService;

try {
    $data = request_data();
    $pdo = Database::connection();
    $auth = new AuthService(new UserRepository($pdo));

    $user = $auth->login(
        trim((string) ($data['email'] ?? '')),
        (string) ($data['password'] ?? '')
    );

    $_SESSION['user_id'] = (int) $user['id'];

    json_response([
        'message' => 'Logged in.',
        'user' => [
            'id' => (int) $user['id'],
            'username' => $user['username'],
            'email' => $user['email'],
        ],
    ]);
} catch (Throwable $error) {
    json_response(['error' => $error->getMessage()], 401);
}

