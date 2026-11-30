# DQ School Fundraising

Laravel 13 app: Filament admin (EN/FR) on `admin.{root}` and a Livewire storefront per campaign on `{slug}.{root}`.

## Local development (Docker)

The stack is defined in `docker-compose.yml` and `docker/`: `app` (PHP 8.5-FPM), `web` (nginx), `mysql` (8.4), `redis` and `mailpit`.

```bash
cp .env.example .env
docker compose up -d --build
docker compose exec app composer install
docker compose exec app php artisan key:generate
docker compose exec app php artisan migrate --seed
docker compose exec app php artisan operations
```

Run every artisan, composer or test command inside the `app` container (`docker compose exec app ...`): it has the PHP extensions the app needs (redis, gd, intl). For a shell in it, use `docker compose exec app zsh` (aliases: `art` for `php artisan`, `pest`; history is kept in `storage/.zsh_history`).

| Service | URL |
| --- | --- |
| Admin | http://admin.dq-fundraising.localhost:8090 (admin@example.com / password) |
| Root site | http://dq-fundraising.localhost:8090 |
| Mailpit | http://localhost:8035 |
| MySQL | 127.0.0.1:33070 (app / password) |

Browsers resolve `*.localhost` to 127.0.0.1 on their own (Chrome, Firefox, Edge), so admin and campaign subdomains such as `admin.dq-fundraising.localhost` or `demo.dq-fundraising.localhost` need no `/etc/hosts` entry or DNS setup. Host ports and the Docker subnet are set in `.env` (`APP_PORT`, `FORWARD_*`, `DOCKER_SUBNET`).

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
