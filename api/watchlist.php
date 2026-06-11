<?php

declare(strict_types=1);

require __DIR__ . '/../src/bootstrap.php';

use Repositories\WatchlistRepository;

try {
    $userId = require_login();
    $watchlist = new WatchlistRepository(Database::connection());
    $method = $_SERVER['REQUEST_METHOD'];

    if ($method === 'GET') {
        json_response(['watchlist' => $watchlist->listForUser($userId)]);
    }

    $data = request_data();
    $movieId = (int) ($data['movie_id'] ?? 0);

    if ($movieId <= 0) {
        throw new InvalidArgumentException('movie_id is required.');
    }

    if ($method === 'POST' || $method === 'PATCH') {
        $watchlist->addOrUpdate(
            $userId,
            $movieId,
            (string) ($data['status'] ?? 'plan_to_watch')
        );

        json_response(['message' => 'Watchlist updated.']);
    }

    if ($method === 'DELETE') {
        $watchlist->remove($userId, $movieId);
        json_response(['message' => 'Watchlist item removed.']);
    }

    json_response(['error' => 'Method not allowed.'], 405);
} catch (Throwable $error) {
    json_response(['error' => $error->getMessage()], 400);
}

