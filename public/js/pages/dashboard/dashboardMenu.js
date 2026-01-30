document.addEventListener('DOMContentLoaded', () => {
    document.querySelectorAll('.submenu-toggle').forEach(toggle => {
        toggle.addEventListener('click', (e) => {
            e.preventDefault();
            e.stopPropagation();

            const menuItem = toggle.closest('.menu-item');
            menuItem.classList.toggle('open');
        });
    });
});
