# Professional guide applications

## Workflow

Customers register immediately with a matching password confirmation and can sign in. Tour guides submit contact details, qualifications, experience, languages and a professional biography. Their account has the tour_guide role and their profile starts pending. They can sign in to see and edit a pending application. Rejected applicants can edit and resubmit, returning to pending.

Administrators review applications and their history. A pending application can be approved or rejected. An approved guide can be suspended, and a suspended guide can be reactivated by approval. Rejection and suspension require a written explanation visible to the applicant. Approval requires a complete application and an active account. Review decisions and resubmissions are recorded with the actor and UTC time.

Only approved, active guides can receive assignments or perform guide operations. Suspension immediately blocks protected API operations on subsequent requests, including access through an existing session. Existing assignments and bookings are retained. Staff can remove an assignment if needed. Account activation remains a separate administrator control.

The project has no email delivery or verification service and no private file-upload facility. Email verification and supporting-document uploads are unavailable. Do not send documents through public assets or the JSON API.

## Database migration

The original [schema](../database/tour_management.sql) remains the baseline. Apply [001_guide_applications.sql](../database/migrations/001_guide_applications.sql) once after importing the baseline for a fresh installation or to upgrade an existing database. The migration adds nullable application fields, a status, reviewer metadata, constraints and indexes to guide_profiles, and creates guide_review_events for the review audit trail. Existing records and relationships are preserved. Existing guides become pending and must complete their application before approval. Existing assignments remain stored and become accessible again after approval.

Back up and verify the database first. Schedule the migration with the application offline and use a migration account with ALTER, CREATE, INDEX and REFERENCES privileges. MySQL DDL commits implicitly. Do not rerun the script after a successful or partially completed execution. Inspect SHOW CREATE TABLE guide_profiles and SHOW CREATE TABLE guide_review_events and reconcile any partial migration before retrying. Restore the verified backup if necessary.

With the MySQL client connected to the intended MySQL 8.4 database, run the following from the client using the absolute path to the repository file.

~~~sql
USE tour_management;
SOURCE D:/tour managment/database/migrations/001_guide_applications.sql;
SHOW CREATE TABLE guide_profiles;
SHOW CREATE TABLE guide_review_events;
SELECT verification_status, COUNT(*) FROM guide_profiles GROUP BY verification_status;
~~~

Confirm the selected server and database before running the migration. Do not import the baseline over existing tables. The application needs SELECT, INSERT and UPDATE permissions on the new columns and INSERT and SELECT on the audit table. Deploy the matching PHP and frontend files after the migration.

## API

| Method and path | Access | Body |
| --- | --- | --- |
| POST /api/auth/register | Public, CSRF | full_name, email, password, password_confirmation, role. Guides also supply phone_number, address, qualifications, experience_years, languages_spoken and professional_details. |
| GET /api/guide-application/me | Guide | Own application and current status |
| PUT /api/guide-application/me | Guide, CSRF | All six application fields. Pending and rejected only. |
| GET /api/guide-applications | Admin | Optional status, limit and offset |
| GET /api/guide-applications/:id | Admin | Application and review_history |
| PATCH /api/guide-applications/:id | Admin, CSRF | status and optional remarks, required for rejection and suspension |

The ID is the guide profile ID. See the [API reference](api-reference.md) for examples. Guide application fields cannot be changed through the profile or role endpoints. Promotion to guide through user management creates a pending profile that the user must complete. The PHP session and CSRF conventions remain unchanged.

## Verification

Run the following only against a fresh disposable database with the baseline and migration applied, a PHP test server, and the same database configuration for the test process. Set GUIDE_TEST_DISPOSABLE=1 and PHP_BINARY_PATH to the PHP executable.

~~~text
python tests/guide_applications.py http://127.0.0.1:8000
~~~

The suite checks registration, authorization, review transitions, rejection and resubmission, assignment restrictions, suspension, reactivation and audit history. The existing authentication, booking and browser suites also require disposable databases with the migration applied.
