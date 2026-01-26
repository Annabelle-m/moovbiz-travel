console.log('flightSelection.js chargé');

document.addEventListener('DOMContentLoaded', () => {
    const selectButtons = document.querySelectorAll('.select-flight');

    const selectedFlightsContainer = document.getElementById('selected-flights');
    const selectedOutbound = document.getElementById('selected-outbound');
    const selectedInbound = document.getElementById('selected-inbound');
    const inboundSection = document.querySelector('.card:nth-of-type(2)');

    // Champs cachés du formulaire
    const airlineInput = document.getElementById('airline');
    const flightNumberInput = document.getElementById('flightNumber');
    const amountInput = document.getElementById('amount');

    let totalAmount = 0;
    let outboundAmount = 0;
    let inboundAmount = 0;

    selectButtons.forEach(button => {
        button.addEventListener('click', (e) => {
            const row = e.target.closest('tr');
            const type = row.dataset.type;

            const airline = row.children[0].textContent.trim();
            const flightNumber = row.children[1].textContent.trim();
            const priceText = row.children[5].textContent.trim();

            // Nettoyage du prix "120€" → 120
            const price = parseFloat(priceText.replace('€', '').replace(',', '.'));

            const flightInfo = `
                <p>
                    <strong>Compagnie :</strong> ${airline}<br>
                    <strong>Vol :</strong> ${flightNumber}<br>
                    <strong>Départ :</strong> ${row.children[2].innerHTML}<br>
                    <strong>Arrivée :</strong> ${row.children[3].innerHTML}<br>
                    <strong>Classe :</strong> ${row.children[4].textContent}<br>
                    <strong>Prix :</strong> ${priceText}
                </p>
            `;

            if (type === 'outbound') {
                selectedOutbound.innerHTML = `<h3>Vol aller sélectionné</h3>${flightInfo}`;
                outboundAmount = price;

                // Champs backend (OBLIGATOIRES)
                if (airlineInput) airlineInput.value = airline;

                flightNumberInput.value = flightNumber;

            } else if (type === 'inbound') {
                selectedInbound.innerHTML = `<h3>Vol retour sélectionné</h3>${flightInfo}`;
                inboundAmount = price;
            }

            // Total
            totalAmount = outboundAmount + inboundAmount;
            amountInput.value = totalAmount.toFixed(2);

            document.getElementById('selected-total').innerHTML =
                `<h2>Total : ${totalAmount.toFixed(2)} €</h2>`;

            // Affichage section sélection
            selectedFlightsContainer.style.display = 'block';

            // Réinitialise les boutons du même type
            selectButtons.forEach(btn => {
                const btnRow = btn.closest('tr');
                if (btnRow.dataset.type === type) {
                    btn.disabled = false;
                    btn.classList.remove('btn-secondary');
                    btn.classList.add('btn-primary');
                }
            });

            // Désactive bouton sélectionné
            button.disabled = true;
            button.classList.remove('btn-primary');
            button.classList.add('btn-secondary');

            // Scroll intelligent
            if (type === 'outbound' && inboundSection) {
                inboundSection.scrollIntoView({ behavior: 'smooth' });
            } else {
                selectedFlightsContainer.scrollIntoView({ behavior: 'smooth' });
            }
        });
    });
});

document.querySelectorAll('.select-flight').forEach(button => {
    button.addEventListener('click', function () {
        const row = this.closest('tr');
        const type = row.dataset.type;

        if (type === 'outbound') {
            document.getElementById('outboundAirline').value = row.dataset.airline;
            document.getElementById('outboundFlightNumber').value = row.dataset.flightNumber;
            document.getElementById('departureTime').value = row.cells[2].innerText;
            document.getElementById('arrivalTime').value = row.cells[3].innerText;
        }

        document.getElementById('amount').value = row.dataset.amount;

        document.getElementById('selected-flights').style.display = 'block';
    });
});

