/**
 * Minimal tabs: buttons [data-tab-target="#id"] show the matching [data-tab-panel] and hide the others.
 * The active button receives the class "is-active".
 */
document.addEventListener('DOMContentLoaded', () => {
	document.querySelectorAll('[data-tabs]').forEach((root) => {
		const buttons = root.querySelectorAll('[data-tab-target]');
		const panels = root.querySelectorAll('[data-tab-panel]');

		buttons.forEach((button) => {
			button.addEventListener('click', () => {
				buttons.forEach((b) => b.classList.toggle('is-active', b === button));
				panels.forEach((panel) => { panel.hidden = `#${panel.id}` !== button.dataset.tabTarget; });
			});
		});
	});
});
