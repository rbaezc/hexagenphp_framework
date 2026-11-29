# Benchmark results (github-46302595119)

- Host: Linux 7.0.0-1018-aws x86_64, 4 CPUs
- Each app: 2 CPUs, 2 FrankenPHP workers. PostgreSQL: 1 CPUs. wrk: 1 CPUs, 2 threads, 64 connections.
- 3 rounds of 30s per endpoint, each after a 10s warm-up. Frameworks alternate inside every round.
- Requests/s, p50 and p99 come from the median round; Range is the lowest and highest requests/s; Errors is the total over all rounds.

| Framework | Endpoint | Requests/s | Range | p50 (ms) | p99 (ms) | Errors | Memory (MiB) |
|---|---|---:|---:|---:|---:|---:|---:|
| hexagen | /db | 4022 | 4010–4030 | 15.30 | 30.90 | 0 | 42 |
| hexagen | /json | 12710 | 12700–12739 | 4.97 | 11.44 | 0 | 41 |
| hexagen | /list | 3570 | 3551–3579 | 17.33 | 29.78 | 0 | 41 |
| laravel | /db | 1529 | 1528–1531 | 41.21 | 54.56 | 0 | 97 |
| laravel | /json | 2229 | 2224–2247 | 25.53 | 53.49 | 0 | 94 |
| laravel | /list | 1287 | 1281–1291 | 49.18 | 59.97 | 0 | 97 |
| symfony | /db | 3422 | 3414–3435 | 18.21 | 28.55 | 0 | 47 |
| symfony | /json | 9847 | 9819–9891 | 6.39 | 14.63 | 0 | 44 |
| symfony | /list | 3007 | 2908–3018 | 20.67 | 30.70 | 0 | 48 |

Versions:

- **hexagen**: php 8.4.28, frankenphp v1.14.0, rbaezc/hexagenphp-framework 2.4.0
- **laravel**: php 8.4.28, frankenphp v1.14.0, laravel/framework 12.74.0, laravel/octane 2.26.0, symfony/http-kernel 7.4.25
- **symfony**: php 8.4.28, frankenphp v1.14.0, doctrine/orm 3.8.0, runtime/frankenphp-symfony 1.0.0, symfony/framework-bundle 7.4.24, symfony/http-kernel 7.4.25
