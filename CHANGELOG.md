# Changelog

## Sin publicar

### Seguridad
- **gRPC se saltaba todos los middlewares.** Cualquier petición con `Content-Type: application/grpc`, en cualquier URL, llegaba al servicio sin pasar por autenticación, rate limit ni cabeceras de seguridad. Ahora gRPC está **desactivado por defecto** (`GRPC_ENABLED=false`) y, cuando se activa, pasa por los middlewares globales. Las rutas solo aceptan identificadores (no métodos mágicos ni barras invertidas), solo se llaman métodos públicos y los errores ya no exponen el mensaje de la excepción.
- **Caché firmada.** `FileCache` y `RedisCache` usaban `unserialize()` sin restricción: quien pudiera escribir en `var/cache` o en Redis podía inyectar objetos PHP. Ahora los valores se guardan como `hgc1:<base64>:<hmac>` y lo que no tenga firma válida se trata como un fallo de caché.
- **`APP_KEY` se leía de forma distinta en cada sitio.** `.env.example` pide 64 caracteres hexadecimales, pero el cast `encrypted` aplicaba `base64_decode()` sobre ese valor y cifraba con una clave distinta y más débil. La nueva clase `Security\AppKey` acepta `base64:…`, 64 hexadecimales o una frase de 32+ caracteres y siempre entrega 32 bytes. Los datos cifrados antes se siguen leyendo (se prueba la clave antigua si la nueva no corresponde).

### Nuevo
- `QueryBuilder::whereLike()`, `orWhereLike()` y `whereNotLike()`: LIKE con el mismo resultado en todos los motores. Por defecto no distingue mayúsculas (`ILIKE` en PostgreSQL); con `caseSensitive: true` usa `LIKE` / `LIKE BINARY` / `GLOB`. Antes no había forma portable: `where($col, $p, 'LIKE')` distingue mayúsculas solo en PostgreSQL y `ILIKE` no estaba permitido como operador.

### Corregido
- gRPC: el método recibía el marco completo (5 bytes de cabecera + mensaje) y no podía decodificar el protobuf; ahora recibe solo el mensaje. Los servicios globales `HexaGen\Grpc\*` solo se encontraban si estaban registrados en el contenedor.
- Cron: se admiten rangos (`1-5`), rangos con paso (`0-30/10`), listas con rangos (`8-10,18`) y el 7 como domingo. `5/10` significa «desde el 5, cada 10» (antes se trataba como `*/10`). Una expresión inválida lanza `InvalidArgumentException`.
- `RedisCache::get()` devuelve el entero después de `increment()` (antes intentaba deserializarlo).
- `make:slice` creaba la tabla con SQL de SQLite (`AUTOINCREMENT`) y fallaba en silencio en MySQL y PostgreSQL. Ahora usa el Schema Builder y avisa si no pudo crearla.
- Documentación del Query Builder: `where()` recibe `(columna, valor, operador)`, `whereBetween()` recibe `(columna, min, max)`, `whereRaw()` usa marcadores con nombre, `pluck()` acepta una sola columna y el paginador expone `hasMore()`.

### Pruebas y CI
- Los tests de base de datos también corren contra MySQL (`*MysqlTest`, con `HEXAGEN_TEST_MYSQL`) y MariaDB (`*MariadbTest`, con `HEXAGEN_TEST_MARIADB`); el workflow añade servicios MySQL 8.4 y MariaDB 11.4.

### Actualizar
- Si usas gRPC, define `GRPC_ENABLED=true` y, si tus servicios usan POST con CSRF activo, añade sus rutas a `csrf.except`.
- La caché existente se descarta una vez (formato anterior sin firma). No se pierden datos, solo se vuelve a calcular.
- `APP_KEY` es obligatoria para usar la caché.

## v2.1.1 — 2026-11-27

### Seguridad
- **`Model::toArray()` / `toJson()` ignoraban `$hidden`.** `Model` redefinía los métodos del trait `HasCasts`, así que respuestas JSON con modelos exponían campos ocultos (p. ej. hashes de contraseña) y la configuración interna (`casts`, `hidden`...). Ahora se aplican `$casts`, `$appends`, `$hidden` y `$visible`.
- **Payloads de la cola firmados.** Los jobs se guardan como `hg1:<base64>:<hmac-sha256 con APP_KEY>` y solo se deserializan payloads con firma válida; quien pueda escribir en la tabla `jobs` o en Redis ya no puede inyectar objetos con `unserialize()`.
- Dependencias actualizadas (26 avisos de `composer audit` en Symfony, Twig, Guzzle y php-jwt). `config.platform.php = 8.3.0` para que el lock sea instalable en todo el rango soportado (antes incluía componentes Symfony 8.1, que requieren PHP 8.4).

