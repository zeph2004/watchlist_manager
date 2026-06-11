<?php

declare(strict_types=1);

require __DIR__ . '/src/bootstrap.php';

use Repositories\UserRepository;
use Repositories\GenreRepository;
use Repositories\MovieRepository;
use Services\TmdbClient;

$currentUser = null;
$featuredMovie = null;
$featuredMovieId = null;
$featuredBackdropUrl = null;
$featuredPosterUrl = null;
$featuredError = null;
$genreRows = [];
$genreRowsError = null;
$config = require __DIR__ . '/config/config.php';

if (isset($_SESSION['user_id'])) {
    $pdo = Database::connection();
    $currentUser = (new UserRepository($pdo))->findById((int) $_SESSION['user_id']);

    if ($currentUser) {
        try {
            $tmdb = new TmdbClient($config['tmdb']);
            $featuredMovie = $tmdb->featuredMovie('Dune: Part Two');

            if ($featuredMovie) {
                $movies = new MovieRepository($pdo);
                $featuredMovieId = $movies->upsertFromTmdb($featuredMovie);

                if ($featuredMovie['genres'] !== []) {
                    (new GenreRepository($pdo))->syncMovieGenres($featuredMovieId, $featuredMovie['genres']);
                }

                $featuredBackdropUrl = $tmdb->imageUrl($featuredMovie['backdrop_path'], 'original');
                $featuredPosterUrl = $tmdb->imageUrl($featuredMovie['poster_path'], 'w780');
            }

            $genreRows = $tmdb->genreRows([
                'Action',
                'Science Fiction',
                'Adventure',
                'Thriller',
                'Drama',
                'Animation',
            ], 16);
        } catch (Throwable $error) {
            $featuredError = $error->getMessage();
            $genreRowsError = $error->getMessage();
        }
    }
}

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Watchlist Manager</title>
    <link rel="stylesheet" href="assets/css/auth.css">
