// Admin user form: shows the automatic-validation threshold only when
// "validation on every booking" is off, and blocks threshold > trip cap.
(function () {
    const toggle = document.getElementById('requiresValidation');
    const row = document.getElementById('auto-validation-row');
    const cap = document.getElementById('tripCap');
    const threshold = document.getElementById('autoValidationThreshold');
    const error = document.getElementById('threshold-error');
    const hint = document.getElementById('threshold-hint');
    const save = document.getElementById('save-profile');
    if (!toggle || !row || !cap || !threshold) return;

    function refresh() {
        row.hidden = toggle.checked;
        const c = parseInt(cap.value, 10);
        const t = parseInt(threshold.value, 10);
        const bad = !toggle.checked && !isNaN(c) && !isNaN(t) && t > c;
        if (error) error.hidden = !bad;
        if (hint) hint.hidden = bad;
        threshold.classList.toggle('is-invalid', bad);
        threshold.setAttribute('aria-invalid', bad ? 'true' : 'false');
        if (save) save.disabled = bad;
    }

    [toggle, cap, threshold].forEach(function (el) {
        el.addEventListener('input', refresh);
        el.addEventListener('change', refresh);
    });
    refresh();
})();
