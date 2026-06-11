<?php

declare(strict_types=1);

require __DIR__ . '/../src/bootstrap.php';

use Repositories\RatingRepository;

try {
    $userId = require_login();
    $ratings = new RatingRepository(Database::connection());
    $method = $_SERVER['REQUEST_METHOD'];

    if ($method === 'GET') {
        json_response(['ratings' => $ratings->listForUser($userId)]);
    }

    $data = request_data();
    $movieId = (int) ($data['movie_id'] ?? 0);

    if ($movieId <= 0) {
        throw new InvalidArgumentException('movie_id is required.');
    }

    if ($method === 'POST' || $method === 'PATCH') {
        $ratings->rate($userId, $movieId, (int) ($data['score'] ?? 0));
        json_response(['message' => 'Rating saved.']);
    }

    if ($method === 'DELETE') {
        $ratings->remove($userId, $movieId);
        json_response(['message' => 'Rating removed.']);
    }

    json_response(['error' => 'Method not allowed.'], 405);
} catch (Throwable $error) {
    json_response(['error' => $error->getMessage()], 400);
}

