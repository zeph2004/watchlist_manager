<?php

declare(strict_types=1);

namespace Repositories;

use PDO;

final class WatchlistRepository
{
    private const STATUSES = ['plan_to_watch', 'watching', 'watched', 'dropped'];

    public function __construct(private PDO $pdo)
    {
    }

    public function listForUser(int $userId): array
    {
        $statement = $this->pdo->prepare(
            'SELECT
                w.id AS watchlist_id,
                w.status,
                w.added_at,
                m.id AS movie_id,
                m.tmdb_id,
                m.title,
                m.poster_path,
                m.overview,
                m.release_date,
                m.vote_average,
                m.cached_at,
                r.score AS user_score,
                r.rated_at
             FROM watchlist w
             INNER JOIN movies m ON m.id = w.movie_id
             LEFT JOIN ratings r ON r.movie_id = m.id AND r.user_id = w.user_id
             WHERE w.user_id = :user_id
             ORDER BY w.added_at DESC'
        );
        $statement->execute(['user_id' => $userId]);

        return $statement->fetchAll();
    }

    public function addOrUpdate(int $userId, int $movieId, string $status): void
    {
        $this->assertStatus($status);

        $statement = $this->pdo->prepare(
            'INSERT INTO watchlist (user_id, movie_id, status)
             VALUES (:user_id, :movie_id, :status)
             ON DUPLICATE KEY UPDATE status = VALUES(status)'
        );
        $statement->execute([
            'user_id' => $userId,
            'movie_id' => $movieId,
            'status' => $status,
        ]);
    }

    public function remove(int $userId, int $movieId): void
    {
        $statement = $this->pdo->prepare(
            'DELETE FROM watchlist WHERE user_id = :user_id AND movie_id = :movie_id'
        );
        $statement->execute([
            'user_id' => $userId,
            'movie_id' => $movieId,
        ]);
    }

    public function findByUserAndMovie(int $userId, int $movieId): ?array
    {
        $statement = $this->pdo->prepare(
            'SELECT * FROM watchlist WHERE user_id = :user_id AND movie_id = :movie_id LIMIT 1'
        );
        $statement->execute([
            'user_id' => $userId,
            'movie_id' => $movieId,
        ]);
        $result = $statement->fetch();

        return $result ?: null;
    }

    private function assertStatus(string $status): void
    {
        if (!in_array($status, self::STATUSES, true)) {
            throw new \InvalidArgumentException('Invalid watchlist status.');
        }
    }
}
