# Changelog

## v2.5.0 — 2026-11-29

### Added
- **`make:grpc Slice`.** Creates the slice's `.proto` contract (`Proto/<slice>.proto`) and a typed handler (`Controller/<Slice>GrpcController.php`). When the slice has a model, the handler looks the row up and answers `not_found` when it is missing. The command runs `protoc` when it is installed, and otherwise prints the exact command. Generated classes go to `generated/Proto/` under the `Proto\` namespace. The command warns when `google/protobuf` or the autoload entry is missing.
- **Connect and gRPC-Web, in pure PHP.** With `GRPC_ENABLED=true`, the same service class answers Connect (`application/proto` and `application/json`), gRPC-Web (binary, `+json` and `-text`) and gRPC. No extension, Go toolchain or proxy is needed. Verified with the official connect-go client in every protocol and codec. Connect calls also work with plain `curl`.
- **Typed service methods.** `Search(SearchRequest $request): SearchReply` with `google/protobuf` classes: the framework decodes and encodes binary protobuf or JSON, depending on the client. Methods typed `string` keep working. A parameter typed `Request` receives the HTTP request.
- `HexaGen\Core\Rpc\RpcException` and the `Code` enum, to answer with a status code and a message that is safe to send to the client.
- gzip-compressed requests, and a 4 MB message limit (`grpc.max_message_bytes`).

### Changed
- When a global middleware rejects an RPC call (401, 419, 429...), the client now gets the matching RPC status (`unauthenticated`, `permission_denied`, `resource_exhausted`) instead of a plain HTTP error it cannot read.
- RPC calls skip the CSRF check: their content types are not CORS-safelisted, so cross-site forms cannot send them. The `csrf.except` entries for gRPC paths are no longer needed.
- Static methods are never called as RPC methods. Before, any callable public method was.

### Fixed
- `cors.exposed_headers` was ignored: `Access-Control-Expose-Headers` was never sent.
- RPC calls to a multi-word slice with a lowercase proto package (`/orderitems.OrderItemService/...` for the `OrderItems` slice) did not find the slice. The lookup now ignores case.
- CORS preflight requests to RPC paths answered 404, so browsers could not call RPC services. With RPC enabled, the CORS middleware also allows the Connect and gRPC-Web request headers and exposes `Grpc-Status` and `Grpc-Message`.

### Upgrading
- To use `make:grpc` in an existing app, run `composer require google/protobuf` and add `"Proto\\": "generated/Proto/"` to `autoload.psr-4`. Apps from `rbaezc/hexagen-app` 1.2 already have it.
- `csrf.except` entries for gRPC paths can be removed.

### Docs
- The gRPC page becomes "RPC: Connect, gRPC-Web, gRPC", with typed services, clients, errors, CORS and limits. Successful replies to strict gRPC clients still need HTTP/2 trailers, which PHP cannot write; the page explains this and recommends Connect or gRPC-Web clients.

## v2.4.0 — 2026-11-29

### Changed
- **Telemetry is off by default.** Request tracing was on, and with the default `log` exporter and `LOG_LEVEL=debug` every request wrote a line of about 260 bytes to `var/log/app.log`. At 1,000 requests per second that is over 20 GB a day. It also cut throughput on a JSON route by about a third under FrankenPHP worker mode. Set `TELEMETRY_ENABLED=true` to turn it back on, preferably with `OTEL_EXPORTER=otlp`.

### Docs
- New "Telemetry" section in the configuration guide; `.env.example` lists `TELEMETRY_ENABLED` and `OTEL_EXPORTER`.

### Upgrading
- If you rely on the `X-Trace-Id` header or on spans in the log, add `TELEMETRY_ENABLED=true` to your `.env`. If you cache your config, run `php hexaphp config:cache` again.

## v2.3.1 — 2026-11-29

