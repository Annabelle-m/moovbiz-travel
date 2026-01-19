document.addEventListener('DOMContentLoaded', () => {

    const upcomingBtn = document.getElementById('upcoming-btn');
    const pastBtn = document.getElementById('past-btn');

    const upcomingContainer = document.getElementById('upcoming-reservations');
    const pastContainer = document.getElementById('past-reservations');

    const toggleContainer = document.querySelector('.toggle-container');

    // Récupérer les icônes
    const upcomingIcon = upcomingBtn.querySelector('img');
    const pastIcon = pastBtn.querySelector('img');

    // Définir les sources des icônes
    const upcomingSrcDefault = upcomingBtn.dataset.srcDefault; 
    const upcomingSrcActive  = upcomingBtn.dataset.srcActive;  
    const pastSrcDefault     = pastBtn.dataset.srcDefault;     
    const pastSrcActive      = pastBtn.dataset.srcActive;      
    
    function switchToUpcoming() {
        upcomingBtn.classList.add('active');
        pastBtn.classList.remove('active');

        upcomingContainer.style.display = 'block';
        pastContainer.style.display = 'none';

        toggleContainer.classList.remove('past-active');

        // 🔹 changer les icônes
        upcomingIcon.src = upcomingSrcActive;
        pastIcon.src = pastSrcDefault;
    }

    function switchToPast() {
        pastBtn.classList.add('active');
        upcomingBtn.classList.remove('active');

        pastContainer.style.display = 'block';
        upcomingContainer.style.display = 'none';

        toggleContainer.classList.add('past-active');

        // 🔹 changer les icônes
        pastIcon.src = pastSrcActive;
        upcomingIcon.src = upcomingSrcDefault;
    }

    upcomingBtn.addEventListener('click', switchToUpcoming);
    pastBtn.addEventListener('click', switchToPast);

    // 🔹 initialisation des icônes au chargement
    switchToUpcoming(); // ou switchToPast() selon la section par défaut
});
