# Meridian

Meridian is a Laravel school management application for enrollment, teaching assignments, grades, and academic reporting. Administrators, teachers, and students have separate workspaces built around a shared academic calendar.

![Meridian administrator dashboard with synthetic data](docs/screenshots/administrator-1440.webp)

[Screenshot gallery](docs/screenshots/README.md) · [Database architecture](docs/architecture.md) · [Deployment guide](docs/deployment.md) · [Release verification](docs/release.md)

## Project Demonstration

[![Play the Meridian v1.0.0 project demo](docs/screenshots/Meridian-v1.0.0-Thumbnail.png)](https://github.com/yousef2739/school-management-system/releases/download/v1.0.0/Meridian-v1.0.0-Demo-Final.mp4)

[Download the demo (MP4, 1 min 51 sec)](https://github.com/yousef2739/school-management-system/releases/download/v1.0.0/Meridian-v1.0.0-Demo-Final.mp4) · [English subtitles (SRT)](https://github.com/yousef2739/school-management-system/releases/download/v1.0.0/Meridian-v1.0.0-Demo-Final.en.srt)

The walkthrough uses a synthetic school database. The administrator reviews enrollment, academic years, and student and teacher records. The teacher submits a grade of 88 for Jules, who then signs in to see it on the student dashboard and transcript. The demo also shows a filtered report, CSV export, and the mobile workspace.

## What each role can do

| Role | Workflows |
| --- | --- |
| Administrator | Manage classes, subjects, academic years, terms, students, and teachers. Transfer or withdraw students, archive or reactivate accounts, assign teachers, roll over the year, and correct grades with a reason. |
| Teacher | Review assigned classes and subjects, view their rosters, submit missing grades during the active term, and export their teaching progress. |
| Student | View personal grades, enrollment history, term trends, and a filterable, printable transcript. |

Grades retain their class, term, enrollment, and teacher attribution. Year-specific reports keep uncertain legacy records separate. A recorded zero counts as a submission. A missing grade does not.

## Stack and requirements

- PHP **8.5.x**, Composer 2, Laravel 13, and PHPUnit 12
- Blade, Bootstrap 5, Chartist 2, and Vite 8
- Node.js **24.24+ within the 24.x line** and npm **11.21.3+**
- SQLite with foreign keys enabled for local development and the default test suite
- MariaDB **11.8 LTS** for a persistent deployment or cross-engine verification

Enable the PHP extensions required by Laravel and Composer. In particular, use `pdo_sqlite` for the local demo and `pdo_mysql` for MariaDB. Keep the committed Composer and npm lockfiles together with the source.

## Quick start

Run these commands from the repository root. On Windows, use `Copy-Item .env.example .env` in place of `cp`.

```sh
cd school1
composer install
npm ci
cp .env.example .env
php artisan key:generate
npm run build
```

### Run a synthetic demo

Set the following values in `school1/.env`. Use the full path to the new file inside this checkout’s `school1/database/` directory.

```dotenv
APP_ENV=local
APP_URL=http://127.0.0.1:8000
MERIDIAN_DEMO_ENABLED=true
DB_CONNECTION=sqlite
DB_DATABASE=/absolute/path/to/checkout/school1/database/meridian-demo.sqlite
```

```sh
php artisan config:clear
php artisan school:demo
php artisan serve --host=127.0.0.1 --port=8000
```

Open [the local sign-in page](http://127.0.0.1:8000). The command creates and migrates the dedicated file and prints a newly generated password for each of the three demo roles. It refuses an existing file, a different database, or a nonlocal configuration. Demo email addresses use the reserved `demo.meridian.invalid` domain, and they authenticate only with the demo flag enabled and a loopback request. Keep the credentials out of screenshots and commits. To reseed, stop the local server, move the dedicated file to a new name, and run the command again.

The demo contains two academic years, four terms, six classes, five subjects, four teachers, 33 students, 66 enrollment records, and 111 grades. It includes historical enrollment, missing submissions, a recorded zero, and assigned and unassigned class–subject pairs. Use the administrator overview, enter a missing grade as the teacher, then open the student transcript to see how the workspaces fit together.

### Start with an empty local database

Keep `MERIDIAN_DEMO_ENABLED=false` and remove the demo-specific `DB_DATABASE` value. Create and migrate the default SQLite file:

```sh
php -r "is_file('database/database.sqlite') || touch('database/database.sqlite');"
php artisan migrate
```

Follow the [operator bootstrap guide](docs/deployment.md#first-administrator-and-school-reference-data) to add local reference data and create the first administrator with your own password.

## Testing and security checks

From `school1/`:

```sh
php artisan test --compact --fail-on-deprecation
composer audit --locked
npm audit
npm run build
php artisan route:cache
php artisan view:cache
```

The normal PHPUnit configuration forces in-memory SQLite. To run the same suite against MariaDB, use a disposable **11.8 LTS** instance bound to `127.0.0.1:33306`. Provide its temporary root password in `MERIDIAN_TEST_DB_PASSWORD` and run `php scripts/test-mariadb.php`. The runner creates fresh, uniquely named schemas and runs each schema-mutation test separately. Dispose of the entire test instance afterward. [Local MariaDB example](docs/deployment.md#disposable-mariadb-test-instance)

The [CI workflow](.github/workflows/ci.yml) installs both lockfiles, lints PHP, tests SQLite and MariaDB, audits dependencies, and builds the frontend. The application enforces role and teaching-assignment scope on the server, throttles sign-in, rotates sessions on login, requires POST with CSRF protection for sign-out, and rejects archived accounts. Reports enforce the same data boundaries for CSV and print views. [Verification details](docs/release.md)

## Known limits

- Dates or year links missing from legacy records are left unknown. Historical progress is shown only where the underlying records support it.
- Academic year and term activation are administrator-controlled. Reactivation resets credentials but does not automatically restore enrollment or teaching assignments.
- Printable reports display a maximum of 500 rows with a visible notice. CSV exports stream the full filtered dataset.
- The production operator provisions the first administrator and foundational school reference data. Automated enrollment integrations, SSO, and public self-registration are outside the project’s current scope.
- The browser checks are synthetic, and production-scale load testing and a formal accessibility audit have not been performed.
