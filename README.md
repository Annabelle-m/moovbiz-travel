# MoovBiz Travel

🇫🇷 [Version française](README.fr.md)

Business-travel web application: employees request flights, trains, hotels and cars, administrators validate them, and budgets are allocated and tracked per collaborator.

Built with **PHP 8 / Symfony 6.4**, Doctrine ORM, Twig and **MySQL**.

> Portfolio project, carried out as part of an end-of-year project: from functional analysis to implementation.

## Features

- Search and booking requests for flights (Duffel API in test mode, or simulated), trains, hotels and rental cars (simulated for now)
- Fake payment (Stripe in test mode, or a demo page), ticket by e-mail, cancellation and refund
- Booking lifecycle: pending, approved, rejected, cancelled, upcoming, passed
- Admin back-office: collaborators, invitations, budgets and booking rules
- E-mail notifications (booking confirmation, validation request, invitation)
- Profile page with a read-only budget
- GDPR-friendly account deletion
- Responsive, mobile-first interface

## Two roles

- **Collaborator**: searches and books trips, follows own bookings, sees own budget.
- **Administrator**: invites and manages collaborators, allocates budgets, sets booking rules, validates or rejects bookings.

## Technologies

PHP 8 / Symfony 6.4, Doctrine ORM, Twig, MySQL, HTML / CSS / JavaScript, PHPUnit.

## Quick start

```bash
git clone https://github.com/Annabelle-m/moovbiz-travel.git
cd moovbiz-travel
composer install
cp .env.example .env     # set DATABASE_URL and APP_SECRET
php bin/console doctrine:migrations:migrate
symfony server:start
```

You need PHP 8.4 or 8.5, Composer and MySQL (for example XAMPP with phpMyAdmin).
The full installation guide is in the **[technical documentation](docs/DOCUMENTATION.md)**.

## Documentation

- [Technical documentation](docs/DOCUMENTATION.md): installation, configuration, business rules, security, structure, tests, Git workflow

## Skills developed

- Designing and structuring a web application
- Back-end business rules, validation and security with Symfony
- Responsive front-end and user experience

## Roadmap

- Real train, hotel and car APIs, expense reports
- Notification system
- REST API with JWT authentication
- Java itinerary-planner microservice
- Mobile version

## Author

Annabelle Megy
GitHub: https://github.com/Annabelle-m
