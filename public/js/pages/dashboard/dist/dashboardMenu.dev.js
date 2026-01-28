"use strict";

document.addEventListener('DOMContentLoaded', function () {
  var toggles = document.querySelectorAll('.submenu-toggle');
  toggles.forEach(function (toggle) {
    toggle.addEventListener('click', function (e) {
      e.preventDefault();
      var menuItem = toggle.closest('.menu-item'); // Ouvre / ferme le menu

      menuItem.classList.toggle('open');
    });
  });
});