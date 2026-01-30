"use strict";

document.addEventListener('DOMContentLoaded', function () {
  document.querySelectorAll('.submenu-toggle').forEach(function (toggle) {
    toggle.addEventListener('click', function (e) {
      e.preventDefault();
      e.stopPropagation();
      var menuItem = toggle.closest('.menu-item');
      menuItem.classList.toggle('open');
    });
  });
});