const base = document.body.dataset.base;
const csrfToken = document.querySelector('meta[name="csrf-token"]').content;

function showMessage(element, message) {
    element.textContent = message;
    element.classList.remove('hidden');
}

document.querySelectorAll('[data-api-form]').forEach((form) => {
    form.addEventListener('submit', async (event) => {
        event.preventDefault();

        if (form.dataset.confirm && !window.confirm(form.dataset.confirm)) {
            return;
        }

        const error = form.querySelector('[data-form-error]');
        const success = form.querySelector('[data-form-success]');
        error.classList.add('hidden');
        success?.classList.add('hidden');

        try {
            const response = await fetch(form.action, {
                method: 'POST',
                headers: { 'Content-Type': 'application/json', Accept: 'application/json', 'X-CSRF-Token': csrfToken },
                body: JSON.stringify(Object.fromEntries(new FormData(form))),
            });
            const body = await response.json();

            if (!response.ok) {
                throw new Error(body.error ?? 'Une erreur est survenue.');
            }

            if (body.redirect) {
                window.location.href = `${base}${body.redirect}`;
                return;
            }

            showMessage(success, body.message);
            form.querySelectorAll('input[type="password"]').forEach((input) => {
                input.value = '';
            });
        } catch (exception) {
            showMessage(error, exception.message);
        }
    });
});

document.querySelectorAll('[data-auth-tab]').forEach((tab) => {
    tab.addEventListener('click', (event) => {
        event.preventDefault();
        document.querySelectorAll('[data-auth-tab]').forEach((other) => {
            other.setAttribute('aria-selected', String(other === tab));
        });
        document.querySelectorAll('[data-auth-panel]').forEach((panel) => {
            panel.hidden = panel.dataset.authPanel !== tab.dataset.authTab;
        });
        history.replaceState(null, '', tab.href);
    });
});

const revealObserver = new IntersectionObserver((entries) => {
    entries.filter((entry) => entry.isIntersecting).forEach(({ target }) => {
        target.classList.add('is-visible');
        revealObserver.unobserve(target);
    });
}, { threshold: 0.1 });

document.querySelectorAll('[data-reveal]').forEach((element) => revealObserver.observe(element));

document.querySelector('[data-theme-toggle]').addEventListener('click', () => {
    const theme = document.documentElement.dataset.theme === 'light' ? 'dark' : 'light';
    document.documentElement.dataset.theme = theme;
    localStorage.setItem('theme', theme);
});

document.querySelectorAll('[data-copy]').forEach((button) => {
    button.addEventListener('click', async () => {
        await navigator.clipboard.writeText(button.dataset.copy);
        button.querySelector('[data-copy-label]').textContent = 'Copié';
    });
});

const searchInput = document.querySelector('[data-search-input]');

if (searchInput) {
    searchInput.addEventListener('input', () => {
        const query = searchInput.value.trim().toLowerCase();

        document.querySelectorAll('[data-server-card]').forEach((card) => {
            card.classList.toggle('hidden', !card.dataset.search.includes(query));
        });
    });
}
