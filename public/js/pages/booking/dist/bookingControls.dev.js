"use strict";

function _toConsumableArray(arr) { return _arrayWithoutHoles(arr) || _iterableToArray(arr) || _nonIterableSpread(); }

function _nonIterableSpread() { throw new TypeError("Invalid attempt to spread non-iterable instance"); }

function _iterableToArray(iter) { if (Symbol.iterator in Object(iter) || Object.prototype.toString.call(iter) === "[object Arguments]") return Array.from(iter); }

function _arrayWithoutHoles(arr) { if (Array.isArray(arr)) { for (var i = 0, arr2 = new Array(arr.length); i < arr.length; i++) { arr2[i] = arr[i]; } return arr2; } }

document.addEventListener('DOMContentLoaded', function () {
  /* ==================================================
     CONFIG
  ================================================== */
  var ROWS_PER_PAGE = 5;
  var STATUS_ORDER = ['approved', 'pending', 'cancelled', 'rejected'];
  /* ==================================================
     ELEMENTS DOM
  ================================================== */

  var upcomingContainer = document.getElementById('upcoming-reservations');
  var pastContainer = document.getElementById('past-reservations');
  var cards = upcomingContainer ? Array.from(upcomingContainer.querySelectorAll('.reservation-card')) : [];
  var sortSelect = document.getElementById('sortSelect');
  var prevBtn = document.querySelector('.prev-page');
  var nextBtn = document.querySelector('.next-page');
  var pageInfo = document.querySelector('.page-info');
  var upcomingBtn = document.getElementById('upcoming-btn');
  var pastBtn = document.getElementById('past-btn');
  var toggleContainer = document.querySelector('.toggle-container');
  if (!upcomingContainer) return;
  /* ==================================================
     MESSAGE "AUCUNE RÉSERVATION"
  ================================================== */

  var emptyMessage = document.createElement('p');
  emptyMessage.className = 'no-bookings';
  emptyMessage.textContent = 'Aucune réservation pour le moment.';
  emptyMessage.style.display = 'none';
  upcomingContainer.appendChild(emptyMessage);
  /* ==================================================
     STATE
  ================================================== */

  var orderedCards = _toConsumableArray(cards);

  var currentPage = 1;
  /* ==================================================
     UTILS
  ================================================== */

  function reorderDOM(list) {
    list.forEach(function (card) {
      return upcomingContainer.appendChild(card);
    });
  }

  function totalPages() {
    return Math.max(1, Math.ceil(orderedCards.length / ROWS_PER_PAGE));
  }

  function render() {
    cards.forEach(function (card) {
      return card.style.display = 'none';
    });
    orderedCards.forEach(function (card, index) {
      if (index >= (currentPage - 1) * ROWS_PER_PAGE && index < currentPage * ROWS_PER_PAGE) {
        card.style.display = '';
      }
    }); // 🔹 MESSAGE VIDE

    emptyMessage.style.display = orderedCards.length === 0 ? 'block' : 'none';
    pageInfo.textContent = "Page ".concat(currentPage, " / ").concat(totalPages());
    prevBtn.disabled = currentPage === 1;
    nextBtn.disabled = currentPage === totalPages();
  }
  /* ==================================================
     TRI / FILTRES
  ================================================== */


  function applyFilter(value) {
    // PAR DÉFAUT : date de création (ordre backend)
    if (!value) {
      orderedCards = _toConsumableArray(cards);
    } // TRI PAR DATE DE DÉPART
    else if (value === 'departure') {
        orderedCards = _toConsumableArray(cards).sort(function (a, b) {
          return a.dataset.departure.localeCompare(b.dataset.departure);
        });
      } // TRI PAR STATUT (REGROUPEMENT STRICT)
      else if (value === 'status') {
          var groups = {
            approved: [],
            pending: [],
            cancelled: [],
            rejected: []
          };
          cards.forEach(function (card) {
            var status = card.dataset.status;

            if (groups[status]) {
              groups[status].push(card);
            }
          });
          Object.values(groups).forEach(function (group) {
            group.sort(function (a, b) {
              return a.dataset.departure.localeCompare(b.dataset.departure);
            });
          });
          orderedCards = [].concat(_toConsumableArray(groups.approved), _toConsumableArray(groups.pending), _toConsumableArray(groups.cancelled), _toConsumableArray(groups.rejected));
        } // FILTRE PAR STATUT UNIQUE
        else if (STATUS_ORDER.includes(value)) {
            orderedCards = cards.filter(function (card) {
              return card.dataset.status === value;
            }).sort(function (a, b) {
              return a.dataset.departure.localeCompare(b.dataset.departure);
            });
          }

    reorderDOM(orderedCards);
    currentPage = 1;
    render();
  }
  /* ==================================================
     PAGINATION
  ================================================== */


  prevBtn.addEventListener('click', function () {
    if (currentPage > 1) {
      currentPage--;
      render();
    }
  });
  nextBtn.addEventListener('click', function () {
    if (currentPage < totalPages()) {
      currentPage++;
      render();
    }
  });
  /* ==================================================
     TRI SELECT
  ================================================== */

  sortSelect.addEventListener('change', function (e) {
    applyFilter(e.target.value);
  });
  /* ==================================================
     TOGGLE GOOGLE (À VENIR / PASSÉES)
     ⚠️ INCHANGÉ (fonctionne déjà)
  ================================================== */

  function showUpcoming() {
    upcomingBtn.classList.add('active');
    pastBtn.classList.remove('active');
    toggleContainer.classList.remove('past-active');
    upcomingContainer.style.display = 'block';
    if (pastContainer) pastContainer.style.display = 'none';
  }

  function showPast() {
    pastBtn.classList.add('active');
    upcomingBtn.classList.remove('active');
    toggleContainer.classList.add('past-active');
    if (pastContainer) pastContainer.style.display = 'block';
    upcomingContainer.style.display = 'none';
  }

  upcomingBtn.addEventListener('click', showUpcoming);
  pastBtn.addEventListener('click', showPast);
  /* ==================================================
     INIT
  ================================================== */

  showUpcoming();
  reorderDOM(cards);
  render();
});