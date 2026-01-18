"use strict";

document.addEventListener('DOMContentLoaded', function () {
  var upcomingBtn = document.getElementById('upcoming-btn');
  var pastBtn = document.getElementById('past-btn');
  var upcomingContainer = document.getElementById('upcoming-reservations');
  var pastContainer = document.getElementById('past-reservations');
  var toggleContainer = document.querySelector('.toggle-container');

  function switchToUpcoming() {
    upcomingBtn.classList.add('active');
    pastBtn.classList.remove('active');
    upcomingContainer.style.display = 'block';
    pastContainer.style.display = 'none';
    toggleContainer.classList.remove('past-active');
  }

  function switchToPast() {
    pastBtn.classList.add('active');
    upcomingBtn.classList.remove('active');
    pastContainer.style.display = 'block';
    upcomingContainer.style.display = 'none';
    toggleContainer.classList.add('past-active');
  }

  upcomingBtn.addEventListener('click', switchToUpcoming);
  pastBtn.addEventListener('click', switchToPast);
});