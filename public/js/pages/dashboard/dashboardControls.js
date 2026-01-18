document.addEventListener('DOMContentLoaded', () => {

    const tbody = document.getElementById('bookings-tbody');
    const prevBtn = document.getElementById('prevPage');
    const nextBtn = document.getElementById('nextPage');
    const pageInfo = document.getElementById('pageInfo');
    const sortSelect = document.getElementById('sortSelect');

    // Sécurité : si la table n'existe pas, on sort
    if (!tbody || !prevBtn || !nextBtn || !pageInfo || !sortSelect) {
        return;
    }

    const rowsPerPage = 5;
    let currentPage = 1;

    const allRows = Array.from(tbody.querySelectorAll('tr'));
    let filteredRows = [...allRows];

    const STATUS_ORDER = ['approved', 'pending', 'cancelled', 'rejected'];

    // ===============================
    //        UTILS
    // ===============================
    function getDeparture(row) {
        return row.querySelector('[data-departure]')?.dataset.departure || '';
    }

    function getStatus(row) {
        return row.querySelector('[data-status]')?.dataset.status || '';
    }

    function totalPages() {
        return Math.max(1, Math.ceil(filteredRows.length / rowsPerPage));
    }

    function renderPage(page) {
        filteredRows.forEach((row, index) => {
            row.style.display =
                index >= (page - 1) * rowsPerPage &&
                index < page * rowsPerPage
                    ? ''
                    : 'none';
        });

        pageInfo.textContent = `Page ${page} / ${totalPages()}`;
        prevBtn.disabled = page === 1;
        nextBtn.disabled = page === totalPages();
    }

    // ===============================
    //        TRI
    // ===============================
    sortSelect.addEventListener('change', e => {
        const value = e.target.value;
        let rows = [...allRows];

        switch (value) {
            case 'departure':
                filteredRows = rows.sort((a, b) =>
                    getDeparture(a).localeCompare(getDeparture(b))
                );
                break;

            case 'status':
                filteredRows = rows.sort((a, b) => {
                    const diff =
                        STATUS_ORDER.indexOf(getStatus(a)) -
                        STATUS_ORDER.indexOf(getStatus(b));
                    return diff !== 0
                        ? diff
                        : getDeparture(a).localeCompare(getDeparture(b));
                });
                break;

            case 'approved':
            case 'pending':
            case 'cancelled':
            case 'rejected':
                filteredRows = rows
                    .filter(row => getStatus(row) === value)
                    .sort((a, b) =>
                        getDeparture(a).localeCompare(getDeparture(b))
                    );
                break;

            default:
                filteredRows = rows;
        }

        filteredRows.forEach(row => tbody.appendChild(row));
        currentPage = 1;
        renderPage(currentPage);
    });

    // ===============================
    //        PAGINATION
    // ===============================
    prevBtn.addEventListener('click', () => {
        if (currentPage > 1) {
            currentPage--;
            renderPage(currentPage);
        }
    });

    nextBtn.addEventListener('click', () => {
        if (currentPage < totalPages()) {
            currentPage++;
            renderPage(currentPage);
        }
    });

    // ===============================
    //        INIT
    // ===============================
    renderPage(currentPage);
});
