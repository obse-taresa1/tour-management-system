# MAMP local verification

## Current local setup

The verified Windows MAMP installation uses Apache port 80 and PHP 8.3.1. MAMP includes MySQL 5.7 on port 3306. The application uses the separate MySQL 8.4.13 instance on port 3307. The project is linked from C:\MAMP\htdocs\tour-management-system to the working repository. The link avoids maintaining a second copy.

The private backend/config/local.php file contains the local connection settings and is ignored by Git. Set APP_ENV to local and APP_BASE_PATH to /tour-management-system/public. Set DB_HOST, DB_PORT, DB_NAME, DB_USER and DB_PASSWORD to the values for the local server. Never commit or share the private file.

Open http://localhost/tour-management-system/public/api/health to check the HTTP endpoint. The expected response contains data.service set to tour-management and data.status set to ok. This endpoint checks PHP routing only.

To test PDO from the command line, run the following from the repository root.

```powershell
& 'C:\MAMP\bin\php\php8.3.1\php.exe' -c 'C:\MAMP\conf\php8.3.1\php.ini' backend\bin\check-database.php
```

## Verification findings

Apache returned HTTP 200 for the health endpoint and 403 for private backend, SQL and Git paths. A temporary localhost-only diagnostic confirmed Apache PHP 8.3.1 loaded the MAMP php.ini and connected through PDO to tour_management. The diagnostic was removed after testing.

The existing database reported MySQL 5.7.24. All ten expected tables and three expected trigger names were present, and the trigger bodies matched the approved SQL. The inspected table definitions lacked CHECK constraints. MySQL 5.7 is below the schema's MySQL 8.0.16 minimum, where CHECK constraints are enforced.

The MAMP PHP CLI also reported a missing mysqli extension at startup. PDO MySQL loaded and worked. This project uses PDO, so no global PHP configuration was changed.

## Compatible MySQL instance

The separate MySQL 8.4.13 instance runs on port 3307. The original MAMP database on port 3306 remains unchanged. The private application configuration selects the compatible instance.

Keep the root .htaccess and public/.htaccess in place. MAMP Apache needs mod_rewrite and AllowOverride All for this layout. Verify private paths still return 403 after any server changes.
