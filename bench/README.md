# Benchmarks

HexaGen PHP, Laravel and Symfony on the same server, measured the same way. Everything here is in the repository, so you can run it yourself and check the numbers.

```bash
cd bench
./run.sh
```

Requirements: Docker with Compose v2 and Bash. Results are written to `results/<date>.md` and `results/<date>.csv`.

## What is compared

| | Framework | ORM | Worker |
|---|---|---|---|
| HexaGen PHP | `rbaezc/hexagen-app` ^1.0 (framework ^2.3) | HexaORM | FrankenPHP worker, `public/index.php` |
| Laravel | `laravel/laravel` ^12 + Octane ^2 | Eloquent | `php artisan octane:frankenphp` |
| Symfony | `symfony/skeleton` 7.4 + `symfony/orm-pack` | Doctrine ORM | FrankenPHP worker, `runtime/frankenphp-symfony` |

Each app is a fresh project from its official skeleton, with only the three routes added. The code for each is in `hexagen/`, `laravel/` and `symfony/`.

## Endpoints

| Route | Work |
|---|---|
| `/json` | Returns `{"message":"Hello, World!"}`. Measures routing, middleware and the response. |
| `/db` | Loads one row by primary key (random id from 1 to 10,000) through the ORM and returns it as JSON. |
| `/list` | Loads 20 rows through the ORM, ordered by id, and returns them as JSON. |

The `items` table and its 10,000 rows are created by `db/init.sql`, so the database is identical for every framework.

## Rules

- **Same runtime.** Every app runs on `dunglas/frankenphp:1-php8.4-alpine` with the same `php.ini` (OPcache on, `validate_timestamps=0`, no Xdebug).
- **Same resources.** Each app gets 4 CPUs, 2 GB of RAM and 4 workers. PostgreSQL 16 gets 2 CPUs, and `wrk` 2 CPUs in its own container. The apps run one at a time.
- **Production mode.** Debug off and caches built the way each project documents:
  - HexaGen PHP: `config:cache`.
  - Laravel: `php artisan optimize`.
  - Symfony: `composer dump-env prod` and `cache:warmup`.
  - All three: a classmap-authoritative autoloader.
- **Default middleware.** No framework has its middleware stripped.
  - HexaGen PHP runs its global stack: security headers, CORS, telemetry and maintenance mode.
  - Laravel's routes are outside the `web` group, so they skip sessions, cookies and CSRF, but its global middleware runs.
  - Symfony runs its default kernel listeners.
- **Default worker recycling.**
  - HexaGen PHP restarts a worker every 1,000 requests.
  - Octane restarts a worker every 500 requests.
  - The Symfony runtime does not restart workers.
- **Warm-up and rounds.** Each endpoint gets 10 seconds of load that is not recorded, followed by a 30-second measured run with 64 connections. This repeats for 3 rounds, with the frameworks alternating inside each round so a slow moment on the host does not hit only one of them. The report shows the median round and the range.

Each report lists the exact PHP, FrankenPHP and package versions under test. The script reports requests per second, p50 and p99 latency, errors (non-2xx responses and socket errors), and the app container's memory after each run.

## Tuning a run

| Variable | Default | |
|---|---|---|
| `FRAMEWORKS` | `hexagen laravel symfony` | Which apps to run |
| `ROUNDS` | `3` | Rounds per endpoint; the median is reported |
| `ENDPOINTS` | `json db list` | Which routes to measure |
| `DURATION` / `WARMUP` | `30s` / `10s` | Measured run and warm-up |
| `CONNECTIONS` / `THREADS` | `64` / `2` | `wrk` settings |
| `WORKERS` | `4` | FrankenPHP workers per app |
| `CACHE` | `0` | `1` reuses the built images instead of installing the latest releases |
| `APP_CPUS` / `DB_CPUS` / `LOADER_CPUS` | `4` / `2` / `2` | CPU limits |

## On GitHub Actions

The [Benchmarks workflow](../.github/workflows/bench.yml) runs the same script on a standard Linux runner. Start it from the Actions tab; the table appears in the job summary and the CSV is attached as an artifact. Runners have 4 vCPUs, so it uses 2 CPUs and 2 workers per app, 1 CPU for PostgreSQL and 1 for `wrk`. Runners are shared machines, so expect some noise between runs.

## Caveats

These are synthetic, single-endpoint numbers. They show framework overhead and ORM cost, not how a real application behaves. Results depend on the host, so compare frameworks within one run, never across machines. If you think a setup is unfair to one framework, open an issue or a pull request; the goal is a comparison every community accepts.
