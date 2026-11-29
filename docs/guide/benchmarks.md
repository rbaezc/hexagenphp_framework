# Benchmarks

HexaGen PHP, Laravel and Symfony, each on FrankenPHP worker mode, on the same machine and measured the same way. The setup is in the repository, so you can run it yourself and check every number.

## Results

[GitHub Actions run 46302595119](https://github.com/rbaezc/hexagenphp_framework/actions/runs/46302595119), 2026-11-29. Requests per second, median of 3 rounds of 30 seconds (higher is better):

| | `/json` | `/db` | `/list` | Memory |
|---|---:|---:|---:|---:|
| **HexaGen PHP 2.4.0** | **12,710** | **4,022** | **3,570** | **41 MiB** |
| Symfony 7.4 + Doctrine ORM 3.8 | 9,847 | 3,422 | 3,007 | 44–48 MiB |
| Laravel 12.74 + Octane 2.26 | 2,229 | 1,529 | 1,287 | 94–97 MiB |

Latency, from the same run (milliseconds, lower is better):

| | `/json` p50 / p99 | `/db` p50 / p99 | `/list` p50 / p99 |
|---|---:|---:|---:|
| HexaGen PHP | 4.97 / 11.44 | 15.30 / 30.90 | 17.33 / 29.78 |
| Symfony | 6.39 / 14.63 | 18.21 / 28.55 | 20.67 / 30.70 |
| Laravel | 25.53 / 53.49 | 41.21 / 54.56 | 49.18 / 59.97 |

No run had a single error. The spread between rounds was under 1% for HexaGen PHP and Laravel, and under 4% for Symfony.

**In short:**
- **Laravel with Octane:** HexaGen PHP handles 5.7 times the requests on the JSON route and 2.6 to 2.8 times on the database routes, with less than half the memory.
- **Symfony:** HexaGen PHP is 18% to 29% faster here, with similar p99 latency.

On an [earlier run on a different runner](https://github.com/rbaezc/hexagenphp_framework/actions/runs/46300382965), the gap to Symfony was smaller: +17% on `/json`, +8% on `/list`, and even (−2%) on `/db`. The Laravel results matched. Both result sets are in [`bench/results/`](https://github.com/rbaezc/hexagenphp_framework/tree/main/bench/results).

## What runs

| Route | Work |
|---|---|
| `/json` | Returns `{"message":"Hello, World!"}`: routing, middleware and the response. |
| `/db` | One row by primary key (random id out of 10,000) through the ORM, as JSON. |
| `/list` | 20 rows through the ORM, as JSON. |

Each app is a fresh project from its official skeleton (`rbaezc/hexagen-app`, `laravel/laravel` plus Octane, `symfony/skeleton` plus `symfony/orm-pack`), with only these three routes added:
- The ORM is each framework's own: HexaORM, Eloquent and Doctrine.
- Debug is off, and each project builds its production caches the way its documentation says.
- The default middleware stays in place. HexaGen PHP runs its global stack. Laravel's routes sit outside the `web` group, but its global middleware runs.

The conditions are identical for all three:
- the image `dunglas/frankenphp:1-php8.4-alpine` (PHP 8.4.28, FrankenPHP 1.14.0) and the same `php.ini` with OPcache;
- 2 CPUs and 2 workers per app, one app at a time;
- PostgreSQL 16 with the same data;
- `wrk` in its own container, with 64 connections and a warm-up before each run.

The [benchmark README](https://github.com/rbaezc/hexagenphp_framework/tree/main/bench#readme) lists every rule, including each framework's worker recycling default.

## Why HexaGen PHP is fast here

- **It boots once.** The kernel, routes and container are built when the worker starts. A request only runs the middleware, the matched controller and the query.
- **Short middleware stack.** The global pipeline is a handful of small middlewares, with no session, cookie or view layer unless you add them.
- **Light ORM.** HexaORM hydrates rows straight into model properties, with no unit of work or identity map to maintain.

## Run it yourself

```bash
git clone https://github.com/rbaezc/hexagenphp_framework
cd hexagenphp_framework/bench
./run.sh
```

You need Docker with Compose v2. Results go to `bench/results/`, with the exact versions under test. You can also start the **Benchmarks** workflow from the repository's Actions tab.

## Caveats

These are synthetic, single-route numbers. They show framework and ORM overhead, not how a real application with business logic, caching and I/O behaves. Results depend on the hardware, so compare frameworks within one run, never across machines.

If you think the setup is unfair to any framework, [open an issue](https://github.com/rbaezc/hexagenphp_framework/issues) or a pull request. The goal is a comparison every community accepts.
