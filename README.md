# deaddrops.me

A map of USB dead drops — the offline, peer-to-peer file-sharing network hidden in walls — mixed with a bit of geocaching.

- Full-screen Leaflet map (Symfony UX Map) on an [OpenFreeMap](https://openfreemap.org) vector basemap (MapLibre GL): white or black depending on the theme, free and without API key.
- Drops imported from an existing public drop database (read-only: nothing is ever sent back).
- Members see the exact position, pictures, hints and history of a drop, can report its status and add their own drops.
- API Platform API (`/api`), sharing the website session.

## Stack

Symfony 8.1, PHP 8.5 (FrankenPHP), MySQL 8.4, Redis, Doctrine ORM, API Platform, Symfony UX (Map/Leaflet, Turbo, Twig components, shadcn kit), Tailwind CSS, Messenger, Scheduler, Mailer.

## Getting started

Everything runs in Docker:

```bash
docker compose up -d --build
```

| Service | What it does |
| --- | --- |
| `php` | the website on http://localhost:8000 (runs the migrations on start) |
| `worker` | async jobs from the Redis queue: emails, imports |
| `scheduler` | pushes the recurring jobs (`src/Schedule.php`) to the Redis queue |
| `tailwind` | rebuilds the CSS when templates change (dev only) |
| `database` | MySQL |
| `redis` | cache, sessions, locks, rate limiters and the Messenger queue |
| `mailer` | Mailpit, catches every email: http://localhost:8025 |

Run commands in the `php` container:

```bash
docker compose exec php bin/console app:deaddrops:import --no-debug   # first import of every drop
```

After changing PHP code used by a worker, restart it: `docker compose restart worker scheduler`.

## Recurring jobs

Declared in `src/Schedule.php` (Symfony Scheduler) and run by the `worker` container through Redis:

| When | Job |
| --- | --- |
| every hour (:17) | import the new drops |
| Sundays 03:30 | refresh every imported drop (their status changes) |
| every night 04:45 | delete expired password reset requests |

`docker compose exec php bin/console debug:scheduler` lists them with their next run.

## Production

```bash
docker compose --env-file .env.prod -f compose.yaml -f compose.prod.yaml up -d --build
```

`.env.prod` provides `MYSQL_PASSWORD`, `PROD_APP_SECRET`, `PROD_MAILER_DSN` and optionally `PROD_DEFAULT_URI`.
With Redis on a unix socket, mount its directory in the containers and set:

```
PROD_REDIS_URL=redis:///var/run/redis/redis.sock
PROD_MESSENGER_TRANSPORT_DSN=redis:///var/run/redis/redis.sock?stream=messages
```

## Tests

```bash
docker compose exec -e APP_ENV=test php bin/console doctrine:migrations:migrate -n
docker compose exec -e APP_ENV=test php bin/phpunit
```

## SEO

- Every page sets its title, description, canonical URL, Open Graph / Twitter tags and schema.org JSON-LD
  (`App\Seo\Seo`, `templates/seo/_head.html.twig`): WebSite, Organization, WebApplication, Place (drops),
  FAQPage, HowTo, CollectionPage and breadcrumbs.
- Drop pages (`/d/{id}`) are rendered by the server, so they are readable without JavaScript. Only public data:
  positions rounded to ~1 km, no address, no hints.
- Content pages: `/about`, `/guide`, `/countries`, `/countries/{code}`. Texts live in `content/` (Markdown and
  YAML), shared by the HTML pages, the JSON-LD and `llms-full.txt`.
- Crawler files: `/robots.txt`, `/sitemap.xml`, `/llms.txt`, `/llms-full.txt`.
- Open Graph images (`/og/{slug}.png`, 1200x630) are drawn with GD (Inter and JetBrains Mono) and cached in
  `var/cache/<env>/og`. Change `OgImageRenderer::VERSION` to regenerate them after a design change.
- The map accepts a position in the URL: `/?lat=48.85&lng=2.35&zoom=12`.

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
