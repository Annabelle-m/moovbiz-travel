"use strict";

Object.defineProperty(exports, "__esModule", {
  value: true
});
exports.initPaginationSorter = initPaginationSorter;

function _toConsumableArray(arr) { return _arrayWithoutHoles(arr) || _iterableToArray(arr) || _nonIterableSpread(); }

function _nonIterableSpread() { throw new TypeError("Invalid attempt to spread non-iterable instance"); }

function _iterableToArray(iter) { if (Symbol.iterator in Object(iter) || Object.prototype.toString.call(iter) === "[object Arguments]") return Array.from(iter); }

function _arrayWithoutHoles(arr) { if (Array.isArray(arr)) { for (var i = 0, arr2 = new Array(arr.length); i < arr.length; i++) { arr2[i] = arr[i]; } return arr2; } }

function initPaginationSorter(_ref) {
  var container = _ref.container,
      itemSelector = _ref.itemSelector,
      _ref$rowsPerPage = _ref.rowsPerPage,
      rowsPerPage = _ref$rowsPerPage === void 0 ? 10 : _ref$rowsPerPage,
      sortSelect = _ref.sortSelect,
      prevBtn = _ref.prevBtn,
      nextBtn = _ref.nextBtn,
      pageInfo = _ref.pageInfo;
  var items = Array.from(container.querySelectorAll(itemSelector));

  var filtered = _toConsumableArray(items);

  var currentPage = 1;
  var STATUS_ORDER = ['approved', 'pending', 'cancelled', 'rejected'];

  var totalPages = function totalPages() {
    return Math.ceil(filtered.length / rowsPerPage) || 1;
  };

  function render(page) {
    filtered.forEach(function (item, i) {
      item.style.display = i >= (page - 1) * rowsPerPage && i < page * rowsPerPage ? '' : 'none';
    });
    pageInfo.textContent = "Page ".concat(page, " / ").concat(totalPages());
    prevBtn.disabled = page === 1;
    nextBtn.disabled = page === totalPages();
  }

  function sort(value) {
    var base = _toConsumableArray(items);

    switch (value) {
      case 'departure':
        filtered = base.sort(function (a, b) {
          return a.dataset.departure.localeCompare(b.dataset.departure);
        });
        break;

      case 'status':
        filtered = base.sort(function (a, b) {
          return STATUS_ORDER.indexOf(a.dataset.status) - STATUS_ORDER.indexOf(b.dataset.status);
        });
        break;

      case 'approved':
      case 'pending':
      case 'cancelled':
      case 'rejected':
        filtered = base.filter(function (el) {
          return el.dataset.status === value;
        });
        break;

      default:
        filtered = base;
    }

    filtered.forEach(function (el) {
      return container.appendChild(el);
    });
    currentPage = 1;
    render(currentPage);
  }

  sortSelect.addEventListener('change', function (e) {
    return sort(e.target.value);
  });
  prevBtn.addEventListener('click', function () {
    return render(--currentPage);
  });
  nextBtn.addEventListener('click', function () {
    return render(++currentPage);
  });
  render(currentPage);
}