document.addEventListener('DOMContentLoaded', () => {
    const ITEMS_PER_PAGE = 5;

    function initPagination(config) {
        const {
            listSelector,
            cardSelector,
            paginationSelector
        } = config;

        const list = document.querySelector(listSelector);
        const cards = list ? list.querySelectorAll(cardSelector) : [];
        const pagination = document.querySelector(paginationSelector);

        if (!list || !pagination || cards.length === 0) return;

        const prevBtn = pagination.querySelector('.prev-page');
        const nextBtn = pagination.querySelector('.next-page');
        const pageInfo = pagination.querySelector('.page-info');

        let currentPage = 1;
        const totalPages = Math.ceil(cards.length / ITEMS_PER_PAGE);

        function renderPage() {
            cards.forEach((card, index) => {
                const start = (currentPage - 1) * ITEMS_PER_PAGE;
                const end = currentPage * ITEMS_PER_PAGE;

                card.style.display =
                    index >= start && index < end ? 'flex' : 'none';
            });

            pageInfo.textContent = `Page ${currentPage} / ${totalPages}`;
            prevBtn.disabled = currentPage === 1;
            nextBtn.disabled = currentPage === totalPages;
        }

        prevBtn.addEventListener('click', () => {
            if (currentPage > 1) {
                currentPage--;
                renderPage();
            }
        });

        nextBtn.addEventListener('click', () => {
            if (currentPage < totalPages) {
                currentPage++;
                renderPage();
            }
        });

        renderPage();
    }

    // 🔹 UPCOMING BOOKINGS
    initPagination({
        listSelector: '#upcomingBookingsList',
        cardSelector: '.reservation-card',
        paginationSelector: '.pagination-controls[data-type="upcoming"]'
    });

    // 🔹 PAST BOOKINGS
    initPagination({
        listSelector: '#pastBookingsList',
        cardSelector: '.reservation-card',
        paginationSelector: '.pagination-controls[data-type="past"]'
    });
});
