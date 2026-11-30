# DQ School Fundraising

Laravel 13 app: Filament admin (EN/FR) on `admin.{root}` and a Livewire storefront per campaign on `{slug}.{root}`.

## Local development (Docker / Sail)

```bash
cp .env.example .env
composer install
./vendor/bin/sail up -d
./vendor/bin/sail artisan key:generate
./vendor/bin/sail artisan migrate --seed
./vendor/bin/sail artisan operations
```

| Service | URL |
| --- | --- |
| Admin | http://admin.dq-fundraising.localhost:8090 (admin@example.com / password) |
| Root site | http://dq-fundraising.localhost:8090 |
| Mailpit | http://localhost:8035 |
| MySQL | 127.0.0.1:33070 (sail / password) |

Browsers resolve `*.localhost` to 127.0.0.1 on their own (Chrome, Firefox, Edge), so admin and campaign subdomains such as `admin.dq-fundraising.localhost` or `demo.dq-fundraising.localhost` need no `/etc/hosts` entry or DNS setup. Host ports and the Docker subnet are set in `.env` (`APP_PORT`, `FORWARD_*`, `SAIL_SUBNET`).

## Tests

```bash
./vendor/bin/sail pest
```

Tests run against the `testing` MySQL database created by the Sail MySQL container.

## Conventions

- One Laravel Action per use case in `app/Actions`.
- Roles and permissions are defined in `app/Enums` and synced by the `SyncRolesAndPermissions` action, which a deploy operation runs on every deploy.
- All models use soft deletes; money is stored in cents; buyer personal data and store payment credentials are encrypted. Never rotate `APP_KEY` without `APP_PREVIOUS_KEYS`.
- Atomic commits: one logical change per commit, each leaving the app working with tests passing.
