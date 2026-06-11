(function () {
    const items = document.querySelectorAll('[data-watchlist-item]');

    function starsForScore(score) {
        const filled = Math.max(0, Math.min(5, Math.round(score / 2)));
        return '★'.repeat(filled) + '☆'.repeat(5 - filled);
    }

    items.forEach((item) => {
        const toggle = item.querySelector('[data-rate-toggle]');
        const menu = item.querySelector('[data-rate-menu]');
        const message = item.querySelector('[data-rate-message]');
        const stars = item.querySelector('[data-rating-stars]');
        const scoreLabel = item.querySelector('[data-rating-score]');
        const movieId = Number(item.dataset.movieId);

        if (!toggle || !menu || !movieId) {
            return;
        }

        toggle.addEventListener('click', () => {
            menu.hidden = !menu.hidden;
        });

        menu.querySelectorAll('[data-rate-value]').forEach((button) => {
            button.addEventListener('click', async () => {
                const score = Number(button.dataset.rateValue);

                if (!score) {
                    return;
                }

                toggle.disabled = true;
                message.textContent = 'Saving...';
                message.classList.remove('is-error', 'is-success');

                try {
                    const response = await fetch('api/ratings.php', {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                            'Accept': 'application/json',
                        },
                        body: JSON.stringify({
                            movie_id: movieId,
                            score: score,
                        }),
                    });
                    const data = await response.json();

                    if (!response.ok) {
                        throw new Error(data.error || 'Could not save rating.');
                    }

                    stars.textContent = starsForScore(score);
                    scoreLabel.textContent = `${score}/10`;
                    message.textContent = 'Rating saved.';
                    message.classList.add('is-success');
                    menu.hidden = true;
                } catch (error) {
                    message.textContent = error.message;
                    message.classList.add('is-error');
                } finally {
                    toggle.disabled = false;
                }
            });
        });
    });
})();

