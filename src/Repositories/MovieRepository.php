<?php

declare(strict_types=1);

namespace Repositories;

use PDO;

final class MovieRepository
{
    public function __construct(private PDO $pdo)
    {
    }

    public function upsertFromTmdb(array $movie): int
    {
        if (!isset($movie['tmdb_id'], $movie['title'])) {
            throw new \InvalidArgumentException('TMDb movie payload must include tmdb_id and title.');
        }

        $statement = $this->pdo->prepare(
            'INSERT INTO movies (tmdb_id, title, poster_path, overview, release_date, vote_average, cached_at)
             VALUES (:tmdb_id, :title, :poster_path, :overview, :release_date, :vote_average, NOW())
             ON DUPLICATE KEY UPDATE
                title = VALUES(title),
                poster_path = VALUES(poster_path),
                overview = VALUES(overview),
                release_date = VALUES(release_date),
                vote_average = VALUES(vote_average),
                cached_at = NOW()'
        );
        $statement->execute([
            'tmdb_id' => (int) $movie['tmdb_id'],
            'title' => (string) $movie['title'],
            'poster_path' => $movie['poster_path'] ?? null,
            'overview' => $movie['overview'] ?? null,
            'release_date' => ($movie['release_date'] ?? null) ?: null,
            'vote_average' => $movie['vote_average'] ?? null,
        ]);

        $lookup = $this->pdo->prepare('SELECT id FROM movies WHERE tmdb_id = :tmdb_id LIMIT 1');
        $lookup->execute(['tmdb_id' => (int) $movie['tmdb_id']]);

        return (int) $lookup->fetchColumn();
    }

    public function findById(int $id): ?array
    {
        $statement = $this->pdo->prepare('SELECT * FROM movies WHERE id = :id LIMIT 1');
        $statement->execute(['id' => $id]);
        $movie = $statement->fetch();

        return $movie ?: null;
    }

    public function findByTmdbId(int $tmdbId): ?array
    {
        $statement = $this->pdo->prepare('SELECT * FROM movies WHERE tmdb_id = :tmdb_id LIMIT 1');
        $statement->execute(['tmdb_id' => $tmdbId]);
        $movie = $statement->fetch();

        return $movie ?: null;
    }

    public function listAll(): array
    {
        return $this->pdo
            ->query('SELECT * FROM movies ORDER BY title ASC')
            ->fetchAll();
    }
}
