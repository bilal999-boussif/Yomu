/**
 * Font Awesome star rating — no radios. Hidden input[name="rating"] stores 1–5.
 */
function clampRating(raw) {
    const n = parseInt(String(raw ?? ''), 10);

    return !Number.isNaN(n) && n >= 1 && n <= 5 ? n : 0;
}

function setStarButton(btn, lit) {
    const icon = btn.querySelector('.star-rating__icon');

    if (!icon) {
        return;
    }

    icon.classList.toggle('fa-solid', lit);
    icon.classList.toggle('fa-regular', !lit);
    btn.classList.toggle('is-lit', lit);
    btn.setAttribute('aria-pressed', lit ? 'true' : 'false');
}

export function initFeedbackRating() {
    document.querySelectorAll('[data-star-rating]:not([data-star-rating-ready])').forEach((group) => {
        const hidden =
            group.querySelector('input[type="hidden"][name="rating"]') ??
            document.getElementById('feedback-rating-value');

        const stars = [...group.querySelectorAll('.star-rating__btn[data-star-value]')].sort(
            (a, b) => parseInt(a.dataset.starValue, 10) - parseInt(b.dataset.starValue, 10)
        );
        const display = group.querySelector('[data-rating-display]');
        const hint = group.closest('.star-rating-field')?.querySelector('[data-rating-hint]');

        if (!hidden || stars.length === 0) {
            return;
        }

        group.dataset.starRatingReady = '1';

        let selected = clampRating(hidden.value || group.dataset.initialRating || 0);

        const updateDisplay = (value) => {
            if (display) {
                display.textContent = value > 0 ? `(${value}/5)` : '';
                display.classList.toggle('star-rating__score--empty', value === 0);
            }

            if (hint) {
                hint.textContent =
                    value > 0
                        ? `${value} star${value > 1 ? 's' : ''} selected`
                        : 'Click a star to rate (optional)';
            }
        };

        const paint = (value) => {
            stars.forEach((btn) => {
                const starNum = parseInt(btn.dataset.starValue, 10);
                setStarButton(btn, value > 0 && starNum <= value);
            });
            updateDisplay(value);
        };

        const commit = (value) => {
            selected = clampRating(value);
            hidden.value = selected > 0 ? String(selected) : '';
            paint(selected);
        };

        stars.forEach((btn) => {
            const starNum = parseInt(btn.dataset.starValue, 10);

            btn.addEventListener('click', (event) => {
                event.preventDefault();
                commit(starNum);
            });

            btn.addEventListener('mouseenter', () => {
                paint(starNum);
            });

            btn.addEventListener('focus', () => {
                paint(starNum);
            });
        });

        group.addEventListener('mouseleave', () => {
            paint(selected);
        });

        group.addEventListener('focusout', (event) => {
            if (!group.contains(event.relatedTarget)) {
                paint(selected);
            }
        });

        commit(selected);
    });
}