### Corregido
- Clases que provocaban un error fatal al cargarse: `Console\ScheduledTask` (el scheduler no funcionaba), `Testing\ModelFactory` (factories), y las relaciones `HasManyThrough`, `HasOneThrough`, `MorphMany`, `MorphOne` y `MorphTo` (firmas incompatibles con `Relation`). Las relaciones se reescribieron para eager loading con `WHERE IN`.
- `BelongsToMany` en eager loading usaba la columna del pivote como clave del modelo padre y siempre devolvía `[]`. `attach`/`detach` usan la conexión del modelo.
- Los casts `array`/`json`/`collection`/`date`/`encrypted` se aplican al guardar con `create()`, `fill()`/`update()` y asignación directa (antes se insertaba `"Array"`; PostgreSQL lo rechazaba). Un valor `encrypted` no se vuelve a cifrar al guardar un modelo leído de la BD.
- `Blueprint::primary([...])` se ignoraba en todos los motores; ahora genera `PRIMARY KEY (...)` en el `CREATE TABLE`.
- Cola en base de datos:
  - PostgreSQL truncaba el payload en el primer byte NUL (propiedades `private`/`protected`) y el job nunca se ejecutaba.
  - Reserva atómica (compare-and-set): dos workers ya no pueden tomar el mismo job.
  - `retry_after` se aplica: un job reservado por un worker caído vuelve a estar disponible.
  - `fail()` guarda la cola y el payload reales (antes `unknown` y vacío); el worker mueve a `failed_jobs` en lugar de borrar.
  - El worker podía llamar `failed()` del job de la iteración anterior.
  - `queue:failed retry <id>` borraba el job sin volver a encolarlo.
- `morphTo()` sin argumentos usa el nombre del método (como indica la documentación).
- Documentación de relaciones alineada con el comportamiento real.

### Pruebas y CI
- `Tests\Smoke\AllClassesLoadTest`: compila y carga cada clase de `src/`.
- Tests de relaciones, casts/`$hidden`, cola y scheduler; los de base de datos corren en SQLite y en PostgreSQL (`*PostgresTest`, con `HEXAGEN_TEST_PGSQL`).
- Workflow `tests.yml`: PHP 8.3, 8.4 y 8.5 × SQLite + PostgreSQL 16, más `composer audit`.

### Actualizar desde v2.1.0
- Los jobs encolados con el formato anterior no se pueden leer: vacía la cola (deja que los workers la terminen) antes de desplegar.
- `APP_KEY` es obligatoria para encolar jobs.
- `Model::getPdo()` pasa de `protected` a `public`.
- `toArray()` ahora aplica `$casts` (por ejemplo, una columna `array` sale como arreglo y no como cadena JSON).

## v2.1.0 — 2026-09-26

### Nuevo
- **Soporte completo de PostgreSQL.** Nueva clase `Database\Grammar` que cita identificadores según el motor (backticks en MySQL/MariaDB, comillas dobles en PostgreSQL y SQLite). La usan QueryBuilder, Schema Builder, colas, validador (`unique`/`exists`), relaciones y comandos de migración.
- `Database\MigrationsTable`: la tabla `migrations` se crea con la sintaxis de cada motor (`migrate`, `migrate:status`).
- `Bootstrap\EnvLoader`: el Kernel carga `.env` al arrancar, sin sobrescribir variables que ya existan en el entorno.
- Helper `env()` (lo usan los archivos de `config/`).
- Primera suite de pruebas del framework (`tests/`, `phpunit.xml`), con integración opcional contra PostgreSQL real (`HEXAGEN_TEST_PGSQL`).

### Corregido
- Schema Builder en PostgreSQL: `BIGSERIAL`, `TIMESTAMP`, sin `UNSIGNED`; `ENUM` se genera como `VARCHAR` + `CHECK` fuera de MySQL; defaults booleanos `TRUE`/`FALSE`; comillas en defaults escapadas.
- El QueryBuilder liga cada valor con su tipo (PostgreSQL rechazaba `false` como cadena vacía en columnas `BOOLEAN`).
- `migrate:fresh` lista y elimina tablas en PostgreSQL (`CASCADE`).
- Creación automática de la base en PostgreSQL (usaba un literal en lugar de un identificador).
- `Model::save()` solo persiste columnas (propiedades públicas declaradas); antes intentaba guardar `casts`, `hidden`, `visible`, `appends` y `timestamps`.
- `Validator`: `min`/`max` aceptan decimales (`min:0.5` se evaluaba como `min:0`).
- `LiveComponent`: `hydrateFromInput()` ignora siempre `id` y `guarded` (se podía vaciar la lista protegida desde el navegador); los atributos del contenedor se escapan; usa el `TemplateEngine` del contenedor.
- Kernel: un parámetro con tipo `FormRequest` llamado `$request` recibía el Request crudo y no se validaba.
- `Testing\TestCase`: usa `DB_DRIVER`/`DB_DATABASE` y `CacheManager::clear()` (llamaba `flush()`, que no existe).
- `Testing\TestResponse`: las aserciones usan PHPUnit; con `assert()` nativo no verificaban nada cuando `zend.assertions=-1`.
- `Testing\HttpTestClient`: `Content-Type` y `Content-Length` se envían sin prefijo `HTTP_` (el cuerpo JSON no se reconocía).
- `.env.example` documenta `DB_DRIVER`/`DB_DATABASE`, que son las variables que lee la conexión.

### Actualizar desde v2.0.x
- Cambia `DB_DSN` por `DB_DRIVER` y `DB_DATABASE` en tu `.env`.
- Si tenías tu propio cargador de `.env` o tu propio `env()`, ya no hacen falta (los del framework no sobrescriben).
