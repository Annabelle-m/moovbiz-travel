"use strict";

function _toConsumableArray(arr) { return _arrayWithoutHoles(arr) || _iterableToArray(arr) || _nonIterableSpread(); }

function _nonIterableSpread() { throw new TypeError("Invalid attempt to spread non-iterable instance"); }

function _iterableToArray(iter) { if (Symbol.iterator in Object(iter) || Object.prototype.toString.call(iter) === "[object Arguments]") return Array.from(iter); }

function _arrayWithoutHoles(arr) { if (Array.isArray(arr)) { for (var i = 0, arr2 = new Array(arr.length); i < arr.length; i++) { arr2[i] = arr[i]; } return arr2; } }

// bookingControls.js
document.addEventListener('DOMContentLoaded', function () {
  var STATUS_ORDER = ['approved', 'pending', 'cancelled', 'rejected'];
  var ROWS_PER_PAGE = 5;
  var sortSelect = document.getElementById('sortSelect'); // ====== TOGGLE ======

  var upcomingBtn = document.getElementById('upcoming-btn');
  var pastBtn = document.getElementById('past-btn');
  var upcomingContainer = document.getElementById('upcoming-reservations');
  var pastContainer = document.getElementById('past-reservations');

  function showSection(section) {
    if (section === 'upcoming') {
      upcomingContainer.style.display = 'block';
      pastContainer.style.display = 'none';
      upcomingBtn.classList.add('active');
      pastBtn.classList.remove('active');
    } else {
      upcomingContainer.style.display = 'none';
      pastContainer.style.display = 'block';
      upcomingBtn.classList.remove('active');
      pastBtn.classList.add('active');
    } // Déclenche le tri sur la section visible


    var event = new Event('change');
    sortSelect.dispatchEvent(event);
  }

  upcomingBtn.addEventListener('click', function () {
    return showSection('upcoming');
  });
  pastBtn.addEventListener('click', function () {
    return showSection('past');
  }); // ====== INIT SECTION ======

  function initSection(container) {
    var prevBtn = container.querySelector('.prev-page');
    var nextBtn = container.querySelector('.next-page');
    var pageInfo = container.querySelector('.page-info');
    var cards = Array.from(container.querySelectorAll('.reservation-card'));
    var currentPage = 1;

    var filteredCards = _toConsumableArray(cards);

    function totalPages() {
      return Math.max(1, Math.ceil(filteredCards.length / ROWS_PER_PAGE));
    }

    function renderPage() {
      // Affiche seulement les cartes de la page
      filteredCards.forEach(function (card, index) {
        card.style.display = index >= (currentPage - 1) * ROWS_PER_PAGE && index < currentPage * ROWS_PER_PAGE ? 'flex' : 'none';
      }); // Masque toutes les cartes non filtrées

      cards.forEach(function (card) {
        if (!filteredCards.includes(card)) {
          card.style.display = 'none';
        }
      });
      pageInfo.textContent = "Page ".concat(currentPage, " / ").concat(totalPages());
      prevBtn.disabled = currentPage === 1;
      nextBtn.disabled = currentPage === totalPages();
    }

    function applySort(value) {
      var base = _toConsumableArray(cards);

      switch (value) {
        case 'departure':
          filteredCards = base.sort(function (a, b) {
            return a.dataset.departure.localeCompare(b.dataset.departure);
          });
          break;

        case 'status':
          filteredCards = base.sort(function (a, b) {
            var diff = STATUS_ORDER.indexOf(a.dataset.status) - STATUS_ORDER.indexOf(b.dataset.status);
            if (diff !== 0) return diff;
            return a.dataset.departure.localeCompare(b.dataset.departure);
          });
          break;

        case 'approved':
        case 'pending':
        case 'cancelled':
        case 'rejected':
          filteredCards = base.filter(function (card) {
            return card.dataset.status === value;
          }).sort(function (a, b) {
            return a.dataset.departure.localeCompare(b.dataset.departure);
          });
          break;

        default:
          filteredCards = base;
      }

      currentPage = 1;
      renderPage();
    }

    prevBtn.addEventListener('click', function () {
      if (currentPage > 1) {
        currentPage--;
        renderPage();
      }
    });
    nextBtn.addEventListener('click', function () {
      if (currentPage < totalPages()) {
        currentPage++;
        renderPage();
      }
    });
    return applySort;
  } // ====== INITIALISATION DES DEUX SECTIONS ======


  var applyUpcomingSort = initSection(upcomingContainer);
  var applyPastSort = initSection(pastContainer); // ====== TRI GLOBAL ======

  sortSelect.addEventListener('change', function (e) {
    var value = e.target.value;

    if (upcomingContainer.style.display !== 'none') {
      applyUpcomingSort(value);
    } else {
      applyPastSort(value);
    }
  }); // ====== INITIALISATION ======

  showSection('upcoming'); // Affiche à venir par défaut

  sortSelect.value = 'departure'; // Tri par défaut sur départ

  sortSelect.dispatchEvent(new Event('change'));
});