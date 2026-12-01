# Authentification par token (JWT + refresh token) – MoovBiz Travel

## Principe

| | Access token | Refresh token |
|---|---|---|
| Format | JWT signé RS256 (Lexik) | chaîne aléatoire opaque (384 bits) |
| Durée | **15 min** | 7 jours glissants, **30 jours max** par session |
| Où | en-tête `Authorization: Bearer …` | cookie `HttpOnly; Secure; SameSite=Strict; Path=/api/auth` |
| Stockage serveur | aucun (stateless) | **haché SHA-256** en base, table `refresh_token` |
| Usage | appeler l'API | obtenir un nouvel access token, **une seule fois** |

L'application web (Twig) garde sa **session + CSRF** actuelle : rien ne change côté pages. Les tokens servent à l'**API** (`/api/**`) et aux futurs microservices : le JWT est signé en RS256, donc un service Java peut le vérifier avec la **clé publique** seule, sans jamais connaître la clé privée.

## Rotation et détection de vol

1. `POST /api/auth/login` → access token + refresh token A.
2. `POST /api/auth/refresh` avec A → nouvel access token + refresh token B ; **A est marqué « utilisé »**.
3. Si A est présenté **de nouveau** (quelqu'un l'a volé et le rejoue) → **toute la famille (A, B, …) est révoquée** : l'utilisateur et l'attaquant sont déconnectés, il faut se reconnecter avec le mot de passe.
4. Verrou en base pendant la rotation : deux requêtes simultanées ne peuvent pas consommer le même token.

## Endpoints

```bash
# Connexion (5 tentatives / 15 min, puis blocage)
curl -i -X POST https://localhost:8000/api/auth/login \
  -H 'Content-Type: application/json' \
  -d '{"email":"camille@exemple.fr","password":"..."}'
# -> {"token_type":"Bearer","access_token":"eyJ...","expires_in":900} + cookie moovbiz_refresh

# Appel protégé
curl https://localhost:8000/api/me -H "Authorization: Bearer $ACCESS"

# Rafraîchir (navigateur : cookie + en-tête X-Requested-With obligatoire)
curl -X POST https://localhost:8000/api/auth/refresh \
  -H 'X-Requested-With: XMLHttpRequest' --cookie "moovbiz_refresh=..."

# Client natif / microservice : recevoir et renvoyer le refresh token dans le corps JSON
curl -X POST .../api/auth/login -H 'X-Refresh-Transport: body' -d '{...}'
curl -X POST .../api/auth/refresh -d '{"refresh_token":"..."}'

# Déconnexion (cet appareil) / partout
curl -X POST .../api/auth/logout --cookie "moovbiz_refresh=..."
curl -X POST .../api/auth/logout-all -H "Authorization: Bearer $ACCESS"
```

Côté navigateur, garder l'access token **en mémoire** (variable JS), jamais dans `localStorage`. Au rechargement de la page : appeler `/api/auth/refresh` (le cookie part tout seul) pour obtenir un nouvel access token.

## Installation

```bash
composer require lexik/jwt-authentication-bundle symfony/rate-limiter
mkdir -p config/jwt
php bin/console lexik:jwt:generate-keypair        # crée config/jwt/private.pem et public.pem
```

1. Copier les fichiers du dossier `src/`, `config/packages/`, `migrations/` dans le projet.
2. Remplacer `config/packages/security.yaml` et `config/services.yaml` (ou fusionner : firewalls `api_login`, `api_refresh`, `api` placés **avant** `main`, et les 3 lignes `access_control` de l'API en premier).
3. Ajouter la route de `config/routes_api_snippet.yaml` à `config/routes.yaml`.
4. Ajouter les variables de `env_snippet.txt` (`JWT_PASSPHRASE` **uniquement** dans `.env.local`) et `/config/jwt/*.pem` dans `.gitignore`.
5. `php bin/console doctrine:migrations:migrate` puis `php bin/console doctrine:migrations:diff` pour vérifier qu'aucune différence ne subsiste avec le schéma.
6. Planifier `php bin/console app:auth:purge-tokens` une fois par jour (cron).

## À brancher dans ton code existant

- **Changement / réinitialisation de mot de passe** et **désactivation d'un compte** : `$refreshTokenManager->revokeAllForUser($user);`
- **Suppression de compte** (utilisateur ou admin) : rien à faire pour les tokens, la clé étrangère `ON DELETE CASCADE` les supprime avec l'utilisateur.
- Ne jamais mettre de donnée sensible dans le JWT (il est lisible par n'importe qui, seulement signé). Il contient `username`, `roles`, `uid`, `cid`, `iat`, `exp`.

## Production

- **HTTPS obligatoire** (sinon le cookie `Secure` n'est pas envoyé). Derrière un proxy (Render, Nginx…), configurer `framework.trusted_proxies` pour que `Request::isSecure()` soit vrai.
- Clé privée + passphrase : variables d'environnement ou Symfony secrets, jamais dans Git. Si elles ont fuité : régénérer la paire (tous les JWT deviennent invalides, c'est voulu).
- L'adresse IP et le User-Agent stockés avec chaque refresh token sont des données personnelles : à citer dans ton registre de traitements, ou supprimer les deux colonnes si tu n'en as pas l'usage.
- Si le front est sur un autre domaine : configurer CORS avec `allow_credentials` et une origine précise (pas `*`), et passer le cookie en `SameSite=None; Secure`.

## Limites connues

- Un access token volé reste valable jusqu'à son expiration (15 min max). C'est le compromis du stateless ; réduire `app.access_token_ttl` si besoin.
- Rien n'a été exécuté dans un vrai projet (pas d'accès au réseau pour `composer`). À tester en local avant de commiter.
