# Core PHP backend foundation

## What is implemented

Phase 5 provides a custom HTTP router, request parsing, JSON responses and errors, validation, PDO database utilities, native session primitives, and authentication, role and CSRF middleware. The public health endpoint checks that the PHP application can respond. It does not check the database.

Phase 6 adds registration, login, logout and profile endpoints. Tour and booking endpoints are planned for later phases. The approved database schema remains unchanged.

## Project layout

| Path | Purpose |
| --- | --- |
| backend/config | Configuration and the private local example |
| backend/core | HTTP, database and session primitives |
| backend/controllers and backend/services | Request handlers and business services |
| backend/models | Database access for domain records |
| backend/middleware | Authentication, role and CSRF checks |
| backend/routes | Route registration |
| backend/utils | Input validation |
| public | Apache entry point and rewrite rules |
| tests | Framework-free PHP checks |

## XAMPP setup

1. Install XAMPP with PHP 8.2 or newer and the pdo_mysql extension. Start Apache and MySQL.
2. Place the project in C:\xampp\htdocs\tour-management-system. Keep the project root .htaccess and public/.htaccess files. Enable Apache mod_rewrite and AllowOverride All for the project directory.
3. Create the tour_management database in phpMyAdmin and import database/tour_management.sql if it has not already been imported. Use the existing database if it already has the approved schema and triggers.
4. Copy backend/config/local.example.php to backend/config/local.php. Edit the database values for your XAMPP instance. The local file is ignored by Git.
5. Open http://localhost/tour-management-system/public/api/health. The JSON response should contain service tour-management and status ok.
6. From the project root, run the database check with the XAMPP PHP executable.

```powershell
& 'C:\xampp\php\php.exe' backend\bin\check-database.php
& 'C:\xampp\php\php.exe' tests\foundation.php
```

The database check uses a prepared PDO query and prints a success message without exposing credentials.

## Configuration and hosting

Environment variables override values in the private local.php file. Supported keys are APP_ENV, APP_BASE_PATH, DB_HOST, DB_PORT, DB_NAME, DB_USER and DB_PASSWORD. The default environment is production. Set APP_ENV to local for localhost HTTP development. Production sessions use Secure cookies and require HTTPS.

APP_BASE_PATH is the URL path to the public directory, such as /tour-management-system/public. Leave it unset for automatic detection when the web server exposes index.php normally. Set it to an empty string when public is the document root.

The .env.example file lists environment variables for reference. PHP does not load .env files automatically. Use the private PHP configuration for XAMPP or set actual environment variables in the hosting control panel. Keep credentials outside the public web directory where possible.

For shared hosting, expose only public as the document root or put the backend and configuration outside public_html. If the project must sit under htdocs, the root .htaccess denies access and public/.htaccess grants access to the public directory. Verify that requests for backend files, SQL files and .git are denied. If the host ignores .htaccess, use its document-root controls and keep private files outside the public directory. No hosting account or deployment is configured by this project.

## API behavior

GET /api/health returns a JSON response with the service name and status. HEAD is also supported. Unknown routes return 404, unsupported methods return 405 with an Allow header, and unexpected errors return a generic 500 response. JSON bodies must use application/json and contain an object. The request body limit is 1 MiB.

Protected routes will use authentication middleware followed by role and CSRF middleware as appropriate. Authentication checks the current active user in the database. State-changing cookie-authenticated requests require an X-CSRF-Token header matching the session token. See the [authentication guide](authentication.md) for the token and session workflow.

## Tests

Run the following from the project root with PHP available on PATH.

```text
php tests/foundation.php
php backend/bin/check-database.php
php tests/database.php
php tests/http.php http://localhost/tour-management-system/public
```

The database test requires CREATE TEMPORARY TABLES permission. It creates connection-local temporary tables and rolls back its test transaction. Run it against a development database. The HTTP test requires Apache or another configured PHP web server.

Phase 5 was checked with PHP 8.3 Apache and MySQL 8.4 in isolated containers. PHP lint, routing, validation, role and CSRF middleware, PDO prepared statements, transaction rollback, authenticated user lookup, HTTP responses and private-file access checks passed. The temporary containers were stopped after verification.
