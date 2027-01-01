# Tour Management System

Group 1 university Web Services project for managing tourist destinations, tours, schedules, guides and bookings. The service will also integrate with hotel, restaurant and taxi providers.

## Project scope

The final stack is Core PHP with PDO and native PHP sessions, MySQL, and HTML, CSS and vanilla JavaScript using Fetch. The project will provide REST endpoints and a separate tourist testing website. No frameworks or ORM will be used.

## Status

Repository setup, requirements analysis, system design and the database schema are documented. Application code and external integration contracts remain pending.

## Documentation

- [Group 1 requirements analysis](docs/requirements-analysis.md)
- [System analysis and design](docs/system-design.md)
- [Technology migration plan](docs/technology-migration-plan.md)
- [Database design](docs/database-design.md)
- [MySQL schema](database/tour_management.sql)

## Configuration

Local development will use XAMPP, Apache and MySQL, with the project under htdocs and accessed through localhost. Use phpMyAdmin to manage the local database. Online hosting is unselected. Configure credentials outside the public directory where possible and never commit them. The existing .env.example is a legacy starter and will be replaced or adapted after migration approval.

## Git workflow

Use `main` for stable milestones and `develop` for ongoing work. Create feature branches from `develop`, commit focused changes, and merge through pull requests.
