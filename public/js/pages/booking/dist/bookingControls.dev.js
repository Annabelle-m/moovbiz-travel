"use strict";

document.addEventListener('DOMContentLoaded', function () {
  var ITEMS_PER_PAGE = 5;

  function initPagination(config) {
    var listSelector = config.listSelector,
        cardSelector = config.cardSelector,
        paginationSelector = config.paginationSelector;
    var list = document.querySelector(listSelector);
    var cards = list ? list.querySelectorAll(cardSelector) : [];
    var pagination = document.querySelector(paginationSelector);
    if (!list || !pagination || cards.length === 0) return;
    var prevBtn = pagination.querySelector('.prev-page');
    var nextBtn = pagination.querySelector('.next-page');
    var pageInfo = pagination.querySelector('.page-info');
    var currentPage = 1;
    var totalPages = Math.ceil(cards.length / ITEMS_PER_PAGE);

    function renderPage() {
      cards.forEach(function (card, index) {
        var start = (currentPage - 1) * ITEMS_PER_PAGE;
        var end = currentPage * ITEMS_PER_PAGE;
        card.style.display = index >= start && index < end ? 'flex' : 'none';
      });
      pageInfo.textContent = "Page ".concat(currentPage, " / ").concat(totalPages);
      prevBtn.disabled = currentPage === 1;
      nextBtn.disabled = currentPage === totalPages;
    }

    prevBtn.addEventListener('click', function () {
      if (currentPage > 1) {
        currentPage--;
        renderPage();
      }
    });
    nextBtn.addEventListener('click', function () {
      if (currentPage < totalPages) {
        currentPage++;
        renderPage();
      }
    });
    renderPage();
  } // 🔹 UPCOMING BOOKINGS


  initPagination({
    listSelector: '#upcomingBookingsList',
    cardSelector: '.reservation-card',
    paginationSelector: '.pagination-controls[data-type="upcoming"]'
  }); // 🔹 PAST BOOKINGS

  initPagination({
    listSelector: '#pastBookingsList',
    cardSelector: '.reservation-card',
    paginationSelector: '.pagination-controls[data-type="past"]'
  });
});