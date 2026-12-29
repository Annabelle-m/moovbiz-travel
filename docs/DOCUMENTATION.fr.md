# MoovBiz Travel : documentation technique

🇬🇧 [English version](DOCUMENTATION.md)

Documentation détaillée pour les développeurs. Pour une présentation générale du projet, voir le [README](../README.fr.md).

## Sommaire

1. Rôles et droits
2. Démarrage en local
3. Configuration
4. Règles métier
5. Sécurité
6. Structure du projet
7. Tests
8. Organisation Git

---

## 1. Rôles et droits

| Rôle | Peut faire |
|---|---|
| `ROLE_CONSULTANT` (collaborateur) | Rechercher et réserver des vols, trains, hôtels et voitures, voir ses réservations, modifier ses coordonnées, **voir** son budget, supprimer son compte |
| `ROLE_ADMIN` | Tout ce qui précède, plus : inviter et modifier les utilisateurs, **attribuer les budgets**, définir les règles de réservation, activer ou désactiver les comptes, valider ou refuser les réservations, supprimer n'importe quel compte |

La hiérarchie des rôles est `ROLE_ADMIN > ROLE_CONSULTANT > ROLE_USER`.
Seuls les administrateurs peuvent modifier le budget d'un utilisateur et l'interrupteur **compte actif**.

---

## 2. Démarrage en local

### Prérequis

