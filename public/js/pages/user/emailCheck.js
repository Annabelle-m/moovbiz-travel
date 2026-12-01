// Live check: warns the admin when an e-mail is already linked to an account.
(function () {
    const input = document.getElementById('email');
    const feedback = document.getElementById('email-feedback');
    if (!input || !feedback || !input.dataset.checkUrl) return;

    const form = input.closest('form');
    const submit = form ? form.querySelector('[type="submit"]') : null;
    let timer;

    input.addEventListener('input', function () {
        clearTimeout(timer);
        timer = setTimeout(async function () {
            const value = input.value.trim();
            if (!value || !input.checkValidity()) return;
            try {
                const res = await fetch(input.dataset.checkUrl + '?email=' + encodeURIComponent(value), {
                    headers: { Accept: 'application/json' },
                });
                const data = await res.json();
                feedback.textContent = data.exists
                    ? 'Cette adresse e-mail est déjà associée à un compte.'
                    : 'Adresse disponible.';
                feedback.classList.toggle('mb-error', data.exists);
                feedback.classList.toggle('mb-hint', !data.exists);
                input.classList.toggle('is-invalid', data.exists);
                input.setAttribute('aria-invalid', data.exists ? 'true' : 'false');
                if (submit) submit.disabled = data.exists;
            } catch (e) { /* the server-side check remains authoritative */ }
        }, 350);
    });
})();
