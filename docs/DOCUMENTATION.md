# MoovBiz Travel: technical documentation

🇫🇷 [Version française](DOCUMENTATION.fr.md)

Detailed documentation for developers. For a general presentation of the project, see the [README](../README.md).

## Contents

1. Roles and permissions
2. Getting started (local)
3. Configuration
4. Business rules
5. Security
6. Project structure
7. Tests
8. Git workflow

---

## 1. Roles and permissions

| Role | Can do |
|---|---|
| `ROLE_CONSULTANT` (collaborator) | Search and book flights, trains, hotels and cars, see own bookings, edit own contact details, **see** own budget, delete own account |
| `ROLE_ADMIN` | Everything above, plus: invite and edit users, **allocate budgets**, set booking rules, activate or deactivate accounts, approve or reject bookings, delete any account |

The role hierarchy is `ROLE_ADMIN > ROLE_CONSULTANT > ROLE_USER`.
Only administrators can change a user's budget and the **active account** switch.

---

## 2. Getting started (local)

### Requirements

- PHP 8.4 or 8.5 with `ext-ctype` and `ext-iconv`
- [Composer](https://getcomposer.org/)
- MySQL 8 and phpMyAdmin (for example through **XAMPP**, **Laragon** or **MAMP**)

### Installation

```bash
git clone https://github.com/Annabelle-m/moovbiz-travel.git
cd moovbiz-travel
composer install

cp .env.example .env        # then edit .env (see section 3)
```

1. Start MySQL and open phpMyAdmin.
2. Create an empty database named `moovbiz_travel` (collation `utf8mb4_general_ci`).
3. Create the tables:

```bash
php bin/console doctrine:migrations:migrate
```

> Database previously created with `doctrine:schema:update`: run once `php bin/console doctrine:migrations:sync-metadata-storage`, then `php bin/console doctrine:migrations:version --add --all` to record the migrations as applied, provided the tables are up to date.

4. Start the application:

```bash
symfony server:start        # or: php -S localhost:8000 -t public
```

5. Load the demo data, **in development only** (the command empties the database set in `DATABASE_URL`: never run it on the online one): `php bin/console doctrine:fixtures:load`. The password of every account is `Voyage-Demo-2026!`.

   | E-mail | Profile |
   |---|---|
   | `admin@moovbiz.test` | Administrator |
   | `camille@moovbiz.test` | €3,000 budget, validation on every booking |
   | `hugo@moovbiz.test` | €1,000 budget, automatic validation up to €300 |


---

## 3. Configuration

`.env` is **not tracked by Git** (it holds secrets). Copy `.env.example` and fill in:

| Variable | Description |
|---|---|
| `APP_ENV` | `dev` locally, `prod` in production |
| `APP_SECRET` | Long random string (e.g. `php -r "echo bin2hex(random_bytes(32));"`) |
| `DATABASE_URL` | e.g. `mysql://root:@127.0.0.1:3306/moovbiz_travel?serverVersion=8.0&charset=utf8mb4` |
| `MESSENGER_TRANSPORT_DSN` | Messenger transport (default: Doctrine) |
| `MAILER_DSN` | Mail transport (use a local catcher such as Mailpit in development) |
| `DUFFEL_TOKEN` | Optional: Duffel test token (`duffel_test_...`), from an account billed in euros. Empty: simulated flights |
| `STRIPE_SECRET_KEY` | Optional: Stripe test secret key (`sk_test_...`). Empty: demo payment page |

| `TRUSTED_PROXIES` | Production only: `REMOTE_ADDR` when the host ends HTTPS in front of the application (Vercel) |

Never commit real credentials. Put machine-specific values in `.env.local`.

### Deployment (Vercel)

Vercel builds the `Dockerfile` (FrankenPHP) each time `main` changes and gives every pull request its own preview. The variables above are set in the Vercel project, never in Git. The container keeps no files, so sessions are stored in the database. Run the migrations **before** deploying a version that needs them.

---

## 4. Business rules

### Passwords (CNIL-style policy)

A password must contain at least **12 characters**, with a lowercase letter, an uppercase letter, a digit and a special character, and must not contain the user's first name, last name or e-mail. The rule lives in `App\Security\PasswordPolicy`, exposed as the `StrongPassword` validator constraint and used on registration and password reset.

### Unique e-mail

An e-mail address can only be linked to one account (`UniqueEntity` on `User`). The admin invitation form checks availability live (`GET /admin/user/email-exists`) and the server re-checks on submit.

### Invitations

An administrator invites a collaborator by e-mail. The collaborator receives a link, valid **48 hours**, to choose their own password. No temporary password is ever sent.

### Account deletion (GDPR)

`App\Service\AccountDeletionService` erases personal data and **anonymises** the row so that bookings keep a valid reference (accounting records can be retained for the legal period). Upcoming bookings are cancelled. The last active administrator cannot be deleted.

- A user deletes their own account from **Profile**, after confirming their password.
- An administrator can delete any account from the user page.

### Budget and booking validation

Per user, an administrator sets:

- **Budget**: allocated yearly amount (read-only for the user). A booking above the remaining budget is refused. Pending bookings count; rejected and cancelled ones are given back. A budget of 0 means "not set" and is not checked.
- **Trip cap**: maximum amount of a single trip
- **Validation on every booking**: enabled by default
- **Automatic validation threshold**: only when the switch above is off; bookings up to this amount are approved automatically

The threshold can **never exceed the trip cap**. This is validated in the browser and again on the server (`BookingApprovalPolicy::validateSettings`). A booking above the trip cap is refused.

The cap and the budget do not block bookings made by an administrator. The server also refuses a past departure date and a return before the outbound trip.

### Flights, trains, hotels and cars

The booking page has one tab per type (`TripType`). The four types share the search, the approval rules, the payment and the cancellation. Trains, hotels and cars are simulated for now; plugging in a real supplier means writing a `TravelProvider`. A hotel is priced per night, a car per day.

For flights, `TravelSearch` asks Duffel when a test token is set. Without a token, or when Duffel is down, it shows simulated flights and the page says so. Offers stay in the server session for 20 minutes: the browser only sends back an offer id, never a price. The cities on offer are in `AirportCatalog`.

### Fake payment and ticket

An approved booking is paid from its page, before departure, by the traveller or an administrator of their company:

1. The price is asked again. If it went up, it is shown before any payment, and the cap, budget and approval rules apply again.
2. The payment goes through Stripe Checkout in test mode, or the demo page when no key is set. On return, the server checks the payment with Stripe.
3. The ticket is ordered and sent by e-mail. If the order fails, the payment is refunded.

Cancelling a paid booking cancels the ticket and refunds the payment. Deleting an account does the same for its upcoming trips.

Live keys (`duffel_live_...`, `sk_live_...`) are ignored: the application can neither buy a real ticket nor charge a real card. The traveller's identity is erased from the booking once the ticket is issued.

---

## 5. Security

- Session-based authentication with a custom authenticator, CSRF protection and remember-me
- Inactive accounts and accounts that must still choose a password cannot sign in
- Role-based access control (`access_control` and `#[IsGranted]`)
- Secrets are kept out of Git (`.env`, `config/jwt/*.pem`)

### JWT and refresh tokens (optional branch)

A stateless API layer (short-lived access token + rotating refresh token in an `HttpOnly` cookie) is available on the **`feat/jwt-refresh-tokens`** branch. It is not merged into `main` because it requires new Composer packages. See `docs/AUTH_JWT.md` on that branch (written in French).

---

## 6. Project structure

```
src/<Feature>/       Account, Booking, Budget, Dashboard, Home, Payment, Security, Shared, Travel
  Controller/        HTTP only: reads the request, calls a service, renders
  Service/           Business rules and use cases
  Repository/        Doctrine queries
  Model/             Value objects (travel offer, traveller, payment session)
  Entity/ Enum/ Exception/ Form/ Validator/
src/Shared/Constant/ Role, FlashType, CsrfToken, Routes, Limit, Template (no magic strings or numbers)
migrations/          Doctrine migrations (MySQL)
templates/           Twig: layout/ (app shell, public), components/ (ui macros, modal, lists)
assets/css/base/     variables.css (all design tokens) and globals.css (mb-* components)
assets/css/home/     Landing page styles
public/js/           Small page scripts driven by data attributes
tests/               PHPUnit tests
```

Flow: Controller -> Service -> Repository. Colours, fonts, sizes and spacing live only in `variables.css`; changing a token restyles the whole app. Layout is mobile-first (mobile < 768px, tablet 768-1023px, desktop >= 1024px) on top of Bootstrap 5.

---

## 7. Tests

```bash
composer install
php bin/phpunit
```

The tests also run on GitHub for every pull request (`.github/workflows/tests.yml`). They use the `moovbiz_travel_test` database, created once with `php bin/console doctrine:database:create --env=test`.

The tests never call Duffel or Stripe: `tests/Support/FakeApis.php` plays their answers.

Unit tests cover the password policy, the account deletion safeguards and the booking approval rules.

---

## 8. Git workflow

Features are developed on `feat/*` branches with small, descriptive commits, then merged into `main`:

| Branch | Content |
|---|---|
| `feat/password-policy` | CNIL-style password policy |
| `feat/unique-email-and-invitation` | Unique e-mail, invitation by e-mail |
| `feat/delete-account` | GDPR account deletion |
| `feat/admin-only-account-status` | Admin-only active switch |
| `feat/budget-validation-rules` | Trip cap, validation switch, threshold |
| `feat/ui-refonte` | Design layer |
| `feat/jwt-refresh-tokens` | JWT + refresh tokens (not merged) |
