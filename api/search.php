<?php

declare(strict_types=1);

require __DIR__ . '/../src/bootstrap.php';

use Services\TmdbClient;

try {
    $query = trim((string) ($_GET['q'] ?? ''));

    if ($query === '') {
        json_response(['results' => []]);
    }

    $config = require __DIR__ . '/../config/config.php';
    $tmdb = new TmdbClient($config['tmdb']);
    $results = $tmdb->searchMovies($query);

    // Format results for display
    $formatted = array_map(static function (array $movie) use ($tmdb): array {
        return [
            'id' => (int) $movie['id'],
            'title' => (string) $movie['title'],
            'poster_path' => $movie['poster_path'] ?? null,
            'release_date' => $movie['release_date'] ?? null,
            'overview' => $movie['overview'] ?? '',
            'vote_average' => $movie['vote_average'] ?? null,
            'poster_url' => $tmdb->imageUrl($movie['poster_path'] ?? null, 'w92'),
        ];
    }, array_slice($results, 0, 10));

    json_response(['results' => $formatted]);
} catch (Throwable $error) {
    json_response(['error' => $error->getMessage()], 400);
}
