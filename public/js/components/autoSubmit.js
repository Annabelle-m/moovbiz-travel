/** Submit the parent form when a <select data-auto-submit> changes. */
document.addEventListener('DOMContentLoaded', () => {
	document.querySelectorAll('select[data-auto-submit]').forEach((select) => {
		select.addEventListener('change', () => select.form?.submit());
	});
});
