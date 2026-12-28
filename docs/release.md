# Portfolio release notes

**Repository description**

> Meridian is a Laravel school management platform for enrollment, teaching assignments, grade history, and role-scoped academic reporting.

Suggested GitHub topics include `laravel`, `php`, `school-management`, `mariadb`, `sqlite`, and `blade`.

## Verification

| Check | Result |
| --- | --- |
| SQLite 3.54.1 | 87 tests passed, 939 assertions. |
| MariaDB 11.8.10 LTS | 87 tests passed, 937 assertions. The application suite and six schema scenarios used separate disposable schemas. |
| Demo and integrity | New SQLite database built from migrations. All integrity counts were zero. A repeat command refused to overwrite the existing file. |
| Frontend and PHP | Locked frontend install, production build, PHP syntax checks, Blade compilation, and route caching passed. |
| Production-mode smoke test | Fresh Composer install with development packages excluded. Migrations, Laravel optimization, the health endpoint, and the landing page with built assets passed on loopback. |
| Edge Chromium 158.0.4370.33 | 59 responsive workflow checkpoints at 1440px, 768px, and 390px. No axe findings on the audited pages. |
| Firefox 162.0.1 and Playwright WebKit 27.2 | Nine role-and-viewport checks passed on each engine. The checks exercised sign-in, navigation, reports or transcripts, authorization, and sign-out. WebKit coverage uses Playwright’s engine, with native Safari and physical-device testing still pending. |
| GitHub Actions | Workflow syntax passed actionlint. Hosted results for the release candidate appear in the draft pull request checks. |

The 84 previous tests are preserved. The demo tests cover the generated accounts, grade and enrollment data, the database guard, and production and remote access denial. Runtime checks use synthetic records only.

Both clean Windows installs used Composer’s standard autoloader after classmap optimization stalled in the portable runtime. The locked package set, platform requirements, and audits were preserved. The documented Linux deployment and CI commands use Composer’s normal configuration.

## Security review

- The locked Composer audit initially reported two Carbon CPU exhaustion advisories. Updating only `nesbot/carbon` from 3.16.1 to 3.17.0 cleared both. [GHSA-5cvh-686p-h46c](https://github.com/CarbonPHP/carbon/security/advisories/GHSA-5cvh-686p-h46c) · [GHSA-3hfg-7jjg-93f8](https://github.com/CarbonPHP/carbon/security/advisories/GHSA-3hfg-7jjg-93f8)
- Final Composer and npm audits reported zero known advisories for the locked dependencies at verification time.
- Gitleaks reported zero findings in the scanned reachable Git history and exported application source. A scan cannot establish that all sensitive information is absent.
- Removed 148 unused legacy theme assets, including placeholder photographs and stylesheets. The retained landing photograph was generated for Meridian. The portfolio screenshots use the reproducible synthetic demo.

## Publication checklist

- Review the [screenshots](screenshots/README.md), [deployment options](deployment.md), and local verification report before approving publication.
- Add the repository description and topics after approval. GitHub repository metadata and releases are unchanged.
- Review licensing before advertising reuse rights. The repository does not currently specify a project-level license.
- For a production pilot, provision the first administrator and school reference records, rehearse backups and restores, and verify HTTPS and authorization in staging.
