# Group 1 requirements analysis

## 1. Sources and scope

- Course Project, October 2026 (COURSE PROJECT-OCT 2026.pdf), pp. 1–3, is the primary source for the Group 1, 5 and 9 assignment and tourist testing page.
- The supplied Group 1 master prompt adds project requirements and implementation details. The review instructions further specify the external requests and proposed permissions.
- The teacher's PDF permits REST or SOAP, names PHP or Java, requires a database connection such as MySQL and prohibits frameworks.
- The final project decision is Core PHP with custom functions and classes, REST, PDO for MySQL, native PHP sessions and password hashing, and HTML, CSS and vanilla JavaScript with Fetch. No backend or frontend frameworks or ORM will be used. XAMPP and Apache are selected for local development. These choices include project decisions beyond the PDF.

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
- Demonstrate tourist workflows through a separate web page, including travel-agency ticket booking as a distinct requirement.
- Document and test the service contracts and implementation.

## 6. Functional requirements

The source column distinguishes teacher requirements from project additions and proposed details. A teacher requirement may be expanded into several testable operations. The traceability table in section 14 maps the PDF to these IDs.

| ID | Requirement | Source |
| --- | --- | --- |
| FR-01 | The system shall let guides register with email, password and professional details. | PDF p. 2 |
| FR-02 | The system shall let users register accounts. | PDF p. 2 |
| FR-03 | The system shall let guides browse places. | PDF p. 2 |
| FR-04 | The system shall display tour packages with descriptions. | PDF p. 2 |
| FR-05 | The system shall support assigning guides to tours. | PDF p. 2 |
| FR-06 | The system shall let guides view tour participants. | PDF p. 2 |
| FR-07 | The system shall provide a separate tourist page that lets tourists browse and search places, trips, countries, cities and travel plans. | PDF p. 3 |
| FR-08 | The tourist page shall let tourists search for services. | PDF p. 3 |
| FR-09 | The system shall display destination details, descriptions and images and support searches by country, city and destination name. | Master prompt |
| FR-10 | The system shall store and display package prices, durations and associated destinations. | Master prompt |
| FR-11 | The system shall record schedule start and end dates, departure and return information, capacity and availability. | Master prompt |
| FR-12 | The system shall let guides maintain professional information and view assigned tours. | Master prompt |
| FR-13 | The system shall check the selected schedule capacity before accepting a booking and accept it only when sufficient capacity is available. | Master prompt |
| FR-14 | The system shall provide role-specific interfaces and let tourists view their booking history. | Master prompt |
| FR-15 | The tourist page shall support booking tickets from travel agencies. The provider and contract remain to be confirmed. | PDF p. 3 |
| FR-16 | The system shall let users, including guides, log in with their credentials. | PDF pp. 2–3 |
| FR-17 | The system shall let users, including guides, log out. | PDF pp. 2–3 |
| FR-18 | The system shall enforce role-based access for Admin, Manager and Customer. Guide permissions are addressed in section 8. | PDF p. 2 |
| FR-19 | The system shall let users manage their profiles. | PDF p. 2 |
| FR-20 | The tourist page shall let tourists sign up. | PDF p. 3 |
| FR-21 | The tourist page shall let tourists log in. | PDF p. 3 |
| FR-22 | The tourist page shall let tourists log out. | PDF p. 3 |
| FR-23 | The tourist page shall let tourists reserve hotel rooms. | PDF p. 3 |
| FR-24 | The tourist page shall let tourists book restaurant seats. | PDF p. 3 |
| FR-25 | The tourist page shall let tourists order taxis. | PDF p. 3 |
| FR-26 | Customers shall be able to view the details of their tour bookings. | Master prompt |
| FR-27 | Authorized users shall be able to update the status of existing tour bookings. | Master prompt |
| FR-28 | Customers shall be able to cancel their own tour bookings. | Master prompt |
| FR-29 | The system shall let guides create tour plans. | PDF p. 2 |
| FR-30 | The system shall let guides update their tour plans. | PDF p. 2 |
| FR-31 | The system shall let guides delete their tour plans. | PDF p. 2 |
| FR-32 | The system shall let guides view all their tour plans. | PDF p. 2 |
| FR-33 | The system shall support scheduling tours. | PDF p. 2 |
| FR-34 | The integration layer shall request hotel information and available rooms from the hotel provider. | Review specification expanding PDF p. 3 |
| FR-35 | The integration layer shall submit hotel reservation requests to the hotel provider. | Review specification expanding PDF p. 3 |
| FR-36 | The integration layer shall request restaurant information and available services from the restaurant provider. | Review specification expanding PDF p. 3 |
| FR-37 | The integration layer shall submit seat reservation requests to the restaurant provider. | Review specification expanding PDF p. 3 |
| FR-38 | The integration layer shall request taxi information and available taxi services from the taxi provider. | Review specification expanding PDF p. 3 |
| FR-39 | The integration layer shall submit taxi booking requests to the taxi provider. | Review specification expanding PDF p. 3 |
| FR-40 | The integration layer shall process successful and failed provider responses and communicate the outcome to the caller. | Review specification; project integration detail |
| FR-41 | The system shall allow customers or tourists to select an available tour package and schedule and submit a tour booking request. | Teacher course project PDF p. 2, Tour booking system |

