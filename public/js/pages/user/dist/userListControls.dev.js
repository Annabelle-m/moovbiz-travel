"use strict";

function _toConsumableArray(arr) { return _arrayWithoutHoles(arr) || _iterableToArray(arr) || _nonIterableSpread(); }

function _nonIterableSpread() { throw new TypeError("Invalid attempt to spread non-iterable instance"); }

function _iterableToArray(iter) { if (Symbol.iterator in Object(iter) || Object.prototype.toString.call(iter) === "[object Arguments]") return Array.from(iter); }

function _arrayWithoutHoles(arr) { if (Array.isArray(arr)) { for (var i = 0, arr2 = new Array(arr.length); i < arr.length; i++) { arr2[i] = arr[i]; } return arr2; } }

document.addEventListener('DOMContentLoaded', function () {
  var searchInput = document.getElementById('userSearch');
  var filterSelect = document.getElementById('userFilter');
  var desktopRows = Array.from(document.querySelectorAll('tbody tr'));
  var mobileCards = Array.from(document.querySelectorAll('.d-md-none .card'));

  function applySearchAndFilter() {
    var search = searchInput.value.toLowerCase();
    var filter = filterSelect.value;
    [].concat(_toConsumableArray(desktopRows), _toConsumableArray(mobileCards)).forEach(function (el) {
      var name = el.dataset.name;
      var firstname = el.dataset.firstname;
      var email = el.dataset.email;
      var active = el.dataset.active;
      var visible = !search || name.includes(search) || firstname.includes(search) || email.includes(search);

      if (filter === 'active') {
        visible = visible && active === '1';
      }

      if (filter === 'inactive') {
        visible = visible && active === '0';
      }

      el.style.display = visible ? '' : 'none';
    });
  }

  function sortByName(direction) {
    var sorted = _toConsumableArray(desktopRows).sort(function (a, b) {
      return direction === 'asc' ? a.dataset.name.localeCompare(b.dataset.name) : b.dataset.name.localeCompare(a.dataset.name);
    });

    sorted.forEach(function (row) {
      return row.parentNode.appendChild(row);
    });
  }

  filterSelect.addEventListener('change', function () {
    if (filterSelect.value === 'name_asc') {
      sortByName('asc');
    } else if (filterSelect.value === 'name_desc') {
      sortByName('desc');
    }

    applySearchAndFilter();
  });
  searchInput.addEventListener('input', applySearchAndFilter);
});