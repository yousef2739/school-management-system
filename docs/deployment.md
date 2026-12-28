# Deployment guide

Meridian can run on a PHP-FPM Linux host, in a built container behind an HTTPS proxy, or on a managed PHP platform with a private managed database. Use PHP **8.5.x** and the latest maintained patch of **MariaDB 11.8 LTS**. The local demo uses SQLite and is intended for loopback only. Check the [Laravel deployment requirements](https://laravel.com/docs/13.x/deployment) and [MariaDB maintenance policy](https://mariadb.org/about/#maintenance-policy) when choosing a host.

## Production build

Install from a reviewed commit and both lockfiles. From `school1/`, use the following in a build environment with PHP 8.5, Composer 2, and Node 24:

```sh
composer install --no-dev --prefer-dist --optimize-autoloader --no-interaction
npm ci
npm run build
```

Release the application code, `vendor/`, and `public/build/` together. The runtime needs PHP and the compiled assets. Set the web document root to `school1/public`. Keep application source, environment files, logs, backups, and any SQLite file outside it. Allow the PHP runtime to write `storage/` and `bootstrap/cache/`. Establish HTTPS with a valid certificate and redirect HTTP to HTTPS. On Nginx, use `try_files $uri $uri/ /index.php?$query_string;` and route only the application front controller to PHP-FPM.

## Environment settings

Store secrets outside Git and inject them through the host’s secret manager or a restricted environment file. Keep the same generated `APP_KEY` for the life of the application. For a first install, generate it with `php artisan key:generate --show` in a private operator shell and store it securely.

| Variable | Production setting |
| --- | --- |
| `APP_NAME`, `APP_ENV`, `APP_DEBUG`, `APP_URL` | `Meridian`, `production`, `false`, and the canonical HTTPS origin |
| `APP_KEY` | A unique application key per environment |
| `MERIDIAN_DEMO_ENABLED` | `false` |
| `DB_CONNECTION`, `DB_HOST`, `DB_PORT`, `DB_DATABASE` | `mysql`, private MariaDB host, port, and a dedicated schema. Require a private network and enable verified database TLS where applicable. |
| `DB_USERNAME`, `DB_PASSWORD` | Dedicated runtime credentials. Use a separately controlled, schema-scoped identity for migrations. |
| `DB_URL` | Leave unset when specifying individual database settings. An injected URL takes precedence. |
| `SESSION_DRIVER`, `SESSION_SECURE_COOKIE`, `SESSION_SAME_SITE` | `database`, `true`, and `lax`. Configure HTTPS proxy trust only for proxies under your control. |
| `SESSION_ENCRYPT`, `SESSION_DOMAIN`, `SESSION_LIFETIME` | Use encryption, keep cookies host-only unless cross-subdomain access is required, and set an appropriate session lifetime. |
| `CACHE_STORE`, `QUEUE_CONNECTION`, `LOG_LEVEL` | Shared database cache, the selected queue driver, and an appropriate production log threshold such as `warning`. Keep logs private. |
| `MAIL_*` | Configure the organization’s approved relay if mail is needed. The local example uses logging. |

## Database provisioning and migration

Create an empty database with `utf8mb4` on MariaDB. For an existing database, take a verified backup and run preflight checks against a staging copy. Use this sequence in the release environment after secrets are loaded:

```sh
php artisan optimize:clear
php artisan migrate:status
php artisan school:check-integrity
php artisan migrate --force
php artisan school:check-integrity
php artisan optimize
```

On a brand-new schema, run `php artisan migrate --force` first because the status and integrity commands require existing tables. If the preflight reports duplicate grades, assignment conflicts, or stale counts, review the records in staging, especially before moving from an earlier release. Migration guards protect historical data.

### First administrator and school reference data

On a new, empty school database, an authorized operator should populate `genders`, `nationalities`, `languages`, `sections`, `certificates`, and `departments`, and create the permitted `certificate_departments` pairs. Use approved local values and let the database assign IDs. Those IDs are the options used in the management forms. Existing schools should use their current reference catalog.

Create the initial administrator interactively from `php artisan tinker` after the reference catalog is present. Fill the required user attributes using approved school directory values and the corresponding lookup IDs. The account uses a real organization-controlled email address. Capture the password in a masked prompt and let the model hash it:

```php
$password = \Laravel\Prompts\password('Initial administrator password', required: true,
    validate: fn ($value) => strlen($value) >= 16 && strlen($value) <= 72 ? null : 'Use 16–72 bytes.');
$profile = [
    'fName' => '<first name>', 'lName' => '<last name>',
    'father' => '<approved value>', 'mother' => '<approved value>',
    'address' => '<approved address>', 'phone' => '<unique eight-digit school phone>',
    'birthdate' => '<YYYY-MM-DD>', 'email' => '<organization-controlled email>',
    'genderID' => $genderId, 'nationalityID' => $nationalityId,
    'role' => 'admin',
];
\App\Models\User::create($profile + ['password' => $password]);
unset($password);
```

Replace the placeholders and set `$genderId` and `$nationalityId` from the reference catalog before executing the example. Enter a unique password held in the organization’s password manager. Use the administrator workspace to create the calendar, classes, subjects, and other accounts.

## Backups and rollback

1. Preserve the exact release revision and the corresponding environment configuration. Back up MariaDB using a dedicated backup identity, for example with `mariadb-dump --single-transaction`. Supply credentials from a protected defaults file. Include any app-managed files stored outside Git.
2. Encrypt backups, restrict access, and rehearse restores into a separate instance. Schedule a maintenance window for schema changes and account for writes made after the backup.
3. Phase 5 changes no schema. To roll back the release code, redeploy the chosen previous commit with its own lockfiles and rebuilt assets, then rebuild Laravel caches. Re-audit the older dependency lock before using it.
4. For historical schema rollback, use the relevant migration’s guard and the verified pre-upgrade backup. Once new academic records exist, prefer a forward fix or restore into a separate instance and reconcile later records before switching traffic.

After deployment, verify `/up`, HTTPS redirects, authentication, role boundaries, asset loading, database connectivity, and backup jobs using authorized accounts and isolated fixtures. See the [Laravel deployment guide](https://laravel.com/docs/13.x/deployment) and [MariaDB backup documentation](https://mariadb.com/kb/en/mariadb-dump/).

## Disposable MariaDB test instance

The example below runs a local test service on a nondefault loopback port. Choose a fresh test password and pass the same value to both commands. The service uses a disposable in-memory data directory and the test runner leaves its randomly named schemas inside that isolated container.

```sh
export MERIDIAN_TEST_DB_PASSWORD='<throwaway test password>'
docker run --rm --detach --name meridian-ci-db \
  --publish 127.0.0.1:33306:3306 --tmpfs /var/lib/mysql \
  --env MARIADB_ROOT_PASSWORD="$MERIDIAN_TEST_DB_PASSWORD" \
  --env MARIADB_ROOT_HOST='%' mariadb:11.8
docker exec meridian-ci-db healthcheck.sh --connect --innodb_initialized
cd school1
php scripts/test-mariadb.php
docker stop meridian-ci-db
unset MERIDIAN_TEST_DB_PASSWORD
```

Wait for the health check to succeed before running the suite. Use this instance only for tests. The runner rejects other ports and MariaDB version lines.
