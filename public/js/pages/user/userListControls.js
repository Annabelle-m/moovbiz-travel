document.addEventListener('DOMContentLoaded', () => {
	const searchInput = document.getElementById('userSearch');
	const filterSelect = document.getElementById('userFilter');

	const desktopRows = Array.from(document.querySelectorAll('tbody tr'));
	const mobileCards = Array.from(document.querySelectorAll('.d-md-none .card'));

	function applySearchAndFilter() {
		const search = searchInput.value.toLowerCase();
		const filter = filterSelect.value;

		[...desktopRows, ...mobileCards].forEach(el => {
			const name = el.dataset.name;
			const firstname = el.dataset.firstname;
			const email = el.dataset.email;
			const active = el.dataset.active;

			let visible =
				(!search ||
					name.includes(search) ||
					firstname.includes(search) ||
					email.includes(search));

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
		const sorted = [...desktopRows].sort((a, b) =>
			direction === 'asc'
				? a.dataset.name.localeCompare(b.dataset.name)
				: b.dataset.name.localeCompare(a.dataset.name)
		);

		sorted.forEach(row => row.parentNode.appendChild(row));
	}

	filterSelect.addEventListener('change', () => {
		if (filterSelect.value === 'name_asc') {
			sortByName('asc');
		} else if (filterSelect.value === 'name_desc') {
			sortByName('desc');
		}

		applySearchAndFilter();
	});

	searchInput.addEventListener('input', applySearchAndFilter);
});
