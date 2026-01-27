document.addEventListener('DOMContentLoaded', () => {

    // 1️⃣ Déclarations TOUJOURS en haut
    const sidebarToggle = document.querySelector('.sidebar-toggle');
    const submenuToggles = document.querySelectorAll('.submenu-toggle');

    // 2️⃣ Ensuite seulement les events
    submenuToggles.forEach(toggle => {
        toggle.addEventListener('click', (e) => {
            e.preventDefault();
            e.stopPropagation();

            const menuItem = toggle.closest('.menu-item');
            if (!menuItem) return;

            menuItem.classList.toggle('open');
        });
    });

});





