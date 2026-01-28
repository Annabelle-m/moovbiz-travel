document.addEventListener('DOMContentLoaded', () => {
    const input = document.getElementById('userSearch');
    const rows = document.querySelectorAll('#userTable tr');

    if (!input) return;

    input.addEventListener('keyup', () => {
        const value = input.value.toLowerCase();

        rows.forEach(row => {
            const name = row.children[0].textContent.toLowerCase();
            row.style.display = name.includes(value) ? '' : 'none';
        });
    });
});
