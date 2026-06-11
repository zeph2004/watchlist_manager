<?php

declare(strict_types=1);

require __DIR__ . '/../src/bootstrap.php';

use Repositories\GenreRepository;
use Repositories\MovieRepository;

try {
    require_login();

    $pdo = Database::connection();
    $movies = new MovieRepository($pdo);

    if ($_SERVER['REQUEST_METHOD'] === 'GET') {
        json_response(['movies' => $movies->listAll()]);
    }

    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        json_response(['error' => 'Method not allowed.'], 405);
    }

    $data = request_data();
    $pdo->beginTransaction();

    $movieId = $movies->upsertFromTmdb([
        'tmdb_id' => $data['tmdb_id'] ?? null,
        'title' => $data['title'] ?? null,
        'poster_path' => $data['poster_path'] ?? null,
        'overview' => $data['overview'] ?? null,
        'release_date' => $data['release_date'] ?? null,
        'vote_average' => $data['vote_average'] ?? null,
    ]);

    if (isset($data['genres']) && is_array($data['genres'])) {
        (new GenreRepository($pdo))->syncMovieGenres($movieId, $data['genres']);
    }

    $pdo->commit();

    json_response(['message' => 'Movie cached.', 'movie_id' => $movieId], 201);
} catch (Throwable $error) {
    if (isset($pdo) && $pdo->inTransaction()) {
        $pdo->rollBack();
    }

    json_response(['error' => $error->getMessage()], 400);
}

