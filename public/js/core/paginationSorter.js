export function initPaginationSorter({
    container,
    itemSelector,
    rowsPerPage = 10,
    sortSelect,
    prevBtn,
    nextBtn,
    pageInfo
}) {
    let items = Array.from(container.querySelectorAll(itemSelector));
    let filtered = [...items];
    let currentPage = 1;

    const STATUS_ORDER = ['approved', 'pending', 'cancelled', 'rejected'];

    const totalPages = () =>
        Math.ceil(filtered.length / rowsPerPage) || 1;

    function render(page) {
        filtered.forEach((item, i) => {
            item.style.display =
                i >= (page - 1) * rowsPerPage &&
                i < page * rowsPerPage
                    ? ''
                    : 'none';
        });

        pageInfo.textContent = `Page ${page} / ${totalPages()}`;
        prevBtn.disabled = page === 1;
        nextBtn.disabled = page === totalPages();
    }

    function sort(value) {
        let base = [...items];

        switch (value) {
            case 'departure':
                filtered = base.sort(
                    (a, b) =>
                        a.dataset.departure.localeCompare(b.dataset.departure)
                );
                break;

            case 'status':
                filtered = base.sort(
                    (a, b) =>
                        STATUS_ORDER.indexOf(a.dataset.status) -
                        STATUS_ORDER.indexOf(b.dataset.status)
                );
                break;

            case 'approved':
            case 'pending':
            case 'cancelled':
            case 'rejected':
                filtered = base.filter(
                    el => el.dataset.status === value
                );
                break;

            default:
                filtered = base;
        }

        filtered.forEach(el => container.appendChild(el));
        currentPage = 1;
        render(currentPage);
    }

    sortSelect.addEventListener('change', e => sort(e.target.value));
    prevBtn.addEventListener('click', () => render(--currentPage));
    nextBtn.addEventListener('click', () => render(++currentPage));

    render(currentPage);
}
