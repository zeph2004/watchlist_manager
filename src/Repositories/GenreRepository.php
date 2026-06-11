<?php

declare(strict_types=1);

namespace Repositories;

use PDO;

final class GenreRepository
{
    public function __construct(private PDO $pdo)
    {
    }

    public function upsertFromTmdb(int $tmdbGenreId, string $name): int
    {
        $statement = $this->pdo->prepare(
            'INSERT INTO genres (tmdb_genre_id, name)
             VALUES (:tmdb_genre_id, :name)
             ON DUPLICATE KEY UPDATE name = VALUES(name)'
        );
        $statement->execute([
            'tmdb_genre_id' => $tmdbGenreId,
            'name' => $name,
        ]);

        $lookup = $this->pdo->prepare('SELECT id FROM genres WHERE tmdb_genre_id = :tmdb_genre_id LIMIT 1');
        $lookup->execute(['tmdb_genre_id' => $tmdbGenreId]);

        return (int) $lookup->fetchColumn();
    }

    public function syncMovieGenres(int $movieId, array $genres): void
    {
        $this->pdo->prepare('DELETE FROM movie_genres WHERE movie_id = :movie_id')
            ->execute(['movie_id' => $movieId]);

        foreach ($genres as $genre) {
            if (!isset($genre['tmdb_genre_id'], $genre['name'])) {
                continue;
            }

            $genreId = $this->upsertFromTmdb((int) $genre['tmdb_genre_id'], (string) $genre['name']);
            $statement = $this->pdo->prepare(
                'INSERT IGNORE INTO movie_genres (movie_id, genre_id) VALUES (:movie_id, :genre_id)'
            );
            $statement->execute([
                'movie_id' => $movieId,
                'genre_id' => $genreId,
            ]);
        }
    }
}

