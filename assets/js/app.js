document.addEventListener('DOMContentLoaded', () => {
    const menuButton = document.querySelector('.menu-toggle');
    const navigation = document.querySelector('.site-nav');
    if (menuButton && navigation) {
        menuButton.addEventListener('click', () => {
            const expanded = menuButton.getAttribute('aria-expanded') === 'true';
            menuButton.setAttribute('aria-expanded', String(!expanded));
            navigation.classList.toggle('is-open', !expanded);
        });
    }

    document.querySelectorAll('form[data-confirm]').forEach((form) => {
        form.addEventListener('submit', (event) => {
            if (!window.confirm(form.dataset.confirm)) event.preventDefault();
        });
    });

    const sessionStatus = document.querySelector('select[name="status"]');
    const decisionReason = document.querySelector('textarea[name="decision_reason"]');
    if (sessionStatus && decisionReason) {
        const updateDecisionReasonRequirement = () => {
            decisionReason.required = sessionStatus.value === 'denied';
        };
        sessionStatus.addEventListener('change', updateDecisionReasonRequirement);
        updateDecisionReasonRequirement();
    }

    const search = document.querySelector('#counsellor-search');
    const results = document.querySelector('#search-results');
    if (search && results) {
        let timer;
        search.addEventListener('input', () => {
            window.clearTimeout(timer);
            const query = search.value.trim();
            if (query.length < 2) {
                results.replaceChildren();
                return;
            }
            timer = window.setTimeout(async () => {
                results.textContent = 'Searching…';
                try {
                    const apiUrl = document.body.dataset.apiUrl || 'api.php';
                    const response = await fetch(`${apiUrl}?action=counsellor-search&q=${encodeURIComponent(query)}`, {
                        headers: { Accept: 'application/json' },
                        credentials: 'same-origin',
                    });
                    if (!response.ok) throw new Error('Search is temporarily unavailable.');
                    const data = await response.json();
                    results.replaceChildren();
                    if (data.results.length === 0) {
                        results.textContent = 'No counsellors matched that search.';
                        return;
                    }
                    data.results.forEach((counsellor) => {
                        const item = document.createElement('a');
                        item.className = 'search-result';
                        item.href = 'index.php?page=counsellors';
                        const name = document.createElement('strong');
                        name.textContent = counsellor.full_name;
                        const specialty = document.createElement('span');
                        specialty.textContent = counsellor.specialization;
                        item.append(name, specialty);
                        results.append(item);
                    });
                } catch (error) {
                    results.textContent = error instanceof Error ? error.message : 'Search failed. Please try again.';
                }
            }, 250);
        });
    }
});
