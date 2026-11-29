# Benchmark results (github-46300382965)

- Host: Linux 7.0.0-1020-azure x86_64, 4 CPUs
- Each app: 2 CPUs, 2 FrankenPHP workers. PostgreSQL: 1 CPUs. wrk: 1 CPUs, 2 threads, 64 connections.
- 3 rounds of 30s per endpoint, each after a 10s warm-up. Frameworks alternate inside every round.
- Requests/s, p50 and p99 come from the median round; Range is the lowest and highest requests/s; Errors is the total over all rounds.

| Framework | Endpoint | Requests/s | Range | p50 (ms) | p99 (ms) | Errors | Memory (MiB) |
|---|---|---:|---:|---:|---:|---:|---:|
| hexagen | /db | 3285 | 3262–3302 | 18.58 | 30.49 | 0 | 41 |
| hexagen | /json | 7733 | 7634–7745 | 8.18 | 18.19 | 0 | 41 |
| hexagen | /list | 2933 | 2895–2994 | 20.92 | 33.79 | 0 | 41 |
| laravel | /db | 1414 | 1410–1419 | 44.13 | 58.64 | 0 | 97 |
| laravel | /json | 1929 | 1920–1944 | 27.71 | 58.81 | 0 | 94 |
| laravel | /list | 1162 | 1147–1169 | 54.07 | 68.28 | 0 | 97 |
| symfony | /db | 3349 | 3338–3365 | 18.17 | 27.24 | 0 | 46 |
| symfony | /json | 6619 | 6583–6627 | 9.45 | 20.99 | 0 | 43 |
| symfony | /list | 2726 | 2711–2774 | 22.33 | 32.90 | 0 | 46 |
