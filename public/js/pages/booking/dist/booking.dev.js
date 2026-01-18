"use strict";

var _paginationSorter = require("../core/paginationSorter.js");

document.addEventListener('DOMContentLoaded', function () {
  (0, _paginationSorter.initPaginationSorter)({
    container: document.getElementById('past-reservations'),
    itemSelector: '.reservation-card',
    rowsPerPage: 6,
    sortSelect: document.getElementById('sortSelect'),
    prevBtn: document.getElementById('prevPage'),
    nextBtn: document.getElementById('nextPage'),
    pageInfo: document.getElementById('pageInfo')
  });
});