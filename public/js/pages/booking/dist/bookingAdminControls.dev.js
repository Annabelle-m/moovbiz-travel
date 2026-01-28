"use strict";

function _toConsumableArray(arr) { return _arrayWithoutHoles(arr) || _iterableToArray(arr) || _nonIterableSpread(); }

function _nonIterableSpread() { throw new TypeError("Invalid attempt to spread non-iterable instance"); }

function _iterableToArray(iter) { if (Symbol.iterator in Object(iter) || Object.prototype.toString.call(iter) === "[object Arguments]") return Array.from(iter); }

function _arrayWithoutHoles(arr) { if (Array.isArray(arr)) { for (var i = 0, arr2 = new Array(arr.length); i < arr.length; i++) { arr2[i] = arr[i]; } return arr2; } }

document.addEventListener('DOMContentLoaded', function () {
  var ROWS_PER_PAGE = 25;
  /* ============================
     DOM
  ============================ */

  var container = document.getElementById('admin-bookings');
  if (!container) return;
  var cards = Array.from(container.querySelectorAll('.booking-item'));
  var sortSelect = document.getElementById('adminSortSelect');
  var collaboratorInput = document.getElementById('collaboratorFilter');
  var prevBtn = document.getElementById('prevPage');
  var nextBtn = document.getElementById('nextPage');
  var pageInfo = document.getElementById('pageInfo');
  /* ============================
     STATE
  ============================ */

  var filtered = _toConsumableArray(cards);

  var currentPage = 1;
  /* ============================
     UTILS
  ============================ */

  function totalPages() {
    return Math.max(1, Math.ceil(filtered.length / ROWS_PER_PAGE));
  }

  function render() {
    cards.forEach(function (card) {
      return card.style.display = 'none';
    });
    var start = (currentPage - 1) * ROWS_PER_PAGE;
    var end = start + ROWS_PER_PAGE;
    filtered.slice(start, end).forEach(function (card) {
      card.style.display = '';
    });
    pageInfo.textContent = "Page ".concat(currentPage, " / ").concat(totalPages());
    prevBtn.disabled = currentPage === 1;
    nextBtn.disabled = currentPage === totalPages();
  }

  function applyFilters() {
    var sortValue = sortSelect.value;
    var collaborator = collaboratorInput.value.toLowerCase().trim();
    filtered = cards.filter(function (card) {
      var status = card.dataset.status;
      var user = card.dataset.user.toLowerCase();
      var referentMatch = card.dataset.isReferent === '1';

      if (collaborator && !user.includes(collaborator)) {
        return false;
      }

      if (sortValue === 'approved' && status !== 'approved') return false;
      if (sortValue === 'pending' && status !== 'pending') return false;
      if (sortValue === 'cancelled' && status !== 'cancelled') return false;
      if (sortValue === 'rejected' && status !== 'rejected') return false;
      if (sortValue === 'passed' && status !== 'passed') return false;
      if (sortValue === 'referent' && !referentMatch) return false;
      return true;
    }); // Regroupement par statut

    if (sortValue === 'status') {
      var order = ['approved', 'pending', 'cancelled', 'rejected', 'passed'];
      filtered.sort(function (a, b) {
        return order.indexOf(a.dataset.status) - order.indexOf(b.dataset.status);
      });
    }

    currentPage = 1;
    render();
  }
  /* ============================
     EVENTS
  ============================ */


  sortSelect.addEventListener('change', applyFilters);
  collaboratorInput.addEventListener('input', applyFilters);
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
  /* ============================
     INIT
  ============================ */

  render();
});