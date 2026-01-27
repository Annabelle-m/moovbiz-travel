document.addEventListener('DOMContentLoaded', () => {

    const ITEMS_PER_PAGE = 5;

    const grid = document.getElementById('bookings-grid');
    const cards = Array.from(grid.querySelectorAll('.booking-card'));

    const prevBtn = document.querySelector('.prev-page');
    const nextBtn = document.querySelector('.next-page');
    const pageInfo = document.querySelector('.page-info');
    const sortSelect = document.getElementById('sortSelect');
    const emptyMessage = document.getElementById('no-bookings-message');

    let currentPage = 1;
    let filteredCards = [...cards]; // source unique

    /* =====================
       AFFICHAGE
    ===================== */
    function render() {
        const totalPages = Math.max(1, Math.ceil(filteredCards.length / ITEMS_PER_PAGE));

        if (currentPage > totalPages) currentPage = totalPages;
        if (currentPage < 1) currentPage = 1;

        // Tout cacher
        cards.forEach(card => card.style.display = 'none');

        // Afficher seulement la page courante
        const start = (currentPage - 1) * ITEMS_PER_PAGE;
        const end = start + ITEMS_PER_PAGE;

        filteredCards.slice(start, end).forEach(card => {
            card.style.display = '';
        });

        // Pagination UI
        prevBtn.disabled = currentPage === 1;
        nextBtn.disabled = currentPage === totalPages;

        pageInfo.textContent = `Page ${currentPage} / ${totalPages}`;

        // Message vide
        emptyMessage.style.display =
            filteredCards.length === 0 ? 'block' : 'none';
    }

    /* =====================
       TRI / FILTRE
    ===================== */
    sortSelect.addEventListener('change', () => {
        const value = sortSelect.value;

        // Reset
        filteredCards = [...cards];

        if (value === 'departure') {
            filteredCards.sort((a, b) =>
                new Date(a.dataset.departure) - new Date(b.dataset.departure)
            );
        }

        else if (value === 'created') {
            filteredCards.sort((a, b) =>
                new Date(b.dataset.created) - new Date(a.dataset.created)
            );
        }

        else if (value === 'status') {
            const order = ['approved', 'pending', 'cancelled', 'rejected'];
            filteredCards.sort((a, b) =>
                order.indexOf(a.dataset.status) -
                order.indexOf(b.dataset.status)
            );
        }

        else {
            // Filtre statut simple
            filteredCards = filteredCards.filter(
                card => card.dataset.status === value
            );
        }

        currentPage = 1;
        render();
    });

    /* =====================
       BOUTONS
    ===================== */
    prevBtn.addEventListener('click', () => {
        if (currentPage > 1) {
            currentPage--;
            render();
        }
    });

    nextBtn.addEventListener('click', () => {
        const totalPages = Math.ceil(filteredCards.length / ITEMS_PER_PAGE);
        if (currentPage < totalPages) {
            currentPage++;
            render();
        }
    });

    /* =====================
       INIT
    ===================== */
    render();
});
