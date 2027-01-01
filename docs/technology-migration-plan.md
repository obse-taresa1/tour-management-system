# Core PHP technology migration plan

## Decision and scope

The final project stack is Core PHP, MySQL through PDO, and HTML, CSS and vanilla JavaScript using Fetch. REST requests use JSON and appropriate HTTP methods and status codes. Use native PHP sessions, password_hash and password_verify, custom functions and classes, and prepared statements. No framework or ORM is permitted.

This decision supersedes the earlier Node.js plan. The course PDF permits PHP or Java and REST or SOAP. Core PHP and REST are the selected options. No hosting account has been selected or registered.

## Existing work to preserve

- Keep the Group 1 requirements and all FR and NFR identifiers, including separate tour booking and travel-agency ticket requirements.
- Keep the provider and consumer boundaries, proposed role permissions, traceability table and open questions.
- Preserve the Phase 3 domain model, booking capacity transaction design, use cases and integration boundaries. Adapt the technical layers and session approach for PHP.
- Preserve Git history and the main and develop branches. The repository currently contains documentation and a starter environment example. No application backend, SQL schema or frontend implementation exists to convert.

## Inventory of previous technology references

The following locations contained the previous plan before this documentation update.

| Location | Previous content | Action |
| --- | --- | --- |
| README.md, Project scope and Configuration | Node.js HTTP, mysql2 and .env setup | Updated the stack and local setup description. Starter configuration migration remains pending. |
| docs/requirements-analysis.md, Sources and scope | Node.js approval and selected Node.js/Express-free stack | Restated the final Core PHP decision and original PDF options. |
| docs/requirements-analysis.md, Non-functional requirements, NFR-03 | Node.js HTTP and mysql2 | Updated the project stack requirement. |
| docs/requirements-analysis.md, Assumptions | Node.js runtime | Replaced with XAMPP and hosting dependencies. |
| docs/system-design.md, Architecture decisions | Node.js routing, mysql2 and opaque database-backed sessions | Updated to PHP routing, PDO and native PHP sessions. |
| docs/system-design.md, Data design | Sessions listed as a database entity | Removed the proposed session table from the conceptual model. |
| docs/diagrams/system-diagrams.md, Architecture, authentication, class, ER and REST diagrams | Generic API layers, MySQL pool and database-backed session records | Updated to PHP, PDO and native session storage. Domain relationships are preserved. |
| .env.example | Legacy port and database settings | Left unchanged pending approval. Replace or adapt it during configuration work. |

## Proposed implementation steps

1. After approval, revise the Phase 4 MySQL schema design. Keep the domain tables and constraints, and omit an application session table unless a later deployment requirement justifies one. Plan InnoDB transactions and schedule row locks for capacity checks.
2. Establish a Core PHP project layout with a public entry point, custom routing, controllers, services, PDO data access and private configuration. Adapt the starter configuration example and ignore real credentials.
3. Use a private configuration file outside the public web directory or environment variables supported by the host. Keep local and online values separate. If hosting restricts directory placement, verify server access rules prevent direct HTTP access to private files before deployment.
4. Implement JSON parsing, validation, errors, role checks, native sessions, session ID regeneration, CSRF protection, password hashing and PDO prepared statements. Test authentication and database operations locally.
5. Build the existing tour modules, REST API, responsive frontend and separate tourist website in the approved phase order. Confirm external contracts before connecting and label any development mocks.
6. Verify XAMPP deployment through Apache and localhost, with the project in htdocs and only the public entry point exposed. Prepare an SQL export and a separate online configuration guide for compatible shared hosting. Use HTTPS where available and verify private files are inaccessible.
7. Request explicit permission before registering a hosting account or deploying. No provider, credentials or public database access are assumed.

## Approval boundary

The technology and architecture documentation was approved and committed in 98c69f7. Phase 4 documents the database schema. Backend configuration and implementation remain pending. Hosting registration and deployment require separate permission.
