(function () {
    const tabs = document.querySelectorAll('[data-auth-tab]');
    const forms = document.querySelectorAll('[data-auth-form]');
    const message = document.querySelector('[data-form-message]');
    const logoutForm = document.querySelector('[data-logout-form]');
    const watchlistButton = document.querySelector('[data-add-watchlist]');
    const watchlistMessage = document.querySelector('[data-watchlist-message]');

    function setMessage(text, type) {
        if (!message) {
            return;
        }

        message.textContent = text;
        message.classList.toggle('is-error', type === 'error');
        message.classList.toggle('is-success', type === 'success');
    }

    tabs.forEach((tab) => {
        tab.addEventListener('click', () => {
            const target = tab.dataset.authTab;

            tabs.forEach((item) => {
                const isActive = item === tab;
                item.classList.toggle('is-active', isActive);
                item.setAttribute('aria-selected', String(isActive));
            });

            forms.forEach((form) => {
                form.classList.toggle('is-active', form.dataset.authForm === target);
            });

            setMessage('', '');
        });
    });

    forms.forEach((form) => {
        form.addEventListener('submit', async (event) => {
            event.preventDefault();

            if (!form.reportValidity()) {
                return;
            }

            const button = form.querySelector('button[type="submit"]');
            const formData = new FormData(form);
            const payload = Object.fromEntries(formData.entries());

            button.disabled = true;
            setMessage('Working...', '');

            try {
                const response = await fetch(form.dataset.endpoint, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                    },
                    body: JSON.stringify(payload),
                });
                const data = await response.json();

                if (!response.ok) {
                    throw new Error(data.error || 'The request failed.');
                }

                setMessage(data.message || 'Success.', 'success');
                window.location.reload();
            } catch (error) {
                setMessage(error.message, 'error');
            } finally {
                button.disabled = false;
            }
        });
    });

    if (logoutForm) {
        logoutForm.addEventListener('submit', async (event) => {
            event.preventDefault();

            await fetch(logoutForm.action, {
                method: 'POST',
                headers: {
                    'Accept': 'application/json',
                },
            });
            window.location.reload();
        });
    }

    if (watchlistButton) {
        watchlistButton.addEventListener('click', async () => {
            const movieId = Number(watchlistButton.dataset.movieId);

            if (!movieId) {
                return;
            }

            watchlistButton.disabled = true;
            if (watchlistMessage) {
                watchlistMessage.textContent = 'Adding...';
                watchlistMessage.classList.remove('is-error', 'is-success');
            }

            try {
                const response = await fetch('api/watchlist.php', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                    },
                    body: JSON.stringify({
                        movie_id: movieId,
                        status: 'plan_to_watch',
                    }),
                });
                const data = await response.json();

                if (!response.ok) {
                    throw new Error(data.error || 'Could not add this movie.');
                }

                if (watchlistMessage) {
                    watchlistMessage.textContent = 'Added to your watchlist.';
                    watchlistMessage.classList.add('is-success');
                }
                watchlistButton.textContent = 'In Watchlist';
            } catch (error) {
                if (watchlistMessage) {
                    watchlistMessage.textContent = error.message;
                    watchlistMessage.classList.add('is-error');
                }
                watchlistButton.disabled = false;
            }
        });
    }

    // Search functionality
    const searchInput = document.querySelector('#search-input');
    const searchResults = document.querySelector('#search-results');
    let searchTimeout;

    if (searchInput) {
        searchInput.addEventListener('input', () => {
            clearTimeout(searchTimeout);
            const query = searchInput.value.trim();

            if (query.length < 2) {
                searchResults.innerHTML = '';
                return;
            }

            searchTimeout = setTimeout(async () => {
                try {
                    const response = await fetch('api/search.php?q=' + encodeURIComponent(query));
                    const data = await response.json();

                    if (!response.ok) {
                        throw new Error(data.error || 'Search failed');
                    }

                    const results = data.results || [];
                    searchResults.innerHTML = '';

                    if (results.length === 0) {
                        searchResults.innerHTML = '<div style="padding: 12px; color: var(--muted); font-size: 14px;">No results found</div>';
                        return;
                    }

                    results.forEach((movie) => {
                        const year = movie.release_date ? movie.release_date.substring(0, 4) : '';
                        const resultItem = document.createElement('div');
                        resultItem.className = 'search-result-item';
                        resultItem.innerHTML = `
                            <a href="movie-detail.php?tmdb_id=${movie.id}" style="display: flex; gap: 12px; width: 100%; text-decoration: none; color: inherit;">
                                <div class="search-result-poster">
                                    ${movie.poster_url ? `<img src="${movie.poster_url}" alt="">` : '<span style="display: flex; align-items: center; justify-content: center; width: 100%; height: 100%; color: var(--muted); font-size: 12px;">No Image</span>'}
                                </div>
                                <div class="search-result-info">
                                    <h4 class="search-result-title">${movie.title}</h4>
                                    ${year ? `<p class="search-result-year">${year}</p>` : ''}
                                </div>
                            </a>
                        `;
                        searchResults.appendChild(resultItem);
                    });
                } catch (error) {
                    searchResults.innerHTML = `<div style="padding: 12px; color: var(--danger); font-size: 14px;">${error.message}</div>`;
                }
            }, 300);
        });

        // Close search results when clicking outside
        document.addEventListener('click', (event) => {
            if (!searchInput.contains(event.target) && !searchResults.contains(event.target)) {
                searchResults.innerHTML = '';
            }
        });
    }
})();
