# deaddrops.me

A map of USB dead drops — the offline, peer-to-peer file-sharing network hidden in walls — mixed with a bit of geocaching.

- Full-screen Leaflet map (Symfony UX Map), black or white depending on the theme.
- Drops imported from the public [deaddrops.com](https://deaddrops.com/db/) database (read-only: nothing is ever sent back).
- Members see the exact position, pictures, hints and history of a drop, can report its status and add their own drops.
- API Platform API (`/api`), sharing the website session.

## Stack

Symfony 8.1, PHP 8.4+, MySQL 8.4, Doctrine ORM, API Platform, Symfony UX (Map/Leaflet, Turbo, Twig components, shadcn kit), Tailwind CSS, Messenger, Mailer.

## Getting started

```bash
composer install
symfony serve -d          # starts MySQL + Mailpit (Docker), Tailwind watch and the Messenger worker
symfony console doctrine:migrations:migrate -n
symfony console app:deaddrops:import --no-debug   # all drops from deaddrops.com (with pictures)
```

Emails (welcome, new login, password reset) are sent asynchronously and caught by Mailpit: `symfony open:local:webmail`.

Keep the database up to date with the newest drops:

```bash
symfony console app:deaddrops:import --new --no-debug
```

## Tests

```bash
symfony console doctrine:database:create --env=test --if-not-exists
symfony console doctrine:migrations:migrate --env=test -n
symfony php bin/phpunit
```

## API

Docs at `/api`. Anonymous clients get public data and positions rounded to ~1 km.

| Method | Path | Access |
| --- | --- | --- |
| GET | `/api/markers?bbox=west,south,east,north` | public (exact positions for members) |
| GET | `/api/deaddrops/{id}` | public (members-only fields for members) |
| POST | `/api/deaddrops` | members |
| GET, POST | `/api/deaddrops/{id}/reports` | members |
| GET | `/api/me` | members |

Writes are rejected when they come from another site (CSRF), every client is rate limited per IP, and drop creation / status reports are rate limited per user.
