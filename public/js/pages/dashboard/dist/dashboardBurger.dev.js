"use strict";

document.addEventListener('DOMContentLoaded', function () {
  var sidebar = document.getElementById('sidebar');
  var openBtn = document.getElementById('sidebarOpen');
  var closeBtn = document.getElementById('sidebarClose');

  if (openBtn) {
    openBtn.addEventListener('click', function () {
      sidebar.classList.add('open');
      document.body.classList.add('sidebar-open');
    });
  }

  if (closeBtn) {
    closeBtn.addEventListener('click', function () {
      sidebar.classList.remove('open');
      document.body.classList.remove('sidebar-open');
    });
  }
});