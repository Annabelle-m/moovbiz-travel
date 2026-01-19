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
        // Affiche seulement les lignes de la page
        filteredRows.forEach((row, index) => {
            row.style.display =
                index >= (page - 1) * rowsPerPage &&
                index < page * rowsPerPage
                    ? ''
                    : 'none';
        });

        pageInfo.textContent = `Page ${page} / ${totalPages()}`;

        // Gestion des boutons aux extrémités
        if (currentPage === 1) {
            prevBtn.disabled = true;
            prevBtn.classList.add('disabled');
        } else {
            prevBtn.disabled = false;
            prevBtn.classList.remove('disabled');
        }

        if (currentPage === totalPages()) {
            nextBtn.disabled = true;
            nextBtn.classList.add('disabled');
        } else {
            nextBtn.disabled = false;
            nextBtn.classList.remove('disabled');
        }
    }

    // ===============================
    //        TRI
    // ===============================
    sortSelect.addEventListener('change', e => {
        const value = e.target.value;
        let rows = [...allRows];

        switch (value) {
            // Tri par date de départ uniquement
            case 'departure':
                filteredRows = rows.sort((a, b) =>
                    getDeparture(a).localeCompare(getDeparture(b))
                );
                break;

            // Tri par status (approved → pending → cancelled → rejected), chaque status trié par date
            case 'status':
                filteredRows = rows.sort((a, b) => {
                    const statusDiff =
                        STATUS_ORDER.indexOf(getStatus(a)) -
                        STATUS_ORDER.indexOf(getStatus(b));
                    if (statusDiff !== 0) return statusDiff;
                    return getDeparture(a).localeCompare(getDeparture(b));
                });
                break;

            // Tri par un statut spécifique, les autres disparaissent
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

        // On cache d'abord toutes les lignes
        allRows.forEach(row => (row.style.display = 'none'));

        // 🔹 Réinjecte les lignes filtrées dans le bon ordre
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
    // Tri par défaut : status
    sortSelect.value = 'status';
    sortSelect.dispatchEvent(new Event('change'));
});
