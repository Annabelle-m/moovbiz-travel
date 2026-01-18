document.addEventListener('DOMContentLoaded', () => {
    const flash = document.querySelector('.flash-message');
    if (flash) {
        // Faire apparaître la notification
        setTimeout(() => {
            flash.style.opacity = '1';
            flash.style.transform = 'translateX(-50%) translateY(0)'; // glisse vers le bas
        }, 100); // petit délai pour transition

        // Faire disparaître après 3 secondes
        setTimeout(() => {
            flash.style.opacity = '0';
            flash.style.transform = 'translateX(-50%) translateY(50px)'; // glisse vers le bas
            setTimeout(() => flash.remove(), 500); // suppression du DOM
        }, 3000);
    }
});
