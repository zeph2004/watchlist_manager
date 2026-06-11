<?php

declare(strict_types=1);

namespace Repositories;

use PDO;

final class RatingRepository
{
    public function __construct(private PDO $pdo)
    {
    }

    public function listForUser(int $userId): array
    {
        $statement = $this->pdo->prepare(
            'SELECT r.id AS rating_id, r.score, r.rated_at, m.*
             FROM ratings r
             INNER JOIN movies m ON m.id = r.movie_id
             WHERE r.user_id = :user_id
             ORDER BY r.rated_at DESC'
        );
        $statement->execute(['user_id' => $userId]);

        return $statement->fetchAll();
    }

    public function rate(int $userId, int $movieId, int $score): void
    {
        if ($score < 1 || $score > 10) {
            throw new \InvalidArgumentException('Score must be between 1 and 10.');
        }

        $statement = $this->pdo->prepare(
            'INSERT INTO ratings (user_id, movie_id, score, rated_at)
             VALUES (:user_id, :movie_id, :score, NOW())
             ON DUPLICATE KEY UPDATE score = VALUES(score), rated_at = NOW()'
        );
        $statement->execute([
            'user_id' => $userId,
            'movie_id' => $movieId,
            'score' => $score,
        ]);
    }

    public function remove(int $userId, int $movieId): void
    {
        $statement = $this->pdo->prepare(
            'DELETE FROM ratings WHERE user_id = :user_id AND movie_id = :movie_id'
        );
        $statement->execute([
            'user_id' => $userId,
            'movie_id' => $movieId,
        ]);
    }

    public function ratingsMatrix(): array
    {
        $rows = $this->pdo
            ->query('SELECT user_id, movie_id, score FROM ratings')
            ->fetchAll();
        $matrix = [];

        foreach ($rows as $row) {
            $matrix[(int) $row['user_id']][(int) $row['movie_id']] = (float) $row['score'];
        }

        return $matrix;
    }

    public function findByUserAndMovie(int $userId, int $movieId): ?array
    {
        $statement = $this->pdo->prepare(
            'SELECT * FROM ratings WHERE user_id = :user_id AND movie_id = :movie_id LIMIT 1'
        );
        $statement->execute([
            'user_id' => $userId,
            'movie_id' => $movieId,
        ]);
        $result = $statement->fetch();

        return $result ?: null;
    }
}

