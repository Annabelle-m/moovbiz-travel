document.addEventListener('DOMContentLoaded', () => {

    const ROWS_PER_PAGE = 25;

    /* ============================
       DOM
    ============================ */
    const container = document.getElementById('admin-bookings');
    if (!container) return;

    const cards = Array.from(container.querySelectorAll('.booking-item'));

    const sortSelect = document.getElementById('adminSortSelect');
    const collaboratorInput = document.getElementById('collaboratorFilter');

    const prevBtn = document.getElementById('prevPage');
    const nextBtn = document.getElementById('nextPage');
    const pageInfo = document.getElementById('pageInfo');

    /* ============================
       STATE
    ============================ */
    let filtered = [...cards];
    let currentPage = 1;

    /* ============================
       UTILS
    ============================ */
    function totalPages() {
        return Math.max(1, Math.ceil(filtered.length / ROWS_PER_PAGE));
    }

    function render() {
        cards.forEach(card => card.style.display = 'none');

        const start = (currentPage - 1) * ROWS_PER_PAGE;
        const end = start + ROWS_PER_PAGE;

        filtered.slice(start, end).forEach(card => {
            card.style.display = '';
        });

        pageInfo.textContent = `Page ${currentPage} / ${totalPages()}`;

        prevBtn.disabled = currentPage === 1;
        nextBtn.disabled = currentPage === totalPages();
    }

    function applyFilters() {
        const sortValue = sortSelect.value;
        const collaborator = collaboratorInput.value.toLowerCase().trim();

        filtered = cards.filter(card => {

            const status = card.dataset.status;
            const user = card.dataset.user.toLowerCase();
            const referentMatch = card.dataset.isReferent === '1';

            if (collaborator && !user.includes(collaborator)) {
                return false;
            }

            if (sortValue === 'approved' && status !== 'approved') return false;
            if (sortValue === 'pending' && status !== 'pending') return false;
            if (sortValue === 'cancelled' && status !== 'cancelled') return false;
            if (sortValue === 'rejected' && status !== 'rejected') return false;
            if (sortValue === 'passed' && status !== 'passed') return false;
            if (sortValue === 'referent' && !referentMatch) return false;

            return true;
        });

        // Regroupement par statut
        if (sortValue === 'status') {
            const order = ['approved', 'pending', 'cancelled', 'rejected', 'passed'];
            filtered.sort((a, b) =>
                order.indexOf(a.dataset.status) - order.indexOf(b.dataset.status)
            );
        }

        currentPage = 1;
        render();
    }

    /* ============================
       EVENTS
    ============================ */
    sortSelect.addEventListener('change', applyFilters);
    collaboratorInput.addEventListener('input', applyFilters);

    prevBtn.addEventListener('click', () => {
        if (currentPage > 1) {
            currentPage--;
            render();
        }
    });

    nextBtn.addEventListener('click', () => {
        if (currentPage < totalPages()) {
            currentPage++;
            render();
        }
    });

    /* ============================
       INIT
    ============================ */
    render();
});
