# Tour Management System

Group 1 university Web Services project for managing tourist destinations, tours, schedules, guides and bookings. The service will also integrate with hotel, restaurant and taxi providers.

## Project scope

The planned stack is Node.js with the built-in HTTP module, MySQL with mysql2, and HTML, CSS and vanilla JavaScript. The project will provide REST endpoints and a separate tourist testing website.

## Status

Repository setup and requirements analysis are complete. The proposed system design is documented. Application code, database setup and integration contracts will be added in subsequent phases.

## Documentation

- [Group 1 requirements analysis](docs/requirements-analysis.md)
- [System analysis and design](docs/system-design.md)

## Configuration

Copy `.env.example` to `.env` when the backend is ready and supply local values. Never commit credentials or the `.env` file.

## Git workflow

Use `main` for stable milestones and `develop` for ongoing work. Create feature branches from `develop`, commit focused changes, and merge through pull requests.
