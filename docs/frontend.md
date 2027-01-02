# Phase 9 frontend

Waypoint is the responsive HTML, CSS and vanilla JavaScript workspace for the Tour Management API. It uses the existing PHP session cookie and CSRF-protected endpoints. Records remain in MySQL. The frontend uses no browser storage for credentials or application records.

## Open the workspace

With MAMP Apache and the separate MySQL 8.4 instance running, open:

http://localhost/tour-management-system/public/

The existing private PHP configuration selects the database. See [MAMP setup](mamp-local-setup.md) for the local configuration and [authentication](authentication.md) for first-administrator setup. The public entry point and assets are under `public/`. Keep the repository's private-path protection in place.

For an alternative local PHP development server, use the project root and the existing private configuration.

~~~powershell
& 'C:\MAMP\bin\php\php8.3.1\php.exe' -c 'C:\MAMP\conf\php8.3.1\php.ini' -S 127.0.0.1:8000 -t public public/router.php
~~~

Open http://127.0.0.1:8000/. The development router serves the frontend assets and forwards API requests to the PHP entry point. Use Apache for the MAMP subdirectory setup.

## Workspaces

| Role | Available workflows |
| --- | --- |
| Administrator | Dashboard, users and roles, guide application review, guide profiles, places, tour plans, packages, schedules, assignments, bookings and profile |
| Manager | Dashboard, tour plans, packages, schedules, guide assignments, places, bookings and profile |
| Tour guide | Application status and profile; approved guides also access the dashboard, own tour plans, assigned schedules and participant lists |
| Customer | Dashboard, destinations, tour and package details, booking requests, booking history and profile |
| Guest | Browse destinations, plans and active packages, register as a customer or guide, and sign in |

The API enforces permissions independently of navigation. Administrators and managers can create a tour plan for an active guide and edit or delete plans when references permit. A guide can manage only their own plans. A plan's owner remains fixed after creation. Guide assignment and removal use the guide profile ID. The current API does not list assigned guide IDs on a schedule, so the removal dialog offers the guide directory and the server validates the assignment.

Booking requests select an open departure and at least one participant. Customers can edit participants while pending and cancel eligible bookings. Staff can confirm, reject or cancel eligible bookings and edit participants within the API's rules. The server checks capacity and departure time. Schedule times are entered and displayed in UTC. Availability can change before a request is submitted.

## Browser verification

The optional `tests/frontend.cjs` test uses Chromium through Playwright Core. It creates accounts, tour records and bookings. Run it only against a fresh disposable MySQL 8.4 database and a PHP server configured for that database. Never point it at the existing MAMP database.

Create a first administrator named `ui-admin@example.test` in the disposable database using the CLI described in [authentication](authentication.md). Set the following environment variables for the test process.

- `TOUR_TEST_DISPOSABLE=1`
- `TOUR_TEST_URL` to the disposable PHP server URL
- `PLAYWRIGHT_MODULE` to the absolute path of an installed `playwright-core` package
- `TOUR_BROWSER_PATH` to the Chromium or Chrome executable
- `TOUR_UI_TEST_PASSWORD` to the temporary administrator password, supplied securely

Run `node tests/frontend.cjs`. The test covers registration, sign-in, role promotion, place and plan creation, packages, schedules, assignment, booking confirmation, guide participant access, profile editing, mobile navigation and sign-out. Remove the temporary environment variables after testing.

The frontend limits collection views to 2,000 records and reports when this limit is reached. The API supports pagination for larger datasets.
