"use strict";

function toggleBudgetEdit(event) {
  event.preventDefault();
  var display = document.getElementById('budget-display');
  var form = document.getElementById('budget-edit-form');
  if (!display || !form) return;
  var isEditing = form.style.display === 'block';
  display.style.display = isEditing ? 'block' : 'none';
  form.style.display = isEditing ? 'none' : 'block';
}