"use strict";

console.log('flightSelection.js chargé');
document.addEventListener('DOMContentLoaded', function () {
  var selectButtons = document.querySelectorAll('.select-flight');
  var selectedFlightsContainer = document.getElementById('selected-flights');
  var selectedOutbound = document.getElementById('selected-outbound');
  var selectedInbound = document.getElementById('selected-inbound');
  var inboundSection = document.querySelector('.card:nth-of-type(2)'); // Champs cachés du formulaire

  var airlineInput = document.getElementById('airline');
  var flightNumberInput = document.getElementById('flightNumber');
  var amountInput = document.getElementById('amount');
  var totalAmount = 0;
  var outboundAmount = 0;
  var inboundAmount = 0;
  selectButtons.forEach(function (button) {
    button.addEventListener('click', function (e) {
      var row = e.target.closest('tr');
      var type = row.dataset.type;
      var airline = row.children[0].textContent.trim();
      var flightNumber = row.children[1].textContent.trim();
      var priceText = row.children[5].textContent.trim(); // Nettoyage du prix "120€" → 120

      var price = parseFloat(priceText.replace('€', '').replace(',', '.'));
      var flightInfo = "\n                <p>\n                    <strong>Compagnie :</strong> ".concat(airline, "<br>\n                    <strong>Vol :</strong> ").concat(flightNumber, "<br>\n                    <strong>D\xE9part :</strong> ").concat(row.children[2].innerHTML, "<br>\n                    <strong>Arriv\xE9e :</strong> ").concat(row.children[3].innerHTML, "<br>\n                    <strong>Classe :</strong> ").concat(row.children[4].textContent, "<br>\n                    <strong>Prix :</strong> ").concat(priceText, "\n                </p>\n            ");

      if (type === 'outbound') {
        selectedOutbound.innerHTML = "<h3>Vol aller s\xE9lectionn\xE9</h3>".concat(flightInfo);
        outboundAmount = price; // Champs backend (OBLIGATOIRES)

        if (airlineInput) airlineInput.value = airline;
        flightNumberInput.value = flightNumber;
      } else if (type === 'inbound') {
        selectedInbound.innerHTML = "<h3>Vol retour s\xE9lectionn\xE9</h3>".concat(flightInfo);
        inboundAmount = price;
      } // Total


      totalAmount = outboundAmount + inboundAmount;
      amountInput.value = totalAmount.toFixed(2);
      document.getElementById('selected-total').innerHTML = "<h2>Total : ".concat(totalAmount.toFixed(2), " \u20AC</h2>"); // Affichage section sélection

      selectedFlightsContainer.style.display = 'block'; // Réinitialise les boutons du même type

      selectButtons.forEach(function (btn) {
        var btnRow = btn.closest('tr');

        if (btnRow.dataset.type === type) {
          btn.disabled = false;
          btn.classList.remove('btn-secondary');
          btn.classList.add('btn-primary');
        }
      }); // Désactive bouton sélectionné

      button.disabled = true;
      button.classList.remove('btn-primary');
      button.classList.add('btn-secondary'); // Scroll intelligent

      if (type === 'outbound' && inboundSection) {
        inboundSection.scrollIntoView({
          behavior: 'smooth'
        });
      } else {
        selectedFlightsContainer.scrollIntoView({
          behavior: 'smooth'
        });
      }
    });
  });
});
document.querySelectorAll('.select-flight').forEach(function (button) {
  button.addEventListener('click', function () {
    var row = this.closest('tr');
    var type = row.dataset.type;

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