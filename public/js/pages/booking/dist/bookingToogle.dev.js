"use strict";

document.addEventListener('DOMContentLoaded', function () {
  var upcomingBtn = document.getElementById('upcoming-btn');
  var pastBtn = document.getElementById('past-btn');
  var upcomingContainer = document.getElementById('upcoming-reservations');
  var pastContainer = document.getElementById('past-reservations');
  var toggleContainer = document.querySelector('.toggle-container'); // Récupérer les icônes

  var upcomingIcon = upcomingBtn.querySelector('img');
  var pastIcon = pastBtn.querySelector('img'); // Définir les sources des icônes

  var upcomingSrcDefault = upcomingBtn.dataset.srcDefault;
  var upcomingSrcActive = upcomingBtn.dataset.srcActive;
  var pastSrcDefault = pastBtn.dataset.srcDefault;
  var pastSrcActive = pastBtn.dataset.srcActive;

  function switchToUpcoming() {
    upcomingBtn.classList.add('active');
    pastBtn.classList.remove('active');
    upcomingContainer.style.display = 'block';
    pastContainer.style.display = 'none';
    toggleContainer.classList.remove('past-active'); // 🔹 changer les icônes

    upcomingIcon.src = upcomingSrcActive;
    pastIcon.src = pastSrcDefault;
  }

  function switchToPast() {
    pastBtn.classList.add('active');
    upcomingBtn.classList.remove('active');
    pastContainer.style.display = 'block';
    upcomingContainer.style.display = 'none';
    toggleContainer.classList.add('past-active'); // 🔹 changer les icônes

    pastIcon.src = pastSrcActive;
    upcomingIcon.src = upcomingSrcDefault;
  }

  upcomingBtn.addEventListener('click', switchToUpcoming);
  pastBtn.addEventListener('click', switchToPast); // 🔹 initialisation des icônes au chargement

  switchToUpcoming(); // ou switchToPast() selon la section par défaut
});