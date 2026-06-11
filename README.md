# Movie Watchlist Manager

PHP/MySQL scaffold for a movie watchlist manager with user accounts, local movie caching, watchlists, ratings, and Pearson-correlation recommendation scaffolding.

## Setup

1. Import `database/schema.sql` into MySQL.
2. Update `config/config.php` with your database credentials.
3. Start Apache and MySQL in XAMPP.
4. Visit `http://localhost/project/watchlist_manager/index.php`.

## API

All endpoints return JSON. Send JSON with the `Content-Type: application/json` header.

### Register

`POST /api/register.php`

```json
{
  "username": "demo",
  "email": "demo@example.com",
  "password": "password123"
}
```

### Login

`POST /api/login.php`

```json
{
  "email": "demo@example.com",
  "password": "password123"
}
```

### Cache a TMDb movie locally

`POST /api/movies.php`

```json
{
  "tmdb_id": 550,
  "title": "Fight Club",
  "poster_path": "/pB8BM7pdSp6B6Ih7QZ4DrQ3PmJK.jpg",
  "overview": "A ticking-time-bomb insomniac crosses paths with a soap maker.",
  "release_date": "1999-10-15",
  "vote_average": 8.4,
  "genres": [
    { "tmdb_genre_id": 18, "name": "Drama" }
  ]
}
```

### Add to watchlist

`POST /api/watchlist.php`

```json
{
  "movie_id": 1,
  "status": "plan_to_watch"
}
```

Supported statuses are `plan_to_watch`, `watching`, `watched`, and `dropped`.

### Rate a movie

`POST /api/ratings.php`

```json
{
  "movie_id": 1,
  "score": 8
}
```

Scores must be from 1 to 10.

### Get recommendations

`GET /api/recommendations.php?limit=10`

The current recommender uses user-based collaborative filtering. It calculates Pearson correlation between users with at least two commonly rated movies, then predicts unrated movie scores from positively similar users.

