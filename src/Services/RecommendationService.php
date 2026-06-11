<?php

declare(strict_types=1);

namespace Services;

use PDO;
use Repositories\RatingRepository;

final class RecommendationService
{
    public function __construct(
        private RatingRepository $ratings,
        private PDO $pdo
    ) {
    }

    public function recommendForUser(int $userId, int $limit = 10): array
    {
        $matrix = $this->ratings->ratingsMatrix();

        if (!isset($matrix[$userId])) {
            return [];
        }

        $targetRatings = $matrix[$userId];
        $scores = [];
        $similaritySums = [];

        foreach ($matrix as $otherUserId => $otherRatings) {
            if ($otherUserId === $userId) {
                continue;
            }

            $similarity = $this->pearson($targetRatings, $otherRatings);

            if ($similarity <= 0) {
                continue;
            }

            foreach ($otherRatings as $movieId => $rating) {
                if (isset($targetRatings[$movieId])) {
                    continue;
                }

                $scores[$movieId] = ($scores[$movieId] ?? 0) + ($rating * $similarity);
                $similaritySums[$movieId] = ($similaritySums[$movieId] ?? 0) + $similarity;
            }
        }

        $recommendations = [];
        foreach ($scores as $movieId => $weightedScore) {
            if (($similaritySums[$movieId] ?? 0) <= 0) {
                continue;
            }

            $recommendations[$movieId] = $weightedScore / $similaritySums[$movieId];
        }

        arsort($recommendations);
        $movieIds = array_slice(array_keys($recommendations), 0, $limit);

        return $this->moviesByPredictedScore($movieIds, $recommendations);
    }

    public function pearson(array $firstRatings, array $secondRatings): float
    {
        $commonMovieIds = array_intersect(array_keys($firstRatings), array_keys($secondRatings));
        $count = count($commonMovieIds);

        if ($count < 2) {
            return 0.0;
        }

        $sumFirst = $sumSecond = $sumFirstSquares = $sumSecondSquares = $sumProducts = 0.0;

        foreach ($commonMovieIds as $movieId) {
            $first = (float) $firstRatings[$movieId];
            $second = (float) $secondRatings[$movieId];

            $sumFirst += $first;
            $sumSecond += $second;
            $sumFirstSquares += $first ** 2;
            $sumSecondSquares += $second ** 2;
            $sumProducts += $first * $second;
        }

        $numerator = $sumProducts - (($sumFirst * $sumSecond) / $count);
        $denominator = sqrt(
            ($sumFirstSquares - (($sumFirst ** 2) / $count))
            * ($sumSecondSquares - (($sumSecond ** 2) / $count))
        );

        if ($denominator == 0.0) {
            return 0.0;
        }

        return $numerator / $denominator;
    }

    private function moviesByPredictedScore(array $movieIds, array $predictedScores): array
    {
        if ($movieIds === []) {
            return [];
        }

        $placeholders = implode(',', array_fill(0, count($movieIds), '?'));
        $statement = $this->pdo->prepare("SELECT * FROM movies WHERE id IN ($placeholders)");
        $statement->execute($movieIds);

        $moviesById = [];
        foreach ($statement->fetchAll() as $movie) {
            $movie['predicted_score'] = round($predictedScores[(int) $movie['id']], 2);
            $moviesById[(int) $movie['id']] = $movie;
        }

        $ordered = [];
        foreach ($movieIds as $movieId) {
            if (isset($moviesById[$movieId])) {
                $ordered[] = $moviesById[$movieId];
            }
        }

        return $ordered;
    }
}

