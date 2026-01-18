"use strict";

var _paginationSorter = require("../core/paginationSorter.js");

document.addEventListener('DOMContentLoaded', function () {
  (0, _paginationSorter.initPaginationSorter)({
    container: document.getElementById('bookings-tbody'),
    itemSelector: 'tr',
    rowsPerPage: 5,
    sortSelect: document.getElementById('sortSelect'),
    prevBtn: document.getElementById('prevPage'),
    nextBtn: document.getElementById('nextPage'),
    pageInfo: document.getElementById('pageInfo')
  });
});