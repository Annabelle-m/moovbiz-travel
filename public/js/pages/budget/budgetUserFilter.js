document.addEventListener('DOMContentLoaded', () => {
	const input = document.getElementById('userSearch');
	const rows = document.querySelectorAll('[data-budget-user]');

	if (!input) return;

	input.addEventListener('input', () => {
		const value = input.value.toLowerCase();
		rows.forEach((row) => {
			row.hidden = !row.dataset.budgetUser.includes(value);
		});
	});
});
