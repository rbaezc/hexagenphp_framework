# Installation

## Requirements

- PHP 8.3+
- Composer
- SQLite (dev) / PostgreSQL / MySQL / MariaDB (production)
- Redis _(optional — cache and queues)_
- FrankenPHP _(optional — recommended for production)_

## Create a new project

```bash
composer create-project rbaezc/hexagenphp-framework my-app
cd my-app
```

## Configure environment

```bash
cp .env.example .env
```

Open `.env` and set your values:

```ini
APP_NAME=MyApp
APP_ENV=local
APP_DEBUG=true
APP_URL=http://localhost:8000
APP_KEY=                        # required, see below

DB_DRIVER=sqlite
DB_DATABASE=database            # creates database/database.sqlite
```

`APP_KEY` signs queue and cache payloads and encrypts `encrypted` model attributes. Generate one with:

```bash
php -r "echo bin2hex(random_bytes(32));"
```

## Run migrations

```bash
php hexaphp migrate
```

The database file is created automatically — no manual setup needed.

## Start the server

```bash
php hexaphp server:start
```

Open `http://localhost:8000` in your browser.

## PostgreSQL / MySQL / MariaDB

```ini
DB_DRIVER=mysql                 # pgsql for PostgreSQL; mysql for MySQL and MariaDB
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=my_app
DB_USER=root
DB_PASSWORD=secret
```

MariaDB uses the `mysql` driver (`pdo_mysql`).

The framework creates the database automatically if it doesn't exist.

## Next steps

- [Architecture](/guide/architecture) — understand Vertical Slices
- [Worker Mode](/guide/worker-mode) — run with FrankenPHP
- [HexaORM Models](/orm/models) — your first model
