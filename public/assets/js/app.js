const base = document.body.dataset.base;

async function post(path, data) {
    const response = await fetch(`${base}/api${path}`, {
        method: 'POST',
        headers: { 'Content-Type': 'application/json', Accept: 'application/json' },
        body: JSON.stringify(data),
    });
    const body = await response.json();

    if (!response.ok) {
        throw new Error(body.error ?? 'Une erreur est survenue.');
    }

    return body;
}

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
            const body = await post(form.dataset.apiForm, Object.fromEntries(new FormData(form)));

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
    tab.addEventListener('click', () => {
        document.querySelectorAll('[data-auth-tab]').forEach((other) => {
            other.setAttribute('aria-selected', String(other === tab));
        });
        document.querySelectorAll('[data-auth-panel]').forEach((panel) => {
            panel.hidden = panel.dataset.authPanel !== tab.dataset.authTab;
        });
        history.replaceState(null, '', `${base}/${tab.dataset.authTab}`);
    });
});

const revealObserver = new IntersectionObserver((entries) => {
    entries.filter((entry) => entry.isIntersecting).forEach(({ target }) => {
        target.classList.add('is-visible');
        revealObserver.unobserve(target);
    });
}, { threshold: 0.1 });

document.querySelectorAll('[data-reveal]').forEach((element) => revealObserver.observe(element));

document.querySelectorAll('[data-resend]').forEach((button) => {
    button.addEventListener('click', async () => {
        const message = document.querySelector('[data-resend-message]');

        try {
            const body = await post('/auth/resend', {});
            message.classList.replace('text-danger', 'text-ok');
            showMessage(message, body.message);
        } catch (exception) {
            message.classList.replace('text-ok', 'text-danger');
            showMessage(message, exception.message);
        }
    });
});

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

document.querySelectorAll('[data-logout]').forEach((button) => {
    button.addEventListener('click', async () => {
        await post('/auth/logout', {});
        window.location.href = `${base}/`;
    });
});

document.querySelectorAll('[data-rent]').forEach((button) => {
    button.addEventListener('click', async () => {
        const error = document.querySelector('[data-form-error]');

        try {
            await post('/rentals', {
                server_id: Number(button.dataset.rent),
                months: Number(document.querySelector('#months').value),
            });
            window.location.href = `${base}/rentals`;
        } catch (exception) {
            showMessage(error, exception.message);
        }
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
