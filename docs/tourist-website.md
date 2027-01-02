# Phase 11 tourist testing website

Open [the tourist website](http://localhost/tour-management-system/public/tourist.html) on MAMP. The existing role workspace remains at /public/. The workspace footer links to the tourist website.

## Pages

- Home with destination and package previews
- Searchable destinations, details and associated packages
- Tour packages, upcoming schedules, prices and remaining seats
- Customer registration, sign-in, sign-out and dashboard
- Tour booking, participant editing, cancellation and rebooking
- Hotel and restaurant search, details, availability and requests
- Taxi search and requests
- Booking history with tour details and external request status

The site uses the existing PHP session, CSRF tokens and REST endpoints. Customer-only actions are authorized by the backend. Booking changes still use the existing capacity and status rules. Travel-agency ticket booking remains pending provider confirmation under FR-15.

## External services

The site calls the Phase 10A service modules through the local PHP API. Local mock mode labels results and requests as simulated. Mock prices are synthetic. No provider credentials are sent to the browser. Real provider contracts and cross-group testing remain pending for Phase 10B after Phase 14.

External request references and last-known statuses are recorded for the signed-in customer. Refreshing a status uses the configured provider mode and checks ownership. Historical mock requests cannot be refreshed in real mode. Earlier session-only mock requests are not backfilled.

## Database migration

After the baseline schema and migration 001, back up the database and apply database/migrations/002_external_request_history.sql once. It adds a customer-owned reference table with a foreign key to users. Existing tables and customer records are unchanged. The local MAMP MySQL 8.4 instance was migrated after a backup. The application account requires SELECT, INSERT and UPDATE on the new table.

## Local configuration

Use APP_ENV=local and EXTERNAL_MODE=mock in the ignored backend/config/local.php or the server environment. The PHP configuration does not automatically load .env files. Keep real credentials private. Production mock mode is disabled by the backend.

## API calls

| Feature | Local endpoints |
| --- | --- |
| Account | GET /api/auth/csrf, POST /api/auth/register, POST /api/auth/login, GET /api/auth/me, POST /api/auth/logout |
| Browse | GET /api/places, GET /api/places/:id, GET /api/packages, GET /api/packages/:id, GET /api/schedules, GET /api/schedules/:id |
| Tour bookings | GET /api/bookings, GET /api/bookings/:id, POST /api/bookings, PATCH /api/bookings/:id/status, PUT /api/bookings/:id/participants |
| External services | GET /api/external/services, GET /api/external/:service/:operation, POST /api/external/:service/reserve, GET /api/external/history |

Rebooking submits the same package and schedule with participants through POST /api/bookings. The backend reactivates an eligible cancelled or rejected record after checking capacity. Status and participant changes remain subject to departure and ownership rules.

## Verification

Chrome desktop and mobile tests cover registration, login, destination search, package browsing, participant entry, cancellation, rebooking, mock hotel and restaurant requests, taxi requests, status refresh, logout and subsequent login. API tests cover ownership, validation, CSRF and persistence across sessions. Separate local mock scenarios cover unavailable services, invalid responses and timeouts. Existing authentication, guide, tour, concurrency, HTTP client, API contract and role workspace tests also ran on isolated schemas. Temporary test schemas and accounts were removed. Live customer record counts were unchanged by testing.

Run the browser suite only against an isolated, seeded database with TOUR_TEST_DISPOSABLE=1, TOUR_TEST_URL, PLAYWRIGHT_MODULE and TOUR_BROWSER_PATH set. See tests/tourist_seed.py and tests/tourist.cjs. The seed script requires PHP_BINARY_PATH and a fresh disposable schema. Never run write tests against the live database.
