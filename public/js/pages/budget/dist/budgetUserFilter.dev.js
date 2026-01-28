"use strict";

document.addEventListener('DOMContentLoaded', function () {
  var input = document.getElementById('userSearch');
  var rows = document.querySelectorAll('#userTable tr');
  if (!input) return;
  input.addEventListener('keyup', function () {
    var value = input.value.toLowerCase();
    rows.forEach(function (row) {
      var name = row.children[0].textContent.toLowerCase();
      row.style.display = name.includes(value) ? '' : 'none';
    });
  });
});