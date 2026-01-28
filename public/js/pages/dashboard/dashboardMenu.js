document.addEventListener('DOMContentLoaded', function () {

    const toggles = document.querySelectorAll('.submenu-toggle');

    toggles.forEach(function (toggle) {
        toggle.addEventListener('click', function (e) {
            e.preventDefault();

            const menuItem = toggle.closest('.menu-item');

            // Ouvre / ferme le menu
            menuItem.classList.toggle('open');
        });
    });

});
