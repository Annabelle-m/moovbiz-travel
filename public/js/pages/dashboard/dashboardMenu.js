document.addEventListener('DOMContentLoaded', () => {

	/* ============================== */
	/*      TOGGLE DES SOUS-MENUS     */
	/* ============================== */
	document.querySelectorAll('.submenu-toggle').forEach(toggle => {
		toggle.addEventListener('click', e => {
			e.preventDefault();

			const menuItem = toggle.closest('.menu-item');
			if (!menuItem) return;

			menuItem.classList.toggle('open');
			// Changement icône flèche
			sidebarToggle.textContent = body.classList.contains('sidebar-open')
				? '◀'
				: '▶';
		});
	});


	/* ============================== */
	/*   TOGGLE DES SIDEBAR MOBILE    */
	/* ============================== */
	const sidebarToggle = document.getElementById('sidebarToggle');
	const body = document.body;

	if (sidebarToggle) {
		sidebarToggle.addEventListener('click', () => {
			body.classList.toggle('sidebar-open');

			// Changement icône flèche
			sidebarToggle.textContent = body.classList.contains('sidebar-open')
				? '◀'
				: '▶';
		});
	}

});
