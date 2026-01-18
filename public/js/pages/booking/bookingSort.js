document.addEventListener('DOMContentLoaded', () => {

    const sortSelect = document.getElementById('sortSelect');
    const STATUS_ORDER = ['approved', 'pending', 'cancelled', 'rejected'];

    if (!sortSelect) return;

    // ===============================
    //    UTILITAIRES
    // ===============================
    function parseDepartureDate(card) {
        const el = card.querySelector('.reservation-dates');
        if (!el) return 0;

        const match = el.textContent.match(/·\s*(.*?)\s*-/);
        return match ? new Date(match[1]).getTime() : 0;
    }

    function getStatus(card) {
        const el = card.querySelector('.reservation-status');
        return el ? el.classList[1] : '';
    }

    function sortByDeparture(cards) {
        return cards.sort((a, b) =>
            parseDepartureDate(a) - parseDepartureDate(b)
        );
    }

    function sortByStatusThenDeparture(cards) {
        return cards.sort((a, b) => {
            const statusDiff =
                STATUS_ORDER.indexOf(getStatus(a)) -
                STATUS_ORDER.indexOf(getStatus(b));

            if (statusDiff !== 0) return statusDiff;

            return parseDepartureDate(a) - parseDepartureDate(b);
        });
    }

    function applySort(sectionId, listId, value) {
        const section = document.getElementById(sectionId);
        if (!section || section.style.display === 'none') return;

        const list = document.getElementById(listId);
        if (!list) return;

        const cards = Array.from(list.querySelectorAll('.reservation-card'));

        // Reset
        cards.forEach(card => {
            card.style.display = '';
            card.style.opacity = '';
        });

        let visibleCards = [];

        switch (value) {
            case 'departure':
                visibleCards = sortByDeparture(cards);
                break;

            case 'status':
                visibleCards = sortByStatusThenDeparture(cards);
                break;

            case 'approved':
            case 'pending':
            case 'cancelled':
            case 'rejected':
                visibleCards = sortByDeparture(
                    cards.filter(card => getStatus(card) === value)
                );

                cards.forEach(card => {
                    if (getStatus(card) !== value) {
                        card.style.display = 'none';
                    }
                });
                break;

            default:
                visibleCards = cards;
        }

        visibleCards.forEach(card => list.appendChild(card));
    }

    function applySortOnVisibleSection(value) {
        applySort('upcoming-reservations', 'upcomingBookingsList', value);
        applySort('past-reservations', 'pastBookingsList', value);
    }

    // ===============================
    //    TRI VIA SELECT
    // ===============================
    sortSelect.addEventListener('change', () => {
        applySortOnVisibleSection(sortSelect.value);
    });

    // ===============================
    //    TRI VIA URL (?status=approved)
    // ===============================
    const params = new URLSearchParams(window.location.search);
    const statusFromUrl = params.get('status');

    if (statusFromUrl && STATUS_ORDER.includes(statusFromUrl)) {
        sortSelect.value = statusFromUrl;

        // Laisse le DOM se stabiliser (toggle, pagination, etc.)
        setTimeout(() => {
            applySortOnVisibleSection(statusFromUrl);
        }, 50);
    }

});
