# Tour Management System

Group 1 university Web Services project for managing tourist destinations, tours, schedules, guides and bookings. The service will also integrate with hotel, restaurant and taxi providers.

## Project scope

The final stack is Core PHP with PDO and native PHP sessions, MySQL, and HTML, CSS and vanilla JavaScript using Fetch. The project will provide REST endpoints and a separate tourist testing website. No frameworks or ORM will be used.

## Status

The Core PHP backend, authentication, tour management, REST API reference and responsive role-based frontend are implemented. The separate tourist testing website and mock integrations are implemented. Real provider integration remains pending.

## Documentation

- [Group 1 requirements analysis](docs/requirements-analysis.md)
- [System analysis and design](docs/system-design.md)
- [Technology migration plan](docs/technology-migration-plan.md)
- [Database design](docs/database-design.md)
- [MySQL schema](database/tour_management.sql)
- [Backend foundation](docs/backend-foundation.md)
- [Authentication and user management](docs/authentication.md)
- [Guide applications and database migration](docs/guide-applications.md)
- [Core tour management](docs/tour-management.md)
- [Phase 9 frontend and local launch](docs/frontend.md)
- [REST API reference](docs/api-reference.md)
- [Postman setup and API testing](docs/api-testing.md)
- [MAMP setup and verification](docs/mamp-local-setup.md)

## Configuration

Apply the [guide application migration](docs/guide-applications.md) after the baseline schema. Then back up and apply database/migrations/002_external_request_history.sql once before running the application. See the [tourist website guide](docs/tourist-website.md).

For MAMP local development, see the [MAMP setup guide](docs/mamp-local-setup.md). Copy backend/config/local.example.php to the ignored backend/config/local.php and configure your database. The .env.example file lists supported environment variables and is not loaded automatically. The backend foundation guide also covers XAMPP and hosting precautions.

## Git workflow

Use `main` for stable milestones and `develop` for ongoing work. Create feature branches from `develop`, commit focused changes, and merge through pull requests.

## Manager permissions

See [Manager permissions and integration review](docs/manager-permissions.md) for access rules and dashboard definitions.

## External services

See [Phase 10A external integration preparation](docs/external-integrations.md). Real provider integration remains pending for Phase 10B.

## Tourist testing website

Open [Waypoint Travel Explorer](http://localhost/tour-management-system/public/tourist.html) on MAMP. See [Phase 11 setup and verification](docs/tourist-website.md).
