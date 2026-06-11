<?php

declare(strict_types=1);

require __DIR__ . '/src/bootstrap.php';

use Repositories\UserRepository;
use Repositories\WatchlistRepository;
use Services\TmdbClient;

$config = require __DIR__ . '/config/config.php';
$currentUser = null;

if (isset($_SESSION['user_id'])) {
    $currentUser = (new UserRepository(Database::connection()))->findById((int) $_SESSION['user_id']);
}

if (!$currentUser) {
    header('Location: index.php');
    exit;
}

$tmdb = new TmdbClient($config['tmdb']);
$watchlist = (new WatchlistRepository(Database::connection()))->listForUser((int) $currentUser['id']);

function star_rating(?int $score): string
{
    if (!$score) {
        return '☆☆☆☆☆';
    }

    $filled = (int) round($score / 2);
    $filled = max(0, min(5, $filled));

    return str_repeat('★', $filled) . str_repeat('☆', 5 - $filled);
}

function status_label(string $status): string
{
    return ucwords(str_replace('_', ' ', $status));
}

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Your Watchlist</title>
    <link rel="stylesheet" href="assets/css/auth.css">
</head>
<body>
    <main class="auth-shell is-watchlist-page">
        <header class="site-header">
            <a class="brand" href="index.php" aria-label="Watchlist Manager home">
                <img src="assets/img/logo.png" alt="" class="brand__image">
                <span class="brand__fallback">WATCHLIST</span>
            </a>

            <nav class="header-nav" aria-label="Account navigation">
                <a class="header-link" href="index.php">Home</a>
                <form action="api/logout.php" method="post" data-logout-form>
                    <button class="header-action" type="submit">Sign Out</button>
                </form>
            </nav>
        </header>

        <section class="watchlist-page" aria-labelledby="watchlist-title">
            <div class="watchlist-page__heading">
                <p class="eyebrow">Saved movies</p>
                <h1 id="watchlist-title">Your Watchlist</h1>
            </div>

            <?php if ($watchlist === []): ?>
                <section class="watchlist-empty">
                    <h2>No movies added yet</h2>
                    <p>Add a movie from the home page and it will appear here.</p>
                    <a class="primary-link" href="index.php">Browse Movies</a>
                </section>
            <?php else: ?>
                <div class="watchlist-stack">
                    <?php foreach ($watchlist as $item): ?>
                        <?php
                            $posterUrl = $tmdb->imageUrl($item['poster_path'] ?? null, 'w342');
                            $score = isset($item['user_score']) ? (int) $item['user_score'] : null;
                            $releaseYear = !empty($item['release_date'])
                                ? substr((string) $item['release_date'], 0, 4)
                                : null;
                        ?>
                        <article class="watchlist-item" data-watchlist-item data-movie-id="<?= (int) $item['movie_id'] ?>">
                            <div class="watchlist-item__poster">
                                <?php if ($posterUrl): ?>
                                    <img src="<?= htmlspecialchars($posterUrl, ENT_QUOTES, 'UTF-8') ?>" alt="<?= htmlspecialchars((string) $item['title'], ENT_QUOTES, 'UTF-8') ?> poster">
                                <?php else: ?>
                                    <span>No Poster</span>
                                <?php endif; ?>
                            </div>

                            <div class="watchlist-item__main">
                                <h2><?= htmlspecialchars((string) $item['title'], ENT_QUOTES, 'UTF-8') ?></h2>
                                <div class="watchlist-item__meta">
                                    <?php if ($releaseYear): ?>
                                        <span><?= htmlspecialchars($releaseYear, ENT_QUOTES, 'UTF-8') ?></span>
                                    <?php endif; ?>
                                    <span><?= htmlspecialchars(status_label((string) $item['status']), ENT_QUOTES, 'UTF-8') ?></span>
                                </div>
                                <div class="rating-display" aria-label="Current rating">
                                    <span class="rating-stars" data-rating-stars><?= star_rating($score) ?></span>
                                    <span class="rating-score" data-rating-score><?= $score ? htmlspecialchars((string) $score, ENT_QUOTES, 'UTF-8') . '/10' : 'Not rated' ?></span>
                                </div>
                            </div>

                            <div class="watchlist-item__actions">
                                <button class="rate-button" type="button" data-rate-toggle>Rate</button>
                                <div class="rate-menu" data-rate-menu hidden>
                                    <?php for ($rating = 1; $rating <= 10; $rating++): ?>
                                        <button type="button" data-rate-value="<?= $rating ?>"><?= $rating ?></button>
                                    <?php endfor; ?>
                                </div>
                                <p class="rate-message" role="status" aria-live="polite" data-rate-message></p>
                            </div>
                        </article>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </section>
    </main>

    <script src="assets/js/auth.js"></script>
    <script src="assets/js/watchlist.js"></script>
</body>
</html>

