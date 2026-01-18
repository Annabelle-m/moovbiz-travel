document.querySelectorAll('.submenu-toggle').forEach(toggle => {
    toggle.addEventListener('click', e => {
        const menuItem = toggle.closest('.menu-item');
        const submenu = menuItem.querySelector('.submenu');

        if (submenu) {
            menuItem.classList.toggle('open');
        }
    });
});