## 7. Non-functional requirements

| ID | Requirement | Source |
| --- | --- | --- |
| NFR-01 | Use web services with client-server communication and a database connection. REST or SOAP is permitted. | PDF p. 1 |
| NFR-02 | Avoid frameworks and implement application classes and methods directly. | PDF p. 1 |
| NFR-03 | Use Core PHP, REST, MySQL, PDO, native PHP sessions and password hashing, HTML, CSS, vanilla JavaScript and Fetch. | Final project technology decision |
| NFR-04 | Hash passwords, protect restricted operations, validate inputs and use parameterized SQL. | Master prompt |
| NFR-05 | Handle booking capacity safely, including concurrent booking attempts. | Master prompt capacity requirement; concurrency is a design implication |
| NFR-06 | Provide responsive interfaces, consistent HTTP status codes, tests and documentation. | Master prompt |
| NFR-07 | Keep credentials out of Git and clearly label mock external responses. | Master prompt |

## 8. System actors and proposed permissions

The PDF explicitly lists Admin, Manager and Customer for role-based access and describes a separate guide workflow. The project also treats Tour Guide as a distinct role. The following permissions are a proposal for confirmation where the PDF is silent.

| Role | Proposed permissions |
| --- | --- |
| Admin | System administration and user management. |
| Manager | Tour package management, scheduling and guide assignment. |
| Tour Guide | Manage their tour plans and view participants of assigned tours. |
| Customer or Tourist | Browse destinations and book tours. |

External providers supply hotel, restaurant and taxi functionality. Other groups can consume the tour service. Guide ownership, assignment rules and access to participant information need confirmation.

## 9. System modules

Authentication and user profiles, places, tour plans, packages, schedules, guide profiles and assignments, bookings and participants, provider integrations, role-specific frontend, and the separate tourist testing website. Travel-agency ticket booking is a separate tourist capability whose provider remains unknown.

## 10. Service provider responsibilities

Groups 1, 5 and 9 independently provide Tour Management functionality for consumption by other groups. Publish documented REST interfaces for the tour capabilities and enforce authorization on protected operations. The course instructs groups to work independently and not copy one another's work (PDF p. 1).

## 11. Service consumer responsibilities

Group 1 consumes Hotel Management, Restaurant Management and Taxi Management web services through separately configured clients. Retrieve provider information and availability, submit the corresponding reservation or booking requests, and process success and failure responses. Confirm actual contracts with the providers before connecting.

The product perspective on PDF p. 1 identifies hotel groups 2 and 6, restaurant groups 3 and 7, and taxi groups 4 and 8. Page 3 and later passages also list hotel groups 2 and 4. Confirm the hotel contacts with the teacher.

