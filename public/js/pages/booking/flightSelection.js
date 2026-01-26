console.log('flightSelection.js chargé');

document.addEventListener('DOMContentLoaded', () => {

    const selectButtons = document.querySelectorAll('.select-flight');

    const selectedFlightsContainer = document.getElementById('selected-flights');
    const selectedOutbound = document.getElementById('selected-outbound');
    const selectedInbound = document.getElementById('selected-inbound');
    const inboundCard = document.querySelector('[data-type="inbound"]')?.closest('.card');

    const amountInput = document.getElementById('amount');
    const confirmButton = document.querySelector('#booking-form button[type="submit"]');

    const tripTypeInputs = document.querySelectorAll('input[name="trip_type"]');

    let outboundAmount = 0;
    let inboundAmount = 0;

    /* ==========================
       UTILITAIRES
    ========================== */

    const extractCityAndTime = (cell) => {
        const parts = cell.innerText.split('\n');
        return {
            city: parts[0],
            time: parts[1]?.slice(-5) || ''
        };
    };

    const isRoundTrip = () =>
        document.querySelector('input[name="trip_type"]:checked')?.value === 'roundtrip';

    const updateConfirmButton = () => {
        if (isRoundTrip()) {
            confirmButton.disabled = !(outboundAmount > 0 && inboundAmount > 0);
        } else {
            confirmButton.disabled = !(outboundAmount > 0);
        }
    };

    const updateTotal = () => {
        const total = outboundAmount + inboundAmount;
        amountInput.value = total.toFixed(2);
        document.getElementById('selected-total').innerHTML =
            `<h2>Total : ${total > 0 ? total.toFixed(2) + ' €' : '—'}</h2>`;
        updateConfirmButton();
    };

    const resetButtons = (type) => {
        selectButtons.forEach(btn => {
            const row = btn.closest('tr');

            if (row.dataset.type !== type) return;

            // Garde les vols COMPLETS désactivés
            if (parseInt(row.dataset.seats, 10) === 0) return;

            btn.disabled = false;
            btn.classList.remove('btn-secondary');
            btn.classList.add('btn-primary');
        });
    };

    /* ==========================
       INITIAL STATE
    ========================== */
    confirmButton.disabled = true;

    /* ==========================
       SÉLECTION DES VOLS
    ========================== */
    selectButtons.forEach(button => {
        button.addEventListener('click', () => {

            const row = button.closest('tr');
            const type = row.dataset.type;

            const airline = row.children[0].textContent.trim();
            const flightNumber = row.children[1].textContent.trim();
            const travelClass = row.children[4].textContent.trim();
            const priceText = row.children[5].textContent.trim();
            const price = parseFloat(priceText.replace('€', '').replace(',', '.'));

            const departure = extractCityAndTime(row.children[2]);
            const arrival = extractCityAndTime(row.children[3]);

            /* ===== ALLER ===== */
            if (type === 'outbound') {
                outboundAmount = price;

                selectedOutbound.innerHTML = `
                    <h3>Vol aller sélectionné</h3>
                    <p><strong>Départ :</strong> ${departure.city} à ${departure.time}</p>
                    <p><strong>Arrivée :</strong> ${arrival.city} à ${arrival.time}</p>
                    <p><strong>Compagnie :</strong> ${airline}</p>
                    <p><strong>Vol :</strong> ${flightNumber}</p>
                    <p><strong>Classe :</strong> ${travelClass}</p>
                    <p><strong>Prix :</strong> ${priceText}</p>
                    <div class="text-center mt-3">
                        <button class="btn btn-secondary btn-sm remove-outbound">
                            Supprimer ce vol
                        </button>
                    </div>
                `;

                document.getElementById('outboundAirline').value = airline;
                document.getElementById('outboundFlightNumber').value = flightNumber;
                document.getElementById('departureTime').value = departure.time;
                document.getElementById('arrivalTime').value = arrival.time;
            }

            /* ===== RETOUR ===== */
            if (type === 'inbound') {
                inboundAmount = price;

                selectedInbound.innerHTML = `
                    <h3>Vol retour sélectionné</h3>
                    <p><strong>Départ :</strong> ${departure.city} à ${departure.time}</p>
                    <p><strong>Arrivée :</strong> ${arrival.city} à ${arrival.time}</p>
                    <p><strong>Compagnie :</strong> ${airline}</p>
                    <p><strong>Vol :</strong> ${flightNumber}</p>
                    <p><strong>Classe :</strong> ${travelClass}</p>
                    <p><strong>Prix :</strong> ${priceText}</p>
                    <div class="text-center mt-3">
                        <button class="btn btn-secondary btn-sm remove-inbound">
                            Supprimer ce vol
                        </button>
                    </div>
                `;

                document.getElementById('inboundAirline').value = airline;
                document.getElementById('inboundFlightNumber').value = flightNumber;
                document.getElementById('returnTime').value = departure.time;
                document.getElementById('arrivalReturnTime').value = arrival.time;
            }

            updateTotal();
            selectedFlightsContainer.style.display = 'block';

            resetButtons(type);
            button.disabled = true;
            button.classList.replace('btn-primary', 'btn-secondary');

            /* ===== SCROLL ===== */
            if (type === 'outbound' && inboundCard) {
                inboundCard.scrollIntoView({ behavior: 'smooth' });
            }
            if (type === 'inbound') {
                selectedFlightsContainer.scrollIntoView({ behavior: 'smooth' });
            }
        });
    });

    /* ==========================
       SUPPRESSION DES VOLS
    ========================== */
    document.addEventListener('click', (e) => {

        if (e.target.classList.contains('remove-outbound')) {
            selectedOutbound.innerHTML = '<p>Aucun vol sélectionné</p>';
            outboundAmount = 0;
            resetButtons('outbound');
            updateTotal();
            document.querySelector('[data-type="outbound"]').scrollIntoView({ behavior: 'smooth' });
        }

        if (e.target.classList.contains('remove-inbound')) {
            selectedInbound.innerHTML = '<p>Aucun vol sélectionné</p>';
            inboundAmount = 0;
            resetButtons('inbound');
            updateTotal();
            document.querySelector('[data-type="inbound"]').scrollIntoView({ behavior: 'smooth' });
        }
    });

    /* ==========================
       CHANGEMENT TYPE DE TRAJET
    ========================== */
    tripTypeInputs.forEach(input => {
        input.addEventListener('change', () => {
            updateConfirmButton();
        });
    });

});
