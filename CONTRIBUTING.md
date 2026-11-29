# Contributing to HexaGen PHP

Thanks for taking the time to help. Bug reports, documentation fixes, ideas and pull requests are all welcome.

## Before you start

- **Bugs:** open an issue with the bug report template. A minimal reproduction (a few lines of code, the database engine and the PHP version) gets a fix much faster.
- **Features:** open an issue first so we can agree on the approach before you write code.
- **Security issues:** do not open a public issue. Follow [SECURITY.md](SECURITY.md).

## Set up the project

```bash
git clone https://github.com/rbaezc/hexagenphp_framework.git
cd hexagenphp_framework
composer install
vendor/bin/phpunit
```

By default the suite runs on SQLite in memory. The database tests also have PostgreSQL, MySQL and MariaDB variants, which run when you point them at a server:

```bash
docker run -d --name hg-pg      -e POSTGRES_PASSWORD=test -p 5432:5432 postgres:16-alpine
docker run -d --name hg-mysql   -e MYSQL_ROOT_PASSWORD=test -e MYSQL_DATABASE=hexagen_test -p 3306:3306 mysql:8.4
docker run -d --name hg-mariadb -e MARIADB_ROOT_PASSWORD=test -e MARIADB_DATABASE=hexagen_test -p 3307:3306 mariadb:11.4

export HEXAGEN_TEST_PGSQL="host=127.0.0.1;port=5432;dbname=postgres"
export HEXAGEN_TEST_PGSQL_USER=postgres HEXAGEN_TEST_PGSQL_PASSWORD=test
export HEXAGEN_TEST_MYSQL="host=127.0.0.1;port=3306;dbname=hexagen_test;charset=utf8mb4"
export HEXAGEN_TEST_MYSQL_USER=root HEXAGEN_TEST_MYSQL_PASSWORD=test
export HEXAGEN_TEST_MARIADB="host=127.0.0.1;port=3307;dbname=hexagen_test;charset=utf8mb4"
export HEXAGEN_TEST_MARIADB_USER=root HEXAGEN_TEST_MARIADB_PASSWORD=test

vendor/bin/phpunit --fail-on-skipped
```

CI runs the same suite on PHP 8.3, 8.4 and 8.5, so a green local run with `--fail-on-skipped` should mean a green pull request.

## Documentation site

```bash
cd docs
npm ci
npm run dev
```

## Pull requests

- Branch from `main` and keep each pull request focused on one change.
- Add or update tests for every behavior change. Database code should be tested through `Tests\Database\DatabaseTestCase` so it runs on every engine.
- Update the docs in `docs/` when you change public behavior, and add an entry under **Unreleased** in `CHANGELOG.md`.
- Use [Conventional Commits](https://www.conventionalcommits.org/) for commit messages: `feat:`, `fix:`, `docs:`, `test:`, `chore:`.
- Write code, comments and docs in English.

## Code style

- PHP 8.3+, with types on every parameter and return value.
- PSR-12 formatting, 4-space indentation.
- No new runtime dependencies without discussing them in an issue first.

By contributing you agree that your contributions are licensed under the [MIT license](LICENSE) and that you will follow the [Code of Conduct](CODE_OF_CONDUCT.md).