### Security
- **JSON responses exposed `$hidden` attributes.** `toArray()` and `toJson()` applied `$hidden`, but a model passed straight to `json()`, `JsonResponse`, `json_encode()`, a `Collection` or a `Paginator` was encoded from its public properties. A controller returning `$this->json(['users' => User::all()])`, the pattern `make:slice` generates, sent password hashes and any other hidden column to the client. `Model` now implements `JsonSerializable` through `toArray()`, so `$hidden`, `$visible`, `$casts` and `$appends` apply everywhere. Upgrade if any model has `$hidden` and is returned in a JSON response.

### Fixed
- The last Spanish texts in `server:start` and `config/telemetry.php` are in English.

## v2.3.0 — 2026-11-29

### Added
- **The framework can be installed as a dependency.** Every path (`.env`, `config/`, `src/Slices/`, `database/`, views, `lang/`, `storage/`, `public/`, the config cache) is resolved through `Application::basePath()`, which defaults to the root Composer package. Before, they were computed from the framework's own folder, so an app with the framework in `vendor/` could not find its slices or its `.env`.
- `Application::frameworkPath()` and `Application::slicesPath()`.
- `hexaphp` is published as a Composer binary (`vendor/bin/hexaphp`).
- Error pages fall back to the framework's views when the app has no `resources/views/errors/`.
- **Validation messages come from `lang/`.** English by default, Spanish in `lang/es/validation.php`, and any language you add. The app's `lang/` files override the framework's key by key.

### Changed
- **English by default.** Validation messages, HTTP error messages (CSRF, rate limit, auth, invalid data), console output, generated code, `config/` comments and the rest of the source are now in English. Before, the defaults were Spanish.

### Fixed
- `APP_LOCALE` and `APP_FALLBACK_LOCALE` were never applied: the Kernel now sets the translator locale at boot.
- `make:model`, `make:controller`, `make:event`, `make:job`, `make:mail`, `make:middleware`, `make:notification`, `make:provider`, `make:request`, `make:resource` and `make:test` wrote their files one folder **above** the project. The default `Storage` root had the same problem.
- `make:controller --slice` created `Controllers/` while `make:slice` and the gRPC router use `Controller/`.
- `Scheduler::command()` ran `php` from `PATH` without quoting the script path; it now uses the running PHP binary and quotes both.
- `make:slice` created a table the generated model never queried: `make:slice Flights` made `flightes` while the `Flight` model reads `flights`, so the slice answered 500 on its first request. The table name now comes from the same rule as `Model::getTableName()` (new `Model::tableNameFor()`).
- `make:slice` singularized with Spanish rules (`Services` became the `Servic` model). It now uses basic English rules: `Categories` → `Category`, `Boxes` → `Box`, `Classes` → `Class`, `Services` → `Service`.

### Upgrading
- Validation messages are English now; set `APP_LOCALE=es` to keep them in Spanish. HTTP error messages (CSRF, rate limit, auth, invalid data) and console output are English only. If your tests or frontend compare the exact Spanish texts, update them or pass your own messages.

## v2.2.0 — 2026-11-29

### Security
- **gRPC skipped every middleware.** Any request with `Content-Type: application/grpc`, on any URL, reached the service without authentication, rate limiting or security headers. gRPC is now **off by default** (`GRPC_ENABLED=false`) and, when enabled, runs through the global middlewares. Routes only accept identifiers (no magic methods or backslashes), only public methods are called, and errors no longer expose the exception message.
- **Signed cache.** `FileCache` and `RedisCache` called `unserialize()` without restrictions: anyone able to write to `var/cache` or Redis could inject PHP objects. Values are now stored as `hgc1:<base64>:<hmac>`, and anything without a valid signature is treated as a cache miss.
- **`APP_KEY` was read differently in each place.** `.env.example` asks for 64 hex characters, but the `encrypted` cast ran `base64_decode()` on that value and encrypted with a different, weaker key. The new `Security\AppKey` class accepts `base64:…`, 64 hex characters or a passphrase of 32+ characters, and always yields 32 bytes. Data encrypted before is still readable (the old key is tried when the new one does not match).

