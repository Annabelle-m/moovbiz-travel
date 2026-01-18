document.addEventListener('DOMContentLoaded', () => {

    const upcomingBtn = document.getElementById('upcoming-btn');
    const pastBtn = document.getElementById('past-btn');

    const upcomingContainer = document.getElementById('upcoming-reservations');
    const pastContainer = document.getElementById('past-reservations');

    const toggleContainer = document.querySelector('.toggle-container');

    function switchToUpcoming() {
        upcomingBtn.classList.add('active');
        pastBtn.classList.remove('active');

        upcomingContainer.style.display = 'block';
        pastContainer.style.display = 'none';

        toggleContainer.classList.remove('past-active');
    }

    function switchToPast() {
        pastBtn.classList.add('active');
        upcomingBtn.classList.remove('active');

        pastContainer.style.display = 'block';
        upcomingContainer.style.display = 'none';

        toggleContainer.classList.add('past-active');
    }

    upcomingBtn.addEventListener('click', switchToUpcoming);
    pastBtn.addEventListener('click', switchToPast);
});
