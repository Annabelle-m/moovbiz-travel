"use strict";

function toggleBudgetEdit(event) {
  event.preventDefault();
  var display = document.getElementById('budget-display');
  var form = document.getElementById('budget-edit-form');
  if (!display || !form) return;
  var isHidden = form.style.display === 'none' || form.style.display === '';
  display.style.display = isHidden ? 'none' : 'block';
  form.style.display = isHidden ? 'block' : 'none';
}