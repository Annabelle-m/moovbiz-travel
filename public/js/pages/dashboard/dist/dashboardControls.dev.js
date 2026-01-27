"use strict";

function _toConsumableArray(arr) { return _arrayWithoutHoles(arr) || _iterableToArray(arr) || _nonIterableSpread(); }

function _nonIterableSpread() { throw new TypeError("Invalid attempt to spread non-iterable instance"); }

function _iterableToArray(iter) { if (Symbol.iterator in Object(iter) || Object.prototype.toString.call(iter) === "[object Arguments]") return Array.from(iter); }

function _arrayWithoutHoles(arr) { if (Array.isArray(arr)) { for (var i = 0, arr2 = new Array(arr.length); i < arr.length; i++) { arr2[i] = arr[i]; } return arr2; } }

document.addEventListener('DOMContentLoaded', function () {
  var ITEMS_PER_PAGE = 5;
  var grid = document.getElementById('bookings-grid');
  var cards = Array.from(grid.querySelectorAll('.booking-card'));
  var prevBtn = document.querySelector('.prev-page');
  var nextBtn = document.querySelector('.next-page');
  var pageInfo = document.querySelector('.page-info');
  var sortSelect = document.getElementById('sortSelect');
  var emptyMessage = document.getElementById('no-bookings-message');
  var currentPage = 1;

  var filteredCards = _toConsumableArray(cards); // source unique

  /* =====================
     AFFICHAGE
  ===================== */


  function render() {
    var totalPages = Math.max(1, Math.ceil(filteredCards.length / ITEMS_PER_PAGE));
    if (currentPage > totalPages) currentPage = totalPages;
    if (currentPage < 1) currentPage = 1; // Tout cacher

    cards.forEach(function (card) {
      return card.style.display = 'none';
    }); // Afficher seulement la page courante

    var start = (currentPage - 1) * ITEMS_PER_PAGE;
    var end = start + ITEMS_PER_PAGE;
    filteredCards.slice(start, end).forEach(function (card) {
      card.style.display = '';
    }); // Pagination UI

    prevBtn.disabled = currentPage === 1;
    nextBtn.disabled = currentPage === totalPages;
    pageInfo.textContent = "Page ".concat(currentPage, " / ").concat(totalPages); // Message vide

    emptyMessage.style.display = filteredCards.length === 0 ? 'block' : 'none';
  }
  /* =====================
     TRI / FILTRE
  ===================== */


  sortSelect.addEventListener('change', function () {
    var value = sortSelect.value; // Reset

    filteredCards = _toConsumableArray(cards);

    if (value === 'departure') {
      filteredCards.sort(function (a, b) {
        return new Date(a.dataset.departure) - new Date(b.dataset.departure);
      });
    } else if (value === 'created') {
      filteredCards.sort(function (a, b) {
        return new Date(b.dataset.created) - new Date(a.dataset.created);
      });
    } else if (value === 'status') {
      var order = ['approved', 'pending', 'cancelled', 'rejected'];
      filteredCards.sort(function (a, b) {
        return order.indexOf(a.dataset.status) - order.indexOf(b.dataset.status);
      });
    } else {
      // Filtre statut simple
      filteredCards = filteredCards.filter(function (card) {
        return card.dataset.status === value;
      });
    }

    currentPage = 1;
    render();
  });
  /* =====================
     BOUTONS
  ===================== */

  prevBtn.addEventListener('click', function () {
    if (currentPage > 1) {
      currentPage--;
      render();
    }
  });
  nextBtn.addEventListener('click', function () {
    var totalPages = Math.ceil(filteredCards.length / ITEMS_PER_PAGE);

    if (currentPage < totalPages) {
      currentPage++;
      render();
    }
  });
  /* =====================
     INIT
  ===================== */

  render();
});