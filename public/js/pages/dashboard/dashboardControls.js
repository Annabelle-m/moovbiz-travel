document.addEventListener('DOMContentLoaded', () => {

    /* =====================
       CONFIG
    ===================== */
    const ITEMS_PER_PAGE = 5;

    const grid = document.getElementById('bookings-grid');
    const cards = Array.from(grid.querySelectorAll('.booking-card'));

    const prevBtn = document.querySelector('.prev-page');
    const nextBtn = document.querySelector('.next-page');
    const pageInfo = document.querySelector('.page-info');
    const sortSelect = document.getElementById('sortSelect');
    const emptyMessage = document.getElementById('no-bookings-message');
    

    let currentPage = 1;
    let filteredCards = [...cards];

    /* =====================
       RENDER
    ===================== */
    function render() {

        const totalPages = Math.max(
            1,
            Math.ceil(filteredCards.length / ITEMS_PER_PAGE)
        );

        // Sécurité pagination
        currentPage = Math.min(Math.max(currentPage, 1), totalPages);

        /* 🔥 RÉORDONNER LE DOM SELON filteredCards */
        filteredCards.forEach(card => {
            grid.appendChild(card);
        });

        // Tout cacher
        cards.forEach(card => card.style.display = 'none');

        // Afficher uniquement la page courante
        const start = (currentPage - 1) * ITEMS_PER_PAGE;
        const end = start + ITEMS_PER_PAGE;

        filteredCards.slice(start, end).forEach(card => {
            card.style.display = '';
        });

        // UI pagination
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

        // Reset base
        filteredCards = [...cards];

        /* ===== TRI ===== */
        if (value === 'departure') {
            filteredCards.sort((a, b) =>
                new Date(a.dataset.departure) -
                new Date(b.dataset.departure)
            );
        }

        else if (value === 'created') {
            // Récent → ancien
            filteredCards.sort((a, b) =>
                new Date(b.dataset.created) -
                new Date(a.dataset.created)
            );
        }

        /* ===== FILTRE STATUT ===== */
        else if (
            ['approved', 'pending', 'cancelled', 'rejected'].includes(value)
        ) {
            filteredCards = filteredCards.filter(
                card => card.dataset.status === value
            );
        }

        currentPage = 1;
        render();
    });

    /* =====================
       PAGINATION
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
