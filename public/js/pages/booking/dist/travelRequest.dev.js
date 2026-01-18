"use strict";

document.addEventListener('DOMContentLoaded', function () {
  // =============================
  // VARIABLES
  // =============================
  var tripTypeRadios = document.querySelectorAll('input[name="trip_type"]');
  var returnDateGroup = document.getElementById('return_date_group');
  var departureDate = document.getElementById('date_departure');
  var returnDate = document.getElementById('date_return');
  var form = document.getElementById('travelRequestForm'); // =============================
  // TOGGLE ALLER / RETOUR
  // =============================

  function toggleReturn() {
    var tripType = document.querySelector('input[name="trip_type"]:checked').value;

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
  } // Initialisation et écoute du changement de type de voyage


  toggleReturn();
  tripTypeRadios.forEach(function (radio) {
    return radio.addEventListener('change', toggleReturn);
  }); // =============================
  // LIMITES DES DATES + BLUR
  // =============================

  var today = new Date().toISOString().split('T')[0];
  departureDate.setAttribute('min', today);
  returnDate.setAttribute('min', today);
  departureDate.addEventListener('change', function () {
    returnDate.setAttribute('min', departureDate.value || today);

    if (returnDate.value && returnDate.value < departureDate.value) {
      returnDate.value = '';
    }

    departureDate.blur();
  });
  returnDate.addEventListener('change', function () {
    departureDate.setAttribute('max', returnDate.value || '');
    returnDate.blur();
  }); // =============================
  // AUTOCOMPLETE VILLES
  // =============================

  var cities = ["Paris, (CDG)", "Paris, ORY (France)", "Lyon, LYS", "Marseille, MRS", "Nice (NCE)", "Bordeaux", "Toulouse", "Lille", "Nantes", "Strasbourg", "Montpellier", "Reims", "Biarritz", "Rome", "Tokyo", "New-York", "Londres", "Sydney", "Amsterdam", "Kuala Lumpur", "Los Angeles"];

  function setupAutocomplete(inputId, listId) {
    var input = document.getElementById(inputId);
    var list = document.getElementById(listId);
    input.addEventListener('input', function () {
      var val = this.value.toLowerCase();
      list.innerHTML = '';

      if (!val) {
        list.style.display = 'none';
        return;
      }

      var matches = cities.filter(function (city) {
        return city.toLowerCase().startsWith(val);
      });

      if (matches.length === 0) {
        list.style.display = 'none';
        return;
      }

      matches.forEach(function (city) {
        var li = document.createElement('li');
        li.textContent = city;
        li.addEventListener('click', function () {
          input.value = city;
          list.innerHTML = '';
          list.style.display = 'none';
        });
        list.appendChild(li);
      });
      list.style.display = 'block';
    }); // Fermeture de la liste au click en dehors

    document.addEventListener('click', function (e) {
      if (!input.contains(e.target) && !list.contains(e.target)) {
        list.style.display = 'none';
      }
    });
  }

  setupAutocomplete('origin', 'origin_list');
  setupAutocomplete('arrival', 'arrival_list'); // =============================
  // SUBMIT FORMULAIRE
  // =============================

  form.addEventListener('submit', function (e) {
    console.log('Formulaire envoyé normalement vers booking_results.');
  });
});