document.addEventListener("DOMContentLoaded", function() {
    // ===== ALLER =====
    const departureRows = document.querySelectorAll('table tbody tr');
    departureRows.forEach(row => {
        const departureTimeCell = row.querySelector('.departureTime');
        if (!departureTimeCell || departureTimeCell.textContent.trim() === '') {
            row.remove(); 
        }
    });

    // ===== RETOUR =====
    const returnRows = document.querySelectorAll('table tbody tr');
    returnRows.forEach(row => {
        const returnTimeCell = row.querySelector('.returnTime');
        if (!returnTimeCell || returnTimeCell.textContent.trim() === '') {
            row.remove(); 
        }
    });
});
