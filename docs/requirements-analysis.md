# Group 1 requirements analysis

## 1. Sources and scope

- Course Project, October 2026 (COURSE PROJECT-OCT 2026.pdf), pp. 1–3, is the source for the Group 1, 5 and 9 assignment and tourist testing page.
- The supplied Group 1 master prompt adds implementation and delivery requirements. These are identified below as project requirements.
- The instructor approved Node.js according to the master prompt. The PDF itself specifies PHP or Java and prohibits frameworks.

## 2. Project overview

The Tourism Management System connects tour, hotel, restaurant and taxi services. Group 1 develops an independent Tour Management service that other groups can consume. It also consumes the other providers' services and supplies a separate tourist testing website.

## 3. Problem statement

Tourists need a way to discover and book tourism services across independently managed providers. Guides need to manage their tour plans and see participants. The course requires a web application that demonstrates client-server communication, web services and database connectivity.

## 4. General objective

Develop and verify a database-backed Tour Management web service and a tourist-facing integration demonstration.

## 5. Specific objectives

- Support guide registration, authentication and tour plan management.
- Provide tour packages, scheduling, guide assignment and booking.
- Expose reusable services for other groups and consume hotel, restaurant and taxi services.
- Demonstrate tourist workflows through a separate web page.
- Document and test the service contracts and implementation.

## 6. Functional requirements

| ID | Requirement | Source |
| --- | --- | --- |
| FR-01 | Guides register with email, password and professional details, log in and log out. | PDF p. 2 |
| FR-02 | Support user registration, authentication, role-based access for Admin, Manager and Customer, and profile management. | PDF p. 2 |
| FR-03 | Guides browse places and create, update, delete and view their own tour plans. | PDF p. 2 |
| FR-04 | Provide tour packages with descriptions and tour scheduling. | PDF p. 2 |
| FR-05 | Support guide assignment and a tour booking system. | PDF p. 2 |
| FR-06 | Allow guides to view tour participants. | PDF p. 2 |
| FR-07 | Provide a separate tourist page for signup, login, logout, browsing and searching places, trips, countries, cities and travel plans. | PDF p. 3 |
| FR-08 | The tourist page supports searching services, booking travel tickets, reserving hotel rooms, booking restaurant seats and ordering taxis. | PDF p. 3 |
| FR-09 | Provide destination details, descriptions and images, with searches by country, city and name. | Master prompt |
| FR-10 | Manage package prices, durations and associated destinations. | Master prompt |
| FR-11 | Track schedule dates, departure and return information, capacity and availability. | Master prompt |
| FR-12 | Maintain guide professional information and show assigned tours. | Master prompt |
| FR-13 | Let customers book available tours, view bookings, update booking status where authorized and cancel bookings. Prevent exceeding capacity. | Master prompt |
| FR-14 | Provide role-specific interfaces and tourist booking history. | Master prompt |

The PDF names Tour Guide separately in the guide workflow while its role-based access list names Admin, Manager and Customer. The project prompt includes Tour Guide as a role. Access rules and guide ownership will be defined during design.

## 7. Non-functional requirements

| ID | Requirement | Source |
| --- | --- | --- |
| NFR-01 | Use web services with client-server communication and a database connection. REST or SOAP is permitted by the PDF. | PDF p. 1 |
| NFR-02 | Avoid frameworks and implement application classes and methods directly. | PDF p. 1 |
| NFR-03 | Use Node.js built-in HTTP, MySQL with mysql2, HTML, CSS, vanilla JavaScript and Fetch for this project. | Master prompt; Node.js approval reported by user |
| NFR-04 | Hash passwords, protect restricted operations, validate inputs and use parameterized SQL. | Master prompt |
| NFR-05 | Handle booking capacity safely, including concurrent booking attempts. | Master prompt capacity requirement; concurrency is a design implication |
| NFR-06 | Provide responsive interfaces, consistent HTTP status codes, tests and documentation. | Master prompt |
| NFR-07 | Keep credentials out of Git and clearly label mock external responses. | Master prompt |

## 8. System actors

- Admin and Manager manage authorized operations. Detailed permissions remain a design decision.
- Tour Guide registers professional details, manages their plans and views participants.
- Customer or Tourist searches services and books tours through the tourist interface.
- External service providers supply hotel, restaurant and taxi functionality. Other groups can also consume the tour service.

## 9. System modules

Authentication and user profiles, places, tour plans, packages, schedules, guide profiles and assignments, bookings and participants, provider integrations, role-specific frontend, and the separate tourist testing website.

## 10. Service provider responsibilities

Groups 1, 5 and 9 independently provide Tour Management functionality for consumption by other groups. Publish documented REST interfaces for the tour capabilities and enforce authorization on protected operations. The course discourages copying work between groups (PDF p. 1).

## 11. Service consumer responsibilities

Consume hotel, restaurant and taxi services through separately configured clients. Coordinate actual contracts with providers. The product perspective on PDF p. 1 identifies hotel groups 2 and 6, restaurant groups 3 and 7, and taxi groups 4 and 8. Page 3 and later passages also list hotel groups 2 and 4. Confirm the hotel contacts before integration.

Use explicitly labeled mocks only where providers are unavailable. Mock bookings must not be presented as real reservations.

## 12. System boundaries

The tour service owns tour data and its booking workflow. Hotel rooms, restaurant tables and taxi orders remain with their respective providers. The tourist website communicates with services and does not replace their databases. Exact external endpoints and authentication contracts are pending provider confirmation.

## 13. Assumptions and dependencies

- Node.js is approved by the instructor as reported in the master prompt.
- MySQL and a local Node.js runtime will be needed for implementation and testing.
- External provider URLs, schemas, authentication and availability must be confirmed with the assigned groups.
- The precise relationship between travel tickets and tour bookings needs confirmation during design.
- The PDF does not specify performance targets, token format or cancellation rules. These will be documented as design decisions when selected.
