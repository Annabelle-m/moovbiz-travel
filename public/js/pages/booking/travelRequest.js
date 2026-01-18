document.addEventListener('DOMContentLoaded', function () {
    // =============================
    // VARIABLES
    // =============================
    const tripTypeRadios = document.querySelectorAll('input[name="trip_type"]');
    const returnDateGroup = document.getElementById('return_date_group');
    const departureDate = document.getElementById('date_departure');
    const returnDate = document.getElementById('date_return');
    const form = document.getElementById('travelRequestForm');

    // =============================
    // TOGGLE ALLER / RETOUR
    // =============================
    function toggleReturn() {
        const tripType = document.querySelector('input[name="trip_type"]:checked').value;

        if (tripType === 'oneway') {
            // Aller simple : cacher le champ retour et enlever required
            returnDateGroup.classList.add('hidden');
            returnDate.value = '';
            returnDate.removeAttribute('required');
        } else {
            // Aller-retour : afficher le champ retour et le rendre requis
            returnDateGroup.classList.remove('hidden');
            returnDate.setAttribute('required', 'required');
        }
    }

    // Initialisation et écoute du changement de type de voyage
    toggleReturn();
    tripTypeRadios.forEach(radio => radio.addEventListener('change', toggleReturn));

    // =============================
    // LIMITES DES DATES + BLUR
    // =============================
    const today = new Date().toISOString().split('T')[0];

    departureDate.setAttribute('min', today);
    returnDate.setAttribute('min', today);


    departureDate.addEventListener('change', () => {
        returnDate.setAttribute('min', departureDate.value || today);
        if (returnDate.value && returnDate.value < departureDate.value) {
            returnDate.value = '';
        }
        departureDate.blur();
    });


    returnDate.addEventListener('change', () => {
        departureDate.setAttribute('max', returnDate.value || '');
        returnDate.blur();
    });


    // =============================
    // AUTOCOMPLETE VILLES
    // =============================
    const cities = [
        "Paris, (CDG)", "Paris, ORY (France)", "Lyon, LYS", "Marseille, MRS", "Nice (NCE)", "Bordeaux", "Toulouse",
        "Lille", "Nantes", "Strasbourg", "Montpellier", "Reims", "Biarritz", "Rome", "Tokyo", "New-York", "Londres", "Sydney", "Amsterdam", "Kuala Lumpur", "Los Angeles"
    ];

    function setupAutocomplete(inputId, listId) {
        const input = document.getElementById(inputId);
        const list = document.getElementById(listId);

        input.addEventListener('input', function () {
            const val = this.value.toLowerCase();
            list.innerHTML = '';

            if (!val) {
                list.style.display = 'none';
                return;
            }

            const matches = cities.filter(city => city.toLowerCase().startsWith(val));
            if (matches.length === 0) {
                list.style.display = 'none';
                return;
            }

            matches.forEach(city => {
                const li = document.createElement('li');
                li.textContent = city;
                li.addEventListener('click', function () {
                    input.value = city;
                    list.innerHTML = '';
                    list.style.display = 'none';
                });
                list.appendChild(li);
            });

            list.style.display = 'block';
        });

        // Fermeture de la liste au click en dehors
        document.addEventListener('click', function (e) {
            if (!input.contains(e.target) && !list.contains(e.target)) {
                list.style.display = 'none';
            }
        });
    }

    setupAutocomplete('origin', 'origin_list');
    setupAutocomplete('arrival', 'arrival_list');

    // =============================
    // SUBMIT FORMULAIRE
    // =============================
    form.addEventListener('submit', (e) => {
        console.log('Formulaire envoyé normalement vers booking_results.');
    });
});