</head>
<body>
    <main class="auth-shell <?= $currentUser ? 'is-member-home' : 'is-auth-home' ?>">
        <header class="site-header">
            <a class="brand" href="index.php" aria-label="Watchlist Manager home">
                <img src="assets/img/logo.png" alt="" class="brand__image">
                <span class="brand__fallback">WATCHLIST</span>
            </a>

            <?php if ($currentUser): ?>
                <nav class="header-nav" aria-label="Account navigation">
                    <div class="search-bar">
                        <input 
                            type="text" 
                            id="search-input" 
                            class="search-input" 
                            placeholder="Search movies..." 
                            aria-label="Search for movies"
                            autocomplete="off"
                        >
                        <div id="search-results" class="search-results" role="region" aria-label="Search results" aria-live="polite"></div>
                    </div>
                    <a class="header-link" href="watchlist.php">View Watchlist</a>
                    <form action="api/logout.php" method="post" data-logout-form>
                        <button class="header-action" type="submit">Sign Out</button>
                    </form>
                </nav>
            <?php endif; ?>
        </header>

        <section class="hero" aria-labelledby="page-title">
            <div class="hero__content">
                <?php if ($currentUser): ?>
                    <section
                        class="featured-movie"
                        <?php if ($featuredBackdropUrl): ?>
                            style="--featured-backdrop: url('<?= htmlspecialchars($featuredBackdropUrl, ENT_QUOTES, 'UTF-8') ?>');"
                        <?php endif; ?>
                        aria-label="Featured movie"
                    >
                        <div class="featured-movie__copy">
                            <p class="eyebrow">Tonight's pick</p>

                            <?php if ($featuredMovie): ?>
                                <h1 id="page-title"><?= htmlspecialchars($featuredMovie['title'], ENT_QUOTES, 'UTF-8') ?></h1>
                                <p><?= htmlspecialchars($featuredMovie['overview'], ENT_QUOTES, 'UTF-8') ?></p>

                                <div class="featured-movie__meta">
                                    <?php if ($featuredMovie['release_date']): ?>
                                        <span><?= htmlspecialchars(substr((string) $featuredMovie['release_date'], 0, 4), ENT_QUOTES, 'UTF-8') ?></span>
                                    <?php endif; ?>

                                    <?php if ($featuredMovie['vote_average']): ?>
                                        <span><?= htmlspecialchars(number_format((float) $featuredMovie['vote_average'], 1), ENT_QUOTES, 'UTF-8') ?> TMDb</span>
                                    <?php endif; ?>

                                    <?php foreach (array_slice($featuredMovie['genres'], 0, 3) as $genre): ?>
                                        <span><?= htmlspecialchars($genre['name'], ENT_QUOTES, 'UTF-8') ?></span>
                                    <?php endforeach; ?>
                                </div>

                                <button class="watchlist-button" type="button" data-add-watchlist data-movie-id="<?= (int) $featuredMovieId ?>">
                                    Add to Watchlist
                                </button>
                                <p class="watchlist-message" role="status" aria-live="polite" data-watchlist-message></p>
                            <?php else: ?>
                                <h1 id="page-title">Welcome back, <?= htmlspecialchars($currentUser['username'], ENT_QUOTES, 'UTF-8') ?>.</h1>
                                <p>TMDb did not return a featured movie. Check the API key and network connection, then reload the page.</p>
                                <?php if ($featuredError): ?>
                                    <p class="watchlist-message is-error"><?= htmlspecialchars($featuredError, ENT_QUOTES, 'UTF-8') ?></p>
                                <?php endif; ?>
                            <?php endif; ?>
                        </div>

                        <?php if ($featuredPosterUrl): ?>
                            <div class="featured-movie__poster" aria-hidden="true">
                                <img src="<?= htmlspecialchars($featuredPosterUrl, ENT_QUOTES, 'UTF-8') ?>" alt="">
                            </div>
                        <?php endif; ?>
                    </section>

                    <section class="genre-rails" aria-label="Movie genres">
                        <?php if ($genreRows !== []): ?>
                            <?php foreach ($genreRows as $row): ?>
                                <section class="genre-row" aria-labelledby="genre-<?= (int) $row['id'] ?>">
                                    <h2 id="genre-<?= (int) $row['id'] ?>"><?= htmlspecialchars($row['name'], ENT_QUOTES, 'UTF-8') ?></h2>

                                    <div class="movie-rail">
                                        <?php foreach ($row['movies'] as $movie): ?>
                                            <?php
                                                $posterUrl = $tmdb->imageUrl($movie['poster_path'] ?? null, 'w342');
                                                $releaseYear = !empty($movie['release_date'])
                                                    ? substr((string) $movie['release_date'], 0, 4)
                                                    : null;
                                            ?>
                                            <?php if ($posterUrl): ?>
                                                <a href="movie-detail.php?tmdb_id=<?= (int) $movie['id'] ?>" class="movie-card-link">
                                                    <article class="movie-card">
                                                        <img src="<?= htmlspecialchars($posterUrl, ENT_QUOTES, 'UTF-8') ?>" alt="<?= htmlspecialchars((string) $movie['title'], ENT_QUOTES, 'UTF-8') ?> poster" loading="lazy">
                                                        <div class="movie-card__body">
                                                            <h3><?= htmlspecialchars((string) $movie['title'], ENT_QUOTES, 'UTF-8') ?></h3>
                                                            <?php if ($releaseYear): ?>
                                                                <p><?= htmlspecialchars($releaseYear, ENT_QUOTES, 'UTF-8') ?></p>
                                                            <?php endif; ?>
                                                        </div>
                                                    </article>
                                                </a>
                                            <?php endif; ?>
                                        <?php endforeach; ?>
                                    </div>
                                </section>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <section class="genre-row genre-row--empty">
                                <h2>Browse by genre</h2>
                                <p>Movie rows could not be loaded from TMDb right now.</p>
                                <?php if ($genreRowsError): ?>
                                    <p class="watchlist-message is-error"><?= htmlspecialchars($genreRowsError, ENT_QUOTES, 'UTF-8') ?></p>
                                <?php endif; ?>
                            </section>
                        <?php endif; ?>
                    </section>
                <?php else: ?>
                    <div class="hero-copy">
                        <h1 id="page-title">Movies worth saving, ratings worth using.</h1>
                        <p>Build a personal watchlist, rate what you watch, and prepare for recommendations powered by your taste.</p>
                    </div>

                    <section class="auth-card" aria-label="Account access">
                        <div class="auth-tabs" role="tablist" aria-label="Authentication mode">
                            <button class="auth-tab is-active" type="button" role="tab" aria-selected="true" data-auth-tab="login">Sign In</button>
                            <button class="auth-tab" type="button" role="tab" aria-selected="false" data-auth-tab="register">Register</button>
                        </div>

                        <form class="auth-form is-active" data-auth-form="login" data-endpoint="api/login.php" novalidate>
                            <div class="field">
                                <label for="login-email">Email</label>
                                <input id="login-email" name="email" type="email" autocomplete="email" required>
                            </div>

                            <div class="field">
                                <label for="login-password">Password</label>
                                <input id="login-password" name="password" type="password" autocomplete="current-password" required>
                            </div>

                            <button class="submit-button" type="submit">Sign In</button>
                        </form>

                        <form class="auth-form" data-auth-form="register" data-endpoint="api/register.php" novalidate>
                            <div class="field">
                                <label for="register-username">Username</label>
                                <input id="register-username" name="username" type="text" autocomplete="username" required>
                            </div>

                            <div class="field">
                                <label for="register-email">Email</label>
                                <input id="register-email" name="email" type="email" autocomplete="email" required>
                            </div>

                            <div class="field">
                                <label for="register-password">Password</label>
                                <input id="register-password" name="password" type="password" autocomplete="new-password" minlength="8" required>
                            </div>

                            <button class="submit-button" type="submit">Create Account</button>
                        </form>

                        <p class="form-message" role="status" aria-live="polite" data-form-message></p>
                    </section>
                <?php endif; ?>
            </div>
        </section>
    </main>

    <script src="assets/js/auth.js"></script>
</body>
</html>
