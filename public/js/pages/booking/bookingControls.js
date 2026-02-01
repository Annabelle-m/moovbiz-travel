document.addEventListener('DOMContentLoaded', () => {

    /* ==================================================
       CONFIG
    ================================================== */
    const ROWS_PER_PAGE = 5;
    const STATUS_ORDER = ['approved', 'pending', 'cancelled', 'rejected'];

    /* ==================================================
       PARAMÈTRES URL
    ================================================== */
    const urlParams = new URLSearchParams(window.location.search);
    const statusFromUrl = urlParams.get('status');

    /* ==================================================
       ELEMENTS DOM
    ================================================== */
    const upcomingContainer = document.getElementById('upcoming-reservations');
    const pastContainer = document.getElementById('past-reservations');

    if (!upcomingContainer) return;

    const cards = Array.from(
        upcomingContainer.querySelectorAll('.reservation-card')
    );

    const sortSelect = document.getElementById('sortSelect');
    const prevBtn = document.querySelector('.prev-page');
    const nextBtn = document.querySelector('.next-page');
    const pageInfo = document.querySelector('.page-info');

    const upcomingBtn = document.getElementById('upcoming-btn');
    const pastBtn = document.getElementById('past-btn');
    const toggleContainer = document.querySelector('.toggle-container');

    /* ==================================================
       MESSAGE "AUCUNE RÉSERVATION"
    ================================================== */
    const emptyMessage = document.createElement('p');
    emptyMessage.className = 'no-bookings';
    emptyMessage.textContent = 'Aucune réservation pour le moment.';
    emptyMessage.style.display = 'none';
    upcomingContainer.appendChild(emptyMessage);

    /* ==================================================
       STATE
    ================================================== */
    let orderedCards = [...cards];
    let currentPage = 1;

    /* ==================================================
       UTILS
    ================================================== */
    function reorderDOM(list) {
        list.forEach(card => upcomingContainer.appendChild(card));
    }

    function totalPages() {
        return Math.max(1, Math.ceil(orderedCards.length / ROWS_PER_PAGE));
    }

    function render() {
        cards.forEach(card => (card.style.display = 'none'));

        orderedCards.forEach((card, index) => {
            if (
                index >= (currentPage - 1) * ROWS_PER_PAGE &&
                index < currentPage * ROWS_PER_PAGE
            ) {
                card.style.display = '';
            }
        });

        emptyMessage.style.display =
            orderedCards.length === 0 ? 'block' : 'none';

        pageInfo.textContent = `Page ${currentPage} / ${totalPages()}`;
        prevBtn.disabled = currentPage === 1;
        nextBtn.disabled = currentPage === totalPages();
    }

    /* ==================================================
       TRI / FILTRES
    ================================================== */
    function applyFilter(value) {

        // PAR DÉFAUT : ordre backend
        if (!value) {
            orderedCards = [...cards];
        }

        // ➕ TRI PAR DATE DE CRÉATION (PLUS RÉCENT → PLUS ANCIEN)
        else if (value === 'created') {
            orderedCards = [...cards].sort((a, b) =>
                new Date(b.dataset.created) - new Date(a.dataset.created)
            );
        }

        // TRI PAR DATE DE DÉPART
        else if (value === 'departure') {
            orderedCards = [...cards].sort((a, b) =>
                a.dataset.departure.localeCompare(b.dataset.departure)
            );
        }

        // TRI PAR STATUT (REGROUPEMENT)
        else if (value === 'status') {

            const groups = {
                approved: [],
                pending: [],
                cancelled: [],
                rejected: []
            };

            cards.forEach(card => {
                const status = card.dataset.status;
                if (groups[status]) {
                    groups[status].push(card);
                }
            });

            Object.values(groups).forEach(group => {
                group.sort((a, b) =>
                    a.dataset.departure.localeCompare(b.dataset.departure)
                );
            });

            orderedCards = [
                ...groups.approved,
                ...groups.pending,
                ...groups.cancelled,
                ...groups.rejected
            ];
        }

        // FILTRE PAR STATUT UNIQUE
        else if (STATUS_ORDER.includes(value)) {
            orderedCards = cards
                .filter(card => card.dataset.status === value)
                .sort((a, b) =>
                    a.dataset.departure.localeCompare(b.dataset.departure)
                );
        }

        reorderDOM(orderedCards);
        currentPage = 1;
        render();
    }

    /* ==================================================
       PAGINATION
    ================================================== */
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

    /* ==================================================
       SELECT TRI
    ================================================== */
    sortSelect.addEventListener('change', e => {
        applyFilter(e.target.value);
    });

    /* ==================================================
       TOGGLE À VENIR / PASSÉES
    ================================================== */
    function showUpcoming() {
        upcomingBtn.classList.add('active');
        pastBtn.classList.remove('active');
        toggleContainer.classList.remove('past-active');

        upcomingContainer.style.display = 'block';
        if (pastContainer) pastContainer.style.display = 'none';
    }

    function showPast() {
        pastBtn.classList.add('active');
        upcomingBtn.classList.remove('active');
        toggleContainer.classList.add('past-active');

        if (pastContainer) pastContainer.style.display = 'block';
        upcomingContainer.style.display = 'none';
    }

    upcomingBtn.addEventListener('click', showUpcoming);
    pastBtn.addEventListener('click', showPast);

    /* ==================================================
       INIT
    ================================================== */
    showUpcoming();

    if (statusFromUrl && STATUS_ORDER.includes(statusFromUrl)) {
        sortSelect.value = statusFromUrl;
        applyFilter(statusFromUrl);
    } else {
        reorderDOM(cards);
        render();
    }

});
