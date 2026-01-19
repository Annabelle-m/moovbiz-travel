"use strict";

console.log('lancement de flightSelection.js');
document.addEventListener('DOMContentLoaded', function () {
  var selectedOutbound = null;
  var selectedInbound = null;
  var buttons = document.querySelectorAll('.select-flight');
  var outboundDiv = document.getElementById('selected-outbound');
  var inboundDiv = document.getElementById('selected-inbound');
  var selectedFlightsDiv = document.getElementById('selected-flights');
  var validateBtn = document.getElementById('validate-selection');
  buttons.forEach(function (button) {
    button.addEventListener('click', function () {
      var row = button.closest('tr');
      var type = row.dataset.type; // Afficher la zone si elle est cachée

      if (selectedFlightsDiv.style.display === 'none') {
        selectedFlightsDiv.style.display = 'block';
      } // Récupérer infos du vol (toutes les cellules sauf le bouton)


      var flightInfo = Array.from(row.children).slice(0, 5).map(function (td) {
        return td.textContent;
      }).join(' | '); // Créer un paragraphe avec bouton supprimer

      var p = document.createElement('p');
      p.innerHTML = "".concat(flightInfo, " <button type=\"button\" class=\"btn btn-danger btn-sm remove-flight\">Supprimer</button>"); // Ajouter selon le type

      if (type === 'outbound') {
        if (selectedOutbound) {
          selectedOutbound.classList.remove('table-success');
        }

        selectedOutbound = row;
        row.classList.add('table-success');
        outboundDiv.innerHTML = "<h3>Vol aller s\xE9lectionn\xE9</h3>";
        outboundDiv.appendChild(p);
      } else if (type === 'inbound') {
        if (selectedInbound) {
          selectedInbound.classList.remove('table-primary');
        }

        selectedInbound = row;
        row.classList.add('table-primary');
        inboundDiv.innerHTML = "<h3>Vol retour s\xE9lectionn\xE9</h3>";
        inboundDiv.appendChild(p);
      } // Bouton supprimer


      p.querySelector('.remove-flight').addEventListener('click', function () {
        p.remove();

        if (type === 'outbound') {
          row.classList.remove('table-success');
          selectedOutbound = null;
          outboundDiv.innerHTML = "<h3>Vol aller s\xE9lectionn\xE9</h3><p>Aucun vol aller s\xE9lectionn\xE9</p>";
        } else {
          row.classList.remove('table-primary');
          selectedInbound = null;
          inboundDiv.innerHTML = "<h3>Vol retour s\xE9lectionn\xE9</h3><p>Aucun vol retour s\xE9lectionn\xE9</p>";
        } // Masquer la div si rien n'est sélectionné


        if (!selectedOutbound && !selectedInbound) {
          selectedFlightsDiv.style.display = 'none';
        }
      });
    });
  }); // Bouton confirmer

  validateBtn.addEventListener('click', function () {
    if (!selectedOutbound) {
      alert('Vous devez sélectionner un vol aller.');
      return;
    }

    var message = "Vol aller s\xE9lectionn\xE9 : ".concat(selectedOutbound.children[1].textContent);

    if (selectedInbound) {
      message += "\nVol retour s\xE9lectionn\xE9 : ".concat(selectedInbound.children[1].textContent);
    }

    alert(message); //  rediriger vers un controller Symfony
  });
});