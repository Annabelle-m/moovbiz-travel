"use strict";

document.addEventListener('DOMContentLoaded', function () {
  /* ============================== */

  /*      TOGGLE DES SOUS-MENUS     */

  /* ============================== */
  document.querySelectorAll('.submenu-toggle').forEach(function (toggle) {
    toggle.addEventListener('click', function (e) {
      e.preventDefault();
      var menuItem = toggle.closest('.menu-item');
      if (!menuItem) return;
      menuItem.classList.toggle('open'); // Changement icône flèche

      sidebarToggle.textContent = body.classList.contains('sidebar-open') ? '◀' : '▶';
    });
  });
  /* ============================== */

  /*   TOGGLE DES SIDEBAR MOBILE    */

  /* ============================== */

  var sidebarToggle = document.getElementById('sidebarToggle');
  var body = document.body;

  if (sidebarToggle) {
    sidebarToggle.addEventListener('click', function () {
      body.classList.toggle('sidebar-open'); // Changement icône flèche

      sidebarToggle.textContent = body.classList.contains('sidebar-open') ? '◀' : '▶';
    });
  }
});