### Added
- `QueryBuilder::whereLike()`, `orWhereLike()` and `whereNotLike()`: LIKE with the same result on every engine. Case-insensitive by default (`ILIKE` on PostgreSQL); with `caseSensitive: true` it uses `LIKE` / `LIKE BINARY` / `GLOB`. Before there was no portable way: `where($col, $p, 'LIKE')` is case-sensitive only on PostgreSQL, and `ILIKE` was not an allowed operator.

### Fixed
- gRPC: the method received the whole frame (5-byte header plus message) and could not decode the protobuf; it now receives only the message. Global `HexaGen\Grpc\*` services were only found when registered in the container.
- Cron: ranges (`1-5`), stepped ranges (`0-30/10`), lists with ranges (`8-10,18`) and `7` as Sunday are supported. `5/10` means "from 5, every 10" (it was treated as `*/10`). An invalid expression throws `InvalidArgumentException`.
- `RedisCache::get()` returns the integer after `increment()` (it tried to unserialize it).
- `make:slice` created its table with SQLite SQL (`AUTOINCREMENT`) and failed silently on MySQL and PostgreSQL. It now uses the Schema Builder and warns when the table could not be created.
- Query Builder docs: `where()` takes `(column, value, operator)`, `whereBetween()` takes `(column, min, max)`, `whereRaw()` uses named placeholders, `pluck()` accepts a single column, and the paginator exposes `hasMore()`.

### Tests and CI
- Database tests also run against MySQL (`*MysqlTest`, with `HEXAGEN_TEST_MYSQL`) and MariaDB (`*MariadbTest`, with `HEXAGEN_TEST_MARIADB`); the workflow adds MySQL 8.4 and MariaDB 11.4 services.

