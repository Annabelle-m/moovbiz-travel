// bookingControls.js
document.addEventListener('DOMContentLoaded', () => {

    const STATUS_ORDER = ['approved', 'pending', 'cancelled', 'rejected'];
    const ROWS_PER_PAGE = 5;
    const sortSelect = document.getElementById('sortSelect');

    // ====== TOGGLE ======
    const upcomingBtn = document.getElementById('upcoming-btn');
    const pastBtn = document.getElementById('past-btn');
    const upcomingContainer = document.getElementById('upcoming-reservations');
    const pastContainer = document.getElementById('past-reservations');

    function showSection(section) {
        if (section === 'upcoming') {
            upcomingContainer.style.display = 'block';
            pastContainer.style.display = 'none';
            upcomingBtn.classList.add('active');
            pastBtn.classList.remove('active');
        } else {
            upcomingContainer.style.display = 'none';
            pastContainer.style.display = 'block';
            upcomingBtn.classList.remove('active');
            pastBtn.classList.add('active');
        }
        // On déclenche le tri sur la section visible pour mettre la page à jour
        const event = new Event('change');
        sortSelect.dispatchEvent(event);
    }

    upcomingBtn.addEventListener('click', () => showSection('upcoming'));
    pastBtn.addEventListener('click', () => showSection('past'));

    // ====== INIT SECTION ======
    function initSection(container) {
        const prevBtn = container.querySelector('.prev-page');
        const nextBtn = container.querySelector('.next-page');
        const pageInfo = container.querySelector('.page-info');
        const cards = Array.from(container.querySelectorAll('.reservation-card'));

        let currentPage = 1;
        let filteredCards = [...cards];

        function totalPages() {
            return Math.max(1, Math.ceil(filteredCards.length / ROWS_PER_PAGE));
        }

        function renderPage() {
            // Affiche seulement les cartes de la page
            filteredCards.forEach((card, index) => {
                card.style.display =
                    index >= (currentPage - 1) * ROWS_PER_PAGE &&
                    index < currentPage * ROWS_PER_PAGE
                        ? 'flex'
                        : 'none';
            });

            // Masque toutes les cartes qui ne sont pas dans le filtre
            cards.forEach(card => {
                if (!filteredCards.includes(card)) {
                    card.style.display = 'none';
                }
            });

            pageInfo.textContent = `Page ${currentPage} / ${totalPages()}`;
            prevBtn.disabled = currentPage === 1;
            nextBtn.disabled = currentPage === totalPages();
        }

        function applySort(value) {
            let base = [...cards];

            switch (value) {
                case 'departure':
                    filteredCards = base.sort((a, b) =>
                        a.dataset.departure.localeCompare(b.dataset.departure)
                    );
                    break;

                case 'status':
                    filteredCards = base.sort((a, b) => {
                        const diff = STATUS_ORDER.indexOf(a.dataset.status) - STATUS_ORDER.indexOf(b.dataset.status);
                        if (diff !== 0) return diff;
                        return a.dataset.departure.localeCompare(b.dataset.departure);
                    });
                    break;

                case 'approved':
                case 'pending':
                case 'cancelled':
                case 'rejected':
                    filteredCards = base
                        .filter(card => card.dataset.status === value)
                        .sort((a, b) => a.dataset.departure.localeCompare(b.dataset.departure));
                    break;

                default:
                    filteredCards = base;
            }

            currentPage = 1;
            renderPage();
        }

        prevBtn.addEventListener('click', () => {
            if (currentPage > 1) {
                currentPage--;
                renderPage();
            }
        });

        nextBtn.addEventListener('click', () => {
            if (currentPage < totalPages()) {
                currentPage++;
                renderPage();
            }
        });

        return applySort;
    }

    // ====== INITIALISATION DES DEUX SECTIONS ======
    const applyUpcomingSort = initSection(upcomingContainer);
    const applyPastSort = initSection(pastContainer);

    // ====== TRI GLOBAL ======
    sortSelect.addEventListener('change', e => {
        const value = e.target.value;

        if (upcomingContainer.style.display !== 'none') {
            applyUpcomingSort(value);
        } else {
            applyPastSort(value);
        }
    });

    // ====== GESTION DU PARAMÈTRE URL ======
    const params = new URLSearchParams(window.location.search);
    const statusFromUrl = params.get('status')?.toLowerCase(); // normalise en minuscules

    showSection('upcoming'); // section par défaut à venir

    if (statusFromUrl && STATUS_ORDER.includes(statusFromUrl)) {
        // applique directement le filtre sur la section visible
        sortSelect.value = statusFromUrl;
        if (upcomingContainer.style.display !== 'none') {
            applyUpcomingSort(statusFromUrl);
        } else {
            applyPastSort(statusFromUrl);
        }
    } else {
        // Tri par défaut si pas de paramètre URL
        sortSelect.value = 'departure';
        sortSelect.dispatchEvent(new Event('change'));
    }

});
