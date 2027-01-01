# Tour Management System

Group 1 university Web Services project for managing tourist destinations, tours, schedules, guides and bookings. The service will also integrate with hotel, restaurant and taxi providers.

## Project scope

The final stack is Core PHP with PDO and native PHP sessions, MySQL, and HTML, CSS and vanilla JavaScript using Fetch. The project will provide REST endpoints and a separate tourist testing website. No frameworks or ORM will be used.

## Status

The Core PHP backend foundation is implemented. Authentication, tour modules, frontend interfaces and external integrations remain for later phases.

## Documentation

- [Group 1 requirements analysis](docs/requirements-analysis.md)
- [System analysis and design](docs/system-design.md)
- [Technology migration plan](docs/technology-migration-plan.md)
- [Database design](docs/database-design.md)
- [MySQL schema](database/tour_management.sql)
- [Backend foundation and XAMPP setup](docs/backend-foundation.md)

## Configuration

Use XAMPP and phpMyAdmin for local development. Copy backend/config/local.example.php to the ignored backend/config/local.php and configure your database. The .env.example file lists supported environment variables and is not loaded automatically. See the backend foundation guide for setup and hosting precautions.

## Git workflow

Use `main` for stable milestones and `develop` for ongoing work. Create feature branches from `develop`, commit focused changes, and merge through pull requests.
