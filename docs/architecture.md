# Database architecture

Laravel routes use role middleware before reaching management, grading, or reporting controllers. Domain services apply enrollment, assignment, calendar, and account rules inside transactions. Blade and Vite render the workspaces, while reports read the same relational data as the portals.

| Records | Relationships and integrity rules |
| --- | --- |
| `academic_years`, `academic_calendar`, `academic_year_terms`, `terms`, `academic_term_closures` | A singleton calendar row identifies the active year. The term mapping attaches dated terms to one year. The term uniqueness constraint permits at most one active term, and an explicit closure prevents reopening it. |
| `users`, `account_archives` | Users have a school role. Archival retains academic links, and reactivation requires a changed password and a fresh session. |
| `classes`, `subjects`, `certificate_departments`, `subject_certificate_departments` | Classes belong to a curriculum and have seat limits. Curriculum links determine subject eligibility. Catalog changes are checked against academic dependencies. |
| `student_enrollments` | Each membership records a student, class, optional year, and effective status. A database uniqueness constraint permits only one current membership per student. Transfer and rollover close prior memberships without deleting them. |
| `teacher_year_assignments` | A teacher–class–subject combination has at most one current assignment per academic year. Removal is timestamped. The legacy assignment table supports records created before year-linked assignments. |
| `grades`, `grade_user_classe_subject_terms`, `grade_enrollments`, `grade_corrections` | Grade links preserve student and teacher attribution. Enrollment links identify verified academic context. The student-grade uniqueness key prevents duplicate submissions, and corrections retain the previous value, reason, actor, and timestamp. |

Managed grade submission requires an active term, a current student enrollment, and an eligible class–subject assignment for the teacher. Academic writes serialize access to the calendar and affected records. SQLite uses a write transaction before those reads, while MariaDB uses row locks and database uniqueness constraints.

## Migration and legacy data

Use `php artisan migrate:status` to inspect the schema and `php artisan school:check-integrity` to review data consistency. Run the checks against a backup or staging copy before upgrading an existing school. Migration guards report duplicate contexts and inconsistent class records that require review. Active memberships with ambiguous legacy dates are imported without inventing historical dates or assigning a year.

Year activation closes current enrollments and the previous active term. Eligible current teaching assignments carry forward. New student enrollment remains an explicit administrator action. Reports use verified year links, with a separate legacy view for uncertain records. Incomplete grade submissions are represented as missing rows, preserving the difference between missing and zero.

Phase 5 adds no migration. Earlier migrations protect academic history when rolling back. Follow the [deployment rollback guide](deployment.md#backups-and-rollback) before changing an existing schema.
