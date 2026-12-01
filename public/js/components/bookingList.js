/**
 * Sort / filter / paginate a booking list.
 * Markup contract (see templates/components/booking_list.html.twig):
 *   [data-booking-list][data-per-page]  root
 *   [data-booking-sort]                 <select> (departure | created | <status>)
 *   [data-booking-item]                 each row, with data-departure / data-created / data-status
 */
document.addEventListener('DOMContentLoaded', () => {
	const DEFAULT_PER_PAGE = 5;
	const SORT_BY_DEPARTURE = 'departure';
	const SORT_BY_CREATION = 'created';
	const FIRST_PAGE = 1;

	document.querySelectorAll('[data-booking-list]').forEach((root) => {
		const perPage = parseInt(root.dataset.perPage, 10) || DEFAULT_PER_PAGE;
		const container = root.querySelector('[data-booking-items]');
		const items = Array.from(root.querySelectorAll('[data-booking-item]'));
		const sortSelect = root.querySelector('[data-booking-sort]');
		const prevButton = root.querySelector('[data-booking-prev]');
		const nextButton = root.querySelector('[data-booking-next]');
		const pageLabel = root.querySelector('[data-booking-page]');
		const emptyMessage = root.querySelector('[data-booking-empty]');
		const pager = root.querySelector('[data-booking-pager]');

		let visible = [...items];
		let page = FIRST_PAGE;

		const timestamp = (value) => new Date(value).getTime();

		function render() {
			const pageCount = Math.max(1, Math.ceil(visible.length / perPage));
			page = Math.min(Math.max(page, FIRST_PAGE), pageCount);
			visible.forEach((item) => container.appendChild(item));
			items.forEach((item) => { item.hidden = true; });
			visible.slice((page - 1) * perPage, page * perPage).forEach((item) => { item.hidden = false; });
			if (prevButton) prevButton.disabled = page === FIRST_PAGE;
			if (nextButton) nextButton.disabled = page === pageCount;
			if (pageLabel) pageLabel.textContent = `Page ${page} / ${pageCount}`;
			if (emptyMessage) emptyMessage.hidden = visible.length > 0;
			if (pager) pager.hidden = visible.length === 0;
		}

		sortSelect?.addEventListener('change', () => {
			const value = sortSelect.value;
			visible = [...items];
			if (value === SORT_BY_DEPARTURE) {
				visible.sort((a, b) => timestamp(a.dataset.departure) - timestamp(b.dataset.departure));
			} else if (value === SORT_BY_CREATION) {
				visible.sort((a, b) => timestamp(b.dataset.created) - timestamp(a.dataset.created));
			} else {
				visible = visible.filter((item) => item.dataset.status === value);
			}
			page = FIRST_PAGE;
			render();
		});

		// Pre-select a status coming from the URL (?status=approved)
		const urlStatus = new URLSearchParams(window.location.search).get('status');
		if (sortSelect && urlStatus && Array.from(sortSelect.options).some((o) => o.value === urlStatus)) {
			sortSelect.value = urlStatus;
			sortSelect.dispatchEvent(new Event('change'));
		}

		prevButton?.addEventListener('click', () => { page -= 1; render(); });
		nextButton?.addEventListener('click', () => { page += 1; render(); });

		render();
	});
});
