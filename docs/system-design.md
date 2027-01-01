# Group 1 system analysis and design

## Scope

This is the proposed Phase 3 design for the requirements in [Requirements Analysis](requirements-analysis.md). It describes the intended implementation. The [system diagrams](diagrams/system-diagrams.md) show the architecture, use cases, workflows, classes, data relationships and integration boundaries. Implementation and provider contracts are still pending.

## Architecture decisions

- Use Core PHP routing, request handling and controllers built from custom functions and classes. Services hold business rules, and the query layer uses PDO prepared statements for MySQL.
- The Tour Management frontend and separate tourist website communicate with the REST API using Fetch.
- A tour plan belongs to a guide. Packages describe offerings under a plan and associate with places. A schedule represents a dated occurrence of a package.
- Assign guides to schedules so participants can be scoped to the guide's assigned tours. Customers book a schedule and submit participant information.
- Use native PHP sessions and role checks. Verify passwords with password_verify, hash with password_hash, and regenerate the session ID after login. Protect state-changing requests with CSRF tokens and configure secure cookie attributes.
- Keep hotel, restaurant and taxi clients separate. Their contracts must be confirmed before connecting. Travel-agency ticket booking has its own unresolved provider requirement.

These are design choices. Guide permissions and ownership require confirmation as noted in the requirements analysis.

## Actors and use-case descriptions

| Use case | Actor | Preconditions | Main flow | Alternate or failure | Result | Requirements |
| --- | --- | --- | --- | --- | --- | --- |
| Register and authenticate | User or guide | Valid registration details or existing account | Register, log in, manage session and log out | Reject invalid details or credentials | Account or session state updated | FR-01–FR-02, FR-16–FR-19 |
| Manage users | Admin | Authenticated admin | Review and manage authorized user profiles and roles | Reject unauthorized changes | User records updated | FR-18–FR-19 |
| Manage tour plans | Tour Guide | Authenticated guide | Create, view, update or delete own plans | Reject invalid input, unauthorized access or deletion with dependent records | Plan changes saved | FR-03, FR-29–FR-32 |
| Manage offerings | Manager | Authenticated manager | Maintain packages, schedules and guide assignments | Reject invalid dates, capacity or conflicting assignments | Offering updated | FR-04–FR-05, FR-10–FR-11, FR-33 |
| View participants | Tour Guide | Authenticated guide assigned to schedule | Select assigned tour and view participants | Deny access to other schedules | Authorized participant list returned | FR-06, FR-12 |
| Book a tour | Customer | Authenticated customer, available schedule | Select package and schedule, submit request, validate and reserve capacity | Reject invalid requests or insufficient capacity | Booking recorded | FR-41, FR-13 |
| Manage bookings | Customer or authorized staff | Existing booking and appropriate access | View details, update status or cancel as permitted | Reject unauthorized or invalid status changes | Booking state and capacity remain consistent | FR-26–FR-28 |
| Use tourist website | Tourist | Website available | Sign up, log in, browse and search, request services, log out | Show validation or provider errors | User receives accurate results | FR-07–FR-08, FR-15, FR-20–FR-25 |
| Request external services | Tourist and provider | Confirmed provider contract or labeled mock mode | Retrieve availability and submit reservation or booking request | Handle failure or unknown timeout outcome | Show actual provider outcome or labeled mock result | FR-34–FR-40 |

Permissions in this table are proposed where the PDF is silent. Travel-agency tickets require clarification before their workflow can be designed in detail.

## Booking rules

Validate the requested schedule and participant count on the server. Within a MySQL transaction, lock the schedule row, check capacity against active bookings and insert the booking and participant records if space remains. Commit only on success. Cancellation and status changes must use the same lock and maintain consistent capacity accounting. The proposed statuses, constraints and deletion behavior are documented in [Database design](database-design.md).

## REST API organization

The following paths are proposed resource names for design discussion. Phase 8 will document complete request and response contracts.

| Resource | Planned operations | Access |
| --- | --- | --- |
| /api/auth | Register, login, logout | Registration and login public; logout authenticated |
| /api/users | Profile and user administration | Own profile or authorized admin |
| /api/places | Browse and manage places | Public reads; authorized writes |
| /api/tours | Manage tour plans | Public reads as appropriate; authorized writes |
| /api/packages | Browse and manage packages | Public reads; authorized writes |
| /api/schedules | Browse availability and manage schedules | Public reads; authorized writes |
| /api/assignments | Assign guides to schedules | Authorized manager or admin |
| /api/bookings | Submit, view, update and cancel bookings | Authenticated, ownership and role checks |
| /api/guides | Guide profiles and assigned tours | Authorized access |
| /api/integrations | Provider availability and reservation requests | Authenticated tourist; provider contracts pending |

Use JSON request and response bodies, HTTP methods appropriate to each operation and consistent error responses. External provider endpoints are not specified here.

## Data design

The conceptual ERD includes users, guide profiles, places, plans, packages, schedules, assignments, bookings and participants. PHP manages sessions through its native session mechanism. Package-place links represent the many-to-many relationship between packages and places. Guide assignments link guides to schedules. The [Phase 4 database design](database-design.md) defines the normalized tables, constraints and capacity transaction rules.

## Open questions and dependencies

- Confirm hotel provider groups because the PDF gives conflicting group numbers.
- Confirm the travel-agency ticket provider and whether it is a separate external service.
- Confirm guide ownership, assignment permissions and access to participant information.
- Obtain provider endpoints, authentication methods, data formats, availability and safe retry behavior from each group.
- Confirm booking status rules and cancellation policies during detailed design.

## Deployment environments

Local development uses XAMPP with Apache, PHP, MySQL and phpMyAdmin. Store the project under htdocs and access it through localhost. Keep secrets outside the web-accessible directory where possible.

Online deployment will use compatible PHP/MySQL shared hosting if approved. Create the database through its control panel, import the SQL export and configure private database credentials separately. Serve the frontend and API under the same account and use HTTPS when available. No hosting provider has been selected and no deployment or account registration is authorized.

## Verification scope

The design is checked against the requirements and diagram relationships. Runtime behavior, database connectivity and external contracts are verified in later phases.
