// Récupérer tous les boutons de sélection de vol
const selectButtons = document.querySelectorAll('.select-flight');
const selectedFlightsDiv = document.getElementById('selected-flights');
const selectedOutboundDiv = document.getElementById('selected-outbound');
const selectedInboundDiv = document.getElementById('selected-inbound');
const validateButton = document.getElementById('validate-selection');

// On simule un nombre de places pour chaque vol (tu peux remplacer par une vraie valeur depuis la BDD)
const flightSeats = {};

// Initialisation des vols avec 5 places disponibles pour l'exemple
document.querySelectorAll('tr[data-type]').forEach(tr => {
    const flightNumber = tr.querySelector('td:nth-child(2)').textContent;
    flightSeats[flightNumber] = 5; // nombre de places dispo
});

// Objet pour stocker les vols sélectionnés
const selectedFlights = {
    outbound: null,
    inbound: null
};

// Fonction pour mettre à jour l'affichage
function updateSelectionDisplay() {
    if (selectedFlights.outbound) {
        selectedOutboundDiv.innerHTML = `<p>${selectedFlights.outbound.airline} - Vol ${selectedFlights.outbound.flightNumber} | ${selectedFlights.outbound.departure} → ${selectedFlights.outbound.arrival} | Prix: €${selectedFlights.outbound.price}</p>`;
    } else {
        selectedOutboundDiv.innerHTML = '<p>Aucun vol aller sélectionné</p>';
    }

    if (selectedFlights.inbound) {
        selectedInboundDiv.innerHTML = `<p>${selectedFlights.inbound.airline} - Vol ${selectedFlights.inbound.flightNumber} | ${selectedFlights.inbound.departure} → ${selectedFlights.inbound.arrival} | Prix: €${selectedFlights.inbound.price}</p>`;
    } else {
        selectedInboundDiv.innerHTML = '<p>Aucun vol retour sélectionné</p>';
    }

    selectedFlightsDiv.style.display = selectedFlights.outbound || selectedFlights.inbound ? 'block' : 'none';
}

// Ajouter l'événement sur tous les boutons
selectButtons.forEach(button => {
    button.addEventListener('click', () => {
        const tr = button.closest('tr');
        const flightNumber = tr.querySelector('td:nth-child(2)').textContent;
        const type = tr.getAttribute('data-type');

        // Vérifier si places dispo
        if (flightSeats[flightNumber] <= 0) {
            alert('Ce vol est complet.');
            return;
        }

        // Récupérer infos du vol
        const flightData = {
            flightNumber: flightNumber,
            airline: tr.querySelector('td:nth-child(1)').textContent,
            departure: tr.querySelector('td:nth-child(3)').textContent,
            arrival: tr.querySelector('td:nth-child(4)').textContent,
            price: tr.querySelector('td:nth-child(5)').textContent
        };

        // Enregistrer la sélection
        if (type === 'outbound') {
            selectedFlights.outbound = flightData;
        } else if (type === 'inbound') {
            selectedFlights.inbound = flightData;
        }

        updateSelectionDisplay();
    });
});

// Confirmer la réservation
validateButton.addEventListener('click', () => {
    if (!selectedFlights.outbound || !selectedFlights.inbound) {
        alert('Veuillez sélectionner un vol aller et un vol retour.');
        return;
    }

    // Décrémenter le nombre de places
    flightSeats[selectedFlights.outbound.flightNumber]--;
    flightSeats[selectedFlights.inbound.flightNumber]--;

    // Si un vol n'a plus de place, on désactive le bouton et affiche Complet
    document.querySelectorAll('tr[data-type]').forEach(tr => {
        const flightNumber = tr.querySelector('td:nth-child(2)').textContent;
        const button = tr.querySelector('.select-flight');

        if (flightSeats[flightNumber] <= 0) {
            button.disabled = true;
            button.textContent = 'Complet';
            button.classList.remove('btn-primary');
            button.classList.add('btn-secondary');
        }
    });

    // Ici tu peux envoyer les données vers Symfony pour enregistrer en BDD
    // Exemple :
    // fetch('/booking/save', {
    //     method: 'POST',
    //     headers: { 'Content-Type': 'application/json' },
    //     body: JSON.stringify(selectedFlights)
    // }).then(...)

    alert('Réservation confirmée !');
    // Réinitialiser la sélection
    selectedFlights.outbound = null;
    selectedFlights.inbound = null;
    updateSelectionDisplay();
});
