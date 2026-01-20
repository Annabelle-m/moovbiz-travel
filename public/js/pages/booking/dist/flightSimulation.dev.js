"use strict";

document.addEventListener('DOMContentLoaded', function () {
  // Simulation des vols avec places disponibles
  var flights = []; // tableau qui stockera l'état de chaque vol

  document.querySelectorAll('tr[data-id]').forEach(function (row) {
    var id = row.dataset.id;
    var seats = parseInt(row.dataset.seats); // ajouter data-seats="{{ flight.seats }}" dans ton Twig

    flights.push({
      id: id,
      seatsAvailable: seats,
      row: row
    }); // Si pas de places, désactiver le bouton

    var button = row.querySelector('.select-flight');

    if (seats <= 0) {
      button.disabled = true;
      button.textContent = "Complet";
    }
  }); // Gestion des clics sur "Sélectionner"

  var selectedOutbound = document.getElementById('selected-outbound');
  var selectedInbound = document.getElementById('selected-inbound');
  var selectedTotal = document.getElementById('selected-total');

  function updateTotal() {
    var outboundPrice = selectedOutbound.dataset.price ? parseFloat(selectedOutbound.dataset.price) : 0;
    var inboundPrice = selectedInbound.dataset.price ? parseFloat(selectedInbound.dataset.price) : 0;
    selectedTotal.textContent = "Total : ".concat((outboundPrice + inboundPrice).toFixed(2), " \u20AC");
  }

  document.querySelectorAll('.select-flight').forEach(function (button) {
    button.addEventListener('click', function () {
      var row = button.closest('tr');
      var flightId = row.dataset.id;
      var type = row.dataset.type;
      var flight = flights.find(function (f) {
        return f.id === flightId;
      });

      if (!flight || flight.seatsAvailable <= 0) {
        alert("Plus de places disponibles pour ce vol.");
        return;
      } // Décrémenter les places


      flight.seatsAvailable -= 1; // Si plus de places, désactiver le bouton

      if (flight.seatsAvailable <= 0) {
        button.disabled = true;
        button.textContent = "Complet";
      } // Remplir la section sélectionnée


      var priceText = row.children[5].textContent.replace(/[^0-9.,]/g, '').replace(',', '.');
      var price = parseFloat(priceText);
      var flightInfo = "\n                <p>\n                    Compagnie : ".concat(row.children[0].textContent, " <br>\n                    Vol : ").concat(row.children[1].textContent, " <br>\n                    D\xE9part : ").concat(row.children[2].innerHTML, " <br>\n                    Arriv\xE9e : ").concat(row.children[3].innerHTML, " <br>\n                    Classe : ").concat(row.children[4].textContent, " <br>\n                    Prix : ").concat(row.children[5].textContent, " <br>\n                    Places restantes : ").concat(flight.seatsAvailable, "\n                </p>\n            ");

      if (type === 'outbound') {
        selectedOutbound.innerHTML = "<h3>Vol aller s\xE9lectionn\xE9</h3>".concat(flightInfo);
        selectedOutbound.dataset.price = price;
      } else {
        selectedInbound.innerHTML = "<h3>Vol retour s\xE9lectionn\xE9</h3>".concat(flightInfo);
        selectedInbound.dataset.price = price;
      }

      updateTotal();
    });
  });
});