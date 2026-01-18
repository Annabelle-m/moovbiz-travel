import { initPaginationSorter } from '../core/paginationSorter.js';

document.addEventListener('DOMContentLoaded', () => {
    initPaginationSorter({
        container: document.getElementById('bookings-tbody'),
        itemSelector: 'tr',
        rowsPerPage: 5,
        sortSelect: document.getElementById('sortSelect'),
        prevBtn: document.getElementById('prevPage'),
        nextBtn: document.getElementById('nextPage'),
        pageInfo: document.getElementById('pageInfo')
    });
});
