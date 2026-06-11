<?php

declare(strict_types=1);

namespace Services;

final class TmdbClient
{
    public function __construct(private array $config)
    {
    }

    public function searchMovies(string $query): array
    {
        $response = $this->request('/search/movie', [
            'query' => $query,
            'include_adult' => 'false',
            'language' => 'en-US',
            'page' => 1,
        ]);

        return $response['results'] ?? [];
    }

    public function movieDetails(int $tmdbId): array
    {
        return $this->request('/movie/' . $tmdbId, [
            'language' => 'en-US',
        ]);
    }

    public function movieGenres(): array
    {
        $response = $this->request('/genre/movie/list', [
            'language' => 'en-US',
        ]);

        return $response['genres'] ?? [];
    }

    public function discoverMoviesByGenre(int $genreId, int $limit = 14): array
    {
        $response = $this->request('/discover/movie', [
            'include_adult' => 'false',
            'include_video' => 'false',
            'language' => 'en-US',
            'page' => random_int(1, 8),
            'sort_by' => 'popularity.desc',
            'vote_count.gte' => 80,
            'with_genres' => $genreId,
        ]);
        $movies = array_values(array_filter(
            $response['results'] ?? [],
            static fn (array $movie): bool => !empty($movie['poster_path'])
        ));

        shuffle($movies);

        return array_slice($movies, 0, $limit);
    }

    public function genreRows(array $preferredGenreNames, int $moviesPerGenre = 14): array
    {
        $genresByName = [];

        foreach ($this->movieGenres() as $genre) {
            $genresByName[strtolower((string) $genre['name'])] = $genre;
        }

        $rows = [];
        foreach ($preferredGenreNames as $genreName) {
            $genre = $genresByName[strtolower($genreName)] ?? null;

            if (!$genre) {
                continue;
            }

            $movies = $this->discoverMoviesByGenre((int) $genre['id'], $moviesPerGenre);

            if ($movies === []) {
                continue;
            }

            $rows[] = [
                'id' => (int) $genre['id'],
                'name' => (string) $genre['name'],
                'movies' => $movies,
            ];
        }

        return $rows;
    }

    public function featuredMovie(string $query = 'Dune: Part Two'): ?array
    {
        $results = $this->searchMovies($query);

        if ($results === []) {
            return null;
        }

        $movie = $this->movieDetails((int) $results[0]['id']);

        return [
            'tmdb_id' => (int) $movie['id'],
            'title' => (string) $movie['title'],
            'poster_path' => $movie['poster_path'] ?? null,
            'backdrop_path' => $movie['backdrop_path'] ?? null,
            'overview' => $movie['overview'] ?? '',
            'release_date' => $movie['release_date'] ?? null,
            'vote_average' => $movie['vote_average'] ?? null,
            'genres' => array_map(static fn (array $genre): array => [
                'tmdb_genre_id' => (int) $genre['id'],
                'name' => (string) $genre['name'],
            ], $movie['genres'] ?? []),
        ];
    }

    public function imageUrl(?string $path, string $size = 'original'): ?string
    {
        if (!$path) {
            return null;
        }

        return rtrim($this->config['image_base_url'] ?? 'https://image.tmdb.org/t/p', '/')
            . '/'
            . trim($size, '/')
            . '/'
            . ltrim($path, '/');
    }

    private function request(string $path, array $query = []): array
    {
        $apiKey = trim((string) ($this->config['api_key'] ?? ''));

        if ($apiKey === '') {
            throw new \RuntimeException('TMDb API key is missing.');
        }

        $query['api_key'] = $apiKey;
        $url = rtrim((string) $this->config['base_url'], '/') . $path . '?' . http_build_query($query);
        $curl = curl_init($url);

        curl_setopt_array($curl, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT => 8,
            CURLOPT_CONNECTTIMEOUT => 4,
            CURLOPT_FAILONERROR => false,
        ]);

        $body = curl_exec($curl);
        $statusCode = (int) curl_getinfo($curl, CURLINFO_HTTP_CODE);
        $error = curl_error($curl);
        curl_close($curl);

        if ($body === false || $error !== '') {
            throw new \RuntimeException('TMDb request failed: ' . $error);
        }

        $decoded = json_decode($body, true);

        if ($statusCode < 200 || $statusCode >= 300) {
            $message = is_array($decoded) && isset($decoded['status_message'])
                ? $decoded['status_message']
                : 'TMDb request failed.';

            throw new \RuntimeException($message);
        }

        if (!is_array($decoded)) {
            throw new \RuntimeException('TMDb returned an invalid response.');
        }

        return $decoded;
    }
}
