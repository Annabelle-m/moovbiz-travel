function toggleBudgetEdit(event) {
    event.preventDefault();

    const display = document.getElementById('budget-display');
    const form = document.getElementById('budget-edit-form');

    if (!display || !form) return;

    const isHidden = form.style.display === 'none' || form.style.display === '';

    display.style.display = isHidden ? 'none' : 'block';
    form.style.display = isHidden ? 'block' : 'none';
}