Use explicitly labeled mocks only where providers are unavailable. Mock bookings must not be presented as real reservations. No external endpoint, authentication method or response format is assumed to exist.

## 12. System boundaries

The tour service owns tour data and its booking workflow. Hotel rooms, restaurant tables and taxi orders remain with their respective providers. The tourist website communicates with services and does not replace their databases. Travel-agency ticket booking remains distinct from tour booking until the teacher clarifies its scope.

## 13. Assumptions, dependencies and open questions

- Use XAMPP with Apache, PHP and MySQL locally. Prepare for compatible PHP/MySQL shared hosting with HTTPS where available. No hosting provider has been selected.
- Which hotel groups are the correct providers? The PDF lists Groups 2 and 6 on p. 1 and Groups 2 and 4 on p. 3.
- Does travel-agency ticket booking require a separate external travel-agency service, and who provides it?
- What are the exact Tour Guide permissions, including ownership of plans, assignment and access to participant details?
- What endpoints, authentication methods, request and response formats, and availability do the hotel, restaurant and taxi groups provide?
- The PDF does not specify performance targets, token format or cancellation rules. These will be documented as design decisions when selected.

## 14. Teacher requirement traceability

Coverage describes documentation coverage, not implemented or tested software. The PDF's statements are summarized below.

| Teacher's requirement | Requirement IDs | Document section | Coverage |
| --- | --- | --- | --- |
| Guide registration with email, password and professional details (p. 2) | FR-01 | 6 | Covered |
| Guide login and logout (p. 2) | FR-16, FR-17 | 6 | Covered |
| User registration and authentication (p. 2) | FR-02, FR-16 | 6 | Covered |
| Admin, Manager and Customer role-based access (p. 2) | FR-18 | 6, 8 | Covered |
| User profile management (p. 2) | FR-19 | 6 | Covered |
| Guides browse places (p. 2) | FR-03 | 6 | Covered |
| Guides create, update, delete and view their tour plans (p. 2) | FR-29–FR-32 | 6 | Covered |
| Tour packages with descriptions (p. 2) | FR-04 | 6 | Covered |
| Tour scheduling (p. 2) | FR-33 | 6 | Covered |
| Tour guide assignment (p. 2) | FR-05 | 6 | Covered |
| Tour booking system (p. 2) | FR-41, FR-13 | 6 | Covered |
| Guides view tour participants (p. 2) | FR-06 | 6 | Covered |
| Separate tourist page with signup, login and logout (p. 3) | FR-20–FR-22 | 6 | Covered |
| Browse and search places, trips, countries, cities and travel plans (p. 3) | FR-07 | 6 | Covered |
| Search for services (p. 3) | FR-08 | 6 | Covered |
| Book tickets from travel agencies (p. 3) | FR-15 | 6, 13 | Covered in requirements; provider clarification pending |
| Reserve hotel rooms (p. 3) | FR-23, FR-34–FR-35 | 6, 11 | Covered |
| Book restaurant seats (p. 3) | FR-24, FR-36–FR-37 | 6, 11 | Covered |
| Order taxis (p. 3) | FR-25, FR-38–FR-39 | 6, 11 | Covered |
| Provide tour services for other groups and consume external services (pp. 1, 3) | FR-04–FR-06, FR-13, FR-41, FR-34–FR-40 | 6, 10, 11 | Covered |
| Web services, client-server connection, database and no frameworks (p. 1) | NFR-01–NFR-02 | 1, 7 | Covered |

All explicitly stated Group 1 functions and tourist-page functions are represented. External contracts and the precise travel-agency workflow remain open. This assessment concerns requirements coverage only.

## 15. Review summary

The review separated travel-agency tickets from tour bookings, gave guide plan operations and tourist authentication distinct IDs, detailed external requests and responses, and recorded proposed role permissions. The original project additions remain identified as such. The hotel group discrepancy and other open questions are recorded in section 13.
