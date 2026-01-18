"use strict";

document.addEventListener('DOMContentLoaded', function () {
  var sortSelect = document.getElementById('sortSelect');
  var STATUS_ORDER = ['approved', 'pending', 'cancelled', 'rejected'];
  if (!sortSelect) return; // ===============================
  //    UTILITAIRES
  // ===============================

  function parseDepartureDate(card) {
    var el = card.querySelector('.reservation-dates');
    if (!el) return 0;
    var match = el.textContent.match(/·\s*(.*?)\s*-/);
    return match ? new Date(match[1]).getTime() : 0;
  }

  function getStatus(card) {
    var el = card.querySelector('.reservation-status');
    return el ? el.classList[1] : '';
  }

  function sortByDeparture(cards) {
    return cards.sort(function (a, b) {
      return parseDepartureDate(a) - parseDepartureDate(b);
    });
  }

  function sortByStatusThenDeparture(cards) {
    return cards.sort(function (a, b) {
      var statusDiff = STATUS_ORDER.indexOf(getStatus(a)) - STATUS_ORDER.indexOf(getStatus(b));
      if (statusDiff !== 0) return statusDiff;
      return parseDepartureDate(a) - parseDepartureDate(b);
    });
  }

  function applySort(sectionId, listId, value) {
    var section = document.getElementById(sectionId);
    if (!section || section.style.display === 'none') return;
    var list = document.getElementById(listId);
    if (!list) return;
    var cards = Array.from(list.querySelectorAll('.reservation-card')); // Reset

    cards.forEach(function (card) {
      card.style.display = '';
      card.style.opacity = '';
    });
    var visibleCards = [];

    switch (value) {
      case 'departure':
        visibleCards = sortByDeparture(cards);
        break;

      case 'status':
        visibleCards = sortByStatusThenDeparture(cards);
        break;

      case 'approved':
      case 'pending':
      case 'cancelled':
      case 'rejected':
        visibleCards = sortByDeparture(cards.filter(function (card) {
          return getStatus(card) === value;
        }));
        cards.forEach(function (card) {
          if (getStatus(card) !== value) {
            card.style.display = 'none';
          }
        });
        break;

      default:
        visibleCards = cards;
    }

    visibleCards.forEach(function (card) {
      return list.appendChild(card);
    });
  }

  function applySortOnVisibleSection(value) {
    applySort('upcoming-reservations', 'upcomingBookingsList', value);
    applySort('past-reservations', 'pastBookingsList', value);
  } // ===============================
  //    TRI VIA SELECT
  // ===============================


  sortSelect.addEventListener('change', function () {
    applySortOnVisibleSection(sortSelect.value);
  }); // ===============================
  //    TRI VIA URL (?status=approved)
  // ===============================

  var params = new URLSearchParams(window.location.search);
  var statusFromUrl = params.get('status');

  if (statusFromUrl && STATUS_ORDER.includes(statusFromUrl)) {
    sortSelect.value = statusFromUrl; // Laisse le DOM se stabiliser (toggle, pagination, etc.)

    setTimeout(function () {
      applySortOnVisibleSection(statusFromUrl);
    }, 50);
  }
});