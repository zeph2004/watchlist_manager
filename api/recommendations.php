<?php

declare(strict_types=1);

require __DIR__ . '/../src/bootstrap.php';

use Repositories\RatingRepository;
use Services\RecommendationService;

try {
    $userId = require_login();
    $pdo = Database::connection();
    $limit = max(1, min(50, (int) ($_GET['limit'] ?? 10)));
    $service = new RecommendationService(new RatingRepository($pdo), $pdo);

    json_response([
        'recommendations' => $service->recommendForUser($userId, $limit),
        'algorithm' => 'user-based collaborative filtering with Pearson correlation',
    ]);
} catch (Throwable $error) {
    json_response(['error' => $error->getMessage()], 400);
}