- PHP 8.4 ou 8.5 avec `ext-ctype` et `ext-iconv`
- [Composer](https://getcomposer.org/)
- MySQL 8 et phpMyAdmin (par exemple avec **XAMPP**, **Laragon** ou **MAMP**)

### Installation

```bash
git clone https://github.com/Annabelle-m/moovbiz-travel.git
cd moovbiz-travel
composer install

cp .env.example .env        # puis modifier .env (voir section 3)
```

1. Démarrer MySQL et ouvrir phpMyAdmin.
2. Créer une base vide nommée `moovbiz_travel` (interclassement `utf8mb4_general_ci`).
3. Créer les tables :

```bash
php bin/console doctrine:migrations:migrate
```

> Base créée auparavant avec `doctrine:schema:update` : lancer une seule fois `php bin/console doctrine:migrations:sync-metadata-storage` puis `php bin/console doctrine:migrations:version --add --all` pour déclarer les migrations déjà appliquées, à condition que les tables soient à jour.

4. Lancer l'application :

```bash
symfony server:start        # ou : php -S localhost:8000 -t public
```

5. Charger les données de démonstration, **en développement seulement** (la commande vide la base indiquée par `DATABASE_URL` : ne jamais la lancer sur la base en ligne) : `php bin/console doctrine:fixtures:load`. Le mot de passe de tous les comptes est `Voyage-Demo-2026!`.

   | E-mail | Profil |
   |---|---|
   | `admin@moovbiz.test` | Administratrice |
   | `camille@moovbiz.test` | Budget de 3 000 €, validation à chaque réservation |
   | `hugo@moovbiz.test` | Budget de 1 000 €, validation automatique jusqu'à 300 € |


---

## 3. Configuration

`.env` n'est **pas suivi par Git** (il contient des secrets). Copier `.env.example` et renseigner :

| Variable | Description |
|---|---|
| `APP_ENV` | `dev` en local, `prod` en production |
| `APP_SECRET` | Longue chaîne aléatoire (par ex. `php -r "echo bin2hex(random_bytes(32));"`) |
| `DATABASE_URL` | par ex. `mysql://root:@127.0.0.1:3306/moovbiz_travel?serverVersion=8.0&charset=utf8mb4` |
| `MESSENGER_TRANSPORT_DSN` | Transport Messenger (par défaut : Doctrine) |
| `MAILER_DSN` | Transport des e-mails (en développement, utiliser un outil local comme Mailpit) |
| `DUFFEL_TOKEN` | Facultatif : jeton de test Duffel (`duffel_test_...`), avec un compte facturé en euros. Vide : vols simulés |
| `STRIPE_SECRET_KEY` | Facultatif : clé secrète de test Stripe (`sk_test_...`). Vide : page de paiement de démonstration |

Ne jamais commiter de vrais identifiants. Les valeurs propres à une machine vont dans `.env.local`.

### Déploiement (Vercel)

Vercel construit le `Dockerfile` (FrankenPHP) à chaque changement de `main` et donne un aperçu à chaque pull request. En plus des variables ci-dessus, `TRUSTED_PROXIES` vaut `REMOTE_ADDR` en production. Les variables sont dans le projet Vercel, jamais dans Git. Le conteneur ne garde aucun fichier : les sessions sont donc en base de données. Lancer les migrations **avant** de déployer une version qui en a besoin.

---

## 4. Règles métier

### Mots de passe (politique de type CNIL)

Un mot de passe doit contenir au moins **12 caractères**, avec une minuscule, une majuscule, un chiffre et un caractère spécial, et ne doit pas contenir le prénom, le nom ou l'e-mail de l'utilisateur. La règle se trouve dans `App\Security\PasswordPolicy`, exposée par la contrainte de validation `StrongPassword`, et utilisée à l'inscription et à la réinitialisation du mot de passe.

### E-mail unique

Une adresse e-mail ne peut être liée qu'à un seul compte (`UniqueEntity` sur `User`). Le formulaire d'invitation vérifie la disponibilité en direct (`GET /admin/user/email-exists`) et le serveur revérifie à l'envoi.

### Invitations

Un administrateur invite un collaborateur par e-mail. Le collaborateur reçoit un lien, valable **48 heures**, pour choisir lui-même son mot de passe. Aucun mot de passe temporaire n'est envoyé.

### Suppression de compte (RGPD)

`App\Service\AccountDeletionService` efface les données personnelles et **anonymise** la ligne, afin que les réservations gardent une référence valide (les pièces comptables peuvent être conservées pendant la durée légale). Les réservations à venir sont annulées. Le dernier administrateur actif ne peut pas être supprimé.

- Un utilisateur supprime son propre compte depuis **Profil**, après confirmation de son mot de passe.
- Un administrateur peut supprimer n'importe quel compte depuis la page de l'utilisateur.

### Budget et validation des réservations

Pour chaque utilisateur, un administrateur définit :

- **Budget** : montant annuel alloué (en lecture seule pour l'utilisateur). Une réservation qui dépasse le budget restant est refusée. Les réservations en attente comptent ; celles refusées ou annulées sont rendues. Un budget à 0 signifie « non défini » et n'est pas contrôlé.
- **Plafond par voyage** : montant maximal d'un seul voyage
- **Validation à chaque réservation** : activée par défaut
- **Seuil de validation automatique** : uniquement quand l'interrupteur précédent est désactivé ; les réservations jusqu'à ce montant sont validées automatiquement

Le seuil ne peut **jamais dépasser le plafond par voyage**. Cette règle est contrôlée dans le navigateur, puis de nouveau côté serveur (`BookingApprovalPolicy::validateSettings`). Une réservation au-dessus du plafond est refusée.

Le plafond et le budget ne bloquent pas les réservations faites par un administrateur. Le serveur refuse aussi une date de départ passée et un retour avant l'aller.

### Vols, trains, hôtels et voitures

La page de réservation a un onglet par type (`TripType`). Les quatre types partagent la recherche, les règles de validation, le paiement et l'annulation. Les trains, hôtels et voitures sont simulés pour l'instant ; brancher un vrai fournisseur revient à écrire un `TravelProvider`. Un hôtel est facturé à la nuit, une voiture à la journée.

Pour les vols, `TravelSearch` interroge Duffel quand un jeton de test est présent. Sans jeton, ou si Duffel ne répond pas, il affiche des vols simulés et la page le signale. Les offres restent dans la session du serveur pendant 20 minutes : le navigateur ne renvoie que l'identifiant de l'offre, jamais un prix. Les villes proposées sont dans `AirportCatalog`.

### Paiement fictif et billet

Une réservation validée se paie depuis sa page, avant le départ, par le voyageur ou un administrateur de sa société :

1. Le prix est redemandé. S'il a augmenté, il est affiché avant tout paiement et les règles de plafond, de budget et de validation s'appliquent de nouveau.
2. Le paiement passe par Stripe Checkout en mode test, ou par la page de démonstration si aucune clé n'est configurée. Au retour, le serveur vérifie le paiement auprès de Stripe.
3. Le billet est commandé et envoyé par e-mail. Si la commande échoue, le paiement est remboursé.

Annuler une réservation payée annule le billet et rembourse le paiement. Supprimer un compte fait de même pour ses voyages à venir.

Les clés réelles (`duffel_live_...`, `sk_live_...`) sont ignorées : l'application ne peut ni acheter un vrai billet ni débiter une vraie carte. L'identité du voyageur est effacée de la réservation une fois le billet émis.

---

## 5. Sécurité

- Authentification par session avec un authenticator personnalisé, protection CSRF et « se souvenir de moi »
- Les comptes inactifs, et ceux qui doivent encore choisir leur mot de passe, ne peuvent pas se connecter
- Contrôle d'accès par rôles (`access_control` et `#[IsGranted]`)
- Les secrets restent hors de Git (`.env`, `config/jwt/*.pem`)

### JWT et refresh tokens (branche optionnelle)

Une couche API sans état (jeton d'accès de courte durée + refresh token rotatif dans un cookie `HttpOnly`) est disponible sur la branche **`feat/jwt-refresh-tokens`**. Elle n'est pas fusionnée dans `main`, car elle demande de nouveaux paquets Composer. Voir `docs/AUTH_JWT.md` sur cette branche (rédigé en français).

---

## 6. Structure du projet

```
src/<Feature>/       Account, Booking, Budget, Dashboard, Home, Payment, Security, Shared, Travel
  Controller/        HTTP uniquement : lit la requête, appelle un service, affiche
  Service/           Règles métier et cas d'usage
  Repository/        Requêtes Doctrine
  Model/             Objets de valeur (offre de voyage, voyageur, session de paiement)
  Entity/ Enum/ Exception/ Form/ Validator/
src/Shared/Constant/ Role, FlashType, CsrfToken, Routes, Limit, Template (plus de magic strings ni de magic numbers)
migrations/          Migrations Doctrine (MySQL)
templates/           Twig : layout/ (shell applicatif, public), components/ (macros ui, modale, listes)
assets/css/base/     variables.css (tous les tokens de design) et globals.css (composants mb-*)
assets/css/home/     Styles de la page d'accueil
public/js/           Petits scripts pilotés par des attributs data
tests/               Tests PHPUnit
```

Flux : Controller -> Service -> Repository. Couleurs, polices, tailles et espacements ne vivent que dans `variables.css` : modifier un token restyle toute l'application. Mise en page mobile-first (mobile < 768px, tablette 768-1023px, desktop >= 1024px) sur Bootstrap 5.

---

## 7. Tests

```bash
composer install
php bin/phpunit
```

Les tests se lancent aussi sur GitHub à chaque pull request (`.github/workflows/tests.yml`). Ils utilisent la base `moovbiz_travel_test`, à créer une fois avec `php bin/console doctrine:database:create --env=test`.

Les tests n'appellent jamais Duffel ni Stripe : `tests/Support/FakeApis.php` joue leurs réponses.

Les tests unitaires couvrent la politique de mot de passe, les garde-fous de suppression de compte et les règles d'approbation des réservations.

---

## 8. Organisation Git

Les fonctionnalités sont développées sur des branches `feat/*` avec de petits commits explicites, puis fusionnées dans `main` :

| Branche | Contenu |
|---|---|
| `feat/password-policy` | Politique de mot de passe de type CNIL |
| `feat/unique-email-and-invitation` | E-mail unique, invitation par e-mail |
| `feat/delete-account` | Suppression de compte RGPD |
| `feat/admin-only-account-status` | Interrupteur « actif » réservé aux admins |
| `feat/budget-validation-rules` | Plafond par voyage, interrupteur de validation, seuil |
| `feat/ui-refonte` | Couche de design |
| `feat/jwt-refresh-tokens` | JWT + refresh tokens (non fusionnée) |
