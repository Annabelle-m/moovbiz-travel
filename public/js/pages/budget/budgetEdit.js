function toggleBudgetEdit(event) {
    event.preventDefault();

    const display = document.getElementById('budget-display');
    const form = document.getElementById('budget-edit-form');

    if (!display || !form) return;

    const isEditing = form.style.display === 'block';

    display.style.display = isEditing ? 'block' : 'none';
    form.style.display = isEditing ? 'none' : 'block';
}
