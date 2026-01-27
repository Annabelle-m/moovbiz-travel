"use strict";

document.addEventListener('DOMContentLoaded', function () {
  // 1️⃣ Déclarations TOUJOURS en haut
  var sidebarToggle = document.querySelector('.sidebar-toggle');
  var submenuToggles = document.querySelectorAll('.submenu-toggle'); // 2️⃣ Ensuite seulement les events

  submenuToggles.forEach(function (toggle) {
    toggle.addEventListener('click', function (e) {
      e.preventDefault();
      e.stopPropagation();
      var menuItem = toggle.closest('.menu-item');
      if (!menuItem) return;
      menuItem.classList.toggle('open');
    });
  });
});