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
  // LIMITES DES DATES 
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

  var cities = ["Paris, France (CDG)", "Paris, France (ORY)", "Lyon, France (LYS)", "Marseille, France (MRS)", "Nice, France (NCE)", "Bordeaux, France (BOD)", "Toulouse, France (TLS)", "Lille, France (LIL)", "Nantes, France (NTE)", "Strasbourg, France (SXB)", "Montpellier, France (MPL)", "Biarritz, France (BIQ)", "Rome, Italie (FCO)", "Tokyo, Japon (HND)", "New-York, Etats-Unis (JFK)", "Londres, Royaume-Uni (LHR)", "Sydney, Australie (SYD)", "Amsterdam, Pays-Bas (AMS)", "Kuala Lumpur, Indonésie (KUL)", "Los Angeles, Etats-Unis (LAX)", "Istanbul, Turquie, (IST)", "Pékin, Chine (PEK)", "Hong-Kong, Chine (HKG)", "Bangkok, Thailande (BKK)", "Seoul, South Korea (ICN)", "San Francisco, Etats-Unis (SFO)", "Barcelona, Spain (BCN)", "Miami, Etats-Unis (MIA)", "Las Vegas, Etats-Unis (LAS)", "Francfurt, Allemagne (FRA)", "Milan, Italie (MXP)"];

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
        return city.toLowerCase().includes(val);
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

  setupAutocomplete('departureCity', 'departureCity_list');
  setupAutocomplete('arrivalCity', 'arrivalCity_list'); 
  // =============================
  // SUBMIT FORMULAIRE
  // =============================

  form.addEventListener('submit', function (e) {
    console.log('Formulaire envoyé normalement vers booking_results.');
  });
});