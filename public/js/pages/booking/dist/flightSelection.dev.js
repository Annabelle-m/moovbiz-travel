"use strict";

console.log('dashboardMenu.js chargé');
document.addEventListener('DOMContentLoaded', function () {
  var submenuToggles = document.querySelectorAll('.submenu-toggle');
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