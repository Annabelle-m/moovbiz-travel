# MoovBiz Travel

🇬🇧 [English version](README.md)

Application web de voyages d'affaires : les collaborateurs demandent des vols, les administrateurs les valident, et les budgets sont attribués et suivis par collaborateur.

Développée avec **PHP 8 / Symfony 6.4**, Doctrine ORM, Twig et **MySQL**.

> Projet de portfolio réalisé dans le cadre d'un projet de fin d'année : de l'analyse fonctionnelle à la réalisation.

## Fonctionnalités

- Recherche de vols (API Duffel en mode test, ou vols simulés) et demandes de réservation
- Paiement fictif (Stripe en mode test, ou page de démonstration), billet par e-mail, annulation et remboursement
- Cycle de vie d'une réservation : en attente, validée, refusée, annulée, à venir, passée
- Back-office administrateur : collaborateurs, invitations, budgets et règles de réservation
- Notifications par e-mail (confirmation de réservation, demande de validation, invitation)
- Page de profil avec un budget en lecture seule
- Suppression de compte respectueuse du RGPD
- Interface responsive, pensée mobile d'abord

## Deux rôles

- **Collaborateur** : recherche et réserve des vols, suit ses réservations, consulte son budget.
- **Administrateur** : invite et gère les collaborateurs, attribue les budgets, définit les règles de réservation, valide ou refuse les réservations.

## Technologies

PHP 8 / Symfony 6.4, Doctrine ORM, Twig, MySQL, HTML / CSS / JavaScript, PHPUnit.

## Démarrage rapide

```bash
git clone https://github.com/Annabelle-m/moovbiz-travel.git
cd moovbiz-travel
composer install
cp .env.example .env     # renseigner DATABASE_URL et APP_SECRET
php bin/console doctrine:migrations:migrate
symfony server:start
```

Il faut PHP 8.4 ou 8.5, Composer et MySQL (par exemple XAMPP avec phpMyAdmin).
Le guide d'installation complet se trouve dans la **[documentation technique](docs/DOCUMENTATION.fr.md)**.

## Documentation

- [Documentation technique](docs/DOCUMENTATION.fr.md) : installation, configuration, règles métier, sécurité, structure, tests, organisation Git

## Compétences développées

- Conception et structuration d'une application web
- Règles métier, validation et sécurité côté serveur avec Symfony
- Front-end responsive et expérience utilisateur

## Pistes d'évolution

- Réservations de trains et d'hôtels, notes de frais
- Système de notifications
- API REST avec authentification JWT
- Microservice Java de planification d'itinéraire
- Version mobile

## Auteure

Annabelle Megy
GitHub : https://github.com/Annabelle-m
