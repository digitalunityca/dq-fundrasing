# DQ School Fundraising

Laravel 13 app: Filament admin (EN/FR) on `admin.{root}` and a Livewire storefront per campaign on `{slug}.{root}`.

## Local development (Docker)

The stack is defined in `docker-compose.yml` and `docker/`: `app` (PHP 8.5-FPM), `web` (nginx), `mysql` (8.4), `redis` and `mailpit`.

```bash
cp .env.example .env
brew install mkcert nss   # once per machine
mkcert -install           # once per machine: trusts mkcert's local CA
mkcert -cert-file docker/nginx/certs/local.pem -key-file docker/nginx/certs/local-key.pem \
    dq-fundraising.localhost '*.dq-fundraising.localhost' localhost 127.0.0.1
docker compose up -d --build
docker compose exec app composer install
docker compose exec app php artisan key:generate
docker compose exec app php artisan migrate --seed
docker compose exec app php artisan operations
```

Run every artisan, composer or test command inside the `app` container (`docker compose exec app ...`): it has the PHP extensions the app needs (redis, gd, intl). For a shell in it, use `docker compose exec app zsh` (aliases: `art` for `php artisan`, `pest`; history is kept in `storage/.zsh_history`).

| Service | URL |
| --- | --- |
| Admin | https://admin.dq-fundraising.localhost:8443 (admin@example.com / password) |
| Root site | https://dq-fundraising.localhost:8443 |
| Mailpit | http://localhost:8035 |
| MySQL | 127.0.0.1:33070 (app / password) |

Browsers resolve `*.localhost` to 127.0.0.1 on their own (Chrome, Firefox, Edge), so admin and campaign subdomains such as `admin.dq-fundraising.localhost` or `demo.dq-fundraising.localhost` need no `/etc/hosts` entry or DNS setup. Host ports and the Docker subnet are set in `.env` (`APP_PORT`, `APP_SSL_PORT`, `FORWARD_*`, `DOCKER_SUBNET`).

### HTTPS

nginx serves HTTPS on `APP_SSL_PORT` (8443) with the mkcert certificate in `docker/nginx/certs` (git-ignored, one per machine), and plain HTTP on `APP_PORT` (8090) only redirects to it. Laravel generates https links whenever `APP_URL` starts with `https://`, and trusts the load balancer's forwarded headers, so the same setup works on Laravel Cloud. Session cookies are secure-only (`SESSION_SECURE_COOKIE=true`).

The Google Maps browser key is restricted by HTTP referrer: allow `https://admin.dq-fundraising.localhost:8443/*` for local development.

Stripe can't reach a local site, HTTPS or not. To receive webhooks locally, forward them with the Stripe CLI: `stripe listen --forward-to https://dq-fundraising.localhost:8443/<webhook-path> --skip-verify` (`--skip-verify` because Stripe's CLI doesn't trust the mkcert CA).

## Tests

```bash
docker compose exec app ./vendor/bin/pest
```

Tests run against the `testing` MySQL database, created when the MySQL container is first initialised.

## Conventions

- One Laravel Action per use case in `app/Actions`.
- Roles and permissions are defined in `app/Enums` and synced by the `SyncRolesAndPermissions` action, which a deploy operation runs on every deploy.
- All models use soft deletes; money is stored in cents; buyer personal data and store payment credentials are encrypted. Never rotate `APP_KEY` without `APP_PREVIOUS_KEYS`.
- Atomic commits: one logical change per commit, each leaving the app working with tests passing.
