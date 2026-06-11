<?php

declare(strict_types=1);

require __DIR__ . '/src/bootstrap.php';

use Repositories\UserRepository;
use Repositories\MovieRepository;
use Repositories\WatchlistRepository;
use Repositories\GenreRepository;
use Repositories\RatingRepository;
use Services\TmdbClient;

$currentUser = null;
$movie = null;
$movieId = null;
$backdropUrl = null;
$posterUrl = null;
$error = null;
$watchlistStatus = null;
$userRating = null;
$config = require __DIR__ . '/config/config.php';

if (isset($_SESSION['user_id'])) {
    $currentUser = (new UserRepository(Database::connection()))->findById((int) $_SESSION['user_id']);
}

$tmdbId = isset($_GET['tmdb_id']) ? (int) $_GET['tmdb_id'] : null;

if (!$tmdbId) {
    header('Location: index.php');
    exit;
}

try {
    $tmdb = new TmdbClient($config['tmdb']);
    $tmdbMovie = $tmdb->movieDetails($tmdbId);

    if (!$tmdbMovie) {
        throw new \RuntimeException('Movie not found on TMDb.');
    }

    // Prepare movie data
    $movie = [
        'tmdb_id' => (int) $tmdbMovie['id'],
        'title' => (string) $tmdbMovie['title'],
        'poster_path' => $tmdbMovie['poster_path'] ?? null,
        'backdrop_path' => $tmdbMovie['backdrop_path'] ?? null,
        'overview' => $tmdbMovie['overview'] ?? '',
        'release_date' => $tmdbMovie['release_date'] ?? null,
        'vote_average' => $tmdbMovie['vote_average'] ?? null,
        'genres' => array_map(static fn (array $genre): array => [
            'tmdb_genre_id' => (int) $genre['id'],
            'name' => (string) $genre['name'],
        ], $tmdbMovie['genres'] ?? []),
    ];

    $backdropUrl = $tmdb->imageUrl($movie['backdrop_path'], 'original');
    $posterUrl = $tmdb->imageUrl($movie['poster_path'], 'w780');

    // Cache movie locally and get its ID
    if ($currentUser) {
        $pdo = Database::connection();
        $movies = new MovieRepository($pdo);
        $movieId = $movies->upsertFromTmdb($movie);

        if ($movie['genres'] !== []) {
            (new GenreRepository($pdo))->syncMovieGenres($movieId, $movie['genres']);
        }

        // Get watchlist status and rating
        $watchlistRepo = new WatchlistRepository($pdo);
        $watchlistStatus = $watchlistRepo->findByUserAndMovie((int) $currentUser['id'], $movieId);
        
        $ratingRepo = new RatingRepository($pdo);
        $rating = $ratingRepo->findByUserAndMovie((int) $currentUser['id'], $movieId);
        $userRating = $rating ? (int) $rating['score'] : null;
    }
} catch (Throwable $e) {
    $error = $e->getMessage();
}

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= $movie ? htmlspecialchars($movie['title'], ENT_QUOTES, 'UTF-8') : 'Movie' ?> - Watchlist Manager</title>
    <link rel="stylesheet" href="assets/css/auth.css">
</head>
<body>
    <main class="auth-shell is-member-home">
        <header class="site-header">
            <a class="brand" href="index.php" aria-label="Watchlist Manager home">
                <img src="assets/img/logo.png" alt="" class="brand__image">
                <span class="brand__fallback">WATCHLIST</span>
            </a>

            <?php if ($currentUser): ?>
                <nav class="header-nav" aria-label="Account navigation">
                    <a class="header-link" href="index.php">Home</a>
                    <a class="header-link" href="watchlist.php">View Watchlist</a>
                    <form action="api/logout.php" method="post" data-logout-form>
                        <button class="header-action" type="submit">Sign Out</button>
                    </form>
                </nav>
            <?php else: ?>
                <nav class="header-nav" aria-label="Account navigation">
                    <a class="header-link" href="index.php">Home</a>
                </nav>
            <?php endif; ?>
        </header>

        <section class="hero" aria-labelledby="page-title">
            <div class="hero__content">
                <?php if ($movie && !$error): ?>
                    <section
                        class="featured-movie"
                        <?php if ($backdropUrl): ?>
                            style="--featured-backdrop: url('<?= htmlspecialchars($backdropUrl, ENT_QUOTES, 'UTF-8') ?>');"
                        <?php endif; ?>
                        aria-label="Movie details"
                    >
                        <div class="featured-movie__copy">
                            <p class="eyebrow">Movie Details</p>
                            <h1 id="page-title"><?= htmlspecialchars($movie['title'], ENT_QUOTES, 'UTF-8') ?></h1>
                            <p><?= htmlspecialchars($movie['overview'], ENT_QUOTES, 'UTF-8') ?></p>

                            <div class="featured-movie__meta">
                                <?php if ($movie['release_date']): ?>
                                    <span><?= htmlspecialchars(substr((string) $movie['release_date'], 0, 4), ENT_QUOTES, 'UTF-8') ?></span>
                                <?php endif; ?>

                                <?php if ($movie['vote_average']): ?>
                                    <span><?= htmlspecialchars(number_format((float) $movie['vote_average'], 1), ENT_QUOTES, 'UTF-8') ?> TMDb</span>
                                <?php endif; ?>

                                <?php foreach (array_slice($movie['genres'], 0, 3) as $genre): ?>
                                    <span><?= htmlspecialchars($genre['name'], ENT_QUOTES, 'UTF-8') ?></span>
                                <?php endforeach; ?>
                            </div>

                            <?php if ($currentUser && $movieId): ?>
                                <button class="watchlist-button" type="button" data-add-watchlist data-movie-id="<?= (int) $movieId ?>" <?= $watchlistStatus ? 'disabled' : '' ?>>
                                    <?= $watchlistStatus ? 'Added to Watchlist' : 'Add to Watchlist' ?>
                                </button>
                                <p class="watchlist-message" role="status" aria-live="polite" data-watchlist-message></p>
                            <?php endif; ?>
                        </div>

                        <?php if ($posterUrl): ?>
                            <div class="featured-movie__poster" aria-hidden="true">
                                <img src="<?= htmlspecialchars($posterUrl, ENT_QUOTES, 'UTF-8') ?>" alt="">
                            </div>
                        <?php endif; ?>
                    </section>
                <?php else: ?>
                    <section class="featured-movie" aria-label="Error">
                        <div class="featured-movie__copy">
                            <h1 id="page-title">Movie Not Found</h1>
                            <p><?= $error ? htmlspecialchars($error, ENT_QUOTES, 'UTF-8') : 'The movie you are looking for could not be found.' ?></p>
                            <a class="header-link" href="index.php">← Back to Home</a>
                        </div>
                    </section>
                <?php endif; ?>
            </div>
        </section>
    </main>

    <script src="assets/js/auth.js"></script>
</body>
</html>
