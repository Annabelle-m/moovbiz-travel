document.addEventListener('DOMContentLoaded', () => {
    let selectedOutbound = null;
    let selectedInbound = null;

    const buttons = document.querySelectorAll('.select-flight');
    const outboundDiv = document.getElementById('selected-outbound');
    const inboundDiv = document.getElementById('selected-inbound');
    const selectedFlightsDiv = document.getElementById('selected-flights');
    const validateBtn = document.getElementById('validate-selection');

    buttons.forEach(button => {
        button.addEventListener('click', () => {
            const row = button.closest('tr');
            const type = row.dataset.type;

            // Afficher la zone si elle est cachée
            if (selectedFlightsDiv.style.display === 'none') {
                selectedFlightsDiv.style.display = 'block';
            }

            // Récupérer infos du vol (toutes les cellules sauf le bouton)
            const flightInfo = Array.from(row.children)
                                    .slice(0,5)
                                    .map(td => td.textContent)
                                    .join(' | ');

            // Créer un paragraphe avec bouton supprimer
            const p = document.createElement('p');
            p.innerHTML = `${flightInfo} <button type="button" class="btn btn-danger btn-sm remove-flight">Supprimer</button>`;

            // Ajouter selon le type
            if (type === 'outbound') {
                if (selectedOutbound) {
                    selectedOutbound.classList.remove('table-success');
                }
                selectedOutbound = row;
                row.classList.add('table-success');
                outboundDiv.innerHTML = `<h3>Vol aller sélectionné</h3>`;
                outboundDiv.appendChild(p);

            } else if (type === 'inbound') {
                if (selectedInbound) {
                    selectedInbound.classList.remove('table-primary');
                }
                selectedInbound = row;
                row.classList.add('table-primary');
                inboundDiv.innerHTML = `<h3>Vol retour sélectionné</h3>`;
                inboundDiv.appendChild(p);
            }

            // Bouton supprimer
            p.querySelector('.remove-flight').addEventListener('click', () => {
                p.remove();
                if (type === 'outbound') {
                    row.classList.remove('table-success');
                    selectedOutbound = null;
                    outboundDiv.innerHTML = `<h3>Vol aller sélectionné</h3><p>Aucun vol aller sélectionné</p>`;
                } else {
                    row.classList.remove('table-primary');
                    selectedInbound = null;
                    inboundDiv.innerHTML = `<h3>Vol retour sélectionné</h3><p>Aucun vol retour sélectionné</p>`;
                }

                // Masquer la div si rien n'est sélectionné
                if (!selectedOutbound && !selectedInbound) {
                    selectedFlightsDiv.style.display = 'none';
                }
            });
        });
    });

    // Bouton confirmer
    validateBtn.addEventListener('click', () => {
        if (!selectedOutbound) {
            alert('Vous devez sélectionner un vol aller.');
            return;
        }

        let message = `Vol aller sélectionné : ${selectedOutbound.children[1].textContent}`;
        if (selectedInbound) {
            message += `\nVol retour sélectionné : ${selectedInbound.children[1].textContent}`;
        }

        alert(message);

        // Envoyer les données au serveur via fetch/AJAX
        // ou rediriger vers un controller Symfony
    });
});