### Project
- English README with badges, plus `LICENSE` (MIT), `CONTRIBUTING.md`, `SECURITY.md`, `CODE_OF_CONDUCT.md`, issue templates and a pull request template. The changelog is now in English.
- `docs/node_modules` is no longer tracked.
- New docs page: [gRPC (experimental)](https://rbaezc.github.io/hexagenphp_framework/features/grpc).

### Upgrading
- If you use gRPC, set `GRPC_ENABLED=true` and, if your services use POST with CSRF enabled, add their routes to `csrf.except`.
- The existing cache is discarded once (the old format has no signature). No data is lost; it is simply recomputed.
- `APP_KEY` is required to use the cache.

## v2.1.1 — 2026-11-27

### Security
- **`Model::toArray()` / `toJson()` ignored `$hidden`.** `Model` redefined the methods of the `HasCasts` trait, so JSON responses containing models exposed hidden fields (for example password hashes) and internal configuration (`casts`, `hidden`...). `$casts`, `$appends`, `$hidden` and `$visible` are now applied.
- **Signed queue payloads.** Jobs are stored as `hg1:<base64>:<hmac-sha256 with APP_KEY>` and only payloads with a valid signature are unserialized; anyone able to write to the `jobs` table or Redis can no longer inject objects through `unserialize()`.
- Dependencies updated (26 `composer audit` advisories in Symfony, Twig, Guzzle and php-jwt). `config.platform.php = 8.3.0` so the lock file installs across the whole supported range (it previously included Symfony 8.1 components, which require PHP 8.4).

### Fixed
- Classes that caused a fatal error when loaded: `Console\ScheduledTask` (the scheduler did not work), `Testing\ModelFactory` (factories), and the `HasManyThrough`, `HasOneThrough`, `MorphMany`, `MorphOne` and `MorphTo` relations (signatures incompatible with `Relation`). The relations were rewritten for eager loading with `WHERE IN`.
- `BelongsToMany` eager loading used the pivot column as the parent model key and always returned `[]`. `attach`/`detach` use the model's connection.
- The `array`/`json`/`collection`/`date`/`encrypted` casts are applied when saving through `create()`, `fill()`/`update()` and direct assignment (before, `"Array"` was inserted; PostgreSQL rejected it). An `encrypted` value is not encrypted again when saving a model read from the database.
- `Blueprint::primary([...])` was ignored on every engine; it now generates `PRIMARY KEY (...)` in the `CREATE TABLE`.
- Database queue:
  - PostgreSQL truncated the payload at the first NUL byte (`private`/`protected` properties) and the job never ran.
  - Atomic reservation (compare-and-set): two workers can no longer take the same job.
  - `retry_after` is applied: a job reserved by a crashed worker becomes available again.
  - `fail()` stores the real queue and payload (before, `unknown` and empty); the worker moves jobs to `failed_jobs` instead of deleting them.
  - The worker could call `failed()` on the previous iteration's job.
  - `queue:failed retry <id>` deleted the job without queueing it again.
- `morphTo()` without arguments uses the method name (as documented).
- Relations documentation aligned with the actual behavior.

### Tests and CI
- `Tests\Smoke\AllClassesLoadTest`: compiles and loads every class in `src/`.
- Tests for relations, casts/`$hidden`, the queue and the scheduler; the database tests run on SQLite and PostgreSQL (`*PostgresTest`, with `HEXAGEN_TEST_PGSQL`).
- `tests.yml` workflow: PHP 8.3, 8.4 and 8.5 × SQLite + PostgreSQL 16, plus `composer audit`.

### Upgrading from v2.1.0
- Jobs queued in the old format cannot be read: drain the queue (let the workers finish it) before deploying.
- `APP_KEY` is required to queue jobs.
- `Model::getPdo()` changes from `protected` to `public`.
- `toArray()` now applies `$casts` (for example, an `array` column comes out as an array, not as a JSON string).

## v2.1.0 — 2026-09-26

### Added
- **Full PostgreSQL support.** New `Database\Grammar` class that quotes identifiers for each engine (backticks on MySQL/MariaDB, double quotes on PostgreSQL and SQLite). It is used by the QueryBuilder, Schema Builder, queues, the validator (`unique`/`exists`), relations and the migration commands.
- `Database\MigrationsTable`: the `migrations` table is created with each engine's syntax (`migrate`, `migrate:status`).
- `Bootstrap\EnvLoader`: the Kernel loads `.env` at boot, without overwriting variables already present in the environment.
- `env()` helper (used by the files in `config/`).
- First framework test suite (`tests/`, `phpunit.xml`), with optional integration against a real PostgreSQL (`HEXAGEN_TEST_PGSQL`).

### Fixed
- Schema Builder on PostgreSQL: `BIGSERIAL`, `TIMESTAMP`, no `UNSIGNED`; `ENUM` is generated as `VARCHAR` + `CHECK` outside MySQL; boolean defaults `TRUE`/`FALSE`; quotes in defaults are escaped.
- The QueryBuilder binds each value with its type (PostgreSQL rejected `false` as an empty string in `BOOLEAN` columns).
- `migrate:fresh` lists and drops tables on PostgreSQL (`CASCADE`).
- Automatic database creation on PostgreSQL (it used a literal instead of an identifier).
- `Model::save()` only persists columns (declared public properties); before, it tried to save `casts`, `hidden`, `visible`, `appends` and `timestamps`.
- `Validator`: `min`/`max` accept decimals (`min:0.5` was evaluated as `min:0`).
- `LiveComponent`: `hydrateFromInput()` always ignores `id` and `guarded` (the protected list could be emptied from the browser); container attributes are escaped; it uses the container's `TemplateEngine`.
- Kernel: a `FormRequest`-typed parameter named `$request` received the raw Request and was not validated.
- `Testing\TestCase`: uses `DB_DRIVER`/`DB_DATABASE` and `CacheManager::clear()` (it called `flush()`, which does not exist).
- `Testing\TestResponse`: assertions use PHPUnit; with native `assert()` they verified nothing when `zend.assertions=-1`.
- `Testing\HttpTestClient`: `Content-Type` and `Content-Length` are sent without the `HTTP_` prefix (the JSON body was not recognized).
- `.env.example` documents `DB_DRIVER`/`DB_DATABASE`, which are the variables the connection reads.

### Upgrading from v2.0.x
- Replace `DB_DSN` with `DB_DRIVER` and `DB_DATABASE` in your `.env`.
- If you had your own `.env` loader or your own `env()`, you no longer need them (the framework's versions do not overwrite).
